@extends('layouts.master')


@section('content')
    <section class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1>Tambah Laporan Harian</h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="/">Home</a></li>
                        <li class="breadcrumb-item"><a href="{{ route('daily-reports.index') }}">Laporan Harian</a></li>
                        <li class="breadcrumb-item active">Tambah</li>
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
                        <h3 class="card-title">Laporan Harian</h3>
                        <div>
                            <span id="draft-indicator" class="badge badge-secondary" style="display:none;"><i class="fas fa-save mr-1" aria-hidden="true"></i>Draft tersimpan</span>
                            <button type="button" id="btn-clear-draft" class="btn btn-xs btn-outline-danger ml-2" style="display:none;" onclick="clearDraft()"><i class="fas fa-trash-alt mr-1" aria-hidden="true"></i>Hapus Draft</button>
                        </div>
                    </div>

                </div>
                <form id="insertForm" action="{{ route('daily-reports.store') }}" method="POST" enctype="multipart/form-data" class="needs-validation"
                    novalidate>
                    @csrf
                    <div class="card-body">
                        <div class="ux-guide-banner">
                            <span class="font-weight-bold text-dark"><i class="fas fa-info-circle text-primary mr-1"></i>Panduan Pengisian:</span>
                            <span><span class="ux-badge-manual"><i class="fas fa-pen"></i> Isi Manual</span> = Kotak biru muda yang <strong>wajib / bisa Anda isi</strong></span>
                            <span><span class="ux-badge-auto"><i class="fas fa-calculator"></i> Otomatis</span> = Kotak abu-abu yang <strong>dihitung otomatis oleh sistem</strong></span>
                        </div>

                        <div class="ux-section-title"><span class="ux-step-num">1</span> Identitas Shift &amp; Tanggal Laporan</div>

                        @if(Auth::user()->role !== 'operator')
                            <div class="alert alert-info py-2 px-3 mb-3" style="font-size: 12.5px;">
                                <i class="fas fa-user-shield mr-1"></i>
                                <strong>Mode Super Admin / Admin:</strong> Anda dapat memilih cabang Pertashop dan tanggal laporan (misalnya kemarin) apabila operator lupa membuat laporan harian.
                            </div>

                            <div class="form-group row">
                                <label for="shop_id" class="col-sm-4 col-form-label">Cabang Pertashop <span class="text-danger">*</span></label>
                                <div class="col-sm-8">
                                    <select class="form-control font-weight-bold" id="shop_id" name="shop_id" required
                                        onchange="window.location.href='{{ route('daily-reports.create') }}?shop_id=' + this.value + '&tanggal=' + encodeURIComponent(document.getElementById('tanggal')?.value || '')">
                                        @foreach(($shops ?? collect()) as $s)
                                            <option value="{{ $s->id }}" {{ (int) ($shop->id ?? 0) === (int) $s->id ? 'selected' : '' }}>
                                                {{ $s->kode }} - {{ $s->nama }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            <div class="form-group row">
                                <label for="operator_id" class="col-sm-4 col-form-label">Operator Penanggung Jawab</label>
                                <div class="col-sm-8">
                                    <select class="form-control" id="operator_id" name="operator_id">
                                        @forelse(($operators ?? collect()) as $op)
                                            <option value="{{ $op->id }}" {{ (int) ($operator_id ?? 0) === (int) $op->id ? 'selected' : '' }}>
                                                {{ $op->user->name ?? 'Operator #' . $op->id }}
                                            </option>
                                        @empty
                                            <option value="">-- Belum ada operator terdaftar di cabang ini --</option>
                                        @endforelse
                                    </select>
                                </div>
                            </div>
                        @endif

                        <div class="form-group row">
                            <label for="tanggal" class="col-sm-4 col-form-label">Tanggal</label>
                            <div class="col-sm-8">
                                <div class="input-group">
                                    <input type="date" class="form-control @error('tanggal') is-invalid @enderror"
                                        id="tanggal" name="tanggal" value="{{ old('tanggal', $selectedDate ?? date('Y-m-d')) }}"
                                        {{ Auth::user()->role === 'operator' ? 'readonly' : '' }}
                                        @if(Auth::user()->role !== 'operator')
                                            onchange="window.location.href='{{ route('daily-reports.create') }}?shop_id=' + encodeURIComponent(document.getElementById('shop_id')?.value || '{{ $shop->id ?? '' }}') + '&operator_id=' + encodeURIComponent(document.getElementById('operator_id')?.value || '') + '&tanggal=' + encodeURIComponent(this.value)"
                                        @endif>
                                    @if(Auth::user()->role !== 'operator')
                                        <div class="input-group-append">
                                            <button type="button" class="btn btn-outline-secondary"
                                                onclick="var t=document.getElementById('tanggal'); t.value='{{ \Carbon\Carbon::yesterday()->format('Y-m-d') }}'; t.dispatchEvent(new Event('change'));">
                                                <i class="fas fa-history mr-1"></i> Kemarin
                                            </button>
                                        </div>
                                    @endif
                                </div>
                                @error('tanggal')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="form-group row">
                            <label class="col-sm-4 col-form-label">Perubahan Harga BBM</label>
                            <div class="col-sm-8">
                                <div class="card card-warning card-outline mb-0">
                                    <div class="card-header py-2 d-flex justify-content-between align-items-center" style="cursor:pointer;" onclick="toggleHargaSection()">
                                        <h3 class="card-title text-sm m-0 text-dark">Data Perubahan Harga Hari Ini
                                            @if(isset($todayPriceChanges) && $todayPriceChanges->count() > 0)
                                                <span class="badge badge-warning ml-2">{{ $todayPriceChanges->count() }} perubahan</span>
                                            @endif
                                        </h3>
                                        <span id="harga-section-toggle-icon">{{ (isset($todayPriceChanges) && $todayPriceChanges->count() > 0) ? '▲' : '▼' }}</span>
                                    </div>
                                    <div class="card-body p-3" id="harga-section-body" style="display:{{ (isset($todayPriceChanges) && $todayPriceChanges->count() > 0) ? 'block' : 'none' }};">
                                        @if(isset($todayPriceChanges) && $todayPriceChanges->count() > 0)
                                            <div class="alert alert-info py-2 px-3 mb-3">
                                                <i class="fas fa-info-circle mr-1"></i> 
                                                <strong>Perhatian:</strong> Terdapat perubahan harga pada hari ini:
                                                <ul class="mb-0 mt-1 pl-3">
                                                    @foreach($todayPriceChanges as $change)
                                                        <li>Tanggal {{ \Carbon\Carbon::parse($change->effective_at)->isoFormat('DD MMMM YYYY') }}, Hari {{ \Carbon\Carbon::parse($change->effective_at)->isoFormat('dddd') }}, Jam {{ \Carbon\Carbon::parse($change->effective_at)->format('H:i:s') }} (Harga Baru: Rp {{ number_format($change->harga_jual, 0, ',', '.') }}, Totalisator: {{ formatNumber($change->totalisator_perubahan) }})</li>
                                                    @endforeach
                                                </ul>
                                            </div>
                                        @else
                                            <p class="text-muted text-sm mb-0">Tidak ada data perubahan harga BBM hari ini.</p>
                                        @endif
                                        <div id="price-changes-container">
                                            <!-- Dynamic Price Change Rows will go here -->
                                        </div>
                                        <small class="text-muted d-block mt-2">Data perubahan harga ini otomatis diambil dari entri menu Perubahan Harga yang dilakukan hari ini.</small>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="ux-section-title"><span class="ux-step-num">2</span> Meteran Dispenser &amp; Penjualan BBM</div>

                        <div class="form-group row">
                            <label for="totalisator_awal" class="col-sm-4 col-form-label">Totalisator Awal <span class="ux-badge-auto ml-1">Otomatis</span></label>
                            <div class="col-sm-8">
                                <div class="input-group">
                                    <input type="number" step="0.001" data-fixed-decimals="3" class="form-control" id="totalisator_awal" name="totalisator_awal"
                                        value="{{ number_format($totalisator_awal, 3, '.', '') }}" readonly>
                                    <div class="input-group-append">
                                        <span class="input-group-text">&ell;</span>
                                    </div>
                                </div>
                                <small class="ux-hint">Angka meteran awal otomatis diambil dari penutupan shift sebelumnya.</small>
                            </div>

                        </div>
                        <div class="form-group row">
                            <label for="totalisator_akhir" class="col-sm-4 col-form-label">Totalisator Akhir <span class="text-danger">*</span> <span class="ux-badge-manual ml-1">Isi Manual</span></label>
                            <div class="col-sm-8">
                                <div class="input-group">
                                    <input type="text" inputmode="decimal"
                                        data-indo-force="1" data-allow-decimal="1" data-fixed-decimals="3"
                                        class="form-control comma-decimal-input @error('totalisator_akhir') is-invalid @enderror"
                                        id="totalisator_akhir" name="totalisator_akhir"
                                        placeholder="Contoh: 1.250,500"
                                        value="{{ old('totalisator_akhir') }}" required>
                                    <div class="input-group-append">
                                        <span class="input-group-text">&ell;</span>
                                    </div>
                                </div>
                                <small class="ux-hint">Masukkan angka meteran akhir yang tampil di layar dispenser saat tutup shift.</small>
                                @error('totalisator_akhir')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="form-group row">
                            <label for="test_pump" class="col-sm-4 col-form-label">Test Pump <span class="ux-badge-manual ml-1">Isi Manual</span></label>
                            <div class="col-sm-8">
                                <div class="input-group">
                                    <input type="text" inputmode="decimal" class="form-control comma-decimal-input" id="test_pump" name="test_pump_volume"
                                        value="{{ old('test_pump_volume', 0) }}">
                                    <div class="input-group-append">
                                        <span class="input-group-text">&ell;</span>
                                    </div>
                                </div>
                                <small class="ux-hint">Isi jika ada pengujian takaran/tera dispenser (liter tidak dijual, dikembalikan ke tangki). Biarkan 0 jika tidak ada.</small>
                            </div>
                        </div>

                        <div class="form-group row">
                            <label for="volume_penjualan" class="col-sm-4 col-form-label">Volume Penjualan <span class="ux-badge-auto ml-1">Otomatis</span></label>
                            <div class="col-sm-8">
                                <div class="input-group">
                                    <input type="number" step="0.001" inputmode="decimal" class="form-control" id="volume_penjualan" name="volume_penjualan"
                                        value="{{ old('volume_penjualan', 0) }}" readonly>
                                    <div class="input-group-append">
                                        <span class="input-group-text">&ell;</span>
                                    </div>
                                </div>
                                <small class="ux-hint">Dihitung otomatis: Totalisator Akhir − Totalisator Awal − Test Pump.</small>
                            </div>
                        </div>

                        <div class="form-group row">
                            <label for="harga" class="col-sm-4 col-form-label">Harga per Liter <span class="ux-badge-auto ml-1">Otomatis</span></label>
                            <div class="col-sm-8">
                                <div class="input-group">
                                    <div class="input-group-prepend">
                                        <span class="input-group-text">Rp</span>
                                    </div>
                                    <input type="text" class="form-control" id="harga" value="{{ number_format((float) $harga, 0, ',', '.') }}"
                                        readonly>
                                </div>
                            </div>
                        </div>

                        <div class="form-group row">
                            <label for="rupiah_penjualan" class="col-sm-4 col-form-label">Rupiah Penjualan <span class="ux-badge-auto ml-1">Otomatis</span></label>
                            <div class="col-sm-8">
                                <div class="input-group">
                                    <div class="input-group-prepend">
                                        <span class="input-group-text">Rp</span>
                                    </div>
                                    <input type="text" class="form-control" id="rupiah_penjualan"
                                        value="{{ old('rupiah_penjualan', 0) }}" readonly>
                                </div>
                                <small class="ux-hint">Total uang hasil penjualan BBM (Volume Penjualan × Harga per Liter).</small>
                            </div>
                        </div>

                        <div class="ux-section-title"><span class="ux-step-num">3</span> Stok Tangki, Penerimaan DO &amp; Pengukuran Stik</div>

                        <div class="form-group row">
                            <label for="stik_awal" class="col-sm-4 col-form-label">Stik Awal <span class="ux-badge-auto ml-1">Otomatis</span></label>
                            <div class="col-sm-8">
                                <div class="input-group">
                                    <input type="number" class="form-control" id="stik_awal" name="stik_awal"
                                        value="{{ number_format($stik_awal, 3, '.', '') }}" readonly>
                                    <div class="input-group-append">
                                        <span class="input-group-text">cm</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="form-group row">
                            <label for="stok_awal" class="col-sm-4 col-form-label">Stok Awal <span class="ux-badge-auto ml-1">Otomatis</span></label>
                            <div class="col-sm-8">
                                <div class="input-group">
                                    <input type="number" class="form-control" id="stok_awal" name="stok_awal"
                                        value="{{ number_format($stik_awal * $shop->skala, 3, '.', '') }}" readonly>
                                    <div class="input-group-append">
                                        <span class="input-group-text">&ell;</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="form-group row">
                            <label for="penerimaan" class="col-sm-4 col-form-label">Penerimaan BBM <span class="ux-badge-manual ml-1">Isi Manual</span></label>
                            <div class="col-sm-8">
                                <div class="input-group">
                                    <input type="text" inputmode="decimal" class="form-control comma-decimal-input" id="penerimaan" name="penerimaan_volume"
                                        value="{{ old('penerimaan_volume', 0) }}">
                                    <div class="input-group-append">
                                        <span class="input-group-text">&ell;</span>
                                    </div>
                                </div>
                                @if(isset($pendingSoTrips) && $pendingSoTrips->count() > 0)
                                    <div class="alert alert-success py-2 mt-2 mb-2">
                                        <strong><i class="fas fa-box-open mr-1" aria-hidden="true"></i>Jadwal Pengiriman Order SO (Multi-Trip) Menunggu Diterima:</strong><br>
                                        @foreach($pendingSoTrips as $trip)
                                            <div class="d-flex align-items-center mt-2">
                                                <div class="form-check mr-3">
                                                    <input class="form-check-input pending-so-check" type="checkbox" name="received_so_trip_ids[]" value="{{ $trip->id }}" data-target="#vol_trip_{{ $trip->id }}" id="trip_{{ $trip->id }}">
                                                    <label class="form-check-label" style="font-size: 0.9rem;" for="trip_{{ $trip->id }}">
                                                        <strong>SO: {{ $trip->soOrder->so_number }}</strong> - Trip {{ $trip->trip_number }} dari {{ $trip->soOrder->total_trips }} (Vol: {{ number_format($trip->quantity_liter, 0, ',', '.') }} L | Tgl: {{ $trip->estimated_delivery_date->format('d/m/Y') }})
                                                    </label>
                                                </div>
                                                <div class="input-group input-group-sm" style="width: 150px; display: none;" id="wrap_vol_trip_{{ $trip->id }}">
                                                    <input type="number" step="0.01" class="form-control so-volume-input" name="received_so_trip_volumes[{{ $trip->id }}]" id="vol_trip_{{ $trip->id }}" value="{{ $trip->quantity_liter }}" max="{{ $trip->quantity_liter }}" placeholder="Volume Diterima">
                                                    <div class="input-group-append">
                                                        <span class="input-group-text">&ell;</span>
                                                    </div>
                                                </div>
                                            </div>
                                        @endforeach
                                        <small class="text-muted d-block mt-2">Centang Trip SO yang diterima hari ini. Total volume penerimaan otomatis dihitung.</small>
                                    </div>
                                @endif

                                @if($pendingPurchases->count() > 0)
                                    <div class="alert alert-info py-2 mt-2 mb-0">
                                        <strong><i class="fas fa-clipboard-list mr-1" aria-hidden="true"></i>Ada Pembelian (SO) yang belum diterima!</strong><br>
                                        @foreach($pendingPurchases as $p)
                                            <div class="d-flex align-items-center mt-2">
                                                <div class="form-check mr-3">
                                                    <input class="form-check-input pending-so-check" type="checkbox" name="received_purchases_ids[]" value="{{ $p->id }}" data-target="#vol_{{ $p->id }}" id="so_{{ $p->id }}">
                                                    <label class="form-check-label" style="font-size: 0.9rem;" for="so_{{ $p->id }}">
                                                        SO: <strong>{{ $p->no_so }}</strong> (Sisa: {{ number_format($p->sisa, 0, ',', '.') }} L)
                                                    </label>
                                                </div>
                                                <div class="input-group input-group-sm" style="width: 150px; display: none;" id="wrap_vol_{{ $p->id }}">
                                                    <input type="number" step="0.01" class="form-control so-volume-input" name="received_purchases_volumes[{{ $p->id }}]" id="vol_{{ $p->id }}" value="{{ $p->sisa }}" max="{{ $p->sisa }}" placeholder="Volume Diterima">
                                                    <div class="input-group-append">
                                                        <span class="input-group-text">&ell;</span>
                                                    </div>
                                                </div>
                                            </div>
                                        @endforeach
                                        <small class="text-muted d-block mt-2">Centang SO lalu sesuaikan volumenya (misal dari 6.000 L, baru diterima 2.000 L). Total penerimaan di atas otomatis menyesuaikan.</small>
                                    </div>
                                @endif
                            </div>
                        </div>

                        <div class="form-group row">
                            <label class="col-sm-4 col-form-label">Rincian Pengeluaran Hari Ini</label>
                            <div class="col-sm-8">
                                <div class="card card-info card-outline">
                                    <div class="card-body p-3">
                                        <div class="row">
                                            <div class="col-md-6 mb-2">
                                                <label class="text-xs">Ongkos Bongkar</label>
                                                <input type="text" inputmode="numeric" name="spendings[1]" class="form-control form-control-sm spending-input comma-rupiah-input" value="0">
                                            </div>
                                            <div class="col-md-6 mb-2">
                                                <label class="text-xs">Biaya Transfer</label>
                                                <input type="text" inputmode="numeric" name="spendings[2]" class="form-control form-control-sm spending-input comma-rupiah-input" value="0">
                                            </div>
                                            <div class="col-md-6 mb-2">
                                                <label class="text-xs">Fotocopy & ATK</label>
                                                <input type="text" inputmode="numeric" name="spendings[3]" class="form-control form-control-sm spending-input comma-rupiah-input" value="0">
                                            </div>
                                            <div class="col-md-6 mb-2">
                                                <label class="text-xs">Listrik</label>
                                                <input type="text" inputmode="numeric" name="spendings[4]" class="form-control form-control-sm spending-input comma-rupiah-input" value="0">
                                            </div>
                                            <div class="col-md-6 mb-2">
                                                <label class="text-xs">Air Bersih</label>
                                                <input type="text" inputmode="numeric" name="spendings[5]" class="form-control form-control-sm spending-input comma-rupiah-input" value="0">
                                            </div>
                                            <div class="col-md-6 mb-2">
                                                <label class="text-xs">Cashback</label>
                                                <input type="text" inputmode="numeric" name="spendings[6]" class="form-control form-control-sm spending-input comma-rupiah-input" value="0">
                                            </div>
                                            <div class="col-md-6 mb-2">
                                                <label class="text-xs">Internet</label>
                                                <input type="text" inputmode="numeric" name="spendings[7]" class="form-control form-control-sm spending-input comma-rupiah-input" value="0">
                                            </div>
                                            <div class="col-md-12 mb-2">
                                                <label class="text-xs">Lain-lain</label>
                                                <div class="row">
                                                    <div class="col-md-7">
                                                        <input type="text" name="spending_lain_ket" class="form-control form-control-sm" placeholder="Keterangan">
                                                    </div>
                                                    <div class="col-md-5">
                                                        <input type="text" inputmode="numeric" name="spending_lain_nom" class="form-control form-control-sm spending-input comma-rupiah-input" value="0">
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="form-group row">
                            <label for="stok_akhir_teoritis" class="col-sm-4 col-form-label">Stok Akhir Teoritis</label>
                            <div class="col-sm-8">
                                <div class="input-group">
                                    <input type="number" class="form-control" id="stok_akhir_teoritis"
                                        name="stok_akhir_teoritis" value="{{ old('stok_akhir_teoritis') }}" readonly>
                                    <div class="input-group-append">
                                        <span class="input-group-text">&ell;</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        @if(!empty($isRainOptionShop))
                        <div class="form-group row">
                            <label class="col-sm-4 col-form-label">Kondisi Cuaca / Hujan <span class="ux-badge-manual ml-1">Opsi Khusus</span></label>
                            <div class="col-sm-8">
                                <div class="alert alert-info py-2 px-3 mb-0" style="border-radius: 10px;">
                                    <div class="custom-control custom-checkbox">
                                        <input type="checkbox" class="custom-control-input" id="is_rain_pending_stik" name="is_rain_pending_stik" value="1" {{ old('is_rain_pending_stik') ? 'checked' : '' }}>
                                        <label class="custom-control-label font-weight-bold" for="is_rain_pending_stik" style="cursor: pointer;">
                                            <i class="fas fa-cloud-rain mr-1"></i> Hari ini sedang hujan (gunakan Stok Teoritis sementara)
                                        </label>
                                    </div>
                                    <small class="d-block mt-1 text-dark">Jika dicentang, pengukuran Stik Akhir dilewati sementara dan Stok Akhir Aktual disamakan dengan Stok Teoritis. Besok saat tidak hujan, ajukan Request Edit ke Admin/Super Admin.</small>
                                </div>
                            </div>
                        </div>
                        @endif

                        <div class="form-group row" id="row_stik_akhir">
                            <label for="stik_akhir" class="col-sm-4 col-form-label">Stik Akhir <span class="ux-badge-manual ml-1">Isi Manual</span></label>
                            <div class="col-sm-8">
                                <div class="input-group">
                                    <input type="text" inputmode="decimal" class="form-control comma-decimal-input @error('stik_akhir') is-invalid @enderror"
                                        id="stik_akhir" name="stik_akhir" value="{{ old('stik_akhir') }}">
                                    <div class="input-group-append">
                                        <span class="input-group-text">cm</span>
                                    </div>
                                </div>
                                @error('stik_akhir')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="form-group row">
                            <label for="foto_stik" class="col-sm-4 col-form-label">Foto Bukti Stik Tangki</label>
                            <div class="col-sm-8">
                                <input type="file" class="form-control-file @error('foto_stik') is-invalid @enderror"
                                    id="foto_stik" name="foto_stik" accept="image/*" capture="environment">
                                <small class="text-muted"><i class="fas fa-camera mr-1" aria-hidden="true"></i>Ambil foto stik dari kamera HP atau upload file sebagai bukti fisik.</small>
                                @error('foto_stik')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="form-group row">
                            <label for="stok_akhir_aktual" class="col-sm-4 col-form-label">Stok Akhir Aktual</label>
                            <div class="col-sm-8">
                                <div class="input-group">
                                    <input type="number"
                                        class="form-control @error('stok_akhir_aktual') is-invalid @enderror"
                                        id="stok_akhir_aktual" name="stok_akhir_aktual"
                                        value="{{ old('stok_akhir_aktual') }}" readonly>
                                    <div class="input-group-append">
                                        <span class="input-group-text">&ell;</span>
                                    </div>
                                </div>
                                @error('stok_akhir_aktual')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                            </div>

                        </div>
                        <div class="form-group row">
                            <label for="losses_gain" class="col-sm-4 col-form-label">Gain/Losses</label>
                            <div class="col-sm-8">
                                <div class="input-group">
                                    <input type="number" class="form-control @error('losses_gain') is-invalid @enderror"
                                        id="losses_gain" name="losses_gain" value="{{ old('losses_gain') }}" readonly>
                                    <div class="input-group-append">
                                        <span class="input-group-text">&ell;</span>
                                    </div>
                                </div>
                                @error('losses_gain')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                            </div>

                        </div>

                        <div class="ux-section-title"><span class="ux-step-num">4</span> Pengeluaran Operasional &amp; Kasbon BBM</div>

                        <div class="form-group row">
                            <label for="pengeluaran" class="col-sm-4 col-form-label">Total Pengeluaran <span class="ux-badge-auto ml-1">Otomatis</span></label>
                            <div class="col-sm-8">
                                <div class="input-group">
                                    <div class="input-group-prepend">
                                        <span class="input-group-text">Rp</span>
                                    </div>
                                    <input type="number" class="form-control" id="pengeluaran" name="pengeluaran"
                                        value="{{ old('pengeluaran', 0) }}" readonly>
                                </div>
                                <small class="ux-hint">Jumlah otomatis dari seluruh rincian pengeluaran di atas.</small>
                            </div>

                        </div>

                        <div class="form-group row">
                            <label for="pendapatan" class="col-sm-4 col-form-label">Total Pendapatan Bersih <span class="ux-badge-auto ml-1">Otomatis</span></label>
                            <div class="col-sm-8">
                                <div class="input-group">
                                    <div class="input-group-prepend">
                                        <span class="input-group-text">Rp</span>
                                    </div>
                                    <input type="text" class="form-control" id="pendapatan" name="pendapatan"
                                        value="{{ old('pendapatan', 0) }}" readonly>
                                </div>
                                <small class="ux-hint">Rupiah Penjualan dikurangi Total Pengeluaran.</small>
                            </div>
                        </div>

                        <!-- SECTION HUTANG & PELUNASAN BAKULAN (KASBON BBM) -->
                        <div class="form-group row">
                            <label class="col-sm-4 col-form-label">Kasbon BBM Pelanggan <span class="ux-badge-manual ml-1">Isi Manual</span></label>
                            <div class="col-sm-8">
                                <div class="card card-warning card-outline mb-0">
                                    <div class="card-header py-2">
                                        <h3 class="card-title text-sm m-0 font-weight-bold">
                                            <i class="fas fa-hand-holding-usd mr-1 text-warning"></i> Kasbon BBM &amp; Pelunasan Piutang Pelanggan
                                        </h3>
                                    </div>
                                    <div class="card-body p-3">
                                        <div class="alert alert-light border py-2 px-3 mb-3" style="font-size: 11.5px; color: #475569;">
                                            <strong>Fungsi kolom ini:</strong> Catat jika ada pelanggan/bakulan yang ambil BBM tapi bayar nanti (<strong>Kasbon Baru</strong>), atau pelanggan yang membayar hutang kasbon sebelumnya (<strong>Pelunasan</strong>). Biarkan <strong>0</strong> jika tidak ada.
                                        </div>
                                        <div class="row">
                                            <div class="col-md-6 mb-2">
                                                <label class="text-xs text-danger font-weight-bold">Hutang Bakulan Baru (Kasbon Hari Ini)</label>
                                                <div class="input-group input-group-sm">
                                                    <div class="input-group-prepend"><span class="input-group-text">Rp</span></div>
                                                    <input type="text" inputmode="numeric" name="hutang_bakulan" id="hutang_bakulan" class="form-control bakulan-input comma-rupiah-input" value="{{ old('hutang_bakulan', 0) }}">
                                                </div>
                                                <small class="text-muted d-block mt-1">Mengurangi kas masuk yang wajib disetor hari ini.</small>
                                                <input type="text" name="pelanggan_bakulan" class="form-control form-control-sm mt-1" placeholder="Nama Pelanggan (contoh: Pak Joko Botolan)" value="{{ old('pelanggan_bakulan') }}">
                                            </div>
                                            <div class="col-md-6 mb-2">
                                                <label class="text-xs text-success font-weight-bold">Pelunasan Hutang Lama (Bayar Kasbon)</label>
                                                <div class="input-group input-group-sm">
                                                    <div class="input-group-prepend"><span class="input-group-text">Rp</span></div>
                                                    <input type="text" inputmode="numeric" name="pelunasan_bakulan" id="pelunasan_bakulan" class="form-control bakulan-input comma-rupiah-input" value="{{ old('pelunasan_bakulan', 0) }}">
                                                </div>
                                                <small class="text-muted d-block mt-1">Menambah kas masuk yang disetor hari ini.</small>
                                                @if(isset($unpaidReceivables) && $unpaidReceivables->count() > 0)
                                                    <select name="receivable_id_pelunasan" class="form-control form-control-sm mt-1">
                                                        <option value="">-- Otomatis Piutang Terlama (FIFO) --</option>
                                                        @foreach($unpaidReceivables as $rec)
                                                            <option value="{{ $rec->id }}">
                                                                {{ $rec->pelanggan }} (Sisa: Rp {{ number_format($rec->sisa_piutang, 0, ',', '.') }})
                                                            </option>
                                                        @endforeach
                                                    </select>
                                                @else
                                                    <input type="text" class="form-control form-control-sm mt-1" placeholder="Belum ada piutang aktif" readonly>
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="ux-section-title"><span class="ux-step-num">5</span> Setoran Kas &amp; Ringkasan Akhir</div>

                        <div class="form-group row">
                            <label for="pendapatan_akhir" class="col-sm-4 col-form-label font-weight-bold text-primary">Kas Wajib Setor <span class="ux-badge-auto ml-1">Otomatis</span></label>
                            <div class="col-sm-8">
                                <div class="input-group">
                                    <div class="input-group-prepend">
                                        <span class="input-group-text font-weight-bold text-primary">Rp</span>
                                    </div>
                                    <input type="text" class="form-control font-weight-bold text-primary" id="pendapatan_akhir" name="pendapatan_akhir"
                                        value="{{ old('pendapatan_akhir') }}" readonly>
                                </div>
                                <small class="text-muted">Total uang tunai riil yang wajib disetor = Total Pendapatan − Kasbon Hari Ini + Pelunasan Kasbon Lama.</small>
                            </div>
                        </div>

                        <div class="form-group row">
                            <label class="col-sm-4 col-form-label">Rincian Setoran Hari Ini <span class="ux-badge-manual ml-1">Isi Manual</span></label>
                            <div class="col-sm-8">
                                <div class="card card-success card-outline">
                                    <div class="card-body p-3">
                                        <div class="row">
                                            <div class="col-md-4 mb-2">
                                                <label class="text-xs">Setoran Mandiri (Cash)</label>
                                                <input type="text" inputmode="numeric" name="setor_tunai" id="setor_tunai" class="form-control form-control-sm setoran-input comma-rupiah-input" value="0">
                                            </div>
                                            <div class="col-md-4 mb-2">
                                                <label class="text-xs">Transfer QR Mandiri</label>
                                                <input type="text" inputmode="numeric" name="setor_qris" id="setor_qris" class="form-control form-control-sm setoran-input comma-rupiah-input" value="0">
                                            </div>
                                            <div class="col-md-4 mb-2">
                                                <label class="text-xs">Transfer Operator</label>
                                                <input type="text" inputmode="numeric" name="setor_transfer" id="setor_transfer" class="form-control form-control-sm setoran-input comma-rupiah-input" value="0">
                                            </div>
                                        </div>
                                        <hr class="mt-2 mb-3">
                                        <div class="row">
                                            <div class="col-md-4 mb-2">
                                                <label class="text-xs">Setoran ke Kolektan</label>
                                                <select name="kolektan_id" class="form-control form-control-sm">
                                                    <option value="">-- Pilih Kolektan --</option>
                                                    @foreach($kolektans as $kolektan)
                                                        <option value="{{ $kolektan->id }}" {{ old('kolektan_id') == $kolektan->id ? 'selected' : '' }}>{{ $kolektan->nama_kolektan }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <div class="col-md-4 mb-2">
                                                <label class="text-xs">Nominal Setor Kolektan</label>
                                                <input type="text" inputmode="numeric" name="setor_kolektan" id="setor_kolektan" class="form-control form-control-sm setoran-input comma-rupiah-input" value="{{ old('setor_kolektan', 0) }}">
                                            </div>
                                            <div class="col-md-4 mb-2">
                                                <label class="text-xs">PIN Kolektan</label>
                                                <input type="password" name="kolektan_pin" id="kolektan_pin" class="form-control form-control-sm @error('kolektan_pin') is-invalid @enderror" placeholder="Ketik PIN jika ada setoran">
                                                @error('kolektan_pin')
                                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                                @enderror
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="form-group row">
                            <label for="disetorkan" class="col-sm-4 col-form-label">Disetorkan</label>
                            <div class="col-sm-8">
                                <div class="input-group">
                                    <div class="input-group-prepend">
                                        <span class="input-group-text">Rp</span>
                                    </div>
                                    <input type="number" class="form-control" id="disetorkan" name="disetorkan" value="0" readonly>
                                </div>
                            </div>
                        </div>

                        <div class="form-group row">
                            <label for="selisih_setoran" class="col-sm-4 col-form-label">Selisih Setoran</label>
                            <div class="col-sm-8">
                                <div class="input-group">
                                    <div class="input-group-prepend">
                                        <span class="input-group-text">Rp</span>
                                    </div>
                                    <input type="number" class="form-control" id="selisih_setoran"
                                        name="selisih_setoran" value="{{ old('selisih_setoran') }}" readonly>
                                </div>
                            </div>
                        </div>

                        <div class="form-group row">
                            <label for="belum_disetorkan" class="col-sm-4 col-form-label">Belum Disetorkan</label>
                            <div class="col-sm-8">
                                <div class="input-group">
                                    <div class="input-group-prepend">
                                        <span class="input-group-text">Rp</span>
                                    </div>
                                    <input type="number" class="form-control" id="belum_disetorkan"
                                        name="belum_disetorkan" value="{{ old('belum_disetorkan', $belum_disetorkan) }}"
                                        readonly>
                                </div>
                            </div>
                        </div>

                    </div>
                    <div class="card-footer">
                        <div class="d-flex justify-content-end">
                            <button type="submit" class="btn btn-primary">Simpan</button>
                        </div>
                    </div>


                </form>
            </div>
        </div>

        {{-- ======== PANEL PREVIEW RINGKASAN REAL-TIME ======== --}}
        <div class="card card-success card-outline mt-3" id="preview-panel" style="position:sticky;bottom:20px;z-index:100;">
            <div class="card-header py-2 d-flex justify-content-between align-items-center">
                <h5 class="mb-0">Ringkasan Sementara <small class="text-muted" style="font-size:0.7rem;">(diperbarui otomatis)</small></h5>
                <button type="button" class="btn btn-xs btn-outline-secondary" onclick="$('#preview-body').toggle()">Perkecil</button>
            </div>
            <div class="card-body py-2" id="preview-body">
                <div class="row text-center">
                    <div class="col-12 col-sm-6 col-lg-3 mb-2">
                        <div class="text-muted" style="font-size:0.7rem;">Volume Terjual</div>
                        <div class="font-weight-bold" id="prev-volume">-</div>
                    </div>
                    <div class="col-12 col-sm-6 col-lg-3 mb-2">
                        <div class="text-muted" style="font-size:0.7rem;">Pendapatan</div>
                        <div class="font-weight-bold text-success" id="prev-pendapatan">-</div>
                    </div>
                    <div class="col-12 col-sm-6 col-lg-3 mb-2">
                        <div class="text-muted" style="font-size:0.7rem;">Losses/Gain</div>
                        <div class="font-weight-bold" id="prev-losses">-</div>
                    </div>
                    <div class="col-12 col-sm-6 col-lg-3 mb-2">
                        <div class="text-muted" style="font-size:0.7rem;">Belum Disetor</div>
                        <div class="font-weight-bold text-danger" id="prev-belum-setor">-</div>
                    </div>
                </div>
            </div>
        </div>

    </section>
@endsection

@push('script')
    <script>
        $(document).ready(function() {
            let changeIndex = 0;
            const baseTotalisatorAwal = {{ $totalisator_awal }};

            function addChangeRow(jam = '', hargaJual = '', totalisator = '') {
                const html = `
                    <div class="row price-change-row mb-3 align-items-end" id="change-row-${changeIndex}">
                        <div class="col-md-3">
                            <label class="text-xs">Jam Berlaku</label>
                            <input type="time" name="price_changes[${changeIndex}][jam]" class="form-control form-control-sm change-jam" value="${jam}" required readonly>
                        </div>
                        <div class="col-md-5">
                            <label class="text-xs">Harga Jual Baru (Rp/Liter)</label>
                            <div class="input-group input-group-sm">
                                <div class="input-group-prepend"><span class="input-group-text">Rp</span></div>
                                <input type="number" name="price_changes[${changeIndex}][harga_jual]" class="form-control change-harga-jual" value="${hargaJual}" required readonly>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <label class="text-xs">Totalisator Perubahan</label>
                            <div class="input-group input-group-sm">
                                <input type="number" step="0.001" name="price_changes[${changeIndex}][totalisator]" class="form-control change-totalisator" value="${totalisator}" required readonly>
                                <div class="input-group-append"><span class="input-group-text">&ell;</span></div>
                            </div>
                        </div>
                    </div>
                `;

                $('#price-changes-container').append(html);
                changeIndex++;
                updateTotals();
            }

            // Auto-fill price changes from database
            @if(isset($todayPriceChanges) && $todayPriceChanges->count() > 0)
                @foreach($todayPriceChanges as $index => $change)
                    addChangeRow('{{ \Carbon\Carbon::parse($change->effective_at)->format('H:i') }}', '{{ $change->harga_jual }}', '{{ $change->totalisator_perubahan }}');
                @endforeach
                updateTotals();
            @endif

            // Format standar angka: koma (,) = pemisah ribuan, titik (.) = desimal (mendukung Excel Accounting & Comma Style)
            function parseCommaNumber(val) {
                if (val === null || val === undefined) return 0;
                const cleaned = window.smartCleanNumberString ? window.smartCleanNumberString(val, true) : String(val).replace(/rp|idr|\$|[\s\u00A0]|,/gi, '').trim();
                const num = parseFloat(cleaned);
                return isNaN(num) ? 0 : num;
            }

            function formatCommaNumber(val, maxDecimals) {
                const raw = window.smartCleanNumberString ? window.smartCleanNumberString(val) : String(val ?? '').replace(/rp|idr|\$|[\s\u00A0]|,/gi, '').trim();
                if (raw === '' || raw === '-') return raw;
                const num = parseFloat(raw);
                if (isNaN(num)) return '';
                const parts = raw.split('.');
                const intPart = parseInt(parts[0], 10);
                const intFormatted = isNaN(intPart) ? '0' : intPart.toLocaleString('en-US');
                if (parts.length > 1 && maxDecimals !== 0) {
                    const dec = maxDecimals ? parts[1].slice(0, maxDecimals) : parts[1];
                    return intFormatted + '.' + dec;
                }
                return intFormatted;
            }

            $(document).on('blur', '.comma-rupiah-input', function() {
                const v = $(this).val();
                if (v !== '') $(this).val(formatCommaNumber(v, 0));
            });

            $(document).on('blur', '.comma-decimal-input', function() {
                const v = $(this).val();
                if (v !== '') $(this).val(formatCommaNumber(v, 3));
            });

            $(document).on('paste', '.comma-rupiah-input, .comma-decimal-input', function() {
                const el = this;
                const isRupiah = $(el).hasClass('comma-rupiah-input');
                setTimeout(function() {
                    const formatted = formatCommaNumber($(el).val(), isRupiah ? 0 : 3);
                    if (formatted !== '') $(el).val(formatted);
                    updateTotals();
                }, 0);
            });

            function updateTotals() {
                const totalisator_awal = baseTotalisatorAwal;
                const rawTotalisatorAkhir = ($('#totalisator_akhir').val() || '').toString().trim();
                const hasTotalisatorAkhir = rawTotalisatorAkhir !== '';
                const totalisator_akhir = parseCommaNumber(rawTotalisatorAkhir);
                const test_pump = parseCommaNumber($('#test_pump').val());
                const default_harga = parseCommaNumber($('#harga').val());

                const rows = $('.price-change-row');
                let validChanges = [];

                rows.each(function(index, element) {
                    const row = $(element);
                    const jam = row.find('.change-jam').val();
                    const hargaJual = parseFloat(row.find('.change-harga-jual').val()) || 0;
                    const totalisator = parseFloat(row.find('.change-totalisator').val()) || 0;

                    if (jam && hargaJual > 0 && totalisator > 0) {
                        validChanges.push({ jam, hargaJual, totalisator });
                    }
                });

                // Sort by totalisator
                validChanges.sort((a, b) => a.totalisator - b.totalisator);

                let volume_penjualan = 0;
                let rupiah_penjualan = 0;

                if (hasTotalisatorAkhir) {
                    if (validChanges.length > 0) {
                        let currentAwal = totalisator_awal;
                        let lastHargaJual = default_harga;

                        validChanges.forEach(function(change) {
                            if (change.totalisator > currentAwal && change.totalisator < totalisator_akhir) {
                                const vol = change.totalisator - currentAwal;
                                volume_penjualan += vol;
                                rupiah_penjualan += vol * lastHargaJual;
                                
                                currentAwal = change.totalisator;
                                lastHargaJual = change.hargaJual;
                            }
                        });

                        if (totalisator_akhir > currentAwal) {
                            const vol = totalisator_akhir - currentAwal;
                            volume_penjualan += vol;
                            rupiah_penjualan += vol * lastHargaJual;
                        }

                        // Subtract test pump using last applicable price
                        volume_penjualan = volume_penjualan - test_pump;
                        rupiah_penjualan = rupiah_penjualan - (test_pump * lastHargaJual);
                    } else {
                        volume_penjualan = Math.round((totalisator_akhir - totalisator_awal - test_pump) * 1000) / 1000;
                        rupiah_penjualan = volume_penjualan * default_harga;
                    }
                }

                $('#volume_penjualan').val(volume_penjualan.toFixed(3));
                $('#rupiah_penjualan').val(Math.round(rupiah_penjualan).toLocaleString('id-ID'));

                const stok_awal = parseCommaNumber($('#stok_awal').val());
                const penerimaan = parseCommaNumber($('#penerimaan').val());
                const stok_akhir_teoritis = stok_awal + penerimaan - volume_penjualan;
                $('#stok_akhir_teoritis').val(stok_akhir_teoritis.toFixed(3));

                const isRainMode = $('#is_rain_pending_stik').is(':checked');
                const rawStikAkhir = ($('#stik_akhir').val() || '').toString().trim();
                const hasStikAkhir = rawStikAkhir !== '';
                const stik_akhir = parseCommaNumber(rawStikAkhir);
                const skala = {{ $shop->skala }};
                const stok_akhir_aktual = isRainMode ? stok_akhir_teoritis : (hasStikAkhir ? (stik_akhir * skala) : 0);
                $('#stok_akhir_aktual').val(stok_akhir_aktual.toFixed(3));

                const losses_gain = isRainMode ? 0 : (hasStikAkhir ? (stok_akhir_aktual - stok_akhir_teoritis) : 0);
                $('#losses_gain').val(losses_gain.toFixed(3));

                // Recalculate spendings dynamically
                let total_spendings = 0;
                $('.spending-input').each(function() {
                    total_spendings += parseCommaNumber($(this).val());
                });
                $('#pengeluaran').val(total_spendings);

                const pendapatan = rupiah_penjualan - total_spendings;
                $('#pendapatan').val(pendapatan);

                // Hutang Bakulan & Pendapatan Akhir Kas
                const hutang_bakulan = parseCommaNumber($('#hutang_bakulan').val());
                const pelunasan_bakulan = parseCommaNumber($('#pelunasan_bakulan').val());
                const pendapatan_akhir = Math.round(pendapatan - hutang_bakulan + pelunasan_bakulan);
                $('#pendapatan_akhir').val(pendapatan_akhir);

                // Recalculate setoran breakdown dynamically
                let total_setoran = 0;
                $('.setoran-input').each(function() {
                    total_setoran += parseCommaNumber($(this).val());
                });
                $('#disetorkan').val(total_setoran);

                const selisih = total_setoran - pendapatan_akhir;
                $('#selisih_setoran').val(selisih);

                const belum_disetorkan_kemarin = {{ $belum_disetorkan }};
                $('#belum_disetorkan').val(belum_disetorkan_kemarin + pendapatan_akhir - total_setoran);
            }

            $(document).on('input', '.bakulan-input', function() {
                updateTotals();
            });

            $(document).on('input', '.change-harga-jual, .change-totalisator', function() {
                updateTotals();
            });

            $(document).on('change', '.change-jam', function() {
                updateTotals();
            });

            let basePenerimaan = 0;

            function updatePenerimaan() {
                let extra = 0;
                $('.pending-so-check:checked').each(function() {
                    const targetId = $(this).data('target');
                    const vol = parseFloat($(targetId).val()) || 0;
                    extra += vol;
                });
                $('#penerimaan').val(basePenerimaan + extra);
                updateTotals();
            }

            $('.pending-so-check').on('change', function() {
                const wrapId = '#wrap_' + $(this).data('target').substring(1);
                if ($(this).is(':checked')) {
                    $(wrapId).show();
                } else {
                    $(wrapId).hide();
                }
                updatePenerimaan();
            });

            $('.so-volume-input').on('input', function() {
                updatePenerimaan();
            });

            $('#totalisator_akhir, #stik_akhir, #test_pump, #penerimaan').on('input', function() {
                updateTotals();
                // Update basePenerimaan if user manually changes Penerimaan input
                // without using the SO checkboxes. We'll track it, but it gets tricky.
                // Usually they either use SO checkboxes or manual input.
            });

            $(document).on('input', '.spending-input, .setoran-input', function() {
                updateTotals();
            });

            function toggleRainMode() {
                const isRain = $('#is_rain_pending_stik').is(':checked');
                $('#stik_akhir').prop('disabled', isRain).prop('required', !isRain);
                $('#foto_stik').prop('disabled', isRain);
                if (isRain) {
                    $('#row_stik_akhir').css('opacity', '0.55');
                } else {
                    $('#row_stik_akhir').css('opacity', '1');
                }
                updateTotals();
            }
            $('#is_rain_pending_stik').on('change', toggleRainMode);
            toggleRainMode();

            // Trigger initial calculation
            updateTotals();

            // ============================================================
            // TOGGLE SECTION PERUBAHAN HARGA
            // ============================================================
            window.toggleHargaSection = function() {
                const body = document.getElementById('harga-section-body');
                const icon = document.getElementById('harga-section-toggle-icon');
                if (body.style.display === 'none') {
                    body.style.display = 'block';
                    icon.textContent = '▲';
                } else {
                    body.style.display = 'none';
                    icon.textContent = '▼';
                }
            };

            // ============================================================
            // PREVIEW PANEL UPDATE
            // ============================================================
            function updatePreviewPanel(volumePenjualan, pendapatan, lossesGain, belumDisetor) {
                const fmt = (n) => n.toLocaleString('id-ID', {minimumFractionDigits: 3, maximumFractionDigits: 3});
                const fmtRp = (n) => 'Rp ' + Math.round(n).toLocaleString('id-ID');

                document.getElementById('prev-volume').textContent = fmt(volumePenjualan) + ' ℓ';
                document.getElementById('prev-pendapatan').textContent = fmtRp(pendapatan);

                const lossEl = document.getElementById('prev-losses');
                lossEl.textContent = fmt(lossesGain) + ' ℓ';
                lossEl.className = 'font-weight-bold ' + (lossesGain < -5 ? 'text-danger' : lossesGain > 5 ? 'text-warning' : 'text-success');

                document.getElementById('prev-belum-setor').textContent = fmtRp(belumDisetor);
            }

            // Patch updateTotals to also update preview panel
            const origUpdateTotals = updateTotals;
            updateTotals = function() {
                origUpdateTotals();
                const vp = parseFloat($('#volume_penjualan').val()) || 0;
                const pd = parseFloat($('#pendapatan').val()) || 0;
                const lg = parseFloat($('#losses_gain').val()) || 0;
                const bs = parseFloat($('#belum_disetorkan').val()) || 0;
                updatePreviewPanel(vp, pd, lg, bs);
                saveDraft();
            };

            // ============================================================
            // AUTO-SAVE DRAFT ke localStorage
            // ============================================================
            const DRAFT_KEY = 'daily_report_draft_{{ Auth::user()->operator?->shop_id ?? ($shop->id ?? 0) }}_{{ Auth::user()->id }}';

            function saveDraft() {
                const data = {};
                document.querySelectorAll('#insertForm input:not([type=hidden]), #insertForm select, #insertForm textarea').forEach(el => {
                    if (el.name && !el.readOnly && el.type !== 'submit') {
                        data[el.name] = el.value;
                    }
                });
                data['_saved_at'] = new Date().toISOString();
                localStorage.setItem(DRAFT_KEY, JSON.stringify(data));
                document.getElementById('draft-indicator').style.display = 'inline-block';
                document.getElementById('btn-clear-draft').style.display = 'inline-block';
            }

            window.clearDraft = function() {
                localStorage.removeItem(DRAFT_KEY);
                document.getElementById('draft-indicator').style.display = 'none';
                document.getElementById('btn-clear-draft').style.display = 'none';
            };

            // Restore draft jika ada
            (function() {
                const raw = localStorage.getItem(DRAFT_KEY);
                if (!raw) return;
                const draft = JSON.parse(raw);
                const savedAt = draft['_saved_at'] ? new Date(draft['_saved_at']).toLocaleString('id-ID') : '?';
                if (confirm('Ditemukan draft yang belum dikirim (disimpan: ' + savedAt + '). Pulihkan data draft?')) {
                    Object.entries(draft).forEach(([name, val]) => {
                        if (name === '_saved_at') return;
                        const el = document.querySelector('#insertForm [name="' + name + '"]');
                        if (el && !el.readOnly) el.value = val;
                    });
                    updateTotals();
                    document.getElementById('draft-indicator').style.display = 'inline-block';
                    document.getElementById('btn-clear-draft').style.display = 'inline-block';
                } else {
                    clearDraft();
                }
            })();

            // Bersihkan koma pemisah ribuan sebelum submit + clear draft
            function stripCommasBeforeSubmit() {
                $('.comma-rupiah-input, .comma-decimal-input').each(function() {
                    const v = $(this).val();
                    if (v !== null && v !== undefined && String(v).trim() !== '') {
                        const cleaned = window.smartCleanNumberString ? window.smartCleanNumberString(v) : String(v).replace(/rp|idr|\$|[\s\u00A0]|,/gi, '').trim();
                        $(this).val(cleaned);
                    }
                });
            }

            document.getElementById('insertForm').addEventListener('submit', function(e) {
                // ============================================================
                // SWEETALERT KONFIRMASI LOSSES/GAIN TIDAK WAJAR
                // ============================================================
                const lossesGain = parseFloat($('#losses_gain').val()) || 0;
                const THRESHOLD = 50; // Liter

                if (Math.abs(lossesGain) > THRESHOLD) {
                    e.preventDefault();
                    const arah = lossesGain < 0 ? 'Losses' : 'Gain';
                    const warnMsg = `${arah} terdeteksi: ${Math.abs(lossesGain).toFixed(3)} Liter.\n\nNilai ini melebihi batas wajar (${THRESHOLD} L).\nApakah data sudah benar?`;

                    if (typeof Swal !== 'undefined') {
                        Swal.fire({
                            title: arah + ' Tidak Wajar!',
                            html: `<p>${arah} terdeteksi: <strong>${Math.abs(lossesGain).toFixed(3)} Liter</strong>.</p><p>Nilai ini melebihi batas wajar (${THRESHOLD} L). Apakah data sudah benar?</p>`,
                            icon: 'warning',
                            showCancelButton: true,
                            confirmButtonText: 'Ya, Lanjutkan Submit',
                            cancelButtonText: 'Periksa Lagi',
                            confirmButtonColor: '#e74c3c',
                        }).then((result) => {
                            if (result.isConfirmed) {
                                stripCommasBeforeSubmit();
                                clearDraft();
                                document.getElementById('insertForm').submit();
                            }
                        });
                    } else {
                        if (confirm(warnMsg)) {
                            stripCommasBeforeSubmit();
                            clearDraft();
                            document.getElementById('insertForm').submit();
                        }
                    }
                } else {
                    stripCommasBeforeSubmit();
                    clearDraft();
                }
            });
        });
    </script>
@endpush
