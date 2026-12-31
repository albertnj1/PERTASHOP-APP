<?php

namespace App\Services;

use App\Models\BackdateExcelFile;
use App\Models\Price;
use App\Models\Shop;
use Carbon\Carbon;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;

class BackdateGridTemplateService
{
    public const EXPENSE_KEYS = [
        'ongkos_bongkar',
        'listrik',
        'air',
        'internet',
        'atk',
        'cashback',
        'biaya_tf',
        'asuransi',
        'lain_lain',
        'discount',
    ];

    public static function getTemplateContext(Shop $shop, string $bulanTahun, ?int $editFileId = null): array
    {
        $shop->loadMissing(['investors.user', 'payrollSystems']);

        $periodCarbon = self::parseMonth($bulanTahun);
        $normalizedPeriod = $periodCarbon->format('Y-m');
        $daysInMonth = $periodCarbon->daysInMonth;
        $isShiftBased = $shop->isShiftBased();
        $skala = floatval($shop->skala) > 0 ? floatval($shop->skala) : 21.49;

        $activePayroll = $shop->payrollSystems()->where('aktif', true)->latest()->first()
            ?? $shop->payrollSystems()->latest()->first();

        $payrollScheme = [
            'tipe_skema' => $activePayroll->tipe_skema ?? 'komisi_murni',
            'rate_per_liter' => floatval($activePayroll->rate_per_liter ?? 200),
            'nominal_gaji_pokok' => floatval($activePayroll->nominal_gaji_pokok ?? 0),
            'perlakuan_losses_gain' => $activePayroll->perlakuan_losses_gain ?? 'losses_only',
            'nama_sistem' => $activePayroll->nama_sistem ?? 'Komisi Murni (Rp 200/L)',
        ];

        $investors = $shop->investors->map(function ($inv) {
            return [
                'id' => $inv->id,
                'nama' => $inv->user?->name ?? $inv->nama_lengkap_gelar ?? $inv->nama ?? 'Investor',
                'persentase' => floatval($inv->pivot->persentase ?? 0),
                'nominal_investasi' => floatval($inv->pivot->nominal ?? 0),
                'rekening' => trim(($inv->nama_bank ?? '') . ' ' . ($inv->no_rekening ?? '')),
            ];
        })->values()->all();

        $existingFile = null;
        if ($editFileId) {
            $existingFile = BackdateExcelFile::where('id', $editFileId)
                ->where('shop_id', $shop->id)
                ->first();
        } else {
            $existingFile = BackdateExcelFile::where('shop_id', $shop->id)
                ->where('bulan_tahun', $normalizedPeriod)
                ->latest('id')
                ->first();
        }

        // Pull opening balances only from the latest archived month strictly before this period.
        $prevFile = BackdateExcelFile::where('shop_id', $shop->id)
            ->where('bulan_tahun', '<', $normalizedPeriod)
            ->whereRaw('LENGTH(bulan_tahun) = 7')
            ->orderBy('bulan_tahun', 'desc')
            ->orderBy('id', 'desc')
            ->first();

        $prevMeta = null;
        $opening = [
            'totalisator_awal' => 0.0,
            'stok_awal' => 0.0,
            'harga_beli_stok_awal' => 0.0,
            'saldo_awal_modal' => 0.0,
            'sisa_do_awal_kl' => 0.0,
            'belum_disetor_awal' => 0.0,
        ];

        $defaultPrice = [
            'harga_beli' => 0.0,
            'harga_jual' => 0.0,
        ];

        if ($prevFile && is_array($prevFile->processing_result)) {
            $prevRes = $prevFile->processing_result;
            $prevSum = $prevRes['summary'] ?? [];
            $prevModal = $prevRes['modal_kerja'] ?? [];
            $prevSegments = $prevRes['segments'] ?? [];
            $lastSeg = !empty($prevSegments) ? end($prevSegments) : [];

            $prevTotAkhir = floatval($prevSum['totalisator_akhir'] ?? 0);
            $prevStokAkhir = floatval($prevSum['stok_akhir_aktual_liter'] ?? $prevSum['stok_akhir_teoritis_liter'] ?? 0);
            $prevHargaBeli = floatval($lastSeg['harga_beli'] ?? 0);
            $prevHargaJual = floatval($lastSeg['harga_jual'] ?? 0);
            $prevModalAkhir = floatval($prevModal['saldo_akhir_modal_rp'] ?? 0);
            $prevSisaDo = floatval($prevModal['sisa_do_maos_kl'] ?? $prevSum['sisa_do_maos_kl'] ?? 0);
            $prevBelumDisetor = floatval($prevModal['belum_disetor_akhir_rp'] ?? 0);

            if ($prevHargaBeli > 0) {
                $defaultPrice['harga_beli'] = $prevHargaBeli;
            }
            if ($prevHargaJual > 0) {
                $defaultPrice['harga_jual'] = $prevHargaJual;
            }

            if ($prevTotAkhir > 0) {
                $opening['totalisator_awal'] = $prevTotAkhir;
            }
            if ($prevStokAkhir > 0) {
                $opening['stok_awal'] = $prevStokAkhir;
            }
            if ($prevHargaBeli > 0) {
                $opening['harga_beli_stok_awal'] = $prevHargaBeli;
            }
            if ($prevModalAkhir > 0) {
                $opening['saldo_awal_modal'] = $prevModalAkhir;
            }
            $opening['sisa_do_awal_kl'] = $prevSisaDo;
            $opening['belum_disetor_awal'] = $prevBelumDisetor;

            $prevMeta = [
                'file_id' => $prevFile->id,
                'bulan_tahun' => $prevFile->bulan_tahun,
                'label' => $prevFile->formatted_period,
            ];
        }

        // Fallback estafet: jika saldo_awal_modal belum ada dari arsip Backdate, ambil dari Rekap Modal (CapitalRecap) bulan sebelumnya
        if ($opening['saldo_awal_modal'] <= 0 && \Illuminate\Support\Facades\Schema::hasTable('capital_recaps')) {
            $prevEndingModal = \App\Models\CapitalRecap::getPreviousEndingModal(
                $shop->id,
                (int) $periodCarbon->year,
                (int) $periodCarbon->month
            );
            if ($prevEndingModal !== null && $prevEndingModal != 0.0) {
                $opening['saldo_awal_modal'] = $prevEndingModal;
            }
        }

        $savedGridInput = null;
        if ($existingFile && is_array($existingFile->processing_result)) {
            $savedGridInput = $existingFile->processing_result['grid_input'] ?? null;
            if (!$savedGridInput && !empty($existingFile->processing_result['daily_rows'])) {
                $savedGridInput = self::convertProcessedResultToGridInput(
                    $existingFile->processing_result,
                    $normalizedPeriod,
                    $skala
                );
            }
        }

        return [
            'shop' => [
                'id' => $shop->id,
                'nama' => $shop->nama,
                'kode' => $shop->kode,
                'alamat' => $shop->alamat,
                'skala' => $skala,
                'is_shift_based' => $isShiftBased,
                'default_shifts_per_day' => $isShiftBased ? 2 : 1,
            ],
            'bulan_tahun' => $normalizedPeriod,
            'period_label' => $periodCarbon->locale('id')->translatedFormat('F Y'),
            'days_in_month' => $daysInMonth,
            'opening' => $opening,
            'default_price' => $defaultPrice,
            'payroll_scheme' => $payrollScheme,
            'investors' => $investors,
            'previous_archive' => $prevMeta,
            'existing_file' => $existingFile ? [
                'id' => $existingFile->id,
                'original_filename' => $existingFile->original_filename,
                'has_grid_input' => !empty($savedGridInput),
                'show_url' => route('backdate-excel-files.show', $existingFile->id),
            ] : null,
            'saved_grid_input' => $savedGridInput,
        ];
    }

