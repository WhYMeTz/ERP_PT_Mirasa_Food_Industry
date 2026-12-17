<?php

namespace App\Http\Requests\Gudang;

use Illuminate\Foundation\Http\FormRequest;

class StoreTerimaBarangRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'terima_no'        => 'nullable|string|max:50|unique:dat_terima_hdr,terima_no',
            'terima_tgl'       => 'required|date',
            'po_id'            => 'nullable|integer|exists:dat_po_hdr,po_id',
            'qc_id'            => 'nullable|integer|exists:dat_qc_inbound_hdr,qc_id',
            'retur_id'         => 'nullable|integer|exists:dat_retur_hdr,retur_id',
            'supplier_id'      => 'required|integer|exists:mst_supplier,supplier_id',
            'gudang_id'        => 'required|integer|exists:mst_gudang,gudang_id',
            'suratjalan_no'    => 'nullable|string|max:100',
            'tgl_jatuh_tempo'  => 'nullable|date',
            'tgl_batas_retur'  => ['nullable', 'date'],
            'catatan_txt'      => 'nullable|string',
            'potongan_nominal' => 'nullable|numeric|min:0',
            'ppn_tipe'         => 'nullable|string',

            'items'                    => 'required|array|min:1',
            'items.*.barang_id'        => 'required|integer|exists:mst_barang,barang_id',
            'items.*.podtl_id'         => 'nullable|integer|exists:dat_po_dtl,podtl_id',
            'items.*.qcdtl_id'         => 'nullable|integer',
            'items.*.returdtl_id'      => 'nullable|integer|exists:dat_retur_dtl,returdtl_id',
            'items.*.kadar_air_persen' => 'nullable|numeric|min:0',
            'items.*.refraksi_persen'  => 'nullable|numeric|min:0',
            'items.*.batch_no'         => 'nullable|string|max:100',
            'items.*.expired_tgl'      => 'nullable|date',
            'items.*.grade_cd'         => 'nullable|string|max:20',
            'items.*.terima_qty'       => 'required|numeric|min:0',
            'items.*.reject_qty'       => 'nullable|numeric|min:0',
            'items.*.harga_nominal'    => 'nullable|numeric|min:0',
            'items.*.diskon_persen'    => 'nullable|numeric|min:0|max:100',
            'items.*.potongan_nominal' => 'nullable|numeric|min:0',
            'items.*.ppn_tipe'         => 'nullable|string',
            'items.*.catatan_txt'      => 'nullable|string',
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $items = $this->input('items', []);
            $totalTerima = 0;
            foreach ($items as $idx => $item) {
                $qty = (float) ($item['terima_qty'] ?? 0);
                $totalTerima += $qty;
                if ($qty > 0) {
                    $batchNo = trim($item['batch_no'] ?? '');
                    if (empty($batchNo) || str_ends_with($batchNo, '-')) {
                        $validator->errors()->add("items.{$idx}.batch_no", "Nomor batch fisik dari faktur supplier pada baris ke-" . ($idx + 1) . " wajib diisi setelah tanda strip (contoh: {$batchNo}NOMORFAKTUR).");
                    }
                }
            }
            if ($totalTerima <= 0) {
                $validator->errors()->add('items', 'Minimal harus ada 1 barang dengan kuantitas terima lebih dari 0.');
            }
        });
    }

    public function messages(): array
    {
        return [
            'terima_tgl.required'        => 'Tanggal penerimaan fisik wajib diisi.',
            'supplier_id.required'       => 'Supplier pengirim wajib dipilih.',
            'supplier_id.exists'         => 'Supplier yang dipilih tidak valid.',
            'gudang_id.required'         => 'Gudang penyimpanan wajib dipilih.',
            'gudang_id.exists'           => 'Gudang yang dipilih tidak valid.',
            'items.required'             => 'Minimal harus ada 1 item barang yang diterima.',
            'items.min'                  => 'Minimal harus ada 1 item barang yang diterima.',
            'items.*.barang_id.required' => 'Barang wajib dipilih pada setiap baris item.',
            'items.*.barang_id.exists'   => 'Barang yang dipilih tidak valid.',
            'items.*.terima_qty.min'     => 'Kuantitas penerimaan tidak boleh negatif.',
        ];
    }
}
