<?php

namespace App\Services;

use App\Models\Price;
use App\Models\Shop;
use Carbon\Carbon;

class BackdateStandaloneCalculationService
{
    /**
     * Menghitung seluruh metrik laporan backdate secara mandiri dari input mentah Excel.
     */
    public static function calculate(array $rawPayload, Shop $shop, ?string $period = null): array
    {
        $rawRows = $rawPayload['raw_rows'] ?? [];
        $doPurchases = $rawPayload['do_purchases'] ?? [];
        $headerPrices = $rawPayload['header_prices'] ?? ['harga_beli' => [], 'harga_jual' => []];
        $supplemental = $rawPayload['supplemental_expenses'] ?? ['gaji_operator' => 0.0, 'gaji_admin' => 0.0, 'source_sheet' => null];
        $opening = $rawPayload['opening'] ?? ['totalisator_awal' => 0.0, 'stok_awal' => 0.0];
        $skala = floatval($rawPayload['shop_skala'] ?? ($shop->skala > 0 ? $shop->skala : 21.49));

        $masterPrices = Price::where(function ($q) use ($shop) {
            $q->where('shop_id', $shop->id)->orWhereNull('shop_id');
        })->orderBy('effective_at', 'asc')->get();
        $allGlobalPrices = Price::orderBy('effective_at', 'asc')->get();

        $rowsByDate = [];
        foreach ($rawRows as $row) {
            $date = $row['tanggal'] ?? null;
            if (!$date) {
                continue;
            }
            $rowsByDate[$date][] = $row;
        }
        ksort($rowsByDate);

        $dailyRows = [];
        $prevTotAkhir = floatval($opening['totalisator_awal'] ?? 0);
        $prevStokAkhir = floatval($opening['stok_awal'] ?? 0);
        $priceSourceCounts = [];
        $doAvgBuyPrice = self::resolveAverageDoBuyPrice($doPurchases);

        $expenseTotals = [
            'ongkos_bongkar' => 0.0,
            'listrik' => 0.0,
            'air' => 0.0,
            'internet' => 0.0,
            'atk' => 0.0,
            'cashback' => 0.0,
            'biaya_tf' => 0.0,
            'asuransi' => 0.0,
            'discount' => 0.0,
            'lain_lain' => 0.0,
        ];

        $shiftCountTotal = 0;
        $lastActiveBuyPrice = 0.0;
        $lastActiveSellPrice = 0.0;
        $firstActiveBuyPrice = 0.0;
        $firstActiveSellPrice = 0.0;

        foreach ($rowsByDate as $date => $shifts) {
            $shiftCountTotal += count($shifts);

            $totAwal = self::resolveDayStartTotalisator($shifts, $prevTotAkhir);
            $totAkhir = self::resolveDayEndTotalisator($shifts, $totAwal);
            $keluarNozzle = self::computeDayNozzleOutput($shifts, $totAwal, $totAkhir);
            $prevTotAkhir = $totAkhir > 0 ? $totAkhir : $prevTotAkhir;

            $testPump = 0.0;
            $keluarLain = 0.0;
            $volJualExcel = 0.0;
            $rpJualExcel = 0.0;
            $bbmDatang = 0.0;
            $pembelianDo = 0.0;
            $pengeluaranHarian = 0.0;
            $setorTunai = 0.0;
            $setorQris = 0.0;
            $setorTransfer = 0.0;
            $piutang = 0.0;
            $hutangBakulan = 0.0;
            $operators = [];
            $notes = [];
            $stikCm = 0.0;
            $stokAkhirAktual = 0.0;
            $dayExpenses = array_fill_keys(array_keys($expenseTotals), 0.0);

            foreach ($shifts as $s) {
                $testPump += floatval($s['test_pump'] ?? 0);
                $keluarLain += floatval($s['bbm_keluar_lain'] ?? 0);
                $volJualExcel += floatval($s['vol_jual_excel'] ?? 0);
                $rpJualExcel += floatval($s['rp_jual_excel'] ?? 0);
                $bbmDatang += floatval($s['bbm_datang'] ?? 0);
                $pembelianDo += floatval($s['pembelian_do'] ?? 0);
                $pengeluaranHarian += floatval($s['pengeluaran_total'] ?? 0);
                $setorTunai += floatval($s['setor_tunai'] ?? 0);
                $setorQris += floatval($s['setor_qris'] ?? 0);
                $setorTransfer += floatval($s['setor_transfer'] ?? 0);
                $piutang += floatval($s['piutang'] ?? 0);
                $hutangBakulan += floatval($s['hutang_bakulan'] ?? 0);

                if (!empty($s['operator'])) {
                    $operators[] = $s['operator'];
                }
                if (!empty($s['ket_pengeluaran'])) {
                    $notes[] = $s['ket_pengeluaran'];
                }
                if (floatval($s['stik_akhir_cm'] ?? 0) > 0) {
                    $stikCm = floatval($s['stik_akhir_cm']);
                }
                if (floatval($s['stok_akhir_liter'] ?? 0) > 0) {
                    $stokAkhirAktual = floatval($s['stok_akhir_liter']);
                }

                $rincian = $s['pengeluaran_rincian'] ?? [];
                foreach ($expenseTotals as $k => $v) {
                    $val = floatval($rincian[$k] ?? 0);
                    $expenseTotals[$k] += $val;
                    $dayExpenses[$k] += $val;
                }
            }

            $penjualanLiter = max(0.0, round($keluarNozzle - $testPump - $keluarLain, 3));

            $stokAwal = $prevStokAkhir > 0
                ? $prevStokAkhir
                : self::resolveFirstAvailableStokAwal($shifts, $shop, $skala);

            $stokAkhirTeoritis = round($stokAwal + $bbmDatang - $keluarLain - $penjualanLiter, 3);

            if ($penjualanLiter <= 0.001 && $volJualExcel <= 0.001 && $lastActiveSellPrice > 0) {
                $hargaBeli = $lastActiveBuyPrice;
                $hargaJual = $lastActiveSellPrice;
                $priceSource = 'inherited_active_day';
            } else {
                [$hargaBeli, $hargaJual, $priceSource] = self::resolveDayPrices(
                    $date,
                    $volJualExcel,
                    $rpJualExcel,
                    $headerPrices,
                    $doAvgBuyPrice,
                    $masterPrices,
                    $allGlobalPrices
                );
                if ($penjualanLiter > 0.001 || $volJualExcel > 0.001) {
                    $lastActiveBuyPrice = $hargaBeli;
                    $lastActiveSellPrice = $hargaJual;
                    if ($firstActiveSellPrice <= 0) {
                        $firstActiveBuyPrice = $hargaBeli;
                        $firstActiveSellPrice = $hargaJual;
                    }
                }
            }
            $priceSourceCounts[$priceSource] = ($priceSourceCounts[$priceSource] ?? 0) + 1;

            $hasStikAktual = $stokAkhirAktual > 0;
            $lossesGainLiter = $hasStikAktual ? round($stokAkhirAktual - $stokAkhirTeoritis, 3) : 0.0;
            $lossesGainRp = $hasStikAktual ? round($lossesGainLiter * $hargaBeli, 0) : 0.0;
            $penjualanRp = round($penjualanLiter * $hargaJual, 0);
            $labaKotor = round(($penjualanLiter * ($hargaJual - $hargaBeli)) + $lossesGainRp, 0);

            $prevStokAkhir = $hasStikAktual ? $stokAkhirAktual : $stokAkhirTeoritis;

            $dailyRows[] = [
                'tanggal' => $date,
                'operator' => implode(', ', array_values(array_unique($operators))) ?: '-',
                'shifts_count' => count($shifts),
                'totalisator_awal' => round($totAwal, 3),
                'totalisator_akhir' => round($totAkhir, 3),
                'keluar_nozzle_liter' => round($keluarNozzle, 3),
                'test_pump_liter' => round($testPump, 3),
                'bbm_keluar_lain_liter' => round($keluarLain, 3),
                'penjualan_liter' => $penjualanLiter,
                'penjualan_liter_excel' => round($volJualExcel, 3),
                'selisih_vol_excel_liter' => round($penjualanLiter - $volJualExcel, 3),
                'harga_beli' => $hargaBeli,
                'harga_jual' => $hargaJual,
                'price_source' => $priceSource,
                'penjualan_rp' => $penjualanRp,
                'penjualan_rp_excel' => round($rpJualExcel, 0),
                'stok_awal_liter' => round($stokAwal, 3),
                'bbm_datang_liter' => round($bbmDatang, 3),
                'pembelian_do_liter' => round($pembelianDo, 3),
                'stok_akhir_teoritis_liter' => $stokAkhirTeoritis,
                'stik_akhir_cm' => round($stikCm, 2),
                'stok_akhir_aktual_liter' => round($stokAkhirAktual, 3),
                'has_stok_aktual' => $hasStikAktual,
                'losses_gain_liter' => $lossesGainLiter,
                'losses_gain_rp' => $lossesGainRp,
                'losses_gain_status' => !$hasStikAktual ? 'Tanpa Stik' : ($lossesGainLiter < 0 ? 'Losses' : ($lossesGainLiter > 0 ? 'Gain' : 'Pas')),
                'pengeluaran_rincian' => array_map(fn($v) => round($v, 0), $dayExpenses),
                'pengeluaran_rp' => round($pengeluaranHarian, 0),
                'keterangan_pengeluaran' => implode('; ', array_values(array_unique($notes))),
                'setor_tunai_rp' => round($setorTunai, 0),
                'setor_qris_rp' => round($setorQris, 0),
                'setor_transfer_rp' => round($setorTransfer, 0),
                'total_setoran_rp' => round($setorTunai + $setorQris + $setorTransfer, 0),
                'piutang_rp' => round($piutang, 0),
                'hutang_bakulan_rp' => round($hutangBakulan, 0),
                'laba_kotor_rp' => $labaKotor,
            ];
        }

        if ($firstActiveSellPrice > 0) {
            foreach ($dailyRows as &$dr) {
                if (($dr['penjualan_liter'] ?? 0) <= 0.001 && ($dr['penjualan_liter_excel'] ?? 0) <= 0.001) {
                    $dr['harga_beli'] = $firstActiveBuyPrice;
                    $dr['harga_jual'] = $firstActiveSellPrice;
                    if (!empty($dr['has_stok_aktual'])) {
                        $dr['losses_gain_rp'] = round($dr['losses_gain_liter'] * $firstActiveBuyPrice, 0);
                        $dr['laba_kotor_rp'] = $dr['losses_gain_rp'];
                    }
                    $dr['price_source'] = 'inherited_first_active';
                } else {
                    break;
                }
            }
            unset($dr);
        }

        $openingBuyPrice = floatval($headerPrices['opening_stock_buy_price'] ?? 0);
        $segments = self::buildPriceSegments($dailyRows, $openingBuyPrice);

        $totalHari = count($dailyRows);
        $sumKeluarNozzle = round(array_sum(array_column($dailyRows, 'keluar_nozzle_liter')), 3);
        $sumTestPump = round(array_sum(array_column($dailyRows, 'test_pump_liter')), 3);
        $sumKeluarLain = round(array_sum(array_column($dailyRows, 'bbm_keluar_lain_liter')), 3);
        $sumLiterTerjual = round(array_sum(array_column($dailyRows, 'penjualan_liter')), 3);
        $sumLiterExcel = round(array_sum(array_column($dailyRows, 'penjualan_liter_excel')), 3);
        $sumOmsetRp = round(array_sum(array_column($dailyRows, 'penjualan_rp')), 0);
        $sumOmsetExcelRp = round(array_sum(array_column($dailyRows, 'penjualan_rp_excel')), 0);
        $sumBbmDatang = round(array_sum(array_column($dailyRows, 'bbm_datang_liter')), 3);
        $sumPembelianDoKolom = round(array_sum(array_column($dailyRows, 'pembelian_do_liter')), 3);
        $sumLossesLiter = round(array_sum(array_column($dailyRows, 'losses_gain_liter')), 3);
        $sumLossesRp = round(array_sum(array_column($dailyRows, 'losses_gain_rp')), 0);
        $sumLabaKotor = round(array_sum(array_column($segments, 'laba_kotor_rp')), 0);
        $sumRevaluasiStok = round(array_sum(array_column($segments, 'revaluasi_stok_rp')), 0);
        $sumPengeluaranHarian = round(array_sum(array_column($dailyRows, 'pengeluaran_rp')), 0);
        $sumSetorTunai = round(array_sum(array_column($dailyRows, 'setor_tunai_rp')), 0);
        $sumSetorQris = round(array_sum(array_column($dailyRows, 'setor_qris_rp')), 0);
        $sumSetorTransfer = round(array_sum(array_column($dailyRows, 'setor_transfer_rp')), 0);
        $sumTotalSetoran = round(array_sum(array_column($dailyRows, 'total_setoran_rp')), 0);
        $sumPiutang = round(array_sum(array_column($dailyRows, 'piutang_rp')), 0);
        $sumHutangBakulan = round(array_sum(array_column($dailyRows, 'hutang_bakulan_rp')), 0);

        $gajiOperator = round(floatval($supplemental['gaji_operator'] ?? 0), 0);
        $gajiAdmin = round(floatval($supplemental['gaji_admin'] ?? 0), 0);
        $totalBiayaOperasional = $sumPengeluaranHarian + $gajiOperator + $gajiAdmin;
        $labaBersihOperasional = $sumLabaKotor - $totalBiayaOperasional;

        $firstRow = !empty($dailyRows) ? $dailyRows[0] : null;
        $lastRow = !empty($dailyRows) ? end($dailyRows) : null;

        $doPurchasesInPeriod = array_values(array_filter($doPurchases, fn($d) => !isset($d['in_period']) || $d['in_period'] === true));
        $totalDoSheetKl = round(array_sum(array_column($doPurchases, 'jumlah_kl')), 2);
        $doSheetInPeriodKl = round(array_sum(array_column($doPurchasesInPeriod, 'jumlah_kl')), 2);
        $pembelianDoKolomKl = round($sumPembelianDoKolom / 1000, 2);
        $doKl = $sumPembelianDoKolom > 0 ? $pembelianDoKolomKl : ($doSheetInPeriodKl > 0 ? $doSheetInPeriodKl : $totalDoSheetKl);

        $dailyDoPurchases = [];
        foreach ($dailyRows as $dr) {
            if (($dr['pembelian_do_liter'] ?? 0) > 0) {
                $dailyDoPurchases[] = [
                    'tanggal' => $dr['tanggal'],
                    'liter' => round($dr['pembelian_do_liter'], 3),
                    'kl' => round($dr['pembelian_do_liter'] / 1000, 2),
                ];
            }
        }

        $fieldAudit = self::buildFieldAudit($rawPayload, $dailyRows, $priceSourceCounts, $supplemental);

        return [
            'engine' => 'standalone_v1',
            'period' => $period ?: ($rawPayload['period'] ?? 'Multi-Periode'),
            'meta' => [
                'source_filename' => $rawPayload['source_filename'] ?? '',
                'daily_sheet_name' => $rawPayload['daily_sheet_name'] ?? null,
                'available_sheets' => $rawPayload['available_sheets'] ?? [],
                'skala_tangki' => $skala,
                'calculated_at' => Carbon::now()->toIso8601String(),
            ],
            'summary' => [
                'total_hari_aktif' => $totalHari,
                'total_shift' => $shiftCountTotal,
                'totalisator_awal' => $firstRow['totalisator_awal'] ?? 0.0,
                'totalisator_akhir' => $lastRow['totalisator_akhir'] ?? 0.0,
                'total_keluar_nozzle_liter' => $sumKeluarNozzle,
                'total_test_pump_liter' => $sumTestPump,
                'total_keluar_lain_liter' => $sumKeluarLain,
                'total_liter_terjual' => $sumLiterTerjual,
                'total_liter_excel' => $sumLiterExcel,
                'selisih_liter_hitung_vs_excel' => round($sumLiterTerjual - $sumLiterExcel, 3),
                'rata_rata_harian_liter' => $totalHari > 0 ? round($sumLiterTerjual / $totalHari, 2) : 0.0,
                'total_omset_rp' => $sumOmsetRp,
                'total_omset_excel_rp' => $sumOmsetExcelRp,
                'total_bbm_datang_liter' => $sumBbmDatang,
                'total_bbm_datang_kl' => round($sumBbmDatang / 1000, 2),
                'total_pembelian_do_liter' => $sumPembelianDoKolom,
                'total_pembelian_do_kl' => $pembelianDoKolomKl,
                'total_do_sheet_kl' => $totalDoSheetKl,
                'total_do_sheet_in_period_kl' => $doSheetInPeriodKl,
                'selisih_pembelian_vs_masuk_liter' => round($sumPembelianDoKolom - $sumBbmDatang, 3),
                'total_do_pembelian_kl' => $doKl,
                'stok_awal_liter' => $firstRow['stok_awal_liter'] ?? 0.0,
                'stok_akhir_teoritis_liter' => $lastRow['stok_akhir_teoritis_liter'] ?? 0.0,
                'stok_akhir_aktual_liter' => $lastRow['stok_akhir_aktual_liter'] ?? 0.0,
                'stik_akhir_cm' => $lastRow['stik_akhir_cm'] ?? 0.0,
                'total_losses_gain_liter' => $sumLossesLiter,
                'total_losses_gain_persen' => $sumLiterTerjual > 0 ? round(($sumLossesLiter / $sumLiterTerjual) * 100, 3) : 0.0,
                'total_losses_gain_rp' => $sumLossesRp,
                'selisih_revaluasi_stok_rp' => $sumRevaluasiStok,
                'total_laba_kotor_rp' => $sumLabaKotor,
                'total_pengeluaran_harian_rp' => $sumPengeluaranHarian,
                'pengeluaran_harian_rincian' => $expenseTotals,
                'gaji_operator_terdeteksi_rp' => $gajiOperator,
                'gaji_admin_terdeteksi_rp' => $gajiAdmin,
                'total_biaya_operasional_rp' => $totalBiayaOperasional,
                'laba_operasional_bersih_rp' => $labaBersihOperasional,
                'total_setor_tunai_rp' => $sumSetorTunai,
                'total_setor_qris_rp' => $sumSetorQris,
                'total_setor_transfer_rp' => $sumSetorTransfer,
                'total_disetorkan_rp' => $sumTotalSetoran,
                'total_piutang_rp' => $sumPiutang,
                'total_hutang_bakulan_rp' => $sumHutangBakulan,
            ],
            'segments' => $segments,
            'daily_rows' => $dailyRows,
            'daily_do_purchases' => $dailyDoPurchases,
            'do_purchases' => $doPurchases,
            'field_audit' => $fieldAudit,
        ];
    }

