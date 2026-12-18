<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\AuditLog;
use App\Models\Corporation;
use App\Models\Operator;
use App\Models\Price;
use App\Models\Shop;
use App\Models\User;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ActionCenterActivityLogTest extends TestCase
{
    use DatabaseTransactions;

    protected Corporation $corp;
    protected Shop $shopA;
    protected Shop $shopB;
    protected User $superAdmin;
    protected User $adminShopA;
    protected User $operatorUser;
    protected User $investorUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->corp = Corporation::create([
            'nama'   => 'PT Pertashop Audit Test',
            'alamat' => 'Banyumas',
        ]);

        $this->shopA = Shop::create([
            'corporation_id' => $this->corp->id,
            'nama'           => 'Pertashop Kemutug Test',
            'kode'           => 'PS-LOG-A',
            'alamat'         => 'Kemutug',
        ]);

        $this->shopB = Shop::create([
            'corporation_id' => $this->corp->id,
            'nama'           => 'Pertashop Wlahar Test',
            'kode'           => 'PS-LOG-B',
            'alamat'         => 'Wlahar',
        ]);

        $this->superAdmin = User::create([
            'name'     => 'Super Admin Audit',
            'email'    => 'super.audit@example.test',
            'role'     => 'super-admin',
            'password' => Hash::make('secret123'),
        ]);

        $this->adminShopA = User::create([
            'name'     => 'Admin Shop A',
            'email'    => 'admin.a@example.test',
            'role'     => 'admin',
            'password' => Hash::make('secret123'),
        ]);

        Admin::create([
            'user_id' => $this->adminShopA->id,
            'shop_id' => $this->shopA->id,
        ]);

        $this->operatorUser = User::create([
            'name'     => 'Operator Test',
            'email'    => 'operator.audit@example.test',
            'role'     => 'operator',
            'password' => Hash::make('secret123'),
        ]);

        Operator::create([
            'user_id' => $this->operatorUser->id,
            'shop_id' => $this->shopA->id,
        ]);

        $this->investorUser = User::create([
            'name'     => 'Investor Test',
            'email'    => 'investor.audit@example.test',
            'role'     => 'investor',
            'password' => Hash::make('secret123'),
        ]);
    }

    public function test_activity_observer_and_auth_events_record_audit_logs_with_shop_scope(): void
    {
        $this->actingAs($this->adminShopA);

        event(new Login('web', $this->adminShopA, false));
        event(new Logout('web', $this->adminShopA));

        $loginLog = AuditLog::where('action', 'LOGIN')
            ->where('user_id', $this->adminShopA->id)
            ->latest('id')
            ->first();

        $this->assertNotNull($loginLog);
        $this->assertSame($this->shopA->id, (int) $loginLog->shop_id);

        $logoutLog = AuditLog::where('action', 'LOGOUT')
            ->where('user_id', $this->adminShopA->id)
            ->latest('id')
            ->first();

        $this->assertNotNull($logoutLog);
        $this->assertSame($this->shopA->id, (int) $logoutLog->shop_id);

        $price = Price::create([
            'shop_id'      => $this->shopB->id,
            'harga_beli'   => 11000,
            'harga_jual'   => 13500,
            'effective_at' => '2026-12-01 00:00:00',
        ]);

        $priceLog = AuditLog::where('model_type', Price::class)
            ->where('model_id', $price->id)
            ->where('action', 'CREATE')
            ->first();

        $this->assertNotNull($priceLog);
        $this->assertSame($this->shopB->id, (int) $priceLog->shop_id);

        // Perubahan remember_token semata pada User tidak boleh menimbulkan log update bising atau membocorkan password
        $beforeUserLogs = AuditLog::where('model_type', User::class)
            ->where('model_id', $this->adminShopA->id)
            ->count();

        $this->adminShopA->remember_token = 'tokentest123';
        $this->adminShopA->save();

        $afterTokenLogs = AuditLog::where('model_type', User::class)
            ->where('model_id', $this->adminShopA->id)
            ->count();

        $this->assertSame($beforeUserLogs, $afterTokenLogs);
    }

    public function test_day_month_year_filtering_and_unchanged_polling_work(): void
    {
        $logMarch = AuditLog::log('CREATE', Price::class, 901, 'Harga Maret Unik', null, null, $this->shopA->id, $this->superAdmin->id);
        $logMarch->created_at = '2026-03-10 08:15:00';
        $logMarch->saveQuietly();

        $logMay = AuditLog::log('UPDATE', Shop::class, $this->shopA->id, 'Update Mei Unik', null, null, $this->shopA->id, $this->superAdmin->id);
        $logMay->created_at = '2026-05-15 14:30:00';
        $logMay->saveQuietly();

        $logLastYear = AuditLog::log('DELETE', Price::class, 902, 'Hapus Tahun Lalu Unik', null, null, $this->shopA->id, $this->superAdmin->id);
        $logLastYear->created_at = '2025-11-20 09:00:00';
        $logLastYear->saveQuietly();

        // Filter Per Hari
        $dayResp = $this->actingAs($this->superAdmin)
            ->getJson(route('action-center.activity-logs', [
                'period'  => 'day',
                'date'    => '2026-03-10',
                'shop_id' => $this->shopA->id,
            ]));

        $dayResp->assertOk()
            ->assertJsonPath('period', 'day')
            ->assertJsonPath('total_count', 1)
            ->assertJsonPath('items.0.description', 'Harga Maret Unik');

        // Polling ringan saat tidak ada perubahan
        $latestId = $dayResp->json('latest_id');
        $count = $dayResp->json('total_count');

        $pollResp = $this->actingAs($this->superAdmin)
            ->getJson(route('action-center.activity-logs', [
                'period'          => 'day',
                'date'            => '2026-03-10',
                'shop_id'         => $this->shopA->id,
                'known_latest_id' => $latestId,
                'known_count'     => $count,
            ]));

        $pollResp->assertOk()
            ->assertJsonPath('unchanged', true);

        // Filter Per Bulan
        $monthResp = $this->actingAs($this->superAdmin)
            ->getJson(route('action-center.activity-logs', [
                'period'  => 'month',
                'month'   => 5,
                'year'    => 2026,
                'shop_id' => $this->shopA->id,
            ]));

        $monthResp->assertOk()
            ->assertJsonPath('period', 'month')
            ->assertJsonPath('total_count', 1)
            ->assertJsonPath('items.0.description', 'Update Mei Unik');

        // Filter Per Tahun + breakdown bulanan
        $yearResp = $this->actingAs($this->superAdmin)
            ->getJson(route('action-center.activity-logs', [
                'period'  => 'year',
                'year'    => 2026,
                'shop_id' => $this->shopA->id,
            ]));

        $yearResp->assertOk()
            ->assertJsonPath('period', 'year');

        $breakdown = collect($yearResp->json('monthly_breakdown'))->keyBy('month');
        $this->assertSame(1, $breakdown[3]['total']);
        $this->assertSame(1, $breakdown[5]['total']);
        $this->assertSame(0, $breakdown[1]['total']);
    }

    public function test_super_admin_and_admin_scoping_plus_forbidden_for_operator_and_investor(): void
    {
        AuditLog::log('CREATE', Price::class, 701, 'Aktivitas Cabang A', null, null, $this->shopA->id, $this->adminShopA->id);
        AuditLog::log('CREATE', Price::class, 702, 'Aktivitas Cabang B', null, null, $this->shopB->id, $this->superAdmin->id);

        // Operator & Investor wajib ditolak (403)
        $this->flushSession();
        $this->actingAs($this->operatorUser)->get(route('action-center.index'))->assertForbidden();
        $this->actingAs($this->operatorUser)->getJson(route('action-center.activity-logs'))->assertForbidden();

        $this->flushSession();
        $this->actingAs($this->investorUser)->get(route('action-center.index'))->assertForbidden();
        $this->actingAs($this->investorUser)->getJson(route('action-center.activity-logs'))->assertForbidden();

        // Admin hanya melihat log tokonya sendiri meskipun mencoba memfilter shop_id lain
        $this->flushSession();
        $adminResp = $this->actingAs($this->adminShopA)
            ->getJson(route('action-center.activity-logs', [
                'period'  => 'day',
                'date'    => now()->toDateString(),
                'shop_id' => $this->shopB->id,
            ]));

        $adminResp->assertOk();
        $descriptions = collect($adminResp->json('items'))->pluck('description');
        $this->assertTrue($descriptions->contains('Aktivitas Cabang A'));
        $this->assertFalse($descriptions->contains('Aktivitas Cabang B'));

        // Super Admin dapat melihat kedua toko saat Filter Toko = Semua
        $this->flushSession();
        $superResp = $this->actingAs($this->superAdmin)
            ->getJson(route('action-center.activity-logs', [
                'period' => 'day',
                'date'   => now()->toDateString(),
            ]));

        $superResp->assertOk();
        $allDescriptions = collect($superResp->json('items'))->pluck('description');
        $this->assertTrue($allDescriptions->contains('Aktivitas Cabang A'));
        $this->assertTrue($allDescriptions->contains('Aktivitas Cabang B'));
    }

    public function test_action_center_renders_activity_log_panel_read_only(): void
    {
        $response = $this->actingAs($this->adminShopA)
            ->get(route('action-center.index'));

        $response->assertOk()
            ->assertSee('Log Aktivitas Sistem')
            ->assertSee('Per Hari')
            ->assertSee('Per Bulan')
            ->assertSee('Per Tahun')
            ->assertSee('Pemantauan Aktif (8 dtk)')
            ->assertDontSee('activity-logs/delete');
    }
}
