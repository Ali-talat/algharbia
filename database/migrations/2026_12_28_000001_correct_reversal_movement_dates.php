<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['treasury_transactions', 'stock_movements'] as $table) {
            DB::table($table)
                ->whereNotNull('reversal_of')
                ->orderBy('id')
                ->chunkById(500, function ($reversals) use ($table) {
                    foreach ($reversals as $reversal) {
                        $date = DB::table($table)->where('id', $reversal->reversal_of)->value('date');
                        if ($date !== null && $date !== $reversal->date) {
                            DB::table($table)->where('id', $reversal->id)->update(['date' => $date]);
                        }
                    }
                });
        }
    }

    public function down(): void
    {
    }
};
