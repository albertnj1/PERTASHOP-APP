<?php

namespace Database\Seeders;

use App\Models\ShiftTemplate;
use Illuminate\Database\Seeder;

class ShiftTemplateSeeder extends Seeder
{
    public function run(): void
    {
        $defaults = [
            [
                'kode'               => 'P',
                'shift_ke'           => 1,
                'nama'               => 'Shift 1',
                'jam_mulai'          => '06:00:00',
                'jam_selesai'        => '14:00:00',
                'durasi_jam'         => 8.00,
                'grace_period_menit' => 0,
                'warna'              => '#15803d',
                'urutan'             => 1,
                'is_active'          => true,
            ],
            [
                'kode'               => 'S',
                'shift_ke'           => 2,
                'nama'               => 'Shift 2',
                'jam_mulai'          => '14:00:00',
                'jam_selesai'        => '21:00:00',
                'durasi_jam'         => 7.00,
                'grace_period_menit' => 0,
                'warna'              => '#1e40af',
                'urutan'             => 2,
                'is_active'          => true,
            ],
            [
                'kode'               => 'L',
                'shift_ke'           => 3,
                'nama'               => 'Long Shift',
                'jam_mulai'          => '06:00:00',
                'jam_selesai'        => '18:00:00',
                'durasi_jam'         => 12.00,
                'grace_period_menit' => 0,
                'warna'              => '#6d28d9',
                'urutan'             => 3,
                'is_active'          => true,
            ],
            [
                'kode'               => 'S4',
                'shift_ke'           => 4,
                'nama'               => 'Shift 4 (Malam)',
                'jam_mulai'          => '21:00:00',
                'jam_selesai'        => '06:00:00',
                'durasi_jam'         => 9.00,
                'grace_period_menit' => 0,
                'warna'              => '#0f766e',
                'urutan'             => 4,
                'is_active'          => true,
            ],
            [
                'kode'               => 'S5',
                'shift_ke'           => 5,
                'nama'               => 'Shift 5 (Tambahan)',
                'jam_mulai'          => '08:00:00',
                'jam_selesai'        => '16:00:00',
                'durasi_jam'         => 8.00,
                'grace_period_menit' => 0,
                'warna'              => '#b45309',
                'urutan'             => 5,
                'is_active'          => true,
            ],
            [
                'kode'               => 'T',
                'shift_ke'           => 1,
                'nama'               => 'Training',
                'jam_mulai'          => '08:00:00',
                'jam_selesai'        => '16:00:00',
                'durasi_jam'         => 8.00,
                'grace_period_menit' => 0,
                'warna'              => '#475569',
                'urutan'             => 6,
                'is_active'          => true,
            ],
        ];

        foreach ($defaults as $item) {
            ShiftTemplate::updateOrCreate(
                ['shop_id' => null, 'kode' => $item['kode']],
                $item
            );
        }
    }
}
