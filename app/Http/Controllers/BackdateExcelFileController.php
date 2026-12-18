<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\BackdateExcelFile;
use App\Models\Shop;
use App\Services\BackdateDailyReportIngestionService;
use App\Services\BackdateExcelSummaryService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class BackdateExcelFileController extends Controller
{
    /**
     * Halaman Utama Arsip Upload File Backdate (Kontainer per Pertashop)
     */
    public function index(Request $request)
    {
        $this->cleanupOrphanMultiUploads();

        $user = Auth::user();
        $shops = $this->getAccessibleShops();
        $shopIds = $shops->pluck('id')->toArray();

        // Auto-ensure required columns exist in database if migrations haven't been run manually on server
        if (!\Illuminate\Support\Facades\Schema::hasColumn('backdate_excel_files', 'deleted_at')) {
            try {
                \Illuminate\Support\Facades\Schema::table('backdate_excel_files', function ($table) {
                    $table->softDeletes();
                });
            } catch (\Throwable $e) {
                \Log::warning("Auto migration deleted_at failed: " . $e->getMessage());
            }
        }
        if (!\Illuminate\Support\Facades\Schema::hasColumn('backdate_excel_files', 'processing_status')) {
            try {
                \Illuminate\Support\Facades\Schema::table('backdate_excel_files', function ($table) {
                    $table->string('processing_status', 30)->default('pending')->nullable()->after('keterangan');
                    $table->longText('processing_result')->nullable()->after('processing_status');
                    $table->text('error_message')->nullable()->after('processing_result');
                    $table->timestamp('processed_at')->nullable()->after('error_message');
                });
            } catch (\Throwable $e) {
                \Log::warning("Auto migration processing fields failed: " . $e->getMessage());
            }
        }

        // Load active files grouped by shop ordered chronologically (oldest to newest)
        $shops->load(['backdateExcelFiles' => function ($q) {
            $q->orderBy('bulan_tahun', 'asc')->orderBy('created_at', 'asc');
        }]);

        // Load trashed files for accessible shops
        $trashedQuery = BackdateExcelFile::onlyTrashed()->with(['shop', 'user']);

        if (!in_array($user->role, ['super-admin', 'super_admin', 'superadmin'], true) && !empty($shopIds)) {
            $trashedQuery->whereIn('shop_id', $shopIds);
        }
        $trashedFiles = $trashedQuery->orderBy('deleted_at', 'desc')->get();
        $trashedCount = $trashedFiles->count();

        // Total active files count across accessible shops
        $totalActiveFilesCount = $shops->sum(function ($shop) {
            return $shop->backdateExcelFiles->count();
        });

        return view('backdate_excel.index', compact('shops', 'trashedFiles', 'trashedCount', 'totalActiveFilesCount'));
    }

    /**
     * Upload File Excel Backdate Baru (Mendukung Single Shop & Multi-Shop Master File)
     */
    public function store(Request $request)
    {
        $request->validate([
            'shop_id'     => 'required|string',
            'bulan_tahun' => 'nullable|string',
            'file_excel'  => 'required|file|mimes:xlsx,xls|max:20480',
            'keterangan'  => 'nullable|string|max:500',
        ], [
            'shop_id.required'     => 'Silakan pilih Pertashop atau opsi Otomatis Semua Pertashop.',
            'file_excel.required'  => 'Silakan pilih file Excel (.xlsx / .xls).',
            'file_excel.mimes'     => 'Format file harus berupa Excel (.xlsx atau .xls).',
            'file_excel.max'       => 'Ukuran file maksimal adalah 20 MB.',
        ]);

        $file = $request->file('file_excel');
        $originalFilename = $file->getClientOriginalName();
        $extension = $file->getClientOriginalExtension();
        $accessibleShops = $this->getAccessibleShops();

        // Read Sheet Names Fast
        $sheetNames = [];
        try {
            $reader = \PhpOffice\PhpSpreadsheet\IOFactory::createReaderForFile($file->getPathname());
            if (method_exists($reader, 'setReadDataOnly')) {
                $reader->setReadDataOnly(true);
            }
            $ss = $reader->load($file->getPathname());
            foreach ($ss->getAllSheets() as $sh) {
                $sheetNames[] = $sh->getTitle();
            }
        } catch (\Throwable $e) {
            // Sheet reading fallback
        }

        // Auto-detect distinct periods from sheet names if bulan_tahun is empty
        $detectedPeriods = [];
        if (empty($request->bulan_tahun) && !empty($sheetNames)) {
            foreach ($sheetNames as $sName) {
                $p = \App\Services\BackdateExcelSummaryService::parsePeriodFromSheetName($sName);
                if ($p !== 'Multi-Periode' && !in_array($p, $detectedPeriods)) {
                    $detectedPeriods[] = $p;
                }
            }
            rsort($detectedPeriods); // Sort newest to oldest
        }

        $periodsToSave = !empty($detectedPeriods) ? $detectedPeriods : [$request->bulan_tahun ?: $this->detectYearRangeFromFilename($originalFilename)];

        // 1. OPSI OTOMATIS BANYAK PERTASHOP (MULTI-SHEET MASTER FILE)
        if ($request->shop_id === 'auto_multi') {
            $matchedShops = collect();
            $genericStopwords = ['ps', 'ps.', 'pertashop', 'desa', 'kec', 'kecamatan', 'kab', 'kabupaten', 'toko', 'outlet', 'gaji', 'penjualan', 'laporan', 'daily'];

            foreach ($accessibleShops as $shop) {
                $shopAliases = \App\Services\BackdateExcelSummaryService::getShopAliases($shop);
                $validShopAliases = array_filter($shopAliases, function($alias) use ($genericStopwords) {
                    return strlen($alias) >= 2 && !in_array(strtolower($alias), $genericStopwords);
                });

                $isMatch = false;
                if (!empty($sheetNames)) {
                    foreach ($sheetNames as $sName) {
                        $sNameLower = strtolower($sName);
                        $sNameNoDot = str_replace(['.', ' ', '-'], '', $sNameLower);

                        foreach ($validShopAliases as $alias) {
                            if (str_contains($sNameLower, $alias) || str_contains($sNameNoDot, $alias)) {
                                $isMatch = true;
                                break 2;
                            }
                        }
                    }
                }

                if ($isMatch) {
                    $matchedShops->push($shop);
                    $folderPath = 'backdate_excel/pertashop_' . $shop->id;
                    $firstPeriod = $periodsToSave[0];
                    $savedFilename = str_replace([' ', '/'], '_', $firstPeriod) . '_' . time() . '_' . $shop->id . '.' . $extension;
                    $destinationDir = storage_path('app/public/' . $folderPath);
                    if (!file_exists($destinationDir)) {
                        @mkdir($destinationDir, 0777, true);
                    }
                    $file->move($destinationDir, $savedFilename);
                    $storedPath = $folderPath . '/' . $savedFilename;

                    foreach ($periodsToSave as $periodStr) {
                        $bef = BackdateExcelFile::create([
                            'shop_id'           => $shop->id,
                            'bulan_tahun'       => $periodStr,
                            'original_filename' => $originalFilename,
                            'file_path'         => $storedPath,
                            'file_size'         => filesize($destinationDir . '/' . $savedFilename),
                            'keterangan'        => ($request->keterangan ? $request->keterangan . ' — ' : '') . '[Auto-Split Periode]',
                            'user_id'           => Auth::id(),
                        ]);

                        // Auto-sync into MonthlyReport, CapitalRecap, and DailyReport
                        try {
                            \App\Services\MonthlyReportCalculationService::syncFromBackdateExcel($bef);
                            \App\Services\BackdateDailyReportIngestionService::ingest($bef);
                        } catch (\Throwable $e) {
                            \Log::warning("Auto-sync backdate excel failed: " . $e->getMessage());
                        }
                    }
                }
            }

            // Fallback if no specific shop matched
            if ($matchedShops->isEmpty()) {
                foreach ($accessibleShops as $shop) {
                    $matchedShops->push($shop);
                    $folderPath = 'backdate_excel/pertashop_' . $shop->id;
                    $firstPeriod = $periodsToSave[0];
                    $savedFilename = str_replace([' ', '/'], '_', $firstPeriod) . '_' . time() . '_' . $shop->id . '.' . $extension;
                    $destinationDir = storage_path('app/public/' . $folderPath);
                    if (!file_exists($destinationDir)) {
                        @mkdir($destinationDir, 0777, true);
                    }
                    $file->move($destinationDir, $savedFilename);
                    $storedPath = $folderPath . '/' . $savedFilename;

                    foreach ($periodsToSave as $periodStr) {
                        $bef = BackdateExcelFile::create([
                            'shop_id'           => $shop->id,
                            'bulan_tahun'       => $periodStr,
                            'original_filename' => $originalFilename,
                            'file_path'         => $storedPath,
                            'file_size'         => filesize($destinationDir . '/' . $savedFilename),
                            'keterangan'        => ($request->keterangan ? $request->keterangan . ' — ' : '') . '[Auto-Split Periode]',
                            'user_id'           => Auth::id(),
                        ]);

                        // Auto-sync into MonthlyReport, CapitalRecap, and DailyReport
                        try {
                            \App\Services\MonthlyReportCalculationService::syncFromBackdateExcel($bef);
                            \App\Services\BackdateDailyReportIngestionService::ingest($bef);
                        } catch (\Throwable $e) {
                            \Log::warning("Auto-sync backdate excel failed: " . $e->getMessage());
                        }
                    }
                }
            }

            $shopNamesStr = $matchedShops->pluck('nama')->implode(', ');
            return redirect()->route('backdate-excel-files.index')
                ->with('success', "File Excel Master '{$originalFilename}' berhasil diuraikan, disimpan, dan disinkronkan ke Laporan Bulanan & Rekap Modal {$matchedShops->count()} Pertashop: {$shopNamesStr}.");
        }

        // 2. OPSI SINGLE PERTASHOP SPESIFIK
        $shop = Shop::findOrFail($request->shop_id);
        $folderPath = 'backdate_excel/pertashop_' . $shop->id;
        $firstPeriod = $periodsToSave[0];
        $savedFilename = str_replace([' ', '/'], '_', $firstPeriod) . '_' . time() . '.' . $extension;
        $destinationDir = storage_path('app/public/' . $folderPath);
        if (!file_exists($destinationDir)) {
            @mkdir($destinationDir, 0777, true);
        }
        $file->move($destinationDir, $savedFilename);
        $storedPath = $folderPath . '/' . $savedFilename;

        foreach ($periodsToSave as $periodStr) {
            $bef = BackdateExcelFile::create([
                'shop_id'           => $shop->id,
                'bulan_tahun'       => $periodStr,
                'original_filename' => $originalFilename,
                'file_path'         => $storedPath,
                'file_size'         => filesize($destinationDir . '/' . $savedFilename),
                'keterangan'        => $request->keterangan,
                'user_id'           => Auth::id(),
            ]);

            // Auto-sync into MonthlyReport, CapitalRecap, and DailyReport
            $importedRows = 0;
            try {
                \App\Services\MonthlyReportCalculationService::syncFromBackdateExcel($bef);
                $importedRows = \App\Services\BackdateDailyReportIngestionService::ingest($bef);
            } catch (\Throwable $e) {
                \Log::warning("Auto-sync backdate excel failed: " . $e->getMessage());
            }
        }

        $rowMsg = $importedRows > 0 ? " serta {$importedRows} baris operasional harian berhasil dipetakan ke Laporan Harian." : ".";
        return redirect()->route('backdate-excel-files.index')
            ->with('success', "File Excel Backdate '{$originalFilename}' untuk toko {$shop->nama} berhasil disimpan dan disinkronkan ke Laporan Bulanan{$rowMsg}");
    }

    private function detectYearRangeFromFilename(string $filename): string
    {
        if (preg_match('/(20\d{2}\s*[-_]\s*20\d{2})/i', $filename, $matches)) {
            return 'Tahun ' . str_replace('_', '-', trim($matches[1]));
        } elseif (preg_match('/(20\d{2})/i', $filename, $matches)) {
            return 'Tahun ' . $matches[1];
        }
        return 'Multi-Periode';
    }

    /**
     * Resolve absolute physical file path safely across local & hosting paths without finfo dependency.
     */
    private function resolvePhysicalPath(?string $filePath): string
    {
        if (empty($filePath)) {
            return '';
        }
        $candidates = [
            storage_path('app/public/' . $filePath),
            public_path('storage/' . $filePath),
            storage_path('app/' . $filePath),
            base_path('storage/app/public/' . $filePath),
            base_path('storage/app/' . $filePath),
        ];
        foreach ($candidates as $cand) {
            if (file_exists($cand) && is_file($cand)) {
                return $cand;
            }
        }
        if (\Illuminate\Support\Facades\Storage::disk('public')->exists($filePath)) {
            return \Illuminate\Support\Facades\Storage::disk('public')->path($filePath);
        }
        return storage_path('app/public/' . $filePath);
    }

    /**
     * Tampil Pratinjau / Detail Isi File Excel Online
     */
    public function show(BackdateExcelFile $backdateExcelFile)
    {
        $this->authorizeShopAccess($backdateExcelFile->shop_id);

        $backdateExcelFile->load(['shop', 'user']);
        
        $fileBase64 = null;
        $summary = null;
        $fullPath = $this->resolvePhysicalPath($backdateExcelFile->file_path);

        if (file_exists($fullPath) && is_file($fullPath)) {
            $fileBase64 = base64_encode(file_get_contents($fullPath));
            $summary = BackdateExcelSummaryService::extract($fullPath, $backdateExcelFile->shop, $backdateExcelFile->bulan_tahun);
        }

        $currentShopAliasesData = BackdateExcelSummaryService::getShopAliases($backdateExcelFile->shop);
        $allOtherShopsData = Shop::where('id', '!=', $backdateExcelFile->shop_id)->get()->map(function ($s) {
            return [
                'id' => $s->id,
                'nama' => $s->nama,
                'kode' => $s->kode,
                'aliases' => BackdateExcelSummaryService::getShopAliases($s),
            ];
        });

        $monthlyReport = \App\Models\MonthlyReport::where('shop_id', $backdateExcelFile->shop_id)
            ->where('bulan_tahun', $backdateExcelFile->bulan_tahun)
            ->first();

        return view('backdate_excel.show', compact('backdateExcelFile', 'fileBase64', 'summary', 'monthlyReport', 'currentShopAliasesData', 'allOtherShopsData'));
    }

    /**
     * Sinkronkan Berkas Backdate ke Laporan Bulanan & Rekapitulasi Modal
     */
    public function sync(BackdateExcelFile $backdateExcelFile)
    {
        $this->authorizeShopAccess($backdateExcelFile->shop_id);

        try {
            $report = \App\Services\MonthlyReportCalculationService::syncFromBackdateExcel($backdateExcelFile);
            $importedRows = \App\Services\BackdateDailyReportIngestionService::ingest($backdateExcelFile);
            $dailyMsg = $importedRows > 0 ? " dan {$importedRows} baris data operasional telah dipetakan ke Laporan Harian." : ".";
            return redirect()->back()->with('success', "Berkas '{$backdateExcelFile->original_filename}' berhasil disinkronkan ke Laporan Bulanan (Periode: {$backdateExcelFile->formatted_period}){$dailyMsg}");
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', "Gagal melakukan sinkronisasi: " . $e->getMessage());
        }
    }

    /**
     * Stream File Binary Excel dengan Content-Type Resmi
     */
    public function stream(BackdateExcelFile $backdateExcelFile)
    {
        $this->authorizeShopAccess($backdateExcelFile->shop_id);

        $fullPath = $this->resolvePhysicalPath($backdateExcelFile->file_path);

        if (!file_exists($fullPath) || !is_file($fullPath)) {
            abort(404, 'Berkas fisik tidak ditemukan di server.');
        }

        $ext = strtolower(pathinfo($backdateExcelFile->original_filename, PATHINFO_EXTENSION));
        $contentType = ($ext === 'xls')
            ? 'application/vnd.ms-excel'
            : 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet';

        return response()->streamDownload(function () use ($fullPath) {
            $stream = fopen($fullPath, 'rb');
            if ($stream) {
                fpassthru($stream);
                fclose($stream);
            }
        }, $backdateExcelFile->original_filename, [
            'Content-Type'        => $contentType,
            'Content-Disposition' => 'inline; filename="' . rawurlencode($backdateExcelFile->original_filename) . '"',
            'Cache-Control'       => 'no-cache, no-store, must-revalidate',
        ], 'inline');
    }

    /**
     * Unduh Berkas Fisik Excel Asli Mentah (Pure Binary File Download)
     */
    public function download(BackdateExcelFile $backdateExcelFile)
    {
        $this->authorizeShopAccess($backdateExcelFile->shop_id);

        $filePath = $this->resolvePhysicalPath($backdateExcelFile->file_path);

        if (!file_exists($filePath) || !is_file($filePath)) {
            if (\Illuminate\Support\Facades\Storage::disk('public')->exists($backdateExcelFile->file_path)) {
                $filePath = \Illuminate\Support\Facades\Storage::disk('public')->path($backdateExcelFile->file_path);
            }
        }

        if (!file_exists($filePath) || !is_file($filePath)) {
            return redirect()->back()->with('error', 'Berkas asli tidak ditemukan di server.');
        }

        $filename = $backdateExcelFile->original_filename ?: basename($filePath);

        // Bersihkan seluruh output buffer saat request web agar binary xlsx/xls tidak tercemar whitespace/header korup
        if (!app()->runningInConsole()) {
            while (ob_get_level() > 0) {
                ob_end_clean();
            }
        }

        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        $contentType = ($ext === 'xls')
            ? 'application/vnd.ms-excel'
            : 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet';

        // Unduh berkas fisik aslinya secara langsung tanpa di-generate ulang oleh PHP
        return response()->download($filePath, $filename, [
            'Content-Type'  => $contentType,
            'Cache-Control' => 'no-cache, no-store, must-revalidate',
            'Pragma'        => 'no-cache',
            'Expires'       => '0',
        ]);
    }

    /**
     * Unduh berkas fisik aslinya secara langsung berdasarkan ID file (kompatibilitas rute)
     */
    public function downloadOriginalBackdateExcel($fileId)
    {
        $backdateFile = BackdateExcelFile::findOrFail($fileId);
        return $this->download($backdateFile);
    }

    /**
     * Hapus Berkas Excel Backdate Dari Arsip (Soft Delete -> Masuk Tempat Sampah)
     */
    public function destroy(BackdateExcelFile $backdateExcelFile)
    {
        $this->authorizeShopAccess($backdateExcelFile->shop_id);

        $filename = $backdateExcelFile->original_filename;
        $backdateExcelFile->delete();

        return redirect()->route('backdate-excel-files.index')
            ->with('success', "File Excel '{$filename}' berhasil dipindahkan ke Tempat Sampah.");
    }

    /**
     * Hapus Semua Berkas Active (Global atau Spesifik Toko) -> Masuk Tempat Sampah
     */
    public function deleteAll(Request $request)
    {
        $user = Auth::user();
        if ($user->role === 'investor') {
            abort(403, 'Anda tidak memiliki hak akses untuk menghapus file.');
        }

        $shops = $this->getAccessibleShops();
        $shopIds = $shops->pluck('id')->toArray();

        $query = BackdateExcelFile::query();
        if ($user->role !== 'superadmin' && !empty($shopIds)) {
            $query->whereIn('shop_id', $shopIds);
        }

        if ($request->filled('shop_id')) {
            $this->authorizeShopAccess($request->shop_id);
            $query->where('shop_id', $request->shop_id);
            $shop = Shop::find($request->shop_id);
            $targetName = $shop ? "toko {$shop->nama}" : "Pertashop ini";
        } else {
            $targetName = "seluruh Pertashop";
        }

        $count = $query->count();
        if ($count === 0) {
            return redirect()->back()->with('error', 'Tidak ada berkas yang dapat dihapus.');
        }

        $query->delete();

        return redirect()->route('backdate-excel-files.index')
            ->with('success', "Berhasil memindahkan {$count} berkas dari {$targetName} ke Tempat Sampah.");
    }

    private function getTrashedQuery()
    {
        return BackdateExcelFile::onlyTrashed();
    }

    /**
     * Pulihkan Berkas Excel Dari Tempat Sampah
     */
    public function restore($id)
    {
        $file = $this->getTrashedQuery()->findOrFail($id);
        $this->authorizeShopAccess($file->shop_id);

        if (method_exists($file, 'restore')) {
            $file->restore();
        } else {
            $file->update(['deleted_at' => null]);
        }

        return redirect()->route('backdate-excel-files.index')
            ->with('success', "Berkas Excel '{$file->original_filename}' berhasil dipulihkan dari Tempat Sampah.");
    }

    /**
     * Pulihkan Semua Berkas Dari Tempat Sampah
     */
    public function restoreAll()
    {
        $user = Auth::user();
        $shops = $this->getAccessibleShops();
        $shopIds = $shops->pluck('id')->toArray();

        $query = $this->getTrashedQuery();
        if ($user->role !== 'superadmin' && !empty($shopIds)) {
            $query->whereIn('shop_id', $shopIds);
        }

        $count = $query->count();
        if ($count === 0) {
            return redirect()->back()->with('error', 'Tidak ada berkas di Tempat Sampah untuk dipulihkan.');
        }

        if (in_array(\Illuminate\Database\Eloquent\SoftDeletes::class, class_uses_recursive(BackdateExcelFile::class))) {
            $query->restore();
        } else {
            $query->update(['deleted_at' => null]);
        }

        return redirect()->route('backdate-excel-files.index')
            ->with('success', "Berhasil memulihkan {$count} berkas dari Tempat Sampah.");
    }

    /**
     * Hapus Permanen Berkas Excel Dari Tempat Sampah (Hapus DB & File Fisik)
     */
    public function forceDelete($id)
    {
        $file = $this->getTrashedQuery()->findOrFail($id);
        $this->authorizeShopAccess($file->shop_id);

        $filename = $file->original_filename;
        
        if (!empty($file->file_path)) {
            $fullPath = storage_path('app/public/' . $file->file_path);
            $publicPath = public_path('storage/' . $file->file_path);

            if (file_exists($fullPath) && is_file($fullPath)) {
                @unlink($fullPath);
            }
            if (file_exists($publicPath) && is_file($publicPath)) {
                @unlink($publicPath);
            }
        }

        if (method_exists($file, 'forceDelete')) {
            $file->forceDelete();
        } else {
            $file->delete();
        }

        return redirect()->route('backdate-excel-files.index')
            ->with('success', "Berkas Excel '{$filename}' telah dihapus secara permanen dari server.");
    }

    /**
     * Kosongkan Tempat Sampah (Hapus Permanen Semua Berkas Terhapus)
     */
    public function emptyTrash()
    {
        $user = Auth::user();
        if ($user->role === 'investor') {
            abort(403, 'Anda tidak memiliki hak akses.');
        }

        $shops = $this->getAccessibleShops();
        $shopIds = $shops->pluck('id')->toArray();

        $query = $this->getTrashedQuery();
        if ($user->role !== 'superadmin' && !empty($shopIds)) {
            $query->whereIn('shop_id', $shopIds);
        }

        $files = $query->get();
        $count = $files->count();

        if ($count === 0) {
            return redirect()->back()->with('error', 'Tempat Sampah sudah kosong.');
        }

        foreach ($files as $file) {
            if (!empty($file->file_path)) {
                $fullPath = storage_path('app/public/' . $file->file_path);
                $publicPath = public_path('storage/' . $file->file_path);

                if (file_exists($fullPath) && is_file($fullPath)) {
                    @unlink($fullPath);
                }
                if (file_exists($publicPath) && is_file($publicPath)) {
                    @unlink($publicPath);
                }
            }

            if (method_exists($file, 'forceDelete')) {
                $file->forceDelete();
            } else {
                $file->delete();
            }
        }

        return redirect()->route('backdate-excel-files.index')
            ->with('success', "Tempat Sampah berhasil dikosongkan ({$count} berkas dihapus permanen).");
    }

    // ═══════════════════════════════════════════════════════════════════════
    //  BACKDATE V2: Multi-File Upload, Processing Engine & Dual Export
    // ═══════════════════════════════════════════════════════════════════════

    /**
     * AJAX Multi-File Upload & Processing (1–12 files sekaligus).
     * Mengembalikan JSON response dengan status per-file dan per-outlet.
     */
    public function storeMulti(Request $request)
    {
        // Mengabaikan batas 60 detik khusus untuk proses multi-upload ini (0 = unlimited)
        set_time_limit(0);
        ini_set('max_execution_time', '0');
        ini_set('memory_limit', '1024M');

        $request->validate([
            'files'     => 'required|array|min:1|max:12',
            'files.*'   => 'required|file|max:25600',
        ], [
            'files.required' => 'Silakan pilih minimal 1 file Excel.',
            'files.max'      => 'Maksimal 12 file dalam satu kali upload.',
            'files.*.max'    => 'Ukuran per file maksimal 25 MB.',
        ]);

        $uploadedFiles = $request->file('files');
        foreach ($uploadedFiles as $fCheck) {
            $extCheck = strtolower($fCheck->getClientOriginalExtension());
            if (!in_array($extCheck, ['xlsx', 'xls'])) {
                return response()->json([
                    'success' => false,
                    'message' => "Berkas '{$fCheck->getClientOriginalName()}' bukan file Excel valid (.xlsx / .xls).",
                    'errors' => [],
                ], 422);
            }
        }

        $user = Auth::user();
        $shops = $this->getAccessibleShops();
        $totalFiles = count($uploadedFiles);

        $storedPaths = [];
        $fileRecords = [];
        $errors = [];

        // Fase 1: Simpan semua file ke storage secara native (bebas finfo error)
        foreach ($uploadedFiles as $idx => $file) {
            try {
                $originalFilename = $file->getClientOriginalName();
                $extension = strtolower($file->getClientOriginalExtension());
                $savedFilename = 'multi_' . time() . '_' . $idx . '.' . $extension;
                $folderPath = 'backdate_excel/multi_upload';
                $destinationDir = storage_path('app/public/' . $folderPath);
                
                if (!file_exists($destinationDir)) {
                    @mkdir($destinationDir, 0777, true);
                }

                $file->move($destinationDir, $savedFilename);
                $storedPath = $folderPath . '/' . $savedFilename;
                $fullPath = $destinationDir . '/' . $savedFilename;

                $storedPaths[] = [
                    'fullPath' => $fullPath,
                    'storedPath' => $storedPath,
                    'originalFilename' => $originalFilename,
                    'fileSize' => file_exists($fullPath) ? filesize($fullPath) : 0,
                ];
            } catch (\Throwable $e) {
                $errors[] = [
                    'file' => $file->getClientOriginalName(),
                    'error' => 'Gagal menyimpan file: ' . $e->getMessage(),
                ];
            }
        }

        // Fase 2: Jalankan extraction engine pada semua file (beserta metadata nama file)
        $processingResults = [];

        try {
            $processingResults = BackdateExcelSummaryService::processMultipleFiles($storedPaths, $shops);
            if (!empty(BackdateExcelSummaryService::$lastBatchErrors)) {
                $errors = array_merge($errors, BackdateExcelSummaryService::$lastBatchErrors);
            }
        } catch (\Throwable $e) {
            \Log::error("storeMulti processing error: " . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat memproses file: ' . $e->getMessage(),
                'errors' => $errors,
            ], 500);
        }

        // Fase 3: Simpan hasil ke database per file/outlet dengan caching workbook 1x per file fisik
        $successOutlets = [];
        $affectedShopIds = [];
        $skipRecalculate = $request->boolean('skip_recalculate', false);
        $loadedWorkbooks = [];

        foreach ($processingResults as $result) {
            $shop = $result['shop'] ?? null;
            $shopId = null;

            if ($shop instanceof Shop) {
                $shopId = $shop->id;
            } elseif (is_numeric($result['shop_id'] ?? null)) {
                $shopId = (int)$result['shop_id'];
                $shop = Shop::find($shopId);
            }

            // Fallback shop_id jika tidak terdeteksi (jangan sampai null)
            if (empty($shopId)) {
                $fallbackShop = $shops->first() ?? Shop::first();
                if ($fallbackShop) {
                    $shop = $fallbackShop;
                    $shopId = $fallbackShop->id;
                } else {
                    $shopId = 1;
                }
            }

            $shopNama = $shop ? $shop->nama : 'Pertashop #' . $shopId;
            $shopKode = $shop ? ($shop->kode ?? '') : '';
            $period = $result['period'] ?? 'Multi-Periode';
            $summary = $result['summary'] ?? [];

            $outletStoredPath = $result['stored_path'] ?? ($storedPaths[0]['storedPath'] ?? '');
            $outletOriginalFilename = $result['original_filename'] ?? ($storedPaths[0]['originalFilename'] ?? 'Laporan_Backdate.xlsx');
            $outletFileSize = $result['file_size'] ?? ($storedPaths[0]['fileSize'] ?? 0);

            $dataToInsert = [
                'shop_id'            => $shopId,
                'bulan_tahun'        => $period,
                'original_filename'  => $outletOriginalFilename,
                'file_path'          => $outletStoredPath,
                'file_size'          => $outletFileSize,
                'keterangan'         => '[Backdate v2 Multi-Upload] Berkas diproses otomatis',
                'user_id'            => Auth::id() ?? 1,
            ];

            if (\Illuminate\Support\Facades\Schema::hasColumn('backdate_excel_files', 'processing_status')) {
                $dataToInsert['processing_status'] = 'completed';
                $dataToInsert['processing_result'] = $summary;
                $dataToInsert['processed_at']      = now();
            }

            try {
                if ($period !== 'Multi-Periode') {
                    $bef = BackdateExcelFile::updateOrCreate(
                        ['shop_id' => $shopId, 'bulan_tahun' => $period],
                        $dataToInsert
                    );
                } else {
                    $bef = BackdateExcelFile::create($dataToInsert);
                }
                $affectedShopIds[$shopId] = $shopId;

                // Auto-sync ke MonthlyReport, CapitalRecap, & DailyReport menggunakan summary & workbook yang sudah dimuat
                try {
                    $physicalPath = storage_path('app/public/' . $outletStoredPath);
                    if (!isset($loadedWorkbooks[$physicalPath]) && file_exists($physicalPath)) {
                        $loadedWorkbooks[$physicalPath] = \PhpOffice\PhpSpreadsheet\IOFactory::load($physicalPath);
                    }
                    $cachedSpreadsheet = $loadedWorkbooks[$physicalPath] ?? null;

                    AuditLog::withoutAuditing(function () use ($bef, $summary, $cachedSpreadsheet) {
                        \App\Services\MonthlyReportCalculationService::syncFromBackdateExcel($bef, $summary);
                        BackdateDailyReportIngestionService::ingest($bef, recalculateBalance: false, preloadedSpreadsheet: $cachedSpreadsheet);
                    });
                } catch (\Throwable $e) {
                    \Log::warning("Auto-sync backdate v2 failed for shop {$shopId}: " . $e->getMessage());
                }

                $hal1 = $summary['hal1'] ?? [];
                $hal2 = $summary['hal2'] ?? [];

                $successOutlets[] = [
                    'shop_id'       => $shopId,
                    'shop_nama'     => $shopNama,
                    'shop_kode'     => $shopKode,
                    'period'        => $period,
                    'period_label'  => $this->formatPeriodLabel($period),
                    'record_id'     => $bef->id,
                    'original_filename' => $outletOriginalFilename,
                    'matched_sheets' => $result['matched_sheets'] ?? [],
                    'source_files'  => $result['source_files'] ?? [$outletOriginalFilename],
                    'ringkasan'     => [
                        'total_liter'      => $hal1['total_liter_terjual'] ?? 0,
                        'laba_kotor'       => $hal1['grand_total_laba_kotor'] ?? 0,
                        'total_biaya'      => $hal2['total_biaya'] ?? 0,
                        'laba_bersih'      => $hal2['laba_bersih'] ?? 0,
                        'segments_count'   => count($hal1['segments'] ?? []),
                    ],
                ];
            } catch (\Throwable $e) {
                \Log::error("storeMulti insert error on [{$outletOriginalFilename}]: " . $e->getMessage(), ['data' => $dataToInsert]);
                $errors[] = [
                    'file' => $shopNama . ' (' . $outletOriginalFilename . ')',
                    'error' => 'Gagal menyimpan hasil: ' . $e->getMessage(),
                ];
            }
        }

        foreach ($loadedWorkbooks as $wb) {
            if ($wb instanceof \PhpOffice\PhpSpreadsheet\Spreadsheet) {
                $wb->disconnectWorksheets();
                unset($wb);
            }
        }
        unset($loadedWorkbooks);
        gc_collect_cycles();

        if (!$skipRecalculate) {
            foreach (array_values($affectedShopIds) as $affectedShopId) {
                try {
                    BackdateDailyReportIngestionService::recalculateRunningBalance((int) $affectedShopId);
                } catch (\Throwable $e) {
                    \Log::warning("recalculateRunningBalance failed for shop {$affectedShopId}: " . $e->getMessage());
                }
            }
        }

        $processedCount = count($successOutlets);
        if ($processedCount === 0) {
            // Hapus file yatim agar tidak menumpuk di storage bila tidak ada satupun sheet yang berhasil diekstrak
            foreach ($storedPaths as $sp) {
                if (!empty($sp['fullPath']) && file_exists($sp['fullPath'])) {
                    @unlink($sp['fullPath']);
                }
            }
            if (empty($errors)) {
                $errors[] = [
                    'file'  => $storedPaths[0]['originalFilename'] ?? 'Berkas Excel',
                    'error' => 'File tidak menghasilkan data outlet/periode yang valid saat diekstrak.',
                ];
            }
        }

        return response()->json([
            'success'                 => $processedCount > 0,
            'message'                 => $processedCount > 0
                ? ($processedCount . ' Pertashop berhasil diproses dari ' . $totalFiles . ' file.')
                : ('Gagal memproses file Excel: ' . ($errors[0]['error'] ?? 'Tidak ada outlet/data yang cocok.')),
            'outlets'                 => $successOutlets,
            'affected_shop_ids'       => array_values($affectedShopIds),
            'errors'                  => $errors,
            'total_files_uploaded'    => $totalFiles,
            'total_outlets_processed' => $processedCount,
        ]);
    }

    /**
     * Hitung ulang saldo berjalan kumulatif sekali di akhir batch antrean upload 1-per-1.
     */
    public function recalculateBalances(Request $request)
    {
        set_time_limit(0);
        ini_set('memory_limit', '1024M');

        $validated = $request->validate([
            'shop_ids'   => 'required|array|min:1',
            'shop_ids.*' => 'integer|exists:shops,id',
        ]);

        $accessibleIds = $this->getAccessibleShops()->pluck('id')->map(fn($id) => (int) $id)->all();
        $recalculated = [];

        foreach (array_unique(array_map('intval', $validated['shop_ids'])) as $shopId) {
            if (!empty($accessibleIds) && !in_array($shopId, $accessibleIds, true)) {
                continue;
            }
            BackdateDailyReportIngestionService::recalculateRunningBalance($shopId);
            $recalculated[] = $shopId;
        }

        return response()->json([
            'success'      => true,
            'shop_ids'     => $recalculated,
            'recalculated' => count($recalculated),
        ]);
    }

    /**
     * Endpoint diagnostik ringan (khusus Super Admin) membaca 16 KB terakhir laravel.log tanpa timeout.
     */
    public function diagLog()
    {
        $user = Auth::user();
        if (!in_array($user?->role, ['super-admin', 'super_admin'], true)) {
            abort(403);
        }

        $logFile = storage_path('logs/laravel.log');
        $tail = '';
        $size = 0;

        if (file_exists($logFile) && is_readable($logFile)) {
            $size = filesize($logFile) ?: 0;
            $readBytes = min(16384, $size);
            if ($readBytes > 0) {
                $fp = fopen($logFile, 'rb');
                if ($fp) {
                    fseek($fp, -$readBytes, SEEK_END);
                    $tail = fread($fp, $readBytes) ?: '';
                    fclose($fp);
                }
            }
        }

        $multiFiles = [];
        $multiDir = storage_path('app/public/backdate_excel/multi_upload');
        if (is_dir($multiDir)) {
            $multiFiles = array_slice(array_values(array_diff(scandir($multiDir) ?: [], ['.', '..'])), -10);
        }

        return response()->json([
            'php_version'     => PHP_VERSION,
            'zip_extension'   => class_exists(\ZipArchive::class),
            'xml_extension'   => extension_loaded('xml') && extension_loaded('xmlreader'),
            'log_size_bytes'  => $size,
            'recent_multi'    => $multiFiles,
            'tail_lines'      => array_slice(preg_split('/\r\n|\r|\n/', trim($tail)) ?: [], -35),
        ]);
    }

    /**
     * Menghapus file yatim di multi_upload yang gagal / tidak terikat ke row backdate_excel_files (usia > 5 menit).
     */
    private function cleanupOrphanMultiUploads(): void
    {
        try {
            $multiDir = storage_path('app/public/backdate_excel/multi_upload');
            if (!is_dir($multiDir)) {
                return;
            }

            $referenced = BackdateExcelFile::withTrashed()
                ->whereNotNull('file_path')
                ->pluck('file_path')
                ->map(fn($p) => basename((string) $p))
                ->flip()
                ->all();

            $cutoff = time() - 300;
            foreach (scandir($multiDir) ?: [] as $fname) {
                if ($fname === '.' || $fname === '..' || isset($referenced[$fname])) {
                    continue;
                }
                $full = $multiDir . DIRECTORY_SEPARATOR . $fname;
                if (is_file($full) && (@filemtime($full) ?: time()) < $cutoff) {
                    @unlink($full);
                }
            }
        } catch (\Throwable $e) {
            // Abaikan error pembersihan disk non-kritis
        }
    }

    /**
     * Download Laporan PDF Resmi (5 halaman A4) dari data processing result.
     */
    public function downloadPdf(BackdateExcelFile $backdateExcelFile)
    {
        $this->authorizeShopAccess($backdateExcelFile->shop_id);
        $backdateExcelFile->load('shop');

        $shop = $backdateExcelFile->shop;
        $period = $backdateExcelFile->bulan_tahun;
        $summary = $backdateExcelFile->processing_result;

        // Fallback: jika processing_result kosong, re-parse dari file
        if (empty($summary)) {
            $fullPath = $this->resolvePhysicalPath($backdateExcelFile->file_path);
            if (file_exists($fullPath) && is_file($fullPath)) {
                $summary = BackdateExcelSummaryService::extract($fullPath, $shop, $period);

                // Simpan untuk next time
                $backdateExcelFile->update([
                    'processing_result' => $summary,
                    'processing_status' => 'completed',
                    'processed_at' => now(),
                ]);
            }
        }

        if (empty($summary)) {
            return redirect()->back()->with('error', 'Data laporan belum tersedia. Silakan upload ulang atau sinkronkan file.');
        }

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.backdate_report', compact('shop', 'period', 'summary'))
            ->setPaper('a4', 'portrait');

        $shopSlug = \Illuminate\Support\Str::slug($shop->nama ?? 'pertashop');
        $dateSlug = \Illuminate\Support\Str::slug($period);
        $filename = "Laporan_Resmi_{$shopSlug}_{$dateSlug}.pdf";

        return $pdf->download($filename);
    }

    /**
     * Download Berkas Excel Asli (Pure Binary File Download).
     * Mengunduh langsung file mentah yang diunggah tanpa digenerate ulang agar tidak corrupt.
     */
    public function downloadReportExcel(BackdateExcelFile $backdateExcelFile)
    {
        return $this->download($backdateExcelFile);
    }

    private function formatPeriodLabel(string $period): string
    {
        try {
            return \Carbon\Carbon::parse($period . '-01')->translatedFormat('F Y');
        } catch (\Throwable $e) {
            return $period;
        }
    }

    private function getAccessibleShops()
    {
        $user = Auth::user();
        if ($user->role === 'admin') {
            return Shop::where('id', $user->admin?->shop_id)->get();
        } elseif ($user->role === 'investor') {
            return $user->investor?->shops ?? collect();
        }
        return Shop::all();
    }

    private function authorizeShopAccess($shopId)
    {
        $user = Auth::user();
        if ($user->role === 'admin' && $user->admin?->shop_id != $shopId) {
            abort(403, 'Anda tidak memiliki akses ke toko ini.');
        }
        if ($user->role === 'investor') {
            $investorShopIds = $user->investor?->shops->pluck('id')->toArray() ?? [];
            if (!in_array($shopId, $investorShopIds)) {
                abort(403, 'Anda tidak memiliki akses ke toko ini.');
            }
        }
    }
}
