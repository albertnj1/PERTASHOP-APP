@extends('layouts.master')


@section('content')
    <section class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1>Pembelian</h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="/">Home</a></li>
                        <li class="breadcrumb-item active">Pembelian</li>
                    </ol>
                </div>
            </div>
        </div>
    </section>

    <section class="content">
        <div class="container-fluid">
            <div class="d-flex flex-wrap align-items-center justify-content-between mb-3" style="gap: 10px;">
                <div class="btn-group" role="tablist">
                    <a href="{{ route('purchases.index') }}" class="btn btn-sm btn-primary font-weight-bold">
                        <i class="fas fa-shopping-cart mr-1"></i> Pembelian &amp; Input SO (1-Trip)
                    </a>
                    <a href="{{ route('so-orders.index') }}" class="btn btn-sm btn-outline-primary font-weight-bold">
                        <i class="fas fa-truck-loading mr-1"></i> Order SO (Multi-Trip / Pecah Tangki)
                    </a>
                </div>
                <small class="text-muted"><i class="fas fa-sync-alt mr-1 text-success"></i> 1x input otomatis tersinkron ke Pembelian &amp; Order SO.</small>
            </div>
            @if (Auth::user()->role == 'admin' || Auth::user()->role == 'super-admin')
            <div class="card shadow-sm mb-4" style="background-color: #f8faff; border-top: 3px solid #0d6efd;">
                <div class="card-header bg-transparent border-bottom-0 pt-3 pb-0">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h5 class="text-primary mb-1"><i class="fas fa-file-invoice text-primary"></i> Tambah Pembelian / Order SO</h5>
                            <small class="text-muted">Input nomor SO untuk Pertashop yang akan menerima BBM</small>
                        </div>
                    </div>
                </div>
                <div class="card-body">
                    <div class="ux-guide-banner">
                        <span class="font-weight-bold text-dark"><i class="fas fa-info-circle text-primary mr-1"></i>Panduan:</span>
                        <span><strong>1-Trip</strong> untuk kirim sekaligus • <strong>Multi-Trip</strong> untuk kirim bertahap beberapa kali.</span>
                        <span><span class="ux-badge-manual"><i class="fas fa-pen"></i> Isi Manual</span> = Diisi Anda</span>
                        <span><span class="ux-badge-auto"><i class="fas fa-calculator"></i> Otomatis</span> = Dihitung sistem</span>
                    </div>
                    <form id="insertForm" action="{{ route('purchases.store') }}" method="POST" class="needs-validation" novalidate>
                        @csrf
                        <div class="row align-items-end">
                            <div class="col-md-4 mb-3">
                                <label for="shop_id"><i class="fas fa-store text-primary"></i> Pertashop</label>
                                <select class="form-control @error('shop_id') is-invalid @enderror" name="shop_id" id="shop_id" required>
                                    <option value="">--Pilih Pertashop--</option>
                                    @foreach ($shops as $shop)
                                        <option value="{{ $shop->id }}" @selected(old('shop_id') == $shop->id)>{{ $shop->nama }}</option>
                                    @endforeach
                                </select>
                                @error('shop_id')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                            </div>
                            
                            <div class="col-md-4 mb-3">
                                <label for="purchase_date"><i class="far fa-calendar-alt text-primary"></i> Hari/Tanggal Pembelian</label>
                                <input type="date" class="form-control @error('purchase_date') is-invalid @enderror" id="purchase_date" name="purchase_date" value="{{ old('purchase_date', date('Y-m-d')) }}" required>
                                @error('purchase_date')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                            </div>

                            <div class="col-md-4 mb-3">
                                <label for="supplier_id"><i class="fas fa-truck text-primary"></i> Supplier</label>
                                <select class="form-control @error('supplier_id') is-invalid @enderror" name="supplier_id" id="supplier_id" required>
                                    <option value="">--Pilih Supplier--</option>
                                    @foreach ($suppliers as $supplier)
                                        <option value="{{ $supplier->id }}" @selected(old('supplier_id') == $supplier->id)>{{ $supplier->nama }}</option>
                                    @endforeach
                                </select>
                                @error('supplier_id')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                            </div>

                            <div class="col-md-3 mb-3">
                                <label for="no_so"><span class="text-primary font-weight-bold">#</span> No. SO</label>
                                <input type="text" class="form-control @error('no_so') is-invalid @enderror" id="no_so" name="no_so" value="{{ old('no_so') }}" placeholder="Masukkan No. SO" required>
                                @error('no_so')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                            </div>

                            <div class="col-md-3 mb-3">
                                <label for="no_lo"><span class="text-primary font-weight-bold">#</span> No. LO <span class="text-muted font-weight-normal">(Opsional)</span></label>
                                <input type="text" class="form-control @error('no_lo') is-invalid @enderror" id="no_lo" name="no_lo" value="{{ old('no_lo') }}" placeholder="Kosongkan jika LO belum keluar">
                                <small class="form-text text-muted">Diisi setelah Nomor LO keluar dari Depot Maos.</small>
                                @error('no_lo')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                            </div>

                            <div class="col-md-2 mb-3">
                                <label for="trip"><i class="fas fa-route text-primary"></i> Trip</label>
                                <input type="text" class="form-control @error('trip') is-invalid @enderror" id="trip" name="trip" value="{{ old('trip', 1) }}" placeholder="Contoh: 1">
                                <small class="ux-hint">Isi 1 jika dikirim sekaligus.</small>
                            </div>

                            <div class="col-md-2 mb-3">
                                <label for="volume"><i class="fas fa-tint text-primary"></i> Kuantitas (&ell;) <span class="text-danger">*</span></label>
                                <input type="number" class="form-control @error('volume') is-invalid @enderror" id="volume" name="volume" value="{{ old('volume') }}" placeholder="Contoh: 2.000" required>
                                <small class="ux-hint">Total liter BBM yang dibeli.</small>
                                @error('volume')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                            </div>

                            <div class="col-md-2 mb-3">
                                <label for="delivery_date"><i class="fas fa-shipping-fast text-primary"></i> Tgl Kirim</label>
                                <input type="date" class="form-control @error('delivery_date') is-invalid @enderror" id="delivery_date" name="delivery_date" value="{{ old('delivery_date', date('Y-m-d')) }}">
                                <small class="ux-hint">Perkiraan tanggal tiba.</small>
                            </div>

                            <div class="col-md-4 mb-3">
                                <label for="total_bayar"><i class="fas fa-money-bill-wave text-primary"></i> Total Bayar (Rp) <span class="text-danger">*</span></label>
                                <input type="number" class="form-control @error('total_bayar') is-invalid @enderror" id="total_bayar" name="total_bayar" value="{{ old('total_bayar') }}" placeholder="Contoh: 24.000.000" required>
                                <small class="ux-hint">Total nominal transfer ke Pertamina.</small>
                                @error('total_bayar')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                            </div>

                            <div class="col-md-4 mb-3">
                                <label for="preview_harga_satuan"><i class="fas fa-calculator text-secondary"></i> Estimasi Harga / Liter</label>
                                <input type="text" class="form-control" id="preview_harga_satuan" value="Rp 0 / ℓ" readonly>
                                <small class="ux-hint">Dihitung otomatis: Total Bayar ÷ Kuantitas.</small>
                            </div>
                            
                            <div class="col-md-4 mb-3">
                                <button type="submit" class="btn btn-primary btn-block font-weight-bold" style="min-height: 42px;"><i class="fas fa-save mr-1"></i> Simpan Pembelian</button>
                                <small class="ux-hint">&nbsp;</small>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
            @endif

            <div class="card card-primary card-outline">
                <div class="card-header">
                    <div class="d-flex flex-wrap justify-content-between align-items-center" style="gap: 10px;">
                        <h3 class="card-title font-weight-bold mb-0"><i class="fas fa-list mr-1 text-primary"></i> Riwayat Pembelian BBM</h3>
                        <div class="d-flex align-items-center">
                            @if (Auth::user()->role == 'admin' && $shops->count() <= 1)
                                <span class="badge badge-light border px-3 py-2 font-weight-bold">
                                    {{ trim(($shops->first()?->kode ?? '') . ' ' . ($shops->first()?->nama ?? '-')) }}</span>
                            @else
                                <span class="text-muted small font-weight-bold mr-2">Cabang:</span>
                                <select id="filter_shop_id" name="shop_id" class="form-control form-control-sm" style="width: 230px">
                                    @foreach ($shops as $shop)
                                        <option value="{{ $shop->id }}">{{ $shop->kode . ' ' . $shop->nama }}</option>
                                    @endforeach
                                </select>
                            @endif

                        </div>
                    </div>
                </div>
                <div class="card-body">
                    <div class="table-responsive-lg">
                        <table id="purchase-table" class="table table-bordered">
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection



