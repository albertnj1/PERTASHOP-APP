@extends('layouts.master')
@section('title', 'Jadwal Shift Operator')

@push('style')
<style>
  :root {
    --shift-1-bg: #dcfce7;
    --shift-1-text: #15803d;
    --shift-1-border: #86efac;

    --shift-2-bg: #dbeafe;
    --shift-2-text: #1e40af;
    --shift-2-border: #93c5fd;

    --shift-3-bg: #ede9fe;
    --shift-3-text: #6d28d9;
    --shift-3-border: #c4b5fd;
  }

  /* Sticky Left Column for Operator Name */
  .sticky-left {
    position: sticky !important;
    left: 0 !important;
    z-index: 10 !important;
    background-color: #ffffff !important;
    box-shadow: 2px 0 6px rgba(0,0,0,0.06);
  }
  thead th.sticky-left {
    z-index: 15 !important;
    background-color: #f8fafc !important;
  }

  /* Weekend Styling (Sabtu & Minggu) */
  .col-weekend {
    background-color: #fff1f2 !important;
  }
  .col-weekend-header {
    color: #e11d48 !important;
    background-color: #ffe4e6 !important;
    font-weight: 800 !important;
  }

  /* Interactive Shift Pill Slot */
  .shift-pill {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 28px;
    height: 28px;
    border-radius: 8px;
    font-size: 11.5px;
    font-weight: 800;
    cursor: pointer;
    transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
    box-shadow: 0 1px 3px rgba(0,0,0,0.06);
    margin: 1px;
    position: relative;
  }

  .shift-pill:hover {
    transform: scale(1.15);
    box-shadow: 0 4px 10px rgba(0,0,0,0.15);
    z-index: 5;
  }

  .shift-pill.shift-1 {
    background-color: var(--shift-1-bg);
    color: var(--shift-1-text);
    border: 1px solid var(--shift-1-border);
  }

  .shift-pill.shift-2 {
    background-color: var(--shift-2-bg);
    color: var(--shift-2-text);
    border: 1px solid var(--shift-2-border);
  }

  .shift-pill.shift-3 {
    background-color: var(--shift-3-bg);
    color: var(--shift-3-text);
    border: 1px solid var(--shift-3-border);
  }

  /* Daily Presence Badge for Non-Shift Branches */
  .presence-badge {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    padding: 3px 8px;
    border-radius: 8px;
    font-size: 11px;
    font-weight: 800;
    cursor: pointer;
    transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
    box-shadow: 0 1px 3px rgba(0,0,0,0.06);
    margin: 1px;
    white-space: nowrap;
  }

  .presence-badge:hover {
    transform: scale(1.08);
    box-shadow: 0 4px 10px rgba(0,0,0,0.14);
    z-index: 5;
  }

  .presence-hadir {
    background-color: #dcfce7;
    color: #15803d;
    border: 1px solid #86efac;
  }

  .presence-alpha {
    background-color: #fee2e2;
    color: #dc2626;
    border: 1px solid #fca5a5;
  }

  .presence-izin {
    background-color: #fef3c7;
    color: #d97706;
    border: 1px solid #fcd34d;
  }

  .presence-sakit {
    background-color: #eff6ff;
    color: #2563eb;
    border: 1px solid #93c5fd;
  }

  .presence-dijadwalkan {
    background-color: #f1f5f9;
    color: #475569;
    border: 1px solid #cbd5e1;
  }

  .presence-libur {
    background-color: #e0f2fe;
    color: #0369a1;
    border: 1px dashed #38bdf8;
  }

  /* Status Indicator Badges */
  .status-dot {
    position: absolute;
    top: -2px;
    right: -2px;
    width: 8px;
    height: 8px;
    border-radius: 50%;
    border: 1.5px solid #ffffff;
  }
  .status-dot.hadir { background-color: #10b981; }
  .status-dot.alpha { background-color: #ef4444; }
  .status-dot.izin { background-color: #f59e0b; }
  .status-dot.sakit { background-color: #3b82f6; }
  .status-dot.libur { background-color: #0284c7; }

  /* Empty Slot Button (+ Quick Assign) */
  .btn-slot-empty {
    width: 28px;
    height: 28px;
    border-radius: 8px;
    border: 1px dashed #cbd5e1;
    background: transparent;
    color: #94a3b8;
    font-size: 13px;
    font-weight: 700;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    transition: all 0.2s ease;
    padding: 0;
  }

  .btn-slot-empty:hover {
    border-color: #10b981;
    color: #059669;
    background-color: #ecfdf5;
    transform: scale(1.12);
  }

  /* Status Pill Legend */
  .status-badge-legend {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    padding: 3px 8px;
    border-radius: 6px;
    font-size: 11px;
    font-weight: 700;
  }

  /* Quick Shift Selector Buttons */
  .btn-shift-option {
    border: 2px solid #e2e8f0;
    border-radius: 12px;
    padding: 12px 14px;
    text-align: left;
    width: 100%;
    transition: all 0.2s ease;
    background: #ffffff;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: space-between;
  }

  .btn-shift-option:hover {
    border-color: #10b981;
    background-color: #f0fdf4;
  }

  .btn-shift-option input[type="radio"]:checked ~ div {
    font-weight: 800;
  }
</style>
@endpush

@section('content')
@php
  $isInvestor = Auth::user()->role === 'investor';
  $isSuperAdminShift = in_array(Auth::user()?->role, ['super-admin', 'super_admin', 'superadmin'], true);
  $isLockedShiftForUser = !empty($isPayrollFinalLocked) && !$isSuperAdminShift;
@endphp
<div class="d-flex align-items-center justify-content-between mb-4 flex-wrap" style="gap: 16px;">
  <div>
    <h1 class="page-title mb-1" style="font-size: 24px; font-weight: 900; color: #0f172a;">Jadwal Shift Operator</h1>
    <p class="text-muted mb-0" style="font-size: 13px;">
      {{ $isInvestor ? 'Pantauan kalender kerja harian dan rekapitulasi kehadiran operator (Mode Lihat Saja).' : 'Pengaturan kalender kerja harian, rotasi shift otomatis, dan rekapitulasi kehadiran operator.' }}
    </p>
  </div>

  <div class="d-flex align-items-center flex-wrap" style="gap: 10px;">
    @if ($isShift && !$isInvestor)
      <button type="button" class="btn font-weight-bold" data-toggle="modal" data-target="#modalManageShiftTemplates" style="background: #ffffff; color: #0f766e; border: 1.5px solid #0f766e; border-radius: 9999px; padding: 8px 16px; font-size: 13px;">
        <i class="fas fa-sliders-h mr-1"></i> Kelola Shift
      </button>
      {{-- Button Trigger Modal Generate Pola Shift (Hanya untuk Gumelar & Sumingkir) --}}
      @if ($isLockedShiftForUser)
        <button type="button" class="btn font-weight-bold" disabled title="Periode Terkunci (Payroll Final)" style="background: #64748b; color: #ffffff; border-radius: 9999px; padding: 9px 18px; font-size: 13px;">
          <i class="fas fa-lock mr-1"></i> Terkunci (Payroll Final)
        </button>
      @else
        <button type="button" class="btn font-weight-bold" data-toggle="modal" data-target="#modalBulkPattern" style="background: #0f766e; color: #ffffff; border-radius: 9999px; padding: 9px 18px; font-size: 13px; box-shadow: 0 4px 12px rgba(15, 118, 110, 0.2);">
          <i class="fas fa-magic mr-1"></i> Generate Pola Shift Otomatis
        </button>
      @endif
    @elseif ($isShift)
      <span class="badge" style="background: #ecfdf5; color: #065f46; padding: 8px 16px; border-radius: 9999px; font-size: 12.5px; font-weight: 700; border: 1px solid #a7f3d0;">
        <i class="fas fa-eye mr-1"></i> Sistem Shift (Mode Lihat Saja)
      </span>
    @else
      {{-- Label Info untuk Cabang Non-Shift --}}
      <span class="badge" style="background: #e0f2fe; color: #0369a1; padding: 8px 16px; border-radius: 9999px; font-size: 12.5px; font-weight: 700; border: 1px solid #bae6fd;">
        <i class="fas fa-business-time mr-1"></i> Jam Kerja Reguler Harian (Non-Shift)
      </span>
    @endif
  </div>
</div>

@if (session('success'))
  <div class="alert alert-success alert-dismissible fade show mb-4" style="border-radius: 12px; border: none; background: #dcfce7; color: #15803d; font-weight: 600;">
    <i class="fas fa-check-circle mr-1"></i> {{ session('success') }}
    <button type="button" class="close" data-dismiss="alert"><span>&times;</span></button>
  </div>
@endif
@if (isset($errors) && $errors->any())
  <div class="alert alert-danger alert-dismissible fade show mb-4" style="border-radius: 12px; border: none; background: #fee2e2; color: #b91c1c; font-weight: 600;">
    <i class="fas fa-exclamation-triangle mr-1"></i>
    @foreach ($errors->all() as $e) <div>{{ $e }}</div> @endforeach
    <button type="button" class="close" data-dismiss="alert"><span>&times;</span></button>
  </div>
@endif

@if (!empty($isPayrollFinalLocked))
  <div class="alert mb-4 shadow-sm" style="border-radius: 12px; border: 1px solid #334155; background: #1e293b; color: #f8fafc;">
    <div class="d-flex align-items-center flex-wrap" style="gap: 10px;">
      <span class="badge badge-warning text-dark px-2 py-1" style="font-size: 12px;"><i class="fas fa-lock mr-1"></i> Periode Terkunci (Payroll Final)</span>
      @if ($isSuperAdminShift)
        <span style="font-size: 13px;">Periode bulan ini sudah berstatus <strong>Payroll Final</strong>. Sebagai Superadmin, Anda dapat melakukan override dengan konfirmasi eksplisit (tercatat di Audit Log).</span>
      @else
        <span style="font-size: 13px;">Periode bulan ini sudah difinalisasi pada Penggajian. Penambahan, perubahan, dan penghapusan jadwal shift maupun presensi dinonaktifkan untuk Admin Cabang dan Operator.</span>
      @endif
    </div>
  </div>
@endif

{{-- ======== FILTER ATAS ======== --}}
<div class="panel mb-4" style="padding: 14px 20px; border-radius: 16px; background: #ffffff; border: 1px solid #e2e8f0; box-shadow: 0 2px 8px rgba(0,0,0,0.02);">
  <form method="GET" action="{{ route('shift-schedules.index') }}" class="d-flex align-items-center justify-content-between flex-wrap" style="gap: 16px;">
    <div class="d-flex align-items-center flex-wrap" style="gap: 16px;">
      <div class="d-flex align-items-center">
        <label class="text-muted mb-0 mr-2 text-nowrap" style="font-size: 12px; font-weight: 700; text-transform: uppercase; white-space: nowrap;">Pertashop:</label>
        <select name="shop_id" class="form-control form-control-sm font-weight-bold" style="border-radius: 8px; min-width: 180px;" onchange="this.form.submit()">
          @foreach ($shops as $shop)
            <option value="{{ $shop->id }}" {{ $selectedShopId == $shop->id ? 'selected' : '' }}>
              {{ $shop->nama }} {{ $shop->isShiftBased() ? '(Shift)' : '(Reguler)' }}
            </option>
          @endforeach
        </select>
      </div>

      <div class="d-flex align-items-center">
        <label class="text-muted mb-0 mr-2 text-nowrap" style="font-size: 12px; font-weight: 700; text-transform: uppercase; white-space: nowrap;">Bulan:</label>
        <input type="month" name="bulan" class="form-control form-control-sm font-weight-bold" style="border-radius: 8px;" value="{{ $selectedMonth }}" onchange="this.form.submit()">
      </div>
    </div>

    <div class="d-flex align-items-center" style="gap: 8px;">
      <span class="badge" style="background: #f1f5f9; color: #475569; padding: 6px 12px; border-radius: 8px; font-size: 12px;">
        <i class="fas fa-calendar-alt text-primary mr-1"></i> Periode: <strong>{{ \Carbon\Carbon::createFromDate($year, $month, 1)->translatedFormat('F Y') }}</strong>
      </span>
    </div>
  </form>
</div>

@include('shift_schedules.partials._monthly_matrix')

<div class="row">
  {{-- ======== TABEL KALENDER SHIFT / PRESENSI (KIRI/UTAMA) ======== --}}
  <div class="{{ $isInvestor ? 'col-lg-12' : 'col-lg-8' }} mb-4">
    
    <div class="panel mb-4" style="border-radius: 20px; overflow: hidden; border: 1px solid #e2e8f0; box-shadow: 0 4px 20px rgba(0,0,0,0.03);">
      <div class="panel-head d-flex align-items-center justify-content-between px-4 py-3" style="background: #ffffff; border-bottom: 1px solid #f1f5f9;">
        <div class="panel-title font-weight-bold" style="font-size: 16px; color: #0f172a;">
          @if ($isShift)
            <i class="fas fa-calendar-check mr-2 text-success" aria-hidden="true"></i>Kalender Shift ({{ \Carbon\Carbon::createFromDate($year, $month, 1)->translatedFormat('F Y') }})
          @else
            <i class="fas fa-calendar-alt mr-2 text-primary" aria-hidden="true"></i>Presensi & Jadwal Harian ({{ \Carbon\Carbon::createFromDate($year, $month, 1)->translatedFormat('F Y') }})
          @endif
        </div>
        <small class="text-muted">
          @if ($isInvestor)
            <i class="fas fa-eye mr-1"></i> Mode Lihat Saja (Read-Only)
          @elseif ($isShift)
            Klik slot <strong>(+)</strong> untuk isi jadwal cepat
          @else
            Klik slot <strong>(+)</strong> untuk catat presensi harian
          @endif
        </small>
      </div>

      <div class="table-responsive">
        <table class="table table-bordered mb-0" style="min-width: 760px; font-size: 0.8rem; border-color: #f1f5f9;">
          <thead>
            <tr style="background: #f8fafc;">
              <th style="min-width: 140px; color: #475569; font-size: 11px; text-transform: uppercase; vertical-align: middle; padding: 10px 14px; background: #ffffff;" class="sticky-left">
                Operator
              </th>
              @foreach ($days as $day)
                @php
                  $isWeekend = $day->isSaturday() || $day->isSunday();
                @endphp
                <th class="text-center p-1 {{ $isWeekend ? 'col-weekend-header' : '' }}" style="min-width: 34px; font-size: 11px; vertical-align: middle;" title="{{ $day->translatedFormat('l, d F Y') }}">
                  <div style="font-size: 12px; font-weight: 800;">{{ $day->format('d') }}</div>
                  <div style="font-size: 9px; opacity: 0.85; text-transform: uppercase;">{{ $day->format('D') }}</div>
                </th>
              @endforeach
            </tr>
          </thead>
          <tbody>
            @forelse ($operators as $operator)
            <tr>
              <td style="font-size: 13px; font-weight: 700; color: #1e293b; vertical-align: middle; padding: 10px 14px; background: #ffffff;" class="sticky-left">
                {{ $operator->user->short_name ?? $operator->user->name }}
              </td>
              @foreach ($days as $day)
                @php
                  $isWeekend = $day->isSaturday() || $day->isSunday();
                  $dateStr = $day->format('Y-m-d');
                  $formattedIndo = $day->translatedFormat('d M Y');
                  $daySchedules = $schedules->get($dateStr, collect())
                    ->where('operator_id', $operator->id);
                @endphp
                <td class="text-center p-1 {{ $isWeekend ? 'col-weekend' : '' }}" style="vertical-align: middle;">
                  @if ($daySchedules->isEmpty())
                    @if ($isInvestor || $isLockedShiftForUser)
                      <span class="text-muted" style="font-size: 11px;" title="{{ $isLockedShiftForUser ? 'Periode Terkunci (Payroll Final)' : '' }}">{{ $isLockedShiftForUser ? '🔒' : '-' }}</span>
                    @else
                      <button type="button" class="btn-slot-empty" 
                              onclick="openQuickAssignModal('{{ $operator->id }}', '{{ addslashes($operator->user->short_name ?? $operator->user->name) }}', '{{ $dateStr }}', '{{ $formattedIndo }}')" 
                              title="{{ $isShift ? 'Assign Shift: ' . $formattedIndo : 'Catat Presensi: ' . $formattedIndo }}">
                        +
                      </button>
                    @endif
                  @else
                    @if ($isShift)
                      @foreach ($daySchedules as $s)
                        @php
                          $resolvedCode = $s->resolvedCode();
                          $shiftInfo = $shiftConfig['shifts'][$s->shift_ke] ?? null;
                          $codeMeta = \App\Models\ShiftSchedule::metaForCode($resolvedCode);
                          $isSpecialCode = in_array($resolvedCode, ['L', 'T', 'X'], true) && $codeMeta;

                          $shiftClass = $shiftInfo['css_class'] ?? ('shift-' . min(3, max(1, $s->shift_ke)));
                          $shiftLabel = $isSpecialCode ? ($codeMeta['desc'] ?? $codeMeta['label']) : ($shiftInfo['nama'] ?? "Shift {$s->shift_ke}");
                          $badgeShort = $isSpecialCode ? $resolvedCode : ($shiftInfo['badge_short'] ?? $s->shift_ke);
                          $pillStyle = $isSpecialCode ? "background: {$codeMeta['bg']}; color: {$codeMeta['fg']}; border-color: {$codeMeta['bg']};" : '';
                          $badgeTitle = "{$shiftLabel} - Status: " . ucfirst($s->status) . ($s->keterangan ? " ({$s->keterangan})" : '');

                          $jamSchedule = ($s->jam_mulai && $s->jam_selesai) ? (substr($s->jam_mulai, 0, 5) . ' - ' . substr($s->jam_selesai, 0, 5)) : ($codeMeta['desc'] ?? '-');
                          $lateText = '-';
                          if ($s->presensi_at && $s->jam_mulai && in_array($s->status, ['hadir', 'training'], true)) {
                              $diffMin = $s->late_minutes !== null
                                  ? (int) $s->late_minutes
                                  : \App\Models\ShiftTemplate::computeLateMinutes(
                                      $s->tanggal->format('Y-m-d'),
                                      $s->jam_mulai,
                                      $s->presensi_at,
                                      (int) ($s->grace_period_menit ?? 0),
                                      $s->jam_selesai
                                  );
                              $lateText = $diffMin > 0 ? ("Telat {$diffMin} menit") : 'Tepat Waktu';
                          }
                          $detailPayload = [
                              'id'            => $s->id,
                              'operator_name' => $operator->user->short_name ?? $operator->user->name,
                              'tanggal_indo'  => $formattedIndo,
                              'shift_ke'      => $s->shift_ke,
                              'kode_shift'    => $resolvedCode,
                              'shift_label'   => $shiftLabel,
                              'jam_jadwal'    => $jamSchedule,
                              'status'        => $s->status,
                              'keterangan'    => $s->keterangan ?? '',
                              'presensi_at'   => $s->presensi_at ? $s->presensi_at->timezone('Asia/Jakarta')->format('d M Y, H:i:s') . ' WIB' : '-',
                              'jam_masuk_val' => $s->presensi_at ? $s->presensi_at->timezone('Asia/Jakarta')->format('H:i') : '',
                              'late_text'     => $lateText,
                              'foto_url'      => $s->foto_bukti ? route('storage.file', ['path' => $s->foto_bukti]) : '',
                              'lat'           => $s->presensi_lat !== null ? number_format((float) $s->presensi_lat, 6, '.', '') : '',
                              'lng'           => $s->presensi_lng !== null ? number_format((float) $s->presensi_lng, 6, '.', '') : '',
                              'distance_m'    => $s->presensi_distance_m,
                              'gps_accuracy'  => $s->gps_accuracy !== null ? round((float) $s->gps_accuracy) : null,
                              'is_manual'     => (bool) $s->is_manual_admin,
                              'manual_by'     => $s->manualInputBy?->name ?? '',
                              'manual_at'     => $s->manual_input_at ? $s->manual_input_at->timezone('Asia/Jakarta')->format('d M Y, H:i') . ' WIB' : '',
                          ];
                        @endphp
                        <span class="shift-pill {{ $shiftClass }}"
                              style="{{ $pillStyle }} cursor: pointer;"
                              title="{{ $badgeTitle }}"
                              onclick='openScheduleDetailModal(@json($detailPayload))'>
                          {{ $badgeShort }}
                          @if($s->status !== 'dijadwalkan')
                            <span class="status-dot {{ $s->status }}" title="Status: {{ ucfirst($s->status) }}"></span>
                          @endif
                        </span>
                      @endforeach
                    @else
                      @foreach ($daySchedules as $s)
                        @php
                          $statusLabels = [
                            'hadir'       => ['label' => 'Hadir', 'icon' => 'fa-check', 'class' => 'presence-hadir'],
                            'alpha'       => ['label' => 'Alpha', 'icon' => 'fa-times', 'class' => 'presence-alpha'],
                            'izin'        => ['label' => 'Izin',  'icon' => 'fa-calendar-minus', 'class' => 'presence-izin'],
                            'sakit'       => ['label' => 'Sakit', 'icon' => 'fa-medkit', 'class' => 'presence-sakit'],
                            'libur'       => ['label' => 'Libur', 'icon' => 'fa-mug-hot', 'class' => 'presence-libur'],
                            'training'    => ['label' => 'Training', 'icon' => 'fa-user-graduate', 'class' => 'presence-dijadwalkan'],
                            'dijadwalkan' => ['label' => 'Jadwal', 'icon' => 'fa-clock', 'class' => 'presence-dijadwalkan'],
                          ];
                          $st = $statusLabels[$s->status] ?? $statusLabels['hadir'];
                          $badgeTitle = "Presensi: " . ucfirst($s->status) . ($s->keterangan ? " ({$s->keterangan})" : '');
                          $jamSchedule = ($s->jam_mulai && $s->jam_selesai) ? (substr($s->jam_mulai, 0, 5) . ' - ' . substr($s->jam_selesai, 0, 5)) : 'Jam Reguler';
                          $lateText = '-';
                          if ($s->presensi_at && $s->jam_mulai && in_array($s->status, ['hadir', 'training'], true)) {
                              $diffMin = $s->late_minutes !== null
                                  ? (int) $s->late_minutes
                                  : \App\Models\ShiftTemplate::computeLateMinutes(
                                      $s->tanggal->format('Y-m-d'),
                                      $s->jam_mulai,
                                      $s->presensi_at,
                                      (int) ($s->grace_period_menit ?? 0),
                                      $s->jam_selesai
                                  );
                              $lateText = $diffMin > 0 ? ("Telat {$diffMin} menit") : 'Tepat Waktu';
                          }
                          $detailPayload = [
                              'id'            => $s->id,
                              'operator_name' => $operator->user->short_name ?? $operator->user->name,
                              'tanggal_indo'  => $formattedIndo,
                              'shift_ke'      => 1,
                              'kode_shift'    => $s->resolvedCode(),
                              'shift_label'   => 'Jam Reguler',
                              'jam_jadwal'    => $jamSchedule,
                              'status'        => $s->status,
                              'keterangan'    => $s->keterangan ?? '',
                              'presensi_at'   => $s->presensi_at ? $s->presensi_at->timezone('Asia/Jakarta')->format('d M Y, H:i:s') . ' WIB' : '-',
                              'jam_masuk_val' => $s->presensi_at ? $s->presensi_at->timezone('Asia/Jakarta')->format('H:i') : '',
                              'late_text'     => $lateText,
                              'foto_url'      => $s->foto_bukti ? route('storage.file', ['path' => $s->foto_bukti]) : '',
                              'lat'           => $s->presensi_lat !== null ? number_format((float) $s->presensi_lat, 6, '.', '') : '',
                              'lng'           => $s->presensi_lng !== null ? number_format((float) $s->presensi_lng, 6, '.', '') : '',
                              'distance_m'    => $s->presensi_distance_m,
                              'gps_accuracy'  => $s->gps_accuracy !== null ? round((float) $s->gps_accuracy) : null,
                              'is_manual'     => (bool) $s->is_manual_admin,
                              'manual_by'     => $s->manualInputBy?->name ?? '',
                              'manual_at'     => $s->manual_input_at ? $s->manual_input_at->timezone('Asia/Jakarta')->format('d M Y, H:i') . ' WIB' : '',
                          ];
                        @endphp
                        <span class="presence-badge {{ $st['class'] }}"
                              style="cursor: pointer;"
                              title="{{ $badgeTitle }}"
                              onclick='openScheduleDetailModal(@json($detailPayload))'>
                          <i class="fas {{ $st['icon'] }} mr-1" style="font-size: 9px;"></i>{{ $st['label'] }}
                        </span>
                      @endforeach
                    @endif
                  @endif
                </td>
              @endforeach
            </tr>
            @empty
            <tr>
              <td colspan="{{ count($days) + 1 }}" class="text-center text-muted py-5">
                <i class="fas fa-user-slash fa-2x mb-2 text-muted"></i>
                <div>Belum ada operator terdaftar di outlet ini.</div>
              </td>
            </tr>
            @endforelse
          </tbody>
        </table>
      </div>

      {{-- Legend Status & Shift --}}
      <div class="px-4 py-3 border-top d-flex align-items-center justify-content-between flex-wrap" style="font-size: 11.5px; background: #f8fafc; gap: 12px;">
        <div class="d-flex align-items-center flex-wrap" style="gap: 12px;">
          @if ($isShift)
            <span class="font-weight-bold text-muted text-uppercase" style="font-size: 10.5px;">Shift:</span>
            @foreach ($shiftConfig['shifts'] ?? [] as $shiftNum => $sc)
              <span class="status-badge-legend" style="background: var(--shift-{{ $shiftNum }}-bg); color: var(--shift-{{ $shiftNum }}-text); border: 1px solid var(--shift-{{ $shiftNum }}-border);">
                {{ $sc['badge_short'] ?? $shiftNum }} = {{ $sc['nama'] }} ({{ $sc['jam_label'] }})
              </span>
            @endforeach
          @else
            <span class="status-badge-legend" style="background: #e0f2fe; color: #0369a1; border: 1px solid #bae6fd;">
              <i class="fas fa-business-time mr-1"></i> Jam Kerja Operasional Penuh (Non-Shift)
            </span>
          @endif
        </div>

        <div class="d-flex align-items-center flex-wrap" style="gap: 8px;">
          <span class="font-weight-bold text-muted text-uppercase" style="font-size: 10.5px;">Status:</span>
          <span class="status-badge-legend" style="background: #ecfdf5; color: #047857;"><i class="fas fa-circle text-success mr-1" style="font-size: 8px;"></i> Hadir</span>
          <span class="status-badge-legend" style="background: #fee2e2; color: #b91c1c;"><i class="fas fa-circle text-danger mr-1" style="font-size: 8px;"></i> Alpha</span>
          <span class="status-badge-legend" style="background: #fef3c7; color: #d97706;"><i class="fas fa-circle text-warning mr-1" style="font-size: 8px;"></i> Izin</span>
          <span class="status-badge-legend" style="background: #eff6ff; color: #2563eb;"><i class="fas fa-circle text-primary mr-1" style="font-size: 8px;"></i> Sakit</span>
          <span class="status-badge-legend" style="background: #e0f2fe; color: #0369a1;"><i class="fas fa-circle text-info mr-1" style="font-size: 8px;"></i> Libur</span>
        </div>
      </div>
    </div>

    {{-- ======== REKAP KEHADIRAN BULAN INI ======== --}}
    <div class="panel" style="border-radius: 20px; overflow: hidden; border: 1px solid #e2e8f0; box-shadow: 0 4px 20px rgba(0,0,0,0.03);">
      <div class="panel-head px-4 py-3" style="background: #ffffff; border-bottom: 1px solid #f1f5f9;">
        <div class="panel-title font-weight-bold" style="font-size: 16px; color: #0f172a;">
          <i class="fas fa-chart-pie mr-2 text-primary"></i>Rekap Kehadiran Bulan Ini
        </div>
      </div>
      <div class="table-responsive">
        <table class="table table-hover mb-0">
          <thead>
            <tr style="background: #f8fafc;">
              <th style="font-size: 11px; text-transform: uppercase; color: #475569; padding: 12px 16px;">Operator</th>
              <th class="text-center" style="font-size: 11px; text-transform: uppercase; color: #475569;">Dijadwalkan</th>
              <th class="text-center" style="font-size: 11px; text-transform: uppercase; color: #475569;">Hadir</th>
              <th class="text-center" style="font-size: 11px; text-transform: uppercase; color: #475569;">Alpha</th>
              <th class="text-center" style="font-size: 11px; text-transform: uppercase; color: #475569;">Izin</th>
              <th class="text-center" style="font-size: 11px; text-transform: uppercase; color: #475569;">Sakit</th>
              <th class="text-center" style="font-size: 11px; text-transform: uppercase; color: #475569;">% Hadir</th>
            </tr>
          </thead>
          <tbody>
            @forelse ($operators as $op)
              @php $recap = $attendanceRecaps->get($op->id); @endphp
              <tr>
                <td style="font-size: 13px; font-weight: 700; color: #1e293b; padding: 12px 16px;">
                  {{ $op->user->name ?? '-' }}
                </td>
                <td class="text-center font-weight-bold" style="font-size: 13px;">{{ $recap->total_dijadwalkan ?? 0 }}</td>
                <td class="text-center font-weight-bold" style="font-size: 13px; color: #15803d;">{{ $recap->total_hadir ?? 0 }}</td>
                <td class="text-center font-weight-bold" style="font-size: 13px; color: #dc2626;">{{ $recap->total_alpha ?? 0 }}</td>
                <td class="text-center font-weight-bold" style="font-size: 13px; color: #d97706;">{{ $recap->total_izin ?? 0 }}</td>
                <td class="text-center font-weight-bold" style="font-size: 13px; color: #2563eb;">{{ $recap->total_sakit ?? 0 }}</td>
                <td class="text-center" style="font-size: 13px;">
                  @if (($recap->total_dijadwalkan ?? 0) > 0)
                    <span class="badge badge-success px-2 py-1" style="border-radius: 6px; font-size: 12px;">
                      {{ round(($recap->total_hadir ?? 0) / $recap->total_dijadwalkan * 100, 1) }}%
                    </span>
                  @else
                    <span class="text-muted">–</span>
                  @endif
                </td>
              </tr>
            @empty
              <tr><td colspan="7" class="text-center text-muted py-4" style="font-size: 13px;">Belum ada data rekap.</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </div>

  </div>

  @if (!$isInvestor)
  {{-- ======== PANEL KANAN: TAMBAH SINGLE & BULK GENERATOR ======== --}}
  <div class="col-lg-4">
    
    @if ($isShift)
      {{-- Shortcut Card Generate 1 Bulan (Hanya untuk Cabang Bershift) --}}
      <div class="panel" style="border-radius: 20px; background: linear-gradient(145deg, #f0fdf4 0%, #ecfdf5 100%); border: 1px solid #a7f3d0; box-shadow: 0 4px 20px rgba(0,0,0,0.03); padding: 22px;">
        <div class="d-flex align-items-center mb-2" style="gap: 10px;">
          <div style="width: 36px; height: 36px; border-radius: 10px; background: #10b981; color: #ffffff; display: flex; align-items: center; justify-content: center; font-size: 16px;">
            <i class="fas fa-magic"></i>
          </div>
          <div>
            <h6 class="mb-0 font-weight-bold" style="color: #064e3b; font-size: 14px;">Generator Pola Shift</h6>
            <small style="color: #047857;">Buat jadwal rotasi 1 bulan dalam 1 klik</small>
          </div>
        </div>

        <p style="font-size: 12px; color: #065f46; margin: 12px 0 16px;">
          Gunakan generator otomatis untuk menerapkan pola kerja rotasi shift (misal: 2 hari Shift 1, 2 hari Shift 2, 1 hari libur) untuk cabang <strong>{{ $selectedShop->nama }}</strong>.
        </p>

        @if ($isLockedShiftForUser)
          <button type="button" class="btn btn-block font-weight-bold" disabled style="background: #64748b; color: #ffffff; border-radius: 10px; padding: 10px; font-size: 13px;">
            <i class="fas fa-lock mr-1"></i> Terkunci (Payroll Final)
          </button>
        @else
          <button type="button" class="btn btn-block font-weight-bold" data-toggle="modal" data-target="#modalBulkPattern" style="background: #047857; color: #ffffff; border-radius: 10px; padding: 10px; font-size: 13px;">
            <i class="fas fa-calendar-plus mr-1"></i> Buka Wizard Pola Bulk
          </button>
        @endif
      </div>
    @else
      {{-- Form Pencatatan Presensi Harian untuk Cabang Non-Shift --}}
      <div class="panel mb-4" style="border-radius: 20px; background: #ffffff; border: 1px solid #e2e8f0; box-shadow: 0 4px 20px rgba(0,0,0,0.03); padding: 22px;">
        <div class="panel-title font-weight-bold mb-3" style="font-size: 15px; color: #0f172a;">
          <i class="fas fa-calendar-check text-primary mr-1"></i> Catat Presensi Harian
        </div>
        
        <form method="POST" action="{{ route('shift-schedules.store') }}">
          @csrf
          <input type="hidden" name="shop_id" value="{{ $selectedShopId }}">
          <input type="hidden" name="shift_ke" value="1">
          
          <div class="form-group mb-3">
            <label style="font-size: 11px; font-weight: 700; color: #64748b; text-transform: uppercase;">Operator</label>
            <select name="operator_id" class="form-control form-control-sm font-weight-bold" style="border-radius: 10px;" required>
              <option value="">-- Pilih Operator --</option>
              @foreach ($operators as $op)
                <option value="{{ $op->id }}">{{ $op->user->name ?? $op->id }}</option>
              @endforeach
            </select>
          </div>

          <div class="form-group mb-3">
            <label style="font-size: 11px; font-weight: 700; color: #64748b; text-transform: uppercase;">
              Tanggal <small class="text-muted">(DD/MM/YYYY)</small>
            </label>
            <input type="date" name="tanggal" class="form-control form-control-sm font-weight-bold" style="border-radius: 10px;" required value="{{ now()->format('Y-m-d') }}">
            <small class="text-muted d-block mt-1">Hari ini: {{ now()->translatedFormat('d F Y') }}</small>
          </div>

          <div class="form-group mb-3">
            <label style="font-size: 11px; font-weight: 700; color: #64748b; text-transform: uppercase;">Status Kehadiran</label>
            <select name="status" class="form-control form-control-sm font-weight-bold" style="border-radius: 10px;" required>
              <option value="hadir">Hadir (Masuk Kerja Penuh)</option>
              <option value="alpha">Alpha (Tidak Hadir)</option>
              <option value="izin">Izin</option>
              <option value="sakit">Sakit</option>
              <option value="libur">Libur / Diliburkan</option>
              <option value="dijadwalkan">Terjadwal</option>
            </select>
          </div>

          <div class="form-group mb-3">
            <label style="font-size: 11px; font-weight: 700; color: #64748b; text-transform: uppercase;">Keterangan (opsional)</label>
            <input type="text" name="keterangan" class="form-control form-control-sm" style="border-radius: 10px;" placeholder="Contoh: Sakit flu / Izin dinas...">
          </div>

          @if ($isLockedShiftForUser)
            <button type="button" class="btn btn-block font-weight-bold" disabled style="background: #64748b; color: #ffffff; border-radius: 10px; padding: 10px; font-size: 13px;">
              <i class="fas fa-lock mr-1"></i> Terkunci (Payroll Final)
            </button>
          @else
            <button type="submit" class="btn btn-block font-weight-bold" style="background: #2563eb; color: #ffffff; border-radius: 10px; padding: 10px; font-size: 13px;">
              <i class="fas fa-save mr-1"></i> Simpan Presensi
            </button>
          @endif
        </form>
      </div>

      {{-- Information Card Sistem Jam Kerja Reguler --}}
      <div class="panel" style="border-radius: 20px; background: #f8fafc; border: 1px solid #e2e8f0; box-shadow: 0 4px 20px rgba(0,0,0,0.02); padding: 22px;">
        <div class="d-flex align-items-center mb-2" style="gap: 10px;">
          <div style="width: 36px; height: 36px; border-radius: 10px; background: #e0f2fe; color: #0284c7; display: flex; align-items: center; justify-content: center; font-size: 16px;">
            <i class="fas fa-business-time"></i>
          </div>
          <div>
            <h6 class="mb-0 font-weight-bold" style="color: #0f172a; font-size: 14px;">Jam Kerja Reguler</h6>
            <small class="text-muted">Cabang Non-Shift</small>
          </div>
        </div>

        <p style="font-size: 12.5px; color: #475569; line-height: 1.5; margin: 12px 0 0;">
          Cabang <strong>{{ $selectedShop?->nama ?? '-' }}</strong> beroperasi dengan sistem kerja normal / harian biasa (satu jam kerja operasional penuh per hari) tanpa pembagian slot rotasi shift.
        </p>
        <div class="mt-3 p-2 text-center" style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 8px; font-size: 11.5px; color: #64748b;">
          <i class="fas fa-check-circle text-success mr-1"></i> Pencatatan kehadiran dicatat langsung per hari
        </div>
      </div>
    @endif

  </div>
  @endif
</div>

@if (!$isInvestor)
{{-- =========================================================================
     MODAL 1: QUICK ASSIGN / PRESENSI CEPAT
     ========================================================================= --}}
<div class="modal fade" id="modalQuickAssign" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered" style="max-width: 460px;" role="document">
    <div class="modal-content" style="border-radius: 18px; border: none; overflow: hidden; box-shadow: 0 20px 40px rgba(0,0,0,0.15);">
      <div class="modal-header px-4 py-3" style="background: {{ $isShift ? '#f0fdf4' : '#eff6ff' }}; border-bottom: 1px solid {{ $isShift ? '#d1fae5' : '#dbeafe' }};">
        <div>
          <h6 class="modal-title font-weight-bold mb-0" style="font-size: 14px; color: {{ $isShift ? '#065f46' : '#1e40af' }};">
            <i class="fas {{ $isShift ? 'fa-user-clock' : 'fa-calendar-check' }} mr-1"></i> 
            {{ $isShift ? 'Quick Assign Shift' : 'Catat Presensi Harian' }}
          </h6>
          <small class="text-muted" id="quick-assign-subtitle">-</small>
        </div>
        <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
      </div>

      <form method="POST" action="{{ route('shift-schedules.store') }}">
        @csrf
        <input type="hidden" name="shop_id" value="{{ $selectedShopId }}">
        <input type="hidden" name="operator_id" id="qa-operator-id">
        <input type="hidden" name="tanggal" id="qa-tanggal">

        <div class="modal-body p-4">
          @if ($isShift)
            @php
              $activeShiftTemplates = ($shiftTemplates ?? collect())->where('is_active', true)->values();
              $firstTpl = $activeShiftTemplates->first();
              $firstStart = $firstTpl ? substr((string) $firstTpl->jam_mulai, 0, 5) : (!empty($shiftConfig['shifts'][1]['jam_mulai']) ? substr($shiftConfig['shifts'][1]['jam_mulai'], 0, 5) : '06:00');
              $firstEnd = $firstTpl ? substr((string) $firstTpl->jam_selesai, 0, 5) : (!empty($shiftConfig['shifts'][1]['jam_selesai']) ? substr($shiftConfig['shifts'][1]['jam_selesai'], 0, 5) : '14:00');
            @endphp
            <input type="hidden" name="shift_template_id" id="qa-shift-template-id" value="{{ $firstTpl?->id ?? '' }}">
            <input type="hidden" name="shift_ke" id="qa-shift-ke" value="{{ $firstTpl?->shift_ke ?? 1 }}">

            <div class="d-flex justify-content-between align-items-center mb-2">
              <label style="font-size: 11px; font-weight: 700; color: #64748b; text-transform: uppercase;" class="mb-0">Pilih Shift Kerja</label>
              <a href="javascript:void(0)" onclick="$('#modalQuickAssign').modal('hide'); $('#modalManageShiftTemplates').modal('show');" style="font-size: 11.5px; font-weight: 700; color: #0f766e;">
                <i class="fas fa-sliders-h mr-1"></i>Kelola Master Shift
              </a>
            </div>
            
            <div class="d-flex flex-column" style="gap: 8px; max-height: 290px; overflow-y: auto; padding-right: 2px;">
              @if ($activeShiftTemplates->isNotEmpty())
                @foreach ($activeShiftTemplates as $tpl)
                  @php
                    $tStart = substr((string) $tpl->jam_mulai, 0, 5);
                    $tEnd = substr((string) $tpl->jam_selesai, 0, 5);
                    $durText = rtrim(rtrim(number_format((float) $tpl->durasi_jam, 2, '.', ''), '0'), '.');
                    $tColor = $tpl->warna ?: '#15803d';
                  @endphp
                  <label class="btn-shift-option mb-0">
                    <div class="d-flex align-items-center" style="gap: 10px;">
                      <input type="radio" name="_qa_shift_choice" value="{{ $tpl->id }}"
                             data-template-id="{{ $tpl->id }}"
                             data-shift-ke="{{ $tpl->shift_ke ?? 1 }}"
                             data-jam-mulai="{{ $tStart }}"
                             data-jam-selesai="{{ $tEnd }}"
                             {{ $loop->first ? 'checked' : '' }}
                             onchange="if(this.checked){ document.getElementById('qa-shift-template-id').value = this.dataset.templateId || ''; document.getElementById('qa-shift-ke').value = this.dataset.shiftKe || '1'; document.getElementById('qa-jam-mulai').value = this.dataset.jamMulai || ''; document.getElementById('qa-jam-selesai').value = this.dataset.jamSelesai || ''; }">
                      <div>
                        <div style="font-weight: 700; color: {{ $tColor }}; font-size: 13px;">{{ $tpl->nama }}</div>
                        <small class="text-muted">{{ $tStart }} - {{ $tEnd }} WIB ({{ $durText }} Jam){{ $tpl->grace_period_menit > 0 ? ' • Tol. ' . $tpl->grace_period_menit . 'm' : '' }}</small>
                      </div>
                    </div>
                    <div class="d-flex align-items-center" style="gap: 6px;">
                      <span class="badge px-2 py-1" style="background: {{ $tColor }}; color: #ffffff; border-radius: 6px;">{{ $tpl->kode }}</span>
                      <button type="button" class="btn btn-xs btn-outline-secondary py-0 px-1" title="Edit {{ $tpl->nama }}"
                              data-id="{{ $tpl->id }}"
                              data-kode="{{ $tpl->kode }}"
                              data-nama="{{ $tpl->nama }}"
                              data-shift-ke="{{ (int) ($tpl->shift_ke ?? 1) }}"
                              data-jam-mulai="{{ $tStart }}"
                              data-jam-selesai="{{ $tEnd }}"
                              data-grace="{{ (int) $tpl->grace_period_menit }}"
                              data-warna="{{ $tColor }}"
                              data-urutan="{{ (int) $tpl->urutan }}"
                              onclick="event.preventDefault(); event.stopPropagation(); $('#modalQuickAssign').modal('hide'); $('#modalManageShiftTemplates').modal('show'); fillShiftTemplateEditFromBtn(this);">
                        <i class="fas fa-pen" style="font-size: 10px;"></i>
                      </button>
                    </div>
                  </label>
                @endforeach
              @else
                @foreach ($shiftConfig['shifts'] ?? [] as $shiftNum => $sc)
                  @php
                    $defaultStart = !empty($sc['jam_mulai']) ? substr($sc['jam_mulai'], 0, 5) : '';
                    $defaultEnd = !empty($sc['jam_selesai']) ? substr($sc['jam_selesai'], 0, 5) : '';
                  @endphp
                  <label class="btn-shift-option mb-0">
                    <div class="d-flex align-items-center" style="gap: 10px;">
                      <input type="radio" name="_qa_shift_choice" value="{{ $shiftNum }}" data-shift-ke="{{ $shiftNum }}" data-jam-mulai="{{ $defaultStart }}" data-jam-selesai="{{ $defaultEnd }}" {{ $loop->first ? 'checked' : '' }} onchange="if(this.checked){ document.getElementById('qa-shift-ke').value = this.dataset.shiftKe || '1'; document.getElementById('qa-jam-mulai').value = this.dataset.jamMulai || ''; document.getElementById('qa-jam-selesai').value = this.dataset.jamSelesai || ''; }">
                      <div>
                        <div style="font-weight: 700; color: #15803d; font-size: 13px;">{{ $sc['nama'] }}</div>
                        <small class="text-muted">{{ $sc['jam_label'] }}</small>
                      </div>
                    </div>
                    <span class="badge badge-success px-2 py-1" style="border-radius: 6px;">{{ $sc['badge'] }}</span>
                  </label>
                @endforeach
              @endif
            </div>

            <div class="form-row mt-3">
              <div class="col-6 pr-2">
                <label style="font-size: 11px; font-weight: 700; color: #64748b; text-transform: uppercase;">Jam Mulai (Opsional)</label>
                <input type="time" id="qa-jam-mulai" name="jam_mulai" class="form-control form-control-sm font-weight-bold" style="border-radius: 8px; min-width: 0; font-size: 13px;" value="{{ $firstStart }}">
              </div>
              <div class="col-6 pl-2">
                <label style="font-size: 11px; font-weight: 700; color: #64748b; text-transform: uppercase;">Jam Selesai (Opsional)</label>
                <input type="time" id="qa-jam-selesai" name="jam_selesai" class="form-control form-control-sm font-weight-bold" style="border-radius: 8px; min-width: 0; font-size: 13px;" value="{{ $firstEnd }}">
              </div>
            </div>

            <div class="form-group mt-3 mb-0">
              <label style="font-size: 11px; font-weight: 700; color: #64748b; text-transform: uppercase;">Status Kehadiran</label>
              <select name="status" class="form-control form-control-sm font-weight-bold" style="border-radius: 8px;">
                <option value="dijadwalkan">Dijadwalkan (Standar)</option>
                <option value="hadir">Hadir</option>
                <option value="alpha">Alpha</option>
                <option value="izin">Izin</option>
                <option value="sakit">Sakit</option>
                <option value="libur">Libur / Diliburkan</option>
              </select>
            </div>
          @else
            <input type="hidden" name="shift_ke" value="1">
            <label style="font-size: 11px; font-weight: 700; color: #64748b; text-transform: uppercase;" class="mb-2">Status Kehadiran Hari Ini</label>
            
            <div class="d-flex flex-column" style="gap: 8px;">
              <label class="btn-shift-option mb-0 p-2">
                <div class="d-flex align-items-center" style="gap: 10px;">
                  <input type="radio" name="status" value="hadir" checked>
                  <span style="font-weight: 700; color: #15803d; font-size: 13px;"><i class="fas fa-check text-success mr-1"></i> Hadir</span>
                </div>
                <span class="badge badge-success px-2 py-1" style="border-radius: 6px;">Masuk</span>
              </label>

              <label class="btn-shift-option mb-0 p-2">
                <div class="d-flex align-items-center" style="gap: 10px;">
                  <input type="radio" name="status" value="alpha">
                  <span style="font-weight: 700; color: #dc2626; font-size: 13px;"><i class="fas fa-times text-danger mr-1"></i> Alpha</span>
                </div>
                <span class="badge badge-danger px-2 py-1" style="border-radius: 6px;">Tidak Hadir</span>
              </label>

              <label class="btn-shift-option mb-0 p-2">
                <div class="d-flex align-items-center" style="gap: 10px;">
                  <input type="radio" name="status" value="izin">
                  <span style="font-weight: 700; color: #d97706; font-size: 13px;"><i class="fas fa-calendar-minus text-warning mr-1"></i> Izin</span>
                </div>
                <span class="badge badge-warning px-2 py-1" style="border-radius: 6px; color: #ffffff;">Izin</span>
              </label>

              <label class="btn-shift-option mb-0 p-2">
                <div class="d-flex align-items-center" style="gap: 10px;">
                  <input type="radio" name="status" value="sakit">
                  <span style="font-weight: 700; color: #2563eb; font-size: 13px;"><i class="fas fa-medkit text-primary mr-1"></i> Sakit</span>
                </div>
                <span class="badge badge-primary px-2 py-1" style="border-radius: 6px;">Sakit</span>
              </label>

              <label class="btn-shift-option mb-0 p-2">
                <div class="d-flex align-items-center" style="gap: 10px;">
                  <input type="radio" name="status" value="libur">
                  <span style="font-weight: 700; color: #0284c7; font-size: 13px;"><i class="fas fa-mug-hot text-info mr-1"></i> Libur / Diliburkan</span>
                </div>
                <span class="badge badge-info px-2 py-1" style="border-radius: 6px;">Libur</span>
              </label>

              <label class="btn-shift-option mb-0 p-2">
                <div class="d-flex align-items-center" style="gap: 10px;">
                  <input type="radio" name="status" value="dijadwalkan">
                  <span style="font-weight: 700; color: #475569; font-size: 13px;"><i class="fas fa-clock text-secondary mr-1"></i> Terjadwal</span>
                </div>
                <span class="badge badge-secondary px-2 py-1" style="border-radius: 6px;">Rencana</span>
              </label>
            </div>
          @endif

          <div class="form-group mt-3 mb-0">
            <label style="font-size: 11px; font-weight: 700; color: #64748b; text-transform: uppercase;">Keterangan</label>
            <input type="text" name="keterangan" class="form-control form-control-sm" style="border-radius: 8px;" placeholder="Opsional...">
          </div>
          @if (!empty($isPayrollFinalLocked) && $isSuperAdminShift)
            <div class="alert alert-warning mt-3 mb-0 py-2 px-3">
              <div class="custom-control custom-checkbox">
                <input type="checkbox" class="custom-control-input" id="qa-confirm-override" name="confirm_payroll_override" value="1" required>
                <label class="custom-control-label font-weight-bold text-dark" for="qa-confirm-override" style="font-size: 11.5px;">
                  Konfirmasi Override Periode Terkunci (Audit Log)
                </label>
              </div>
            </div>
          @endif
        </div>

        <div class="modal-footer px-4 py-3" style="background: #f8fafc; border-top: 1px solid #f1f5f9;">
          <button type="button" class="btn btn-light btn-sm" style="border-radius: 8px;" data-dismiss="modal">Batal</button>
          <button type="submit" class="btn btn-success btn-sm font-weight-bold" style="border-radius: 8px; padding: 6px 18px;">
            <i class="fas fa-check mr-1"></i> Simpan
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

{{-- =========================================================================
     MODAL 2: DETAIL PRESENSI + EDIT / ABSEN MANUAL ADMIN
     ========================================================================= --}}
<div class="modal fade" id="modalEditSchedule" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
    <div class="modal-content" style="border-radius: 18px; border: none; overflow: hidden; box-shadow: 0 20px 40px rgba(0,0,0,0.15);">
      <div class="modal-header px-4 py-3" style="background: #14261b; color: #ffffff;">
        <div>
          <h6 class="modal-title font-weight-bold mb-0" style="font-size: 15px; color: #ffffff;">
            <i class="fas fa-clipboard-check mr-1 text-warning"></i> Detail Presensi &amp; Jadwal Shift
          </h6>
          <small style="color: #a7f3d0;" id="edit-schedule-subtitle">-</small>
        </div>
        <button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button>
      </div>

      <div class="modal-body p-4">
        <div class="row">
          <div class="col-md-5 mb-3 mb-md-0">
            <div class="p-3 rounded border h-100" style="background: #f8fafc; font-size: 12px;">
              <div class="d-flex justify-content-between align-items-center mb-2">
                <strong class="text-dark">Data Kehadiran &amp; GPS</strong>
                <span id="detail-manual-badge" class="badge badge-dark d-none"><i class="fas fa-user-shield mr-1"></i>Input Manual Admin</span>
              </div>
              <div class="mb-1"><strong>Kode / Jam:</strong> <span id="detail-kode-jam">-</span></div>
              <div class="mb-1"><strong>Waktu Masuk:</strong> <span id="detail-waktu-masuk">-</span></div>
              <div class="mb-1"><strong>Ketepatan:</strong> <span id="detail-late-badge" class="badge badge-light border">-</span></div>
              <div class="mb-2"><strong>GPS / Jarak:</strong> <span id="detail-gps-info">-</span></div>
              <div id="detail-manual-audit" class="mb-2 text-info d-none" style="font-size: 11px;"></div>

              <div id="detail-foto-wrap" class="d-none mt-2">
                <div class="d-flex align-items-center justify-content-center rounded overflow-hidden" style="aspect-ratio: 1 / 1; background: #0f172a; cursor: zoom-in;" onclick="openProofLightbox(document.getElementById('detail-foto-img').src, $('#edit-schedule-subtitle').text())">
                  <img id="detail-foto-img" src="" alt="Bukti Presensi" style="width: 100%; height: 100%; object-fit: contain;">
                </div>
                <small class="text-muted d-block text-center mt-1">Klik foto untuk perbesar penuh</small>
              </div>
              <div id="detail-foto-empty" class="text-center py-4 rounded border bg-white text-muted mt-2">
                Belum ada foto bukti presensi
              </div>
            </div>
          </div>

          <div class="col-md-7">
            @if(!$isInvestor)
              <form id="formUpdateSchedule" method="POST" action="" enctype="multipart/form-data">
                @csrf
                @method('PUT')

                <div class="p-2 px-3 mb-3 rounded border" style="background: #f0fdf4; border-color: #bbf7d0 !important;">
                  <label class="mb-0 d-flex align-items-center font-weight-bold text-dark" style="cursor: pointer; font-size: 12.5px; gap: 8px;">
                    <input type="checkbox" name="is_manual_admin" id="edit-is-manual-admin" value="1">
                    <span><i class="fas fa-user-shield text-success mr-1"></i> Input / Verifikasi Absen Manual (Admin)</span>
                  </label>
                  <small class="text-muted d-block mt-1" style="font-size: 11px;">Gunakan jika HP operator mati atau terkendala GPS. Alasan wajib diisi.</small>
                </div>

                <div class="form-row">
                  <div class="form-group col-md-7 mb-3">
                    <label style="font-size: 11px; font-weight: 700; color: #64748b; text-transform: uppercase;">Status Kehadiran</label>
                    <select name="status" id="edit-status-select" class="form-control form-control-sm font-weight-bold" style="border-radius: 8px;">
                      <option value="dijadwalkan">{{ $isShift ? 'Dijadwalkan (Standar)' : 'Terjadwal' }}</option>
                      <option value="hadir">Hadir</option>
                      <option value="izin">Izin</option>
                      <option value="sakit">Sakit</option>
                      <option value="alpha">Alpha (Tidak Hadir)</option>
                      <option value="training">Training</option>
                      <option value="libur">Libur / Diliburkan</option>
                    </select>
                  </div>
                  <div class="form-group col-md-5 mb-3">
                    <label style="font-size: 11px; font-weight: 700; color: #64748b; text-transform: uppercase;">Jam Masuk Manual (Opsional)</label>
                    <input type="time" name="jam_masuk_manual" id="edit-jam-masuk-input" class="form-control form-control-sm" style="border-radius: 8px;">
                  </div>
                </div>

                <div class="form-group mb-3">
                  <label style="font-size: 11px; font-weight: 700; color: #64748b; text-transform: uppercase;">Alasan / Catatan <span id="edit-ket-req" class="text-danger d-none">*</span></label>
                  <input type="text" name="keterangan" id="edit-keterangan-input" class="form-control form-control-sm" style="border-radius: 8px;" placeholder="Contoh: HP operator mati / kendala GPS...">
                </div>

                <div class="form-group mb-3">
                  <label style="font-size: 11px; font-weight: 700; color: #64748b; text-transform: uppercase;">Upload Foto Bukti Cadangan (Opsional)</label>
                  <input type="file" name="foto_bukti" class="form-control-file" accept="image/jpeg,image/png,image/jpg" style="font-size: 12px;">
                </div>

                @if ($isLockedShiftForUser)
                  <div class="alert alert-dark py-2 px-3 mb-0" style="font-size: 12px; border-radius: 8px;">
                    <i class="fas fa-lock mr-1 text-warning"></i> <strong>Periode Terkunci (Payroll Final):</strong> Perubahan dan penghapusan data presensi dinonaktifkan.
                  </div>
                @else
                  @if (!empty($isPayrollFinalLocked) && $isSuperAdminShift)
                    <div class="alert alert-warning py-2 px-3 mb-3" style="border-radius: 8px;">
                      <div class="custom-control custom-checkbox">
                        <input type="checkbox" class="custom-control-input" id="edit-confirm-override" name="confirm_payroll_override" value="1" required>
                        <label class="custom-control-label font-weight-bold text-dark" for="edit-confirm-override" style="font-size: 11.5px;">
                          Konfirmasi Override Periode Terkunci (Audit Log)
                        </label>
                      </div>
                    </div>
                  @endif
                  <div class="d-flex justify-content-between pt-2 border-top">
                    <button type="button" class="btn btn-outline-danger btn-sm" style="border-radius: 8px;" onclick="submitDeleteSchedule()">
                      <i class="fas fa-trash-alt"></i> Hapus
                    </button>
                    <div>
                      <button type="button" class="btn btn-light btn-sm mr-1" style="border-radius: 8px;" data-dismiss="modal">Batal</button>
                      <button type="submit" class="btn btn-primary btn-sm font-weight-bold" style="border-radius: 8px;">
                        <i class="fas fa-save mr-1"></i> Simpan
                      </button>
                    </div>
                  </div>
                @endif
              </form>

              <form id="formDeleteSchedule" method="POST" action="" style="display: none;">
                @csrf
                @method('DELETE')
              </form>
            @else
              <div class="alert alert-light border small text-muted mb-0">
                Mode Investor hanya dapat melihat detail presensi dan foto bukti.
              </div>
            @endif
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<div class="modal fade" id="modalPhotoLightbox" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
    <div class="modal-content" style="background: #0f172a; border-radius: 14px; border: 1px solid #334155;">
      <div class="modal-header border-0 py-2 px-3">
        <h6 class="modal-title text-white font-weight-bold mb-0" id="lightbox-caption" style="font-size: 13px;">Bukti Presensi</h6>
        <button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button>
      </div>
      <div class="modal-body text-center p-2">
        <img id="lightbox-img" src="" alt="Zoom Bukti Presensi" style="max-width: 100%; max-height: 78vh; object-fit: contain; border-radius: 8px;">
      </div>
    </div>
  </div>
</div>

@if ($isShift)
{{-- =========================================================================
     MODAL 3: BULK SHIFT & ROTATION PATTERN GENERATOR (HANYA UNTUK GUMELAR & SUMINGKIR)
     ========================================================================= --}}
<div class="modal fade" id="modalBulkPattern" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered" role="document">
    <div class="modal-content" style="border-radius: 20px; border: none; overflow: hidden; box-shadow: 0 25px 50px rgba(0,0,0,0.2);">
      <div class="modal-header px-4 py-3" style="background: linear-gradient(135deg, #0f766e 0%, #064e3b 100%); color: #ffffff;">
        <div>
          <h5 class="modal-title font-weight-bold mb-0" style="font-size: 16px;">
            <i class="fas fa-magic mr-1 text-warning" aria-hidden="true"></i> Generator Pola Shift 1 Bulan ({{ $selectedShop->nama }})
          </h5>
          <small style="color: #a7f3d0;">Otomatisasi pengisian jadwal kerja rotasi operator</small>
        </div>
        <button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button>
      </div>

      <form method="POST" action="{{ route('shift-schedules.bulk') }}">
        @csrf
        <input type="hidden" name="shop_id" value="{{ $selectedShopId }}">

        <div class="modal-body p-4">
          <div class="row">
            <div class="col-md-6 mb-3">
              <label style="font-size: 11px; font-weight: 700; color: #64748b; text-transform: uppercase;">Operator</label>
              <select name="operator_id" class="form-control form-control-sm font-weight-bold" style="border-radius: 8px;" required>
                <option value="">-- Pilih Operator --</option>
                @foreach ($operators as $op)
                  <option value="{{ $op->id }}">{{ $op->user->name ?? $op->id }}</option>
                @endforeach
              </select>
            </div>

            <div class="col-md-6 mb-3">
              <label style="font-size: 11px; font-weight: 700; color: #64748b; text-transform: uppercase;">Bulan Target</label>
              <input type="month" name="bulan" class="form-control form-control-sm font-weight-bold" style="border-radius: 8px;" required value="{{ $selectedMonth }}">
            </div>
          </div>

          <div class="form-group mb-3">
            <label style="font-size: 11px; font-weight: 700; color: #64748b; text-transform: uppercase;">Pilih Pola Rotasi</label>
            <select name="pola" id="bulk-pola-select" class="form-control form-control-sm font-weight-bold" style="border-radius: 8px;" onchange="togglePolaOptions(this.value)">
              <option value="2p_2s_1l">Pola Rotasi (2 Hari Shift 1, 2 Hari Shift 2, 1 Hari Libur)</option>
              @if(isset($shiftConfig['shifts'][1]))
                <option value="full_pagi">Full {{ $shiftConfig['shifts'][1]['nama'] }} (Setiap Hari)</option>
              @endif
              @if(isset($shiftConfig['shifts'][2]))
                <option value="full_siang">Full {{ $shiftConfig['shifts'][2]['nama'] }} (Setiap Hari)</option>
              @endif
              @if(isset($shiftConfig['shifts'][3]))
                <option value="full_long">Full {{ $shiftConfig['shifts'][3]['nama'] }} (Setiap Hari)</option>
              @endif
              <option value="fixed">Tetapkan 1 Nomor Shift Tertentu</option>
            </select>
          </div>

          <div class="form-group mb-3" id="fixed-shift-group" style="display: none;">
            <label style="font-size: 11px; font-weight: 700; color: #64748b; text-transform: uppercase;">Nomor Shift Tetap</label>
            <select name="shift_ke" class="form-control form-control-sm font-weight-bold" style="border-radius: 8px;">
              @foreach ($shiftConfig['shifts'] ?? [] as $sn => $sc)
                <option value="{{ $sn }}">{{ $sc['label'] }}</option>
              @endforeach
            </select>
          </div>

          <div class="p-3 mb-0" style="background: #f0fdf4; border-radius: 12px; border: 1px solid #bbf7d0;">
            <div style="font-size: 12px; font-weight: 700; color: #065f46;">
              <i class="fas fa-info-circle mr-1"></i> Standar Jam Shift Cabang {{ $selectedShop->nama }}:
            </div>
            <ul class="mb-0 mt-1 pl-3 text-muted" style="font-size: 11.5px; color: #047857 !important;">
              @foreach ($shiftConfig['shifts'] ?? [] as $sn => $sc)
                <li><strong>{{ $sc['nama'] }}:</strong> {{ $sc['jam_label'] }}</li>
              @endforeach
            </ul>
          </div>
        </div>

        <div class="modal-footer px-4 py-3 d-flex justify-content-between flex-wrap" style="background: #f8fafc; border-top: 1px solid #f1f5f9; gap: 8px;">
          @if (!empty($isPayrollFinalLocked) && $isSuperAdminShift)
            <label class="mb-0 d-flex align-items-center text-dark font-weight-bold" style="font-size: 11.5px; gap: 6px;">
              <input type="checkbox" name="confirm_payroll_override" value="1" required>
              Konfirmasi Override Periode Terkunci
            </label>
          @endif
          <div class="ml-auto">
            <button type="button" class="btn btn-light btn-sm" style="border-radius: 8px;" data-dismiss="modal">Batal</button>
            <button type="submit" class="btn btn-success btn-sm font-weight-bold" style="border-radius: 8px; padding: 8px 20px;">
              <i class="fas fa-bolt mr-1"></i> Jalankan Generator Bulk
            </button>
          </div>
        </div>
      </form>
    </div>
  </div>
</div>
@endif
@endif
@endsection

{{-- =========================================================================
     MODAL 4: KELOLA MASTER SHIFT (CRUD SHIFT TEMPLATES)
     ========================================================================= --}}
<div class="modal fade" id="modalManageShiftTemplates" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-lg" style="max-width: 940px;" role="document">
    <div class="modal-content" style="border-radius: 18px; border: none; overflow: hidden; box-shadow: 0 20px 40px rgba(0,0,0,0.18);">
      <div class="modal-header px-4 py-3" style="background: #14261b; color: #ffffff;">
        <div>
          <h6 class="modal-title font-weight-bold mb-0" style="font-size: 15px;">
            <i class="fas fa-sliders-h mr-2"></i> Kelola Master Shift Dinamis
          </h6>
          <small style="color: #bbf7d0;">Perubahan Master Shift hanya berlaku untuk jadwal baru dan tidak mengubah riwayat absensi/gaji lama.</small>
        </div>
        <button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button>
      </div>

      <div class="modal-body p-4">
        <div class="table-responsive mb-4">
          <table class="table table-sm table-bordered mb-0" style="font-size: 12.5px;">
            <thead class="thead-light">
              <tr>
                <th>Urut</th>
                <th>Kode</th>
                <th>Nama Shift</th>
                <th>Jam Kerja</th>
                <th>Durasi</th>
                <th>Toleransi Telat</th>
                <th>Status</th>
                <th style="width: 150px;">Aksi</th>
              </tr>
            </thead>
            <tbody>
              @forelse (($shiftTemplates ?? collect()) as $tpl)
                @php
                  $tStart = substr((string) $tpl->jam_mulai, 0, 5);
                  $tEnd = substr((string) $tpl->jam_selesai, 0, 5);
                @endphp
                <tr>
                  <td class="text-center font-weight-bold">{{ $tpl->urutan }}</td>
                  <td><span class="badge px-2 py-1" style="background: {{ $tpl->warna ?: '#15803d' }}; color: #fff;">{{ $tpl->kode }}</span></td>
                  <td class="font-weight-bold">{{ $tpl->nama }}</td>
                  <td class="text-nowrap">{{ $tStart }} - {{ $tEnd }}</td>
                  <td>{{ rtrim(rtrim(number_format((float) $tpl->durasi_jam, 2, '.', ''), '0'), '.') }} jam</td>
                  <td>{{ $tpl->grace_period_menit }} menit</td>
                  <td>
                    @if ($tpl->is_active)
                      <span class="badge badge-success">Aktif</span>
                    @else
                      <span class="badge badge-secondary">Nonaktif</span>
                    @endif
                  </td>
                  <td class="text-nowrap">
                    <button type="button" class="btn btn-xs btn-outline-primary font-weight-bold mr-1"
                            data-id="{{ $tpl->id }}"
                            data-kode="{{ $tpl->kode }}"
                            data-nama="{{ $tpl->nama }}"
                            data-shift-ke="{{ (int) ($tpl->shift_ke ?? 1) }}"
                            data-jam-mulai="{{ $tStart }}"
                            data-jam-selesai="{{ $tEnd }}"
                            data-grace="{{ (int) $tpl->grace_period_menit }}"
                            data-warna="{{ $tpl->warna ?: '#15803d' }}"
                            data-urutan="{{ (int) $tpl->urutan }}"
                            onclick="fillShiftTemplateEditFromBtn(this)">
                      Edit
                    </button>
                    <form method="POST" action="{{ route('shift-templates.toggle', $tpl->id) }}" class="d-inline">
                      @csrf
                      @method('PATCH')
                      <button type="submit" class="btn btn-xs {{ $tpl->is_active ? 'btn-outline-warning' : 'btn-outline-success' }} font-weight-bold">
                        {{ $tpl->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                      </button>
                    </form>
                  </td>
                </tr>
              @empty
                <tr><td colspan="8" class="text-center text-muted py-3">Belum ada data Master Shift.</td></tr>
              @endforelse
            </tbody>
          </table>
        </div>

        <form id="formShiftTemplate" method="POST" action="{{ route('shift-templates.store') }}" class="p-3" style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px;">
          @csrf
          <input type="hidden" name="_method" id="st-method" value="POST">
          <div class="d-flex justify-content-between align-items-center mb-2">
            <strong id="st-form-title" style="font-size: 13px; color: #0f172a;">Tambah Master Shift Baru</strong>
            <button type="button" id="st-reset-btn" class="btn btn-xs btn-light d-none" onclick="resetShiftTemplateForm()">Batal Edit</button>
          </div>
          <div class="form-row">
            <div class="col-md-2 mb-2">
              <label class="small font-weight-bold mb-1">Kode *</label>
              <input type="text" name="kode" id="st-kode" class="form-control form-control-sm" placeholder="S6" maxlength="20" required>
            </div>
            <div class="col-md-4 mb-2">
              <label class="small font-weight-bold mb-1">Nama Shift *</label>
              <input type="text" name="nama" id="st-nama" class="form-control form-control-sm" placeholder="Shift 6" maxlength="100" required>
            </div>
            <div class="col-md-2 mb-2">
              <label class="small font-weight-bold mb-1">Jam Mulai *</label>
              <input type="time" name="jam_mulai" id="st-jam-mulai" class="form-control form-control-sm" required>
            </div>
            <div class="col-md-2 mb-2">
              <label class="small font-weight-bold mb-1">Jam Selesai *</label>
              <input type="time" name="jam_selesai" id="st-jam-selesai" class="form-control form-control-sm" required>
            </div>
            <div class="col-md-2 mb-2">
              <label class="small font-weight-bold mb-1">Shift Ke</label>
              <input type="number" name="shift_ke" id="st-shift-ke" class="form-control form-control-sm" min="1" max="20" placeholder="Auto">
            </div>
            <div class="col-md-3 mb-2">
              <label class="small font-weight-bold mb-1">Toleransi Telat (Menit)</label>
              <input type="number" name="grace_period_menit" id="st-grace" class="form-control form-control-sm" min="0" max="180" value="0">
            </div>
            <div class="col-md-3 mb-2">
              <label class="small font-weight-bold mb-1">Warna Badge</label>
              <input type="color" name="warna" id="st-warna" class="form-control form-control-sm" value="#15803d" style="height: 31px; padding: 2px;">
            </div>
            <div class="col-md-2 mb-2">
              <label class="small font-weight-bold mb-1">Urutan</label>
              <input type="number" name="urutan" id="st-urutan" class="form-control form-control-sm" min="1" value="{{ ($shiftTemplates ?? collect())->count() + 1 }}">
            </div>
            <div class="col-md-4 mb-2 d-flex align-items-end">
              <button type="submit" class="btn btn-success btn-sm btn-block font-weight-bold">
                <i class="fas fa-save mr-1"></i> <span id="st-submit-label">Simpan Master Shift</span>
              </button>
            </div>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>

@if (!$isInvestor)
@push('scripts')
<script>
// 1. Quick Assign Modal Trigger
function openQuickAssignModal(operatorId, operatorName, dateStr, formattedIndo) {
  $('#qa-operator-id').val(operatorId);
  $('#qa-tanggal').val(dateStr);
  $('#quick-assign-subtitle').text(operatorName + ' • ' + formattedIndo);
  $('#modalQuickAssign').modal('show');
}

// 2. Detail Presensi & Edit Modal Trigger
var activeScheduleId = null;
function openProofLightbox(url, caption) {
  if (!url) return;
  document.getElementById('lightbox-img').src = url;
  document.getElementById('lightbox-caption').textContent = caption || 'Bukti Presensi';
  $('#modalPhotoLightbox').modal('show');
}

function openScheduleDetailModal(d) {
  activeScheduleId = d.id;
  var updateUrl = "{{ url('shift-schedules') }}/" + d.id;
  $('#formUpdateSchedule').attr('action', updateUrl);
  $('#formDeleteSchedule').attr('action', updateUrl);

  $('#edit-schedule-subtitle').text((d.operator_name || '-') + ' • ' + (d.tanggal_indo || '-') + ' (' + (d.kode_shift || d.shift_label || '-') + ')');
  $('#detail-kode-jam').text((d.kode_shift ? 'Kode ' + d.kode_shift + ' • ' : '') + (d.jam_jadwal || '-'));
  $('#detail-waktu-masuk').text(d.presensi_at || '-');

  var lateBadge = $('#detail-late-badge');
  lateBadge.text(d.late_text || '-');
  lateBadge.attr('class', 'badge ' + (String(d.late_text || '').indexOf('Telat') !== -1 ? 'badge-warning' : 'badge-success'));

  var gpsText = '-';
  if (d.lat && d.lng) {
    gpsText = d.lat + ', ' + d.lng;
    if (d.distance_m !== null && d.distance_m !== undefined) gpsText += ' (' + d.distance_m + ' m)';
    if (d.gps_accuracy !== null && d.gps_accuracy !== undefined) gpsText += ' ±' + d.gps_accuracy + ' m';
    gpsText += ' <a href="https://maps.google.com/?q=' + encodeURIComponent(d.lat + ',' + d.lng) + '" target="_blank" class="ml-1 font-weight-bold">(Maps)</a>';
  }
  $('#detail-gps-info').html(gpsText);

  if (d.is_manual) {
    $('#detail-manual-badge').removeClass('d-none');
    $('#detail-manual-audit').removeClass('d-none').text('Diinput oleh ' + (d.manual_by || 'Admin') + (d.manual_at ? ' pada ' + d.manual_at : ''));
  } else {
    $('#detail-manual-badge').addClass('d-none');
    $('#detail-manual-audit').addClass('d-none').text('');
  }

  if (d.foto_url) {
    $('#detail-foto-img').attr('src', d.foto_url);
    $('#detail-foto-wrap').removeClass('d-none');
    $('#detail-foto-empty').addClass('d-none');
  } else {
    $('#detail-foto-wrap').addClass('d-none');
    $('#detail-foto-empty').removeClass('d-none');
  }

  $('#edit-status-select').val(d.status || 'dijadwalkan');
  $('#edit-keterangan-input').val(d.keterangan || '');
  $('#edit-jam-masuk-input').val(d.jam_masuk_val || '');
  $('#edit-is-manual-admin').prop('checked', !!d.is_manual).trigger('change');
  $('#modalEditSchedule').modal('show');
}

$('#edit-is-manual-admin').on('change', function() {
  const checked = $(this).is(':checked');
  $('#edit-keterangan-input').prop('required', checked);
  if (checked) {
    $('#edit-ket-req').removeClass('d-none');
  } else {
    $('#edit-ket-req').addClass('d-none');
  }
});

function submitDeleteSchedule() {
  var isLocked = @json(!empty($isPayrollFinalLocked));
  var msg = isLocked
    ? 'PERINGATAN OVERRIDE: Periode ini berstatus Payroll Final. Hapus jadwal / presensi ini dan catat ke Audit Log?'
    : 'Hapus jadwal / presensi ini?';
  if (confirm(msg)) {
    $('#formDeleteSchedule').submit();
  }
}

// 3. Toggle Pola Bulk
function togglePolaOptions(val) {
  if (val === 'fixed') {
    $('#fixed-shift-group').slideDown(200);
  } else {
    $('#fixed-shift-group').slideUp(200);
  }
}

function fillShiftTemplateEditFromBtn(btn) {
  var d = btn.dataset;
  fillShiftTemplateEdit(d.id, d.kode, d.nama, d.shiftKe, d.jamMulai, d.jamSelesai, d.grace, d.warna, d.urutan);
  var formEl = document.getElementById('formShiftTemplate');
  if (formEl && formEl.scrollIntoView) {
    formEl.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
  }
  $('#st-nama').focus();
}

function fillShiftTemplateEdit(id, kode, nama, shiftKe, jamMulai, jamSelesai, grace, warna, urutan) {
  $('#formShiftTemplate').attr('action', '/shift-templates/' + id);
  $('#st-method').val('PUT');
  $('#st-form-title').text('Edit Master Shift: ' + nama);
  $('#st-submit-label').text('Perbarui Master Shift');
  $('#st-reset-btn').removeClass('d-none');
  $('#st-kode').val(kode);
  $('#st-nama').val(nama);
  $('#st-shift-ke').val(shiftKe);
  $('#st-jam-mulai').val(jamMulai);
  $('#st-jam-selesai').val(jamSelesai);
  $('#st-grace').val(grace);
  $('#st-warna').val(warna);
  $('#st-urutan').val(urutan);
}

function resetShiftTemplateForm() {
  $('#formShiftTemplate').attr('action', @json(route('shift-templates.store')));
  $('#st-method').val('POST');
  $('#st-form-title').text('Tambah Master Shift Baru');
  $('#st-submit-label').text('Simpan Master Shift');
  $('#st-reset-btn').addClass('d-none');
  $('#st-kode').val('');
  $('#st-nama').val('');
  $('#st-shift-ke').val('');
  $('#st-jam-mulai').val('');
  $('#st-jam-selesai').val('');
  $('#st-grace').val(0);
  $('#st-warna').val('#15803d');
}
</script>
@endpush
@endif
