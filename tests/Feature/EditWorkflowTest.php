<?php

namespace Tests\Feature;

use App\Models\Item;
use App\Models\Party;
use App\Models\Treasury;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\Support;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EditWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->actingAs(User::firstOrFail());
    }

    public function test_records_can_be_searched_selected_and_renamed_from_edit_pages(): void
    {
        $records = [
            ['type' => 'parties', 'table' => 'parties', 'record' => Party::firstOrFail()],
            ['type' => 'items', 'table' => 'items', 'record' => Item::firstOrFail()],
            ['type' => 'treasuries', 'table' => 'treasuries', 'record' => Treasury::firstOrFail()],
            ['type' => 'warehouses', 'table' => 'warehouses', 'record' => Warehouse::firstOrFail()],
        ];

        $this->get(route('edits.index'))
            ->assertOk()
            ->assertSee('العملاء والموردون')
            ->assertSee('الأصناف')
            ->assertSee('الخزائن والبنوك')
            ->assertSee('المخازن');

        foreach ($records as $entry) {
            $type = $entry['type'];
            $record = $entry['record'];
            $newName = 'اسم تجريبي '.$type;

            $this->get(route('edits.category', ['type' => $type, 'q' => $record->name]))
                ->assertOk()
                ->assertSee($record->name)
                ->assertSee('اختر السجل الذي تريد تعديله');

            $this->get(route('edits.category', [
                'type' => $type,
                'q' => $record->name,
                'record_id' => $record->getKey(),
            ]))->assertOk()->assertSee('الاسم الجديد');

            $this->put(route('edits.update', $type), [
                'record_id' => $record->getKey(),
                'name' => $newName,
            ])->assertRedirect()->assertSessionHas('ok', 'تم حفظ التعديل بنجاح.');

            $this->assertDatabaseHas($entry['table'], [
                'id' => $record->getKey(),
                'name' => $newName,
            ]);
        }
    }

    public function test_search_shows_all_similar_party_names_for_selection(): void
    {
        $first = Party::create(['code' => Support::nextCode('parties'), 'name' => 'عميل متشابه ألف']);
        $second = Party::create(['code' => Support::nextCode('parties'), 'name' => 'عميل متشابه باء']);

        $this->get(route('edits.category', ['type' => 'parties', 'q' => 'عميل متشابه']))
            ->assertOk()
            ->assertSee($first->name)
            ->assertSee($second->name);
    }
}
