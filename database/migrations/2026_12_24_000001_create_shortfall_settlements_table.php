<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('shortfall_settlements')) {
            Schema::create('shortfall_settlements', function (Blueprint $table) {
                $table->id();
                $table->foreignId('shop_id')->constrained('shops')->cascadeOnDelete();
                $table->foreignId('operator_id')->constrained('operators')->cascadeOnDelete();
                $table->unsignedTinyInteger('bulan');
                $table->unsignedSmallInteger('tahun');
                $table->string('metode', 30)->default('menunggu_keputusan'); // menunggu_keputusan | cicil_gaji | potong_langsung | lainnya
                $table->decimal('nominal_cicilan', 14, 2)->default(0);
                $table->string('catatan', 500)->nullable();
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->unique(['shop_id', 'operator_id', 'bulan', 'tahun'], 'shortfall_settlement_unique');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('shortfall_settlements');
    }
};
