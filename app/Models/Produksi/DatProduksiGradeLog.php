<?php

namespace App\Models\Produksi;

use App\Models\MasterData\MstBarang;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DatProduksiGradeLog extends Model
{
    protected $table = 'dat_produksi_grade_log';
    protected $primaryKey = 'log_id';
    public $timestamps = false;

    protected $fillable = [
        'produksi_id',
        'output_id',
        'barang_id',
        'batch_no',
        'grade_lama',
        'grade_baru',
        'qty_moved',
        'stock_moved',
        'alasan',
        'created_by',
        'actor_name',
        'created_at',
    ];

    protected $casts = [
        'qty_moved'   => 'decimal:4',
        'stock_moved' => 'boolean',
        'created_at'  => 'datetime',
    ];

    public function produksi(): BelongsTo
    {
        return $this->belongsTo(DatProduksiHdr::class, 'produksi_id', 'produksi_id');
    }

    public function barang(): BelongsTo
    {
        return $this->belongsTo(MstBarang::class, 'barang_id', 'barang_id');
    }
}
