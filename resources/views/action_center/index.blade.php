@extends('layouts.master')
@section('title', 'Pusat Tindakan')

@section('content')
<div class="d-flex align-items-center justify-content-between mb-4">
  <div>
    <h1 class="page-title mb-1">Pusat Tindakan</h1>
    <p class="text-muted mb-0" style="font-size: 13px;">Daftar permohonan dan laporan yang memerlukan verifikasi admin</p>
  </div>
  <div>
    <span class="status-pill" style="font-size: 12px; padding: 6px 14px; background: #fef3c7; color: #b45309;">
      {{ $totalActionItems }} Item Perlu Tindakan
    </span>
  </div>
</div>

@if(session('success'))
  <div class="alert alert-success alert-dismissible fade show mb-4" style="border-radius: 10px; border: none; background: #dcfce7; color: #15803d;">
    {{ session('success') }}
    <button type="button" class="close" data-dismiss="alert"><span>&times;</span></button>
  </div>
@endif

@if($errors->any())
  <div class="alert alert-danger alert-dismissible fade show mb-4" style="border-radius: 10px; border: none; background: #fee2e2; color: #b91c1c;">
    @foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach
    <button type="button" class="close" data-dismiss="alert"><span>&times;</span></button>
  </div>
@endif

{{-- Filter Toko untuk Super Admin --}}
@if(Auth::user()->role === 'super-admin')
<div class="panel mb-4" style="padding: 12px 18px;">
  <form method="GET" action="{{ route('action-center.index') }}" class="d-flex align-items-center gap-2">
    <label class="text-muted mb-0 mr-2" style="font-size: 13px; font-weight: 600;">Filter Toko:</label>
    <select name="shop_id" class="form-control form-control-sm" style="width: auto; border-radius: 8px;" onchange="this.form.submit()">
      <option value="">Semua Toko</option>
      @foreach($shops as $shop)
        <option value="{{ $shop->id }}" {{ request('shop_id') == $shop->id ? 'selected' : '' }}>{{ $shop->nama }}</option>
      @endforeach
    </select>
  </form>
</div>
@endif

