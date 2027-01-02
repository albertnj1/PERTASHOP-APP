<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Early Warning Thresholds (Anomali Losses & Stok Kritis)
    |--------------------------------------------------------------------------
    */
    'early_warning' => [
        // Ambang batas minus losses_gain (dalam liter). Jika losses_gain < -5.0 -> Anomali Losses
        'losses_threshold_liter' => -5.0,

        // Rentang hari ke belakang untuk deteksi anomali losses & rata-rata penjualan
        'lookback_days' => 7,

        // Estimasi sisa hari stok di bawah nilai ini ditandai Kritis (Merah)
        'stock_critical_days' => 2.0,

        // Estimasi sisa hari stok di bawah nilai ini ditandai Waspada (Kuning)
        'stock_warning_days' => 3.5,

        // Batas aman stok aktual minimum (liter); di bawah ini ditandai Kritis
        'stock_safe_min_liter' => 500.0,
    ],
];
