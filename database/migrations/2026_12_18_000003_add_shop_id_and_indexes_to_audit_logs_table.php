<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('audit_logs')) {
            return;
        }

        if (! Schema::hasColumn('audit_logs', 'shop_id')) {
            Schema::table('audit_logs', function (Blueprint $table) {
                $table->unsignedBigInteger('shop_id')->nullable()->after('user_id');
            });
        }

        try {
            Schema::table('audit_logs', function (Blueprint $table) {
                $table->index('shop_id', 'audit_logs_shop_id_index');
            });
        } catch (\Throwable $e) {
            // Index already exists
        }

        try {
            Schema::table('audit_logs', function (Blueprint $table) {
                $table->index('created_at', 'audit_logs_created_at_index');
            });
        } catch (\Throwable $e) {
            // Index already exists
        }

        try {
            Schema::table('audit_logs', function (Blueprint $table) {
                $table->index(['shop_id', 'created_at'], 'audit_logs_shop_created_index');
            });
        } catch (\Throwable $e) {
            // Index already exists
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('audit_logs')) {
            return;
        }

        foreach (['audit_logs_shop_created_index', 'audit_logs_created_at_index', 'audit_logs_shop_id_index'] as $indexName) {
            try {
                Schema::table('audit_logs', function (Blueprint $table) use ($indexName) {
                    $table->dropIndex($indexName);
                });
            } catch (\Throwable $e) {
                // Ignore missing index
            }
        }

        if (Schema::hasColumn('audit_logs', 'shop_id')) {
            Schema::table('audit_logs', function (Blueprint $table) {
                $table->dropColumn('shop_id');
            });
        }
    }
};
