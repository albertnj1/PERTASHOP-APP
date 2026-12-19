@extends('layouts.master')
@section('title', 'Laporan Backdate - ' . $backdateExcelFile->original_filename)

@section('content')
@php
    $meta = $summary['meta'] ?? [];
    $s = $summary['summary'] ?? [];
    $segments = $summary['segments'] ?? [];
    $dailyRows = $summary['daily_rows'] ?? [];
    $dailyDoPurchases = $summary['daily_do_purchases'] ?? [];
    $doPurchases = $summary['do_purchases'] ?? [];
    $pembelianDoLiter = floatval($s['total_pembelian_do_liter'] ?? array_sum(array_column($dailyRows, 'pembelian_do_liter')));
    $fieldAudit = $summary['field_audit'] ?? [];
    $rincianBiaya = $s['pengeluaran_harian_rincian'] ?? [];
    $profitSharing = $summary['profit_sharing'] ?? null;
    $modalKerja = $summary['modal_kerja'] ?? null;
    $isGridTemplate = ($backdateExcelFile->file_path === 'grid_template') || (($summary['source_type'] ?? '') === 'grid_template');

    $omsetRp = floatval($s['total_omset_rp'] ?? 0);
    $labaKotorRp = floatval($s['total_laba_kotor_rp'] ?? 0);
    $totalBiayaRp = floatval($s['total_biaya_operasional_rp'] ?? 0);
    $labaOpsRp = floatval($s['laba_operasional_bersih_rp'] ?? 0);
    $lgLiter = floatval($s['total_losses_gain_liter'] ?? 0);
    $lgRp = floatval($s['total_losses_gain_rp'] ?? 0);
    $selisihExcel = floatval($s['selisih_liter_hitung_vs_excel'] ?? 0);

    $pctLabaKotor = $omsetRp > 0 ? max(0, min(100, round(($labaKotorRp / $omsetRp) * 100, 1))) : 0;
    $pctBiaya = $labaKotorRp > 0 ? max(0, min(100, round(($totalBiayaRp / $labaKotorRp) * 100, 1))) : ($totalBiayaRp > 0 ? 100 : 0);
    $pctBersih = $labaKotorRp > 0 ? max(0, round(100 - $pctBiaya, 1)) : 0;

    $expenseRows = [
        ['label' => 'Gaji Operator (Sheet Gaji/Rekap)', 'val' => floatval($s['gaji_operator_terdeteksi_rp'] ?? 0)],
        ['label' => 'Gaji Admin (Sheet Gaji/Rekap)', 'val' => floatval($s['gaji_admin_terdeteksi_rp'] ?? 0)],
        ['label' => 'Ongkos Bongkar / Curah', 'val' => floatval($rincianBiaya['ongkos_bongkar'] ?? 0)],
        ['label' => 'Biaya Transfer Bank', 'val' => floatval($rincianBiaya['biaya_tf'] ?? 0)],
        ['label' => 'Listrik & Air Bersih', 'val' => floatval($rincianBiaya['listrik'] ?? 0) + floatval($rincianBiaya['air'] ?? 0)],
        ['label' => 'Internet & ATK', 'val' => floatval($rincianBiaya['internet'] ?? 0) + floatval($rincianBiaya['atk'] ?? 0)],
        ['label' => 'Cashback & Discount', 'val' => floatval($rincianBiaya['cashback'] ?? 0) + floatval($rincianBiaya['discount'] ?? 0)],
        ['label' => 'Lain-lain Harian', 'val' => floatval($rincianBiaya['lain_lain'] ?? 0)],
    ];
    $maxExpense = max(1, max(array_column($expenseRows, 'val')));
@endphp

