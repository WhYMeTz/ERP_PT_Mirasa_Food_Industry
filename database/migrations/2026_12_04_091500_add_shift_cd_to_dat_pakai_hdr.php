<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('dat_pakai_hdr', 'shift_cd')) {
            Schema::table('dat_pakai_hdr', function (Blueprint $table) {
                $table->string('shift_cd', 10)->nullable()->after('pakai_tgl');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('dat_pakai_hdr', 'shift_cd')) {
            Schema::table('dat_pakai_hdr', function (Blueprint $table) {
                $table->dropColumn('shift_cd');
            });
        }
    }
};
