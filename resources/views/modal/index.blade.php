@extends('layouts.master')

@section('title', 'Rekap Modal')

@section('content')
    <div class="metrics-card">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px;">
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
        </div>
        @include('partials.backdate_mode_switch', ['modeType' => 'modal', 'operationalTarget' => '#op-table-wrap', 'shopSelectSelector' => '.metrics-card select[name="shop_id"]'])
        <div class="table-responsive-lg" id="op-table-wrap">
            <table id="table" class="table table-bordered" style="width: 100%;">
            </table>
        </div>
    </div>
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
