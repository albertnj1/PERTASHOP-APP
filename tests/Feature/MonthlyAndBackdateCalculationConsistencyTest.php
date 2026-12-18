<?php

namespace Tests\Feature;

use App\Actions\GenerateMonthlyReport;
use App\Models\BackdateExcelFile;
use App\Models\CapitalRecap;
use App\Models\Corporation;
use App\Models\DailyReport;
use App\Models\MonthlyReport;
use App\Models\Operator;
use App\Models\Price;
use App\Models\Shop;
use App\Models\Spending;
use App\Models\SpendingCategory;
use App\Models\User;
use App\Services\BackdateExcelSummaryService;
use App\Services\MonthlyReportCalculationService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use Tests\TestCase;

class MonthlyAndBackdateCalculationConsistencyTest extends TestCase
{
    use DatabaseTransactions;

    protected User $user;
    protected Shop $shop;
    protected Operator $operator;
    protected Price $price;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::where('role', 'super-admin')->first()
            ?? User::factory()->create(['role' => 'super-admin']);
        $corp = Corporation::first()
            ?? Corporation::create(['nama' => 'PT Test SAM', 'alamat' => 'Banyumas']);

        $this->shop = Shop::create([
            'corporation_id' => $corp->id,
            'kode' => '4P.53199',
            'nama' => 'Test Consistency Shop',
            'alamat' => 'Jl. Test',
            'skala' => 21.0,
            'stik_awal' => 100,
            'totalisator_awal' => 10000,
            'modal_awal' => 60000000,
        ]);

        $this->operator = Operator::create([
            'user_id' => $this->user->id,
            'shop_id' => $this->shop->id,
        ]);

