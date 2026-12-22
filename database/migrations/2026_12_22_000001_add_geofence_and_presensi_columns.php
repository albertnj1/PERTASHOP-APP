<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('shops')) {
            Schema::table('shops', function (Blueprint $table) {
                if (!Schema::hasColumn('shops', 'latitude')) {
                    $table->decimal('latitude', 10, 7)->nullable();
                }
                if (!Schema::hasColumn('shops', 'longitude')) {
                    $table->decimal('longitude', 10, 7)->nullable();
                }
                if (!Schema::hasColumn('shops', 'radius_absen_meter')) {
                    $table->integer('radius_absen_meter')->default(50);
                }
            });
        }

        if (Schema::hasTable('shift_schedules')) {
            Schema::table('shift_schedules', function (Blueprint $table) {
                if (!Schema::hasColumn('shift_schedules', 'kode_shift')) {
                    $table->string('kode_shift', 5)->nullable(); // P, S, L, X, T
                }
                if (!Schema::hasColumn('shift_schedules', 'presensi_status')) {
                    $table->string('presensi_status', 30)->nullable(); // hadir, izin, lembur, training, alpha
                }
                if (!Schema::hasColumn('shift_schedules', 'foto_bukti')) {
                    $table->string('foto_bukti', 255)->nullable();
                }
                if (!Schema::hasColumn('shift_schedules', 'presensi_at')) {
                    $table->timestamp('presensi_at')->nullable();
                }
                if (!Schema::hasColumn('shift_schedules', 'presensi_lat')) {
                    $table->decimal('presensi_lat', 10, 7)->nullable();
                }
                if (!Schema::hasColumn('shift_schedules', 'presensi_lng')) {
                    $table->decimal('presensi_lng', 10, 7)->nullable();
                }
                if (!Schema::hasColumn('shift_schedules', 'presensi_distance_m')) {
                    $table->integer('presensi_distance_m')->nullable();
                }
                if (!Schema::hasColumn('shift_schedules', 'presensi_catatan')) {
                    $table->text('presensi_catatan')->nullable();
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('shift_schedules')) {
            Schema::table('shift_schedules', function (Blueprint $table) {
                $cols = ['kode_shift', 'presensi_status', 'foto_bukti', 'presensi_at', 'presensi_lat', 'presensi_lng', 'presensi_distance_m', 'presensi_catatan'];
                foreach ($cols as $col) {
                    if (Schema::hasColumn('shift_schedules', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }

        if (Schema::hasTable('shops')) {
            Schema::table('shops', function (Blueprint $table) {
                foreach (['latitude', 'longitude', 'radius_absen_meter'] as $col) {
                    if (Schema::hasColumn('shops', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
    }
};
