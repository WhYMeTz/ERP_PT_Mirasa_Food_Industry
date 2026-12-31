<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('dat_qc_inbound_hdr') && Schema::hasColumn('dat_qc_inbound_hdr', 'batch_no')) {
            Schema::table('dat_qc_inbound_hdr', function (Blueprint $table) {
                $table->string('batch_no', 100)->nullable()->change();
            });
        }

        if (Schema::hasTable('dat_pengeluaran_dtl') && Schema::hasColumn('dat_pengeluaran_dtl', 'batch_no')) {
            Schema::table('dat_pengeluaran_dtl', function (Blueprint $table) {
                $table->string('batch_no', 100)->nullable()->change();
            });
        }

        if (Schema::hasTable('dat_so_retur_dtl') && Schema::hasColumn('dat_so_retur_dtl', 'batch_no')) {
            Schema::table('dat_so_retur_dtl', function (Blueprint $table) {
                $table->string('batch_no', 100)->change();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('dat_qc_inbound_hdr') && Schema::hasColumn('dat_qc_inbound_hdr', 'batch_no')) {
            Schema::table('dat_qc_inbound_hdr', function (Blueprint $table) {
                $table->string('batch_no', 50)->nullable()->change();
            });
        }

        if (Schema::hasTable('dat_pengeluaran_dtl') && Schema::hasColumn('dat_pengeluaran_dtl', 'batch_no')) {
            Schema::table('dat_pengeluaran_dtl', function (Blueprint $table) {
                $table->string('batch_no', 50)->nullable()->change();
            });
        }

        if (Schema::hasTable('dat_so_retur_dtl') && Schema::hasColumn('dat_so_retur_dtl', 'batch_no')) {
            Schema::table('dat_so_retur_dtl', function (Blueprint $table) {
                $table->string('batch_no', 50)->change();
            });
        }
    }
};
