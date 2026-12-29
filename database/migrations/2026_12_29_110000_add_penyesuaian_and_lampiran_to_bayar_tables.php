<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('dat_bayar_hutang_hdr')) {
            Schema::table('dat_bayar_hutang_hdr', function (Blueprint $table) {
                if (!Schema::hasColumn('dat_bayar_hutang_hdr', 'biaya_admin_bank')) {
                    $table->decimal('biaya_admin_bank', 16, 2)->default(0)->after('total_bayar');
                }
                if (!Schema::hasColumn('dat_bayar_hutang_hdr', 'potongan_pelunasan')) {
                    $table->decimal('potongan_pelunasan', 16, 2)->default(0)->after('biaya_admin_bank');
                }
                if (!Schema::hasColumn('dat_bayar_hutang_hdr', 'selisih_pembulatan')) {
                    $table->decimal('selisih_pembulatan', 16, 2)->default(0)->after('potongan_pelunasan');
                }
                if (!Schema::hasColumn('dat_bayar_hutang_hdr', 'total_kas_keluar')) {
                    $table->decimal('total_kas_keluar', 16, 2)->default(0)->after('selisih_pembulatan');
                }
                if (!Schema::hasColumn('dat_bayar_hutang_hdr', 'lampiran_bukti')) {
                    $table->string('lampiran_bukti')->nullable()->after('catatan');
                }
            });
        }

        if (Schema::hasTable('dat_bayar_piutang_hdr')) {
            Schema::table('dat_bayar_piutang_hdr', function (Blueprint $table) {
                if (!Schema::hasColumn('dat_bayar_piutang_hdr', 'biaya_admin_bank')) {
                    $table->decimal('biaya_admin_bank', 16, 2)->default(0)->after('total_bayar');
                }
                if (!Schema::hasColumn('dat_bayar_piutang_hdr', 'potongan_pelunasan')) {
                    $table->decimal('potongan_pelunasan', 16, 2)->default(0)->after('biaya_admin_bank');
                }
                if (!Schema::hasColumn('dat_bayar_piutang_hdr', 'pph_nominal')) {
                    $table->decimal('pph_nominal', 16, 2)->default(0)->after('potongan_pelunasan');
                }
                if (!Schema::hasColumn('dat_bayar_piutang_hdr', 'selisih_pembulatan')) {
                    $table->decimal('selisih_pembulatan', 16, 2)->default(0)->after('pph_nominal');
                }
                if (!Schema::hasColumn('dat_bayar_piutang_hdr', 'total_kas_masuk')) {
                    $table->decimal('total_kas_masuk', 16, 2)->default(0)->after('selisih_pembulatan');
                }
                if (!Schema::hasColumn('dat_bayar_piutang_hdr', 'lampiran_bukti')) {
                    $table->string('lampiran_bukti')->nullable()->after('catatan');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('dat_bayar_hutang_hdr')) {
            Schema::table('dat_bayar_hutang_hdr', function (Blueprint $table) {
                $cols = array_filter([
                    'biaya_admin_bank',
                    'potongan_pelunasan',
                    'selisih_pembulatan',
                    'total_kas_keluar',
                    'lampiran_bukti',
                ], fn ($col) => Schema::hasColumn('dat_bayar_hutang_hdr', $col));

                if (!empty($cols)) {
                    $table->dropColumn(array_values($cols));
                }
            });
        }

        if (Schema::hasTable('dat_bayar_piutang_hdr')) {
            Schema::table('dat_bayar_piutang_hdr', function (Blueprint $table) {
                $cols = array_filter([
                    'biaya_admin_bank',
                    'potongan_pelunasan',
                    'pph_nominal',
                    'selisih_pembulatan',
                    'total_kas_masuk',
                    'lampiran_bukti',
                ], fn ($col) => Schema::hasColumn('dat_bayar_piutang_hdr', $col));

                if (!empty($cols)) {
                    $table->dropColumn(array_values($cols));
                }
            });
        }
    }
};
