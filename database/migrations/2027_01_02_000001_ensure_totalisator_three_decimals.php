<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $driver = DB::getDriverName();

        if ($driver === 'pgsql') {
            if (Schema::hasTable('test_pumps')) {
                DB::statement('ALTER TABLE test_pumps ALTER COLUMN totalisator_awal TYPE DECIMAL(15, 3)');
                DB::statement('ALTER TABLE test_pumps ALTER COLUMN totalisator_akhir TYPE DECIMAL(15, 3)');
            }
            if (Schema::hasTable('daily_report_periods')) {
                DB::statement('ALTER TABLE daily_report_periods ALTER COLUMN totalisator_awal TYPE DECIMAL(15, 3)');
                DB::statement('ALTER TABLE daily_report_periods ALTER COLUMN totalisator_akhir TYPE DECIMAL(15, 3)');
            }
        } elseif ($driver === 'mysql') {
            if (Schema::hasTable('test_pumps')) {
                DB::statement('ALTER TABLE `test_pumps` MODIFY `totalisator_awal` DECIMAL(15, 3) UNSIGNED NOT NULL');
                DB::statement('ALTER TABLE `test_pumps` MODIFY `totalisator_akhir` DECIMAL(15, 3) UNSIGNED NOT NULL');
            }
            if (Schema::hasTable('daily_report_periods')) {
                DB::statement('ALTER TABLE `daily_report_periods` MODIFY `totalisator_awal` DECIMAL(15, 3) UNSIGNED NOT NULL');
                DB::statement('ALTER TABLE `daily_report_periods` MODIFY `totalisator_akhir` DECIMAL(15, 3) UNSIGNED NOT NULL');
            }
        }
    }

    public function down(): void
    {
        // Non-destructive: keep 3-decimal precision
    }
};
