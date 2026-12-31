<?php

namespace App\Services\MasterData;

use App\Models\MasterData\MstJenisSupplier;
use App\Models\MasterData\MstSupplier;
use App\Models\MasterData\MstSupplierAuditLog;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class SupplierService
{
    public function getAllPaginated(int $perPage = 15, ?string $search = null, array $filters = []): LengthAwarePaginator
    {
        return $this->filteredQuery($search, $filters)
            ->orderBy('supplier_nm', 'asc')
            ->orderBy('supplier_id', 'asc')
            ->paginate($perPage);
    }

    public function filteredQuery(?string $search = null, array $filters = []): Builder
    {
        $status = strtolower(trim((string) ($filters['status'] ?? 'aktif')));

        $query = MstSupplier::query()
            ->where('deleted_st', false)
            ->with('jenisSupplier');

        if ($status === 'nonaktif') {
            $query->where('active_st', false);
        } elseif ($status !== 'semua') {
            $query->where('active_st', true);
        }

        foreach (['jenis' => 'jenis_supplier_id', 'kota' => 'kota_nm', 'top' => 'top_hari'] as $key => $column) {
            if (($filters[$key] ?? '') !== '' && $filters[$key] !== null) {
                $query->where($column, $filters[$key]);
            }
        }

        if (!empty($search)) {
            $term = trim($search);
            $query->where(function ($q) use ($term) {
                $q->where('supplier_cd', 'ILIKE', "%{$term}%")
                    ->orWhere('supplier_nm', 'ILIKE', "%{$term}%")
                    ->orWhere('kontak_no', 'ILIKE', "%{$term}%")
                    ->orWhere('email', 'ILIKE', "%{$term}%")
                    ->orWhere('kota_nm', 'ILIKE', "%{$term}%")
                    ->orWhere('cp_nm', 'ILIKE', "%{$term}%");
            });
        }

        return $query;
    }

    public function getMetrics(): array
    {
        $base = MstSupplier::query()
            ->where('deleted_st', false)
            ->where('active_st', true);

        $totalAktif = (clone $base)->count();

        $bahanBaku = (clone $base)
            ->whereHas('jenisSupplier', function (Builder $q) {
                $q->whereIn(DB::raw('UPPER(TRIM(jenis_supplier_cd))'), ['RAW', 'SKG', 'BB'])
                    ->orWhere('jenis_supplier_nm', 'ILIKE', '%bahan baku%')
                    ->orWhere('jenis_supplier_nm', 'ILIKE', '%petani%')
                    ->orWhere('jenis_supplier_nm', 'ILIKE', '%singkong%');
            })
            ->count();

        $pendukungJasa = max(0, $totalAktif - $bahanBaku);
        $avgTop = round((float) ((clone $base)->avg('top_hari') ?? 0), 1);

        return [
            'total_aktif'    => $totalAktif,
            'bahan_baku'     => $bahanBaku,
            'pendukung_jasa' => $pendukungJasa,
            'avg_top'        => $avgTop,
        ];
    }

    public function getById(int $id): MstSupplier
    {
        return MstSupplier::where('deleted_st', false)
            ->where('supplier_id', $id)
            ->firstOrFail();
    }

    public function store(array $data): MstSupplier
    {
        return DB::transaction(function () use ($data) {
            $payload = $this->normalizePayload($data);
            $payload['top_hari'] = $payload['top_hari'] ?? 14;
            $payload['active_st'] = array_key_exists('active_st', $payload) ? (bool) $payload['active_st'] : true;

            $supplier = MstSupplier::create($payload);

            $this->recordAuditLog(
                $supplier->supplier_id,
                'CREATE',
                "Supplier {$supplier->supplier_cd} ({$supplier->supplier_nm}) ditambahkan."
            );

            return $supplier;
        });
    }

    /**
     * Smart Update: hanya simpan ke database jika ada kolom yang benar-benar berubah.
     *
     * @return array{updated: bool, changed_fields: array<int, string>, supplier: MstSupplier}
     */
    public function update(int $id, array $data): array
    {
        $supplier = MstSupplier::where('deleted_st', false)->findOrFail($id);
        $payload = $this->normalizePayload($data, $supplier);

        $supplier->fill($payload);
        $dirty = $supplier->getDirty();

        if (empty($dirty)) {
            return [
                'updated'        => false,
                'changed_fields' => [],
                'supplier'       => $supplier,
            ];
        }

        return DB::transaction(function () use ($supplier, $dirty) {
            $perubahan = $this->buildChangesPayload($supplier, $dirty);
            $supplier->save();

            if (!empty($perubahan)) {
                $this->recordAuditLog(
                    $supplier->supplier_id,
                    'UPDATE',
                    "Data supplier {$supplier->supplier_cd} diperbarui (" . count($perubahan) . ' kolom).',
                    $perubahan
                );
            }

            return [
                'updated'        => true,
                'changed_fields' => array_keys($dirty),
                'supplier'       => $supplier->fresh('jenisSupplier'),
            ];
        });
    }

    public function toggleStatus(int $id): MstSupplier
    {
        return DB::transaction(function () use ($id) {
            $supplier = MstSupplier::where('deleted_st', false)->findOrFail($id);
            $oldStatus = (bool) $supplier->active_st;
            $newStatus = !$oldStatus;
            $userId = Auth::id() ?? 'SYSTEM';

            $supplier->active_st = $newStatus;
            $supplier->updated_by = (string) $userId;
            $supplier->updated_at = now();
            $supplier->save();

            $oldLabel = $oldStatus ? 'Aktif' : 'Nonaktif';
            $newLabel = $newStatus ? 'Aktif' : 'Nonaktif';

            $this->recordAuditLog(
                $supplier->supplier_id,
                'UPDATE',
                "Status supplier {$supplier->supplier_cd} ({$supplier->supplier_nm}) diubah dari {$oldLabel} menjadi {$newLabel}.",
                [
                    'active_st' => [
                        'label' => 'Status Aktif',
                        'lama'  => $oldLabel,
                        'baru'  => $newLabel,
                    ],
                ]
            );

            return $supplier->fresh('jenisSupplier');
        });
    }

    public function delete(int $id): bool
    {
        return DB::transaction(function () use ($id) {
            $supplier = MstSupplier::findOrFail($id);
            $userId = Auth::id() ?? 'SYSTEM';

            $deleted = $supplier->update([
                'deleted_st' => true,
                'active_st'  => false,
                'deleted_at' => now(),
                'deleted_by' => (string) $userId,
            ]);

            $this->recordAuditLog(
                $supplier->supplier_id,
                'DELETE',
                "Supplier {$supplier->supplier_cd} ({$supplier->supplier_nm}) dinonaktifkan."
            );

            return $deleted;
        });
    }

    protected function normalizePayload(array $data, ?MstSupplier $existing = null): array
    {
        $nullableStrings = [
            'cp_nm', 'npwp_no', 'bank_nm', 'rekening_no',
            'kota_nm', 'kontak_no', 'email', 'alamat_txt',
        ];

        $payload = [];

        if (array_key_exists('supplier_cd', $data)) {
            $payload['supplier_cd'] = strtoupper(trim((string) $data['supplier_cd']));
        }

        if (array_key_exists('supplier_nm', $data)) {
            $payload['supplier_nm'] = trim((string) $data['supplier_nm']);
        }

        if (array_key_exists('jenis_supplier_id', $data)) {
            $payload['jenis_supplier_id'] = ($data['jenis_supplier_id'] !== null && $data['jenis_supplier_id'] !== '')
                ? (int) $data['jenis_supplier_id']
                : null;
        }

        if (array_key_exists('top_hari', $data)) {
            $payload['top_hari'] = ($data['top_hari'] !== null && $data['top_hari'] !== '')
                ? (int) $data['top_hari']
                : ($existing?->top_hari ?? 14);
        }

        if (array_key_exists('active_st', $data)) {
            $payload['active_st'] = filter_var($data['active_st'], FILTER_VALIDATE_BOOLEAN);
        }

        foreach ($nullableStrings as $field) {
            if (array_key_exists($field, $data)) {
                $val = $data[$field];
                $trimmed = is_string($val) ? trim($val) : $val;
                $payload[$field] = ($trimmed === '' || $trimmed === null) ? null : $trimmed;
            }
        }

        return $payload;
    }

    protected function recordAuditLog(int $supplierId, string $aksi, ?string $keterangan = null, ?array $perubahan = null): void
    {
        $user = Auth::user();

        MstSupplierAuditLog::create([
            'supplier_id'    => $supplierId,
            'aksi'           => $aksi,
            'keterangan'     => $keterangan,
            'perubahan_json' => $perubahan,
            'user_id'        => $user?->id,
            'user_nm'        => $user?->name ?? 'SYSTEM',
            'created_at'     => now(),
        ]);
    }

    protected function buildChangesPayload(MstSupplier $supplier, array $dirty): array
    {
        $ignored = ['updated_by', 'updated_at', 'created_by', 'created_at', 'deleted_by', 'deleted_at', 'deleted_st'];
        $labels = [
            'supplier_cd'       => 'Kode Supplier',
            'supplier_nm'       => 'Nama Supplier',
            'jenis_supplier_id' => 'Jenis Supplier',
            'kontak_no'         => 'Kontak / Telepon',
            'email'             => 'Email',
            'alamat_txt'        => 'Alamat',
            'top_hari'          => 'TOP (Hari)',
            'cp_nm'             => 'Nama PIC',
            'npwp_no'           => 'NPWP',
            'bank_nm'           => 'Nama Bank',
            'rekening_no'       => 'No. Rekening',
            'kota_nm'           => 'Kota',
            'active_st'         => 'Status Aktif',
        ];

        $jenisMap = [];
        if (array_key_exists('jenis_supplier_id', $dirty)) {
            $ids = array_values(array_filter([
                $supplier->getOriginal('jenis_supplier_id'),
                $dirty['jenis_supplier_id'],
            ]));
            if (!empty($ids)) {
                $jenisMap = MstJenisSupplier::whereIn('jenis_supplier_id', $ids)
                    ->pluck('jenis_supplier_nm', 'jenis_supplier_id')
                    ->toArray();
            }
        }

        $changes = [];
        foreach ($dirty as $field => $newValue) {
            if (in_array($field, $ignored, true)) {
                continue;
            }
            $oldValue = $supplier->getOriginal($field);
            $changes[$field] = [
                'label' => $labels[$field] ?? $field,
                'lama'  => $this->formatAuditFieldValue($field, $oldValue, $jenisMap),
                'baru'  => $this->formatAuditFieldValue($field, $newValue, $jenisMap),
            ];
        }

        return $changes;
    }

    protected function formatAuditFieldValue(string $field, mixed $value, array $jenisMap = []): string
    {
        if ($value === null || $value === '') {
            return '-';
        }
        if ($field === 'active_st') {
            return filter_var($value, FILTER_VALIDATE_BOOLEAN) ? 'Aktif' : 'Nonaktif';
        }
        if ($field === 'top_hari') {
            return (int) $value . ' hari';
        }
        if ($field === 'jenis_supplier_id') {
            return $jenisMap[(int) $value] ?? ('#' . $value);
        }

        return (string) $value;
    }
}
