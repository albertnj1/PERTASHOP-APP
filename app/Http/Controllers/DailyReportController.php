<?php

namespace App\Http\Controllers;

use App\Models\Shop;
use App\Models\Operator;
use App\Models\Price;
use App\Models\Spending;
use App\Models\DailyReport;
use App\Models\Incoming;
use App\Models\TestPump;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use App\Models\PriceAuditLog;
use App\Models\Kolektan;
use App\Models\ShiftSchedule;
use App\Models\AuditLog;
use Illuminate\Support\Facades\Cache;
use Yajra\DataTables\Facades\DataTables;

use App\Models\BackdateExcelFile;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use Barryvdh\DomPDF\Facade\Pdf;

class DailyReportController extends Controller
{
    /**
     * Resolve active shop, startDate, and endDate for index and exports.
     */
    protected function resolveShopAndDates(Request $request): array
    {
        $user = Auth::user();
        if ($user->role == 'admin') {
            $admin_shops = $this->getAdminShopIds();
            $shop_id = $request->input('shop_id');
            if (!$shop_id || !in_array((int) $shop_id, $admin_shops, true)) {
                $shop_id = $admin_shops[0] ?? null;
            }
        } elseif ($user->role == 'operator') {
            $shop_id = $user->operator?->shop_id;
        } elseif ($user->role == 'investor') {
            $investor_shops = $user->investor?->shops->pluck('id')->toArray() ?? [];
            $shop_id = $request->input('shop_id');
            if (!$shop_id || !in_array($shop_id, $investor_shops)) {
                $shop_id = reset($investor_shops) ?: Shop::first()?->id;
            }
        } else {
            // Super Admin / Manager: default to first existing shop in DB
            $defaultShop = Shop::first();
            $shop_id = $request->input('shop_id', $defaultShop?->id);
        }

        $shop = Shop::find($shop_id) ?? Shop::first();

        // Default rentang tanggal: Bulan Ini (awal bulan s/d hari ini)
        $startDate = $request->input('start_date', Carbon::now()->startOfMonth()->format('Y-m-d'));
        $endDate   = $request->input('end_date', Carbon::now()->format('Y-m-d'));

        return [$shop, $startDate, $endDate];
    }

    /**
     * Calculate summary aggregates for a collection of reports.
     */
    protected function calculateTotals($reports): array
    {
        return [
            'penerimaan'       => (float) $reports->sum('penerimaan'),
            'volume_penjualan' => (float) $reports->sum('volume_penjualan'),
            'rupiah_penjualan' => (float) $reports->sum('rupiah_penjualan'),
            'losses_gain'      => (float) $reports->sum('losses_gain'),
            'pengeluaran'      => (float) $reports->sum('pengeluaran'),
            'pendapatan'       => (float) $reports->sum('pendapatan'),
            'disetorkan'       => (float) $reports->sum('disetorkan'),
            'running_balance'  => (float) ($reports->last()?->running_balance_setoran ?? 0),
        ];
    }

    /**
     * Filter dan urutkan query laporan harian berdasarkan tanggal operasional (report_date -> created_at).
     */
    protected function applyOperationalDateFilter($query, ?string $startDate, ?string $endDate, string $direction = 'desc'): void
    {
        $hasTanggal = \Illuminate\Support\Facades\Schema::hasColumn('daily_reports', 'tanggal');
        $hasReportDate = \Illuminate\Support\Facades\Schema::hasColumn('daily_reports', 'report_date');
        $dateExpr = $hasTanggal
            ? 'DATE(tanggal)'
            : ($hasReportDate ? 'COALESCE(report_date, DATE(created_at))' : 'DATE(created_at)');

        if ($startDate && $endDate) {
            $query->whereRaw("{$dateExpr} >= ? AND {$dateExpr} <= ?", [$startDate, $endDate]);
        } elseif ($startDate) {
            $query->whereRaw("{$dateExpr} >= ?", [$startDate]);
        } elseif ($endDate) {
            $query->whereRaw("{$dateExpr} <= ?", [$endDate]);
        }

        $dir = strtolower($direction) === 'asc' ? 'asc' : 'desc';
        $query->orderByRaw("{$dateExpr} {$dir}")
              ->orderBy('created_at', $dir)
              ->orderBy('id', $dir);
    }

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        [$shop, $startDate, $endDate] = $this->resolveShopAndDates($request);

        if ($request->ajax()) {
            $query = DailyReport::with(['operator.user', 'spendings', 'incomings', 'testPumps', 'backdateFile'])
                ->where('shop_id', $shop?->id);

            $this->applyOperationalDateFilter($query, $startDate, $endDate, 'desc');

            // PENTING: Data Backdate Arsip (sumber_data = 'import_excel_arsip') TIDAK LAGI DIBLOKIR.
            // Seluruh data (manual maupun upload arsip backdate) akan tampil sesuai periode tanggal operasionalnya.
            $data = $query->get();

            return DataTables::of($data)
                ->addIndexColumn()
                ->addColumn('action', function ($row) use ($data) {
                    $button = '';

                    // Jika merupakan data hasil arsip historis
                    if ($row->sumber_data === 'import_excel_arsip') {
                        $button .= '<span class="badge badge-info mr-1" title="Data dari Arsip Historis" style="font-size: 11px; padding: 4px 8px;"><i class="fa fa-history mr-1"></i>Arsip</span>';
                    }

                    if ($row->is_rain_pending_stik) {
                        $button .= '<span class="badge badge-info mr-1" title="Stik akhir sementara pakai stok teoritis karena hujan"><i class="fas fa-cloud-rain mr-1"></i>Pending Stik (Hujan)</span>';
                        if ($row->rain_edit_requested_at) {
                            $button .= '<span class="badge badge-warning mr-1" title="Menunggu Admin / Super Admin mengedit stik akhir"><i class="fas fa-clock mr-1"></i>Request Edit Terkirim</span>';
                        } elseif (Auth::user()->role == 'operator' && $row->operator_id === Auth::user()->operator?->id) {
                            $button .= '<button type="button" class="btn btn-sm btn-warning mr-1 btn-request-rain-edit" data-id="' . $row->id . '" title="Ajukan Edit Stik Akhir (Susulan Hujan)"><i class="fas fa-paper-plane mr-1"></i>Request Edit</button>';
                        }
                    }

                    $isPayrollFinal = \App\Models\PayrollPeriod::isPeriodFinalized(
                        (int) $row->shop_id,
                        $row->report_date ?? $row->created_at
                    );
                    $isSuperAdmin = in_array(Auth::user()->role, ['super-admin', 'super_admin', 'superadmin'], true);

                    if ($isPayrollFinal) {
                        $button .= '<span class="badge badge-dark mr-1" title="Penggajian periode ini sudah difinalisasi"><i class="fa fa-lock mr-1"></i>Periode Terkunci (Payroll Final)</span>';
                    }

                    if (Auth::user()->role == 'operator') {
                        $lastRow = $data->first();
                        if ($row->sumber_data !== 'import_excel_arsip' && $row->id === $lastRow?->id && $row->operator_id === Auth::user()->operator?->id) {
                            if ($isPayrollFinal) {
                                // Dikunci karena Payroll Final
                            } elseif ($this->isLockedPastMidnightForUser($row)) {
                                $button .= '<span class="badge badge-secondary" title="Terkunci setelah pukul 23:59 (hanya Super Admin dapat mengedit)"><i class="fa fa-lock mr-1"></i>Terkunci</span>';
                            } else {
                                $button .= '<a href="' . route('daily-reports.edit', $row->id) . '" class="btn btn-sm btn-info mr-1" title="Edit"><i class="fa fa-edit"></i></a>';
                                $button .= '<button class="btn btn-sm btn-danger btn-delete" title="Hapus" data-id="' . $row->id . '"><i class="fa fa-trash"></i></button>';
                            }
                        }
                    } elseif (Auth::user()->role == 'admin' || $isSuperAdmin) {
                        if ($isPayrollFinal && !$isSuperAdmin) {
                            // Admin Cabang tidak dapat mengedit/menghapus laporan pada periode Payroll Final
                        } elseif ($this->isLockedPastMidnightForUser($row)) {
                            $button .= '<span class="badge badge-secondary" title="Terkunci setelah pukul 23:59 (hanya Super Admin dapat mengedit)"><i class="fa fa-lock mr-1"></i>Terkunci</span>';
                        } else {
                            if ($row->sumber_data !== 'import_excel_arsip') {
                                $button .= '<a href="' . route('daily-reports.edit', $row->id) . '" class="btn btn-sm btn-info mr-1" title="Edit"><i class="fa fa-edit"></i></a>';
                            }
                            $button .= '<button class="btn btn-sm btn-danger btn-delete mr-1" title="Hapus" data-id="' . $row->id . '"><i class="fa fa-trash"></i></button>';
                        }
                    }

                    $tglWa = $row->report_date
                        ? \Carbon\Carbon::parse($row->report_date)->translatedFormat('d M Y')
                        : \Carbon\Carbon::parse($row->created_at)->translatedFormat('d M Y');
                    $waText = "*LAPORAN HARIAN PERTASHOP*\n"
                        . "Cabang: " . ($row->shop->nama ?? '-') . "\n"
                        . "Tanggal: {$tglWa}\n"
                        . "Totalisator: " . number_format((float) $row->totalisator_awal, 3, ',', '.') . " -> " . number_format((float) $row->totalisator_akhir, 3, ',', '.') . "\n"
                        . "Liter Terjual: " . formatNumber($row->volume_penjualan_aktual) . " L\n"
                        . "Total Setoran: Rp " . number_format((float) $row->disetorkan, 0, ',', '.') . "\n"
                        . "Losses/Gain: " . formatNumber($row->losses_gain) . " L";
                    $button .= '<button type="button" class="btn btn-sm btn-success btn-copy-wa" title="Salin Laporan WA" data-wa="' . e($waText) . '"><i class="fab fa-whatsapp"></i></button>';

                    return $button ?: '-';
                })
                ->rawColumns(['action'])
                ->make(true);
        }

