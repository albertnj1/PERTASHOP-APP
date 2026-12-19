@extends('layouts.master')
@section('title', 'ARSIP BACKDATE - Template Grid & Arsip Laporan Pertashop')

@section('content')
@php
  $isInvestor = Auth::user()->role === 'investor';
  $requestedTab = request('tab');
  $defaultTab = ($isInvestor || $requestedTab === 'archive') ? 'archive' : 'grid';
@endphp

<style>
  .bd-nav-tabs {
    display: inline-flex;
    background: #e2e8f0;
    padding: 4px;
    border-radius: 10px;
    gap: 4px;
  }
  .bd-nav-tab {
    border: none;
    background: transparent;
    color: #334155;
    font-size: 13px;
    font-weight: 700;
    min-height: 44px;
    padding: 8px 16px;
    border-radius: 7px;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    gap: 6px;
    transition: background-color 150ms ease, color 150ms ease;
  }
  .bd-nav-tab.active {
    background: #14261b;
    color: #ffffff;
    box-shadow: 0 1px 2px rgba(15, 23, 42, 0.15);
  }
  .bd-nav-tab:focus-visible {
    outline: 2px solid #047857;
    outline-offset: 2px;
  }
  .bd-archive-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 12.5px;
    font-variant-numeric: tabular-nums;
  }
  .bd-archive-table thead th {
    background: #14261b;
    color: #ffffff;
    font-weight: 700;
    font-size: 11.5px;
    padding: 9px 10px;
    white-space: nowrap;
    border: 1px solid #1e3a28;
  }
  .bd-archive-table td {
    padding: 8px 10px;
    border: 1px solid #e2e8f0;
    vertical-align: middle;
  }
  .bd-archive-table tbody tr:nth-child(even) {
    background: #f8faf8;
  }
  .bd-archive-table tbody tr:hover {
    background: #ecfdf5;
  }
  .bd-src-badge {
    display: inline-block;
    font-size: 10.5px;
    font-weight: 700;
    padding: 2px 7px;
    border-radius: 5px;
  }
  .bd-src-grid {
    background: #dcfce7;
    color: #065f46;
  }
  .bd-src-excel {
    background: #e0f2fe;
    color: #075985;
  }
</style>

