<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $obsolete = DB::table('warehouses')
            ->where('code', '7')
            ->whereIn('name', ['اعلاف المصنع', 'أعلاف المصنع'])
            ->first();

        if ($obsolete && (
            DB::table('stocks')->where('warehouse_id', $obsolete->id)->exists()
            || DB::table('stock_movements')->where('warehouse_id', $obsolete->id)->exists()
            || DB::table('invoices')->where('warehouse_id', $obsolete->id)->exists()
        )) {
            throw new RuntimeException('لا يمكن حذف مخزن أعلاف المصنع لوجود حركات أو فواتير مرتبطة به.');
        }

        DB::table('warehouses')->where('code', '3')->update([
            'name' => 'مخزن النشاط التجاري',
            'is_trade' => true,
            'active' => true,
        ]);
        DB::table('warehouses')->where('code', '4')->update([
            'name' => 'مخزن المزارع',
            'is_trade' => true,
            'active' => true,
        ]);
        DB::table('warehouses')->where('code', '5')->update([
            'name' => 'مخزن قباري',
            'is_trade' => false,
            'active' => true,
        ]);
        $factory = DB::table('warehouses')->where('code', '6')->first();
        if ($factory) {
            DB::table('warehouses')->where('id', $factory->id)->update([
                'name' => 'مخزن المصنع',
                'is_trade' => false,
                'active' => true,
                'updated_at' => now(),
            ]);
        } else {
            DB::table('warehouses')->insert([
                'code' => '6',
                'name' => 'مخزن المصنع',
                'is_trade' => false,
                'active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        if ($obsolete) {
            DB::table('warehouses')->where('id', $obsolete->id)->delete();
        }
    }

    public function down(): void
    {
        DB::table('warehouses')->where('code', '3')->update([
            'name' => 'مخزن المصنع',
            'is_trade' => false,
        ]);
        DB::table('warehouses')->where('code', '4')->update([
            'name' => 'مخزن النشاط التجاري',
            'is_trade' => true,
        ]);
        DB::table('warehouses')->where('code', '5')->update([
            'name' => 'قباري',
            'is_trade' => false,
        ]);
        DB::table('warehouses')->where('code', '6')->update([
            'name' => 'المزارع',
            'is_trade' => true,
        ]);
        $oldFactoryFeed = DB::table('warehouses')->where('code', '7')->first();
        if ($oldFactoryFeed) {
            DB::table('warehouses')->where('id', $oldFactoryFeed->id)->update([
                'name' => 'اعلاف المصنع',
                'is_trade' => false,
                'active' => true,
                'updated_at' => now(),
            ]);
        } else {
            DB::table('warehouses')->insert([
                'code' => '7',
                'name' => 'اعلاف المصنع',
                'is_trade' => false,
                'active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }
};