        $this->price = Price::create([
            'shop_id' => $this->shop->id,
            'harga_jual' => 12200,
            'harga_beli' => 11376,
            'status' => true,
            'effective_at' => '2026-01-01',
        ]);
    }

    public function test_klb_negative_losses_and_hal3_subtotal_b_consistency(): void
    {
        $ss = new Spreadsheet();
        $klb = $ss->getActiveSheet();
        $klb->setTitle('KLB Stok-Penjualan-Laba Ktr');
        $klb->fromArray([
            ['PERTAMAX : Harga Beli 1 : Rp 11.376,00,- Harga Jual 1 : Rp 12.200,00,-'],
            ['I. PEMBELIAN 1'],
            ['Stok Awal = 2.000,00 ℓ x Rp 11.376,00 -> Rp 22.752.000'],
            ['BBM Datang = 10.000,00 ℓ x Rp 11.376,00 -> Rp 113.760.000'],
            ['Jumlah Pembelian 1 = 12.000,00 ℓ -> Rp 136.512.000'],
            ['II. PENJUALAN 1'],
            ['a. Totalisator Akhir = 20.000,00 ℓ'],
            ['b. Totalisator Awal = 10.000,00 ℓ'],
            ['c. Total Penjualan 1 (a-b) = 10.000,00 ℓ'],
            ['d. Percobaan (Test Pump) = 0,00 ℓ'],
            ['B. Jumlah Penjualan 1 (c-d) = 10.000,00 ℓ x Rp 12.200,00 -> Rp 122.000.000'],
            ['Sisa Stock (A-B) = 2.000,00 ℓ -> Rp 22.752.000'],
            ['Losses / Gain -> Losses (1,000) % = (100,00) ℓ x Rp 11.376,00 -> Rp (1.137.600)'],
            ['III. Sisa Stok Akhir 1 : 90.00 cm = 1.900,00 ℓ -> Rp 21.614.400'],
            ['IV. Sisa Stock DO Di Mees :'],
            ['Stok Awal', '0,00 KL'],
            ['Setor', '10,00 KL'],
            ['Jumlah', '10,00 KL'],
            ['Datang', '10,00 KL'],
            ['Sisa DO', '0,00 KL'],
            ['Total Laba Kotor 1', 'Rp 7.102.400'],
        ]);

        $klt = $ss->createSheet();
        $klt->setTitle('KLT Laba Bersih');
        $klt->fromArray([
            ['1. GAJI OPERATOR', 2000000],
            ['2. GAJI ADMIN', 500000],
            ['5. LISTRIK', 150000],
        ]);

        $modal = $ss->createSheet();
        $modal->setTitle('MODAL');
        $modal->fromArray([
            ['Saldo Awal Modal', 'Rp 60.000.000'],
            ['Uang Di Bank', 'Rp 38.385.600'],
            ['Sisa Stok yang Masih Ada', 'Rp 21.614.400'],
            ['Bunga Bank', 'Rp 10.000'],
            ['Pajak Bank', 'Rp (2.000)'],
            ['Profit Sharing', 'Rp 4.007.160'],
            ['Penambahan / Pengurangan Modal', 'Rp 445.240'],
        ]);

        $summary = BackdateExcelSummaryService::extract($ss, $this->shop, '2026-04');

        // Verify negative parenthesized losses parsed as negative
        $seg = $summary['hal1']['segments'][0];
        $this->assertEqualsWithDelta(-100.0, $seg['losses_gain'], 0.01);
        $this->assertEqualsWithDelta(-1137600.0, $seg['losses_gain_rp'], 1.0);
        // Margin 10000 * (12200 - 11376) + (-1137600) = 8240000 - 1137600 = 7102400
        $this->assertEqualsWithDelta(7102400.0, $summary['hal1']['grand_total_laba_kotor'], 1.0);
        $this->assertEquals(10.0, $summary['hal1']['sisa_do_mees']['datang_kl']);

        // Verify Hal 3 Sub Total B = +bunga - pajak + profit_sharing + penambahan_modal
        $h3 = $summary['hal3'];
        $expectedSubB = 10000 - 2000 + 4007160 + 445240;
        $expectedSubC = 60000000 + $expectedSubB;
        $expectedTotalD = $expectedSubC - 4007160; // 60453240

        $this->assertEqualsWithDelta($expectedSubB, $h3['subtotal_b'], 1.0);
        $this->assertEqualsWithDelta($expectedSubC, $h3['subtotal_c'], 1.0);
        $this->assertEqualsWithDelta($expectedTotalD, $h3['total_saldo_akhir_modal'], 1.0);

        // Sync to MonthlyReport and ensure buildReportData preserves pengeluaran_details breakdown
        $bef = BackdateExcelFile::create([
            'shop_id' => $this->shop->id,
            'bulan_tahun' => '2026-04',
            'original_filename' => 'test_consistency.xlsx',
            'file_path' => 'backdate_excel/test_consistency.xlsx',
            'file_size' => 1024,
            'user_id' => $this->user->id,
            'processing_status' => 'completed',
            'processing_result' => $summary,
        ]);

        $report = MonthlyReportCalculationService::syncFromBackdateExcel($bef, $summary);
        $built = MonthlyReportCalculationService::buildReportData($report);

        $this->assertEquals(2000000.0, $built['pengeluaran_details']['gaji_operator']);
        $this->assertEquals(500000.0, $built['pengeluaran_details']['gaji_admin']);
        $this->assertEquals(150000.0, $built['pengeluaran_details']['listrik']);
        $this->assertEquals(2650000.0, $built['total_biaya']);
    }

    public function test_generate_monthly_report_action_runs_without_column_errors(): void
    {
        CapitalRecap::create([
            'shop_id' => $this->shop->id,
            'bulan' => 5,
            'tahun' => 2026,
            'tahun_ke' => 1,
            'nilai_modal_awal' => 60000000,
            'penambahan_keuntungan' => 500000,
            'posisi_akhir_modal' => 60500000,
            'harga_beli_pertamax' => 11376,
            'konversi_liter' => 5318.21,
        ]);

        $dr = DailyReport::create([
            'shop_id' => $this->shop->id,
            'operator_id' => $this->operator->id,
            'price_id' => $this->price->id,
            'report_date' => '2026-05-01',
            'totalisator_awal' => 10000,
            'totalisator_akhir' => 10500,
            'stik_awal' => 100,
            'stik_akhir' => 76,
            'stok_awal' => 2100,
            'disetorkan' => 6000000,
            'created_at' => '2026-05-01 17:00:00',
        ]);

        $cat = SpendingCategory::firstOrCreate(['nama' => 'Listrik']);
        Spending::create([
            'daily_report_id' => $dr->id,
            'spending_category_id' => $cat->id,
            'shop_id' => $this->shop->id,
            'operator_id' => $this->operator->id,
            'jumlah' => 100000,
            'keterangan' => 'Token Listrik',
            'created_at' => '2026-05-01 17:00:00',
        ]);

        $report = (new GenerateMonthlyReport())->handle($this->shop->id, '2026-05');

        $this->assertEquals('2026-05', $report->bulan_tahun);
        $this->assertEquals(100000.0, $report->grand_totals['total_pengeluaran']);
        $this->assertArrayHasKey('daily_data', $report->data_parsed);

        $built = MonthlyReportCalculationService::buildReportData($report);
        $this->assertEquals(500.0, $built['total_liter_terjual']);
    }
}
