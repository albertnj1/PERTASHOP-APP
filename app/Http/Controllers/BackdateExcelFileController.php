<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\BackdateExcelFile;
use App\Models\Shop;
use App\Services\BackdateExcelExportService;
use App\Services\BackdateExcelSummaryService;
use App\Services\BackdateGridTemplateService;
use App\Services\BackdateRawExtractorService;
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

        $shops->load(['backdateExcelFiles' => function ($q) {
            $q->orderBy('bulan_tahun', 'asc')->orderBy('created_at', 'asc');
        }]);

        $trashedQuery = BackdateExcelFile::onlyTrashed()->with(['shop', 'user']);

        if (!in_array($user->role, ['super-admin', 'super_admin', 'superadmin'], true) && !empty($shopIds)) {
            $trashedQuery->whereIn('shop_id', $shopIds);
        }
        $trashedFiles = $trashedQuery->orderBy('deleted_at', 'desc')->get();
        $trashedCount = $trashedFiles->count();

        $totalActiveFilesCount = $shops->sum(function ($shop) {
            return $shop->backdateExcelFiles->count();
        });

        $allArchiveFiles = $shops->flatMap(function ($shop) {
            return $shop->backdateExcelFiles->map(function ($file) use ($shop) {
                $file->setRelation('shop', $shop);
                return $file;
            });
        })->sortByDesc('bulan_tahun')->values();

        $availableYears = $allArchiveFiles->map(function ($file) {
            if (preg_match('/^(\d{4})/', (string) $file->bulan_tahun, $m)) {
                return (int) $m[1];
            }
            return null;
        })->filter()->unique()->sortDesc()->values();

        return view('backdate_excel.index', compact(
            'shops',
            'trashedFiles',
            'trashedCount',
            'totalActiveFilesCount',
            'allArchiveFiles',
            'availableYears'
        ));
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
        $extension = strtolower($file->getClientOriginalExtension());
        $accessibleShops = $this->getAccessibleShops();

        $targetShops = $request->shop_id === 'auto_multi'
            ? $accessibleShops
            : collect([Shop::findOrFail($request->shop_id)]);

        $tmpDir = storage_path('app/public/backdate_excel/single_upload');
        if (!file_exists($tmpDir)) {
            @mkdir($tmpDir, 0777, true);
        }
        $savedName = 'single_' . time() . '.' . $extension;
        $storedPath = 'backdate_excel/single_upload/' . $savedName;
        $fullPath = $tmpDir . '/' . $savedName;
        $file->move($tmpDir, $savedName);
        $fileSize = file_exists($fullPath) ? filesize($fullPath) : 0;

        $extracted = BackdateRawExtractorService::extractMultiShopFromFile($fullPath, $targetShops, $originalFilename);
        if (empty($extracted)) {
            @unlink($fullPath);
            return redirect()->back()->with('error', "File '{$originalFilename}' tidak menghasilkan data operasional yang valid.");
        }

        $savedCount = 0;
        $shopNames = [];
        foreach ($extracted as $item) {
            $itemShop = $item['shop'];
            $period = ($request->filled('bulan_tahun') && $request->shop_id !== 'auto_multi')
                ? $request->bulan_tahun
                : ($item['period'] ?? 'Multi-Periode');

            $payload = [
                'shop_id'           => $itemShop->id,
                'bulan_tahun'       => $period,
                'original_filename' => $originalFilename,
                'file_path'         => $storedPath,
                'file_size'         => $fileSize,
                'keterangan'        => ($request->keterangan ? $request->keterangan . ' — ' : '') . '[Murni Arsip Backdate]',
                'user_id'           => Auth::id(),
            ];
            if (\Illuminate\Support\Facades\Schema::hasColumn('backdate_excel_files', 'processing_status')) {
                $payload['processing_status'] = 'completed';
                $payload['processing_result'] = $item['summary'] ?? [];
                $payload['processed_at'] = now();
            }

            if ($period !== 'Multi-Periode') {
                BackdateExcelFile::updateOrCreate(
                    ['shop_id' => $itemShop->id, 'bulan_tahun' => $period],
                    $payload
                );
            } else {
                BackdateExcelFile::create($payload);
            }
            $savedCount++;
            $shopNames[$itemShop->id] = $itemShop->nama;
        }

        $targetLabel = implode(', ', array_values($shopNames));
        return redirect()->route('backdate-excel-files.index')
            ->with('success', "File Excel Backdate '{$originalFilename}' berhasil diproses ke Arsip Backdate ({$savedCount} periode untuk {$targetLabel}).");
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

        $summary = $backdateExcelFile->processing_result;
        if (empty($summary) || ($summary['engine'] ?? null) !== 'standalone_v1') {
            $fullPath = $this->resolvePhysicalPath($backdateExcelFile->file_path);
            if (file_exists($fullPath) && is_file($fullPath)) {
                $summary = BackdateRawExtractorService::extractAndCalculateFromFile(
                    $fullPath,
                    $backdateExcelFile->shop,
                    $backdateExcelFile->bulan_tahun,
                    $backdateExcelFile->original_filename
                );
                if (!empty($summary) && \Illuminate\Support\Facades\Schema::hasColumn('backdate_excel_files', 'processing_status')) {
                    $backdateExcelFile->update([
                        'processing_result' => $summary,
                        'processing_status' => 'completed',
                        'processed_at' => now(),
                    ]);
                }
            }
        }

        return view('backdate_excel.show', compact('backdateExcelFile', 'summary'));
    }

    /**
     * Menghitung ulang laporan backdate langsung dari berkas Excel arsip tanpa mengubah tabel operasional.
     */
    public function sync(BackdateExcelFile $backdateExcelFile)
    {
        $this->authorizeShopAccess($backdateExcelFile->shop_id);
        $backdateExcelFile->load('shop');

        try {
            $existingSummary = $backdateExcelFile->processing_result;
            if (($existingSummary['source_type'] ?? null) === 'grid_template' && !empty($existingSummary['grid_input'])) {
                $summary = BackdateGridTemplateService::calculateFromGrid(
                    $existingSummary['grid_input'],
                    $backdateExcelFile->shop
                );
                $backdateExcelFile->update([
                    'processing_result' => $summary,
                    'processing_status' => 'completed',
                    'processed_at' => now(),
                ]);
                $days = $summary['meta']['total_days'] ?? 0;
                return redirect()->back()->with('success', "Arsip template '{$backdateExcelFile->original_filename}' berhasil dihitung ulang ({$days} hari).");
            }

            $fullPath = $this->resolvePhysicalPath($backdateExcelFile->file_path);
            if (!file_exists($fullPath) || !is_file($fullPath)) {
                return redirect()->back()->with('error', 'Berkas fisik Excel tidak ditemukan di server.');
            }

            $summary = BackdateRawExtractorService::extractAndCalculateFromFile(
                $fullPath,
                $backdateExcelFile->shop,
                $backdateExcelFile->bulan_tahun,
                $backdateExcelFile->original_filename
            );

            $backdateExcelFile->update([
                'processing_result' => $summary,
                'processing_status' => 'completed',
                'processed_at' => now(),
            ]);

            $days = $summary['summary']['total_hari_aktif'] ?? 0;
            return redirect()->back()->with('success', "Berkas '{$backdateExcelFile->original_filename}' berhasil dihitung ulang secara mandiri ({$days} hari aktif) dalam arsip Backdate.");
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', 'Gagal menghitung ulang berkas: ' . $e->getMessage());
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
        $backdateExcelFile->loadMissing('shop');

        if ($backdateExcelFile->file_path === 'grid_template' && is_array($backdateExcelFile->processing_result)) {
            $generatedPath = BackdateExcelExportService::generate(
                $backdateExcelFile->processing_result,
                $backdateExcelFile->shop,
                $backdateExcelFile->bulan_tahun
            );
            $downloadName = $backdateExcelFile->original_filename ?: basename($generatedPath);
            return response()->download($generatedPath, $downloadName)->deleteFileAfterSend(true);
        }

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
            'files.*'   => 'required|file|mimes:xlsx,xls|max:25600',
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

        $processingResults = [];

        try {
            $processingResults = BackdateRawExtractorService::processMultipleFiles($storedPaths, $shops);
            if (!empty(BackdateRawExtractorService::$lastBatchErrors)) {
                $errors = array_merge($errors, BackdateRawExtractorService::$lastBatchErrors);
            }
        } catch (\Throwable $e) {
            \Log::error("storeMulti processing error: " . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat memproses file: ' . $e->getMessage(),
                'errors' => $errors,
            ], 500);
        }

        $successOutlets = [];
        $affectedShopIds = [];

        foreach ($processingResults as $result) {
            $shop = $result['shop'] ?? null;
            $shopId = null;

            if ($shop instanceof Shop) {
                $shopId = $shop->id;
            } elseif (is_numeric($result['shop_id'] ?? null)) {
                $shopId = (int) $result['shop_id'];
                $shop = Shop::find($shopId);
            }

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
                'shop_id' => $shopId,
                'bulan_tahun' => $period,
                'original_filename' => $outletOriginalFilename,
                'file_path' => $outletStoredPath,
                'file_size' => $outletFileSize,
                'keterangan' => '[Murni Arsip Backdate] Dihitung mandiri oleh sistem',
                'user_id' => Auth::id() ?? 1,
            ];

            if (\Illuminate\Support\Facades\Schema::hasColumn('backdate_excel_files', 'processing_status')) {
                $dataToInsert['processing_status'] = 'completed';
                $dataToInsert['processing_result'] = $summary;
                $dataToInsert['processed_at'] = now();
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

                $calcSummary = $summary['summary'] ?? [];

                $successOutlets[] = [
                    'shop_id' => $shopId,
                    'shop_nama' => $shopNama,
                    'shop_kode' => $shopKode,
                    'period' => $period,
                    'period_label' => $this->formatPeriodLabel($period),
                    'record_id' => $bef->id,
                    'original_filename' => $outletOriginalFilename,
                    'matched_sheets' => $result['matched_sheets'] ?? [],
                    'source_files' => $result['source_files'] ?? [$outletOriginalFilename],
                    'ringkasan' => [
                        'total_liter' => $calcSummary['total_liter_terjual'] ?? 0,
                        'laba_kotor' => $calcSummary['total_laba_kotor_rp'] ?? 0,
                        'total_biaya' => $calcSummary['total_biaya_operasional_rp'] ?? 0,
                        'laba_bersih' => $calcSummary['laba_operasional_bersih_rp'] ?? 0,
                        'segments_count' => count($summary['segments'] ?? []),
                        'days_count' => $calcSummary['total_hari_aktif'] ?? 0,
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
     * Endpoint kompatibilitas antrean upload v2; mode murni arsip backdate tidak mengubah tabel operasional.
     */
    public function recalculateBalances(Request $request)
    {
        $validated = $request->validate([
            'shop_ids'   => 'required|array|min:1',
            'shop_ids.*' => 'integer|exists:shops,id',
        ]);

        return response()->json([
            'success'      => true,
            'mode'         => 'pure_archive',
            'shop_ids'     => array_values(array_unique(array_map('intval', $validated['shop_ids']))),
            'recalculated' => count($validated['shop_ids']),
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
     * Download laporan PDF Backdate mandiri (di luar template 4 halaman Laporan Bulanan).
     */
    public function downloadPdf(BackdateExcelFile $backdateExcelFile)
    {
        $this->authorizeShopAccess($backdateExcelFile->shop_id);
        $backdateExcelFile->load('shop');

        $shop = $backdateExcelFile->shop;
        $period = $backdateExcelFile->bulan_tahun;
        $summary = $backdateExcelFile->processing_result;

        if (empty($summary) || ($summary['engine'] ?? null) !== 'standalone_v1') {
            $fullPath = $this->resolvePhysicalPath($backdateExcelFile->file_path);
            if (file_exists($fullPath) && is_file($fullPath)) {
                $summary = BackdateRawExtractorService::extractAndCalculateFromFile(
                    $fullPath,
                    $shop,
                    $period,
                    $backdateExcelFile->original_filename
                );

                $backdateExcelFile->update([
                    'processing_result' => $summary,
                    'processing_status' => 'completed',
                    'processed_at' => now(),
                ]);
            }
        }

        if (empty($summary)) {
            return redirect()->back()->with('error', 'Data laporan belum tersedia. Silakan upload ulang atau hitung ulang berkas.');
        }

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.backdate_report', compact('shop', 'period', 'summary', 'backdateExcelFile'))
            ->setPaper('a4', 'portrait');

        $shopSlug = \Illuminate\Support\Str::slug($shop->nama ?? 'pertashop');
        $dateSlug = \Illuminate\Support\Str::slug($period);
        $filename = "Laporan_Backdate_{$shopSlug}_{$dateSlug}.pdf";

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

    public function templateContext(Request $request)
    {
        $request->validate([
            'shop_id' => 'required|exists:shops,id',
            'bulan_tahun' => 'required|string|max:7',
            'edit_file_id' => 'nullable|integer',
        ]);

        $shop = Shop::findOrFail($request->input('shop_id'));
        $this->authorizeShopAccess($shop->id);

        $context = BackdateGridTemplateService::getTemplateContext(
            $shop,
            (string) $request->input('bulan_tahun'),
            $request->filled('edit_file_id') ? (int) $request->input('edit_file_id') : null
        );

        return response()->json($context);
    }

    public function saveGrid(Request $request)
    {
        $validated = $request->validate([
            'shop_id' => 'required|exists:shops,id',
            'bulan_tahun' => ['required', 'regex:/^\d{4}-\d{2}$/'],
            'edit_file_id' => 'nullable|integer',
            'skala' => 'nullable|numeric|min:0.1',
            'keterangan' => 'nullable|string|max:500',
            'opening' => 'required|array',
            'price_segments_input' => 'required|array|min:1',
            'rows' => 'required|array|min:1',
            'monthly' => 'nullable|array',
        ]);

        $shop = Shop::findOrFail($validated['shop_id']);
        $this->authorizeShopAccess($shop->id);

        $result = BackdateGridTemplateService::calculateFromGrid($validated, $shop);
        $period = $validated['bulan_tahun'];
        $filename = $result['meta']['source_filename'] ?? ("Template_Backdate_{$shop->id}_{$period}.xlsx");

        $record = null;
        if (!empty($validated['edit_file_id'])) {
            $record = BackdateExcelFile::where('id', $validated['edit_file_id'])
                ->where('shop_id', $shop->id)
                ->first();
        }
        if (!$record) {
            $record = BackdateExcelFile::where('shop_id', $shop->id)
                ->where('bulan_tahun', $period)
                ->latest('id')
                ->first();
        }

        $keepFilePath = ($record && !empty($record->file_path) && $record->file_path !== 'grid_template')
            ? $record->file_path
            : 'grid_template';

        $payload = [
            'shop_id' => $shop->id,
            'bulan_tahun' => $period,
            'original_filename' => $filename,
            'file_path' => $keepFilePath,
            'file_size' => strlen(json_encode($result)),
            'keterangan' => $validated['keterangan'] ?? 'Input via Template Grid Backdate',
            'user_id' => Auth::id(),
            'processing_status' => 'completed',
            'processing_result' => $result,
            'error_message' => null,
            'processed_at' => now(),
        ];

        if ($record) {
            $record->update($payload);
        } else {
            $record = BackdateExcelFile::create($payload);
        }

        return response()->json([
            'status' => 'ok',
            'id' => $record->id,
            'message' => "Arsip Backdate {$shop->nama} ({$result['meta']['period_label']}) berhasil disimpan.",
            'show_url' => route('backdate-excel-files.show', $record->id),
            'pdf_url' => route('backdate-excel-files.download-pdf', $record->id),
            'excel_url' => route('backdate-excel-files.download', $record->id),
            'summary' => $result['summary'],
            'profit_sharing' => $result['profit_sharing'],
            'modal_kerja' => $result['modal_kerja'],
        ]);
    }

    public function downloadTemplate(Request $request)
    {
        $request->validate([
            'shop_id' => 'required|exists:shops,id',
            'bulan_tahun' => ['required', 'regex:/^\d{4}-\d{2}$/'],
        ]);

        $shop = Shop::findOrFail($request->input('shop_id'));
        $this->authorizeShopAccess($shop->id);

        $period = (string) $request->input('bulan_tahun');
        $context = BackdateGridTemplateService::getTemplateContext($shop, $period);
        $spreadsheet = BackdateGridTemplateService::generateTemplateSpreadsheet($shop, $period, $context);

        $slug = \Illuminate\Support\Str::slug($shop->nama);
        $filename = "Template_Input_Backdate_{$slug}_{$period}.xlsx";
        $tempPath = storage_path('app/temp/' . $filename);
        if (!is_dir(dirname($tempPath))) {
            mkdir(dirname($tempPath), 0775, true);
        }

        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
        $writer->save($tempPath);

        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        return response()->download($tempPath, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'max-age=0',
        ])->deleteFileAfterSend(true);
    }

    public function importTemplate(Request $request)
    {
        $request->validate([
            'shop_id' => 'required|exists:shops,id',
            'bulan_tahun' => ['required', 'regex:/^\d{4}-\d{2}$/'],
            'template_file' => 'required|file|mimes:xlsx,xls|max:10240',
        ]);

        $shop = Shop::findOrFail($request->input('shop_id'));
        $this->authorizeShopAccess($shop->id);

        $file = $request->file('template_file');
        $parsed = BackdateGridTemplateService::parseUploadedTemplate(
            $file->getRealPath(),
            $shop,
            (string) $request->input('bulan_tahun')
        );

        return response()->json([
            'status' => 'ok',
            'grid_input' => $parsed,
            'row_count' => count($parsed['rows'] ?? []),
        ]);
    }

    public function archiveData(Request $request)
    {
        $shops = $this->getAccessibleShops();
        $allowedIds = $shops->pluck('id')->map(fn($id) => (int) $id)->toArray();

        $query = BackdateExcelFile::with('shop')
            ->whereIn('shop_id', $allowedIds)
            ->orderBy('bulan_tahun', 'desc')
            ->orderBy('id', 'desc');

        $shopId = $request->input('shop_id');
        if ($shopId && in_array((int) $shopId, $allowedIds, true)) {
            $query->where('shop_id', (int) $shopId);
        }

        $year = $request->input('year');
        if ($year && preg_match('/^\d{4}$/', (string) $year)) {
            $query->where('bulan_tahun', 'like', $year . '%');
        }

        $years = BackdateExcelFile::whereIn('shop_id', $allowedIds)
            ->pluck('bulan_tahun')
            ->map(function ($bt) {
                return preg_match('/^(\d{4})/', (string) $bt, $m) ? $m[1] : null;
            })
            ->filter()
            ->unique()
            ->sortDesc()
            ->values()
            ->all();

        $files = $query->get();

        $items = $files->map(function (BackdateExcelFile $file) {
            $res = is_array($file->processing_result) ? $file->processing_result : [];
            $sum = $res['summary'] ?? [];
            $ps = $res['profit_sharing'] ?? [];
            $mk = $res['modal_kerja'] ?? [];
            $labaBersih = floatval($sum['laba_operasional_bersih_rp'] ?? 0);
            $alokasiModal = isset($ps['alokasi_modal_rp'])
                ? floatval($ps['alokasi_modal_rp'])
                : ($labaBersih > 0 ? round($labaBersih * 0.10, 0) : 0.0);
            $saldoDibagi = isset($ps['saldo_laba_dibagi_rp'])
                ? floatval($ps['saldo_laba_dibagi_rp'])
                : ($labaBersih > 0 ? round($labaBersih - $alokasiModal, 0) : 0.0);

            if (empty($ps)) {
                $ps = [
                    'laba_bersih_rp' => $labaBersih,
                    'alokasi_modal_persen' => 10,
                    'alokasi_modal_rp' => $alokasiModal,
                    'saldo_laba_dibagi_rp' => $saldoDibagi,
                    'investors' => [],
                ];
            }

            return [
                'id' => $file->id,
                'shop_id' => $file->shop_id,
                'shop_nama' => $file->shop?->nama ?? '-',
                'shop_kode' => $file->shop?->kode ?? '-',
                'bulan_tahun' => $file->bulan_tahun,
                'periode_label' => $file->formatted_period,
                'formatted_period' => $file->formatted_period,
                'original_filename' => $file->original_filename,
                'source_type' => ($res['source_type'] ?? null) === 'grid_template' ? 'grid_template' : 'excel_upload',
                'penjualan_liter' => floatval($sum['total_penjualan_liter'] ?? $sum['total_liter_terjual'] ?? 0),
                'omset_rp' => floatval($sum['total_omset_rp'] ?? 0),
                'losses_gain_liter' => floatval($sum['total_losses_gain_liter'] ?? 0),
                'losses_gain_rp' => floatval($sum['total_losses_gain_rp'] ?? 0),
                'laba_kotor_rp' => floatval($sum['total_laba_kotor_rp'] ?? 0),
                'total_biaya_rp' => floatval($sum['total_biaya_operasional_rp'] ?? 0),
                'laba_bersih_rp' => $labaBersih,
                'alokasi_modal_rp' => $alokasiModal,
                'saldo_dibagi_rp' => $saldoDibagi,
                'total_setoran_rp' => floatval($sum['total_setoran_rp'] ?? $sum['total_disetorkan_rp'] ?? 0),
                'saldo_awal_modal_rp' => floatval($mk['saldo_awal_modal_rp'] ?? 0),
                'penambahan_modal_rp' => floatval($mk['penambahan_modal_bersih_rp'] ?? $alokasiModal),
                'saldo_akhir_modal_rp' => floatval($mk['saldo_akhir_modal_rp'] ?? 0),
                'sisa_do_maos_kl' => floatval($mk['sisa_do_maos_kl'] ?? $sum['sisa_do_maos_kl'] ?? 0),
                'investors' => $ps['investors'] ?? [],
                'summary' => $sum,
                'profit_sharing' => $ps,
                'modal_kerja' => $mk,
                'show_url' => route('backdate-excel-files.show', $file->id),
                'pdf_url' => route('backdate-excel-files.download-pdf', $file->id),
                'excel_url' => route('backdate-excel-files.download', $file->id),
                'edit_grid_url' => route('backdate-excel-files.index', [
                    'tab' => 'grid',
                    'shop_id' => $file->shop_id,
                    'bulan_tahun' => $file->bulan_tahun,
                    'edit_file_id' => $file->id,
                ]),
            ];
        })->values();

        return response()->json([
            'items' => $items,
            'years' => $years,
            'count' => $items->count(),
        ]);
    }

    /**
     * Read-only 4-sheet viewer endpoint for Investor Dashboard (plus admin/super-admin preview).
     */
    public function investorReport(Request $request)
    {
        $shops = $this->getAccessibleShops();
        $allowedIds = $shops->pluck('id')->map(fn($id) => (int) $id)->toArray();

        $shopId = (int) ($request->input('shop_id') ?: ($allowedIds[0] ?? 0));
        if ($shopId <= 0 || !in_array($shopId, $allowedIds, true)) {
            return response()->json([
                'found' => false,
                'periods' => [],
                'selected_period' => null,
                'html' => '',
            ]);
        }

        $this->authorizeShopAccess($shopId);

        $allForShop = BackdateExcelFile::with('shop')
            ->where('shop_id', $shopId)
            ->orderBy('bulan_tahun', 'desc')
            ->orderBy('id', 'desc')
            ->get();

        $periods = $allForShop->map(fn($f) => [
            'bulan_tahun' => $f->bulan_tahun,
            'label' => $f->formatted_period,
        ])->unique('bulan_tahun')->values()->all();

        $requestedPeriod = trim((string) $request->input('bulan_tahun', ''));
        $file = $requestedPeriod !== ''
            ? $allForShop->firstWhere('bulan_tahun', $requestedPeriod)
            : $allForShop->first();

        if (!$file) {
            return response()->json([
                'found' => false,
                'periods' => $periods,
                'selected_period' => $requestedPeriod ?: null,
                'html' => '',
            ]);
        }

        $summary = $file->processing_result;
        if (empty($summary) || ($summary['engine'] ?? null) !== 'standalone_v1') {
            $fullPath = $this->resolvePhysicalPath($file->file_path);
            if (file_exists($fullPath) && is_file($fullPath)) {
                $summary = BackdateRawExtractorService::extractAndCalculateFromFile(
                    $fullPath,
                    $file->shop,
                    $file->bulan_tahun,
                    $file->original_filename
                );
            }
        }

        $html = view('backdate_excel.partials.four_sheets_readonly', [
            'backdateExcelFile' => $file,
            'summary' => is_array($summary) ? $summary : [],
            'viewerUid' => 'inv-viewer-' . $file->id,
        ])->render();

        return response()->json([
            'found' => true,
            'periods' => $periods,
            'selected_period' => $file->bulan_tahun,
            'period_label' => $file->formatted_period,
            'shop_nama' => $file->shop?->nama ?? '-',
            'pdf_url' => route('backdate-excel-files.download-pdf', $file->id),
            'show_url' => route('backdate-excel-files.show', $file->id),
            'html' => $html,
        ]);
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
            $shopIds = $this->getAdminShopIds();
            return !empty($shopIds) ? Shop::whereIn('id', $shopIds)->get() : collect();
        } elseif ($user->role === 'investor') {
            return $user->investor?->shops ?? collect();
        }
        return Shop::all();
    }

    private function authorizeShopAccess($shopId)
    {
        $user = Auth::user();
        if ($user->role === 'admin' && !in_array((int) $shopId, $this->getAdminShopIds(), true)) {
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
