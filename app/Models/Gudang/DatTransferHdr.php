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
        'tipe_transfer',
        'loan_status_st',
        'ref_transfer_id',
        'return_mode',
        'received_by',
        'received_at',
        'receive_notes',
        'jurnal_id',
        'total_qty',
        'total_nilai',
        'total_nilai_pinjaman',
        'total_nilai_dikembalikan',
        'created_by',
        'updated_by',
        'deleted_by',
        'deleted_st',
        'active_st',
        'version_no',
    ];

    protected $casts = [
        'transfer_tgl'             => 'date',
        'received_at'              => 'datetime',
        'ref_transfer_id'          => 'integer',
        'total_qty'                => 'decimal:4',
        'total_nilai'              => 'decimal:4',
        'total_nilai_pinjaman'     => 'decimal:4',
        'total_nilai_dikembalikan' => 'decimal:4',
        'jurnal_id'                => 'integer',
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
     * Relasi ke Dokumen Pinjaman Induk (untuk dokumen PENGEMBALIAN)
     */
    public function parentPinjaman(): BelongsTo
    {
        return $this->belongsTo(DatTransferHdr::class, 'ref_transfer_id', 'transfer_id')
            ->where('deleted_st', false);
    }

    /**
     * Relasi ke Daftar Dokumen Pengembalian (untuk dokumen PINJAMAN)
     */
    public function pengembalianList(): HasMany
    {
        return $this->hasMany(DatTransferHdr::class, 'ref_transfer_id', 'transfer_id')
            ->where('deleted_st', false)
            ->orderByDesc('transfer_id');
    }

    /**
     * Relasi ke Pembuat Dokumen (cocokkan berdasarkan nama agar tidak join string ke bigint)
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by', 'name');
    }

    /**
     * Alias relasi pembuat dokumen
     */
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by', 'name');
    }

    /**
     * Relasi ke Penerima / Konfirmasi Dokumen
     */
    public function receivedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by', 'name');
    }

    /**
     * Relasi ke User yang melakukan VOID (disimpan pada updated_by saat VOID)
     */
    public function voidBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by', 'name');
    }

    /**
     * Accessor nama pembuat dokumen yang aman untuk nilai string maupun ID numerik
     */
    public function getCreatorNameAttribute(): string
    {
        return $this->resolveAuditUserName($this->created_by, $this->relationLoaded('createdBy') ? $this->createdBy : null, 'SYSTEM');
    }

    /**
     * Accessor nama penerima dokumen
     */
    public function getReceiverNameAttribute(): string
    {
        return $this->resolveAuditUserName($this->received_by, $this->relationLoaded('receivedBy') ? $this->receivedBy : null, '-');
    }

    /**
     * Ekstrak metadata VOID (pelaku, waktu, alasan) dari catatan_txt & updated_by
     */
    public function getVoidAuditInfoAttribute(): array
    {
        if (!$this->isVoid()) {
            return [
                'is_void' => false,
                'by'      => null,
                'at'      => null,
                'reason'  => null,
            ];
        }

        $voidBy = $this->resolveAuditUserName($this->updated_by, $this->relationLoaded('voidBy') ? $this->voidBy : null, 'User');
        $voidAt = $this->updated_at ? $this->updated_at->format('d/m/Y H:i') : '-';
        $voidReason = null;

        if (!empty($this->catatan_txt) && preg_match('/\[VOID oleh (.*?) pada (.*?)\]:\s*(.+)$/ms', $this->catatan_txt, $matches)) {
            $voidBy = trim($matches[1]) ?: $voidBy;
            $voidAt = trim($matches[2]) ?: $voidAt;
            $voidReason = trim($matches[3]);
        }

        return [
            'is_void' => true,
            'by'      => $voidBy,
            'at'      => $voidAt,
            'reason'  => $voidReason,
        ];
    }

    protected function resolveAuditUserName(?string $rawValue, ?User $relatedUser, string $fallback): string
    {
        if ($relatedUser && !empty($relatedUser->name)) {
            return $relatedUser->name;
        }

        if (empty($rawValue)) {
            return $fallback;
        }

        if (is_numeric($rawValue)) {
            return User::find((int) $rawValue)?->name ?? (string) $rawValue;
        }

        return (string) $rawValue;
    }
}
