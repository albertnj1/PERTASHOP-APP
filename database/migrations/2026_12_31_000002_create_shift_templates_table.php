<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('shift_templates')) {
            Schema::create('shift_templates', function (Blueprint $table) {
                $table->id();
                $table->foreignId('shop_id')->nullable()->constrained('shops')->nullOnDelete();
                $table->unsignedTinyInteger('shift_ke')->nullable();
                $table->string('kode', 20);
                $table->string('nama', 100);
                $table->time('jam_mulai');
                $table->time('jam_selesai');
                $table->decimal('durasi_jam', 5, 2);
                $table->unsignedSmallInteger('grace_period_menit')->default(0);
                $table->string('warna', 30)->default('#15803d');
                $table->unsignedSmallInteger('urutan')->default(1);
                $table->boolean('is_active')->default(true);
                $table->timestamps();

                $table->index(['shop_id', 'is_active', 'urutan']);
            });
        }

        if (Schema::hasTable('shift_schedules')) {
            Schema::table('shift_schedules', function (Blueprint $table) {
                if (!Schema::hasColumn('shift_schedules', 'shift_template_id')) {
                    $table->unsignedBigInteger('shift_template_id')->nullable()->after('shop_id');
                }
                if (!Schema::hasColumn('shift_schedules', 'durasi_jam')) {
                    $table->decimal('durasi_jam', 5, 2)->nullable()->after('jam_selesai');
                }
                if (!Schema::hasColumn('shift_schedules', 'grace_period_menit')) {
                    $table->unsignedSmallInteger('grace_period_menit')->default(0)->after('durasi_jam');
                }
                if (!Schema::hasColumn('shift_schedules', 'late_minutes')) {
                    $table->unsignedInteger('late_minutes')->default(0)->after('presensi_at');
                }
            });
        }

        if (Schema::hasTable('payroll_systems')) {
            Schema::table('payroll_systems', function (Blueprint $table) {
                if (!Schema::hasColumn('payroll_systems', 'potongan_telat_aktif')) {
                    $table->boolean('potongan_telat_aktif')->default(false);
                }
            });
        }

        if (Schema::hasTable('payroll_details')) {
            Schema::table('payroll_details', function (Blueprint $table) {
                if (!Schema::hasColumn('payroll_details', 'potongan_telat')) {
                    $table->decimal('potongan_telat', 15, 2)->default(0);
                }
                if (!Schema::hasColumn('payroll_details', 'total_menit_telat')) {
                    $table->unsignedInteger('total_menit_telat')->default(0);
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('payroll_details')) {
            Schema::table('payroll_details', function (Blueprint $table) {
                foreach (['potongan_telat', 'total_menit_telat'] as $col) {
                    if (Schema::hasColumn('payroll_details', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }

        if (Schema::hasTable('payroll_systems')) {
            Schema::table('payroll_systems', function (Blueprint $table) {
                if (Schema::hasColumn('payroll_systems', 'potongan_telat_aktif')) {
                    $table->dropColumn('potongan_telat_aktif');
                }
            });
        }

        if (Schema::hasTable('shift_schedules')) {
            Schema::table('shift_schedules', function (Blueprint $table) {
                foreach (['shift_template_id', 'durasi_jam', 'grace_period_menit', 'late_minutes'] as $col) {
                    if (Schema::hasColumn('shift_schedules', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }

        Schema::dropIfExists('shift_templates');
    }
};
