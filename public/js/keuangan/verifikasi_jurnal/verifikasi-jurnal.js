/**
 * VERIFIKASI JURNAL KAS KELUAR - ERP PT MIRASA FOOD INDUSTRY
 * Location: public/js/keuangan/verifikasi_jurnal/verifikasi-jurnal.js
 */

let activeDropdownMenu = null;

// ==========================================================================
// 1. SMART ACTION DROPDOWN (Standard AGENTS.md)
// ==========================================================================
window.toggleSmartActionDropdown = function (button, event, menuId) {
    if (event) {
        event.stopPropagation();
        event.preventDefault();
    }

    const menu = document.getElementById(menuId);
    if (!menu) return;

    if (activeDropdownMenu && activeDropdownMenu === menu) {
        closeAllActionDropdowns();
        return;
    }

    closeAllActionDropdowns();

    const rect = button.getBoundingClientRect();
    menu.style.display = 'block';
    menu.style.position = 'fixed';

    const menuWidth = 185;
    const menuHeight = menu.offsetHeight || 120;
    const windowHeight = window.innerHeight;
    const windowWidth = window.innerWidth;

    let top = rect.bottom + 4;
    let left = rect.right - menuWidth;

    if (top + menuHeight > windowHeight - 10) {
        top = Math.max(10, rect.top - menuHeight - 4);
    }

    if (left < 10) {
        left = 10;
    } else if (left + menuWidth > windowWidth - 10) {
        left = windowWidth - menuWidth - 10;
    }

    menu.style.top = top + 'px';
    menu.style.left = left + 'px';

    activeDropdownMenu = menu;
};

window.closeAllActionDropdowns = function () {
    if (activeDropdownMenu) {
        activeDropdownMenu.style.display = 'none';
        activeDropdownMenu = null;
    }
};

document.addEventListener('click', function (e) {
    if (activeDropdownMenu && !activeDropdownMenu.contains(e.target) && !e.target.closest('.btn-action-trigger')) {
        closeAllActionDropdowns();
    }
});

window.addEventListener('scroll', function () {
    if (activeDropdownMenu) {
        closeAllActionDropdowns();
    }
}, true);

// ==========================================================================
// 2. TABEL BATCH SELECTION & INDICATORS
// ==========================================================================
window.onRowCheckboxChange = function (checkbox) {
    const row = checkbox.closest('.vj-table-row');
    if (row) {
        if (checkbox.checked) {
            row.classList.add('row-selected');
        } else {
            row.classList.remove('row-selected');
        }
    }
    updateBatchToolbarState();
};

window.toggleSelectAll = function (masterCheckbox) {
    const isChecked = masterCheckbox.checked;
    const visibleRows = getVisibleRows();

    visibleRows.forEach(row => {
        // Hanya centang baris yang sudah siap jurnal (memiliki akun COA) bila master dicentang
        const isReady = row.getAttribute('data-ready') === '1';
        const checkbox = row.querySelector('.vj-row-checkbox');
        if (checkbox) {
            if (isChecked) {
                if (isReady) {
                    checkbox.checked = true;
                    row.classList.add('row-selected');
                } else {
                    checkbox.checked = false;
                    row.classList.remove('row-selected');
                }
            } else {
                checkbox.checked = false;
                row.classList.remove('row-selected');
            }
        }
    });

    updateBatchToolbarState();
};

function getVisibleRows() {
    const rows = document.querySelectorAll('.vj-table-row');
    return Array.from(rows).filter(row => row.style.display !== 'none');
}

function updateBatchToolbarState() {
    const checkboxes = document.querySelectorAll('.vj-row-checkbox:checked');
    const count = checkboxes.length;

    let totalNominal = 0;
    checkboxes.forEach(cb => {
        const row = cb.closest('.vj-table-row');
        if (row) {
            const nominal = parseFloat(row.getAttribute('data-nominal') || 0);
            totalNominal += nominal;
        }
    });

    const badge = document.getElementById('selectedCountBadge');
    const totalBadge = document.getElementById('selectedTotalBadge');
    const btnBatch = document.getElementById('btnBatchVerify');

    if (badge) {
        badge.textContent = `${count} BKK Terpilih`;
        if (count > 0) {
            badge.classList.add('active');
        } else {
            badge.classList.remove('active');
        }
    }

    if (totalBadge) {
        if (count > 0) {
            totalBadge.style.display = 'inline-block';
            totalBadge.textContent = `(Rp ${formatRupiah(totalNominal)})`;
        } else {
            totalBadge.style.display = 'none';
        }
    }

    if (btnBatch) {
        btnBatch.disabled = count === 0;
    }

    // Periksa status master checkbox
    const masterCheckbox = document.getElementById('checkAllReady');
    if (masterCheckbox) {
        const visibleReadyRows = getVisibleRows().filter(r => r.getAttribute('data-ready') === '1');
        if (visibleReadyRows.length > 0) {
            const allChecked = visibleReadyRows.every(r => {
                const cb = r.querySelector('.vj-row-checkbox');
                return cb && cb.checked;
            });
            masterCheckbox.checked = allChecked && count > 0;
        } else {
            masterCheckbox.checked = false;
        }
    }
}

// ==========================================================================
// 3. COA DROPDOWN & DYNAMIC STATUS
// ==========================================================================
window.onCoaSelectChange = function (bkkId) {
    const select = document.getElementById(`coa_select_${bkkId}`);
    const row = document.getElementById(`row-bkk-${bkkId}`);
    const badgeWrap = document.getElementById(`coa_badge_${bkkId}`);

    if (!select || !row || !badgeWrap) return;

    const val = select.value;
    if (val) {
        row.setAttribute('data-ready', '1');
        row.classList.remove('row-unmapped');
        row.classList.add('row-ready');
        badgeWrap.innerHTML = `
            <span class="vj-status-pill vj-status-ready">
                <span class="vj-status-dot"></span> Sesuai Kategori
            </span>
        `;
    } else {
        row.setAttribute('data-ready', '0');
        row.classList.remove('row-ready');
        row.classList.add('row-unmapped');
        badgeWrap.innerHTML = `
            <span class="vj-status-pill vj-status-unmapped">
                <span class="vj-status-dot"></span> Perlu Dipilih
            </span>
        `;
    }

    recalculateTabCounts();
    updateBatchToolbarState();
};

function recalculateTabCounts() {
    const rows = document.querySelectorAll('.vj-table-row');
    let readyCount = 0;
    let unmappedCount = 0;

    rows.forEach(r => {
        if (r.getAttribute('data-ready') === '1') {
            readyCount++;
        } else {
            unmappedCount++;
        }
    });

    const readyBadge = document.getElementById('tabCountReady');
    const unmappedBadge = document.getElementById('tabCountUnmapped');

    if (readyBadge) readyBadge.textContent = readyCount;
    if (unmappedBadge) unmappedBadge.textContent = unmappedCount;
}

// ==========================================================================
// 4. QUICK FILTER TABS (CLIENT-SIDE INSTANT FILTER)
// ==========================================================================
window.applyClientFilter = function (filterType, tabButton) {
    const tabs = document.querySelectorAll('.vj-quick-tab');
    tabs.forEach(t => t.classList.remove('active'));
    tabButton.classList.add('active');

    const rows = document.querySelectorAll('.vj-table-row');
    rows.forEach(row => {
        const isReady = row.getAttribute('data-ready') === '1';
        if (filterType === 'all') {
            row.style.display = '';
        } else if (filterType === 'ready') {
            row.style.display = isReady ? '' : 'none';
        } else if (filterType === 'unmapped') {
            row.style.display = !isReady ? '' : 'none';
        }
    });

    updateBatchToolbarState();
};

// ==========================================================================
// 5. SINGLE VERIFICATION (AKSI CEPAT 1 BARIS)
// ==========================================================================
window.verifySingleBkk = async function (bkkId) {
    const select = document.getElementById(`coa_select_${bkkId}`);
    const dateInput = document.getElementById(`tgl_jurnal_${bkkId}`);
    const btn = document.getElementById(`btnVerifySingle_${bkkId}`);

    if (!select || !select.value) {
        showEnterpriseAlert('Pilih Akun Beban', 'Silakan pilih Pos Akun Beban (COA Debit) terlebih dahulu untuk menerbitkan Jurnal Umum.');
        if (select) select.focus();
        return;
    }

    const coaId = select.value;
    const tglJurnal = dateInput ? dateInput.value : '';

    if (btn) {
        btn.disabled = true;
        btn.innerHTML = `
            <svg class="animate-spin" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor">
                <circle cx="12" cy="12" r="10" stroke-width="4" stroke="currentColor" stroke-dasharray="32" stroke-linecap="round" style="opacity: 0.25;"></circle>
            </svg>
            <span>Memproses...</span>
        `;
    }

    try {
        const url = `${window.vjConfig.singleBaseUrl}/${bkkId}`;
        const response = await fetch(url, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': window.vjConfig.csrfToken,
                'Accept': 'application/json'
            },
            body: JSON.stringify({
                coa_id: coaId,
                tgl_jurnal: tglJurnal
            })
        });

        const data = await response.json();

        if (response.ok && data.success) {
            // Animasi penghapusan baris yang telah diverifikasi
            const row = document.getElementById(`row-bkk-${bkkId}`);
            if (row) {
                row.style.transition = 'opacity 0.25s ease-out, transform 0.25s ease-out';
                row.style.opacity = '0';
                row.style.transform = 'translateX(20px)';
                setTimeout(() => {
                    row.remove();
                    recalculateTabCounts();
                    updateBatchToolbarState();
                    checkIfTableEmpty();
                }, 260);
            }
        } else {
            showEnterpriseAlert('Gagal Verifikasi', data.message || 'Terjadi kesalahan sistem saat menerbitkan jurnal.');
            if (btn) {
                btn.disabled = false;
                btn.innerHTML = `
                    <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                    </svg>
                    <span>Verifikasi</span>
                `;
            }
        }
    } catch (err) {
        showEnterpriseAlert('Kesalahan Koneksi', 'Gagal menghubungi server: ' + err.message);
        if (btn) {
            btn.disabled = false;
            btn.innerHTML = `
                <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                </svg>
                <span>Verifikasi</span>
            `;
        }
    }
};

