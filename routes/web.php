<?php

use App\Models\Incoming;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ShopController;
use App\Http\Controllers\PriceController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\IncomingController;
use App\Http\Controllers\InvestorController;
use App\Http\Controllers\OperatorController;
use App\Http\Controllers\PurchaseController;
use App\Http\Controllers\SpendingController;
use App\Http\Controllers\TestPumpController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LabaKotorController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\LabaBersihController;
use App\Http\Controllers\CorporationController;
use App\Http\Controllers\DailyReportController;
use App\Http\Controllers\ModalController;
use App\Http\Controllers\ProfitSharingController;
use App\Http\Controllers\KolektanController;
use App\Http\Controllers\CapitalRecapController;
use App\Http\Controllers\ShiftScheduleController;
use App\Http\Controllers\OperatorProfileController;
use App\Http\Controllers\FinanceCashflowController;
use App\Http\Controllers\BenchmarkingController;
use App\Http\Controllers\PayrollSystemController;
use App\Http\Controllers\PayrollOperatorAssignmentController;
use App\Http\Controllers\PayrollController;
use App\Http\Controllers\SoOrderController;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/



Route::get('login', [LoginController::class, 'index'])->name('login');
Route::post('login', [LoginController::class, 'authenticate'])->name('authenticate');
Route::match(['get', 'post', 'delete'], 'logout', [LoginController::class, 'logout'])->name('logout');

