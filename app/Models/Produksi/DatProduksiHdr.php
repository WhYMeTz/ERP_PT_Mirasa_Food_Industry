<?php

namespace App\Models\Produksi;

use App\Models\Gudang\DatPakaiHdr;
use App\Models\MasterData\MstGudang;
use App\Models\MasterData\MstLiniProduksi;
use App\Traits\AuditableTrait;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Model Transaksi Header Produksi & Kalkulasi HPP (dat_produksi_hdr).
 * Mengelola lembar kerja HPP, biaya bahan baku, BOP, BTKL, dan rendemen per tanggal/shift produksi.
 */
class DatProduksiHdr extends Model
{
    use HasFactory, AuditableTrait;

    protected $table = 'dat_produksi_hdr';
    protected $primaryKey = 'produksi_id';

    protected $fillable = [
        'produksi_id',
        'produksi_no',
        'produksi_tgl',
        'hari_nm',
        'pakai_id',
        'gudang_id',
        'lini_id',
        'lini_produksi',
        'lokasi_pabrik',
        'bf_aktif_count',
        'shift_cd',
        'jam_produksi',
        'varietas_singkong',
        'qty_karton',
        'no_karton_awal',
        'no_karton_akhir',
        'status_cd',

        // Biaya Bahan
        'singkong_qty',
        'kulitan_qty',
        'kupasan_qty',
        'sisa_singkong_qty',
        'reject_singkong_qty',
        'singkong_nilai',
        'minyak_sawit_qty',
        'minyak_kelapa_qty',
        'minyak_nilai',
        'minyak_rasio_persen',
        'bumbu_qty',
        'bumbu_nilai',
        'karton_baru_qty',
        'karton_baru_nilai',
        'karton_bekas_qty',
        'karton_bekas_nilai',
        'plastik_hd_qty',
        'plastik_hd_nilai',
        'lakban_besar_qty',
        'lakban_besar_nilai',
        'lakban_kecil_qty',
        'lakban_kecil_nilai',
        'tali_rafia_qty',
        'tali_rafia_nilai',
        'total_bahan_nilai',

        // Energi & CNG
        'cng_nm3',
        'cng_mmbtu',
        'cng_tarif_usd',
        'cng_kurs_jisdor',
        'cng_tarif',
        'cng_nilai',

        // Tenaga Kerja
        'tk_jumlah_org',
        'tk_langsung_org',
        'tk_tidak_langsung_org',
        'tk_training_org',
        'tk_tarif_per_org',
        'tk_total_nilai',

        // Overhead FOH
        'fotocopy_nilai',
        'sarung_tangan_plastik_qty',
        'sarung_tangan_plastik_nilai',
        'sarung_tangan_kain_qty',
        'sarung_tangan_kain_nilai',
        'qc_pengawasan_nilai',
        'listrik_air_telp_nilai',
        'pemeliharaan_mesin_nilai',
        'penyusutan_mesin_nilai',
        'limbah_padat_nilai',
        'limbah_kimia_nilai',
        'total_overhead_nilai',

        // Total Biaya
        'total_biaya_produksi',

        // Output Timbangan WIP (Kg)
        'ifl_qty',
        'asin_barco_qty',
        'asin_sawit_qty',
        'no_salt_qty',
        'ucamp_qty',
        'balo_gelombang_qty',
        'balqi_qty',
        'berko_qty',
        'berko_me_qty',
        'total_berko_qty',
        'berko_persen',
        'total_wip_qty',

        // Limbah HACCP & Pemenuhan PO IFL (Formulir MFI/HACCP-04/FRM-03/045/VIII/2021)
        'waste_lengket_qty',
        'berko_ifl_qty',
        'berko_non_ifl_qty',
        'waste_total_qty',
        'waste_lengket_persen',
        'po_ifl_no',
        'po_ifl_realisasi_qty',
        'po_ifl_terpenuhi_st',

        // Metrik
        'rendemen_persen',
        'hpp_per_kg',
        'batch_wip_no',
        'exp_date',
        'catatan_txt',
        'jurnal_id',
        'hpp_finalized_at',
        'hpp_finalized_by',

        // Audit Trail
        'created_by',
        'updated_by',
        'deleted_by',
        'deleted_st',
        'active_st',
    ];

