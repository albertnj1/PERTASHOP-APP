@extends('layouts.master')
@section('title', 'Laporan Backdate - ' . $backdateExcelFile->original_filename)

@section('content')
@php
    $meta = $summary['meta'] ?? [];
    $s = $summary['summary'] ?? [];
    $segments = $summary['segments'] ?? [];
    $dailyRows = $summary['daily_rows'] ?? [];
    $doPurchases = $summary['do_purchases'] ?? [];
    $fieldAudit = $summary['field_audit'] ?? [];
    $rincianBiaya = $s['pengeluaran_harian_rincian'] ?? [];
    $lgLiter = floatval($s['total_losses_gain_liter'] ?? 0);
    $lgRp = floatval($s['total_losses_gain_rp'] ?? 0);
    $selisihExcel = floatval($s['selisih_liter_hitung_vs_excel'] ?? 0);
@endphp

<style>
  .bd-shell {
    font-variant-numeric: tabular-nums;
    color: #0f172a;
  }
  .bd-card {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
  }
  .bd-stat-grid {
    display: grid;
    grid-template-columns: 1.2fr 1fr 1.15fr 0.9fr;
    gap: 12px;
  }
  @media (max-width: 1100px) {
    .bd-stat-grid {
      grid-template-columns: repeat(2, minmax(0, 1fr));
    }
  }
  @media (max-width: 600px) {
    .bd-stat-grid {
      grid-template-columns: 1fr;
    }
  }
  .bd-stat-card {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 10px;
    padding: 14px 16px;
  }
  .bd-stat-label {
    font-size: 12px;
    font-weight: 600;
    color: #475569;
    margin-bottom: 4px;
  }
  .bd-stat-value {
    font-size: 20px;
    font-weight: 700;
    color: #0f172a;
    line-height: 1.25;
  }
  .bd-stat-sub {
    font-size: 12px;
    color: #475569;
    margin-top: 6px;
    line-height: 1.4;
  }
  .bd-section-title {
    font-size: 15px;
    font-weight: 700;
    color: #0f172a;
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
    background: #f4f6f3;
    color: #0f172a;
    font-weight: 700;
    font-size: 11.5px;
    white-space: nowrap;
  }
  .bd-table tbody tr:hover {
    background: #f8fafc;
  }
  .bd-table-total td {
    background: #f4f6f3;
    font-weight: 700;
    border-top: 2px solid #94a3b8;
  }
  .bd-btn-primary {
    background: #047857;
    color: #ffffff;
    border: 1px solid #047857;
    border-radius: 8px;
    min-height: 40px;
    padding: 8px 14px;
    font-size: 13px;
    font-weight: 600;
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
  .bd-btn-primary:focus-visible,
  .bd-btn-secondary:focus-visible {
    outline: 2px solid #047857;
    outline-offset: 2px;
  }
  @media (prefers-reduced-motion: reduce) {
    .bd-btn-primary,
    .bd-btn-secondary {
      transition: none;
    }
  }
  .bd-btn-secondary {
    background: #ffffff;
    color: #0f172a;
    border: 1px solid #cbd5e1;
    border-radius: 8px;
    min-height: 40px;
    padding: 8px 14px;
    font-size: 13px;
    font-weight: 600;
    display: inline-flex;
    align-items: center;
    gap: 6px;
    transition: background-color 150ms ease;
  }
  .bd-btn-secondary:hover {
    background: #f8fafc;
    color: #0f172a;
    text-decoration: none;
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
  .bd-badge-loss {
    display: inline-block;
    background: #fee2e2;
    color: #b91c1c;
    border-radius: 6px;
    padding: 2px 8px;
    font-size: 11px;
    font-weight: 700;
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

  {{-- Header halaman & tombol aksi utama --}}
  <div class="bd-card p-3 mb-3">
    <div class="d-flex flex-wrap align-items-start justify-content-between" style="gap: 12px;">
      <div>
        <div class="mb-2">
          <a href="{{ route('backdate-excel-files.index') }}" class="bd-btn-secondary" style="min-height: 34px; padding: 5px 12px; font-size: 12.5px;">
            <i class="fas fa-arrow-left" aria-hidden="true"></i> Kembali ke Arsip Backdate
          </a>
        </div>
        <h1 class="mb-1" style="font-size: 22px; font-weight: 700; color: #0f172a;">
          Laporan Backdate Mandiri: {{ $backdateExcelFile->shop->nama ?? 'Pertashop' }} ({{ $backdateExcelFile->formatted_period }})
        </h1>
        <div class="d-flex flex-wrap align-items-center" style="gap: 10px; font-size: 12.5px; color: #475569;">
          <span class="bd-badge-ok">Murni Arsip Backdate — Dihitung Sistem Dari Data Mentah</span>
          <span>Berkas: <strong>{{ $backdateExcelFile->original_filename }}</strong></span>
          <span>| Sheet Terbaca: <strong>{{ $meta['daily_sheet_name'] ?? '-' }}</strong></span>
          <span>| {{ $s['total_hari_aktif'] ?? 0 }} Hari / {{ $s['total_shift'] ?? 0 }} Shift</span>
          <span>| Skala Tangki: {{ number_format($meta['skala_tangki'] ?? 21.49, 2, ',', '.') }} ℓ/cm</span>
        </div>
      </div>

      <div class="d-flex flex-wrap align-items-center" style="gap: 8px;">
        <a href="{{ route('backdate-excel-files.download-pdf', $backdateExcelFile->id) }}" class="bd-btn-primary">
          <i class="fas fa-file-pdf" aria-hidden="true"></i> Unduh PDF Backdate
        </a>
        <a href="{{ route('backdate-excel-files.download', $backdateExcelFile->id) }}" class="bd-btn-secondary">
          <i class="fas fa-file-excel" aria-hidden="true"></i> Unduh Excel Asli
        </a>
        @if(Auth::user()->role !== 'investor')
          <form action="{{ route('backdate-excel-files.sync', $backdateExcelFile->id) }}" method="POST" class="d-inline">
            @csrf
            <button type="submit" class="bd-btn-secondary" title="Baca ulang berkas Excel dan hitung ulang metrik arsip backdate">
              <i class="fas fa-sync-alt" aria-hidden="true"></i> Hitung Ulang
            </button>
          </form>
        @endif
      </div>
    </div>
  </div>

  {{-- 4 Kartu Ringkasan Eksekutif --}}
  <div class="bd-stat-grid mb-3">
    <div class="bd-stat-card">
      <div class="bd-stat-label">Penjualan Bersih (Hitung Sistem)</div>
      <div class="bd-stat-value">{{ number_format($s['total_liter_terjual'] ?? 0, 2, ',', '.') }} ℓ</div>
      <div class="bd-stat-sub">
        Omset: <strong>Rp {{ number_format($s['total_omset_rp'] ?? 0, 0, ',', '.') }}</strong><br>
        Keluar Nozzle: {{ number_format($s['total_keluar_nozzle_liter'] ?? 0, 2, ',', '.') }} ℓ
        | Test Pump: {{ number_format($s['total_test_pump_liter'] ?? 0, 2, ',', '.') }} ℓ
        @if(($s['total_keluar_lain_liter'] ?? 0) > 0)
          | Keluar Lain: {{ number_format($s['total_keluar_lain_liter'], 2, ',', '.') }} ℓ
        @endif
      </div>
    </div>

    <div class="bd-stat-card">
      <div class="bd-stat-label">Mutasi Stok &amp; Losses / Gain</div>
      <div class="bd-stat-value" style="color: {{ $lgLiter < 0 ? '#b91c1c' : ($lgLiter > 0 ? '#15803d' : '#0f172a') }};">
        {{ ($lgLiter > 0 ? '+' : '') . number_format($lgLiter, 2, ',', '.') }} ℓ
      </div>
      <div class="bd-stat-sub">
        Valuasi: <strong>{{ ($lgRp < 0 ? '-Rp ' : ($lgRp > 0 ? '+Rp ' : 'Rp ')) . number_format(abs($lgRp), 0, ',', '.') }}</strong>
        ({{ number_format($s['total_losses_gain_persen'] ?? 0, 2, ',', '.') }}%)<br>
        Stok Awal: {{ number_format($s['stok_awal_liter'] ?? 0, 2, ',', '.') }} ℓ
        | Masuk: {{ number_format($s['total_bbm_datang_liter'] ?? 0, 0, ',', '.') }} ℓ
        | Akhir: {{ number_format(($s['stok_akhir_aktual_liter'] ?? 0) > 0 ? $s['stok_akhir_aktual_liter'] : ($s['stok_akhir_teoritis_liter'] ?? 0), 2, ',', '.') }} ℓ
      </div>
    </div>

    <div class="bd-stat-card">
      <div class="bd-stat-label">Laba Kotor &amp; Beban Operasional</div>
      <div class="bd-stat-value" style="color: #047857;">
        Rp {{ number_format($s['total_laba_kotor_rp'] ?? 0, 0, ',', '.') }}
      </div>
      <div class="bd-stat-sub">
        Total Biaya: <strong style="color: #b91c1c;">Rp {{ number_format($s['total_biaya_operasional_rp'] ?? 0, 0, ',', '.') }}</strong><br>
        Laba Operasional: <strong>Rp {{ number_format($s['laba_operasional_bersih_rp'] ?? 0, 0, ',', '.') }}</strong>
      </div>
    </div>

    <div class="bd-stat-card">
      <div class="bd-stat-label">Audit Selisih Excel &amp; Setoran</div>
      <div class="bd-stat-value" style="color: {{ abs($selisihExcel) > 0.5 ? '#b45309' : '#15803d' }};">
        {{ ($selisihExcel > 0 ? '+' : '') . number_format($selisihExcel, 2, ',', '.') }} ℓ
      </div>
      <div class="bd-stat-sub">
        Liter di Excel: {{ number_format($s['total_liter_excel'] ?? 0, 2, ',', '.') }} ℓ<br>
        Setoran Tercatat: <strong>Rp {{ number_format($s['total_disetorkan_rp'] ?? 0, 0, ',', '.') }}</strong>
      </div>
    </div>
  </div>

  {{-- Segmen Harga + Rincian Biaya + Audit Input Mentah --}}
  <div class="row mb-3">
    <div class="col-lg-7 mb-3 mb-lg-0">
      <div class="bd-card p-3 h-100">
        <div class="d-flex justify-content-between align-items-center mb-2">
          <h2 class="bd-section-title">1. Rekap Per Segmen Harga (Dihitung Sistem)</h2>
          <span class="text-muted" style="font-size: 12px;">{{ count($segments) }} Segmen</span>
        </div>
        <div class="table-responsive">
          <table class="bd-table">
            <thead>
              <tr>
                <th>Periode Segmen</th>
                <th class="text-right">Harga Beli</th>
                <th class="text-right">Harga Jual</th>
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
                    {{ \Carbon\Carbon::parse($seg['start_date'])->format('d/m') }}–{{ \Carbon\Carbon::parse($seg['end_date'])->format('d/m/y') }}
                    <div style="font-size: 11px; color: #475569;">{{ $seg['days_count'] }} hari</div>
                  </td>
                  <td class="text-right">Rp {{ number_format($seg['harga_beli'], 2, ',', '.') }}</td>
                  <td class="text-right">Rp {{ number_format($seg['harga_jual'], 0, ',', '.') }}</td>
                  <td class="text-right font-weight-bold">{{ number_format($seg['penjualan_liter'], 2, ',', '.') }}</td>
                  <td class="text-right">{{ number_format($seg['bbm_datang_liter'], 0, ',', '.') }} ℓ</td>
                  <td class="text-right" style="color: {{ $seg['losses_gain_liter'] < 0 ? '#b91c1c' : '#15803d' }};">
                    {{ ($seg['losses_gain_liter'] > 0 ? '+' : '') . number_format($seg['losses_gain_liter'], 2, ',', '.') }} ℓ
                  </td>
                  <td class="text-right font-weight-bold">
                    Rp {{ number_format($seg['laba_kotor_rp'], 0, ',', '.') }}
                    @if(($seg['revaluasi_stok_rp'] ?? 0) != 0)
                      <div style="font-size: 10.5px; color: #475569;">Rev. Stok: {{ number_format($seg['revaluasi_stok_rp'], 0, ',', '.') }}</div>
                    @endif
                  </td>
                </tr>
              @empty
                <tr><td colspan="7" class="text-center text-muted py-3">Belum ada segmen harga terbaca.</td></tr>
              @endforelse
            </tbody>
          </table>
        </div>

        @if(!empty($doPurchases))
          <h2 class="bd-section-title mt-3 mb-2">2. Catatan Sheet Pembelian DO ({{ $s['total_do_pembelian_kl'] ?? 0 }} KL)</h2>
          <div class="table-responsive">
            <table class="bd-table">
              <thead>
                <tr>
                  <th>Tanggal DO</th>
                  <th class="text-right">Volume (KL)</th>
                  <th class="text-right">Harga Tebus / Liter</th>
                  <th class="text-right">Total Nominal</th>
                </tr>
              </thead>
              <tbody>
                @foreach($doPurchases as $do)
                  <tr>
                    <td>{{ $do['tanggal_raw'] ?: '-' }}</td>
                    <td class="text-right font-weight-bold">{{ number_format($do['jumlah_kl'], 2, ',', '.') }} KL</td>
                    <td class="text-right">Rp {{ number_format($do['harga_beli_per_liter'], 2, ',', '.') }}</td>
                    <td class="text-right">Rp {{ number_format($do['total_nominal'], 0, ',', '.') }}</td>
                  </tr>
                @endforeach
              </tbody>
            </table>
          </div>
        @endif
      </div>
    </div>

    <div class="col-lg-5">
      <div class="bd-card p-3 mb-3">
        <h2 class="bd-section-title mb-2">3. Rincian Biaya &amp; Setoran Terdeteksi</h2>
        <div class="table-responsive">
          <table class="bd-table">
            <tbody>
              <tr><td>Ongkos Bongkar / Curah</td><td class="text-right">Rp {{ number_format($rincianBiaya['ongkos_bongkar'] ?? 0, 0, ',', '.') }}</td></tr>
              <tr><td>Biaya Transfer Bank</td><td class="text-right">Rp {{ number_format($rincianBiaya['biaya_tf'] ?? 0, 0, ',', '.') }}</td></tr>
              <tr><td>Listrik</td><td class="text-right">Rp {{ number_format($rincianBiaya['listrik'] ?? 0, 0, ',', '.') }}</td></tr>
              <tr><td>Air Bersih</td><td class="text-right">Rp {{ number_format($rincianBiaya['air'] ?? 0, 0, ',', '.') }}</td></tr>
              <tr><td>Cashback / Discount</td><td class="text-right">Rp {{ number_format(($rincianBiaya['cashback'] ?? 0) + ($rincianBiaya['discount'] ?? 0), 0, ',', '.') }}</td></tr>
              <tr><td>Internet &amp; ATK</td><td class="text-right">Rp {{ number_format(($rincianBiaya['internet'] ?? 0) + ($rincianBiaya['atk'] ?? 0), 0, ',', '.') }}</td></tr>
              <tr><td>Lain-lain Harian</td><td class="text-right">Rp {{ number_format($rincianBiaya['lain_lain'] ?? 0, 0, ',', '.') }}</td></tr>
              <tr><td>Gaji Operator (Sheet Gaji/Rekap)</td><td class="text-right">Rp {{ number_format($s['gaji_operator_terdeteksi_rp'] ?? 0, 0, ',', '.') }}</td></tr>
              <tr><td>Gaji Admin (Sheet Gaji/Rekap)</td><td class="text-right">Rp {{ number_format($s['gaji_admin_terdeteksi_rp'] ?? 0, 0, ',', '.') }}</td></tr>
              <tr class="bd-table-total">
                <td>Total Biaya Operasional</td>
                <td class="text-right" style="color: #b91c1c;">Rp {{ number_format($s['total_biaya_operasional_rp'] ?? 0, 0, ',', '.') }}</td>
              </tr>
              <tr>
                <td>Setoran Tunai / QRIS / Transfer</td>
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
        <h2 class="bd-section-title mb-2">4. Audit Kelengkapan Input Mentah</h2>
        <div class="table-responsive" style="max-height: 280px; overflow-y: auto;">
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

  {{-- Tabel Harian Lengkap Hasil Hitung Sistem --}}
  <div class="bd-card p-3">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-2" style="gap: 8px;">
      <div>
        <h2 class="bd-section-title">5. Tabel Audit Harian (Input Mentah &amp; Hasil Hitung Sistem)</h2>
        <div style="font-size: 12px; color: #475569;">
          Rumus Penjualan Hitung = (Totalisator Akhir - Totalisator Awal - Test Pump - Keluar Lain) | Losses/Gain = Stok Aktual - Stok Teoritis
        </div>
      </div>
    </div>

    <div class="bd-scroll-daily">
      <table class="bd-table">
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
            <tr>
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
              <td class="text-right">{{ $row['bbm_datang_liter'] > 0 ? number_format($row['bbm_datang_liter'], 0, ',', '.') . ' ℓ' : '-' }}</td>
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
              <td class="text-right" style="color: {{ $row['losses_gain_liter'] < 0 ? '#b91c1c' : ($row['losses_gain_liter'] > 0 ? '#15803d' : '#475569') }};">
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
            <tr><td colspan="15" class="text-center text-muted py-4">Tidak ada baris harian yang terbaca dari file Excel ini.</td></tr>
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
              <td class="text-right">Rp {{ number_format($s['total_omset_rp'] ?? 0, 0, ',', '.') }}</td>
              <td class="text-right">{{ number_format($s['total_bbm_datang_liter'] ?? 0, 0, ',', '.') }} ℓ</td>
              <td class="text-right">{{ number_format($s['stok_akhir_aktual_liter'] ?? 0, 2, ',', '.') }} ℓ</td>
              <td class="text-right">{{ number_format($s['stok_akhir_teoritis_liter'] ?? 0, 2, ',', '.') }} ℓ</td>
              <td class="text-right" style="color: {{ $lgLiter < 0 ? '#b91c1c' : '#15803d' }};">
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
@endsection