function checkIfTableEmpty() {
    const rows = document.querySelectorAll('.vj-table-row');
    if (rows.length === 0) {
        window.location.reload();
    }
}

// ==========================================================================
// 6. BATCH VERIFICATION MODAL & SUBMISSION
// ==========================================================================
window.openBatchConfirmModal = function () {
    const checkedCheckboxes = document.querySelectorAll('.vj-row-checkbox:checked');
    if (checkedCheckboxes.length === 0) {
        showEnterpriseAlert('Peringatan', 'Pilih minimal satu transaksi Kas Keluar untuk diverifikasi.');
        return;
    }

    // Periksa apakah ada baris terpilih yang belum punya COA
    let unmappedBkk = [];
    let items = [];
    let totalNominal = 0;

    checkedCheckboxes.forEach(cb => {
        const bkkId = cb.value;
        const row = document.getElementById(`row-bkk-${bkkId}`);
        const select = document.getElementById(`coa_select_${bkkId}`);
        const dateInput = document.getElementById(`tgl_jurnal_${bkkId}`);
        const bkkNo = row.getAttribute('data-bkk-no');
        const nominal = parseFloat(row.getAttribute('data-nominal') || 0);

        if (!select || !select.value) {
            unmappedBkk.push(bkkNo);
        } else {
            const selectedOpt = select.options[select.selectedIndex];
            items.push({
                bkk_id: bkkId,
                bkk_no: bkkNo,
                nominal: nominal,
                coa_id: select.value,
                coa_name: selectedOpt ? selectedOpt.textContent.trim() : '-',
                tgl_jurnal: dateInput ? dateInput.value : ''
            });
            totalNominal += nominal;
        }
    });

    if (unmappedBkk.length > 0) {
        showEnterpriseAlert(
            'Pos Akun Beban Belum Lengkap',
            `Transaksi berikut belum dipetakan pos akun bebannya:\n• ${unmappedBkk.slice(0, 5).join('\n• ')}${unmappedBkk.length > 5 ? '\n...dan ' + (unmappedBkk.length - 5) + ' lainnya.' : ''}\n\nSilakan pilih akun beban terlebih dahulu.`
        );
        return;
    }

    // Tampilkan data di modal konfirmasi
    document.getElementById('batchConfirmCount').textContent = `${items.length} Dokumen`;
    document.getElementById('batchConfirmTotal').textContent = `Rp ${formatRupiah(totalNominal)}`;

    const previewList = document.getElementById('batchPreviewList');
    if (previewList) {
        previewList.innerHTML = items.map(item => `
            <div class="vj-preview-row">
                <div>
                    <strong style="font-family: monospace; color: #0f172a;">${item.bkk_no}</strong>
                    <span style="color: #64748b; margin-left: 6px;">${item.coa_name}</span>
                </div>
                <div style="font-weight: 700; color: #0f172a; font-feature-settings: 'tnum';">
                    Rp ${formatRupiah(item.nominal)}
                </div>
            </div>
        `).join('');
    }

    // Simpan items sementara di window
    window.vjPendingBatchItems = items;

    const modal = document.getElementById('modalConfirmBatch');
    if (modal) {
        modal.style.display = 'flex';
    }
};

window.closeBatchConfirmModal = function () {
    const modal = document.getElementById('modalConfirmBatch');
    if (modal) {
        modal.style.display = 'none';
    }
    window.vjPendingBatchItems = null;
};

window.submitBatchVerification = async function () {
    if (!window.vjPendingBatchItems || window.vjPendingBatchItems.length === 0) {
        closeBatchConfirmModal();
        return;
    }

    const btnExecute = document.getElementById('btnExecuteBatch');
    const btnCancel = document.getElementById('btnCancelBatch');

    if (btnExecute) {
        btnExecute.disabled = true;
        btnExecute.innerHTML = `
            <svg class="animate-spin" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor">
                <circle cx="12" cy="12" r="10" stroke-width="4" stroke="currentColor" stroke-dasharray="32" stroke-linecap="round" style="opacity: 0.25;"></circle>
            </svg>
            <span>Menerbitkan ${window.vjPendingBatchItems.length} Jurnal...</span>
        `;
    }
    if (btnCancel) btnCancel.disabled = true;

    try {
        const payload = {
            items: window.vjPendingBatchItems.map(it => ({
                bkk_id: parseInt(it.bkk_id, 10),
                coa_id: parseInt(it.coa_id, 10),
                tgl_jurnal: it.tgl_jurnal || null
            }))
        };

        const response = await fetch(window.vjConfig.batchUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': window.vjConfig.csrfToken,
                'Accept': 'application/json'
            },
            body: JSON.stringify(payload)
        });

        const data = await response.json();

        if (response.ok && data.success) {
            closeBatchConfirmModal();
            window.location.reload();
        } else {
            showEnterpriseAlert('Gagal Verifikasi Masal', data.message || 'Terjadi kesalahan saat memproses verifikasi masal.');
            if (btnExecute) {
                btnExecute.disabled = false;
                btnExecute.innerHTML = `
                    <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                    </svg>
                    <span>Ya, Terbitkan Jurnal Sekarang</span>
                `;
            }
            if (btnCancel) btnCancel.disabled = false;
        }
    } catch (err) {
        showEnterpriseAlert('Kesalahan Koneksi', 'Gagal menghubungi server: ' + err.message);
        if (btnExecute) {
            btnExecute.disabled = false;
            btnExecute.innerHTML = `
                <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                </svg>
                <span>Ya, Terbitkan Jurnal Sekarang</span>
            `;
        }
        if (btnCancel) btnCancel.disabled = false;
    }
};

// ==========================================================================
// 7. DETAIL MODAL (MODAL RINCIAN ITEM & PREVIEW JURNAL BKK)
// ==========================================================================
let currentDetailBkkId = null;

window.openDetailModal = function (bkkId) {
    closeAllActionDropdowns();

    const row = document.getElementById(`row-bkk-${bkkId}`);
    if (!row) return;

    currentDetailBkkId = bkkId;

    const bkkNo = row.getAttribute('data-bkk-no');
    const tgl = row.getAttribute('data-tgl');
    const kasBank = row.getAttribute('data-kas-bank');
    const lampiranUrl = row.getAttribute('data-lampiran-url');
    const penerima = row.getAttribute('data-penerima');
    const pemohon = row.getAttribute('data-pemohon');
    const metode = row.getAttribute('data-metode');
    const catatan = row.getAttribute('data-catatan');
    const totalFormatted = row.getAttribute('data-nominal-formatted');
    const itemsJson = row.getAttribute('data-items');

    document.getElementById('dtlBkkNo').textContent = bkkNo || '-';
    document.getElementById('dtlTglKeluar').textContent = tgl || '-';
    document.getElementById('dtlKasBank').textContent = kasBank || '-';
    document.getElementById('dtlPenerima').textContent = penerima || '-';
    document.getElementById('dtlPemohon').textContent = pemohon || '-';
    document.getElementById('dtlMetodeBayar').textContent = metode || '-';
    document.getElementById('dtlTotalNominal').textContent = totalFormatted || 'Rp 0';

    const noteWrap = document.getElementById('dtlNoteWrapper');
    const noteText = document.getElementById('dtlNoteText');
    if (catatan && catatan.trim()) {
        noteWrap.style.display = 'block';
        noteText.textContent = catatan;
    } else {
        noteWrap.style.display = 'none';
    }

    const lampiranWrap = document.getElementById('dtlBkkLampiranWrapper');
    const lampiranLink = document.getElementById('dtlBkkLampiranLink');
    if (lampiranWrap && lampiranLink) {
        if (lampiranUrl) {
            lampiranLink.href = lampiranUrl;
            lampiranWrap.classList.remove('vj-hidden');
        } else {
            lampiranLink.href = '#';
            lampiranWrap.classList.add('vj-hidden');
        }
    }

    const tableBody = document.getElementById('dtlItemsTableBody');
    if (tableBody) {
        try {
            const items = JSON.parse(itemsJson || '[]');
            if (items.length > 0) {
                tableBody.innerHTML = items.map((it, idx) => `
                    <tr>
                        <td style="text-align: center; color: #64748b;">${idx + 1}</td>
                        <td style="font-weight: 600; color: #0f172a;">${escapeHtml(it.uraian)}</td>
                        <td style="text-align: center;">${it.qty} ${escapeHtml(it.satuan)}</td>
                        <td style="text-align: right; font-feature-settings: 'tnum';">Rp ${formatRupiah(it.harga_satuan)}</td>
                        <td style="text-align: right; font-weight: 700; color: #0f172a; font-feature-settings: 'tnum';">Rp ${formatRupiah(it.nominal)}</td>
                    </tr>
                `).join('');
            } else {
                tableBody.innerHTML = `<tr><td colspan="5" style="text-align: center; color: #94a3b8; padding: 1rem;">Tidak ada item rincian.</td></tr>`;
            }
        } catch (e) {
            tableBody.innerHTML = `<tr><td colspan="5" style="text-align: center; color: #dc2626; padding: 1rem;">Gagal membaca rincian item.</td></tr>`;
        }
    }

    const rowCoaSelect = document.getElementById(`coa_select_${bkkId}`);
    const modalCoaSelect = document.getElementById('dtlBkkCoaSelect');
    if (modalCoaSelect && rowCoaSelect) {
        modalCoaSelect.value = rowCoaSelect.value || '';
    }
    renderBkkJournalPreview(bkkId);

    const linkSlip = document.getElementById('dtlLinkSlip');
    if (linkSlip) {
        linkSlip.href = `${window.vjConfig.showBaseUrl}/${bkkId}`;
    }

    const modal = document.getElementById('modalDetailBkk');
    if (modal) {
        modal.style.display = 'flex';
    }
};