    protected $casts = [
        'produksi_tgl'                => 'date',
        'exp_date'                    => 'date',
        'qty_karton'                  => 'integer',
        'no_karton_awal'              => 'integer',
        'no_karton_akhir'             => 'integer',
        'bf_aktif_count'              => 'integer',
        'singkong_qty'                => 'decimal:4',
        'kulitan_qty'                 => 'decimal:4',
        'kupasan_qty'                 => 'decimal:4',
        'sisa_singkong_qty'           => 'decimal:4',
        'reject_singkong_qty'         => 'decimal:4',
        'singkong_nilai'              => 'decimal:2',
        'minyak_sawit_qty'            => 'decimal:4',
        'minyak_kelapa_qty'           => 'decimal:4',
        'minyak_nilai'                => 'decimal:2',
        'minyak_rasio_persen'         => 'decimal:2',
        'bumbu_qty'                   => 'decimal:4',
        'bumbu_nilai'                 => 'decimal:2',
        'karton_baru_qty'             => 'decimal:2',
        'karton_baru_nilai'           => 'decimal:2',
        'karton_bekas_qty'            => 'decimal:2',
        'karton_bekas_nilai'          => 'decimal:2',
        'plastik_hd_qty'              => 'decimal:2',
        'plastik_hd_nilai'            => 'decimal:2',
        'lakban_besar_qty'            => 'decimal:2',
        'lakban_besar_nilai'          => 'decimal:2',
        'lakban_kecil_qty'            => 'decimal:2',
        'lakban_kecil_nilai'          => 'decimal:2',
        'tali_rafia_qty'              => 'decimal:2',
        'tali_rafia_nilai'            => 'decimal:2',
        'total_bahan_nilai'           => 'decimal:2',
        'cng_nm3'                     => 'decimal:4',
        'cng_mmbtu'                   => 'decimal:4',
        'cng_tarif_usd'               => 'decimal:4',
        'cng_kurs_jisdor'             => 'decimal:2',
        'cng_tarif'                   => 'decimal:2',
        'cng_nilai'                   => 'decimal:2',
        'tk_jumlah_org'               => 'integer',
        'tk_langsung_org'             => 'integer',
        'tk_tidak_langsung_org'       => 'integer',
        'tk_training_org'             => 'integer',
        'tk_tarif_per_org'            => 'decimal:2',
        'tk_total_nilai'              => 'decimal:2',
        'fotocopy_nilai'              => 'decimal:2',
        'sarung_tangan_plastik_qty'   => 'decimal:2',
        'sarung_tangan_plastik_nilai' => 'decimal:2',
        'sarung_tangan_kain_qty'      => 'decimal:2',
        'sarung_tangan_kain_nilai'    => 'decimal:2',
        'qc_pengawasan_nilai'         => 'decimal:2',
        'listrik_air_telp_nilai'      => 'decimal:2',
        'pemeliharaan_mesin_nilai'    => 'decimal:2',
        'penyusutan_mesin_nilai'      => 'decimal:2',
        'limbah_padat_nilai'          => 'decimal:2',
        'limbah_kimia_nilai'          => 'decimal:2',
        'total_overhead_nilai'        => 'decimal:2',
        'total_biaya_produksi'        => 'decimal:2',
        'ifl_qty'                     => 'decimal:4',
        'asin_barco_qty'              => 'decimal:4',
        'asin_sawit_qty'              => 'decimal:4',
        'no_salt_qty'                 => 'decimal:4',
        'ucamp_qty'                   => 'decimal:4',
        'balo_gelombang_qty'          => 'decimal:4',
        'balqi_qty'                   => 'decimal:4',
        'berko_qty'                   => 'decimal:4',
        'berko_me_qty'                => 'decimal:4',
        'total_berko_qty'             => 'decimal:4',
        'berko_persen'                => 'decimal:2',
        'total_wip_qty'               => 'decimal:4',
        'waste_lengket_qty'           => 'decimal:4',
        'berko_ifl_qty'               => 'decimal:4',
        'berko_non_ifl_qty'           => 'decimal:4',
        'waste_total_qty'             => 'decimal:4',
        'waste_lengket_persen'        => 'decimal:2',
        'po_ifl_realisasi_qty'        => 'decimal:4',
        'po_ifl_terpenuhi_st'         => 'boolean',
        'rendemen_persen'             => 'decimal:2',
        'hpp_per_kg'                  => 'decimal:2',
        'deleted_st'                  => 'boolean',
        'active_st'                   => 'boolean',
    ];

