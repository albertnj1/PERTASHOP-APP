@extends('layouts.master')
@section('title', 'Log Aktivitas Audit')

@section('content')
<div class="d-flex align-items-center justify-content-between mb-4 flex-wrap" style="gap: 12px;">
  <div>
    <h1 class="page-title mb-1">Log Aktivitas Audit (Audit Trail)</h1>
    <p class="text-muted mb-0" style="font-size: 13px;">Rekam jejak aksi penting sistem: perubahan data, approval, override payroll final, dan rekonsiliasi bank.</p>
  </div>
</div>

<div class="card shadow-sm border-0 mb-4" style="border-radius: 14px;">
  <div class="card-body">
    <form method="GET" action="{{ route('audit-logs.index') }}">
      <div class="row align-items-end">
        <div class="col-md-2 mb-2">
          <label class="small font-weight-bold text-muted">Tanggal Mulai</label>
          <input type="date" name="start_date" class="form-control form-control-sm" value="{{ request('start_date') }}">
        </div>
        <div class="col-md-2 mb-2">
          <label class="small font-weight-bold text-muted">Tanggal Akhir</label>
          <input type="date" name="end_date" class="form-control form-control-sm" value="{{ request('end_date') }}">
        </div>
        <div class="col-md-3 mb-2">
          <label class="small font-weight-bold text-muted">Aksi</label>
          <select name="action" class="form-control form-control-sm">
            <option value="">-- Semua Aksi --</option>
            @foreach($actions as $act)
              <option value="{{ $act }}" {{ request('action') === $act ? 'selected' : '' }}>{{ $act }}</option>
            @endforeach
          </select>
        </div>
        <div class="col-md-3 mb-2">
          <label class="small font-weight-bold text-muted">Pengguna</label>
          <select name="user_id" class="form-control form-control-sm">
            <option value="">-- Semua User --</option>
            @foreach($users as $u)
              <option value="{{ $u->id }}" {{ (string) request('user_id') === (string) $u->id ? 'selected' : '' }}>{{ $u->name }} ({{ $u->role }})</option>
            @endforeach
          </select>
        </div>
        <div class="col-md-2 mb-2 d-flex" style="gap: 6px;">
          <button type="submit" class="btn btn-primary btn-sm font-weight-bold flex-fill"><i class="fas fa-filter mr-1"></i> Filter</button>
          <a href="{{ route('audit-logs.index') }}" class="btn btn-light btn-sm border">Reset</a>
        </div>
      </div>
    </form>
  </div>
</div>

<div class="card shadow-sm border-0" style="border-radius: 14px; overflow: hidden;">
  <div class="card-body p-0">
    <div class="table-responsive">
      <table class="table table-hover mb-0" style="font-size: 13px;">
        <thead class="thead-light">
          <tr>
            <th>Waktu (WIB)</th>
            <th>Pengguna</th>
            <th>Cabang</th>
            <th>Aksi</th>
            <th>Deskripsi</th>
            <th>IP</th>
          </tr>
        </thead>
        <tbody>
          @forelse($logs as $log)
            <tr>
              <td class="text-nowrap">{{ $log->created_at ? $log->created_at->timezone('Asia/Jakarta')->format('d M Y H:i') : '-' }}</td>
              <td>
                <strong>{{ $log->user->name ?? 'System' }}</strong>
                <div class="text-muted" style="font-size: 11px;">{{ $log->user->role ?? '-' }}</div>
              </td>
              <td>{{ $log->shop->nama ?? 'Semua / Pusat' }}</td>
              <td><span class="badge badge-dark">{{ $log->action }}</span></td>
              <td>{{ $log->description }}</td>
              <td class="text-muted" style="font-size: 11.5px;">{{ $log->ip_address ?? '-' }}</td>
            </tr>
          @empty
            <tr>
              <td colspan="6" class="text-center text-muted py-4">Belum ada log aktivitas yang sesuai filter.</td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>
  @if($logs->hasPages())
    <div class="card-footer bg-white">
      {{ $logs->links() }}
    </div>
  @endif
</div>
@endsection