window.onModalBkkCoaChange = function (coaId) {
    if (!currentDetailBkkId) return;
    const rowCoaSelect = document.getElementById(`coa_select_${currentDetailBkkId}`);
    if (rowCoaSelect) {
        rowCoaSelect.value = coaId || '';
        onCoaSelectChange(currentDetailBkkId);
    }
    renderBkkJournalPreview(currentDetailBkkId);
};

function renderBkkJournalPreview(bkkId) {
    const row = document.getElementById(`row-bkk-${bkkId}`);
    const tbody = document.getElementById('dtlBkkJurnalBody');
    const elDebet = document.getElementById('dtlBkkJurnalDebet');
    const elKredit = document.getElementById('dtlBkkJurnalKredit');
    const elStatus = document.getElementById('dtlBkkBalanceStatus');
    const modalCoaSelect = document.getElementById('dtlBkkCoaSelect');
    if (!row || !tbody) return;

    const nominal = parseFloat(row.getAttribute('data-nominal') || 0);
    const kasKode = row.getAttribute('data-kas-coa-kode') || '1100';
    const kasNama = row.getAttribute('data-kas-coa-nama') || 'Kas Fisik';

    const selectedOpt = modalCoaSelect && modalCoaSelect.value
        ? modalCoaSelect.options[modalCoaSelect.selectedIndex]
        : null;
    const hasCoa = Boolean(selectedOpt && modalCoaSelect.value);
    const bebanKode = hasCoa ? (selectedOpt.getAttribute('data-kode') || '-') : '-';
    const bebanNama = hasCoa ? (selectedOpt.getAttribute('data-nama') || '-') : 'Pilih Akun Beban (COA Lawan) di atas';

    const nominalFormatted = `Rp ${formatRupiah(nominal)}`;
    tbody.innerHTML = `
        <tr>
            <td class="font-mono">${escapeHtml(bebanKode)}</td>
            <td class="${hasCoa ? '' : 'vj-empty-cell'}">${escapeHtml(bebanNama)}</td>
            <td class="text-right font-mono">${nominalFormatted}</td>
            <td class="text-right font-mono">Rp 0</td>
        </tr>
        <tr>
            <td class="font-mono">${escapeHtml(kasKode)}</td>
            <td>${escapeHtml(kasNama)}</td>
            <td class="text-right font-mono">Rp 0</td>
            <td class="text-right font-mono">${nominalFormatted}</td>
        </tr>
    `;

    if (elDebet) elDebet.textContent = nominalFormatted;
    if (elKredit) elKredit.textContent = nominalFormatted;

    if (elStatus) {
        const textSpan = elStatus.querySelector('.vj-balance-text');
        if (hasCoa && nominal > 0) {
            elStatus.classList.remove('unbalanced');
            if (textSpan) textSpan.textContent = 'Balanced';
        } else {
            elStatus.classList.add('unbalanced');
            if (textSpan) textSpan.textContent = hasCoa ? 'Nominal 0' : 'Akun Lawan Belum Dipilih';
        }
    }
}

window.verifyFromDetailModalBkk = function () {
    if (!currentDetailBkkId) return;
    const modalCoaSelect = document.getElementById('dtlBkkCoaSelect');
    if (!modalCoaSelect || !modalCoaSelect.value) {
        showEnterpriseAlert('Pilih Akun Beban', 'Silakan pilih Pos Akun Beban (COA Debit) terlebih dahulu untuk menerbitkan Jurnal Umum.');
        if (modalCoaSelect) modalCoaSelect.focus();
        return;
    }
    const id = currentDetailBkkId;
    closeDetailModal();
    verifySingleBkk(id);
};

window.voidFromDetailModalBkk = function () {
    if (!currentDetailBkkId) return;
    const row = document.getElementById(`row-bkk-${currentDetailBkkId}`);
    const bkkNo = row ? row.getAttribute('data-bkk-no') : '-';
    const id = currentDetailBkkId;
    closeDetailModal();
    openVoidModal(id, bkkNo);
};

window.closeDetailModal = function () {
    const modal = document.getElementById('modalDetailBkk');
    if (modal) {
        modal.style.display = 'none';
    }
    currentDetailBkkId = null;
};

// ==========================================================================
// 8. VOID MODAL (PEMBATALAN TRANSAKSI DRAFT)
// ==========================================================================
window.openVoidModal = function (bkkId, bkkNo) {
    closeAllActionDropdowns();

    const form = document.getElementById('formVoidBkk');
    if (form) {
        form.action = `${window.vjConfig.voidBaseUrl}/${bkkId}/void`;
    }

    document.getElementById('voidBkkNo').textContent = bkkNo || '-';
    const inputAlasan = document.getElementById('alasanVoidInput');
    if (inputAlasan) {
        inputAlasan.value = '';
    }

    const modal = document.getElementById('modalVoidBkk');
    if (modal) {
        modal.style.display = 'flex';
    }
};

window.closeVoidModal = function () {
    const modal = document.getElementById('modalVoidBkk');
    if (modal) {
        modal.style.display = 'none';
    }
};

// ==========================================================================
// 9. UTILITIES & INITIALIZATION
// ==========================================================================
function formatRupiah(amount) {
    const num = Math.round(Number(amount) || 0);
    return num.toLocaleString('id-ID');
}

function escapeHtml(str) {
    if (!str) return '';
    return String(str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}

function showEnterpriseAlert(title, message, isSuccess = false) {
    const container = document.getElementById('vjToastContainer');
    if (!container) return;

    const toast = document.createElement('div');
    toast.className = 'vj-toast';
    if (isSuccess) {
        toast.style.borderLeftColor = '#059669';
    }
    toast.innerHTML = `
        <div class="vj-toast-title">${escapeHtml(title)}</div>
        <div class="vj-toast-msg">${escapeHtml(message)}</div>
    `;
    container.appendChild(toast);

    setTimeout(() => {
        toast.remove();
    }, 5000);
}

// Global Keyboard Handler (Escape key)
document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') {
        closeAllActionDropdowns();
        closeAllCoaDropdowns();
        closeDetailModal();
        closeDetailModalBkm();
        closeBatchConfirmModal();
        closeBatchConfirmModalBkm();
        closeVoidModal();
        closeVoidModalBkm();
        closeFakturPreviewModal();
        closeBatchConfirmModalFaktur();
    }
});

// Click outside handler for Searchable COA Pickers
document.addEventListener('click', function (e) {
    if (!e.target.closest('.vj-coa-picker-wrapper')) {
        closeAllCoaDropdowns();
    }
});

// DOMContentLoaded Init
document.addEventListener('DOMContentLoaded', function () {
    const activeTab = window.vjConfig ? window.vjConfig.activeTab : 'bkk';
    if (activeTab === 'bkm') {
        recalculateTabCountsBkm();
        updateBatchToolbarStateBkm();
    } else if (activeTab === 'faktur') {
        updateBatchToolbarStateFaktur();
    } else {
        recalculateTabCounts();
        updateBatchToolbarState();
    }

    // Auto submit filter form saat tekan Enter di kolom search
    const searchInput = document.getElementById('filterSearch');
    if (searchInput) {
        searchInput.addEventListener('keydown', function (e) {
            if (e.key === 'Enter') {
                const form = document.getElementById('vjFilterForm');
                if (form) form.submit();
            }
        });
    }
});

