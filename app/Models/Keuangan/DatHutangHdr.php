<?php

namespace App\Models\Keuangan;

use App\Models\MasterData\MstGudang;
use App\Models\MasterData\MstSupplier;
use App\Traits\AuditableTrait;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Models\Akuntansi\DatJurnalHdr;

class DatHutangHdr extends Model
{
    use HasFactory, AuditableTrait;

    protected $table = 'dat_hutang_hdr';
    protected $primaryKey = 'hutang_id';

    protected $fillable = [
        'hutang_no',
        'no_faktur_supplier',
        'po_no',
        'no_surat_jalan_supplier',
        'no_faktur_pajak',
        'supplier_id',
        'gudang_id',
        'tgl_tagihan',
        'tgl_jatuh_tempo',
        'tipe_hutang',
        'periode_bulan',
        'lokasi_pabrik',
        'total_bruto',
        'total_diskon',
        'total_potongan_item',
        'total_potongan_retur',
        'total_ppn',
        'is_harga_termasuk_pajak',
        'pph_jenis',
        'pph_persen',
        'total_pph',
        'biaya_ongkir',
        'tonase_kg',
        'ongkir_tarif_per_kg',
        'uang_muka_nominal',
        'total_tagihan',
        'total_dibayar',
        'sisa_hutang',
        'status_pembayaran',
        'status_cd',
        'jurnal_id',
        'verified_by',
        'verified_at',
        'catatan',
        'lampiran_path',
        'created_by',
        'updated_by',
        'deleted_by',
        'deleted_st',
        'active_st',
        'version_no',
    ];

    protected $casts = [
        'tgl_tagihan'          => 'date',
        'tgl_jatuh_tempo'      => 'date',
        'verified_at'          => 'datetime',
        'total_bruto'          => 'float',
        'total_diskon'         => 'float',
        'total_potongan_item'  => 'float',
        'total_potongan_retur' => 'float',
        'total_ppn'            => 'float',
        'is_harga_termasuk_pajak' => 'boolean',
        'pph_persen'           => 'float',
        'total_pph'            => 'float',
        'biaya_ongkir'         => 'float',
        'tonase_kg'            => 'float',
        'ongkir_tarif_per_kg'  => 'float',
        'uang_muka_nominal'    => 'float',
        'total_tagihan'        => 'float',
        'total_dibayar'        => 'float',
        'sisa_hutang'          => 'float',
        'deleted_st'           => 'boolean',
        'active_st'            => 'boolean',
    ];

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(MstSupplier::class, 'supplier_id', 'supplier_id');
    }

    public function gudang(): BelongsTo
    {
        return $this->belongsTo(MstGudang::class, 'gudang_id', 'gudang_id');
    }

    public function details(): HasMany
    {
        return $this->hasMany(DatHutangDtl::class, 'hutang_id', 'hutang_id')
            ->where('deleted_st', false)
            ->orderBy('hutangdtl_id');
    }

    public function returs(): HasMany
    {
        return $this->hasMany(\App\Models\Gudang\DatReturHdr::class, 'hutang_id', 'hutang_id');
    }

    public function bayarDetails(): HasMany
    {
        return $this->hasMany(DatBayarHutangDtl::class, 'hutang_id', 'hutang_id');
    }

    public function jurnal(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(DatJurnalHdr::class, 'ref_no', 'hutang_no')
            ->where('deleted_st', false);
    }

    public function jurnalHeader(): BelongsTo
    {
        return $this->belongsTo(DatJurnalHdr::class, 'jurnal_id', 'jurnal_id');
    }

    public function auditLogs(): HasMany
    {
        return $this->hasMany(DatHutangAuditLog::class, 'hutang_id', 'hutang_id')
            ->orderByDesc('created_at')
            ->orderByDesc('audit_id');
    }

    /**
     * Cek apakah sudah jatuh tempo
     */
    public function isOverdue(): bool
    {
        if ($this->status_pembayaran === 'LUNAS' || $this->status_pembayaran === 'DIBATALKAN') {
            return false;
        }
        return $this->tgl_jatuh_tempo < now()->startOfDay();
    }

    /**
     * Resolve user ID (numerik) atau string nama menjadi nama user yang rapi
     */
    public static function resolveUserName(?string $value, string $fallback = 'SYSTEM'): string
    {
        if (empty($value)) {
            return $fallback;
        }

        if (is_numeric($value)) {
            static $userCache = null;
            if ($userCache === null) {
                $userCache = \App\Models\User::pluck('name', 'id')->toArray();
            }
            return $userCache[(int) $value] ?? ('User #' . $value);
        }

        return (string) $value;
    }

    public function getCreatorNameAttribute(): string
    {
        return self::resolveUserName($this->created_by, 'SYSTEM');
    }

    public function getUpdaterNameAttribute(): string
    {
        return self::resolveUserName($this->updated_by, '-');
    }

    public function getVerifierNameAttribute(): string
    {
        return self::resolveUserName($this->verified_by, 'Akuntansi');
    }
}