    protected static function resolveDayStartTotalisator(array $shifts, float $prevEnd): float
    {
        foreach ($shifts as $s) {
            $t = floatval($s['totalisator_awal'] ?? 0);
            if ($t > 0) {
                return $t;
            }
        }
        return $prevEnd;
    }

    protected static function resolveDayEndTotalisator(array $shifts, float $dayStart): float
    {
        for ($i = count($shifts) - 1; $i >= 0; $i--) {
            $t = floatval($shifts[$i]['totalisator_akhir'] ?? 0);
            if ($t > 0) {
                return $t;
            }
        }
        return $dayStart;
    }

    /**
     * Menghitung keluaran nozzle dari pasangan totalisator per shift agar tahan terhadap multi-shift.
     */
    protected static function computeDayNozzleOutput(array $shifts, float $dayStart, float $dayEnd): float
    {
        $shiftSum = 0.0;
        $hasValidShiftPairs = false;

        foreach ($shifts as $s) {
            $a = floatval($s['totalisator_awal'] ?? 0);
            $b = floatval($s['totalisator_akhir'] ?? 0);
            if ($a > 0 && $b >= $a) {
                $shiftSum += ($b - $a);
                $hasValidShiftPairs = true;
            }
        }

        if ($hasValidShiftPairs) {
            return $shiftSum;
        }

        return $dayEnd >= $dayStart ? ($dayEnd - $dayStart) : 0.0;
    }

