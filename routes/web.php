<?php

use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CoaController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DocumentTypeController;
use App\Http\Controllers\EquipmentController;
use App\Http\Controllers\ExpenseTypeController;
use App\Http\Controllers\HandoverController;
use App\Http\Controllers\ImportCenterController;
use App\Http\Controllers\InstallController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\JournalController;
use App\Http\Controllers\OcrController;
use App\Http\Controllers\OperationalPrintController;
use App\Http\Controllers\PackageController;
use App\Http\Controllers\PackageExpenseController;
use App\Http\Controllers\PackageOperationController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\PaymentMethodController;
use App\Http\Controllers\PilgrimController;
use App\Http\Controllers\PrintController;
use App\Http\Controllers\PurchaseController;
use App\Http\Controllers\RegistrationController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\SupplierController;
use Illuminate\Support\Facades\Route;

// Web Installer Routes (accessible only before storage/installed exists)
Route::prefix('install')->name('install.')->middleware('redirect.installed')->group(function () {
    Route::get('/', [InstallController::class, 'index'])->name('index');
    Route::post('/test-connection', [InstallController::class, 'testConnection'])->name('test');
    Route::post('/run', [InstallController::class, 'install'])->name('run');
});

// Application Routes (requires installation)
Route::middleware('ensure.installed')->group(function () {
    Route::get('/', function () {
        return auth()->check()
            ? redirect()->route('dashboard')
            : redirect()->route('login');
    });

    Route::middleware('guest')->group(function () {
        Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
        Route::post('/login', [AuthController::class, 'login'])->name('login.post');
    });

    // Tautan publik bertoken HMAC untuk berbagi PDF Kwitansi ke WhatsApp
    Route::get('/share/payment/{payment}', [PrintController::class, 'sharedPayment'])
        ->name('share.payment');

    Route::middleware('auth')->group(function () {
        Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
        Route::get('/dashboard/quick-search', [DashboardController::class, 'quickSearch'])->name('dashboard.quick-search');
        Route::get('/dashboard/pilgrims/{pilgrim}/summary', [DashboardController::class, 'pilgrimSummary'])->name('dashboard.pilgrim-summary');
        Route::get('/dashboard/packages/{package}/monitor', [DashboardController::class, 'packageMonitor'])->name('dashboard.package-monitor');

        // Data Jemaah & Paspor (Historical Tracking + OCR KTP / AI Gemini)
        Route::post('/ocr/scan', [OcrController::class, 'scan'])->name('ocr.scan');
        Route::get('/pilgrims/lookup-nik', [PilgrimController::class, 'lookupByNik'])->name('pilgrims.lookup-nik');
        Route::get('/pilgrims/search', [PilgrimController::class, 'search'])->name('pilgrims.search');
        Route::get('/pilgrims/import-template', [PilgrimController::class, 'downloadHistoricalTemplate'])->name('pilgrims.import-template');
        Route::post('/pilgrims/import-xlsx', [PilgrimController::class, 'importHistoricalXlsx'])->name('pilgrims.import-xlsx');
        Route::get('/pilgrims', [PilgrimController::class, 'index'])->name('pilgrims.index');
        Route::get('/pilgrims/create', [PilgrimController::class, 'create'])->name('pilgrims.create');
        Route::post('/pilgrims', [PilgrimController::class, 'store'])->name('pilgrims.store');
        Route::get('/pilgrims/{pilgrim}', [PilgrimController::class, 'show'])->name('pilgrims.show');
        Route::get('/pilgrims/{pilgrim}/edit', [PilgrimController::class, 'edit'])->name('pilgrims.edit');
        Route::put('/pilgrims/{pilgrim}', [PilgrimController::class, 'update'])->name('pilgrims.update');
        Route::post('/pilgrims/{pilgrim}/passports', [PilgrimController::class, 'storePassport'])->name('pilgrims.passports.store');
        Route::post('/pilgrims/{pilgrim}/passports/{passport}/activate', [PilgrimController::class, 'activatePassport'])->name('pilgrims.passports.activate');

        // Operasional Keberangkatan Per Paket (Matriks, Roomlist, Block Seat, ID Card Kemenhaj & Paspor)
        Route::get('/operations', [PackageOperationController::class, 'index'])->name('operations.index');
        Route::post('/operations/{package}/room-seat', [PackageOperationController::class, 'saveRoomSeat'])->name('operations.room-seat.save');
        Route::post('/operations/{package}/idcard-luggage', [PackageOperationController::class, 'saveIdCardLuggage'])->name('operations.idcard-luggage.save');
        Route::post('/operations/{package}/vaccines', [PackageOperationController::class, 'saveVaccines'])->name('operations.vaccines.save');
        Route::post('/operations/{package}/easy-passport', [PackageOperationController::class, 'saveEasyPassport'])->name('operations.easy-passport.save');
        Route::post('/operations/registrations/{registration}/document/{equipmentItem}', [PackageOperationController::class, 'saveDocument'])->name('operations.document.save');

        // Transaksi Pendaftaran, Checklist Dokumen & Ganti Paket
        Route::get('/registrations', [RegistrationController::class, 'index'])->name('registrations.index');
        Route::get('/registrations/create', [RegistrationController::class, 'create'])->name('registrations.create');
        Route::post('/registrations', [RegistrationController::class, 'store'])->name('registrations.store');
        Route::get('/registrations/{registration}', [RegistrationController::class, 'show'])->name('registrations.show');
        Route::post('/registrations/{registration}/documents/{document}', [RegistrationController::class, 'updateDocument'])->name('registrations.documents.update');
        Route::post('/registrations/{registration}/equipment-documents/{registrationEquipment}', [RegistrationController::class, 'updateEquipmentDocument'])->name('registrations.equipment-documents.update');
        Route::post('/registrations/{registration}/switch-package', [RegistrationController::class, 'switchPackage'])->name('registrations.switch-package');
        Route::post('/registrations/{registration}/passport', [RegistrationController::class, 'attachPassport'])->name('registrations.passport.attach');
        Route::post('/registrations/{registration}/health-declaration', [RegistrationController::class, 'saveHealthDeclaration'])->name('registrations.health-declaration.save');
        Route::post('/registrations/{registration}/room-type', [RegistrationController::class, 'updateRoomType'])->name('registrations.room-type.update');

        // Serah Terima Perlengkapan Parsial (+ Foto Bukti)
        Route::get('/handovers', [HandoverController::class, 'index'])->name('handovers.index');
        Route::get('/handovers/create', [HandoverController::class, 'create'])->name('handovers.create');
        Route::post('/handovers', [HandoverController::class, 'store'])->name('handovers.store');
        Route::get('/handovers/{handover}', [HandoverController::class, 'show'])->name('handovers.show');

        // Faktur Pembelian Multi-Item & Inventori (In / Out / Saldo)
        Route::get('/purchases', [PurchaseController::class, 'index'])->name('purchases.index');
        Route::get('/purchases/create', [PurchaseController::class, 'create'])->name('purchases.create');
        Route::post('/purchases', [PurchaseController::class, 'store'])->name('purchases.store');
        Route::get('/purchases/{purchase}', [PurchaseController::class, 'show'])->name('purchases.show');

        Route::get('/inventory', [InventoryController::class, 'index'])->name('inventory.index');

        // Keuangan: Pembayaran Jemaah & Kas Keluar Biaya Paket
        Route::get('/payments', [PaymentController::class, 'index'])->name('payments.index');
        Route::get('/payments/create', [PaymentController::class, 'create'])->name('payments.create');
        Route::post('/payments', [PaymentController::class, 'store'])->name('payments.store');

        Route::get('/expenses', [PackageExpenseController::class, 'index'])->name('expenses.index');
        Route::post('/expenses', [PackageExpenseController::class, 'store'])->name('expenses.store');

        // Jurnal Umum, Kas Awal, Mutasi Kas/Bank & Biaya Umum Kantor
        Route::get('/journals', [JournalController::class, 'index'])->name('journals.index');
        Route::get('/journals/create', [JournalController::class, 'create'])->name('journals.create');
        Route::post('/journals/general-expense', [JournalController::class, 'storeGeneralExpense'])->name('journals.store.general-expense');
        Route::post('/journals/opening-balance', [JournalController::class, 'storeOpeningBalance'])->name('journals.store.opening-balance');
        Route::post('/journals/transfer', [JournalController::class, 'storeTransfer'])->name('journals.store.transfer');
        Route::post('/journals/manual', [JournalController::class, 'storeManual'])->name('journals.store.manual');

        // Cetak PDF & Export Manifest
        Route::prefix('print')->name('print.')->group(function () {
            Route::get('/registration/{registration}', [PrintController::class, 'registration'])->name('registration');
            Route::get('/payment/{payment}', [PrintController::class, 'payment'])->name('payment');
            Route::get('/handover/{handover}', [PrintController::class, 'handover'])->name('handover');
            Route::get('/manifest/{package}/pdf', [PrintController::class, 'manifestPdf'])->name('manifest.pdf');
            Route::get('/manifest/{package}/csv', [PrintController::class, 'manifestCsv'])->name('manifest.csv');

            // Export & Cetak Operasional Keberangkatan (SISKOPATUH, Maskapai, Roomlist, Seat, Stiker, Surat Paspor)
            Route::get('/ops/{package}/siskopatuh-xlsm', [OperationalPrintController::class, 'siskopatuhXlsm'])->name('ops.siskopatuh.xlsm');
            Route::get('/ops/{package}/siskopatuh-csv', [OperationalPrintController::class, 'siskopatuhCsv'])->name('ops.siskopatuh.csv');
            Route::get('/ops/{package}/manifest-xlsx', [OperationalPrintController::class, 'manifestXlsx'])->name('ops.manifest.xlsx');
            Route::get('/ops/{package}/airline-manifest-csv', [OperationalPrintController::class, 'airlineManifestCsv'])->name('ops.airline-manifest.csv');
            Route::get('/ops/{package}/idcard-luggage-csv', [OperationalPrintController::class, 'idCardLuggageCsv'])->name('ops.idcard.csv');
            Route::get('/ops/{package}/shortage-csv', [OperationalPrintController::class, 'shortageCsv'])->name('ops.shortage.csv');
            Route::get('/ops/{package}/roomlist-pdf', [OperationalPrintController::class, 'roomListPdf'])->name('ops.roomlist.pdf');
            Route::get('/ops/{package}/blockseat-pdf', [OperationalPrintController::class, 'blockSeatPdf'])->name('ops.blockseat.pdf');
            Route::get('/ops/{package}/stickers-pdf', [OperationalPrintController::class, 'luggageStickersPdf'])->name('ops.stickers.pdf');
            Route::get('/ops/{package}/attendance-pdf', [OperationalPrintController::class, 'attendancePdf'])->name('ops.attendance.pdf');
            Route::get('/ops/{package}/name-labels-pdf', [OperationalPrintController::class, 'nameLabelsPdf'])->name('ops.name-labels.pdf');
            Route::get('/ops/{package}/room-doors-pdf', [OperationalPrintController::class, 'roomDoorsPdf'])->name('ops.room-doors.pdf');
            Route::get('/ops/{package}/easy-passport-pdf', [OperationalPrintController::class, 'easyPassportPdf'])->name('ops.easy-passport.pdf');
            Route::get('/ops/{package}/rekom-passport-pdf', [OperationalPrintController::class, 'rekomPassportPdf'])->name('ops.rekom-passport.pdf');
            Route::get('/ops/{package}/surat-kuasa-pdf', [OperationalPrintController::class, 'suratKuasaPdf'])->name('ops.surat-kuasa.pdf');
            Route::get('/ops/{package}/surat-pernyataan-pdf', [OperationalPrintController::class, 'suratPernyataanPdf'])->name('ops.surat-pernyataan.pdf');
            Route::get('/ops/{package}/surat-penambahan-nama-pdf', [OperationalPrintController::class, 'suratPenambahanNamaPdf'])->name('ops.surat-penambahan-nama.pdf');
            Route::get('/ops/{package}/surat-orang-tua-pdf', [OperationalPrintController::class, 'suratOrangTuaPdf'])->name('ops.surat-orang-tua.pdf');
        });

        // Laporan Keuangan, Jemaah & Operasional (6 Tab Independen + Cetak Chrome + CSV)
        Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
        Route::get('/reports/data/{tab}', [ReportController::class, 'data'])->name('reports.data');
        Route::get('/reports/print/{tab}', [ReportController::class, 'print'])->name('reports.print');
        Route::get('/reports/csv/{tab}', [ReportController::class, 'csv'])->name('reports.csv');

        // Master Data & Akuntansi (COA)
        Route::prefix('master')->group(function () {
            Route::get('/coa', [CoaController::class, 'index'])->name('coa.index');
            Route::post('/coa', [CoaController::class, 'store'])->name('coa.store');
            Route::put('/coa/{coa}', [CoaController::class, 'update'])->name('coa.update');
            Route::delete('/coa/{coa}', [CoaController::class, 'destroy'])->name('coa.destroy');

            Route::get('/payment-methods', [PaymentMethodController::class, 'index'])->name('payment-methods.index');
            Route::post('/payment-methods', [PaymentMethodController::class, 'store'])->name('payment-methods.store');
            Route::put('/payment-methods/{paymentMethod}', [PaymentMethodController::class, 'update'])->name('payment-methods.update');

            Route::get('/expense-types', [ExpenseTypeController::class, 'index'])->name('expense-types.index');
            Route::post('/expense-types', [ExpenseTypeController::class, 'store'])->name('expense-types.store');
            Route::put('/expense-types/{expenseType}', [ExpenseTypeController::class, 'update'])->name('expense-types.update');

            Route::get('/document-types', [DocumentTypeController::class, 'index'])->name('document-types.index');
            Route::post('/document-types', [DocumentTypeController::class, 'store'])->name('document-types.store');
            Route::put('/document-types/{documentType}', [DocumentTypeController::class, 'update'])->name('document-types.update');

            Route::get('/suppliers', [SupplierController::class, 'index'])->name('suppliers.index');
            Route::post('/suppliers', [SupplierController::class, 'store'])->name('suppliers.store');
            Route::put('/suppliers/{supplier}', [SupplierController::class, 'update'])->name('suppliers.update');

            Route::get('/equipment', [EquipmentController::class, 'index'])->name('equipment.index');
            Route::post('/equipment', [EquipmentController::class, 'store'])->name('equipment.store');
            Route::put('/equipment/{equipment}', [EquipmentController::class, 'update'])->name('equipment.update');
            Route::get('/equipment/{equipment}', [EquipmentController::class, 'show'])->name('equipment.show');
            Route::post('/equipment/{equipment}/purchase', [EquipmentController::class, 'purchaseStock'])->name('equipment.purchase');

            Route::get('/packages', [PackageController::class, 'index'])->name('packages.index');
            Route::get('/packages/create', [PackageController::class, 'create'])->name('packages.create');
            Route::post('/packages', [PackageController::class, 'store'])->name('packages.store');
            Route::get('/packages/{package}/edit', [PackageController::class, 'edit'])->name('packages.edit');
            Route::put('/packages/{package}', [PackageController::class, 'update'])->name('packages.update');
            Route::post('/packages/{package}/depart', [PackageController::class, 'markDeparted'])->name('packages.depart');
        });

        // Sistem: Pusat Import Data, Log Aktivitas & Pengaturan
        Route::get('/import', [ImportCenterController::class, 'index'])->name('import.index');
        Route::post('/import/documents', [ImportCenterController::class, 'importDocuments'])->name('import.documents');
        Route::post('/import/operational', [ImportCenterController::class, 'importOperational'])->name('import.operational');
        Route::get('/import/stock-template', [ImportCenterController::class, 'downloadStockTemplate'])->name('import.stock-template');
        Route::post('/import/stock', [ImportCenterController::class, 'importStock'])->name('import.stock');

        Route::get('/activity-logs', [ActivityLogController::class, 'index'])->name('activity-logs.index');
        Route::get('/settings', [SettingController::class, 'index'])->name('settings.index');
        Route::post('/settings/travel', [SettingController::class, 'updateTravel'])->name('settings.travel.update');
        Route::post('/settings/immigration-offices', [SettingController::class, 'storeImmigrationOffice'])->name('settings.immigration.store');
        Route::put('/settings/immigration-offices/{office}', [SettingController::class, 'updateImmigrationOffice'])->name('settings.immigration.update');
        Route::delete('/settings/immigration-offices/{office}', [SettingController::class, 'destroyImmigrationOffice'])->name('settings.immigration.destroy');
        Route::post('/settings/reset-data', [SettingController::class, 'resetTransactionalData'])->name('settings.reset-data');

        // Manajemen User (Menu Terpisah)
        Route::get('/users', [SettingController::class, 'users'])->name('users.index');
        Route::post('/settings/users', [SettingController::class, 'storeUser'])->name('settings.users.store');
        Route::post('/settings/users/{user}/toggle', [SettingController::class, 'toggleUser'])->name('settings.users.toggle');

        // Pembaruan Sistem HaramainOS (Menu Terpisah)
        Route::get('/system-update', [SettingController::class, 'systemUpdate'])->name('system-update.index');
        Route::post('/settings/system-update/check', [SettingController::class, 'checkSystemUpdate'])->name('settings.system-update.check');
        Route::post('/settings/system-update/apply', [SettingController::class, 'applySystemUpdate'])->name('settings.system-update.apply');
    });
});
