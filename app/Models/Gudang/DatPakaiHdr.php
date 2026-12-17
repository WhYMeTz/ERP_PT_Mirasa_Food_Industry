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
        'target_barang_jadi_id',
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

    /**
     * Static cache daftar nama lini non-WIP (FG/Packaging) per request agar tidak memicu N+1 query.
     *
     * @var array<int, string>|null
     */
    protected static ?array $nonWipLiniNamesCache = null;

    public function isDraft(): bool
    {
        return ($this->status_st ?? 'DRAFT') === 'DRAFT';
    }

    public function isPosted(): bool
    {
        return ($this->status_st ?? '') === 'POSTED';
    }

    /**
     * Cek apakah pemakaian bahan sudah selesai diproses oleh bagian produksi / pengemasan.
     * BPPB DRAFT tidak dianggap selesai hanya karena memiliki referensi produksi_id.
     */
    public function isSelesaiProduksi(): bool
    {
        if (($this->status_st ?? '') === 'POSTED') {
            return true;
        }

        $produksi = $this->relationLoaded('produksi') ? $this->produksi : $this->produksi()->first();
        if ($produksi && in_array(strtoupper((string) ($produksi->status_cd ?? '')), ['POSTED', 'SELESAI'], true)) {
            return true;
        }

        $packaging = $this->relationLoaded('packaging') ? $this->packaging : $this->packaging()->first();
        if ($packaging && in_array(strtoupper((string) ($packaging->status_cd ?? '')), ['POSTED', 'SELESAI'], true)) {
            return true;
        }

        return false;
    }

    /**
     * Daftar nama lini non-WIP (FG/Packaging) dari MstLiniProduksi dengan static cache per request.
     *
     * @return array<int, string>
     */
    public static function getNonWipLiniNames(): array
    {
        if (self::$nonWipLiniNamesCache === null) {
            self::$nonWipLiniNamesCache = MstLiniProduksi::where('deleted_st', false)
                ->where(function ($q) {
                    $q->whereNull('kategori_lini')
                      ->orWhere('kategori_lini', 'NOT ILIKE', '%WIP%');
                })
                ->pluck('lini_nm')
                ->map(fn ($nm) => strtoupper(trim((string) $nm)))
                ->filter()
                ->values()
                ->all();
        }

        return self::$nonWipLiniNamesCache;
    }

    /**
     * Deteksi apakah kombinasi tujuan pemakaian / target barang jadi termasuk tujuan Packaging / FG.
     */
    public static function isPackagingTujuanValue(string $tujuanPemakaian, ?int $targetBarangJadiId = null): bool
    {
        if (!empty($targetBarangJadiId)) {
            return true;
        }

        $tujuan = strtoupper(trim($tujuanPemakaian));
        if ($tujuan === '') {
            return false;
        }

        if (str_contains($tujuan, 'PACKAGING')
            || str_contains($tujuan, 'PENGEMASAN')
            || str_contains($tujuan, 'PACKING')) {
            return true;
        }

        return in_array($tujuan, self::getNonWipLiniNames(), true);
    }

    /**
     * Cek apakah dokumen BPPB ditujukan untuk Lini Packaging / Pengemasan / FG
     */
    public function isPackagingTujuan(): bool
    {
        return self::isPackagingTujuanValue(
            (string) ($this->tujuan_pemakaian ?? ''),
            !empty($this->target_barang_jadi_id) ? (int) $this->target_barang_jadi_id : null
        );
    }

    /**
     * Label status operasional pabrik yang ramah operator (Dinamis Produksi vs Packaging)
     */
    public function getStatusLabelAttribute(): string
    {
        $proses = $this->isPackagingTujuan() ? 'PACKAGING' : 'PRODUKSI';
        return $this->isSelesaiProduksi() ? "SELESAI {$proses}" : "PROSES {$proses}";
    }

    /**
     * Metadata visual badge status operasional pabrik
     */
    public function getStatusBadgeAttribute(): array
    {
        $isPack = $this->isPackagingTujuan();
        $proses = $isPack ? 'PACKAGING' : 'PRODUKSI';

        if ($this->isSelesaiProduksi()) {
            return [
                'label'  => "SELESAI {$proses}",
                'bg'     => '#d1fae5',
                'color'  => '#065f46',
                'border' => '#a7f3d0',
                'icon'   => '✓',
            ];
        }

        return $isPack
            ? [
                'label'  => "PROSES {$proses}",
                'bg'     => '#e0f2fe',
                'color'  => '#0369a1',
                'border' => '#bae6fd',
                'icon'   => '📦',
            ]
            : [
                'label'  => "PROSES {$proses}",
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
            if ($this->relationLoaded('creator') && $this->creator) {
                $role = $this->creator->role_cd ? " ({$this->creator->role_cd})" : '';
                return $this->creator->name . $role;
            }
            if (is_numeric($this->created_by)) {
                $user = \App\Models\User::find($this->created_by);
                if ($user) {
                    $role = $user->role_cd ? " ({$user->role_cd})" : '';
                    return $user->name . $role;
                }
            }
            return (string) $this->created_by;
        }
        return 'Admin Gudang';
    }

    /**
     * Nama pengubah terakhir dokumen
     */
    public function getUpdaterNameAttribute(): ?string
    {
        if (empty($this->updated_by)) {
            return null;
        }
        if ($this->relationLoaded('updater') && $this->updater) {
            $role = $this->updater->role_cd ? " ({$this->updater->role_cd})" : '';
            return $this->updater->name . $role;
        }
        if (is_numeric($this->updated_by)) {
            $user = \App\Models\User::find($this->updated_by);
            if ($user) {
                $role = $user->role_cd ? " ({$user->role_cd})" : '';
                return $user->name . $role;
            }
        }
        return (string) $this->updated_by;
    }

    /**
     * Nama petugas yang memposting dokumen
     */
    public function getPosterNameAttribute(): ?string
    {
        if (empty($this->posted_by)) {
            return null;
        }
        if ($this->relationLoaded('poster') && $this->poster) {
            $role = $this->poster->role_cd ? " ({$this->poster->role_cd})" : '';
            return $this->poster->name . $role;
        }
        if (is_numeric($this->posted_by)) {
            $user = \App\Models\User::find($this->posted_by);
            if ($user) {
                $role = $user->role_cd ? " ({$user->role_cd})" : '';
                return $user->name . $role;
            }
        }
        return (string) $this->posted_by;
    }

    /**
     * Ekstrak alasan Override FIFO dari catatan_txt jika ada tag [OVERRIDE FIFO: ...]
     */
    public function getFifoOverrideReasonAttribute(): ?string
    {
        $catatan = (string) ($this->catatan_txt ?? '');
        if ($catatan === '') {
            return null;
        }
        if (preg_match('/\[OVERRIDE\s+FIFO:\s*([^\]]+)\]/i', $catatan, $matches)) {
            $reason = trim($matches[1]);
            return $reason !== '' ? $reason : null;
        }
        return null;
    }

    /**
     * Catatan bersih tanpa tag [OVERRIDE FIFO: ...]
     */
    public function getCatatanCleanAttribute(): ?string
    {
        $catatan = (string) ($this->catatan_txt ?? '');
        if ($catatan === '') {
            return null;
        }
        $clean = trim((string) preg_replace('/\s*\[OVERRIDE\s+FIFO:\s*[^\]]+\]/i', '', $catatan));
        return $clean !== '' ? $clean : null;
    }

    /**
     * Relasi ke Pengguna Pembuat Dokumen
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class, 'created_by', 'id');
    }

    /**
     * Relasi ke Pengguna Pengubah Terakhir Dokumen
     */
    public function updater(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class, 'updated_by', 'id');
    }

    /**
     * Relasi ke Pengguna Pemosting Dokumen
     */
    public function poster(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class, 'posted_by', 'id');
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

    /**
     * Target Produk Jadi (FG) opsional khusus BPPB Lini Packaging
     */
    public function targetBarangJadi(): BelongsTo
    {
        return $this->belongsTo(\App\Models\MasterData\MstBarang::class, 'target_barang_jadi_id', 'barang_id');
    }

    /**
     * Relasi ke Log Mutasi Buffer Material Ruang Kemas
     */
    public function bufferLogs(): HasMany
    {
        return $this->hasMany(\App\Models\Produksi\DatPackagingMaterialBufferLog::class, 'pakai_id', 'pakai_id')
            ->orderBy('buffer_log_id', 'asc');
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