@push('script')
    <script>
        $(document).ready(function() {
            var dataTable = $('#purchase-table').DataTable({
                processing: true,
                serverSide: true,
                ajax: "/purchases",
                columns: [
                    // {
                    //     data: 'DT_RowIndex',
                    //     name: 'DT_RowIndex'
                    // }, 

                    {
                        title: 'Tanggal',
                        data: 'created_at',
                        name: 'created_at',
                        render: function(data, type) {
                            if (type === 'display') {
                                return formatDate(data);
                            }
                            return data;
                        }
                    },
                    {
                        title: 'No. SO',
                        data: 'no_so',
                        name: 'no_so',
                    },
                    {
                        title: 'Supplier',
                        data: 'supplier.nama',
                        name: 'supplier.nama',
                    },

                    {
                        title: 'Volume (&ell;)',
                        data: 'volume',
                        name: 'volume',
                        className: 'text-right',
                        render: function(data, type) {
                            if (type === 'display') {
                                return formatNumber(data)
                            }
                            return data;
                        }
                    },
                    {
                        title: 'Diterima (&ell;)',
                        data: 'diterima',
                        name: 'diterima',
                        className: 'text-right',
                        render: function(data, type) {
                            if (type === 'display') {
                                return formatNumber(data)
                            }
                            return data;
                        }
                    },
                    // {
                    //     title: 'Sisa (&ell;)',
                    //     data: 'sisa',
                    //     name: 'sisa',
                    //     className: 'text-right',
                    //     render: function(data, type) {
                    //         if (type === 'display') {
                    //             return formatNumber(data)
                    //         }
                    //         return data;
                    //     }
                    // },

                    {
                        title: 'Harga per Liter (Rp)',
                        data: 'harga',
                        name: 'harga',
                        className: 'text-right',
                        render: function(data, type) {
                            if (type === 'display') {
                                return formatNumber(data);
                            }
                            return data;
                        }
                    },
                    {
                        title: 'Total Bayar (Rp)',
                        data: 'total_bayar',
                        name: 'total_bayar',
                        className: 'text-right',
                        render: function(data, type) {
                            if (type === 'display') {
                                return formatNumber(data, 0);
                            }
                            return data;
                        }
                    },
                    {
                        title: 'Aksi',
                        data: 'action',
                        name: 'action',
                        orderable: false,
                        searchable: false
                    },
                ],
                order: [
                    [0, 'desc']
                ],
                columnDefs: [{
                        responsivePriority: 1,
                        targets: 0
                    },
                    {
                        responsivePriority: 2,
                        targets: -1
                    }
                ],
                responsive: {
                    details: {
                        display: DataTable.Responsive.display.modal({
                            header: function(row) {
                                var data = row.data();
                                return 'Detail Pembelian';
                            }
                        }),
                        renderer: DataTable.Responsive.renderer.tableAll({
                            tableClass: 'table'
                        })
                    }
                }
            });

            function updateHargaSatuanPreview() {
                var vol = parseFloat($('#volume').val()) || 0;
                var bayar = parseFloat($('#total_bayar').val()) || 0;
                var perLiter = vol > 0 ? (bayar / vol) : 0;
                $('#preview_harga_satuan').val('Rp ' + Math.round(perLiter).toLocaleString('id-ID') + ' / ℓ');
            }
            $('#volume, #total_bayar').on('input change blur', updateHargaSatuanPreview);

            $('#filter_shop_id').on('change', function() {
                dataTable.ajax.url(`?shop_id=${this.value}`).load();
            });


            $('#purchase-table').on('click', '.btn-delete', function() {
                var saleId = $(this).data('id');

                Swal.fire({
                    title: 'Apakah Anda yakin?',
                    text: "Data pembelian akan dihapus secara permanen!",
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#3085d6',
                    cancelButtonColor: '#d33',
                    confirmButtonText: 'Ya, hapus!',
                    cancelButtonText: 'Batal'
                }).then((result) => {
                    if (result.isConfirmed) {
                        $.ajax({
                            type: "DELETE",
                            url: "{{ url('') }}" + "/purchases/" + saleId,
                            data: {
                                "_token": "{{ csrf_token() }}"
                            },
                            success: function(response) {
                                dataTable.ajax.reload();
                                Swal.fire(
                                    'Terhapus!',
                                    response.message,
                                    'success'
                                );
                            }
                        });
                    }
                });
            });
        });
    </script>
@endpush
