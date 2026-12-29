<?php

namespace App\Models\Penjualan;

use App\Models\Akuntansi\DatJurnalHdr;
use App\Models\MasterData\MstCustomer;
use App\Models\MasterData\MstPajak;
use App\Traits\AuditableTrait;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DatFakturHdr extends Model
{
    use HasFactory, AuditableTrait;

    protected $table = 'dat_faktur_hdr';
    protected $primaryKey = 'faktur_id';

    protected $fillable = [
        'faktur_no',
        'faktur_tgl',
        'tgl_jatuh_tempo',
        'pengeluaran_id',
        'so_id',
        'customer_id',
        'customer_po_no',
        'top_txt',
        'ppn_tipe',
        'ppn_persen',
        'subtotal_bruto',
        'total_diskon',
        'total_potongan',
        'dpp_nominal',
        'ppn_nominal',
        'pajak_id',
        'pph_id',
        'pph_persen',
        'pph_nominal',
        'total_tagihan',
        'total_dibayar',
        'sisa_piutang',
        'status_pembayaran',
        'jurnal_id',
        'jurnal_status',
        'catatan_txt',
        'tgl_macet',
        'alasan_macet',
        'macet_by',
        'created_by',
        'updated_by',
        'deleted_by',
        'deleted_st',
        'active_st',
        'version_no',
    ];

    protected $casts = [
        'faktur_tgl'        => 'date',
        'tgl_jatuh_tempo'   => 'date',
        'tgl_macet'         => 'date',
        'ppn_persen'        => 'decimal:2',
        'subtotal_bruto'    => 'decimal:4',
        'total_diskon'      => 'decimal:4',
        'total_potongan'    => 'decimal:4',
        'dpp_nominal'       => 'decimal:4',
        'ppn_nominal'       => 'decimal:4',
        'pajak_id'          => 'integer',
        'pph_id'            => 'integer',
        'pph_persen'        => 'decimal:4',
        'pph_nominal'       => 'decimal:4',
        'total_tagihan'     => 'decimal:4',
        'total_dibayar'     => 'decimal:4',
        'sisa_piutang'      => 'decimal:4',
        'deleted_st'        => 'boolean',
        'active_st'         => 'boolean',
        'version_no'        => 'integer',
    ];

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

    public function order(): BelongsTo
    {
        return $this->belongsTo(DatSoHdr::class, 'so_id');
    }

    public function pengeluaran(): BelongsTo
    {
        return $this->belongsTo(DatPengeluaranHdr::class, 'pengeluaran_id');
    }

    public function details(): HasMany
    {
        return $this->hasMany(DatFakturDtl::class, 'faktur_id');
    }

    public function bayarPiutangDetails(): HasMany
    {
        return $this->hasMany(\App\Models\Keuangan\DatBayarPiutangDtl::class, 'faktur_id', 'faktur_id');
    }

    public function jurnal(): BelongsTo
    {
        return $this->belongsTo(DatJurnalHdr::class, 'jurnal_id', 'jurnal_id');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('deleted_st', false)->where('active_st', true);
    }
}
