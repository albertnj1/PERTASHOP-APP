@extends('layouts.master')
@section('title', 'Rekonsiliasi Mutasi Bank')

@section('content')
<div class="d-flex align-items-center justify-content-between mb-4 flex-wrap" style="gap: 12px;">
  <div>
    <h1 class="page-title mb-1">Rekonsiliasi Mutasi Bank</h1>
    <p class="text-muted mb-0" style="font-size: 13px;">Cocokkan mutasi kredit rekening bank (CSV / Excel) dengan setoran Transfer &amp; QRIS pada Laporan Harian (toleransi &plusmn;1 hari).</p>
  </div>
</div>

@if($errors->any())
  <div class="alert alert-danger mb-4" style="border-radius: 12px;">
    @foreach($errors->all() as $err)
      <div><i class="fas fa-exclamation-circle mr-1"></i> {{ $err }}</div>
    @endforeach
  </div>
@endif

<div class="card shadow-sm border-0 mb-4" style="border-radius: 14px;">
  <div class="card-header bg-white py-3">
    <h6 class="m-0 font-weight-bold text-dark"><i class="fas fa-file-upload text-primary mr-2"></i>Upload Mutasi Bank</h6>
  </div>
  <div class="card-body">
    <form method="POST" action="{{ route('bank-reconciliation.reconcile') }}" enctype="multipart/form-data">
      @csrf
      <div class="row">
        <div class="col-md-3 mb-3">
          <label class="small font-weight-bold text-muted">Cabang Pertashop</label>
          <select name="shop_id" class="form-control form-control-sm font-weight-bold" required>
            @foreach($shops as $s)
              <option value="{{ $s->id }}" {{ (int)$selectedShopId === (int)$s->id ? 'selected' : '' }}>{{ $s->nama }}</option>
            @endforeach
          </select>
        </div>
        <div class="col-md-2 mb-3">
          <label class="small font-weight-bold text-muted">Tanggal Mulai</label>
          <input type="date" name="start_date" class="form-control form-control-sm" value="{{ $startDate }}" required>
        </div>
        <div class="col-md-2 mb-3">
          <label class="small font-weight-bold text-muted">Tanggal Akhir</label>
          <input type="date" name="end_date" class="form-control form-control-sm" value="{{ $endDate }}" required>
        </div>
        <div class="col-md-3 mb-3">
          <label class="small font-weight-bold text-muted">File Mutasi (CSV / XLSX / XLS)</label>
          <input type="file" name="mutation_file" class="form-control-file" accept=".csv,.xlsx,.xls" required>
        </div>
        <div class="col-md-2 mb-3 d-flex align-items-end">
          <button type="submit" class="btn btn-primary btn-sm btn-block font-weight-bold" style="border-radius: 8px; min-height: 34px;">
            <i class="fas fa-sync-alt mr-1"></i> Cocokkan
          </button>
        </div>
      </div>
    </form>
  </div>
</div>