    public static function calculateFromGrid(array $input, Shop $shop): array
    {
        $shop->loadMissing(['investors.user', 'payrollSystems']);

        $periodCarbon = self::parseMonth((string) ($input['bulan_tahun'] ?? now()->format('Y-m')));
        $period = $periodCarbon->format('Y-m');
        $periodLabel = $periodCarbon->locale('id')->translatedFormat('F Y');

        $skala = self::parseNumeric($input['skala'] ?? ($shop->skala > 0 ? $shop->skala : 21.49));
        if ($skala <= 0) {
            $skala = 21.49;
        }

        $opening = $input['opening'] ?? [];
        $openingTot = self::parseNumeric($opening['totalisator_awal'] ?? 0);
        $openingStok = self::parseNumeric($opening['stok_awal'] ?? 0);
        $openingStockBuyPrice = self::parseNumeric($opening['harga_beli_stok_awal'] ?? 0);
        $saldoAwalModal = self::parseNumeric($opening['saldo_awal_modal'] ?? 0);
        $sisaDoAwalKl = self::parseNumeric($opening['sisa_do_awal_kl'] ?? 0);
        $belumDisetorAwal = self::parseNumeric($opening['belum_disetor_awal'] ?? 0);

        $priceRules = self::normalizePriceRules($input['price_segments_input'] ?? [], $periodCarbon, $shop);
        $monthly = $input['monthly'] ?? [];

        $activePayroll = $shop->payrollSystems()->where('aktif', true)->latest()->first()
            ?? $shop->payrollSystems()->latest()->first();
        $tipeSkema = (string) ($activePayroll->tipe_skema ?? 'komisi_murni');
        $ratePerLiter = floatval($activePayroll->rate_per_liter ?? 200);
        $gajiPokokCabang = floatval($activePayroll->nominal_gaji_pokok ?? 0);
        $perlakuanLg = (string) ($activePayroll->perlakuan_losses_gain ?? 'losses_only');

        $inputRows = $input['rows'] ?? [];
        $normalizedInputRows = [];
        $rowsByDate = [];

        foreach ($inputRows as $r) {
            $date = trim((string) ($r['tanggal'] ?? ''));
            if ($date === '') {
                continue;
            }
            $cleanRow = [
                'tanggal' => $date,
                'shift_ke' => max(1, (int) self::parseNumeric($r['shift_ke'] ?? 1)),
                'operator' => trim((string) ($r['operator'] ?? '')),
                'totalisator_awal' => self::parseNumeric($r['totalisator_awal'] ?? 0),
                'totalisator_akhir' => self::parseNumeric($r['totalisator_akhir'] ?? 0),
                'test_pump' => self::parseNumeric($r['test_pump'] ?? 0),
                'bbm_keluar_lain' => self::parseNumeric($r['bbm_keluar_lain'] ?? ($r['keluar_lain'] ?? 0)),
                'pembelian_do' => self::parseNumeric($r['pembelian_do'] ?? 0),
                'bbm_datang' => self::parseNumeric($r['bbm_datang'] ?? 0),
                'stik_akhir_cm' => self::parseNumeric($r['stik_akhir_cm'] ?? 0),
                'ket_pengeluaran' => trim((string) ($r['ket_pengeluaran'] ?? '')),
                'hutang_bakulan' => self::parseNumeric($r['hutang_bakulan'] ?? 0),
                'setor_tunai' => self::parseNumeric($r['setor_tunai'] ?? 0),
                'piutang' => self::parseNumeric($r['piutang'] ?? 0),
                'setor_qris' => self::parseNumeric($r['setor_qris'] ?? 0),
                'setor_transfer' => self::parseNumeric($r['setor_transfer'] ?? 0),
            ];
            foreach (self::EXPENSE_KEYS as $ek) {
                $cleanRow[$ek] = self::parseNumeric($r[$ek] ?? 0);
            }
            $normalizedInputRows[] = $cleanRow;
            $rowsByDate[$date][] = $cleanRow;
        }
        ksort($rowsByDate);

        $dailyRows = [];
        $dailyDoPurchases = [];
        $expenseTotals = array_fill_keys(self::EXPENSE_KEYS, 0.0);

        $prevTotAkhir = $openingTot;
        $prevStokAkhir = $openingStok;
        $runningBelumDisetor = $belumDisetorAwal;
        $shiftCountTotal = 0;
        $totalPenjualanPlusLosses = 0.0;
        $activeDaysCount = 0;

        foreach ($rowsByDate as $date => $shifts) {
            $shiftCountTotal += count($shifts);

            [$hargaBeli, $hargaJual] = self::resolvePriceForDate($date, $priceRules);

            $dayTotAwal = $prevTotAkhir;
            $firstShiftTotAwal = floatval($shifts[0]['totalisator_awal'] ?? 0);
            if ($firstShiftTotAwal > 0 && ($prevTotAkhir <= 0 || count($dailyRows) === 0)) {
                $dayTotAwal = $firstShiftTotAwal;
            }

            $dayTotAkhir = $dayTotAwal;
            $keluarNozzle = 0.0;
            $testPump = 0.0;
            $keluarLain = 0.0;
            $pembelianDo = 0.0;
            $bbmDatang = 0.0;
            $stikCm = 0.0;
            $pengeluaranHarian = 0.0;
            $dayExpenses = array_fill_keys(self::EXPENSE_KEYS, 0.0);
            $hutangBakulan = 0.0;
            $setorTunai = 0.0;
            $piutangHarian = 0.0;
            $setorQris = 0.0;
            $setorTransfer = 0.0;
            $operators = [];
            $notes = [];

            $runningShiftTot = $dayTotAwal;
            foreach ($shifts as $s) {
                $sTotAwal = floatval($s['totalisator_awal'] ?? 0);
                if ($sTotAwal <= 0) {
                    $sTotAwal = $runningShiftTot;
                }
                $sTotAkhir = floatval($s['totalisator_akhir'] ?? 0);
                if ($sTotAkhir <= 0) {
                    $sTotAkhir = $sTotAwal;
                }
                $diff = max(0.0, $sTotAkhir - $sTotAwal);
                $keluarNozzle += $diff;
                $runningShiftTot = $sTotAkhir;
                $dayTotAkhir = $sTotAkhir;

                $testPump += floatval($s['test_pump'] ?? 0);
                $keluarLain += floatval($s['bbm_keluar_lain'] ?? 0);
                $pembelianDo += floatval($s['pembelian_do'] ?? 0);
                $bbmDatang += floatval($s['bbm_datang'] ?? 0);

                $sStik = floatval($s['stik_akhir_cm'] ?? 0);
                if ($sStik > 0) {
                    $stikCm = $sStik;
                }

                foreach (self::EXPENSE_KEYS as $ek) {
                    $val = floatval($s[$ek] ?? 0);
                    $dayExpenses[$ek] += $val;
                    $expenseTotals[$ek] += $val;
                    $pengeluaranHarian += $val;
                }

                $hutangBakulan += floatval($s['hutang_bakulan'] ?? 0);
                $setorTunai += floatval($s['setor_tunai'] ?? 0);
                $piutangHarian += floatval($s['piutang'] ?? 0);
                $setorQris += floatval($s['setor_qris'] ?? 0);
                $setorTransfer += floatval($s['setor_transfer'] ?? 0);

                if (!empty($s['operator'])) {
                    $operators[] = trim((string) $s['operator']);
                }
                if (!empty($s['ket_pengeluaran'])) {
                    $notes[] = trim((string) $s['ket_pengeluaran']);
                }
            }

            $prevTotAkhir = $dayTotAkhir;

            $penjualanLiter = max(0.0, round($keluarNozzle - $testPump - $keluarLain, 3));
            if ($penjualanLiter > 0) {
                $activeDaysCount++;
            }
            $penjualanRp = round($penjualanLiter * $hargaJual, 0);

            $stokAwal = $prevStokAkhir;
            $stokTeoritis = round($stokAwal + $bbmDatang - $keluarLain - $penjualanLiter, 3);

            $hasStokAktual = $stikCm > 0;
            $stokAktual = $hasStokAktual ? round($stikCm * $skala, 3) : $stokTeoritis;
            $lossesGainLiter = $hasStokAktual ? round($stokAktual - $stokTeoritis, 3) : 0.0;
            $lossesGainRp = round($lossesGainLiter * $hargaBeli, 0);
            $lossesGainStatus = !$hasStokAktual
                ? 'Pas'
                : (abs($lossesGainLiter) < 0.005 ? 'Pas' : ($lossesGainLiter < 0 ? 'Losses' : 'Gain'));

            $prevStokAkhir = $stokAktual;

            $pendapatanHarian = round($penjualanRp - $pengeluaranHarian, 0);
            $wajibSetorHarian = round($pendapatanHarian - $hutangBakulan, 0);
            $totalSetoranHarian = round($setorTunai + $piutangHarian + $setorQris + $setorTransfer, 0);
            $selisihSetoranHarian = round(($pengeluaranHarian + $totalSetoranHarian) - $penjualanRp, 0);
            $runningBelumDisetor = round($runningBelumDisetor + $selisihSetoranHarian, 0);

            $dayPenjualanPlusLosses = match ($perlakuanLg) {
                'losses_dan_gain', 'losses_and_gain' => max(0.0, round($penjualanLiter + $lossesGainLiter, 3)),
                'abaikan_losses_gain', 'ignore_all', 'none' => $penjualanLiter,
                default => $lossesGainLiter < 0 ? max(0.0, round($penjualanLiter + $lossesGainLiter, 3)) : $penjualanLiter,
            };
            $totalPenjualanPlusLosses += $dayPenjualanPlusLosses;
            $dayKomisiRp = round($dayPenjualanPlusLosses * $ratePerLiter, 0);

            if ($pembelianDo > 0) {
                $dailyDoPurchases[] = [
                    'tanggal' => $date,
                    'liter' => round($pembelianDo, 2),
                    'volume_liter' => round($pembelianDo, 2),
                    'volume_kl' => round($pembelianDo / 1000, 3),
                ];
            }

            $noteJoined = !empty($notes) ? implode('; ', array_unique($notes)) : '';

            $dailyRows[] = [
                'tanggal' => $date,
                'shift_count' => count($shifts),
                'shifts_count' => count($shifts),
                'operator' => !empty($operators) ? implode(' / ', array_unique($operators)) : '-',
                'totalisator_awal' => round($dayTotAwal, 3),
                'totalisator_akhir' => round($dayTotAkhir, 3),
                'keluar_nozzle_liter' => round($keluarNozzle, 3),
                'test_pump_liter' => round($testPump, 3),
                'bbm_keluar_lain_liter' => round($keluarLain, 3),
                'penjualan_liter' => $penjualanLiter,
                'penjualan_liter_excel' => $penjualanLiter,
                'penjualan_excel_liter' => $penjualanLiter,
                'selisih_vol_excel_liter' => 0.0,
                'selisih_excel_liter' => 0.0,
                'harga_beli' => round($hargaBeli, 3),
                'harga_jual' => round($hargaJual, 2),
                'price_source' => 'grid_template',
                'penjualan_rp' => $penjualanRp,
                'pembelian_do_liter' => round($pembelianDo, 3),
                'bbm_datang_liter' => round($bbmDatang, 3),
                'stok_awal_liter' => round($stokAwal, 3),
                'stok_akhir_teoritis_liter' => $stokTeoritis,
                'stik_akhir_cm' => round($stikCm, 2),
                'stok_akhir_aktual_liter' => round($stokAktual, 3),
                'has_stok_aktual' => $hasStokAktual,
                'losses_gain_liter' => $lossesGainLiter,
                'losses_gain_rp' => $lossesGainRp,
                'losses_gain_status' => $lossesGainStatus,
                'pengeluaran_rincian' => array_map(fn($v) => round($v, 0), $dayExpenses),
                'pengeluaran_rp' => round($pengeluaranHarian, 0),
                'pengeluaran_harian_rp' => round($pengeluaranHarian, 0),
                'pengeluaran_note' => $noteJoined,
                'ket_pengeluaran' => $noteJoined,
                'keterangan_pengeluaran' => $noteJoined,
                'pendapatan_bersih_harian_rp' => $pendapatanHarian,
                'hutang_bakulan_rp' => round($hutangBakulan, 0),
                'wajib_setor_harian_rp' => $wajibSetorHarian,
                'setor_tunai_rp' => round($setorTunai, 0),
                'piutang_harian_rp' => round($piutangHarian, 0),
                'setor_qris_rp' => round($setorQris, 0),
                'setor_transfer_rp' => round($setorTransfer, 0),
                'disetorkan_rp' => $totalSetoranHarian,
                'total_setoran_rp' => $totalSetoranHarian,
                'selisih_setoran_rp' => $selisihSetoranHarian,
                'akumulasi_belum_disetor_rp' => $runningBelumDisetor,
                'penjualan_plus_losses_liter' => round($dayPenjualanPlusLosses, 3),
                'komisi_harian_rp' => $dayKomisiRp,
            ];
        }

        $segments = self::buildSegments($dailyRows, $openingStockBuyPrice);

        $totalKeluarNozzle = round(array_sum(array_column($dailyRows, 'keluar_nozzle_liter')), 3);
        $totalTestPump = round(array_sum(array_column($dailyRows, 'test_pump_liter')), 3);
        $totalKeluarLain = round(array_sum(array_column($dailyRows, 'bbm_keluar_lain_liter')), 3);
        $totalPenjualanLiter = round(array_sum(array_column($dailyRows, 'penjualan_liter')), 3);
        $totalOmsetRp = round(array_sum(array_column($dailyRows, 'penjualan_rp')), 0);
        $totalPembelianDoLiter = round(array_sum(array_column($dailyRows, 'pembelian_do_liter')), 3);
        $totalBbmDatangLiter = round(array_sum(array_column($dailyRows, 'bbm_datang_liter')), 3);
        $totalLossesGainLiter = round(array_sum(array_column($dailyRows, 'losses_gain_liter')), 3);
        $totalLossesGainRp = round(array_sum(array_column($dailyRows, 'losses_gain_rp')), 0);
        $totalLabaKotorRp = round(array_sum(array_column($segments, 'laba_kotor_rp')), 0);
        $totalRevaluasiStokRp = round(array_sum(array_column($segments, 'revaluasi_stok_rp')), 0);
        $totalPengeluaranHarianRp = round(array_sum(array_column($dailyRows, 'pengeluaran_harian_rp')), 0);
        $totalSetorTunaiRp = round(array_sum(array_column($dailyRows, 'setor_tunai_rp')), 0);
        $totalSetorQrisRp = round(array_sum(array_column($dailyRows, 'setor_qris_rp')), 0);
        $totalSetorTransferRp = round(array_sum(array_column($dailyRows, 'setor_transfer_rp')), 0);
        $totalPiutangHarianRp = round(array_sum(array_column($dailyRows, 'piutang_harian_rp')), 0);
        $totalHutangBakulanRp = round(array_sum(array_column($dailyRows, 'hutang_bakulan_rp')), 0);
        $totalSetoranRp = round($totalSetorTunaiRp + $totalSetorQrisRp + $totalSetorTransferRp + $totalPiutangHarianRp, 0);

        $estimatedGajiOperator = match ($tipeSkema) {
            'gaji_pokok_murni' => round($gajiPokokCabang, 0),
            'hibrid' => round($gajiPokokCabang + ($totalPenjualanPlusLosses * $ratePerLiter), 0),
            default => round($totalPenjualanPlusLosses * $ratePerLiter, 0),
        };

        $gajiMode = (string) ($monthly['gaji_operator_mode'] ?? 'auto');
        $gajiOperatorBase = $gajiMode === 'manual'
            ? round(self::parseNumeric($monthly['gaji_operator_manual'] ?? 0), 0)
            : $estimatedGajiOperator;
        $thrOperator = round(self::parseNumeric($monthly['thr_operator'] ?? 0), 0);
        $gajiOperatorTotal = round($gajiOperatorBase + $thrOperator, 0);
        $gajiAdmin = round(self::parseNumeric($monthly['gaji_admin'] ?? 0), 0);

        $totalBiayaOperasionalRp = round($totalPengeluaranHarianRp + $gajiOperatorTotal + $gajiAdmin, 0);
        $labaBersihRp = round($totalLabaKotorRp - $totalBiayaOperasionalRp, 0);

        $alokasiModalPersen = self::parseNumeric($monthly['alokasi_modal_persen'] ?? 10);
        $alokasiModalRp = $labaBersihRp > 0 ? round($labaBersihRp * ($alokasiModalPersen / 100), 0) : 0.0;
        $saldoLabaBelumDibagiLalu = round(self::parseNumeric($monthly['saldo_laba_belum_dibagi_lalu'] ?? 0), 0);
        $saldoLabaBersih90Rp = $labaBersihRp > 0 ? round($labaBersihRp - $alokasiModalRp, 0) : 0.0;
        $saldoLabaDibagiRp = round($saldoLabaBersih90Rp + $saldoLabaBelumDibagiLalu, 0);

        $investorBreakdown = [];
        foreach ($shop->investors as $inv) {
            $pct = floatval($inv->pivot->persentase ?? 0);
            $shareRp = round($saldoLabaDibagiRp * ($pct / 100), 0);
            $investorBreakdown[] = [
                'investor_id' => $inv->id,
                'nama' => $inv->user?->name ?? $inv->nama_lengkap_gelar ?? $inv->nama ?? 'Investor',
                'persentase' => $pct,
                'nominal_rp' => $shareRp,
                'nominal_bagian_rp' => $shareRp,
                'rekening' => trim(($inv->nama_bank ?? '') . ' ' . ($inv->no_rekening ?? '')),
            ];
        }

        $firstDay = $dailyRows[0] ?? null;
        $lastDay = !empty($dailyRows) ? end($dailyRows) : null;
        $lastBuyPrice = $lastDay ? floatval($lastDay['harga_beli']) : floatval($priceRules[0]['harga_beli'] ?? 0);
        $endingStockLiter = $lastDay ? floatval($lastDay['stok_akhir_aktual_liter']) : $openingStok;

        $sisaDoMaosKl = round($sisaDoAwalKl + ($totalPembelianDoLiter / 1000) - ($totalBbmDatangLiter / 1000), 3);
        $sisaDoMaosRp = round($sisaDoMaosKl * 1000 * $lastBuyPrice, 0);
        $sisaStokAkhirRp = round($endingStockLiter * $lastBuyPrice, 0);

        $bungaBank = round(self::parseNumeric($monthly['bunga_bank'] ?? 0), 0);
        $pajakBank = round(self::parseNumeric($monthly['pajak_bank'] ?? 0), 0);
        $kasKecil = round(self::parseNumeric($monthly['kas_kecil'] ?? 0), 0);
        $piutangAkhir = round(self::parseNumeric($monthly['piutang_akhir'] ?? 0), 0);
        $realUangBank = round(self::parseNumeric($monthly['real_uang_bank'] ?? 0), 0);

        $penyusutanRugi = $labaBersihRp < 0 ? $labaBersihRp : 0.0;
        $penambahanModalDariLaba = $labaBersihRp >= 0 ? $alokasiModalRp : $penyusutanRugi;
        $penambahanModalBersih = round($penyusutanRugi - $pajakBank + $alokasiModalRp + $bungaBank, 0);
        $saldoAkhirModal = round($saldoAwalModal + $penambahanModalBersih, 0);
        $konversiModalLiter = $lastBuyPrice > 0 ? round($saldoAkhirModal / $lastBuyPrice, 2) : 0.0;

        // Negative runningBelumDisetor means cash not yet deposited (asset outside bank); positive means over-deposited.
        $kasBelumDisetorDiluarBank = -$runningBelumDisetor;
        $uangDiBankKomponenARp = round($saldoAwalModal - $sisaDoMaosRp - $sisaStokAkhirRp - $kasBelumDisetorDiluarBank - $kasKecil - $piutangAkhir, 0);
        $subtotalARp = round($saldoAwalModal, 0);
        $subtotalBRp = round($bungaBank - $pajakBank + $saldoLabaBersih90Rp + $penambahanModalDariLaba, 0);
        $subtotalCRp = round($subtotalARp + $subtotalBRp, 0);
        $estimasiUangBank = round($saldoAkhirModal + $saldoLabaBersih90Rp - $sisaDoMaosRp - $sisaStokAkhirRp - $kasBelumDisetorDiluarBank - $kasKecil - $piutangAkhir, 0);
        $selisihBank = $realUangBank > 0 ? round($realUangBank - $estimasiUangBank, 0) : 0.0;

        $totalDays = count($dailyRows);
        $avgDailyLiter = $activeDaysCount > 0 ? round($totalPenjualanLiter / $activeDaysCount, 2) : 0.0;
        $avgDailyRp = $activeDaysCount > 0 ? round($totalOmsetRp / $activeDaysCount, 0) : 0.0;

        return [
            'engine' => 'standalone_v1',
            'version' => 'grid_template_v2',
            'mode' => 'murni_arsip_backdate',
            'source_type' => 'grid_template',
            'period' => $period,
            'meta' => [
                'shop_id' => $shop->id,
                'shop_name' => $shop->nama,
                'shop_code' => $shop->kode,
                'period' => $period,
                'period_label' => $periodLabel,
                'sheet_name' => 'REKAP ' . strtoupper($shop->nama) . ' ' . strtoupper($periodLabel),
                'daily_sheet_name' => 'REKAP ' . strtoupper($shop->nama) . ' ' . strtoupper($periodLabel),
                'source_filename' => 'Template_Backdate_' . preg_replace('/[^A-Za-z0-9_-]/', '_', $shop->nama) . '_' . $period . '.xlsx',
                'shop_skala' => $skala,
                'skala_tangki' => $skala,
                'total_days' => $totalDays,
                'active_days' => $activeDaysCount,
                'total_shifts' => $shiftCountTotal,
                'calculated_at' => now()->toIso8601String(),
            ],
            'summary' => [
                'total_hari_aktif' => $activeDaysCount > 0 ? $activeDaysCount : $totalDays,
                'total_hari_kalender' => $totalDays,
                'total_shift' => $shiftCountTotal,
                'totalisator_awal' => $firstDay ? $firstDay['totalisator_awal'] : $openingTot,
                'totalisator_akhir' => $lastDay ? $lastDay['totalisator_akhir'] : $openingTot,
                'total_keluar_nozzle_liter' => $totalKeluarNozzle,
                'total_test_pump_liter' => $totalTestPump,
                'total_bbm_keluar_lain_liter' => $totalKeluarLain,
                'total_keluar_lain_liter' => $totalKeluarLain,
                'total_liter_terjual' => $totalPenjualanLiter,
                'total_liter_excel' => $totalPenjualanLiter,
                'total_penjualan_liter' => $totalPenjualanLiter,
                'total_penjualan_excel_liter' => $totalPenjualanLiter,
                'selisih_liter_hitung_vs_excel' => 0.0,
                'rata_rata_harian_liter' => $avgDailyLiter,
                'rata_rata_harian_rp' => $avgDailyRp,
                'total_omset_rp' => $totalOmsetRp,
                'total_pembelian_do_liter' => $totalPembelianDoLiter,
                'total_do_pembelian_kl' => round($totalPembelianDoLiter / 1000, 3),
                'total_bbm_datang_liter' => $totalBbmDatangLiter,
                'total_bbm_datang_kl' => round($totalBbmDatangLiter / 1000, 3),
                'stok_awal_liter' => $firstDay ? $firstDay['stok_awal_liter'] : $openingStok,
                'stok_akhir_teoritis_liter' => $lastDay ? $lastDay['stok_akhir_teoritis_liter'] : $openingStok,
                'stok_akhir_aktual_liter' => $endingStockLiter,
                'stik_akhir_cm' => $lastDay ? $lastDay['stik_akhir_cm'] : 0.0,
                'total_losses_gain_liter' => $totalLossesGainLiter,
                'losses_gain_persen' => $totalPenjualanLiter > 0 ? round(($totalLossesGainLiter / $totalPenjualanLiter) * 100, 3) : 0.0,
                'total_losses_gain_persen' => $totalPenjualanLiter > 0 ? round(($totalLossesGainLiter / $totalPenjualanLiter) * 100, 3) : 0.0,
                'total_losses_gain_rp' => $totalLossesGainRp,
                'selisih_revaluasi_stok_rp' => $totalRevaluasiStokRp,
                'total_laba_kotor_rp' => $totalLabaKotorRp,
                'total_pengeluaran_harian_rp' => $totalPengeluaranHarianRp,
                'pengeluaran_harian_rincian' => array_map(fn($v) => round($v, 0), $expenseTotals),
                'gaji_operator_estimasi_rp' => $estimatedGajiOperator,
                'gaji_operator_base_rp' => $gajiOperatorBase,
                'thr_operator_rp' => $thrOperator,
                'gaji_operator_terdeteksi_rp' => $gajiOperatorTotal,
                'gaji_admin_terdeteksi_rp' => $gajiAdmin,
                'gaji_source_sheet' => $gajiMode === 'manual' ? 'Input Manual Grid' : 'Hitung Otomatis (' . ($activePayroll->nama_sistem ?? 'Komisi Murni') . ')',
                'total_biaya_operasional_rp' => $totalBiayaOperasionalRp,
                'laba_operasional_bersih_rp' => $labaBersihRp,
                'total_setor_tunai_rp' => $totalSetorTunaiRp,
                'total_setor_qris_rp' => $totalSetorQrisRp,
                'total_setor_transfer_rp' => $totalSetorTransferRp,
                'total_piutang_harian_rp' => $totalPiutangHarianRp,
                'total_piutang_rp' => $totalPiutangHarianRp,
                'total_hutang_bakulan_rp' => $totalHutangBakulanRp,
                'total_disetorkan_rp' => $totalSetoranRp,
                'total_setoran_rp' => $totalSetoranRp,
                'belum_disetor_awal_rp' => $belumDisetorAwal,
                'belum_disetor_akhir_rp' => $runningBelumDisetor,
                'penjualan_plus_losses_liter' => round($totalPenjualanPlusLosses, 3),
                'sisa_do_awal_kl' => $sisaDoAwalKl,
                'sisa_do_maos_kl' => $sisaDoMaosKl,
            ],
            'profit_sharing' => [
                'laba_bersih_rp' => $labaBersihRp,
                'alokasi_modal_persen' => $alokasiModalPersen,
                'alokasi_modal_rp' => $alokasiModalRp,
                'saldo_laba_90_rp' => $saldoLabaBersih90Rp,
                'saldo_laba_belum_dibagi_lalu_rp' => $saldoLabaBelumDibagiLalu,
                'saldo_laba_dibagi_rp' => $saldoLabaDibagiRp,
                'investors' => $investorBreakdown,
            ],
            'modal_kerja' => [
                'saldo_awal_modal_rp' => $saldoAwalModal,
                'sisa_do_awal_kl' => $sisaDoAwalKl,
                'sisa_do_maos_kl' => $sisaDoMaosKl,
                'sisa_do_maos_rp' => $sisaDoMaosRp,
                'uang_di_bank_komponen_a_rp' => $uangDiBankKomponenARp,
                'sisa_stok_akhir_liter' => $endingStockLiter,
                'sisa_stok_akhir_rp' => $sisaStokAkhirRp,
                'belum_disetor_awal_rp' => $belumDisetorAwal,
                'belum_disetor_akhir_rp' => $runningBelumDisetor,
                'kas_belum_disetor_diluar_bank_rp' => $kasBelumDisetorDiluarBank,
                'kas_kecil_rp' => $kasKecil,
                'piutang_akhir_rp' => $piutangAkhir,
                'subtotal_a_rp' => $subtotalARp,
                'bunga_bank_rp' => $bungaBank,
                'pajak_bank_rp' => $pajakBank,
                'profit_sharing_dibagi_rp' => $saldoLabaBersih90Rp,
                'alokasi_modal_rp' => $alokasiModalRp,
                'penyusutan_rugi_rp' => $penyusutanRugi,
                'penambahan_modal_dari_laba_rp' => $penambahanModalDariLaba,
                'subtotal_b_rp' => $subtotalBRp,
                'subtotal_c_rp' => $subtotalCRp,
                'penambahan_modal_bersih_rp' => $penambahanModalBersih,
                'saldo_akhir_modal_rp' => $saldoAkhirModal,
                'harga_beli_akhir' => $lastBuyPrice,
                'konversi_modal_liter' => $konversiModalLiter,
                'estimasi_uang_bank_rp' => $estimasiUangBank,
                'real_uang_bank_rp' => $realUangBank,
                'selisih_bank_rp' => $selisihBank,
            ],
            'segments' => $segments,
            'daily_do_purchases' => $dailyDoPurchases,
            'do_purchases' => [],
            'daily_rows' => $dailyRows,
            'field_audit' => [
                ['field' => 'Sumber Input', 'found' => true, 'note' => 'Input Data Wajib Backdate (' . $totalDays . ' hari / ' . $shiftCountTotal . ' shift)'],
                ['field' => 'Harga Beli & Jual', 'found' => true, 'note' => count($segments) . ' segmen harga terdefinisi'],
                ['field' => 'Laba Kotor & Laba Bersih', 'found' => true, 'note' => 'Komputasi otomatis mengikuti rumus resmi PT SAM'],
                ['field' => 'Profit Sharing & Modal Kerja', 'found' => true, 'note' => count($investorBreakdown) . ' investor & neraca modal kerja terhitung otomatis'],
            ],
            'grid_input' => [
                'bulan_tahun' => $period,
                'skala' => $skala,
                'opening' => [
                    'totalisator_awal' => $openingTot,
                    'stok_awal' => $openingStok,
                    'harga_beli_stok_awal' => $openingStockBuyPrice,
                    'saldo_awal_modal' => $saldoAwalModal,
                    'sisa_do_awal_kl' => $sisaDoAwalKl,
                    'belum_disetor_awal' => $belumDisetorAwal,
                ],
                'price_segments_input' => $priceRules,
                'rows' => array_values($normalizedInputRows),
                'monthly' => [
                    'gaji_operator_mode' => $gajiMode,
                    'gaji_operator_manual' => $gajiMode === 'manual' ? $gajiOperatorBase : $estimatedGajiOperator,
                    'thr_operator' => $thrOperator,
                    'gaji_admin' => $gajiAdmin,
                    'alokasi_modal_persen' => $alokasiModalPersen,
                    'saldo_laba_belum_dibagi_lalu' => $saldoLabaBelumDibagiLalu,
                    'bunga_bank' => $bungaBank,
                    'pajak_bank' => $pajakBank,
                    'kas_kecil' => $kasKecil,
                    'piutang_akhir' => $piutangAkhir,
                    'real_uang_bank' => $realUangBank,
                ],
            ],
        ];
    }