<style>
  .bd-shell {
    font-variant-numeric: tabular-nums;
    color: #0f172a;
  }
  .bd-masthead {
    background: #14261b;
    color: #ffffff;
    border-radius: 12px;
    border-bottom: 4px solid #047857;
    padding: 18px 20px;
  }
  .bd-kicker {
    font-size: 11px;
    font-weight: 700;
    letter-spacing: 0.5px;
    color: #a7f3d0;
    text-transform: uppercase;
  }
  .bd-back-link {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    color: #e2e8f0;
    font-size: 12.5px;
    font-weight: 600;
    margin-bottom: 6px;
    text-decoration: none;
  }
  .bd-back-link:hover,
  .bd-back-link:focus-visible {
    color: #ffffff;
    text-decoration: underline;
    outline: none;
  }
  .bd-card {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
  }
  .bd-hero-grid {
    display: grid;
    grid-template-columns: 1.35fr 2fr;
    gap: 14px;
  }
  @media (max-width: 1024px) {
    .bd-hero-grid {
      grid-template-columns: 1fr;
    }
  }
  .bd-spotlight {
    background: #f4f6f3;
    border: 1px solid #cbd5e1;
    border-top: 3px solid #047857;
    border-radius: 12px;
    padding: 16px 18px;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
  }
  .bd-telemetry-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 12px;
  }
  @media (max-width: 600px) {
    .bd-telemetry-grid {
      grid-template-columns: 1fr;
    }
  }
  .bd-stat-card {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 10px;
    padding: 13px 15px;
  }
  .bd-stat-label {
    font-size: 11.5px;
    font-weight: 700;
    color: #475569;
    text-transform: uppercase;
    margin-bottom: 4px;
  }
  .bd-stat-value {
    font-size: 19px;
    font-weight: 700;
    color: #0f172a;
    line-height: 1.25;
  }
  .bd-stat-sub {
    font-size: 12px;
    color: #334155;
    margin-top: 5px;
    line-height: 1.45;
  }
  .bd-ratio-track {
    height: 8px;
    width: 100%;
    background: #e2e8f0;
    border-radius: 4px;
    overflow: hidden;
    display: flex;
    margin: 10px 0 6px;
  }
  .bd-section-head {
    display: flex;
    justify-content: space-between;
    align-items: center;
    border-bottom: 2px solid #14261b;
    padding-bottom: 6px;
    margin-bottom: 10px;
  }
  .bd-section-title {
    font-size: 14px;
    font-weight: 700;
    color: #14261b;
    text-transform: uppercase;
    margin: 0;
  }
  .bd-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 12.5px;
  }
  .bd-table th,
  .bd-table td {
    padding: 7px 9px;
    border: 1px solid #e2e8f0;
    vertical-align: middle;
  }
  .bd-table thead th {
    background: #14261b;
    color: #ffffff;
    font-weight: 700;
    font-size: 11.5px;
    white-space: nowrap;
  }
  .bd-table tbody tr:nth-child(even) {
    background: #f8faf8;
  }
  .bd-table tbody tr:hover {
    background: #f1f5f9;
  }
  .bd-row-delivery {
    background: #ecfdf5 !important;
  }
  .bd-row-alert {
    background: #fef2f2 !important;
  }
  .bd-table-total td {
    background: #e2e8f0;
    font-weight: 700;
    border-top: 2px solid #14261b;
  }
  .bd-btn-primary {
    background: #047857;
    color: #ffffff;
    border: 1px solid #34d399;
    border-radius: 8px;
    min-height: 44px;
    padding: 8px 15px;
    font-size: 13px;
    font-weight: 700;
    display: inline-flex;
    align-items: center;
    gap: 6px;
    transition: background-color 150ms ease;
  }
  .bd-btn-primary:hover {
    background: #065f46;
    color: #ffffff;
    text-decoration: none;
  }
  .bd-btn-light {
    background: #ffffff;
    color: #0f172a;
    border: 1px solid #cbd5e1;
    border-radius: 8px;
    min-height: 44px;
    padding: 8px 14px;
    font-size: 13px;
    font-weight: 600;
    display: inline-flex;
    align-items: center;
    gap: 6px;
    transition: background-color 150ms ease;
  }
  .bd-btn-light:hover {
    background: #f1f5f9;
    color: #0f172a;
    text-decoration: none;
  }
  .bd-filter-btn {
    background: #ffffff;
    color: #334155;
    border: 1px solid #cbd5e1;
    border-radius: 6px;
    padding: 5px 11px;
    font-size: 12px;
    font-weight: 600;
    cursor: pointer;
    transition: background-color 150ms ease, color 150ms ease;
  }
  .bd-filter-btn.active {
    background: #14261b;
    color: #ffffff;
    border-color: #14261b;
  }
  .bd-btn-primary:focus-visible,
  .bd-btn-light:focus-visible,
  .bd-filter-btn:focus-visible {
    outline: 2px solid #047857;
    outline-offset: 2px;
  }
  @media (prefers-reduced-motion: reduce) {
    .bd-btn-primary,
    .bd-btn-light,
    .bd-filter-btn {
      transition: none;
    }
  }
  .bd-badge-ok {
    display: inline-block;
    background: #dcfce7;
    color: #15803d;
    border-radius: 6px;
    padding: 2px 8px;
    font-size: 11px;
    font-weight: 700;
  }
  .bd-badge-warn {
    display: inline-block;
    background: #fef3c7;
    color: #b45309;
    border-radius: 6px;
    padding: 2px 8px;
    font-size: 11px;
    font-weight: 700;
  }
  .bd-exp-track {
    width: 64px;
    height: 6px;
    background: #e2e8f0;
    border-radius: 3px;
    overflow: hidden;
    display: inline-block;
    vertical-align: middle;
  }
  .bd-exp-fill {
    height: 100%;
    background: #047857;
  }
  .bd-scroll-daily {
    max-height: 540px;
    overflow: auto;
  }
  .bd-scroll-daily thead th {
    position: sticky;
    top: 0;
    z-index: 2;
  }
</style>

