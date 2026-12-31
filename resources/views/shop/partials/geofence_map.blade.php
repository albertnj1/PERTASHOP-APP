@php
    $latVal = old('latitude', $shop?->latitude);
    $lngVal = old('longitude', $shop?->longitude);
    $radVal = old('radius_absen_meter', $shop?->radius_absen_meter ?? 50);
@endphp

@push('style')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="" />
<style>
    #shop-geofence-map {
        width: 100%;
        height: 290px;
        border-radius: 10px;
        border: 1px solid #cbd5e1;
        z-index: 1;
    }
</style>
@endpush

<div class="form-group row">
    <label class="col-sm-4 col-form-label">Lokasi GPS &amp; Radius Absen (Geofencing)</label>
    <div class="col-sm-8">
        <div class="row">
            <div class="col-md-4 mb-2">
                <label class="small text-muted mb-1" for="shop_latitude">Latitude</label>
                <input type="text" name="latitude" id="shop_latitude" class="form-control @error('latitude') is-invalid @enderror"
                    placeholder="Contoh: -7.503186" value="{{ $latVal }}">
            </div>
            <div class="col-md-4 mb-2">
                <label class="small text-muted mb-1" for="shop_longitude">Longitude</label>
                <input type="text" name="longitude" id="shop_longitude" class="form-control @error('longitude') is-invalid @enderror"
                    placeholder="Contoh: 109.265513" value="{{ $lngVal }}">
            </div>
            <div class="col-md-4 mb-2">
                <label class="small text-muted mb-1" for="shop_radius_absen_meter">Radius Absensi</label>
                <div class="input-group">
                    <input type="number" name="radius_absen_meter" id="shop_radius_absen_meter"
                        class="form-control @error('radius_absen_meter') is-invalid @enderror"
                        min="10" max="5000" value="{{ $radVal }}">
                    <div class="input-group-append"><span class="input-group-text">m</span></div>
                </div>
            </div>
        </div>

        <div class="mb-2">
            <div class="input-group input-group-sm">
                <input type="text" id="shop_gmaps_paste" class="form-control"
                    placeholder="Tempel koordinat (-7.503186, 109.265513) atau link Google Maps di sini..."
                    oninput="parseGmapsShopCoords(this.value)">
                <div class="input-group-append">
                    <a href="https://maps.google.com" target="_blank" class="btn btn-outline-primary">
                        <i class="fas fa-map-marked-alt mr-1"></i> Buka Google Maps
                    </a>
                </div>
            </div>
        </div>

        <div class="d-flex flex-wrap align-items-center mb-2" style="gap: 8px;">
            <button type="button" class="btn btn-sm btn-outline-success" onclick="ambilLokasiShop()">
                <i class="fas fa-location-arrow mr-1"></i> Ambil Koordinat Lokasi Saat Ini
            </button>
            <button type="button" class="btn btn-sm btn-outline-secondary" onclick="cekTitikGmapsShop()">
                <i class="fas fa-external-link-alt mr-1"></i> Cek Titik di Google Maps
            </button>
            <small class="text-muted">Klik atau geser pin di peta untuk mengisi Latitude &amp; Longitude otomatis. Default radius: <strong>50 m</strong>.</small>
        </div>

        <div id="shop-geofence-map" class="mb-2"></div>
        <div id="shop-coord-diag" class="small mt-1"></div>

        @error('latitude')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
        @error('longitude')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
        @error('radius_absen_meter')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
    </div>
</div>

