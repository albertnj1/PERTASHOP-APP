<?php

namespace App\Http\Controllers;

use App\Models\DailyReport;
use App\Models\ShiftSchedule;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;

class BenchmarkingController extends Controller
{
    public function index(Request $request)
    {
        $selectedMonth = (string) $request->input('bulan', Carbon::now()->format('Y-m'));
        if (!preg_match('/^\d{4}-\d{2}$/', $selectedMonth)) {
            $selectedMonth = Carbon::now()->format('Y-m');
        }
        [$year, $month] = explode('-', $selectedMonth);
        $yearInt = (int) $year;
        $monthInt = (int) $month;

        $sortBy = (string) $request->input('sort', 'liter');
        if (!in_array($sortBy, ['liter', 'losses', 'attendance'], true)) {
            $sortBy = 'liter';
        }

        // Scoping: Superadmin melihat semua cabang; Investor hanya melihat cabang miliknya
        $shops = $this->getRoleScopedShops();
        $hasShiftTable = Schema::hasTable('shift_schedules');

        $benchmarks = $shops->map(function ($shop) use ($yearInt, $monthInt, $hasShiftTable) {
            $reports = DailyReport::with(['shop', 'price'])
                ->where('shop_id', $shop->id)
                ->where(function ($q) use ($yearInt, $monthInt) {
                    $q->where(function ($q1) use ($yearInt, $monthInt) {
                        $q1->whereNotNull('report_date')
                           ->whereYear('report_date', $yearInt)
                           ->whereMonth('report_date', $monthInt);
                    })->orWhere(function ($q2) use ($yearInt, $monthInt) {
                        $q2->whereNull('report_date')
                           ->whereYear('created_at', $yearInt)
                           ->whereMonth('created_at', $monthInt);
                    });
                })
                ->get();

            $totalVol     = (float) $reports->sum('volume_penjualan_aktual');
            $totalRupiah  = (float) $reports->sum('rupiah_penjualan');
            $totalCost    = (float) $reports->sum('total_spendings');
            $totalProfit  = (float) $reports->sum('pendapatan');
            $totalLosses  = (float) $reports->sum('losses_gain');
            $avgDailyVol  = $reports->count() > 0 ? round($totalVol / $reports->count(), 2) : 0.0;
            $lossesPct    = $totalVol > 0 ? round(($totalLosses / $totalVol) * 100, 2) : 0.0;
            $profitPerLiter = $totalVol > 0 ? round($totalProfit / $totalVol, 0) : 0.0;

            $attendanceCompliancePct = 100.0;
            $totalHadir = 0;
            $onTimeCount = 0;
            if ($hasShiftTable) {
                $hadirSchedules = ShiftSchedule::where('shop_id', $shop->id)
                    ->whereYear('tanggal', $yearInt)
                    ->whereMonth('tanggal', $monthInt)
                    ->where(function ($q) {
                        $q->where('status', 'hadir')
                          ->orWhere('presensi_status', 'hadir');
                    })
                    ->get(['id', 'late_minutes']);
                $totalHadir = $hadirSchedules->count();
                if ($totalHadir > 0) {
                    $onTimeCount = $hadirSchedules->filter(fn ($s) => (int) ($s->late_minutes ?? 0) === 0)->count();
                    $attendanceCompliancePct = round(($onTimeCount / $totalHadir) * 100, 1);
                }
            }

            return [
                'shop_id'                   => (int) $shop->id,
                'kode'                      => $shop->kode,
                'nama'                      => $shop->nama,
                'total_volume'              => $totalVol,
                'avg_daily_volume'          => $avgDailyVol,
                'total_rupiah'              => $totalRupiah,
                'total_cost'                => $totalCost,
                'total_profit'              => $totalProfit,
                'total_losses'              => $totalLosses,
                'losses_pct'                => $lossesPct,
                'attendance_compliance_pct' => $attendanceCompliancePct,
                'total_hadir'               => $totalHadir,
                'on_time_count'             => $onTimeCount,
                'profit_per_liter'          => $profitPerLiter,
                'total_reports'             => $reports->count(),
            ];
        });

        $benchmarks = match ($sortBy) {
            'losses' => $benchmarks->sortByDesc('total_losses')->values(),
            'attendance' => $benchmarks->sortByDesc('attendance_compliance_pct')->values(),
            default => $benchmarks->sortByDesc('total_volume')->values(),
        };

        return view('analytics.benchmarking', compact(
            'benchmarks',
            'selectedMonth',
            'sortBy',
            'year',
            'month'
        ));
    }
}
