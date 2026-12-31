<?php

namespace App\Http\Requests\MasterData;

use App\Models\MasterData\MstSupplier;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\DB;

class UpdateSupplierRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $trim = static fn ($val) => is_string($val) ? trim($val) : $val;

        $this->merge([
            'supplier_cd' => $this->filled('supplier_cd') ? strtoupper(trim((string) $this->input('supplier_cd'))) : null,
            'supplier_nm' => $trim($this->input('supplier_nm')),
            'cp_nm'       => $trim($this->input('cp_nm')),
            'npwp_no'     => $trim($this->input('npwp_no')),
            'bank_nm'     => $trim($this->input('bank_nm')),
            'rekening_no' => $trim($this->input('rekening_no')),
            'kota_nm'     => $trim($this->input('kota_nm')),
            'kontak_no'   => $trim($this->input('kontak_no')),
            'email'       => $this->filled('email') ? strtolower(trim((string) $this->input('email'))) : null,
            'alamat_txt'  => $trim($this->input('alamat_txt')),
        ]);
    }

    public function rules(): array
    {
        $supplierParam = $this->route('master_supplier') ?? $this->route('supplier') ?? $this->route('id') ?? $this->input('supplier_id');
        $supplierId = $supplierParam instanceof MstSupplier ? $supplierParam->supplier_id : (int) $supplierParam;

        return [
            'cp_nm'       => ['nullable', 'string', 'max:100'],
            'npwp_no'     => [
                'nullable',
                'string',
                'max:30',
                function (string $attribute, mixed $value, Closure $fail) use ($supplierId): void {
                    $clean = trim((string) $value);
                    if ($clean === '' || $clean === '-') {
                        return;
                    }
                    $exists = DB::table('mst_supplier')
                        ->where('deleted_st', false)
                        ->where('supplier_id', '!=', $supplierId)
                        ->whereRaw('LOWER(TRIM(npwp_no)) = ?', [strtolower($clean)])
                        ->exists();
                    if ($exists) {
                        $fail('Nomor NPWP ini sudah terdaftar pada supplier lain.');
                    }
                },
            ],
            'bank_nm'     => ['nullable', 'string', 'max:50'],
            'rekening_no' => ['nullable', 'string', 'max:40'],
            'kota_nm'     => ['nullable', 'string', 'max:100'],
            'supplier_cd' => [
                'required',
                'string',
                'max:50',
                'not_regex:/[\/\s]/',
                function (string $attribute, mixed $value, Closure $fail) use ($supplierId): void {
                    $clean = strtolower(trim((string) $value));
                    $exists = DB::table('mst_supplier')
                        ->where('deleted_st', false)
                        ->where('supplier_id', '!=', $supplierId)
                        ->whereRaw('LOWER(TRIM(supplier_cd)) = ?', [$clean])
                        ->exists();
                    if ($exists) {
                        $fail('Kode supplier ini sudah digunakan oleh supplier lain. Gunakan kode lain.');
                    }
                },
            ],
            'supplier_nm' => [
                'required',
                'string',
                'max:150',
                function (string $attribute, mixed $value, Closure $fail) use ($supplierId): void {
                    $clean = strtolower(trim((string) $value));
                    $exists = DB::table('mst_supplier')
                        ->where('deleted_st', false)
                        ->where('supplier_id', '!=', $supplierId)
                        ->whereRaw('LOWER(TRIM(supplier_nm)) = ?', [$clean])
                        ->exists();
                    if ($exists) {
                        $fail('Nama supplier ini sudah terdaftar pada data lain. Hindari double entry.');
                    }
                },
            ],
            'jenis_supplier_id' => [
                'nullable',
                'integer',
                'exists:mst_jenis_supplier,jenis_supplier_id',
            ],
            'kontak_no' => [
                'nullable',
                'string',
                'max:50',
            ],
            'email' => [
                'nullable',
                'email',
                'max:150',
            ],
            'top_hari' => [
                'nullable',
                'integer',
                'min:0',
                'max:365',
            ],
            'alamat_txt' => [
                'nullable',
                'string',
            ],
            'active_st' => [
                'nullable',
                'boolean',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'supplier_cd.required'     => 'Kode supplier wajib diisi.',
            'supplier_cd.not_regex'    => 'Kode supplier tidak boleh mengandung spasi atau karakter garis miring (/).',
            'supplier_nm.required'     => 'Nama supplier wajib diisi.',
            'jenis_supplier_id.exists' => 'Jenis supplier yang dipilih tidak valid.',
            'email.email'              => 'Format alamat email tidak valid.',
            'top_hari.integer'         => 'Term of Payment (TOP) harus berupa angka bulat.',
            'top_hari.min'             => 'Term of Payment (TOP) minimal 0 hari.',
            'top_hari.max'             => 'Term of Payment (TOP) maksimal 365 hari.',
        ];
    }
}
