{{-- MODAL SEARCH & PICKER AKUN COA --}}
<div id="modalCoaPicker"
     class="pj-modal-backdrop"
     style="display: none;"
     onclick="if(event.target.id === 'modalCoaPicker') closeCoaPickerModal()">
    <div onclick="event.stopPropagation()" class="pj-modal-dialog" role="dialog" aria-modal="true" aria-labelledby="pjModalHeading">

        <div class="pj-modal-header">
            <div class="pj-modal-title-wrap">
                <h3 id="pjModalHeading" class="pj-modal-title">Pilih Akun Buku Besar (COA)</h3>
                <p class="pj-modal-subtitle">Mengatur akun untuk: <strong id="modalTargetLabel">-</strong></p>
            </div>
            <button type="button" class="pj-modal-close" onclick="closeCoaPickerModal()" aria-label="Tutup modal">
                <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>

        <div class="pj-modal-search-bar">
            <div class="pj-modal-search-wrap">
                <svg class="pj-modal-search-icon" width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                </svg>
                <input type="text"
                       id="modalCoaSearchInput"
                       class="pj-modal-search-input"
                       placeholder="Ketik kode akun (mis. 1150, 2100) atau nama akun..."
                       oninput="filterCoaPickerModal()"
                       autocomplete="off">
            </div>

            <div class="pj-modal-cat-pills">
                <button type="button" class="coa-filter-pill active" onclick="filterCoaCategory('', this)">Semua ({{ $coaList->count() }})</button>
                <button type="button" class="coa-filter-pill" onclick="filterCoaCategory('AKTIVA', this)">Aktiva</button>
                <button type="button" class="coa-filter-pill" onclick="filterCoaCategory('PASIVA', this)">Pasiva</button>
                <button type="button" class="coa-filter-pill" onclick="filterCoaCategory('HPP', this)">HPP</button>
                <button type="button" class="coa-filter-pill" onclick="filterCoaCategory('BEBAN', this)">Beban</button>
                <button type="button" class="coa-filter-pill" onclick="filterCoaCategory('PENDAPATAN', this)">Pendapatan</button>
                <button type="button" class="coa-filter-pill" onclick="filterCoaCategory('MODAL', this)">Modal</button>
            </div>
        </div>

        <div id="modalCoaContainer" class="pj-modal-list">
            @foreach ($coaList as $c)
                <button type="button"
                        class="coa-picker-item"
                        data-id="{{ $c->coa_id }}"
                        data-kode="{{ $c->kode_akun }}"
                        data-nama="{{ $c->nama_akun }}"
                        data-kategori="{{ $c->kategori_akun }}"
                        data-search="{{ strtolower($c->kode_akun . ' ' . $c->nama_akun . ' ' . $c->kategori_akun) }}"
                        onclick="selectCoaFromModal(this)">
                    <div class="pj-coa-item-left">
                        <span class="pj-coa-code-pill tabular-nums">{{ $c->kode_akun }}</span>
                        <span class="pj-coa-item-name">{{ $c->nama_akun }}</span>
                    </div>
                    <div class="pj-coa-item-right">
                        <span class="pj-coa-cat-badge">{{ $c->kategori_akun }}</span>
                        <span class="pj-coa-normal">{{ $c->saldo_normal }}</span>
                    </div>
                </button>
            @endforeach
            <div id="coaEmptySearch" style="display: none;" class="pj-modal-empty">
                Tidak ada rekening akun COA yang cocok dengan pencarian.
            </div>
        </div>

        <div class="pj-modal-footer">
            <span class="pj-modal-hint">Pilih salah satu akun dari daftar di atas atau tekan Esc untuk menutup.</span>
            <button type="button" class="pj-btn-secondary" onclick="closeCoaPickerModal()">Tutup</button>
        </div>
    </div>
</div>
