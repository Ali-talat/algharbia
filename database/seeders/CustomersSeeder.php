<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class CustomersSeeder extends Seeder
{
    public function run(): void
    {
        $customers = [
            1 => 'مصنع الرضوان',
            2 => 'محمد رسمي ألفا فيد رسمي نصر',
            3 => 'المرعي أحمد عايد',
            4 => 'عبدالوهاب البدري',
            5 => 'السيد أبو شريف',
            6 => 'محمود حافظ',
            7 => 'إبراهيم مجدي الإسلامية',
            8 => 'مصنع الفنار محمد الشيخ',
            9 => 'سامي الشيخ علف',
            10 => 'مصنع بست فيت',
            11 => 'الدسوقي عبد النبي',
            12 => 'علاء الزلباني / محمد الزلباني',
            13 => 'فارق عامر',
            14 => 'عادل أبو علفة',
            15 => 'أحمد عمارة',
            16 => 'عادل الأشطل',
            17 => 'محمود عيد',
            18 => 'جمال النشرتي',
            19 => 'حسن عوض',
            20 => 'إيجيبت فيد',
            21 => 'محمد جاجا',
            22 => 'سامح عبدالغفار',
            23 => 'عبدالله النفيلي',
            24 => 'محمد معروف',
            25 => 'محمد الكفراوي',
            26 => 'محمد حامد',
            27 => 'محمود عباس',
            28 => 'أحمد عوض',
            29 => 'حمادة حسني الجمل',
            30 => 'صفوت رزق',
            31 => 'السيد القرموطي',
            32 => 'محمد أبوليلة',
            33 => 'جورج سعد',
            34 => 'علي رومانه',
            35 => 'السيد رومانه',
            36 => 'أحمد سامي غاز',
            37 => 'السيد الشرقاوي',
            38 => 'شريف عوض',
            39 => 'شركة الصالحية للدواجن',
            40 => 'أحمد عبدالله',
            41 => 'عزالدين فهمي',
            42 => '(محمد) عنتر الخياط',
            43 => 'عادل الشرقاوي',
            44 => 'طه إسماعيل',
            45 => 'الفاباك شكاير',
            46 => 'مصطفى رومانه',
            47 => 'شركة الفرات',
            48 => 'عماد سمعان / مصر لإضافات الأعلاف',
            49 => 'سامي عايد',
            50 => 'مصطفى عبدالرازق',
            51 => 'كرولس فرج',
            52 => 'حسام حشكل',
            53 => 'ناجي عوض المصرية',
            54 => 'غازي عيسى',
            55 => 'مصنع المغربي',
            56 => 'مصنع الشهاب',
            57 => 'مصنع الدولية',
            58 => 'مصنع النهار - أحمد صبحي',
            59 => 'د. الشربيني فارما',
            60 => 'أحمد البلتاجي',
            61 => 'مصنع الإسكندرية الحديدي',
            62 => 'مصنع الحمد / محمد الحافي',
            63 => 'علي الشيخ',
            64 => 'محمد خليل القرنشاوي',
            65 => 'خالد حمزة',
            66 => 'ياسر قمر',
            67 => 'سامح سولار سامح متولي',
            68 => 'مصنع النجوم محمد زكي',
            69 => 'محمد الكاشف',
            70 => 'سامح حجازي خامات',
            71 => 'احمد خطاب',
            72 => 'محمد حماد انترناشيونال',
            73 => 'مهندس وليد البنا',
            74 => 'حازم العيسوي',
            75 => 'مصنع بلادي',
            76 => 'مصنع الفجر',
            77 => 'د احمد درويش',
            78 => 'عثمان العيساوي',
            79 => 'الشيخ امير',
            80 => 'د بيتر',
            81 => 'فيد ميكس',
            82 => 'مصر لامهات الدواجن',
            83 => 'صبحي معروف',
            84 => 'رضا عباده',
            85 => 'الشركه الاماراتيه',
            86 => 'هيثم الصعيدي',
            87 => 'احمد الشبراوي',
            88 => 'محمد نور',
            89 => 'عمرو النمكي',
            90 => 'ايهاب البنداري',
            91 => 'محمد هجرس',
            92 => 'وائل عرفه',
            93 => 'عمرو سلام',
            94 => 'يحي النحاس',
            95 => 'مصنع ابو هاشم',
            96 => 'د ياسر قاسم',
            97 => 'ياسر مسعود',
            98 => 'عبدالرحمن زغلول',
            99 => 'سنابل الخير',
            100 => 'السيد العيوطي',
        ];

        if (count($customers) !== 100 || array_keys($customers) !== range(1, 100)) {
            throw new RuntimeException('قائمة العملاء يجب أن تحتوي الأرقام من 1 إلى 100 دون نقص.');
        }

        $summary = DB::transaction(function () use ($customers): array {
            $partyIds = DB::table('parties')->pluck('id')->map(fn ($id) => (int) $id)->all();
            $invoiceIds = DB::table('invoices')->whereIn('party_id', $partyIds)->pluck('id')->map(fn ($id) => (int) $id)->all();
            $voucherIds = DB::table('vouchers')->whereIn('party_id', $partyIds)->pluck('id')->map(fn ($id) => (int) $id)->all();

            $stockMovementIds = $this->includeDependents(
                'stock_movements',
                'reversal_of',
                DB::table('stock_movements')->whereIn('invoice_id', $invoiceIds)->pluck('id')->map(fn ($id) => (int) $id)->all()
            );
            $stockNets = empty($stockMovementIds) ? collect() : DB::table('stock_movements')
                ->select('item_id', 'warehouse_id')
                ->selectRaw("SUM(CASE WHEN direction = 'in' THEN qty ELSE -qty END) AS net_qty")
                ->whereIn('id', $stockMovementIds)
                ->groupBy('item_id', 'warehouse_id')
                ->get();

            $treasuryRoots = DB::table('treasury_transactions')
                ->where(function ($query) use ($invoiceIds, $voucherIds): void {
                    $query->where(function ($query) use ($invoiceIds): void {
                        $query->where('source_type', 'invoice')->whereIn('source_id', $invoiceIds);
                    })->orWhere(function ($query) use ($voucherIds): void {
                        $query->where('source_type', 'voucher')->whereIn('source_id', $voucherIds);
                    });
                })
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->all();
            $treasuryTransactionIds = $this->includeDependents('treasury_transactions', 'reversal_of', $treasuryRoots);

            foreach ($stockNets as $movement) {
                $stock = DB::table('stocks')
                    ->where('item_id', $movement->item_id)
                    ->where('warehouse_id', $movement->warehouse_id)
                    ->first();

                if (! $stock) {
                    throw new RuntimeException("رصيد المخزون غير موجود للصنف {$movement->item_id} والمخزن {$movement->warehouse_id}.");
                }

                DB::table('stocks')
                    ->where('id', $stock->id)
                    ->update(['qty' => round((float) $stock->qty - (float) $movement->net_qty, 3)]);
            }

            $logTypes = [
                'App\\Models\\Party',
                'App\\Models\\Invoice',
                'App\\Models\\Voucher',
            ];
            $activityLogQuery = DB::table('activity_logs')->where(function ($query) use ($logTypes, $partyIds, $invoiceIds, $voucherIds): void {
                $query->where(function ($query) use ($logTypes, $partyIds): void {
                    $query->where('loggable_type', $logTypes[0])->whereIn('loggable_id', $partyIds);
                })->orWhere(function ($query) use ($logTypes, $invoiceIds): void {
                    $query->where('loggable_type', $logTypes[1])->whereIn('loggable_id', $invoiceIds);
                })->orWhere(function ($query) use ($logTypes, $voucherIds): void {
                    $query->where('loggable_type', $logTypes[2])->whereIn('loggable_id', $voucherIds);
                });
            });
            $activityLogCount = $activityLogQuery->count();
            $activityLogQuery->delete();

            $invoiceLineCount = DB::table('invoice_lines')->whereIn('invoice_id', $invoiceIds)->count();
            DB::table('invoice_lines')->whereIn('invoice_id', $invoiceIds)->delete();
            $this->deleteDependentsFirst('stock_movements', 'reversal_of', $stockMovementIds);
            $this->deleteDependentsFirst('treasury_transactions', 'reversal_of', $treasuryTransactionIds);

            $externalLinkedReferences = DB::table('invoices')
                ->whereIn('linked_invoice_id', $invoiceIds)
                ->whereNotIn('id', $invoiceIds)
                ->update(['linked_invoice_id' => null]);

            if ($invoiceIds !== []) {
                DB::table('invoices')->whereIn('id', $invoiceIds)->update(['linked_invoice_id' => null]);
                DB::table('invoices')->whereIn('id', $invoiceIds)->delete();
            }
            if ($voucherIds !== []) {
                DB::table('vouchers')->whereIn('id', $voucherIds)->delete();
            }
            $deletedParties = $partyIds === [] ? 0 : DB::table('parties')->whereIn('id', $partyIds)->delete();

            $now = now();
            $rows = [];
            foreach ($customers as $id => $name) {
                $rows[] = [
                    'id' => $id,
                    'code' => (string) $id,
                    'name' => $name,
                    'opening_balance' => 0,
                    'active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
            DB::table('parties')->insert($rows);

            if (DB::getDriverName() === 'pgsql') {
                DB::statement("SELECT setval(pg_get_serial_sequence('parties', 'id'), COALESCE((SELECT MAX(id) FROM parties), 1), true)");
            }

            return [
                'parties' => $deletedParties,
                'invoices' => count($invoiceIds),
                'invoice_lines' => $invoiceLineCount,
                'vouchers' => count($voucherIds),
                'stock_movements' => count($stockMovementIds),
                'treasury_transactions' => count($treasuryTransactionIds),
                'activity_logs' => $activityLogCount,
                'external_links_cleared' => $externalLinkedReferences,
                'customers_added' => count($rows),
            ];
        });

        foreach ($summary as $table => $count) {
            $this->command?->info($table.': '.$count);
        }
    }

    /**
     * Include rows linked by a self-referencing foreign key, such as reversals.
     *
     * @param  array<int, int>  $rootIds
     * @return array<int, int>
     */
    private function includeDependents(string $table, string $foreignKey, array $rootIds): array
    {
        $ids = array_values(array_unique($rootIds));

        do {
            $children = $ids === [] ? [] : DB::table($table)
                ->whereIn($foreignKey, $ids)
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->all();
            $nextIds = array_values(array_unique(array_merge($ids, $children)));
            $changed = count($nextIds) !== count($ids);
            $ids = $nextIds;
        } while ($changed);

        return $ids;
    }

    /**
     * Delete rows from leaves toward roots to respect self-referencing foreign keys.
     *
     * @param  array<int, int>  $ids
     */
    private function deleteDependentsFirst(string $table, string $foreignKey, array $ids): void
    {
        $remaining = array_fill_keys($ids, true);

        while ($remaining !== []) {
            $currentIds = array_map('intval', array_keys($remaining));
            $referencedParents = DB::table($table)
                ->whereIn($foreignKey, $currentIds)
                ->whereIn('id', $currentIds)
                ->pluck($foreignKey)
                ->map(fn ($id) => (int) $id)
                ->all();
            $parentsWithChildren = array_fill_keys($referencedParents, true);
            $leaves = array_values(array_diff($currentIds, array_keys($parentsWithChildren)));

            if ($leaves === []) {
                throw new RuntimeException("تعذر ترتيب حذف السجلات المرتبطة ذاتيًا في جدول {$table}.");
            }

            DB::table($table)->whereIn('id', $leaves)->delete();
            foreach ($leaves as $id) {
                unset($remaining[$id]);
            }
        }
    }
}
