<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('capital_recaps') && !Schema::hasColumn('capital_recaps', 'source')) {
            Schema::table('capital_recaps', function (Blueprint $table) {
                $table->string('source', 30)->default('system_auto')->after('konversi_liter');
                $table->index(['shop_id', 'source']);
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('capital_recaps') && Schema::hasColumn('capital_recaps', 'source')) {
            Schema::table('capital_recaps', function (Blueprint $table) {
                $table->dropIndex(['shop_id', 'source']);
                $table->dropColumn('source');
            });
        }
    }
};
