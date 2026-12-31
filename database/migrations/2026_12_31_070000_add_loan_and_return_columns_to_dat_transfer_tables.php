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
                if (!Schema::hasColumn('dat_transfer_hdr', 'tipe_transfer')) {
                    $table->string('tipe_transfer', 30)->default('INTERNAL')->after('status_st');
                }
                if (!Schema::hasColumn('dat_transfer_hdr', 'loan_status_st')) {
                    $table->string('loan_status_st', 30)->default('NONE')->after('tipe_transfer');
                }
                if (!Schema::hasColumn('dat_transfer_hdr', 'ref_transfer_id')) {
                    $table->unsignedBigInteger('ref_transfer_id')->nullable()->after('loan_status_st');
                    $table->index('ref_transfer_id', 'idx_dat_transfer_hdr_ref_transfer_id');
                }
                if (!Schema::hasColumn('dat_transfer_hdr', 'return_mode')) {
                    $table->string('return_mode', 20)->nullable()->after('ref_transfer_id');
                }
                if (!Schema::hasColumn('dat_transfer_hdr', 'total_nilai_pinjaman')) {
                    $table->decimal('total_nilai_pinjaman', 16, 4)->default(0)->after('total_nilai');
                }
                if (!Schema::hasColumn('dat_transfer_hdr', 'total_nilai_dikembalikan')) {
                    $table->decimal('total_nilai_dikembalikan', 16, 4)->default(0)->after('total_nilai_pinjaman');
                }
            });
        }

        if (Schema::hasTable('dat_transfer_dtl')) {
            Schema::table('dat_transfer_dtl', function (Blueprint $table) {
                if (!Schema::hasColumn('dat_transfer_dtl', 'qty_dikembalikan')) {
                    $table->decimal('qty_dikembalikan', 16, 4)->default(0)->after('qty_selisih');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('dat_transfer_dtl')) {
            Schema::table('dat_transfer_dtl', function (Blueprint $table) {
                if (Schema::hasColumn('dat_transfer_dtl', 'qty_dikembalikan')) {
                    $table->dropColumn('qty_dikembalikan');
                }
            });
        }

        if (Schema::hasTable('dat_transfer_hdr')) {
            Schema::table('dat_transfer_hdr', function (Blueprint $table) {
                if (Schema::hasColumn('dat_transfer_hdr', 'ref_transfer_id')) {
                    $table->dropIndex('idx_dat_transfer_hdr_ref_transfer_id');
                    $table->dropColumn('ref_transfer_id');
                }
                foreach (['total_nilai_dikembalikan', 'total_nilai_pinjaman', 'return_mode', 'loan_status_st', 'tipe_transfer'] as $col) {
                    if (Schema::hasColumn('dat_transfer_hdr', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
    }
};