    protected static function resolveFirstAvailableStokAwal(array $shifts, Shop $shop, float $skala): float
    {
        foreach ($shifts as $s) {
            $v = floatval($s['stok_awal'] ?? 0);
            if ($v > 0) {
                return $v;
            }
        }
        $shopStik = floatval($shop->stik_awal ?? 0);
        return $shopStik > 200 ? $shopStik : round($shopStik * $skala, 3);
    }

    protected static function resolveAverageDoBuyPrice(array $doPurchases): float
    {
        $totalKl = 0.0;
        $totalNominal = 0.0;
        foreach ($doPurchases as $do) {
            $kl = floatval($do['jumlah_kl'] ?? 0);
            $nom = floatval($do['total_kotor'] ?? 0);
            if ($kl > 0 && $nom > 0) {
                $totalKl += $kl;
                $totalNominal += $nom;
            }
        }
        if ($totalKl > 0) {
            return BackdateExcelSummaryService::normalizeFuelPrice($totalNominal / ($totalKl * 1000));
        }
        foreach ($doPurchases as $do) {
            if (floatval($do['harga_beli_per_liter'] ?? 0) > 0) {
                return floatval($do['harga_beli_per_liter']);
            }
        }
        return 0.0;
    }

    protected static function resolveDayPrices(
        string $date,
        float $volJualExcel,
        float $rpJualExcel,
        array $headerPrices,
        float $doAvgBuyPrice,
        $masterPrices,
        $allGlobalPrices = null
    ): array {
        $hargaJual = 0.0;
        $hargaBeli = 0.0;
        $source = 'master_price';

        $matchedMaster = $masterPrices->filter(fn($p) => $p->effective_at <= $date . ' 23:59:59')->last()
            ?? $masterPrices->first();

        if ($volJualExcel > 0 && $rpJualExcel > 0) {
            $implied = round($rpJualExcel / $volJualExcel, 2);
            if ($implied >= 5000 && $implied <= 25000) {
                $hargaJual = $implied;
                $source = 'excel_implied';
            }
        }

        if ($hargaJual <= 0 && !empty($headerPrices['harga_jual'])) {
            $hargaJual = floatval(reset($headerPrices['harga_jual']));
            $source = 'excel_header';
        }

        if ($hargaJual > 0 && !empty($headerPrices['harga_jual'])) {
            foreach ($headerPrices['harga_jual'] as $idx => $hj) {
                if (abs(floatval($hj) - $hargaJual) <= 5 && !empty($headerPrices['harga_beli'][$idx])) {
                    $hargaBeli = floatval($headerPrices['harga_beli'][$idx]);
                    $source = $doAvgBuyPrice > 0 ? 'excel_do_and_header' : 'excel_header';
                    break;
                }
            }
        }

        // Cocokkan harga beli dari pasangan Harga Tebus atau tabel riwayat Stok-Penjualan bila harga header belum ketemu
        // atau memakai presisi 3 desimal dari tabel riwayat jika berselisih < Rp 1.
        if ($hargaJual > 0 && !empty($headerPrices['tebus_pairs'])) {
            foreach ($headerPrices['tebus_pairs'] as $pair) {
                if (abs(floatval($pair['harga_jual']) - $hargaJual) <= 50 && floatval($pair['harga_beli']) > 0) {
                    $pairHb = floatval($pair['harga_beli']);
                    if ($hargaBeli <= 0 || abs($pairHb - $hargaBeli) < 1.0) {
                        $hargaBeli = $pairHb;
                        $source = $hargaBeli > 0 ? ($source === 'excel_implied' ? 'excel_harga_tebus' : $source) : 'excel_harga_tebus';
                        break;
                    }
                }
            }
        }

        // Jika harga jual ditemukan di Excel, cocokkan harga beli yang sesuai pada master/referensi harga outlet lain
        // agar margin tidak keliru meminjam HPP periode lama.
        if ($hargaBeli <= 0 && $hargaJual > 0) {
            $byJualShop = $masterPrices->filter(fn($p) => abs(floatval($p->harga_jual) - $hargaJual) <= 50)->last();
            if ($byJualShop && floatval($byJualShop->harga_beli) > 0) {
                $hargaBeli = floatval($byJualShop->harga_beli);
            } elseif ($allGlobalPrices) {
                $byJualGlobal = $allGlobalPrices->filter(fn($p) => abs(floatval($p->harga_jual) - $hargaJual) <= 50)->last();
                if ($byJualGlobal && floatval($byJualGlobal->harga_beli) > 0) {
                    $hargaBeli = floatval($byJualGlobal->harga_beli);
                }
            }
        }

        if ($hargaBeli <= 0 && $doAvgBuyPrice > 0) {
            $hargaBeli = $doAvgBuyPrice;
            if ($source === 'master_price') {
                $source = 'excel_do';
            }
        }

        if ($hargaJual <= 0 && $matchedMaster) {
            $hargaJual = floatval($matchedMaster->harga_jual);
        }
        if ($hargaBeli <= 0 && $matchedMaster) {
            $candBeli = floatval($matchedMaster->harga_beli);
            if ($candBeli > 0 && $candBeli < $hargaJual && ($hargaJual - $candBeli) <= 2500) {
                $hargaBeli = $candBeli;
            }
        }

        if ($hargaJual <= 0) {
            $hargaJual = 12200.0;
        }
        if ($hargaBeli <= 0) {
            $hargaBeli = ($hargaJual > 9000) ? round($hargaJual - 823.71, 2) : 11376.29;
            $source = ($source === 'excel_implied') ? 'excel_implied_est_margin' : $source;
        }

        return [round($hargaBeli, 3), round($hargaJual, 2), $source];
    }

