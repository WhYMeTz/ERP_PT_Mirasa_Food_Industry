<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('dat_pakai_hdr')) {
            return;
        }

        Schema::table('dat_pakai_hdr', function (Blueprint $table) {
            if (!Schema::hasColumn('dat_pakai_hdr', 'target_barang_jadi_id')) {
                $table->unsignedBigInteger('target_barang_jadi_id')->nullable()->index();
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('dat_pakai_hdr')) {
            return;
        }

        Schema::table('dat_pakai_hdr', function (Blueprint $table) {
            if (Schema::hasColumn('dat_pakai_hdr', 'target_barang_jadi_id')) {
                $table->dropColumn('target_barang_jadi_id');
            }
        });
    }
};