<div class="container-fluid py-3">

  {{-- Header Halaman & 2-Tab Navigation --}}
  <div class="d-flex flex-wrap align-items-center justify-content-between mb-3" style="gap: 12px;">
    <div>
      <h1 class="page-title mb-1" style="font-size: 22px; font-weight: 800; color: #14261b;">ARSIP BACKDATE PERTASHOP</h1>
      <p class="mb-0" style="font-size: 13px; color: #334155;">Input Data Wajib (Komputasi 5 Sheet Excel Otomatis) &amp; Daftar Arsip Laporan Backdate</p>
    </div>

    <div class="bd-nav-tabs" role="tablist" aria-label="Mode Arsip Backdate">
      @if(!$isInvestor)
        <button type="button" id="bd-tab-btn-grid" class="bd-nav-tab {{ $defaultTab === 'grid' ? 'active' : '' }}" role="tab" aria-selected="{{ $defaultTab === 'grid' ? 'true' : 'false' }}" onclick="switchBackdateTab('grid')">
          <i class="fas fa-table" aria-hidden="true"></i> Buat / Edit Backdate
        </button>
      @endif
      <button type="button" id="bd-tab-btn-archive" class="bd-nav-tab {{ $defaultTab === 'archive' ? 'active' : '' }}" role="tab" aria-selected="{{ $defaultTab === 'archive' ? 'true' : 'false' }}" onclick="switchBackdateTab('archive')">
        <i class="fas fa-archive" aria-hidden="true"></i> Daftar Arsip
        <span class="badge badge-light ml-1" style="color: #14261b; font-size: 11px;">{{ $totalActiveFilesCount }}</span>
      </button>
    </div>
  </div>

  {{-- Alert Notifikasi --}}
  @if(session('success'))
    <div class="alert alert-success alert-dismissible fade show mb-3" role="alert" style="border-radius: 8px;">
      {{ session('success') }}
      <button type="button" class="close" data-dismiss="alert"><span>&times;</span></button>
    </div>
  @endif

  @if(session('error'))
    <div class="alert alert-danger alert-dismissible fade show mb-3" role="alert" style="border-radius: 8px;">
      {{ session('error') }}
      <button type="button" class="close" data-dismiss="alert"><span>&times;</span></button>
    </div>
  @endif

  @if ($errors->any())
    <div class="alert alert-danger alert-dismissible fade show mb-3" role="alert" style="border-radius: 8px;">
      <ul class="mb-0 pl-3">
        @foreach ($errors->all() as $error)
          <li>{{ $error }}</li>
        @endforeach
      </ul>
      <button type="button" class="close" data-dismiss="alert"><span>&times;</span></button>
    </div>
  @endif

  {{-- TAB 1: INPUT GRID TEMPLATE (MIRIP EXCEL) --}}
  @if(!$isInvestor)
    <div id="bd-tab-panel-grid" style="{{ $defaultTab === 'grid' ? '' : 'display:none;' }}">
      @include('backdate_excel.partials.grid_template', ['shops' => $shops])
    </div>
  @endif

  {{-- TAB 2: DAFTAR ARSIP BACKDATE --}}
  <div id="bd-tab-panel-archive" style="{{ $defaultTab === 'archive' ? '' : 'display:none;' }}">

    <div class="panel mb-3" style="background: #ffffff; border: 1px solid #cbd5e1; border-radius: 10px; padding: 16px; box-shadow: 0 1px 3px rgba(0,0,0,0.04);">
      {{-- Toolbar Filter & Aksi --}}
      <div class="d-flex flex-wrap align-items-end justify-content-between mb-3" style="gap: 10px;">
        <div class="d-flex flex-wrap align-items-end" style="gap: 10px;">
          <div>
            <label for="archive-filter-shop" class="mb-1 d-block" style="font-size: 11px; font-weight: 700; color: #475569; text-transform: uppercase;">Pertashop</label>
            <select id="archive-filter-shop" class="form-control form-control-sm" onchange="filterArchiveTable()" style="min-width: 190px; border-radius: 6px;">
              <option value="">Semua Pertashop ({{ $shops->count() }})</option>
              @foreach($shops as $s)
                <option value="{{ $s->id }}">{{ $s->nama }} ({{ $s->kode }})</option>
              @endforeach
            </select>
          </div>

          <div>
            <label for="archive-filter-year" class="mb-1 d-block" style="font-size: 11px; font-weight: 700; color: #475569; text-transform: uppercase;">Tahun</label>
            <select id="archive-filter-year" class="form-control form-control-sm" onchange="filterArchiveTable()" style="min-width: 115px; border-radius: 6px;">
              <option value="">Semua Tahun</option>
              @foreach($availableYears as $yr)
                <option value="{{ $yr }}">{{ $yr }}</option>
              @endforeach
            </select>
          </div>

          <div>
            <label for="archive-filter-search" class="mb-1 d-block" style="font-size: 11px; font-weight: 700; color: #475569; text-transform: uppercase;">Cari</label>
            <input type="text" id="archive-filter-search" class="form-control form-control-sm" placeholder="Cari periode / nama file..." oninput="filterArchiveTable()" style="min-width: 210px; border-radius: 6px;">
          </div>
        </div>

        @if(!$isInvestor)
          <div class="d-flex flex-wrap align-items-center" style="gap: 8px;">
            <button type="button" class="btn btn-outline-secondary btn-sm" data-toggle="modal" data-target="#trashModal" style="border-radius: 6px; font-weight: 600; font-size: 12.5px;">
              <i class="fas fa-trash-alt text-danger mr-1"></i> Tempat Sampah
              @if($trashedCount > 0)
                <span class="badge badge-danger ml-1">{{ $trashedCount }}</span>
              @endif
            </button>

            @if($totalActiveFilesCount > 0)
              <button type="button" onclick="confirmDeleteAllMasterFiles()" class="btn btn-outline-danger btn-sm" style="border-radius: 6px; font-weight: 600; font-size: 12.5px;">
                <i class="fas fa-trash mr-1"></i> Hapus Semua
              </button>
              <form id="delete-all-master-form" action="{{ route('backdate-excel-files.delete-all') }}" method="POST" style="display: none;">
                @csrf
                @method('DELETE')
              </form>
            @endif
          </div>
        @endif
      </div>

      {{-- Tabel Daftar Arsip Terpadu --}}
      @if($allArchiveFiles->count() > 0)
        <div class="table-responsive">
          <table class="bd-archive-table" id="bd-archive-master-table">
            <thead>
              <tr>
                <th class="text-center" style="width: 40px;">No</th>
                <th>Pertashop</th>
                <th style="width: 125px;">Periode</th>
                <th style="width: 110px;">Sumber</th>
                <th class="text-right">Penjualan (ℓ)</th>
                <th class="text-right">Laba Kotor</th>
                <th class="text-right">Laba Bersih</th>
                <th class="text-right">Modal Akhir</th>
                <th class="text-center" style="width: 245px;">Aksi</th>
              </tr>
            </thead>
            <tbody>
              @foreach($allArchiveFiles as $idx => $file)
                @php
                  $res = $file->processing_result ?? [];
                  $sum = $res['summary'] ?? [];
                  $mk = $res['modal_kerja'] ?? [];
                  $isGridSource = ($file->file_path === 'grid_template') || (($res['source_type'] ?? '') === 'grid_template');
                  $yearStr = substr((string) $file->bulan_tahun, 0, 4);
                  $penjLiter = floatval($sum['total_penjualan_liter'] ?? $sum['total_liter_terjual'] ?? 0);
                  $labaKotor = floatval($sum['total_laba_kotor_rp'] ?? 0);
                  $labaBersih = floatval($sum['laba_operasional_bersih_rp'] ?? 0);
                  $modalAkhir = floatval($mk['saldo_akhir_modal_rp'] ?? 0);
                  $searchText = strtolower(($file->shop->nama ?? '') . ' ' . ($file->shop->kode ?? '') . ' ' . $file->formatted_period . ' ' . $file->bulan_tahun . ' ' . $file->original_filename . ' ' . ($file->keterangan ?? ''));
                @endphp
                <tr class="bd-archive-row"
                    data-shop="{{ $file->shop_id }}"
                    data-year="{{ $yearStr }}"
                    data-search="{{ $searchText }}">
                  <td class="text-center">{{ $idx + 1 }}</td>
                  <td>
                    <div class="font-weight-bold" style="color: #0f172a;">{{ $file->shop->nama ?? '-' }}</div>
                    <div style="font-size: 11px; color: #64748b;">{{ $file->shop->kode ?? '-' }} &bull; {{ \Illuminate\Support\Str::limit($file->original_filename, 38) }}</div>
                  </td>
                  <td class="font-weight-bold text-nowrap" style="color: #14261b;">{{ $file->formatted_period }}</td>
                  <td>
                    @if($isGridSource)
                      <span class="bd-src-badge bd-src-grid">Grid Template</span>
                    @else
                      <span class="bd-src-badge bd-src-excel">Upload Excel</span>
                    @endif
                  </td>
                  <td class="text-right font-weight-bold">{{ number_format($penjLiter, 2, ',', '.') }}</td>
                  <td class="text-right">Rp {{ number_format($labaKotor, 0, ',', '.') }}</td>
                  <td class="text-right font-weight-bold" style="color: {{ $labaBersih < 0 ? '#b91c1c' : '#047857' }};">
                    Rp {{ number_format($labaBersih, 0, ',', '.') }}
                  </td>
                  <td class="text-right">
                    {{ $modalAkhir > 0 ? 'Rp ' . number_format($modalAkhir, 0, ',', '.') : '-' }}
                  </td>
                  <td class="text-center text-nowrap">
                    <a href="{{ route('backdate-excel-files.show', $file->id) }}" class="btn btn-sm btn-info" style="font-size: 11px; font-weight: 600; border-radius: 4px; padding: 3px 8px;" title="Buka Detail Laporan">
                      Buka
                    </a>
                    @if(!$isInvestor && preg_match('/^\d{4}-\d{2}$/', (string) $file->bulan_tahun))
                      <button type="button" onclick="openArchiveInGrid({{ $file->shop_id }}, '{{ $file->bulan_tahun }}', {{ $file->id }})" class="btn btn-sm btn-warning" style="font-size: 11px; font-weight: 600; border-radius: 4px; padding: 3px 8px;" title="Edit Data Wajib di Grid">
                        <i class="fas fa-edit" aria-hidden="true"></i> Grid
                      </button>
                    @endif
                    <a href="{{ route('backdate-excel-files.download-pdf', $file->id) }}" class="btn btn-sm btn-danger" style="font-size: 11px; font-weight: 600; border-radius: 4px; padding: 3px 8px;" title="Unduh PDF Backdate">
                      PDF
                    </a>
                    <a href="{{ route('backdate-excel-files.download', $file->id) }}" class="btn btn-sm btn-success" style="font-size: 11px; font-weight: 600; border-radius: 4px; padding: 3px 8px;" title="Unduh Excel">
                      Excel
                    </a>
                    @if(!$isInvestor)
                      <form id="delete-form-{{ $file->id }}" action="{{ route('backdate-excel-files.destroy', $file->id) }}" method="POST" class="d-inline">
                        @csrf
                        @method('DELETE')
                        <button type="button" onclick="confirmDeleteBackdateFile(event, '{{ $file->id }}', '{{ addslashes($file->original_filename) }}')" class="btn btn-sm btn-outline-danger" style="font-size: 11px; font-weight: 600; border-radius: 4px; padding: 3px 7px;" aria-label="Hapus berkas {{ $file->original_filename }}" title="Hapus Berkas">
                          <i class="fas fa-trash" aria-hidden="true"></i>
                        </button>
                      </form>
                    @endif
                  </td>
                </tr>
              @endforeach
            </tbody>
          </table>
        </div>
        <div id="bd-archive-empty-filter" class="text-center py-4 text-muted" style="display:none; font-size: 13px;">
          Tidak ada arsip yang cocok dengan filter Pertashop / Tahun / pencarian.
        </div>
      @else
        <div class="text-center py-5" style="background: #f8fafc; border: 1px dashed #cbd5e1; border-radius: 8px; color: #64748b;">
          <div class="font-weight-bold mb-1" style="color: #334155;">Belum ada arsip backdate tersimpan.</div>
          <div style="font-size: 12.5px;">Gunakan tab <strong>Input Grid Template</strong> untuk menyalin data Excel atau mengunggah template standar.</div>
        </div>
      @endif
    </div>

    {{-- UPLOAD EXCEL LEGACY (COLLAPSIBLE — tetap tersedia jika dibutuhkan) --}}
    @if(!$isInvestor)
      <details class="mb-3">
        <summary style="cursor:pointer; font-size:12.5px; color:#475569; font-weight:600; padding:8px 12px; background:#f8fafc; border:1px solid #e2e8f0; border-radius:8px;">
          <i class="fas fa-cloud-upload-alt mr-1 text-success"></i> Upload File Excel Mentah Lama (Mode Legacy Multi-File &amp; Tunggal)
        </summary>
        <div class="mt-2">
          <div class="panel mb-3" style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 10px; padding: 18px;">
            <div class="d-flex align-items-center justify-content-between mb-2">
              <div>
                <h6 class="font-weight-bold mb-0" style="color: #0f172a;">Upload Multi-File Excel Lama (v2 Engine)</h6>
                <small class="text-muted">Upload hingga 120 file Excel lama dalam antrean (diproses 1 per 1).</small>
              </div>
              <span class="badge badge-secondary">LEGACY</span>
            </div>

            <div id="v2-upload-area" style="border: 2px dashed #94a3b8; border-radius: 10px; padding: 20px; text-align: center; background: #f8fafc; cursor: pointer;" onclick="document.getElementById('v2-files-input').click()">
              <div style="font-size: 26px; color: #475569; margin-bottom: 6px;"><i class="fas fa-folder-open" aria-hidden="true"></i></div>
              <div style="font-size: 13px; font-weight: 600; color: #334155;">Klik di sini atau drag &amp; drop file Excel (.xlsx / .xls)</div>
              <input type="file" id="v2-files-input" name="files[]" multiple accept=".xlsx,.xls" style="display:none;" onchange="onFilesSelected(this)">
            </div>

            <div id="v2-file-list" class="mt-3" style="display:none;">
              <div class="d-flex align-items-center justify-content-between mb-2">
                <small class="font-weight-bold" style="color: #334155;">File Terpilih: <span id="v2-file-count" class="badge badge-primary">0</span></small>
                <button type="button" onclick="clearFileSelection()" class="btn btn-sm btn-outline-secondary" style="font-size:11px;">Hapus Semua</button>
              </div>
              <div id="v2-file-items" style="max-height: 140px; overflow-y: auto;"></div>
              <button type="button" onclick="startMultiUpload()" id="v2-upload-btn" class="btn btn-success btn-block mt-2" style="font-weight: 700; border-radius: 8px; font-size: 13px;">
                Proses &amp; Upload Semua File
              </button>
            </div>
          </div>

          <div id="v2-results-container" style="display:none;" class="mb-3">
            <div class="d-flex align-items-center justify-content-between mb-2">
              <h6 class="font-weight-bold mb-0">Hasil Pemrosesan</h6>
              <button type="button" onclick="hideResults()" class="btn btn-sm btn-outline-secondary">Tutup</button>
            </div>
            <div id="v2-results-list"></div>
            <div id="v2-errors-list" style="display:none;" class="mt-2"></div>
          </div>

          <div class="panel" style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 10px; padding: 16px;">
            <h6 class="font-weight-bold mb-2" style="color: #475569;">Upload File Excel Tunggal</h6>
            <form action="{{ route('backdate-excel-files.store') }}" method="POST" enctype="multipart/form-data">
              @csrf
              <div class="row align-items-end">
                <div class="col-md-3 mb-2">
                  <label for="shop_id" class="form-label" style="font-weight: 600; font-size: 12px;">Target Pertashop</label>
                  <select name="shop_id" id="shop_id" class="form-control form-control-sm" required>
                    <option value="">-- Pilih Pertashop --</option>
                    <option value="auto_multi">Otomatis Semua Pertashop (Multi-Sheet)</option>
                    @foreach($shops as $shop)
                      <option value="{{ $shop->id }}">{{ $shop->nama }} ({{ $shop->kode }})</option>
                    @endforeach
                  </select>
                </div>
                <div class="col-md-3 mb-2">
                  <label for="bulan_tahun" class="form-label" style="font-weight: 600; font-size: 12px;">Periode (Opsional)</label>
                  <input type="month" name="bulan_tahun" id="bulan_tahun" class="form-control form-control-sm">
                </div>
                <div class="col-md-4 mb-2">
                  <label class="form-label" style="font-weight: 600; font-size: 12px;">File Excel (.xlsx / .xls)</label>
                  <input type="file" name="file_excel" class="form-control-file form-control-sm" accept=".xlsx,.xls" required>
                </div>
                <div class="col-md-2 mb-2">
                  <button type="submit" class="btn btn-success btn-sm w-100 font-weight-bold">Upload</button>
                </div>
              </div>
            </form>
          </div>
        </div>
      </details>

      {{-- Loading overlay untuk legacy multi-upload --}}
      <div id="v2-loading-overlay" style="display:none; position:fixed; top:0; left:0; right:0; bottom:0; background:rgba(15,23,42,0.92); z-index:99999; justify-content:center; align-items:center;">
        <div style="background:#fff; border-radius:16px; padding:36px 44px; text-align:center; max-width:460px; width:90%;">
          <div class="spinner-grow text-success mb-3" style="width:2.8rem; height:2.8rem;" role="status"></div>
          <h5 style="font-weight:800; color:#0f172a;" id="v2-loading-title">Memproses File Excel...</h5>
          <p style="color:#64748b; font-size:13px;" id="v2-loading-subtitle">Sistem sedang membaca dan menganalisa data Anda</p>
          <div style="background:#f1f5f9; border-radius:8px; padding:10px; margin-bottom:12px;">
            <div style="background:#e2e8f0; border-radius:6px; height:8px; overflow:hidden;">
              <div id="v2-progress-bar" style="background:#047857; height:100%; width:0%; border-radius:6px; transition: width 0.5s ease;"></div>
            </div>
            <div id="v2-loading-step" style="font-size:12px; color:#475569; margin-top:6px; font-weight:600;">Mempersiapkan upload...</div>
          </div>
        </div>
      </div>
    @endif

  </div>
