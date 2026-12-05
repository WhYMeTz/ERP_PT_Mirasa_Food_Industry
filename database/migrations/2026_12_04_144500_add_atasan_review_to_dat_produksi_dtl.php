<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('dat_produksi_dtl', function (Blueprint $table) {
            if (!Schema::hasColumn('dat_produksi_dtl', 'atasan_reviewed_st')) {
                $table->boolean('atasan_reviewed_st')->default(false)->after('verif_catatan');
            }
            if (!Schema::hasColumn('dat_produksi_dtl', 'atasan_reviewed_by')) {
                $table->string('atasan_reviewed_by', 100)->nullable()->after('atasan_reviewed_st');
            }
            if (!Schema::hasColumn('dat_produksi_dtl', 'atasan_reviewed_at')) {
                $table->timestamp('atasan_reviewed_at')->nullable()->after('atasan_reviewed_by');
            }
            if (!Schema::hasColumn('dat_produksi_dtl', 'atasan_catatan')) {
                $table->text('atasan_catatan')->nullable()->after('atasan_reviewed_at');
            }
        });
    }

    public function down(): void
    {
        Schema::table('dat_produksi_dtl', function (Blueprint $table) {
            foreach (['atasan_catatan', 'atasan_reviewed_at', 'atasan_reviewed_by', 'atasan_reviewed_st'] as $col) {
                if (Schema::hasColumn('dat_produksi_dtl', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
