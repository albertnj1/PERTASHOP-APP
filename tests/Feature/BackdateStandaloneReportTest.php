<?php

namespace Tests\Feature;

use App\Models\BackdateExcelFile;
use App\Models\Corporation;
use App\Models\DailyReport;
use App\Models\MonthlyReport;
use App\Models\Price;
use App\Models\Shop;
use App\Models\User;
use App\Services\BackdateRawExtractorService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class BackdateStandaloneReportTest extends TestCase
{
    use DatabaseTransactions;

    protected Shop $shop;
    protected User $superAdmin;
    protected array $tempFiles = [];

    protected function setUp(): void
    {
        parent::setUp();

        $corp = Corporation::create(['nama' => 'PT Mandiri Test', 'alamat' => 'Banyumas']);
        $this->shop = Shop::create([
            'corporation_id' => $corp->id,
            'nama' => 'Gumelar Test Mandiri',
            'kode' => '4P.53888',
            'alamat' => 'Jl. Gumelar',
            'skala' => 21.0,
            'stik_awal' => 100,
            'totalisator_awal' => 50000,
            'modal_awal' => 60000000,
        ]);

        $this->superAdmin = User::create([
            'name' => 'Super Admin Standalone',
            'email' => 'standalone.test@example.test',
            'role' => 'super-admin',
            'password' => Hash::make('secret123'),
        ]);

        Price::create([
            'shop_id' => $this->shop->id,
            'harga_beli' => 11496.29,
            'harga_jual' => 12200,
            'status' => true,
            'effective_at' => '2026-01-01 00:00:00',
        ]);
    }

    protected function tearDown(): void
    {
        foreach ($this->tempFiles as $p) {
            if (is_string($p) && file_exists($p)) {
                @unlink($p);
            }
        }
        parent::tearDown();
    }

    public function test_multishift_gumelar_style_raw_extraction_and_self_calculation(): void
    {
        $ss = new Spreadsheet();
        $sheet = $ss->getActiveSheet();
        $sheet->setTitle('Juni 26');

        // Simulasikan header A2 bertuliskan nama outlet salinan serta header kolom pada baris 3
        $sheet->setCellValue('A1', 'STOK BBM');
        $sheet->setCellValue('A2', 'PERTASHOP KALIBENDA');
        $headers = [
            'A' => 'NO', 'B' => 'TANGGAL', 'C' => 'WIKI', 'D' => 'TOTALISATOR AWAL',
            'E' => 'TOTALISATOR AKHIR', 'F' => 'PENJUALAN LITER', 'H' => 'RP. PENJUALAN',
            'J' => 'TEST PUMP', 'K' => 'CURAH', 'L' => 'STIK MALAM', 'M' => 'STOK AKTUAL',
            'Q' => 'PENGELUARAN', 'R' => 'KETERANGAN PENGELUARAN', 'U' => 'PEMBAYARAN QRIS',
            'V' => 'PEMBAYARAN KE PAK YUSUF',
        ];
        foreach ($headers as $col => $title) {
            $sheet->setCellValue($col . '3', $title);
        }

        // Baris inisialisasi baris 5
        $sheet->setCellValue('E5', 100000);
        $sheet->setCellValue('M5', 2100);

        $d1 = ExcelDate::PHPToExcel('2026-06-01');
        // Hari 1 shift 1: keluar 600 L, TP 5 L => jual 595 L, datang 2000 L, pengeluaran 20000
        $sheet->fromArray([1, $d1, 'WIKI', 100000, 100600, 595, null, 595 * 12200, null, 5, 2000, 140, 2940, null, null, null, 20000, 'Ongkos Bongkar', null, null, 150000, 7000000], null, 'A6');
        // Hari 1 shift 2 tanpa tanggal berulang: keluar 400 L, stik akhir 120 cm (2520 L)
        $sheet->fromArray([null, $d1, 'ERIK', 100600, 101000, 400, null, 400 * 12200, null, 0, 0, 120, 2520, null, null, null, 0, '', null, null, 50000, 4800000], null, 'A7');
        // Baris spasi kosong antar-hari
        $sheet->fromArray([null, null, null, 101000, 101000, 0, null, 0, null, 0, 0, null, 2520], null, 'A8');

        $rekap = $ss->createSheet();
        $rekap->setTitle('REKAP');
        $rekap->setCellValue('B5', 'HARGA TEBUS 1');
        $rekap->setCellValue('C5', 11496.29);
        $rekap->setCellValue('D5', 12200);
        $rekap->setCellValue('I3', 'GAJI WIKI');
        $rekap->setCellValue('L3', 1400000);
        $rekap->setCellValue('I4', 'GAJI ERIK');
        $rekap->setCellValue('L4', 1400000);
        $rekap->setCellValue('I5', 'ADMIN');
        $rekap->setCellValue('L5', 600000);

        $tmp = sys_get_temp_dir() . DIRECTORY_SEPARATOR . uniqid('gumelar_standalone_', true) . '.xlsx';
        (new Xlsx($ss))->save($tmp);
        $ss->disconnectWorksheets();
        $this->tempFiles[] = $tmp;

        $results = BackdateRawExtractorService::extractMultiShopFromFile($tmp, collect([$this->shop]), 'GUMELAR_TEST_2026.xlsx');

        $this->assertCount(1, $results);
        $res = $results[0];
        $this->assertSame($this->shop->id, $res['shop_id']);
        $this->assertSame('2026-06', $res['period']);

        $calc = $res['summary'];
        $this->assertSame('standalone_v1', $calc['engine']);
        $s = $calc['summary'];

        // Total keluar 1000 L - TP 5 L = 995 L; stok teoritis = 2100 + 2000 - 995 = 3105 L; aktual = 2520 L => losses -585 L
        $this->assertSame(1, $s['total_hari_aktif']);
        $this->assertSame(2, $s['total_shift']);
        $this->assertEqualsWithDelta(1000.0, $s['total_keluar_nozzle_liter'], 0.01);
        $this->assertEqualsWithDelta(5.0, $s['total_test_pump_liter'], 0.01);
        $this->assertEqualsWithDelta(995.0, $s['total_liter_terjual'], 0.01);
        $this->assertEqualsWithDelta(2000.0, $s['total_bbm_datang_liter'], 0.01);
        $this->assertEqualsWithDelta(-585.0, $s['total_losses_gain_liter'], 0.01);
        $this->assertEqualsWithDelta(20000.0, $s['total_pengeluaran_harian_rp'], 1.0);
        $this->assertEqualsWithDelta(2800000.0, $s['gaji_operator_terdeteksi_rp'], 1.0);
        $this->assertEqualsWithDelta(600000.0, $s['gaji_admin_terdeteksi_rp'], 1.0);
        $this->assertEqualsWithDelta(3420000.0, $s['total_biaya_operasional_rp'], 1.0);
        $this->assertEqualsWithDelta(12000000.0, $s['total_disetorkan_rp'], 1.0);
    }

    public function test_standalone_web_view_pdf_download_and_sync_do_not_mutate_operational_tables(): void
    {
        $ss = new Spreadsheet();
        $sheet = $ss->getActiveSheet();
        $sheet->setTitle('REKAP 01-30 Juni 2026');
        $sheet->fromArray([
            'C' => 'Tanggal', 'D' => 'Totalisator Awal', 'E' => 'Totalisator Akhir',
            'F' => 'Toritis Penjualan Volume', 'G' => 'Rp Penjualan', 'H' => 'Test Pump',
            'N' => 'Stok Awal (ℓ)', 'P' => 'Terima BBM (ℓ)', 'R' => 'Stok Aktual Akhir CM',
            'S' => 'Volume (ℓ)', 'AG' => 'Total Pengeluaran',
        ], null, 'A1');
        // Buat kolom sesuai index huruf
        foreach ([
            'C1' => 'Tanggal', 'D1' => 'Totalisator Awal', 'E1' => 'Totalisator Akhir',
            'F1' => 'Toritis Penjualan Volume', 'G1' => 'Rp Penjualan', 'H1' => 'Test Pump',
            'N1' => 'Stok Awal (ℓ)', 'P1' => 'Terima BBM (ℓ)', 'R1' => 'Stok Aktual Akhir CM',
            'S1' => 'Volume (ℓ)', 'AG1' => 'Total Pengeluaran',
        ] as $coord => $val) {
            $sheet->setCellValue($coord, $val);
        }
        $sheet->setCellValue('N3', 2000);
        $d1 = ExcelDate::PHPToExcel('2026-06-01');
        $sheet->setCellValue('C4', $d1);
        $sheet->setCellValue('D4', 50000);
        $sheet->setCellValue('E4', 50400);
        $sheet->setCellValue('F4', 400);
        $sheet->setCellValue('G4', 400 * 12200);
        $sheet->setCellValue('H4', 10);
        $sheet->setCellValue('N4', 2000);
        $sheet->setCellValue('P4', 0);
        $sheet->setCellValue('R4', 76);
        $sheet->setCellValue('S4', 1596);
        $sheet->setCellValue('AG4', 25000);

        $relPath = 'backdate_excel/test_standalone_view_' . uniqid() . '.xlsx';
        $fullPath = storage_path('app/public/' . $relPath);
        if (!is_dir(dirname($fullPath))) {
            mkdir(dirname($fullPath), 0775, true);
        }
        (new Xlsx($ss))->save($fullPath);
        $ss->disconnectWorksheets();
        $this->tempFiles[] = $fullPath;

        $bef = BackdateExcelFile::create([
            'shop_id' => $this->shop->id,
            'bulan_tahun' => '2026-06',
            'original_filename' => 'GUMELAR_VIEW_2026.xlsx',
            'file_path' => $relPath,
            'file_size' => filesize($fullPath),
            'user_id' => $this->superAdmin->id,
        ]);

        // 1. Buka halaman laporan web mandiri
        $showRes = $this->actingAs($this->superAdmin)
            ->get(route('backdate-excel-files.show', $bef->id));
        $showRes->assertOk()
            ->assertSee('Laporan Backdate Mandiri')
            ->assertSee('Murni Arsip Backdate')
            ->assertSee('5. Tabel Audit Harian')
            ->assertDontSee('Posisi Modal Kerja (Neraca Likuiditas)');

        // 2. Download PDF mandiri
        $pdfRes = $this->actingAs($this->superAdmin)
            ->get(route('backdate-excel-files.download-pdf', $bef->id));
        $pdfRes->assertOk();
        $this->assertStringStartsWith('%PDF-', $pdfRes->getContent());

        // 3. Klik Hitung Ulang -> tetap murni arsip tanpa membuat MonthlyReport atau DailyReport
        $syncRes = $this->actingAs($this->superAdmin)
            ->post(route('backdate-excel-files.sync', $bef->id));
        $syncRes->assertRedirect();
        $this->assertSame(0, MonthlyReport::where('shop_id', $this->shop->id)->count());
        $this->assertSame(0, DailyReport::where('shop_id', $this->shop->id)->count());
    }

    public function test_kalibenda_style_aktual_penjualan_do_columns_comma_price_and_gaji_fallback(): void
    {
        $klbShop = Shop::create([
            'corporation_id' => $this->shop->corporation_id,
            'nama' => 'Kalibenda Regression',
            'kode' => '4P.53134',
            'alamat' => 'Jl. Kalibenda',
            'skala' => 21.0,
            'stik_awal' => 109.4,
            'totalisator_awal' => 569739.67,
            'modal_awal' => 60000000,
        ]);

        $ss = new Spreadsheet();
        $daily = $ss->getActiveSheet();
        $daily->setTitle('REKAP KLB 01-31 Maret 2026');
        $daily->fromArray([
            'Tgl', 'No', 'Tanggal', 'Totalisator Awal', 'Totalisator Akhir',
            'Toritis Penjualan', null, 'TEST PUMP', null, null, null,
            'Aktual Penjualan (L)', null, 'STOK', 'Pembelian', 'Terima', 'STOK', 'STOK AKTUAL AKHIR',
        ], null, 'A1');
        $daily->fromArray([
            null, null, null, null, null,
            'Volume (l)', 'Rupiah', 'Volume (l)', 'Rupiah', null, null,
            'Volume (l)', 'Rupiah', 'AWAL (l)', 'BBM (l)', 'BBM (l)', 'TEORITIS (l)', 'CM', 'Volume (l)',
        ], null, 'A2');

        $d1 = ExcelDate::PHPToExcel('2026-03-01');
        $d2 = ExcelDate::PHPToExcel('2026-03-02');
        $d3 = ExcelDate::PHPToExcel('2026-03-07');
        // 01 Mar: Beli DO 1000, jual 0
        $daily->fromArray([1, 1, $d1, 569739.67, 569739.67, 0, 0, 0, 0, 0, 0, 0, 0, 2297.4, 1000, 0, 2297.4, 109.4, 2297.4], null, 'A4');
        // 02 Mar: Toritis 435.06, Test Pump 42, Aktual 393.06, Beli DO 0
        $daily->fromArray([2, 2, $d2, 569739.67, 570174.73, 435.06, 435.06 * 12200, 42, 42 * 12200, 0, 0, 393.06, 393.06 * 12200, 2297.4, 0, 0, 1904.34, 89.5, 1879.5], null, 'A5');
        // 07 Mar: Beli DO 11000 (untuk total 12000), Terima 11000
        $daily->fromArray([7, 7, $d3, 570174.73, 570174.73, 0, 0, 0, 0, 0, 0, 0, 0, 1879.5, 11000, 11000, 12879.5, 613.3, 12879.5], null, 'A6');

        // Sheet DO usang bulan sebelumnya (Februari)
        $doSheet = $ss->createSheet();
        $doSheet->setTitle('Pembelian DO');
        $doSheet->fromArray(['Tgl', 'Jumlah (KL)', 'Total Nett', 'PPN', 'PPh', 'PBBKB', 'Total Kotor', 'CD', 'Total Nominal', null, 'Harga PERTAMAX'], null, 'A1');
        $doSheet->fromArray(['02 Feb 2026, 17:51:26', 1, 9676517, 0, 0, 0, 11376293, 0, 11376293, null, 11376.293], null, 'A2');

        // Sheet Laba Kotor dengan format harga dua koma 'Rp 11,376,29 ,-' dan HPP Stok Awal bulan lalu 10.875,216
        $lk = $ss->createSheet();
        $lk->setTitle('KLB Stok-Penjualan-Laba Ktr');
        $lk->setCellValue('B6', 'Harga Beli 1 : Rp 11,376,29 ,-');
        $lk->setCellValue('F6', 'Harga Jual 1 : Rp 12.200 ,-');
        $lk->setCellValue('B7', 'Harga Beli 2 : Rp 15.334,81 ,-');
        $lk->setCellValue('F7', 'Harga Jual 2 : Rp 16.150 ,-');
        $lk->setCellValue('A11', '    Stok Awal');
        $lk->setCellValue('I11', 2297.4);
        $lk->setCellValue('L11', 10875.216);

        // Sheet Laba Bersih memakai variasi label '1. GAJI+THR 1 OPERATOR' dan '2. GAJI ADMIN'
        $lb = $ss->createSheet();
        $lb->setTitle('KLB Laba Bersih');
        $lb->setCellValue('B9', '1. GAJI+THR 1 OPERATOR');
        $lb->setCellValue('N9', 2968050);
        $lb->setCellValue('B10', '2. GAJI ADMIN');
        $lb->setCellValue('N10', 500000);

        $gaji = $ss->createSheet();
        $gaji->setTitle('KLB Gaji Maret 2026');
        $gaji->setCellValue('C9', 'Take Home Pay');
        $gaji->setCellValue('E9', 2006722);
        $gaji->setCellValue('C19', 'Take Home Pay');
        $gaji->setCellValue('E19', 2006722);

        $tmp = sys_get_temp_dir() . DIRECTORY_SEPARATOR . uniqid('klb_reg_', true) . '.xlsx';
        (new Xlsx($ss))->save($tmp);
        $ss->disconnectWorksheets();
        $this->tempFiles[] = $tmp;

        $results = BackdateRawExtractorService::extractMultiShopFromFile($tmp, collect([$klbShop]), '03. Sales Report Kalibenda Regression.xlsx');
        $this->assertCount(1, $results);

        $calc = $results[0]['summary'];
        $s = $calc['summary'];
        $seg = $calc['segments'][0];

        $this->assertCount(1, $calc['segments']);
        $this->assertEqualsWithDelta(393.06, $s['total_liter_terjual'], 0.01);
        $this->assertEqualsWithDelta(393.06, $s['total_liter_excel'], 0.01);
        $this->assertEqualsWithDelta(0.0, $s['selisih_liter_hitung_vs_excel'], 0.01);
        $this->assertEqualsWithDelta(12000.0, $s['total_pembelian_do_liter'], 0.01);
        $this->assertEqualsWithDelta(11000.0, $s['total_bbm_datang_liter'], 0.01);
        $this->assertEqualsWithDelta(12.0, $s['total_do_pembelian_kl'], 0.01);
        $this->assertFalse($calc['do_purchases'][0]['in_period']);
        $this->assertEqualsWithDelta(11376.29, $seg['harga_beli'], 0.005);
        $this->assertEqualsWithDelta(10875.216, $seg['harga_beli_stok_awal'], 0.005);
        $this->assertGreaterThan(1000000, $seg['revaluasi_stok_rp']);
        $this->assertEqualsWithDelta(2968050.0, $s['gaji_operator_terdeteksi_rp'], 1.0);
        $this->assertEqualsWithDelta(500000.0, $s['gaji_admin_terdeteksi_rp'], 1.0);
    }
}
