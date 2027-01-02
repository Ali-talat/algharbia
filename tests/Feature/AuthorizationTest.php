<?php

namespace Tests\Feature;

use App\Livewire\InvoiceEntry;
use App\Livewire\VoucherEntry;
use App\Models\Invoice;
use App\Models\Item;
use App\Models\Party;
use App\Models\Treasury;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\InvoiceService;
use App\Services\PermissionCatalog;
use App\Services\VoucherService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AuthorizationTest extends TestCase
{
    use RefreshDatabase;

    private User $creator;
    private User $owner;
    private User $manager;
    private User $accountant;
    private User $reader;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->owner = User::where('email', 'admin@algharbia.test')->firstOrFail();
        $this->creator = User::create([
            'name' => 'Site Creator Test',
            'email' => 'site-creator@example.test',
            'password' => 'password123',
            'role' => 'admin',
        ]);
        $this->creator->forceFill(['is_site_creator' => true])->save();
        $this->creator->syncRoles('Site Creator');
        $this->manager = $this->makeUser('manager@example.test', 'Manager');
        $this->accountant = $this->makeUser('accountant@example.test', 'Accountant');
        $this->reader = $this->makeUser('reader@example.test', 'User');
    }

    public function test_site_creator_has_access_to_user_and_permission_management(): void
    {
        $this->actingAs($this->creator)
            ->get(route('users'))
            ->assertOk()
            ->assertSee('user-management-hero', false)
            ->assertSee('إجمالي الحسابات')
            ->assertSee('قائمة المستخدمين')
            ->assertSee('إضافة مستخدم')
            ->assertSee($this->creator->email)
            ->assertSee($this->owner->email)
            ->assertSee('user-row-save-button', false)
            ->assertSee('user-row-delete-button', false)
            ->assertSee('هل أنت متأكد من حذف هذا المستخدم؟', false);

        $this->actingAs($this->creator)
            ->get(route('permissions.index'))
            ->assertOk()
            ->assertSee('الأدوار الحالية')
            ->assertSee('دليل الصلاحيات')
            ->assertSee('permission-catalog-group', false)
            ->assertSee('منشئ الموقع')
            ->assertSee('الصلاحيات المسندة');

        $this->actingAs($this->creator)->post(route('permissions.store'), [
            'name' => 'stock.adjust',
        ])->assertRedirect(route('permissions.index'));
        $this->assertDatabaseHas('permissions', ['name' => 'stock.adjust', 'guard_name' => 'web']);
    }

    public function test_owner_cannot_see_or_delete_site_creator_but_can_edit_his_account_directly(): void
    {
        $this->actingAs($this->owner)
            ->get(route('users'))
            ->assertOk()
            ->assertDontSee($this->creator->email)
            ->assertDontSee($this->creator->name);

        $creatorRole = Role::where('name', PermissionCatalog::SITE_CREATOR)->firstOrFail();
        $this->get(route('permissions.index'))
            ->assertOk()
            ->assertDontSee(PermissionCatalog::SITE_CREATOR)
            ->assertDontSee('منشئ الموقع');
        $this->put(route('permissions.roles.update', $creatorRole), [
            'name' => 'محاولة كشف الدور',
        ])->assertNotFound();
        $this->delete(route('permissions.roles.destroy', $creatorRole))->assertNotFound();

        $this->put(route('users.update', $this->creator), [
            'name' => 'Updated creator account',
            'email' => 'updated-creator@example.test',
            'role' => 'Owner',
            'active' => '0',
        ])->assertRedirect();

        $this->delete(route('users.destroy', $this->creator))->assertForbidden();
        $this->assertDatabaseHas('users', [
            'id' => $this->creator->id,
            'name' => 'Updated creator account',
            'email' => 'updated-creator@example.test',
            'active' => 0,
            'is_site_creator' => 1,
        ]);
        $this->get(route('users'))
            ->assertOk()
            ->assertDontSee('updated-creator@example.test')
            ->assertDontSee('Updated creator account');
    }

    public function test_owner_has_site_creator_permissions_and_can_grant_them_with_custom_roles(): void
    {
        foreach (PermissionCatalog::all() as $permission) {
            $this->assertTrue($this->owner->can($permission), "Owner should have {$permission}");
        }

        $this->actingAs($this->owner)->post(route('permissions.store'), [
            'name' => 'inventory.audit',
        ])->assertRedirect(route('permissions.index'));

        $roleName = 'Full Access Test';
        $this->post(route('permissions.roles.store'), [
            'name' => $roleName,
            'permissions' => array_merge(PermissionCatalog::all(), ['inventory.audit']),
        ])->assertRedirect(route('permissions.index'));

        $this->post(route('users.store'), [
            'name' => 'مستخدم كامل الصلاحيات',
            'email' => 'full-access@example.test',
            'password' => 'password123',
            'role' => $roleName,
        ])->assertRedirect();

        $assignedUser = User::where('email', 'full-access@example.test')->firstOrFail();
        $this->assertTrue($assignedUser->hasRole($roleName));
        $this->assertTrue($assignedUser->can('permissions.create'));
        $this->assertTrue($assignedUser->can('inventory.audit'));
    }

    public function test_database_backup_is_visible_only_to_authorized_roles(): void
    {
        $this->actingAs($this->owner)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee(route('dashboard.database-backup'), false)
            ->assertSee('نسخة احتياطية');

        $this->actingAs($this->reader)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee(route('dashboard.database-backup'), false);

        $this->actingAs($this->reader)
            ->get(route('dashboard.database-backup'))
            ->assertForbidden();
    }

    public function test_user_menu_links_to_the_current_account_and_logs_out(): void
    {
        $this->actingAs($this->reader)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('data-user-menu', false)
            ->assertSee(route('account'), false)
            ->assertSee('حسابي')
            ->assertSee('تسجيل الخروج');

        $this->get(route('account'))
            ->assertOk()
            ->assertSee($this->reader->name)
            ->assertSee($this->reader->email)
            ->assertSee('name="name"', false)
            ->assertSee('name="email"', false)
            ->assertSee('name="password"', false)
            ->assertSee('مستخدم عادي');

        $this->put(route('account.update'), [
            'name' => 'اسم الحساب الجديد',
            'email' => 'updated-reader@example.test',
            'current_password' => 'wrong-password',
            'password' => 'newpassword123',
            'password_confirmation' => 'newpassword123',
        ])->assertSessionHasErrors('current_password');

        $this->put(route('account.update'), [
            'name' => 'اسم الحساب الجديد',
            'email' => 'updated-reader@example.test',
            'current_password' => 'password123',
            'password' => 'newpassword123',
            'password_confirmation' => 'newpassword123',
        ])->assertRedirect(route('account'));

        $updatedUser = $this->reader->fresh();
        $this->assertSame('اسم الحساب الجديد', $updatedUser->name);
        $this->assertSame('updated-reader@example.test', $updatedUser->email);
        $this->assertTrue(Hash::check('newpassword123', $updatedUser->password));

        $this->post(route('logout'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_manager_can_run_operational_work_but_cannot_manage_users_or_permissions(): void
    {
        $this->actingAs($this->manager)
            ->get(route('parties'))
            ->assertOk();

        $this->post(route('parties.store'), [
            'name' => 'عميل المدير',
            'phone' => '',
            'address' => '',
            'opening_balance' => 0,
        ])->assertRedirect();

        $this->get(route('users'))->assertForbidden();
        $this->get(route('permissions.index'))->assertForbidden();
        $this->post(route('users.store'), [
            'name' => 'غير مسموح',
            'email' => 'blocked@example.test',
            'password' => 'password123',
            'role' => 'User',
        ])->assertForbidden();
    }

    public function test_accountant_can_create_and_edit_invoices_but_cannot_cancel_them(): void
    {
        $invoice = $this->createSale();
        $payload = [
            'type' => 'sale',
            'date' => $invoice->date->toDateString(),
            'party_id' => $invoice->party_id,
            'warehouse_id' => $invoice->warehouse_id,
            'payment_type' => 'credit',
            'lines' => [[
                'item_id' => $invoice->lines->first()->item_id,
                'qty' => 2,
                'price' => 12,
                'discount' => 0,
            ]],
            'discount' => 0,
        ];

        $this->actingAs($this->accountant)
            ->put(route('invoices.update', $invoice), $payload)
            ->assertRedirect();

        $this->post(route('invoices.cancel', $invoice), ['reason' => 'محاولة إلغاء'])
            ->assertForbidden();

        $this->assertTrue($this->accountant->can('sales.create'));
        $this->assertTrue($this->accountant->can('sales.edit'));
        $this->assertFalse($this->accountant->can('sales.delete'));
    }

    public function test_regular_user_is_read_only_on_pages_and_backend_actions(): void
    {
        $this->actingAs($this->reader)
            ->get(route('parties'))
            ->assertOk()
            ->assertDontSee('إضافة عميل / مورد');

        $this->get(route('reports'))->assertOk();
        $this->get(route('invoices.create', 'sale'))->assertForbidden();
        $this->get(route('users'))->assertForbidden();
        $this->get(route('permissions.index'))->assertForbidden();
        $this->post(route('parties.store'), ['name' => 'غير مسموح'])->assertForbidden();
    }

    public function test_users_cannot_assign_themselves_privileges_or_assign_site_creator_role(): void
    {
        $this->actingAs($this->reader)->post(route('users.store'), [
            'name' => 'تصعيد',
            'email' => 'elevated@example.test',
            'password' => 'password123',
            'role' => 'Owner',
        ])->assertForbidden();

        $this->actingAs($this->owner)->post(route('users.store'), [
            'name' => 'منشئ إضافي',
            'email' => 'second-creator@example.test',
            'password' => 'password123',
            'role' => 'Site Creator',
        ])->assertSessionHasErrors('role');

        $this->assertDatabaseMissing('users', ['email' => 'elevated@example.test']);
        $this->assertDatabaseMissing('users', ['email' => 'second-creator@example.test']);
    }

    public function test_livewire_actions_enforce_permissions_independently_of_the_page(): void
    {
        Livewire::actingAs($this->reader)
            ->test(InvoiceEntry::class, ['type' => 'sale'])
            ->call('store', ['type' => 'sale'])
            ->assertForbidden();

        Livewire::actingAs($this->reader)
            ->test(VoucherEntry::class, ['type' => 'receipt'])
            ->call('pinTreasury')
            ->assertForbidden();

        $voucher = app(VoucherService::class)->create([
            'type' => 'receipt',
            'date' => '2026-10-15',
            'party_id' => Party::firstOrFail()->id,
            'treasury_id' => Treasury::firstOrFail()->id,
            'amount' => 10,
        ]);

        Livewire::actingAs($this->accountant)
            ->test(VoucherEntry::class, ['type' => 'receipt'])
            ->call('cancelVoucher', $voucher->id, 'محاولة إلغاء')
            ->assertForbidden();
    }

    public function test_invoice_write_permissions_use_submitted_type_and_original_type_when_editing(): void
    {
        $role = Role::create(['name' => 'Sales Creator Purchase Editor', 'guard_name' => 'web']);
        $role->givePermissionTo(['sales.create', 'purchases.edit']);
        $actor = $this->makeUser('sales-purchase-editor@example.test', $role->name);

        $invoice = $this->actingAs($this->owner)->createSale();

        $this->actingAs($actor)
            ->post(route('invoices.store'), ['type' => 'purchase'])
            ->assertForbidden();

        $this->post(route('invoices.check'), ['type' => 'purchase'])
            ->assertForbidden();

        $this->post(route('invoices.check'), [
            'type' => 'purchase',
            'editing' => $invoice->id,
        ])->assertForbidden();

        $this->put(route('invoices.update', $invoice), [
            'type' => 'purchase',
        ])->assertForbidden();
    }

    public function test_login_endpoint_is_throttled_after_five_attempts(): void
    {
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post('/login', [
                'email' => 'unknown@example.test',
                'password' => 'incorrect-password',
            ])->assertRedirect();
        }

        $this->post('/login', [
            'email' => 'unknown@example.test',
            'password' => 'incorrect-password',
        ])->assertTooManyRequests();
    }

    public function test_livewire_store_cannot_use_edit_permission_to_create_an_invoice(): void
    {
        $role = Role::create(['name' => 'Sales Editor Only', 'guard_name' => 'web']);
        $role->givePermissionTo('sales.edit');
        $actor = $this->makeUser('sales-editor-only@example.test', $role->name);
        $invoice = $this->actingAs($this->owner)->createSale();

        Livewire::actingAs($actor)
            ->test(InvoiceEntry::class, ['type' => 'sale'])
            ->call('store', ['type' => 'sale', 'editing' => $invoice->id])
            ->assertForbidden();
    }

    public function test_logout_clears_user_scoped_sticky_treasury_session_state(): void
    {
        $sessionKey = 'voucher_sticky_treasury_user_'.$this->owner->id;

        $this->actingAs($this->owner)
            ->withSession([$sessionKey => Treasury::firstOrFail()->id])
            ->post(route('logout'))
            ->assertRedirect(route('login'))
            ->assertSessionMissing($sessionKey);

        $this->assertGuest();
    }

    private function makeUser(string $email, string $roleName): User
    {
        $user = User::create([
            'name' => $roleName.' Test',
            'email' => $email,
            'password' => 'password123',
            'role' => $roleName === 'Manager' ? 'admin' : 'accountant',
        ]);
        $user->syncRoles($roleName);

        return $user;
    }

    private function createSale(): Invoice
    {
        $warehouse = Warehouse::where('is_trade', false)->firstOrFail();

        return app(InvoiceService::class)->create([
            'type' => 'sale',
            'date' => '2026-10-01',
            'party_id' => Party::firstOrFail()->id,
            'warehouse_id' => $warehouse->id,
            'payment_type' => 'credit',
            'lines' => [[
                'item_id' => Item::firstOrFail()->id,
                'qty' => 1,
                'price' => 10,
                'discount' => 0,
            ]],
            'discount' => 0,
        ]);
    }
}
