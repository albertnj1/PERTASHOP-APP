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