</div>

<script>
function switchBackdateTab(tab) {
  const panelGrid = document.getElementById('bd-tab-panel-grid');
  const panelArchive = document.getElementById('bd-tab-panel-archive');
  const btnGrid = document.getElementById('bd-tab-btn-grid');
  const btnArchive = document.getElementById('bd-tab-btn-archive');

  if (tab === 'grid' && panelGrid) {
    panelGrid.style.display = '';
    if (panelArchive) panelArchive.style.display = 'none';
    if (btnGrid) { btnGrid.classList.add('active'); btnGrid.setAttribute('aria-selected', 'true'); }
    if (btnArchive) { btnArchive.classList.remove('active'); btnArchive.setAttribute('aria-selected', 'false'); }
  } else {
    if (panelGrid) panelGrid.style.display = 'none';
    if (panelArchive) panelArchive.style.display = '';
    if (btnGrid) { btnGrid.classList.remove('active'); btnGrid.setAttribute('aria-selected', 'false'); }
    if (btnArchive) { btnArchive.classList.add('active'); btnArchive.setAttribute('aria-selected', 'true'); }
  }
}

function filterArchiveTable() {
  const shopVal = (document.getElementById('archive-filter-shop') || {}).value || '';
  const yearVal = (document.getElementById('archive-filter-year') || {}).value || '';
  const searchVal = ((document.getElementById('archive-filter-search') || {}).value || '').trim().toLowerCase();
  const rows = document.querySelectorAll('#bd-archive-master-table tbody tr.bd-archive-row');
  let visible = 0;
  rows.forEach((tr) => {
    const okShop = !shopVal || tr.dataset.shop === shopVal;
    const okYear = !yearVal || tr.dataset.year === yearVal;
    const okSearch = !searchVal || (tr.dataset.search || '').includes(searchVal);
    if (okShop && okYear && okSearch) {
      tr.style.display = '';
      visible++;
      tr.children[0].textContent = visible;
    } else {
      tr.style.display = 'none';
    }
  });
  const emptyEl = document.getElementById('bd-archive-empty-filter');
  if (emptyEl) emptyEl.style.display = visible === 0 ? '' : 'none';
}

