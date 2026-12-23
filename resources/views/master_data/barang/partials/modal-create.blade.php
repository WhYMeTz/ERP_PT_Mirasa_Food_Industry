{{-- MODAL TAMBAH BARANG BARU (CLEAN ENTERPRISE MINIMALIST) --}}
<div id="modalTambahBarang" class="modal-backdrop" role="dialog" aria-modal="true" aria-labelledby="modalTambahBarangTitle">
    <div class="modal-dialog brg-modal-dialog">
        <div class="brg-modal-header">
            <div class="brg-modal-title-wrap">
                <span class="brg-modal-icon">
                    <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>
                    </svg>
                </span>
                <div>
                    <h2 id="modalTambahBarangTitle" class="brg-modal-title">Tambah Barang Baru</h2>
                    <p class="brg-modal-subtitle">Registrasi item baru ke katalog master barang</p>
                </div>
            </div>
            <button type="button" class="brg-modal-close" onclick="closeModal('modalTambahBarang')" aria-label="Tutup modal">
                <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>

        <form id="formTambahBarang" action="{{ route('master.barang.store') }}" method="POST" novalidate>
            @csrf
            <div class="brg-modal-body">
                <div class="brg-form-group">
                    <div class="brg-label-row">
                        <label for="create_barang_cd" class="brg-form-label">Kode Barang <span class="brg-required">*</span></label>
                        <button type="button"
                                class="brg-btn-inline"
                                data-target="create_barang_cd"
                                onclick="const sel = document.getElementById('create_jenis_barang_id'); const opt = sel.options[sel.selectedIndex]; fetchNextCode('barang', 'create_barang_cd', {jenis: opt?.dataset?.cd || '', name: document.getElementById('create_barang_nm')?.value || ''})"
                                title="Generate ulang nomor urut otomatis">
                            <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                            </svg>
                            <span>Auto Generate</span>
                        </button>
                    </div>
                    <input type="text"
                           id="create_barang_cd"
                           name="barang_cd"
                           value="{{ $nextBarangCode ?? '' }}"
                           class="brg-form-control brg-mono-input"
                           placeholder="Contoh: BBL00G-BP1 atau BB-SK001"
                           required>
                    <div class="field-error-text" data-error-for="create_barang_cd"></div>
                    <small class="brg-form-hint">Kode otomatis terisi nomor urut rumpun berikutnya, dan tetap dapat diubah manual.</small>
                </div>

                <div class="brg-form-grid">
                    <div class="brg-form-group">
                        <label for="create_barang_nm" class="brg-form-label">Nama Barang <span class="brg-required">*</span></label>
                        <input type="text"
                               id="create_barang_nm"
                               name="barang_nm"
                               class="brg-form-control"
                               placeholder="Contoh: Bumbu Jagung Bakar"
                               oninput="const opt = document.getElementById('create_jenis_barang_id').options[document.getElementById('create_jenis_barang_id').selectedIndex]; debounceCodeFromName('barang', 'create_barang_nm', 'create_barang_cd', {jenis: opt?.dataset?.cd || ''})"
                               required>
                        <div class="field-error-text" data-error-for="create_barang_nm"></div>
                    </div>

                    <div class="brg-form-group">
                        <label for="create_jenis_barang_id" class="brg-form-label">Jenis Barang <span class="brg-required">*</span></label>
                        <select id="create_jenis_barang_id"
                                name="jenis_barang_id"
                                class="brg-form-control"
                                onchange="toggleKategoriOutputVisibility(this, 'grp_create_kategori_output', 'create_kategori_output_cd'); const opt = this.options[this.selectedIndex]; fetchNextCode('barang', 'create_barang_cd', {jenis: opt.dataset.cd || '', name: document.getElementById('create_barang_nm')?.value || ''})"
                                required>
                            <option value="">-- Pilih Jenis Barang --</option>
                            @foreach($jenisBarangList as $jenis)
                                <option value="{{ $jenis->jenis_barang_id }}" data-cd="{{ $jenis->jenis_barang_cd }}">{{ $jenis->jenis_barang_nm }} ({{ $jenis->jenis_barang_cd }})</option>
                            @endforeach
                        </select>
                        <div class="field-error-text" data-error-for="create_jenis_barang_id"></div>
                    </div>
                </div>

                <div class="brg-section-box brg-kategori-box" id="grp_create_kategori_output" style="display: none;">
                    <div class="brg-label-row">
                        <label for="create_kategori_output_cd" class="brg-form-label">Kategori Output Produksi</label>
                        <span class="brg-tag-chip">Khusus Olahan WIP / FG</span>
                    </div>
                    <select id="create_kategori_output_cd" name="kategori_output_cd" class="brg-form-control">
                        <option value="">-- Bukan Output Produksi / Umum --</option>
                        @foreach(\App\Models\MasterData\MstBarang::KATEGORI_OUTPUT_LIST as $kCd => $kNm)
                            <option value="{{ $kCd }}">{{ $kNm }}</option>
                        @endforeach
                    </select>
                    <small class="brg-form-hint">Menentukan grup dropdown saat input hasil penggorengan curah di modul Produksi Pabrik.</small>
                </div>

                <div class="brg-form-grid">
                    <div class="brg-form-group">
                        <label for="create_satuan_dasar_id" class="brg-form-label">Satuan Dasar (Kecil) <span class="brg-required">*</span></label>
                        <select id="create_satuan_dasar_id" name="satuan_dasar_id" class="brg-form-control" required>
                            <option value="">-- Pilih Satuan Dasar --</option>
                            @foreach($satuanList as $satuan)
                                <option value="{{ $satuan->satuan_id }}">{{ $satuan->satuan_nm }} ({{ $satuan->satuan_cd }})</option>
                            @endforeach
                        </select>
                        <div class="field-error-text" data-error-for="create_satuan_dasar_id"></div>
                    </div>

                    <div class="brg-form-group">
                        <label for="create_satuan_besar_id" class="brg-form-label">Satuan Besar (Kemasan)</label>
                        <select id="create_satuan_besar_id" name="satuan_besar_id" class="brg-form-control">
                            <option value="">-- Tidak Ada / Sama --</option>
                            @foreach($satuanList as $satuan)
                                <option value="{{ $satuan->satuan_id }}">{{ $satuan->satuan_nm }} ({{ $satuan->satuan_cd }})</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="brg-form-grid brg-form-grid-3">
                    <div class="brg-form-group">
                        <label for="create_konversi_qty" class="brg-form-label">Nilai Konversi Qty <span class="brg-required">*</span></label>
                        <input type="number" step="0.0001" min="1" id="create_konversi_qty" name="konversi_qty" value="1.0000" class="brg-form-control tabular-nums" required>
                        <div class="field-error-text" data-error-for="create_konversi_qty"></div>
                    </div>

                    <div class="brg-form-group">
                        <label for="create_batas_minimum_qty" class="brg-form-label">Batas Minimum</label>
                        <input type="number" step="0.0001" min="0" id="create_batas_minimum_qty" name="batas_minimum_qty" value="0.0000" class="brg-form-control tabular-nums">
                        <div class="field-error-text" data-error-for="create_batas_minimum_qty"></div>
                    </div>

                    <div class="brg-form-group">
                        <label for="create_harga_beli_standar" class="brg-form-label">Harga Beli Standar (Rp)</label>
                        <input type="number" step="0.01" min="0" id="create_harga_beli_standar" name="harga_beli_standar" value="0" class="brg-form-control tabular-nums">
                        <div class="field-error-text" data-error-for="create_harga_beli_standar"></div>
                    </div>
                </div>
                <small class="brg-form-hint brg-hint-mb">Konversi contoh: 1 Sak = 50.0000 KG. Jika tidak ada kemasan besar, isi 1.0000.</small>
            </div>

            <div class="brg-modal-footer">
                <button type="button" class="brg-btn-secondary" onclick="closeModal('modalTambahBarang')">Batal</button>
                <button type="submit" class="brg-btn-primary">Simpan Barang</button>
            </div>
        </form>
    </div>
</div>
