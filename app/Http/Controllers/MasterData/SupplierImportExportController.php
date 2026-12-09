<?php

namespace App\Http\Controllers\MasterData;

use App\Http\Controllers\Controller;
use App\Models\MasterData\MstJenisSupplier;
use App\Models\MasterData\MstSupplier;
use App\Services\MasterData\SupplierService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use App\Exports\Supplier\SupplierExport;
use Maatwebsite\Excel\Excel;

class SupplierImportExportController extends Controller
{
    // judul kolom CSV => kolom database
    private const COLUMNS = [
        'kode_supplier' => 'supplier_cd', 'nama_supplier' => 'supplier_nm', 'kode_jenis' => 'kode_jenis',
        'cp' => 'cp_nm', 'kontak' => 'kontak_no', 'email' => 'email', 'npwp' => 'npwp_no',
        'bank' => 'bank_nm', 'no_rekening' => 'rekening_no', 'top_hari' => 'top_hari',
        'alamat' => 'alamat_txt', 'kota' => 'kota_nm',
    ];

    public function export(Request $request, SupplierService $service)
    {
        $suppliers = $service->filteredQuery($request->input('search'), $request->only(['jenis', 'kota', 'top']))
            ->orderBy('supplier_id')->get();

        $rows = $suppliers->map(fn ($supplier) => array_values(array_map(
            fn ($column) => (string) ($column === 'kode_jenis' ? $supplier->jenisSupplier?->jenis_supplier_cd : $supplier->{$column}),
            self::COLUMNS
        )))->all();

        return app(Excel::class)->download(new SupplierExport(array_keys(self::COLUMNS), $rows), 'master_data_supplier_' . date('YmdHis') . '.xlsx');
    }

    public function template()
    {
        return app(Excel::class)->download(new SupplierExport(array_keys(self::COLUMNS), [], MstJenisSupplier::orderBy('jenis_supplier_cd')->pluck('jenis_supplier_nm', 'jenis_supplier_cd')->all()), 'template_import_supplier.xlsx');
    }

    public function import(Request $request): RedirectResponse
    {
        abort_unless($request->user()->canCreateMasterSupplier() && $request->user()->canEditMasterSupplier(), 403);
        $request->validate(['file' => 'required|file|mimes:xlsx,xls|max:5120']);

        $rows = app(Excel::class)->toArray(new class {}, $request->file('file'))[0] ?? [];
        // Lewati baris kop (jika file hasil export diimport kembali)
        $header = [];
        $headerRow = 0;
        while ($rows && !in_array('kode_supplier', $header)) {
            $header = array_map(fn ($h) => str_replace(' ', '_', strtolower(trim((string) $h))), array_shift($rows));
            $headerRow++;
        }

        if (!in_array('kode_supplier', $header) || !in_array('nama_supplier', $header)) {
            throw ValidationException::withMessages(['file' => 'Judul kolom tidak sesuai. Gunakan file template.']);
        }

        $jenis = MstJenisSupplier::pluck('jenis_supplier_id', 'jenis_supplier_cd')->mapWithKeys(fn ($id, $cd) => [strtoupper($cd) => $id]);

        // Semua baris tersimpan, atau tidak sama sekali jika ada yang salah
        $total = DB::transaction(function () use ($rows, $header, $headerRow, $jenis) {
            $line = $headerRow;
            $total = 0;
            $errors = [];

            foreach ($rows as $cells) {
                $line++;
                $data = [];
                foreach ($header as $i => $title) {
                    $value = trim((string) ($cells[$i] ?? ''));
                    if (isset(self::COLUMNS[$title]) && $value !== '') {
                        $data[self::COLUMNS[$title]] = $value; // sel kosong tidak menimpa data lama
                    }
                }
                if (!$data) {
                    continue;
                }

                $validator = Validator::make($data, [
                    'supplier_cd' => 'required|max:50', 'supplier_nm' => 'required|max:150',
                    'cp_nm' => 'max:100', 'kontak_no' => 'max:50', 'email' => 'email|max:150',
                    'npwp_no' => 'max:30', 'bank_nm' => 'max:50', 'rekening_no' => 'max:40',
                    'top_hari' => 'integer|min:0|max:365', 'kota_nm' => 'max:100',
                ]);
                $messages = $validator->errors()->all();

                foreach (['npwp_no', 'rekening_no', 'kontak_no'] as $number) {
                    if (preg_match('/\dE\+\d/i', $data[$number] ?? '')) {
                        $messages[] = "$number berubah jadi format ilmiah. Format kolom sebagai Text di Excel.";
                    }
                }

                if (isset($data['kode_jenis'])) {
                    $data['jenis_supplier_id'] = $jenis[strtoupper($data['kode_jenis'])] ?? null;
                    if (!$data['jenis_supplier_id']) {
                        $messages[] = "Kode jenis {$data['kode_jenis']} tidak ditemukan.";
                    }
                    unset($data['kode_jenis']);
                }

                if ($messages) {
                    $errors[] = "Baris $line: " . implode(' ', $messages);
                    continue;
                }

                $data['supplier_cd'] = strtoupper($data['supplier_cd']);
                $supplier = MstSupplier::where('supplier_cd', $data['supplier_cd'])->first();

                if ($supplier?->deleted_st) {
                    $errors[] = "Baris $line: kode {$data['supplier_cd']} milik supplier nonaktif.";
                    continue;
                }

                $supplier
                    ? $supplier->update($data)
                    : MstSupplier::create($data + ['top_hari' => 14, 'active_st' => true, 'deleted_st' => false]);
                $total++;
            }

            if ($errors) {
                throw ValidationException::withMessages(['file' => array_slice($errors, 0, 10)]);
            }

            return $total;
        });

        return redirect()->route('master.supplier.index')->with('success', "Import berhasil: $total supplier diproses.");
    }
}
