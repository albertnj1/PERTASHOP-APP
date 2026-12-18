@php
    $meta = $summary['meta'] ?? [];
    $s = $summary['summary'] ?? [];
    $segments = $summary['segments'] ?? [];
    $dailyRows = $summary['daily_rows'] ?? [];
    $doPurchases = $summary['do_purchases'] ?? [];
    $fieldAudit = $summary['field_audit'] ?? [];
    $rincianBiaya = $s['pengeluaran_harian_rincian'] ?? [];

    $outletName = $shop->nama ?? 'Pertashop';
    $outletCode = $shop->kode ?? '-';
    $periodLabel = $period ?? ($summary['period'] ?? '-');
    try {
        if ($periodLabel !== 'Multi-Periode' && preg_match('/^\d{4}-\d{2}$/', $periodLabel)) {
            $periodLabel = \Carbon\Carbon::parse($periodLabel . '-01')->translatedFormat('F Y');
        }
    } catch (\Throwable) {
    }

    $lgLiter = floatval($s['total_losses_gain_liter'] ?? 0);
    $lgRp = floatval($s['total_losses_gain_rp'] ?? 0);
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Backdate Mandiri - {{ $outletName }}</title>
    <style>
        @page {
            margin: 10mm 11mm;
            size: A4 portrait;
        }
        * {
            box-sizing: border-box;
            font-family: 'DejaVu Sans', Helvetica, Arial, sans-serif;
        }
        body {
            font-size: 7.5pt;
            color: #0f172a;
            line-height: 1.3;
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
        .ink-muted { color: #475569; }
        .ink-red { color: #b91c1c; }
        .ink-green { color: #047857; }
        .ink-amber { color: #b45309; }

        .doc-kop {
            border-bottom: 1.5px solid #14261b;
            padding-bottom: 5px;
            margin-bottom: 8px;
        }
        .doc-kop table { width: 100%; border-collapse: collapse; }
        .company-title {
            font-size: 9pt;
            font-weight: 700;
            color: #14261b;
            margin: 0;
            text-transform: uppercase;
        }
        .report-title {
            font-size: 11.5pt;
            font-weight: 700;
            color: #0f172a;
            margin: 1px 0 2px;
        }
        .meta-line { font-size: 7.5pt; color: #475569; }
        .tag {
            display: inline-block;
            border: 1px solid #047857;
            background: #f0fdf4;
            color: #047857;
            font-size: 7pt;
            font-weight: 700;
            padding: 2px 6px;
        }

        .kpi-strip {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 8px;
        }
        .kpi-strip td {
            width: 25%;
            border: 1px solid #cbd5e1;
            background: #f8fafc;
            padding: 5px 7px;
            vertical-align: top;
        }
        .kpi-label { font-size: 6.8pt; color: #475569; font-weight: 700; text-transform: uppercase; }
        .kpi-val { font-size: 10pt; font-weight: 700; color: #0f172a; margin: 2px 0; }
        .kpi-sub { font-size: 6.6pt; color: #475569; }

        .section-heading {
            font-size: 8pt;
            font-weight: 700;
            color: #14261b;
            border-bottom: 1px solid #14261b;
            padding-bottom: 2px;
            margin: 8px 0 4px;
            text-transform: uppercase;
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
        table.ledger th {
            background: #f1f5f9;
            font-size: 6.8pt;
            font-weight: 700;
            color: #0f172a;
        }
        table.ledger td { font-size: 7pt; }
        tr.row-total td {
            background: #f1f5f9;
            font-weight: 700;
            border-top: 1.5px solid #64748b;
        }

        table.split-2 {
            width: 100%;
            border-collapse: collapse;
        }
        table.split-2 > tbody > tr > td {
            vertical-align: top;
            padding: 0;
        }

        .daily-table th,
        .daily-table td {
            padding: 2px 3px !important;
            font-size: 6.1pt !important;
        }
        .daily-table th { font-size: 6.2pt !important; }

        .doc-footer {
            margin-top: 6px;
            padding-top: 4px;
            border-top: 1px solid #cbd5e1;
            font-size: 6.8pt;
            color: #475569;
        }
    </style>
</head>
<body>
    <div class="doc-kop">
        <table>
            <tr>
                <td class="text-left">
                    <div class="company-title">PT. SERAYU AGUNG MANDIRI</div>
                    <div class="report-title">Laporan Arsip Backdate — Perhitungan Sistem Mandiri</div>
                    <div class="meta-line">
                        Outlet: <strong>{{ $outletName }}</strong> ({{ $outletCode }}) | Periode: <strong>{{ $periodLabel }}</strong> | Sheet: <strong>{{ $meta['daily_sheet_name'] ?? '-' }}</strong>
                    </div>
                </td>
                <td class="text-right">
                    <span class="tag">MURNI ARSIP BACKDATE</span>
                    <div class="meta-line" style="margin-top: 3px;">{{ $s['total_hari_aktif'] ?? 0 }} Hari / {{ $s['total_shift'] ?? 0 }} Shift</div>
                </td>
            </tr>
        </table>
    </div>

    <table class="kpi-strip">
        <tr>
            <td>
                <div class="kpi-label">Penjualan Sistem</div>
                <div class="kpi-val">{{ number_format($s['total_liter_terjual'] ?? 0, 2, ',', '.') }} L</div>
                <div class="kpi-sub">
                    Omset: Rp {{ number_format($s['total_omset_rp'] ?? 0, 0, ',', '.') }}<br>
                    Nozzle: {{ number_format($s['total_keluar_nozzle_liter'] ?? 0, 2, ',', '.') }} L | TP: {{ number_format($s['total_test_pump_liter'] ?? 0, 2, ',', '.') }} L
                </div>
            </td>
            <td>
                <div class="kpi-label">Stok &amp; Losses/Gain</div>
                <div class="kpi-val {{ $lgLiter < 0 ? 'ink-red' : 'ink-green' }}">{{ ($lgLiter > 0 ? '+' : '') . number_format($lgLiter, 2, ',', '.') }} L</div>
                <div class="kpi-sub">
                    Masuk: {{ number_format($s['total_bbm_datang_liter'] ?? 0, 0, ',', '.') }} L ({{ number_format($s['total_bbm_datang_kl'] ?? 0, 2, ',', '.') }} KL)<br>
                    Valuasi: {{ ($lgRp < 0 ? '-Rp ' : '+Rp ') . number_format(abs($lgRp), 0, ',', '.') }}
                </div>
            </td>
            <td>
                <div class="kpi-label">Laba &amp; Beban Ops</div>
                <div class="kpi-val ink-green">Rp {{ number_format($s['total_laba_kotor_rp'] ?? 0, 0, ',', '.') }}</div>
                <div class="kpi-sub">
                    Biaya: Rp {{ number_format($s['total_biaya_operasional_rp'] ?? 0, 0, ',', '.') }}<br>
                    Laba Ops: Rp {{ number_format($s['laba_operasional_bersih_rp'] ?? 0, 0, ',', '.') }}
                </div>
            </td>
            <td>
                <div class="kpi-label">Audit vs Excel &amp; Setoran</div>
                <div class="kpi-val">Rp {{ number_format($s['total_disetorkan_rp'] ?? 0, 0, ',', '.') }}</div>
                <div class="kpi-sub">
                    Excel: {{ number_format($s['total_liter_excel'] ?? 0, 2, ',', '.') }} L<br>
                    Selisih Vol: {{ number_format($s['selisih_liter_hitung_vs_excel'] ?? 0, 2, ',', '.') }} L
                </div>
            </td>
        </tr>
    </table>

    <div class="section-heading">1. Rekap Per Segmen Harga (Dihitung Mandiri)</div>
    <table class="ledger avoid-break">
        <thead>
            <tr>
                <th class="text-left">Segmen &amp; Tanggal</th>
                <th class="text-right">Harga Beli</th>
                <th class="text-right">Harga Jual</th>
                <th class="text-right">Stok Awal</th>
                <th class="text-right">BBM Masuk</th>
                <th class="text-right">Terjual (L)</th>
                <th class="text-right">Omset (Rp)</th>
                <th class="text-right">Losses/Gain</th>
                <th class="text-right">Laba Kotor (Rp)</th>
            </tr>
        </thead>
        <tbody>
            @forelse($segments as $seg)
                <tr>
                    <td class="nowrap"><strong>#{{ $seg['segmen_index'] }}</strong> {{ \Carbon\Carbon::parse($seg['start_date'])->format('d/m') }}–{{ \Carbon\Carbon::parse($seg['end_date'])->format('d/m') }} ({{ $seg['days_count'] }}h)</td>
                    <td class="text-right nowrap">Rp {{ number_format($seg['harga_beli'], 2, ',', '.') }}</td>
                    <td class="text-right nowrap">Rp {{ number_format($seg['harga_jual'], 0, ',', '.') }}</td>
                    <td class="text-right nowrap">{{ number_format($seg['stok_awal_liter'], 2, ',', '.') }}</td>
                    <td class="text-right nowrap">{{ number_format($seg['bbm_datang_liter'], 0, ',', '.') }}</td>
                    <td class="text-right font-bold nowrap">{{ number_format($seg['penjualan_liter'], 2, ',', '.') }}</td>
                    <td class="text-right nowrap">Rp {{ number_format($seg['penjualan_rp'], 0, ',', '.') }}</td>
                    <td class="text-right nowrap {{ $seg['losses_gain_liter'] < 0 ? 'ink-red' : 'ink-green' }}">{{ ($seg['losses_gain_liter'] > 0 ? '+' : '') . number_format($seg['losses_gain_liter'], 2, ',', '.') }}</td>
                    <td class="text-right font-bold nowrap">Rp {{ number_format($seg['laba_kotor_rp'], 0, ',', '.') }}</td>
                </tr>
            @empty
                <tr><td colspan="9" class="text-center ink-muted">Tidak ada segmen harga.</td></tr>
            @endforelse
            <tr class="row-total">
                <td colspan="4">TOTAL PERIODE</td>
                <td class="text-right nowrap">{{ number_format($s['total_bbm_datang_liter'] ?? 0, 0, ',', '.') }}</td>
                <td class="text-right nowrap">{{ number_format($s['total_liter_terjual'] ?? 0, 2, ',', '.') }}</td>
                <td class="text-right nowrap">Rp {{ number_format($s['total_omset_rp'] ?? 0, 0, ',', '.') }}</td>
                <td class="text-right nowrap {{ $lgLiter < 0 ? 'ink-red' : 'ink-green' }}">{{ ($lgLiter > 0 ? '+' : '') . number_format($lgLiter, 2, ',', '.') }}</td>
                <td class="text-right nowrap">Rp {{ number_format($s['total_laba_kotor_rp'] ?? 0, 0, ',', '.') }}</td>
            </tr>
        </tbody>
    </table>

    <table class="split-2 avoid-break">
        <tr>
            <td style="width: 48%; padding-right: 6px;">
                <div class="section-heading">2. Rincian Biaya &amp; Pembelian DO</div>
                <table class="ledger">
                    <tbody>
                        <tr><td>Ongkos Bongkar / Curah</td><td class="text-right nowrap">Rp {{ number_format($rincianBiaya['ongkos_bongkar'] ?? 0, 0, ',', '.') }}</td></tr>
                        <tr><td>Biaya Transfer Bank</td><td class="text-right nowrap">Rp {{ number_format($rincianBiaya['biaya_tf'] ?? 0, 0, ',', '.') }}</td></tr>
                        <tr><td>Listrik &amp; Air</td><td class="text-right nowrap">Rp {{ number_format(($rincianBiaya['listrik'] ?? 0) + ($rincianBiaya['air'] ?? 0), 0, ',', '.') }}</td></tr>
                        <tr><td>Internet &amp; ATK</td><td class="text-right nowrap">Rp {{ number_format(($rincianBiaya['internet'] ?? 0) + ($rincianBiaya['atk'] ?? 0), 0, ',', '.') }}</td></tr>
                        <tr><td>Cashback &amp; Discount</td><td class="text-right nowrap">Rp {{ number_format(($rincianBiaya['cashback'] ?? 0) + ($rincianBiaya['discount'] ?? 0), 0, ',', '.') }}</td></tr>
                        <tr><td>Lain-lain Harian</td><td class="text-right nowrap">Rp {{ number_format($rincianBiaya['lain_lain'] ?? 0, 0, ',', '.') }}</td></tr>
                        <tr><td>Gaji Operator (Sheet Gaji/Rekap)</td><td class="text-right nowrap">Rp {{ number_format($s['gaji_operator_terdeteksi_rp'] ?? 0, 0, ',', '.') }}</td></tr>
                        <tr><td>Gaji Admin (Sheet Gaji/Rekap)</td><td class="text-right nowrap">Rp {{ number_format($s['gaji_admin_terdeteksi_rp'] ?? 0, 0, ',', '.') }}</td></tr>
                        <tr class="row-total">
                            <td>Total Biaya Operasional</td>
                            <td class="text-right ink-red nowrap">Rp {{ number_format($s['total_biaya_operasional_rp'] ?? 0, 0, ',', '.') }}</td>
                        </tr>
                        <tr>
                            <td class="font-bold">Laba Operasional Bersih</td>
                            <td class="text-right font-bold ink-green nowrap">Rp {{ number_format($s['laba_operasional_bersih_rp'] ?? 0, 0, ',', '.') }}</td>
                        </tr>
                    </tbody>
                </table>

                @if(!empty($doPurchases))
                    <table class="ledger">
                        <thead>
                            <tr><th>Pembelian DO</th><th class="text-right">KL</th><th class="text-right">HPP/L</th></tr>
                        </thead>
                        <tbody>
                            @foreach($doPurchases as $do)
                                <tr>
                                    <td>{{ $do['tanggal_raw'] ?: '-' }}</td>
                                    <td class="text-right nowrap">{{ number_format($do['jumlah_kl'], 2, ',', '.') }}</td>
                                    <td class="text-right nowrap">Rp {{ number_format($do['harga_beli_per_liter'], 2, ',', '.') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </td>
            <td style="width: 52%; padding-left: 6px;">
                <div class="section-heading">3. Audit Kelengkapan Input Mentah</div>
                <table class="ledger">
                    <thead>
                        <tr>
                            <th style="width: 38%;">Field Input</th>
                            <th style="width: 14%;" class="text-center">Status</th>
                            <th style="width: 48%;">Sumber / Keterangan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($fieldAudit as $fa)
                            <tr>
                                <td class="font-bold">{{ $fa['field'] }}</td>
                                <td class="text-center font-bold {{ !empty($fa['found']) ? 'ink-green' : 'ink-amber' }}">
                                    {{ !empty($fa['found']) ? 'ADA' : 'KOSONG' }}
                                </td>
                                <td>{{ $fa['note'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </td>
        </tr>
    </table>

    <div class="doc-footer">
        Berkas Sumber: {{ $meta['source_filename'] ?? ($backdateExcelFile->original_filename ?? '-') }} | Dicetak {{ date('d/m/Y H:i') }} WIB | Halaman 1
    </div>

    <div class="page-break"></div>

    <div class="doc-kop">
        <table>
            <tr>
                <td class="text-left">
                    <div class="company-title">PT. SERAYU AGUNG MANDIRI</div>
                    <div class="report-title">Rincian Audit Operasional Harian (Input Mentah &amp; Hitung Sistem)</div>
                    <div class="meta-line">{{ $outletName }} ({{ $outletCode }}) | Periode: {{ $periodLabel }}</div>
                </td>
                <td class="text-right">
                    <span class="tag">TABEL HARIAN</span>
                </td>
            </tr>
        </table>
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
                <th class="text-right">Masuk (L)</th>
                <th class="text-right">Stok Akt</th>
                <th class="text-right">Stok Teo</th>
                <th class="text-right">L/G (L)</th>
                <th class="text-right">Biaya (Rp)</th>
                <th class="text-right">Setoran (Rp)</th>
            </tr>
        </thead>
        <tbody>
            @foreach($dailyRows as $row)
                <tr>
                    <td class="nowrap">{{ \Carbon\Carbon::parse($row['tanggal'])->format('d/m') }}</td>
                    <td>{{ \Illuminate\Support\Str::limit($row['operator'], 14) }}</td>
                    <td class="text-right nowrap">{{ number_format($row['totalisator_awal'], 1, ',', '.') }}</td>
                    <td class="text-right nowrap">{{ number_format($row['totalisator_akhir'], 1, ',', '.') }}</td>
                    <td class="text-right nowrap">{{ number_format($row['test_pump_liter'], 1, ',', '.') }}</td>
                    <td class="text-right font-bold nowrap">{{ number_format($row['penjualan_liter'], 2, ',', '.') }}</td>
                    <td class="text-right nowrap">{{ number_format($row['harga_jual'], 0, ',', '.') }}</td>
                    <td class="text-right nowrap">{{ number_format($row['penjualan_rp'], 0, ',', '.') }}</td>
                    <td class="text-right nowrap">{{ $row['bbm_datang_liter'] > 0 ? number_format($row['bbm_datang_liter'], 0, ',', '.') : '-' }}</td>
                    <td class="text-right nowrap">{{ $row['has_stok_aktual'] ? number_format($row['stok_akhir_aktual_liter'], 1, ',', '.') : '-' }}</td>
                    <td class="text-right nowrap">{{ number_format($row['stok_akhir_teoritis_liter'], 1, ',', '.') }}</td>
                    <td class="text-right nowrap {{ $row['losses_gain_liter'] < 0 ? 'ink-red' : 'ink-green' }}">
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
                <td class="text-right nowrap">{{ number_format($s['total_omset_rp'] ?? 0, 0, ',', '.') }}</td>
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
        PT. Serayu Agung Mandiri | {{ $outletName }} ({{ $outletCode }}) | Dicetak {{ date('d/m/Y H:i') }} WIB | Halaman 2
    </div>
</body>
</html>
