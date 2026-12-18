<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tambahkan flag is_shift_based ke tabel shops agar Super Admin dapat
     * mengatur secara fleksibel cabang mana yang memakai sistem shift vs reguler.
     */
    public function up(): void
    {
        Schema::table('shops', function (Blueprint $table) {
            if (!Schema::hasColumn('shops', 'is_shift_based')) {
                $table->boolean('is_shift_based')->nullable()->after('skala');
            }
        });
    }

    public function down(): void
    {
        Schema::table('shops', function (Blueprint $table) {
            if (Schema::hasColumn('shops', 'is_shift_based')) {
                $table->dropColumn('is_shift_based');
            }
        });
    }
};
