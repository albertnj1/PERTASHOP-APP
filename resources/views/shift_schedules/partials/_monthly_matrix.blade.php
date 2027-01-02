@php
  $codeMetaMap = \App\Models\ShiftSchedule::SHIFT_CODES;
  $dayInitials = [0 => 'M', 1 => 'S', 2 => 'S', 3 => 'R', 4 => 'K', 5 => 'J', 6 => 'S'];
  $hasShopCoords = $selectedShop && $selectedShop->latitude !== null && $selectedShop->longitude !== null;
  $shopRadius = (int) ($selectedShop->radius_absen_meter ?? 50);
@endphp

<style>
  .mx-card {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 16px;
    box-shadow: 0 2px 10px rgba(15, 23, 42, 0.04);
    overflow: hidden;
    margin-bottom: 24px;
  }
  .mx-head {
    background: #14261b;
    color: #ffffff;
    padding: 16px 20px;
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
  }
  .mx-table {
    border-collapse: collapse;
    width: 100%;
    font-size: 12px;
  }
  .mx-table th, .mx-table td {
    border: 1px solid #cbd5e1;
    text-align: center;
    padding: 4px 2px;
    vertical-align: middle;
  }
  .mx-op-col {
    position: sticky;
    left: 0;
    z-index: 6;
    background: #ffffff;
    text-align: left !important;
    padding: 6px 10px !important;
    min-width: 150px;
    font-weight: 700;
    color: #0f172a;
    box-shadow: 2px 0 6px rgba(15, 23, 42, 0.05);
  }
  .mx-sun {
    color: #dc2626 !important;
    background: #fef2f2 !important;
    font-weight: 800;
  }
  .mx-select {
    width: 38px;
    height: 30px;
    border: 1px solid rgba(15, 23, 42, 0.14);
    border-radius: 5px;
    font-weight: 800;
    font-size: 12px;
    text-align: center;
    text-align-last: center;
    cursor: pointer;
    padding: 0;
    appearance: none;
    -webkit-appearance: none;
  }
  .mx-code-P { background-color: #22c55e; color: #ffffff; }
  .mx-code-S { background-color: #eab308; color: #0f172a; }
  .mx-code-L { background-color: #0284c7; color: #ffffff; }
  .mx-code-X { background-color: #ef4444; color: #ffffff; }
  .mx-code-T { background-color: #f8fafc; color: #0f172a; }
  .mx-code-  { background-color: #ffffff; color: #94a3b8; }
  .mx-legend-pill {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    font-size: 12px;
    font-weight: 600;
    color: #1e293b;
  }
  .mx-legend-box {
    width: 24px;
    height: 22px;
    border-radius: 4px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-weight: 800;
    font-size: 11px;
    border: 1px solid #cbd5e1;
  }
  .mx-proof-card {
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    overflow: hidden;
    background: #ffffff;
    height: 100%;
  }
  .mx-proof-meta {
    padding: 10px 12px;
    background: #f8fafc;
    border-top: 1px solid #e2e8f0;
    font-size: 11.5px;
    color: #334155;
  }
</style>

@php
  $isSuperAdminMatrix = in_array(Auth::user()?->role, ['super-admin', 'super_admin', 'superadmin'], true);
  $isLockedMatrixForUser = !empty($isPayrollFinalLocked) && !$isSuperAdminMatrix;
@endphp
<div class="mx-card">
  <div class="mx-head">
    <div>
      <div style="font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em; color: #a7f3d0;">
        Matriks Jadwal 1 Bulan &amp; Presensi Lokasi
      </div>
      <h2 class="mb-0 mt-1" style="font-size: 17px; font-weight: 800; color: #ffffff;">
        Jadwal Operator Pertashop {{ $selectedShop->nama ?? '-' }} ({{ $selectedShop->kode ?? '-' }}) &mdash; {{ \Carbon\Carbon::createFromDate($year, $month, 1)->translatedFormat('F Y') }}
        @if(!empty($isPayrollFinalLocked))
          <span class="badge badge-warning text-dark ml-2 px-2 py-1" style="font-size: 11px;"><i class="fas fa-lock mr-1"></i>Periode Terkunci (Payroll Final)</span>
        @endif
      </h2>
    </div>

    <div class="d-flex flex-wrap align-items-center" style="gap: 8px;">
      @if($hasShopCoords)
        <span class="badge badge-light px-3 py-2" style="font-size: 11.5px; font-weight: 700; color: #065f46;">
          <i class="fas fa-map-marker-alt text-success mr-1"></i>
          GPS Pertashop Aktif (Radius {{ $shopRadius }} m)
        </span>
      @elseif($selectedShop && !$isInvestor)
        <a href="{{ route('shops.edit', $selectedShop->id) }}" class="badge badge-warning px-3 py-2" style="font-size: 11.5px; font-weight: 700;">
          <i class="fas fa-exclamation-triangle mr-1"></i> Koordinat GPS Pertashop Belum Diisi (Klik untuk Atur)
        </a>
      @elseif($selectedShop)
        <span class="badge badge-secondary px-3 py-2" style="font-size: 11.5px; font-weight: 700;">
          <i class="fas fa-map-marker-alt mr-1"></i> Koordinat GPS Belum Diatur
        </span>
      @endif
    </div>
  </div>

  <div class="p-3 border-bottom bg-light d-flex flex-wrap align-items-center justify-content-between" style="gap: 12px;">
    <div class="d-flex flex-wrap align-items-center" style="gap: 14px;">
      @foreach($codeMetaMap as $codeKey => $meta)
        <span class="mx-legend-pill">
          <span class="mx-legend-box mx-code-{{ $codeKey }}">{{ $codeKey }}</span>
          <span>{{ $meta['desc'] }}</span>
        </span>
      @endforeach
    </div>
    <small class="text-muted">Tanda titik hijau pada sel menandakan operator sudah mengisi presensi + foto bukti.</small>
  </div>

  @if($selectedShop && $operators->isNotEmpty())
    <form method="POST" action="{{ route('shift-schedules.bulk-matrix') }}">
      @csrf
      <input type="hidden" name="shop_id" value="{{ $selectedShop->id }}">
      <input type="hidden" name="bulan" value="{{ $selectedMonth }}">

      <div class="table-responsive p-3">
        <table class="mx-table">
          <thead>
            <tr style="background: #f8fafc;">
              <th class="mx-op-col" rowspan="2">Operator</th>
              @foreach($days as $d)
                @php $isSun = $d->dayOfWeek === 0; @endphp
                <th class="{{ $isSun ? 'mx-sun' : '' }}" style="font-size: 11px; padding: 4px 2px;">
                  {{ $dayInitials[$d->dayOfWeek] ?? '' }}
                </th>
              @endforeach
            </tr>
            <tr style="background: #f1f5f9;">
              @foreach($days as $d)
                @php $isSun = $d->dayOfWeek === 0; @endphp
                <th class="{{ $isSun ? 'mx-sun' : '' }}" style="font-size: 11px; font-weight: 800; padding: 4px 2px;">
                  {{ $d->day }}
                </th>
              @endforeach
            </tr>
          </thead>
          <tbody>
            @foreach($operators as $op)
              <tr>
                <td class="mx-op-col text-truncate" title="{{ $op->user->name ?? $op->nama }}">
                  {{ $op->user->name ?? $op->nama }}
                </td>
                @foreach($days as $d)
                  @php
                    $dateStr = $d->format('Y-m-d');
                    $sch = $matrixMap[$op->id][$dateStr] ?? null;
                    $curCode = $sch ? $sch->resolvedCode() : '';
                    $hasPresensi = $sch && ($sch->foto_bukti || $sch->presensi_status);
                    $isSun = $d->dayOfWeek === 0;
                  @endphp
                  <td class="{{ $isSun && $curCode === '' ? 'mx-sun' : '' }}" style="position: relative;">
                    @if(!$isInvestor && !$isLockedMatrixForUser)
                      <select name="matrix[{{ $op->id }}][{{ $dateStr }}]"
                        class="mx-select mx-code-{{ $curCode }}"
                        onchange="this.className='mx-select mx-code-' + this.value"
                        title="{{ $d->format('d/m/Y') }}{{ $hasPresensi ? ' • Presensi: ' . strtoupper($sch->presensi_status ?? $sch->status) : '' }}">
                        <option value="" {{ $curCode === '' ? 'selected' : '' }}>-</option>
                        @foreach($codeMetaMap as $cKey => $cMeta)
                          <option value="{{ $cKey }}" {{ $curCode === $cKey ? 'selected' : '' }}>{{ $cKey }}</option>
                        @endforeach
                      </select>
                    @else
                      <span class="mx-legend-box mx-code-{{ $curCode }}" title="{{ $isLockedMatrixForUser ? 'Periode Terkunci (Payroll Final)' : '' }}">{{ $curCode ?: '-' }}</span>
                    @endif
                    @if($hasPresensi)
                      <span title="Sudah presensi: {{ strtoupper($sch->presensi_status ?? $sch->status) }}"
                        style="position: absolute; top: 2px; right: 2px; width: 7px; height: 7px; border-radius: 50%; background: #0f172a; border: 1px solid #ffffff;"></span>
                    @endif
                  </td>
                @endforeach
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>

      @if(!$isInvestor)
        <div class="px-3 pb-3 d-flex justify-content-end align-items-center flex-wrap" style="gap: 12px;">
          @if($isLockedMatrixForUser)
            <button type="button" class="btn font-weight-bold px-4" disabled style="background: #64748b; color: #ffffff; border-radius: 8px; min-height: 42px;">
              <i class="fas fa-lock mr-1"></i> Terkunci (Payroll Final)
            </button>
          @else
            @if(!empty($isPayrollFinalLocked) && $isSuperAdminMatrix)
              <label class="mb-0 d-flex align-items-center text-dark font-weight-bold" style="font-size: 12px; gap: 6px;">
                <input type="checkbox" name="confirm_payroll_override" value="1" required>
                Konfirmasi Override Periode Terkunci (Audit Log)
              </label>
            @endif
            <button type="submit" class="btn font-weight-bold px-4" style="background: {{ !empty($isPayrollFinalLocked) ? '#d97706' : '#047857' }}; color: #ffffff; border-radius: 8px; min-height: 42px;">
              <i class="fas fa-save mr-1"></i> {{ !empty($isPayrollFinalLocked) ? 'Simpan Override Jadwal 1 Bulan' : 'Simpan Jadwal 1 Bulan' }}
            </button>
          @endif
        </div>
      @endif
    </form>
  @else
    <div class="p-4 text-center text-muted">
      Belum ada operator di cabang ini untuk ditampilkan di matriks jadwal.
    </div>
  @endif
</div>

{{-- Bukti Foto Presensi Operator + Real-Time & Real Location --}}
<div class="mx-card">
  <div class="px-4 py-3 border-bottom d-flex align-items-center justify-content-between" style="background: #f8fafc;">
    <div>
      <h3 class="mb-0" style="font-size: 15px; font-weight: 800; color: #0f172a;">
        <i class="fas fa-camera text-success mr-2"></i>Bukti Foto Presensi Operator (Real-Time &amp; Real Location)
      </h3>
      <small class="text-muted">Setiap presensi Hadir, Izin, Lembur, dan Training menampilkan foto, waktu real-time, dan jarak lokasi dari Pertashop.</small>
    </div>
    <span class="badge badge-light border px-2 py-1">{{ $presensiSubmissions->count() }} bukti</span>
  </div>

  <div class="p-3">
    @if($presensiSubmissions->isEmpty())
      <div class="text-center py-4 text-muted" style="font-size: 13px;">
        Belum ada operator yang mengirim bukti presensi foto pada bulan ini.
      </div>
    @else
      <div class="row">
        @foreach($presensiSubmissions as $sub)
          @php
            $pStatus = strtoupper($sub->presensi_status ?? $sub->status ?? 'HADIR');
            $pBadgeClass = match (strtolower($pStatus)) {
              'hadir' => 'badge-success',
              'lembur' => 'badge-primary',
              'training' => 'badge-info',
              'izin' => 'badge-warning',
              default => 'badge-secondary',
            };
          @endphp
          <div class="col-md-6 col-lg-4 mb-3">
            <div class="mx-proof-card">
              <div class="p-2 px-3 d-flex align-items-center justify-content-between border-bottom">
                <div>
                  <div class="font-weight-bold text-dark" style="font-size: 13px;">{{ $sub->operator->user->name ?? 'Operator' }}</div>
                  <small class="text-muted">{{ $sub->tanggal ? $sub->tanggal->format('d/m/Y') : '-' }} &bull; Kode {{ $sub->resolvedCode() }}</small>
                </div>
                <div class="text-right">
                  <span class="badge {{ $pBadgeClass }} px-2 py-1">{{ $pStatus }}</span>
                  @if($sub->is_manual_admin)
                    <div><span class="badge badge-dark mt-1" style="font-size: 9.5px;"><i class="fas fa-user-shield mr-1"></i>Input Manual Admin</span></div>
                  @endif
                </div>
              </div>

              @if($sub->foto_bukti)
                @php
                  $proofUrl = route('storage.file', ['path' => $sub->foto_bukti]);
                  $proofTitle = ($sub->operator->user->name ?? 'Operator') . ' (' . ($sub->tanggal ? $sub->tanggal->format('d/m/Y') : '-') . ')';
                @endphp
                <div class="d-flex align-items-center justify-content-center" style="aspect-ratio: 1 / 1; background: #0f172a; overflow: hidden; cursor: zoom-in;"
                     onclick="openProofLightbox('{{ $proofUrl }}', '{{ addslashes($proofTitle) }}')">
                  <img src="{{ $proofUrl }}" alt="Bukti Presensi"
                    style="width: 100%; height: 100%; object-fit: contain;">
                </div>
              @else
                <div class="text-center py-5 text-muted bg-light" style="font-size: 12px;">Tanpa foto</div>
              @endif

              <div class="mx-proof-meta">
                <div>
                  <i class="fas fa-clock text-primary mr-1"></i>
                  <strong>Real-Time:</strong>
                  {{ $sub->presensi_at ? $sub->presensi_at->timezone('Asia/Jakarta')->format('d M Y, H:i:s') . ' WIB' : '-' }}
                </div>
                @if($sub->is_manual_admin)
                  <div class="mt-1 text-dark" style="font-size: 11px;">
                    <i class="fas fa-user-edit text-info mr-1"></i>
                    <strong>Input Manual:</strong> {{ $sub->manualInputBy?->name ?? 'Admin' }}
                    ({{ $sub->manual_input_at ? $sub->manual_input_at->timezone('Asia/Jakarta')->format('d M H:i') . ' WIB' : '-' }})
                  </div>
                @endif
                <div class="mt-1">
                  <i class="fas fa-map-marker-alt text-danger mr-1"></i>
                  <strong>Real Location:</strong>
                  @if($sub->presensi_lat !== null && $sub->presensi_lng !== null)
                    <span>{{ number_format((float) $sub->presensi_lat, 6, '.', '') }}, {{ number_format((float) $sub->presensi_lng, 6, '.', '') }}</span>
                    @if($sub->presensi_distance_m !== null)
                      <span class="badge {{ $sub->presensi_distance_m <= $shopRadius ? 'badge-success' : 'badge-danger' }} ml-1">
                        {{ $sub->presensi_distance_m }} m
                      </span>
                    @endif
                    <a href="https://maps.google.com/?q={{ $sub->presensi_lat }},{{ $sub->presensi_lng }}" target="_blank" class="ml-1 font-weight-bold">
                      (Cek Maps)
                    </a>
                  @else
                    <span class="text-muted">Lokasi tidak tersedia</span>
                  @endif
                </div>
                @if($sub->presensi_catatan)
                  <div class="mt-1 text-muted">Catatan: {{ $sub->presensi_catatan }}</div>
                @endif
              </div>
            </div>
          </div>
        @endforeach
      </div>
    @endif
  </div>
</div>
