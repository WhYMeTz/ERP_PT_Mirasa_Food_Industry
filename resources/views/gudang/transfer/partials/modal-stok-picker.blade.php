{{-- Modal Katalog & Picker Stok Gudang Asal --}}
<div id="modalStokPicker" class="stok-modal-backdrop" role="dialog" aria-modal="true" aria-labelledby="stokPickerModalTitle">
    <div class="stok-modal-dialog">
        <div class="stok-modal-header">
            <div>
                <h3 id="stokPickerModalTitle" class="stok-modal-title">
                    <svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/>
                    </svg>
                    <span>Katalog Stok Gudang Asal</span>
                </h3>
                <p class="stok-modal-subtitle">Pilih barang dan nomor batch yang tersedia untuk langsung dimasukkan ke daftar transfer.</p>
            </div>
            <button type="button" class="btn-close-modal" onclick="closeStokPickerModal()" title="Tutup Modal" aria-label="Tutup Modal">&times;</button>
        </div>

        <div class="stok-modal-body">
            {{-- FILTER TABS & SEARCH --}}
            <div class="picker-filter-bar">
                <div class="picker-category-tabs" id="modalCategoryTabs">
                    <button type="button" class="btn-picker-tab active" data-category="ALL" onclick="filterModalCategory('ALL')">
                        Semua (<span id="modalCountAll">0</span>)
                    </button>
                    <button type="button" class="btn-picker-tab" data-category="BAHAN_BAKU" onclick="filterModalCategory('BAHAN_BAKU')">
                        Bahan Baku (<span id="modalCountBB">0</span>)
                    </button>
                    <button type="button" class="btn-picker-tab" data-category="BAHAN_PENOLONG" onclick="filterModalCategory('BAHAN_PENOLONG')">
                        Bahan Penolong (<span id="modalCountBP">0</span>)
                    </button>
                    <button type="button" class="btn-picker-tab" data-category="WIP" onclick="filterModalCategory('WIP')">
                        Stok WIP (<span id="modalCountWIP">0</span>)
                    </button>
                    <button type="button" class="btn-picker-tab" data-category="FG" onclick="filterModalCategory('FG')">
                        Barang Jadi (FG) (<span id="modalCountFG">0</span>)
                    </button>
                </div>

                <div class="picker-search-box">
                    <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                    <input type="text" id="modalSearchInput" placeholder="Cari kode/nama barang, batch..." oninput="filterModalSearch(this.value)">
                </div>
            </div>

            {{-- DAFTAR BATCH TERSEDIA --}}
            <div class="picker-table-wrapper">
                <table class="picker-table">
                    <thead>
                        <tr>
                            <th class="col-picker-check">
                                <input type="checkbox" id="modalSelectAll" onchange="toggleSelectAllModal(this)">
                            </th>
                            <th class="col-picker-cat">Kategori</th>
                            <th>Nama Barang &amp; Kode</th>
                            <th class="col-picker-batch">Nomor Batch &amp; Grade</th>
                            <th class="col-picker-sisa">Sisa Stok</th>
                            <th class="col-picker-qty">Qty Transfer</th>
                        </tr>
                    </thead>
                    <tbody id="modalBatchesBody">
                        <tr>
                            <td colspan="6" class="picker-empty-cell">
                                Silakan pilih Gudang Asal terlebih dahulu.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="stok-modal-footer">
            <div class="picker-selected-info">
                Terpilih: <strong id="modalSelectedCount">0</strong> item batch
            </div>
            <div class="picker-footer-actions">
                <button type="button" class="btn-pill-outline" onclick="closeStokPickerModal()">
                    Batal
                </button>
                <button type="button" class="btn-pill-dark" onclick="confirmModalSelection()">
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                    </svg>
                    <span>Tambahkan ke Tabel Transfer</span>
                </button>
            </div>
        </div>
    </div>
</div>
