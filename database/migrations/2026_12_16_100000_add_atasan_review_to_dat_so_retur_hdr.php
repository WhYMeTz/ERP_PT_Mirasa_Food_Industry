<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('dat_so_retur_hdr', function (Blueprint $table) {
            if (!Schema::hasColumn('dat_so_retur_hdr', 'atasan_reviewed_st')) {
                $table->boolean('atasan_reviewed_st')->default(false)->after('status_cd');
            }
            if (!Schema::hasColumn('dat_so_retur_hdr', 'atasan_reviewed_by')) {
                $table->string('atasan_reviewed_by', 100)->nullable()->after('atasan_reviewed_st');
            }
            if (!Schema::hasColumn('dat_so_retur_hdr', 'atasan_reviewed_at')) {
                $table->timestamp('atasan_reviewed_at')->nullable()->after('atasan_reviewed_by');
            }
            if (!Schema::hasColumn('dat_so_retur_hdr', 'atasan_catatan')) {
                $table->text('atasan_catatan')->nullable()->after('atasan_reviewed_at');
            }
        });
    }

    public function down(): void
    {
        Schema::table('dat_so_retur_hdr', function (Blueprint $table) {
            foreach (['atasan_catatan', 'atasan_reviewed_at', 'atasan_reviewed_by', 'atasan_reviewed_st'] as $col) {
                if (Schema::hasColumn('dat_so_retur_hdr', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
