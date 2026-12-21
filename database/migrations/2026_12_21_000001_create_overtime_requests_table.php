<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('overtime_requests')) {
            return;
        }

        Schema::create('overtime_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shop_id')->constrained('shops')->cascadeOnDelete();
            $table->foreignId('operator_id')->constrained('operators')->cascadeOnDelete();
            $table->date('tanggal');
            $table->decimal('jam_lembur', 5, 2);
            $table->string('jenis', 30)->default('biasa'); // biasa | hari_raya
            $table->string('sumber', 30)->default('pengajuan_operator'); // penugasan_admin | pengajuan_operator
            $table->string('status', 20)->default('pending'); // pending | approved | rejected
            $table->text('alasan')->nullable();
            $table->text('catatan_admin')->nullable();
            $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();

            $table->index(['shop_id', 'tanggal', 'status']);
            $table->index(['operator_id', 'tanggal']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('overtime_requests');
    }
};
