<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('dat_qc_inbound_hdr') && !Schema::hasColumn('dat_qc_inbound_hdr', 'retur_id')) {
            Schema::table('dat_qc_inbound_hdr', function (Blueprint $table) {
                $table->unsignedBigInteger('retur_id')->nullable()->after('po_id')->index();
            });
        }

        if (Schema::hasTable('dat_terima_hdr') && !Schema::hasColumn('dat_terima_hdr', 'retur_id')) {
            Schema::table('dat_terima_hdr', function (Blueprint $table) {
                $table->unsignedBigInteger('retur_id')->nullable()->after('qc_id')->index();
            });
        }

        if (Schema::hasTable('dat_terima_dtl') && !Schema::hasColumn('dat_terima_dtl', 'returdtl_id')) {
            Schema::table('dat_terima_dtl', function (Blueprint $table) {
                $table->unsignedBigInteger('returdtl_id')->nullable()->after('qcdtl_id')->index();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('dat_qc_inbound_hdr') && Schema::hasColumn('dat_qc_inbound_hdr', 'retur_id')) {
            Schema::table('dat_qc_inbound_hdr', function (Blueprint $table) {
                $table->dropIndex(['retur_id']);
                $table->dropColumn('retur_id');
            });
        }

        if (Schema::hasTable('dat_terima_hdr') && Schema::hasColumn('dat_terima_hdr', 'retur_id')) {
            Schema::table('dat_terima_hdr', function (Blueprint $table) {
                $table->dropIndex(['retur_id']);
                $table->dropColumn('retur_id');
            });
        }

        if (Schema::hasTable('dat_terima_dtl') && Schema::hasColumn('dat_terima_dtl', 'returdtl_id')) {
            Schema::table('dat_terima_dtl', function (Blueprint $table) {
                $table->dropIndex(['returdtl_id']);
                $table->dropColumn('returdtl_id');
            });
        }
    }
};
