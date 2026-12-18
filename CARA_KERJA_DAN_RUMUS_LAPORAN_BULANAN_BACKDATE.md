# Panduan Lengkap Cara Kerja & Rumus Laporan Bulanan + Mesin Backdate Excel (SAL Pertashop)

Dokumen ini menjelaskan secara menyeluruh bagaimana sistem menghitung **Laporan Harian**, menyusun **Laporan Bulanan (4 Halaman)**, membaca **File Excel Backdate**, serta audit pengamanan agar tidak ada kesalahan hitung dari data yang masuk.

---

## 1. Gambaran Besar: 3 Jalur Terbentuknya Laporan Bulanan

Sistem memiliki tiga pintu masuk data yang semuanya bermuara ke model `MonthlyReport` dan tampilan 4 Halaman resmi PT Serayu Agung Mandiri (`MonthlyReportCalculationService::buildReportData`):

1. **Jalur Input Operasional Harian (`Generate Otomatis` / Manual)**
   - Sumber data: tabel `daily_reports` + `spendings` + `incomings` + `test_pumps` + `prices` + `receivables`.
   - Controller/Action: `MonthlyReportController::store` (upload/form manual) dan `App\Actions\GenerateMonthlyReport::handle` (tombol **Generate Sekarang** di `/monthly-reports`).
   - Jika `data_parsed['segments']` belum tersimpan, `MonthlyReportCalculationService::buildSegmentsFromDaily()` menghitung segmen harga langsung dari `daily_reports`.
2. **Jalur Upload Backdate Excel (`v2 Multi-Upload` & Single Upload)**
   - Sumber data: file `.xlsx` / `.xls` arsip historis (2021–2026+).
   - Controller: `BackdateExcelFileController` memanggil dua service utama:
     1. `BackdateExcelSummaryService`: mengekstrak ringkasan 4 Halaman + memvalidasi rumus laba/modal.
     2. `BackdateDailyReportIngestionService`: memetakan baris operasional harian di Excel ke tabel `daily_reports` & `spendings`, lalu menghitung ulang saldo berjalan setoran (`running_balance_setoran`).
   - Hasil ringkasan disinkronkan ke `monthly_reports` & `capital_recaps` lewat `MonthlyReportCalculationService::syncFromBackdateExcel()`, lalu dijalankan perhitungan berantai antar-bulan (`syncAndRecalculate()`).
3. **Jalur Tombol "Sinkron Ulang" (`BackdateExcelFileController::syncToMonthly`)**
   - Membaca ulang file Excel arsip dari penyimpanan server dan memperbarui `processing_result`, `monthly_reports`, `capital_recaps`, serta `daily_reports`.

---

## 2. Rumus Dasar Laporan Harian (`app/Models/DailyReport.php`)

Setiap baris operasional harian (atau agregasi shift per tanggal) menghitung metrik dengan rumus baku berikut:

