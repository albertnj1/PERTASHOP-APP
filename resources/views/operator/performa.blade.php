@extends('layouts.master')
@section('title', 'Performa Saya')

@section('content')
<div class="d-flex align-items-center justify-content-between mb-4">
  <div>
    <h1 class="page-title mb-1">Performa &amp; Rekap Kerja Saya</h1>
    <p class="text-muted mb-0" style="font-size: 13px;">Statistik penjualan, setoran, dan jadwal shift operator</p>
  </div>
  <div>
    <form method="GET" action="{{ route('operator.performa') }}" class="d-flex align-items-center gap-2">
      <label class="text-muted mb-0 mr-2" style="font-size: 12px; font-weight: 600;">Bulan:</label>
      <input type="month" name="bulan" class="form-control form-control-sm" style="border-radius: 8px;" value="{{ $selectedMonth }}" onchange="this.form.submit()">
    </form>
  </div>
</div>

{{-- KARTU MOTIVASI: GAJI BERJALAN BULAN INI --}}
<div class="shadow-sm mb-4" style="border-radius: 16px; background: linear-gradient(135deg, #14261b 0%, #065f46 100%) !important; background-color: #14261b !important; color: #ffffff !important; overflow: hidden; border: 1px solid #065f46;">
  <div class="p-4" style="color: #ffffff;">
    <div class="d-flex flex-wrap align-items-start justify-content-between mb-3" style="gap: 12px;">
      <div>
        <div class="d-flex align-items-center mb-1" style="gap: 8px;">
          <span style="font-size: 11px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.08em; color: #a7f3d0;">
            <i class="fas fa-wallet mr-1"></i> Gaji Berjalan Bulan Ini
          </span>
          @if($runningSalary['is_final'])
            <span class="badge badge-light text-success font-weight-bold px-2 py-1" style="border-radius: 9999px; font-size: 10px;">
              <i class="fas fa-check-circle mr-1"></i> Final
            </span>
            @if(!empty($finalPayrollDetail))
              <a href="{{ route('operator.slip-gaji.pdf', $finalPayrollDetail->id) }}" class="btn btn-xs btn-warning text-dark font-weight-bold px-2 py-1" style="border-radius: 9999px; font-size: 11px;">
                <i class="fas fa-file-pdf mr-1"></i> Unduh Slip Gaji PDF
              </a>
            @endif
          @else
            <span class="badge px-2 py-1 font-weight-bold" style="background: rgba(167, 243, 208, 0.2); color: #a7f3d0; border-radius: 9999px; font-size: 10px;">
              <i class="fas fa-bolt mr-1"></i> Berjalan (Simulasi)
            </span>
          @endif
        </div>
        <div style="font-size: 32px; font-weight: 900; letter-spacing: -0.02em; line-height: 1.15; color: #ffffff;">
          Rp {{ number_format($runningSalary['estimasi_bersih'], 0, ',', '.') }}
        </div>
        <div class="mt-2" style="font-size: 13px; color: #d1fae5;">
          <strong class="text-white">{{ $runningSalary['hari_kerja'] }} HK Tercatat</strong>
          @if($runningSalary['rate_1_hk'] > 0)
            &bull; Tarif 1 HK: <strong class="text-white">Rp {{ number_format($runningSalary['rate_1_hk'], 0, ',', '.') }}</strong>
          @endif
          @if(in_array($runningSalary['tipe_skema'], ['komisi_murni', 'hibrid']) && $runningSalary['rate_per_liter'] > 0)
            &bull; Komisi: <strong class="text-white">Rp {{ number_format($runningSalary['rate_per_liter'], 0, ',', '.') }}/L</strong>
          @endif
        </div>
      </div>

      <div class="p-3 rounded" style="background: rgba(255, 255, 255, 0.1); border: 1px solid rgba(255, 255, 255, 0.16); min-width: 240px;">
        <div style="font-size: 11px; text-transform: uppercase; letter-spacing: 0.05em; color: #a7f3d0; font-weight: 700;">
          Rincian Gaji Berjalan
        </div>
        <div class="d-flex justify-content-between mt-2" style="font-size: 12.5px;">
          <span style="color: #e2e8f0;">Gaji Kotor Berjalan</span>
          <strong class="text-white">Rp {{ number_format($runningSalary['gaji_kotor'], 0, ',', '.') }}</strong>
        </div>
        @if($runningSalary['gaji_pokok'] > 0)
          <div class="d-flex justify-content-between mt-1" style="font-size: 11.5px; color: #cbd5e1;">
            <span>&bull; Gaji Pokok ({{ $runningSalary['hari_kerja'] }} HK)</span>
            <span>Rp {{ number_format($runningSalary['gaji_pokok'], 0, ',', '.') }}</span>
          </div>
        @endif
        @if($runningSalary['gaji_variable'] > 0)
          <div class="d-flex justify-content-between mt-1" style="font-size: 11.5px; color: #cbd5e1;">
            <span>&bull; Komisi ({{ formatNumber($runningSalary['liter']) }} L)</span>
            <span>Rp {{ number_format($runningSalary['gaji_variable'], 0, ',', '.') }}</span>
          </div>
        @endif
        @if($runningSalary['uang_transport'] > 0)
          <div class="d-flex justify-content-between mt-1" style="font-size: 11.5px; color: #cbd5e1;">
            <span>&bull; Uang Transport</span>
            <span>Rp {{ number_format($runningSalary['uang_transport'], 0, ',', '.') }}</span>
          </div>
        @endif
        @if($runningSalary['lembur'] > 0)
          <div class="d-flex justify-content-between mt-1" style="font-size: 11.5px; color: #cbd5e1;">
            <span>&bull; Lembur Disetujui</span>
            <span>Rp {{ number_format($runningSalary['lembur'], 0, ',', '.') }}</span>
          </div>
        @endif
        <div class="d-flex justify-content-between mt-2 pt-2" style="font-size: 12.5px; border-top: 1px dashed rgba(255,255,255,0.2);">
          <span style="color: #fecaca;">Potongan Kasbon</span>
          <strong style="color: #fecaca;">- Rp {{ number_format($runningSalary['potongan_kasbon'], 0, ',', '.') }}</strong>
        </div>
        <div class="d-flex justify-content-between mt-1" style="font-size: 12.5px;">
          <span style="color: #fecaca;">Potongan Kurang Setor</span>
          <strong style="color: #fecaca;">- Rp {{ number_format($runningSalary['kurang_setoran'], 0, ',', '.') }}</strong>
        </div>
        @if(($runningSalary['potongan_telat'] ?? 0) > 0 || ($runningSalary['total_menit_telat'] ?? 0) > 0)
          <div class="d-flex justify-content-between mt-1" style="font-size: 12.5px;">
            <span style="color: #fecaca;">Potongan Telat ({{ $runningSalary['total_menit_telat'] ?? 0 }} mnt)</span>
            <strong style="color: #fecaca;">- Rp {{ number_format($runningSalary['potongan_telat'] ?? 0, 0, ',', '.') }}</strong>
          </div>
        @endif
        @if(($runningSalary['potongan_alpha'] ?? 0) > 0)
          <div class="d-flex justify-content-between mt-1" style="font-size: 12.5px;">
            <span style="color: #fecaca;">Potongan Alpha</span>
            <strong style="color: #fecaca;">- Rp {{ number_format($runningSalary['potongan_alpha'], 0, ',', '.') }}</strong>
          </div>
        @endif
      </div>
    </div>

    @if(!$runningSalary['is_final'])
      <div class="pt-2 d-flex align-items-center flex-wrap" style="border-top: 1px solid rgba(255, 255, 255, 0.15); font-size: 12.5px; color: #fef08a; gap: 8px;">
        <i class="fas fa-fire"></i>
        @if($runningSalary['next_hk_increment'] > 0)
          @php
            $komisiText = (in_array($runningSalary['tipe_skema'], ['komisi_murni', 'hibrid']) && $runningSalary['rate_per_liter'] > 0)
              ? ' + komisi Rp ' . number_format($runningSalary['rate_per_liter'], 0, ',', '.') . '/L penjualan'
              : '';
          @endphp
          <span>Masuk 1 HK berikutnya: <strong>+Rp {{ number_format($runningSalary['next_hk_increment'], 0, ',', '.') }}</strong>{{ $komisiText }}. Semangat terus!</span>
        @elseif($runningSalary['rate_per_liter'] > 0)
          <span>Masuk 1 HK berikutnya: gaji otomatis bertambah <strong>Rp {{ number_format($runningSalary['rate_per_liter'], 0, ',', '.') }}/L</strong> dari setiap liter penjualan Anda. Semangat terus!</span>
        @else
          <span>Setiap kehadiran &amp; laporan harian Anda otomatis tercatat untuk perhitungan gaji bulan ini. Semangat terus!</span>
        @endif
      </div>
    @endif
  </div>
