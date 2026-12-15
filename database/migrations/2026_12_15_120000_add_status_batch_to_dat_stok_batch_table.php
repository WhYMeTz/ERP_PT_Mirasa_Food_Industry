<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('dat_stok_batch') && !Schema::hasColumn('dat_stok_batch', 'status_batch')) {
            Schema::table('dat_stok_batch', function (Blueprint $table) {
                $table->string('status_batch', 20)->default('RELEASED')->after('sisa_qty');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('dat_stok_batch') && Schema::hasColumn('dat_stok_batch', 'status_batch')) {
            Schema::table('dat_stok_batch', function (Blueprint $table) {
                $table->dropColumn('status_batch');
            });
        }
    }
};