| Komponen | Rumus di Sistem | Keterangan |
| :--- | :--- | :--- |
| **Totalisator Awal** | `totalisator_awal` (jika diisi) atau `totalisator_akhir` laporan sebelumnya (fallback `shop->totalisator_awal`) | Estafet otomatis antar-hari |
| **Stok Awal ($\ell$)** | `stok_awal` > 0 ? `stok_awal` : (`prev->stok_akhir_aktual` atau `stik_awal > 200 ? stik_awal : stik_awal * skala`) | Default `skala` = `shop->skala` (fallback `21.49`) |
| **Stok Akhir Aktual ($\ell$)** | Jika `stik_akhir > 200` → langsung dianggap liter; jika `<= 200` (cm) → `stik_akhir * skala` | Pembulatan 3 desimal |
| **Volume Penjualan Teoritis ($\ell$)** | $\max(0,\ \text{totalisator\_akhir} - \text{totalisator\_awal})$ *(atau jumlah selisih tiap sub-periode ganti harga di `periods`)* | Pengukur keluaran nozzle kotor |
| **Volume Penjualan Aktual ($\ell$)** | $\max(0,\ \text{volume\_penjualan\_teoritis} - \text{test\_pump} - \text{bbm\_keluar\_lain})$ | Volume riil terjual ke konsumen |
| **Rupiah Penjualan Aktual (Rp)** | $\text{round}(\text{volume\_penjualan\_aktual} \times \text{harga\_jual},\ 0)$ | Prioritas harga: `periods` → `harga_jual_snapshot` → `price->harga_jual` → `Price::effective_at` |
| **Stok Akhir Teoritis ($\ell$)** | $\text{stok\_awal} + \text{penerimaan} - \text{bbm\_keluar\_lain} - \text{volume\_penjualan\_aktual}$ | Setara rumus Excel `Q = N + P - J - L` |
| **Losses / Gain ($\ell$)** | $\text{stok\_akhir\_aktual} - \text{stok\_akhir\_teoritis}$ | `< 0` = **Losses**, `> 0` = **Gain**, `= 0` = **Pas** |
| **Losses / Gain (Rp)** | $\text{round}(\text{losses\_gain} \times \text{harga\_beli},\ 0)$ | Menggunakan HPP (`harga_beli_snapshot` → `price->harga_beli` → `Price::effective_at`) |
| **Pengeluaran Harian (Rp)** | $\sum \text{spendings.jumlah}$ | Alias `pengeluaran` dan `total_spendings` |
| **Pendapatan Operasional (Rp)** | $\text{rupiah\_penjualan\_aktual} - \text{pengeluaran}$ | Kas bersih harian sebelum bakulan |
| **Pendapatan Akhir (Wajib Setor)** | $\text{pendapatan} - \text{hutang\_bakulan} + \text{pelunasan\_bakulan}$ | Kas riil yang wajib disetorkan operator |
| **Total Disetorkan (Rp)** | $\sum \text{deposits (termasuk setoran)}$ atau $\text{tunai} + \text{qris} + \text{transfer} + \text{kolektan}$ | — |
| **Selisih Setoran (Rp)** | $\text{disetorkan} - \text{pendapatan\_akhir}$ | Positif = lebih setor, Negatif = kurang setor |
| **Belum Disetorkan (Saldo Berjalan)** | $\text{belum\_disetorkan\_kemarin} + \text{selisih\_setoran}$ | Dicheckpoint di `running_balance_setoran` |

---

## 3. Rumus Laporan Bulanan Resmi — 4 Halaman (`MonthlyReportCalculationService`)

### Halaman 1: Laporan Stok, Penjualan & Laba Kotor (Per Segmen Harga)

Jika dalam satu bulan terjadi perubahan harga beli/jual Pertamina (misal segmen 1 tgl 1–14 dan segmen 2 tgl 15–31), sistem memecah laporan menjadi beberapa **Segmen Harga**:

- **Estafet Stok Antar-Segmen:**
  - Segmen 1: `Stok Awal` = stok awal hari pertama bulan tersebut.
  - Segmen 2 dst: `Stok Awal` = `Stok Akhir Fisik` segmen sebelumnya.
