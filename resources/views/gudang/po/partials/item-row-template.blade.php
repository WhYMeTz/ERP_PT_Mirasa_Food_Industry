<template id="itemRowTemplate">
    <tr class="item-row" data-index="__INDEX__">
        <td class="row-num" style="font-weight: 700; text-align: center; color: #475569; background: #f8fafc;">__NUM__</td>
        <td>
            <input type="hidden" name="items[__INDEX__][podtl_id]" value="">
            <div class="barang-combobox" data-combobox>
                <input type="hidden" name="items[__INDEX__][barang_id]" class="item-barang-id" value="">
                <div class="barang-combobox-input-wrap">
                    <input type="text" class="form-control item-barang-search" value="" placeholder="Cari nama atau kode barang..." autocomplete="off">
                    <button type="button" class="barang-combobox-toggle" tabindex="-1" aria-label="Buka daftar barang">
                        <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                    </button>
                </div>
                <div class="row-barang-hint" style="font-size: 0.68rem; margin-top: 2px; color: #64748b; display: none;"></div>
            </div>
        </td>
        <td class="col-supplier" style="__SUP_DISPLAY__">
            <select name="items[__INDEX__][supplier_id]" class="form-control item-supplier" onchange="calculateGrandTotal()" __SUP_REQUIRED__></select>
            <div class="row-supplier-hint" style="font-size: 0.68rem; margin-top: 2px; display: none;"></div>
        </td>
        <td style="text-align: center;">
            <span class="row-satuan" style="font-weight: 600; color: #475569; font-size: 0.8rem;">-</span>
        </td>
        <td>
            <input type="number" step="any" min="0.0001" name="items[__INDEX__][pesan_qty]" class="form-control item-qty" value="1" oninput="calculateSubtotal(this)" style="text-align: right; font-weight: 700;" required>
        </td>
        <td>
            <input type="number" step="any" min="0" name="items[__INDEX__][harga_nominal]" class="form-control item-harga" value="0" oninput="calculateSubtotal(this)" placeholder="0" style="text-align: right; font-weight: 600;">
            <label style="display: flex; align-items: center; justify-content: flex-end; gap: 4px; font-size: 0.7rem; color: #475569; margin-top: 3px; cursor: pointer; user-select: none;" title="Centang jika harga satuan barang ini sudah termasuk PPN (Gross / Include)">
                <input type="hidden" name="items[__INDEX__][is_harga_termasuk_pajak]" value="0">
                <input type="checkbox" name="items[__INDEX__][is_harga_termasuk_pajak]" value="1" class="item-include-tax" onchange="onRowTaxInclusiveChange(this)" style="accent-color: #059669; width: 12px; height: 12px; cursor: pointer;">
                <span style="font-weight: 600;">Termasuk (Inc)</span>
            </label>
        </td>
        <td style="text-align: right; font-weight: 700; color: #0f172a; font-size: 0.85rem; font-family: monospace;" class="row-subtotal">
            Rp 0
        </td>
        <td style="text-align: center;">
            <button type="button" onclick="removeRow(this)" class="btn btn-danger btn-sm" style="padding: 0.2rem 0.45rem; font-size: 0.8rem;" title="Hapus Baris">&times;</button>
        </td>
    </tr>
</template>
