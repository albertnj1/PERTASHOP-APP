<?php

namespace Tests\Feature;

use App\Models\Corporation;
use App\Models\DailyReport;
use App\Models\Operator;
use App\Models\PayrollPeriod;
use App\Models\PayrollSystem;
use App\Models\Price;
use App\Models\ShiftSchedule;
use App\Models\Shop;
use App\Models\User;
use App\Services\PertashopDailyRecapService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class FlexibleShopShiftAndRateTest extends TestCase
{
    use DatabaseTransactions;

    protected User $superAdmin;
    protected Corporation $corp;

    protected function setUp(): void
    {
        parent::setUp();

        $this->superAdmin = User::create([
            'name'     => 'Super Admin Flexible Test',
            'email'    => 'flexible.admin.test@pertashop.com',
            'role'     => 'super-admin',
            'password' => Hash::make('password123'),
        ]);

        $this->corp = Corporation::create([
            'nama'   => 'PT Flexible Test',
            'alamat' => 'Banyumas',
        ]);
    }

    public function test_super_admin_can_add_and_toggle_shop_shift_mode(): void
    {
        $this->actingAs($this->superAdmin)->get(route('shops.create'))->assertOk();

        $response = $this->actingAs($this->superAdmin)->post(route('shops.store'), [
            'corporation_id'   => $this->corp->id,
            'kode'             => '4P.77777',
            'nama'             => 'Wlahar Wetan Baru',
            'alamat'           => 'Wlahar Wetan',
            'kapasitas'        => 3000,
            'totalisator_awal' => 1000,
            'stik_awal'        => 50,
            'skala'            => 21,
            'modal_awal'       => 300000000,
            'is_shift_based'   => '1',
        ]);

        $response->assertRedirect(route('shops.index'));

        $shop = Shop::where('kode', '4P.77777')->firstOrFail();
        $this->assertTrue($shop->isShiftBased());
        $this->assertEquals(3, $shop->getShiftConfig()['total_shifts']);

        // Ubah kembali ke reguler melalui edit Pertashop
        $this->actingAs($this->superAdmin)->put(route('shops.update', $shop->id), [
            'corporation_id'   => $this->corp->id,
            'kode'             => '4P.77777',
            'nama'             => 'Wlahar Wetan Baru',
            'alamat'           => 'Wlahar Wetan',
            'kapasitas'        => 3000,
            'totalisator_awal' => 1000,
            'stik_awal'        => 50,
            'skala'            => 21,
            'modal_awal'       => 300000000,
            'is_shift_based'   => '0',
        ])->assertRedirect(route('shops.index'));

        $shop->refresh();
        $this->assertFalse($shop->isShiftBased());
    }

    public function test_custom_rate_and_gaji_pokok_murni_override_hardcoded_200_in_recap_params(): void
    {
        $shop = Shop::create([
            'corporation_id' => $this->corp->id,
            'nama'           => 'Cabang Custom Rate Test',
            'kode'           => '4P.88881',
            'alamat'         => 'Banyumas',
        ]);

        $oldSystem = PayrollSystem::create([
            'shop_id'                 => $shop->id,
            'nama_sistem'             => 'Lama 200',
            'tipe_skema'              => 'komisi_murni',
            'rate_per_liter'          => 200,
            'nominal_gaji_pokok'      => null,
            'potongan_per_hari_alpha' => 0,
            'perlakuan_losses_gain'   => 'losses_only',
            'metode_split'            => 'per_hari_penuh',
            'aktif'                   => true,
        ]);

        // Simpan sistem baru dengan tarif 275/L -> sistem lama otomatis nonaktif
        $this->actingAs($this->superAdmin)->post(route('payroll-systems.store'), [
            'shop_id'                 => $shop->id,
            'nama_sistem'             => 'Baru 275',
            'tipe_skema'              => 'komisi_murni',
            'rate_per_liter'          => 275,
            'nominal_gaji_pokok'      => 0,
            'rate_transport_per_hari' => 0,
            'potongan_per_hari_alpha' => 0,
            'metode_potongan_alpha'   => 'nominal_tetap',
            'perlakuan_losses_gain'   => 'losses_only',
            'metode_split'            => 'per_hari_penuh',
            'pakai_shift'             => '1',
            'aktif'                   => '1',
        ])->assertRedirect(route('payroll-systems.index'));

        $oldSystem->refresh();
        $this->assertFalse($oldSystem->aktif);

        $shop->refresh();
        $this->assertTrue($shop->isShiftBased());

        $params = PertashopDailyRecapService::resolveParameters($shop, Carbon::parse('2026-12-01'));
        $this->assertEquals(275.0, $params['komisi_operator_per_liter']);

        // Ubah ke gaji_pokok_murni -> komisi per liter harus 0 (bukan hardcoded 200)
        $active = PayrollSystem::where('shop_id', $shop->id)->where('aktif', true)->firstOrFail();
        $this->actingAs($this->superAdmin)->put(route('payroll-systems.update', $active->id), [
            'shop_id'                 => $shop->id,
            'nama_sistem'             => 'Gaji Pokok Murni',
            'tipe_skema'              => 'gaji_pokok_murni',
            'rate_per_liter'          => 0,
            'nominal_gaji_pokok'      => 1800000,
            'rate_transport_per_hari' => 0,
            'potongan_per_hari_alpha' => 0,
            'metode_potongan_alpha'   => 'nominal_tetap',
            'perlakuan_losses_gain'   => 'losses_only',
            'metode_split'            => 'per_hari_penuh',
            'aktif'                   => '1',
        ])->assertRedirect(route('payroll-systems.index'));

        $paramsPokok = PertashopDailyRecapService::resolveParameters($shop, Carbon::parse('2026-12-01'));
        $this->assertEquals(0.0, $paramsPokok['komisi_operator_per_liter']);
    }

    public function test_payroll_generate_page_allows_switching_to_shift_and_custom_rate(): void
    {
        $shop = Shop::create([
            'corporation_id' => $this->corp->id,
            'nama'           => 'Cabang Fleksibel Generate',
            'kode'           => '4P.88882',
            'alamat'         => 'Banyumas',
            'is_shift_based' => false,
        ]);

        $op1 = Operator::create([
            'user_id' => User::create([
                'name' => 'Op Long Shift', 'email' => 'opls@test.com', 'role' => 'operator', 'password' => Hash::make('12345678'),
            ])->id,
            'shop_id' => $shop->id,
        ]);
        $op2 = Operator::create([
            'user_id' => User::create([
                'name' => 'Op Shift 2', 'email' => 'ops2@test.com', 'role' => 'operator', 'password' => Hash::make('12345678'),
            ])->id,
            'shop_id' => $shop->id,
        ]);

        $price = Price::create([
            'shop_id'      => $shop->id,
            'harga_beli'   => 12000,
            'harga_jual'   => 14000,
            'effective_at' => '2026-01-01 00:00:00',
        ]);

        // 1900 L penjualan pada 2026-12-10
        DailyReport::create([
            'shop_id'                   => $shop->id,
            'operator_id'               => $op1->id,
            'price_id'                  => $price->id,
            'volume_penjualan_aktual'   => 1900,
            'volume_penjualan_teoritis' => 1900,
            'rupiah_penjualan'          => 1900 * 14000,
            'disetorkan'                => 1900 * 14000,
            'losses_gain'               => 0,
            'selisih_setoran'           => 0,
            'totalisator_awal'          => 1000,
            'totalisator_akhir'         => 2900,
            'stik_awal'                 => 50,
            'stik_akhir'                => 50,
            'created_at'                => '2026-12-10 10:00:00',
        ]);

        // Op1 Long Shift (12 jam), Op2 Shift 2 (7 jam) -> total 19 jam
        ShiftSchedule::create([
            'shop_id'     => $shop->id,
            'operator_id' => $op1->id,
            'tanggal'     => '2026-12-10',
            'shift_ke'    => 3,
            'jam_mulai'   => '06:00:00',
            'jam_selesai' => '18:00:00',
            'status'      => 'hadir',
        ]);
        ShiftSchedule::create([
            'shop_id'     => $shop->id,
            'operator_id' => $op2->id,
            'tanggal'     => '2026-12-10',
            'shift_ke'    => 2,
            'jam_mulai'   => '14:00:00',
            'jam_selesai' => '21:00:00',
            'status'      => 'hadir',
        ]);

        // Penugasan lembur 4 jam yang disetujui untuk Op1
        \App\Models\OvertimeRequest::create([
            'shop_id'     => $shop->id,
            'operator_id' => $op1->id,
            'tanggal'     => '2026-12-10',
            'jam_lembur'  => 4,
            'jenis'       => 'biasa',
            'sumber'      => 'penugasan_admin',
            'status'      => 'approved',
            'alasan'      => 'Penugasan long shift',
        ]);

        $this->actingAs($this->superAdmin)->get(route('payroll.index', ['shop_id' => $shop->id]))->assertOk();

        // Generate dengan mengubah ke Hibrid + Shift Proporsional + Tarif 250/L (bukan 200) + Gaji Pokok 1.000.000
        $res = $this->actingAs($this->superAdmin)->post(route('payroll.generate'), [
            'shop_id'            => $shop->id,
            'bulan'              => 12,
            'tahun'              => 2026,
            'pakai_shift'        => '1',
            'tipe_skema'         => 'hibrid',
            'rate_per_liter'     => 250,
            'nominal_gaji_pokok' => 1000000,
            'metode_split'       => 'proporsional_jam_kerja',
        ]);

        $period = PayrollPeriod::where('shop_id', $shop->id)->where('bulan', 12)->where('tahun', 2026)->firstOrFail();
        $res->assertRedirect(route('payroll.show', $period->id));

        $shop->refresh();
        $this->assertTrue($shop->isShiftBased());

        // Des 2026 = 31 hari, jatah_libur = 4 -> HK = 27
        // Rate Harian = 1.000.000 / 27 = 37.037,0370 | Rate Jam = Rate Harian / 8 = 4.629,6296
        $rateHarian = 1000000 / 27;
        $lemburOp1  = 4 * ($rateHarian / 8); // Long Shift 12 jam -> 4 jam lembur

        // Op1: 12/19 * 1900 = 1200 L * Rp 250 = Rp 300.000 + Gaji Pokok 1 hari + Lembur 4 jam
        $d1 = $period->details()->where('operator_id', $op1->id)->firstOrFail();
        $this->assertEquals(1200.0, (float) $d1->liter_bagian);
        $this->assertEquals(300000.0, (float) $d1->gaji_variable);
        $this->assertEqualsWithDelta($rateHarian, (float) $d1->gaji_pokok, 0.01);
        $this->assertEqualsWithDelta($lemburOp1, (float) $d1->lembur, 0.01);
        $this->assertEqualsWithDelta(300000.0 + $rateHarian + $lemburOp1, (float) $d1->take_home_pay, 0.01);

        // Op2: 7/19 * 1900 = 700 L * Rp 250 = Rp 175.000 + Gaji Pokok 1 hari (Shift 2 = 7 jam, tetap 1x Rate Harian, lembur 0)
        $d2 = $period->details()->where('operator_id', $op2->id)->firstOrFail();
        $this->assertEquals(700.0, (float) $d2->liter_bagian);
        $this->assertEquals(175000.0, (float) $d2->gaji_variable);
        $this->assertEqualsWithDelta($rateHarian, (float) $d2->gaji_pokok, 0.01);
        $this->assertEquals(0.0, (float) $d2->lembur);
        $this->assertEqualsWithDelta(175000.0 + $rateHarian, (float) $d2->take_home_pay, 0.01);
    }
}
