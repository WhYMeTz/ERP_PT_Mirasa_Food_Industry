<div id="modalCreateKategori" class="modal-overlay" role="dialog" aria-modal="true" aria-labelledby="modalCreateTitle">
    <div class="modal-dialog">
        <div class="modal-header">
            <div class="modal-title-wrap">
                <div class="modal-icon-badge badge-dark" aria-hidden="true">
                    <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                    </svg>
                </div>
                <h2 id="modalCreateTitle" class="modal-title">Tambah Kategori Kas Masuk</h2>
            </div>
            <button type="button" class="btn-close-modal" onclick="closeModal('modalCreateKategori')" aria-label="Tutup dialog">
                <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        <form action="{{ route('master.kategori_penerimaan.store') }}" method="POST" id="formCreateKategori">
            @csrf
            <div class="modal-body">
                <div class="form-group">
                    <label for="create_nama_kategori" class="form-label">
                        Nama Kategori <span class="required-star" aria-hidden="true">*</span>
                    </label>
                    <input type="text"
                        name="nama_kategori"
                        id="create_nama_kategori"
                        class="form-control"
                        placeholder="Contoh: Penjualan Limbah Pabrik"
                        value="{{ old('nama_kategori') }}"
                        required
                        maxlength="100"
                        autocomplete="off">
                    <div class="form-hint">Kode kategori dibuat otomatis dari nama ini jika tidak diubah manual.</div>
                </div>

                <div class="form-group">
                    <label for="create_kode_kategori" class="form-label">
                        Kode Kategori <span class="required-star" aria-hidden="true">*</span>
                    </label>
                    <input type="text"
                        name="kode_kategori"
                        id="create_kode_kategori"
                        class="form-control font-mono"
                        placeholder="Contoh: PENJUALAN_LIMBAH"
                        value="{{ old('kode_kategori') }}"
                        required
                        maxlength="30"
                        autocomplete="off">
                    <div class="form-hint">Identitas unik kategori menggunakan huruf kapital, angka, dan garis bawah.</div>
                </div>

                <div class="form-group">
                    <label for="create_coa_id_default" class="form-label">
                        Akun Kredit COA Default
                    </label>
                    <select name="coa_id_default" id="create_coa_id_default" class="form-control form-control-select">
                        <option value="">Tanpa Akun Default (Pilih Saat Transaksi)</option>
                        @foreach($coaList as $coa)
                            <option value="{{ $coa->coa_id }}" {{ (string) old('coa_id_default') === (string) $coa->coa_id ? 'selected' : '' }}>
                                [{{ $coa->kode_akun }}] {{ $coa->nama_akun }} ({{ $coa->kategori_akun }})
                            </option>
                        @endforeach
                    </select>
                    <div class="form-hint">Akun kredit yang otomatis dipilih saat Bukti Kas Masuk diverifikasi oleh Akuntansi.</div>
                </div>

                <div class="form-group">
                    <label for="create_keterangan" class="form-label">Keterangan</label>
                    <textarea name="keterangan"
                        id="create_keterangan"
                        class="form-control"
                        rows="2"
                        placeholder="Catatan sumber penerimaan untuk kategori ini..."
                        maxlength="255">{{ old('keterangan') }}</textarea>
                </div>

                <div class="form-group">
                    <input type="hidden" name="active_st" value="0">
                    <label class="form-checkbox-label">
                        <input type="checkbox" name="active_st" value="1" checked>
                        <span>Aktifkan kategori ini untuk transaksi kas masuk</span>
                    </label>
                </div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn-modal-cancel" onclick="closeModal('modalCreateKategori')">
                    Batal
                </button>
                <button type="submit" class="btn-modal-submit">
                    Simpan Kategori
                </button>
            </div>
        </form>
    </div>
</div>
