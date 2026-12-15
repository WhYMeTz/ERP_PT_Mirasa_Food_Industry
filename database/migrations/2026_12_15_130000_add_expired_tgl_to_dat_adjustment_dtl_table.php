<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('dat_adjustment_dtl') && !Schema::hasColumn('dat_adjustment_dtl', 'expired_tgl')) {
            Schema::table('dat_adjustment_dtl', function (Blueprint $table) {
                $table->date('expired_tgl')->nullable()->after('grade_cd');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('dat_adjustment_dtl') && Schema::hasColumn('dat_adjustment_dtl', 'expired_tgl')) {
            Schema::table('dat_adjustment_dtl', function (Blueprint $table) {
                $table->dropColumn('expired_tgl');
            });
        }
    }
};
