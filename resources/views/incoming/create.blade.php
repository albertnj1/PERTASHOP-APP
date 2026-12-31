@extends('layouts.master')
@section('title', 'Tambah Penerimaan BBM')

@push('style')
<style>
  .inc-masthead {
    background: #14261b;
    color: #ffffff;
    border-radius: 14px;
    padding: 18px 24px;
    box-shadow: 0 4px 16px rgba(20, 38, 27, 0.14);
  }
  .inc-kicker {
    font-size: 11px;
    font-weight: 700;
    letter-spacing: 0.06em;
    text-transform: uppercase;
    color: #a7f3d0;
  }
  .inc-card {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 14px;
    box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
    overflow: hidden;
    height: 100%;
  }
  .inc-card-header {
    padding: 14px 20px;
    background: #f8fafc;
    border-bottom: 1px solid #e2e8f0;
    display: flex;
    align-items: center;
    justify-content: space-between;
  }
  .inc-card-title {
    font-size: 14.5px;
    font-weight: 800;
    color: #0f172a;
    margin: 0;
  }
  .inc-label {
    font-size: 12.5px;
    font-weight: 700;
    color: #334155;
    margin-bottom: 6px;
    display: block;
  }
  .inc-input, .inc-card .form-control {
    min-height: 44px;
    border-radius: 8px;
    border: 1px solid #cbd5e1;
    font-size: 13.5px;
    color: #0f172a;
  }
  .inc-card .form-control:focus {
    border-color: #047857;
    box-shadow: 0 0 0 3px rgba(4, 120, 87, 0.14);
  }
  .inc-card .input-group-text {
    background: #f1f5f9;
    border: 1px solid #cbd5e1;
    color: #475569;
    font-weight: 700;
    font-size: 12.5px;
  }
  .inc-real-box {
    background: #ecfdf5;
    border: 1px solid #a7f3d0;
    border-radius: 10px;
    padding: 12px 14px;
  }
  .inc-btn-submit {
    min-height: 46px;
    padding: 0 28px;
    border-radius: 10px;
    background: #047857;
    border-color: #047857;
    color: #ffffff;
    font-weight: 800;
    font-size: 14px;
  }
  .inc-btn-submit:hover {
    background: #065f46;
    border-color: #065f46;
    color: #ffffff;
  }
  .tabular-nums { font-variant-numeric: tabular-nums; }
</style>
@endpush

