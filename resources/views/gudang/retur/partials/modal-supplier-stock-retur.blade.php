{{-- MODAL MUAT BARANG & BATCH MILIK SUPPLIER (NON-PO) --}}
<div id="modalSupplierStockRetur" class="modal-backdrop">
    <div class="modal-dialog rt-sup-stock-dialog">
        <div class="modal-header rt-sup-stock-header">
            <div>
                <h2 class="modal-title rt-sup-stock-title">Muat Barang &amp; Batch Non-PO Supplier</h2>
                <p id="modalSupplierStockSubtitle" class="rt-sup-stock-subtitle">Pilih satu atau lebih batch stok Non-PO aktif yang diterima dari supplier terpilih.</p>
            </div>
            <button type="button" class="modal-close" onclick="closeSupplierStockModal()" aria-label="Tutup">&times;</button>
        </div>

        <div class="rt-sup-stock-toolbar">
            <div class="rt-sup-stock-search-wrap">
                <input type="text" id="modal_supplier_stock_search" class="form-control rt-sup-stock-search-input" placeholder="Cari nama barang, kode barang, nomor batch, atau nomor GRN..." oninput="renderSupplierStockModalTable()">
                <span class="rt-sup-stock-search-icon">
                    <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                </span>
            </div>

            <div class="rt-sup-stock-tabs">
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

        <div class="rt-sup-stock-body">
            <table class="excel-grid-table rt-sup-stock-table">
                <thead>
                    <tr>
                        <th class="rt-sup-stock-th-check">
                            <input type="checkbox" id="checkAllSupplierBatches" onchange="toggleAllSupplierStockCheckboxes(this)" aria-label="Pilih semua batch">
                        </th>
                        <th class="rt-sup-stock-th-left">Barang</th>
                        <th class="rt-sup-stock-th-batch">No. Batch</th>
                        <th class="rt-sup-stock-th-grn">Ref. GRN / Non-PO</th>
                        <th class="rt-sup-stock-th-stock">Sisa Stok</th>
                        <th class="rt-sup-stock-th-price">Harga Satuan</th>
                    </tr>
                </thead>
                <tbody id="supplier_stock_modal_tbody">
                    {{-- Diisi secara dinamis oleh JS --}}
                </tbody>
            </table>
        </div>

        <div class="modal-footer rt-sup-stock-footer">
            <span id="modal_supplier_stock_summary" class="rt-sup-stock-summary">0 batch dipilih</span>
            <div class="rt-sup-stock-actions">
                <button type="button" class="btn-dock-cancel rt-sup-stock-btn-cancel" onclick="closeSupplierStockModal()">Batal</button>
                <button type="button" id="btnAddSelectedSupplierBatches" class="btn-dock-submit rt-sup-stock-btn-submit" onclick="addSelectedSupplierBatchesToTable()" disabled>
                    Tambahkan Terpilih
                </button>
            </div>
        </div>
    </div>
</div>
