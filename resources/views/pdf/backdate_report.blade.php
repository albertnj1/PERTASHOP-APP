@php
    $meta = $summary['meta'] ?? [];
    $s = $summary['summary'] ?? [];
    $segments = $summary['segments'] ?? [];
    $dailyRows = $summary['daily_rows'] ?? [];
    $dailyDoPurchases = $summary['daily_do_purchases'] ?? [];
    $doPurchases = $summary['do_purchases'] ?? [];
    $pembelianDoLiter = floatval($s['total_pembelian_do_liter'] ?? array_sum(array_column($dailyRows, 'pembelian_do_liter')));
    $fieldAudit = $summary['field_audit'] ?? [];
    $rincianBiaya = $s['pengeluaran_harian_rincian'] ?? [];
    $profitSharing = $summary['profit_sharing'] ?? null;
    $modalKerja = $summary['modal_kerja'] ?? null;

    $outletName = $shop->nama ?? 'Pertashop';
    $outletCode = $shop->kode ?? '-';
    $outletCompany = $shop->company_name ?? 'PT Serayu Agung Mandiri';
    $periodLabel = $period ?? ($summary['period'] ?? '-');
    try {
        if ($periodLabel !== 'Multi-Periode' && preg_match('/^\d{4}-\d{2}$/', $periodLabel)) {
            $periodLabel = \Carbon\Carbon::parse($periodLabel . '-01')->translatedFormat('F Y');
        }
    } catch (\Throwable) {
    }

    $omsetRp = floatval($s['total_omset_rp'] ?? 0);
    $labaKotorRp = floatval($s['total_laba_kotor_rp'] ?? 0);
    $totalBiayaRp = floatval($s['total_biaya_operasional_rp'] ?? 0);
    $labaOpsRp = floatval($s['laba_operasional_bersih_rp'] ?? 0);
    $lgLiter = floatval($s['total_losses_gain_liter'] ?? 0);
    $lgRp = floatval($s['total_losses_gain_rp'] ?? 0);
    $selisihVol = floatval($s['selisih_liter_hitung_vs_excel'] ?? 0);

    $pctLabaKotor = $omsetRp > 0 ? max(0, min(100, round(($labaKotorRp / $omsetRp) * 100, 1))) : 0;
    $pctBiayaDariKotor = $labaKotorRp > 0 ? max(0, min(100, round(($totalBiayaRp / $labaKotorRp) * 100, 1))) : ($totalBiayaRp > 0 ? 100 : 0);
    $pctBersihDariKotor = $labaKotorRp > 0 ? max(0, round(100 - $pctBiayaDariKotor, 1)) : 0;

    $expenseRows = [
        ['label' => 'Gaji Operator', 'val' => floatval($s['gaji_operator_terdeteksi_rp'] ?? 0)],
        ['label' => 'Gaji Admin', 'val' => floatval($s['gaji_admin_terdeteksi_rp'] ?? 0)],
        ['label' => 'Biaya Curah', 'val' => floatval($rincianBiaya['ongkos_bongkar'] ?? 0)],
        ['label' => 'Listrik', 'val' => floatval($rincianBiaya['listrik'] ?? 0)],
        ['label' => 'PDAM / Air Bersih', 'val' => floatval($rincianBiaya['air'] ?? 0)],
        ['label' => 'Internet', 'val' => floatval($rincianBiaya['internet'] ?? 0)],
        ['label' => 'Fotocopy & ATK', 'val' => floatval($rincianBiaya['atk'] ?? 0)],
        ['label' => 'Cashback', 'val' => floatval($rincianBiaya['cashback'] ?? 0) + floatval($rincianBiaya['discount'] ?? 0)],
        ['label' => 'Biaya Transfer', 'val' => floatval($rincianBiaya['biaya_tf'] ?? 0)],
        ['label' => 'Asuransi', 'val' => floatval($rincianBiaya['asuransi'] ?? 0)],
        ['label' => 'Lain2', 'val' => floatval($rincianBiaya['lain_lain'] ?? 0)],
    ];
    $maxExpense = max(1, max(array_column($expenseRows, 'val')));
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Backdate Mandiri - {{ $outletName }}</title>
    <style>
        @page {
            margin: 9mm 10mm;
            size: A4 portrait;
        }
        * {
            box-sizing: border-box;
            font-family: 'DejaVu Sans', Helvetica, Arial, sans-serif;
        }
        body {
            font-size: 7.4pt;
            color: #0f172a;
            line-height: 1.32;
            margin: 0;
            padding: 0;
            font-variant-numeric: tabular-nums;
        }
        .page-break { page-break-after: always; }
        .avoid-break { page-break-inside: avoid; }
        .nowrap { white-space: nowrap; }
        .text-left { text-align: left; }
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .font-bold { font-weight: 700; }
        .ink-muted { color: #334155; }
        .ink-red { color: #b91c1c; }
        .ink-green { color: #047857; }
        .ink-amber { color: #b45309; }

        .masthead {
            background: #14261b;
            color: #ffffff;
            padding: 9px 12px;
            margin-bottom: 8px;
            border-bottom: 3px solid #047857;
        }
        .masthead table { width: 100%; border-collapse: collapse; }
        .masthead-kicker {
            font-size: 6.8pt;
            font-weight: 700;
            color: #a7f3d0;
            letter-spacing: 0.6px;
            text-transform: uppercase;
        }
        .masthead-title {
            font-size: 12.5pt;
            font-weight: 700;
            color: #ffffff;
            margin: 2px 0;
        }
        .masthead-meta {
            font-size: 7.2pt;
            color: #e2e8f0;
        }
        .masthead-badge {
            display: inline-block;
            background: #047857;
            color: #ffffff;
            font-size: 6.8pt;
            font-weight: 700;
            padding: 3px 8px;
            border: 1px solid #34d399;
        }
        .masthead-sub {
            font-size: 7pt;
            color: #cbd5e1;
            margin-top: 4px;
        }

        .hero-band {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 8px;
        }
        .hero-band > tbody > tr > td {
            vertical-align: top;
            padding: 0;
        }
        .hero-spotlight {
            background: #f4f6f3;
            border: 1px solid #cbd5e1;
            border-top: 3px solid #047857;
            padding: 8px 10px;
        }
        .hero-label {
            font-size: 6.8pt;
            font-weight: 700;
            color: #334155;
            text-transform: uppercase;
        }
        .hero-number {
            font-size: 15pt;
            font-weight: 700;
            margin: 2px 0 4px;
        }
        .ratio-bar {
            width: 100%;
            height: 6px;
            background: #e2e8f0;
            margin: 4px 0;
            border-collapse: collapse;
        }
        .ratio-bar td { padding: 0; height: 6px; }
        .ratio-caption {
            font-size: 6.5pt;
            color: #334155;
        }

        .telemetry-grid {
            width: 100%;
            border-collapse: collapse;
        }
        .telemetry-grid td {
            width: 50%;
            border: 1px solid #cbd5e1;
            background: #ffffff;
            padding: 6px 8px;
            vertical-align: top;
        }
        .tel-val {
            font-size: 10.5pt;
            font-weight: 700;
            color: #0f172a;
            margin: 1px 0 2px;
        }
        .tel-sub {
            font-size: 6.6pt;
            color: #334155;
            line-height: 1.35;
        }

        .section-bar {
            margin: 7px 0 4px;
            border-bottom: 1.5px solid #14261b;
            padding-bottom: 2px;
        }
        .section-bar table { width: 100%; border-collapse: collapse; }
        .section-title {
            font-size: 8pt;
            font-weight: 700;
            color: #14261b;
            text-transform: uppercase;
        }
        .section-note {
            font-size: 6.6pt;
            color: #475569;
            text-align: right;
        }

        table.ledger {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 6px;
        }
        table.ledger th,
        table.ledger td {
            border: 1px solid #cbd5e1;
            padding: 3px 5px;
            vertical-align: middle;
        }
        table.ledger thead th {
            background: #14261b;
            color: #ffffff;
            font-size: 6.7pt;
            font-weight: 700;
        }
        table.ledger tbody tr.zebra {
            background: #f8faf8;
        }
        table.ledger tbody tr.row-delivery {
            background: #ecfdf5;
        }
        table.ledger tbody tr.row-alert {
            background: #fef2f2;
        }
        table.ledger td { font-size: 6.9pt; }
        tr.row-total td {
            background: #e2e8f0;
            color: #0f172a;
            font-weight: 700;
            border-top: 1.5px solid #14261b;
        }

        .pill-ok {
            display: inline-block;
            background: #dcfce7;
            color: #15803d;
            padding: 1px 4px;
            font-size: 6pt;
            font-weight: 700;
        }
        .pill-warn {
            display: inline-block;
            background: #fef3c7;
            color: #b45309;
            padding: 1px 4px;
            font-size: 6pt;
            font-weight: 700;
        }
        .exp-bar-track {
            width: 48px;
            height: 5px;
            background: #e2e8f0;
            display: inline-block;
            vertical-align: middle;
            margin-right: 4px;
        }
        .exp-bar-fill {
            height: 5px;
            background: #047857;
        }

        table.split-2 { width: 100%; border-collapse: collapse; }
        table.split-2 > tbody > tr > td { vertical-align: top; padding: 0; }

        .daily-table th,
        .daily-table td {
            padding: 2px 2.3px !important;
            font-size: 5.8pt !important;
        }
        .daily-table thead th { font-size: 5.9pt !important; }

        .doc-footer {
            margin-top: 6px;
            padding-top: 4px;
            border-top: 1px solid #cbd5e1;
            font-size: 6.6pt;
            color: #475569;
        }
    </style>
</head>
<body>
    <div class="masthead">
        <table>
            <tr>
                <td class="text-left">
                    <div class="masthead-kicker">{{ $outletCompany }} | Audit Arsip Backdate</div>
                    <div class="masthead-title">{{ $outletName }} ({{ $outletCode }})</div>
                    <div class="masthead-meta">
                        Periode: <strong>{{ $periodLabel }}</strong> | Sumber Sheet: <strong>{{ $meta['daily_sheet_name'] ?? '-' }}</strong> | Berkas: {{ $meta['source_filename'] ?? ($backdateExcelFile->original_filename ?? '-') }}
                    </div>
                </td>
                <td class="text-right" style="vertical-align: top;">
                    <span class="masthead-badge">PERHITUNGAN MANDIRI</span>
                    <div class="masthead-sub">{{ $s['total_hari_aktif'] ?? 0 }} Hari Aktif / {{ $s['total_shift'] ?? 0 }} Shift</div>
                </td>
            </tr>
        </table>
    </div>

    <table class="hero-band">
        <tr>
            <td style="width: 41%; padding-right: 6px;">
                <div class="hero-spotlight">
                    <div class="hero-label">Laba Operasional Bersih (Sistem)</div>
                    <div class="hero-number {{ $labaOpsRp < 0 ? 'ink-red' : 'ink-green' }}">
                        Rp {{ number_format($labaOpsRp, 0, ',', '.') }}
                    </div>
                    <table class="ratio-bar">
                        <tr>
                            <td style="width: {{ max(1, $pctBersihDariKotor) }}%; background: #047857;"></td>
                            <td style="width: {{ max(0, $pctBiayaDariKotor) }}%; background: #b45309;"></td>
                        </tr>
                    </table>
                    <div class="ratio-caption">
                        Porsi dari Laba Kotor (Rp {{ number_format($labaKotorRp, 0, ',', '.') }}): <strong>{{ $pctBersihDariKotor }}% Bersih</strong> | <strong>{{ $pctBiayaDariKotor }}% Biaya</strong> (Rp {{ number_format($totalBiayaRp, 0, ',', '.') }})
                    </div>
                    <div class="ratio-caption" style="margin-top: 4px; padding-top: 4px; border-top: 1px solid #cbd5e1;">
                        Omset Penjualan: <strong>Rp {{ number_format($omsetRp, 0, ',', '.') }}</strong> (Margin Kotor: {{ $pctLabaKotor }}%)
                    </div>
                </div>
            </td>
            <td style="width: 59%;">
                <table class="telemetry-grid">
                    <tr>
                        <td>
                            <div class="hero-label">Penjualan Bersih (Nozzle)</div>
                            <div class="tel-val">{{ number_format($s['total_liter_terjual'] ?? 0, 2, ',', '.') }} L</div>
                            <div class="tel-sub">
                                Keluar Meter: {{ number_format($s['total_keluar_nozzle_liter'] ?? 0, 2, ',', '.') }} L<br>
                                Test Pump: {{ number_format($s['total_test_pump_liter'] ?? 0, 2, ',', '.') }} L | Rata2: {{ number_format($s['rata_rata_harian_liter'] ?? 0, 1, ',', '.') }} L/hr
                            </div>
                        </td>
                        <td>
                            <div class="hero-label">Mutasi BBM &amp; Losses/Gain</div>
                            <div class="tel-val {{ $lgLiter < 0 ? 'ink-red' : 'ink-green' }}">{{ ($lgLiter > 0 ? '+' : '') . number_format($lgLiter, 2, ',', '.') }} L</div>
                            <div class="tel-sub">
                                @if($pembelianDoLiter > 0)
                                    Beli DO: <strong>{{ number_format($pembelianDoLiter, 0, ',', '.') }} L</strong> |
                                @endif
                                Masuk: <strong>{{ number_format($s['total_bbm_datang_liter'] ?? 0, 0, ',', '.') }} L</strong> ({{ number_format($s['total_bbm_datang_kl'] ?? 0, 2, ',', '.') }} KL)<br>
                                Valuasi: <strong>{{ ($lgRp < 0 ? '-Rp ' : '+Rp ') . number_format(abs($lgRp), 0, ',', '.') }}</strong> ({{ number_format($s['total_losses_gain_persen'] ?? 0, 2, ',', '.') }}%)
                            </div>
                        </td>
                    </tr>
                    <tr>
                        <td>
                            <div class="hero-label">Posisi Stok Tangki</div>
                            <div class="tel-val">{{ number_format(($s['stok_akhir_aktual_liter'] ?? 0) > 0 ? $s['stok_akhir_aktual_liter'] : ($s['stok_akhir_teoritis_liter'] ?? 0), 2, ',', '.') }} L</div>
                            <div class="tel-sub">
                                Stok Awal: {{ number_format($s['stok_awal_liter'] ?? 0, 2, ',', '.') }} L<br>
                                Teoritis Akhir: {{ number_format($s['stok_akhir_teoritis_liter'] ?? 0, 2, ',', '.') }} L | Stik: {{ number_format($s['stik_akhir_cm'] ?? 0, 1, ',', '.') }} cm
                            </div>
                        </td>
                        <td>
                            <div class="hero-label">Audit vs Excel &amp; Setoran</div>
                            <div class="tel-val {{ abs($selisihVol) > 0.5 ? 'ink-amber' : 'ink-green' }}">{{ ($selisihVol > 0 ? '+' : '') . number_format($selisihVol, 2, ',', '.') }} L</div>
                            <div class="tel-sub">
                                Tercatat Excel: {{ number_format($s['total_liter_excel'] ?? 0, 2, ',', '.') }} L<br>
                                Setoran Masuk: <strong>Rp {{ number_format($s['total_disetorkan_rp'] ?? 0, 0, ',', '.') }}</strong>
                            </div>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    @if($profitSharing || $modalKerja)
    <table class="split-2 avoid-break" style="margin-top: 6px;">
        <tr>
            <td style="width: 50%; padding-right: 7px;">
                @if($profitSharing)
                    <div class="section-bar">
                        <table><tr><td class="section-title">4. Pembagian Laba Bersih (Profit Sharing)</td><td class="section-note">Alokasi {{ number_format($profitSharing['alokasi_modal_persen'] ?? 10, 1, ',', '.') }}%</td></tr></table>
                    </div>
                    <table class="ledger">
                        <tbody>
                            <tr>
                                <td>Laba Bersih / Alokasi Modal</td>
                                <td class="text-right nowrap">Rp {{ number_format($profitSharing['laba_bersih_rp'] ?? 0, 0, ',', '.') }} / -Rp {{ number_format($profitSharing['alokasi_modal_rp'] ?? 0, 0, ',', '.') }}</td>
                            </tr>
                            <tr class="row-total">
                                <td>Saldo Laba Dibagi</td>
                                <td class="text-right ink-green nowrap">Rp {{ number_format($profitSharing['saldo_laba_dibagi_rp'] ?? 0, 0, ',', '.') }}</td>
                            </tr>
                            @foreach($profitSharing['investors'] ?? [] as $invIdx => $inv)
                                <tr class="{{ $invIdx % 2 === 1 ? 'zebra' : '' }}">
                                    <td>{{ $inv['nama'] ?? '-' }} ({{ number_format($inv['persentase'] ?? 0, 2, ',', '.') }}%)</td>
                                    <td class="text-right font-bold nowrap">Rp {{ number_format($inv['nominal_rp'] ?? 0, 0, ',', '.') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </td>
            <td style="width: 50%; padding-left: 7px;">
                @if($modalKerja)
                    <div class="section-bar">
                        <table><tr><td class="section-title">5. Posisi Modal Kerja &amp; Sisa DO</td><td class="section-note">Sisa DO {{ number_format($modalKerja['sisa_do_maos_kl'] ?? 0, 2, ',', '.') }} KL</td></tr></table>
                    </div>
                    <table class="ledger">
                        <tbody>
                            <tr>
                                <td>Saldo Awal Modal Kerja</td>
                                <td class="text-right nowrap">Rp {{ number_format($modalKerja['saldo_awal_modal_rp'] ?? 0, 0, ',', '.') }}</td>
                            </tr>
                            <tr class="zebra">
                                <td>Alokasi Modal / Bunga / Pajak Bank</td>
                                <td class="text-right nowrap">+{{ number_format($modalKerja['alokasi_modal_rp'] ?? 0, 0, ',', '.') }} / +{{ number_format($modalKerja['bunga_bank_rp'] ?? 0, 0, ',', '.') }} / -{{ number_format($modalKerja['pajak_bank_rp'] ?? 0, 0, ',', '.') }}</td>
                            </tr>
                            <tr class="row-total">
                                <td>Saldo Akhir Modal Kerja</td>
                                <td class="text-right nowrap">Rp {{ number_format($modalKerja['saldo_akhir_modal_rp'] ?? 0, 0, ',', '.') }}</td>
                            </tr>
                            <tr>
                                <td>Sisa Stok Akhir / Sisa DO Maos</td>
                                <td class="text-right nowrap">Rp {{ number_format($modalKerja['sisa_stok_akhir_rp'] ?? 0, 0, ',', '.') }} / Rp {{ number_format($modalKerja['sisa_do_maos_rp'] ?? 0, 0, ',', '.') }}</td>
                            </tr>
                            <tr class="zebra">
                                <td>Konversi Modal ke Liter</td>
                                <td class="text-right font-bold nowrap">{{ number_format($modalKerja['konversi_modal_liter'] ?? 0, 2, ',', '.') }} L</td>
                            </tr>
                        </tbody>
                    </table>
                @endif
            </td>
        </tr>
    </table>
    @endif

    <div class="section-bar">
        <table>
            <tr>
                <td class="section-title">1. Rekap Per Segmen Harga (Terdeteksi Otomatis Dari Data Harian)</td>
                <td class="section-note">{{ count($segments) }} segmen harga</td>
            </tr>
        </table>
    </div>
    <table class="ledger avoid-break">
        <thead>
            <tr>
                <th class="text-left">Segmen &amp; Periode</th>
                <th class="text-right">Harga Beli</th>
                <th class="text-right">Harga Jual</th>
                <th class="text-right">Margin/L</th>
                <th class="text-right">BBM Masuk</th>
                <th class="text-right">Terjual (L)</th>
                <th class="text-right">Omset (Rp)</th>
                <th class="text-right">L/G (L)</th>
                <th class="text-right">Laba Kotor (Rp)</th>
            </tr>
        </thead>
        <tbody>
            @forelse($segments as $segIdx => $seg)
                <tr class="{{ $segIdx % 2 === 1 ? 'zebra' : '' }}">
                    <td class="nowrap"><strong>#{{ $seg['segmen_index'] }}</strong> {{ \Carbon\Carbon::parse($seg['start_date'])->format('d/m') }}-{{ \Carbon\Carbon::parse($seg['end_date'])->format('d/m') }} ({{ $seg['days_count'] }}h)</td>
                    <td class="text-right nowrap">Rp {{ number_format($seg['harga_beli'], 2, ',', '.') }}</td>
                    <td class="text-right nowrap">Rp {{ number_format($seg['harga_jual'], 0, ',', '.') }}</td>
                    <td class="text-right nowrap ink-green">Rp {{ number_format($seg['margin_per_liter'] ?? ($seg['harga_jual'] - $seg['harga_beli']), 0, ',', '.') }}</td>
                    <td class="text-right nowrap">{{ number_format($seg['bbm_datang_liter'], 0, ',', '.') }}</td>
                    <td class="text-right font-bold nowrap">{{ number_format($seg['penjualan_liter'], 2, ',', '.') }}</td>
                    <td class="text-right nowrap">Rp {{ number_format($seg['penjualan_rp'], 0, ',', '.') }}</td>
                    <td class="text-right nowrap {{ $seg['losses_gain_liter'] < 0 ? 'ink-red' : 'ink-green' }}">{{ ($seg['losses_gain_liter'] > 0 ? '+' : '') . number_format($seg['losses_gain_liter'], 2, ',', '.') }}</td>
                    <td class="text-right font-bold nowrap">
                        Rp {{ number_format($seg['laba_kotor_rp'], 0, ',', '.') }}
                        @if(($seg['revaluasi_stok_rp'] ?? 0) != 0)
                            <span class="pill-warn" title="Selisih valuasi stok awal akibat perubahan HPP">Rev {{ number_format($seg['revaluasi_stok_rp'] / 1000, 0, ',', '.') }}rb</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="9" class="text-center ink-muted">Tidak ada segmen harga.</td></tr>
            @endforelse
            <tr class="row-total">
                <td colspan="4">TOTAL PERIODE</td>
                <td class="text-right nowrap">{{ number_format($s['total_bbm_datang_liter'] ?? 0, 0, ',', '.') }}</td>
                <td class="text-right nowrap">{{ number_format($s['total_liter_terjual'] ?? 0, 2, ',', '.') }}</td>
                <td class="text-right nowrap">Rp {{ number_format($omsetRp, 0, ',', '.') }}</td>
                <td class="text-right nowrap {{ $lgLiter < 0 ? 'ink-red' : 'ink-green' }}">{{ ($lgLiter > 0 ? '+' : '') . number_format($lgLiter, 2, ',', '.') }}</td>
                <td class="text-right nowrap">Rp {{ number_format($labaKotorRp, 0, ',', '.') }}</td>
            </tr>
        </tbody>
    </table>

    <table class="split-2 avoid-break">
        <tr>
            <td style="width: 47%; padding-right: 7px;">
                <div class="section-bar">
                    <table><tr><td class="section-title">2. Komposisi Biaya &amp; Pembelian DO</td></tr></table>
                </div>
                <table class="ledger">
                    <thead>
                        <tr>
                            <th>Pos Biaya</th>
                            <th style="width: 56px;">Porsi</th>
                            <th class="text-right">Nominal</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($expenseRows as $exIdx => $exp)
                            @php $barPct = $exp['val'] > 0 ? max(4, round(($exp['val'] / $maxExpense) * 44)) : 0; @endphp
                            <tr class="{{ $exIdx % 2 === 1 ? 'zebra' : '' }}">
                                <td>{{ $exp['label'] }}</td>
                                <td>
                                    @if($barPct > 0)
                                        <span class="exp-bar-track"><span class="exp-bar-fill" style="display: block; width: {{ $barPct }}px;"></span></span>
                                    @else
                                        <span class="ink-muted">-</span>
                                    @endif
                                </td>
                                <td class="text-right nowrap">Rp {{ number_format($exp['val'], 0, ',', '.') }}</td>
                            </tr>
                        @endforeach
                        <tr class="row-total">
                            <td colspan="2">Total Biaya Operasional</td>
                            <td class="text-right ink-red nowrap">Rp {{ number_format($totalBiayaRp, 0, ',', '.') }}</td>
                        </tr>
                    </tbody>
                </table>

                @if(!empty($dailyDoPurchases) || !empty($doPurchases))
                    <table class="ledger">
                        <thead>
                            <tr><th>Pembelian BBM / DO ({{ number_format($s['total_do_pembelian_kl'] ?? 0, 2, ',', '.') }} KL)</th><th class="text-right">KL</th><th class="text-right">Info</th></tr>
                        </thead>
                        <tbody>
                            @if($pembelianDoLiter > 0)
                                <tr class="zebra">
                                    <td>Order Kolom Harian ({{ count($dailyDoPurchases) }}x order)</td>
                                    <td class="text-right nowrap font-bold">{{ number_format($pembelianDoLiter / 1000, 2, ',', '.') }} KL</td>
                                    <td class="text-right nowrap">{{ number_format($pembelianDoLiter, 0, ',', '.') }} L</td>
                                </tr>
                            @endif
                            @foreach($doPurchases as $do)
                                @php $outOfPeriod = isset($do['in_period']) && $do['in_period'] === false; @endphp
                                <tr>
                                    <td>
                                        {{ $do['tanggal_raw'] ?: '-' }}
                                        @if($outOfPeriod)
                                            <span class="pill-warn">Luar periode</span>
                                        @endif
                                    </td>
                                    <td class="text-right nowrap font-bold">{{ number_format($do['jumlah_kl'], 2, ',', '.') }} KL</td>
                                    <td class="text-right nowrap">Rp {{ number_format($do['harga_beli_per_liter'], 2, ',', '.') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </td>
            <td style="width: 53%; padding-left: 7px;">
                <div class="section-bar">
                    <table><tr><td class="section-title">3. Audit Sumber Input Mentah Excel</td></tr></table>
                </div>
                <table class="ledger">
                    <thead>
                        <tr>
                            <th style="width: 36%;">Field Input</th>
                            <th style="width: 14%;" class="text-center">Status</th>
                            <th style="width: 50%;">Sumber / Keterangan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($fieldAudit as $faIdx => $fa)
                            <tr class="{{ $faIdx % 2 === 1 ? 'zebra' : '' }}">
                                <td class="font-bold">{{ $fa['field'] }}</td>
                                <td class="text-center">
                                    @if(!empty($fa['found']))
                                        <span class="pill-ok">ADA</span>
                                    @else
                                        <span class="pill-warn">KOSONG</span>
                                    @endif
                                </td>
                                <td class="ink-muted">{{ $fa['note'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </td>
        </tr>
    </table>

    @if($profitSharing || $modalKerja)
    <table class="split-2 avoid-break" style="margin-top: 6px;">
        <tr>
            <td style="width: 50%; padding-right: 7px;">
                @if($profitSharing)
                    <div class="section-bar">
                        <table><tr><td class="section-title">4. Pembagian Laba Bersih (Profit Sharing)</td><td class="section-note">Alokasi {{ number_format($profitSharing['alokasi_modal_persen'] ?? 10, 1, ',', '.') }}%</td></tr></table>
                    </div>
                    <table class="ledger">
                        <tbody>
                            <tr>
                                <td>Laba Bersih / Alokasi Modal</td>
                                <td class="text-right nowrap">Rp {{ number_format($profitSharing['laba_bersih_rp'] ?? 0, 0, ',', '.') }} / -Rp {{ number_format($profitSharing['alokasi_modal_rp'] ?? 0, 0, ',', '.') }}</td>
                            </tr>
                            <tr class="row-total">
                                <td>Saldo Laba Dibagi</td>
                                <td class="text-right ink-green nowrap">Rp {{ number_format($profitSharing['saldo_laba_dibagi_rp'] ?? 0, 0, ',', '.') }}</td>
                            </tr>
                            @foreach($profitSharing['investors'] ?? [] as $invIdx => $inv)
                                <tr class="{{ $invIdx % 2 === 1 ? 'zebra' : '' }}">
                                    <td>{{ $inv['nama'] ?? '-' }} ({{ number_format($inv['persentase'] ?? 0, 2, ',', '.') }}%)</td>
                                    <td class="text-right font-bold nowrap">Rp {{ number_format($inv['nominal_rp'] ?? 0, 0, ',', '.') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </td>
            <td style="width: 50%; padding-left: 7px;">
                @if($modalKerja)
                    <div class="section-bar">
                        <table><tr><td class="section-title">5. Posisi Modal Kerja &amp; Sisa DO</td><td class="section-note">Sisa DO {{ number_format($modalKerja['sisa_do_maos_kl'] ?? 0, 2, ',', '.') }} KL</td></tr></table>
                    </div>
                    <table class="ledger">
                        <tbody>
                            <tr>
                                <td>Saldo Awal Modal Kerja</td>
                                <td class="text-right nowrap">Rp {{ number_format($modalKerja['saldo_awal_modal_rp'] ?? 0, 0, ',', '.') }}</td>
                            </tr>
                            <tr class="zebra">
                                <td>Alokasi Modal / Bunga / Pajak Bank</td>
                                <td class="text-right nowrap">+{{ number_format($modalKerja['alokasi_modal_rp'] ?? 0, 0, ',', '.') }} / +{{ number_format($modalKerja['bunga_bank_rp'] ?? 0, 0, ',', '.') }} / -{{ number_format($modalKerja['pajak_bank_rp'] ?? 0, 0, ',', '.') }}</td>
                            </tr>
                            <tr class="row-total">
                                <td>Saldo Akhir Modal Kerja</td>
                                <td class="text-right nowrap">Rp {{ number_format($modalKerja['saldo_akhir_modal_rp'] ?? 0, 0, ',', '.') }}</td>
                            </tr>
                            <tr>
                                <td>Sisa Stok Akhir / Sisa DO Maos</td>
                                <td class="text-right nowrap">Rp {{ number_format($modalKerja['sisa_stok_akhir_rp'] ?? 0, 0, ',', '.') }} / Rp {{ number_format($modalKerja['sisa_do_maos_rp'] ?? 0, 0, ',', '.') }}</td>
                            </tr>
                            <tr class="zebra">
                                <td>Konversi Modal ke Liter</td>
                                <td class="text-right font-bold nowrap">{{ number_format($modalKerja['konversi_modal_liter'] ?? 0, 2, ',', '.') }} L</td>
                            </tr>
                        </tbody>
                    </table>
                @endif
            </td>
        </tr>
    </table>
    @endif

    <div class="doc-footer">
        {{ $outletCompany }} | {{ $outletName }} ({{ $outletCode }}) | Dicetak {{ date('d/m/Y H:i') }} WIB | Halaman 1
    </div>

    <div class="page-break"></div>

    <div class="masthead" style="padding: 7px 10px; margin-bottom: 6px;">
        <table>
            <tr>
                <td class="text-left">
                    <div class="masthead-kicker">{{ $outletName }} ({{ $outletCode }}) | {{ $periodLabel }}</div>
                    <div class="masthead-title" style="font-size: 10.5pt;">Rincian Audit Operasional Harian (Input Mentah &amp; Hitung Sistem)</div>
                </td>
                <td class="text-right">
                    <span class="masthead-badge">TABEL HARIAN</span>
                </td>
            </tr>
        </table>
    </div>

    <div class="ratio-caption" style="margin-bottom: 4px;">
        Penanda baris: baris hijau menandakan hari penerimaan BBM/DO masuk tangki; baris merah menandakan susut (Losses) melebihi 10 liter.
    </div>

    <table class="ledger daily-table">
        <thead>
            <tr>
                <th>Tgl</th>
                <th>Operator</th>
                <th class="text-right">Tot Awal</th>
                <th class="text-right">Tot Akhir</th>
                <th class="text-right">TP</th>
                <th class="text-right">Jual (L)</th>
                <th class="text-right">HJ (Rp)</th>
                <th class="text-right">Omset (Rp)</th>
                <th class="text-right">Beli (L)</th>
                <th class="text-right">Masuk (L)</th>
                <th class="text-right">Stok Akt</th>
                <th class="text-right">Stok Teo</th>
                <th class="text-right">L/G (L)</th>
                <th class="text-right">Biaya (Rp)</th>
                <th class="text-right">Setoran (Rp)</th>
            </tr>
        </thead>
        <tbody>
            @foreach($dailyRows as $rIdx => $row)
                @php
                    $rowClass = $row['bbm_datang_liter'] > 0
                        ? 'row-delivery'
                        : (($row['has_stok_aktual'] && $row['losses_gain_liter'] <= -10)
                            ? 'row-alert'
                            : ($rIdx % 2 === 1 ? 'zebra' : ''));
                @endphp
                <tr class="{{ $rowClass }}">
                    <td class="nowrap font-bold">{{ \Carbon\Carbon::parse($row['tanggal'])->format('d/m') }}</td>
                    <td>{{ \Illuminate\Support\Str::limit($row['operator'], 12) }}</td>
                    <td class="text-right nowrap">{{ number_format($row['totalisator_awal'], 1, ',', '.') }}</td>
                    <td class="text-right nowrap">{{ number_format($row['totalisator_akhir'], 1, ',', '.') }}</td>
                    <td class="text-right nowrap">{{ number_format($row['test_pump_liter'], 1, ',', '.') }}</td>
                    <td class="text-right font-bold nowrap">{{ number_format($row['penjualan_liter'], 2, ',', '.') }}</td>
                    <td class="text-right nowrap">{{ number_format($row['harga_jual'], 0, ',', '.') }}</td>
                    <td class="text-right nowrap">{{ number_format($row['penjualan_rp'], 0, ',', '.') }}</td>
                    <td class="text-right nowrap font-bold ink-amber">{{ ($row['pembelian_do_liter'] ?? 0) > 0 ? number_format($row['pembelian_do_liter'], 0, ',', '.') : '-' }}</td>
                    <td class="text-right nowrap font-bold ink-green">{{ $row['bbm_datang_liter'] > 0 ? number_format($row['bbm_datang_liter'], 0, ',', '.') : '-' }}</td>
                    <td class="text-right nowrap">{{ $row['has_stok_aktual'] ? number_format($row['stok_akhir_aktual_liter'], 1, ',', '.') : '-' }}</td>
                    <td class="text-right nowrap">{{ number_format($row['stok_akhir_teoritis_liter'], 1, ',', '.') }}</td>
                    <td class="text-right nowrap font-bold {{ $row['losses_gain_liter'] < 0 ? 'ink-red' : 'ink-green' }}">
                        {{ $row['has_stok_aktual'] ? (($row['losses_gain_liter'] > 0 ? '+' : '') . number_format($row['losses_gain_liter'], 2, ',', '.')) : '-' }}
                    </td>
                    <td class="text-right nowrap">{{ $row['pengeluaran_rp'] > 0 ? number_format($row['pengeluaran_rp'], 0, ',', '.') : '-' }}</td>
                    <td class="text-right nowrap">{{ number_format($row['total_setoran_rp'], 0, ',', '.') }}</td>
                </tr>
            @endforeach
            <tr class="row-total">
                <td colspan="4">TOTAL ({{ $s['total_hari_aktif'] ?? 0 }} HARI)</td>
                <td class="text-right nowrap">{{ number_format($s['total_test_pump_liter'] ?? 0, 1, ',', '.') }}</td>
                <td class="text-right nowrap">{{ number_format($s['total_liter_terjual'] ?? 0, 2, ',', '.') }}</td>
                <td></td>
                <td class="text-right nowrap">{{ number_format($omsetRp, 0, ',', '.') }}</td>
                <td class="text-right nowrap ink-amber">{{ number_format($pembelianDoLiter, 0, ',', '.') }}</td>
                <td class="text-right nowrap">{{ number_format($s['total_bbm_datang_liter'] ?? 0, 0, ',', '.') }}</td>
                <td class="text-right nowrap">{{ number_format($s['stok_akhir_aktual_liter'] ?? 0, 1, ',', '.') }}</td>
                <td class="text-right nowrap">{{ number_format($s['stok_akhir_teoritis_liter'] ?? 0, 1, ',', '.') }}</td>
                <td class="text-right nowrap {{ $lgLiter < 0 ? 'ink-red' : 'ink-green' }}">{{ ($lgLiter > 0 ? '+' : '') . number_format($lgLiter, 2, ',', '.') }}</td>
                <td class="text-right nowrap">{{ number_format($s['total_pengeluaran_harian_rp'] ?? 0, 0, ',', '.') }}</td>
                <td class="text-right nowrap">{{ number_format($s['total_disetorkan_rp'] ?? 0, 0, ',', '.') }}</td>
            </tr>
        </tbody>
    </table>

    <div class="doc-footer">
        {{ $outletCompany }} | {{ $outletName }} ({{ $outletCode }}) | Dicetak {{ date('d/m/Y H:i') }} WIB | Halaman 2
    </div>
</body>
</html>