// 'auth.session' memutus sesi/cookie "ingat saya" lama otomatis ketika sandi user diganti.
Route::middleware(['auth', 'auth.session'])->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    // ── Khusus Super Admin: Akun Pusat, Admin Cabang, Master Pusat, Backdate, Penggajian ──
    Route::middleware('role:super-admin')->group(function () {
        Route::get('/admin/pengaturan-akun', [\App\Http\Controllers\AccountSettingController::class, 'edit'])->name('account.settings');
        Route::put('/admin/pengaturan-akun', [\App\Http\Controllers\AccountSettingController::class, 'update'])->name('account.settings.update');

        Route::resource('admins', \App\Http\Controllers\AdminController::class)->except(['show']);
        Route::post('admins/{admin}/toggle-status', [\App\Http\Controllers\AdminController::class, 'toggleStatus'])->name('admins.toggle-status');
    });

    Route::get('daily-reports/export-excel', [DailyReportController::class, 'exportExcel'])->name('daily-reports.export-excel');
    Route::get('daily-reports/export-pdf', [DailyReportController::class, 'exportPdf'])->name('daily-reports.export-pdf');
    Route::post('daily-reports/{dailyReport}/request-rain-edit', [DailyReportController::class, 'requestRainEdit'])->name('daily-reports.request-rain-edit');

    // ── Pemantauan Laporan Harian Super Admin (Template Rekap Harian Excel) ─────
    Route::middleware('role:super-admin')->group(function () {
        Route::get('/monitoring/daily-reports', [\App\Http\Controllers\DailyReportMonitoringController::class, 'index'])->name('monitoring.daily-reports');
        Route::get('/monitoring/daily-reports/data', [\App\Http\Controllers\DailyReportMonitoringController::class, 'getData'])->name('monitoring.daily-reports.data');
        Route::get('/monitoring/daily-reports/overview', [\App\Http\Controllers\DailyReportMonitoringController::class, 'getOverview'])->name('monitoring.daily-reports.overview');
        Route::get('/monitoring/daily-reports/export-excel', [\App\Http\Controllers\DailyReportMonitoringController::class, 'exportExcel'])->name('monitoring.daily-reports.export-excel');
        Route::post('/monitoring/daily-reports/validate-period', [\App\Http\Controllers\DailyReportMonitoringController::class, 'validatePeriod'])->name('monitoring.daily-reports.validate-period');
        Route::get('/monitoring/daily-reports/export-pdf', [\App\Http\Controllers\DailyReportMonitoringController::class, 'exportPdf'])->name('monitoring.daily-reports.export-pdf');
    });

    Route::resources([
        'incomings' => IncomingController::class,
        'test-pumps' => TestPumpController::class,
        'daily-reports' => DailyReportController::class,
        'spendings' => SpendingController::class,
    ]);

    // API: Daftar trip SO PENDING untuk Operator Penerimaan BBM
    Route::get('/api/so-orders/pending-trips', [SoOrderController::class, 'pendingTripsForShop'])->name('api.so-orders.pending-trips');
    Route::resource('prices', PriceController::class);
    Route::post('prices/confirm/{priceId?}', [\App\Http\Controllers\PriceController::class, 'confirmPriceChange'])->name('prices.confirm');

    // ── Fase C.1 — Approval & Lock Workflow Routes ────────────────────────────
    Route::get('/reports/approval', [\App\Http\Controllers\ReportApprovalController::class, 'index'])->name('reports.approval.index');
    Route::post('/reports/approval/transition-batch', [\App\Http\Controllers\ReportApprovalController::class, 'transitionBatch'])->name('reports.approval.transition-batch');
    Route::post('/reports/approval/lock-period', [\App\Http\Controllers\ReportApprovalController::class, 'lockPeriod'])->name('reports.approval.lock-period');
    Route::post('/reports/approval/reopen-period', [\App\Http\Controllers\ReportApprovalController::class, 'reopenPeriod'])->name('reports.approval.reopen-period');

    // ── Fase C.2 — Business Rule Registry Routes ──────────────────────────────
    Route::get('/business-rules', [\App\Http\Controllers\BusinessRuleController::class, 'index'])->name('business-rules.index');
    Route::post('/business-rules/version', [\App\Http\Controllers\BusinessRuleController::class, 'storeVersion'])->name('business-rules.version.store');

    // ── Fase C.3 — Payroll & THP Aggregation Routes ───────────────────────────
    Route::get('/payrolls/aggregation', [\App\Http\Controllers\PayrollAggregationController::class, 'index'])->name('payrolls.aggregation.index');
    Route::post('/payrolls/aggregation/generate', [\App\Http\Controllers\PayrollAggregationController::class, 'generate'])->name('payrolls.aggregation.generate');
    Route::post('/payrolls/aggregation/approve', [\App\Http\Controllers\PayrollAggregationController::class, 'approve'])->name('payrolls.aggregation.approve');
    Route::get('/payrolls/aggregation/slip/{detailId}', [\App\Http\Controllers\PayrollAggregationController::class, 'exportSlipPdf'])->name('payrolls.aggregation.slip');

    Route::get('operator/performa', [OperatorProfileController::class, 'index'])->name('operator.performa');
    Route::get('operator/presensi', [OperatorProfileController::class, 'presensi'])->name('operator.presensi');
    Route::post('operator/presensi', [OperatorProfileController::class, 'storePresensi'])->middleware('throttle:15,1')->name('operator.presensi.store');
    Route::get('operator/slip-gaji/{payrollDetail}/export-pdf', [OperatorProfileController::class, 'exportSlipPdf'])->name('operator.slip-gaji.pdf');

    Route::resource('employee-loans', \App\Http\Controllers\EmployeeLoanController::class)->only(['index', 'create', 'store']);
    Route::post('employee-loans/{employeeLoan}/approve', [\App\Http\Controllers\EmployeeLoanController::class, 'approve'])->name('employee-loans.approve');
    Route::post('employee-loans/{employeeLoan}/reject', [\App\Http\Controllers\EmployeeLoanController::class, 'reject'])->name('employee-loans.reject');
    Route::post('employee-loans/{employeeLoan}/pay-installment', [\App\Http\Controllers\EmployeeLoanController::class, 'payInstallment'])->name('employee-loans.pay-installment');
    Route::post('employee-loans/{employeeLoan}/pay-full', [\App\Http\Controllers\EmployeeLoanController::class, 'payFull'])->name('employee-loans.pay-full');
    Route::post('employee-loans/{employeeLoan}/update-tenor', [\App\Http\Controllers\EmployeeLoanController::class, 'updateTenor'])->name('employee-loans.update-tenor');

    // Lembur Operator & Approval Super Admin
    Route::get('overtime-requests', [\App\Http\Controllers\OvertimeRequestController::class, 'index'])->name('overtime-requests.index');
    Route::post('overtime-requests', [\App\Http\Controllers\OvertimeRequestController::class, 'store'])->name('overtime-requests.store');
    Route::post('overtime-requests/{overtimeRequest}/approve', [\App\Http\Controllers\OvertimeRequestController::class, 'approve'])->name('overtime-requests.approve');
    Route::post('overtime-requests/{overtimeRequest}/reject', [\App\Http\Controllers\OvertimeRequestController::class, 'reject'])->name('overtime-requests.reject');
    Route::delete('overtime-requests/{overtimeRequest}', [\App\Http\Controllers\OvertimeRequestController::class, 'destroy'])->name('overtime-requests.destroy');

    // Penyajian file dari storage/app/public dengan pengecekan otorisasi kepemilikan cabang/operator
    Route::get('storage-file/{path}', [\App\Http\Controllers\StorageFileController::class, 'serve'])
        ->where('path', '.*')
        ->name('storage.file');

    // Keep-alive & refresh CSRF token untuk form input panjang (seperti Grid Backdate)
    Route::get('csrf-refresh', function () {
        return response()->json(['token' => csrf_token()]);
    })->name('csrf.refresh');

    Route::middleware('role:super-admin,admin,investor')->group(function () {
        Route::resources([
            'operators' => OperatorController::class,
        ]);
        Route::delete('operators/{operator}/pas-foto', [OperatorController::class, 'deletePasFoto'])->name('operators.delete-pas-foto');
        Route::resource('shops', ShopController::class);

        // Jadwal Shift
        Route::resource('shift-schedules', ShiftScheduleController::class)->only(['index', 'create', 'store', 'update', 'destroy']);
        Route::post('shift-schedules/bulk', [ShiftScheduleController::class, 'bulkStore'])->name('shift-schedules.bulk');
        Route::post('shift-schedules/bulk-matrix', [ShiftScheduleController::class, 'bulkMatrixStore'])->name('shift-schedules.bulk-matrix');
        Route::post('shift-schedules/request-swap', [ShiftScheduleController::class, 'requestSwap'])->name('shift-schedules.request-swap');
        Route::post('shift-schedules/{shiftSchedule}/swap', [ShiftScheduleController::class, 'swap'])->name('shift-schedules.swap');
        Route::post('shift-templates', [\App\Http\Controllers\ShiftTemplateController::class, 'store'])->name('shift-templates.store');
        Route::put('shift-templates/{shiftTemplate}', [\App\Http\Controllers\ShiftTemplateController::class, 'update'])->name('shift-templates.update');
        Route::patch('shift-templates/{shiftTemplate}/toggle', [\App\Http\Controllers\ShiftTemplateController::class, 'toggleActive'])->name('shift-templates.toggle');
        Route::post('shift-swaps/{swap}/approve', [ShiftScheduleController::class, 'approveSwap'])->name('shift-swaps.approve');
        Route::post('shift-swaps/{swap}/reject', [ShiftScheduleController::class, 'rejectSwap'])->name('shift-swaps.reject');
    });

    // ── Keuangan, Laba, Modal, Profit Sharing, Backdate Read, & Master Pertashop (Super Admin & Investor; diblokir untuk Admin Cabang) ──
    Route::middleware('role:super-admin,investor')->group(function () {
        Route::get('/investor/dashboard', [\App\Http\Controllers\InvestorDashboardController::class, 'index'])->name('investor.dashboard');

        Route::post('monthly-reports/generate', [\App\Http\Controllers\MonthlyReportController::class, 'generateFromDailyReports'])->name('monthly-reports.generate');
        Route::post('monthly-reports/recalculate-cascade/{shop}', [\App\Http\Controllers\MonthlyReportController::class, 'recalculateCascade'])->name('monthly-reports.recalculate-cascade');
        Route::get('monthly-reports/{id}/export-pdf', [\App\Http\Controllers\MonthlyReportController::class, 'exportPdf'])->name('monthly-reports.export-pdf');
        Route::get('monthly-reports/{id}/download', [\App\Http\Controllers\MonthlyReportController::class, 'download'])->name('monthly-reports.download');
        Route::resource('monthly-reports', \App\Http\Controllers\MonthlyReportController::class)->only(['index', 'create', 'store', 'show', 'destroy']);

        // Sistem Penggajian: halaman index & download slip pdf bisa dilihat investor
        Route::get('payroll-systems', [PayrollSystemController::class, 'index'])->name('payroll-systems.index');
        Route::get('payroll-systems/by-shop/{shop}', [PayrollSystemController::class, 'byShop'])->name('payroll-systems.by-shop');
        Route::get('payroll-systems/defaults-by-shop/{shop}', [PayrollSystemController::class, 'defaultsByShop'])->name('payroll-systems.defaults-by-shop');
        Route::get('payroll/{payroll}/export-pdf', [PayrollController::class, 'exportPdf'])->name('payroll.export-pdf');

        // Laporan Keuangan & Kasflow
        Route::get('finance/cashflow', [FinanceCashflowController::class, 'index'])->name('finance.cashflow');

        // Laporan Keuangan Per Outlet
        Route::prefix('laba-kotor')->group(function () {
            Route::get('/', [LabaKotorController::class, 'index'])->name('laba-kotor.index');
            Route::get('/{shop_id}/{year_month}', [LabaKotorController::class, 'edit'])->name('laba-kotor.edit');
        });

        Route::prefix('laba-bersih')->group(function () {
            Route::get('/', [LabaBersihController::class, 'index'])->name('laba-bersih.index');
            Route::get('/{shop_id}/{year_month}', [LabaBersihController::class, 'edit'])->name('laba-bersih.edit');
            Route::post('/{shop_id}/{year_month}/alokasi_modal', [LabaBersihController::class, 'alokasi_modal'])->name('laba-bersih.alokasi-modal');
        });

        Route::prefix('modal')->group(function () {
            Route::get('/', [ModalController::class, 'index'])->name('modal.index');
            Route::post('/import-history', [ModalController::class, 'importHistory'])->name('modal.import-history');
            Route::get('/{shop_id}/{year_month}', [ModalController::class, 'edit'])->name('modal.edit');
        });

        Route::prefix('profit-sharing')->group(function () {
            Route::get('/', [ProfitSharingController::class, 'index'])->name('profit-sharing.index');
            Route::get('/{shop_id}/{year_month}', [ProfitSharingController::class, 'edit'])->name('profit-sharing.edit');
        });

        // Akses baca Arsip Backdate untuk switch Operasional Web | Arsip Backdate (termasuk Investor sesuai cabang miliknya)
        Route::get('backdate-excel-files/archive-data', [\App\Http\Controllers\BackdateExcelFileController::class, 'archiveData'])->name('backdate-excel-files.archive-data');
        Route::get('backdate-excel-files/investor-report', [\App\Http\Controllers\BackdateExcelFileController::class, 'investorReport'])->name('backdate-excel-files.investor-report');
        Route::get('backdate-excel-files/{backdateExcelFile}/download-pdf', [\App\Http\Controllers\BackdateExcelFileController::class, 'downloadPdf'])->whereNumber('backdateExcelFile')->name('backdate-excel-files.download-pdf');
        Route::get('backdate-excel-files/{backdateExcelFile}/download-report-excel', [\App\Http\Controllers\BackdateExcelFileController::class, 'downloadReportExcel'])->whereNumber('backdateExcelFile')->name('backdate-excel-files.download-report-excel');
        Route::get('backdate-excel-files/{backdateExcelFile}/download', [\App\Http\Controllers\BackdateExcelFileController::class, 'download'])->whereNumber('backdateExcelFile')->name('backdate-excel-files.download');
        Route::get('backdate-excel-files/{backdateExcelFile}', [\App\Http\Controllers\BackdateExcelFileController::class, 'show'])->whereNumber('backdateExcelFile')->name('backdate-excel-files.show');
    });

    // ── Operasional Cabang (Super Admin & Admin Cabang) ──
    Route::middleware('role:super-admin,admin')->group(function () {
        Route::resources([
            'purchases' => PurchaseController::class,
            'kolektans' => KolektanController::class,
            'investors' => InvestorController::class,
        ]);
        Route::get('investors/{investor}/export-pdf', [\App\Http\Controllers\InvestorController::class, 'exportPdf'])->name('investors.export-pdf');

        // ── Order SO Multi-Trip ──────────────────────────────────────────
        Route::resource('so-orders', SoOrderController::class);

        // Pusat Tindakan (Action Center)
        Route::get('action-center', [\App\Http\Controllers\ActionCenterController::class, 'index'])->name('action-center.index');
        Route::get('action-center/activity-logs', [\App\Http\Controllers\ActionCenterController::class, 'activityLogs'])->name('action-center.activity-logs');
        Route::post('action-center/shortfall-settlement', [\App\Http\Controllers\ActionCenterController::class, 'saveShortfallSettlement'])->name('action-center.shortfall-settlement');
    });

    // ── Master Pusat, Investor, Backdate Edit, & Penggajian (Khusus Super Admin) ──
    Route::middleware('role:super-admin')->group(function () {
        Route::resources([
            'corporations' => CorporationController::class,
        ]);
        Route::get('audit-logs', [\App\Http\Controllers\AuditLogController::class, 'index'])->name('audit-logs.index');

        // Arsip Upload File Excel Backdate (per Pertashop Container) & Grid Template
        Route::get('backdate-excel-files', [\App\Http\Controllers\BackdateExcelFileController::class, 'index'])->name('backdate-excel-files.index');
        Route::get('backdate-excel-files/template-context', [\App\Http\Controllers\BackdateExcelFileController::class, 'templateContext'])->name('backdate-excel-files.template-context');
        Route::post('backdate-excel-files/save-grid', [\App\Http\Controllers\BackdateExcelFileController::class, 'saveGrid'])->name('backdate-excel-files.save-grid');
        Route::get('backdate-excel-files/download-template', [\App\Http\Controllers\BackdateExcelFileController::class, 'downloadTemplate'])->name('backdate-excel-files.download-template');
        Route::post('backdate-excel-files/import-template', [\App\Http\Controllers\BackdateExcelFileController::class, 'importTemplate'])->name('backdate-excel-files.import-template');
        Route::post('backdate-excel-files', [\App\Http\Controllers\BackdateExcelFileController::class, 'store'])->name('backdate-excel-files.store');
        Route::post('backdate-excel-files/upload-multi', [\App\Http\Controllers\BackdateExcelFileController::class, 'storeMulti'])->name('backdate-excel-files.upload-multi');
        Route::post('backdate-excel-files/recalculate-balances', [\App\Http\Controllers\BackdateExcelFileController::class, 'recalculateBalances'])->name('backdate-excel-files.recalculate-balances');
        Route::get('backdate-excel-files/diag-log', [\App\Http\Controllers\BackdateExcelFileController::class, 'diagLog'])->name('backdate-excel-files.diag-log');
        Route::get('system-logs', [\App\Http\Controllers\SystemLogController::class, 'index'])->name('system-logs.index');
        Route::post('system-logs/clear', [\App\Http\Controllers\SystemLogController::class, 'clear'])->name('system-logs.clear');
        Route::delete('backdate-excel-files/delete-all', [\App\Http\Controllers\BackdateExcelFileController::class, 'deleteAll'])->name('backdate-excel-files.delete-all');
        Route::post('backdate-excel-files/restore-all', [\App\Http\Controllers\BackdateExcelFileController::class, 'restoreAll'])->name('backdate-excel-files.restore-all');
        Route::delete('backdate-excel-files/empty-trash', [\App\Http\Controllers\BackdateExcelFileController::class, 'emptyTrash'])->name('backdate-excel-files.empty-trash');
        Route::post('backdate-excel-files/{id}/restore', [\App\Http\Controllers\BackdateExcelFileController::class, 'restore'])->name('backdate-excel-files.restore');
        Route::delete('backdate-excel-files/{id}/force-delete', [\App\Http\Controllers\BackdateExcelFileController::class, 'forceDelete'])->name('backdate-excel-files.force-delete');
        Route::post('backdate-excel-files/{backdateExcelFile}/sync', [\App\Http\Controllers\BackdateExcelFileController::class, 'sync'])->name('backdate-excel-files.sync');
        Route::get('backdate-excel-files/{backdateExcelFile}/stream', [\App\Http\Controllers\BackdateExcelFileController::class, 'stream'])->name('backdate-excel-files.stream');
        Route::get('backdate-excel-files/{fileId}/download-original', [\App\Http\Controllers\BackdateExcelFileController::class, 'downloadOriginalBackdateExcel'])->name('backdate-excel-files.download-original');
        Route::delete('backdate-excel-files/{backdateExcelFile}', [\App\Http\Controllers\BackdateExcelFileController::class, 'destroy'])->name('backdate-excel-files.destroy');

        // ─── Penggajian Operator ────────────────────────────────────────────
        // Data Master: Sistem Penggajian (CUD — read sudah di group investor di atas)
        Route::get('payroll-systems/create', [PayrollSystemController::class, 'create'])->name('payroll-systems.create');
        Route::post('payroll-systems', [PayrollSystemController::class, 'store'])->name('payroll-systems.store');
        Route::get('payroll-systems/{payrollSystem}/edit', [PayrollSystemController::class, 'edit'])->name('payroll-systems.edit');
        Route::put('payroll-systems/{payrollSystem}', [PayrollSystemController::class, 'update'])->name('payroll-systems.update');
        Route::patch('payroll-systems/{payrollSystem}', [PayrollSystemController::class, 'update']);
        Route::post('payroll-systems/{payrollSystem}/toggle-active', [PayrollSystemController::class, 'toggleActive'])->name('payroll-systems.toggle-active');
        Route::delete('payroll-systems/{payrollSystem}', [PayrollSystemController::class, 'destroy'])->name('payroll-systems.destroy');
        Route::get('payroll-systems/{payrollSystem}', [PayrollSystemController::class, 'show'])->name('payroll-systems.show');

        // Assign Operator ke Sistem Penggajian
        Route::get('payroll-operator-assignments/operators-by-shop/{shop}', [PayrollOperatorAssignmentController::class, 'operatorsByShop'])->name('payroll-operator-assignments.operators-by-shop');
        Route::post('payroll-operator-assignments/bulk', [PayrollOperatorAssignmentController::class, 'bulk'])->name('payroll-operator-assignments.bulk');
        Route::resource('payroll-operator-assignments', PayrollOperatorAssignmentController::class)->only(['index', 'create', 'store', 'destroy']);

        // Proses Penggajian Bulanan
        Route::get('payroll', [PayrollController::class, 'index'])->name('payroll.index');
        Route::post('payroll/generate', [PayrollController::class, 'generate'])->name('payroll.generate');
        Route::post('payroll/bulk-generate', [PayrollController::class, 'bulkGenerate'])->name('payroll.bulk-generate');
        Route::get('payroll/{payroll}', [PayrollController::class, 'show'])->name('payroll.show');
        Route::patch('payroll/{payroll}/detail/{detail}', [PayrollController::class, 'updateDetail'])->name('payroll.detail.update');
        Route::post('payroll/{payroll}/detail/{detail}/items', [PayrollController::class, 'addItem'])->name('payroll.detail.add-item');
        Route::delete('payroll/{payroll}/detail/{detail}/items/{item}', [PayrollController::class, 'deleteItem'])->name('payroll.detail.delete-item');
        Route::post('payroll/{payroll}/finalize', [PayrollController::class, 'finalize'])->name('payroll.finalize');
        Route::delete('payroll/{payroll}', [PayrollController::class, 'destroy'])->name('payroll.destroy');
        // ────────────────────────────────────────────────────────────────────
    });

    Route::middleware('role:super-admin,super_admin,superadmin')->group(function () {
        Route::match(['post', 'patch'], '/corporations/{corporation}/toggle-status', [CorporationController::class, 'toggleStatus'])->name('corporations.toggle-status');
    });

    Route::middleware('role:super-admin,super_admin,superadmin,investor')->group(function () {
        Route::get('analytics/benchmarking', [BenchmarkingController::class, 'index'])->name('analytics.benchmarking');
    });

    Route::middleware('role:super-admin,super_admin,superadmin,admin')->group(function () {
        Route::post('/investors/{investor}/add-investment', [InvestorController::class, 'addInvestment'])->name('investors.add-investment');

        Route::get('/bank-reconciliation', [\App\Http\Controllers\BankReconciliationController::class, 'index'])->name('bank-reconciliation.index');
        Route::post('/bank-reconciliation', [\App\Http\Controllers\BankReconciliationController::class, 'reconcile'])->name('bank-reconciliation.reconcile');

        Route::get('/capital-recaps', fn () => redirect()->route('modal.index'))->name('capital-recaps.index');
        Route::post('/capital-recaps/recalculate/{shop}', [CapitalRecapController::class, 'recalculate'])->name('capital-recaps.recalculate');
        Route::get('/capital-recaps/import', [CapitalRecapController::class, 'importForm'])->name('capital-recaps.import');
        Route::post('/capital-recaps/import', [CapitalRecapController::class, 'importStore'])->name('capital-recaps.import.store');

        Route::match(['post', 'patch'], '/operators/{operator}/toggle-status', [OperatorController::class, 'toggleStatus'])->name('operators.toggle-status');
        Route::match(['post', 'patch'], '/investors/{investor}/toggle-status', [InvestorController::class, 'toggleStatus'])->name('investors.toggle-status');
        Route::match(['post', 'patch'], '/shops/{shop}/toggle-status', [ShopController::class, 'toggleStatus'])->name('shops.toggle-status');

        // Generic API Status Toggle
        Route::match(['post', 'patch'], '/api/toggle-status/{type}/{id}', function (\Illuminate\Http\Request $request, $type, $id) {
            $authUser = \Illuminate\Support\Facades\Auth::user();
            if (!in_array($authUser?->role, ['super-admin', 'super_admin', 'superadmin', 'admin'], true)) {
                abort(403, 'Anda tidak memiliki hak akses untuk mengubah status.');
            }
            $isBranchAdmin = $authUser?->role === 'admin';
            $adminShopIds = $isBranchAdmin && $authUser->admin ? $authUser->admin->getShopIds() : [];

            $isActive = $request->input('is_active');
            $model = null;

            switch ($type) {
                case 'investors':
                case 'investor':
                    $model = \App\Models\Investor::findOrFail($id);
                    if ($isBranchAdmin && (empty($adminShopIds) || !$model->shops()->whereIn('shops.id', $adminShopIds)->exists())) {
                        abort(403, 'Anda tidak memiliki akses ke investor cabang lain.');
                    }
                    $model->is_active = $isActive !== null ? (bool) $isActive : !$model->is_active;
                    $model->save();
                    if ($model->user) {
                        $model->user->is_active = $model->is_active;
                        $model->user->save();
                    }
                    break;

                case 'shops':
                case 'pertashops':
                case 'shop':
                    $model = \App\Models\Shop::findOrFail($id);
                    if ($isBranchAdmin && !in_array((int) $model->id, $adminShopIds, true)) {
                        abort(403, 'Anda tidak memiliki akses ke Pertashop ini.');
                    }
                    $model->is_active = $isActive !== null ? (bool) $isActive : !$model->is_active;
                    $model->save();
                    break;

                case 'corporations':
                case 'badan_usaha':
                case 'corporation':
                    if ($isBranchAdmin) {
                        abort(403, 'Hanya Super Admin yang dapat mengubah status Badan Usaha.');
                    }
                    $model = \App\Models\Corporation::findOrFail($id);
                    $model->is_active = $isActive !== null ? (bool) $isActive : !$model->is_active;
                    $model->save();
                    break;

                case 'operators':
                case 'operator':
                    $model = \App\Models\Operator::findOrFail($id);
                    if ($isBranchAdmin && !in_array((int) $model->shop_id, $adminShopIds, true)) {
                        abort(403, 'Anda tidak memiliki akses ke operator cabang lain.');
                    }
                    $model->is_active = $isActive !== null ? (bool) $isActive : !$model->is_active;
                    $model->save();
                    if ($model->user) {
                        $model->user->is_active = $model->is_active;
                        $model->user->save();
                    }
                    break;

                default:
                    return response()->json(['error' => 'Invalid model type'], 400);
            }

            return response()->json([
                'status' => 'success',
                'is_active' => (bool) $model->is_active,
                'message' => 'Status berhasil diperbarui'
            ]);
        })->name('api.toggle-status');

        Route::match(['put', 'patch'], '/operators/{operator}/update-credentials', [OperatorController::class, 'updateCredentials'])->name('operators.update-credentials');
        Route::match(['put', 'patch'], '/investors/{investor}/update-credentials', [InvestorController::class, 'updateCredentials'])->name('investors.update-credentials');

        Route::get('/shops/{shop}/investors', [ShopController::class, 'investor'])->name('shops.investors');
        Route::post('/shops/{shop}/investors', [ShopController::class, 'investorStore'])->name('shops.investors.store');
        Route::put('/shops/{shop}/investors', [ShopController::class, 'investorUpdate'])->name('shops.investors.update');
        Route::delete('/shops/{shop}/investors', [ShopController::class, 'investorDestroy'])->name('shops.investors.destroy');
        Route::get('/shops/{shop}/modal-details', [ShopController::class, 'getModalDetails'])->name('shops.modal-details');

        Route::get('/price-audit-logs', function () {
            $logs = \App\Models\PriceAuditLog::with(['user', 'shop'])
                ->orderBy('created_at', 'desc')
                ->get()
                ->map(fn($l) => [
                    'id' => $l->id,
                    'user' => $l->user?->name ?? '—',
                    'shop' => $l->shop?->nama ?? 'Global',
                    'action' => $l->action,
                    'harga_beli_lama' => $l->harga_beli_lama,
                    'harga_jual_lama' => $l->harga_jual_lama,
                    'harga_beli_baru' => $l->harga_beli_baru,
                    'harga_jual_baru' => $l->harga_jual_baru,
                    'created_at' => $l->created_at,
                ]);
            return response()->json($logs);
        })->name('price-audit-logs.index');
    });

    // Dashboard: get active prices per outlet for admin form
    Route::get('/dashboard/prices', function () {
        $shops = \App\Models\Shop::all();
        $result = $shops->map(function ($shop) {
            $active = \App\Models\Price::where('shop_id', $shop->id)
                ->where('effective_at', '<=', now())
                ->orderBy('effective_at', 'desc')
                ->first();
            if (!$active) {
                $active = \App\Models\Price::whereNull('shop_id')
                    ->where('effective_at', '<=', now())
                    ->orderBy('effective_at', 'desc')
                    ->first();
            }
            return [
                'shop_id' => $shop->id,
                'shop_nama' => $shop->nama,
                'shop_kode' => $shop->kode,
                'harga_beli' => $active ? $active->harga_beli : 0,
                'harga_jual' => $active ? $active->harga_jual : 0,
                'effective_at' => $active ? $active->effective_at : null,
            ];
        });
        return response()->json($result);
    })->name('dashboard.prices.index')->middleware(['auth']);

    // Dashboard: store new price from admin
    Route::post('/dashboard/prices', [PriceController::class, 'storeFromDashboard'])
        ->name('dashboard.prices.store')
        ->middleware(['auth']);
});

