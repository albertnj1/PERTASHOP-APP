@extends('layouts.master')

@section('content')
@if(Auth::user()->role === 'operator')
    @include('price.partials._operator_view')
@else
<section class="content-header pt-3 pb-2">
    <div class="container-fluid">
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-2">
            <div class="d-flex align-items-center mb-2 mb-md-0">
                <a href="{{ route('dashboard') }}" class="btn btn-outline-secondary mr-3 shadow-sm" style="border-radius: 50%; width: 38px; height: 38px; padding: 0; line-height: 36px; text-align: center; background: #fff;">
                    <i class="fas fa-arrow-left"></i>
                </a>
                <div>
                    <h1 class="m-0" style="font-weight: 700; color: #0f172a; font-size: 1.5rem;">Riwayat Harga BBM</h1>
                    <p class="text-muted mb-0" style="font-size: 12px;">Monitoring harga jual, harga beli, dan margin aktif per outlet Pertashop.</p>
                </div>
            </div>
            <div>
                @if(Auth::user()->role !== 'investor')
                <a href="{{ route('prices.create') }}" class="btn shadow-sm" style="background: #00796B; color: #fff; font-weight: 600; padding: 8px 18px; border-radius: 8px;">
                    <i class="fa fa-plus mr-1"></i> Tambah Harga
                </a>
                @endif
            </div>
        </div>
    </div>
</section>

<section class="content pb-4">
    <div class="container-fluid">

        @if(Auth::user()->role !== 'operator')
        <!-- Active Price Cards Grid -->
        <div class="mb-3">
            <div class="d-flex align-items-center justify-content-between mb-2">
                <span class="text-uppercase" style="font-size: 11px; font-weight: 700; letter-spacing: 0.05em; color: #64748b;">
                    <i class="fas fa-gas-pump mr-1 text-teal"></i> Harga Aktif Saat Ini per Outlet
                </span>
            </div>
            <div id="active-price-row" class="row">
                <div class="col-12 text-center py-3 text-muted">
                    <i class="fas fa-spinner fa-spin mr-1"></i> Memuat data harga aktif...
                </div>
            </div>
        </div>
        @endif

        <!-- Card Container with Tabs -->
        <div class="card shadow-sm border-0" style="border-radius: 12px; overflow: hidden;">
            <div class="card-header p-0 bg-white" style="border-bottom: 1px solid #e2e8f0;">
                <ul class="nav nav-tabs px-3 pt-2 mb-0" id="priceTabs" style="border-bottom: 0;">
                    <li class="nav-item">
                        <a class="nav-link active px-3 py-2 font-weight-bold" id="tab-history" data-toggle="tab" href="#panel-history"
                           style="color: #00796B; border: 0; border-bottom: 3px solid #00796B; background: transparent;">
                            <i class="fas fa-history mr-1"></i> Riwayat Harga
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link px-3 py-2 font-weight-bold" id="tab-audit" data-toggle="tab" href="#panel-audit"
                           style="color: #64748b; border: 0; border-bottom: 3px solid transparent; background: transparent;">
                            <i class="fas fa-shield-alt mr-1"></i> Log Perubahan
                        </a>
                    </li>
                </ul>
            </div>

            <div class="card-body p-3">
                <div class="tab-content">

                    <!-- Riwayat Harga Tab -->
                    <div class="tab-pane fade show active" id="panel-history">
                        <div class="table-responsive">
                            <table id="table-prices" class="table table-hover align-middle w-100" style="font-size: 13px;">
                                <thead>
                                    <tr style="background: #f8fafc; color: #475569; font-size: 12px; text-transform: uppercase; letter-spacing: 0.02em;">
                                        <th style="width: 40px;">#</th>
                                        <th>Outlet</th>
                                        <th>Berlaku Sejak</th>
                                        @if(Auth::user()->role !== 'operator')
                                        <th class="text-right">Harga Beli</th>
                                        @endif
                                        <th class="text-right">Harga Jual</th>
                                        @if(Auth::user()->role !== 'operator')
                                        <th class="text-right">Margin</th>
                                        @endif
                                        <th>Lokasi</th>
                                        <th>Status</th>
                                        <th>Konfirmasi Outlet</th>
                                        <th style="width: 80px;" class="text-center">Aksi</th>
                                    </tr>
                                </thead>
                            </table>
                        </div>
                    </div>

                    <!-- Audit Log Tab -->
                    <div class="tab-pane fade" id="panel-audit">
                        <div class="table-responsive">
                            <table id="table-audit" class="table table-hover align-middle w-100" style="font-size: 13px;">
                                <thead>
                                    <tr style="background: #f8fafc; color: #475569; font-size: 12px; text-transform: uppercase; letter-spacing: 0.02em;">
                                        <th style="width: 40px;">#</th>
                                        <th>Waktu</th>
                                        <th>Outlet</th>
                                        <th>Aksi</th>
                                        <th>Pengguna</th>
                                        @if(Auth::user()->role !== 'operator')
                                        <th class="text-right">Beli Lama</th>
                                        @endif
                                        <th class="text-right">Jual Lama</th>
                                        @if(Auth::user()->role !== 'operator')
                                        <th class="text-right">Beli Baru</th>
                                        @endif
                                        <th class="text-right">Jual Baru</th>
                                    </tr>
                                </thead>
                                <tbody id="audit-log-body">
                                    <tr><td colspan="9" class="text-center text-muted py-3">Memuat data log...</td></tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                </div>
            </div>
        </div>

    </div>