</div>

{{-- TABEL RINCIAN KETERLAMBATAN PER TANGGAL (SELF-SERVICE) --}}
<div class="panel mb-4" id="late-recap-panel">
  <div class="panel-head flex-wrap" style="gap: 8px;">
    <div class="panel-title">
      <i class="fas fa-clock text-warning mr-2"></i>Rincian Keterlambatan Saya ({{ \Carbon\Carbon::createFromFormat('Y-m', $selectedMonth)->translatedFormat('F Y') }})
    </div>
    <span class="badge badge-light border px-2 py-1" style="font-size: 12px;">
      Total: <strong class="text-danger">{{ $runningSalary['total_menit_telat'] ?? 0 }} menit</strong>
      @if(($runningSalary['potongan_telat'] ?? 0) > 0)
        &bull; Potongan: <strong class="text-danger">Rp {{ number_format($runningSalary['potongan_telat'], 0, ',', '.') }}</strong>
      @endif
    </span>
  </div>

  {{-- Tampilan Mobile Card (< 768px) --}}
  <div class="d-md-none p-3">
    @forelse($lateRecords ?? [] as $lr)
      <div class="p-3 mb-2 rounded border" style="background: #fffbeb; border-color: #fde68a !important;">
        <div class="d-flex justify-content-between align-items-center mb-1">
          <strong style="font-size: 13px; color: #0f172a;">{{ $lr['tanggal'] }}</strong>
          <span class="badge badge-warning text-dark font-weight-bold">{{ $lr['late_minutes'] }} menit telat</span>
        </div>
        <div class="text-muted" style="font-size: 12px;">
          {{ $lr['shift_label'] }} &bull; Jadwal {{ $lr['jam_jadwal'] }} &bull; Masuk {{ $lr['jam_masuk'] }}
        </div>
        <div class="mt-1 font-weight-bold" style="font-size: 12.5px; color: #b91c1c;">
          Potongan: {{ $lr['potongan_rp'] > 0 ? 'Rp ' . number_format($lr['potongan_rp'], 0, ',', '.') : 'Rp 0 (Tidak ada potongan)' }}
        </div>
      </div>
    @empty
      <div class="text-center text-muted py-3" style="font-size: 13px;">
        <i class="fas fa-check-circle text-success mr-1"></i> Tidak ada catatan keterlambatan pada bulan ini.
      </div>
    @endforelse
  </div>

  {{-- Tampilan Desktop Tabel (>= 768px) --}}
  <div class="table-responsive d-none d-md-block">
    <table class="table table-hover mb-0" style="font-size: 13px;">
      <thead style="background: var(--page-bg);">
        <tr>
          <th style="font-size: 11px; text-transform: uppercase; color: var(--muted);">Tanggal</th>
          <th style="font-size: 11px; text-transform: uppercase; color: var(--muted);">Shift</th>
          <th style="font-size: 11px; text-transform: uppercase; color: var(--muted);">Jam Jadwal</th>
          <th style="font-size: 11px; text-transform: uppercase; color: var(--muted);">Jam Masuk</th>
          <th style="font-size: 11px; text-transform: uppercase; color: var(--muted);">Menit Telat</th>
          <th style="font-size: 11px; text-transform: uppercase; color: var(--muted);">Potongan Telat</th>
        </tr>
      </thead>
      <tbody>
        @forelse($lateRecords ?? [] as $lr)
          <tr>
            <td class="font-weight-bold">{{ $lr['tanggal'] }} <small class="text-muted">({{ $lr['hari'] }})</small></td>
            <td>{{ $lr['shift_label'] }}</td>
            <td>{{ $lr['jam_jadwal'] }}</td>
            <td>{{ $lr['jam_masuk'] }}</td>
            <td><span class="badge badge-warning text-dark font-weight-bold">{{ $lr['late_minutes'] }} menit</span></td>
            <td class="font-weight-bold text-danger">
              {{ $lr['potongan_rp'] > 0 ? 'Rp ' . number_format($lr['potongan_rp'], 0, ',', '.') : 'Rp 0' }}
            </td>
          </tr>
        @empty
          <tr>
            <td colspan="6" class="text-center text-muted py-4">
              <i class="fas fa-check-circle text-success mr-1"></i> Tidak ada catatan keterlambatan pada bulan ini.
            </td>
          </tr>
        @endforelse
      </tbody>
    </table>
  </div>
