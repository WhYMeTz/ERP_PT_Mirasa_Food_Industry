<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('dat_terima_hdr', 'tgl_batas_retur')) {
            Schema::table('dat_terima_hdr', function (Blueprint $table) {
                $table->date('tgl_batas_retur')->nullable()->after('tgl_jatuh_tempo');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('dat_terima_hdr', 'tgl_batas_retur')) {
            Schema::table('dat_terima_hdr', function (Blueprint $table) {
                $table->dropColumn('tgl_batas_retur');
            });
        }
    }
};