function getVjPageParamName() {
    const tab = window.vjConfig ? window.vjConfig.activeTab : 'bkk';
    if (tab === 'bkm') return 'page_bkm';
    if (tab === 'faktur') return 'page_faktur';
    return 'page_bkk';
}

window.changeVjPerPage = function (size) {
    const pageParam = getVjPageParamName();
    const url = new URL(window.location.href);
    url.searchParams.set('per_page', size);
    url.searchParams.set(pageParam, 1);
    window.location.href = url.toString();
};

window.jumpToVjPage = function (val, maxPage) {
    let page = parseInt(val, 10);
    if (isNaN(page) || page < 1) page = 1;
    if (maxPage && page > maxPage) page = maxPage;

    const pageParam = getVjPageParamName();
    const url = new URL(window.location.href);
    const curPage = parseInt(url.searchParams.get(pageParam) || '1', 10);
    if (page === curPage) return;

    url.searchParams.set(pageParam, page);
    window.location.href = url.toString();
};

// ==========================================================================
// 10. SEARCHABLE COA PICKER UNTUK KAS MASUK (BKM)
// ==========================================================================
window.openCoaDropdown = function (bkmId) {
    closeAllCoaDropdowns();
    closeAllActionDropdowns();

    const dropdown = document.getElementById(`coa_dropdown_${bkmId}`);
    const input = document.getElementById(`coa_search_${bkmId}`);
    if (!dropdown || !input) return;

    dropdown.style.display = 'block';
    filterCoaOptions(bkmId, input.value);
};

window.closeAllCoaDropdowns = function () {
    const dropdowns = document.querySelectorAll('.vj-coa-dropdown');
    dropdowns.forEach(dd => {
        dd.style.display = 'none';
    });
};

window.filterCoaOptions = function (bkmId, query) {
    const dropdown = document.getElementById(`coa_dropdown_${bkmId}`);
    if (!dropdown) return;

    dropdown.style.display = 'block';

    const cleanQuery = (query || '').toLowerCase().trim();
    const options = dropdown.querySelectorAll('.vj-coa-option');
    const emptyMsg = dropdown.querySelector('.vj-coa-empty-msg');
    let visibleCount = 0;

    options.forEach(opt => {
        const kode = (opt.getAttribute('data-kode') || '').toLowerCase();
        const nama = (opt.getAttribute('data-nama') || '').toLowerCase();
        const kategori = (opt.getAttribute('data-kategori') || '').toLowerCase();

        if (!cleanQuery || kode.includes(cleanQuery) || nama.includes(cleanQuery) || kategori.includes(cleanQuery)) {
            opt.style.display = 'flex';
            visibleCount++;
        } else {
            opt.style.display = 'none';
        }
        opt.classList.remove('highlighted');
    });

    if (emptyMsg) {
        emptyMsg.style.display = (visibleCount === 0) ? 'block' : 'none';
    }
};

window.selectCoaOption = function (bkmId, coaId, kode, nama) {
    const input = document.getElementById(`coa_search_${bkmId}`);
    const hidden = document.getElementById(`bkm_coa_id_${bkmId}`);
    const clearBtn = document.getElementById(`coa_clear_${bkmId}`);
    const row = document.getElementById(`row-bkm-${bkmId}`);
    const btnVerify = document.getElementById(`btnVerifySingleBkm_${bkmId}`);
    const dropdown = document.getElementById(`coa_dropdown_${bkmId}`);

    if (input) input.value = `${kode} - ${nama}`;
    if (hidden) hidden.value = coaId;
    if (clearBtn) clearBtn.style.display = 'flex';
    if (dropdown) dropdown.style.display = 'none';

    if (row) {
        row.classList.remove('row-unmapped');
        row.classList.add('row-ready');
        row.setAttribute('data-ready', '1');
    }

    if (btnVerify) {
        btnVerify.disabled = false;
    }

    recalculateTabCountsBkm();
    updateBatchToolbarStateBkm();
};

window.clearCoaSelection = function (bkmId) {
    const input = document.getElementById(`coa_search_${bkmId}`);
    const hidden = document.getElementById(`bkm_coa_id_${bkmId}`);
    const clearBtn = document.getElementById(`coa_clear_${bkmId}`);
    const row = document.getElementById(`row-bkm-${bkmId}`);
    const btnVerify = document.getElementById(`btnVerifySingleBkm_${bkmId}`);

    if (input) {
        input.value = '';
        input.focus();
    }
    if (hidden) hidden.value = '';
    if (clearBtn) clearBtn.style.display = 'none';

    if (row) {
        row.classList.remove('row-ready');
        row.classList.add('row-unmapped');
        row.setAttribute('data-ready', '0');

        const checkbox = row.querySelector('.vj-row-checkbox-bkm');
        if (checkbox) {
            checkbox.checked = false;
            row.classList.remove('row-selected');
        }
    }

    if (btnVerify) {
        btnVerify.disabled = true;
    }

    recalculateTabCountsBkm();
    updateBatchToolbarStateBkm();
};

window.handleCoaPickerKey = function (event, bkmId) {
    const dropdown = document.getElementById(`coa_dropdown_${bkmId}`);
    if (!dropdown || dropdown.style.display === 'none') {
        if (event.key === 'ArrowDown' || event.key === 'Enter') {
            openCoaDropdown(bkmId);
            event.preventDefault();
        }
        return;
    }

    const visibleOptions = Array.from(dropdown.querySelectorAll('.vj-coa-option')).filter(o => o.style.display !== 'none');
    if (visibleOptions.length === 0) return;

    let currentIndex = visibleOptions.findIndex(o => o.classList.contains('highlighted'));

    if (event.key === 'ArrowDown') {
        event.preventDefault();
        if (currentIndex >= 0) visibleOptions[currentIndex].classList.remove('highlighted');
        currentIndex = (currentIndex + 1) % visibleOptions.length;
        visibleOptions[currentIndex].classList.add('highlighted');
        visibleOptions[currentIndex].scrollIntoView({ block: 'nearest' });
    } else if (event.key === 'ArrowUp') {
        event.preventDefault();
        if (currentIndex >= 0) visibleOptions[currentIndex].classList.remove('highlighted');
        currentIndex = (currentIndex - 1 + visibleOptions.length) % visibleOptions.length;
        visibleOptions[currentIndex].classList.add('highlighted');
        visibleOptions[currentIndex].scrollIntoView({ block: 'nearest' });
    } else if (event.key === 'Enter') {
        event.preventDefault();
        if (currentIndex >= 0 && visibleOptions[currentIndex]) {
            visibleOptions[currentIndex].click();
        } else if (visibleOptions.length > 0) {
            visibleOptions[0].click();
        }
    } else if (event.key === 'Escape') {
        dropdown.style.display = 'none';
    }
};

// ==========================================================================
// 11. BKM SINGLE VERIFY
// ==========================================================================
window.verifySingleBkm = function (bkmId) {
    closeAllActionDropdowns();
    closeAllCoaDropdowns();

    const coaInput = document.getElementById(`bkm_coa_id_${bkmId}`);
    const coaId = coaInput ? parseInt(coaInput.value, 10) : null;

    if (!coaId) {
        showEnterpriseAlert('Pilih Akun Kredit Terlebih Dahulu', 'Silakan pilih Akun Kredit (COA Lawan) melalui kolom pencarian sebelum menerbitkan Jurnal Umum BKM ini.');
        const searchInput = document.getElementById(`coa_search_${bkmId}`);
        if (searchInput) searchInput.focus();
        return;
    }

    const tglInput = document.getElementById(`tgl_jurnal_bkm_${bkmId}`);
    const tglJurnal = tglInput ? tglInput.value : '';

    const ketInput = document.getElementById(`bkm_keterangan_${bkmId}`);
    const keteranganJurnal = ketInput ? ketInput.value : '';

    const btn = document.getElementById(`btnVerifySingleBkm_${bkmId}`);
    const originalContent = btn ? btn.innerHTML : '';
    if (btn) {
        btn.disabled = true;
        btn.innerHTML = `<span>Memproses...</span>`;
    }

    fetch(`${window.vjConfig.singleBkmBaseUrl}/${bkmId}`, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': window.vjConfig.csrfToken,
            'Accept': 'application/json'
        },
        body: JSON.stringify({
            coa_id: coaId,
            tgl_jurnal: tglJurnal,
            keterangan_jurnal: keteranganJurnal
        })
    })
    .then(async res => {
        const data = await res.json();
        if (!res.ok) {
            throw new Error(data.message || 'Gagal memverifikasi dan menerbitkan jurnal BKM.');
        }
        return data;
    })
    .then(data => {
        const row = document.getElementById(`row-bkm-${bkmId}`);
        if (row) {
            row.style.transition = 'all 0.3s ease-out';
            row.style.opacity = '0';
            row.style.transform = 'translateX(20px)';
            setTimeout(() => {
                row.remove();
                recalculateTabCountsBkm();
                updateBatchToolbarStateBkm();

                const remainingRows = document.querySelectorAll('#vjMainTableBkm .vj-table-row');
                if (remainingRows.length === 0) {
                    window.location.reload();
                }
            }, 300);
        }
    })
    .catch(err => {
        if (btn) {
            btn.disabled = false;
            btn.innerHTML = originalContent;
        }
        showEnterpriseAlert('Gagal Verifikasi BKM', err.message);
    });
};

