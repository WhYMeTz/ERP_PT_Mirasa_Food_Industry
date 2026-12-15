{{-- ══════════════════════════════════════════════════════════════════════════ --}}
{{-- MODAL PENANDAAN PIUTANG TAK TERTAGIH (BAD DEBT AUDIT TRAIL)                --}}
{{-- ERP PT Mirasa Food Industry                                               --}}
{{-- ══════════════════════════════════════════════════════════════════════════ --}}

<div id="modalMarkMacet" class="modal-overlay" style="display: none; position: fixed; inset: 0; background: rgba(15, 23, 42, 0.58); backdrop-filter: blur(4px); -webkit-backdrop-filter: blur(4px); z-index: 99999; align-items: center; justify-content: center; padding: 1rem;">
    <div style="background: #ffffff; border-radius: 16px; width: 100%; max-width: 520px; box-shadow: 0 24px 55px rgba(15, 23, 42, 0.24); overflow: hidden; border: 1px solid #e2e8f0; animation: modalPop 0.2s ease-out;">

        {{-- HEADER MODAL --}}
        <div style="background: #fff1f2; border-bottom: 1px solid #fecdd3; padding: 1.05rem 1.35rem; display: flex; justify-content: space-between; align-items: center;">
            <div>
                <h3 style="font-size: 1rem; font-weight: 800; color: #881337; margin: 0;">
                    Tandai Piutang Tak Tertagih
                </h3>
                <span style="font-size: 0.75rem; color: #9f1239;">
                    Faktur: <strong id="macetModalFakturNoText" style="font-family: monospace;">-</strong> &bull; <span id="macetModalCustomerNmText">-</span>
                </span>
            </div>
            <button type="button" onclick="closeMacetModal()" aria-label="Tutup modal" style="width: 30px; height: 30px; border-radius: 9999px; border: 1px solid #fecdd3; background: #ffffff; font-size: 1.2rem; color: #9f1239; cursor: pointer; display: inline-flex; align-items: center; justify-content: center; line-height: 1;">&times;</button>
        </div>

        {{-- FORM PENANDAAN MACET --}}
        <form id="formMarkMacet" method="POST" action="" novalidate>
            @csrf

            <div style="padding: 1.2rem 1.35rem; display: flex; flex-direction: column; gap: 1rem;">

                {{-- Banner Edukasi & Penjelasan --}}
                <div style="background: #fff8f8; border: 1px solid #fed7aa; border-radius: 10px; padding: 0.85rem 1rem; font-size: 0.8125rem; color: #7c2d12; line-height: 1.45;">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.35rem;">
                        <span style="font-size: 0.75rem; color: #9a3412;">Nominal Piutang Tak Tertagih:</span>
                        <strong style="color: #b91c1c; font-family: monospace; font-size: 0.95rem;" id="macetModalSisaPiutangText">Rp 0</strong>
                    </div>
                    <p style="margin: 0; font-size: 0.75rem; color: #9a3412;">
                        <strong>Catatan Sistem:</strong> Tindakan ini <em>tidak menghapus</em> data faktur. Faktur akan dialihkan dari daftar tagihan aktif dan dicatat sebagai rekam jejak risiko kredit customer saat pemesanan baru.
                    </p>
                </div>

                {{-- Pilihan Alasan Cepat (Wajib Pilih Sadar) --}}
                <div>
                    <label for="macetKategoriSelect" style="display: block; font-size: 0.8rem; font-weight: 700; color: #334155; margin-bottom: 0.35rem;">
                        Kategori Alasan <span style="color: #ef4444;">*</span>
                    </label>
                    <select id="macetKategoriSelect" class="form-control" style="width: 100%; border: 1.5px solid #cbd5e1; border-radius: 8px; padding: 0.48rem 0.75rem; font-size: 0.84rem; color: #0f172a;" onchange="handleMacetCategoryChange(this.value)" required>
                        <option value="">-- Pilih Kategori Alasan --</option>
                        <option value="Toko Tutup / Pelanggan Bangkrut">Toko Tutup / Usaha Bangkrut</option>
                        <option value="Pelanggan Tidak Dapat Dihubungi (Kabur)">Pelanggan Tidak Dapat Dihubungi (Kabur)</option>
                        <option value="Sengketa Kualitas Barang / Retur">Sengketa Kualitas Barang / Retur Tertolak</option>
                        <option value="Wanprestasi / Menolak Bayar">Wanprestasi / Menolak Membayar</option>
                        <option value="LAINNYA">Lainnya (Ketik Manual)</option>
                    </select>
                </div>

                {{-- Detail Penjelasan Alasan (Audit Trail) --}}
                <div>
                    <label for="macetAlasanText" style="display: block; font-size: 0.8rem; font-weight: 700; color: #334155; margin-bottom: 0.35rem;">
                        Rincian Penjelasan / Alasan Audit <span style="color: #ef4444;">*</span>
                    </label>
                    <textarea id="macetAlasanText" name="alasan_macet" rows="3" class="form-control"
                              style="width: 100%; border: 1.5px solid #cbd5e1; border-radius: 8px; padding: 0.5rem 0.75rem; font-size: 0.84rem; resize: vertical; color: #0f172a;"
                              placeholder="Jelaskan alasan penandaan piutang tak tertagih ini secara rinci..." required></textarea>
                </div>

            </div>

            {{-- FOOTER MODAL (PILL BUTTONS) --}}
            <div style="background: #ffffff; border-top: 1px solid #f1f5f9; padding: 0.9rem 1.35rem 1.1rem; display: flex; justify-content: flex-end; gap: 0.6rem;">
                <button type="button" onclick="closeMacetModal()" style="background: #ffffff; color: #334155; border: 1px solid #cbd5e1; border-radius: 9999px; font-size: 0.8125rem; padding: 0.5rem 1.15rem; font-weight: 600; cursor: pointer;">
                    Batal
                </button>
                <button type="submit" style="font-size: 0.8125rem; font-weight: 700; background: #be123c; border: 1px solid #9f1239; border-radius: 9999px; color: #ffffff; padding: 0.5rem 1.25rem; display: inline-flex; align-items: center; gap: 0.4rem; cursor: pointer;">
                    <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                    <span>Simpan Rekam Jejak Tak Tertagih</span>
                </button>
            </div>
        </form>

    </div>
