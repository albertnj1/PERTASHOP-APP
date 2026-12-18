<?php

namespace Tests\Feature;

use App\Http\Controllers\PayrollSystemController;
use App\Models\Corporation;
use App\Models\PayrollSystem;
use App\Models\Shop;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PayrollSystemManagementTest extends TestCase
{
    use DatabaseTransactions;

    protected User $superAdmin;
    protected Shop $shop;

    protected function setUp(): void
    {
        parent::setUp();

        $this->superAdmin = User::create([
            'name'     => 'Super Admin Payroll Test',
            'email'    => 'payroll.admin.test@pertashop.com',
            'role'     => 'super-admin',
            'password' => Hash::make('password123'),
        ]);

        $corp = Corporation::create([
            'nama'   => 'PT Test Payroll',
            'alamat' => 'Banyumas',
        ]);

        $this->shop = Shop::create([
            'corporation_id' => $corp->id,
            'nama'           => 'Pertashop Sumingkir Test',
            'kode'           => '4P.99999',
            'alamat'         => 'Sumingkir',
        ]);
    }

    public function test_ensure_payroll_schema_verifies_required_columns(): void
    {
        PayrollSystemController::ensurePayrollSchema();

        $this->assertTrue(Schema::hasColumn('payroll_systems', 'tipe_skema'));
        $this->assertTrue(Schema::hasColumn('payroll_systems', 'ada_rate_per_liter'));
        $this->assertTrue(Schema::hasColumn('payroll_systems', 'standar_hari_kerja'));
        $this->assertTrue(Schema::hasColumn('payroll_systems', 'rate_transport_per_hari'));
        $this->assertTrue(Schema::hasColumn('payroll_systems', 'metode_potongan_alpha'));
        $this->assertTrue(Schema::hasColumn('payroll_details', 'uang_transport'));
        $this->assertTrue(Schema::hasColumn('payroll_details', 'thr'));
        $this->assertTrue(Schema::hasColumn('payroll_details', 'kurang_setoran'));
        $this->assertTrue(Schema::hasColumn('payroll_details', 'sisa_kurang_bayar'));
        $this->assertTrue(Schema::hasTable('payroll_detail_items'));
    }

    public function test_super_admin_can_create_and_update_payroll_system_including_deactivating(): void
    {
        $response = $this->actingAs($this->superAdmin)->post(route('payroll-systems.store'), [
            'shop_id'                 => $this->shop->id,
            'nama_sistem'             => 'Skema Hibrid Sumingkir',
            'tipe_skema'              => 'hibrid',
            'rate_per_liter'          => 200,
            'nominal_gaji_pokok'      => 1500000,
            'rate_transport_per_hari' => 15000,
            'potongan_per_hari_alpha' => 50000,
            'metode_potongan_alpha'   => 'nominal_tetap',
            'perlakuan_losses_gain'   => 'losses_only',
            'metode_split'            => 'proporsional_jam_kerja',
            'standar_hari_kerja'      => 26,
            'aktif'                   => '1',
        ]);

        $response->assertRedirect(route('payroll-systems.index'));

        $system = PayrollSystem::where('shop_id', $this->shop->id)
            ->where('nama_sistem', 'Skema Hibrid Sumingkir')
            ->firstOrFail();

        $this->assertSame('hibrid', $system->tipe_skema);
        $this->assertTrue($system->ada_rate_per_liter);
        $this->assertTrue($system->ada_gaji_pokok);
        $this->assertTrue($system->aktif);

        // Simulasi uncheck switch 'aktif' di form edit (hidden input mengirim '0')
        $updateResponse = $this->actingAs($this->superAdmin)->put(route('payroll-systems.update', $system->id), [
            'shop_id'                 => $this->shop->id,
            'nama_sistem'             => 'Skema Gaji Pokok Nonaktif',
            'tipe_skema'              => 'gaji_pokok_murni',
            'rate_per_liter'          => 0,
            'nominal_gaji_pokok'      => 2000000,
            'rate_transport_per_hari' => 0,
            'potongan_per_hari_alpha' => 0,
            'metode_potongan_alpha'   => 'prorata_gaji_pokok',
            'perlakuan_losses_gain'   => 'abaikan_losses_gain',
            'metode_split'            => 'flat_bulanan_prorata_hari',
            'standar_hari_kerja'      => 25,
            'aktif'                   => '0',
        ]);

        $updateResponse->assertRedirect(route('payroll-systems.index'));

        $system->refresh();
        $this->assertSame('gaji_pokok_murni', $system->tipe_skema);
        $this->assertFalse($system->ada_rate_per_liter);
        $this->assertTrue($system->ada_gaji_pokok);
        $this->assertFalse($system->aktif);
        $this->assertSame('flat_bulanan_prorata_hari', $system->metode_split);
        $this->assertSame(25, $system->standar_hari_kerja);
    }

    public function test_index_and_create_and_by_shop_pages_render_ok(): void
    {
        PayrollSystem::create([
            'shop_id'                 => $this->shop->id,
            'nama_sistem'             => 'Skema Aktif Test',
            'tipe_skema'              => 'komisi_murni',
            'rate_per_liter'          => 200,
            'nominal_gaji_pokok'      => null,
            'potongan_per_hari_alpha' => 0,
            'perlakuan_losses_gain'   => 'losses_only',
            'metode_split'            => 'per_hari_penuh',
            'aktif'                   => true,
        ]);

        $this->actingAs($this->superAdmin)
            ->get(route('payroll-systems.index'))
            ->assertOk();

        $this->actingAs($this->superAdmin)
            ->get(route('payroll-systems.create'))
            ->assertOk();

        $this->actingAs($this->superAdmin)
            ->getJson(route('payroll-systems.by-shop', $this->shop->id))
            ->assertOk()
            ->assertJsonFragment(['nama_sistem' => 'Skema Aktif Test', 'tipe_skema' => 'komisi_murni']);
    }
}
