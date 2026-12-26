<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('dat_po_hdr', function (Blueprint $table) {
            if (!Schema::hasColumn('dat_po_hdr', 'ppn_persen')) {
                $table->decimal('ppn_persen', 8, 4)->default(0)->after('dpp_nominal');
            }
            if (!Schema::hasColumn('dat_po_hdr', 'pph_id')) {
                $table->unsignedBigInteger('pph_id')->nullable()->after('ppn_nominal');
                $table->foreign('pph_id')
                    ->references('pajak_id')
                    ->on('mst_pajak')
                    ->onDelete('set null');
            }
            if (!Schema::hasColumn('dat_po_hdr', 'pph_persen')) {
                $table->decimal('pph_persen', 8, 4)->default(0)->after('pph_id');
            }
            if (!Schema::hasColumn('dat_po_hdr', 'pph_nominal')) {
                $table->decimal('pph_nominal', 16, 4)->default(0)->after('pph_persen');
            }
        });
    }

    public function down(): void
    {
        Schema::table('dat_po_hdr', function (Blueprint $table) {
            if (Schema::hasColumn('dat_po_hdr', 'pph_id')) {
                $table->dropForeign(['pph_id']);
                $table->dropColumn('pph_id');
            }
            if (Schema::hasColumn('dat_po_hdr', 'pph_persen')) {
                $table->dropColumn('pph_persen');
            }
            if (Schema::hasColumn('dat_po_hdr', 'pph_nominal')) {
                $table->dropColumn('pph_nominal');
            }
            if (Schema::hasColumn('dat_po_hdr', 'ppn_persen')) {
                $table->dropColumn('ppn_persen');
            }
        });
    }
};
