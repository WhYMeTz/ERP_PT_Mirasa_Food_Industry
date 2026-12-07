<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('dat_produksi_dtl', function (Blueprint $table) {
            if (!Schema::hasColumn('dat_produksi_dtl', 'verif_status')) {
                $table->string('verif_status', 20)->default('VERIFIED')->after('keterangan_txt');
            }
            if (!Schema::hasColumn('dat_produksi_dtl', 'qty_terima_gudang')) {
                $table->decimal('qty_terima_gudang', 16, 4)->nullable()->after('verif_status');
            }
            if (!Schema::hasColumn('dat_produksi_dtl', 'selisih_qty')) {
                $table->decimal('selisih_qty', 16, 4)->default(0)->after('qty_terima_gudang');
            }
            if (!Schema::hasColumn('dat_produksi_dtl', 'verif_by')) {
                $table->string('verif_by', 100)->nullable()->after('selisih_qty');
            }
            if (!Schema::hasColumn('dat_produksi_dtl', 'verif_at')) {
                $table->timestamp('verif_at')->nullable()->after('verif_by');
            }
            if (!Schema::hasColumn('dat_produksi_dtl', 'verif_catatan')) {
                $table->text('verif_catatan')->nullable()->after('verif_at');
            }
        });

        // Sinkronkan qty_terima_gudang data historis agar selaras dengan qty_hasil
        DB::table('dat_produksi_dtl')
            ->whereNull('qty_terima_gudang')
            ->update(['qty_terima_gudang' => DB::raw('qty_hasil')]);
    }

    public function down(): void
    {
        Schema::table('dat_produksi_dtl', function (Blueprint $table) {
            $cols = ['verif_status', 'qty_terima_gudang', 'selisih_qty', 'verif_by', 'verif_at', 'verif_catatan'];
            foreach ($cols as $col) {
                if (Schema::hasColumn('dat_produksi_dtl', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
