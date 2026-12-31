<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\DailyReport;
use App\Models\EmployeeLoan;
use App\Models\ShiftSwap;
use App\Models\Shop;
use App\Models\ShortfallSettlement;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ActionCenterController extends Controller
{
    /**
     * Tampilkan Pusat Tindakan (Action Center) terpadu dengan scoping role & shop.
     */
    public function index(Request $request)
    {
        $user = Auth::user();
        AuditLog::ensureSchema();
        DailyReportController::ensureDailyReportSchema();
        $shopId = $this->resolveScopedShopId($request, $user);

        $shops = Shop::all();

        // 1. Shift Swaps Pending
        $swapQuery = ShiftSwap::with(['shiftSchedule.shop', 'operatorAsal.user', 'operatorPengganti.user'])
            ->where('status', 'pending');

        if ($shopId) {
            $swapQuery->whereHas('shiftSchedule', fn($q) => $q->where('shop_id', $shopId));
        }
        $pendingSwaps = $swapQuery->latest()->get();

        // 2. Daily Reports Unverified
        $unverifiedQuery = DailyReport::with(['shop', 'operator.user'])
            ->where('diverifikasi', false);

        if ($shopId) {
            $unverifiedQuery->where('shop_id', $shopId);
        }
        $unverifiedReports = $unverifiedQuery->latest()->limit(20)->get();

        // 3. Daily Reports dengan Selisih Setoran Kurang (Shortfall)
        $shortfallQuery = DailyReport::with(['shop', 'operator.user'])
            ->whereYear('created_at', now()->year)
            ->whereMonth('created_at', now()->month)
            ->get()
            ->filter(fn($dr) => $dr->selisih_setoran < 0);

        if ($shopId) {
            $shortfallReports = $shortfallQuery->filter(fn($dr) => $dr->shop_id == $shopId)->values();
        } else {
            $shortfallReports = $shortfallQuery->values();
        }

        // 3b. Ringkasan Akumulasi Kurang Setoran per Operator Bulan Ini + Keputusan Admin/Super Admin
        ShortfallSettlement::ensureSchema();
        $curMonth = (int) now()->month;
        $curYear = (int) now()->year;
        $settlements = Schema::hasTable('shortfall_settlements')
            ? ShortfallSettlement::where('bulan', $curMonth)
                ->where('tahun', $curYear)
                ->when($shopId, fn($q) => $q->where('shop_id', $shopId))
                ->get()
                ->keyBy(fn($s) => $s->shop_id . '_' . $s->operator_id)
            : collect();

        $operatorShortfalls = $shortfallReports
            ->filter(fn($dr) => !empty($dr->operator_id))
            ->groupBy(fn($dr) => $dr->shop_id . '_' . $dr->operator_id)
            ->map(function ($rows) use ($settlements) {
                $first = $rows->first();
                $key = $first->shop_id . '_' . $first->operator_id;
                $totalKurang = (float) $rows->sum(fn($r) => abs((float) $r->selisih_setoran));
                $settlement = $settlements->get($key);
                $resolved = ShortfallSettlement::resolveCalculation($totalKurang, $settlement);

                return [
                    'shop_id'              => (int) $first->shop_id,
                    'shop_nama'            => $first->shop?->nama ?? '-',
                    'operator_id'          => (int) $first->operator_id,
                    'operator_nama'        => $first->operator?->user?->name ?? 'Operator #' . $first->operator_id,
                    'total_kurang_setoran' => $totalKurang,
                    'metode'               => $resolved['metode'],
                    'metode_label'         => $resolved['metode_label'],
                    'potongan_gaji'        => $resolved['potongan_gaji'],
                    'nominal_cicilan'      => $resolved['nominal_cicilan'],
                    'estimasi_bulan'       => $resolved['estimasi_bulan'],
                    'catatan'              => $resolved['catatan'],
                ];
            })
            ->values();

        // 4. Employee Loans Pending Approval
        $loanQuery = EmployeeLoan::with(['operator.user', 'operator.shop'])
            ->where('status', 'pending');

        if ($shopId) {
            $loanQuery->whereHas('operator', fn($q) => $q->where('shop_id', $shopId));
        }
        $pendingLoans = $loanQuery->latest()->get();

        // 4b. Permintaan Edit Stik Akhir (Susulan Hujan)
        $rainEditRequests = collect();
        if (Schema::hasColumn('daily_reports', 'is_rain_pending_stik') && Schema::hasColumn('daily_reports', 'rain_edit_requested_at')) {
            $rainQuery = DailyReport::with(['shop', 'operator.user'])
                ->where('is_rain_pending_stik', true)
                ->whereNotNull('rain_edit_requested_at');
            if ($shopId) {
                $rainQuery->where('shop_id', $shopId);
            }
            $rainEditRequests = $rainQuery->orderBy('rain_edit_requested_at', 'desc')->get();
        }

        $totalActionItems = $pendingSwaps->count() + $unverifiedReports->count() + $shortfallReports->count() + $pendingLoans->count() + $rainEditRequests->count();
        $initialActivityLogs = $this->buildActivityLogPayload($request, $user, $shopId);

        return view('action_center.index', compact(
            'shops',
            'shopId',
            'pendingSwaps',
            'unverifiedReports',
            'shortfallReports',
            'operatorShortfalls',
            'curMonth',
            'curYear',
            'pendingLoans',
            'rainEditRequests',
            'totalActionItems',
            'initialActivityLogs'
        ));
    }

    /**
     * Simpan keputusan Admin/Super Admin terkait penyelesaian Kurang Setoran operator.
     */
    public function saveShortfallSettlement(Request $request)
    {
        $user = Auth::user();
        if (!in_array($user?->role, ['super-admin', 'super_admin', 'superadmin', 'admin'], true)) {
            abort(403, 'Hanya Admin atau Super Admin yang dapat mengatur penyelesaian kurang setoran.');
        }

        $validated = $request->validate([
            'shop_id'         => 'required|exists:shops,id',
            'operator_id'     => 'required|exists:operators,id',
            'bulan'           => 'required|integer|min:1|max:12',
            'tahun'           => 'required|integer|min:2020|max:2100',
            'metode'          => 'required|in:menunggu_keputusan,cicil_gaji,potong_langsung,lainnya',
            'nominal_cicilan' => 'nullable|numeric|min:0',
            'catatan'         => 'nullable|string|max:500',
        ]);

        if ($user->role === 'admin') {
            $this->ensureAdminOwnsShop((int) $validated['shop_id']);
        }

        if ($validated['metode'] === ShortfallSettlement::METODE_CICIL && floatval($validated['nominal_cicilan'] ?? 0) <= 0) {
            return back()->with('error', 'Nominal cicilan per bulan wajib lebih dari Rp 0 jika memilih metode Dicicil dari Gaji.');
        }

        ShortfallSettlement::ensureSchema();
        ShortfallSettlement::updateOrCreate(
            [
                'shop_id'     => (int) $validated['shop_id'],
                'operator_id' => (int) $validated['operator_id'],
                'bulan'       => (int) $validated['bulan'],
                'tahun'       => (int) $validated['tahun'],
            ],
            [
                'metode'          => $validated['metode'],
                'nominal_cicilan' => $validated['metode'] === ShortfallSettlement::METODE_CICIL ? floatval($validated['nominal_cicilan'] ?? 0) : 0,
                'catatan'         => $validated['catatan'] ?? null,
                'updated_by'      => $user->id,
            ]
        );

        return back()->with('success', 'Keputusan penyelesaian kurang setoran operator berhasil disimpan.');
    }

    /**
     * Endpoint JSON ringan untuk polling real-time & pergantian tab periode Log Aktivitas.
     */
    public function activityLogs(Request $request): JsonResponse
    {
        AuditLog::ensureSchema();
        $user = Auth::user();
        $shopId = $this->resolveScopedShopId($request, $user);

        return response()->json($this->buildActivityLogPayload($request, $user, $shopId));
    }

    private function resolveScopedShopId(Request $request, $user): ?int
    {
        if ($user->role === 'admin') {
            $adminShopIds = $this->getAdminShopIds();
            if ($request->filled('shop_id') && in_array((int) $request->shop_id, $adminShopIds, true)) {
                return (int) $request->shop_id;
            }
            return !empty($adminShopIds) ? (int) $adminShopIds[0] : null;
        }

        if ($request->filled('shop_id') && in_array($user->role, ['super-admin', 'super_admin'], true)) {
            return (int) $request->shop_id;
        }

        return null;
    }

    private function buildActivityLogPayload(Request $request, $user, ?int $shopId): array
    {
        $period = in_array($request->input('period'), ['day', 'month', 'year'], true)
            ? $request->input('period')
            : 'day';

        [$start, $end, $filterMeta] = $this->resolvePeriodBounds($period, $request);
        $actionFilter = strtoupper((string) $request->input('action', 'ALL'));
        $limit = min(max((int) $request->input('limit', 60), 10), 100);

        if (!Schema::hasTable('audit_logs')) {
            return [
                'unchanged'         => false,
                'period'            => $period,
                'filters'           => array_merge($filterMeta, ['action' => $actionFilter]),
                'latest_id'         => 0,
                'total_count'       => 0,
                'limit'             => $limit,
                'server_time'       => now()->format('H:i:s'),
                'items'             => [],
                'monthly_breakdown' => [],
            ];
        }

        $baseQuery = AuditLog::query()
            ->whereBetween('created_at', [$start, $end]);

        if (Schema::hasColumn('audit_logs', 'shop_id')) {
            if ($shopId) {
                $baseQuery->where('shop_id', $shopId);
            } elseif ($user->role === 'admin') {
                $baseQuery->whereRaw('1 = 0');
            }
        } elseif ($user->role === 'admin') {
            $baseQuery->whereRaw('1 = 0');
        }

        if ($actionFilter !== '' && $actionFilter !== 'ALL') {
            if ($actionFilter === 'UPDATE') {
                $baseQuery->where('action', 'like', 'UPDATE%');
            } else {
                $baseQuery->where('action', $actionFilter);
            }
        }

        $totalCount = (int) (clone $baseQuery)->count();
        $latestId = (int) ((clone $baseQuery)->max('id') ?? 0);

        if (
            $request->filled('known_latest_id')
            && (int) $request->input('known_latest_id') === $latestId
            && (int) $request->input('known_count', -1) === $totalCount
        ) {
            return [
                'unchanged'   => true,
                'period'      => $period,
                'filters'     => array_merge($filterMeta, ['action' => $actionFilter]),
                'latest_id'   => $latestId,
                'total_count' => $totalCount,
                'server_time' => now()->format('H:i:s'),
            ];
        }

        $logs = (clone $baseQuery)
            ->with(['user:id,name,email,role', 'shop:id,nama'])
            ->orderByDesc('id')
            ->limit($limit)
            ->get()
            ->map(function (AuditLog $log) {
                return [
                    'id'           => $log->id,
                    'time_label'   => $log->created_at?->format('H:i:s') ?? '-',
                    'date_label'   => $log->created_at?->format('d/m/Y') ?? '-',
                    'user_name'    => $log->user?->name ?? 'Sistem',
                    'user_role'    => ucwords(str_replace(['-', '_'], ' ', (string) ($log->user?->role ?? 'system'))),
                    'shop_name'    => $log->shop?->nama ?? 'Semua / Sistem',
                    'action'       => $log->action,
                    'action_label' => $log->action_label,
                    'action_tone'  => $this->resolveActionTone((string) $log->action),
                    'module_label' => $log->module_label,
                    'description'  => $log->description ?: ($log->action_label . ' ' . $log->module_label),
                    'ip_address'   => $log->ip_address ?? '-',
                ];
            })
            ->values()
            ->all();

        $monthlyBreakdown = [];
        if ($period === 'year') {
            $monthExpr = match (DB::getDriverName()) {
                'pgsql'  => 'EXTRACT(MONTH FROM created_at)',
                'sqlite' => "CAST(strftime('%m', created_at) AS INTEGER)",
                default  => 'MONTH(created_at)',
            };

            $countsByMonth = (clone $baseQuery)
                ->selectRaw("{$monthExpr} as month_num, COUNT(*) as aggregate")
                ->groupByRaw($monthExpr)
                ->pluck('aggregate', 'month_num');

            $monthNames = [
                1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
                5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
                9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
            ];

            for ($m = 1; $m <= 12; $m++) {
                $monthlyBreakdown[] = [
                    'month' => $m,
                    'label' => $monthNames[$m],
                    'total' => (int) ($countsByMonth[$m] ?? 0),
                ];
            }
        }

        return [
            'unchanged'         => false,
            'period'            => $period,
            'filters'           => array_merge($filterMeta, ['action' => $actionFilter]),
            'latest_id'         => $latestId,
            'total_count'       => $totalCount,
            'limit'             => $limit,
            'server_time'       => now()->format('H:i:s'),
            'items'             => $logs,
            'monthly_breakdown' => $monthlyBreakdown,
        ];
    }

    private function resolvePeriodBounds(string $period, Request $request): array
    {
        $now = now();
        $yearInput = (int) $request->input('year', $now->year);
        $year = ($yearInput >= 2020 && $yearInput <= 2099) ? $yearInput : $now->year;

        $monthInput = (int) $request->input('month', $now->month);
        $month = ($monthInput >= 1 && $monthInput <= 12) ? $monthInput : $now->month;

        $dateInput = (string) $request->input('date', $now->toDateString());
        try {
            $parsedDate = Carbon::createFromFormat('Y-m-d', $dateInput) ?: $now->copy();
        } catch (\Throwable $e) {
            $parsedDate = $now->copy();
        }

        if ($period === 'month') {
            $start = Carbon::create($year, $month, 1)->startOfDay();
            $end = $start->copy()->endOfMonth()->endOfDay();
        } elseif ($period === 'year') {
            $start = Carbon::create($year, 1, 1)->startOfDay();
            $end = Carbon::create($year, 12, 31)->endOfDay();
        } else {
            $start = $parsedDate->copy()->startOfDay();
            $end = $parsedDate->copy()->endOfDay();
        }

        return [
            $start,
            $end,
            [
                'date'  => $parsedDate->toDateString(),
                'month' => $month,
                'year'  => $year,
            ],
        ];
    }

    private function resolveActionTone(string $action): string
    {
        $upper = strtoupper($action);

        if ($upper === 'CREATE') {
            return 'create';
        }
        if (str_starts_with($upper, 'UPDATE')) {
            return 'update';
        }
        if ($upper === 'DELETE') {
            return 'delete';
        }
        if ($upper === 'LOGIN' || $upper === 'LOGOUT') {
            return 'auth';
        }

        return 'neutral';
    }
}
