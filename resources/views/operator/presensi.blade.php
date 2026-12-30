@extends('layouts.master')
@section('title', 'Presensi & Status Libur')

@push('style')
<style>
  .presence-hero {
    border-radius: 20px;
    padding: 24px 28px;
    margin-bottom: 24px;
    position: relative;
    overflow: hidden;
    box-shadow: 0 10px 25px rgba(0,0,0,0.05);
    border: 1px solid rgba(0,0,0,0.05);
  }
  .presence-hero.libur {
    background: linear-gradient(135deg, #0284c7 0%, #0369a1 100%);
    color: #ffffff;
  }
  .presence-hero.hadir {
    background: linear-gradient(135deg, #10b981 0%, #047857 100%);
    color: #ffffff;
  }
  .presence-hero.dijadwalkan {
    background: linear-gradient(135deg, #475569 0%, #1e293b 100%);
    color: #ffffff;
  }
  .presence-hero.izin, .presence-hero.sakit {
    background: linear-gradient(135deg, #f59e0b 0%, #b45309 100%);
    color: #ffffff;
  }
  .presence-hero.alpha {
    background: linear-gradient(135deg, #ef4444 0%, #b91c1c 100%);
    color: #ffffff;
  }

  .notice-card {
    border-radius: 14px;
    border: 1px solid #e2e8f0;
    padding: 16px 18px;
    margin-bottom: 12px;
    background: #ffffff;
    transition: all 0.2s ease;
  }
  .notice-card:hover {
    box-shadow: 0 4px 12px rgba(0,0,0,0.05);
    border-color: #cbd5e1;
  }
  .notice-card.libur {
    border-left: 4px solid #0284c7;
    background: #f0f9ff;
  }
  .notice-card.info-note {
    border-left: 4px solid #3b82f6;
  }

  .badge-status-pill {
    padding: 6px 12px;
    border-radius: 9999px;
    font-size: 12px;
    font-weight: 700;
    display: inline-flex;
    align-items: center;
    gap: 6px;
  }
  .badge-status-pill.hadir { background: #dcfce7; color: #15803d; }
  .badge-status-pill.alpha { background: #fee2e2; color: #b91c1c; }
  .badge-status-pill.izin { background: #fef3c7; color: #d97706; }
  .badge-status-pill.sakit { background: #eff6ff; color: #2563eb; }
  .badge-status-pill.libur { background: #e0f2fe; color: #0369a1; border: 1px dashed #38bdf8; }
  .badge-status-pill.dijadwalkan { background: #f1f5f9; color: #475569; }
</style>
@endpush

@section('content')
<div class="d-flex align-items-center justify-content-between mb-4 flex-wrap" style="gap: 16px;">
  <div>
    <h1 class="page-title mb-1" style="font-size: 24px; font-weight: 900; color: #0f172a;">Presensi &amp; Kalender Kerja Saya</h1>
    <p class="text-muted mb-0" style="font-size: 13px;">
      Informasi jadwal shift, status kehadiran harian, serta pemberitahuan libur &amp; pesan dari manajemen.
    </p>
  </div>
  <div>
    <form method="GET" action="{{ route('operator.presensi') }}" class="d-flex align-items-center gap-2">
      <label class="text-muted mb-0 mr-2" style="font-size: 12px; font-weight: 700; text-transform: uppercase;">Bulan:</label>
      <input type="month" name="bulan" class="form-control form-control-sm font-weight-bold" style="border-radius: 8px;" value="{{ $selectedMonth }}" onchange="this.form.submit()">
    </form>
  </div>
</div>

{{-- ======== HERO STATUS HARI INI ======== --}}
@php
  $todayStatus = $todaySchedule?->status ?? 'belum_ada';
  $todayClass = in_array($todayStatus, ['libur', 'hadir', 'dijadwalkan', 'izin', 'sakit', 'alpha']) ? $todayStatus : 'dijadwalkan';
@endphp

<div class="presence-hero {{ $todayClass }}">
  <div class="d-flex align-items-start justify-content-between flex-wrap" style="gap: 16px;">
    <div>
      <span class="badge px-3 py-1 mb-2" style="background: rgba(255,255,255,0.2); color: #ffffff; border-radius: 9999px; font-size: 12px; font-weight: 700; letter-spacing: 0.5px;">
        <i class="far fa-calendar-alt mr-1"></i> STATUS HARI INI &mdash; {{ \Carbon\Carbon::today()->translatedFormat('l, d F Y') }}
      </span>

      @if ($todayStatus === 'libur')
        <h2 class="mb-2 font-weight-bold" style="font-size: 26px; color: #ffffff;">
          <i class="fas fa-mug-hot mr-2 text-warning"></i> HARI INI ANDA DILIBURKAN
        </h2>
        <p class="mb-3" style="font-size: 14px; opacity: 0.95; max-width: 650px;">
          Manajemen telah menetapkan status hari ini sebagai hari libur / istirahat untuk Anda.
        </p>
        <div class="p-3" style="background: rgba(255,255,255,0.15); border-radius: 12px; border: 1px solid rgba(255,255,255,0.25); max-width: 650px;">
          <div style="font-size: 11px; text-transform: uppercase; font-weight: 800; letter-spacing: 0.5px; opacity: 0.9;">
            <i class="fas fa-comment-alt mr-1"></i> Pesan / Alasan Manajemen:
          </div>
          <div style="font-size: 14px; font-weight: 700; margin-top: 4px;">
            "{{ $todaySchedule->keterangan ?: 'Diliburkan oleh Super Admin / Manajemen Operasional.' }}"
          </div>
        </div>
      @elseif ($todayStatus === 'hadir')
        <h2 class="mb-2 font-weight-bold" style="font-size: 26px; color: #ffffff;">
          <i class="fas fa-check-circle mr-2 text-warning"></i> STATUS HARI INI: HADIR
        </h2>
        <p class="mb-0" style="font-size: 14px; opacity: 0.95;">
          Presensi Anda telah tercatat hadir untuk outlet <strong>{{ $todaySchedule->shop?->nama ?? 'Pertashop' }}</strong>.
          @if ($todaySchedule->shift_ke)
            ({{ $todaySchedule->shift_ke == 3 ? 'Long Shift' : 'Shift ' . $todaySchedule->shift_ke }})
          @endif
        </p>
        @if ($todaySchedule->keterangan)
          <div class="mt-3 p-2 px-3" style="background: rgba(255,255,255,0.15); border-radius: 8px; display: inline-block;">
            <small><strong>Catatan:</strong> {{ $todaySchedule->keterangan }}</small>
          </div>
        @endif
      @elseif ($todayStatus === 'dijadwalkan')
        <h2 class="mb-2 font-weight-bold" style="font-size: 26px; color: #ffffff;">
          <i class="fas fa-calendar-check mr-2 text-warning"></i> STATUS HARI INI: TERJADWAL
        </h2>
        <p class="mb-0" style="font-size: 14px; opacity: 0.95;">
          Anda dijadwalkan bertugas di <strong>{{ $todaySchedule->shop?->nama ?? 'Pertashop' }}</strong>
          @if ($todaySchedule->shift_ke)
            ({{ $todaySchedule->shift_ke == 3 ? 'Long Shift' : 'Shift ' . $todaySchedule->shift_ke }})
          @endif.
          Silakan lakukan operasional harian dan input laporan harian di akhir shift.
        </p>
      @elseif ($todayStatus === 'izin' || $todayStatus === 'sakit')
        <h2 class="mb-2 font-weight-bold" style="font-size: 26px; color: #ffffff;">
          <i class="fas fa-notes-medical mr-2 text-warning"></i> STATUS HARI INI: {{ strtoupper($todayStatus) }}
        </h2>
        <p class="mb-2" style="font-size: 14px; opacity: 0.95;">
          Status kehadiran Anda tercatat sebagai {{ strtoupper($todayStatus) }}.
        </p>
        @if ($todaySchedule->keterangan)
          <div class="p-2 px-3" style="background: rgba(255,255,255,0.15); border-radius: 8px; display: inline-block;">
            <small><strong>Keterangan:</strong> {{ $todaySchedule->keterangan }}</small>
          </div>
        @endif
      @elseif ($todayStatus === 'alpha')
        <h2 class="mb-2 font-weight-bold" style="font-size: 26px; color: #ffffff;">
          <i class="fas fa-times-circle mr-2 text-warning"></i> STATUS HARI INI: ALPHA
        </h2>
        <p class="mb-0" style="font-size: 14px; opacity: 0.95;">
          Tidak hadir tanpa keterangan tercatat pada tanggal hari ini. Hubungi pengelola cabang jika ada kekeliruan.
        </p>
      @else
        <h2 class="mb-2 font-weight-bold" style="font-size: 24px; color: #ffffff;">
          <i class="fas fa-info-circle mr-2 text-warning"></i> Belum Ada Jadwal Khusus Hari Ini
        </h2>
        <p class="mb-0" style="font-size: 14px; opacity: 0.95;">
          Belum ada jadwal shift atau presensi spesifik yang ditugaskan hari ini.
        </p>
      @endif
    </div>

    <div>
      <div class="text-right" style="opacity: 0.9;">
        <div style="font-size: 12px; font-weight: 700; text-transform: uppercase;">Pertashop Penugasan</div>
        <div style="font-size: 15px; font-weight: 800;">{{ $operator->shop?->nama ?? 'Semua Cabang' }}</div>
      </div>
    </div>
  </div>
</div>

@if(session('success'))
  <div class="alert alert-success alert-dismissible fade show" style="border-radius: 12px;">
    <i class="fas fa-check-circle mr-1"></i> {{ session('success') }}
    <button type="button" class="close" data-dismiss="alert"><span>&times;</span></button>
  </div>
@endif
@if(session('error'))
  <div class="alert alert-danger alert-dismissible fade show" style="border-radius: 12px;">
    <i class="fas fa-exclamation-triangle mr-1"></i> {{ session('error') }}
    <button type="button" class="close" data-dismiss="alert"><span>&times;</span></button>
  </div>
@endif
@if($errors->any())
  <div class="alert alert-danger" style="border-radius: 12px;">
    <ul class="mb-0 pl-3">
      @foreach($errors->all() as $err)
        <li>{{ $err }}</li>
      @endforeach
    </ul>
  </div>
@endif

{{-- ======== FORM PRESENSI REAL-TIME + FOTO + GPS RADIUS 50M ======== --}}
@php
  $shopCoordsOk = $operator->shop && $operator->shop->latitude !== null && $operator->shop->longitude !== null;
  $shopLat = $operator->shop?->latitude;
  $shopLng = $operator->shop?->longitude;
  $shopRad = (int) ($operator->shop?->radius_absen_meter ?? 50);
  $codeMetaMap = \App\Models\ShiftSchedule::SHIFT_CODES;
  $dayInitials = [0 => 'M', 1 => 'S', 2 => 'S', 3 => 'R', 4 => 'K', 5 => 'J', 6 => 'S'];
@endphp

<div class="panel mb-4" style="border-radius: 18px; border: 1px solid #e2e8f0; background: #ffffff; overflow: hidden; box-shadow: 0 2px 10px rgba(15,23,42,0.04);">
  <div class="px-4 py-3 d-flex flex-wrap align-items-center justify-content-between" style="background: #14261b; color: #ffffff;">
    <div>
      <div style="font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em; color: #a7f3d0;">Presensi Real-Time &amp; Lokasi GPS</div>
      <h3 class="mb-0 mt-1" style="font-size: 16px; font-weight: 800; color: #ffffff;">Isi Daftar Hadir / Izin / Lembur / Training</h3>
    </div>
    <span class="badge badge-light px-3 py-2" style="font-size: 11.5px; font-weight: 700; color: #065f46;">
      <i class="fas fa-map-marker-alt text-danger mr-1"></i> Radius Wajib: {{ $shopRad }} Meter
    </span>
  </div>

  <div class="p-4">
    <form method="POST" action="{{ route('operator.presensi.store') }}" enctype="multipart/form-data" id="form-operator-presensi">
      @csrf
      <input type="hidden" name="latitude" id="op-gps-lat" value="{{ old('latitude') }}">
      <input type="hidden" name="longitude" id="op-gps-lng" value="{{ old('longitude') }}">
      <input type="hidden" name="accuracy" id="op-gps-acc" value="{{ old('accuracy') }}">
      <input type="hidden" name="samples" id="op-gps-samples" value="{{ old('samples', 0) }}">
      <input type="hidden" name="timestamp" id="op-gps-ts" value="{{ old('timestamp') }}">

      <div class="row">
        <div class="col-md-4 mb-3">
          <label class="font-weight-bold text-dark" style="font-size: 12.5px;">Tanggal</label>
          <input type="date" name="tanggal" class="form-control" value="{{ old('tanggal', now()->format('Y-m-d')) }}" required style="min-height: 44px; border-radius: 8px;">
        </div>

        <div class="col-md-4 mb-3">
          <label class="font-weight-bold text-dark" style="font-size: 12.5px;">Status Kehadiran</label>
          <select name="presensi_status" id="op-presensi-status" class="form-control" required style="min-height: 44px; border-radius: 8px;">
            <option value="hadir" {{ old('presensi_status') === 'hadir' ? 'selected' : '' }}>Hadir (Wajib Radius {{ $shopRad }}m)</option>
            <option value="lembur" {{ old('presensi_status') === 'lembur' ? 'selected' : '' }}>Lembur (Wajib Radius {{ $shopRad }}m)</option>
            <option value="izin" {{ old('presensi_status') === 'izin' ? 'selected' : '' }}>Izin</option>
            <option value="training" {{ old('presensi_status') === 'training' ? 'selected' : '' }}>Training</option>
          </select>
        </div>

        <div class="col-md-4 mb-3">
          <label class="font-weight-bold text-dark" style="font-size: 12.5px;">Foto Bukti Kehadiran <span class="text-danger">*</span></label>
          <input type="file" name="foto_bukti" id="op-foto-bukti" class="form-control-file" accept="image/*" capture="environment" required>
          <small class="text-muted d-block mt-1">Format JPG/PNG (Maks 4 MB). Ambil foto di lokasi.</small>
        </div>
      </div>

      <div class="row align-items-center">
        <div class="col-md-7 mb-3">
          <label class="font-weight-bold text-dark" style="font-size: 12.5px;">Keterangan / Catatan (Opsional)</label>
          <input type="text" name="catatan" class="form-control" value="{{ old('catatan') }}" placeholder="Contoh: Shift pagi siap bertugas / surat izin sakit" style="min-height: 44px; border-radius: 8px;">
        </div>
        <div class="col-md-5 mb-3">
          <div id="op-gps-box" class="p-3 rounded border" style="background: #f8fafc; font-size: 12px; border-color: #cbd5e1 !important;">
            <div class="d-flex align-items-center justify-content-between flex-wrap" style="gap: 6px;">
              <strong id="op-gps-status"><i class="fas fa-spinner fa-spin mr-1 text-primary"></i> Mengambil lokasi GPS Anda...</strong>
              <button type="button" id="op-btn-retry-gps" class="btn btn-xs btn-outline-primary font-weight-bold py-1 px-2" onclick="refreshOperatorGps()">
                <i class="fas fa-sync-alt mr-1"></i> Ulangi GPS
              </button>
            </div>
            <div class="progress mt-2" style="height: 6px; border-radius: 999px; background: #e2e8f0;">
              <div id="op-gps-progress" class="progress-bar bg-primary" role="progressbar" style="width: 0%;" aria-valuenow="0" aria-valuemin="0" aria-valuemax="100"></div>
            </div>
            <div class="d-flex flex-wrap align-items-center justify-content-between mt-2" style="gap: 6px; font-size: 11.5px;">
              <span>Sampel Valid: <strong id="op-gps-sample-count">0 / {{ (int) config('presensi.min_samples', 3) }}</strong></span>
              <span>Akurasi: <strong id="op-gps-acc-badge" class="badge badge-secondary">-</strong></span>
              <span>Jarak: <strong id="op-gps-distance">-</strong> / {{ $shopRad }} m</span>
            </div>
            <div id="op-gps-detail" class="text-muted mt-1" style="font-size: 11.5px;">Pastikan GPS &amp; Akurasi Tinggi aktif di perangkat (Android/iPhone).</div>
            <div id="op-gps-fallback-note" class="mt-1 text-warning d-none" style="font-size: 11px; line-height: 1.35;">
              <i class="fas fa-info-circle mr-1"></i> Jika sinyal GPS sulit stabil di dalam ruangan, bergeraklah ke area terbuka atau hubungi Admin untuk verifikasi manual jadwal.
            </div>
            @php
              $showGpsDebug = request()->boolean('debug_gps') || in_array(Auth::user()->role, ['super-admin', 'super_admin', 'superadmin', 'admin'], true);
            @endphp
            @if($showGpsDebug)
              <div id="op-gps-diagnostic" class="mt-2 pt-2 border-top" style="font-size: 11px; color: #334155;">
                <div class="font-weight-bold text-primary mb-1"><i class="fas fa-stethoscope mr-1"></i> Diagnostik GPS (Admin / Developer)</div>
                <div class="row no-gutters" style="row-gap: 2px;">
                  <div class="col-6">Lat User: <code id="diag-user-lat">-</code></div>
                  <div class="col-6">Lng User: <code id="diag-user-lng">-</code></div>
                  <div class="col-6">Lat Toko: <code>{{ $shopLat !== null ? number_format((float) $shopLat, 7, '.', '') : '-' }}</code></div>
                  <div class="col-6">Lng Toko: <code>{{ $shopLng !== null ? number_format((float) $shopLng, 7, '.', '') : '-' }}</code></div>
                  <div class="col-6">Akurasi: <code id="diag-acc">-</code></div>
                  <div class="col-6">Jarak Lurus: <code id="diag-dist">-</code></div>
                  <div class="col-6">Sampel Valid: <code id="diag-samples">0 / {{ (int) config('presensi.min_samples', 3) }}</code></div>
                  <div class="col-6">Waktu Sampel: <code id="diag-time">-</code></div>
                </div>
              </div>
            @endif
          </div>
        </div>
      </div>

      <div class="d-flex flex-wrap align-items-center justify-content-between" style="gap: 12px;">
        <div id="op-foto-preview-wrap" class="d-none">
          <img id="op-foto-preview" src="#" alt="Pratinjau Foto" class="img-thumbnail" style="max-height: 110px;">
        </div>
        <button type="submit" id="op-btn-submit-presensi" class="btn font-weight-bold px-4 ml-auto" style="background: #047857; color: #ffffff; border-radius: 10px; min-height: 44px;">
          <i class="fas fa-camera mr-1"></i> Kirim Presensi &amp; Foto Bukti
        </button>
      </div>
    </form>

    @if($todaySchedule && $todaySchedule->foto_bukti)
      <div class="mt-3 pt-3 border-top">
        <div class="font-weight-bold text-dark mb-2" style="font-size: 13px;">Bukti Presensi Hari Ini ({{ strtoupper($todaySchedule->presensi_status ?? $todaySchedule->status) }}):</div>
        <div class="d-inline-block border rounded overflow-hidden" style="max-width: 320px; background: #f8fafc;">
          <a href="{{ route('storage.file', ['path' => $todaySchedule->foto_bukti]) }}" target="_blank">
            <img src="{{ route('storage.file', ['path' => $todaySchedule->foto_bukti]) }}" alt="Bukti Presensi Hari Ini" style="width: 100%; max-height: 200px; object-fit: cover;">
          </a>
          <div class="p-2" style="font-size: 11.5px; color: #334155;">
            <div><i class="fas fa-clock text-primary mr-1"></i> <strong>Real-Time:</strong> {{ $todaySchedule->presensi_at ? $todaySchedule->presensi_at->timezone('Asia/Jakarta')->format('d M Y, H:i:s') . ' WIB' : '-' }}</div>
            <div class="mt-1">
              <i class="fas fa-map-marker-alt text-danger mr-1"></i> <strong>Real Location:</strong>
              @if($todaySchedule->presensi_lat !== null && $todaySchedule->presensi_lng !== null)
                {{ number_format((float) $todaySchedule->presensi_lat, 6, '.', '') }}, {{ number_format((float) $todaySchedule->presensi_lng, 6, '.', '') }}
                @if($todaySchedule->presensi_distance_m !== null)
                  <span class="badge {{ $todaySchedule->presensi_distance_m <= $shopRad ? 'badge-success' : 'badge-danger' }}">{{ $todaySchedule->presensi_distance_m }} m</span>
                @endif
              @else
                -
              @endif
            </div>
          </div>
        </div>
      </div>
    @endif
  </div>
</div>

{{-- ======== JADWAL 1 BULAN SAYA (DARI SUPER ADMIN) ======== --}}
<div class="panel mb-4" style="border-radius: 18px; border: 1px solid #e2e8f0; background: #ffffff; overflow: hidden;">
  <div class="px-4 py-3 border-bottom d-flex flex-wrap align-items-center justify-content-between" style="background: #f8fafc; gap: 10px;">
    <div class="font-weight-bold text-dark" style="font-size: 15px;">
      <i class="fas fa-calendar-week text-success mr-2"></i>Jadwal Shift Saya &mdash; {{ \Carbon\Carbon::createFromDate($year, $month, 1)->translatedFormat('F Y') }}
    </div>
    <div class="d-flex flex-wrap align-items-center" style="gap: 10px; font-size: 11.5px;">
      @foreach($codeMetaMap as $cKey => $cMeta)
        <span class="d-inline-flex align-items-center" style="gap: 4px;">
          <span class="px-2 py-0 rounded font-weight-bold" style="background: {{ $cMeta['bg'] }}; color: {{ $cMeta['fg'] }}; border: 1px solid #cbd5e1;">{{ $cKey }}</span>
          <span>{{ $cMeta['label'] }}</span>
        </span>
      @endforeach
    </div>
  </div>
  <div class="table-responsive p-3">
    <table class="table table-bordered table-sm mb-0 text-center" style="font-size: 11.5px;">
      <thead>
        <tr style="background: #f8fafc;">
          @foreach($days as $d)
            @php $isSun = $d->dayOfWeek === 0; @endphp
            <th class="{{ $isSun ? 'text-danger' : '' }}" style="min-width: 30px; {{ $isSun ? 'background:#fef2f2;' : '' }}">{{ $dayInitials[$d->dayOfWeek] ?? '' }}</th>
          @endforeach
        </tr>
        <tr style="background: #f1f5f9;">
          @foreach($days as $d)
            @php $isSun = $d->dayOfWeek === 0; @endphp
            <th class="{{ $isSun ? 'text-danger' : '' }}" style="{{ $isSun ? 'background:#fef2f2;' : '' }}">{{ $d->day }}</th>
          @endforeach
        </tr>
      </thead>
      <tbody>
        <tr>
          @foreach($days as $d)
            @php
              $sch = $monthScheduleByDate->get($d->format('Y-m-d'));
              $code = $sch ? $sch->resolvedCode() : '';
              $meta = $code ? ($codeMetaMap[$code] ?? null) : null;
            @endphp
            <td style="font-weight: 800; {{ $meta ? 'background:' . $meta['bg'] . '; color:' . $meta['fg'] . ';' : 'color:#94a3b8;' }}"
              title="{{ $d->format('d/m/Y') }}{{ $meta ? ' - ' . $meta['desc'] : '' }}">
              {{ $code ?: '-' }}
            </td>
          @endforeach
        </tr>
      </tbody>
    </table>
  </div>
</div>

<script>
(function() {
  const shopHasCoords = @json($shopCoordsOk);
  const shopLat = @json($shopLat);
  const shopLng = @json($shopLng);
  const shopRad = @json($shopRad);

  const GPS_CFG = {
    enableHighAccuracy: true,
    timeout: 30000,
    maximumAge: 0,
    targetAccuracyM: @json((int) config('presensi.target_accuracy_m', 20)),
    maxAccuracyM: @json((int) config('presensi.max_accuracy_m', 30)),
    minSamples: @json((int) config('presensi.min_samples', 3)),
    maxSampleAgeMs: @json((int) config('presensi.max_sample_age_ms', 10000)),
    maxSpreadM: @json((int) config('presensi.max_spread_m', 25))
  };

  let gpsWatchId = null;
  let acquisitionTimeoutId = null;
  let acquisitionStartedAt = 0;
  let validSamples = [];
  let consecutiveJumps = 0;
  let lockedFix = null; // { lat, lng, accuracy, samples, timestamp, distance }
  let lastRawReading = null;

  function haversineMeters(lat1, lon1, lat2, lon2) {
    const R = 6371000;
    const toRad = x => x * Math.PI / 180;
    const dLat = toRad(lat2 - lat1);
    const dLon = toRad(lon2 - lon1);
    const a = Math.sin(dLat / 2) * Math.sin(dLat / 2) +
              Math.cos(toRad(lat1)) * Math.cos(toRad(lat2)) *
              Math.sin(dLon / 2) * Math.sin(dLon / 2);
    return Math.round(R * 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a)));
  }

  function median(values) {
    if (!values.length) return 0;
    const sorted = [...values].sort((a, b) => a - b);
    const mid = Math.floor(sorted.length / 2);
    return sorted.length % 2 !== 0 ? sorted[mid] : (sorted[mid - 1] + sorted[mid]) / 2;
  }

  function classifyAccuracy(acc) {
    if (!Number.isFinite(acc) || acc <= 0) return { label: 'Tidak Valid', cls: 'badge-danger' };
    if (acc <= 10) return { label: 'Excellent (±' + Math.round(acc) + ' m)', cls: 'badge-success' };
    if (acc <= 20) return { label: 'Good (±' + Math.round(acc) + ' m)', cls: 'badge-success' };
    if (acc <= 30) return { label: 'Moderate (±' + Math.round(acc) + ' m)', cls: 'badge-warning' };
    if (acc <= 50) return { label: 'Poor (±' + Math.round(acc) + ' m)', cls: 'badge-danger' };
    return { label: 'Very Poor (±' + Math.round(acc) + ' m)', cls: 'badge-danger' };
  }

  function stopWatch() {
    if (acquisitionTimeoutId !== null) {
      clearTimeout(acquisitionTimeoutId);
      acquisitionTimeoutId = null;
    }
    if (gpsWatchId !== null && navigator.geolocation) {
      navigator.geolocation.clearWatch(gpsWatchId);
      gpsWatchId = null;
    }
  }

  function updateDiagnostic(lat, lng, acc, dist, samplesCount, ts) {
    const elLat = document.getElementById('diag-user-lat');
    if (!elLat) return;
    elLat.textContent = Number.isFinite(lat) ? lat.toFixed(7) : '-';
    document.getElementById('diag-user-lng').textContent = Number.isFinite(lng) ? lng.toFixed(7) : '-';
    document.getElementById('diag-acc').textContent = Number.isFinite(acc) ? ('±' + Math.round(acc) + ' m') : '-';
    document.getElementById('diag-dist').textContent = (dist !== null && Number.isFinite(dist)) ? (dist + ' m') : '-';
    document.getElementById('diag-samples').textContent = samplesCount + ' / ' + GPS_CFG.minSamples;
    document.getElementById('diag-time').textContent = ts ? new Date(ts).toLocaleTimeString('id-ID') : '-';
  }

  function updateRadiusGuard() {
    const statusSel = document.getElementById('op-presensi-status');
    const submitBtn = document.getElementById('op-btn-submit-presensi');
    const needRadius = statusSel && (statusSel.value === 'hadir' || statusSel.value === 'lembur');
    if (!submitBtn) return;

    if (!lockedFix) {
      // Jangan izinkan kirim presensi sebelum akuisisi GPS selesai (untuk hadir/lembur, atau jika belum ada koordinat sama sekali)
      if (needRadius || !lastRawReading) {
        submitBtn.disabled = true;
        submitBtn.title = 'Menunggu pengambilan sampel GPS yang stabil (' + validSamples.length + '/' + GPS_CFG.minSamples + ').';
        return;
      }
      // Untuk izin/training, izinkan fallback ke bacaan terakhir jika GPS sudah terbaca
      submitBtn.disabled = false;
      submitBtn.title = '';
      return;
    }

    if (needRadius && shopHasCoords) {
      const withinConservative = (lockedFix.distance + lockedFix.accuracy) <= shopRad;
      submitBtn.disabled = !withinConservative;
      submitBtn.title = withinConservative
        ? ''
        : 'Lokasi di luar radius ' + shopRad + ' m atau akurasi belum memenuhi batas aman.';
    } else {
      submitBtn.disabled = false;
      submitBtn.title = '';
    }
  }

  function renderTelemetry(acc, dist, isLocked) {
    const sampleEl = document.getElementById('op-gps-sample-count');
    const progEl = document.getElementById('op-gps-progress');
    const accBadgeEl = document.getElementById('op-gps-acc-badge');
    const distEl = document.getElementById('op-gps-distance');

    const count = Math.min(validSamples.length, GPS_CFG.minSamples);
    if (sampleEl) sampleEl.textContent = count + ' / ' + GPS_CFG.minSamples;
    if (progEl) {
      const pct = GPS_CFG.minSamples > 0 ? Math.round((count / GPS_CFG.minSamples) * 100) : 0;
      progEl.style.width = Math.min(100, pct) + '%';
      progEl.className = 'progress-bar ' + (isLocked ? 'bg-success' : 'bg-primary');
    }
    if (accBadgeEl) {
      const cls = classifyAccuracy(acc);
      accBadgeEl.className = 'badge ' + cls.cls;
      accBadgeEl.textContent = cls.label;
    }
    if (distEl) {
      distEl.textContent = (dist !== null && Number.isFinite(dist)) ? (dist + ' m') : '-';
    }
  }

  function syncHiddenInputs(fix) {
    document.getElementById('op-gps-lat').value = fix.lat.toFixed(7);
    document.getElementById('op-gps-lng').value = fix.lng.toFixed(7);
    document.getElementById('op-gps-acc').value = fix.accuracy.toFixed(2);
    document.getElementById('op-gps-samples').value = String(fix.samples);
    document.getElementById('op-gps-ts').value = String(fix.timestamp);
  }

  function finalizeLockedFix() {
    const medLat = median(validSamples.map(s => s.lat));
    const medLng = median(validSamples.map(s => s.lng));
    const medAcc = median(validSamples.map(s => s.accuracy));
    const latestTs = Math.max(...validSamples.map(s => s.timestamp));

    // Evaluasi sebaran koordinat terhadap median (<= maxSpreadM)
    const maxSpread = Math.max(...validSamples.map(s => haversineMeters(s.lat, s.lng, medLat, medLng)));
    if (maxSpread > GPS_CFG.maxSpreadM) {
      // Buang sampel terjauh dan lanjutkan akuisisi
      validSamples.sort((a, b) => haversineMeters(a.lat, a.lng, medLat, medLng) - haversineMeters(b.lat, b.lng, medLat, medLng));
      validSamples.pop();
      document.getElementById('op-gps-status').innerHTML = '<i class="fas fa-spinner fa-spin mr-1 text-warning"></i> Menstabilkan koordinat GPS...';
      document.getElementById('op-gps-detail').textContent = 'Terdeteksi lonjakan koordinat (' + maxSpread + ' m). Mengambil sampel ulang agar akurat...';
      renderTelemetry(medAcc, null, false);
      return false;
    }

    const dist = shopHasCoords ? haversineMeters(medLat, medLng, Number(shopLat), Number(shopLng)) : null;
    lockedFix = {
      lat: medLat,
      lng: medLng,
      accuracy: medAcc,
      samples: validSamples.length,
      timestamp: latestTs,
      distance: dist
    };

    syncHiddenInputs(lockedFix);
    stopWatch();
    renderTelemetry(medAcc, dist, true);
    updateDiagnostic(medLat, medLng, medAcc, dist, validSamples.length, latestTs);

    const statusEl = document.getElementById('op-gps-status');
    const detailEl = document.getElementById('op-gps-detail');
    const fallbackEl = document.getElementById('op-gps-fallback-note');
    const accRounded = Math.round(medAcc);

    if (shopHasCoords) {
      const withinCenter = dist <= shopRad;
      const withinConservative = (dist + medAcc) <= shopRad;
      if (withinConservative) {
        statusEl.innerHTML = '<span class="text-success"><i class="fas fa-check-circle mr-1"></i> Lokasi berhasil dikunci &mdash; Di dalam area presensi (' + dist + ' m)</span>';
        detailEl.textContent = 'Koordinat stabil (' + medLat.toFixed(6) + ', ' + medLng.toFixed(6) + ') dengan akurasi ±' + accRounded + ' m.';
        fallbackEl?.classList.add('d-none');
      } else if (withinCenter) {
        statusEl.innerHTML = '<span class="text-warning"><i class="fas fa-exclamation-triangle mr-1"></i> Dekat batas radius &mdash; perlu akurasi lebih baik</span>';
        detailEl.textContent = 'Jarak ' + dist + ' m + ketidakpastian ±' + accRounded + ' m melebihi ' + shopRad + ' m. Tekan Ulangi GPS di area terbuka.';
        fallbackEl?.classList.remove('d-none');
      } else {
        statusEl.innerHTML = '<span class="text-danger"><i class="fas fa-times-circle mr-1"></i> Anda berada di luar area presensi (' + dist + ' m &gt; ' + shopRad + ' m)</span>';
        detailEl.textContent = 'Koordinat: ' + medLat.toFixed(6) + ', ' + medLng.toFixed(6) + ' (akurasi ±' + accRounded + ' m). Mendekat ke Pertashop lalu tekan Ulangi GPS.';
        fallbackEl?.classList.remove('d-none');
      }
    } else {
      statusEl.innerHTML = '<span class="text-warning"><i class="fas fa-exclamation-triangle mr-1"></i> Lokasi berhasil dikunci (Titik Pertashop belum diset)</span>';
      detailEl.textContent = 'Koordinat: ' + medLat.toFixed(6) + ', ' + medLng.toFixed(6) + ' (akurasi ±' + accRounded + ' m).';
    }

    updateRadiusGuard();
    return true;
  }

  window.refreshOperatorGps = function() {
    const statusEl = document.getElementById('op-gps-status');
    const detailEl = document.getElementById('op-gps-detail');
    const fallbackEl = document.getElementById('op-gps-fallback-note');

    if (!navigator.geolocation) {
      statusEl.innerHTML = '<span class="text-danger"><i class="fas fa-times-circle mr-1"></i> Browser tidak mendukung GPS</span>';
      detailEl.textContent = 'Gunakan browser Chrome (Android) atau Safari (iPhone) melalui HTTPS.';
      updateRadiusGuard();
      return;
    }

    stopWatch();
    validSamples = [];
    consecutiveJumps = 0;
    lockedFix = null;
    lastRawReading = null;
    acquisitionStartedAt = Date.now();
    updateDiagnostic(NaN, NaN, NaN, null, 0, null);
    document.getElementById('op-gps-lat').value = '';
    document.getElementById('op-gps-lng').value = '';
    document.getElementById('op-gps-acc').value = '';
    document.getElementById('op-gps-samples').value = '0';
    document.getElementById('op-gps-ts').value = '';

    renderTelemetry(NaN, null, false);
    fallbackEl?.classList.add('d-none');
    statusEl.innerHTML = '<i class="fas fa-spinner fa-spin mr-1 text-primary"></i> Mengambil lokasi GPS Anda...';
    detailEl.textContent = 'Mengumpulkan ' + GPS_CFG.minSamples + ' sampel GPS akurat (target ≤ ' + GPS_CFG.targetAccuracyM + ' m, maks ' + GPS_CFG.maxAccuracyM + ' m)...';
    updateRadiusGuard();

    // Batas waktu keseluruhan akuisisi (30 detik) agar tidak berputar selamanya jika sinyal buruk terus masuk
    acquisitionTimeoutId = setTimeout(function() {
      if (!lockedFix) {
        stopWatch();
        statusEl.innerHTML = '<span class="text-danger"><i class="fas fa-clock mr-1"></i> Tidak dapat memperoleh lokasi yang stabil (batas waktu 30 detik). Silakan ulangi.</span>';
        detailEl.textContent = lastRawReading
          ? ('Akurasi terakhir ±' + Math.round(lastRawReading.accuracy) + ' m (batas maks ' + GPS_CFG.maxAccuracyM + ' m). Berpindah ke area terbuka lalu tekan Ulangi GPS.')
          : 'Pastikan GPS & Akurasi Tinggi aktif lalu tekan Ulangi GPS.';
        fallbackEl?.classList.remove('d-none');
        updateRadiusGuard();
      }
    }, GPS_CFG.timeout);

    gpsWatchId = navigator.geolocation.watchPosition(function(pos) {
      const lat = pos.coords.latitude;
      const lng = pos.coords.longitude;
      const acc = typeof pos.coords.accuracy === 'number' ? pos.coords.accuracy : NaN;
      const ts = typeof pos.timestamp === 'number' && pos.timestamp > 0 ? pos.timestamp : Date.now();
      const now = Date.now();

      // 1. Tolak koordinat tidak valid
      if (!Number.isFinite(lat) || !Number.isFinite(lng) || lat < -90 || lat > 90 || lng < -180 || lng > 180 || (Math.abs(lat) < 0.0001 && Math.abs(lng) < 0.0001)) {
        return;
      }
      // 2. Tolak akurasi nol / tidak valid
      if (!Number.isFinite(acc) || acc <= 0) {
        return;
      }
      // 3. Tolak bacaan usang (cached/stale)
      if ((now - ts) > GPS_CFG.maxSampleAgeMs || ts < (acquisitionStartedAt - 5000)) {
        return;
      }

      lastRawReading = { lat, lng, accuracy: acc, timestamp: ts };
      const rawDist = shopHasCoords ? haversineMeters(lat, lng, Number(shopLat), Number(shopLng)) : null;
      updateDiagnostic(lat, lng, acc, rawDist, validSamples.length, ts);
      // Untuk izin/training fallback jika perlu
      if (!lockedFix) {
        document.getElementById('op-gps-lat').value = lat.toFixed(7);
        document.getElementById('op-gps-lng').value = lng.toFixed(7);
        document.getElementById('op-gps-acc').value = acc.toFixed(2);
        document.getElementById('op-gps-samples').value = String(Math.max(1, validSamples.length));
        document.getElementById('op-gps-ts').value = String(ts);
      }

      // 4. Filter bacaan yang akurasinya melebihi ambang batas
      if (acc > GPS_CFG.maxAccuracyM) {
        statusEl.innerHTML = '<i class="fas fa-satellite-dish mr-1 text-warning"></i> Sinyal GPS belum cukup akurat (±' + Math.round(acc) + ' m)...';
        detailEl.textContent = 'Menunggu sinyal ≤ ' + GPS_CFG.maxAccuracyM + ' m. Pastikan lokasi presisi/GPS aktif.';
        renderTelemetry(acc, rawDist, false);
        fallbackEl?.classList.remove('d-none');
        updateRadiusGuard();
        return;
      }

      // 5. Deteksi lonjakan ekstrem dibanding sampel valid sebelumnya
      if (validSamples.length > 0) {
        const prev = validSamples[validSamples.length - 1];
        const jumpDist = haversineMeters(prev.lat, prev.lng, lat, lng);
        if (jumpDist > GPS_CFG.maxSpreadM) {
          consecutiveJumps++;
          // Reset jika bacaan baru lebih akurat ATAU sudah terjadi 2 lonjakan beruntun agar tidak terkunci di sampel awal yang salah
          if (acc < prev.accuracy || consecutiveJumps >= 2) {
            validSamples = [{ lat, lng, accuracy: acc, timestamp: ts }];
            consecutiveJumps = 0;
          }
          statusEl.innerHTML = '<i class="fas fa-spinner fa-spin mr-1 text-warning"></i> Menstabilkan koordinat GPS...';
          detailEl.textContent = 'Menyaring lonjakan sinyal (' + jumpDist + ' m). Mengumpulkan sampel stabil...';
          renderTelemetry(acc, rawDist, false);
          return;
        }
      }

      consecutiveJumps = 0;
      validSamples.push({ lat, lng, accuracy: acc, timestamp: ts });
      renderTelemetry(acc, rawDist, false);

      if (validSamples.length < GPS_CFG.minSamples) {
        statusEl.innerHTML = '<i class="fas fa-spinner fa-spin mr-1 text-primary"></i> Menstabilkan koordinat GPS (' + validSamples.length + '/' + GPS_CFG.minSamples + ')...';
        detailEl.textContent = 'Akurasi terbaca ±' + Math.round(acc) + ' m. Tetap di posisi Anda sebentar...';
        updateRadiusGuard();
        return;
      }

      finalizeLockedFix();
    }, function(err) {
      stopWatch();
      let msg = 'Tidak dapat memperoleh lokasi yang stabil. Silakan ulangi.';
      let hint = 'Pastikan izin lokasi & GPS Akurasi Tinggi aktif lalu tekan Ulangi GPS.';
      if (err && err.code === 1) {
        msg = 'Izin lokasi diperlukan.';
        hint = 'Izinkan akses Lokasi (Presisi / While Using App) di pengaturan browser Anda lalu tekan Ulangi GPS.';
      } else if (err && err.code === 2) {
        msg = 'Aktifkan layanan lokasi perangkat Anda.';
        hint = 'Nyalakan GPS / Layanan Lokasi di HP Anda lalu tekan Ulangi GPS.';
      } else if (err && err.code === 3) {
        msg = 'Tidak dapat memperoleh lokasi yang stabil (timeout). Silakan ulangi.';
        hint = 'Coba berpindah ke area lebih terbuka lalu tekan Ulangi GPS.';
      }
      statusEl.innerHTML = '<span class="text-danger"><i class="fas fa-exclamation-circle mr-1"></i> ' + msg + '</span>';
      detailEl.textContent = hint;
      fallbackEl?.classList.remove('d-none');
      updateRadiusGuard();
    }, {
      enableHighAccuracy: GPS_CFG.enableHighAccuracy,
      timeout: GPS_CFG.timeout,
      maximumAge: GPS_CFG.maximumAge
    });
  };

  window.addEventListener('beforeunload', stopWatch);
  document.getElementById('form-operator-presensi')?.addEventListener('submit', function(e) {
    const statusSel = document.getElementById('op-presensi-status');
    const needRadius = statusSel && (statusSel.value === 'hadir' || statusSel.value === 'lembur');
    if (needRadius && lockedFix && (Date.now() - lockedFix.timestamp) > 90000) {
      e.preventDefault();
      alert('Data lokasi GPS sudah lebih dari 90 detik. Sistem akan mengambil ulang lokasi terbaru — silakan tunggu beberapa detik lalu kirim kembali.');
      window.refreshOperatorGps();
    }
  });
  document.getElementById('op-presensi-status')?.addEventListener('change', updateRadiusGuard);
  document.getElementById('op-foto-bukti')?.addEventListener('change', function(e) {
    const f = e.target.files && e.target.files[0];
    const wrap = document.getElementById('op-foto-preview-wrap');
    const img = document.getElementById('op-foto-preview');
    if (f && wrap && img) {
      img.src = URL.createObjectURL(f);
      wrap.classList.remove('d-none');
    }
  });

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', window.refreshOperatorGps);
  } else {
    window.refreshOperatorGps();
  }
})();
</script>

{{-- ======== STATISTIK BULANAN ======== --}}
<div class="row kpi-row mb-3">
  <div class="col-6 col-sm-6 col-lg-3 mb-2 px-1 px-sm-2">
    <div class="metric-card neutral h-100 p-2 p-sm-3">
      <div class="metric-label" style="font-size: 10px;">Jadwal Tugas</div>
      <div class="metric-value">{{ $recap->total_dijadwalkan ?? $monthSchedules->where('status', '!=', 'libur')->count() }} Hari</div>
      <div class="metric-sub" style="font-size: 9px;">Terjadwal</div>
    </div>
  </div>

  <div class="col-6 col-sm-6 col-lg-3 mb-2 px-1 px-sm-2">
    <div class="metric-card pos h-100 p-2 p-sm-3">
      <div class="metric-label" style="font-size: 10px;">Kehadiran</div>
      <div class="metric-value pos">{{ $recap->total_hadir ?? $monthSchedules->where('status', 'hadir')->count() }} Hari</div>
      <div class="metric-sub" style="font-size: 9px;">Masuk kerja</div>
    </div>
  </div>

  <div class="col-6 col-sm-6 col-lg-3 mb-2 px-1 px-sm-2">
    <div class="metric-card neutral h-100 p-2 p-sm-3">
      <div class="metric-label" style="font-size: 10px;">Hari Libur</div>
      <div class="metric-value" style="color: #0284c7;">{{ $totalLiburBulanIni }} Hari</div>
      <div class="metric-sub" style="font-size: 9px;">Diliburkan</div>
    </div>
  </div>

  <div class="col-6 col-sm-6 col-lg-3 mb-2 px-1 px-sm-2">
    <div class="metric-card {{ ($recap->total_alpha ?? 0) > 0 ? 'neg' : 'neutral' }} h-100 p-2 p-sm-3">
      <div class="metric-label" style="font-size: 10px;">Izin / Alpha</div>
      <div class="metric-value {{ ($recap->total_alpha ?? 0) > 0 ? 'neg' : '' }}">
        {{ ($recap->total_izin ?? 0) + ($recap->total_sakit ?? 0) }} / <span class="text-danger">{{ $recap->total_alpha ?? 0 }}</span>
      </div>
      <div class="metric-sub" style="font-size: 9px;">Izin &amp; Alpha</div>
    </div>
  </div>
</div>

<div class="row">
  {{-- ======== KOLOM KIRI: KOTAK MASUK PESAN & NOTIFIKASI MANAJEMEN ======== --}}
  <div class="col-lg-5 mb-4">
    <div class="panel" style="border-radius: 20px; overflow: hidden; border: 1px solid #e2e8f0; box-shadow: 0 4px 20px rgba(0,0,0,0.02); height: 100%;">
      <div class="panel-head px-4 py-3" style="background: #ffffff; border-bottom: 1px solid #f1f5f9;">
        <div class="panel-title font-weight-bold" style="font-size: 15px; color: #0f172a;">
          <i class="fas fa-bell mr-2 text-warning"></i> Kotak Pemberitahuan &amp; Pesan Manajemen
        </div>
      </div>

      <div class="p-3" style="max-height: 520px; overflow-y: auto;">
        @forelse ($recentNotices as $notice)
          @php
            $isNoticeLibur = $notice->status === 'libur';
          @endphp
          <div class="notice-card {{ $isNoticeLibur ? 'libur' : 'info-note' }}">
            <div class="d-flex align-items-center justify-content-between mb-1">
              <span class="badge {{ $isNoticeLibur ? 'badge-info' : 'badge-light' }} px-2 py-1" style="border-radius: 6px; font-size: 11px; font-weight: 700;">
                <i class="fas {{ $isNoticeLibur ? 'fa-mug-hot' : 'fa-info-circle' }} mr-1"></i>
                {{ $isNoticeLibur ? 'Diliburkan Manajemen' : 'Catatan Presensi' }}
              </span>
              <small class="text-muted font-weight-bold" style="font-size: 11px;">
                {{ $notice->tanggal->translatedFormat('d M Y') }}
              </small>
            </div>

            <div style="font-size: 13px; color: #1e293b; font-weight: 600; margin-top: 6px;">
              {{ $notice->keterangan ?: ($isNoticeLibur ? 'Diliburkan oleh Super Admin.' : 'Catatan status ' . $notice->status) }}
            </div>

            <div class="d-flex align-items-center justify-content-between mt-2 pt-2 border-top" style="font-size: 11px; color: #64748b;">
              <span><i class="fas fa-map-marker-alt mr-1"></i> {{ $notice->shop?->nama ?? 'Pertashop' }}</span>
              <span>Status: <strong class="text-uppercase">{{ $notice->status }}</strong></span>
            </div>
          </div>
        @empty
          <div class="text-center py-5 text-muted">
            <i class="far fa-bell-slash fa-2x mb-2 text-muted"></i>
            <div style="font-size: 13px;">Belum ada pesan atau pemberitahuan baru dari manajemen.</div>
          </div>
        @endforelse
      </div>
    </div>
  </div>

  {{-- ======== KOLOM KANAN: TABEL RIWAYAT PRESENSI BULAN TERPILIH ======== --}}
  <div class="col-lg-7 mb-4">
    <div class="panel" style="border-radius: 20px; overflow: hidden; border: 1px solid #e2e8f0; box-shadow: 0 4px 20px rgba(0,0,0,0.02);">
      <div class="panel-head px-4 py-3 d-flex align-items-center justify-content-between" style="background: #ffffff; border-bottom: 1px solid #f1f5f9;">
        <div class="panel-title font-weight-bold" style="font-size: 15px; color: #0f172a;">
          <i class="fas fa-calendar-alt mr-2 text-primary"></i> Riwayat Presensi ({{ \Carbon\Carbon::createFromDate($year, $month, 1)->translatedFormat('F Y') }})
        </div>
        <span class="badge badge-secondary px-2 py-1" style="border-radius: 6px; font-size: 11px;">
          {{ $monthSchedules->count() }} Entri
        </span>
      </div>

      <div class="table-responsive">
        <table class="table table-hover mb-0">
          <thead>
            <tr style="background: #f8fafc;">
              <th style="font-size: 11px; text-transform: uppercase; color: #475569; padding: 12px 16px;">Tanggal</th>
              <th style="font-size: 11px; text-transform: uppercase; color: #475569;">Shift / Waktu</th>
              <th style="font-size: 11px; text-transform: uppercase; color: #475569;">Status</th>
              <th style="font-size: 11px; text-transform: uppercase; color: #475569;">Pesan / Keterangan</th>
            </tr>
          </thead>
          <tbody>
            @forelse ($monthSchedules as $sched)
              @php
                $isTodayRow = $sched->tanggal->isToday();
              @endphp
              <tr style="{{ $isTodayRow ? 'background-color: #f0fdf4;' : '' }}">
                <td style="font-size: 13px; font-weight: 700; color: #1e293b; padding: 12px 16px;">
                  {{ $sched->tanggal->translatedFormat('d M Y') }}
                  <small class="text-muted d-block" style="font-weight: 500;">{{ $sched->tanggal->translatedFormat('l') }}</small>
                  @if ($isTodayRow)
                    <span class="badge badge-success px-2 py-0 mt-1" style="font-size: 10px;">Hari Ini</span>
                  @endif
                </td>
                <td style="font-size: 12.5px; color: #475569;">
                  @if ($sched->shift_ke)
                    <span class="badge badge-primary px-2 py-1" style="border-radius: 6px; font-size: 11px;">
                      {{ $sched->shift_ke == 3 ? 'Long Shift' : 'Shift ' . $sched->shift_ke }}
                    </span>
                  @else
                    <span class="text-muted">Reguler</span>
                  @endif
                </td>
                <td>
                  <span class="badge-status-pill {{ $sched->status }}">
                    @if ($sched->status === 'hadir')
                      <i class="fas fa-check-circle text-success"></i> Hadir
                    @elseif ($sched->status === 'libur')
                      <i class="fas fa-mug-hot text-info"></i> Libur
                    @elseif ($sched->status === 'alpha')
                      <i class="fas fa-times-circle text-danger"></i> Alpha
                    @elseif ($sched->status === 'izin')
                      <i class="fas fa-calendar-minus text-warning"></i> Izin
                    @elseif ($sched->status === 'sakit')
                      <i class="fas fa-medkit text-primary"></i> Sakit
                    @else
                      <i class="fas fa-clock text-secondary"></i> Terjadwal
                    @endif
                  </span>
                </td>
                <td style="font-size: 12.5px; color: #334155;">
                  <div>{{ $sched->presensi_catatan ?: ($sched->keterangan ?: '-') }}</div>
                  @if($sched->foto_bukti)
                    <div class="mt-2 d-inline-block border rounded overflow-hidden" style="max-width: 190px; background: #f8fafc;">
                      <a href="{{ route('storage.file', ['path' => $sched->foto_bukti]) }}" target="_blank">
                        <img src="{{ route('storage.file', ['path' => $sched->foto_bukti]) }}" alt="Bukti Presensi" style="width: 100%; height: 90px; object-fit: cover;">
                      </a>
                      <div class="p-1 px-2" style="font-size: 10.5px; color: #475569;">
                        <div><i class="fas fa-clock text-primary mr-1"></i>{{ $sched->presensi_at ? $sched->presensi_at->timezone('Asia/Jakarta')->format('d/m H:i') : '-' }}</div>
                        @if($sched->presensi_lat !== null && $sched->presensi_lng !== null)
                          <div><i class="fas fa-map-marker-alt text-danger mr-1"></i>{{ $sched->presensi_distance_m !== null ? $sched->presensi_distance_m . ' m' : 'GPS OK' }}</div>
                        @endif
                      </div>
                    </div>
                  @endif
                </td>
              </tr>
            @empty
              <tr>
                <td colspan="4" class="text-center text-muted py-5" style="font-size: 13px;">
                  <i class="far fa-calendar-times fa-2x mb-2 text-muted"></i>
                  <div>Belum ada jadwal presensi untuk bulan ini.</div>
                </td>
              </tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
@endsection
