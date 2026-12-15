<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('dat_transfer_hdr')) {
            Schema::table('dat_transfer_hdr', function (Blueprint $table) {
                if (!Schema::hasColumn('dat_transfer_hdr', 'no_segel')) {
                    $table->string('no_segel', 60)->nullable()->after('no_surat_jalan');
                }
                if (!Schema::hasColumn('dat_transfer_hdr', 'jurnal_id')) {
                    $table->unsignedBigInteger('jurnal_id')->nullable()->after('receive_notes');
                }
            });
        }

        if (Schema::hasTable('dat_transfer_dtl')) {
            Schema::table('dat_transfer_dtl', function (Blueprint $table) {
                if (!Schema::hasColumn('dat_transfer_dtl', 'qty_terima')) {
                    $table->decimal('qty_terima', 16, 4)->nullable()->after('qty_transfer');
                }
                if (!Schema::hasColumn('dat_transfer_dtl', 'qty_selisih')) {
                    $table->decimal('qty_selisih', 16, 4)->default(0)->after('qty_terima');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('dat_transfer_dtl')) {
            Schema::table('dat_transfer_dtl', function (Blueprint $table) {
                if (Schema::hasColumn('dat_transfer_dtl', 'qty_selisih')) {
                    $table->dropColumn('qty_selisih');
                }
                if (Schema::hasColumn('dat_transfer_dtl', 'qty_terima')) {
                    $table->dropColumn('qty_terima');
                }
            });
        }

        if (Schema::hasTable('dat_transfer_hdr')) {
            Schema::table('dat_transfer_hdr', function (Blueprint $table) {
                if (Schema::hasColumn('dat_transfer_hdr', 'jurnal_id')) {
                    $table->dropColumn('jurnal_id');
                }
                if (Schema::hasColumn('dat_transfer_hdr', 'no_segel')) {
                    $table->dropColumn('no_segel');
                }
            });
        }
    }
};
