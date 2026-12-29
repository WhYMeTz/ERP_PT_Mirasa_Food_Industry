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
        if (Schema::hasTable('dat_bayar_hutang_hdr')) {
            Schema::table('dat_bayar_hutang_hdr', function (Blueprint $table) {
                if (!Schema::hasColumn('dat_bayar_hutang_hdr', 'jurnal_id')) {
                    $table->foreignId('jurnal_id')
                        ->nullable()
                        ->after('catatan')
                        ->constrained('dat_jurnal_hdr', 'jurnal_id')
                        ->onDelete('set null');
                }
                if (!Schema::hasColumn('dat_bayar_hutang_hdr', 'alasan_void')) {
                    $table->string('alasan_void', 255)->nullable()->after('status_cd');
                }
                if (!Schema::hasColumn('dat_bayar_hutang_hdr', 'void_by')) {
                    $table->string('void_by', 100)->nullable()->after('alasan_void');
                }
                if (!Schema::hasColumn('dat_bayar_hutang_hdr', 'void_dt')) {
                    $table->timestamp('void_dt')->nullable()->after('void_by');
                }
            });
        }

        if (Schema::hasTable('dat_bayar_piutang_hdr')) {
            Schema::table('dat_bayar_piutang_hdr', function (Blueprint $table) {
                if (!Schema::hasColumn('dat_bayar_piutang_hdr', 'jurnal_id')) {
                    $table->foreignId('jurnal_id')
                        ->nullable()
                        ->after('catatan')
                        ->constrained('dat_jurnal_hdr', 'jurnal_id')
                        ->onDelete('set null');
                }
                if (!Schema::hasColumn('dat_bayar_piutang_hdr', 'alasan_void')) {
                    $table->string('alasan_void', 255)->nullable()->after('status_cd');
                }
                if (!Schema::hasColumn('dat_bayar_piutang_hdr', 'void_by')) {
                    $table->string('void_by', 100)->nullable()->after('alasan_void');
                }
                if (!Schema::hasColumn('dat_bayar_piutang_hdr', 'void_dt')) {
                    $table->timestamp('void_dt')->nullable()->after('void_by');
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('dat_bayar_hutang_hdr')) {
            Schema::table('dat_bayar_hutang_hdr', function (Blueprint $table) {
                if (Schema::hasColumn('dat_bayar_hutang_hdr', 'jurnal_id')) {
                    $table->dropForeign(['jurnal_id']);
                    $table->dropColumn('jurnal_id');
                }
                foreach (['alasan_void', 'void_by', 'void_dt'] as $col) {
                    if (Schema::hasColumn('dat_bayar_hutang_hdr', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }

        if (Schema::hasTable('dat_bayar_piutang_hdr')) {
            Schema::table('dat_bayar_piutang_hdr', function (Blueprint $table) {
                if (Schema::hasColumn('dat_bayar_piutang_hdr', 'jurnal_id')) {
                    $table->dropForeign(['jurnal_id']);
                    $table->dropColumn('jurnal_id');
                }
                foreach (['alasan_void', 'void_by', 'void_dt'] as $col) {
                    if (Schema::hasColumn('dat_bayar_piutang_hdr', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
    }
};