// ==========================================================================
// 12. BKM BATCH SELECTION & VERIFY
// ==========================================================================
window.onRowCheckboxChangeBkm = function (checkbox) {
    const row = checkbox.closest('.vj-table-row');
    if (row) {
        if (checkbox.checked) {
            row.classList.add('row-selected');
        } else {
            row.classList.remove('row-selected');
        }
    }
    updateBatchToolbarStateBkm();
};

window.toggleSelectAllBkm = function (masterCheckbox) {
    const isChecked = masterCheckbox.checked;
    const rows = Array.from(document.querySelectorAll('#vjMainTableBkm .vj-table-row')).filter(r => r.style.display !== 'none');

    rows.forEach(row => {
        const isReady = row.getAttribute('data-ready') === '1';
        const checkbox = row.querySelector('.vj-row-checkbox-bkm');
        if (checkbox) {
            if (isChecked) {
                if (isReady) {
                    checkbox.checked = true;
                    row.classList.add('row-selected');
                } else {
                    checkbox.checked = false;
                    row.classList.remove('row-selected');
                }
            } else {
                checkbox.checked = false;
                row.classList.remove('row-selected');
            }
        }
    });

    updateBatchToolbarStateBkm();
};

function updateBatchToolbarStateBkm() {
    const checkboxes = document.querySelectorAll('.vj-row-checkbox-bkm:checked');
    const count = checkboxes.length;

    let totalNominal = 0;
    checkboxes.forEach(cb => {
        const row = cb.closest('.vj-table-row');
        if (row) {
            const nominal = parseFloat(row.getAttribute('data-nominal') || 0);
            totalNominal += nominal;
        }
    });

    const badge = document.getElementById('selectedCountBadgeBkm');
    const totalBadge = document.getElementById('selectedTotalBadgeBkm');
    const btnBatch = document.getElementById('btnBatchVerifyBkm');

    if (badge) {
        badge.textContent = `${count} BKM Terpilih`;
        if (count > 0) {
            badge.classList.add('active');
        } else {
            badge.classList.remove('active');
        }
    }

    if (totalBadge) {
        if (count > 0) {
            totalBadge.style.display = 'inline-block';
            totalBadge.textContent = `(Rp ${formatRupiah(totalNominal)})`;
        } else {
            totalBadge.style.display = 'none';
        }
    }

    if (btnBatch) {
        btnBatch.disabled = (count === 0);
    }
}

function recalculateTabCountsBkm() {
    const allRows = document.querySelectorAll('#vjMainTableBkm .vj-table-row');
    let readyCount = 0;
    let unmappedCount = 0;

    allRows.forEach(row => {
        if (row.getAttribute('data-ready') === '1') {
            readyCount++;
        } else {
            unmappedCount++;
        }
    });

    const tabAll = document.getElementById('tabCountAllBkm');
    const tabReady = document.getElementById('tabCountReadyBkm');
    const tabUnmapped = document.getElementById('tabCountUnmappedBkm');

    if (tabAll) tabAll.textContent = allRows.length;
    if (tabReady) tabReady.textContent = readyCount;
    if (tabUnmapped) tabUnmapped.textContent = unmappedCount;
}

window.applyClientFilterBkm = function (filterType, button) {
    const tabs = document.querySelectorAll('.vj-quick-filter-group .vj-quick-tab');
    tabs.forEach(t => t.classList.remove('active'));
    if (button) button.classList.add('active');

    const rows = document.querySelectorAll('#vjMainTableBkm .vj-table-row');
    rows.forEach(row => {
        const isReady = row.getAttribute('data-ready') === '1';
        if (filterType === 'all') {
            row.style.display = '';
        } else if (filterType === 'ready') {
            row.style.display = isReady ? '' : 'none';
        } else if (filterType === 'unmapped') {
            row.style.display = !isReady ? '' : 'none';
        }
    });

    const masterCheckbox = document.getElementById('checkAllReadyBkm');
    if (masterCheckbox) masterCheckbox.checked = false;
    updateBatchToolbarStateBkm();
};

window.openBatchConfirmModalBkm = function () {
    const checkboxes = document.querySelectorAll('.vj-row-checkbox-bkm:checked');
    if (checkboxes.length === 0) return;

    let totalNominal = 0;
    const previewList = document.getElementById('batchPreviewListBkm');
    if (!previewList) return;

    previewList.innerHTML = '';

    checkboxes.forEach(cb => {
        const row = cb.closest('.vj-table-row');
        if (!row) return;

        const bkmNo = row.getAttribute('data-bkm-no');
        const bkmId = row.getAttribute('data-bkm-id');
        const nominal = parseFloat(row.getAttribute('data-nominal') || 0);
        totalNominal += nominal;

        const coaInput = document.getElementById(`coa_search_${bkmId}`);
        const coaLabel = coaInput ? coaInput.value : '-';

        const rowDiv = document.createElement('div');
        rowDiv.className = 'vj-preview-row';
        rowDiv.innerHTML = `
            <div>
                <strong style="color: #0f172a; font-family: monospace;">${escapeHtml(bkmNo)}</strong>
                <span style="color: #64748b; margin-left: 6px;">Kredit: <strong>${escapeHtml(coaLabel)}</strong></span>
            </div>
            <strong style="color: #047857; font-feature-settings: 'tnum';">Rp ${formatRupiah(nominal)}</strong>
        `;
        previewList.appendChild(rowDiv);
    });

    document.getElementById('batchConfirmBkmCount').textContent = `${checkboxes.length} Dokumen`;
    document.getElementById('batchConfirmBkmTotal').textContent = `Rp ${formatRupiah(totalNominal)}`;

    const modal = document.getElementById('modalConfirmBatchBkm');
    if (modal) modal.style.display = 'flex';
};

window.closeBatchConfirmModalBkm = function () {
    const modal = document.getElementById('modalConfirmBatchBkm');
    if (modal) modal.style.display = 'none';
};

window.submitBatchVerificationBkm = function () {
    const checkboxes = document.querySelectorAll('.vj-row-checkbox-bkm:checked');
    if (checkboxes.length === 0) return;

    const items = [];
    for (let cb of checkboxes) {
        const row = cb.closest('.vj-table-row');
        if (!row) continue;

        const bkmId = parseInt(cb.value, 10);
        const coaInput = document.getElementById(`bkm_coa_id_${bkmId}`);
        const coaId = coaInput ? parseInt(coaInput.value, 10) : null;

        if (!coaId) {
            const bkmNo = row.getAttribute('data-bkm-no');
            showEnterpriseAlert('Akun Kredit Belum Dipilih', `Transaksi ${bkmNo} belum memiliki Akun Kredit (COA Lawan). Silakan tentukan terlebih dahulu.`);
            closeBatchConfirmModalBkm();
            return;
        }

        const tglInput = document.getElementById(`tgl_jurnal_bkm_${bkmId}`);
        const ketInput = document.getElementById(`bkm_keterangan_${bkmId}`);

        items.push({
            bkm_id: bkmId,
            coa_id: coaId,
            tgl_jurnal: tglInput ? tglInput.value : null,
            keterangan_jurnal: ketInput ? ketInput.value : null
        });
    }

    const btnExec = document.getElementById('btnExecuteBatchBkm');
    const btnCancel = document.getElementById('btnCancelBatchBkm');

    if (btnExec) {
        btnExec.disabled = true;
        btnExec.innerHTML = `Memproses...`;
    }
    if (btnCancel) btnCancel.disabled = true;

    fetch(window.vjConfig.batchBkmUrl, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': window.vjConfig.csrfToken,
            'Accept': 'application/json'
        },
        body: JSON.stringify({ items: items })
    })
    .then(async res => {
        const data = await res.json();
        if (!res.ok) {
            throw new Error(data.message || 'Gagal memproses verifikasi masal BKM.');
        }
        return data;
    })
    .then(data => {
        closeBatchConfirmModalBkm();
        window.location.reload();
    })
    .catch(err => {
        if (btnExec) {
            btnExec.disabled = false;
            btnExec.innerHTML = `Ya, Terbitkan Jurnal Sekarang`;
        }
        if (btnCancel) btnCancel.disabled = false;
        showEnterpriseAlert('Gagal Verifikasi Masal BKM', err.message);
    });
};

// ==========================================================================
// 13. DETAIL & VOID MODALS BKM
// ==========================================================================
let currentDetailBkmId = null;