<div class="row cols-1-1">
  {{-- 1. Pengajuan Tukar Shift Pending --}}
  <div class="panel mb-0">
    <div class="panel-head">
      <div class="panel-title">Persetujuan Tukar Shift ({{ $pendingSwaps->count() }})</div>
    </div>
    <div class="table-responsive">
      <table class="table table-hover mb-0">
        <thead>
          <tr style="background: var(--page-bg);">
            <th style="font-size: 11px; text-transform: uppercase; color: var(--muted);">Toko</th>
            <th style="font-size: 11px; text-transform: uppercase; color: var(--muted);">Operator</th>
            <th style="font-size: 11px; text-transform: uppercase; color: var(--muted);">Pengganti</th>
            <th style="font-size: 11px; text-transform: uppercase; color: var(--muted);">Alasan</th>
            <th class="text-center" style="font-size: 11px; text-transform: uppercase; color: var(--muted);">Aksi</th>
          </tr>
        </thead>
        <tbody>
          @forelse($pendingSwaps as $swap)
          <tr>
            <td style="font-size: 13px;"><span class="status-pill" style="background:#e2e8f0; color:#475569;">{{ $swap->shiftSchedule?->shop?->nama }}</span></td>
            <td style="font-size: 13px; font-weight: 600;">{{ $swap->operatorAsal?->user?->name ?? '-' }}</td>
            <td style="font-size: 13px; color: var(--blue);">{{ $swap->operatorPengganti?->user?->name ?? '-' }}</td>
            <td style="font-size: 13px;">
              <span class="status-pill" style="background:#e0f2fe; color:#0369a1;">{{ ucfirst($swap->alasan) }}</span>
              @if($swap->keterangan)<div class="text-muted" style="font-size: 11px; margin-top:2px;">{{ $swap->keterangan }}</div>@endif
            </td>
            <td class="text-center">
              <form action="{{ route('shift-swaps.approve', $swap->id) }}" method="POST" class="d-inline">
                @csrf
                <button type="submit" class="btn btn-sm btn-success" style="border-radius: 6px; font-size: 11px; padding: 3px 8px;">Setujui</button>
              </form>
              <form action="{{ route('shift-swaps.reject', $swap->id) }}" method="POST" class="d-inline ml-1">
                @csrf
                <button type="submit" class="btn btn-sm btn-outline-danger" style="border-radius: 6px; font-size: 11px; padding: 3px 8px;">Tolak</button>
              </form>
            </td>
          </tr>
          @empty
          <tr>
            <td colspan="5" class="text-center text-muted py-3" style="font-size: 13px;">Tidak ada pengajuan tukar shift pending.</td>
          </tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>

  {{-- 2. Pengajuan Kasbon Pending --}}
  <div class="panel mb-0">
    <div class="panel-head">
      <div class="panel-title">Approval Kasbon ({{ $pendingLoans->count() }})</div>
    </div>
    <div class="table-responsive">
      <table class="table table-hover mb-0">
        <thead>
          <tr style="background: var(--page-bg);">
            <th style="font-size: 11px; text-transform: uppercase; color: var(--muted);">Operator &amp; Toko</th>
            <th style="font-size: 11px; text-transform: uppercase; color: var(--muted);">Tanggal</th>
            <th style="font-size: 11px; text-transform: uppercase; color: var(--muted);">Nominal</th>
            <th class="text-center" style="font-size: 11px; text-transform: uppercase; color: var(--muted);">Aksi</th>
          </tr>
        </thead>
        <tbody>
          @forelse($pendingLoans as $loan)
          <tr>
            <td style="font-size: 13px;">
              <div style="font-weight: 600;">{{ $loan->operator?->user?->name ?? '-' }}</div>
              <div style="font-size: 11px; color: var(--muted);">{{ $loan->operator?->shop?->nama }}</div>
            </td>
            <td style="font-size: 13px;">{{ $loan->tanggal?->format('d/m/Y') }}</td>
            <td style="font-size: 13px; font-weight: 700; color: var(--red);">Rp {{ number_format($loan->jumlah, 0, ',', '.') }}</td>
            <td class="text-center">
              <form action="{{ route('employee-loans.approve', $loan->id) }}" method="POST" class="d-inline">
                @csrf
                <button type="submit" class="btn btn-sm btn-success" style="border-radius: 6px; font-size: 11px; padding: 3px 8px;">Setujui</button>
              </form>
              <form action="{{ route('employee-loans.reject', $loan->id) }}" method="POST" class="d-inline ml-1">
                @csrf
                <button type="submit" class="btn btn-sm btn-outline-danger" style="border-radius: 6px; font-size: 11px; padding: 3px 8px;">Tolak</button>
              </form>
            </td>
          </tr>
          @empty
          <tr>
            <td colspan="4" class="text-center text-muted py-3" style="font-size: 13px;">Tidak ada pengajuan kasbon pending.</td>
          </tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>
</div>

