<?php

namespace App\Http\Controllers;

use App\Models\DailyReport;
use App\Models\PayrollPeriod;
use App\Models\PayrollSystem;
use App\Models\PeriodLock;
use App\Models\Shop;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class PayrollSystemController extends Controller
{
    /**
     * Halaman utama Sistem Penggajian — 4 tab.
     * Tab 1: Pengaturan Gaji
     * Tab 2: Proses Gaji Bulanan
     * Tab 3: Kunci & Setujui
     * Tab 4: Perbandingan Toko (super-admin & investor only)
     */
    public function index(Request $request)
    {
        self::ensurePayrollSchema();
        $user  = Auth::user();
        $shops = $this->getRoleScopedShops();

        // Mode khusus Investor: Tampilan Read-Only Beban Penggajian & Terbatas ke Outlet Milik Sendiri
        if ($user->role === 'investor') {
            return $this->investorIndex($request, $shops);
        }

        // Toko & periode yang dipilih
        $selectedShopId = $request->input('shop_id', $shops->first()?->id);
        $selectedMonth  = $request->input('year_month', now()->format('Y-m'));
        $selectedTahun  = $request->input('tahun', now()->year);
        $selectedBulan  = (int) now()->month;

        // Ekstrak tahun & bulan dari year_month
        [$ymYear, $ymMonth] = array_map('intval', explode('-', $selectedMonth));

        // ─── TAB 1: Pengaturan Gaji ────────────────────────────────────────────
        // Ambil semua sistem penggajian (filter per toko jika admin)
        $payrollSystemsQuery = PayrollSystem::with('shop')->latest();
        if ($user->role === 'admin') {
            $adminShopIds = $this->getAdminShopIds();
            $payrollSystemsQuery->whereIn('shop_id', !empty($adminShopIds) ? $adminShopIds : [-1]);
            if ($request->filled('shop_id')) {
                $this->ensureAdminOwnsShop((int) $request->shop_id);
                $payrollSystemsQuery->where('shop_id', (int) $request->shop_id);
            }
        } elseif ($request->filled('shop_id')) {
            $payrollSystemsQuery->where('shop_id', $request->shop_id);
        }
        $payrollSystems = $payrollSystemsQuery->get();

        // Sistem aktif untuk toko yang dipilih (untuk form edit ringkas di Tab 1)
        $activePayrollSystem = PayrollSystem::where('shop_id', $selectedShopId)
            ->where('aktif', true)
            ->latest()
            ->first();

        // ─── TAB 2: Proses Gaji Bulanan ────────────────────────────────────────
        $periods = Schema::hasTable('payroll_periods')
            ? PayrollPeriod::with(['shop', 'payrollSystem', 'details.operator.user', 'generatedBy'])
                ->where('shop_id', $selectedShopId)
                ->where('tahun', $selectedTahun)
                ->orderByDesc('bulan')
                ->get()
            : collect();

        $availableYears  = range(now()->year, now()->year - 3);
        $periodStatusMap = $periods->pluck('status', 'bulan');

        // ─── TAB 3: Kunci & Setujui ────────────────────────────────────────────
        $hasPeriodLocks = Schema::hasTable('period_locks');
        $isLocked       = ($hasPeriodLocks && $selectedShopId) ? PeriodLock::isLocked((int) $selectedShopId, $selectedMonth) : false;
        $periodLockObj  = ($hasPeriodLocks && $selectedShopId)
            ? PeriodLock::where('shop_id', $selectedShopId)
                ->where('year_month', $selectedMonth)
                ->with('locker')
                ->first()
            : null;

        // Hitung jumlah hari di bulan tersebut
        $jumlahHariBulan = Carbon::createFromDate($ymYear, $ymMonth, 1)->daysInMonth;

        // Hitung laporan harian yang sudah masuk
        $jumlahLaporanMasuk = DailyReport::where('shop_id', $selectedShopId)
            ->whereYear('created_at', $ymYear)
            ->whereMonth('created_at', $ymMonth)
            ->count();

        // Cek apakah semua laporan sudah diverifikasi (tidak ada yang masih DRAFT)
        $laporanBelumVerifikasi = DailyReport::where('shop_id', $selectedShopId)
            ->whereYear('created_at', $ymYear)
            ->whereMonth('created_at', $ymMonth)
            ->where(function ($q) {
                $q->whereNull('status_lifecycle')
                    ->orWhere('status_lifecycle', 'draft')
                    ->orWhere('status_lifecycle', 'imported');
            })
            ->count();

        $semuaLaporanTerverifikasi = ($jumlahLaporanMasuk > 0) && ($laporanBelumVerifikasi === 0);

        $shopOperators = $selectedShopId
            ? \App\Models\Operator::with('user')->where('shop_id', $selectedShopId)->get()
            : collect();

        // ─── TAB 4: Perbandingan Toko (super-admin only) ────────────
        $benchmarkMonth   = $request->input('benchmark_month', now()->format('Y-m'));
        $benchmarks       = collect();
        $canViewBenchmark = in_array($user->role, ['super-admin', 'super_admin']);

        if ($canViewBenchmark) {
            try {
                [$bYear, $bMonth] = array_map('intval', explode('-', $benchmarkMonth));
                $benchmarks = $this->buildShopBenchmarks(Shop::all(), $bYear, $bMonth);
            } catch (\Throwable $e) {
                Log::error('Gagal memuat benchmark toko di payroll-systems: ' . $e->getMessage());
                $benchmarks = collect();
            }
        }

        return view('payroll_systems.index', compact(
            'shops',
            'selectedShopId',
            'selectedMonth',
            'selectedTahun',
            // Tab 1
            'payrollSystems',
            'activePayrollSystem',
            'shopOperators',
            // Tab 2
            'periods',
            'availableYears',
            'periodStatusMap',
            // Tab 3
            'isLocked',
            'periodLockObj',
            'jumlahHariBulan',
            'jumlahLaporanMasuk',
            'semuaLaporanTerverifikasi',
            // Tab 4
            'canViewBenchmark',
            'benchmarks',
            'benchmarkMonth'
        ));
    }

    /**
     * Tampilan Khusus Role Investor:
     * - Mode Read-Only (Rekap Beban Penggajian Final)
     * - Tidak ada tombol hitung, edit rumus, atau kunci periode
     * - Hanya menampilkan outlet yang dimiliki investor
     * - Menampilkan data final saja: Nama Operator, Total Jam Kerja/Kehadiran, Total Nominal Gaji, Status Pembayaran
     * - Tab Perbandingan Outlet difilter hanya ke outlet milik investor tersebut
     */
    private function investorIndex(Request $request, $shops)
    {
        $investorShopIds = $shops->pluck('id')->toArray();
        $selectedShopId  = $request->input('shop_id', $shops->first()?->id);

        // Validasi keamanan: cegah investor memilih outlet di luar kepemilikan via parameter URL
        if (!in_array($selectedShopId, $investorShopIds)) {
            $selectedShopId = reset($investorShopIds) ?: null;
        }

        $selectedTahun  = (int) $request->input('tahun', now()->year);
        $selectedBulan  = $request->input('bulan', 'all');
        $availableYears = range(now()->year, now()->year - 3);

        // Sajikan data final saja: riwayat penggajian yang sudah disetujui & dikunci Super Admin
        $periodsQuery = PayrollPeriod::with([
                'shop',
                'payrollSystem',
                'details.operator.user',
                'generatedBy',
                'approver'
            ])
            ->where('shop_id', $selectedShopId)
            ->where('tahun', $selectedTahun)
            ->where('status', 'final')
            ->orderByDesc('bulan');

        if ($selectedBulan !== 'all' && is_numeric($selectedBulan)) {
            $periodsQuery->where('bulan', (int) $selectedBulan);
        }

        $periods = $periodsQuery->get();

        // Cek apakah ada draft periode untuk bulan ini yang belum difinalisasi Super Admin
        $hasPendingDraft = false;
        if ($selectedBulan !== 'all' && is_numeric($selectedBulan)) {
            $hasPendingDraft = PayrollPeriod::where('shop_id', $selectedShopId)
                ->where('tahun', $selectedTahun)
                ->where('bulan', (int) $selectedBulan)
                ->where('status', '!=', 'final')
                ->exists();
        }

        // Kalkulasi Agregat Finansial Rekap Gaji
        $totalBebanGaji = $periods->sum(function ($p) {
            return $p->details->sum(fn($d) => $d->hitungTHP());
        });

        $totalOperatorTergaji = $periods->flatMap->details->pluck('operator_id')->unique()->count();
        $totalHariKerja       = $periods->flatMap->details->sum('total_hari_kerja');

        // Tab 2 (Investor): Perbandingan Antar Outlet (HANYA outlet kepemilikan investor)
        $benchmarkMonth = $request->input('benchmark_month', now()->format('Y-m'));
        [$bYear, $bMonth] = array_map('intval', explode('-', $benchmarkMonth));

        $benchmarks = $this->buildShopBenchmarks($shops, $bYear, $bMonth, true);

        $selectedShop = $shops->firstWhere('id', $selectedShopId);

        $viewName = 'payroll_systems.investor_index';

        return view($viewName, compact(
            'shops',
            'selectedShop',
            'selectedShopId',
            'selectedTahun',
            'selectedBulan',
            'availableYears',
            'periods',
            'hasPendingDraft',
            'totalBebanGaji',
            'totalOperatorTergaji',
            'totalHariKerja',
            'benchmarks',
            'benchmarkMonth'
        ));
    }

    public function create()
    {
        self::ensurePayrollSchema();
        $shops = $this->getRoleScopedShops();
        return view('payroll_systems.create', compact('shops'));
    }

    public function store(Request $request)
    {
        self::ensurePayrollSchema();
        $data = $this->validateAndNormalizePayrollInput($request);
        $system = PayrollSystem::create($data);
        $system->deactivateSiblings();

        if ($request->has('pakai_shift')) {
            Shop::where('id', $system->shop_id)->update(['is_shift_based' => $request->boolean('pakai_shift')]);
        }

        return redirect()->route('payroll-systems.index')
            ->with('success', 'Pengaturan gaji berhasil ditambahkan.');
    }

    public function show(PayrollSystem $payrollSystem)
    {
        return redirect()->route('payroll-systems.edit', $payrollSystem->id);
    }

    public function edit(PayrollSystem $payrollSystem)
    {
        self::ensurePayrollSchema();
        $shops = $this->getRoleScopedShops();
        return view('payroll_systems.edit', compact('payrollSystem', 'shops'));
    }

    public function update(Request $request, PayrollSystem $payrollSystem)
    {
        self::ensurePayrollSchema();
        $data = $this->validateAndNormalizePayrollInput($request);
        $payrollSystem->update($data);
        $payrollSystem->deactivateSiblings();

        if ($request->has('pakai_shift')) {
            Shop::where('id', $payrollSystem->shop_id)->update(['is_shift_based' => $request->boolean('pakai_shift')]);
        }

        return redirect()->route('payroll-systems.index')
            ->with('success', 'Pengaturan gaji berhasil diperbarui.');
    }

    public function destroy(PayrollSystem $payrollSystem)
    {
        // Soft-delete: nonaktifkan saja, jangan hapus (bisa jadi referensi histori)
        $payrollSystem->update(['aktif' => false]);
        return response()->json(['message' => 'Pengaturan gaji dinonaktifkan.']);
    }

    /**
     * AJAX endpoint: ambil daftar sistem penggajian aktif per toko.
     * Dipakai di form Assign Operator untuk filter dropdown.
     */
    public function byShop(Shop $shop)
    {
        self::ensurePayrollSchema();
        $systems = PayrollSystem::where('shop_id', $shop->id)
            ->where('aktif', true)
            ->get(['id', 'nama_sistem', 'tipe_skema']);

        return response()->json($systems);
    }

    /**
     * AJAX endpoint: rekomendasi parameter dan skema default per cabang.
     */
    public function defaultsByShop(Shop $shop)
    {
        self::ensurePayrollSchema();
        $active = PayrollSystem::where('shop_id', $shop->id)->where('aktif', true)->latest()->first();

        if ($active) {
            return response()->json([
                'tipe_skema'              => $active->tipe_skema,
                'ada_gaji_pokok'          => (bool) $active->ada_gaji_pokok,
                'nominal_gaji_pokok'      => (float) ($active->nominal_gaji_pokok ?? 0),
                'ada_rate_per_liter'      => (bool) $active->ada_rate_per_liter,
                'rate_per_liter'          => (float) ($active->rate_per_liter ?? 0),
                'metode_split'            => $active->metode_split,
                'rate_transport_per_hari' => (float) ($active->rate_transport_per_hari ?? 0),
                'potongan_per_hari_alpha' => (float) ($active->potongan_per_hari_alpha ?? 0),
                'metode_potongan_alpha'   => $active->metode_potongan_alpha ?? 'nominal_tetap',
                'jatah_libur'             => (int) ($active->jatah_libur ?? 4),
                'standar_hari_kerja'      => $active->hitungHariKerjaEfektif((int) now()->year, (int) now()->month),
                'is_shift_based'          => $shop->isShiftBased(),
            ]);
        }

        return response()->json(array_merge($shop->getDefaultPayrollNominals(), [
            'is_shift_based' => $shop->isShiftBased(),
        ]));
    }


    /**
     * Validasi dan normalisasi input pengaturan sistem penggajian untuk store & update.
     */
    private function validateAndNormalizePayrollInput(Request $request): array
    {
        $validated = $request->validate([
            'shop_id'                 => 'required|exists:shops,id',
            'nama_sistem'             => 'required|string|max:255',
            'tipe_skema'              => 'required|in:komisi_murni,gaji_pokok_murni,hibrid',
            'rate_per_liter'          => 'nullable|numeric|min:0',
            'nominal_gaji_pokok'      => 'nullable|numeric|min:0',
            'rate_transport_per_hari' => 'nullable|numeric|min:0',
            'potongan_per_hari_alpha' => 'nullable|numeric|min:0',
            'metode_potongan_alpha'   => 'required|in:nominal_tetap,prorata_gaji_pokok',
            'perlakuan_losses_gain'   => 'required|in:losses_only,losses_dan_gain,abaikan_losses_gain',
            'metode_split'            => 'required|in:per_hari_penuh,proporsional_jam_kerja,flat_bulanan_prorata_hari',
            'standar_hari_kerja'      => 'nullable|integer|min:1|max:31',
            'jatah_libur'             => 'nullable|integer|min:0|max:15',
            'aktif'                   => 'boolean',
        ]);

        $validated['aktif']                   = $request->boolean('aktif', true);
        $validated['potongan_per_hari_alpha'] = $validated['potongan_per_hari_alpha'] ?? 0;
        $validated['rate_transport_per_hari'] = $validated['rate_transport_per_hari'] ?? 0;
        $validated['jatah_libur']             = $validated['jatah_libur'] ?? 4;
        $validated['standar_hari_kerja']      = $validated['standar_hari_kerja']
            ?? PayrollSystem::hitungHariKerjaUntukBulan((int) now()->year, (int) now()->month, (int) $validated['jatah_libur']);

        return PayrollSystem::normalizeSchemeFields($validated);
    }

    /**
     * Hitung benchmark performa antar outlet dalam satu batch query (tanpa N+1).
     */
    private function buildShopBenchmarks($shops, int $year, int $month, bool $includePayroll = false)
    {
        $shopIds = $shops->pluck('id')->all();
        if (empty($shopIds)) {
            return collect();
        }

        $reportsByShop = DailyReport::whereIn('shop_id', $shopIds)
            ->whereYear('created_at', $year)
            ->whereMonth('created_at', $month)
            ->get()
            ->groupBy('shop_id');

        $payrollByShop = $includePayroll
            ? PayrollPeriod::whereIn('shop_id', $shopIds)
                ->where('tahun', $year)
                ->where('bulan', $month)
                ->where('status', 'final')
                ->with('details')
                ->get()
                ->keyBy('shop_id')
            : collect();

        return $shops->map(function ($shop) use ($reportsByShop, $payrollByShop, $includePayroll) {
            $reports = $reportsByShop->get($shop->id, collect());

            $row = [
                'shop_id'      => $shop->id,
                'nama'         => $shop->nama,
                'total_volume' => $reports->sum('volume_penjualan_teoritis'),
                'total_rupiah' => $reports->sum('rupiah_penjualan'),
                'total_cost'   => $reports->sum('total_spendings'),
                'total_profit' => $reports->sum('pendapatan'),
                'total_losses' => $reports->sum('losses_gain'),
            ];

            if ($includePayroll) {
                $payrollFinal      = $payrollByShop->get($shop->id);
                $row['total_gaji'] = $payrollFinal ? $payrollFinal->details->sum(fn($d) => $d->hitungTHP()) : 0;
            }

            return $row;
        })->sortByDesc('total_volume')->values();
    }

    /**
     * Self-healing schema untuk tabel payroll_systems, payroll_details, dan payroll_periods
     * agar kompatibel di hosting cPanel tanpa akses SSH saat migrasi tertinggal.
     */
    public static function ensurePayrollSchema(): void
    {
        static $checked = false;
        if ($checked) {
            return;
        }
        $checked = true;

        try {
            ShopController::ensureShopSchema();
            $driver = DB::getDriverName();

            if (Schema::hasTable('payroll_systems')) {
                $existingCols   = array_flip(Schema::getColumnListing('payroll_systems'));
                $neededCols     = ['ada_rate_per_liter', 'tipe_skema', 'standar_hari_kerja', 'jatah_libur', 'rate_transport_per_hari', 'metode_potongan_alpha'];
                $addedTipeSkema = !isset($existingCols['tipe_skema']);

                if (count(array_diff($neededCols, array_keys($existingCols))) > 0) {
                    Schema::table('payroll_systems', function ($table) use ($existingCols) {
                        if (!isset($existingCols['ada_rate_per_liter'])) {
                            $table->boolean('ada_rate_per_liter')->default(true)->after('nama_sistem');
                        }
                        if (!isset($existingCols['tipe_skema'])) {
                            $table->string('tipe_skema', 30)->default('komisi_murni')->after('nama_sistem');
                        }
                        if (!isset($existingCols['standar_hari_kerja'])) {
                            $table->unsignedInteger('standar_hari_kerja')->default(26)->after('metode_split');
                        }
                        if (!isset($existingCols['jatah_libur'])) {
                            $table->unsignedTinyInteger('jatah_libur')->default(4)->after('standar_hari_kerja');
                        }
                        if (!isset($existingCols['rate_transport_per_hari'])) {
                            $table->decimal('rate_transport_per_hari', 10, 2)->default(0)->after('standar_hari_kerja');
                        }
                        if (!isset($existingCols['metode_potongan_alpha'])) {
                            $table->string('metode_potongan_alpha', 30)->default('nominal_tetap')->after('rate_transport_per_hari');
                        }
                    });
                }

                // Pastikan metode_split menerima nilai 'flat_bulanan_prorata_hari' (sebelumnya ENUM)
                if ($driver === 'mysql') {
                    try {
                        $dbName = DB::connection()->getDatabaseName();
                        $col = DB::selectOne(
                            "SELECT DATA_TYPE, CHARACTER_MAXIMUM_LENGTH FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = 'payroll_systems' AND COLUMN_NAME = 'metode_split'",
                            [$dbName]
                        );
                        $dataType = strtolower((string) ($col->DATA_TYPE ?? $col->data_type ?? ''));
                        $maxLen   = (int) ($col->CHARACTER_MAXIMUM_LENGTH ?? $col->character_maximum_length ?? 0);
                        if ($col && ($dataType !== 'varchar' || $maxLen < 50)) {
                            DB::statement("ALTER TABLE `payroll_systems` MODIFY `metode_split` VARCHAR(50) NOT NULL DEFAULT 'per_hari_penuh'");
                        }
                    } catch (\Throwable $e) {
                        Log::warning('Gagal ubah tipe metode_split payroll_systems: ' . $e->getMessage());
                    }
                }

                if ($addedTipeSkema) {
                    try {
                        DB::table('payroll_systems')->where('ada_gaji_pokok', true)->where('ada_rate_per_liter', true)->update(['tipe_skema' => 'hibrid']);
                        DB::table('payroll_systems')->where('ada_gaji_pokok', true)->where('ada_rate_per_liter', false)->update(['tipe_skema' => 'gaji_pokok_murni']);
                        DB::table('payroll_systems')->where('ada_gaji_pokok', false)->where('ada_rate_per_liter', true)->update(['tipe_skema' => 'komisi_murni']);
                    } catch (\Throwable $e) {
                        Log::warning('Gagal sinkronisasi tipe_skema: ' . $e->getMessage());
                    }
                }
            }

            if (Schema::hasTable('payroll_details')) {
                $detailCols       = array_flip(Schema::getColumnListing('payroll_details'));
                $neededDetailCols = ['thr', 'uang_transport', 'kurang_setoran', 'sisa_kurang_bayar'];

                if (count(array_diff($neededDetailCols, array_keys($detailCols))) > 0) {
                    Schema::table('payroll_details', function ($table) use ($detailCols) {
                        if (!isset($detailCols['thr'])) {
                            $table->decimal('thr', 12, 2)->default(0)->after('bonus');
                        }
                        if (!isset($detailCols['uang_transport'])) {
                            $table->decimal('uang_transport', 12, 2)->default(0)->after('thr');
                        }
                        if (!isset($detailCols['kurang_setoran'])) {
                            $table->decimal('kurang_setoran', 12, 2)->default(0)->after('potongan_tidak_masuk');
                        }
                        if (!isset($detailCols['sisa_kurang_bayar'])) {
                            $table->decimal('sisa_kurang_bayar', 12, 2)->default(0)->after('take_home_pay');
                        }
                    });
                }
            }

            if (!Schema::hasTable('payroll_detail_items')) {
                Schema::create('payroll_detail_items', function ($table) {
                    $table->id();
                    $table->foreignId('payroll_detail_id')->constrained('payroll_details')->onDelete('cascade');
                    $table->enum('tipe', ['tambahan', 'potongan']);
                    $table->string('nama_item');
                    $table->decimal('jumlah', 12, 2)->default(0);
                    $table->text('keterangan')->nullable();
                    $table->timestamps();
                });
            }

            if (!Schema::hasTable('period_locks')) {
                Schema::create('period_locks', function ($table) {
                    $table->id();
                    $table->foreignId('shop_id')->constrained('shops')->onDelete('cascade');
                    $table->string('year_month', 7);
                    $table->boolean('is_locked')->default(true);
                    $table->unsignedBigInteger('locked_by')->nullable();
                    $table->timestamp('locked_at')->nullable();
                    $table->text('notes')->nullable();
                    $table->timestamps();
                });
            }

            if (Schema::hasTable('payroll_periods')) {
                $periodCols       = array_flip(Schema::getColumnListing('payroll_periods'));
                $neededPeriodCols = ['approval_status', 'rule_version_snapshot', 'approved_by', 'approved_at'];

                if (count(array_diff($neededPeriodCols, array_keys($periodCols))) > 0) {
                    Schema::table('payroll_periods', function ($table) use ($periodCols) {
                        if (!isset($periodCols['approval_status'])) {
                            $table->string('approval_status', 30)->default('draft')->after('status');
                        }
                        if (!isset($periodCols['rule_version_snapshot'])) {
                            $table->json('rule_version_snapshot')->nullable()->after('approval_status');
                        }
                        if (!isset($periodCols['approved_by'])) {
                            $table->unsignedBigInteger('approved_by')->nullable()->after('rule_version_snapshot');
                        }
                        if (!isset($periodCols['approved_at'])) {
                            $table->timestamp('approved_at')->nullable()->after('approved_by');
                        }
                    });
                }
            }
        } catch (\Throwable $e) {
            Log::error('Gagal ensurePayrollSchema: ' . $e->getMessage());
        }
    }

    /**
     * Toggle status aktif/nonaktif skema penggajian.
     */
    public function toggleActive(PayrollSystem $payrollSystem)
    {
        if (Auth::user()?->role === 'admin') {
            $this->ensureAdminOwnsShop((int) $payrollSystem->shop_id);
        }

        $payrollSystem->aktif = !$payrollSystem->aktif;
        $payrollSystem->save();

        return back()->with('success', 'Status sistem penggajian berhasil diperbarui.');
    }
}
