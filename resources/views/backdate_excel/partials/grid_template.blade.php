<style>
  #bdg-workspace a[href],
  #bdg-workspace button:not(:disabled),
  #bdg-workspace select:not(:disabled),
  #bdg-workspace summary,
  #bdg-workspace label[for] {
    cursor: pointer;
  }
  #bdg-workspace button:disabled,
  #bdg-workspace input:disabled,
  #bdg-workspace select:disabled {
    cursor: not-allowed;
    opacity: 0.65;
  }
  #bdg-workspace button:focus-visible,
  #bdg-workspace a:focus-visible,
  #bdg-workspace select:focus-visible,
  #bdg-workspace input:focus-visible,
  #bdg-workspace textarea:focus-visible,
  #bdg-workspace summary:focus-visible {
    outline: 2px solid #047857;
    outline-offset: 2px;
  }
  .bdg-toolbar {
    background: #14261b;
    color: #ffffff;
    border-radius: 12px;
    padding: 14px 16px;
    border-bottom: 3px solid #047857;
  }
  .bdg-toolbar label {
    font-size: 12px;
    color: #a7f3d0;
    font-weight: 700;
    margin-bottom: 4px;
    display: block;
  }
  .bdg-toolbar .form-control {
    min-height: 44px;
    border-radius: 8px;
    border: 1px solid #335240;
    font-size: 13px;
    font-weight: 600;
    color: #0f172a;
    background: #ffffff;
  }
  .bdg-btn-bar {
    min-height: 44px;
    padding: 8px 14px;
    border-radius: 8px;
    font-size: 13px;
    font-weight: 700;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
    transition: background-color 150ms ease, border-color 150ms ease, color 150ms ease;
  }
  .bdg-btn-emerald {
    background: #047857;
    color: #ffffff;
    border: 1px solid #34d399;
  }
  .bdg-btn-emerald:hover {
    background: #065f46;
    color: #ffffff;
  }
  .bdg-btn-ghost {
    background: #1e3728;
    color: #ffffff;
    border: 1px solid #436852;
  }
  .bdg-btn-ghost:hover {
    background: #284936;
    color: #ffffff;
  }
  .bdg-btn-sub {
    min-height: 38px;
    padding: 6px 12px;
    border-radius: 8px;
    font-size: 12.5px;
    font-weight: 600;
    border: 1px solid #cbd5e1;
    background: #ffffff;
    color: #0f172a;
    display: inline-flex;
    align-items: center;
    gap: 5px;
    transition: background-color 150ms ease, border-color 150ms ease;
  }
  .bdg-btn-sub:hover {
    background: #f1f5f9;
    border-color: #94a3b8;
  }
  .bdg-btn-sub.active {
    background: #14261b;
    color: #ffffff;
    border-color: #14261b;
  }
  .bdg-live-strip {
    display: grid;
    grid-template-columns: repeat(6, minmax(0, 1fr));
    gap: 10px;
  }
  @media (max-width: 1199px) {
    .bdg-live-strip {
      grid-template-columns: repeat(3, minmax(0, 1fr));
    }
  }
  @media (max-width: 640px) {
    .bdg-live-strip {
      grid-template-columns: repeat(2, minmax(0, 1fr));
    }
  }
  .bdg-kpi {
    background: #ffffff;
    border: 1px solid #cbd5e1;
    border-radius: 10px;
    padding: 10px 12px;
    font-variant-numeric: tabular-nums;
  }
  .bdg-kpi-primary {
    background: #f4f6f3;
    border-color: #047857;
    border-width: 1.5px;
  }
  .bdg-kpi-label {
    font-size: 12px;
    font-weight: 700;
    color: #475569;
  }
  .bdg-kpi-val {
    font-size: 16.5px;
    font-weight: 800;
    color: #0f172a;
    margin-top: 2px;
    line-height: 1.25;
  }
  .bdg-kpi-sub {
    font-size: 11.5px;
    color: #334155;
    margin-top: 2px;
  }
  .bdg-sheet-tabs {
    display: flex;
    flex-wrap: wrap;
    gap: 4px;
    background: #e2e8f0;
    padding: 5px;
    border-radius: 10px;
  }
  .bdg-sheet-tab {
    min-height: 44px;
    padding: 8px 14px;
    border: 1px solid transparent;
    border-radius: 7px;
    background: transparent;
    color: #1e293b;
    font-size: 13px;
    font-weight: 700;
    display: inline-flex;
    align-items: center;
    gap: 7px;
    transition: background-color 150ms ease, color 150ms ease;
  }
  .bdg-sheet-tab:hover {
    background: #f8fafc;
  }
  .bdg-sheet-tab.active {
    background: #14261b;
    color: #ffffff;
    border-color: #047857;
  }
  .bdg-sheet-tag {
    font-size: 11px;
    font-weight: 700;
    padding: 2px 6px;
    border-radius: 5px;
    background: #cbd5e1;
    color: #0f172a;
  }
  .bdg-sheet-tab.active .bdg-sheet-tag {
    background: #047857;
    color: #ffffff;
  }
  .bdg-card {
    background: #ffffff;
    border: 1px solid #cbd5e1;
    border-radius: 12px;
    padding: 14px 16px;
  }
  .bdg-section-title {
    font-size: 15px;
    font-weight: 700;
    color: #14261b;
    margin: 0;
  }
  .bdg-table-wrap {
    max-height: 580px;
    overflow: auto;
    border: 1px solid #94a3b8;
    border-radius: 8px;
    background: #ffffff;
  }
  .bdg-grid {
    border-collapse: separate;
    border-spacing: 0;
    width: max-content;
    min-width: 100%;
    font-size: 12.5px;
    font-variant-numeric: tabular-nums;
  }
  .bdg-grid thead th {
    position: sticky;
    top: 0;
    z-index: 4;
    background: #14261b;
    color: #ffffff;
    font-weight: 700;
    font-size: 11.5px;
    padding: 8px 7px;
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
    background: #3b2818;
    color: #fde68a;
  }
  .bdg-grid thead th.bdg-col-setor {
    background: #1e293b;
    color: #e2e8f0;
  }
  .bdg-grid thead th.bdg-col-req {
    background: #92400e;
    color: #fef3c7;
    border-bottom: 2px solid #f59e0b;
  }
  .bdg-grid td.bdg-td-req {
    background-color: #fffbeb !important;
  }
  .bdg-grid tbody tr.bdg-row-active td.bdg-td-req {
    background-color: #fef3c7 !important;
  }
  .bdg-input-req {
    background-color: #fffbeb !important;
    border-color: #fcd34d !important;
  }
  .bdg-legend {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 12px;
    font-size: 12px;
    color: #334155;
    margin-bottom: 8px;
  }
  .bdg-legend-item {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    font-weight: 600;
  }
  .bdg-legend-swatch {
    width: 14px;
    height: 14px;
    border-radius: 3px;
    border: 1px solid #94a3b8;
    display: inline-block;
  }
  .bdg-grid td {
    padding: 2px 4px;
    border-right: 1px solid #cbd5e1;
    border-bottom: 1px solid #e2e8f0;
    vertical-align: middle;
    white-space: nowrap;
  }
  .bdg-grid tbody tr:nth-child(even) td {
    background-color: #fbfdfb;
  }
  .bdg-grid tbody tr.bdg-row-active td {
    background-color: #f0fdf4;
  }
  .bdg-grid td.bdg-sticky-1 {
    position: sticky;
    left: 0;
    z-index: 2;
    background: #f1f5f9;
    color: #0f172a;
    font-weight: 700;
    padding: 4px 8px;
    min-width: 98px;
  }
  .bdg-grid thead th.bdg-sticky-1 {
    left: 0;
    z-index: 6;
  }
  .bdg-grid tfoot td {
    position: sticky;
    bottom: 0;
    z-index: 3;
    background: #e2e8f0;
    color: #0f172a;
    font-weight: 700;
    padding: 7px 7px;
    border-top: 2px solid #14261b;
    border-right: 1px solid #cbd5e1;
    text-align: right;
  }
  .bdg-grid tfoot tr.bdg-foot-avg td {
    background: #f8fafc;
    font-weight: 600;
    color: #334155;
    border-top: 1px solid #94a3b8;
  }
  .bdg-grid td.bdg-calc {
    background: #f4f6f3 !important;
    color: #0f172a;
    text-align: right;
    padding: 4px 8px;
    font-weight: 600;
  }
  .bdg-grid td.bdg-calc-neg {
    color: #b91c1c !important;
    background: #fef2f2 !important;
  }
  .bdg-grid td.bdg-calc-pos {
    color: #047857 !important;
    background: #ecfdf5 !important;
  }
  .bdg-cell-input {
    width: 92px;
    min-height: 32px;
    border: 1px solid transparent;
    background: transparent;
    color: #0f172a;
    padding: 4px 6px;
    text-align: right;
    font-size: 12.5px;
    font-variant-numeric: tabular-nums;
    border-radius: 4px;
  }
  .bdg-cell-input.bdg-w-xs { width: 48px; text-align: center; }
  .bdg-cell-input.bdg-w-sm { width: 72px; }
  .bdg-cell-input.bdg-w-md { width: 100px; }
  .bdg-cell-input.bdg-w-lg { width: 145px; text-align: left; }
  .bdg-cell-input:focus {
    border-color: #047857;
    background: #ffffff;
    box-shadow: 0 0 0 2px rgba(4, 120, 87, 0.2);
  }
  .bdg-hide-col {
    display: none !important;
  }

  /* Formal Excel Sheet Paper Styling for Tabs 2 to 5 */
  .bdg-paper {
    background: #ffffff;
    border: 1px solid #94a3b8;
    border-radius: 12px;
    padding: 22px 24px;
    color: #0f172a;
    font-variant-numeric: tabular-nums;
  }
  @media (max-width: 640px) {
    .bdg-paper {
      padding: 14px 12px;
    }
  }
  .bdg-doc-head {
    text-align: center;
    border-bottom: 3px double #0f172a;
    padding-bottom: 10px;
    margin-bottom: 16px;
  }
  .bdg-doc-title {
    font-size: 16px;
    font-weight: 800;
    color: #0f172a;
    margin: 0 0 2px 0;
  }
  .bdg-doc-sub {
    font-size: 13px;
    font-weight: 700;
    color: #1e293b;
    margin: 0 0 2px 0;
  }
  .bdg-doc-corp {
    font-size: 12.5px;
    font-weight: 800;
    color: #0f172a;
    margin: 0;
  }
  .bdg-formal-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 12.5px;
  }
  .bdg-formal-table th,
  .bdg-formal-table td {
    padding: 6px 8px;
    border: 1px solid #cbd5e1;
    vertical-align: middle;
  }
  .bdg-formal-table thead th {
    background: #14261b;
    color: #ffffff;
    font-weight: 700;
    font-size: 11.5px;
    white-space: nowrap;
  }
  .bdg-formal-table tr.bdg-tr-sum td {
    background: #e2e8f0;
    font-weight: 700;
    border-top: 2px solid #0f172a;
  }
  .bdg-formal-table tr.bdg-tr-highlight td {
    background: #ecfdf5;
    font-weight: 800;
    color: #065f46;
    border-top: 2px solid #047857;
  }
  .bdg-seg-box {
    border: 1.5px solid #64748b;
    border-radius: 8px;
    padding: 14px 16px;
    margin-bottom: 16px;
    background: #ffffff;
  }
  .bdg-modal-backdrop {
    position: fixed;
    inset: 0;
    background: rgba(15, 23, 42, 0.6);
    z-index: 1055;
    display: none;
    align-items: center;
    justify-content: center;
    padding: 16px;
  }
  .bdg-modal-backdrop.open {
    display: flex;
  }
  .bdg-modal-dialog {
    background: #ffffff;
    border: 1px solid #94a3b8;
    border-radius: 12px;
    max-width: 760px;
    width: 100%;
    max-height: 90vh;
    overflow-y: auto;
    padding: 20px;
  }
  @media (prefers-reduced-motion: reduce) {
    .bdg-btn-bar,
    .bdg-btn-sub,
    .bdg-sheet-tab {
      transition: none;
    }
  }
</style>