</div>

{{-- TABEL 2 TERPISAH: STATUS KURANG SETORAN OPERATOR --}}
<div class="panel mb-4">
  <div class="panel-head">
    <div class="panel-title"><i class="fas fa-balance-scale text-danger mr-2"></i>Kurang Setoran &amp; Skema Penyelesaian</div>
    <span class="small text-muted">Diatur oleh Admin / Super Admin</span>
  </div>
  <div class="table-responsive">
    <table class="table mb-0" style="font-size: 13px;">
      <thead style="background: var(--page-bg);">
        <tr>
          <th style="font-size: 11px; text-transform: uppercase; color: var(--muted);">Total Kurang Setoran</th>
          <th style="font-size: 11px; text-transform: uppercase; color: var(--muted);">Keputusan / Metode</th>
          <th style="font-size: 11px; text-transform: uppercase; color: var(--muted);">Potongan Gaji Bulan Ini</th>
          <th style="font-size: 11px; text-transform: uppercase; color: var(--muted);">Estimasi Lunas</th>
          <th style="font-size: 11px; text-transform: uppercase; color: var(--muted);">Keterangan</th>
        </tr>
      </thead>
      <tbody>
        <tr>
          <td class="font-weight-bold" style="color: {{ $runningSalary['kurang_setoran_total'] > 0 ? 'var(--red)' : 'var(--green)' }};">
            Rp {{ number_format($runningSalary['kurang_setoran_total'], 0, ',', '.') }}
          </td>
          <td>
            @if($runningSalary['kurang_setoran_total'] <= 0)
              <span class="status-pill" style="background:#dcfce7; color:#15803d;">Tidak Ada Kurang Setoran</span>
            @elseif($runningSalary['kurang_setoran_metode'] === 'cicil_gaji')
              <span class="status-pill" style="background:#dbeafe; color:#1d4ed8;">Dicicil Rp {{ number_format($runningSalary['kurang_setoran_cicilan'], 0, ',', '.') }}/bln</span>
            @elseif($runningSalary['kurang_setoran_metode'] === 'potong_langsung')
              <span class="status-pill" style="background:#fee2e2; color:#b91c1c;">Potong Gaji Langsung</span>
            @elseif($runningSalary['kurang_setoran_metode'] === 'lainnya')
              <span class="status-pill" style="background:#e2e8f0; color:#334155;">Lainnya (Di Luar Gaji)</span>
            @else
              <span class="status-pill" style="background:#fef3c7; color:#b45309;">Menunggu Keputusan Admin</span>
            @endif
          </td>
          <td class="font-weight-bold text-dark">
            Rp {{ number_format($runningSalary['kurang_setoran'], 0, ',', '.') }}
          </td>
          <td>
            @if($runningSalary['kurang_setoran_total'] <= 0)
              <span class="text-muted">-</span>
            @elseif($runningSalary['kurang_setoran_metode'] === 'cicil_gaji' && $runningSalary['kurang_setoran_estimasi_bulan'] > 0)
              <strong class="text-primary">{{ $runningSalary['kurang_setoran_estimasi_bulan'] }} bulan</strong>
            @elseif($runningSalary['kurang_setoran_metode'] === 'potong_langsung')
              <strong class="text-danger">1 bulan (langsung)</strong>
            @else
              <span class="text-muted">Menunggu keputusan</span>
            @endif
          </td>
          <td class="text-muted">
            {{ $runningSalary['kurang_setoran_catatan'] ?: '-' }}
          </td>
        </tr>
      </tbody>
    </table>
  </div>
