<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('dat_adjustment_hdr') && !Schema::hasColumn('dat_adjustment_hdr', 'jurnal_id')) {
            Schema::table('dat_adjustment_hdr', function (Blueprint $table) {
                $table->unsignedBigInteger('jurnal_id')->nullable()->after('status_cd');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('dat_adjustment_hdr') && Schema::hasColumn('dat_adjustment_hdr', 'jurnal_id')) {
            Schema::table('dat_adjustment_hdr', function (Blueprint $table) {
                $table->dropColumn('jurnal_id');
            });
        }
    }
};
