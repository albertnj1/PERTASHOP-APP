@extends('layouts.master')
@section('title', 'Ringkasan Finansial - Monitoring Investor')

@section('content')
<div class="d-flex align-items-center justify-content-between mb-4">
  <div>
    <h1 class="page-title mb-1">
      Ringkasan Finansial Investor
      <span class="badge badge-info" style="font-size: 12px; font-weight: 600;">Investor Business Viewer</span>
    </h1>
    <p class="text-muted mb-0" style="font-size: 13px;">
      Monitoring performa finansial, total omset, efisiensi payroll, dan keuntungan bersih bisnis Pertashop tanpa kerumitan rincian teknis operator.
    </p>
  </div>
</div>

{{-- 1. EXECUTIVE FILTER BAR --}}
<div class="panel mb-4 p-3" style="background: #ffffff; border-radius: 12px; border: 1px solid #e2e8f0;">
  <form action="{{ route('investor.dashboard') }}" method="GET" class="form-inline d-flex justify-content-between">
    <div class="d-flex align-items-center" style="gap: 15px;">
      <label for="inv_shop_id" style="font-size: 12px; font-weight: 700; color: #475569;"><i class="fas fa-map-marker-alt mr-1" aria-hidden="true"></i> FILTER OUTLET:</label>
      <select id="inv_shop_id" name="shop_id" class="form-control form-control-sm" style="border-radius: 8px; font-weight: 600;" onchange="this.form.submit()">
        <option value="all" {{ $selectedShopId === 'all' ? 'selected' : '' }}>Semua Outlet Pertashop (Konsolidasi)</option>
        @foreach($shops as $s)
          <option value="{{ $s->id }}" {{ $s->id == $selectedShopId ? 'selected' : '' }}>
            {{ $s->nama }} ({{ $s->kode }})
          </option>
        @endforeach
      </select>

      <label for="inv_year_month" style="font-size: 12px; font-weight: 700; color: #475569; margin-left: 10px;"><i class="fas fa-calendar-alt mr-1" aria-hidden="true"></i> PERIODE BULAN:</label>
      <input id="inv_year_month" type="month" name="year_month" class="form-control form-control-sm" value="{{ $selectedMonth }}" style="border-radius: 8px; font-weight: 600;" onchange="this.form.submit()">
    </div>

    <div>
      @if($isPeriodLocked)
        <span class="badge badge-dark" style="font-size: 12px; padding: 6px 12px;"><i class="fas fa-lock mr-1" aria-hidden="true"></i> Data Terkunci Total (LOCKED)</span>
      @else
        <span class="badge badge-success" style="font-size: 12px; padding: 6px 12px;"><i class="fas fa-check-circle mr-1" aria-hidden="true"></i> Periode Operasional Aktif</span>
      @endif
    </div>
  </form>
</div>

{{-- 2. 4 KEY FINANCIAL CARDS --}}
<div class="row mb-4">
  <div class="col-md-3 mb-3 mb-md-0">
    <div class="panel p-3" style="background: #ffffff; border-radius: 12px; border: 1px solid #e2e8f0;">
      <div style="font-size: 11px; text-transform: uppercase; color: #475569; font-weight: 700;">Total Penjualan Volume</div>
      <div style="font-size: 24px; font-weight: 800; color: #0f172a; margin-top: 4px; font-variant-numeric: tabular-nums;">
        {{ number_format($totalVolume, 2, ',', '.') }} L
      </div>
      <div style="font-size: 11.5px; color: #475569; margin-top: 2px;">
        Periode {{ \Carbon\Carbon::parse($selectedMonth . '-01')->format('M Y') }}
      </div>
    </div>
  </div>

  <div class="col-md-3 mb-3 mb-md-0">
    <div class="panel p-3" style="background: #ffffff; border-radius: 12px; border: 1px solid #e2e8f0;">
      <div style="font-size: 11px; text-transform: uppercase; color: #475569; font-weight: 700;">Total Omset (Revenue)</div>
      <div style="font-size: 24px; font-weight: 800; color: #047857; margin-top: 4px; font-variant-numeric: tabular-nums;">
        Rp {{ number_format($totalRevenue, 0, ',', '.') }}
      </div>
      <div style="font-size: 11.5px; color: #475569; margin-top: 2px;">
        Total Penerimaan Kotor
      </div>
    </div>
  </div>

  <div class="col-md-3 mb-3 mb-md-0">
    <div class="panel p-3" style="background: #ffffff; border-radius: 12px; border: 1px solid #e2e8f0;">
      <div style="font-size: 11px; text-transform: uppercase; color: #475569; font-weight: 700;">
        Gaji Berjalan ({{ !empty($allFinalPayroll) ? 'Final' : 'Real-Time' }})
      </div>
      <div style="font-size: 24px; font-weight: 800; color: #b45309; margin-top: 4px; font-variant-numeric: tabular-nums;">
        Rp {{ number_format($totalPayrollKotor ?? $totalPayrollTHP, 0, ',', '.') }}
      </div>
      <div style="font-size: 11.5px; color: #475569; margin-top: 2px;">
        THP Operator: Rp {{ number_format($totalPayrollTHP, 0, ',', '.') }}
      </div>
    </div>
  </div>

  <div class="col-md-3">
    <div class="panel p-3" style="background: #14261b; border-radius: 12px; border: 1px solid #14261b; color: #ffffff;">
      <div style="font-size: 11px; text-transform: uppercase; color: rgba(255,255,255,0.85); font-weight: 700;">Laba Berjalan Perusahaan</div>
      <div style="font-size: 24px; font-weight: 800; color: #ffffff; margin-top: 4px; font-variant-numeric: tabular-nums;">
        Rp {{ number_format($estNettProfit, 0, ',', '.') }}
      </div>
      <div style="font-size: 11.5px; color: rgba(255,255,255,0.85); margin-top: 2px;">
        Laba Kotor &minus; Biaya Ops &minus; Gaji Berjalan
      </div>
    </div>
  </div>
