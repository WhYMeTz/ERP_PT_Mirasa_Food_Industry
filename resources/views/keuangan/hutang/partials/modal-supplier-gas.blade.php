{{-- ========================================================
     MODAL: DAFTAR SUPPLIER (TAGIHAN GAS BULANAN)
     Lokasi: resources/views/keuangan/hutang/partials/modal-supplier-gas.blade.php
     ======================================================== --}}
@php
    $countAll = $suppliers->count();
    $countRaw = $suppliers->filter(fn($s) => $s->jenisSupplier?->jenis_supplier_cd === 'RAW')->count();
    $countBumbu = $suppliers->filter(fn($s) => $s->jenisSupplier?->jenis_supplier_cd === 'BUMBU')->count();
    $countKemasan = $suppliers->filter(fn($s) => $s->jenisSupplier?->jenis_supplier_cd === 'KEMASAN')->count();
    $countBp = $suppliers->filter(fn($s) => $s->jenisSupplier?->jenis_supplier_cd === 'BP')->count();
@endphp

<div id="modalSupplierGas" class="bkk-modal-backdrop" aria-hidden="true">
    <div class="gas-modal-dialog gas-modal-dialog-vendor" role="dialog" aria-modal="true" aria-labelledby="modalSupplierGasTitle">
        <div class="gas-modal-header">
            <div class="gas-modal-title-wrap">
                <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                </svg>
                <div class="gas-modal-title-group">
                    <h3 class="gas-modal-title" id="modalSupplierGasTitle">Daftar Supplier</h3>
                    <p class="gas-modal-subtitle">Pilih supplier atau vendor gas untuk pengisian tagihan dan tempo jatuh tempo otomatis.</p>
                </div>
                <span class="bkk-pill-badge">{{ $countAll }} Supplier</span>
            </div>
            <button type="button" class="btn-modal-close" onclick="closeSupplierGasModal()" aria-label="Tutup dialog">&times;</button>
        </div>

        {{-- Toolbar Pencarian & Filter Kategori --}}
        <div class="gas-supplier-toolbar">
            <div class="gas-search-wrap gas-supplier-search-wrap">
                <span class="gas-search-icon" aria-hidden="true">
                    <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                </span>
                <input type="text"
                       id="modalGasSupplierSearch"
                       class="po-field-input gas-search-input"
                       placeholder="Cari berdasarkan nama supplier, kode, no telepon, atau alamat..."
                       autocomplete="off">
                <button type="button"
                        id="btnClearModalGasSupplier"
                        class="btn-clear-search is-hidden"
                        aria-label="Hapus pencarian">&times;</button>
            </div>

            <div class="gas-supplier-filter-pills" id="modalGasSupplierFilterPills" role="tablist" aria-label="Filter kategori supplier">
                <button type="button" class="gas-supplier-tab active" data-tab="ALL">
                    Semua Supplier ({{ $countAll }})
                </button>
                <button type="button" class="gas-supplier-tab" data-tab="RAW">
                    Bahan Baku ({{ $countRaw }})
                </button>
                <button type="button" class="gas-supplier-tab" data-tab="BUMBU">
                    Bumbu &amp; Penolong ({{ $countBumbu }})
                </button>
                <button type="button" class="gas-supplier-tab" data-tab="KEMASAN">
                    Kemasan &amp; Karton ({{ $countKemasan }})
                </button>
                <button type="button" class="gas-supplier-tab" data-tab="BP">
                    Penolong Industri ({{ $countBp }})
                </button>
            </div>
        </div>

        {{-- Tabel Daftar Supplier --}}
        <div class="gas-modal-body gas-supplier-table-wrap">
            <table class="gas-supplier-table">
                <thead>
                    <tr>
                        <th class="th-center" style="width: 44px;">No</th>
                        <th style="width: 118px;">Kode Supplier</th>
                        <th>Nama Supplier</th>
                        <th style="width: 145px;">Jenis Kategori</th>
                        <th style="width: 135px;">No. Kontak / Telp</th>
                        <th>Alamat / Lokasi</th>
                        <th class="th-center" style="width: 78px;">Aksi</th>
                    </tr>
                </thead>
                <tbody id="modalGasSupplierTbody">
                    {{-- Diisi dinamis melalui tagihan-gas.js --}}
                </tbody>
            </table>
        </div>

        {{-- Footer Pagination --}}
        <div class="gas-modal-footer gas-supplier-modal-footer">
            <span class="gas-supplier-count-text tabular-nums" id="modalGasSupplierCountText">Menampilkan 0 supplier</span>

            <div class="gas-modal-pagination" id="modalGasSupplierPagination">
                <button type="button" id="modalGasSupplierPrevBtn" class="btn-gas-page">
                    &larr; Sebelumnya
                </button>
                <span id="modalGasSupplierPageInfo" class="gas-page-info tabular-nums">
                    Hal 1 dari 1
                </span>
                <button type="button" id="modalGasSupplierNextBtn" class="btn-gas-page">
                    Selanjutnya &rarr;
                </button>
            </div>

            <button type="button" class="btn-dock-cancel" onclick="closeSupplierGasModal()">Tutup</button>
        </div>
    </div>
</div>