function openArchiveInGrid(shopId, bulanTahun, fileId) {
  switchBackdateTab('grid');
  if (typeof window.bdGridLoadArchive === 'function') {
    window.bdGridLoadArchive(shopId, bulanTahun, fileId);
  }
}

document.addEventListener('DOMContentLoaded', function() {
  const params = new URLSearchParams(window.location.search);
  const editFileId = params.get('edit_file_id');
  const shopId = params.get('shop_id');
  const bulanTahun = params.get('bulan_tahun');
  if (editFileId && shopId && bulanTahun && typeof window.bdGridLoadArchive === 'function') {
    switchBackdateTab('grid');
    window.bdGridLoadArchive(parseInt(shopId, 10), bulanTahun, parseInt(editFileId, 10));
  }
});
</script>

{{-- MODAL TEMPAT SAMPAH (TRASH BIN) --}}
<div class="modal fade" id="trashModal" tabindex="-1" role="dialog" aria-labelledby="trashModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable" role="document">
    <div class="modal-content" style="border-radius: 12px; border: none; box-shadow: 0 10px 25px rgba(0,0,0,0.15);">
      
      {{-- Modal Header --}}
      <div class="modal-header bg-light py-3" style="border-bottom: 1px solid #e2e8f0; border-top-left-radius: 12px; border-top-right-radius: 12px;">
        <div class="d-flex align-items-center">
          <div class="rounded-circle bg-danger text-white d-flex align-items-center justify-content-center mr-3" style="width: 38px; height: 38px; font-size: 16px;">
            <i class="fas fa-trash-alt"></i>
          </div>
          <div>
            <h5 class="modal-title font-weight-bold mb-0" id="trashModalLabel" style="font-size: 18px; color: #0f172a;">
              Tempat Sampah Berkas Excel
            </h5>
            <small class="text-muted">Berkas yang dihapus sementara tersimpan di sini dan dapat dipulihkan atau dihapus permanen.</small>
          </div>
        </div>
        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
          <span aria-hidden="true">&times;</span>
        </button>
      </div>

      {{-- Modal Body --}}
      <div class="modal-body p-3">
        @if($trashedFiles->count() > 0)
          
          {{-- Action Toolbar inside Trash Modal --}}
          <div class="d-flex align-items-center justify-content-between mb-3 p-3 bg-light rounded" style="border: 1px dashed #cbd5e1;">
            <span class="text-dark font-weight-bold" style="font-size: 13px;">
              Total Berkas Terhapus: <span class="badge badge-danger ml-1" style="font-size: 12px; padding: 4px 8px;">{{ $trashedFiles->count() }} Berkas</span>
            </span>
            <div class="d-flex" style="gap: 8px;">
              {{-- Restore All --}}
              <form id="restore-all-form" action="{{ route('backdate-excel-files.restore-all') }}" method="POST" class="d-inline">
                @csrf
                <button type="button" onclick="confirmRestoreAll()" class="btn btn-sm btn-success font-weight-bold" style="border-radius: 6px; padding: 6px 12px;">
                  <i class="fas fa-undo mr-1"></i> Pulihkan Semua
                </button>
              </form>

              {{-- Empty Trash (Hapus Semua Permanen) --}}
              <button type="button" onclick="confirmEmptyTrash()" class="btn btn-sm btn-danger font-weight-bold" style="border-radius: 6px; padding: 6px 12px;">
                <i class="fas fa-dumpster-fire mr-1"></i> Kosongkan Tempat Sampah (Hapus Semua Permanen)
              </button>
              <form id="empty-trash-form" action="{{ route('backdate-excel-files.empty-trash') }}" method="POST" style="display: none;">
                @csrf
                @method('DELETE')
              </form>
            </div>
          </div>

          {{-- Table of Trashed Files --}}
          <div class="table-responsive">
            <table class="table table-bordered table-hover mb-0" style="font-size: 13px;">
              <thead style="background: #f1f5f9; color: #475569;">
                <tr>
                  <th style="width: 40px;" class="text-center">No</th>
                  <th style="width: 160px;">Pertashop</th>
                  <th style="width: 120px;">Periode</th>
                  <th>Nama File Excel</th>
                  <th style="width: 100px;">Ukuran</th>
                  <th style="width: 150px;">Tanggal Dihapus</th>
                  <th style="width: 200px;" class="text-center">Aksi</th>
                </tr>
              </thead>
              <tbody>
                @foreach($trashedFiles as $tIdx => $tFile)
                  <tr>
                    <td class="text-center align-middle">{{ $tIdx + 1 }}</td>
                    <td class="align-middle font-weight-bold" style="color: #0f172a;">
                      {{ $tFile->shop->nama ?? '-' }}
                    </td>
                    <td class="align-middle font-weight-bold" style="color: #334155;">
                      {{ $tFile->formatted_period }}
                    </td>
                    <td class="align-middle">
                      <span class="text-secondary" style="font-weight: 600;">{{ $tFile->original_filename }}</span>
                    </td>
                    <td class="align-middle text-muted">{{ $tFile->formatted_file_size }}</td>
                    <td class="align-middle text-danger">
                      <small><i class="far fa-clock mr-1"></i>{{ $tFile->deleted_at ? $tFile->deleted_at->format('d M Y H:i') : '-' }}</small>
                    </td>
                    <td class="text-center align-middle">
                      <div class="btn-group" role="group">
                        {{-- Restore button --}}
                        <form action="{{ route('backdate-excel-files.restore', $tFile->id) }}" method="POST" class="d-inline">
                          @csrf
                          <button type="submit" class="btn btn-sm btn-success mr-1" style="font-size: 12px; font-weight: 600; border-radius: 4px;" title="Pulihkan Berkas">
                            <i class="fas fa-undo"></i> Pulihkan
                          </button>
                        </form>

                        {{-- Permanent Delete button --}}
                        <form id="force-delete-form-{{ $tFile->id }}" action="{{ route('backdate-excel-files.force-delete', $tFile->id) }}" method="POST" class="d-inline">
                          @csrf
                          @method('DELETE')
                          <button type="button" onclick="confirmForceDeleteFile('{{ $tFile->id }}', '{{ addslashes($tFile->original_filename) }}')" class="btn btn-sm btn-outline-danger" style="font-size: 12px; font-weight: 600; border-radius: 4px;" title="Hapus Permanen">
                            <i class="fas fa-times"></i> Hapus Permanen
                          </button>
                        </form>
                      </div>
                    </td>
                  </tr>
                @endforeach
              </tbody>
            </table>
          </div>
        @else
          <div class="text-center py-5" style="color: #94a3b8;">
            <i class="fas fa-trash-restore fa-3x mb-3 text-muted" style="opacity: 0.4;"></i>
            <h6 class="font-weight-bold" style="color: #475569;">Tempat Sampah Kosong</h6>
            <p class="small text-muted mb-0">Tidak ada berkas Excel yang saat ini berada di tempat sampah.</p>
          </div>
        @endif
      </div>

      {{-- Modal Footer --}}
      <div class="modal-footer bg-light py-2" style="border-bottom-left-radius: 12px; border-bottom-right-radius: 12px;">
        <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal" style="border-radius: 6px; font-weight: 600;">
          Tutup
        </button>
      </div>

    </div>
  </div>
