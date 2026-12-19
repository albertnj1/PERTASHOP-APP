<style>
  .bdg-toolbar {
    background: #14261b;
    color: #fff;
    border-radius: 10px;
    padding: 14px 16px;
    border-bottom: 3px solid #047857;
  }
  .bdg-toolbar label {
    font-size: 11px;
    text-transform: uppercase;
    letter-spacing: 0.4px;
    color: #a7f3d0;
    font-weight: 700;
    margin-bottom: 4px;
  }
  .bdg-card {
    background: #ffffff;
    border: 1px solid #cbd5e1;
    border-radius: 10px;
    padding: 14px 16px;
  }
  .bdg-section-title {
    font-size: 12px;
    font-weight: 800;
    letter-spacing: 0.4px;
    text-transform: uppercase;
    color: #14261b;
    margin-bottom: 10px;
  }
  .bdg-table-wrap {
    max-height: 540px;
    overflow: auto;
    border: 1px solid #cbd5e1;
    border-radius: 8px;
    background: #ffffff;
  }
  .bdg-grid {
    border-collapse: separate;
    border-spacing: 0;
    width: max-content;
    min-width: 100%;
    font-size: 12px;
    font-variant-numeric: tabular-nums;
  }
  .bdg-grid thead th {
    position: sticky;
    top: 0;
    z-index: 4;
    background: #14261b;
    color: #ffffff;
    font-weight: 700;
    font-size: 11px;
    padding: 7px 6px;
    border-right: 1px solid #2b4435;
    border-bottom: 2px solid #047857;
    text-align: center;
    white-space: nowrap;
  }
  .bdg-grid thead th.bdg-col-calc {
    background: #1e3a2f;
    color: #a7f3d0;
  }
  .bdg-grid thead th.bdg-col-exp {
    background: #3f2b1d;
    color: #fde68a;
  }
  .bdg-grid thead th.bdg-col-setor {
    background: #1e293b;
    color: #cbd5e1;
  }
  .bdg-grid td {
    padding: 2px 4px;
    border-right: 1px solid #e2e8f0;
    border-bottom: 1px solid #e2e8f0;
    vertical-align: middle;
    white-space: nowrap;
  }
  .bdg-grid td.bdg-sticky-1 {
    position: sticky;
    left: 0;
    z-index: 2;
    background: #f8fafc;
    font-weight: 700;
    min-width: 96px;
  }
  .bdg-grid thead th.bdg-sticky-1 {
    left: 0;
    z-index: 6;
  }
  .bdg-grid td.bdg-calc {
    background: #f4f7f5;
    color: #0f172a;
    text-align: right;
    padding: 4px 7px;
    font-weight: 600;
  }
  .bdg-grid td.bdg-calc-neg {
    color: #b91c1c;
    background: #fef2f2;
  }
  .bdg-grid td.bdg-calc-pos {
    color: #047857;
    background: #ecfdf5;
  }
  .bdg-cell-input {
    width: 88px;
    border: 1px solid transparent;
    background: #ffffff;
    padding: 4px 6px;
    text-align: right;
    font-size: 12px;
    font-variant-numeric: tabular-nums;
    border-radius: 3px;
    outline: none;
  }
  .bdg-cell-input.bdg-w-sm { width: 64px; }
  .bdg-cell-input.bdg-w-md { width: 96px; }
  .bdg-cell-input.bdg-w-lg { width: 130px; text-align: left; }
  .bdg-cell-input:focus {
    border-color: #047857;
    background: #ecfdf5;
    box-shadow: 0 0 0 2px rgba(4, 120, 87, 0.16);
  }
  .bdg-kpi-strip {
    display: grid;
    grid-template-columns: repeat(5, minmax(0, 1fr));
    gap: 10px;
  }
  @media (max-width: 992px) {
    .bdg-kpi-strip {
      grid-template-columns: repeat(2, minmax(0, 1fr));
    }
  }
  .bdg-kpi {
    background: #f8fafc;
    border: 1px solid #cbd5e1;
    border-top: 3px solid #047857;
    border-radius: 8px;
    padding: 10px 12px;
    font-variant-numeric: tabular-nums;
  }
  .bdg-kpi-label {
    font-size: 11px;
    font-weight: 700;
    color: #475569;
    text-transform: uppercase;
  }
  .bdg-kpi-val {
    font-size: 17px;
    font-weight: 800;
    color: #0f172a;
    margin-top: 2px;
  }
</style>