    /**
     * Relasi ke Dokumen Pemakaian Bahan Gudang
     */
    /**
     * Menentukan apakah dokumen produksi ini telah selesai dikalkulasi HPP finalnya oleh Finance
     */
    public function getIsHppFinalAttribute(): bool
    {
        return !empty($this->hpp_finalized_at)
            || ((float) ($this->cng_nilai ?? 0) > 0)
            || ((float) ($this->tk_total_nilai ?? 0) > 0)
            || str_contains($this->catatan_txt ?? '', '[HPP FINAL')
            || str_contains($this->catatan_txt ?? '', 'HPP Finance')
            || !empty($this->jurnal_id);
    }

    /**
     * Rendemen Singkong Kulit (%) - Standar Pabrik: >= 33.0%
     */
    public function getRendemenKulitPersenAttribute(): float
    {
        $kulit = (float) ($this->kulitan_qty ?: $this->singkong_qty);
        $wip = (float) $this->total_wip_qty;
        if ($wip <= 0 && $this->relationLoaded('outputs')) {
            $wip = (float) $this->outputs->sum('qty_kg');
        }
        return $kulit > 0 ? round(($wip / $kulit) * 100, 2) : (float) ($this->rendemen_persen ?? 0);
    }

    /**
     * Rendemen Singkong Kupas (%) - Standar Pabrik: 44.0% - 45.0%
     */
    public function getRendemenKupasPersenAttribute(): float
    {
        $kulit = (float) ($this->kulitan_qty ?: $this->singkong_qty);
        $kupas = (float) $this->kupasan_qty;
        if ($kupas <= 0 || ($kulit > 0 && abs($kupas - ($kulit * 0.711)) > 1.0)) {
            $kupas = $kulit > 0 ? round($kulit * 0.711, 4) : 0;
        }
        $wip = (float) $this->total_wip_qty;
        if ($wip <= 0 && $this->relationLoaded('outputs')) {
            $wip = (float) $this->outputs->sum('qty_kg');
        }
        return $kupas > 0 ? round(($wip / $kupas) * 100, 2) : 0;
    }

    /**
     * Deteksi jenis singkong utama yang tercatat pada SPK / BPPB
     */
    public function getSingkongTipeAttribute(): string
    {
        if ((float) $this->kupasan_qty > 0 && (float) $this->kulitan_qty <= 0) {
            return 'KUPAS';
        }
        if ($this->relationLoaded('pemakaianBahan') && $this->pemakaianBahan) {
            foreach ($this->pemakaianBahan->details ?? [] as $dtl) {
                $nm = strtoupper($dtl->barang?->barang_nm ?? '');
                $cd = strtoupper($dtl->barang?->barang_cd ?? '');
                if (str_contains($nm, 'KUPAS') || $cd === 'BB-SK001') {
                    return 'KUPAS';
                }
            }
        }
        return 'KULIT';
    }

    public function pemakaianBahan(): BelongsTo
    {
        return $this->belongsTo(DatPakaiHdr::class, 'pakai_id', 'pakai_id');
    }

