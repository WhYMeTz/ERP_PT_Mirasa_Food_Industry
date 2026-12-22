/**
 * Logika Interaktif QC Mobile Penerimaan Kemasan Sirkular - ERP PT Mirasa Food Industry
 * Khusus Form Mobile Lapangan Pintu Bongkar Muat (Single Vertical Flow)
 */

document.addEventListener('DOMContentLoaded', function () {
    // 1. Stepper Touch (+10, +1, -1, -10)
    window.stepQty = function (fieldId, delta) {
        const inp = document.getElementById(fieldId);
        if (!inp) return;

        let val = parseFloat(inp.value) || 0;
        val = Math.max(0, Math.round(val + delta));
        inp.value = val;
        window.calcMobileSortir();
    };

    // 2. Set Direct Qty (Quick Reset / Preset)
    window.setDirectQty = function (fieldId, val) {
        const inp = document.getElementById(fieldId);
        if (!inp) return;
        inp.value = Math.max(0, val);
        window.calcMobileSortir();
    };

    // 3. Quick Preset: Samakan dengan Surat Jalan DO
    window.setAllFromDo = function () {
        const inpKirim = document.getElementById('m_kirim_qty');
        const kirim = parseFloat(inpKirim?.value) || 0;

        const inpBaru = document.getElementById('m_baru_qty');
        const inpMulus = document.getElementById('m_mulus_qty');
        const inpBmg = document.getElementById('m_bmg_qty');
        const inpRusak = document.getElementById('m_rusak_qty');

        if (inpBaru) inpBaru.value = 0;
        if (inpMulus) inpMulus.value = kirim;
        if (inpBmg) inpBmg.value = 0;
        if (inpRusak) inpRusak.value = 0;

        window.calcMobileSortir();
    };

    // 4. Reset Semua Inputan Sortir Fisik
    window.resetAllSortir = function () {
        const inpBaru = document.getElementById('m_baru_qty');
        const inpMulus = document.getElementById('m_mulus_qty');
        const inpBmg = document.getElementById('m_bmg_qty');
        const inpRusak = document.getElementById('m_rusak_qty');

        if (inpBaru) inpBaru.value = 0;
        if (inpMulus) inpMulus.value = 0;
        if (inpBmg) inpBmg.value = 0;
        if (inpRusak) inpRusak.value = 0;

        window.calcMobileSortir();
    };

    // 4. Status Layak Pakai Standar (Puteran)
    window.setCycle = function (cycleNum) {
        // Fallback backward-compatibility jika dipanggil
        const inpPuteran = document.getElementById('m_puteran_ke');
        if (inpPuteran) inpPuteran.value = 1;
        window.calcMobileSortir();
    };

    // 4. Fleksibel Multi-DO Picker (Mode Toggle: Akumulatif vs Tautkan DO)
    const selectedDos = new Map();

    window.setSirkularDoMode = function (mode) {
        const isDo = mode === 'do';
        const wrap = document.getElementById('sirkDoPickerWrap');
        const btnAku = document.getElementById('btnModeAkumulatif');
        const btnDo = document.getElementById('btnModeDo');

        if (wrap) wrap.style.display = isDo ? 'block' : 'none';
        if (btnAku) btnAku.classList.toggle('active', !isDo);
        if (btnDo) btnDo.classList.toggle('active', isDo);

        if (!isDo && selectedDos.size > 0) {
            window.clearAllSelectedDo();
        } else if (isDo) {
            filterDoList();
        }
    };

    function filterDoList() {
        const q = (document.getElementById('m_do_search')?.value || '').trim().toLowerCase();
        const custId = document.getElementById('m_customer_id')?.value || '';
        const items = document.querySelectorAll('#m_do_list .sirk-do-item');

        items.forEach(el => {
            const matchSearch = !q || (el.dataset.search || '').includes(q);
            const matchCust = !custId || selectedDos.has(el.dataset.id) || String(el.dataset.customerId || '') === String(custId);
            el.style.display = (matchSearch && matchCust) ? 'flex' : 'none';
        });
    }

    function syncSelectedDoState() {
        const chipsWrap = document.getElementById('m_do_selected_chips');
        const hiddenWrap = document.getElementById('m_do_hidden_inputs');
        const badge = document.getElementById('m_do_selected_badge');
        const btnClear = document.getElementById('btnClearSelectedDo');

        if (chipsWrap) chipsWrap.innerHTML = '';
        if (hiddenWrap) hiddenWrap.innerHTML = '';

        let totalKirim = 0;
        let firstDo = null;

        selectedDos.forEach((info, id) => {
            if (!firstDo) firstDo = info;
            totalKirim += info.qty;

            if (hiddenWrap) {
                const inp = document.createElement('input');
                inp.type = 'hidden';
                inp.name = 'pengeluaran_ids[]';
                inp.value = id;
                hiddenWrap.appendChild(inp);
            }

            if (chipsWrap) {
                const chip = document.createElement('span');
                chip.className = 'sirk-do-chip';
                chip.innerHTML = `<span>${info.no}</span><button type="button" aria-label="Hapus" onclick="removeSelectedDo('${id}')">&times;</button>`;
                chipsWrap.appendChild(chip);
            }
        });

        const count = selectedDos.size;
        if (chipsWrap) chipsWrap.style.display = count > 0 ? 'flex' : 'none';
        if (btnClear) btnClear.style.display = count > 0 ? 'inline-flex' : 'none';
        if (badge) {
            badge.textContent = count > 0 ? `${count} DO Dipilih (${totalKirim.toLocaleString('id-ID')} Box)` : 'Akumulatif / Tanpa DO';
        }

        // Auto-fill Customer, Sopir, Nopol, Ekspedisi dari DO pertama jika belum terisi
        if (firstDo) {
            const custSel = document.getElementById('m_customer_id');
            if (custSel && !custSel.value && firstDo.customerId) {
                custSel.value = firstDo.customerId;
            }
            const supirInp = document.getElementById('m_supir_nm');
            if (supirInp && !supirInp.value && firstDo.supir) {
                supirInp.value = firstDo.supir;
            }
            const nopolInp = document.getElementById('m_nopol_kendaraan');
            if (nopolInp && !nopolInp.value && firstDo.nopol) {
                nopolInp.value = firstDo.nopol;
            }
            const ekspInp = document.getElementById('m_ekspedisi_nm');
            if (ekspInp && firstDo.ekspedisi) {
                ekspInp.value = firstDo.ekspedisi;
            }
        }

        const inpKirim = document.getElementById('m_kirim_qty');
        if (inpKirim) inpKirim.value = totalKirim;
        const statKirim = document.getElementById('m_stat_kirim');
        if (statKirim) statKirim.textContent = totalKirim.toLocaleString('id-ID');

        window.calcMobileSortir();
        filterDoList();
    }

    window.toggleDoSelection = function (el) {
        const id = el.dataset.id;
        if (!id) return;

        if (selectedDos.has(id)) {
            selectedDos.delete(id);
            el.classList.remove('selected');
        } else {
            selectedDos.set(id, {
                id,
                no: el.dataset.no || '',
                customerId: el.dataset.customerId || '',
                supir: el.dataset.supir || '',
                nopol: el.dataset.nopol || '',
                ekspedisi: el.dataset.ekspedisi || '',
                qty: parseFloat(el.dataset.qty) || 0,
            });
            el.classList.add('selected');
        }

        syncSelectedDoState();
    };

    window.removeSelectedDo = function (id) {
        selectedDos.delete(String(id));
        const el = document.querySelector(`#m_do_list .sirk-do-item[data-id="${id}"]`);
        if (el) el.classList.remove('selected');
        syncSelectedDoState();
    };

    window.clearAllSelectedDo = function () {
        selectedDos.clear();
        document.querySelectorAll('#m_do_list .sirk-do-item.selected').forEach(el => el.classList.remove('selected'));
        syncSelectedDoState();
    };

    const doSearchInp = document.getElementById('m_do_search');
    if (doSearchInp) {
        doSearchInp.addEventListener('input', filterDoList);
    }

    const custSelEl = document.getElementById('m_customer_id');
    if (custSelEl) {
        custSelEl.addEventListener('change', filterDoList);
    }

    // 6. Kalkulasi Live Rekonsiliasi & Indikator Selisih
    window.calcMobileSortir = function () {
        const inpKirim = document.getElementById('m_kirim_qty');
        const inpBaru = document.getElementById('m_baru_qty');
        const inpMulus = document.getElementById('m_mulus_qty');
        const inpBmg = document.getElementById('m_bmg_qty');
        const inpRusak = document.getElementById('m_rusak_qty');
        const inpKembali = document.getElementById('m_kembali_qty');
        const inpPuteran = document.getElementById('m_puteran_ke');
        const inpAfkir5x = document.getElementById('m_afkir_siklus_qty');

        const kirim = parseFloat(inpKirim?.value) || 0;
        const baru = parseFloat(inpBaru?.value) || 0;
        const mulus = parseFloat(inpMulus?.value) || 0;
        const bmg = parseFloat(inpBmg?.value) || 0;
        const rusak = parseFloat(inpRusak?.value) || 0;
        const cycleNum = parseInt(inpPuteran?.value, 10) || 1;

        const totalKembali = baru + mulus + bmg + rusak;
        if (inpKembali) inpKembali.value = totalKembali;
        if (inpAfkir5x) inpAfkir5x.value = 0;

        const selisih = Math.max(0, kirim - totalKembali);

        // Update Stat Badges
        const statKirim = document.getElementById('m_stat_kirim');
        const statKembali = document.getElementById('m_stat_kembali');
        const statSelisih = document.getElementById('m_stat_selisih');

        if (statKirim) statKirim.textContent = kirim.toLocaleString('id-ID');
        if (statKembali) statKembali.textContent = totalKembali.toLocaleString('id-ID');
        if (statSelisih) {
            statSelisih.textContent = selisih.toLocaleString('id-ID');
            statSelisih.style.color = selisih > 0 ? '#dc2626' : '#059669';
        }

        // Update Tally Footer Summary
        const textFooterKembali = document.getElementById('textFooterKembali');
        if (textFooterKembali) {
            textFooterKembali.textContent = totalKembali.toLocaleString('id-ID') + ' Pcs';
        }

        const textFooterSelisih = document.getElementById('textFooterSelisih');
        if (textFooterSelisih) {
            textFooterSelisih.textContent = selisih.toLocaleString('id-ID') + ' Pcs';
            textFooterSelisih.style.color = selisih > 0 ? '#dc2626' : '#059669';
        }

        const badgeFooterStatus = document.getElementById('badgeFooterStatus');
        if (badgeFooterStatus) {
            badgeFooterStatus.textContent = selisih.toLocaleString('id-ID') + ' Pcs';
        }

        const chipKirim = document.getElementById('chip_kirim_target');
        if (chipKirim) {
            chipKirim.textContent = kirim.toLocaleString('id-ID');
        }
    };

    // 6. Form Submit Protection
    const form = document.getElementById('formMobileSirkular');
    if (form) {
        form.addEventListener('submit', function (e) {
            const gudangSel = document.getElementById('m_gudang_id');
            if (gudangSel && !gudangSel.value) {
                alert('Silakan pilih Gudang Simpan terlebih dahulu.');
                gudangSel.focus();
                e.preventDefault();
                return;
            }

            const inpKembali = document.getElementById('m_kembali_qty');
            const totalKembali = parseFloat(inpKembali?.value) || 0;

            if (totalKembali <= 0) {
                const lanjut = confirm('Kuantitas fisik kembali masih 0 Pcs. Apakah Anda yakin ingin menyimpan?');
                if (!lanjut) {
                    e.preventDefault();
                    return;
                }
            }

            const btnSubmit = document.getElementById('btnBottomSubmit');
            if (btnSubmit) {
                btnSubmit.disabled = true;
                btnSubmit.innerHTML = `
                    <svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24" class="spin-animate">
                        <circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" fill="none" opacity="0.3"></circle>
                        <path fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                    </svg>
                    <span>Menyimpan Penerimaan...</span>
                `;
            }
        });
    }

    // Inisialisasi awal saat halaman dimuat
    window.calcMobileSortir();
});