window.openDetailModalBkm = function (bkmId) {
    closeAllActionDropdowns();
    closeAllCoaDropdowns();

    const row = document.getElementById(`row-bkm-${bkmId}`);
    if (!row) return;

    currentDetailBkmId = bkmId;

    const bkmNo = row.getAttribute('data-bkm-no');
    const tgl = row.getAttribute('data-tgl');
    const kasBank = row.getAttribute('data-kas-bank');
    const lampiranUrl = row.getAttribute('data-lampiran-url');
    const penyetor = row.getAttribute('data-penyetor');
    const kasir = row.getAttribute('data-kasir');
    const metode = row.getAttribute('data-metode');
    const catatan = row.getAttribute('data-catatan');
    const totalFormatted = row.getAttribute('data-nominal-formatted');
    const itemsJson = row.getAttribute('data-items');

    document.getElementById('dtlBkmNo').textContent = bkmNo || '-';
    document.getElementById('dtlBkmTgl').textContent = tgl || '-';
    document.getElementById('dtlBkmKasBank').textContent = kasBank || '-';
    document.getElementById('dtlBkmPenyetor').textContent = penyetor || '-';
    document.getElementById('dtlBkmKasir').textContent = kasir || '-';
    document.getElementById('dtlBkmMetode').textContent = metode || '-';
    document.getElementById('dtlBkmTotalNominal').textContent = totalFormatted || 'Rp 0';

    const noteWrap = document.getElementById('dtlBkmNoteWrapper');
    const noteText = document.getElementById('dtlBkmNoteText');
    if (catatan && catatan.trim()) {
        noteWrap.style.display = 'block';
        noteText.textContent = catatan;
    } else {
        noteWrap.style.display = 'none';
    }

    const lampiranWrap = document.getElementById('dtlBkmLampiranWrapper');
    const lampiranLink = document.getElementById('dtlBkmLampiranLink');
    if (lampiranWrap && lampiranLink) {
        if (lampiranUrl) {
            lampiranLink.href = lampiranUrl;
            lampiranWrap.classList.remove('vj-hidden');
        } else {
            lampiranLink.href = '#';
            lampiranWrap.classList.add('vj-hidden');
        }
    }

    const tableBody = document.getElementById('dtlBkmItemsTableBody');
    if (tableBody) {
        try {
            const items = JSON.parse(itemsJson || '[]');
            if (items.length > 0) {
                tableBody.innerHTML = items.map((it, idx) => `
                    <tr>
                        <td style="text-align: center; color: #64748b;">${idx + 1}</td>
                        <td style="font-weight: 600; color: #0f172a;">${escapeHtml(it.uraian)}</td>
                        <td style="text-align: center;">${it.qty} ${escapeHtml(it.satuan)}</td>
                        <td style="text-align: right; font-feature-settings: 'tnum';">Rp ${formatRupiah(it.harga_satuan)}</td>
                        <td style="text-align: right; font-weight: 700; color: #047857; font-feature-settings: 'tnum';">Rp ${formatRupiah(it.nominal)}</td>
                    </tr>
                `).join('');
            } else {
                tableBody.innerHTML = `<tr><td colspan="5" style="text-align: center; color: #94a3b8; padding: 1rem;">Tidak ada item rincian.</td></tr>`;
            }
        } catch (e) {
            tableBody.innerHTML = `<tr><td colspan="5" style="text-align: center; color: #dc2626; padding: 1rem;">Gagal membaca rincian item.</td></tr>`;
        }
    }

    const hiddenCoaInput = document.getElementById(`bkm_coa_id_${bkmId}`);
    const modalCoaSelect = document.getElementById('dtlBkmCoaSelect');
    if (modalCoaSelect && hiddenCoaInput) {
        modalCoaSelect.value = hiddenCoaInput.value || '';
    }
    renderBkmJournalPreview(bkmId);

    const linkSlip = document.getElementById('dtlBkmLinkSlip');
    if (linkSlip) {
        linkSlip.href = `${window.vjConfig.showBkmBaseUrl}/${bkmId}`;
    }

    const modal = document.getElementById('modalDetailBkm');
    if (modal) modal.style.display = 'flex';
};

window.onModalBkmCoaChange = function (coaId) {
    if (!currentDetailBkmId) return;
    const modalCoaSelect = document.getElementById('dtlBkmCoaSelect');
    if (coaId && modalCoaSelect) {
        const selectedOpt = modalCoaSelect.options[modalCoaSelect.selectedIndex];
        const kode = selectedOpt ? (selectedOpt.getAttribute('data-kode') || '') : '';
        const nama = selectedOpt ? (selectedOpt.getAttribute('data-nama') || '') : '';
        selectCoaOption(currentDetailBkmId, coaId, kode, nama);
    } else {
        clearCoaSelection(currentDetailBkmId);
    }
    renderBkmJournalPreview(currentDetailBkmId);
};

function renderBkmJournalPreview(bkmId) {
    const row = document.getElementById(`row-bkm-${bkmId}`);
    const tbody = document.getElementById('dtlBkmJurnalBody');
    const elDebet = document.getElementById('dtlBkmJurnalDebet');
    const elKredit = document.getElementById('dtlBkmJurnalKredit');
    const elStatus = document.getElementById('dtlBkmBalanceStatus');
    const modalCoaSelect = document.getElementById('dtlBkmCoaSelect');
    if (!row || !tbody) return;

    const nominal = parseFloat(row.getAttribute('data-nominal') || 0);
    const kasKode = row.getAttribute('data-kas-coa-kode') || '1100';
    const kasNama = row.getAttribute('data-kas-coa-nama') || 'Kas Fisik';

    const selectedOpt = modalCoaSelect && modalCoaSelect.value
        ? modalCoaSelect.options[modalCoaSelect.selectedIndex]
        : null;
    const hasCoa = Boolean(selectedOpt && modalCoaSelect.value);
    const kreditKode = hasCoa ? (selectedOpt.getAttribute('data-kode') || '-') : '-';
    const kreditNama = hasCoa ? (selectedOpt.getAttribute('data-nama') || '-') : 'Pilih Akun Kredit (COA Lawan) di atas';

    const nominalFormatted = `Rp ${formatRupiah(nominal)}`;
    tbody.innerHTML = `
        <tr>
            <td class="font-mono">${escapeHtml(kasKode)}</td>
            <td>${escapeHtml(kasNama)}</td>
            <td class="text-right font-mono">${nominalFormatted}</td>
            <td class="text-right font-mono">Rp 0</td>
        </tr>
        <tr>
            <td class="font-mono">${escapeHtml(kreditKode)}</td>
            <td class="${hasCoa ? '' : 'vj-empty-cell'}">${escapeHtml(kreditNama)}</td>
            <td class="text-right font-mono">Rp 0</td>
            <td class="text-right font-mono">${nominalFormatted}</td>
        </tr>
    `;

    if (elDebet) elDebet.textContent = nominalFormatted;
    if (elKredit) elKredit.textContent = nominalFormatted;

    if (elStatus) {
        const textSpan = elStatus.querySelector('.vj-balance-text');
        if (hasCoa && nominal > 0) {
            elStatus.classList.remove('unbalanced');
            if (textSpan) textSpan.textContent = 'Balanced';
        } else {
            elStatus.classList.add('unbalanced');
            if (textSpan) textSpan.textContent = hasCoa ? 'Nominal 0' : 'Akun Lawan Belum Dipilih';
        }
    }
}

window.verifyFromDetailModalBkm = function () {
    if (!currentDetailBkmId) return;
    const modalCoaSelect = document.getElementById('dtlBkmCoaSelect');
    if (!modalCoaSelect || !modalCoaSelect.value) {
        showEnterpriseAlert('Pilih Akun Kredit Terlebih Dahulu', 'Silakan pilih Akun Kredit (COA Lawan) sebelum menerbitkan Jurnal Umum BKM ini.');
        if (modalCoaSelect) modalCoaSelect.focus();
        return;
    }
    const id = currentDetailBkmId;
    closeDetailModalBkm();
    verifySingleBkm(id);
};

window.voidFromDetailModalBkm = function () {
    if (!currentDetailBkmId) return;
    const row = document.getElementById(`row-bkm-${currentDetailBkmId}`);
    const bkmNo = row ? row.getAttribute('data-bkm-no') : '-';
    const id = currentDetailBkmId;
    closeDetailModalBkm();
    openVoidModalBkm(id, bkmNo);
};

window.closeDetailModalBkm = function () {
    const modal = document.getElementById('modalDetailBkm');
    if (modal) modal.style.display = 'none';
    currentDetailBkmId = null;
};

window.openVoidModalBkm = function (bkmId, bkmNo) {
    closeAllActionDropdowns();
    closeAllCoaDropdowns();

    const form = document.getElementById('formVoidBkm');
    if (form) {
        form.action = `${window.vjConfig.voidBkmBaseUrl}/${bkmId}/void`;
    }

    document.getElementById('voidBkmNo').textContent = bkmNo || '-';
    const inputAlasan = document.getElementById('alasanVoidBkmInput');
    if (inputAlasan) {
        inputAlasan.value = '';
    }

    const modal = document.getElementById('modalVoidBkm');
    if (modal) modal.style.display = 'flex';
};

window.closeVoidModalBkm = function () {
    const modal = document.getElementById('modalVoidBkm');
    if (modal) modal.style.display = 'none';
};

/* ==========================================================================
   TAB 3: FAKTUR PEMBELIAN (PREVIEW JURNAL, VERIFIKASI & BATCH POSTING)
   ========================================================================== */

let currentPreviewFakturId = null;

