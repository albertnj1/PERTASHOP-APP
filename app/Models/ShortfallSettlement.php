<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class ShortfallSettlement extends Model
{
    use HasFactory;

    protected $guarded = ['id'];

    protected $casts = [
        'nominal_cicilan' => 'float',
        'bulan'           => 'integer',
        'tahun'           => 'integer',
    ];

    public const METODE_MENUNGGU = 'menunggu_keputusan';
    public const METODE_CICIL    = 'cicil_gaji';
    public const METODE_POTONG   = 'potong_langsung';
    public const METODE_LAINNYA  = 'lainnya';

    public function shop()
    {
        return $this->belongsTo(Shop::class);
    }

    public function operator()
    {
        return $this->belongsTo(Operator::class);
    }

    public function updater()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /**
     * Self-healing schema untuk cPanel tanpa SSH.
     */
    public static function ensureSchema(): void
    {
        static $checked = false;
        if ($checked) {
            return;
        }
        $checked = true;

        try {
            if (!Schema::hasTable('shortfall_settlements')) {
                Schema::create('shortfall_settlements', function ($table) {
                    $table->id();
                    $table->foreignId('shop_id')->constrained('shops')->cascadeOnDelete();
                    $table->foreignId('operator_id')->constrained('operators')->cascadeOnDelete();
                    $table->unsignedTinyInteger('bulan');
                    $table->unsignedSmallInteger('tahun');
                    $table->string('metode', 30)->default(self::METODE_MENUNGGU);
                    $table->decimal('nominal_cicilan', 14, 2)->default(0);
                    $table->string('catatan', 500)->nullable();
                    $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                    $table->timestamps();

                    $table->unique(['shop_id', 'operator_id', 'bulan', 'tahun'], 'shortfall_settlement_unique');
                });
            }
        } catch (\Throwable $e) {
            // Abaikan bila tabel sudah ada atau DB read-only
        }
    }

    /**
     * Hitung potongan gaji bulan berjalan & estimasi bulan lunas berdasarkan metode yang dipilih Admin/Super Admin.
     */
    public static function resolveCalculation(float $totalKurangSetoran, ?self $settlement): array
    {
        $metode = $settlement?->metode ?? self::METODE_MENUNGGU;
        $cicilan = floatval($settlement?->nominal_cicilan ?? 0);
        $catatan = $settlement?->catatan;

        if ($totalKurangSetoran <= 0) {
            return [
                'metode'          => $metode,
                'metode_label'    => self::labelFor($metode),
                'potongan_gaji'   => 0.0,
                'nominal_cicilan' => $cicilan,
                'estimasi_bulan'  => 0,
                'catatan'         => $catatan,
            ];
        }

        $potonganGaji = 0.0;
        $estimasiBulan = 0;

        if ($metode === self::METODE_POTONG) {
            $potonganGaji = $totalKurangSetoran;
            $estimasiBulan = 1;
        } elseif ($metode === self::METODE_CICIL && $cicilan > 0) {
            $potonganGaji = min($totalKurangSetoran, $cicilan);
            $estimasiBulan = (int) ceil($totalKurangSetoran / $cicilan);
        }

        return [
            'metode'          => $metode,
            'metode_label'    => self::labelFor($metode),
            'potongan_gaji'   => $potonganGaji,
            'nominal_cicilan' => $cicilan,
            'estimasi_bulan'  => $estimasiBulan,
            'catatan'         => $catatan,
        ];
    }

    public static function labelFor(?string $metode): string
    {
        return match ($metode) {
            self::METODE_CICIL    => 'Dicicil dari Gaji',
            self::METODE_POTONG   => 'Potong Gaji Langsung',
            self::METODE_LAINNYA  => 'Lainnya (Di Luar Gaji)',
            default               => 'Menunggu Keputusan Admin',
        };
    }
}
