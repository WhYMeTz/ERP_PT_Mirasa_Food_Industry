<?php

namespace App\Models\Penjualan;

use App\Models\MasterData\MstCustomer;
use App\Models\MasterData\MstPajak;
use App\Traits\AuditableTrait;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class DatSoHdr extends Model
{
    use HasFactory, AuditableTrait;

    protected $table = 'dat_so_hdr';
    protected $primaryKey = 'so_id';

    protected $fillable = [
        'so_no',
        'faktur_no',
        'surat_jalan_no',
        'so_tgl',
        'customer_id',
        'customer_po_no',
        'top_txt',
        'tgl_kirim_estimasi',
        'tgl_kirim_aktual',
        'supir_nm',
        'nopol_kendaraan',
        'total_terkirim_qty',
        'status_cd',
        'is_ada_revisi',
        'total_revisi_count',
        'terakhir_direvisi_at',
        'terakhir_direvisi_by',
        'approved_by',
        'approved_at',
        'approval_notes',
        'catatan_txt',
        'subtotal_bruto',
        'diskon_total',
        'potongan_nominal',
        'dpp_nominal',
        'ppn_tipe',
        'ppn_persen',
        'ppn_nominal',
        'pajak_id',
        'pph_id',
        'pph_persen',
        'pph_nominal',
        'total_tagihan',
        'created_by',
        'updated_by',
        'deleted_by',
        'deleted_st',
        'active_st',
        'version_no',
    ];

    protected $casts = [
        'so_tgl'             => 'date',
        'approved_at'        => 'datetime',
        'tgl_kirim_estimasi' => 'date',
        'tgl_kirim_aktual'   => 'date',
        'total_terkirim_qty' => 'decimal:4',
        'subtotal_bruto'     => 'decimal:4',
        'diskon_total'       => 'decimal:4',
        'potongan_nominal'   => 'decimal:4',
        'dpp_nominal'        => 'decimal:4',
        'ppn_persen'         => 'decimal:2',
        'ppn_nominal'        => 'decimal:4',
        'pajak_id'           => 'integer',
        'pph_id'             => 'integer',
        'pph_persen'         => 'decimal:4',
        'pph_nominal'        => 'decimal:4',
        'total_tagihan'      => 'decimal:4',
        'deleted_st'         => 'boolean',
        'active_st'          => 'boolean',
        'version_no'         => 'integer',
        'is_ada_revisi'      => 'boolean',
        'total_revisi_count' => 'integer',
        'terakhir_direvisi_at' => 'datetime',
    ];

    public function isPendingApproval(): bool
    {
        return $this->status_cd === 'PENDING_APPROVAL' && !$this->deleted_st;
    }

    public function isRevision(): bool
    {
        return $this->status_cd === 'REVISION' && !$this->deleted_st;
    }

    public function isRejected(): bool
    {
        return $this->status_cd === 'REJECTED';
    }

    public function isDeliverable(): bool
    {
        return in_array($this->status_cd, ['APPROVED', 'PROCESSING', 'PARTIAL']) && !$this->deleted_st;
    }

    public function isCompleted(): bool
    {
        return $this->status_cd === 'COMPLETED';
    }

    public function isCancelled(): bool
    {
        return $this->status_cd === 'CANCELLED';
    }

    /**
     * Scope khusus PO Penjualan reguler (mengecualikan Penjualan Langsung /PJL/ & Bahan Penolong /JBP/, /PBP/).
     */
    public function scopeRegularSoOnly(Builder $query): Builder
    {
        return $query
            ->where('so_no', 'NOT LIKE', '%/PJL/%')
            ->where('so_no', 'NOT LIKE', 'PJL-%')
            ->where('so_no', 'NOT LIKE', '%/JBP/%')
            ->where('so_no', 'NOT LIKE', 'JBP-%')
            ->where('so_no', 'NOT LIKE', '%/PBP/%')
            ->where('so_no', 'NOT LIKE', 'PBP-%')
            ->where(function ($q) {
                $q->whereNull('customer_po_no')
                    ->orWhere(function ($q2) {
                        $q2->where('customer_po_no', 'NOT LIKE', 'PENJUALAN LANGSUNG%')
                            ->where('customer_po_no', 'NOT LIKE', 'PENJUALAN BAHAN%');
                    });
            });
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(MstCustomer::class, 'customer_id');
    }

    public function pajak(): BelongsTo
    {
        return $this->belongsTo(MstPajak::class, 'pajak_id', 'pajak_id');
    }

    public function pph(): BelongsTo
    {
        return $this->belongsTo(MstPajak::class, 'pph_id', 'pajak_id');
    }

    public function details(): HasMany
    {
        return $this->hasMany(DatSoDtl::class, 'so_id');
    }

    public function pengeluaran(): HasMany
    {
        return $this->hasMany(DatPengeluaranHdr::class, 'so_id');
    }

    public function faktur(): HasOne
    {
        return $this->hasOne(DatFakturHdr::class, 'so_id')
            ->where('deleted_st', false)
            ->where('status_pembayaran', '!=', 'BATAL');
    }

    public function fakturs(): HasMany
    {
        return $this->hasMany(DatFakturHdr::class, 'so_id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(\App\Models\Keuangan\DatKasMasukDtl::class, 'so_id')
            ->whereHas('header', fn($q) => $q->where('status_cd', 'POSTED')->where('deleted_st', false));
    }

    public function returns(): HasMany
    {
        return $this->hasMany(DatSoReturHdr::class, 'so_id', 'so_id')->active();
    }

    public function revisiLog(): HasMany
    {
        return $this->hasMany(DatSoRevisiLog::class, 'so_id', 'so_id')
            ->where('deleted_st', false)
            ->orderByDesc('revisi_id');
    }

    public function getTotalReturNominalAttribute(): float
    {
        if ($this->relationLoaded('returns')) {
            return (float) $this->returns->where('status_cd', 'CONFIRMED')->where('tindakan_cd', 'POTONG_TAGIHAN')->sum('total_nilai');
        }
        return (float) $this->returns()->where('status_cd', 'CONFIRMED')->where('tindakan_cd', 'POTONG_TAGIHAN')->sum('total_nilai');
    }

    public function getTotalReturQtyAttribute(): float
    {
        if ($this->relationLoaded('returns')) {
            return (float) $this->returns->where('status_cd', 'CONFIRMED')->sum('total_qty');
        }
        return (float) $this->returns()->where('status_cd', 'CONFIRMED')->sum('total_qty');
    }

    public function getNetTagihanAttribute(): float
    {
        return max(0, (float) $this->total_tagihan - $this->total_retur_nominal);
    }

    public function getTotalBayarAttribute(): float
    {
        if ($this->relationLoaded('payments')) {
            return (float) $this->payments->sum('nominal');
        }
        return (float) $this->payments()->sum('nominal');
    }

    public function getSisaTagihanAttribute(): float
    {
        return max(0, $this->net_tagihan - $this->total_bayar);
    }

    public function getPersenBayarAttribute(): float
    {
        $tagihan = $this->net_tagihan;
        if ($tagihan <= 0) return 100.0;
        return min(100.0, round(($this->total_bayar / $tagihan) * 100, 1));
    }

    public function getStatusBayarAttribute(): string
    {
        $totalBayar = $this->total_bayar;
        $tagihan = $this->net_tagihan;

        if ($tagihan <= 0 || $totalBayar >= $tagihan) {
            return 'LUNAS';
        } elseif ($totalBayar > 0) {
            return 'SEBAGIAN';
        } else {
            return 'BELUM_BAYAR';
        }
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('deleted_st', false)->where('active_st', true);
    }

    public function getTotalPesanQtyAttribute(): float
    {
        return (float) $this->details->sum('pesan_qty');
    }

    public function getTotalKirimQtyAttribute(): float
    {
        return (float) $this->details->sum('kirim_qty');
    }

    public function getTotalSisaQtyAttribute(): float
    {
        return (float) $this->details->sum(function ($dtl) {
            return max(0, (float) $dtl->pesan_qty - (float) $dtl->kirim_qty);
        });
    }

    public function getPersentaseKirimAttribute(): float
    {
        $pesan = $this->total_pesan_qty;
        if ($pesan <= 0) return 0;
        return round(($this->total_kirim_qty / $pesan) * 100, 1);
    }

    public function getStatusBadgeAttribute(): string
    {
        return match ($this->status_cd) {
            'PENDING_APPROVAL' => '<span class="badge" style="background:#fffbeb; color:#b45309; border:1px solid #fde68a; font-weight:700;">Menunggu Verifikasi</span>',
            'REVISION'         => '<span class="badge" style="background:#fff7ed; color:#c2410c; border:1px solid #fed7aa; font-weight:700;">Perlu Revisi</span>',
            'REJECTED'         => '<span class="badge" style="background:#fef2f2; color:#b91c1c; border:1px solid #fecaca; font-weight:700;">Ditolak Atasan</span>',
            'APPROVED'         => '<span class="badge" style="background:#ecfdf5; color:#047857; border:1px solid #a7f3d0; font-weight:700;">Disetujui Atasan</span>',
            'PROCESSING'       => '<span class="badge" style="background:#e0f2fe; color:#0369a1; font-weight:700;">Dalam Proses</span>',
            'PARTIAL'          => '<span class="badge" style="background:#fef3c7; color:#92400e; font-weight:700;">Terkirim Sebagian</span>',
            'COMPLETED'        => '<span class="badge" style="background:#f1f5f9; color:#475569; font-weight:700;">Selesai Terkirim</span>',
            'CANCELLED'        => '<span class="badge" style="background:#fee2e2; color:#b91c1c; font-weight:700;">Dibatalkan</span>',
            default            => '<span class="badge" style="background:#f1f5f9; color:#475569; font-weight:700;">' . $this->status_cd . '</span>',
        };
    }
}
