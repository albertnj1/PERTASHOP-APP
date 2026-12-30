<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('shift_schedules')) {
            Schema::table('shift_schedules', function (Blueprint $table) {
                if (!Schema::hasColumn('shift_schedules', 'gps_accuracy')) {
                    $table->decimal('gps_accuracy', 8, 2)->nullable()->after('presensi_distance_m');
                }
                if (!Schema::hasColumn('shift_schedules', 'gps_sample_count')) {
                    $table->unsignedSmallInteger('gps_sample_count')->nullable()->after('gps_accuracy');
                }
                if (!Schema::hasColumn('shift_schedules', 'gps_captured_at')) {
                    $table->timestamp('gps_captured_at')->nullable()->after('gps_sample_count');
                }
                if (!Schema::hasColumn('shift_schedules', 'location_validation_status')) {
                    $table->string('location_validation_status', 40)->nullable()->after('gps_captured_at');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('shift_schedules')) {
            Schema::table('shift_schedules', function (Blueprint $table) {
                foreach (['gps_accuracy', 'gps_sample_count', 'gps_captured_at', 'location_validation_status'] as $col) {
                    if (Schema::hasColumn('shift_schedules', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
    }
};
