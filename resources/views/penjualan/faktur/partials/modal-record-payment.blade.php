{{-- ══════════════════════════════════════════════════════════════════════════ --}}
{{-- MODAL PENCATATAN PEMBAYARAN FAKTUR PENJUALAN (BKM TERPUSAT)              --}}
{{-- Standar Monokrom Obsidian Slate + Validasi Inline & Konfirmasi Simpan     --}}
{{-- ══════════════════════════════════════════════════════════════════════════ --}}

<div id="modalRecordFakturPayment" class="modal-overlay" style="display: none; position: fixed; inset: 0; background: rgba(15, 23, 42, 0.58); backdrop-filter: blur(4px); -webkit-backdrop-filter: blur(4px); z-index: 99999; align-items: center; justify-content: center; padding: 1rem;">
    <div style="background: #ffffff; border-radius: 16px; width: 100%; max-width: 540px; box-shadow: 0 24px 55px rgba(15, 23, 42, 0.24); overflow: hidden; border: 1px solid #e2e8f0; animation: modalPop 0.2s ease-out;">

        {{-- HEADER MODAL (MONOKROM OBSIDIAN SLATE) --}}
        <div style="background: #ffffff; border-bottom: 1px solid #f1f5f9; padding: 1.1rem 1.35rem; display: flex; justify-content: space-between; align-items: center;">
            <div>
                <h3 style="font-size: 1rem; font-weight: 800; color: #0f172a; margin: 0; line-height: 1.3;">
                    Catat Pembayaran Faktur (BKM)
                </h3>
                <span style="font-size: 0.76rem; color: #64748b;">
                    Faktur: <strong id="fkModalFakturNoText" style="color: #0f172a; font-family: monospace;">-</strong> &bull; <span id="fkModalCustomerNmText">-</span>
                </span>
            </div>
            <button type="button" onclick="closeFakturPaymentModal()" aria-label="Tutup modal" style="width: 30px; height: 30px; border-radius: 9999px; border: 1px solid #e2e8f0; background: #ffffff; font-size: 1.2rem; color: #64748b; cursor: pointer; display: inline-flex; align-items: center; justify-content: center; line-height: 1;">&times;</button>
        </div>

        {{-- FORM PEMBAYARAN FAKTUR --}}
        <form id="formRecordFakturPayment" method="POST" action="" novalidate>
            @csrf

            <div style="padding: 1.2rem 1.35rem; display: flex; flex-direction: column; gap: 0.95rem;">

                {{-- Banner Ringkasan Piutang --}}
                <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px; padding: 0.85rem 1rem; display: grid; grid-template-columns: 1fr 1fr; gap: 0.75rem; font-size: 0.825rem;">
                    <div>
                        <span style="color: #64748b; font-size: 0.72rem; font-weight: 600; text-transform: uppercase; letter-spacing: 0.03em; display: block;">Total Nilai Faktur</span>
                        <strong style="color: #0f172a; font-family: monospace; font-size: 0.98rem;" id="fkModalTotalTagihanText">Rp 0</strong>
                    </div>
                    <div>
                        <span style="color: #64748b; font-size: 0.72rem; font-weight: 600; text-transform: uppercase; letter-spacing: 0.03em; display: block;">Sisa Piutang Berjalan</span>
                        <strong style="color: #b45309; font-family: monospace; font-size: 0.98rem;" id="fkModalSisaPiutangText">Rp 0</strong>
                    </div>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.75rem;">
                    {{-- Tanggal Terima --}}
                    <div>
                        <label for="fkModalTglTerima" style="display: block; font-size: 0.8rem; font-weight: 700; color: #334155; margin-bottom: 0.35rem;">
                            Tanggal Terima Kas <span style="color: #ef4444;">*</span>
                        </label>
                        <input id="fkModalTglTerima" type="date" name="tgl_terima" value="{{ date('Y-m-d') }}" class="form-control" style="width: 100%; border: 1.5px solid #cbd5e1; border-radius: 8px; padding: 0.48rem 0.75rem; font-size: 0.84rem; color: #0f172a;" required>
                    </div>

                    {{-- Metode Pembayaran --}}
                    <div>
                        <label for="fkModalMetode" style="display: block; font-size: 0.8rem; font-weight: 700; color: #334155; margin-bottom: 0.35rem;">
                            Metode Pembayaran <span style="color: #ef4444;">*</span>
                        </label>
                        <select id="fkModalMetode" name="metode_terima" class="form-control" style="width: 100%; border: 1.5px solid #cbd5e1; border-radius: 8px; padding: 0.48rem 0.75rem; font-size: 0.84rem; color: #0f172a;" required>
                            <option value="" selected>-- Pilih Metode Pembayaran --</option>
                            <option value="TRANSFER">Transfer Bank</option>
                            <option value="CASH">Tunai / Cash Kasir</option>
                            <option value="GIRO_CEK">Giro / Cek Bank</option>
                            <option value="EDC_QRIS">EDC / QRIS</option>
                        </select>
                    </div>
                </div>

                {{-- Akun Kas / Rekening Bank Tujuan (Otomatis menyesuaikan Metode Pembayaran) --}}
                <div>
                    <label for="fkModalKasBank" id="fkModalKasBankLabel" style="display: block; font-size: 0.8rem; font-weight: 700; color: #334155; margin-bottom: 0.35rem;">
                        Akun Kas / Rekening Bank Penerima <span style="color: #ef4444;">*</span>
                    </label>
                    <select id="fkModalKasBank" name="kas_bank_id" class="form-control" style="width: 100%; border: 1.5px solid #cbd5e1; border-radius: 8px; padding: 0.48rem 0.75rem; font-size: 0.84rem; color: #0f172a;" required>
                        <option value="" data-tipe="">-- Pilih Metode Pembayaran Terlebih Dahulu --</option>
                        @if(isset($kasBanks))
                            @foreach ($kasBanks as $kb)
                                <option value="{{ $kb->kas_bank_id }}" data-tipe="{{ strtoupper((string) ($kb->tipe_akun ?? 'BANK')) }}">
                                    [{{ $kb->kode_akun }}] {{ $kb->nama_akun }} (Saldo: Rp {{ number_format((float) $kb->saldo_berjalan, 0, ',', '.') }})
                                </option>
                            @endforeach
                        @endif
                    </select>
                </div>

                {{-- Nominal Pembayaran (Bisa Cicilan / Parsial) --}}
                <div>
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.35rem;">
                        <label for="fkModalNominalInput" style="font-size: 0.8rem; font-weight: 700; color: #334155;">
                            Nominal Diterima (Rp) <span style="color: #ef4444;">*</span>
                        </label>
                        <button type="button"
                                id="fkBtnSetFullPayment"
                                onclick="fillFakturFullPayment()"
                                style="background: #f8fafc; border: 1px solid #cbd5e1; border-radius: 9999px; color: #0f172a; font-size: 0.71rem; font-weight: 700; cursor: pointer; padding: 2px 10px;">
                            Set Bayar Penuh
                        </button>
                    </div>
                    <input type="number"
                           step="any"
                           min="1"
                           name="nominal"
                           id="fkModalNominalInput"
                           class="form-control"
                           placeholder="Masukkan nominal pelunasan atau cicilan"
                           style="width: 100%; border: 1.5px solid #cbd5e1; border-radius: 8px; padding: 0.5rem 0.75rem; font-size: 0.95rem; font-weight: 800; font-family: monospace; color: #0f172a;"
                           required>
                    <div style="font-size: 0.72rem; color: #64748b; margin-top: 0.25rem;">
                        Bisa diisi nominal cicilan/termin (parsial). Jika nominal &lt; sisa piutang, status faktur otomatis menjadi <strong>Sebagian</strong>.
                    </div>
                </div>

                <div id="fkModalPenyetorGrid" style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.75rem;">
                    {{-- Nama Penyetor (Terkunci sesuai Customer Faktur — Standar PO Pembelian) --}}
                    <div>
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.35rem;">
                            <label for="fkModalPenyetorInput" style="font-size: 0.8rem; font-weight: 700; color: #334155; margin: 0;">
                                Diterima Dari (Penyetor)
                            </label>
                            <span style="background: #fef3c7; color: #92400e; border: 1px solid #fde68a; font-size: 0.65rem; font-weight: 700; border-radius: 9999px; padding: 1px 8px;">Terkunci</span>
                        </div>
                        <div style="display: flex; align-items: center; gap: 0.55rem; background: #f0fdf4; border: 1.5px solid #86efac; border-radius: 8px; padding: 0.42rem 0.75rem; min-height: 38px;">
                            <span style="width: 20px; height: 20px; border-radius: 9999px; background: #22c55e; color: #ffffff; display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0;" aria-hidden="true">
                                <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"/></svg>
                            </span>
                            <input type="text" name="penyetor_nama" id="fkModalPenyetorInput" readonly tabindex="-1" style="flex: 1; min-width: 0; background: transparent; border: none; outline: none; padding: 0; font-size: 0.84rem; font-weight: 700; color: #0f172a; cursor: default;">
                        </div>
                    </div>

                    {{-- No. Referensi Bank (Otomatis sembunyi jika Tunai/Cash) --}}
                    <div id="fkModalNoRefWrap">
                        <label for="fkModalNoRef" id="fkModalNoRefLabel" style="display: block; font-size: 0.8rem; font-weight: 700; color: #334155; margin-bottom: 0.35rem;">
                            No. Ref Transfer Bank
                        </label>
                        <input id="fkModalNoRef" type="text" name="no_referensi_bank" placeholder="Contoh: TRF-BCA-98124" class="form-control" style="width: 100%; border: 1.5px solid #cbd5e1; border-radius: 8px; padding: 0.45rem 0.75rem; font-size: 0.825rem; color: #0f172a;">
                    </div>
                </div>

                {{-- Catatan --}}
                <div>
                    <label for="fkModalCatatanInput" style="display: block; font-size: 0.8rem; font-weight: 700; color: #334155; margin-bottom: 0.35rem;">
                        Catatan Transaksi
                    </label>
                    <input type="text" name="catatan" id="fkModalCatatanInput" class="form-control" style="width: 100%; border: 1.5px solid #cbd5e1; border-radius: 8px; padding: 0.45rem 0.75rem; font-size: 0.825rem; color: #0f172a;">
                </div>

                {{-- KONFIRMASI 2-LANGKAH SEBELUM POSTING BKM --}}
                <div id="fkBkmConfirmBox" style="display: none; background: #f8fafc; border: 1.5px solid #0f172a; border-radius: 10px; padding: 0.85rem 1rem;">
                    <div style="font-size: 0.82rem; font-weight: 800; color: #0f172a; margin-bottom: 0.3rem;">
                        Konfirmasi Posting Bukti Kas Masuk (BKM)
                    </div>
                    <div id="fkBkmConfirmText" style="font-size: 0.78rem; color: #334155; line-height: 1.45;"></div>
                    <div style="display: flex; justify-content: flex-end; gap: 0.5rem; margin-top: 0.75rem;">
                        <button type="button" id="fkBkmConfirmBack" style="background: #ffffff; color: #334155; border: 1px solid #cbd5e1; border-radius: 9999px; padding: 0.4rem 0.95rem; font-size: 0.775rem; font-weight: 600; cursor: pointer;">
                            Ubah Data
                        </button>
                        <button type="button" id="fkBkmConfirmPost" style="background: #0f172a; color: #ffffff; border: 1px solid #0f172a; border-radius: 9999px; padding: 0.4rem 1.05rem; font-size: 0.775rem; font-weight: 700; cursor: pointer;">
                            Ya, Posting BKM Sekarang
                        </button>
                    </div>
                </div>
            </div>

            {{-- FOOTER MODAL (PILL BUTTONS OBSIDIAN SLATE) --}}
            <div id="fkBkmFooterActions" style="background: #ffffff; border-top: 1px solid #f1f5f9; padding: 0.9rem 1.35rem 1.1rem; display: flex; justify-content: flex-end; gap: 0.6rem;">
                <button type="button" onclick="closeFakturPaymentModal()" style="background: #ffffff; color: #334155; border: 1px solid #cbd5e1; border-radius: 9999px; font-size: 0.8125rem; padding: 0.5rem 1.15rem; font-weight: 600; cursor: pointer;">
                    Batal
                </button>
                <button type="submit" id="fkBtnSubmitBkm" style="background: #0f172a; border: 1px solid #0f172a; color: #ffffff; border-radius: 9999px; font-size: 0.8125rem; padding: 0.5rem 1.25rem; font-weight: 700; display: inline-flex; align-items: center; gap: 0.4rem; cursor: pointer;">
                    <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                    <span>Simpan Bukti Kas Masuk (BKM)</span>
                </button>
            </div>
        </form>
    </div>
