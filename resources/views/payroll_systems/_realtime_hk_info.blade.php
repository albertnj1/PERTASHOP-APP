@php
  $nowRealtime      = \Carbon\Carbon::now();
  $bulanLabel       = $nowRealtime->copy()->locale('id')->translatedFormat('F Y');
  $jumlahHariBulan  = (int) $nowRealtime->daysInMonth;
  $liburAktif       = max(0, (int) ($curLiburValue ?? 4));
  $hkBulanSekarang  = \App\Models\PayrollSystem::hitungHariKerjaUntukBulan((int) $nowRealtime->year, (int) $nowRealtime->month, $liburAktif);
@endphp

<input type="hidden" name="standar_hari_kerja" id="input_standar_hari_kerja_auto" value="{{ $hkBulanSekarang }}">

<div class="p-3 rounded" style="background: #f0fdf4; border: 1px solid #bbf7d0;" data-days-in-month="{{ $jumlahHariBulan }}" id="realtime-hk-box">
  <div class="d-flex align-items-center justify-content-between mb-1">
    <span class="font-weight-bold" style="font-size: 12.5px; color: #065f46;">
      <i class="fas fa-calendar-check mr-1" aria-hidden="true"></i> Pembagi Hari Kerja (HK) Otomatis Real-Time per Bulan
    </span>
    <span class="badge badge-success" style="font-size: 11px;">
      {{ $bulanLabel }}: <span id="hk-preview-value">{{ $hkBulanSekarang }}</span> HK
    </span>
  </div>
  <div style="font-size: 12px; color: #166534;">
    Rumus otomatis: <strong>Jumlah Hari Bulan &minus; Hak Libur</strong>
    (contoh bulan ini <strong>{{ $bulanLabel }}</strong>: {{ $jumlahHariBulan }} hari &minus; <span id="hk-preview-libur">{{ $liburAktif }}</span> libur = <strong><span id="hk-preview-value-inline">{{ $hkBulanSekarang }}</span> HK</strong>).
  </div>
  <small class="text-muted d-block mt-1">
    Pembagi tarif harian &amp; prorata otomatis menyesuaikan kalender bulan periode (28 / 29 / 30 / 31 hari) saat gaji di-generate.
  </small>
</div>

<script>
function updateRealtimeHkPreview() {
  const box = document.getElementById('realtime-hk-box');
  const liburInput = document.getElementById('input_jatah_libur');
  if (!box || !liburInput) return;

  const daysInMonth = parseInt(box.getAttribute('data-days-in-month') || '30', 10);
  const libur = Math.max(0, parseInt(liburInput.value || '0', 10) || 0);
  const hk = Math.max(1, daysInMonth - libur);

  const elLibur = document.getElementById('hk-preview-libur');
  const elVal = document.getElementById('hk-preview-value');
  const elValInline = document.getElementById('hk-preview-value-inline');
  const hiddenStd = document.getElementById('input_standar_hari_kerja_auto');

  if (elLibur) elLibur.textContent = libur;
  if (elVal) elVal.textContent = hk;
  if (elValInline) elValInline.textContent = hk;
  if (hiddenStd) hiddenStd.value = hk;
}

function syncProrataAndLiburVisibility() {
  const scheme = document.querySelector('input[name="tipe_skema"]:checked')?.value || 'komisi_murni';
  const metodeSplit = document.getElementById('metode_split_select')?.value;
  const metodeAlpha = document.getElementById('metode_potongan_alpha_select')?.value;

  const usesRealtimeHk = (
    scheme === 'hibrid' ||
    metodeSplit === 'flat_bulanan_prorata_hari' ||
    metodeAlpha === 'prorata_gaji_pokok'
  );

  const wrapLibur = document.getElementById('wrap-jatah-libur');
  const wrapHkInfo = document.getElementById('standar-hari-wrap');
  if (wrapLibur) wrapLibur.style.display = usesRealtimeHk ? '' : 'none';
  if (wrapHkInfo) wrapHkInfo.style.display = usesRealtimeHk ? '' : 'none';

  updateRealtimeHkPreview();
}

document.addEventListener('DOMContentLoaded', function() {
  const liburInput = document.getElementById('input_jatah_libur');
  if (liburInput) {
    liburInput.addEventListener('input', updateRealtimeHkPreview);
  }
  syncProrataAndLiburVisibility();
});
</script>
