<?php

namespace App\Models\Gudang;

use App\Models\MasterData\MstGudang;
use App\Models\MasterData\MstLiniProduksi;
use App\Traits\AuditableTrait;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class DatPakaiHdr extends Model
{
    use HasFactory, AuditableTrait;

    protected $table = 'dat_pakai_hdr';
    protected $primaryKey = 'pakai_id';

    protected $fillable = [
        'pakai_no',
        'pakai_tgl',
        'shift_cd',
        'gudang_id',
        'gudang_tujuan_id',
        'lini_id',
        'lokasi_pabrik',
        'produksi_id',
        'tujuan_pemakaian',
        'catatan_txt',
        'status_st',
        'is_ada_koreksi',
        'catatan_verifikasi',
        'posted_at',
        'posted_by',
        'jurnal_id',
        'created_by',
        'updated_by',
        'deleted_by',
        'deleted_st',
        'active_st',
    ];

    protected $casts = [
        'pakai_tgl'       => 'date',
        'posted_at'       => 'datetime',
        'is_ada_koreksi'  => 'boolean',
        'deleted_st'      => 'boolean',
        'active_st'       => 'boolean',
    ];

    public function isDraft(): bool
    {
        return ($this->status_st ?? 'DRAFT') === 'DRAFT';
    }

    public function isPosted(): bool
    {
        return ($this->status_st ?? '') === 'POSTED';
    }

    /**
     * Cek apakah pemakaian bahan sudah selesai diproses oleh bagian produksi / pengemasan
     */
    public function isSelesaiProduksi(): bool
    {
        return ($this->status_st ?? '') === 'POSTED' || !empty($this->produksi_id);
    }

    /**
     * Label status operasional pabrik yang ramah operator (Opsi A)
     */
    public function getStatusLabelAttribute(): string
    {
        return $this->isSelesaiProduksi() ? 'SELESAI PRODUKSI' : 'PROSES PRODUKSI';
    }

    /**
     * Metadata visual badge status operasional pabrik
     */
    public function getStatusBadgeAttribute(): array
    {
        if ($this->isSelesaiProduksi()) {
            return [
                'label'  => 'SELESAI PRODUKSI',
                'bg'     => '#d1fae5',
                'color'  => '#065f46',
                'border' => '#a7f3d0',
                'icon'   => '✓',
            ];
        }

        return [
            'label'  => 'PROSES PRODUKSI',
            'bg'     => '#fef3c7',
            'color'  => '#92400e',
            'border' => '#fde68a',
            'icon'   => '🏭',
        ];
    }

    /**
     * Nama lengkap pembuat dokumen (Admin Gudang yang input)
     */
    public function getCreatorNameAttribute(): string
    {
        if (!empty($this->created_by)) {
            if (is_numeric($this->created_by)) {
                $user = \App\Models\User::find($this->created_by);
                if ($user) {
                    $role = $user->role_cd ? " ({$user->role_cd})" : '';
                    return $user->name . $role;
                }
            }
            return $this->created_by;
        }
        return 'Admin Gudang';
    }

    /**
     * Relasi ke Pengguna Pembuat Dokumen
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class, 'created_by', 'id');
    }

    /**
     * Relasi ke Riwayat Audit & Koreksi Verifikasi
     */
    public function revisiLogs(): HasMany
    {
        return $this->hasMany(DatPakaiRevisiLog::class, 'pakai_id', 'pakai_id')
            ->where('deleted_st', false)
            ->orderBy('revisi_tgl', 'desc');
    }

    /**
     * Relasi ke Jurnal Umum Akuntansi
     */
    public function jurnal(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Keuangan\DatJurnalHdr::class, 'jurnal_id', 'jurnal_id');
    }

    /**
     * Relasi ke Gudang Asal
     */
    public function gudang(): BelongsTo
    {
        return $this->belongsTo(MstGudang::class, 'gudang_id', 'gudang_id');
    }

    /**
     * Relasi ke Gudang Tujuan / Area Pemakai (Jika ditujukan ke Gudang Tertentu)
     */
    public function gudangTujuan(): BelongsTo
    {
        return $this->belongsTo(MstGudang::class, 'gudang_tujuan_id', 'gudang_id');
    }

    /**
     * Relasi ke Rincian Barang Keluar
     */
    public function details(): HasMany
    {
        return $this->hasMany(DatPakaiDtl::class, 'pakai_id', 'pakai_id');
    }

    /**
     * Relasi ke Laporan Hasil Produksi yang menggunakan dokumen ini (Bahan Baku Singkong/Minyak)
     */
    public function produksi(): HasOne
    {
        return $this->hasOne(\App\Models\Produksi\DatProduksiHdr::class, 'pakai_id', 'pakai_id')
            ->where('deleted_st', false);
    }

    /**
     * Relasi ke Tiket Produksi Terkait (jika pengeluaran kemasan ditujukan untuk batch produksi tertentu)
     */
    public function produksiTerkait(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Produksi\DatProduksiHdr::class, 'produksi_id', 'produksi_id');
    }

    /**
     * Relasi ke Dokumen Pengemasan (Packaging) yang menggunakan bahan dari pengeluaran ini
     */
    public function packaging(): HasOne
    {
        return $this->hasOne(\App\Models\Produksi\DatPackagingHdr::class, 'pakai_id', 'pakai_id')
            ->where('deleted_st', false);
    }

    public function lini(): BelongsTo
    {
        return $this->belongsTo(MstLiniProduksi::class, 'lini_id', 'lini_id');
    }

    protected static function booted(): void
    {
        static::saving(function (self $model) {
            if (empty($model->lini_id) && !empty($model->tujuan_pemakaian)) {
                $key = strtoupper(trim((string) $model->tujuan_pemakaian));
                $model->lini_id = MstLiniProduksi::where('deleted_st', false)
                    ->where(function ($q) use ($key) {
                        $q->whereRaw('UPPER(TRIM(lini_nm)) = ?', [$key])
                          ->orWhereRaw('UPPER(TRIM(lini_cd)) = ?', [$key]);
                    })
                    ->value('lini_id');
            }
        });
    }
}
