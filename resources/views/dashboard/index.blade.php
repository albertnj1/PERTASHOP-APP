@extends('layouts.master')
@section('title', 'Dashboard')

@push('style')
<style>
  :root {
    --emerald-light: #ecfdf5;
    --emerald-main: #047857;
    --emerald-dark: #14261b;
    --rose-light: #fef2f2;
    --rose-main: #b91c1c;
    --blue-light: #ecfdf5;
    --blue-main: #047857;
    --amber-light: #fffbeb;
    --amber-main: #b45309;
    --teal-light: #f1f5f9;
    --teal-main: #14261b;
  }

  body {
    background-color: #f4f6f3;
  }

  /* ─── 1. KPI Metric Cards 6-Column Grid ──────────────────────────────── */
  .kpi-grid-6 {
    display: grid;
    grid-template-columns: repeat(6, 1fr);
    gap: 14px;
    margin-bottom: 24px;
  }

  @media (max-width: 1200px) {
    .kpi-grid-6 {
      grid-template-columns: repeat(3, 1fr);
    }
  }

  @media (max-width: 767.98px) {
    .kpi-grid-6 {
      grid-template-columns: 1fr;
    }
  }

  .kpi-card {
    background: #ffffff;
    border-radius: 12px;
    border: 1px solid #e2e8f0;
    padding: 16px 18px;
    box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
    transition: border-color 0.15s ease, box-shadow 0.15s ease;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    min-height: 110px;
    position: relative;
  }

  .kpi-card.kpi-focal {
    background: #14261b;
    border-color: #14261b;
    color: #ffffff;
  }

  .kpi-card.kpi-focal .kpi-label,
  .kpi-card.kpi-focal .kpi-sub {
    color: rgba(255, 255, 255, 0.88);
  }

  .kpi-card:hover {
    box-shadow: 0 2px 6px rgba(15, 23, 42, 0.06);
    border-color: #cbd5e1;
  }

  .kpi-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 6px;
  }

  .kpi-label {
    font-size: 11.5px;
    font-weight: 700;
    color: #475569;
  }

  .kpi-icon-badge {
    width: 28px;
    height: 28px;
    border-radius: 6px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 12px;
  }

  .kpi-val {
    font-size: 20px;
    font-weight: 800;
    letter-spacing: -0.02em;
    line-height: 1.2;
    font-variant-numeric: tabular-nums;
  }

  .kpi-sub {
    font-size: 11.5px;
    font-weight: 500;
    color: #475569;
    margin-top: 4px;
  }

  /* ─── 2. 6-Outlet Grid ───────────────────────────────────────────────── */
  .outlet-grid-6 {
    display: grid;
    grid-template-columns: repeat(6, 1fr);
    gap: 14px;
    margin-bottom: 24px;
  }

  @media (max-width: 1280px) {
    .outlet-grid-6 {
      grid-template-columns: repeat(3, 1fr);
    }
  }

  @media (max-width: 767.98px) {
    .outlet-grid-6 {
      grid-template-columns: 1fr;
    }
  }

  .outlet-pill-card {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    padding: 14px 16px;
    box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
    transition: border-color 0.15s ease;
  }

  .outlet-pill-card:hover {
    border-color: #047857;
  }

  .live-dot {
    width: 8px;
    height: 8px;
    border-radius: 50%;
    background-color: #047857;
    display: inline-block;
  }

  /* ─── 3. Dashboard Panels ────────────────────────────────────────────── */
  .dash-panel {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
    overflow: hidden;
    margin-bottom: 24px;
  }

  .dash-panel-header {
    padding: 16px 20px;
    background: #ffffff;
    border-bottom: 1px solid #f1f5f9;
    display: flex;
    align-items: center;
    justify-content: space-between;
  }

  .dash-panel-title {
    font-size: 15px;
    font-weight: 800;
    color: #0f172a;
    display: flex;
    align-items: center;
    gap: 8px;
  }

  /* ─── Stock list items ───────────────────────────────────────────────── */
  .stock-item-row {
    padding: 12px 18px;
    border-bottom: 1px solid #f8fafc;
    transition: background 0.15s ease;
  }

  .stock-item-row:last-child {
    border-bottom: none;
  }

  .stock-item-row:hover {
    background: #f8fafc;
  }

  .stock-progress-track {
    width: 100%;
    height: 7px;
    background: #f1f5f9;
    border-radius: 9999px;
    overflow: hidden;
    margin-top: 6px;
  }

  .stock-progress-fill {
    height: 100%;
    border-radius: 9999px;
    transition: width 0.6s ease;
  }

  /* ─── Modern Tables ──────────────────────────────────────────────────── */
  .dash-table th {
    font-size: 11px;
    font-weight: 700;
    color: #475569;
    background: #f8fafc;
    border-top: none !important;
    border-bottom: 1px solid #e2e8f0 !important;
    padding: 12px 16px;
  }

  .dash-table td {
    padding: 13px 16px;
    vertical-align: middle !important;
    font-size: 13px;
    border-bottom: 1px solid #f1f5f9;
  }

  .dash-table tbody tr:hover {
    background-color: #f8fafc;
  }
</style>
@endpush

