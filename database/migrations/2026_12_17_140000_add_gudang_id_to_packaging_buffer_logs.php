<?php

use App\Models\MasterData\MstGudang;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('dat_packaging_material_buffer_log') && !Schema::hasColumn('dat_packaging_material_buffer_log', 'gudang_id')) {
            Schema::table('dat_packaging_material_buffer_log', function (Blueprint $table) {
                $table->unsignedBigInteger('gudang_id')->nullable()->after('barang_id');
                $table->index(['gudang_id', 'barang_id'], 'idx_pck_mat_buf_gdg_brg');
            });
        }

        if (Schema::hasTable('dat_packaging_buffer_log') && !Schema::hasColumn('dat_packaging_buffer_log', 'gudang_id')) {
            Schema::table('dat_packaging_buffer_log', function (Blueprint $table) {
                $table->unsignedBigInteger('gudang_id')->nullable()->after('barang_jadi_id');
                $table->index(['gudang_id', 'barang_jadi_id'], 'idx_pck_pack_buf_gdg_fg');
            });
        }

        $defaultGudangId = (int) (DB::table('mst_gudang')
            ->where('deleted_st', false)
            ->where('active_st', true)
            ->orderBy('gudang_id')
            ->value('gudang_id') ?? 1);

        $gudangMap = MstGudang::query()->get()->keyBy('gudang_id');
        $resolveEntity = function (?int $gId) use ($gudangMap): string {
            if ($gId && isset($gudangMap[$gId])) {
                return MstGudang::resolveEntityFilterCode($gudangMap[$gId]);
            }
            return 'MFI';
        };

        // 1. Backfill gudang_id & rekalkulasi saldo_akhir per entitas pada dat_packaging_material_buffer_log
        if (Schema::hasTable('dat_packaging_material_buffer_log') && Schema::hasColumn('dat_packaging_material_buffer_log', 'gudang_id')) {
            $packGudangs = Schema::hasTable('dat_packaging_hdr')
                ? DB::table('dat_packaging_hdr')->pluck('gudang_id', 'pack_id')
                : collect();
            $pakaiRows = Schema::hasTable('dat_pakai_hdr')
                ? DB::table('dat_pakai_hdr')->get(['pakai_id', 'gudang_id', 'gudang_tujuan_id'])->keyBy('pakai_id')
                : collect();

            $matLogs = DB::table('dat_packaging_material_buffer_log')
                ->orderBy('buffer_log_id', 'asc')
                ->get();

            $runningMat = [];
            foreach ($matLogs as $log) {
                $gId = $log->gudang_id ? (int) $log->gudang_id : null;
                if (!$gId && $log->pack_id && isset($packGudangs[$log->pack_id])) {
                    $gId = (int) $packGudangs[$log->pack_id];
                }
                if (!$gId && $log->pakai_id && isset($pakaiRows[$log->pakai_id])) {
                    $pkRow = $pakaiRows[$log->pakai_id];
                    $gId = (int) ($pkRow->gudang_tujuan_id ?: $pkRow->gudang_id ?: $defaultGudangId);
                }
                if (!$gId) {
                    $gId = $defaultGudangId;
                }

                $entKey = $resolveEntity($gId) . ':' . (int) $log->barang_id;
                $prev = $runningMat[$entKey] ?? 0.0;
                $isIn = in_array(strtoupper((string) $log->tipe_transaksi), ['IN_BPPB', 'VOID_IN'], true);
                $next = $isIn ? round($prev + (float) $log->qty, 4) : round(max(0.0, $prev - (float) $log->qty), 4);
                $runningMat[$entKey] = $next;

                DB::table('dat_packaging_material_buffer_log')
                    ->where('buffer_log_id', $log->buffer_log_id)
                    ->update([
                        'gudang_id'   => $gId,
                        'saldo_akhir' => $next,
                    ]);
            }
        }

        // 2. Backfill gudang_id & rekalkulasi saldo_akhir_pack per entitas pada dat_packaging_buffer_log
        if (Schema::hasTable('dat_packaging_buffer_log') && Schema::hasColumn('dat_packaging_buffer_log', 'gudang_id')) {
            $packGudangs = Schema::hasTable('dat_packaging_hdr')
                ? DB::table('dat_packaging_hdr')->pluck('gudang_id', 'pack_id')
                : collect();

            $packLogs = DB::table('dat_packaging_buffer_log')
                ->where('deleted_st', false)
                ->orderBy('buffer_id', 'asc')
                ->get();

            $runningPack = [];
            foreach ($packLogs as $log) {
                $gId = $log->gudang_id ? (int) $log->gudang_id : null;
                if (!$gId && $log->pack_id && isset($packGudangs[$log->pack_id])) {
                    $gId = (int) $packGudangs[$log->pack_id];
                }
                if (!$gId) {
                    $gId = $defaultGudangId;
                }

                $entKey = $resolveEntity($gId) . ':' . (int) $log->barang_jadi_id;
                $prev = $runningPack[$entKey] ?? 0.0;
                $isIn = in_array(strtoupper((string) $log->tipe_transaksi), ['IN', 'VOID_IN'], true);
                $next = $isIn ? round($prev + (float) $log->qty_pack, 4) : round(max(0.0, $prev - (float) $log->qty_pack), 4);
                $runningPack[$entKey] = $next;

                DB::table('dat_packaging_buffer_log')
                    ->where('buffer_id', $log->buffer_id)
                    ->update([
                        'gudang_id'        => $gId,
                        'saldo_akhir_pack' => $next,
                    ]);
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('dat_packaging_material_buffer_log') && Schema::hasColumn('dat_packaging_material_buffer_log', 'gudang_id')) {
            Schema::table('dat_packaging_material_buffer_log', function (Blueprint $table) {
                $table->dropIndex('idx_pck_mat_buf_gdg_brg');
                $table->dropColumn('gudang_id');
            });
        }

        if (Schema::hasTable('dat_packaging_buffer_log') && Schema::hasColumn('dat_packaging_buffer_log', 'gudang_id')) {
            Schema::table('dat_packaging_buffer_log', function (Blueprint $table) {
                $table->dropIndex('idx_pck_pack_buf_gdg_fg');
                $table->dropColumn('gudang_id');
            });
        }
    }
};