<div class="row cols-1-1 mt-4">
  {{-- 3. Selisih Setoran Kurang & Klarifikasi Kasir --}}
  <div class="panel mb-0">
    <div class="panel-head">
      <div class="panel-title">Selisih Setoran Kurang Bulan Ini ({{ $shortfallReports->count() }})</div>
    </div>
    <div class="table-responsive">
      <table class="table table-hover mb-0">
        <thead>
          <tr style="background: var(--page-bg);">
            <th style="font-size: 11px; text-transform: uppercase; color: var(--muted);">Tanggal &amp; Operator</th>
            <th style="font-size: 11px; text-transform: uppercase; color: var(--muted);">Kurang Setor</th>
            <th style="font-size: 11px; text-transform: uppercase; color: var(--muted);">Klarifikasi Kasir</th>
            <th class="text-center" style="font-size: 11px; text-transform: uppercase; color: var(--muted);">Aksi</th>
          </tr>
        </thead>
        <tbody>
          @forelse($shortfallReports as $report)
          <tr>
            <td style="font-size: 13px;">
              <div style="font-weight: 600;">{{ $report->created_at?->format('d/m/Y') ?? '-' }}</div>
              <div style="font-size: 11px; color: var(--muted);">{{ $report->operator?->user?->name }} ({{ $report->shop?->nama }})</div>
            </td>
            <td style="font-size: 13px; font-weight: 700; color: var(--red);">
              - Rp {{ number_format(abs($report->selisih_setoran), 0, ',', '.') }}
            </td>
            <td style="font-size: 13px;">
              @if($report->klarifikasi_selisih)
                <span style="font-size: 12px; color: var(--ink); font-style: italic;">"{{ $report->klarifikasi_selisih }}"</span>
              @else
                <span class="status-pill" style="background:#fef3c7; color:#b45309;">Belum ada klarifikasi</span>
              @endif
            </td>
            <td class="text-center">
              <a href="{{ route('daily-reports.show', $report->id) }}" class="panel-link" style="font-size: 12px;">Review</a>
            </td>
          </tr>
          @empty
          <tr>
            <td colspan="4" class="text-center text-muted py-3" style="font-size: 13px;">Tidak ada selisih setoran kurang bulan ini.</td>
          </tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>

  {{-- 4. Laporan Harian Belum Diverifikasi --}}
  <div class="panel mb-0">
    <div class="panel-head">
      <div class="panel-title">Laporan Belum Diverifikasi ({{ $unverifiedReports->count() }})</div>
    </div>
    <div class="table-responsive">
      <table class="table table-hover mb-0">
        <thead>
          <tr style="background: var(--page-bg);">
            <th style="font-size: 11px; text-transform: uppercase; color: var(--muted);">Tanggal</th>
            <th style="font-size: 11px; text-transform: uppercase; color: var(--muted);">Toko</th>
            <th style="font-size: 11px; text-transform: uppercase; color: var(--muted);">Operator</th>
            <th style="font-size: 11px; text-transform: uppercase; color: var(--muted);">Disetorkan</th>
            <th class="text-center" style="font-size: 11px; text-transform: uppercase; color: var(--muted);">Aksi</th>
          </tr>
        </thead>
        <tbody>
          @forelse($unverifiedReports as $report)
          <tr>
            <td style="font-size: 13px;">{{ $report->created_at?->format('d/m/Y') ?? '-' }}</td>
            <td style="font-size: 13px;"><span class="status-pill" style="background:#e2e8f0; color:#475569;">{{ $report->shop?->nama }}</span></td>
            <td style="font-size: 13px;">{{ $report->operator?->user?->name ?? '-' }}</td>
            <td style="font-size: 13px; font-weight: 600;">Rp {{ number_format($report->disetorkan, 0, ',', '.') }}</td>
            <td class="text-center">
              <a href="{{ route('daily-reports.show', $report->id) }}" class="btn btn-sm btn-primary" style="border-radius: 6px; font-size: 11px; padding: 3px 8px;">Verifikasi</a>
            </td>
          </tr>
          @empty
          <tr>
            <td colspan="5" class="text-center text-muted py-3" style="font-size: 13px;">Semua laporan harian telah diverifikasi.</td>
          </tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>

  @if(isset($rainEditRequests) && $rainEditRequests->count() > 0)
  {{-- 4b. Permintaan Edit Stik Akhir (Susulan Hujan) --}}
  <div class="panel mt-3 mb-0">
    <div class="panel-head">
      <div class="panel-title"><i class="fas fa-cloud-sun text-warning mr-1"></i> Permintaan Edit Stik Akhir - Hujan ({{ $rainEditRequests->count() }})</div>
    </div>
    <div class="table-responsive">
      <table class="table table-hover mb-0">
        <thead>
          <tr style="background: var(--page-bg);">
            <th style="font-size: 11px; text-transform: uppercase; color: var(--muted);">Tanggal Laporan</th>
            <th style="font-size: 11px; text-transform: uppercase; color: var(--muted);">Outlet</th>
            <th style="font-size: 11px; text-transform: uppercase; color: var(--muted);">Operator</th>
            <th style="font-size: 11px; text-transform: uppercase; color: var(--muted);">Catatan</th>
            <th class="text-center" style="font-size: 11px; text-transform: uppercase; color: var(--muted);">Aksi</th>
          </tr>
        </thead>
        <tbody>
          @foreach($rainEditRequests as $req)
          <tr>
            <td style="font-size: 13px;">{{ $req->report_date ? $req->report_date->format('d/m/Y') : $req->created_at->format('d/m/Y') }}</td>
            <td style="font-size: 13px;"><span class="status-pill" style="background:#e2e8f0; color:#475569;">{{ $req->shop?->nama }}</span></td>
            <td style="font-size: 13px;">{{ $req->operator?->user?->name ?? '-' }}</td>
            <td style="font-size: 12.5px; color: #475569;">{{ $req->rain_edit_request_note ?: '-' }}</td>
            <td class="text-center">
              <a href="{{ route('daily-reports.edit', $req->id) }}" class="btn btn-sm btn-warning font-weight-bold" style="border-radius: 6px; font-size: 11px; padding: 4px 10px;">
                <i class="fas fa-edit mr-1"></i> Input Stik Akhir
              </a>
            </td>
          </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  </div>
  @endif
