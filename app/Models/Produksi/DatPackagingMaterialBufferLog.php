<?php

namespace App\Models\Produksi;

use App\Models\MasterData\MstBarang;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DatPackagingMaterialBufferLog extends Model
{
    protected $table = 'dat_packaging_material_buffer_log';
    protected $primaryKey = 'buffer_log_id';

    protected $fillable = [
        'barang_id',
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

    public function pakai(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Gudang\DatPakaiHdr::class, 'pakai_id', 'pakai_id');
    }

    public function packaging(): BelongsTo
    {
        return $this->belongsTo(DatPackagingHdr::class, 'pack_id', 'pack_id');
    }

    public static function currentSaldo(int $barangId): float
    {
        if (!\Illuminate\Support\Facades\Schema::hasTable('dat_packaging_material_buffer_log')) {
            return 0.0;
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
        ?string $actor = null
    ): float {
        if ($qty <= 0 || !\Illuminate\Support\Facades\Schema::hasTable('dat_packaging_material_buffer_log')) {
            return self::currentSaldo($barangId);
        }

        $current = self::currentSaldo($barangId);
        $isIn = in_array(strtoupper($tipeTransaksi), ['IN_BPPB', 'VOID_IN'], true);
        $newSaldo = $isIn ? round($current + $qty, 4) : round(max(0, $current - $qty), 4);
        $user = $actor ?: (auth()->user()?->name ?? 'System');

        self::create([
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
        ]);

        return $newSaldo;
    }
}