</div>

<script>
// ═══════════════════════════════════════════════════════════════════════
//  BACKDATE V2 JAVASCRIPT ENGINE (Multi-File Drag & Drop, AJAX, Overlay)
// ═══════════════════════════════════════════════════════════════════════
let selectedFiles = [];

// Drag & Drop event handlers
const uploadArea = document.getElementById('v2-upload-area');
if (uploadArea) {
  ['dragenter', 'dragover'].forEach(eventName => {
    uploadArea.addEventListener(eventName, (e) => {
      e.preventDefault();
      e.stopPropagation();
      uploadArea.style.borderColor = '#16a34a';
      uploadArea.style.background = '#f0fdf4';
    }, false);
  });

  ['dragleave', 'drop'].forEach(eventName => {
    uploadArea.addEventListener(eventName, (e) => {
      e.preventDefault();
      e.stopPropagation();
      uploadArea.style.borderColor = '#94a3b8';
      uploadArea.style.background = '#f8fafc';
    }, false);
  });

  uploadArea.addEventListener('drop', (e) => {
    const dt = e.dataTransfer;
    const files = dt.files;
    handleFilesList(files);
  }, false);
}

function onFilesSelected(input) {
  if (input.files && input.files.length > 0) {
    handleFilesList(input.files);
  }
}

