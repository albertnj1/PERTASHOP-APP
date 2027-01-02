<?php

namespace App\Http\Controllers;

use App\Models\DailyReport;
use App\Models\AttendanceRecap;
use App\Models\ShiftSchedule;
use App\Models\PayrollDetail;
use App\Models\PayrollSystem;
use App\Services\PayrollCalculationService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class OperatorProfileController extends Controller
{
    public function index(Request $request)
    {
        $operator = Auth::user()->operator;

        if (!$operator) {
            return redirect()->route('dashboard')->with('error', 'Hanya akun operator yang dapat mengakses halaman ini.');
        }

        $selectedMonth = (string) $request->input('bulan', Carbon::now()->format('Y-m'));
        if (!preg_match('/^\d{4}-\d{2}$/', $selectedMonth)) {
            $selectedMonth = Carbon::now()->format('Y-m');
        }
        [$year, $month] = explode('-', $selectedMonth);

        // Rekap Kehadiran
        $recap = AttendanceRecap::where('operator_id', $operator->id)
            ->where('tahun', $year)
            ->where('bulan', $month)
            ->first();

        // Data Laporan Harian Operator Bulan Ini
        $reports = DailyReport::where('operator_id', $operator->id)
            ->whereYear('created_at', $year)
            ->whereMonth('created_at', $month)
            ->orderBy('created_at', 'desc')
            ->get();

        $totalReports = $reports->count();
        $avgLosses = $totalReports > 0 ? $reports->avg('losses_gain') : 0;
        $totalLosses = $reports->sum('losses_gain');
        $totalSalesVol = $reports->sum('volume_penjualan_teoritis');
        $accurateSetoranCount = $reports->filter(fn ($r) => abs((float) $r->selisih_setoran) < 1000)->count();
        $setoranAccuracyPct = $totalReports > 0 ? round(($accurateSetoranCount / $totalReports) * 100, 1) : 0;

        // Jadwal Shift Mendatang
        $upcomingShifts = ShiftSchedule::where('operator_id', $operator->id)
            ->where('tanggal', '>=', Carbon::today())
            ->orderBy('tanggal', 'asc')
            ->take(7)
            ->get();

        // Slip Gaji Operator (Bulan Ini / Histori)
        $payrollDetails = PayrollDetail::with(['period.shop', 'period.payrollSystem'])
            ->where('operator_id', $operator->id)
            ->whereHas('period', function ($q) use ($year, $month) {
                $q->where('tahun', $year)->where('bulan', (int)$month);
            })
            ->get();

        // Estimasi Gaji Berjalan (Real-Time) untuk motivasi operator
        $runningPayrollAll = app(PayrollCalculationService::class)->estimateRunningPayroll(
            (int) $operator->shop_id,
            (int) $month,
            (int) $year
        );
        $opSalary = $runningPayrollAll['operators'][$operator->id] ?? [
            'hari'             => 0,
            'liter'            => 0.0,
            'gaji_pokok'       => 0.0,
            'gaji_variable'    => 0.0,
            'uang_transport'   => 0.0,
            'lembur'           => 0.0,
            'lembur_hari_raya' => 0.0,
            'gaji_kotor'       => 0.0,
            'kurang_setoran'   => 0.0,
            'potongan_kasbon'  => 0.0,
            'thp'              => 0.0,
        ];

        $shop = $operator->shop;
        $payrollSystem = PayrollSystem::where('shop_id', $operator->shop_id)
            ->where('aktif', true)
            ->latest()
            ->first();
        if (!$payrollSystem && $shop) {
            $payrollSystem = new PayrollSystem(array_merge($shop->getDefaultPayrollNominals(), [
                'shop_id' => $operator->shop_id,
                'aktif'   => true,
            ]));
        }

        $hkBulanIni = $payrollSystem ? $payrollSystem->hitungHariKerjaEfektif((int) $year, (int) $month) : 26;
        $tipeSkema = $payrollSystem->tipe_skema ?? 'komisi_murni';
        $nominalPokok = floatval($payrollSystem->nominal_gaji_pokok ?? 0);
        $rateHarian = $hkBulanIni > 0 ? ($nominalPokok / $hkBulanIni) : 0.0;
        $rateTransport = floatval($payrollSystem->rate_transport_per_hari ?? 0);
        $ratePerLiter = ($payrollSystem && ($payrollSystem->ada_rate_per_liter ?? true)) ? floatval($payrollSystem->rate_per_liter ?? 0) : 0.0;

        $isProrataHk = ($tipeSkema === 'hibrid' && ($payrollSystem->ada_gaji_pokok ?? true))
            || ($tipeSkema === 'gaji_pokok_murni' && ($payrollSystem->ada_gaji_pokok ?? true) && ($payrollSystem->metode_split === 'flat_bulanan_prorata_hari'));

        $nextHkIncrement = ($isProrataHk ? $rateHarian : 0.0) + $rateTransport;
        $displayRate1Hk = $rateHarian + $rateTransport;
        $rateJam = $rateHarian > 0 ? ($rateHarian / 8.0) : 0.0;
        $potonganTelatAktif = (bool) ($payrollSystem->potongan_telat_aktif ?? false);

        // Rincian Keterlambatan per Tanggal (hanya milik operator yang sedang login)
        $lateSchedules = ShiftSchedule::with('shiftTemplate')
            ->where('operator_id', $operator->id)
            ->whereYear('tanggal', (int) $year)
            ->whereMonth('tanggal', (int) $month)
            ->where('late_minutes', '>', 0)
            ->orderBy('tanggal', 'desc')
            ->get();

        $lateRecords = $lateSchedules->map(function (ShiftSchedule $s) use ($potonganTelatAktif, $rateJam) {
            $menit = (int) $s->late_minutes;
            $potongan = ($potonganTelatAktif && $menit > 0 && $rateJam > 0)
                ? round(($menit / 60.0) * $rateJam, 0)
                : 0.0;
            $kode = method_exists($s, 'resolvedCode') ? $s->resolvedCode() : ('S' . ($s->shift_ke ?? 1));
            $jamJadwal = $s->jam_mulai ? substr((string) $s->jam_mulai, 0, 5) : '-';
            $jamMasuk = $s->presensi_at ? Carbon::parse($s->presensi_at)->timezone('Asia/Jakarta')->format('H:i') . ' WIB' : '-';

            return [
                'tanggal' => $s->tanggal ? Carbon::parse($s->tanggal)->translatedFormat('d M Y') : '-',
                'hari' => $s->tanggal ? Carbon::parse($s->tanggal)->translatedFormat('l') : '-',
                'shift_label' => 'Shift ' . ($s->shift_ke ?? 1) . ($kode ? " ({$kode})" : ''),
                'jam_jadwal' => $jamJadwal,
                'jam_masuk' => $jamMasuk,
                'late_minutes' => $menit,
                'potongan_rp' => $potongan,
            ];
        });

        $gajiKotorBerjalan = floatval($opSalary['gaji_kotor'] ?? 0);
        $kurangSetoranPotongan = floatval($opSalary['kurang_setoran'] ?? 0);
        $kurangSetoranTotal = floatval($opSalary['kurang_setoran_total'] ?? $kurangSetoranPotongan);
        $potonganKasbon = floatval($opSalary['potongan_kasbon'] ?? 0);
        $potonganTelat = floatval($opSalary['potongan_telat'] ?? 0);
        $potonganAlpha = floatval($opSalary['potongan_alpha'] ?? 0);
        $totalMenitTelat = (int) ($opSalary['total_menit_telat'] ?? $lateSchedules->sum('late_minutes'));
        $estimasiBersih = floatval($opSalary['thp'] ?? ($gajiKotorBerjalan - ($potonganKasbon + $kurangSetoranPotongan + $potonganTelat + $potonganAlpha)));

        $finalPayrollDetail = $payrollDetails->first(fn ($d) => $d->period && $d->period->status === 'final');
        $mySubmissions = app(\App\Services\ApprovalCenterService::class)->getOperatorSubmissionSummary($operator);

        $runningSalary = [
            'is_final'                      => (bool) ($runningPayrollAll['is_final'] ?? false) || ($finalPayrollDetail !== null),
            'hari_kerja'                    => (int) ($opSalary['hari'] ?? 0),
            'liter'                         => floatval($opSalary['liter'] ?? 0),
            'gaji_pokok'                    => floatval($opSalary['gaji_pokok'] ?? 0),
            'gaji_variable'                 => floatval($opSalary['gaji_variable'] ?? 0),
            'uang_transport'                => floatval($opSalary['uang_transport'] ?? 0),
            'lembur'                        => floatval($opSalary['lembur'] ?? 0) + floatval($opSalary['lembur_hari_raya'] ?? 0),
            'gaji_kotor'                    => $gajiKotorBerjalan,
            'kurang_setoran'                => $kurangSetoranPotongan,
            'kurang_setoran_total'          => $kurangSetoranTotal,
            'kurang_setoran_metode'         => $opSalary['kurang_setoran_metode'] ?? 'menunggu_keputusan',
            'kurang_setoran_metode_label'   => $opSalary['kurang_setoran_metode_label'] ?? 'Menunggu Keputusan Admin',
            'kurang_setoran_cicilan'        => floatval($opSalary['kurang_setoran_cicilan'] ?? 0),
            'kurang_setoran_estimasi_bulan' => (int) ($opSalary['kurang_setoran_estimasi_bulan'] ?? 0),
            'kurang_setoran_catatan'        => $opSalary['kurang_setoran_catatan'] ?? null,
            'potongan_kasbon'               => $potonganKasbon,
            'potongan_telat'                => $potonganTelat,
            'potongan_telat_aktif'          => $potonganTelatAktif,
            'total_menit_telat'             => $totalMenitTelat,
            'potongan_alpha'                => $potonganAlpha,
            'estimasi_bersih'               => $estimasiBersih,
            'rate_1_hk'         => $displayRate1Hk,
            'next_hk_increment' => $nextHkIncrement,
            'rate_per_liter'    => $ratePerLiter,
            'tipe_skema'        => $tipeSkema,
        ];

        return view('operator.performa', compact(
            'operator',
            'recap',
            'reports',
            'totalReports',
            'avgLosses',
            'totalLosses',
            'totalSalesVol',
            'setoranAccuracyPct',
            'upcomingShifts',
            'payrollDetails',
            'finalPayrollDetail',
            'lateRecords',
            'mySubmissions',
            'runningSalary',
            'selectedMonth',
            'year',
            'month'
        ));
    }

    public function exportSlipPdf(PayrollDetail $payrollDetail)
    {
        $operator = Auth::user()->operator;

        if (!$operator || (int) $payrollDetail->operator_id !== (int) $operator->id) {
            abort(403, 'Anda tidak memiliki akses ke slip gaji ini.');
        }

        $payroll = $payrollDetail->period->load(['shop', 'payrollSystem']);
        $payroll->setRelation('details', collect([$payrollDetail]));

        $pdf = Pdf::loadView('pdf.payroll_slip', compact('payroll'))
            ->setPaper('a4', 'portrait');

        $filename = 'slip-gaji-' . strtolower(str_replace(' ', '-', $payroll->shop->nama))
            . '-' . $payroll->bulan . '-' . $payroll->tahun . '.pdf';

        return $pdf->download($filename);
    }

    public function presensi(Request $request)
    {
        ShopController::ensureShopSchema();
        ShiftScheduleController::ensureShiftScheduleSchema();

        $operator = Auth::user()->operator;

        if (!$operator) {
            return redirect()->route('dashboard')->with('error', 'Hanya akun operator yang dapat mengakses halaman ini.');
        }
        $operator->load('shop');

        $selectedMonth = $request->input('bulan', Carbon::now()->format('Y-m'));
        if (!preg_match('/^\d{4}-\d{2}$/', (string) $selectedMonth)) {
            $selectedMonth = Carbon::now()->format('Y-m');
        }
        [$year, $month] = explode('-', $selectedMonth);

        $today = Carbon::today();

        // Jadwal & status hari ini
        $todaySchedule = ShiftSchedule::with('shop')
            ->where('operator_id', $operator->id)
            ->whereDate('tanggal', $today)
            ->first();

        // Pesan / pemberitahuan manajemen (jadwal dengan status libur atau ada catatan keterangan)
        $recentNotices = ShiftSchedule::with('shop')
            ->where('operator_id', $operator->id)
            ->where(function ($q) {
                $q->where('status', 'libur')
                  ->orWhere(function ($sub) {
                      $sub->whereNotNull('keterangan')
                          ->where('keterangan', '!=', '');
                  });
            })
            ->where('tanggal', '>=', Carbon::now()->subDays(60))
            ->orderBy('tanggal', 'desc')
            ->get();

        // Rekap kehadiran bulan terpilih
        $recap = AttendanceRecap::where('operator_id', $operator->id)
            ->where('tahun', $year)
            ->where('bulan', (int)$month)
            ->first();

        // Seluruh jadwal bulan terpilih
        $monthSchedules = ShiftSchedule::with('shop')
            ->where('operator_id', $operator->id)
            ->whereYear('tanggal', $year)
            ->whereMonth('tanggal', (int)$month)
            ->orderBy('tanggal', 'desc')
            ->get();

        // Total hari libur bulan ini
        $totalLiburBulanIni = $monthSchedules->where('status', 'libur')->count();

        $daysInMonth = Carbon::createFromDate($year, $month, 1)->daysInMonth;
        $days = collect(range(1, $daysInMonth))->map(fn ($d) => Carbon::createFromDate($year, $month, $d));
        $monthScheduleByDate = $monthSchedules->keyBy(fn ($s) => $s->tanggal->format('Y-m-d'));

        return view('operator.presensi', compact(
            'operator',
            'todaySchedule',
            'recentNotices',
            'recap',
            'monthSchedules',
            'monthScheduleByDate',
            'days',
            'totalLiburBulanIni',
            'selectedMonth',
            'year',
            'month'
        ));
    }

    /**
     * Simpan presensi operator dengan bukti foto wajib, waktu real-time, dan validasi GPS konservatif.
     */
    public function storePresensi(Request $request)
    {
        ShopController::ensureShopSchema();
        ShiftScheduleController::ensureShiftScheduleSchema();

        $operator = Auth::user()->operator;
        if (!$operator) {
            return redirect()->route('dashboard')->with('error', 'Hanya akun operator yang dapat mengisi presensi.');
        }
        $shop = $operator->shop;
        if (!$shop) {
            return redirect()->back()->with('error', 'Cabang Pertashop operator tidak ditemukan.');
        }

        $statusInput = (string) $request->input('presensi_status', '');
        $requiresStrictGps = in_array($statusInput, ['hadir', 'lembur'], true);
        $maxAccuracy = $requiresStrictGps ? (int) config('presensi.max_accuracy_m', 30) : 5000;
        $minSamples = $requiresStrictGps ? (int) config('presensi.min_samples', 3) : 1;
        $maxServerAgeSec = (int) config('presensi.max_server_age_sec', 120);

        $validated = $request->validate([
            'tanggal'         => 'required|date',
            'presensi_status' => 'required|in:hadir,izin,lembur,training',
            'foto_bukti'      => 'required|image|mimes:jpeg,png,jpg|max:4096',
            'latitude'        => 'required|numeric|between:-90,90',
            'longitude'       => 'required|numeric|between:-180,180',
            'accuracy'        => "required|numeric|gt:0|max:{$maxAccuracy}",
            'samples'         => "required|integer|min:{$minSamples}",
            'timestamp'       => 'required|numeric|min:1000000000',
            'catatan'         => 'nullable|string|max:500',
        ], [
            'foto_bukti.required' => 'Wajib mengunggah / mengambil foto bukti kehadiran.',
            'latitude.required'   => 'Lokasi GPS perangkat wajib aktif untuk melakukan presensi.',
            'longitude.required'  => 'Lokasi GPS perangkat wajib aktif untuk melakukan presensi.',
            'accuracy.required'   => 'Data akurasi GPS wajib tersedia. Silakan muat ulang GPS.',
            'accuracy.gt'         => 'Nilai akurasi GPS tidak valid.',
            'accuracy.max'        => "Akurasi GPS tidak memadai (maksimal ±{$maxAccuracy} meter). Silakan tunggu sinyal GPS stabil atau tekan Ulangi GPS.",
            'samples.required'    => 'Pengambilan sampel GPS belum selesai.',
            'samples.min'         => "Minimal {$minSamples} sampel GPS valid diperlukan sebelum mengirim presensi.",
            'timestamp.required'  => 'Timestamp GPS wajib tersedia. Silakan tekan Ulangi GPS.',
        ]);

        if (\App\Models\PayrollPeriod::isPeriodFinalized((int) $shop->id, $validated['tanggal'])) {
            abort(403, 'Periode Terkunci (Payroll Final): Presensi tidak dapat direkam untuk periode penggajian yang sudah difinalisasi.');
        }

        $lat = (float) $validated['latitude'];
        $lng = (float) $validated['longitude'];
        $accuracy = (float) $validated['accuracy'];
        $samples = (int) $validated['samples'];

        if (abs($lat) < 0.0001 && abs($lng) < 0.0001) {
            return redirect()->back()->withInput()->with('error', 'Koordinat GPS tidak valid (0, 0). Silakan tekan Ulangi GPS.');
        }

        // Validasi kesegaran timestamp GPS (mendukung epoch ms atau detik)
        $rawTs = (float) $validated['timestamp'];
        $tsMs = $rawTs > 1e12 ? (int) round($rawTs) : (int) round($rawTs * 1000);
        $nowMs = (int) now()->getTimestampMs();
        $ageSec = ($nowMs - $tsMs) / 1000.0;
        if ($ageSec > $maxServerAgeSec || $ageSec < -30) {
            $this->logPresensiAudit('PRESENSI_REJECTED_STALE_GPS', $shop->id, "Presensi {$statusInput} ditolak: timestamp GPS kedaluwarsa (usia " . round($ageSec, 1) . ' dtk).');
            return redirect()->back()->withInput()->with('error', 'Data lokasi GPS sudah kedaluwarsa. Silakan tekan Ulangi GPS untuk mengambil koordinat terbaru.');
        }
        $capturedAt = Carbon::createFromTimestampMs($tsMs);

        $schedule = ShiftSchedule::where('shop_id', $shop->id)
            ->where('operator_id', $operator->id)
            ->whereDate('tanggal', $validated['tanggal'])
            ->first();

        // Cegah duplikasi presensi hadir/lembur di tanggal yang sama
        if ($requiresStrictGps && $schedule && $schedule->presensi_at !== null && $schedule->presensi_status === $validated['presensi_status']) {
            return redirect()->back()->withInput()->with('error', 'Anda sudah merekam presensi ' . strtoupper($validated['presensi_status']) . ' pada tanggal tersebut.');
        }

        $radius = (int) ($shop->radius_absen_meter ?? config('presensi.default_radius_m', 50));
        $distance = $shop->distanceMetersTo($lat, $lng);
        $accRounded = (int) round($accuracy);

        if ($requiresStrictGps) {
            if ($distance === null) {
                return redirect()->back()->withInput()->with('error', 'Koordinat GPS Pertashop belum diatur oleh Super Admin. Hubungi Super Admin terlebih dahulu.');
            }
            if ($distance > $radius) {
                $this->logPresensiAudit('PRESENSI_REJECTED_OUTSIDE_RADIUS', $shop->id, "Presensi {$statusInput} ditolak: jarak {$distance}m > radius {$radius}m (akurasi ±{$accRounded}m).");
                return redirect()->back()->withInput()->with('error', "Presensi ditolak! Jarak Anda {$distance} meter dari {$shop->nama} (maksimal {$radius} meter). Silakan mendekat ke area Pertashop.");
            }
            if (($distance + $accuracy) > $radius) {
                $this->logPresensiAudit('PRESENSI_REJECTED_BOUNDARY_OVERLAP', $shop->id, "Presensi {$statusInput} ditolak (boundary overlap): jarak {$distance}m + akurasi ±{$accRounded}m > {$radius}m.");
                return redirect()->back()->withInput()->with('error', "Sinyal GPS belum cukup pasti di batas radius! Jarak {$distance} m + ketidakpastian ±{$accRounded} m melebihi {$radius} m. Silakan tunggu sinyal lebih stabil, tekan Ulangi GPS, atau hubungi Admin untuk verifikasi manual.");
            }
            $validationStatus = 'accepted_within_radius';
        } else {
            $validationStatus = ($distance !== null && ($distance + $accuracy) <= $radius)
                ? 'accepted_within_radius'
                : 'exempted_non_onsite';
        }

        if ($schedule && $schedule->foto_bukti) {
            Storage::disk('public')->delete($schedule->foto_bukti);
        }

        $path = $request->file('foto_bukti')->store('presensi_bukti', 'public');
        $mappedStatus = match ($validated['presensi_status']) {
            'izin'     => 'izin',
            'training' => 'training',
            default    => 'hadir',
        };

        $now = now();
        $lateMinutes = 0;
        if (in_array($mappedStatus, ['hadir', 'training'], true) && $schedule && $schedule->jam_mulai) {
            $lateMinutes = \App\Models\ShiftTemplate::computeLateMinutes(
                $validated['tanggal'],
                $schedule->jam_mulai,
                $now,
                (int) ($schedule->grace_period_menit ?? 0),
                $schedule->jam_selesai
            );
        }

        $payload = [
            'status'              => $mappedStatus,
            'presensi_status'     => $validated['presensi_status'],
            'foto_bukti'          => $path,
            'presensi_at'         => $now,
            'presensi_lat'        => $lat,
            'presensi_lng'        => $lng,
            'presensi_distance_m' => $distance,
            'presensi_catatan'    => $validated['catatan'] ?? null,
        ];

        if (\Illuminate\Support\Facades\Schema::hasColumn('shift_schedules', 'late_minutes')) {
            $payload['late_minutes'] = $lateMinutes;
        }

        if (\Illuminate\Support\Facades\Schema::hasColumn('shift_schedules', 'gps_accuracy')) {
            $payload['gps_accuracy'] = round($accuracy, 2);
            $payload['gps_sample_count'] = $samples;
            $payload['gps_captured_at'] = $capturedAt;
            $payload['location_validation_status'] = $validationStatus;
        }

        if ($schedule) {
            $schedule->update($payload);
        } else {
            $defaultKode = $validated['presensi_status'] === 'training' ? 'T' : 'P';
            $tpl = \Illuminate\Support\Facades\Schema::hasTable('shift_templates')
                ? (\App\Models\ShiftTemplate::active()->forShop($shop->id)->whereRaw('UPPER(kode) = ?', [$defaultKode])->orderBy('urutan')->first()
                    ?? \App\Models\ShiftTemplate::active()->forShop($shop->id)->orderBy('urutan')->first())
                : null;

            $snapKode  = $tpl ? strtoupper($tpl->kode) : $defaultKode;
            $snapShift = (int) ($tpl?->shift_ke ?? 1);
            $snapStart = $tpl?->jam_mulai ?? ($defaultKode === 'T' ? '08:00:00' : '06:00:00');
            $snapEnd   = $tpl?->jam_selesai ?? ($defaultKode === 'T' ? '16:00:00' : '14:00:00');
            $snapDur   = $tpl?->durasi_jam ?? \App\Models\ShiftTemplate::calculateDurationHours($snapStart, $snapEnd);
            $snapGrace = (int) ($tpl?->grace_period_menit ?? 0);

            if (\Illuminate\Support\Facades\Schema::hasColumn('shift_schedules', 'late_minutes') && in_array($mappedStatus, ['hadir', 'training'], true)) {
                $payload['late_minutes'] = \App\Models\ShiftTemplate::computeLateMinutes(
                    $validated['tanggal'],
                    $snapStart,
                    $now,
                    $snapGrace,
                    $snapEnd
                );
            }

            $createAttrs = array_merge($payload, [
                'shop_id'     => $shop->id,
                'operator_id' => $operator->id,
                'tanggal'     => $validated['tanggal'],
                'kode_shift'  => $snapKode,
                'shift_ke'    => $snapShift,
                'jam_mulai'   => $snapStart,
                'jam_selesai' => $snapEnd,
            ]);
            if (\Illuminate\Support\Facades\Schema::hasColumn('shift_schedules', 'shift_template_id')) {
                $createAttrs['shift_template_id'] = $tpl?->id;
                $createAttrs['durasi_jam'] = $snapDur;
                $createAttrs['grace_period_menit'] = $snapGrace;
            }

            $schedule = ShiftSchedule::create($createAttrs);
        }

        $this->logPresensiAudit(
            'PRESENSI_ACCEPTED',
            $shop->id,
            "Presensi {$validated['presensi_status']} diterima (jarak: " . ($distance ?? '-') . "m, akurasi: ±{$accRounded}m, sampel: {$samples}).",
            $schedule->id
        );

        $distLabel = $distance !== null ? " (Jarak: {$distance} m, Akurasi: ±{$accRounded} m)" : '';
        return redirect()
            ->route('operator.presensi', ['bulan' => Carbon::parse($validated['tanggal'])->format('Y-m')])
            ->with('success', 'Presensi ' . strtoupper($validated['presensi_status']) . ' berhasil direkam pada ' . $now->timezone('Asia/Jakarta')->format('d M Y, H:i:s') . ' WIB' . $distLabel . '.');
    }

    private function logPresensiAudit(string $action, int $shopId, string $description, ?int $modelId = null): void
    {
        if (class_exists(\App\Models\AuditLog::class) && \Illuminate\Support\Facades\Schema::hasTable('audit_logs')) {
            \App\Models\AuditLog::log(
                action: $action,
                modelType: 'ShiftSchedule',
                modelId: $modelId,
                description: $description,
                shopId: $shopId
            );
        }
    }
}
