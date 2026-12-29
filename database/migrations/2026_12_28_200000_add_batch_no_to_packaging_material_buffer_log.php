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
        if (!Schema::hasTable('dat_packaging_material_buffer_log')) {
            return;
        }

        if (!Schema::hasColumn('dat_packaging_material_buffer_log', 'batch_no')) {
            Schema::table('dat_packaging_material_buffer_log', function (Blueprint $table) {
                $table->string('batch_no', 80)->nullable()->after('gudang_id');
                $table->index(['gudang_id', 'barang_id', 'batch_no'], 'idx_pck_mat_buf_gdg_brg_batch');
            });
        }

        // Backfill batch_no untuk log lama & rekalkulasi saldo_akhir per (entitas, barang_id, batch_no)
        $gudangMap = MstGudang::query()->get()->keyBy('gudang_id');
        $resolveEntity = function (?int $gId) use ($gudangMap): string {
            if ($gId && isset($gudangMap[$gId])) {
                return MstGudang::resolveEntityFilterCode($gudangMap[$gId]);
            }
            return 'MFI';
        };

        $pakaiBatchMap = Schema::hasTable('dat_pakai_dtl')
            ? DB::table('dat_pakai_dtl')
                ->where('deleted_st', false)
                ->whereNotNull('batch_no')
                ->where('batch_no', '!=', '')
                ->orderBy('pakaidtl_id', 'asc')
                ->get(['pakai_id', 'barang_id', 'batch_no'])
                ->groupBy(fn ($r) => $r->pakai_id . ':' . $r->barang_id)
                ->map(fn ($grp) => trim((string) $grp->first()->batch_no))
                ->all()
            : [];

        $packBatchMap = Schema::hasTable('dat_packaging_dtl')
            ? DB::table('dat_packaging_dtl')
                ->where('deleted_st', false)
                ->whereNotNull('batch_no')
                ->where('batch_no', '!=', '')
                ->orderBy('packdtl_id', 'asc')
                ->get(['pack_id', 'barang_id', 'batch_no'])
                ->groupBy(fn ($r) => $r->pack_id . ':' . $r->barang_id)
                ->map(fn ($grp) => trim((string) $grp->first()->batch_no))
                ->all()
            : [];

        $logs = DB::table('dat_packaging_material_buffer_log')
            ->orderBy('buffer_log_id', 'asc')
            ->get();

        $runningSaldo = [];
        $lastActiveBatchByKey = [];

        foreach ($logs as $log) {
            $ent = $resolveEntity($log->gudang_id ? (int) $log->gudang_id : null);
            $brgId = (int) $log->barang_id;
            $baseKey = $ent . ':' . $brgId;

            $batchNo = trim((string) ($log->batch_no ?? ''));
            if ($batchNo === '' && !empty($log->pakai_id)) {
                $batchNo = (string) ($pakaiBatchMap[$log->pakai_id . ':' . $brgId] ?? '');
            }
            if ($batchNo === '' && !empty($log->pack_id)) {
                $batchNo = (string) ($packBatchMap[$log->pack_id . ':' . $brgId] ?? '');
            }
            if ($batchNo === '' && !empty($log->keterangan_txt) && preg_match('/\[Batch:\s*([^\]]+)\]/i', (string) $log->keterangan_txt, $m)) {
                $batchNo = trim((string) $m[1]);
            }
            if ($batchNo === '' && isset($lastActiveBatchByKey[$baseKey])) {
                $batchNo = $lastActiveBatchByKey[$baseKey];
            }

            $batchNormalized = $batchNo !== '' ? $batchNo : null;
            $batchKey = $baseKey . ':' . ($batchNormalized ?? '__NO_BATCH__');

            $prev = $runningSaldo[$batchKey] ?? 0.0;
            $isIn = in_array(strtoupper((string) $log->tipe_transaksi), ['IN_BPPB', 'VOID_IN'], true);
            $next = $isIn
                ? round($prev + (float) $log->qty, 4)
                : round(max(0.0, $prev - (float) $log->qty), 4);
            $runningSaldo[$batchKey] = $next;

            if ($batchNormalized !== null && ($isIn || $next > 0.0001)) {
                $lastActiveBatchByKey[$baseKey] = $batchNormalized;
            }

            DB::table('dat_packaging_material_buffer_log')
                ->where('buffer_log_id', $log->buffer_log_id)
                ->update([
                    'batch_no'    => $batchNormalized,
                    'saldo_akhir' => $next,
                ]);
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('dat_packaging_material_buffer_log') && Schema::hasColumn('dat_packaging_material_buffer_log', 'batch_no')) {
            Schema::table('dat_packaging_material_buffer_log', function (Blueprint $table) {
                $table->dropIndex('idx_pck_mat_buf_gdg_brg_batch');
                $table->dropColumn('batch_no');
            });
        }
    }
};