</div>

<style>
#modalRecordFakturPayment .bkm-input-error {
    border-color: #ef4444 !important;
    background-color: #fffaf0 !important;
    box-shadow: 0 0 0 3px rgba(239, 68, 68, 0.18) !important;
}
#modalRecordFakturPayment .bkm-error-msg {
    font-size: 0.72rem;
    font-weight: 500;
    color: #dc2626;
    margin-top: 0.25rem;
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('formRecordFakturPayment');
    const confirmBox = document.getElementById('fkBkmConfirmBox');
    const confirmText = document.getElementById('fkBkmConfirmText');
    const footerActions = document.getElementById('fkBkmFooterActions');
    const btnBack = document.getElementById('fkBkmConfirmBack');
    const btnPost = document.getElementById('fkBkmConfirmPost');
    if (!form) return;

    let bkmConfirmed = false;

    // Sinkronisasi dinamis Akun Kas vs Rekening Bank & No. Ref sesuai Metode Pembayaran
    const metodeSel = document.getElementById('fkModalMetode');
    const kasBankSel = document.getElementById('fkModalKasBank');
    const kasBankLabel = document.getElementById('fkModalKasBankLabel');
    const penyetorGrid = document.getElementById('fkModalPenyetorGrid');
    const noRefWrap = document.getElementById('fkModalNoRefWrap');
    const noRefLabel = document.getElementById('fkModalNoRefLabel');
    const noRefInput = document.getElementById('fkModalNoRef');

    function syncPaymentMethodUi() {
        if (!metodeSel || !kasBankSel) return;
        const method = metodeSel.value;
        const placeholderOpt = kasBankSel.querySelector('option[value=""]');
        const opts = Array.from(kasBankSel.options).filter(o => o.value !== '');

        if (!method) {
            if (kasBankLabel) {
                kasBankLabel.innerHTML = 'Akun Kas / Rekening Bank Penerima <span style="color: #ef4444;">*</span>';
            }
            if (placeholderOpt) placeholderOpt.textContent = '-- Pilih Metode Pembayaran Terlebih Dahulu --';
            opts.forEach(o => { o.hidden = true; o.disabled = true; });
            kasBankSel.value = '';
            if (noRefWrap && penyetorGrid) {
                noRefWrap.style.display = 'none';
                penyetorGrid.style.gridTemplateColumns = '1fr';
                if (noRefInput) noRefInput.value = '';
            }
            return;
        }

        const isCash = method === 'CASH';
        const targetTipe = isCash ? 'KAS' : 'BANK';

        if (kasBankLabel) {
            kasBankLabel.innerHTML = (isCash ? 'Akun Kas Penerima' : 'Rekening Bank Penerima') + ' <span style="color: #ef4444;">*</span>';
        }
        if (placeholderOpt) {
            placeholderOpt.textContent = isCash ? '-- Pilih Akun Kas --' : '-- Pilih Rekening Bank --';
        }

        const hasMatching = opts.some(o => (o.dataset.tipe || '').toUpperCase() === targetTipe);
        let firstVisibleVal = '';
        let currentStillValid = false;

        opts.forEach(o => {
            const match = !hasMatching || (o.dataset.tipe || '').toUpperCase() === targetTipe;
            o.hidden = !match;
            o.disabled = !match;
            if (match && !firstVisibleVal) firstVisibleVal = o.value;
            if (match && o.value === kasBankSel.value) currentStillValid = true;
        });

        if (!currentStillValid && firstVisibleVal) {
            kasBankSel.value = firstVisibleVal;
        }

        // Sembunyikan No. Ref Transfer Bank saat Tunai / Cash
        if (noRefWrap && penyetorGrid) {
            if (isCash) {
                noRefWrap.style.display = 'none';
                penyetorGrid.style.gridTemplateColumns = '1fr';
                if (noRefInput) noRefInput.value = '';
            } else {
                noRefWrap.style.display = 'block';
                penyetorGrid.style.gridTemplateColumns = '1fr 1fr';
                if (noRefLabel) {
                    noRefLabel.textContent = method === 'GIRO_CEK'
                        ? 'No. Giro / Cek'
                        : (method === 'EDC_QRIS' ? 'No. Ref QRIS / EDC' : 'No. Ref Transfer Bank');
                }
            }
        }
    }

    if (metodeSel) {
        metodeSel.addEventListener('change', syncPaymentMethodUi);
        syncPaymentMethodUi();
    }

    // Reset metode ke kosong & tutup dropdown aksi saat modal dibuka
    const origOpen = window.openFakturPaymentModal;
    if (typeof origOpen === 'function') {
        window.openFakturPaymentModal = function () {
            if (typeof window.closeAllActionDropdowns === 'function') {
                window.closeAllActionDropdowns();
            }
            origOpen.apply(this, arguments);
            if (metodeSel) metodeSel.value = '';
            resetConfirmState();
            form.querySelectorAll('.bkm-input-error').forEach(clearErr);
            syncPaymentMethodUi();
        };
    }

    const clearErr = (el) => {
        if (!el) return;
        el.classList.remove('bkm-input-error');
        const next = el.nextElementSibling;
        if (next && next.classList.contains('bkm-error-msg')) next.remove();
    };

    const markErr = (el, msg, errors) => {
        if (el) {
            el.classList.add('bkm-input-error');
            let msgEl = el.nextElementSibling;
            if (!msgEl || !msgEl.classList.contains('bkm-error-msg')) {
                msgEl = document.createElement('div');
                msgEl.className = 'bkm-error-msg';
                el.insertAdjacentElement('afterend', msgEl);
            }
            msgEl.textContent = msg;
            const onFix = () => {
                clearErr(el);
                el.removeEventListener('input', onFix);
                el.removeEventListener('change', onFix);
            };
            el.addEventListener('input', onFix);
            el.addEventListener('change', onFix);
        }
        errors.push(msg);
    };

    const resetConfirmState = () => {
        bkmConfirmed = false;
        if (confirmBox) confirmBox.style.display = 'none';
        if (footerActions) footerActions.style.display = 'flex';
    };

    if (btnBack) btnBack.addEventListener('click', resetConfirmState);
    if (btnPost) {
        btnPost.addEventListener('click', function () {
            bkmConfirmed = true;
            btnPost.disabled = true;
            btnPost.textContent = 'Memproses...';
            form.submit();
        });
    }

    // Reset konfirmasi saat modal ditutup
    const origClose = window.closeFakturPaymentModal;
    if (typeof origClose === 'function') {
        window.closeFakturPaymentModal = function () {
            resetConfirmState();
            form.querySelectorAll('.bkm-input-error').forEach(clearErr);
            origClose();
        };
    }

    form.addEventListener('submit', function (e) {
        if (bkmConfirmed) return true;
        e.preventDefault();

        form.querySelectorAll('.bkm-input-error').forEach(clearErr);
        const errors = [];
        let firstEl = null;
        const addErr = (el, msg) => {
            markErr(el, msg, errors);
            if (!firstEl && el) firstEl = el;
        };

        const kasBank = document.getElementById('fkModalKasBank');
        const tglTerima = document.getElementById('fkModalTglTerima');
        const metode = document.getElementById('fkModalMetode');
        const nominalInp = document.getElementById('fkModalNominalInput');
        const sisaText = document.getElementById('fkModalSisaPiutangText')?.textContent || '0';
        const maxSisa = parseFloat(sisaText.replace(/[^0-9]/g, '')) || 0;
        const nomVal = parseFloat(nominalInp?.value);

        if (kasBank && !kasBank.value) addErr(kasBank, 'Rekening Kas / Bank penerima wajib dipilih.');
        if (tglTerima && !tglTerima.value) addErr(tglTerima, 'Tanggal terima kas wajib diisi.');
        if (metode && !metode.value) addErr(metode, 'Metode pembayaran wajib dipilih.');
        if (!nominalInp || !nominalInp.value || isNaN(nomVal) || nomVal <= 0) {
            addErr(nominalInp, 'Nominal diterima harus lebih dari 0.');
        } else if (maxSisa > 0 && nomVal > maxSisa) {
            addErr(nominalInp, `Nominal tidak boleh melebihi sisa piutang (Rp ${maxSisa.toLocaleString('id-ID')}).`);
        }

        if (errors.length > 0) {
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

        const fakturNo = document.getElementById('fkModalFakturNoText')?.textContent?.trim() || '-';
        const bankLabel = kasBank && kasBank.selectedIndex >= 0 ? kasBank.options[kasBank.selectedIndex].textContent.split('(')[0].trim() : '-';
        const statusAkhir = (maxSisa > 0 && nomVal < maxSisa) ? 'Sebagian (Cicilan)' : 'LUNAS';

        if (confirmText) {
            confirmText.innerHTML = `Faktur <strong>${fakturNo}</strong> akan menerima pembayaran sebesar <strong>Rp ${Math.round(nomVal).toLocaleString('id-ID')}</strong> ke rekening <strong>${bankLabel}</strong> (Status akhir: <strong>${statusAkhir}</strong>).`;
        }
        if (confirmBox) confirmBox.style.display = 'block';
        if (footerActions) footerActions.style.display = 'none';
    });
});
</script>
