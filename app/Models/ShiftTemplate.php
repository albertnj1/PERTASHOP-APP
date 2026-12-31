<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ShiftTemplate extends Model
{
    use HasFactory;

    protected $guarded = ['id'];

    protected $casts = [
        'shift_ke'           => 'integer',
        'durasi_jam'         => 'float',
        'grace_period_menit' => 'integer',
        'urutan'             => 'integer',
        'is_active'          => 'boolean',
    ];

    public function shop()
    {
        return $this->belongsTo(Shop::class);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeForShop($query, ?int $shopId)
    {
        return $query->where(function ($q) use ($shopId) {
            $q->whereNull('shop_id');
            if ($shopId) {
                $q->orWhere('shop_id', $shopId);
            }
        });
    }

    /**
     * Hitung durasi jam kerja (mendukung shift lintas tengah malam seperti 21:00 - 06:00).
     */
    public static function calculateDurationHours(string $jamMulai, string $jamSelesai): float
    {
        $start = Carbon::parse('2000-01-01 ' . substr($jamMulai, 0, 5));
        $end = Carbon::parse('2000-01-01 ' . substr($jamSelesai, 0, 5));
        if ($end->lte($start)) {
            $end->addDay();
        }
        return round($start->diffInMinutes($end) / 60, 2);
    }

    /**
     * Hitung keterlambatan (menit) terhadap jam_mulai snapshot dengan toleransi grace_period_menit.
     * Mendukung shift lintas tengah malam (misal jadwal 21:00 - 06:00, absen masuk di hari yang sama atau lewat 00:00).
     */
    public static function computeLateMinutes(
        string $tanggal,
        ?string $jamMulai,
        Carbon $actualAt,
        int $graceMinutes = 0,
        ?string $jamSelesai = null
    ): int {
        if (!$jamMulai) {
            return 0;
        }

        $startStr = substr($jamMulai, 0, 5);
        $schedStart = Carbon::createFromFormat('Y-m-d H:i', $tanggal . ' ' . $startStr, 'Asia/Jakarta');
        $actualWib = $actualAt->copy()->timezone('Asia/Jakarta');

        $diff = $schedStart->diffInMinutes($actualWib, false);

        // Jika shift lintas tengah malam dan operator absen setelah lewat tengah malam sebelum jam selesai
        if ($jamSelesai) {
            $endStr = substr($jamSelesai, 0, 5);
            if ($endStr <= $startStr && $actualWib->format('Y-m-d') === $tanggal && $actualWib->format('H:i') <= $endStr) {
                // Jika presensi_at tercatat pada tanggal yang sama tapi dini hari (edge case), anggap hari berikutnya
                $diff = $schedStart->diffInMinutes($actualWib->copy()->addDay(), false);
            }
        }

        if ($diff <= max(0, $graceMinutes)) {
            return 0;
        }

        return (int) ($diff - max(0, $graceMinutes));
    }

    /**
     * Pastikan 6 Master Shift bawaan tersedia jika tabel shift_templates masih kosong
     * (berguna di hosting cPanel tanpa terminal / tanpa composer dump-autoload).
     */
    public static function ensureDefaults(): void
    {
        if (self::count() > 0) {
            return;
        }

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
            self::updateOrCreate(
                ['shop_id' => null, 'kode' => $item['kode']],
                $item
            );
        }
    }
}