- **Rumus per Segmen:**
  1. `Jumlah Pembelian (L)` = $\text{Stok Awal} + \text{BBM Datang}$
  2. `Jumlah Pembelian (Rp)` = $\text{Jumlah Pembelian (L)} \times \text{Harga Beli}$
  3. `Total Penjualan (L)` = $\max(0,\ \text{Totalisator Akhir} - \text{Totalisator Awal})$
  4. `Jumlah Penjualan (L)` = $\max(0,\ \text{Total Penjualan} - \text{Test Pump})$
  5. `Jumlah Penjualan (Rp)` = $\text{Jumlah Penjualan (L)} \times \text{Harga Jual}$
  6. `Sisa Stok Teoretis (L)` = $\max(0,\ \text{Jumlah Pembelian (L)} - \text{Jumlah Penjualan (L)})$
  7. `Sisa Stok Teoretis (Rp)` = $\text{Sisa Stok Teoretis (L)} \times \text{Harga Beli}$
  8. `Losses / Gain (L)` = $\text{Stok Akhir Fisik (L)} - \text{Sisa Stok Teoretis (L)}$
  9. `Losses / Gain (%)` = $\left(\frac{\text{Losses/Gain (L)}}{\text{Jumlah Penjualan (L)}}\right) \times 100\%$
  10. `Losses / Gain (Rp)` = $\text{Losses/Gain (L)} \times \text{Harga Beli}$
  11. `Penjualan Bersih (Rp)` = $(\text{Jumlah Penjualan (Rp)} + \text{Sisa Stok Teoretis (Rp)}) + \text{Losses/Gain (Rp)}$
  12. `Laba Kotor Segmen (Rp)` = $\text{Penjualan Bersih (Rp)} - \text{Jumlah Pembelian (Rp)}$
      *(Secara aljabar identik dengan: $(\text{Jumlah Penjualan (L)} \times (\text{Harga Jual} - \text{Harga Beli})) + \text{Losses/Gain (Rp)}$)*
- **Ringkasan Hal 1:**
  - `Grand Total Laba Kotor` = $\sum \text{Laba Kotor Segmen}$
  - `Total Liter Terjual` = $\sum \text{Jumlah Penjualan (L)}$
  - `Rata-Rata Omset Harian` = $\frac{\text{Total Liter Terjual}}{\text{Jumlah Hari Aktif}}$ *(fallback ke jumlah hari dalam bulan)*
- **Bagian IV — Sisa Stock DO Di Mees (KL):**
  - Sumber utama: tabel `Sisa Stock DO` pada sheet KLB Excel (`buildSisaDoMeesSummary`); jika tidak ada blok DO di Excel, sistem menghitung otomatis dari total BBM datang aktual segmen ($\sum \text{bbm\_datang} / 1000$), **bukan angka paten**.
  - `Jumlah (KL)` = $\text{Stok Awal (KL)} + \text{Setor (KL)} + \text{Setoran Tunai (KL)}$
  - `Sisa DO (KL)` = $\max(0,\ \text{Jumlah (KL)} - \text{Datang (KL)})$

---

### Halaman 2: Laporan Laba Bersih & Profit Sharing

1. **10 Kategori Biaya Operasional:**
   - (1) Gaji Operator, (2) Gaji Admin, (3) Biaya Curah / Bongkar, (4) Biaya Transfer Bank, (5) Listrik, (6) Air Bersih, (7) Cashback Pengecer, (8) Internet, (9) Fotocopy & ATK, (10) Lain-lain.
   - `Total Biaya` = jumlah ke-10 kategori di atas.
2. **Perhitungan Laba Bersih & Pembagian:**
   - `Laba Bersih` = $\text{Grand Total Laba Kotor} - \text{Total Biaya}$
   - Jika `Laba Bersih > 0`:
     - `Alokasi Penambahan Modal (10%)` = $\text{round}(\text{Laba Bersih} \times 0{,}10)$
     - `Saldo Laba Bersih Dibagi (90%)` = $\text{round}(\text{Laba Bersih} \times 0{,}90)$
   - Jika `Laba Bersih <= 0` (Rugi):
     - `Alokasi Penambahan Modal` = `0`, `Saldo Laba Bersih Dibagi` = `0`.
     - Kerugian (`100%`) langsung mengurangi modal di Halaman 3 dan Halaman 4 (`penyusutan_rugi`).
   - `Total Saldo Laba Dibagi` = $\text{Saldo Laba Bersih 90\%} + \text{Saldo Laba Sebelumnya}$
