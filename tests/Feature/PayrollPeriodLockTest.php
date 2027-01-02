<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\AuditLog;
use App\Models\Corporation;
use App\Models\DailyReport;
use App\Models\Operator;
use App\Models\PayrollPeriod;
use App\Models\PayrollSystem;
use App\Models\Price;
use App\Models\ShiftSchedule;
use App\Models\Shop;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PayrollPeriodLockTest extends TestCase
{
    use DatabaseTransactions;

    private function seedFixture(): array
    {
        $corp = Corporation::create([
            'nama' => 'PT Lock Test Corp',
            'email' => 'lock@test.local',
            'telepon' => '081234567890',
            'alamat' => 'Banyumas',
        ]);

        $shop = Shop::create([
            'corporation_id' => $corp->id,
            'nama' => 'Gumelar Lock Test',
            'kode' => '4P.LOCK.01',
            'alamat' => 'Jl. Raya Banyumas',
            'modal_awal' => 50000000,
            'kapasitas' => 3500,
            'stik_awal' => 100,
            'totalisator_awal' => 1000.000,
            'skala' => 21,
            'is_active' => true,
            'latitude' => -7.503186,
            'longitude' => 109.265513,
            'radius_meter' => 50,
        ]);

        $superAdmin = User::create([
            'name' => 'Super Admin Lock',
            'email' => 'superadmin.lock@test.local',
            'role' => 'super-admin',
            'password' => Hash::make('password123'),
            'is_active' => true,
        ]);

        $adminUser = User::create([
            'name' => 'Admin Lock',
            'email' => 'admin.lock@test.local',
            'role' => 'admin',
            'password' => Hash::make('password123'),
            'is_active' => true,
        ]);

        Admin::create([
            'user_id' => $adminUser->id,
            'shop_id' => $shop->id,
        ]);

        $operatorUser = User::create([
            'name' => 'Operator Lock',
            'email' => 'operator.lock@test.local',
            'role' => 'operator',
            'password' => Hash::make('password123'),
            'is_active' => true,
        ]);

        $operator = Operator::create([
            'user_id' => $operatorUser->id,
            'shop_id' => $shop->id,
            'status' => 'aktif',
        ]);

        $price = Price::create([
            'shop_id' => $shop->id,
            'harga_beli' => 12000,
            'harga_jual' => 13000,
            'created_at' => '2026-11-01 00:00:00',
        ]);

        $payrollSystem = PayrollSystem::create([
            'shop_id' => $shop->id,
            'nama_sistem' => 'Sistem Lock Test',
            'gaji_pokok' => 1500000,
            'bonus_per_liter' => 100,
            'is_active' => true,
        ]);

        $period = PayrollPeriod::create([
            'shop_id' => $shop->id,
            'payroll_system_id' => $payrollSystem->id,
            'bulan' => 11,
            'tahun' => 2026,
            'status' => 'final',
            'finalized_by' => $superAdmin->id,
            'finalized_at' => now(),
        ]);

        $dailyReport = DailyReport::create([
            'shop_id' => $shop->id,
            'operator_id' => $operator->id,
            'price_id' => $price->id,
            'stik_awal' => 100,
            'stik_akhir' => 90,
            'totalisator_awal' => 1000.000,
            'totalisator_akhir' => 1100.000,
            'volume_penjualan' => 100.000,
            'pendapatan' => 1300000,
            'pengeluaran' => 0,
            'setor_tunai' => 1300000,
            'created_at' => '2026-11-15 10:00:00',
        ]);

        $shiftSchedule = ShiftSchedule::create([
            'shop_id' => $shop->id,
            'operator_id' => $operator->id,
            'tanggal' => '2026-11-15',
            'shift_ke' => 1,
            'kode_shift' => 'P',
            'jam_mulai' => '06:00:00',
            'jam_selesai' => '14:00:00',
            'durasi_jam' => 8,
            'status' => 'dijadwalkan',
        ]);

        return compact('corp', 'shop', 'superAdmin', 'adminUser', 'operatorUser', 'operator', 'period', 'dailyReport', 'shiftSchedule');
    }

    private function asUser(User $user): self
    {
        $this->flushSession();
        return $this->actingAs($user);
    }

    public function test_admin_and_operator_are_blocked_on_finalized_payroll_period(): void
    {
        $f = $this->seedFixture();

        // Admin blocked on daily report edit, update, destroy, and backdate store
        $this->asUser($f['adminUser'])
            ->get(route('daily-reports.edit', $f['dailyReport']->id))
            ->assertStatus(403);

        $this->asUser($f['adminUser'])
            ->put(route('daily-reports.update', $f['dailyReport']->id), [
                'shop_id' => $f['shop']->id,
                'operator_id' => $f['operator']->id,
                'totalisator_awal' => 1000,
                'totalisator_akhir' => 1150,
            ])
            ->assertStatus(403);

        $this->asUser($f['adminUser'])
            ->delete(route('daily-reports.destroy', $f['dailyReport']->id))
            ->assertStatus(403);

        $this->asUser($f['adminUser'])
            ->post(route('daily-reports.store'), [
                'shop_id' => $f['shop']->id,
                'operator_id' => $f['operator']->id,
                'tanggal' => '2026-11-16',
                'stik_awal' => 100,
                'stik_akhir' => 90,
                'totalisator_awal' => 1100,
                'totalisator_akhir' => 1200,
            ])
            ->assertStatus(403);

        // Operator blocked on daily report edit, update, destroy, and presensi store
        $this->asUser($f['operatorUser'])
            ->get(route('daily-reports.edit', $f['dailyReport']->id))
            ->assertStatus(403);

        $this->asUser($f['operatorUser'])
            ->delete(route('daily-reports.destroy', $f['dailyReport']->id))
            ->assertStatus(403);

        Storage::fake('public');
        $this->asUser($f['operatorUser'])
            ->post(route('operator.presensi.store'), [
                'tanggal' => '2026-11-15',
                'presensi_status' => 'hadir',
                'foto_bukti' => UploadedFile::fake()->image('bukti.jpg'),
                'latitude' => -7.503186,
                'longitude' => 109.265513,
                'accuracy' => 10,
                'samples' => 3,
                'timestamp' => now()->timestamp * 1000,
            ])
            ->assertStatus(403);

        // Admin blocked on shift schedule store, bulk, bulk-matrix, update, destroy
        $this->asUser($f['adminUser'])
            ->post(route('shift-schedules.store'), [
                'shop_id' => $f['shop']->id,
                'operator_id' => $f['operator']->id,
                'tanggal' => '2026-11-16',
                'shift_ke' => 1,
                'status' => 'dijadwalkan',
            ])
            ->assertStatus(403);

        $this->asUser($f['adminUser'])
            ->post(route('shift-schedules.bulk'), [
                'shop_id' => $f['shop']->id,
                'operator_id' => $f['operator']->id,
                'bulan' => '2026-11',
                'pola' => 'full_pagi',
            ])
            ->assertStatus(403);

        $this->asUser($f['adminUser'])
            ->post(route('shift-schedules.bulk-matrix'), [
                'shop_id' => $f['shop']->id,
                'bulan' => '2026-11',
                'matrix' => [$f['operator']->id => ['2026-11-16' => 'P']],
            ])
            ->assertStatus(403);

        $this->asUser($f['adminUser'])
            ->put(route('shift-schedules.update', $f['shiftSchedule']->id), [
                'status' => 'hadir',
            ])
            ->assertStatus(403);

        $this->asUser($f['adminUser'])
            ->delete(route('shift-schedules.destroy', $f['shiftSchedule']->id))
            ->assertStatus(403);
    }

    public function test_superadmin_can_override_finalized_period_with_audit_log_and_ui_shows_banner(): void
    {
        $f = $this->seedFixture();

        // UI banner visible on shift schedules page
        $this->asUser($f['adminUser'])
            ->get(route('shift-schedules.index', ['shop_id' => $f['shop']->id, 'bulan' => '2026-11']))
            ->assertOk()
            ->assertSee('Periode Terkunci (Payroll Final)');

        // Superadmin can access daily report edit page (banner rendered)
        $this->asUser($f['superAdmin'])
            ->get(route('daily-reports.edit', $f['dailyReport']->id))
            ->assertOk()
            ->assertSee('Periode Terkunci (Payroll Final)');

        // Superadmin can override shift schedule store & update & destroy, logged to AuditLog
        $this->asUser($f['superAdmin'])
            ->post(route('shift-schedules.store'), [
                'shop_id' => $f['shop']->id,
                'operator_id' => $f['operator']->id,
                'tanggal' => '2026-11-16',
                'shift_ke' => 1,
                'status' => 'dijadwalkan',
                'confirm_payroll_override' => '1',
            ])
            ->assertRedirect();

        $this->assertTrue(
            AuditLog::where('action', 'PAYROLL_FINAL_OVERRIDE')
                ->where('user_id', $f['superAdmin']->id)
                ->exists()
        );

        $this->asUser($f['superAdmin'])
            ->delete(route('daily-reports.destroy', $f['dailyReport']->id))
            ->assertOk();

        $this->assertDatabaseMissing('daily_reports', ['id' => $f['dailyReport']->id]);
    }
}