<div id="bdg-workspace">
  {{-- Top Control Bar --}}
  <div class="bdg-toolbar mb-3">
    <div class="row align-items-end">
      <div class="col-12 col-md-3 mb-2 mb-md-0">
        <label for="bdg-shop-id">Pertashop</label>
        <select id="bdg-shop-id" class="form-control">
          @foreach($shops as $s)
            <option value="{{ $s->id }}" {{ (int) request('shop_id', $shops->first()?->id) === (int) $s->id ? 'selected' : '' }}>
              {{ $s->nama }} ({{ $s->kode }})
            </option>
          @endforeach
        </select>
      </div>
      <div class="col-12 col-sm-6 col-md-2 mb-2 mb-md-0">
        <label for="bdg-bulan-tahun">Periode Bulan</label>
        <input type="month" id="bdg-bulan-tahun" class="form-control" value="{{ request('bulan_tahun', now()->format('Y-m')) }}">
      </div>
      <div class="col-12 col-md-7 d-flex flex-wrap align-items-center justify-content-md-end" style="gap: 8px;">
        <button type="button" id="bdg-btn-smart-paste" class="bdg-btn-bar bdg-btn-ghost" title="Salin blok tabel langsung dari file Excel asli lalu tempel otomatis">
          <i class="fas fa-paste" aria-hidden="true"></i> Tempel dari Excel Asli
        </button>
        <button type="button" id="bdg-btn-import-tpl" class="bdg-btn-bar bdg-btn-ghost" title="Muat data dari file Excel Sales Report asli atau file template .xlsx">
          <i class="fas fa-file-import" aria-hidden="true"></i> Import Excel (.xlsx)
        </button>
        <input type="file" id="bdg-import-file" accept=".xlsx,.xls" style="display:none;" aria-label="Pilih berkas Excel untuk diimpor">
        <button type="button" id="bdg-btn-download-tpl" class="bdg-btn-bar bdg-btn-ghost" title="Unduh template kosong .xlsx untuk bulan ini">
          <i class="fas fa-download" aria-hidden="true"></i> Template .xlsx
        </button>
        <button type="button" id="bdg-btn-save" class="bdg-btn-bar bdg-btn-emerald">
          <i class="fas fa-save" aria-hidden="true"></i> Simpan Arsip Backdate
        </button>
      </div>
    </div>
  </div>

  {{-- Status Auto-Sambung, Loading & Error States --}}
  <div id="bdg-context-banner" class="alert alert-info py-2 px-3 mb-3 d-none" role="status" style="font-size: 13px; border-radius: 8px;"></div>
  <div id="bdg-save-result" class="alert alert-success mb-3 d-none" role="status" style="border-radius: 10px;"></div>

  {{-- Live Financial Summary Strip (Visible Across All 5 Sheets) --}}
  <div class="bdg-live-strip mb-3" aria-label="Ringkasan hasil komputasi real-time">
    <div class="bdg-kpi">
      <div class="bdg-kpi-label">Penjualan Bersih</div>
      <div class="bdg-kpi-val" id="bdg-kpi-liter">0,00 ℓ</div>
      <div class="bdg-kpi-sub" id="bdg-kpi-omset">Omset: Rp 0</div>
    </div>
    <div class="bdg-kpi">
      <div class="bdg-kpi-label">Losses / Gain</div>
      <div class="bdg-kpi-val" id="bdg-kpi-lg-val">0,00 ℓ</div>
      <div class="bdg-kpi-sub" id="bdg-kpi-lg-rp">Valuasi: Rp 0</div>
    </div>
    <div class="bdg-kpi">
      <div class="bdg-kpi-label">Laba Kotor (Hal 1)</div>
      <div class="bdg-kpi-val" style="color: #047857;" id="bdg-kpi-lk">Rp 0</div>
      <div class="bdg-kpi-sub" id="bdg-kpi-seg-info">1 segmen harga</div>
    </div>
    <div class="bdg-kpi">
      <div class="bdg-kpi-label">Total Biaya (Hal 2)</div>
      <div class="bdg-kpi-val" style="color: #b45309;" id="bdg-kpi-biaya">Rp 0</div>
      <div class="bdg-kpi-sub" id="bdg-kpi-gaji-note">Gaji + Harian</div>
    </div>
    <div class="bdg-kpi bdg-kpi-primary">
      <div class="bdg-kpi-label">Laba Bersih (Hal 2)</div>
      <div class="bdg-kpi-val" id="bdg-kpi-lb">Rp 0</div>
      <div class="bdg-kpi-sub" id="bdg-kpi-dibagi">Bagi 90%: Rp 0</div>
    </div>
    <div class="bdg-kpi">
      <div class="bdg-kpi-label">Modal Akhir (Hal 3)</div>
      <div class="bdg-kpi-val" id="bdg-kpi-modal">Rp 0</div>
      <div class="bdg-kpi-sub" id="bdg-kpi-do">Sisa DO: 0,00 KL</div>
    </div>
  </div>

  {{-- Excel-Like Multi-Sheet Tabs: 1 Mandatory Input Sheet + 4 Auto-Computed Official Sheets --}}
  <div class="bdg-sheet-tabs mb-3" role="tablist" aria-label="Lembar kerja workbook backdate">
    <button type="button" class="bdg-sheet-tab active" role="tab" aria-selected="true" data-sheet="input" id="bdg-tab-btn-input">
      <span>1. Input Data Wajib</span>
      <span class="bdg-sheet-tag">Isi di Sini</span>
    </button>
    <button type="button" class="bdg-sheet-tab" role="tab" aria-selected="false" data-sheet="rekap" id="bdg-tab-btn-rekap">
      <span>2. Sheet Rekap Harian</span>
      <span class="bdg-sheet-tag">Otomatis</span>
    </button>
    <button type="button" class="bdg-sheet-tab" role="tab" aria-selected="false" data-sheet="hal1" id="bdg-tab-btn-hal1">
      <span>3. Stok &amp; Laba Kotor</span>
      <span class="bdg-sheet-tag">Otomatis</span>
    </button>
    <button type="button" class="bdg-sheet-tab" role="tab" aria-selected="false" data-sheet="hal2" id="bdg-tab-btn-hal2">
      <span>4. Laba Bersih &amp; Bagi Hasil</span>
      <span class="bdg-sheet-tag">Otomatis</span>
    </button>
    <button type="button" class="bdg-sheet-tab" role="tab" aria-selected="false" data-sheet="hal3" id="bdg-tab-btn-hal3">
      <span>5. Posisi Modal Kerja</span>
      <span class="bdg-sheet-tag">Otomatis</span>
    </button>
  </div>

  {{-- SHEET 1: MANDATORY DATA INPUT ONLY --}}
  <div id="bdg-sheet-input" class="bdg-sheet-pane" role="tabpanel" aria-labelledby="bdg-tab-btn-input">
    <div class="row mb-3">
      {{-- Saldo Awal Periode --}}
      <div class="col-lg-7 mb-3 mb-lg-0">
        <div class="bdg-card h-100">
          <div class="d-flex flex-wrap justify-content-between align-items-center mb-2" style="gap: 8px;">
            <h2 class="bdg-section-title">A. Saldo Awal Periode (Otomatis Estafet Bulan Lalu)</h2>
            <span id="bdg-mode-badge" class="badge badge-light border px-2 py-1" style="font-size: 11.5px; color: #14261b;">Memuat cabang...</span>
          </div>
          <div class="row">
            <div class="col-6 col-md-3 mb-2">
              <label for="bdg-open-tot" class="small font-weight-bold mb-1">Tot. Awal Tgl 1 <span class="text-warning">*</span></label>
              <input type="text" inputmode="decimal" id="bdg-open-tot" class="form-control form-control-sm bdg-recalc bdg-input-req" placeholder="0">
            </div>
            <div class="col-6 col-md-3 mb-2">
              <label for="bdg-open-stik-cm" class="small font-weight-bold mb-1">Stik Awal (cm, bantu)</label>
              <input type="text" inputmode="decimal" id="bdg-open-stik-cm" class="form-control form-control-sm" placeholder="Ketik cm -> ℓ">
            </div>
            <div class="col-6 col-md-3 mb-2">
              <label for="bdg-open-stok" class="small font-weight-bold mb-1">Stok Awal (ℓ) <span class="text-warning">*</span></label>
              <input type="text" inputmode="decimal" id="bdg-open-stok" class="form-control form-control-sm bdg-recalc bdg-input-req" placeholder="0">
            </div>
            <div class="col-6 col-md-3 mb-2">
              <label for="bdg-open-hpp" class="small font-weight-bold mb-1">HPP Stok Awal (Rp/ℓ)</label>
              <input type="text" inputmode="decimal" id="bdg-open-hpp" class="form-control form-control-sm bdg-recalc" placeholder="Sama harga beli">
            </div>
            <div class="col-6 col-md-3 mb-2 mb-md-0">
              <label for="bdg-skala" class="small font-weight-bold mb-1">Skala Tangki (ℓ/cm)</label>
              <input type="text" inputmode="decimal" id="bdg-skala" class="form-control form-control-sm bdg-recalc" value="21">
            </div>
            <div class="col-6 col-md-3 mb-2 mb-md-0">
              <label for="bdg-open-modal" class="small font-weight-bold mb-1">Saldo Awal Modal (Rp) <span class="text-warning">*</span></label>
              <input type="text" inputmode="decimal" id="bdg-open-modal" class="form-control form-control-sm bdg-recalc bdg-input-req" placeholder="0">
            </div>
            <div class="col-6 col-md-3">
              <label for="bdg-open-do" class="small font-weight-bold mb-1">Sisa DO Awal (KL)</label>
              <input type="text" inputmode="decimal" id="bdg-open-do" class="form-control form-control-sm bdg-recalc" placeholder="0">
            </div>
            <div class="col-6 col-md-3">
              <label for="bdg-open-unsetor" class="small font-weight-bold mb-1">Blm Disetor Lalu (Rp)</label>
              <input type="text" inputmode="decimal" id="bdg-open-unsetor" class="form-control form-control-sm bdg-recalc" placeholder="0 (minus = kurang)">
            </div>
          </div>
        </div>
      </div>

      {{-- Harga Beli & Harga Jual + Kalkulator Tebus DO 2KL --}}
      <div class="col-lg-5">
        <div class="bdg-card h-100">
          <div class="d-flex justify-content-between align-items-center mb-2">
            <h2 class="bdg-section-title">B. Harga BBM &amp; Tebus DO</h2>
            <button type="button" id="bdg-add-price-row" class="bdg-btn-sub" style="min-height: 34px; padding: 4px 10px;">
              <i class="fas fa-plus text-success" aria-hidden="true"></i> Tambah Ganti Harga
            </button>
          </div>
          <div class="row no-gutters mb-1 px-1" style="font-size: 11px; font-weight: 700; color: #475569;">
            <div class="col-3">Mulai Tgl</div>
            <div class="col-3 pl-1">Tebus 2KL (Bantu)</div>
            <div class="col-3 pl-1">Harga Beli / ℓ</div>
            <div class="col-2 pl-1">Harga Jual</div>
            <div class="col-1"></div>
          </div>
          <div id="bdg-price-list"></div>
          <small class="d-block mt-2" style="font-size: 11.5px; color: #475569;">
            Isi <strong>Tebus 2KL</strong> (contoh: <code>22752586</code>) untuk menghitung otomatis Harga Beli per liter (<code>÷ 2000</code>), atau ketik langsung Harga Beli dan Harga Jual.
          </small>
        </div>
      </div>
    </div>

    {{-- Tabel Input Harian Data Wajib --}}
    <div class="bdg-card mb-3">
      <div class="d-flex flex-wrap justify-content-between align-items-center mb-2" style="gap: 8px;">
        <div>
          <h2 class="bdg-section-title">C. Tabel Input Harian (Hanya Isi Kolom Wajib, Sisanya Otomatis)</h2>
          <small style="font-size: 12px; color: #475569;">
            Tekan <code>Enter</code> untuk turun baris cepat, <code>Ctrl+V</code> per kolom dari Excel, <code>Ctrl+Z</code> Undo / <code>Ctrl+Y</code> Redo, atau ketik rumus langsung seperti <code>=65.57*200+30*200</code>.
          </small>
        </div>
        <div class="d-flex flex-wrap align-items-center" style="gap: 6px;">
          <button type="button" id="bdg-undo-btn" class="bdg-btn-sub" disabled title="Undo perubahan terakhir (Ctrl+Z)" style="opacity: 0.5;">
            <i class="fas fa-undo mr-1" aria-hidden="true"></i>Undo
          </button>
          <button type="button" id="bdg-redo-btn" class="bdg-btn-sub" disabled title="Redo perubahan (Ctrl+Y / Ctrl+Shift+Z)" style="opacity: 0.5;">
            <i class="fas fa-redo mr-1" aria-hidden="true"></i>Redo
          </button>
          <button type="button" id="bdg-btn-col-compact" class="bdg-btn-sub active" title="Tampilkan kolom wajib + 9 komponen biaya tetap">
            Mode Standar (Wajib + Biaya)
          </button>
          <button type="button" id="bdg-btn-col-full" class="bdg-btn-sub" title="Tampilkan kolom opsional tambahan (Tot. Awal, Keluar Lain, Hutang Bakulan, Piutang)">
            Semua Kolom (Dengan Opsional)
          </button>
          <button type="button" id="bdg-copy-datang-to-do" class="bdg-btn-sub" title="Isi kolom Beli DO otomatis menyamakan nilai Terima BBM yang masih kosong">
            Samakan Beli DO = Terima
          </button>
          <button type="button" id="bdg-toggle-shift-mode" class="bdg-btn-sub">
            Ubah 1/2 Shift
          </button>
          <button type="button" id="bdg-clear-grid" class="bdg-btn-sub" style="color: #b91c1c; border-color: #fecaca;">
            Kosongkan Tabel
          </button>
        </div>
      </div>

      <div class="bdg-legend">
        <span class="bdg-legend-item"><span class="bdg-legend-swatch" style="background:#fef3c7; border-color:#f59e0b;"></span> Wajib Diisi (Input Super Admin)</span>
        <span class="bdg-legend-item"><span class="bdg-legend-swatch" style="background:#ffffff;"></span> Opsional / Pengeluaran Harian</span>
        <span class="bdg-legend-item"><span class="bdg-legend-swatch" style="background:#e2e8f0;"></span> Dihitung Otomatis Sistem</span>
      </div>

      <div class="bdg-table-wrap">
        <table class="bdg-grid" id="bdg-grid-table">
          <thead>
            <tr>
              <th class="bdg-sticky-1">Tanggal</th>
              <th class="bdg-shift-col bdg-hide-col">Shift</th>
              <th class="bdg-shift-col bdg-hide-col">Operator</th>
              <th class="bdg-opt-col bdg-hide-col">Tot. Awal</th>
              <th class="bdg-col-req">Tot. Akhir *</th>
              <th class="bdg-col-req">Test Pump *</th>
              <th class="bdg-opt-col bdg-hide-col">Keluar Lain</th>
              <th class="bdg-col-req">Beli DO (ℓ) *</th>
              <th class="bdg-col-req">Terima BBM (ℓ) *</th>
              <th class="bdg-col-req">Stik Akhir (cm) *</th>
              <th class="bdg-col-calc">Jual (ℓ)</th>
              <th class="bdg-col-calc">Omset (Rp)</th>
              <th class="bdg-col-calc">Stok Aktual</th>
              <th class="bdg-col-calc">Losses / Gain</th>
              <th class="bdg-col-exp">Biaya Curah</th>
              <th class="bdg-col-exp">Listrik</th>
              <th class="bdg-col-exp">PDAM / Air Bersih</th>
              <th class="bdg-col-exp">Internet</th>
              <th class="bdg-col-exp">Fotocopy &amp; ATK</th>
              <th class="bdg-col-exp">Cashback</th>
              <th class="bdg-col-exp">Biaya Transfer</th>
              <th class="bdg-col-exp">Asuransi</th>
              <th class="bdg-col-exp">Lain2</th>
              <th class="bdg-col-exp">Keterangan Biaya</th>
              <th class="bdg-col-calc">Tot. Biaya</th>
              <th class="bdg-col-setor bdg-opt-col bdg-hide-col">Hutang Bakulan</th>
              <th class="bdg-col-req">Setor Tunai *</th>
              <th class="bdg-col-req">Setor Transfer *</th>
              <th class="bdg-col-req">Setor QRIS *</th>
              <th class="bdg-col-setor bdg-opt-col bdg-hide-col">Piutang</th>
              <th class="bdg-col-setor">Baris</th>
            </tr>
          </thead>
          <tbody id="bdg-grid-body"></tbody>
          <tfoot id="bdg-grid-foot"></tfoot>
        </table>
      </div>
    </div>

    {{-- Parameter Bulanan (Otomatis + Opsi Override) --}}
    <div class="bdg-card mb-3">
      <div class="d-flex flex-wrap justify-content-between align-items-center mb-2" style="gap: 8px;">
        <h2 class="bdg-section-title">D. Parameter Bulanan: Gaji, Bank &amp; Penyesuaian Modal</h2>
        <small style="font-size: 12px; color: #475569;">Gaji operator terhitung otomatis dari skema cabang, ubah ke Manual hanya jika ada penyesuaian slip khusus.</small>
      </div>
      <div class="row">
        <div class="col-6 col-md-2 mb-2">
          <label for="bdg-gaji-mode" class="small font-weight-bold mb-1">Mode Gaji Opr</label>
          <select id="bdg-gaji-mode" class="form-control form-control-sm bdg-recalc">
            <option value="auto">Otomatis Skema</option>
            <option value="manual">Input Manual</option>
          </select>
        </div>
        <div class="col-6 col-md-2 mb-2">
          <label for="bdg-gaji-op" class="small font-weight-bold mb-1">Gaji Operator (Rp)</label>
          <input type="text" inputmode="decimal" id="bdg-gaji-op" class="form-control form-control-sm bdg-recalc" value="0" readonly>
        </div>
        <div class="col-6 col-md-2 mb-2">
          <label for="bdg-thr-op" class="small font-weight-bold mb-1">THR / Bonus Opr</label>
          <input type="text" inputmode="decimal" id="bdg-thr-op" class="form-control form-control-sm bdg-recalc" placeholder="0">
        </div>
        <div class="col-6 col-md-2 mb-2">
          <label for="bdg-gaji-admin" class="small font-weight-bold mb-1">
            Gaji Admin
            <button type="button" id="bdg-fill-admin-500" class="btn btn-link p-0 ml-1" style="font-size:11px; font-weight:700; color:#047857;">(Isi 500rb)</button>
          </label>
          <input type="text" inputmode="decimal" id="bdg-gaji-admin" class="form-control form-control-sm bdg-recalc" placeholder="0">
        </div>
        <div class="col-6 col-md-2 mb-2">
          <label for="bdg-alokasi-pct" class="small font-weight-bold mb-1">Alokasi Modal (%)</label>
          <input type="text" inputmode="decimal" id="bdg-alokasi-pct" class="form-control form-control-sm bdg-recalc" value="10">
        </div>
        <div class="col-6 col-md-2 mb-2">
          <label for="bdg-laba-lalu" class="small font-weight-bold mb-1">Laba Lalu Blm Dibagi</label>
          <input type="text" inputmode="decimal" id="bdg-laba-lalu" class="form-control form-control-sm bdg-recalc" placeholder="0">
        </div>
        <div class="col-6 col-md-3 mb-2 mb-md-0">
          <label for="bdg-bunga-bank" class="small font-weight-bold mb-1">Bunga Bank (+)</label>
          <input type="text" inputmode="decimal" id="bdg-bunga-bank" class="form-control form-control-sm bdg-recalc" placeholder="0">
        </div>
        <div class="col-6 col-md-3 mb-2 mb-md-0">
          <label for="bdg-pajak-bank" class="small font-weight-bold mb-1">Pajak &amp; Adm Bank (-)</label>
          <input type="text" inputmode="decimal" id="bdg-pajak-bank" class="form-control form-control-sm bdg-recalc" placeholder="0">
        </div>
        <div class="col-6 col-md-2">
          <label for="bdg-kas-kecil" class="small font-weight-bold mb-1">Kas Kecil Tunai</label>
          <input type="text" inputmode="decimal" id="bdg-kas-kecil" class="form-control form-control-sm bdg-recalc" placeholder="0">
        </div>
        <div class="col-6 col-md-2">
          <label for="bdg-piutang-akhir" class="small font-weight-bold mb-1">Piutang Akhir</label>
          <input type="text" inputmode="decimal" id="bdg-piutang-akhir" class="form-control form-control-sm bdg-recalc" placeholder="0">
        </div>
        <div class="col-12 col-md-2">
          <label for="bdg-real-bank" class="small font-weight-bold mb-1">Real Uang di Bank</label>
          <input type="text" inputmode="decimal" id="bdg-real-bank" class="form-control form-control-sm bdg-recalc" placeholder="Opsional cek selisih">
        </div>
      </div>
    </div>
  </div>

  {{-- SHEET 2: AUTO-COMPUTED FULL REKAP HARIAN (EXCEL REKAP SHEET) --}}
  <div id="bdg-sheet-rekap" class="bdg-sheet-pane d-none" role="tabpanel" aria-labelledby="bdg-tab-btn-rekap">
    <div class="bdg-paper">
      <div class="bdg-doc-head">
        <h2 class="bdg-doc-title" id="bdg-rekap-title">REKAP OPERASIONAL HARIAN PERTASHOP</h2>
        <p class="bdg-doc-sub" id="bdg-rekap-sub">-</p>
        <p class="bdg-doc-corp" id="bdg-rekap-corp">-</p>
      </div>
      <div class="bdg-table-wrap">
        <table class="bdg-formal-table" id="bdg-computed-rekap-table">
          <thead>
            <tr>
              <th>Tgl</th>
              <th>Operator</th>
              <th class="text-right">Tot. Awal</th>
              <th class="text-right">Tot. Akhir</th>
              <th class="text-right">Nozzle (ℓ)</th>
              <th class="text-right">Test Pump</th>
              <th class="text-right">Aktual Jual (ℓ)</th>
              <th class="text-right">Harga Jual</th>
              <th class="text-right">Aktual Jual (Rp)</th>
              <th class="text-right">Stok Awal</th>
              <th class="text-right">Beli DO</th>
              <th class="text-right">Terima BBM</th>
              <th class="text-right">Stok Teoritis</th>
              <th class="text-right">Stik (cm)</th>
              <th class="text-right">Stok Aktual</th>
              <th class="text-right">L/G (ℓ)</th>
              <th class="text-right">L/G (Rp)</th>
              <th class="text-right">Pengeluaran</th>
              <th class="text-right">Pendapatan Bersih</th>
              <th class="text-right">Total Disetor</th>
              <th class="text-right">Selisih Setor</th>
              <th class="text-right">Saldo Blm Disetor</th>
              <th class="text-right">Dasar Komisi (ℓ)</th>
              <th class="text-right">Komisi Opr (Rp)</th>
            </tr>
          </thead>
          <tbody id="bdg-computed-rekap-body"></tbody>
          <tfoot id="bdg-computed-rekap-foot"></tfoot>
        </table>
      </div>
    </div>
  </div>

  {{-- SHEET 3: AUTO-COMPUTED HAL 1 (STOK, PENJUALAN & LABA KOTOR) --}}
  <div id="bdg-sheet-hal1" class="bdg-sheet-pane d-none" role="tabpanel" aria-labelledby="bdg-tab-btn-hal1">
    <div class="bdg-paper" id="bdg-computed-hal1-content"></div>
  </div>

  {{-- SHEET 4: AUTO-COMPUTED HAL 2 (LABA BERSIH & PROFIT SHARING) --}}
  <div id="bdg-sheet-hal2" class="bdg-sheet-pane d-none" role="tabpanel" aria-labelledby="bdg-tab-btn-hal2">
    <div class="bdg-paper" id="bdg-computed-hal2-content"></div>
  </div>

  {{-- SHEET 5: AUTO-COMPUTED HAL 3 (POSISI MODAL KERJA & NERACA) --}}
  <div id="bdg-sheet-hal3" class="bdg-sheet-pane d-none" role="tabpanel" aria-labelledby="bdg-tab-btn-hal3">
    <div class="bdg-paper" id="bdg-computed-hal3-content"></div>
  </div>
