@extends('layouts.master')

@push('style')
    <style>
        .transition-hover {
            transition: transform 0.2s ease-in-out, box-shadow 0.2s ease-in-out;
        }

        .transition-hover:hover {
            transform: translateY(-4px);
            box-shadow: 0 12px 20px -3px rgba(0, 0, 0, 0.08), 0 4px 6px -2px rgba(0, 0, 0, 0.03) !important;
        }

        .bg-light-primary {
            background-color: #e0f2fe;
            color: #0369a1;
        }

        .bg-light-info {
            background-color: #e0f7fa;
            color: #00838f;
        }

        .bg-light-danger {
            background-color: #fee2e2;
            color: #b91c1c;
        }

        .bg-light-success {
            background-color: #dcfce7;
            color: #15803d;
        }
    </style>
@endpush

@section('content')
    @php $opShop = Auth::user()->operator?->shop; @endphp
    <div class="d-flex align-items-center justify-content-between mb-3 flex-wrap" style="gap: 10px;">
        <div>
            <h1 class="page-title mb-1">{{ $opShop?->nama ?? 'Dashboard Operator' }}</h1>
            <p class="text-muted mb-0" style="font-size: 13px;">Kode Outlet:
                <strong>{{ $opShop?->kode ?? '-' }}</strong> &bull; {{ $opShop?->company_name ?? '-' }}</p>
        </div>
        @if($opShop?->google_maps_url)
            <a href="{{ $opShop->google_maps_url }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-primary font-weight-bold" style="border-radius: 10px;">
                <i class="fas fa-directions mr-1"></i> Arah Google Maps
            </a>
        @endif
    </div>

    @if($opShop)
        <div class="card border-0 shadow-sm mb-4" style="border-radius: 14px; border: 1px solid #e2e8f0 !important;">
            <div class="card-body py-3 px-4">
                <div class="row" style="font-size: 12.5px;">
                    <div class="col-md-3 col-6 mb-2">
                        <div class="text-muted small">Perusahaan / Badan Usaha</div>
                        <div class="font-weight-bold text-dark">{{ $opShop->company_name }}</div>
                    </div>
                    <div class="col-md-2 col-6 mb-2">
                        <div class="text-muted small">No. Ship To</div>
                        <div class="font-weight-bold text-dark">{{ $opShop->ship_to_number ?: '-' }}</div>
                    </div>
                    <div class="col-md-2 col-6 mb-2">
                        <div class="text-muted small">No. Sold To</div>
                        <div class="font-weight-bold text-dark">{{ $opShop->sold_to_number ?: '-' }}</div>
                    </div>
                    <div class="col-md-3 col-6 mb-2">
                        <div class="text-muted small">Alamat Pertashop</div>
                        <div class="font-weight-bold text-dark">{{ $opShop->alamat ?: '-' }}</div>
                    </div>
                    <div class="col-md-2 col-12 mb-2">
                        <div class="text-muted small">Titik Koordinat</div>
                        @if($opShop->latitude !== null && $opShop->longitude !== null)
                            <div class="font-weight-bold text-dark">{{ number_format($opShop->latitude, 5) }}, {{ number_format($opShop->longitude, 5) }}</div>
                        @else
                            <div class="text-muted">Belum diatur</div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    @endif

    {{-- NOTIFIKASI STATUS LIBUR & PESAN MANAJEMEN HARI INI --}}
    @if(isset($todaySchedule) && $todaySchedule->status === 'libur')
        <div class="alert mb-4 shadow-sm"
            style="border-radius: 16px; background: linear-gradient(135deg, #0284c7 0%, #0369a1 100%); color: #ffffff; border: none; padding: 20px 24px;">
            <div class="d-flex align-items-center justify-content-between flex-wrap" style="gap: 16px;">
                <div class="d-flex align-items-center" style="gap: 16px;">
                    <div
                        style="width: 52px; height: 52px; border-radius: 14px; background: rgba(255,255,255,0.2); display: flex; align-items: center; justify-content: center; font-size: 24px; flex-shrink: 0;">
                        <i class="fas fa-mug-hot text-warning"></i>
                    </div>
                    <div>
                        <div
                            style="font-size: 11px; text-transform: uppercase; font-weight: 800; letter-spacing: 0.5px; opacity: 0.9;">
                            <i class="far fa-calendar-check mr-1"></i> Pemberitahuan Hari Ini
                            ({{ \Carbon\Carbon::today()->translatedFormat('l, d F Y') }})
                        </div>
                        <h4 class="mb-1 font-weight-bold" style="font-size: 19px; color: #ffffff;">Hari Ini Anda Diliburkan oleh
                            Manajemen</h4>
                        <p class="mb-0" style="font-size: 13.5px; opacity: 0.95;">
                            Pesan/Alasan:
                            <strong>"{{ $todaySchedule->keterangan ?: 'Diliburkan oleh Super Admin / Manajemen Operasional.' }}"</strong>
                        </p>
                    </div>
                </div>
                <a href="{{ route('operator.presensi') }}" class="btn btn-light font-weight-bold shadow-sm"
                    style="border-radius: 10px; color: #0369a1; padding: 10px 20px; font-size: 13px;">
                    <i class="fas fa-calendar-alt mr-1"></i> Buka Menu Presensi
                </a>
            </div>
        </div>
    @elseif(isset($todaySchedule) && !empty($todaySchedule->keterangan))
        <div class="alert mb-4 shadow-sm"
            style="border-radius: 16px; background: #eff6ff; border: 1px solid #bfdbfe; color: #1e40af; padding: 16px 22px;">
            <div class="d-flex align-items-center justify-content-between flex-wrap" style="gap: 12px;">
                <div class="d-flex align-items-center" style="gap: 14px;">
                    <div
                        style="width: 42px; height: 42px; border-radius: 10px; background: #dbeafe; color: #2563eb; display: flex; align-items: center; justify-content: center; font-size: 18px; flex-shrink: 0;">
                        <i class="fas fa-bell"></i>
                    </div>
                    <div>
                        <div style="font-size: 11px; text-transform: uppercase; font-weight: 700; color: #64748b;">Catatan
                            Manajemen Hari Ini</div>
                        <div style="font-size: 14px; font-weight: 700; color: #1e293b;">{{ $todaySchedule->keterangan }}</div>
                    </div>
                </div>
                <a href="{{ route('operator.presensi') }}" class="btn btn-primary btn-sm font-weight-bold"
                    style="border-radius: 8px; padding: 6px 16px;">
                    Lihat Detail Presensi
                </a>
            </div>
        </div>
    @endif

    <!-- SUMMARY CARDS -->
    <div class="summary-grid">
        <div class="metric-card pos">
            <div class="metric-label">Sisa Stok</div>
            <div class="metric-value pos">{{ number_format($stok_akhir, 0, ',', '.') }} ℓ</div>
            <div class="metric-sub">Berdasarkan Penerimaan / Laporan</div>
        </div>
        <div class="metric-card neutral">
            <div class="metric-label">Harga Jual</div>
            <div class="metric-value">Rp {{ number_format($harga_jual, 0, ',', '.') }}</div>
            <div class="metric-sub">Per liter</div>
        </div>
        <div class="metric-card neutral">
            <div class="metric-label">Penjualan Hari Ini</div>
            <div class="metric-value">{{ number_format($volume_penjualan, 0, ',', '.') }} ℓ</div>
            <div class="metric-sub">Volume</div>
        </div>
        <div class="metric-card {{ $belum_disetorkan < 0 ? 'neg' : 'pos' }}">
            <div class="metric-label">Belum Disetor</div>
            <div class="metric-value {{ $belum_disetorkan < 0 ? 'neg' : 'pos' }}" title="{{ ($belum_disetorkan < 0 ? '-' : '') . 'Rp ' . number_format(abs($belum_disetorkan), 0, ',', '.') }}">{{ format_rupiah_short($belum_disetorkan) }}</div>
            <div class="metric-sub">Tagihan berjalan</div>
        </div>
        <div class="metric-card neutral">
            <div class="metric-label">Kolektan (Bulan Ini)</div>
            <div class="metric-value" title="Rp {{ number_format($total_setor_kolektan, 0, ',', '.') }}">{{ format_rupiah_short($total_setor_kolektan) }}</div>
            <div class="metric-sub">Total setoran kolektan</div>
        </div>
    </div>

    {{-- WIDGET FITUR 2 & 3: Estimasi Gaji Live & Saldo Tabungan --}}
    <div class="row cols-1-1 mb-4">
        <div>
            <div class="panel h-100 mb-0">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div>
                        <span class="status-pill" style="background:#dcfce7; color:#065f46; font-size: 11px;">
                            {{ !empty($estimasi_is_final) ? 'FINAL PAYROLL' : 'LIVE REAL-TIME' }}
                        </span>
                        <div class="panel-title mt-1">Gaji Berjalan Bulan Ini ({{ $estimasi_hari_kerja ?? 0 }} Hari &bull; {{ formatNumber($estimasi_liter ?? 0) }} L)</div>
                    </div>
                    <div class="text-right">
                        <div style="font-size: 11px; color: var(--muted);">Gaji Akan Diterima (THP)</div>
                        <div style="font-size: 20px; font-weight: 800; color: var(--green);" title="{{ ($estimasi_thp < 0 ? '-' : '') . 'Rp ' . number_format(abs($estimasi_thp), 0, ',', '.') }}">{{ format_rupiah_short($estimasi_thp) }}</div>
                    </div>
                </div>
                <div style="background: var(--page-bg); border-radius: 10px; height: 6px; overflow: hidden;" class="mb-3">
                    <div style="width: 75%; background: var(--green); height: 100%;"></div>
                </div>
                <div class="d-flex flex-wrap justify-content-between pt-2"
                    style="border-top: 1px solid var(--border); font-size: 12px; gap: 8px 14px;">
                    <div><span class="text-muted">Pokok:</span> <strong>Rp {{ number_format($estimasi_gaji_pokok ?? 0, 0, ',', '.') }}</strong></div>
                    <div><span class="text-muted">Komisi:</span> <strong>Rp {{ number_format($estimasi_gaji_variable ?? 0, 0, ',', '.') }}</strong></div>
                    <div><span class="text-muted">Transport:</span> <strong>Rp {{ number_format($estimasi_transport ?? 0, 0, ',', '.') }}</strong></div>
                    <div><span class="text-muted">Lembur:</span> <strong style="color: var(--green);">Rp {{ number_format($estimasi_lembur ?? 0, 0, ',', '.') }}</strong></div>
                    <div><span class="text-muted">Pot. Kurang Setor:</span> <strong style="color: var(--red);">-Rp {{ number_format($estimasi_kurang_setoran, 0, ',', '.') }}</strong></div>
                    <div><span class="text-muted">Kasbon:</span> <strong style="color: var(--red);">-Rp {{ number_format($estimasi_kasbon ?? 0, 0, ',', '.') }}</strong></div>
                </div>
                @if(($shortfall_total ?? 0) > 0)
                    <div class="mt-2 pt-2 d-flex flex-wrap align-items-center justify-content-between" style="border-top: 1px dashed #e2e8f0; font-size: 11.5px; gap: 6px;">
                        <span>
                            <span class="text-muted">Total Kurang Setor:</span>
                            <strong class="text-danger">Rp {{ number_format($shortfall_total, 0, ',', '.') }}</strong>
                        </span>
                        <span>
                            @if(($shortfall_metode ?? '') === 'cicil_gaji')
                                <span class="badge badge-primary">Dicicil Rp {{ number_format($shortfall_cicilan ?? 0, 0, ',', '.') }}/bln (Lunas &plusmn;{{ $shortfall_estimasi_bulan ?? 0 }} bln)</span>
                            @elseif(($shortfall_metode ?? '') === 'potong_langsung')
                                <span class="badge badge-danger">Potong Gaji Langsung</span>
                            @elseif(($shortfall_metode ?? '') === 'lainnya')
                                <span class="badge badge-secondary">Lainnya{{ !empty($shortfall_catatan) ? ': ' . $shortfall_catatan : '' }}</span>
                            @else
                                <span class="badge badge-warning text-dark">Menunggu Keputusan Admin</span>
                            @endif
                        </span>
                    </div>
                @endif
            </div>
        </div>

        <div>
            <div class="panel h-100 mb-0 d-flex flex-column justify-content-between">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <div>
                        <div class="panel-title">Saldo Tabungan Saya</div>
                        <div class="text-muted" style="font-size: 12px;">Terakumulasi dari potongan gaji</div>
                    </div>
                    <span class="status-pill" style="background:#dcfce7; color:#15803d;">Aktif</span>
                </div>
                <div class="my-2">
                    <div style="font-size: 24px; font-weight: 800; color: var(--blue);" title="{{ ($saldo_tabungan < 0 ? '-' : '') . 'Rp ' . number_format(abs($saldo_tabungan), 0, ',', '.') }}">{{ format_rupiah_short($saldo_tabungan) }}</div>
                </div>
                <div>
                    <button type="button" class="btn btn-outline-primary btn-sm btn-block font-weight-bold"
                        style="border-radius: 8px;" data-toggle="modal" data-target="#modalTukarShift">
                        Ajukan Tukar Shift
                    </button>
                </div>
            </div>
        </div>
    </div>

    {{-- MODAL FITUR 1: Pengajuan Tukar Shift Mandiri Operator --}}
    <div class="modal fade" id="modalTukarShift" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content" style="border-radius: 16px; border: none; overflow: hidden;">
                <div class="modal-header" style="background: var(--page-bg); border-bottom: 1px solid var(--border);">
                    <h5 class="modal-title font-weight-bold" style="font-size: 15px;">Pengajuan Tukar Shift Mandiri</h5>
                    <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                </div>
                <form action="{{ route('shift-schedules.request-swap') }}" method="POST">
                    @csrf
                    <div class="modal-body">
                        <p class="text-muted small">Pilih jadwal shift Anda dan rekan pengganti dari toko yang sama.
                            Pengajuan akan masuk ke antrian persetujuan Admin.</p>

                        <div class="form-group">
                            <label class="font-weight-bold">Pilih Jadwal Shift Anda</label>
                            @php
                                $opId = Auth::user()->operator?->id ?? 0;
                                $opShopId = Auth::user()->operator?->shop_id ?? 0;
                                $mySchedules = \App\Models\ShiftSchedule::where('operator_id', $opId)
                                    ->where('tanggal', '>=', now()->toDateString())
                                    ->orderBy('tanggal', 'asc')
                                    ->get();
                            @endphp
                            <select name="shift_schedule_id" class="form-control" required>
                                @forelse($mySchedules as $sch)
                                    <option value="{{ $sch->id }}">
                                        {{ $sch->tanggal->format('d M Y') }} - Shift Ke-{{ $sch->shift_ke }}
                                    </option>
                                @empty
                                    <option value="">(Tidak ada jadwal shift mendatang)</option>
                                @endforelse
                            </select>
                        </div>

                        <div class="form-group">
                            <label class="font-weight-bold">Pilih Rekan Pengganti</label>
                            @php
                                $coOperators = \App\Models\Operator::with('user')
                                    ->where('shop_id', $opShopId)
                                    ->where('id', '!=', $opId)
                                    ->get();
                            @endphp
                            <select name="operator_pengganti_id" class="form-control" required>
                                @foreach($coOperators as $coOp)
                                    <option value="{{ $coOp->id }}">{{ $coOp->user?->name ?? 'Operator #' . $coOp->id }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="form-group">
                            <label class="font-weight-bold">Alasan Halangan</label>
                            <select name="alasan" class="form-control" required>
                                <option value="izin">Izin</option>
                                <option value="sakit">Sakit</option>
                                <option value="keperluan_pribadi">Keperluan Pribadi</option>
                                <option value="lainnya">Lainnya</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label class="font-weight-bold">Catatan Keterangan Tambahan</label>
                            <textarea name="keterangan" class="form-control" rows="2"
                                placeholder="Contoh: Sakit demam, sudah janji tukar shift dengan Budi"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary btn-sm font-weight-bold">Kirim Pengajuan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="panel mb-4" style="margin-bottom: 24px;">
        <div class="panel-head">
            <div class="panel-title">
                <i class="fas fa-chart-line text-muted"></i>Grafik Penjualan
            </div>
            <input name="filter" type="text" value="day" hidden>
            <div class="custom-dropdown" tabindex="0">
                <div class="dropdown-selected" id="chartFilterText">
                    <span>Harian</span>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
                        stroke-linejoin="round">
                        <path d="M6 9l6 6 6-6" />
                    </svg>
                </div>
                <div class="dropdown-options">
                    <div class="dropdown-item filter-day" style="padding:8px 12px; cursor:pointer;">Harian</div>
                    <div class="dropdown-item filter-week" style="padding:8px 12px; cursor:pointer;">Mingguan</div>
                    <div class="dropdown-item filter-month" style="padding:8px 12px; cursor:pointer;">Bulanan</div>
                </div>
            </div>
        </div>
        <div>
            <canvas id="salesChart" style="min-height: 300px; height: 300px; max-height: 300px; max-width: 100%;"></canvas>
        </div>
        <div class="action-grid mb-4">
            <div>
                <div class="card action-card h-100 border-0 shadow-sm transition-hover"
                    style="border-radius: 16px; background: white;">
                    <div
                        class="card-body d-flex flex-column justify-content-center align-items-center text-center p-3 p-md-4">
                        <div
                            class="icon-wrapper bg-light-primary rounded-circle d-flex align-items-center justify-content-center mb-2">
                            <svg xmlns="http://www.w3.org/2000/svg" class="icon icon-tabler icon-tabler-download" width="28"
                                height="28" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none"
                                stroke-linecap="round" stroke-linejoin="round">
                                <path stroke="none" d="M0 0h24v24H0z" fill="none"></path>
                                <path d="M4 17v2a2 2 0 0 0 2 2h12a2 2 0 0 0 2 -2v-2"></path>
                                <path d="M7 11l5 5l5 -5"></path>
                                <path d="M12 4l0 12"></path>
                            </svg>
                        </div>
                        <h5 class="font-weight-bold text-gray-800 mb-1" style="font-size: 0.95rem;">Penerimaan</h5>
                        <p class="text-muted text-xs mb-0">Catat BBM datang</p>
                        <a href="{{ route('incomings.index') }}" class="stretched-link"></a>
                    </div>
                </div>
            </div>

            <div>
                <div class="card action-card h-100 border-0 shadow-sm transition-hover"
                    style="border-radius: 16px; background: white;">
                    <div
                        class="card-body d-flex flex-column justify-content-center align-items-center text-center p-3 p-md-4">
                        <div
                            class="icon-wrapper bg-light-info rounded-circle d-flex align-items-center justify-content-center mb-2">
                            <svg xmlns="http://www.w3.org/2000/svg" class="icon icon-tabler icon-tabler-test-pipe-2"
                                width="28" height="28" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"
                                fill="none" stroke-linecap="round" stroke-linejoin="round">
                                <path stroke="none" d="M0 0h24v24H0z" fill="none"></path>
                                <path d="M15 3v15a3 3 0 0 1 -6 0v-15"></path>
                                <path d="M9 12h6"></path>
                                <path d="M8 3h8"></path>
                            </svg>
                        </div>
                        <h5 class="font-weight-bold text-gray-800 mb-1" style="font-size: 0.95rem;">Test Pump</h5>
                        <p class="text-muted text-xs mb-0">Catat tera volume</p>
                        <a href="{{ route('test-pumps.index') }}" class="stretched-link"></a>
                    </div>
                </div>
            </div>

            <div>
                <div class="card action-card h-100 border-0 shadow-sm transition-hover"
                    style="border-radius: 16px; background: white;">
                    <div
                        class="card-body d-flex flex-column justify-content-center align-items-center text-center p-3 p-md-4">
                        <div
                            class="icon-wrapper bg-light-danger rounded-circle d-flex align-items-center justify-content-center mb-2">
                            <svg xmlns="http://www.w3.org/2000/svg" class="icon icon-tabler icon-tabler-receipt-2"
                                width="28" height="28" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"
                                fill="none" stroke-linecap="round" stroke-linejoin="round">
                                <path stroke="none" d="M0 0h24v24H0z" fill="none"></path>
                                <path d="M5 21v-16a2 2 0 0 1 2 -2h10a2 2 0 0 1 2 2v16l-3 -2l-2 2l-2 -2l-2 2l-2 -2l-3 2">
                                </path>
                                <path d="M14 8h-2.5a1.5 1.5 0 0 0 0 3h1a1.5 1.5 0 0 1 0 3h-2.5m2 0v1.5m0 -9v1.5">
                                </path>
                            </svg>
                        </div>
                        <h5 class="font-weight-bold text-gray-800 mb-1" style="font-size: 0.95rem;">Pengeluaran</h5>
                        <p class="text-muted text-xs mb-0">Catat biaya operasional</p>
                        <a href="{{ route('spendings.index') }}" class="stretched-link"></a>
                    </div>
                </div>
            </div>

            <div>
                <div class="card action-card h-100 border-0 shadow-sm transition-hover"
                    style="border-radius: 16px; background: white;">
                    <div
                        class="card-body d-flex flex-column justify-content-center align-items-center text-center p-3 p-md-4">
                        <div
                            class="icon-wrapper bg-light-success rounded-circle d-flex align-items-center justify-content-center mb-2">
                            <svg xmlns="http://www.w3.org/2000/svg" class="icon icon-tabler icon-tabler-report" width="28"
                                height="28" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none"
                                stroke-linecap="round" stroke-linejoin="round">
                                <path stroke="none" d="M0 0h24v24H0z" fill="none"></path>
                                <path d="M8 5h-2a2 2 0 0 0 -2 2v12a2 2 0 0 0 2 2h5.697"></path>
                                <path d="M18 14v4h4"></path>
                                <path d="M18 11v-4a2 2 0 0 0 -2 -2h-2"></path>
                                <path d="M8 3m0 2a2 2 0 0 1 2 -2h2a2 2 0 0 1 2 2v0a2 2 0 0 1 -2 2h-2a2 2 0 0 1 -2 -2z">
                                </path>
                                <path d="M18 18m-4 0a4 4 0 1 0 8 0a4 4 0 1 0 -8 0"></path>
                                <path d="M8 11h4"></path>
                                <path d="M8 15h3"></path>
                            </svg>
                        </div>
                        <h5 class="font-weight-bold text-gray-800 mb-1" style="font-size: 0.95rem;">Laporan Harian</h5>
                        <p class="text-muted text-xs mb-0">Entri data per shift</p>
                        <a href="{{ route('daily-reports.index') }}" class="stretched-link"></a>
                    </div>
                </div>
            </div>
            <div>
                <div class="card action-card h-100 border-0 shadow-sm transition-hover"
                    style="border-radius: 16px; background: white;">
                    <div
                        class="card-body d-flex flex-column justify-content-center align-items-center text-center p-3 p-md-4">
                        <div
                            class="icon-wrapper bg-light-warning rounded-circle d-flex align-items-center justify-content-center mb-2">
                            <svg xmlns="http://www.w3.org/2000/svg" class="icon icon-tabler icon-tabler-report-money"
                                width="28" height="28" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"
                                fill="none" stroke-linecap="round" stroke-linejoin="round">
                                <path stroke="none" d="M0 0h24v24H0z" fill="none"></path>
                                <path d="M9 5h-2a2 2 0 0 0 -2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2 -2v-12a2 2 0 0 0 -2 -2h-2">
                                </path>
                                <path d="M9 3m0 2a2 2 0 0 1 2 -2h2a2 2 0 0 1 2 2v0a2 2 0 0 1 -2 2h-2a2 2 0 0 1 -2 -2z">
                                </path>
                                <path d="M14 11h-2.5a1.5 1.5 0 0 0 0 3h1a1.5 1.5 0 0 1 0 3h-2.5"></path>
                                <path d="M12 17v1m0 -8v1"></path>
                            </svg>
                        </div>
                        <h5 class="font-weight-bold text-gray-800 mb-1" style="font-size: 0.95rem;">Perubahan Harga</h5>
                        <p class="text-muted text-xs mb-0">Catat harga Pertamina</p>
                        <a href="{{ route('prices.index') }}" class="stretched-link"></a>
                    </div>
                </div>
            </div>
        </div>
@endsection

    @push('scripts')
        <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
        <script>
            var ctxSalesChart = document.getElementById('salesChart').getContext('2d');
            var salesChart;

            const outletColors = {
                'Kalitapen': '#00796B',
                'Kalibenda': '#2e7d32',
                'Pageralang': '#f57c00',
                'Gumelar': '#d32f2f',
                'Kemutug Lor': '#673ab7'
            };

            function showSalesChart(data) {
                var filter = $('input[name=filter]').val();
                if (salesChart) salesChart.destroy();
                const datasets = data.datasets.map((ds) => {
                    const color = outletColors[ds.label] || '#00796B';
                    return {
                        label: ds.label, data: ds.data,
                        borderColor: color, backgroundColor: color + '15',
                        borderWidth: 3, tension: 0.4,
                        pointRadius: 4, pointHoverRadius: 6,
                        pointBackgroundColor: '#ffffff', pointBorderColor: color,
                        pointBorderWidth: 2, fill: true
                    };
                });
                salesChart = new Chart(ctxSalesChart, {
                    type: 'line',
                    data: { labels: data.labels, datasets: datasets },
                    options: {
                        responsive: true, maintainAspectRatio: false,
                        scales: {
                            y: { min: 0, grid: { drawBorder: false, color: '#f1f5f9' }, ticks: { color: '#64748b', font: { family: "'Inter', sans-serif" } } },
                            x: { grid: { display: false }, ticks: { color: '#64748b', font: { family: "'Inter', sans-serif" } } }
                        },
                        plugins: { legend: { position: 'top', labels: { boxWidth: 12, usePointStyle: true, font: { family: "'Inter', sans-serif", size: 12 } } } }
                    }
                });
                // Update active state in custom dropdown
                $('.dropdown-item').css('background', 'transparent');
                $(`.filter-${filter}`).css('background', 'rgba(59, 110, 165, 0.08)');
            }

            function getData() {
                var filter = $('input[name=filter]').val();
                $.ajax({
                    type: "GET",
                    url: "{{ route('dashboard') }}",
                    data: { filter: filter },
                    success: function (response) {
                        showSalesChart(response.sales);
                    },
                    error: function (xhr, status, error) {
                        console.error(error);
                    }
                });
            }

            $(document).ready(function () {
                $(".filter-week").on('click', function () {
                    $('input[name=filter]').val('week').trigger('change');
                    $('#chartFilterText span').text('Mingguan');
                    document.activeElement.blur();
                });
                $(".filter-day").on('click', function () {
                    $('input[name=filter]').val('day').trigger('change');
                    $('#chartFilterText span').text('Harian');
                    document.activeElement.blur();
                });
                $(".filter-month").on('click', function () {
                    $('input[name=filter]').val('month').trigger('change');
                    $('#chartFilterText span').text('Bulanan');
                    document.activeElement.blur();
                });

                $('input[name=filter]').on('change', function () { getData(); });

                getData();

                @if(isset($todaySchedule) && $todaySchedule->status === 'libur')
                    const liburPopupKey = 'alert_libur_{{ \Carbon\Carbon::today()->format("Ymd") }}';
                    if (!sessionStorage.getItem(liburPopupKey)) {
                        if (typeof Swal !== 'undefined') {
                            Swal.fire({
                                title: 'Pemberitahuan Libur',
                                html: `
                                        <div style="text-align: center; padding: 6px 0;">
                                            <div style="font-size: 16px; font-weight: 700; color: #0284c7; margin-bottom: 10px;">
                                                Hari Ini Anda Diliburkan oleh Manajemen
                                            </div>
                                            <div style="font-size: 13.5px; color: #334155; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px; padding: 14px; text-align: left;">
                                                <div style="font-size: 11px; font-weight: 800; color: #64748b; text-transform: uppercase; margin-bottom: 4px;">
                                                    <i class="fas fa-comment-alt mr-1"></i> Pesan / Alasan Manajemen:
                                                </div>
                                                <div style="font-size: 14px; font-weight: 700; color: #0f172a;">
                                                    "{{ addslashes($todaySchedule->keterangan ?: 'Diliburkan oleh Super Admin / Manajemen Operasional.') }}"
                                                </div>
                                            </div>
                                        </div>
                                    `,
                                icon: 'info',
                                confirmButtonText: '<i class="fas fa-check mr-1"></i> Saya Mengerti',
                                confirmButtonColor: '#0284c7',
                                showCancelButton: true,
                                cancelButtonText: '<i class="fas fa-calendar-alt mr-1"></i> Buka Presensi',
                                cancelButtonColor: '#64748b',
                            }).then((result) => {
                                sessionStorage.setItem(liburPopupKey, 'seen');
                                if (result.dismiss === Swal.DismissReason.cancel) {
                                    window.location.href = "{{ route('operator.presensi') }}";
                                }
                            });
                        }
                    }
                @endif
            });
        </script>
    @endpush