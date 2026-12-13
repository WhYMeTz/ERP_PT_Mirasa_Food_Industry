<?php

namespace App\Models\Gudang;

use App\Models\MasterData\MstBarang;
use App\Traits\AuditableTrait;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Schema;

class DatPoDtl extends Model
{
    use HasFactory, AuditableTrait;

    protected $table = 'dat_po_dtl';
    protected $primaryKey = 'podtl_id';

    protected $fillable = [
        'po_id',
        'barang_id',
        'pesan_qty',
        'harga_nominal',
        'diskon_persen',
        'diskon_nominal',
        'potongan_nominal',
        'harga_netto',
        'subtotal_netto',
        'pajak_id',
        'is_harga_termasuk_pajak',
        'ppn_tipe',
        'ppn_persen',
        'ppn_nominal',
        'subtotal_nominal',
        'subtotal_tagihan',
        'terima_qty',
        'catatan_txt',
        'created_by',
        'updated_by',
        'deleted_by',
        'deleted_st',
        'active_st',
    ];

    protected $casts = [
        'pajak_id'                => 'integer',
        'is_harga_termasuk_pajak' => 'boolean',
        'pesan_qty'               => 'decimal:4',
        'harga_nominal'           => 'decimal:4',
        'diskon_persen'           => 'decimal:2',
        'diskon_nominal'          => 'decimal:4',
        'potongan_nominal'        => 'decimal:4',
        'harga_netto'             => 'decimal:4',
        'subtotal_netto'          => 'decimal:4',
        'ppn_persen'              => 'decimal:2',
        'ppn_nominal'             => 'decimal:4',
        'subtotal_nominal'        => 'decimal:4',
        'subtotal_tagihan'        => 'decimal:4',
        'terima_qty'              => 'decimal:4',
        'deleted_st'              => 'boolean',
        'active_st'               => 'boolean',
    ];

    /**
     * Relasi ke Master Pajak
     */
    public function pajak(): BelongsTo
    {
        return $this->belongsTo(\App\Models\MasterData\MstPajak::class, 'pajak_id', 'pajak_id');
    }

    /**
     * Relasi ke Header PO
     */
    public function header(): BelongsTo
    {
        return $this->belongsTo(DatPoHdr::class, 'po_id', 'po_id');
    }

    /**
     * Alias relasi ke Header PO
     */
    public function po(): BelongsTo
    {
        return $this->belongsTo(DatPoHdr::class, 'po_id', 'po_id');
    }

    /**
     * Relasi ke Master Barang
     */
    public function barang(): BelongsTo
    {
        return $this->belongsTo(MstBarang::class, 'barang_id', 'barang_id');
    }


    /**
     * Relasi ke detail penerimaan fisik barang
     */
    public function terimaDetails(): HasMany
    {
        return $this->hasMany(DatTerimaDtl::class, 'podtl_id', 'podtl_id');
    }

    /**
     * Relasi ke detail pengujian mutu QC
     */
    public function qcDetails(): HasMany
    {
        return $this->hasMany(DatQcInboundDtl::class, 'podtl_id', 'podtl_id')
            ->where('deleted_st', false);
    }

    /**
     * Relasi ke detail retur pembelian yang terkait dengan baris PO ini
     */
    public function returDetails(): HasMany
    {
        return $this->hasMany(DatReturDtl::class, 'podtl_id', 'podtl_id')
            ->where('deleted_st', false);
    }

    /**
     * Sisa kuota retur REPLACE terbuka (belum diterima barang penggantinya) pada baris PO ini
     */
    public function getOpenReplaceQtyAttribute(): float
    {
        static $hasReplaceCols = null;
        if ($hasReplaceCols === null) {
            $hasReplaceCols = Schema::hasColumn('dat_retur_hdr', 'replace_status')
                && Schema::hasColumn('dat_retur_dtl', 'replace_qty_received');
        }
        if (!$hasReplaceCols) {
            return 0.0;
        }

        if ($this->relationLoaded('returDetails')) {
            return (float) $this->returDetails
                ->filter(function ($rd) {
                    $hdr = $rd->header;
                    return $hdr
                        && !$hdr->deleted_st
                        && $hdr->status_cd === 'COMPLETED'
                        && $hdr->tindakan_cd === 'REPLACE'
                        && in_array($hdr->replace_status, ['OPEN', 'PARTIAL'], true);
                })
                ->sum(fn ($rd) => max(0.0, (float) $rd->retur_qty - (float) ($rd->replace_qty_received ?? 0)));
        }

        return (float) DatReturDtl::where('podtl_id', $this->podtl_id)
            ->where('deleted_st', false)
            ->whereHas('header', function ($q) {
                $q->where('deleted_st', false)
                    ->where('status_cd', 'COMPLETED')
                    ->where('tindakan_cd', 'REPLACE')
                    ->whereIn('replace_status', ['OPEN', 'PARTIAL']);
            })
            ->selectRaw('COALESCE(SUM(GREATEST(0, retur_qty - COALESCE(replace_qty_received, 0))), 0) as open_qty')
            ->value('open_qty');
    }

    /**
     * Total kuantitas yang telah diuji oleh QC (baik lolos, siap gudang, maupun diterima)
     */
    public function getQcTestedQtyAttribute(): float
    {
        if ($this->relationLoaded('qcDetails')) {
            return (float) $this->qcDetails
                ->filter(function ($qd) {
                    return $qd->header && !$qd->header->deleted_st && $qd->header->status_qc !== 'DITOLAK_TOTAL';
                })
                ->sum('qty_timbang_gross');
        }

        return (float) DatQcInboundDtl::where('podtl_id', $this->podtl_id)
            ->where('deleted_st', false)
            ->whereHas('header', function ($q) {
                $q->where('deleted_st', false)->where('status_qc', '!=', 'DITOLAK_TOTAL');
            })
            ->sum('qty_timbang_gross');
    }

    /**
     * Sisa kuantitas PO yang belum diuji oleh QC (memperhitungkan retur REPLACE terbuka)
     */
    public function getSisaBelumQcQtyAttribute(): float
    {
        if ((float) $this->terima_qty >= (float) $this->pesan_qty) {
            return 0.0;
        }

        $effectiveQcTested = max(0.0, $this->qc_tested_qty - $this->open_replace_qty);
        $tested = max($effectiveQcTested, (float) $this->terima_qty);
        return max(0.0, (float) $this->pesan_qty - $tested);
    }

    /**
     * Status pengujian QC: SELESAI, SEBAGIAN, atau BELUM
     */
    public function getQcStatusLabelAttribute(): string
    {
        if ($this->sisa_belum_qc_qty <= 0 || (float) $this->terima_qty >= (float) $this->pesan_qty) {
            return 'SELESAI';
        }
        if ($this->qc_tested_qty > 0) {
            return 'SEBAGIAN';
        }
        return 'BELUM';
    }

    /**
     * Sisa kuantitas yang belum diterima
     */
    public function getSisaQtyAttribute(): float
    {
        return max(0, (float) $this->pesan_qty - (float) $this->terima_qty);
    }

    /**
     * Cek apakah penerimaan fisik baris ini melebihi kuota pesan (Over PO)
     */
    public function isOverPo(): bool
    {
        return (float) $this->pesan_qty > 0 && ((float) $this->terima_qty > (float) $this->pesan_qty);
    }

    /**
     * Selisih kuantitas kelebihan terima (Over PO)
     */
    public function getOverQtyAttribute(): float
    {
        return max(0, (float) $this->terima_qty - (float) $this->pesan_qty);
    }
}