@if(!empty($result))
  @php $sum = $result['summary']; @endphp
  <div class="row mb-4" style="row-gap: 12px;">
    <div class="col-md-4">
      <div class="p-3 bg-white rounded border" style="border-left: 4px solid #15803d !important;">
        <div class="small font-weight-bold text-muted text-uppercase">Cocok (Matched)</div>
        <div style="font-size: 20px; font-weight: 800; color: #15803d;">{{ $sum['matched_count'] }} Transaksi</div>
        <div class="small text-muted">Total: Rp {{ number_format($sum['matched_amount'], 0, ',', '.') }}</div>
      </div>
    </div>
    <div class="col-md-4">
      <div class="p-3 bg-white rounded border" style="border-left: 4px solid #dc2626 !important;">
        <div class="small font-weight-bold text-muted text-uppercase">Selisih / Tidak Ditemukan di Mutasi</div>
        <div style="font-size: 20px; font-weight: 800; color: #dc2626;">{{ $sum['unmatched_reports_count'] }} Laporan</div>
        <div class="small text-muted">Total: Rp {{ number_format($sum['unmatched_reports_amount'], 0, ',', '.') }}</div>
      </div>
    </div>
    <div class="col-md-4">
      <div class="p-3 bg-white rounded border" style="border-left: 4px solid #d97706 !important;">
        <div class="small font-weight-bold text-muted text-uppercase">Mutasi Masuk Belum Tercatat</div>
        <div style="font-size: 20px; font-weight: 800; color: #d97706;">{{ $sum['unmatched_mutations_count'] }} Mutasi</div>
        <div class="small text-muted">Total: Rp {{ number_format($sum['unmatched_mutations_amount'], 0, ',', '.') }}</div>
      </div>
    </div>
  </div>

  <div class="card shadow-sm border-0" style="border-radius: 14px; overflow: hidden;">
    <div class="card-header bg-white pb-0 border-bottom-0">
      <ul class="nav nav-tabs" role="tablist">
        <li class="nav-item">
          <a class="nav-link active font-weight-bold text-success" data-toggle="tab" href="#tab-matched" role="tab">
            Cocok ({{ $sum['matched_count'] }})
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link font-weight-bold text-danger" data-toggle="tab" href="#tab-unmatched-reports" role="tab">
            Selisih / Tidak Ditemukan ({{ $sum['unmatched_reports_count'] }})
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link font-weight-bold text-warning" data-toggle="tab" href="#tab-unmatched-mutations" role="tab">
            Mutasi Belum Tercatat ({{ $sum['unmatched_mutations_count'] }})
          </a>
        </li>
      </ul>
    </div>
    <div class="card-body p-0">
      <div class="tab-content">
        <div class="tab-pane fade show active" id="tab-matched" role="tabpanel">
          <div class="table-responsive">
            <table class="table table-hover mb-0" style="font-size: 13px;">
              <thead class="thead-light">
                <tr>
                  <th>Tgl Laporan</th>
                  <th>Jenis</th>
                  <th class="text-right">Setoran Laporan</th>
                  <th>Tgl Mutasi</th>
                  <th>Keterangan Bank</th>
                  <th class="text-right">Nominal Mutasi</th>
                  <th class="text-center">Selisih Hari</th>
                </tr>
              </thead>
              <tbody>
                @forelse($result['matched'] as $m)
                  <tr>
                    <td>{{ $m['report_date'] }}</td>
                    <td><span class="badge badge-success">{{ $m['jenis'] }}</span></td>
                    <td class="text-right font-weight-bold">Rp {{ number_format($m['report_amount'], 0, ',', '.') }}</td>
                    <td>{{ $m['mutation_date'] }}</td>
                    <td>{{ $m['mutation_desc'] }}</td>
                    <td class="text-right font-weight-bold text-success">Rp {{ number_format($m['mutation_amount'], 0, ',', '.') }}</td>
                    <td class="text-center">{{ $m['day_diff'] }} hr</td>
                  </tr>
                @empty
                  <tr><td colspan="7" class="text-center text-muted py-4">Tidak ada transaksi yang cocok.</td></tr>
                @endforelse
              </tbody>
            </table>
          </div>
        </div>

        <div class="tab-pane fade" id="tab-unmatched-reports" role="tabpanel">
          <div class="table-responsive">
            <table class="table table-hover mb-0" style="font-size: 13px;">
              <thead class="thead-light">
                <tr>
                  <th>Tgl Laporan</th>
                  <th>Jenis</th>
                  <th class="text-right">Nominal Laporan</th>
                  <th class="text-center">Aksi</th>
                </tr>
              </thead>
              <tbody>
                @forelse($result['unmatched_reports'] as $ur)
                  <tr>
                    <td>{{ $ur['report_date'] }}</td>
                    <td><span class="badge badge-danger">{{ $ur['jenis'] }}</span></td>
                    <td class="text-right font-weight-bold text-danger">Rp {{ number_format($ur['expected_amount'], 0, ',', '.') }}</td>
                    <td class="text-center">
                      <a href="{{ $ur['url'] }}" class="btn btn-xs btn-outline-primary font-weight-bold">Cek Laporan</a>
                    </td>
                  </tr>
                @empty
                  <tr><td colspan="4" class="text-center text-muted py-4">Semua setoran Transfer/QRIS sudah cocok dengan mutasi bank.</td></tr>
                @endforelse
              </tbody>
            </table>
          </div>
        </div>

        <div class="tab-pane fade" id="tab-unmatched-mutations" role="tabpanel">
          <div class="table-responsive">
            <table class="table table-hover mb-0" style="font-size: 13px;">
              <thead class="thead-light">
                <tr>
                  <th>Tgl Mutasi</th>
                  <th>Keterangan Bank</th>
                  <th class="text-right">Nominal Kredit</th>
                </tr>
              </thead>
              <tbody>
                @forelse($result['unmatched_mutations'] as $um)
                  <tr>
                    <td>{{ $um['tanggal'] }}</td>
                    <td>{{ $um['keterangan'] }}</td>
                    <td class="text-right font-weight-bold text-warning">Rp {{ number_format($um['nominal'], 0, ',', '.') }}</td>
                  </tr>
                @empty
                  <tr><td colspan="3" class="text-center text-muted py-4">Tidak ada mutasi masuk yang belum tercatat di laporan.</td></tr>
                @endforelse
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>
  </div>
@endif
@endsection