        $shops = $this->getRoleScopedShops();

        $selectedShopId = $shop?->id;
        $finalizedMonths = $selectedShopId ? \App\Models\PayrollPeriod::getFinalizedMonthsForShop((int) $selectedShopId) : [];

        return view('daily_report.index', compact('shops', 'shop', 'selectedShopId', 'startDate', 'endDate', 'finalizedMonths'));
    }

    /**
     * Export Daily Reports to formatted Excel (.xlsx) using PhpSpreadsheet.
     */
    public function exportExcel(Request $request)
    {
        [$shop, $startDate, $endDate] = $this->resolveShopAndDates($request);

        $query = DailyReport::with(['operator.user', 'spendings', 'incomings', 'testPumps'])
            ->where('shop_id', $shop?->id);

        $this->applyOperationalDateFilter($query, $startDate, $endDate, 'asc');

        $reports = $query->get();
        $totals = $this->calculateTotals($reports);

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Laporan Harian');

        // Document Header Styling
        $sheet->mergeCells('A1:N1');
        $sheet->setCellValue('A1', 'LAPORAN OPERASIONAL HARIAN PERTASHOP');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14)->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('00529C'));

        $sheet->mergeCells('A2:N2');
        $shopInfo = ($shop ? $shop->nama . " (Kode: {$shop->kode})" : 'Semua Cabang') . ' — ' . ($shop?->alamat ?? '');
        $sheet->setCellValue('A2', $shopInfo);
        $sheet->getStyle('A2')->getFont()->setSize(10)->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('475569'));

        $sheet->mergeCells('A3:N3');
        $periodeText = "Periode: " . Carbon::parse($startDate)->translatedFormat('d M Y') . " s/d " . Carbon::parse($endDate)->translatedFormat('d M Y') . " | Total: " . count($reports) . " Laporan";
        $sheet->setCellValue('A3', $periodeText);
        $sheet->getStyle('A3')->getFont()->setItalic(true)->setSize(9)->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('64748B'));

        // Table Column Headers (Row 5)
        $headers = [
            'A5' => 'No',
            'B5' => 'Tanggal',
            'C5' => 'Sumber Data',
            'D5' => 'Operator',
            'E5' => 'Penerimaan (L)',
            'F5' => 'Volume Jual (L)',
            'G5' => 'Rupiah Penjualan',
            'H5' => 'Stok Akhir (L)',
            'I5' => 'Losses / Gain (L)',
            'J5' => 'Pengeluaran',
            'K5' => 'Pendapatan',
            'L5' => 'Disetorkan',
            'M5' => 'Saldo Belum Setor',
            'N5' => 'Status',
        ];

        foreach ($headers as $cell => $val) {
            $sheet->setCellValue($cell, $val);
        }

        $headerStyle = [
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'size' => 10],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '00529C']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '003366']]],
        ];
        $sheet->getStyle('A5:N5')->applyFromArray($headerStyle);
        $sheet->getRowDimension(5)->setRowHeight(25);

        // Populate Data Rows
        $rowNum = 6;
        foreach ($reports as $idx => $r) {
            $isBackdate = ($r->sumber_data === 'import_excel_arsip');
            $opName = $r->operator?->user?->name ?? ($isBackdate ? 'Arsip / Sistem' : '-');
            $sumberText = $isBackdate ? 'Backdate Arsip' : 'Input Manual';

            $sheet->setCellValue("A{$rowNum}", $idx + 1);
            $sheet->setCellValue("B{$rowNum}", Carbon::parse($r->created_at)->format('d/m/Y'));
            $sheet->setCellValue("C{$rowNum}", $sumberText);
            $sheet->setCellValue("D{$rowNum}", $opName);
            $sheet->setCellValue("E{$rowNum}", (float) $r->penerimaan);
            $sheet->setCellValue("F{$rowNum}", (float) $r->volume_penjualan);
            $sheet->setCellValue("G{$rowNum}", (float) $r->rupiah_penjualan);
            $sheet->setCellValue("H{$rowNum}", (float) $r->stok_akhir_aktual);
            $sheet->setCellValue("I{$rowNum}", (float) $r->losses_gain);
            $sheet->setCellValue("J{$rowNum}", (float) $r->pengeluaran);
            $sheet->setCellValue("K{$rowNum}", (float) $r->pendapatan);
            $sheet->setCellValue("L{$rowNum}", (float) $r->disetorkan);
            $sheet->setCellValue("M{$rowNum}", (float) $r->running_balance_setoran);
            $statusLabel = in_array($r->status_lifecycle, [null, '', 'draft'], true) ? 'Terkirim' : ucfirst($r->status_lifecycle);
            $sheet->setCellValue("N{$rowNum}", $statusLabel);

            // Number formats
            $sheet->getStyle("E{$rowNum}:F{$rowNum}")->getNumberFormat()->setFormatCode('#,##0.###');
            $sheet->getStyle("G{$rowNum}")->getNumberFormat()->setFormatCode('"Rp "#,##0');
            $sheet->getStyle("H{$rowNum}:I{$rowNum}")->getNumberFormat()->setFormatCode('#,##0.###');
            $sheet->getStyle("J{$rowNum}:M{$rowNum}")->getNumberFormat()->setFormatCode('"Rp "#,##0');

            // Alignment
            $sheet->getStyle("A{$rowNum}:C{$rowNum}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("N{$rowNum}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("E{$rowNum}:M{$rowNum}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);

            // Row zebra striping
            if ($rowNum % 2 == 1) {
                $sheet->getStyle("A{$rowNum}:N{$rowNum}")->getFill()
                    ->setFillType(Fill::FILL_SOLID)
                    ->getStartColor()->setRGB('F8FAFC');
            }

            $rowNum++;
        }

        // Summary Total Row
        if (count($reports) > 0) {
            $sheet->mergeCells("A{$rowNum}:D{$rowNum}");
            $sheet->setCellValue("A{$rowNum}", 'TOTAL KESELURUHAN');
            $sheet->setCellValue("E{$rowNum}", $totals['penerimaan']);
            $sheet->setCellValue("F{$rowNum}", $totals['volume_penjualan']);
            $sheet->setCellValue("G{$rowNum}", $totals['rupiah_penjualan']);
            $sheet->setCellValue("H{$rowNum}", '-');
            $sheet->setCellValue("I{$rowNum}", $totals['losses_gain']);
            $sheet->setCellValue("J{$rowNum}", $totals['pengeluaran']);
            $sheet->setCellValue("K{$rowNum}", $totals['pendapatan']);
            $sheet->setCellValue("L{$rowNum}", $totals['disetorkan']);
            $sheet->setCellValue("M{$rowNum}", $totals['running_balance']);
            $sheet->setCellValue("N{$rowNum}", '-');

            $sheet->getStyle("E{$rowNum}:F{$rowNum}")->getNumberFormat()->setFormatCode('#,##0.###');
            $sheet->getStyle("G{$rowNum}")->getNumberFormat()->setFormatCode('"Rp "#,##0');
            $sheet->getStyle("I{$rowNum}")->getNumberFormat()->setFormatCode('#,##0.###');
            $sheet->getStyle("J{$rowNum}:M{$rowNum}")->getNumberFormat()->setFormatCode('"Rp "#,##0');

            $totalStyle = [
                'font' => ['bold' => true, 'color' => ['rgb' => '0F172A'], 'size' => 10],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'E2E8F0']],
                'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
                'borders' => [
                    'top' => ['borderStyle' => Border::BORDER_MEDIUM, 'color' => ['rgb' => '64748B']],
                    'bottom' => ['borderStyle' => Border::BORDER_DOUBLE, 'color' => ['rgb' => '64748B']],
                ],
            ];
            $sheet->getStyle("A{$rowNum}:N{$rowNum}")->applyFromArray($totalStyle);
            $sheet->getStyle("A{$rowNum}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("E{$rowNum}:M{$rowNum}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
            $sheet->getStyle("H{$rowNum}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("N{$rowNum}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getRowDimension($rowNum)->setRowHeight(22);
        }

        // Apply border to entire table
        $lastRow = count($reports) > 0 ? $rowNum : 5;
        $sheet->getStyle("A5:N{$lastRow}")->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->getColor()->setRGB('CBD5E1');

        // Auto-fit column widths
        foreach (range('A', 'N') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $shopSlug = \Illuminate\Support\Str::slug($shop?->nama ?? 'pertashop');
        $fileName = "Laporan_Harian_{$shopSlug}_{$startDate}_sd_{$endDate}.xlsx";

        $writer = new Xlsx($spreadsheet);
        return response()->streamDownload(function () use ($writer) {
            $writer->save('php://output');
        }, $fileName, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'max-age=0',
        ]);
    }

    /**
     * Export Daily Reports to PDF in landscape format using DomPDF.
     */
    public function exportPdf(Request $request)
    {
        [$shop, $startDate, $endDate] = $this->resolveShopAndDates($request);

        $query = DailyReport::with(['operator.user', 'spendings', 'incomings', 'testPumps'])
            ->where('shop_id', $shop?->id);

        $this->applyOperationalDateFilter($query, $startDate, $endDate, 'asc');

        $reports = $query->get();
        $totals = $this->calculateTotals($reports);

        $pdf = Pdf::loadView('pdf.daily_reports_export', compact('reports', 'shop', 'startDate', 'endDate', 'totals'))
            ->setPaper('a4', 'landscape');

        $shopSlug = \Illuminate\Support\Str::slug($shop?->nama ?? 'pertashop');
        $fileName = "Laporan_Harian_{$shopSlug}_{$startDate}_sd_{$endDate}.pdf";

        return $pdf->download($fileName);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(Request $request)
    {
        $user = Auth::user();
        $isOperator = $user->role === 'operator';
        $isAdminOrSuper = in_array($user->role, ['super-admin', 'super_admin', 'superadmin', 'admin'], true);

        if (!$isOperator && !$isAdminOrSuper) {
            return redirect()->route('daily-reports.index')->with('error', 'Anda tidak memiliki akses untuk membuat laporan harian.');
        }
        if ($isOperator && !$user->operator) {
            return redirect()->route('daily-reports.index')->with('error', 'Profil operator tidak ditemukan.');
        }

        $shops = $this->getRoleScopedShops();
        if ($isOperator) {
            $shop_id = $user->operator->shop_id;
            $operator_id = $user->operator->id;
            $operators = collect([$user->operator->load('user')]);
        } else {
            $requestedShopId = $request->filled('shop_id') ? (int) $request->input('shop_id') : null;
            if ($user->role === 'admin') {
                $shop_id = $this->resolveAdminShopId($requestedShopId);
            } else {
                $shop_id = $requestedShopId ?: ($shops->first()?->id ?? Shop::first()?->id);
            }
            $operators = $shop_id ? Operator::with('user')->where('shop_id', $shop_id)->get() : collect();
            $operator_id = $request->filled('operator_id') ? (int) $request->input('operator_id') : ($operators->first()?->id ?? null);
        }

        if (!$shop_id || !($shop = Shop::find($shop_id))) {
            return redirect()->route('daily-reports.index')->with('error', 'Cabang Pertashop belum tersedia.');
        }

        $selectedDate = $request->input('tanggal', Carbon::now()->format('Y-m-d'));
        $selectedDateEnd = Carbon::parse($selectedDate)->endOfDay();

        // Resolve shop-specific active price based on dynamic shop_id and effective_at (with global fallback)
        $latest_price = Price::where('shop_id', $shop_id)
            ->where(function($q) use ($selectedDateEnd) {
                $q->whereNull('effective_at')->orWhere('effective_at', '<=', $selectedDateEnd);
            })
            ->orderByRaw('COALESCE(effective_at, created_at) DESC')
            ->orderBy('id', 'desc')
            ->first();

        if (!$latest_price) {
            $latest_price = Price::whereNull('shop_id')
                ->where(function($q) use ($selectedDateEnd) {
                    $q->whereNull('effective_at')->orWhere('effective_at', '<=', $selectedDateEnd);
                })
                ->orderByRaw('COALESCE(effective_at, created_at) DESC')
                ->orderBy('id', 'desc')
                ->first();
        }

        $harga = $latest_price ? $latest_price->harga_jual : 0;

        // Ambil laporan terakhir sampai tanggal yang dipilih (termasuk shift sebelumnya di hari yang sama agar Shift 2, 3, ..., N otomatis menyambung totalisator & stik akhir Shift sebelumnya)
        $latest_daily_report = DailyReport::where('shop_id', $shop_id)
            ->whereRaw('COALESCE(report_date, DATE(created_at)) <= ?', [$selectedDate])
            ->orderByRaw('COALESCE(report_date, DATE(created_at)) DESC')
            ->orderBy('created_at', 'desc')
            ->orderBy('id', 'desc')
            ->first();
        $totalisator_awal = round((float) ($latest_daily_report ? $latest_daily_report->totalisator_akhir : $shop->totalisator_awal), 3);
        $stik_awal = $latest_daily_report ? $latest_daily_report->stik_akhir : $shop->stik_awal;

        $latest_daily_report_by_operator = $operator_id
            ? DailyReport::where('operator_id', $operator_id)
                ->latest()
                ->orderBy('totalisator_akhir', 'desc')
                ->first()
            : null;

        $belum_disetorkan = $latest_daily_report_by_operator ? $latest_daily_report_by_operator->belum_disetorkan : 0;

        //ajax get total spendings where operator_id = $operator_id and created_at = now() and $daily_report_id = null
        if ($request->ajax()) {
            if (!$operator_id) {
                return response()->json(['total_spendings' => 0, 'total_incomings' => 0, 'total_test_pumps' => 0]);
            }
            $spendings = Spending::whereDate('created_at', $selectedDate)
                ->where('operator_id', $operator_id)
                ->where('daily_report_id', null)
                ->get();
            $incomings = Incoming::whereDate('created_at', $selectedDate)
                ->where('operator_id', $operator_id)
                ->where('daily_report_id', null)
                ->get();
            $testPumps = TestPump::whereDate('created_at', $selectedDate)
                ->where('operator_id', $operator_id)
                ->where('daily_report_id', null)
                ->get();
            $total_spendings = $spendings->sum('jumlah');
            $total_incomings = $incomings->sum('volume');
            $total_test_pumps = $testPumps->sum('volume');
            return response()->json(compact('total_spendings', 'total_incomings', 'total_test_pumps'));
        }

        $prices = Price::latest()->get();

        $todayPriceChanges = Price::where('shop_id', $shop_id)
            ->whereDate('effective_at', $selectedDate)
            ->orderBy('effective_at', 'asc')
            ->get();

        $pendingPurchases = \App\Models\Purchase::where('shop_id', $shop_id)
            ->get()
            ->filter(function ($p) {
                return $p->sisa > 0;
            });

        // Multi-Trip SO: ambil daftar trip yang masih PENDING untuk shop ini
        $pendingSoTrips = \App\Models\SoOrderTrip::with('soOrder.supplier')
            ->whereHas('soOrder', function ($q) use ($shop_id) {
                $q->where('shop_id', $shop_id)
                  ->whereIn('status', ['PENDING', 'PARTIAL']);
            })
            ->where('status', 'PENDING')
            ->orderBy('estimated_delivery_date')
            ->get();

        $kolektans = Kolektan::where('shop_id', $shop_id)->orWhereNull('shop_id')->get();

        $unpaidReceivables = \App\Models\Receivable::where('shop_id', $shop_id)
            ->where('status', 'belum lunas')
            ->orderBy('tanggal', 'asc')
            ->get();

        $isRainOptionShop = $this->isRainOptionShop($shop);

        return view('daily_report.create', compact(
            'harga', 'shop', 'shops', 'operators', 'operator_id', 'selectedDate',
            'totalisator_awal', 'stik_awal', 'belum_disetorkan', 'prices',
            'todayPriceChanges', 'pendingPurchases', 'pendingSoTrips', 'kolektans', 'unpaidReceivables',
            'isRainOptionShop'
        ));
    }

    /**
     * Bersihkan format angka (Excel Accounting / Comma Style / angka biasa) sebelum validasi & kalkulasi.
     * Mendukung: "2,000,000.00", "Rp 2.000.000,00", "7, 888,500.000", "219,401.593", "-".
     */
    protected function sanitizeNumericInputs(Request $request): void
    {
        $cleanValue = static function ($val) {
            if ($val === null || $val === '') {
                return $val;
            }
            $str = preg_replace('/rp|idr|\$|[\s\x{00A0}]/iu', '', trim((string) $val));
            if ($str === '' || $str === '-') {
                return '0';
            }
            if (preg_match('/^\((.+)\)$/', $str, $m)) {
                $str = '-' . $m[1];
            }
            $lastComma = strrpos($str, ',');
            $lastDot   = strrpos($str, '.');
            if ($lastComma !== false && $lastDot !== false) {
                if ($lastDot > $lastComma) {
                    // Format: 2,000,000.00 (koma ribuan, titik desimal)
                    $str = str_replace(',', '', $str);
                } else {
                    // Format: 2.000.000,00 (titik ribuan, koma desimal)
                    $str = str_replace('.', '', $str);
                    $str = str_replace(',', '.', $str);
                }
            } elseif ($lastComma !== false) {
                // Hanya koma: pemisah ribuan
                $str = str_replace(',', '', $str);
            } elseif ($lastDot !== false && substr_count($str, '.') > 1) {
                // Banyak titik: pemisah ribuan (2.000.000)
                $str = str_replace('.', '', $str);
            }
            return $str;
        };

        $scalarFields = [
            'totalisator_awal', 'totalisator_akhir', 'stik_awal', 'stik_akhir',
            'test_pump_volume', 'penerimaan_volume',
            'setor_tunai', 'setor_qris', 'setor_transfer', 'setor_kolektan',
            'hutang_bakulan', 'pelunasan_bakulan', 'spending_lain_nom',
        ];

        $merged = [];
        foreach ($scalarFields as $field) {
            if ($request->has($field)) {
                $merged[$field] = $cleanValue($request->input($field));
            }
        }

        foreach (['spendings', 'received_so_trip_volumes', 'received_purchases_volumes'] as $arrField) {
            if (is_array($request->input($arrField))) {
                $arr = [];
                foreach ($request->input($arrField) as $k => $v) {
                    $arr[$k] = $cleanValue($v);
                }
                $merged[$arrField] = $arr;
            }
        }

        if (!empty($merged)) {
            $request->merge($merged);
        }
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $this->sanitizeNumericInputs($request);

        $customMessages = [
            'required' => ':attribute wajib diisi.',
        ];

        $validated = $request->validate([
            'totalisator_awal' => 'required|numeric',
            'totalisator_akhir' => 'required|numeric',
            'stik_awal' => 'required|numeric',
            'stik_akhir' => $request->boolean('is_rain_pending_stik') ? 'nullable|numeric' : 'required|numeric',
            'foto_stik' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:5120',
            'test_pump_volume' => 'nullable|numeric',
            'penerimaan_volume' => 'nullable|numeric',
            'setor_tunai' => 'nullable|numeric',
            'setor_qris' => 'nullable|numeric',
            'setor_transfer' => 'nullable|numeric',
            'setor_kolektan' => 'nullable|numeric',
            'kolektan_id' => 'nullable|exists:kolektans,id',
            'kolektan_pin' => 'nullable|string',
            'hutang_bakulan' => 'nullable|numeric|min:0',
            'pelunasan_bakulan' => 'nullable|numeric|min:0',
            'pelanggan_bakulan' => 'nullable|string|max:255',
            'keterangan_bakulan' => 'nullable|string|max:500',
            'receivable_id_pelunasan' => 'nullable|exists:receivables,id',
        ], $customMessages);

        if (floatval($request->input('setor_kolektan')) > 0) {
            $request->validate([
                'kolektan_id' => 'required',
                'kolektan_pin' => 'required'
            ], [
                'kolektan_id.required' => 'Pilih Kolektan jika ada setoran ke Kolektan.',
                'kolektan_pin.required' => 'PIN Kolektan wajib diisi jika ada setoran ke Kolektan.'
            ]);

            $kolektan = Kolektan::find($request->input('kolektan_id'));
            if (!$kolektan || $kolektan->pin !== $request->input('kolektan_pin')) {
                return back()->withErrors(['kolektan_pin' => 'PIN Kolektan salah! Setoran tidak dapat diproses.'])->withInput();
            }
            $validated['waktu_kolektan'] = Carbon::now()->format('Y-m-d H:i:s');
        }

        self::ensureDailyReportSchema();

        if (Auth::user()->role == 'admin') {
            $shop_id = $this->resolveAdminShopId($request->filled('shop_id') ? (int) $request->input('shop_id') : null);
        } elseif (Auth::user()->role == 'operator') {
            $shop_id = Auth::user()->operator?->shop_id;
        } else {
            $shop_id = $request->input('shop_id', Shop::first()?->id ?? 1);
        }

        $operator_id = Auth::user()->operator?->id
            ?? ($request->filled('operator_id') ? (int) $request->input('operator_id') : Operator::where('shop_id', $shop_id)->value('id'));
        if (!$shop_id || !$operator_id) {
            return back()->withErrors(['operator' => 'Profil operator atau cabang Pertashop tidak ditemukan.'])->withInput();
        }
        $validated['shop_id'] = $shop_id;
        $validated['operator_id'] = $operator_id;

        $targetShopForRain = Shop::find($shop_id);
        $isRainPendingStik = $this->isRainOptionShop($targetShopForRain) && $request->boolean('is_rain_pending_stik');
        if (!$isRainPendingStik && ($validated['stik_akhir'] === null || $validated['stik_akhir'] === '')) {
            return back()->withErrors(['stik_akhir' => 'Stik akhir wajib diisi jika tidak sedang hujan.'])->withInput();
        }
        $validated['is_rain_pending_stik'] = $isRainPendingStik;
        if ($isRainPendingStik) {
            $validated['stik_akhir'] = floatval($validated['stik_akhir'] ?? 0);
        }

        $validated['test_pump_volume'] = floatval($request->input('test_pump_volume', 0));
        $validated['penerimaan_volume'] = floatval($request->input('penerimaan_volume', 0));
        $validated['setor_tunai'] = floatval($request->input('setor_tunai', 0));
        $validated['setor_qris'] = floatval($request->input('setor_qris', 0));
        $validated['setor_transfer'] = floatval($request->input('setor_transfer', 0));
        $validated['setor_kolektan'] = floatval($request->input('setor_kolektan', 0));
        $validated['disetorkan'] = $validated['setor_tunai'] + $validated['setor_qris'] + $validated['setor_transfer'] + $validated['setor_kolektan'];

        unset(
            $validated['kolektan_pin'],
            $validated['pelanggan_bakulan'],
            $validated['keterangan_bakulan'],
            $validated['receivable_id_pelunasan']
        );

        // Ambil tanggal laporan dari request tanggal, jika tidak ada gunakan waktu saat ini
        $reportDate = $request->input('tanggal') 
            ? Carbon::parse($request->input('tanggal'))->format('Y-m-d H:i:s') 
            : Carbon::now()->format('Y-m-d H:i:s');

        $validated['created_at'] = $reportDate;

        // Validasi lonjakan totalisator (max 5000 Liter, min 0)
        // Gunakan totalisator_awal dari input jika Super Admin/Admin mengisi laporan tanggal lampau, atau laporan terakhir sebelum tanggal laporan
        $reportDateOnlyCheck = Carbon::parse($reportDate)->toDateString();
        $isPayrollFinalOverride = $this->checkPayrollFinalLock((int) $shop_id, $reportDateOnlyCheck, 'menambah');
        $latest_daily_report = DailyReport::where('shop_id', $shop_id)
            ->whereRaw('COALESCE(report_date, DATE(created_at)) <= ?', [$reportDateOnlyCheck])
            ->orderByRaw('COALESCE(report_date, DATE(created_at)) DESC')
            ->orderBy('created_at', 'desc')
            ->orderBy('id', 'desc')
            ->first();
        $totalisator_awal = round((float) ($latest_daily_report ? $latest_daily_report->totalisator_akhir : Shop::find($shop_id)->totalisator_awal), 3);
        $totalisator_akhir = round((float) $request->input('totalisator_akhir'), 3);
        $diff = round($totalisator_akhir - $totalisator_awal, 3);

        if ($diff > 5000 || $diff < 0) {
            return back()->withErrors([
                'totalisator_akhir' => 'Selisih totalisator tidak wajar (' . number_format($diff, 3) . ' L). Periksa kembali input Anda atau laporkan ke Admin.'
            ])->withInput();
        }

        // Cari harga yang berlaku pada tanggal laporan tersebut sesuai outlet
        $applicablePrice = Price::where('shop_id', $shop_id)
            ->where('effective_at', '<=', $reportDate)
            ->orderBy('effective_at', 'desc')
            ->first();

        if (!$applicablePrice) {
            $applicablePrice = Price::whereNull('shop_id')
                ->where('effective_at', '<=', $reportDate)
                ->orderBy('effective_at', 'desc')
                ->first();
        }

        if (!$applicablePrice) {
            $applicablePrice = Price::latest()->first();
        }

        $validated['price_id'] = $applicablePrice->id;
        $validated['stok_awal'] = floatval($validated['stik_awal']) * Shop::find($shop_id)->skala;

        // Snapshot harga transaksi & tanggal operasional laporan
        $reportDateOnly = Carbon::parse($reportDate)->toDateString();
        $validated['report_date'] = $reportDateOnly;
        $validated['harga_jual_snapshot'] = $applicablePrice ? floatval($applicablePrice->harga_jual) : 0;
        $validated['harga_beli_snapshot'] = $applicablePrice ? floatval($applicablePrice->harga_beli) : 0;

        // Hutang Bakulan & Pelunasan
        $validated['hutang_bakulan'] = floatval($request->input('hutang_bakulan', 0));
        $validated['pelunasan_bakulan'] = floatval($request->input('pelunasan_bakulan', 0));

        if ($request->hasFile('foto_stik')) {
            $validated['foto_stik'] = $request->file('foto_stik')->store('foto_stik', 'public');
        }

        if (\Illuminate\Support\Facades\Schema::hasColumn('daily_reports', 'status_lifecycle')) {
            $validated['status_lifecycle'] = 'terkirim';
        }

        // Simpan Daily Report
        $dailyReport = DailyReport::create($validated);

        // Catat Piutang Bakulan Baru jika ada
        if ($validated['hutang_bakulan'] > 0) {
            \App\Models\Receivable::create([
                'shop_id'          => $shop_id,
                'daily_report_id'  => $dailyReport->id,
                'tanggal'          => $reportDateOnly,
                'pelanggan'        => $request->input('pelanggan_bakulan') ?: 'Pelanggan Bakulan / Kasbon',
                'jumlah_piutang'   => $validated['hutang_bakulan'],
                'jumlah_dibayar'   => 0,
                'sumber_transaksi' => 'daily_report',
                'keterangan'       => $request->input('keterangan_bakulan') ?: 'Kasbon BBM Harian',
                'status'           => 'belum lunas',
            ]);
        }

        // Catat Pelunasan Hutang Bakulan Lama jika ada
        if ($validated['pelunasan_bakulan'] > 0) {
            $targetReceivable = null;
            if ($request->filled('receivable_id_pelunasan')) {
                $targetReceivable = \App\Models\Receivable::find($request->input('receivable_id_pelunasan'));
            }
            if (!$targetReceivable) {
                // FIFO: Ambil piutang terlama yang belum lunas pada outlet ini
                $targetReceivable = \App\Models\Receivable::where('shop_id', $shop_id)
                    ->where('status', 'belum lunas')
                    ->orderBy('tanggal', 'asc')
                    ->first();
            }

            if ($targetReceivable) {
                $bayar = $validated['pelunasan_bakulan'];
                $newDibayar = $targetReceivable->jumlah_dibayar + $bayar;
                $targetReceivable->jumlah_dibayar = $newDibayar;
                if ($newDibayar >= $targetReceivable->jumlah_piutang) {
                    $targetReceivable->status = 'lunas';
                }
                $targetReceivable->save();

                \App\Models\ReceivablePayment::create([
                    'receivable_id'   => $targetReceivable->id,
                    'daily_report_id' => $dailyReport->id,
                    'shop_id'         => $shop_id,
                    'tanggal_bayar'   => $reportDateOnly,
                    'jumlah_bayar'    => $bayar,
                    'metode_bayar'    => 'tunai',
                    'keterangan'      => 'Pelunasan Kasbon via Tutup Buku Harian',
                ]);
            }
        }

        // Sync test pump
        if ($validated['test_pump_volume'] > 0) {
            TestPump::create([
                'daily_report_id' => $dailyReport->id,
                'shop_id' => $shop_id,
                'operator_id' => $operator_id,
                'totalisator_awal' => $totalisator_awal,
                'totalisator_akhir' => $totalisator_awal + $validated['test_pump_volume'],
                'created_at' => $reportDate
            ]);
        }

        // Sync incoming BBM
        if ($validated['penerimaan_volume'] > 0) {
            Incoming::create([
                'daily_report_id' => $dailyReport->id,
                'shop_id' => $shop_id,
                'operator_id' => $operator_id,
                'volume' => $validated['penerimaan_volume'],
                'stik_awal' => $validated['stik_awal'],
                'stik_akhir' => $validated['stik_akhir'],
                'sopir' => '-',
                'no_polisi' => '-',
                'created_at' => $reportDate
            ]);
        }

        // Auto-create Incomings if Operator checked pending SOs
        // Auto-create Incomings if Operator checked pending SOs (Legacy)
        if ($request->has('received_purchases_ids') && is_array($request->received_purchases_ids)) {
            $received_volumes = $request->input('received_purchases_volumes', []);
            foreach ($request->received_purchases_ids as $purchase_id) {
                $purchase = \App\Models\Purchase::find($purchase_id);
                $vol = isset($received_volumes[$purchase_id]) ? floatval($received_volumes[$purchase_id]) : 0;
                if ($purchase && $purchase->sisa > 0 && $vol > 0) {
                    if ($vol > $purchase->sisa) $vol = $purchase->sisa; // Prevent over-receive
                    Incoming::create([
                        'daily_report_id' => $dailyReport->id,
                        'shop_id' => $shop_id,
                        'operator_id' => $operator_id,
                        'purchase_id' => $purchase_id,
                        'incoming_date' => Carbon::parse($reportDate)->format('Y-m-d'),
                        'sopir' => '-',
                        'no_polisi' => '-',
                        'volume' => $vol,
                        'stik_awal' => $request->input('stik_awal'),
                        'stik_akhir' => $request->input('stik_akhir'),
                        'penerimaan_real' => $vol,
                        'created_at' => Carbon::parse($reportDate)->format('Y-m-d H:i:s')
                    ]);
                }
            }
        }

        // Auto-create Incomings & mark SO Trips as RECEIVED if Operator checked pending SO Trips (Multi-Trip)
        if ($request->has('received_so_trip_ids') && is_array($request->received_so_trip_ids)) {
            $received_so_trip_volumes = $request->input('received_so_trip_volumes', []);
            foreach ($request->received_so_trip_ids as $trip_id) {
                $trip = \App\Models\SoOrderTrip::with('soOrder')->find($trip_id);
                $vol = isset($received_so_trip_volumes[$trip_id]) ? floatval($received_so_trip_volumes[$trip_id]) : ($trip?->quantity_liter ?? 0);
                if ($trip && $trip->status === 'PENDING' && $vol > 0) {
                    $incoming = Incoming::create([
                        'daily_report_id' => $dailyReport->id,
                        'shop_id'         => $shop_id,
                        'operator_id'     => $operator_id,
                        'incoming_date'   => Carbon::parse($reportDate)->format('Y-m-d'),
                        'sopir'           => '-',
                        'no_polisi'       => '-',
                        'volume'          => $vol,
                        'stik_awal'       => $request->input('stik_awal'),
                        'stik_akhir'      => $request->input('stik_akhir'),
                        'penerimaan_real' => $vol,
                        'created_at'      => Carbon::parse($reportDate)->format('Y-m-d H:i:s')
                    ]);

                    $trip->markAsReceived($dailyReport->id, $incoming->id);
                }
            }
        }

        // Sync spendings
        $spendingsInput = $request->input('spendings', []);

        // Compatibility for old cached forms that sent 3-9 instead of 1-7
        if (isset($spendingsInput[8]) || isset($spendingsInput[9])) {
            $mappedSpendings = [];
            if (isset($spendingsInput[3])) $mappedSpendings[1] = $spendingsInput[3];
            if (isset($spendingsInput[4])) $mappedSpendings[2] = $spendingsInput[4];
            if (isset($spendingsInput[5])) $mappedSpendings[3] = $spendingsInput[5];
            if (isset($spendingsInput[6])) $mappedSpendings[4] = $spendingsInput[6];
            if (isset($spendingsInput[7])) $mappedSpendings[5] = $spendingsInput[7];
            if (isset($spendingsInput[8])) $mappedSpendings[6] = $spendingsInput[8];
            if (isset($spendingsInput[9])) $mappedSpendings[7] = $spendingsInput[9];
            $spendingsInput = $mappedSpendings;
        }

        foreach ($spendingsInput as $categoryId => $amount) {
            $amount = floatval(str_replace(',', '', $amount));
            if ($amount > 0) {
                Spending::create([
                    'daily_report_id' => $dailyReport->id,
                    'spending_category_id' => $categoryId,
                    'shop_id' => $shop_id,
                    'operator_id' => $operator_id,
                    'jumlah' => $amount,
                    'created_at' => $reportDate
                ]);
            }
        }

        // Handle Lain-lain
        $lainAmt = floatval(str_replace(',', '', $request->input('spending_lain_nom', 0)));
        $lainKet = $request->input('spending_lain_ket', '');
        if ($lainAmt > 0) {
            Spending::create([
                'daily_report_id' => $dailyReport->id,
                'spending_category_id' => 99,
                'shop_id' => $shop_id,
                'operator_id' => $operator_id,
                'jumlah' => $lainAmt,
                'keterangan' => $lainKet ?: 'Lain-lain',
                'created_at' => $reportDate
            ]);
        }

        // Simpan data perubahan harga jika diinput oleh operator
        $this->processPriceChanges($dailyReport, $request);

        // Auto-mark kehadiran: cari ShiftSchedule operator di tanggal laporan ini
        // Jika ada jadwal yang di-assign ke operator ini, ubah statusnya menjadi 'hadir'
        $reportDateOnly = \Carbon\Carbon::parse($reportDate)->toDateString();
        ShiftSchedule::where('operator_id', $operator_id)
            ->where('tanggal', $reportDateOnly)
            ->where('status', 'dijadwalkan')
            ->each(fn ($s) => $s->update(['status' => 'hadir']));

        // Rekalkulasi berantai (totalisator, stok, running balance)
        \App\Services\DailyReportCalculationService::recalculateCascade($shop_id, \Carbon\Carbon::parse($reportDateOnly));

        // Invalidate dashboard cache supaya stok & rekapitulasi langsung ter-update
        $this->invalidateDashboardCache($shop_id);
        if ($isPayrollFinalOverride) {
            AuditLog::log(
                'PAYROLL_FINAL_OVERRIDE',
                DailyReport::class,
                $dailyReport->id,
                "Override Superadmin membuat Laporan Harian #{$dailyReport->id} pada periode Payroll Final ({$reportDateOnlyCheck}).",
                null,
                null,
                (int) $shop_id
            );
        }

        return to_route('daily-reports.index')->with('success', 'Data laporan harian berhasil disimpan.');
    }

    /**
     * Display the specified resource.
     */
    public function show(DailyReport $dailyReport)
    {
        return redirect()->route('daily-reports.edit', $dailyReport->id);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Request $request, DailyReport $dailyReport)
    {
        $this->authorizeDailyReportAccess($dailyReport);
        $isPayrollFinalLocked = $this->checkPayrollFinalLock(
            (int) $dailyReport->shop_id,
            $dailyReport->report_date ?? $dailyReport->created_at,
            'mengedit'
        );
        if ($this->isLockedPastMidnightForUser($dailyReport)) {
            abort(403, 'Laporan harian yang sudah melewati pukul 23:59 pada hari tersebut terkunci. Hanya Super Admin yang dapat mengedit.');
        }

        $prices = Price::latest()->get();
        
        // Load spendings for form population
        $spendings = Spending::where('daily_report_id', $dailyReport->id)
            ->get()
            ->keyBy('spending_category_id');

        $kolektans = Kolektan::where('shop_id', $dailyReport->shop_id)->orWhereNull('shop_id')->get();

        $unpaidReceivables = \App\Models\Receivable::where('shop_id', $dailyReport->shop_id)
            ->where('status', 'belum lunas')
            ->orderBy('tanggal', 'asc')
            ->get();

        $existingReceivable = \App\Models\Receivable::where('daily_report_id', $dailyReport->id)->first();
        $existingPayment = \App\Models\ReceivablePayment::where('daily_report_id', $dailyReport->id)->first();

        // Multi-Trip SO: trip yang sudah diterima di laporan ini & trip yang masih pending
        $linkedSoTrips = $dailyReport->soOrderTrips()->with('soOrder.supplier')->get();
        $pendingSoTrips = \App\Models\SoOrderTrip::with('soOrder.supplier')
            ->whereHas('soOrder', function ($q) use ($dailyReport) {
                $q->where('shop_id', $dailyReport->shop_id)
                  ->whereIn('status', ['PENDING', 'PARTIAL']);
            })
            ->where('status', 'PENDING')
            ->orderBy('estimated_delivery_date')
            ->get();

        $isRainOptionShop = $this->isRainOptionShop($dailyReport->shop);

        return view('daily_report.edit', compact('dailyReport', 'prices', 'spendings', 'kolektans', 'unpaidReceivables', 'existingReceivable', 'existingPayment', 'linkedSoTrips', 'pendingSoTrips', 'isRainOptionShop', 'isPayrollFinalLocked'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, DailyReport $dailyReport)
    {
        $this->authorizeDailyReportAccess($dailyReport);
        $isPayrollFinalOverride = $this->checkPayrollFinalLock(
            (int) $dailyReport->shop_id,
            $dailyReport->report_date ?? $dailyReport->created_at,
            'mengedit'
        );
        if ($this->isLockedPastMidnightForUser($dailyReport)) {
            abort(403, 'Laporan harian yang sudah melewati pukul 23:59 pada hari tersebut terkunci. Hanya Super Admin yang dapat mengedit.');
        }

        $this->sanitizeNumericInputs($request);

        $customMessages = [
            'required' => ':attribute wajib diisi.',
        ];

        $isRainAllowed = $this->isRainOptionShop($dailyReport->shop) && $request->boolean('is_rain_pending_stik');

        $validated = $request->validate([
            'totalisator_awal' => 'required|numeric',
            'totalisator_akhir' => 'required|numeric',
            'stik_awal' => 'required|numeric',
            'stik_akhir' => $isRainAllowed ? 'nullable|numeric' : 'required|numeric',
            'test_pump_volume' => 'nullable|numeric',
            'penerimaan_volume' => 'nullable|numeric',
            'setor_tunai' => 'nullable|numeric',
            'setor_qris' => 'nullable|numeric',
            'setor_transfer' => 'nullable|numeric',
            'setor_kolektan' => 'nullable|numeric',
            'kolektan_id' => 'nullable|exists:kolektans,id',
            'kolektan_pin' => 'nullable|string',
            'hutang_bakulan' => 'nullable|numeric|min:0',
            'pelunasan_bakulan' => 'nullable|numeric|min:0',
            'pelanggan_bakulan' => 'nullable|string|max:255',
            'keterangan_bakulan' => 'nullable|string|max:500',
            'receivable_id_pelunasan' => 'nullable|exists:receivables,id',
            'diverifikasi' => 'boolean'
        ], $customMessages);

        if (floatval($request->input('setor_kolektan')) > 0) {
            // Only require PIN if the amount changed or it was not previously set
            if (floatval($request->input('setor_kolektan')) != floatval($dailyReport->setor_kolektan)) {
                $request->validate([
                    'kolektan_id' => 'required',
                    'kolektan_pin' => 'required'
                ], [
                    'kolektan_id.required' => 'Pilih Kolektan jika ada setoran ke Kolektan.',
                    'kolektan_pin.required' => 'PIN Kolektan wajib diisi karena nominal setoran berubah.'
                ]);

                $kolektan = Kolektan::find($request->input('kolektan_id'));
                if (!$kolektan || $kolektan->pin !== $request->input('kolektan_pin')) {
                    return back()->withErrors(['kolektan_pin' => 'PIN Kolektan salah! Setoran tidak dapat diproses.'])->withInput();
                }
                $validated['waktu_kolektan'] = Carbon::now()->format('Y-m-d H:i:s');
            }
        }

        $totalisator_awal = round((float) $request->input('totalisator_awal'), 3);
        $totalisator_akhir = round((float) $request->input('totalisator_akhir'), 3);
        $diff = round($totalisator_akhir - $totalisator_awal, 3);

        if ($diff > 5000 || $diff < 0) {
            return back()->withErrors([
                'totalisator_akhir' => 'Selisih totalisator tidak wajar (' . number_format($diff, 3) . ' L). Periksa kembali input Anda atau laporkan ke Admin.'
            ])->withInput();
        }

        $operator_id = $dailyReport->operator_id;
        $shop_id = $dailyReport->shop_id;
        $reportDate = $dailyReport->created_at->format('Y-m-d H:i:s');

        self::ensureDailyReportSchema();

        $validated['test_pump_volume'] = floatval($request->input('test_pump_volume', 0));
        $validated['penerimaan_volume'] = floatval($request->input('penerimaan_volume', 0));
        $validated['setor_tunai'] = floatval($request->input('setor_tunai', 0));
        $validated['setor_qris'] = floatval($request->input('setor_qris', 0));
        $validated['setor_transfer'] = floatval($request->input('setor_transfer', 0));
        $validated['setor_kolektan'] = floatval($request->input('setor_kolektan', 0));
        $validated['disetorkan'] = $validated['setor_tunai'] + $validated['setor_qris'] + $validated['setor_transfer'] + $validated['setor_kolektan'];
        $validated['hutang_bakulan'] = floatval($request->input('hutang_bakulan', 0));
        $validated['pelunasan_bakulan'] = floatval($request->input('pelunasan_bakulan', 0));
        if ($isRainAllowed) {
            $validated['is_rain_pending_stik'] = true;
            $validated['stik_akhir'] = floatval($validated['stik_akhir'] ?? 0);
        } else {
            // Begitu diedit dengan stik akhir aktual, hapus status pending hujan & request edit
            $validated['is_rain_pending_stik'] = false;
            $validated['rain_edit_requested_at'] = null;
            $validated['rain_edit_request_note'] = null;
        }

        $reportDateOnly = $dailyReport->report_date ? $dailyReport->report_date->format('Y-m-d') : Carbon::parse($reportDate)->toDateString();

        unset(
            $validated['kolektan_pin'],
            $validated['pelanggan_bakulan'],
            $validated['keterangan_bakulan'],
            $validated['receivable_id_pelunasan']
        );

        if ($request->hasFile('foto_stik')) {
            if ($dailyReport->foto_stik) {
                \Illuminate\Support\Facades\Storage::disk('public')->delete($dailyReport->foto_stik);
            }
            $validated['foto_stik'] = $request->file('foto_stik')->store('foto_stik', 'public');
        }

        //update daily report
        $dailyReport->update($validated);

        // Sync Hutang Bakulan Baru
        $rec = \App\Models\Receivable::where('daily_report_id', $dailyReport->id)->first();
        if ($validated['hutang_bakulan'] > 0) {
            if ($rec) {
                $rec->jumlah_piutang = $validated['hutang_bakulan'];
                if ($request->filled('pelanggan_bakulan')) {
                    $rec->pelanggan = $request->input('pelanggan_bakulan');
                }
                if ($request->filled('keterangan_bakulan')) {
                    $rec->keterangan = $request->input('keterangan_bakulan');
                }
                $rec->status = ($rec->jumlah_dibayar >= $rec->jumlah_piutang) ? 'lunas' : 'belum lunas';
                $rec->save();
            } else {
                \App\Models\Receivable::create([
                    'shop_id'          => $shop_id,
                    'daily_report_id'  => $dailyReport->id,
                    'tanggal'          => $reportDateOnly,
                    'pelanggan'        => $request->input('pelanggan_bakulan') ?: 'Pelanggan Bakulan / Kasbon',
                    'jumlah_piutang'   => $validated['hutang_bakulan'],
                    'jumlah_dibayar'   => 0,
                    'sumber_transaksi' => 'daily_report',
                    'keterangan'       => $request->input('keterangan_bakulan') ?: 'Kasbon BBM Harian',
                    'status'           => 'belum lunas',
                ]);
            }
        } elseif ($rec && $rec->jumlah_dibayar == 0) {
            // Hapus piutang jika nominal di-nolkan dan belum pernah dicicil
            $rec->delete();
        }

        // Sync Pelunasan: Rollback pembayaran lama dari daily report ini terlebih dahulu
        $oldPayments = \App\Models\ReceivablePayment::where('daily_report_id', $dailyReport->id)->get();
        foreach ($oldPayments as $payment) {
            if ($payment->receivable) {
                $targetRec = $payment->receivable;
                $targetRec->jumlah_dibayar = max(0, $targetRec->jumlah_dibayar - $payment->jumlah_bayar);
                $targetRec->status = ($targetRec->jumlah_dibayar >= $targetRec->jumlah_piutang) ? 'lunas' : 'belum lunas';
                $targetRec->save();
            }
            $payment->delete();
        }

        // Terapkan pembayaran baru jika pelunasan_bakulan > 0
        if ($validated['pelunasan_bakulan'] > 0) {
            $targetReceivable = null;
            if ($request->filled('receivable_id_pelunasan')) {
                $targetReceivable = \App\Models\Receivable::find($request->input('receivable_id_pelunasan'));
            }
            if (!$targetReceivable) {
                $targetReceivable = \App\Models\Receivable::where('shop_id', $shop_id)
                    ->where('status', 'belum lunas')
                    ->orderBy('tanggal', 'asc')
                    ->first();
            }

            if ($targetReceivable) {
                $bayar = $validated['pelunasan_bakulan'];
                $newDibayar = $targetReceivable->jumlah_dibayar + $bayar;
                $targetReceivable->jumlah_dibayar = $newDibayar;
                if ($newDibayar >= $targetReceivable->jumlah_piutang) {
                    $targetReceivable->status = 'lunas';
                }
                $targetReceivable->save();

                \App\Models\ReceivablePayment::create([
                    'receivable_id'   => $targetReceivable->id,
                    'daily_report_id' => $dailyReport->id,
                    'shop_id'         => $shop_id,
                    'tanggal_bayar'   => $reportDateOnly,
                    'jumlah_bayar'    => $bayar,
                    'metode_bayar'    => 'tunai',
                    'keterangan'      => 'Pelunasan Kasbon via Tutup Buku Harian (Update)',
                ]);
            }
        }

        // Update test pump
        TestPump::where('daily_report_id', $dailyReport->id)->delete();
        if ($validated['test_pump_volume'] > 0) {
            TestPump::create([
                'daily_report_id' => $dailyReport->id,
                'shop_id' => $shop_id,
                'operator_id' => $operator_id,
                'totalisator_awal' => $totalisator_awal,
                'totalisator_akhir' => $totalisator_awal + $validated['test_pump_volume'],
                'created_at' => $reportDate
            ]);
        }

        // Update incoming BBM
        Incoming::where('daily_report_id', $dailyReport->id)->delete();
        if ($validated['penerimaan_volume'] > 0) {
            Incoming::create([
                'daily_report_id' => $dailyReport->id,
                'shop_id' => $shop_id,
                'operator_id' => $operator_id,
                'volume' => $validated['penerimaan_volume'],
                'stik_awal' => $validated['stik_awal'],
                'stik_akhir' => $validated['stik_akhir'],
                'sopir' => '-',
                'no_polisi' => '-',
                'created_at' => $reportDate
            ]);
        }

        // Multi-Trip SO Update:
        // Kembalikan trip yang sebelumnya terhubung ke laporan ini tapi sekarang tidak dicentang
        $newTripIds = $request->input('received_so_trip_ids', []);
        foreach ($dailyReport->soOrderTrips as $oldTrip) {
            if (!in_array($oldTrip->id, $newTripIds)) {
                $oldTrip->markAsPending();
            }
        }

        if (!empty($newTripIds) && is_array($newTripIds)) {
            $received_so_trip_volumes = $request->input('received_so_trip_volumes', []);
            foreach ($newTripIds as $trip_id) {
                $trip = \App\Models\SoOrderTrip::with('soOrder')->find($trip_id);
                $vol = isset($received_so_trip_volumes[$trip_id]) ? floatval($received_so_trip_volumes[$trip_id]) : ($trip?->quantity_liter ?? 0);
                if ($trip && $vol > 0) {
                    $incoming = Incoming::where('daily_report_id', $dailyReport->id)->first();
                    $trip->markAsReceived($dailyReport->id, $incoming?->id);
                }
            }
        }

        // Update spendings
        Spending::where('daily_report_id', $dailyReport->id)->delete();
        $spendingsInput = $request->input('spendings', []);

        // Compatibility for old cached forms that sent 3-9 instead of 1-7
        if (isset($spendingsInput[8]) || isset($spendingsInput[9])) {
            $mappedSpendings = [];
            if (isset($spendingsInput[3])) $mappedSpendings[1] = $spendingsInput[3];
            if (isset($spendingsInput[4])) $mappedSpendings[2] = $spendingsInput[4];
            if (isset($spendingsInput[5])) $mappedSpendings[3] = $spendingsInput[5];
            if (isset($spendingsInput[6])) $mappedSpendings[4] = $spendingsInput[6];
            if (isset($spendingsInput[7])) $mappedSpendings[5] = $spendingsInput[7];
            if (isset($spendingsInput[8])) $mappedSpendings[6] = $spendingsInput[8];
            if (isset($spendingsInput[9])) $mappedSpendings[7] = $spendingsInput[9];
            $spendingsInput = $mappedSpendings;
        }

        foreach ($spendingsInput as $categoryId => $amount) {
            $amount = floatval(str_replace(',', '', $amount));
            if ($amount > 0) {
                Spending::create([
                    'daily_report_id' => $dailyReport->id,
                    'spending_category_id' => $categoryId,
                    'shop_id' => $shop_id,
                    'operator_id' => $operator_id,
                    'jumlah' => $amount,
                    'created_at' => $reportDate
                ]);
            }
        }

        // Handle Lain-lain
        $lainAmt = floatval(str_replace(',', '', $request->input('spending_lain_nom', 0)));
        $lainKet = $request->input('spending_lain_ket', '');
        if ($lainAmt > 0) {
            Spending::create([
                'daily_report_id' => $dailyReport->id,
                'spending_category_id' => 99,
                'shop_id' => $shop_id,
                'operator_id' => $operator_id,
                'jumlah' => $lainAmt,
                'keterangan' => $lainKet ?: 'Lain-lain',
                'created_at' => $reportDate
            ]);
        }

        // Simpan data perubahan harga jika diinput oleh operator
        $this->processPriceChanges($dailyReport, $request);

        // Rekalkulasi berantai (totalisator, stok, running balance)
        \App\Services\DailyReportCalculationService::recalculateCascade($shop_id, \Carbon\Carbon::parse($reportDateOnly));

        // Invalidate dashboard cache
        $this->invalidateDashboardCache($shop_id);

        // Audit log
        AuditLog::log('UPDATE', DailyReport::class, $dailyReport->id, 'Pengubahan Laporan Harian #' . $dailyReport->id);
        if ($isPayrollFinalOverride) {
            AuditLog::log(
                'PAYROLL_FINAL_OVERRIDE',
                DailyReport::class,
                $dailyReport->id,
                "Override Superadmin mengubah Laporan Harian #{$dailyReport->id} pada periode Payroll Final.",
                null,
                null,
                (int) $shop_id
            );
        }

        return to_route('daily-reports.index')->with('success', 'Data laporan harian berhasil diubah.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(DailyReport $dailyReport)
    {
        $this->authorizeDailyReportAccess($dailyReport);
        $isPayrollFinalOverride = $this->checkPayrollFinalLock(
            (int) $dailyReport->shop_id,
            $dailyReport->report_date ?? $dailyReport->created_at,
            'menghapus'
        );
        if ($this->isLockedPastMidnightForUser($dailyReport)) {
            abort(403, 'Laporan harian yang sudah melewati pukul 23:59 pada hari tersebut terkunci. Hanya Super Admin yang dapat menghapus.');
        }

        $shopId = $dailyReport->shop_id;
        $reportId = $dailyReport->id;

        // Rollback pelunasan yang tercatat di laporan ini sebelum dihapus
        foreach ($dailyReport->receivablePayments as $payment) {
            if ($payment->receivable) {
                $rec = $payment->receivable;
                $rec->jumlah_dibayar = max(0, $rec->jumlah_dibayar - $payment->jumlah_bayar);
                $rec->status = ($rec->jumlah_dibayar >= $rec->jumlah_piutang) ? 'lunas' : 'belum lunas';
                $rec->save();
            }
            $payment->delete();
        }

        // Hapus piutang yang baru dibuat dari laporan ini jika belum pernah dicicil
        \App\Models\Receivable::where('daily_report_id', $reportId)->delete();

        // Rollback status SO Trips yang terhubung ke laporan ini menjadi PENDING
        foreach ($dailyReport->soOrderTrips as $trip) {
            $trip->markAsPending();
        }

        $dailyReport->delete();
        $this->invalidateDashboardCache($shopId);

        // Audit log
        AuditLog::log('DELETE', DailyReport::class, $reportId, 'Penghapusan Laporan Harian #' . $reportId);
        if ($isPayrollFinalOverride) {
            AuditLog::log(
                'PAYROLL_FINAL_OVERRIDE',
                DailyReport::class,
                $reportId,
                "Override Superadmin menghapus Laporan Harian #{$reportId} pada periode Payroll Final.",
                null,
                null,
                (int) $shopId
            );
        }

        return response()->json([
            'message' => 'Data laporan harian telah dihapus.'
        ]);
    }

    private function checkPayrollFinalLock(int $shopId, $date, string $actionLabel = 'mengubah'): bool
    {
        if (!\App\Models\PayrollPeriod::isPeriodFinalized($shopId, $date)) {
            return false;
        }
        $isSuperAdmin = in_array(Auth::user()?->role, ['super-admin', 'super_admin', 'superadmin'], true);
        if (!$isSuperAdmin) {
            abort(403, "Periode Terkunci (Payroll Final): Tidak dapat {$actionLabel} laporan harian karena penggajian bulan tersebut sudah difinalisasi.");
        }
        return true;
    }

    private function authorizeDailyReportAccess(DailyReport $dailyReport): void
    {
        $this->abortIfInvestor('Investor hanya memiliki akses lihat (read-only) pada laporan harian.');
        $user = Auth::user();
        if ($user?->role === 'admin') {
            $this->ensureAdminOwnsShop((int) $dailyReport->shop_id);
        } elseif ($user?->role === 'operator') {
            $myOpId = (int) ($user->operator?->id ?? 0);
            if ($myOpId <= 0 || (int) $dailyReport->operator_id !== $myOpId) {
                abort(403, 'Operator hanya dapat mengakses laporan harian miliknya sendiri.');
            }
        }
    }

    /**
     * Helper to process price changes input and build segments automatically.
     */
    private function processPriceChanges(DailyReport $dailyReport, Request $request)
    {
        $dailyReport->periods()->delete();

        if ($request->has('price_changes') && is_array($request->input('price_changes'))) {
            $priceChanges = $request->input('price_changes');
            
            $validChanges = [];
            foreach ($priceChanges as $change) {
                if (!empty($change['jam']) && !empty($change['harga_jual']) && isset($change['totalisator'])) {

                    // Auto-fetch harga_beli from the active price for this outlet
                    $reportDateOnly = Carbon::parse($dailyReport->created_at)->format('Y-m-d');
                    $changeTimestamp = Carbon::parse($reportDateOnly . ' ' . $change['jam'])->format('Y-m-d H:i:s');

                    $activePriceForBeli = Price::where('shop_id', $dailyReport->shop_id)
                        ->where('effective_at', '<=', $changeTimestamp)
                        ->orderBy('effective_at', 'desc')
                        ->first();
                    if (!$activePriceForBeli) {
                        $activePriceForBeli = Price::whereNull('shop_id')
                            ->where('effective_at', '<=', $changeTimestamp)
                            ->orderBy('effective_at', 'desc')
                            ->first();
                    }
                    $harga_beli = $activePriceForBeli ? floatval($activePriceForBeli->harga_beli) : floatval($change['harga_beli'] ?? 0);

                    $validChanges[] = [
                        'jam'         => $change['jam'],
                        'harga_jual'  => floatval($change['harga_jual']),
                        'harga_beli'  => $harga_beli,
                        'totalisator' => floatval($change['totalisator']),
                    ];
                }
            }

            if (empty($validChanges)) {
                return;
            }

            // Sort changes by totalisator reading
            usort($validChanges, function($a, $b) {
                return $a['totalisator'] <=> $b['totalisator'];
            });

            $latest_daily_report = DailyReport::where('shop_id', $dailyReport->shop_id)
                ->where('created_at', '<', $dailyReport->created_at)
                ->latest()
                ->first();
            $totalisator_awal = $latest_daily_report ? floatval($latest_daily_report->totalisator_akhir) : floatval(Shop::find($dailyReport->shop_id)->totalisator_awal);
            $totalisator_akhir = floatval($dailyReport->totalisator_akhir);

            $currentAwal = $totalisator_awal;
            $lastPriceId = $dailyReport->price_id;

            foreach ($validChanges as $change) {
                $changeTotalisator = $change['totalisator'];

                if ($changeTotalisator > $currentAwal && $changeTotalisator < $totalisator_akhir) {
                    $reportDateOnly = Carbon::parse($dailyReport->created_at)->format('Y-m-d');
                    $changeTimestamp = Carbon::parse($reportDateOnly . ' ' . $change['jam'])->format('Y-m-d H:i:s');

                    $price = Price::firstOrCreate(
                        [
                            'shop_id' => $dailyReport->shop_id,
                            'harga_beli' => $change['harga_beli'],
                            'harga_jual' => $change['harga_jual'],
                            'effective_at' => $changeTimestamp
                        ],
                        [
                            'created_at' => $changeTimestamp,
                            'updated_at' => $changeTimestamp
                        ]
                    );

                    if ($price->wasRecentlyCreated) {
                        $prev_price = Price::where('shop_id', $dailyReport->shop_id)
                            ->where('effective_at', '<', $changeTimestamp)
                            ->orderBy('effective_at', 'desc')
                            ->first();
                        if (!$prev_price) {
                            $prev_price = Price::whereNull('shop_id')
                                ->where('effective_at', '<', $changeTimestamp)
                                ->orderBy('effective_at', 'desc')
                                ->first();
                        }

                        PriceAuditLog::create([
                            'user_id' => Auth::id(),
                            'shop_id' => $dailyReport->shop_id,
                            'action' => 'CREATE_FROM_REPORT',
                            'harga_beli_lama' => $prev_price ? $prev_price->harga_beli : null,
                            'harga_jual_lama' => $prev_price ? $prev_price->harga_jual : null,
                            'harga_beli_baru' => $change['harga_beli'],
                            'harga_jual_baru' => $change['harga_jual']
                        ]);
                    }

                    $dailyReport->periods()->create([
                        'price_id' => $lastPriceId,
                        'totalisator_awal' => $currentAwal,
                        'totalisator_akhir' => $changeTotalisator,
                    ]);

                    $currentAwal = $changeTotalisator;
                    $lastPriceId = $price->id;
                }
            }

            if ($totalisator_akhir > $currentAwal) {
                $dailyReport->periods()->create([
                    'price_id' => $lastPriceId,
                    'totalisator_awal' => $currentAwal,
                    'totalisator_akhir' => $totalisator_akhir,
                ]);
            }
        }
    }

    /**
     * Invalidate semua cache dashboard terkait shop tertentu.
     * Dipanggil setelah setiap store/update/destroy agar dashboard tidak stale.
     */
    private function invalidateDashboardCache(int $shopId): void
    {
        foreach (['month', 'week', 'day'] as $filter) {
            Cache::forget('dashboard_data_' . $shopId . '_' . $filter);
            Cache::forget('dashboard_data_all_' . $filter);
        }
    }

    public static function ensureDailyReportSchema(): void
    {
        static $checked = false;
        if ($checked) {
            return;
        }
        $checked = true;

        try {
            if (!\Illuminate\Support\Facades\Schema::hasTable('daily_reports')) {
                return;
            }
            $existing = array_flip(\Illuminate\Support\Facades\Schema::getColumnListing('daily_reports'));
            $missing = array_values(array_diff(['setor_tunai', 'setor_qris', 'setor_transfer'], array_keys($existing)));
            if (!empty($missing)) {
                \Illuminate\Support\Facades\Schema::table('daily_reports', function ($table) use ($missing) {
                    foreach ($missing as $col) {
                        $table->decimal($col, 18, 4)->default(0);
                    }
                });
            }
            if (!isset($existing['is_rain_pending_stik']) || !isset($existing['rain_edit_requested_at']) || !isset($existing['rain_edit_request_note'])) {
                \Illuminate\Support\Facades\Schema::table('daily_reports', function ($table) use ($existing) {
                    if (!isset($existing['is_rain_pending_stik'])) {
                        $table->boolean('is_rain_pending_stik')->default(false);
                    }
                    if (!isset($existing['rain_edit_requested_at'])) {
                        $table->timestamp('rain_edit_requested_at')->nullable();
                    }
                    if (!isset($existing['rain_edit_request_note'])) {
                        $table->string('rain_edit_request_note', 500)->nullable();
                    }
                });
            }
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('Gagal ensureDailyReportSchema: ' . $e->getMessage());
        }
    }

    /**
     * Opsi "Hari ini sedang hujan" hanya untuk outlet Pageralang dan Kalibenda.
     */
    private function isRainOptionShop(?Shop $shop): bool
    {
        if (!$shop) {
            return false;
        }
        $nama = strtolower(trim((string) ($shop->nama ?? '')));
        return str_contains($nama, 'pageralang') || str_contains($nama, 'kalibenda');
    }

    /**
     * Operator mengajukan request edit stik akhir ke Admin/Super Admin khusus untuk laporan yang sebelumnya memilih Pending Stik (Hujan).
     */
    public function requestRainEdit(Request $request, DailyReport $dailyReport)
    {
        self::ensureDailyReportSchema();

        if (!$dailyReport->is_rain_pending_stik) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'message' => 'Request edit hanya tersedia untuk laporan yang sebelumnya memilih opsi hujan (Pending Stik).'
                ], 422);
            }
            return back()->with('error', 'Request edit hanya tersedia untuk laporan yang sebelumnya memilih opsi hujan (Pending Stik).');
        }

        $user = Auth::user();
        if ($user?->role === 'operator' && (int) $dailyReport->operator_id !== (int) $user->operator?->id) {
            abort(403, 'Anda hanya dapat mengajukan edit untuk laporan Anda sendiri.');
        }

        $validated = $request->validate([
            'catatan' => 'nullable|string|max:500',
        ]);

        $dailyReport->update([
            'rain_edit_requested_at' => now(),
            'rain_edit_request_note' => $validated['catatan'] ?? 'Sudah tidak hujan, mohon izin edit stik akhir.',
        ]);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'message' => 'Request edit stik akhir (susulan hujan) berhasil dikirim ke Admin / Super Admin.'
            ]);
        }

        return back()->with('success', 'Request edit stik akhir (susulan hujan) berhasil dikirim ke Admin / Super Admin.');
    }

    /**
     * Laporan harian terkunci setelah melewati pukul 23:59 pada hari laporan tersebut,
     * kecuali untuk akun Super Admin.
     */
    private function isLockedPastMidnightForUser(DailyReport $dailyReport): bool
    {
        $role = Auth::user()?->role;
        if (in_array($role, ['super-admin', 'super_admin', 'superadmin'], true)) {
            return false;
        }

        $dateValue = $dailyReport->report_date ?: $dailyReport->created_at;
        if (!$dateValue) {
            return false;
        }

        $deadline = \Carbon\Carbon::parse($dateValue, 'Asia/Jakarta')->endOfDay();
        return \Carbon\Carbon::now('Asia/Jakarta')->greaterThan($deadline);
    }
}
