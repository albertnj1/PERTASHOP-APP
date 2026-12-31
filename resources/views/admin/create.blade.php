@extends('layouts.master')
@section('title', 'Tambah Admin Cabang')

@section('content')
<div class="container-fluid py-2">
  <div class="p-4 mb-4" style="background: #14261b; color: #ffffff; border-radius: 14px;">
    <div class="d-flex flex-wrap align-items-center justify-content-between" style="gap: 12px;">
      <div>
        <div style="font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.06em; color: #a7f3d0;">Master Data &bull; Admin Cabang</div>
        <h1 class="mb-0 mt-1" style="font-size: 22px; font-weight: 800; color: #ffffff;">Tambah Admin Cabang</h1>
      </div>
      <a href="{{ route('admins.index') }}" class="btn btn-sm btn-light font-weight-bold px-3" style="min-height: 38px; border-radius: 8px; display: inline-flex; align-items: center;">
        <i class="fas fa-arrow-left mr-1"></i> Kembali
      </a>
    </div>
  </div>

  <div class="card border-0 shadow-sm" style="border-radius: 14px; border: 1px solid #e2e8f0 !important;">
    <form action="{{ route('admins.store') }}" method="POST">
      @csrf
      <div class="card-body p-4">
        <div class="row">
          <div class="col-md-6 form-group">
            <label class="font-weight-bold text-dark" style="font-size: 12.5px;">Nama Lengkap <span class="text-danger">*</span></label>
            <input type="text" name="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name') }}" required style="min-height: 44px;">
            @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
          </div>

          <div class="col-md-12 form-group">
            <div class="d-flex align-items-center justify-content-between mb-2">
              <label class="font-weight-bold text-dark mb-0" style="font-size: 12.5px;">Penugasan Cabang Pertashop (Bisa Pilih Lebih Dari 1) <span class="text-danger">*</span></label>
              <label class="mb-0 small font-weight-bold text-success" style="cursor: pointer;">
                <input type="checkbox" id="checkAllShops" class="mr-1"> Pilih Semua Pertashop
              </label>
            </div>
            <div class="p-3 border rounded @error('shop_ids') border-danger @enderror" style="background: #f8fafc;">
              <div class="row">
                @php $oldShops = array_map('intval', (array) old('shop_ids', [])); @endphp
                @foreach($shops as $s)
                  <div class="col-md-4 col-sm-6 mb-2">
                    <label class="d-flex align-items-center p-2 bg-white border rounded mb-0" style="cursor: pointer; gap: 8px;">
                      <input type="checkbox" name="shop_ids[]" value="{{ $s->id }}" class="shop-checkbox" {{ in_array((int) $s->id, $oldShops, true) ? 'checked' : '' }}>
                      <span class="font-weight-bold text-dark" style="font-size: 13px;">{{ $s->nama }} <small class="text-muted">({{ $s->kode }})</small></span>
                    </label>
                  </div>
                @endforeach
              </div>
            </div>
            @error('shop_ids')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
          </div>

          <div class="col-md-6 form-group">
            <label class="font-weight-bold text-dark" style="font-size: 12.5px;">Email Login <span class="text-danger">*</span></label>
            <input type="email" name="email" class="form-control @error('email') is-invalid @enderror" value="{{ old('email') }}" required style="min-height: 44px;">
            @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
          </div>

          <div class="col-md-6 form-group">
            <label class="font-weight-bold text-dark" style="font-size: 12.5px;">Password Login <span class="text-danger">*</span></label>
            <input type="password" name="password" class="form-control @error('password') is-invalid @enderror" required style="min-height: 44px;">
            <small class="text-muted">Min. 12 karakter, huruf pertama KAPITAL, mengandung huruf kecil, angka &amp; simbol (!@#$%^&amp;* dll).</small>
            @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
          </div>

          <div class="col-md-6 form-group">
            <label class="font-weight-bold text-dark" style="font-size: 12.5px;">No. HP</label>
            <input type="text" name="no_hp" class="form-control" value="{{ old('no_hp') }}" style="min-height: 44px;">
          </div>

          <div class="col-md-6 form-group">
            <label class="font-weight-bold text-dark" style="font-size: 12.5px;">Alamat</label>
            <input type="text" name="alamat" class="form-control" value="{{ old('alamat') }}" style="min-height: 44px;">
          </div>
        </div>
      </div>

      <div class="card-footer bg-light d-flex justify-content-end" style="gap: 10px;">
        <a href="{{ route('admins.index') }}" class="btn btn-outline-secondary font-weight-bold px-4" style="min-height: 44px; display: inline-flex; align-items: center;">Batal</a>
        <button type="submit" class="btn font-weight-bold px-4" style="background: #047857; color: #ffffff; min-height: 44px;">
          <i class="fas fa-save mr-1"></i> Simpan Admin Cabang
        </button>
      </div>
    </form>
  </div>
</div>
@endsection

@push('script')
<script>
$('#checkAllShops').on('change', function() {
  $('.shop-checkbox').prop('checked', $(this).is(':checked'));
});
</script>
@endpush
