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

    public function test_dashboard_stocks_updates_realtime_by_latest_report_date(): void
    {
        $superAdmin = User::create([
            'name'     => 'Admin Stok Test',
            'email'    => 'admin.stok@pertashop.test',
            'role'     => 'super-admin',
            'password' => Hash::make('password123'),
        ]);
        $corp = Corporation::create(['nama' => 'PT Stok Test', 'alamat' => 'Banyumas']);
        $shop = Shop::create([
            'corporation_id' => $corp->id,
            'nama'           => 'Cabang Stok Test',
            'kode'           => '4P.STOK.01',
            'alamat'         => 'Banyumas',
            'kapasitas'      => 3500,
            'stik_awal'      => 10,
            'skala'          => 20,
        ]);
        $opUser = User::create([
            'name'     => 'Op Stok Test',
            'email'    => 'op.stok@pertashop.test',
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

        // Laporan tanggal 26 Des (terbaru)
        DailyReport::create([
            'shop_id'           => $shop->id,
            'operator_id'       => $operator->id,
            'price_id'          => $price->id,
            'report_date'       => '2026-12-26',
            'totalisator_awal'  => 1000,
            'totalisator_akhir' => 1100,
            'volume_penjualan'  => 100,
            'stok_awal'         => 1500,
            'stik_akhir'        => 70,
            'stok_akhir_aktual' => 1400,
        ]);

        // Muat dashboard pertama kali (mengisi cache)
        $res1 = $this->actingAs($superAdmin)->get(route('dashboard', ['shop_id' => $shop->id]));
        $res1->assertOk();
        $stocks1 = $res1->viewData('initial_dashboard')['stocks'];
        $this->assertEqualsWithDelta(1400.0, (float) $stocks1['datasets'][0]['data'][0], 0.01);

        // Input laporan backdate tanggal 20 Des setelah dashboard di-cache -> tidak boleh menimpa stok tanggal 26 Des
        DailyReport::create([
            'shop_id'           => $shop->id,
            'operator_id'       => $operator->id,
            'price_id'          => $price->id,
            'report_date'       => '2026-12-20',
            'totalisator_awal'  => 800,
            'totalisator_akhir' => 900,
            'volume_penjualan'  => 100,
            'stok_awal'         => 2000,
            'stik_akhir'        => 95,
            'stok_akhir_aktual' => 1900,
        ]);

        // Input laporan baru tanggal 27 Des -> harus langsung tampil real-time meski cache dashboard belum expired
        DailyReport::create([
            'shop_id'           => $shop->id,
            'operator_id'       => $operator->id,
            'price_id'          => $price->id,
            'report_date'       => '2026-12-27',
            'totalisator_awal'  => 1100,
            'totalisator_akhir' => 1300,
            'volume_penjualan'  => 200,
            'stok_awal'         => 1400,
            'stik_akhir'        => 60,
            'stok_akhir_aktual' => 1200,
        ]);

        $res2 = $this->actingAs($superAdmin)->get(route('dashboard', ['shop_id' => $shop->id]));
        $res2->assertOk();
        $stocks2 = $res2->viewData('initial_dashboard')['stocks'];
        $this->assertEqualsWithDelta(1200.0, (float) $stocks2['datasets'][0]['data'][0], 0.01);
    }
}