    public static function generateTemplateSpreadsheet(Shop $shop, string $bulanTahun, array $context): Spreadsheet
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('INPUT BACKDATE');

        $periodCarbon = self::parseMonth($bulanTahun);
        $daysInMonth = $periodCarbon->daysInMonth;
        $shiftsPerDay = (int) ($context['shop']['default_shifts_per_day'] ?? 1);
        $opening = $context['opening'] ?? [];
        $defPrice = $context['default_price'] ?? ['harga_beli' => 0, 'harga_jual' => 0];
        $hbInit = ($defPrice['harga_beli'] ?? 0) > 0 ? $defPrice['harga_beli'] : 11376.293;
        $hjInit = ($defPrice['harga_jual'] ?? 0) > 0 ? $defPrice['harga_jual'] : 12200;

        $sheet->setCellValue('A1', 'TEMPLATE INPUT DATA WAJIB BACKDATE PERTASHOP - ' . strtoupper($shop->nama));
        $sheet->mergeCells('A1:Y1');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(13)->getColor()->setARGB('FFFFFFFF');
        $sheet->getStyle('A1')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FF14261B');
        $sheet->getRowDimension(1)->setRowHeight(26);

        $sheet->setCellValue('A2', 'Periode (YYYY-MM)');
        $sheet->setCellValue('B2', $periodCarbon->format('Y-m'));
        $sheet->setCellValue('C2', 'Tot. Awal Tgl 1');
        $sheet->setCellValue('D2', $opening['totalisator_awal'] ?? 0);
        $sheet->setCellValue('E2', 'Stok Awal (L)');
        $sheet->setCellValue('F2', $opening['stok_awal'] ?? 0);
        $sheet->setCellValue('G2', 'HPP Stok Awal');
        $sheet->setCellValue('H2', ($opening['harga_beli_stok_awal'] ?? 0) > 0 ? $opening['harga_beli_stok_awal'] : $hbInit);
        $sheet->setCellValue('I2', 'Harga Beli Bulan Ini');
        $sheet->setCellValue('J2', $hbInit);
        $sheet->setCellValue('K2', 'Harga Jual Bulan Ini');
        $sheet->setCellValue('L2', $hjInit);

