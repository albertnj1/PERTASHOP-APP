<?php

namespace Tests\Feature;

use App\Models\Corporation;
use App\Models\DailyReport;
use App\Models\Operator;
use App\Models\Price;
use App\Models\Shop;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DailyReportMidnightLockTest extends TestCase
{
    use DatabaseTransactions;

    protected User $superAdmin;
    protected User $operatorUser;
    protected Shop $shop;
    protected Operator $operator;
    protected Price $price;

    protected function setUp(): void
    {
        parent::setUp();

        $this->superAdmin = User::create([
            'name'     => 'Super Admin Lock',
            'email'    => 'superadmin.lock@pertashop.test',
            'role'     => 'super-admin',
            'password' => Hash::make('password123'),
        ]);

        $corp = Corporation::create([
            'nama'   => 'PT Lock Test',
            'alamat' => 'Banyumas',
        ]);

        $this->shop = Shop::create([
            'corporation_id' => $corp->id,
            'nama'           => 'Kemutug Lock',
            'kode'           => '4P.LOCK.01',
            'alamat'         => 'Kemutug',
        ]);

        $this->operatorUser = User::create([
            'name'     => 'Operator Lock',
            'email'    => 'op.lock@pertashop.test',
            'role'     => 'operator',
            'password' => Hash::make('password123'),
        ]);

        $this->operator = Operator::create([
            'user_id' => $this->operatorUser->id,
            'shop_id' => $this->shop->id,
            'no_hp'   => '081234567890',
        ]);

        $this->price = Price::create([
            'shop_id'      => $this->shop->id,
            'harga_beli'   => 12000,
            'harga_jual'   => 14000,
            'effective_at' => now()->subDays(5)->format('Y-m-d 00:00:00'),
        ]);
    }

    public function test_operator_can_edit_same_day_report_but_blocked_after_midnight_while_super_admin_allowed(): void
    {
        $todayReport = DailyReport::create([
            'shop_id'                   => $this->shop->id,
            'operator_id'               => $this->operator->id,
            'price_id'                  => $this->price->id,
            'volume_penjualan_aktual'   => 100,
            'volume_penjualan_teoritis' => 100,
            'rupiah_penjualan'          => 1400000,
            'disetorkan'                => 1400000,
            'losses_gain'               => 0,
            'selisih_setoran'           => 0,
            'totalisator_awal'          => 1000,
            'totalisator_akhir'         => 1100,
            'stik_awal'                 => 100,
            'stik_akhir'                => 100,
            'report_date'               => now('Asia/Jakarta')->format('Y-m-d'),
            'created_at'                => now('Asia/Jakarta'),
        ]);

        $yesterdayReport = DailyReport::create([
            'shop_id'                   => $this->shop->id,
            'operator_id'               => $this->operator->id,
            'price_id'                  => $this->price->id,
            'volume_penjualan_aktual'   => 100,
            'volume_penjualan_teoritis' => 100,
            'rupiah_penjualan'          => 1400000,
            'disetorkan'                => 1400000,
            'losses_gain'               => 0,
            'selisih_setoran'           => 0,
            'totalisator_awal'          => 900,
            'totalisator_akhir'         => 1000,
            'stik_awal'                 => 100,
            'stik_akhir'                => 100,
            'report_date'               => now('Asia/Jakarta')->subDay()->format('Y-m-d'),
            'created_at'                => now('Asia/Jakarta')->subDay(),
        ]);

        // Hari ini sebelum 23:59 -> Operator bisa buka edit
        $this->actingAs($this->operatorUser)
            ->get(route('daily-reports.edit', $todayReport->id))
            ->assertOk();

        // Kemarin (> 23:59) -> Operator ditolak (403) untuk edit & hapus
        $this->actingAs($this->operatorUser)
            ->get(route('daily-reports.edit', $yesterdayReport->id))
            ->assertStatus(403);

        $this->actingAs($this->operatorUser)
            ->delete(route('daily-reports.destroy', $yesterdayReport->id))
            ->assertStatus(403);

        // Kemarin (> 23:59) -> Super Admin tetap bisa mengedit
        $this->flushSession();
        $this->actingAs($this->superAdmin)
            ->get(route('daily-reports.edit', $yesterdayReport->id))
            ->assertOk();
    }
}