@section('content')
@php
  $palette = [
      '#059669', '#2563eb', '#d97706', '#7c3aed', '#e11d48', '#0891b2', '#4f46e5', '#db2777'
  ];
  $shopColors = [];
  $shopColorsByName = [];
  $idx = 0;
  foreach($shops as $shop) {
      $color = $palette[$idx % count($palette)];
      $shopColors[$shop->id] = $color;
      $shopColorsByName[$shop->nama] = $color;
      $idx++;
  }
  
  $totals = $initial_dashboard['totals'];
  $summaries = $initial_dashboard['summaries'];

  $total_beban = max(0, ($totals['laba_kotor'] ?? 0) - ($totals['laba_bersih'] ?? 0));
  
  if (!function_exists('formatRp')) {
      function formatRp($value) {
          return format_rupiah_short($value);
      }
  }
  if (!function_exists('formatRpFull')) {
      function formatRpFull($value) {
          $sign = $value < 0 ? '-' : '';
          return $sign . 'Rp ' . number_format(abs($value), 0, ',', '.');
      }
  }
  if (!function_exists('formatVol')) {
      function formatVol($value) {
          return formatNumber($value, 2) . ' L';
      }
  }
@endphp

{{-- ─── HEADER UTAMA & FILTER ─────────────────────────────────────────────── --}}
<div class="d-flex align-items-center justify-content-between mb-4 flex-wrap" style="gap: 16px;">
  <div>
    <h1 class="page-title mb-1" style="font-size: 24px; font-weight: 800; color: #0f172a;">Dashboard Utama</h1>
    <p class="mb-0" style="font-size: 13px; color: #475569;">
      @if(Auth::user()->role === 'admin' && $shops->count() <= 1)
        Ringkasan kinerja operasional, penjualan BBM, margin, dan arus kas cabang {{ $shops->first()?->nama ?? '-' }}.
      @elseif(Auth::user()->role === 'admin')
        Ringkasan kinerja operasional, penjualan BBM, margin, dan arus kas seluruh cabang kelolaan Anda.
      @else
        Ringkasan kinerja operasional, penjualan BBM, margin, dan arus kas seluruh cabang.
      @endif
    </p>
  </div>

  <div class="d-flex align-items-center flex-wrap" style="gap: 10px;">
    @if(Auth::user()->role === 'admin' && $shops->count() <= 1)
      <span class="badge badge-light border px-3 py-2" style="border-radius: 10px; font-size: 13px; font-weight: 700; color: #065f46; background: #ecfdf5; border-color: #a7f3d0 !important;">
        <i class="fas fa-gas-pump mr-1"></i> {{ $shops->first()?->nama ?? 'Cabang Belum Ditugaskan' }}
      </span>
    @else
      <form id="shopFilterForm" method="GET" action="{{ route('dashboard') }}" class="d-flex align-items-center" style="gap: 8px; margin: 0;">
        @if(request('filter'))
          <input type="hidden" name="filter" value="{{ request('filter') }}">
        @endif
        <select name="shop_id" class="form-control form-control-sm font-weight-bold" onchange="document.getElementById('shopFilterForm').submit();" style="border-radius: 10px; border: 1.5px solid #cbd5e1; padding: 6px 14px; font-size: 13px; min-width: 170px; background: white; color: #0f172a; cursor: pointer; box-shadow: 0 2px 6px rgba(0,0,0,0.03);">
          <option value="">Semua Pertashop</option>
          @foreach($shops as $s)
            <option value="{{ $s->id }}" {{ request('shop_id') == $s->id ? 'selected' : '' }}>
              {{ $s->nama }}
            </option>
          @endforeach
        </select>
      </form>
    @endif
  </div>
</div>

{{-- ─── 0A. INDIKATOR CABANG BELUM LAPOR HARI INI & PUSAT APPROVAL PENDING ─── --}}
@if(in_array(Auth::user()->role, ['super-admin', 'super_admin', 'superadmin', 'admin'], true))
  <div class="row mb-3" style="row-gap: 12px;">
    @if(isset($unreportedShopsToday))
      <div class="col-lg-6">
        <div class="dash-panel mb-0 h-100" id="unreported-shops-panel" style="border: 1px solid {{ $unreportedShopsToday->isEmpty() ? '#a7f3d0' : '#fde68a' }};">
          <div class="dash-panel-header py-2" style="background: {{ $unreportedShopsToday->isEmpty() ? '#ecfdf5' : '#fffbeb' }};">
            <div class="dash-panel-title" style="font-size: 13.5px;">
              <i class="fas {{ $unreportedShopsToday->isEmpty() ? 'fa-check-circle text-success' : 'fa-hourglass-half text-warning' }}"></i>
              <span>Status Laporan Harian Hari Ini</span>
            </div>
            <span class="badge {{ $unreportedShopsToday->isEmpty() ? 'badge-success' : 'badge-warning text-dark' }}" style="border-radius: 9999px; font-size: 11px;">
              {{ $unreportedShopsToday->isEmpty() ? 'Lengkap' : $unreportedShopsToday->count() . ' Cabang Belum Lapor' }}
            </span>
          </div>
          <div class="p-3" style="font-size: 12.5px;">
            @if($unreportedShopsToday->isEmpty())
              <span class="text-success font-weight-bold"><i class="fas fa-check mr-1"></i> Seluruh cabang sudah mengirimkan laporan harian hari ini.</span>
            @else
              <div class="d-flex flex-wrap" style="gap: 6px;">
                @foreach($unreportedShopsToday as $us)
                  <a href="{{ route('daily-reports.index', ['shop_id' => $us->id]) }}" class="badge badge-light border px-2 py-1 text-dark" style="font-size: 11.5px; border-color: #fcd34d !important; background: #fefce8;">
                    <i class="fas fa-store-alt text-warning mr-1"></i> {{ $us->nama }}
                  </a>
                @endforeach
              </div>
            @endif
          </div>
        </div>
      </div>
    @endif

    @if(!empty($approvalSummary) && ($approvalSummary['visible'] ?? false))
      <div class="col-lg-6">
        <div class="dash-panel mb-0 h-100" id="approval-center-panel" style="border: 1px solid {{ ($approvalSummary['total_pending'] ?? 0) > 0 ? '#bfdbfe' : '#e2e8f0' }};">
          <div class="dash-panel-header py-2" style="background: {{ ($approvalSummary['total_pending'] ?? 0) > 0 ? '#eff6ff' : '#f8fafc' }};">
            <div class="dash-panel-title" style="font-size: 13.5px;">
              <i class="fas fa-tasks text-primary"></i>
              <span>Pusat Approval Pending</span>
            </div>
            <span class="badge {{ ($approvalSummary['total_pending'] ?? 0) > 0 ? 'badge-primary' : 'badge-secondary' }}" style="border-radius: 9999px; font-size: 11px;">
              {{ $approvalSummary['total_pending'] ?? 0 }} Pending
            </span>
          </div>
          <div class="p-3">
            <div class="d-flex flex-wrap" style="gap: 8px;">
              @foreach($approvalSummary['categories'] ?? [] as $cat)
                <a href="{{ $cat['url'] }}" class="btn btn-sm d-inline-flex align-items-center" style="background: {{ $cat['bg'] }}; color: {{ $cat['color'] }}; border: 1px solid {{ $cat['color'] }}33; border-radius: 8px; font-size: 12px; font-weight: 700; gap: 6px;">
                  <i class="fas {{ $cat['icon'] }}"></i>
                  <span>{{ $cat['label'] }}</span>
                  <span class="badge text-white" style="background: {{ $cat['count'] > 0 ? $cat['color'] : '#94a3b8' }}; border-radius: 9999px;">{{ $cat['count'] }}</span>
                </a>
              @endforeach
            </div>
          </div>
        </div>
      </div>
    @endif
  </div>
