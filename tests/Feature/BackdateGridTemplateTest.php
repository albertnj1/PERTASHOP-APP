<?php

namespace Tests\Feature;

use App\Models\BackdateExcelFile;
use App\Models\Corporation;
use App\Models\DailyReport;
use App\Models\Investor;
use App\Models\PayrollSystem;
use App\Models\Price;
use App\Models\Shop;
use App\Models\User;
use App\Services\BackdateGridTemplateService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class BackdateGridTemplateTest extends TestCase
{
    use DatabaseTransactions;

    protected Corporation $corp;
    protected Shop $shop;
    protected Shop $otherShop;
    protected User $superAdmin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->corp = Corporation::create(['nama' => 'PT Serayu Test Grid', 'alamat' => 'Banyumas']);
        $this->shop = Shop::create([
            'corporation_id' => $this->corp->id,
            'nama' => 'Kalibenda Grid Test',
            'kode' => '4P.53134T',
            'alamat' => 'Ajibarang',
            'skala' => 21.0,
            'stik_awal' => 109.4,
            'totalisator_awal' => 569739.67,
            'modal_awal' => 64072589,
            'is_shift_based' => false,
        ]);

        $this->otherShop = Shop::create([
            'corporation_id' => $this->corp->id,
            'nama' => 'Gumelar Grid Test',
            'kode' => '4P.53122T',
            'alamat' => 'Gumelar',
            'skala' => 21.49,
            'stik_awal' => 50,
            'totalisator_awal' => 10000,
            'modal_awal' => 50000000,
            'is_shift_based' => true,
        ]);

        $this->superAdmin = User::create([
            'name' => 'Super Admin Grid',
            'email' => 'grid.superadmin@example.test',
            'role' => 'super-admin',
            'password' => Hash::make('secret123'),
        ]);

        Price::create([
            'shop_id' => $this->shop->id,
            'harga_beli' => 11376.293,
            'harga_jual' => 12200,
            'status' => true,
            'effective_at' => '2026-03-01 00:00:00',
        ]);

        PayrollSystem::create([
            'shop_id' => $this->shop->id,
            'nama_sistem' => 'Komisi 200',
            'tipe_skema' => 'komisi_murni',
            'rate_per_liter' => 200,
            'perlakuan_losses_gain' => 'losses_only',
            'aktif' => true,
        ]);

        $investors = [
            ['nama' => 'Koko Aribowo', 'persentase' => 65],
            ['nama' => 'Victor Edward Asrikin', 'persentase' => 15],
            ['nama' => 'PT.SAM', 'persentase' => 10],
            ['nama' => 'Sugiyanto Kosim', 'persentase' => 5],
            ['nama' => 'Kaswari', 'persentase' => 5],
        ];
        foreach ($investors as $idx => $inv) {
            $u = User::create([
                'name' => $inv['nama'],
                'email' => "inv.grid.{$idx}@example.test",
                'role' => 'investor',
                'password' => Hash::make('secret123'),
            ]);
            $investor = Investor::create([
                'user_id' => $u->id,
                'nama' => $inv['nama'],
                'telepon' => '081200000' . $idx,
                'alamat' => 'Banyumas',
            ]);
            $this->shop->investors()->attach($investor->id, [
                'persentase' => $inv['persentase'],
                'nominal' => 0,
            ]);
        }
    }

    public function test_grid_calculation_matches_kalibenda_maret_2026_excel_parity(): void
    {
        $payload = [
            'bulan_tahun' => '2026-03',
            'skala' => 21.0,
            'opening' => [
                'totalisator_awal' => 569739.67,
                'stok_awal' => 2297.40,
                'harga_beli_stok_awal' => 10875.216,
                'saldo_awal_modal' => 64072589,
                'sisa_do_awal_kl' => 0,
                'belum_disetor_awal' => 0,
            ],
            'price_segments_input' => [
                ['mulai_tanggal' => '2026-03-01', 'harga_beli' => 11376.293, 'harga_jual' => 12200],
            ],
            'rows' => [
                [
                    'tanggal' => '2026-03-01',
                    'shift_ke' => 1,
                    'operator' => 'Op 1',
                    'totalisator_akhir' => 580850.91,
                    'test_pump' => 61.0,
                    'keluar_lain' => 0,
                    'pembelian_do' => 12000,
                    'bbm_datang' => 11000,
                    'stik_akhir_cm' => 98.20,
                    'ongkos_bongkar' => 70000,
                    'biaya_tf' => 0,
                    'atk' => 20000,
                    'listrik' => 55000,
                    'air' => 0,
                    'internet' => 110000,
                    'cashback' => 240000,
                    'lain_lain' => 945000,
                    'ket_pengeluaran' => 'Operasional Maret',
                    'hutang_bakulan' => 0,
                    'setor_tunai' => 107105500,
                    'piutang' => 0,
                    'setor_qris' => 20155000,
                    'setor_transfer' => 0,
                ],
            ],
            'monthly' => [
                'gaji_operator_mode' => 'manual',
                'gaji_operator_manual' => 2168050,
                'thr_operator' => 800000,
                'gaji_admin' => 500000,
                'alokasi_modal_persen' => 10,
                'bunga_bank' => 1890,
                'pajak_bank' => 40878,
                'kas_kecil' => 0,
                'piutang_akhir' => 0,
                'real_uang_bank' => 0,
            ],
        ];

        $result = BackdateGridTemplateService::calculateFromGrid($payload, $this->shop);
        $s = $result['summary'];
        $ps = $result['profit_sharing'];
        $mk = $result['modal_kerja'];

        $this->assertEquals('standalone_v1', $result['engine']);
        $this->assertEquals('grid_template', $result['source_type']);
        $this->assertEqualsWithDelta(11050.24, $s['total_penjualan_liter'], 0.01);
        $this->assertEqualsWithDelta(134812928, $s['total_omset_rp'], 2);
        $this->assertEqualsWithDelta(-184.96, $s['total_losses_gain_liter'], 0.02);
        $this->assertEqualsWithDelta(8149175, $s['total_laba_kotor_rp'], 5);
        $this->assertEquals(4908050, $s['total_biaya_operasional_rp']);
        $this->assertEqualsWithDelta(3241125, $s['laba_operasional_bersih_rp'], 5);
        $this->assertEqualsWithDelta(324113, $ps['alokasi_modal_rp'], 2);
        $this->assertEqualsWithDelta(2917012, $ps['saldo_laba_dibagi_rp'], 5);
        $this->assertCount(5, $ps['investors']);
        $this->assertEqualsWithDelta(64357714, $mk['saldo_akhir_modal_rp'], 5);
        $this->assertEqualsWithDelta(1.0, $mk['sisa_do_maos_kl'], 0.01);
    }

    public function test_save_grid_auto_chains_next_month_and_never_touches_daily_reports(): void
    {
        $dailyCountBefore = DailyReport::count();

        $saveResponse = $this->actingAs($this->superAdmin)
            ->postJson(route('backdate-excel-files.save-grid'), [
                'shop_id' => $this->shop->id,
                'bulan_tahun' => '2026-03',
                'skala' => 21.0,
                'opening' => [
                    'totalisator_awal' => 569739.67,
                    'stok_awal' => 2297.40,
                    'harga_beli_stok_awal' => 10875.216,
                    'saldo_awal_modal' => 64072589,
                    'sisa_do_awal_kl' => 0,
                    'belum_disetor_awal' => 0,
                ],
                'price_segments_input' => [
                    ['mulai_tanggal' => '2026-03-01', 'harga_beli' => 11376.293, 'harga_jual' => 12200],
                ],
                'rows' => [
                    [
                        'tanggal' => '2026-03-31',
                        'shift_ke' => 1,
                        'totalisator_akhir' => 580850.91,
                        'test_pump' => 61,
                        'pembelian_do' => 12000,
                        'bbm_datang' => 11000,
                        'stik_akhir_cm' => 98.2,
                        'lain_lain' => 1440000,
                        'setor_tunai' => 127260500,
                    ],
                ],
                'monthly' => [
                    'gaji_operator_mode' => 'manual',
                    'gaji_operator_manual' => 2168050,
                    'thr_operator' => 800000,
                    'gaji_admin' => 500000,
                    'alokasi_modal_persen' => 10,
                    'bunga_bank' => 1890,
                    'pajak_bank' => 40878,
                ],
            ]);

        $saveResponse->assertOk()->assertJson(['status' => 'ok']);
        $fileId = $saveResponse->json('id');
        $this->assertEquals($dailyCountBefore, DailyReport::count());

        // Show page renders Profit Sharing & Modal Kerja
        $this->actingAs($this->superAdmin)
            ->get(route('backdate-excel-files.show', $fileId))
            ->assertOk()
            ->assertSee('Pembagian Laba Bersih')
            ->assertSee('Posisi Akhir Modal Kerja')
            ->assertSee('Edit di Grid');

        // Next month auto-chains opening balances from March archive
        $ctxResponse = $this->actingAs($this->superAdmin)
            ->getJson(route('backdate-excel-files.template-context', [
                'shop_id' => $this->shop->id,
                'bulan_tahun' => '2026-04',
            ]));

        $ctxResponse->assertOk();
        $this->assertEquals('2026-03', $ctxResponse->json('previous_archive.bulan_tahun'));
        $this->assertEqualsWithDelta(580850.91, $ctxResponse->json('opening.totalisator_awal'), 0.01);
        $this->assertEqualsWithDelta(2062.20, $ctxResponse->json('opening.stok_awal'), 0.05);
        $this->assertEqualsWithDelta(1.0, $ctxResponse->json('opening.sisa_do_awal_kl'), 0.01);
        $this->assertEqualsWithDelta(64357714, $ctxResponse->json('opening.saldo_awal_modal'), 10);
    }

    public function test_download_and_import_template_xlsx_roundtrip(): void
    {
        $context = BackdateGridTemplateService::getTemplateContext($this->shop, '2026-03');
        $spreadsheet = BackdateGridTemplateService::generateTemplateSpreadsheet($this->shop, '2026-03', $context);
        $sheetInput = $spreadsheet->getSheetByName('INPUT BACKDATE');
        $sheetInput->setCellValue('E6', 570100.5);
        $sheetInput->setCellValue('F6', 5);
        $sheetInput->setCellValue('I6', 1000);
        $sheetInput->setCellValue('J6', 102.5);

        $tmpPath = tempnam(sys_get_temp_dir(), 'tpl_') . '.xlsx';
        (new Xlsx($spreadsheet))->save($tmpPath);

        $uploaded = new UploadedFile($tmpPath, 'template_test.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);

        $response = $this->actingAs($this->superAdmin)
            ->post(route('backdate-excel-files.import-template'), [
                'shop_id' => $this->shop->id,
                'bulan_tahun' => '2026-03',
                'template_file' => $uploaded,
            ], ['Accept' => 'application/json']);

        @unlink($tmpPath);

        $response->assertOk()->assertJson(['status' => 'ok']);
        $rows = $response->json('grid_input.rows');
        $this->assertNotEmpty($rows);
        $this->assertEquals(570100.5, $rows[0]['totalisator_akhir']);
        $this->assertEquals(5, $rows[0]['test_pump']);
        $this->assertEquals(1000, $rows[0]['bbm_datang']);
        $this->assertEquals(102.5, $rows[0]['stik_akhir_cm']);
    }

    public function test_archive_data_scopes_investor_and_five_pages_render_mode_switch(): void
    {
        BackdateExcelFile::create([
            'shop_id' => $this->shop->id,
            'bulan_tahun' => '2026-03',
            'original_filename' => 'Grid_Kalibenda_2026-03.xlsx',
            'file_path' => 'grid_template',
            'file_size' => 100,
            'processing_result' => BackdateGridTemplateService::calculateFromGrid([
                'bulan_tahun' => '2026-03',
                'skala' => 21,
                'opening' => ['totalisator_awal' => 1000, 'stok_awal' => 500, 'harga_beli_stok_awal' => 11000, 'saldo_awal_modal' => 50000000],
                'price_segments_input' => [['mulai_tanggal' => '2026-03-01', 'harga_beli' => 11000, 'harga_jual' => 12200]],
                'rows' => [['tanggal' => '2026-03-01', 'shift_ke' => 1, 'totalisator_akhir' => 1100, 'stik_akhir_cm' => 19]],
                'monthly' => ['gaji_operator_mode' => 'auto', 'alokasi_modal_persen' => 10],
            ], $this->shop),
        ]);

        BackdateExcelFile::create([
            'shop_id' => $this->otherShop->id,
            'bulan_tahun' => '2026-03',
            'original_filename' => 'Grid_Gumelar_2026-03.xlsx',
            'file_path' => 'grid_template',
            'file_size' => 100,
            'processing_result' => ['engine' => 'standalone_v1', 'source_type' => 'grid_template', 'summary' => []],
        ]);

        // Investor belonging only to $this->shop should not see $this->otherShop
        $investorUser = User::where('email', 'inv.grid.0@example.test')->firstOrFail();
        $invRes = $this->actingAs($investorUser)
            ->getJson(route('backdate-excel-files.archive-data'));

        $invRes->assertOk();
        $shopIds = collect($invRes->json('items'))->pluck('shop_id')->unique()->all();
        $this->assertContains($this->shop->id, $shopIds);
        $this->assertNotContains($this->otherShop->id, $shopIds);
    }

    public function test_five_financial_pages_render_mode_switch(): void
    {
        foreach (['monthly-reports.index', 'laba-kotor.index', 'laba-bersih.index', 'modal.index', 'profit-sharing.index'] as $routeName) {
            $res = $this->actingAs($this->superAdmin)->get(route($routeName));
            $this->assertEquals(200, $res->getStatusCode(), "Route {$routeName} returned {$res->getStatusCode()} (Location: " . $res->headers->get('Location') . ')');
            $res->assertSee('Operasional Web')->assertSee('Arsip Backdate');
        }
    }

    public function test_arithmetic_formula_transfer_air_and_four_sheet_excel_export(): void
    {
        $payload = [
            'bulan_tahun' => '2026-06',
            'skala' => 21.0,
            'opening' => [
                'totalisator_awal' => 558103.33,
                'stok_awal' => 1751.40,
                'harga_beli_stok_awal' => 11376.293,
                'saldo_awal_modal' => 60000000,
                'sisa_do_awal_kl' => 0,
                'belum_disetor_awal' => 0,
            ],
            'price_segments_input' => [
                ['start_date' => '2026-06-01', 'harga_beli' => 11376.293, 'harga_jual' => 12200],
            ],
            'rows' => [
                [
                    'tanggal' => '2026-06-01',
                    'shift_ke' => 1,
                    'totalisator_akhir' => 558754.62,
                    'stik_akhir_cm' => 51.9,
                    'air' => 50000,
                    'cashback' => '=65.57*200+30*200',
                    'setor_tunai' => 5000000,
                    'setor_transfer' => 1137000,
                    'setor_qris' => 500000,
                ],
            ],
            'monthly' => [
                'gaji_operator_mode' => 'auto',
                'gaji_admin' => 500000,
                'alokasi_modal_persen' => 10,
                'saldo_laba_belum_dibagi_lalu' => 100000,
            ],
        ];

        $result = BackdateGridTemplateService::calculateFromGrid($payload, $this->shop);
        $s = $result['summary'];

        $this->assertEqualsWithDelta(19114, $s['pengeluaran_harian_rincian']['cashback'], 1);
        $this->assertEquals(50000, $s['pengeluaran_harian_rincian']['air']);
        $this->assertEquals(1137000, $s['total_setor_transfer_rp']);
        $this->assertEquals(6637000, $s['total_disetorkan_rp']);
        $this->assertEquals(100000, $result['profit_sharing']['saldo_laba_belum_dibagi_lalu_rp']);

        $exportPath = \App\Services\BackdateExcelExportService::generate($result, $this->shop, '2026-06');
        $this->assertFileExists($exportPath);

        $ss = \PhpOffice\PhpSpreadsheet\IOFactory::load($exportPath);
        $sheetNames = $ss->getSheetNames();
        $ss->disconnectWorksheets();
        @unlink($exportPath);

        $this->assertContains('Ringkasan & Segmen', $sheetNames);
        $this->assertContains('Audit Harian', $sheetNames);
        $this->assertContains('Laba Bersih', $sheetNames);
        $this->assertContains('MODAL', $sheetNames);
    }

    public function test_import_real_pertashop_workbook_into_grid_input(): void
    {
        $sampleFile = storage_path('app/public/monthly_reports/1783185321_06. Sales Report Kalibenda 01 - 30 Juni 2026.xlsx');
        if (!file_exists($sampleFile)) {
            $this->markTestSkipped('Sample Kalibenda Excel file not found in local storage.');
        }

        $tmpCopy = tempnam(sys_get_temp_dir(), 'klb_imp_') . '.xlsx';
        copy($sampleFile, $tmpCopy);
        $uploaded = new UploadedFile($tmpCopy, '06. Sales Report Kalibenda 01 - 30 Juni 2026.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);

        $res = $this->actingAs($this->superAdmin)
            ->post(route('backdate-excel-files.import-template'), [
                'shop_id' => $this->shop->id,
                'bulan_tahun' => '2026-06',
                'template_file' => $uploaded,
            ], ['Accept' => 'application/json']);

        @unlink($tmpCopy);

        $res->assertOk()->assertJson(['status' => 'ok']);
        $this->assertGreaterThanOrEqual(25, $res->json('row_count'));
        $this->assertNotEmpty($res->json('grid_input.price_segments_input'));
    }

    public function test_investor_can_only_view_four_read_only_sheets_and_cannot_edit(): void
    {
        $file = BackdateExcelFile::create([
            'shop_id' => $this->shop->id,
            'bulan_tahun' => '2026-03',
            'original_filename' => 'Grid_Kalibenda_2026-03.xlsx',
            'file_path' => 'grid_template',
            'file_size' => 100,
            'processing_result' => BackdateGridTemplateService::calculateFromGrid([
                'bulan_tahun' => '2026-03',
                'skala' => 21,
                'opening' => ['totalisator_awal' => 1000, 'stok_awal' => 500, 'harga_beli_stok_awal' => 11000, 'saldo_awal_modal' => 50000000],
                'price_segments_input' => [['mulai_tanggal' => '2026-03-01', 'harga_beli' => 11000, 'harga_jual' => 12200]],
                'rows' => [['tanggal' => '2026-03-01', 'shift_ke' => 1, 'totalisator_akhir' => 1100, 'stik_akhir_cm' => 19]],
                'monthly' => ['gaji_operator_mode' => 'auto', 'alokasi_modal_persen' => 10],
            ], $this->shop),
        ]);

        $investorUser = User::where('email', 'inv.grid.0@example.test')->firstOrFail();

        $showRes = $this->actingAs($investorUser)->get(route('backdate-excel-files.show', $file->id));
        $showRes->assertOk()
            ->assertSee('1. Sheet Rekap Harian')
            ->assertSee('2. Stok &amp; Laba Kotor', false)
            ->assertSee('3. Laba Bersih &amp; Bagi Hasil', false)
            ->assertSee('4. Posisi Modal Kerja')
            ->assertDontSee('Edit di Grid')
            ->assertDontSee('Hitung Ulang');

        $this->actingAs($investorUser)->get(route('backdate-excel-files.index'))->assertStatus(403);
        $this->actingAs($investorUser)->postJson(route('backdate-excel-files.save-grid'), [])->assertStatus(403);

        // Investor Dashboard includes the 4-sheet read-only viewer & month selector
        $this->actingAs($investorUser)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('investor-backdate-viewer');

        $this->actingAs($investorUser)->get(route('investor.dashboard'))
            ->assertOk()
            ->assertSee('investor-backdate-viewer');

        // Investor report endpoint returns 4-sheet HTML + available periods for their shop
        $repRes = $this->actingAs($investorUser)->getJson(route('backdate-excel-files.investor-report', [
            'shop_id' => $this->shop->id,
            'bulan_tahun' => '2026-03',
        ]));
        $repRes->assertOk()->assertJson(['found' => true, 'selected_period' => '2026-03']);
        $this->assertStringContainsString('1. Sheet Rekap Harian', (string) $repRes->json('html'));
        $this->assertStringContainsString('2. Stok &amp; Laba Kotor', (string) $repRes->json('html'));
        $this->assertStringContainsString('3. Laba Bersih &amp; Bagi Hasil', (string) $repRes->json('html'));
        $this->assertStringContainsString('4. Posisi Modal Kerja', (string) $repRes->json('html'));

        // Investor cannot query another shop's backdate report
        $otherRes = $this->actingAs($investorUser)->getJson(route('backdate-excel-files.investor-report', [
            'shop_id' => $this->otherShop->id,
        ]));
        $otherRes->assertOk()->assertJson(['found' => false]);
    }
}
