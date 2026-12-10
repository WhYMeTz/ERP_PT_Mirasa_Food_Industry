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
            if (!Schema::hasColumn('dat_hutang_hdr', 'pph_jenis')) {
                $table->string('pph_jenis', 50)->nullable()->after('total_ppn');
            }
            if (!Schema::hasColumn('dat_hutang_hdr', 'pph_persen')) {
                $table->decimal('pph_persen', 5, 2)->default(0)->after('pph_jenis');
            }
            if (!Schema::hasColumn('dat_hutang_hdr', 'total_pph')) {
                $table->decimal('total_pph', 16, 4)->default(0)->after('pph_persen');
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('dat_hutang_hdr')) {
            return;
        }

        Schema::table('dat_hutang_hdr', function (Blueprint $table) {
            $cols = [];
            if (Schema::hasColumn('dat_hutang_hdr', 'total_pph')) {
                $cols[] = 'total_pph';
            }
            if (Schema::hasColumn('dat_hutang_hdr', 'pph_persen')) {
                $cols[] = 'pph_persen';
            }
            if (Schema::hasColumn('dat_hutang_hdr', 'pph_jenis')) {
                $cols[] = 'pph_jenis';
            }
            if (!empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};
