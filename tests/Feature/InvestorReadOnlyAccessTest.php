<?php

namespace Tests\Feature;

use App\Models\Corporation;
use App\Models\Investor;
use App\Models\Operator;
use App\Models\ShiftSchedule;
use App\Models\Shop;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class InvestorReadOnlyAccessTest extends TestCase
{
    use DatabaseTransactions;

    protected User $investorUser;
    protected Shop $investedShop;
    protected Shop $otherShop;
    protected Operator $operator;
    protected ShiftSchedule $schedule;

    protected function setUp(): void
    {
        parent::setUp();

        $corp = Corporation::create([
            'nama'   => 'PT ReadOnly Test',
            'alamat' => 'Banyumas',
        ]);

        $this->investedShop = Shop::create([
            'corporation_id' => $corp->id,
            'nama'           => 'Pertashop Wlahar Wetan Test',
            'kode'           => '4P.33333',
            'alamat'         => 'Wlahar Wetan',
        ]);

        $this->otherShop = Shop::create([
            'corporation_id' => $corp->id,
            'nama'           => 'Pertashop Lain Test',
            'kode'           => '4P.44444',
            'alamat'         => 'Lain',
        ]);

        $this->investorUser = User::create([
            'name'     => 'Investor Eko ReadOnly',
            'email'    => 'investor.ro.test@pertashop.com',
            'role'     => 'investor',
            'password' => Hash::make('password123'),
        ]);

        $investor = Investor::create([
            'user_id' => $this->investorUser->id,
        ]);
        $investor->shops()->attach($this->investedShop->id, [
            'persentase' => 100,
            'nominal'    => 100000000,
        ]);

        $opUser = User::create([
            'name'     => 'VIANDA TEST',
            'email'    => 'vianda.ro.test@pertashop.com',
            'role'     => 'operator',
            'password' => Hash::make('password123'),
        ]);

        $this->operator = Operator::create([
            'user_id' => $opUser->id,
            'shop_id' => $this->investedShop->id,
            'alamat'  => 'Wlahar',
        ]);

        $this->schedule = ShiftSchedule::create([
            'shop_id'     => $this->investedShop->id,
            'operator_id' => $this->operator->id,
            'tanggal'     => '2026-12-16',
            'shift_ke'    => 1,
            'jam_mulai'   => '07:00:00',
            'jam_selesai' => '21:00:00',
            'status'      => 'hadir',
            'keterangan'  => 'TRAINING PS PAGERALANG',
        ]);
    }

    public function test_investor_shift_schedule_index_is_read_only_and_scoped_to_invested_shops(): void
    {
        $response = $this->actingAs($this->investorUser)->get(route('shift-schedules.index', [
            'shop_id' => $this->otherShop->id,
            'bulan'   => '2026-12',
        ]));

        $response->assertOk();
        $response->assertSee('Mode Lihat Saja (Read-Only)');
        $response->assertSee('VIANDA');
        $response->assertDontSee('openEditScheduleModal');
        $response->assertDontSee('openQuickAssignModal');
        $response->assertDontSee('modalEditSchedule');
        $response->assertDontSee('modalQuickAssign');
        $response->assertDontSee('Catat Presensi Harian');
        $response->assertDontSee('Generate Pola Shift Otomatis');
        $response->assertDontSee('Pertashop Lain Test');
    }

    public function test_investor_cannot_mutate_shift_schedules(): void
    {
        $this->actingAs($this->investorUser)
            ->post(route('shift-schedules.store'), [
                'shop_id'     => $this->investedShop->id,
                'operator_id' => $this->operator->id,
                'tanggal'     => '2026-12-17',
                'status'      => 'hadir',
            ])
            ->assertForbidden();

        $this->actingAs($this->investorUser)
            ->put(route('shift-schedules.update', $this->schedule->id), [
                'status' => 'alpha',
            ])
            ->assertForbidden();

        $this->actingAs($this->investorUser)
            ->delete(route('shift-schedules.destroy', $this->schedule->id))
            ->assertForbidden();

        $this->actingAs($this->investorUser)
            ->post(route('shift-schedules.bulk'), [
                'shop_id'     => $this->investedShop->id,
                'operator_id' => $this->operator->id,
                'bulan'       => '2026-12',
            ])
            ->assertForbidden();

        $this->actingAs($this->investorUser)
            ->post(route('shift-schedules.swap', $this->schedule->id), [
                'operator_pengganti_id' => $this->operator->id,
                'alasan'                => 'izin',
            ])
            ->assertForbidden();
    }

    public function test_investor_cannot_mutate_operators_shops_monthly_reports_or_laba_bersih(): void
    {
        $this->actingAs($this->investorUser)
            ->post(route('operators.toggle-status', $this->operator->id))
            ->assertForbidden();

        $this->actingAs($this->investorUser)
            ->get(route('shops.create'))
            ->assertForbidden();

        $this->actingAs($this->investorUser)
            ->get(route('shops.edit', $this->investedShop->id))
            ->assertForbidden();

        $this->actingAs($this->investorUser)
            ->delete(route('shops.destroy', $this->investedShop->id))
            ->assertForbidden();

        $this->actingAs($this->investorUser)
            ->get(route('monthly-reports.create'))
            ->assertForbidden();

        $this->actingAs($this->investorUser)
            ->post(route('laba-bersih.alokasi-modal', [
                'shop_id'    => $this->investedShop->id,
                'year_month' => '2026-12',
            ]), ['persentase_alokasi_modal' => 10])
            ->assertForbidden();

        $this->actingAs($this->investorUser)
            ->post('/api/toggle-status/operator/' . $this->operator->id, ['is_active' => 0])
            ->assertForbidden();
    }
}
