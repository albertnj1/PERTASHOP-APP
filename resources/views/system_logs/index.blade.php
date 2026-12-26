@extends('layouts.master')
@section('title', 'Log Error Sistem')

@section('content')
<div class="container-fluid py-2">
  <div class="p-4 mb-4" style="background: #14261b; color: #ffffff; border-radius: 14px;">
    <div class="d-flex flex-wrap align-items-center justify-content-between" style="gap: 12px;">
      <div>
        <div style="font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.06em; color: #a7f3d0;">
          Super Admin &bull; Diagnostik Server
        </div>
        <h1 class="mb-1 mt-1" style="font-size: 22px; font-weight: 800; color: #ffffff;">Log Error Sistem</h1>
        <p class="mb-0" style="font-size: 13px; color: #cbd5e1;">
          Pantau lokasi file &amp; baris penyebab error secara cepat saat <code>APP_DEBUG=false</code> di server live.
        </p>
      </div>
      <div class="d-flex align-items-center flex-wrap" style="gap: 8px;">
        <a href="{{ route('system-logs.index') }}" class="btn btn-sm btn-light font-weight-bold px-3" style="min-height: 38px; border-radius: 8px; display: inline-flex; align-items: center;">
          <i class="fas fa-sync-alt mr-1"></i> Muat Ulang
        </a>
        <form action="{{ route('system-logs.clear') }}" method="POST" class="d-inline" onsubmit="return confirm('Yakin ingin mengosongkan catatan log error?');">
          @csrf
          <button type="submit" class="btn btn-sm btn-danger font-weight-bold px-3" style="min-height: 38px; border-radius: 8px;">
            <i class="fas fa-trash-alt mr-1"></i> Bersihkan Log
          </button>
        </form>
      </div>
    </div>
  </div>

  @if(session('success'))
    <div class="alert alert-success alert-dismissible fade show" style="border-radius: 10px;">
      <i class="fas fa-check-circle mr-1"></i> {{ session('success') }}
      <button type="button" class="close" data-dismiss="alert"><span>&times;</span></button>
    </div>
  @endif

  <div class="row mb-3">
    <div class="col-md-3 col-6 mb-2">
      <div class="card border-0 shadow-sm h-100" style="border-radius: 12px; border: 1px solid #e2e8f0 !important;">
        <div class="card-body py-2 px-3">
          <div class="small text-muted">Mode Aplikasi</div>
          <div class="font-weight-bold text-dark">{{ strtoupper($appEnv) }}</div>
        </div>
      </div>
    </div>
    <div class="col-md-3 col-6 mb-2">
      <div class="card border-0 shadow-sm h-100" style="border-radius: 12px; border: 1px solid #e2e8f0 !important;">
        <div class="card-body py-2 px-3">
          <div class="small text-muted">APP_DEBUG</div>
          <div class="font-weight-bold {{ $appDebug ? 'text-danger' : 'text-success' }}">
            {{ $appDebug ? 'TRUE (Aktif — Sebaiknya False di Live)' : 'FALSE (Aman)' }}
          </div>
        </div>
      </div>
    </div>
    <div class="col-md-3 col-6 mb-2">
      <div class="card border-0 shadow-sm h-100" style="border-radius: 12px; border: 1px solid #e2e8f0 !important;">
        <div class="card-body py-2 px-3">
          <div class="small text-muted">Versi PHP / Laravel</div>
          <div class="font-weight-bold text-dark">{{ PHP_VERSION }} / {{ app()->version() }}</div>
        </div>
      </div>
    </div>
    <div class="col-md-3 col-6 mb-2">
      <div class="card border-0 shadow-sm h-100" style="border-radius: 12px; border: 1px solid #e2e8f0 !important;">
        <div class="card-body py-2 px-3">
          <div class="small text-muted">Ukuran File Log</div>
          <div class="font-weight-bold text-dark">{{ number_format($fileSize / 1024, 1, ',', '.') }} KB</div>
        </div>
      </div>
    </div>
  </div>

  <div class="card border-0 shadow-sm" style="border-radius: 14px; border: 1px solid #e2e8f0 !important; overflow: hidden;">
    <div class="card-header bg-white py-3" style="border-bottom: 1px solid #e2e8f0;">
      <h2 class="h6 font-weight-bold mb-0 text-dark">
        <i class="fas fa-bug text-danger mr-2"></i>30 Catatan Log Terbaru (Terbaru di Atas)
      </h2>
    </div>

    <div class="card-body p-0">
      @forelse($entries as $idx => $entry)
        @php
          $badgeClass = match($entry['level']) {
              'ERROR', 'CRITICAL', 'EMERGENCY', 'ALERT' => 'badge-danger',
              'WARNING' => 'badge-warning text-dark',
              default => 'badge-secondary',
          };
        @endphp
        <div class="p-3 border-bottom">
          <div class="d-flex flex-wrap align-items-center justify-content-between mb-1" style="gap: 8px;">
            <div class="d-flex align-items-center flex-wrap" style="gap: 8px;">
              <span class="badge {{ $badgeClass }} px-2 py-1" style="font-size: 11px;">{{ $entry['level'] }}</span>
              <span class="small font-weight-bold text-muted"><i class="far fa-clock mr-1"></i>{{ $entry['timestamp'] }}</span>
              @if($entry['location'])
                <span class="badge badge-light border text-primary px-2 py-1" style="font-size: 11px; font-family: monospace;">
                  <i class="fas fa-file-code mr-1"></i>{{ $entry['location'] }}
                </span>
              @endif
            </div>
            @if(!empty($entry['trace']))
              <button type="button" class="btn btn-xs btn-outline-secondary" onclick="$('#trace-{{ $idx }}').toggleClass('d-none');">
                <i class="fas fa-code mr-1"></i> Detail Trace
              </button>
            @endif
          </div>

          <div class="font-weight-bold text-dark" style="font-size: 13px; word-break: break-word;">
            {{ $entry['headline'] }}
          </div>

          @if(!empty($entry['trace']))
            <pre id="trace-{{ $idx }}" class="d-none mt-2 p-2 rounded mb-0" style="background: #0f172a; color: #e2e8f0; font-size: 11px; max-height: 240px; overflow: auto; white-space: pre-wrap;">{{ $entry['trace'] }}</pre>
          @endif
        </div>
      @empty
        <div class="text-center py-5 text-muted">
          <i class="fas fa-check-circle fa-2x text-success mb-2 d-block"></i>
          <strong>Tidak ada error tercatat di <code>laravel.log</code>.</strong>
        </div>
      @endforelse
    </div>
  </div>
</div>
@endsection
