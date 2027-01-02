<?php

namespace Tests\Feature;

use App\Models\Corporation;
use App\Models\Shop;
use App\Services\BackdateGridTemplateService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class TotalisatorThreeDecimalTest extends TestCase
{
    use DatabaseTransactions;

    public function test_backdate_grid_preserves_three_decimal_totalisator_and_carry_over(): void
    {
        $corp = Corporation::create([
            'nama' => 'PT Tiga Desimal',
            'email' => '3dec@test.local',
            'telepon' => '08123456789',
            'alamat' => 'Banyumas',
        ]);

        $shop = Shop::create([
            'corporation_id' => $corp->id,
            'nama' => 'Kemutug Lor',
            'kode' => '4P.53143',
            'alamat' => 'Baturraden',
            'modal_awal' => 50000000,
            'kapasitas' => 3500,
            'stik_awal' => 100,
            'totalisator_awal' => 256745.345,
            'skala' => 21,
            'is_active' => true,
        ]);
        $shop->setRelation('investors', collect());
        $shop->setRelation('payrollSystems', collect());

        $result = BackdateGridTemplateService::calculateFromGrid([
            'bulan_tahun' => '2026-12',
            'skala' => 21,
            'opening' => [
                'totalisator_awal' => 256745.345,
                'stok_awal' => 2000,
                'harga_beli_stok_awal' => 15000,
                'saldo_awal_modal' => 50000000,
                'sisa_do_awal_kl' => 0,
                'belum_disetor_awal' => 0,
            ],
            'price_segments_input' => [
                [
                    'start_date' => '2026-12-01',
                    'harga_beli' => 15000,
                    'harga_jual' => 16000,
                ],
            ],
            'rows' => [
                [
                    'tanggal' => '2026-12-01',
                    'shift_ke' => 1,
                    'totalisator_awal' => 256745.345,
                    'totalisator_akhir' => 256900.000,
                    'test_pump' => 0,
                    'bbm_keluar_lain' => 0,
                    'pembelian_do' => 0,
                    'bbm_datang' => 0,
                    'stik_akhir_cm' => 0,
                ],
                [
                    'tanggal' => '2026-12-02',
                    'shift_ke' => 1,
                    'totalisator_awal' => 0, // Auto carry-over dari totalisator_akhir 2026-12-01
                    'totalisator_akhir' => 257100.123,
                    'test_pump' => 0,
                    'bbm_keluar_lain' => 0,
                    'pembelian_do' => 0,
                    'bbm_datang' => 0,
                    'stik_akhir_cm' => 0,
                ],
            ],
        ], $shop);

        $rows = $result['daily_rows'] ?? [];
        $this->assertCount(2, $rows);

        $this->assertEquals(256745.345, $rows[0]['totalisator_awal']);
        $this->assertEquals(256900.000, $rows[0]['totalisator_akhir']);
        $this->assertEquals(154.655, $rows[0]['penjualan_liter']);

        $this->assertEquals(256900.000, $rows[1]['totalisator_awal']);
        $this->assertEquals(257100.123, $rows[1]['totalisator_akhir']);
        $this->assertEquals(200.123, $rows[1]['penjualan_liter']);
    }
}