</div>

{{-- Modal Smart Paste dari Sheet Excel Asli --}}
<div id="bdg-paste-modal" class="bdg-modal-backdrop" role="dialog" aria-modal="true" aria-labelledby="bdg-paste-modal-title">
  <div class="bdg-modal-dialog">
    <div class="d-flex justify-content-between align-items-center mb-2">
      <h2 id="bdg-paste-modal-title" style="font-size: 17px; font-weight: 800; color: #14261b; margin: 0;">
        Tempel Blok Tabel Langsung dari Excel Asli
      </h2>
      <button type="button" id="bdg-close-paste-modal" class="bdg-btn-sub" aria-label="Tutup dialog" style="min-height: 36px; padding: 4px 10px;">
        Tutup
      </button>
    </div>
    <p style="font-size: 12.5px; color: #334155; margin-bottom: 10px;">
      Blok baris data harian dari sheet Excel asli (mulai dari kolom paling kiri <code>A</code> tanggal/nomor sampai kolom setoran di kanan, boleh ikut kolom rumusnya), tekan <code>Ctrl+C</code> di Excel, lalu tempel (<code>Ctrl+V</code>) ke kotak di bawah. Sistem otomatis mengambil kolom input wajib saja dan mengabaikan kolom rumus Excel.
    </p>
    <div class="form-group mb-2">
      <label for="bdg-raw-paste-format" class="small font-weight-bold">Format Sheet Excel Sumber</label>
      <select id="bdg-raw-paste-format" class="form-control form-control-sm">
        <option value="auto">Deteksi Otomatis (Disarankan)</option>
        <option value="rekap_std">Sheet REKAP Standar 1 Baris/Hari (Kalibenda, Kalitapen, Pageralang, Sumingkir)</option>
        <option value="rekap_klb">Sheet REKAP dengan Kolom Hutang Bakulan (Format KLB)</option>
        <option value="shift_gumelar">Sheet Multi-Shift 2-3 Baris/Hari (Format Gumelar / Penjualan Sumingkir)</option>
      </select>
    </div>
    <div class="form-group mb-3">
      <label for="bdg-raw-paste-area" class="small font-weight-bold">Data Clipboard Excel</label>
      <textarea id="bdg-raw-paste-area" class="form-control" rows="8" placeholder="Klik di sini lalu tekan Ctrl+V dari Excel..." style="font-family: monospace; font-size: 12px;"></textarea>
    </div>
    <div class="d-flex justify-content-end" style="gap: 8px;">
      <button type="button" id="bdg-cancel-paste-btn" class="bdg-btn-sub" style="min-height: 44px;">Batal</button>
      <button type="button" id="bdg-apply-paste-btn" class="bdg-btn-bar bdg-btn-emerald">Terapkan ke Tabel Input</button>
    </div>
  </div>
</div>