        $sheet->setCellValue('A3', 'Saldo Awal Modal');
        $sheet->setCellValue('B3', $opening['saldo_awal_modal'] ?? 0);
        $sheet->setCellValue('C3', 'Sisa DO Awal (KL)');
        $sheet->setCellValue('D3', $opening['sisa_do_awal_kl'] ?? 0);
        $sheet->setCellValue('E3', 'Blm Disetor Awal');
        $sheet->setCellValue('F3', $opening['belum_disetor_awal'] ?? 0);
        $sheet->setCellValue('G3', 'Gaji Admin');
        $sheet->setCellValue('H3', 500000);
        $sheet->setCellValue('I3', 'THR Operator');
        $sheet->setCellValue('J3', 0);
        $sheet->setCellValue('K3', 'Bunga Bank / Pajak Bank');
        $sheet->setCellValue('L3', 0);
        $sheet->setCellValue('M3', 0);

        $sheet->getStyle('A2:M3')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FFF1F5F9');
        foreach (['A', 'C', 'E', 'G', 'I', 'K'] as $labelCol) {
            $sheet->getStyle("{$labelCol}2:{$labelCol}3")->getFont()->setBold(true);
        }

        // Keep A..W identical for backward-compatibility with existing templates, appending Setor Transfer & Air Bersih at X..Y.
        $headers = [
            'Tanggal (YYYY-MM-DD)',
            'Shift',
            'Operator',
            'Totalisator Awal',
            'Totalisator Akhir',
            'Test Pump (L)',
            'Keluar Lain (L)',
            'Pembelian BBM / DO (L)',
            'Terima BBM (L)',
            'Stik Akhir (cm)',
            'Ongkos Bongkar',
            'Biaya Transfer',
            'ATK',
            'Listrik',
            'Internet',
            'Cashback',
            'Discount',
            'Lain-lain',
            'Keterangan Lain-lain',
            'Hutang Bakulan',
            'Setor Tunai / Mandiri',
            'Piutang',
            'Setor QRIS',
            'Setor Transfer',
            'Air Bersih',
            'Asuransi',
        ];

