<?php

namespace App\Http\Controllers;

use App\Models\Shop;
use App\Models\Operator;
use App\Models\ShiftSchedule;
use App\Models\ShiftSwap;
use App\Models\AttendanceRecap;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class ShiftScheduleController extends Controller
{
    /**
     * Tampilkan daftar jadwal shift per toko per bulan.
     */
    public function create()
    {
        return redirect()->route('shift-schedules.index');
    }

    public function index(Request $request)
    {
        self::ensureShiftScheduleSchema();
        $shops = $this->getRoleScopedShops();

        $selectedShopId = $request->input('shop_id', $shops->first()?->id);
        if (in_array(Auth::user()->role, ['admin', 'investor']) && $shops->isNotEmpty() && !$shops->contains('id', $selectedShopId)) {
            $selectedShopId = $shops->first()->id;
        } elseif (Auth::user()->role === 'investor' && $shops->isEmpty()) {
            $selectedShopId = null;
        }
        $selectedMonth  = $request->input('bulan', Carbon::now()->format('Y-m'));

        $selectedShop = $selectedShopId ? ($shops->firstWhere('id', $selectedShopId) ?? Shop::find($selectedShopId)) : null;
        $isShift      = $selectedShop?->isShiftBased() ?? false;
        $shiftConfig  = $selectedShop?->getShiftConfig() ?? [];

        [$year, $month] = explode('-', $selectedMonth);

        // Ambil semua operator di toko yang dipilih
        $operators = Operator::with('user')
            ->where('shop_id', $selectedShopId)
            ->get();

        // Ambil semua jadwal bulan ini
        $schedules = ShiftSchedule::with(['operator.user', 'manualInputBy', 'swaps.operatorAsal.user', 'swaps.operatorPengganti.user'])
            ->where('shop_id', $selectedShopId)
            ->whereYear('tanggal', $year)
            ->whereMonth('tanggal', $month)
            ->get()
            ->groupBy(fn ($s) => $s->tanggal->format('Y-m-d'));

        // Rekap kehadiran per operator bulan ini
        $attendanceRecaps = AttendanceRecap::where('shop_id', $selectedShopId)
            ->where('bulan', $month)
            ->where('tahun', $year)
            ->with('operator.user')
            ->get()
            ->keyBy('operator_id');

        // Buat array hari dalam bulan
        $daysInMonth = Carbon::createFromDate($year, $month, 1)->daysInMonth;
        $days = collect(range(1, $daysInMonth))->map(fn ($d) => Carbon::createFromDate($year, $month, $d));

        // Peta cepat [operator_id][Y-m-d] => ShiftSchedule untuk Matriks Jadwal 1 Bulan
        $matrixMap = [];
        $presensiSubmissions = collect();
        foreach ($schedules as $dateStr => $dayList) {
            foreach ($dayList as $sch) {
                if (!isset($matrixMap[$sch->operator_id][$dateStr])) {
                    $matrixMap[$sch->operator_id][$dateStr] = $sch;
                }
                if ($sch->foto_bukti || $sch->presensi_status) {
                    $presensiSubmissions->push($sch);
                }
            }
        }
        $presensiSubmissions = $presensiSubmissions->sortByDesc('presensi_at')->values();

        $shiftTemplates = collect();
        if (\Illuminate\Support\Facades\Schema::hasTable('shift_templates')) {
            \App\Models\ShiftTemplate::ensureDefaults();
            $shiftTemplates = \App\Models\ShiftTemplate::forShop($selectedShopId)->orderBy('urutan')->orderBy('id')->get();
        }

        $isPayrollFinalLocked = $selectedShopId
            ? \App\Models\PayrollPeriod::isPeriodFinalized((int) $selectedShopId, (int) $year, (int) $month)
            : false;

        return view('shift_schedules.index', compact(
            'shops',
            'selectedShop',
            'isShift',
            'shiftConfig',
            'shiftTemplates',
            'operators',
            'schedules',
            'matrixMap',
            'presensiSubmissions',
            'attendanceRecaps',
            'days',
            'selectedShopId',
            'selectedMonth',
            'year',
            'month',
            'isPayrollFinalLocked',
        ));
    }

    /**
     * Simpan Matriks Jadwal 1 Bulan (P, S, L, X, T) sekaligus oleh Super Admin / Admin.
     */
    public function bulkMatrixStore(Request $request)
    {
        self::ensureShiftScheduleSchema();
        $this->abortIfInvestor('Investor hanya memiliki akses baca.');
        if (Auth::user()->role === 'operator') {
            abort(403, 'Hanya Super Admin atau Admin yang dapat mengatur jadwal bulanan.');
        }

        $validated = $request->validate([
            'shop_id' => 'required|exists:shops,id',
            'bulan' => ['required', 'regex:/^\d{4}-\d{2}$/'],
            'matrix' => 'required|array',
        ]);

        $shopId = (int) $validated['shop_id'];
        $isPayrollFinalOverride = $this->checkPayrollFinalLock($shopId, $validated['bulan'] . '-01', 'mengubah matriks jadwal shift');
        $savedCount = 0;

        foreach ($validated['matrix'] as $opId => $dates) {
            if (!is_array($dates)) {
                continue;
            }
            $operator = Operator::where('id', (int) $opId)->where('shop_id', $shopId)->first();
            if (!$operator) {
                continue;
            }

            foreach ($dates as $dateStr => $codeRaw) {
                if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $dateStr)) {
                    continue;
                }
                $code = strtoupper(trim((string) $codeRaw));

                $existing = ShiftSchedule::where('shop_id', $shopId)
                    ->where('operator_id', $operator->id)
                    ->whereDate('tanggal', $dateStr)
                    ->first();

                if ($code === '') {
                    if ($existing && !$existing->foto_bukti && !$existing->presensi_status) {
                        $existing->delete();
                    }
                    continue;
                }

                $meta = ShiftSchedule::metaForCode($code);
                if (!$meta) {
                    continue;
                }

                $durasiSnapshot = $meta['durasi_jam'] ?? (
                    ($meta['jam_mulai'] && $meta['jam_selesai'])
                        ? \App\Models\ShiftTemplate::calculateDurationHours($meta['jam_mulai'], $meta['jam_selesai'])
                        : null
                );

                if ($existing) {
                    $updateData = [
                        'shift_template_id'  => $meta['template_id'] ?? $existing->shift_template_id,
                        'kode_shift'         => $code,
                        'shift_ke'           => $meta['shift_ke'],
                        'jam_mulai'          => $meta['jam_mulai'],
                        'jam_selesai'        => $meta['jam_selesai'],
                        'durasi_jam'         => $durasiSnapshot,
                        'grace_period_menit' => (int) ($meta['grace_period_menit'] ?? $existing->grace_period_menit ?? 0),
                    ];
                    if (!$existing->presensi_status && !$existing->foto_bukti) {
                        $updateData['status'] = $meta['status'];
                    }
                    $existing->update($updateData);
                } else {
                    ShiftSchedule::create([
                        'shop_id'            => $shopId,
                        'shift_template_id'  => $meta['template_id'] ?? null,
                        'operator_id'        => $operator->id,
                        'tanggal'            => $dateStr,
                        'kode_shift'         => $code,
                        'shift_ke'           => $meta['shift_ke'],
                        'jam_mulai'          => $meta['jam_mulai'],
                        'jam_selesai'        => $meta['jam_selesai'],
                        'durasi_jam'         => $durasiSnapshot,
                        'grace_period_menit' => (int) ($meta['grace_period_menit'] ?? 0),
                        'status'             => $meta['status'],
                    ]);
                }
                $savedCount++;
            }
        }

        if ($isPayrollFinalOverride) {
            \App\Models\AuditLog::log(
                'PAYROLL_FINAL_OVERRIDE',
                ShiftSchedule::class,
                null,
                "Override Superadmin menyimpan Matriks Jadwal Shift bulan {$validated['bulan']} ({$savedCount} entri) pada periode Payroll Final.",
                null,
                null,
                $shopId
            );
        }

        return redirect()
            ->route('shift-schedules.index', ['shop_id' => $shopId, 'bulan' => $validated['bulan']])
            ->with('success', "Matriks jadwal 1 bulan berhasil disimpan ({$savedCount} entri jadwal) dan langsung tampil di halaman presensi operator.");
    }

    /**
     * Buat jadwal shift baru (single) atau pencatatan presensi harian non-shift.
     */
    public function store(Request $request)
    {
        $this->abortIfInvestor('Investor hanya memiliki akses lihat (read-only) pada jadwal shift.');
        self::ensureShiftScheduleSchema();
        $shop = Shop::findOrFail($request->input('shop_id'));
        $isPayrollFinalOverride = $this->checkPayrollFinalLock((int) $shop->id, $request->input('tanggal'), 'menambah/mengubah jadwal shift');
        $isShift = $shop->isShiftBased();
        $shiftConfig = $shop->getShiftConfig();

        if ($isShift) {
            // Cabang bershift (mendukung Master Shift dinamis / custom jam)
            $validated = $request->validate([
                'shop_id'           => 'required|exists:shops,id',
                'operator_id'       => 'required|exists:operators,id',
                'tanggal'           => 'required|date',
                'shift_template_id' => 'nullable|exists:shift_templates,id',
                'shift_ke'          => 'nullable|integer|min:1|max:20',
                'jam_mulai'         => 'nullable|date_format:H:i',
                'jam_selesai'       => 'nullable|date_format:H:i',
                'status'            => 'nullable|in:dijadwalkan,hadir,alpha,izin,sakit,libur,training',
                'keterangan'        => 'nullable|string|max:255',
            ]);

            $tpl = !empty($validated['shift_template_id'])
                ? \App\Models\ShiftTemplate::find($validated['shift_template_id'])
                : null;

            $shiftKe = (int) ($tpl?->shift_ke ?? $validated['shift_ke'] ?? 1);
            $configItem = $shiftConfig['shifts'][$shiftKe] ?? null;

            if (!$tpl && \Illuminate\Support\Facades\Schema::hasTable('shift_templates')) {
                $tpl = \App\Models\ShiftTemplate::active()
                    ->forShop((int) $shop->id)
                    ->where('shift_ke', $shiftKe)
                    ->whereRaw("UPPER(kode) <> 'T'")
                    ->orderBy('urutan')
                    ->first();
            }

            $kodeShift  = $tpl ? strtoupper($tpl->kode) : ($configItem['kode'] ?? ($shiftKe === 3 ? 'L' : ($shiftKe === 2 ? 'S' : ($shiftKe === 4 ? 'S4' : ($shiftKe === 5 ? 'S5' : 'P')))));
            $jamMulai   = !empty($validated['jam_mulai']) ? ($validated['jam_mulai'] . ':00') : ($tpl?->jam_mulai ?? $configItem['jam_mulai'] ?? null);
            $jamSelesai = !empty($validated['jam_selesai']) ? ($validated['jam_selesai'] . ':00') : ($tpl?->jam_selesai ?? $configItem['jam_selesai'] ?? null);
            $durasiJam  = ($jamMulai && $jamSelesai)
                ? \App\Models\ShiftTemplate::calculateDurationHours($jamMulai, $jamSelesai)
                : ($tpl?->durasi_jam ?? $configItem['durasi_jam'] ?? 8.0);
            $graceMenit = (int) ($tpl?->grace_period_menit ?? $configItem['grace_period_menit'] ?? 0);
            $status     = $validated['status'] ?? ($kodeShift === 'T' ? 'training' : 'dijadwalkan');

            // Cek apakah slot sudah ada
            $existing = ShiftSchedule::where('operator_id', $validated['operator_id'])
                ->where('tanggal', $validated['tanggal'])
                ->where('shift_ke', $shiftKe)
                ->first();

            if ($existing) {
                $existing->update([
                    'shift_template_id'  => $tpl?->id ?? $existing->shift_template_id,
                    'kode_shift'         => $kodeShift,
                    'status'             => $status,
                    'jam_mulai'          => $jamMulai,
                    'jam_selesai'        => $jamSelesai,
                    'durasi_jam'         => $durasiJam,
                    'grace_period_menit' => $graceMenit,
                    'keterangan'         => $validated['keterangan'] ?? $existing->keterangan,
                ]);
                if ($isPayrollFinalOverride) {
                    \App\Models\AuditLog::log('PAYROLL_FINAL_OVERRIDE', ShiftSchedule::class, $existing->id, "Override Superadmin memperbarui jadwal shift tanggal {$validated['tanggal']} pada periode Payroll Final.", null, null, (int) $validated['shop_id']);
                }
                return back()->with('success', "Jadwal {$kodeShift} untuk tanggal " . Carbon::parse($validated['tanggal'])->translatedFormat('d M Y') . " berhasil diperbarui.");
            }

            $created = ShiftSchedule::create([
                'shop_id'            => $validated['shop_id'],
                'shift_template_id'  => $tpl?->id,
                'operator_id'        => $validated['operator_id'],
                'tanggal'            => $validated['tanggal'],
                'kode_shift'         => $kodeShift,
                'shift_ke'           => $shiftKe,
                'jam_mulai'          => $jamMulai,
                'jam_selesai'        => $jamSelesai,
                'durasi_jam'         => $durasiJam,
                'grace_period_menit' => $graceMenit,
                'status'             => $status,
                'keterangan'         => $validated['keterangan'] ?? null,
            ]);

            if ($isPayrollFinalOverride) {
                \App\Models\AuditLog::log('PAYROLL_FINAL_OVERRIDE', ShiftSchedule::class, $created->id, "Override Superadmin menambah jadwal shift tanggal {$validated['tanggal']} pada periode Payroll Final.", null, null, (int) $validated['shop_id']);
            }

            return back()->with('success', 'Jadwal shift berhasil ditambahkan.');
        } else {
            // Cabang non-shift (Kemutug Lor, Kalitapen, Kalibenda, Pageralang)
            $validated = $request->validate([
                'shop_id'     => 'required|exists:shops,id',
                'operator_id' => 'required|exists:operators,id',
                'tanggal'     => 'required|date',
                'status'      => 'nullable|in:dijadwalkan,hadir,alpha,izin,sakit,libur',
                'keterangan'  => 'nullable|string|max:255',
            ]);

            $status     = $validated['status'] ?? 'hadir';
            $jamMulai   = '07:00:00';
            $jamSelesai = '21:00:00';

            $existing = ShiftSchedule::where('operator_id', $validated['operator_id'])
                ->where('tanggal', $validated['tanggal'])
                ->where('shift_ke', 1)
                ->first();

            if ($existing) {
                $existing->update([
                    'status'      => $status,
                    'jam_mulai'   => $jamMulai,
                    'jam_selesai' => $jamSelesai,
                    'keterangan'  => $validated['keterangan'] ?? $existing->keterangan,
                ]);
                if ($isPayrollFinalOverride) {
                    \App\Models\AuditLog::log('PAYROLL_FINAL_OVERRIDE', ShiftSchedule::class, $existing->id, "Override Superadmin memperbarui presensi tanggal {$validated['tanggal']} pada periode Payroll Final.", null, null, (int) $validated['shop_id']);
                }
                return back()->with('success', 'Presensi harian operator berhasil diperbarui.');
            }

            $created = ShiftSchedule::create([
                'shop_id'     => $validated['shop_id'],
                'operator_id' => $validated['operator_id'],
                'tanggal'     => $validated['tanggal'],
                'shift_ke'    => 1,
                'jam_mulai'   => $jamMulai,
                'jam_selesai' => $jamSelesai,
                'status'      => $status,
                'keterangan'  => $validated['keterangan'] ?? null,
            ]);

            if ($isPayrollFinalOverride) {
                \App\Models\AuditLog::log('PAYROLL_FINAL_OVERRIDE', ShiftSchedule::class, $created->id, "Override Superadmin mencatat presensi tanggal {$validated['tanggal']} pada periode Payroll Final.", null, null, (int) $validated['shop_id']);
            }

            return back()->with('success', 'Presensi harian operator berhasil dicatat.');
        }
    }

    /**
     * Buat jadwal bulk untuk 1 bulan penuh (dengan opsi pola rotasi otomatis).
     * HANYA AKTIF untuk cabang bershift (Gumelar dan Sumingkir).
     */
    public function bulkStore(Request $request)
    {
        $this->abortIfInvestor('Investor hanya memiliki akses lihat (read-only) pada jadwal shift.');
        self::ensureShiftScheduleSchema();
        $shop = Shop::findOrFail($request->input('shop_id'));

        if (!$shop->isShiftBased()) {
            return back()->withErrors([
                'shop_id' => "Cabang {$shop->nama} menggunakan sistem jam kerja harian biasa (non-shift). Fitur generator pola shift otomatis hanya tersedia untuk cabang Gumelar dan Sumingkir."
            ])->withInput();
        }

        $shiftConfig   = $shop->getShiftConfig();
        $allowedShifts = array_keys($shiftConfig['shifts'] ?? [1 => [], 2 => []]);

        $validated = $request->validate([
            'shop_id'      => 'required|exists:shops,id',
            'operator_id'  => 'required|exists:operators,id',
            'bulan'        => 'required|date_format:Y-m',
            'shift_ke'     => ['nullable', 'integer', 'min:1', 'max:20'],
            'pola'         => 'nullable|string|in:fixed,2p_2s_1l,full_pagi,full_siang,full_long',
            'hari_libur'   => 'nullable|array',
            'hari_libur.*' => 'date',
        ]);

        $isPayrollFinalOverride = $this->checkPayrollFinalLock((int) $shop->id, $validated['bulan'] . '-01', 'generate jadwal shift bulk');
        [$year, $month] = explode('-', $validated['bulan']);
        $daysInMonth = Carbon::createFromDate($year, $month, 1)->daysInMonth;
        $excludeDates = collect($validated['hari_libur'] ?? []);
        $pola = $validated['pola'] ?? 'fixed';
        $defaultShift = $validated['shift_ke'] ?? 1;

        $created = 0;
        $skipped = 0;

        for ($day = 1; $day <= $daysInMonth; $day++) {
            $carbonDate = Carbon::createFromDate($year, $month, $day);
            $date = $carbonDate->toDateString();

            if ($excludeDates->contains($date)) {
                $skipped++;
                continue;
            }

            // Hitung shift berdasarkan pola jika dipilih
            $shiftToAssign = $defaultShift;
            if ($pola === '2p_2s_1l') {
                // Pola 5 hari: Hari 1-2 Shift 1, Hari 3-4 Shift 2, Hari 5 Libur
                $cycleIndex = ($day - 1) % 5;
                if ($cycleIndex === 0 || $cycleIndex === 1) {
                    $shiftToAssign = 1;
                } elseif ($cycleIndex === 2 || $cycleIndex === 3) {
                    $shiftToAssign = 2;
                } else {
                    // Libur
                    continue;
                }
            } elseif ($pola === 'full_pagi') {
                $shiftToAssign = 1;
            } elseif ($pola === 'full_siang') {
                $shiftToAssign = 2;
            } elseif ($pola === 'full_long') {
                $shiftToAssign = 3;
            }

            $exists = ShiftSchedule::where('operator_id', $validated['operator_id'])
                ->where('tanggal', $date)
                ->where('shift_ke', $shiftToAssign)
                ->exists();

            if (!$exists) {
                $configItem = $shiftConfig['shifts'][$shiftToAssign] ?? null;
                $jamMulai   = $configItem['jam_mulai'] ?? null;
                $jamSelesai = $configItem['jam_selesai'] ?? null;
                $durasiJam  = ($jamMulai && $jamSelesai)
                    ? \App\Models\ShiftTemplate::calculateDurationHours($jamMulai, $jamSelesai)
                    : ($configItem['durasi_jam'] ?? null);

                ShiftSchedule::create([
                    'shop_id'            => $validated['shop_id'],
                    'shift_template_id'  => $configItem['template_id'] ?? null,
                    'operator_id'        => $validated['operator_id'],
                    'tanggal'            => $date,
                    'kode_shift'         => $configItem['kode'] ?? null,
                    'shift_ke'           => $shiftToAssign,
                    'jam_mulai'          => $jamMulai,
                    'jam_selesai'        => $jamSelesai,
                    'durasi_jam'         => $durasiJam,
                    'grace_period_menit' => (int) ($configItem['grace_period_menit'] ?? 0),
                    'status'             => 'dijadwalkan',
                ]);
                $created++;
            } else {
                $skipped++;
            }
        }

        return back()->with('success', "Berhasil membuat {$created} jadwal shift untuk cabang {$shop->nama}. {$skipped} di-skip (sudah ada/hari libur).");
    }

    /**
     * Update status shift atau input/verifikasi absen manual oleh Superadmin/Admin Cabang.
     */
    public function update(Request $request, ShiftSchedule $shiftSchedule)
    {
        $this->abortIfInvestor('Investor hanya memiliki akses lihat (read-only) pada jadwal shift.');
        if (Auth::user()->role === 'operator') {
            abort(403, 'Hanya Super Admin atau Admin Cabang yang dapat mengubah jadwal/absen manual.');
        }
        if (Auth::user()->role === 'admin') {
            $this->ensureAdminOwnsShop((int) $shiftSchedule->shop_id);
        }
        self::ensureShiftScheduleSchema();

        $isPayrollFinalOverride = $this->checkPayrollFinalLock((int) $shiftSchedule->shop_id, $shiftSchedule->tanggal, 'mengubah absen/jadwal shift');
        $isManualAdmin = $request->boolean('is_manual_admin');
        $validated = $request->validate([
            'status'           => 'required|in:dijadwalkan,hadir,alpha,izin,sakit,libur,training',
            'keterangan'       => $isManualAdmin ? 'required|string|max:255' : 'nullable|string|max:255',
            'jam_masuk_manual' => 'nullable|date_format:H:i',
            'foto_bukti'       => 'nullable|image|mimes:jpeg,png,jpg|max:4096',
        ], [
            'keterangan.required' => 'Alasan / catatan wajib diisi saat melakukan absen manual Admin.',
        ]);

        $payload = [
            'status'     => $validated['status'],
            'keterangan' => $validated['keterangan'] ?? null,
        ];

        if ($isManualAdmin) {
            $payload['presensi_status'] = $validated['status'];
            $payload['presensi_catatan'] = $validated['keterangan'];

            if (!empty($validated['jam_masuk_manual'])) {
                $dateStr = $shiftSchedule->tanggal ? $shiftSchedule->tanggal->format('Y-m-d') : now()->format('Y-m-d');
                $payload['presensi_at'] = Carbon::createFromFormat('Y-m-d H:i', "{$dateStr} {$validated['jam_masuk_manual']}", 'Asia/Jakarta')->utc();
            } elseif (!$shiftSchedule->presensi_at && in_array($validated['status'], ['hadir', 'training', 'izin'], true)) {
                $payload['presensi_at'] = now();
            }

            if ($request->hasFile('foto_bukti')) {
                if ($shiftSchedule->foto_bukti) {
                    \Illuminate\Support\Facades\Storage::disk('public')->delete($shiftSchedule->foto_bukti);
                }
                $payload['foto_bukti'] = $request->file('foto_bukti')->store('presensi_bukti', 'public');
            }

            if (Schema::hasColumn('shift_schedules', 'is_manual_admin')) {
                $payload['is_manual_admin'] = true;
                $payload['manual_input_by'] = Auth::id();
                $payload['manual_input_at'] = now();
            }
            if (Schema::hasColumn('shift_schedules', 'location_validation_status') && empty($shiftSchedule->location_validation_status)) {
                $payload['location_validation_status'] = 'manual_admin_override';
            }

            if (Schema::hasColumn('shift_schedules', 'late_minutes')) {
                $actualAt = isset($payload['presensi_at'])
                    ? Carbon::parse($payload['presensi_at'])
                    : $shiftSchedule->presensi_at;
                if ($actualAt && $shiftSchedule->jam_mulai && in_array($validated['status'], ['hadir', 'training'], true)) {
                    $payload['late_minutes'] = \App\Models\ShiftTemplate::computeLateMinutes(
                        $shiftSchedule->tanggal ? $shiftSchedule->tanggal->format('Y-m-d') : now()->format('Y-m-d'),
                        $shiftSchedule->jam_mulai,
                        $actualAt,
                        (int) ($shiftSchedule->grace_period_menit ?? 0),
                        $shiftSchedule->jam_selesai
                    );
                } else {
                    $payload['late_minutes'] = 0;
                }
            }
        }

        $shiftSchedule->update($payload);

        if ($isPayrollFinalOverride) {
            \App\Models\AuditLog::log(
                'PAYROLL_FINAL_OVERRIDE',
                ShiftSchedule::class,
                $shiftSchedule->id,
                "Override Superadmin mengubah jadwal/absen #{$shiftSchedule->id} pada periode Payroll Final.",
                null,
                null,
                (int) $shiftSchedule->shop_id
            );
        }

        if ($isManualAdmin && class_exists(\App\Models\AuditLog::class) && Schema::hasTable('audit_logs')) {
            \App\Models\AuditLog::log(
                action: 'MANUAL_ADMIN_PRESENSI',
                modelType: 'ShiftSchedule',
                modelId: $shiftSchedule->id,
                description: "Absen manual admin ({$validated['status']}) untuk operator #{$shiftSchedule->operator_id}: {$validated['keterangan']}",
                shopId: (int) $shiftSchedule->shop_id
            );
        }

        return back()->with('success', $isManualAdmin ? 'Absen manual Admin berhasil disimpan.' : 'Status jadwal berhasil diperbarui.');
    }

    /**
     * Hapus jadwal shift.
     */
    public function destroy(ShiftSchedule $shiftSchedule)
    {
        $this->abortIfInvestor('Investor hanya memiliki akses lihat (read-only) pada jadwal shift.');
        if (Auth::user()->role === 'admin') {
            $this->ensureAdminOwnsShop((int) $shiftSchedule->shop_id);
        }
        $isPayrollFinalOverride = $this->checkPayrollFinalLock((int) $shiftSchedule->shop_id, $shiftSchedule->tanggal, 'menghapus jadwal shift');
        $scheduleId = $shiftSchedule->id;
        $shopId = (int) $shiftSchedule->shop_id;
        $shiftSchedule->delete();
        if ($isPayrollFinalOverride) {
            \App\Models\AuditLog::log(
                'PAYROLL_FINAL_OVERRIDE',
                ShiftSchedule::class,
                $scheduleId,
                "Override Superadmin menghapus jadwal/absen #{$scheduleId} pada periode Payroll Final.",
                null,
                null,
                $shopId
            );
        }
        if (request()->wantsJson() || request()->ajax()) {
            return response()->json(['message' => 'Jadwal shift dihapus.']);
        }
        return back()->with('success', 'Jadwal shift berhasil dihapus.');
    }

    /**
     * Proses pergantian operator dalam satu slot shift.
     * Menyimpan riwayat di shift_swaps untuk akuntabilitas.
     */
    public function swap(Request $request, ShiftSchedule $shiftSchedule)
    {
        $this->abortIfInvestor('Investor hanya memiliki akses lihat (read-only) pada jadwal shift.');
        $validated = $request->validate([
            'operator_pengganti_id' => 'required|exists:operators,id',
            'alasan'                => 'required|in:izin,sakit,keperluan_pribadi,lainnya',
            'keterangan'            => 'nullable|string|max:500',
        ]);

        // Pastikan operator pengganti ada di toko yang sama
        $pengganti = Operator::where('id', $validated['operator_pengganti_id'])
            ->where('shop_id', $shiftSchedule->shop_id)
            ->first();

        if (!$pengganti) {
            return back()->withErrors(['operator_pengganti_id' => 'Operator pengganti harus dari toko yang sama.']);
        }

        // Pastikan operator pengganti tidak bentrok jadwal di tanggal & shift yang sama
        $bentrok = ShiftSchedule::where('operator_id', $validated['operator_pengganti_id'])
            ->where('tanggal', $shiftSchedule->tanggal->toDateString())
            ->where('shift_ke', $shiftSchedule->shift_ke)
            ->where('id', '!=', $shiftSchedule->id)
            ->exists();

        if ($bentrok) {
            return back()->withErrors(['operator_pengganti_id' => 'Operator pengganti sudah memiliki jadwal di slot yang sama. Pilih operator lain.']);
        }

        DB::transaction(function () use ($shiftSchedule, $validated) {
            $operatorAsalId = $shiftSchedule->operator_id;

            // Catat riwayat swap
            ShiftSwap::create([
                'shift_schedule_id'     => $shiftSchedule->id,
                'operator_asal_id'      => $operatorAsalId,
                'operator_pengganti_id' => $validated['operator_pengganti_id'],
                'alasan'                => $validated['alasan'],
                'keterangan'            => $validated['keterangan'] ?? null,
                'diubah_oleh'           => Auth::id(),
                'waktu_perubahan'       => now(),
            ]);

            // Update slot shift ke operator pengganti, kembalikan status ke 'dijadwalkan'
            $shiftSchedule->update([
                'operator_id' => $validated['operator_pengganti_id'],
                'status'      => 'dijadwalkan',
                'keterangan'  => 'Pergantian dari ' . optional(Operator::find($operatorAsalId)->user)->name,
            ]);
        });

        return back()->with('success', 'Pergantian shift berhasil diproses. Riwayat telah dicatat.');
    }

    /**
     * Operator mengajukan tukar shift mandiri (status = pending).
     * Dengan VALIDASI BENTROK JADWAL OPERATOR PENGGANTI.
     */
    public function requestSwap(Request $request)
    {
        $this->abortIfInvestor('Investor hanya memiliki akses lihat (read-only) pada jadwal shift.');
        $validated = $request->validate([
            'shift_schedule_id'     => 'required|exists:shift_schedules,id',
            'operator_pengganti_id' => 'required|exists:operators,id',
            'alasan'                => 'required|in:izin,sakit,keperluan_pribadi,lainnya',
            'keterangan'            => 'nullable|string|max:500',
        ]);

        $schedule = ShiftSchedule::findOrFail($validated['shift_schedule_id']);
        $operatorAsal = Operator::where('user_id', Auth::id())->first();

        if ($userRole = Auth::user()->role === 'operator' && $operatorAsal && $schedule->operator_id !== $operatorAsal->id) {
            return back()->withErrors(['shift_schedule_id' => 'Anda hanya dapat mengajukan tukar shift untuk jadwal Anda sendiri.']);
        }

        // 1. Validasi operator pengganti dari toko yang sama
        $pengganti = Operator::where('id', $validated['operator_pengganti_id'])
            ->where('shop_id', $schedule->shop_id)
            ->first();

        if (!$pengganti) {
            return back()->withErrors(['operator_pengganti_id' => 'Operator pengganti harus berasal dari toko yang sama.']);
        }

        // 2. Validasi KONFLIK JADWAL: Pastikan operator pengganti TIDAK BENTROK di tanggal & shift_ke yang sama
        $bentrok = ShiftSchedule::where('operator_id', $validated['operator_pengganti_id'])
            ->where('tanggal', $schedule->tanggal->toDateString())
            ->where('shift_ke', $schedule->shift_ke)
            ->where('id', '!=', $schedule->id)
            ->exists();

        if ($bentrok) {
            return back()->withErrors(['operator_pengganti_id' => 'Operator pengganti (' . optional($pengganti->user)->name . ') sudah memiliki jadwal shift pada tanggal dan jam/shift yang sama.']);
        }

        ShiftSwap::create([
            'shift_schedule_id'     => $schedule->id,
            'operator_asal_id'      => $schedule->operator_id,
            'operator_pengganti_id' => $validated['operator_pengganti_id'],
            'alasan'                => $validated['alasan'],
            'keterangan'            => $validated['keterangan'] ?? null,
            'status'                => 'pending',
            'diubah_oleh'           => Auth::id(),
            'waktu_perubahan'       => now(),
        ]);

        return back()->with('success', 'Pengajuan tukar shift berhasil dikirim. Menunggu persetujuan Admin.');
    }

    /**
     * Admin menyetujui pengajuan tukar shift.
     */
    public function approveSwap(ShiftSwap $swap)
    {
        $this->abortIfInvestor('Investor hanya memiliki akses lihat (read-only) pada jadwal shift.');
        if ($swap->status !== 'pending') {
            return back()->withErrors(['swap' => 'Pengajuan tukar shift ini sudah diproses sebelumnya.']);
        }

        $schedule = $swap->shiftSchedule;

        // Re-check bentrok jadwal sebelum approve
        $bentrok = ShiftSchedule::where('operator_id', $swap->operator_pengganti_id)
            ->where('tanggal', $schedule->tanggal->toDateString())
            ->where('shift_ke', $schedule->shift_ke)
            ->where('id', '!=', $schedule->id)
            ->exists();

        if ($bentrok) {
            return back()->withErrors(['swap' => 'Gagal persetujuan: Operator pengganti saat ini sudah memiliki jadwal di slot jam yang sama.']);
        }

        DB::transaction(function () use ($swap, $schedule) {
            $swap->update([
                'status'      => 'approved',
                'approved_by' => Auth::id(),
                'approved_at' => now(),
            ]);

            $schedule->update([
                'operator_id' => $swap->operator_pengganti_id,
                'status'      => 'dijadwalkan',
                'keterangan'  => 'Tukar shift disetujui dari ' . optional($swap->operatorAsal?->user)->name,
            ]);
        });

        return back()->with('success', 'Pengajuan tukar shift berhasil disetujui.');
    }

    /**
     * Admin menolak pengajuan tukar shift.
     */
    public function rejectSwap(ShiftSwap $swap)
    {
        $this->abortIfInvestor('Investor hanya memiliki akses lihat (read-only) pada jadwal shift.');
        if ($swap->status !== 'pending') {
            return back()->withErrors(['swap' => 'Pengajuan tukar shift ini sudah diproses sebelumnya.']);
        }

        $swap->update([
            'status'      => 'rejected',
            'approved_by' => Auth::id(),
            'approved_at' => now(),
        ]);

        return back()->with('success', 'Pengajuan tukar shift telah ditolak.');
    }

    private function checkPayrollFinalLock(int $shopId, $date, string $actionLabel = 'mengubah'): bool
    {
        if (!\App\Models\PayrollPeriod::isPeriodFinalized($shopId, $date)) {
            return false;
        }
        $isSuperAdmin = in_array(Auth::user()?->role, ['super-admin', 'super_admin', 'superadmin'], true);
        if (!$isSuperAdmin) {
            abort(403, "Periode Terkunci (Payroll Final): Tidak dapat {$actionLabel} karena penggajian bulan tersebut sudah difinalisasi.");
        }
        return true;
    }

    /**
     * Self-healing schema untuk tabel shift_schedules & shift_swaps
     * agar mendukung status 'libur' (VARCHAR 30) dan kolom jam_mulai/jam_selesai di hosting cPanel.
     */
    public static function ensureShiftScheduleSchema(): void
    {
        static $checked = false;
        if ($checked) {
            return;
        }
        $checked = true;

        try {
            $driver = DB::getDriverName();

            if (!Schema::hasTable('shift_templates')) {
                Schema::create('shift_templates', function ($table) {
                    $table->id();
                    $table->unsignedBigInteger('shop_id')->nullable();
                    $table->unsignedTinyInteger('shift_ke')->nullable();
                    $table->string('kode', 20);
                    $table->string('nama', 100);
                    $table->time('jam_mulai');
                    $table->time('jam_selesai');
                    $table->decimal('durasi_jam', 5, 2);
                    $table->unsignedSmallInteger('grace_period_menit')->default(0);
                    $table->string('warna', 30)->default('#15803d');
                    $table->unsignedSmallInteger('urutan')->default(1);
                    $table->boolean('is_active')->default(true);
                    $table->timestamps();
                });
            }

            \App\Models\ShiftTemplate::ensureDefaults();

            if (Schema::hasTable('shift_schedules')) {
                $schedCols = array_flip(Schema::getColumnListing('shift_schedules'));
                $neededCols = [
                    'shift_template_id', 'jam_mulai', 'jam_selesai', 'durasi_jam', 'grace_period_menit',
                    'kode_shift', 'presensi_status',
                    'foto_bukti', 'presensi_at', 'late_minutes', 'presensi_lat', 'presensi_lng',
                    'presensi_distance_m', 'presensi_catatan',
                    'gps_accuracy', 'gps_sample_count', 'gps_captured_at', 'location_validation_status',
                    'is_manual_admin', 'manual_input_by', 'manual_input_at',
                ];
                if (count(array_diff($neededCols, array_keys($schedCols))) > 0) {
                    Schema::table('shift_schedules', function ($table) use ($schedCols) {
                        if (!isset($schedCols['shift_template_id'])) {
                            $table->unsignedBigInteger('shift_template_id')->nullable();
                        }
                        if (!isset($schedCols['jam_mulai'])) {
                            $table->time('jam_mulai')->nullable()->after('shift_ke');
                        }
                        if (!isset($schedCols['jam_selesai'])) {
                            $table->time('jam_selesai')->nullable()->after('jam_mulai');
                        }
                        if (!isset($schedCols['durasi_jam'])) {
                            $table->decimal('durasi_jam', 5, 2)->nullable();
                        }
                        if (!isset($schedCols['grace_period_menit'])) {
                            $table->unsignedSmallInteger('grace_period_menit')->default(0);
                        }
                        if (!isset($schedCols['kode_shift'])) {
                            $table->string('kode_shift', 20)->nullable();
                        }
                        if (!isset($schedCols['late_minutes'])) {
                            $table->unsignedInteger('late_minutes')->default(0);
                        }
                        if (!isset($schedCols['presensi_status'])) {
                            $table->string('presensi_status', 30)->nullable();
                        }
                        if (!isset($schedCols['foto_bukti'])) {
                            $table->string('foto_bukti', 255)->nullable();
                        }
                        if (!isset($schedCols['presensi_at'])) {
                            $table->timestamp('presensi_at')->nullable();
                        }
                        if (!isset($schedCols['presensi_lat'])) {
                            $table->decimal('presensi_lat', 10, 7)->nullable();
                        }
                        if (!isset($schedCols['presensi_lng'])) {
                            $table->decimal('presensi_lng', 10, 7)->nullable();
                        }
                        if (!isset($schedCols['presensi_distance_m'])) {
                            $table->integer('presensi_distance_m')->nullable();
                        }
                        if (!isset($schedCols['presensi_catatan'])) {
                            $table->text('presensi_catatan')->nullable();
                        }
                        if (!isset($schedCols['gps_accuracy'])) {
                            $table->decimal('gps_accuracy', 8, 2)->nullable();
                        }
                        if (!isset($schedCols['gps_sample_count'])) {
                            $table->unsignedSmallInteger('gps_sample_count')->nullable();
                        }
                        if (!isset($schedCols['gps_captured_at'])) {
                            $table->timestamp('gps_captured_at')->nullable();
                        }
                        if (!isset($schedCols['location_validation_status'])) {
                            $table->string('location_validation_status', 40)->nullable();
                        }
                        if (!isset($schedCols['is_manual_admin'])) {
                            $table->boolean('is_manual_admin')->default(false);
                        }
                        if (!isset($schedCols['manual_input_by'])) {
                            $table->unsignedBigInteger('manual_input_by')->nullable();
                        }
                        if (!isset($schedCols['manual_input_at'])) {
                            $table->timestamp('manual_input_at')->nullable();
                        }
                    });
                }

                if ($driver === 'mysql') {
                    $dbName = DB::connection()->getDatabaseName();
                    $col = DB::selectOne(
                        "SELECT DATA_TYPE, CHARACTER_MAXIMUM_LENGTH FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = 'shift_schedules' AND COLUMN_NAME = 'status'",
                        [$dbName]
                    );
                    $dataType = strtolower((string) ($col->DATA_TYPE ?? $col->data_type ?? ''));
                    $maxLen = (int) ($col->CHARACTER_MAXIMUM_LENGTH ?? $col->character_maximum_length ?? 0);
                    if ($col && ($dataType !== 'varchar' || $maxLen < 30)) {
                        DB::statement("ALTER TABLE `shift_schedules` MODIFY `status` VARCHAR(30) NOT NULL DEFAULT 'dijadwalkan'");
                    }
                }
            }

            if (Schema::hasTable('shift_swaps')) {
                $swapCols = array_flip(Schema::getColumnListing('shift_swaps'));
                if (count(array_diff(['status', 'approved_by', 'approved_at'], array_keys($swapCols))) > 0) {
                    Schema::table('shift_swaps', function ($table) use ($swapCols) {
                        if (!isset($swapCols['status'])) {
                            $table->string('status', 30)->default('pending')->after('keterangan');
                        }
                        if (!isset($swapCols['approved_by'])) {
                            $table->unsignedBigInteger('approved_by')->nullable()->after('status');
                        }
                        if (!isset($swapCols['approved_at'])) {
                            $table->timestamp('approved_at')->nullable()->after('approved_by');
                        }
                    });
                }
            }
        } catch (\Throwable $e) {
            Log::error('Gagal ensureShiftScheduleSchema: ' . $e->getMessage());
        }
    }
}