</div>

<div class="summary-grid mb-4">
  <div class="metric-card pos">
    <div class="metric-label">Total Volume Dijual</div>
    <div class="metric-value pos">{{ formatNumber($totalSalesVol) }} L</div>
    <div class="metric-sub">Bulan berjalan</div>
  </div>
  <div class="metric-card neutral">
    <div class="metric-label">Total Kehadiran</div>
    <div class="metric-value">{{ $recap->total_hadir ?? 0 }} Hari</div>
    <div class="metric-sub">Shift dijalankan</div>
  </div>
  <div class="metric-card neutral">
    <div class="metric-label">Total Setoran</div>
    <div class="metric-value" style="color: var(--blue);">Rp {{ number_format($reports->sum('disetorkan'), 0, ',', '.') }}</div>
    <div class="metric-sub">Kasir ke admin</div>
  </div>
  <div class="metric-card {{ $reports->sum('selisih_setoran') < 0 ? 'neg' : 'pos' }}">
    <div class="metric-label">Akumulasi Selisih</div>
    <div class="metric-value {{ $reports->sum('selisih_setoran') < 0 ? 'neg' : 'pos' }}">Rp {{ number_format($reports->sum('selisih_setoran'), 0, ',', '.') }}</div>
    <div class="metric-sub">Selisih setoran</div>
  </div>
