<?php

namespace App\Models\Penjualan;

use App\Models\MasterData\MstCustomer;
use App\Models\MasterData\MstGudang;
use App\Traits\AuditableTrait;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DatSoReturHdr extends Model
{
    use HasFactory, AuditableTrait;

    protected $table = 'dat_so_retur_hdr';
    protected $primaryKey = 'retur_id';

    protected $fillable = [
        'retur_no',
        'retur_tgl',
        'so_id',
        'customer_id',
        'gudang_id',
        'tindakan_cd',
        'refund_status',
        'refund_settled_at',
        'refund_settled_by',
        'refund_kas_bank_id',
        'refund_kas_mutasi_id',
        'refund_metode_bayar',
        'refund_ref_no',
        'refund_catatan',
        'replace_status',
        'replace_qty_sent',
        'replace_settled_at',
        'replace_pengeluaran_id',
        'total_qty',
        'total_qty_masuk_persediaan',
        'total_qty_dimusnahkan',
        'total_nilai',
        'alasan_txt',
        'status_cd',
        'atasan_reviewed_st',
        'atasan_reviewed_by',
        'atasan_reviewed_at',
        'atasan_catatan',
        'created_by',
        'updated_by',
        'deleted_by',
        'deleted_st',
        'active_st',
        'version_no',
    ];

    protected $casts = [
        'retur_tgl'                  => 'date',
        'refund_settled_at'          => 'datetime',
        'replace_settled_at'         => 'datetime',
        'replace_qty_sent'           => 'decimal:4',
        'total_qty'                  => 'decimal:4',
        'total_qty_masuk_persediaan' => 'decimal:4',
        'total_qty_dimusnahkan'      => 'decimal:4',
        'total_nilai'                => 'decimal:4',
        'atasan_reviewed_st'         => 'boolean',
        'atasan_reviewed_at'         => 'datetime',
        'deleted_st'  => 'boolean',
        'active_st'   => 'boolean',
        'version_no'  => 'integer',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(DatSoHdr::class, 'so_id', 'so_id');
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(MstCustomer::class, 'customer_id', 'customer_id');
    }

    public function gudang(): BelongsTo
    {
        return $this->belongsTo(MstGudang::class, 'gudang_id', 'gudang_id');
    }

    public function details(): HasMany
    {
        return $this->hasMany(DatSoReturDtl::class, 'retur_id', 'retur_id');
    }

    public function refundKasBank(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Keuangan\MstKasBank::class, 'refund_kas_bank_id', 'kas_bank_id');
    }

    public function replacePengeluaran(): BelongsTo
    {
        return $this->belongsTo(DatPengeluaranHdr::class, 'replace_pengeluaran_id', 'pengeluaran_id');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('deleted_st', false)->where('active_st', true);
    }

    public function getTindakanLabelAttribute(): string
    {
        return match ($this->tindakan_cd) {
            'POTONG_TAGIHAN' => 'Potong Tagihan (Credit Note)',
            'TUKAR_GULING'   => 'Kirim Ulang (Replace)',
            'REFUND_TUNAI'   => 'Refund Tunai / Transfer',
            default          => $this->tindakan_cd,
        };
    }

    public function getStatusBadgeAttribute(): string
    {
        return match ($this->status_cd) {
            'CONFIRMED' => '<span class="status-badge status-badge-confirmed"><span class="status-badge-dot"></span>Terkonfirmasi</span>',
            'VOID'      => '<span class="status-badge status-badge-void"><span class="status-badge-dot"></span>Dibatalkan</span>',
            default     => '<span class="status-badge status-badge-default"><span class="status-badge-dot"></span>' . e($this->status_cd) . '</span>',
        };
    }
}
