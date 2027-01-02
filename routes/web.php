<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\AccountController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DatabaseBackupController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\MasterController;
use App\Http\Controllers\PermissionController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\VoucherController;
use Illuminate\Support\Facades\Route;

Route::get('/login', [AuthController::class, 'form'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1');

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/account', [AccountController::class, 'show'])->name('account');
    Route::put('/account', [AccountController::class, 'update'])->name('account.update');
    Route::get('/', DashboardController::class)->middleware('permission:dashboard.view')->name('dashboard');
    Route::post('/dashboard/business-date', [DashboardController::class, 'setBusinessDate'])->middleware('permission:dashboard.view')->name('dashboard.business-date');
    Route::get('/dashboard/database-backup', [DatabaseBackupController::class, 'download'])->middleware('permission:database.backup')->name('dashboard.database-backup');
    Route::get('/search-document', [DashboardController::class, 'searchDocument'])->name('search.document');
    Route::get('/search-party', [DashboardController::class, 'searchParty'])->middleware('permission:parties.view')->name('search.party');
    Route::get('/search-party/suggestions', [DashboardController::class, 'partySuggestions'])->middleware('permission:parties.view')->name('search.party.suggestions');

    Route::get('/edits', [MasterController::class, 'edits'])->middleware('permission:edits.view')->name('edits.index');
    Route::get('/edits/{type}', [MasterController::class, 'editCategory'])
        ->middleware('permission:edits.view')
        ->whereIn('type', ['parties', 'items', 'treasuries', 'warehouses'])
        ->name('edits.category');
    Route::put('/edits/{type}', [MasterController::class, 'updateName'])
        ->middleware('permission:edits.view')
        ->whereIn('type', ['parties', 'items', 'treasuries', 'warehouses'])
        ->name('edits.update');

    Route::get('/parties', [MasterController::class, 'parties'])->middleware('permission:parties.view')->name('parties');
    Route::post('/parties', [MasterController::class, 'partyStore'])->middleware('permission:parties.create')->name('parties.store');
    Route::post('/parties/quick', [MasterController::class, 'partyQuickStore'])->middleware('permission:parties.create')->name('parties.quick-store');
    Route::put('/parties/{party}', [MasterController::class, 'partyUpdate'])->middleware('permission:parties.edit')->name('parties.update');
    Route::get('/items', [MasterController::class, 'items'])->middleware('permission:products.view')->name('items');
    Route::post('/items', [MasterController::class, 'itemStore'])->middleware('permission:products.create')->name('items.store');
    Route::put('/items/{item}', [MasterController::class, 'itemUpdate'])->middleware('permission:products.edit')->name('items.update');
    Route::get('/warehouses', [MasterController::class, 'warehouses'])->middleware('permission:warehouses.view')->name('warehouses');
    Route::post('/warehouses', [MasterController::class, 'warehouseStore'])->middleware('permission:warehouses.create')->name('warehouses.store');
    Route::get('/treasuries', [MasterController::class, 'treasuries'])->middleware('permission:treasuries.view')->name('treasuries');
    Route::post('/treasuries', [MasterController::class, 'treasuryStore'])->middleware('permission:treasuries.create')->name('treasuries.store');
    Route::get('/users', [UserController::class, 'index'])->middleware('permission:users.view')->name('users');
    Route::post('/users', [UserController::class, 'store'])->middleware('permission:users.create')->name('users.store');
    Route::put('/users/{user}', [UserController::class, 'update'])->middleware('permission:users.edit')->name('users.update');
    Route::delete('/users/{user}', [UserController::class, 'destroy'])->middleware('permission:users.delete')->name('users.destroy');

    Route::get('/permissions', [PermissionController::class, 'index'])->middleware('permission:permissions.view')->name('permissions.index');
    Route::post('/permissions/roles', [PermissionController::class, 'storeRole'])->middleware('permission:roles.create')->name('permissions.roles.store');
    Route::put('/permissions/roles/{role}', [PermissionController::class, 'updateRole'])->middleware('permission:roles.edit')->name('permissions.roles.update');
    Route::delete('/permissions/roles/{role}', [PermissionController::class, 'destroyRole'])->middleware('permission:roles.delete')->name('permissions.roles.destroy');
    Route::post('/permissions', [PermissionController::class, 'store'])->middleware('permission:permissions.create')->name('permissions.store');
    Route::put('/permissions/{permission}', [PermissionController::class, 'update'])->middleware('permission:permissions.edit')->name('permissions.update');
    Route::delete('/permissions/{permission}', [PermissionController::class, 'destroy'])->middleware('permission:permissions.delete')->name('permissions.destroy');

    Route::get('/invoices/list/{side}', [InvoiceController::class, 'index'])->middleware('document.permission:invoice,view')->name('invoices.index');
    Route::get('/invoices/new/{type}', [InvoiceController::class, 'create'])->middleware('document.permission:invoice,create')->name('invoices.create');
    Route::post('/invoices', [InvoiceController::class, 'store'])->middleware('document.permission:invoice,write')->name('invoices.store');
    Route::post('/invoices/check', [InvoiceController::class, 'check'])->middleware('document.permission:invoice,write')->name('invoices.check');
    Route::get('/invoices/list/{side}/pdf', [InvoiceController::class, 'exportListPdf'])->middleware('document.permission:invoice,view')->name('invoices.export-list');
    Route::get('/invoices/{invoice}/pdf', [InvoiceController::class, 'exportPdf'])->middleware('document.permission:invoice,view')->name('invoices.pdf');
    Route::get('/invoices/{invoice}', [InvoiceController::class, 'show'])->middleware('document.permission:invoice,view')->name('invoices.show');
    Route::get('/invoices/{invoice}/edit', [InvoiceController::class, 'edit'])->middleware('document.permission:invoice,edit')->name('invoices.edit');
    Route::put('/invoices/{invoice}', [InvoiceController::class, 'update'])->middleware('document.permission:invoice,edit')->name('invoices.update');
    Route::post('/invoices/{invoice}/cancel', [InvoiceController::class, 'cancel'])->middleware('document.permission:invoice,delete')->name('invoices.cancel');

    Route::get('/vouchers/{type}', [VoucherController::class, 'index'])->whereIn('type', ['receipt', 'payment'])->middleware('document.permission:voucher,view')->name('vouchers.index');
    Route::post('/vouchers', [VoucherController::class, 'store'])->middleware('document.permission:voucher,create')->name('vouchers.store');
    Route::post('/vouchers/{voucher}/cancel', [VoucherController::class, 'cancel'])->middleware('document.permission:voucher,delete')->name('vouchers.cancel');
    Route::post('/vouchers/{voucher}/cheque', [VoucherController::class, 'cheque'])->middleware('document.permission:voucher,edit')->name('vouchers.cheque');
    Route::post('/transfers', [VoucherController::class, 'transferStore'])->middleware('permission:transfers.create')->name('transfers.store');
    Route::post('/transfers/{transfer}/cancel', [VoucherController::class, 'transferCancel'])->middleware('permission:transfers.delete')->name('transfers.cancel');

    Route::get('/reports', [ReportController::class, 'index'])->middleware('permission:reports.view')->name('reports');
    Route::get('/reports/sales-by-item', [ReportController::class, 'salesByItem'])->middleware('permission:reports.view')->name('reports.sales-by-item');
    Route::get('/reports/purchases-by-item', [ReportController::class, 'purchasesByItem'])->middleware('permission:reports.view')->name('reports.purchases-by-item');
    Route::get('/reports/sales-by-customer', [ReportController::class, 'salesByCustomer'])->middleware('permission:reports.view')->name('reports.sales-by-customer');
    Route::get('/reports/purchases-by-supplier', [ReportController::class, 'purchasesBySupplier'])->middleware('permission:reports.view')->name('reports.purchases-by-supplier');
    Route::get('/reports/party-statement/pdf', [ReportController::class, 'partyStatementPdf'])->middleware('permission:reports.view')->name('reports.party-statement.pdf');
    Route::get('/reports/item-card/pdf', [ReportController::class, 'itemCardPdf'])->middleware('permission:reports.view')->name('reports.item-card.pdf');
    Route::get('/reports/{key}', [ReportController::class, 'show'])->middleware('permission:reports.view')->name('reports.show');
});