function handleFilesList(files) {
  const validExts = ['.xlsx', '.xls'];
  const newFiles = Array.from(files).filter(f => {
    const ext = '.' + f.name.split('.').pop().toLowerCase();
    return validExts.includes(ext);
  });

  if (newFiles.length === 0) {
    alert('Hanya file format .xlsx atau .xls yang diperbolehkan.');
    return;
  }

  // Gabungkan ke array selectedFiles (max 120 file per antrean)
  const maxQueueFiles = 120;
  for (let f of newFiles) {
    if (selectedFiles.length >= maxQueueFiles) {
      alert('Maksimal 120 file dalam satu kali antrean upload.');
      break;
    }
    // Cek duplikasi nama
    if (!selectedFiles.some(existing => existing.name === f.name && existing.size === f.size)) {
      selectedFiles.push(f);
    }
  }

  renderFileList();
}

function renderFileList() {
  const fileListContainer = document.getElementById('v2-file-list');
  const fileItemsContainer = document.getElementById('v2-file-items');
  const countBadge = document.getElementById('v2-file-count');

  if (selectedFiles.length === 0) {
    fileListContainer.style.display = 'none';
    return;
  }

  fileListContainer.style.display = 'block';
  countBadge.textContent = `${selectedFiles.length} / 120 File`;

  let html = '';
  selectedFiles.forEach((file, idx) => {
    const sizeKB = (file.size / 1024).toFixed(1);
    const sizeMB = (file.size / (1024 * 1024)).toFixed(2);
    const displaySize = file.size > 1048576 ? `${sizeMB} MB` : `${sizeKB} KB`;

    html += `
      <div class="d-flex align-items-center justify-content-between p-2 mb-1 rounded" style="background:#ffffff; border:1px solid #e2e8f0; font-size:12px;">
        <div class="d-flex align-items-center" style="gap:8px; overflow:hidden;">
          <span style="font-size:15px; color:#047857;"><i class="fas fa-file-excel" aria-hidden="true"></i></span>
          <span style="font-weight:600; color:#0f172a; text-overflow:ellipsis; overflow:hidden; white-space:nowrap; max-width:280px;">${file.name}</span>
          <span class="text-muted" style="font-size:11px;">(${displaySize})</span>
        </div>
        <button type="button" onclick="removeFile(${idx})" class="btn btn-sm btn-link text-danger p-0" style="font-size:13px;" title="Hapus file ini">
          <i class="fas fa-times"></i>
        </button>
      </div>
    `;
  });

  fileItemsContainer.innerHTML = html;
}

function removeFile(idx) {
  selectedFiles.splice(idx, 1);
  renderFileList();
}

function clearFileSelection() {
  selectedFiles = [];
  document.getElementById('v2-files-input').value = '';
  renderFileList();
}

function hideResults() {
  document.getElementById('v2-results-container').style.display = 'none';
}

async function startMultiUpload() {
  if (selectedFiles.length === 0) {
    alert('Silakan pilih minimal 1 file Excel terlebih dahulu.');
    return;
  }

  const overlay = document.getElementById('v2-loading-overlay');
  const progressBar = document.getElementById('v2-progress-bar');
  const stepText = document.getElementById('v2-loading-step');

  const totalFiles = selectedFiles.length;
  const affectedShopIds = new Set();
  const aggregatedOutlets = [];
  const aggregatedErrors = [];

  overlay.style.display = 'flex';
  progressBar.style.width = '5%';

  for (let idx = 0; idx < totalFiles; idx++) {
    const file = selectedFiles[idx];
    const pct = Math.max(8, Math.round((idx / totalFiles) * 90));
    progressBar.style.width = pct + '%';
    stepText.textContent = `Memproses file ${idx + 1} dari ${totalFiles}: ${file.name}`;

    const formData = new FormData();
    formData.append('files[]', file);
    formData.append('skip_recalculate', '1');

    try {
      const response = await fetch("{{ route('backdate-excel-files.upload-multi') }}", {
        method: 'POST',
        headers: {
          'X-CSRF-TOKEN': '{{ csrf_token() }}',
          'Accept': 'application/json'
        },
        body: formData
      });

      const data = await response.json();
      if (!response.ok || !data.success) {
        if (Array.isArray(data && data.errors) && data.errors.length > 0) {
          data.errors.forEach(e => aggregatedErrors.push(e));
        } else {
          aggregatedErrors.push({
            file: file.name,
            error: (data && data.message) ? data.message : `HTTP ${response.status}`
          });
        }
      } else {
        if (Array.isArray(data.outlets)) {
          data.outlets.forEach(o => aggregatedOutlets.push(o));
        }
        if (Array.isArray(data.affected_shop_ids)) {
          data.affected_shop_ids.forEach(id => affectedShopIds.add(id));
        }
        if (Array.isArray(data.errors)) {
          data.errors.forEach(e => aggregatedErrors.push(e));
        }
      }
    } catch (err) {
      aggregatedErrors.push({
        file: file.name,
        error: 'Koneksi gagal / timeout: ' + err.message
      });
    }
  }

  if (affectedShopIds.size > 0) {
    progressBar.style.width = '94%';
    stepText.textContent = `Menyelesaikan arsip backdate untuk ${affectedShopIds.size} Pertashop...`;
    try {
      await fetch("{{ route('backdate-excel-files.recalculate-balances') }}", {
        method: 'POST',
        headers: {
          'X-CSRF-TOKEN': '{{ csrf_token() }}',
          'Content-Type': 'application/json',
          'Accept': 'application/json'
        },
        body: JSON.stringify({ shop_ids: Array.from(affectedShopIds) })
      });
    } catch (err) {
      aggregatedErrors.push({
        file: 'Finalisasi Arsip Backdate',
        error: 'Gagal menyelesaikan antrean: ' + err.message
      });
    }
  }

  progressBar.style.width = '100%';
  stepText.textContent = 'Selesai! Menyusun hasil laporan...';

  const summaryMessage = `${aggregatedOutlets.length} Pertashop diproses dari ${totalFiles} file (${aggregatedErrors.length} kendala).`;

  setTimeout(() => {
    overlay.style.display = 'none';
    displayProcessingResults({
      message: summaryMessage,
      outlets: aggregatedOutlets,
      errors: aggregatedErrors
    });

    if (aggregatedErrors.length === 0 && aggregatedOutlets.length > 0) {
      if (typeof Swal !== 'undefined') {
        Swal.fire({
          title: 'Berhasil Diproses!',
          text: `${summaryMessage} Halaman akan diperbarui untuk menampilkan tabel berkas.`,
          icon: 'success',
          timer: 2200,
          showConfirmButton: false
        }).then(() => {
          window.location.reload();
        });
      } else {
        alert(summaryMessage + ' Klik OK untuk memperbarui tabel.');
        window.location.reload();
      }
    }
  }, 400);
}