</div>

<div class="row cols-1-1">
  {{-- TABEL RIWAYAT LAPORAN HARIAN OPERATOR --}}
  <div class="panel mb-0">
    <div class="panel-head">
      <div class="panel-title">Riwayat Laporan Harian Saya</div>
    </div>
    <div class="table-responsive">
      <table class="table table-hover mb-0">
        <thead>
          <tr style="background: var(--page-bg);">
            <th style="font-size: 11px; text-transform: uppercase; color: var(--muted);">Tanggal</th>
            <th style="font-size: 11px; text-transform: uppercase; color: var(--muted);">Volume (L)</th>
            <th style="font-size: 11px; text-transform: uppercase; color: var(--muted);">Rupiah Penjualan</th>
            <th style="font-size: 11px; text-transform: uppercase; color: var(--muted);">Losses/Gain (L)</th>
            <th style="font-size: 11px; text-transform: uppercase; color: var(--muted);">Setoran</th>
            <th style="font-size: 11px; text-transform: uppercase; color: var(--muted);">Status Setoran</th>
          </tr>
        </thead>
        <tbody>
          @forelse($reports as $r)
          <tr>
            <td style="font-size: 13px;">{{ \Carbon\Carbon::parse($r->created_at)->format('d M Y') }}</td>
            <td style="font-size: 13px;">{{ formatNumber($r->volume_penjualan_teoritis) }}</td>
            <td style="font-size: 13px;">Rp {{ number_format($r->rupiah_penjualan, 0, ',', '.') }}</td>
            <td style="font-size: 13px; color: {{ $r->losses_gain < 0 ? 'var(--red)' : 'var(--green)' }}; font-weight: 600;">
              {{ formatNumber($r->losses_gain) }}
            </td>
            <td style="font-size: 13px;">Rp {{ number_format($r->disetorkan, 0, ',', '.') }}</td>
            <td style="font-size: 13px;">
              @if(abs((float)$r->selisih_setoran) < 1000)
                <span class="status-pill" style="background:#dcfce7; color:#15803d;">Sesuai</span>
              @elseif($r->selisih_setoran < 0)
                <span class="status-pill" style="background:#fee2e2; color:#b91c1c;">Kurang (Rp {{ number_format(abs($r->selisih_setoran), 0, ',', '.') }})</span>
              @else
                <span class="status-pill" style="background:#fef3c7; color:#b45309;">Lebih (Rp {{ number_format($r->selisih_setoran, 0, ',', '.') }})</span>
              @endif
            </td>
          </tr>
          @empty
          <tr><td colspan="6" class="text-center text-muted py-4" style="font-size: 13px;">Belum ada laporan harian pada bulan ini.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>

  {{-- JADWAL SHIFT MENDATANG --}}
  <div class="panel mb-0">
    <div class="panel-head">
      <div class="panel-title">Jadwal Shift Mendatang</div>
    </div>
    <ul class="list-group list-group-flush">
      @forelse($upcomingShifts as $shift)
      <li class="list-group-item d-flex justify-content-between align-items-center px-0">
        <div>
          <strong style="font-size: 13px;">{{ $shift->tanggal->translatedFormat('l, d M Y') }}</strong><br>
          <small class="text-muted" style="font-size: 11px;">Shift {{ $shift->shift_ke }}</small>
        </div>
        <span class="status-pill" style="background:#e0f2fe; color:#0369a1;">Terjadwal</span>
      </li>
      @empty
      <li class="list-group-item text-center text-muted py-4 px-0" style="font-size: 13px;">Belum ada jadwal shift mendatang.</li>
      @endforelse
    </ul>
  </div>
