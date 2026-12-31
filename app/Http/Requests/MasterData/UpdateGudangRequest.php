<?php

namespace App\Http\Requests\MasterData;

use App\Models\MasterData\MstGudang;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateGudangRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('entity_cd')) {
            $normalized = strtoupper(preg_replace('/\s+/', '', (string) $this->input('entity_cd')));
            $this->merge([
                'entity_cd' => $normalized !== '' ? $normalized : null,
            ]);
        }
    }

    public function rules(): array
    {
        $gudangParam = $this->route('master_gudang') ?? $this->route('gudang') ?? $this->route('id') ?? $this->input('gudang_id');
        $gudangId = $gudangParam instanceof MstGudang ? $gudangParam->gudang_id : $gudangParam;

        return [
            'gudang_cd' => [
                'required',
                'string',
                'max:50',
                Rule::unique('mst_gudang', 'gudang_cd')->ignore($gudangId, 'gudang_id'),
            ],
            'gudang_nm' => [
                'required',
                'string',
                'max:100',
            ],
            'tipe_gudang_cd' => [
                'nullable',
                'string',
                'max:50',
            ],
            'entity_cd' => [
                'nullable',
                'string',
                'max:20',
                'regex:/^[A-Z0-9]+$/',
            ],
            'alamat_txt' => [
                'nullable',
                'string',
            ],
            'telepon' => [
                'nullable',
                'string',
                'max:50',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'gudang_cd.required' => 'Kode gudang wajib diisi.',
            'gudang_cd.unique'   => 'Kode gudang ini sudah digunakan. Gunakan kode lain.',
            'gudang_nm.required' => 'Nama gudang wajib diisi.',
            'entity_cd.max'      => 'Kode entitas perusahaan maksimal 20 karakter.',
            'entity_cd.regex'    => 'Kode entitas perusahaan hanya boleh berisi huruf dan angka tanpa spasi.',
        ];
    }
}
