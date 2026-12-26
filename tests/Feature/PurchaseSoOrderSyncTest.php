<?php

namespace Tests\Feature;

use App\Models\Corporation;
use App\Models\Shop;
use App\Models\SoOrder;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PurchaseSoOrderSyncTest extends TestCase
{
    use DatabaseTransactions;

    protected User $superAdmin;
    protected Shop $shop;
    protected Supplier $supplier;

    protected function setUp(): void
    {
        parent::setUp();

        $this->superAdmin = User::create([
            'name'     => 'Super Admin Sync',
            'email'    => 'superadmin.sync@pertashop.test',
            'role'     => 'super-admin',
            'password' => Hash::make('password123'),
        ]);

        $corp = Corporation::create([
            'nama'   => 'PT Sync Test',
            'alamat' => 'Banyumas',
        ]);

        $this->shop = Shop::create([
            'corporation_id' => $corp->id,
            'nama'           => 'Kemutug Sync',
            'kode'           => '4P.SYNC.01',
            'alamat'         => 'Kemutug',
        ]);

        $this->supplier = Supplier::create([
            'nama'   => 'PT Pertamina Patra Niaga',
            'alamat' => 'Cilacap',
        ]);
    }

    public function test_creating_purchase_auto_syncs_to_so_order_and_trip(): void
    {
        $res = $this->actingAs($this->superAdmin)->post(route('purchases.store'), [
            'shop_id'       => $this->shop->id,
            'purchase_date' => '2026-12-22',
            'supplier_id'   => $this->supplier->id,
            'no_so'         => 'SO-SYNC-001',
            'no_lo'         => 'LO-SYNC-001',
            'volume'        => 2000,
            'total_bayar'   => 24000000,
        ]);

        $res->assertRedirect(route('purchases.index'));

        $this->assertDatabaseHas('purchases', [
            'shop_id' => $this->shop->id,
            'no_so'   => 'SO-SYNC-001',
            'no_lo'   => 'LO-SYNC-001',
            'volume'  => 2000,
        ]);

        $this->assertDatabaseHas('so_orders', [
            'shop_id'              => $this->shop->id,
            'so_number'            => 'SO-SYNC-001',
            'lo_number'            => 'LO-SYNC-001',
            'total_quantity_liter' => 2000,
            'total_trips'          => 1,
        ]);

        $soOrder = SoOrder::where('so_number', 'SO-SYNC-001')->firstOrFail();
        $this->assertCount(1, $soOrder->trips);
    }

    public function test_creating_multi_trip_so_order_auto_syncs_to_purchase(): void
    {
        $res = $this->actingAs($this->superAdmin)->post(route('so-orders.store'), [
            'shop_id'              => $this->shop->id,
            'order_date'           => '2026-12-22',
            'supplier_id'          => $this->supplier->id,
            'so_number'            => 'SO-MULTI-002',
            'lo_number'            => 'LO-MULTI-002',
            'total_quantity_liter' => 4000,
            'total_amount'         => 48000000,
            'total_trips'          => 2,
            'trips'                => [
                ['estimated_delivery_date' => '2026-12-22', 'quantity_liter' => 2000],
                ['estimated_delivery_date' => '2026-12-24', 'quantity_liter' => 2000],
            ],
        ]);

        $res->assertRedirect(route('so-orders.index'));

        $this->assertDatabaseHas('so_orders', [
            'shop_id'     => $this->shop->id,
            'so_number'   => 'SO-MULTI-002',
            'total_trips' => 2,
        ]);

        $this->assertDatabaseHas('purchases', [
            'shop_id'     => $this->shop->id,
            'no_so'       => 'SO-MULTI-002',
            'no_lo'       => 'LO-MULTI-002',
            'volume'      => 4000,
            'total_bayar' => 48000000,
        ]);
    }

    public function test_so_order_6_trips_rounding_tolerance_auto_adjusts_last_trip_to_exact_4000(): void
    {
        $res = $this->actingAs($this->superAdmin)->post(route('so-orders.store'), [
            'shop_id'              => $this->shop->id,
            'order_date'           => '2026-12-22',
            'supplier_id'          => $this->supplier->id,
            'so_number'            => 'SO-ROUND-006',
            'lo_number'            => 'LO-ROUND-006',
            'total_quantity_liter' => 4000,
            'total_amount'         => 48000000,
            'total_trips'          => 6,
            'trips'                => array_fill(0, 6, [
                'estimated_delivery_date' => '2026-12-22',
                'quantity_liter'          => 666.67,
            ]),
        ]);

        $res->assertRedirect(route('so-orders.index'));

        $soOrder = SoOrder::where('so_number', 'SO-ROUND-006')->firstOrFail();
        $this->assertCount(6, $soOrder->trips);
        $this->assertEqualsWithDelta(4000.0, (float) $soOrder->trips->sum('quantity_liter'), 0.001);
        $this->assertEqualsWithDelta(666.65, (float) $soOrder->trips->sortBy('trip_number')->last()->quantity_liter, 0.001);
    }

    public function test_so_order_update_flexibly_adjusts_pending_trips_when_first_trip_is_received(): void
    {
        $soOrder = SoOrder::create([
            'shop_id'              => $this->shop->id,
            'order_date'           => '2026-12-22',
            'supplier_id'          => $this->supplier->id,
            'so_number'            => 'SO-FLEX-001',
            'lo_number'            => 'LO-FLEX-001',
            'total_quantity_liter' => 4000,
            'total_amount'         => 48000000,
            'total_trips'          => 3,
            'status'               => 'PARTIAL',
        ]);

        $soOrder->trips()->create([
            'trip_number'             => 1,
            'estimated_delivery_date' => '2026-12-22',
            'quantity_liter'          => 3000,
            'status'                  => 'RECEIVED',
        ]);
        $soOrder->trips()->create([
            'trip_number'             => 2,
            'estimated_delivery_date' => '2026-12-23',
            'quantity_liter'          => 500,
            'status'                  => 'PENDING',
        ]);
        $soOrder->trips()->create([
            'trip_number'             => 3,
            'estimated_delivery_date' => '2026-12-24',
            'quantity_liter'          => 500,
            'status'                  => 'PENDING',
        ]);

        $res = $this->actingAs($this->superAdmin)->put(route('so-orders.update', $soOrder), [
            'shop_id'              => $this->shop->id,
            'order_date'           => '2026-12-22',
            'supplier_id'          => $this->supplier->id,
            'so_number'            => 'SO-FLEX-001',
            'lo_number'            => 'LO-FLEX-001',
            'total_quantity_liter' => 4000,
            'total_amount'         => 48000000,
            'total_trips'          => 2,
            'trips'                => [
                ['estimated_delivery_date' => '2026-12-22', 'quantity_liter' => 3000],
                ['estimated_delivery_date' => '2026-12-25', 'quantity_liter' => 1000],
            ],
        ]);

        $res->assertRedirect(route('so-orders.index'));

        $soOrder->refresh();
        $this->assertEquals(2, $soOrder->total_trips);
        $this->assertCount(2, $soOrder->trips);
        $this->assertEquals('RECEIVED', $soOrder->trips->where('trip_number', 1)->first()->status);
        $this->assertEqualsWithDelta(1000.0, (float) $soOrder->trips->where('trip_number', 2)->first()->quantity_liter, 0.001);
    }
}