<div id="bdg-workspace">
  {{-- Toolbar Pilih Pertashop, Bulan, & Aksi Template --}}
  <div class="bdg-toolbar mb-3">
    <div class="row align-items-end">
      <div class="col-md-3 mb-2 mb-md-0">
        <label for="bdg-shop-id">Pertashop</label>
        <select id="bdg-shop-id" class="form-control form-control-sm">
          @foreach($shops as $s)
            <option value="{{ $s->id }}" {{ (int) request('shop_id', $shops->first()?->id) === (int) $s->id ? 'selected' : '' }}>
              {{ $s->nama }} ({{ $s->kode }})
            </option>
          @endforeach
        </select>
      </div>
      <div class="col-md-2 mb-2 mb-md-0">
        <label for="bdg-bulan-tahun">Bulan &amp; Tahun</label>
        <input type="month" id="bdg-bulan-tahun" class="form-control form-control-sm" value="{{ request('bulan_tahun', now()->format('Y-m')) }}">
      </div>
      <div class="col-md-7 d-flex flex-wrap align-items-center justify-content-md-end" style="gap: 8px;">
        <span id="bdg-mode-badge" class="badge badge-light px-2 py-2" style="font-size: 11px; color: #14261b;">Memuat cabang...</span>
        <button type="button" id="bdg-btn-download-tpl" class="btn btn-sm btn-outline-light" title="Unduh file Excel template kosong sesuai bulan ini">
          <i class="fas fa-file-excel mr-1"></i>Template .xlsx
        </button>
        <button type="button" id="bdg-btn-import-tpl" class="btn btn-sm btn-outline-light" title="Import file Template .xlsx yang sudah diisi">
          <i class="fas fa-upload mr-1"></i>Import .xlsx
        </button>
        <input type="file" id="bdg-import-file" accept=".xlsx,.xls" style="display:none;">
        <button type="button" id="bdg-btn-save" class="btn btn-sm btn-success font-weight-bold px-3">
          <i class="fas fa-save mr-1"></i>Simpan Arsip Backdate
        </button>
      </div>
    </div>
  </div>

  {{-- Status Auto-Sambung & Edit Mode --}}
  <div id="bdg-context-banner" class="alert alert-info py-2 px-3 mb-3 d-none" style="font-size: 12.5px; border-radius: 8px;"></div>

  {{-- Panduan Singkat & Rumus Hitung --}}
  <details class="mb-3" style="background:#f8fafc; border:1px solid #cbd5e1; border-radius:8px; padding:8px 12px;">
    <summary style="cursor:pointer; font-size:12.5px; font-weight:700; color:#14261b;">
      <i class="fas fa-info-circle text-success mr-1"></i> Cara Isi &amp; Rumus Hitung Otomatis (Klik untuk lihat)
    </summary>
    <div class="mt-2 pt-2" style="border-top:1px solid #e2e8f0; font-size:12px; color:#334155; line-height:1.55;">
      <strong>Alur Pengisian:</strong> (1) Isi <strong>Saldo Awal</strong> &amp; <strong>Harga Beli/Jual</strong> di kotak atas (kosongan, tidak menarik data Master DB; hanya otomatis menyambung jika bulan sebelumnya sudah ada di Arsip Backdate). (2) Klik kolom putih di tabel harian lalu <strong>Ctrl+V langsung dari Excel</strong>. (3) Cek hasil Laba Kotor, Laba Bersih &amp; Modal di bawah, lalu klik <strong>Simpan Arsip Backdate</strong>.<br>
      <strong>Rumus Sistem:</strong>
      <code>Jual (ℓ) = Tot. Akhir - Tot. Awal - Test Pump - Keluar Lain</code> &bull;
      <code>Riil Jual (Rp) = Jual (ℓ) × Harga Jual</code> &bull;
      <code>Stok Teoritis = Stok Awal + Terima BBM - Jual (ℓ)</code> &bull;
      <code>Stok Aktual = Stik Akhir (cm) × Skala</code> &bull;
      <code>L/G = Stok Aktual - Stok Teoritis</code> &bull;
      <code>Laba Kotor = (Omset + Nilai Stok Akhir) - (Nilai Stok Awal + Nilai Terima BBM)</code> &bull;
      <code>Laba Bersih = Laba Kotor - (Pengeluaran Harian + Gaji &amp; THR + Gaji Admin)</code>.
    </div>
  </details>

  {{-- Header Saldo Awal & Harga BBM --}}
  <div class="row mb-3">
    <div class="col-lg-7 mb-3 mb-lg-0">
      <div class="bdg-card h-100">
        <div class="bdg-section-title">1. Saldo Awal Periode &amp; Konfigurasi Tangki (Kosong / Manual)</div>
        <div class="row">
          <div class="col-6 col-md-4 mb-2">
            <label class="small font-weight-bold mb-1">Tot. Awal Tgl 1</label>
            <input type="number" step="0.001" id="bdg-open-tot" class="form-control form-control-sm bdg-recalc" placeholder="0">
          </div>
          <div class="col-6 col-md-4 mb-2">
            <label class="small font-weight-bold mb-1">Stok Awal (ℓ)</label>
            <input type="number" step="0.001" id="bdg-open-stok" class="form-control form-control-sm bdg-recalc" placeholder="0">
          </div>
          <div class="col-6 col-md-4 mb-2">
            <label class="small font-weight-bold mb-1">HPP Stok Awal (Rp/ℓ)</label>
            <input type="number" step="0.001" id="bdg-open-hpp" class="form-control form-control-sm bdg-recalc" placeholder="0">
          </div>
          <div class="col-6 col-md-3 mb-2 mb-md-0">
            <label class="small font-weight-bold mb-1">Skala (ℓ/cm)</label>
            <input type="number" step="0.01" id="bdg-skala" class="form-control form-control-sm bdg-recalc" value="21">
          </div>
          <div class="col-6 col-md-3 mb-2 mb-md-0">
            <label class="small font-weight-bold mb-1">Saldo Awal Modal</label>
            <input type="number" step="1" id="bdg-open-modal" class="form-control form-control-sm bdg-recalc" value="0">
          </div>
          <div class="col-6 col-md-3 mb-2 mb-md-0">
            <label class="small font-weight-bold mb-1">Sisa DO Awal (KL)</label>
            <input type="number" step="0.01" id="bdg-open-do" class="form-control form-control-sm bdg-recalc" value="0">
          </div>
          <div class="col-6 col-md-3">
            <label class="small font-weight-bold mb-1">Blm Disetor Lalu</label>
            <input type="number" step="1" id="bdg-open-unsetor" class="form-control form-control-sm bdg-recalc" value="0">
          </div>
        </div>
      </div>
    </div>

    <div class="col-lg-5">
      <div class="bdg-card h-100">
        <div class="d-flex justify-content-between align-items-center mb-2">
          <div class="bdg-section-title mb-0">2. Harga Beli &amp; Harga Jual BBM</div>
          <button type="button" id="bdg-add-price-row" class="btn btn-xs btn-outline-success" style="font-size: 11px; padding: 2px 8px;">
            <i class="fas fa-plus mr-1"></i>Perubahan Harga
          </button>
        </div>
        <div id="bdg-price-list"></div>
        <small class="text-muted d-block mt-1" style="font-size: 11px;">
          Tambahkan baris kedua jika di tengah bulan ada perubahan harga BBM (otomatis membentuk Segmen 1 &amp; 2).
        </small>
      </div>
    </div>
  </div>

  {{-- Grid Spreadsheet Harian --}}
  <div class="bdg-card mb-3">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-2" style="gap: 8px;">
      <div>
        <div class="bdg-section-title mb-0">3. Tabel Input Harian (Klik Sel lalu Ctrl+V Langsung dari Excel)</div>
        <small class="text-muted" style="font-size: 11.5px;">
          Kolom putih = input / paste dari Excel. Kolom abu-abu/hijau = otomatis dihitung sistem.
        </small>
      </div>
      <div class="d-flex flex-wrap" style="gap: 6px;">
        <button type="button" id="bdg-toggle-shift-mode" class="btn btn-sm btn-outline-secondary" style="font-size: 11.5px;">
          <i class="fas fa-layer-group mr-1"></i>Ubah 1/2 Shift
        </button>
        <button type="button" id="bdg-clear-grid" class="btn btn-sm btn-outline-danger" style="font-size: 11.5px;">
          <i class="fas fa-eraser mr-1"></i>Kosongkan Isi
        </button>
      </div>
    </div>

    <div class="bdg-table-wrap">
      <table class="bdg-grid" id="bdg-grid-table">
        <thead>
          <tr>
            <th class="bdg-sticky-1">Tanggal</th>
            <th>Shift</th>
            <th>Operator</th>
            <th>Tot. Awal</th>
            <th>Tot. Akhir</th>
            <th>Test Pump (ℓ)</th>
            <th>Keluar Lain (ℓ)</th>
            <th class="bdg-col-calc">Jual (ℓ)</th>
            <th class="bdg-col-calc">Riil Jual (Rp)</th>
            <th>Beli DO (ℓ)</th>
            <th>Terima BBM (ℓ)</th>
            <th class="bdg-col-calc">Stok Teoritis</th>
            <th>Stik Akhir (cm)</th>
            <th class="bdg-col-calc">Stok Aktual</th>
            <th class="bdg-col-calc">Losses / Gain</th>
            <th class="bdg-col-exp">Curah</th>
            <th class="bdg-col-exp">Biaya TF</th>
            <th class="bdg-col-exp">ATK</th>
            <th class="bdg-col-exp">Listrik</th>
            <th class="bdg-col-exp">Internet</th>
            <th class="bdg-col-exp">Cashback</th>
            <th class="bdg-col-exp">Discount</th>
            <th class="bdg-col-exp">Lain-lain</th>
            <th class="bdg-col-exp">Ket. Lain2</th>
            <th class="bdg-col-calc">Tot. Biaya</th>
            <th class="bdg-col-setor">Hutang Bakulan</th>
            <th class="bdg-col-setor">Setor Tunai</th>
            <th class="bdg-col-setor">Piutang</th>
            <th class="bdg-col-setor">QRIS</th>
            <th class="bdg-col-setor">Aksi</th>
          </tr>
        </thead>
        <tbody id="bdg-grid-body"></tbody>
      </table>
    </div>
  </div>

  {{-- Input Bulanan (Gaji, Bank, Modal) & Live Summary --}}
  <div class="row mb-3">
    <div class="col-lg-5 mb-3 mb-lg-0">
      <div class="bdg-card h-100">
        <div class="bdg-section-title">4. Gaji Bulanan, Bank &amp; Penyesuaian Modal</div>
        <div class="row">
          <div class="col-md-6 mb-2">
            <label class="small font-weight-bold mb-1">Mode Gaji Operator</label>
            <select id="bdg-gaji-mode" class="form-control form-control-sm bdg-recalc">
              <option value="auto">Otomatis Skema Cabang</option>
              <option value="manual">Edit Manual</option>
            </select>
          </div>
          <div class="col-md-6 mb-2">
            <label class="small font-weight-bold mb-1">Gaji Operator (Rp)</label>
            <input type="number" step="1" id="bdg-gaji-op" class="form-control form-control-sm bdg-recalc" value="0" readonly>
          </div>
          <div class="col-md-6 mb-2">
            <label class="small font-weight-bold mb-1">THR / Bonus Operator (Rp)</label>
            <input type="number" step="1" id="bdg-thr-op" class="form-control form-control-sm bdg-recalc" value="0">
          </div>
          <div class="col-md-6 mb-2">
            <label class="small font-weight-bold mb-1">Gaji Admin (Rp)</label>
            <input type="number" step="1" id="bdg-gaji-admin" class="form-control form-control-sm bdg-recalc" value="500000">
          </div>
          <div class="col-4 mb-2">
            <label class="small font-weight-bold mb-1">Alokasi Modal (%)</label>
            <input type="number" step="0.1" id="bdg-alokasi-pct" class="form-control form-control-sm bdg-recalc" value="10">
          </div>
          <div class="col-4 mb-2">
            <label class="small font-weight-bold mb-1">Bunga Bank</label>
            <input type="number" step="1" id="bdg-bunga-bank" class="form-control form-control-sm bdg-recalc" value="0">
          </div>
          <div class="col-4 mb-2">
            <label class="small font-weight-bold mb-1">Pajak Bank</label>
            <input type="number" step="1" id="bdg-pajak-bank" class="form-control form-control-sm bdg-recalc" value="0">
          </div>
          <div class="col-4">
            <label class="small font-weight-bold mb-1">Kas Kecil</label>
            <input type="number" step="1" id="bdg-kas-kecil" class="form-control form-control-sm bdg-recalc" value="0">
          </div>
          <div class="col-4">
            <label class="small font-weight-bold mb-1">Piutang Akhir</label>
            <input type="number" step="1" id="bdg-piutang-akhir" class="form-control form-control-sm bdg-recalc" value="0">
          </div>
          <div class="col-4">
            <label class="small font-weight-bold mb-1">Real Uang Bank</label>
            <input type="number" step="1" id="bdg-real-bank" class="form-control form-control-sm bdg-recalc" value="0">
          </div>
        </div>
      </div>
    </div>

    <div class="col-lg-7">
      <div class="bdg-card h-100">
        <div class="bdg-section-title">5. Pratinjau Hitung Otomatis (Real-Time)</div>
        <div class="bdg-kpi-strip mb-3">
          <div class="bdg-kpi">
            <div class="bdg-kpi-label">Penjualan</div>
            <div class="bdg-kpi-val" id="bdg-kpi-liter">0 ℓ</div>
            <small class="text-muted" id="bdg-kpi-omset">Rp 0</small>
          </div>
          <div class="bdg-kpi">
            <div class="bdg-kpi-label">Laba Kotor</div>
            <div class="bdg-kpi-val text-success" id="bdg-kpi-lk">Rp 0</div>
            <small class="text-muted" id="bdg-kpi-lg">L/G: 0 ℓ</small>
          </div>
          <div class="bdg-kpi">
            <div class="bdg-kpi-label">Total Biaya</div>
            <div class="bdg-kpi-val text-danger" id="bdg-kpi-biaya">Rp 0</div>
            <small class="text-muted" id="bdg-kpi-gaji-note">Termasuk Gaji</small>
          </div>
          <div class="bdg-kpi">
            <div class="bdg-kpi-label">Laba Bersih</div>
            <div class="bdg-kpi-val" id="bdg-kpi-lb">Rp 0</div>
            <small class="text-muted" id="bdg-kpi-dibagi">Dibagi: Rp 0</small>
          </div>
          <div class="bdg-kpi">
            <div class="bdg-kpi-label">Modal Akhir</div>
            <div class="bdg-kpi-val" id="bdg-kpi-modal">Rp 0</div>
            <small class="text-muted" id="bdg-kpi-do">Sisa DO: 0 KL</small>
          </div>
        </div>

        <div class="table-responsive">
          <table class="table table-sm table-bordered mb-0" style="font-size: 12px;">
            <thead style="background: #f1f5f9;">
              <tr>
                <th>Investor (Master Pertashop)</th>
                <th class="text-right" style="width: 90px;">Porsi (%)</th>
                <th class="text-right" style="width: 160px;">Bagian Profit Sharing</th>
              </tr>
            </thead>
            <tbody id="bdg-investor-preview">
              <tr><td colspan="3" class="text-center text-muted">Memuat data investor...</td></tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>

  {{-- Banner Hasil Simpan --}}
  <div id="bdg-save-result" class="alert alert-success d-none" style="border-radius: 10px;"></div>
