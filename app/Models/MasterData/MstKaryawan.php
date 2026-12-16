<?php

namespace App\Models\MasterData;

use App\Models\User;
use App\Traits\AuditableTrait;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;

class MstKaryawan extends Model
{
    use HasFactory, AuditableTrait;

    protected $table = 'mst_karyawan';
    protected $primaryKey = 'karyawan_id';

    protected $fillable = [
        'nik',
        'id_absensi', // Tambahan baru
        'karyawan_nm',
        'kelompok',    // Tambahan baru
        'shift',       // Tambahan baru
        'status_kerja',// Tambahan baru
        'departemen_cd',
        'jabatan_nm',
        'tgl_masuk',   // Tambahan baru
        'telepon_no',
        'email',
        'bank_name',   // Tambahan baru
        'no_rekening', // Tambahan baru
        'npwp_nik',    // NPWP / NIK 16 digit (untuk BP21)
        'status_ptkp', // Status PTKP (TK/0, K/1, ...)
        'alamat_txt',  // Kolom alamat bawaan Anda
        'created_by',
        'updated_by',
        'deleted_by',
        'deleted_st',
        'active_st',
    ];

    protected $casts = [
        'deleted_st' => 'boolean',
        'active_st'  => 'boolean',
    ];

    public const KELOMPOK = [
        'LANGSUNG IFM'     => 'Langsung IFM',
        'LANGSUNG MANUAL'  => 'Langsung Manual',
        'LANGSUNG PACKING' => 'Langsung Packing',
        'LANGSUNG RENGGINANG' => 'Langsung Rengginang',
        'TIDAK LANGSUNG'   => 'Tidak Langsung',
    ];

    public const DEPARTEMEN = [
        'PRODUKSI'   => 'Departemen Produksi',
        'GUDANG'     => 'Departemen Gudang & Logistik',
        'PURCHASING' => 'Departemen Pengadaan (Purchasing)',
        'FINANCE'    => 'Departemen Keuangan & Kasir',
        'QC'         => 'Departemen Quality Control (QC)',
        'HRD'        => 'Departemen SDM / HRD',
        'MANAJEMEN'  => 'Manajemen / Direksi',
        'UMUM'       => 'Departemen Umum',
        'DRIVER'     => 'Driver',
        'CLEANING'   => 'Cleaning Service',
        'SECURITY'   => 'Security',
    ];

    /** Status PTKP yang dikenal pada BP21 */
    public const PTKP = [
        'TK/0', 'TK/1', 'TK/2', 'TK/3',
        'K/0', 'K/1', 'K/2', 'K/3',
        'HB/0', 'HB/1', 'HB/2', 'HB/3',
    ];

    public const DIVISI = [
        'UMUM', 'POT.RENDAM', 'SORTIR AC', 'BATCH FRYER', 'PACKING',
        'RENGGINANG', 'DRIVER', 'SECURITY', 'KEUANGAN', 'QUALITYCONTROL',
    ];

    /**
     * Relasi ke akun user jika karyawan memiliki hak akses sistem
     */
    public function user(): HasOne
    {
        return $this->hasOne(User::class, 'karyawan_id', 'karyawan_id');
    }
}