3. **Distribusi Pemegang Saham / Investor:**
   - `Nominal Investor` = $\text{round}\left(\text{Total Saldo Laba Dibagi} \times \frac{\text{Persentase Saham}}{100}\right)$
   - Prioritas sumber investor: (1) Daftar investor dari `data_parsed['investors']` / Excel, (2) Relasi `shop->investors` di database, (3) Default korporasi PT SAM (`70% / 15% / 5% / 5% / 5%`).

---

### Halaman 3: Posisi Modal Kerja (Neraca Likuiditas) & Nett Cashflow

1. **Saldo Awal Modal Periode Ini:**
   - Diambil berantai dari `posisi_akhir_modal` bulan sebelumnya di tabel `capital_recaps`.
   - Jika bulan pertama: fallback ke `monthly_reports.saldo_awal_modal` → `shops.modal_awal` (default `Rp 60.000.000`).
2. **Komponen Aset Lancar (Poin 1–6) & Sub Total A:**
   - (1) DO di Pertamina, (2) Uang di Bank, (3) Kas Kecil, (4) Sisa Stok Pertashop ($\text{Stok Fisik Akhir} \times \text{HPP}$), (5) Hasil Penjualan Belum Disetor, (6) Piutang (`receivables` belum lunas s/d akhir bulan).
   - Pada tampilan Laporan Bulanan (`MonthlyReportCalculationService`): `A. Sub Total Saldo Akhir Modal` diselaraskan sama dengan `Saldo Awal Modal` dari estafet modal.
   - Pada pratinjau Excel Backdate (`BackdateExcelSummaryService`): `Subtotal A` dihitung dari penjumlahan aset lancar (1 s/d 6); jika ke-6 komponen bernilai `0`, fallback ke `sisa_stok_rp` atau `saldo_awal_modal`.
3. **Penyesuaian Modal (Poin 7–10) & Saldo Akhir (B, C, D):**
   - (7) `Bunga Bank (+)`
   - (8) `Pajak Bank (-)`
   - (9) `Profit Sharing yang dibagi ke Investor`
   - (10) `Penambahan / Pengurangan Modal` (`+10% Laba Bersih` jika untung, atau `Laba Bersih` negatif penuh jika rugi)
   - `B. Sub Total Penambahan Modal` = $\text{Bunga Bank} - \text{Pajak Bank} + \text{Profit Sharing (9)} + \text{Penambahan Modal (10)}$
   - `C. Sub Total Saldo Akhir Modal (A + B)` = $A + B$
   - `D. Total Saldo Akhir Modal (C - 9)` = $C - \text{Profit Sharing (9)} = A + \text{Bunga Bank} - \text{Pajak Bank} + \text{Penambahan Modal (10)}$
4. **Metrik Arus Kas Bersih (`Nett Cashflow`):**
   - $\text{Nett Cashflow} = \text{Total Omset Gross} - \text{Total Biaya} - \text{Total Hutang Bakulan} + \text{Total Pelunasan Bakulan}$

---

### Halaman 4: Rekapitulasi Nilai Modal Historis & Perhitungan Berantai (`syncAndRecalculate`)

Setiap kali ada perubahan data atau upload backdate baru, `MonthlyReportCalculationService::syncAndRecalculate($shop)` menghitung ulang **semua bulan dari paling awal hingga terbaru** (`tahun ASC, bulan ASC`) agar 100% berantai:

1. **Modal Awal Berantai:**
   - Baris ke-1: menggunakan `nilai_modal_awal` awal (atau `shop->modal_awal`).
   - Baris ke-$N$: `nilai_modal_awal` otomatis diset = `posisi_akhir_modal` bulan ke-$(N-1)$.
2. **Perubahan Bersih Bulan Itu (`nilai_penambahan_penyusutan`):**
   - $\text{Net Change} = \text{penyusutan\_rugi} + \text{penyusutan\_pajak\_bank} + \text{penambahan\_keuntungan} + \text{penambahan\_bunga\_bank}$
   - *(Nilai rugi dan pajak bank disimpan negatif sehingga otomatis mengurangi modal).*