@endif

{{-- ─── 0. EARLY WARNING ANOMALI LOSSES & STOK KRITIS (SUPERADMIN & ADMIN) ─── --}}
@if(!empty($earlyWarning))
  @php
    $ewStatus = $earlyWarning['overall_status'] ?? 'aman';
    $ewHeaderBg = $ewStatus === 'kritis' ? '#fef2f2' : ($ewStatus === 'waspada' ? '#fffbeb' : '#ecfdf5');
    $ewBorder = $ewStatus === 'kritis' ? '#fecaca' : ($ewStatus === 'waspada' ? '#fde68a' : '#a7f3d0');
    $ewBadgeBg = $ewStatus === 'kritis' ? '#dc2626' : ($ewStatus === 'waspada' ? '#d97706' : '#15803d');
    $ewBadgeLabel = $ewStatus === 'kritis' ? 'Kritis' : ($ewStatus === 'waspada' ? 'Waspada' : 'Semua Cabang Aman');
    $lossesAlerts = $earlyWarning['losses_alerts'] ?? [];
    $stockAlerts = $earlyWarning['stock_alerts'] ?? [];
  @endphp
  <div class="dash-panel mb-4" id="early-warning-panel" style="border: 1.5px solid {{ $ewBorder }};">
    <div class="dash-panel-header flex-wrap" style="background: {{ $ewHeaderBg }}; border-bottom: 1px solid {{ $ewBorder }}; gap: 10px;">
      <div class="dash-panel-title" style="color: #0f172a;">
        <i class="fas {{ $ewStatus === 'aman' ? 'fa-shield-alt text-success' : 'fa-exclamation-triangle' }}" style="color: {{ $ewBadgeBg }};"></i>
        <span>Peringatan Dini Operasional (Early Warning)</span>
        <span class="badge text-white px-2 py-1 ml-1" style="background: {{ $ewBadgeBg }}; border-radius: 9999px; font-size: 11px; font-weight: 700;">
          {{ $ewBadgeLabel }}
        </span>
      </div>
      <div class="text-muted" style="font-size: 12px;">
        Ambang Losses &lt; {{ formatNumber($earlyWarning['thresholds']['losses_liter'] ?? -5) }} L &bull; Stok Kritis &lt; {{ formatNumber($earlyWarning['thresholds']['stock_critical_days'] ?? 2) }} hari
      </div>
    </div>

    @if(empty($lossesAlerts) && empty($stockAlerts))
      <div class="px-4 py-3 d-flex align-items-center justify-content-between flex-wrap" style="gap: 8px; font-size: 13px; color: #065f46; background: #ffffff;">
        <div>
          <i class="fas fa-check-circle text-success mr-1"></i>
          Tidak ada anomali losses maupun stok kritis pada {{ Auth::user()->role === 'admin' ? 'cabang kelolaan Anda' : 'seluruh cabang' }} dalam {{ $earlyWarning['thresholds']['lookback_days'] ?? 7 }} hari terakhir.
        </div>
      </div>
    @else
      <div class="p-3" style="background: #ffffff;">
        <div class="row" style="row-gap: 12px;">
          @if(!empty($lossesAlerts))
            <div class="col-lg-6">
              <div class="font-weight-bold text-uppercase mb-2" style="font-size: 11px; color: #64748b; letter-spacing: 0.04em;">
                <i class="fas fa-tint-slash text-danger mr-1"></i> Anomali Losses (7 Hari Terakhir)
              </div>
              <div class="d-flex flex-column" style="gap: 8px;">
                @foreach($lossesAlerts as $la)
                  @php
                    $isCrit = $la['severity'] === 'kritis';
                  @endphp
                  <div class="d-flex align-items-center justify-content-between p-2 rounded" style="background: {{ $isCrit ? '#fef2f2' : '#fffbeb' }}; border: 1px solid {{ $isCrit ? '#fecaca' : '#fde68a' }}; gap: 10px;">
                    <div>
                      <div class="d-flex align-items-center flex-wrap" style="gap: 6px;">
                        <span class="badge text-white" style="background: {{ $isCrit ? '#dc2626' : '#d97706' }}; font-size: 10px;">{{ $isCrit ? 'KRITIS' : 'WASPADA' }}</span>
                        <strong style="font-size: 13px; color: #0f172a;">{{ $la['shop_nama'] }}</strong>
                        <small class="text-muted">({{ $la['report_date'] }})</small>
                      </div>
                      <div style="font-size: 12px; color: #b91c1c; font-weight: 700; margin-top: 2px;">
                        Losses: {{ formatNumber($la['losses_gain']) }} L
                        @if($la['anomaly_count'] > 1)
                          <span class="text-muted font-weight-normal">&bull; {{ $la['anomaly_count'] }} laporan anomali</span>
                        @endif
                      </div>
                    </div>
                    <a href="{{ $la['url'] }}" class="btn btn-xs btn-outline-dark font-weight-bold text-nowrap" style="border-radius: 6px;">
                      Cek Laporan <i class="fas fa-arrow-right ml-1"></i>
                    </a>
                  </div>
                @endforeach
              </div>
            </div>
          @endif

          @if(!empty($stockAlerts))
            <div class="col-lg-6">
              <div class="font-weight-bold text-uppercase mb-2" style="font-size: 11px; color: #64748b; letter-spacing: 0.04em;">
                <i class="fas fa-gas-pump text-warning mr-1"></i> Stok Kritis / Menipis
              </div>
              <div class="d-flex flex-column" style="gap: 8px;">
                @foreach($stockAlerts as $sa)
                  @php
                    $isCrit = $sa['severity'] === 'kritis';
                  @endphp
                  <div class="d-flex align-items-center justify-content-between p-2 rounded" style="background: {{ $isCrit ? '#fef2f2' : '#fffbeb' }}; border: 1px solid {{ $isCrit ? '#fecaca' : '#fde68a' }}; gap: 10px;">
                    <div>
                      <div class="d-flex align-items-center flex-wrap" style="gap: 6px;">
                        <span class="badge text-white" style="background: {{ $isCrit ? '#dc2626' : '#d97706' }}; font-size: 10px;">{{ $isCrit ? 'KRITIS' : 'WASPADA' }}</span>
                        <strong style="font-size: 13px; color: #0f172a;">{{ $sa['shop_nama'] }}</strong>
                      </div>
                      <div style="font-size: 12px; color: #334155; margin-top: 2px;">
                        Sisa Stok: <strong style="color: {{ $isCrit ? '#b91c1c' : '#b45309' }};">{{ formatNumber($sa['stok_akhir_aktual']) }} L</strong>
                        @if($sa['estimasi_hari'] !== null)
                          &bull; Estimasi: <strong>{{ formatNumber($sa['estimasi_hari']) }} hari</strong> (avg {{ formatNumber($sa['avg_daily_sales']) }} L/hr)
                        @else
                          &bull; <span class="text-danger font-weight-bold">Di bawah batas aman</span>
                        @endif
                      </div>
                    </div>
                    <a href="{{ $sa['url'] }}" class="btn btn-xs btn-outline-dark font-weight-bold text-nowrap" style="border-radius: 6px;">
                      Cek Laporan <i class="fas fa-arrow-right ml-1"></i>
                    </a>
                  </div>
                @endforeach
              </div>
            </div>
          @endif
        </div>
      </div>
    @endif
  </div>
