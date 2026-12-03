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

    protected $fillable = [
        'customer_cd',
        'customer_nm',
        'klasifikasi',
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
