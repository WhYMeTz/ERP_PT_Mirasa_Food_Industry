<?php

namespace App\Models\Gudang;

use App\Models\Akuntansi\DatJurnalHdr;
use App\Models\MasterData\MstGudang;
use App\Models\User;
use App\Traits\AuditableTrait;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DatTransferHdr extends Model
{
    use HasFactory, AuditableTrait;

    protected $table = 'dat_transfer_hdr';
    protected $primaryKey = 'transfer_id';

    protected $fillable = [
        'transfer_no',
        'transfer_tgl',
        'gudang_asal_id',
        'gudang_tujuan_id',
        'no_surat_jalan',
        'no_segel',
        'sopir_nama',
        'nopol_kendaraan',
        'catatan_txt',
        'status_st',
        'received_by',
        'received_at',
        'receive_notes',
        'jurnal_id',
        'total_qty',
        'total_nilai',
        'created_by',
        'updated_by',
        'deleted_by',
        'deleted_st',
        'active_st',
        'version_no',
    ];

    protected $casts = [
        'transfer_tgl' => 'date',
        'received_at'  => 'datetime',
        'total_qty'    => 'decimal:4',
        'total_nilai'  => 'decimal:4',
        'jurnal_id'    => 'integer',
        'deleted_st'   => 'boolean',
        'active_st'    => 'boolean',
        'version_no'   => 'integer',
    ];

    public function isPosted(): bool
    {
        return in_array($this->status_st ?? 'POSTED', ['POSTED', 'COMPLETED'], true);
    }

    public function isInTransit(): bool
    {
        return ($this->status_st ?? '') === 'IN_TRANSIT';
    }

    public function isVoid(): bool
    {
        return ($this->status_st ?? '') === 'VOID';
    }

    /**
     * Relasi ke Gudang Asal
     */
    public function gudangAsal(): BelongsTo
    {
        return $this->belongsTo(MstGudang::class, 'gudang_asal_id', 'gudang_id');
    }

    /**
     * Relasi ke Gudang Tujuan
     */
    public function gudangTujuan(): BelongsTo
    {
        return $this->belongsTo(MstGudang::class, 'gudang_tujuan_id', 'gudang_id');
    }

    /**
     * Relasi ke Detail Item yang Ditransfer
     */
    public function details(): HasMany
    {
        return $this->hasMany(DatTransferDtl::class, 'transfer_id', 'transfer_id')
            ->where('deleted_st', false);
    }

    /**
     * Relasi ke Jurnal Lintas Entitas / Susut
     */
    public function jurnal(): BelongsTo
    {
        return $this->belongsTo(DatJurnalHdr::class, 'jurnal_id', 'jurnal_id')
            ->where('deleted_st', false);
    }

    /**
     * Relasi ke Pembuat Dokumen (cocokkan berdasarkan nama agar tidak join string ke bigint)
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by', 'name');
    }

    /**
     * Accessor nama pembuat dokumen yang aman untuk nilai string maupun ID numerik
     */
    public function getCreatorNameAttribute(): string
    {
        if (empty($this->created_by)) {
            return 'SYSTEM';
        }

        if (is_numeric($this->created_by)) {
            return User::find((int) $this->created_by)?->name ?? (string) $this->created_by;
        }

        return (string) $this->created_by;
    }
}
