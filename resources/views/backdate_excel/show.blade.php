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
    $canEditInGrid = Auth::user()->role !== 'investor' && preg_match('/^\d{4}-\d{2}$/', (string) $backdateExcelFile->bulan_tahun);

    $shopName = $backdateExcelFile->shop->nama ?? 'Pertashop';
    $shopCode = $backdateExcelFile->shop->kode ?? '-';
    $shopCompany = $backdateExcelFile->shop->company_name ?? 'PT Serayu Agung Mandiri';
    $shopCompanyUpper = strtoupper($shopCompany);
    $periodFormatted = $backdateExcelFile->formatted_period;
    $skala = floatval($meta['skala_tangki'] ?? ($meta['shop_skala'] ?? 21.49));

    $omsetRp = floatval($s['total_omset_rp'] ?? 0);
    $labaKotorRp = floatval($s['total_laba_kotor_rp'] ?? 0);
    $totalBiayaRp = floatval($s['total_biaya_operasional_rp'] ?? 0);
    $labaOpsRp = floatval($s['laba_operasional_bersih_rp'] ?? 0);
    $lgLiter = floatval($s['total_losses_gain_liter'] ?? 0);
    $lgRp = floatval($s['total_losses_gain_rp'] ?? 0);
    $sisaDoAwalKl = floatval($modalKerja['sisa_do_awal_kl'] ?? ($s['sisa_do_awal_kl'] ?? 0));
    $sisaDoMaosKl = floatval($modalKerja['sisa_do_maos_kl'] ?? ($s['sisa_do_maos_kl'] ?? (($sisaDoAwalKl + ($pembelianDoLiter / 1000)) - (($s['total_bbm_datang_liter'] ?? 0) / 1000))));

    $officialExpenses = [
        ['1.', 'GAJI OPERATOR' . (floatval($s['thr_operator_rp'] ?? 0) > 0 ? ' + THR / BONUS' : ''), floatval($s['gaji_operator_terdeteksi_rp'] ?? 0)],
        ['2.', 'GAJI ADMIN', floatval($s['gaji_admin_terdeteksi_rp'] ?? 0)],
        ['3.', 'BIAYA CURAH', floatval($rincianBiaya['ongkos_bongkar'] ?? 0)],
        ['4.', 'LISTRIK', floatval($rincianBiaya['listrik'] ?? 0)],
        ['5.', 'PDAM / AIR BERSIH', floatval($rincianBiaya['air'] ?? 0)],
        ['6.', 'INTERNET', floatval($rincianBiaya['internet'] ?? 0)],
        ['7.', 'FOTOCOPY & ATK', floatval($rincianBiaya['atk'] ?? 0)],
        ['8.', 'CASHBACK', floatval($rincianBiaya['cashback'] ?? 0) + floatval($rincianBiaya['discount'] ?? 0)],
        ['9.', 'BIAYA TRANSFER', floatval($rincianBiaya['biaya_tf'] ?? 0)],
        ['10.', 'ASURANSI', floatval($rincianBiaya['asuransi'] ?? 0)],
        ['11.', 'LAIN2', floatval($rincianBiaya['lain_lain'] ?? 0)],
    ];

    $alokasiPct = floatval($profitSharing['alokasi_modal_persen'] ?? 10);
    $alokasiModalRp = isset($profitSharing['alokasi_modal_rp']) ? floatval($profitSharing['alokasi_modal_rp']) : ($labaOpsRp > 0 ? round($labaOpsRp * ($alokasiPct / 100)) : 0);
    $saldoLaba90Rp = isset($profitSharing['saldo_laba_90_rp']) ? floatval($profitSharing['saldo_laba_90_rp']) : ($labaOpsRp > 0 ? round($labaOpsRp - $alokasiModalRp) : 0);
    $saldoLabaLaluRp = floatval($profitSharing['saldo_laba_belum_dibagi_lalu_rp'] ?? 0);
    $totalLabaDibagiRp = isset($profitSharing['saldo_laba_dibagi_rp']) ? floatval($profitSharing['saldo_laba_dibagi_rp']) : round($saldoLaba90Rp + $saldoLabaLaluRp);
@endphp

