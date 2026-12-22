<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('dat_packaging_dtl') || Schema::hasColumn('dat_packaging_dtl', 'qty_rusak')) {
            return;
        }

        Schema::table('dat_packaging_dtl', function (Blueprint $table) {
            $table->decimal('qty_rusak', 15, 4)->default(0)->after('qty_aktual');
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('dat_packaging_dtl') || !Schema::hasColumn('dat_packaging_dtl', 'qty_rusak')) {
            return;
        }

        Schema::table('dat_packaging_dtl', function (Blueprint $table) {
            $table->dropColumn('qty_rusak');
        });
    }
};
