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

    public const FAKTUR_LAYOUT_AUTO = 'AUTO';
    public const FAKTUR_LAYOUT_IFM = 'IFM';
    public const FAKTUR_LAYOUT_MODERN = 'MODERN_TRADE';
    public const FAKTUR_LAYOUT_SALES = 'SALES';
    public const FAKTUR_LAYOUT_UMUM = 'UMUM';
    /** @deprecated Gunakan FAKTUR_LAYOUT_UMUM (status PPN/Non-PPN mengikuti PO). */
    public const FAKTUR_LAYOUT_PPN = 'PPN_UMUM';
    /** @deprecated Gunakan FAKTUR_LAYOUT_UMUM (status PPN/Non-PPN mengikuti PO). */
    public const FAKTUR_LAYOUT_NON_PPN = 'NON_PPN';

    public const SJ_LAYOUT_AUTO = 'AUTO';
    public const SJ_LAYOUT_IFM = 'IFM';
    public const SJ_LAYOUT_ALFA = 'ALFA';
    public const SJ_LAYOUT_IDM = 'IDM';
    public const SJ_LAYOUT_SALES = 'SALES';
    public const SJ_LAYOUT_UMUM = 'UMUM';
    /** @deprecated Gunakan SJ_LAYOUT_UMUM / SJ_LAYOUT_SALES (pajak mengikuti PO). */
    public const SJ_LAYOUT_PPN = 'PPN_UMUM';
    /** @deprecated Gunakan SJ_LAYOUT_UMUM / SJ_LAYOUT_SALES (pajak mengikuti PO). */
    public const SJ_LAYOUT_NON_PPN = 'NON_PPN';
    /** @deprecated Gunakan SJ_LAYOUT_SALES (pajak mengikuti PO). */
    public const SJ_LAYOUT_SALES_NON_PPN = 'SALES_NON_PPN';

    public const FAKTUR_FORMAT_MFI = 'MFI';
    public const FAKTUR_FORMAT_MFI_CKL = 'MFI_CKL';
    public const FAKTUR_FORMAT_MODERN = 'MODERN_TRADE';
    public const FAKTUR_FORMAT_PM = 'PM';
    /** @deprecated Gunakan FAKTUR_FORMAT_PM (PM.A / PM.B otomatis mengikuti status pajak PO). */
    public const FAKTUR_FORMAT_PM_A = 'PM_A';
    /** @deprecated Gunakan FAKTUR_FORMAT_PM (PM.A / PM.B otomatis mengikuti status pajak PO). */
    public const FAKTUR_FORMAT_PM_B = 'PM_B';

    protected $fillable = [
        'customer_cd',
        'customer_nm',
        'klasifikasi',
        'harga_tier_cd',
        'wilayah',
        'kode_pelanggan',
        'top_txt',
        'default_ppn',
        'faktur_layout_cd',
        'surat_jalan_layout_cd',
        'faktur_series_cd',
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
     * Daftar opsi resmi Kategori (Klasifikasi) Customer (Single Source of Truth).
     *
     * @return array<string, string>
     */
    public static function getKlasifikasiOptions(): array
    {
        return [
            self::KLASIFIKASI_IFM        => 'IFM (Indofood)',
            self::KLASIFIKASI_MIDI_ALFA  => 'Midi / Alfa',
            self::KLASIFIKASI_IDM        => 'IDM',
            self::KLASIFIKASI_SALES      => 'Sales',
            self::KLASIFIKASI_TOKO_MITRA => 'Toko / Mitra',
            self::KLASIFIKASI_UMUM       => 'Umum',
        ];
    }

    /**
     * Label tampilan kategori customer yang bersih dari SSOT.
     */
    public function getKlasifikasiLabel(): string
    {
        $code = strtoupper(trim((string) ($this->klasifikasi ?? '')));
        if ($code === self::KLASIFIKASI_IDM_ALFA) {
            return self::getKlasifikasiOptions()[self::KLASIFIKASI_MIDI_ALFA];
        }
        return self::getKlasifikasiOptions()[$code] ?? 'Manual';
    }

    /**
     * Daftar opsi resmi Layout Faktur PDF (Single Source of Truth).
     *
     * @return array<string, string>
     */
    public static function getFakturLayoutOptions(bool $includeAuto = false): array
    {
        $options = [
            self::FAKTUR_LAYOUT_IFM    => 'Faktur IFM (Indofood)',
            self::FAKTUR_LAYOUT_MODERN => 'Faktur Modern Trade (Alfa / Midi / IDM)',
            self::FAKTUR_LAYOUT_SALES  => 'Faktur Sales (PPN / Non-PPN)',
            self::FAKTUR_LAYOUT_UMUM   => 'Faktur Umum (PM.A / PM.B)',
        ];

        if ($includeAuto) {
            return [self::FAKTUR_LAYOUT_AUTO => 'Otomatis (Ikut Kategori & Pajak)'] + $options;
        }

        return $options;
    }

    /**
     * Label ringkas Layout Faktur untuk tabel Master Customer.
     *
     * @return array<string, string>
     */
    public static function getFakturLayoutShortLabels(): array
    {
        return [
            self::FAKTUR_LAYOUT_IFM    => 'Faktur IFM',
            self::FAKTUR_LAYOUT_MODERN => 'Faktur Modern Trade',
            self::FAKTUR_LAYOUT_SALES  => 'Faktur Sales',
            self::FAKTUR_LAYOUT_UMUM   => 'Faktur Umum (PM.A / PM.B)',
        ];
    }

    /**
     * Apakah layout faktur customer mendukung pratinjau ganda PPN (PM.A) & Non-PPN (PM.B)?
     */
    public function supportsDualTaxPreview(): bool
    {
        return in_array($this->resolveEffectiveFakturLayoutCd(), [
            self::FAKTUR_LAYOUT_UMUM,
            self::FAKTUR_LAYOUT_SALES,
        ], true);
    }

    /**
     * Menentukan kode layout faktur efektif yang berlaku pada customer ini.
     * Nilai lama PPN_UMUM / NON_PPN dinormalisasi ke UMUM (pajak mengikuti PO).
     */
    public function resolveEffectiveFakturLayoutCd(?bool $isPpnOverride = null): string
    {
        $explicit = strtoupper(trim((string) ($this->faktur_layout_cd ?? '')));
        if (in_array($explicit, [self::FAKTUR_LAYOUT_PPN, self::FAKTUR_LAYOUT_NON_PPN], true)) {
            return self::FAKTUR_LAYOUT_UMUM;
        }
        if ($explicit !== '' && $explicit !== self::FAKTUR_LAYOUT_AUTO && array_key_exists($explicit, self::getFakturLayoutOptions())) {
            return $explicit;
        }

        $klasifikasi = strtoupper(trim((string) ($this->klasifikasi ?? self::KLASIFIKASI_MANUAL)));

        if ($klasifikasi === self::KLASIFIKASI_SALES) {
            return self::FAKTUR_LAYOUT_SALES;
        }
        if ($klasifikasi === self::KLASIFIKASI_IFM) {
            return self::FAKTUR_LAYOUT_IFM;
        }
        if (in_array($klasifikasi, [self::KLASIFIKASI_MIDI_ALFA, self::KLASIFIKASI_IDM_ALFA, self::KLASIFIKASI_IDM], true)) {
            return self::FAKTUR_LAYOUT_MODERN;
        }

        return self::FAKTUR_LAYOUT_UMUM;
    }

    /**
     * Apakah customer ini menggunakan override layout faktur manual (bukan otomatis)?
     */
    public function hasCustomFakturLayout(): bool
    {
        $explicit = strtoupper(trim((string) ($this->faktur_layout_cd ?? '')));
        if (in_array($explicit, [self::FAKTUR_LAYOUT_PPN, self::FAKTUR_LAYOUT_NON_PPN], true)) {
            return true;
        }
        return $explicit !== '' && $explicit !== self::FAKTUR_LAYOUT_AUTO && array_key_exists($explicit, self::getFakturLayoutOptions());
    }

    /**
     * Label tampilan layout faktur efektif untuk UI Master Customer.
     */
    public function getEffectiveFakturLayoutLabel(): string
    {
        $cd = $this->resolveEffectiveFakturLayoutCd();
        return self::getFakturLayoutShortLabels()[$cd] ?? 'Faktur Umum (PM.A / PM.B)';
    }

    /**
     * Pemetaan terpusat layout PDF Faktur Penjualan berdasarkan override faktur_layout_cd / klasifikasi customer + status PPN.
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

        // Normalisasi layout eksplisit (nilai lama PPN_UMUM / NON_PPN diperlakukan sebagai UMUM agar ikut pajak PO)
        $explicitLayout = strtoupper(trim((string) ($customer?->faktur_layout_cd ?? '')));
        if (in_array($explicitLayout, [self::FAKTUR_LAYOUT_PPN, self::FAKTUR_LAYOUT_NON_PPN], true)) {
            $explicitLayout = self::FAKTUR_LAYOUT_UMUM;
        }

        if ($explicitLayout !== '' && $explicitLayout !== self::FAKTUR_LAYOUT_AUTO) {
            return match ($explicitLayout) {
                self::FAKTUR_LAYOUT_SALES => [
                    'view'        => 'penjualan.so.pdf_faktur_ppn_sales',
                    'paper'       => [0, 0, 684, 396],
                    'orientation' => null,
                    'prefix'      => $isPpn ? 'FAKTUR_PPN-' : 'FAKTUR_NON_PPN-',
                    'is_ppn'      => $isPpn,
                ],
                self::FAKTUR_LAYOUT_MODERN => [
                    'view'        => 'penjualan.so.pdf_faktur_ppn_modern',
                    'paper'       => [0, 0, 684, 396],
                    'orientation' => null,
                    'prefix'      => 'FAKTUR_PPN-',
                    'is_ppn'      => true,
                ],
                self::FAKTUR_LAYOUT_IFM => [
                    'view'        => 'penjualan.so.pdf_faktur_ppn_ifm',
                    'paper'       => [0, 0, 522, 756],
                    'orientation' => null,
                    'prefix'      => 'FAKTUR_PPN-',
                    'is_ppn'      => true,
                ],
                self::FAKTUR_LAYOUT_UMUM => $isPpn
                    ? [
                        'view'        => 'penjualan.so.pdf_faktur_ppn',
                        'paper'       => [0, 0, 684, 396],
                        'orientation' => null,
                        'prefix'      => 'FAKTUR_PPN-',
                        'is_ppn'      => true,
                    ]
                    : [
                        'view'        => 'penjualan.so.pdf_faktur_non_ppn',
                        'paper'       => [0, 0, 684, 396],
                        'orientation' => null,
                        'prefix'      => 'FAKTUR_NON_PPN-',
                        'is_ppn'      => false,
                    ],
                default => [
                    'view'        => 'penjualan.so.pdf_faktur_non_ppn',
                    'paper'       => [0, 0, 684, 396],
                    'orientation' => null,
                    'prefix'      => 'FAKTUR_NON_PPN-',
                    'is_ppn'      => false,
                ],
            };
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
            'paper'       => [0, 0, 684, 396],
            'orientation' => null,
            'prefix'      => 'FAKTUR_NON_PPN-',
            'is_ppn'      => false,
        ];
    }

    /**
     * Daftar opsi resmi Format Nomor Faktur (Single Source of Truth).
     * Disimpan eksplisit pada kolom mst_customer.faktur_series_cd.
     *
     * @return array<string, string>
     */
    public static function getFakturFormatOptions(): array
    {
        return [
            self::FAKTUR_FORMAT_MFI     => 'Faktur Pabrik Standar (01/MFI/MM/YY)',
            self::FAKTUR_FORMAT_MFI_CKL => 'Faktur Pabrik Cikokol (01/MFI-CKL/MM/YY)',
            self::FAKTUR_FORMAT_MODERN  => 'Faktur Modern Trade (MFIYYMM01)',
            self::FAKTUR_FORMAT_PM      => 'Faktur Manual (PM.A jika PPN / PM.B jika Non-PPN)',
        ];
    }

    /**
     * Menentukan kode Format Nomor Faktur efektif customer (SSOT).
     * Nilai lama PM_A / PM_B dinormalisasi ke PM agar otomatis mengikuti pajak PO.
     */
    public function resolveEffectiveFakturFormatCd(): string
    {
        $raw = strtoupper(trim((string) ($this->faktur_series_cd ?? '')));
        if ($raw === 'CKL') {
            return self::FAKTUR_FORMAT_MFI_CKL;
        }
        if (in_array($raw, [self::FAKTUR_FORMAT_PM_A, self::FAKTUR_FORMAT_PM_B], true)) {
            return self::FAKTUR_FORMAT_PM;
        }
        if ($raw !== '' && array_key_exists($raw, self::getFakturFormatOptions())) {
            return $raw;
        }

        $klasifikasi = strtoupper(trim((string) ($this->klasifikasi ?? self::KLASIFIKASI_MANUAL)));

        if ($klasifikasi === self::KLASIFIKASI_IFM) {
            return self::FAKTUR_FORMAT_MFI;
        }
        if (in_array($klasifikasi, [self::KLASIFIKASI_MIDI_ALFA, self::KLASIFIKASI_IDM_ALFA, self::KLASIFIKASI_IDM], true)) {
            return self::FAKTUR_FORMAT_MODERN;
        }

        return self::FAKTUR_FORMAT_PM;
    }

    /**
     * Daftar opsi resmi Layout Surat Jalan PDF (Single Source of Truth).
     *
     * @return array<string, string>
     */
    public static function getSuratJalanLayoutOptions(bool $includeAuto = false): array
    {
        $options = [
            self::SJ_LAYOUT_IFM   => 'Surat Jalan IFM (Indofood)',
            self::SJ_LAYOUT_ALFA  => 'Surat Jalan Alfa / Alfamidi',
            self::SJ_LAYOUT_IDM   => 'Surat Jalan IDM (Indomaret)',
            self::SJ_LAYOUT_SALES => 'Surat Jalan Sales (PM.A / PM.B)',
            self::SJ_LAYOUT_UMUM  => 'Surat Jalan Umum (PM.A / PM.B)',
        ];

        if ($includeAuto) {
            return [self::SJ_LAYOUT_AUTO => 'Otomatis (Ikut Kategori & Pajak)'] + $options;
        }

        return $options;
    }

    /**
     * Label ringkas Layout Surat Jalan untuk tabel Master Customer.
     *
     * @return array<string, string>
     */
    public static function getSuratJalanLayoutShortLabels(): array
    {
        return [
            self::SJ_LAYOUT_IFM   => 'SJ IFM',
            self::SJ_LAYOUT_ALFA  => 'SJ Alfa / Midi',
            self::SJ_LAYOUT_IDM   => 'SJ IDM',
            self::SJ_LAYOUT_SALES => 'SJ Sales (PM.A / PM.B)',
            self::SJ_LAYOUT_UMUM  => 'SJ Umum (PM.A / PM.B)',
        ];
    }

    /**
     * Apakah layout Surat Jalan customer mendukung pratinjau ganda PPN (PM.A) & Non-PPN (PM.B)?
     */
    public function supportsDualTaxSjPreview(): bool
    {
        return in_array($this->resolveEffectiveSuratJalanLayoutCd(), [
            self::SJ_LAYOUT_SALES,
            self::SJ_LAYOUT_UMUM,
        ], true);
    }

    /**
     * Menentukan kode layout Surat Jalan efektif yang berlaku pada customer ini.
     * Nilai lama PPN_UMUM / NON_PPN / SALES_NON_PPN dinormalisasi ke UMUM atau SALES.
     */
    public function resolveEffectiveSuratJalanLayoutCd(?bool $isPpnOverride = null): string
    {
        $explicit = strtoupper(trim((string) ($this->surat_jalan_layout_cd ?? '')));
        $klasifikasi = strtoupper(trim((string) ($this->klasifikasi ?? self::KLASIFIKASI_MANUAL)));

        if ($explicit === self::SJ_LAYOUT_SALES_NON_PPN) {
            return self::SJ_LAYOUT_SALES;
        }
        if (in_array($explicit, [self::SJ_LAYOUT_PPN, self::SJ_LAYOUT_NON_PPN], true)) {
            return $klasifikasi === self::KLASIFIKASI_SALES ? self::SJ_LAYOUT_SALES : self::SJ_LAYOUT_UMUM;
        }
        if ($explicit !== '' && $explicit !== self::SJ_LAYOUT_AUTO && array_key_exists($explicit, self::getSuratJalanLayoutOptions())) {
            return $explicit;
        }

        if ($klasifikasi === self::KLASIFIKASI_IFM) {
            return self::SJ_LAYOUT_IFM;
        }
        if (in_array($klasifikasi, [self::KLASIFIKASI_MIDI_ALFA, self::KLASIFIKASI_IDM_ALFA], true)) {
            return self::SJ_LAYOUT_ALFA;
        }
        if ($klasifikasi === self::KLASIFIKASI_IDM) {
            return self::SJ_LAYOUT_IDM;
        }
        if ($klasifikasi === self::KLASIFIKASI_SALES) {
            return self::SJ_LAYOUT_SALES;
        }

        return self::SJ_LAYOUT_UMUM;
    }

    public function hasCustomSuratJalanLayout(): bool
    {
        $explicit = strtoupper(trim((string) ($this->surat_jalan_layout_cd ?? '')));
        if (in_array($explicit, [self::SJ_LAYOUT_PPN, self::SJ_LAYOUT_NON_PPN, self::SJ_LAYOUT_SALES_NON_PPN], true)) {
            return true;
        }
        return $explicit !== '' && $explicit !== self::SJ_LAYOUT_AUTO && array_key_exists($explicit, self::getSuratJalanLayoutOptions());
    }

    public function getEffectiveSuratJalanLayoutLabel(): string
    {
        $cd = $this->resolveEffectiveSuratJalanLayoutCd();
        return self::getSuratJalanLayoutShortLabels()[$cd] ?? 'SJ Umum (PM.A / PM.B)';
    }

    /**
     * Pemetaan terpusat layout PDF Surat Jalan berdasarkan override surat_jalan_layout_cd / klasifikasi customer + status PPN.
     *
     * @return array{view: string, paper: string|array<int, int>, orientation: string|null, prefix: string, is_ppn: bool}
     */
    public static function resolveSuratJalanLayoutFor(?self $customer, bool $isPpn, ?string $tipeOverride = null): array
    {
        $override = strtolower(trim((string) ($tipeOverride ?? '')));
        if ($override === 'ppn') {
            $isPpn = true;
        } elseif ($override === 'non_ppn') {
            $isPpn = false;
        }

        $klasifikasi = strtoupper(trim((string) ($customer?->klasifikasi ?? self::KLASIFIKASI_MANUAL)));
        $explicitSj = strtoupper(trim((string) ($customer?->surat_jalan_layout_cd ?? '')));

        if ($explicitSj === self::SJ_LAYOUT_SALES_NON_PPN) {
            $explicitSj = self::SJ_LAYOUT_SALES;
        } elseif (in_array($explicitSj, [self::SJ_LAYOUT_PPN, self::SJ_LAYOUT_NON_PPN], true)) {
            $explicitSj = $klasifikasi === self::KLASIFIKASI_SALES ? self::SJ_LAYOUT_SALES : self::SJ_LAYOUT_UMUM;
        }

        if ($explicitSj !== '' && $explicitSj !== self::SJ_LAYOUT_AUTO) {
            return match ($explicitSj) {
                self::SJ_LAYOUT_IFM => [
                    'view'        => 'penjualan.so.pdf_surat_jalan_ifm',
                    'paper'       => 'a4',
                    'orientation' => 'portrait',
                    'prefix'      => 'SURAT_JALAN_IFM-',
                    'is_ppn'      => false,
                ],
                self::SJ_LAYOUT_ALFA => [
                    'view'        => 'penjualan.so.pdf_surat_jalan_alfa',
                    'paper'       => 'a4',
                    'orientation' => 'portrait',
                    'prefix'      => 'SURAT_JALAN_ALFA-',
                    'is_ppn'      => false,
                ],
                self::SJ_LAYOUT_IDM => [
                    'view'        => 'penjualan.so.pdf_surat_jalan_idm',
                    'paper'       => 'a4',
                    'orientation' => 'portrait',
                    'prefix'      => 'SURAT_JALAN_IDM-',
                    'is_ppn'      => false,
                ],
                self::SJ_LAYOUT_SALES => $isPpn
                    ? [
                        'view'        => 'penjualan.so.pdf_surat_jalan_sales_ppn',
                        'paper'       => [0, 0, 684, 396],
                        'orientation' => null,
                        'prefix'      => 'SURAT_JALAN_SALES_PM_A-',
                        'is_ppn'      => true,
                    ]
                    : [
                        'view'        => 'penjualan.so.pdf_surat_jalan_sales',
                        'paper'       => [0, 0, 684, 396],
                        'orientation' => null,
                        'prefix'      => 'SURAT_JALAN_SALES_PM_B-',
                        'is_ppn'      => false,
                    ],
                self::SJ_LAYOUT_UMUM => $isPpn
                    ? [
                        'view'        => 'penjualan.so.pdf_surat_jalan_ppn',
                        'paper'       => 'a4',
                        'orientation' => 'portrait',
                        'prefix'      => 'SURAT_JALAN_PPN-',
                        'is_ppn'      => true,
                    ]
                    : [
                        'view'        => 'penjualan.so.pdf_surat_jalan_non_ppn',
                        'paper'       => 'a4',
                        'orientation' => 'portrait',
                        'prefix'      => 'SURAT_JALAN_NON_PPN-',
                        'is_ppn'      => false,
                    ],
                default => [
                    'view'        => $isPpn ? 'penjualan.so.pdf_surat_jalan_ppn' : 'penjualan.so.pdf_surat_jalan_non_ppn',
                    'paper'       => 'a4',
                    'orientation' => 'portrait',
                    'prefix'      => $isPpn ? 'SURAT_JALAN_PPN-' : 'SURAT_JALAN_NON_PPN-',
                    'is_ppn'      => $isPpn,
                ],
            };
        }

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