</div>

<style>
#modalMarkMacet .macet-input-error {
    border-color: #ef4444 !important;
    background-color: #fffaf0 !important;
    box-shadow: 0 0 0 3px rgba(239, 68, 68, 0.18) !important;
}
#modalMarkMacet .macet-error-msg {
    font-size: 0.72rem;
    font-weight: 500;
    color: #dc2626;
    margin-top: 0.25rem;
}
</style>

<script>
    function clearMacetErrors() {
        document.querySelectorAll('#modalMarkMacet .macet-input-error').forEach(el => el.classList.remove('macet-input-error'));
        document.querySelectorAll('#modalMarkMacet .macet-error-msg').forEach(el => el.remove());
    }

    function openMacetModal(fakturId, fakturNo, customerNm, sisaPiutang) {
        if (typeof window.closeAllActionDropdowns === 'function') {
            window.closeAllActionDropdowns();
        }
        const modal = document.getElementById('modalMarkMacet');
        const form = document.getElementById('formMarkMacet');
        if (!modal || !form) return;

        form.action = `/penjualan/faktur/${fakturId}/mark-macet`;

        document.getElementById('macetModalFakturNoText').innerText = fakturNo;
        document.getElementById('macetModalCustomerNmText').innerText = customerNm;
        document.getElementById('macetModalSisaPiutangText').innerText = 'Rp ' + Number(sisaPiutang).toLocaleString('id-ID');

        clearMacetErrors();
        const selKat = document.getElementById('macetKategoriSelect');
        if (selKat) selKat.value = '';
        const txt = document.getElementById('macetAlasanText');
        if (txt) txt.value = '';

        modal.style.display = 'flex';
    }

    function closeMacetModal() {
        clearMacetErrors();
        const modal = document.getElementById('modalMarkMacet');
        if (modal) modal.style.display = 'none';
    }

    function handleMacetCategoryChange(val) {
        const txt = document.getElementById('macetAlasanText');
        if (!txt) return;
        if (!val || val === 'LAINNYA') {
            txt.value = '';
            if (val === 'LAINNYA') txt.focus();
        } else {
            txt.value = val;
        }
    }

    document.addEventListener('DOMContentLoaded', function() {
        const modal = document.getElementById('modalMarkMacet');
        const form = document.getElementById('formMarkMacet');
        if (modal) {
            modal.addEventListener('click', function(e) {
                if (e.target === modal) closeMacetModal();
            });
        }
        if (form) {
            form.addEventListener('submit', function(e) {
                clearMacetErrors();
                const errors = [];
                let firstEl = null;

                const markErr = (el, msg) => {
                    if (el) {
                        el.classList.add('macet-input-error');
                        const msgEl = document.createElement('div');
                        msgEl.className = 'macet-error-msg';
                        msgEl.textContent = msg;
                        el.insertAdjacentElement('afterend', msgEl);
                        const onFix = () => {
                            el.classList.remove('macet-input-error');
                            if (el.nextElementSibling?.classList.contains('macet-error-msg')) el.nextElementSibling.remove();
                            el.removeEventListener('input', onFix);
                            el.removeEventListener('change', onFix);
                        };
                        el.addEventListener('input', onFix);
                        el.addEventListener('change', onFix);
                        if (!firstEl) firstEl = el;
                    }
                    errors.push(msg);
                };

                const selKat = document.getElementById('macetKategoriSelect');
                const txt = document.getElementById('macetAlasanText');
                if (selKat && !selKat.value) markErr(selKat, 'Kategori alasan wajib dipilih.');
                if (txt && txt.value.trim().length < 5) markErr(txt, 'Rincian alasan audit wajib diisi (minimal 5 karakter).');

                if (errors.length > 0) {
                    e.preventDefault();
                    if (typeof window.showErpToast === 'function') {
                        window.showErpToast({
                            type: 'error',
                            title: 'Terdapat ' + errors.length + ' data yang belum lengkap:',
                            items: errors,
                            duration: 6000
                        });
                    }
                    if (firstEl) try { firstEl.focus(); } catch (err) {}
                    return false;
                }
            });
        }
    });
</script>
