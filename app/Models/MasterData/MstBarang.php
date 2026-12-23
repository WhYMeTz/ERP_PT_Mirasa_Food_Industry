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
        'is_graded',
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
        return in_array($cd, ['KIF00G-BKS', 'KIF00G-PUT', 'KIF00G-BMG'], true)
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
        'is_graded'           => 'boolean',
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
     * Resolusi harga jual barang berdasarkan kolom harga_tier_cd di mst_customer (Single Source of Truth).
     */
    public function getHargaForCustomer($customer = null): float
    {
        if (!$customer) {
            return (float) ($this->harga_jual ?: $this->harga_beli_standar);
        }

        $customerObj = $customer instanceof MstCustomer
            ? $customer
            : (is_numeric($customer) ? MstCustomer::find((int) $customer) : null);

        $tier = ($customerObj instanceof MstCustomer)
            ? $customerObj->resolveHargaTier()
            : MstCustomer::TIER_UMUM;

        $tierColumn = match ($tier) {
            MstCustomer::TIER_ALFAMIDI => 'harga_jual_alfamidi',
            MstCustomer::TIER_IDM_ALFA => 'harga_jual_idm_alfa',
            MstCustomer::TIER_IFM_CKL  => 'harga_jual_ifm_ckl',
            MstCustomer::TIER_IFM_SMG  => 'harga_jual_ifm_smg',
            default                    => 'harga_jual',
        };

        $tierPrice = (float) ($this->{$tierColumn} ?? 0);
        if ($tierPrice > 0) {
            return $tierPrice;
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
     * Cek apakah komoditas ini memiliki sistem penentuan Grade mutu.
     * Sumber kebenaran berasal dari kolom database mst_barang.is_graded,
     * status WIP, atau grade_cd eksplisit (bukan tebak nama barang).
     */
    public function hasGrade(): bool
    {
        if ((bool) ($this->is_graded ?? false)) {
            return true;
        }

        if ($this->isWip()) {
            return true;
        }

        return !empty(trim((string) $this->grade_cd));
    }

    /**
     * @deprecated Gunakan kolom database mst_barang.is_graded / $barang->hasGrade().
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
     * Mendapatkan kode grade bawaan untuk komoditas berdasarkan master/jenis barang.
     */
    public function getDefaultGrade(): string
    {
        $explicit = strtoupper(trim((string) $this->grade_cd));
        if ($explicit !== '') {
            return $explicit;
        }

        if ($this->isWip()) {
            return 'RILIS';
        }

        return $this->hasGrade() ? 'A' : 'NON-GRADE';
    }

    /**
     * Single Source of Truth pemetaan nilai grade_cd dari database ke badge UI.
     * Tidak pernah menimpa nilai grade valid dari database menjadi Non-Grade.
     *
     * @return array{code: string, label: string, tone: string}
     */
    public static function resolveGradeBadge(?string $gradeCd): array
    {
        $upper = strtoupper(trim((string) $gradeCd));

        if ($upper === '' || in_array($upper, ['NON-GRADE', 'NON_GRADE', 'NON GRADE'], true)) {
            return ['code' => 'NON-GRADE', 'label' => 'Non-Grade', 'tone' => 'none'];
        }

        return match ($upper) {
            'RILIS', 'KW1', 'KW 1' => ['code' => 'RILIS', 'label' => 'Rilis', 'tone' => 'a'],
            'KW2', 'KW 2'          => ['code' => 'KW2', 'label' => 'KW 2', 'tone' => 'b'],
            'HOLD'               => ['code' => 'HOLD', 'label' => 'Hold QC', 'tone' => 'b'],
            'AFKIR', 'REJECT', 'R' => ['code' => $upper, 'label' => 'Afkir', 'tone' => 'reject'],
            'RETUR'              => ['code' => 'RETUR', 'label' => 'Retur', 'tone' => 'b'],
            'A'                  => ['code' => 'A', 'label' => 'Grade A', 'tone' => 'a'],
            'B'                  => ['code' => 'B', 'label' => 'Grade B', 'tone' => 'b'],
            default              => ['code' => $upper, 'label' => $upper, 'tone' => 'a'],
        };
    }
}




