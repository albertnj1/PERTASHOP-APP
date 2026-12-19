@if(in_array(Auth::user()->role ?? '', ['super-admin', 'admin', 'investor'], true))
@php
    $modeType = $modeType ?? 'monthly';
    $operationalTarget = $operationalTarget ?? '#op-table-wrap';
    $shopSelectSelector = $shopSelectSelector ?? '';
@endphp

<style>
  .bd-mode-bar {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    margin-bottom: 14px;
  }
  .bd-mode-pills {
    display: inline-flex;
    background: #e2e8f0;
    padding: 3px;
    border-radius: 9px;
    gap: 3px;
  }
  .bd-mode-pill {
    border: none;
    background: transparent;
    color: #334155;
    font-size: 12.5px;
    font-weight: 700;
    padding: 6px 14px;
    border-radius: 6px;
    cursor: pointer;
    transition: background-color 150ms ease, color 150ms ease;
  }
  .bd-mode-pill.active {
    background: #14261b;
    color: #ffffff;
  }
  .bd-mode-pill:focus-visible {
    outline: 2px solid #047857;
    outline-offset: 2px;
  }
  .bd-switch-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 12.5px;
    font-variant-numeric: tabular-nums;
  }
  .bd-switch-table thead th {
    background: #14261b;
    color: #ffffff;
    font-weight: 700;
    font-size: 11.5px;
    padding: 8px 10px;
    border: 1px solid #1e3a28;
    white-space: nowrap;
  }
  .bd-switch-table td {
    padding: 8px 10px;
    border: 1px solid #e2e8f0;
    vertical-align: middle;
  }
  .bd-switch-table tbody tr:nth-child(even) {
    background: #f8faf8;
  }
  .bd-inv-chip {
    display: inline-block;
    background: #ecfdf5;
    border: 1px solid #a7f3d0;
    color: #065f46;
    font-size: 11px;
    padding: 2px 6px;
    border-radius: 5px;
    margin: 2px 3px 2px 0;
  }
</style>

<div class="bd-mode-bar" id="bd-mode-switch-bar">
  <div class="bd-mode-pills" role="tablist" aria-label="Sumber Data Laporan">
    <button type="button" class="bd-mode-pill active" id="bd-pill-op" onclick="bdSwitchDataMode('operational')">
      Operasional Web
    </button>
    <button type="button" class="bd-mode-pill" id="bd-pill-bd" onclick="bdSwitchDataMode('backdate')">
      Arsip Backdate
    </button>
  </div>

  <div id="bd-switch-filters" style="display:none; align-items:center; gap:8px;">
    <select id="bd-switch-year" class="form-control form-control-sm" onchange="bdFetchArchiveData()" style="min-width:145px; width:auto; border-radius:6px;">
      <option value="">Semua Tahun</option>
    </select>
    <span class="badge" style="background:#dcfce7; color:#065f46; font-size:11px; padding:5px 9px; border-radius:6px;">
      Murni Arsip Backdate
    </span>
  </div>
</div>

<div id="bd-switch-panel" style="display:none;">
  <div class="table-responsive">
    <table class="bd-switch-table" id="bd-switch-table">
      <thead id="bd-switch-thead"></thead>
      <tbody id="bd-switch-tbody">
        <tr><td class="text-center py-4 text-muted">Memuat arsip backdate...</td></tr>
      </tbody>
    </table>
  </div>
</div>

