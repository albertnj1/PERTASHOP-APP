<?php

namespace App\Services;

use App\Models\DailyReport;
use Illuminate\Support\Carbon;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;

class BankReconciliationService
{
    /**
     * Parse file mutasi bank (CSV, XLSX, XLS) dengan toleransi header BRI/Mandiri/BCA.
     *
     * @return array<int, array{tanggal: string, keterangan: string, nominal: float, row_num: int}>
     */
    public function parseMutationFile(string $filePath, string $extension): array
    {
        $ext = strtolower($extension);
        $rows = [];

        if ($ext === 'csv' || $ext === 'txt') {
            $content = @file_get_contents($filePath);
            if ($content === false) {
                return [];
            }
            $lines = preg_split('/\r\n|\r|\n/', $content);
            $delimiter = ',';
            foreach ($lines as $sample) {
                if (trim($sample) !== '') {
                    $semiCount = substr_count($sample, ';');
                    $commaCount = substr_count($sample, ',');
                    if ($semiCount > $commaCount) {
                        $delimiter = ';';
                    }
                    break;
                }
            }
            foreach ($lines as $line) {
                if (trim($line) === '') {
                    continue;
                }
                $rows[] = str_getcsv($line, $delimiter);
            }
        } else {
            $spreadsheet = IOFactory::load($filePath);
            $sheet = $spreadsheet->getActiveSheet();
            $rows = $sheet->toArray(null, true, true, false);
        }

        if (empty($rows)) {
            return [];
        }

        // Cari baris header pada 15 baris pertama
        $headerIdx = null;
        $dateCol = null;
        $descCol = null;
        $creditCol = null;
        $typeCol = null;

        foreach (array_slice($rows, 0, 15, true) as $idx => $row) {
            $normalized = array_map(fn ($v) => strtolower(trim((string) $v)), $row);
            $dCol = $this->findCol($normalized, ['tanggal', 'tgl', 'date', 'posting date', 'tgl transaksi', 'tanggal transaksi']);
            $kCol = $this->findCol($normalized, ['kredit', 'credit', 'mutasi kredit', 'uang masuk', 'masuk', 'nominal', 'jumlah', 'amount']);
            if ($dCol !== null && $kCol !== null) {
                $headerIdx = $idx;
                $dateCol = $dCol;
                $creditCol = $kCol;
                $descCol = $this->findCol($normalized, ['keterangan', 'uraian', 'deskripsi', 'description', 'remark', 'berita']);
                $typeCol = $this->findCol($normalized, ['tipe', 'type', 'jenis', 'db/cr', 'dk', 'mutasi']);
                break;
            }
        }

        // Fallback jika tidak ada header: asumsikan col 0 = tanggal, col 1 = keterangan, col 2 = kredit
        $startRow = $headerIdx !== null ? ($headerIdx + 1) : 0;
        if ($dateCol === null) {
            $dateCol = 0;
            $descCol = 1;
            $creditCol = 2;
        }

        $mutations = [];
        for ($i = $startRow; $i < count($rows); $i++) {
            $row = $rows[$i] ?? [];
            $rawDate = $row[$dateCol] ?? null;
            $rawAmount = $row[$creditCol] ?? null;
            $rawDesc = $descCol !== null ? (string) ($row[$descCol] ?? '') : '';

            if ($typeCol !== null) {
                $typeVal = strtoupper(trim((string) ($row[$typeCol] ?? '')));
                if (in_array($typeVal, ['DB', 'DEBIT', 'D', 'KELUAR'], true)) {
                    continue;
                }
            }

            $parsedDate = $this->parseDateValue($rawDate);
            $nominal = $this->parseAmountValue($rawAmount);

            if ($parsedDate === null || $nominal <= 0) {
                continue;
            }

            $mutations[] = [
                'tanggal' => $parsedDate,
                'keterangan' => trim($rawDesc) ?: '-',
                'nominal' => round($nominal, 2),
                'row_num' => $i + 1,
            ];
        }

        return $mutations;
    }

