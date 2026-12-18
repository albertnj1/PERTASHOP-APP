# DESIGN.md — SAL Pertashop App

> Reading this as: Operational fuel-station and payroll management application for Indonesian Pertashop managers, operators, and investors, in an industrial-ledger clean style.
> Dial: **ENERGY 1 / RHYTHM 2 / MOTION 1**

## Identity & Character
- **Domain:** Operasional harian SPBU mini / Pertashop (penjualan liter BBM, stik tangki, losses/gain, setoran kas, jadwal shift, dan penggajian operator).
- **Language & Tone:** Bahasa Indonesia lugas dan operasional; angka keuangan serta volume liter harus terbaca jelas tanpa hiasan marketing.
- **Motif:** Ledger operasional dengan border tipis tegas (`1px solid #e2e8f0`) dan penekanan angka rata kanan/tabular.

## Color Palette (Core + 1 Accent + Semantic)
- **Primary Core:** Deep Forest (`#14261b`) untuk sidebar navigasi dan struktur utama.
- **Brand Action:** Operational Emerald (`#047857`, hover `#065f46`) untuk tombol aksi utama dan penanda aktif.
- **Neutral Surface & Ink:** Canvas `#f4f6f3`, Card `#ffffff`, Border `#e2e8f0`, Teks Utama `#0f172a`, Teks Sekunder `#475569` (rasio kontras >= 7:1 di atas putih).
- **Deliberate Accent:** Warm Amber (`#b45309`) hanya untuk penekanan status perhatian/sorotan periode aktif.
- **Semantic Status Only:** Hijau (`#15803d` / `#dcfce7`) untuk status aktif/final, Merah (`#b91c1c` / `#fee2e2`) untuk error/alpha/losses.

## Typography
- **Primary Font:** `Inter`, system-ui sans-serif. Dipilih karena kejelasan angka (`font-variant-numeric: tabular-nums`) pada tabel rekap 31 hari dan laporan 49 kolom di layar laptop maupun ponsel.
- **Hierarchy:** `h1.page-title` (`22px-24px`, weight `700-800`), section heading (`15px-16px`, weight `700`), body/table (`13px-14px`). Tidak memakai label uppercase tracking lebar sebagai hiasan.

## Elevation, Radius, & Borders
- **Elevation:** Permukaan kartu rata dengan `border: 1px solid #e2e8f0` dan bayangan minimal `0 1px 2px rgba(15, 23, 42, 0.04)`. Tidak menggunakan shadow mengambang besar maupun garis warna dekoratif di sisi kiri kartu.
- **Border Radius Scale:** `6px` untuk input/badge status, `8px` untuk tombol & kontrol filter, `12px` untuk kartu/panel, `9999px` khusus avatar inisial bulat.
- **Glassmorphism:** Tidak dipakai pada kartu operasional; latar belakang tetap solid agar angka mudah dibaca di pencahayaan lapangan SPBU.

## Motion & Accessibility
- **Motion (Dial 1):** Hanya transisi hover/focus singkat (`150ms ease`). Dilarang animasi `infinite` berulang (seperti pulse dot). Wajib mendukung `@media (prefers-reduced-motion: reduce)`.
- **Accessibility:** Minimal tap target `44px` pada tombol utama dan menu mobile, focus ring `:focus-visible`, kontrol interaktif memakai elemen native (`<button>`, `<a href>`, `<label>`), serta navigasi keyboard (`Tab`, `Enter`, `Escape`).
