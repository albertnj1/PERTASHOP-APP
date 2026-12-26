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

        $selectedMonth = $request->input('bulan', Carbon::now()->format('Y-m'));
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
        $gajiKotorBerjalan = floatval($opSalary['gaji_kotor'] ?? 0);
        $kurangSetoranPotongan = floatval($opSalary['kurang_setoran'] ?? 0);
        $kurangSetoranTotal = floatval($opSalary['kurang_setoran_total'] ?? $kurangSetoranPotongan);
        $potonganKasbon = floatval($opSalary['potongan_kasbon'] ?? 0);
        $estimasiBersih = $gajiKotorBerjalan - ($potonganKasbon + $kurangSetoranPotongan);

        $runningSalary = [
            'is_final'                      => (bool) ($runningPayrollAll['is_final'] ?? false),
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
            'runningSalary',
            'selectedMonth',
            'year',
            'month'
        ));
    }

    public function exportSlipPdf(PayrollDetail $payrollDetail)
    {
        $operator = Auth::user()->operator;

        if (!$operator || $payrollDetail->operator_id !== $operator->id) {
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
     * Simpan presensi operator dengan bukti foto wajib, waktu real-time, dan validasi GPS radius 50m.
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

        $validated = $request->validate([
            'tanggal'         => 'required|date',
            'presensi_status' => 'required|in:hadir,izin,lembur,training',
            'foto_bukti'      => 'required|image|mimes:jpeg,png,jpg|max:4096',
            'latitude'        => 'required|numeric|between:-90,90',
            'longitude'       => 'required|numeric|between:-180,180',
            'catatan'         => 'nullable|string|max:500',
        ], [
            'foto_bukti.required' => 'Wajib mengunggah / mengambil foto bukti kehadiran.',
            'latitude.required'   => 'Lokasi GPS perangkat wajib aktif untuk melakukan presensi.',
            'longitude.required'  => 'Lokasi GPS perangkat wajib aktif untuk melakukan presensi.',
        ]);

        $radius = (int) ($shop->radius_absen_meter ?? 50);
        $distance = $shop->distanceMetersTo((float) $validated['latitude'], (float) $validated['longitude']);

        // Validasi radius ketat (50 m) untuk Hadir & Lembur di outlet
        if (in_array($validated['presensi_status'], ['hadir', 'lembur'], true)) {
            if ($distance === null) {
                return redirect()->back()->withInput()->with('error', 'Koordinat GPS Pertashop belum diatur oleh Super Admin. Hubungi Super Admin terlebih dahulu.');
            }
            if ($distance > $radius) {
                return redirect()->back()->withInput()->with('error', "Presensi ditolak! Jarak Anda {$distance} meter dari {$shop->nama} (maksimal {$radius} meter). Silakan mendekat ke area Pertashop.");
            }
        }

        $schedule = ShiftSchedule::where('shop_id', $shop->id)
            ->where('operator_id', $operator->id)
            ->whereDate('tanggal', $validated['tanggal'])
            ->first();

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
        $payload = [
            'status'              => $mappedStatus,
            'presensi_status'     => $validated['presensi_status'],
            'foto_bukti'          => $path,
            'presensi_at'         => $now,
            'presensi_lat'        => $validated['latitude'],
            'presensi_lng'        => $validated['longitude'],
            'presensi_distance_m' => $distance,
            'presensi_catatan'    => $validated['catatan'] ?? null,
        ];

        if ($schedule) {
            $schedule->update($payload);
        } else {
            ShiftSchedule::create(array_merge($payload, [
                'shop_id'     => $shop->id,
                'operator_id' => $operator->id,
                'tanggal'     => $validated['tanggal'],
                'kode_shift'  => $validated['presensi_status'] === 'training' ? 'T' : 'P',
                'shift_ke'    => 1,
                'jam_mulai'   => '06:00',
                'jam_selesai' => '14:00',
            ]));
        }

        $distLabel = $distance !== null ? " (Jarak: {$distance} m)" : '';
        return redirect()
            ->route('operator.presensi', ['bulan' => Carbon::parse($validated['tanggal'])->format('Y-m')])
            ->with('success', 'Presensi ' . strtoupper($validated['presensi_status']) . ' berhasil direkam pada ' . $now->timezone('Asia/Jakarta')->format('d M Y, H:i:s') . ' WIB' . $distLabel . '.');
    }
}
