<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\DashboardController;
use App\Http\Controllers\Api\V1\FinanceController;
use App\Http\Controllers\Api\V1\HandoverController;
use App\Http\Controllers\Api\V1\MasterDataController;
use App\Http\Controllers\Api\V1\OperationController;
use App\Http\Controllers\Api\V1\PaymentController;
use App\Http\Controllers\Api\V1\PilgrimController;
use App\Http\Controllers\Api\V1\RegistrationController;
use App\Http\Controllers\OcrController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| HaramainOS REST API v1 (Flutter & External Clients)
|--------------------------------------------------------------------------
*/
Route::prefix('v1')->name('api.v1.')->group(function () {
    // Public endpoints (App branding & Login)
    Route::get('/app-config', [AuthController::class, 'appConfig'])->name('app-config');
    Route::post('/auth/login', [AuthController::class, 'login'])->name('auth.login');

    // Authenticated endpoints (Bearer Token)
    Route::middleware('api.token')->group(function () {
        // Auth & Profile
        Route::get('/auth/me', [AuthController::class, 'me'])->name('auth.me');
        Route::post('/auth/logout', [AuthController::class, 'logout'])->name('auth.logout');

        // OCR KTP (Gemini AI)
        Route::post('/ocr/scan', [OcrController::class, 'scan'])->name('ocr.scan');

        // Dashboard & Quick Lookup 360°
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard.index');
        Route::get('/dashboard/quick-search', [DashboardController::class, 'quickSearch'])->name('dashboard.quick-search');
        Route::get('/dashboard/pilgrims/{pilgrim}/summary', [DashboardController::class, 'pilgrimSummary'])->name('dashboard.pilgrim-summary');
        Route::get('/dashboard/packages/{package}/monitor', [DashboardController::class, 'packageMonitor'])->name('dashboard.package-monitor');
        Route::get('/dashboard/savings', [DashboardController::class, 'savings'])->name('dashboard.savings');

        // Data Jemaah & Paspor
        Route::get('/pilgrims/lookup-nik', [PilgrimController::class, 'lookupByNik'])->name('pilgrims.lookup-nik');
        Route::get('/pilgrims/search', [PilgrimController::class, 'search'])->name('pilgrims.search');
        Route::get('/pilgrims', [PilgrimController::class, 'index'])->name('pilgrims.index');
        Route::post('/pilgrims', [PilgrimController::class, 'store'])->name('pilgrims.store');
        Route::get('/pilgrims/{pilgrim}', [PilgrimController::class, 'show'])->name('pilgrims.show');
        Route::put('/pilgrims/{pilgrim}', [PilgrimController::class, 'update'])->name('pilgrims.update');
        Route::post('/pilgrims/{pilgrim}/passports', [PilgrimController::class, 'storePassport'])->name('pilgrims.passports.store');
        Route::post('/pilgrims/{pilgrim}/passports/{passport}/activate', [PilgrimController::class, 'activatePassport'])->name('pilgrims.passports.activate');

        // Registrasi Jemaah & Upload Foto Dokumen
        Route::get('/registrations', [RegistrationController::class, 'index'])->name('registrations.index');
        Route::get('/registrations/{registration}', [RegistrationController::class, 'show'])->name('registrations.show');
        Route::post('/registrations/{registration}/equipment-documents/{registrationEquipment}', [RegistrationController::class, 'updateEquipmentDocument'])->name('registrations.equipment-documents.update');

        // Kwitansi & Share WhatsApp
        Route::get('/payments', [PaymentController::class, 'index'])->name('payments.index');
        Route::get('/payments/{payment}', [PaymentController::class, 'show'])->name('payments.show');
        Route::get('/payments/{payment}/share-link', [PaymentController::class, 'shareLink'])->name('payments.share-link');

        // Operasional Paket
        Route::get('/operations', [OperationController::class, 'index'])->name('operations.index');
        Route::put('/operations/registrations/{registration}', [OperationController::class, 'updateRegistrationOps'])->name('operations.registrations.update');

        // Serah Terima Barang
        Route::get('/handovers', [HandoverController::class, 'index'])->name('handovers.index');
        Route::get('/handovers/{handover}', [HandoverController::class, 'show'])->name('handovers.show');

        // Pembelian, Inventori, Biaya Paket, Jurnal, Laporan (6 Tab), & Log Aktivitas
        Route::get('/purchases', [FinanceController::class, 'purchases'])->name('purchases.index');
        Route::get('/purchases/{purchase}', [FinanceController::class, 'purchaseShow'])->name('purchases.show');
        Route::get('/inventory', [FinanceController::class, 'inventory'])->name('inventory.index');
        Route::get('/expenses', [FinanceController::class, 'expenses'])->name('expenses.index');
        Route::get('/journals', [FinanceController::class, 'journals'])->name('journals.index');
        Route::get('/reports/{tab}', [FinanceController::class, 'reportTab'])->name('reports.tab');
        Route::get('/activity-logs', [FinanceController::class, 'activityLogs'])->name('activity-logs.index');

        // Master Data
        Route::prefix('master')->name('master.')->group(function () {
            Route::get('/packages', [MasterDataController::class, 'packages'])->name('packages.index');
            Route::get('/packages/{package}', [MasterDataController::class, 'packageShow'])->name('packages.show');
            Route::get('/equipment', [MasterDataController::class, 'equipment'])->name('equipment.index');
            Route::get('/equipment/{equipment}', [MasterDataController::class, 'equipmentShow'])->name('equipment.show');
            Route::get('/suppliers', [MasterDataController::class, 'suppliers'])->name('suppliers.index');
            Route::get('/payment-methods', [MasterDataController::class, 'paymentMethods'])->name('payment-methods.index');
            Route::get('/expense-types', [MasterDataController::class, 'expenseTypes'])->name('expense-types.index');
            Route::get('/coa', [MasterDataController::class, 'coa'])->name('coa.index');
            Route::get('/immigration-offices', [MasterDataController::class, 'immigrationOffices'])->name('immigration-offices.index');
        });
    });
});

