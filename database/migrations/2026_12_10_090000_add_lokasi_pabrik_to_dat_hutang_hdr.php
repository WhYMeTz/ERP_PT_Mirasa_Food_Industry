<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('dat_hutang_hdr')) {
            return;
        }

        Schema::table('dat_hutang_hdr', function (Blueprint $table) {
            if (!Schema::hasColumn('dat_hutang_hdr', 'lokasi_pabrik')) {
                $table->string('lokasi_pabrik', 20)->nullable()->index()->after('periode_bulan');
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('dat_hutang_hdr')) {
            return;
        }

        Schema::table('dat_hutang_hdr', function (Blueprint $table) {
            if (Schema::hasColumn('dat_hutang_hdr', 'lokasi_pabrik')) {
                $table->dropColumn('lokasi_pabrik');
            }
        });
    }
};