window.openFakturPreviewModal = async function (hutangId) {
    closeAllActionDropdowns();
    const modal = document.getElementById('modalPreviewFaktur');
    const loadingEl = document.getElementById('previewFakturLoading');
    const errorEl = document.getElementById('previewFakturError');
    const contentEl = document.getElementById('previewFakturContent');
    const btnSubmit = document.getElementById('btnSubmitFakturVerify');

    if (!modal) return;
    currentPreviewFakturId = hutangId;

    modal.classList.add('show');
    if (loadingEl) loadingEl.style.display = 'block';
    if (errorEl) {
        errorEl.style.display = 'none';
        errorEl.textContent = '';
    }
    if (contentEl) contentEl.style.display = 'none';
    if (btnSubmit) btnSubmit.disabled = true;

    try {
        const res = await fetch(`${window.vjConfig.fakturPreviewBaseUrl}/${hutangId}/preview`, {
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            }
        });
        const json = await res.json();

        if (!res.ok || !json.success || !json.data) {
            throw new Error(json.message || 'Gagal memuat pratinjau jurnal faktur.');
        }

        const d = json.data;
        const docLabel = d.tipe_hutang === 'GAS_UTILITAS'
            ? `Tagihan Gas (${d.lokasi_pabrik || 'MFI'}) ${d.hutang_no}`
            : `Faktur ${d.hutang_no}`;
        document.getElementById('previewFakturSubtitle').textContent = `${docLabel} - ${d.supplier_nm}`;
        document.getElementById('pf_hutang_no').textContent = d.hutang_no || '-';
        document.getElementById('pf_supplier_nm').textContent = d.supplier_nm || '-';
        document.getElementById('pf_po_no').textContent = d.po_no || '-';
        document.getElementById('pf_grn_nos').textContent = (d.grn_nos && d.grn_nos.length > 0) ? d.grn_nos.join(', ') : '-';
        document.getElementById('pf_surat_jalan').textContent = d.no_surat_jalan_supplier || '-';
        document.getElementById('pf_faktur_supplier').textContent = d.no_faktur_supplier || '-';
        document.getElementById('pf_faktur_pajak').textContent = d.no_faktur_pajak || '-';
        document.getElementById('pf_tgl_tagihan').textContent = formatDateShort(d.tgl_tagihan);
        document.getElementById('pf_tgl_jatuh_tempo').textContent = formatDateShort(d.tgl_jatuh_tempo);
        document.getElementById('pf_tgl_jurnal').value = d.tgl_tagihan || '';

        const dppNet = Math.max(0, (d.total_bruto || 0) - (d.total_diskon || 0) - (d.total_potongan_item || 0));
        const dpRetur = (d.uang_muka_nominal || 0) + (d.total_potongan_retur || 0);
        document.getElementById('pf_comp_dpp').textContent = `Rp ${formatRupiah(dppNet)}`;
        document.getElementById('pf_comp_ppn').textContent = `Rp ${formatRupiah(d.total_ppn || 0)}`;
        document.getElementById('pf_comp_pph').textContent = `Rp ${formatRupiah(d.total_pph || 0)}`;
        document.getElementById('pf_comp_ongkir').textContent = `Rp ${formatRupiah(d.biaya_ongkir || 0)}`;
        document.getElementById('pf_comp_dp_retur').textContent = `Rp ${formatRupiah(dpRetur)}`;
        document.getElementById('pf_total_tagihan').textContent = `Rp ${formatRupiah(d.total_tagihan || 0)}`;

        const lampiranLink = document.getElementById('pf_lampiran_link');
        const lampiranEmpty = document.getElementById('pf_lampiran_empty');
        if (lampiranLink && lampiranEmpty) {
            if (d.lampiran_url) {
                lampiranLink.href = d.lampiran_url;
                lampiranLink.style.display = 'inline-flex';
                lampiranEmpty.style.display = 'none';
            } else {
                lampiranLink.href = '#';
                lampiranLink.style.display = 'none';
                lampiranEmpty.style.display = 'inline';
            }
        }

        const btnEditDraft = document.getElementById('btnEditFakturDraft');
        if (btnEditDraft) {
            if (d.edit_url) {
                btnEditDraft.href = d.edit_url;
                btnEditDraft.classList.remove('vj-hidden');
            } else {
                btnEditDraft.href = '#';
                btnEditDraft.classList.add('vj-hidden');
            }
        }

        const entries = d.entries || [];
        const items = d.items || [];
        renderFakturPreviewLines(entries);
        renderFakturPreviewItems(items);

        const countJurnalEl = document.getElementById('pf_count_jurnal');
        const countItemsEl = document.getElementById('pf_count_items');
        if (countJurnalEl) countJurnalEl.textContent = entries.length;
        if (countItemsEl) countItemsEl.textContent = items.length;
        switchFakturPreviewTab('jurnal');

        if (loadingEl) loadingEl.style.display = 'none';
        if (contentEl) contentEl.style.display = 'block';
        if (btnSubmit) btnSubmit.disabled = false;
    } catch (err) {
        if (loadingEl) loadingEl.style.display = 'none';
        if (errorEl) {
            errorEl.textContent = err.message || 'Terjadi kesalahan saat memuat pratinjau jurnal.';
            errorEl.style.display = 'block';
        }
    }
};

function buildFakturPreviewRowHtml(entry, idx) {
    const coas = window.vjConfig.allCoas || [];
    const optionsHtml = coas.map(c => {
        const selected = (String(c.coa_id) === String(entry.coa_id) || c.kode_akun === entry.kode_akun) ? 'selected' : '';
        return `<option value="${c.coa_id}" data-kode="${escapeHtml(c.kode_akun)}" ${selected}>${escapeHtml(c.kode_akun)} - ${escapeHtml(c.nama_akun)}</option>`;
    }).join('');

    return `
        <tr class="pf-line-row" data-idx="${idx}">
            <td>
                <select class="vj-preview-select pf-coa-select">
                    ${optionsHtml}
                </select>
            </td>
            <td>
                <input type="text" class="vj-preview-input pf-ket-input" value="${escapeHtml(entry.keterangan || '')}" title="${escapeHtml(entry.keterangan || '')}" oninput="this.title = this.value">
            </td>
            <td>
                <input type="number" step="1" min="0" class="vj-preview-input vj-preview-num pf-debet-input" value="${Math.round(entry.debet || 0)}" oninput="recalculateFakturPreviewTotals()">
            </td>
            <td>
                <input type="number" step="1" min="0" class="vj-preview-input vj-preview-num pf-kredit-input" value="${Math.round(entry.kredit || 0)}" oninput="recalculateFakturPreviewTotals()">
            </td>
            <td class="text-center">
                <button type="button" class="vj-btn-remove-line" onclick="removeFakturPreviewLine(this)" title="Hapus baris" aria-label="Hapus baris">
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                    </svg>
                </button>
            </td>
        </tr>
    `;
}

function formatDateShort(isoDate) {
    if (!isoDate) return '-';
    const parts = String(isoDate).split('-');
    if (parts.length !== 3) return isoDate;
    return `${parts[2]}/${parts[1]}/${parts[0]}`;
}

window.switchFakturPreviewTab = function (tabName) {
    const tabJurnal = document.getElementById('pf_tab_jurnal');
    const tabItems = document.getElementById('pf_tab_items');
    const panelJurnal = document.getElementById('pf_panel_jurnal');
    const panelItems = document.getElementById('pf_panel_items');
    if (!tabJurnal || !tabItems || !panelJurnal || !panelItems) return;

    const isItems = tabName === 'items';
    tabJurnal.classList.toggle('active', !isItems);
    tabItems.classList.toggle('active', isItems);
    tabJurnal.setAttribute('aria-selected', isItems ? 'false' : 'true');
    tabItems.setAttribute('aria-selected', isItems ? 'true' : 'false');
    panelJurnal.classList.toggle('vj-hidden', isItems);
    panelItems.classList.toggle('vj-hidden', !isItems);
};

function renderFakturPreviewItems(items) {
    const tbody = document.getElementById('pf_items_tbody');
    if (!tbody) return;

    if (!items || items.length === 0) {
        tbody.innerHTML = `<tr><td colspan="7" class="text-center vj-empty-cell">Tidak ada rincian barang pada faktur ini.</td></tr>`;
        return;
    }

    tbody.innerHTML = items.map((it, idx) => `
        <tr>
            <td class="text-center">${idx + 1}</td>
            <td class="font-mono">${escapeHtml(it.barang_cd || '-')}</td>
            <td>${escapeHtml(it.barang_nm || '-')}</td>
            <td class="font-mono">${escapeHtml(it.terima_no || '-')}</td>
            <td class="text-center">${it.qty ?? 0} ${escapeHtml(it.satuan_nm || '')}</td>
            <td class="text-right font-mono">Rp ${formatRupiah(it.harga_satuan || 0)}</td>
            <td class="text-right font-mono">Rp ${formatRupiah(it.total_netto || it.subtotal || 0)}</td>
        </tr>
    `).join('');
}

function updateFakturRemoveButtonsState() {
    const rows = document.querySelectorAll('#pf_lines_tbody .pf-line-row');
    const canDelete = rows.length > 2;
    rows.forEach(row => {
        const btn = row.querySelector('.vj-btn-remove-line');
        if (btn) {
            btn.disabled = !canDelete;
        }
    });
    const countJurnalEl = document.getElementById('pf_count_jurnal');
    if (countJurnalEl) countJurnalEl.textContent = rows.length;
}

