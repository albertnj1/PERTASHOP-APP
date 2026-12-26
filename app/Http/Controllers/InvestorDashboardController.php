<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Shop;
use App\Models\DailyReport;
use App\Models\PayrollPeriod;
use App\Models\PeriodLock;
use App\Models\Spending;
use App\Services\Lock\PeriodLockService;
use App\Services\Organization\InvestorOwnershipService;
use App\Services\PayrollCalculationService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;

class InvestorDashboardController extends Controller
{
    public function __construct(
        private readonly PeriodLockService         $lockService,
        private readonly InvestorOwnershipService $ownershipService
    ) {}

    /**
     * Executive Investor Financial Dashboard.
     */
    public function index(Request $request)
    {
        $user = Auth::user();
        if (!$user || $user->role === 'operator') {
            abort(403, 'Halaman ini hanya untuk Investor dan Admin.');
        }
        $shops = $this->ownershipService->getAccessibleShops($user);
        $accessibleShopIds = $shops->pluck('id')->toArray();

        $selectedShopId = $request->shop_id ?? 'all';
        $selectedMonth  = $request->year_month ?? now()->format('Y-m');

        $evalDate = Carbon::parse($selectedMonth . '-01');
        $tahun = (int) $evalDate->format('Y');
        $bulan = (int) $evalDate->format('m');

        // Filter Daily Reports terbatas pada outlet yang di-assign ke investor ini
        $queryReports = DailyReport::whereYear('created_at', $tahun)
            ->whereMonth('created_at', $bulan)
            ->whereIn('shop_id', $accessibleShopIds);

        if ($selectedShopId !== 'all' && in_array((int)$selectedShopId, $accessibleShopIds)) {
            $queryReports->where('shop_id', $selectedShopId);
        }
        $reports = $queryReports->get();

        // Agregasi Finansial Utama untuk Investor
        $totalVolume  = $reports->sum(fn($r) => (float) ($r->volume_penjualan_aktual ?? $r->volume_penjualan ?? $r->volume_terjual ?? 0));
        $totalRevenue = $reports->sum(fn($r) => (float) ($r->rupiah_penjualan ?? $r->pendapatan_operator ?? 0));

        // Agregasi Payroll Periods (Resmi) + Gaji Berjalan Real-Time
        $queryPayroll = PayrollPeriod::with('details')
            ->where('tahun', $tahun)
            ->where('bulan', $bulan)
            ->whereIn('shop_id', $accessibleShopIds);

        if ($selectedShopId !== 'all' && in_array((int)$selectedShopId, $accessibleShopIds)) {
            $queryPayroll->where('shop_id', $selectedShopId);
        }
        $payrollPeriods = $queryPayroll->get();

        $targetShops = ($selectedShopId !== 'all' && in_array((int)$selectedShopId, $accessibleShopIds))
            ? $shops->where('id', (int)$selectedShopId)
            : $shops;

        $payrollService    = app(PayrollCalculationService::class);
        $totalPayrollTHP   = 0.0;
        $totalPayrollKotor = 0.0;
        $totalLabaKotor    = 0.0;
        $totalBebanHarian  = 0.0;
        $allFinalPayroll   = $targetShops->isNotEmpty();
        $operatorShortfalls = [];

        $operatorNames = \App\Models\Operator::with('user')
            ->whereIn('shop_id', $targetShops->pluck('id')->all() ?: [-1])
            ->get()
            ->keyBy('id');

        foreach ($targetShops as $tShop) {
            $running = $payrollService->estimateRunningPayroll((int) $tShop->id, (int) $bulan, (int) $tahun);
            $totalPayrollTHP   += floatval($running['total_thp'] ?? 0);
            $totalPayrollKotor += floatval($running['total_gaji_kotor'] ?? 0);
            if (empty($running['is_final'])) {
                $allFinalPayroll = false;
            }

            foreach (($running['operators'] ?? []) as $opId => $opData) {
                $totalKurang = floatval($opData['kurang_setoran_total'] ?? $opData['kurang_setoran'] ?? 0);
                if ($totalKurang > 0) {
                    $opModel = $operatorNames->get($opId);
                    $operatorShortfalls[] = [
                        'shop_nama'       => $tShop->nama,
                        'operator_nama'   => $opModel?->user?->name ?? 'Operator #' . $opId,
                        'total_kurang'    => $totalKurang,
                        'potongan_gaji'   => floatval($opData['kurang_setoran'] ?? 0),
                        'metode'          => $opData['kurang_setoran_metode'] ?? 'menunggu_keputusan',
                        'metode_label'    => $opData['kurang_setoran_metode_label'] ?? 'Menunggu Keputusan Admin',
                        'nominal_cicilan' => floatval($opData['kurang_setoran_cicilan'] ?? 0),
                        'estimasi_bulan'  => (int) ($opData['kurang_setoran_estimasi_bulan'] ?? 0),
                        'catatan'         => $opData['kurang_setoran_catatan'] ?? null,
                    ];
                }
            }

            try {
                $lkSummary = LabaKotorController::getSummary((int) $tShop->id, $selectedMonth);
                $totalLabaKotor += floatval($lkSummary['laba_kotor'] ?? 0);
            } catch (\Throwable $e) {
            }

            $totalBebanHarian += floatval(
                Spending::where('shop_id', $tShop->id)
                    ->whereYear('created_at', $tahun)
                    ->whereMonth('created_at', $bulan)
                    ->sum('jumlah')
            );
        }

        // Laba Berjalan Perusahaan = Laba Kotor Riil - (Beban Operasional Harian + Gaji Berjalan)
        $estMargin     = $totalLabaKotor > 0 ? $totalLabaKotor : ($totalRevenue * 0.08);
        $estNettProfit = $estMargin - $totalBebanHarian - $totalPayrollKotor;

        // Status Penguncian Periode
        $isPeriodLocked = ($selectedShopId !== 'all')
            ? PeriodLock::isLocked((int)$selectedShopId, $selectedMonth)
            : false;

        return view('investor.dashboard', compact(
            'shops', 'selectedShopId', 'selectedMonth',
            'totalVolume', 'totalRevenue', 'totalPayrollTHP', 'totalPayrollKotor',
            'totalBebanHarian', 'allFinalPayroll',
            'estMargin', 'estNettProfit', 'isPeriodLocked', 'payrollPeriods', 'operatorShortfalls'
        ));
    }
}