@endif

{{-- ─── 1. KPI METRIC CARDS ATAS (GRID 6 KOLOM SIMETRIS) ──────────────────── --}}
<div class="kpi-grid-6">
  
  {{-- Card 1: Penjualan Bersih --}}
  <div class="kpi-card kpi-emerald">
    <div class="kpi-header">
      <span class="kpi-label">Penjualan Bersih</span>
      <div class="kpi-icon-badge" style="background: var(--emerald-light); color: var(--emerald-main);">
        <i class="fas fa-chart-line"></i>
      </div>
    </div>
    <div class="kpi-val" style="color: var(--emerald-main);">{{ formatRp($totals['penjualan_bersih']) }}</div>
    <div class="kpi-sub">Bulan berjalan</div>
  </div>

  {{-- Card 2: Pembelian BBM --}}
  <div class="kpi-card kpi-amber">
    <div class="kpi-header">
      <span class="kpi-label">Pembelian BBM</span>
      <div class="kpi-icon-badge" style="background: var(--amber-light); color: var(--amber-main);">
        <i class="fas fa-shopping-cart"></i>
      </div>
    </div>
    <div class="kpi-val" style="color: #b45309;">{{ formatRp($totals['pembelian']) }}</div>
    <div class="kpi-sub">Total pengadaan</div>
  </div>

  {{-- Card 3: Volume Terjual --}}
  <div class="kpi-card kpi-blue">
    <div class="kpi-header">
      <span class="kpi-label">Volume Terjual</span>
      <div class="kpi-icon-badge" style="background: var(--blue-light); color: var(--blue-main);">
        <i class="fas fa-gas-pump"></i>
      </div>
    </div>
    <div class="kpi-val" style="color: var(--blue-main);">{{ formatVol($totals['volume']) }}</div>
    <div class="kpi-sub">Total liter keluar</div>
  </div>

  {{-- Card 4: Laba Kotor --}}
  <div class="kpi-card kpi-teal">
    <div class="kpi-header">
      <span class="kpi-label">Laba Kotor</span>
      <div class="kpi-icon-badge" style="background: var(--teal-light); color: var(--teal-main);">
        <i class="fas fa-coins"></i>
      </div>
    </div>
    <div class="kpi-val" style="color: var(--teal-main);">{{ formatRp($totals['laba_kotor']) }}</div>
    <div class="kpi-sub">Margin bruto</div>
  </div>

  {{-- Card 5: Total Beban Ops --}}
  <div class="kpi-card kpi-rose">
    <div class="kpi-header">
      <span class="kpi-label">Beban Biaya</span>
      <div class="kpi-icon-badge" style="background: var(--rose-light); color: var(--rose-main);">
        <i class="fas fa-receipt"></i>
      </div>
    </div>
    <div class="kpi-val" style="color: var(--rose-main);">{{ formatRp($total_beban) }}</div>
    <div class="kpi-sub">Gaji Berjalan: {{ formatRp($totals['gaji_berjalan'] ?? 0) }}</div>
  </div>

  {{-- Card 6: Laba Bersih (Focal Point) --}}
  <div class="kpi-card kpi-focal">
    <div class="kpi-header">
      <span class="kpi-label">Laba Berjalan</span>
      <div class="kpi-icon-badge" style="background: rgba(255,255,255,0.14); color: #ffffff;">
        <i class="fas fa-wallet" aria-hidden="true"></i>
      </div>
    </div>
    <div class="kpi-val" style="color: #ffffff;">{{ formatRp($totals['laba_bersih']) }}</div>
    <div class="kpi-sub">Net corporate &amp; investor</div>
  </div>

