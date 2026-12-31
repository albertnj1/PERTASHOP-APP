<?php

namespace App\Services;

use App\Models\CapitalRecap;
use App\Models\Shop;
use Carbon\Carbon;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class CapitalRecapHistoryImportService
{
    private const MONTH_MAP = [
        'januari' => 1, 'jan' => 1, 'january' => 1,
        'februari' => 2, 'feb' => 2, 'pebruari' => 2, 'february' => 2,
        'maret' => 3, 'mar' => 3, 'march' => 3,
        'april' => 4, 'apr' => 4,
        'mei' => 5, 'may' => 5,
        'juni' => 6, 'jun' => 6, 'june' => 6,
        'juli' => 7, 'jul' => 7, 'july' => 7,
        'agustus' => 8, 'agu' => 8, 'agt' => 8, 'aug' => 8, 'august' => 8,
        'september' => 9, 'sep' => 9, 'sept' => 9,
        'oktober' => 10, 'okt' => 10, 'oct' => 10, 'october' => 10,
        'november' => 11, 'nov' => 11, 'nopember' => 11, 'nop' => 11,
        'desember' => 12, 'des' => 12, 'dec' => 12, 'december' => 12,
    ];

    /**
     * Import riwayat Rekap Modal dari file Excel (.xlsx/.xls) untuk 1 cabang.
     *
     * @return array{imported: int, updated: int, skipped: int, sheet_name: string, first_period: ?string, last_period: ?string}
     */
    public static function importFromFile(string $filePath, Shop $shop): array
    {
        $spreadsheet = IOFactory::load($filePath);
        [$sheet, $headerRow, $colMap] = self::locateRekapModalSheet($spreadsheet);

        if (!$sheet || !$headerRow || empty($colMap['bulan']) || empty($colMap['posisi_akhir_modal'])) {
            throw new \RuntimeException(
                'Sheet "Rekap Modal" atau kolom wajib (Bulan, Nilai Modal Awal, Posisi Akhir Modal) tidak ditemukan di file Excel.'
            );
        }

        $highestRow = $sheet->getHighestDataRow();
        $imported = 0;
        $updated = 0;
        $skipped = 0;
        $periods = [];
        $lastYear = null;
        $lastTahunKe = 1;

        CapitalRecap::withoutEvents(function () use (
            $sheet, $headerRow, $highestRow, $colMap, $shop,
            &$imported, &$updated, &$skipped, &$periods, &$lastYear, &$lastTahunKe
        ) {
            for ($r = $headerRow + 1; $r <= $highestRow; $r++) {
                $bulanRaw = self::readCellRaw($sheet, $colMap['bulan'], $r);
                $bulanText = trim((string) $bulanRaw);
                $lowerBulan = strtolower($bulanText);

                if ($bulanText === '' || str_contains($lowerBulan, 'total') || str_contains($lowerBulan, 'jumlah')) {
                    continue;
                }

                [$bulan, $tahun] = self::parseMonthYear($bulanRaw, $lastYear);
                if (!$bulan || !$tahun) {
                    continue;
                }
                $lastYear = $tahun;

                $tahunKeRaw = !empty($colMap['tahun_ke']) ? (int) round(self::readNumeric($sheet, $colMap['tahun_ke'], $r)) : 0;
                if ($tahunKeRaw > 0) {
                    $lastTahunKe = $tahunKeRaw;
                }

                $nilaiModalAwal = !empty($colMap['nilai_modal_awal']) ? self::readNumeric($sheet, $colMap['nilai_modal_awal'], $r) : 0.0;
                $penyusutanRugi = !empty($colMap['penyusutan_rugi']) ? self::readNumeric($sheet, $colMap['penyusutan_rugi'], $r) : 0.0;
                $penyusutanPajakBank = !empty($colMap['penyusutan_pajak_bank']) ? self::readNumeric($sheet, $colMap['penyusutan_pajak_bank'], $r) : 0.0;
                $penambahanKeuntungan = !empty($colMap['penambahan_keuntungan']) ? self::readNumeric($sheet, $colMap['penambahan_keuntungan'], $r) : 0.0;
                $penambahanBungaBank = !empty($colMap['penambahan_bunga_bank']) ? self::readNumeric($sheet, $colMap['penambahan_bunga_bank'], $r) : 0.0;
                $nilaiPenambahan = !empty($colMap['nilai_penambahan_penyusutan'])
                    ? self::readNumeric($sheet, $colMap['nilai_penambahan_penyusutan'], $r)
                    : ($penyusutanRugi + $penyusutanPajakBank + $penambahanKeuntungan + $penambahanBungaBank);
                $akumulasi = !empty($colMap['akumulasi_penambahan_penyusutan'])
                    ? self::readNumeric($sheet, $colMap['akumulasi_penambahan_penyusutan'], $r)
                    : 0.0;
                $posisiAkhir = self::readNumeric($sheet, $colMap['posisi_akhir_modal'], $r);
                $hargaBeli = !empty($colMap['harga_beli_pertamax']) ? self::readNumeric($sheet, $colMap['harga_beli_pertamax'], $r) : 0.0;
                $konversiLiter = !empty($colMap['konversi_liter'])
                    ? self::readNumeric($sheet, $colMap['konversi_liter'], $r)
                    : ($hargaBeli > 0 ? round($posisiAkhir / $hargaBeli, 2) : 0.0);

                $existing = CapitalRecap::where('shop_id', $shop->id)
                    ->where('tahun', $tahun)
                    ->where('bulan', $bulan)
                    ->first();

                if ($existing && ($existing->source ?? 'system_auto') !== 'historical_import') {
                    $skipped++;
                    continue;
                }

                $payload = [
                    'tahun_ke'                        => $lastTahunKe,
                    'nilai_modal_awal'                => round($nilaiModalAwal, 2),
                    'penyusutan_rugi'                 => round($penyusutanRugi, 2),
                    'penyusutan_pajak_bank'           => round($penyusutanPajakBank, 2),
                    'penambahan_keuntungan'           => round($penambahanKeuntungan, 2),
                    'penambahan_bunga_bank'           => round($penambahanBungaBank, 2),
                    'nilai_penambahan_penyusutan'     => round($nilaiPenambahan, 2),
                    'akumulasi_penambahan_penyusutan' => round($akumulasi, 2),
                    'posisi_akhir_modal'              => round($posisiAkhir, 2),
                    'harga_beli_pertamax'             => round($hargaBeli, 2),
                    'konversi_liter'                  => round($konversiLiter, 2),
                    'source'                          => 'historical_import',
                ];

                if ($existing) {
                    $existing->update($payload);
                    $updated++;
                } else {
                    CapitalRecap::create(array_merge($payload, [
                        'shop_id' => $shop->id,
                        'tahun'   => $tahun,
                        'bulan'   => $bulan,
                    ]));
                    $imported++;
                }

                $periods[] = sprintf('%04d-%02d', $tahun, $bulan);
            }
        });

        // Recalculate downstream system_auto rows without touching historical_import rows
        CapitalRecap::recalculateForShop($shop->id);

        sort($periods);

        return [
            'imported'     => $imported,
            'updated'      => $updated,
            'skipped'      => $skipped,
            'sheet_name'   => $sheet->getTitle(),
            'first_period' => $periods[0] ?? null,
            'last_period'  => !empty($periods) ? end($periods) : null,
        ];
    }

    /**
     * Cari sheet "Rekap Modal" atau sheet yang memiliki header kolom Rekap Modal.
     *
     * @return array{0: ?Worksheet, 1: ?int, 2: array<string, string>}
     */
    private static function locateRekapModalSheet($spreadsheet): array
    {
        $sheets = $spreadsheet->getAllSheets();
        usort($sheets, function (Worksheet $a, Worksheet $b) {
            $aScore = str_contains(strtolower($a->getTitle()), 'rekap modal') ? 0 : 1;
            $bScore = str_contains(strtolower($b->getTitle()), 'rekap modal') ? 0 : 1;
            return $aScore <=> $bScore;
        });

        foreach ($sheets as $sheet) {
            $maxScanRow = min(35, $sheet->getHighestDataRow());
            $maxColIdx = min(26, Coordinate::columnIndexFromString($sheet->getHighestDataColumn()));

            for ($r = 1; $r <= $maxScanRow; $r++) {
                $map = [];
                for ($c = 1; $c <= $maxColIdx; $c++) {
                    $colLetter = Coordinate::stringFromColumnIndex($c);
                    $val = strtolower(preg_replace('/\s+/', ' ', trim((string) self::readCellRaw($sheet, $colLetter, $r))));
                    if ($val === '') {
                        continue;
                    }

                    if (!isset($map['tahun_ke']) && (str_contains($val, 'thn ke') || str_contains($val, 'tahun ke'))) {
                        $map['tahun_ke'] = $colLetter;
                    } elseif (!isset($map['bulan']) && ($val === 'bulan' || str_starts_with($val, 'bulan') || $val === 'periode')) {
                        $map['bulan'] = $colLetter;
                    } elseif (!isset($map['nilai_modal_awal']) && (str_contains($val, 'modal awal'))) {
                        $map['nilai_modal_awal'] = $colLetter;
                    } elseif (!isset($map['penyusutan_rugi']) && str_contains($val, 'karena rugi')) {
                        $map['penyusutan_rugi'] = $colLetter;
                    } elseif (!isset($map['penyusutan_pajak_bank']) && (str_contains($val, 'pajak') && str_contains($val, 'bank'))) {
                        $map['penyusutan_pajak_bank'] = $colLetter;
                    } elseif (!isset($map['penambahan_keuntungan']) && str_contains($val, 'alokasi keuntungan')) {
                        $map['penambahan_keuntungan'] = $colLetter;
                    } elseif (!isset($map['penambahan_bunga_bank']) && str_contains($val, 'bunga bank')) {
                        $map['penambahan_bunga_bank'] = $colLetter;
                    } elseif (!isset($map['akumulasi_penambahan_penyusutan']) && str_contains($val, 'akumulasi')) {
                        $map['akumulasi_penambahan_penyusutan'] = $colLetter;
                    } elseif (!isset($map['nilai_penambahan_penyusutan']) && str_contains($val, 'nilai penambahan')) {
                        $map['nilai_penambahan_penyusutan'] = $colLetter;
                    } elseif (!isset($map['posisi_akhir_modal']) && (str_contains($val, 'posisi akhir modal') || str_contains($val, 'modal akhir'))) {
                        $map['posisi_akhir_modal'] = $colLetter;
                    } elseif (!isset($map['harga_beli_pertamax']) && str_contains($val, 'harga beli')) {
                        $map['harga_beli_pertamax'] = $colLetter;
                    } elseif (!isset($map['konversi_liter']) && str_contains($val, 'konversi')) {
                        $map['konversi_liter'] = $colLetter;
                    }
                }

                if (!empty($map['bulan']) && !empty($map['posisi_akhir_modal'])) {
                    return [$sheet, $r, $map];
                }
            }
        }

        return [null, null, []];
    }

    private static function readCellRaw(Worksheet $sheet, string $col, int $row)
    {
        $cell = $sheet->getCell($col . $row);
        try {
            $calc = $cell->getCalculatedValue();
            return $calc !== null ? $calc : $cell->getValue();
        } catch (\Throwable $e) {
            return $cell->getValue();
        }
    }

    private static function readNumeric(Worksheet $sheet, string $col, int $row): float
    {
        $raw = self::readCellRaw($sheet, $col, $row);
        if (is_int($raw) || is_float($raw)) {
            return (float) $raw;
        }
        $str = trim((string) $raw);
        if ($str === '' || $str === '-') {
            return 0.0;
        }
        $str = preg_replace('/rp|idr|\s+/i', '', $str);
        if (preg_match('/^\((.+)\)$/', $str, $m)) {
            $str = '-' . $m[1];
        }
        $lastComma = strrpos($str, ',');
        $lastDot = strrpos($str, '.');
        if ($lastComma !== false && $lastDot !== false) {
            if ($lastDot > $lastComma) {
                $str = str_replace(',', '', $str);
            } else {
                $str = str_replace('.', '', $str);
                $str = str_replace(',', '.', $str);
            }
        } elseif ($lastComma !== false) {
            $str = preg_match('/,\d{1,3}$/', $str) ? str_replace(',', '.', $str) : str_replace(',', '', $str);
        } elseif ($lastDot !== false) {
            if (substr_count($str, '.') > 1 || preg_match('/^-?\d{1,3}(\.\d{3})+$/', $str)) {
                $str = str_replace('.', '', $str);
            }
        }
        return is_numeric($str) ? (float) $str : 0.0;
    }

    /**
     * @return array{0: ?int, 1: ?int} [bulan, tahun]
     */
    private static function parseMonthYear($raw, ?int $fallbackYear = null): array
    {
        if (is_numeric($raw) && (float) $raw > 20000) {
            try {
                $dt = ExcelDate::excelToDateTimeObject((float) $raw);
                return [(int) $dt->format('n'), (int) $dt->format('Y')];
            } catch (\Throwable $e) {
                // fallback to string parsing
            }
        }

        $str = strtolower(trim((string) $raw));
        if ($str === '') {
            return [null, null];
        }

        if (preg_match('/^(20\d{2})[-\/](\d{1,2})$/', $str, $m)) {
            return [(int) $m[2], (int) $m[1]];
        }
        if (preg_match('/^(\d{1,2})[-\/](20\d{2})$/', $str, $m)) {
            return [(int) $m[1], (int) $m[2]];
        }

        $detectedMonth = null;
        foreach (self::MONTH_MAP as $name => $num) {
            if (preg_match('/\b' . preg_quote($name, '/') . '\b/i', $str)) {
                $detectedMonth = $num;
                break;
            }
        }

        $detectedYear = null;
        if (preg_match('/\b(20\d{2})\b/', $str, $ym)) {
            $detectedYear = (int) $ym[1];
        } elseif ($fallbackYear) {
            $detectedYear = $fallbackYear;
        }

        return [$detectedMonth, $detectedYear];
    }
}
