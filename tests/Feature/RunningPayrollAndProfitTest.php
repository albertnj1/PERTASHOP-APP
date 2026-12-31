<?php

namespace Tests\Feature;

use App\Models\Corporation;
use App\Models\DailyReport;
use App\Models\EmployeeLoan;
use App\Models\Investor;
use App\Models\Operator;
use App\Models\OvertimeRequest;
use App\Models\PayrollSystem;
use App\Models\Price;
use App\Models\Shop;
use App\Models\User;
use App\Services\PayrollCalculationService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class RunningPayrollAndProfitTest extends TestCase
{
    use DatabaseTransactions;

    protected User $operatorUser;
    protected User $investorUser;
    protected Shop $shop;
    protected Operator $operator;

    protected function setUp(): void
    {
        parent::setUp();

        $corp = Corporation::create([
            'nama'   => 'PT Running Test',
            'alamat' => 'Banyumas',
        ]);

        $this->shop = Shop::create([
            'corporation_id' => $corp->id,
            'nama'           => 'Kalitapen Running',
            'kode'           => '4P.RUN.01',
            'alamat'         => 'Kalitapen',
        ]);

        $this->operatorUser = User::create([
            'name'     => 'Operator Running',
            'email'    => 'op.running@pertashop.test',
            'role'     => 'operator',
            'password' => Hash::make('password123'),
        ]);

        $this->operator = Operator::create([
            'user_id' => $this->operatorUser->id,
            'shop_id' => $this->shop->id,
            'no_hp'   => '081234567890',
        ]);

        $this->investorUser = User::create([
            'name'     => 'Investor Running',
            'email'    => 'inv.running@pertashop.test',
            'role'     => 'investor',
            'password' => Hash::make('password123'),
        ]);

        $investor = Investor::create([
            'user_id' => $this->investorUser->id,
            'nama'    => 'Investor Running',
        ]);
        $investor->shops()->attach($this->shop->id, ['persentase' => 50, 'nominal' => 100000000]);

        PayrollSystem::create([
            'shop_id'                  => $this->shop->id,
            'nama_sistem'              => 'Sistem Hibrid Running',
            'tipe_skema'               => 'hibrid',
            'ada_gaji_pokok'           => true,
            'nominal_gaji_pokok'       => 2700000, // Des 2026: 31-4 = 27 HK -> 100.000/hr -> 12.500/jam
            'jatah_libur'              => 4,
            'ada_rate_per_liter'       => true,
            'rate_per_liter'           => 200,
            'rate_transport_per_hari'  => 10000,
            'aktif'                    => true,
        ]);

        $price = Price::create([
            'shop_id'      => $this->shop->id,
            'harga_beli'   => 12000,
            'harga_jual'   => 14000,
            'effective_at' => now()->startOfMonth()->format('Y-m-d 00:00:00'),
        ]);

        DailyReport::create([
            'shop_id'                   => $this->shop->id,
            'operator_id'               => $this->operator->id,
            'price_id'                  => $price->id,
            'volume_penjualan_aktual'   => 500,
            'volume_penjualan_teoritis' => 500,
            'rupiah_penjualan'          => 7000000,
            'disetorkan'                => 7000000,
            'setor_tunai'               => 7000000,
            'losses_gain'               => 0,
            'selisih_setoran'           => 0,
            'totalisator_awal'          => 1000,
            'totalisator_akhir'         => 1500,
            'stik_awal'                 => 100,
            'stik_akhir'                => 100,
            'report_date'               => now()->format('Y-m-d'),
            'created_at'                => now(),
        ]);

        OvertimeRequest::create([
            'shop_id'     => $this->shop->id,
            'operator_id' => $this->operator->id,
            'tanggal'     => now()->format('Y-m-d'),
            'jam_lembur'  => 2,
            'jenis'       => 'biasa',
            'sumber'      => 'penugasan_admin',
            'status'      => 'approved',
            'alasan'      => 'Lembur bongkar',
        ]);

        EmployeeLoan::create([
            'operator_id'      => $this->operator->id,
            'shop_id'          => $this->shop->id,
            'tanggal'          => now()->format('Y-m-d'),
            'jumlah'           => 600000,
            'tenor_bulan'      => 6,
            'nominal_angsuran' => 100000,
            'sisa_pokok'       => 600000,
            'angsuran_ke'      => 0,
            'status'           => 'approved',
            'keterangan'       => 'Kasbon test',
        ]);
    }

    public function test_running_payroll_estimator_and_dashboards_show_live_salary_and_profit(): void
    {
        $now = Carbon::now();
        $service = app(PayrollCalculationService::class);
        $running = $service->estimateRunningPayroll($this->shop->id, $now->month, $now->year);

        $this->assertFalse($running['is_final']);
        $opData = $running['operators'][$this->operator->id];
        $this->assertEquals(1, $opData['hari']);
        $this->assertEquals(500.0, $opData['liter']);
        $this->assertEquals(100000.0, $opData['gaji_variable']); // 500 * 200
        $this->assertEquals(10000.0, $opData['uang_transport']); // 1 * 10000
        $this->assertGreaterThan(0.0, $opData['lembur']);
        $this->assertEquals(100000.0, $opData['potongan_kasbon']);
        $this->assertGreaterThan(0.0, $opData['thp']);

        // Operator Dashboard renders live breakdown, and Operator cannot open /investor/dashboard
        $opRes = $this->actingAs($this->operatorUser)->get(route('dashboard'));
        $opRes->assertOk();
        $opRes->assertSee('Gaji Berjalan Bulan Ini');
        $this->actingAs($this->operatorUser)->get(route('investor.dashboard'))->assertStatus(403);

        // Investor Dashboard (/investor/dashboard & /dashboard) renders Gaji Berjalan & Laba Berjalan Perusahaan
        $this->flushSession();
        $invRes = $this->actingAs($this->investorUser)->get(route('investor.dashboard'));
        $invRes->assertOk();
        $invRes->assertSee('Gaji Berjalan');
        $invRes->assertSee('Laba Berjalan Perusahaan');

        $invMainDash = $this->actingAs($this->investorUser)->get(route('dashboard'));
        $invMainDash->assertOk();

        // Investor tidak bisa mengubah lokasi/data Pertashop
        $this->actingAs($this->investorUser)->get(route('shops.edit', $this->shop->id))->assertStatus(403);
    }

    public function test_dynamic_operator_selection_filters_payroll_generate_by_shop(): void
    {
        $now = Carbon::now();
        $superAdmin = User::create([
            'name'     => 'Super Admin Payroll',
            'email'    => 'sa.payroll.' . uniqid() . '@test.local',
            'password' => Hash::make('secret123'),
            'role'     => 'super-admin',
        ]);

        $secondOpUser = User::create([
            'name'     => 'Operator Dua',
            'email'    => 'op2.' . uniqid() . '@test.local',
            'password' => Hash::make('secret123'),
            'role'     => 'operator',
        ]);
        $secondOperator = Operator::create([
            'user_id' => $secondOpUser->id,
            'shop_id' => $this->shop->id,
            'no_hp'   => '08129999999',
        ]);

        // 1. Endpoint operators-by-shop mengembalikan daftar operator cabang dengan status aktif
        $jsonRes = $this->actingAs($superAdmin)->getJson(route('payroll-operator-assignments.operators-by-shop', $this->shop->id));
        $jsonRes->assertOk()
            ->assertJsonFragment(['id' => $this->operator->id, 'is_active' => true, 'status' => 'Aktif'])
            ->assertJsonFragment(['id' => $secondOperator->id, 'is_active' => true, 'status' => 'Aktif']);

        // 2. Hitung gaji hanya untuk operator pertama yang dicentang (operator kedua tidak dicentang)
        $genRes = $this->actingAs($superAdmin)->post(route('payroll.generate'), [
            'shop_id'                     => $this->shop->id,
            'bulan'                       => $now->month,
            'tahun'                       => $now->year,
            'operator_selection_submitted' => '1',
            'operator_ids'                => [$this->operator->id],
            'custom_items'                => [
                [
                    'tipe'        => 'tambahan',
                    'nama_item'   => 'Bonus Rajin',
                    'jumlah'      => 50000,
                    'operator_id' => $this->operator->id,
                ],
            ],
        ]);
        $genRes->assertRedirect();

        $period = \App\Models\PayrollPeriod::where('shop_id', $this->shop->id)
            ->where('bulan', $now->month)
            ->where('tahun', $now->year)
            ->with('details')
            ->firstOrFail();

        $this->assertCount(1, $period->details);
        $this->assertEquals($this->operator->id, $period->details->first()->operator_id);
    }
}
