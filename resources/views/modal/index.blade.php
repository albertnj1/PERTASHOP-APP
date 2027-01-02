@extends('layouts.master')

@section('title', 'Rekap Modal')

@section('content')
    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show mb-3" style="border-radius: 12px;">
            <i class="fas fa-check-circle mr-1"></i> {{ session('success') }}
            <button type="button" class="close" data-dismiss="alert"><span>&times;</span></button>
        </div>
    @endif
    @if ($errors->any())
        <div class="alert alert-danger alert-dismissible fade show mb-3" style="border-radius: 12px;">
            @foreach ($errors->all() as $err)
                <div><i class="fas fa-exclamation-triangle mr-1"></i> {{ $err }}</div>
            @endforeach
            <button type="button" class="close" data-dismiss="alert"><span>&times;</span></button>
        </div>
    @endif

    <div class="metrics-card">
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; margin-bottom: 24px;">
            <div style="display: flex; align-items: center; gap: 12px;">
                @if (Auth::user()->role == 'admin' && $shops->count() <= 1)
                    <h2 class="card-title" style="margin: 0; font-size: 1.2rem;">
                        {{ trim(($shops->first()?->kode ?? '') . ' ' . ($shops->first()?->nama ?? '-')) }}</h2>
                @else
                    <select name="shop_id" class="form-control" style="padding: 8px 16px; border-radius: 20px; border: 1px solid rgba(0,0,0,0.1); outline: none; background: #fff; cursor: pointer;">
                        @foreach ($shops as $shop)
                            <option value="{{ $shop->id }}">{{ $shop->kode . ' ' . $shop->nama }}</option>
                        @endforeach
                    </select>
                @endif
            </div>
            @if (in_array(Auth::user()->role, ['super-admin', 'super_admin', 'superadmin', 'admin'], true))
                <div>
                    <button type="button" class="btn btn-success btn-sm font-weight-bold" style="border-radius: 9999px; padding: 8px 18px;" data-toggle="modal" data-target="#modalImportRekapHistory" onclick="var sel = $('.metrics-card select[name=shop_id]').val(); if(sel){ $('#import-rekap-shop-id').val(sel); }">
                        <i class="fas fa-file-excel mr-1"></i> Import Excel Riwayat (Rekap Modal)
                    </button>
                </div>
            @endif
        </div>
        @include('partials.backdate_mode_switch', ['modeType' => 'modal', 'operationalTarget' => '#op-table-wrap', 'shopSelectSelector' => '.metrics-card select[name="shop_id"]'])
        <div class="table-responsive-lg" id="op-table-wrap">
            <table id="table" class="table table-bordered" style="width: 100%;">
            </table>
        </div>
    </div>

    @if (in_array(Auth::user()->role, ['super-admin', 'super_admin', 'superadmin', 'admin'], true))
        <div class="modal fade" id="modalImportRekapHistory" tabindex="-1" role="dialog" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered" role="document">
                <div class="modal-content" style="border-radius: 16px; border: none; overflow: hidden;">
                    <div class="modal-header px-4 py-3" style="background: #14261b; color: #ffffff;">
                        <div>
                            <h6 class="modal-title font-weight-bold mb-0">
                                <i class="fas fa-file-excel mr-1"></i> Import Excel Riwayat (Rekap Modal)
                            </h6>
                            <small style="color: #bbf7d0;">Sinkronisasi data historis sejak 2021 ke Rekap Modal.</small>
                        </div>
                        <button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button>
                    </div>
                    <form method="POST" action="{{ route('modal.import-history') }}" enctype="multipart/form-data">
                        @csrf
                        <div class="modal-body p-4">
                            <div class="form-group mb-3">
                                <label class="small font-weight-bold">Cabang Pertashop</label>
                                <select name="shop_id" id="import-rekap-shop-id" class="form-control form-control-sm font-weight-bold" required>
                                    @foreach ($shops as $shop)
                                        <option value="{{ $shop->id }}">{{ $shop->kode . ' ' . $shop->nama }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="form-group mb-3">
                                <label class="small font-weight-bold">File Excel (.xlsx / .xls)</label>
                                <input type="file" name="excel_file" class="form-control-file" accept=".xlsx,.xls" required>
                                <small class="text-muted d-block mt-1">
                                    Sistem akan membaca sheet <strong>Rekap Modal</strong> (kolom: <em>No, Thn Ke-, Bulan, Nilai Modal Awal, Penyusutan Karena Rugi, Penyusutan Karena Pajak &amp; Biaya Bank, Penambahan dari Alokasi Keuntungan, Penambahan dari Bunga Bank, Nilai Penambahan / Penyusutan Modal, Akumulasi, Posisi Akhir Modal, Harga Beli Pertamax, Konversi Liter</em>).
                                </small>
                            </div>
                            <div class="alert alert-info small mb-0">
                                <i class="fas fa-shield-alt mr-1"></i> Baris yang diimpor ditandai <code>historical_import</code> sehingga tidak akan tertimpa otomatis oleh kalkulasi sistem, dan bulan baru (<code>system_auto</code>) akan otomatis estafet dari modal akhir bulan terakhir.
                            </div>
                        </div>
                        <div class="modal-footer px-4 py-3" style="background: #f8fafc;">
                            <button type="button" class="btn btn-light btn-sm" data-dismiss="modal">Batal</button>
                            <button type="submit" class="btn btn-success btn-sm font-weight-bold">
                                <i class="fas fa-upload mr-1"></i> Proses Import Rekap Modal
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif
@endsection

@push('scripts')
    <script>
        $(document).ready(function() {
            var dataTable = $('#table').DataTable({
                processing: true,
                serverSide: true,
                ajax: {
                    url: "{{ route('modal.index') }}",
                    data: function(d) {
                        d.shop_id = $('select[name=shop_id]').val();
                    }
                },
                columns: [{
                        title: '#',
                        data: 'DT_RowIndex',
                        name: 'DT_RowIndex',
                        width: 16,
                        className: 'text-right'
                    },

                    {
                        title: 'Bulan',
                        data: 'bulan',
                        name: 'bulan',
                        render: function(data, type) {
                            if (type === 'display') {
                                return formatYearMonth(data)
                            }
                            return data;
                        }
                    },
                    {
                        title: 'Ekuitas Historis / Modal Akhir (Rp)',
                        data: 'modal_akhir',
                        name: 'modal_akhir',
                        className: 'text-right',
                        render: function(data, type) {
                            if (type === 'display') {
                                return formatNumber(data, 0);
                            }
                            return data;
                        }
                    },
                    {
                        title: 'Ekuitas Aktual (Rp)',
                        data: 'ekuitas_aktual',
                        name: 'ekuitas_aktual',
                        className: 'text-right',
                        render: function(data, type) {
                            if (type === 'display') {
                                return formatNumber(data, 0);
                            }
                            return data;
                        }
                    },
                    {
                        title: 'Selisih (Rp)',
                        data: 'selisih',
                        name: 'selisih',
                        className: 'text-right',
                        render: function(data, type) {
                            if (type === 'display') {
                                return formatNumber(data, 0);
                            }
                            return data;
                        }
                    },
                    {
                        title: 'Sumber',
                        data: 'source_badge',
                        name: 'source_badge',
                        orderable: false,
                        searchable: false,
                        className: 'text-center'
                    },
                    {
                        title: 'Status',
                        data: 'status_balance',
                        name: 'status_balance',
                        className: 'text-center'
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
                                return 'Detail modal kerja';
                            }
                        }),
                        renderer: DataTable.Responsive.renderer.tableAll({
                            tableClass: 'table'
                        })
                    }
                }
            });

            $('select[name=shop_id]').on('change', function() {
                dataTable.ajax.reload();
            });


            $('#table').on('click', '.btn-delete', function() {
                var id = $(this).data('id');

                Swal.fire({
                    title: 'Apakah Anda yakin?',
                    text: "Data modal akan dihapus secara permanen!",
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
                            url: "{{ route('modal.index') }}" + "/" + id,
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
