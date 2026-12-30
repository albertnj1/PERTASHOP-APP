{{-- Tabel Pilihan Operator Dinamis per Cabang Pertashop + Sinkronisasi Dropdown Komponen Tambahan --}}
<input type="hidden" name="operator_selection_submitted" value="1">

<div class="p-3 mb-3" style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 14px;">
  <div class="d-flex align-items-center justify-content-between flex-wrap mb-2" style="gap: 6px;">
    <span style="font-size: 12px; font-weight: 700; color: #1e293b;">
      <i class="fas fa-users text-success mr-1"></i> Operator Cabang Terpilih
      <span id="op-selected-badge" class="badge badge-light border ml-1" style="font-size: 10.5px;">0 / 0 dipilih</span>
    </span>
    <div class="d-flex" style="gap: 4px;">
      <button type="button" id="btn-op-select-all" class="btn btn-xs btn-outline-success" style="padding: 2px 8px; font-size: 11px; border-radius: 6px;">
        Pilih Semua
      </button>
      <button type="button" id="btn-op-clear-all" class="btn btn-xs btn-outline-secondary" style="padding: 2px 8px; font-size: 11px; border-radius: 6px;">
        Hapus Semua
      </button>
    </div>
  </div>

  <div id="op-selector-loading" class="text-muted small py-2 d-none">
    <i class="fas fa-spinner fa-spin mr-1"></i> Memuat daftar operator cabang...
  </div>

  <div id="op-selector-empty" class="alert alert-warning py-2 px-3 mb-0 small d-none" style="border-radius: 10px;">
    <i class="fas fa-exclamation-triangle mr-1"></i> Cabang ini belum memiliki operator terdaftar. Tambahkan operator terlebih dahulu agar gaji dapat dihitung.
  </div>

  <div id="op-selector-table-wrap" class="table-responsive" style="max-height: 200px; overflow-y: auto;">
    <table class="table table-sm table-hover mb-0" style="font-size: 12px; background: #ffffff; border-radius: 8px;">
      <thead style="background: #f1f5f9;">
        <tr>
          <th style="width: 34px;" class="text-center">Pilih</th>
          <th>Nama Operator</th>
          <th class="text-center" style="width: 82px;">Status</th>
        </tr>
      </thead>
      <tbody id="op-selector-tbody"></tbody>
    </table>
  </div>
</div>

@push('scripts')
<script>
(function () {
  window._payrollShopOperators = [];

  function escapeHtml(str) {
    return String(str ?? '')
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');
  }

  function updateSubmitAndBadge() {
    const checkboxes = Array.from(document.querySelectorAll('input.op-selector-checkbox'));
    const checked = checkboxes.filter(cb => cb.checked).length;
    const total = checkboxes.length;
    const badge = document.getElementById('op-selected-badge');
    if (badge) badge.textContent = checked + ' / ' + total + ' dipilih';

    const btnGen = document.getElementById('btn-submit-gen');
    const selBulan = document.getElementById('gen-bulan');
    const bulanOpt = selBulan ? selBulan.options[selBulan.selectedIndex] : null;
    const isFinal = bulanOpt && bulanOpt.dataset.status === 'final';
    if (btnGen) {
      const canSubmit = !isFinal && total > 0 && checked > 0;
      btnGen.disabled = !canSubmit;
      btnGen.style.opacity = canSubmit ? '1' : '0.6';
    }
  }

  window.syncCustomItemOperatorSelects = function () {
    const ops = window._payrollShopOperators || [];
    document.querySelectorAll('select.custom-item-operator-select').forEach(sel => {
      const currentVal = sel.value;
      let html = '<option value="">Semua Operator</option>';
      ops.forEach(op => {
        const selected = String(op.id) === String(currentVal) ? ' selected' : '';
        const statusNote = op.is_active ? '' : ' (Nonaktif)';
        html += `<option value="${op.id}"${selected}>${escapeHtml(op.name)}${statusNote}</option>`;
      });
      sel.innerHTML = html;
    });
  };

  function renderOperatorRows(operators) {
    window._payrollShopOperators = Array.isArray(operators) ? operators : [];
    const tbody = document.getElementById('op-selector-tbody');
    const wrap = document.getElementById('op-selector-table-wrap');
    const emptyEl = document.getElementById('op-selector-empty');
    if (!tbody || !wrap || !emptyEl) return;

    if (window._payrollShopOperators.length === 0) {
      tbody.innerHTML = '';
      wrap.classList.add('d-none');
      emptyEl.classList.remove('d-none');
      updateSubmitAndBadge();
      window.syncCustomItemOperatorSelects();
      return;
    }

    emptyEl.classList.add('d-none');
    wrap.classList.remove('d-none');
    tbody.innerHTML = window._payrollShopOperators.map(op => {
      const checkedAttr = op.is_active ? 'checked' : '';
      const badgeHtml = op.is_active
        ? '<span class="badge badge-success" style="font-size: 10px;">Aktif</span>'
        : '<span class="badge badge-secondary" style="font-size: 10px;">Nonaktif</span>';
      return `
        <tr>
          <td class="text-center align-middle">
            <input type="checkbox" name="operator_ids[]" value="${op.id}" class="op-selector-checkbox" ${checkedAttr}>
          </td>
          <td class="align-middle font-weight-bold text-dark">${escapeHtml(op.name)}</td>
          <td class="text-center align-middle">${badgeHtml}</td>
        </tr>
      `;
    }).join('');

    updateSubmitAndBadge();
    window.syncCustomItemOperatorSelects();
  }

  window.loadPayrollOperatorsByShop = function (shopId) {
    const loadingEl = document.getElementById('op-selector-loading');
    const wrap = document.getElementById('op-selector-table-wrap');
    const emptyEl = document.getElementById('op-selector-empty');
    if (!shopId) {
      renderOperatorRows([]);
      return;
    }
    if (loadingEl) loadingEl.classList.remove('d-none');
    if (wrap) wrap.classList.add('d-none');
    if (emptyEl) emptyEl.classList.add('d-none');

    const url = "{{ url('payroll-operator-assignments/operators-by-shop') }}/" + encodeURIComponent(shopId);
    fetch(url, { headers: { 'Accept': 'application/json' } })
      .then(r => r.ok ? r.json() : [])
      .then(data => {
        if (loadingEl) loadingEl.classList.add('d-none');
        renderOperatorRows(data);
      })
      .catch(() => {
        if (loadingEl) loadingEl.classList.add('d-none');
        renderOperatorRows([]);
      });
  };

  document.addEventListener('change', function (e) {
    if (e.target && e.target.classList.contains('op-selector-checkbox')) {
      updateSubmitAndBadge();
    }
  });

  document.getElementById('btn-op-select-all')?.addEventListener('click', function () {
    document.querySelectorAll('input.op-selector-checkbox').forEach(cb => { cb.checked = true; });
    updateSubmitAndBadge();
  });

  document.getElementById('btn-op-clear-all')?.addEventListener('click', function () {
    document.querySelectorAll('input.op-selector-checkbox').forEach(cb => { cb.checked = false; });
    updateSubmitAndBadge();
  });

  const shopSelect = document.getElementById('gen-shop');
  if (shopSelect) {
    if (document.readyState === 'loading') {
      document.addEventListener('DOMContentLoaded', function () {
        window.loadPayrollOperatorsByShop(shopSelect.value);
      });
    } else {
      window.loadPayrollOperatorsByShop(shopSelect.value);
    }
  }
})();
</script>
@endpush
