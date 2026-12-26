<?php

namespace App\Models;

use App\Models\Shop;
use App\Models\Price;
use App\Models\Incoming;
use App\Models\Operator;
use App\Models\Spending;
use App\Models\TestPump;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class DailyReport extends Model
{
    use HasFactory;

    protected $guarded = ['id'];

    protected $casts = [
        'diverifikasi'       => 'boolean',
        'report_date'        => 'date',
        'hutang_bakulan'     => 'float',
        'pelunasan_bakulan'  => 'float',
    ];

    protected static function booted()
    {
        static::saved(function ($report) {
            if ($report->sumber_data === 'import_excel_arsip') {
                return; // Data arsip backdate, menghentikan seluruh proses operasional lanjutan
            }
        });

        static::updated(function ($report) {
            if ($report->wasChanged()) {
                // Catat HANYA perubahan kolom input operator murni (Bagian 2 Spesifikasi),
                // BUKAN kolom turunan hasil hitung ulang berantai (totalisator_awal, stok_awal, running_balance_setoran, dll).
                $operatorInputColumns = [
                    'totalisator_akhir',
                    'stik_akhir',
                    'test_pump_volume',
                    'bbm_keluar_lain',
                    'penerimaan_volume',
                    'setor_tunai',
                    'setor_qris',
                    'setor_transfer',
                    'disetorkan',
                    'operator_id',
                    'keterangan_lain_lain',
                ];

                $dirty = array_intersect_key($report->getDirty(), array_flip($operatorInputColumns));

                if (!empty($dirty) && class_exists(\App\Models\AuditLog::class) && \Illuminate\Support\Facades\Schema::hasTable('audit_logs')) {
                    $original = array_intersect_key($report->getOriginal(), $dirty);
                    \App\Models\AuditLog::log(
                        action: 'UPDATE_OPERATOR_INPUT',
                        modelType: 'DailyReport',
                        modelId: $report->id,
                        description: "Perubahan input operator laporan harian tanggal " . ($report->report_date ? $report->report_date->toDateString() : $report->created_at),
                        oldValues: $original,
                        newValues: $dirty
                    );
                }
            }
        });
    }

    protected $appends = [
        'totalisator_awal',
        'stik_awal',
        'stok_awal',
        'stok_akhir_aktual',
        'test_pump',
        'penerimaan',
        'volume_penjualan',
        'stok_akhir_teoritis',
        'losses_gain',
        'losses_gain_rupiah',
        'losses_gain_kategori',
        'pengeluaran',
        'rupiah_penjualan',
        'pendapatan',
        'pendapatan_akhir',
        'disetorkan',
        'selisih_setoran',
        'belum_disetorkan',
        'volume_penjualan_teoritis',
        'rupiah_penjualan_teoritis',
        'volume_penjualan_aktual',
        'rupiah_penjualan_aktual',
        'omset_plus_losses'
    ];

    public function operator()
    {
        return $this->belongsTo(Operator::class);
    }
    public function shop()
    {
        return $this->belongsTo(Shop::class);
    }

    public function incomings()
    {
        return $this->hasMany(Incoming::class);
    }

    public function soOrderTrips()
    {
        return $this->hasMany(SoOrderTrip::class);
    }

    public function testPumps()
    {
        return $this->hasMany(TestPump::class);
    }

    public function spendings()
    {
        return $this->hasMany(Spending::class);
    }

    public function price()
    {
        return $this->belongsTo(Price::class);
    }

    public function excelUpload()
    {
        return $this->belongsTo(ExcelUpload::class, 'excel_upload_id');
    }

    public function backdateFile()
    {
        return $this->belongsTo(BackdateExcelFile::class, 'backdate_file_id');
    }

    public function periods()
    {
        return $this->hasMany(DailyReportPeriod::class);
    }

    public function receivables()
    {
        return $this->hasMany(Receivable::class);
    }

    public function receivablePayments()
    {
        return $this->hasMany(ReceivablePayment::class);
    }

    protected static $allReportsByShop = [];
    protected static $allReportsByOperator = [];

    public static function clearInternalCache(): void
    {
        self::$allReportsByShop = [];
        self::$allReportsByOperator = [];
    }

    public function latestByShop()
    {
        if (!isset(self::$allReportsByShop[$this->shop_id])) {
            self::$allReportsByShop[$this->shop_id] = self::where('shop_id', $this->shop_id)
                ->orderBy('created_at', 'desc')
                ->get();
        }

        $currentTimestamp = strtotime($this->created_at);
        return self::$allReportsByShop[$this->shop_id]
            ->first(function ($report) use ($currentTimestamp) {
                return strtotime($report->created_at) < $currentTimestamp;
            });
    }

    public function latestByOperator()
    {
        if (!isset(self::$allReportsByOperator[$this->operator_id])) {
            self::$allReportsByOperator[$this->operator_id] = self::where('operator_id', $this->operator_id)
                ->orderBy('created_at', 'desc')
                ->get();
        }

        $currentTimestamp = strtotime($this->created_at);
        return self::$allReportsByOperator[$this->operator_id]
            ->first(function ($report) use ($currentTimestamp) {
                return strtotime($report->created_at) < $currentTimestamp;
            });
    }

    public function getTotalisatorAwalAttribute()
    {
        if (isset($this->attributes['totalisator_awal']) && $this->attributes['totalisator_awal'] !== null) {
            return floatval($this->attributes['totalisator_awal']);
        }
        return $this->latestByShop() ?  $this->latestByShop()->totalisator_akhir : ($this->shop ? $this->shop->totalisator_awal : 0);
    }

    public function getStikAwalAttribute()
    {
        if (isset($this->attributes['stik_awal']) && $this->attributes['stik_awal'] !== null) {
            return floatval($this->attributes['stik_awal']);
        }
        return  $this->latestByShop() ?  $this->latestByShop()->stik_akhir : ($this->shop ? $this->shop->stik_awal : 0);
    }

    public function getStokAwalAttribute()
    {
        if (isset($this->attributes['stok_awal']) && $this->attributes['stok_awal'] !== null && floatval($this->attributes['stok_awal']) > 0) {
            return round(floatval($this->attributes['stok_awal']), 3);
        }
        $prev = $this->latestByShop();
        if ($prev) {
            return round(floatval($prev->stok_akhir_aktual), 3);
        }
        $stikAwal = floatval($this->stik_awal);
        if ($stikAwal > 200) {
            return round($stikAwal, 3);
        }
        $skala = ($this->shop && floatval($this->shop->skala) > 0) ? floatval($this->shop->skala) : 21.49;
        return round($stikAwal * $skala, 3);
    }

    public function getStokAkhirAktualAttribute()
    {
        if (!empty($this->attributes['is_rain_pending_stik'])) {
            return round(floatval($this->stok_akhir_teoritis), 3);
        }

        $stik = floatval($this->attributes['stik_akhir'] ?? 0);
        if ($stik > 200) {
            return round($stik, 3);
        }
        $skala = ($this->shop && floatval($this->shop->skala) > 0) ? floatval($this->shop->skala) : 21.49;
        return round($stik * $skala, 3);
    }

    public function getTestPumpAttribute()
    {
        if (isset($this->attributes['test_pump_volume']) && floatval($this->attributes['test_pump_volume']) > 0) {
            return floatval($this->attributes['test_pump_volume']);
        }
        return $this->testPumps->sum('volume');
    }

    public function getPenerimaanAttribute()
    {
        if (isset($this->attributes['penerimaan_volume']) && floatval($this->attributes['penerimaan_volume']) > 0) {
            return floatval($this->attributes['penerimaan_volume']);
        }
        return $this->incomings->sum('volume');
    }

    public function getVolumePenjualanTeoritisAttribute()
    {
        $ta = floatval($this->totalisator_akhir);
        if ($ta <= 0) {
            return 0;
        }
        $awal = floatval($this->totalisator_awal);
        
        if ($this->periods()->exists()) {
            $totalVolume = 0;
            foreach ($this->periods as $period) {
                $totalVolume += (floatval($period->totalisator_akhir) - floatval($period->totalisator_awal));
            }
            return $totalVolume;
        }
        return max(0.0, $ta - $awal);
    }

    public function getRupiahPenjualanTeoritisAttribute()
    {
        if ($this->periods()->exists()) {
            $totalRupiah = 0;
            foreach ($this->periods as $period) {
                $vol = floatval($period->totalisator_akhir) - floatval($period->totalisator_awal);
                $totalRupiah += ($vol * ($period->price ? floatval($period->price->harga_jual) : 0));
            }
            return round($totalRupiah, 0);
        }
        $priceJual = (isset($this->attributes['harga_jual_snapshot']) && floatval($this->attributes['harga_jual_snapshot']) > 0)
            ? floatval($this->attributes['harga_jual_snapshot'])
            : ($this->price ? floatval($this->price->harga_jual) : 0);

        if ($priceJual <= 0) {
            $evalDate = $this->report_date ? $this->report_date->toDateString() : Carbon::parse($this->created_at)->toDateString();
            $fallbackPrice = Price::where(function($q) {
                $q->where('shop_id', $this->shop_id)->orWhereNull('shop_id');
            })->where('effective_at', '<=', $evalDate . ' 23:59:59')
              ->latest('effective_at')
              ->first();
            $priceJual = $fallbackPrice ? floatval($fallbackPrice->harga_jual) : 0;
        }

        return round($this->volume_penjualan_teoritis * $priceJual, 0);
    }

    public function getVolumePenjualanAktualAttribute()
    {
        // Volume Aktual = Volume_Teoritis - Test_Pump - BBM_Lain2
        // BBM_Lain2 = BBM keluar tapi bukan penjualan (jarang, default 0)
        $bbmLain2 = floatval($this->attributes['bbm_keluar_lain'] ?? 0);
        return round(max(0.0, $this->volume_penjualan_teoritis - $this->test_pump - $bbmLain2), 3);
    }

    public function getRupiahPenjualanAktualAttribute()
    {
        if ($this->periods()->exists()) {
            $totalRupiah = 0;
            $lastPriceJual = 0;
            foreach ($this->periods as $period) {
                $vol = floatval($period->totalisator_akhir) - floatval($period->totalisator_awal);
                $totalRupiah += ($vol * ($period->price ? floatval($period->price->harga_jual) : 0));
                $lastPriceJual = $period->price ? floatval($period->price->harga_jual) : 0;
            }
            return round(max(0.0, $totalRupiah - ($this->test_pump * $lastPriceJual)), 0);
        }
        // Prioritaskan snapshot harga untuk integritas data historis
        $priceJual = (isset($this->attributes['harga_jual_snapshot']) && floatval($this->attributes['harga_jual_snapshot']) > 0)
            ? floatval($this->attributes['harga_jual_snapshot'])
            : ($this->price ? floatval($this->price->harga_jual) : 0);

        // Fallback sekunder jika snapshot dan price_id kosong: ambil harga aktif outlet berdasarkan effective_at
        if ($priceJual <= 0) {
            $evalDate = $this->report_date ? $this->report_date->toDateString() : Carbon::parse($this->created_at)->toDateString();
            $fallbackPrice = Price::where(function($q) {
                $q->where('shop_id', $this->shop_id)->orWhereNull('shop_id');
            })->where('effective_at', '<=', $evalDate . ' 23:59:59')
              ->latest('effective_at')
              ->first();
            $priceJual = $fallbackPrice ? floatval($fallbackPrice->harga_jual) : 0;
        }

        return round($this->volume_penjualan_aktual * $priceJual, 0);
    }

    public function getVolumePenjualanAttribute()
    {
        return $this->volume_penjualan_aktual;
    }

    public function getRupiahPenjualanAttribute()
    {
        return $this->rupiah_penjualan_aktual;
    }

    public function getStokAkhirTeoritisAttribute()
    {
        // Stok_Teoritis = Stok_Awal + Penerimaan_BBM - BBM_Keluar_Lain - Volume_Penjualan_Aktual
        // Rumus Excel: Q = N + P - J - L (Keluar tangki riil = L + J = F - H)
        $bbmKeluarLain = floatval($this->bbm_keluar_lain ?? 0);
        return round($this->stok_awal + $this->penerimaan - $bbmKeluarLain - $this->volume_penjualan_aktual, 3);
    }

    public function getOmsetPlusLossesAttribute()
    {
        $lg = $this->losses_gain;
        $perlakuan = 'losses_only';
        if ($this->shop && $this->shop->payrollSystems()->exists()) {
            $ps = $this->shop->payrollSystems()->first();
            $date = $this->report_date ? $this->report_date->toDateString() : Carbon::parse($this->created_at)->toDateString();
            $perlakuan = $ps->getEffectivePerlakuanLossesGain($date);
        }

        return match ($perlakuan) {
            'losses_only' => $lg < 0 ? max(0.0, round($this->volume_penjualan_aktual + $lg, 3)) : round($this->volume_penjualan_aktual, 3),
            'losses_dan_gain' => max(0.0, round($this->volume_penjualan_aktual + $lg, 3)),
            'abaikan_losses_gain' => round($this->volume_penjualan_aktual, 3),
            default => $lg < 0 ? max(0.0, round($this->volume_penjualan_aktual + $lg, 3)) : round($this->volume_penjualan_aktual, 3),
        };
    }

    public function getPenjualanLossesDAttribute()
    {
        return $this->omset_plus_losses;
    }

    public function getLossesGainAttribute()
    {
        return round($this->stok_akhir_aktual - $this->stok_akhir_teoritis, 3);
    }

    /**
     * Kategori Losses/Gain dengan 3 nilai: "Losses", "Gain", "Pas".
     * - "Pas"    : losses_gain == 0 (tepat, tidak ada selisih stok)
     * - "Losses" : losses_gain < 0  (stok aktual < teoritis — dikurangi ke gaji jika perlakuan_losses_gain = losses_only)
     * - "Gain"   : losses_gain > 0  (stok aktual > teoritis — tidak menambah gaji pada perlakuan_losses_gain = losses_only)
     */
    public function getLossesGainKategoriAttribute(): string
    {
        $lg = $this->losses_gain;
        if ($lg == 0) return 'Pas';
        return $lg < 0 ? 'Losses' : 'Gain';
    }

    public function getLossesGainRupiahAttribute()
    {
        $priceBeli = 0;
        // Prioritaskan snapshot harga agar data historis tidak berubah jika harga diedit retroaktif
        if (isset($this->attributes['harga_beli_snapshot']) && floatval($this->attributes['harga_beli_snapshot']) > 0) {
            $priceBeli = floatval($this->attributes['harga_beli_snapshot']);
        } elseif ($this->periods()->exists() && $this->periods->last() && $this->periods->last()->price) {
            $priceBeli = floatval($this->periods->last()->price->harga_beli);
        } elseif ($this->price && floatval($this->price->harga_beli) > 0) {
            $priceBeli = floatval($this->price->harga_beli);
        } else {
            $evalDate = $this->report_date ? $this->report_date->toDateString() : Carbon::parse($this->created_at)->toDateString();
            $fallbackPrice = Price::where(function($q) {
                $q->where('shop_id', $this->shop_id)->orWhereNull('shop_id');
            })->where('effective_at', '<=', $evalDate . ' 23:59:59')
              ->latest('effective_at')
              ->first();
            $priceBeli = $fallbackPrice ? floatval($fallbackPrice->harga_beli) : 0;
        }
        return round($this->losses_gain * $priceBeli, 0);
    }

    public function getPengeluaranAttribute()
    {
        return round($this->spendings->sum('jumlah'), 0);
    }

    public function getTotalSpendingsAttribute()
    {
        return $this->pengeluaran;
    }

    public function getPendapatanAttribute()
    {
        return round($this->rupiah_penjualan_aktual - $this->pengeluaran, 0);
    }

    /**
     * Pendapatan Akhir Operasional Kas Harian (Spec Section 3.2):
     * Pendapatan_Akhir = Pendapatan_Bersih_Ops - Hutang_Bakulan_Baru + Pelunasan_Bakulan
     * Merefleksikan kas riil yang wajib disetorkan operator hari ini.
     */
    public function getPendapatanAkhirAttribute()
    {
        $hutangBaru = floatval($this->attributes['hutang_bakulan'] ?? 0);
        $pelunasan  = floatval($this->attributes['pelunasan_bakulan'] ?? 0);
        return round($this->pendapatan - $hutangBaru + $pelunasan, 0);
    }

    public function kolektan()
    {
        return $this->belongsTo(Kolektan::class);
    }

    public function deposits()
    {
        return $this->hasMany(DailyReportDeposit::class);
    }

    public function getDisetorkanAttribute()
    {
        $hasDeposits = $this->relationLoaded('deposits') ? $this->deposits->isNotEmpty() : $this->deposits()->exists();
        if ($hasDeposits) {
            $deposits = $this->relationLoaded('deposits') ? $this->deposits : $this->deposits()->with('category')->get();
            return round(floatval($deposits->filter(fn($d) => $d->category && $d->category->termasuk_dalam_setoran)->sum('jumlah')), 0);
        }
        $sum = floatval($this->setor_tunai ?? 0) + floatval($this->setor_qris ?? 0) + floatval($this->setor_transfer ?? 0) + floatval($this->setor_kolektan ?? 0);
        if ($sum > 0) {
            return round($sum, 0);
        }
        return round(floatval($this->attributes['disetorkan'] ?? 0), 0);
    }

    public function getSelisihSetoranAttribute()
    {
        // Selisih_Setoran = Total_Setoran - Pendapatan_Akhir (Kas yang wajib disetor)
        // Positif = lebih setor, Negatif = kurang setor.
        return round($this->disetorkan - $this->pendapatan_akhir, 0);
    }

    public function getBelumDisetorkanAttribute()
    {
        if (isset($this->attributes['running_balance_setoran']) && $this->attributes['running_balance_setoran'] !== null) {
            return round(floatval($this->attributes['running_balance_setoran']), 0);
        }
        $kemarin = $this->latestByShop() ? floatval($this->latestByShop()->belum_disetorkan) : ($this->shop ? floatval($this->shop->uang_belum_disetor_awal ?? 0) : 0);
        return round($kemarin + $this->selisih_setoran, 0);
    }
}
