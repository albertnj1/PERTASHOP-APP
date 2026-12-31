<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class ShiftSchedule extends Model
{
    use HasFactory;

    protected $guarded = ['id'];

    protected $casts = [
        'tanggal'         => 'date',
        'jam_mulai'       => 'string',
        'jam_selesai'     => 'string',
        'presensi_at'     => 'datetime',
        'gps_captured_at' => 'datetime',
        'gps_accuracy'    => 'float',
        'is_manual_admin' => 'boolean',
        'manual_input_at' => 'datetime',
    ];

    public const SHIFT_CODES = [
        'P' => ['label' => 'Pagi', 'jam_mulai' => '06:00', 'jam_selesai' => '14:00', 'shift_ke' => 1, 'status' => 'dijadwalkan', 'bg' => '#22c55e', 'fg' => '#ffffff', 'desc' => 'Pagi Jam 06:00 sd 14.00'],
        'S' => ['label' => 'Siang', 'jam_mulai' => '14:00', 'jam_selesai' => '21:00', 'shift_ke' => 2, 'status' => 'dijadwalkan', 'bg' => '#eab308', 'fg' => '#0f172a', 'desc' => 'Siang Jam 14:00 sd 21:00'],
        'L' => ['label' => 'Long Shift', 'jam_mulai' => '06:00', 'jam_selesai' => '18:00', 'shift_ke' => 1, 'status' => 'dijadwalkan', 'bg' => '#0284c7', 'fg' => '#ffffff', 'desc' => 'Long Shift 06:00 sd 18:00'],
        'X' => ['label' => 'Libur', 'jam_mulai' => null, 'jam_selesai' => null, 'shift_ke' => 1, 'status' => 'libur', 'bg' => '#ef4444', 'fg' => '#ffffff', 'desc' => 'LIBUR'],
        'T' => ['label' => 'Training', 'jam_mulai' => '08:00', 'jam_selesai' => '16:00', 'shift_ke' => 1, 'status' => 'training', 'bg' => '#f8fafc', 'fg' => '#0f172a', 'desc' => 'TRAINING'],
    ];

    public static function metaForCode(?string $code): ?array
    {
        $key = strtoupper(trim((string) $code));
        return self::SHIFT_CODES[$key] ?? null;
    }

    public function resolvedCode(): string
    {
        if ($this->kode_shift && isset(self::SHIFT_CODES[strtoupper($this->kode_shift)])) {
            return strtoupper($this->kode_shift);
        }
        if ($this->status === 'libur') {
            return 'X';
        }
        if ($this->status === 'training') {
            return 'T';
        }
        $start = substr((string) $this->jam_mulai, 0, 5);
        $end = substr((string) $this->jam_selesai, 0, 5);
        if ($start === '06:00' && $end === '18:00') {
            return 'L';
        }
        if ((int) $this->shift_ke === 2 || $start === '14:00') {
            return 'S';
        }
        return 'P';
    }

    /**
     * Boot: setelah status diubah menjadi 'hadir' / 'alpha' / dll,
     * trigger recalculate AttendanceRecap untuk operator tersebut.
     */
    protected static function booted(): void
    {
        static::saved(function (ShiftSchedule $schedule) {
            $date = \Carbon\Carbon::parse($schedule->tanggal);
            AttendanceRecap::recalculateForOperator(
                $schedule->operator_id,
                $schedule->shop_id,
                (int) $date->format('m'),
                (int) $date->format('Y')
            );
        });

        static::deleted(function (ShiftSchedule $schedule) {
            $date = \Carbon\Carbon::parse($schedule->tanggal);
            AttendanceRecap::recalculateForOperator(
                $schedule->operator_id,
                $schedule->shop_id,
                (int) $date->format('m'),
                (int) $date->format('Y')
            );
        });
    }

    public function shop()
    {
        return $this->belongsTo(Shop::class);
    }

    public function operator()
    {
        return $this->belongsTo(Operator::class);
    }

    public function manualInputBy()
    {
        return $this->belongsTo(User::class, 'manual_input_by');
    }

    public function swaps()
    {
        return $this->hasMany(ShiftSwap::class);
    }

    /**
     * Apakah slot ini pernah diganti operatornya?
     */
    public function wasSwapped(): bool
    {
        return $this->swaps()->exists();
    }
}
