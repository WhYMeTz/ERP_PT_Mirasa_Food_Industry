<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('dat_kas_masuk_hdr', function (Blueprint $table) {
            if (!Schema::hasColumn('dat_kas_masuk_hdr', 'karyawan_id')) {
                $table->foreignId('karyawan_id')
                    ->nullable()
                    ->after('customer_id')
                    ->constrained('mst_karyawan', 'karyawan_id')
                    ->onDelete('set null');

                $table->index('karyawan_id', 'idx_bkm_karyawan_id');
            }
        });
    }

    public function down(): void
    {
        Schema::table('dat_kas_masuk_hdr', function (Blueprint $table) {
            if (Schema::hasColumn('dat_kas_masuk_hdr', 'karyawan_id')) {
                $table->dropForeign(['karyawan_id']);
                $table->dropIndex('idx_bkm_karyawan_id');
                $table->dropColumn('karyawan_id');
            }
        });
    }
};
