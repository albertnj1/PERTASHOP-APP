<?php

namespace App\Services;

use App\Models\Price;
use App\Models\Shop;
use Carbon\Carbon;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class BackdateRawExtractorService
{
    public static array $lastBatchErrors = [];

    private const DAILY_COLUMN_MAP_KEYS = [
        'tanggal',
        'operator',
        'tot_awal',
        'tot_akhir',
        'vol_jual_excel',
        'rp_jual_excel',
        'test_pump',
        'bbm_keluar_lain',
        'stok_awal',
        'pembelian_do',
        'bbm_datang',
        'stik_akhir_cm',
        'stok_akhir_excel',
        'pengeluaran_total',
        'ongkos_bongkar',
        'biaya_tf',
        'atk',
        'listrik',
        'air',
        'cashback',
        'internet',
        'discount',
        'asuransi',
        'lain_lain',
        'ket_pengeluaran',
        'setor_tunai',
        'setor_qris',
        'setor_transfer',
        'piutang',
        'hutang_bakulan',
    ];

    /**
     * Memproses antrean berkas Excel backdate dan mengekstrak input mentah per outlet & periode.
     */
    public static function processMultipleFiles(array $fileItems, $shops = null): array
    {
        set_time_limit(0);
        ini_set('max_execution_time', '0');
        ini_set('memory_limit', '1024M');

        if ($shops === null) {
            $shops = Shop::all();
        }

        $allResults = [];
        self::$lastBatchErrors = [];

        foreach ($fileItems as $item) {
            $filePath = is_array($item) ? ($item['fullPath'] ?? '') : $item;
            $originalFilename = is_array($item) ? ($item['originalFilename'] ?? basename($filePath)) : basename($filePath);
            $storedPath = is_array($item) ? ($item['storedPath'] ?? '') : '';
            $fileSize = is_array($item) ? ($item['fileSize'] ?? 0) : 0;

            try {
                $fileResults = self::extractMultiShopFromFile($filePath, $shops, $originalFilename);
                foreach ($fileResults as $result) {
                    $result['stored_path'] = $storedPath;
                    $result['original_filename'] = $originalFilename;
                    $result['file_size'] = $fileSize;
                    $result['source_files'] = [$originalFilename];
                    $allResults[] = $result;
                }
            } catch (\Throwable $e) {
                self::$lastBatchErrors[] = [
                    'file' => $originalFilename,
                    'error' => $e->getMessage() . ' [' . basename($e->getFile()) . ':' . $e->getLine() . ']',
                ];
            }
        }

        return $allResults;
    }

    /**
     * Membaca 1 file Excel, memilah per outlet & periode, lalu mengembalikan paket input mentah + hasil hitung mandiri.
     */
    public static function extractMultiShopFromFile(string $filePath, $shops = null, string $originalFilename = ''): array
    {
        if (!file_exists($filePath)) {
            return [];
        }

        if ($shops === null) {
            $shops = Shop::all();
        }

        $results = [];
        $spreadsheet = null;

        try {
            $reader = IOFactory::createReaderForFile($filePath);
            $reader->setReadDataOnly(true);
            $spreadsheet = $reader->load($filePath);

            $fileIdentifier = $originalFilename ?: basename($filePath);
            $fileLevelShop = BackdateExcelSummaryService::detectOutletFromSheetNameOnly($fileIdentifier, $shops);
            $shopPeriodGroups = [];

            foreach ($spreadsheet->getAllSheets() as $sheet) {
                $sheetTitle = $sheet->getTitle();
                if (self::isHelperSheet($sheetTitle) || self::isNonPeriodSummarySheet($sheetTitle)) {
                    continue;
                }

                // Utamakan deteksi outlet dari nama sheet lalu nama file sebelum isi sel,
                // karena beberapa workbook salinan menaruh nama gerai lama di sel header A2.
                $sheetShop = BackdateExcelSummaryService::detectOutletFromSheetNameOnly($sheetTitle, $shops);
                $detectedShop = $sheetShop ?: $fileLevelShop;
                if (!$detectedShop) {
                    $headerRows = self::readSheetSliceSafe($sheet, 20, 20);
                    $detectedShop = BackdateExcelSummaryService::detectOutletFromSheet($sheetTitle, $headerRows, $shops);
                }

                if (!$detectedShop) {
                    continue;
                }

                $sheetPeriod = BackdateExcelSummaryService::parsePeriodFromSheetName($sheetTitle);
                if ($sheetPeriod === 'Multi-Periode') {
                    $sheetPeriod = BackdateExcelSummaryService::parsePeriodFromSheetName($fileIdentifier);
                }

                $groupKey = $detectedShop->id . '_' . $sheetPeriod;
                if (!isset($shopPeriodGroups[$groupKey])) {
                    $shopPeriodGroups[$groupKey] = [
                        'shop' => $detectedShop,
                        'period' => $sheetPeriod,
                        'sheet_names' => [],
                    ];
                }
                $shopPeriodGroups[$groupKey]['sheet_names'][] = $sheetTitle;
            }

            // Buang partisi Multi-Periode jika untuk toko yang sama sudah terdeteksi periode spesifik YYYY-MM.
            $shopsWithSpecificPeriods = [];
            foreach ($shopPeriodGroups as $grp) {
                if (($grp['period'] ?? '') !== 'Multi-Periode') {
                    $shopsWithSpecificPeriods[$grp['shop']->id] = true;
                }
            }

            $emittedSignatures = [];
            foreach ($shopPeriodGroups as $group) {
                $shop = $group['shop'];
                $period = $group['period'];
                if ($period === 'Multi-Periode' && isset($shopsWithSpecificPeriods[$shop->id])) {
                    continue;
                }

                $rawPayload = self::extractRawFromSpreadsheet($spreadsheet, $shop, $period, $group['sheet_names'], $fileIdentifier);
                $usedSheet = $rawPayload['daily_sheet_name'] ?? '';
                if ($period !== 'Multi-Periode' && $usedSheet !== '') {
                    $usedSheetPeriod = BackdateExcelSummaryService::parsePeriodFromSheetName($usedSheet);
                    // Hindari emisi periode palsu bila sheet harian terpilih ternyata milik bulan lain (mis. sheet snapshot 31 Mei).
                    if ($usedSheetPeriod !== 'Multi-Periode' && $usedSheetPeriod !== $period) {
                        continue;
                    }
                }

                $sig = $shop->id . '|' . $usedSheet . '|' . $period;
                if (isset($emittedSignatures[$sig])) {
                    continue;
                }
                $emittedSignatures[$sig] = true;

                $calculated = BackdateStandaloneCalculationService::calculate($rawPayload, $shop, $period);

                if (empty($calculated['daily_rows']) && empty($calculated['summary']['total_liter_terjual'])) {
                    continue;
                }

                $results[] = [
                    'shop' => $shop,
                    'shop_id' => $shop->id,
                    'shop_nama' => $shop->nama,
                    'period' => $period ?: 'Multi-Periode',
                    'summary' => $calculated,
                    'matched_sheets' => $group['sheet_names'],
                ];
            }

            if (empty($results)) {
                $fallbackShop = $fileLevelShop ?: $shops->first();
                if ($fallbackShop) {
                    $allSheetNames = array_map(fn($sh) => $sh->getTitle(), $spreadsheet->getAllSheets());
                    $detectedPeriod = BackdateExcelSummaryService::parsePeriodFromSheetName($fileIdentifier);
                    if ($detectedPeriod === 'Multi-Periode') {
                        foreach ($allSheetNames as $sn) {
                            $sp = BackdateExcelSummaryService::parsePeriodFromSheetName($sn);
                            if ($sp !== 'Multi-Periode') {
                                $detectedPeriod = $sp;
                                break;
                            }
                        }
                    }

                    $rawPayload = self::extractRawFromSpreadsheet($spreadsheet, $fallbackShop, $detectedPeriod, $allSheetNames, $fileIdentifier);
                    $calculated = BackdateStandaloneCalculationService::calculate($rawPayload, $fallbackShop, $detectedPeriod);

                    if (!empty($calculated['daily_rows']) || ($calculated['summary']['total_liter_terjual'] ?? 0) > 0) {
                        $results[] = [
                            'shop' => $fallbackShop,
                            'shop_id' => $fallbackShop->id,
                            'shop_nama' => $fallbackShop->nama,
                            'period' => $detectedPeriod ?: 'Multi-Periode',
                            'summary' => $calculated,
                            'matched_sheets' => $allSheetNames,
                        ];
                    }
                }
            }

            usort($results, fn($a, $b) => strcmp($a['period'], $b['period']));
        } catch (\Throwable $e) {
            self::$lastBatchErrors[] = [
                'file' => $originalFilename ?: basename($filePath),
                'error' => $e->getMessage() . ' [' . basename($e->getFile()) . ':' . $e->getLine() . ']',
            ];
        } finally {
            if ($spreadsheet instanceof Spreadsheet) {
                $spreadsheet->disconnectWorksheets();
                unset($spreadsheet);
            }
            gc_collect_cycles();
        }

        return $results;
    }

    /**
     * Mengekstrak paket input mentah lengkap dari file fisik untuk satu gerai dan periode.
     */
    public static function extractAndCalculateFromFile(string $filePath, Shop $shop, ?string $period = null, string $originalFilename = ''): array
    {
        if (!file_exists($filePath) || !is_file($filePath)) {
            return [];
        }

        $spreadsheet = null;
        try {
            $reader = IOFactory::createReaderForFile($filePath);
            $reader->setReadDataOnly(true);
            $spreadsheet = $reader->load($filePath);

            $sheetNames = array_map(fn($sh) => $sh->getTitle(), $spreadsheet->getAllSheets());
            $raw = self::extractRawFromSpreadsheet($spreadsheet, $shop, $period, $sheetNames, $originalFilename ?: basename($filePath));

            return BackdateStandaloneCalculationService::calculate($raw, $shop, $period);
        } finally {
            if ($spreadsheet instanceof Spreadsheet) {
                $spreadsheet->disconnectWorksheets();
                unset($spreadsheet);
            }
            gc_collect_cycles();
        }
    }

    /**
     * Mengekstrak data mentah dari objek Spreadsheet yang sudah termuat.
     */
    public static function extractRawFromSpreadsheet(
        Spreadsheet $spreadsheet,
        Shop $shop,
        ?string $period = null,
        array $candidateSheetNames = [],
        string $sourceFilename = ''
    ): array {
        $dailySheet = self::findBestDailySheet($spreadsheet, $shop, $period, $candidateSheetNames);
        $doRows = self::extractPembelianDoRows($spreadsheet, $period);
        $klbPrices = self::extractHeaderPricesFromSummarySheets($spreadsheet);
        $salaryAndMonthlyExpenses = self::extractSupplementalMonthlyExpenses($spreadsheet, $shop, $period);

        $dailyExtraction = $dailySheet
            ? self::parseDailySheetRaw($dailySheet, $shop, $period)
            : [
                'sheet_name' => null,
                'header_row_end' => 0,
                'col_map' => [],
                'opening' => ['totalisator_awal' => 0.0, 'stok_awal' => 0.0],
                'rows' => [],
                'operator_names_hint' => [],
            ];

        return [
            'engine' => 'standalone_v1',
            'source_filename' => $sourceFilename,
            'period' => $period ?: 'Multi-Periode',
            'daily_sheet_name' => $dailyExtraction['sheet_name'],
            'daily_col_map' => $dailyExtraction['col_map'],
            'opening' => $dailyExtraction['opening'],
            'raw_rows' => $dailyExtraction['rows'],
            'do_purchases' => $doRows,
            'header_prices' => $klbPrices,
            'supplemental_expenses' => $salaryAndMonthlyExpenses,
            'available_sheets' => array_map(fn($sh) => $sh->getTitle(), $spreadsheet->getAllSheets()),
            'shop_skala' => floatval($shop->skala > 0 ? $shop->skala : 21.49),
        ];
    }

    protected static function isHelperSheet(string $sheetTitle): bool
    {
        $low = strtolower(trim($sheetTitle));
        return str_contains($low, 'cek qris')
            || str_contains($low, 'p. yusuf')
            || $low === 'qris';
    }

    protected static function isNonPeriodSummarySheet(string $sheetTitle): bool
    {
        $low = strtolower(trim($sheetTitle));
        return str_contains($low, 'stok-penjualan')
            || str_contains($low, 'laba bersih')
            || str_contains($low, 'laba ktr')
            || str_contains($low, 'rekap modal')
            || $low === 'modal'
            || str_contains($low, 'pembelian do')
            || str_contains($low, 'profit sharing')
            || str_contains($low, 'gaji')
            || preg_match('/^rekap\s+(januari|februari|maret|april|mei|juni|juli|agustus|september|oktober|november|desember)$/i', $low) === 1;
    }

    /**
     * Memilih sheet operasional harian terbaik untuk gerai dan periode target.
     */
    protected static function findBestDailySheet(Spreadsheet $spreadsheet, Shop $shop, ?string $period, array $candidateNames = []): ?Worksheet
    {
        $aliases = BackdateExcelSummaryService::getShopAliases($shop);
        $periodObj = null;
        if (!empty($period) && $period !== 'Multi-Periode') {
            try {
                $periodObj = Carbon::parse($period . '-01');
            } catch (\Throwable) {
            }
        }

        $candidates = [];
        foreach ($spreadsheet->getAllSheets() as $sh) {
            $title = $sh->getTitle();
            $low = strtolower($title);
            if (self::isHelperSheet($title)) {
                continue;
            }
            if (
                str_contains($low, 'stok-penjualan') ||
                str_contains($low, 'laba bersih') ||
                str_contains($low, 'laba ktr') ||
                str_contains($low, 'rekap modal') ||
                $low === 'modal' ||
                str_contains($low, 'pembelian do') ||
                str_contains($low, 'profit sharing') ||
                str_contains($low, 'gaji')
            ) {
                continue;
            }

            $score = 0;
            if (!empty($candidateNames) && in_array($title, $candidateNames, true)) {
                $score += 20;
            }
            if (str_contains($low, 'rekap')) {
                $score += 15;
            }

            foreach ($aliases as $alias) {
                if (strlen($alias) >= 3 && str_contains(str_replace(['.', ' ', '-'], '', $low), str_replace(['.', ' ', '-'], '', strtolower($alias)))) {
                    $score += 25;
                    break;
                }
            }

            if ($periodObj) {
                $sheetPeriod = BackdateExcelSummaryService::parsePeriodFromSheetName($title);
                if ($sheetPeriod === $period) {
                    $score += 40;
                } elseif (str_contains($low, strtolower($periodObj->format('M')))) {
                    $score += 10;
                }
            }

            $headerSample = self::readSheetSliceSafe($sh, 5, 25);
            foreach ($headerSample as $row) {
                $joined = strtolower(implode(' ', array_map('strval', $row)));
                if (str_contains($joined, 'totalisator awal') || str_contains($joined, 'totalisator akhir')) {
                    $score += 50;
                    break;
                }
            }

            if ($score > 0) {
                $candidates[] = ['score' => $score, 'sheet' => $sh];
            }
        }

        if (empty($candidates)) {
            return $spreadsheet->getSheetCount() > 0 ? $spreadsheet->getSheet(0) : null;
        }

        usort($candidates, fn($a, $b) => $b['score'] <=> $a['score']);
        return $candidates[0]['sheet'];
    }

    /**
     * Memetakan header (baris 1-5) lalu mengekstrak seluruh baris operasional/shift mentah.
     */
    protected static function parseDailySheetRaw(Worksheet $sheet, Shop $shop, ?string $period): array
    {
        $highestRow = min($sheet->getHighestRow(), 200);
        $highestColIndex = min(Coordinate::columnIndexFromString($sheet->getHighestColumn()), 55);

        $headerLabels = [];
        $detectedHeaderRows = [];

        for ($r = 1; $r <= min(5, $highestRow); $r++) {
            $rowTextValues = [];
            for ($c = 1; $c <= $highestColIndex; $c++) {
                $raw = $sheet->getCell(Coordinate::stringFromColumnIndex($c) . $r)->getValue();
                if (is_string($raw)) {
                    $clean = strtolower(trim(preg_replace('/\s+/', ' ', $raw)));
                    if ($clean !== '') {
                        $rowTextValues[$c] = $clean;
                    }
                }
            }
            $joinedRow = implode(' ', $rowTextValues);
            if (
                str_contains($joinedRow, 'totalisator') ||
                str_contains($joinedRow, 'tanggal') ||
                str_contains($joinedRow, 'tgl') ||
                str_contains($joinedRow, 'penjualan') ||
                str_contains($joinedRow, 'volume') ||
                str_contains($joinedRow, 'pengeluaran') ||
                str_contains($joinedRow, 'stik')
            ) {
                $detectedHeaderRows[] = $r;
                foreach ($rowTextValues as $c => $text) {
                    $headerLabels[$c] = isset($headerLabels[$c]) ? ($headerLabels[$c] . ' ' . $text) : $text;
                }
            }
        }

        $headerEndRow = !empty($detectedHeaderRows) ? max($detectedHeaderRows) : 2;
        $colMap = self::detectColumnsFromHeaders($headerLabels);

        // Deteksi tanggal serial jika kolom tanggal_serial berbeda dari kolom angka hari "Tgl"
        if ($colMap['tanggal'] === null && $colMap['tanggal_no'] !== null) {
            $colMap['tanggal'] = $colMap['tanggal_no'];
        }

        // Pada sheet Gumelar, kolom operator tidak bernama "Operator" melainkan nama awal pada header (mis. "ANDRE")
        if ($colMap['operator'] === null && $colMap['tanggal'] !== null) {
            $nextCol = $colMap['tanggal'] + 1;
            if ($nextCol < ($colMap['tot_awal'] ?? 99)) {
                $colMap['operator'] = $nextCol;
            }
        }

        $dataStartRow = self::findDataStartRow($sheet, $colMap, $headerEndRow, $highestRow);
        $opening = self::extractOpeningRow($sheet, $colMap, $headerEndRow, $dataStartRow);

        $basePeriod = Carbon::now();
        if (!empty($period) && $period !== 'Multi-Periode') {
            try {
                $basePeriod = Carbon::parse($period . '-01');
            } catch (\Throwable) {
            }
        }

        $skala = floatval($shop->skala > 0 ? $shop->skala : 21.49);
        $rows = [];
        $lastKnownDate = null;

        for ($r = $dataStartRow; $r <= $highestRow; $r++) {
            if (self::isFooterSummaryRow($sheet, $r)) {
                break;
            }

            $rawDate = $colMap['tanggal'] ? self::safeCellValue($sheet, $colMap['tanggal'], $r) : null;
            if (empty($rawDate) && !empty($colMap['tanggal_no'])) {
                $rawDate = self::safeCellValue($sheet, $colMap['tanggal_no'], $r);
            }

            $totAwal = $colMap['tot_awal'] ? self::readNumeric($sheet, $colMap['tot_awal'], $r) : 0.0;
            $totAkhir = $colMap['tot_akhir'] ? self::readNumeric($sheet, $colMap['tot_akhir'], $r) : 0.0;
            $bbmDatang = $colMap['bbm_datang'] ? self::readNumeric($sheet, $colMap['bbm_datang'], $r) : 0.0;
            $testPump = $colMap['test_pump'] ? self::readNumeric($sheet, $colMap['test_pump'], $r) : 0.0;
            $pengeluaranTotal = $colMap['pengeluaran_total'] ? self::readNumeric($sheet, $colMap['pengeluaran_total'], $r) : 0.0;

            if ($totAwal <= 0 && $totAkhir <= 0 && $bbmDatang <= 0 && $pengeluaranTotal <= 0 && empty($rawDate)) {
                continue;
            }

            $effectiveBase = $basePeriod;
            if ($lastKnownDate && (empty($period) || $period === 'Multi-Periode')) {
                try {
                    $effectiveBase = Carbon::parse(substr($lastKnownDate, 0, 7) . '-01');
                } catch (\Throwable) {
                }
            }

            $parsedDate = self::resolveDate($rawDate, $effectiveBase);
            if (!$parsedDate) {
                // Baris shift lanjutan hari yang sama pada template multi-shift tidak mengulang tanggal
                if ($lastKnownDate && ($totAwal > 100 || $totAkhir > 100) && abs($totAkhir - $totAwal) > 0) {
                    $parsedDate = $lastKnownDate;
                } else {
                    continue;
                }
            } else {
                $lastKnownDate = $parsedDate;
            }

            // Abaikan baris template tanggal 31 yang meluber ke bulan berikutnya bila tidak ada transaksi penjualan/BBM datang.
            if (
                substr($parsedDate, 0, 7) !== $effectiveBase->format('Y-m') &&
                abs($totAkhir - $totAwal) < 0.01 &&
                $bbmDatang == 0.0
            ) {
                continue;
            }

            // Lewati baris jeda multi-shift kosong (totalisator tidak bergerak dan tidak ada transaksi)
            if (
                $totAwal > 0 &&
                abs($totAkhir - $totAwal) < 0.0001 &&
                $bbmDatang == 0.0 &&
                $testPump == 0.0 &&
                $pengeluaranTotal == 0.0 &&
                empty($rawDate)
            ) {
                continue;
            }

            $operatorName = '';
            if ($colMap['operator']) {
                $opRaw = self::safeCellValue($sheet, $colMap['operator'], $r);
                if (is_string($opRaw) && !is_numeric(trim($opRaw))) {
                    $operatorName = trim($opRaw);
                }
            }

            $volJualExcel = $colMap['vol_jual_excel'] ? self::readNumeric($sheet, $colMap['vol_jual_excel'], $r) : 0.0;
            $rpJualExcel = $colMap['rp_jual_excel'] ? self::readNumeric($sheet, $colMap['rp_jual_excel'], $r) : 0.0;
            $bbmKeluarLain = $colMap['bbm_keluar_lain'] ? self::readNumeric($sheet, $colMap['bbm_keluar_lain'], $r) : 0.0;
            $pembelianDo = $colMap['pembelian_do'] ? self::readNumeric($sheet, $colMap['pembelian_do'], $r) : 0.0;
            $stokAwal = $colMap['stok_awal'] ? self::readNumeric($sheet, $colMap['stok_awal'], $r) : 0.0;
            $stikCm = $colMap['stik_akhir_cm'] ? self::readNumeric($sheet, $colMap['stik_akhir_cm'], $r) : 0.0;
            $stokAkhirExcel = $colMap['stok_akhir_excel'] ? self::readNumeric($sheet, $colMap['stok_akhir_excel'], $r) : 0.0;

            $stokAkhirLiter = 0.0;
            if ($stokAkhirExcel > 0) {
                $stokAkhirLiter = $stokAkhirExcel;
            } elseif ($stikCm > 0) {
                $stokAkhirLiter = $stikCm > 200 ? $stikCm : round($stikCm * $skala, 3);
            }

            $expenseBreakdown = [
                'ongkos_bongkar' => $colMap['ongkos_bongkar'] ? self::readNumeric($sheet, $colMap['ongkos_bongkar'], $r) : 0.0,
                'biaya_tf' => $colMap['biaya_tf'] ? self::readNumeric($sheet, $colMap['biaya_tf'], $r) : 0.0,
                'atk' => $colMap['atk'] ? self::readNumeric($sheet, $colMap['atk'], $r) : 0.0,
                'listrik' => $colMap['listrik'] ? self::readNumeric($sheet, $colMap['listrik'], $r) : 0.0,
                'air' => $colMap['air'] ? self::readNumeric($sheet, $colMap['air'], $r) : 0.0,
                'cashback' => $colMap['cashback'] ? self::readNumeric($sheet, $colMap['cashback'], $r) : 0.0,
                'internet' => $colMap['internet'] ? self::readNumeric($sheet, $colMap['internet'], $r) : 0.0,
                'discount' => $colMap['discount'] ? self::readNumeric($sheet, $colMap['discount'], $r) : 0.0,
                'asuransi' => $colMap['asuransi'] ? self::readNumeric($sheet, $colMap['asuransi'], $r) : 0.0,
                'lain_lain' => $colMap['lain_lain'] ? self::readNumeric($sheet, $colMap['lain_lain'], $r) : 0.0,
            ];
            $sumBreakdown = array_sum($expenseBreakdown);
            if ($pengeluaranTotal <= 0 && $sumBreakdown > 0) {
                $pengeluaranTotal = $sumBreakdown;
            } elseif ($pengeluaranTotal > 0 && $sumBreakdown <= 0) {
                $expenseBreakdown['lain_lain'] = $pengeluaranTotal;
            }

            $ketPengeluaran = '';
            if ($colMap['ket_pengeluaran']) {
                $ketRaw = self::safeCellValue($sheet, $colMap['ket_pengeluaran'], $r);
                if (is_string($ketRaw)) {
                    $ketPengeluaran = trim($ketRaw);
                }
            }

            $setorTunai = $colMap['setor_tunai'] ? self::readNumeric($sheet, $colMap['setor_tunai'], $r) : 0.0;
            $setorQris = $colMap['setor_qris'] ? self::readNumeric($sheet, $colMap['setor_qris'], $r) : 0.0;
            $setorTransfer = $colMap['setor_transfer'] ? self::readNumeric($sheet, $colMap['setor_transfer'], $r) : 0.0;
            $piutang = $colMap['piutang'] ? self::readNumeric($sheet, $colMap['piutang'], $r) : 0.0;
            $hutangBakulan = $colMap['hutang_bakulan'] ? self::readNumeric($sheet, $colMap['hutang_bakulan'], $r) : 0.0;

            $rows[] = [
                'row_index' => $r,
                'tanggal' => $parsedDate,
                'operator' => $operatorName,
                'totalisator_awal' => $totAwal,
                'totalisator_akhir' => $totAkhir,
                'test_pump' => max(0.0, $testPump),
                'bbm_keluar_lain' => max(0.0, $bbmKeluarLain),
                'vol_jual_excel' => max(0.0, $volJualExcel),
                'rp_jual_excel' => max(0.0, $rpJualExcel),
                'stok_awal' => $stokAwal,
                'pembelian_do' => max(0.0, $pembelianDo),
                'bbm_datang' => ($bbmDatang > 0 && $bbmDatang < 50000) ? $bbmDatang : 0.0,
                'stik_akhir_cm' => max(0.0, $stikCm),
                'stok_akhir_liter' => max(0.0, $stokAkhirLiter),
                'pengeluaran_total' => max(0.0, $pengeluaranTotal),
                'pengeluaran_rincian' => $expenseBreakdown,
                'ket_pengeluaran' => $ketPengeluaran,
                'setor_tunai' => max(0.0, $setorTunai),
                'setor_qris' => max(0.0, $setorQris),
                'setor_transfer' => max(0.0, $setorTransfer),
                'piutang' => max(0.0, $piutang),
                'hutang_bakulan' => max(0.0, $hutangBakulan),
            ];
        }

        return [
            'sheet_name' => $sheet->getTitle(),
            'header_row_end' => $headerEndRow,
            'col_map' => $colMap,
            'opening' => $opening,
            'rows' => $rows,
        ];
    }

    protected static function detectColumnsFromHeaders(array $headerLabels): array
    {
        $map = array_fill_keys(self::DAILY_COLUMN_MAP_KEYS, null);
        $map['tanggal_no'] = null;

        foreach ($headerLabels as $c => $label) {
            if (($label === 'tanggal' || str_contains($label, 'tanggal')) && $map['tanggal'] === null && $c <= 5) {
                $map['tanggal'] = $c;
            } elseif (preg_match('/\btgl\b/', $label) && $map['tanggal_no'] === null && $c <= 3) {
                $map['tanggal_no'] = $c;
            }

            if ((str_contains($label, 'operator') && !str_contains($label, 'pendapatan') && !str_contains($label, 'transfer by')) || str_contains($label, 'shift')) {
                if ($map['operator'] === null && $c <= 5) {
                    $map['operator'] = $c;
                }
            }

            if (str_contains($label, 'totalisator awal') && $map['tot_awal'] === null) {
                $map['tot_awal'] = $c;
            } elseif (str_contains($label, 'totalisator akhir') && $map['tot_akhir'] === null) {
                $map['tot_akhir'] = $c;
            }

            if (str_contains($label, 'aktual penjualan') && str_contains($label, 'volume')) {
                $map['vol_jual_excel'] = $c;
            } elseif ((str_contains($label, 'toritis penjualan') || str_contains($label, 'penjualan liter')) && $map['vol_jual_excel'] === null) {
                $map['vol_jual_excel'] = $c;
            }

            if (str_contains($label, 'aktual penjualan') && (str_contains($label, 'rupiah') || str_contains($label, 'rp')) && !str_contains($label, 'test pump')) {
                $map['rp_jual_excel'] = $c;
            } elseif ((str_contains($label, 'rp. penjualan') || (str_contains($label, 'penjualan') && str_contains($label, 'rupiah'))) && $map['rp_jual_excel'] === null && !str_contains($label, 'test pump')) {
                $map['rp_jual_excel'] = $c;
            }

            if (str_contains($label, 'test pump') && !str_contains($label, 'rupiah') && $map['test_pump'] === null) {
                $map['test_pump'] = $c;
            }

            if ((str_contains($label, 'kirim') || str_contains($label, 'keluar lain')) && !str_contains($label, 'rupiah') && $map['bbm_keluar_lain'] === null) {
                $map['bbm_keluar_lain'] = $c;
            }

            if ((str_contains($label, 'stok awal') || str_contains($label, 'stik awal')) && $map['stok_awal'] === null) {
                $map['stok_awal'] = $c;
            }
            if (str_contains($label, 'pembelian bbm') && $map['pembelian_do'] === null) {
                $map['pembelian_do'] = $c;
            }
            if ((str_contains($label, 'terima bbm') || str_contains($label, 'bbm datang') || str_contains($label, 'curah') || str_contains($label, 'penerimaan bbm')) && $map['bbm_datang'] === null) {
                $map['bbm_datang'] = $c;
            }

            if ((str_contains($label, 'stik malam') || (str_contains($label, 'stok aktual akhir') && str_contains($label, 'cm'))) && $map['stik_akhir_cm'] === null) {
                $map['stik_akhir_cm'] = $c;
            } elseif ((str_contains($label, 'stok aktual akhir') && str_contains($label, 'volume')) || str_contains($label, 'stok akhir') && !str_contains($label, 'teori')) {
                if (str_contains($label, 'cm') && $map['stik_akhir_cm'] === null) {
                    $map['stik_akhir_cm'] = $c;
                } elseif ($map['stok_akhir_excel'] === null) {
                    $map['stok_akhir_excel'] = $c;
                }
            } elseif ($label === 'stok aktual' && $map['stok_akhir_excel'] === null) {
                $map['stok_akhir_excel'] = $c;
            }

            if (str_contains($label, 'total pengeluaran') && $map['pengeluaran_total'] === null) {
                $map['pengeluaran_total'] = $c;
            } elseif (
                (str_contains($label, 'pengeluaran') || str_contains($label, 'penge luaran')) &&
                !str_contains($label, 'keterangan') &&
                !str_contains($label, 'dikurangi') &&
                !str_contains($label, 'total') &&
                $map['pengeluaran_total'] === null
            ) {
                $map['pengeluaran_total'] = $c;
            }

            if (str_contains($label, 'ongkos bongkar')) {
                $map['ongkos_bongkar'] = $c;
            } elseif (str_contains($label, 'biaya transfer')) {
                $map['biaya_tf'] = $c;
            } elseif (str_contains($label, 'atk') || str_contains($label, 'fotocopy')) {
                $map['atk'] = $c;
            } elseif (str_contains($label, 'listrik')) {
                $map['listrik'] = $c;
            } elseif (str_contains($label, 'air bersih') || $label === 'air') {
                $map['air'] = $c;
            } elseif (str_contains($label, 'cashback')) {
                $map['cashback'] = $c;
            } elseif (str_contains($label, 'internet')) {
                $map['internet'] = $c;
            } elseif (str_contains($label, 'discount')) {
                $map['discount'] = $c;
            } elseif (str_contains($label, 'asuransi')) {
                $map['asuransi'] = $c;
            } elseif ($label === 'lain-lain' && $map['lain_lain'] === null) {
                $map['lain_lain'] = $c;
            }

            if ((str_contains($label, 'keterangan lain') || str_contains($label, 'keterangan pengeluaran') || $label === 'keterangan') && $map['ket_pengeluaran'] === null) {
                $map['ket_pengeluaran'] = $c;
            }

            if ((str_contains($label, 'mandiri') && !str_contains($label, 'qris')) || str_contains($label, 'pak yusuf') || str_contains($label, 'yusuf')) {
                if ($map['setor_tunai'] === null) {
                    $map['setor_tunai'] = $c;
                }
            }
            if (str_contains($label, 'qris') && $map['setor_qris'] === null) {
                $map['setor_qris'] = $c;
            }
            if ((str_contains($label, 'transfer by customer') || str_contains($label, 'transfer by operator')) && $map['setor_transfer'] === null) {
                $map['setor_transfer'] = $c;
            }
            if ($label === 'piutang' && $map['piutang'] === null) {
                $map['piutang'] = $c;
            }
            if (str_contains($label, 'hutang bakulan') && $map['hutang_bakulan'] === null) {
                $map['hutang_bakulan'] = $c;
            }
        }

        if ($map['rp_jual_excel'] === null && $map['vol_jual_excel'] !== null) {
            $nextHeader = $headerLabels[$map['vol_jual_excel'] + 1] ?? '';
            if (str_contains($nextHeader, 'rupiah') || str_contains($nextHeader, 'rp')) {
                $map['rp_jual_excel'] = $map['vol_jual_excel'] + 1;
            }
        }

        // Pada sheet Gumelar, kolom G terpakai untuk akumulasi liter 2 shift sehingga Rp Penjualan berada di H.
        if ($map['rp_jual_excel'] !== null && isset($headerLabels[$map['rp_jual_excel'] + 1])) {
            $adj = $headerLabels[$map['rp_jual_excel'] + 1];
            if (str_contains($adj, 'rp. penjualan')) {
                $map['rp_jual_excel'] = $map['rp_jual_excel'] + 1;
            }
        }

        return $map;
    }

    protected static function findDataStartRow(Worksheet $sheet, array $colMap, int $headerEndRow, int $highestRow): int
    {
        $dateCol = $colMap['tanggal'] ?? $colMap['tanggal_no'] ?? 3;
        $totCol = $colMap['tot_akhir'] ?? 5;

        for ($r = $headerEndRow + 1; $r <= min($headerEndRow + 6, $highestRow); $r++) {
            $dVal = self::safeCellValue($sheet, $dateCol, $r);
            $totVal = self::readNumeric($sheet, $totCol, $r);

            if (is_numeric($dVal) && $dVal > 30000 && $dVal < 70000) {
                return $r;
            }
            if (is_numeric($dVal) && $dVal >= 1 && $dVal <= 31 && $totVal > 100) {
                return $r;
            }
        }

        return $headerEndRow + 2;
    }

    protected static function extractOpeningRow(Worksheet $sheet, array $colMap, int $headerEndRow, int $dataStartRow): array
    {
        $totAwal = 0.0;
        $stokAwal = 0.0;

        for ($r = $headerEndRow + 1; $r < $dataStartRow; $r++) {
            if ($colMap['tot_akhir']) {
                $v = self::readNumeric($sheet, $colMap['tot_akhir'], $r);
                if ($v > 100) {
                    $totAwal = $v;
                }
            }
            if ($colMap['stok_awal']) {
                $v = self::readNumeric($sheet, $colMap['stok_awal'], $r);
                if ($v > 0) {
                    $stokAwal = $v;
                }
            }
            if ($stokAwal <= 0 && $colMap['stok_akhir_excel']) {
                $v = self::readNumeric($sheet, $colMap['stok_akhir_excel'], $r);
                if ($v > 0) {
                    $stokAwal = $v;
                }
            }
        }

        return [
            'totalisator_awal' => $totAwal,
            'stok_awal' => $stokAwal,
        ];
    }

    protected static function isFooterSummaryRow(Worksheet $sheet, int $rowIndex): bool
    {
        for ($c = 1; $c <= 4; $c++) {
            $val = self::safeCellValue($sheet, $c, $rowIndex);
            if (!is_string($val)) {
                continue;
            }
            $low = strtolower(trim($val));
            if (preg_match('/^(jumlah|total|grand total|rata-rata|sub total|subtotal)\b/i', $low)) {
                return true;
            }
        }
        return false;
    }

    protected static function extractPembelianDoRows(Spreadsheet $spreadsheet, ?string $period = null): array
    {
        $doSheet = null;
        foreach ($spreadsheet->getAllSheets() as $sh) {
            if (str_contains(strtolower($sh->getTitle()), 'pembelian do')) {
                $doSheet = $sh;
                break;
            }
        }

        if (!$doSheet) {
            return [];
        }

        $rows = [];
        $highestRow = min($doSheet->getHighestRow(), 120);
        for ($r = 2; $r <= $highestRow; $r++) {
            $tglRaw = self::safeCellValue($doSheet, 1, $r);
            $jumlahKl = self::readNumeric($doSheet, 2, $r);
            $totalKotor = self::readNumeric($doSheet, 7, $r);
            $totalNominal = self::readNumeric($doSheet, 9, $r);
            $hargaPerLiter = self::readNumeric($doSheet, 11, $r);

            $tglStr = is_string($tglRaw) ? trim($tglRaw) : trim((string) $tglRaw);
            if ($tglStr === '' || preg_match('/total|jumlah/i', $tglStr)) {
                continue;
            }
            if ($jumlahKl <= 0 && $totalKotor <= 0) {
                continue;
            }
            if ($hargaPerLiter <= 0 && $jumlahKl > 0 && $totalKotor > 0) {
                $hargaPerLiter = round($totalKotor / ($jumlahKl * 1000), 3);
            }

            $rowPeriod = self::resolveDoRowPeriod($tglRaw);
            $inPeriod = empty($period) || $period === 'Multi-Periode' || $rowPeriod === null || $rowPeriod === $period;

            $rows[] = [
                'tanggal_raw' => is_string($tglRaw) ? trim($tglRaw) : (string) $tglRaw,
                'row_period' => $rowPeriod,
                'in_period' => $inPeriod,
                'jumlah_kl' => round($jumlahKl, 2),
                'total_kotor' => $totalKotor,
                'total_nominal' => $totalNominal > 0 ? $totalNominal : $totalKotor,
                'harga_beli_per_liter' => BackdateExcelSummaryService::normalizeFuelPrice($hargaPerLiter),
            ];
        }

        return $rows;
    }

    protected static function resolveDoRowPeriod($tglRaw): ?string
    {
        if (empty($tglRaw)) {
            return null;
        }
        if (is_numeric($tglRaw) && $tglRaw >= 42000 && $tglRaw <= 55000) {
            try {
                return ExcelDate::excelToDateTimeObject((int) $tglRaw)->format('Y-m');
            } catch (\Throwable) {
                return null;
            }
        }
        if (!is_string($tglRaw)) {
            return null;
        }
        $normalized = strtr(strtolower(trim($tglRaw)), [
            'januari' => 'january', 'februari' => 'february', 'maret' => 'march',
            'mei' => 'may', 'juni' => 'june', 'juli' => 'july',
            'agustus' => 'august', 'agu' => 'aug', 'oktober' => 'october',
            'okt' => 'oct', 'november' => 'november', 'desember' => 'december', 'des' => 'dec',
        ]);
        try {
            $dt = Carbon::parse($normalized);
            if ($dt->year >= 2015 && $dt->year <= 2035) {
                return $dt->format('Y-m');
            }
        } catch (\Throwable) {
        }
        return null;
    }

    protected static function extractHeaderPricesFromSummarySheets(Spreadsheet $spreadsheet): array
    {
        $hargaBeli = [];
        $hargaJual = [];
        $tebusPairs = [];
        $openingStockBuyPrice = 0.0;

        foreach ($spreadsheet->getAllSheets() as $sh) {
            $titleLow = strtolower($sh->getTitle());
            if (
                str_contains($titleLow, 'stok-penjualan') ||
                str_contains($titleLow, 'laba ktr') ||
                str_contains($titleLow, 'klb')
            ) {
                $slice = self::readSheetSliceSafe($sh, 22, 16);
                foreach ($slice as $row) {
                    $col0Low = strtolower(trim((string) ($row[0] ?? '')));
                    if ($openingStockBuyPrice <= 0 && str_contains($col0Low, 'stok awal')) {
                        for ($ci = 8; $ci <= 13; $ci++) {
                            $cand = BackdateExcelSummaryService::cleanNumeric($row[$ci] ?? 0);
                            if ($cand >= 5000 && $cand <= 25000) {
                                $openingStockBuyPrice = round(BackdateExcelSummaryService::normalizeFuelPrice($cand), 3);
                                break;
                            }
                        }
                    }

                    foreach ($row as $cell) {
                        if (!is_string($cell)) {
                            continue;
                        }
                        if (preg_match('/Harga Beli\s*(\d+)?\s*[:=]\s*Rp\s*([0-9\.,]+)/i', $cell, $m)) {
                            $idx = !empty($m[1]) ? (int) $m[1] : 1;
                            $hargaBeli[$idx] = BackdateExcelSummaryService::normalizeFuelPrice(BackdateExcelSummaryService::cleanNumeric($m[2]));
                        }
                        if (preg_match('/Harga Jual\s*(\d+)?\s*[:=]\s*Rp\s*([0-9\.,]+)/i', $cell, $m)) {
                            $idx = !empty($m[1]) ? (int) $m[1] : 1;
                            $hargaJual[$idx] = BackdateExcelSummaryService::normalizeFuelPrice(BackdateExcelSummaryService::cleanNumeric($m[2]));
                        }
                    }
                }

                // Ambil presisi 3 desimal dari tabel histori harga (terbaru lebih dulu) di bawah sheet Stok-Penjualan.
                $highest = min($sh->getHighestRow(), 145);
                if ($highest >= 85) {
                    for ($hr = $highest; $hr >= 85; $hr--) {
                        $hbCell = self::readNumeric($sh, 13, $hr);
                        $hjCell = self::readNumeric($sh, 14, $hr);
                        if ($hbCell >= 5000 && $hbCell <= 25000 && $hjCell >= 5000 && $hjCell <= 25000) {
                            $tebusPairs[] = [
                                'harga_beli' => BackdateExcelSummaryService::normalizeFuelPrice($hbCell),
                                'harga_jual' => BackdateExcelSummaryService::normalizeFuelPrice($hjCell),
                            ];
                        }
                    }
                }
            }

            if (str_contains($titleLow, 'rekap') && !str_contains($titleLow, 'modal') && !str_contains($titleLow, 'profit sharing')) {
                $slice = self::readSheetSliceSafe($sh, 25, 10);
                foreach ($slice as $row) {
                    $label = strtolower(trim((string) ($row[1] ?? $row[0] ?? '')));
                    if (str_contains($label, 'harga tebus')) {
                        $hb = BackdateExcelSummaryService::cleanNumeric($row[2] ?? 0);
                        $hj = BackdateExcelSummaryService::cleanNumeric($row[3] ?? 0);
                        if ($hb >= 5000 && $hj >= 5000) {
                            $tebusPairs[] = [
                                'harga_beli' => BackdateExcelSummaryService::normalizeFuelPrice($hb),
                                'harga_jual' => BackdateExcelSummaryService::normalizeFuelPrice($hj),
                            ];
                        }
                    }
                }
            }
        }

        return [
            'harga_beli' => $hargaBeli,
            'harga_jual' => $hargaJual,
            'tebus_pairs' => $tebusPairs,
            'opening_stock_buy_price' => $openingStockBuyPrice,
        ];
    }

    protected static function extractSupplementalMonthlyExpenses(Spreadsheet $spreadsheet, ?Shop $shop = null, ?string $period = null): array
    {
        $gajiOperator = 0.0;
        $gajiAdmin = 0.0;
        $source = null;
        $allShops = Shop::all();

        foreach ($spreadsheet->getAllSheets() as $sh) {
            $titleLow = strtolower($sh->getTitle());
            if (!str_contains($titleLow, 'laba bersih') && !str_contains($titleLow, 'klt') && !str_contains($titleLow, 'rekap')) {
                continue;
            }
            if (
                str_contains($titleLow, 'rekap modal') ||
                str_contains($titleLow, 'profit sharing') ||
                str_contains($titleLow, 'rekap klt') ||
                str_contains($titleLow, 'rekap klb') ||
                str_contains($titleLow, 'rekap smk')
            ) {
                continue;
            }
            if ($shop) {
                $sheetShop = BackdateExcelSummaryService::detectOutletFromSheetNameOnly($sh->getTitle(), $allShops);
                if ($sheetShop && $sheetShop->id !== $shop->id) {
                    continue;
                }
            }

            $rows = self::readSheetSliceSafe($sh, 60, 20);
            $opSum = 0.0;
            $explicitTotalGaji = 0.0;
            $foundAdmin = 0.0;

            foreach ($rows as $r) {
                foreach ($r as $cIdx => $cellVal) {
                    if (!is_string($cellVal)) {
                        continue;
                    }
                    $low = strtolower(trim($cellVal));
                    if ($low === '') {
                        continue;
                    }

                    $num = self::firstAmountNearCell($r, $cIdx);
                    if ($num < 10000) {
                        continue;
                    }

                    if (preg_match('/^(?:\d+\.\s*)?(?:gaji\s+)?admin\b/i', $low)) {
                        $foundAdmin = $num;
                        $source = $sh->getTitle();
                    } elseif (
                        str_contains($low, 'total gaji') ||
                        str_contains($low, 'pengeluaran gaji') ||
                        preg_match('/^(?:\d+\.\s*)?gaji\b.*\b(operator|karyawan|opr)\b/i', $low)
                    ) {
                        $explicitTotalGaji = $num;
                        $source = $sh->getTitle();
                    } elseif (preg_match('/^(?:\d+\.\s*)?gaji(?:[\s\+\-\/]+\S+|\b)/i', $low) && !str_contains($low, 'admin') && !str_contains($low, 'bersih') && !str_contains($low, 'bulanan')) {
                        $opSum += $num;
                        $source = $sh->getTitle();
                    }
                }
            }

            if ($explicitTotalGaji > 0 || $opSum > 0 || $foundAdmin > 0) {
                $gajiOperator = $explicitTotalGaji > 0 ? $explicitTotalGaji : $opSum;
                $gajiAdmin = $foundAdmin;
                if ($gajiOperator > 0) {
                    break;
                }
            }
        }

        if ($gajiOperator <= 0) {
            foreach ($spreadsheet->getAllSheets() as $sh) {
                $titleLow = strtolower($sh->getTitle());
                if (!str_contains($titleLow, 'gaji')) {
                    continue;
                }
                if ($shop) {
                    $sheetShop = BackdateExcelSummaryService::detectOutletFromSheetNameOnly($sh->getTitle(), $allShops);
                    if ($sheetShop && $sheetShop->id !== $shop->id) {
                        continue;
                    }
                    if (!$sheetShop && $spreadsheet->getSheetCount() > 5) {
                        continue;
                    }
                }

                $rows = self::readSheetSliceSafe($sh, 65, 30);
                $takeHomeSlots = [];
                $gajiBulananSlots = [];
                foreach ($rows as $rIdx => $r) {
                    $band = intdiv($rIdx, 25);
                    foreach ($r as $cIdx => $cellVal) {
                        if (!is_string($cellVal)) {
                            continue;
                        }
                        $low = strtolower(trim($cellVal));
                        if (str_contains($low, 'grand total') || str_contains($low, 'total take home')) {
                            continue;
                        }
                        $slotKey = $band . '_' . $cIdx;
                        if (str_contains($low, 'take home pay')) {
                            $val = self::firstAmountNearCell($r, $cIdx, 6);
                            if ($val >= 10000) {
                                $takeHomeSlots[$slotKey] = $val;
                            }
                        } elseif (str_contains($low, 'gaji bulanan')) {
                            $val = self::firstAmountNearCell($r, $cIdx, 6);
                            if ($val >= 10000) {
                                $gajiBulananSlots[$slotKey] = $val;
                            }
                        }
                    }
                }

                $takeHomeSum = array_sum($takeHomeSlots);
                $gajiBulananSum = array_sum($gajiBulananSlots);
                $fallbackOp = $takeHomeSum > 0 ? $takeHomeSum : $gajiBulananSum;
                if ($fallbackOp > 0) {
                    $gajiOperator = $fallbackOp;
                    $source = $source ? ($source . ' + ' . $sh->getTitle()) : $sh->getTitle();
                    break;
                }
            }
        }

        return [
            'gaji_operator' => $gajiOperator,
            'gaji_admin' => $gajiAdmin,
            'source_sheet' => $source,
        ];
    }

    protected static function firstAmountNearCell(array $row, int $labelColIndex, int $maxLookahead = 15): float
    {
        for ($i = $labelColIndex + 1; $i <= min($labelColIndex + $maxLookahead, count($row) - 1); $i++) {
            $v = $row[$i] ?? null;
            if ($v === null || $v === '') {
                continue;
            }
            $num = BackdateExcelSummaryService::cleanNumeric($v);
            if ($num > 0) {
                return $num;
            }
        }
        return 0.0;
    }

    protected static function resolveDate($val, Carbon $basePeriod): ?string
    {
        if (empty($val) || $val === '-' || $val === '#N/A' || $val === '#VALUE!' || $val === 0) {
            return null;
        }

        if (is_numeric($val) && $val >= 42000 && $val <= 55000) {
            try {
                $dt = ExcelDate::excelToDateTimeObject((int) $val);
                $y = (int) $dt->format('Y');
                if ($y >= 2015 && $y <= 2035) {
                    return $dt->format('Y-m-d');
                }
            } catch (\Throwable) {
            }
        }

        if (is_numeric($val) && $val >= 1 && $val <= 31) {
            $dayInt = (int) $val;
            if ($dayInt > $basePeriod->daysInMonth) {
                return null;
            }
            try {
                return $basePeriod->copy()->day($dayInt)->format('Y-m-d');
            } catch (\Throwable) {
            }
        }

        if (is_string($val)) {
            try {
                $dt = Carbon::parse(trim($val));
                if ($dt->year >= 2015 && $dt->year <= 2035) {
                    return $dt->format('Y-m-d');
                }
            } catch (\Throwable) {
            }
        }

        return null;
    }

    protected static function readNumeric(Worksheet $sheet, int $colIndex, int $rowIndex): float
    {
        return BackdateExcelSummaryService::cleanNumeric(self::safeCellValue($sheet, $colIndex, $rowIndex));
    }

    protected static function safeCellValue(Worksheet $sheet, int $colIndex, int $rowIndex)
    {
        $coord = Coordinate::stringFromColumnIndex($colIndex) . $rowIndex;
        $cell = $sheet->getCell($coord);
        try {
            $val = $cell->getCalculatedValue();
        } catch (\Throwable) {
            $val = $cell->getOldCalculatedValue();
        }

        if ($val === null) {
            $raw = $cell->getValue();
            if (!is_string($raw) || !str_starts_with($raw, '=')) {
                return $raw;
            }
        }

        return $val;
    }

    protected static function readSheetSliceSafe(Worksheet $sheet, int $maxRows, int $maxCols): array
    {
        $highestRow = min($sheet->getHighestRow(), $maxRows);
        $highestCol = min(Coordinate::columnIndexFromString($sheet->getHighestColumn()), $maxCols);
        $out = [];

        for ($r = 1; $r <= $highestRow; $r++) {
            $row = [];
            for ($c = 1; $c <= $highestCol; $c++) {
                $row[] = self::safeCellValue($sheet, $c, $r);
            }
            $out[] = $row;
        }

        return $out;
    }
}
