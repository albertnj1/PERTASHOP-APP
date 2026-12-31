<?php

namespace App\Models;

use App\Models\Investor;
use App\Models\Operator;
use App\Models\Corporation;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Shop extends Model
{
    use HasFactory;

    protected $guarded = ['id'];

    protected $casts = [
        'is_shift_based' => 'boolean',
        'latitude' => 'float',
        'longitude' => 'float',
        'radius_absen_meter' => 'integer',
    ];

    /**
     * Nama perusahaan resmi sesuai cabang Pertashop (dari relasi corporation atau fallback kode/nama cabang).
     */
    public function getCompanyNameAttribute(): string
    {
        $corpName = trim((string) ($this->corporation?->nama ?? ''));
        if ($corpName !== '') {
            return $corpName;
        }

        $kode = strtoupper(trim((string) ($this->kode ?? '')));
        $nama = strtolower(trim((string) ($this->nama ?? '')));

        if (in_array($kode, ['4P.53143'], true) || str_contains($nama, 'kemutug')) {
            return 'KPRI Kokarnaba Baturraden';
        }
        if (in_array($kode, ['4P.53158'], true) || str_contains($nama, 'gumelar')) {
            return 'CV Sinergy Petrajaya Abadi';
        }
        if (in_array($kode, ['4P.53240'], true) || str_contains($nama, 'sumingkir')) {
            return 'CV Kina Berkah Mandiri';
        }
        if (in_array($kode, ['4P.53130'], true) || str_contains($nama, 'wlahar')) {
            return 'CV Risqya Jaya Sentosa';
        }

        return 'PT Serayu Agung Mandiri';
    }

    /**
     * URL Google Maps arah menuju lokasi Pertashop berdasarkan titik koordinat.
     */
    public function getGoogleMapsUrlAttribute(): ?string
    {
        if ($this->latitude === null || $this->longitude === null) {
            return null;
        }

        return 'https://www.google.com/maps/dir/?api=1&destination=' . $this->latitude . ',' . $this->longitude;
    }

    /**
     * Hitung jarak (meter) menggunakan rumus Haversine ke koordinat Pertashop ini.
     */
    public function distanceMetersTo(float $lat, float $lng): ?int
    {
        if ($this->latitude === null || $this->longitude === null) {
            return null;
        }
        $earthRadius = 6371000.0;
        $dLat = deg2rad($lat - (float) $this->latitude);
        $dLng = deg2rad($lng - (float) $this->longitude);
        $a = sin($dLat / 2) * sin($dLat / 2)
            + cos(deg2rad((float) $this->latitude)) * cos(deg2rad($lat))
            * sin($dLng / 2) * sin($dLng / 2);
        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));
        return (int) round($earthRadius * $c);
    }

    protected static function booted()
    {
        static::saved(function ($shop) {
            if ($shop->wasChanged('modal_awal') && floatval($shop->modal_awal) > 0) {
                $shop->syncInvestorNominalsFromModal();
            }
        });
    }

    public function operators()
    {
        return $this->hasMany(Operator::class);
    }

    public function corporation()
    {
        return $this->belongsTo(Corporation::class);
    }

    public function investors()
    {
        return $this->belongsToMany(Investor::class)->withPivot('persentase', 'nominal', 'investasi_awal', 'sub_investors', 'keterangan');
    }

    public function prices()
    {
        return $this->hasMany(Price::class);
    }

    public function kolektans()
    {
        return $this->hasMany(Kolektan::class);
    }

    public function backdateExcelFiles()
    {
        return $this->hasMany(BackdateExcelFile::class);
    }

    public function payrollSystems()
    {
        return $this->hasMany(PayrollSystem::class);
    }

    public function startingBalances()
    {
        return $this->hasMany(ShopStartingBalance::class);
    }

    public function admins()
    {
        return $this->belongsToMany(Admin::class, 'admin_shops')->withTimestamps();
    }

    public function activePayrollSystem()
    {
        return $this->hasOne(PayrollSystem::class)->where('aktif', true)->latestOfMany();
    }

    /**
     * Dapatkan default skema penggajian berdasarkan nama cabang:
     * - Gumelar   -> gaji_pokok_murni
     * - Sumingkir -> hibrid
     * - Kalitapen, Kalibenda, Pageralang, Kemutug -> komisi_murni
     */
    public function getDefaultPayrollScheme(): string
    {
        $nama = strtolower($this->nama ?? '');

        if (str_contains($nama, 'gumelar')) {
            return 'gaji_pokok_murni';
        }
        if (str_contains($nama, 'sumingkir')) {
            return 'hibrid';
        }
        return 'komisi_murni';
    }

    /**
     * Rekomendasi parameter awal penggajian cabang
     */
    public function getDefaultPayrollNominals(): array
    {
        $skema = $this->getDefaultPayrollScheme();

        return match ($skema) {
            'gaji_pokok_murni' => [
                'tipe_skema'         => 'gaji_pokok_murni',
                'ada_gaji_pokok'     => true,
                'nominal_gaji_pokok' => 1500000,
                'ada_rate_per_liter' => false,
                'rate_per_liter'     => 0,
            ],
            'hibrid' => [
                'tipe_skema'         => 'hibrid',
                'ada_gaji_pokok'     => true,
                'nominal_gaji_pokok' => 1500000,
                'ada_rate_per_liter' => true,
                'rate_per_liter'     => 200,
            ],
            default => [
                'tipe_skema'         => 'komisi_murni',
                'ada_gaji_pokok'     => false,
                'nominal_gaji_pokok' => 0,
                'ada_rate_per_liter' => true,
                'rate_per_liter'     => 200,
            ],
        };
    }

    /**
     * Tentukan apakah cabang ini menggunakan sistem shift rotasi kerja.
     * Jika kolom is_shift_based pada tabel shops sudah diatur, gunakan nilai DB tersebut;
     * jika masih null (data lama), fallback ke deteksi nama cabang (Gumelar & Sumingkir).
     */
    public function isShiftBased(): bool
    {
        if ($this->is_shift_based !== null) {
            return (bool) $this->is_shift_based;
        }

        $nama = strtolower($this->nama ?? '');
        return str_contains($nama, 'gumelar') || str_contains($nama, 'sumingkir');
    }

    /**
     * Dapatkan konfigurasi jam kerja dan shift operasional cabang:
     * - Cabang Bershift (Sumingkir & Gumelar):
     *   - Shift 1: 06.00 - 14.00 (8 Jam)
     *   - Shift 2: 14.00 - 21.00 (7 Jam)
     *   - Long Shift (3): 06.00 - 18.00 (12 Jam)
     * - Non-Shift (Kemutug Lor, Kalitapen, dll): 1 Jam kerja operasional harian reguler
     */
    public function getShiftConfig(): array
    {
        if ($this->isShiftBased()) {
            $shifts = [];
            $templates = collect();
            try {
                if (\Illuminate\Support\Facades\Schema::hasTable('shift_templates')) {
                    $templates = ShiftTemplate::active()
                        ->forShop($this->id)
                        ->orderBy('urutan')
                        ->orderBy('id')
                        ->get();
                }
            } catch (\Throwable $e) {
                $templates = collect();
            }

            if ($templates->isNotEmpty()) {
                foreach ($templates as $tpl) {
                    $key = (int) ($tpl->shift_ke ?: $tpl->id);
                    $startHm = substr((string) $tpl->jam_mulai, 0, 5);
                    $endHm = substr((string) $tpl->jam_selesai, 0, 5);
                    $dur = (float) $tpl->durasi_jam;
                    $durLabel = rtrim(rtrim(number_format($dur, 2, '.', ''), '0'), '.');
                    // Preserve primary shift_ke slot without letting 'T' (Training) overwrite 'P' (Shift 1)
                    if (!isset($shifts[$key]) || strtoupper($tpl->kode) !== 'T') {
                        if (isset($shifts[$key]) && strtoupper($tpl->kode) === 'T') {
                            continue;
                        }
                        $shifts[$key] = [
                            'template_id'        => $tpl->id,
                            'shift_ke'           => $key,
                            'kode'               => strtoupper($tpl->kode),
                            'nama'               => $tpl->nama,
                            'label'              => "{$tpl->nama} ({$startHm} - {$endHm} WIB)",
                            'jam_mulai'          => $tpl->jam_mulai,
                            'jam_selesai'        => $tpl->jam_selesai,
                            'jam_label'          => "{$startHm} - {$endHm} WIB ({$durLabel} Jam)",
                            'badge'              => $tpl->nama,
                            'badge_short'        => strtoupper($tpl->kode),
                            'durasi_jam'         => $dur,
                            'grace_period_menit' => (int) $tpl->grace_period_menit,
                            'warna'              => $tpl->warna ?: '#15803d',
                            'css_class'          => 'shift-' . min(5, max(1, $key)),
                        ];
                    }
                }
                return [
                    'type'         => 'shift',
                    'is_shift'     => true,
                    'total_shifts' => count($shifts),
                    'shifts'       => $shifts,
                    'templates'    => $templates,
                ];
            }

            return [
                'type'         => 'shift',
                'is_shift'     => true,
                'total_shifts' => 5,
                'templates'    => collect(),
                'shifts'       => [
                    1 => [
                        'shift_ke'    => 1,
                        'nama'        => 'Shift 1',
                        'label'       => 'Shift 1 (06:00 - 14:00 WIB)',
                        'jam_mulai'   => '06:00:00',
                        'jam_selesai' => '14:00:00',
                        'jam_label'   => '06:00 - 14:00 WIB (8 Jam)',
                        'badge'       => 'Shift 1',
                        'badge_short' => '1',
                        'durasi_jam'  => 8.0,
                        'css_class'   => 'shift-1',
                    ],
                    2 => [
                        'shift_ke'    => 2,
                        'nama'        => 'Shift 2',
                        'label'       => 'Shift 2 (14:00 - 21:00 WIB)',
                        'jam_mulai'   => '14:00:00',
                        'jam_selesai' => '21:00:00',
                        'jam_label'   => '14:00 - 21:00 WIB (7 Jam)',
                        'badge'       => 'Shift 2',
                        'badge_short' => '2',
                        'durasi_jam'  => 7.0,
                        'css_class'   => 'shift-2',
                    ],
                    3 => [
                        'shift_ke'    => 3,
                        'nama'        => 'Long Shift',
                        'label'       => 'Long Shift (06:00 - 18:00 WIB)',
                        'jam_mulai'   => '06:00:00',
                        'jam_selesai' => '18:00:00',
                        'jam_label'   => '06:00 - 18:00 WIB (12 Jam)',
                        'badge'       => 'Long Shift',
                        'badge_short' => 'LS',
                        'durasi_jam'  => 12.0,
                        'css_class'   => 'shift-3',
                    ],
                    4 => [
                        'shift_ke'    => 4,
                        'nama'        => 'Shift 4 (Malam)',
                        'label'       => 'Shift 4 (21:00 - 06:00 WIB)',
                        'jam_mulai'   => '21:00:00',
                        'jam_selesai' => '06:00:00',
                        'jam_label'   => '21:00 - 06:00 WIB (9 Jam)',
                        'badge'       => 'Shift 4',
                        'badge_short' => '4',
                        'durasi_jam'  => 9.0,
                        'css_class'   => 'shift-4',
                    ],
                    5 => [
                        'shift_ke'    => 5,
                        'nama'        => 'Shift 5 (Tambahan)',
                        'label'       => 'Shift 5 (08:00 - 16:00 WIB)',
                        'jam_mulai'   => '08:00:00',
                        'jam_selesai' => '16:00:00',
                        'jam_label'   => '08:00 - 16:00 WIB (8 Jam)',
                        'badge'       => 'Shift 5',
                        'badge_short' => '5',
                        'durasi_jam'  => 8.0,
                        'css_class'   => 'shift-5',
                    ],
                ],
            ];
        }

        // Non-Shift (Kemutug Lor, Kalitapen, Kalibenda, Pageralang)
        return [
            'type'         => 'non_shift',
            'is_shift'     => false,
            'total_shifts' => 1,
            'shifts'       => [
                1 => [
                    'shift_ke'    => 1,
                    'nama'        => 'Reguler / Harian',
                    'label'       => 'Jam Kerja Operasional Harian Penuh',
                    'jam_mulai'   => '07:00:00',
                    'jam_selesai' => '21:00:00',
                    'jam_label'   => 'Operasional Harian Penuh',
                    'badge'       => 'Reguler',
                    'badge_short' => '1',
                    'durasi_jam'  => 14.0,
                    'css_class'   => 'shift-1',
                ],
            ],
        ];
    }


    /**
     * Sinkronkan nominal investasi masing-masing pemodal di tabel pivot investor_shop
     * berdasarkan modal_awal toko dan persentase saham masing-masing.
     */
    public function syncInvestorNominalsFromModal(): void
    {
        $modalAwal = floatval($this->modal_awal);
        if ($modalAwal <= 0) {
            return;
        }

        $investors = $this->investors()->get();
        if ($investors->isEmpty()) {
            \Illuminate\Support\Facades\DB::table('shops')
                ->where('id', $this->id)
                ->update(['total_investasi' => $modalAwal]);
            return;
        }

        foreach ($investors as $investor) {
            $pct = floatval($investor->pivot->persentase ?? 0);
            $nominal = round(($pct / 100) * $modalAwal, 2);

            $updatePivot = [
                'nominal'        => $nominal,
                'investasi_awal' => $nominal,
            ];

            if (!empty($investor->pivot->sub_investors)) {
                $subData = json_decode($investor->pivot->sub_investors, true);
                if (is_array($subData)) {
                    foreach ($subData as &$sub) {
                        $subPct = floatval($sub['persentase'] ?? 0);
                        $sub['nominal'] = round(($subPct / 100) * $modalAwal, 2);
                    }
                    unset($sub);
                    $updatePivot['sub_investors'] = json_encode($subData);
                }
            }

            $this->investors()->updateExistingPivot($investor->id, $updatePivot);
        }

        $totalNominal = $this->investors()->sum('investor_shop.nominal');
        \Illuminate\Support\Facades\DB::table('shops')
            ->where('id', $this->id)
            ->update(['total_investasi' => ($totalNominal > 0 ? $totalNominal : $modalAwal)]);
    }

    /**
     * Sinkronkan kolom modal_awal dan total_investasi pada tabel shops
     * dari akumulasi nominal investasi pemegang saham.
     */
    public function syncTotalInvestasiFromInvestors(): void
    {
        $totalNominal = $this->investors()->sum('investor_shop.nominal');
        if ($totalNominal > 0) {
            \Illuminate\Support\Facades\DB::table('shops')
                ->where('id', $this->id)
                ->update([
                    'total_investasi' => $totalNominal,
                    'modal_awal'      => $totalNominal,
                ]);
            $this->modal_awal = $totalNominal;
            $this->total_investasi = $totalNominal;
        }
    }
}