    /**
     * Auto-Match mutasi kredit vs setor_transfer + setor_qris pada daily_reports (toleransi ±1 hari).
     */
    public function reconcile(int $shopId, string $startDate, string $endDate, array $mutations): array
    {
        $reports = DailyReport::where('shop_id', $shopId)
            ->where(function ($q) use ($startDate, $endDate) {
                $q->whereBetween('report_date', [$startDate, $endDate])
                  ->orWhere(function ($q2) use ($startDate, $endDate) {
                      $q2->whereNull('report_date')
                         ->whereDate('created_at', '>=', $startDate)
                         ->whereDate('created_at', '<=', $endDate);
                  });
            })
            ->orderBy('report_date')
            ->orderBy('created_at')
            ->get();

        // Filter mutasi ke rentang tanggal ±1 hari
        $minMutDate = Carbon::parse($startDate)->subDay()->toDateString();
        $maxMutDate = Carbon::parse($endDate)->addDay()->toDateString();
        $filteredMutations = [];
        foreach ($mutations as $m) {
            if ($m['tanggal'] >= $minMutDate && $m['tanggal'] <= $maxMutDate) {
                $filteredMutations[] = $m;
            }
        }

        $usedMutationIdx = [];
        $matched = [];
        $unmatchedReports = [];

        foreach ($reports as $report) {
            $transfer = round((float) ($report->setor_transfer ?? 0), 2);
            $qris = round((float) ($report->setor_qris ?? 0), 2);
            $totalNonTunai = round($transfer + $qris, 2);

            if ($totalNonTunai <= 0) {
                continue;
            }

            $reportDate = $report->report_date
                ? Carbon::parse($report->report_date)->toDateString()
                : Carbon::parse($report->created_at)->toDateString();

            // 1. Coba cocokkan total (setor_transfer + setor_qris) dengan 1 mutasi
            $matchIdx = $this->findMatchingMutationIndex($filteredMutations, $usedMutationIdx, $totalNonTunai, $reportDate);
            if ($matchIdx !== null) {
                $usedMutationIdx[$matchIdx] = true;
                $mut = $filteredMutations[$matchIdx];
                $matched[] = [
                    'report_id' => (int) $report->id,
                    'report_date' => $reportDate,
                    'jenis' => 'Transfer + QRIS',
                    'report_amount' => $totalNonTunai,
                    'mutation_date' => $mut['tanggal'],
                    'mutation_desc' => $mut['keterangan'],
                    'mutation_amount' => $mut['nominal'],
                    'day_diff' => Carbon::parse($reportDate)->diffInDays(Carbon::parse($mut['tanggal'])),
                ];
                continue;
            }

            // 2. Jika ada transfer dan QRIS terpisah, coba cocokkan masing-masing
            $splitMatchedAny = false;
            $missingParts = [];

            if ($transfer > 0) {
                $tIdx = $this->findMatchingMutationIndex($filteredMutations, $usedMutationIdx, $transfer, $reportDate);
                if ($tIdx !== null) {
                    $usedMutationIdx[$tIdx] = true;
                    $mut = $filteredMutations[$tIdx];
                    $matched[] = [
                        'report_id' => (int) $report->id,
                        'report_date' => $reportDate,
                        'jenis' => 'Setor Transfer',
                        'report_amount' => $transfer,
                        'mutation_date' => $mut['tanggal'],
                        'mutation_desc' => $mut['keterangan'],
                        'mutation_amount' => $mut['nominal'],
                        'day_diff' => Carbon::parse($reportDate)->diffInDays(Carbon::parse($mut['tanggal'])),
                    ];
                    $splitMatchedAny = true;
                } else {
                    $missingParts[] = ['jenis' => 'Setor Transfer', 'amount' => $transfer];
                }
            }

            if ($qris > 0) {
                $qIdx = $this->findMatchingMutationIndex($filteredMutations, $usedMutationIdx, $qris, $reportDate);
                if ($qIdx !== null) {
                    $usedMutationIdx[$qIdx] = true;
                    $mut = $filteredMutations[$qIdx];
                    $matched[] = [
                        'report_id' => (int) $report->id,
                        'report_date' => $reportDate,
                        'jenis' => 'Setor QRIS',
                        'report_amount' => $qris,
                        'mutation_date' => $mut['tanggal'],
                        'mutation_desc' => $mut['keterangan'],
                        'mutation_amount' => $mut['nominal'],
                        'day_diff' => Carbon::parse($reportDate)->diffInDays(Carbon::parse($mut['tanggal'])),
                    ];
                    $splitMatchedAny = true;
                } else {
                    $missingParts[] = ['jenis' => 'Setor QRIS', 'amount' => $qris];
                }
            }

            if (!$splitMatchedAny) {
                $unmatchedReports[] = [
                    'report_id' => (int) $report->id,
                    'report_date' => $reportDate,
                    'jenis' => ($transfer > 0 && $qris > 0) ? 'Transfer + QRIS' : ($transfer > 0 ? 'Setor Transfer' : 'Setor QRIS'),
                    'setor_transfer' => $transfer,
                    'setor_qris' => $qris,
                    'expected_amount' => $totalNonTunai,
                    'url' => route('daily-reports.edit', $report->id),
                ];
            } else {
                foreach ($missingParts as $mp) {
                    $unmatchedReports[] = [
                        'report_id' => (int) $report->id,
                        'report_date' => $reportDate,
                        'jenis' => $mp['jenis'],
                        'setor_transfer' => $mp['jenis'] === 'Setor Transfer' ? $mp['amount'] : 0,
                        'setor_qris' => $mp['jenis'] === 'Setor QRIS' ? $mp['amount'] : 0,
                        'expected_amount' => $mp['amount'],
                        'url' => route('daily-reports.edit', $report->id),
                    ];
                }
            }
        }

        $unmatchedMutations = [];
        foreach ($filteredMutations as $idx => $mut) {
            if (!isset($usedMutationIdx[$idx])) {
                $unmatchedMutations[] = $mut;
            }
        }

        return [
            'matched' => $matched,
            'unmatched_reports' => $unmatchedReports,
            'unmatched_mutations' => $unmatchedMutations,
            'summary' => [
                'matched_count' => count($matched),
                'matched_amount' => round(collect($matched)->sum('report_amount'), 2),
                'unmatched_reports_count' => count($unmatchedReports),
                'unmatched_reports_amount' => round(collect($unmatchedReports)->sum('expected_amount'), 2),
                'unmatched_mutations_count' => count($unmatchedMutations),
                'unmatched_mutations_amount' => round(collect($unmatchedMutations)->sum('nominal'), 2),
            ],
        ];
    }