</div>

{{-- STATUS PENGAJUAN SAYA (KASBON, LEMBUR, TUKAR SHIFT) --}}
<div class="panel mt-4 mb-0" id="my-submissions-panel">
  <div class="panel-head">
    <div class="panel-title"><i class="fas fa-paper-plane text-primary mr-2"></i>Status Pengajuan Saya</div>
    <span class="small text-muted">Kasbon, Izin Lembur &amp; Tukar Shift</span>
  </div>
  <div class="table-responsive">
    <table class="table table-hover mb-0" style="font-size: 13px;">
      <thead style="background: var(--page-bg);">
        <tr>
          <th style="font-size: 11px; text-transform: uppercase; color: var(--muted);">Jenis</th>
          <th style="font-size: 11px; text-transform: uppercase; color: var(--muted);">Tanggal</th>
          <th style="font-size: 11px; text-transform: uppercase; color: var(--muted);">Keterangan</th>
          <th style="font-size: 11px; text-transform: uppercase; color: var(--muted);">Status</th>
        </tr>
      </thead>
      <tbody>
        @forelse($mySubmissions ?? [] as $sub)
          @php
            $st = strtolower($sub['status'] ?? 'pending');
            $stBg = $st === 'approved' ? '#dcfce7' : ($st === 'rejected' ? '#fee2e2' : '#fef3c7');
            $stCol = $st === 'approved' ? '#15803d' : ($st === 'rejected' ? '#b91c1c' : '#b45309');
            $stLabel = $st === 'approved' ? 'Disetujui' : ($st === 'rejected' ? 'Ditolak' : 'Menunggu');
          @endphp
          <tr>
            <td class="font-weight-bold">{{ $sub['jenis'] }}</td>
            <td>{{ $sub['tanggal'] }}</td>
            <td>{{ $sub['keterangan'] }}</td>
            <td><span class="status-pill" style="background: {{ $stBg }}; color: {{ $stCol }};">{{ $stLabel }}</span></td>
          </tr>
        @empty
          <tr><td colspan="4" class="text-center text-muted py-4">Belum ada riwayat pengajuan kasbon, lembur, atau tukar shift.</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
</div>
@endsection
