<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('dat_retur_hdr') && !Schema::hasColumn('dat_retur_hdr', 'lampiran_path')) {
            Schema::table('dat_retur_hdr', function (Blueprint $table) {
                $table->string('lampiran_path', 255)->nullable()->after('alasan_txt');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('dat_retur_hdr') && Schema::hasColumn('dat_retur_hdr', 'lampiran_path')) {
            Schema::table('dat_retur_hdr', function (Blueprint $table) {
                $table->dropColumn('lampiran_path');
            });
        }
    }
};