3. **Akumulasi & Posisi Akhir:**
   - `Akumulasi Penambahan/Penyusutan` = penjumlahan berjalan $\sum \text{Net Change}$.
   - `Posisi Akhir Modal` = $\text{Nilai Modal Awal} + \text{Net Change}$.
   - `Konversi Liter` = $\frac{\text{Posisi Akhir Modal}}{\text{Harga Beli Pertamax}}$ (jika `Harga Beli > 0`).
4. **Persentase Pertumbuhan Modal:**
   - `Persen Penambahan` = $\left(\frac{\text{Total Akumulasi}}{\text{Modal Awal Dasar}}\right) \times 100\%$
   - `Persen Total Modal` = $100\% + \text{Persen Penambahan}$
5. **Sinkronisasi Otomatis ke Hal 3:** nilai `saldo_awal_modal` dan `saldo_akhir_modal` pada `monthly_reports` langsung ditimpa oleh hasil `syncAndRecalculate()` sehingga Halaman 3 dan Halaman 4 selalu cocok 100%.

---

### Validasi Silang Otomatis (`MonthlyReportController::verifyReportCalculations`)

Saat laporan bulanan baru dibuat/divalidasi, sistem memeriksa 6 komponen audit ke tabel `monthly_report_validations`:
1. `volume_bbm`: selisih total volume segmen vs sum harian (toleransi $\le 0{,}1\ \ell$).
2. `setoran_rupiah`: selisih `grand_totals['disetorkan']` vs sum setoran harian (toleransi $\le \text{Rp } 10$).
3. `biaya_operasional`: perbandingan `total_biaya` resmi vs sum harian + gaji + extra (status `info` untuk Excel yang punya biaya non-BKH).
4. `profit_sharing`: selisih `total_laba_dibagi` tersimpan vs hitung ulang $(\text{Laba Kotor} - \text{Total Biaya}) \times 90\% + \text{Saldo Lalu}$ (toleransi $\le \text{Rp } 10$).
5. `posisi_modal`: selisih `saldo_akhir_modal` vs `saldo_awal + perubahan bersih` (toleransi $\le \text{Rp } 10$).
6. `rekap_modal`: konsistensi internal `capital_recaps.posisi_akhir_modal == nilai_modal_awal + nilai_penambahan_penyusutan` (toleransi $\le \text{Rp } 10$).

---

## 4. Cara Mesin Backdate Membaca & Memproses File Excel

### Tahap 1: Antrean Upload & Deteksi Outlet / Periode (`extractMultiShopFromFile`)
- **Upload v2 Sequential:** file dikirim satu per satu via AJAX (maks 120 file per antrean) dengan parameter `skip_recalculate=1` agar tidak terjadi timeout server/redundansi kalkulasi, lalu setelah semua file selesai, frontend memanggil `recalculate-balances` **satu kali** di akhir.
- **Filter Sheet Pembantu:** sheet dengan judul mengandung `cek qris`, `p. yusuf`, atau `qris` otomatis dilewati.
- **Deteksi Outlet (3 lapis prioritas):**
  1. Nama sheet vs kode Pertamina (`4P.531.xx` / `531xx`, termasuk variasi penulisan seperti `53.4.40` Sumingkir) dan alias outlet (`KMT`, `KLT`, `KLB`, `PGL`, `GML`, `SMK`).
  2. Nama file asli (jika sheet hanya bernama bulan seperti `Juni 26`).
  3. Pemindaian 20 baris teratas isi sheet.
- **Deteksi Periode:** mengenali nama bulan Indonesia/Inggris (`jan`..`des`) + tahun (`2021`..`2029` atau 2 digit `21`..`29`) membentuk kunci `YYYY-MM`, lalu diurutkan kronologis dari bulan terlama ke terbaru (`ASC`) sebelum diproses.

