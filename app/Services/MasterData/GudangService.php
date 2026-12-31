<?php

namespace App\Services\MasterData;

use App\Models\MasterData\MstGudang;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class GudangService
{
    public function getAllPaginated(
        int $perPage = 15,
        ?string $search = null,
        ?\App\Models\User $user = null,
        ?string $tipe = null
    ): LengthAwarePaginator {
        $query = MstGudang::active();

        // Filter berdasarkan gudang yang diizinkan untuk user
        if ($user && !$user->isSuperAdmin()) {
            $allowedGudangIds = $user->getAllowedGudangIds();
            if (empty($allowedGudangIds)) {
                // User tidak punya akses ke gudang apapun, return empty
                return collect()->paginate($perPage);
            }
            $query->whereIn('gudang_id', $allowedGudangIds);
        }

        if (!empty($tipe)) {
            if (strcasecmp($tipe, 'Pusat') === 0) {
                $query->where(function ($q) {
                    $q->where('tipe_gudang_cd', 'ILIKE', 'Pusat')
                      ->orWhereNull('tipe_gudang_cd')
                      ->orWhere('tipe_gudang_cd', '');
                });
            } else {
                $query->where('tipe_gudang_cd', 'ILIKE', $tipe);
            }
        }

        if (!empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('gudang_cd', 'ILIKE', "%{$search}%")
                  ->orWhere('gudang_nm', 'ILIKE', "%{$search}%")
                  ->orWhere('entity_cd', 'ILIKE', "%{$search}%")
                  ->orWhere('tipe_gudang_cd', 'ILIKE', "%{$search}%")
                  ->orWhere('alamat_txt', 'ILIKE', "%{$search}%");
            });
        }

        return $query->orderBy('gudang_id', 'asc')->paginate($perPage);
    }

    /**
     * Mengambil seluruh data perusahaan/entitas sesuai filter & hak akses untuk Export Excel.
     */
    public function getAllForExport(
        ?string $search = null,
        ?\App\Models\User $user = null,
        ?string $tipe = null
    ): \Illuminate\Database\Eloquent\Collection {
        $query = MstGudang::active();

        if ($user && !$user->isSuperAdmin()) {
            $allowedGudangIds = $user->getAllowedGudangIds();
            if (empty($allowedGudangIds)) {
                return new \Illuminate\Database\Eloquent\Collection();
            }
            $query->whereIn('gudang_id', $allowedGudangIds);
        }

        if (!empty($tipe)) {
            if (strcasecmp($tipe, 'Pusat') === 0) {
                $query->where(function ($q) {
                    $q->where('tipe_gudang_cd', 'ILIKE', 'Pusat')
                      ->orWhereNull('tipe_gudang_cd')
                      ->orWhere('tipe_gudang_cd', '');
                });
            } else {
                $query->where('tipe_gudang_cd', 'ILIKE', $tipe);
            }
        }

        if (!empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('gudang_cd', 'ILIKE', "%{$search}%")
                  ->orWhere('gudang_nm', 'ILIKE', "%{$search}%")
                  ->orWhere('entity_cd', 'ILIKE', "%{$search}%")
                  ->orWhere('tipe_gudang_cd', 'ILIKE', "%{$search}%")
                  ->orWhere('alamat_txt', 'ILIKE', "%{$search}%");
            });
        }

        return $query->orderBy('gudang_id', 'asc')->get();
    }

    /**
     * Menghitung ringkasan KPI riil dari master perusahaan/entitas sesuai hak akses user.
     */
    public function getKpiStats(?\App\Models\User $user = null): array
    {
        $query = MstGudang::active()->select(['tipe_gudang_cd']);

        if ($user && !$user->isSuperAdmin()) {
            $allowedGudangIds = $user->getAllowedGudangIds();
            if (empty($allowedGudangIds)) {
                return ['total' => 0, 'pusat' => 0, 'cabang' => 0, 'anak' => 0];
            }
            $query->whereIn('gudang_id', $allowedGudangIds);
        }

        $all = $query->get();

        $total = $all->count();
        $pusat = $all->filter(function ($row) {
            $t = trim((string) $row->tipe_gudang_cd);
            return $t === '' || strcasecmp($t, 'Pusat') === 0;
        })->count();
        $cabang = $all->filter(fn ($row) => strcasecmp(trim((string) $row->tipe_gudang_cd), 'Cabang') === 0)->count();
        $anak = $all->filter(fn ($row) => strcasecmp(trim((string) $row->tipe_gudang_cd), 'Anak Perusahaan') === 0)->count();

        return compact('total', 'pusat', 'cabang', 'anak');
    }

    /**
     * Ambil daftar kode entitas unik yang sudah terdaftar beserta contoh nama perusahaannya.
     *
     * @return array<int, array{entity_cd: string, company_nm: string, label: string}>
     */
    public function getExistingEntities(?\App\Models\User $user = null): array
    {
        $query = MstGudang::active();

        if ($user && !$user->isSuperAdmin()) {
            $allowedGudangIds = $user->getAllowedGudangIds();
            if (empty($allowedGudangIds)) {
                return [];
            }
            $query->whereIn('gudang_id', $allowedGudangIds);
        }

        $rows = $query->orderBy('gudang_id', 'asc')->get();

        $grouped = [];
        foreach ($rows as $row) {
            $code = $this->normalizeEntityCode($row->entity_cd);
            if ($code === '') {
                $code = MstGudang::resolveEntityFilterCode($row);
            }
            if ($code === '') {
                continue;
            }

            $isPusat = trim((string) $row->tipe_gudang_cd) === ''
                || strcasecmp(trim((string) $row->tipe_gudang_cd), 'Pusat') === 0;

            if (!isset($grouped[$code])) {
                $grouped[$code] = [
                    'entity_cd'  => $code,
                    'company_nm' => trim((string) $row->gudang_nm),
                    'is_pusat'   => $isPusat,
                ];
            } elseif (!$grouped[$code]['is_pusat'] && $isPusat) {
                $grouped[$code]['company_nm'] = trim((string) $row->gudang_nm);
                $grouped[$code]['is_pusat'] = true;
            }
        }

        uasort($grouped, function (array $a, array $b) {
            $priority = static fn (string $cd): int => match ($cd) {
                'MFI'   => 0,
                'BMB'   => 1,
                default => 2,
            };
            $pa = $priority($a['entity_cd']);
            $pb = $priority($b['entity_cd']);
            if ($pa !== $pb) {
                return $pa <=> $pb;
            }
            return strcmp($a['entity_cd'], $b['entity_cd']);
        });

        $result = [];
        foreach ($grouped as $item) {
            $result[] = [
                'entity_cd'  => $item['entity_cd'],
                'company_nm' => $item['company_nm'],
                'label'      => "{$item['entity_cd']} — {$item['company_nm']}",
            ];
        }

        return $result;
    }

    public function getById(int $id, ?\App\Models\User $user = null): MstGudang
    {
        // Check apakah user punya akses ke gudang ini
        if ($user && !$user->isSuperAdmin()) {
            if (!$user->canAccessGudang($id)) {
                abort(403, 'Anda tidak memiliki hak akses ke gudang ini.');
            }
        }

        return MstGudang::where('gudang_id', $id)->firstOrFail();
    }

    public function store(array $data): MstGudang
    {
        return DB::transaction(function () use ($data) {
            $data['entity_cd'] = $this->resolveEntityCodeForSave($data);
            return MstGudang::create($data);
        });
    }

    public function update(int $id, array $data, ?\App\Models\User $user = null): MstGudang
    {
        // Check apakah user punya akses ke gudang ini
        if ($user && !$user->isSuperAdmin()) {
            if (!$user->canAccessGudang($id)) {
                abort(403, 'Anda tidak memiliki hak akses untuk mengedit gudang ini.');
            }
        }

        return DB::transaction(function () use ($id, $data) {
            $gudang = MstGudang::findOrFail($id);
            $data['entity_cd'] = $this->resolveEntityCodeForSave($data, $gudang);
            $gudang->update($data);
            return $gudang->fresh();
        });
    }

    private function normalizeEntityCode(?string $raw): string
    {
        $clean = preg_replace('/[^A-Z0-9]/', '', strtoupper(trim((string) $raw)));
        return substr((string) $clean, 0, 20);
    }

    private function resolveEntityCodeForSave(array $data, ?MstGudang $existing = null): string
    {
        if (array_key_exists('entity_cd', $data)) {
            $normalized = $this->normalizeEntityCode($data['entity_cd']);
            if ($normalized !== '') {
                return $normalized;
            }
        } elseif ($existing !== null) {
            $existingCode = $this->normalizeEntityCode($existing->entity_cd);
            if ($existingCode !== '') {
                return $existingCode;
            }
        }

        $tipe = trim((string) ($data['tipe_gudang_cd'] ?? $existing?->tipe_gudang_cd ?? ''));
        if (strcasecmp($tipe, 'Cabang') === 0) {
            $pusat = MstGudang::active()
                ->where(function ($q) {
                    $q->where('tipe_gudang_cd', 'ILIKE', 'Pusat')
                      ->orWhereNull('tipe_gudang_cd')
                      ->orWhere('tipe_gudang_cd', '');
                })
                ->whereNotNull('entity_cd')
                ->where('entity_cd', '!=', '')
                ->orderBy('gudang_id', 'asc')
                ->first();

            if ($pusat) {
                $pusatCode = $this->normalizeEntityCode($pusat->entity_cd);
                if ($pusatCode !== '') {
                    return $pusatCode;
                }
            }
        }

        $name = (string) ($data['gudang_nm'] ?? $existing?->gudang_nm ?? '');
        $code = (string) ($data['gudang_cd'] ?? $existing?->gudang_cd ?? '');

        return $this->generateUniqueEntityInitials($name, $code, $existing?->gudang_id);
    }

    private function generateUniqueEntityInitials(string $gudangNm, string $gudangCd, ?int $ignoreGudangId = null): string
    {
        $cleanedName = preg_replace('/\b(PT|CV|UD|FA|PD|PERUM|YAYASAN|KOPERASI)\b/i', ' ', $gudangNm);
        preg_match_all('/[A-Z0-9]+/', strtoupper((string) $cleanedName), $matches);
        $words = $matches[0] ?? [];

        $base = '';
        if (count($words) >= 2) {
            foreach (array_slice($words, 0, 5) as $word) {
                $base .= $word[0];
            }
        } elseif (count($words) === 1) {
            $base = substr($words[0], 0, 4);
        }

        if ($base === '') {
            $base = substr($this->normalizeEntityCode($gudangCd), 0, 6);
        }
        if ($base === '') {
            $base = 'ENT';
        }

        $base = substr($base, 0, 20);
        $candidate = $base;
        $suffix = 2;

        while ($this->entityCodeExists($candidate, $ignoreGudangId)) {
            $suffixStr = (string) $suffix;
            $candidate = substr($base, 0, 20 - strlen($suffixStr)) . $suffixStr;
            $suffix++;
        }

        return $candidate;
    }

    private function entityCodeExists(string $entityCd, ?int $ignoreGudangId = null): bool
    {
        $query = MstGudang::active()->where('entity_cd', $entityCd);
        if ($ignoreGudangId !== null) {
            $query->where('gudang_id', '!=', $ignoreGudangId);
        }
        return $query->exists();
    }

    public function delete(int $id, ?\App\Models\User $user = null): bool
    {
        // Check apakah user punya akses ke gudang ini
        if ($user && !$user->isSuperAdmin()) {
            if (!$user->canAccessGudang($id)) {
                abort(403, 'Anda tidak memiliki hak akses untuk menghapus gudang ini.');
            }
        }

        return DB::transaction(function () use ($id) {
            $gudang = MstGudang::findOrFail($id);
            $userId = Auth::id() ?? 'SYSTEM';

            return $gudang->update([
                'deleted_st' => true,
                'active_st'  => false,
                'deleted_at' => now(),
                'deleted_by' => (string) $userId,
            ]);
        });
    }
}
