<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Corporation;
use App\Models\Operator;
use App\Models\OvertimeRequest;
use App\Models\Shop;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class BranchAdminManagementTest extends TestCase
{
    use DatabaseTransactions;

    protected User $superAdmin;
    protected Shop $shopA;
    protected Shop $shopB;
    protected User $adminUserA;
    protected Operator $opA;
    protected Operator $opB;

    protected function setUp(): void
    {
        parent::setUp();

        $this->superAdmin = User::create([
            'name'     => 'Super Admin Branch Test',
            'email'    => 'superadmin.branch@pertashop.test',
            'role'     => 'super-admin',
            'password' => Hash::make('password123'),
        ]);

        $corp = Corporation::create([
            'nama'   => 'PT Branch Test',
            'alamat' => 'Banyumas',
        ]);

        $this->shopA = Shop::create([
            'corporation_id' => $corp->id,
            'nama'           => 'Kemutug Branch A',
            'kode'           => '4P.BR.A',
            'alamat'         => 'Kemutug',
        ]);

        $this->shopB = Shop::create([
            'corporation_id' => $corp->id,
            'nama'           => 'Kalitapen Branch B',
            'kode'           => '4P.BR.B',
            'alamat'         => 'Kalitapen',
        ]);

        $this->adminUserA = User::create([
            'name'     => 'Admin Kemutug',
            'email'    => 'admin.kemutug@pertashop.test',
            'role'     => 'admin',
            'password' => Hash::make('password123'),
        ]);

        Admin::create([
            'user_id' => $this->adminUserA->id,
            'shop_id' => $this->shopA->id,
            'no_hp'   => '081111111111',
        ]);

        $opUserA = User::create([
            'name'     => 'Op A',
            'email'    => 'op.a@pertashop.test',
            'role'     => 'operator',
            'password' => Hash::make('password123'),
        ]);
        $this->opA = Operator::create([
            'user_id' => $opUserA->id,
            'shop_id' => $this->shopA->id,
        ]);

        $opUserB = User::create([
            'name'     => 'Op B',
            'email'    => 'op.b@pertashop.test',
            'role'     => 'operator',
            'password' => Hash::make('password123'),
        ]);
        $this->opB = Operator::create([
            'user_id' => $opUserB->id,
            'shop_id' => $this->shopB->id,
        ]);
    }

    public function test_super_admin_can_create_and_update_branch_admin(): void
    {
        $this->actingAs($this->superAdmin)
            ->get(route('admins.index'))
            ->assertOk();

        $res = $this->actingAs($this->superAdmin)->post(route('admins.store'), [
            'name'     => 'Admin Kalitapen Baru',
            'email'    => 'admin.kalitapen@pertashop.test',
            'password' => 'AdminPass123!',
            'shop_id'  => $this->shopB->id,
            'no_hp'    => '082222222222',
        ]);
        $res->assertRedirect(route('admins.index'));

        $this->assertDatabaseHas('users', [
            'email' => 'admin.kalitapen@pertashop.test',
            'role'  => 'admin',
        ]);

        $this->assertDatabaseHas('admins', [
            'shop_id' => $this->shopB->id,
            'no_hp'   => '082222222222',
        ]);
    }

    public function test_branch_admin_is_blocked_from_sensitive_routes_and_other_shop_overtime(): void
    {
        // Admin Cabang tidak boleh buka manajemen admin, profit sharing, modal, laba bersih, backdate, atau tambah pertashop baru
        $this->actingAs($this->adminUserA)->get(route('admins.index'))->assertStatus(403);
        $this->actingAs($this->adminUserA)->get(route('profit-sharing.index'))->assertStatus(403);
        $this->actingAs($this->adminUserA)->get(route('modal.index'))->assertStatus(403);
        $this->actingAs($this->adminUserA)->get(route('laba-bersih.index'))->assertStatus(403);
        $this->actingAs($this->adminUserA)->get(route('backdate-excel-files.index'))->assertStatus(403);
        $this->actingAs($this->adminUserA)->get(route('shops.create'))->assertStatus(403);
        $this->actingAs($this->adminUserA)->get(route('shops.edit', $this->shopB->id))->assertStatus(403);

        // Admin Cabang hanya melihat Pertashop, Operator, & Investor miliknya sendiri + label Admin Cabang
        $shopsRes = $this->actingAs($this->adminUserA)->get(route('shops.index'));
        $shopsRes->assertOk();
        $shopsRes->assertSee($this->shopA->nama);
        $shopsRes->assertDontSee($this->shopB->nama);
        $shopsRes->assertSee('Admin Cabang');

        $this->actingAs($this->adminUserA)->get(route('operators.index'))->assertOk();
        $this->actingAs($this->adminUserA)->get(route('investors.index'))->assertOk();

        // Admin Cabang boleh melihat dashboard & halaman operasional cabangnya (tanpa dropdown Semua Pertashop)
        $dashRes = $this->actingAs($this->adminUserA)->get(route('dashboard', ['shop_id' => $this->shopB->id]));
        $dashRes->assertOk();
        $dashRes->assertDontSee('Semua Pertashop');
        $dashRes->assertDontSee($this->shopB->nama);
        $this->actingAs($this->adminUserA)->get(route('overtime-requests.index'))->assertOk();

        // Admin Cabang boleh menyetujui lembur operator cabangnya sendiri
        $otA = OvertimeRequest::create([
            'shop_id'     => $this->shopA->id,
            'operator_id' => $this->opA->id,
            'tanggal'     => '2026-12-22',
            'jam_lembur'  => 2,
            'jenis'       => 'biasa',
            'sumber'      => 'pengajuan_operator',
            'status'      => 'pending',
            'alasan'      => 'Lembur A',
        ]);
        $this->actingAs($this->adminUserA)->post(route('overtime-requests.approve', $otA))->assertRedirect();
        $this->assertEquals('approved', $otA->fresh()->status);

        // Admin Cabang ditolak (403) jika menyetujui lembur cabang lain
        $otB = OvertimeRequest::create([
            'shop_id'     => $this->shopB->id,
            'operator_id' => $this->opB->id,
            'tanggal'     => '2026-12-22',
            'jam_lembur'  => 2,
            'jenis'       => 'biasa',
            'sumber'      => 'pengajuan_operator',
            'status'      => 'pending',
            'alasan'      => 'Lembur B',
        ]);
        $this->actingAs($this->adminUserA)->post(route('overtime-requests.approve', $otB))->assertStatus(403);
    }

    public function test_super_admin_can_toggle_admin_active_status_and_require_password_confirmation(): void
    {
        $admin = Admin::where('user_id', $this->adminUserA->id)->firstOrFail();

        // 1. Halaman edit menampilkan info meta, counter cabang, status akun, dan konfirmasi password
        $editRes = $this->actingAs($this->superAdmin)->get(route('admins.edit', $admin->id));
        $editRes->assertOk()
            ->assertSee('Status Akun')
            ->assertSee('shop-selected-counter', false)
            ->assertSee('Konfirmasi Password Baru')
            ->assertSee('Terakhir login:');

        // 2. Jika password diisi tetapi konfirmasi tidak cocok -> gagal validasi
        $badPwRes = $this->actingAs($this->superAdmin)->put(route('admins.update', $admin->id), [
            'name'                  => 'Admin Kemutug',
            'email'                 => $this->adminUserA->email,
            'is_active'             => '1',
            'shop_ids'              => [$this->shopA->id],
            'password'              => 'NewSecretPass123!',
            'password_confirmation' => 'Mismatch123!',
        ]);
        $badPwRes->assertSessionHasErrors('password');

        // 3. Nonaktifkan admin cabang + password konfirmasi cocok -> sukses, user tetap ada, login ditolak
        $okRes = $this->actingAs($this->superAdmin)->put(route('admins.update', $admin->id), [
            'name'                  => 'Admin Kemutug',
            'email'                 => $this->adminUserA->email,
            'is_active'             => '0',
            'shop_ids'              => [$this->shopA->id, $this->shopB->id],
            'password'              => 'NewSecretPass123!',
            'password_confirmation' => 'NewSecretPass123!',
        ]);
        $okRes->assertRedirect(route('admins.index'));

        $this->assertFalse((bool) $this->adminUserA->fresh()->is_active);
        $this->assertDatabaseHas('admins', ['id' => $admin->id]);

        auth()->logout();
        $loginRes = $this->post(route('login'), [
            'email'    => $this->adminUserA->email,
            'password' => 'NewSecretPass123!',
        ]);
        $loginRes->assertSessionHasErrors('email');
        $this->assertGuest();
    }
}
