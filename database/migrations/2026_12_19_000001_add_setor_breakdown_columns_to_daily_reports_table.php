<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('daily_reports')) {
            return;
        }

        $missing = [];
        foreach (['setor_tunai', 'setor_qris', 'setor_transfer'] as $col) {
            if (! Schema::hasColumn('daily_reports', $col)) {
                $missing[] = $col;
            }
        }

        if (empty($missing)) {
            return;
        }

        Schema::table('daily_reports', function (Blueprint $table) use ($missing) {
            foreach ($missing as $col) {
                $table->decimal($col, 18, 4)->default(0);
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('daily_reports')) {
            return;
        }

        foreach (['setor_transfer', 'setor_qris', 'setor_tunai'] as $col) {
            if (Schema::hasColumn('daily_reports', $col)) {
                Schema::table('daily_reports', function (Blueprint $table) use ($col) {
                    $table->dropColumn($col);
                });
            }
        }
    }
};