    /**
     * Peta Nomor Batch Bahan Baku Masuk dari Dokumen Pemakaian (BPPB)
     * Mengelompokkan nomor batch per kategori komponen biaya (BBL, Kemasan, dll)
     */
    public function getBahanBakuBatchMapAttribute(): array
    {
        $map = [];
        if (!$this->relationLoaded('pemakaianBahan') || !$this->pemakaianBahan) {
            $this->loadMissing('pemakaianBahan.details.barang');
        }

        if (!$this->pemakaianBahan || !$this->pemakaianBahan->details) {
            return $map;
        }

        foreach ($this->pemakaianBahan->details as $dtl) {
            $barang = $dtl->barang;
            if (!$barang) continue;

            $batch = trim($dtl->batch_no ?? '');
            if (!$batch) continue;

            $nm = strtoupper($barang->barang_nm ?? '');
            $cd = strtoupper($barang->barang_cd ?? '');

            if (str_contains($nm, 'SINGKONG') || str_contains($cd, 'SNG')) {
                $map['singkong'][] = $batch;
            } elseif (str_contains($nm, 'MINYAK') || str_contains($cd, 'MSW') || str_contains($cd, 'MKL')) {
                $map['minyak'][] = $batch;
            } elseif (str_contains($nm, 'BUMBU') || str_contains($nm, 'GARAM') || str_contains($nm, 'MSG') || str_contains($cd, 'BMB')) {
                $map['bumbu'][] = $batch;
            } elseif (str_contains($nm, 'KARTON') && str_contains($nm, 'BARU')) {
                $map['karton_baru'][] = $batch;
            } elseif (str_contains($nm, 'KARTON') && str_contains($nm, 'BEKAS')) {
                $map['karton_bekas'][] = $batch;
            } elseif (str_contains($nm, 'PLASTIK') || str_contains($nm, 'HD')) {
                $map['plastik_hd'][] = $batch;
            } elseif (str_contains($nm, 'LAKBAN') && str_contains($nm, 'BESAR')) {
                $map['lakban_besar'][] = $batch;
            } elseif (str_contains($nm, 'LAKBAN') && str_contains($nm, 'KECIL')) {
                $map['lakban_kecil'][] = $batch;
            } elseif (str_contains($nm, 'RAFIA') || str_contains($nm, 'TALI')) {
                $map['tali_rafia'][] = $batch;
            } else {
                $map['lainnya'][] = "{$barang->barang_nm}: {$batch}";
            }
        }

        foreach ($map as $key => $batches) {
            $map[$key] = array_values(array_unique($batches));
        }

        return $map;
    }

    /**
     * Relasi ke Gudang Hasil Olahan WIP
     */
    public function gudang(): BelongsTo
    {
        return $this->belongsTo(MstGudang::class, 'gudang_id', 'gudang_id');
    }

