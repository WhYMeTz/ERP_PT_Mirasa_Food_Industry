<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('dat_adjustment_dtl') && !Schema::hasColumn('dat_adjustment_dtl', 'grade_cd')) {
            Schema::table('dat_adjustment_dtl', function (Blueprint $table) {
                $table->string('grade_cd', 20)->nullable()->after('batch_no');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('dat_adjustment_dtl') && Schema::hasColumn('dat_adjustment_dtl', 'grade_cd')) {
            Schema::table('dat_adjustment_dtl', function (Blueprint $table) {
                $table->dropColumn('grade_cd');
            });
        }
    }
};
