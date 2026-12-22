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

          <div class="col-md-6 form-group">
            <label class="font-weight-bold text-dark" style="font-size: 12.5px;">Penugasan Cabang Pertashop <span class="text-danger">*</span></label>
            <select name="shop_id" class="form-control @error('shop_id') is-invalid @enderror" required style="min-height: 44px;">
              <option value="">-- Pilih Pertashop --</option>
              @foreach($shops as $s)
                <option value="{{ $s->id }}" {{ old('shop_id') == $s->id ? 'selected' : '' }}>{{ $s->nama }} ({{ $s->kode }})</option>
              @endforeach
            </select>
            @error('shop_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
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