</div>

<h2 class="h6 font-weight-bold mb-2" style="color: #0f172a;">Harga Aktif &amp; Margin per Cabang</h2>
{{-- ─── 2. RINGKASAN OUTLET PERTASHOP ───────────────────────────────────── --}}
<div class="outlet-grid-6">
  @foreach($summaries as $s)
    @php
      $s_name = $s['shop']->nama ?? '-';
      $s_id = $s['shop']->id ?? 0;
      $s_color = $shopColors[$s_id] ?? '#047857';
      $hj = $s['harga_jual_aktif'] ?? 0;
      $hb = $s['harga_beli_aktif'] ?? 0;
      $margin = $hj - $hb;
      $berlaku = $s['effective_at'] ? \Carbon\Carbon::parse($s['effective_at'])->format('d M Y') : '-';
    @endphp
    <div class="outlet-pill-card">
      <div class="d-flex align-items-center justify-content-between mb-2">
        <div class="d-flex align-items-center" style="gap: 6px; overflow: hidden;">
          <span class="live-dot" aria-hidden="true"></span>
          <span class="font-weight-bold text-truncate" style="font-size: 13px; color: #0f172a;" title="{{ $s_name }}">
            {{ $s_name }}
          </span>
        </div>
        <span class="badge" style="background: #f1f5f9; color: #475569; font-size: 10px; border-radius: 6px;">
          #{{ $s_id }}
        </span>
      </div>

      <div class="d-flex justify-content-between mb-1" style="font-size: 11.5px; color: #475569;">
        <span>Harga Jual:</span>
        <span style="font-weight: 700; color: #047857;">Rp {{ number_format($hj, 0, ',', '.') }}</span>
      </div>
      <div class="d-flex justify-content-between mb-1" style="font-size: 11.5px; color: #475569;">
        <span>Harga Beli:</span>
        <span style="font-weight: 600; color: #334155;">Rp {{ number_format($hb, 0, ',', '.') }}</span>
      </div>
      <div class="d-flex justify-content-between pt-1 border-top" style="font-size: 11.5px; border-color: #f1f5f9 !important;">
        <span class="font-weight-bold" style="color: #475569;">Margin:</span>
        <span style="font-weight: 800; color: {{ $margin >= 0 ? '#047857' : '#b91c1c' }};">
          {{ $margin < 0 ? '-' : '' }}Rp {{ number_format(abs($margin), 0, ',', '.') }}
        </span>
      </div>
      <div class="mt-1 text-truncate" style="font-size: 10.5px; color: #475569;">
        Efektif: {{ $berlaku }}
      </div>
    </div>
  @endforeach
</div>

