<?php

namespace App\Models\MasterData;

use App\Traits\AuditableTrait;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MstGudang extends Model
{
    use HasFactory, AuditableTrait;

    protected $table = 'mst_gudang';
    protected $primaryKey = 'gudang_id';

    protected $fillable = [
        'gudang_cd',
        'gudang_nm',
        'tipe_gudang_cd',
        'entity_cd',
        'alamat_txt',
        'telepon',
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

    /**
     * Nama tampilan lengkap dengan status/jenis entitas (Pusat / Cabang / Anak Perusahaan)
     */
    public function getDisplayNameAttribute(): string
    {
        if (!empty($this->tipe_gudang_cd)) {
            return "{$this->gudang_nm} ({$this->tipe_gudang_cd})";
        }
        return $this->gudang_nm;
    }

    /**
     * Normalisasi kode filter pabrik/entitas (mendukung alias historis & kode entitas baru dari Master).
     */
    public static function normalizeFilterCode(?string $raw): string
    {
        $code = strtoupper(trim((string) $raw));
        if ($code === '' || in_array($code, ['MFI', 'BARAT', 'MFI-CBG', 'MFI-PST'], true)) {
            return 'MFI';
        }
        if (in_array($code, ['BMB', 'CV-BMB', 'BAHTERA', 'TIMUR'], true)) {
            return 'BMB';
        }
        return $code;
    }

    /**
     * Resolusi kode filter untuk satu baris Master Perusahaan / Gudang.
     */
    public static function resolveEntityFilterCode(self $gudang): string
    {
        $ent = strtoupper(trim((string) ($gudang->entity_cd ?? '')));
        if ($ent !== '') {
            return static::normalizeFilterCode($ent);
        }

        $cd = strtoupper(trim((string) ($gudang->gudang_cd ?? '')));
        $nm = strtoupper(trim((string) ($gudang->gudang_nm ?? '')));
        if (str_contains($cd, 'BMB') || str_contains($nm, 'BAHTERA')) {
            return 'BMB';
        }
        if ($cd === 'MFI' || str_starts_with($cd, 'MFI-') || str_contains($nm, 'MIRASA')) {
            return 'MFI';
        }
        if (str_starts_with($cd, 'GDG-') || ($gudang->deleted_st && !$gudang->active_st)) {
            return 'MFI';
        }

        return $cd !== '' ? $cd : ('GDG-' . $gudang->gudang_id);
    }

    /**
     * Resolusi kode entitas dari dokumen transaksi (Produksi / Packaging) beserta relasi gudangnya.
     */
    public static function resolveRecordFilterCode(?string $lokasiPabrik, ?self $gudang = null): string
    {
        if ($gudang) {
            $ent = strtoupper(trim((string) ($gudang->entity_cd ?? '')));
            if ($ent !== '') {
                return static::normalizeFilterCode($ent);
            }
            if (!$gudang->deleted_st && $gudang->active_st) {
                return static::resolveEntityFilterCode($gudang);
            }
        }

        $lok = strtoupper(trim((string) $lokasiPabrik));
        if ($lok !== '') {
            return static::normalizeFilterCode($lok);
        }

        return $gudang ? static::resolveEntityFilterCode($gudang) : 'MFI';
    }

    /**
     * Daftar opsi dropdown filter entitas aktif langsung dari Master Perusahaan (mst_gudang).
     *
     * @return array<int, array{code: string, name: string, label: string, gudang_id: int}>
     */
    public static function getEntityFilterOptions(?\App\Models\User $user = null): array
    {
        if ($user) {
            $list = $user->getAllowedGudangList();
            if ($list->isEmpty()) {
                if (!$user->isSuperAdmin()) {
                    return [];
                }
                $list = static::active()->orderBy('gudang_id')->get();
            }
        } else {
            $list = static::active()->orderBy('gudang_id')->get();
        }

        $sorted = $list->sortBy(function (self $g) {
            $code = static::resolveEntityFilterCode($g);
            if ($code === 'MFI') {
                return '0_' . str_pad((string) $g->gudang_id, 6, '0', STR_PAD_LEFT);
            }
            if ($code === 'BMB') {
                return '1_' . str_pad((string) $g->gudang_id, 6, '0', STR_PAD_LEFT);
            }
            return '2_' . str_pad((string) $g->gudang_id, 6, '0', STR_PAD_LEFT);
        })->values();

        $options = [];
        $seen = [];
        foreach ($sorted as $g) {
            $code = static::resolveEntityFilterCode($g);
            if (isset($seen[$code])) {
                continue;
            }
            $seen[$code] = true;
            $name = trim((string) $g->gudang_nm);
            $label = str_contains(strtoupper($name), "({$code})") ? $name : "{$name} ({$code})";
            $options[] = [
                'code'      => $code,
                'name'      => $name,
                'label'     => $label,
                'gudang_id' => (int) $g->gudang_id,
            ];
        }

        return $options;
    }

    /**
     * Validasi nilai request parameter pabrik terhadap daftar entitas aktif Master Perusahaan.
     */
    public static function resolveRequestedEntityFilter(?string $requested, array $options, bool $allowAll = false): string
    {
        $raw = strtoupper(trim((string) $requested));
        if ($allowAll && $raw === 'ALL') {
            return 'ALL';
        }

        $validCodes = array_column($options, 'code');
        if ($raw !== '') {
            $norm = static::normalizeFilterCode($raw);
            if (in_array($norm, $validCodes, true)) {
                return $norm;
            }
            if (in_array($raw, $validCodes, true)) {
                return $raw;
            }
        }

        if (in_array('MFI', $validCodes, true)) {
            return 'MFI';
        }

        return $validCodes[0] ?? 'MFI';
    }

    /**
     * Ambil daftar ID gudang aktif yang diizinkan untuk penjualan / cek stok (mengikuti isolasi user).
     */
    public static function getSellableGudangIds(?\App\Models\User $user = null): array
    {
        if ($user) {
            $ids = $user->getAllowedGudangIds();
            if (!$user->isSuperAdmin()) {
                return $ids;
            }
            if (!empty($ids)) {
                return $ids;
            }
        }

        return static::active()
            ->orderBy('gudang_id')
            ->pluck('gudang_id')
            ->map(fn ($v) => (int) $v)
            ->toArray();
    }

    /**
     * Ambil default gudang_id secara dinamis dari hak akses user atau Master Gudang aktif.
     */
    public static function resolveDefaultGudangId(?\App\Models\User $user = null, $gudangList = null): ?int
    {
        if ($user && !$user->isSuperAdmin()) {
            $list = $gudangList ?? $user->getAllowedGudangList();
            if ($list->isEmpty()) {
                return null;
            }
        } else {
            $list = $gudangList ?? ($user ? $user->getAllowedGudangList() : static::active()->orderBy('gudang_id')->get());
            if ($list->isEmpty()) {
                $list = static::active()->orderBy('gudang_id')->get();
            }
        }

        if ($user && !empty($user->gudang_id)) {
            $primary = $list->firstWhere('gudang_id', (int) $user->gudang_id);
            if ($primary) {
                return (int) $primary->gudang_id;
            }
        }

        $firstId = $list->first()?->gudang_id;
        return $firstId ? (int) $firstId : null;
    }

    /**
     * Terapkan filter SQL entitas pabrik secara dinamis pada query DatProduksiHdr.
     */
    public static function applyProduksiEntityScope($query, ?string $entityCode)
    {
        $raw = strtoupper(trim((string) $entityCode));
        if ($raw === '' || $raw === 'ALL') {
            return $query;
        }

        $code = static::normalizeFilterCode($raw);
        $allGudangs = static::query()->get(['gudang_id', 'gudang_cd', 'gudang_nm', 'entity_cd', 'active_st', 'deleted_st']);

        $matchingGudangIds = [];
        $otherEntityGudangIds = [];
        foreach ($allGudangs as $g) {
            $gCode = static::resolveEntityFilterCode($g);
            if ($gCode === $code) {
                $matchingGudangIds[] = (int) $g->gudang_id;
            } elseif ((!$g->deleted_st && $g->active_st) || !empty($g->entity_cd)) {
                $otherEntityGudangIds[] = (int) $g->gudang_id;
            }
        }

        if ($code === 'MFI') {
            return $query->where(function ($q) use ($matchingGudangIds, $otherEntityGudangIds) {
                $q->whereIn(\Illuminate\Support\Facades\DB::raw("UPPER(TRIM(COALESCE(lokasi_pabrik, '')))"), ['MFI', 'BARAT'])
                  ->orWhere(function ($sq) use ($otherEntityGudangIds) {
                      $sq->whereRaw("TRIM(COALESCE(lokasi_pabrik, '')) = ''");
                      if (!empty($otherEntityGudangIds)) {
                          $sq->where(function ($wq) use ($otherEntityGudangIds) {
                              $wq->whereNull('gudang_id')->orWhereNotIn('gudang_id', $otherEntityGudangIds);
                          });
                      }
                  });
                if (!empty($matchingGudangIds)) {
                    $q->orWhere(function ($gq) use ($matchingGudangIds) {
                        $gq->whereIn('gudang_id', $matchingGudangIds)
                           ->whereIn(\Illuminate\Support\Facades\DB::raw("UPPER(TRIM(COALESCE(lokasi_pabrik, '')))"), ['', 'MFI', 'BARAT']);
                    });
                }
            });
        }

        if ($code === 'BMB') {
            return $query->where(function ($q) use ($matchingGudangIds) {
                $q->whereIn(\Illuminate\Support\Facades\DB::raw("UPPER(TRIM(COALESCE(lokasi_pabrik, '')))"), ['BMB', 'TIMUR', 'CV-BMB', 'BAHTERA']);
                if (!empty($matchingGudangIds)) {
                    $q->orWhereIn('gudang_id', $matchingGudangIds);
                }
            });
        }

        return $query->where(function ($q) use ($code, $matchingGudangIds) {
            $q->whereRaw("UPPER(TRIM(COALESCE(lokasi_pabrik, ''))) = ?", [$code]);
            if (!empty($matchingGudangIds)) {
                $q->orWhereIn('gudang_id', $matchingGudangIds);
            }
        });
    }

    /**
     * Daftar seluruh gudang_id yang berafiliasi dengan suatu kode entitas pabrik.
     *
     * @return array<int, int>
     */
    public static function getEntityGudangIds(?string $entityCode): array
    {
        $raw = strtoupper(trim((string) $entityCode));
        if ($raw === '' || $raw === 'ALL') {
            return static::query()->pluck('gudang_id')->map(fn ($id) => (int) $id)->all();
        }

        $code = static::normalizeFilterCode($raw);
        $allGudangs = static::query()->get(['gudang_id', 'gudang_cd', 'gudang_nm', 'entity_cd', 'active_st', 'deleted_st']);

        $ids = [];
        foreach ($allGudangs as $g) {
            if (static::resolveEntityFilterCode($g) === $code) {
                $ids[] = (int) $g->gudang_id;
            }
        }

        return $ids;
    }

    /**
     * Resolusi gudang_id aktif utama di Master Perusahaan berdasarkan kode entitas atau objek/ID gudang.
     */
    public static function resolveEntityPrimaryGudangId(int|string|self|null $entityOrGudang, $allowedGudangs = null): ?int
    {
        $list = $allowedGudangs ?: static::where('deleted_st', false)->where('active_st', true)->orderBy('gudang_id')->get();
        if ($list instanceof \Illuminate\Database\Eloquent\Builder) {
            $list = $list->get();
        }

        if ($entityOrGudang instanceof self) {
            if (!$entityOrGudang->deleted_st && $entityOrGudang->active_st) {
                return (int) $entityOrGudang->gudang_id;
            }
            $code = static::resolveEntityFilterCode($entityOrGudang);
        } elseif (is_int($entityOrGudang) || (is_string($entityOrGudang) && ctype_digit(trim($entityOrGudang)))) {
            $gId = (int) $entityOrGudang;
            $foundActive = collect($list)->first(fn ($g) => (int) $g->gudang_id === $gId);
            if ($foundActive) {
                return (int) $foundActive->gudang_id;
            }
            $dbGdg = static::find($gId);
            $code = $dbGdg ? static::resolveEntityFilterCode($dbGdg) : 'MFI';
        } else {
            $raw = strtoupper(trim((string) $entityOrGudang));
            $code = ($raw === '' || $raw === 'ALL') ? 'MFI' : static::normalizeFilterCode($raw);
        }

        $matched = collect($list)->first(fn (self $g) => static::resolveEntityFilterCode($g) === $code);
        if ($matched) {
            return (int) $matched->gudang_id;
        }

        $first = collect($list)->first();
        return $first ? (int) $first->gudang_id : null;
    }

    /**
     * Resolusi kode entitas dari dokumen Pengemasan Barang Jadi (DatPackagingHdr).
     */
    public static function resolvePackagingEntityCode($packagingHdr): string
    {
        if (!$packagingHdr) {
            return 'MFI';
        }

        $gdg = $packagingHdr->relationLoaded('gudang') ? $packagingHdr->gudang : ($packagingHdr->gudang_id ? static::find($packagingHdr->gudang_id) : null);
        if ($gdg) {
            $cd = strtoupper(trim((string) ($gdg->gudang_cd ?? '')));
            $isLegacyGeneric = str_starts_with($cd, 'GDG-') && empty($gdg->entity_cd) && ($gdg->deleted_st || !$gdg->active_st);
            if (!$isLegacyGeneric) {
                return static::resolveEntityFilterCode($gdg);
            }
        }

        $packNo = strtoupper(trim((string) ($packagingHdr->pack_no ?? '')));
        if (preg_match('#^[0-9]+/PCK/([A-Z0-9_-]+)/#', $packNo, $m)) {
            return static::normalizeFilterCode($m[1]);
        }

        $prod = $packagingHdr->relationLoaded('produksi') ? $packagingHdr->produksi : null;
        if ($prod) {
            return static::resolveRecordFilterCode($prod->lokasi_pabrik ?? null, $gdg);
        }

        return $gdg ? static::resolveEntityFilterCode($gdg) : 'MFI';
    }

    /**
     * Terapkan filter SQL entitas pabrik secara dinamis pada query DatPackagingHdr.
     */
    public static function applyPackagingEntityScope($query, ?string $entityCode)
    {
        $raw = strtoupper(trim((string) $entityCode));
        if ($raw === '' || $raw === 'ALL') {
            return $query;
        }

        $code = static::normalizeFilterCode($raw);
        $allGudangs = static::query()->get(['gudang_id', 'gudang_cd', 'gudang_nm', 'entity_cd', 'active_st', 'deleted_st']);

        $explicitMatchingIds = [];
        $legacyGenericIds = [];
        $otherExplicitIds = [];

        foreach ($allGudangs as $g) {
            $cd = strtoupper(trim((string) ($g->gudang_cd ?? '')));
            $isLegacyGeneric = str_starts_with($cd, 'GDG-') && empty($g->entity_cd) && ($g->deleted_st || !$g->active_st);
            if ($isLegacyGeneric) {
                $legacyGenericIds[] = (int) $g->gudang_id;
                continue;
            }

            $gCode = static::resolveEntityFilterCode($g);
            if ($gCode === $code) {
                $explicitMatchingIds[] = (int) $g->gudang_id;
            } else {
                $otherExplicitIds[] = (int) $g->gudang_id;
            }
        }

        if ($code === 'MFI') {
            return $query->where(function ($q) use ($explicitMatchingIds, $legacyGenericIds, $otherExplicitIds) {
                if (!empty($explicitMatchingIds)) {
                    $q->whereIn('gudang_id', $explicitMatchingIds);
                }
                $q->orWhere(function ($sq) use ($legacyGenericIds, $otherExplicitIds) {
                    $sq->where(function ($gq) use ($legacyGenericIds, $otherExplicitIds) {
                        $gq->whereNull('gudang_id');
                        if (!empty($legacyGenericIds)) {
                            $gq->orWhereIn('gudang_id', $legacyGenericIds);
                        }
                        if (!empty($otherExplicitIds)) {
                            $gq->whereNotIn('gudang_id', $otherExplicitIds);
                        }
                    })->where(function ($pq) {
                        $pq->whereNull('produksi_id')
                           ->orWhereHas('produksi', fn ($prodQ) => static::applyProduksiEntityScope($prodQ, 'MFI'));
                    });
                });
            });
        }

        return $query->where(function ($q) use ($code, $explicitMatchingIds, $legacyGenericIds) {
            if (!empty($explicitMatchingIds)) {
                $q->whereIn('gudang_id', $explicitMatchingIds);
            } else {
                $q->whereRaw('1 = 0');
            }
            $q->orWhere(function ($sq) use ($code, $legacyGenericIds) {
                $sq->where(function ($gq) use ($legacyGenericIds) {
                    $gq->whereNull('gudang_id');
                    if (!empty($legacyGenericIds)) {
                        $gq->orWhereIn('gudang_id', $legacyGenericIds);
                    }
                })->whereHas('produksi', fn ($prodQ) => static::applyProduksiEntityScope($prodQ, $code));
            });
        });
    }
}
