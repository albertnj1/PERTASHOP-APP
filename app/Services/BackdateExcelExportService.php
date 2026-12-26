<?php

namespace App\Services;

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use App\Models\Shop;
use Carbon\Carbon;

class BackdateExcelExportService
{
    /**
     * Generate file Excel bersih dan seragam dari data summary parsing.
     *
     * @param array $summary Data parsed dari BackdateExcelSummaryService::extract()
     * @param Shop $shop Toko terkait
     * @param string $period Periode (YYYY-MM)
     * @return string Path file Excel yang dihasilkan
     */
    public static function generate(array $summary, Shop $shop, string $period): string
    {
        $spreadsheet = new Spreadsheet();

        if (($summary['engine'] ?? null) === 'standalone_v1') {
            self::buildStandaloneWorkbook($spreadsheet, $summary, $shop, $period);
        } else {
            self::buildSheet1($spreadsheet, $summary, $shop, $period);
            self::buildSheet2($spreadsheet->createSheet(), $summary, $shop, $period);
            self::buildSheet3($spreadsheet->createSheet(), $summary, $shop, $period);
            self::buildSheet4($spreadsheet->createSheet(), $summary, $shop, $period);
        }

        $spreadsheet->setActiveSheetIndex(0);

        $shopSlug = \Illuminate\Support\Str::slug($shop->nama);
        $periodSlug = str_replace('-', '_', $period);
        $filename = "Laporan_Backdate_{$shopSlug}_{$periodSlug}_" . time() . ".xlsx";
        $tempPath = storage_path("app/public/backdate_exports/{$filename}");

        if (!is_dir(dirname($tempPath))) {
            mkdir(dirname($tempPath), 0775, true);
        }

        $writer = new Xlsx($spreadsheet);
        $writer->save($tempPath);

        return $tempPath;
    }

