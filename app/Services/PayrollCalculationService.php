<?php

namespace App\Services;

use App\Models\DailyReport;
use App\Models\EmployeeLoan;
use App\Models\OvertimeRequest;
use App\Models\PayrollDailySplit;
use App\Models\PayrollDetail;
use App\Models\PayrollLoanDeduction;
use App\Models\PayrollPeriod;
use App\Models\PayrollSystem;
use App\Models\ShiftSchedule;
use App\Models\AttendanceRecap;
use App\Models\Shop;
use App\Models\ShortfallSettlement;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class PayrollCalculationService
{
    /**
     * Generate atau re-generate payroll untuk 1 toko 1 bulan.
     * Jika periode sudah ada dan statusnya 'final', throw exception.
     * Jika periode sudah ada dan statusnya 'draft', hapus data lama & generate ulang.
     *
     * @return PayrollPeriod
     * @throws \Exception
     */
    public function generate(int $shopId, int $bulan, int $tahun, ?int $generatedBy = null, ?array $selectedOperatorIds = null): PayrollPeriod
    {
        // 1. Ambil sistem penggajian aktif untuk toko ini (atau buat default sesuai cabang jika belum ada)
        $payrollSystem = PayrollSystem::with('shop')
            ->where('shop_id', $shopId)
            ->where('aktif', true)
            ->latest()
            ->first();

        if (!$payrollSystem) {
            $shop = Shop::findOrFail($shopId);
            $defaults = $shop->getDefaultPayrollNominals();
            $payrollSystem = PayrollSystem::create(array_merge($defaults, [
                'shop_id'     => $shopId,
                'nama_sistem' => 'Sistem ' . $shop->nama,
                'aktif'       => true,
            ]));
        } else {
            $shop = $payrollSystem->shop ?? Shop::findOrFail($shopId);
        }

        // 2. Cek apakah periode sudah ada
        $existingPeriod = PayrollPeriod::where('shop_id', $shopId)
            ->where('bulan', $bulan)
            ->where('tahun', $tahun)
            ->first();

        if ($existingPeriod && $existingPeriod->isFinal()) {
            throw new \Exception("Periode gaji {$existingPeriod->periode_label} sudah difinalisasi dan tidak bisa di-generate ulang.");
        }

        // 3. Ambil semua daily_reports toko ini di bulan tsb
        $dailyReports = DailyReport::with(['operator', 'testPumps', 'incomings', 'spendings', 'periods'])
            ->where('shop_id', $shopId)
            ->whereYear('created_at', $tahun)
            ->whereMonth('created_at', $bulan)
            ->orderBy('created_at')
            ->get();

        if ($dailyReports->isEmpty()) {
            throw new \Exception("Tidak ada data laporan harian untuk toko ini di periode {$bulan}/{$tahun}.");
        }

        // 4. Ambil operator bertugas di cabang ini — otomatis dari shop_id atau sesuai operator_ids[] yang dipilih
        $shopOperatorIds = \App\Models\Operator::where('shop_id', $shopId)->pluck('id')->unique();

        if ($selectedOperatorIds !== null) {
            $requested = collect($selectedOperatorIds)->map(fn ($id) => (int) $id)->filter()->unique();
            $operatorIds = $shopOperatorIds->intersect($requested)->values();
            if ($operatorIds->isEmpty()) {
                throw new \Exception("Pilih minimal 1 operator yang terdaftar di cabang ini untuk menghitung gaji.");
            }
        } else {
            $operatorIds = $shopOperatorIds;

            // Fallback: ambil operator yang tercatat di laporan harian bulan ini
            //           (misal operator lintas cabang yang tidak di-assign di tabel operators)
            if ($operatorIds->isEmpty()) {
                $operatorIds = $dailyReports->pluck('operator_id')->filter()->unique();
            }

            if ($operatorIds->isEmpty()) {
                throw new \Exception("Belum ada operator yang terdaftar untuk cabang ini di periode {$bulan}/{$tahun}.");
            }
        }

        // 5. Ambil shift schedules bulan ini yang berstatus kerja (hadir / dijadwalkan / training)
        //    Status libur, alpha, izin, sakit tidak dihitung sebagai hari masuk kerja.
        $shiftSchedules = ShiftSchedule::where('shop_id', $shopId)
            ->whereYear('tanggal', $tahun)
            ->whereMonth('tanggal', $bulan)
            ->whereIn('operator_id', $operatorIds)
            ->whereIn('status', ['hadir', 'dijadwalkan', 'training'])
            ->get()
            ->groupBy(fn($s) => $s->tanggal->format('Y-m-d'));

        // 6. Kalkulasi per hari
        // Format: [operator_id => ['liter' => 0.0, 'hari' => 0, 'jam_lembur' => 0.0]]
        $operatorTotals = [];
        $recordedWorkDates = [];
        foreach ($operatorIds as $opId) {
            $operatorTotals[$opId] = ['liter' => 0.0, 'hari' => 0, 'jam_lembur' => 0.0];
            $recordedWorkDates[$opId] = [];
        }

        $dailySplitsData = [];
        $totalPenjualanLiter = 0.0;

        $reportsPerDateCount = $dailyReports->groupBy(function ($r) {
            return $r->report_date
                ? Carbon::parse($r->report_date)->format('Y-m-d')
                : Carbon::parse($r->created_at)->format('Y-m-d');
        })->map->count();

        foreach ($dailyReports as $report) {
            $tanggalStr = $report->report_date
                ? Carbon::parse($report->report_date)->format('Y-m-d')
                : Carbon::parse($report->created_at)->format('Y-m-d');

            $volumeAktual  = floatval($report->volume_penjualan_aktual);
            $lossesGain    = floatval($report->losses_gain);
            $volDihitung   = $payrollSystem->hitungVolumeDihitung($volumeAktual, $lossesGain, $tanggalStr);
            $volDihitung   = max(0.0, $volDihitung); // tidak boleh negatif

            $totalPenjualanLiter += $volDihitung;

            // Cari operator yang bertugas hari ini di toko ini
            $shiftHariIni = $shiftSchedules->get($tanggalStr, collect());
            $isMultiReportSameDay = $reportsPerDateCount->get($tanggalStr, 0) > 1;

            // Jika tidak ada jadwal shift ATAU masing-masing operator input laporan per shift (>1 laporan di hari yang sama),
            // langsung catat penjualan ke operator pembuat laporan tanpa split ulang.
            if ($shiftHariIni->isEmpty() || $isMultiReportSameDay) {
                $opIdHariIni = $report->operator_id;
                if (isset($operatorTotals[$opIdHariIni])) {
                    $this->tambahSplitHariPenuh($dailySplitsData, $operatorTotals, $recordedWorkDates, $opIdHariIni, $tanggalStr, $volumeAktual, $volDihitung);
                }
                continue;
            }

            if ($payrollSystem->metode_split === 'per_hari_penuh') {
                $this->splitPerHariPenuh($dailySplitsData, $operatorTotals, $recordedWorkDates, $shiftHariIni, $tanggalStr, $volumeAktual, $volDihitung, $shop);
            } else {
                $this->splitProporsionalJam($dailySplitsData, $operatorTotals, $recordedWorkDates, $shiftHariIni, $tanggalStr, $volumeAktual, $volDihitung, $shop);
            }
        }

        // Hitung juga hari hadir / training dari ShiftSchedule jika belum tercatat dari DailyReport
        foreach ($shiftSchedules as $tanggalStr => $shifts) {
            foreach ($shifts as $s) {
                if (in_array($s->status, ['hadir', 'training'], true) && isset($operatorTotals[$s->operator_id])) {
                    $this->recordOperatorAttendanceDay($operatorTotals, $recordedWorkDates, (int) $s->operator_id, $tanggalStr, 8.0);
                }
            }
        }

        // 7. Ambil data kehadiran & savings untuk auto-suggest
        $attendanceRecaps = AttendanceRecap::where('shop_id', $shopId)
            ->where('bulan', $bulan)
            ->where('tahun', $tahun)
            ->whereIn('operator_id', $operatorIds)
            ->get()
            ->keyBy('operator_id');

        $savingsTotals = DB::table('employee_savings')
            ->whereIn('operator_id', $operatorIds)
            ->where('jenis', 'setoran')
            ->whereYear('tanggal', $tahun)
            ->whereMonth('tanggal', $bulan)
            ->groupBy('operator_id')
            ->select('operator_id', DB::raw('SUM(jumlah) as total'))
            ->get()
            ->keyBy('operator_id');

        // 7. Ambil kasbon aktif operator yang berstatus approved / active dan sisa_pokok > 0
        $activeLoansByOperator = EmployeeLoan::whereIn('operator_id', $operatorIds)
            ->whereIn('status', ['approved', 'active'])
            ->where('sisa_pokok', '>', 0)
            ->orderBy('tanggal', 'asc')
            ->get()
            ->groupBy('operator_id');

        $loanDeductionsPlan = [];
        $loanTotals = [];

        foreach ($operatorIds as $opId) {
            $loans = $activeLoansByOperator->get($opId, collect());
            $opDeductionList = [];
            $totalOpDeduction = 0.0;

            foreach ($loans as $loan) {
                $sisaPokok = floatval($loan->sisa_pokok > 0 ? $loan->sisa_pokok : $loan->jumlah);
                if ($sisaPokok <= 0) {
                    continue;
                }

                $tenor = max(1, (int) ($loan->tenor_bulan ?: 1));
                $nominalAngsuran = floatval($loan->nominal_angsuran > 0 ? $loan->nominal_angsuran : round($loan->jumlah / $tenor, 2));
                $potongan = min($nominalAngsuran, $sisaPokok);
                $cicilanKe = min($tenor, (int) $loan->angsuran_ke + 1);
                $sisaSetelah = max(0, $sisaPokok - $potongan);

                $opDeductionList[] = [
                    'loan'               => $loan,
                    'cicilan_ke'         => $cicilanKe,
                    'total_tenor'        => $tenor,
                    'nominal_potongan'   => $potongan,
                    'sisa_pokok_sebelum' => $sisaPokok,
                    'sisa_pokok_setelah' => $sisaSetelah,
                ];

                $totalOpDeduction += $potongan;
            }

            $loanDeductionsPlan[$opId] = $opDeductionList;
            $loanTotals[$opId] = $totalOpDeduction;
        }

        // 8. Wrap dalam DB transaction
        return DB::transaction(function () use (
            $existingPeriod, $shopId, $bulan, $tahun, $payrollSystem,
            $operatorTotals, $dailySplitsData, $totalPenjualanLiter,
            $attendanceRecaps, $savingsTotals, $loanTotals, $loanDeductionsPlan, $generatedBy,
            $shiftSchedules
        ) {
            // Hapus periode lama jika ada (draft)
            if ($existingPeriod) {
                $existingPeriod->dailySplits()->delete();
                $existingPeriod->loanDeductions()->delete();
                $existingPeriod->details()->delete();
                $existingPeriod->delete();
            }

            // Buat payroll_period baru
            $period = PayrollPeriod::create([
                'shop_id'               => $shopId,
                'payroll_system_id'     => $payrollSystem->id,
                'bulan'                 => $bulan,
                'tahun'                 => $tahun,
                'status'                => 'draft',
                'total_penjualan_liter' => $totalPenjualanLiter,
                'generated_at'          => now(),
                'generated_by'          => $generatedBy,
            ]);

            // Simpan daily splits
            foreach ($dailySplitsData as $splitRow) {
                PayrollDailySplit::create(array_merge($splitRow, [
                    'payroll_period_id' => $period->id,
                ]));
            }

            // Auto-pull kurang setoran per operator dari daily_reports di bulan & tahun berjalan
            $dailyReportsInPeriod = DailyReport::where('shop_id', $shopId)
                ->whereYear('created_at', $tahun)
                ->whereMonth('created_at', $bulan)
                ->get();

            $kurangSetoranPerOperator = [];
            foreach ($dailyReportsInPeriod as $dr) {
                if ($dr->operator_id && $dr->selisih_setoran < 0) {
                    $opId = $dr->operator_id;
                    $kurangSetoranPerOperator[$opId] = ($kurangSetoranPerOperator[$opId] ?? 0) + abs($dr->selisih_setoran);
                }
            }

            // Pembagi hari kerja efektif (HK) bulanan untuk skema Hibrid: jumlah hari bulan - jatah_libur (default 4)
            ShortfallSettlement::ensureSchema();
        $shortfallSettlements = ShortfallSettlement::where('shop_id', $shopId)
            ->where('bulan', $bulan)
            ->where('tahun', $tahun)
            ->get()
            ->keyBy('operator_id');

        $hkBulanIni = $payrollSystem->hitungHariKerjaEfektif($tahun, $bulan);

            // Ambil data lembur yang sudah disetujui (baik penugasan Super Admin maupun pengajuan operator yang disetujui)
            $approvedOvertimeByOp = [];
            if (Schema::hasTable('overtime_requests')) {
                $overtimeRequests = OvertimeRequest::where('shop_id', $shopId)
                    ->where('status', 'approved')
                    ->whereYear('tanggal', $tahun)
                    ->whereMonth('tanggal', $bulan)
                    ->get();

                foreach ($overtimeRequests as $ot) {
                    $otOpId = (int) $ot->operator_id;
                    $jenis  = $ot->jenis === 'hari_raya' ? 'hari_raya' : 'biasa';
                    if (!isset($approvedOvertimeByOp[$otOpId])) {
                        $approvedOvertimeByOp[$otOpId] = ['biasa' => 0.0, 'hari_raya' => 0.0];
                    }
                    $approvedOvertimeByOp[$otOpId][$jenis] += floatval($ot->jam_lembur ?? 0);
                }
            }

            // Buat payroll_detail per operator
            foreach ($operatorTotals as $opId => $totals) {
                $literBagian = round($totals['liter'], 3);
                $tipeSkema   = $payrollSystem->tipe_skema ?? (
                    ($payrollSystem->ada_gaji_pokok && $payrollSystem->ada_rate_per_liter) ? 'hibrid' :
                    ($payrollSystem->ada_gaji_pokok ? 'gaji_pokok_murni' : 'komisi_murni')
                );

                // 1. Komisi per Liter (Gaji Variable)
                // Berlaku untuk: 'komisi_murni' dan 'hibrid'
                // Desimal murni — tidak ada round() di sini.
                if (in_array($tipeSkema, ['komisi_murni', 'hibrid'])) {
                    $ratePerLiter = ($payrollSystem->ada_rate_per_liter ?? true) ? floatval($payrollSystem->rate_per_liter) : 0.0;
                    $gajiVariable = $literBagian * $ratePerLiter;
                } else {
                    // Skema 'gaji_pokok_murni': Tanpa komisi liter
                    $ratePerLiter = 0.0;
                    $gajiVariable = 0.0;
                }

                // 2. Gaji Pokok & Lembur (hanya dari penugasan Super Admin atau pengajuan izin lembur yang disetujui)
                // Bekerja > 8 jam tanpa penugasan atau izin lembur yang disetujui TIDAK dihitung lembur.
                // Desimal murni — tidak ada round() di sini.
                $nominalGajiPokok = floatval($payrollSystem->nominal_gaji_pokok ?? 0);
                $rateHarian       = $hkBulanIni > 0 ? ($nominalGajiPokok / $hkBulanIni) : 0.0;
                $rateJam          = $rateHarian / 8.0;

                if ($tipeSkema === 'hibrid' && ($payrollSystem->ada_gaji_pokok ?? true)) {
                    // Hibrid:
                    //   Rate_Harian = Nominal_Gaji_Pokok / HK (Hari Bulan - Jatah Libur)
                    //   Gaji_Pokok  = Rate_Harian × Total_Hari_Hadir
                    $gajiPokok = $rateHarian * $totals['hari'];
                } elseif ($tipeSkema === 'gaji_pokok_murni' && ($payrollSystem->ada_gaji_pokok ?? true)) {
                    if ($payrollSystem->metode_split === 'flat_bulanan_prorata_hari') {
                        $gajiPokok = $rateHarian * $totals['hari'];
                    } else {
                        $gajiPokok = $nominalGajiPokok;
                    }
                } else {
                    // Skema 'komisi_murni': Tanpa gaji pokok
                    $gajiPokok = 0.0;
                }

                $jamLemburBiasa     = floatval($approvedOvertimeByOp[$opId]['biasa'] ?? 0.0);
                $jamLemburHariRaya  = floatval($approvedOvertimeByOp[$opId]['hari_raya'] ?? 0.0);
                $lemburBiasa        = $jamLemburBiasa * $rateJam;
                $lemburHariRaya     = $jamLemburHariRaya * $rateJam;

                // === Uang Transport ===
                // Dihitung per hari kerja, TIDAK masuk basis prorata potongan alpha.
                // Desimal murni.
                $rateTransport = floatval($payrollSystem->rate_transport_per_hari ?? 0);
                $uangTransport = $totals['hari'] * $rateTransport;

                // === Potongan Alpha (Dinamis atau Nominal Tetap) ===
                // Khusus Hibrid: tidak ada potongan alpha ganda karena hari hadir sudah
                // otomatis menghitung Gaji_Pokok = Hari_Hadir × Rate_Harian.
                $recap = $attendanceRecaps->get($opId);
                $jumlahAlpha = $recap ? intval($recap->total_alpha) : 0;

                if ($tipeSkema === 'hibrid') {
                    $potonganAlpha = 0.0;
                } else {
                    $metodePotonganAlpha = $payrollSystem->metode_potongan_alpha ?? 'nominal_tetap';
                    if ($metodePotonganAlpha === 'prorata_gaji_pokok') {
                        // Potongan Alpha Dinamis:
                        // Rate_Harian = (Gaji_Pokok + Gaji_Variable) / HK_Bulan_Ini (Hari Bulan - Jatah Libur)
                        // Potongan_Alpha = Jumlah_Hari_Alpha × Rate_Harian
                        // Catatan: uang_transport TIDAK ikut ke basis prorata (komponen terpisah)
                        $basisGaji         = $gajiPokok + $gajiVariable; // Tanpa transport
                        $rateHarianDinamis = $hkBulanIni > 0 ? ($basisGaji / $hkBulanIni) : 0.0;
                        $potonganAlpha     = $jumlahAlpha * $rateHarianDinamis;
                    } else {
                        // Potongan Alpha Nominal Tetap (default, backward-compatible)
                        $potonganAlpha = $jumlahAlpha * floatval($payrollSystem->potongan_per_hari_alpha);
                    }
                }

                // Auto-pull kurang setoran sesuai keputusan Admin/Super Admin (default menunggu_keputusan = 0)
                ShortfallSettlement::ensureSchema();
                $settlementRow = ShortfallSettlement::where('shop_id', $shopId)
                    ->where('operator_id', $opId)
                    ->where('bulan', $bulan)
                    ->where('tahun', $tahun)
                    ->first();
                $kurangSetoranRaw = floatval($kurangSetoranPerOperator[$opId] ?? 0.0);
                $resolvedShortfall = ShortfallSettlement::resolveCalculation($kurangSetoranRaw, $settlementRow);
                $kurangSetoran = floatval($resolvedShortfall['potongan_gaji']);

                // Auto-pull tabungan setoran (desimal murni)
                $tabunganSetoran = $savingsTotals->get($opId) ? floatval($savingsTotals->get($opId)->total) : 0.0;

                // Auto-pull potongan hutang / kasbon yang sudah APPROVED / ACTIVE (desimal murni)
                $potonganHutang  = floatval($loanTotals[$opId] ?? 0.0);

                // Hitung total keterlambatan & potongan telat (jika diaktifkan pada skema penggajian)
                $totalMenitTelat = $this->sumOperatorLateMinutes($shiftSchedules, $opId);
                $potonganTelat = (($payrollSystem->potongan_telat_aktif ?? false) && $totalMenitTelat > 0 && $rateJam > 0)
                    ? (($totalMenitTelat / 60.0) * $rateJam)
                    : 0.0;

                // THP = (Gaji_Pokok + Gaji_Variable + Uang_Transport + Lembur + Lembur_Hari_Raya) - Total_Potongan
                // Desimal murni — tidak ada round() di sini. Pembulatan hanya di tampilan.
                $gajiKotor     = $gajiPokok + $gajiVariable + $uangTransport + $lemburBiasa + $lemburHariRaya;
                $totalPotongan = $potonganAlpha + $kurangSetoran + $tabunganSetoran + $potonganHutang + $potonganTelat;
                $thp           = $gajiKotor - $totalPotongan;
                $sisaKurangBayar = $thp < 0 ? abs($thp) : 0.0;

                $detail = PayrollDetail::create([
                    'payroll_period_id'     => $period->id,
                    'operator_id'           => $opId,
                    'total_hari_kerja'      => $totals['hari'],
                    'liter_bagian'          => $literBagian,
                    'gaji_variable'         => $gajiVariable,
                    'gaji_pokok'            => $gajiPokok,
                    'lembur'                => $lemburBiasa,
                    'lembur_hari_raya'      => $lemburHariRaya,
                    'bonus'                 => 0,
                    'thr'                   => 0,
                    'uang_transport'        => $uangTransport,
                    'potongan_tidak_masuk'  => $potonganAlpha,
                    'potongan_telat'        => $potonganTelat,
                    'total_menit_telat'     => $totalMenitTelat,
                    'kurang_setoran'        => $kurangSetoran,
                    'tabungan_gaji'         => 0,
                    'tabungan_setoran'      => $tabunganSetoran,
                    'potongan_hutang'       => $potonganHutang,
                    'take_home_pay'         => $thp,
                    'sisa_kurang_bayar'     => $sisaKurangBayar,
                ]);

                // Simpan snapshot pemotongan cicilan kasbon (draft)
                if (!empty($loanDeductionsPlan[$opId])) {
                    foreach ($loanDeductionsPlan[$opId] as $plan) {
                        PayrollLoanDeduction::create([
                            'payroll_period_id'  => $period->id,
                            'payroll_detail_id'  => $detail->id,
                            'employee_loan_id'   => $plan['loan']->id,
                            'cicilan_ke'         => $plan['cicilan_ke'],
                            'total_tenor'        => $plan['total_tenor'],
                            'nominal_potongan'   => $plan['nominal_potongan'],
                            'sisa_pokok_sebelum' => $plan['sisa_pokok_sebelum'],
                            'sisa_pokok_setelah' => $plan['sisa_pokok_setelah'],
                            'is_finalized'       => false,
                        ]);
                    }
                }
            }

            return $period->load(['details.operator.user', 'payrollSystem', 'shop']);
        });
    }

    /**
     * Kunci dan realisasikan pemotongan cicilan kasbon saat Payroll di-finalisasi.
     * Bersifat idempotent: hanya memproses record yang belum di-finalisasi.
     */
    public function finalizePayrollLoans(PayrollPeriod $period): void
    {
        DB::transaction(function () use ($period) {
            $deductions = PayrollLoanDeduction::where('payroll_period_id', $period->id)
                ->where('is_finalized', false)
                ->with('employeeLoan')
                ->get();

            foreach ($deductions as $deduction) {
                $loan = $deduction->employeeLoan;
                if ($loan) {
                    $newSisaPokok = max(0, floatval($loan->sisa_pokok) - floatval($deduction->nominal_potongan));
                    $newAngsuranKe = (int) $deduction->cicilan_ke;
                    $newStatus = $newSisaPokok <= 0 ? 'lunas' : 'active';

                    $loan->update([
                        'angsuran_ke' => $newAngsuranKe,
                        'sisa_pokok'  => $newSisaPokok,
                        'status'      => $newStatus,
                    ]);
                }

                $deduction->update(['is_finalized' => true]);
            }
        });
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Private Helpers
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * Metode split "per_hari_penuh": tiap shift di hari itu dapat 100% dari
     * porsi shift tersebut. Jika ada 2 shift berbeda di 1 hari (shift 1 & shift 2),
     * masing-masing dapat 50% (dibagi rata per slot shift aktif).
     */
    private function splitPerHariPenuh(
        array &$dailySplitsData,
        array &$operatorTotals,
        array &$recordedWorkDates,
        Collection $shifts,
        string $tanggal,
        float $volumeAktual,
        float $volDihitung,
        Shop $shop
    ): void {
        // Kelompokkan per operator (1 operator bisa punya >1 shift slot di 1 hari)
        $operatorShifts = $shifts->groupBy('operator_id');
        $totalOperators = $operatorShifts->filter(fn($s, $opId) => isset($operatorTotals[$opId]))->count();

        if ($totalOperators === 0) return;

        $proporsiPerOperator = 1.0 / $totalOperators;

        foreach ($operatorShifts as $opId => $opShifts) {
            if (!isset($operatorTotals[$opId])) continue;

            $literBagian = $volDihitung * $proporsiPerOperator;
            $shiftHours  = $this->resolveOperatorShiftHours($opShifts, $tanggal, $shop);

            $dailySplitsData[] = [
                'operator_id'             => $opId,
                'tanggal'                 => $tanggal,
                'volume_penjualan_aktual' => $volumeAktual * $proporsiPerOperator,
                'volume_dihitung'         => $volDihitung * $proporsiPerOperator,
                'liter_bagian'            => $literBagian,
                'proporsi'                => $proporsiPerOperator,
                'sumber'                  => 'otomatis',
                'keterangan'              => 'Shift ke-' . $opShifts->pluck('shift_ke')->join(','),
            ];

            $operatorTotals[$opId]['liter'] += $literBagian;
            $this->recordOperatorAttendanceDay($operatorTotals, $recordedWorkDates, (int) $opId, $tanggal, $shiftHours['jam']);
        }
    }

    /**
     * Metode split "proporsional_jam_kerja": bagi liter berdasarkan
     * proporsi jam kerja masing-masing operator di hari itu.
     *
     * Skenario Sumingkir: 2 operator bertugas bergantian/bersamaan dalam 1 hari.
     * Tiap operator punya shift record sendiri dengan jam_mulai & jam_selesai.
     * Proporsi = jam_operator / total_jam_semua_operator.
     *
     * Jika jam tidak tersedia di semua shift → fallback ke split rata (tanda 'fallback').
     * Jika jam tersedia di sebagian shift → hanya yang ada jam yang dihitung proporsional;
     * yang tidak ada jam diasumsikan sama dengan rata-rata.
     */
    private function splitProporsionalJam(
        array &$dailySplitsData,
        array &$operatorTotals,
        array &$recordedWorkDates,
        Collection $shifts,
        string $tanggal,
        float $volumeAktual,
        float $volDihitung,
        Shop $shop
    ): void {
        // Kelompokkan per operator (1 operator bisa punya >1 shift slot di 1 hari)
        $operatorShifts = $shifts->groupBy('operator_id');

        // Hitung total jam kerja tiap operator
        $jamKerjaPerOp   = [];
        $totalJamKerja   = 0.0;
        $adaJam          = false;
        $jumlahOpAktif   = 0;

        foreach ($operatorShifts as $opId => $opShifts) {
            if (!isset($operatorTotals[$opId])) continue;
            $jumlahOpAktif++;

            $shiftHours = $this->resolveOperatorShiftHours($opShifts, $tanggal, $shop);
            if ($shiftHours['ada_jam']) {
                $adaJam = true;
            }

            $jamKerjaPerOp[$opId] = $shiftHours['jam'];
            $totalJamKerja       += $shiftHours['jam'];
        }

        if ($totalJamKerja <= 0 || $jumlahOpAktif === 0) return;

        foreach ($jamKerjaPerOp as $opId => $jam) {
            $proporsi    = $jam / $totalJamKerja;
            $literBagian = $volDihitung * $proporsi;
            $isFallback  = !$adaJam;

            $dailySplitsData[] = [
                'operator_id'             => $opId,
                'tanggal'                 => $tanggal,
                'volume_penjualan_aktual' => $volumeAktual * $proporsi,
                'volume_dihitung'         => $volDihitung * $proporsi,
                'liter_bagian'            => $literBagian,
                'proporsi'                => round($proporsi, 4),
                'sumber'                  => 'otomatis',
                'keterangan'              => $isFallback
                    ? round($jam, 1) . ' jam (fallback — isi jam_mulai/jam_selesai untuk presisi)'
                    : round($jam, 1) . ' jam kerja',
            ];

            $operatorTotals[$opId]['liter'] += $literBagian;
            $this->recordOperatorAttendanceDay($operatorTotals, $recordedWorkDates, (int) $opId, $tanggal, $jam);
        }
    }

    /**
     * Tambah split untuk 1 operator dengan 100% porsi (fallback saat tidak ada shift).
     */
    private function tambahSplitHariPenuh(
        array &$dailySplitsData,
        array &$operatorTotals,
        array &$recordedWorkDates,
        int $opId,
        string $tanggal,
        float $volumeAktual,
        float $volDihitung
    ): void {
        $dailySplitsData[] = [
            'operator_id'             => $opId,
            'tanggal'                 => $tanggal,
            'volume_penjualan_aktual' => $volumeAktual,
            'volume_dihitung'         => $volDihitung,
            'liter_bagian'            => $volDihitung,
            'proporsi'                => 1.0,
            'sumber'                  => 'otomatis',
            'keterangan'              => 'Operator dari laporan harian (tanpa jadwal shift)',
        ];

        $operatorTotals[$opId]['liter'] += $volDihitung;
        $this->recordOperatorAttendanceDay($operatorTotals, $recordedWorkDates, $opId, $tanggal, 8.0);
    }

    /**
     * Hitung total jam kerja operator dalam satu hari dari daftar shift-nya.
     * Jika jam_mulai / jam_selesai kosong, gunakan konfigurasi durasi shift cabang.
     *
     * @return array{jam: float, ada_jam: bool}
     */
    private function resolveOperatorShiftHours(Collection $opShifts, string $tanggal, Shop $shop): array
    {
        $shiftConfig = $shop->getShiftConfig()['shifts'] ?? [];
        $totalJam    = 0.0;
        $adaJam      = false;

        foreach ($opShifts as $shift) {
            if ($shift->jam_mulai && $shift->jam_selesai) {
                $mulai   = Carbon::parse($tanggal . ' ' . $shift->jam_mulai);
                $selesai = Carbon::parse($tanggal . ' ' . $shift->jam_selesai);
                if ($selesai->lt($mulai)) {
                    $selesai->addDay(); // lintas tengah malam
                }
                $totalJam += $mulai->diffInMinutes($selesai) / 60;
                $adaJam    = true;
            } elseif (!empty($shift->durasi_jam) && floatval($shift->durasi_jam) > 0) {
                $totalJam += floatval($shift->durasi_jam);
                $adaJam    = true;
            } else {
                $shiftKe   = (int) ($shift->shift_ke ?? 1);
                $totalJam += floatval($shiftConfig[$shiftKe]['durasi_jam'] ?? 8.0);
            }
        }

        return ['jam' => $totalJam, 'ada_jam' => $adaJam];
    }

    /**
     * Jumlahkan total keterlambatan (menit) operator dari snapshot shift_schedules bulan ini.
     */
    private function sumOperatorLateMinutes(Collection $shiftsByDate, int $opId): int
    {
        $total = 0;
        foreach ($shiftsByDate as $tanggal => $dayShifts) {
            foreach ($dayShifts as $shift) {
                if ((int) $shift->operator_id !== $opId) {
                    continue;
                }
                if (!in_array($shift->status, ['hadir', 'training'], true)) {
                    continue;
                }
                if ($shift->late_minutes !== null && (int) $shift->late_minutes > 0) {
                    $total += (int) $shift->late_minutes;
                } elseif ($shift->presensi_at && $shift->jam_mulai) {
                    $total += \App\Models\ShiftTemplate::computeLateMinutes(
                        is_string($tanggal) ? $tanggal : $shift->tanggal->format('Y-m-d'),
                        $shift->jam_mulai,
                        $shift->presensi_at,
                        (int) ($shift->grace_period_menit ?? 0),
                        $shift->jam_selesai
                    );
                }
            }
        }
        return $total;
    }

    /**
     * Catat kehadiran 1 hari kerja tepat 1 kali per tanggal.
     * Jam kerja > 8 jam tidak otomatis dihitung sebagai lembur (harus ada penugasan / izin lembur yang disetujui).
     */
    private function recordOperatorAttendanceDay(
        array &$operatorTotals,
        array &$recordedWorkDates,
        int $opId,
        string $tanggal,
        float $jamKerjaHari
    ): void {
        if (isset($recordedWorkDates[$opId][$tanggal])) {
            return;
        }

        $recordedWorkDates[$opId][$tanggal] = true;
        $operatorTotals[$opId]['hari']++;
    }

    /**
     * Hitung estimasi gaji berjalan (real-time, read-only) untuk 1 toko pada bulan/tahun berjalan.
     * Jika PayrollPeriod berstatus 'final' sudah ada, mengembalikan angka resmi dari periode tersebut.
     * Jika belum final, menghitung langsung dari DailyReport, ShiftSchedule, OvertimeRequest (approved),
     * dan cicilan EmployeeLoan aktif tanpa menulis ke database.
     */
    public function estimateRunningPayroll(int $shopId, int $bulan, int $tahun): array
    {
        $finalPeriod = PayrollPeriod::with('details')
            ->where('shop_id', $shopId)
            ->where('bulan', $bulan)
            ->where('tahun', $tahun)
            ->where('status', 'final')
            ->first();

        if ($finalPeriod) {
            $ops = [];
            $totalKotor = 0.0;
            $totalThp = 0.0;
            foreach ($finalPeriod->details as $d) {
                $kotor = floatval($d->gaji_pokok) + floatval($d->gaji_variable) + floatval($d->uang_transport)
                    + floatval($d->lembur) + floatval($d->lembur_hari_raya) + floatval($d->bonus) + floatval($d->thr);
                $thp = floatval($d->take_home_pay);
                $totalKotor += $kotor;
                $totalThp += $thp;
                $ops[(int) $d->operator_id] = [
                    'hari'             => (int) $d->total_hari_kerja,
                    'liter'            => floatval($d->liter_bagian),
                    'gaji_pokok'       => floatval($d->gaji_pokok),
                    'gaji_variable'    => floatval($d->gaji_variable),
                    'uang_transport'   => floatval($d->uang_transport),
                    'lembur'           => floatval($d->lembur),
                    'lembur_hari_raya' => floatval($d->lembur_hari_raya),
                    'gaji_kotor'       => $kotor,
                    'kurang_setoran'   => floatval($d->potongan_kurang_setoran),
                    'potongan_kasbon'  => floatval($d->potongan_hutang),
                    'potongan_alpha'   => floatval($d->potongan_alpha),
                    'thp'              => $thp,
                ];
            }
            return [
                'is_final'         => true,
                'total_gaji_kotor' => $totalKotor,
                'total_thp'        => $totalThp,
                'operators'        => $ops,
            ];
        }

        $shop = Shop::find($shopId);
        if (!$shop) {
            return ['is_final' => false, 'total_gaji_kotor' => 0.0, 'total_thp' => 0.0, 'operators' => []];
        }

        $payrollSystem = PayrollSystem::where('shop_id', $shopId)
            ->where('aktif', true)
            ->latest()
            ->first();

        if (!$payrollSystem) {
            $payrollSystem = new PayrollSystem(array_merge($shop->getDefaultPayrollNominals(), [
                'shop_id'     => $shopId,
                'nama_sistem' => 'Sistem ' . $shop->nama,
                'aktif'       => true,
            ]));
        }

        $dailyReports = DailyReport::where('shop_id', $shopId)
            ->whereYear('created_at', $tahun)
            ->whereMonth('created_at', $bulan)
            ->orderBy('created_at')
            ->get();

        $operatorIds = \App\Models\Operator::where('shop_id', $shopId)->pluck('id')->unique();
        if ($operatorIds->isEmpty()) {
            $operatorIds = $dailyReports->pluck('operator_id')->filter()->unique();
        }
        if ($operatorIds->isEmpty()) {
            return ['is_final' => false, 'total_gaji_kotor' => 0.0, 'total_thp' => 0.0, 'operators' => []];
        }

        $shiftSchedules = ShiftSchedule::where('shop_id', $shopId)
            ->whereYear('tanggal', $tahun)
            ->whereMonth('tanggal', $bulan)
            ->whereIn('operator_id', $operatorIds)
            ->whereIn('status', ['hadir', 'dijadwalkan', 'training'])
            ->get()
            ->groupBy(fn($s) => $s->tanggal->format('Y-m-d'));

        $operatorTotals = [];
        $recordedWorkDates = [];
        foreach ($operatorIds as $opId) {
            $operatorTotals[$opId] = ['liter' => 0.0, 'hari' => 0, 'jam_lembur' => 0.0];
            $recordedWorkDates[$opId] = [];
        }

        $reportsPerDateCount = $dailyReports->groupBy(function ($r) {
            return $r->report_date
                ? Carbon::parse($r->report_date)->format('Y-m-d')
                : Carbon::parse($r->created_at)->format('Y-m-d');
        })->map->count();

        $dummySplits = [];
        foreach ($dailyReports as $report) {
            $tanggalStr   = $report->report_date
                ? Carbon::parse($report->report_date)->format('Y-m-d')
                : Carbon::parse($report->created_at)->format('Y-m-d');
            $volumeAktual = floatval($report->volume_penjualan_aktual);
            $lossesGain   = floatval($report->losses_gain);
            $volDihitung  = max(0.0, $payrollSystem->hitungVolumeDihitung($volumeAktual, $lossesGain, $tanggalStr));
            $shiftHariIni = $shiftSchedules->get($tanggalStr, collect());
            $isMultiReportSameDay = $reportsPerDateCount->get($tanggalStr, 0) > 1;

            if ($shiftHariIni->isEmpty() || $isMultiReportSameDay) {
                $opIdHariIni = $report->operator_id;
                if (isset($operatorTotals[$opIdHariIni])) {
                    $this->tambahSplitHariPenuh($dummySplits, $operatorTotals, $recordedWorkDates, $opIdHariIni, $tanggalStr, $volumeAktual, $volDihitung);
                }
                continue;
            }

            if ($payrollSystem->metode_split === 'per_hari_penuh') {
                $this->splitPerHariPenuh($dummySplits, $operatorTotals, $recordedWorkDates, $shiftHariIni, $tanggalStr, $volumeAktual, $volDihitung, $shop);
            } else {
                $this->splitProporsionalJam($dummySplits, $operatorTotals, $recordedWorkDates, $shiftHariIni, $tanggalStr, $volumeAktual, $volDihitung, $shop);
            }
        }

        // Hitung juga hari hadir / training dari ShiftSchedule jika belum tercatat dari DailyReport
        foreach ($shiftSchedules as $tanggalStr => $shifts) {
            foreach ($shifts as $s) {
                if (in_array($s->status, ['hadir', 'training'], true) && isset($operatorTotals[$s->operator_id])) {
                    $this->recordOperatorAttendanceDay($operatorTotals, $recordedWorkDates, (int) $s->operator_id, $tanggalStr, 8.0);
                }
            }
        }

        $kurangSetoranPerOperator = [];
        foreach ($dailyReports as $dr) {
            if ($dr->operator_id && $dr->selisih_setoran < 0) {
                $opId = (int) $dr->operator_id;
                $kurangSetoranPerOperator[$opId] = ($kurangSetoranPerOperator[$opId] ?? 0.0) + abs(floatval($dr->selisih_setoran));
            }
        }

        $approvedOvertimeByOp = [];
        if (Schema::hasTable('overtime_requests')) {
            $overtimeRequests = OvertimeRequest::where('shop_id', $shopId)
                ->where('status', 'approved')
                ->whereYear('tanggal', $tahun)
                ->whereMonth('tanggal', $bulan)
                ->get();
            foreach ($overtimeRequests as $ot) {
                $otOpId = (int) $ot->operator_id;
                $jenis  = $ot->jenis === 'hari_raya' ? 'hari_raya' : 'biasa';
                if (!isset($approvedOvertimeByOp[$otOpId])) {
                    $approvedOvertimeByOp[$otOpId] = ['biasa' => 0.0, 'hari_raya' => 0.0];
                }
                $approvedOvertimeByOp[$otOpId][$jenis] += floatval($ot->jam_lembur ?? 0);
            }
        }

        $attendanceRecaps = AttendanceRecap::where('shop_id', $shopId)
            ->where('bulan', $bulan)
            ->where('tahun', $tahun)
            ->get()
            ->keyBy('operator_id');

        $activeLoansByOperator = EmployeeLoan::whereIn('operator_id', $operatorIds)
            ->where('status', 'approved')
            ->where('sisa_pokok', '>', 0)
            ->get()
            ->groupBy('operator_id');

        ShortfallSettlement::ensureSchema();
        $shortfallSettlements = ShortfallSettlement::where('shop_id', $shopId)
            ->where('bulan', $bulan)
            ->where('tahun', $tahun)
            ->get()
            ->keyBy('operator_id');

        $hkBulanIni = $payrollSystem->hitungHariKerjaEfektif($tahun, $bulan);
        $tipeSkema  = $payrollSystem->tipe_skema ?? 'komisi_murni';

        $ops = [];
        $totalKotorAll = 0.0;
        $totalThpAll = 0.0;

        foreach ($operatorTotals as $opId => $totals) {
            $literBagian = $totals['liter'];
            $gajiVariable = in_array($tipeSkema, ['komisi_murni', 'hibrid'])
                ? $literBagian * (($payrollSystem->ada_rate_per_liter ?? true) ? floatval($payrollSystem->rate_per_liter) : 0.0)
                : 0.0;

            $nominalGajiPokok = floatval($payrollSystem->nominal_gaji_pokok ?? 0);
            $rateHarian       = $hkBulanIni > 0 ? ($nominalGajiPokok / $hkBulanIni) : 0.0;
            $rateJam          = $rateHarian / 8.0;

            if ($tipeSkema === 'hibrid' && ($payrollSystem->ada_gaji_pokok ?? true)) {
                $gajiPokok = $rateHarian * $totals['hari'];
            } elseif ($tipeSkema === 'gaji_pokok_murni' && ($payrollSystem->ada_gaji_pokok ?? true)) {
                $gajiPokok = ($payrollSystem->metode_split === 'flat_bulanan_prorata_hari')
                    ? ($rateHarian * $totals['hari'])
                    : $nominalGajiPokok;
            } else {
                $gajiPokok = 0.0;
            }

            $lemburBiasa    = floatval($approvedOvertimeByOp[$opId]['biasa'] ?? 0.0) * $rateJam;
            $lemburHariRaya = floatval($approvedOvertimeByOp[$opId]['hari_raya'] ?? 0.0) * $rateJam;
            $uangTransport  = $totals['hari'] * floatval($payrollSystem->rate_transport_per_hari ?? 0);

            $recap       = $attendanceRecaps->get($opId);
            $jumlahAlpha = $recap ? intval($recap->total_alpha) : 0;
            if ($tipeSkema === 'hibrid') {
                $potonganAlpha = 0.0;
            } else {
                $potonganAlpha = ($payrollSystem->metode_split === 'flat_bulanan_prorata_hari')
                    ? $jumlahAlpha * $rateHarian
                    : $jumlahAlpha * floatval($payrollSystem->potongan_alpha_per_hari ?? 0);
            }

            $kurangSetoranRaw = floatval($kurangSetoranPerOperator[$opId] ?? 0.0);
            $resolvedShortfall = ShortfallSettlement::resolveCalculation($kurangSetoranRaw, $shortfallSettlements->get($opId));
            $kurangSetoran = floatval($resolvedShortfall['potongan_gaji']);
            $potonganKasbon = 0.0;
            foreach ($activeLoansByOperator->get($opId, collect()) as $loan) {
                $sisaPokok = floatval($loan->sisa_pokok > 0 ? $loan->sisa_pokok : $loan->jumlah);
                if ($sisaPokok > 0) {
                    $tenor = max(1, (int) ($loan->tenor_bulan ?: 1));
                    $angsuran = floatval($loan->nominal_angsuran > 0 ? $loan->nominal_angsuran : round($loan->jumlah / $tenor, 2));
                    $potonganKasbon += min($angsuran, $sisaPokok);
                }
            }

            $totalMenitTelat = $this->sumOperatorLateMinutes($shiftSchedules, (int) $opId);
            $potonganTelat = (($payrollSystem->potongan_telat_aktif ?? false) && $totalMenitTelat > 0 && $rateJam > 0)
                ? (($totalMenitTelat / 60.0) * $rateJam)
                : 0.0;

            $gajiKotor = $gajiPokok + $gajiVariable + $uangTransport + $lemburBiasa + $lemburHariRaya;
            $thp       = $gajiKotor - ($potonganAlpha + $kurangSetoran + $potonganKasbon + $potonganTelat);

            $totalKotorAll += $gajiKotor;
            $totalThpAll   += $thp;

            $ops[(int) $opId] = [
                'hari'                        => (int) $totals['hari'],
                'liter'                       => $literBagian,
                'gaji_pokok'                  => $gajiPokok,
                'gaji_variable'               => $gajiVariable,
                'uang_transport'              => $uangTransport,
                'lembur'                      => $lemburBiasa,
                'lembur_hari_raya'            => $lemburHariRaya,
                'gaji_kotor'                  => $gajiKotor,
                'kurang_setoran'              => $kurangSetoran,
                'kurang_setoran_total'        => $kurangSetoranRaw,
                'kurang_setoran_metode'       => $resolvedShortfall['metode'],
                'kurang_setoran_metode_label' => $resolvedShortfall['metode_label'],
                'kurang_setoran_cicilan'      => $resolvedShortfall['nominal_cicilan'],
                'kurang_setoran_estimasi_bulan' => $resolvedShortfall['estimasi_bulan'],
                'kurang_setoran_catatan'      => $resolvedShortfall['catatan'],
                'potongan_kasbon'             => $potonganKasbon,
                'potongan_alpha'              => $potonganAlpha,
                'potongan_telat'              => $potonganTelat,
                'total_menit_telat'           => $totalMenitTelat,
                'thp'                         => $thp,
            ];
        }

        return [
            'is_final'         => false,
            'total_gaji_kotor' => $totalKotorAll,
            'total_thp'        => $totalThpAll,
            'operators'        => $ops,
        ];
    }
}
