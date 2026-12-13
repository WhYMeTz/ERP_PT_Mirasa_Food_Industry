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
        if (Schema::hasTable('dat_retur_hdr')) {
            Schema::table('dat_retur_hdr', function (Blueprint $table) {
                if (!Schema::hasColumn('dat_retur_hdr', 'pph_jenis')) {
                    $table->string('pph_jenis', 50)->nullable()->after('ppn_nominal');
                }
                if (!Schema::hasColumn('dat_retur_hdr', 'pph_persen')) {
                    $table->decimal('pph_persen', 5, 2)->default(0)->after('pph_jenis');
                }
                if (!Schema::hasColumn('dat_retur_hdr', 'pph_nominal')) {
                    $table->decimal('pph_nominal', 16, 4)->default(0)->after('pph_persen');
                }
            });
        }

        if (Schema::hasTable('dat_retur_dtl')) {
            Schema::table('dat_retur_dtl', function (Blueprint $table) {
                if (!Schema::hasColumn('dat_retur_dtl', 'pph_persen')) {
                    $table->decimal('pph_persen', 5, 2)->default(0)->after('ppn_nominal');
                }
                if (!Schema::hasColumn('dat_retur_dtl', 'pph_nominal')) {
                    $table->decimal('pph_nominal', 16, 4)->default(0)->after('pph_persen');
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('dat_retur_hdr')) {
            Schema::table('dat_retur_hdr', function (Blueprint $table) {
                $cols = [];
                foreach (['pph_jenis', 'pph_persen', 'pph_nominal'] as $col) {
                    if (Schema::hasColumn('dat_retur_hdr', $col)) {
                        $cols[] = $col;
                    }
                }
                if (!empty($cols)) {
                    $table->dropColumn($cols);
                }
            });
        }

        if (Schema::hasTable('dat_retur_dtl')) {
            Schema::table('dat_retur_dtl', function (Blueprint $table) {
                $cols = [];
                foreach (['pph_persen', 'pph_nominal'] as $col) {
                    if (Schema::hasColumn('dat_retur_dtl', $col)) {
                        $cols[] = $col;
                    }
                }
                if (!empty($cols)) {
                    $table->dropColumn($cols);
                }
            });
        }
    }
};