</div>

{{-- Panel Log Aktivitas Sistem (Read-Only, Real-Time Polling Ringan) --}}
@php
  $currentYear = now()->year;
  $monthOptions = [
    1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
    5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
    9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
  ];
@endphp

@push('style')
<style>
  .activity-log-panel {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
    padding: 20px;
    margin-top: 24px;
  }
  .activity-log-header {
    display: flex;
    flex-wrap: wrap;
    align-items: flex-start;
    justify-content: space-between;
    gap: 12px;
    margin-bottom: 16px;
  }
  .activity-log-title {
    font-size: 16px;
    font-weight: 700;
    color: #0f172a;
    margin: 0 0 4px 0;
  }
  .activity-log-subtitle {
    font-size: 13px;
    color: #475569;
    margin: 0;
  }
  .activity-live-controls {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 8px;
  }
  .activity-live-badge {
    display: inline-flex;
    align-items: center;
    min-height: 32px;
    padding: 4px 12px;
    border-radius: 6px;
    font-size: 12px;
    font-weight: 600;
    font-variant-numeric: tabular-nums;
    background: #dcfce7;
    color: #15803d;
  }
  .activity-live-badge.is-paused {
    background: #f1f5f9;
    color: #475569;
  }
  .activity-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-height: 44px;
    padding: 8px 14px;
    border-radius: 8px;
    border: 1px solid #cbd5e1;
    background: #ffffff;
    color: #0f172a;
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
    transition: background-color 150ms ease, border-color 150ms ease, color 150ms ease;
  }
  .activity-btn:hover {
    background: #f8fafc;
    border-color: #94a3b8;
  }
  .activity-btn:focus-visible,
  .activity-tab-btn:focus-visible,
  .activity-month-card:focus-visible,
  .activity-control:focus-visible {
    outline: 2px solid #047857;
    outline-offset: 2px;
  }
  .activity-toolbar {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    padding: 12px 14px;
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    border-radius: 8px;
    margin-bottom: 16px;
  }
  .activity-tablist {
    display: inline-flex;
    flex-wrap: wrap;
    gap: 6px;
  }
  .activity-tab-btn {
    min-height: 44px;
    padding: 8px 16px;
    border-radius: 8px;
    border: 1px solid #cbd5e1;
    background: #ffffff;
    color: #0f172a;
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
    transition: background-color 150ms ease, border-color 150ms ease, color 150ms ease;
  }
  .activity-tab-btn[aria-selected="true"] {
    background: #047857;
    border-color: #047857;
    color: #ffffff;
  }
  .activity-filters {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 10px;
  }
  .activity-filter-group {
    display: flex;
    align-items: center;
    gap: 6px;
  }
  .activity-filter-label {
    font-size: 12px;
    font-weight: 600;
    color: #475569;
    margin: 0;
  }
  .activity-control {
    min-height: 44px;
    padding: 6px 10px;
    border-radius: 6px;
    border: 1px solid #cbd5e1;
    background: #ffffff;
    color: #0f172a;
    font-size: 13px;
    font-variant-numeric: tabular-nums;
  }
  .activity-year-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(96px, 1fr));
    gap: 8px;
    margin-bottom: 16px;
  }
  .activity-month-card {
    display: flex;
    flex-direction: column;
    align-items: flex-start;
    justify-content: center;
    min-height: 54px;
    padding: 8px 12px;
    border-radius: 8px;
    border: 1px solid #e2e8f0;
    background: #ffffff;
    text-align: left;
    cursor: pointer;
    transition: border-color 150ms ease, background-color 150ms ease;
  }
  .activity-month-card:hover {
    border-color: #047857;
    background: #f0fdf4;
  }
  .activity-month-name {
    font-size: 12px;
    font-weight: 600;
    color: #475569;
  }
  .activity-month-total {
    font-size: 16px;
    font-weight: 700;
    color: #0f172a;
    font-variant-numeric: tabular-nums;
  }
  .activity-meta-bar {
    display: flex;
    flex-wrap: wrap;
    justify-content: space-between;
    align-items: center;
    gap: 8px;
    font-size: 12px;
    color: #475569;
    margin-bottom: 10px;
    font-variant-numeric: tabular-nums;
  }
  .activity-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 13px;
    color: #0f172a;
  }
  .activity-table th {
    background: #f8fafc;
    color: #475569;
    font-size: 12px;
    font-weight: 700;
    padding: 10px 12px;
    border-bottom: 1px solid #e2e8f0;
    white-space: nowrap;
  }
  .activity-table td {
    padding: 10px 12px;
    border-bottom: 1px solid #f1f5f9;
    vertical-align: top;
  }
  .activity-time {
    font-variant-numeric: tabular-nums;
    white-space: nowrap;
    color: #0f172a;
    font-weight: 600;
  }
  .activity-subtext {
    display: block;
    font-size: 12px;
    color: #475569;
    margin-top: 2px;
  }
  .activity-action-badge {
    display: inline-block;
    padding: 4px 10px;
    border-radius: 6px;
    font-size: 12px;
    font-weight: 600;
    white-space: nowrap;
  }
  .tone-create { background: #dcfce7; color: #15803d; }
  .tone-update { background: #fef3c7; color: #b45309; }
  .tone-delete { background: #fee2e2; color: #b91c1c; }
  .tone-auth   { background: #e0f2fe; color: #0369a1; }
  .tone-neutral { background: #f1f5f9; color: #475569; }
  @media (prefers-reduced-motion: reduce) {
    .activity-btn, .activity-tab-btn, .activity-month-card {
      transition: none;
    }
  }
</style>
@endpush

<section class="activity-log-panel" id="activityLogSection" aria-labelledby="activityLogHeading">
  <div class="activity-log-header">
    <div>
      <h2 class="activity-log-title" id="activityLogHeading">Log Aktivitas Sistem</h2>
      <p class="activity-log-subtitle">Catatan kronologis baca-saja untuk seluruh aktivitas akun dan operasional Pertashop.</p>
    </div>
    <div class="activity-live-controls">
      <span class="activity-live-badge" id="activityLiveBadge">Pemantauan Aktif (8 dtk)</span>
      <button type="button" class="activity-btn" id="activityToggleLiveBtn" aria-pressed="false">Jeda Pemantauan</button>
      <button type="button" class="activity-btn" id="activityRefreshBtn">Muat Ulang</button>
    </div>
  </div>

  <div class="activity-toolbar">
    <div class="activity-tablist" role="tablist" aria-label="Periode Log Aktivitas">
      <button type="button" role="tab" class="activity-tab-btn" data-period="day" aria-selected="true">Per Hari</button>
      <button type="button" role="tab" class="activity-tab-btn" data-period="month" aria-selected="false">Per Bulan</button>
      <button type="button" role="tab" class="activity-tab-btn" data-period="year" aria-selected="false">Per Tahun</button>
    </div>

    <div class="activity-filters">
      <div class="activity-filter-group" id="activityFilterDay">
        <label for="activityDateInput" class="activity-filter-label">Tanggal</label>
        <input type="date" id="activityDateInput" class="activity-control" value="{{ $initialActivityLogs['filters']['date'] ?? now()->toDateString() }}">
      </div>

      <div class="activity-filter-group d-none" id="activityFilterMonth">
        <label for="activityMonthSelect" class="activity-filter-label">Bulan</label>
        <select id="activityMonthSelect" class="activity-control">
          @foreach($monthOptions as $mNum => $mName)
            <option value="{{ $mNum }}" {{ ($initialActivityLogs['filters']['month'] ?? now()->month) == $mNum ? 'selected' : '' }}>{{ $mName }}</option>
          @endforeach
        </select>
      </div>

      <div class="activity-filter-group d-none" id="activityFilterYear">
        <label for="activityYearSelect" class="activity-filter-label">Tahun</label>
        <select id="activityYearSelect" class="activity-control">
          @for($y = $currentYear + 1; $y >= $currentYear - 4; $y--)
            <option value="{{ $y }}" {{ ($initialActivityLogs['filters']['year'] ?? $currentYear) == $y ? 'selected' : '' }}>{{ $y }}</option>
          @endfor
        </select>
      </div>

      <div class="activity-filter-group">
        <label for="activityActionSelect" class="activity-filter-label">Jenis</label>
        <select id="activityActionSelect" class="activity-control">
          <option value="ALL">Semua Aktivitas</option>
          <option value="LOGIN">Login</option>
          <option value="LOGOUT">Logout</option>
          <option value="CREATE">Tambah Data</option>
          <option value="UPDATE">Ubah Data</option>
          <option value="DELETE">Hapus Data</option>
        </select>
      </div>
    </div>
  </div>

  <div class="activity-year-grid d-none" id="activityYearBreakdown" aria-label="Ringkasan Aktivitas per Bulan"></div>

  <div class="activity-meta-bar">
    <span id="activityTotalInfo">Menampilkan {{ count($initialActivityLogs['items']) }} dari {{ $initialActivityLogs['total_count'] }} aktivitas</span>
    <span id="activityUpdatedInfo">Pembaruan server: {{ $initialActivityLogs['server_time'] }}</span>
  </div>

  <div class="table-responsive">
    <table class="activity-table">
      <thead>
        <tr>
          <th>Waktu</th>
          <th>Pengguna</th>
          <th>Cabang</th>
          <th>Aktivitas</th>
          <th>Modul</th>
          <th>Keterangan</th>
        </tr>
      </thead>
      <tbody id="activityTableBody">
        @forelse($initialActivityLogs['items'] as $item)
          @php
            $toneClass = 'tone-' . ($item['action_tone'] ?? 'neutral');
          @endphp
          <tr>
            <td class="activity-time">
              {{ $item['time_label'] }}
              <span class="activity-subtext">{{ $item['date_label'] }}</span>
            </td>
            <td>
              <strong>{{ $item['user_name'] }}</strong>
              <span class="activity-subtext">{{ $item['user_role'] }}</span>
            </td>
            <td>{{ $item['shop_name'] }}</td>
            <td><span class="activity-action-badge {{ $toneClass }}">{{ $item['action_label'] }}</span></td>
            <td>{{ $item['module_label'] }}</td>
            <td>
              {{ $item['description'] }}
              @if(!empty($item['ip_address']) && $item['ip_address'] !== '-')
                <span class="activity-subtext">IP: {{ $item['ip_address'] }}</span>
              @endif
            </td>
          </tr>
        @empty
          <tr>
            <td colspan="6" class="text-center py-4" style="color: #475569;">Belum ada catatan aktivitas pada periode ini.</td>
          </tr>
        @endforelse
      </tbody>
    </table>
  </div>
</section>

@push('scripts')
<script>
(function () {
  const endpointUrl = @json(route('action-center.activity-logs'));
  const activeShopId = @json($shopId);
  const initialState = @json($initialActivityLogs);

  const state = {
    period: initialState.period || 'day',
    date: initialState.filters?.date || '',
    month: String(initialState.filters?.month || ''),
    year: String(initialState.filters?.year || ''),
    action: initialState.filters?.action || 'ALL',
    knownLatestId: initialState.latest_id ?? 0,
    knownCount: initialState.total_count ?? 0,
    paused: false,
    fetching: false,
  };

  const tabButtons = document.querySelectorAll('.activity-tab-btn');
  const filterDay = document.getElementById('activityFilterDay');
  const filterMonth = document.getElementById('activityFilterMonth');
  const filterYear = document.getElementById('activityFilterYear');
  const dateInput = document.getElementById('activityDateInput');
  const monthSelect = document.getElementById('activityMonthSelect');
  const yearSelect = document.getElementById('activityYearSelect');
  const actionSelect = document.getElementById('activityActionSelect');
  const yearBreakdownEl = document.getElementById('activityYearBreakdown');
  const tableBodyEl = document.getElementById('activityTableBody');
  const totalInfoEl = document.getElementById('activityTotalInfo');
  const updatedInfoEl = document.getElementById('activityUpdatedInfo');
  const liveBadgeEl = document.getElementById('activityLiveBadge');
  const toggleLiveBtn = document.getElementById('activityToggleLiveBtn');
  const refreshBtn = document.getElementById('activityRefreshBtn');

  function escapeHtml(value) {
    return String(value ?? '')
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');
  }

  function syncFilterVisibility() {
    tabButtons.forEach((btn) => {
      const selected = btn.dataset.period === state.period;
      btn.setAttribute('aria-selected', selected ? 'true' : 'false');
    });

    filterDay.classList.toggle('d-none', state.period !== 'day');
    filterMonth.classList.toggle('d-none', state.period !== 'month');
    filterYear.classList.toggle('d-none', state.period === 'day');
    yearBreakdownEl.classList.toggle('d-none', state.period !== 'year');
  }

  function syncLiveBadge() {
    if (state.paused) {
      liveBadgeEl.textContent = 'Pemantauan Dijeda';
      liveBadgeEl.classList.add('is-paused');
      toggleLiveBtn.textContent = 'Lanjutkan Pemantauan';
      toggleLiveBtn.setAttribute('aria-pressed', 'true');
      return;
    }

    liveBadgeEl.textContent = 'Pemantauan Aktif (8 dtk)';
    liveBadgeEl.classList.remove('is-paused');
    toggleLiveBtn.textContent = 'Jeda Pemantauan';
    toggleLiveBtn.setAttribute('aria-pressed', 'false');
  }

  function renderRows(items) {
    if (!items || items.length === 0) {
      tableBodyEl.innerHTML = '<tr><td colspan="6" class="text-center py-4" style="color: #475569;">Belum ada catatan aktivitas pada periode ini.</td></tr>';
      return;
    }

    const html = items.map((item) => {
      const toneClass = 'tone-' + escapeHtml(item.action_tone || 'neutral');
      const ipBlock = item.ip_address && item.ip_address !== '-'
        ? `<span class="activity-subtext">IP: ${escapeHtml(item.ip_address)}</span>`
        : '';

      return `
        <tr>
          <td class="activity-time">
            ${escapeHtml(item.time_label)}
            <span class="activity-subtext">${escapeHtml(item.date_label)}</span>
          </td>
          <td>
            <strong>${escapeHtml(item.user_name)}</strong>
            <span class="activity-subtext">${escapeHtml(item.user_role)}</span>
          </td>
          <td>${escapeHtml(item.shop_name)}</td>
          <td><span class="activity-action-badge ${toneClass}">${escapeHtml(item.action_label)}</span></td>
          <td>${escapeHtml(item.module_label)}</td>
          <td>
            ${escapeHtml(item.description)}
            ${ipBlock}
          </td>
        </tr>
      `;
    }).join('');

    tableBodyEl.innerHTML = html;
  }

  function renderYearBreakdown(months) {
    if (state.period !== 'year' || !Array.isArray(months) || months.length === 0) {
      yearBreakdownEl.innerHTML = '';
      yearBreakdownEl.classList.add('d-none');
      return;
    }

    yearBreakdownEl.classList.remove('d-none');
    yearBreakdownEl.innerHTML = months.map((m) => `
      <button type="button" class="activity-month-card" data-jump-month="${escapeHtml(m.month)}">
        <span class="activity-month-name">${escapeHtml(m.label)} ${escapeHtml(state.year)}</span>
        <span class="activity-month-total">${escapeHtml(m.total)}</span>
      </button>
    `).join('');
  }

  async function fetchLogs(isPoll = false) {
    if (state.fetching) {
      return;
    }

    state.fetching = true;
    const params = new URLSearchParams({
      period: state.period,
      date: state.date,
      month: state.month,
      year: state.year,
      action: state.action,
    });

    if (activeShopId) {
      params.set('shop_id', String(activeShopId));
    }

    if (isPoll) {
      params.set('known_latest_id', String(state.knownLatestId));
      params.set('known_count', String(state.knownCount));
    }

    try {
      const response = await fetch(`${endpointUrl}?${params.toString()}`, {
        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
        credentials: 'same-origin',
      });

      if (!response.ok) {
        return;
      }

      const data = await response.json();
      updatedInfoEl.textContent = `Pembaruan server: ${data.server_time || '-'}`;

      if (data.unchanged) {
        return;
      }

      state.knownLatestId = data.latest_id ?? 0;
      state.knownCount = data.total_count ?? 0;

      const shownCount = Array.isArray(data.items) ? data.items.length : 0;
      totalInfoEl.textContent = `Menampilkan ${shownCount} dari ${state.knownCount} aktivitas`;

      renderYearBreakdown(data.monthly_breakdown || []);
      renderRows(data.items || []);
    } catch (error) {
      // Abaikan gangguan jaringan sementara agar polling berikutnya tetap berjalan
    } finally {
      state.fetching = false;
    }
  }

  tabButtons.forEach((btn) => {
    btn.addEventListener('click', () => {
      const nextPeriod = btn.dataset.period;
      if (!nextPeriod || nextPeriod === state.period) {
        return;
      }
      state.period = nextPeriod;
      syncFilterVisibility();
      fetchLogs(false);
    });
  });

  dateInput.addEventListener('change', () => {
    state.date = dateInput.value;
    fetchLogs(false);
  });

  monthSelect.addEventListener('change', () => {
    state.month = monthSelect.value;
    fetchLogs(false);
  });

  yearSelect.addEventListener('change', () => {
    state.year = yearSelect.value;
    fetchLogs(false);
  });

  actionSelect.addEventListener('change', () => {
    state.action = actionSelect.value;
    fetchLogs(false);
  });

  yearBreakdownEl.addEventListener('click', (event) => {
    const card = event.target.closest('[data-jump-month]');
    if (!card) {
      return;
    }
    state.month = card.getAttribute('data-jump-month') || state.month;
    monthSelect.value = state.month;
    state.period = 'month';
    syncFilterVisibility();
    fetchLogs(false);
  });

  toggleLiveBtn.addEventListener('click', () => {
    state.paused = !state.paused;
    syncLiveBadge();
    if (!state.paused) {
      fetchLogs(true);
    }
  });

  refreshBtn.addEventListener('click', () => {
    fetchLogs(false);
  });

  syncFilterVisibility();
  syncLiveBadge();

  setInterval(() => {
    if (!state.paused && document.visibilityState === 'visible') {
      fetchLogs(true);
    }
  }, 8000);
})();
</script>
@endpush
@endsection
