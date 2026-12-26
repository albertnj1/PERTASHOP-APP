<?php

namespace Tests\Feature;

use App\Http\Controllers\LabaBersihController;
use App\Http\Controllers\LabaKotorController;
use App\Models\Corporation;
use App\Models\DailyReport;
use App\Models\Operator;
use App\Models\Price;
use App\Models\Shop;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class LabaBersihCalculationTest extends TestCase
{
    use DatabaseTransactions;

    public function test_laba_bersih_does_not_double_count_losses_and_zeros_share_when_negative(): void
    {
        $corp = Corporation::create(['nama' => 'PT Laba Test', 'alamat' => 'Banyumas']);
        $shop = Shop::create([
            'corporation_id' => $corp->id,
            'nama'           => 'Cabang Laba Test',
            'kode'           => '4P.LABA.01',
            'alamat'         => 'Banyumas',
            'kapasitas'      => 3500,
            'stik_awal'      => 20,
            'skala'          => 20,
        ]);

        $opUser = User::create([
            'name'     => 'Operator Laba',
            'email'    => 'op.laba@pertashop.test',
            'role'     => 'operator',
            'password' => Hash::make('password123'),
        ]);
        $operator = Operator::create([
            'user_id' => $opUser->id,
            'shop_id' => $shop->id,
        ]);

        $price = Price::create([
            'shop_id'      => $shop->id,
            'harga_beli'   => 10000,
            'harga_jual'   => 12000,
            'effective_at' => '2026-12-01 00:00:00',
        ]);

        // stok_awal = 400 L (bukan kapasitas 3500 L), penjualan = 100 L, stok_akhir_aktual = 250 L => losses = -50 L
        DailyReport::create([
            'shop_id'           => $shop->id,
            'operator_id'       => $operator->id,
            'price_id'          => $price->id,
            'report_date'       => '2026-12-10',
            'totalisator_awal'  => 1000,
            'totalisator_akhir' => 1100,
            'volume_penjualan'  => 100,
            'test_pump'         => 0,
            'bbm_keluar_lain'   => 0,
            'penerimaan'        => 0,
            'stok_awal'         => 400,
            'stik_akhir'        => 12.5,
            'stok_akhir_aktual' => 250,
            'losses_gain'       => -50,
        ]);

        $summary = LabaKotorController::getSummary((string) $shop->id, '2026-12');
        // Omzet = 100 * 12000 = 1.200.000, HPP = 1.000.000, Losses = -50 * 10000 = -500.000
        // Laba kotor = (1.200.000 - 1.000.000) - 500.000 = -300.000
        $this->assertEqualsWithDelta(-50.0, (float) $summary['total_losses_gain_vol'], 0.01);
        $this->assertEqualsWithDelta(-300000.0, (float) $summary['laba_kotor'], 0.01);

        $labaBersih = LabaBersihController::getLabaBersih((string) $shop->id, '2026-12');
        // Tidak ada double counting beban_losses_rp (-500.000 tidak dipotong dua kali)
        $this->assertEqualsWithDelta(0.0, (float) $labaBersih['total_biaya'], 0.01);
        $this->assertEqualsWithDelta(-300000.0, (float) $labaBersih['laba_bersih'], 0.01);
        // Saat rugi (<= 0), alokasi modal & bagi hasil = 0
        $this->assertEqualsWithDelta(0.0, (float) $labaBersih['alokasi_modal'], 0.01);
        $this->assertEqualsWithDelta(0.0, (float) $labaBersih['laba_bersih_dibagi'], 0.01);
    }
}
