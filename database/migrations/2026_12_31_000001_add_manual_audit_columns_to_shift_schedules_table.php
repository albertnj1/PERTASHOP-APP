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
                if (!Schema::hasColumn('shift_schedules', 'is_manual_admin')) {
                    $table->boolean('is_manual_admin')->default(false);
                }
                if (!Schema::hasColumn('shift_schedules', 'manual_input_by')) {
                    $table->unsignedBigInteger('manual_input_by')->nullable();
                }
                if (!Schema::hasColumn('shift_schedules', 'manual_input_at')) {
                    $table->timestamp('manual_input_at')->nullable();
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('shift_schedules')) {
            Schema::table('shift_schedules', function (Blueprint $table) {
                foreach (['is_manual_admin', 'manual_input_by', 'manual_input_at'] as $col) {
                    if (Schema::hasColumn('shift_schedules', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
    }
};
