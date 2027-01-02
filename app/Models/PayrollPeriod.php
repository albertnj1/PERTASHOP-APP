<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class PayrollPeriod extends Model
{
    use HasFactory;

    protected $guarded = ['id'];

    protected $casts = [
        'is_finalized'          => 'boolean',
        'generated_at'          => 'datetime',
        'approved_at'           => 'datetime',
        'total_penjualan_liter' => 'decimal:2',
        'rule_version_snapshot' => 'array',
    ];

    public function shop()
    {
        return $this->belongsTo(Shop::class);
    }

    public function approver()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function payrollSystem()
    {
        return $this->belongsTo(PayrollSystem::class);
    }

    public function details()
    {
        return $this->hasMany(PayrollDetail::class);
    }

    public function dailySplits()
    {
        return $this->hasMany(PayrollDailySplit::class);
    }

    public function loanDeductions()
    {
        return $this->hasMany(PayrollLoanDeduction::class);
    }

    public function generatedBy()
    {
        return $this->belongsTo(User::class, 'generated_by');
    }

    public function isFinal(): bool
    {
        return $this->status === 'final';
    }

    public function isDraft(): bool
    {
        return $this->status === 'draft';
    }

    /**
     * Nama bulan dalam bahasa Indonesia.
     */
    public function getNamaBulanAttribute(): string
    {
        $bulan = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret',
            4 => 'April', 5 => 'Mei', 6 => 'Juni',
            7 => 'Juli', 8 => 'Agustus', 9 => 'September',
            10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];
        return $bulan[$this->bulan] ?? '-';
    }

    public function getPeriodeLabelAttribute(): string
    {
        return $this->nama_bulan . ' ' . $this->tahun;
    }

    /**
     * Cek apakah suatu cabang & periode (bulan + tahun) sudah memiliki PayrollPeriod berstatus final.
     */
    public static function isPeriodFinalized(int $shopId, $dateOrYear, ?int $month = null): bool
    {
        if ($shopId <= 0 || !\Illuminate\Support\Facades\Schema::hasTable('payroll_periods')) {
            return false;
        }

        if ($month === null) {
            $dt = \Carbon\Carbon::parse($dateOrYear);
            $year = (int) $dt->year;
            $month = (int) $dt->month;
        } else {
            $year = (int) $dateOrYear;
        }

        return static::where('shop_id', $shopId)
            ->where('bulan', $month)
            ->where('tahun', $year)
            ->where('status', 'final')
            ->exists();
    }

    /**
     * Daftar bulan (format YYYY-MM) yang penggajiannya sudah difinalisasi untuk 1 cabang.
     */
    public static function getFinalizedMonthsForShop(int $shopId): array
    {
        if ($shopId <= 0 || !\Illuminate\Support\Facades\Schema::hasTable('payroll_periods')) {
            return [];
        }

        return static::where('shop_id', $shopId)
            ->where('status', 'final')
            ->get(['tahun', 'bulan'])
            ->map(fn ($p) => sprintf('%04d-%02d', (int) $p->tahun, (int) $p->bulan))
            ->unique()
            ->values()
            ->all();
    }
}
