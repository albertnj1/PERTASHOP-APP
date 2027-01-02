<?php

namespace App\Http\Controllers;

use App\Models\DailyReport;
use App\Models\Shop;
use App\Models\Price;
use App\Http\Controllers\LabaBersihController;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $adminShopIds = Auth::user()->role === 'admin' ? $this->getAdminShopIds() : [];
        if (Auth::user()->role == 'admin') {
            $requestedShopId = $request->input('shop_id');
            if ($requestedShopId !== null && $requestedShopId !== '' && in_array((int) $requestedShopId, $adminShopIds, true)) {
                $shop_id = (int) $requestedShopId;
            } elseif (count($adminShopIds) === 1) {
                $shop_id = (int) $adminShopIds[0];
            } else {
                $shop_id = null;
            }
        } elseif (Auth::user()->role == 'operator') {
            $shop_id = Auth::user()->operator?->shop_id ?? -1;
        } else {
            $shop_id = $request->input('shop_id');
        }

        $time_filter = $request->input('filter', 'month');

        $dashboardData = $this->getDashboardData($shop_id, $time_filter);

        if ($request->ajax()) {
            return response()->json($dashboardData);
        }

        $targetShopId = $shop_id ?? ($adminShopIds[0] ?? Shop::first()?->id);
        $reports = $targetShopId ? LabaKotorController::getLabaKotor($targetShopId) : collect();

        $shops = $this->getRoleScopedShops();
        $recent_reports = DailyReport::with('shop')
            ->when($shop_id, fn($q) => $q->where('shop_id', $shop_id))
            ->when(!$shop_id && Auth::user()->role === 'admin', fn($q) => $q->whereIn('shop_id', !empty($adminShopIds) ? $adminShopIds : [-1]))
            ->latest()
            ->limit(5)
            ->get();
        $suppliers = \App\Models\Supplier::all();
        $earlyWarning = null;
        $approvalSummary = null;
        $unreportedShopsToday = collect();
        if (in_array(Auth::user()->role, ['super-admin', 'super_admin', 'superadmin', 'admin'], true)) {
            $scopedShopId = $shop_id ? (int) $shop_id : null;
            $earlyWarning = app(\App\Services\EarlyWarningService::class)->getWarningsForShops(
                $shops,
                $scopedShopId
            );
            $approvalSummary = app(\App\Services\ApprovalCenterService::class)->getPendingSummaryForUser(
                Auth::user(),
                $scopedShopId
            );

            $targetTodayShops = $scopedShopId ? $shops->where('id', $scopedShopId) : $shops;
            $targetTodayIds = $targetTodayShops->pluck('id')->all();
            if (!empty($targetTodayIds)) {
                $todayStr = Carbon::today()->toDateString();
                $reportedShopIds = DailyReport::whereIn('shop_id', $targetTodayIds)
                    ->where(function ($q) use ($todayStr) {
                        $q->whereDate('report_date', $todayStr)
                          ->orWhere(function ($q2) use ($todayStr) {
                              $q2->whereNull('report_date')->whereDate('created_at', $todayStr);
                          });
                    })
                    ->pluck('shop_id')
                    ->unique()
                    ->all();
                $unreportedShopsToday = $targetTodayShops->reject(fn ($s) => in_array($s->id, $reportedShopIds))->values();
            }
        }

        $data = [
            'reports' => $reports,
            'shops' => $shops,
            'recent_reports' => $recent_reports,
            'suppliers' => $suppliers,
            'initial_dashboard' => $dashboardData,
            'earlyWarning' => $earlyWarning,
            'approvalSummary' => $approvalSummary,
            'unreportedShopsToday' => $unreportedShopsToday,
        ];

        if (Auth::user()->role === 'operator') {
            $operator = Auth::user()->operator;
            if (!$operator) {
                return view('dashboard.operator', [
                    'stok_akhir' => 0,
                    'totalisator_akhir' => 0,
                    'harga_jual' => 0,
                    'volume_penjualan' => 0,
                    'rupiah_penjualan' => 0,
                    'belum_disetorkan' => 0,
                    'total_setor_kolektan' => 0,
                    'estimasi_gaji_kotor' => 0,
                    'estimasi_kurang_setoran' => 0,
                    'estimasi_thp' => 0,
                    'saldo_tabungan' => 0,
                    'monthlySalesChart' => ['labels' => [], 'data' => []],
                    'todaySchedule' => null,
                    'data' => $data,
                ]);
            }
            $operator_id = $operator->id;
            $shop_id = $operator->shop_id;
            $latest_report = DailyReport::where('shop_id', $shop_id)->latest()->first();
            $latest_incoming = \App\Models\Incoming::where('shop_id', $shop_id)->latest()->first();
            
            $today_report = DailyReport::where('shop_id', $shop_id)->whereDate('report_date', Carbon::today())->first();
            
            $report_time = $latest_report ? $latest_report->created_at : Carbon::minValue();
            $incoming_time = $latest_incoming ? $latest_incoming->created_at : Carbon::minValue();
            
            if ($incoming_time > $report_time) {
                $stok_akhir = $latest_incoming->stik_akhir * $latest_incoming->shop->skala;
            } else {
                $stok_akhir = $latest_report ? $latest_report->stok_akhir_aktual : 0;
            }

            $totalisator_akhir = $latest_report ? $latest_report->totalisator_akhir : 0;
            $belum_disetorkan = $latest_report ? $latest_report->belum_disetorkan : 0;
            
            $volume_penjualan = $today_report ? $today_report->volume_penjualan : 0;
            $rupiah_penjualan = $today_report ? $today_report->rupiah_penjualan : 0;

            $total_setor_kolektan = DailyReport::where('shop_id', $shop_id)
                ->whereMonth('report_date', Carbon::now()->month)
                ->whereYear('report_date', Carbon::now()->year)
                ->sum('setor_kolektan');

            $active_price = \App\Models\Price::where(function($q) use ($shop_id) {
                $q->where('shop_id', $shop_id)->orWhereNull('shop_id');
            })->where('effective_at', '<=', now())
              ->orderBy('effective_at', 'desc')
              ->first();
            
            $harga_jual = $active_price ? $active_price->harga_jual : 0;

            // Fitur 3: Estimasi Gaji Berjalan Bulan Ini (Real-time Live Progress)
            $month = Carbon::now()->month;
            $year  = Carbon::now()->year;
            $runningPayroll = app(\App\Services\PayrollCalculationService::class)->estimateRunningPayroll($shop_id, $month, $year);
            $opRunning = $runningPayroll['operators'][$operator_id] ?? [];

            $estimasi_gaji_kotor     = round(floatval($opRunning['gaji_kotor'] ?? 0), 0);
            $estimasi_kurang_setoran = round(floatval($opRunning['kurang_setoran'] ?? 0), 0);
            $shortfall_total         = round(floatval($opRunning['kurang_setoran_total'] ?? $estimasi_kurang_setoran), 0);
            $shortfall_metode        = $opRunning['kurang_setoran_metode'] ?? 'menunggu_keputusan';
            $shortfall_metode_label  = $opRunning['kurang_setoran_metode_label'] ?? 'Menunggu Keputusan Admin';
            $shortfall_cicilan       = round(floatval($opRunning['kurang_setoran_cicilan'] ?? 0), 0);
            $shortfall_estimasi_bulan = (int) ($opRunning['kurang_setoran_estimasi_bulan'] ?? 0);
            $shortfall_catatan       = $opRunning['kurang_setoran_catatan'] ?? null;
            $estimasi_kasbon         = round(floatval($opRunning['potongan_kasbon'] ?? 0), 0);
            $estimasi_alpha          = round(floatval($opRunning['potongan_alpha'] ?? 0), 0);
            $estimasi_gaji_pokok     = round(floatval($opRunning['gaji_pokok'] ?? 0), 0);
            $estimasi_gaji_variable  = round(floatval($opRunning['gaji_variable'] ?? 0), 0);
            $estimasi_transport      = round(floatval($opRunning['uang_transport'] ?? 0), 0);
            $estimasi_lembur         = round(floatval($opRunning['lembur'] ?? 0) + floatval($opRunning['lembur_hari_raya'] ?? 0), 0);
            $estimasi_hari_kerja     = (int) ($opRunning['hari'] ?? 0);
            $estimasi_liter          = floatval($opRunning['liter'] ?? 0);
            $estimasi_thp            = round(floatval($opRunning['thp'] ?? 0), 0);
            $estimasi_is_final       = (bool) ($runningPayroll['is_final'] ?? false);

            // Fitur 2: Saldo Tabungan Berjalan
            $totalSetoranTabungan = \App\Models\EmployeeSavings::where('operator_id', $operator_id)->where('jenis', 'setoran')->sum('jumlah');
            $totalPengambilanTabungan = \App\Models\EmployeeSavings::where('operator_id', $operator_id)->where('jenis', 'pengambilan')->sum('jumlah');
            $saldo_tabungan = max(0, $totalSetoranTabungan - $totalPengambilanTabungan);

            // Jadwal & status presensi hari ini untuk notifikasi libur/pesan manajemen
            $todaySchedule = \App\Models\ShiftSchedule::with('shop')
                ->where('operator_id', $operator_id)
                ->whereDate('tanggal', \Carbon\Carbon::today())
                ->first();

            return view('dashboard.operator', compact(
                'belum_disetorkan',
                'stok_akhir',
                'totalisator_akhir',
                'volume_penjualan',
                'rupiah_penjualan',
                'harga_jual',
                'total_setor_kolektan',
                'estimasi_gaji_kotor',
                'estimasi_kurang_setoran',
                'shortfall_total',
                'shortfall_metode',
                'shortfall_metode_label',
                'shortfall_cicilan',
                'shortfall_estimasi_bulan',
                'shortfall_catatan',
                'estimasi_kasbon',
                'estimasi_alpha',
                'estimasi_gaji_pokok',
                'estimasi_gaji_variable',
                'estimasi_transport',
                'estimasi_lembur',
                'estimasi_hari_kerja',
                'estimasi_liter',
                'estimasi_thp',
                'estimasi_is_final',
                'saldo_tabungan',
                'todaySchedule',
                'data'
            ));
        }
        return view('dashboard.index', $data);
    }

    protected function getSummaries($shop_id)
    {
        $shops = Shop::query();

        if (\Illuminate\Support\Facades\Auth::user()?->role === 'investor') {
            $shopIds = $this->getInvestorShopIds();
            $shops->whereIn('id', $shopIds);
        } elseif (\Illuminate\Support\Facades\Auth::user()?->role === 'admin') {
            $shopIds = $this->getAdminShopIds();
            $shops->whereIn('id', !empty($shopIds) ? $shopIds : [-1]);
        }

        if ($shop_id) {
            $shops->where('id', $shop_id);
        }

        $shops = $shops->with('investors')->get();

        $currentYearMonth = \Carbon\Carbon::now()->format('Y-m');
        $data = [];

        foreach ($shops as $index => $shop) {
            $summary = LabaKotorController::getSummary($shop->id, $currentYearMonth);
            $summary['shop'] = $shop;

            // --- Active Price (shop-specific first, then global fallback) ---
            $activePrice = Price::where('shop_id', $shop->id)
                ->where(function($q) {
                    $q->whereNull('effective_at')->orWhere('effective_at', '<=', \Carbon\Carbon::now());
                })
                ->orderByRaw('COALESCE(effective_at, created_at) DESC')
                ->orderBy('id', 'desc')
                ->first();
            if (!$activePrice) {
                $activePrice = Price::whereNull('shop_id')
                    ->where(function($q) {
                        $q->whereNull('effective_at')->orWhere('effective_at', '<=', \Carbon\Carbon::now());
                    })
                    ->orderByRaw('COALESCE(effective_at, created_at) DESC')
                    ->orderBy('id', 'desc')
                    ->first();
            }
            $summary['harga_jual_aktif']  = $activePrice ? $activePrice->harga_jual  : 0;
            $summary['harga_beli_aktif']  = $activePrice ? $activePrice->harga_beli  : 0;
            $summary['effective_at']      = $activePrice ? $activePrice->effective_at : null;

            // --- Gain / Losses: already provided by getSummary ---
            $summary['total_losses_gain_vol'] = $summary['total_losses_gain_vol'] ?? 0;
            $summary['total_losses_gain_rp']  = $summary['total_losses_gain_rp'] ?? 0;

            // --- Profit Sharing summary ---
            try {
                $labaBersih = LabaBersihController::getLabaBersih((string) $shop->id, $currentYearMonth);
                $investors = $shop->investors;
                $investor_share = 0;
                foreach ($investors as $inv) {
                    $pct = $inv->pivot->persentase ?? $inv->pivot->persentase_keuntungan ?? 0;
                    $investor_share += $labaBersih['laba_bersih_dibagi'] * $pct / 100;
                }
                $summary['laba_bersih']       = $labaBersih['laba_bersih'];
                $summary['investor_share']    = round($investor_share, 2);
                $summary['corporate_share']   = round($labaBersih['laba_bersih_dibagi'] - $investor_share, 2);
            } catch (\Throwable $e) {
                $summary['laba_bersih']     = 0;
                $summary['investor_share']  = 0;
                $summary['corporate_share'] = 0;
            }

            try {
                $now = \Carbon\Carbon::now();
                $runningPay = app(\App\Services\PayrollCalculationService::class)
                    ->estimateRunningPayroll((int) $shop->id, (int) $now->month, (int) $now->year);
                $summary['gaji_berjalan']     = round(floatval($runningPay['total_gaji_kotor'] ?? 0), 0);
                $summary['gaji_berjalan_thp'] = round(floatval($runningPay['total_thp'] ?? 0), 0);
            } catch (\Throwable $e) {
                $summary['gaji_berjalan']     = 0;
                $summary['gaji_berjalan_thp'] = 0;
            }

            // --- Kolektan & Belum Disetor ---
            $latest_report = \App\Models\DailyReport::where('shop_id', $shop->id)
                ->orderByRaw('COALESCE(report_date, DATE(created_at)) DESC')
                ->orderBy('created_at', 'desc')
                ->orderBy('id', 'desc')
                ->first();
            $summary['belum_disetorkan'] = $latest_report ? ($latest_report->running_balance_setoran ?? $latest_report->belum_disetorkan) : 0;

            $summary['total_setor_kolektan'] = \App\Models\DailyReport::where('shop_id', $shop->id)
                ->whereMonth('report_date', \Carbon\Carbon::now()->month)
                ->whereYear('report_date', \Carbon\Carbon::now()->year)
                ->sum('setor_kolektan');

            $summary['sudah_disetorkan'] = \App\Models\DailyReport::where('shop_id', $shop->id)
                ->whereMonth('report_date', \Carbon\Carbon::now()->month)
                ->whereYear('report_date', \Carbon\Carbon::now()->year)
                ->sum('disetorkan');

            $data[$index] = $summary;
        }

        return $data;
    }

    private function getDashboardData($shop_id, $time_filter)
    {
        $role = Auth::user()?->role;
        $scopeTag = $role === 'investor'
            ? ('_inv_' . Auth::id())
            : ($role === 'admin' ? ('_adm_' . Auth::id()) : '');
        $cacheKey = 'dashboard_data_' . ($shop_id ?: 'all') . '_' . $time_filter . $scopeTag;

        $data = \Illuminate\Support\Facades\Cache::remember($cacheKey, 300, function () use ($shop_id, $time_filter) {
            $sales = $this->getSales($shop_id, $time_filter);
            $summaries = $this->getSummaries($shop_id);

            $total_penjualan_bersih_rp = 0;
            $total_pembelian_rp = 0;
            $total_laba_kotor = 0;
            $total_volume = 0;
            $total_losses_gain_vol = 0;
            $total_losses_gain_rp = 0;
            $total_laba_bersih = 0;
            $total_investor_share = 0;
            $total_corporate_share = 0;
            $total_belum_disetorkan = 0;
            $total_sudah_disetorkan = 0;
            $total_setor_kolektan = 0;
            $total_gaji_berjalan = 0;
            $total_gaji_berjalan_thp = 0;

            foreach ($summaries as $summary) {
                $total_penjualan_bersih_rp += $summary['omzet'] ?? ($summary['jumlah_penjualan_bersih_rp'] ?? 0);
                $total_pembelian_rp += $summary['jumlah_pembelian_rp'] ?? 0;
                $total_laba_kotor += $summary['laba_kotor'] ?? 0;
                $total_volume += $summary['jumlah_penjualan'] ?? 0;
                $total_losses_gain_vol += $summary['total_losses_gain_vol'] ?? 0;
                $total_losses_gain_rp  += $summary['total_losses_gain_rp']  ?? 0;
                $total_laba_bersih     += $summary['laba_bersih']     ?? 0;
                $total_investor_share  += $summary['investor_share']  ?? 0;
                $total_corporate_share += $summary['corporate_share'] ?? 0;
                $total_belum_disetorkan+= $summary['belum_disetorkan'] ?? 0;
                $total_sudah_disetorkan+= $summary['sudah_disetorkan'] ?? 0;
                $total_setor_kolektan  += $summary['total_setor_kolektan'] ?? 0;
                $total_gaji_berjalan   += $summary['gaji_berjalan'] ?? 0;
                $total_gaji_berjalan_thp += $summary['gaji_berjalan_thp'] ?? 0;
            }

            return [
                'sales' => $sales,
                'summaries' => $summaries,
                'totals' => [
                    'penjualan_bersih'   => $total_penjualan_bersih_rp,
                    'pembelian'          => $total_pembelian_rp,
                    'laba_kotor'         => $total_laba_kotor,
                    'volume'             => $total_volume,
                    'losses_gain_vol'    => $total_losses_gain_vol,
                    'losses_gain_rp'     => $total_losses_gain_rp,
                    'laba_bersih'        => $total_laba_bersih,
                    'investor_share'     => $total_investor_share,
                    'corporate_share'    => $total_corporate_share,
                    'belum_disetorkan'   => $total_belum_disetorkan,
                    'sudah_disetorkan'   => $total_sudah_disetorkan,
                    'setor_kolektan'     => $total_setor_kolektan,
                    'gaji_berjalan'      => $total_gaji_berjalan,
                    'gaji_berjalan_thp'  => $total_gaji_berjalan_thp,
                ]
            ];
        });

        // Sisa Stok Tangki selalu diambil real-time dari Laporan Harian / Penerimaan terbaru (tanpa cache)
        $data['stocks'] = $this->getStocks($shop_id);

        return $data;
    }

    protected function getStocks($shop_id)
    {
        $shops = Shop::query();

        if (\Illuminate\Support\Facades\Auth::user()->role === 'investor') {
            $shopIds = $this->getInvestorShopIds();
            $shops->whereIn('id', $shopIds);
        } elseif (\Illuminate\Support\Facades\Auth::user()->role === 'admin') {
            $shopIds = $this->getAdminShopIds();
            $shops->whereIn('id', !empty($shopIds) ? $shopIds : [-1]);
        }

        if ($shop_id) {
            $shops->where('id', $shop_id);
        }

        $shops = $shops->get();

        $data = [
            'labels' => [],
            'datasets' => [
                [
                    'label' => 'Stok',
                    'data' => [],
                    'backgroundColor' => [], // Warna latar belakang untuk setiap bar
                ],
                [
                    'label' => 'Kapasitas',
                    'data' => [],
                    'backgroundColor' => [], // Warna latar belakang untuk setiap bar
                ],
            ]
        ];
        foreach ($shops as $shop) {
            $data['labels'][] = $shop->nama;

            $latest_report = DailyReport::where('shop_id', $shop->id)
                ->orderByRaw('COALESCE(report_date, DATE(created_at)) DESC')
                ->orderBy('created_at', 'desc')
                ->orderBy('id', 'desc')
                ->first();
            $latest_incoming = \App\Models\Incoming::where('shop_id', $shop->id)
                ->orderBy('created_at', 'desc')
                ->orderBy('id', 'desc')
                ->first();

            $reportDate = $latest_report
                ? ($latest_report->report_date
                    ? Carbon::parse($latest_report->report_date)->format('Y-m-d')
                    : $latest_report->created_at?->format('Y-m-d'))
                : null;
            $incomingDate = $latest_incoming && $latest_incoming->created_at
                ? $latest_incoming->created_at->format('Y-m-d')
                : null;

            $useIncoming = $latest_incoming
                && floatval($latest_incoming->stik_akhir ?? 0) > 0
                && (
                    !$latest_report
                    || $incomingDate > $reportDate
                    || ($incomingDate === $reportDate && $latest_incoming->created_at > $latest_report->created_at)
                );

            if ($useIncoming) {
                $stok_akhir = round(floatval($latest_incoming->stik_akhir) * floatval($shop->skala ?: 21.49), 2);
            } elseif ($latest_report) {
                $stok_akhir = round(floatval($latest_report->stok_akhir_aktual), 2);
            } else {
                $stok_akhir = round(floatval($shop->stok_awal ?? ($shop->stik_awal ? floatval($shop->stik_awal) * floatval($shop->skala ?: 21.49) : 0)), 2);
            }

            $data['datasets'][0]['data'][] = $stok_akhir;
            $data['datasets'][1]['data'][] = $shop->kapasitas;
            // Tentukan warna berdasarkan kondisi stok kurang dari 1500
            if ($stok_akhir < 1500) {
                $data['datasets'][0]['backgroundColor'][] = '#ff4d5e'; // Warna merah jika stok kurang
            } else {
                $data['datasets'][0]['backgroundColor'][] = '#2ed573'; // Warna hijau jika stok cukup
            }
            $data['datasets'][1]['backgroundColor'][] = '#e9ecef';
        }


        return $data;
    }


    protected function getSales($shop_id, $time_filter)
    {
        $shops = Shop::query();

        if (\Illuminate\Support\Facades\Auth::user()->role === 'investor') {
            $shopIds = $this->getInvestorShopIds();
            $shops->whereIn('id', $shopIds);
        } elseif (\Illuminate\Support\Facades\Auth::user()->role === 'admin') {
            $shopIds = $this->getAdminShopIds();
            $shops->whereIn('id', !empty($shopIds) ? $shopIds : [-1]);
        }

        if ($shop_id) {
            $shops->where('id', $shop_id);
        }

        $shops = $shops->get();

        $labels = [];
        $datasets = [];
        $color = ['#059669', '#2563eb', '#d97706', '#7c3aed', '#e11d48', '#0891b2', '#4f46e5', '#db2777'];

        foreach ($shops as $index => $shop) {
            $buckets = [];

            if ($time_filter === 'month') {
                $startMonth = Carbon::now()->startOfYear();
                $endMonth = Carbon::now()->endOfYear();
                $currentMonth = $startMonth->copy();
                while ($currentMonth <= $endMonth) {
                    $buckets[$currentMonth->format('M Y')] = 0;
                    $currentMonth->addMonth();
                }

                $reports = DailyReport::where('shop_id', $shop->id)
                    ->where('report_date', '>=', $startMonth)
                    ->with(['periods', 'testPumps', 'shop'])
                    ->get();

                foreach ($reports as $item) {
                    $key = $item->created_at->format('M Y');
                    if (isset($buckets[$key])) {
                        $buckets[$key] += $item->volume_penjualan;
                    }
                }
            } elseif ($time_filter === 'week') {
                $startDateOfMonth = Carbon::now()->startOfMonth();
                $endDate = Carbon::now()->endOfMonth();
                $currentDate = $startDateOfMonth->copy();
                while ($currentDate <= $endDate) {
                    $daysDiff = $currentDate->diffInDays($startDateOfMonth);
                    $weekOfMonth = ceil(($daysDiff + $startDateOfMonth->dayOfWeek) / 7);
                    $buckets["Minggu ke-" . $weekOfMonth] = 0;
                    $currentDate->addWeek();
                }

                $reports = DailyReport::where('shop_id', $shop->id)
                    ->whereMonth('report_date', Carbon::now()->month)
                    ->whereYear('report_date', Carbon::now()->year)
                    ->with(['periods', 'testPumps', 'shop'])
                    ->get();

                foreach ($reports as $item) {
                    $daysDiff = $item->created_at->diffInDays($startDateOfMonth);
                    $weekOfMonth = ceil(($daysDiff + $startDateOfMonth->dayOfWeek) / 7);
                    $key = "Minggu ke-" . $weekOfMonth;
                    if (isset($buckets[$key])) {
                        $buckets[$key] += $item->volume_penjualan;
                    }
                }
            } else {
                $startDate = Carbon::now()->startOfMonth();
                $endDate = Carbon::now()->endOfMonth();
                $currentDate = $startDate->copy();
                while ($currentDate <= $endDate) {
                    $buckets[$currentDate->format('d M')] = 0;
                    $currentDate->addDay();
                }

                $reports = DailyReport::where('shop_id', $shop->id)
                    ->whereMonth('report_date', Carbon::now()->month)
                    ->whereYear('report_date', Carbon::now()->year)
                    ->with(['periods', 'testPumps', 'shop'])
                    ->get();

                foreach ($reports as $item) {
                    $key = $item->created_at->format('d M');
                    if (isset($buckets[$key])) {
                        $buckets[$key] += $item->volume_penjualan;
                    }
                }
            }

            if ($index === 0) {
                $labels = array_keys($buckets);
            }

            $datasets[] = [
                'label' => $shop->nama,
                'data' => array_values($buckets),
                'backgroundColor' => $color[$index % count($color)]
            ];
        }

        return [
            'labels' => $labels,
            'datasets' => $datasets,
        ];
    }
}
