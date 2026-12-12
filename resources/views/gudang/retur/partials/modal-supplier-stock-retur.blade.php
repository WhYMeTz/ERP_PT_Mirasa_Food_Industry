{{-- MODAL MUAT BARANG & BATCH MILIK SUPPLIER (NON-PO) --}}
<div id="modalSupplierStockRetur" class="modal-backdrop">
    <div class="modal-dialog" style="max-width: 980px; max-height: 90vh; display: flex; flex-direction: column;">
        <div class="modal-header" style="background: #ffffff; border-bottom: 1px solid #e2e8f0; padding: 0.9rem 1.25rem;">
            <div>
                <h2 class="modal-title" style="font-size: 1.05rem; font-weight: 700; color: #0f172a; margin: 0;">Muat Barang &amp; Batch Non-PO Supplier</h2>
                <p id="modalSupplierStockSubtitle" style="color: #64748b; font-size: 0.8rem; margin: 0.2rem 0 0 0;">Pilih satu atau lebih batch stok Non-PO aktif yang diterima dari supplier terpilih.</p>
            </div>
            <button type="button" class="modal-close" onclick="closeSupplierStockModal()" aria-label="Tutup">&times;</button>
        </div>

        <div style="padding: 0.75rem 1.25rem; border-bottom: 1px solid #e2e8f0; background: #f8fafc;">
            <div style="position: relative; margin-bottom: 0.6rem;">
                <input type="text" id="modal_supplier_stock_search" class="form-control" placeholder="Cari nama barang, kode barang, nomor batch, atau nomor GRN..." style="padding-left: 2.1rem !important; height: 36px; font-size: 0.85rem;" oninput="renderSupplierStockModalTable()">
                <span style="position: absolute; left: 0.65rem; top: 50%; transform: translateY(-50%); color: #94a3b8; pointer-events: none;">
                    <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                </span>
            </div>

            <div style="display: flex; gap: 0.35rem; overflow-x: auto; padding-bottom: 0.15rem;">
                <button type="button" class="sup-stock-modal-tab sup-modal-tab active" data-cat="ALL" onclick="filterSupplierStockModalCategory('ALL', this)">
                    Semua
                </button>
                <button type="button" class="sup-stock-modal-tab sup-modal-tab" data-cat="BAHAN_BAKU" onclick="filterSupplierStockModalCategory('BAHAN_BAKU', this)">
                    Bahan Baku
                </button>
                <button type="button" class="sup-stock-modal-tab sup-modal-tab" data-cat="BAHAN_PENOLONG" onclick="filterSupplierStockModalCategory('BAHAN_PENOLONG', this)">
                    Bahan Penolong
                </button>
                <button type="button" class="sup-stock-modal-tab sup-modal-tab" data-cat="KEMASAN" onclick="filterSupplierStockModalCategory('KEMASAN', this)">
                    Kemasan
                </button>
            </div>
        </div>

        <div style="flex: 1; overflow-y: auto; padding: 0.75rem 1.25rem; min-height: 240px; max-height: 54vh;">
            <table class="excel-grid-table" style="width: 100%;">
                <thead>
                    <tr>
                        <th style="width: 38px; text-align: center; position: sticky; top: 0; z-index: 5;">
                            <input type="checkbox" id="checkAllSupplierBatches" onchange="toggleAllSupplierStockCheckboxes(this)" aria-label="Pilih semua batch">
                        </th>
                        <th style="text-align: left; position: sticky; top: 0; z-index: 5;">Barang</th>
                        <th style="width: 165px; text-align: left; position: sticky; top: 0; z-index: 5;">No. Batch</th>
                        <th style="width: 210px; text-align: left; position: sticky; top: 0; z-index: 5;">Ref. GRN / Non-PO</th>
                        <th style="width: 125px; text-align: right; position: sticky; top: 0; z-index: 5;">Sisa Stok</th>
                        <th style="width: 135px; text-align: right; position: sticky; top: 0; z-index: 5;">Harga Satuan</th>
                    </tr>
                </thead>
                <tbody id="supplier_stock_modal_tbody">
                    {{-- Diisi secara dinamis oleh JS --}}
                </tbody>
            </table>
        </div>

        <div class="modal-footer" style="background: #f8fafc; border-top: 1px solid #e2e8f0; padding: 0.7rem 1.25rem; display: flex; justify-content: space-between; align-items: center; gap: 1rem; flex-wrap: wrap;">
            <span id="modal_supplier_stock_summary" style="font-size: 0.8rem; color: #475569; font-weight: 600;">0 batch dipilih</span>
            <div style="display: flex; align-items: center; gap: 0.5rem;">
                <button type="button" class="btn-dock-cancel" style="padding: 0.4rem 0.9rem; font-size: 0.8rem;" onclick="closeSupplierStockModal()">Batal</button>
                <button type="button" id="btnAddSelectedSupplierBatches" class="btn-dock-submit" style="padding: 0.4rem 1rem; font-size: 0.8rem;" onclick="addSelectedSupplierBatchesToTable()" disabled>
                    Tambahkan Terpilih
                </button>
            </div>
        </div>
    </div>
</div>