    protected static function buildPriceSegments(array $dailyRows, float $openingStockBuyPrice = 0.0): array
    {
        if (empty($dailyRows)) {
            return [];
        }

        $groups = [];
        $currentKey = null;
        $currentRows = [];

        foreach ($dailyRows as $row) {
            $key = number_format($row['harga_beli'], 2, '.', '') . '_' . number_format($row['harga_jual'], 2, '.', '');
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
            $penjualan = round(array_sum(array_column($rows, 'penjualan_liter')), 3);
            $penjualanRp = round(array_sum(array_column($rows, 'penjualan_rp')), 0);
            $stokTeoritis = floatval($last['stok_akhir_teoritis_liter']);
            $losses = round(array_sum(array_column($rows, 'losses_gain_liter')), 3);
            $lossesRp = round(array_sum(array_column($rows, 'losses_gain_rp')), 0);

            // Saat HPP berubah antar-segmen (atau dari HPP bulan sebelumnya pada segmen #1),
            // selisih valuasi (HB_baru - HB_lama) * stok_awal masuk ke perhitungan laba kotor periode.
            $hbStokAwal = $prevSegmentBuyPrice ?? ($openingStockBuyPrice > 0 ? $openingStockBuyPrice : $hb);
            $endingStockLiter = !empty($last['has_stok_aktual'])
                ? floatval($last['stok_akhir_aktual_liter'])
                : floatval($last['stok_akhir_teoritis_liter']);
            $nilaiPembelianRp = ($stokAwal * $hbStokAwal) + ($bbmDatang * $hb);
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
                'bbm_datang_liter' => $bbmDatang,
                'totalisator_awal' => $first['totalisator_awal'],
                'totalisator_akhir' => $last['totalisator_akhir'],
                'test_pump_liter' => round(array_sum(array_column($rows, 'test_pump_liter')), 3),
                'keluar_lain_liter' => round(array_sum(array_column($rows, 'bbm_keluar_lain_liter')), 3),
                'penjualan_liter' => $penjualan,
                'penjualan_rp' => $penjualanRp,
                'stok_akhir_teoritis_liter' => $stokTeoritis,
                'stok_akhir_aktual_liter' => $last['stok_akhir_aktual_liter'],
                'losses_gain_liter' => $losses,
                'losses_gain_persen' => $penjualan > 0 ? round(($losses / $penjualan) * 100, 3) : 0.0,
                'losses_gain_rp' => $lossesRp,
                'revaluasi_stok_rp' => $revaluasiStokRp,
                'laba_kotor_rp' => $labaKotorSegmen,
            ];
        }