@section('content')
<div class="container-fluid py-2">
  {{-- Masthead --}}
  <div class="inc-masthead mb-4">
    <div class="d-flex flex-wrap align-items-center justify-content-between" style="gap: 12px;">
      <div>
        <div class="inc-kicker">Operasional Penerimaan BBM</div>
        <h1 class="mb-1 mt-1" style="font-size: 22px; font-weight: 800; color: #ffffff;">Tambah Penerimaan BBM</h1>
        <p class="mb-0" style="font-size: 13px; color: #cbd5e1;">
          Catat pengiriman DO/SO, pengukuran stik sebelum &amp; sesudah curah, serta density terima lapangan.
        </p>
      </div>
      <a href="{{ route('incomings.index') }}" class="btn btn-sm btn-light font-weight-bold px-3" style="min-height: 38px; border-radius: 8px; display: inline-flex; align-items: center;">
        <i class="fas fa-arrow-left mr-1"></i> Kembali ke Penerimaan
      </a>
    </div>
  </div>

  <form id="insertForm" action="{{ route('incomings.store') }}" method="POST" class="needs-validation" novalidate>
    @csrf

    <div class="ux-guide-banner">
      <span class="font-weight-bold text-dark"><i class="fas fa-info-circle text-primary mr-1"></i>Panduan Penerimaan BBM:</span>
      <span><span class="ux-badge-manual"><i class="fas fa-pen"></i> Isi Manual</span> = Data surat jalan, stik sebelum/sesudah curah, &amp; ukur suhu/density</span>
      <span><span class="ux-badge-auto"><i class="fas fa-calculator"></i> Otomatis</span> = Liter penerimaan real (B−A) &amp; losses/gain dihitung sistem</span>
    </div>

    <div class="row">
      {{-- Kolom Kiri: Data Pengiriman & Order SO --}}
      <div class="col-lg-6 mb-4">
        <div class="inc-card">
          <div class="inc-card-header">
            <h2 class="inc-card-title"><i class="fas fa-truck-loading text-success mr-2"></i>Data Pengiriman &amp; Order SO</h2>
          </div>
          <div class="p-4">
            <div class="form-row">
              <div class="form-group col-md-5">
                <label for="incoming_date" class="inc-label">Hari / Tanggal</label>
                <input type="date" class="form-control @error('incoming_date') is-invalid @enderror"
                  id="incoming_date" name="incoming_date" value="{{ old('incoming_date', date('Y-m-d')) }}">
                @error('incoming_date')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
              </div>

              <div class="form-group col-md-7">
                <label for="purchase_id" class="inc-label">Order (No. SO)</label>
                <select name="purchase_id" id="purchase_id" class="form-control @error('purchase_id') is-invalid @enderror">
                  <option value="">-- Pilih No. SO --</option>

                  @if(isset($pendingSoTrips) && $pendingSoTrips->count() > 0)
                    <optgroup label="Order SO (Multi-Trip)">
                      @foreach ($pendingSoTrips as $trip)
                        <option value="so_trip_{{ $trip->id }}"
                          @selected(old('so_order_trip_id') == $trip->id)
                          data-type="so_trip"
                          data-trip-id="{{ $trip->id }}"
                          data-volume="{{ $trip->quantity_liter }}"
                          data-so-number="{{ $trip->soOrder->so_number }}"
                          data-supplier="{{ $trip->soOrder->supplier->nama ?? '-' }}">
                          [{{ $trip->soOrder->so_number }}] - Trip {{ $trip->trip_number }}/{{ $trip->soOrder->total_trips }} ({{ number_format($trip->quantity_liter, 0, ',', '.') }} L | {{ $trip->estimated_delivery_date->format('d/m/Y') }})
                        </option>
                      @endforeach
                    </optgroup>
                  @endif

                  @if($purchases->count() > 0)
                    <optgroup label="Pembelian DO (Legacy)">
                      @foreach ($purchases as $purchase)
                        <option value="{{ $purchase->id }}" @selected($purchase->id == old('purchase_id'))
                          data-type="purchase"
                          data-purchase='@json($purchase)'>
                          {{ $purchase->no_so }}
                        </option>
                      @endforeach
                    </optgroup>
                  @endif
                </select>
                <input type="hidden" name="so_order_trip_id" id="so_order_trip_id" value="{{ old('so_order_trip_id') }}">
                @error('purchase_id')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                @error('so_order_trip_id')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
              </div>
            </div>

            <div id="so-trip-info" class="alert alert-info mb-3 py-2 px-3" style="display: none; font-size: 0.85rem; border-radius: 8px;">
              <i class="fas fa-info-circle mr-1"></i>
              <strong>SO Trip:</strong> <span id="so-trip-detail"></span>
            </div>

            <div class="form-row">
              <div class="form-group col-md-4">
                <label for="sopir" class="inc-label">Sopir</label>
                <input type="text" class="form-control @error('sopir') is-invalid @enderror" id="sopir" name="sopir" value="{{ old('sopir') }}" placeholder="Nama sopir">
                @error('sopir')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
              </div>
              <div class="form-group col-md-4">
                <label for="no_polisi" class="inc-label">Plat Tanki</label>
                <input type="text" class="form-control @error('no_polisi') is-invalid @enderror" id="no_polisi" name="no_polisi" value="{{ old('no_polisi') }}" placeholder="R 1234 XX">
                @error('no_polisi')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
              </div>
              <div class="form-group col-md-4">
                <label for="asal_pengirim" class="inc-label">Asal Pengirim</label>
                <input type="text" class="form-control @error('asal_pengirim') is-invalid @enderror" id="asal_pengirim" name="asal_pengirim" value="{{ old('asal_pengirim') }}" placeholder="Depo / Maos">
                @error('asal_pengirim')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
              </div>
            </div>

            <hr class="my-3">
            <h3 class="h6 font-weight-bold text-dark mb-3">Pengukuran Surat Jalan &amp; Waktu</h3>

            <div class="form-row">
              <div class="form-group col-md-4">
                <label for="maos_volume" class="inc-label">Volume</label>
                <div class="input-group">
                  <input type="number" step="0.01" class="form-control tabular-nums" id="maos_volume" name="maos_volume" value="{{ old('maos_volume') }}">
                  <div class="input-group-append"><span class="input-group-text">&ell;</span></div>
                </div>
              </div>
              <div class="form-group col-md-4">
                <label for="maos_suhu" class="inc-label">Suhu</label>
                <input type="number" step="0.01" class="form-control tabular-nums" id="maos_suhu" name="maos_suhu" value="{{ old('maos_suhu') }}">
              </div>
              <div class="form-group col-md-4">
                <label for="maos_density" class="inc-label">Density</label>
                <input type="number" step="0.001" class="form-control tabular-nums" id="maos_density" name="maos_density" value="{{ old('maos_density') }}">
              </div>
            </div>

            <div class="form-row">
              <div class="form-group col-md-6 mb-0">
                <label for="jam_berangkat" class="inc-label">Jam Berangkat</label>
                <input type="time" class="form-control" id="jam_berangkat" name="jam_berangkat" value="{{ old('jam_berangkat') }}">
              </div>
              <div class="form-group col-md-6 mb-0">
                <label for="jam_tiba" class="inc-label">Jam Tiba</label>
                <input type="time" class="form-control" id="jam_tiba" name="jam_tiba" value="{{ old('jam_tiba') }}">
              </div>
            </div>

            @if(Auth::user()->role == 'admin' || Auth::user()->role == 'super-admin')
              <hr class="my-3">
              <h3 class="h6 font-weight-bold text-danger mb-3">Data Admin / Superadmin</h3>
              <div class="form-row">
                <div class="form-group col-md-6 mb-0">
                  <label for="stock_terima_bbm" class="inc-label">Stock Terima BBM</label>
                  <input type="number" step="0.01" class="form-control tabular-nums" id="stock_terima_bbm" name="stock_terima_bbm" value="{{ old('stock_terima_bbm') }}">
                </div>
                <div class="form-group col-md-6 mb-0">
                  <label for="dens_temp" class="inc-label">Dens / Temp</label>
                  <input type="text" class="form-control" id="dens_temp" name="dens_temp" value="{{ old('dens_temp') }}">
                </div>
              </div>
            @endif
          </div>
        </div>
      </div>

      {{-- Kolom Kanan: Pengukuran Terima (Real) & Data Terima Lapangan --}}
      <div class="col-lg-6 mb-4">
        <div class="inc-card">
          <div class="inc-card-header">
            <h2 class="inc-card-title"><i class="fas fa-ruler-vertical text-success mr-2"></i>Pengukuran Terima (Real) &amp; Lapangan</h2>
          </div>
          <div class="p-4">
            <div class="form-group">
              <label for="stik_awal" class="inc-label">A. Sebelum Curah (Stik)</label>
              <div class="form-row">
                <div class="col-6">
                  <div class="input-group">
                    <input type="number" step="0.01" class="form-control tabular-nums @error('stik_awal') is-invalid @enderror" id="stik_awal" name="stik_awal" value="{{ old('stik_awal') }}" placeholder="0">
                    <div class="input-group-append"><span class="input-group-text">cm</span></div>
                  </div>
                  @error('stik_awal')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                </div>
                <div class="col-6">
                  <div class="input-group">
                    <input type="number" class="form-control tabular-nums" id="stok_awal" name="stok_awal" value="{{ old('stok_awal') }}" readonly style="background: #f1f5f9;">
                    <div class="input-group-append"><span class="input-group-text">&ell;</span></div>
                  </div>
                </div>
              </div>
            </div>

            <div class="form-group">
              <label for="stik_akhir" class="inc-label">B. Stik Setelah Curah</label>
              <div class="form-row">
                <div class="col-6">
                  <div class="input-group">
                    <input type="number" step="0.01" class="form-control tabular-nums @error('stik_akhir') is-invalid @enderror" id="stik_akhir" name="stik_akhir" value="{{ old('stik_akhir') }}" placeholder="0">
                    <div class="input-group-append"><span class="input-group-text">cm</span></div>
                  </div>
                  @error('stik_akhir')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                </div>
                <div class="col-6">
                  <div class="input-group">
                    <input type="number" class="form-control tabular-nums" id="stok_akhir" name="stok_akhir" value="{{ old('stok_akhir') }}" readonly style="background: #f1f5f9;">
                    <div class="input-group-append"><span class="input-group-text">&ell;</span></div>
                  </div>
                </div>
              </div>
            </div>

            <div class="inc-real-box mb-4">
              <label for="penerimaan_real" class="inc-label text-success mb-2">
                <i class="fas fa-check-circle mr-1" aria-hidden="true"></i> Penerimaan Real (B - A)
              </label>
              <div class="input-group">
                <input type="number" step="0.01" class="form-control tabular-nums @error('penerimaan_real') is-invalid @enderror"
                  id="penerimaan_real" name="penerimaan_real" value="{{ old('penerimaan_real') }}" readonly
                  style="background-color: #ffffff; font-weight: 800; color: #065f46; font-size: 16px;">
                <div class="input-group-append"><span class="input-group-text">&ell;</span></div>
              </div>
            </div>

            <hr class="my-3">
            <h3 class="h6 font-weight-bold text-dark mb-3">Data Terima Lapangan</h3>

            <div class="form-row">
              <div class="form-group col-md-4">
                <label for="terima_volume" class="inc-label">Volume Terima</label>
                <div class="input-group">
                  <input type="number" step="0.01" class="form-control tabular-nums" id="terima_volume" name="terima_volume" value="{{ old('terima_volume') }}">
                  <div class="input-group-append"><span class="input-group-text">&ell;</span></div>
                </div>
              </div>
              <div class="form-group col-md-4">
                <label for="terima_suhu" class="inc-label">Suhu Terima</label>
                <input type="number" step="0.01" class="form-control tabular-nums" id="terima_suhu" name="terima_suhu" value="{{ old('terima_suhu') }}">
              </div>
              <div class="form-group col-md-4">
                <label for="terima_density" class="inc-label">Density Terima</label>
                <input type="number" step="0.001" class="form-control tabular-nums" id="terima_density" name="terima_density" value="{{ old('terima_density') }}">
              </div>
            </div>
          </div>

          <div class="px-4 py-3 bg-light border-top d-flex justify-content-end" style="gap: 10px;">
            <a href="{{ route('incomings.index') }}" class="btn btn-outline-secondary font-weight-bold px-4" style="min-height: 46px; border-radius: 10px; display: inline-flex; align-items: center;">
              Batal
            </a>
            <button type="submit" class="btn inc-btn-submit">
              <i class="fas fa-save mr-1"></i> Simpan Penerimaan
            </button>
          </div>
        </div>
      </div>
    </div>
  </form>
