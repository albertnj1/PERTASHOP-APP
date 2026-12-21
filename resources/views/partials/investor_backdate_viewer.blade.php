@php
    $invShops = $shops ?? collect();
    $firstShopId = $invShops->first()?->id ?? '';
@endphp

<div class="dash-panel mb-4" id="investor-backdate-viewer" style="background: #ffffff; border: 1px solid #cbd5e1; border-radius: 12px; overflow: hidden;">
  <div class="dash-panel-header d-flex flex-wrap align-items-center justify-content-between" style="background: #14261b; color: #ffffff; padding: 14px 18px; gap: 12px;">
    <div>
      <div style="font-size: 11px; font-weight: 700; color: #a7f3d0;">LAPORAN ARSIP RESMI (HANYA BACA / READ-ONLY)</div>
      <h2 class="mb-0" style="font-size: 16px; font-weight: 800; color: #ffffff;">
        Rincian Laporan Bulanan Pertashop (4 Sheet)
      </h2>
    </div>

    <div class="d-flex flex-wrap align-items-center" style="gap: 8px;">
      <div>
        <label for="inv-bd-shop" class="sr-only">Pilih Pertashop</label>
        <select id="inv-bd-shop" class="form-control form-control-sm" style="min-height: 38px; border-radius: 8px; font-weight: 600;">
          @forelse($invShops as $s)
            <option value="{{ $s->id }}" {{ (string) request('shop_id', $firstShopId) === (string) $s->id ? 'selected' : '' }}>
              {{ $s->nama }} ({{ $s->kode }})
            </option>
          @empty
            <option value="">Belum ada Pertashop terhubung</option>
          @endforelse
        </select>
      </div>

      <div>
        <label for="inv-bd-period" class="sr-only">Pilih Bulan</label>
        <select id="inv-bd-period" class="form-control form-control-sm" style="min-height: 38px; min-width: 170px; border-radius: 8px; font-weight: 600;">
          <option value="">Memuat bulan...</option>
        </select>
      </div>

      <a id="inv-bd-pdf-btn" href="#" class="btn btn-sm btn-danger font-weight-bold d-none" style="min-height: 38px; display: inline-flex; align-items: center; gap: 5px; border-radius: 8px;">
        <i class="fas fa-file-pdf" aria-hidden="true"></i> Unduh PDF
      </a>
      <a id="inv-bd-full-btn" href="#" class="btn btn-sm btn-outline-light font-weight-bold d-none" style="min-height: 38px; display: inline-flex; align-items: center; gap: 5px; border-radius: 8px;">
        <i class="fas fa-expand" aria-hidden="true"></i> Layar Penuh
      </a>
    </div>
  </div>

  <div id="inv-bd-body" class="p-3" style="background: #f8fafc;">
    <div class="text-center py-4 text-muted" style="font-size: 13px;">
      Memuat laporan 4 sheet untuk Pertashop Anda...
    </div>
  </div>
</div>

@push('scripts')
<script>
if (typeof window.bdShowSheet !== 'function') {
  window.bdShowSheet = function(rootId, key, btn) {
    var root = document.getElementById(rootId);
    if (!root) return;
    root.querySelectorAll('.bd-sheet-btn').forEach(function(b) {
      b.classList.remove('active');
      b.setAttribute('aria-selected', 'false');
    });
    if (btn) {
      btn.classList.add('active');
      btn.setAttribute('aria-selected', 'true');
    }
    root.querySelectorAll('.bd-sheet-section').forEach(function(sec) {
      sec.style.display = (key === 'all' || sec.dataset.sheet === key) ? '' : 'none';
    });
  };
}
(function() {
  const URL_REPORT = @json(route('backdate-excel-files.investor-report'));
  const shopSel = document.getElementById('inv-bd-shop');
  const periodSel = document.getElementById('inv-bd-period');
  const bodyEl = document.getElementById('inv-bd-body');
  const pdfBtn = document.getElementById('inv-bd-pdf-btn');
  const fullBtn = document.getElementById('inv-bd-full-btn');

  if (!shopSel || !periodSel || !bodyEl) return;

  function loadInvestorReport(preferredPeriod) {
    const shopId = shopSel.value;
    if (!shopId) {
      bodyEl.innerHTML = '<div class="text-center py-4 text-muted" style="font-size: 13px;">Belum ada Pertashop yang terhubung dengan akun investor ini.</div>';
      return;
    }

    bodyEl.innerHTML = '<div class="text-center py-4 text-muted" style="font-size: 13px;"><i class="fas fa-spinner fa-spin mr-1" aria-hidden="true"></i> Memuat data laporan bulan terpilih...</div>';
    pdfBtn.classList.add('d-none');
    fullBtn.classList.add('d-none');

    const params = new URLSearchParams({ shop_id: shopId });
    if (preferredPeriod) params.set('bulan_tahun', preferredPeriod);

    fetch(`${URL_REPORT}?${params.toString()}`, {
      headers: { 'Accept': 'application/json' },
      credentials: 'same-origin'
    })
      .then(r => {
        if (!r.ok) throw new Error('HTTP ' + r.status);
        return r.json();
      })
      .then(res => {
        const periods = Array.isArray(res.periods) ? res.periods : [];
        periodSel.innerHTML = '';
        if (!periods.length) {
          periodSel.innerHTML = '<option value="">Belum ada arsip bulan</option>';
          bodyEl.innerHTML = '<div class="text-center py-4 text-muted" style="font-size: 13px;">Belum ada laporan arsip yang tersedia untuk Pertashop ini.</div>';
          return;
        }

        periods.forEach(p => {
          const opt = document.createElement('option');
          opt.value = p.bulan_tahun;
          opt.textContent = p.label;
          if (p.bulan_tahun === res.selected_period) opt.selected = true;
          periodSel.appendChild(opt);
        });

        if (res.found && res.html) {
          bodyEl.innerHTML = res.html;
          if (res.pdf_url) {
            pdfBtn.href = res.pdf_url;
            pdfBtn.classList.remove('d-none');
          }
          if (res.show_url) {
            fullBtn.href = res.show_url;
            fullBtn.classList.remove('d-none');
          }
        } else {
          bodyEl.innerHTML = '<div class="text-center py-4 text-muted" style="font-size: 13px;">Data laporan untuk bulan ini belum tersedia.</div>';
        }
      })
      .catch(() => {
        bodyEl.innerHTML = '<div class="text-center py-4 text-danger" style="font-size: 13px;">Gagal memuat laporan. Silakan coba pilih ulang bulan atau segarkan halaman.</div>';
      });
  }

  shopSel.addEventListener('change', function() {
    loadInvestorReport('');
  });
  periodSel.addEventListener('change', function() {
    loadInvestorReport(periodSel.value);
  });

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', function() { loadInvestorReport(''); });
  } else {
    loadInvestorReport('');
  }
})();
</script>
@endpush
