<?php

namespace App\Models\Penjualan;

use App\Models\MasterData\MstBarang;
use App\Models\MasterData\MstPajak;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DatSoDtl extends Model
{
    use HasFactory;

    protected $table = 'dat_so_dtl';
    protected $primaryKey = 'sodtl_id';

    protected $fillable = [
        'so_id',
        'barang_id',
        'pesan_qty',
        'kirim_qty',
        'satuan',
        'harga_satuan',
        'diskon_persen',
        'diskon_nominal',
        'potongan_nominal',
        'harga_netto',
        'subtotal_netto',
        'ppn_tipe',
        'ppn_persen',
        'ppn_nominal',
        'pajak_id',
        'subtotal_tagihan',
        'catatan_txt',
    ];

    protected $casts = [
        'pesan_qty'        => 'decimal:4',
        'kirim_qty'        => 'decimal:4',
        'harga_satuan'     => 'decimal:4',
        'diskon_persen'    => 'decimal:2',
        'diskon_nominal'   => 'decimal:4',
        'potongan_nominal' => 'decimal:4',
        'harga_netto'      => 'decimal:4',
        'subtotal_netto'   => 'decimal:4',
        'ppn_persen'       => 'decimal:2',
        'ppn_nominal'      => 'decimal:4',
        'pajak_id'         => 'integer',
        'subtotal_tagihan' => 'decimal:4',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(DatSoHdr::class, 'so_id');
    }

    public function barang(): BelongsTo
    {
        return $this->belongsTo(MstBarang::class, 'barang_id');
    }

    public function pajak(): BelongsTo
    {
        return $this->belongsTo(MstPajak::class, 'pajak_id', 'pajak_id');
    }

    public function returnDetails(): HasMany
    {
        return $this->hasMany(DatSoReturDtl::class, 'sodtl_id', 'sodtl_id');
    }

    public function getTotalReturQtyAttribute(): float
    {
        if ($this->relationLoaded('returnDetails')) {
            $first = $this->returnDetails->first();
            if (!$first || $first->relationLoaded('header')) {
                return (float) $this->returnDetails
                    ->filter(fn ($rd) => $rd->header && $rd->header->status_cd === 'CONFIRMED' && !$rd->header->deleted_st)
                    ->sum('qty_retur');
            }
        }
        return (float) $this->returnDetails()->whereHas('header', fn($q) => $q->where('status_cd', 'CONFIRMED')->where('deleted_st', false))->sum('qty_retur');
    }

    public function getSisaQtyAttribute(): float
    {
        return max(0, (float) $this->pesan_qty - (float) $this->kirim_qty);
    }
}