<style>
  .bd-shell {
    font-variant-numeric: tabular-nums;
    color: #0f172a;
  }
  .bd-shell a[href],
  .bd-shell button:not(:disabled) {
    cursor: pointer;
  }
  .bd-shell a:focus-visible,
  .bd-shell button:focus-visible {
    outline: 2px solid #047857;
    outline-offset: 2px;
  }
  .bd-masthead {
    background: #14261b;
    color: #ffffff;
    border-radius: 12px;
    border-bottom: 4px solid #047857;
    padding: 18px 20px;
  }
  .bd-kicker {
    font-size: 11.5px;
    font-weight: 700;
    color: #a7f3d0;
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
  .bd-back-link:hover {
    color: #ffffff;
    text-decoration: underline;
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
  .bd-kpi-strip {
    display: grid;
    grid-template-columns: repeat(5, minmax(0, 1fr));
    gap: 10px;
  }
  @media (max-width: 1024px) {
    .bd-kpi-strip {
      grid-template-columns: repeat(2, minmax(0, 1fr));
    }
  }
  @media (max-width: 576px) {
    .bd-kpi-strip {
      grid-template-columns: 1fr;
    }
  }
  .bd-kpi-card {
    background: #ffffff;
    border: 1px solid #cbd5e1;
    border-radius: 10px;
    padding: 12px 14px;
  }
  .bd-kpi-label {
    font-size: 12px;
    font-weight: 700;
    color: #475569;
  }
  .bd-kpi-val {
    font-size: 18px;
    font-weight: 800;
    color: #0f172a;
    margin-top: 2px;
  }
  .bd-kpi-sub {
    font-size: 12px;
    color: #334155;
    margin-top: 3px;
  }
  .bd-sheet-bar {
    display: flex;
    flex-wrap: wrap;
    gap: 5px;
    background: #e2e8f0;
    padding: 5px;
    border-radius: 10px;
  }
  .bd-sheet-btn {
    min-height: 44px;
    padding: 8px 14px;
    border-radius: 7px;
    border: none;
    background: transparent;
    color: #1e293b;
    font-size: 13px;
    font-weight: 700;
    transition: background-color 150ms ease, color 150ms ease;
  }
  .bd-sheet-btn:hover {
    background: #f8fafc;
  }
  .bd-sheet-btn.active {
    background: #14261b;
    color: #ffffff;
  }
  .bd-paper {
    background: #ffffff;
    border: 1px solid #94a3b8;
    border-radius: 12px;
    padding: 22px 24px;
    margin-bottom: 16px;
  }
  @media (max-width: 640px) {
    .bd-paper {
      padding: 14px 12px;
    }
  }
  .bd-doc-head {
    text-align: center;
    border-bottom: 3px double #0f172a;
    padding-bottom: 10px;
    margin-bottom: 16px;
  }
  .bd-doc-title {
    font-size: 16px;
    font-weight: 800;
    margin: 0 0 2px 0;
    color: #0f172a;
  }
  .bd-doc-sub {
    font-size: 13px;
    font-weight: 700;
    margin: 0 0 2px 0;
    color: #1e293b;
  }
  .bd-doc-pt {
    font-size: 12.5px;
    font-weight: 800;
    margin: 0;
    color: #0f172a;
  }
  .bd-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 12.5px;
  }
  .bd-table th,
  .bd-table td {
    padding: 7px 9px;
    border: 1px solid #cbd5e1;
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
    background: #fbfdfb;
  }
  .bd-table-total td {
    background: #e2e8f0 !important;
    font-weight: 700;
    border-top: 2px solid #0f172a;
  }
  .bd-table-highlight td {
    background: #ecfdf5 !important;
    font-weight: 800;
    color: #065f46;
    border-top: 2px solid #047857;
  }
  .bd-seg-box {
    border: 1.5px solid #64748b;
    border-radius: 8px;
    padding: 14px 16px;
    margin-bottom: 16px;
  }
  .bd-row-delivery { background: #ecfdf5 !important; }
  .bd-row-alert { background: #fef2f2 !important; }
  .bd-filter-btn {
    background: #ffffff;
    color: #334155;
    border: 1px solid #cbd5e1;
    border-radius: 6px;
    min-height: 38px;
    padding: 5px 12px;
    font-size: 12px;
    font-weight: 600;
  }
  .bd-filter-btn.active {
    background: #14261b;
    color: #ffffff;
    border-color: #14261b;
  }
  .bd-scroll-daily {
    max-height: 560px;
    overflow: auto;
  }
  .bd-scroll-daily thead th {
    position: sticky;
    top: 0;
    z-index: 2;
  }
  @media (prefers-reduced-motion: reduce) {
    .bd-btn-primary,
    .bd-btn-light,
    .bd-sheet-btn {
      transition: none;
    }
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

  {{-- Masthead --}}
  <div class="bd-masthead mb-3">
    <div class="d-flex flex-wrap align-items-center justify-content-between" style="gap: 14px;">
      <div>
        <a href="{{ Auth::user()->role === 'investor' ? route('investor.dashboard') : route('backdate-excel-files.index', ['tab' => 'archive']) }}" class="bd-back-link">
          <i class="fas fa-arrow-left" aria-hidden="true"></i> {{ Auth::user()->role === 'investor' ? 'Kembali ke Dashboard Investor' : 'Kembali ke Arsip Backdate' }}
        </a>
        <div class="bd-kicker">Murni Arsip Backdate | Format Workbook Resmi {{ $shopCompany }}</div>
        <h1 class="mb-1 mt-1" style="font-size: 22px; font-weight: 700; color: #ffffff;">
          Laporan Backdate Mandiri: {{ $shopName }} ({{ $periodFormatted }})
        </h1>
        <div style="font-size: 12.5px; color: #cbd5e1;">
          Berkas: <strong style="color: #ffffff;">{{ $backdateExcelFile->original_filename }}</strong>
          | Kode: <strong style="color: #ffffff;">{{ $shopCode }}</strong>
          | {{ $s['total_hari_aktif'] ?? 0 }} Hari Aktif / {{ $s['total_shift'] ?? 0 }} Shift
          | Skala: {{ number_format($skala, 2, ',', '.') }} ℓ/cm
        </div>
      </div>

      <div class="d-flex flex-wrap align-items-center" style="gap: 8px;">
        @if($canEditInGrid)
          <a href="{{ route('backdate-excel-files.index', ['shop_id' => $backdateExcelFile->shop_id, 'bulan_tahun' => $backdateExcelFile->bulan_tahun, 'edit_file_id' => $backdateExcelFile->id]) }}" class="bd-btn-light" style="border-color: #f59e0b; color: #92400e; background: #fffbeb;">
            <i class="fas fa-edit" aria-hidden="true"></i> Edit di Grid
          </a>
        @endif
        <a href="{{ route('backdate-excel-files.download-pdf', $backdateExcelFile->id) }}" class="bd-btn-primary">
          <i class="fas fa-file-pdf" aria-hidden="true"></i> Unduh PDF Backdate
        </a>
        @if(Auth::user()->role === 'investor')
          <a href="{{ route('investor.dashboard') }}" class="bd-btn-light">
            <i class="fas fa-compress" aria-hidden="true"></i> Keluar Layar Penuh
          </a>
        @endif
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

  {{-- Key Financial Strip --}}
  <div class="bd-kpi-strip mb-3">
    <div class="bd-kpi-card">
      <div class="bd-kpi-label">Penjualan Bersih</div>
      <div class="bd-kpi-val">{{ number_format($s['total_liter_terjual'] ?? 0, 2, ',', '.') }} ℓ</div>
      <div class="bd-kpi-sub">Omset: Rp {{ number_format($omsetRp, 0, ',', '.') }}</div>
    </div>
    <div class="bd-kpi-card">
      <div class="bd-kpi-label">Losses / Gain</div>
      <div class="bd-kpi-val" style="color: {{ $lgLiter < 0 ? '#b91c1c' : '#047857' }};">{{ ($lgLiter > 0 ? '+' : '') . number_format($lgLiter, 2, ',', '.') }} ℓ</div>
      <div class="bd-kpi-sub">{{ ($lgRp < 0 ? '-Rp ' : 'Rp ') . number_format(abs($lgRp), 0, ',', '.') }} ({{ number_format($s['total_losses_gain_persen'] ?? 0, 2, ',', '.') }}%)</div>
    </div>
    <div class="bd-kpi-card">
      <div class="bd-kpi-label">Grand Total Laba Kotor</div>
      <div class="bd-kpi-val" style="color: #047857;">Rp {{ number_format($labaKotorRp, 0, ',', '.') }}</div>
      <div class="bd-kpi-sub">{{ count($segments) }} segmen | Rata2: {{ number_format($s['rata_rata_harian_liter'] ?? 0, 1, ',', '.') }} ℓ/hr</div>
    </div>
    <div class="bd-kpi-card">
      <div class="bd-kpi-label">Laba Bersih Operasional</div>
      <div class="bd-kpi-val" style="color: {{ $labaOpsRp < 0 ? '#b91c1c' : '#047857' }};">Rp {{ number_format($labaOpsRp, 0, ',', '.') }}</div>
      <div class="bd-kpi-sub">Total Biaya: Rp {{ number_format($totalBiayaRp, 0, ',', '.') }}</div>
    </div>
    <div class="bd-kpi-card">
      <div class="bd-kpi-label">Bagi Hasil &amp; Modal</div>
      <div class="bd-kpi-val">Rp {{ number_format($totalLabaDibagiRp, 0, ',', '.') }}</div>
      <div class="bd-kpi-sub">
        @if($modalKerja)
          Modal Akhir: Rp {{ number_format($modalKerja['saldo_akhir_modal_rp'] ?? 0, 0, ',', '.') }}
        @else
          Setoran: Rp {{ number_format($s['total_disetorkan_rp'] ?? 0, 0, ',', '.') }}
        @endif
      </div>
    </div>
  </div>

  {{-- Excel Sheet Navigation Bar --}}
  <div class="bd-sheet-bar mb-3" role="tablist" aria-label="Sheet laporan backdate">
    <button type="button" class="bd-sheet-btn active" role="tab" aria-selected="true" onclick="bdShowSheet('all', this)">Semua Sheet</button>
    <button type="button" class="bd-sheet-btn" role="tab" aria-selected="false" onclick="bdShowSheet('rekap', this)">1. Sheet Rekap Harian</button>
    <button type="button" class="bd-sheet-btn" role="tab" aria-selected="false" onclick="bdShowSheet('hal1', this)">2. Stok &amp; Laba Kotor</button>
    <button type="button" class="bd-sheet-btn" role="tab" aria-selected="false" onclick="bdShowSheet('hal2', this)">3. Laba Bersih &amp; Bagi Hasil</button>
    @if($modalKerja)
      <button type="button" class="bd-sheet-btn" role="tab" aria-selected="false" onclick="bdShowSheet('hal3', this)">4. Posisi Modal Kerja</button>
    @endif
  </div>

  {{-- SHEET 1: STOK, PENJUALAN & LABA KOTOR --}}
  <div class="bd-paper bd-sheet-section" data-sheet="hal1">
    <div class="bd-doc-head">
      <h2 class="bd-doc-title">LAPORAN STOK, PENJUALAN &amp; LABA KOTOR PERIODE {{ strtoupper($periodFormatted) }}</h2>
      <p class="bd-doc-sub">PERTASHOP {{ $shopCode }} {{ strtoupper($shopName) }}</p>
      <p class="bd-doc-pt">{{ $shopCompanyUpper }}</p>
    </div>

    <div class="table-responsive mb-3">
      <table class="bd-table">
        <tbody>
          @foreach($segments as $seg)
            <tr>
              <td class="font-weight-bold">Harga Beli {{ $seg['segmen_index'] }}: Rp {{ number_format($seg['harga_beli'], 3, ',', '.') }}</td>
              <td class="font-weight-bold">Harga Jual {{ $seg['segmen_index'] }}: Rp {{ number_format($seg['harga_jual'], 0, ',', '.') }}</td>
              <td>Margin {{ $seg['segmen_index'] }}: <strong>Rp {{ number_format($seg['margin_per_liter'] ?? ($seg['harga_jual'] - $seg['harga_beli']), 2, ',', '.') }} / ℓ</strong></td>
              <td>Rentang: {{ \Carbon\Carbon::parse($seg['start_date'])->format('d/m/Y') }} s/d {{ \Carbon\Carbon::parse($seg['end_date'])->format('d/m/Y') }} ({{ $seg['days_count'] }} hr)</td>
            </tr>
          @endforeach
          <tr style="background:#f8fafc;">
            <td colspan="2" class="font-weight-bold">Rata-rata Omset Harian ({{ $s['total_hari_aktif'] ?? 0 }} hari aktif)</td>
            <td class="font-weight-bold">{{ number_format($s['rata_rata_harian_liter'] ?? 0, 2, ',', '.') }} ℓ / hari</td>
            <td class="font-weight-bold">Rp {{ number_format($s['rata_rata_harian_rp'] ?? 0, 0, ',', '.') }} / hari</td>
          </tr>
        </tbody>
      </table>
    </div>

    @forelse($segments as $seg)
      @php
          $idx = $seg['segmen_index'];
          $hb = floatval($seg['harga_beli']);
          $hbAwal = floatval($seg['harga_beli_stok_awal'] ?? $hb);
          $hj = floatval($seg['harga_jual']);
          $stokAwal = floatval($seg['stok_awal_liter'] ?? 0);
          $stokAwalRp = floatval($seg['stok_awal_rp'] ?? round($stokAwal * $hbAwal));
          $datang = floatval($seg['bbm_datang_liter'] ?? 0);
          $datangRp = floatval($seg['bbm_datang_rp'] ?? round($datang * $hb));
          $jmlBeliL = floatval($seg['jumlah_pembelian_liter'] ?? ($stokAwal + $datang));
          $jmlBeliRp = floatval($seg['jumlah_pembelian_rp'] ?? round(($stokAwal * $hbAwal) + ($datang * $hb)));
          $totAwal = floatval($seg['totalisator_awal'] ?? 0);
          $totAkhir = floatval($seg['totalisator_akhir'] ?? 0);
          $tp = floatval($seg['test_pump_liter'] ?? 0);
          $kl = floatval($seg['keluar_lain_liter'] ?? 0);
          $nozzle = floatval($seg['keluar_nozzle_liter'] ?? max(0, $totAkhir - $totAwal));
          $jualL = floatval($seg['penjualan_liter'] ?? 0);
          $jualRp = floatval($seg['penjualan_rp'] ?? round($jualL * $hj));
          $sisaTeoritisL = floatval($seg['stok_akhir_teoritis_liter'] ?? 0);
          $sisaTeoritisRp = floatval($seg['sisa_stok_teoritis_rp'] ?? round($sisaTeoritisL * $hb));
          $akhirAktualL = floatval($seg['stok_akhir_aktual_liter'] ?? $sisaTeoritisL);
          $akhirAktualRp = floatval($seg['sisa_stok_akhir_rp'] ?? round($akhirAktualL * $hb));
          $segLgL = floatval($seg['losses_gain_liter'] ?? 0);
          $segLgPct = floatval($seg['losses_gain_persen'] ?? 0);
          $segLgRp = floatval($seg['losses_gain_rp'] ?? 0);
          $penjualanBersihRp = floatval($seg['jumlah_penjualan_bersih_rp'] ?? round($jualRp + $akhirAktualRp));
      @endphp
      <div class="bd-seg-box">
        <div class="d-flex justify-content-between align-items-center mb-2 pb-1" style="border-bottom: 1.5px solid #14261b;">
          <strong style="font-size: 13.5px; color: #14261b;">SEGMEN HARGA #{{ $idx }} ({{ \Carbon\Carbon::parse($seg['start_date'])->format('d M Y') }} s/d {{ \Carbon\Carbon::parse($seg['end_date'])->format('d M Y') }})</strong>
          <span class="badge badge-dark px-2 py-1">SEGMEN {{ $idx }}</span>
        </div>
        <div class="table-responsive">
          <table class="bd-table">
            <tbody>
              <tr style="background:#f8fafc;"><td colspan="4" class="font-weight-bold">I. PEMBELIAN {{ $idx }}</td></tr>
              <tr>
                <td>Stok Awal</td>
                <td class="text-right">{{ number_format($stokAwal, 2, ',', '.') }} ℓ</td>
                <td class="text-right">@ Rp {{ number_format($hbAwal, 3, ',', '.') }}</td>
                <td class="text-right font-weight-bold">Rp {{ number_format($stokAwalRp, 0, ',', '.') }}</td>
              </tr>
              <tr>
                <td>BBM Datang ({{ number_format($datang / 1000, 2, ',', '.') }} KL)</td>
                <td class="text-right">{{ number_format($datang, 2, ',', '.') }} ℓ</td>
                <td class="text-right">@ Rp {{ number_format($hb, 3, ',', '.') }}</td>
                <td class="text-right font-weight-bold">Rp {{ number_format($datangRp, 0, ',', '.') }}</td>
              </tr>
              <tr class="bd-table-total">
                <td>A. Jumlah Pembelian {{ $idx }}</td>
                <td class="text-right">{{ number_format($jmlBeliL, 2, ',', '.') }} ℓ</td>
                <td></td>
                <td class="text-right">Rp {{ number_format($jmlBeliRp, 0, ',', '.') }}</td>
              </tr>
              <tr style="background:#f8fafc;"><td colspan="4" class="font-weight-bold">II. PENJUALAN {{ $idx }}</td></tr>
              <tr>
                <td>a. Totalisator Akhir</td>
                <td class="text-right">{{ number_format($totAkhir, 3, ',', '.') }} ℓ</td>
                <td>b. Totalisator Awal: {{ number_format($totAwal, 3, ',', '.') }} ℓ</td>
                <td></td>
              </tr>
              <tr>
                <td>c. Total Keluar Nozzle (a - b)</td>
                <td class="text-right">{{ number_format($nozzle, 2, ',', '.') }} ℓ</td>
                <td>d. Test Pump &amp; Keluar Lain: {{ number_format($tp + $kl, 2, ',', '.') }} ℓ</td>
                <td></td>
              </tr>
              <tr>
                <td class="font-weight-bold">B. Jumlah Penjualan Aktual {{ $idx }}</td>
                <td class="text-right font-weight-bold">{{ number_format($jualL, 2, ',', '.') }} ℓ</td>
                <td class="text-right">@ Rp {{ number_format($hj, 0, ',', '.') }}</td>
                <td class="text-right font-weight-bold">Rp {{ number_format($jualRp, 0, ',', '.') }}</td>
              </tr>
              <tr>
                <td>Sisa Stok Teoritis {{ $idx }} (A - B)</td>
                <td class="text-right">{{ number_format($sisaTeoritisL, 2, ',', '.') }} ℓ</td>
                <td class="text-right">@ Rp {{ number_format($hb, 3, ',', '.') }}</td>
                <td class="text-right">Rp {{ number_format($sisaTeoritisRp, 0, ',', '.') }}</td>
              </tr>
              <tr>
                <td>Losses / Gain ({{ number_format($segLgPct, 2, ',', '.') }}%)</td>
                <td class="text-right font-weight-bold" style="color: {{ $segLgL < 0 ? '#b91c1c' : '#047857' }};">{{ ($segLgL > 0 ? '+' : '') . number_format($segLgL, 2, ',', '.') }} ℓ</td>
                <td class="text-right">@ Rp {{ number_format($hb, 3, ',', '.') }}</td>
                <td class="text-right font-weight-bold" style="color: {{ $segLgRp < 0 ? '#b91c1c' : '#047857' }};">{{ ($segLgRp < 0 ? '-Rp ' : 'Rp ') . number_format(abs($segLgRp), 0, ',', '.') }}</td>
              </tr>
              <tr>
                <td>III. Sisa Stok Akhir Fisik {{ $idx }}</td>
                <td class="text-right font-weight-bold">{{ number_format($akhirAktualL, 2, ',', '.') }} ℓ</td>
                <td class="text-right">@ Rp {{ number_format($hb, 3, ',', '.') }}</td>
                <td class="text-right font-weight-bold">Rp {{ number_format($akhirAktualRp, 0, ',', '.') }}</td>
              </tr>
              <tr class="bd-table-total">
                <td colspan="3">C. Jumlah Penjualan Bersih {{ $idx }} (Penjualan + Nilai Sisa Stok Akhir)</td>
                <td class="text-right">Rp {{ number_format($penjualanBersihRp, 0, ',', '.') }}</td>
              </tr>
              <tr class="bd-table-highlight">
                <td colspan="3">TOTAL LABA KOTOR SEGMEN {{ $idx }} (C - A)</td>
                <td class="text-right">Rp {{ number_format($seg['laba_kotor_rp'], 0, ',', '.') }}</td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    @empty
      <div class="text-center text-muted py-3">Belum ada segmen harga terbaca pada periode ini.</div>
    @endforelse

    <div class="row">
      <div class="col-md-6 mb-3 mb-md-0">
        <table class="bd-table">
          <thead><tr><th colspan="2">IV. Sisa Stock DO di Maos (PERTAMAX)</th></tr></thead>
          <tbody>
            <tr><td>Stok DO Awal</td><td class="text-right">{{ number_format($sisaDoAwalKl, 2, ',', '.') }} KL</td></tr>
            <tr><td>Setor / Pembelian DO Bulan Ini</td><td class="text-right">{{ number_format($pembelianDoLiter / 1000, 2, ',', '.') }} KL</td></tr>
            <tr class="bd-table-total"><td>Jumlah DO Tersedia</td><td class="text-right">{{ number_format($sisaDoAwalKl + ($pembelianDoLiter / 1000), 2, ',', '.') }} KL</td></tr>
            <tr><td>BBM Datang Masuk Tangki</td><td class="text-right">{{ number_format(($s['total_bbm_datang_liter'] ?? 0) / 1000, 2, ',', '.') }} KL</td></tr>
            <tr class="bd-table-highlight"><td>Sisa Stock DO di Maos</td><td class="text-right">{{ number_format($sisaDoMaosKl, 2, ',', '.') }} KL</td></tr>
          </tbody>
        </table>
      </div>
      <div class="col-md-6">
        <table class="bd-table">
          <thead><tr><th colspan="2">Rekapitulasi Grand Total Laba Kotor</th></tr></thead>
          <tbody>
            <tr><td>Total Penjualan Aktual</td><td class="text-right font-weight-bold">{{ number_format($s['total_liter_terjual'] ?? 0, 2, ',', '.') }} ℓ</td></tr>
            <tr><td>Total Omset Penjualan BBM</td><td class="text-right font-weight-bold">Rp {{ number_format($omsetRp, 0, ',', '.') }}</td></tr>
            <tr><td>Total Losses / Gain Periode</td><td class="text-right" style="color: {{ $lgLiter < 0 ? '#b91c1c' : '#047857' }};">{{ ($lgLiter > 0 ? '+' : '') . number_format($lgLiter, 2, ',', '.') }} ℓ ({{ ($lgRp < 0 ? '-Rp ' : 'Rp ') . number_format(abs($lgRp), 0, ',', '.') }})</td></tr>
            <tr class="bd-table-highlight"><td style="font-size: 14px;">GRAND TOTAL LABA KOTOR</td><td class="text-right" style="font-size: 15px;">Rp {{ number_format($labaKotorRp, 0, ',', '.') }}</td></tr>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  {{-- SHEET 2: LABA BERSIH & PEMBAGIAN LABA BERSIH --}}
  <div class="bd-paper bd-sheet-section" data-sheet="hal2">
    <div class="bd-doc-head">
      <h2 class="bd-doc-title">PERHITUNGAN LABA BERSIH PERIODE {{ strtoupper($periodFormatted) }}</h2>
      <p class="bd-doc-sub">PERTASHOP {{ $shopCode }} {{ strtoupper($shopName) }}</p>
      <p class="bd-doc-pt">{{ $shopCompanyUpper }}</p>
    </div>

    <div class="row">
      <div class="col-lg-6 mb-3 mb-lg-0">
        <table class="bd-table">
          <thead>
            <tr>
              <th style="width: 42px;">No</th>
              <th>Uraian Pendapatan &amp; Biaya</th>
              <th class="text-right">Nominal (Rp)</th>
            </tr>
          </thead>
          <tbody>
            <tr style="background:#f8fafc;"><td colspan="3" class="font-weight-bold">PENDAPATAN</td></tr>
            <tr class="bd-table-total">
              <td>A.</td>
              <td>TOTAL LABA KOTOR</td>
              <td class="text-right">Rp {{ number_format($labaKotorRp, 0, ',', '.') }}</td>
            </tr>
            <tr style="background:#f8fafc;"><td colspan="3" class="font-weight-bold">PENGELUARAN OPERASIONAL</td></tr>
            @foreach($officialExpenses as [$no, $lbl, $nom])
              <tr>
                <td>{{ $no }}</td>
                <td>{{ $lbl }}</td>
                <td class="text-right">Rp {{ number_format($nom, 0, ',', '.') }}</td>
              </tr>
            @endforeach
            <tr class="bd-table-total">
              <td>B.</td>
              <td>TOTAL BIAYA OPERASIONAL</td>
              <td class="text-right" style="color: #b91c1c;">Rp {{ number_format($totalBiayaRp, 0, ',', '.') }}</td>
            </tr>
            <tr class="bd-table-highlight">
              <td colspan="2">LABA BERSIH PERIODE INI (A - B)</td>
              <td class="text-right">Rp {{ number_format($labaOpsRp, 0, ',', '.') }}</td>
            </tr>
            <tr>
              <td colspan="2">Alokasi Penambahan Modal Dasar ({{ number_format($alokasiPct, 1, ',', '.') }}% Profit)</td>
              <td class="text-right">- Rp {{ number_format($alokasiModalRp, 0, ',', '.') }}</td>
            </tr>
            <tr>
              <td colspan="2">Saldo Laba Bersih Dibagi ({{ number_format(max(0, 100 - $alokasiPct), 1, ',', '.') }}% Profit)</td>
              <td class="text-right font-weight-bold">Rp {{ number_format($saldoLaba90Rp, 0, ',', '.') }}</td>
            </tr>
            @if($saldoLabaLaluRp != 0)
              <tr>
                <td colspan="2">Saldo Laba Bersih Bulan Sebelumnya yg Belum Dibagi</td>
                <td class="text-right">Rp {{ number_format($saldoLabaLaluRp, 0, ',', '.') }}</td>
              </tr>
            @endif
            <tr class="bd-table-highlight">
              <td colspan="2">TOTAL SALDO LABA BERSIH YANG DIBAGI</td>
              <td class="text-right">Rp {{ number_format($totalLabaDibagiRp, 0, ',', '.') }}</td>
            </tr>
          </tbody>
        </table>
      </div>

      <div class="col-lg-6">
        <h3 style="font-size: 14px; font-weight: 800; color: #14261b; margin-bottom: 8px;">Pembagian Laba Bersih (Profit Sharing)</h3>
        @if(!empty($profitSharing['investors']))
          <div class="table-responsive mb-3">
            <table class="bd-table">
              <thead>
                <tr>
                  <th style="width: 38px;">No</th>
                  <th>Investor</th>
                  <th class="text-right">Porsi (%)</th>
                  <th class="text-right">Nominal Bagian</th>
                  <th>Rekening</th>
                </tr>
              </thead>
              <tbody>
                @foreach($profitSharing['investors'] as $iIdx => $inv)
                  <tr>
                    <td class="text-center">{{ $iIdx + 1 }}.</td>
                    <td class="font-weight-bold">{{ $inv['nama'] ?? '-' }}</td>
                    <td class="text-right">{{ number_format($inv['persentase'] ?? 0, 2, ',', '.') }}%</td>
                    <td class="text-right font-weight-bold" style="color: #047857;">Rp {{ number_format($inv['nominal_rp'] ?? 0, 0, ',', '.') }}</td>
                    <td>{{ !empty($inv['rekening']) ? $inv['rekening'] : '-' }}</td>
                  </tr>
                @endforeach
              </tbody>
            </table>
          </div>
        @else
          <div class="p-3 mb-3" style="background:#f8fafc; border:1px solid #cbd5e1; border-radius:8px; font-size:12.5px; color:#334155;">
            Rincian per investor tersedia otomatis untuk arsip yang dibuat atau diperbarui melalui menu <strong>Edit di Grid</strong> sesuai master pemegang saham Pertashop.
          </div>
        @endif

        <h3 style="font-size: 14px; font-weight: 800; color: #14261b; margin-bottom: 8px;">Rekap Setoran Kas Periode Ini</h3>
        <table class="bd-table">
          <tbody>
            <tr><td>Setoran Tunai / Mandiri</td><td class="text-right">Rp {{ number_format($s['total_setor_tunai_rp'] ?? 0, 0, ',', '.') }}</td></tr>
            <tr><td>Setoran Transfer Customer</td><td class="text-right">Rp {{ number_format($s['total_setor_transfer_rp'] ?? 0, 0, ',', '.') }}</td></tr>
            <tr><td>Setoran QRIS</td><td class="text-right">Rp {{ number_format($s['total_setor_qris_rp'] ?? 0, 0, ',', '.') }}</td></tr>
            <tr><td>Piutang Tercatat Harian</td><td class="text-right">Rp {{ number_format($s['total_piutang_harian_rp'] ?? ($s['total_piutang_rp'] ?? 0), 0, ',', '.') }}</td></tr>
            <tr class="bd-table-total"><td>Total Setoran Masuk</td><td class="text-right">Rp {{ number_format($s['total_disetorkan_rp'] ?? 0, 0, ',', '.') }}</td></tr>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  {{-- SHEET 3: POSISI AKHIR MODAL KERJA (ONLY WHEN MODAL KERJA EXISTS) --}}
  @if($modalKerja)
    @php
        $mkOpen = floatval($modalKerja['saldo_awal_modal_rp'] ?? 0);
        $mkDoRp = floatval($modalKerja['sisa_do_maos_rp'] ?? 0);
        $mkStokL = floatval($modalKerja['sisa_stok_akhir_liter'] ?? 0);
        $mkStokRp = floatval($modalKerja['sisa_stok_akhir_rp'] ?? 0);
        $mkKasKecil = floatval($modalKerja['kas_kecil_rp'] ?? 0);
        $mkPiutang = floatval($modalKerja['piutang_akhir_rp'] ?? 0);
        $mkUnsetorAkhir = floatval($modalKerja['belum_disetor_akhir_rp'] ?? 0);
        $mkKasUnsetor = isset($modalKerja['kas_belum_disetor_diluar_bank_rp']) ? floatval($modalKerja['kas_belum_disetor_diluar_bank_rp']) : -$mkUnsetorAkhir;
        $mkUangBankA = isset($modalKerja['uang_di_bank_komponen_a_rp']) ? floatval($modalKerja['uang_di_bank_komponen_a_rp']) : round($mkOpen - $mkDoRp - $mkStokRp - $mkKasUnsetor - $mkKasKecil - $mkPiutang);
        $mkBunga = floatval($modalKerja['bunga_bank_rp'] ?? 0);
        $mkPajak = floatval($modalKerja['pajak_bank_rp'] ?? 0);
        $mkPsDibagi = isset($modalKerja['profit_sharing_dibagi_rp']) ? floatval($modalKerja['profit_sharing_dibagi_rp']) : $saldoLaba90Rp;
        $mkAddLaba = isset($modalKerja['penambahan_modal_dari_laba_rp']) ? floatval($modalKerja['penambahan_modal_dari_laba_rp']) : ($labaOpsRp >= 0 ? floatval($modalKerja['alokasi_modal_rp'] ?? 0) : floatval($modalKerja['penyusutan_rugi_rp'] ?? 0));
        $mkSubB = isset($modalKerja['subtotal_b_rp']) ? floatval($modalKerja['subtotal_b_rp']) : round($mkBunga - $mkPajak + $mkPsDibagi + $mkAddLaba);
        $mkSubC = isset($modalKerja['subtotal_c_rp']) ? floatval($modalKerja['subtotal_c_rp']) : round($mkOpen + $mkSubB);
        $mkAkhir = floatval($modalKerja['saldo_akhir_modal_rp'] ?? 0);
        $mkHbAkhir = floatval($modalKerja['harga_beli_akhir'] ?? 0);
    @endphp
    <div class="bd-paper bd-sheet-section" data-sheet="hal3">
      <div class="bd-doc-head">
        <h2 class="bd-doc-title">POSISI AKHIR MODAL KERJA PERIODE {{ strtoupper($periodFormatted) }}</h2>
        <p class="bd-doc-sub">PERTASHOP {{ $shopCode }} {{ strtoupper($shopName) }}</p>
        <p class="bd-doc-pt">{{ $shopCompanyUpper }}</p>
      </div>

      <div class="row">
        <div class="col-lg-7 mb-3 mb-lg-0">
          <table class="bd-table">
            <thead>
              <tr>
                <th style="width: 40px;">No</th>
                <th>Uraian Posisi Akhir Modal Kerja</th>
                <th>Rincian</th>
                <th class="text-right">Nominal (Rp)</th>
              </tr>
            </thead>
            <tbody>
              <tr class="bd-table-total">
                <td></td>
                <td colspan="2">Saldo Awal Modal Periode Bulan Sebelumnya</td>
                <td class="text-right">Rp {{ number_format($mkOpen, 0, ',', '.') }}</td>
              </tr>
              <tr>
                <td>1</td>
                <td>DO yang Masih Ada di Pertamina</td>
                <td>{{ number_format($sisaDoMaosKl * 1000, 0, ',', '.') }} ℓ × Rp {{ number_format($mkHbAkhir, 3, ',', '.') }}</td>
                <td class="text-right">Rp {{ number_format($mkDoRp, 0, ',', '.') }}</td>
              </tr>
              <tr>
                <td>2</td>
                <td>Uang di Bank Periode Bulan Ini</td>
                <td>Komponen Modal Awal</td>
                <td class="text-right">Rp {{ number_format($mkUangBankA, 0, ',', '.') }}</td>
              </tr>
              <tr>
                <td>3</td>
                <td>Kas Kecil di Pertashop (Tunai)</td>
                <td>Kas Tunai</td>
                <td class="text-right">Rp {{ number_format($mkKasKecil, 0, ',', '.') }}</td>
              </tr>
              <tr>
                <td>4</td>
                <td>Sisa Stok yang Masih Ada di Pertashop</td>
                <td>{{ number_format($mkStokL, 2, ',', '.') }} ℓ × Rp {{ number_format($mkHbAkhir, 3, ',', '.') }}</td>
                <td class="text-right">Rp {{ number_format($mkStokRp, 0, ',', '.') }}</td>
              </tr>
              <tr>
                <td>5</td>
                <td>Hasil Penjualan yang Belum Disetor</td>
                <td>{{ $mkUnsetorAkhir < 0 ? 'Kurang Setor' : ($mkUnsetorAkhir > 0 ? 'Lebih Setor' : 'Klop') }}</td>
                <td class="text-right">Rp {{ number_format($mkKasUnsetor, 0, ',', '.') }}</td>
              </tr>
              <tr>
                <td>6</td>
                <td>Piutang Akhir Periode</td>
                <td>Piutang Pelanggan</td>
                <td class="text-right">Rp {{ number_format($mkPiutang, 0, ',', '.') }}</td>
              </tr>
              <tr class="bd-table-total">
                <td>A.</td>
                <td colspan="2">Sub Total Saldo Akhir Modal (1 s/d 6)</td>
                <td class="text-right">Rp {{ number_format($mkOpen, 0, ',', '.') }}</td>
              </tr>
              <tr>
                <td>7</td>
                <td colspan="2">Bunga Bank Periode Bulan Ini (+)</td>
                <td class="text-right" style="color: #047857;">Rp {{ number_format($mkBunga, 0, ',', '.') }}</td>
              </tr>
              <tr>
                <td>8</td>
                <td colspan="2">Pajak &amp; Biaya Bank Periode Bulan Ini (-)</td>
                <td class="text-right" style="color: #b91c1c;">- Rp {{ number_format($mkPajak, 0, ',', '.') }}</td>
              </tr>
              <tr>
                <td>9</td>
                <td colspan="2">Profit Sharing yang Dibagi ke Investor</td>
                <td class="text-right">Rp {{ number_format($mkPsDibagi, 0, ',', '.') }}</td>
              </tr>
              <tr>
                <td>10</td>
                <td colspan="2">Penambahan / Pengurangan Modal dari Keuntungan Bulan Ini</td>
                <td class="text-right" style="color: {{ $mkAddLaba < 0 ? '#b91c1c' : '#047857' }};">Rp {{ number_format($mkAddLaba, 0, ',', '.') }}</td>
              </tr>
              <tr class="bd-table-total">
                <td>B.</td>
                <td colspan="2">Sub Total Penambahan Modal (7 + 8 + 9 + 10)</td>
                <td class="text-right">Rp {{ number_format($mkSubB, 0, ',', '.') }}</td>
              </tr>
              <tr class="bd-table-total">
                <td>C.</td>
                <td colspan="2">Sub Total Saldo Akhir Modal (A + B)</td>
                <td class="text-right">Rp {{ number_format($mkSubC, 0, ',', '.') }}</td>
              </tr>
              <tr class="bd-table-highlight">
                <td>D.</td>
                <td colspan="2">TOTAL SALDO AKHIR MODAL (C - 9)</td>
                <td class="text-right">Rp {{ number_format($mkAkhir, 0, ',', '.') }}</td>
              </tr>
            </tbody>
          </table>
        </div>

        <div class="col-lg-5">
          <table class="bd-table">
            <thead><tr><th colspan="2">Rekonsiliasi Rekening Bank &amp; Konversi Liter</th></tr></thead>
            <tbody>
              <tr>
                <td>Estimasi Uang di Bank (Sebelum Bagi Hasil)</td>
                <td class="text-right font-weight-bold">Rp {{ number_format($modalKerja['estimasi_uang_bank_rp'] ?? 0, 0, ',', '.') }}</td>
              </tr>
              <tr>
                <td>Real Saldo di Bank</td>
                <td class="text-right">{{ ($modalKerja['real_uang_bank_rp'] ?? 0) > 0 ? 'Rp ' . number_format($modalKerja['real_uang_bank_rp'], 0, ',', '.') : '-' }}</td>
              </tr>
              <tr class="bd-table-total">
                <td>Selisih Rekening Bank</td>
                <td class="text-right">{{ ($modalKerja['real_uang_bank_rp'] ?? 0) > 0 ? 'Rp ' . number_format($modalKerja['selisih_bank_rp'] ?? 0, 0, ',', '.') : 'Belum diisi' }}</td>
              </tr>
              <tr>
                <td>Konversi Modal ke Liter (@ Rp {{ number_format($mkHbAkhir, 3, ',', '.') }})</td>
                <td class="text-right font-weight-bold">{{ number_format($modalKerja['konversi_modal_liter'] ?? 0, 2, ',', '.') }} ℓ</td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  @endif

  {{-- SHEET 4: REKAP HARIAN LENGKAP --}}
  <div class="bd-paper bd-sheet-section" data-sheet="rekap">
    <div class="d-flex flex-wrap justify-content-between align-items-end mb-2" style="gap: 10px;">
      <div>
        <h2 style="font-size: 15px; font-weight: 800; color: #14261b; margin: 0;">5. Tabel Audit Harian (Rekap Operasional Lengkap)</h2>
        <div style="font-size: 12px; color: #475569;">
          Baris hijau menandakan BBM masuk tangki | Baris merah menandakan susut (Losses) lebih dari 10 liter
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
            <th class="text-right">Jual Aktual (ℓ)</th>
            <th class="text-right">Harga Jual</th>
            <th class="text-right">Omset (Rp)</th>
            <th class="text-right">Beli DO (ℓ)</th>
            <th class="text-right">Terima BBM</th>
            <th class="text-right">Stik / Stok Aktual</th>
            <th class="text-right">Stok Teoritis</th>
            <th class="text-right">Losses / Gain</th>
            <th class="text-right">Biaya Curah</th>
            <th class="text-right">Listrik</th>
            <th class="text-right">PDAM / Air</th>
            <th class="text-right">Internet</th>
            <th class="text-right">Fotocopy &amp; ATK</th>
            <th class="text-right">Cashback</th>
            <th class="text-right">Biaya TF</th>
            <th class="text-right">Asuransi</th>
            <th class="text-right">Lain2</th>
            <th>Keterangan Biaya</th>
            <th class="text-right">Tot. Biaya</th>
            <th class="text-right">Setor Tunai</th>
            <th class="text-right">Setor Transfer</th>
            <th class="text-right">Setor QRIS</th>
            <th class="text-right">Tot. Setoran</th>
          </tr>
        </thead>
        <tbody>
          @forelse($dailyRows as $row)
            @php
                $hasDoOrder = ($row['pembelian_do_liter'] ?? 0) > 0;
                $isDelivery = ($row['bbm_datang_liter'] ?? 0) > 0;
                $hasSupplyEvent = $isDelivery || $hasDoOrder;
                $isLoss = !empty($row['has_stok_aktual']) && ($row['losses_gain_liter'] ?? 0) < 0;
                $isHighLoss = !empty($row['has_stok_aktual']) && ($row['losses_gain_liter'] ?? 0) <= -10;
                $hasExpense = ($row['pengeluaran_rp'] ?? 0) > 0;
                $rowCls = $isDelivery ? 'bd-row-delivery' : ($isHighLoss ? 'bd-row-alert' : '');
                $ketNote = $row['keterangan_pengeluaran'] ?? ($row['ket_pengeluaran'] ?? '');
                $rinc = $row['pengeluaran_rincian'] ?? [];
                $rCurah = floatval($rinc['ongkos_bongkar'] ?? 0);
                $rListrik = floatval($rinc['listrik'] ?? 0);
                $rAir = floatval($rinc['air'] ?? 0);
                $rInternet = floatval($rinc['internet'] ?? 0);
                $rAtk = floatval($rinc['atk'] ?? 0);
                $rCashback = floatval($rinc['cashback'] ?? 0) + floatval($rinc['discount'] ?? 0);
                $rTf = floatval($rinc['biaya_tf'] ?? 0);
                $rAsuransi = floatval($rinc['asuransi'] ?? 0);
                $rLain = floatval($rinc['lain_lain'] ?? 0);
            @endphp
            <tr class="{{ $rowCls }}"
                data-delivery="{{ $hasSupplyEvent ? '1' : '0' }}"
                data-loss="{{ $isLoss ? '1' : '0' }}"
                data-expense="{{ $hasExpense ? '1' : '0' }}">
              <td class="text-nowrap font-weight-bold">{{ \Carbon\Carbon::parse($row['tanggal'])->format('d M Y') }}</td>
              <td>
                {{ $row['operator'] ?? '-' }}
                @if(($row['shifts_count'] ?? 1) > 1)
                  <span style="font-size: 11px; color: #475569;">({{ $row['shifts_count'] }} shift)</span>
                @endif
              </td>
              <td class="text-right">{{ number_format($row['totalisator_awal'] ?? 0, 2, ',', '.') }}</td>
              <td class="text-right">{{ number_format($row['totalisator_akhir'] ?? 0, 2, ',', '.') }}</td>
              <td class="text-right">{{ number_format($row['test_pump_liter'] ?? 0, 2, ',', '.') }}</td>
              <td class="text-right font-weight-bold">{{ number_format($row['penjualan_liter'] ?? 0, 2, ',', '.') }}</td>
              <td class="text-right">Rp {{ number_format($row['harga_jual'] ?? 0, 0, ',', '.') }}</td>
              <td class="text-right font-weight-bold">Rp {{ number_format($row['penjualan_rp'] ?? 0, 0, ',', '.') }}</td>
              <td class="text-right font-weight-bold" style="color: #b45309;">{{ $hasDoOrder ? number_format($row['pembelian_do_liter'], 0, ',', '.') . ' ℓ' : '-' }}</td>
              <td class="text-right font-weight-bold" style="color: #047857;">{{ $isDelivery ? number_format($row['bbm_datang_liter'], 0, ',', '.') . ' ℓ' : '-' }}</td>
              <td class="text-right">
                @if(!empty($row['has_stok_aktual']))
                  {{ number_format($row['stok_akhir_aktual_liter'], 2, ',', '.') }} ℓ
                  @if(($row['stik_akhir_cm'] ?? 0) > 0)
                    <span style="font-size: 11px; color: #475569;">({{ number_format($row['stik_akhir_cm'], 1, ',', '.') }} cm)</span>
                  @endif
                @else
                  -
                @endif
              </td>
              <td class="text-right">{{ number_format($row['stok_akhir_teoritis_liter'] ?? 0, 2, ',', '.') }} ℓ</td>
              <td class="text-right font-weight-bold" style="color: {{ ($row['losses_gain_liter'] ?? 0) < 0 ? '#b91c1c' : (($row['losses_gain_liter'] ?? 0) > 0 ? '#047857' : '#334155') }};">
                @if(!empty($row['has_stok_aktual']))
                  {{ (($row['losses_gain_liter'] ?? 0) > 0 ? '+' : '') . number_format($row['losses_gain_liter'] ?? 0, 2, ',', '.') }} ℓ
                @else
                  -
                @endif
              </td>
              <td class="text-right">{{ $rCurah > 0 ? 'Rp ' . number_format($rCurah, 0, ',', '.') : '-' }}</td>
              <td class="text-right">{{ $rListrik > 0 ? 'Rp ' . number_format($rListrik, 0, ',', '.') : '-' }}</td>
              <td class="text-right">{{ $rAir > 0 ? 'Rp ' . number_format($rAir, 0, ',', '.') : '-' }}</td>
              <td class="text-right">{{ $rInternet > 0 ? 'Rp ' . number_format($rInternet, 0, ',', '.') : '-' }}</td>
              <td class="text-right">{{ $rAtk > 0 ? 'Rp ' . number_format($rAtk, 0, ',', '.') : '-' }}</td>
              <td class="text-right">{{ $rCashback > 0 ? 'Rp ' . number_format($rCashback, 0, ',', '.') : '-' }}</td>
              <td class="text-right">{{ $rTf > 0 ? 'Rp ' . number_format($rTf, 0, ',', '.') : '-' }}</td>
              <td class="text-right">{{ $rAsuransi > 0 ? 'Rp ' . number_format($rAsuransi, 0, ',', '.') : '-' }}</td>
              <td class="text-right">{{ $rLain > 0 ? 'Rp ' . number_format($rLain, 0, ',', '.') : '-' }}</td>
              <td style="font-size: 11px; color: #475569;">{{ $ketNote ?: '-' }}</td>
              <td class="text-right font-weight-bold">{{ $hasExpense ? 'Rp ' . number_format($row['pengeluaran_rp'], 0, ',', '.') : '-' }}</td>
              <td class="text-right">{{ ($row['setor_tunai_rp'] ?? 0) > 0 ? 'Rp ' . number_format($row['setor_tunai_rp'], 0, ',', '.') : '-' }}</td>
              <td class="text-right">{{ ($row['setor_transfer_rp'] ?? 0) > 0 ? 'Rp ' . number_format($row['setor_transfer_rp'], 0, ',', '.') : '-' }}</td>
              <td class="text-right">{{ ($row['setor_qris_rp'] ?? 0) > 0 ? 'Rp ' . number_format($row['setor_qris_rp'], 0, ',', '.') : '-' }}</td>
              <td class="text-right font-weight-bold">Rp {{ number_format($row['total_setoran_rp'] ?? 0, 0, ',', '.') }}</td>
            </tr>
          @empty
            <tr><td colspan="28" class="text-center text-muted py-4">Belum ada baris harian yang tersimpan pada arsip periode ini.</td></tr>
          @endforelse
        </tbody>
        @if(!empty($dailyRows))
          <tfoot>
            <tr class="bd-table-total">
              <td colspan="4">TOTAL PERIODE ({{ $s['total_hari_aktif'] ?? 0 }} HARI AKTIF)</td>
              <td class="text-right">{{ number_format($s['total_test_pump_liter'] ?? 0, 2, ',', '.') }}</td>
              <td class="text-right">{{ number_format($s['total_liter_terjual'] ?? 0, 2, ',', '.') }} ℓ</td>
              <td></td>
              <td class="text-right">Rp {{ number_format($omsetRp, 0, ',', '.') }}</td>
              <td class="text-right" style="color: #b45309;">{{ number_format($pembelianDoLiter, 0, ',', '.') }} ℓ</td>
              <td class="text-right">{{ number_format($s['total_bbm_datang_liter'] ?? 0, 0, ',', '.') }} ℓ</td>
              <td class="text-right">{{ number_format($s['stok_akhir_aktual_liter'] ?? 0, 2, ',', '.') }} ℓ</td>
              <td class="text-right">{{ number_format($s['stok_akhir_teoritis_liter'] ?? 0, 2, ',', '.') }} ℓ</td>
              <td class="text-right" style="color: {{ $lgLiter < 0 ? '#b91c1c' : '#047857' }};">
                {{ ($lgLiter > 0 ? '+' : '') . number_format($lgLiter, 2, ',', '.') }} ℓ
              </td>
              <td class="text-right">Rp {{ number_format($rincianBiaya['ongkos_bongkar'] ?? 0, 0, ',', '.') }}</td>
              <td class="text-right">Rp {{ number_format($rincianBiaya['listrik'] ?? 0, 0, ',', '.') }}</td>
              <td class="text-right">Rp {{ number_format($rincianBiaya['air'] ?? 0, 0, ',', '.') }}</td>
              <td class="text-right">Rp {{ number_format($rincianBiaya['internet'] ?? 0, 0, ',', '.') }}</td>
              <td class="text-right">Rp {{ number_format($rincianBiaya['atk'] ?? 0, 0, ',', '.') }}</td>
              <td class="text-right">Rp {{ number_format(($rincianBiaya['cashback'] ?? 0) + ($rincianBiaya['discount'] ?? 0), 0, ',', '.') }}</td>
              <td class="text-right">Rp {{ number_format($rincianBiaya['biaya_tf'] ?? 0, 0, ',', '.') }}</td>
              <td class="text-right">Rp {{ number_format($rincianBiaya['asuransi'] ?? 0, 0, ',', '.') }}</td>
              <td class="text-right">Rp {{ number_format($rincianBiaya['lain_lain'] ?? 0, 0, ',', '.') }}</td>
              <td></td>
              <td class="text-right">Rp {{ number_format($s['total_pengeluaran_harian_rp'] ?? 0, 0, ',', '.') }}</td>
              <td class="text-right">Rp {{ number_format($s['total_setor_tunai_rp'] ?? 0, 0, ',', '.') }}</td>
              <td class="text-right">Rp {{ number_format($s['total_setor_transfer_rp'] ?? 0, 0, ',', '.') }}</td>
              <td class="text-right">Rp {{ number_format($s['total_setor_qris_rp'] ?? 0, 0, ',', '.') }}</td>
              <td class="text-right">Rp {{ number_format($s['total_disetorkan_rp'] ?? 0, 0, ',', '.') }}</td>
            </tr>
          </tfoot>
        @endif
      </table>
    </div>
  </div>
</div>

<script>
function bdShowSheet(key, btn) {
  document.querySelectorAll('.bd-sheet-btn').forEach(b => {
    b.classList.remove('active');
    b.setAttribute('aria-selected', 'false');
  });
  if (btn) {
    btn.classList.add('active');
    btn.setAttribute('aria-selected', 'true');
  }
  document.querySelectorAll('.bd-sheet-section').forEach(sec => {
    sec.style.display = (key === 'all' || sec.dataset.sheet === key) ? '' : 'none';
  });
}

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
