<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('dat_so_retur_hdr', function (Blueprint $table) {
            if (!Schema::hasColumn('dat_so_retur_hdr', 'refund_status')) {
                $table->string('refund_status', 20)->nullable()->after('tindakan_cd');
            }
            if (!Schema::hasColumn('dat_so_retur_hdr', 'refund_settled_at')) {
                $table->timestamp('refund_settled_at')->nullable()->after('refund_status');
            }
            if (!Schema::hasColumn('dat_so_retur_hdr', 'refund_settled_by')) {
                $table->string('refund_settled_by', 100)->nullable()->after('refund_settled_at');
            }
            if (!Schema::hasColumn('dat_so_retur_hdr', 'refund_kas_bank_id')) {
                $table->unsignedBigInteger('refund_kas_bank_id')->nullable()->after('refund_settled_by');
            }
            if (!Schema::hasColumn('dat_so_retur_hdr', 'refund_kas_mutasi_id')) {
                $table->unsignedBigInteger('refund_kas_mutasi_id')->nullable()->after('refund_kas_bank_id');
            }
            if (!Schema::hasColumn('dat_so_retur_hdr', 'refund_metode_bayar')) {
                $table->string('refund_metode_bayar', 30)->nullable()->after('refund_kas_mutasi_id');
            }
            if (!Schema::hasColumn('dat_so_retur_hdr', 'refund_ref_no')) {
                $table->string('refund_ref_no', 100)->nullable()->after('refund_metode_bayar');
            }
            if (!Schema::hasColumn('dat_so_retur_hdr', 'refund_catatan')) {
                $table->text('refund_catatan')->nullable()->after('refund_ref_no');
            }

            if (!Schema::hasColumn('dat_so_retur_hdr', 'replace_status')) {
                $table->string('replace_status', 20)->nullable()->after('refund_catatan');
            }
            if (!Schema::hasColumn('dat_so_retur_hdr', 'replace_qty_sent')) {
                $table->decimal('replace_qty_sent', 15, 4)->default(0)->after('replace_status');
            }
            if (!Schema::hasColumn('dat_so_retur_hdr', 'replace_settled_at')) {
                $table->timestamp('replace_settled_at')->nullable()->after('replace_qty_sent');
            }
            if (!Schema::hasColumn('dat_so_retur_hdr', 'replace_pengeluaran_id')) {
                $table->unsignedBigInteger('replace_pengeluaran_id')->nullable()->after('replace_settled_at');
            }
        });
    }

    public function down(): void
    {
        Schema::table('dat_so_retur_hdr', function (Blueprint $table) {
            $cols = [
                'refund_status',
                'refund_settled_at',
                'refund_settled_by',
                'refund_kas_bank_id',
                'refund_kas_mutasi_id',
                'refund_metode_bayar',
                'refund_ref_no',
                'refund_catatan',
                'replace_status',
                'replace_qty_sent',
                'replace_settled_at',
                'replace_pengeluaran_id',
            ];
            foreach ($cols as $col) {
                if (Schema::hasColumn('dat_so_retur_hdr', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
