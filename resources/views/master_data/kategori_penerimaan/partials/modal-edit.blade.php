<div id="modalEditKategori" class="modal-overlay" role="dialog" aria-modal="true" aria-labelledby="modalEditTitle">
    <div class="modal-dialog">
        <div class="modal-header">
            <div class="modal-title-wrap">
                <div class="modal-icon-badge badge-dark" aria-hidden="true">
                    <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                    </svg>
                </div>
                <h2 id="modalEditTitle" class="modal-title">Edit Kategori Kas Masuk</h2>
            </div>
            <button type="button" class="btn-close-modal" onclick="closeModal('modalEditKategori')" aria-label="Tutup dialog">
                <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        <form action="" method="POST" id="formEditKategori">
            @csrf
            @method('PUT')
            <div class="modal-body">
                <div class="form-group">
                    <label for="edit_nama_kategori" class="form-label">
                        Nama Kategori <span class="required-star" aria-hidden="true">*</span>
                    </label>
                    <input type="text"
                        name="nama_kategori"
                        id="edit_nama_kategori"
                        class="form-control"
                        required
                        maxlength="100"
                        autocomplete="off">
                </div>

                <div class="form-group">
                    <label for="edit_kode_kategori" class="form-label">
                        Kode Kategori <span class="required-star" aria-hidden="true">*</span>
                    </label>
                    <input type="text"
                        name="kode_kategori"
                        id="edit_kode_kategori"
                        class="form-control font-mono"
                        required
                        maxlength="30"
                        autocomplete="off">
                    <div class="form-hint">Kode unik pengidentifikasi kategori penerimaan.</div>
                </div>

                <div class="form-group">
                    <label for="edit_coa_id_default" class="form-label">
                        Akun Kredit COA Default
                    </label>
                    <select name="coa_id_default" id="edit_coa_id_default" class="form-control form-control-select">
                        <option value="">Tanpa Akun Default (Pilih Saat Transaksi)</option>
                        @foreach($coaList as $coa)
                            <option value="{{ $coa->coa_id }}">
                                [{{ $coa->kode_akun }}] {{ $coa->nama_akun }} ({{ $coa->kategori_akun }})
                            </option>
                        @endforeach
                    </select>
                    <div class="form-hint">Akun kredit yang otomatis dipilih saat transaksi kas masuk masuk proses jurnal.</div>
                </div>

                <div class="form-group">
                    <label for="edit_keterangan" class="form-label">Keterangan</label>
                    <textarea name="keterangan"
                        id="edit_keterangan"
                        class="form-control"
                        rows="2"
                        maxlength="255"></textarea>
                </div>

                <div class="form-group">
                    <input type="hidden" name="active_st" value="0">
                    <label class="form-checkbox-label">
                        <input type="checkbox" name="active_st" id="edit_active_st" value="1">
                        <span>Status kategori aktif (dapat dipilih di formulir kas masuk)</span>
                    </label>
                </div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn-modal-cancel" onclick="closeModal('modalEditKategori')">
                    Batal
                </button>
                <button type="submit" class="btn-modal-submit">
                    Perbarui Kategori
                </button>
            </div>
        </form>
    </div>
</div>
