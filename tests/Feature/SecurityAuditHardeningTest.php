<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\CapitalRecap;
use App\Models\Corporation;
use App\Models\DailyReport;
use App\Models\EmployeeLoan;
use App\Models\Operator;
use App\Models\PayrollPeriod;
use App\Models\PayrollSystem;
use App\Models\Price;
use App\Models\ShiftSchedule;
use App\Models\Shop;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SecurityAuditHardeningTest extends TestCase
{
    use DatabaseTransactions;

    private function seedTwoBranches(): array
    {
        $corp = Corporation::create([
            'nama' => 'PT Audit Corp',
            'email' => 'audit@test.local',
            'telepon' => '08123456789',
            'alamat' => 'Banyumas',
        ]);

        $shopA = Shop::create([
            'corporation_id' => $corp->id,
            'nama' => 'Cabang A',
            'kode' => '4P.00001',
            'alamat' => 'Alamat A',
            'modal_awal' => 50000000,
            'kapasitas' => 3500,
            'stik_awal' => 100,
            'totalisator_awal' => 0,
            'skala' => 21,
            'is_active' => true,
        ]);

        $shopB = Shop::create([
            'corporation_id' => $corp->id,
            'nama' => 'Cabang B',
            'kode' => '4P.00002',
            'alamat' => 'Alamat B',
            'modal_awal' => 50000000,
            'kapasitas' => 3500,
            'stik_awal' => 100,
            'totalisator_awal' => 0,
            'skala' => 21,
            'is_active' => true,
        ]);

        $adminUserA = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $adminA = Admin::create([
            'user_id' => $adminUserA->id,
            'shop_id' => $shopA->id,
            'nama' => 'Admin Cabang A',
        ]);
        DB::table('admin_shops')->insert([
            'admin_id' => $adminA->id,
            'shop_id' => $shopA->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $opUserB = User::factory()->create(['role' => 'operator', 'is_active' => true]);
        $opB = Operator::create([
            'user_id' => $opUserB->id,
            'shop_id' => $shopB->id,
            'nama' => 'Operator B',
            'kode_operator' => 'OPB01',
            'is_active' => true,
        ]);

        return [$shopA, $shopB, $adminUserA, $opB];
    }

    public function test_admin_cannot_access_other_branch_daily_report_payroll_kasbon_or_storage_file(): void
    {
        [$shopA, $shopB, $adminUserA, $opB] = $this->seedTwoBranches();

        $priceB = Price::create([
            'shop_id' => $shopB->id,
            'harga_beli' => 13000,
            'harga_jual' => 14000,
            'effective_at' => now()->subDay(),
        ]);

        $reportB = DailyReport::create([
            'shop_id' => $shopB->id,
            'operator_id' => $opB->id,
            'price_id' => $priceB->id,
            'report_date' => now()->toDateString(),
            'totalisator_awal' => 1000,
            'totalisator_akhir' => 1100,
            'stik_awal' => 100,
            'stik_akhir' => 95,
            'volume_penjualan_aktual' => 100,
            'rupiah_penjualan_aktual' => 1400000,
            'stok_awal' => 2100,
            'stok_akhir_teoritis' => 2000,
            'stok_akhir_aktual' => 1995,
            'losses_gain' => -5,
            'setor_tunai' => 1400000,
            'belum_disetorkan' => 0,
        ]);

        $this->actingAs($adminUserA)->get(route('daily-reports.edit', $reportB->id))->assertStatus(403);
        $this->actingAs($adminUserA)->delete(route('daily-reports.destroy', $reportB->id))->assertStatus(403);

        $sysB = PayrollSystem::create([
            'shop_id' => $shopB->id,
            'nama_sistem' => 'Komisi B',
            'tipe_skema' => 'komisi_murni',
            'rate_per_liter' => 200,
            'perlakuan_losses_gain' => 'losses_only',
            'aktif' => true,
        ]);
        $payrollB = PayrollPeriod::create([
            'shop_id' => $shopB->id,
            'payroll_system_id' => $sysB->id,
            'bulan' => 12,
            'tahun' => 2026,
            'status' => 'draft',
        ]);

        $this->actingAs($adminUserA)->post(route('payroll.finalize', $payrollB->id))->assertStatus(403);
        $this->actingAs($adminUserA)->delete(route('payroll.destroy', $payrollB->id))->assertStatus(403);

        $loanB = EmployeeLoan::create([
            'operator_id' => $opB->id,
            'tanggal' => now()->toDateString(),
            'jumlah' => 500000,
            'tenor_bulan' => 5,
            'nominal_angsuran' => 100000,
            'sisa_pokok' => 500000,
            'status' => 'pending',
        ]);

        $this->actingAs($adminUserA)->post(route('employee-loans.approve', $loanB->id))->assertStatus(403);
        $this->actingAs($adminUserA)->post(route('employee-loans.reject', $loanB->id))->assertStatus(403);

        Storage::disk('public')->put('presensi_bukti/test_branch_b.jpg', 'dummy-jpg');
        ShiftSchedule::create([
            'shop_id' => $shopB->id,
            'operator_id' => $opB->id,
            'tanggal' => now()->toDateString(),
            'shift_ke' => 1,
            'status' => 'hadir',
            'foto_bukti' => 'presensi_bukti/test_branch_b.jpg',
        ]);

        $this->actingAs($adminUserA)->get(route('storage.file', ['path' => 'presensi_bukti/test_branch_b.jpg']))->assertStatus(403);
        Storage::disk('public')->delete('presensi_bukti/test_branch_b.jpg');
    }

    public function test_migrasi_server_rejects_get_requests(): void
    {
        $superAdmin = User::factory()->create(['role' => 'super-admin', 'is_active' => true]);
        $this->actingAs($superAdmin)->get('/migrasi-server')->assertStatus(405);
    }

    public function test_historical_import_capital_recap_is_protected_from_recalculation_overwrite(): void
    {
        [$shopA] = $this->seedTwoBranches();

        $hist = CapitalRecap::create([
            'shop_id' => $shopA->id,
            'tahun' => 2025,
            'bulan' => 12,
            'tahun_ke' => 1,
            'nilai_modal_awal' => 45000000,
            'penambahan_keuntungan' => 1500000,
            'akumulasi_penambahan_penyusutan' => 5500000,
            'posisi_akhir_modal' => 46500000,
            'harga_beli_pertamax' => 15000,
            'konversi_liter' => 3100,
            'source' => 'historical_import',
        ]);

        CapitalRecap::recalculateForShop($shopA->id);
        $hist->refresh();

        $this->assertSame('historical_import', $hist->source);
        $this->assertEquals(46500000.0, (float) $hist->posisi_akhir_modal);
        $this->assertEquals(5500000.0, (float) $hist->akumulasi_penambahan_penyusutan);
    }
}