</div>

@push('scripts')
<script>
(function() {
  const URL_CONTEXT = "{{ route('backdate-excel-files.template-context') }}";
  const URL_SAVE = "{{ route('backdate-excel-files.save-grid') }}";
  const URL_DOWNLOAD_TPL = "{{ route('backdate-excel-files.download-template') }}";
  const URL_IMPORT_TPL = "{{ route('backdate-excel-files.import-template') }}";
  const CSRF = "{{ csrf_token() }}";

  const EDITABLE_FIELDS = [
    'operator', 'totalisator_awal', 'totalisator_akhir', 'test_pump', 'bbm_keluar_lain',
    'pembelian_do', 'bbm_datang', 'stik_akhir_cm',
    'ongkos_bongkar', 'biaya_tf', 'atk', 'listrik', 'internet', 'cashback', 'discount', 'lain_lain', 'ket_pengeluaran',
    'hutang_bakulan', 'setor_tunai', 'piutang', 'setor_qris'
  ];

  let currentContext = null;
  let editFileId = new URLSearchParams(window.location.search).get('edit_file_id') || null;
  let shiftsPerDay = 1;

  function parseNum(v) {
    if (v === null || v === undefined || v === '') return 0;
    if (typeof v === 'number') return isNaN(v) ? 0 : v;
    let s = String(v).replace(/Rp|rp|\s|\u00A0/g, '').trim();
    let neg = false;
    if (s.startsWith('(') && s.endsWith(')')) {
      neg = true;
      s = s.slice(1, -1);
    }
    if (s.includes(',') && s.includes('.')) {
      if (s.lastIndexOf(',') > s.lastIndexOf('.')) {
        s = s.replace(/\./g, '').replace(',', '.');
      } else {
        s = s.replace(/,/g, '');
      }
    } else if ((s.match(/,/g) || []).length > 1) {
      const idx = s.lastIndexOf(',');
      s = s.slice(0, idx).replace(/,/g, '') + '.' + s.slice(idx + 1);
    } else if (s.includes(',')) {
      const parts = s.split(',');
      if (parts[1].length === 3 && parts[0].length <= 3) {
        s = s.replace(/,/g, '');
      } else {
        s = s.replace(',', '.');
      }
    }
    const n = parseFloat(s);
    if (isNaN(n)) return 0;
    return neg ? -n : n;
  }

  function fmtRp(n) {
    const rounded = Math.round(n || 0);
    const sign = rounded < 0 ? '-' : '';
    return sign + 'Rp ' + Math.abs(rounded).toLocaleString('id-ID');
  }

  function fmtNum(n, dec = 2) {
    return (Number(n) || 0).toLocaleString('id-ID', { minimumFractionDigits: dec, maximumFractionDigits: dec });
  }

  function addPriceRow(startDate, hb, hj) {
    const html = `
      <div class="form-row align-items-center mb-1 bdg-price-row">
        <div class="col-4">
          <input type="date" class="form-control form-control-sm bdg-p-date bdg-recalc" value="${startDate || ''}">
        </div>
        <div class="col-3">
          <input type="number" step="0.001" class="form-control form-control-sm bdg-p-beli bdg-recalc" placeholder="Harga Beli" value="${hb || 0}">
        </div>
        <div class="col-3">
          <input type="number" step="1" class="form-control form-control-sm bdg-p-jual bdg-recalc" placeholder="Harga Jual" value="${hj || 0}">
        </div>
        <div class="col-2 text-right">
          <button type="button" class="btn btn-xs btn-outline-danger bdg-rm-price" title="Hapus"><i class="fas fa-times"></i></button>
        </div>
      </div>`;
    $('#bdg-price-list').append(html);
  }

  function getPriceRules() {
    const rules = [];
    $('#bdg-price-list .bdg-price-row').each(function() {
      const start_date = $(this).find('.bdg-p-date').val() || ($('#bdg-bulan-tahun').val() + '-01');
      const harga_beli = parseNum($(this).find('.bdg-p-beli').val());
      const harga_jual = parseNum($(this).find('.bdg-p-jual').val());
      if (harga_beli > 0 || harga_jual > 0) {
        rules.push({ start_date, harga_beli, harga_jual });
      }
    });
    rules.sort((a, b) => a.start_date.localeCompare(b.start_date));
    return rules.length ? rules : [{ start_date: $('#bdg-bulan-tahun').val() + '-01', harga_beli: 11376.293, harga_jual: 12200 }];
  }

  function resolvePrice(dateStr, rules) {
    let chosen = rules[0];
    for (const r of rules) {
      if (dateStr >= r.start_date) chosen = r;
    }
    return chosen;
  }

  function buildRowHtml(rowData) {
    const r = rowData || {};
    const v = (k) => (r[k] !== undefined && r[k] !== null && r[k] !== 0 && r[k] !== '') ? r[k] : '';
    return `
      <tr class="bdg-row" data-date="${r.tanggal || ''}">
        <td class="bdg-sticky-1">${r.tanggal || ''}</td>
        <td class="text-center"><input type="number" min="1" max="3" class="bdg-cell-input bdg-w-sm" data-field="shift_ke" value="${r.shift_ke || 1}" style="width:44px;text-align:center;"></td>
        <td><input type="text" class="bdg-cell-input bdg-w-sm" data-field="operator" value="${v('operator')}" style="text-align:left;width:82px;"></td>
        <td><input type="text" class="bdg-cell-input bdg-w-md" data-field="totalisator_awal" value="${v('totalisator_awal')}" placeholder="Auto"></td>
        <td><input type="text" class="bdg-cell-input bdg-w-md" data-field="totalisator_akhir" value="${v('totalisator_akhir')}"></td>
        <td><input type="text" class="bdg-cell-input bdg-w-sm" data-field="test_pump" value="${v('test_pump')}"></td>
        <td><input type="text" class="bdg-cell-input bdg-w-sm" data-field="bbm_keluar_lain" value="${v('bbm_keluar_lain')}"></td>
        <td class="bdg-calc" data-calc="penjualan_liter">0,00</td>
        <td class="bdg-calc" data-calc="penjualan_rp">Rp 0</td>
        <td><input type="text" class="bdg-cell-input bdg-w-sm" data-field="pembelian_do" value="${v('pembelian_do')}"></td>
        <td><input type="text" class="bdg-cell-input bdg-w-sm" data-field="bbm_datang" value="${v('bbm_datang')}"></td>
        <td class="bdg-calc" data-calc="stok_teoritis">0,00</td>
        <td><input type="text" class="bdg-cell-input bdg-w-sm" data-field="stik_akhir_cm" value="${v('stik_akhir_cm')}"></td>
        <td class="bdg-calc" data-calc="stok_aktual">0,00</td>
        <td class="bdg-calc" data-calc="losses_gain">0,00</td>
        <td><input type="text" class="bdg-cell-input bdg-w-sm" data-field="ongkos_bongkar" value="${v('ongkos_bongkar')}"></td>
        <td><input type="text" class="bdg-cell-input bdg-w-sm" data-field="biaya_tf" value="${v('biaya_tf')}"></td>
        <td><input type="text" class="bdg-cell-input bdg-w-sm" data-field="atk" value="${v('atk')}"></td>
        <td><input type="text" class="bdg-cell-input bdg-w-sm" data-field="listrik" value="${v('listrik')}"></td>
        <td><input type="text" class="bdg-cell-input bdg-w-sm" data-field="internet" value="${v('internet')}"></td>
        <td><input type="text" class="bdg-cell-input bdg-w-sm" data-field="cashback" value="${v('cashback')}"></td>
        <td><input type="text" class="bdg-cell-input bdg-w-sm" data-field="discount" value="${v('discount')}"></td>
        <td><input type="text" class="bdg-cell-input bdg-w-sm" data-field="lain_lain" value="${v('lain_lain')}"></td>
        <td><input type="text" class="bdg-cell-input bdg-w-lg" data-field="ket_pengeluaran" value="${v('ket_pengeluaran')}"></td>
        <td class="bdg-calc" data-calc="total_biaya">Rp 0</td>
        <td><input type="text" class="bdg-cell-input bdg-w-sm" data-field="hutang_bakulan" value="${v('hutang_bakulan')}"></td>
        <td><input type="text" class="bdg-cell-input bdg-w-md" data-field="setor_tunai" value="${v('setor_tunai')}"></td>
        <td><input type="text" class="bdg-cell-input bdg-w-sm" data-field="piutang" value="${v('piutang')}"></td>
        <td><input type="text" class="bdg-cell-input bdg-w-md" data-field="setor_qris" value="${v('setor_qris')}"></td>
        <td class="text-center">
          <button type="button" class="btn btn-xs btn-outline-success bdg-add-shift" title="Tambah baris di tanggal ini">+</button>
          <button type="button" class="btn btn-xs btn-outline-danger bdg-del-row" title="Hapus baris">&times;</button>
        </td>
      </tr>`;
  }

  function renderEmptyMonth(bulanTahun, perDay) {
    const [y, m] = bulanTahun.split('-').map(Number);
    const days = new Date(y, m, 0).getDate();
    const tbody = $('#bdg-grid-body');
    tbody.empty();
    for (let d = 1; d <= days; d++) {
      const dateStr = `${y}-${String(m).padStart(2, '0')}-${String(d).padStart(2, '0')}`;
      for (let s = 1; s <= perDay; s++) {
        tbody.append(buildRowHtml({ tanggal: dateStr, shift_ke: s }));
      }
    }
    recalculateAll();
  }

  function applyGridInput(gridInput) {
    if (!gridInput) return;
    if (gridInput.skala) $('#bdg-skala').val(gridInput.skala);
    const op = gridInput.opening || {};
    $('#bdg-open-tot').val(op.totalisator_awal || 0);
    $('#bdg-open-stok').val(op.stok_awal || 0);
    $('#bdg-open-hpp').val(op.harga_beli_stok_awal || 0);
    $('#bdg-open-modal').val(op.saldo_awal_modal || 0);
    $('#bdg-open-do').val(op.sisa_do_awal_kl || 0);
    $('#bdg-open-unsetor').val(op.belum_disetor_awal || 0);

    $('#bdg-price-list').empty();
    const pRules = gridInput.price_segments_input || [];
    if (pRules.length) {
      pRules.forEach(p => addPriceRow(p.start_date, p.harga_beli, p.harga_jual));
    }

    const tbody = $('#bdg-grid-body');
    tbody.empty();
    (gridInput.rows || []).forEach(r => tbody.append(buildRowHtml(r)));

    const mo = gridInput.monthly || {};
    $('#bdg-gaji-mode').val(mo.gaji_operator_mode || 'auto');
    $('#bdg-gaji-op').val(mo.gaji_operator_manual || 0).prop('readonly', (mo.gaji_operator_mode || 'auto') === 'auto');
    $('#bdg-thr-op').val(mo.thr_operator || 0);
    $('#bdg-gaji-admin').val(mo.gaji_admin !== undefined ? mo.gaji_admin : 500000);
    $('#bdg-alokasi-pct').val(mo.alokasi_modal_persen !== undefined ? mo.alokasi_modal_persen : 10);
    $('#bdg-bunga-bank').val(mo.bunga_bank || 0);
    $('#bdg-pajak-bank').val(mo.pajak_bank || 0);
    $('#bdg-kas-kecil').val(mo.kas_kecil || 0);
    $('#bdg-piutang-akhir').val(mo.piutang_akhir || 0);
    $('#bdg-real-bank').val(mo.real_uang_bank || 0);

    recalculateAll();
  }

  function recalculateAll() {
    const skala = Math.max(0.1, parseNum($('#bdg-skala').val()) || 21.49);
    const openTot = parseNum($('#bdg-open-tot').val());
    const openStok = parseNum($('#bdg-open-stok').val());
    const openHpp = parseNum($('#bdg-open-hpp').val());
    const openModal = parseNum($('#bdg-open-modal').val());
    const openDoKl = parseNum($('#bdg-open-do').val());
    const rules = getPriceRules();

    let prevTot = openTot;
    let prevStok = openStok;

    let sumLiter = 0, sumOmset = 0, sumBeliDo = 0, sumDatang = 0, sumLg = 0, sumBiayaHarian = 0;
    let sumPenjualanPlusLg = 0;

    // Group rows by price key for exact multi-segment Laba Kotor
    const segGroups = [];
    let curKey = null;
    let curSeg = null;

    const perlakuanLg = currentContext?.payroll_scheme?.perlakuan_losses_gain || 'losses_only';

    $('#bdg-grid-body tr.bdg-row').each(function(idx) {
      const tr = $(this);
      const dateStr = tr.attr('data-date') || '';
      const price = resolvePrice(dateStr, rules);
      const hb = price.harga_beli;
      const hj = price.harga_jual;

      const rawTotAwal = parseNum(tr.find('[data-field="totalisator_awal"]').val());
      const totAwal = rawTotAwal > 0 ? rawTotAwal : prevTot;
      const rawTotAkhir = parseNum(tr.find('[data-field="totalisator_akhir"]').val());
      const totAkhir = rawTotAkhir > 0 ? rawTotAkhir : totAwal;
      prevTot = totAkhir;

      const keluarNozzle = Math.max(0, totAkhir - totAwal);
      const testPump = parseNum(tr.find('[data-field="test_pump"]').val());
      const keluarLain = parseNum(tr.find('[data-field="bbm_keluar_lain"]').val());
      const jualLiter = Math.max(0, keluarNozzle - testPump - keluarLain);
      const jualRp = Math.round(jualLiter * hj);

      const beliDo = parseNum(tr.find('[data-field="pembelian_do"]').val());
      const datang = parseNum(tr.find('[data-field="bbm_datang"]').val());
      const stokAwal = prevStok;
      const stokTeoritis = stokAwal + datang - keluarLain - jualLiter;

      const stikCm = parseNum(tr.find('[data-field="stik_akhir_cm"]').val());
      const hasStik = stikCm > 0;
      const stokAktual = hasStik ? (stikCm * skala) : stokTeoritis;
      const lg = hasStik ? (stokAktual - stokTeoritis) : 0;
      prevStok = stokAktual;

      let biaya = 0;
      ['ongkos_bongkar', 'biaya_tf', 'atk', 'listrik', 'internet', 'cashback', 'discount', 'lain_lain'].forEach(k => {
        biaya += parseNum(tr.find(`[data-field="${k}"]`).val());
      });

      const isUntouched = totAkhir <= 0 && datang <= 0 && !hasStik && beliDo <= 0 && testPump <= 0 && keluarLain <= 0;

      tr.find('[data-calc="penjualan_liter"]').text(isUntouched ? '-' : fmtNum(jualLiter, 2));
      tr.find('[data-calc="penjualan_rp"]').text(isUntouched ? '-' : fmtRp(jualRp));
      tr.find('[data-calc="stok_teoritis"]').text(isUntouched ? '-' : fmtNum(stokTeoritis, 2));
      tr.find('[data-calc="stok_aktual"]').text(isUntouched ? '-' : fmtNum(stokAktual, 2));
      const lgTd = tr.find('[data-calc="losses_gain"]');
      lgTd.text(isUntouched ? '-' : ((lg > 0 ? '+' : '') + fmtNum(lg, 2)))
          .removeClass('bdg-calc-neg bdg-calc-pos')
          .addClass(!isUntouched && lg < -0.005 ? 'bdg-calc-neg' : (!isUntouched && lg > 0.005 ? 'bdg-calc-pos' : ''));
      tr.find('[data-calc="total_biaya"]').text(biaya > 0 ? fmtRp(biaya) : '-');

      sumLiter += jualLiter;
      sumOmset += jualRp;
      sumBeliDo += beliDo;
      sumDatang += datang;
      sumLg += lg;
      sumBiayaHarian += biaya;

      if (perlakuanLg === 'losses_dan_gain') {
        sumPenjualanPlusLg += Math.max(0, jualLiter + lg);
      } else if (perlakuanLg === 'abaikan_losses_gain') {
        sumPenjualanPlusLg += jualLiter;
      } else {
        sumPenjualanPlusLg += lg < 0 ? Math.max(0, jualLiter + lg) : jualLiter;
      }

      const key = `${hb.toFixed(3)}_${hj.toFixed(2)}`;
      if (key !== curKey) {
        curSeg = { hb, hj, stokAwal, datang: 0, jualRp: 0, endingStok: stokAktual };
        segGroups.push(curSeg);
        curKey = key;
      }
      curSeg.datang += datang;
      curSeg.jualRp += jualRp;
      curSeg.endingStok = stokAktual;
    });

    let totalLabaKotor = 0;
    let prevSegHb = null;
    for (const seg of segGroups) {
      const hbAwal = prevSegHb !== null ? prevSegHb : (openHpp > 0 ? openHpp : seg.hb);
      const nilaiBeli = (seg.stokAwal * hbAwal) + (seg.datang * seg.hb);
      const nilaiJualBersih = seg.jualRp + (seg.endingStok * seg.hb);
      totalLabaKotor += Math.round(nilaiJualBersih - nilaiBeli);
      prevSegHb = seg.hb;
    }

    const scheme = currentContext?.payroll_scheme || { tipe_skema: 'komisi_murni', rate_per_liter: 200, nominal_gaji_pokok: 0 };
    let estGajiOp = 0;
    if (scheme.tipe_skema === 'gaji_pokok_murni') {
      estGajiOp = Math.round(scheme.nominal_gaji_pokok || 0);
    } else if (scheme.tipe_skema === 'hibrid') {
      estGajiOp = Math.round((scheme.nominal_gaji_pokok || 0) + (sumPenjualanPlusLg * (scheme.rate_per_liter || 200)));
    } else {
      estGajiOp = Math.round(sumPenjualanPlusLg * (scheme.rate_per_liter || 200));
    }

    const gajiMode = $('#bdg-gaji-mode').val();
    if (gajiMode === 'auto') {
      $('#bdg-gaji-op').val(estGajiOp).prop('readonly', true);
    } else {
      $('#bdg-gaji-op').prop('readonly', false);
    }

    const gajiOpBase = parseNum($('#bdg-gaji-op').val());
    const thrOp = parseNum($('#bdg-thr-op').val());
    const gajiAdmin = parseNum($('#bdg-gaji-admin').val());
    const totalBiaya = Math.round(sumBiayaHarian + gajiOpBase + thrOp + gajiAdmin);
    const labaBersih = Math.round(totalLabaKotor - totalBiaya);

    const alokasiPct = parseNum($('#bdg-alokasi-pct').val());
    const alokasiModal = labaBersih > 0 ? Math.round(labaBersih * (alokasiPct / 100)) : 0;
    const saldoDibagi = Math.round(labaBersih - alokasiModal);

    const bungaBank = parseNum($('#bdg-bunga-bank').val());
    const pajakBank = parseNum($('#bdg-pajak-bank').val());
    const penyusutanRugi = labaBersih < 0 ? labaBersih : 0;
    const modalAkhir = Math.round(openModal + penyusutanRugi - pajakBank + alokasiModal + bungaBank);
    const sisaDoKl = openDoKl + (sumBeliDo / 1000) - (sumDatang / 1000);

    $('#bdg-kpi-liter').text(fmtNum(sumLiter, 2) + ' ℓ');
    $('#bdg-kpi-omset').text(fmtRp(sumOmset));
    $('#bdg-kpi-lk').text(fmtRp(totalLabaKotor));
    $('#bdg-kpi-lg').text('L/G: ' + (sumLg > 0 ? '+' : '') + fmtNum(sumLg, 2) + ' ℓ');
    $('#bdg-kpi-biaya').text(fmtRp(totalBiaya));
    $('#bdg-kpi-gaji-note').text('Gaji+THR: ' + fmtRp(gajiOpBase + thrOp + gajiAdmin));
    $('#bdg-kpi-lb').text(fmtRp(labaBersih));
    $('#bdg-kpi-dibagi').text('Dibagi: ' + fmtRp(saldoDibagi));
    $('#bdg-kpi-modal').text(fmtRp(modalAkhir));
    $('#bdg-kpi-do').text('Sisa DO: ' + fmtNum(sisaDoKl, 2) + ' KL');

    const invBody = $('#bdg-investor-preview');
    invBody.empty();
    const investors = currentContext?.investors || [];
    if (!investors.length) {
      invBody.append('<tr><td colspan="3" class="text-center text-muted">Belum ada investor terdaftar pada Pertashop ini.</td></tr>');
    } else {
      investors.forEach(inv => {
        const share = Math.round(saldoDibagi * (inv.persentase / 100));
        invBody.append(`<tr><td>${inv.nama}</td><td class="text-right">${fmtNum(inv.persentase, 2)}%</td><td class="text-right font-weight-bold">${fmtRp(share)}</td></tr>`);
      });
    }
  }

  function loadContext() {
    const shopId = $('#bdg-shop-id').val();
    const bulanTahun = $('#bdg-bulan-tahun').val();
    if (!shopId || !bulanTahun) return;

    const params = { shop_id: shopId, bulan_tahun: bulanTahun };
    if (editFileId) params.edit_file_id = editFileId;

    $.get(URL_CONTEXT, params, function(res) {
      currentContext = res;
      shiftsPerDay = res.shop.default_shifts_per_day || 1;
      $('#bdg-mode-badge').text(
        res.shop.is_shift_based
          ? 'Mode Cabang Shift (2 Shift/Hari)'
          : 'Mode Reguler (1 Baris/Hari)'
      );

      const banner = $('#bdg-context-banner');
      if (res.saved_grid_input) {
        editFileId = res.existing_file?.id || editFileId;
        banner.removeClass('d-none alert-info').addClass('alert-warning')
          .html(`<strong>Mode Edit Arsip:</strong> Memuat data arsip <strong>${res.period_label}</strong> yang sudah tersimpan. Perubahan akan memperbarui arsip ini.`);
        applyGridInput(res.saved_grid_input);
      } else {
        editFileId = null;
        if (res.previous_archive) {
          banner.removeClass('d-none alert-warning').addClass('alert-info')
            .html(`<strong>Auto-Sambung Aktif:</strong> Saldo awal (Totalisator, Stok, HPP, Modal, Sisa DO) otomatis ditarik dari arsip <strong>${res.previous_archive.label}</strong>.`);
        } else {
          banner.addClass('d-none');
        }
        $('#bdg-skala').val(res.shop.skala || 21.49);
        $('#bdg-open-tot').val(res.opening.totalisator_awal > 0 ? res.opening.totalisator_awal : '');
        $('#bdg-open-stok').val(res.opening.stok_awal > 0 ? res.opening.stok_awal : '');
        $('#bdg-open-hpp').val(res.opening.harga_beli_stok_awal > 0 ? res.opening.harga_beli_stok_awal : '');
        $('#bdg-open-modal').val(res.opening.saldo_awal_modal > 0 ? res.opening.saldo_awal_modal : '');
        $('#bdg-open-do').val(res.opening.sisa_do_awal_kl > 0 ? res.opening.sisa_do_awal_kl : '');
        $('#bdg-open-unsetor').val(res.opening.belum_disetor_awal !== 0 ? res.opening.belum_disetor_awal : '');

        $('#bdg-price-list').empty();
        addPriceRow(
          res.bulan_tahun + '-01',
          res.default_price.harga_beli > 0 ? res.default_price.harga_beli : '',
          res.default_price.harga_jual > 0 ? res.default_price.harga_jual : ''
        );
        $('#bdg-gaji-mode').val('auto');
        $('#bdg-thr-op').val('');
        $('#bdg-gaji-admin').val('');
        $('#bdg-alokasi-pct').val(10);
        $('#bdg-bunga-bank').val('');
        $('#bdg-pajak-bank').val('');
        $('#bdg-kas-kecil').val('');
        $('#bdg-piutang-akhir').val('');
        $('#bdg-real-bank').val('');

        renderEmptyMonth(res.bulan_tahun, shiftsPerDay);
      }
    });
  }

  // Multi-cell Excel Ctrl+V paste support
  $(document).on('paste', '#bdg-grid-body .bdg-cell-input', function(e) {
    const clipboard = (e.originalEvent || e).clipboardData?.getData('text/plain');
    if (!clipboard || (!clipboard.includes('\t') && !clipboard.includes('\n'))) {
      return;
    }
    e.preventDefault();

    const startInput = $(this);
    const startField = startInput.data('field');
    const startColIdx = EDITABLE_FIELDS.indexOf(startField);
    if (startColIdx === -1) return;

    const allRows = $('#bdg-grid-body tr.bdg-row');
    const startRowIdx = allRows.index(startInput.closest('tr'));

    const lines = clipboard.replace(/\r\n/g, '\n').replace(/\r/g, '\n').split('\n');
    if (lines.length && lines[lines.length - 1] === '') lines.pop();

    lines.forEach((line, rOffset) => {
      const targetRow = allRows.eq(startRowIdx + rOffset);
      if (!targetRow.length) return;
      const cells = line.split('\t');
      cells.forEach((val, cOffset) => {
        const fieldName = EDITABLE_FIELDS[startColIdx + cOffset];
        if (!fieldName) return;
        const cleanVal = (fieldName === 'operator' || fieldName === 'ket_pengeluaran')
          ? val.trim()
          : (val.trim() === '' || val.trim() === '-' ? '' : parseNum(val));
        targetRow.find(`[data-field="${fieldName}"]`).val(cleanVal);
      });
    });

    recalculateAll();
  });

  $(document).on('input change', '.bdg-recalc, #bdg-grid-body .bdg-cell-input', function() {
    recalculateAll();
  });

  $('#bdg-shop-id, #bdg-bulan-tahun').on('change', function() {
    editFileId = null;
    loadContext();
  });

  $('#bdg-add-price-row').on('click', function() {
    const bt = $('#bdg-bulan-tahun').val();
    const last = getPriceRules().slice(-1)[0];
    addPriceRow(bt + '-15', last.harga_beli, last.harga_jual);
    recalculateAll();
  });

  $(document).on('click', '.bdg-rm-price', function() {
    if ($('#bdg-price-list .bdg-price-row').length > 1) {
      $(this).closest('.bdg-price-row').remove();
      recalculateAll();
    }
  });

  $(document).on('click', '.bdg-add-shift', function() {
    const tr = $(this).closest('tr');
    const dateStr = tr.attr('data-date');
    const curShift = parseInt(tr.find('[data-field="shift_ke"]').val() || '1', 10);
    tr.after(buildRowHtml({ tanggal: dateStr, shift_ke: curShift + 1 }));
    recalculateAll();
  });

  $(document).on('click', '.bdg-del-row', function() {
    if ($('#bdg-grid-body tr.bdg-row').length > 1) {
      $(this).closest('tr').remove();
      recalculateAll();
    }
  });

  $('#bdg-toggle-shift-mode').on('click', function() {
    shiftsPerDay = shiftsPerDay === 1 ? 2 : 1;
    renderEmptyMonth($('#bdg-bulan-tahun').val(), shiftsPerDay);
  });

  $('#bdg-clear-grid').on('click', function() {
    if (!confirm('Kosongkan semua angka di tabel input harian?')) return;
    $('#bdg-grid-body .bdg-cell-input').not('[data-field="shift_ke"]').val('');
    recalculateAll();
  });

  $('#bdg-btn-download-tpl').on('click', function() {
    const shopId = $('#bdg-shop-id').val();
    const bt = $('#bdg-bulan-tahun').val();
    window.location.href = `${URL_DOWNLOAD_TPL}?shop_id=${encodeURIComponent(shopId)}&bulan_tahun=${encodeURIComponent(bt)}`;
  });

  $('#bdg-btn-import-tpl').on('click', function() {
    $('#bdg-import-file').val('').click();
  });

  $('#bdg-import-file').on('change', function() {
    const f = this.files[0];
    if (!f) return;
    const fd = new FormData();
    fd.append('_token', CSRF);
    fd.append('shop_id', $('#bdg-shop-id').val());
    fd.append('bulan_tahun', $('#bdg-bulan-tahun').val());
    fd.append('template_file', f);

    $.ajax({
      url: URL_IMPORT_TPL,
      method: 'POST',
      data: fd,
      processData: false,
      contentType: false,
      success: function(res) {
        if (res.grid_input) {
          applyGridInput(res.grid_input);
          alert(`Template Excel berhasil dibaca (${res.row_count} baris). Silakan cek pratinjau lalu klik Simpan.`);
        }
      },
      error: function(xhr) {
        alert('Gagal import template: ' + (xhr.responseJSON?.message || 'Format file tidak sesuai'));
      }
    });
  });

  $('#bdg-btn-save').on('click', function() {
    const btn = $(this);
    const rows = [];
    $('#bdg-grid-body tr.bdg-row').each(function() {
      const tr = $(this);
      const rowObj = {
        tanggal: tr.attr('data-date'),
        shift_ke: parseInt(tr.find('[data-field="shift_ke"]').val() || '1', 10),
      };
      EDITABLE_FIELDS.forEach(f => {
        const raw = tr.find(`[data-field="${f}"]`).val();
        rowObj[f] = (f === 'operator' || f === 'ket_pengeluaran') ? (raw || '') : parseNum(raw);
      });
      rows.push(rowObj);
    });

    const payload = {
      _token: CSRF,
      shop_id: $('#bdg-shop-id').val(),
      bulan_tahun: $('#bdg-bulan-tahun').val(),
      edit_file_id: editFileId,
      skala: parseNum($('#bdg-skala').val()),
      opening: {
        totalisator_awal: parseNum($('#bdg-open-tot').val()),
        stok_awal: parseNum($('#bdg-open-stok').val()),
        harga_beli_stok_awal: parseNum($('#bdg-open-hpp').val()),
        saldo_awal_modal: parseNum($('#bdg-open-modal').val()),
        sisa_do_awal_kl: parseNum($('#bdg-open-do').val()),
        belum_disetor_awal: parseNum($('#bdg-open-unsetor').val()),
      },
      price_segments_input: getPriceRules(),
      rows: rows,
      monthly: {
        gaji_operator_mode: $('#bdg-gaji-mode').val(),
        gaji_operator_manual: parseNum($('#bdg-gaji-op').val()),
        thr_operator: parseNum($('#bdg-thr-op').val()),
        gaji_admin: parseNum($('#bdg-gaji-admin').val()),
        alokasi_modal_persen: parseNum($('#bdg-alokasi-pct').val()),
        bunga_bank: parseNum($('#bdg-bunga-bank').val()),
        pajak_bank: parseNum($('#bdg-pajak-bank').val()),
        kas_kecil: parseNum($('#bdg-kas-kecil').val()),
        piutang_akhir: parseNum($('#bdg-piutang-akhir').val()),
        real_uang_bank: parseNum($('#bdg-real-bank').val()),
      },
    };

    btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i>Menyimpan...');
    $.ajax({
      url: URL_SAVE,
      method: 'POST',
      contentType: 'application/json',
      headers: { 'X-CSRF-TOKEN': CSRF },
      data: JSON.stringify(payload),
      success: function(res) {
        editFileId = res.id;
        $('#bdg-save-result').removeClass('d-none').html(`
          <div class="d-flex flex-wrap justify-content-between align-items-center" style="gap:10px;">
            <div>
              <strong>${res.message}</strong><br>
              <small>Laba Kotor: <strong>${fmtRp(res.summary.total_laba_kotor_rp)}</strong> | Laba Bersih: <strong>${fmtRp(res.summary.laba_operasional_bersih_rp)}</strong> | Modal Akhir: <strong>${fmtRp(res.modal_kerja.saldo_akhir_modal_rp)}</strong></small>
            </div>
            <div class="d-flex flex-wrap" style="gap:6px;">
              <a href="${res.show_url}" class="btn btn-sm btn-dark">Buka Laporan</a>
              <a href="${res.pdf_url}" class="btn btn-sm btn-danger">Unduh PDF</a>
              <a href="${res.excel_url}" class="btn btn-sm btn-success">Unduh Excel</a>
            </div>
          </div>
        `);
      },
      error: function(xhr) {
        alert('Gagal menyimpan: ' + (xhr.responseJSON?.message || 'Periksa kembali input Anda.'));
      },
      complete: function() {
        btn.prop('disabled', false).html('<i class="fas fa-save mr-1"></i>Simpan Arsip Backdate');
      }
    });
  });

  window.bdGridLoadArchive = window.openGridForArchive = function(shopId, bulanTahun, fileId) {
    $('#bdg-shop-id').val(shopId);
    $('#bdg-bulan-tahun').val(bulanTahun);
    editFileId = fileId || null;
    if (typeof window.switchBackdateTab === 'function') {
      window.switchBackdateTab('grid');
    }
    loadContext();
    window.scrollTo({ top: 0, behavior: 'smooth' });
  };

  $(document).ready(function() {
    if ($('#bdg-shop-id').length) {
      const params = new URLSearchParams(window.location.search);
      if (params.get('edit_file_id') && params.get('shop_id') && params.get('bulan_tahun')) {
        window.bdGridLoadArchive(parseInt(params.get('shop_id'), 10), params.get('bulan_tahun'), parseInt(params.get('edit_file_id'), 10));
      } else {
        loadContext();
      }
    }
  });
})();
</script>
@endpush