@push('scripts')
<script>
(function() {
  const MODE_TYPE = @json($modeType);
  const OP_TARGET = @json($operationalTarget);
  const SHOP_SELECTOR = @json($shopSelectSelector);
  const ARCHIVE_URL = @json(route('backdate-excel-files.archive-data'));
  let currentMode = 'operational';
  let yearsLoaded = false;

  function fmtRp(n) {
    const v = Math.round(Number(n) || 0);
    return (v < 0 ? '-Rp ' : 'Rp ') + Math.abs(v).toLocaleString('id-ID');
  }
  function fmtNum(n, dec = 2) {
    return (Number(n) || 0).toLocaleString('id-ID', { minimumFractionDigits: dec, maximumFractionDigits: dec });
  }
  function escHtml(s) {
    return String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
  }

  function renderHeader() {
    let cols = '';
    if (MODE_TYPE === 'laba_kotor') {
      cols = '<th>Pertashop</th><th>Periode</th><th class="text-right">Terjual (ℓ)</th><th class="text-right">Omset</th><th class="text-right">Losses/Gain (ℓ)</th><th class="text-right">Laba Kotor</th><th class="text-center">Aksi</th>';
    } else if (MODE_TYPE === 'laba_bersih') {
      cols = '<th>Pertashop</th><th>Periode</th><th class="text-right">Laba Kotor</th><th class="text-right">Total Biaya</th><th class="text-right">Laba Bersih</th><th class="text-right">Alokasi Modal</th><th class="text-right">Saldo Dibagi</th><th class="text-center">Aksi</th>';
    } else if (MODE_TYPE === 'modal') {
      cols = '<th>Pertashop</th><th>Periode</th><th class="text-right">Modal Awal</th><th class="text-right">Alokasi Modal</th><th class="text-right">Modal Akhir</th><th class="text-right">Sisa DO (KL)</th><th class="text-right">Konversi (ℓ)</th><th class="text-center">Aksi</th>';
    } else if (MODE_TYPE === 'profit_sharing') {
      cols = '<th>Pertashop</th><th>Periode</th><th class="text-right">Laba Bersih</th><th class="text-right">Alokasi Modal</th><th class="text-right">Saldo Dibagi</th><th>Bagian Per Investor</th><th class="text-center">Aksi</th>';
    } else {
      cols = '<th>Pertashop</th><th>Periode</th><th class="text-right">Terjual (ℓ)</th><th class="text-right">Omset</th><th class="text-right">Laba Kotor</th><th class="text-right">Laba Bersih</th><th class="text-right">Setoran</th><th class="text-center">Aksi</th>';
    }
    $('#bd-switch-thead').html('<tr>' + cols + '</tr>');
  }

  function renderRows(items) {
    const tbody = $('#bd-switch-tbody');
    tbody.empty();
    if (!items || !items.length) {
      tbody.html('<tr><td colspan="8" class="text-center py-4 text-muted">Belum ada data Arsip Backdate untuk filter ini.</td></tr>');
      return;
    }

    items.forEach(item => {
      const s = item.summary || {};
      const ps = item.profit_sharing || {};
      const mk = item.modal_kerja || {};
      const actions = `<a href="${item.show_url}" class="btn btn-sm btn-info text-white" style="font-size:11px; padding:2px 7px;">Buka</a> <a href="${item.pdf_url}" class="btn btn-sm btn-danger text-white" style="font-size:11px; padding:2px 7px;">PDF</a>`;
      const shopCell = `<td><strong>${escHtml(item.shop_nama)}</strong><div style="font-size:11px; color:#64748b;">${escHtml(item.shop_kode)}</div></td>`;
      const perCell = `<td class="font-weight-bold text-nowrap">${escHtml(item.formatted_period)}</td>`;

      if (MODE_TYPE === 'laba_kotor') {
        const lg = Number(s.total_losses_gain_liter || 0);
        tbody.append(`<tr>${shopCell}${perCell}<td class="text-right font-weight-bold">${fmtNum(s.total_penjualan_liter ?? s.total_liter_terjual ?? 0)}</td><td class="text-right">${fmtRp(s.total_omset_rp)}</td><td class="text-right" style="color:${lg < 0 ? '#b91c1c' : '#047857'}">${lg > 0 ? '+' : ''}${fmtNum(lg)}</td><td class="text-right font-weight-bold" style="color:#047857;">${fmtRp(s.total_laba_kotor_rp)}</td><td class="text-center text-nowrap">${actions}</td></tr>`);
      } else if (MODE_TYPE === 'laba_bersih') {
        const lb = Number(s.laba_operasional_bersih_rp || 0);
        tbody.append(`<tr>${shopCell}${perCell}<td class="text-right">${fmtRp(s.total_laba_kotor_rp)}</td><td class="text-right" style="color:#b45309;">${fmtRp(s.total_biaya_operasional_rp)}</td><td class="text-right font-weight-bold" style="color:${lb < 0 ? '#b91c1c' : '#047857'}">${fmtRp(lb)}</td><td class="text-right">${ps.alokasi_modal_rp != null ? fmtRp(ps.alokasi_modal_rp) : '-'}</td><td class="text-right font-weight-bold">${ps.saldo_laba_dibagi_rp != null ? fmtRp(ps.saldo_laba_dibagi_rp) : '-'}</td><td class="text-center text-nowrap">${actions}</td></tr>`);
      } else if (MODE_TYPE === 'modal') {
        tbody.append(`<tr>${shopCell}${perCell}<td class="text-right">${mk.saldo_awal_modal_rp != null ? fmtRp(mk.saldo_awal_modal_rp) : '-'}</td><td class="text-right" style="color:#047857;">${mk.alokasi_modal_rp != null ? fmtRp(mk.alokasi_modal_rp) : '-'}</td><td class="text-right font-weight-bold">${mk.saldo_akhir_modal_rp != null ? fmtRp(mk.saldo_akhir_modal_rp) : '-'}</td><td class="text-right">${mk.sisa_do_maos_kl != null ? fmtNum(mk.sisa_do_maos_kl) + ' KL' : '-'}</td><td class="text-right">${mk.konversi_modal_liter != null ? fmtNum(mk.konversi_modal_liter) + ' ℓ' : '-'}</td><td class="text-center text-nowrap">${actions}</td></tr>`);
      } else if (MODE_TYPE === 'profit_sharing') {
        const invList = (ps.investors || []).map(inv => `<span class="bd-inv-chip"><strong>${escHtml(inv.nama)}</strong> (${fmtNum(inv.persentase, 1)}%): ${fmtRp(inv.nominal_rp)}</span>`).join('');
        tbody.append(`<tr>${shopCell}${perCell}<td class="text-right font-weight-bold">${fmtRp(s.laba_operasional_bersih_rp)}</td><td class="text-right">${ps.alokasi_modal_rp != null ? fmtRp(ps.alokasi_modal_rp) : '-'}</td><td class="text-right font-weight-bold" style="color:#047857;">${ps.saldo_laba_dibagi_rp != null ? fmtRp(ps.saldo_laba_dibagi_rp) : '-'}</td><td>${invList || '<span class="text-muted">-</span>'}</td><td class="text-center text-nowrap">${actions}</td></tr>`);
      } else {
        const lb = Number(s.laba_operasional_bersih_rp || 0);
        tbody.append(`<tr>${shopCell}${perCell}<td class="text-right font-weight-bold">${fmtNum(s.total_penjualan_liter ?? s.total_liter_terjual ?? 0)}</td><td class="text-right">${fmtRp(s.total_omset_rp)}</td><td class="text-right">${fmtRp(s.total_laba_kotor_rp)}</td><td class="text-right font-weight-bold" style="color:${lb < 0 ? '#b91c1c' : '#047857'}">${fmtRp(lb)}</td><td class="text-right">${fmtRp(s.total_setoran_rp ?? s.total_disetorkan_rp ?? 0)}</td><td class="text-center text-nowrap">${actions} <a href="${item.excel_url}" class="btn btn-sm btn-success text-white" style="font-size:11px; padding:2px 7px;">Excel</a></td></tr>`);
      }
    });
  }

  window.bdFetchArchiveData = function() {
    const shopSel = SHOP_SELECTOR ? $(SHOP_SELECTOR).first() : $();
    const shopId = shopSel.length ? shopSel.val() : '';
    const year = $('#bd-switch-year').val() || '';

    renderHeader();
    $('#bd-switch-tbody').html('<tr><td colspan="8" class="text-center py-4 text-muted">Memuat arsip backdate...</td></tr>');

    $.get(ARCHIVE_URL, { shop_id: shopId, year: year }, function(res) {
      if (!yearsLoaded && Array.isArray(res.years)) {
        yearsLoaded = true;
        const ySel = $('#bd-switch-year');
        res.years.forEach(y => ySel.append(`<option value="${escHtml(y)}">${escHtml(y)}</option>`));
      }
      renderRows(res.items || []);
    }).fail(function() {
      $('#bd-switch-tbody').html('<tr><td colspan="8" class="text-center py-4 text-danger">Gagal memuat arsip backdate.</td></tr>');
    });
  };

  function setOpVisible(visible) {
    document.querySelectorAll(OP_TARGET).forEach(el => {
      if (visible) {
        el.style.removeProperty('display');
      } else {
        el.style.setProperty('display', 'none', 'important');
      }
    });
  }

  window.bdSwitchDataMode = function(mode) {
    currentMode = mode;
    if (mode === 'backdate') {
      $('#bd-pill-op').removeClass('active');
      $('#bd-pill-bd').addClass('active');
      setOpVisible(false);
      $('#bd-switch-filters').css('display', 'flex');
      $('#bd-switch-panel').show();
      window.bdFetchArchiveData();
    } else {
      $('#bd-pill-bd').removeClass('active');
      $('#bd-pill-op').addClass('active');
      $('#bd-switch-filters').hide();
      $('#bd-switch-panel').hide();
      setOpVisible(true);
    }
  };

  if (SHOP_SELECTOR) {
    $(document).on('change', SHOP_SELECTOR, function() {
      if (currentMode === 'backdate') {
        window.bdFetchArchiveData();
      }
    });
  }
})();
</script>
@endpush
@endif
