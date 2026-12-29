<?php

namespace App\Models\Gudang;

use App\Models\MasterData\MstGudang;
use App\Models\MasterData\MstSupplier;
use App\Traits\AuditableTrait;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DatReturHdr extends Model
{
    use HasFactory, AuditableTrait;

    protected $table = 'dat_retur_hdr';
    protected $primaryKey = 'retur_id';

    protected $fillable = [
        'retur_no',
        'retur_tgl',
        'supplier_id',
        'gudang_id',
        'po_id',
        'terima_id',
        'hutang_id',
        'tindakan_cd',
        'suratjalan_supplier_no',
        'dpp_nominal',
        'ppn_persen',
        'ppn_nominal',
        'pph_jenis',
        'pph_persen',
        'pph_nominal',
        'total_nominal',
        'status_cd',
        'refund_status',
        'refund_tgl',
        'refund_nominal',
        'refund_kas_bank_id',
        'refund_ref_no',
        'refund_jurnal_id',
        'refund_settled_by',
        'refund_settled_at',
        'replace_status',
        'alasan_txt',
        'lampiran_path',
        'created_by',
        'updated_by',
        'deleted_by',
        'deleted_st',
        'active_st',
    ];

    protected $casts = [
        'retur_tgl'     => 'date',
        'dpp_nominal'   => 'decimal:4',
        'ppn_persen'    => 'decimal:2',
        'ppn_nominal'   => 'decimal:4',
        'pph_persen'    => 'decimal:2',
        'pph_nominal'   => 'decimal:4',
        'total_nominal'     => 'decimal:4',
        'refund_tgl'        => 'date',
        'refund_nominal'    => 'decimal:4',
        'refund_settled_at' => 'datetime',
        'deleted_st'        => 'boolean',
        'active_st'         => 'boolean',
    ];

    /**
     * Relasi ke Header PO (jika ada referensi PO)
     */
    public function po(): BelongsTo
    {
        return $this->belongsTo(DatPoHdr::class, 'po_id', 'po_id');
    }

    /**
     * Relasi ke Dokumen Penerimaan Barang (GRN) jika ada
     */
    public function penerimaan(): BelongsTo
    {
        return $this->belongsTo(DatTerimaHdr::class, 'terima_id', 'terima_id');
    }

    public function terima(): BelongsTo
    {
        return $this->penerimaan();
    }

    /**
     * Relasi ke Mitra Supplier
     */
    public function supplier(): BelongsTo
    {
        return $this->belongsTo(MstSupplier::class, 'supplier_id', 'supplier_id');
    }

    /**
     * Relasi ke Gudang asal barang dikeluarkan
     */
    public function gudang(): BelongsTo
    {
        return $this->belongsTo(MstGudang::class, 'gudang_id', 'gudang_id');
    }

    /**
     * Relasi ke Detail Item yang Diretur
     */
    public function details(): HasMany
    {
        return $this->hasMany(DatReturDtl::class, 'retur_id', 'retur_id');
    }

    /**
     * Relasi ke Header Tagihan Hutang (jika sudah dipotongkan)
     */
    public function hutang(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Keuangan\DatHutangHdr::class, 'hutang_id', 'hutang_id');
    }

    public function refundKasBank(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Keuangan\MstKasBank::class, 'refund_kas_bank_id', 'kas_bank_id');
    }

    public function refundJurnal(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Akuntansi\DatJurnalHdr::class, 'refund_jurnal_id', 'jurnal_id');
    }

    public function auditLogs(): HasMany
    {
        return $this->hasMany(DatReturAuditLog::class, 'retur_id', 'retur_id')
            ->orderByDesc('created_at')
            ->orderByDesc('audit_id');
    }

    /**
     * Relasi ke tiket QC Inbound pengganti (jika tindakan REPLACE)
     */
    public function qcPengganti(): HasMany
    {
        return $this->hasMany(DatQcInboundHdr::class, 'retur_id', 'retur_id')
            ->where('deleted_st', false);
    }

    /**
     * Relasi ke dokumen Penerimaan Barang (GRN) pengganti (jika tindakan REPLACE)
     */
    public function terimaPengganti(): HasMany
    {
        return $this->hasMany(DatTerimaHdr::class, 'retur_id', 'retur_id')
            ->where('deleted_st', false);
    }

    /**
     * Helper status label
     */
    public function getTindakanLabelAttribute(): string
    {
        return match ($this->tindakan_cd) {
            'REPLACE'      => 'Minta Kirim Ulang (Pengganti)',
            'CREDIT_NOTE'  => 'Potong Tagihan (Credit Note)',
            'REFUND_TUNAI' => 'Refund Tunai / Transfer Supplier',
            default        => $this->tindakan_cd,
        };
    }

    /**
     * Resolve nama user dari ID numerik atau string nama
     */
    protected static function resolveUserName($value, string $fallback = '-'): string
    {
        if ($value === null || $value === '') {
            return $fallback;
        }

        if (is_numeric($value)) {
            static $userCache = [];
            $id = (int) $value;
            if (!array_key_exists($id, $userCache)) {
                $user = \App\Models\User::find($id);
                $userCache[$id] = $user?->name ?? ('User #' . $id);
            }

            return $userCache[$id];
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
}