function renderFakturPreviewLines(entries) {
    const tbody = document.getElementById('pf_lines_tbody');
    if (!tbody) return;

    tbody.innerHTML = entries.map((entry, idx) => buildFakturPreviewRowHtml(entry, idx)).join('');
    updateFakturRemoveButtonsState();
    recalculateFakturPreviewTotals();
}

window.addFakturPreviewLine = function () {
    const tbody = document.getElementById('pf_lines_tbody');
    if (!tbody) return;

    const idx = tbody.querySelectorAll('.pf-line-row').length;
    const html = buildFakturPreviewRowHtml({ coa_id: '', kode_akun: '', keterangan: '', debet: 0, kredit: 0 }, idx);
    tbody.insertAdjacentHTML('beforeend', html);

    updateFakturRemoveButtonsState();
    recalculateFakturPreviewTotals();
};

window.removeFakturPreviewLine = function (btn) {
    const rows = document.querySelectorAll('#pf_lines_tbody .pf-line-row');
    if (rows.length <= 2) return;

    const row = btn.closest('.pf-line-row');
    if (row) {
        row.remove();
        updateFakturRemoveButtonsState();
        recalculateFakturPreviewTotals();
    }
};

window.recalculateFakturPreviewTotals = function () {
    let totalDebet = 0;
    let totalKredit = 0;

    document.querySelectorAll('#pf_lines_tbody .pf-line-row').forEach(row => {
        totalDebet += parseFloat(row.querySelector('.pf-debet-input')?.value || 0);
        totalKredit += parseFloat(row.querySelector('.pf-kredit-input')?.value || 0);
    });

    const elDebet = document.getElementById('pf_total_debet');
    const elKredit = document.getElementById('pf_total_kredit');
    const elStatus = document.getElementById('pf_balance_status');
    const btnSubmit = document.getElementById('btnSubmitFakturVerify');

    if (elDebet) elDebet.textContent = `Rp ${formatRupiah(totalDebet)}`;
    if (elKredit) elKredit.textContent = `Rp ${formatRupiah(totalKredit)}`;

    const diff = Math.abs(totalDebet - totalKredit);
    const isBalanced = diff < 1 && totalDebet > 0;

    if (elStatus) {
        const textSpan = elStatus.querySelector('.vj-balance-text');
        if (isBalanced) {
            elStatus.classList.remove('unbalanced');
            if (textSpan) textSpan.textContent = 'SEIMBANG (Rp 0)';
        } else {
            elStatus.classList.add('unbalanced');
            if (textSpan) textSpan.textContent = `TIDAK SEIMBANG (Selisih Rp ${formatRupiah(diff)})`;
        }
    }

    if (btnSubmit) {
        btnSubmit.disabled = !isBalanced;
    }
};

window.closeFakturPreviewModal = function () {
    const modal = document.getElementById('modalPreviewFaktur');
    if (modal) modal.classList.remove('show');
    currentPreviewFakturId = null;
};

window.submitFakturVerification = async function () {
    if (!currentPreviewFakturId) return;

    const btn = document.getElementById('btnSubmitFakturVerify');
    const tglJurnal = document.getElementById('pf_tgl_jurnal')?.value || null;
    const lines = [];

    document.querySelectorAll('#pf_lines_tbody .pf-line-row').forEach(row => {
        const selectEl = row.querySelector('.pf-coa-select');
        const selectedOpt = selectEl?.options[selectEl.selectedIndex];
        lines.push({
            coa_id: selectEl ? parseInt(selectEl.value, 10) : null,
            kode_akun: selectedOpt ? selectedOpt.getAttribute('data-kode') : null,
            keterangan: row.querySelector('.pf-ket-input')?.value || '',
            debet: parseFloat(row.querySelector('.pf-debet-input')?.value || 0),
            kredit: parseFloat(row.querySelector('.pf-kredit-input')?.value || 0),
        });
    });

    if (btn) {
        btn.disabled = true;
        btn.textContent = 'Memposting...';
    }

    try {
        const res = await fetch(`${window.vjConfig.fakturVerifyBaseUrl}/${currentPreviewFakturId}`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': window.vjConfig.csrfToken,
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: JSON.stringify({
                tgl_jurnal: tglJurnal,
                lines: lines
            })
        });

        const data = await res.json();
        if (!res.ok || !data.success) {
            throw new Error(data.message || 'Gagal memverifikasi faktur pembelian.');
        }

        closeFakturPreviewModal();
        showEnterpriseAlert('Berhasil Diposting', data.message || 'Faktur berhasil diverifikasi.', true);
        window.location.reload();
    } catch (err) {
        showEnterpriseAlert('Gagal Verifikasi Faktur', err.message);
        if (btn) {
            btn.disabled = false;
            btn.textContent = 'Konfirmasi & Posting Jurnal';
        }
    }
};

window.onRowCheckboxChangeFaktur = function () {
    document.querySelectorAll('.vj-row-check-faktur').forEach(chk => {
        const row = chk.closest('tr');
        if (row) row.classList.toggle('row-selected', chk.checked);
    });
    updateBatchToolbarStateFaktur();
};

window.toggleSelectAllFaktur = function (masterCheckbox) {
    const isChecked = masterCheckbox.checked;
    document.querySelectorAll('.vj-row-check-faktur').forEach(chk => {
        chk.checked = isChecked;
        const row = chk.closest('tr');
        if (row) row.classList.toggle('row-selected', isChecked);
    });
    updateBatchToolbarStateFaktur();
};

function updateBatchToolbarStateFaktur() {
    const checkboxes = document.querySelectorAll('.vj-row-check-faktur');
    const checked = Array.from(checkboxes).filter(c => c.checked);
    let totalNominal = 0;

    checked.forEach(c => {
        const row = c.closest('tr');
        totalNominal += parseFloat(row?.getAttribute('data-nominal') || 0);
    });

    const badgeCount = document.getElementById('selectedCountBadgeFaktur');
    const badgeTotal = document.getElementById('selectedTotalBadgeFaktur');
    const btnBatch = document.getElementById('btnBatchVerifyFaktur');
    const masterCheck = document.getElementById('checkAllFaktur');

    if (badgeCount) {
        badgeCount.textContent = `${checked.length} Faktur Terpilih`;
        badgeCount.classList.toggle('active', checked.length > 0);
    }
    if (badgeTotal) {
        badgeTotal.textContent = `(Rp ${formatRupiah(totalNominal)})`;
        badgeTotal.style.display = checked.length > 0 ? 'inline-block' : 'none';
    }
    if (btnBatch) btnBatch.disabled = checked.length === 0;
    if (masterCheck) {
        masterCheck.checked = checkboxes.length > 0 && checked.length === checkboxes.length;
    }
}

window.openBatchConfirmModalFaktur = function () {
    const checked = Array.from(document.querySelectorAll('.vj-row-check-faktur:checked'));
    if (checked.length === 0) {
        showEnterpriseAlert('Peringatan', 'Pilih minimal satu Faktur Pembelian untuk diverifikasi.');
        return;
    }

    let totalNominal = 0;
    checked.forEach(c => {
        const row = c.closest('tr');
        totalNominal += parseFloat(row?.getAttribute('data-nominal') || 0);
    });

    document.getElementById('batchFakturCountText').textContent = checked.length;
    document.getElementById('batchFakturTotalText').textContent = `Rp ${formatRupiah(totalNominal)}`;

    const modal = document.getElementById('modalConfirmBatchFaktur');
    if (modal) modal.classList.add('show');
};

window.closeBatchConfirmModalFaktur = function () {
    const modal = document.getElementById('modalConfirmBatchFaktur');
    if (modal) modal.classList.remove('show');
};

window.submitBatchVerificationFaktur = async function () {
    const checked = Array.from(document.querySelectorAll('.vj-row-check-faktur:checked'));
    const fakturIds = checked.map(c => parseInt(c.value, 10));
    const tglJurnal = document.getElementById('batchFakturTglJurnal')?.value || null;
    const btn = document.getElementById('btnSubmitBatchFaktur');

    if (fakturIds.length === 0) return;

    if (btn) {
        btn.disabled = true;
        btn.textContent = 'Memproses...';
    }

    try {
        const res = await fetch(window.vjConfig.batchFakturUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': window.vjConfig.csrfToken,
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: JSON.stringify({
                faktur_ids: fakturIds,
                tgl_jurnal: tglJurnal
            })
        });

        const data = await res.json();
        if (!res.ok || !data.success) {
            throw new Error(data.message || 'Gagal memproses verifikasi masal Faktur Pembelian.');
        }

        closeBatchConfirmModalFaktur();
        showEnterpriseAlert('Berhasil Diposting', data.message || 'Faktur terpilih berhasil diverifikasi.', true);
        window.location.reload();
    } catch (err) {
        showEnterpriseAlert('Gagal Verifikasi Masal Faktur', err.message);
        if (btn) {
            btn.disabled = false;
            btn.textContent = 'Posting Semua Terpilih';
        }
    }
};
