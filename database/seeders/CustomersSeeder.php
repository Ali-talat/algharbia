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
            2 => 'محمد رسمي الفا فيد',
            3 => 'المرعي احمد عايد',
            4 => 'عبدالوهاب البدري',
            5 => 'السيد ابوشريف',
            6 => 'محمود حافظ',
            7 => 'ابراهيم مجدي الاسلاميه',
            8 => 'مصنع الفنار محمد الشيخ',
            9 => 'سامي الشيخ علف',
            10 => 'مصنع بست فيت',
            11 => 'الدسوقي عبد النبي',
            12 => 'علاء الزلباني',
            13 => 'فاروق عامر',
            14 => 'عادل ابو علفه',
            15 => 'احمد عماره',
            16 => 'عادل الاشطل',
            17 => 'محمود عيد',
            18 => 'جمال النشرتي',
            19 => 'حسن عوض',
            20 => 'ايجيبت فيد',
            21 => 'محمد جاجا',
            22 => 'سامح عبدالغفار',
            23 => 'عبدالله النفيلي',
            24 => 'محمد معروف',
            25 => 'محمد الكفراوي',
            26 => 'محمد حامد',
            27 => 'محمود عباس',
            28 => 'احمد عوض',
            29 => 'حماده حسني الجمل',
            30 => 'صفوت رزق',
            31 => 'السيد القرموطي',
            32 => 'محمد ابوليله',
            33 => 'جورج سعد',
            34 => 'علي رومانه',
            35 => 'السيد رومانه',
            36 => 'احمد سامي غاز',
            37 => 'السيد الشرقاوي',
            38 => 'شريف عوض',
            39 => 'شركه الصالحيه للدواجن',
            40 => 'احمد عبدالله',
            41 => 'عزالدين فهمي',
            42 => 'عنتر الخياط',
            43 => 'عادل الشرقاوي',
            44 => 'طه اسماعيل',
            45 => 'الفاباك شكاير',
            46 => 'مصطفي رومانه',
            47 => 'شركه الفرات',
            48 => 'عماد سمعان',
            49 => 'سامي عايد',
            50 => 'مصطفي عبدالرازق',
            51 => 'كرولس فرج',
            52 => 'حسام حشكل',
            53 => 'ناجي عوض المصريه',
            54 => 'غازي عيسي',
            55 => 'مصنع المغربي',
            56 => 'مصنع الشهاب',
            57 => 'مصنع الدوليه',
            58 => 'مصنع النهار',
            59 => 'د الشربيني فارما',
            60 => 'احمد البلتاجي',
            61 => 'مصنع الاسكندريه الحديدي',
            62 => 'مصنع الحمد',
            63 => 'علي الشيخ',
            64 => 'محمد خليل القرنشاوي',
            65 => 'خالد حمزه',
            66 => 'ياسر قمر',
            67 => 'سامح سولار سامح متولي',
            68 => 'مصنع النجوم محمد زكي',
            69 => 'سامح حجازي خامات',
            70 => 'عمرو زيان',
            71 => 'كرولس سعد',
            72 => 'اشرف الدنف',
            73 => 'طارق نصر',
            74 => 'د معتز شمسيه كايرو مصر',
            75 => 'اشرف ماهر',
            76 => 'مصطفي شرف',
            77 => 'افاق',
            78 => 'صلاح',
            79 => 'المنشاوي',
            80 => 'اسامه عبدالرحمن',
            81 => 'ابراهيم النجار',
            82 => 'محمد السعيد ك',
            83 => 'د محمود سعيد ك',
            84 => 'مصطفي سمير ك',
            85 => 'محمد الشيخ',
            86 => 'فارس الجيار',
            87 => 'عصام شاهين',
            88 => 'علي طنطاوي',
            89 => 'د محمد الغريب',
            90 => 'صادق ابوالعز',
            91 => 'شركه الحريه',
            92 => 'مصنع الممتاز',
            93 => 'المعرض',
            94 => 'محمد نافع',
            95 => 'طارق هلا',
            96 => 'احمد الساعي',
            97 => 'محمد الدسوقي',
            98 => 'عادل النجار',
            99 => 'رمضان فكري',
            100 => 'شريف البرماوي',
            101 => 'احمد البرماوي',
            102 => 'مصنع الندي هادي قوره',
            103 => 'محمود راضي نوح',
            104 => 'صبري حسن',
            105 => 'مصنع الفريد',
            106 => 'مصنع الاعظميه',
            107 => 'هاني رفائيل',
            108 => 'محمد المقدم',
            109 => 'علاء حماده',
            110 => 'احمد فايد',
            111 => 'فارس عمرو عبدالعزيز',
            112 => 'ابانوب مجدي',
            113 => 'محمود عبدالجواد شكاير',
            114 => 'احمد يونس',
            115 => 'احمد حفني',
            116 => 'محمد النحاس',
            117 => 'رمزي نوفل',
            118 => 'شركه التوحيد',
            119 => 'د حمدي',
            120 => 'عباس الطوخي',
            121 => 'محمد الجمل الصالحي',
            122 => 'شركه الحرمين محمد السعيد',
            123 => 'دالتكس - ايمن طعيمه',
            124 => 'ابراهيم زلط',
            125 => 'نجوم الوادي',
            126 => 'صموائيل',
            127 => 'اسامه عبدالعال',
            128 => 'كرولس طلعت',
            129 => 'عمرو حمزه',
            130 => 'سعد النادي',
            131 => 'محمود الصيفي نشاره',
            132 => 'مصنع السلمانيه',
            133 => 'ماستر فيد محمد جاجا',
            134 => 'موسي ابوبكر',
            135 => 'مصنع ام جي',
            136 => 'الحاج الغريب',
            137 => 'السيد عبدالحميد (السيد احمد )',
            138 => 'ابراهيم ابوريه',
            139 => 'شركه البنا',
            140 => 'فارما ورلد',
            141 => 'ايجيبت ميد',
            142 => 'د حمدان',
            143 => 'اربكو ميد',
            144 => 'ايفرفيت',
            145 => 'انتر فيت ايجبت',
            146 => 'مفرح الصعيدي',
            147 => 'كينافيت',
            148 => 'كايرو ميد',
            149 => 'حسام السمان',
            150 => 'في ام دي انترميديكافت',
            151 => 'العاشر',
            152 => 'احمد خطاب',
            153 => 'محمد حماد انترناشيونال',
            154 => 'مهندس وليد البنا',
            155 => 'حازم العيسوي',
            156 => 'مصنع بلادي',
            157 => 'مصنع الفجر',
            158 => 'د احمد درويش',
            159 => 'عثمان العيساوي',
            160 => 'الشيخ امير',
            161 => 'د بيتر',
            162 => 'فيد ميكس',
            163 => 'مصر لامهات الدواجن',
            164 => 'صبحي معروف',
            165 => 'رضا عباده',
            166 => 'الشركه الاماراتيه',
            167 => 'هيثم الصعيدي',
            168 => 'احمد الشبراوي',
            169 => 'محمد نور',
            170 => 'عمرو النمكي',
            171 => 'ايهاب البنداري',
            172 => 'محمد هجرس',
            173 => 'وائل عرفه',
            174 => 'عمرو سلام',
            175 => 'يحي النحاس',
            176 => 'مصنع ابو هاشم',
            177 => 'د ياسر قاسم',
            178 => 'ياسر مسعود',
            179 => 'عبدالرحمن زغلول',
            180 => 'سنابل الخير',
            181 => 'السيد العيوطي',
            182 => 'فيد ميكزر',
            183 => 'نوفل للاعلاف',
            184 => 'محمد النجومي',
            185 => 'مزرعه ابو خفاجي',
            186 => 'مزرعه عبد المعطي',
            187 => 'مزرعه سامي سعد',
            188 => 'مزرعه هندي',
            189 => 'مزرعه مختار',
            190 => 'مزرعه التهامي',
            191 => 'مزرعه نشيل',
            192 => 'الحاج طارق',
            193 => 'احمد طارق',
            194 => 'محمد طارق',
            195 => 'مصطفي طارق',
            196 => 'مروان محمد طارق',
            197 => 'المعمل',
            198 => 'المجزر',
            199 => 'المدشه',
            200 => 'المصنع توب فيد',
            201 => 'شركه الدقهليه',
            202 => 'شركه بوستون',
            203 => 'شركه كابو',
            204 => 'شركه الصوفي',
            205 => 'شركه الحديدي',
            206 => 'طارق حكم',
            207 => 'نماء مصر',
            208 => 'مالتي فيتا',
            209 => 'شركه دلتا مصر',
            210 => 'شركه ابوعايشه',
            211 => 'شركه البركه',
            212 => 'شركه النور خامات',
            213 => 'شركه النور زيوت',
            214 => 'شركه هاني فورتريد',
            215 => 'المجد صويا وزيوت جولدن اويل',
            216 => 'محمد هلال انتر فارما',
            217 => 'القاهره للدواجن',
            218 => 'شركه ابوالنجا',
            219 => 'عبد السلام حجازي',
            220 => 'شركه التوبه',
            221 => 'شركه فؤاد عياد',
            222 => 'احمد ابوحسين',
            223 => 'هاني مظهر',
            224 => 'شركه الكنانه',
            225 => 'علاء صادوحه',
            226 => 'شركه الوادي',
            227 => 'محمد الصالحي',
            228 => 'الكنانه خامات',
            229 => 'شركه الخوالقه',
            230 => 'عماد الحديني',
            231 => 'عمرو عبدالعزيز',
            232 => 'محمد صالح شركه الهنا',
            233 => 'شركه قباء',
            234 => 'شركه نيو كايرو',
            235 => 'اسماعيل عايد',
            236 => 'توب تريد حسن دراز',
            237 => 'نادر فؤاد شركه الوفاء',
            238 => 'عزت غازي',
            239 => 'مصطفي داود',
            240 => 'المقبي للاثتثمار',
            241 => 'السيد الغنيمي',
            242 => 'احمد شكري هيكل',
            243 => 'المهندسون المتحدون',
            244 => 'احمد الطوبجي',
            245 => 'الايمان - حماده محمد اضافات اعلاف',
            246 => 'شركه المصباح للبلاستك',
            247 => 'شركه اربكو فيد',
            248 => 'عباس غازي مصنع رابح',
            249 => 'سامح مالتي فيتا \ سامح السرجاني',
            250 => 'ياسر الخواي / احمد الخولي',
            251 => 'ايمن سميه نشاره شركه كيان',
            252 => 'شركه كيان',
            253 => 'شركه كيروفيست',
            254 => 'الوطنيه لمنتجات الذره',
            255 => 'عوض الجوهري',
            256 => 'عبده ابوعايشه الاصيل',
            257 => 'الدولايه للحاصلات الزراعيه',
            258 => 'شركه المروه',
            259 => 'محمد السلاموني',
            260 => 'شركه مكه',
            261 => 'شركه صلاح عطيه',
            262 => 'حاتم الزغبي',
            263 => 'الشركه المتحده للزيوت',
            264 => 'كريم توكيل',
            265 => 'ياسر مسعود',
            266 => 'شركه ريكاز',
            267 => 'شركه حورس',
        ];

        if (count($customers) !== 267 || array_keys($customers) !== range(1, 267)) {
            throw new RuntimeException('قائمة العملاء يجب أن تحتوي الأرقام من 1 إلى 267 دون نقص.');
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
