<?php

namespace Tests\Feature;

use App\Models\Corporation;
use App\Models\Operator;
use App\Models\ShiftSchedule;
use App\Models\Shop;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ShiftSchedulePresensiTest extends TestCase
{
    use DatabaseTransactions;

    protected User $superAdmin;
    protected User $operatorUser;
    protected Shop $shop;
    protected Operator $operator;

    protected function setUp(): void
    {
        parent::setUp();

        $this->superAdmin = User::create([
            'name'     => 'Super Admin Presensi',
            'email'    => 'superadmin.presensi@pertashop.test',
            'role'     => 'super-admin',
            'password' => Hash::make('password123'),
        ]);

        $corp = Corporation::create([
            'nama'   => 'PT Presensi Test',
            'alamat' => 'Banyumas',
        ]);

        $this->shop = Shop::create([
            'corporation_id'     => $corp->id,
            'nama'               => 'Wlahar Wetan Test',
            'kode'               => '4P.PRES.01',
            'alamat'             => 'Wlahar Wetan',
            'latitude'           => -7.4500000,
            'longitude'          => 109.2500000,
            'radius_absen_meter' => 50,
        ]);

        $this->operatorUser = User::create([
            'name'     => 'Ayu Operator',
            'email'    => 'ayu.presensi@pertashop.test',
            'role'     => 'operator',
            'password' => Hash::make('password123'),
        ]);

        $this->operator = Operator::create([
            'user_id' => $this->operatorUser->id,
            'shop_id' => $this->shop->id,
            'no_hp'   => '081234567890',
        ]);
    }

    public function test_super_admin_can_save_monthly_matrix_with_p_s_l_x_t_codes(): void
    {
        $response = $this->actingAs($this->superAdmin)->post(route('shift-schedules.bulk-matrix'), [
            'shop_id' => $this->shop->id,
            'bulan'   => '2026-12',
            'matrix'  => [
                $this->operator->id => [
                    '2026-12-20' => 'X',
                    '2026-12-21' => 'P',
                    '2026-12-22' => 'S',
                    '2026-12-26' => 'L',
                    '2026-12-16' => 'T',
                ],
            ],
        ]);

        $response->assertRedirect();

        $this->assertDatabaseHas('shift_schedules', [
            'shop_id'     => $this->shop->id,
            'operator_id' => $this->operator->id,
            'tanggal'     => '2026-12-21',
            'kode_shift'  => 'P',
            'status'      => 'dijadwalkan',
        ]);
        $this->assertDatabaseHas('shift_schedules', [
            'shop_id'     => $this->shop->id,
            'operator_id' => $this->operator->id,
            'tanggal'     => '2026-12-20',
            'kode_shift'  => 'X',
            'status'      => 'libur',
        ]);
        $this->assertDatabaseHas('shift_schedules', [
            'shop_id'     => $this->shop->id,
            'operator_id' => $this->operator->id,
            'tanggal'     => '2026-12-16',
            'kode_shift'  => 'T',
            'status'      => 'training',
        ]);
    }

    public function test_operator_presensi_hadir_within_50m_with_photo_succeeds(): void
    {
        Storage::fake('public');

        // Titik operator ~11 meter dari -7.4500000, 109.2500000, akurasi ±10m (11 + 10 <= 50)
        $response = $this->actingAs($this->operatorUser)->post(route('operator.presensi.store'), [
            'tanggal'         => '2026-12-22',
            'presensi_status' => 'hadir',
            'foto_bukti'      => UploadedFile::fake()->image('bukti_hadir.jpg', 600, 600),
            'latitude'        => -7.4501000,
            'longitude'       => 109.2500000,
            'accuracy'        => 10,
            'samples'         => 3,
            'timestamp'       => now()->getTimestampMs(),
            'catatan'         => 'Hadir tepat waktu',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $sch = ShiftSchedule::where('operator_id', $this->operator->id)
            ->whereDate('tanggal', '2026-12-22')
            ->firstOrFail();

        $this->assertEquals('hadir', $sch->status);
        $this->assertEquals('hadir', $sch->presensi_status);
        $this->assertEquals('accepted_within_radius', $sch->location_validation_status);
        $this->assertEquals(3, (int) $sch->gps_sample_count);
        $this->assertEquals(10.0, (float) $sch->gps_accuracy);
        $this->assertNotNull($sch->gps_captured_at);
        $this->assertNotNull($sch->foto_bukti);
        $this->assertNotNull($sch->presensi_at);
        $this->assertLessThanOrEqual(50, (int) $sch->presensi_distance_m);
        Storage::disk('public')->assertExists($sch->foto_bukti);
    }

    public function test_operator_presensi_hadir_outside_50m_is_rejected(): void
    {
        Storage::fake('public');

        // Titik operator ~555 meter dari Pertashop (-7.4550000 vs -7.4500000)
        $response = $this->actingAs($this->operatorUser)->post(route('operator.presensi.store'), [
            'tanggal'         => '2026-12-22',
            'presensi_status' => 'hadir',
            'foto_bukti'      => UploadedFile::fake()->image('bukti_jauh.jpg', 600, 600),
            'latitude'        => -7.4550000,
            'longitude'       => 109.2500000,
            'accuracy'        => 10,
            'samples'         => 3,
            'timestamp'       => now()->getTimestampMs(),
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('error');

        $this->assertDatabaseMissing('shift_schedules', [
            'operator_id'     => $this->operator->id,
            'presensi_status' => 'hadir',
        ]);
    }

    public function test_operator_izin_outside_50m_records_photo_and_location(): void
    {
        Storage::fake('public');

        $response = $this->actingAs($this->operatorUser)->post(route('operator.presensi.store'), [
            'tanggal'         => '2026-12-23',
            'presensi_status' => 'izin',
            'foto_bukti'      => UploadedFile::fake()->image('surat_izin.jpg', 600, 600),
            'latitude'        => -7.4600000,
            'longitude'       => 109.2600000,
            'accuracy'        => 25,
            'samples'         => 1,
            'timestamp'       => now()->getTimestampMs(),
            'catatan'         => 'Izin keperluan keluarga',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $sch = ShiftSchedule::where('operator_id', $this->operator->id)
            ->whereDate('tanggal', '2026-12-23')
            ->firstOrFail();

        $this->assertEquals('izin', $sch->status);
        $this->assertEquals('izin', $sch->presensi_status);
        $this->assertEquals('exempted_non_onsite', $sch->location_validation_status);
        $this->assertNotNull($sch->foto_bukti);
        $this->assertGreaterThan(50, (int) $sch->presensi_distance_m);
    }

    public function test_operator_presensi_rejects_poor_accuracy_insufficient_samples_stale_timestamp_and_boundary_overlap(): void
    {
        Storage::fake('public');

        // 1. Akurasi > 30m ditolak
        $respPoor = $this->actingAs($this->operatorUser)->post(route('operator.presensi.store'), [
            'tanggal'         => '2026-12-24',
            'presensi_status' => 'hadir',
            'foto_bukti'      => UploadedFile::fake()->image('poor.jpg', 400, 400),
            'latitude'        => -7.4501000,
            'longitude'       => 109.2500000,
            'accuracy'        => 45,
            'samples'         => 3,
            'timestamp'       => now()->getTimestampMs(),
        ]);
        $respPoor->assertSessionHasErrors('accuracy');

        // 2. Sampel < 3 ditolak
        $respSamples = $this->actingAs($this->operatorUser)->post(route('operator.presensi.store'), [
            'tanggal'         => '2026-12-24',
            'presensi_status' => 'hadir',
            'foto_bukti'      => UploadedFile::fake()->image('samples.jpg', 400, 400),
            'latitude'        => -7.4501000,
            'longitude'       => 109.2500000,
            'accuracy'        => 10,
            'samples'         => 1,
            'timestamp'       => now()->getTimestampMs(),
        ]);
        $respSamples->assertSessionHasErrors('samples');

        // 3. Timestamp kedaluwarsa (> 120 dtk) ditolak
        $respStale = $this->actingAs($this->operatorUser)->post(route('operator.presensi.store'), [
            'tanggal'         => '2026-12-24',
            'presensi_status' => 'hadir',
            'foto_bukti'      => UploadedFile::fake()->image('stale.jpg', 400, 400),
            'latitude'        => -7.4501000,
            'longitude'       => 109.2500000,
            'accuracy'        => 10,
            'samples'         => 3,
            'timestamp'       => now()->subMinutes(5)->getTimestampMs(),
        ]);
        $respStale->assertSessionHas('error');

        // 4. Boundary overlap: jarak ~40m + akurasi 18m = 58m > 50m ditolak
        $respBoundary = $this->actingAs($this->operatorUser)->post(route('operator.presensi.store'), [
            'tanggal'         => '2026-12-24',
            'presensi_status' => 'hadir',
            'foto_bukti'      => UploadedFile::fake()->image('boundary.jpg', 400, 400),
            'latitude'        => -7.4503600,
            'longitude'       => 109.2500000,
            'accuracy'        => 18,
            'samples'         => 3,
            'timestamp'       => now()->getTimestampMs(),
        ]);
        $respBoundary->assertSessionHas('error');
    }

    public function test_operator_duplicate_hadir_same_date_is_rejected(): void
    {
        Storage::fake('public');

        $payload = [
            'tanggal'         => '2026-12-25',
            'presensi_status' => 'hadir',
            'foto_bukti'      => UploadedFile::fake()->image('first.jpg', 400, 400),
            'latitude'        => -7.4501000,
            'longitude'       => 109.2500000,
            'accuracy'        => 10,
            'samples'         => 3,
            'timestamp'       => now()->getTimestampMs(),
        ];

        $this->actingAs($this->operatorUser)->post(route('operator.presensi.store'), $payload)
            ->assertSessionHas('success');

        $payload['foto_bukti'] = UploadedFile::fake()->image('second.jpg', 400, 400);
        $this->actingAs($this->operatorUser)->post(route('operator.presensi.store'), $payload)
            ->assertSessionHas('error');
    }

    public function test_super_admin_can_record_manual_admin_attendance_with_audit_trail(): void
    {
        Storage::fake('public');

        $schedule = ShiftSchedule::create([
            'shop_id'     => $this->shop->id,
            'operator_id' => $this->operator->id,
            'tanggal'     => '2026-12-28',
            'kode_shift'  => 'L',
            'shift_ke'    => 1,
            'jam_mulai'   => '06:00',
            'jam_selesai' => '18:00',
            'status'      => 'dijadwalkan',
        ]);

        // Wajib alasan saat is_manual_admin=1
        $this->actingAs($this->superAdmin)->put(route('shift-schedules.update', $schedule->id), [
            'status'          => 'hadir',
            'is_manual_admin' => '1',
            'keterangan'      => '',
        ])->assertSessionHasErrors('keterangan');

        // Berhasil simpan absen manual dengan jam masuk manual + foto cadangan + catatan
        $res = $this->actingAs($this->superAdmin)->put(route('shift-schedules.update', $schedule->id), [
            'status'           => 'hadir',
            'is_manual_admin'  => '1',
            'jam_masuk_manual' => '06:15',
            'keterangan'       => 'HP operator mati / kendala GPS',
            'foto_bukti'       => UploadedFile::fake()->image('manual_admin.jpg', 400, 400),
        ]);
        $res->assertRedirect();
        $res->assertSessionHas('success');

        $fresh = $schedule->fresh();
        $this->assertEquals('hadir', $fresh->status);
        $this->assertTrue((bool) $fresh->is_manual_admin);
        $this->assertEquals($this->superAdmin->id, $fresh->manual_input_by);
        $this->assertNotNull($fresh->manual_input_at);
        $this->assertNotNull($fresh->presensi_at);
        $this->assertNotNull($fresh->foto_bukti);
        Storage::disk('public')->assertExists($fresh->foto_bukti);
    }
}
