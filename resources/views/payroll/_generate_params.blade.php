@php
  $sys = $activePayrollSystem ?? null;
  $shopObj = $selectedShop ?? ($shops->firstWhere('id', $selectedShopId) ?? null);
  $defaultNominals = $shopObj ? $shopObj->getDefaultPayrollNominals() : [];

  $curSkema   = old('tipe_skema', $sys?->tipe_skema ?? ($defaultNominals['tipe_skema'] ?? 'komisi_murni'));
  $curRate    = old('rate_per_liter', $sys ? (float) $sys->rate_per_liter : ($defaultNominals['rate_per_liter'] ?? 200));
  $curPokok   = old('nominal_gaji_pokok', $sys ? (float) ($sys->nominal_gaji_pokok ?? 0) : ($defaultNominals['nominal_gaji_pokok'] ?? 1500000));
  $curLibur   = old('jatah_libur', $sys ? (int) ($sys->jatah_libur ?? 4) : 4);
  $curSplit   = old('metode_split', $sys?->metode_split ?? ($shopObj && $shopObj->isShiftBased() ? 'proporsional_jam_kerja' : 'per_hari_penuh'));
  $curShift   = old('pakai_shift', ($shopObj && $shopObj->isShiftBased()) ? '1' : '0');
@endphp

<div class="p-3 mb-3" style="background: #f0fdf4; border: 1px solid #bbf7d0; border-radius: 14px;">
  <div class="d-flex align-items-center justify-content-between mb-2">
    <span style="font-size: 12px; font-weight: 800; color: #065f46;">
      <i class="fas fa-sliders-h mr-1"></i> Sistematika &amp; Tarif Hitung Outlet Ini
    </span>
    <span class="badge" style="background: {{ (string)$curShift === '1' ? '#dbeafe' : '#e2e8f0' }}; color: {{ (string)$curShift === '1' ? '#1e40af' : '#334155' }}; font-size: 10px; border-radius: 6px;">
      {{ (string)$curShift === '1' ? 'Mode Shift (8j/7j/12j)' : 'Mode Reguler' }}
    </span>
  </div>

  <div class="form-group mb-2">
    <label style="font-size: 11px; font-weight: 700; color: #475569;">Sistem Kerja Outlet</label>
    <select name="pakai_shift" class="form-control form-control-sm font-weight-bold" style="border-radius: 8px;">
      <option value="0" {{ (string)$curShift === '0' ? 'selected' : '' }}>Reguler / Non-Shift (Harian Penuh)</option>
      <option value="1" {{ (string)$curShift === '1' ? 'selected' : '' }}>Sistem Shift (Shift 1: 06-14, Shift 2: 14-21, Long Shift: 06-18)</option>
    </select>
  </div>

  <div class="form-group mb-2">
    <label style="font-size: 11px; font-weight: 700; color: #475569;">Tipe Skema Penggajian</label>
    <select name="tipe_skema" id="inline-tipe-skema" class="form-control form-control-sm font-weight-bold" style="border-radius: 8px;" onchange="toggleInlinePayrollScheme()">
      <option value="komisi_murni" {{ $curSkema === 'komisi_murni' ? 'selected' : '' }}>Komisi / Bonus per Liter</option>
      <option value="gaji_pokok_murni" {{ $curSkema === 'gaji_pokok_murni' ? 'selected' : '' }}>Gaji Pokok Murni (Shift / Tetap)</option>
      <option value="hibrid" {{ $curSkema === 'hibrid' ? 'selected' : '' }}>Hibrid (Gaji Pokok + Bonus per Liter)</option>
    </select>
  </div>

  <div class="form-row">
    <div class="form-group col-6 mb-2" id="inline-wrap-rate">
      <label style="font-size: 11px; font-weight: 700; color: #475569;">Tarif per Liter (Rp)</label>
      <input type="number" name="rate_per_liter" class="form-control form-control-sm font-weight-bold"
        value="{{ $curRate }}" min="0" step="any" style="border-radius: 8px;">
    </div>
    <div class="form-group col-6 mb-2" id="inline-wrap-pokok">
      <label style="font-size: 11px; font-weight: 700; color: #475569;">Gaji Pokok (Rp)</label>
      <input type="number" name="nominal_gaji_pokok" class="form-control form-control-sm font-weight-bold"
        value="{{ $curPokok }}" min="0" step="1000" style="border-radius: 8px;">
    </div>
  </div>

  <div class="form-group mb-2" id="inline-wrap-libur">
    <label style="font-size: 11px; font-weight: 700; color: #475569;">Jatah Libur / Bulan — Pembagi Hibrid (HK = Hari Bulan - Libur)</label>
    <input type="number" name="jatah_libur" class="form-control form-control-sm font-weight-bold"
      value="{{ $curLibur }}" min="0" max="15" step="1" style="border-radius: 8px;">
    <small class="text-muted d-block mt-1" style="font-size: 10px;">
      Rate harian = Pokok ÷ HK; hadir &times; rate harian; lembur (&gt;8 jam/hari) = (Rate harian ÷ 8) &times; jam lembur.
    </small>
  </div>

  <div class="form-group mb-0">
    <label style="font-size: 11px; font-weight: 700; color: #475569;">Metode Pembagian Shift / Harian</label>
    <select name="metode_split" class="form-control form-control-sm font-weight-bold" style="border-radius: 8px;">
      <option value="per_hari_penuh" {{ $curSplit === 'per_hari_penuh' ? 'selected' : '' }}>Satu Hari Penuh (Bagi Rata per Kehadiran)</option>
      <option value="proporsional_jam_kerja" {{ $curSplit === 'proporsional_jam_kerja' ? 'selected' : '' }}>Proporsional Jam Kerja Shift (8j / 7j / 12j)</option>
      <option value="flat_bulanan_prorata_hari" {{ $curSplit === 'flat_bulanan_prorata_hari' ? 'selected' : '' }}>Flat Bulanan Prorata Hari Kerja</option>
    </select>
  </div>
</div>

<script>
function toggleInlinePayrollScheme() {
  const skema = document.getElementById('inline-tipe-skema')?.value || 'komisi_murni';
  const wrapRate  = document.getElementById('inline-wrap-rate');
  const wrapPokok = document.getElementById('inline-wrap-pokok');
  const wrapLibur = document.getElementById('inline-wrap-libur');
  if (wrapRate)  wrapRate.style.display  = (skema === 'gaji_pokok_murni') ? 'none' : '';
  if (wrapPokok) wrapPokok.style.display = (skema === 'komisi_murni') ? 'none' : '';
  if (wrapLibur) wrapLibur.style.display = (skema === 'hibrid') ? '' : 'none';
}
document.addEventListener('DOMContentLoaded', toggleInlinePayrollScheme);
</script>
