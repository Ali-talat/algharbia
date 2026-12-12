<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('warehouses')->where('code', '4')->update(['is_trade' => true]);
    }

    public function down(): void
    {
        DB::table('warehouses')->where('code', '4')->update(['is_trade' => false]);
    }
};
