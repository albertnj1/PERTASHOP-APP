<?php

namespace App\Http\Controllers;

use App\Models\Shop;
use App\Models\Purchase;
use App\Models\DailyReport;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use Yajra\DataTables\Facades\DataTables;

class ModalController extends Controller
{

    public function index(Request $request)
    {
        if ($request->ajax()) {
            $shop_id = $request->input('shop_id');

            if (Auth::user()->role == 'investor') {
                $investor_shops = Auth::user()->investor?->shops->pluck('id')->toArray() ?? [];
                if (!$shop_id || !in_array($shop_id, $investor_shops)) {
                    $shop_id = reset($investor_shops) ?: 1;
                }
            } elseif (Auth::user()->role == 'admin') {
                $admin_shops = $this->getAdminShopIds();
                if (!$shop_id || !in_array((int) $shop_id, $admin_shops, true)) {
                    $shop_id = reset($admin_shops) ?: 1;
                }
            } else {
                $shop_id = $shop_id ?: (Shop::first()?->id ?: 1);
            }

            $driver = \Illuminate\Support\Facades\DB::getDriverName();
            $dateFormat = $driver === 'pgsql'
                ? "TO_CHAR(created_at, 'YYYY-MM')"
                : ($driver === 'sqlite' ? "strftime('%Y-%m', created_at)" : "DATE_FORMAT(created_at, '%Y-%m')");
            $recapMonthExpr = $driver === 'pgsql'
                ? "CONCAT(tahun, '-', LPAD(CAST(bulan AS TEXT), 2, '0'))"
                : ($driver === 'sqlite' ? "printf('%04d-%02d', tahun, bulan)" : "CONCAT(tahun, '-', LPAD(CAST(bulan AS CHAR), 2, '0'))");

            $subDaily = \Illuminate\Support\Facades\DB::table('daily_reports')
                ->where('shop_id', $shop_id)
                ->selectRaw("{$dateFormat} as bulan");

            $subMonthly = \Illuminate\Support\Facades\DB::table('monthly_reports')
                ->where('shop_id', $shop_id)
                ->selectRaw("bulan_tahun as bulan");

            $subRecap = \Illuminate\Support\Facades\DB::table('capital_recaps')
                ->where('shop_id', $shop_id)
                ->selectRaw("{$recapMonthExpr} as bulan");

            $salesQuery = \Illuminate\Support\Facades\DB::query()->fromSub(
                $subDaily->union($subMonthly)->union($subRecap),
                'unique_months'
            )->select('bulan')->groupBy('bulan');

            $dt = DataTables::of($salesQuery)->addIndexColumn();

            $columnsToIgnore = ['modal_akhir', 'ekuitas_aktual', 'selisih', 'status_balance'];
            foreach ($columnsToIgnore as $col) {
                $dt->filterColumn($col, function($query, $keyword) {});
                $dt->orderColumn($col, function($query, $order) {});
            }

            $dt->orderColumn('DT_RowIndex', function($query, $order) {
                $query->orderBy('bulan', $order);
            });

            $response = $dt->make(true)->getData(true);

            foreach ($response['data'] as &$row) {
                list($year, $month) = explode('-', $row['bulan']);
                $recap = \App\Models\CapitalRecap::where('shop_id', $shop_id)
                         ->where('tahun', (int)$year)
                         ->where('bulan', (int)$month)->first();
                         
                $monthlyRep = \App\Models\MonthlyReport::where('shop_id', $shop_id)
                         ->where('bulan_tahun', $row['bulan'])->first();
                         
                $row['modal_akhir'] = $recap ? $recap->posisi_akhir_modal : ($monthlyRep ? $monthlyRep->saldo_akhir_modal : 0);
                
                // ASET
                $summary = \App\Http\Controllers\LabaKotorController::getSummary($shop_id, $row['bulan']);
                $sisa_stok_aktual_rp = $summary['sisa_stok_akhir_rp'] ?? 0;
                
                $reports = \App\Models\DailyReport::where('shop_id', $shop_id)
                            ->whereYear('created_at', $year)
                            ->whereMonth('created_at', $month)->get();
                $kas_tangan = $reports->groupBy('operator_id')->map(function($item) { return $item->last(); })->sum('belum_disetorkan');
                
                $endOfMonth = Carbon::create($year, $month)->endOfMonth();
                
                $piutang = \Illuminate\Support\Facades\DB::table('receivables')
                            ->where('shop_id', $shop_id)
                            ->where('tanggal', '<=', $endOfMonth)
                            ->selectRaw('SUM(jumlah_piutang - jumlah_dibayar) as total')->first()->total ?? 0;
                            
                $operator_ids = \App\Models\Operator::where('shop_id', $shop_id)->pluck('id');
                $kasbon = \Illuminate\Support\Facades\DB::table('employee_loans')
                            ->whereIn('operator_id', $operator_ids)
                            ->where('tanggal', '<=', $endOfMonth)
                            ->sum('jumlah');
                            
                // KEWAJIBAN
                $purchases = \App\Models\Purchase::where('shop_id', $shop_id)
                            ->where('created_at', '<=', $endOfMonth)
                            ->get();
                $hutang_do = 0;
                foreach ($purchases as $p) {
                    $paid = \Illuminate\Support\Facades\DB::table('purchase_payments')->where('purchase_id', $p->id)->where('tanggal_bayar', '<=', $endOfMonth)->sum('jumlah_bayar');
                    $hutang_do += ($p->total_bayar - $paid);
                }
                            
                $tabungan = \Illuminate\Support\Facades\DB::table('employee_savings')
                            ->whereIn('operator_id', $operator_ids)
                            ->where('tanggal', '<=', $endOfMonth)
                            ->selectRaw("SUM(CASE WHEN jenis = 'setoran' THEN jumlah ELSE -jumlah END) as total")->first()->total ?? 0;
                            
                $row['ekuitas_aktual'] = ($kas_tangan + $sisa_stok_aktual_rp + $piutang + $kasbon) - ($hutang_do + $tabungan);
                if ($monthlyRep && $row['ekuitas_aktual'] == 0) {
                    $row['ekuitas_aktual'] = $monthlyRep->saldo_akhir_modal;
                }

                $row['selisih'] = $row['ekuitas_aktual'] - $row['modal_akhir'];
                
                if (round($row['selisih'], 2) == 0) {
                    $row['status_balance'] = '<span class="badge badge-success">BALANCE</span>';
                } else {
                    $row['status_balance'] = '<span class="badge badge-danger">TIDAK BALANCE</span>';
                }

                $row['shop_id'] = $shop_id;
                $rowSource = $recap ? ($recap->source ?? 'system_auto') : 'system_auto';
                $row['source_badge'] = $rowSource === 'historical_import'
                    ? '<span class="badge badge-info" title="Data historis hasil import Excel (dilindungi)"><i class="fas fa-file-import mr-1"></i>Historical Import</span>'
                    : '<span class="badge badge-light border text-muted" title="Kalkulasi otomatis sistem"><i class="fas fa-cogs mr-1"></i>System Auto</span>';
                $row['action'] = '<a href="' . route('modal.edit', ['shop_id' => $shop_id, 'year_month' => $row['bulan']]) . '" class="btn btn-sm btn-info" title="Detail"><i class="fa fa-list mr-1"></i> Detail</a>';
            }

            return response()->json($response);
        }

        $shops = $this->getRoleScopedShops();


        return view('modal.index', compact('shops'));
    }

