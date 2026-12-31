@extends('layouts.master')
@section('title', 'Master Admin Cabang')

@section('content')
<div class="container-fluid py-2">
  <div class="p-4 mb-4" style="background: #14261b; color: #ffffff; border-radius: 14px;">
    <div class="d-flex flex-wrap align-items-center justify-content-between" style="gap: 12px;">
      <div>
        <div style="font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.06em; color: #a7f3d0;">
          Master Data &bull; Pengelola Cabang
        </div>
        <h1 class="mb-1 mt-1" style="font-size: 22px; font-weight: 800; color: #ffffff;">Admin Cabang Pertashop</h1>
        <p class="mb-0" style="font-size: 13px; color: #cbd5e1;">
          Kelola akun Admin per cabang Pertashop untuk operasional harian, jadwal shift, presensi, kasbon, dan lembur cabangnya.
        </p>
      </div>
      <a href="{{ route('admins.create') }}" class="btn font-weight-bold px-4" style="background: #047857; color: #ffffff; border-radius: 10px; min-height: 44px; display: inline-flex; align-items: center;">
        <i class="fas fa-user-plus mr-2"></i> Tambah Admin Cabang
      </a>
    </div>
  </div>

  @if(session('success'))
    <div class="alert alert-success alert-dismissible fade show" style="border-radius: 10px;">
      <i class="fas fa-check-circle mr-1"></i> {{ session('success') }}
      <button type="button" class="close" data-dismiss="alert"><span>&times;</span></button>
    </div>
  @endif

  <div class="card border-0 shadow-sm mb-4" style="border-radius: 14px; border: 1px solid #e2e8f0 !important; overflow: hidden;">
    <div class="card-header bg-white py-3 d-flex flex-wrap align-items-center justify-content-between" style="gap: 12px; border-bottom: 1px solid #e2e8f0;">
      <h2 class="h6 font-weight-bold mb-0 text-dark">Daftar Akun Admin Cabang ({{ $admins->count() }})</h2>
      <form method="GET" action="{{ route('admins.index') }}" class="d-flex align-items-center" style="gap: 8px;">
        <select name="shop_id" class="form-control form-control-sm" style="min-height: 38px; border-radius: 8px;" onchange="this.form.submit()">
          <option value="all" {{ $selectedShopId === 'all' ? 'selected' : '' }}>Semua Cabang Pertashop</option>
          @foreach($shops as $s)
            <option value="{{ $s->id }}" {{ (string) $selectedShopId === (string) $s->id ? 'selected' : '' }}>{{ $s->nama }}</option>
          @endforeach
        </select>
      </form>
    </div>

    <div class="table-responsive">
      <table class="table table-hover mb-0">
        <thead class="bg-light">
          <tr>
            <th style="font-size: 11px; text-transform: uppercase; color: #64748b;">Nama Admin</th>
            <th style="font-size: 11px; text-transform: uppercase; color: #64748b;">Email Login</th>
            <th style="font-size: 11px; text-transform: uppercase; color: #64748b;">Penugasan Pertashop</th>
            <th style="font-size: 11px; text-transform: uppercase; color: #64748b;">No. HP</th>
            <th class="text-center" style="font-size: 11px; text-transform: uppercase; color: #64748b;">Status</th>
            <th class="text-right" style="font-size: 11px; text-transform: uppercase; color: #64748b;">Aksi</th>
          </tr>
        </thead>
        <tbody>
          @forelse($admins as $adm)
            @php
              $isActive = $adm->user?->is_active ?? true;
              $assignedShops = $adm->shops->isNotEmpty() ? $adm->shops : ($adm->shop ? collect([$adm->shop]) : collect());
            @endphp
            <tr>
              <td class="align-middle font-weight-bold text-dark">{{ $adm->user->name ?? '-' }}</td>
              <td class="align-middle text-muted">{{ $adm->user->email ?? '-' }}</td>
              <td class="align-middle">
                <div class="d-flex flex-wrap" style="gap: 4px;">
                  @forelse($assignedShops as $assignedShop)
                    <span class="badge badge-light border px-2 py-1 font-weight-bold">
                      <i class="fas fa-gas-pump text-success mr-1"></i> {{ $assignedShop->nama }}
                    </span>
                  @empty
                    <span class="text-muted">-</span>
                  @endforelse
                </div>
              </td>
              <td class="align-middle text-muted">{{ $adm->no_hp ?: '-' }}</td>
              <td class="align-middle text-center">
                <button type="button" class="btn btn-sm toggle-admin-status {{ $isActive ? 'btn-success' : 'btn-secondary' }}"
                  data-url="{{ route('admins.toggle-status', $adm->id) }}" style="border-radius: 9999px; font-size: 11px; font-weight: 700;">
                  {{ $isActive ? 'Aktif' : 'Non-Aktif' }}
                </button>
              </td>
              <td class="align-middle text-right text-nowrap">
                <a href="{{ route('admins.edit', $adm->id) }}" class="btn btn-sm btn-outline-primary font-weight-bold mr-1">
                  <i class="fas fa-edit mr-1"></i> Kelola
                </a>
                <form action="{{ route('admins.destroy', $adm->id) }}" method="POST" class="d-inline"
                  onsubmit="return confirm('Yakin ingin menghapus akun Admin Cabang ini?');">
                  @csrf
                  @method('DELETE')
                  <button type="submit" class="btn btn-sm btn-outline-danger font-weight-bold">
                    <i class="fas fa-trash"></i>
                  </button>
                </form>
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="6" class="text-center py-5 text-muted">
                Belum ada akun Admin Cabang. Klik <strong>Tambah Admin Cabang</strong> untuk membuat akun baru.
              </td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>
</div>
@endsection

@push('script')
<script>
$(document).on('click', '.toggle-admin-status', function() {
  const btn = $(this);
  $.post(btn.data('url'), { _token: '{{ csrf_token() }}' }, function(res) {
    if (res.is_active) {
      btn.removeClass('btn-secondary').addClass('btn-success').text('Aktif');
    } else {
      btn.removeClass('btn-success').addClass('btn-secondary').text('Non-Aktif');
    }
  });
});
</script>
@endpush
