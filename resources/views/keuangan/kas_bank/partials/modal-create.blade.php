@php
    $oldCoaId = old('coa_id');
    $oldCoaObj = $oldCoaId ? $coaList->firstWhere('coa_id', (int) $oldCoaId) : null;
    $oldCoaLabel = $oldCoaObj ? '[' . $oldCoaObj->kode_akun . '] ' . $oldCoaObj->nama_akun : '';
@endphp

<div id="modalCreateKasBank" class="kb-modal-overlay" role="dialog" aria-modal="true" aria-labelledby="modalCreateTitle">
    <div class="kb-modal-dialog">
        <div class="kb-modal-header">
            <div class="kb-modal-title-wrap">
                <div class="kb-modal-icon-badge kb-badge-dark" aria-hidden="true">
                    <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                    </svg>
                </div>
                <h2 id="modalCreateTitle" class="kb-modal-title">Tambah Rekening Kas &amp; Bank</h2>
            </div>
            <button type="button" class="kb-btn-close-modal" onclick="closeModal('modalCreateKasBank')" aria-label="Tutup dialog">
                <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>

        <form action="{{ route('keuangan.kas_bank.store') }}" method="POST" id="formCreateKasBank">
            @csrf
            <div class="kb-modal-body">
                <div class="kb-form-group">
                    <label for="create_tipe_akun" class="kb-form-label">
                        Tipe Akun <span class="kb-required" aria-hidden="true">*</span>
                    </label>
                    <select name="tipe_akun" id="create_tipe_akun" class="kb-form-control kb-form-select" required>
                        <option value="BANK" {{ old('tipe_akun', 'BANK') === 'BANK' ? 'selected' : '' }}>Rekening Bank (Giro / Tabungan)</option>
                        <option value="KAS" {{ old('tipe_akun') === 'KAS' ? 'selected' : '' }}>Kas Tunai (Brankas / Kas Kecil)</option>
                    </select>
                </div>

                <div class="kb-form-grid kb-form-grid--code">
                    <div class="kb-form-group">
                        <label for="create_kode_akun" class="kb-form-label">
                            Kode Akun <span class="kb-required" aria-hidden="true">*</span>
                        </label>
                        <input type="text"
                               name="kode_akun"
                               id="create_kode_akun"
                               class="kb-form-control font-mono kb-input-upper"
                               placeholder="BCA-01 / KAS-PBRK"
                               value="{{ old('kode_akun') }}"
                               required
                               maxlength="50"
                               autocomplete="off">
                    </div>
                    <div class="kb-form-group">
                        <label for="create_nama_akun" class="kb-form-label">
                            Nama Rekening <span class="kb-required" aria-hidden="true">*</span>
                        </label>
                        <input type="text"
                               name="nama_akun"
                               id="create_nama_akun"
                               class="kb-form-control"
                               placeholder="Bank BCA Operasional"
                               value="{{ old('nama_akun') }}"
                               required
                               maxlength="150"
                               autocomplete="off">
                    </div>
                </div>

                <div class="kb-form-group">
                    <div class="kb-label-row">
                        <label for="create_coa_search" class="kb-form-label">Akun COA Akuntansi</label>
                        <span id="create_coa_status" class="kb-coa-tag {{ $oldCoaObj ? 'is-selected' : '' }}">
                            {{ $oldCoaObj ? 'Terhubung' : 'Opsional' }}
                        </span>
                    </div>
                    <div class="kb-coa-combobox" id="create_coa_combobox">
                        <div class="kb-input-with-icon">
                            <span class="kb-input-prefix-icon" aria-hidden="true">
                                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35M11 19a8 8 0 100-16 8 8 0 000 16z"/>
                                </svg>
                            </span>
                            <input type="text"
                                   id="create_coa_search"
                                   class="kb-form-control kb-combobox-input"
                                   placeholder="Cari kode atau nama akun COA (misal: 1101 Bank BCA)..."
                                   value="{{ $oldCoaLabel }}"
                                   autocomplete="off"
                                   role="combobox"
                                   aria-expanded="false"
                                   aria-controls="create_coa_list"
                                   aria-autocomplete="list">
                            <button type="button"
                                    id="create_coa_clear"
                                    class="kb-combobox-clear {{ $oldCoaObj ? '' : 'is-hidden' }}"
                                    aria-label="Hapus pilihan akun COA">&times;</button>
                        </div>
                        <input type="hidden" name="coa_id" id="create_coa_id" value="{{ $oldCoaId }}">
                        <div id="create_coa_dropdown" class="kb-combobox-dropdown is-hidden">
                            <div id="create_coa_list" class="kb-combobox-list" role="listbox" aria-label="Daftar akun COA"></div>
                        </div>
                    </div>
                    <div class="kb-form-hint">Akun COA yang otomatis dipakai saat pembukuan jurnal BKM, BKK, dan pembayaran hutang.</div>
                </div>

                <div id="create_bank_section" class="kb-bank-section">
                    <div class="kb-form-grid kb-form-grid--2">
                        <div class="kb-form-group">
                            <label for="create_bank_nama" class="kb-form-label">Nama Bank</label>
                            <input type="text"
                                   name="bank_nama"
                                   id="create_bank_nama"
                                   class="kb-form-control"
                                   placeholder="BCA / Mandiri / BNI / BRI"
                                   value="{{ old('bank_nama') }}"
                                   maxlength="100"
                                   autocomplete="off">
                        </div>
                        <div class="kb-form-group">
                            <label for="create_nomor_rekening" class="kb-form-label">Nomor Rekening</label>
                            <input type="text"
                                   name="nomor_rekening"
                                   id="create_nomor_rekening"
                                   class="kb-form-control font-mono"
                                   placeholder="Nomor rekening bank"
                                   value="{{ old('nomor_rekening') }}"
                                   maxlength="100"
                                   autocomplete="off">
                        </div>
                    </div>

                    <div class="kb-form-grid kb-form-grid--2">
                        <div class="kb-form-group">
                            <label for="create_atas_nama" class="kb-form-label">Atas Nama Rekening</label>
                            <input type="text"
                                   name="atas_nama"
                                   id="create_atas_nama"
                                   class="kb-form-control"
                                   placeholder="PT Mirasa Food Industry"
                                   value="{{ old('atas_nama') }}"
                                   maxlength="150"
                                   autocomplete="off">
                        </div>
                        <div class="kb-form-group">
                            <label for="create_cabang" class="kb-form-label">Kantor Cabang</label>
                            <input type="text"
                                   name="cabang"
                                   id="create_cabang"
                                   class="kb-form-control"
                                   placeholder="KCP Magelang"
                                   value="{{ old('cabang') }}"
                                   maxlength="100"
                                   autocomplete="off">
                        </div>
                    </div>
                </div>

                <div class="kb-form-group">
                    <label for="create_saldo_awal" class="kb-form-label">Saldo Awal Pembukuan (Rp)</label>
                    <input type="number"
                           step="any"
                           min="0"
                           name="saldo_awal"
                           id="create_saldo_awal"
                           class="kb-form-control font-mono"
                           placeholder="0"
                           value="{{ old('saldo_awal', 0) }}">
                    <div class="kb-form-hint">Saldo awal di atas Rp 0 akan otomatis dicatat sebagai mutasi saldo awal pada buku kas.</div>
                </div>

                <div class="kb-form-group">
                    <label for="create_keterangan" class="kb-form-label">Keterangan</label>
                    <textarea name="keterangan"
                              id="create_keterangan"
                              class="kb-form-control"
                              rows="2"
                              placeholder="Catatan peruntukan rekening ini..."
                              maxlength="255">{{ old('keterangan') }}</textarea>
                </div>
            </div>

            <div class="kb-modal-footer">
                <button type="button" class="kb-btn-modal-cancel" onclick="closeModal('modalCreateKasBank')">Batal</button>
                <button type="submit" class="kb-btn-modal-submit">Simpan Rekening</button>
            </div>
        </form>
    </div>
</div>
