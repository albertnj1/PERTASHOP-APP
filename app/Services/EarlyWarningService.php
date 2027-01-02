<?php

namespace App\Services;

use App\Models\DailyReport;
use App\Models\Incoming;
use App\Models\Shop;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class EarlyWarningService
{
    /**
     * Hitung status Peringatan Dini (Anomali Losses & Stok Kritis) untuk daftar cabang yang diizinkan.
     */
    public function getWarningsForShops(Collection $allowedShops, ?int $filterShopId = null): array
    {
        $lossesThreshold = (float) config('pertashop.early_warning.losses_threshold_liter', -5.0);
        $lookbackDays = max(1, (int) config('pertashop.early_warning.lookback_days', 7));
        $criticalDays = (float) config('pertashop.early_warning.stock_critical_days', 2.0);
        $warningDays = (float) config('pertashop.early_warning.stock_warning_days', 3.5);
        $safeMinLiter = (float) config('pertashop.early_warning.stock_safe_min_liter', 500.0);

        $targetShops = $allowedShops;
        if ($filterShopId !== null && $filterShopId > 0) {
            $targetShops = $allowedShops->where('id', $filterShopId)->values();
        }

        if ($targetShops->isEmpty()) {
            return [
                'overall_status' => 'aman',
                'critical_count' => 0,
                'warning_count' => 0,
                'losses_alerts' => [],
                'stock_alerts' => [],
                'thresholds' => [
                    'losses_liter' => $lossesThreshold,
                    'stock_critical_days' => $criticalDays,
                    'stock_safe_min_liter' => $safeMinLiter,
                    'lookback_days' => $lookbackDays,
                ],
            ];
        }

        $shopIds = $targetShops->pluck('id')->map(fn ($id) => (int) $id)->all();
        $sinceDate = Carbon::today()->subDays($lookbackDays - 1)->startOfDay();

        // Ambil laporan 7 hari terakhir untuk seluruh cabang target (hanya yang diizinkan)
        $recentReports = DailyReport::with(['shop', 'price'])
            ->whereIn('shop_id', $shopIds)
            ->where(function ($q) use ($sinceDate) {
                $q->whereDate('report_date', '>=', $sinceDate->toDateString())
                  ->orWhere(function ($q2) use ($sinceDate) {
                      $q2->whereNull('report_date')
                         ->where('created_at', '>=', $sinceDate);
                  });
            })
            ->orderByDesc('report_date')
            ->orderByDesc('created_at')
            ->get()
            ->groupBy('shop_id');

        $lossesAlerts = [];
        $stockAlerts = [];

        foreach ($targetShops as $shop) {
            /** @var Shop $shop */
            $shopReports = $recentReports->get($shop->id, collect());

            // 1. Deteksi Anomali Losses (losses_gain < -5 L dalam 7 hari terakhir)
            $anomalies = $shopReports
                ->filter(fn (DailyReport $r) => !$r->is_pending_stik && (float) $r->losses_gain < $lossesThreshold);

            if ($anomalies->isNotEmpty()) {
                /** @var DailyReport $worstReport */
                $worstReport = $anomalies->sortBy(fn (DailyReport $r) => (float) $r->losses_gain)->first();
                $worstVal = round((float) $worstReport->losses_gain, 3);
                $reportDate = $worstReport->report_date
                    ? Carbon::parse($worstReport->report_date)->format('d M Y')
                    : Carbon::parse($worstReport->created_at)->format('d M Y');

                $lossesAlerts[] = [
                    'shop_id' => (int) $shop->id,
                    'shop_nama' => $shop->nama,
                    'shop_kode' => $shop->kode,
                    'losses_gain' => $worstVal,
                    'anomaly_count' => $anomalies->count(),
                    'report_date' => $reportDate,
                    'report_id' => (int) $worstReport->id,
                    'severity' => $worstVal <= ($lossesThreshold * 2) ? 'kritis' : 'waspada',
                    'url' => route('daily-reports.index', ['shop_id' => $shop->id]),
                ];
            }

            // 2. Deteksi Stok Kritis (estimasi sisa hari = stok_akhir_aktual / rata_rata_harian)
            $latestReport = $shopReports->first()
                ?? DailyReport::with(['shop', 'price'])
                    ->where('shop_id', $shop->id)
                    ->orderByDesc('report_date')
                    ->orderByDesc('created_at')
                    ->first();

            $latestIncoming = Incoming::where('shop_id', $shop->id)->latest('created_at')->first();

            $stokAktual = null;
            if ($latestReport || $latestIncoming) {
                $reportTime = $latestReport ? Carbon::parse($latestReport->created_at) : Carbon::minValue();
                $incomingTime = $latestIncoming ? Carbon::parse($latestIncoming->created_at) : Carbon::minValue();

                if ($latestIncoming && $incomingTime->gt($reportTime)) {
                    $stokAktual = round((float) $latestIncoming->stik_akhir * (float) ($shop->skala ?? 1), 2);
                } elseif ($latestReport) {
                    $stokAktual = round((float) $latestReport->stok_akhir_aktual, 2);
                }
            }

            if ($stokAktual !== null) {
                $totalSales7d = (float) $shopReports->sum(fn (DailyReport $r) => (float) $r->volume_penjualan_aktual);
                $reportDays = max(1, $shopReports->count());
                $avgDailySales = $shopReports->isNotEmpty() ? round($totalSales7d / $reportDays, 2) : 0.0;
                $estimasiHari = $avgDailySales > 0 ? round($stokAktual / $avgDailySales, 1) : null;

                $severity = null;
                if (($estimasiHari !== null && $estimasiHari < $criticalDays) || $stokAktual <= $safeMinLiter) {
                    $severity = 'kritis';
                } elseif ($estimasiHari !== null && $estimasiHari < $warningDays) {
                    $severity = 'waspada';
                }

                if ($severity !== null) {
                    $stockAlerts[] = [
                        'shop_id' => (int) $shop->id,
                        'shop_nama' => $shop->nama,
                        'shop_kode' => $shop->kode,
                        'stok_akhir_aktual' => $stokAktual,
                        'avg_daily_sales' => $avgDailySales,
                        'estimasi_hari' => $estimasiHari,
                        'severity' => $severity,
                        'url' => route('daily-reports.index', ['shop_id' => $shop->id]),
                    ];
                }
            }
        }

        // Urutkan kritis terlebih dahulu
        usort($lossesAlerts, fn ($a, $b) => $a['losses_gain'] <=> $b['losses_gain']);
        usort($stockAlerts, function ($a, $b) {
            if ($a['severity'] !== $b['severity']) {
                return $a['severity'] === 'kritis' ? -1 : 1;
            }
            return ($a['estimasi_hari'] ?? 999) <=> ($b['estimasi_hari'] ?? 999);
        });

        $criticalCount = collect($lossesAlerts)->where('severity', 'kritis')->count()
            + collect($stockAlerts)->where('severity', 'kritis')->count();
        $warningCount = collect($lossesAlerts)->where('severity', 'waspada')->count()
            + collect($stockAlerts)->where('severity', 'waspada')->count();

        $overallStatus = $criticalCount > 0 ? 'kritis' : ($warningCount > 0 ? 'waspada' : 'aman');

        return [
            'overall_status' => $overallStatus,
            'critical_count' => $criticalCount,
            'warning_count' => $warningCount,
            'losses_alerts' => $lossesAlerts,
            'stock_alerts' => $stockAlerts,
            'thresholds' => [
                'losses_liter' => $lossesThreshold,
                'stock_critical_days' => $criticalDays,
                'stock_safe_min_liter' => $safeMinLiter,
                'lookback_days' => $lookbackDays,
            ],
        ];
    }
}
