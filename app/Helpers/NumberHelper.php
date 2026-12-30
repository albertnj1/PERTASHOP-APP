<?php

if (!function_exists('formatNumber')) {
    /**
     * Format angka non-Rupiah standar Indonesia:
     * pemisah ribuan titik (.), pemisah desimal koma (,),
     * maksimal 3 angka di belakang koma dengan pembulatan standar,
     * tanpa angka nol desimal berlebih.
     */
    function formatNumber($value, int $maxDecimals = 3): string
    {
        if ($value === null || $value === '' || !is_numeric($value)) {
            return '-';
        }

        $digits = max(0, min(3, $maxDecimals));
        $rounded = round((float) $value, $digits);
        if ($rounded == 0.0) {
            $rounded = 0.0;
        }

        $formatted = number_format($rounded, $digits, ',', '.');
        if ($digits > 0 && str_contains($formatted, ',')) {
            $formatted = rtrim(rtrim($formatted, '0'), ',');
        }

        return $formatted;
    }
}

if (!function_exists('format_rupiah_short')) {
    /**
     * Format nominal Rupiah ringkas untuk kartu ringkasan & grafik:
     * - >= 1 Miliar: Rp X,XX M
     * - >= 1 Juta: Rp X,XX Jt
     * - < 1 Juta: nominal penuh (contoh: Rp 513.000, Rp 0)
     * - Negatif: -Rp ... tanpa spasi setelah tanda minus
     */
    function format_rupiah_short($amount): string
    {
        $num = is_numeric($amount) ? (float) $amount : 0.0;
        if ($num == 0.0) {
            return 'Rp 0';
        }

        $sign = $num < 0 ? '-' : '';
        $abs = abs($num);

        if ($abs >= 1_000_000_000) {
            $scaled = round($abs / 1_000_000_000, 2);
            return $sign . 'Rp ' . number_format($scaled, 2, ',', '.') . ' M';
        }

        if ($abs >= 1_000_000) {
            $scaled = round($abs / 1_000_000, 2);
            return $sign . 'Rp ' . number_format($scaled, 2, ',', '.') . ' Jt';
        }

        return $sign . 'Rp ' . number_format(round($abs), 0, ',', '.');
    }
}