        return $segments;
    }

    protected static function buildFieldAudit(array $rawPayload, array $dailyRows, array $priceSourceCounts, array $supplemental): array
    {
        $colMap = $rawPayload['daily_col_map'] ?? [];
        $totalDays = count($dailyRows);
        $hasStikDays = count(array_filter($dailyRows, fn($r) => $r['has_stok_aktual']));

        $checkCol = fn(string $key, string $label, string $note) => [
            'field' => $label,
            'found' => !empty($colMap[$key]),
            'note' => !empty($colMap[$key]) ? "Kolom #{$colMap[$key]} terdeteksi ({$note})" : "Tidak ditemukan di header sheet ({$note})",
        ];

        $items = [
            $checkCol('tanggal', 'Tanggal', 'acuan periode harian'),
            $checkCol('tot_awal', 'Totalisator Awal', 'penghitung meter awal'),
            $checkCol('tot_akhir', 'Totalisator Akhir', 'penghitung meter akhir'),
            $checkCol('test_pump', 'Test Pump', 'pengurang keluaran nozzle'),
            $checkCol('bbm_keluar_lain', 'Kirim / Keluar Lain', 'pengurang stok non-penjualan'),
            $checkCol('vol_jual_excel', 'Penjualan Tercatat di Excel', 'pembanding audit selisih'),
            $checkCol('pembelian_do', 'Pembelian BBM / DO Harian', 'order pembelian DO harian'),
            $checkCol('bbm_datang', 'Terima BBM / Curah', 'penambah stok tangki'),
            [
                'field' => 'Stik / Stok Akhir Fisik',
                'found' => $hasStikDays > 0,
                'note' => $hasStikDays > 0
                    ? "{$hasStikDays} dari {$totalDays} hari memiliki ukur fisik"
                    : 'Kolom stik/stok kosong — Losses/Gain diset 0 agar tidak keliru',
            ],
            [
                'field' => 'Harga Beli & Harga Jual',
                'found' => !empty($priceSourceCounts),
                'note' => 'Sumber: ' . implode(', ', array_keys($priceSourceCounts ?: ['default' => 1])),
            ],
            $checkCol('pengeluaran_total', 'Pengeluaran Harian', 'beban operasional per tanggal'),
            [
                'field' => 'Gaji Operator / Admin Sheet',
                'found' => ($supplemental['gaji_operator'] ?? 0) > 0 || ($supplemental['gaji_admin'] ?? 0) > 0,
                'note' => !empty($supplemental['source_sheet'])
                    ? "Dari sheet '{$supplemental['source_sheet']}'"
                    : 'Tidak ada baris gaji terpisah di file ini',
            ],
            [
                'field' => 'Setoran (Tunai / QRIS / Transfer)',
                'found' => !empty($colMap['setor_tunai']) || !empty($colMap['setor_qris']) || !empty($colMap['setor_transfer']),
                'note' => 'Audit rekonsiliasi uang masuk operator',
            ],
        ];

        return $items;
    }
}