### Tahap 2: Membaca Struktur Excel (`BackdateExcelSummaryService::extract`)

Sistem mendukung **2 format struktur workbook Excel**:

1. **Format A — Workbook 4 Sheet Lengkap (`KLB` + `KLT` + `MODAL` + `REKAP MODAL`):**
   - **Sheet KLB** (judul mengandung `stok-penjualan`, `laba ktr`, `laba kotor`, atau `klb` selain `rekap`; atau fallback cari teks `Harga Beli|Total Penjualan Bersih|Sisa Stok Akhir`):
     - Membaca header `Harga Beli` & `Harga Jual` per segmen (`normalizeFuelPrice`: jika `< 100`, otomatis dikali `1000`), serta `Rata-rata omset Harian`.
     - Membaca tiap blok `I. PEMBELIAN 1`, `PEMBELIAN 2`, dst.: `Stok Awal`, `BBM/DO/PGRL Datang`, `Jumlah Pembelian`, `Totalisator Awal/Akhir`, `Total Penjualan`, `Test Pump`, `Jumlah Penjualan`, `Sisa Stock Teoretis`, `Losses / Gain` (liter, `%`, Rp — termasuk format negatif dalam kurung `(184,960)`), `Penjualan Bersih`, dan `Sisa Stok Akhir` (cm, liter, Rp).
     - Menghitung ulang Laba Kotor per segmen untuk memastikan kesesuaian aturan resmi, dan membaca blok `IV. Sisa Stock DO Di Mees` (`buildSisaDoMeesSummary`).
   - **Sheet KLT** (judul mengandung `laba bersih`, `klt`, atau `profit` selain `sharing`):
     - Membaca nominal di kanan setiap baris dan memetakannya ke 10 kategori biaya dengan pencocokan kata kunci (`gaji operator/karyawan`, `admin`, `curah/bongkar`, `transfer/adm bank`, `listrik/pln`, `air/pdam`, `cashback/bakulan`, `internet/wifi/cctv`, `atk/fotocopy`, dan `lain/vixal/genset/iuran/yusup/keamanan`).
     - Membaca tabel `Pembagian Laba Bersih` (nama investor, persentase `%`, dan nominal) hingga ketemu kata `catatan` atau `disetujui`.
   - **Sheet MODAL** (judul `modal` atau `posisi modal`):
     - Membaca `Saldo Awal Modal`, `DO yang masih ada`, `Uang di Bank`, `Kas Kecil`, `Sisa Stok`, `Belum Disetor`, `Piutang`, `Bunga Bank`, `Pajak Bank`, `Profit Sharing`, `Penambahan Modal`, dan `Total Saldo Akhir Modal`.
   - **Sheet REKAP MODAL** (judul mengandung `rekap` dan `modal`):
     - Membaca baris historis (mulai baris ke-4) kolom `A..L`: Tahun Ke, Bulan (serial date Excel atau string periode dengan validasi tahun `2020..2100`), Modal Awal, Rugi, Pajak Bank, Alokasi Keuntungan, Bunga Bank, Net Change, Akumulasi, Posisi Akhir, Harga Beli, Konversi Liter. Baris template masa depan yang serba `0` dilewati otomatis.

2. **Format B — Fallback `Daily Sales Sheet` (`parseDailySalesSheet`):**
   - Dipakai otomatis apabila file Excel tidak memiliki blok `I. PEMBELIAN` (format KLB), misalnya workbook penjualan harian per bulan/per outlet (seperti format lama/Gumelar).
   - Membaca baris tanggal (`1..31` atau Excel serial date) secara kolom dinamis (`Totalisator Awal/Akhir`, `Penjualan Liter`, `Test Pump`, `Curah/BBM Datang`, `Stok Aktual/Akhir`, `Losses/Gain`, `Ongkos Bongkar`), lalu mengagregasi menjadi 1 segmen bulanan, membaca sheet `REKAP` untuk biaya gaji/lain-lain, serta menghitung `harga_jual` tersirat dari $\text{Total Rp} / \text{Total Volume}$ (dalam rentang Rp 10.000–20.000).

