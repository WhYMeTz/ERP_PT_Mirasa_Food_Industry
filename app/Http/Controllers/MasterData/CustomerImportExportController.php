<?php

namespace App\Http\Controllers\MasterData;

use App\Exports\Customer\CustomerExport;
use App\Http\Controllers\Controller;
use App\Models\MasterData\MstCustomer;
use App\Services\MasterData\CustomerService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Maatwebsite\Excel\Excel;

class CustomerImportExportController extends Controller
{
    // judul kolom Excel => kolom database
    private const COLUMNS = [
        'kode_customer' => 'customer_cd', 'nama_customer' => 'customer_nm', 'kategori' => 'klasifikasi',
        'wilayah' => 'wilayah', 'kode_pelanggan' => 'kode_pelanggan', 'top' => 'top_txt', 'ppn' => 'default_ppn',
        'kontak' => 'kontak_no', 'fax' => 'fax_no', 'alamat' => 'alamat_txt',
    ];

    public function export(Request $request, CustomerService $service)
    {
        abort_unless($request->user()->canAccessCustomer(), 403);

        $tierOptions = MstCustomer::getTierHargaOptions();
        $headers = [
            'kode_customer',
            'nama_customer',
            'kategori',
            'tier_harga',
            'layout_faktur',
            'layout_surat_jalan',
            'wilayah',
            'kode_pelanggan',
            'top',
            'ppn',
            'kontak',
            'fax',
            'alamat',
        ];

        $rows = $service->filteredQuery(
            $request->input('search'),
            $request->input('klasifikasi'),
            $request->input('faktur_layout')
        )
            ->orderBy('customer_id')
            ->get()
            ->map(fn (MstCustomer $customer) => [
                (string) $customer->customer_cd,
                (string) $customer->customer_nm,
                $customer->getKlasifikasiLabel(),
                $tierOptions[$customer->resolveHargaTier()] ?? $customer->resolveHargaTier(),
                $customer->getEffectiveFakturLayoutLabel(),
                $customer->getEffectiveSuratJalanLayoutLabel(),
                (string) ($customer->wilayah ?? ''),
                (string) ($customer->kode_pelanggan ?? ''),
                (string) ($customer->top_txt ?? ''),
                (string) ($customer->default_ppn ?? ''),
                (string) ($customer->kontak_no ?? ''),
                (string) ($customer->fax_no ?? ''),
                (string) ($customer->alamat_txt ?? ''),
            ])
            ->all();

        return app(Excel::class)->download(new CustomerExport($headers, $rows), 'master_data_customer_' . date('YmdHis') . '.xlsx');
    }

    public function template(Request $request)
    {
        abort_unless($request->user()->canCreateMasterCustomer(), 403);

        return app(Excel::class)->download(new CustomerExport(array_keys(self::COLUMNS), [], true), 'template_import_customer.xlsx');
    }

    public function import(Request $request): RedirectResponse
    {
        abort_unless($request->user()->canCreateMasterCustomer() && $request->user()->canEditMasterCustomer(), 403);
        $request->validate(['file' => 'required|file|mimes:xlsx,xls|max:5120']);

        $rows = app(Excel::class)->toArray(new class {}, $request->file('file'))[0] ?? [];
        // Lewati baris kop (jika file hasil export diimport kembali)
        $header = [];
        $headerRow = 0;
        while ($rows && !in_array('kode_customer', $header)) {
            $header = array_map(fn ($h) => str_replace(' ', '_', strtolower(trim((string) $h))), array_shift($rows));
            $headerRow++;
        }

        if (!in_array('kode_customer', $header) || !in_array('nama_customer', $header)) {
            throw ValidationException::withMessages(['file' => 'Judul kolom tidak sesuai. Gunakan file template.']);
        }

        // Semua baris tersimpan, atau tidak sama sekali jika ada yang salah
        $total = DB::transaction(function () use ($rows, $header, $headerRow) {
            $total = 0;
            $errors = [];

            foreach ($rows as $index => $cells) {
                $line = $index + $headerRow + 1;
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
                foreach (['customer_cd', 'klasifikasi', 'default_ppn'] as $key) {
                    if (isset($data[$key])) {
                        $data[$key] = strtoupper($data[$key]);
                    }
                }

                $customer = MstCustomer::where('customer_cd', $data['customer_cd'] ?? '')->first();
                $validator = Validator::make($data, [
                    'customer_cd' => 'required|max:50', 'customer_nm' => 'required|max:150',
                    'klasifikasi' => ($customer ? 'nullable' : 'required') . '|in:IFM,TOKO_MITRA,SALES,UMUM,MANUAL,IDM_ALFA,IDM,MIDI_ALFA',
                    'wilayah' => 'max:100', 'kode_pelanggan' => 'max:50', 'top_txt' => 'max:50',
                    'default_ppn' => 'in:PPN_11,NON_PPN', 'kontak_no' => 'max:50', 'fax_no' => 'max:50',
                ]);

                if ($validator->fails()) {
                    $errors[] = "Baris $line: " . implode(' ', $validator->errors()->all());
                } elseif ($customer?->deleted_st) {
                    $errors[] = "Baris $line: kode {$data['customer_cd']} milik customer nonaktif.";
                } else {
                    $customer
                        ? $customer->update($data)
                        : MstCustomer::create($data + ['default_ppn' => 'NON_PPN', 'active_st' => true, 'deleted_st' => false]);
                    $total++;
                }
            }

            if ($errors) {
                throw ValidationException::withMessages(['file' => array_slice($errors, 0, 10)]);
            }

            return $total;
        });

        return redirect()->route('master.customer.index')->with('success', "Import berhasil: $total customer diproses.");
    }
}
