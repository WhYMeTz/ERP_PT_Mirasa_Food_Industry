<?php

namespace App\Models\Produksi;

use App\Models\MasterData\MstBarang;
use App\Models\MasterData\MstGudang;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Schema;

class DatPackagingMaterialBufferLog extends Model
{
    protected $table = 'dat_packaging_material_buffer_log';
    protected $primaryKey = 'buffer_log_id';

    protected $fillable = [
        'barang_id',
        'gudang_id',
        'batch_no',
        'pakai_id',
        'pack_id',
        'transaksi_tgl',
        'tipe_transaksi',
        'qty',
        'saldo_akhir',
        'satuan_cd',
        'keterangan_txt',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'transaksi_tgl' => 'date',
        'qty'           => 'decimal:4',
        'saldo_akhir'   => 'decimal:4',
    ];

    public function barang(): BelongsTo
    {
        return $this->belongsTo(MstBarang::class, 'barang_id', 'barang_id');
    }

    public function gudang(): BelongsTo
    {
        return $this->belongsTo(MstGudang::class, 'gudang_id', 'gudang_id');
    }

    public function pakai(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Gudang\DatPakaiHdr::class, 'pakai_id', 'pakai_id');
    }

    public function packaging(): BelongsTo
    {
        return $this->belongsTo(DatPackagingHdr::class, 'pack_id', 'pack_id');
    }

    public static function normalizeBatchNo(?string $batchNo): ?string
    {
        $clean = trim((string) ($batchNo ?? ''));
        return $clean !== '' ? $clean : null;
    }

    public static function resolveTargetGudangId(?int $gudangId = null, ?int $packId = null, ?int $pakaiId = null): ?int
    {
        if ($gudangId && $gudangId > 0) {
            return $gudangId;
        }
        if ($packId && $packId > 0) {
            $pGdg = DatPackagingHdr::where('pack_id', $packId)->value('gudang_id');
            if ($pGdg) {
                return (int) $pGdg;
            }
        }
        if ($pakaiId && $pakaiId > 0) {
            $pk = \App\Models\Gudang\DatPakaiHdr::where('pakai_id', $pakaiId)->first(['gudang_id', 'gudang_tujuan_id']);
            if ($pk) {
                $g = $pk->gudang_tujuan_id ?: $pk->gudang_id;
                if ($g) {
                    return (int) $g;
                }
            }
        }
        return MstGudang::resolveEntityPrimaryGudangId('MFI');
    }

    private static function resolveEntityCodeFromArg(int|string|null $gudangOrEntity): ?string
    {
        if ($gudangOrEntity === null || $gudangOrEntity === '' || strtoupper((string) $gudangOrEntity) === 'ALL') {
            return null;
        }
        if (is_int($gudangOrEntity) || (is_string($gudangOrEntity) && ctype_digit(trim($gudangOrEntity)))) {
            $gObj = MstGudang::find((int) $gudangOrEntity);
            return $gObj ? MstGudang::resolveEntityFilterCode($gObj) : 'MFI';
        }
        return MstGudang::normalizeFilterCode((string) $gudangOrEntity);
    }

    private static function applyEntityWhere($query, ?string $entityCode): void
    {
        if ($entityCode === null) {
            return;
        }
        $gudangIds = MstGudang::getEntityGudangIds($entityCode);
        $query->where(function ($q) use ($gudangIds, $entityCode) {
            if (!empty($gudangIds)) {
                $q->whereIn('gudang_id', $gudangIds);
            } else {
                $q->whereRaw('1 = 0');
            }
            if ($entityCode === 'MFI') {
                $q->orWhereNull('gudang_id');
            }
        });
    }

    /**
     * Saldo berjalan ruang kemas.
     * - Jika $batchNo diisi (non-empty): mengembalikan saldo spesifik batch tersebut.
     * - Jika $batchNo null: mengembalikan akumulasi saldo seluruh batch aktif untuk barang & lokasi tersebut.
     */
    public static function currentSaldo(int $barangId, int|string|null $gudangOrEntity = null, ?string $batchNo = null): float
    {
        if (!Schema::hasTable('dat_packaging_material_buffer_log')) {
            return 0.0;
        }

        $hasGudangCol = Schema::hasColumn('dat_packaging_material_buffer_log', 'gudang_id');
        $hasBatchCol = Schema::hasColumn('dat_packaging_material_buffer_log', 'batch_no');
        $entityCode = $hasGudangCol ? self::resolveEntityCodeFromArg($gudangOrEntity) : null;
        $normBatch = self::normalizeBatchNo($batchNo);

        if ($hasBatchCol && $normBatch !== null) {
            $q = self::where('barang_id', $barangId)
                ->where('batch_no', $normBatch);
            if ($hasGudangCol) {
                self::applyEntityWhere($q, $entityCode);
            }
            $latest = $q->orderByDesc('buffer_log_id')->value('saldo_akhir');
            return round((float) ($latest ?? 0), 4);
        }

        $q = self::query()
            ->where('barang_id', $barangId)
            ->orderByDesc('buffer_log_id');
        if ($hasGudangCol) {
            $q->with('gudang:gudang_id,gudang_cd,gudang_nm,entity_cd,active_st,deleted_st');
            self::applyEntityWhere($q, $entityCode);
        }

        $cols = ['buffer_log_id', 'saldo_akhir'];
        if ($hasGudangCol) {
            $cols[] = 'gudang_id';
        }
        if ($hasBatchCol) {
            $cols[] = 'batch_no';
        }

        $rows = $q->get($cols);
        $seenKeys = [];
        $total = 0.0;

        foreach ($rows as $row) {
            $ent = ($hasGudangCol && $row->gudang) ? MstGudang::resolveEntityFilterCode($row->gudang) : 'MFI';
            $bKey = $hasBatchCol ? (self::normalizeBatchNo($row->batch_no) ?? '__NO_BATCH__') : '__ALL__';
            $compositeKey = $ent . ':' . $bKey;

            if (!isset($seenKeys[$compositeKey])) {
                $seenKeys[$compositeKey] = true;
                $total += (float) $row->saldo_akhir;
            }
        }

        return round($total, 4);
    }

    /**
     * Daftar batch aktif (saldo > 0) di ruang kemas urut FIFO (masuk paling awal dulu).
     *
     * @return array<int, array{batch_no: ?string, saldo: float, pakai_id: ?int, gudang_id: ?int}>
     */
    public static function getActiveBatchesFifo(int $barangId, int|string|null $gudangOrEntity = null): array
    {
        if (!Schema::hasTable('dat_packaging_material_buffer_log')) {
            return [];
        }

        $hasGudangCol = Schema::hasColumn('dat_packaging_material_buffer_log', 'gudang_id');
        $hasBatchCol = Schema::hasColumn('dat_packaging_material_buffer_log', 'batch_no');
        $entityCode = $hasGudangCol ? self::resolveEntityCodeFromArg($gudangOrEntity) : null;

        $q = self::where('barang_id', $barangId)->orderBy('buffer_log_id', 'asc');
        if ($hasGudangCol) {
            self::applyEntityWhere($q, $entityCode);
        }

        $cols = ['buffer_log_id', 'pakai_id', 'tipe_transaksi', 'saldo_akhir'];
        if ($hasGudangCol) {
            $cols[] = 'gudang_id';
        }
        if ($hasBatchCol) {
            $cols[] = 'batch_no';
        }

        $rows = $q->get($cols);
        $stateByBatch = [];

        foreach ($rows as $row) {
            $bNorm = $hasBatchCol ? self::normalizeBatchNo($row->batch_no) : null;
            $key = $bNorm ?? '__NO_BATCH__';

            if (!isset($stateByBatch[$key])) {
                $stateByBatch[$key] = [
                    'batch_no'       => $bNorm,
                    'first_log_id'   => (int) $row->buffer_log_id,
                    'saldo'          => 0.0,
                    'pakai_id'       => $row->pakai_id ? (int) $row->pakai_id : null,
                    'gudang_id'      => ($hasGudangCol && $row->gudang_id) ? (int) $row->gudang_id : null,
                ];
            }

            $stateByBatch[$key]['saldo'] = round((float) $row->saldo_akhir, 4);
            if ($row->pakai_id && !$stateByBatch[$key]['pakai_id']) {
                $stateByBatch[$key]['pakai_id'] = (int) $row->pakai_id;
            }
            if ($hasGudangCol && $row->gudang_id) {
                $stateByBatch[$key]['gudang_id'] = (int) $row->gudang_id;
            }
        }

        $active = array_values(array_filter($stateByBatch, fn ($st) => $st['saldo'] > 0.0001));
        usort($active, fn ($a, $b) => $a['first_log_id'] <=> $b['first_log_id']);

        return $active;
    }

    public static function record(
        int $barangId,
        string $tipeTransaksi,
        float $qty,
        string $transaksiTgl,
        ?int $pakaiId = null,
        ?int $packId = null,
        ?string $satuanCd = null,
        ?string $keterangan = null,
        ?string $actor = null,
        ?int $gudangId = null,
        ?string $batchNo = null
    ): float {
        if ($qty <= 0 || !Schema::hasTable('dat_packaging_material_buffer_log')) {
            return self::currentSaldo($barangId, $gudangId, $batchNo);
        }

        $resolvedGudangId = self::resolveTargetGudangId($gudangId, $packId, $pakaiId);
        $hasBatchCol = Schema::hasColumn('dat_packaging_material_buffer_log', 'batch_no');
        $normBatch = $hasBatchCol ? self::normalizeBatchNo($batchNo) : null;

        // Jika batch_no kosong namun memakai pakai_id, usahakan mengambil batch_no riil dari dat_pakai_dtl
        if ($hasBatchCol && $normBatch === null && $pakaiId && $pakaiId > 0) {
            $fromPakai = \App\Models\Gudang\DatPakaiDtl::where('pakai_id', $pakaiId)
                ->where('barang_id', $barangId)
                ->where('deleted_st', false)
                ->whereNotNull('batch_no')
                ->where('batch_no', '!=', '')
                ->orderBy('pakaidtl_id', 'asc')
                ->value('batch_no');
            $normBatch = self::normalizeBatchNo($fromPakai);
        }

        $current = $hasBatchCol
            ? ($normBatch !== null
                ? self::currentSaldo($barangId, $resolvedGudangId, $normBatch)
                : self::currentSaldoForNullBatch($barangId, $resolvedGudangId))
            : self::currentSaldo($barangId, $resolvedGudangId);

        $isIn = in_array(strtoupper($tipeTransaksi), ['IN_BPPB', 'VOID_IN'], true);
        $newSaldo = $isIn ? round($current + $qty, 4) : round(max(0, $current - $qty), 4);
        $user = $actor ?: (auth()->user()?->name ?? 'System');

        $payload = [
            'barang_id'      => $barangId,
            'pakai_id'       => $pakaiId,
            'pack_id'        => $packId,
            'transaksi_tgl'  => $transaksiTgl,
            'tipe_transaksi' => strtoupper($tipeTransaksi),
            'qty'            => round($qty, 4),
            'saldo_akhir'    => $newSaldo,
            'satuan_cd'      => $satuanCd,
            'keterangan_txt' => $keterangan,
            'created_by'     => $user,
            'updated_by'     => $user,
        ];

        if (Schema::hasColumn('dat_packaging_material_buffer_log', 'gudang_id')) {
            $payload['gudang_id'] = $resolvedGudangId;
        }
        if ($hasBatchCol) {
            $payload['batch_no'] = $normBatch;
        }

        self::create($payload);

        return $newSaldo;
    }

    private static function currentSaldoForNullBatch(int $barangId, int|string|null $gudangOrEntity = null): float
    {
        $hasGudangCol = Schema::hasColumn('dat_packaging_material_buffer_log', 'gudang_id');
        $entityCode = $hasGudangCol ? self::resolveEntityCodeFromArg($gudangOrEntity) : null;

        $q = self::where('barang_id', $barangId)->whereNull('batch_no');
        if ($hasGudangCol) {
            self::applyEntityWhere($q, $entityCode);
        }

        return round((float) ($q->orderByDesc('buffer_log_id')->value('saldo_akhir') ?? 0), 4);
    }

    /**
     * Potong saldo buffer ruang kemas secara FIFO per batch untuk pemakaian pengemasan (OUT_PACK).
     * Jika $preferredBatchNo diisi dan memiliki saldo aktif, dipotong terlebih dahulu sebelum lanjut FIFO batch lain.
     *
     * @return array<int, array{batch_no: ?string, qty: float}>
     */
    public static function recordOutFifo(
        int $barangId,
        float $qty,
        string $transaksiTgl,
        ?int $pakaiId = null,
        ?int $packId = null,
        ?string $satuanCd = null,
        ?string $keterangan = null,
        ?string $actor = null,
        ?int $gudangId = null,
        ?string $preferredBatchNo = null
    ): array {
        if ($qty <= 0 || !Schema::hasTable('dat_packaging_material_buffer_log')) {
            return [];
        }

        $resolvedGudangId = self::resolveTargetGudangId($gudangId, $packId, $pakaiId);
        $hasBatchCol = Schema::hasColumn('dat_packaging_material_buffer_log', 'batch_no');
        $prefNorm = $hasBatchCol ? self::normalizeBatchNo($preferredBatchNo) : null;

        if (!$hasBatchCol) {
            self::record($barangId, 'OUT_PACK', $qty, $transaksiTgl, $pakaiId, $packId, $satuanCd, $keterangan, $actor, $resolvedGudangId);
            return [['batch_no' => null, 'qty' => round($qty, 4)]];
        }

        $activeBatches = self::getActiveBatchesFifo($barangId, $resolvedGudangId);

        // Prioritaskan batch yang dipilih (jika ada & masih bersaldo) di urutan depan
        if ($prefNorm !== null && !empty($activeBatches)) {
            usort($activeBatches, function ($a, $b) use ($prefNorm) {
                $aMatch = ($a['batch_no'] === $prefNorm) ? 0 : 1;
                $bMatch = ($b['batch_no'] === $prefNorm) ? 0 : 1;
                if ($aMatch !== $bMatch) {
                    return $aMatch <=> $bMatch;
                }
                return $a['first_log_id'] <=> $b['first_log_id'];
            });
        }

        $remaining = round($qty, 4);
        $consumed = [];

        foreach ($activeBatches as $ab) {
            if ($remaining <= 0.0001) {
                break;
            }
            $take = min($remaining, (float) $ab['saldo']);
            if ($take <= 0.0001) {
                continue;
            }
            self::record(
                $barangId,
                'OUT_PACK',
                $take,
                $transaksiTgl,
                $pakaiId ?: $ab['pakai_id'],
                $packId,
                $satuanCd,
                $keterangan,
                $actor,
                $ab['gudang_id'] ?: $resolvedGudangId,
                $ab['batch_no']
            );
            $consumed[] = ['batch_no' => $ab['batch_no'], 'qty' => round($take, 4)];
            $remaining = round($remaining - $take, 4);
        }

        // Jika masih ada sisa qty (buffer kosong/kurang), tetap catat pada preferredBatchNo agar audit tidak hilang
        if ($remaining > 0.0001) {
            self::record(
                $barangId,
                'OUT_PACK',
                $remaining,
                $transaksiTgl,
                $pakaiId,
                $packId,
                $satuanCd,
                $keterangan,
                $actor,
                $resolvedGudangId,
                $prefNorm
            );
            $consumed[] = ['batch_no' => $prefNorm, 'qty' => round($remaining, 4)];
        }

        return $consumed;
    }
}
