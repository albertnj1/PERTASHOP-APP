@extends('layouts.master')

@section('title', $isOperator ? 'Izin Lembur Saya' : 'Lembur & Approval Operator')

@push('style')
<style>
  .ot-masthead {
    background: #14261b;
    color: #ffffff;
    border-radius: 14px;
    padding: 20px 24px;
    box-shadow: 0 4px 16px rgba(20, 38, 27, 0.14);
  }
  .ot-masthead .ot-kicker {
    font-size: 11px;
    font-weight: 700;
    letter-spacing: 0.06em;
    text-transform: uppercase;
    color: #a7f3d0;
  }
  .ot-filter-bar {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 8px;
  }
  .ot-filter-bar .form-control {
    height: 42px;
    border-radius: 8px;
    border: 1px solid rgba(255, 255, 255, 0.2);
    background: rgba(255, 255, 255, 0.96);
    color: #0f172a;
    font-size: 13px;
    font-weight: 600;
    width: auto;
    min-width: 150px;
  }
  .ot-btn-filter {
    height: 42px;
    padding: 0 18px;
    border-radius: 8px;
    background: #047857;
    border: 1px solid #10b981;
    color: #ffffff;
    font-size: 13px;
    font-weight: 700;
    transition: background-color 0.15s ease;
  }
  .ot-btn-filter:hover {
    background: #065f46;
    color: #ffffff;
  }
  .ot-kpi-card {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    padding: 16px 18px;
    box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
    height: 100%;
  }
  .ot-kpi-label {
    font-size: 11px;
    font-weight: 700;
    letter-spacing: 0.05em;
    text-transform: uppercase;
    color: #64748b;
  }
  .ot-kpi-value {
    font-size: 24px;
    font-weight: 800;
    color: #0f172a;
    margin-top: 6px;
    font-variant-numeric: tabular-nums;
  }
  .ot-kpi-sub {
    font-size: 12px;
    color: #64748b;
    margin-top: 2px;
  }
  .ot-card {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 14px;
    box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
    overflow: hidden;
  }
  .ot-card-header {
    padding: 16px 20px;
    border-bottom: 1px solid #e2e8f0;
    background: #f8fafc;
    display: flex;
    align-items: center;
    justify-content: space-between;
  }
  .ot-card-title {
    font-size: 15px;
    font-weight: 800;
    color: #0f172a;
    margin: 0;
  }
  .ot-form-control {
    min-height: 44px;
    border-radius: 8px;
    border: 1px solid #cbd5e1;
    font-size: 13.5px;
  }
  .ot-form-control:focus {
    border-color: #047857;
    box-shadow: 0 0 0 3px rgba(4, 120, 87, 0.14);
  }
  .ot-btn-primary {
    min-height: 44px;
    border-radius: 8px;
    background: #047857;
    border-color: #047857;
    color: #ffffff;
    font-weight: 700;
    font-size: 13.5px;
  }
  .ot-btn-primary:hover {
    background: #065f46;
    border-color: #065f46;
    color: #ffffff;
  }
  .ot-table th {
    font-size: 11px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    color: #64748b;
    background: #f8fafc;
    border-top: 0;
    border-bottom: 1px solid #e2e8f0;
    padding: 12px 16px;
    white-space: nowrap;
  }
  .ot-table td {
    padding: 14px 16px;
    vertical-align: middle;
    border-top: 1px solid #f1f5f9;
    font-size: 13.5px;
    color: #1e293b;
  }
  .ot-table tbody tr:hover {
    background: #f8fafc;
  }
  .ot-badge {
    display: inline-flex;
    align-items: center;
    padding: 4px 10px;
    border-radius: 9999px;
    font-size: 11.5px;
    font-weight: 700;
    white-space: nowrap;
  }
  .ot-badge-approved { background: #d1fae5; color: #065f46; }
  .ot-badge-pending  { background: #fef3c7; color: #92400e; }
  .ot-badge-rejected { background: #fee2e2; color: #991b1b; }
  .ot-source-tag {
    display: inline-block;
    padding: 2px 8px;
    border-radius: 6px;
    font-size: 11px;
    font-weight: 700;
    margin-bottom: 4px;
  }
  .ot-source-admin { background: #e2e8f0; color: #334155; }
  .ot-source-op    { background: #dbeafe; color: #1e40af; }
  .ot-policy-alert {
    background: #fffbeb;
    border: 1px solid #fde68a;
    color: #78350f;
    border-radius: 12px;
    padding: 13px 18px;
    font-size: 13.5px;
    display: flex;
    align-items: flex-start;
    gap: 10px;
  }
  .tabular-nums { font-variant-numeric: tabular-nums; }
</style>
@endpush

@section('content')
<div class="container-fluid py-2">
  {{-- Masthead --}}
  <div class="ot-masthead mb-3">
    <div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between" style="gap: 16px;">
      <div>
        <div class="ot-kicker">{{ $isOperator ? 'Personal Operator' : 'Human Resource & Payroll' }}</div>
        <h1 class="mb-1 mt-1" style="font-size: 22px; font-weight: 800; color: #ffffff;">
          {{ $isOperator ? 'Izin Lembur Saya' : 'Lembur & Approval Operator' }}
        </h1>
        <p class="mb-0" style="font-size: 13px; color: #cbd5e1;">
          @if($isOperator)
            Ajukan izin lembur ke Super Admin atau pantau penugasan lembur yang diberikan untuk Anda.
          @else
            Tugaskan lembur langsung kepada operator atau setujui pengajuan izin lembur dari operator.
          @endif
        </p>
      </div>

      <form method="GET" action="{{ route('overtime-requests.index') }}" class="ot-filter-bar">
        <input type="month" name="bulan" value="{{ $selectedMonth }}" class="form-control">

        @if(!$isOperator)
          <select name="shop_id" class="form-control">
            <option value="all" {{ $selectedShopId === 'all' ? 'selected' : '' }}>Semua Pertashop</option>
            @foreach($shops as $shop)
              <option value="{{ $shop->id }}" {{ (string) $selectedShopId === (string) $shop->id ? 'selected' : '' }}>
                {{ $shop->nama }}
              </option>
            @endforeach
          </select>

          <select name="status" class="form-control">
            <option value="all" {{ $selectedStatus === 'all' ? 'selected' : '' }}>Semua Status</option>
            <option value="pending" {{ $selectedStatus === 'pending' ? 'selected' : '' }}>Menunggu</option>
            <option value="approved" {{ $selectedStatus === 'approved' ? 'selected' : '' }}>Disetujui</option>
            <option value="rejected" {{ $selectedStatus === 'rejected' ? 'selected' : '' }}>Ditolak</option>
          </select>
        @endif

        <button type="submit" class="btn ot-btn-filter">
          <i class="fas fa-filter mr-1" aria-hidden="true"></i> Tampilkan
        </button>
      </form>
    </div>
  </div>

  {{-- Ketentuan Lembur --}}
  <div class="ot-policy-alert mb-3">
    <i class="fas fa-info-circle mt-1 text-warning" aria-hidden="true"></i>
    <div>
      <strong>Ketentuan Perhitungan Lembur:</strong>
      Bekerja melebihi 8 jam tanpa penugasan dari Super Admin atau pengajuan izin lembur yang disetujui <strong>tidak dihitung sebagai lembur</strong> pada sistem penggajian. Hanya lembur berstatus <strong>Disetujui</strong> yang masuk ke slip gaji.
    </div>
  </div>

  @if(session('success'))
    <div class="alert alert-success alert-dismissible fade show rounded-lg" role="alert">
      <i class="fas fa-check-circle mr-1" aria-hidden="true"></i> {{ session('success') }}
      <button type="button" class="close" data-dismiss="alert" aria-label="Tutup"><span>&times;</span></button>
    </div>
  @endif

  @if(session('error'))
    <div class="alert alert-danger alert-dismissible fade show rounded-lg" role="alert">
      <i class="fas fa-exclamation-triangle mr-1" aria-hidden="true"></i> {{ session('error') }}
      <button type="button" class="close" data-dismiss="alert" aria-label="Tutup"><span>&times;</span></button>
    </div>
  @endif

  @if($errors->any())
    <div class="alert alert-danger rounded-lg">
      <ul class="mb-0 pl-3">
        @foreach($errors->all() as $err)
          <li>{{ $err }}</li>
        @endforeach
      </ul>
    </div>
  @endif

  {{-- Ringkasan KPI --}}
  @php
    $approvedRequests = $requests->where('status', 'approved');
    $totalApprovedHours = (float) $approvedRequests->sum('jam_lembur');
    $totalPending = $requests->where('status', 'pending')->count();
    $totalRejected = $requests->where('status', 'rejected')->count();
    $canCreateForm = $isOperator || in_array(auth()->user()->role, ['super-admin', 'super_admin', 'superadmin', 'admin'], true);
  @endphp

  <div class="row mb-4">
    <div class="col-6 col-lg-3 mb-3 mb-lg-0">
      <div class="ot-kpi-card">
        <div class="ot-kpi-label">Total Catatan</div>
        <div class="ot-kpi-value">{{ $requests->count() }}</div>
        <div class="ot-kpi-sub">Periode {{ $selectedMonth }}</div>
      </div>
    </div>
    <div class="col-6 col-lg-3 mb-3 mb-lg-0">
      <div class="ot-kpi-card">
        <div class="ot-kpi-label" style="color: #b45309;">Menunggu Approval</div>
        <div class="ot-kpi-value" style="color: #b45309;">{{ $totalPending }}</div>
        <div class="ot-kpi-sub">Perlu keputusan Super Admin</div>
      </div>
    </div>
    <div class="col-6 col-lg-3">
      <div class="ot-kpi-card">
        <div class="ot-kpi-label" style="color: #047857;">Disetujui</div>
        <div class="ot-kpi-value" style="color: #047857;">{{ $approvedRequests->count() }}</div>
        <div class="ot-kpi-sub">Masuk hitungan payroll</div>
      </div>
    </div>
    <div class="col-6 col-lg-3">
      <div class="ot-kpi-card">
        <div class="ot-kpi-label">Total Jam Disetujui</div>
        <div class="ot-kpi-value">{{ formatNumber($totalApprovedHours) }} jam</div>
        <div class="ot-kpi-sub">Ditolak: {{ $totalRejected }}</div>
      </div>
    </div>
  </div>

  <div class="row">
    {{-- Form Pengajuan (Operator) atau Penugasan Langsung (Super Admin) --}}
    @if($canCreateForm)
      <div class="col-lg-4 mb-4">
        <div class="ot-card">
          <div class="ot-card-header">
            <div>
              <h2 class="ot-card-title">{{ $isOperator ? 'Ajukan Izin Lembur' : 'Tugaskan Lembur Operator' }}</h2>
              <small class="text-muted">
                @if($isOperator)
                  Pengajuan berstatus Menunggu hingga disetujui Super Admin.
                @else
                  Penugasan Super Admin otomatis Disetujui &amp; masuk payroll.
                @endif
              </small>
            </div>
          </div>

          <div class="p-4">
            <form method="POST" action="{{ route('overtime-requests.store') }}">
              @csrf

              @if(!$isOperator)
                <div class="form-group">
                  <label for="operator_id" class="font-weight-bold text-dark" style="font-size: 12.5px;">Pilih Operator</label>
                  <select id="operator_id" name="operator_id" class="form-control ot-form-control" required>
                    <option value="">-- Pilih Operator --</option>
                    @foreach($operators as $op)
                      <option value="{{ $op->id }}" {{ old('operator_id') == $op->id ? 'selected' : '' }}>
                        {{ $op->user->name ?? 'Operator #' . $op->id }} ({{ $op->shop->nama ?? '-' }})
                      </option>
                    @endforeach
                  </select>
                </div>
              @endif

              <div class="form-group">
                <label for="tanggal" class="font-weight-bold text-dark" style="font-size: 12.5px;">Tanggal Lembur</label>
                <input id="tanggal" type="date" name="tanggal" value="{{ old('tanggal', now()->format('Y-m-d')) }}"
                  class="form-control ot-form-control" required>
              </div>

              <div class="form-row">
                <div class="form-group col-6">
                  <label for="jam_lembur" class="font-weight-bold text-dark" style="font-size: 12.5px;">Durasi (Jam)</label>
                  <input id="jam_lembur" type="number" name="jam_lembur" step="0.1" min="0.5" max="16"
                    value="{{ old('jam_lembur', '2') }}" class="form-control ot-form-control tabular-nums" required>
                </div>
                <div class="form-group col-6">
                  <label for="jenis" class="font-weight-bold text-dark" style="font-size: 12.5px;">Jenis Lembur</label>
                  <select id="jenis" name="jenis" class="form-control ot-form-control" required>
                    <option value="biasa" {{ old('jenis') === 'biasa' ? 'selected' : '' }}>Lembur Biasa</option>
                    <option value="hari_raya" {{ old('jenis') === 'hari_raya' ? 'selected' : '' }}>Hari Raya</option>
                  </select>
                </div>
              </div>

              <div class="form-group">
                <label for="alasan" class="font-weight-bold text-dark" style="font-size: 12.5px;">
                  {{ $isOperator ? 'Alasan / Keperluan Lembur' : 'Catatan Penugasan (Opsional)' }}
                </label>
                <textarea id="alasan" name="alasan" rows="3" {{ $isOperator ? 'required' : '' }}
                  placeholder="{{ $isOperator ? 'Contoh: Pengganti shift malam / bongkar BBM' : 'Contoh: Tugas piket tambahan tutup buku' }}"
                  class="form-control ot-form-control" style="min-height: 88px;">{{ old('alasan') }}</textarea>
              </div>

              <button type="submit" class="btn ot-btn-primary btn-block mt-2">
                <i class="fas fa-paper-plane mr-1" aria-hidden="true"></i>
                {{ $isOperator ? 'Kirim Pengajuan Lembur' : 'Simpan Penugasan Lembur' }}
              </button>
            </form>
          </div>
        </div>
      </div>
    @endif

    {{-- Tabel Daftar Lembur --}}
    <div class="{{ $canCreateForm ? 'col-lg-8' : 'col-12' }} mb-4">
      <div class="ot-card">
        <div class="ot-card-header">
          <h2 class="ot-card-title">
            {{ $isOperator ? 'Riwayat Izin & Penugasan Lembur' : 'Daftar Pengajuan & Penugasan Lembur' }}
          </h2>
          <span class="badge badge-light border px-2 py-1 text-muted">{{ $requests->count() }} data</span>
        </div>

        <div class="table-responsive">
          <table class="table ot-table mb-0">
            <thead>
              <tr>
                <th>Tanggal</th>
                @if(!$isOperator)
                  <th>Operator / Cabang</th>
                @endif
                <th>Durasi &amp; Jenis</th>
                <th>Sumber &amp; Keterangan</th>
                <th>Status</th>
                <th class="text-right">Aksi</th>
              </tr>
            </thead>
            <tbody>
              @forelse($requests as $item)
                <tr>
                  <td class="font-weight-bold tabular-nums text-nowrap">
                    {{ $item->tanggal ? $item->tanggal->format('d/m/Y') : '-' }}
                  </td>

                  @if(!$isOperator)
                    <td>
                      <div class="font-weight-bold text-dark">{{ $item->operator->user->name ?? 'Operator #' . $item->operator_id }}</div>
                      <small class="text-muted">{{ $item->shop->nama ?? '-' }}</small>
                    </td>
                  @endif

                  <td class="text-nowrap">
                    <div class="font-weight-bold text-dark tabular-nums">{{ formatNumber((float) $item->jam_lembur) }} jam</div>
                    <small class="text-muted">{{ $item->jenis === 'hari_raya' ? 'Hari Raya' : 'Lembur Biasa' }}</small>
                  </td>

                  <td style="max-width: 260px;">
                    <span class="ot-source-tag {{ $item->sumber === 'penugasan_admin' ? 'ot-source-admin' : 'ot-source-op' }}">
                      {{ $item->sumber === 'penugasan_admin' ? 'Penugasan Super Admin' : 'Pengajuan Operator' }}
                    </span>
                    <div style="font-size: 13px; color: #334155;">{{ $item->alasan ?: '-' }}</div>
                    @if($item->catatan_admin)
                      <small class="text-muted d-block mt-1">Catatan: {{ $item->catatan_admin }}</small>
                    @endif
                  </td>

                  <td class="text-nowrap">
                    @if($item->status === 'approved')
                      <span class="ot-badge ot-badge-approved"><i class="fas fa-check mr-1" aria-hidden="true"></i> Disetujui</span>
                    @elseif($item->status === 'rejected')
                      <span class="ot-badge ot-badge-rejected"><i class="fas fa-times mr-1" aria-hidden="true"></i> Ditolak</span>
                    @else
                      <span class="ot-badge ot-badge-pending"><i class="fas fa-clock mr-1" aria-hidden="true"></i> Menunggu</span>
                    @endif
                  </td>

                  <td class="text-right text-nowrap">
                    <div class="d-inline-flex align-items-center" style="gap: 6px;">
                      @if(!$isOperator && in_array(auth()->user()->role, ['super-admin', 'super_admin', 'superadmin', 'admin'], true))
                        @if($item->status === 'pending')
                          <form method="POST" action="{{ route('overtime-requests.approve', $item) }}" class="d-inline-flex align-items-center" style="gap: 4px;">
                            @csrf
                            <input type="number" name="jam_lembur" step="0.1" min="0.5" max="16"
                              value="{{ (float) $item->jam_lembur }}"
                              class="form-control form-control-sm text-center font-weight-bold tabular-nums"
                              style="width: 72px; min-height: 36px; border-radius: 7px;"
                              title="Sesuaikan durasi jam lembur aktual sebelum menyetujui">
                            <button type="submit" class="btn btn-sm btn-success font-weight-bold px-3" style="min-height: 36px; border-radius: 7px;">
                              Setujui
                            </button>
                          </form>
                          <form method="POST" action="{{ route('overtime-requests.reject', $item) }}" class="d-inline"
                            onsubmit="return confirm('Tolak pengajuan lembur ini?');">
                            @csrf
                            <button type="submit" class="btn btn-sm btn-danger font-weight-bold px-3" style="min-height: 36px; border-radius: 7px;">
                              Tolak
                            </button>
                          </form>
                        @endif
                        <form method="POST" action="{{ route('overtime-requests.destroy', $item) }}" class="d-inline"
                          onsubmit="return confirm('Hapus catatan lembur ini?');">
                          @csrf
                          @method('DELETE')
                          <button type="submit" class="btn btn-sm btn-outline-secondary font-weight-bold px-3" style="min-height: 36px; border-radius: 7px;">
                            Hapus
                          </button>
                        </form>
                      @elseif($isOperator && $item->status === 'pending' && $item->sumber === 'pengajuan_operator')
                        <form method="POST" action="{{ route('overtime-requests.destroy', $item) }}" class="d-inline"
                          onsubmit="return confirm('Batalkan pengajuan lembur ini?');">
                          @csrf
                          @method('DELETE')
                          <button type="submit" class="btn btn-sm btn-outline-danger font-weight-bold px-3" style="min-height: 36px; border-radius: 7px;">
                            Batalkan
                          </button>
                        </form>
                      @else
                        <span class="text-muted">-</span>
                      @endif
                    </div>
                  </td>
                </tr>
              @empty
                <tr>
                  <td colspan="{{ $isOperator ? 5 : 6 }}" class="text-center py-5 text-muted">
                    Belum ada data lembur pada periode ini.
                  </td>
                </tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>
@endsection
