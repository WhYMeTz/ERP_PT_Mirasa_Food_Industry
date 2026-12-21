<?php

namespace App\Models\MasterData;

use App\Traits\AuditableTrait;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MstCustomer extends Model
{
    use HasFactory, AuditableTrait;

    protected $table = 'mst_customer';
    protected $primaryKey = 'customer_id';

    public const KLASIFIKASI_IFM = 'IFM';
    public const KLASIFIKASI_MANUAL = 'MANUAL';
    public const KLASIFIKASI_TOKO_MITRA = 'TOKO_MITRA';
    public const KLASIFIKASI_SALES = 'SALES';
    public const KLASIFIKASI_UMUM = 'UMUM';
    public const KLASIFIKASI_MIDI_ALFA = 'MIDI_ALFA';
    public const KLASIFIKASI_IDM = 'IDM';
    public const KLASIFIKASI_IDM_ALFA = 'IDM_ALFA';

    public const TIER_UMUM = 'UMUM';
    public const TIER_IDM_ALFA = 'IDM_ALFA';
    public const TIER_ALFAMIDI = 'ALFAMIDI';
    public const TIER_IFM_SMG = 'IFM_SMG';
    public const TIER_IFM_CKL = 'IFM_CKL';

    protected $fillable = [
        'customer_cd',
        'customer_nm',
        'klasifikasi',
        'harga_tier_cd',
        'wilayah',
        'kode_pelanggan',
        'top_txt',
        'default_ppn',
        'kontak_no',
        'fax_no',
        'alamat_txt',
        'created_by',
        'updated_by',
        'deleted_by',
        'deleted_st',
        'active_st',
    ];

    protected $casts = [
        'deleted_st' => 'boolean',
        'active_st' => 'boolean',
    ];

    public function isIfm(): bool
    {
        return $this->klasifikasi === self::KLASIFIKASI_IFM;
    }

    public function isManual(): bool
    {
        return in_array($this->klasifikasi, [self::KLASIFIKASI_MANUAL, self::KLASIFIKASI_TOKO_MITRA, self::KLASIFIKASI_UMUM]);
    }

    public function isTokoMitra(): bool
    {
        return $this->klasifikasi === self::KLASIFIKASI_TOKO_MITRA;
    }

    public function isUmum(): bool
    {
        return $this->klasifikasi === self::KLASIFIKASI_UMUM;
    }

    public function isSales(): bool
    {
        return $this->klasifikasi === self::KLASIFIKASI_SALES;
    }

    public function isModernTrade(): bool
    {
        return in_array($this->klasifikasi, [self::KLASIFIKASI_IDM, self::KLASIFIKASI_MIDI_ALFA, self::KLASIFIKASI_IDM_ALFA]);
    }

    public function isIdm(): bool
    {
        return $this->klasifikasi === self::KLASIFIKASI_IDM;
    }

    public function isMidiAlfa(): bool
    {
        return in_array($this->klasifikasi, [self::KLASIFIKASI_MIDI_ALFA, self::KLASIFIKASI_IDM_ALFA]);
    }

    /**
     * Daftar opsi resmi Tier Harga Jual yang tersimpan di mst_customer.harga_tier_cd.
     *
     * @return array<string, string>
     */
    public static function getTierHargaOptions(): array
    {
        return [
            self::TIER_UMUM     => 'Umum / Agen',
            self::TIER_IDM_ALFA => 'Indomaret / Alfamart',
            self::TIER_ALFAMIDI => 'Alfamidi',
            self::TIER_IFM_SMG  => 'IFM Semarang',
            self::TIER_IFM_CKL  => 'IFM Cikokol',
        ];
    }

    /**
     * Single Source of Truth resolusi Tier Harga Jual berdasarkan kolom database harga_tier_cd.
     */
    public function resolveHargaTier(): string
    {
        $tier = strtoupper(trim((string) ($this->harga_tier_cd ?? '')));
        return array_key_exists($tier, self::getTierHargaOptions()) ? $tier : self::TIER_UMUM;
    }

    /**
     * Pemetaan terpusat layout PDF Faktur Penjualan berdasarkan kategori (klasifikasi) customer + status PPN.
     *
     * @return array{view: string, paper: string|array<int, int>, orientation: string|null, prefix: string, is_ppn: bool}
     */
    public static function resolveFakturLayoutFor(?self $customer, bool $isPpn, ?string $tipeOverride = null): array
    {
        $override = strtolower(trim((string) ($tipeOverride ?? '')));
        if ($override === 'ppn') {
            $isPpn = true;
        } elseif ($override === 'non_ppn') {
            $isPpn = false;
        }

        $klasifikasi = strtoupper(trim((string) ($customer?->klasifikasi ?? self::KLASIFIKASI_MANUAL)));

        if ($klasifikasi === self::KLASIFIKASI_SALES) {
            return [
                'view'        => 'penjualan.so.pdf_faktur_ppn_sales',
                'paper'       => [0, 0, 684, 396],
                'orientation' => null,
                'prefix'      => $isPpn ? 'FAKTUR_PPN-' : 'FAKTUR_NON_PPN-',
                'is_ppn'      => $isPpn,
            ];
        }

        if ($isPpn) {
            if (in_array($klasifikasi, [self::KLASIFIKASI_MIDI_ALFA, self::KLASIFIKASI_IDM_ALFA, self::KLASIFIKASI_IDM], true)) {
                return [
                    'view'        => 'penjualan.so.pdf_faktur_ppn_modern',
                    'paper'       => [0, 0, 684, 396],
                    'orientation' => null,
                    'prefix'      => 'FAKTUR_PPN-',
                    'is_ppn'      => true,
                ];
            }

            if ($klasifikasi === self::KLASIFIKASI_IFM) {
                return [
                    'view'        => 'penjualan.so.pdf_faktur_ppn_ifm',
                    'paper'       => [0, 0, 522, 756],
                    'orientation' => null,
                    'prefix'      => 'FAKTUR_PPN-',
                    'is_ppn'      => true,
                ];
            }

            return [
                'view'        => 'penjualan.so.pdf_faktur_ppn',
                'paper'       => [0, 0, 684, 396],
                'orientation' => null,
                'prefix'      => 'FAKTUR_PPN-',
                'is_ppn'      => true,
            ];
        }

        return [
            'view'        => 'penjualan.so.pdf_faktur_non_ppn',
            'paper'       => 'a4',
            'orientation' => 'portrait',
            'prefix'      => 'FAKTUR_NON_PPN-',
            'is_ppn'      => false,
        ];
    }

    /**
     * Pemetaan terpusat layout PDF Surat Jalan berdasarkan kategori (klasifikasi) customer + status PPN.
     *
     * @return array{view: string, paper: string, orientation: string, prefix: string, is_ppn: bool}
     */
    public static function resolveSuratJalanLayoutFor(?self $customer, bool $isPpn, ?string $tipeOverride = null): array
    {
        $override = strtolower(trim((string) ($tipeOverride ?? '')));

        if ($override === 'ifm') {
            return [
                'view'        => 'penjualan.so.pdf_surat_jalan_ifm',
                'paper'       => 'a4',
                'orientation' => 'portrait',
                'prefix'      => 'SURAT_JALAN_IFM-',
                'is_ppn'      => false,
            ];
        }

        if (in_array($override, ['alfa', 'midi'], true)) {
            return [
                'view'        => 'penjualan.so.pdf_surat_jalan_alfa',
                'paper'       => 'a4',
                'orientation' => 'portrait',
                'prefix'      => $override === 'midi' ? 'SURAT_JALAN_MIDI-' : 'SURAT_JALAN_ALFA-',
                'is_ppn'      => false,
            ];
        }

        if ($override === 'idm') {
            return [
                'view'        => 'penjualan.so.pdf_surat_jalan_idm',
                'paper'       => 'a4',
                'orientation' => 'portrait',
                'prefix'      => 'SURAT_JALAN_IDM-',
                'is_ppn'      => false,
            ];
        }

        if ($override === 'ppn') {
            return [
                'view'        => 'penjualan.so.pdf_surat_jalan_ppn',
                'paper'       => 'a4',
                'orientation' => 'portrait',
                'prefix'      => 'SURAT_JALAN_PPN-',
                'is_ppn'      => true,
            ];
        }

        if ($override === 'non_ppn') {
            return [
                'view'        => 'penjualan.so.pdf_surat_jalan_non_ppn',
                'paper'       => 'a4',
                'orientation' => 'portrait',
                'prefix'      => 'SURAT_JALAN_NON_PPN-',
                'is_ppn'      => false,
            ];
        }

        $klasifikasi = strtoupper(trim((string) ($customer?->klasifikasi ?? self::KLASIFIKASI_MANUAL)));

        if ($klasifikasi === self::KLASIFIKASI_IFM) {
            return [
                'view'        => 'penjualan.so.pdf_surat_jalan_ifm',
                'paper'       => 'a4',
                'orientation' => 'portrait',
                'prefix'      => 'SURAT_JALAN_IFM-',
                'is_ppn'      => false,
            ];
        }

        if (in_array($klasifikasi, [self::KLASIFIKASI_MIDI_ALFA, self::KLASIFIKASI_IDM_ALFA], true)) {
            return [
                'view'        => 'penjualan.so.pdf_surat_jalan_alfa',
                'paper'       => 'a4',
                'orientation' => 'portrait',
                'prefix'      => 'SURAT_JALAN_ALFA-',
                'is_ppn'      => false,
            ];
        }

        if ($klasifikasi === self::KLASIFIKASI_IDM) {
            return [
                'view'        => 'penjualan.so.pdf_surat_jalan_idm',
                'paper'       => 'a4',
                'orientation' => 'portrait',
                'prefix'      => 'SURAT_JALAN_IDM-',
                'is_ppn'      => false,
            ];
        }

        return [
            'view'        => $isPpn ? 'penjualan.so.pdf_surat_jalan_ppn' : 'penjualan.so.pdf_surat_jalan_non_ppn',
            'paper'       => 'a4',
            'orientation' => 'portrait',
            'prefix'      => $isPpn ? 'SURAT_JALAN_PPN-' : 'SURAT_JALAN_NON_PPN-',
            'is_ppn'      => $isPpn,
        ];
    }

    public function fakturs(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(\App\Models\Penjualan\DatFakturHdr::class, 'customer_id', 'customer_id');
    }

    public function badDebtFakturs(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(\App\Models\Penjualan\DatFakturHdr::class, 'customer_id', 'customer_id')
            ->where('deleted_st', false)
            ->where('status_pembayaran', 'TAK_TERTAGIH');
    }

    public function hasBadDebt(): bool
    {
        return $this->badDebtFakturs()->exists();
    }
}