    private function findMatchingMutationIndex(array $mutations, array $usedIdx, float $targetAmount, string $reportDate): ?int
    {
        $bestIdx = null;
        $bestDayDiff = 99;
        $reportCarbon = Carbon::parse($reportDate);

        foreach ($mutations as $idx => $mut) {
            if (isset($usedIdx[$idx])) {
                continue;
            }
            if (abs($mut['nominal'] - $targetAmount) >= 1.0) {
                continue;
            }
            $diff = $reportCarbon->diffInDays(Carbon::parse($mut['tanggal']));
            if ($diff <= 1 && $diff < $bestDayDiff) {
                $bestDayDiff = $diff;
                $bestIdx = $idx;
                if ($diff === 0) {
                    break;
                }
            }
        }

        return $bestIdx;
    }

    private function findCol(array $normalizedHeaders, array $candidates): ?int
    {
        foreach ($normalizedHeaders as $idx => $header) {
            foreach ($candidates as $cand) {
                if ($header === $cand || str_contains($header, $cand)) {
                    return (int) $idx;
                }
            }
        }
        return null;
    }

    private function parseDateValue($raw): ?string
    {
        if ($raw === null || $raw === '') {
            return null;
        }
        if (is_numeric($raw) && (float) $raw > 25569) {
            try {
                return Carbon::instance(ExcelDate::excelToDateTimeObject((float) $raw))->toDateString();
            } catch (\Throwable $e) {
                return null;
            }
        }
        $str = trim((string) $raw);
        foreach (['Y-m-d', 'd/m/Y', 'd-m-Y', 'd/m/y', 'd-m-y', 'Y/m/d'] as $fmt) {
            try {
                return Carbon::createFromFormat($fmt, substr($str, 0, 10))->toDateString();
            } catch (\Throwable $e) {
                // continue
            }
        }
        try {
            return Carbon::parse($str)->toDateString();
        } catch (\Throwable $e) {
            return null;
        }
    }

    private function parseAmountValue($raw): float
    {
        if ($raw === null || $raw === '') {
            return 0.0;
        }
        if (is_int($raw) || is_float($raw)) {
            return (float) $raw;
        }
        $str = preg_replace('/[^0-9,.\-]/', '', trim((string) $raw));
        if ($str === '' || $str === '-') {
            return 0.0;
        }
        // Deteksi format Indonesia (1.500.000,00) vs US (1,500,000.00)
        if (str_contains($str, ',') && str_contains($str, '.')) {
            if (strrpos($str, ',') > strrpos($str, '.')) {
                $str = str_replace('.', '', $str);
                $str = str_replace(',', '.', $str);
            } else {
                $str = str_replace(',', '', $str);
            }
        } elseif (str_contains($str, ',')) {
            $parts = explode(',', $str);
            if (count($parts) === 2 && strlen($parts[1]) <= 2) {
                $str = str_replace(',', '.', $str);
            } else {
                $str = str_replace(',', '', $str);
            }
        } elseif (substr_count($str, '.') > 1) {
            $str = str_replace('.', '', $str);
        }

        return is_numeric($str) ? (float) $str : 0.0;
    }
}
