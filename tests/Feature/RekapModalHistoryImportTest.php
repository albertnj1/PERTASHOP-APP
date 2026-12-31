<?php

namespace Tests\Feature;

use App\Models\CapitalRecap;
use App\Models\Corporation;
use App\Models\Shop;
use App\Models\User;
use App\Services\BackdateGridTemplateService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class RekapModalHistoryImportTest extends TestCase
{
    use DatabaseTransactions;

    private function createTestShop(): Shop
    {
        $corp = Corporation::create([
            'nama' => 'PT Test Corp',
            'email' => 'corp@test.local',
            'telepon' => '08123456789',
            'alamat' => 'Banyumas',
        ]);

        return Shop::create([
            'corporation_id' => $corp->id,
            'nama' => 'Kemutug Lor',
            'kode' => '4P.53143',
            'alamat' => 'Baturraden',
            'modal_awal' => 50000000,
            'kapasitas' => 3500,
            'stik_awal' => 100,
            'totalisator_awal' => 0,
            'skala' => 21,
            'is_active' => true,
        ]);
    }

    private function createRekapModalXlsx(array $rows): UploadedFile
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Rekap Modal');

        $headers = [
            'No',
            'Thn Ke-',
            'Bulan',
            'Nilai Modal Awal',
            'Penyusutan Karena Rugi',
            'Penyusutan Karena Pajak & Biaya Bank',
            'Penambahan dari Alokasi Keuntungan',
            'Penambahan dari Bunga Bank',
            'Nilai Penambahan / Penyusutan Modal',
            'Akumulasi Penambahan / Penyusutan Modal',
            'Posisi Akhir Modal',
            'Harga Beli Pertamax',
            'Konversi Jumlah Modal Ke Liter',
        ];
        $sheet->fromArray($headers, null, 'A2');

        $rowNum = 3;
        foreach ($rows as $r) {
            $sheet->fromArray($r, null, 'A' . $rowNum);
            $rowNum++;
        }

        $tmpPath = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'rekap_modal_test_' . uniqid() . '.xlsx';
        (new Xlsx($spreadsheet))->save($tmpPath);

        return new UploadedFile(
            $tmpPath,
            'rekap_modal_2021_2026.xlsx',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            null,
            true
        );
    }

    public function test_super_admin_can_import_historical_rekap_modal_and_relay_to_system_auto(): void
    {
        $shop = $this->createTestShop();
        $superAdmin = User::factory()->create(['role' => 'super-admin', 'is_active' => true]);

        $file = $this->createRekapModalXlsx([
            [1, 1, 'November 2026', 50000000, 0, -50000, 2500000, 100000, 2550000, 12550000, 52550000, 15000, 3503.33],
        ]);

        $response = $this->actingAs($superAdmin)->post(route('modal.import-history'), [
            'shop_id' => $shop->id,
            'excel_file' => $file,
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $histRow = CapitalRecap::where('shop_id', $shop->id)
            ->where('tahun', 2026)
            ->where('bulan', 11)
            ->first();

        $this->assertNotNull($histRow);
        $this->assertSame('historical_import', $histRow->source);
        $this->assertEquals(52550000.0, (float) $histRow->posisi_akhir_modal);

        // Buat baris baru Desember 2026 sebagai system_auto; recalculateForShop harus mewarisi 52.550.000
        // dan TIDAK menimpa baris historical_import November 2026.
        $decRow = CapitalRecap::create([
            'shop_id' => $shop->id,
            'tahun' => 2026,
            'bulan' => 12,
            'tahun_ke' => 1,
            'nilai_modal_awal' => 0,
            'penyusutan_rugi' => 0,
            'penyusutan_pajak_bank' => -20000,
            'penambahan_keuntungan' => 1020000,
            'penambahan_bunga_bank' => 0,
            'harga_beli_pertamax' => 15000,
            'source' => 'system_auto',
        ]);

        $histRow->refresh();
        $decRow->refresh();

        $this->assertSame('historical_import', $histRow->source);
        $this->assertEquals(52550000.0, (float) $histRow->posisi_akhir_modal);
        $this->assertEquals(52550000.0, (float) $decRow->nilai_modal_awal);
        $this->assertEquals(53550000.0, (float) $decRow->posisi_akhir_modal);

        // Estafet helper untuk Desember 2026 harus mengambil 52.550.000 dari baris historical_import November 2026
        $this->assertEquals(52550000.0, (float) CapitalRecap::getPreviousEndingModal($shop->id, 2026, 12));

        // Re-import November 2026 dengan angka terbaru: hanya historical_import yang ter-upsert, system_auto tetap aman
        $file2 = $this->createRekapModalXlsx([
            [1, 1, 'November 2026', 50000000, 0, -50000, 3000000, 100000, 3050000, 13050000, 53050000, 15000, 3536.67],
            [2, 1, 'Desember 2026', 53050000, 0, 0, 0, 0, 0, 0, 999999999, 15000, 0],
        ]);

        $this->actingAs($superAdmin)->post(route('modal.import-history'), [
            'shop_id' => $shop->id,
            'excel_file' => $file2,
        ])->assertSessionHas('success');

        $histRow->refresh();
        $decRow->refresh();

        $this->assertEquals(53050000.0, (float) $histRow->posisi_akhir_modal);
        $this->assertSame('system_auto', $decRow->source);
        $this->assertEquals(53050000.0, (float) $decRow->nilai_modal_awal);
        $this->assertEquals(54050000.0, (float) $decRow->posisi_akhir_modal);
    }

    public function test_operator_cannot_import_rekap_modal_history(): void
    {
        $shop = $this->createTestShop();
        $operator = User::factory()->create(['role' => 'operator', 'is_active' => true]);
        $file = $this->createRekapModalXlsx([
            [1, 1, 'November 2026', 500000000, 0, 0, 0, 0, 0, 0, 500000000, 15000, 33333.33],
        ]);

        $this->actingAs($operator)->post(route('modal.import-history'), [
            'shop_id' => $shop->id,
            'excel_file' => $file,
        ])->assertStatus(403);
    }
}
