<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class PayrollSystem extends Model
{
    use HasFactory;

    protected $guarded = ['id'];

    protected $casts = [
        'tipe_skema'              => 'string',
        'ada_rate_per_liter'      => 'boolean',
        'ada_gaji_pokok'          => 'boolean',
        'aktif'                   => 'boolean',
        'rate_per_liter'          => 'decimal:2',
        'nominal_gaji_pokok'      => 'decimal:2',
        'potongan_per_hari_alpha'  => 'decimal:2',
        'rate_transport_per_hari' => 'decimal:2',
        'metode_potongan_alpha'   => 'string',
    ];

    protected static function booted()
    {
        static::saving(function ($model) {
            // Sinkronisasi boolean flag berdasarkan tipe_skema
            if ($model->tipe_skema === 'komisi_murni') {
                $model->ada_rate_per_liter = true;
                $model->ada_gaji_pokok     = false;
                $model->nominal_gaji_pokok = null;
            } elseif ($model->tipe_skema === 'gaji_pokok_murni') {
                $model->ada_rate_per_liter = false;
                $model->rate_per_liter     = 0;
                $model->ada_gaji_pokok     = true;
            } elseif ($model->tipe_skema === 'hibrid') {
                $model->ada_rate_per_liter = true;
                $model->ada_gaji_pokok     = true;
            } else {
                if ($model->ada_gaji_pokok && $model->ada_rate_per_liter) {
                    $model->tipe_skema = 'hibrid';
                } elseif ($model->ada_gaji_pokok) {
                    $model->tipe_skema = 'gaji_pokok_murni';
                } else {
                    $model->tipe_skema = 'komisi_murni';
                }
            }
        });
    }

    public function shop()
    {
        return $this->belongsTo(Shop::class);
    }

    public function assignments()
    {
        return $this->hasMany(PayrollOperatorAssignment::class);
    }

    public function periods()
    {
        return $this->hasMany(PayrollPeriod::class);
    }

    /**
     * Dapatkan perlakuan losses/gain aktif untuk gerai ini pada tanggal tertentu,
     * dengan hierarki prioritas:
     * 1. Override spesifik gerai di BusinessRule registry (value_json[shop_id])
     * 2. Konfigurasi per gerai di tabel payroll_systems (perlakuan_losses_gain)
     * 3. Fallback default BusinessRule terpusat (value_string / value_json['default'])
     */
    public function getEffectivePerlakuanLossesGain(?string $date = null): string
    {
        $ruleValue = null;
        try {
            $registry = app(\App\Services\Registry\BusinessRuleRegistryService::class);
            $ruleValue = $registry->getValue('PERLAKUAN_LOSSES_GAIN', $date);
            if (is_array($ruleValue)) {
                $shopKey = (string) $this->shop_id;
                if (isset($ruleValue[$shopKey])) {
                    return $ruleValue[$shopKey];
                }
            }
        } catch (\Throwable $e) {
            // Fallback ke kolom payroll_system
        }

        // Pengaturan per gerai di payroll_system
        if (!empty($this->perlakuan_losses_gain)) {
            return $this->perlakuan_losses_gain;
        }

        // Fallback default business rule
        if (is_string($ruleValue) && !empty($ruleValue)) {
            return $ruleValue;
        }
        if (is_array($ruleValue) && isset($ruleValue['default'])) {
            return $ruleValue['default'];
        }

        return 'losses_only';
    }

    /**
     * Hitung volume_dihitung berdasarkan konfigurasi perlakuan_losses_gain.
     *
     * Sesuai spesifikasi:
     * - "Losses" (losses_gain < 0): Volume_Dihitung = Volume_Aktual + losses_gain (losses_gain negatif, jadi mengurangi)
     * - "Gain"   (losses_gain > 0): Volume_Dihitung = Volume_Aktual (gain diabaikan pada losses_only)
     * - "Pas"    (losses_gain = 0): Volume_Dihitung = Volume_Aktual (Pas diperlakukan sama dengan Gain — tidak mengurangi)
     *
     * Catatan: Kondisi `$lossesGain < 0` sudah secara otomatis mengeksklusi kasus "Pas" (== 0)
     * sehingga tidak ada perubahan logika yang diperlukan — hanya dokumentasi diperjelas.
     *
     * @param float $volumePenjualanAktual
     * @param float $lossesGain  (negatif = losses/Losses, nol = Pas, positif = Gain)
     * @param string|null $date
     * @return float
     */
    public function hitungVolumeDihitung(float $volumePenjualanAktual, float $lossesGain, ?string $date = null): float
    {
        $perlakuan = $this->getEffectivePerlakuanLossesGain($date);

        return match ($perlakuan) {
            // Losses dikurangi, Gain & Pas diabaikan
            // lossesGain < 0  → Losses: kurangi
            // lossesGain == 0 → Pas:    tidak mengurangi (masuk cabang else)
            // lossesGain > 0  → Gain:   tidak menambah (masuk cabang else)
            'losses_only' => $lossesGain < 0
                ? $volumePenjualanAktual + $lossesGain
                : $volumePenjualanAktual,
            // Keduanya berlaku (plus/minus) — Pas tetap 0 efeknya
            'losses_dan_gain' => $volumePenjualanAktual + $lossesGain,
            // Losses/gain tidak dihitung ke gaji sama sekali
            'abaikan_losses_gain' => $volumePenjualanAktual,
            default => $lossesGain < 0
                ? $volumePenjualanAktual + $lossesGain
                : $volumePenjualanAktual,
        };
    }

    public function getPerlakuanLossesGainLabelAttribute(): string
    {
        return match ($this->perlakuan_losses_gain) {
            'losses_only'          => 'Losses Saja (Gain Diabaikan)',
            'losses_dan_gain'      => 'Losses & Gain (Plus/Minus)',
            'abaikan_losses_gain'  => 'Abaikan Losses/Gain',
            default                => $this->perlakuan_losses_gain,
        };
    }

    public function getMetodeSplitLabelAttribute(): string
    {
        return match ($this->metode_split) {
            'per_hari_penuh'            => 'Satu Hari Penuh',
            'proporsional_jam_kerja'    => 'Proporsional per Shift',
            'flat_bulanan_prorata_hari' => 'Flat Bulanan Prorata Hari Kerja',
            default                     => $this->metode_split,
        };
    }

    public function isKomisiMurni(): bool
    {
        return ($this->tipe_skema ?? 'komisi_murni') === 'komisi_murni';
    }

    public function isGajiPokokMurni(): bool
    {
        return ($this->tipe_skema ?? '') === 'gaji_pokok_murni';
    }

    public function isHibrid(): bool
    {
        return ($this->tipe_skema ?? '') === 'hibrid';
    }

    public function getTipeSkemaLabelAttribute(): string
    {
        return match ($this->tipe_skema) {
            'gaji_pokok_murni' => 'Sistem Gaji Pokok Murni',
            'hibrid'           => 'Sistem Hibrid (Gaji Pokok + Komisi Liter)',
            default            => 'Sistem Komisi Murni (Total Liter × Tarif/L)',
        };
    }

    public function getTipeSkemaBadgeColorAttribute(): string
    {
        return match ($this->tipe_skema) {
            'gaji_pokok_murni' => '#8b5cf6', // purple
            'hibrid'           => '#059669', // emerald
            default            => '#0284c7', // blue
        };
    }

    public function getFormulaDescriptionAttribute(): string
    {
        $jatahLibur = (int) ($this->jatah_libur ?? 4);
        return match ($this->tipe_skema) {
            'gaji_pokok_murni' => 'Gaji Pokok Rp ' . number_format($this->nominal_gaji_pokok ?? 0, 0, ',', '.'),
            'hibrid'           => '(Pokok Rp ' . number_format($this->nominal_gaji_pokok ?? 0, 0, ',', '.') . ' ÷ HK [Libur ' . $jatahLibur . 'hr] × Hadir + Lembur >8j) + (Liter × Rp ' . number_format($this->rate_per_liter ?? 0, 0, ',', '.') . '/L)',
            default            => 'Total Liter × Rp ' . number_format($this->rate_per_liter ?? 0, 0, ',', '.') . '/L',
        };
    }

    /**
     * Hitung pembagi Hari Kerja (HK) bulanan secara dinamis untuk tahun & bulan tertentu:
     * HK = jumlah hari kalender pada bulan terkait dikurangi jatah libur (default 4).
     */
    public static function hitungHariKerjaUntukBulan(int $tahun, int $bulan, int $jatahLibur = 4): int
    {
        $daysInMonth = \Carbon\Carbon::createFromDate($tahun, $bulan, 1)->daysInMonth;

        return max(1, $daysInMonth - max(0, $jatahLibur));
    }

    /**
     * Hitung pembagi Hari Kerja (HK) bulanan efektif untuk skema ini.
     */
    public function hitungHariKerjaEfektif(int $tahun, int $bulan): int
    {
        return static::hitungHariKerjaUntukBulan($tahun, $bulan, (int) ($this->jatah_libur ?? 4));
    }

    /**
     * Normalisasi flag turunan skema (ada_rate_per_liter, ada_gaji_pokok, dll) dari tipe_skema.
     */
    public static function normalizeSchemeFields(array $input): array
    {
        $schemeFlags = [
            'komisi_murni'     => ['ada_rate_per_liter' => true,  'ada_gaji_pokok' => false],
            'gaji_pokok_murni' => ['ada_rate_per_liter' => false, 'ada_gaji_pokok' => true],
            'hibrid'           => ['ada_rate_per_liter' => true,  'ada_gaji_pokok' => true],
        ];
        $tipe  = $input['tipe_skema'] ?? 'komisi_murni';
        $flags = $schemeFlags[$tipe] ?? $schemeFlags['komisi_murni'];

        $input['tipe_skema']         = $tipe;
        $input['ada_rate_per_liter'] = $flags['ada_rate_per_liter'];
        $input['rate_per_liter']     = $flags['ada_rate_per_liter'] ? ($input['rate_per_liter'] ?? 0) : 0;
        $input['ada_gaji_pokok']     = $flags['ada_gaji_pokok'];
        $input['nominal_gaji_pokok'] = $flags['ada_gaji_pokok'] ? ($input['nominal_gaji_pokok'] ?? 0) : null;

        return $input;
    }

    /**
     * Nonaktifkan sistem penggajian lain di cabang yang sama bila sistem ini aktif.
     */
    public function deactivateSiblings(): void
    {
        if ($this->aktif) {
            static::where('shop_id', $this->shop_id)
                ->where('id', '!=', $this->id)
                ->where('aktif', true)
                ->update(['aktif' => false]);
        }
    }
}

