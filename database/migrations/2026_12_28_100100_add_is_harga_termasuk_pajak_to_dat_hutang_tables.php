<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tambahkan kolom is_harga_termasuk_pajak pada dat_hutang_hdr dan dat_hutang_dtl
     * agar status Harga Termasuk PPN (Include PPN) tersimpan dan tidak reset saat edit faktur.
     */
    public function up(): void
    {
        if (Schema::hasTable('dat_hutang_hdr') && !Schema::hasColumn('dat_hutang_hdr', 'is_harga_termasuk_pajak')) {
            Schema::table('dat_hutang_hdr', function (Blueprint $table) {
                $table->boolean('is_harga_termasuk_pajak')->default(false)->after('total_ppn');
            });
        }

        if (Schema::hasTable('dat_hutang_dtl') && !Schema::hasColumn('dat_hutang_dtl', 'is_harga_termasuk_pajak')) {
            Schema::table('dat_hutang_dtl', function (Blueprint $table) {
                $table->boolean('is_harga_termasuk_pajak')->default(false)->after('ppn_tipe');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('dat_hutang_hdr') && Schema::hasColumn('dat_hutang_hdr', 'is_harga_termasuk_pajak')) {
            Schema::table('dat_hutang_hdr', function (Blueprint $table) {
                $table->dropColumn('is_harga_termasuk_pajak');
            });
        }

        if (Schema::hasTable('dat_hutang_dtl') && Schema::hasColumn('dat_hutang_dtl', 'is_harga_termasuk_pajak')) {
            Schema::table('dat_hutang_dtl', function (Blueprint $table) {
                $table->dropColumn('is_harga_termasuk_pajak');
            });
        }
    }
};
