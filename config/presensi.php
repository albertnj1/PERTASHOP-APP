<?php

return [
    // Initial GPS engineering parameters (tunable via .env)
    'target_accuracy_m'   => (int) env('PRESENSI_TARGET_ACCURACY_M', 20),
    'max_accuracy_m'      => (int) env('PRESENSI_MAX_ACCURACY_M', 30),
    'min_samples'         => (int) env('PRESENSI_MIN_SAMPLES', 3),
    'max_sample_age_ms'   => (int) env('PRESENSI_MAX_SAMPLE_AGE_MS', 10000),
    'max_spread_m'        => (int) env('PRESENSI_MAX_SPREAD_M', 25),
    'max_server_age_sec'  => (int) env('PRESENSI_MAX_SERVER_AGE_SEC', 120),
    'default_radius_m'    => (int) env('PRESENSI_DEFAULT_RADIUS_M', 50),
];