function escapeBackdateHtml(value) {
  return String(value ?? '')
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&#39;');
}

function displayProcessingResults(data) {
  const container = document.getElementById('v2-results-container');
  const listContainer = document.getElementById('v2-results-list');
  const errorsContainer = document.getElementById('v2-errors-list');

  container.style.display = 'block';
  listContainer.innerHTML = '';
  errorsContainer.innerHTML = '';
  errorsContainer.style.display = 'none';

  if (data.outlets && data.outlets.length > 0) {
    let html = `
      <div class="alert alert-success d-flex align-items-center justify-content-between mb-3" style="border-radius:8px;">
        <div>
          <strong><i class="fas fa-check-double mr-2"></i>${escapeBackdateHtml(data.message)}</strong>
          <div class="small mt-1 text-muted">Berkas dihitung mandiri ke Arsip Backdate (tidak mengubah data Laporan Harian maupun Laporan Bulanan operasional).</div>
        </div>
        <button onclick="window.location.reload()" class="btn btn-sm btn-success font-weight-bold" style="border-radius:6px;">
          <i class="fas fa-sync-alt mr-1"></i> Refresh Tabel
        </button>
      </div>
      <div class="row">
    `;

    data.outlets.forEach(out => {
      const ringkasan = out.ringkasan || {};
      const formatRp = (num) => 'Rp ' + Number(num || 0).toLocaleString('id-ID');
      const formatNum = (num) => Number(num || 0).toLocaleString('id-ID', {minimumFractionDigits: 2});

      html += `
        <div class="col-md-6 col-lg-4 mb-3">
          <div class="card h-100 shadow-sm" style="border-radius:10px; border:1px solid #cbd5e1; overflow:hidden;">
            <div class="card-header bg-dark text-white p-3 d-flex align-items-center justify-content-between">
              <div>
                <h6 class="mb-0 font-weight-bold" style="font-size:15px; color:#fff;">${escapeBackdateHtml(out.shop_nama)}</h6>
                <small style="color:#94a3b8;">${escapeBackdateHtml(out.shop_kode)} | Periode: <strong>${escapeBackdateHtml(out.period_label)}</strong></small>
              </div>
              <span class="badge badge-success">${escapeBackdateHtml(ringkasan.segments_count || 1)} Batch</span>
            </div>
            <div class="card-body p-3" style="font-size:12.5px;">
              <div class="d-flex justify-content-between mb-1 pb-1 border-bottom">
                <span class="text-muted">Volume Terjual:</span>
                <span class="font-weight-bold">${formatNum(ringkasan.total_liter)} L</span>
              </div>
              <div class="d-flex justify-content-between mb-1 pb-1 border-bottom">
                <span class="text-muted">Grand Laba Kotor:</span>
                <span class="font-weight-bold text-success">${formatRp(ringkasan.laba_kotor)}</span>
              </div>
              <div class="d-flex justify-content-between mb-1 pb-1 border-bottom">
                <span class="text-muted">Total Beban Operasional:</span>
                <span class="text-danger">${formatRp(ringkasan.total_biaya)}</span>
              </div>
              <div class="d-flex justify-content-between mb-2">
                <span class="text-muted font-weight-bold">Laba Bersih:</span>
                <span class="font-weight-bold" style="color:#0f172a; font-size:14px;">${formatRp(ringkasan.laba_bersih)}</span>
              </div>

              <div class="d-flex mt-3" style="gap:6px;">
                <a href="/backdate-excel-files/${encodeURIComponent(out.record_id)}" class="btn btn-info btn-sm flex-fill font-weight-bold" style="border-radius:6px; font-size:12px;">
                  <i class="fas fa-eye mr-1"></i> Buka
                </a>
                <a href="/backdate-excel-files/${encodeURIComponent(out.record_id)}/download-pdf" class="btn btn-danger btn-sm flex-fill font-weight-bold" style="border-radius:6px; font-size:12px;">
                  <i class="fas fa-file-pdf mr-1"></i> PDF
                </a>
                <a href="/backdate-excel-files/${encodeURIComponent(out.record_id)}/download" class="btn btn-success btn-sm flex-fill font-weight-bold" style="border-radius:6px; font-size:12px;">
                  <i class="fas fa-file-excel mr-1"></i> Excel
                </a>
              </div>
            </div>
          </div>
        </div>
      `;
    });

    html += `</div>`;
    listContainer.innerHTML = html;
  } else {
    listContainer.innerHTML = `
      <div class="alert alert-warning mb-3" style="border-radius:8px; color:#78350f; background:#fef3c7; border:1px solid #fde68a;">
        <strong>Tidak ada file yang berhasil diproses.</strong> ${escapeBackdateHtml(data.message || 'Periksa rincian kendala di bawah.')}
      </div>
    `;
  }

  if (Array.isArray(data.errors) && data.errors.length > 0) {
    errorsContainer.style.display = 'block';
    const errorItemsHtml = data.errors.slice(0, 30).map(err => `
      <li class="mb-1">
        <strong>${escapeBackdateHtml(err.file || 'Berkas')}:</strong> ${escapeBackdateHtml(err.error || 'Gagal diproses')}
      </li>
    `).join('');
    errorsContainer.innerHTML = `
      <div class="alert alert-danger mb-0" style="border-radius:8px;">
        <strong>Rincian Kendala (${data.errors.length} berkas):</strong>
        <ul class="mb-0 mt-2 pl-3" style="font-size:12.5px;">${errorItemsHtml}</ul>
      </div>
    `;
  }

  container.scrollIntoView({ behavior: 'smooth' });
}