{{-- ─── 3. GRAFIK PENJUALAN & SISA STOK TANGKI (LAYOUT 70% : 30%) ─────────── --}}
<div class="row">
  
  {{-- Grafik Penjualan (70%) --}}
  <div class="col-lg-8 mb-4">
    <div class="dash-panel h-100">
      <div class="dash-panel-header">
        <div class="dash-panel-title">
          <i class="fas fa-chart-area text-success"></i> Grafik Tren Penjualan &amp; Volume
        </div>
        
        <div class="btn-group btn-group-sm" role="group">
          <a href="?filter=day{{ request('shop_id') ? '&shop_id='.request('shop_id') : '' }}" 
             class="btn {{ request('filter', 'month') == 'day' ? 'btn-success' : 'btn-outline-secondary' }}" 
             style="font-size: 11.5px; font-weight: 700; border-radius: 6px 0 0 6px;">Harian</a>
          <a href="?filter=week{{ request('shop_id') ? '&shop_id='.request('shop_id') : '' }}" 
             class="btn {{ request('filter') == 'week' ? 'btn-success' : 'btn-outline-secondary' }}" 
             style="font-size: 11.5px; font-weight: 700;">Mingguan</a>
          <a href="?filter=month{{ request('shop_id') ? '&shop_id='.request('shop_id') : '' }}" 
             class="btn {{ request('filter', 'month') == 'month' ? 'btn-success' : 'btn-outline-secondary' }}" 
             style="font-size: 11.5px; font-weight: 700; border-radius: 0 6px 6px 0;">Bulanan</a>
        </div>
      </div>

      <div style="padding: 20px; position: relative; min-height: 340px; height: 340px;">
        <canvas id="salesChart"></canvas>
      </div>
    </div>
  </div>

  {{-- Sisa Stok BBM Tangki (30%) --}}
  <div class="col-lg-4 mb-4">
    <div class="dash-panel h-100">
      <div class="dash-panel-header">
        <div class="dash-panel-title">
          <i class="fas fa-oil-can text-primary"></i> Sisa Stok Tangki (Liter)
        </div>
        <span class="badge badge-success px-2 py-1" style="border-radius: 6px; font-size: 11px;">Aktual</span>
      </div>

      <div style="padding: 8px 0; max-height: 340px; overflow-y: auto;">
        @foreach($initial_dashboard['stocks']['labels'] as $index => $label)
          @php
            $stockVal = $initial_dashboard['stocks']['datasets'][0]['data'][$index] ?? 0;
            $maxVal = $initial_dashboard['stocks']['datasets'][1]['data'][$index] ?? 1500;
            if ($maxVal <= 0) $maxVal = 1500;
            $color = $shopColorsByName[$label] ?? '#059669';
            $pct = min(100, max(0, ($stockVal / $maxVal) * 100));
          @endphp
          <div class="stock-item-row">
            <div class="d-flex align-items-center justify-content-between mb-1">
              <div class="d-flex align-items-center" style="gap: 8px;">
                <span style="width: 8px; height: 8px; border-radius: 50%; background: {{ $color }}; flex-shrink: 0;"></span>
                <span style="font-size: 13px; font-weight: 700; color: #0f172a;">{{ $label }}</span>
              </div>
              <span style="font-size: 13px; font-weight: 800; color: #059669;">
                {{ formatNumber($stockVal, 2) }} L
              </span>
            </div>
            <div class="stock-progress-track">
              <div class="stock-progress-fill" style="width: {{ $pct }}%; background: {{ $color }};"></div>
            </div>
            <div class="d-flex justify-content-between mt-1 text-muted" style="font-size: 10.5px;">
              <span>Kapasitas: {{ formatNumber($maxVal) }} L</span>
              <span>{{ formatNumber($pct) }}% Terisi</span>
            </div>
          </div>
        @endforeach
      </div>
    </div>
  </div>

</div>

{{-- ─── 4. KONSOLIDASI SECTION TABULAR BAWAH ───────────────────────────────── --}}
<div class="row">
  
  {{-- Section Kiri (58%): Omzet & Laba Kotor Donut + Gain/Losses --}}
  <div class="col-lg-7 mb-4">
    <div class="dash-panel mb-4">
      <div class="dash-panel-header">
        <div class="dash-panel-title">
          <i class="fas fa-pie-chart text-success"></i> Proporsi Omzet &amp; Laba Kotor per Cabang
        </div>
      </div>
      <div style="padding: 20px;">
        <div class="row align-items-center">
          <div class="col-md-6 mb-3 mb-md-0 text-center">
            <div style="font-size: 12px; font-weight: 700; color: #475569; margin-bottom: 8px;">Omzet Penjualan</div>
            <div style="height: 180px; position: relative;">
              <canvas id="omzetChart"></canvas>
            </div>
            <div class="mt-2 text-muted" style="font-size: 11px;" id="omzetLegend"></div>
          </div>
          <div class="col-md-6 text-center">
            <div style="font-size: 12px; font-weight: 700; color: #475569; margin-bottom: 8px;">Laba Kotor Bruto</div>
            <div style="height: 180px; position: relative;">
              <canvas id="labaChart"></canvas>
            </div>
            <div class="mt-2 text-muted" style="font-size: 11px;" id="labaLegend"></div>
          </div>
        </div>
      </div>
    </div>
  </div>

  {{-- Section Kanan (42%): Profit Sharing & Gain/Losses --}}
  <div class="col-lg-5 mb-4">
    <div class="dash-panel mb-4">
      <div class="dash-panel-header">
        <div class="dash-panel-title">
          <i class="fas fa-balance-scale text-primary"></i> Bagi Hasil &amp; Losses BBM
        </div>
      </div>
      <div style="padding: 18px 20px;">
        
        {{-- Bagi Hasil Box --}}
        <div class="p-3 mb-3" style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 14px;">
          <div class="d-flex justify-content-between align-items-center mb-2">
            <span style="font-size: 12px; font-weight: 700; color: #475569;">Laba Bersih Total:</span>
            <span style="font-size: 15px; font-weight: 800; color: {{ ($totals['laba_bersih'] ?? 0) >= 0 ? '#059669' : '#dc2626' }};">{{ formatRpFull($totals['laba_bersih']) }}</span>
          </div>
          <div class="d-flex justify-content-between mb-1" style="font-size: 12px;">
            <span class="text-muted"><i class="fas fa-building text-primary mr-1"></i> Corporate Share:</span>
            <span class="font-weight-bold" style="color: #2563eb;">{{ formatRpFull($totals['corporate_share']) }}</span>
          </div>
          <div class="d-flex justify-content-between" style="font-size: 12px;">
            <span class="text-muted"><i class="fas fa-users text-warning mr-1"></i> Investor Share:</span>
            <span class="font-weight-bold" style="color: #d97706;">{{ formatRpFull($totals['investor_share']) }}</span>
          </div>
        </div>

        {{-- Losses Ringkasan --}}
        <div class="d-flex justify-content-between align-items-center mb-2">
          <span style="font-size: 12px; font-weight: 700; color: #475569;">Total Losses / Gain:</span>
          <span style="font-size: 13px; font-weight: 800; color: {{ $totals['losses_gain_vol'] >= 0 ? '#059669' : '#dc2626' }};">
            {{ formatVol($totals['losses_gain_vol']) }} ({{ formatRpFull($totals['losses_gain_rp']) }})
          </span>
        </div>

      </div>
    </div>
  </div>

