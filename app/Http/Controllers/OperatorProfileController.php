<?php

namespace App\Http\Controllers;

use App\Models\DailyReport;
use App\Models\AttendanceRecap;
use App\Models\ShiftSchedule;
use App\Models\PayrollDetail;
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
