{{-- MODAL TAMBAH PERAN (ROLE) BARU (ALIGNED WITH MASTER DATA BARANG STANDARD) --}}
<div id="modalTambahRole" class="modal-backdrop" role="dialog" aria-modal="true" aria-labelledby="modalTambahRoleTitle">
    <div class="modal-dialog brg-modal-dialog" style="max-width: 540px;">
        <div class="brg-modal-header">
            <div class="brg-modal-title-wrap">
                <span class="brg-modal-icon">
                    <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"/>
                    </svg>
                </span>
                <div>
                    <h2 id="modalTambahRoleTitle" class="brg-modal-title">Tambah Peran Baru</h2>
                    <p class="brg-modal-subtitle">Registrasi peran operasional kustom untuk pengaturan hak akses ERP</p>
                </div>
            </div>
            <button type="button" class="brg-modal-close" onclick="closeModal('modalTambahRole')" aria-label="Tutup modal">
                <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>

        <form id="formTambahRole" action="{{ route('admin.roles.store') }}" method="POST" novalidate>
            @csrf
            <div class="brg-modal-body">
                <div class="brg-form-grid">
                    <div class="brg-form-group">
                        <label for="create_role_code" class="brg-form-label">Kode Peran <span class="brg-required">*</span></label>
                        <input type="text"
                               id="create_role_code"
                               name="role_cd"
                               class="brg-form-control brg-mono-input"
                               placeholder="ADMIN_PENJUALAN"
                               style="text-transform: uppercase;"
                               required
                               oninput="this.value = this.value.toUpperCase().replace(/[^A-Z0-9_]/g, '_'); clearRoleFieldError(this)">
                        <div class="field-error-text" data-error-for="create_role_code"></div>
                        <small class="brg-form-hint">Huruf kapital, angka, atau underscore (_).</small>
                    </div>

                    <div class="brg-form-group">
                        <label for="create_role_name" class="brg-form-label">Nama Peran Lengkap <span class="brg-required">*</span></label>
                        <input type="text"
                               id="create_role_name"
                               name="role_nm"
                               class="brg-form-control"
                               placeholder="Admin Penjualan & Order"
                               required
                               oninput="clearRoleFieldError(this)">
                        <div class="field-error-text" data-error-for="create_role_name"></div>
                    </div>
                </div>

                <div class="brg-form-group">
                    <label for="create_role_desc" class="brg-form-label">Deskripsi &amp; Tanggung Jawab</label>
                    <textarea id="create_role_desc"
                              name="desc_txt"
                              class="brg-form-control"
                              rows="2"
                              style="height: auto; padding-top: 0.55rem; padding-bottom: 0.55rem;"
                              placeholder="Mengelola Sales Order, surat jalan, dan tagihan pelanggan."></textarea>
                </div>

                <div class="brg-section-box" style="margin-bottom: 0;">
                    <div class="brg-label-row">
                        <label for="create_copy_from" class="brg-form-label">Salin Hak Akses Awal Dari</label>
                        <span class="brg-tag-chip">Opsional</span>
                    </div>
                    <select id="create_copy_from" name="copy_from_role" class="brg-form-control">
                        <option value="">Mulai dari kosong (semua izin nonaktif)</option>
                        @foreach ($allRoles as $r)
                            @if ($r->role_cd !== 'SUPERADMIN')
                                <option value="{{ $r->role_cd }}">{{ $r->role_nm }} ({{ $r->role_cd }})</option>
                            @endif
                        @endforeach
                    </select>
                    <small class="brg-form-hint">Mempercepat konfigurasi dengan menyalin centang izin dari peran yang sudah ada.</small>
                </div>
            </div>

            <div class="brg-modal-footer">
                <button type="button" class="brg-btn-secondary" onclick="resetRoleFormErrors('formTambahRole'); closeModal('modalTambahRole')">Batal</button>
                <button type="submit" class="brg-btn-primary">Simpan Peran</button>
            </div>
        </form>
    </div>
</div>

<script>
    window.clearRoleFieldError = window.clearRoleFieldError || function (input) {
        if (!input) return;
        input.classList.remove('is-invalid');
        const errEl = document.querySelector('.field-error-text[data-error-for="' + input.id + '"]');
        if (errEl) {
            errEl.textContent = '';
            errEl.classList.remove('is-visible');
        }
    };

    window.setRoleFieldError = window.setRoleFieldError || function (input, msg) {
        if (!input) return;
        input.classList.add('is-invalid');
        const errEl = document.querySelector('.field-error-text[data-error-for="' + input.id + '"]');
        if (errEl) {
            errEl.textContent = msg;
            errEl.classList.add('is-visible');
        }
    };

    window.resetRoleFormErrors = window.resetRoleFormErrors || function (formId) {
        const form = document.getElementById(formId);
        if (!form) return;
        form.querySelectorAll('.is-invalid').forEach(el => el.classList.remove('is-invalid'));
        form.querySelectorAll('.field-error-text.is-visible').forEach(el => {
            el.textContent = '';
            el.classList.remove('is-visible');
        });
    };

    (function () {
        const form = document.getElementById('formTambahRole');
        if (!form) return;
        form.addEventListener('submit', function (e) {
            let firstInvalid = null;
            const errors = [];
            const codeEl = document.getElementById('create_role_code');
            const nameEl = document.getElementById('create_role_name');

            clearRoleFieldError(codeEl);
            clearRoleFieldError(nameEl);

            if (!codeEl.value.trim()) {
                const msg = 'Kode peran wajib diisi (contoh: ADMIN_PENJUALAN).';
                setRoleFieldError(codeEl, msg);
                errors.push(msg);
                firstInvalid = firstInvalid || codeEl;
            }
            if (!nameEl.value.trim()) {
                const msg = 'Nama peran lengkap wajib diisi.';
                setRoleFieldError(nameEl, msg);
                errors.push(msg);
                firstInvalid = firstInvalid || nameEl;
            }

            if (firstInvalid) {
                e.preventDefault();
                if (typeof window.showErpToast === 'function') {
                    window.showErpToast({
                        type: 'error',
                        title: 'Periksa Isian Formulir',
                        items: errors,
                        duration: 7000,
                    });
                }
                firstInvalid.focus();
            }
        });
    })();
</script>