</div>

{{-- ─── 5. TABEL MASTER RINCIAN SETORAN & KAS SELURUH CABANG ──────────────── --}}
<div class="dash-panel">
  <div class="dash-panel-header">
    <div class="dash-panel-title">
      <i class="fas fa-money-bill-wave text-success"></i> Rincian Arus Kas, Setoran &amp; Kolektan per Cabang
    </div>
  </div>

  <div class="table-responsive">
    <table class="table dash-table mb-0">
      <thead>
        <tr>
          <th>Pertashop / Outlet</th>
          <th class="text-right">Sudah Disetor</th>
          <th class="text-right">Belum Disetor</th>
          <th class="text-right">Diambil Kolektan</th>
          <th class="text-right">Laba Kotor</th>
          <th class="text-center">Status</th>
        </tr>
      </thead>
      <tbody>
        @foreach($summaries as $s)
          @php 
            $s_name = $s['shop']->nama ?? '-';
            $s_id = $s['shop']->id ?? '';
            $s_color = $shopColors[$s_id] ?? '#059669';
            $link = $s_id ? route('daily-reports.index', ['shop_id' => $s_id]) : '#';
          @endphp
          <tr>
            <td>
              <div class="d-flex align-items-center" style="gap: 8px;">
                <span style="width: 8px; height: 8px; border-radius: 50%; background: {{ $s_color }};"></span>
                <a href="{{ $link }}" style="color: #0f172a; font-weight: 700; text-decoration: none;">
                  {{ $s_name }}
                </a>
              </div>
            </td>
            <td class="text-right font-weight-bold" style="color: #059669;">
              {{ formatRpFull($s['sudah_disetorkan'] ?? 0) }}
            </td>
            <td class="text-right font-weight-bold" style="color: {{ ($s['belum_disetorkan'] ?? 0) > 0 ? '#d97706' : '#64748b' }};">
              {{ formatRpFull($s['belum_disetorkan'] ?? 0) }}
            </td>
            <td class="text-right font-weight-bold" style="color: #2563eb;">
              {{ formatRpFull($s['total_setor_kolektan'] ?? 0) }}
            </td>
            <td class="text-right font-weight-bold" style="color: #059669;">
              {{ formatRpFull($s['laba_kotor'] ?? 0) }}
            </td>
            <td class="text-center">
              <span class="badge badge-success px-2 py-1" style="border-radius: 6px; font-size: 11px;">Aktif</span>
            </td>
          </tr>
        @endforeach
      </tbody>
      <tfoot style="background: #f8fafc;">
        <tr style="font-weight: 800; font-size: 13.5px;">
          <td style="padding: 14px 16px; color: #0f172a;">TOTAL KESELURUHAN</td>
          <td class="text-right" style="color: #059669;">{{ formatRpFull($totals['sudah_disetorkan']) }}</td>
          <td class="text-right" style="color: {{ $totals['belum_disetorkan'] >= 0 ? '#d97706' : '#dc2626' }};">{{ formatRpFull($totals['belum_disetorkan']) }}</td>
          <td class="text-right" style="color: #2563eb;">{{ formatRpFull($totals['setor_kolektan']) }}</td>
          <td class="text-right" style="color: #059669;">{{ formatRpFull($totals['laba_kotor']) }}</td>
          <td class="text-center"><span class="badge badge-primary px-2 py-1" style="border-radius: 6px;">{{ count($summaries) }} Outlet</span></td>
        </tr>
      </tfoot>
    </table>
  </div>
</div>

@if(isset($shops) && $shops->isNotEmpty())
<div class="card border-0 shadow-sm mb-4" style="border-radius: 16px; border: 1px solid #e2e8f0 !important; overflow: hidden;">
  <div class="card-header bg-white py-3 d-flex align-items-center justify-content-between" style="border-bottom: 1px solid #e2e8f0;">
    <div>
      <h2 class="h6 font-weight-bold mb-0 text-dark">
        <i class="fas fa-gas-pump text-success mr-2"></i>Informasi Lengkap Cabang Pertashop ({{ $shops->count() }} Outlet)
      </h2>
    </div>
  </div>
  <div class="table-responsive">
    <table class="table table-hover mb-0" style="font-size: 12.5px;">
      <thead class="bg-light">
        <tr>
          <th>Kode</th>
          <th>Nama Pertashop</th>
          <th>Perusahaan / Badan Usaha</th>
          <th>No. Ship To</th>
          <th>No. Sold To</th>
          <th>Alamat</th>
          <th>Koordinat &amp; Google Maps</th>
        </tr>
      </thead>
      <tbody>
        @foreach($shops as $shopItem)
        <tr>
          <td class="align-middle"><span class="badge badge-light border font-weight-bold">{{ $shopItem->kode }}</span></td>
          <td class="align-middle font-weight-bold text-dark">{{ $shopItem->nama }}</td>
          <td class="align-middle">{{ $shopItem->company_name }}</td>
          <td class="align-middle font-weight-bold">{{ $shopItem->ship_to_number ?: '-' }}</td>
          <td class="align-middle font-weight-bold">{{ $shopItem->sold_to_number ?: '-' }}</td>
          <td class="align-middle text-muted" style="max-width: 240px;">{{ $shopItem->alamat ?: '-' }}</td>
          <td class="align-middle text-nowrap">
            @if($shopItem->latitude !== null && $shopItem->longitude !== null)
              <div class="small text-muted">{{ number_format($shopItem->latitude, 5) }}, {{ number_format($shopItem->longitude, 5) }}</div>
              <a href="{{ $shopItem->google_maps_url }}" target="_blank" rel="noopener" class="btn btn-xs btn-outline-primary font-weight-bold mt-1">
                <i class="fas fa-directions mr-1"></i> Arah Google Maps
              </a>
            @else
              <span class="text-muted small">Belum diatur</span>
            @endif
          </td>
        </tr>
        @endforeach
      </tbody>
    </table>
  </div>
