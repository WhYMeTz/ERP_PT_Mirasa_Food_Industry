<?php

namespace App\Models\Produksi;

use App\Models\MasterData\MstBarang;
use App\Models\MasterData\MstGudang;
use App\Traits\AuditableTrait;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DatPackagingHdr extends Model
{
    use HasFactory, AuditableTrait;

    protected $table = 'dat_packaging_hdr';
    protected $primaryKey = 'pack_id';

    protected $fillable = [
        'pack_no',
        'pack_tgl',
        'shift',
        'operator_nama',
        'karyawan_id',
        'jumlah_personil',
        'jumlah_mesin',
        'gudang_id',
        'gudang_asal_id',
        'barang_jadi_id',
        'bom_id',
        'produksi_id',
        'pakai_id',
        'target_karton_qty',
        'hasil_karton_qty',
        'hasil_pack_qty',
        'tarik_pack_lalu_qty',
        'satuan_hasil',
        'isi_per_karton_pcs',
        'gramatur_gr',
        'hasil_pcs_qty',
        'batch_no',
        'expired_tgl',
        'total_biaya_wip',
        'total_biaya_kemasan',
        'lakban_atas_gr',
        'lakban_bawah_gr',
        'lakban_jumlah_gr',
        'lakban_nilai',
        'total_biaya_tenaga_kerja',
        'total_biaya_lain',
        'total_biaya_produksi',
        'hpp_per_karton',
        'hpp_per_pcs',
        'is_hpp_final',
        'hpp_finalized_at',
        'hpp_finalized_by',
        'jurnal_id',
        'catatan_txt',
        'status_cd',
        'verif_status',
        'qty_terima_gudang',
        'selisih_karton',
        'verif_by',
        'verif_at',
        'verif_catatan',
        'atasan_reviewed_st',
        'atasan_reviewed_by',
        'atasan_reviewed_at',
        'atasan_catatan',
        'created_by',
        'updated_by',
        'deleted_by',
        'deleted_st',
        'active_st',
        'version_no',
    ];

    protected $casts = [
        'pack_tgl'                 => 'date',
        'expired_tgl'              => 'date',
        'target_karton_qty'        => 'decimal:4',
        'hasil_karton_qty'         => 'decimal:4',
        'hasil_pack_qty'           => 'decimal:4',
        'tarik_pack_lalu_qty'      => 'decimal:4',
        'isi_per_karton_pcs'       => 'decimal:4',
        'gramatur_gr'              => 'decimal:4',
        'hasil_pcs_qty'            => 'decimal:4',
        'total_biaya_wip'          => 'decimal:4',
        'total_biaya_kemasan'      => 'decimal:4',
        'lakban_atas_gr'           => 'decimal:4',
        'lakban_bawah_gr'          => 'decimal:4',
        'lakban_jumlah_gr'         => 'decimal:4',
        'lakban_nilai'             => 'decimal:4',
        'total_biaya_tenaga_kerja' => 'decimal:4',
        'total_biaya_lain'         => 'decimal:4',
        'total_biaya_produksi'     => 'decimal:4',
        'hpp_per_karton'           => 'decimal:4',
        'hpp_per_pcs'              => 'decimal:4',
        'is_hpp_final'             => 'boolean',
        'hpp_finalized_at'         => 'datetime',
        'qty_terima_gudang'        => 'decimal:4',
        'selisih_karton'           => 'decimal:4',
        'verif_at'                 => 'datetime',
        'atasan_reviewed_st'       => 'boolean',
        'atasan_reviewed_at'       => 'datetime',
        'deleted_st'               => 'boolean',
        'active_st'                => 'boolean',
        'version_no'               => 'integer',
    ];

    /**
     * Relasi ke Jurnal Umum Akuntansi (Saat HPP FG Diterbitkan)
     */
    public function jurnal(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Akuntansi\DatJurnalHdr::class, 'jurnal_id', 'jurnal_id');
    }

    /**
     * Relasi ke Gudang Penyimpanan Barang Jadi (FG)
     */
    public function gudang(): BelongsTo
    {
        return $this->belongsTo(MstGudang::class, 'gudang_id', 'gudang_id');
    }

    /**
     * Relasi ke Gudang Asal Pengambilan Bahan Kemasan
     */
    public function gudangAsal(): BelongsTo
    {
        return $this->belongsTo(MstGudang::class, 'gudang_asal_id', 'gudang_id');
    }

    /**
     * Relasi ke Master Barang Jadi (FG)
     */
    public function barangJadi(): BelongsTo
    {
        return $this->belongsTo(MstBarang::class, 'barang_jadi_id', 'barang_id');
    }

    /**
     * Relasi ke Master Karyawan (Operator / Leader Kemas)
     */
    public function karyawan(): BelongsTo
    {
        return $this->belongsTo(\App\Models\MasterData\MstKaryawan::class, 'karyawan_id', 'karyawan_id');
    }

    /**
     * Relasi ke Master BOM Resep Kemasan Acuan
     */
    public function bom(): BelongsTo
    {
        return $this->belongsTo(MstBomHdr::class, 'bom_id', 'bom_id');
    }

    /**
     * Relasi ke Dokumen Produksi WIP Asal
     */
    public function produksi(): BelongsTo
    {
        return $this->belongsTo(DatProduksiHdr::class, 'produksi_id', 'produksi_id');
    }

    /**
     * Relasi ke Dokumen Pengeluaran Bahan Kemas dari Gudang
     */
    public function pemakaian(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Gudang\DatPakaiHdr::class, 'pakai_id', 'pakai_id');
    }

    /**
     * Relasi ke Laporan Kemas Operator (jika ditarik dari lapangan)
     */
    public function laporanKemasOperator(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(DatLaporanKemasOperator::class, 'pack_id', 'pack_id');
    }

    /**
     * Relasi ke Rincian Bahan yang Dikonsumsi
     */
    public function details(): HasMany
    {
        return $this->hasMany(DatPackagingDtl::class, 'pack_id', 'pack_id');
    }

    /**
     * Relasi ke Riwayat Berita Acara Penyesuaian HPP (Audit Trail)
     */
    public function adjustmentLogs(): HasMany
    {
        return $this->hasMany(DatPackagingAdjustmentLog::class, 'pack_id', 'pack_id')->orderBy('adj_id', 'desc');
    }

    /**
     * Relasi ke Mutasi Buffer Sisa Eceran Pack
     */
    public function bufferLogs(): HasMany
    {
        return $this->hasMany(DatPackagingBufferLog::class, 'pack_id', 'pack_id')->orderBy('buffer_id', 'desc');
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
     * Total kuantitas bahan curah (WIP) terpakai (dalam Kg)
     */
    public function getTotalWipKgAttribute(): float
    {
        if ($this->relationLoaded('details')) {
            return (float) $this->details
                ->filter(fn($d) => strtoupper($d->kategori_bahan ?? '') === 'WIP')
                ->sum('qty_aktual');
        }

        return (float) $this->details()
            ->where('kategori_bahan', 'WIP')
            ->sum('qty_aktual');
    }

    /**
     * Scope data aktif (belum dihapus secara soft-delete)
     */
    public function scopeActive($query)
    {
        return $query->where('deleted_st', false);
    }

    /**
     * Mengecek apakah dokumen HPP pengemasan ini sudah difinalisasi oleh Keuangan
     */
    public function isHppFinal(): bool
    {
        return (bool) ($this->is_hpp_final ?? false);
    }

    public function isVerified(): bool
    {
        return strtoupper((string) ($this->verif_status ?? '')) === 'VERIFIED' || $this->status_cd === 'POSTED';
    }

    public function isRevisi(): bool
    {
        return strtoupper((string) ($this->verif_status ?? '')) === 'REVISI';
    }

    public function isPendingVerif(): bool
    {
        return $this->status_cd === 'PENDING_VERIF' || (!$this->isVerified() && $this->status_cd !== 'VOID');
    }

    /**
     * Mengecek apakah HPP pengemasan ini sudah siap dihitung (memerlukan HPP produksi asal sudah final)
     */
    public function canCalculateHpp(): bool
    {
        if (!$this->produksi_id) {
            return true;
        }
        $prod = $this->produksi;
        return $prod && (float) ($prod->hpp_per_kg ?? 0) > 0;
    }

    /**
     * Dapatkan status kesiapan HPP: 'FINAL', 'READY', 'WAITING_PROD_HPP'
     */
    public function getHppStatusAttribute(): string
    {
        if ($this->isHppFinal()) {
            return 'FINAL';
        }

        if ($this->produksi_id && !$this->canCalculateHpp()) {
            return 'WAITING_PROD_HPP';
        }

        return 'READY';
    }
}
