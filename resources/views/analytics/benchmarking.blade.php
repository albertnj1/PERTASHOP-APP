@extends('layouts.master')
@section('title', 'Leaderboard & Komparasi Cabang')

@section('content')
<div class="d-flex align-items-center justify-content-between mb-4 flex-wrap" style="gap: 12px;">
  <div>
    <h1 class="page-title mb-1">Leaderboard &amp; Komparasi Performa Cabang</h1>
    <p class="text-muted mb-0" style="font-size: 13px;">Peringkat penjualan liter, efisiensi losses, kepatuhan absensi, dan net margin per liter antar cabang Pertashop</p>
  </div>
  <div>
    <form method="GET" action="{{ route('analytics.benchmarking') }}" class="d-flex align-items-center flex-wrap" style="gap: 8px;">
      <input type="month" name="bulan" value="{{ $selectedMonth }}" class="form-control form-control-sm" style="border-radius: 8px;" onchange="this.form.submit()">
      <select name="sort" class="form-control form-control-sm font-weight-bold" style="border-radius: 8px;" onchange="this.form.submit()">
        <option value="liter" {{ ($sortBy ?? 'liter') === 'liter' ? 'selected' : '' }}>Urutkan: Liter Tertinggi</option>
        <option value="losses" {{ ($sortBy ?? 'liter') === 'losses' ? 'selected' : '' }}>Urutkan: Losses Terendah</option>
        <option value="attendance" {{ ($sortBy ?? 'liter') === 'attendance' ? 'selected' : '' }}>Urutkan: Kepatuhan Absen</option>
      </select>
      <button type="submit" class="btn btn-sm btn-primary font-weight-bold" style="border-radius: 8px;"><i class="fa fa-filter mr-1"></i> Filter</button>
    </form>
  </div>
</div>

<div class="card shadow-sm border-0 mb-4" style="border-radius: 14px; overflow: hidden;">
  <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center flex-wrap" style="gap: 8px;">
    <h6 class="m-0 font-weight-bold text-dark">
      <i class="fas fa-trophy text-warning mr-2"></i>Peringkat Kinerja Cabang &mdash; {{ \Carbon\Carbon::parse($selectedMonth . '-01')->translatedFormat('F Y') }}
    </h6>
    <span class="badge badge-light border px-2 py-1" style="font-size: 11.5px;">{{ $benchmarks->count() }} Cabang</span>
  </div>
  <div class="card-body p-0">
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0" style="font-size: 13px;">
        <thead class="thead-light">
          <tr>
            <th>Peringkat</th>
            <th>Cabang</th>
            <th class="text-right">Total Liter</th>
            <th class="text-right">Rata-rata / Hari</th>
            <th class="text-right">Losses / Gain (L)</th>
            <th class="text-right">Losses (%)</th>
            <th class="text-center">Kepatuhan Absen</th>
            <th class="text-right">Net Margin / L</th>
            <th class="text-right">Net Profit</th>
          </tr>
        </thead>
        <tbody>
          @forelse($benchmarks as $index => $bm)
            <tr>
              <td>
                @if($index === 0)
                  <span class="badge px-2 py-1 font-weight-bold" style="background: #fef08a; color: #854d0e; border-radius: 9999px;"><i class="fas fa-trophy mr-1"></i>#1</span>
                @elseif($index === 1)
                  <span class="badge px-2 py-1 font-weight-bold" style="background: #e2e8f0; color: #334155; border-radius: 9999px;">#2</span>
                @elseif($index === 2)
                  <span class="badge px-2 py-1 font-weight-bold" style="background: #fed7aa; color: #9a3412; border-radius: 9999px;">#3</span>
                @else
                  <span class="text-muted font-weight-bold">#{{ $index + 1 }}</span>
                @endif
              </td>
              <td>
                <strong>{{ $bm['nama'] }}</strong>
                <div class="text-muted" style="font-size: 11px;">{{ $bm['kode'] }} &bull; {{ $bm['total_reports'] }} laporan</div>
              </td>
              <td class="text-right font-weight-bold">{{ formatNumber($bm['total_volume']) }} L</td>
              <td class="text-right">{{ formatNumber($bm['avg_daily_volume']) }} L/hari</td>
              <td class="text-right font-weight-bold {{ $bm['total_losses'] < 0 ? 'text-danger' : 'text-success' }}">
                {{ formatNumber($bm['total_losses']) }} L
              </td>
              <td class="text-right {{ $bm['losses_pct'] < 0 ? 'text-danger' : 'text-success' }}">
                {{ formatNumber($bm['losses_pct']) }}%
              </td>
              <td class="text-center">
                @if($bm['total_hadir'] > 0)
                  <span class="badge {{ $bm['attendance_compliance_pct'] >= 90 ? 'badge-success' : ($bm['attendance_compliance_pct'] >= 75 ? 'badge-warning text-dark' : 'badge-danger') }}" style="border-radius: 9999px; font-size: 11.5px;">
                    {{ formatNumber($bm['attendance_compliance_pct']) }}%
                  </span>
                  <div class="text-muted" style="font-size: 10.5px;">{{ $bm['on_time_count'] }}/{{ $bm['total_hadir'] }} tepat waktu</div>
                @else
                  <span class="text-muted">-</span>
                @endif
              </td>
              <td class="text-right">Rp {{ number_format($bm['profit_per_liter'], 0, ',', '.') }}/L</td>
              <td class="text-right font-weight-bold {{ $bm['total_profit'] >= 0 ? 'text-success' : 'text-danger' }}">
                Rp {{ number_format($bm['total_profit'], 0, ',', '.') }}
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="9" class="text-center text-muted py-4">Belum ada data cabang untuk periode ini.</td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>
</div>
@endsection
