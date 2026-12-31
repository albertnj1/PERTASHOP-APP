<?php

namespace Tests\Feature;

use App\Models\Corporation;
use App\Models\DailyReport;
use App\Models\Operator;
use App\Models\OvertimeRequest;
use App\Models\PayrollSystem;
use App\Models\Price;
use App\Models\ShiftSchedule;
use App\Models\Shop;
use App\Models\User;
use App\Services\PayrollCalculationService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class OvertimeRequestTest extends TestCase
{
    use DatabaseTransactions;

    protected User $superAdmin;
    protected User $operatorUser;
    protected Shop $shop;
    protected Operator $operator;
    protected PayrollSystem $payrollSystem;

    protected function setUp(): void
    {
        parent::setUp();

        $this->superAdmin = User::create([
            'name' => 'Super Admin Lembur',
            'email' => 'superadmin.lembur@pertashop.test',
            'role' => 'super-admin',
            'password' => Hash::make('password123'),
        ]);

        $corp = Corporation::create([
            'nama' => 'PT Lembur Test',
            'alamat' => 'Banyumas',
        ]);

        $this->shop = Shop::create([
            'corporation_id' => $corp->id,
            'nama' => 'Kemutug Lor Test',
            'kode' => '4P.LEM.01',
            'alamat' => 'Kemutug',
        ]);

        $this->operatorUser = User::create([
            'name' => 'Operator Lembur',
            'email' => 'operator.lembur@pertashop.test',
            'role' => 'operator',
            'password' => Hash::make('password123'),
        ]);

        $this->operator = Operator::create([
            'user_id' => $this->operatorUser->id,
            'shop_id' => $this->shop->id,
            'no_hp' => '081234567890',
        ]);

        $this->payrollSystem = PayrollSystem::create([
            'shop_id' => $this->shop->id,
            'nama_sistem' => 'Sistem Hibrid Test',
            'tipe_skema' => 'hibrid',
            'ada_gaji_pokok' => true,
            'nominal_gaji_pokok' => 2600000, // Juni 2026: 30 hari - 4 libur = 26 HK -> 100.000/hari -> 12.500/jam
            'jatah_libur' => 4,
            'ada_rate_per_liter' => true,
            'rate_per_liter' => 100,
            'aktif' => true,
        ]);

        $price = Price::create([
            'shop_id' => $this->shop->id,
            'harga_beli' => 12000,
            'harga_jual' => 14000,
            'effective_at' => '2026-06-01 00:00:00',
        ]);

        DailyReport::create([
            'shop_id' => $this->shop->id,
            'operator_id' => $this->operator->id,
            'price_id' => $price->id,
            'volume_penjualan_aktual' => 500,
            'volume_penjualan_teoritis' => 500,
            'rupiah_penjualan' => 7000000,
            'disetorkan' => 7000000,
            'setor_tunai' => 7000000,
            'losses_gain' => 0,
            'selisih_setoran' => 0,
            'totalisator_awal' => 1000,
            'totalisator_akhir' => 1500,
            'stik_awal' => 100,
            'stik_akhir' => 100,
            'created_at' => '2026-06-10 10:00:00',
        ]);

        // Shift 12 jam (> 8 jam) tanpa izin/penugasan lembur
        ShiftSchedule::create([
            'shop_id' => $this->shop->id,
            'operator_id' => $this->operator->id,
            'tanggal' => '2026-06-10',
            'shift_ke' => 1,
            'jam_mulai' => '07:00',
            'jam_selesai' => '19:00',
            'status' => 'hadir',
        ]);
    }

    public function test_working_over_8_hours_without_assignment_or_approved_request_counts_zero_overtime(): void
    {
        $service = app(PayrollCalculationService::class);
        $period = $service->generate($this->shop->id, 6, 2026, $this->superAdmin->id);

        $detail = $period->details()->where('operator_id', $this->operator->id)->firstOrFail();

        $this->assertEquals(0.0, (float) $detail->lembur);
        $this->assertEquals(0.0, (float) $detail->lembur_hari_raya);
    }

    public function test_operator_request_only_counts_after_super_admin_approval(): void
    {
        // 1. Operator mengajukan izin lembur 4 jam biasa
        $response = $this->actingAs($this->operatorUser)->post(route('overtime-requests.store'), [
            'tanggal' => '2026-06-10',
            'jam_lembur' => 4,
            'jenis' => 'biasa',
            'alasan' => 'Bongkar DO sore',
        ]);
        $response->assertRedirect();

        $ot = OvertimeRequest::where('operator_id', $this->operator->id)->firstOrFail();
        $this->assertEquals('pending', $ot->status);
        $this->assertEquals('pengajuan_operator', $ot->sumber);

        // 2. Saat masih pending, payroll tidak menghitung lembur
        $service = app(PayrollCalculationService::class);
        $periodPending = $service->generate($this->shop->id, 6, 2026, $this->superAdmin->id);
        $detailPending = $periodPending->details()->where('operator_id', $this->operator->id)->firstOrFail();
        $this->assertEquals(0.0, (float) $detailPending->lembur);

        // 3. Super Admin menyetujui pengajuan dengan menyesuaikan jam_lembur ke 3.5 jam
        $this->flushSession();
        $approveResponse = $this->actingAs($this->superAdmin)->post(route('overtime-requests.approve', $ot), [
            'jam_lembur'    => 3.5,
            'catatan_admin' => 'Disetujui sesuai jam aktual 3.5 jam',
        ]);
        $approveResponse->assertRedirect();
        $ot->refresh();
        $this->assertEquals('approved', $ot->status);
        $this->assertEquals(3.5, (float) $ot->jam_lembur);

        // 4. Payroll menghitung lembur: rateJam = (2.600.000 / 26) / 8 = 12.500 * 3.5 = 43.750
        $periodApproved = $service->generate($this->shop->id, 6, 2026, $this->superAdmin->id);
        $detailApproved = $periodApproved->details()->where('operator_id', $this->operator->id)->firstOrFail();
        $this->assertEquals(43750.0, (float) $detailApproved->lembur);
    }

    public function test_super_admin_direct_assignment_is_immediately_approved_and_counted_in_payroll(): void
    {
        $response = $this->actingAs($this->superAdmin)->post(route('overtime-requests.store'), [
            'operator_id' => $this->operator->id,
            'tanggal' => '2026-06-15',
            'jam_lembur' => 2,
            'jenis' => 'hari_raya',
            'alasan' => 'Piket hari raya',
        ]);
        $response->assertRedirect();

        $ot = OvertimeRequest::where('operator_id', $this->operator->id)->firstOrFail();
        $this->assertEquals('approved', $ot->status);
        $this->assertEquals('penugasan_admin', $ot->sumber);

        $service = app(PayrollCalculationService::class);
        $period = $service->generate($this->shop->id, 6, 2026, $this->superAdmin->id);
        $detail = $period->details()->where('operator_id', $this->operator->id)->firstOrFail();

        // rateJam = 12.500 * 2 = 25.000
        $this->assertEquals(0.0, (float) $detail->lembur);
        $this->assertEquals(25000.0, (float) $detail->lembur_hari_raya);
    }

    public function test_operator_cannot_approve_or_reject_overtime_request(): void
    {
        $ot = OvertimeRequest::create([
            'shop_id' => $this->shop->id,
            'operator_id' => $this->operator->id,
            'tanggal' => '2026-06-10',
            'jam_lembur' => 3,
            'jenis' => 'biasa',
            'sumber' => 'pengajuan_operator',
            'status' => 'pending',
            'alasan' => 'Lembur malam',
            'requested_by' => $this->operatorUser->id,
        ]);

        $this->actingAs($this->operatorUser)
            ->post(route('overtime-requests.approve', $ot))
            ->assertStatus(403);

        $this->actingAs($this->operatorUser)
            ->post(route('overtime-requests.reject', $ot))
            ->assertStatus(403);
    }
}
