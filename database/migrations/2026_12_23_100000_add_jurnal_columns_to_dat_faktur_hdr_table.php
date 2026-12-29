<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('dat_faktur_hdr', function (Blueprint $table) {
            if (!Schema::hasColumn('dat_faktur_hdr', 'jurnal_id')) {
                $table->unsignedBigInteger('jurnal_id')->nullable()->after('status_pembayaran');
                $table->foreign('jurnal_id')
                    ->references('jurnal_id')
                    ->on('dat_jurnal_hdr')
                    ->onDelete('set null');
                $table->index('jurnal_id', 'idx_faktur_jurnal_id');
            }

            if (!Schema::hasColumn('dat_faktur_hdr', 'jurnal_status')) {
                $table->string('jurnal_status', 20)->default('DRAFT')->after('jurnal_id');
                $table->index('jurnal_status', 'idx_faktur_jurnal_status');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('dat_faktur_hdr', function (Blueprint $table) {
            if (Schema::hasColumn('dat_faktur_hdr', 'jurnal_status')) {
                $table->dropIndex('idx_faktur_jurnal_status');
                $table->dropColumn('jurnal_status');
            }

            if (Schema::hasColumn('dat_faktur_hdr', 'jurnal_id')) {
                $table->dropForeign(['jurnal_id']);
                $table->dropIndex('idx_faktur_jurnal_id');
                $table->dropColumn('jurnal_id');
            }
        });
    }
};
