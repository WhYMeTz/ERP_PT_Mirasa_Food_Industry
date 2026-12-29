<?php

namespace App\Models\Keuangan;

use App\Models\MasterData\MstSupplier;
use App\Traits\AuditableTrait;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use App\Models\Akuntansi\DatJurnalHdr;

class DatBayarHutangHdr extends Model
{
    use HasFactory, AuditableTrait;

    protected $table = 'dat_bayar_hutang_hdr';
    protected $primaryKey = 'bayar_id';

    protected $fillable = [
        'bayar_no',
        'tgl_bayar',
        'supplier_id',
        'kas_bank_id',
        'metode_bayar',
        'no_referensi_bank',
        'total_bayar',
        'biaya_admin_bank',
        'potongan_pelunasan',
        'selisih_pembulatan',
        'total_kas_keluar',
        'penerima_nama',
        'catatan',
        'lampiran_bukti',
        'jurnal_id',
        'status_cd',
        'alasan_void',
        'void_by',
        'void_dt',
        'created_by',
        'updated_by',
        'deleted_by',
        'deleted_st',
        'active_st',
        'version_no',
    ];

    protected $casts = [
        'tgl_bayar'          => 'date',
        'total_bayar'        => 'float',
        'biaya_admin_bank'   => 'float',
        'potongan_pelunasan' => 'float',
        'selisih_pembulatan' => 'float',
        'total_kas_keluar'   => 'float',
        'void_dt'            => 'datetime',
        'deleted_st'         => 'boolean',
        'active_st'          => 'boolean',
    ];

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(MstSupplier::class, 'supplier_id', 'supplier_id');
    }

    public function kasBank(): BelongsTo
    {
        return $this->belongsTo(MstKasBank::class, 'kas_bank_id', 'kas_bank_id');
    }

    public function details(): HasMany
    {
        return $this->hasMany(DatBayarHutangDtl::class, 'bayar_id', 'bayar_id');
    }

    public function jurnal(): BelongsTo
    {
        return $this->belongsTo(DatJurnalHdr::class, 'jurnal_id', 'jurnal_id')
            ->where('deleted_st', false);
    }

    public function jurnalByRef(): HasOne
    {
        return $this->hasOne(DatJurnalHdr::class, 'ref_no', 'bayar_no')
            ->where('tipe_transaksi', 'BAYAR_HUTANG')
            ->where('deleted_st', false);
    }

    public function getJurnalAttribute(): ?DatJurnalHdr
    {
        if ($this->relationLoaded('jurnal') && $this->getRelation('jurnal')) {
            return $this->getRelation('jurnal');
        }
        if (!empty($this->jurnal_id)) {
            $byId = $this->jurnal()->with('details.coa')->first();
            if ($byId) {
                $this->setRelation('jurnal', $byId);
                return $byId;
            }
        }
        return $this->jurnalByRef()->with('details.coa')->first();
    }
}
