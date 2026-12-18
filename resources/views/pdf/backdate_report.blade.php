@php
    // Adapter mapping jika data dipassing sebagai $summary, $shop, $period dari Controller
    if (isset($summary)) {
        $hal1 = $summary['hal1'] ?? [];
        $hal2 = $summary['hal2'] ?? [];
        $hal3 = $summary['hal3'] ?? [];
        $hal4 = $summary['hal4'] ?? [];
        $segments = $hal1['segments'] ?? [];

        $outlet_name = $outlet_name ?? ($shop->nama ?? 'Pertashop');
        $outlet_code = $outlet_code ?? ($shop->kode ?? '-');
        
        $pObj = isset($period) ? \Carbon\Carbon::parse($period . '-01') : now();
        $period = $periodFormatted ?? $pObj->translatedFormat('F Y');

        $hpp = $hpp ?? (!empty($segments) ? ($segments[0]['harga_beli'] ?? 11376.29) : ($hal1['final_harga_beli'] ?? 11376.29));
        $harga_jual = $harga_jual ?? (!empty($segments) ? ($segments[0]['harga_jual'] ?? 12200) : 12200);
        $total_liter = $total_liter ?? ($hal1['total_liter_terjual'] ?? 0);
        $omset_harian = $omset_harian ?? ($hal1['rata_rata_omset_harian'] ?? 0);
        $laba_kotor = $laba_kotor ?? ($hal1['grand_total_laba_kotor'] ?? 0);

        $margin_history = $margin_history ?? ($hal1['margin_history'] ?? []);
        $sisa_do_mees = $sisa_do_mees ?? ($hal1['sisa_do_mees'] ?? []);

        if (!isset($batches) && !empty($segments)) {
            $batches = [];
            foreach ($segments as $s) {
                $batches[] = [
                    'hpp' => $s['harga_beli'] ?? $hpp,
                    'jual' => $s['harga_jual'] ?? $harga_jual,
                    'stok_awal' => $s['stok_awal'] ?? 0,
                    'do_masuk' => $s['bbm_datang'] ?? 0,
                    'totalisator_awal' => $s['totalisator_awal'] ?? 0,
                    'totalisator_akhir' => $s['totalisator_akhir'] ?? 0,
                    'test_pump' => $s['test_pump'] ?? 0,
                    'liter_terjual' => $s['jumlah_penjualan'] ?? 0,
                    'stok_teoretis' => $s['sisa_stok_teoretis'] ?? 0,
                    'stok_akhir' => $s['stok_akhir_fisik'] ?? 0,
                    'stok_akhir_cm' => $s['stok_akhir_cm'] ?? 0,
                    'losses_gain' => $s['losses_gain'] ?? 0,
                    'losses_gain_rp' => $s['losses_gain_rp'] ?? 0,
                    'laba_kotor' => $s['laba_kotor'] ?? 0,
                ];
            }
        }

        $total_beban = $total_beban ?? ($hal2['total_biaya'] ?? 0);
        $laba_bersih = $laba_bersih ?? ($hal2['laba_bersih'] ?? 0);
        $alokasi_modal = $alokasi_modal ?? ($hal2['alokasi_penambahan_modal'] ?? 0);
        $saldo_dibagi = $saldo_dibagi ?? ($hal2['total_saldo_laba_dibagi'] ?? 0);

        $expDetails = $hal2['pengeluaran_details'] ?? [];
        $beban_gaji = $beban_gaji ?? ($expDetails['gaji_operator'] ?? 0);
        $beban_admin = $beban_admin ?? ($expDetails['gaji_admin'] ?? 0);
        $beban_curah = $beban_curah ?? ($expDetails['biaya_curah'] ?? 0);
        $beban_transfer = $beban_transfer ?? ($expDetails['biaya_tf'] ?? 0);
        $beban_listrik = $beban_listrik ?? ($expDetails['listrik'] ?? 0);
        $beban_air = $beban_air ?? ($expDetails['air'] ?? 0);
        $beban_cashback = $beban_cashback ?? ($expDetails['cashback'] ?? 0);
        $beban_internet = $beban_internet ?? ($expDetails['internet'] ?? 0);
        $beban_atk = $beban_atk ?? ($expDetails['atk'] ?? 0);
        $beban_lain = $beban_lain ?? ($expDetails['lain_lain'] ?? 0);

        if (!isset($investors) && !empty($hal2['investor_distributions'])) {
            $investors = [];
            foreach ($hal2['investor_distributions'] as $inv) {
                $rawAcc = trim((string) ($inv['no_rekening'] ?? ''));
                $accDigits = str_replace([' ', '-', '.'], '', $rawAcc);
                $cleanAcc = ($rawAcc === '' || $rawAcc === '-' || preg_match('/^0+$/', $accDigits)) ? '-' : $rawAcc;
                $investors[] = [
                    'name' => $inv['nama'] ?? 'Investor',
                    'percentage' => $inv['persen'] ?? 0,
                    'amount' => $inv['nominal'] ?? 0,
                    'bank' => $inv['nama_bank'] ?? 'Mandiri',
                    'account_number' => $cleanAcc,
                ];
            }
        }

        $modal_awal = $modal_awal ?? ($hal3['saldo_awal_modal'] ?? ($shop->modal_awal ?? 60000000));
        $aset_do = $aset_do ?? ($hal3['do_di_pertamina'] ?? 0);
        $aset_bank = $aset_bank ?? ($hal3['uang_di_bank'] ?? 0);
        $aset_kas = $aset_kas ?? ($hal3['kas_kecil'] ?? 0);
        $aset_stok = $aset_stok ?? ($hal3['sisa_stok_pertashop_rp'] ?? 0);
        $aset_belum_setor = $aset_belum_setor ?? ($hal3['hasil_belum_disetor'] ?? 0);
        $aset_piutang = $aset_piutang ?? ($hal3['piutang'] ?? 0);
        
        // Dynamic sum of real asset components (Bug 2 Fix)
        $subtotal_aset = ($aset_do ?? 0) + ($aset_bank ?? 0) + ($aset_kas ?? 0) + ($aset_stok ?? 0) + ($aset_belum_setor ?? 0) + ($aset_piutang ?? 0);

        $bunga_bank = $bunga_bank ?? ($hal3['bunga_bank'] ?? 0);
        $pajak_bank = $pajak_bank ?? ($hal3['pajak_bank'] ?? 0);
        $modal_akhir = $modal_akhir ?? ($hal3['total_saldo_akhir_modal'] ?? ($modal_awal + $alokasi_modal));

        if (!isset($modal_history) && !empty($hal4['capital_recaps'])) {
            $modal_history = [];
            $mNames = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Ags', 'Sep', 'Okt', 'Nov', 'Des'];
            foreach ($hal4['capital_recaps'] as $rec) {
                $yr = intval($rec['tahun'] ?? 0);
                $mo = intval($rec['bulan'] ?? 0);
                $p10 = floatval($rec['penambahan_keuntungan'] ?? 0);
                $tax = floatval($rec['penyusutan_pajak_bank'] ?? 0);
                $mA = floatval($rec['nilai_modal_awal'] ?? 0);
                $mZ = floatval($rec['posisi_akhir_modal'] ?? 0);

                // Skip rows without real activity or future empty templates (Bug 1 Fix)
                if ($yr < 2020 || $yr > 2100 || $mo < 1 || $mo > 12) {
                    continue;
                }
                if ($p10 == 0 && $tax == 0 && ($mA == $mZ || $mZ <= 0)) {
                    continue;
                }

                $modal_history[] = [
                    'period' => ($mNames[$mo] ?? '') . ' ' . $yr,
                    'modal_awal' => $mA,
                    'profit_10' => $p10,
                    'tax_fee' => $tax,
                    'modal_akhir' => $mZ,
                    'liter_equivalent' => $rec['konversi_liter'] ?? 0,
                ];
            }
        }

        if (isset($modal_history)) {
            $modal_history = array_values(array_filter($modal_history, function($row) {
                return !empty($row['period']) && (($row['profit_10'] ?? 0) != 0 || ($row['tax_fee'] ?? 0) != 0 || (($row['modal_awal'] ?? 0) != ($row['modal_akhir'] ?? 0) && ($row['modal_akhir'] ?? 0) > 0));
            }));
        }
    }
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Resmi - {{ $outlet_name ?? ($data['outlet_name'] ?? 'Pertashop') }}</title>
    <style>
        @page {
            margin: 11mm 13mm;
            size: A4 portrait;
        }

        * {
            box-sizing: border-box;
            font-family: 'DejaVu Sans', Helvetica, Arial, sans-serif;
        }

        body {
            font-size: 8pt;
            color: #0f172a;
            line-height: 1.32;
            margin: 0;
            padding: 0;
            font-variant-numeric: tabular-nums;
        }

        .page-break { page-break-after: always; }
        .avoid-break { page-break-inside: avoid; }
        .nowrap { white-space: nowrap; }
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .text-left { text-align: left; }
        .font-bold { font-weight: bold; }
        .ink-muted { color: #475569; }
        .ink-emerald { color: #047857; }
        .ink-red { color: #b91c1c; }

        /* Kop Dokumen Ledger Resmi */
        .doc-kop {
            border-bottom: 2px solid #14261b;
            padding-bottom: 5px;
            margin-bottom: 8px;
        }
        .doc-kop table {
            width: 100%;
            margin: 0;
            border-collapse: collapse;
        }
        .doc-kop td {
            border: none;
            padding: 0;
            background: transparent !important;
            vertical-align: bottom;
        }
        .company-title {
            font-size: 12pt;
            font-weight: bold;
            color: #14261b;
            margin: 0;
            letter-spacing: 0.2px;
        }
        .report-title {
            font-size: 9pt;
            font-weight: bold;
            color: #0f172a;
            margin: 1px 0 0 0;
        }
        .outlet-meta {
            font-size: 7.6pt;
            color: #334155;
            margin-top: 2px;
        }
        .section-code {
            font-size: 7.2pt;
            font-weight: bold;
            color: #14261b;
            border: 1px solid #cbd5e1;
            padding: 2.5px 7px;
            display: inline-block;
            background: #f8fafc;
        }

        /* Strip KPI Ringkas Horizontal */
        .kpi-strip {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 9px;
            border: 1px solid #cbd5e1;
        }
        .kpi-strip td {
            border: 1px solid #e2e8f0;
            padding: 5px 8px;
            background: #ffffff;
            vertical-align: top;
        }
        .kpi-strip td.kpi-focal {
            background: #14261b;
            color: #ffffff;
            border-color: #14261b;
        }
        .kpi-label {
            font-size: 6.8pt;
            color: #475569;
            margin-bottom: 1px;
            text-transform: uppercase;
        }
        .kpi-focal .kpi-label {
            color: #d1fae5;
        }
        .kpi-val {
            font-size: 9.5pt;
            font-weight: bold;
            color: #0f172a;
            white-space: nowrap;
        }
        .kpi-focal .kpi-val {
            color: #ffffff;
        }
        .kpi-sub {
            font-size: 6.8pt;
            color: #475569;
            margin-top: 1px;
        }

        /* Judul Seksi Ledger */
        .ledger-heading {
            font-size: 8pt;
            font-weight: bold;
            color: #14261b;
            border-bottom: 1.5px solid #cbd5e1;
            padding-bottom: 2px;
            margin: 8px 0 4px 0;
            text-transform: uppercase;
        }

        /* Tabel Akuntansi Presisi */
        table.ledger {
            width: 100%;
            border-collapse: collapse;
            font-size: 7.4pt;
            margin-bottom: 7px;
        }
        table.ledger.compact {
            font-size: 7.1pt;
        }
        table.ledger thead {
            display: table-header-group;
        }
        table.ledger tr {
            page-break-inside: avoid;
        }
        table.ledger th {
            background-color: #14261b;
            color: #ffffff;
            font-weight: bold;
            padding: 4px 5px;
            border: 1px solid #14261b;
            font-size: 6.9pt;
            text-transform: uppercase;
        }
        table.ledger td {
            padding: 3.5px 5px;
            border: 1px solid #cbd5e1;
            vertical-align: middle;
            color: #0f172a;
        }
        table.ledger.compact td {
            padding: 2.8px 5px;
        }
        table.ledger tbody tr:nth-child(even) td {
            background-color: #f8fafc;
        }
        table.ledger tr.year-group {
            page-break-after: avoid;
        }
        table.ledger tr.year-group td {
            background-color: #e2e8f0 !important;
            color: #14261b;
            font-weight: bold;
            font-size: 7.2pt;
            padding: 3px 5px;
        }
        table.ledger tr.row-total td {
            background-color: #f1f5f9 !important;
            font-weight: bold;
            border-top: 1.5px solid #14261b;
            border-bottom: 1.5px solid #14261b;
            font-size: 7.6pt;
        }
        table.ledger tr.row-emphasis td {
            background-color: #ecfdf5 !important;
            color: #065f46;
            font-weight: bold;
            border-top: 1.5px solid #047857;
            border-bottom: 1.5px solid #047857;
        }

        /* Layout Dua Kolom Tanpa Nested Boxes */
        table.split-2 {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 6px;
        }
        table.split-2 > tbody > tr > td {
            border: none;
            padding: 0;
            vertical-align: top;
            background: transparent !important;
        }

        /* Checklist Box Bersih */
        .check-box {
            display: inline-block;
            width: 8px;
            height: 8px;
            border: 1px solid #334155;
            vertical-align: middle;
            margin-right: 4px;
        }

        /* Footer Tajam WCAG AA */
        .doc-footer {
            font-size: 7pt;
            color: #475569;
            border-top: 1px solid #cbd5e1;
            padding-top: 3px;
            margin-top: 6px;
        }
    </style>
</head>
<body>

    {{-- BAGIAN 1: LAPORAN OPERASIONAL STOK, METERAN NOZZLE & LABA KOTOR --}}
    <div class="doc-kop">
        <table>
            <tr>
                <td class="text-left">
                    <h1 class="company-title">PT. SERAYU AGUNG MANDIRI</h1>
                    <div class="report-title">Laporan Operasional Stok, Meteran &amp; Laba Kotor</div>
                    <div class="outlet-meta">{{ $outlet_name ?? 'Pertashop' }} (Kode: {{ $outlet_code ?? '-' }}) | Periode: {{ $period ?? 'Bulan Berjalan' }}</div>
                </td>
                <td class="text-right">
                    <span class="section-code">BAGIAN I / III</span>
                </td>
            </tr>
        </table>
    </div>

    @php
        $batchRows = (isset($batches) && count($batches) > 0) ? $batches : [[
            'hpp' => $hpp ?? 11376.29,
            'jual' => $harga_jual ?? 12200,
            'stok_awal' => $stok_awal ?? 0,
            'do_masuk' => $do_masuk ?? 0,
            'totalisator_awal' => 0,
            'totalisator_akhir' => 0,
            'test_pump' => 0,
            'liter_terjual' => $total_liter ?? 0,
            'stok_teoretis' => 0,
            'stok_akhir' => $stok_akhir ?? 0,
            'stok_akhir_cm' => 0,
            'losses_gain' => 0,
            'losses_gain_rp' => 0,
            'laba_kotor' => $laba_kotor ?? 0,
        ]];
        $sumDoMasuk = 0;
        $sumLiterTerjual = 0;
        $sumOmsetRp = 0;
        $sumLabaKotor = 0;
        $sumTestPump = 0;
        $sumLossesLiter = 0;
        $sumLossesRp = 0;
        foreach ($batchRows as $bRow) {
            $sumDoMasuk += floatval($bRow['do_masuk'] ?? 0);
            $sumLiterTerjual += floatval($bRow['liter_terjual'] ?? 0);
            $sumOmsetRp += floatval($bRow['liter_terjual'] ?? 0) * floatval($bRow['jual'] ?? 0);
            $sumLabaKotor += floatval($bRow['laba_kotor'] ?? 0);
            $sumTestPump += floatval($bRow['test_pump'] ?? 0);
            $sumLossesLiter += floatval($bRow['losses_gain'] ?? 0);
            $sumLossesRp += floatval($bRow['losses_gain_rp'] ?? 0);
        }
        $lastBatch = end($batchRows);
        $lastFisik = floatval($lastBatch['stok_akhir'] ?? 0);
        $lastHpp = floatval($lastBatch['hpp'] ?? ($hpp ?? 0));
        $marginRows = array_slice(is_array($margin_history ?? null) ? $margin_history : [], -5);
    @endphp

    <table class="kpi-strip avoid-break">
        <tr>
            <td style="width: 24%;">
                <div class="kpi-label">Total Volume Terjual</div>
                <div class="kpi-val">{{ number_format($total_liter ?? 0, 2, ',', '.') }} L</div>
                <div class="kpi-sub">Rata-rata {{ number_format($omset_harian ?? 0, 2, ',', '.') }} L/hari</div>
            </td>
            <td style="width: 23%;">
                <div class="kpi-label">Pembelian (DO)</div>
                <div class="kpi-val">{{ number_format($sumDoMasuk, 0, ',', '.') }} L</div>
                <div class="kpi-sub">{{ count($batchRows) }} batch operasional</div>
            </td>
            <td style="width: 27%;">
                <div class="kpi-label">Harga &amp; Margin Terakhir</div>
                <div class="kpi-val nowrap">Rp {{ number_format($harga_jual ?? 0, 0, ',', '.') }} / L</div>
                <div class="kpi-sub">HPP Rp {{ number_format($hpp ?? 0, 2, ',', '.') }} (Margin Rp {{ number_format(($harga_jual ?? 0) - ($hpp ?? 0), 2, ',', '.') }})</div>
            </td>
            <td class="kpi-focal" style="width: 26%;">
                <div class="kpi-label">Grand Total Laba Kotor</div>
                <div class="kpi-val nowrap">Rp {{ number_format($laba_kotor ?? 0, 0, ',', '.') }}</div>
                <div class="kpi-sub" style="color: #d1fae5;">Setelah koreksi losses/gain</div>
            </td>
        </tr>
    </table>

    <div class="ledger-heading">1. Rincian Perhitungan Laba Kotor per Batch Harga</div>
    <table class="ledger">
        <thead>
            <tr>
                <th style="width: 7%;" class="text-center">Batch</th>
                <th style="width: 15%;" class="text-right">HPP / Jual (Rp)</th>
                <th style="width: 12%;" class="text-right">Stok Awal (L)</th>
                <th style="width: 12%;" class="text-right">DO Masuk (L)</th>
                <th style="width: 13%;" class="text-right">Terjual (L)</th>
                <th style="width: 12%;" class="text-right">Sisa Akhir (L)</th>
                <th style="width: 15%;" class="text-right">Omset Bruto (Rp)</th>
                <th style="width: 14%;" class="text-right">Laba Kotor (Rp)</th>
            </tr>
        </thead>
        <tbody>
            @foreach($batchRows as $bIdx => $batch)
                @php
                    $bHpp = floatval($batch['hpp'] ?? 0);
                    $bJual = floatval($batch['jual'] ?? 0);
                    $bTerjual = floatval($batch['liter_terjual'] ?? 0);
                    $bOmset = $bTerjual * $bJual;
                    $bLaba = floatval($batch['laba_kotor'] ?? 0);
                @endphp
                <tr>
                    <td class="text-center font-bold">#{{ $bIdx + 1 }}</td>
                    <td class="text-right nowrap">
                        <div>HPP: {{ number_format($bHpp, 0, ',', '.') }}</div>
                        <div class="ink-muted" style="font-size: 6.8pt;">Jual: {{ number_format($bJual, 0, ',', '.') }}</div>
                    </td>
                    <td class="text-right nowrap">{{ number_format($batch['stok_awal'] ?? 0, 2, ',', '.') }}</td>
                    <td class="text-right nowrap">{{ number_format($batch['do_masuk'] ?? 0, 2, ',', '.') }}</td>
                    <td class="text-right font-bold nowrap">{{ number_format($bTerjual, 2, ',', '.') }}</td>
                    <td class="text-right nowrap">{{ number_format($batch['stok_akhir'] ?? 0, 2, ',', '.') }}</td>
                    <td class="text-right nowrap">Rp {{ number_format($bOmset, 0, ',', '.') }}</td>
                    <td class="text-right font-bold ink-emerald nowrap">Rp {{ number_format($bLaba, 0, ',', '.') }}</td>
                </tr>
            @endforeach
            <tr class="row-total">
                <td colspan="3" class="text-right">TOTAL PERIODE {{ strtoupper($period ?? '') }}</td>
                <td class="text-right nowrap">{{ number_format($sumDoMasuk, 2, ',', '.') }}</td>
                <td class="text-right nowrap">{{ number_format($sumLiterTerjual, 2, ',', '.') }}</td>
                <td class="text-right nowrap">{{ number_format($lastFisik, 2, ',', '.') }}</td>
                <td class="text-right nowrap">Rp {{ number_format($sumOmsetRp, 0, ',', '.') }}</td>
                <td class="text-right ink-emerald nowrap">Rp {{ number_format($laba_kotor ?? $sumLabaKotor, 0, ',', '.') }}</td>
            </tr>
        </tbody>
    </table>

    <div class="ledger-heading">2. Kontrol Meteran Totalisator, Test Pump &amp; Losses / Gain Tangki</div>
    <table class="ledger">
        <thead>
            <tr>
                <th style="width: 7%;" class="text-center">Batch</th>
                <th style="width: 15%;" class="text-right">Totalisator Awal</th>
                <th style="width: 15%;" class="text-right">Totalisator Akhir</th>
                <th style="width: 11%;" class="text-right">Test Pump (L)</th>
                <th style="width: 13%;" class="text-right">Stok Teoretis (L)</th>
                <th style="width: 14%;" class="text-right">Stok Fisik (L)</th>
                <th style="width: 11%;" class="text-right">Selisih (L)</th>
                <th style="width: 14%;" class="text-right">Losses / Gain (Rp)</th>
            </tr>
        </thead>
        <tbody>
            @foreach($batchRows as $bIdx => $batch)
                @php
                    $lgLiter = floatval($batch['losses_gain'] ?? 0);
                    $lgRp = floatval($batch['losses_gain_rp'] ?? 0);
                    $lgTone = $lgRp < 0 ? 'ink-red' : ($lgRp > 0 ? 'ink-emerald' : 'ink-muted');
                @endphp
                <tr>
                    <td class="text-center font-bold">#{{ $bIdx + 1 }}</td>
                    <td class="text-right nowrap">{{ number_format($batch['totalisator_awal'] ?? 0, 2, ',', '.') }}</td>
                    <td class="text-right nowrap">{{ number_format($batch['totalisator_akhir'] ?? 0, 2, ',', '.') }}</td>
                    <td class="text-right nowrap">{{ number_format($batch['test_pump'] ?? 0, 2, ',', '.') }}</td>
                    <td class="text-right nowrap">{{ number_format($batch['stok_teoretis'] ?? 0, 2, ',', '.') }}</td>
                    <td class="text-right nowrap">
                        {{ number_format($batch['stok_akhir'] ?? 0, 2, ',', '.') }}
                        @if(($batch['stok_akhir_cm'] ?? 0) > 0)
                            <span class="ink-muted">({{ number_format($batch['stok_akhir_cm'], 1, ',', '.') }} cm)</span>
                        @endif
                    </td>
                    <td class="text-right nowrap {{ $lgTone }}">{{ ($lgLiter > 0 ? '+' : '') . number_format($lgLiter, 2, ',', '.') }}</td>
                    <td class="text-right font-bold nowrap {{ $lgTone }}">{{ ($lgRp < 0 ? '-Rp ' : ($lgRp > 0 ? '+Rp ' : 'Rp ')) . number_format(abs($lgRp), 0, ',', '.') }}</td>
                </tr>
            @endforeach
            <tr class="row-total">
                <td colspan="3" class="text-right">AKUMULASI KONTROL METERAN</td>
                <td class="text-right nowrap">{{ number_format($sumTestPump, 2, ',', '.') }}</td>
                <td colspan="2" class="text-right ink-muted">Total Selisih Losses / Gain Periode</td>
                <td class="text-right nowrap {{ $sumLossesRp < 0 ? 'ink-red' : 'ink-emerald' }}">{{ ($sumLossesLiter > 0 ? '+' : '') . number_format($sumLossesLiter, 2, ',', '.') }}</td>
                <td class="text-right nowrap {{ $sumLossesRp < 0 ? 'ink-red' : 'ink-emerald' }}">{{ ($sumLossesRp < 0 ? '-Rp ' : ($sumLossesRp > 0 ? '+Rp ' : 'Rp ')) . number_format(abs($sumLossesRp), 0, ',', '.') }}</td>
            </tr>
        </tbody>
    </table>

    <table class="split-2 avoid-break">
        <tr>
            <td style="width: 48%; padding-right: 8px;">
                <div class="ledger-heading">3. Valuasi Stok Akhir &amp; Sisa DO</div>
                <table class="ledger compact">
                    <thead>
                        <tr>
                            <th style="width: 58%;">Keterangan</th>
                            <th style="width: 42%;" class="text-right">Nilai</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td>Sisa Fisik Tangki Akhir</td>
                            <td class="text-right font-bold nowrap">{{ number_format($lastFisik, 2, ',', '.') }} L</td>
                        </tr>
                        <tr>
                            <td>HPP Valuasi Penutup</td>
                            <td class="text-right nowrap">Rp {{ number_format($lastHpp, 2, ',', '.') }} / L</td>
                        </tr>
                        <tr class="row-total">
                            <td>Nilai Persediaan Akhir</td>
                            <td class="text-right nowrap">Rp {{ number_format($lastFisik * $lastHpp, 0, ',', '.') }}</td>
                        </tr>
                        <tr>
                            <td>DO Disetor / Datang / Sisa</td>
                            <td class="text-right nowrap">{{ number_format($sisa_do_mees['setor_kl'] ?? 0, 1, ',', '.') }} / {{ number_format($sisa_do_mees['datang_kl'] ?? 0, 1, ',', '.') }} / <strong>{{ number_format($sisa_do_mees['sisa_kl'] ?? 0, 1, ',', '.') }} KL</strong></td>
                        </tr>
                    </tbody>
                </table>
            </td>
            <td style="width: 52%; padding-left: 8px;">
                <div class="ledger-heading">4. Riwayat Fluktuasi Margin Harga Pertamax</div>
                <table class="ledger compact">
                    <thead>
                        <tr>
                            <th style="width: 30%;">Berlaku Sejak</th>
                            <th style="width: 22%;" class="text-right">HPP</th>
                            <th style="width: 22%;" class="text-right">Jual</th>
                            <th style="width: 26%;" class="text-right">Margin</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($marginRows as $mh)
                            <tr>
                                <td class="nowrap">{{ $mh['tanggal'] ?? '-' }}</td>
                                <td class="text-right nowrap">{{ number_format($mh['harga_beli'] ?? 0, 0, ',', '.') }}</td>
                                <td class="text-right nowrap">{{ number_format($mh['harga_jual'] ?? 0, 0, ',', '.') }}</td>
                                <td class="text-right font-bold ink-emerald nowrap">Rp {{ number_format($mh['margin'] ?? 0, 2, ',', '.') }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td>{{ $period ?? '-' }}</td>
                                <td class="text-right nowrap">{{ number_format($hpp ?? 0, 0, ',', '.') }}</td>
                                <td class="text-right nowrap">{{ number_format($harga_jual ?? 0, 0, ',', '.') }}</td>
                                <td class="text-right font-bold ink-emerald nowrap">Rp {{ number_format(($harga_jual ?? 0) - ($hpp ?? 0), 2, ',', '.') }}</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </td>
        </tr>
    </table>

    <div class="doc-footer">
        PT. Serayu Agung Mandiri | {{ $outlet_name ?? 'Pertashop' }} ({{ $outlet_code ?? '-' }}) | Dicetak {{ date('d/m/Y H:i') }} WIB
    </div>

    <div class="page-break"></div>

    {{-- BAGIAN 2: LABA BERSIH, BEBAN USAHA, BAGI HASIL & POSISI MODAL KERJA --}}
    <div class="doc-kop">
        <table>
            <tr>
                <td class="text-left">
                    <h1 class="company-title">PT. SERAYU AGUNG MANDIRI</h1>
                    <div class="report-title">Laporan Laba Bersih, Bagi Hasil Investor &amp; Posisi Modal Kerja</div>
                    <div class="outlet-meta">{{ $outlet_name ?? 'Pertashop' }} (Kode: {{ $outlet_code ?? '-' }}) | Periode: {{ $period ?? 'Bulan Berjalan' }}</div>
                </td>
                <td class="text-right">
                    <span class="section-code">BAGIAN II / III</span>
                </td>
            </tr>
        </table>
    </div>

    <table class="kpi-strip avoid-break">
        <tr>
            <td style="width: 33%;">
                <div class="kpi-label">A. Total Laba Kotor</div>
                <div class="kpi-val nowrap">Rp {{ number_format($laba_kotor ?? 0, 0, ',', '.') }}</div>
            </td>
            <td style="width: 33%;">
                <div class="kpi-label">B. Total Beban Operasional</div>
                <div class="kpi-val ink-red nowrap">Rp {{ number_format($total_beban ?? 0, 0, ',', '.') }}</div>
            </td>
            <td class="kpi-focal" style="width: 34%;">
                <div class="kpi-label">C. Laba Bersih Usaha (A - B)</div>
                <div class="kpi-val nowrap">Rp {{ number_format($laba_bersih ?? 0, 0, ',', '.') }}</div>
            </td>
        </tr>
    </table>

    @php
        $expenses_list = $expenses ?? [
            ['name' => 'Gaji Operator', 'amount' => $beban_gaji ?? 0],
            ['name' => 'Gaji Admin', 'amount' => $beban_admin ?? 0],
            ['name' => 'Ongkos Bongkar / Biaya Curah', 'amount' => $beban_curah ?? 0],
            ['name' => 'Biaya Transfer Bank & Adm', 'amount' => $beban_transfer ?? 0],
            ['name' => 'Tagihan Listrik / PLN', 'amount' => $beban_listrik ?? 0],
            ['name' => 'Air Bersih / PDAM', 'amount' => $beban_air ?? 0],
            ['name' => 'Cashback Pengecer BBM', 'amount' => $beban_cashback ?? 0],
            ['name' => 'Biaya Internet & CCTV', 'amount' => $beban_internet ?? 0],
            ['name' => 'Fotocopy, ATK & Perlengkapan', 'amount' => $beban_atk ?? 0],
            ['name' => 'Biaya Operasional Lain-lain', 'amount' => $beban_lain ?? 0],
        ];
        $alokasiModalVal = $alokasi_modal ?? (($laba_bersih ?? 0) > 0 ? ($laba_bersih * 0.1) : 0);
        $saldoDibagiVal = $saldo_dibagi ?? (($laba_bersih ?? 0) > 0 ? ($laba_bersih * 0.9) : 0);
    @endphp

    <table class="split-2 avoid-break">
        <tr>
            <td style="width: 56%; padding-right: 8px;">
                <div class="ledger-heading" style="margin-top: 0;">1. Rincian 10 Pos Beban Operasional</div>
                <table class="ledger compact">
                    <thead>
                        <tr>
                            <th style="width: 9%;" class="text-center">No</th>
                            <th style="width: 59%;">Pos Pengeluaran</th>
                            <th style="width: 32%;" class="text-right">Nominal (Rp)</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($expenses_list as $idx => $exp)
                            <tr>
                                <td class="text-center">{{ $idx + 1 }}</td>
                                <td>{{ $exp['name'] }}</td>
                                <td class="text-right nowrap">Rp {{ number_format($exp['amount'] ?? 0, 0, ',', '.') }}</td>
                            </tr>
                        @endforeach
                        <tr class="row-total">
                            <td colspan="2" class="text-right">TOTAL BEBAN (B)</td>
                            <td class="text-right ink-red nowrap">Rp {{ number_format($total_beban ?? 0, 0, ',', '.') }}</td>
                        </tr>
                    </tbody>
                </table>
            </td>
            <td style="width: 44%; padding-left: 8px;">
                <div class="ledger-heading" style="margin-top: 0;">2. Alokasi Laba Bersih</div>
                <table class="ledger compact">
                    <thead>
                        <tr>
                            <th style="width: 60%;">Pos Alokasi</th>
                            <th style="width: 40%;" class="text-right">Nilai (Rp)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td>Laba Bersih Bulan Ini</td>
                            <td class="text-right font-bold nowrap">Rp {{ number_format($laba_bersih ?? 0, 0, ',', '.') }}</td>
                        </tr>
                        <tr>
                            <td>Cadangan Modal Dasar (10%)</td>
                            <td class="text-right font-bold nowrap">Rp {{ number_format($alokasiModalVal, 0, ',', '.') }}</td>
                        </tr>
                        <tr class="row-emphasis">
                            <td>Hak Bagi Hasil Investor (90%)</td>
                            <td class="text-right nowrap">Rp {{ number_format($saldoDibagiVal, 0, ',', '.') }}</td>
                        </tr>
                    </tbody>
                </table>
            </td>
        </tr>
    </table>

    <div class="ledger-heading">3. Daftar Distribusi Pemegang Saham</div>
    <table class="ledger compact avoid-break">
        <thead>
            <tr>
                <th style="width: 6%;" class="text-center">No</th>
                <th style="width: 28%;">Nama Pemegang Saham</th>
                <th style="width: 10%;" class="text-center">Porsi</th>
                <th style="width: 20%;" class="text-right">Hak Bagi Hasil (Rp)</th>
                <th style="width: 22%;">Bank &amp; Rekening</th>
                <th style="width: 14%;" class="text-center">Status</th>
            </tr>
        </thead>
        <tbody>
            @if(isset($investors) && count($investors) > 0)
                @foreach($investors as $i => $inv)
                    <tr>
                        <td class="text-center">{{ $i + 1 }}</td>
                        <td class="font-bold">{{ $inv['name'] }}</td>
                        <td class="text-center nowrap">{{ $inv['percentage'] }}%</td>
                        <td class="text-right font-bold nowrap">Rp {{ number_format($inv['amount'] ?? 0, 0, ',', '.') }}</td>
                        <td class="nowrap">
                            @if(($inv['account_number'] ?? '-') !== '-')
                                {{ $inv['bank'] ?? 'Bank' }} - {{ $inv['account_number'] }}
                            @else
                                {{ $inv['bank'] ?? '-' }} (Rek. belum diisi)
                            @endif
                        </td>
                        <td class="text-center nowrap"><span class="check-box"></span>Transfer</td>
                    </tr>
                @endforeach
            @else
                <tr>
                    <td class="text-center">1</td>
                    <td class="font-bold">PT. Serayu Agung Mandiri (Pengelola)</td>
                    <td class="text-center nowrap">100%</td>
                    <td class="text-right font-bold nowrap">Rp {{ number_format($saldoDibagiVal, 0, ',', '.') }}</td>
                    <td>Rekening Operasional SAM</td>
                    <td class="text-center nowrap"><span class="check-box"></span>Transfer</td>
                </tr>
            @endif
        </tbody>
    </table>

    <table class="split-2 avoid-break">
        <tr>
            <td style="width: 49%; padding-right: 8px;">
                <div class="ledger-heading">4. Posisi Aset Lancar (Likuiditas)</div>
                <table class="ledger compact">
                    <thead>
                        <tr>
                            <th style="width: 62%;">Komponen Aset</th>
                            <th style="width: 38%;" class="text-right">Nilai (Rp)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr><td>1. Sisa DO di Pertamina</td><td class="text-right nowrap">Rp {{ number_format($aset_do ?? 0, 0, ',', '.') }}</td></tr>
                        <tr><td>2. Saldo Kas di Bank</td><td class="text-right nowrap">Rp {{ number_format($aset_bank ?? 0, 0, ',', '.') }}</td></tr>
                        <tr><td>3. Kas Kecil di Outlet</td><td class="text-right nowrap">Rp {{ number_format($aset_kas ?? 0, 0, ',', '.') }}</td></tr>
                        <tr><td>4. Valuasi Fisik Sisa BBM</td><td class="text-right nowrap">Rp {{ number_format($aset_stok ?? 0, 0, ',', '.') }}</td></tr>
                        <tr><td>5. Hasil Jual Belum Setor</td><td class="text-right nowrap">Rp {{ number_format($aset_belum_setor ?? 0, 0, ',', '.') }}</td></tr>
                        <tr><td>6. Piutang Usaha</td><td class="text-right nowrap">Rp {{ number_format($aset_piutang ?? 0, 0, ',', '.') }}</td></tr>
                        <tr class="row-total">
                            <td>Subtotal Aset Lancar</td>
                            <td class="text-right nowrap">Rp {{ number_format($subtotal_aset ?? 0, 0, ',', '.') }}</td>
                        </tr>
                    </tbody>
                </table>
            </td>
            <td style="width: 51%; padding-left: 8px;">
                <div class="ledger-heading">5. Rekonsiliasi Saldo Modal</div>
                <table class="ledger compact">
                    <thead>
                        <tr>
                            <th style="width: 62%;">Penyesuaian Modal</th>
                            <th style="width: 38%;" class="text-right">Nominal (Rp)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr><td>Saldo Awal Modal Bulan Lalu</td><td class="text-right font-bold nowrap">Rp {{ number_format($modal_awal ?? 60000000, 0, ',', '.') }}</td></tr>
                        <tr><td>Bunga Bank Periode Ini (+)</td><td class="text-right nowrap">Rp {{ number_format($bunga_bank ?? 0, 0, ',', '.') }}</td></tr>
                        <tr><td>Pajak &amp; Biaya Bank (-)</td><td class="text-right ink-red nowrap">-Rp {{ number_format(abs($pajak_bank ?? 0), 0, ',', '.') }}</td></tr>
                        <tr><td>Alokasi Penambahan Modal 10% (+)</td><td class="text-right ink-emerald nowrap">+Rp {{ number_format($alokasiModalVal, 0, ',', '.') }}</td></tr>
                        <tr><td>Profit Sharing Didistribusikan (-)</td><td class="text-right ink-red nowrap">-Rp {{ number_format(abs($saldoDibagiVal), 0, ',', '.') }}</td></tr>
                        <tr class="row-emphasis">
                            <td>TOTAL MODAL AKHIR BULAN</td>
                            <td class="text-right nowrap">Rp {{ number_format($modal_akhir ?? 60000000, 0, ',', '.') }}</td>
                        </tr>
                    </tbody>
                </table>
            </td>
        </tr>
    </table>

    <div class="doc-footer">
        PT. Serayu Agung Mandiri | {{ $outlet_name ?? 'Pertashop' }} ({{ $outlet_code ?? '-' }}) | Dicetak {{ date('d/m/Y H:i') }} WIB
    </div>

    <div class="page-break"></div>

    {{-- BAGIAN 3: HISTORI PERTUMBUHAN MODAL DASAR KUMULATIF --}}
    <div class="doc-kop">
        <table>
            <tr>
                <td class="text-left">
                    <h1 class="company-title">PT. SERAYU AGUNG MANDIRI</h1>
                    <div class="report-title">Histori Akumulasi Pertumbuhan Modal Dasar</div>
                    <div class="outlet-meta">{{ $outlet_name ?? 'Pertashop' }} (Kode: {{ $outlet_code ?? '-' }}) | Posisi Periode: {{ $period ?? 'Bulan Berjalan' }}</div>
                </td>
                <td class="text-right">
                    <span class="section-code">BAGIAN III / III</span>
                </td>
            </tr>
        </table>
    </div>

    @php
        $histList = (isset($modal_history) && count($modal_history) > 0) ? $modal_history : [];
        $firstHistModal = !empty($histList) ? floatval($histList[0]['modal_awal'] ?? 60000000) : floatval($modal_awal ?? 60000000);
        $lastHistItem = !empty($histList) ? end($histList) : null;
        $lastHistModal = $lastHistItem ? floatval($lastHistItem['modal_akhir'] ?? $firstHistModal) : floatval($modal_akhir ?? $firstHistModal);
        $totalSumProfit10 = !empty($histList) ? collect($histList)->sum('profit_10') : $alokasiModalVal;
        $growthPct = $firstHistModal > 0 ? (($lastHistModal - $firstHistModal) / $firstHistModal) * 100 : 0;
    @endphp

    <table class="kpi-strip avoid-break">
        <tr>
            <td style="width: 24%;">
                <div class="kpi-label">Modal Awal Dasar</div>
                <div class="kpi-val nowrap">Rp {{ number_format($firstHistModal, 0, ',', '.') }}</div>
            </td>
            <td style="width: 24%;">
                <div class="kpi-label">Akumulasi Laba Ditahan 10%</div>
                <div class="kpi-val ink-emerald nowrap">+Rp {{ number_format($totalSumProfit10, 0, ',', '.') }}</div>
            </td>
            <td style="width: 24%;">
                <div class="kpi-label">Pertumbuhan Bersih</div>
                <div class="kpi-val nowrap">{{ ($growthPct >= 0 ? '+' : '') . number_format($growthPct, 2, ',', '.') }}%</div>
                <div class="kpi-sub">{{ count($histList) > 0 ? count($histList) : 1 }} bulan tercatat</div>
            </td>
            <td class="kpi-focal" style="width: 28%;">
                <div class="kpi-label">Posisi Modal Akhir Terkini</div>
                <div class="kpi-val nowrap">Rp {{ number_format($lastHistModal, 0, ',', '.') }}</div>
            </td>
        </tr>
    </table>

    <table class="ledger compact">
        <thead>
            <tr>
                <th style="width: 6%;" class="text-center">No</th>
                <th style="width: 15%;">Periode</th>
                <th style="width: 18%;" class="text-right">Modal Awal</th>
                <th style="width: 16%;" class="text-right">Penambahan 10%</th>
                <th style="width: 14%;" class="text-right">Pajak/Bank</th>
                <th style="width: 18%;" class="text-right">Modal Akhir</th>
                <th style="width: 13%;" class="text-right">Konversi (L)</th>
            </tr>
        </thead>
        <tbody>
            @if(!empty($histList))
                @php $lastRenderedYear = null; @endphp
                @foreach($histList as $idx => $hist)
                    @php
                        $periodLabel = (string) ($hist['period'] ?? '');
                        preg_match('/(20\d{2})/', $periodLabel, $ym);
                        $rowYear = $ym[1] ?? null;
                    @endphp
                    @if($rowYear && $rowYear !== $lastRenderedYear)
                        @php $lastRenderedYear = $rowYear; @endphp
                        <tr class="year-group">
                            <td colspan="7">Tahun Operasional {{ $rowYear }}</td>
                        </tr>
                    @endif
                    <tr>
                        <td class="text-center">{{ $idx + 1 }}</td>
                        <td>{{ $periodLabel }}</td>
                        <td class="text-right nowrap">Rp {{ number_format($hist['modal_awal'] ?? 0, 0, ',', '.') }}</td>
                        <td class="text-right ink-emerald nowrap">+Rp {{ number_format($hist['profit_10'] ?? 0, 0, ',', '.') }}</td>
                        <td class="text-right ink-red nowrap">-Rp {{ number_format(abs($hist['tax_fee'] ?? 0), 0, ',', '.') }}</td>
                        <td class="text-right font-bold nowrap">Rp {{ number_format($hist['modal_akhir'] ?? 0, 0, ',', '.') }}</td>
                        <td class="text-right nowrap">{{ number_format($hist['liter_equivalent'] ?? 0, 2, ',', '.') }} L</td>
                    </tr>
                @endforeach
            @else
                <tr>
                    <td class="text-center">1</td>
                    <td>{{ $period ?? 'Bulan Berjalan' }}</td>
                    <td class="text-right nowrap">Rp {{ number_format($modal_awal ?? 60000000, 0, ',', '.') }}</td>
                    <td class="text-right ink-emerald nowrap">+Rp {{ number_format($alokasiModalVal, 0, ',', '.') }}</td>
                    <td class="text-right ink-red nowrap">-Rp {{ number_format(abs($pajak_bank ?? 0), 0, ',', '.') }}</td>
                    <td class="text-right font-bold nowrap">Rp {{ number_format($modal_akhir ?? (($modal_awal ?? 60000000) + $alokasiModalVal), 0, ',', '.') }}</td>
                    <td class="text-right nowrap">{{ number_format((($modal_akhir ?? 60000000) / ($hpp ?: 1)), 2, ',', '.') }} L</td>
                </tr>
            @endif
        </tbody>
    </table>

    <div class="doc-footer">
        PT. Serayu Agung Mandiri | {{ $outlet_name ?? 'Pertashop' }} ({{ $outlet_code ?? '-' }}) | Dicetak {{ date('d/m/Y H:i') }} WIB
    </div>

</body>
</html>