@push('scripts')
<script>
(function() {
  const URL_CONTEXT = "{{ route('backdate-excel-files.template-context') }}";
  const URL_SAVE = "{{ route('backdate-excel-files.save-grid') }}";
  const URL_DOWNLOAD_TPL = "{{ route('backdate-excel-files.download-template') }}";
  const URL_IMPORT_TPL = "{{ route('backdate-excel-files.import-template') }}";
  const URL_CSRF_REFRESH = "{{ route('csrf.refresh') }}";
  let CSRF = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || "{{ csrf_token() }}";

  async function refreshCsrfToken() {
    try {
      const res = await fetch(URL_CSRF_REFRESH, {
        method: 'GET',
        credentials: 'same-origin',
        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
      });
      if (!res.ok) return null;
      const data = await res.json();
      if (data && data.token) {
        CSRF = data.token;
        const meta = document.querySelector('meta[name="csrf-token"]');
        if (meta) meta.setAttribute('content', CSRF);
        return CSRF;
      }
    } catch (e) {}
    return null;
  }

  // Jaga sesi tetap aktif & token CSRF segar selama halaman input backdate dibuka
  setInterval(refreshCsrfToken, 10 * 60 * 1000);

  const ALL_EDITABLE_FIELDS = [
    'shift_ke', 'operator', 'totalisator_awal', 'totalisator_akhir', 'test_pump', 'bbm_keluar_lain',
    'pembelian_do', 'bbm_datang', 'stik_akhir_cm',
    'ongkos_bongkar', 'listrik', 'air', 'internet', 'atk', 'cashback', 'biaya_tf', 'asuransi', 'lain_lain', 'ket_pengeluaran',
    'hutang_bakulan', 'setor_tunai', 'setor_transfer', 'setor_qris', 'piutang'
  ];

  const EXPENSE_KEYS = ['ongkos_bongkar', 'listrik', 'air', 'internet', 'atk', 'cashback', 'biaya_tf', 'asuransi', 'lain_lain'];

  let currentContext = null;
  let editFileId = new URLSearchParams(window.location.search).get('edit_file_id') || null;
  let shiftsPerDay = 1;
  let fullColumnsMode = false;
  let lastComputedModel = null;

  function escHtml(s) {
    return String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
  }

  function parseSingleToken(raw) {
    let s = String(raw ?? '').trim();
    if (!s || s === '-') return 0;
    let neg = false;
    if (s.startsWith('(') && s.endsWith(')')) {
      neg = true;
      s = s.slice(1, -1);
    } else if (s.startsWith('-')) {
      neg = true;
      s = s.slice(1).trim();
    } else if (s.startsWith('+')) {
      s = s.slice(1).trim();
    }
    if (s.includes(',') && s.includes('.')) {
      if (s.lastIndexOf(',') > s.lastIndexOf('.')) {
        s = s.replace(/\./g, '').replace(',', '.');
      } else {
        s = s.replace(/,/g, '');
      }
    } else if ((s.match(/\./g) || []).length > 1) {
      s = s.replace(/\./g, '');
    } else if ((s.match(/,/g) || []).length > 1) {
      const idx = s.lastIndexOf(',');
      s = s.slice(0, idx).replace(/,/g, '') + '.' + s.slice(idx + 1);
    } else if (s.includes(',')) {
      // Aturan sistem: koma (,) selalu desimal
      s = s.replace(',', '.');
    } else if (s.includes('.')) {
      // Aturan sistem: titik (.) adalah pemisah ribuan normalnya rupiah (contoh 14.874 -> 14874)
      const parts = s.split('.');
      if (parts.length === 2 && parts[1].length === 3 && parts[0].length <= 3 && parseInt(parts[0], 10) > 0) {
        s = s.replace(/\./g, '');
      }
    }
    const n = parseFloat(s);
    if (isNaN(n) || !isFinite(n)) return 0;
    return neg ? -n : n;
  }

  // Safe shunting-yard arithmetic parser supporting Excel cell formulas like "=65.57*200+30*200"
  function evalMathExpr(expr) {
    const clean = String(expr || '').trim();
    if (!clean || !/^[0-9.,+\-*/()\s]+$/.test(clean)) return 0;
    const tokens = clean.match(/[0-9][0-9.,]*|[+\-*/()]/g);
    if (!tokens || !tokens.length) return 0;

    const out = [];
    const ops = [];
    const prec = { '+': 1, '-': 1, '*': 2, '/': 2, 'u-': 3 };
    let prev = 'start';

    for (const tok of tokens) {
      if (/^[0-9]/.test(tok)) {
        out.push(parseSingleToken(tok));
        prev = 'num';
      } else if (tok === '(') {
        ops.push('(');
        prev = '(';
      } else if (tok === ')') {
        while (ops.length && ops[ops.length - 1] !== '(') out.push(ops.pop());
        if (ops.length && ops[ops.length - 1] === '(') ops.pop();
        prev = ')';
      } else {
        let op = tok;
        if ((op === '-' || op === '+') && (prev === 'start' || prev === '(' || prev === 'op')) {
          if (op === '+') continue;
          op = 'u-';
        }
        while (ops.length && ops[ops.length - 1] !== '(' && (prec[ops[ops.length - 1]] || 0) >= (prec[op] || 0)) {
          if (op === 'u-' && ops[ops.length - 1] === 'u-') break;
          out.push(ops.pop());
        }
        ops.push(op);
        prev = 'op';
      }
    }
    while (ops.length) {
      const op = ops.pop();
      if (op !== '(') out.push(op);
    }

    const st = [];
    for (const it of out) {
      if (typeof it === 'number') {
        st.push(it);
      } else if (it === 'u-') {
        if (!st.length) return 0;
        st.push(-st.pop());
      } else {
        if (st.length < 2) return 0;
        const b = st.pop();
        const a = st.pop();
        if (it === '+') st.push(a + b);
        else if (it === '-') st.push(a - b);
        else if (it === '*') st.push(a * b);
        else if (it === '/') st.push(Math.abs(b) > 1e-12 ? a / b : 0);
      }
    }
    return st.length && isFinite(st[0]) ? st[0] : 0;
  }

  function parseNum(v) {
    if (v === null || v === undefined || v === '') return 0;
    if (typeof v === 'number') return isNaN(v) || !isFinite(v) ? 0 : v;
    let s = String(v).replace(/Rp|rp|ℓ|KL|kl|\s|\u00A0/g, '').replace(/[,-]+$/, '').trim();
    if (!s || s === '-') return 0;
    if (s.startsWith('=')) return evalMathExpr(s.slice(1));
    if (/^[0-9.,+\-*/()]+$/.test(s) && (/[+*/]/.test(s) || /\d-/.test(s))) {
      return evalMathExpr(s);
    }
    return parseSingleToken(s);
  }

  function fmtRp(n) {
    const rounded = Math.round(Number(n) || 0);
    const sign = rounded < 0 ? '-Rp ' : 'Rp ';
    return sign + Math.abs(rounded).toLocaleString('id-ID');
  }

  function fmtNum(n, dec = 2) {
    const d = Math.min(3, Math.max(0, Number(dec) || 0));
    return (Number(n) || 0).toLocaleString('id-ID', { minimumFractionDigits: d, maximumFractionDigits: d });
  }

  function fmtInput(n, maxDec = 3) {
    if (n === null || n === undefined || n === '') return '';
    const num = Number(n);
    if (!isFinite(num) || num === 0) return '';
    const d = Math.min(3, Math.max(0, maxDec));
    const factor = Math.pow(10, d);
    const rounded = Math.round(num * factor) / factor;
    return rounded.toLocaleString('id-ID', { minimumFractionDigits: 0, maximumFractionDigits: d });
  }

  function fmtFixed(n, dec = 3) {
    if (n === null || n === undefined || n === '') return '';
    const num = Number(n);
    if (!isFinite(num) || num === 0) return '';
    const d = Math.min(3, Math.max(0, dec));
    const factor = Math.pow(10, d);
    const rounded = Math.round(num * factor) / factor;
    return rounded.toLocaleString('id-ID', { minimumFractionDigits: d, maximumFractionDigits: d });
  }

  function applyColumnVisibility() {
    const showShift = shiftsPerDay > 1 || fullColumnsMode;
    $('#bdg-grid-table .bdg-shift-col').toggleClass('bdg-hide-col', !showShift);
    $('#bdg-grid-table .bdg-opt-col').toggleClass('bdg-hide-col', !fullColumnsMode);
    $('#bdg-btn-col-compact').toggleClass('active', !fullColumnsMode);
    $('#bdg-btn-col-full').toggleClass('active', fullColumnsMode);
  }

  function getVisibleEditableFields() {
    const showShift = shiftsPerDay > 1 || fullColumnsMode;
    return ALL_EDITABLE_FIELDS.filter(f => {
      if ((f === 'shift_ke' || f === 'operator') && !showShift) return false;
      if (!fullColumnsMode && ['totalisator_awal', 'bbm_keluar_lain', 'hutang_bakulan', 'piutang'].includes(f)) {
        return false;
      }
      return true;
    });
  }

  function addPriceRow(startDate, hb, hj) {
    const tebusVal = hb > 0 ? fmtInput(Math.round(hb * 2000), 0) : '';
    const html = `
      <div class="form-row align-items-center mb-1 bdg-price-row">
        <div class="col-3 pr-1">
          <input type="date" class="form-control form-control-sm bdg-p-date bdg-recalc" aria-label="Tanggal mulai harga" value="${escHtml(startDate || '')}">
        </div>
        <div class="col-3 px-1">
          <input type="text" inputmode="decimal" class="form-control form-control-sm bdg-p-tebus" aria-label="Harga tebus DO 2KL" placeholder="Tebus 2KL" value="${tebusVal}">
        </div>
        <div class="col-3 px-1">
          <input type="text" inputmode="decimal" class="form-control form-control-sm bdg-p-beli bdg-recalc bdg-input-req" aria-label="Harga beli per liter" placeholder="Harga Beli *" value="${hb > 0 ? fmtInput(hb, 3) : ''}">
        </div>
        <div class="col-2 px-1">
          <input type="text" inputmode="decimal" class="form-control form-control-sm bdg-p-jual bdg-recalc bdg-input-req" aria-label="Harga jual per liter" placeholder="Jual *" value="${hj > 0 ? fmtInput(hj, 3) : ''}">
        </div>
        <div class="col-1 pl-1 text-right">
          <button type="button" class="btn btn-sm btn-outline-danger py-0 px-2 bdg-rm-price" aria-label="Hapus baris harga" title="Hapus segmen harga">&times;</button>
        </div>
      </div>`;
    $('#bdg-price-list').append(html);
  }

  function getPriceRules() {
    const rules = [];
    const defStart = ($('#bdg-bulan-tahun').val() || '') + '-01';
    $('#bdg-price-list .bdg-price-row').each(function() {
      const start_date = $(this).find('.bdg-p-date').val() || defStart;
      let harga_beli = parseNum($(this).find('.bdg-p-beli').val());
      const tebus2kl = parseNum($(this).find('.bdg-p-tebus').val());
      if (harga_beli <= 0 && tebus2kl > 0) {
        harga_beli = Math.round((tebus2kl / 2000) * 1000) / 1000;
      }
      const harga_jual = parseNum($(this).find('.bdg-p-jual').val());
      if (harga_beli > 0 || harga_jual > 0) {
        rules.push({ start_date, harga_beli, harga_jual });
      }
    });
    rules.sort((a, b) => a.start_date.localeCompare(b.start_date));
    return rules.length ? rules : [{ start_date: defStart, harga_beli: 0, harga_jual: 0 }];
  }

  function resolvePrice(dateStr, rules) {
    let chosen = rules[0];
    for (const r of rules) {
      if (dateStr >= r.start_date) chosen = r;
    }
    return chosen;
  }

  function formatShortDay(dateStr) {
    if (!dateStr || dateStr.length < 10) return dateStr || '';
    const [y, m, d] = dateStr.split('-');
    const dt = new Date(Number(y), Number(m) - 1, Number(d));
    const dayNames = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];
    return `${d}/${m} (${dayNames[dt.getDay()] || ''})`;
  }

  function buildRowHtml(rowData) {
    const r = rowData || {};
    const vText = (k) => (r[k] !== undefined && r[k] !== null && r[k] !== 0 && r[k] !== '') ? escHtml(r[k]) : '';
    const v = (k) => (r[k] !== undefined && r[k] !== null && r[k] !== 0 && r[k] !== '') ? fmtInput(r[k], 3) : '';
    const vTot = (k) => (r[k] !== undefined && r[k] !== null && r[k] !== 0 && r[k] !== '') ? fmtFixed(r[k], 3) : '';
    const showShiftCls = (shiftsPerDay > 1 || fullColumnsMode) ? '' : 'bdg-hide-col';
    const optCls = fullColumnsMode ? '' : 'bdg-hide-col';

    return `
      <tr class="bdg-row" data-date="${escHtml(r.tanggal || '')}">
        <td class="bdg-sticky-1" title="${escHtml(r.tanggal || '')}">${escHtml(formatShortDay(r.tanggal || ''))}</td>
        <td class="text-center bdg-shift-col ${showShiftCls}"><input type="number" min="1" class="bdg-cell-input bdg-w-xs" data-field="shift_ke" aria-label="Shift" value="${r.shift_ke || 1}"></td>
        <td class="bdg-shift-col ${showShiftCls}"><input type="text" class="bdg-cell-input bdg-w-sm" data-field="operator" aria-label="Operator" value="${vText('operator')}" style="text-align:left;width:84px;"></td>
        <td class="bdg-opt-col ${optCls}"><input type="text" inputmode="decimal" class="bdg-cell-input bdg-w-md" data-field="totalisator_awal" aria-label="Totalisator awal" value="${vTot('totalisator_awal')}" placeholder="Auto"></td>
        <td class="bdg-td-req"><input type="text" inputmode="decimal" class="bdg-cell-input bdg-w-md" data-field="totalisator_akhir" aria-label="Totalisator akhir" value="${vTot('totalisator_akhir')}"></td>
        <td class="bdg-td-req"><input type="text" inputmode="decimal" class="bdg-cell-input bdg-w-sm" data-field="test_pump" aria-label="Test pump liter" value="${v('test_pump')}"></td>
        <td class="bdg-opt-col ${optCls}"><input type="text" inputmode="decimal" class="bdg-cell-input bdg-w-sm" data-field="bbm_keluar_lain" aria-label="BBM keluar lain" value="${v('bbm_keluar_lain')}"></td>
        <td class="bdg-td-req"><input type="text" inputmode="decimal" class="bdg-cell-input bdg-w-sm" data-field="pembelian_do" aria-label="Pembelian DO liter" value="${v('pembelian_do')}"></td>
        <td class="bdg-td-req"><input type="text" inputmode="decimal" class="bdg-cell-input bdg-w-sm" data-field="bbm_datang" aria-label="Terima BBM liter" value="${v('bbm_datang')}"></td>
        <td class="bdg-td-req"><input type="text" inputmode="decimal" class="bdg-cell-input bdg-w-sm" data-field="stik_akhir_cm" aria-label="Stik akhir cm" value="${v('stik_akhir_cm')}"></td>
        <td class="bdg-calc" data-calc="penjualan_liter">-</td>
        <td class="bdg-calc" data-calc="penjualan_rp">-</td>
        <td class="bdg-calc" data-calc="stok_aktual">-</td>
        <td class="bdg-calc" data-calc="losses_gain">-</td>
        <td><input type="text" inputmode="decimal" class="bdg-cell-input bdg-w-sm" data-field="ongkos_bongkar" aria-label="Biaya curah" value="${v('ongkos_bongkar')}"></td>
        <td><input type="text" inputmode="decimal" class="bdg-cell-input bdg-w-sm" data-field="listrik" aria-label="Biaya listrik" value="${v('listrik')}"></td>
        <td><input type="text" inputmode="decimal" class="bdg-cell-input bdg-w-sm" data-field="air" aria-label="PDAM / Air bersih" value="${v('air')}"></td>
        <td><input type="text" inputmode="decimal" class="bdg-cell-input bdg-w-sm" data-field="internet" aria-label="Biaya internet" value="${v('internet')}"></td>
        <td><input type="text" inputmode="decimal" class="bdg-cell-input bdg-w-sm" data-field="atk" aria-label="Fotocopy & ATK" value="${v('atk')}"></td>
        <td><input type="text" inputmode="decimal" class="bdg-cell-input bdg-w-sm" data-field="cashback" aria-label="Biaya cashback" value="${v('cashback')}"></td>
        <td><input type="text" inputmode="decimal" class="bdg-cell-input bdg-w-sm" data-field="biaya_tf" aria-label="Biaya transfer" value="${v('biaya_tf')}"></td>
        <td><input type="text" inputmode="decimal" class="bdg-cell-input bdg-w-sm" data-field="asuransi" aria-label="Biaya asuransi" value="${v('asuransi')}"></td>
        <td><input type="text" inputmode="decimal" class="bdg-cell-input bdg-w-sm" data-field="lain_lain" aria-label="Biaya lain2" value="${v('lain_lain')}"></td>
        <td><input type="text" class="bdg-cell-input bdg-w-lg" data-field="ket_pengeluaran" aria-label="Keterangan biaya" value="${vText('ket_pengeluaran')}"></td>
        <td class="bdg-calc" data-calc="total_biaya">-</td>
        <td class="bdg-opt-col ${optCls}"><input type="text" inputmode="decimal" class="bdg-cell-input bdg-w-sm" data-field="hutang_bakulan" aria-label="Hutang bakulan" value="${v('hutang_bakulan')}"></td>
        <td class="bdg-td-req"><input type="text" inputmode="decimal" class="bdg-cell-input bdg-w-md" data-field="setor_tunai" aria-label="Setor tunai mandiri" value="${v('setor_tunai')}"></td>
        <td class="bdg-td-req"><input type="text" inputmode="decimal" class="bdg-cell-input bdg-w-md" data-field="setor_transfer" aria-label="Setor transfer customer" value="${v('setor_transfer')}"></td>
        <td class="bdg-td-req"><input type="text" inputmode="decimal" class="bdg-cell-input bdg-w-md" data-field="setor_qris" aria-label="Setor QRIS" value="${v('setor_qris')}"></td>
        <td class="bdg-opt-col ${optCls}"><input type="text" inputmode="decimal" class="bdg-cell-input bdg-w-sm" data-field="piutang" aria-label="Piutang harian" value="${v('piutang')}"></td>
        <td class="text-center">
          <button type="button" class="btn btn-xs btn-outline-success py-0 px-2 bdg-add-shift" aria-label="Tambah shift di tanggal ini" title="Tambah shift di tanggal ini">+</button>
          <button type="button" class="btn btn-xs btn-outline-danger py-0 px-2 bdg-del-row" aria-label="Hapus baris ini" title="Hapus baris">&times;</button>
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
    applyColumnVisibility();
    recalculateAll();
  }

  function checkHasOptionalValues(rows) {
    return (rows || []).some(r =>
      ['hutang_bakulan', 'piutang', 'bbm_keluar_lain']
        .some(k => parseNum(r[k]) !== 0)
    );
  }

  function applyGridInput(gridInput) {
    if (!gridInput) return;
    if (gridInput.skala) $('#bdg-skala').val(fmtInput(gridInput.skala, 3));
    const op = gridInput.opening || {};
    $('#bdg-open-tot').val(op.totalisator_awal ? fmtFixed(op.totalisator_awal, 3) : '');
    $('#bdg-open-stik-cm').val('');
    $('#bdg-open-stok').val(op.stok_awal ? fmtInput(op.stok_awal, 3) : '');
    $('#bdg-open-hpp').val(op.harga_beli_stok_awal ? fmtInput(op.harga_beli_stok_awal, 3) : '');
    $('#bdg-open-modal').val(op.saldo_awal_modal ? fmtInput(op.saldo_awal_modal, 3) : '');
    $('#bdg-open-do').val(op.sisa_do_awal_kl ? fmtInput(op.sisa_do_awal_kl, 3) : '');
    $('#bdg-open-unsetor').val(op.belum_disetor_awal ? fmtInput(op.belum_disetor_awal, 3) : '');

    $('#bdg-price-list').empty();
    const pRules = gridInput.price_segments_input || [];
    if (pRules.length) {
      pRules.forEach(p => addPriceRow(p.start_date || p.mulai_tanggal, p.harga_beli, p.harga_jual));
    } else {
      addPriceRow(($('#bdg-bulan-tahun').val() || '') + '-01', '', '');
    }

    const rows = gridInput.rows || [];
    if (checkHasOptionalValues(rows)) {
      fullColumnsMode = true;
    }
    const maxShift = rows.reduce((mx, r) => Math.max(mx, parseInt(r.shift_ke || 1, 10)), 1);
    if (maxShift > 1) shiftsPerDay = maxShift;

    const tbody = $('#bdg-grid-body');
    tbody.empty();
    rows.forEach(r => tbody.append(buildRowHtml(r)));

    const mo = gridInput.monthly || {};
    $('#bdg-gaji-mode').val(mo.gaji_operator_mode || 'auto');
    $('#bdg-gaji-op').val(mo.gaji_operator_manual ? fmtInput(mo.gaji_operator_manual, 0) : 0).prop('readonly', (mo.gaji_operator_mode || 'auto') === 'auto');
    $('#bdg-thr-op').val(mo.thr_operator ? fmtInput(mo.thr_operator, 0) : '');
    $('#bdg-gaji-admin').val(mo.gaji_admin !== undefined && mo.gaji_admin !== 0 ? fmtInput(mo.gaji_admin, 0) : '');
    $('#bdg-alokasi-pct').val(mo.alokasi_modal_persen !== undefined ? fmtInput(mo.alokasi_modal_persen, 3) : 10);
    $('#bdg-laba-lalu').val(mo.saldo_laba_belum_dibagi_lalu ? fmtInput(mo.saldo_laba_belum_dibagi_lalu, 0) : '');
    $('#bdg-bunga-bank').val(mo.bunga_bank ? fmtInput(mo.bunga_bank, 0) : '');
    $('#bdg-pajak-bank').val(mo.pajak_bank ? fmtInput(mo.pajak_bank, 0) : '');
    $('#bdg-kas-kecil').val(mo.kas_kecil ? fmtInput(mo.kas_kecil, 0) : '');
    $('#bdg-piutang-akhir').val(mo.piutang_akhir ? fmtInput(mo.piutang_akhir, 0) : '');
    $('#bdg-real-bank').val(mo.real_uang_bank ? fmtInput(mo.real_uang_bank, 0) : '');

    applyColumnVisibility();
    recalculateAll();
  }

  // Exact day-grouped calculation engine matching PHP BackdateGridTemplateService::calculateFromGrid 1:1
  function recalculateAll() {
    const skala = Math.max(0.1, parseNum($('#bdg-skala').val()) || 21.49);
    const openTot = parseNum($('#bdg-open-tot').val());
    const openStok = parseNum($('#bdg-open-stok').val());
    const openHpp = parseNum($('#bdg-open-hpp').val());
    const openModal = parseNum($('#bdg-open-modal').val());
    const openDoKl = parseNum($('#bdg-open-do').val());
    const openUnsetor = parseNum($('#bdg-open-unsetor').val());
    const rules = getPriceRules();

    const scheme = currentContext?.payroll_scheme || {
      tipe_skema: 'komisi_murni',
      rate_per_liter: 200,
      nominal_gaji_pokok: 0,
      perlakuan_losses_gain: 'losses_only',
      nama_sistem: 'Komisi Murni (Rp 200/ℓ)'
    };
    const ratePerLiter = Number(scheme.rate_per_liter || 200);
    const perlakuanLg = scheme.perlakuan_losses_gain || 'losses_only';

    // Group DOM rows by date just like PHP backend so multi-shift stik & losses/gain match 100%
    const dateOrder = [];
    const trByDate = {};
    $('#bdg-grid-body tr.bdg-row').each(function() {
      const tr = $(this);
      const d = tr.attr('data-date') || '';
      if (!d) return;
      if (!trByDate[d]) {
        trByDate[d] = [];
        dateOrder.push(d);
      }
      trByDate[d].push(tr);
    });
    dateOrder.sort();

    let prevTotAkhir = openTot;
    let prevStokAkhir = openStok;
    let runningBelumDisetor = openUnsetor;

    const dailyRows = [];
    const colSums = {
      test_pump: 0, bbm_keluar_lain: 0, pembelian_do: 0, bbm_datang: 0,
      penjualan_liter: 0, penjualan_rp: 0, losses_gain: 0, losses_gain_rp: 0,
      ongkos_bongkar: 0, listrik: 0, air: 0, internet: 0, atk: 0, cashback: 0, biaya_tf: 0, asuransi: 0, lain_lain: 0,
      total_biaya: 0, hutang_bakulan: 0, setor_tunai: 0, setor_transfer: 0, setor_qris: 0, piutang: 0,
      total_setoran: 0, pendapatan_bersih: 0, dasar_komisi: 0, komisi_rp: 0
    };
    let activeDays = 0;

    dateOrder.forEach((dateStr, dIdx) => {
      const trList = trByDate[dateStr];
      const price = resolvePrice(dateStr, rules);
      const hb = price.harga_beli;
      const hj = price.harga_jual;

      let dayTotAwal = prevTotAkhir;
      const firstShiftTotAwal = parseNum(trList[0].find('[data-field="totalisator_awal"]').val());
      if (firstShiftTotAwal > 0 && (prevTotAkhir <= 0 || dIdx === 0)) {
        dayTotAwal = firstShiftTotAwal;
      }

      let runningShiftTot = dayTotAwal;
      let dayTotAkhir = dayTotAwal;
      let keluarNozzle = 0, testPump = 0, keluarLain = 0, beliDo = 0, bbmDatang = 0, stikCm = 0;
      let biayaHarian = 0, hutangBakulan = 0, setorTunai = 0, setorTransfer = 0, setorQris = 0, piutang = 0;
      const operators = [];
      const notes = [];
      const shiftDisplay = [];

      trList.forEach((tr) => {
        const rawAwal = parseNum(tr.find('[data-field="totalisator_awal"]').val());
        const sAwal = rawAwal > 0 ? rawAwal : runningShiftTot;
        const rawAkhir = parseNum(tr.find('[data-field="totalisator_akhir"]').val());
        const sAkhir = rawAkhir > 0 ? rawAkhir : sAwal;
        const sNozzle = Math.max(0, Math.round((sAkhir - sAwal) * 1000) / 1000);
        keluarNozzle = Math.round((keluarNozzle + sNozzle) * 1000) / 1000;
        runningShiftTot = Math.round(sAkhir * 1000) / 1000;
        dayTotAkhir = Math.round(sAkhir * 1000) / 1000;

        const sTp = parseNum(tr.find('[data-field="test_pump"]').val());
        const sKl = parseNum(tr.find('[data-field="bbm_keluar_lain"]').val());
        const sDo = parseNum(tr.find('[data-field="pembelian_do"]').val());
        const sDatang = parseNum(tr.find('[data-field="bbm_datang"]').val());
        const sStik = parseNum(tr.find('[data-field="stik_akhir_cm"]').val());

        testPump += sTp;
        keluarLain += sKl;
        beliDo += sDo;
        bbmDatang += sDatang;
        if (sStik > 0) stikCm = sStik;

        let sBiaya = 0;
        EXPENSE_KEYS.forEach(ek => {
          const val = parseNum(tr.find(`[data-field="${ek}"]`).val());
          colSums[ek] += val;
          sBiaya += val;
        });
        biayaHarian += sBiaya;

        const sBakulan = parseNum(tr.find('[data-field="hutang_bakulan"]').val());
        const sTunai = parseNum(tr.find('[data-field="setor_tunai"]').val());
        const sTf = parseNum(tr.find('[data-field="setor_transfer"]').val());
        const sQris = parseNum(tr.find('[data-field="setor_qris"]').val());
        const sPiutang = parseNum(tr.find('[data-field="piutang"]').val());

        hutangBakulan += sBakulan;
        setorTunai += sTunai;
        setorTransfer += sTf;
        setorQris += sQris;
        piutang += sPiutang;

        const opName = (tr.find('[data-field="operator"]').val() || '').trim();
        if (opName) operators.push(opName);
        const ket = (tr.find('[data-field="ket_pengeluaran"]').val() || '').trim();
        if (ket) notes.push(ket);

        const sJual = Math.max(0, sNozzle - sTp - sKl);
        const sRp = Math.round(sJual * hj);
        const sTouched = rawAkhir > 0 || sDatang > 0 || sStik > 0 || sDo > 0 || sTp > 0 || sBiaya > 0 || (sTunai + sTf + sQris + sPiutang) > 0;
        shiftDisplay.push({ tr, sJual, sRp, sBiaya, sTouched, sStik });
      });

      prevTotAkhir = Math.round(dayTotAkhir * 1000) / 1000;

      const penjualanLiter = Math.max(0, Math.round((keluarNozzle - testPump - keluarLain) * 1000) / 1000);
      if (penjualanLiter > 0) activeDays++;
      const penjualanRp = Math.round(penjualanLiter * hj);
      const stokAwal = prevStokAkhir;
      const stokTeoritis = Math.round((stokAwal + bbmDatang - keluarLain - penjualanLiter) * 1000) / 1000;
      const hasStokAktual = stikCm > 0;
      const stokAktual = hasStokAktual ? Math.round(stikCm * skala * 1000) / 1000 : stokTeoritis;
      const lgLiter = hasStokAktual ? Math.round((stokAktual - stokTeoritis) * 1000) / 1000 : 0;
      const lgRp = Math.round(lgLiter * hb);
      prevStokAkhir = stokAktual;

      const pendapatanHarian = Math.round(penjualanRp - biayaHarian);
      const totalSetoranHarian = Math.round(setorTunai + piutang + setorQris + setorTransfer);
      const selisihSetor = Math.round((biayaHarian + totalSetoranHarian) - penjualanRp);
      runningBelumDisetor = Math.round(runningBelumDisetor + selisihSetor);

      let dasarKomisi = penjualanLiter;
      if (perlakuanLg === 'losses_dan_gain' || perlakuanLg === 'losses_and_gain') {
        dasarKomisi = Math.max(0, Math.round((penjualanLiter + lgLiter) * 1000) / 1000);
      } else if (perlakuanLg !== 'abaikan_losses_gain' && perlakuanLg !== 'ignore_all' && perlakuanLg !== 'none') {
        dasarKomisi = lgLiter < 0 ? Math.max(0, Math.round((penjualanLiter + lgLiter) * 1000) / 1000) : penjualanLiter;
      }
      const komisiRp = Math.round(dasarKomisi * ratePerLiter);

      // Update live inline cells on each DOM shift row
      shiftDisplay.forEach((sd, idx) => {
        const isLastShift = idx === shiftDisplay.length - 1;
        sd.tr.toggleClass('bdg-row-active', sd.sTouched);
        sd.tr.find('[data-calc="penjualan_liter"]').text(sd.sTouched ? fmtNum(sd.sJual, 2) : '-');
        sd.tr.find('[data-calc="penjualan_rp"]').text(sd.sTouched ? fmtRp(sd.sRp) : '-');
        sd.tr.find('[data-calc="stok_aktual"]').text(sd.sTouched && isLastShift ? fmtNum(stokAktual, 2) : (sd.sStik > 0 ? fmtNum(sd.sStik * skala, 2) : '-'));
        const lgTd = sd.tr.find('[data-calc="losses_gain"]');
        if (sd.sTouched && isLastShift && hasStokAktual) {
          lgTd.text((lgLiter > 0 ? '+' : '') + fmtNum(lgLiter, 2))
              .removeClass('bdg-calc-neg bdg-calc-pos')
              .addClass(lgLiter < -0.005 ? 'bdg-calc-neg' : (lgLiter > 0.005 ? 'bdg-calc-pos' : ''));
        } else {
          lgTd.text('-').removeClass('bdg-calc-neg bdg-calc-pos');
        }
        sd.tr.find('[data-calc="total_biaya"]').text(sd.sBiaya > 0 ? fmtRp(sd.sBiaya) : '-');
      });

      colSums.test_pump += testPump;
      colSums.bbm_keluar_lain += keluarLain;
      colSums.pembelian_do += beliDo;
      colSums.bbm_datang += bbmDatang;
      colSums.penjualan_liter += penjualanLiter;
      colSums.penjualan_rp += penjualanRp;
      colSums.losses_gain += lgLiter;
      colSums.losses_gain_rp += lgRp;
      colSums.total_biaya += biayaHarian;
      colSums.hutang_bakulan += hutangBakulan;
      colSums.setor_tunai += setorTunai;
      colSums.setor_transfer += setorTransfer;
      colSums.setor_qris += setorQris;
      colSums.piutang += piutang;
      colSums.total_setoran += totalSetoranHarian;
      colSums.pendapatan_bersih += pendapatanHarian;
      colSums.dasar_komisi += dasarKomisi;
      colSums.komisi_rp += komisiRp;

      dailyRows.push({
        tanggal: dateStr,
        operator: operators.length ? [...new Set(operators)].join(' / ') : '-',
        totAwal: dayTotAwal,
        totAkhir: dayTotAkhir,
        keluarNozzle,
        testPump,
        keluarLain,
        penjualanLiter,
        hb,
        hj,
        penjualanRp,
        stokAwal,
        beliDo,
        bbmDatang,
        stokTeoritis,
        stikCm,
        stokAktual,
        hasStokAktual,
        lgLiter,
        lgRp,
        biayaHarian,
        ket: notes.length ? [...new Set(notes)].join('; ') : '',
        pendapatanHarian,
        totalSetoranHarian,
        selisihSetor,
        akumulasiBelumDisetor: runningBelumDisetor,
        dasarKomisi,
        komisiRp
      });
    });

    // Build Price Segments matching Official Hal 1 (Stok-Penjualan-Laba Ktr)
    const segGroups = [];
    let curKey = null;
    dailyRows.forEach(dr => {
      const key = `${dr.hb.toFixed(3)}_${dr.hj.toFixed(2)}`;
      if (key !== curKey) {
        segGroups.push([]);
        curKey = key;
      }
      segGroups[segGroups.length - 1].push(dr);
    });

    const segments = [];
    let prevSegHb = null;
    let totalLabaKotor = 0;

    segGroups.forEach((rows, idx) => {
      const first = rows[0];
      const last = rows[rows.length - 1];
      const hb = first.hb;
      const hj = first.hj;
      const hbStokAwal = prevSegHb !== null ? prevSegHb : (openHpp > 0 ? openHpp : hb);
      const stokAwal = first.stokAwal;
      const bbmDatang = rows.reduce((a, b) => a + b.bbmDatang, 0);
      const keluarNozzle = rows.reduce((a, b) => a + b.keluarNozzle, 0);
      const testPump = rows.reduce((a, b) => a + b.testPump, 0);
      const keluarLain = rows.reduce((a, b) => a + b.keluarLain, 0);
      const penjualanLiter = rows.reduce((a, b) => a + b.penjualanLiter, 0);
      const penjualanRp = rows.reduce((a, b) => a + b.penjualanRp, 0);
      const stokTeoritis = last.stokTeoritis;
      const endingStockLiter = last.hasStokAktual ? last.stokAktual : last.stokTeoritis;
      const lgLiter = rows.reduce((a, b) => a + b.lgLiter, 0);
      const lgRp = rows.reduce((a, b) => a + b.lgRp, 0);

      const stokAwalRp = Math.round(stokAwal * hbStokAwal);
      const bbmDatangRp = Math.round(bbmDatang * hb);
      const jumlahPembelianLiter = stokAwal + bbmDatang;
      const nilaiPembelianRp = (stokAwal * hbStokAwal) + (bbmDatang * hb);
      const sisaStokTeoritisRp = Math.round(stokTeoritis * hb);
      const sisaStokAkhirRp = Math.round(endingStockLiter * hb);
      const nilaiPenjualanBersihRp = penjualanRp + (endingStockLiter * hb);
      const labaKotorSegmen = Math.round(nilaiPenjualanBersihRp - nilaiPembelianRp);
      totalLabaKotor += labaKotorSegmen;
      prevSegHb = hb;

      segments.push({
        index: idx + 1,
        startDate: first.tanggal,
        endDate: last.tanggal,
        daysCount: rows.length,
        hb, hbStokAwal, hj,
        margin: hj - hb,
        stokAwal, stokAwalRp,
        bbmDatang, bbmDatangRp,
        jumlahPembelianLiter,
        jumlahPembelianRp: Math.round(nilaiPembelianRp),
        totAwal: first.totAwal,
        totAkhir: last.totAkhir,
        keluarNozzle, testPump, keluarLain,
        penjualanLiter, penjualanRp,
        stokTeoritis, sisaStokTeoritisRp,
        stikCm: last.stikCm,
        endingStockLiter, sisaStokAkhirRp,
        lgLiter,
        lgPct: penjualanLiter > 0 ? (lgLiter / penjualanLiter) * 100 : 0,
        lgRp,
        jumlahPenjualanBersihRp: Math.round(nilaiPenjualanBersihRp),
        labaKotorRp: labaKotorSegmen
      });
    });

    // Payroll & Laba Bersih
    let estGajiOp = 0;
    if (scheme.tipe_skema === 'gaji_pokok_murni') {
      estGajiOp = Math.round(scheme.nominal_gaji_pokok || 0);
    } else if (scheme.tipe_skema === 'hibrid') {
      estGajiOp = Math.round((scheme.nominal_gaji_pokok || 0) + (colSums.dasar_komisi * ratePerLiter));
    } else {
      estGajiOp = Math.round(colSums.dasar_komisi * ratePerLiter);
    }

    const gajiMode = $('#bdg-gaji-mode').val();
    if (gajiMode === 'auto') {
      $('#bdg-gaji-op').val(fmtInput(estGajiOp, 0)).prop('readonly', true);
    } else {
      $('#bdg-gaji-op').prop('readonly', false);
    }

    const gajiOpBase = parseNum($('#bdg-gaji-op').val());
    const thrOp = parseNum($('#bdg-thr-op').val());
    const gajiOpTotal = Math.round(gajiOpBase + thrOp);
    const gajiAdmin = Math.round(parseNum($('#bdg-gaji-admin').val()));
    const totalBiaya = Math.round(colSums.total_biaya + gajiOpTotal + gajiAdmin);
    const labaBersih = Math.round(totalLabaKotor - totalBiaya);

    const alokasiPct = parseNum($('#bdg-alokasi-pct').val());
    const alokasiModal = labaBersih > 0 ? Math.round(labaBersih * (alokasiPct / 100)) : 0;
    const labaDibagi90 = labaBersih > 0 ? Math.round(labaBersih - alokasiModal) : 0;
    const labaLalu = Math.round(parseNum($('#bdg-laba-lalu').val()));
    const totalLabaDibagi = Math.round(labaDibagi90 + labaLalu);

    // Modal Kerja (Sheet MODAL)
    const lastDay = dailyRows.length ? dailyRows[dailyRows.length - 1] : null;
    const lastBuyPrice = lastDay ? lastDay.hb : (rules[0]?.harga_beli || 0);
    const endingStockLiter = lastDay ? lastDay.stokAktual : openStok;
    const sisaDoKl = Math.round((openDoKl + (colSums.pembelian_do / 1000) - (colSums.bbm_datang / 1000)) * 1000) / 1000;
    const sisaDoRp = Math.round(sisaDoKl * 1000 * lastBuyPrice);
    const sisaStokRp = Math.round(endingStockLiter * lastBuyPrice);

    const bungaBank = Math.round(parseNum($('#bdg-bunga-bank').val()));
    const pajakBank = Math.round(parseNum($('#bdg-pajak-bank').val()));
    const kasKecil = Math.round(parseNum($('#bdg-kas-kecil').val()));
    const piutangAkhir = Math.round(parseNum($('#bdg-piutang-akhir').val()));
    const realBank = Math.round(parseNum($('#bdg-real-bank').val()));

    const penyusutanRugi = labaBersih < 0 ? labaBersih : 0;
    const penambahanModalLaba = labaBersih >= 0 ? alokasiModal : penyusutanRugi;
    const penambahanBersih = Math.round(penyusutanRugi - pajakBank + alokasiModal + bungaBank);
    const modalAkhir = Math.round(openModal + penambahanBersih);
    const konversiLiter = lastBuyPrice > 0 ? modalAkhir / lastBuyPrice : 0;

    const kasBelumDisetorDiluarBank = -runningBelumDisetor;
    const uangBankKomponenA = Math.round(openModal - sisaDoRp - sisaStokRp - kasBelumDisetorDiluarBank - kasKecil - piutangAkhir);
    const subtotalB = Math.round(bungaBank - pajakBank + labaDibagi90 + penambahanModalLaba);
    const subtotalC = Math.round(openModal + subtotalB);
    const estimasiBank = Math.round(modalAkhir + labaDibagi90 - sisaDoRp - sisaStokRp - kasBelumDisetorDiluarBank - kasKecil - piutangAkhir);
    const selisihBank = realBank > 0 ? Math.round(realBank - estimasiBank) : 0;

    const avgDailyLiter = activeDays > 0 ? colSums.penjualan_liter / activeDays : 0;
    const avgDailyRp = activeDays > 0 ? colSums.penjualan_rp / activeDays : 0;

    // Update KPI Strip
    $('#bdg-kpi-liter').text(fmtNum(colSums.penjualan_liter, 2) + ' ℓ');
    $('#bdg-kpi-omset').text('Omset: ' + fmtRp(colSums.penjualan_rp));
    $('#bdg-kpi-lg-val').text((colSums.losses_gain > 0 ? '+' : '') + fmtNum(colSums.losses_gain, 2) + ' ℓ')
      .css('color', colSums.losses_gain < -0.005 ? '#b91c1c' : (colSums.losses_gain > 0.005 ? '#047857' : '#0f172a'));
    $('#bdg-kpi-lg-rp').text('Valuasi: ' + fmtRp(colSums.losses_gain_rp));
    $('#bdg-kpi-lk').text(fmtRp(totalLabaKotor));
    $('#bdg-kpi-seg-info').text(`${segments.length} segmen | Rata2: ${fmtNum(avgDailyLiter, 1)} ℓ/hr`);
    $('#bdg-kpi-biaya').text(fmtRp(totalBiaya));
    $('#bdg-kpi-gaji-note').text(`Gaji: ${fmtRp(gajiOpTotal + gajiAdmin)} | Harian: ${fmtRp(colSums.total_biaya)}`);
    $('#bdg-kpi-lb').text(fmtRp(labaBersih)).css('color', labaBersih < 0 ? '#b91c1c' : '#047857');
    $('#bdg-kpi-dibagi').text('Bagi Hasil: ' + fmtRp(totalLabaDibagi));
    $('#bdg-kpi-modal').text(fmtRp(modalAkhir));
    $('#bdg-kpi-do').text('Sisa DO: ' + fmtNum(sisaDoKl, 2) + ' KL');

    renderInputGridFooter(colSums, activeDays, avgDailyLiter, avgDailyRp, lastDay ? lastDay.stokAktual : openStok);

    lastComputedModel = {
      skala, openTot, openStok, openHpp, openModal, openDoKl, openUnsetor,
      dailyRows, colSums, activeDays, avgDailyLiter, avgDailyRp,
      segments, totalLabaKotor,
      gajiOpBase, thrOp, gajiOpTotal, gajiAdmin, totalBiaya, labaBersih,
      alokasiPct, alokasiModal, labaDibagi90, labaLalu, totalLabaDibagi,
      sisaDoKl, sisaDoRp, endingStockLiter, sisaStokRp, lastBuyPrice,
      bungaBank, pajakBank, kasKecil, piutangAkhir, realBank,
      runningBelumDisetor, kasBelumDisetorDiluarBank, uangBankKomponenA,
      penyusutanRugi, penambahanModalLaba, subtotalB, subtotalC, modalAkhir, konversiLiter,
      estimasiBank, selisihBank
    };

    renderComputedSheets(lastComputedModel);
  }

  function renderInputGridFooter(c, activeDays, avgL, avgRp, endStok) {
    const showShiftCls = (shiftsPerDay > 1 || fullColumnsMode) ? '' : 'bdg-hide-col';
    const optCls = fullColumnsMode ? '' : 'bdg-hide-col';
    const foot = `
      <tr>
        <td class="bdg-sticky-1" style="text-align:left; background:#cbd5e1;">TOTAL (${activeDays} hr)</td>
        <td class="bdg-shift-col ${showShiftCls}"></td>
        <td class="bdg-shift-col ${showShiftCls}"></td>
        <td class="bdg-opt-col ${optCls}"></td>
        <td></td>
        <td>${fmtNum(c.test_pump, 2)}</td>
        <td class="bdg-opt-col ${optCls}">${fmtNum(c.bbm_keluar_lain, 2)}</td>
        <td>${fmtNum(c.pembelian_do, 0)}</td>
        <td>${fmtNum(c.bbm_datang, 0)}</td>
        <td></td>
        <td>${fmtNum(c.penjualan_liter, 2)}</td>
        <td>${fmtRp(c.penjualan_rp)}</td>
        <td>${fmtNum(endStok, 2)}</td>
        <td style="color:${c.losses_gain < -0.005 ? '#b91c1c' : '#047857'};">${(c.losses_gain > 0 ? '+' : '') + fmtNum(c.losses_gain, 2)}</td>
        <td>${fmtRp(c.ongkos_bongkar)}</td>
        <td>${fmtRp(c.listrik)}</td>
        <td>${fmtRp(c.air)}</td>
        <td>${fmtRp(c.internet)}</td>
        <td>${fmtRp(c.atk)}</td>
        <td>${fmtRp(c.cashback)}</td>
        <td>${fmtRp(c.biaya_tf)}</td>
        <td>${fmtRp(c.asuransi)}</td>
        <td>${fmtRp(c.lain_lain)}</td>
        <td></td>
        <td>${fmtRp(c.total_biaya)}</td>
        <td class="bdg-opt-col ${optCls}">${fmtRp(c.hutang_bakulan)}</td>
        <td>${fmtRp(c.setor_tunai)}</td>
        <td>${fmtRp(c.setor_transfer)}</td>
        <td>${fmtRp(c.setor_qris)}</td>
        <td class="bdg-opt-col ${optCls}">${fmtRp(c.piutang)}</td>
        <td></td>
      </tr>
      <tr class="bdg-foot-avg">
        <td class="bdg-sticky-1" style="text-align:left;">RATA-RATA / HR</td>
        <td class="bdg-shift-col ${showShiftCls}"></td>
        <td class="bdg-shift-col ${showShiftCls}"></td>
        <td class="bdg-opt-col ${optCls}"></td>
        <td></td><td></td>
        <td class="bdg-opt-col ${optCls}"></td>
        <td></td><td></td><td></td>
        <td>${fmtNum(avgL, 2)}</td>
        <td>${fmtRp(avgRp)}</td>
        <td></td>
        <td>${fmtNum(activeDays > 0 ? c.losses_gain / activeDays : 0, 2)}</td>
        <td colspan="17" style="text-align:left; padding-left:10px;">
          Total Setoran Masuk: <strong>${fmtRp(c.total_setoran)}</strong>
        </td>
      </tr>`;
    $('#bdg-grid-foot').html(foot);
  }

  function renderComputedSheets(m) {
    if (!m) return;
    const shopName = currentContext?.shop?.nama || 'Pertashop';
    const shopCode = currentContext?.shop?.kode || '-';
    const shopCorp = (currentContext?.shop?.company_name || (() => {
      const c = String(shopCode).toUpperCase();
      const n = String(shopName).toLowerCase();
      if (c === '4P.53143' || n.includes('kemutug')) return 'KPRI Kokarnaba Baturraden';
      if (c === '4P.53158' || n.includes('gumelar')) return 'CV Sinergy Petrajaya Abadi';
      if (c === '4P.53240' || n.includes('sumingkir')) return 'CV Kina Berkah Mandiri';
      if (c === '4P.53130' || n.includes('wlahar')) return 'CV Risqya Jaya Sentosa';
      return 'PT Serayu Agung Mandiri';
    })()).toUpperCase();
    const periodLabel = currentContext?.period_label || ($('#bdg-bulan-tahun').val() || '-');

    // Sheet 2: Full Computed Rekap Harian
    $('#bdg-rekap-title').text(`REKAP OPERASIONAL HARIAN - PERTASHOP ${shopName.toUpperCase()}`);
    $('#bdg-rekap-sub').text(`KODE OUTLET ${shopCode} | PERIODE ${periodLabel.toUpperCase()} | SKALA ${fmtNum(m.skala, 2)} ℓ/CM`);
    $('#bdg-rekap-corp').text(shopCorp);

    let rekapHtml = `
      <tr style="background:#f1f5f9; font-weight:700;">
        <td colspan="9">SALDO AWAL PERIODE SEBELUMNYA</td>
        <td class="text-right">${fmtNum(m.openStok, 2)}</td>
        <td class="text-right">${fmtNum(m.openDoKl * 1000, 0)}</td>
        <td colspan="10" class="text-right">Pendapatan Blm Disetor Periode Lalu:</td>
        <td class="text-right" style="color:${m.openUnsetor < 0 ? '#b91c1c' : '#0f172a'};">${fmtRp(m.openUnsetor)}</td>
        <td colspan="2"></td>
      </tr>`;

    m.dailyRows.forEach(r => {
      const active = r.penjualanLiter > 0 || r.bbmDatang > 0 || r.biayaHarian > 0 || r.totalSetoranHarian > 0;
      const rowStyle = r.bbmDatang > 0 ? 'background:#ecfdf5;' : (r.hasStokAktual && r.lgLiter <= -10 ? 'background:#fef2f2;' : '');
      rekapHtml += `
        <tr style="${rowStyle}">
          <td class="font-weight-bold text-nowrap">${escHtml(formatShortDay(r.tanggal))}</td>
          <td>${escHtml(r.operator)}</td>
          <td class="text-right">${fmtNum(r.totAwal, 2)}</td>
          <td class="text-right">${fmtNum(r.totAkhir, 2)}</td>
          <td class="text-right">${active ? fmtNum(r.keluarNozzle, 2) : '-'}</td>
          <td class="text-right">${r.testPump > 0 ? fmtNum(r.testPump, 2) : '-'}</td>
          <td class="text-right font-weight-bold">${active ? fmtNum(r.penjualanLiter, 2) : '-'}</td>
          <td class="text-right">${fmtRp(r.hj)}</td>
          <td class="text-right font-weight-bold">${active ? fmtRp(r.penjualanRp) : '-'}</td>
          <td class="text-right">${fmtNum(r.stokAwal, 2)}</td>
          <td class="text-right">${r.beliDo > 0 ? fmtNum(r.beliDo, 0) : '-'}</td>
          <td class="text-right font-weight-bold" style="color:#047857;">${r.bbmDatang > 0 ? fmtNum(r.bbmDatang, 0) : '-'}</td>
          <td class="text-right">${fmtNum(r.stokTeoritis, 2)}</td>
          <td class="text-right">${r.hasStokAktual ? fmtNum(r.stikCm, 1) : '-'}</td>
          <td class="text-right">${fmtNum(r.stokAktual, 2)}</td>
          <td class="text-right font-weight-bold" style="color:${r.lgLiter < -0.005 ? '#b91c1c' : (r.lgLiter > 0.005 ? '#047857' : '#334155')};">${r.hasStokAktual ? ((r.lgLiter > 0 ? '+' : '') + fmtNum(r.lgLiter, 2)) : '-'}</td>
          <td class="text-right">${r.hasStokAktual && r.lgRp !== 0 ? fmtRp(r.lgRp) : '-'}</td>
          <td class="text-right" title="${escHtml(r.ket)}">${r.biayaHarian > 0 ? fmtRp(r.biayaHarian) : '-'}</td>
          <td class="text-right">${active ? fmtRp(r.pendapatanHarian) : '-'}</td>
          <td class="text-right">${r.totalSetoranHarian > 0 ? fmtRp(r.totalSetoranHarian) : '-'}</td>
          <td class="text-right" style="color:${r.selisihSetor < 0 ? '#b91c1c' : '#047857'};">${active ? fmtRp(r.selisihSetor) : '-'}</td>
          <td class="text-right font-weight-bold" style="color:${r.akumulasiBelumDisetor < 0 ? '#b91c1c' : '#0f172a'};">${fmtRp(r.akumulasiBelumDisetor)}</td>
          <td class="text-right">${active ? fmtNum(r.dasarKomisi, 2) : '-'}</td>
          <td class="text-right">${active ? fmtRp(r.komisiRp) : '-'}</td>
        </tr>`;
    });
    $('#bdg-computed-rekap-body').html(rekapHtml);

    const c = m.colSums;
    $('#bdg-computed-rekap-foot').html(`
      <tr class="bdg-tr-sum">
        <td colspan="4">TOTAL PERIODE (${m.activeDays} HARI AKTIF)</td>
        <td class="text-right">${fmtNum(c.penjualan_liter + c.test_pump + c.bbm_keluar_lain, 2)}</td>
        <td class="text-right">${fmtNum(c.test_pump, 2)}</td>
        <td class="text-right">${fmtNum(c.penjualan_liter, 2)}</td>
        <td></td>
        <td class="text-right">${fmtRp(c.penjualan_rp)}</td>
        <td></td>
        <td class="text-right">${fmtNum(c.pembelian_do, 0)}</td>
        <td class="text-right">${fmtNum(c.bbm_datang, 0)}</td>
        <td></td><td></td>
        <td class="text-right">${fmtNum(m.endingStockLiter, 2)}</td>
        <td class="text-right" style="color:${c.losses_gain < 0 ? '#b91c1c' : '#047857'};">${(c.losses_gain > 0 ? '+' : '') + fmtNum(c.losses_gain, 2)}</td>
        <td class="text-right">${fmtRp(c.losses_gain_rp)}</td>
        <td class="text-right">${fmtRp(c.total_biaya)}</td>
        <td class="text-right">${fmtRp(c.pendapatan_bersih)}</td>
        <td class="text-right">${fmtRp(c.total_setoran)}</td>
        <td class="text-right">${fmtRp(m.runningBelumDisetor - m.openUnsetor)}</td>
        <td class="text-right">${fmtRp(m.runningBelumDisetor)}</td>
        <td class="text-right">${fmtNum(c.dasar_komisi, 2)}</td>
        <td class="text-right">${fmtRp(c.komisi_rp)}</td>
      </tr>`);

    // Sheet 3: Official Hal 1 (Stok, Penjualan & Laba Kotor)
    let priceHeaderRows = m.segments.map(s => `
      <tr>
        <td class="font-weight-bold">Harga Beli ${s.index}: Rp ${fmtNum(s.hb, 3)}</td>
        <td class="font-weight-bold">Harga Jual ${s.index}: ${fmtRp(s.hj)}</td>
        <td>Margin ${s.index}: <strong>Rp ${fmtNum(s.margin, 2)} / ℓ</strong></td>
        <td>Periode: ${escHtml(s.startDate)} s/d ${escHtml(s.endDate)} (${s.daysCount} hr)</td>
      </tr>`).join('');

    let segBlocksHtml = m.segments.map(s => `
      <div class="bdg-seg-box">
        <div class="d-flex justify-content-between align-items-center mb-2 pb-1" style="border-bottom:1.5px solid #14261b;">
          <strong style="font-size:13.5px; color:#14261b;">SEGMEN HARGA #${s.index} (${escHtml(s.startDate)} s/d ${escHtml(s.endDate)})</strong>
          <span class="badge badge-dark px-2 py-1" style="font-size:12px;">PEMBELIAN &amp; PENJUALAN ${s.index}</span>
        </div>
        <table class="bdg-formal-table mb-2">
          <tbody>
            <tr style="background:#f8fafc;"><td colspan="4" class="font-weight-bold">I. PEMBELIAN ${s.index}</td></tr>
            <tr>
              <td>Stok Awal</td>
              <td class="text-right">${fmtNum(s.stokAwal, 2)} ℓ</td>
              <td class="text-right">@ Rp ${fmtNum(s.hbStokAwal, 3)}</td>
              <td class="text-right font-weight-bold">${fmtRp(s.stokAwalRp)}</td>
            </tr>
            <tr>
              <td>BBM Datang Masuk Tangki (${fmtNum(s.bbmDatang / 1000, 2)} KL)</td>
              <td class="text-right">${fmtNum(s.bbmDatang, 2)} ℓ</td>
              <td class="text-right">@ Rp ${fmtNum(s.hb, 3)}</td>
              <td class="text-right font-weight-bold">${fmtRp(s.bbmDatangRp)}</td>
            </tr>
            <tr class="bdg-tr-sum">
              <td>A. Jumlah Pembelian ${s.index}</td>
              <td class="text-right">${fmtNum(s.jumlahPembelianLiter, 2)} ℓ</td>
              <td></td>
              <td class="text-right">${fmtRp(s.jumlahPembelianRp)}</td>
            </tr>
            <tr style="background:#f8fafc;"><td colspan="4" class="font-weight-bold">II. PENJUALAN ${s.index}</td></tr>
            <tr>
              <td>a. Totalisator Akhir</td>
              <td class="text-right">${fmtNum(s.totAkhir, 3)} ℓ</td>
              <td colspan="2"></td>
            </tr>
            <tr>
              <td>b. Totalisator Awal</td>
              <td class="text-right">${fmtNum(s.totAwal, 3)} ℓ</td>
              <td colspan="2"></td>
            </tr>
            <tr>
              <td>c. Total Keluar Nozzle (a - b)</td>
              <td class="text-right">${fmtNum(s.keluarNozzle, 2)} ℓ</td>
              <td>d. Test Pump / Keluar Lain: ${fmtNum(s.testPump + s.keluarLain, 2)} ℓ</td>
              <td></td>
            </tr>
            <tr>
              <td class="font-weight-bold">B. Jumlah Penjualan Aktual ${s.index}</td>
              <td class="text-right font-weight-bold">${fmtNum(s.penjualanLiter, 2)} ℓ</td>
              <td class="text-right">@ ${fmtRp(s.hj)}</td>
              <td class="text-right font-weight-bold">${fmtRp(s.penjualanRp)}</td>
            </tr>
            <tr>
              <td>Sisa Stok Teoritis ${s.index} (A - B)</td>
              <td class="text-right">${fmtNum(s.stokTeoritis, 2)} ℓ</td>
              <td class="text-right">@ Rp ${fmtNum(s.hb, 3)}</td>
              <td class="text-right">${fmtRp(s.sisaStokTeoritisRp)}</td>
            </tr>
            <tr>
              <td>Losses / Gain (${s.lgLiter < -0.005 ? 'Losses' : (s.lgLiter > 0.005 ? 'Gain' : 'Pas')}: ${fmtNum(s.lgPct, 2)}%)</td>
              <td class="text-right font-weight-bold" style="color:${s.lgLiter < 0 ? '#b91c1c' : '#047857'};">${(s.lgLiter > 0 ? '+' : '') + fmtNum(s.lgLiter, 2)} ℓ</td>
              <td class="text-right">@ Rp ${fmtNum(s.hb, 3)}</td>
              <td class="text-right font-weight-bold" style="color:${s.lgRp < 0 ? '#b91c1c' : '#047857'};">${fmtRp(s.lgRp)}</td>
            </tr>
            <tr>
              <td>III. Sisa Stok Akhir Fisik ${s.index} (${s.stikCm > 0 ? fmtNum(s.stikCm, 1) + ' cm × ' + fmtNum(m.skala, 2) : 'Teoritis'})</td>
              <td class="text-right font-weight-bold">${fmtNum(s.endingStockLiter, 2)} ℓ</td>
              <td class="text-right">@ Rp ${fmtNum(s.hb, 3)}</td>
              <td class="text-right font-weight-bold">${fmtRp(s.sisaStokAkhirRp)}</td>
            </tr>
            <tr class="bdg-tr-sum">
              <td colspan="3">C. Jumlah Penjualan Bersih ${s.index} (Penjualan + Nilai Sisa Stok Akhir)</td>
              <td class="text-right">${fmtRp(s.jumlahPenjualanBersihRp)}</td>
            </tr>
            <tr class="bdg-tr-highlight">
              <td colspan="3">TOTAL LABA KOTOR SEGMEN ${s.index} (C - A)</td>
              <td class="text-right">${fmtRp(s.labaKotorRp)}</td>
            </tr>
          </tbody>
        </table>
      </div>`).join('');

    $('#bdg-computed-hal1-content').html(`
      <div class="bdg-doc-head">
        <h2 class="bdg-doc-title">LAPORAN STOK, PENJUALAN &amp; LABA KOTOR PERIODE ${escHtml(periodLabel.toUpperCase())}</h2>
        <p class="bdg-doc-sub">PERTASHOP ${escHtml(shopCode)} ${escHtml(shopName.toUpperCase())}</p>
        <p class="bdg-doc-corp">${escHtml(shopCorp)}</p>
      </div>
      <table class="bdg-formal-table mb-3">
        <tbody>
          ${priceHeaderRows}
          <tr style="background:#f8fafc;">
            <td colspan="2" class="font-weight-bold">Rata-rata Omset Harian (${m.activeDays} hari aktif)</td>
            <td class="font-weight-bold">${fmtNum(m.avgDailyLiter, 2)} ℓ / hari</td>
            <td class="font-weight-bold">${fmtRp(m.avgDailyRp)} / hari</td>
          </tr>
        </tbody>
      </table>
      ${segBlocksHtml}
      <div class="row">
        <div class="col-md-6 mb-3 mb-md-0">
          <table class="bdg-formal-table">
            <thead><tr><th colspan="2">IV. Sisa Stock DO di Maos (PERTAMAX)</th></tr></thead>
            <tbody>
              <tr><td>Stok DO Awal</td><td class="text-right">${fmtNum(m.openDoKl, 2)} KL</td></tr>
              <tr><td>Setor / Tebus DO Bulan Ini</td><td class="text-right">${fmtNum(c.pembelian_do / 1000, 2)} KL</td></tr>
              <tr class="bdg-tr-sum"><td>Jumlah DO Tersedia</td><td class="text-right">${fmtNum(m.openDoKl + (c.pembelian_do / 1000), 2)} KL</td></tr>
              <tr><td>BBM Datang Masuk Tangki</td><td class="text-right">${fmtNum(c.bbm_datang / 1000, 2)} KL</td></tr>
              <tr class="bdg-tr-highlight"><td>Sisa Stock DO di Maos</td><td class="text-right">${fmtNum(m.sisaDoKl, 2)} KL</td></tr>
            </tbody>
          </table>
        </div>
        <div class="col-md-6">
          <table class="bdg-formal-table">
            <thead><tr><th colspan="2">Rekapitulasi Grand Total Laba Kotor</th></tr></thead>
            <tbody>
              <tr><td>Total Volume Terjual Bersih</td><td class="text-right font-weight-bold">${fmtNum(c.penjualan_liter, 2)} ℓ</td></tr>
              <tr><td>Total Omset Penjualan BBM</td><td class="text-right font-weight-bold">${fmtRp(c.penjualan_rp)}</td></tr>
              <tr><td>Total Akumulasi Losses / Gain</td><td class="text-right" style="color:${c.losses_gain < 0 ? '#b91c1c' : '#047857'};">${(c.losses_gain > 0 ? '+' : '') + fmtNum(c.losses_gain, 2)} ℓ (${fmtRp(c.losses_gain_rp)})</td></tr>
              <tr class="bdg-tr-highlight"><td style="font-size:14px;">GRAND TOTAL LABA KOTOR</td><td class="text-right" style="font-size:15px;">${fmtRp(m.totalLabaKotor)}</td></tr>
            </tbody>
          </table>
        </div>
      </div>
    `);

    // Sheet 4: Official Hal 2 (Laba Bersih & Profit Sharing)
    const expItems = [
      ['1.', 'GAJI OPERATOR' + (m.thrOp > 0 ? ' + THR / BONUS' : ''), m.gajiOpTotal],
      ['2.', 'GAJI ADMIN', m.gajiAdmin],
      ['3.', 'BIAYA CURAH', c.ongkos_bongkar],
      ['4.', 'LISTRIK', c.listrik],
      ['5.', 'PDAM / AIR BERSIH', c.air],
      ['6.', 'INTERNET', c.internet],
      ['7.', 'FOTOCOPY & ATK', c.atk],
      ['8.', 'CASHBACK', c.cashback],
      ['9.', 'BIAYA TRANSFER', c.biaya_tf],
      ['10.', 'ASURANSI', c.asuransi],
      ['11.', 'LAIN2', c.lain_lain],
    ];
    const investors = currentContext?.investors || [];
    const invRowsHtml = investors.length
      ? investors.map((inv, idx) => {
          const nominal = Math.round(m.totalLabaDibagi * (inv.persentase / 100));
          return `
            <tr>
              <td class="text-center">${idx + 1}.</td>
              <td class="font-weight-bold">${escHtml(inv.nama)}</td>
              <td class="text-right">${fmtNum(inv.persentase, 2)}%</td>
              <td class="text-right font-weight-bold" style="color:#047857;">${fmtRp(nominal)}</td>
              <td>${escHtml(inv.rekening || '-')}</td>
            </tr>`;
        }).join('')
      : '<tr><td colspan="5" class="text-center text-muted py-3">Belum ada data pemegang saham pada master Pertashop ini.</td></tr>';

    $('#bdg-computed-hal2-content').html(`
      <div class="bdg-doc-head">
        <h2 class="bdg-doc-title">PERHITUNGAN LABA BERSIH PERIODE ${escHtml(periodLabel.toUpperCase())}</h2>
        <p class="bdg-doc-sub">PERTASHOP ${escHtml(shopCode)} ${escHtml(shopName.toUpperCase())}</p>
        <p class="bdg-doc-corp">${escHtml(shopCorp)}</p>
      </div>
      <div class="row">
        <div class="col-lg-6 mb-3 mb-lg-0">
          <table class="bdg-formal-table">
            <thead><tr><th style="width:42px;">No</th><th>Pos Pendapatan &amp; Pengeluaran</th><th class="text-right">Nominal (Rp)</th></tr></thead>
            <tbody>
              <tr style="background:#f8fafc;"><td colspan="3" class="font-weight-bold">PENDAPATAN</td></tr>
              <tr class="bdg-tr-sum"><td>A.</td><td>TOTAL LABA KOTOR</td><td class="text-right">${fmtRp(m.totalLabaKotor)}</td></tr>
              <tr style="background:#f8fafc;"><td colspan="3" class="font-weight-bold">PENGELUARAN OPERASIONAL</td></tr>
              ${expItems.map(([no, lbl, val]) => `<tr><td>${no}</td><td>${lbl}</td><td class="text-right">${fmtRp(val)}</td></tr>`).join('')}
              <tr class="bdg-tr-sum"><td>B.</td><td>TOTAL BIAYA OPERASIONAL</td><td class="text-right" style="color:#b91c1c;">${fmtRp(m.totalBiaya)}</td></tr>
              <tr class="bdg-tr-highlight"><td colspan="2">LABA BERSIH PERIODE INI (A - B)</td><td class="text-right">${fmtRp(m.labaBersih)}</td></tr>
              <tr><td colspan="2">Alokasi Penambahan Modal Dasar (${fmtNum(m.alokasiPct, 1)}% Profit)</td><td class="text-right">- ${fmtRp(m.alokasiModal)}</td></tr>
              <tr><td colspan="2">Saldo Laba Bersih Dibagi (${fmtNum(Math.max(0, 100 - m.alokasiPct), 1)}% Profit)</td><td class="text-right font-weight-bold">${fmtRp(m.labaDibagi90)}</td></tr>
              <tr><td colspan="2">Saldo Laba Bersih Bulan Sebelumnya yg Belum Dibagi</td><td class="text-right">${fmtRp(m.labaLalu)}</td></tr>
              <tr class="bdg-tr-highlight"><td colspan="2">TOTAL SALDO LABA BERSIH YANG DIBAGI</td><td class="text-right">${fmtRp(m.totalLabaDibagi)}</td></tr>
            </tbody>
          </table>
        </div>
        <div class="col-lg-6">
          <h3 style="font-size:14px; font-weight:800; color:#14261b; margin-bottom:8px;">PEMBAGIAN LABA BERSIH (PROFIT SHARING INVESTOR)</h3>
          <table class="bdg-formal-table">
            <thead>
              <tr>
                <th style="width:40px;">No</th>
                <th>Nama Investor</th>
                <th class="text-right">Porsi</th>
                <th class="text-right">Nominal Bagian</th>
                <th>Rekening Transfer</th>
              </tr>
            </thead>
            <tbody>${invRowsHtml}</tbody>
          </table>
        </div>
      </div>
    `);

    // Sheet 5: Official Hal 3 (Posisi Modal Kerja / MODAL)
    $('#bdg-computed-hal3-content').html(`
      <div class="bdg-doc-head">
        <h2 class="bdg-doc-title">POSISI MODAL KERJA PERIODE ${escHtml(periodLabel.toUpperCase())}</h2>
        <p class="bdg-doc-sub">PERTASHOP ${escHtml(shopCode)} ${escHtml(shopName.toUpperCase())}</p>
        <p class="bdg-doc-corp">${escHtml(shopCorp)}</p>
      </div>
      <div class="row">
        <div class="col-lg-7 mb-3 mb-lg-0">
          <table class="bdg-formal-table">
            <thead><tr><th style="width:42px;">No</th><th>Komponen Posisi Modal Kerja</th><th>Keterangan Fisik</th><th class="text-right">Nominal (Rp)</th></tr></thead>
            <tbody>
              <tr class="bdg-tr-sum"><td></td><td colspan="2">Saldo Awal Modal Periode Bulan Sebelumnya</td><td class="text-right">${fmtRp(m.openModal)}</td></tr>
              <tr><td>1</td><td>DO yang Masih Ada di Pertamina</td><td>${fmtNum(m.sisaDoKl * 1000, 0)} ℓ × Rp ${fmtNum(m.lastBuyPrice, 3)}</td><td class="text-right">${fmtRp(m.sisaDoRp)}</td></tr>
              <tr><td>2</td><td>Uang di Bank Periode Bulan Ini (Porsi Modal Awal)</td><td>Penyeimbang Neraca A</td><td class="text-right">${fmtRp(m.uangBankKomponenA)}</td></tr>
              <tr><td>3</td><td>Kas Kecil di Pertashop (Tunai)</td><td>Kas Operasional</td><td class="text-right">${fmtRp(m.kasKecil)}</td></tr>
              <tr><td>4</td><td>Sisa Stok yang Masih Ada di Pertashop</td><td>${fmtNum(m.endingStockLiter, 2)} ℓ × Rp ${fmtNum(m.lastBuyPrice, 3)}</td><td class="text-right">${fmtRp(m.sisaStokRp)}</td></tr>
              <tr><td>5</td><td>Hasil Penjualan Belum Disetor di Akhir Periode</td><td>${m.runningBelumDisetor < 0 ? 'Kurang Setor' : (m.runningBelumDisetor > 0 ? 'Lebih Setor' : 'Klop')}</td><td class="text-right">${fmtRp(m.kasBelumDisetorDiluarBank)}</td></tr>
              <tr><td>6</td><td>Piutang Akhir Periode</td><td>Piutang Pelanggan</td><td class="text-right">${fmtRp(m.piutangAkhir)}</td></tr>
              <tr class="bdg-tr-sum"><td>A.</td><td colspan="2">Sub Total Saldo Akhir Modal (1 s/d 6)</td><td class="text-right">${fmtRp(m.openModal)}</td></tr>
              <tr><td>7</td><td colspan="2">Bunga Bank Periode Bulan Ini (+)</td><td class="text-right" style="color:#047857;">${fmtRp(m.bungaBank)}</td></tr>
              <tr><td>8</td><td colspan="2">Pajak &amp; Biaya Bank Periode Bulan Ini (-)</td><td class="text-right" style="color:#b91c1c;">${fmtRp(-m.pajakBank)}</td></tr>
              <tr><td>9</td><td colspan="2">Profit Sharing yang Dibagi ke Investor</td><td class="text-right">${fmtRp(m.labaDibagi90)}</td></tr>
              <tr><td>10</td><td colspan="2">Penambahan / Pengurangan Modal dari Keuntungan Bulan Ini</td><td class="text-right" style="color:${m.penambahanModalLaba < 0 ? '#b91c1c' : '#047857'};">${fmtRp(m.penambahanModalLaba)}</td></tr>
              <tr class="bdg-tr-sum"><td>B.</td><td colspan="2">Sub Total Penambahan Modal (7 + 8 + 9 + 10)</td><td class="text-right">${fmtRp(m.subtotalB)}</td></tr>
              <tr class="bdg-tr-sum"><td>C.</td><td colspan="2">Sub Total Saldo Akhir Modal (A + B)</td><td class="text-right">${fmtRp(m.subtotalC)}</td></tr>
              <tr class="bdg-tr-highlight"><td>D.</td><td colspan="2">TOTAL SALDO AKHIR MODAL KERJA (C - 9)</td><td class="text-right">${fmtRp(m.modalAkhir)}</td></tr>
            </tbody>
          </table>
        </div>
        <div class="col-lg-5">
          <table class="bdg-formal-table mb-3">
            <thead><tr><th colspan="2">Rekonsiliasi Uang di Bank &amp; Konversi Liter</th></tr></thead>
            <tbody>
              <tr><td>Estimasi Uang di Bank (Sebelum Transfer Bagi Hasil)</td><td class="text-right font-weight-bold">${fmtRp(m.estimasiBank)}</td></tr>
              <tr><td>Real Saldo Rekening Bank (Input Cek)</td><td class="text-right">${m.realBank > 0 ? fmtRp(m.realBank) : '-'}</td></tr>
              <tr class="bdg-tr-sum"><td>Selisih Rekening Bank vs Sistem</td><td class="text-right" style="color:${m.selisihBank < 0 ? '#b91c1c' : '#047857'};">${m.realBank > 0 ? fmtRp(m.selisihBank) : 'Belum diisi'}</td></tr>
              <tr><td>Harga Tebus BBM Akhir Periode</td><td class="text-right">Rp ${fmtNum(m.lastBuyPrice, 3)} / ℓ</td></tr>
              <tr class="bdg-tr-highlight"><td>Konversi Total Modal Akhir ke Liter BBM</td><td class="text-right">${fmtNum(m.konversiLiter, 2)} ℓ</td></tr>
            </tbody>
          </table>
        </div>
      </div>
    `);
  }

  function loadContext() {
    const shopId = $('#bdg-shop-id').val();
    const bulanTahun = $('#bdg-bulan-tahun').val();
    if (!shopId || !bulanTahun) return;

    const banner = $('#bdg-context-banner');
    banner.removeClass('d-none alert-warning alert-danger').addClass('alert-info')
      .text('Memuat konteks cabang dan memeriksa sambungan saldo bulan sebelumnya...');

    const params = { shop_id: shopId, bulan_tahun: bulanTahun };
    if (editFileId) params.edit_file_id = editFileId;

    $.get(URL_CONTEXT, params)
      .done(function(res) {
        currentContext = res;
        shiftsPerDay = res.shop.default_shifts_per_day || 1;
        $('#bdg-mode-badge').text(
          res.shop.is_shift_based
            ? 'Cabang Multi-Shift (2 Shift/Hari)'
            : 'Cabang Reguler (1 Baris/Hari)'
        );

        if (res.saved_grid_input) {
          editFileId = res.existing_file?.id || editFileId;
          banner.removeClass('d-none alert-info alert-danger').addClass('alert-warning')
            .html(`<strong>Mode Edit Arsip:</strong> Memuat data arsip <strong>${escHtml(res.period_label)}</strong> yang sudah tersimpan. Simpan untuk memperbarui arsip ini.`);
          applyGridInput(res.saved_grid_input);
        } else {
          editFileId = null;
          if (res.previous_archive) {
            banner.removeClass('d-none alert-warning alert-danger').addClass('alert-info')
              .html(`<strong>Auto-Sambung Aktif:</strong> Saldo awal (Totalisator, Stok, HPP, Modal, Sisa DO, Belum Disetor) otomatis tersambung dari arsip <strong>${escHtml(res.previous_archive.label)}</strong>.`);
          } else {
            banner.addClass('d-none');
          }

          $('#bdg-skala').val(fmtInput(res.shop.skala || 21.49, 3));
          $('#bdg-open-stik-cm').val('');
          $('#bdg-open-tot').val(res.opening.totalisator_awal > 0 ? fmtFixed(res.opening.totalisator_awal, 3) : '');
          $('#bdg-open-stok').val(res.opening.stok_awal > 0 ? fmtInput(res.opening.stok_awal, 3) : '');
          $('#bdg-open-hpp').val(res.opening.harga_beli_stok_awal > 0 ? fmtInput(res.opening.harga_beli_stok_awal, 3) : '');
          $('#bdg-open-modal').val(res.opening.saldo_awal_modal > 0 ? fmtInput(res.opening.saldo_awal_modal, 3) : '');
          $('#bdg-open-do').val(res.opening.sisa_do_awal_kl > 0 ? fmtInput(res.opening.sisa_do_awal_kl, 3) : '');
          $('#bdg-open-unsetor').val(res.opening.belum_disetor_awal !== 0 ? fmtInput(res.opening.belum_disetor_awal, 3) : '');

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
          $('#bdg-laba-lalu').val('');
          $('#bdg-bunga-bank').val('');
          $('#bdg-pajak-bank').val('');
          $('#bdg-kas-kecil').val('');
          $('#bdg-piutang-akhir').val('');
          $('#bdg-real-bank').val('');

          renderEmptyMonth(res.bulan_tahun, shiftsPerDay);
        }
        resetHistory();
      })
      .fail(function() {
        banner.removeClass('d-none alert-info alert-warning').addClass('alert-danger')
          .text('Gagal memuat konteks cabang. Periksa koneksi internet lalu ubah pilihan Pertashop atau Bulan untuk memuat ulang.');
      });
  }

  // Sheet Tab Switching
  $(document).on('click', '.bdg-sheet-tab', function() {
    const target = $(this).data('sheet');
    $('.bdg-sheet-tab').removeClass('active').attr('aria-selected', 'false');
    $(this).addClass('active').attr('aria-selected', 'true');
    $('.bdg-sheet-pane').addClass('d-none');
    $(`#bdg-sheet-${target}`).removeClass('d-none');
  });

  // Helper: Stik Awal (cm) -> Stok Awal (Liter)
  $('#bdg-open-stik-cm').on('input', function() {
    const cm = parseNum($(this).val());
    const skala = Math.max(0.1, parseNum($('#bdg-skala').val()) || 21.49);
    if (cm > 0) {
      $('#bdg-open-stok').val(Math.round(cm * skala * 1000) / 1000);
      recalculateAll();
    }
  });

  // Helper: Tebus DO 2KL -> Harga Beli / Liter
  $(document).on('input', '.bdg-p-tebus', function() {
    const tebus = parseNum($(this).val());
    if (tebus > 0) {
      const hb = Math.round((tebus / 2000) * 1000) / 1000;
      $(this).closest('.bdg-price-row').find('.bdg-p-beli').val(hb);
      recalculateAll();
    }
  });

  // Helper: Quick fill Gaji Admin Rp 500.000
  $('#bdg-fill-admin-500').on('click', function() {
    $('#bdg-gaji-admin').val(fmtInput(500000, 0));
    recalculateAll();
    pushUndoSnapshot();
  });

  // Toggle Compact (Mandatory Only) vs Full 25 Columns
  $('#bdg-btn-col-compact').on('click', function() {
    fullColumnsMode = false;
    applyColumnVisibility();
    recalculateAll();
  });
  $('#bdg-btn-col-full').on('click', function() {
    fullColumnsMode = true;
    applyColumnVisibility();
    recalculateAll();
  });

  // 1-Click Copy Terima BBM -> Beli DO
  $('#bdg-copy-datang-to-do').on('click', function() {
    $('#bdg-grid-body tr.bdg-row').each(function() {
      const tr = $(this);
      const datang = parseNum(tr.find('[data-field="bbm_datang"]').val());
      const beliEl = tr.find('[data-field="pembelian_do"]');
      if (datang > 0 && parseNum(beliEl.val()) <= 0) {
        beliEl.val(datang);
      }
    });
    recalculateAll();
    pushUndoSnapshot();
  });

  // Auto-strip thousand separators on focus for effortless editing, and auto-format on blur
  $(document).on('focus', '.bdg-wrap input[inputmode="decimal"]', function() {
    if (this.readOnly || this.disabled) return;
    const raw = String($(this).val() || '').trim();
    if (raw === '' || raw.startsWith('=')) return;
    const val = parseNum(raw);
    if (val === 0 && raw !== '0') return;
    $(this).val(String(Math.round(val * 1000) / 1000).replace('.', ','));
  });

  // Evaluate inline arithmetic formulas (e.g. "=65.57*200+30*200") and auto-format Indonesian thousands on blur
  $(document).on('blur', '.bdg-wrap input[inputmode="decimal"]', function() {
    if (this.readOnly || this.disabled) return;
    const field = $(this).data('field');
    if (field === 'operator' || field === 'ket_pengeluaran' || field === 'shift_ke') return;
    const raw = String($(this).val() || '').trim();
    if (raw === '') return;

    const isTotalisatorField = (field === 'totalisator_awal' || field === 'totalisator_akhir' || this.id === 'bdg-open-tot');
    const formatVal = (v) => isTotalisatorField ? fmtFixed(v, 3) : fmtInput(v, 3);

    if (raw.startsWith('=') || (/[+*/]/.test(raw) && /^[0-9.,+\-*/()\s]+$/.test(raw))) {
      const val = parseNum(raw);
      $(this).attr('title', `Rumus: ${raw}`).val(val !== 0 ? formatVal(val) : '');
      recalculateAll();
      scheduleUndoSnapshot();
      return;
    }

    const val = parseNum(raw);
    if (val !== 0) {
      $(this).val(formatVal(val));
    } else if (raw === '0' || $(this).attr('placeholder') === '0') {
      $(this).val(isTotalisatorField ? '0,000' : '0');
    } else {
      $(this).val('');
    }
  });

  // Excel-like Keyboard Navigation: Enter / ArrowDown moves down same column; ArrowUp moves up
  $(document).on('keydown', '#bdg-grid-body .bdg-cell-input', function(e) {
    if (e.key !== 'Enter' && e.key !== 'ArrowDown' && e.key !== 'ArrowUp') return;
    const field = $(this).data('field');
    const allRows = $('#bdg-grid-body tr.bdg-row');
    const curIdx = allRows.index($(this).closest('tr'));
    const nextIdx = (e.key === 'ArrowUp') ? curIdx - 1 : curIdx + 1;
    if (nextIdx >= 0 && nextIdx < allRows.length) {
      e.preventDefault();
      const target = allRows.eq(nextIdx).find(`[data-field="${field}"]`);
      if (target.length) {
        target.focus().select();
      }
    }
  });

  // Direct Grid Ctrl+V Paste (single vertical column OR visible multi-column block)
  $(document).on('paste', '#bdg-grid-body .bdg-cell-input', function(e) {
    const clipboard = (e.originalEvent || e).clipboardData?.getData('text/plain');
    if (!clipboard || (!clipboard.includes('\t') && !clipboard.includes('\n'))) {
      return;
    }
    e.preventDefault();

    const startInput = $(this);
    const startField = startInput.data('field');
    const visibleFields = getVisibleEditableFields();
    const startColIdx = visibleFields.indexOf(startField);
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
        const fieldName = visibleFields[startColIdx + cOffset];
        if (!fieldName) return;
        const trimmed = val.trim();
        const cleanVal = (fieldName === 'operator' || fieldName === 'ket_pengeluaran')
          ? trimmed
          : (trimmed === '' || trimmed === '-' ? '' : parseNum(trimmed));
        targetRow.find(`[data-field="${fieldName}"]`).val(cleanVal);
      });
    });

    recalculateAll();
  });

  // Smart Paste Modal from Raw Excel Sheets (REKAP KLB/KLT/PGL/SMK & Shift Gumelar)
  function openPasteModal() {
    $('#bdg-paste-modal').addClass('open');
    setTimeout(() => $('#bdg-raw-paste-area').focus(), 50);
  }
  function closePasteModal() {
    $('#bdg-paste-modal').removeClass('open');
  }
  $('#bdg-btn-smart-paste').on('click', openPasteModal);
  $('#bdg-close-paste-modal, #bdg-cancel-paste-btn').on('click', closePasteModal);
  $('#bdg-paste-modal').on('click', function(e) {
    if (e.target === this) closePasteModal();
  });
  $(document).on('keydown', function(e) {
    if (e.key === 'Escape' && $('#bdg-paste-modal').hasClass('open')) {
      closePasteModal();
    }
  });

  $('#bdg-apply-paste-btn').on('click', function() {
    const rawText = $('#bdg-raw-paste-area').val() || '';
    if (!rawText.trim()) {
      alert('Tempelkan data dari Excel terlebih dahulu.');
      return;
    }

    const lines = rawText.replace(/\r\n/g, '\n').replace(/\r/g, '\n').split('\n').filter(l => l.trim() !== '');
    let mode = $('#bdg-raw-paste-format').val();
    const firstCols = lines[0].split('\t');

    if (mode === 'auto') {
      const joinedTop = lines.slice(0, 3).join(' ').toLowerCase();
      if (joinedTop.includes('hutang bakulan') || firstCols.length >= 42) {
        mode = 'rekap_klb';
      } else if (firstCols.length >= 34 || joinedTop.includes('toritis') || joinedTop.includes('ongkos bongkar')) {
        mode = 'rekap_std';
      } else {
        mode = 'shift_gumelar';
      }
    }

    const bulanTahun = $('#bdg-bulan-tahun').val();
    const [yr, mo] = bulanTahun.split('-').map(Number);
    const maxDays = new Date(yr, mo, 0).getDate();
    const parsedRows = [];
    let currentDay = 0;
    let shiftCounter = 0;

    lines.forEach((line) => {
      const c = line.split('\t');
      const lowLine = line.toLowerCase();
      if (lowLine.includes('totalisator') || lowLine.includes('volume (') || lowLine.includes('rata-rata') || lowLine.includes('blm disetor periode')) {
        return;
      }

      if (mode === 'shift_gumelar') {
        // Columns A..V: A=No, B=Tanggal, C=Operator, D=TotAwal, E=TotAkhir, J=TestPump, K=Curah(Terima), L=Stik, Q=Pengeluaran, R=Ket, U=QRIS, V=SetorTunai
        const noDay = parseInt(c[0], 10);
        if (!isNaN(noDay) && noDay >= 1 && noDay <= maxDays) {
          currentDay = noDay;
          shiftCounter = 0;
        }
        if (currentDay < 1 || currentDay > maxDays) return;

        const op = (c[2] || '').trim();
        const totAwal = parseNum(c[3]);
        const totAkhir = parseNum(c[4]);
        const stik = parseNum(c[11]);
        const curah = parseNum(c[10]);
        const exp = parseNum(c[16]);
        // Skip empty 3rd subtotal row in Gumelar sheet where operator is blank and totAkhir == totAwal
        if (!op && (totAkhir <= 0 || Math.abs(totAkhir - totAwal) < 0.0001) && curah <= 0 && exp <= 0) {
          return;
        }
        shiftCounter++;
        const dateStr = `${yr}-${String(mo).padStart(2, '0')}-${String(currentDay).padStart(2, '0')}`;
        parsedRows.push({
          tanggal: dateStr,
          shift_ke: shiftCounter,
          operator: op,
          totalisator_awal: totAwal,
          totalisator_akhir: totAkhir,
          test_pump: parseNum(c[9]),
          bbm_datang: curah,
          stik_akhir_cm: stik,
          lain_lain: exp,
          ket_pengeluaran: (c[17] || '').trim(),
          setor_qris: parseNum(c[20]),
          setor_tunai: parseNum(c[21])
        });
      } else {
        // Standard REKAP sheet A..AP (1 row per day)
        // Detect offset in case user started selection at col D (Tot Awal) instead of col A (Tgl)
        let offset = 0;
        const firstNum = parseNum(c[0]);
        if (firstNum > 1000 && c.length < 38) {
          offset = -3; // Started at D (Tot Awal)
        }
        const getC = (idx) => (idx + offset >= 0 && idx + offset < c.length) ? c[idx + offset] : '';

        let dayNum = offset === 0 ? parseInt(c[0], 10) : (parsedRows.length + 1);
        if (isNaN(dayNum) || dayNum < 1 || dayNum > maxDays) return;

        const dateStr = `${yr}-${String(mo).padStart(2, '0')}-${String(dayNum).padStart(2, '0')}`;
        const isKlb = (mode === 'rekap_klb');

        parsedRows.push({
          tanggal: dateStr,
          shift_ke: 1,
          operator: '',
          totalisator_awal: parseNum(getC(3)),
          totalisator_akhir: parseNum(getC(4)),
          test_pump: parseNum(getC(7)),
          bbm_keluar_lain: parseNum(getC(9)),
          pembelian_do: parseNum(getC(14)),
          bbm_datang: parseNum(getC(15)),
          stik_akhir_cm: parseNum(getC(17)),
          ongkos_bongkar: parseNum(getC(24)),
          biaya_tf: parseNum(getC(25)),
          atk: parseNum(getC(26)),
          listrik: parseNum(getC(27)),
          internet: isKlb ? parseNum(getC(28)) : parseNum(getC(30)),
          air: isKlb ? 0 : parseNum(getC(28)),
          cashback: parseNum(getC(29)) + (isKlb ? parseNum(getC(30)) : 0),
          asuransi: 0,
          lain_lain: parseNum(getC(31)),
          ket_pengeluaran: (getC(33) || '').trim(),
          hutang_bakulan: isKlb ? parseNum(getC(37)) : 0,
          setor_tunai: isKlb ? parseNum(getC(39)) : parseNum(getC(37)),
          piutang: isKlb ? parseNum(getC(40)) : 0,
          setor_qris: isKlb ? parseNum(getC(41)) : parseNum(getC(38)),
          setor_transfer: isKlb ? 0 : parseNum(getC(39))
        });
      }
    });

    if (!parsedRows.length) {
      alert('Tidak ada baris harian valid yang dikenali dari data tempelan tersebut. Coba pilih format sumber secara manual atau gunakan tombol Import Excel (.xlsx).');
      return;
    }

    if (checkHasOptionalValues(parsedRows)) fullColumnsMode = true;
    const maxS = parsedRows.reduce((m, r) => Math.max(m, r.shift_ke || 1), 1);
    shiftsPerDay = maxS;

    if (parsedRows[0].totalisator_awal > 0 && parseNum($('#bdg-open-tot').val()) <= 0) {
      $('#bdg-open-tot').val(parsedRows[0].totalisator_awal);
    }

    const tbody = $('#bdg-grid-body');
    tbody.empty();
    parsedRows.forEach(r => tbody.append(buildRowHtml(r)));
    applyColumnVisibility();
    recalculateAll();
    pushUndoSnapshot();
    closePasteModal();
    $('#bdg-raw-paste-area').val('');
  });

  // ── Undo / Redo History Engine (Ctrl+Z / Ctrl+Y) ──
  const MAX_HISTORY = 40;
  let undoStack = [];
  let redoStack = [];
  let lastCommittedSnapshot = null;
  let isRestoringSnapshot = false;
  let undoDebounceTimer = null;

  function captureGridSnapshot() {
    const rows = [];
    $('#bdg-grid-body tr.bdg-row').each(function() {
      const tr = $(this);
      const rowObj = {
        tanggal: tr.attr('data-date') || '',
        shift_ke: parseInt(tr.find('[data-field="shift_ke"]').val() || '1', 10),
      };
      ALL_EDITABLE_FIELDS.forEach(f => {
        if (f === 'shift_ke') return;
        const raw = tr.find(`[data-field="${f}"]`).val();
        rowObj[f] = (f === 'operator' || f === 'ket_pengeluaran') ? (raw || '') : parseNum(raw);
      });
      rows.push(rowObj);
    });

    return {
      skala: parseNum($('#bdg-skala').val()),
      shiftsPerDay: shiftsPerDay,
      fullColumnsMode: fullColumnsMode,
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
        saldo_laba_belum_dibagi_lalu: parseNum($('#bdg-laba-lalu').val()),
        bunga_bank: parseNum($('#bdg-bunga-bank').val()),
        pajak_bank: parseNum($('#bdg-pajak-bank').val()),
        kas_kecil: parseNum($('#bdg-kas-kecil').val()),
        piutang_akhir: parseNum($('#bdg-piutang-akhir').val()),
        real_uang_bank: parseNum($('#bdg-real-bank').val()),
      },
    };
  }

  function updateHistoryButtons() {
    const uBtn = $('#bdg-undo-btn');
    const rBtn = $('#bdg-redo-btn');
    uBtn.prop('disabled', undoStack.length === 0).css('opacity', undoStack.length === 0 ? 0.5 : 1);
    rBtn.prop('disabled', redoStack.length === 0).css('opacity', redoStack.length === 0 ? 0.5 : 1);
  }

  function resetHistory() {
    if (undoDebounceTimer) {
      clearTimeout(undoDebounceTimer);
      undoDebounceTimer = null;
    }
    undoStack = [];
    redoStack = [];
    lastCommittedSnapshot = JSON.stringify(captureGridSnapshot());
    updateHistoryButtons();
  }

  function pushUndoSnapshot() {
    if (isRestoringSnapshot) return;
    if (undoDebounceTimer) {
      clearTimeout(undoDebounceTimer);
      undoDebounceTimer = null;
    }
    const currentJson = JSON.stringify(captureGridSnapshot());
    if (lastCommittedSnapshot === null) {
      lastCommittedSnapshot = currentJson;
      updateHistoryButtons();
      return;
    }
    if (currentJson === lastCommittedSnapshot) return;
    undoStack.push(lastCommittedSnapshot);
    if (undoStack.length > MAX_HISTORY) undoStack.shift();
    redoStack = [];
    lastCommittedSnapshot = currentJson;
    updateHistoryButtons();
  }

  function scheduleUndoSnapshot() {
    if (isRestoringSnapshot) return;
    if (undoDebounceTimer) clearTimeout(undoDebounceTimer);
    undoDebounceTimer = setTimeout(() => {
      undoDebounceTimer = null;
      pushUndoSnapshot();
    }, 350);
  }

  function restoreGridSnapshot(snapshotJson) {
    if (!snapshotJson) return;
    isRestoringSnapshot = true;
    try {
      const snap = JSON.parse(snapshotJson);
      if (typeof snap.shiftsPerDay === 'number') shiftsPerDay = snap.shiftsPerDay;
      if (typeof snap.fullColumnsMode === 'boolean') fullColumnsMode = snap.fullColumnsMode;
      applyGridInput(snap);
      lastCommittedSnapshot = snapshotJson;
    } finally {
      isRestoringSnapshot = false;
      updateHistoryButtons();
    }
  }

  function performUndo() {
    if (undoDebounceTimer) {
      clearTimeout(undoDebounceTimer);
      undoDebounceTimer = null;
      pushUndoSnapshot();
    }
    if (undoStack.length === 0) return;
    const prevJson = undoStack.pop();
    if (lastCommittedSnapshot !== null) {
      redoStack.push(lastCommittedSnapshot);
      if (redoStack.length > MAX_HISTORY) redoStack.shift();
    }
    restoreGridSnapshot(prevJson);
  }

  function performRedo() {
    if (redoStack.length === 0) return;
    const nextJson = redoStack.pop();
    if (lastCommittedSnapshot !== null) {
      undoStack.push(lastCommittedSnapshot);
      if (undoStack.length > MAX_HISTORY) undoStack.shift();
    }
    restoreGridSnapshot(nextJson);
  }

  $('#bdg-undo-btn').on('click', performUndo);
  $('#bdg-redo-btn').on('click', performRedo);

  $(document).on('keydown', function(e) {
    if (!e.ctrlKey && !e.metaKey) return;
    if (e.altKey) return;
    if ($('#bdg-paste-modal').is(':visible')) return;

    const key = (e.key || '').toLowerCase();
    if (key === 'z' && !e.shiftKey) {
      if (undoStack.length > 0 || undoDebounceTimer) {
        e.preventDefault();
        performUndo();
      }
    } else if (key === 'y' || (key === 'z' && e.shiftKey)) {
      if (redoStack.length > 0) {
        e.preventDefault();
        performRedo();
      }
    }
  });

  $(document).on('input change', '.bdg-recalc, #bdg-grid-body .bdg-cell-input', function() {
    recalculateAll();
    if (!isRestoringSnapshot) scheduleUndoSnapshot();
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
    pushUndoSnapshot();
  });

  $(document).on('click', '.bdg-rm-price', function() {
    if ($('#bdg-price-list .bdg-price-row').length > 1) {
      $(this).closest('.bdg-price-row').remove();
      recalculateAll();
      pushUndoSnapshot();
    }
  });

  $(document).on('click', '.bdg-add-shift', function() {
    const tr = $(this).closest('tr');
    const dateStr = tr.attr('data-date');
    const curShift = parseInt(tr.find('[data-field="shift_ke"]').val() || '1', 10);
    shiftsPerDay = Math.max(shiftsPerDay, curShift + 1);
    tr.after(buildRowHtml({ tanggal: dateStr, shift_ke: curShift + 1 }));
    applyColumnVisibility();
    recalculateAll();
    pushUndoSnapshot();
  });

  $(document).on('click', '.bdg-del-row', function() {
    if ($('#bdg-grid-body tr.bdg-row').length > 1) {
      $(this).closest('tr').remove();
      recalculateAll();
      pushUndoSnapshot();
    }
  });

  $('#bdg-toggle-shift-mode').on('click', function() {
    shiftsPerDay = shiftsPerDay === 1 ? 2 : 1;
    renderEmptyMonth($('#bdg-bulan-tahun').val(), shiftsPerDay);
    pushUndoSnapshot();
  });

  $('#bdg-clear-grid').on('click', function() {
    if (!confirm('Kosongkan semua angka di tabel input harian?')) return;
    $('#bdg-grid-body .bdg-cell-input').not('[data-field="shift_ke"]').val('');
    recalculateAll();
    pushUndoSnapshot();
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
    const btn = $('#bdg-btn-import-tpl');
    const fd = new FormData();
    fd.append('_token', CSRF);
    fd.append('shop_id', $('#bdg-shop-id').val());
    fd.append('bulan_tahun', $('#bdg-bulan-tahun').val());
    fd.append('template_file', f);

    btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin" aria-hidden="true"></i> Membaca Excel...');
    $.ajax({
      url: URL_IMPORT_TPL,
      method: 'POST',
      data: fd,
      processData: false,
      contentType: false,
      success: function(res) {
        if (res.grid_input) {
          applyGridInput(res.grid_input);
          pushUndoSnapshot();
          $('#bdg-context-banner').removeClass('d-none alert-warning alert-danger').addClass('alert-info')
            .html(`<strong>Import Berhasil:</strong> ${res.row_count} baris data wajib dimuat dari <strong>${escHtml(f.name)}</strong>. Periksa hasil di Sheet 2 s/d 5 lalu klik Simpan Arsip Backdate.`);
        }
      },
      error: function(xhr) {
        alert('Gagal membaca file Excel: ' + (xhr.responseJSON?.message || 'Periksa kembali format berkas .xlsx/.xls'));
      },
      complete: function() {
        btn.prop('disabled', false).html('<i class="fas fa-file-import" aria-hidden="true"></i> Import Excel (.xlsx)');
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
      ALL_EDITABLE_FIELDS.forEach(f => {
        if (f === 'shift_ke') return;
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
        saldo_laba_belum_dibagi_lalu: parseNum($('#bdg-laba-lalu').val()),
        bunga_bank: parseNum($('#bdg-bunga-bank').val()),
        pajak_bank: parseNum($('#bdg-pajak-bank').val()),
        kas_kecil: parseNum($('#bdg-kas-kecil').val()),
        piutang_akhir: parseNum($('#bdg-piutang-akhir').val()),
        real_uang_bank: parseNum($('#bdg-real-bank').val()),
      },
    };

    btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin" aria-hidden="true"></i> Menyimpan...');
    function sendSaveRequest(allowRetry) {
      payload._token = CSRF;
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
                <strong>${escHtml(res.message)}</strong><br>
                <small>Laba Kotor: <strong>${fmtRp(res.summary.total_laba_kotor_rp)}</strong> | Laba Bersih: <strong>${fmtRp(res.summary.laba_operasional_bersih_rp)}</strong> | Modal Akhir: <strong>${fmtRp(res.modal_kerja.saldo_akhir_modal_rp)}</strong></small>
              </div>
              <div class="d-flex flex-wrap" style="gap:6px;">
                <a href="${escHtml(res.show_url)}" class="btn btn-sm btn-dark font-weight-bold">Buka Laporan Resmi</a>
                <a href="${escHtml(res.pdf_url)}" class="btn btn-sm btn-danger font-weight-bold">Unduh PDF</a>
              </div>
            </div>
          `);
          btn.prop('disabled', false).html('<i class="fas fa-save" aria-hidden="true"></i> Simpan Arsip Backdate');
        },
        error: async function(xhr) {
          if (xhr.status === 419 && allowRetry) {
            const newToken = await refreshCsrfToken();
            if (newToken) {
              sendSaveRequest(false);
              return;
            }
          }
          const msg = xhr.status === 419
            ? 'Sesi login Anda habis. Buka tab baru untuk login kembali lalu klik Simpan lagi (jangan refresh halaman ini agar data Anda tidak hilang).'
            : (xhr.responseJSON?.message || 'Periksa kembali input Anda.');
          alert('Gagal menyimpan arsip: ' + msg);
          btn.prop('disabled', false).html('<i class="fas fa-save" aria-hidden="true"></i> Simpan Arsip Backdate');
        }
      });
    }
    sendSaveRequest(true);
  });

  window.bdGridLoadArchive = window.openGridForArchive = function(shopId, bulanTahun, fileId) {
    $('#bdg-shop-id').val(shopId);
    $('#bdg-bulan-tahun').val(bulanTahun);
    editFileId = fileId || null;
    if (typeof window.switchBackdateTab === 'function') {
      window.switchBackdateTab('grid');
    }
    $('.bdg-sheet-tab[data-sheet="input"]').trigger('click');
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
