<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Corporation;
use App\Models\DailyReport;
use App\Models\Operator;
use App\Models\PayrollDetail;
use App\Models\PayrollPeriod;
use App\Models\PayrollSystem;
use App\Models\Price;
use App\Models\ShiftSchedule;
use App\Models\Shop;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class EarlyWarningAndOperatorSelfServiceTest extends TestCase
{
    use DatabaseTransactions;

    private function asUser(User $user): self
    {
        $this->flushSession();
        return $this->actingAs($user);
    }

    public function test_early_warning_shows_all_branches_for_superadmin_and_only_managed_branch_for_admin(): void
    {
        $corp = Corporation::create([
            'nama' => 'PT Early Warning Corp',
            'email' => 'ew@test.local',
            'telepon' => '081234567890',
            'alamat' => 'Banyumas',
        ]);

        // skala = 10 -> stok_akhir_aktual = stik_akhir * 10
        $shopA = Shop::create([
            'corporation_id' => $corp->id,
            'nama' => 'Cabang EW Alpha',
            'kode' => '4P.EW.01',
            'alamat' => 'Alamat Alpha',
            'modal_awal' => 50000000,
            'kapasitas' => 3500,
            'stik_awal' => 100,
            'totalisator_awal' => 1000.000,
            'skala' => 10,
            'is_active' => true,
        ]);

        $shopB = Shop::create([
            'corporation_id' => $corp->id,
            'nama' => 'Cabang EW Beta',
            'kode' => '4P.EW.02',
            'alamat' => 'Alamat Beta',
            'modal_awal' => 50000000,
            'kapasitas' => 3500,
            'stik_awal' => 200,
            'totalisator_awal' => 2000.000,
            'skala' => 10,
            'is_active' => true,
        ]);

        $superAdmin = User::create([
            'name' => 'Super Admin EW',
            'email' => 'superadmin.ew@test.local',
            'role' => 'super-admin',
            'password' => Hash::make('password123'),
            'is_active' => true,
        ]);

        $adminAUser = User::create([
            'name' => 'Admin EW Alpha',
            'email' => 'admin.ew.a@test.local',
            'role' => 'admin',
            'password' => Hash::make('password123'),
            'is_active' => true,
        ]);
        Admin::create(['user_id' => $adminAUser->id, 'shop_id' => $shopA->id]);

        $opAUser = User::create([
            'name' => 'Op EW Alpha',
            'email' => 'op.ew.a@test.local',
            'role' => 'operator',
            'password' => Hash::make('password123'),
            'is_active' => true,
        ]);
        $opA = Operator::create(['user_id' => $opAUser->id, 'shop_id' => $shopA->id, 'status' => 'aktif']);

        $opBUser = User::create([
            'name' => 'Op EW Beta',
            'email' => 'op.ew.b@test.local',
            'role' => 'operator',
            'password' => Hash::make('password123'),
            'is_active' => true,
        ]);
        $opB = Operator::create(['user_id' => $opBUser->id, 'shop_id' => $shopB->id, 'status' => 'aktif']);

        $priceA = Price::create([
            'shop_id' => $shopA->id,
            'harga_beli' => 12000,
            'harga_jual' => 13000,
            'created_at' => now()->subDays(10),
        ]);
        $priceB = Price::create([
            'shop_id' => $shopB->id,
            'harga_beli' => 12000,
            'harga_jual' => 13000,
            'created_at' => now()->subDays(10),
        ]);

        // Shop A: stok_awal = 100 * 10 = 1000 L, penjualan = 500 L (1500 - 1000) -> teoritis = 500 L
        // stik_akhir = 48 -> aktual = 480 L -> losses_gain = -20 L (< -5 L), estimasi stok = 480 / 500 = 0.96 hari (< 2 hari)
        DailyReport::create([
            'shop_id' => $shopA->id,
            'operator_id' => $opA->id,
            'price_id' => $priceA->id,
            'report_date' => Carbon::today()->toDateString(),
            'stik_awal' => 100,
            'stik_akhir' => 48,
            'totalisator_awal' => 1000.000,
            'totalisator_akhir' => 1500.000,
            'setor_tunai' => 6500000,
            'created_at' => now(),
        ]);

        // Shop B: stok_awal = 200 * 10 = 2000 L, penjualan = 200 L -> teoritis = 1800 L
        // stik_akhir = 178 -> aktual = 1780 L -> losses_gain = -20 L (< -5 L)
        DailyReport::create([
            'shop_id' => $shopB->id,
            'operator_id' => $opB->id,
            'price_id' => $priceB->id,
            'report_date' => Carbon::today()->toDateString(),
            'stik_awal' => 200,
            'stik_akhir' => 178,
            'totalisator_awal' => 2000.000,
            'totalisator_akhir' => 2200.000,
            'setor_tunai' => 2600000,
            'created_at' => now(),
        ]);

        // Superadmin sees both Cabang EW Alpha & Cabang EW Beta
        $this->asUser($superAdmin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Peringatan Dini Operasional (Early Warning)')
            ->assertSee('Cabang EW Alpha')
            ->assertSee('Cabang EW Beta')
            ->assertSee('Losses: -20 L')
            ->assertSee('Sisa Stok:');

        // Admin A sees ONLY Cabang EW Alpha and NOT Cabang EW Beta
        $this->asUser($adminAUser)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Peringatan Dini Operasional (Early Warning)')
            ->assertSee('Cabang EW Alpha')
            ->assertDontSee('Cabang EW Beta');
    }

    public function test_operator_self_service_shows_late_minutes_simulation_and_final_slip_and_blocks_idor(): void
    {
        $corp = Corporation::create([
            'nama' => 'PT Operator Self Service',
            'email' => 'oss@test.local',
            'telepon' => '081234567891',
            'alamat' => 'Banyumas',
        ]);

        $shop = Shop::create([
            'corporation_id' => $corp->id,
            'nama' => 'Cabang OSS',
            'kode' => '4P.OSS.01',
            'alamat' => 'Jl. Raya OSS',
            'modal_awal' => 50000000,
            'kapasitas' => 3500,
            'stik_awal' => 100,
            'totalisator_awal' => 1000.000,
            'skala' => 10,
            'is_active' => true,
        ]);

        $op1User = User::create([
            'name' => 'Operator Satu OSS',
            'email' => 'op1.oss@test.local',
            'role' => 'operator',
            'password' => Hash::make('password123'),
            'is_active' => true,
        ]);
        $op1 = Operator::create(['user_id' => $op1User->id, 'shop_id' => $shop->id, 'status' => 'aktif']);

        $op2User = User::create([
            'name' => 'Operator Dua OSS',
            'email' => 'op2.oss@test.local',
            'role' => 'operator',
            'password' => Hash::make('password123'),
            'is_active' => true,
        ]);
        $op2 = Operator::create(['user_id' => $op2User->id, 'shop_id' => $shop->id, 'status' => 'aktif']);

        $ps = PayrollSystem::create([
            'shop_id' => $shop->id,
            'nama_sistem' => 'Hibrid OSS',
            'tipe_skema' => 'hibrid',
            'nominal_gaji_pokok' => 1040000,
            'rate_per_liter' => 100,
            'ada_gaji_pokok' => true,
            'ada_rate_per_liter' => true,
            'potongan_telat_aktif' => true,
            'aktif' => true,
        ]);

        $bulan = (int) Carbon::now()->format('m');
        $tahun = (int) Carbon::now()->format('Y');
        $ym = Carbon::now()->format('Y-m');
        $tgl = Carbon::now()->format('Y-m-05');

        ShiftSchedule::create([
            'shop_id' => $shop->id,
            'operator_id' => $op1->id,
            'tanggal' => $tgl,
            'shift_ke' => 1,
            'kode_shift' => 'P',
            'jam_mulai' => '06:00:00',
            'jam_selesai' => '14:00:00',
            'durasi_jam' => 8,
            'status' => 'hadir',
            'presensi_status' => 'hadir',
            'presensi_at' => Carbon::parse($tgl . ' 06:45:00'),
            'late_minutes' => 45,
        ]);

        // 1. Before finalization: shows Berjalan (Simulasi) and 45 menit telat
        $this->asUser($op1User)
            ->get(route('operator.performa', ['bulan' => $ym]))
            ->assertOk()
            ->assertSee('Berjalan (Simulasi)')
            ->assertSee('45 menit');

        // 2. Finalize payroll period & create PayrollDetail for op1
        $period = PayrollPeriod::create([
            'shop_id' => $shop->id,
            'payroll_system_id' => $ps->id,
            'bulan' => $bulan,
            'tahun' => $tahun,
            'status' => 'final',
            'finalized_at' => now(),
        ]);

        $detail = PayrollDetail::create([
            'payroll_period_id' => $period->id,
            'operator_id' => $op1->id,
            'gaji_pokok' => 1040000,
            'gaji_variable' => 0,
            'total_gaji_kotor' => 1040000,
            'total_potongan' => 3750,
            'gaji_bersih' => 1036250,
            'hari_kerja' => 1,
            'menit_telat' => 45,
            'potongan_telat' => 3750,
        ]);

        // Op1 sees Final badge and PDF download button
        $this->asUser($op1User)
            ->get(route('operator.performa', ['bulan' => $ym]))
            ->assertOk()
            ->assertSee('Final')
            ->assertSee('Unduh Slip Gaji PDF')
            ->assertSee('45 menit');

        // 3. IDOR check: Op2 cannot download Op1's slip PDF
        $this->asUser($op2User)
            ->get(route('operator.slip-gaji.pdf', $detail->id))
            ->assertStatus(403);

        // Op2 passing operator_id query param still only sees Op2's own data (0 menit telat)
        $this->asUser($op2User)
            ->get(route('operator.performa', ['bulan' => $ym, 'operator_id' => $op1->id]))
            ->assertOk()
            ->assertDontSee('45 menit telat')
            ->assertDontSee('Unduh Slip Gaji PDF');
    }
}