Route::middleware(['auth', 'auth.session', 'role:super-admin'])->group(function () {
Route::post('/migrasi-server', function () {
    $log = [];
    $isMysql = \Illuminate\Support\Facades\DB::getDriverName() === 'mysql';

    // 1. Auto-fix duplicate column migration jika kolom processing_status di backdate_excel_files sudah ada
    try {
        if (
            \Illuminate\Support\Facades\Schema::hasTable('backdate_excel_files') &&
            \Illuminate\Support\Facades\Schema::hasColumn('backdate_excel_files', 'processing_status')
        ) {
            $migName = '2026_08_30_040000_add_processing_fields_to_backdate_excel_files_table';
            $exists = \Illuminate\Support\Facades\DB::table('migrations')->where('migration', $migName)->exists();
            if (!$exists) {
                $maxBatch = (int) (\Illuminate\Support\Facades\DB::table('migrations')->max('batch') ?? 1);
                \Illuminate\Support\Facades\DB::table('migrations')->insert([
                    'migration' => $migName,
                    'batch' => $maxBatch + 1
                ]);
                $log[] = "Migration '$migName' ditandai selesai (kolom sudah ada di database).";
            }
        }
    } catch (\Throwable $e) {
        $log[] = "Catatan backdate_excel_files: " . $e->getMessage();
    }

    // 2. Fallback: Pastikan tabel so_orders & so_order_trips dibuat jika belum ada
    try {
        if (!\Illuminate\Support\Facades\Schema::hasTable('so_orders')) {
            \Illuminate\Support\Facades\Schema::create('so_orders', function (\Illuminate\Database\Schema\Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('shop_id');
                $table->date('order_date');
                $table->unsignedBigInteger('supplier_id');
                $table->string('so_number', 100);
                $table->string('lo_number', 100);
                $table->decimal('total_quantity_liter', 12, 2);
                $table->decimal('total_amount', 15, 2);
                $table->integer('total_trips')->default(1);
                $table->enum('status', ['PENDING', 'PARTIAL', 'COMPLETED'])->default('PENDING');
                $table->timestamps();

                $table->foreign('shop_id')->references('id')->on('shops')->onDelete('cascade');
                $table->foreign('supplier_id')->references('id')->on('suppliers')->onDelete('cascade');
            });
            $log[] = "Tabel 'so_orders' berhasil dipastikan ada.";
        }

        if (!\Illuminate\Support\Facades\Schema::hasTable('so_order_trips')) {
            \Illuminate\Support\Facades\Schema::create('so_order_trips', function (\Illuminate\Database\Schema\Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('so_order_id');
                $table->integer('trip_number');
                $table->date('estimated_delivery_date');
                $table->decimal('quantity_liter', 12, 2);
                $table->enum('status', ['PENDING', 'RECEIVED'])->default('PENDING');
                $table->timestamp('received_at')->nullable();
                $table->unsignedBigInteger('daily_report_id')->nullable();
                $table->unsignedBigInteger('incoming_id')->nullable();
                $table->timestamps();

                $table->foreign('so_order_id')->references('id')->on('so_orders')->onDelete('cascade');
                $table->foreign('daily_report_id')->references('id')->on('daily_reports')->onDelete('set null');
                $table->foreign('incoming_id')->references('id')->on('incomings')->onDelete('set null');
            });
            $log[] = "Tabel 'so_order_trips' berhasil dipastikan ada.";
        }
        if (!\Illuminate\Support\Facades\Schema::hasTable('overtime_requests')) {
            \Illuminate\Support\Facades\Schema::create('overtime_requests', function (\Illuminate\Database\Schema\Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('shop_id');
                $table->unsignedBigInteger('operator_id');
                $table->date('tanggal');
                $table->decimal('jam_lembur', 5, 2);
                $table->string('jenis', 20)->default('biasa');
                $table->string('sumber', 30)->default('pengajuan_operator');
                $table->string('status', 20)->default('pending');
                $table->text('alasan')->nullable();
                $table->text('catatan_admin')->nullable();
                $table->unsignedBigInteger('requested_by')->nullable();
                $table->unsignedBigInteger('approved_by')->nullable();
                $table->timestamp('approved_at')->nullable();
                $table->timestamps();
                $table->index(['shop_id', 'tanggal']);
                $table->index(['operator_id', 'status']);
            });
            $log[] = "Tabel 'overtime_requests' berhasil dipastikan ada.";
        }
    } catch (\Throwable $e) {
        $log[] = "Catatan tabel so_orders: " . $e->getMessage();
    }

    try {
        if ($isMysql) {
            \Illuminate\Support\Facades\DB::statement("ALTER TABLE `shift_schedules` MODIFY `status` VARCHAR(30) NOT NULL DEFAULT 'dijadwalkan'");
            $log[] = "Kolom status pada 'shift_schedules' diperbarui (mendukung status libur).";
        }
    } catch (\Throwable $e) {
        $log[] = "Catatan shift_schedules status: " . $e->getMessage();
    }

    try {
        if ($isMysql) {
            if (!\Illuminate\Support\Facades\Schema::hasColumn('employee_loans', 'tenor_bulan')) {
                \Illuminate\Support\Facades\DB::statement("ALTER TABLE `employee_loans` ADD COLUMN `tenor_bulan` INT UNSIGNED NOT NULL DEFAULT 1 AFTER `jumlah`");
                $log[] = "Kolom 'tenor_bulan' ditambahkan ke employee_loans.";
            }
            if (!\Illuminate\Support\Facades\Schema::hasColumn('employee_loans', 'nominal_angsuran')) {
                \Illuminate\Support\Facades\DB::statement("ALTER TABLE `employee_loans` ADD COLUMN `nominal_angsuran` DECIMAL(12, 2) NOT NULL DEFAULT 0 AFTER `tenor_bulan`");
                $log[] = "Kolom 'nominal_angsuran' ditambahkan ke employee_loans.";
            }
            if (!\Illuminate\Support\Facades\Schema::hasColumn('employee_loans', 'angsuran_ke')) {
                \Illuminate\Support\Facades\DB::statement("ALTER TABLE `employee_loans` ADD COLUMN `angsuran_ke` INT UNSIGNED NOT NULL DEFAULT 0 AFTER `nominal_angsuran`");
                $log[] = "Kolom 'angsuran_ke' ditambahkan ke employee_loans.";
            }
            if (!\Illuminate\Support\Facades\Schema::hasColumn('employee_loans', 'sisa_pokok')) {
                \Illuminate\Support\Facades\DB::statement("ALTER TABLE `employee_loans` ADD COLUMN `sisa_pokok` DECIMAL(12, 2) NOT NULL DEFAULT 0 AFTER `angsuran_ke`");
                $log[] = "Kolom 'sisa_pokok' ditambahkan ke employee_loans.";
            }
            \Illuminate\Support\Facades\DB::statement("ALTER TABLE `employee_loans` MODIFY `status` VARCHAR(30) NOT NULL DEFAULT 'pending'");
            $log[] = "Kolom 'status' employee_loans dipastikan bertipe VARCHAR(30).";

            \Illuminate\Support\Facades\DB::statement("UPDATE `employee_loans` SET `status` = 'approved', `sisa_pokok` = `jumlah` WHERE `status` = 'lunas' AND (`angsuran_ke` = 0 OR `angsuran_ke` IS NULL) AND `approved_by` IS NOT NULL");
            \Illuminate\Support\Facades\DB::statement("UPDATE `employee_loans` SET `sisa_pokok` = `jumlah` WHERE (`sisa_pokok` <= 0 OR `sisa_pokok` IS NULL) AND (`angsuran_ke` = 0 OR `angsuran_ke` IS NULL) AND `status` != 'rejected'");
            \Illuminate\Support\Facades\DB::statement("UPDATE `employee_loans` SET `tenor_bulan` = 12, `nominal_angsuran` = ROUND(`jumlah` / 12, 2), `sisa_pokok` = `jumlah` WHERE `jumlah` = 5000000 AND `tenor_bulan` = 1 AND (`angsuran_ke` = 0 OR `angsuran_ke` IS NULL)");
            $log[] = "Data kasbon, tenor 12 bulan, dan status approved berhasil diselaraskan.";
        }
    } catch (\Throwable $e) {
        $log[] = "Catatan employee_loans schema: " . $e->getMessage();
    }

    // 5. Buat tabel tracking pemotongan kasbon payroll_loan_deductions jika belum ada
    try {
        if (!\Illuminate\Support\Facades\Schema::hasTable('payroll_loan_deductions')) {
            \Illuminate\Support\Facades\Schema::create('payroll_loan_deductions', function (\Illuminate\Database\Schema\Blueprint $table) {
                $table->id();
                $table->foreignId('payroll_period_id')->nullable()->constrained('payroll_periods')->onDelete('cascade');
                $table->foreignId('payroll_detail_id')->nullable()->constrained('payroll_details')->onDelete('cascade');
                $table->foreignId('employee_loan_id')->constrained('employee_loans')->onDelete('cascade');
                $table->unsignedInteger('cicilan_ke')->default(1);
                $table->unsignedInteger('total_tenor')->default(1);
                $table->decimal('nominal_potongan', 12, 2)->default(0);
                $table->decimal('sisa_pokok_sebelum', 12, 2)->default(0);
                $table->decimal('sisa_pokok_setelah', 12, 2)->default(0);
                $table->boolean('is_finalized')->default(false);
                $table->timestamps();
            });
            $log[] = "Tabel 'payroll_loan_deductions' berhasil dibuat.";
        }
    } catch (\Throwable $e) {
        $log[] = "Catatan payroll_loan_deductions: " . $e->getMessage();
    }

    // 5b. Pastikan 8 kategori pengeluaran operasional tersedia di tabel spending_categories
    try {
        \App\Http\Controllers\SpendingController::ensureCategories();
        $log[] = "Kategori pengeluaran (Ongkos Bongkar, Biaya Transfer, ATK, Listrik, Air, Cashback, Internet, Lain-lain) dipastikan tersedia.";
    } catch (\Throwable $e) {
        $log[] = "Catatan spending categories: " . $e->getMessage();
    }

    // 5c. Pastikan tabel price_confirmations tersedia untuk bukti penyesuaian harga operator
    try {
        if (!\Illuminate\Support\Facades\Schema::hasTable('price_confirmations')) {
            \Illuminate\Support\Facades\Schema::create('price_confirmations', function (\Illuminate\Database\Schema\Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('price_id');
                $table->unsignedBigInteger('shop_id');
                $table->unsignedBigInteger('operator_id')->nullable();
                $table->string('status_operator', 30)->default('menunggu_konfirmasi');
                $table->string('foto_bukti')->nullable();
                $table->timestamp('dikonfirmasi_pada')->nullable();
                $table->text('catatan')->nullable();
                $table->timestamps();

                $table->foreign('price_id')->references('id')->on('prices')->onDelete('cascade');
                $table->foreign('shop_id')->references('id')->on('shops')->onDelete('cascade');
            });
            $log[] = "Tabel 'price_confirmations' berhasil dibuat.";
        }
    } catch (\Throwable $e) {
        $log[] = "Catatan price_confirmations: " . $e->getMessage();
    }

    try {
        \App\Http\Controllers\ShopController::ensureShopSchema();
        \App\Http\Controllers\DailyReportController::ensureDailyReportSchema();
        \App\Http\Controllers\ShiftScheduleController::ensureShiftScheduleSchema();
        \App\Http\Controllers\PayrollSystemController::ensurePayrollSchema();
        if (\Illuminate\Support\Facades\Schema::hasColumn('daily_reports', 'status_lifecycle')) {
            $fixedDraftCount = \Illuminate\Support\Facades\DB::table('daily_reports')
                ->where(function ($q) {
                    $q->whereNull('status_lifecycle')
                      ->orWhere('status_lifecycle', '')
                      ->orWhere('status_lifecycle', 'draft');
                })
                ->update(['status_lifecycle' => 'terkirim']);
            if ($fixedDraftCount > 0) {
                $log[] = "{$fixedDraftCount} laporan harian lama berstatus 'draft' berhasil diselaraskan menjadi 'terkirim'.";
            }
        }
        $log[] = "Skema tabel pertashop, laporan harian (setor_tunai/qris/transfer), shift, dan penggajian berhasil dipastikan.";
    } catch (\Throwable $e) {
        $log[] = "Catatan skema penggajian: " . $e->getMessage();
    }

    try {
        $updatedAdminNames = \App\Models\User::whereIn('role', ['super-admin', 'super_admin', 'superadmin', 'admin'])
            ->whereRaw('UPPER(TRIM(name)) = ?', ['PT SAM'])
            ->update(['name' => 'Administrator']);
        if ($updatedAdminNames > 0) {
            $log[] = "Nama akun Super Admin ('PT SAM') berhasil diperbarui menjadi 'Administrator'.";
        }
    } catch (\Throwable $e) {
        $log[] = "Catatan pembaruan nama admin: " . $e->getMessage();
    }

    try {
        if (!file_exists(public_path('storage'))) {
            \Illuminate\Support\Facades\Artisan::call('storage:link');
            $log[] = "Symlink public/storage berhasil dibuat.";
        }
    } catch (\Throwable $e) {
        $log[] = "Catatan storage:link: " . $e->getMessage();
    }

    try {
        foreach ([public_path('hot'), base_path('../hot')] as $hotFile) {
            if (is_file($hotFile)) {
                @unlink($hotFile);
                $log[] = "File Vite dev 'hot' dihapus: {$hotFile}";
            }
        }
    } catch (\Throwable $e) {}

    // 6. Jalankan migrasi umum
    try {
        \Illuminate\Support\Facades\Artisan::call('migrate', ['--force' => true]);
        $outputMigrate = trim(\Illuminate\Support\Facades\Artisan::output());
        if ($outputMigrate) {
            $log[] = "Artisan Migrate: " . $outputMigrate;
        }
    } catch (\Throwable $e) {
        $log[] = "Catatan migrate: " . $e->getMessage();
    }

    // 7. Bersihkan seluruh cache aplikasi dan compiled blade view
    try {
        \Illuminate\Support\Facades\Artisan::call('optimize:clear');
        \Illuminate\Support\Facades\Artisan::call('view:clear');
        \Illuminate\Support\Facades\Artisan::call('config:clear');
        \Illuminate\Support\Facades\Artisan::call('cache:clear');
        \Illuminate\Support\Facades\Artisan::call('route:clear');

        // Hapus manual file cache view jika ada
        $viewFiles = glob(storage_path('framework/views/*.php'));
        if ($viewFiles) {
            foreach ($viewFiles as $vf) {
                @unlink($vf);
            }
        }
        // Reset OPcache jika aktif di hosting
        if (function_exists('opcache_reset')) {
            @opcache_reset();
            $log[] = "PHP OPcache berhasil di-reset.";
        }
        $log[] = "Cache framework (config, route, view, optimize) berhasil dibersihkan total.";

        $pdfViewPath = resource_path('views/pdf/daily_reports_export.blade.php');
        if (is_file($pdfViewPath)) {
            $pdfViewContent = file_get_contents($pdfViewPath);
            if (strpos($pdfViewContent, '&ell;') !== false) {
                $log[] = "PERINGATAN: File views/pdf/daily_reports_export.blade.php di server masih versi LAMA (masih mengandung '&ell;' -> '?'). Pastikan upload & ekstrak sal_pertashop_update.zip terbaru di folder utama Laravel.";
            } else {
                $log[] = "Template PDF Laporan Harian: TERBARU (satuan L aktif, bebas '?').";
            }
        }
    } catch (\Throwable $e) {
        $log[] = "Catatan clear cache: " . $e->getMessage();
    }

    return response("
        <div style='font-family: -apple-system, BlinkMacSystemFont, Segoe UI, Roboto, sans-serif; padding: 40px; background: #f8fafc; min-height: 100vh;'>
            <div style='max-width: 700px; margin: 0 auto; background: #ffffff; border-radius: 16px; padding: 32px; box-shadow: 0 10px 30px rgba(0,0,0,0.06); border: 1px solid #e2e8f0;'>
                <div style='display:flex; align-items:center; gap:12px; margin-bottom: 20px;'>
                    <div style='width: 48px; height: 48px; border-radius: 12px; background: #dcfce7; display:flex; align-items:center; justify-content:center; font-size: 24px;'>
                        ✅
                    </div>
                    <div>
                        <h2 style='margin:0; color: #0f172a; font-size: 20px;'>Sinkronisasi Database &amp; Server Sukses!</h2>
                        <p style='margin:4px 0 0; color: #64748b; font-size: 13px;'>Seluruh tabel, kolom kasbon, status libur, dan cache telah diperbarui.</p>
                    </div>
                </div>
                <div style='background: #0f172a; color: #38bdf8; padding: 20px; border-radius: 12px; font-family: monospace; font-size: 12px; line-height: 1.6; max-height: 350px; overflow-y: auto;'>
                    <pre style='margin:0; white-space: pre-wrap;'>" . htmlspecialchars(implode("\n", $log)) . "</pre>
                </div>
                <div style='margin-top: 24px; display:flex; gap: 12px; flex-wrap: wrap;'>
                    <a href='/payroll-systems' style='display:inline-block; padding: 12px 24px; background: #059669; color: #fff; text-decoration: none; border-radius: 10px; font-weight: bold; font-size: 13px;'>Buka Sistem Penggajian</a>
                    <a href='/employee-loans' style='display:inline-block; padding: 12px 24px; background: #0284c7; color: #fff; text-decoration: none; border-radius: 10px; font-weight: bold; font-size: 13px;'>Buka Kasbon Karyawan</a>
                    <a href='/dashboard' style='display:inline-block; padding: 12px 24px; background: #f1f5f9; color: #334155; text-decoration: none; border-radius: 10px; font-weight: bold; font-size: 13px;'>Buka Dashboard</a>
                </div>
            </div>
        </div>
    ");
});

Route::post('/bersihkan-data-operasional', function (Request $request) {
    if ($request->input('confirm') !== 'HAPUS-DATA-OPERASIONAL') {
        abort(422, 'Konfirmasi tidak valid.');
    }
    $cleared = [];
    $errors = [];

    // Matikan Foreign Key Checks agar TRUNCATE tidak terhalang relasi
    \Illuminate\Support\Facades\Schema::disableForeignKeyConstraints();

    $tablesToTruncate = [
        'daily_report_deposits',
        'spendings',
        'incomings',
        'test_pumps',
        'report_approval_histories',
        'daily_reports',
        'daily_report_uploads',
        'excel_change_logs',
        'excel_rekaps',
        'excel_setorans',
        'excel_operasionals',
        'excel_uploads',
        'backdate_excel_files',
        'import_audit_logs',
        'period_locks',
        'capital_recaps',
        'modals',
        'monthly_reports',
        'purchases',
        'sales',
        'payroll_loan_deductions',
        'payroll_daily_splits',
        'payroll_details',
        'payroll_periods',
        'payroll_payments',
        'employee_loans',
        'shift_schedules',
        'shop_starting_balances',
        'laba_bersihs',
        'price_audit_logs',
        'price_confirmations',
        'receivable_payments',
        'so_order_trips',
        'so_orders',
    ];

    foreach ($tablesToTruncate as $tbl) {
        try {
            if (\Illuminate\Support\Facades\Schema::hasTable($tbl)) {
                \Illuminate\Support\Facades\DB::table($tbl)->truncate();
                $cleared[] = $tbl;
            }
        } catch (\Throwable $e) {
            $errors[] = "Tabel $tbl: " . $e->getMessage();
        }
    }

    // Hidupkan kembali Foreign Key Checks
    \Illuminate\Support\Facades\Schema::enableForeignKeyConstraints();

    // Bersihkan seluruh cache
    try {
        \Illuminate\Support\Facades\Artisan::call('optimize:clear');
        \Illuminate\Support\Facades\Artisan::call('view:clear');
        \Illuminate\Support\Facades\Artisan::call('cache:clear');
        if (function_exists('opcache_reset')) {
            @opcache_reset();
        }
    } catch (\Throwable $e) {
        $errors[] = "Cache: " . $e->getMessage();
    }

    $clearedList = !empty($cleared) ? implode("\n", array_map(function($t) { return '✓ ' . $t; }, $cleared)) : 'Tidak ada tabel.';
    $errorList = !empty($errors) ? implode("\n", $errors) : '';
    $clearedCount = count($cleared);

    return response("
        <div style='font-family: -apple-system, BlinkMacSystemFont, Segoe UI, Roboto, sans-serif; padding: 40px; background: #0f172a; min-height: 100vh; color: #fff;'>
            <div style='max-width: 700px; margin: 0 auto; background: #1e293b; border-radius: 16px; padding: 32px; box-shadow: 0 10px 30px rgba(0,0,0,0.3); border: 1px solid #334155;'>
                <div style='display:flex; align-items:center; gap:12px; margin-bottom: 20px;'>
                    <div style='width: 48px; height: 48px; border-radius: 12px; background: #059669; display:flex; align-items:center; justify-content:center; font-size: 24px;'>
                        🧹
                    </div>
                    <div>
                        <h2 style='margin:0; color: #f8fafc; font-size: 20px;'>Data Operasional Berhasil Dikosongkan!</h2>
                        <p style='margin:4px 0 0; color: #94a3b8; font-size: 13px;'>Seluruh laporan harian, stok, grafik, kasbon, dan pengeluaran dummy telah di-reset ke 0.</p>
                    </div>
                </div>

                <div style='background: #10b98122; border: 1px solid #059669; padding: 12px 16px; border-radius: 8px; margin-bottom: 20px; font-size: 13px; color: #34d399;'>
                    🛡️ <strong>Data Master Tetap Aman:</strong> Akun Login (Users), Data Pertashop, Operator, Investor, dan Harga BBM tidak dihapus sama sekali.
                </div>

                <h4 style='margin: 0 0 10px 0; color: #cbd5e1; font-size: 14px;'>Tabel Operasional yang berhasil dikosongkan ({$clearedCount}):</h4>
                <div style='background: #0f172a; color: #38bdf8; padding: 15px; border-radius: 10px; font-family: monospace; font-size: 12px; line-height: 1.6; max-height: 250px; overflow-y: auto;'>
                    <pre style='margin:0; white-space: pre-wrap;'>" . htmlspecialchars($clearedList) . "</pre>
                </div>

                " . (!empty($errorList) ? "
                <h4 style='margin: 15px 0 10px 0; color: #f87171; font-size: 14px;'>Catatan/Error:</h4>
                <div style='background: #450a0a; color: #fca5a5; padding: 10px; border-radius: 8px; font-family: monospace; font-size: 11px;'>
                    <pre style='margin:0; white-space: pre-wrap;'>" . htmlspecialchars($errorList) . "</pre>
                </div>
                " : "") . "

                <div style='margin-top: 24px;'>
                    <a href='/dashboard' style='display:inline-block; padding: 12px 24px; background: #0284c7; color: #fff; text-decoration: none; border-radius: 10px; font-weight: bold; font-size: 13px;'>Buka Dashboard (Sudah Bersih)</a>
                </div>
            </div>
        </div>
    ");
});
});
