<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('so_orders') && Schema::hasColumn('so_orders', 'lo_number')) {
            Schema::table('so_orders', function (Blueprint $table) {
                $table->string('lo_number', 100)->nullable()->change();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('so_orders') && Schema::hasColumn('so_orders', 'lo_number')) {
            Schema::table('so_orders', function (Blueprint $table) {
                $table->string('lo_number', 100)->nullable(false)->change();
            });
        }
    }
};
