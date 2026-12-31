<?php

namespace App\Http\Controllers\MasterData;

use App\Exports\Satuan\SatuanExport;
use App\Http\Controllers\Controller;
use App\Models\MasterData\MstSatuan;
use App\Models\User;
use App\Services\MasterData\SatuanService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Maatwebsite\Excel\Excel;

class SatuanImportExportController extends Controller
{
    private const COLUMNS = [
        'kode_satuan' => 'satuan_cd',
        'nama_satuan' => 'satuan_nm',
    ];

    public function export(Request $request, SatuanService $service)
    {
        abort_unless($request->user()->canAccessSatuan(), 403);

        $headers = [
            'kode_satuan',
            'nama_satuan',
            'status',
            'terakhir_diperbarui',
            'diperbarui_oleh',
        ];

        $items = $service->filteredQuery($request->input('search'))
            ->orderBy('satuan_id', 'asc')
            ->get();

        $actorIds = $items
            ->flatMap(fn (MstSatuan $s) => [$s->updated_by, $s->created_by])
            ->filter(fn ($v) => is_numeric($v))
            ->map(fn ($v) => (int) $v)
            ->unique()
            ->values();

        $actorNameMap = $actorIds->isNotEmpty()
            ? User::whereIn('id', $actorIds)->pluck('name', 'id')->toArray()
            : [];

        $rows = $items->map(function (MstSatuan $satuan) use ($actorNameMap) {
            $lastDate = $satuan->updated_at ?? $satuan->created_at;
            $rawActor = $satuan->updated_by ?: ($satuan->created_by ?: 'SYSTEM');
            $actorName = (is_numeric($rawActor) && isset($actorNameMap[(int) $rawActor]))
                ? $actorNameMap[(int) $rawActor]
                : (string) $rawActor;

            return [
                (string) $satuan->satuan_cd,
                (string) $satuan->satuan_nm,
                $satuan->active_st ? 'Aktif' : 'Nonaktif',
                $lastDate ? $lastDate->format('d/m/Y H:i') : '-',
                $actorName,
            ];
        })->all();

        return app(Excel::class)->download(
            new SatuanExport($headers, $rows),
            'master_data_satuan_' . date('YmdHis') . '.xlsx'
        );
    }

    public function template(Request $request)
    {
        abort_unless($request->user()->canCreateMasterSatuan(), 403);

        return app(Excel::class)->download(
            new SatuanExport(array_keys(self::COLUMNS), [], true),
            'template_import_satuan.xlsx'
        );
    }

    public function import(Request $request): RedirectResponse
    {
        abort_unless(
            $request->user()->canCreateMasterSatuan() || $request->user()->canEditMasterSatuan(),
            403
        );

        $request->validate([
            'file' => 'required|file|mimes:xlsx,xls|max:5120',
        ], [
            'file.required' => 'Berkas Excel wajib dipilih sebelum memulai import.',
            'file.mimes'    => 'Format berkas harus berupa Excel (.xlsx atau .xls).',
            'file.max'      => 'Ukuran berkas maksimal 5 MB.',
        ]);

        $rows = app(Excel::class)->toArray(new class {}, $request->file('file'))[0] ?? [];

        // Lewati baris kop jika pengguna mengimpor ulang file hasil export
        $header = [];
        $headerRow = 0;
        while ($rows && !in_array('kode_satuan', $header, true)) {
            $header = array_map(
                fn ($h) => str_replace(' ', '_', strtolower(trim((string) $h))),
                array_shift($rows)
            );
            $headerRow++;
        }

        if (!in_array('kode_satuan', $header, true) || !in_array('nama_satuan', $header, true)) {
            throw ValidationException::withMessages([
                'file' => 'Judul kolom tidak sesuai. Pastikan file memiliki kolom kode_satuan dan nama_satuan sesuai template.',
            ]);
        }

        $summary = DB::transaction(function () use ($rows, $header, $headerRow, $request) {
            $created = 0;
            $updated = 0;
            $errors = [];
            $seenCodes = [];

            foreach ($rows as $index => $cells) {
                $line = $index + $headerRow + 1;
                $data = [];

                foreach ($header as $i => $title) {
                    $value = trim((string) ($cells[$i] ?? ''));
                    if (isset(self::COLUMNS[$title]) && $value !== '') {
                        $data[self::COLUMNS[$title]] = $value;
                    }
                }

                if (!$data) {
                    continue;
                }

                $validator = Validator::make($data, [
                    'satuan_cd' => 'required|string|max:50',
                    'satuan_nm' => 'required|string|max:100',
                ], [
                    'satuan_cd.required' => 'Kode satuan wajib diisi.',
                    'satuan_cd.max'      => 'Kode satuan maksimal 50 karakter.',
                    'satuan_nm.required' => 'Nama satuan wajib diisi.',
                    'satuan_nm.max'      => 'Nama satuan maksimal 100 karakter.',
                ]);

                if ($validator->fails()) {
                    $errors[] = "Baris {$line}: " . implode(' ', $validator->errors()->all());
                    continue;
                }

                $normalizedCode = strtolower($data['satuan_cd']);
                if (isset($seenCodes[$normalizedCode])) {
                    $errors[] = "Baris {$line}: kode satuan '{$data['satuan_cd']}' duplikat di dalam file (sudah muncul di baris {$seenCodes[$normalizedCode]}).";
                    continue;
                }
                $seenCodes[$normalizedCode] = $line;

                $existing = MstSatuan::whereRaw('LOWER(satuan_cd) = ?', [$normalizedCode])->first();

                if ($existing?->deleted_st) {
                    $errors[] = "Baris {$line}: kode satuan '{$data['satuan_cd']}' milik data satuan yang sudah dinonaktifkan.";
                    continue;
                }

                if ($existing) {
                    if (!$request->user()->canEditMasterSatuan()) {
                        $errors[] = "Baris {$line}: Anda tidak memiliki izin untuk memperbarui satuan '{$existing->satuan_cd}'.";
                        continue;
                    }
                    $existing->update([
                        'satuan_nm' => $data['satuan_nm'],
                    ]);
                    $updated++;
                } else {
                    if (!$request->user()->canCreateMasterSatuan()) {
                        $errors[] = "Baris {$line}: Anda tidak memiliki izin untuk menambahkan satuan baru '{$data['satuan_cd']}'.";
                        continue;
                    }
                    MstSatuan::create([
                        'satuan_cd'  => $data['satuan_cd'],
                        'satuan_nm'  => $data['satuan_nm'],
                        'active_st'  => true,
                        'deleted_st' => false,
                    ]);
                    $created++;
                }
            }

            if ($errors) {
                throw ValidationException::withMessages([
                    'file' => array_slice($errors, 0, 10),
                ]);
            }

            if ($created === 0 && $updated === 0) {
                throw ValidationException::withMessages([
                    'file' => 'Tidak ada baris data satuan yang ditemukan di dalam berkas Excel.',
                ]);
            }

            return ['created' => $created, 'updated' => $updated];
        });

        $total = $summary['created'] + $summary['updated'];
        $detail = [];
        if ($summary['created'] > 0) {
            $detail[] = "{$summary['created']} ditambahkan";
        }
        if ($summary['updated'] > 0) {
            $detail[] = "{$summary['updated']} diperbarui";
        }

        return redirect()
            ->route('master.satuan.index')
            ->with('success', "Import berhasil: {$total} satuan diproses (" . implode(', ', $detail) . ').');
    }
}
