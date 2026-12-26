<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('daily_reports')) {
            return;
        }

        Schema::table('daily_reports', function (Blueprint $table) {
            if (!Schema::hasColumn('daily_reports', 'is_rain_pending_stik')) {
                $table->boolean('is_rain_pending_stik')->default(false);
            }
            if (!Schema::hasColumn('daily_reports', 'rain_edit_requested_at')) {
                $table->timestamp('rain_edit_requested_at')->nullable();
            }
            if (!Schema::hasColumn('daily_reports', 'rain_edit_request_note')) {
                $table->string('rain_edit_request_note', 500)->nullable();
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('daily_reports')) {
            return;
        }

        Schema::table('daily_reports', function (Blueprint $table) {
            foreach (['is_rain_pending_stik', 'rain_edit_requested_at', 'rain_edit_request_note'] as $col) {
                if (Schema::hasColumn('daily_reports', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