    public function edit(string $shop_id, string $year_month)
    {
        $shop = Shop::findOrFail($shop_id);
        $this->ensureInvestorOwnsShop((int) $shop->id);
        $date = Carbon::createFromFormat('Y-m', $year_month);

        $daily_reports = DailyReport::where('shop_id', $shop_id)
            ->whereYear('created_at', $date->year)
            ->whereMonth('created_at', $date->month)
            ->get();

        $latestReport = DailyReport::where('shop_id', $shop_id)
            ->whereYear('created_at', $date->year)
            ->whereMonth('created_at', $date->month)
            ->latest()->first();

        $harga_beli = 0;
        if ($latestReport) {
            if ($latestReport->periods()->exists()) {
                $latestPeriod = $latestReport->periods()->latest()->first();
                $harga_beli = $latestPeriod && $latestPeriod->price ? $latestPeriod->price->harga_beli : 0;
            } else {
                $harga_beli = $latestReport->price ? $latestReport->price->harga_beli : 0;
            }
        }

        $purchases = Purchase::where('shop_id', $shop_id)->whereYear('created_at', $date->year)
            ->whereMonth('created_at', $date->month)->latest()->first();

        $sisa_do = $purchases ? $purchases->sisa : 0;

        $rupiah_sisa_do = $sisa_do * $harga_beli;

        $report_by_operator = $daily_reports->groupBy('operator_id');

        //get latest daily report each operator
        $report_by_operator = $report_by_operator->map(function ($item) {
            return $item->last();
        });

        $belum_disetorkan = $report_by_operator->sum('belum_disetorkan');


        $laba_bersih = LabaBersihController::getLabaBersih($shop_id, $year_month);
        $alokasi_keuntungan = $laba_bersih['alokasi_modal'];
        $profit_sharing = $laba_bersih['laba_bersih_dibagi'];

        return view('modal.edit', compact('shop', 'date', 'alokasi_keuntungan', 'profit_sharing', 'belum_disetorkan', 'sisa_do', 'rupiah_sisa_do', 'harga_beli'));
    }

    public function importHistory(Request $request)
    {
        $role = Auth::user()?->role;
        if (!in_array($role, ['super-admin', 'super_admin', 'superadmin', 'admin'], true)) {
            abort(403, 'Hanya Super Admin atau Admin yang dapat mengimpor riwayat Rekap Modal.');
        }

        $validated = $request->validate([
            'shop_id'    => 'required|exists:shops,id',
            'excel_file' => 'required|file|mimes:xlsx,xls|max:10240',
        ]);

        if ($role === 'admin') {
            $adminShops = $this->getAdminShopIds();
            if (!in_array((int) $validated['shop_id'], $adminShops, true)) {
                abort(403, 'Anda tidak memiliki akses ke cabang Pertashop ini.');
            }
        }

        $shop = Shop::findOrFail((int) $validated['shop_id']);

        try {
            $result = \App\Services\CapitalRecapHistoryImportService::importFromFile(
                $request->file('excel_file')->getRealPath(),
                $shop
            );
        } catch (\Throwable $e) {
            return back()->withErrors(['excel_file' => 'Gagal mengimpor Excel Rekap Modal: ' . $e->getMessage()]);
        }

        $range = ($result['first_period'] && $result['last_period'])
            ? " ({$result['first_period']} s/d {$result['last_period']})"
            : '';

        \App\Models\AuditLog::log(
            action: 'REKAP_MODAL_IMPORT_HISTORY',
            modelType: \App\Models\CapitalRecap::class,
            modelId: $shop->id,
            description: "Import Rekap Modal {$shop->nama}{$range}: {$result['imported']} baru, {$result['updated']} diperbarui, {$result['skipped']} dilewati.",
            shopId: (int) $shop->id
        );

        return back()->with(
            'success',
            "Import Rekap Modal {$shop->nama} dari sheet \"{$result['sheet_name']}\"{$range} berhasil: "
            . "{$result['imported']} baru, {$result['updated']} diperbarui, {$result['skipped']} dilewati (sudah system_auto)."
        );
    }
}
