<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('dat_retur_hdr')) {
            Schema::table('dat_retur_hdr', function (Blueprint $table) {
                if (!Schema::hasColumn('dat_retur_hdr', 'dpp_nominal')) {
                    $table->decimal('dpp_nominal', 16, 4)->default(0)->after('total_nominal');
                }
                if (!Schema::hasColumn('dat_retur_hdr', 'ppn_persen')) {
                    $table->decimal('ppn_persen', 5, 2)->default(0)->after('dpp_nominal');
                }
                if (!Schema::hasColumn('dat_retur_hdr', 'ppn_nominal')) {
                    $table->decimal('ppn_nominal', 16, 4)->default(0)->after('ppn_persen');
                }
            });
        }

        if (Schema::hasTable('dat_retur_dtl')) {
            Schema::table('dat_retur_dtl', function (Blueprint $table) {
                if (!Schema::hasColumn('dat_retur_dtl', 'dpp_nominal')) {
                    $table->decimal('dpp_nominal', 16, 4)->default(0)->after('subtotal_nominal');
                }
                if (!Schema::hasColumn('dat_retur_dtl', 'ppn_persen')) {
                    $table->decimal('ppn_persen', 5, 2)->default(0)->after('dpp_nominal');
                }
                if (!Schema::hasColumn('dat_retur_dtl', 'ppn_nominal')) {
                    $table->decimal('ppn_nominal', 16, 4)->default(0)->after('ppn_persen');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('dat_retur_dtl')) {
            Schema::table('dat_retur_dtl', function (Blueprint $table) {
                $cols = array_filter(['dpp_nominal', 'ppn_persen', 'ppn_nominal'], fn ($c) => Schema::hasColumn('dat_retur_dtl', $c));
                if (!empty($cols)) {
                    $table->dropColumn(array_values($cols));
                }
            });
        }

        if (Schema::hasTable('dat_retur_hdr')) {
            Schema::table('dat_retur_hdr', function (Blueprint $table) {
                $cols = array_filter(['dpp_nominal', 'ppn_persen', 'ppn_nominal'], fn ($c) => Schema::hasColumn('dat_retur_hdr', $c));
                if (!empty($cols)) {
                    $table->dropColumn(array_values($cols));
                }
            });
        }
    }
};