    private static function buildStandaloneWorkbook(Spreadsheet $spreadsheet, array $summary, Shop $shop, string $period): void
    {
        $s = $summary['summary'] ?? [];
        $meta = $summary['meta'] ?? [];
        $segments = $summary['segments'] ?? [];
        $dailyRows = $summary['daily_rows'] ?? [];
        $skala = number_format((float) ($meta['skala_tangki'] ?? ($shop->skala > 0 ? $shop->skala : 21.49)), 2, ',', '.');

        $sheet1 = $spreadsheet->getActiveSheet();
        $sheet1->setTitle('Ringkasan & Segmen');
        $sheet1->setCellValue('A1', 'LAPORAN ARSIP BACKDATE MANDIRI (PERHITUNGAN SISTEM)');
        $sheet1->setCellValue('A2', "Pertashop {$shop->nama} ({$shop->kode}) | Periode {$period} | Skala Tangki {$skala} L/cm");
        self::applyHeaderStyle($sheet1, 'A1:H1');
        self::applySubHeaderStyle($sheet1, 'A2:H2');
        $sheet1->getRowDimension(1)->setRowHeight(26);
        $sheet1->getRowDimension(2)->setRowHeight(18);

        $sheet1->setCellValue('A4', 'RINGKASAN VOLUME & STOK TANGKI');
        self::applyTableHeaderStyle($sheet1, 'A4:D4');
        $sheet1->mergeCells('A4:D4');
        $sheet1->setCellValue('F4', 'RINGKASAN LABA RUGI & KAS');
        self::applyTableHeaderStyle($sheet1, 'F4:H4');
        $sheet1->mergeCells('F4:H4');

        $leftRows = [
            ['Hari Aktif / Shift', ($s['total_hari_aktif'] ?? 0) . ' Hari / ' . ($s['total_shift'] ?? 0) . ' Shift', '@'],
            ['Totalisator Awal - Akhir', number_format((float) ($s['totalisator_awal'] ?? 0), 2, ',', '.') . ' -> ' . number_format((float) ($s['totalisator_akhir'] ?? 0), 2, ',', '.'), '@'],
            ['Keluar Nozzle Kotor (L)', (float) ($s['total_keluar_nozzle_liter'] ?? 0), '#,##0.00'],
            ['Test Pump & Keluar Lain (L)', (float) (($s['total_test_pump_liter'] ?? 0) + ($s['total_keluar_lain_liter'] ?? 0)), '#,##0.00'],
            ['Penjualan Bersih Hitung Sistem (L)', (float) ($s['total_liter_terjual'] ?? 0), '#,##0.00'],
            ['Penjualan Tercatat Excel (L)', (float) ($s['total_liter_excel'] ?? 0), '#,##0.00'],
            ['Selisih Sistem vs Excel (L)', (float) ($s['selisih_liter_hitung_vs_excel'] ?? 0), '#,##0.00'],
            ['Pembelian BBM / DO (L)', (float) ($s['total_pembelian_do_liter'] ?? 0), '#,##0.00'],
            ['BBM Masuk Tangki / Terima (L)', (float) ($s['total_bbm_datang_liter'] ?? 0), '#,##0.00'],
            ['Stok Awal -> Akhir Aktual (L)', number_format((float) ($s['stok_awal_liter'] ?? 0), 2, ',', '.') . ' -> ' . number_format((float) ($s['stok_akhir_aktual_liter'] ?? 0), 2, ',', '.'), '@'],
            ['Losses / Gain (L)', (float) ($s['total_losses_gain_liter'] ?? 0), '#,##0.00'],
            ['Losses / Gain (Rp)', (float) ($s['total_losses_gain_rp'] ?? 0), '#,##0'],
        ];

        $r = 5;
        foreach ($leftRows as $idx => [$label, $val, $fmt]) {
            $sheet1->setCellValue("A{$r}", $label);
            $sheet1->mergeCells("A{$r}:B{$r}");
            $sheet1->setCellValue("C{$r}", $val);
            $sheet1->mergeCells("C{$r}:D{$r}");
            $sheet1->getStyle("C{$r}:D{$r}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
            if ($fmt !== '@') {
                $sheet1->getStyle("C{$r}")->getNumberFormat()->setFormatCode($fmt);
            }
            $bg = ($idx % 2 === 1) ? 'F8FAF8' : 'FFFFFF';
            if ($label === 'Losses / Gain (L)' && (float) $val < 0) {
                $bg = 'FEF2F2';
                $sheet1->getStyle("C{$r}")->getFont()->getColor()->setRGB('B91C1C');
            }
            $sheet1->getStyle("A{$r}:D{$r}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB($bg);
            self::applyGridBorder($sheet1, "A{$r}:D{$r}");
            $r++;
        }

        $rightRows = [
            ['Omset Penjualan Sistem (Rp)', (float) ($s['total_omset_rp'] ?? 0), '0F172A', false, 'FFFFFF'],
            ['Laba Kotor Periode (Rp)', (float) ($s['total_laba_kotor_rp'] ?? 0), '047857', true, 'F8FAF8'],
            ['Revaluasi Harga Stok (Rp)', (float) ($s['selisih_revaluasi_stok_rp'] ?? 0), 'B45309', false, 'FFFFFF'],
            ['Pengeluaran Harian Sheet (Rp)', (float) ($s['total_pengeluaran_harian_rp'] ?? 0), '0F172A', false, 'F8FAF8'],
            ['Gaji Operator Terdeteksi (Rp)', (float) ($s['gaji_operator_terdeteksi_rp'] ?? 0), '0F172A', false, 'FFFFFF'],
            ['Gaji Admin Terdeteksi (Rp)', (float) ($s['gaji_admin_terdeteksi_rp'] ?? 0), '0F172A', false, 'F8FAF8'],
            ['Total Biaya Operasional (Rp)', (float) ($s['total_biaya_operasional_rp'] ?? 0), 'B45309', true, 'FFFBEB'],
            ['Laba Operasional Bersih (Rp)', (float) ($s['laba_operasional_bersih_rp'] ?? 0), ((float) ($s['laba_operasional_bersih_rp'] ?? 0)) >= 0 ? '047857' : 'B91C1C', true, ((float) ($s['laba_operasional_bersih_rp'] ?? 0)) >= 0 ? 'ECFDF5' : 'FEF2F2'],
            ['Setor Tunai (Rp)', (float) ($s['total_setor_tunai_rp'] ?? 0), '0F172A', false, 'FFFFFF'],
            ['Setor QRIS & Transfer (Rp)', (float) (($s['total_setor_qris_rp'] ?? 0) + ($s['total_setor_transfer_rp'] ?? 0)), '0F172A', false, 'F8FAF8'],
            ['Total Setoran Masuk (Rp)', (float) ($s['total_disetorkan_rp'] ?? 0), '14261B', true, 'FFFFFF'],
        ];

        $rr = 5;
        foreach ($rightRows as [$label, $val, $fontRgb, $bold, $bg]) {
            $sheet1->setCellValue("F{$rr}", $label);
            $sheet1->mergeCells("F{$rr}:G{$rr}");
            $sheet1->setCellValue("H{$rr}", $val);
            $sheet1->getStyle("H{$rr}")->getNumberFormat()->setFormatCode('#,##0');
            $sheet1->getStyle("H{$rr}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
            $sheet1->getStyle("F{$rr}:H{$rr}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB($bg);
            $sheet1->getStyle("F{$rr}:H{$rr}")->getFont()->setBold($bold);
            $sheet1->getStyle("H{$rr}")->getFont()->getColor()->setRGB($fontRgb);
            self::applyGridBorder($sheet1, "F{$rr}:H{$rr}");
            $rr++;
        }

        $nextRow = max($r, $rr) + 1;
        $sheet1->setCellValue("A{$nextRow}", 'SEGMEN HARGA & VALUASI PERSEDIAAN');
        self::applySectionStyle($sheet1, "A{$nextRow}:H{$nextRow}");
        $nextRow++;

        $segHeaders = ['Segmen', 'Rentang Tanggal', 'Harga Beli (Rp)', 'Harga Jual (Rp)', 'Margin / L (Rp)', 'Terjual (L)', 'Laba Kotor (Rp)', 'Revaluasi Stok (Rp)'];
        foreach ($segHeaders as $idx => $h) {
            $col = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($idx + 1);
            $sheet1->setCellValue("{$col}{$nextRow}", $h);
        }
        self::applyTableHeaderStyle($sheet1, "A{$nextRow}:H{$nextRow}");
        $nextRow++;

        foreach ($segments as $idx => $seg) {
            $sheet1->setCellValue("A{$nextRow}", 'Segmen #' . ($seg['segmen_index'] ?? ($idx + 1)) . ' (' . ($seg['days_count'] ?? 0) . ' hr)');
            $sheet1->setCellValue("B{$nextRow}", ($seg['start_date'] ?? '-') . ' s/d ' . ($seg['end_date'] ?? '-'));
            $sheet1->setCellValue("C{$nextRow}", (float) ($seg['harga_beli'] ?? 0));
            $sheet1->setCellValue("D{$nextRow}", (float) ($seg['harga_jual'] ?? 0));
            $sheet1->setCellValue("E{$nextRow}", (float) ($seg['margin_per_liter'] ?? 0));
            $sheet1->setCellValue("F{$nextRow}", (float) ($seg['penjualan_liter'] ?? 0));
            $sheet1->setCellValue("G{$nextRow}", (float) ($seg['laba_kotor_rp'] ?? 0));
            $sheet1->setCellValue("H{$nextRow}", (float) ($seg['revaluasi_stok_rp'] ?? 0));

            foreach (['C', 'D', 'E', 'F'] as $col) {
                $sheet1->getStyle("{$col}{$nextRow}")->getNumberFormat()->setFormatCode('#,##0.00');
            }
            foreach (['G', 'H'] as $col) {
                $sheet1->getStyle("{$col}{$nextRow}")->getNumberFormat()->setFormatCode('#,##0');
            }
            $bg = ($idx % 2 === 1) ? 'F8FAF8' : 'FFFFFF';
            $sheet1->getStyle("A{$nextRow}:H{$nextRow}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB($bg);
            self::applyGridBorder($sheet1, "A{$nextRow}:H{$nextRow}");
            $nextRow++;
        }

        $expenseBreakdown = $s['pengeluaran_harian_rincian'] ?? [];
        $expenseItems = [
            'Gaji Operator' => (float) ($s['gaji_operator_terdeteksi_rp'] ?? 0),
            'Gaji Admin' => (float) ($s['gaji_admin_terdeteksi_rp'] ?? 0),
            'Biaya Curah' => (float) ($expenseBreakdown['ongkos_bongkar'] ?? 0),
            'Listrik' => (float) ($expenseBreakdown['listrik'] ?? 0),
            'PDAM / Air Bersih' => (float) ($expenseBreakdown['air'] ?? 0),
            'Internet' => (float) ($expenseBreakdown['internet'] ?? 0),
            'Fotocopy & ATK' => (float) ($expenseBreakdown['atk'] ?? 0),
            'Cashback' => (float) (($expenseBreakdown['cashback'] ?? 0) + ($expenseBreakdown['discount'] ?? 0)),
            'Biaya Transfer' => (float) ($expenseBreakdown['biaya_tf'] ?? 0),
            'Asuransi' => (float) ($expenseBreakdown['asuransi'] ?? 0),
            'Lain2' => (float) ($expenseBreakdown['lain_lain'] ?? 0),
        ];
        $totalExp = (float) ($s['total_biaya_operasional_rp'] ?? 0);

        $nextRow++;
        $sheet1->setCellValue("A{$nextRow}", 'KOMPOSISI BIAYA OPERASIONAL');
        self::applySectionStyle($sheet1, "A{$nextRow}:D{$nextRow}");
        $nextRow++;
        $sheet1->setCellValue("A{$nextRow}", 'Pos Biaya');
        $sheet1->mergeCells("A{$nextRow}:B{$nextRow}");
        $sheet1->setCellValue("C{$nextRow}", 'Nominal (Rp)');
        $sheet1->setCellValue("D{$nextRow}", 'Porsi (%)');
        self::applyTableHeaderStyle($sheet1, "A{$nextRow}:D{$nextRow}");
        $nextRow++;

        $expIdx = 0;
        foreach ($expenseItems as $label => $amt) {
            if ($amt <= 0) {
                continue;
            }
            $pct = $totalExp > 0 ? round(($amt / $totalExp) * 100, 1) : 0.0;
            $sheet1->setCellValue("A{$nextRow}", $label);
            $sheet1->mergeCells("A{$nextRow}:B{$nextRow}");
            $sheet1->setCellValue("C{$nextRow}", $amt);
            $sheet1->setCellValue("D{$nextRow}", $pct . '%');
            $sheet1->getStyle("C{$nextRow}")->getNumberFormat()->setFormatCode('#,##0');
            $sheet1->getStyle("D{$nextRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
            $bg = ($expIdx % 2 === 1) ? 'F8FAF8' : 'FFFFFF';
            $sheet1->getStyle("A{$nextRow}:D{$nextRow}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB($bg);
            self::applyGridBorder($sheet1, "A{$nextRow}:D{$nextRow}");
            $nextRow++;
            $expIdx++;
        }

        foreach (range('A', 'H') as $col) {
            $sheet1->getColumnDimension($col)->setAutoSize(true);
        }

        $sheet2 = $spreadsheet->createSheet();
        $sheet2->setTitle('Audit Harian');
        $sheet2->setCellValue('A1', 'BUKU BESAR AUDIT HARIAN BACKDATE');
        $sheet2->setCellValue('A2', "Pertashop {$shop->nama} ({$shop->kode}) | Periode {$period}");
        self::applyHeaderStyle($sheet2, 'A1:Q1');
        self::applySubHeaderStyle($sheet2, 'A2:Q2');
        $sheet2->getRowDimension(1)->setRowHeight(24);

        $headers = [
            'Tanggal', 'Operator', 'Tot Awal', 'Tot Akhir', 'Test Pump (L)',
            'Jual Sistem (L)', 'Jual Excel (L)', 'Harga Jual', 'Omset Sistem (Rp)',
            'Beli DO (L)', 'BBM Masuk (L)', 'Stik (cm)', 'Stok Aktual (L)', 'Stok Teoritis (L)',
            'Losses/Gain (L)', 'Pengeluaran (Rp)', 'Setoran (Rp)',
        ];
        foreach ($headers as $idx => $h) {
            $col = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($idx + 1);
            $sheet2->setCellValue("{$col}4", $h);
        }
        self::applyTableHeaderStyle($sheet2, 'A4:Q4');
        $sheet2->freezePane('A5');

        $r = 5;
        $sumTp = 0.0;
        $sumSis = 0.0;
        $sumExc = 0.0;
        $sumOmset = 0.0;
        $sumBeli = 0.0;
        $sumBbm = 0.0;
        $sumLoss = 0.0;
        $sumExp = 0.0;
        $sumSetor = 0.0;

        foreach ($dailyRows as $idx => $dr) {
            $tp = (float) ($dr['test_pump_liter'] ?? 0);
            $sis = (float) ($dr['penjualan_liter'] ?? 0);
            $exc = (float) ($dr['penjualan_liter_excel'] ?? 0);
            $omset = (float) ($dr['penjualan_rp'] ?? 0);
            $beli = (float) ($dr['pembelian_do_liter'] ?? 0);
            $bbm = (float) ($dr['bbm_datang_liter'] ?? 0);
            $loss = (float) ($dr['losses_gain_liter'] ?? 0);
            $exp = (float) ($dr['pengeluaran_rp'] ?? 0);
            $setor = (float) ($dr['total_setoran_rp'] ?? 0);

            $sumTp += $tp;
            $sumSis += $sis;
            $sumExc += $exc;
            $sumOmset += $omset;
            $sumBeli += $beli;
            $sumBbm += $bbm;
            $sumLoss += $loss;
            $sumExp += $exp;
            $sumSetor += $setor;

            $vals = [
                $dr['tanggal'], $dr['operator'], $dr['totalisator_awal'], $dr['totalisator_akhir'],
                $tp, $sis, $exc, $dr['harga_jual'], $omset, $beli, $bbm,
                $dr['stik_akhir_cm'] ?? 0, $dr['stok_akhir_aktual_liter'], $dr['stok_akhir_teoritis_liter'],
                $loss, $exp, $setor,
            ];
            foreach ($vals as $cIdx => $val) {
                $col = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($cIdx + 1);
                $sheet2->setCellValue("{$col}{$r}", $val);
            }

            foreach (['C', 'D', 'E', 'F', 'G', 'J', 'K', 'L', 'M', 'N', 'O'] as $col) {
                $sheet2->getStyle("{$col}{$r}")->getNumberFormat()->setFormatCode('#,##0.00');
            }
            foreach (['H', 'I', 'P', 'Q'] as $col) {
                $sheet2->getStyle("{$col}{$r}")->getNumberFormat()->setFormatCode('#,##0');
            }

            $rowBg = ($idx % 2 === 1) ? 'F8FAF8' : 'FFFFFF';
            if ($bbm > 0) {
                $rowBg = 'ECFDF5';
            } elseif ($loss <= -10) {
                $rowBg = 'FEF2F2';
            }
            $sheet2->getStyle("A{$r}:Q{$r}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB($rowBg);
            if ($loss < 0) {
                $sheet2->getStyle("O{$r}")->getFont()->setBold(true)->getColor()->setRGB('B91C1C');
            } elseif ($loss > 0) {
                $sheet2->getStyle("O{$r}")->getFont()->setBold(true)->getColor()->setRGB('047857');
            }
            self::applyGridBorder($sheet2, "A{$r}:Q{$r}");
            $r++;
        }

        $sheet2->setCellValue("A{$r}", 'TOTAL PERIODE');
        $sheet2->mergeCells("A{$r}:B{$r}");
        $sheet2->setCellValue("E{$r}", $sumTp);
        $sheet2->setCellValue("F{$r}", $sumSis);
        $sheet2->setCellValue("G{$r}", $sumExc);
        $sheet2->setCellValue("I{$r}", $sumOmset);
        $sheet2->setCellValue("J{$r}", $sumBeli);
        $sheet2->setCellValue("K{$r}", $sumBbm);
        $sheet2->setCellValue("O{$r}", $sumLoss);
        $sheet2->setCellValue("P{$r}", $sumExp);
        $sheet2->setCellValue("Q{$r}", $sumSetor);
        foreach (['E', 'F', 'G', 'J', 'K', 'O'] as $col) {
            $sheet2->getStyle("{$col}{$r}")->getNumberFormat()->setFormatCode('#,##0.00');
        }
        foreach (['I', 'P', 'Q'] as $col) {
            $sheet2->getStyle("{$col}{$r}")->getNumberFormat()->setFormatCode('#,##0');
        }
        $sheet2->getStyle("A{$r}:Q{$r}")->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
        $sheet2->getStyle("A{$r}:Q{$r}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('14261B');

        foreach (range('A', 'Q') as $col) {
            $sheet2->getColumnDimension($col)->setAutoSize(true);
        }

        self::buildStandaloneOfficialSheets($spreadsheet, $summary, $shop, $period);
    }

    private static function buildStandaloneOfficialSheets(Spreadsheet $spreadsheet, array $summary, Shop $shop, string $period): void
    {
        $s = $summary['summary'] ?? [];
        $ps = $summary['profit_sharing'] ?? null;
        $mk = $summary['modal_kerja'] ?? null;
        $rb = $s['pengeluaran_harian_rincian'] ?? [];
        $label = strtoupper($summary['meta']['period_label'] ?? $period);

        $writeRows = function ($sheet, array $rows, int $start) {
            $r = $start;
            foreach ($rows as [$a, $b, $bold]) {
                $sheet->setCellValue("A{$r}", $a);
                $sheet->setCellValue("C{$r}", $b);
                $sheet->getStyle("C{$r}")->getNumberFormat()->setFormatCode('#,##0');
                if ($bold) {
                    $sheet->getStyle("A{$r}:C{$r}")->getFont()->setBold(true);
                    $sheet->getStyle("A{$r}:C{$r}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('E2E8F0');
                }
                self::applyGridBorder($sheet, "A{$r}:C{$r}");
                $r++;
            }
            $sheet->getColumnDimension('A')->setWidth(62);
            $sheet->getColumnDimension('C')->setWidth(20);
            return $r;
        };

        $lb = $spreadsheet->createSheet();
        $lb->setTitle('Laba Bersih');
        $lb->setCellValue('A1', "PERHITUNGAN LABA BERSIH PERIODE {$label}");
        self::applyHeaderStyle($lb, 'A1:C1');
        $lb->setCellValue('A2', "PERTASHOP {$shop->kode} {$shop->nama} | " . strtoupper($shop->company_name ?? 'PT SERAYU AGUNG MANDIRI'));
        self::applySubHeaderStyle($lb, 'A2:C2');

        $laba = (float) ($s['laba_operasional_bersih_rp'] ?? 0);
        $rows = [
            ['A. TOTAL LABA KOTOR', (float) ($s['total_laba_kotor_rp'] ?? 0), true],
            ['1. Gaji Operator (+THR)', (float) ($s['gaji_operator_terdeteksi_rp'] ?? 0), false],
            ['2. Gaji Admin', (float) ($s['gaji_admin_terdeteksi_rp'] ?? 0), false],
            ['3. Biaya Curah', (float) ($rb['ongkos_bongkar'] ?? 0), false],
            ['4. Listrik', (float) ($rb['listrik'] ?? 0), false],
            ['5. PDAM / Air Bersih', (float) ($rb['air'] ?? 0), false],
            ['6. Internet', (float) ($rb['internet'] ?? 0), false],
            ['7. Fotocopy & ATK', (float) ($rb['atk'] ?? 0), false],
            ['8. Cashback', (float) (($rb['cashback'] ?? 0) + ($rb['discount'] ?? 0)), false],
            ['9. Biaya Transfer', (float) ($rb['biaya_tf'] ?? 0), false],
            ['10. Asuransi', (float) ($rb['asuransi'] ?? 0), false],
            ['11. Lain2', (float) ($rb['lain_lain'] ?? 0), false],
            ['B. TOTAL BIAYA', (float) ($s['total_biaya_operasional_rp'] ?? 0), true],
            ['LABA BERSIH (A - B)', $laba, true],
        ];
        if ($ps) {
            $rows[] = ['Alokasi Penambahan Modal (' . ($ps['alokasi_modal_persen'] ?? 10) . '%)', (float) ($ps['alokasi_modal_rp'] ?? 0), false];
            $rows[] = ['Saldo Laba Bersih Dibagi', (float) ($ps['saldo_laba_90_rp'] ?? 0), false];
            $rows[] = ['Saldo Laba Bulan Sebelumnya Belum Dibagi', (float) ($ps['saldo_laba_belum_dibagi_lalu_rp'] ?? 0), false];
            $rows[] = ['TOTAL SALDO LABA BERSIH YANG DIBAGI', (float) ($ps['saldo_laba_dibagi_rp'] ?? 0), true];
            foreach (($ps['investors'] ?? []) as $i => $inv) {
                $rows[] = [($i + 1) . '. ' . ($inv['nama'] ?? '-') . ' (' . ($inv['persentase'] ?? 0) . '%)', (float) ($inv['nominal_rp'] ?? 0), false];
            }
        }
        $writeRows($lb, $rows, 4);

        if ($mk) {
            $md = $spreadsheet->createSheet();
            $md->setTitle('MODAL');
            $md->setCellValue('A1', "POSISI MODAL KERJA PERIODE {$label}");
            self::applyHeaderStyle($md, 'A1:C1');
            $md->setCellValue('A2', "PERTASHOP {$shop->kode} {$shop->nama} | " . strtoupper($shop->company_name ?? 'PT SERAYU AGUNG MANDIRI'));
            self::applySubHeaderStyle($md, 'A2:C2');
            $writeRows($md, [
                ['Saldo Awal Modal Periode Bulan Sebelumnya', (float) ($mk['saldo_awal_modal_rp'] ?? 0), true],
                ['1. DO yang Masih Ada di Pertamina (' . ($mk['sisa_do_maos_kl'] ?? 0) . ' KL)', (float) ($mk['sisa_do_maos_rp'] ?? 0), false],
                ['2. Uang di Bank', (float) ($mk['uang_di_bank_komponen_a_rp'] ?? 0), false],
                ['3. Kas Kecil', (float) ($mk['kas_kecil_rp'] ?? 0), false],
                ['4. Sisa Stok di Pertashop', (float) ($mk['sisa_stok_akhir_rp'] ?? 0), false],
                ['5. Hasil Penjualan Belum Disetor', (float) ($mk['kas_belum_disetor_diluar_bank_rp'] ?? 0), false],
                ['6. Piutang', (float) ($mk['piutang_akhir_rp'] ?? 0), false],
                ['A. Sub Total Saldo Akhir Modal', (float) ($mk['subtotal_a_rp'] ?? ($mk['saldo_awal_modal_rp'] ?? 0)), true],
                ['7. Bunga Bank', (float) ($mk['bunga_bank_rp'] ?? 0), false],
                ['8. Pajak Bank', -(float) ($mk['pajak_bank_rp'] ?? 0), false],
                ['9. Profit Sharing Dibagi ke Investor', (float) ($mk['profit_sharing_dibagi_rp'] ?? 0), false],
                ['10. Penambahan / Pengurangan Modal', (float) ($mk['penambahan_modal_dari_laba_rp'] ?? 0), false],
                ['B. Sub Total Penambahan Modal', (float) ($mk['subtotal_b_rp'] ?? 0), true],
                ['C. Sub Total Saldo Akhir Modal (A+B)', (float) ($mk['subtotal_c_rp'] ?? 0), true],
                ['D. TOTAL SALDO AKHIR MODAL (C-9)', (float) ($mk['saldo_akhir_modal_rp'] ?? 0), true],
                ['Konversi Modal ke Liter', (float) ($mk['konversi_modal_liter'] ?? 0), false],
            ], 4);
        }
    }

    private static function buildSheet1(Spreadsheet $spreadsheet, array $summary, Shop $shop, string $period): void
    {
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Penjualan & Laba Kotor');

        $periodLabel = Carbon::parse($period . '-01')->translatedFormat('F Y');
        $hal1 = $summary['hal1'] ?? [];
        $segments = $hal1['segments'] ?? [];

        // Header
        $sheet->setCellValue('A1', 'LAPORAN STOK, PENJUALAN & LABA KOTOR');
        $sheet->setCellValue('A2', "Pertashop {$shop->nama} — Periode: {$periodLabel}");
        $sheet->setCellValue('A3', "Kode Outlet: {$shop->kode}");

        self::applyHeaderStyle($sheet, 'A1:H1');
        self::applySubHeaderStyle($sheet, 'A2:H2');

        $row = 5;

        foreach ($segments as $seg) {
            $segIdx = $seg['segmen_index'] ?? 1;
            $sheet->setCellValue("A{$row}", "PEMBELIAN {$segIdx}");
            self::applySectionStyle($sheet, "A{$row}:H{$row}");
            $row++;

            // Harga
            $sheet->setCellValue("A{$row}", 'Harga Beli/Liter');
            $sheet->setCellValue("C{$row}", $seg['harga_beli'] ?? 0);
            $sheet->setCellValue("E{$row}", 'Harga Jual/Liter');
            $sheet->setCellValue("G{$row}", $seg['harga_jual'] ?? 0);
            $sheet->getStyle("C{$row}")->getNumberFormat()->setFormatCode('#,##0.00');
            $sheet->getStyle("G{$row}")->getNumberFormat()->setFormatCode('#,##0.00');
            $row++;

            // Detail
            $details = [
                ['Stok Awal (ℓ)', $seg['stok_awal'] ?? 0, 'Stok Awal (Rp)', $seg['stok_awal_rp'] ?? 0],
                ['BBM Datang (ℓ)', $seg['bbm_datang'] ?? 0, 'BBM Datang (Rp)', $seg['bbm_datang_rp'] ?? 0],
                ['Jumlah Pembelian (ℓ)', $seg['jumlah_pembelian'] ?? 0, 'Jumlah Pembelian (Rp)', $seg['jumlah_pembelian_rp'] ?? 0],
                ['Totalisator Awal', $seg['totalisator_awal'] ?? 0, 'Totalisator Akhir', $seg['totalisator_akhir'] ?? 0],
                ['Total Penjualan (a-b)', $seg['total_penjualan'] ?? 0, '', ''],
                ['Test Pump / Tera', $seg['test_pump'] ?? 0, '', ''],
                ['Jumlah Penjualan (ℓ)', $seg['jumlah_penjualan'] ?? 0, 'Jumlah Penjualan (Rp)', $seg['jumlah_penjualan_rp'] ?? 0],
                ['Sisa Stok Teoretis (ℓ)', $seg['sisa_stok_teoretis'] ?? 0, 'Sisa Stok Teoretis (Rp)', $seg['sisa_stok_teoretis_rp'] ?? 0],
                ['Stok Akhir Fisik (ℓ)', $seg['stok_akhir_fisik'] ?? 0, 'Stok Akhir Fisik (Rp)', $seg['stok_akhir_fisik_rp'] ?? 0],
                ['Losses/Gain (ℓ)', $seg['losses_gain'] ?? 0, 'Losses/Gain (Rp)', $seg['losses_gain_rp'] ?? 0],
                ['Laba Kotor Batch', '', '', $seg['laba_kotor'] ?? 0],
            ];

            foreach ($details as $d) {
                $sheet->setCellValue("A{$row}", $d[0]);
                $sheet->setCellValue("C{$row}", $d[1]);
                if (!empty($d[2])) {
                    $sheet->setCellValue("E{$row}", $d[2]);
                    $sheet->setCellValue("G{$row}", $d[3]);
                    $sheet->getStyle("G{$row}")->getNumberFormat()->setFormatCode('#,##0');
                }
                $sheet->getStyle("C{$row}")->getNumberFormat()->setFormatCode('#,##0.00');
                $row++;
            }

            $row++; // spacing
        }

        // Grand Total
        $sheet->setCellValue("A{$row}", 'GRAND TOTAL LABA KOTOR');
        $sheet->setCellValue("G{$row}", $hal1['grand_total_laba_kotor'] ?? 0);
        self::applySectionStyle($sheet, "A{$row}:H{$row}");
        $sheet->getStyle("G{$row}")->getNumberFormat()->setFormatCode('#,##0');
        $row++;

        $sheet->setCellValue("A{$row}", 'Total Liter Terjual');
        $sheet->setCellValue("C{$row}", $hal1['total_liter_terjual'] ?? 0);
        $sheet->getStyle("C{$row}")->getNumberFormat()->setFormatCode('#,##0.00');
        $row++;

        $sheet->setCellValue("A{$row}", 'Rata-rata Omset Harian (ℓ)');
        $sheet->setCellValue("C{$row}", $hal1['rata_rata_omset_harian'] ?? 0);
        $sheet->getStyle("C{$row}")->getNumberFormat()->setFormatCode('#,##0.00');

        // Auto-width
        foreach (range('A', 'H') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }
    }

    private static function buildSheet2(\PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet, array $summary, Shop $shop, string $period): void
    {
        $sheet->setTitle('Laba Bersih & Profit');
        $periodLabel = Carbon::parse($period . '-01')->translatedFormat('F Y');
        $hal1 = $summary['hal1'] ?? [];
        $hal2 = $summary['hal2'] ?? [];

        $sheet->setCellValue('A1', 'PERHITUNGAN LABA BERSIH & PROFIT SHARING');
        $sheet->setCellValue('A2', "Pertashop {$shop->nama} — Periode: {$periodLabel}");
        self::applyHeaderStyle($sheet, 'A1:F1');
        self::applySubHeaderStyle($sheet, 'A2:F2');

        $row = 4;
        $sheet->setCellValue("A{$row}", 'Grand Total Laba Kotor');
        $sheet->setCellValue("D{$row}", $hal1['grand_total_laba_kotor'] ?? 0);
        $sheet->getStyle("D{$row}")->getNumberFormat()->setFormatCode('#,##0');
        $row += 2;

        // Biaya Operasional
        $sheet->setCellValue("A{$row}", 'RINCIAN BIAYA OPERASIONAL');
        self::applySectionStyle($sheet, "A{$row}:F{$row}");
        $row++;

        $expenses = $hal2['pengeluaran_details'] ?? [];
        $expenseItems = [
            ['Gaji Operator', $expenses['gaji_operator'] ?? 0],
            ['Gaji Admin', $expenses['gaji_admin'] ?? 0],
            ['Biaya Curah / Bongkar', $expenses['biaya_curah'] ?? 0],
            ['Biaya Transfer Bank', $expenses['biaya_tf'] ?? 0],
            ['Listrik', $expenses['listrik'] ?? 0],
            ['Air Bersih', $expenses['air'] ?? 0],
            ['Cashback Pengecer', $expenses['cashback'] ?? 0],
            ['Internet / Kuota', $expenses['internet'] ?? 0],
            ['Fotocopy & ATK', $expenses['atk'] ?? 0],
            ['Biaya Lain-lain', $expenses['lain_lain'] ?? 0],
        ];

        $no = 1;
        foreach ($expenseItems as $item) {
            $sheet->setCellValue("A{$row}", $no++);
            $sheet->setCellValue("B{$row}", $item[0]);
            $sheet->setCellValue("D{$row}", $item[1]);
            $sheet->getStyle("D{$row}")->getNumberFormat()->setFormatCode('#,##0');
            $row++;
        }

        $sheet->setCellValue("A{$row}", '');
        $sheet->setCellValue("B{$row}", 'TOTAL BIAYA OPERASIONAL');
        $sheet->setCellValue("D{$row}", $hal2['total_biaya'] ?? 0);
        $sheet->getStyle("B{$row}:D{$row}")->getFont()->setBold(true);
        $sheet->getStyle("D{$row}")->getNumberFormat()->setFormatCode('#,##0');
        $row += 2;

        // Laba Bersih
        $sheet->setCellValue("A{$row}", 'LABA BERSIH');
        $sheet->setCellValue("D{$row}", $hal2['laba_bersih'] ?? 0);
        $sheet->getStyle("A{$row}:D{$row}")->getFont()->setBold(true);
        $sheet->getStyle("D{$row}")->getNumberFormat()->setFormatCode('#,##0');
        $row++;

        $sheet->setCellValue("A{$row}", 'Alokasi Penambahan Modal (10%)');
        $sheet->setCellValue("D{$row}", $hal2['alokasi_penambahan_modal'] ?? 0);
        $sheet->getStyle("D{$row}")->getNumberFormat()->setFormatCode('#,##0');
        $row++;

        $sheet->setCellValue("A{$row}", 'Saldo Laba Bersih yg Dibagi (90%)');
        $sheet->setCellValue("D{$row}", $hal2['saldo_laba_bersih_90'] ?? 0);
        $sheet->getStyle("D{$row}")->getNumberFormat()->setFormatCode('#,##0');
        $row += 2;

        // Investor Distributions
        $sheet->setCellValue("A{$row}", 'PEMBAGIAN PROFIT SHARING');
        self::applySectionStyle($sheet, "A{$row}:F{$row}");
        $row++;

        $sheet->setCellValue("A{$row}", 'No');
        $sheet->setCellValue("B{$row}", 'Nama Investor');
        $sheet->setCellValue("C{$row}", 'Persentase');
        $sheet->setCellValue("D{$row}", 'Nominal (Rp)');
        $sheet->setCellValue("E{$row}", 'Bank');
        $sheet->setCellValue("F{$row}", 'No. Rekening');
        $sheet->getStyle("A{$row}:F{$row}")->getFont()->setBold(true);
        $row++;

        $investors = $hal2['investor_distributions'] ?? [];
        $no = 1;
        foreach ($investors as $inv) {
            $sheet->setCellValue("A{$row}", $no++);
            $sheet->setCellValue("B{$row}", $inv['nama'] ?? '-');
            $sheet->setCellValue("C{$row}", ($inv['persen'] ?? 0) . '%');
            $sheet->setCellValue("D{$row}", $inv['nominal'] ?? 0);
            $sheet->setCellValue("E{$row}", $inv['nama_bank'] ?? '-');
            $sheet->setCellValue("F{$row}", $inv['no_rekening'] ?? '-');
            $sheet->getStyle("D{$row}")->getNumberFormat()->setFormatCode('#,##0');
            $row++;
        }

        foreach (range('A', 'F') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }
    }

    private static function buildSheet3(\PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet, array $summary, Shop $shop, string $period): void
    {
        $sheet->setTitle('Posisi Modal Kerja');
        $periodLabel = Carbon::parse($period . '-01')->translatedFormat('F Y');
        $hal3 = $summary['hal3'] ?? [];

        $sheet->setCellValue('A1', 'POSISI MODAL KERJA');
        $sheet->setCellValue('A2', "Pertashop {$shop->nama} — Periode: {$periodLabel}");
        self::applyHeaderStyle($sheet, 'A1:D1');
        self::applySubHeaderStyle($sheet, 'A2:D2');

        $row = 4;
        $items = [
            ['A. Saldo Awal Modal', $hal3['saldo_awal_modal'] ?? 0, true],
            ['    DO di Pertamina', $hal3['do_di_pertamina'] ?? 0, false],
            ['    Uang di Bank', $hal3['uang_di_bank'] ?? 0, false],
            ['    Kas Kecil', $hal3['kas_kecil'] ?? 0, false],
            ['    Sisa Stok Pertashop', $hal3['sisa_stok_pertashop_rp'] ?? 0, false],
            ['    Hasil Belum Disetor', $hal3['hasil_belum_disetor'] ?? 0, false],
            ['    Piutang', $hal3['piutang'] ?? 0, false],
            ['', '', false],
            ['B. Penambahan / Pengurangan', '', true],
            ['    Bunga Bank', $hal3['bunga_bank'] ?? 0, false],
            ['    Pajak Bank', $hal3['pajak_bank'] ?? 0, false],
            ['    Profit Sharing yg Dibagi', $hal3['profit_sharing_dibagi'] ?? 0, false],
            ['    Penambahan Keuntungan', $hal3['penambahan_keuntungan'] ?? 0, false],
            ['    Subtotal B', $hal3['subtotal_b'] ?? 0, true],
            ['', '', false],
            ['C. Subtotal (A + B)', $hal3['subtotal_c'] ?? 0, true],
            ['D. Total Saldo Akhir Modal', $hal3['total_saldo_akhir_modal'] ?? 0, true],
        ];

        foreach ($items as $item) {
            $sheet->setCellValue("A{$row}", $item[0]);
            if ($item[1] !== '') {
                $sheet->setCellValue("C{$row}", $item[1]);
                $sheet->getStyle("C{$row}")->getNumberFormat()->setFormatCode('#,##0');
            }
            if ($item[2]) {
                $sheet->getStyle("A{$row}:C{$row}")->getFont()->setBold(true);
            }
            $row++;
        }

        foreach (range('A', 'D') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }
    }

    private static function buildSheet4(\PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet, array $summary, Shop $shop, string $period): void
    {
        $sheet->setTitle('Rekap Historis Modal');
        $periodLabel = Carbon::parse($period . '-01')->translatedFormat('F Y');
        $hal4 = $summary['hal4'] ?? [];

        $sheet->setCellValue('A1', 'REKAPITULASI PERTUMBUHAN MODAL');
        $sheet->setCellValue('A2', "Pertashop {$shop->nama} — s/d Periode: {$periodLabel}");
        self::applyHeaderStyle($sheet, 'A1:L1');
        self::applySubHeaderStyle($sheet, 'A2:L2');

        $row = 4;
        $headers = ['Thn Ke', 'Bulan', 'Nilai Modal Awal', 'Penyusutan/Rugi', 'Pajak Bank',
            'Penambahan Keuntungan', 'Bunga Bank', 'Nett Penambahan', 'Akumulasi', 'Posisi Akhir', 'Harga Beli', 'Konversi (L)'];
        $col = 'A';
        foreach ($headers as $h) {
            $sheet->setCellValue("{$col}{$row}", $h);
            $col++;
        }
        $sheet->getStyle("A{$row}:L{$row}")->getFont()->setBold(true);
        $sheet->getStyle("A{$row}:L{$row}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('E2E8F0');
        $row++;

        $recaps = $hal4['capital_recaps'] ?? [];
        foreach ($recaps as $rec) {
            $monthNames = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Ags', 'Sep', 'Okt', 'Nov', 'Des'];
            $bulanLabel = ($monthNames[$rec['bulan'] ?? 0] ?? '') . ' ' . ($rec['tahun'] ?? '');

            $sheet->setCellValue("A{$row}", $rec['tahun_ke'] ?? '');
            $sheet->setCellValue("B{$row}", $bulanLabel);
            $sheet->setCellValue("C{$row}", $rec['nilai_modal_awal'] ?? 0);
            $sheet->setCellValue("D{$row}", $rec['penyusutan_rugi'] ?? 0);
            $sheet->setCellValue("E{$row}", $rec['penyusutan_pajak_bank'] ?? 0);
            $sheet->setCellValue("F{$row}", $rec['penambahan_keuntungan'] ?? 0);
            $sheet->setCellValue("G{$row}", $rec['penambahan_bunga_bank'] ?? 0);
            $sheet->setCellValue("H{$row}", $rec['nilai_penambahan_penyusutan'] ?? 0);
            $sheet->setCellValue("I{$row}", $rec['akumulasi_penambahan_penyusutan'] ?? 0);
            $sheet->setCellValue("J{$row}", $rec['posisi_akhir_modal'] ?? 0);
            $sheet->setCellValue("K{$row}", $rec['harga_beli_pertamax'] ?? 0);
            $sheet->setCellValue("L{$row}", $rec['konversi_liter'] ?? 0);

            foreach (range('C', 'L') as $c) {
                $sheet->getStyle("{$c}{$row}")->getNumberFormat()->setFormatCode('#,##0');
            }
            $row++;
        }

        $row++;
        $sheet->setCellValue("A{$row}", 'Modal Awal Dasar');
        $sheet->setCellValue("C{$row}", $hal4['modal_awal_dasar'] ?? 60000000);
        $sheet->getStyle("C{$row}")->getNumberFormat()->setFormatCode('#,##0');
        $row++;
        $sheet->setCellValue("A{$row}", 'Total Akumulasi Penambahan');
        $sheet->setCellValue("C{$row}", $hal4['total_akumulasi_modal'] ?? 0);
        $sheet->getStyle("C{$row}")->getNumberFormat()->setFormatCode('#,##0');
        $row++;
        $sheet->setCellValue("A{$row}", '% Penambahan Modal');
        $sheet->setCellValue("C{$row}", round($hal4['persen_penambahan_modal'] ?? 0, 2) . '%');
        $row++;
        $sheet->setCellValue("A{$row}", 'Grand Total Modal');
        $sheet->setCellValue("C{$row}", $hal4['grand_total_modal'] ?? 0);
        $sheet->getStyle("A{$row}:C{$row}")->getFont()->setBold(true);
        $sheet->getStyle("C{$row}")->getNumberFormat()->setFormatCode('#,##0');

        foreach (range('A', 'L') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }
    }

    private static function applyHeaderStyle($sheet, string $range): void
    {
        $sheet->getStyle($range)->getFont()->setBold(true)->setSize(13);
        $sheet->getStyle($range)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('14261B');
        $sheet->getStyle($range)->getFont()->getColor()->setRGB('FFFFFF');
        $sheet->getStyle($range)->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
        $sheet->mergeCells($range);
    }

    private static function applySubHeaderStyle($sheet, string $range): void
    {
        $sheet->getStyle($range)->getFont()->setBold(true)->setSize(10);
        $sheet->getStyle($range)->getFont()->getColor()->setRGB('475569');
        $sheet->getStyle($range)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('F4F6F3');
        $sheet->getStyle($range)->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
        $sheet->mergeCells($range);
    }

    private static function applySectionStyle($sheet, string $range): void
    {
        $sheet->getStyle($range)->getFont()->setBold(true)->setSize(10)->getColor()->setRGB('14261B');
        $sheet->getStyle($range)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('E8EEEA');
        $sheet->mergeCells($range);
    }

    private static function applyTableHeaderStyle($sheet, string $range): void
    {
        $sheet->getStyle($range)->getFont()->setBold(true)->setSize(9)->getColor()->setRGB('FFFFFF');
        $sheet->getStyle($range)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('14261B');
        $sheet->getStyle($range)->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
    }

    private static function applyGridBorder($sheet, string $range): void
    {
        $sheet->getStyle($range)->getBorders()->getAllBorders()
            ->setBorderStyle(Border::BORDER_THIN)
            ->getColor()->setRGB('E2E8F0');
    }
}
