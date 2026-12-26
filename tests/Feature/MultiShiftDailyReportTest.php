<?php

namespace Tests\Feature;

use App\Http\Controllers\LabaKotorController;
use App\Models\Corporation;
use App\Models\DailyReport;
use App\Models\Operator;
use App\Models\PayrollSystem;
use App\Models\Price;
use App\Models\ShiftSchedule;
use App\Models\Shop;
use App\Models\User;
use App\Services\PayrollCalculationService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class MultiShiftDailyReportTest extends TestCase
{
    use DatabaseTransactions;

    public function test_five_operators_same_day_reports_chain_stock_and_credit_payroll_per_operator(): void
    {
        $superAdmin = User::create([
            'name'     => 'Super Admin MultiShift',
            'email'    => 'super.multishift@pertashop.test',
            'role'     => 'super-admin',
            'password' => Hash::make('password123'),
        ]);
        $corp = Corporation::create(['nama' => 'PT Multi Shift', 'alamat' => 'Banyumas']);
        $shop = Shop::create([
            'corporation_id'   => $corp->id,
            'nama'             => 'Cabang Multi Shift',
            'kode'             => '4P.SHIFT.01',
            'alamat'           => 'Banyumas',
            'kapasitas'        => 3500,
            'totalisator_awal' => 1000,
            'stik_awal'        => 100,
            'skala'            => 20,
        ]);

        Price::create([
            'shop_id'      => $shop->id,
            'harga_beli'   => 10000,
            'harga_jual'   => 12000,
            'effective_at' => '2026-12-01 00:00:00',
        ]);

        PayrollSystem::create([
            'shop_id'             => $shop->id,
            'nama_sistem'         => 'Komisi Multi Shift',
            'tipe_skema'          => 'komisi_murni',
            'metode_split'        => 'proporsional_jam_kerja',
            'ada_rate_per_liter'  => true,
            'rate_per_liter'      => 100,
            'aktif'               => true,
        ]);

        $operators = [];
        for ($i = 1; $i <= 5; $i++) {
            $u = User::create([
                'name'     => "Operator Shift {$i}",
                'email'    => "op.shift{$i}@pertashop.test",
                'role'     => 'operator',
                'password' => Hash::make('password123'),
            ]);
            $op = Operator::create([
                'user_id' => $u->id,
                'shop_id' => $shop->id,
            ]);
            $operators[] = $op;

            ShiftSchedule::create([
                'shop_id'     => $shop->id,
                'operator_id' => $op->id,
                'tanggal'     => '2026-12-26',
                'shift'       => 'pagi',
                'status'      => 'hadir',
                'jam_kerja'   => 8,
            ]);
        }

        // Masing-masing operator input 1 laporan harian di tanggal yang sama (2026-12-26)
        // Penjualan berbeda: Op1=100L, Op2=150L, Op3=200L, Op4=250L, Op5=300L (Total=1000L)
        $volumes = [100, 150, 200, 250, 300];
        $runningTotalisator = 1000;
        $runningStik = 100.0;

        foreach ($operators as $idx => $op) {
            // Pastikan halaman create membaca totalisator_awal & stik_awal dari shift sebelumnya di hari yang sama
            $createRes = $this->actingAs($superAdmin)->get(route('daily-reports.create', [
                'shop_id'     => $shop->id,
                'operator_id' => $op->id,
                'tanggal'     => '2026-12-26',
            ]));
            $createRes->assertOk();
            $this->assertEqualsWithDelta($runningTotalisator, (float) $createRes->viewData('totalisator_awal'), 0.01);
            $this->assertEqualsWithDelta($runningStik, (float) $createRes->viewData('stik_awal'), 0.01);

            $vol = $volumes[$idx];
            $nextTotalisator = $runningTotalisator + $vol;
            $nextStik = $runningStik - ($vol / 20.0);

            $storeRes = $this->actingAs($superAdmin)->post(route('daily-reports.store'), [
                'shop_id'           => $shop->id,
                'operator_id'       => $op->id,
                'tanggal'           => '2026-12-26',
                'totalisator_awal'  => $runningTotalisator,
                'totalisator_akhir' => $nextTotalisator,
                'stik_awal'         => $runningStik,
                'stik_akhir'        => $nextStik,
                'setor_tunai'       => $vol * 12000,
                'setor_qris'        => 0,
                'setor_transfer'    => 0,
            ]);
            $storeRes->assertRedirect();

            $runningTotalisator = $nextTotalisator;
            $runningStik = $nextStik;
        }

        $this->assertEquals(5, DailyReport::where('shop_id', $shop->id)->whereDate('report_date', '2026-12-26')->count());

        // 1. Sisa Stok Tangki di Dashboard harus mengikuti shift ke-5 (100 - 50 = 50 cm * 20 = 1000 L)
        $dashRes = $this->actingAs($superAdmin)->get(route('dashboard', ['shop_id' => $shop->id]));
        $dashRes->assertOk();
        $stocks = $dashRes->viewData('initial_dashboard')['stocks'];
        $this->assertEqualsWithDelta(1000.0, (float) $stocks['datasets'][0]['data'][0], 0.01);

        // 2. Payroll: setiap operator mendapat liter penjualannya sendiri (100, 150, 200, 250, 300)
        $payroll = app(PayrollCalculationService::class)->estimateRunningPayroll($shop->id, 12, 2026);
        foreach ($operators as $idx => $op) {
            $this->assertEqualsWithDelta(
                (float) $volumes[$idx],
                (float) $payroll['operators'][$op->id]['liter'],
                0.01,
                "Operator {$idx} harus mendapat volume {$volumes[$idx]} L"
            );
        }

        // 3. Laba Kotor: menjumlahkan seluruh penjualan 5 shift = 1000 L
        $summary = LabaKotorController::getSummary((string) $shop->id, '2026-12');
        $this->assertEqualsWithDelta(1000.0, (float) $summary['jumlah_penjualan'], 0.01);
    }
}
