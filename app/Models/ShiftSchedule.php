<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class ShiftSchedule extends Model
{
    use HasFactory;

    protected $guarded = ['id'];

    protected $casts = [
        'tanggal'            => 'date',
        'jam_mulai'          => 'string',
        'jam_selesai'        => 'string',
        'durasi_jam'         => 'float',
        'grace_period_menit' => 'integer',
        'late_minutes'       => 'integer',
        'presensi_at'        => 'datetime',
        'gps_captured_at'    => 'datetime',
        'gps_accuracy'       => 'float',
        'is_manual_admin'    => 'boolean',
        'manual_input_at'    => 'datetime',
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
        if ($key === '') {
            return null;
        }
        if (isset(self::SHIFT_CODES[$key])) {
            return self::SHIFT_CODES[$key];
        }
        try {
            if (\Illuminate\Support\Facades\Schema::hasTable('shift_templates')) {
                $tpl = ShiftTemplate::whereRaw('UPPER(kode) = ?', [$key])->orderByDesc('is_active')->first();
                if ($tpl) {
                    $startHm = substr((string) $tpl->jam_mulai, 0, 5);
                    $endHm = substr((string) $tpl->jam_selesai, 0, 5);
                    return [
                        'template_id'        => $tpl->id,
                        'label'              => $tpl->nama,
                        'jam_mulai'          => $startHm,
                        'jam_selesai'        => $endHm,
                        'durasi_jam'         => (float) $tpl->durasi_jam,
                        'grace_period_menit' => (int) $tpl->grace_period_menit,
                        'shift_ke'           => (int) ($tpl->shift_ke ?: 1),
                        'status'             => $key === 'T' ? 'training' : 'dijadwalkan',
                        'bg'                 => $tpl->warna ?: '#0f766e',
                        'fg'                 => '#ffffff',
                        'desc'               => "{$tpl->nama} ({$startHm} sd {$endHm})",
                    ];
                }
            }
        } catch (\Throwable $e) {
            // fallback
        }
        return null;
    }

    public function resolvedCode(): string
    {
        if (!empty($this->kode_shift)) {
            return strtoupper(trim((string) $this->kode_shift));
        }
        if ($this->status === 'libur') {
            return 'X';
        }
        if ($this->status === 'training') {
            return 'T';
        }
        if ($this->shift_template_id && $this->relationLoaded('shiftTemplate') && $this->shiftTemplate) {
            return strtoupper(trim((string) $this->shiftTemplate->kode));
        }
        $start = substr((string) $this->jam_mulai, 0, 5);
        $end = substr((string) $this->jam_selesai, 0, 5);
        if ($start === '06:00' && $end === '18:00') {
            return 'L';
        }
        if ((int) $this->shift_ke === 2 || $start === '14:00') {
            return 'S';
        }
        if ((int) $this->shift_ke === 4) {
            return 'S4';
        }
        if ((int) $this->shift_ke === 5) {
            return 'S5';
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

    public function shiftTemplate()
    {
        return $this->belongsTo(ShiftTemplate::class);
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