</div>
@endsection

@push('script')
    <script>
        const table53Grid = {
            0.700: {0.0: 0.6869, 5.0: 0.6913, 10.0: 0.6957, 15.0: 0.7000, 20.0: 0.7043, 25.0: 0.7085, 30.0: 0.7127, 35.0: 0.7168, 40.0: 0.7209, 45.0: 0.7249, 50.0: 0.7289},
            0.710: {0.0: 0.6971, 5.0: 0.7014, 10.0: 0.7057, 15.0: 0.7100, 20.0: 0.7142, 25.0: 0.7184, 30.0: 0.7225, 35.0: 0.7265, 40.0: 0.7305, 45.0: 0.7345, 50.0: 0.7384},
            0.720: {0.0: 0.7073, 5.0: 0.7116, 10.0: 0.7158, 15.0: 0.7200, 20.0: 0.7241, 25.0: 0.7282, 30.0: 0.7323, 35.0: 0.7362, 40.0: 0.7402, 45.0: 0.7441, 50.0: 0.7479},
            0.730: {0.0: 0.7175, 5.0: 0.7217, 10.0: 0.7259, 15.0: 0.7300, 20.0: 0.7341, 25.0: 0.7381, 30.0: 0.7421, 35.0: 0.7460, 40.0: 0.7499, 45.0: 0.7536, 50.0: 0.7573},
            0.740: {0.0: 0.7277, 5.0: 0.7319, 10.0: 0.7360, 15.0: 0.7400, 20.0: 0.7440, 25.0: 0.7480, 30.0: 0.7518, 35.0: 0.7557, 40.0: 0.7594, 45.0: 0.7631, 50.0: 0.7667},
            0.750: {0.0: 0.7379, 5.0: 0.7420, 10.0: 0.7460, 15.0: 0.7500, 20.0: 0.7539, 25.0: 0.7578, 30.0: 0.7616, 35.0: 0.7653, 40.0: 0.7689, 45.0: 0.7728, 50.0: 0.7767},
            0.760: {0.0: 0.7471, 5.0: 0.7511, 10.0: 0.7551, 15.0: 0.7590, 20.0: 0.7628, 25.0: 0.7666, 30.0: 0.7708, 35.0: 0.7748, 40.0: 0.7787, 45.0: 0.7825, 50.0: 0.7863}
        };

        function getDensity15C(obsDens, obsTemp) {
            if (obsDens < 0.700 || obsDens > 0.760 || obsTemp < 0 || obsTemp > 50) return null;
            let densKeys = Object.keys(table53Grid).map(Number).sort((a,b)=>a-b);
            let tempKeys = Object.keys(table53Grid[0.7]).map(Number).sort((a,b)=>a-b);

            let d1 = Math.max(...densKeys.filter(d => d <= obsDens));
            let d2 = Math.min(...densKeys.filter(d => d >= obsDens));
            let t1 = Math.max(...tempKeys.filter(t => t <= obsTemp));
            let t2 = Math.min(...tempKeys.filter(t => t >= obsTemp));

            let val_t1, val_t2;
            if (d1 === d2) {
                val_t1 = table53Grid[d1][t1];
                val_t2 = table53Grid[d1][t2];
            } else {
                let fd = (obsDens - d1) / (d2 - d1);
                val_t1 = table53Grid[d1][t1] + fd * (table53Grid[d2][t1] - table53Grid[d1][t1]);
                val_t2 = table53Grid[d1][t2] + fd * (table53Grid[d2][t2] - table53Grid[d1][t2]);
            }
            if (t1 === t2) return val_t1;
            let ft = (obsTemp - t1) / (t2 - t1);
            return val_t1 + ft * (val_t2 - val_t1);
        }

        $(document).ready(function() {
            $('#purchase_id').on('change', function() {
                let selectedOption = $(this).find(':selected');
                let type = selectedOption.data('type');

                if (type === 'so_trip') {
                    let tripId = selectedOption.data('trip-id');
                    $('#so_order_trip_id').val(tripId);
                    $(this).attr('name', '_purchase_id_disabled');

                    let soNum = selectedOption.data('so-number');
                    let supplier = selectedOption.data('supplier');
                    let volume = parseFloat(selectedOption.data('volume')) || 0;
                    $('#so-trip-detail').text(`${soNum} | Supplier: ${supplier} | Volume: ${volume.toLocaleString('id-ID')} L`);
                    $('#so-trip-info').slideDown(200);
                } else {
                    $('#so_order_trip_id').val('');
                    $(this).attr('name', 'purchase_id');
                    $('#so-trip-info').slideUp(200);
                }
            });

            if ($('#purchase_id').val()) {
                $('#purchase_id').trigger('change');
            }

            $('#stik_akhir, #stik_awal, #purchase_id').on('input change', function() {
                let stik_akhir = parseFloat($('#stik_akhir').val()) || 0;
                let stik_awal = parseFloat($('#stik_awal').val()) || 0;
                let skala = {{ $shop->skala ?? 1 }};
                let stok_akhir = stik_akhir * skala;
                let stok_awal = stik_awal * skala;
                let volume_aktual = stok_akhir - stok_awal;
                $('#stok_awal').val(stok_awal.toFixed(2));
                $('#stok_akhir').val(stok_akhir.toFixed(2));
                $('#penerimaan_real').val(volume_aktual.toFixed(2));

                let selectedSO = $('#purchase_id').find(':selected');
                let expectedVolume = 0;

                if (selectedSO.data('type') === 'so_trip') {
                    expectedVolume = parseFloat(selectedSO.data('volume')) || 0;
                } else if (selectedSO.val() && selectedSO.data('purchase')) {
                    expectedVolume = parseFloat(selectedSO.data('purchase').volume) || 0;
                }

                if (expectedVolume > 0) {
                    let diff = volume_aktual - expectedVolume;
                    let lgText = diff > 0 ? `Gain: +${formatNumber(diff)} ℓ` : (diff < 0 ? `Loses: ${formatNumber(diff)} ℓ` : `Loses/Gain: 0`);
                    let lgColor = diff > 0 ? 'text-success' : (diff < -6 ? 'text-danger' : 'text-primary');

                    if ($('#losses_gain_feedback').length === 0) {
                        $('#penerimaan_real').parent().after(`<div id="losses_gain_feedback" class="mt-2 font-weight-bold ${lgColor}">${lgText}</div>`);
                    } else {
                        $('#losses_gain_feedback').removeClass('text-success text-danger text-primary').addClass(lgColor).html(lgText);
                    }
                } else {
                    $('#losses_gain_feedback').remove();
                }
            });

            $('#terima_suhu, #terima_density').on('input', function() {
                let suhu = parseFloat($('#terima_suhu').val());
                let density = parseFloat($('#terima_density').val());

                if (!isNaN(suhu) && !isNaN(density)) {
                    let d15 = getDensity15C(density, suhu);
                    let isPertamax = density >= 0.700 && density <= 0.759;

                    let feedbackHtml = '';
                    if (isPertamax) {
                        feedbackHtml = `<span class="text-success font-weight-bold"><i class="fas fa-check-circle"></i> Terindikasi Pertamax (Density 15°C: ${d15 ? d15.toFixed(3) : '-'})</span>`;
                    } else {
                        feedbackHtml = `<span class="text-danger font-weight-bold"><i class="fas fa-times-circle"></i> Bukan Pertamax (Di luar rentang 0.700-0.759)</span>`;
                    }

                    if ($('#pertamax_feedback').length === 0) {
                        $('#terima_density').parent().after(`<div id="pertamax_feedback" class="mt-2">${feedbackHtml}</div>`);
                    } else {
                        $('#pertamax_feedback').html(feedbackHtml);
                    }
                } else {
                    $('#pertamax_feedback').remove();
                }
            });

            $('form#insertForm').on('submit', function() {
                let selectedType = $('#purchase_id').find(':selected').data('type');
                if (selectedType === 'so_trip') {
                    $('#purchase_id').attr('name', 'purchase_id').val('');
                }
            });
        });
    </script>
@endpush