</div>

{{-- 3. KONSOLIDASI FINANSIAL OUTLET --}}
<div class="panel mb-4" style="background: #ffffff; border-radius: 12px; border: 1px solid #e2e8f0; overflow: hidden;">
  <div class="panel-head" style="background: #f8fafc; border-bottom: 1px solid #e2e8f0;">
    <h2 class="panel-title mb-0" style="font-size: 14px; font-weight: 800; color: #0f172a;">
      <i class="fas fa-chart-bar text-success mr-1" aria-hidden="true"></i> Performa Finansial Outlets (Periode {{ $selectedMonth }})
    </h2>
  </div>
  <div class="table-responsive">
    <table class="table table-hover mb-0">
      <thead>
        <tr style="background: #f1f5f9; font-size: 11px; text-transform: uppercase; color: #475569;">
          <th>Nama Outlet</th>
          <th class="text-right">Total Volume Penjualan</th>
          <th class="text-right">Total Omset Penjualan</th>
          <th class="text-right">Biaya Gaji Operator (THP)</th>
          <th class="text-right" style="color: #7c3aed;">Estimasi Laba Bersih</th>
          <th class="text-center">Status Audit</th>
        </tr>
      </thead>
      <tbody>
        @foreach($shops as $s)
        @php
          $evalMonthDate = \Carbon\Carbon::parse($selectedMonth . '-01');
          $shopReports = \App\Models\DailyReport::where('shop_id', $s->id)
              ->whereYear('created_at', (int)$evalMonthDate->format('Y'))
              ->whereMonth('created_at', (int)$evalMonthDate->format('m'))
              ->get();

          $vol = $shopReports->sum(fn($r) => (float) ($r->volume_penjualan ?? $r->volume_terjual ?? 0));
          $rev = $shopReports->sum(fn($r) => (float) ($r->rupiah_penjualan ?? $r->pendapatan_operator ?? 0));

          $evalDate = \Carbon\Carbon::parse($selectedMonth . '-01');
          $payroll = \App\Models\PayrollPeriod::with('details')
              ->where('shop_id', $s->id)
              ->where('tahun', (int)$evalDate->format('Y'))
              ->where('bulan', (int)$evalDate->format('m'))
              ->first();

          $pTHP = $payroll?->details->sum('thp') ?? 0;
          $margin = ($rev * 0.08) - $pTHP;
          $isShopLocked = \App\Models\PeriodLock::isLocked($s->id, $selectedMonth);
        @endphp
        <tr style="font-size: 12.5px;">
          <td style="font-weight: 700; color: #1e293b;">
            <i class="fas fa-store text-muted mr-1" aria-hidden="true"></i> {{ $s->nama }} ({{ $s->kode }})
          </td>
          <td class="text-right" style="font-weight: 600; color: #0f172a;">
            {{ number_format($vol, 2, ',', '.') }} L
          </td>
          <td class="text-right" style="font-weight: 700; color: #047857;">
            Rp {{ number_format($rev, 0, ',', '.') }}
          </td>
          <td class="text-right" style="color: #b45309;">
            Rp {{ number_format($pTHP, 0, ',', '.') }}
          </td>
          <td class="text-right" style="font-weight: 800; color: #14261b; background: #ecfdf5;">
            Rp {{ number_format(max(0, $margin), 0, ',', '.') }}
          </td>
          <td class="text-center">
            @if($isShopLocked)
              <span class="badge badge-dark" style="font-size: 10.5px;"><i class="fas fa-lock mr-1" aria-hidden="true"></i> LOCKED</span>
            @else
              <span class="badge badge-success" style="font-size: 10.5px;"><i class="fas fa-check-circle mr-1" aria-hidden="true"></i> ACTIVE</span>
            @endif
          </td>
        </tr>
        @endforeach
      </tbody>
    </table>
  </div>
</div>

@include('partials.investor_backdate_viewer', ['shops' => $shops])
@endsection
