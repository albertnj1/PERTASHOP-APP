<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('daily_reports')) {
            return;
        }

        $driver = DB::getDriverName();

        try {
            if ($driver === 'pgsql') {
                DB::statement('ALTER TABLE daily_reports DROP CONSTRAINT IF EXISTS uq_daily_reports_shop_date');
                DB::statement('DROP INDEX IF EXISTS uq_daily_reports_shop_date');
            } else {
                Schema::table('daily_reports', function (Blueprint $table) {
                    $table->dropUnique('uq_daily_reports_shop_date');
                });
            }
        } catch (\Throwable $e) {
            // Constraint/index mungkin sudah tidak ada
        }

        // Pastikan tetap ada index non-unique untuk performa query per cabang + tanggal
        try {
            if ($driver === 'pgsql') {
                DB::statement('CREATE INDEX IF NOT EXISTS idx_daily_reports_shop_date ON daily_reports (shop_id, report_date)');
            } else {
                Schema::table('daily_reports', function (Blueprint $table) {
                    $table->index(['shop_id', 'report_date'], 'idx_daily_reports_shop_date');
                });
            }
        } catch (\Throwable $e) {
            // Index mungkin sudah ada
        }
    }

    public function down(): void
    {
        if (!Schema::hasTable('daily_reports')) {
            return;
        }

        try {
            Schema::table('daily_reports', function (Blueprint $table) {
                $table->dropIndex('idx_daily_reports_shop_date');
            });
        } catch (\Throwable $e) {
            // Ignore
        }
    }
};
