@php
    $oldMode = old('_modal_mode', 'create');
    $oldEditId = old('_edit_supplier_id', '');
    $initialAction = ($oldMode === 'edit' && $oldEditId !== '')
        ? url('master-supplier/' . $oldEditId)
        : route('master.supplier.store');
@endphp

<div id="modalFormSupplier" class="sup-modal-backdrop" role="dialog" aria-modal="true" aria-labelledby="modalFormSupplierTitle">
    <div class="sup-modal-dialog sup-modal-lg">
        <div class="sup-modal-header">
            <div class="sup-modal-title-group">
                <h3 id="modalFormSupplierTitle" class="sup-modal-title">
                    {{ $oldMode === 'edit' ? 'Edit Data Supplier' : 'Tambah Supplier Baru' }}
                </h3>
                <span id="supModalCodeBadge" class="sup-modal-code-badge">
                    {{ old('supplier_cd', $nextSupplierCode ?? 'SUP-NEW') }}
                </span>
            </div>
            <button type="button" class="sup-modal-close" onclick="closeSupModal('modalFormSupplier')" aria-label="Tutup">&times;</button>
        </div>

        <form id="formSupplierModal" method="POST" action="{{ $initialAction }}" novalidate>
            @csrf
            <input type="hidden" name="_method" id="supFormMethod" value="{{ $oldMode === 'edit' ? 'PUT' : 'POST' }}">
            <input type="hidden" name="_from_modal" value="1">
            <input type="hidden" name="_modal_mode" id="supModalMode" value="{{ $oldMode }}">
            <input type="hidden" name="_edit_supplier_id" id="supEditId" value="{{ $oldEditId }}">

            <div class="sup-modal-body sup-modal-body-scroll">
                <div id="supModalFormLoading" class="sup-modal-loading is-hidden">
                    <span>Memuat data supplier...</span>
                </div>

                @if ($errors->any())
                    <div id="supModalServerErrorBanner" class="sup-modal-error-banner" role="alert">
                        <div class="sup-modal-error-title">Periksa kembali data yang diinput:</div>
                        <ul class="sup-modal-error-list">
                            @foreach ($errors->all() as $err)
                                <li>{{ $err }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div id="supModalClientErrorBanner" class="sup-modal-error-banner is-hidden" role="alert">
                    <div class="sup-modal-error-title">Periksa kembali data berikut sebelum menyimpan:</div>
                    <ul id="supModalClientErrorList" class="sup-modal-error-list"></ul>
                </div>

                <div class="sup-modal-form-grid">
                    {{-- BAGIAN 1: IDENTITAS & KLASIFIKASI --}}
                    <div class="sup-modal-section">
                        <div class="sup-modal-section-header">
                            <span class="sup-modal-section-title">Identitas &amp; Klasifikasi</span>
                            <span class="sup-modal-section-step">Bagian 1</span>
                        </div>

                        <div class="sup-m-field">
                            <label for="sup_modal_supplier_nm" class="sup-m-label">
                                Nama Supplier / Mitra <span class="sup-m-required">*</span>
                            </label>
                            <input type="text"
                                   id="sup_modal_supplier_nm"
                                   name="supplier_nm"
                                   value="{{ old('supplier_nm') }}"
                                   maxlength="150"
                                   placeholder="Contoh: PT Sawit Murni Nusantara"
                                   class="sup-m-input @error('supplier_nm') is-invalid @enderror"
                                   required>
                            @error('supplier_nm')
                                <span class="sup-m-field-error">{{ $message }}</span>
                            @enderror
                        </div>

                        <div class="sup-m-row-2">
                            <div class="sup-m-field">
                                <label for="sup_modal_supplier_cd" class="sup-m-label">
                                    Kode Supplier <span class="sup-m-required">*</span>
                                </label>
                                <div class="sup-m-input-group">
                                    <input type="text"
                                           id="sup_modal_supplier_cd"
                                           name="supplier_cd"
                                           value="{{ old('supplier_cd', $nextSupplierCode ?? '') }}"
                                           maxlength="50"
                                           placeholder="SUP-SMN"
                                           class="sup-m-input sup-m-mono @error('supplier_cd') is-invalid @enderror"
                                           required>
                                    <button type="button" id="btnModalRegenerateCode" class="btn-m-inline" title="Generate ulang kode otomatis">
                                        Otomatis
                                    </button>
                                </div>
                                @error('supplier_cd')
                                    <span class="sup-m-field-error">{{ $message }}</span>
                                @enderror
                            </div>

                            <div class="sup-m-field">
                                <label for="sup_modal_kota_nm" class="sup-m-label">Kota / Kabupaten</label>
                                <input type="text"
                                       id="sup_modal_kota_nm"
                                       name="kota_nm"
                                       value="{{ old('kota_nm') }}"
                                       maxlength="100"
                                       placeholder="Contoh: Surabaya"
                                       class="sup-m-input @error('kota_nm') is-invalid @enderror">
                                @error('kota_nm')
                                    <span class="sup-m-field-error">{{ $message }}</span>
                                @enderror
                            </div>
                        </div>

                        <div class="sup-m-field">
                            <label for="sup_modal_jenis_supplier_id" class="sup-m-label">Jenis Supplier</label>
                            <div class="sup-m-input-group">
                                <select id="sup_modal_jenis_supplier_id"
                                        name="jenis_supplier_id"
                                        class="sup-m-select @error('jenis_supplier_id') is-invalid @enderror">
                                    <option value="">-- Pilih Jenis Supplier --</option>
                                    @foreach ($jenisSupplierList as $jenis)
                                        <option value="{{ $jenis->jenis_supplier_id }}"
                                                data-kode="{{ $jenis->jenis_supplier_cd }}"
                                                {{ (string) old('jenis_supplier_id') === (string) $jenis->jenis_supplier_id ? 'selected' : '' }}>
                                            {{ $jenis->jenis_supplier_nm }} ({{ $jenis->jenis_supplier_cd }})
                                        </option>
                                    @endforeach
                                </select>
                                @if (Auth::user()?->canCreateMasterSupplier() || Auth::user()?->canEditMasterSupplier())
                                    <button type="button" id="btnModalToggleJenisBox" class="btn-m-inline">
                                        + Jenis Baru
                                    </button>
                                @endif
                            </div>
                            @error('jenis_supplier_id')
                                <span class="sup-m-field-error">{{ $message }}</span>
                            @enderror

                            @if (Auth::user()?->canCreateMasterSupplier() || Auth::user()?->canEditMasterSupplier())
                                <div id="supModalJenisBox" class="sup-m-jenis-box is-hidden">
                                    <div class="sup-m-row-2">
                                        <input type="text" id="modal_new_jenis_cd" class="sup-m-input sup-m-mono" maxlength="50" placeholder="Kode (mis. KIMIA)">
                                        <input type="text" id="modal_new_jenis_nm" class="sup-m-input" maxlength="100" placeholder="Nama (mis. Bahan Kimia)">
                                    </div>
                                    <div class="sup-m-jenis-actions">
                                        <button type="button" id="btnModalSaveJenisSupplier" class="btn-m-jenis-save">Simpan Jenis</button>
                                        <button type="button" id="btnModalCancelJenisSupplier" class="btn-m-jenis-cancel">Batal</button>
                                    </div>
                                    <span id="modal_new_jenis_error" class="sup-m-field-error"></span>
                                </div>
                            @endif
                        </div>

                        <div class="sup-m-field">
                            <label for="sup_modal_alamat_txt" class="sup-m-label">Alamat Lengkap</label>
                            <textarea id="sup_modal_alamat_txt"
                                      name="alamat_txt"
                                      rows="2"
                                      placeholder="Alamat kantor, gudang, atau lokasi pengiriman"
                                      class="sup-m-textarea @error('alamat_txt') is-invalid @enderror">{{ old('alamat_txt') }}</textarea>
                            @error('alamat_txt')
                                <span class="sup-m-field-error">{{ $message }}</span>
                            @enderror
                        </div>

                        <div id="supModalStatusField" class="sup-m-field {{ $oldMode === 'edit' ? '' : 'is-hidden' }}">
                            <input type="hidden" name="active_st" value="0">
                            <label class="sup-m-switch">
                                <input type="checkbox"
                                       id="sup_modal_active_st"
                                       name="active_st"
                                       value="1"
                                       {{ old('active_st', true) ? 'checked' : '' }}>
                                <span>Supplier Aktif (tersedia di PO &amp; Penerimaan Barang)</span>
                            </label>
                        </div>
                    </div>

                    {{-- BAGIAN 2: KONTAK, PAJAK & BANK / TOP --}}
                    <div class="sup-modal-section">
                        <div class="sup-modal-section-header">
                            <span class="sup-modal-section-title">Kontak, Pajak &amp; Bank / TOP</span>
                            <span class="sup-modal-section-step">Bagian 2</span>
                        </div>

                        <div class="sup-m-row-2">
                            <div class="sup-m-field">
                                <label for="sup_modal_cp_nm" class="sup-m-label">Nama PIC / Contact Person</label>
                                <input type="text"
                                       id="sup_modal_cp_nm"
                                       name="cp_nm"
                                       value="{{ old('cp_nm') }}"
                                       maxlength="100"
                                       placeholder="Contoh: Budi Santoso"
                                       class="sup-m-input @error('cp_nm') is-invalid @enderror">
                                @error('cp_nm')
                                    <span class="sup-m-field-error">{{ $message }}</span>
                                @enderror
                            </div>

                            <div class="sup-m-field">
                                <label for="sup_modal_kontak_no" class="sup-m-label">Nomor Telepon / WhatsApp</label>
                                <input type="text"
                                       id="sup_modal_kontak_no"
                                       name="kontak_no"
                                       value="{{ old('kontak_no') }}"
                                       maxlength="50"
                                       placeholder="08xxxxxxxxxx"
                                       class="sup-m-input @error('kontak_no') is-invalid @enderror">
                                @error('kontak_no')
                                    <span class="sup-m-field-error">{{ $message }}</span>
                                @enderror
                            </div>
                        </div>

                        <div class="sup-m-row-2">
                            <div class="sup-m-field">
                                <label for="sup_modal_email" class="sup-m-label">Email Supplier</label>
                                <input type="email"
                                       id="sup_modal_email"
                                       name="email"
                                       value="{{ old('email') }}"
                                       maxlength="150"
                                       placeholder="sales@supplier.co.id"
                                       class="sup-m-input @error('email') is-invalid @enderror">
                                @error('email')
                                    <span class="sup-m-field-error">{{ $message }}</span>
                                @enderror
                            </div>

                            <div class="sup-m-field">
                                <label for="sup_modal_npwp_no" class="sup-m-label">Nomor NPWP</label>
                                <input type="text"
                                       id="sup_modal_npwp_no"
                                       name="npwp_no"
                                       value="{{ old('npwp_no') }}"
                                       maxlength="30"
                                       placeholder="XX.XXX.XXX.X-XXX.XXX"
                                       class="sup-m-input @error('npwp_no') is-invalid @enderror">
                                @error('npwp_no')
                                    <span class="sup-m-field-error">{{ $message }}</span>
                                @enderror
                            </div>
                        </div>

                        <div class="sup-m-row-2">
                            <div class="sup-m-field">
                                <label for="sup_modal_bank_nm" class="sup-m-label">Nama Bank</label>
                                <input type="text"
                                       id="sup_modal_bank_nm"
                                       name="bank_nm"
                                       value="{{ old('bank_nm') }}"
                                       maxlength="50"
                                       placeholder="Contoh: BCA / Mandiri"
                                       class="sup-m-input @error('bank_nm') is-invalid @enderror">
                                @error('bank_nm')
                                    <span class="sup-m-field-error">{{ $message }}</span>
                                @enderror
                            </div>

                            <div class="sup-m-field">
                                <label for="sup_modal_rekening_no" class="sup-m-label">Nomor Rekening</label>
                                <input type="text"
                                       id="sup_modal_rekening_no"
                                       name="rekening_no"
                                       value="{{ old('rekening_no') }}"
                                       maxlength="40"
                                       placeholder="Nomor rekening pembayaran"
                                       class="sup-m-input @error('rekening_no') is-invalid @enderror">
                                @error('rekening_no')
                                    <span class="sup-m-field-error">{{ $message }}</span>
                                @enderror
                            </div>
                        </div>

                        <div class="sup-m-field">
                            <label for="sup_modal_top_hari" class="sup-m-label">Term of Payment (TOP) - Hari</label>
                            <input type="number"
                                   id="sup_modal_top_hari"
                                   name="top_hari"
                                   value="{{ old('top_hari', 14) }}"
                                   min="0"
                                   max="365"
                                   step="1"
                                   class="sup-m-input @error('top_hari') is-invalid @enderror">
                            @error('top_hari')
                                <span class="sup-m-field-error">{{ $message }}</span>
                            @enderror
                            <span class="sup-m-hint">Isi 0 untuk tunai (COD), atau 1&ndash;365 hari untuk tempo kredit.</span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="sup-modal-footer sup-modal-footer-split">
                <span class="sup-m-footer-note">Kolom bertanda <span class="sup-m-required">*</span> wajib diisi.</span>
                <div class="sup-modal-footer-actions">
                    <button type="button" class="btn-modal-secondary" onclick="closeSupModal('modalFormSupplier')">Batal</button>
                    <button type="submit" id="btnModalSubmitSupplier" class="btn-modal-primary">
                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M5 13l4 4L19 7"/>
                        </svg>
                        <span>{{ $oldMode === 'edit' ? 'Simpan Perubahan' : 'Simpan Supplier' }}</span>
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>