### Tahap 3: Pembersihan Format Angka (`cleanNumeric`)
- Nilai asli `int` atau `float` dari Excel langsung dipakai apa adanya.
- Nilai string dibersihkan dari simbol (`Rp`, `L`, `ℓ`, `KL`, spasi, `,-`, `.-`):
  - Tanda negatif `(...)` di awal-akhir atau awalan `-` otomatis menghasilkan nilai negatif.
  - Format Indonesia vs US dideteksi dari posisi titik dan koma terakhir:
    - `1.234.567,89` → `1234567.89`
    - `1,234,567.89` → `1234567.89`
    - Angka ribuan bertitik Indonesia tanpa desimal seperti `10.000` atau `445.240` (`^[1-9]\d{0,2}(\.\d{3})+$`) diubah menjadi `10000` dan `445240` (tidak salah dianggap `10` atau `445,24`).
  - Sel error Excel (`#DIV/0!`, `#VALUE!`, `#N/A`, `#REF!`, `#NAME?`, `-`, kosong) aman dikonversi menjadi `0.0`.

### Tahap 4: Ingesti ke Tabel Laporan Harian (`BackdateDailyReportIngestionService`)
1. `findDailySheet` memilih worksheet harian paling cocok dengan prioritas: (0) cocok outlet & bulan+tahun, (1) cocok kode Pertamina, (2) cocok alias nama toko, (3) cocok nama bulan periode, (4) kata kunci `rekap`/`penjualan`/`daily`.
2. Membaca header bertingkat baris 1–2 untuk memetakan kolom tanggal serial (default `C`), totalisator awal/akhir (`D`/`E`), penjualan (`F`/`G`), test pump (`H`), stok awal (`N`), terima BBM (`P`), stik cm (`R`), stok akhir liter (`W`), total pengeluaran (`AG`), serta setoran tunai/QRIS/transfer (`AL`/`AM`/`AN`).
3. Mengelompokkan baris berdasarkan tanggal operasional: jika dalam 1 tanggal ada beberapa shift (mis. Shift 1 & Shift 2), `tot_awal` diambil dari shift awal, `tot_akhir` & `stik_akhir` dari shift akhir, sedangkan volume jual, test pump, BBM datang, pengeluaran, dan setoran dijumlahkan per hari.
4. Menyimpan secara *idempotent* (`DailyReport::updateOrCreate` per `shop_id` + `report_date`, `sumber_data = 'import_excel_arsip'`), mencocokkan operator serta harga BBM aktif pada tanggal tersebut (termasuk pencocokan `rp_jual / vol_jual` toleransi $\pm \text{Rp } 200$), menyimpan rincian `Spending`, dan menjalankan `recalculateRunningBalance` untuk memperbarui `running_balance_setoran`.

---

## 5. Hasil Audit & Perbaikan Anti-Salah-Hitung (Terbaru)

Saat menelusuri kode seluruh rumus di atas untuk penyusunan dokumen ini, ditemukan dan langsung diperbaiki **5 celah kesalahan hitung / ketidakkonsistenan**:

1. **Rincian 10 Kategori Pengeluaran di `/monthly-reports/{id}` Hal 2 (File tersinkron Backdate)**
   - *Masalah:* `MonthlyReportCalculationService::buildPengeluaranDetails()` sebelumnya mengabaikan `data_parsed['pengeluaran_details']` hasil ekstrak Excel ketika `daily_data` kosong — akibatnya baris `Gaji Operator` & biaya lainnya tampil `Rp 0` dan `Gaji Admin` tampil paten `Rp 500.000`, meskipun `B. Total Biaya` di bawahnya benar.
   - *Perbaikan:* `buildPengeluaranDetails()` kini membaca `data_parsed['pengeluaran_details']` terlebih dahulu saat `daily_data` kosong agar ke-10 pos pengeluaran tampil persis dan cocok jumlahnya dengan `Total Biaya`.
