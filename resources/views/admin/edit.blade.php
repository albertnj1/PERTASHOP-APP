@extends('layouts.master')
@section('title', 'Edit Admin Cabang')

@section('content')
@php
  $isAccountActive = (bool) ($admin->user->is_active ?? true);
@endphp
<div class="container-fluid py-2">
  <div class="p-4 mb-4" style="background: #14261b; color: #ffffff; border-radius: 14px;">
    <div class="d-flex flex-wrap align-items-center justify-content-between" style="gap: 12px;">
      <div>
        <div style="font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.06em; color: #a7f3d0;">Master Data &bull; Admin Cabang</div>
        <div class="d-flex flex-wrap align-items-center mt-1" style="gap: 10px;">
          <h1 class="mb-0" style="font-size: 22px; font-weight: 800; color: #ffffff;">Kelola Admin: {{ $admin->user->name ?? '-' }}</h1>
          @if($isAccountActive)
            <span class="badge badge-success px-2 py-1" style="font-size: 11px; border-radius: 999px;"><i class="fas fa-check-circle mr-1"></i>Aktif</span>
          @else
            <span class="badge badge-danger px-2 py-1" style="font-size: 11px; border-radius: 999px;"><i class="fas fa-ban mr-1"></i>Nonaktif</span>
          @endif
        </div>
        <div class="mt-2" style="font-size: 12px; color: #d1fae5;">
          <i class="fas fa-clock mr-1"></i>
          Terakhir login:
          <strong>
            {{ !empty($lastLoginAt) ? $lastLoginAt->timezone('Asia/Jakarta')->format('d M Y, H:i') . ' WIB' : 'Belum ada catatan login' }}
          </strong>
        </div>
      </div>
      <a href="{{ route('admins.index') }}" class="btn btn-sm btn-light font-weight-bold px-3" style="min-height: 38px; border-radius: 8px; display: inline-flex; align-items: center;">
        <i class="fas fa-arrow-left mr-1"></i> Kembali
      </a>
    </div>
  </div>

  <div class="card border-0 shadow-sm" style="border-radius: 14px; border: 1px solid #e2e8f0 !important;">
    <form action="{{ route('admins.update', $admin->id) }}" method="POST">
      @csrf
      @method('PUT')
      <div class="card-body p-4">
        <div class="row">
          <div class="col-md-6 form-group">
            <label class="font-weight-bold text-dark" style="font-size: 12.5px;">Nama Lengkap <span class="text-danger">*</span></label>
            <input type="text" name="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name', $admin->user->name ?? '') }}" required style="min-height: 44px;">
            @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
          </div>

          <div class="col-md-6 form-group">
            <label class="font-weight-bold text-dark" style="font-size: 12.5px;">Status Akun <span class="text-danger">*</span></label>
            <select name="is_active" class="form-control @error('is_active') is-invalid @enderror" style="min-height: 44px;">
              <option value="1" {{ old('is_active', $isAccountActive ? '1' : '0') == '1' ? 'selected' : '' }}>Aktif (Dapat Login)</option>
              <option value="0" {{ old('is_active', $isAccountActive ? '1' : '0') == '0' ? 'selected' : '' }}>Nonaktif (Blokir Login, Riwayat Tetap Aman)</option>
            </select>
            @error('is_active')<div class="invalid-feedback">{{ $message }}</div>@enderror
          </div>

          <div class="col-md-12 form-group">
            <div class="d-flex flex-wrap align-items-center justify-content-between mb-2" style="gap: 8px;">
              <div>
                <label class="font-weight-bold text-dark mb-0" style="font-size: 12.5px;">Penugasan Cabang Pertashop (Bisa Pilih Lebih Dari 1) <span class="text-danger">*</span></label>
                <span id="shop-selected-counter" class="badge badge-light border ml-2" style="font-size: 11px;">(0 dari {{ $shops->count() }} dipilih)</span>
              </div>
              <label class="mb-0 small font-weight-bold text-success" style="cursor: pointer;">
                <input type="checkbox" id="checkAllShops" class="mr-1"> Pilih Semua Pertashop
              </label>
            </div>
            <div class="p-3 border rounded @error('shop_ids') border-danger @enderror" style="background: #f8fafc;">
              <div class="row">
                @php $checkedShops = array_map('intval', (array) old('shop_ids', $selectedShopIds ?? [])); @endphp
                @foreach($shops as $s)
                  <div class="col-md-4 col-sm-6 mb-2">
                    <label class="d-flex align-items-center p-2 bg-white border rounded mb-0" style="cursor: pointer; gap: 8px;">
                      <input type="checkbox" name="shop_ids[]" value="{{ $s->id }}" class="shop-checkbox" {{ in_array((int) $s->id, $checkedShops, true) ? 'checked' : '' }}>
                      <span class="font-weight-bold text-dark" style="font-size: 13px;">{{ $s->nama }} <small class="text-muted">({{ $s->kode }})</small></span>
                    </label>
                  </div>
                @endforeach
              </div>
            </div>
            @error('shop_ids')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
          </div>

          <div class="col-md-12 form-group">
            <label class="font-weight-bold text-dark" style="font-size: 12.5px;">Email Login <span class="text-danger">*</span></label>
            <input type="email" name="email" class="form-control @error('email') is-invalid @enderror" value="{{ old('email', $admin->user->email ?? '') }}" required style="min-height: 44px;">
            @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
          </div>

          <div class="col-md-6 form-group">
            <label class="font-weight-bold text-dark" style="font-size: 12.5px;">Password Baru (Opsional)</label>
            <div class="input-group">
              <input type="password" name="password" id="admin-password-input" class="form-control @error('password') is-invalid @enderror" placeholder="Kosongkan jika tidak ingin mengganti password" style="min-height: 44px;">
              <div class="input-group-append">
                <button type="button" class="btn btn-outline-secondary toggle-pw-btn" data-target="admin-password-input" title="Tampilkan / Sembunyikan Password">
                  <i class="fas fa-eye"></i>
                </button>
              </div>
            </div>
            @error('password')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
          </div>

          <div class="col-md-6 form-group">
            <label class="font-weight-bold text-dark" style="font-size: 12.5px;">Konfirmasi Password Baru</label>
            <div class="input-group">
              <input type="password" name="password_confirmation" id="admin-password-confirm-input" class="form-control" placeholder="Ulangi password baru jika mengganti password" style="min-height: 44px;">
              <div class="input-group-append">
                <button type="button" class="btn btn-outline-secondary toggle-pw-btn" data-target="admin-password-confirm-input" title="Tampilkan / Sembunyikan Konfirmasi Password">
                  <i class="fas fa-eye"></i>
                </button>
              </div>
            </div>
          </div>

          <div class="col-md-6 form-group">
            <label class="font-weight-bold text-dark" style="font-size: 12.5px;">No. HP</label>
            <input type="text" name="no_hp" class="form-control" value="{{ old('no_hp', $admin->no_hp) }}" style="min-height: 44px;">
          </div>

          <div class="col-md-6 form-group">
            <label class="font-weight-bold text-dark" style="font-size: 12.5px;">Alamat</label>
            <input type="text" name="alamat" class="form-control" value="{{ old('alamat', $admin->alamat) }}" style="min-height: 44px;">
          </div>
        </div>
      </div>

      <div class="card-footer bg-light d-flex justify-content-end" style="gap: 10px;">
        <a href="{{ route('admins.index') }}" class="btn btn-outline-secondary font-weight-bold px-4" style="min-height: 44px; display: inline-flex; align-items: center;">Batal</a>
        <button type="submit" class="btn font-weight-bold px-4" style="background: #047857; color: #ffffff; min-height: 44px;">
          <i class="fas fa-save mr-1"></i> Simpan Perubahan
        </button>
      </div>
    </form>
  </div>
</div>
@endsection

@push('script')
<script>
$(function() {
  const syncCheckAll = () => {
    const total = $('.shop-checkbox').length;
    const checked = $('.shop-checkbox:checked').length;
    $('#checkAllShops').prop('checked', total > 0 && total === checked);
    $('#shop-selected-counter').text('(' + checked + ' dari ' + total + ' dipilih)');
  };
  syncCheckAll();
  $('#checkAllShops').on('change', function() {
    $('.shop-checkbox').prop('checked', $(this).is(':checked'));
    syncCheckAll();
  });
  $('.shop-checkbox').on('change', syncCheckAll);

  $('.toggle-pw-btn').on('click', function() {
    const targetId = $(this).data('target');
    const input = document.getElementById(targetId);
    const icon = this.querySelector('i');
    if (!input) return;
    if (input.type === 'password') {
      input.type = 'text';
      if (icon) icon.className = 'fas fa-eye-slash';
    } else {
      input.type = 'password';
      if (icon) icon.className = 'fas fa-eye';
    }
  });
});
</script>
@endpush
