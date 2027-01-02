<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\AuditLog;
use App\Models\Corporation;
use App\Models\DailyReport;
use App\Models\EmployeeLoan;
use App\Models\Investor;
use App\Models\InvestorShop;
use App\Models\Operator;
use App\Models\OvertimeRequest;
use App\Models\Price;
use App\Models\ShiftSchedule;
use App\Models\Shop;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ApprovalLeaderboardBankReconTest extends TestCase
{
    use DatabaseTransactions;

    private function asUser(User $user): self
    {
        $this->flushSession();
        return $this->actingAs($user);
    }

    private function seedTwoBranches(): array
    {
        $corp = Corporation::create([
            'nama' => 'PT Approval Recon Corp',
            'email' => 'recon@test.local',
            'telepon' => '081234567892',
            'alamat' => 'Banyumas',
        ]);

        $shopA = Shop::create([
            'corporation_id' => $corp->id,
            'nama' => 'Cabang Recon Alpha',
            'kode' => '4P.RC.01',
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
            'nama' => 'Cabang Recon Beta',
            'kode' => '4P.RC.02',
            'alamat' => 'Alamat Beta',
            'modal_awal' => 50000000,
            'kapasitas' => 3500,
            'stik_awal' => 100,
            'totalisator_awal' => 1000.000,
            'skala' => 10,
            'is_active' => true,
        ]);

        $superAdmin = User::create([
            'name' => 'Super Admin RC',
            'email' => 'superadmin.rc@test.local',
            'role' => 'super-admin',
            'password' => Hash::make('password123'),
            'is_active' => true,
        ]);

        $adminA = User::create([
            'name' => 'Admin RC Alpha',
            'email' => 'admin.rc.a@test.local',
            'role' => 'admin',
            'password' => Hash::make('password123'),
            'is_active' => true,
        ]);
        Admin::create(['user_id' => $adminA->id, 'shop_id' => $shopA->id]);

        $investorUser = User::create([
            'name' => 'Investor RC Alpha',
            'email' => 'investor.rc.a@test.local',
            'role' => 'investor',
            'password' => Hash::make('password123'),
            'is_active' => true,
        ]);
        $investor = Investor::create([
            'user_id' => $investorUser->id,
            'shop_id' => $shopA->id,
            'nama' => 'Investor RC Alpha',
            'status' => 'aktif',
        ]);
        $investor->shops()->attach($shopA->id, ['persentase' => 100]);

        $opAUser = User::create([
            'name' => 'Op RC Alpha',
            'email' => 'op.rc.a@test.local',
            'role' => 'operator',
            'password' => Hash::make('password123'),
            'is_active' => true,
        ]);
        $opA = Operator::create(['user_id' => $opAUser->id, 'shop_id' => $shopA->id, 'status' => 'aktif']);

        $opBUser = User::create([
            'name' => 'Op RC Beta',
            'email' => 'op.rc.b@test.local',
            'role' => 'operator',
            'password' => Hash::make('password123'),
            'is_active' => true,
        ]);
        $opB = Operator::create(['user_id' => $opBUser->id, 'shop_id' => $shopB->id, 'status' => 'aktif']);

        $priceA = Price::create(['shop_id' => $shopA->id, 'harga_beli' => 12000, 'harga_jual' => 13000, 'created_at' => now()->subDays(5)]);
        $priceB = Price::create(['shop_id' => $shopB->id, 'harga_beli' => 12000, 'harga_jual' => 13000, 'created_at' => now()->subDays(5)]);

        return compact('corp', 'shopA', 'shopB', 'superAdmin', 'adminA', 'investorUser', 'opAUser', 'opA', 'opBUser', 'opB', 'priceA', 'priceB');
    }

    public function test_approval_center_and_leaderboard_respect_role_scoping(): void
    {
        $f = $this->seedTwoBranches();

        EmployeeLoan::create([
            'operator_id' => $f['opA']->id,
            'tanggal' => now()->toDateString(),
            'jumlah' => 500000,
            'sisa_pokok' => 500000,
            'status' => 'pending',
        ]);

        OvertimeRequest::create([
            'shop_id' => $f['shopB']->id,
            'operator_id' => $f['opB']->id,
            'tanggal' => now()->toDateString(),
            'jam_lembur' => 2,
            'status' => 'pending',
            'requested_by' => $f['opBUser']->id,
        ]);

        // Superadmin sees 2 Pending (1 loan in shopA + 1 overtime in shopB)
        $this->asUser($f['superAdmin'])
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Pusat Approval Pending')
            ->assertSee('2 Pending');

        // Admin A sees ONLY 1 Pending (shopA loan, NOT shopB overtime)
        $this->asUser($f['adminA'])
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Pusat Approval Pending')
            ->assertSee('1 Pending');

        // Leaderboard: Superadmin sees both branches; Investor sees ONLY shopA; Admin gets 403
        $ym = Carbon::now()->format('Y-m');
        ShiftSchedule::create([
            'shop_id' => $f['shopA']->id,
            'operator_id' => $f['opA']->id,
            'tanggal' => now()->toDateString(),
            'shift_ke' => 1,
            'status' => 'hadir',
            'presensi_status' => 'hadir',
            'late_minutes' => 0,
        ]);

        $this->asUser($f['superAdmin'])
            ->get(route('analytics.benchmarking', ['bulan' => $ym, 'sort' => 'attendance']))
            ->assertOk()
            ->assertSee('Cabang Recon Alpha')
            ->assertSee('Cabang Recon Beta');

        $this->asUser($f['investorUser'])
            ->get(route('analytics.benchmarking', ['bulan' => $ym]))
            ->assertOk()
            ->assertSee('Cabang Recon Alpha')
            ->assertDontSee('Cabang Recon Beta');

        $this->asUser($f['adminA'])
            ->get(route('analytics.benchmarking'))
            ->assertStatus(403);
    }

    public function test_bank_reconciliation_auto_match_and_audit_log_and_idor(): void
    {
        $f = $this->seedTwoBranches();

        // Report 1 (2026-12-10): transfer 1.000.000 + qris 500.000 = 1.500.000 (akan cocok dengan mutasi tgl 2026-12-11)
        DailyReport::create([
            'shop_id' => $f['shopA']->id,
            'operator_id' => $f['opA']->id,
            'price_id' => $f['priceA']->id,
            'report_date' => '2026-12-10',
            'stik_awal' => 100,
            'stik_akhir' => 90,
            'totalisator_awal' => 1000.000,
            'totalisator_akhir' => 1100.000,
            'setor_transfer' => 1000000,
            'setor_qris' => 500000,
            'setor_tunai' => 0,
            'created_at' => '2026-12-10 18:00:00',
        ]);

        // Report 2 (2026-12-12): qris 450.000 (tidak ada di mutasi -> Selisih)
        DailyReport::create([
            'shop_id' => $f['shopA']->id,
            'operator_id' => $f['opA']->id,
            'price_id' => $f['priceA']->id,
            'report_date' => '2026-12-12',
            'stik_awal' => 90,
            'stik_akhir' => 80,
            'totalisator_awal' => 1100.000,
            'totalisator_akhir' => 1200.000,
            'setor_transfer' => 0,
            'setor_qris' => 450000,
            'setor_tunai' => 0,
            'created_at' => '2026-12-12 18:00:00',
        ]);

        $csvContent = "Tanggal,Keterangan,Kredit\n"
            . "2026-12-11,SETTLEMENT QRIS + TRF,1500000\n"
            . "2026-12-13,TRANSFER MASUK TAK TERCATAT,750000\n";
        $csvFile = UploadedFile::fake()->createWithContent('mutasi_bri.csv', $csvContent);

        // Admin A reconciles shopA
        $res = $this->asUser($f['adminA'])
            ->post(route('bank-reconciliation.reconcile'), [
                'shop_id' => $f['shopA']->id,
                'start_date' => '2026-12-01',
                'end_date' => '2026-12-31',
                'mutation_file' => $csvFile,
            ]);

        $res->assertOk()
            ->assertSee('Cocok (1)')
            ->assertSee('Selisih / Tidak Ditemukan (1)')
            ->assertSee('Mutasi Belum Tercatat (1)')
            ->assertSee('1.500.000')
            ->assertSee('450.000')
            ->assertSee('750.000');

        $this->assertTrue(
            AuditLog::where('action', 'BANK_RECONCILIATION_UPLOAD')
                ->where('shop_id', $f['shopA']->id)
                ->exists()
        );

        // Admin A cannot reconcile shopB (IDOR -> 403)
        $csvFile2 = UploadedFile::fake()->createWithContent('mutasi2.csv', $csvContent);
        $this->asUser($f['adminA'])
            ->post(route('bank-reconciliation.reconcile'), [
                'shop_id' => $f['shopB']->id,
                'start_date' => '2026-12-01',
                'end_date' => '2026-12-31',
                'mutation_file' => $csvFile2,
            ])
            ->assertStatus(403);
    }

    public function test_audit_log_ui_only_superadmin_and_capital_recap_redirects(): void
    {
        $f = $this->seedTwoBranches();

        $this->asUser($f['superAdmin'])
            ->get(route('audit-logs.index'))
            ->assertOk()
            ->assertSee('Log Aktivitas Audit');

        $this->asUser($f['adminA'])
            ->get(route('audit-logs.index'))
            ->assertStatus(403);

        $this->asUser($f['investorUser'])
            ->get(route('audit-logs.index'))
            ->assertStatus(403);

        $this->asUser($f['opAUser'])
            ->get(route('audit-logs.index'))
            ->assertStatus(403);

        $this->asUser($f['superAdmin'])
            ->get(route('capital-recaps.index'))
            ->assertRedirect(route('modal.index'));
    }
}
