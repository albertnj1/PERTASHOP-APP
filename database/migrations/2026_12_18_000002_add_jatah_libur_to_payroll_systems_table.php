<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('payroll_systems') && !Schema::hasColumn('payroll_systems', 'jatah_libur')) {
            Schema::table('payroll_systems', function (Blueprint $table) {
                $table->unsignedTinyInteger('jatah_libur')->default(4)->after('standar_hari_kerja');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('payroll_systems') && Schema::hasColumn('payroll_systems', 'jatah_libur')) {
            Schema::table('payroll_systems', function (Blueprint $table) {
                $table->dropColumn('jatah_libur');
            });
        }
    }
};