        $rowNum = 5;
        foreach ($headers as $i => $h) {
            $col = Coordinate::stringFromColumnIndex($i + 1);
            $sheet->setCellValue($col . $rowNum, $h);
            $sheet->getColumnDimension($col)->setWidth(16);
        }
        $sheet->getStyle('A5:Z5')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['argb' => 'FFFFFFFF'], 'size' => 10],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FF047857']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
        ]);
        $sheet->getRowDimension(5)->setRowHeight(28);

        $r = 6;
        for ($d = 1; $d <= $daysInMonth; $d++) {
            $dateStr = $periodCarbon->copy()->day($d)->format('Y-m-d');
            for ($s = 1; $s <= $shiftsPerDay; $s++) {
                $sheet->setCellValue('A' . $r, $dateStr);
                $sheet->setCellValue('B' . $r, $s);
                if ($r === 6 && ($opening['totalisator_awal'] ?? 0) > 0) {
                    $sheet->setCellValue('D' . $r, $opening['totalisator_awal']);
                }
                $r++;
            }
        }

        $lastDataRow = $r - 1;
        $sheet->getStyle("A5:Y{$lastDataRow}")->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);

        return $spreadsheet;
    }

    /**
     * Parse either our standardized INPUT BACKDATE template OR any real Pertashop Excel Sales Report workbook
     * directly into the grid_input structure for immediate editing and calculation.
     */
    public static function parseUploadedTemplate(string $filePath, Shop $shop, string $fallbackPeriod): array
    {
        $spreadsheet = IOFactory::load($filePath);
        $templateSheet = $spreadsheet->getSheetByName('INPUT BACKDATE');
        $firstSheet = $spreadsheet->getActiveSheet();
        $a1Title = strtoupper(trim((string) $firstSheet->getCell('A1')->getFormattedValue()));

        if (!$templateSheet && str_starts_with($a1Title, 'TEMPLATE INPUT')) {
            $templateSheet = $firstSheet;
        }

        if (!$templateSheet) {
            return self::parseRealPertashopWorkbookToGridInput($spreadsheet, $filePath, $shop, $fallbackPeriod);
        }

        $sheet = $templateSheet;
        $periodVal = trim((string) $sheet->getCell('B2')->getFormattedValue());
        $period = preg_match('/^\d{4}-\d{2}$/', $periodVal) ? $periodVal : $fallbackPeriod;

        $num = function (string $cell) use ($sheet): float {
            try {
                return self::parseNumeric($sheet->getCell($cell)->getCalculatedValue());
            } catch (\Throwable) {
                return self::parseNumeric($sheet->getCell($cell)->getValue());
            }
        };

        $opening = [
            'totalisator_awal' => $num('D2'),
            'stok_awal' => $num('F2'),
            'harga_beli_stok_awal' => $num('H2'),
            'saldo_awal_modal' => $num('B3'),
            'sisa_do_awal_kl' => $num('D3'),
            'belum_disetor_awal' => $num('F3'),
        ];

        $hargaBeli = $num('J2');
        $hargaJual = $num('L2');

        $monthly = [
            'gaji_operator_mode' => 'auto',
            'gaji_operator_manual' => 0,
            'thr_operator' => $num('J3'),
            'gaji_admin' => $num('H3'),
            'alokasi_modal_persen' => 10,
            'saldo_laba_belum_dibagi_lalu' => 0,
            'bunga_bank' => $num('L3'),
            'pajak_bank' => $num('M3'),
            'kas_kecil' => 0,
            'piutang_akhir' => 0,
            'real_uang_bank' => 0,
        ];

        $rows = [];
        $highestRow = $sheet->getHighestRow();
        $highestColIdx = Coordinate::columnIndexFromString($sheet->getHighestColumn());
        $hasTransferCol = $highestColIdx >= 24;
        $hasAirCol = $highestColIdx >= 25;

        for ($r = 6; $r <= $highestRow; $r++) {
            $rawDate = trim((string) $sheet->getCell('A' . $r)->getFormattedValue());
            if ($rawDate === '') {
                continue;
            }
            try {
                $dateStr = Carbon::parse($rawDate)->format('Y-m-d');
            } catch (\Throwable) {
                continue;
            }

            $rows[] = [
                'tanggal' => $dateStr,
                'shift_ke' => max(1, (int) $num('B' . $r)),
                'operator' => trim((string) $sheet->getCell('C' . $r)->getFormattedValue()),
                'totalisator_awal' => $num('D' . $r),
                'totalisator_akhir' => $num('E' . $r),
                'test_pump' => $num('F' . $r),
                'bbm_keluar_lain' => $num('G' . $r),
                'pembelian_do' => $num('H' . $r),
                'bbm_datang' => $num('I' . $r),
                'stik_akhir_cm' => $num('J' . $r),
                'ongkos_bongkar' => $num('K' . $r),
                'biaya_tf' => $num('L' . $r),
                'atk' => $num('M' . $r),
                'listrik' => $num('N' . $r),
                'air' => $hasAirCol ? $num('Y' . $r) : 0.0,
                'internet' => $num('O' . $r),
                'cashback' => $num('P' . $r) + $num('Q' . $r),
                'asuransi' => $num('Z' . $r),
                'lain_lain' => $num('R' . $r),
                'ket_pengeluaran' => trim((string) $sheet->getCell('S' . $r)->getFormattedValue()),
                'hutang_bakulan' => $num('T' . $r),
                'setor_tunai' => $num('U' . $r),
                'piutang' => $num('V' . $r),
                'setor_qris' => $num('W' . $r),
                'setor_transfer' => $hasTransferCol ? $num('X' . $r) : 0.0,
            ];
        }

        $spreadsheet->disconnectWorksheets();

        return [
            'bulan_tahun' => $period,
            'skala' => floatval($shop->skala > 0 ? $shop->skala : 21.49),
            'opening' => $opening,
            'price_segments_input' => [
                [
                    'start_date' => $period . '-01',
                    'harga_beli' => $hargaBeli > 0 ? $hargaBeli : 11376.293,
                    'harga_jual' => $hargaJual > 0 ? $hargaJual : 12200,
                ],
            ],
            'rows' => $rows,
            'monthly' => $monthly,
        ];
    }

    /**
     * Extract mandatory raw inputs from a real Pertashop Excel file (REKAP KLB/KLT/PGL/SMK or Shift Gumelar)
     * so users can load existing Excel workbooks directly into the mandatory-input grid.
     */
    protected static function parseRealPertashopWorkbookToGridInput(
        Spreadsheet $spreadsheet,
        string $filePath,
        Shop $shop,
        string $fallbackPeriod
    ): array {
        $sheetNames = array_map(fn($sh) => $sh->getTitle(), $spreadsheet->getAllSheets());
        $raw = BackdateRawExtractorService::extractRawFromSpreadsheet(
            $spreadsheet,
            $shop,
            $fallbackPeriod,
            $sheetNames,
            basename($filePath)
        );
        $calculated = BackdateStandaloneCalculationService::calculate($raw, $shop, $fallbackPeriod);
        $spreadsheet->disconnectWorksheets();

        $skala = floatval($raw['shop_skala'] ?? ($shop->skala > 0 ? $shop->skala : 21.49));
        $rawRows = $raw['raw_rows'] ?? [];
        $openingRaw = $raw['opening'] ?? [];
        $headerPrices = $raw['header_prices'] ?? [];
        $supplemental = $raw['supplemental_expenses'] ?? [];

        $rows = [];
        $shiftCounterByDate = [];
        foreach ($rawRows as $rr) {
            $date = trim((string) ($rr['tanggal'] ?? ''));
            if ($date === '') {
                continue;
            }
            $shiftCounterByDate[$date] = ($shiftCounterByDate[$date] ?? 0) + 1;
            $rincian = $rr['pengeluaran_rincian'] ?? [];
            $sumRincian = 0.0;
            foreach (self::EXPENSE_KEYS as $ek) {
                $sumRincian += floatval($rincian[$ek] ?? 0);
            }
            $totalPengeluaranRow = floatval($rr['pengeluaran_total'] ?? 0);
            $lainLain = floatval($rincian['lain_lain'] ?? 0);
            if ($totalPengeluaranRow > 0 && $sumRincian <= 0) {
                $lainLain = $totalPengeluaranRow;
            }

            $stikCm = floatval($rr['stik_akhir_cm'] ?? 0);
            if ($stikCm <= 0 && floatval($rr['stok_akhir_liter'] ?? 0) > 0 && $skala > 0) {
                $stikCm = round(floatval($rr['stok_akhir_liter']) / $skala, 2);
            }

            $rows[] = [
                'tanggal' => $date,
                'shift_ke' => $shiftCounterByDate[$date],
                'operator' => trim((string) ($rr['operator'] ?? '')),
                'totalisator_awal' => floatval($rr['totalisator_awal'] ?? 0),
                'totalisator_akhir' => floatval($rr['totalisator_akhir'] ?? 0),
                'test_pump' => floatval($rr['test_pump'] ?? 0),
                'bbm_keluar_lain' => floatval($rr['bbm_keluar_lain'] ?? 0),
                'pembelian_do' => floatval($rr['pembelian_do'] ?? 0),
                'bbm_datang' => floatval($rr['bbm_datang'] ?? 0),
                'stik_akhir_cm' => $stikCm,
                'ongkos_bongkar' => floatval($rincian['ongkos_bongkar'] ?? 0),
                'biaya_tf' => floatval($rincian['biaya_tf'] ?? 0),
                'atk' => floatval($rincian['atk'] ?? 0),
                'listrik' => floatval($rincian['listrik'] ?? 0),
                'air' => floatval($rincian['air'] ?? 0),
                'internet' => floatval($rincian['internet'] ?? 0),
                'cashback' => floatval($rincian['cashback'] ?? 0) + floatval($rincian['discount'] ?? 0),
                'asuransi' => floatval($rincian['asuransi'] ?? 0),
                'lain_lain' => $lainLain,
                'ket_pengeluaran' => trim((string) ($rr['ket_pengeluaran'] ?? '')),
                'hutang_bakulan' => floatval($rr['hutang_bakulan'] ?? 0),
                'setor_tunai' => floatval($rr['setor_tunai'] ?? 0),
                'piutang' => floatval($rr['piutang'] ?? 0),
                'setor_qris' => floatval($rr['setor_qris'] ?? 0),
                'setor_transfer' => floatval($rr['setor_transfer'] ?? 0),
            ];
        }

        $priceSegments = [];
        foreach (($calculated['segments'] ?? []) as $seg) {
            if (!empty($seg['start_date']) && (floatval($seg['harga_beli'] ?? 0) > 0 || floatval($seg['harga_jual'] ?? 0) > 0)) {
                $priceSegments[] = [
                    'start_date' => $seg['start_date'],
                    'harga_beli' => floatval($seg['harga_beli'] ?? 0),
                    'harga_jual' => floatval($seg['harga_jual'] ?? 0),
                ];
            }
        }
        if (empty($priceSegments)) {
            $hbList = $headerPrices['harga_beli'] ?? [];
            $hjList = $headerPrices['harga_jual'] ?? [];
            $priceSegments[] = [
                'start_date' => $fallbackPeriod . '-01',
                'harga_beli' => floatval($hbList[0] ?? 0),
                'harga_jual' => floatval($hjList[0] ?? 0),
            ];
        }

        $sum = $calculated['summary'] ?? [];
        $gajiOpDetected = floatval($supplemental['gaji_operator'] ?? ($sum['gaji_operator_terdeteksi_rp'] ?? 0));
        $gajiAdminDetected = floatval($supplemental['gaji_admin'] ?? ($sum['gaji_admin_terdeteksi_rp'] ?? 500000));

        return [
            'bulan_tahun' => $fallbackPeriod,
            'skala' => $skala,
            'opening' => [
                'totalisator_awal' => floatval($openingRaw['totalisator_awal'] ?? ($sum['totalisator_awal'] ?? 0)),
                'stok_awal' => floatval($openingRaw['stok_awal'] ?? ($sum['stok_awal_liter'] ?? 0)),
                'harga_beli_stok_awal' => floatval($headerPrices['opening_stock_buy_price'] ?? ($priceSegments[0]['harga_beli'] ?? 0)),
                'saldo_awal_modal' => 0.0,
                'sisa_do_awal_kl' => floatval($openingRaw['sisa_do_awal_kl'] ?? 0),
                'belum_disetor_awal' => floatval($openingRaw['belum_disetor_awal'] ?? 0),
            ],
            'price_segments_input' => $priceSegments,
            'rows' => $rows,
            'monthly' => [
                'gaji_operator_mode' => $gajiOpDetected > 0 ? 'manual' : 'auto',
                'gaji_operator_manual' => round($gajiOpDetected, 0),
                'thr_operator' => 0,
                'gaji_admin' => round($gajiAdminDetected > 0 ? $gajiAdminDetected : 500000, 0),
                'alokasi_modal_persen' => 10,
                'saldo_laba_belum_dibagi_lalu' => 0,
                'bunga_bank' => 0,
                'pajak_bank' => 0,
                'kas_kecil' => 0,
                'piutang_akhir' => 0,
                'real_uang_bank' => 0,
            ],
        ];
    }

    /**
     * Allow editing an archive record that was originally uploaded as a raw Excel file
     * by reconstructing its mandatory grid_input from processing_result.
     */
    protected static function convertProcessedResultToGridInput(array $res, string $period, float $skala): array
    {
        $sum = $res['summary'] ?? [];
        $mk = $res['modal_kerja'] ?? [];
        $ps = $res['profit_sharing'] ?? [];
        $segments = $res['segments'] ?? [];
        $dailyRows = $res['daily_rows'] ?? [];

        $priceRules = [];
        foreach ($segments as $seg) {
            if (!empty($seg['start_date'])) {
                $priceRules[] = [
                    'start_date' => $seg['start_date'],
                    'harga_beli' => floatval($seg['harga_beli'] ?? 0),
                    'harga_jual' => floatval($seg['harga_jual'] ?? 0),
                ];
            }
        }
        if (empty($priceRules)) {
            $priceRules[] = ['start_date' => $period . '-01', 'harga_beli' => 0, 'harga_jual' => 0];
        }

        $rows = [];
        foreach ($dailyRows as $dr) {
            $rincian = $dr['pengeluaran_rincian'] ?? [];
            $sumRincian = array_sum(array_map('floatval', $rincian));
            $totExp = floatval($dr['pengeluaran_rp'] ?? ($dr['pengeluaran_harian_rp'] ?? 0));
            $rows[] = [
                'tanggal' => $dr['tanggal'] ?? '',
                'shift_ke' => 1,
                'operator' => ($dr['operator'] ?? '-') === '-' ? '' : ($dr['operator'] ?? ''),
                'totalisator_awal' => floatval($dr['totalisator_awal'] ?? 0),
                'totalisator_akhir' => floatval($dr['totalisator_akhir'] ?? 0),
                'test_pump' => floatval($dr['test_pump_liter'] ?? 0),
                'bbm_keluar_lain' => floatval($dr['bbm_keluar_lain_liter'] ?? 0),
                'pembelian_do' => floatval($dr['pembelian_do_liter'] ?? 0),
                'bbm_datang' => floatval($dr['bbm_datang_liter'] ?? 0),
                'stik_akhir_cm' => floatval($dr['stik_akhir_cm'] ?? 0),
                'ongkos_bongkar' => floatval($rincian['ongkos_bongkar'] ?? 0),
                'biaya_tf' => floatval($rincian['biaya_tf'] ?? 0),
                'atk' => floatval($rincian['atk'] ?? 0),
                'listrik' => floatval($rincian['listrik'] ?? 0),
                'air' => floatval($rincian['air'] ?? 0),
                'internet' => floatval($rincian['internet'] ?? 0),
                'cashback' => floatval($rincian['cashback'] ?? 0) + floatval($rincian['discount'] ?? 0),
                'asuransi' => floatval($rincian['asuransi'] ?? 0),
                'lain_lain' => $sumRincian > 0 ? floatval($rincian['lain_lain'] ?? 0) : $totExp,
                'ket_pengeluaran' => $dr['keterangan_pengeluaran'] ?? ($dr['ket_pengeluaran'] ?? ''),
                'hutang_bakulan' => floatval($dr['hutang_bakulan_rp'] ?? 0),
                'setor_tunai' => floatval($dr['setor_tunai_rp'] ?? 0),
                'piutang' => floatval($dr['piutang_harian_rp'] ?? ($dr['piutang_rp'] ?? 0)),
                'setor_qris' => floatval($dr['setor_qris_rp'] ?? 0),
                'setor_transfer' => floatval($dr['setor_transfer_rp'] ?? 0),
            ];
        }

        $gajiOp = floatval($sum['gaji_operator_terdeteksi_rp'] ?? 0);

        return [
            'bulan_tahun' => $period,
            'skala' => floatval($res['meta']['skala_tangki'] ?? $skala),
            'opening' => [
                'totalisator_awal' => floatval($sum['totalisator_awal'] ?? 0),
                'stok_awal' => floatval($sum['stok_awal_liter'] ?? 0),
                'harga_beli_stok_awal' => floatval($segments[0]['harga_beli_stok_awal'] ?? ($priceRules[0]['harga_beli'] ?? 0)),
                'saldo_awal_modal' => floatval($mk['saldo_awal_modal_rp'] ?? 0),
                'sisa_do_awal_kl' => floatval($mk['sisa_do_awal_kl'] ?? 0),
                'belum_disetor_awal' => floatval($mk['belum_disetor_awal_rp'] ?? 0),
            ],
            'price_segments_input' => $priceRules,
            'rows' => $rows,
            'monthly' => [
                'gaji_operator_mode' => $gajiOp > 0 ? 'manual' : 'auto',
                'gaji_operator_manual' => $gajiOp,
                'thr_operator' => floatval($sum['thr_operator_rp'] ?? 0),
                'gaji_admin' => floatval($sum['gaji_admin_terdeteksi_rp'] ?? 500000),
                'alokasi_modal_persen' => floatval($ps['alokasi_modal_persen'] ?? 10),
                'saldo_laba_belum_dibagi_lalu' => floatval($ps['saldo_laba_belum_dibagi_lalu_rp'] ?? 0),
                'bunga_bank' => floatval($mk['bunga_bank_rp'] ?? 0),
                'pajak_bank' => floatval($mk['pajak_bank_rp'] ?? 0),
                'kas_kecil' => floatval($mk['kas_kecil_rp'] ?? 0),
                'piutang_akhir' => floatval($mk['piutang_akhir_rp'] ?? 0),
                'real_uang_bank' => floatval($mk['real_uang_bank_rp'] ?? 0),
            ],
        ];
    }

    protected static function buildSegments(array $dailyRows, float $openingStockBuyPrice = 0.0): array
    {
        if (empty($dailyRows)) {
            return [];
        }

        $groups = [];
        $currentKey = null;
        $currentRows = [];

        foreach ($dailyRows as $row) {
            $key = number_format($row['harga_beli'], 3, '.', '') . '_' . number_format($row['harga_jual'], 2, '.', '');
            if ($currentKey !== null && $key !== $currentKey) {
                $groups[] = $currentRows;
                $currentRows = [];
            }
            $currentKey = $key;
            $currentRows[] = $row;
        }
        if (!empty($currentRows)) {
            $groups[] = $currentRows;
        }

        $segments = [];
        $prevSegmentBuyPrice = null;

        foreach ($groups as $idx => $rows) {
            $first = $rows[0];
            $last = end($rows);
            $hb = floatval($first['harga_beli']);
            $hj = floatval($first['harga_jual']);
            $stokAwal = floatval($first['stok_awal_liter']);
            $bbmDatang = round(array_sum(array_column($rows, 'bbm_datang_liter')), 3);
            $keluarNozzle = round(array_sum(array_column($rows, 'keluar_nozzle_liter')), 3);
            $testPump = round(array_sum(array_column($rows, 'test_pump_liter')), 3);
            $keluarLain = round(array_sum(array_column($rows, 'bbm_keluar_lain_liter')), 3);
            $penjualan = round(array_sum(array_column($rows, 'penjualan_liter')), 3);
            $penjualanRp = round(array_sum(array_column($rows, 'penjualan_rp')), 0);
            $stokTeoritis = floatval($last['stok_akhir_teoritis_liter']);
            $losses = round(array_sum(array_column($rows, 'losses_gain_liter')), 3);
            $lossesRp = round(array_sum(array_column($rows, 'losses_gain_rp')), 0);

            $hbStokAwal = $prevSegmentBuyPrice ?? ($openingStockBuyPrice > 0 ? $openingStockBuyPrice : $hb);
            $endingStockLiter = !empty($last['has_stok_aktual'])
                ? floatval($last['stok_akhir_aktual_liter'])
                : floatval($last['stok_akhir_teoritis_liter']);

            $stokAwalRp = round($stokAwal * $hbStokAwal, 0);
            $bbmDatangRp = round($bbmDatang * $hb, 0);
            $jumlahPembelianLiter = round($stokAwal + $bbmDatang, 3);
            $nilaiPembelianRp = ($stokAwal * $hbStokAwal) + ($bbmDatang * $hb);
            $sisaStokTeoritisRp = round($stokTeoritis * $hb, 0);
            $sisaStokAkhirRp = round($endingStockLiter * $hb, 0);
            $nilaiPenjualanBersihRp = $penjualanRp + ($endingStockLiter * $hb);
            $labaKotorSegmen = round($nilaiPenjualanBersihRp - $nilaiPembelianRp, 0);
            $revaluasiStokRp = round($stokAwal * ($hb - $hbStokAwal), 0);
            $prevSegmentBuyPrice = $hb;

            $segments[] = [
                'segmen_index' => $idx + 1,
                'start_date' => $first['tanggal'],
                'end_date' => $last['tanggal'],
                'days_count' => count($rows),
                'harga_beli' => $hb,
                'harga_beli_stok_awal' => $hbStokAwal,
                'harga_jual' => $hj,
                'margin_per_liter' => round($hj - $hb, 2),
                'stok_awal_liter' => $stokAwal,
                'stok_awal_rp' => $stokAwalRp,
                'bbm_datang_liter' => $bbmDatang,
                'bbm_datang_rp' => $bbmDatangRp,
                'jumlah_pembelian_liter' => $jumlahPembelianLiter,
                'jumlah_pembelian_rp' => round($nilaiPembelianRp, 0),
                'totalisator_awal' => $first['totalisator_awal'],
                'totalisator_akhir' => $last['totalisator_akhir'],
                'keluar_nozzle_liter' => $keluarNozzle,
                'test_pump_liter' => $testPump,
                'keluar_lain_liter' => $keluarLain,
                'penjualan_liter' => $penjualan,
                'penjualan_rp' => $penjualanRp,
                'stok_akhir_teoritis_liter' => $stokTeoritis,
                'sisa_stok_teoritis_rp' => $sisaStokTeoritisRp,
                'stik_akhir_cm' => floatval($last['stik_akhir_cm'] ?? 0),
                'stok_akhir_aktual_liter' => $endingStockLiter,
                'sisa_stok_akhir_rp' => $sisaStokAkhirRp,
                'jumlah_penjualan_bersih_rp' => round($nilaiPenjualanBersihRp, 0),
                'losses_gain_liter' => $losses,
                'losses_gain_persen' => $penjualan > 0 ? round(($losses / $penjualan) * 100, 3) : 0.0,
                'losses_gain_rp' => $lossesRp,
                'losses_gain_status' => abs($losses) < 0.005 ? 'Pas' : ($losses < 0 ? 'Losses' : 'Gain'),
                'revaluasi_stok_rp' => $revaluasiStokRp,
                'laba_kotor_rp' => $labaKotorSegmen,
            ];
        }

        return $segments;
    }

    protected static function normalizePriceRules(array $rules, Carbon $periodCarbon, Shop $shop): array
    {
        $clean = [];
        foreach ($rules as $r) {
            $startDate = trim((string) ($r['start_date'] ?? ($r['mulai_tanggal'] ?? '')));
            $hb = self::parseNumeric($r['harga_beli'] ?? 0);
            $tebus2kl = self::parseNumeric($r['harga_tebus_2kl'] ?? 0);
            if ($hb <= 0 && $tebus2kl > 0) {
                $hb = round($tebus2kl / 2000, 3);
            }
            $hj = self::parseNumeric($r['harga_jual'] ?? 0);
            if ($hb > 0 || $hj > 0) {
                $clean[] = [
                    'start_date' => $startDate !== '' ? $startDate : $periodCarbon->copy()->startOfMonth()->format('Y-m-d'),
                    'harga_beli' => $hb,
                    'harga_jual' => $hj,
                ];
            }
        }

        if (empty($clean)) {
            $def = self::resolveDefaultPrice($shop, $periodCarbon);
            $clean[] = [
                'start_date' => $periodCarbon->copy()->startOfMonth()->format('Y-m-d'),
                'harga_beli' => $def['harga_beli'],
                'harga_jual' => $def['harga_jual'],
            ];
        }

        usort($clean, fn($a, $b) => strcmp($a['start_date'], $b['start_date']));
        return $clean;
    }

    protected static function resolvePriceForDate(string $date, array $priceRules): array
    {
        $selected = $priceRules[0];
        foreach ($priceRules as $rule) {
            if ($date >= $rule['start_date']) {
                $selected = $rule;
            }
        }
        return [floatval($selected['harga_beli']), floatval($selected['harga_jual'])];
    }

    protected static function resolveDefaultPrice(Shop $shop, Carbon $periodCarbon): array
    {
        $endOfMonth = $periodCarbon->copy()->endOfMonth()->endOfDay();
        $price = Price::where(function ($q) use ($shop) {
            $q->where('shop_id', $shop->id)->orWhereNull('shop_id');
        })
            ->where(function ($q) use ($endOfMonth) {
                $q->whereNull('effective_at')->orWhere('effective_at', '<=', $endOfMonth);
            })
            ->orderByRaw('COALESCE(effective_at, created_at) DESC')
            ->first();

        if (!$price) {
            $price = Price::latest('id')->first();
        }

        return [
            'harga_beli' => floatval($price->harga_beli ?? 11376.293),
            'harga_jual' => floatval($price->harga_jual ?? 12200),
        ];
    }

    protected static function parseMonth(string $bulanTahun): Carbon
    {
        if (preg_match('/^(\d{4})-(\d{2})$/', trim($bulanTahun), $m)) {
            return Carbon::createFromDate((int) $m[1], (int) $m[2], 1);
        }
        return Carbon::now()->startOfMonth();
    }

    /**
     * Parse Indonesian/US formatted numbers as well as simple Excel arithmetic cells (e.g. "=65.57*200+30*200").
     */
    public static function parseNumeric($value): float
    {
        if ($value === null || $value === '') {
            return 0.0;
        }
        if (is_int($value) || is_float($value)) {
            return is_nan((float) $value) || is_infinite((float) $value) ? 0.0 : floatval($value);
        }

        $str = trim(str_replace(['Rp', 'rp', 'ℓ', 'KL', 'kl', "\u{00A0}", ' '], '', (string) $value));
        $str = preg_replace('/[,-]+$/', '', $str) ?? $str;
        if ($str === '' || $str === '-') {
            return 0.0;
        }

        if (str_starts_with($str, '=')) {
            $expr = substr($str, 1);
            return self::evaluateArithmeticExpression($expr);
        }

        // Evaluate inline arithmetic like "65.57*200+30*200" when operators appear outside leading sign.
        if (preg_match('/^[0-9.,+\-*\/()]+$/', $str) && preg_match('/[+*\/]|(?<=\d)-/', $str)) {
            return self::evaluateArithmeticExpression($str);
        }

        return self::parseSingleNumberToken($str);
    }

    protected static function parseSingleNumberToken(string $str): float
    {
        $str = trim($str);
        if ($str === '' || $str === '-') {
            return 0.0;
        }

        $negative = false;
        if (str_starts_with($str, '(') && str_ends_with($str, ')')) {
            $negative = true;
            $str = substr($str, 1, -1);
        } elseif (str_starts_with($str, '-')) {
            $negative = true;
            $str = ltrim(substr($str, 1));
        } elseif (str_starts_with($str, '+')) {
            $str = ltrim(substr($str, 1));
        }

        if (str_contains($str, ',') && str_contains($str, '.')) {
            if (strrpos($str, ',') > strrpos($str, '.')) {
                $str = str_replace('.', '', $str);
                $str = str_replace(',', '.', $str);
            } else {
                $str = str_replace(',', '', $str);
            }
        } elseif (substr_count($str, '.') > 1) {
            $str = str_replace('.', '', $str);
        } elseif (substr_count($str, ',') > 1) {
            $last = strrpos($str, ',');
            $str = str_replace(',', '', substr($str, 0, $last)) . '.' . substr($str, $last + 1);
        } elseif (str_contains($str, ',')) {
            $parts = explode(',', $str);
            if (strlen($parts[1]) === 3 && strlen($parts[0]) <= 3 && (int) $parts[0] > 0) {
                $str = str_replace(',', '', $str);
            } else {
                $str = str_replace(',', '.', $str);
            }
        }

        $num = is_numeric($str) ? floatval($str) : 0.0;
        return $negative ? -$num : $num;
    }

    /**
     * Safe shunting-yard evaluator for pure arithmetic expressions (+, -, *, /, parentheses).
     */
    protected static function evaluateArithmeticExpression(string $expr): float
    {
        $expr = trim($expr);
        if ($expr === '' || !preg_match('/^[0-9.,+\-*\/()\s]+$/', $expr)) {
            return 0.0;
        }

        preg_match_all('/[0-9][0-9.,]*|[+\-*\/()]/', $expr, $matches);
        $rawTokens = $matches[0] ?? [];
        if (empty($rawTokens)) {
            return 0.0;
        }

        $output = [];
        $ops = [];
        $prec = ['+' => 1, '-' => 1, '*' => 2, '/' => 2, 'u-' => 3];
        $prevType = 'start';

        foreach ($rawTokens as $tok) {
            if (preg_match('/^[0-9]/', $tok)) {
                $output[] = self::parseSingleNumberToken($tok);
                $prevType = 'num';
            } elseif ($tok === '(') {
                $ops[] = '(';
                $prevType = '(';
            } elseif ($tok === ')') {
                while (!empty($ops) && end($ops) !== '(') {
                    $output[] = array_pop($ops);
                }
                if (!empty($ops) && end($ops) === '(') {
                    array_pop($ops);
                }
                $prevType = ')';
            } else {
                $op = $tok;
                if (($op === '-' || $op === '+') && in_array($prevType, ['start', '(', 'op'], true)) {
                    if ($op === '+') {
                        continue;
                    }
                    $op = 'u-';
                }
                while (!empty($ops) && end($ops) !== '(' && ($prec[end($ops)] ?? 0) >= ($prec[$op] ?? 0)) {
                    if ($op === 'u-' && end($ops) === 'u-') {
                        break;
                    }
                    $output[] = array_pop($ops);
                }
                $ops[] = $op;
                $prevType = 'op';
            }
        }

        while (!empty($ops)) {
            $op = array_pop($ops);
            if ($op !== '(') {
                $output[] = $op;
            }
        }

        $stack = [];
        foreach ($output as $item) {
            if (is_float($item) || is_int($item)) {
                $stack[] = (float) $item;
            } elseif ($item === 'u-') {
                if (empty($stack)) {
                    return 0.0;
                }
                $stack[] = -array_pop($stack);
            } else {
                if (count($stack) < 2) {
                    return 0.0;
                }
                $b = array_pop($stack);
                $a = array_pop($stack);
                $stack[] = match ($item) {
                    '+' => $a + $b,
                    '-' => $a - $b,
                    '*' => $a * $b,
                    '/' => abs($b) > 1e-12 ? ($a / $b) : 0.0,
                    default => 0.0,
                };
            }
        }

        return isset($stack[0]) && is_finite($stack[0]) ? (float) $stack[0] : 0.0;
    }
}
