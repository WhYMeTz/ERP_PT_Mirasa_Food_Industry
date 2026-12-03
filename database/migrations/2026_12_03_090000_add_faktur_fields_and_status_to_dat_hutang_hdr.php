<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('dat_hutang_hdr', function (Blueprint $table) {
            $table->string('po_no', 100)->nullable()->after('no_faktur_supplier');
            $table->string('no_surat_jalan_supplier', 100)->nullable()->after('po_no');
            $table->string('no_faktur_pajak', 100)->nullable()->after('no_surat_jalan_supplier');
            $table->string('status_cd', 20)->default('DRAFT')->index()->after('status_pembayaran');
            $table->unsignedBigInteger('jurnal_id')->nullable()->index()->after('status_cd');
            $table->string('verified_by', 100)->nullable()->after('jurnal_id');
            $table->timestamp('verified_at')->nullable()->after('verified_by');
        });

        // Backfill data eksisting agar faktur lama tetap POSTED/DIBATALKAN dan tertaut ke jurnal_id
        DB::statement("
            UPDATE dat_hutang_hdr
            SET
                status_cd = CASE
                    WHEN status_pembayaran = 'DIBATALKAN' THEN 'DIBATALKAN'
                    ELSE 'POSTED'
                END,
                jurnal_id = (
                    SELECT j.jurnal_id
                    FROM dat_jurnal_hdr j
                    WHERE j.ref_no = dat_hutang_hdr.hutang_no
                      AND j.deleted_st = false
                    ORDER BY j.jurnal_id DESC
                    LIMIT 1
                )
        ");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('dat_hutang_hdr', function (Blueprint $table) {
            $table->dropIndex(['status_cd']);
            $table->dropIndex(['jurnal_id']);
            $table->dropColumn([
                'po_no',
                'no_surat_jalan_supplier',
                'no_faktur_pajak',
                'status_cd',
                'jurnal_id',
                'verified_by',
                'verified_at',
            ]);
        });
    }
};
