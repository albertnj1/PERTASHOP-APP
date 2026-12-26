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

class RainPendingStikTest extends TestCase
{
    use DatabaseTransactions;

    public function test_pageralang_rain_pending_stik_and_request_edit_lifecycle(): void
    {
        $superAdmin = User::create([
            'name'     => 'Super Admin Rain',
            'email'    => 'super.rain@pertashop.test',
            'role'     => 'super-admin',
            'password' => Hash::make('password123'),
        ]);
        $corp = Corporation::create(['nama' => 'PT Rain Test', 'alamat' => 'Banyumas']);

        $pageralang = Shop::create([
            'corporation_id'   => $corp->id,
            'nama'             => 'Pageralang',
            'kode'             => '4P.53164',
            'alamat'           => 'Pageralang',
            'kapasitas'        => 3500,
            'totalisator_awal' => 1000,
            'stik_awal'        => 100,
            'skala'            => 20,
        ]);

        $kemutug = Shop::create([
            'corporation_id'   => $corp->id,
            'nama'             => 'Kemutug Lor',
            'kode'             => '4P.53143',
            'alamat'           => 'Kemutug',
            'kapasitas'        => 3500,
            'totalisator_awal' => 1000,
            'stik_awal'        => 100,
            'skala'            => 20,
        ]);

        $opUser = User::create([
            'name'     => 'Operator Pageralang',
            'email'    => 'op.pageralang@pertashop.test',
            'role'     => 'operator',
            'password' => Hash::make('password123'),
        ]);
        $operator = Operator::create([
            'user_id' => $opUser->id,
            'shop_id' => $pageralang->id,
        ]);

        Price::create([
            'shop_id'      => $pageralang->id,
            'harga_beli'   => 10000,
            'harga_jual'   => 12000,
            'effective_at' => '2026-12-01 00:00:00',
        ]);

        // 1. Opsi hujan hanya muncul di Pageralang / Kalibenda, tidak di Kemutug Lor
        $this->actingAs($superAdmin)->get(route('daily-reports.create', ['shop_id' => $pageralang->id]))
            ->assertOk()
            ->assertViewHas('isRainOptionShop', true);
        $this->actingAs($superAdmin)->get(route('daily-reports.create', ['shop_id' => $kemutug->id]))
            ->assertOk()
            ->assertViewHas('isRainOptionShop', false);

        // 2. Operator Pageralang input laporan dengan opsi "Hari ini sedang hujan" tanpa stik_akhir
        $this->flushSession();
        $resStore = $this->actingAs($opUser)->post(route('daily-reports.store'), [
            'totalisator_awal'     => 1000,
            'totalisator_akhir'    => 1100,
            'stik_awal'            => 100,
            'is_rain_pending_stik' => 1,
            'setor_tunai'          => 1200000,
        ]);
        $resStore->assertSessionHasNoErrors();
        $resStore->assertRedirect(route('daily-reports.index'));

        $report = DailyReport::where('shop_id', $pageralang->id)->latest('id')->firstOrFail();
        $this->assertTrue((bool) $report->is_rain_pending_stik);
        // Stok akhir aktual mengikuti stok teoritis (2000 - 100 = 1900 L) dan losses/gain = 0
        $this->assertEqualsWithDelta(1900.0, (float) $report->stok_akhir_aktual, 0.01);
        $this->assertEqualsWithDelta(0.0, (float) $report->losses_gain, 0.01);

        // 3. Operator mengajukan Request Edit Stik (hanya boleh jika is_rain_pending_stik = true)
        $resReq = $this->actingAs($opUser)->postJson(route('daily-reports.request-rain-edit', $report), [
            'catatan' => 'Sudah cerah, siap ukur stik.',
        ]);
        $resReq->assertOk();
        $report->refresh();
        $this->assertNotNull($report->rain_edit_requested_at);

        // 4. Super Admin mengedit laporan & mengisi stik akhir aktual (melepas centang hujan)
        $this->flushSession();
        $resUpdate = $this->actingAs($superAdmin)->put(route('daily-reports.update', $report), [
            'totalisator_awal'  => 1000,
            'totalisator_akhir' => 1100,
            'stik_awal'         => 100,
            'stik_akhir'        => 94, // 94 * 20 = 1880 L -> losses -20 L
            'setor_tunai'       => 1200000,
        ]);
        $resUpdate->assertSessionHasNoErrors();
        $resUpdate->assertRedirect(route('daily-reports.index'));

        $report->refresh();
        $this->assertFalse((bool) $report->is_rain_pending_stik);
        $this->assertNull($report->rain_edit_requested_at);
        $this->assertEqualsWithDelta(1880.0, (float) $report->stok_akhir_aktual, 0.01);
        $this->assertEqualsWithDelta(-20.0, (float) $report->losses_gain, 0.01);

        // 5. Setelah diedit & dikirim kembali, request edit sudah tidak bisa dilakukan lagi
        $this->flushSession();
        $resReqAfter = $this->actingAs($opUser)->postJson(route('daily-reports.request-rain-edit', $report));
        $resReqAfter->assertStatus(422);
    }
}
