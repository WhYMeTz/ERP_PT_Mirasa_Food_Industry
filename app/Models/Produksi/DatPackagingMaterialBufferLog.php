<?php

namespace App\Models\Produksi;

use App\Models\MasterData\MstBarang;
use App\Models\MasterData\MstGudang;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DatPackagingMaterialBufferLog extends Model
{
    protected $table = 'dat_packaging_material_buffer_log';
    protected $primaryKey = 'buffer_log_id';

    protected $fillable = [
        'barang_id',
        'gudang_id',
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

    public static function currentSaldo(int $barangId, int|string|null $gudangOrEntity = null): float
    {
        if (!\Illuminate\Support\Facades\Schema::hasTable('dat_packaging_material_buffer_log')) {
            return 0.0;
        }

        $hasGudangCol = \Illuminate\Support\Facades\Schema::hasColumn('dat_packaging_material_buffer_log', 'gudang_id');

        if ($hasGudangCol && $gudangOrEntity !== null && $gudangOrEntity !== '' && strtoupper((string) $gudangOrEntity) !== 'ALL') {
            if (is_int($gudangOrEntity) || (is_string($gudangOrEntity) && ctype_digit(trim($gudangOrEntity)))) {
                $gObj = MstGudang::find((int) $gudangOrEntity);
                $entityCode = $gObj ? MstGudang::resolveEntityFilterCode($gObj) : 'MFI';
            } else {
                $entityCode = MstGudang::normalizeFilterCode((string) $gudangOrEntity);
            }

            $gudangIds = MstGudang::getEntityGudangIds($entityCode);
            $latest = self::where('barang_id', $barangId)
                ->where(function ($q) use ($gudangIds, $entityCode) {
                    if (!empty($gudangIds)) {
                        $q->whereIn('gudang_id', $gudangIds);
                    } else {
                        $q->whereRaw('1 = 0');
                    }
                    if ($entityCode === 'MFI') {
                        $q->orWhereNull('gudang_id');
                    }
                })
                ->orderByDesc('buffer_log_id')
                ->value('saldo_akhir');

            return round((float) ($latest ?? 0), 4);
        }

        if ($hasGudangCol) {
            $rows = self::with('gudang')
                ->where('barang_id', $barangId)
                ->orderByDesc('buffer_log_id')
                ->get(['buffer_log_id', 'gudang_id', 'saldo_akhir']);

            $seenEntities = [];
            $total = 0.0;
            foreach ($rows as $row) {
                $ent = $row->gudang ? MstGudang::resolveEntityFilterCode($row->gudang) : 'MFI';
                if (!isset($seenEntities[$ent])) {
                    $seenEntities[$ent] = true;
                    $total += (float) $row->saldo_akhir;
                }
            }
            return round($total, 4);
        }

        $latest = self::where('barang_id', $barangId)
            ->orderByDesc('buffer_log_id')
            ->value('saldo_akhir');

        return round((float) ($latest ?? 0), 4);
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
        ?int $gudangId = null
    ): float {
        if ($qty <= 0 || !\Illuminate\Support\Facades\Schema::hasTable('dat_packaging_material_buffer_log')) {
            return self::currentSaldo($barangId, $gudangId);
        }

        $resolvedGudangId = self::resolveTargetGudangId($gudangId, $packId, $pakaiId);
        $current = self::currentSaldo($barangId, $resolvedGudangId);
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

        if (\Illuminate\Support\Facades\Schema::hasColumn('dat_packaging_material_buffer_log', 'gudang_id')) {
            $payload['gudang_id'] = $resolvedGudangId;
        }

        self::create($payload);

        return $newSaldo;
    }
}
