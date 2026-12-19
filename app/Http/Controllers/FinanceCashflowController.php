<?php

namespace App\Http\Controllers;

use App\Models\Shop;
use App\Models\DailyReport;
use App\Models\Spending;
use App\Models\CapitalRecap;
use App\Models\Purchase;
use App\Services\StockPredictionService;
use App\Services\AnomalyDetectionService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;

class FinanceCashflowController extends Controller
{
    public function index(Request $request)
    {
        $shops = Shop::all();
        if (Auth::user()->role === 'admin') {
            $adminShopId = Auth::user()->admin?->shop_id;
            $shops = $adminShopId ? Shop::where('id', $adminShopId)->get() : collect();
        } elseif (Auth::user()->role === 'investor') {
            $shops = Auth::user()->investor?->shops ?? collect();
        }

        $allowedIds = $shops->pluck('id')->map(fn($id) => (int) $id)->toArray();
        $requestedShopId = $request->input('shop_id');
        if ($requestedShopId && in_array((int) $requestedShopId, $allowedIds, true)) {
            $selectedShopId = (int) $requestedShopId;
        } else {
            $selectedShopId = $shops->first()?->id ? (int) $shops->first()->id : null;
        }
        $selectedMonth  = $request->input('bulan', Carbon::now()->format('Y-m'));
        [$year, $month] = explode('-', $selectedMonth);

        // Daily Reports untuk toko & bulan terpilih
        $reports = DailyReport::where('shop_id', $selectedShopId)
            ->whereYear('created_at', $year)
            ->whereMonth('created_at', $month)
            ->orderBy('created_at', 'asc')
            ->get();

        // Agregat Cashflow
        $totalPendapatan  = $reports->sum('pendapatan');
        $totalRupiahSales = $reports->sum('rupiah_penjualan');
        $totalSpendings   = $reports->sum('total_spendings');
        $totalDisetorkan  = $reports->sum('disetorkan');
        $totalLossesGain  = $reports->sum('losses_gain');

        // Capital Recap terkini
        $capitalRecap = CapitalRecap::where('shop_id', $selectedShopId)
            ->where('tahun', $year)
            ->where('bulan', $month)
            ->first();

        $purchases = Purchase::where('shop_id', $selectedShopId)
            ->whereYear('purchase_date', $year)
            ->whereMonth('purchase_date', $month)
            ->get();
        $totalPurchasesNominal = $purchases->sum('total_bayar');

        $stockPrediction = $selectedShopId
            ? StockPredictionService::predictForShop($selectedShopId)
            : [
                'avg_daily_sales' => 0,
                'days_remaining' => 999,
                'current_stok' => 0,
                'is_critical' => false,
                'recommended_order_date' => null,
                'suggested_volume' => 0,
            ];

        // Anomaly Scan pada laporan bulan ini
        $anomalies = [];
        foreach ($reports as $rep) {
            $check = AnomalyDetectionService::check($rep);
            if ($check['is_anomalous']) {
                $anomalies[] = [
                    'report_id' => $rep->id,
                    'tanggal'   => Carbon::parse($rep->created_at)->format('d M Y'),
                    'reasons'   => $check['reasons'],
                ];
            }
        }

        return view('finance.cashflow_dashboard', compact(
            'shops',
            'selectedShopId',
            'selectedMonth',
            'reports',
            'totalPendapatan',
            'totalRupiahSales',
            'totalSpendings',
            'totalDisetorkan',
            'totalLossesGain',
            'capitalRecap',
            'purchases',
            'totalPurchasesNominal',
            'stockPrediction',
            'anomalies'
        ));
    }
}
