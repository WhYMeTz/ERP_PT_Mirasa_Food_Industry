<?php

namespace App\Models\Keuangan;

use App\Models\MasterData\MstCustomer;
use App\Traits\AuditableTrait;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use App\Models\Akuntansi\DatJurnalHdr;

class DatBayarPiutangHdr extends Model
{
    use HasFactory, AuditableTrait;

    protected $table = 'dat_bayar_piutang_hdr';
    protected $primaryKey = 'bayar_id';

    protected $fillable = [
        'bkm_no',
        'tgl_bayar',
        'customer_id',
        'kas_bank_id',
        'metode_bayar',
        'no_referensi_bank',
        'total_bayar',
        'biaya_admin_bank',
        'potongan_pelunasan',
        'pph_nominal',
        'selisih_pembulatan',
        'total_kas_masuk',
        'diterima_dari',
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
        'total_bayar'        => 'decimal:4',
        'biaya_admin_bank'   => 'float',
        'potongan_pelunasan' => 'float',
        'pph_nominal'        => 'float',
        'selisih_pembulatan' => 'float',
        'total_kas_masuk'    => 'float',
        'void_dt'            => 'datetime',
        'deleted_st'         => 'boolean',
        'active_st'          => 'boolean',
        'version_no'         => 'integer',
    ];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(MstCustomer::class, 'customer_id', 'customer_id');
    }

    public function kasBank(): BelongsTo
    {
        return $this->belongsTo(MstKasBank::class, 'kas_bank_id', 'kas_bank_id');
    }

    public function details(): HasMany
    {
        return $this->hasMany(DatBayarPiutangDtl::class, 'bayar_id', 'bayar_id');
    }

    public function jurnal(): BelongsTo
    {
        return $this->belongsTo(DatJurnalHdr::class, 'jurnal_id', 'jurnal_id')
            ->where('deleted_st', false);
    }

    public function jurnalByRef(): HasOne
    {
        return $this->hasOne(DatJurnalHdr::class, 'ref_no', 'bkm_no')
            ->where('tipe_transaksi', 'BAYAR_PIUTANG')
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

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('deleted_st', false)->where('active_st', true);
    }
}