</div>
@endif

@if(Auth::user()?->role === 'investor')
  @include('partials.investor_backdate_viewer', ['shops' => $shops ?? collect()])
@endif

@endsection

@push('scripts')
<script>
  const dashboardData = @json($initial_dashboard);
  const shopColorsByName = @json($shopColorsByName);
  const summaries = dashboardData.summaries || [];

  Chart.defaults.font.family = 'Inter, sans-serif';
  Chart.defaults.color = '#64748b';

  // ─── 1. Grafik Penjualan Line Chart ──────────────────────────────────────
  const salesLabels = dashboardData.sales.labels;
  const salesDatasets = dashboardData.sales.datasets.map(ds => {
      const color = shopColorsByName[ds.label] || ds.backgroundColor;
      return {
          label: ds.label,
          borderColor: color,
          backgroundColor: color + '15',
          data: ds.data,
          tension: 0.35,
          pointRadius: 2,
          pointHoverRadius: 5,
          borderWidth: 2.5,
          fill: true,
      };
  });

  const salesCtx = document.getElementById('salesChart');
  if (salesCtx) {
    new Chart(salesCtx, {
      type: 'line',
      data: {
        labels: salesLabels,
        datasets: salesDatasets
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: { 
          legend: { 
            position: 'top', 
            align: 'start', 
            labels: { 
              boxWidth: 8, 
              boxHeight: 8, 
              usePointStyle: true, 
              font: { size: 11.5, weight: '600' } 
            } 
          } 
        },
        scales: {
          y: { 
            grid: { color: '#f1f5f9' }, 
            ticks: { font: { size: 10.5 } } 
          },
          x: { 
            grid: { display: false }, 
            ticks: { font: { size: 10.5 } } 
          }
        }
      }
    });
  }

  // ─── 2. Donut charts ─────────────────────────────────────────────────────
  function makeDonut(canvasId, legendId, labels, values, bgColors, formatFn){
    const canvas = document.getElementById(canvasId);
    const legend = document.getElementById(legendId);
    if (!canvas) return;

    if (values.every(v => v === 0)) {
      canvas.style.display = 'none';
      if (legend) legend.innerHTML = '<div class="text-muted small py-3">Data belum tersedia</div>';
      return;
    }

    const positiveValues = values.map(v => Math.max(0, Number(v) || 0));
    const hasPositive = positiveValues.some(v => v > 0);
    const hasNegative = values.some(v => Number(v) < 0);

    if (!hasPositive) {
      new Chart(canvas, {
        type: 'doughnut',
        data: {
          labels: [hasNegative ? 'Rugi / Laba Minus' : 'Belum Ada Data'],
          datasets: [{ data: [1], backgroundColor: [hasNegative ? '#fecaca' : '#e2e8f0'], borderWidth: 0 }]
        },
        options: {
          cutout: '70%',
          plugins: {
            legend: { display: false },
            tooltip: {
              callbacks: {
                label: () => hasNegative ? 'Total laba kotor masih minus' : 'Belum ada transaksi bulan ini'
              }
            }
          },
          responsive: true,
          maintainAspectRatio: false
        }
      });
    } else {
      new Chart(canvas, {
        type: 'doughnut',
        data: {
          labels: labels,
          datasets: [{ data: positiveValues, backgroundColor: bgColors, borderWidth: 2, borderColor: '#fff' }]
        },
        options: {
          cutout: '70%',
          plugins: {
            legend: { display: false },
            tooltip: {
              enabled: true,
              callbacks: {
                label: function(ctx) {
                  const raw = Number(values[ctx.dataIndex] || 0);
                  const formatted = new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(raw);
                  return ' ' + ctx.label + ': ' + formatted;
                }
              }
            }
          },
          responsive: true,
          maintainAspectRatio: false
        }
      });
    }

    if (legend) {
      legend.innerHTML = labels.map((name, i) => {
        const val = Number(values[i] || 0);
        const textClass = val < 0 ? 'text-danger font-weight-bold' : '';
        return `
          <span class="d-inline-flex align-items-center mr-2 mb-1 ${textClass}" style="font-size: 11px;">
            <span style="width: 7px; height: 7px; border-radius: 50%; background: ${val < 0 ? '#dc2626' : bgColors[i]}; margin-right: 4px;"></span>
            ${name} (${formatFn(val)})
          </span>
        `;
      }).join('');
    }
  }

  const omzetLabels = [];
  const omzetValues = [];
  const labaValues = [];
  const chartColors = [];

  Object.values(summaries).forEach(s => {
      const name = s.shop ? s.shop.nama : '-';
      omzetLabels.push(name);
      omzetValues.push(s.omzet || 0);
      labaValues.push(s.laba_kotor || 0);
      chartColors.push(shopColorsByName[name] || '#059669');
  });

  const rpFormatter = (v) => formatRupiahShort(v);

  makeDonut('omzetChart', 'omzetLegend', omzetLabels, omzetValues, chartColors, rpFormatter);
  makeDonut('labaChart', 'labaLegend', omzetLabels, labaValues, chartColors, rpFormatter);
</script>
@endpush
