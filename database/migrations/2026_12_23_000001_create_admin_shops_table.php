<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('admin_shops')) {
            Schema::create('admin_shops', function (Blueprint $table) {
                $table->id();
                $table->foreignId('admin_id')->constrained('admins')->cascadeOnDelete();
                $table->foreignId('shop_id')->constrained('shops')->cascadeOnDelete();
                $table->timestamps();

                $table->unique(['admin_id', 'shop_id']);
            });
        }

        // Backfill existing single-shop admin assignments into admin_shops
        $admins = DB::table('admins')->whereNotNull('shop_id')->get(['id', 'shop_id']);
        $now = now();
        foreach ($admins as $admin) {
            DB::table('admin_shops')->updateOrInsert(
                ['admin_id' => $admin->id, 'shop_id' => $admin->shop_id],
                ['created_at' => $now, 'updated_at' => $now]
            );
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('admin_shops');
    }
};
