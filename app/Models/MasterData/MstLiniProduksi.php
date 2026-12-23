<?php

namespace App\Models\MasterData;

use App\Models\Gudang\DatPakaiHdr;
use App\Models\Produksi\DatProduksiHdr;
use App\Traits\AuditableTrait;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MstLiniProduksi extends Model
{
    use HasFactory, AuditableTrait;

    protected $table = 'mst_lini_produksi';
    protected $primaryKey = 'lini_id';

    protected $fillable = [
        'lini_cd',
        'lini_nm',
        'kategori_lini',
        'tipe_batch',
        'keterangan',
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

    /**
     * Cek apakah nilai kategori_lini termasuk kategori Work In Progress (WIP).
     */
    public static function isWipCategory(?string $kategori): bool
    {
        return str_contains(strtoupper(trim((string) $kategori)), 'WIP');
    }

    /**
     * Cek apakah nilai kategori_lini termasuk kategori Finish Good (FG) / Packaging.
     */
    public static function isFgCategory(?string $kategori): bool
    {
        $k = strtoupper(trim((string) $kategori));
        if ($k === '') {
            return false;
        }
        return str_contains($k, 'FG') || str_contains($k, 'FINISH');
    }

    public function isWip(): bool
    {
        return static::isWipCategory($this->kategori_lini);
    }

    public function isFg(): bool
    {
        return static::isFgCategory($this->kategori_lini);
    }

    public function scopeOnlyWip($query)
    {
        return $query->where('kategori_lini', 'ILIKE', '%WIP%');
    }

    public function scopeOnlyFg($query)
    {
        return $query->where(function ($q) {
            $q->where('kategori_lini', 'ILIKE', '%FG%')
              ->orWhere('kategori_lini', 'ILIKE', '%FINISH%');
        });
    }

    /**
     * Single source of truth: tentukan apakah tujuan pemakaian / lini_id termasuk proses Packaging/FG.
     * Memprioritaskan kategori_lini dari Master Lini Produksi; fallback keyword hanya untuk data historis bebas.
     */
    public static function isPackagingTujuanName(?string $tujuan, ?int $liniId = null, ?self $loadedLini = null): bool
    {
        if ($loadedLini !== null) {
            return $loadedLini->isFg();
        }

        static $cacheById = null;
        static $cacheByKey = null;

        if ($cacheById === null) {
            $cacheById = [];
            $cacheByKey = [];
            $rows = static::query()
                ->orderByDesc('active_st')
                ->orderBy('deleted_st')
                ->orderBy('lini_id')
                ->get(['lini_id', 'lini_cd', 'lini_nm', 'kategori_lini']);

            foreach ($rows as $row) {
                $isFg = $row->isFg();
                $cacheById[(int) $row->lini_id] = $isFg;
                $nmKey = strtoupper(trim((string) $row->lini_nm));
                $cdKey = strtoupper(trim((string) $row->lini_cd));
                if ($nmKey !== '' && !array_key_exists($nmKey, $cacheByKey)) {
                    $cacheByKey[$nmKey] = $isFg;
                }
                if ($cdKey !== '' && !array_key_exists($cdKey, $cacheByKey)) {
                    $cacheByKey[$cdKey] = $isFg;
                }
            }
        }

        if ($liniId && isset($cacheById[$liniId])) {
            return $cacheById[$liniId];
        }

        $key = strtoupper(trim((string) $tujuan));
        if ($key !== '' && array_key_exists($key, $cacheByKey)) {
            return $cacheByKey[$key];
        }

        // Fallback khusus data historis / free-text yang tidak terdaftar di Master Lini Produksi
        return str_contains($key, 'PACKAGING')
            || str_contains($key, 'PENGEMASAN')
            || str_contains($key, 'PACKING');
    }

    /**
     * Terapkan filter SQL kategori WIP atau FG pada query DatPakaiHdr berdasarkan Master Lini Produksi.
     */
    public static function applyBppbCategoryScope($query, string $category)
    {
        $targetFg = strtoupper(trim($category)) === 'FG';
        $allLini = static::query()->get(['lini_id', 'lini_cd', 'lini_nm', 'kategori_lini']);

        $matchingIds = [];
        $matchingNames = [];
        $otherNames = [];

        foreach ($allLini as $lini) {
            $isFg = $lini->isFg();
            $nm = strtoupper(trim((string) $lini->lini_nm));
            $cd = strtoupper(trim((string) $lini->lini_cd));
            if ($isFg === $targetFg) {
                $matchingIds[] = (int) $lini->lini_id;
                if ($nm !== '') $matchingNames[] = $nm;
                if ($cd !== '') $matchingNames[] = $cd;
            } else {
                if ($nm !== '') $otherNames[] = $nm;
                if ($cd !== '') $otherNames[] = $cd;
            }
        }

        $matchingNames = array_values(array_unique($matchingNames));
        $otherNames = array_values(array_unique(array_diff($otherNames, $matchingNames)));

        if ($targetFg) {
            return $query->where(function ($q) use ($matchingIds, $matchingNames, $otherNames) {
                if (!empty($matchingIds)) {
                    $q->whereIn('lini_id', $matchingIds);
                } else {
                    $q->whereRaw('1 = 0');
                }
                if (!empty($matchingNames)) {
                    $q->orWhereIn(\Illuminate\Support\Facades\DB::raw("UPPER(TRIM(COALESCE(tujuan_pemakaian, '')))"), $matchingNames);
                }
                // Fallback data historis tanpa lini_id dan bukan nama lini WIP
                $q->orWhere(function ($hq) use ($otherNames) {
                    $hq->whereNull('lini_id')
                       ->where(function ($kw) {
                           $kw->where('tujuan_pemakaian', 'ILIKE', '%PACKAGING%')
                              ->orWhere('tujuan_pemakaian', 'ILIKE', '%PENGEMASAN%')
                              ->orWhere('tujuan_pemakaian', 'ILIKE', '%PACKING%');
                       });
                    if (!empty($otherNames)) {
                        $hq->whereNotIn(\Illuminate\Support\Facades\DB::raw("UPPER(TRIM(COALESCE(tujuan_pemakaian, '')))"), $otherNames);
                    }
                });
            });
        }

        // Target WIP
        return $query->where(function ($q) use ($matchingIds, $matchingNames, $otherNames) {
            if (!empty($matchingIds)) {
                $q->whereIn('lini_id', $matchingIds);
            } else {
                $q->whereRaw('1 = 0');
            }
            if (!empty($matchingNames)) {
                $q->orWhereIn(\Illuminate\Support\Facades\DB::raw("UPPER(TRIM(COALESCE(tujuan_pemakaian, '')))"), $matchingNames);
            }
            // Fallback data historis tanpa lini_id dan bukan nama/keyword FG
            $q->orWhere(function ($hq) use ($otherNames) {
                $hq->whereNull('lini_id')
                   ->where('tujuan_pemakaian', 'NOT ILIKE', '%PACKAGING%')
                   ->where('tujuan_pemakaian', 'NOT ILIKE', '%PENGEMASAN%')
                   ->where('tujuan_pemakaian', 'NOT ILIKE', '%PACKING%');
                if (!empty($otherNames)) {
                    $hq->whereNotIn(\Illuminate\Support\Facades\DB::raw("UPPER(TRIM(COALESCE(tujuan_pemakaian, '')))"), $otherNames);
                }
            });
        });
    }

    /**
     * Scope query untuk filter pencarian.
     */
    public function scopeSearch($query, ?string $term)
    {
        if (empty($term)) {
            return $query;
        }

        return $query->where(function ($q) use ($term) {
            $q->where('lini_cd', 'ILIKE', "%{$term}%")
              ->orWhere('lini_nm', 'ILIKE', "%{$term}%")
              ->orWhere('kategori_lini', 'ILIKE', "%{$term}%")
              ->orWhere('keterangan', 'ILIKE', "%{$term}%");
        });
    }

    /**
     * Daftar opsi filter Lini WIP aktif langsung dari Master Lini Produksi (menghormati isolasi per lini user jika ada).
     */
    public static function getWipFilterOptions(?\App\Models\User $user = null): array
    {
        $query = static::where('deleted_st', false)
            ->where('active_st', true)
            ->onlyWip();

        if ($user && $user->hasRestrictedLiniAccess()) {
            $allowedIds = $user->getAllowedLiniIds();
            if (!empty($allowedIds)) {
                $query->whereIn('lini_id', $allowedIds);
            } else {
                $query->whereRaw('1 = 0');
            }
        }

        return $query->orderBy('lini_id')
            ->get(['lini_id', 'lini_cd', 'lini_nm', 'tipe_batch'])
            ->map(fn (self $l) => [
                'lini_id'    => (int) $l->lini_id,
                'code'       => strtoupper(trim((string) $l->lini_cd)),
                'name'       => trim((string) $l->lini_nm),
                'tipe_batch' => strtoupper(trim((string) ($l->tipe_batch ?? 'REGULER'))),
            ])
            ->values()
            ->all();
    }

    /**
     * Validasi nilai filter lini terhadap Master Lini Produksi aktif (atau 'ALL').
     */
    public static function resolveRequestedLiniFilter(?string $requested, ?array $options = null, bool $allowAll = true): string
    {
        $raw = strtoupper(trim((string) $requested));
        $opts = $options ?? static::getWipFilterOptions();

        if ($raw !== '' && $raw !== 'ALL') {
            foreach ($opts as $opt) {
                if ($raw === $opt['code'] || $raw === strtoupper($opt['name'])) {
                    return $opt['code'];
                }
            }
        }

        if ($allowAll || count($opts) !== 1) {
            return 'ALL';
        }

        return $opts[0]['code'];
    }

    /**
     * Terapkan filter SQL isolasi akses lini pada query DatProduksiHdr jika user memiliki pembatasan lini.
     */
    public static function applyUserLiniScope($query, ?\App\Models\User $user = null)
    {
        if (!$user || !$user->hasRestrictedLiniAccess()) {
            return $query;
        }

        $allowedIds = $user->getAllowedLiniIds();
        if (empty($allowedIds)) {
            return $query->whereRaw('1 = 0');
        }

        $allowedLinis = static::whereIn('lini_id', $allowedIds)->get(['lini_id', 'lini_cd', 'lini_nm']);
        $allowedNames = [];
        foreach ($allowedLinis as $l) {
            $cd = strtoupper(trim((string) $l->lini_cd));
            $nm = strtoupper(trim((string) $l->lini_nm));
            if ($cd !== '') $allowedNames[] = $cd;
            if ($nm !== '') $allowedNames[] = $nm;
        }
        $allowedNames = array_values(array_unique($allowedNames));

        return $query->where(function ($q) use ($allowedIds, $allowedNames) {
            $q->whereIn('lini_id', $allowedIds);
            if (!empty($allowedNames)) {
                $q->orWhereIn(\Illuminate\Support\Facades\DB::raw("UPPER(TRIM(COALESCE(lini_produksi, '')))"), $allowedNames);
            }
        });
    }

    /**
     * Cocokkan sebuah record produksi (DatProduksiHdr) terhadap kode lini dari Master Lini Produksi.
     */
    public static function matchesLiniFilter($record, string $liniCode, ?array $options = null): bool
    {
        $norm = strtoupper(trim($liniCode));
        if ($norm === '' || $norm === 'ALL') {
            return true;
        }

        $opts = $options ?? static::getWipFilterOptions();
        $matchedOpt = collect($opts)->firstWhere('code', $norm);

        if ($matchedOpt && !empty($record->lini_id)) {
            return (int) $record->lini_id === (int) $matchedOpt['lini_id'];
        }

        $recLini = strtoupper(trim((string) ($record->lini_produksi ?? '')));
        if ($recLini !== '') {
            if ($recLini === $norm || str_contains($recLini, $norm)) {
                return true;
            }
            if ($matchedOpt && $recLini === strtoupper($matchedOpt['name'])) {
                return true;
            }
        }

        if ($matchedOpt && $matchedOpt['tipe_batch'] === 'IFM') {
            return str_contains($recLini, 'IFM') || str_contains($recLini, 'IFL') || str_contains($recLini, 'INDOFOOD');
        }

        return false;
    }

    public function produksiHeaders(): HasMany
    {
        return $this->hasMany(DatProduksiHdr::class, 'lini_id', 'lini_id');
    }

    public function pemakaianHeaders(): HasMany
    {
        return $this->hasMany(DatPakaiHdr::class, 'lini_id', 'lini_id');
    }
}
