<?php

namespace App\Models\MasterData;

use App\Traits\AuditableTrait;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MstBarang extends Model
{
    use HasFactory, AuditableTrait;

    protected $table = 'mst_barang';
    protected $primaryKey = 'barang_id';

    protected $fillable = [
        'barang_cd',
        'barang_nm',
        'jenis_barang_id',
        'grade_cd',
        'kategori_output_cd',
        'sirkular_role',
        'satuan_dasar_id',
        'satuan_besar_id',
        'konversi_qty',
        'batas_minimum_qty',
        'harga_beli_standar',
        'harga_jual',
        'harga_jual_idm_alfa',
        'harga_jual_alfamidi',
        'harga_jual_ifm_smg',
        'harga_jual_ifm_ckl',
        'created_by',
        'updated_by',
        'deleted_by',
        'deleted_st',
        'active_st',
    ];

    public const KATEGORI_OUTPUT_LIST = [
        'FCC_NON_BUMBU' => 'Khusus Indofood (FCC Non Bumbu 6 kg/box - Rilis)',
        'EKSPOR'        => 'Produk Ekspor (Lolos Rilis)',
        'WIP_BERBUMBU'  => 'Curah Berbumbu (Hasil Seasoning)',
        'WIP_TAWAR'     => 'Curah Tawar (Polos)',
        'WIP_HOLD'      => 'Tidak Jadi Rilis (Hold QC)',
        'WIP_AFKIR'     => 'Hasil Langsung Afkir / Limbah Dapur (Berko, Remahan, Lengket)',
    ];

    public const SIRKULAR_ROLE_LIST = [
        'KARTON_BARU'  => 'Karton Baru IFM (Tarif 1/5 Siklus)',
        'KARTON_BEKAS' => 'Karton Bekas / Puteran / Retur Layak (Rp 0)',
        'KARTON_RUSAK' => 'Karton Rusak / Afkir Dus',
    ];

    /**
     * Resolusi dinamis barang berdasarkan peran sirkular di Master Barang (dengan fallback kode lama jika belum diset).
     */
    public static function findBySirkularRole(string $role, ?string $fallbackCd = null): ?self
    {
        $found = static::active()
            ->where('sirkular_role', strtoupper(trim($role)))
            ->orderBy('barang_id')
            ->first();

        if ($found || empty($fallbackCd)) {
            return $found;
        }

        return static::active()->where('barang_cd', $fallbackCd)->first();
    }

    public function isKartonBaru(): bool
    {
        if (!empty($this->sirkular_role)) {
            return $this->sirkular_role === 'KARTON_BARU';
        }
        return strtoupper((string) $this->barang_cd) === 'KIF00G-BP1';
    }

    public function isKartonBekas(): bool
    {
        if (!empty($this->sirkular_role)) {
            return $this->sirkular_role === 'KARTON_BEKAS';
        }
        $cd = strtoupper((string) $this->barang_cd);
        $nm = strtoupper((string) $this->barang_nm);
        return in_array($cd, ['KIF00G-PUT', 'KIF00G-BMG'], true)
            || str_contains($nm, 'PUTERAN')
            || str_contains($nm, 'BEKAS');
    }

    public function isKartonRusak(): bool
    {
        if (!empty($this->sirkular_role)) {
            return $this->sirkular_role === 'KARTON_RUSAK';
        }
        $cd = strtoupper((string) $this->barang_cd);
        $nm = strtoupper((string) $this->barang_nm);
        return in_array($cd, ['KMS-KTN-REJ', 'RSK-KTN01'], true)
            || str_contains($nm, 'REJECT')
            || str_contains($nm, 'AFKIR DUS');
    }

    protected $casts = [
        'konversi_qty'        => 'decimal:4',
        'batas_minimum_qty'   => 'decimal:4',
        'harga_beli_standar'  => 'decimal:4',
        'harga_jual'          => 'decimal:4',
        'harga_jual_idm_alfa' => 'decimal:4',
        'harga_jual_alfamidi' => 'decimal:4',
        'harga_jual_ifm_smg'  => 'decimal:4',
        'harga_jual_ifm_ckl'  => 'decimal:4',
        'deleted_st'          => 'boolean',
        'active_st'           => 'boolean',
    ];

    /**
     * The "booted" method of the model.
     * Beban karton dibebankan penuh (100%) saat baru; karton bekas/puteran bernilai Rp 0.
     */
    protected static function booted(): void
    {
        // Auto-sync pembagian 5 dinonaktifkan sesuai kebijakan baru (beban penuh saat karton baru).
    }

    /**
     * Resolusi harga jual barang berdasarkan mitra pelanggan (Customer Tier Pricing).
     */
    public function getHargaForCustomer($customer = null): float
    {
        if (!$customer) {
            return (float) ($this->harga_jual ?: $this->harga_beli_standar);
        }

        $cId = is_object($customer) ? ($customer->customer_id ?? null) : (int)$customer;
        $cKlas = strtoupper(is_object($customer) ? ($customer->klasifikasi ?? '') : '');
        $cNm = strtoupper(is_object($customer) ? ($customer->customer_nm ?? '') : '');
        $cCd = strtoupper(is_object($customer) ? ($customer->customer_cd ?? '') : '');

        // 1. Alfamidi (PT Midi Utama Indonesia Tbk)
        if ($cId == 12 || str_contains($cNm, 'MIDI') || str_contains($cCd, 'MIDI')) {
            if ($this->harga_jual_alfamidi && (float)$this->harga_jual_alfamidi > 0) {
                return (float) $this->harga_jual_alfamidi;
            }
        }

        // 2. Indomaret & Alfamart
        if (in_array($cKlas, ['IDM', 'MIDI_ALFA', 'IDM_ALFA']) || 
            str_contains($cNm, 'INDOMARET') || str_contains($cNm, 'ALFARIA') || str_contains($cNm, 'ALFAMART') ||
            str_contains($cCd, 'IDM') || str_contains($cCd, 'ALFA')) {
            if ($this->harga_jual_idm_alfa && (float)$this->harga_jual_idm_alfa > 0) {
                return (float) $this->harga_jual_idm_alfa;
            }
        }

        // 3. Indofood (IFM)
        if ($cKlas === 'IFM' || str_contains($cNm, 'INDOFOOD')) {
            if ($cId == 4 || str_contains($cNm, 'CIKOKOL') || str_contains($cNm, 'CIKUPA') || str_contains($cCd, 'CKL')) {
                if ($this->harga_jual_ifm_ckl && (float)$this->harga_jual_ifm_ckl > 0) {
                    return (float) $this->harga_jual_ifm_ckl;
                }
            }
            if ($this->harga_jual_ifm_smg && (float)$this->harga_jual_ifm_smg > 0) {
                return (float) $this->harga_jual_ifm_smg;
            }
        }

        // Fallback default
        return (float) ($this->harga_jual ?: $this->harga_beli_standar);
    }

    /**
     * Dapatkan HPP per karton terakhir dari batch produksi packaging resmi.
     */
    public function getLatestHppAttribute(): float
    {
        $latest = \App\Models\Produksi\DatPackagingHdr::where('barang_jadi_id', $this->barang_id)
            ->where('status_cd', 'POSTED')
            ->where('deleted_st', false)
            ->where('hpp_per_karton', '>', 0)
            ->orderBy('pack_tgl', 'desc')
            ->orderBy('pack_id', 'desc')
            ->first();

        if ($latest && (float)$latest->hpp_per_karton > 0) {
            return (float) $latest->hpp_per_karton;
        }

        return (float) ($this->harga_beli_standar ?? 0);
    }

    /**
     * Scope barang khusus Bahan Baku & Bahan Penolong (bukan barang jadi FG atau setengah jadi WIP)
     */
    public function scopeBahanBaku($query)
    {
        return $query->whereHas('jenisBarang', function ($q) {
            $q->whereIn('jenis_barang_cd', ['RAW', 'SUPP', 'PACK', 'BUMBU', 'BB', 'BP'])
              ->whereNotIn('jenis_barang_cd', ['WIP', 'FG']);
        });
    }

    /**
     * Scope barang input untuk bahan produksi (Bahan Baku, Bahan Penolong, Kemasan; mengecualikan Produk Jadi FG dan Hasil Setengah Jadi WIP).
     */
    public function scopeBahanProduksi($query)
    {
        return $query->whereDoesntHave('jenisBarang', function ($q) {
            $q->whereIn('jenis_barang_cd', ['FG', 'WIP']);
        });
    }

    /**
     * Scope khusus Produk Jadi (Finished Goods / FG) untuk penjualan eceran / langsung.
     */
    public function scopeFinishedGoods($query)
    {
        return $query->whereHas('jenisBarang', function ($q) {
            $q->where('jenis_barang_cd', 'FG');
        });
    }

    /**
     * Scope barang hasil produksi pabrik yang dijual ke customer:
     * - Barang Jadi (FG): untuk pasar eceran/distributor (misal: Ping-Ping, Maksi, KS Jumbo)
     * - Barang Setengah Jadi (WIP): untuk pasokan industri B2B (misal: PT Indofood CBP Sukses Makmur Tbk)
     */
    public function scopeHasilProduksi($query)
    {
        return $query->whereHas('jenisBarang', function ($q) {
            $q->whereIn('jenis_barang_cd', ['FG', 'WIP']);
        });
    }

    /**
     * Scope & Helper Grade Kualitas Produk (Poin 24):
     * KW1 = Kualitas Utama (Ekspor, Indofood, Grade A)
     * KW2 = Kualitas Kedua (Sortir, Rework, Curah Lokal, Grade B)
     */
    public function scopeKw1($query)
    {
        return $query->where(function ($q) {
            $q->where('grade_cd', 'KW1')->orWhereNull('grade_cd');
        });
    }

    public function scopeKw2($query)
    {
        return $query->where('grade_cd', 'KW2');
    }

    public function isKw2(): bool
    {
        return strtoupper($this->grade_cd ?? '') === 'KW2';
    }

    public function isKw1(): bool
    {
        return !$this->isKw2();
    }

    /**
     * Alias scope untuk barang yang dapat dijual di PO Penjualan.
     */
    public function scopeProdukJadi($query)
    {
        return $query->whereHas('jenisBarang', function ($q) {
            $q->whereIn('jenis_barang_cd', ['FG', 'WIP']);
        });
    }

    /**
     * Relasi ke Jenis Barang
     */
    public function jenisBarang(): BelongsTo
    {
        return $this->belongsTo(MstJenisBarang::class, 'jenis_barang_id', 'jenis_barang_id');
    }

    /**
     * Relasi ke Satuan Dasar (misal: KG, PCS)
     */
    public function satuanDasar(): BelongsTo
    {
        return $this->belongsTo(MstSatuan::class, 'satuan_dasar_id', 'satuan_id');
    }

    /**
     * Alias relasi ke Satuan Dasar (memastikan kompatibilitas modul gudang/produksi)
     */
    public function satuan(): BelongsTo
    {
        return $this->satuanDasar();
    }

    /**
     * Relasi ke Satuan Besar (misal: SAK, DUS, BAL)
     */
    public function satuanBesar(): BelongsTo
    {
        return $this->belongsTo(MstSatuan::class, 'satuan_besar_id', 'satuan_id');
    }

    /**
     * Relasi ke Batch Stok Gudang
     */
    public function stokBatches(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(\App\Models\Gudang\DatStokBatch::class, 'barang_id', 'barang_id');
    }

    /**
     * Cek apakah barang ini termasuk Finish Good (FG) berdasarkan jenis_barang.
     */
    public function isFinishGood(): bool
    {
        return $this->jenisBarang?->jenis_barang_cd === 'FG';
    }

    /**
     * Cek apakah barang ini termasuk Setengah Jadi (WIP) berdasarkan jenis_barang.
     */
    public function isWip(): bool
    {
        return $this->jenisBarang?->jenis_barang_cd === 'WIP';
    }

    /**
     * Cek apakah barang ini merupakan hasil produksi (FG atau WIP).
     */
    public function isHasilProduksi(): bool
    {
        return in_array($this->jenisBarang?->jenis_barang_cd, ['FG', 'WIP']);
    }

    /**
     * Cek apakah komoditas ini memiliki sistem penentuan Grade mutu (Grade A, B, Reject).
     * Sesuai SOP Mutu PT Mirasa, hanya Bahan Baku Singkong dan Kemasan Karton Box yang ber-grade.
     * Bahan lainnya (Minyak, Plastik, Bumbu, dll.) berstatus NON-GRADE.
     */
    public function hasGrade(): bool
    {
        return static::checkHasGrade($this->barang_nm, $this->barang_cd);
    }

    /**
     * Helper statis untuk mengecek apakah nama / kode barang ber-grade.
     */
    public static function checkHasGrade(?string $barangNm, ?string $barangCd): bool
    {
        $nm = strtoupper(trim((string) $barangNm));
        $cd = strtoupper(trim((string) $barangCd));

        return str_contains($nm, 'SINGKONG')
            || str_starts_with($cd, 'BB-SK')
            || str_contains($nm, 'KARTON')
            || str_contains($nm, 'DUS')
            || str_contains($nm, 'BOX')
            || str_starts_with($cd, 'BP-KT')
            || str_starts_with($cd, 'BP-BX');
    }

    /**
     * Mendapatkan kode grade bawaan untuk komoditas ('A' untuk ber-grade, 'NON-GRADE' untuk lainnya).
     */
    public function getDefaultGrade(): string
    {
        return $this->hasGrade() ? 'A' : 'NON-GRADE';
    }
}