@push('script')
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
<script>
(function() {
    const defaultLat = -7.4750000;
    const defaultLng = 109.2450000;
    const latInput = document.getElementById('shop_latitude');
    const lngInput = document.getElementById('shop_longitude');
    const radInput = document.getElementById('shop_radius_absen_meter');
    const mapContainer = document.getElementById('shop-geofence-map');

    let map = null;
    let marker = null;
    let circle = null;

    function getParsedCoords() {
        const lat = parseFloat(latInput?.value || '');
        const lng = parseFloat(lngInput?.value || '');
        const rad = Math.max(10, Math.min(5000, parseInt(radInput?.value || '50', 10) || 50));
        return {
            valid: Number.isFinite(lat) && Number.isFinite(lng) && lat >= -90 && lat <= 90 && lng >= -180 && lng <= 180,
            lat: Number.isFinite(lat) ? lat : defaultLat,
            lng: Number.isFinite(lng) ? lng : defaultLng,
            rad: rad
        };
    }

    window.validateShopCoordsDiagnostic = function() {
        const diag = document.getElementById('shop-coord-diag');
        if (!diag) return;
        const c = getParsedCoords();
        if (!c.valid) {
            diag.innerHTML = '<span class="text-warning"><i class="fas fa-exclamation-triangle mr-1"></i> Koordinat belum lengkap. Klik peta atau tempel koordinat Google Maps.</span>';
            return;
        }
        const inIndoLat = c.lat >= -11.5 && c.lat <= 6.5;
        const inIndoLng = c.lng >= 94.5 && c.lng <= 141.5;
        if (!inIndoLat || !inIndoLng) {
            diag.innerHTML = '<span class="text-danger font-weight-bold"><i class="fas fa-times-circle mr-1"></i> Peringatan: Koordinat di luar wilayah Indonesia (cek apakah Latitude &amp; Longitude tertukar!).</span>';
        } else {
            diag.innerHTML = '<span class="text-success"><i class="fas fa-check-circle mr-1"></i> Koordinat valid (Lat: ' + c.lat.toFixed(7) + ', Lng: ' + c.lng.toFixed(7) + ', Radius: ' + c.rad + ' m).</span>';
        }
    };

    function syncMapFromInputs(panToCenter = true) {
        if (!map || typeof L === 'undefined') return;
        const c = getParsedCoords();
        if (marker) {
            marker.setLatLng([c.lat, c.lng]);
        }
        if (circle) {
            circle.setLatLng([c.lat, c.lng]);
            circle.setRadius(c.rad);
        }
        if (panToCenter && c.valid) {
            map.setView([c.lat, c.lng], Math.max(map.getZoom(), 17));
        }
    }

    function setInputsFromMap(lat, lng) {
        if (latInput) latInput.value = lat.toFixed(7);
        if (lngInput) lngInput.value = lng.toFixed(7);
        syncMapFromInputs(false);
        window.validateShopCoordsDiagnostic();
    }

    function initGeofenceMap() {
        if (!mapContainer || typeof L === 'undefined') return;
        const c = getParsedCoords();
        const zoom = c.valid ? 17 : 12;

        map = L.map(mapContainer).setView([c.lat, c.lng], zoom);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; OpenStreetMap contributors'
        }).addTo(map);

        marker = L.marker([c.lat, c.lng], { draggable: true }).addTo(map);
        circle = L.circle([c.lat, c.lng], {
            color: '#047857',
            fillColor: '#10b981',
            fillOpacity: 0.18,
            radius: c.rad
        }).addTo(map);

        marker.on('dragend', function(e) {
            const pos = e.target.getLatLng();
            setInputsFromMap(pos.lat, pos.lng);
        });

        map.on('click', function(e) {
            setInputsFromMap(e.latlng.lat, e.latlng.lng);
        });

        setTimeout(() => map.invalidateSize(), 250);
    }

    window.parseGmapsShopCoords = function(raw) {
        if (!raw) return;
        const m = String(raw).match(/(-?\d{1,2}\.\d{3,})\s*,\s*(-?\d{1,3}\.\d{3,})/);
        if (m) {
            if (latInput) latInput.value = parseFloat(m[1]).toFixed(7);
            if (lngInput) lngInput.value = parseFloat(m[2]).toFixed(7);
            syncMapFromInputs(true);
            window.validateShopCoordsDiagnostic();
        }
    };

    window.cekTitikGmapsShop = function() {
        const lat = (latInput?.value || '').trim();
        const lng = (lngInput?.value || '').trim();
        if (!lat || !lng) {
            alert('Isi Latitude dan Longitude terlebih dahulu.');
            return;
        }
        window.open('https://maps.google.com/?q=' + encodeURIComponent(lat + ',' + lng), '_blank');
    };

    window.ambilLokasiShop = function() {
        if (!navigator.geolocation) {
            alert('Browser tidak mendukung GPS.');
            return;
        }
        navigator.geolocation.getCurrentPosition(function(pos) {
            if (latInput) latInput.value = pos.coords.latitude.toFixed(7);
            if (lngInput) lngInput.value = pos.coords.longitude.toFixed(7);
            syncMapFromInputs(true);
            window.validateShopCoordsDiagnostic();
        }, function(err) {
            alert('Gagal mengambil GPS: ' + err.message);
        }, { enableHighAccuracy: true, timeout: 15000, maximumAge: 0 });
    };

    latInput?.addEventListener('input', function() { syncMapFromInputs(true); window.validateShopCoordsDiagnostic(); });
    lngInput?.addEventListener('input', function() { syncMapFromInputs(true); window.validateShopCoordsDiagnostic(); });
    radInput?.addEventListener('input', function() { syncMapFromInputs(false); window.validateShopCoordsDiagnostic(); });

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function() {
            initGeofenceMap();
            window.validateShopCoordsDiagnostic();
        });
    } else {
        initGeofenceMap();
        window.validateShopCoordsDiagnostic();
    }
})();
</script>
@endpush
