<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('email')->unique();
            $t->string('password');
            $t->string('role')->default('accountant'); // admin | accountant
            $t->boolean('active')->default(true);
            $t->rememberToken();
            $t->timestamps();
        });

        Schema::create('parties', function (Blueprint $t) { // عملاء وموردون في جدول واحد
            $t->id();
            $t->string('code')->unique();
            $t->string('name');
            $t->string('phone')->nullable();
            $t->string('address')->nullable();
            $t->decimal('opening_balance', 14, 2)->default(0); // موجب = عليه (مدين)، سالب = له (دائن)
            $t->boolean('active')->default(true);
            $t->timestamps();
        });

        Schema::create('warehouses', function (Blueprint $t) {
            $t->id();
            $t->string('code')->unique();
            $t->string('name');
            $t->string('location')->nullable();
            $t->boolean('is_trade')->default(false); // مخزن النشاط التجاري: رصيده دائمًا صفر
            $t->boolean('active')->default(true);
            $t->timestamps();
        });

        Schema::create('items', function (Blueprint $t) {
            $t->id();
            $t->string('code')->unique();
            $t->string('name');
            $t->string('category')->nullable();
            $t->string('unit')->default('كجم');
            $t->decimal('min_qty', 14, 3)->default(0);
            $t->boolean('active')->default(true);
            $t->timestamps();
        });

        Schema::create('stocks', function (Blueprint $t) {
            $t->id();
            $t->foreignId('item_id')->constrained();
            $t->foreignId('warehouse_id')->constrained();
            $t->decimal('qty', 14, 3)->default(0);
            $t->timestamps();
            $t->unique(['item_id', 'warehouse_id']);
        });

        Schema::create('treasuries', function (Blueprint $t) {
            $t->id();
            $t->string('code')->unique();
            $t->string('name');
            $t->string('kind')->default('cash'); // cash | bank
            $t->decimal('opening_balance', 14, 2)->default(0);
            $t->boolean('active')->default(true);
            $t->timestamps();
        });

        Schema::create('invoices', function (Blueprint $t) {
            $t->id();
            $t->string('type'); // sale purchase sreturn preturn scredit pdebit
            $t->unsignedInteger('no');
            $t->date('date');
            $t->foreignId('party_id')->constrained();
            $t->foreignId('warehouse_id')->nullable()->constrained();
            $t->string('payment_type')->default('credit'); // credit | cash | partial
            $t->foreignId('treasury_id')->nullable()->constrained();
            $t->decimal('paid_amount', 14, 2)->default(0);
            $t->decimal('discount', 14, 2)->default(0);
            $t->decimal('amount', 14, 2)->default(0); // للإشعارات فقط
            $t->string('ref_no')->nullable();
            $t->string('reason')->nullable();
            $t->text('description')->nullable();
            $t->string('status')->default('posted'); // posted | cancelled
            $t->string('cancel_reason')->nullable();
            $t->foreignId('linked_invoice_id')->nullable()->constrained('invoices');
            $t->foreignId('user_id')->nullable()->constrained();
            $t->timestamps();
            $t->unique(['type', 'no']);
            $t->index(['party_id', 'date']);
        });

        Schema::create('invoice_lines', function (Blueprint $t) {
            $t->id();
            $t->foreignId('invoice_id')->constrained()->cascadeOnDelete();
            $t->foreignId('item_id')->constrained();
            $t->decimal('qty', 14, 3);
            $t->decimal('price', 14, 4)->default(0);
            $t->decimal('discount', 14, 2)->default(0);
            $t->timestamps();
        });

        Schema::create('vouchers', function (Blueprint $t) {
            $t->id();
            $t->string('type'); // receipt | payment
            $t->unsignedInteger('no');
            $t->date('date');
            $t->foreignId('party_id')->nullable()->constrained();
            $t->string('category')->nullable(); // لسندات المصروفات
            $t->foreignId('treasury_id')->constrained();
            $t->decimal('amount', 14, 2);
            $t->string('pay_method')->default('cash'); // cash | check
            $t->string('cheque_no')->nullable();
            $t->string('cheque_bank')->nullable();
            $t->date('cheque_due')->nullable();
            $t->string('cheque_status')->nullable(); // pending cleared rejected notcleared
            $t->string('description')->nullable();
            $t->string('status')->default('posted');
            $t->string('cancel_reason')->nullable();
            $t->foreignId('user_id')->nullable()->constrained();
            $t->timestamps();
            $t->unique(['type', 'no']);
        });

        Schema::create('transfers', function (Blueprint $t) {
            $t->id();
            $t->unsignedInteger('no')->unique();
            $t->date('date');
            $t->foreignId('from_treasury_id')->constrained('treasuries');
            $t->foreignId('to_treasury_id')->constrained('treasuries');
            $t->decimal('amount', 14, 2);
            $t->string('notes')->nullable();
            $t->string('status')->default('posted');
            $t->foreignId('user_id')->nullable()->constrained();
            $t->timestamps();
        });

        Schema::create('stock_movements', function (Blueprint $t) {
            $t->id();
            $t->foreignId('item_id')->constrained();
            $t->foreignId('warehouse_id')->constrained();
            $t->foreignId('invoice_id')->nullable()->constrained();
            $t->date('date');
            $t->string('direction'); // in | out
            $t->decimal('qty', 14, 3);
            $t->string('kind'); // invoice | reversal
            $t->foreignId('reversal_of')->nullable()->constrained('stock_movements');
            $t->timestamps();
            $t->index(['item_id', 'date']);
        });

        Schema::create('treasury_transactions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('treasury_id')->constrained();
            $t->date('date');
            $t->string('direction'); // in | out
            $t->decimal('amount', 14, 2);
            $t->string('source_type'); // invoice | voucher | transfer
            $t->unsignedBigInteger('source_id');
            $t->string('note')->nullable();
            $t->foreignId('reversal_of')->nullable()->constrained('treasury_transactions');
            $t->timestamps();
            $t->index(['source_type', 'source_id']);
        });

        Schema::create('activity_logs', function (Blueprint $t) {
            $t->id();
            $t->string('loggable_type');
            $t->unsignedBigInteger('loggable_id');
            $t->string('action'); // إنشاء، تعديل، إلغاء ...
            $t->string('note')->nullable();
            $t->foreignId('user_id')->nullable()->constrained();
            $t->timestamps();
            $t->index(['loggable_type', 'loggable_id']);
        });

        Schema::create('document_sequences', function (Blueprint $t) {
            $t->string('key')->primary();
            $t->unsignedInteger('last_no')->default(0);
        });
    }

    public function down(): void
    {
        foreach (['document_sequences', 'activity_logs', 'treasury_transactions', 'stock_movements', 'transfers', 'vouchers', 'invoice_lines', 'invoices', 'treasuries', 'stocks', 'items', 'warehouses', 'parties', 'users'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