<div class="container-fluid py-3 bd-shell">
  @if(session('success'))
    <div class="alert alert-success alert-dismissible fade show mb-3" role="alert" style="border-radius: 8px;">
      {{ session('success') }}
      <button type="button" class="close" data-dismiss="alert" aria-label="Tutup"><span>&times;</span></button>
    </div>
  @endif

  @if(session('error'))
    <div class="alert alert-danger alert-dismissible fade show mb-3" role="alert" style="border-radius: 8px;">
      {{ session('error') }}
      <button type="button" class="close" data-dismiss="alert" aria-label="Tutup"><span>&times;</span></button>
    </div>
  @endif

  {{-- Masthead Arsip Backdate --}}
  <div class="bd-masthead mb-3">
    <div class="d-flex flex-wrap align-items-center justify-content-between" style="gap: 14px;">
      <div>
        <a href="{{ route('backdate-excel-files.index') }}" class="bd-back-link">
          <i class="fas fa-arrow-left" aria-hidden="true"></i> Kembali ke Arsip Backdate
        </a>
        <div class="bd-kicker">Murni Arsip Backdate | Perhitungan Sistem Mandiri</div>
        <h1 class="mb-1 mt-1" style="font-size: 22px; font-weight: 700; color: #ffffff;">
          Laporan Backdate Mandiri: {{ $backdateExcelFile->shop->nama ?? 'Pertashop' }} ({{ $backdateExcelFile->formatted_period }})
        </h1>
        <div style="font-size: 12.5px; color: #cbd5e1;">
          Berkas: <strong style="color: #ffffff;">{{ $backdateExcelFile->original_filename }}</strong>
          | Sheet: <strong style="color: #ffffff;">{{ $meta['daily_sheet_name'] ?? '-' }}</strong>
          | {{ $s['total_hari_aktif'] ?? 0 }} Hari / {{ $s['total_shift'] ?? 0 }} Shift
          | Skala: {{ number_format($meta['skala_tangki'] ?? 21.49, 2, ',', '.') }} ℓ/cm
        </div>
      </div>

      <div class="d-flex flex-wrap align-items-center" style="gap: 8px;">
        @if(Auth::user()->role !== 'investor' && $isGridTemplate)
          <a href="{{ route('backdate-excel-files.index', ['shop_id' => $backdateExcelFile->shop_id, 'bulan_tahun' => $backdateExcelFile->bulan_tahun, 'edit_file_id' => $backdateExcelFile->id]) }}" class="bd-btn-light" style="border-color: #f59e0b; color: #92400e; background: #fffbeb;">
            <i class="fas fa-edit" aria-hidden="true"></i> Edit di Grid
          </a>
        @endif
        <a href="{{ route('backdate-excel-files.download-pdf', $backdateExcelFile->id) }}" class="bd-btn-primary">
          <i class="fas fa-file-pdf" aria-hidden="true"></i> Unduh PDF Backdate
        </a>
        <a href="{{ route('backdate-excel-files.download', $backdateExcelFile->id) }}" class="bd-btn-light">
          <i class="fas fa-file-excel" aria-hidden="true"></i> {{ $isGridTemplate ? 'Unduh Excel' : 'Unduh Excel Asli' }}
        </a>
        @if(Auth::user()->role !== 'investor')
          <form action="{{ route('backdate-excel-files.sync', $backdateExcelFile->id) }}" method="POST" class="d-inline">
            @csrf
            <button type="submit" class="bd-btn-light" title="Hitung ulang metrik arsip backdate">
              <i class="fas fa-sync-alt" aria-hidden="true"></i> Hitung Ulang
            </button>
          </form>
        @endif
      </div>
    </div>
  </div>

  {{-- Hero Laba Bersih + 4 Kartu Telemetri Operasional --}}
  <div class="bd-hero-grid mb-3">
    <div class="bd-spotlight">
      <div>
        <div class="bd-stat-label">Laba Operasional Bersih (Hitung Sistem)</div>
        <div style="font-size: 28px; font-weight: 800; color: {{ $labaOpsRp < 0 ? '#b91c1c' : '#047857' }}; line-height: 1.2;">
          Rp {{ number_format($labaOpsRp, 0, ',', '.') }}
        </div>
        <div class="bd-ratio-track" aria-label="Proporsi Laba Bersih dibanding Total Biaya">
          <div style="width: {{ max(2, $pctBersih) }}%; background: #047857;" title="Laba Bersih {{ $pctBersih }}%"></div>
          <div style="width: {{ max(0, $pctBiaya) }}%; background: #b45309;" title="Biaya {{ $pctBiaya }}%"></div>
        </div>
        <div style="font-size: 12px; color: #334155;">
          Dari Laba Kotor <strong>Rp {{ number_format($labaKotorRp, 0, ',', '.') }}</strong>:
          <strong style="color: #047857;">{{ $pctBersih }}% Bersih</strong> | <strong style="color: #b45309;">{{ $pctBiaya }}% Biaya Operasional</strong> (Rp {{ number_format($totalBiayaRp, 0, ',', '.') }})
        </div>
      </div>

      <div class="mt-3 pt-2" style="border-top: 1px solid #cbd5e1; font-size: 12.5px; color: #334155;">
        Omset Total: <strong>Rp {{ number_format($omsetRp, 0, ',', '.') }}</strong> (Margin Kotor: <strong>{{ $pctLabaKotor }}%</strong>)
      </div>
    </div>

    <div class="bd-telemetry-grid">
      <div class="bd-stat-card">
        <div class="bd-stat-label">Penjualan Bersih (Nozzle)</div>
        <div class="bd-stat-value">{{ number_format($s['total_liter_terjual'] ?? 0, 2, ',', '.') }} ℓ</div>
        <div class="bd-stat-sub">
          Keluar Meter: {{ number_format($s['total_keluar_nozzle_liter'] ?? 0, 2, ',', '.') }} ℓ | Test Pump: {{ number_format($s['total_test_pump_liter'] ?? 0, 2, ',', '.') }} ℓ<br>
          Rata-rata Harian: <strong>{{ number_format($s['rata_rata_harian_liter'] ?? 0, 1, ',', '.') }} ℓ/hari</strong>
        </div>
      </div>

      <div class="bd-stat-card">
        <div class="bd-stat-label">Mutasi BBM &amp; Losses / Gain</div>
        <div class="bd-stat-value" style="color: {{ $lgLiter < 0 ? '#b91c1c' : '#047857' }};">
          {{ ($lgLiter > 0 ? '+' : '') . number_format($lgLiter, 2, ',', '.') }} ℓ
        </div>
        <div class="bd-stat-sub">
          @if($pembelianDoLiter > 0)
            Beli DO: <strong>{{ number_format($pembelianDoLiter, 0, ',', '.') }} ℓ</strong> ({{ number_format($pembelianDoLiter / 1000, 2, ',', '.') }} KL) |
          @endif
          BBM Masuk: <strong>{{ number_format($s['total_bbm_datang_liter'] ?? 0, 0, ',', '.') }} ℓ</strong> ({{ number_format($s['total_bbm_datang_kl'] ?? 0, 2, ',', '.') }} KL)<br>
          Valuasi: <strong>{{ ($lgRp < 0 ? '-Rp ' : '+Rp ') . number_format(abs($lgRp), 0, ',', '.') }}</strong> ({{ number_format($s['total_losses_gain_persen'] ?? 0, 2, ',', '.') }}%)
        </div>
      </div>

      <div class="bd-stat-card">
        <div class="bd-stat-label">Posisi Stok Tangki</div>
        <div class="bd-stat-value">{{ number_format(($s['stok_akhir_aktual_liter'] ?? 0) > 0 ? $s['stok_akhir_aktual_liter'] : ($s['stok_akhir_teoritis_liter'] ?? 0), 2, ',', '.') }} ℓ</div>
        <div class="bd-stat-sub">
          Stok Awal: {{ number_format($s['stok_awal_liter'] ?? 0, 2, ',', '.') }} ℓ<br>
          Teoritis Akhir: {{ number_format($s['stok_akhir_teoritis_liter'] ?? 0, 2, ',', '.') }} ℓ | Stik: {{ number_format($s['stik_akhir_cm'] ?? 0, 1, ',', '.') }} cm
        </div>
      </div>

      <div class="bd-stat-card">
        <div class="bd-stat-label">Audit vs Excel &amp; Setoran</div>
        <div class="bd-stat-value" style="color: {{ abs($selisihExcel) > 0.5 ? '#b45309' : '#047857' }};">
          {{ ($selisihExcel > 0 ? '+' : '') . number_format($selisihExcel, 2, ',', '.') }} ℓ
        </div>
        <div class="bd-stat-sub">
          Tercatat Excel: {{ number_format($s['total_liter_excel'] ?? 0, 2, ',', '.') }} ℓ<br>
          Setoran Masuk: <strong>Rp {{ number_format($s['total_disetorkan_rp'] ?? 0, 0, ',', '.') }}</strong>
        </div>
      </div>
    </div>
  </div>

  {{-- Segmen Harga + Komposisi Biaya + Audit Input --}}
  <div class="row mb-3">
    <div class="col-lg-7 mb-3 mb-lg-0">
      <div class="bd-card p-3 h-100">
        <div class="bd-section-head">
          <h2 class="bd-section-title">1. Rekap Per Segmen Harga (Dihitung Sistem)</h2>
          <span style="font-size: 12px; color: #475569;">{{ count($segments) }} Segmen</span>
        </div>
        <div class="table-responsive">
          <table class="bd-table">
            <thead>
              <tr>
                <th>Periode Segmen</th>
                <th class="text-right">Harga Beli</th>
                <th class="text-right">Harga Jual</th>
                <th class="text-right">Margin/ℓ</th>
                <th class="text-right">Terjual (ℓ)</th>
                <th class="text-right">BBM Masuk</th>
                <th class="text-right">Losses/Gain</th>
                <th class="text-right">Laba Kotor</th>
              </tr>
            </thead>
            <tbody>
              @forelse($segments as $seg)
                <tr>
                  <td>
                    <strong>#{{ $seg['segmen_index'] }}</strong>
                    {{ \Carbon\Carbon::parse($seg['start_date'])->format('d/m') }}-{{ \Carbon\Carbon::parse($seg['end_date'])->format('d/m/y') }}
                    <div style="font-size: 11px; color: #475569;">{{ $seg['days_count'] }} hari</div>
                  </td>
                  <td class="text-right">Rp {{ number_format($seg['harga_beli'], 2, ',', '.') }}</td>
                  <td class="text-right">Rp {{ number_format($seg['harga_jual'], 0, ',', '.') }}</td>
                  <td class="text-right" style="color: #047857; font-weight: 600;">Rp {{ number_format($seg['margin_per_liter'] ?? ($seg['harga_jual'] - $seg['harga_beli']), 0, ',', '.') }}</td>
                  <td class="text-right font-weight-bold">{{ number_format($seg['penjualan_liter'], 2, ',', '.') }}</td>
                  <td class="text-right">{{ number_format($seg['bbm_datang_liter'], 0, ',', '.') }} ℓ</td>
                  <td class="text-right" style="color: {{ $seg['losses_gain_liter'] < 0 ? '#b91c1c' : '#047857' }};">
                    {{ ($seg['losses_gain_liter'] > 0 ? '+' : '') . number_format($seg['losses_gain_liter'], 2, ',', '.') }} ℓ
                  </td>
                  <td class="text-right font-weight-bold">
                    Rp {{ number_format($seg['laba_kotor_rp'], 0, ',', '.') }}
                    @if(($seg['revaluasi_stok_rp'] ?? 0) != 0)
                      <div style="margin-top: 2px;">
                        <span class="bd-badge-warn">Rev. Stok: {{ number_format($seg['revaluasi_stok_rp'], 0, ',', '.') }}</span>
                      </div>
                    @endif
                  </td>
                </tr>
              @empty
                <tr><td colspan="8" class="text-center text-muted py-3">Belum ada segmen harga terbaca.</td></tr>
              @endforelse
            </tbody>
          </table>
        </div>

        @if(!empty($dailyDoPurchases) || !empty($doPurchases))
          <div class="bd-section-head mt-3">
            <h2 class="bd-section-title">2. Pembelian BBM &amp; Catatan DO ({{ number_format($s['total_do_pembelian_kl'] ?? 0, 2, ',', '.') }} KL)</h2>
            <span style="font-size: 12px; color: #475569;">
              Masuk Tangki: <strong>{{ number_format($s['total_bbm_datang_liter'] ?? 0, 0, ',', '.') }} ℓ</strong>
            </span>
          </div>
          @if(!empty($dailyDoPurchases))
            <div class="mb-2" style="font-size: 12px; color: #334155;">
              <strong>Pembelian BBM (Sheet Harian):</strong> {{ number_format($pembelianDoLiter, 0, ',', '.') }} ℓ ({{ number_format($pembelianDoLiter / 1000, 2, ',', '.') }} KL dalam {{ count($dailyDoPurchases) }} kali order)
              <div class="d-flex flex-wrap mt-1" style="gap: 4px;">
                @foreach($dailyDoPurchases as $ddo)
                  <span style="background: #fffbeb; border: 1px solid #fde68a; color: #92400e; border-radius: 5px; padding: 2px 7px; font-size: 11px;">
                    {{ \Carbon\Carbon::parse($ddo['tanggal'])->format('d M') }}: <strong>{{ number_format($ddo['liter'], 0, ',', '.') }} ℓ</strong>
                  </span>
                @endforeach
              </div>
            </div>
          @endif
          @if(!empty($doPurchases))
            <div class="table-responsive">
              <table class="bd-table">
                <thead>
                  <tr>
                    <th>Catatan Sheet DO</th>
                    <th class="text-right">Volume (KL)</th>
                    <th class="text-right">Harga Tebus / Liter</th>
                    <th class="text-right">Total Nominal</th>
                  </tr>
                </thead>
                <tbody>
                  @foreach($doPurchases as $do)
                    @php $outOfPeriod = isset($do['in_period']) && $do['in_period'] === false; @endphp
                    <tr>
                      <td>
                        {{ $do['tanggal_raw'] ?: '-' }}
                        @if($outOfPeriod)
                          <span class="bd-badge-warn ml-1">Di luar periode {{ $summary['period'] ?? '' }}</span>
                        @endif
                      </td>
                      <td class="text-right font-weight-bold">{{ number_format($do['jumlah_kl'], 2, ',', '.') }} KL</td>
                      <td class="text-right">Rp {{ number_format($do['harga_beli_per_liter'], 2, ',', '.') }}</td>
                      <td class="text-right">Rp {{ number_format($do['total_nominal'], 0, ',', '.') }}</td>
                    </tr>
                  @endforeach
                </tbody>
              </table>
            </div>
          @endif
        @endif
      </div>
    </div>

    <div class="col-lg-5">
      <div class="bd-card p-3 mb-3">
        <div class="bd-section-head">
          <h2 class="bd-section-title">3. Komposisi Biaya &amp; Setoran</h2>
        </div>
        <div class="table-responsive">
          <table class="bd-table">
            <thead>
              <tr>
                <th>Pos Biaya</th>
                <th>Porsi</th>
                <th class="text-right">Nominal</th>
              </tr>
            </thead>
            <tbody>
              @foreach($expenseRows as $exp)
                @php $barPct = $exp['val'] > 0 ? max(4, round(($exp['val'] / $maxExpense) * 100)) : 0; @endphp
                <tr>
                  <td>{{ $exp['label'] }}</td>
                  <td>
                    @if($barPct > 0)
                      <span class="bd-exp-track"><span class="bd-exp-fill" style="display: block; width: {{ $barPct }}%;"></span></span>
                    @else
                      <span class="text-muted">-</span>
                    @endif
                  </td>
                  <td class="text-right">Rp {{ number_format($exp['val'], 0, ',', '.') }}</td>
                </tr>
              @endforeach
              <tr class="bd-table-total">
                <td colspan="2">Total Biaya Operasional</td>
                <td class="text-right" style="color: #b91c1c;">Rp {{ number_format($totalBiayaRp, 0, ',', '.') }}</td>
              </tr>
              <tr>
                <td colspan="2">Setoran Tunai / QRIS / Transfer</td>
                <td class="text-right font-weight-bold">
                  Rp {{ number_format($s['total_setor_tunai_rp'] ?? 0, 0, ',', '.') }} /
                  Rp {{ number_format($s['total_setor_qris_rp'] ?? 0, 0, ',', '.') }} /
                  Rp {{ number_format($s['total_setor_transfer_rp'] ?? 0, 0, ',', '.') }}
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>

      <div class="bd-card p-3">
        <div class="bd-section-head">
          <h2 class="bd-section-title">4. Audit Kelengkapan Input Mentah</h2>
        </div>
        <div class="table-responsive" style="max-height: 265px; overflow-y: auto;">
          <table class="bd-table">
            <thead>
              <tr>
                <th>Input Dicari</th>
                <th>Status</th>
                <th>Keterangan Sumber</th>
              </tr>
            </thead>
            <tbody>
              @foreach($fieldAudit as $fa)
                <tr>
                  <td class="font-weight-bold">{{ $fa['field'] }}</td>
                  <td>
                    @if(!empty($fa['found']))
                      <span class="bd-badge-ok">Ada</span>
                    @else
                      <span class="bd-badge-warn">Kosong</span>
                    @endif
                  </td>
                  <td style="font-size: 11.5px; color: #475569;">{{ $fa['note'] }}</td>
                </tr>
              @endforeach
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>

  {{-- Profit Sharing & Posisi Akhir Modal Kerja (jika tersedia dari Grid Template) --}}
  @if($profitSharing || $modalKerja)
    <div class="row mb-3">
      @if($profitSharing)
        <div class="col-lg-6 mb-3 mb-lg-0">
          <div class="bd-card p-3 h-100">
            <div class="bd-section-head">
              <h2 class="bd-section-title">Pembagian Laba Bersih (Profit Sharing)</h2>
              <span style="font-size: 12px; color: #475569;">Alokasi Modal {{ number_format($profitSharing['alokasi_modal_persen'] ?? 10, 1, ',', '.') }}%</span>
            </div>
            <div class="table-responsive">
              <table class="bd-table mb-2">
                <tbody>
                  <tr>
                    <td>Laba Bersih Periode Ini</td>
                    <td class="text-right font-weight-bold">Rp {{ number_format($profitSharing['laba_bersih_rp'] ?? 0, 0, ',', '.') }}</td>
                  </tr>
                  <tr>
                    <td>Alokasi Penambahan Modal ({{ number_format($profitSharing['alokasi_modal_persen'] ?? 10, 1, ',', '.') }}%)</td>
                    <td class="text-right" style="color: #b45309;">- Rp {{ number_format($profitSharing['alokasi_modal_rp'] ?? 0, 0, ',', '.') }}</td>
                  </tr>
                  <tr class="bd-table-total">
                    <td>Total Saldo Laba Dibagi</td>
                    <td class="text-right" style="color: #047857;">Rp {{ number_format($profitSharing['saldo_laba_dibagi_rp'] ?? 0, 0, ',', '.') }}</td>
                  </tr>
                </tbody>
              </table>

              @if(!empty($profitSharing['investors']))
                <table class="bd-table">
                  <thead>
                    <tr>
                      <th>Investor</th>
                      <th class="text-right">Porsi (%)</th>
                      <th class="text-right">Nominal Bagian</th>
                    </tr>
                  </thead>
                  <tbody>
                    @foreach($profitSharing['investors'] as $inv)
                      <tr>
                        <td class="font-weight-bold">{{ $inv['nama'] ?? '-' }}</td>
                        <td class="text-right">{{ number_format($inv['persentase'] ?? 0, 2, ',', '.') }}%</td>
                        <td class="text-right font-weight-bold" style="color: #047857;">Rp {{ number_format($inv['nominal_rp'] ?? 0, 0, ',', '.') }}</td>
                      </tr>
                    @endforeach
                  </tbody>
                </table>
              @endif
            </div>
          </div>
        </div>
      @endif

      @if($modalKerja)
        <div class="col-lg-6">
          <div class="bd-card p-3 h-100">
            <div class="bd-section-head">
              <h2 class="bd-section-title">Posisi Akhir Modal Kerja &amp; DO</h2>
              <span style="font-size: 12px; color: #475569;">Sisa DO Maos: <strong>{{ number_format($modalKerja['sisa_do_maos_kl'] ?? 0, 2, ',', '.') }} KL</strong></span>
            </div>
            <div class="table-responsive">
              <table class="bd-table">
                <tbody>
                  <tr>
                    <td>Saldo Awal Modal Kerja</td>
                    <td class="text-right font-weight-bold">Rp {{ number_format($modalKerja['saldo_awal_modal_rp'] ?? 0, 0, ',', '.') }}</td>
                  </tr>
                  <tr>
                    <td>Alokasi Penambahan Modal dari Profit</td>
                    <td class="text-right" style="color: #047857;">+ Rp {{ number_format($modalKerja['alokasi_modal_rp'] ?? 0, 0, ',', '.') }}</td>
                  </tr>
                  <tr>
                    <td>Bunga Bank / Pajak Bank</td>
                    <td class="text-right">+Rp {{ number_format($modalKerja['bunga_bank_rp'] ?? 0, 0, ',', '.') }} / -Rp {{ number_format($modalKerja['pajak_bank_rp'] ?? 0, 0, ',', '.') }}</td>
                  </tr>
                  <tr class="bd-table-total">
                    <td>Saldo Akhir Modal Kerja</td>
                    <td class="text-right" style="color: #14261b;">Rp {{ number_format($modalKerja['saldo_akhir_modal_rp'] ?? 0, 0, ',', '.') }}</td>
                  </tr>
                  <tr>
                    <td>Nilai Sisa Stok Akhir ({{ number_format($modalKerja['sisa_stok_akhir_liter'] ?? 0, 2, ',', '.') }} ℓ)</td>
                    <td class="text-right">Rp {{ number_format($modalKerja['sisa_stok_akhir_rp'] ?? 0, 0, ',', '.') }}</td>
                  </tr>
                  <tr>
                    <td>Nilai Sisa DO di Maos ({{ number_format($modalKerja['sisa_do_maos_kl'] ?? 0, 2, ',', '.') }} KL)</td>
                    <td class="text-right">Rp {{ number_format($modalKerja['sisa_do_maos_rp'] ?? 0, 0, ',', '.') }}</td>
                  </tr>
                  <tr>
                    <td>Konversi Modal ke Liter (@ Rp {{ number_format($modalKerja['harga_beli_akhir'] ?? 0, 2, ',', '.') }})</td>
                    <td class="text-right font-weight-bold">{{ number_format($modalKerja['konversi_modal_liter'] ?? 0, 2, ',', '.') }} ℓ</td>
                  </tr>
                </tbody>
              </table>
            </div>
          </div>
        </div>
      @endif
    </div>
  @endif

  {{-- Tabel Harian Lengkap Hasil Hitung Sistem + Filter Interaktif --}}
  <div class="bd-card p-3">
    <div class="d-flex flex-wrap justify-content-between align-items-end mb-2" style="gap: 10px;">
      <div>
        <h2 class="bd-section-title">5. Tabel Audit Harian (Input Mentah &amp; Hasil Hitung Sistem)</h2>
        <div style="font-size: 12px; color: #475569;">
          Baris hijau menandakan BBM/DO masuk tangki | Baris merah menandakan susut (Losses) lebih dari 10 liter
        </div>
      </div>
      <div class="d-flex flex-wrap align-items-center" style="gap: 6px;" role="group" aria-label="Filter baris harian">
        <button type="button" class="bd-filter-btn active" onclick="filterDailyRows('all', this)">Semua ({{ count($dailyRows) }})</button>
        <button type="button" class="bd-filter-btn" onclick="filterDailyRows('delivery', this)">DO / BBM Masuk</button>
        <button type="button" class="bd-filter-btn" onclick="filterDailyRows('losses', this)">Losses</button>
        <button type="button" class="bd-filter-btn" onclick="filterDailyRows('expense', this)">Ada Biaya</button>
      </div>
    </div>

    <div class="bd-scroll-daily">
      <table class="bd-table" id="bd-daily-audit-table">
        <thead>
          <tr>
            <th>Tanggal</th>
            <th>Operator</th>
            <th class="text-right">Tot. Awal</th>
            <th class="text-right">Tot. Akhir</th>
            <th class="text-right">Test Pump</th>
            <th class="text-right">Jual Sistem (ℓ)</th>
            <th class="text-right">Jual Excel (ℓ)</th>
            <th class="text-right">Harga Jual</th>
            <th class="text-right">Omset Sistem</th>
            <th class="text-right">Beli DO (ℓ)</th>
            <th class="text-right">BBM Masuk</th>
            <th class="text-right">Stik / Stok Aktual</th>
            <th class="text-right">Stok Teoritis</th>
            <th class="text-right">Losses / Gain</th>
            <th class="text-right">Pengeluaran</th>
            <th class="text-right">Setoran</th>
          </tr>
        </thead>
        <tbody>
          @forelse($dailyRows as $row)
            @php
                $hasDoOrder = ($row['pembelian_do_liter'] ?? 0) > 0;
                $isDelivery = $row['bbm_datang_liter'] > 0;
                $hasSupplyEvent = $isDelivery || $hasDoOrder;
                $isLoss = $row['has_stok_aktual'] && $row['losses_gain_liter'] < 0;
                $isHighLoss = $row['has_stok_aktual'] && $row['losses_gain_liter'] <= -10;
                $hasExpense = $row['pengeluaran_rp'] > 0;
                $rowCls = $isDelivery ? 'bd-row-delivery' : ($isHighLoss ? 'bd-row-alert' : '');
            @endphp
            <tr class="{{ $rowCls }}"
                data-delivery="{{ $hasSupplyEvent ? '1' : '0' }}"
                data-loss="{{ $isLoss ? '1' : '0' }}"
                data-expense="{{ $hasExpense ? '1' : '0' }}">
              <td class="text-nowrap font-weight-bold">{{ \Carbon\Carbon::parse($row['tanggal'])->format('d M Y') }}</td>
              <td>
                {{ $row['operator'] }}
                @if(($row['shifts_count'] ?? 1) > 1)
                  <span style="font-size: 10.5px; color: #475569;">({{ $row['shifts_count'] }} shift)</span>
                @endif
              </td>
              <td class="text-right">{{ number_format($row['totalisator_awal'], 2, ',', '.') }}</td>
              <td class="text-right">{{ number_format($row['totalisator_akhir'], 2, ',', '.') }}</td>
              <td class="text-right">{{ number_format($row['test_pump_liter'], 2, ',', '.') }}</td>
              <td class="text-right font-weight-bold">{{ number_format($row['penjualan_liter'], 2, ',', '.') }}</td>
              <td class="text-right" style="color: {{ abs($row['selisih_vol_excel_liter']) > 0.1 ? '#b45309' : '#475569' }};">
                {{ number_format($row['penjualan_liter_excel'], 2, ',', '.') }}
              </td>
              <td class="text-right">Rp {{ number_format($row['harga_jual'], 0, ',', '.') }}</td>
              <td class="text-right font-weight-bold">Rp {{ number_format($row['penjualan_rp'], 0, ',', '.') }}</td>
              <td class="text-right font-weight-bold" style="color: #b45309;">{{ $hasDoOrder ? number_format($row['pembelian_do_liter'], 0, ',', '.') . ' ℓ' : '-' }}</td>
              <td class="text-right font-weight-bold" style="color: #047857;">{{ $row['bbm_datang_liter'] > 0 ? number_format($row['bbm_datang_liter'], 0, ',', '.') . ' ℓ' : '-' }}</td>
              <td class="text-right">
                @if($row['has_stok_aktual'])
                  {{ number_format($row['stok_akhir_aktual_liter'], 2, ',', '.') }} ℓ
                  @if($row['stik_akhir_cm'] > 0)
                    <span style="font-size: 10.5px; color: #475569;">({{ number_format($row['stik_akhir_cm'], 1, ',', '.') }} cm)</span>
                  @endif
                @else
                  -
                @endif
              </td>
              <td class="text-right">{{ number_format($row['stok_akhir_teoritis_liter'], 2, ',', '.') }} ℓ</td>
              <td class="text-right font-weight-bold" style="color: {{ $row['losses_gain_liter'] < 0 ? '#b91c1c' : ($row['losses_gain_liter'] > 0 ? '#047857' : '#475569') }};">
                @if($row['has_stok_aktual'])
                  {{ ($row['losses_gain_liter'] > 0 ? '+' : '') . number_format($row['losses_gain_liter'], 2, ',', '.') }} ℓ
                @else
                  Tanpa Stik
                @endif
              </td>
              <td class="text-right">
                {{ $row['pengeluaran_rp'] > 0 ? 'Rp ' . number_format($row['pengeluaran_rp'], 0, ',', '.') : '-' }}
                @if(!empty($row['keterangan_pengeluaran']))
                  <div style="font-size: 10.5px; color: #475569;">{{ $row['keterangan_pengeluaran'] }}</div>
                @endif
              </td>
              <td class="text-right">Rp {{ number_format($row['total_setoran_rp'], 0, ',', '.') }}</td>
            </tr>
          @empty
            <tr><td colspan="16" class="text-center text-muted py-4">Tidak ada baris harian yang terbaca dari file Excel ini.</td></tr>
          @endforelse
        </tbody>
        @if(!empty($dailyRows))
          <tfoot>
            <tr class="bd-table-total">
              <td colspan="4">TOTAL PERIODE ({{ $s['total_hari_aktif'] ?? 0 }} HARI)</td>
              <td class="text-right">{{ number_format($s['total_test_pump_liter'] ?? 0, 2, ',', '.') }}</td>
              <td class="text-right">{{ number_format($s['total_liter_terjual'] ?? 0, 2, ',', '.') }} ℓ</td>
              <td class="text-right">{{ number_format($s['total_liter_excel'] ?? 0, 2, ',', '.') }} ℓ</td>
              <td></td>
              <td class="text-right">Rp {{ number_format($omsetRp, 0, ',', '.') }}</td>
              <td class="text-right" style="color: #b45309;">{{ number_format($pembelianDoLiter, 0, ',', '.') }} ℓ</td>
              <td class="text-right">{{ number_format($s['total_bbm_datang_liter'] ?? 0, 0, ',', '.') }} ℓ</td>
              <td class="text-right">{{ number_format($s['stok_akhir_aktual_liter'] ?? 0, 2, ',', '.') }} ℓ</td>
              <td class="text-right">{{ number_format($s['stok_akhir_teoritis_liter'] ?? 0, 2, ',', '.') }} ℓ</td>
              <td class="text-right" style="color: {{ $lgLiter < 0 ? '#b91c1c' : '#047857' }};">
                {{ ($lgLiter > 0 ? '+' : '') . number_format($lgLiter, 2, ',', '.') }} ℓ
              </td>
              <td class="text-right">Rp {{ number_format($s['total_pengeluaran_harian_rp'] ?? 0, 0, ',', '.') }}</td>
              <td class="text-right">Rp {{ number_format($s['total_disetorkan_rp'] ?? 0, 0, ',', '.') }}</td>
            </tr>
          </tfoot>
        @endif
      </table>
    </div>
  </div>
</div>

<script>
function filterDailyRows(mode, btn) {
  document.querySelectorAll('.bd-filter-btn').forEach(b => b.classList.remove('active'));
  if (btn) btn.classList.add('active');

  const rows = document.querySelectorAll('#bd-daily-audit-table tbody tr[data-delivery]');
  rows.forEach(tr => {
    let show = true;
    if (mode === 'delivery') show = tr.dataset.delivery === '1';
    else if (mode === 'losses') show = tr.dataset.loss === '1';
    else if (mode === 'expense') show = tr.dataset.expense === '1';
    tr.style.display = show ? '' : 'none';
  });
}
</script>
@endsection
