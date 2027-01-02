<?php

namespace App\Models;

use App\Models\MasterData\MstGudang;
use App\Models\MasterData\MstKaryawan;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;


class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'password_plain',
        'karyawan_id',
        'role_cd',
        'signature_path',
        'gudang_id',
        'active_st',
        'deleted_st',
    ];

    protected $hidden = [
        'password',
        'password_plain',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password'          => 'hashed',
            'active_st'         => 'boolean',
            'deleted_st'        => 'boolean',
        ];
    }

    /**
     * Scope untuk pengguna aktif dan belum dihapus
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('deleted_st', false)->where('active_st', true);
    }

    /**
     * Alias kompatibilitas untuk kode lama yang membaca $user->nama_lengkap
     */
    public function getNamaLengkapAttribute(): ?string
    {
        return $this->name;
    }

    /**
     * URL / path tanda tangan dan stempel digital pengguna
     */
    public function getSignatureUrlAttribute(): ?string
    {
        if (empty($this->signature_path)) {
            return null;
        }

        if (file_exists(public_path('images/signatures/' . $this->signature_path))) {
            return asset('images/signatures/' . $this->signature_path);
        }

        if (file_exists(public_path('storage/' . $this->signature_path))) {
            return asset('storage/' . $this->signature_path);
        }

        if (file_exists(public_path($this->signature_path))) {
            return asset($this->signature_path);
        }

        return null;
    }

    /**
     * Relasi ke data profil fisik Karyawan
     */
    public function karyawan(): BelongsTo
    {
        return $this->belongsTo(MstKaryawan::class, 'karyawan_id', 'karyawan_id');
    }

    /**
     * Relasi ke Gudang tugas default pengguna (contoh: Gudang Magelang)
     */
     public function gudang(): BelongsTo
     {
         return $this->belongsTo(MstGudang::class, 'gudang_id', 'gudang_id');
     }

    /**
     * Relasi ke daftar Gudang yang ditugaskan ke pengguna (Multi-Gudang)
     */
    public function assignedGudangs(): BelongsToMany
    {
        return $this->belongsToMany(
            MstGudang::class,
            'sys_user_gudang',
            'user_id',
            'gudang_id'
        )->withPivot(['is_primary', 'active_st', 'deleted_st'])->withTimestamps();
    }

    /**
     * Relasi pivot tabel penugasan gudang
     */
    public function userGudangPivots(): HasMany
    {
        return $this->hasMany(\App\Models\Auth\SysUserGudang::class, 'user_id', 'id');
    }

    /**
     * Relasi ke daftar Lini Produksi yang ditugaskan ke pengguna (Isolasi per Lini, opsional)
     */
    public function assignedLinis(): BelongsToMany
    {
        return $this->belongsToMany(
            \App\Models\MasterData\MstLiniProduksi::class,
            'sys_user_lini',
            'user_id',
            'lini_id'
        )->withPivot(['active_st', 'deleted_st'])->withTimestamps();
    }

    /**
     * Cek apakah user memiliki pembatasan akses per lini (jika kosong -> boleh akses semua lini).
     */
    public function hasRestrictedLiniAccess(): bool
    {
        if ($this->isSuperAdmin()) {
            return false;
        }

        return $this->assignedLinis()
            ->where('mst_lini_produksi.active_st', true)
            ->where('mst_lini_produksi.deleted_st', false)
            ->wherePivot('active_st', true)
            ->wherePivot('deleted_st', false)
            ->exists();
    }

    /**
     * Daftar ID Lini Produksi yang diizinkan untuk user ini.
     */
    public function getAllowedLiniIds(): array
    {
        if (!$this->hasRestrictedLiniAccess()) {
            return \App\Models\MasterData\MstLiniProduksi::where('deleted_st', false)
                ->where('active_st', true)
                ->pluck('lini_id')
                ->map(fn ($v) => (int) $v)
                ->toArray();
        }

        return $this->assignedLinis()
            ->where('mst_lini_produksi.active_st', true)
            ->where('mst_lini_produksi.deleted_st', false)
            ->wherePivot('active_st', true)
            ->wherePivot('deleted_st', false)
            ->pluck('mst_lini_produksi.lini_id')
            ->map(fn ($v) => (int) $v)
            ->toArray();
    }

    /**
     * Cek apakah pengguna diizinkan mengakses/mengkalkulasi lini produksi tertentu.
     */
    public function canAccessLini(?int $liniId = null, ?string $liniName = null): bool
    {
        if (!$this->hasRestrictedLiniAccess()) {
            return true;
        }

        $allowedIds = $this->getAllowedLiniIds();
        if ($liniId && in_array((int) $liniId, $allowedIds, true)) {
            return true;
        }

        if (!empty($liniName)) {
            $norm = strtoupper(trim($liniName));
            $matched = \App\Models\MasterData\MstLiniProduksi::where('deleted_st', false)
                ->whereIn('lini_id', $allowedIds)
                ->get(['lini_id', 'lini_cd', 'lini_nm'])
                ->first(fn ($l) => strtoupper(trim((string) $l->lini_cd)) === $norm
                    || strtoupper(trim((string) $l->lini_nm)) === $norm
                    || str_contains($norm, strtoupper(trim((string) $l->lini_cd))));
            return $matched !== null;
        }

        return false;
    }

    /**
     * Dapatkan daftar ID Gudang yang diizinkan untuk pengguna ini.
     * Jika Superadmin -> seluruh gudang aktif diizinkan.
     * Jika non-Superadmin -> HANYA gudang yang di-assign aktif padanya.
     */
    public function getAllowedGudangIds(): array
    {
        if ($this->isSuperAdmin()) {
            return MstGudang::active()->pluck('gudang_id')->map(fn ($v) => (int) $v)->toArray();
        }

        $ids = $this->assignedGudangs()
            ->where('mst_gudang.active_st', true)
            ->where('mst_gudang.deleted_st', false)
            ->wherePivot('active_st', true)
            ->wherePivot('deleted_st', false)
            ->pluck('mst_gudang.gudang_id')
            ->toArray();

        if (empty($ids) && !empty($this->gudang_id)) {
            $exists = MstGudang::active()
                ->where('gudang_id', (int) $this->gudang_id)
                ->exists();
            if ($exists) {
                $ids = [(int) $this->gudang_id];
            }
        }

        return array_values(array_unique(array_map('intval', $ids)));
    }

    /**
     * Dapatkan koleksi Gudang yang diizinkan untuk pengguna ini.
     */
    public function getAllowedGudangList(): \Illuminate\Database\Eloquent\Collection
    {
        if ($this->isSuperAdmin()) {
            return MstGudang::active()->orderBy('gudang_nm')->get();
        }

        $gudangs = $this->assignedGudangs()
            ->where('mst_gudang.active_st', true)
            ->where('mst_gudang.deleted_st', false)
            ->wherePivot('active_st', true)
            ->wherePivot('deleted_st', false)
            ->orderBy('gudang_nm')
            ->get();

        if ($gudangs->isEmpty() && !empty($this->gudang_id)) {
            $gudangs = MstGudang::active()
                ->where('gudang_id', (int) $this->gudang_id)
                ->get();
        }

        return $gudangs;
    }

    /**
     * Cek apakah pengguna memiliki wewenang mengelola gudang tertentu
     */
    public function canAccessGudang(?int $gudangId): bool
    {
        if (empty($gudangId)) {
            return $this->isSuperAdmin();
        }
        return in_array((int) $gudangId, $this->getAllowedGudangIds(), true);
    }

    /**
     * Cek apakah pengguna adalah Super Admin
     */
    public function isSuperAdmin(): bool
    {
        return strtoupper((string) $this->role_cd) === 'SUPERADMIN';
    }


    /**
     * Cek apakah pengguna adalah Operator Pengemasan Lapangan (Mobile Shopfloor)
     */
    public function isOperatorPackaging(): bool
    {
        return str_contains(strtoupper((string) $this->role_cd), 'OPERATOR_PACKAGING')
            || str_contains(strtoupper((string) $this->role_cd), 'OPERATOR_KEMAS');
    }

    /**
     * Cek apakah pengguna adalah Staf / Kepala Bagian Produksi
     */
    public function isProduksi(): bool
    {
        if ($this->isOperatorPackaging()) {
            return false;
        }
        return str_contains(strtoupper((string) $this->role_cd), 'PRODUKSI');
    }

    /**
     * Cek apakah pengguna adalah Petugas / Admin Gudang
     */
    public function isGudang(): bool
    {
        return str_contains(strtoupper((string) $this->role_cd), 'GUDANG');
    }

    /**
     * Cek apakah pengguna adalah Bagian Pembelian (Purchasing)
     */
    public function isPurchasing(): bool
    {
        return str_contains(strtoupper((string) $this->role_cd), 'PURCHASING');
    }

    /**
     * Cek apakah pengguna adalah Bagian Finance & Akuntansi
     */
    public function isFinance(): bool
    {
        return str_contains(strtoupper((string) $this->role_cd), 'FINANCE');
    }

    /**
     * Cek apakah pengguna adalah Bagian Quality Control (QC)
     */
    public function isQc(): bool
    {
        return str_contains(strtoupper((string) $this->role_cd), 'QC');
    }

    /**
     * Cek apakah pengguna memiliki salah satu dari daftar role
     *
     * @param string|array $roles
     */
    public function hasRole(string|array $roles): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        $roles = is_array($roles) ? $roles : [$roles];
        $currentRole = strtoupper((string) $this->role_cd);

        foreach ($roles as $role) {
            $expectedRole = strtoupper(trim($role));
            if ($currentRole === $expectedRole || str_contains($currentRole, $expectedRole)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Cek hak akses secara dinamis sesuai konfigurasi database yang diatur Superadmin
     */
    public function canDo(string $permissionCd): bool
    {
        return app(\App\Services\Auth\PermissionService::class)->isAllowed($this, $permissionCd);
    }

    /**
     * Hak akses pengelolaan Akun & Pengguna Sistem (Khusus Superadmin)
     */
    public function canManageUsers(): bool
    {
        return $this->isSuperAdmin() || $this->canDo('user_manage');
    }

    /**
     * Hak akses Purchase Order (PO)
     */
    public function canAccessPo(): bool
    {
        return $this->isSuperAdmin() || $this->canDo('po_view') || $this->canDo('po_create');
    }

    public function canCreatePo(): bool
    {
        return $this->isSuperAdmin() || $this->canDo('po_create');
    }

    public function canEditPo(): bool
    {
        return $this->isSuperAdmin() || $this->canDo('po_edit') || $this->canDo('po_create');
    }

    public function canDeletePo(): bool
    {
        return $this->isSuperAdmin() || $this->canDo('po_delete');
    }

    /**
     * Hak akses menyetujui (Approval) dokumen Purchase Order
     */
    public function canApprovePo(): bool
    {
        return $this->isSuperAdmin() || $this->canDo('po_approve');
    }

    /**
     * Dapatkan daftar pengguna yang berhak menjadi Approver PO dan memiliki email aktif
     */
    public static function getPoApprovers(): \Illuminate\Database\Eloquent\Collection
    {
        return static::active()
            ->whereNotNull('email')
            ->where('email', '!=', '')
            ->get()
            ->filter(fn($user) => $user->canApprovePo())
            ->values();
    }

    /**
     * Hak akses Sales Order (SO) / Penjualan
     */
    public function canAccessSo(): bool
    {
        return $this->isSuperAdmin() || $this->canDo('so_view') || $this->canDo('so_create');
    }

    public function canCreateSo(): bool
    {
        return $this->isSuperAdmin() || $this->canDo('so_create');
    }

    public function canEditSo(): bool
    {
        return $this->isSuperAdmin() || $this->canDo('so_edit') || $this->canDo('so_create');
    }

    public function canDeleteSo(): bool
    {
        return $this->isSuperAdmin() || $this->canDo('so_delete');
    }

    /**
     * Hak akses Penjualan Langsung (Direct Sales)
     */
    public function canAccessDirectSales(): bool
    {
        return $this->isSuperAdmin() || $this->canDo('direct_sales_view') || $this->canDo('direct_sales_create');
    }

    public function canCreateDirectSales(): bool
    {
        return $this->isSuperAdmin() || $this->canDo('direct_sales_create');
    }

    public function canVoidDirectSales(): bool
    {
        return $this->isSuperAdmin() || $this->canDo('direct_sales_delete');
    }

    /**
     * Hak akses Penjualan Bumbu & Bahan Penolong
     */
    public function canAccessPenjualanBp(): bool
    {
        return $this->isSuperAdmin() || $this->canDo('penjualan_bp_view') || $this->canDo('penjualan_bp_create');
    }

    public function canCreatePenjualanBp(): bool
    {
        return $this->isSuperAdmin() || $this->canDo('penjualan_bp_create');
    }

    public function canVoidPenjualanBp(): bool
    {
        return $this->isSuperAdmin() || $this->canDo('penjualan_bp_delete');
    }

    /**
     * Hak akses Retur Penjualan Customer
     */
    public function canAccessReturPenjualan(): bool
    {
        return $this->isSuperAdmin() || $this->canDo('retur_penjualan_view') || $this->canDo('retur_penjualan_create');
    }

    public function canCreateReturPenjualan(): bool
    {
        return $this->isSuperAdmin() || $this->canDo('retur_penjualan_create');
    }

    public function canVoidReturPenjualan(): bool
    {
        return $this->isSuperAdmin() || $this->canDo('retur_penjualan_delete');
    }

    /**
     * Cek apakah pengguna memiliki akses ke salah satu sub-fitur modul Penjualan
     */
    public function canAccessPenjualanModule(): bool
    {
        return $this->isSuperAdmin()
            || $this->canAccessSo()
            || $this->canAccessDirectSales()
            || $this->canAccessPenjualanBp()
            || $this->canAccessPengeluaran()
            || $this->canAccessFaktur()
            || $this->canAccessReturPenjualan();
    }

    /**
     * Hak akses Faktur Penjualan (Commercial Invoice) & Tagihan Piutang
     */
    public function canAccessFaktur(): bool
    {
        return $this->isSuperAdmin()
            || $this->canDo('faktur_view')
            || $this->canAccessSo()
            || $this->canAccessTransaksiKeuangan();
    }

    /**
     * Hak akses Pengeluaran Barang (Surat Jalan Outbound Gudang FG)
     */
    public function canAccessPengeluaran(): bool
    {
        return $this->isSuperAdmin() || $this->canDo('pengeluaran_view') || $this->canAccessSo() || $this->canAccessTerima();
    }

    public function canCreatePengeluaran(): bool
    {
        return $this->isSuperAdmin() || $this->canDo('pengeluaran_create') || $this->canCreateSo() || $this->canCreateTerima();
    }

    public function canVoidPengeluaran(): bool
    {
        return $this->isSuperAdmin() || $this->canDo('pengeluaran_void') || $this->canDeleteSo();
    }

    /**
     * Cek apakah pengguna memiliki permission tertentu
     */
    public function hasPermission(string $permissionCd): bool
    {
        return $this->isSuperAdmin() || $this->canDo($permissionCd);
    }

    /**
     * Hak akses Barang Masuk (GRN / Inbound)
     */
    public function canAccessTerima(): bool
    {
        return $this->isSuperAdmin() || $this->canDo('terima_view') || $this->canDo('terima_create');
    }

    public function canCreateTerima(): bool
    {
        return $this->isSuperAdmin() || $this->canDo('terima_create');
    }

    public function canEditTerima(): bool
    {
        return $this->isSuperAdmin() || $this->canDo('terima_edit') || $this->canDo('terima_create');
    }

    public function canDeleteTerima(): bool
    {
        return $this->isSuperAdmin() || $this->canDo('terima_delete');
    }

    /**
     * Hak akses Retur Pembelian ke Supplier
     */
    public function canAccessRetur(): bool
    {
        return $this->isSuperAdmin() || $this->canDo('retur_view') || $this->canDo('retur_create');
    }

    public function canCreateRetur(): bool
    {
        return $this->isSuperAdmin() || $this->canDo('retur_create');
    }

    public function canEditRetur(): bool
    {
        return $this->isSuperAdmin() || $this->canDo('retur_edit') || $this->canDo('retur_create');
    }

    public function canDeleteRetur(): bool
    {
        return $this->isSuperAdmin() || $this->canDo('retur_delete');
    }

    /**
     * Hak akses Barang Keluar (Pemakaian Bahan Baku / Outbound SPK)
     */
    public function canAccessPemakaian(): bool
    {
        return $this->isSuperAdmin() || $this->canDo('pemakaian_view') || $this->canDo('pemakaian_create');
    }

    public function canCreatePemakaian(): bool
    {
        return $this->isSuperAdmin() || $this->canDo('pemakaian_create');
    }

    public function canEditPemakaian(): bool
    {
        return $this->isSuperAdmin() || $this->canDo('pemakaian_edit');
    }

    public function canDeletePemakaian(): bool
    {
        return $this->isSuperAdmin() || $this->canDo('pemakaian_delete');
    }

    public function canVerifyPemakaian(): bool
    {
        return $this->isSuperAdmin() || $this->canDo('pemakaian_verify');
    }

    /**
     * Hak akses Produksi & Laporan HPP Harian
     */
    public function canAccessProduksi(): bool
    {
        return $this->isSuperAdmin() || $this->canDo('produksi_view') || $this->canDo('produksi_create') || $this->canDo('produksi_verify');
    }

    public function canCreateProduksi(): bool
    {
        return $this->isSuperAdmin() || $this->canDo('produksi_create');
    }

    public function canVerifyProduksi(): bool
    {
        return $this->isSuperAdmin() || $this->canDo('produksi_verify') || $this->canDo('pemakaian_verify');
    }

    /**
     * Hak akses Pengemasan Barang Jadi & Kalkulasi HPP (Packaging)
     */
    public function canAccessPackaging(): bool
    {
        return $this->isSuperAdmin() || $this->canDo('packaging_view') || $this->canAccessProduksi();
    }

    public function canCreatePackaging(): bool
    {
        return $this->isSuperAdmin() || $this->canDo('packaging_create') || $this->canCreateProduksi();
    }

    public function canVerifyPackaging(): bool
    {
        return $this->isSuperAdmin() || $this->canDo('packaging_verify');
    }

    /**
     * Hak akses Sortir Ulang (Rework)
     */
    public function canAccessRework(): bool
    {
        return $this->isSuperAdmin() || $this->canDo('rework_view') || $this->canDo('rework_create');
    }

    public function canCreateRework(): bool
    {
        return $this->isSuperAdmin() || $this->canDo('rework_create');
    }

    /**
     * Hak akses Buku Rekapitulasi HPP
     */
    public function canAccessRekapHpp(): bool
    {
        return $this->isSuperAdmin() || $this->canDo('rekap_hpp_view');
    }

    /**
     * Hak akses Monitoring Gas CNG
     */
    public function canAccessCngMonitoring(): bool
    {
        return $this->isSuperAdmin() || $this->canDo('cng_monitoring_view') || $this->canDo('cng_monitoring_manage');
    }

    public function canManageCngMonitoring(): bool
    {
        return $this->isSuperAdmin() || $this->canDo('cng_monitoring_manage');
    }

    /**
     * Hak akses Form Hasil Produksi (HP) & Form Packaging (HP)
     */
    public function canAccessProduksiMobile(): bool
    {
        return $this->isSuperAdmin() || $this->canDo('produksi_mobile_view');
    }

    public function canAccessPackagingMobile(): bool
    {
        return $this->isSuperAdmin() || $this->canDo('packaging_mobile_view');
    }

    /**
     * Cek apakah pengguna memiliki akses ke salah satu sub-fitur modul Produksi
     */
    public function canAccessProduksiModule(): bool
    {
        return $this->isSuperAdmin()
            || $this->canAccessPemakaian()
            || $this->canAccessProduksi()
            || $this->canAccessPackaging()
            || $this->canAccessRework()
            || $this->canAccessRekapHpp()
            || $this->canAccessCngMonitoring()
            || $this->canAccessProduksiMobile()
            || $this->canAccessPackagingMobile();
    }

    /**
     * Hak akses Lacak Stok Hasil Produksi (WIP & Barang Jadi)
     */
    public function canAccessStokProduksi(): bool
    {
        return $this->isSuperAdmin() || $this->canDo('stok_fg_view');
    }

    /**
     * Hak akses Lacak Stok & Kartu Stok (Persediaan Gudang Bahan)
     */
    public function canAccessStok(): bool
    {
        return $this->isSuperAdmin() || $this->canDo('stok_view');
    }

    public function canViewStokHarga(): bool
    {
        return $this->hasPermission('stok_lihat_harga');
    }

    public function canViewStokNilai(): bool
    {
        return $this->hasPermission('stok_lihat_nilai');
    }

    /**
     * Hak akses Adjustment Stok (Koreksi Opname Bahan)
     */
    public function canAccessAdjustment(): bool
    {
        return $this->isSuperAdmin() || $this->canDo('adjustment_view') || $this->canDo('adjustment_create');
    }

    public function canCreateAdjustment(): bool
    {
        return $this->isSuperAdmin() || $this->canDo('adjustment_create');
    }

    public function canApproveAdjustment(): bool
    {
        return $this->isSuperAdmin() || $this->canDo('adjustment_approve') || $this->canDo('adjustment_create');
    }

    public function canVoidAdjustment(): bool
    {
        return $this->isSuperAdmin() || $this->canDo('adjustment_void');
    }

    /**
     * Hak akses Transfer Antar-Gudang
     */
    public function canAccessTransfer(): bool
    {
        return $this->isSuperAdmin()
            || $this->canDo('transfer_view')
            || $this->canDo('transfer_create')
            || $this->canDo('stok_view');
    }

    public function canCreateTransfer(): bool
    {
        return $this->isSuperAdmin()
            || $this->canDo('transfer_create')
            || $this->canDo('pemakaian_create')
            || $this->canDo('terima_create');
    }

    public function canVoidTransfer(): bool
    {
        return $this->isSuperAdmin()
            || $this->canDo('transfer_void')
            || $this->canDo('pemakaian_delete')
            || $this->canDo('terima_delete');
    }

    /**
     * Hak akses Pilar 5: Keuangan / Kasir (Saldo Kas/Bank, Kas Masuk, Bayar Hutang, Kas Keluar Harian)
     */
    public function canAccessTransaksiKeuangan(): bool
    {
        return $this->isSuperAdmin()
            || $this->canAccessBayarHutang()
            || $this->canAccessKasKeluar()
            || $this->canAccessBayarPiutang()
            || $this->canAccessKasMasuk()
            || $this->canAccessKasBank();
    }

    public function canAccessKasKeluar(): bool
    {
        return $this->isSuperAdmin()
            || $this->canDo('kas_keluar_view')
            || $this->canDo('kas_keluar_create')
            || $this->canDo('kas_keluar_void');
    }

    /**
     * Hak akses Pilar 6: Akuntansi (Verifikasi Jurnal, Jurnal Umum, Buku Besar, COA, Kategori Kas, Laporan)
     */
    public function canAccessAkuntansi(): bool
    {
        return $this->isSuperAdmin()
            || $this->canAccessVerifikasiJurnal()
            || $this->canAccessJurnal()
            || $this->canAccessBukuBesar()
            || $this->canAccessCoa()
            || $this->canAccessKategoriPengeluaran()
            || $this->canAccessKategoriPenerimaan()
            || $this->canAccessLaporanKeuangan();
    }

    /**
     * Hak akses Modul Keuangan Gabungan (Transaksi Operasional atau Akuntansi)
     */
    public function canAccessKeuangan(): bool
    {
        return $this->canAccessTransaksiKeuangan() || $this->canAccessAkuntansi();
    }

    public function canAccessVerifikasiJurnal(): bool
    {
        return $this->isSuperAdmin()
            || $this->canDo('verifikasi_jurnal_view')
            || $this->canDo('verifikasi_jurnal_approve');
    }

    public function canAccessBukuBesar(): bool
    {
        return $this->isSuperAdmin() || $this->canDo('buku_besar_view');
    }

    public function canAccessLaporanRingkasan(): bool
    {
        return $this->isSuperAdmin() || $this->canDo('laporan_keuangan_view');
    }

    public function canAccessLaporanLabaRugi(): bool
    {
        return $this->isSuperAdmin() || $this->canDo('laporan_laba_rugi_view');
    }

    public function canAccessLaporanNeraca(): bool
    {
        return $this->isSuperAdmin() || $this->canDo('laporan_neraca_view');
    }

    public function canAccessLaporanArusKas(): bool
    {
        return $this->isSuperAdmin() || $this->canDo('laporan_arus_kas_view');
    }

    public function canAccessLaporanNeracaSaldo(): bool
    {
        return $this->isSuperAdmin() || $this->canDo('laporan_neraca_saldo_view');
    }

    public function canAccessLaporanKeuangan(): bool
    {
        return $this->canAccessLaporanRingkasan()
            || $this->canAccessLaporanLabaRugi()
            || $this->canAccessLaporanNeraca()
            || $this->canAccessLaporanArusKas()
            || $this->canAccessLaporanNeracaSaldo();
    }

    public function canAccessJurnal(): bool
    {
        return $this->isSuperAdmin() || $this->canDo('jurnal_view') || $this->canDo('jurnal_create');
    }

    public function canCreateJurnal(): bool
    {
        return $this->isSuperAdmin() || $this->canDo('jurnal_create');
    }

    public function canAccessCoa(): bool
    {
        return $this->isSuperAdmin() || $this->canDo('coa_view') || $this->canDo('coa_manage');
    }

    public function canManageCoa(): bool
    {
        return $this->isSuperAdmin() || $this->canDo('coa_manage');
    }

    public function canAccessKasMasuk(): bool
    {
        return $this->isSuperAdmin() || $this->canDo('kas_masuk_view') || $this->canDo('kas_masuk_create');
    }

    public function canCreateKasMasuk(): bool
    {
        return $this->isSuperAdmin() || $this->canDo('kas_masuk_create');
    }

    public function canVoidKasMasuk(): bool
    {
        return $this->isSuperAdmin() || $this->canDo('kas_masuk_void');
    }

    public function canAccessHutang(): bool
    {
        return $this->isSuperAdmin() || $this->canDo('hutang_view') || $this->canDo('hutang_create');
    }

    public function canCreateHutang(): bool
    {
        return $this->isSuperAdmin() || $this->canDo('hutang_create');
    }

    public function canEditHutang(): bool
    {
        return $this->isSuperAdmin() || $this->canDo('hutang_edit');
    }

    public function canDeleteHutang(): bool
    {
        return $this->isSuperAdmin() || $this->canDo('hutang_delete');
    }

    public function canAccessBayarHutang(): bool
    {
        return $this->isSuperAdmin()
            || $this->canDo('bayar_hutang_view')
            || $this->canDo('bayar_hutang_create')
            || $this->canDo('bayar_hutang_pengajuan_edit')
            || $this->canDo('bayar_hutang_pengajuan_batal');
    }

    public function canCreateBayarHutang(): bool
    {
        return $this->isSuperAdmin() || $this->canDo('bayar_hutang_create');
    }

    public function canEditPengajuanBayarHutang(): bool
    {
        return $this->isSuperAdmin() || $this->canDo('bayar_hutang_pengajuan_edit');
    }

    public function canBatalPengajuanBayarHutang(): bool
    {
        return $this->isSuperAdmin() || $this->canDo('bayar_hutang_pengajuan_batal');
    }

    public function canVoidBayarHutang(): bool
    {
        return $this->isSuperAdmin() || $this->canDo('bayar_hutang_void');
    }

    public function canAccessBayarPiutang(): bool
    {
        return $this->isSuperAdmin()
            || $this->canDo('bayar_piutang_view')
            || $this->canDo('bayar_piutang_create')
            || $this->canAccessBayarHutang()
            || $this->canAccessKasMasuk();
    }

    public function canCreateBayarPiutang(): bool
    {
        return $this->isSuperAdmin()
            || $this->canDo('bayar_piutang_create')
            || $this->canCreateBayarHutang()
            || $this->canAccessKasMasuk();
    }

    public function canVoidBayarPiutang(): bool
    {
        return $this->isSuperAdmin()
            || $this->canDo('bayar_piutang_void')
            || $this->canVoidBayarHutang();
    }

    public function canAccessKasBank(): bool
    {
        return $this->isSuperAdmin() || $this->canDo('kas_bank_view') || $this->canDo('kas_bank_manage');
    }

    public function canManageKasBank(): bool
    {
        return $this->isSuperAdmin() || $this->canDo('kas_bank_manage');
    }

    /**
     * Hak akses Master Data
     */
    public function canAccessMasterData(): bool
    {
        return $this->isSuperAdmin() 
            || $this->canDo('master_barang_view')
            || $this->canAccessKaryawan()
            || $this->canAccessResep()
            || $this->canAccessLiniProduksi()
            || $this->canAccessTarifProduksi()
            || $this->canAccessTarifKemasan()
            || $this->canAccessSupplier()
            || $this->canAccessJenisSupplier()
            || $this->canAccessCustomer()
            || $this->canAccessPerusahaan()
            || $this->canAccessSatuan()
            || $this->canAccessJenis()
            || $this->canAccessMesin();
    }

    public function canManageMasterData(): bool
    {
        return $this->isSuperAdmin() 
            || $this->canDo('master_barang_manage')
            || $this->canDo('master_barang_create')
            || $this->canDo('master_barang_edit');
    }

    public function canCreateMasterBarang(): bool
    {
        return $this->isSuperAdmin() || $this->canDo('master_barang_create') || $this->canDo('master_barang_manage');
    }

    public function canEditMasterBarang(): bool
    {
        return $this->isSuperAdmin() || $this->canDo('master_barang_edit') || $this->canDo('master_barang_manage');
    }

    public function canDeleteMasterBarang(): bool
    {
        return $this->isSuperAdmin() || $this->canDo('master_barang_delete') || $this->canDo('master_barang_manage');
    }

    public function canAccessSatuan(): bool
    {
        return $this->isSuperAdmin() 
            || $this->canDo('master_satuan_view') 
            || $this->canDo('master_satuan_create');
    }

    public function canCreateMasterSatuan(): bool
    {
        return $this->isSuperAdmin() 
            || $this->canDo('master_satuan_create');
    }

    public function canEditMasterSatuan(): bool
    {
        return $this->isSuperAdmin() 
            || $this->canDo('master_satuan_edit');
    }

    public function canDeleteMasterSatuan(): bool
    {
        return $this->isSuperAdmin() 
            || $this->canDo('master_satuan_delete');
    }

    public function canAccessPajak(): bool
    {
        return $this->isSuperAdmin()
            || $this->canDo('master_pajak_view')
            || $this->canAccessTransaksiKeuangan()
            || $this->canAccessAkuntansi()
            || $this->canAccessPo();
    }

    public function canCreateMasterPajak(): bool
    {
        return $this->isSuperAdmin()
            || $this->canDo('master_pajak_create')
            || $this->canDo('coa_manage')
            || $this->canDo('kas_bank_manage');
    }

    public function canEditMasterPajak(): bool
    {
        return $this->isSuperAdmin()
            || $this->canDo('master_pajak_edit')
            || $this->canDo('coa_manage')
            || $this->canDo('kas_bank_manage');
    }

    public function canDeleteMasterPajak(): bool
    {
        return $this->isSuperAdmin()
            || $this->canDo('master_pajak_delete')
            || $this->canDo('coa_manage')
            || $this->canDo('kas_bank_manage');
    }

    public function canAccessKategoriPengeluaran(): bool
    {
        return $this->isSuperAdmin()
            || $this->canAccessTransaksiKeuangan()
            || $this->canAccessAkuntansi()
            || $this->canDo('master_kategori_pengeluaran_view');
    }

    public function canCreateMasterKategoriPengeluaran(): bool
    {
        return $this->isSuperAdmin()
            || $this->canDo('master_kategori_pengeluaran_create')
            || $this->canDo('coa_manage')
            || $this->canDo('kas_bank_manage');
    }

    public function canEditMasterKategoriPengeluaran(): bool
    {
        return $this->isSuperAdmin()
            || $this->canDo('master_kategori_pengeluaran_edit')
            || $this->canDo('coa_manage')
            || $this->canDo('kas_bank_manage');
    }

    public function canDeleteMasterKategoriPengeluaran(): bool
    {
        return $this->isSuperAdmin()
            || $this->canDo('master_kategori_pengeluaran_delete')
            || $this->canDo('coa_manage')
            || $this->canDo('kas_bank_manage');
    }

    public function canAccessKategoriPenerimaan(): bool
    {
        return $this->isSuperAdmin()
            || $this->canAccessTransaksiKeuangan()
            || $this->canAccessAkuntansi()
            || $this->canDo('master_kategori_penerimaan_view');
    }

    public function canCreateMasterKategoriPenerimaan(): bool
    {
        return $this->isSuperAdmin()
            || $this->canDo('master_kategori_penerimaan_create')
            || $this->canDo('coa_manage')
            || $this->canDo('kas_bank_manage');
    }

    public function canEditMasterKategoriPenerimaan(): bool
    {
        return $this->isSuperAdmin()
            || $this->canDo('master_kategori_penerimaan_edit')
            || $this->canDo('coa_manage')
            || $this->canDo('kas_bank_manage');
    }

    public function canDeleteMasterKategoriPenerimaan(): bool
    {
        return $this->isSuperAdmin()
            || $this->canDo('master_kategori_penerimaan_delete')
            || $this->canDo('coa_manage')
            || $this->canDo('kas_bank_manage');
    }

    public function canAccessJenis(): bool
    {
        return $this->isSuperAdmin() || $this->canDo('master_jenis_view') || $this->canDo('master_jenis_create') || $this->canDo('master_barang_manage');
    }

    public function canCreateMasterJenis(): bool
    {
        return $this->isSuperAdmin() || $this->canDo('master_jenis_create') || $this->canDo('master_barang_manage');
    }

    public function canEditMasterJenis(): bool
    {
        return $this->isSuperAdmin() || $this->canDo('master_jenis_edit') || $this->canDo('master_barang_manage');
    }

    public function canDeleteMasterJenis(): bool
    {
        return $this->isSuperAdmin() || $this->canDo('master_jenis_delete') || $this->canDo('master_barang_manage');
    }

    public function canAccessSupplier(): bool
    {
        return $this->isSuperAdmin() || $this->canDo('master_supplier_view') || $this->canDo('master_supplier_manage');
    }

    public function canManageSupplier(): bool
    {
        return $this->isSuperAdmin() 
            || $this->canDo('master_supplier_manage')
            || $this->canDo('master_supplier_create')
            || $this->canDo('master_supplier_edit');
    }

    public function canCreateMasterSupplier(): bool
    {
        return $this->isSuperAdmin() || $this->canDo('master_supplier_create') || $this->canDo('master_supplier_manage');
    }

    public function canEditMasterSupplier(): bool
    {
        return $this->isSuperAdmin() || $this->canDo('master_supplier_edit') || $this->canDo('master_supplier_manage');
    }

    public function canDeleteMasterSupplier(): bool
    {
        return $this->isSuperAdmin() || $this->canDo('master_supplier_delete') || $this->canDo('master_supplier_manage');
    }

    public function canAccessJenisSupplier(): bool
    {
        return $this->isSuperAdmin() 
            || $this->canDo('master_jenis_supplier_view') 
            || $this->canDo('master_supplier_manage');
    }

    public function canCreateMasterJenisSupplier(): bool
    {
        return $this->isSuperAdmin() 
            || $this->canDo('master_jenis_supplier_create') 
            || $this->canDo('master_supplier_manage');
    }

    public function canEditMasterJenisSupplier(): bool
    {
        return $this->isSuperAdmin() 
            || $this->canDo('master_jenis_supplier_edit') 
            || $this->canDo('master_supplier_manage');
    }

    public function canDeleteMasterJenisSupplier(): bool
    {
        return $this->isSuperAdmin() 
            || $this->canDo('master_jenis_supplier_delete') 
            || $this->canDo('master_supplier_manage');
    }

    public function canAccessCustomer(): bool
    {
        return $this->isSuperAdmin() || $this->canDo('master_customer_view') || $this->canDo('master_customer_manage');
    }

    public function canManageCustomer(): bool
    {
        return $this->isSuperAdmin() 
            || $this->canDo('master_customer_manage')
            || $this->canDo('master_customer_create')
            || $this->canDo('master_customer_edit');
    }


    public function canCreateMasterCustomer(): bool
    {
        return $this->isSuperAdmin() || $this->canDo('master_customer_create') || $this->canDo('master_customer_manage');
    }

    public function canEditMasterCustomer(): bool
    {
        return $this->isSuperAdmin() || $this->canDo('master_customer_edit') || $this->canDo('master_customer_manage');
    }

    public function canDeleteMasterCustomer(): bool
    {
        return $this->isSuperAdmin() || $this->canDo('master_customer_delete') || $this->canDo('master_customer_manage');
    }

    public function canManageGudang(): bool
    {
        return $this->isSuperAdmin() 
            || $this->canDo('master_perusahaan_manage');
    }

    public function canAccessPerusahaan(): bool
    {
        return $this->isSuperAdmin() 
            || $this->canDo('master_perusahaan_view') 
            || $this->canDo('master_perusahaan_manage');
    }

    public function canCreateMasterPerusahaan(): bool
    {
        return $this->isSuperAdmin() 
            || $this->canDo('master_perusahaan_create') 
            || $this->canDo('master_perusahaan_manage');
    }

    public function canEditMasterPerusahaan(): bool
    {
        return $this->isSuperAdmin() 
            || $this->canDo('master_perusahaan_edit') 
            || $this->canDo('master_perusahaan_manage');
    }

    public function canDeleteMasterPerusahaan(): bool
    {
        return $this->isSuperAdmin() 
            || $this->canDo('master_perusahaan_delete') 
            || $this->canDo('master_perusahaan_manage');
    }

    /**
     * Hak akses Master Data Karyawan
     */
    public function canAccessKaryawan(): bool
    {
        return $this->isSuperAdmin() 
            || $this->canDo('master_karyawan_view') 
            || $this->canDo('master_karyawan_manage');
    }

    /**
     * Hak akses Manajemen Karyawan (Absensi & Payroll)
     */
    public function canAccessFingerprint(): bool
    {
        return $this->isSuperAdmin()
            || $this->canDo('fingerprint_view')
            || $this->canDo('fingerprint_manage');
    }

    public function canAccessAbsensi(): bool
    {
        return $this->isSuperAdmin()
            || $this->canDo('absensi_view')
            || $this->canDo('absensi_manage');
    }

    public function canAccessPayroll(): bool
    {
        return $this->isSuperAdmin()
            || $this->canDo('payroll_view')
            || $this->canDo('payroll_manage');
    }

    public function canAccessManajemenKaryawan(): bool
    {
        return $this->canAccessFingerprint()
            || $this->canAccessAbsensi()
            || $this->canAccessPayroll();
    }

    public function canCreateMasterKaryawan(): bool
    {
        return $this->isSuperAdmin() 
            || $this->canDo('master_karyawan_create') 
            || $this->canDo('master_karyawan_manage');
    }

    public function canEditMasterKaryawan(): bool
    {
        return $this->isSuperAdmin() 
            || $this->canDo('master_karyawan_edit') 
            || $this->canDo('master_karyawan_manage');
    }

    public function canDeleteMasterKaryawan(): bool
    {
        return $this->isSuperAdmin() 
            || $this->canDo('master_karyawan_delete') 
            || $this->canDo('master_karyawan_manage');
    }

    /**
     * Hak akses Master Formula Resep (BOM)
     */
    public function canAccessResep(): bool
    {
        return $this->isSuperAdmin() 
            || $this->canDo('master_resep_view') 
            || $this->canDo('master_resep_manage');
    }

    public function canCreateMasterResep(): bool
    {
        return $this->isSuperAdmin() 
            || $this->canDo('master_resep_create') 
            || $this->canDo('master_resep_manage');
    }

    public function canEditMasterResep(): bool
    {
        return $this->isSuperAdmin() 
            || $this->canDo('master_resep_edit') 
            || $this->canDo('master_resep_manage');
    }

    public function canDeleteMasterResep(): bool
    {
        return $this->isSuperAdmin() 
            || $this->canDo('master_resep_delete') 
            || $this->canDo('master_resep_manage');
    }

    /**
     * Hak akses Master Lini Produksi / Tujuan
     */
    public function canAccessLiniProduksi(): bool
    {
        return $this->isSuperAdmin() 
            || $this->canDo('master_lini_view') 
            || $this->canDo('master_lini_manage');
    }

    public function canCreateMasterLiniProduksi(): bool
    {
        return $this->isSuperAdmin() 
            || $this->canDo('master_lini_create') 
            || $this->canDo('master_lini_manage');
    }

    public function canEditMasterLiniProduksi(): bool
    {
        return $this->isSuperAdmin() 
            || $this->canDo('master_lini_edit') 
            || $this->canDo('master_lini_manage');
    }

    public function canDeleteMasterLiniProduksi(): bool
    {
        return $this->isSuperAdmin() 
            || $this->canDo('master_lini_delete') 
            || $this->canDo('master_lini_manage');
    }

    /**
     * Hak akses Master Mesin Operasional Pabrik (Produksi & Packaging)
     */
    public function canAccessMesin(): bool
    {
        return $this->isSuperAdmin()
            || $this->canDo('master_mesin_view')
            || $this->canDo('master_mesin_manage')
            || $this->canAccessProduksi();
    }

    public function canCreateMasterMesin(): bool
    {
        return $this->isSuperAdmin()
            || $this->canDo('master_mesin_create')
            || $this->canDo('master_mesin_manage')
            || $this->canCreateProduksi();
    }

    public function canEditMasterMesin(): bool
    {
        return $this->isSuperAdmin()
            || $this->canDo('master_mesin_edit')
            || $this->canDo('master_mesin_manage')
            || $this->canCreateProduksi();
    }

    public function canDeleteMasterMesin(): bool
    {
        return $this->isSuperAdmin()
            || $this->canDo('master_mesin_delete')
            || $this->canDo('master_mesin_manage')
            || $this->canCreateProduksi();
    }

    /**
     * Hak akses Master Standar Tarif Produksi & FOH
     */
    public function canAccessTarifProduksi(): bool
    {
        return $this->isSuperAdmin() 
            || $this->canDo('tarif_produksi_view')
            || $this->canDo('tarif_produksi_manage');
    }

    public function canManageTarifProduksi(): bool
    {
        return $this->isSuperAdmin() 
            || $this->canDo('tarif_produksi_manage');
    }

    /**
     * Hak akses Master Standar Harga Kemasan & Packaging
     */
    public function canAccessTarifKemasan(): bool
    {
        return $this->isSuperAdmin() 
            || $this->canDo('tarif_kemasan_view')
            || $this->canDo('tarif_kemasan_manage')
            || $this->canAccessTarifProduksi()
            || $this->canAccessPackaging();
    }

    public function canManageTarifKemasan(): bool
    {
        return $this->isSuperAdmin() 
            || $this->canDo('tarif_kemasan_manage')
            || $this->canManageTarifProduksi()
            || $this->canCreatePackaging();
    }

    /**
     * Hak akses QC Inbound Bahan Baku
     */
    /**
     * Hak akses QC Mobile (Smartphone / Lapangan)
     */
    public function canAccessQcMobile(): bool
    {
        return $this->isSuperAdmin() 
            || $this->canDo('qc_mobile_view') 
            || $this->canDo('qc_mobile_create')
            || $this->canDo('qc_view');
    }

    public function canCreateQcMobile(): bool
    {
        return $this->isSuperAdmin() 
            || $this->canDo('qc_mobile_create') 
            || $this->canDo('qc_create');
    }

    public function canEditQcMobile(): bool
    {
        return $this->isSuperAdmin() 
            || $this->canDo('qc_mobile_edit') 
            || $this->canDo('qc_edit');
    }

    public function canDeleteQcMobile(): bool
    {
        return $this->isSuperAdmin() 
            || $this->canDo('qc_mobile_delete') 
            || $this->canDo('qc_delete');
    }

    /**
     * Hak akses QC Web (Desktop Admin & Dokumen HACCP)
     */
    public function canAccessQcWeb(): bool
    {
        return $this->isSuperAdmin() 
            || $this->canDo('qc_web_view') 
            || $this->canDo('qc_view');
    }

    public function canEditQcWeb(): bool
    {
        return $this->isSuperAdmin() 
            || $this->canDo('qc_web_edit') 
            || $this->canDo('qc_edit');
    }

    public function canDeleteQcWeb(): bool
    {
        return $this->isSuperAdmin() 
            || $this->canDo('qc_web_delete') 
            || $this->canDo('qc_delete');
    }

    /**
     * Hak akses QC Umum (Fallback & backward compatibility)
     */
    public function canAccessQc(): bool
    {
        return $this->canAccessQcMobile() || $this->canAccessQcWeb();
    }

    public function canCreateQc(): bool
    {
        return $this->canCreateQcMobile();
    }

    public function canEditQc(): bool
    {
        return $this->canEditQcMobile() || $this->canEditQcWeb();
    }

    public function canDeleteQc(): bool
    {
        return $this->canDeleteQcMobile() || $this->canDeleteQcWeb();
    }

    public function canAccessDashboard(): bool
    {
        return $this->isSuperAdmin()
            || $this->canAccessTerima() || $this->canAccessPo() || $this->canAccessHutang()
            || $this->canAccessSo()
            || $this->canAccessProduksi();
    }

    // =========================================================================
    // PORTAL PIMPINAN (APPROVAL & MONITORING) HELPERS
    // =========================================================================

    public function canDoAny(array $permissions): bool
    {
        foreach ($permissions as $perm) {
            if ($this->canDo($perm)) {
                return true;
            }
        }
        return false;
    }

    public function canPortalPo(): bool
    {
        return $this->canDoAny(['portal_po_view', 'portal_po_approve', 'po_approve']);
    }

    public function canPortalPoApprove(): bool
    {
        return $this->canDoAny(['portal_po_approve', 'po_approve']);
    }

    public function canPortalSo(): bool
    {
        return $this->canDoAny(['portal_so_view', 'portal_so_approve']);
    }

    public function canPortalSoApprove(): bool
    {
        return $this->canDo('portal_so_approve');
    }

    public function canPortalBayar(): bool
    {
        return $this->canDoAny(['portal_bayar_view', 'portal_bayar_approve']);
    }

    public function canPortalBayarApprove(): bool
    {
        return $this->canDo('portal_bayar_approve');
    }

    public function canPortalHutang(): bool
    {
        return $this->canDo('portal_hutang_view');
    }

    public function canPortalPiutang(): bool
    {
        return $this->canDo('portal_piutang_view');
    }

    public function canPortalStok(): bool
    {
        return $this->canDo('portal_stok_view');
    }

    public function canPortalProduksi(): bool
    {
        return $this->canDo('portal_produksi_view');
    }

    public function canPortalHpp(): bool
    {
        return $this->canDo('portal_hpp_view');
    }

    public function canPortalPenjualan(): bool
    {
        return $this->canDo('portal_penjualan_view');
    }

    public function canPortalRetur(): bool
    {
        return $this->canDoAny(['portal_retur_view', 'portal_retur_review']);
    }

    public function canPortalReturReview(): bool
    {
        return $this->canDo('portal_retur_review');
    }

    public function canPortalSelisih(): bool
    {
        return $this->canDoAny(['portal_selisih_view', 'portal_selisih_review']);
    }

    public function canPortalSelisihReview(): bool
    {
        return $this->canDo('portal_selisih_review');
    }

    public function canPortalRingkasan(): bool
    {
        return $this->canDo('portal_ringkasan_view');
    }

    public function canAccessPortalAtasan(): bool
    {
        return $this->canPortalPo()
            || $this->canPortalSo()
            || $this->canPortalBayar()
            || $this->canPortalHutang()
            || $this->canPortalPiutang()
            || $this->canPortalStok()
            || $this->canPortalProduksi()
            || $this->canPortalHpp()
            || $this->canPortalPenjualan()
            || $this->canPortalRetur()
            || $this->canPortalSelisih()
            || $this->canPortalRingkasan();
    }

    public function getPortalAtasanEntryRoute(): string
    {
        if ($this->canPortalPo()) return 'gudang.po.approval_center';
        if ($this->canPortalSo()) return 'gudang.po.approval_center.so';
        if ($this->canPortalBayar()) return 'gudang.po.approval_center.hutang_bayar';
        if ($this->canPortalHutang()) return 'gudang.po.approval_center.hutang';
        if ($this->canPortalPiutang()) return 'gudang.po.approval_center.piutang';
        if ($this->canPortalStok()) return 'gudang.po.approval_center.stok_bahan';
        if ($this->canPortalProduksi()) return 'gudang.po.approval_center.hasil_produksi';
        if ($this->canPortalHpp()) return 'gudang.po.approval_center.hpp';
        if ($this->canPortalPenjualan()) return 'gudang.po.approval_center.laporan_penjualan';
        if ($this->canPortalRetur()) return 'gudang.po.approval_center.retur_penjualan';
        if ($this->canPortalSelisih()) return 'gudang.po.approval_center.selisih_produksi_page';
        if ($this->canPortalRingkasan()) return 'gudang.po.approval_center.ringkasan_eksekutif';

        return 'gudang.po.approval_center';
    }

    /**
     * Dapatkan nama rute halaman muka (dashboard) default berdasarkan role
     */
    /**
     * Cek apakah user memiliki minimal satu hak akses aktif di sistem.
     */
    public function hasAnySystemPermission(): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        $perms = app(\App\Services\Auth\PermissionService::class)
            ->getPermissionsForRole((string) $this->role_cd);

        return !empty($perms);
    }

    /**
     * Tentukan rute halaman awal (landing page) secara dinamis sesuai hak akses aktif user.
     * Menjamin user tidak pernah diarahkan ke route 403 Forbidden.
     */
    public function getDashboardRoute(): string
    {
        if (!$this->hasAnySystemPermission()) {
            return 'no-access';
        }

        if ($this->isOperatorPackaging() && $this->canAccessPackagingMobile()) {
            return 'produksi.packaging.mobile';
        }

        if ($this->isQc() && $this->canDo('qc_create')) {
            return 'qc.inbound.create';
        }

        if ($this->canAccessDashboard()) {
            return 'dashboard';
        }

        if ($this->canAccessPortalAtasan()) {
            return $this->getPortalAtasanEntryRoute();
        }

        if ($this->canAccessSo()) {
            return 'penjualan.so.index';
        }

        if ($this->canAccessDirectSales()) {
            return 'penjualan.langsung.index';
        }

        if ($this->canAccessPenjualanBp()) {
            return 'penjualan.bahan-penolong.index';
        }

        if ($this->canAccessPengeluaran()) {
            return 'penjualan.pengeluaran.index';
        }

        if ($this->canAccessFaktur()) {
            return 'penjualan.faktur.index';
        }

        if ($this->canAccessPo()) {
            return 'gudang.po.index';
        }

        if ($this->canAccessTerima()) {
            return 'gudang.terima.index';
        }

        if ($this->canAccessQc()) {
            return 'qc.inbound.index';
        }

        if ($this->canAccessStok()) {
            return 'gudang.stok.index';
        }

        if ($this->canAccessPemakaian()) {
            return 'gudang.pemakaian.index';
        }

        if ($this->canAccessProduksi()) {
            return 'produksi.index';
        }

        if ($this->canAccessPackaging()) {
            return 'produksi.packaging.index';
        }

        if ($this->canAccessTransaksiKeuangan()) {
            return 'keuangan.bayar.index';
        }

        if ($this->canAccessAkuntansi()) {
            return $this->canAccessJurnal() ? 'keuangan.jurnal.index' : 'keuangan.laporan.index';
        }

        if ($this->canAccessKaryawan()) {
            return 'master.karyawan.index';
        }

        if ($this->canAccessBarang()) {
            return 'master.barang.index';
        }

        if ($this->canAccessCustomer()) {
            return 'master.customer.index';
        }

        if ($this->canAccessSupplier()) {
            return 'master.supplier.index';
        }

        if ($this->canAccessSatuan()) {
            return 'master.satuan.index';
        }

        if ($this->canAccessResep()) {
            return 'master.resep.index';
        }

        if ($this->canManageUsers()) {
            return 'admin.users.index';
        }

        return 'no-access';
    }
}
