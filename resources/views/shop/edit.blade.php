@extends('layouts.master')


@section('content')
    <section class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1>Edit Pertashop</h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="/">Home</a></li>
                        <li class="breadcrumb-item"><a href="{{ route('shops.index') }}">Pertashop</a></li>
                        <li class="breadcrumb-item active">Edit</li>
                    </ol>
                </div>
            </div>
        </div>
    </section>

    <section class="content">
        <div class="container-fluid">
            <div class="card card-primary card-outline">
                <div class="card-header">
                    <div class=" d-flex justify-content-between align-items-center">
                        <h3 class="card-title">Pertashop</h3>
                    </div>

                </div>
                <form id="insertForm" action="{{ route('shops.update', $shop->id) }}" method="POST"
                    class="needs-validation" novalidate>
                    @csrf
                    @method('PUT')
                    <div class="card-body">

                        <div class="form-group row">
                            <label for="corporation_id" class="col-sm-4 col-form-label">Badan Usaha</label>
                            <div class="col-sm-8">
                                <select name="corporation_id" id="corporation_id"
                                    class="form-control @error('corporation_id') is-invalid @enderror">
                                    <option value="">--Pilih Badan Usaha--</option>
                                    @foreach ($corporations as $corporation)
                                        <option value="{{ $corporation->id }}" @selected($corporation->id == old('corporation_id', $shop->corporation_id))>
                                            {{ $corporation->nama }}</option>
                                    @endforeach
                                </select>
                                @error('corporation_id')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="form-group row">
                            <label for="kode" class="col-sm-4 col-form-label">Kode</label>
                            <div class="col-sm-8">
                                <input type="text" class="form-control @error('kode') is-invalid @enderror"
                                    id="kode" name="kode" value="{{ old('kode', $shop->kode) }}">
                                @error('kode')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="form-group row">
                            <label for="ship_to_number" class="col-sm-4 col-form-label">No. Ship To</label>
                            <div class="col-sm-8">
                                <input type="text" class="form-control @error('ship_to_number') is-invalid @enderror"
                                    id="ship_to_number" name="ship_to_number" value="{{ old('ship_to_number', $shop->ship_to_number) }}" placeholder="Contoh: 968592">
                                @error('ship_to_number')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="form-group row">
                            <label for="sold_to_number" class="col-sm-4 col-form-label">No. Sold To</label>
                            <div class="col-sm-8">
                                <input type="text" class="form-control @error('sold_to_number') is-invalid @enderror"
                                    id="sold_to_number" name="sold_to_number" value="{{ old('sold_to_number', $shop->sold_to_number) }}" placeholder="Masukkan nomor Sold To Pertamina">
                                @error('sold_to_number')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="form-group row">
                            <label for="nama" class="col-sm-4 col-form-label">Nama</label>
                            <div class="col-sm-8">
                                <input type="text" class="form-control @error('nama') is-invalid @enderror"
                                    id="nama" name="nama" value="{{ old('nama', $shop->nama) }}">
                                @error('nama')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="form-group row">
                            <label for="alamat" class="col-sm-4 col-form-label">Alamat</label>
                            <div class="col-sm-8">
                                <textarea class="form-control @error('alamat') is-invalid @enderror" id="alamat" name="alamat" rows="3"
                                    required>{{ old('alamat', $shop->alamat) }}</textarea>
                                @error('alamat')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="form-group row">
                            <label for="kapasitas" class="col-sm-4 col-form-label">Kapasitas</label>
                            <div class="col-sm-8">
                                <div class="input-group">

                                    <input type="number" class="form-control @error('kapasitas') is-invalid @enderror"
                                        id="kapasitas" name="kapasitas" value="{{ old('kapasitas', $shop->kapasitas) }}">
                                    <div class="input-group-append">
                                        <span class="input-group-text">&ell;</span>
                                    </div>
                                </div>
                                @error('kapasitas')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="form-group row">
                            <label for="totalisator_awal" class="col-sm-4 col-form-label">Totalisator Awal</label>
                            <div class="col-sm-8">
                                <input type="number" class="form-control @error('totalisator_awal') is-invalid @enderror"
                                    id="totalisator_awal" name="totalisator_awal"
                                    value="{{ old('totalisator_awal', $shop->totalisator_awal) }}">
                                @error('totalisator_awal')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="form-group row">
                            <label for="stik_awal" class="col-sm-4 col-form-label">Stik Awal</label>
                            <div class="col-sm-8">
                                <div class="input-group">

                                    <input type="number" class="form-control @error('stik_awal') is-invalid @enderror"
                                        id="stik_awal" name="stik_awal" value="{{ old('stik_awal', $shop->stik_awal) }}">
                                    <div class="input-group-append">
                                        <span class="input-group-text">cm</span>
                                    </div>
                                </div>
                                @error('stik_awal')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="form-group row">
                            <label for="skala" class="col-sm-4 col-form-label">Skala</label>
                            <div class="col-sm-8">

                                <input type="number" class="form-control @error('skala') is-invalid @enderror"
                                    id="skala" name="skala" value="{{ old('skala', $shop->skala) }}">
                                @error('skala')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="form-group row">
                            <label for="modal_awal" class="col-sm-4 col-form-label">Modal Awal</label>
                            <div class="col-sm-8">
                                <div class="input-group">
                                    <div class="input-group-prepend">
                                        <span class="input-group-text">Rp</span>
                                    </div>
                                    <input type="number" class="form-control @error('modal_awal') is-invalid @enderror"
                                        id="modal_awal" name="modal_awal"
                                        value="{{ old('modal_awal', $shop->modal_awal) }}">
                                </div>
                                @error('modal_awal')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="form-group row">
                            <label for="tanggal_mulai_operasional" class="col-sm-4 col-form-label">Tanggal Mulai Operasional</label>
                            <div class="col-sm-8">
                                <input type="date" class="form-control @error('tanggal_mulai_operasional') is-invalid @enderror"
                                    id="tanggal_mulai_operasional" name="tanggal_mulai_operasional"
                                    value="{{ old('tanggal_mulai_operasional', $shop->tanggal_mulai_operasional) }}">
                                @error('tanggal_mulai_operasional')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="form-group row">
                            <label for="is_shift_based" class="col-sm-4 col-form-label">Sistem Kerja / Penggajian Shift</label>
                            <div class="col-sm-8">
                                @php $currentShiftMode = old('is_shift_based', $shop->isShiftBased() ? '1' : '0'); @endphp
                                <select name="is_shift_based" id="is_shift_based" class="form-control @error('is_shift_based') is-invalid @enderror">
                                    <option value="0" @selected((string)$currentShiftMode === '0')>Reguler / Non-Shift (Harian Penuh)</option>
                                    <option value="1" @selected((string)$currentShiftMode === '1')>Sistem Shift (Shift 1: 06-14, Shift 2: 14-21, Long Shift: 06-18)</option>
                                </select>
                                <small class="form-text text-muted">Dapat diubah kapan saja secara fleksibel antara sistem reguler atau sistem shift.</small>
                                @error('is_shift_based')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="form-group row">
                            <label class="col-sm-4 col-form-label">Koordinat Lokasi GPS &amp; Radius Absen</label>
                            <div class="col-sm-8">
                                <div class="row">
                                    <div class="col-md-4 mb-2">
                                        <input type="text" name="latitude" id="shop_latitude" class="form-control @error('latitude') is-invalid @enderror"
                                            placeholder="Latitude (contoh: -7.392145)" value="{{ old('latitude', $shop->latitude) }}">
                                    </div>
                                    <div class="col-md-4 mb-2">
                                        <input type="text" name="longitude" id="shop_longitude" class="form-control @error('longitude') is-invalid @enderror"
                                            placeholder="Longitude (contoh: 109.245123)" value="{{ old('longitude', $shop->longitude) }}">
                                    </div>
                                    <div class="col-md-4 mb-2">
                                        <div class="input-group">
                                            <input type="number" name="radius_absen_meter" class="form-control @error('radius_absen_meter') is-invalid @enderror"
                                                min="10" max="5000" value="{{ old('radius_absen_meter', $shop->radius_absen_meter ?? 50) }}">
                                            <div class="input-group-append"><span class="input-group-text">m</span></div>
                                        </div>
                                    </div>
                                </div>
                                <div class="mb-2">
                                    <div class="input-group input-group-sm">
                                        <input type="text" id="shop_gmaps_paste" class="form-control"
                                            placeholder="Tempel koordinat (-7.451234, 109.245678) atau link Google Maps di sini..."
                                            oninput="parseGmapsShopCoords(this.value)">
                                        <div class="input-group-append">
                                            <a href="https://maps.google.com" target="_blank" class="btn btn-outline-primary">
                                                <i class="fas fa-map-marked-alt mr-1"></i> Buka Google Maps
                                            </a>
                                        </div>
                                    </div>
                                </div>
                                <div class="d-flex flex-wrap align-items-center" style="gap: 8px;">
                                    <button type="button" class="btn btn-sm btn-outline-success" onclick="ambilLokasiShop()">
                                        <i class="fas fa-location-arrow mr-1"></i> Ambil Koordinat Lokasi Saat Ini
                                    </button>
                                    <button type="button" class="btn btn-sm btn-outline-secondary" onclick="cekTitikGmapsShop()">
                                        <i class="fas fa-external-link-alt mr-1"></i> Cek Titik di Google Maps
                                    </button>
                                    <small class="text-muted">Default radius presensi operator: <strong>50 meter</strong> dari titik Pertashop.</small>
                                </div>
                                <div id="shop-coord-diag" class="small mt-2"></div>
                                @error('latitude')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                                @error('longitude')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                            </div>
                        </div>
                        <script>
                        function validateShopCoordsDiagnostic() {
                            const diag = document.getElementById('shop-coord-diag');
                            if (!diag) return;
                            const lat = parseFloat(document.getElementById('shop_latitude')?.value || '');
                            const lng = parseFloat(document.getElementById('shop_longitude')?.value || '');
                            if (!Number.isFinite(lat) || !Number.isFinite(lng)) {
                                diag.innerHTML = '<span class="text-warning"><i class="fas fa-exclamation-triangle mr-1"></i> Koordinat belum lengkap.</span>';
                                return;
                            }
                            const inIndoLat = lat >= -11.5 && lat <= 6.5;
                            const inIndoLng = lng >= 94.5 && lng <= 141.5;
                            if (!inIndoLat || !inIndoLng) {
                                diag.innerHTML = '<span class="text-danger font-weight-bold"><i class="fas fa-times-circle mr-1"></i> Peringatan: Koordinat di luar wilayah Indonesia (cek apakah Latitude &amp; Longitude tertukar!).</span>';
                            } else {
                                diag.innerHTML = '<span class="text-success"><i class="fas fa-check-circle mr-1"></i> Format koordinat valid untuk Indonesia (Lat: ' + lat.toFixed(6) + ', Lng: ' + lng.toFixed(6) + ').</span>';
                            }
                        }
                        document.getElementById('shop_latitude')?.addEventListener('input', validateShopCoordsDiagnostic);
                        document.getElementById('shop_longitude')?.addEventListener('input', validateShopCoordsDiagnostic);
                        document.addEventListener('DOMContentLoaded', validateShopCoordsDiagnostic);
                        function parseGmapsShopCoords(raw) {
                            if (!raw) return;
                            const m = String(raw).match(/(-?\d{1,2}\.\d{3,})\s*,\s*(-?\d{1,3}\.\d{3,})/);
                            if (m) {
                                document.getElementById('shop_latitude').value = parseFloat(m[1]).toFixed(7);
                                document.getElementById('shop_longitude').value = parseFloat(m[2]).toFixed(7);
                                validateShopCoordsDiagnostic();
                            }
                        }
                        function cekTitikGmapsShop() {
                            const lat = document.getElementById('shop_latitude').value.trim();
                            const lng = document.getElementById('shop_longitude').value.trim();
                            if (!lat || !lng) {
                                alert('Isi Latitude dan Longitude terlebih dahulu.');
                                return;
                            }
                            window.open('https://maps.google.com/?q=' + encodeURIComponent(lat + ',' + lng), '_blank');
                        }
                        function ambilLokasiShop() {
                            if (!navigator.geolocation) {
                                alert('Browser tidak mendukung GPS.');
                                return;
                            }
                            navigator.geolocation.getCurrentPosition(function(pos) {
                                document.getElementById('shop_latitude').value = pos.coords.latitude.toFixed(7);
                                document.getElementById('shop_longitude').value = pos.coords.longitude.toFixed(7);
                                validateShopCoordsDiagnostic();
                            }, function(err) {
                                alert('Gagal mengambil GPS: ' + err.message);
                            }, { enableHighAccuracy: true, timeout: 10000 });
                        }
                        </script>

                        {{-- <div class="form-group row">
                            <label for="investors" class="col-sm-4 col-form-label">Investor</label>
                            <div class="col-sm-8">
                                <div class="row mb-3">
                                    <div class="col-10">
                                        <select name="investor[]" id="shop_id" class="form-control">
                                            <option value="">--Pilih Investor--</option>
                                        </select>

                                    </div>
                                    <div class="col-2">
                                        <input type="number" class="form-control" id="persentase" name="persentase[]"
                                            placeholder="%" value="">
                                    </div>
                                </div>
                                <div class="row mb-3">
                                    <div class="col-10">
                                        <select name="investor[]" id="shop_id" class="form-control">
                                            <option value="">--Pilih Investor--</option>
                                        </select>

                                    </div>
                                    <div class="col-2">
                                        <input type="number" class="form-control" id="persentase" name="persentase[]"
                                            placeholder="%" value="">
                                    </div>
                                </div>

                            </div>

                        </div> --}}

                    </div>

                    <div class="card-footer">
                        <div class="d-flex justify-content-end">
                            <button type="submit" class="btn btn-primary">Simpan</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </section>
@endsection