2. **Angka Indonesia `Rp 10.000` / `Rp 445.240` Terpotong jadi `10` / `445,24` di `cleanNumeric()`**
   - *Masalah:* String hasil regex teks seperti `"10.000"` atau `"445.240"` lolos kondisi `is_numeric()` PHP di `BackdateExcelSummaryService::cleanNumeric()` sehingga dibaca sebagai desimal US (`10.0` dan `445.24`), bukan ribuan Indonesia (`10000` dan `445240`).
   - *Perbaikan:* `cleanNumeric()` sekarang hanya shortcut langsung untuk tipe native `is_int` / `is_float`, sedangkan string ribuan `^[1-9]\d{0,2}(\.\d{3})+$` diproses sebagai pemisah ribuan Indonesia.
3. **Losses dalam Tanda Kurung `(184,960) ℓ` / `Rp (1.137.600)` Terbaca Positif**
   - *Masalah:* Regex penangkap di blok KLB & MODAL menempatkan `\(?` dan `\)?` di luar grup kurung tangkap sehingga tanda negatif `(...)` hilang sebelum masuk `cleanNumeric()`.
   - *Perbaikan:* Grup tangkap diperbaiki menjadi `(\(?[-\d\.,]+\)?)` agar nilai negatif dalam kurung tetap terbaca negatif.
4. **Tanda `Profit Sharing` di `Sub Total B` & Fallback `Total Saldo Akhir Modal` Halaman 3 Backdate**
   - *Masalah:* Di `BackdateExcelSummaryService::extract()` (dan fallback `parseDailySalesSheet()`), `subtotal_b` sempat mengurangkan `- $profitSharingHal3` padahal rumus resmi `D = C - 9` mensyaratkan baris 9 (`Profit Sharing`) bertanda positif di `Sub Total B` lalu dikurangkan di `D`. Selain itu, `$totalSaldoAkhirModal` diinisialisasi ke `$modalAwalOutlet` sehingga fallback tidak pernah terpicu jika label total di Excel tidak persis cocok.
   - *Perbaikan:* Disamakan 100% dengan `MonthlyReportCalculationService::buildReportData()`: `Sub Total B = Bunga - Pajak + Profit Sharing + Penambahan Modal` dan fallback `Total Saldo Akhir = Sub Total C - Profit Sharing`.
5. **Bug Query & Format pada Aksi `Generate Sekarang` (`app/Actions/GenerateMonthlyReport.php`)**
   - *Masalah:* Sebelumnya memanggil `$dr->total_spendings` (atribut belum ada di `DailyReport`), mencari kolom `tanggal` / `saldo_awal` yang tidak ada di tabel `capital_recaps` (seharusnya `bulan`, `tahun`, `nilai_modal_awal`, `posisi_akhir_modal`), serta menyimpan `bulan_tahun` format teks `"Juli 2026"` yang tidak terbaca `syncAndRecalculate()`.
   - *Perbaikan:* Menambahkan accessor `getTotalSpendingsAttribute()` pada `DailyReport`, memperbaiki query `CapitalRecap`, menyimpan `bulan_tahun` format `YYYY-MM`, dan membungkus `data_parsed['daily_data']`.

> **Catatan Deployment:** Perbaikan kode di atas sudah diverifikasi lulus lewat unit/feature test lokal (termasuk test baru `MonthlyAndBackdateCalculationConsistencyTest`). Agar aktif di server online (`digitalenergy.biz.id`), perubahan terbaru ini perlu ikut di-deploy ke cPanel setelah Anda siap.