    /**
     * Relasi ke Rincian Detail Output Hasil Produksi (diurutkan Produk Utama teratas, lalu Berko, Lengket, dan Remahan)
     */
    public function details(): HasMany
    {
        return $this->hasMany(DatProduksiDtl::class, 'produksi_id', 'produksi_id')
            ->where('deleted_st', false)
            ->orderByRaw("
                CASE 
                    WHEN UPPER(COALESCE(kategori_output, '')) LIKE '%LGT%' OR UPPER(COALESCE(kategori_output, '')) LIKE '%LENGKET%' THEN 3
                    WHEN UPPER(COALESCE(kategori_output, '')) LIKE '%BRK%' OR UPPER(COALESCE(kategori_output, '')) LIKE '%BERKO%' OR UPPER(COALESCE(kategori_output, '')) LIKE '%KW2%' THEN 2
                    WHEN UPPER(COALESCE(kategori_output, '')) LIKE '%RMH%' OR UPPER(COALESCE(kategori_output, '')) LIKE '%REMAHAN%' OR UPPER(COALESCE(kategori_output, '')) LIKE '%AFV%' THEN 4
                    ELSE 1
                END ASC,
                qty_kg DESC
            ");
    }

    /**
     * Alias outputs() untuk backward compatibility dengan kode lama
     */
    public function outputs(): HasMany
    {
        return $this->details();
    }

    /**
     * Accessor jumlah total tenaga kerja harian (fallback ke sum jika tk_jumlah_org kosong).
     */
    public function getTkJumlahOrgAttribute($value): int
    {
        if ($value !== null && (int) $value > 0) {
            return (int) $value;
        }
        return (int) (($this->attributes['tk_langsung_org'] ?? 0) + ($this->attributes['tk_tidak_langsung_org'] ?? 0) + ($this->attributes['tk_training_org'] ?? 0));
    }

    /**
     * Relasi ke Log Riwayat Penyesuaian HPP (Audit Trail)
     */
    public function adjustmentLogs(): HasMany
    {
        return $this->hasMany(DatProduksiAdjustmentLog::class, 'produksi_id', 'produksi_id')
            ->where('deleted_st', false)
            ->orderBy('created_at', 'desc');
    }

    /**
     * Dapatkan riwayat penyesuaian HPP yang boleh dilihat oleh pengguna login berdasarkan role-nya.
     * Super Administrator & Direksi dapat melihat seluruh riwayat berita acara.
     * Role lain hanya dapat melihat berita acara yang diterbitkan oleh role yang bersangkutan.
     */
    public function visibleAdjustmentLogs(?\App\Models\User $user = null)
    {
        $user = $user ?? auth()->user();
        $logs = $this->adjustmentLogs;

        if (!$user || $user->isSuperAdmin() || in_array(strtoupper((string) $user->role_cd), ['SUPERADMIN', 'DIREKSI'])) {
            return $logs;
        }

        $roleCd = strtoupper((string) $user->role_cd);

        return $logs->filter(function ($log) use ($user, $roleCd) {
            if (!empty($log->role_cd)) {
                return strtoupper($log->role_cd) === $roleCd;
            }
            if (!empty($log->user_id) && $log->user_id == $user->id) {
                return true;
            }
            $cb = strtoupper((string) $log->created_by);
            return str_contains($cb, $roleCd) || str_contains($cb, strtoupper((string) $user->name));
        });
    }

    /**
     * Relasi ke Dokumen Pengeluaran Bahan Kemas Gudang yang ditautkan ke produksi ini
     */
    public function pengeluaranKemasan(): HasMany
    {
        return $this->hasMany(\App\Models\Gudang\DatPakaiHdr::class, 'produksi_id', 'produksi_id')
            ->where('deleted_st', false);
    }

    /**
     * Relasi ke Dokumen Pengemasan (Packaging) dari hasil produksi Berko ini
     */
    public function packagings(): HasMany
    {
        return $this->hasMany(DatPackagingHdr::class, 'produksi_id', 'produksi_id')
            ->where('deleted_st', false);
    }

    /**
     * Relasi ke Dokumen Jurnal Umum Otomatis saat HPP WIP difinalisasi
     */
    public function jurnal(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Akuntansi\DatJurnalHdr::class, 'jurnal_id', 'jurnal_id');
    }

    /**
     * Scope query berdasarkan lokasi pabrik (BARAT / TIMUR)
     */
    public function scopePabrik($query, ?string $lokasi)
    {
        if (empty($lokasi)) {
            return $query;
        }
        return $query->where('lokasi_pabrik', strtoupper($lokasi));
    }

    /**
     * Scope query khusus Pabrik Barat
     */
    public function scopeBarat($query)
    {
        return $query->where(function ($q) {
            $q->where('lokasi_pabrik', 'BARAT')->orWhereNull('lokasi_pabrik');
        });
    }

    /**
     * Scope query khusus Pabrik Timur
     */
    public function scopeTimur($query)
    {
        return $query->where('lokasi_pabrik', 'TIMUR');
    }

    public function lini(): BelongsTo
    {
        return $this->belongsTo(MstLiniProduksi::class, 'lini_id', 'lini_id');
    }

    public function gradeLogs(): HasMany
    {
        return $this->hasMany(DatProduksiGradeLog::class, 'produksi_id', 'produksi_id')
            ->orderByDesc('created_at')
            ->orderByDesc('log_id');
    }

    protected static function booted(): void
    {
        static::saving(function (self $model) {
            if (empty($model->lini_id) && !empty($model->lini_produksi)) {
                $key = strtoupper(trim((string) $model->lini_produksi));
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
