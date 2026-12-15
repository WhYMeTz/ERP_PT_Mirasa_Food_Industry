<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('mst_gudang')) {
            Schema::table('mst_gudang', function (Blueprint $table) {
                if (!Schema::hasColumn('mst_gudang', 'entity_cd')) {
                    $table->string('entity_cd', 20)->nullable()->after('tipe_gudang_cd');
                }
            });

            if (Schema::hasColumn('mst_gudang', 'entity_cd')) {
                $gudangs = DB::table('mst_gudang')
                    ->whereNull('entity_cd')
                    ->get(['gudang_id', 'gudang_cd', 'gudang_nm']);

                foreach ($gudangs as $gudang) {
                    $combined = trim(($gudang->gudang_cd ?? '') . ' ' . ($gudang->gudang_nm ?? ''));
                    $entityCd = null;

                    if (stripos($combined, 'BMB') !== false || stripos($combined, 'Bahtera') !== false) {
                        $entityCd = 'BMB';
                    } elseif (stripos($combined, 'MFI') !== false || stripos($combined, 'Mirasa') !== false) {
                        $entityCd = 'MFI';
                    }

                    if ($entityCd !== null) {
                        DB::table('mst_gudang')
                            ->where('gudang_id', $gudang->gudang_id)
                            ->update(['entity_cd' => $entityCd]);
                    }
                }
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('mst_gudang') && Schema::hasColumn('mst_gudang', 'entity_cd')) {
            Schema::table('mst_gudang', function (Blueprint $table) {
                $table->dropColumn('entity_cd');
            });
        }
    }
};