</section>
@endif
@endsection

@push('css')
<style>
    .price-card {
        border-radius: 10px;
        transition: transform 0.15s ease, box-shadow 0.15s ease;
        background: #ffffff;
        border: 1px solid #e2e8f0;
    }
    .price-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.06);
    }
    #table-prices thead th, #table-audit thead th {
        font-weight: 600;
        border-bottom: 2px solid #e2e8f0;
        white-space: nowrap;
    }
    #table-prices td, #table-audit td {
        vertical-align: middle;
    }
</style>
@endpush

@push('script')
@if(Auth::user()->role !== 'operator')
<script>
$(document).ready(function() {

    // --- Riwayat Harga DataTable ---
    const priceTable = $('#table-prices').DataTable({
        processing: true,
        serverSide: true,
        ajax: "{{ route('prices.index') }}",
        columns: [
            { title: '#',         data: 'DT_RowIndex', orderable: false, searchable: false, width: '40' },
            { title: 'Outlet',    data: 'shop',        name: 'shop',
                render: d => d ? `<span class="badge badge-pill" style="background:#e8f5e9;color:#2e7d32;font-weight:600;padding:5px 10px;">${d}</span>` : `<span class="badge badge-pill" style="background:#e3f2fd;color:#1565c0;font-weight:600;padding:5px 10px;">Global</span>`
            },
            { title: 'Berlaku Sejak', data: 'effective_at', name: 'effective_at',
                render: d => d ? new Date(d).toLocaleString('id-ID', {day:'2-digit', month:'short', year:'numeric', hour:'2-digit', minute:'2-digit'}) : '-'
            },
            @if(Auth::user()->role !== 'operator')
            { title: 'Harga Beli (Rp)', data: 'harga_beli', name: 'harga_beli', className: 'text-right',
                render: d => formatNumber(d)
            },
            @endif
            { title: 'Harga Jual (Rp)', data: 'harga_jual', name: 'harga_jual', className: 'text-right font-weight-bold text-success',
                render: d => formatNumber(d)
            },
            @if(Auth::user()->role !== 'operator')
            { title: 'Margin (Rp)', data: null, orderable: false, className: 'text-right',
                render: (d, t, r) => `<strong class="text-teal">+${formatNumber(r.harga_jual - r.harga_beli)}</strong>`
            },
            @endif
            { title: 'Lokasi', data: 'lokasi_device', name: 'lokasi_device', defaultContent: '<span style="font-size:11px;color:#94a3b8;">Tidak ada info</span>',
                render: d => d ? `<span style="font-size:11px;color:#64748b;"><i class="fas fa-map-marker-alt mr-1"></i>${d}</span>` : '<span style="font-size:11px;color:#94a3b8;">Tidak ada info</span>'
            },
            { title: 'Status', data: null, orderable: false,
                render: (d, t, r) => {
                    if (!r.effective_at) return '<span class="badge badge-secondary">-</span>';
                    const now = new Date();
                    const effAt = new Date(r.effective_at);
                    return effAt <= now
                        ? '<span class="badge badge-success" style="font-size:11px;padding:4px 8px;">Aktif</span>'
                        : '<span class="badge badge-warning" style="font-size:11px;padding:4px 8px;">Mendatang</span>';
                }
            },
            { title: 'Konfirmasi Outlet', data: 'confirmation_status', defaultContent: '<span class="badge badge-secondary" style="font-size:11px;">Otomatis</span>', orderable: false, searchable: false },
            { title: 'Aksi', data: 'action', defaultContent: '', orderable: false, searchable: false, className: 'text-center' },
        ],
        order: [[2, 'desc']],
        language: {
            processing: 'Memuat data...',
            search: 'Cari:',
            lengthMenu: 'Tampilkan _MENU_ data',
            info: 'Menampilkan _START_ sampai _END_ dari _TOTAL_ harga',
            paginate: { first: 'Awal', last: 'Akhir', next: '&raquo;', previous: '&laquo;' },
            emptyTable: 'Belum ada data riwayat harga'
        }
    });

    // Delete handler
    $('#table-prices').on('click', '.btn-delete', function() {
        const id = $(this).data('id');
        Swal.fire({
            title: 'Hapus harga ini?',
            text: 'Data harga akan dihapus permanen!',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#64748b',
            confirmButtonText: 'Ya, hapus!',
            cancelButtonText: 'Batal'
        }).then(result => {
            if (result.isConfirmed) {
                $.ajax({
                    type: 'DELETE',
                    url: "{{ route('prices.index') }}/" + id,
                    success: response => {
                        priceTable.ajax.reload();
                        Swal.fire('Terhapus!', response.message, 'success');
                    }
                });
            }
        });
    });

    // --- Active Price Cards Grid ---
    function renderActivePrices() {
        const outletColors = {
            'Kalitapen': '#00796B', 'Kalibenda': '#2e7d32',
            'Pageralang': '#f57c00', 'Gumelar': '#d32f2f',
            'Kemutug Lor': '#673ab7', 'Sumingkir': '#0284c7'
        };
        $.ajax({
            url: "{{ route('dashboard') }}",
            method: 'GET',
            data: { filter: 'day', shop_id: '' },
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            success: function(data) {
                if (!data || !data.summaries || !data.summaries.length) {
                    $('#active-price-row').html('<div class="col-12 text-muted text-center py-2" style="font-size:12px;">Tidak ada data harga outlet aktif.</div>');
                    return;
                }
                let html = '';
                data.summaries.forEach(s => {
                    const shopName = s.shop ? s.shop.nama : 'Outlet';
                    const color = outletColors[shopName] || '#00796B';
                    const effAt = s.effective_at ? new Date(s.effective_at).toLocaleDateString('id-ID', {day:'2-digit', month:'short', year:'numeric'}) : '-';
                    const margin = (s.harga_jual_aktif || 0) - (s.harga_beli_aktif || 0);

                    html += `
                    <div class="col-xl-2 col-lg-4 col-md-4 col-sm-6 col-12 mb-3">
                        <div class="card price-card h-100 shadow-sm" style="border-top: 3px solid ${color} !important;">
                            <div class="card-body p-3 d-flex flex-column justify-content-between">
                                <div>
                                    <div class="d-flex align-items-center mb-2">
                                        <span style="width:8px; height:8px; border-radius:50%; background:${color}; display:inline-block; margin-right:6px; flex-shrink:0;"></span>
                                        <strong style="font-size:13px; color:#1e293b;" class="text-truncate" title="${shopName}">${shopName}</strong>
                                    </div>
                                    <div class="d-flex justify-content-between mb-1" style="font-size:11px; color:#64748b;">
                                        <span>Harga Jual:</span>
                                        <span class="font-weight-bold text-success">${formatCurrency(s.harga_jual_aktif, 0)}</span>
                                    </div>
                                    <div class="d-flex justify-content-between mb-1" style="font-size:11px; color:#64748b;">
                                        <span>Harga Beli:</span>
                                        <span class="font-weight-bold text-dark">${formatCurrency(s.harga_beli_aktif, 0)}</span>
                                    </div>
                                    <div class="d-flex justify-content-between mb-2" style="font-size:11px; color:#64748b;">
                                        <span>Margin:</span>
                                        <span class="font-weight-bold text-${margin >= 0 ? 'teal' : 'danger'}">${formatCurrency(margin, 0)}</span>
                                    </div>
                                </div>
                                <div class="text-muted border-top pt-2 mt-1" style="font-size:10px;">
                                    <i class="far fa-calendar-alt mr-1"></i> Berlaku: ${effAt}
                                </div>
                            </div>
                        </div>
                    </div>`;
                });
                $('#active-price-row').html(html);
            },
            error: function() {
                $('#active-price-row').html('<div class="col-12 text-muted text-center py-2" style="font-size:12px;">Gagal memuat harga aktif.</div>');
            }
        });
    }

    // --- Audit Log Tab ---
    $('#tab-audit').on('shown.bs.tab', function() {
        $.getJSON("{{ route('price-audit-logs.index') }}", function(logs) {
            if (!logs.length) {
                $('#audit-log-body').html('<tr><td colspan="9" class="text-center text-muted py-3">Belum ada log perubahan harga.</td></tr>');
                return;
            }
            const actionBadge = { CREATE: 'success', CREATE_FROM_REPORT: 'info', UPDATE: 'warning', DELETE: 'danger' };
            const actionLabel = { CREATE: 'Tambah', CREATE_FROM_REPORT: 'Input Laporan', UPDATE: 'Ubah', DELETE: 'Hapus' };
            let rows = logs.map((l, i) => {
                const ts = new Date(l.created_at).toLocaleString('id-ID', {day:'2-digit', month:'short', year:'numeric', hour:'2-digit', minute:'2-digit'});
                const badge = actionBadge[l.action] || 'secondary';
                const label = actionLabel[l.action] || l.action;
                return `<tr>
                    <td>${i + 1}</td>
                    <td style="font-size:12px;">${ts}</td>
                    <td><span class="badge badge-light border">${l.shop || 'Global'}</span></td>
                    <td><span class="badge badge-${badge}">${label}</span></td>
                    <td>${l.user}</td>
                    @if(Auth::user()->role !== 'operator')
                    <td class="text-right">${l.harga_beli_lama ? formatNumber(l.harga_beli_lama) : '-'}</td>
                    @endif
                    <td class="text-right">${l.harga_jual_lama ? formatNumber(l.harga_jual_lama) : '-'}</td>
                    @if(Auth::user()->role !== 'operator')
                    <td class="text-right font-weight-bold text-dark">${formatNumber(l.harga_beli_baru)}</td>
                    @endif
                    <td class="text-right font-weight-bold text-success">${formatNumber(l.harga_jual_baru)}</td>
                </tr>`;
            }).join('');
            $('#audit-log-body').html(rows);
        });
    });

    renderActivePrices();
});

// Tab nav styling
$('#priceTabs .nav-link').on('click', function(e) {
    e.preventDefault();
    $('#priceTabs .nav-link').css({'border-bottom':'3px solid transparent', 'color':'#64748b'});
    $(this).css({'border-bottom':'3px solid #00796B', 'color':'#00796B'});
    $(this).tab('show');
});
</script>
@endif
@endpush