// ═══════════════════════════════════════════════════════════════════════
//  DELETE & RESTORE HANDLERS (SweetAlert / Fallback)
// ═══════════════════════════════════════════════════════════════════════
function confirmDeleteBackdateFile(e, fileId, filename) {
  e.preventDefault();
  const form = document.getElementById('delete-form-' + fileId);
  if (typeof Swal !== 'undefined') {
    Swal.fire({
      title: 'Pindahkan ke Tempat Sampah?',
      text: `File "${filename}" akan dipindahkan ke Tempat Sampah dan dapat dipulihkan kembali.`,
      icon: 'warning',
      showCancelButton: true,
      confirmButtonColor: '#d33',
      cancelButtonColor: '#6c757d',
      confirmButtonText: 'Ya, Pindahkan',
      cancelButtonText: 'Batal'
    }).then((result) => {
      if (result.isConfirmed) {
        form.submit();
      }
    });
  } else {
    if (confirm(`Apakah Anda yakin ingin memindahkan file ${filename} ke Tempat Sampah?`)) {
      form.submit();
    }
  }
}

function confirmDeleteShopFiles(shopId, shopName) {
  const form = document.getElementById('delete-shop-files-form-' + shopId);
  if (typeof Swal !== 'undefined') {
    Swal.fire({
      title: 'Hapus Semua File Pertashop?',
      text: `Seluruh file Excel di toko "${shopName}" akan dipindahkan ke Tempat Sampah!`,
      icon: 'warning',
      showCancelButton: true,
      confirmButtonColor: '#d33',
      cancelButtonColor: '#6c757d',
      confirmButtonText: 'Ya, Hapus Semua File',
      cancelButtonText: 'Batal'
    }).then((result) => {
      if (result.isConfirmed) {
        form.submit();
      }
    });
  } else {
    if (confirm(`Seluruh file Excel di toko "${shopName}" akan dipindahkan ke Tempat Sampah. Lanjutkan?`)) {
      form.submit();
    }
  }
}

function confirmDeleteAllMasterFiles() {
  const form = document.getElementById('delete-all-master-form');
  if (typeof Swal !== 'undefined') {
    Swal.fire({
      title: 'HAPUS SEMUA FILE ARSIP?',
      text: 'Semua berkas Excel Pertashop active akan dipindahkan ke Tempat Sampah!',
      icon: 'error',
      showCancelButton: true,
      confirmButtonColor: '#dc2626',
      cancelButtonColor: '#6c757d',
      confirmButtonText: 'Ya, Hapus Semua Active File!',
      cancelButtonText: 'Batal'
    }).then((result) => {
      if (result.isConfirmed) {
        form.submit();
      }
    });
  } else {
    if (confirm('APAKAH ANDA YAKIN ingin memindahkan SEMUA file aktif ke Tempat Sampah?')) {
      form.submit();
    }
  }
}

function confirmForceDeleteFile(fileId, filename) {
  const form = document.getElementById('force-delete-form-' + fileId);
  if (typeof Swal !== 'undefined') {
    Swal.fire({
      title: 'Hapus Permanen?',
      text: `File "${filename}" akan dihapus permanen beserta berkas fisiknya di server! Tindakan ini tidak dapat dibatalkan.`,
      icon: 'error',
      showCancelButton: true,
      confirmButtonColor: '#d33',
      cancelButtonColor: '#6c757d',
      confirmButtonText: 'Ya, Hapus Permanen',
      cancelButtonText: 'Batal'
    }).then((result) => {
      if (result.isConfirmed) {
        form.submit();
      }
    });
  } else {
    if (confirm(`File "${filename}" akan dihapus PERMANEN dari server. Lanjutkan?`)) {
      form.submit();
    }
  }
}

function confirmRestoreAll() {
  const form = document.getElementById('restore-all-form');
  if (typeof Swal !== 'undefined') {
    Swal.fire({
      title: 'Pulihkan Semua Berkas?',
      text: 'Semua berkas yang ada di Tempat Sampah akan dikembalikan ke daftar arsip aktif.',
      icon: 'question',
      showCancelButton: true,
      confirmButtonColor: '#16a34a',
      cancelButtonColor: '#6c757d',
      confirmButtonText: '<i class="fas fa-undo mr-1"></i> Ya, Pulihkan Semua',
      cancelButtonText: 'Batal'
    }).then((result) => {
      if (result.isConfirmed) {
        form.submit();
      }
    });
  } else {
    if (confirm('Pulihkan semua berkas dari Tempat Sampah?')) {
      form.submit();
    }
  }
}

function confirmEmptyTrash() {
  const form = document.getElementById('empty-trash-form');
  if (typeof Swal !== 'undefined') {
    Swal.fire({
      title: 'KOSONGKAN TEMPAT SAMPAH?',
      text: 'SELURUH file di Tempat Sampah akan DIHAPUS PERMANEN dari server dan tidak bisa dikembalikan lagi!',
      icon: 'error',
      showCancelButton: true,
      confirmButtonColor: '#dc2626',
      cancelButtonColor: '#6c757d',
      confirmButtonText: 'Ya, Kosongkan Permanen!',
      cancelButtonText: 'Batal'
    }).then((result) => {
      if (result.isConfirmed) {
        form.submit();
      }
    });
  } else {
    if (confirm('KOSONGKAN TEMPAT SAMPAH? Seluruh file akan dihapus permanen!')) {
      form.submit();
    }
  }
}
</script>
@endsection
