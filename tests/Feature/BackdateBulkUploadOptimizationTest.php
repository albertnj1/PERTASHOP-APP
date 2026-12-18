<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\AuditLog;
use App\Models\BackdateExcelFile;
use App\Models\Corporation;
use App\Models\DailyReport;
use App\Models\MonthlyReport;
use App\Models\Operator;
use App\Models\Price;
use App\Models\Shop;
use App\Models\Spending;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class BackdateBulkUploadOptimizationTest extends TestCase
{
    use DatabaseTransactions;

    protected Corporation $corp;
    protected Shop $shop;
    protected User $superAdmin;
    protected User $adminUser;
    protected User $operatorUser;
    protected User $investorUser;
    protected array $tempPathsToCleanup = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->corp = Corporation::create([
            'nama'   => 'PT Backdate Bulk Test',
            'alamat' => 'Banyumas',
        ]);

        $this->shop = Shop::create([
            'corporation_id' => $this->corp->id,
            'nama'           => 'Pertashop Kemutug BulkTest',
            'kode'           => '4P.53999',
            'alamat'         => 'Kemutug Test',
            'skala'          => 21.0,
            'stik_awal'      => 100,
            'totalisator_awal' => 10000,
            'modal_awal'     => 60000000,
        ]);

        $this->superAdmin = User::create([
            'name'     => 'Super Admin Backdate',
            'email'    => 'super.backdate@example.test',
            'role'     => 'super-admin',
            'password' => Hash::make('secret123'),
        ]);

        $this->adminUser = User::create([
            'name'     => 'Admin Kemutug Bulk',
            'email'    => 'admin.backdate@example.test',
            'role'     => 'admin',
            'password' => Hash::make('secret123'),
        ]);
        Admin::create([
            'user_id' => $this->adminUser->id,
            'shop_id' => $this->shop->id,
        ]);

        $this->operatorUser = User::create([
            'name'     => 'Budi Operator Bulk',
            'email'    => 'operator.backdate@example.test',
            'role'     => 'operator',
            'password' => Hash::make('secret123'),
        ]);
        Operator::create([
            'user_id' => $this->operatorUser->id,
            'shop_id' => $this->shop->id,
        ]);

        $this->investorUser = User::create([
            'name'     => 'Investor Bulk',
            'email'    => 'investor.backdate@example.test',
            'role'     => 'investor',
            'password' => Hash::make('secret123'),
        ]);

        Price::create([
            'shop_id'      => $this->shop->id,
            'harga_beli'   => 8000,
            'harga_jual'   => 9000,
            'status'       => true,
            'effective_at' => '2021-01-01 00:00:00',
        ]);
    }

    protected function tearDown(): void
    {
        foreach ($this->tempPathsToCleanup as $path) {
            if (is_string($path) && file_exists($path)) {
                @unlink($path);
            }
        }
        parent::tearDown();
    }

    public function test_backdate_index_access_control_works(): void
    {
        $this->flushSession();
        $this->actingAs($this->superAdmin)
            ->get(route('backdate-excel-files.index'))
            ->assertOk()
            ->assertSee('Maksimal 120 file');

        $this->flushSession();
        $this->actingAs($this->adminUser)
            ->get(route('backdate-excel-files.index'))
            ->assertOk();

        $this->flushSession();
        $this->actingAs($this->operatorUser)
            ->get(route('backdate-excel-files.index'))
            ->assertForbidden();

        $this->flushSession();
        $this->actingAs($this->investorUser)
            ->get(route('backdate-excel-files.index'))
            ->assertForbidden();
    }

    public function test_sequential_upload_multi_year_2021_excel_and_audit_log_suppression(): void
    {
        $janFile = $this->createRealisticMonthlyWorkbook(
            filename: 'Laporan_4P.53999_Jan_2021.xlsx',
            sheetTitle: '4P.53999 Jan 2021',
            year: 2021,
            month: 1,
            daysCount: 3,
            startTotalisator: 10000
        );

        $febFile = $this->createRealisticMonthlyWorkbook(
            filename: 'Laporan_4P.53999_Feb_2021.xlsx',
            sheetTitle: '4P.53999 Feb 2021',
            year: 2021,
            month: 2,
            daysCount: 2,
            startTotalisator: 10900
        );

        $this->flushSession();
        $respJan = $this->actingAs($this->superAdmin)
            ->postJson(route('backdate-excel-files.upload-multi'), [
                'files'            => [$janFile],
                'skip_recalculate' => '1',
            ]);

        $respJan->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('total_files_uploaded', 1)
            ->assertJsonPath('outlets.0.shop_id', $this->shop->id)
            ->assertJsonPath('outlets.0.period', '2021-01');

        $this->trackStoredFiles();

        $respFeb = $this->actingAs($this->superAdmin)
            ->postJson(route('backdate-excel-files.upload-multi'), [
                'files'            => [$febFile],
                'skip_recalculate' => '1',
            ]);

        $respFeb->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('outlets.0.period', '2021-02');

        $this->trackStoredFiles();

        // Hitung ulang saldo berjalan sekali di akhir antrean
        $recalcResp = $this->actingAs($this->superAdmin)
            ->postJson(route('backdate-excel-files.recalculate-balances'), [
                'shop_ids' => [$this->shop->id],
            ]);

        $recalcResp->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('recalculated', 1);

        // Pastikan laporan bulanan & harian 2021 masuk ke database
        $this->assertDatabaseHas('monthly_reports', [
            'shop_id'     => $this->shop->id,
            'bulan_tahun' => '2021-01',
        ]);
        $this->assertDatabaseHas('monthly_reports', [
            'shop_id'     => $this->shop->id,
            'bulan_tahun' => '2021-02',
        ]);

        $dailyCount = DailyReport::where('shop_id', $this->shop->id)
            ->where('sumber_data', 'import_excel_arsip')
            ->count();
        $this->assertSame(5, $dailyCount);

        $this->assertDatabaseHas('daily_reports', [
            'shop_id'     => $this->shop->id,
            'report_date' => '2021-01-01',
            'sumber_data' => 'import_excel_arsip',
        ]);
        $this->assertDatabaseHas('daily_reports', [
            'shop_id'     => $this->shop->id,
            'report_date' => '2021-02-01',
            'sumber_data' => 'import_excel_arsip',
        ]);

        $spendingCount = Spending::where('shop_id', $this->shop->id)->count();
        $this->assertSame(5, $spendingCount);

        // Pastikan AuditLog mencatat file arsip BackdateExcelFile, BUKAN membanjiri log harian/pengeluaran
        $backdateLogs = AuditLog::where('model_type', BackdateExcelFile::class)
            ->where('shop_id', $this->shop->id)
            ->count();
        $this->assertSame(2, $backdateLogs);

        $noisyDailyLogs = AuditLog::where('model_type', DailyReport::class)
            ->where('shop_id', $this->shop->id)
            ->count();
        $noisySpendingLogs = AuditLog::where('model_type', Spending::class)
            ->where('shop_id', $this->shop->id)
            ->count();
        $this->assertSame(0, $noisyDailyLogs);
        $this->assertSame(0, $noisySpendingLogs);
    }

    public function test_invalid_xlsx_returns_error_message_instead_of_silent_empty_success(): void
    {
        $badPath = sys_get_temp_dir() . DIRECTORY_SEPARATOR . uniqid('bad_xlsx_', true) . '.xlsx';
        file_put_contents($badPath, "PK\x03\x04corrupt_zip_payload");
        $this->tempPathsToCleanup[] = $badPath;

        $badFile = new UploadedFile(
            $badPath,
            'Laporan_Rusak_2021.xlsx',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            null,
            true
        );

        $this->flushSession();
        $resp = $this->actingAs($this->superAdmin)
            ->postJson(route('backdate-excel-files.upload-multi'), [
                'files'            => [$badFile],
                'skip_recalculate' => '1',
            ]);

        $resp->assertOk()
            ->assertJsonPath('success', false)
            ->assertJsonPath('total_outlets_processed', 0);

        $errors = $resp->json('errors');
        $this->assertIsArray($errors);
        $this->assertNotEmpty($errors);
        $this->assertSame('Laporan_Rusak_2021.xlsx', $errors[0]['file']);
    }

    private function createRealisticMonthlyWorkbook(
        string $filename,
        string $sheetTitle,
        int $year,
        int $month,
        int $daysCount,
        float $startTotalisator
    ): UploadedFile {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle($sheetTitle);

        // Header baris 1 sesuai parser BackdateDailyReportIngestionService
        $headers = [
            'C'  => 'Tanggal',
            'D'  => 'Totalisator Awal',
            'E'  => 'Totalisator Akhir',
            'F'  => 'Toritis Penjualan Volume',
            'G'  => 'Rp Penjualan',
            'H'  => 'Test Pump',
            'N'  => 'Stok Awal (ℓ)',
            'O'  => 'Pembelian BBM (ℓ)',
            'P'  => 'Terima BBM (ℓ)',
            'R'  => 'Stok Aktual Akhir',
            'W'  => 'Stok Akhir (ℓ)',
            'AG' => 'Total Pengeluaran',
            'AH' => 'Keterangan',
            'AL' => 'Jumlah Disetorkan',
            'AM' => 'QRIS BRI',
            'AN' => 'Transfer By Operator',
            'AO' => 'Operator',
        ];

        foreach ($headers as $col => $title) {
            $sheet->setCellValue($col . '1', $title);
        }

        $totAwal = $startTotalisator;
        for ($d = 1; $d <= $daysCount; $d++) {
            $row = $d + 2;
            $totAkhir = $totAwal + 300;
            $excelSerial = ExcelDate::PHPToExcel(sprintf('%04d-%02d-%02d', $year, $month, $d));

            $sheet->setCellValue("C{$row}", $excelSerial);
            $sheet->setCellValue("D{$row}", $totAwal);
            $sheet->setCellValue("E{$row}", $totAkhir);
            $sheet->setCellValue("F{$row}", 300);
            $sheet->setCellValue("G{$row}", 300 * 9000);
            $sheet->setCellValue("H{$row}", 0);
            $sheet->setCellValue("N{$row}", 3000);
            $sheet->setCellValue("O{$row}", 0);
            $sheet->setCellValue("P{$row}", 0);
            $sheet->setCellValue("R{$row}", 120);
            $sheet->setCellValue("W{$row}", 2700);
            $sheet->setCellValue("AG{$row}", 50000);
            $sheet->setCellValue("AH{$row}", 'Biaya Harian Test');
            $sheet->setCellValue("AL{$row}", 2600000);
            $sheet->setCellValue("AM{$row}", 200000);
            $sheet->setCellValue("AN{$row}", 100000);
            $sheet->setCellValue("AO{$row}", 'Budi Operator Bulk');

            $totAwal = $totAkhir;
        }

        $tmpFile = sys_get_temp_dir() . DIRECTORY_SEPARATOR . uniqid('backdate_test_', true) . '.xlsx';
        $writer = new Xlsx($spreadsheet);
        $writer->save($tmpFile);
        $spreadsheet->disconnectWorksheets();
        unset($spreadsheet);

        $this->tempPathsToCleanup[] = $tmpFile;

        return new UploadedFile(
            $tmpFile,
            $filename,
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            null,
            true
        );
    }

    private function trackStoredFiles(): void
    {
        $paths = BackdateExcelFile::where('shop_id', $this->shop->id)->pluck('file_path');
        foreach ($paths as $rel) {
            $full = storage_path('app/public/' . $rel);
            if (file_exists($full)) {
                $this->tempPathsToCleanup[] = $full;
            }
        }
    }
}
