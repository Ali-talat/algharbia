<?php

namespace Database\Seeders;

use App\Models\Item;
use App\Models\Party;
use App\Models\Treasury;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::firstOrCreate(['email' => 'admin@algharbia.test'], ['name' => 'مدير النظام', 'password' => 'ChangeMe123!', 'role' => 'admin']);
        $this->call(PermissionSeeder::class);

        foreach ([['مخزن الخامات', 'مخزن الخامات والأعلاف', false], ['مخزن الأدوية', 'مخزن الأدوية والمستلزمات', false], ['مخزن النشاط التجاري', 'مخزن افتراضي — رصيده دائمًا صفر', true], ['مخزن المزارع', '', true], ['مخزن قباري', '', false], ['مخزن المصنع', '', false]] as $n => [$name, $loc, $trade]) {
            Warehouse::updateOrCreate(
                ['code' => (string) ($n + 1)],
                ['name' => $name, 'location' => $loc ?: null, 'is_trade' => $trade, 'active' => true]
            );
        }
        Warehouse::whereNotIn('code', ['1', '2', '3', '4', '5', '6'])->update(['active' => false]);
        foreach ([['الخزينة الرئيسية', 'cash', 120000], ['بنك مصر - الحساب الجاري', 'bank', 500000], ['خزينة المصنع', 'cash', 10000]] as $n => [$name, $kind, $open]) {
            Treasury::firstOrCreate(['code' => (string) ($n + 1)], ['name' => $name, 'kind' => $kind, 'opening_balance' => $open]);
        }
        foreach ([['ذرة صفراء', 'خامات أعلاف', 'كجم', 20000], ['فول صويا 44%', 'خامات أعلاف', 'كجم', 25000], ['نخالة قمح', 'خامات أعلاف', 'كجم', 5000], ['مركز بروتين 52%', 'خامات أعلاف', 'كجم', 3000], ['مضاد حيوي (أموكسيسيلين)', 'أدوية', 'عبوة', 100], ['فيتامينات مذابة بالماء', 'أدوية', 'لتر', 80], ['لقاح نيوكاسل', 'أدوية', 'عبوة', 150]] as $n => [$name, $cat, $unit, $min]) {
            Item::firstOrCreate(['code' => (string) ($n + 1)], ['name' => $name, 'category' => $cat, 'unit' => $unit, 'min_qty' => $min]);
        }
        foreach (['شركة الشروق للأعلاف', 'مصنع الدلتا للأدوية', 'مزارع الوادي', 'مزرعة النور', 'أحمد عبد الله', 'مزرعة السلام', 'مزرعة الأمل'] as $n => $name) {
            Party::firstOrCreate(['code' => (string) ($n + 1)], ['name' => $name]);
        }
    }
}
