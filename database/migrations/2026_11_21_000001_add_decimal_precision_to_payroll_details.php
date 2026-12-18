<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Perluas presisi kolom rupiah di payroll_details agar nilai desimal
 * (komisi per liter) tersimpan utuh tanpa pembulatan di DB.
 *
 * PENTING: Migration ini HANYA dijalankan ke database _test (pgsql).
 * Tidak menyentuh MySQL produksi (cPanel) maupun database produksi sal_pertashop.
 */
return new class extends Migration
{
    private function isPgsqlTestDatabase(): bool
    {
        if (DB::getDriverName() !== 'pgsql') {
            return false;
        }
        $dbName = (string) DB::connection()->getDatabaseName();
        return app()->environment('testing') || str_contains($dbName, '_test');
    }

    public function up(): void
    {
        if (!$this->isPgsqlTestDatabase()) {
            return;
        }

        Schema::table('payroll_details', function (Blueprint $table) {
            foreach ([
                'gaji_variable', 'gaji_pokok', 'lembur', 'lembur_hari_raya', 'bonus',
                'potongan_tidak_masuk', 'tabungan_gaji', 'tabungan_setoran',
                'potongan_hutang', 'take_home_pay',
            ] as $col) {
                $table->decimal($col, 18, 4)->default(0)->change();
            }
        });

        $existingCols = array_flip(Schema::getColumnListing('payroll_details'));
        $optionalMoneyCols = array_filter(
            ['thr', 'kurang_setoran', 'uang_transport', 'sisa_kurang_bayar'],
            fn($col) => isset($existingCols[$col])
        );

        if (!empty($optionalMoneyCols) || isset($existingCols['liter_bagian'])) {
            Schema::table('payroll_details', function (Blueprint $table) use ($optionalMoneyCols, $existingCols) {
                foreach ($optionalMoneyCols as $col) {
                    $table->decimal($col, 18, 4)->default(0)->change();
                }
                if (isset($existingCols['liter_bagian'])) {
                    $table->decimal('liter_bagian', 15, 3)->default(0)->change();
                }
            });
        }
    }

    public function down(): void
    {
        if (!$this->isPgsqlTestDatabase()) {
            return;
        }

        Schema::table('payroll_details', function (Blueprint $table) {
            foreach ([
                'gaji_variable', 'gaji_pokok', 'lembur', 'lembur_hari_raya', 'bonus',
                'potongan_tidak_masuk', 'tabungan_gaji', 'tabungan_setoran',
                'potongan_hutang', 'take_home_pay',
            ] as $col) {
                $table->decimal($col, 12, 2)->default(0)->change();
            }
        });
    }
};
