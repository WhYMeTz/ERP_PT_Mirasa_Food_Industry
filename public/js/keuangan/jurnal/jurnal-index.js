/* Logika interaksi halaman Jurnal Umum & modal detail revisi */

let isAllExpanded = false;
let currentModalJurnalId = null;
let currentModalInitialTab = 'detail';
let activeFetchToken = 0;
let lastFocusedTrigger = null;

document.addEventListener('DOMContentLoaded', function () {
    document.addEventListener('keydown', function (event) {
        const modal = document.getElementById('modalDetailJurnal');
        if (!modal || !modal.classList.contains('is-open')) {
            return;
        }

        if (event.key === 'Escape') {
            event.preventDefault();
            window.closeModalDetailJurnal();
        }
    });

    const tabList = document.getElementById('modalJurnalTabs');
    if (tabList) {
        tabList.addEventListener('keydown', function (event) {
            if (event.key !== 'ArrowLeft' && event.key !== 'ArrowRight') {
                return;
            }
            const tabs = Array.from(tabList.querySelectorAll('[role="tab"]'));
            const currentIndex = tabs.indexOf(document.activeElement);
            if (currentIndex === -1 || tabs.length < 2) {
                return;
            }
            event.preventDefault();
            const nextIndex = (currentIndex + (event.key === 'ArrowRight' ? 1 : -1) + tabs.length) % tabs.length;
            const targetTab = tabs[nextIndex];
            targetTab.focus();
            targetTab.click();
        });
    }
});

window.toggleJurnalDetails = function (jurnalId, event) {
    if (event) {
        event.stopPropagation();
    }

    const subRow = document.getElementById(`subrow-jurnal-${jurnalId}`);
    const icon = document.getElementById(`icon-toggle-${jurnalId}`);

    if (!subRow) {
        return;
    }

    if (subRow.style.display === 'none' || subRow.style.display === '') {
        subRow.style.display = 'table-row';
        if (icon) {
            icon.style.transform = 'rotate(180deg)';
        }
    } else {
        subRow.style.display = 'none';
        if (icon) {
            icon.style.transform = 'rotate(0deg)';
        }
    }
};

window.toggleExpandAll = function () {
    isAllExpanded = !isAllExpanded;
    const subRows = document.querySelectorAll('.jurnal-sub-row');
    const icons = document.querySelectorAll('.toggle-arrow-icon');
    const btnText = document.getElementById('textToggleExpandAll');

    subRows.forEach(function (row) {
        row.style.display = isAllExpanded ? 'table-row' : 'none';
    });

    icons.forEach(function (ic) {
        ic.style.transform = isAllExpanded ? 'rotate(180deg)' : 'rotate(0deg)';
    });

    if (btnText) {
        btnText.textContent = isAllExpanded ? 'Tutup Semua Rincian' : 'Buka Semua Rincian';
    }
};

window.openModalDetailJurnal = function (jurnalId, initialTab, event) {
    if (event) {
        event.stopPropagation();
    }

    if (window.globalActiveActionDropdown) {
        window.globalActiveActionDropdown.style.display = 'none';
        document.querySelectorAll('.btn-action-trigger.active').forEach(function (b) {
            b.classList.remove('active');
        });
        window.globalActiveActionDropdown = null;
    }
    document.querySelectorAll('.action-dropdown-menu').forEach(function (m) {
        m.style.display = 'none';
    });

    const modal = document.getElementById('modalDetailJurnal');
    if (!modal) {
        return;
    }

    lastFocusedTrigger = document.activeElement instanceof HTMLElement ? document.activeElement : null;
    currentModalJurnalId = jurnalId;
    currentModalInitialTab = initialTab === 'revisions' ? 'revisions' : 'detail';

    modal.classList.add('is-open');
    modal.setAttribute('aria-hidden', 'false');
    document.body.style.overflow = 'hidden';

    const closeBtn = modal.querySelector('.jurnal-modal-close-btn');
    if (closeBtn) {
        closeBtn.focus();
    }

    fetchModalDetailJurnal(jurnalId, currentModalInitialTab);
};

window.retryModalDetailJurnal = function () {
    if (currentModalJurnalId !== null) {
        fetchModalDetailJurnal(currentModalJurnalId, currentModalInitialTab);
    }
};

function fetchModalDetailJurnal(jurnalId, initialTab) {
    const loading = document.getElementById('modalJurnalLoading');
    const errorBox = document.getElementById('modalJurnalError');
    const errorMsg = document.getElementById('modalJurnalErrorMsg');
    const content = document.getElementById('modalJurnalContent');
    const elNo = document.getElementById('modalJurnalNo');
    const elRevBadge = document.getElementById('modalJurnalRevisiBadge');

    if (elNo) {
        elNo.textContent = '-';
    }
    if (elRevBadge) {
        elRevBadge.hidden = true;
    }
    if (loading) {
        loading.hidden = false;
    }
    if (errorBox) {
        errorBox.hidden = true;
    }
    if (content) {
        content.hidden = true;
    }

    const requestToken = ++activeFetchToken;

    fetch(`${window.appConfig.baseUrl}/keuangan/jurnal/${jurnalId}`, {
        headers: {
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
        }
    })
        .then(function (res) {
            if (!res.ok) {
                throw new Error(`Permintaan gagal dengan status ${res.status}.`);
            }
            return res.json();
        })
        .then(function (res) {
            if (requestToken !== activeFetchToken) {
                return;
            }
            if (loading) {
                loading.hidden = true;
            }
            if (res.status === 'success' && res.data) {
                populateModalData(res.data, initialTab);
                if (content) {
                    content.hidden = false;
                }
            } else {
                throw new Error(res.message || 'Data rincian jurnal tidak ditemukan.');
            }
        })
        .catch(function (err) {
            if (requestToken !== activeFetchToken) {
                return;
            }
            if (loading) {
                loading.hidden = true;
            }
            if (errorMsg) {
                errorMsg.textContent = err && err.message
                    ? `Gagal memuat detail jurnal: ${err.message}`
                    : 'Gagal memuat rincian jurnal. Periksa koneksi lalu coba lagi.';
            }
            if (errorBox) {
                errorBox.hidden = false;
            }
        });
}

window.closeModalDetailJurnal = function () {
    const modal = document.getElementById('modalDetailJurnal');
    if (!modal) {
        return;
    }

    activeFetchToken++;
    modal.classList.remove('is-open');
    modal.setAttribute('aria-hidden', 'true');
    document.body.style.overflow = '';

    if (lastFocusedTrigger && document.contains(lastFocusedTrigger)) {
        lastFocusedTrigger.focus();
    }
    lastFocusedTrigger = null;
};

window.switchJurnalModalTab = function (tabName) {
    const btnDetail = document.getElementById('tabBtnJurnalDetail');
    const btnRevisions = document.getElementById('tabBtnJurnalRevisions');
    const panelDetail = document.getElementById('panelJurnalDetail');
    const panelRevisions = document.getElementById('panelJurnalRevisions');

    const showRevisions = tabName === 'revisions';

    if (btnDetail) {
        btnDetail.classList.toggle('is-active', !showRevisions);
        btnDetail.setAttribute('aria-selected', showRevisions ? 'false' : 'true');
    }
    if (btnRevisions) {
        btnRevisions.classList.toggle('is-active', showRevisions);
        btnRevisions.setAttribute('aria-selected', showRevisions ? 'true' : 'false');
    }
    if (panelDetail) {
        panelDetail.hidden = showRevisions;
    }
    if (panelRevisions) {
        panelRevisions.hidden = !showRevisions;
    }
};

function populateModalData(j, initialTab) {
    const elNo = document.getElementById('modalJurnalNo');
    const elRevBadge = document.getElementById('modalJurnalRevisiBadge');
    const elTgl = document.getElementById('modalJurnalTgl');
    const elTipe = document.getElementById('modalJurnalTipe');
    const elRef = document.getElementById('modalJurnalRef');
    const elKet = document.getElementById('modalJurnalKeterangan');
    const elUser = document.getElementById('modalJurnalCreatedBy');
    const elDebet = document.getElementById('modalJurnalTotalDebet');
    const elKredit = document.getElementById('modalJurnalTotalKredit');
    const tbody = document.getElementById('modalJurnalLinesTbody');

    if (elNo) {
        elNo.textContent = j.jurnal_no || '-';
    }
    if (elTgl) {
        elTgl.textContent = formatDateIndo(j.tgl_jurnal);
    }
    if (elTipe) {
        elTipe.textContent = j.tipe_transaksi_label || j.tipe_transaksi || '-';
    }
    if (elRef) {
        elRef.textContent = j.ref_no || '-';
    }
    if (elKet) {
        elKet.textContent = j.keterangan || '-';
    }
    if (elUser) {
        elUser.textContent = j.created_by || 'SYSTEM';
    }
    if (elDebet) {
        elDebet.textContent = formatRupiah(j.total_debet);
    }
    if (elKredit) {
        elKredit.textContent = formatRupiah(j.total_kredit);
    }

    if (tbody) {
        const details = Array.isArray(j.details) ? j.details : [];
        if (details.length === 0) {
            tbody.innerHTML = '<tr><td colspan="4" class="jurnal-line-ket">Tidak ada baris rincian akun COA.</td></tr>';
        } else {
            tbody.innerHTML = details.map(function (dtl) {
                const coaCode = dtl.coa ? dtl.coa.kode_akun : (dtl.kode_akun || '-');
                const coaName = dtl.coa ? dtl.coa.nama_akun : (dtl.nama_akun || 'Akun');
                const debet = parseFloat(dtl.debet || 0);
                const kredit = parseFloat(dtl.kredit || 0);

                return `
                    <tr>
                        <td>
                            <span class="jurnal-coa-code">${escapeHtml(coaCode)}</span>
                            <span class="jurnal-coa-name">${escapeHtml(coaName)}</span>
                        </td>
                        <td class="jurnal-line-ket">${escapeHtml(dtl.keterangan || '-')}</td>
                        <td class="jurnal-line-amount ${debet > 0 ? '' : 'is-zero'}">
                            ${debet > 0 ? formatRupiah(debet) : '-'}
                        </td>
                        <td class="jurnal-line-amount ${kredit > 0 ? '' : 'is-zero'}">
                            ${kredit > 0 ? formatRupiah(kredit) : '-'}
                        </td>
                    </tr>
                `;
            }).join('');
        }
    }

    updateAuditBalanceBanner(Boolean(j.is_balanced));

    const tabsBar = document.getElementById('modalJurnalTabs');
    const revCountEl = document.getElementById('modalJurnalRevisionCount');
    const revListEl = document.getElementById('modalRevisionList');
    const revisions = Array.isArray(j.revision_history) ? j.revision_history : [];
    const hasRevisions = revisions.length > 1;

    if (hasRevisions) {
        const revNumber = j.revisi_ke || revisions.length;
        if (elRevBadge) {
            elRevBadge.textContent = `Revisi ke-${revNumber}`;
            elRevBadge.hidden = false;
        }
        if (tabsBar) {
            tabsBar.hidden = false;
        }
        if (revCountEl) {
            revCountEl.textContent = String(revisions.length);
        }
        renderRevisionHistory(j, revisions);
        window.switchJurnalModalTab(initialTab === 'revisions' ? 'revisions' : 'detail');
    } else {
        if (elRevBadge) {
            elRevBadge.hidden = true;
        }
        if (tabsBar) {
            tabsBar.hidden = true;
        }
        if (revListEl) {
            revListEl.innerHTML = '';
        }
        window.switchJurnalModalTab('detail');
    }
}

function updateAuditBalanceBanner(isBalanced) {
    const banner = document.getElementById('modalJurnalBalanceBanner');
    const icon = document.getElementById('modalJurnalBalanceIcon');
    const text = document.getElementById('modalJurnalBalanceText');
    const pill = document.getElementById('modalJurnalBalancePill');

    if (!banner) {
        return;
    }

    banner.classList.toggle('is-balanced', isBalanced);
    banner.classList.toggle('is-unbalanced', !isBalanced);

    if (icon) {
        icon.innerHTML = isBalanced
            ? '<svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M5 13l4 4L19 7"/></svg>'
            : '<svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/></svg>';
    }
    if (text) {
        text.textContent = isBalanced
            ? 'Jurnal berpasangan seimbang (Balanced).'
            : 'Perhatian: Total Debet dan Kredit pada jurnal ini tidak seimbang.';
    }
    if (pill) {
        pill.textContent = isBalanced ? 'Double Entry Valid' : 'Unbalanced';
    }
}

function renderRevisionHistory(activeJurnal, revisions) {
    const summaryMeta = document.getElementById('modalRevisionSummaryMeta');
    const listContainer = document.getElementById('modalRevisionList');
    const btnToggleAll = document.getElementById('btnToggleAllRevisionCoa');
    const labelToggleAll = document.getElementById('labelToggleAllRevisionCoa');

    if (summaryMeta) {
        const refText = activeJurnal.ref_no ? `Ref: ${activeJurnal.ref_no} • ` : '';
        summaryMeta.textContent = `${refText}${revisions.length} versi tercatat (V1 hingga V${revisions.length})`;
    }

    if (btnToggleAll) {
        btnToggleAll.dataset.state = 'collapsed';
        btnToggleAll.setAttribute('aria-expanded', 'false');
    }
    if (labelToggleAll) {
        labelToggleAll.textContent = 'Buka Semua Rincian COA';
    }

    if (!listContainer) {
        return;
    }

    listContainer.innerHTML = revisions.map(function (ver, idx) {
        const revNo = Number(ver.revisi_ke) || (idx + 1);
        const safeId = Number(ver.jurnal_id) || (idx + 1);
        const isActive = Boolean(ver.is_active);
        const statusText = ver.status_label || (isActive ? 'Aktif' : 'Diganti');
        const statusClass = isActive ? 'status-aktif' : 'status-diganti';
        const deltaInfo = buildRevisionDeltaBadge(ver.selisih_debet);
        const details = Array.isArray(ver.details) ? ver.details : [];
        const coaPanelId = `rev-coa-panel-${safeId}`;

        const replacedMetaHtml = !isActive
            ? `
                <span class="rev-meta-item">
                    <span class="rev-meta-key">Diganti:</span>
                    <span class="rev-meta-val">${escapeHtml(ver.replaced_at_fmt || '-')} (${escapeHtml(ver.deleted_by || 'SYSTEM')})</span>
                </span>
            `
            : '';

        const detailRowsHtml = details.length === 0
            ? '<tr><td colspan="4" class="jurnal-line-ket">Tidak ada rincian akun COA pada versi ini.</td></tr>'
            : details.map(function (dtl) {
                const debet = parseFloat(dtl.debet || 0);
                const kredit = parseFloat(dtl.kredit || 0);
                return `
                    <tr>
                        <td>
                            <span class="jurnal-coa-code">${escapeHtml(dtl.kode_akun || '-')}</span>
                            <span class="jurnal-coa-name">${escapeHtml(dtl.nama_akun || 'Akun')}</span>
                        </td>
                        <td class="jurnal-line-ket">${escapeHtml(dtl.keterangan || '-')}</td>
                        <td class="jurnal-line-amount ${debet > 0 ? '' : 'is-zero'}">
                            ${debet > 0 ? formatRupiah(debet) : '-'}
                        </td>
                        <td class="jurnal-line-amount ${kredit > 0 ? '' : 'is-zero'}">
                            ${kredit > 0 ? formatRupiah(kredit) : '-'}
                        </td>
                    </tr>
                `;
            }).join('');

        return `
            <article class="rev-version-card ${isActive ? 'is-active' : ''}">
                <div class="rev-card-head">
                    <div class="rev-head-left">
                        <span class="rev-ver-tag">V${revNo}</span>
                        <span class="rev-jurnal-no">${escapeHtml(ver.jurnal_no || '-')}</span>
                        <span class="rev-status-badge ${statusClass}">${escapeHtml(statusText)}</span>
                    </div>

                    <div class="rev-head-right">
                        <div class="rev-totals-row">
                            <span><span class="rev-total-label">Debet:</span> <span class="rev-total-val">${formatRupiah(ver.total_debet)}</span></span>
                            <span><span class="rev-total-label">Kredit:</span> <span class="rev-total-val">${formatRupiah(ver.total_kredit)}</span></span>
                        </div>
                        <span class="rev-delta-badge ${deltaInfo.className}">${escapeHtml(deltaInfo.text)}</span>
                    </div>
                </div>

                <div class="rev-card-body">
                    <div class="rev-meta-list">
                        <span class="rev-meta-item">
                            <span class="rev-meta-key">Tgl Jurnal:</span>
                            <span class="rev-meta-val">${escapeHtml(ver.tgl_jurnal_fmt || '-')}</span>
                        </span>
                        <span class="rev-meta-item">
                            <span class="rev-meta-key">Dibuat:</span>
                            <span class="rev-meta-val">${escapeHtml(ver.created_at_fmt || '-')} (${escapeHtml(ver.created_by || 'SYSTEM')})</span>
                        </span>
                        ${replacedMetaHtml}
                    </div>

                    ${ver.keterangan ? `<p class="rev-memo-text">${escapeHtml(ver.keterangan)}</p>` : ''}

                    <div class="rev-coa-actions">
                        <button type="button"
                                class="btn-rev-toggle-coa"
                                data-rev-panel="${coaPanelId}"
                                aria-expanded="false"
                                aria-controls="${coaPanelId}"
                                onclick="toggleRevisionCoa('${coaPanelId}', this)">
                            <span>Rincian Akun COA (${details.length} baris)</span>
                            <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                        </button>
                    </div>

                    <div id="${coaPanelId}" class="rev-coa-panel" hidden>
                        <div class="jurnal-table-scroll">
                            <table class="rev-coa-table">
                                <thead>
                                    <tr>
                                        <th>Akun COA</th>
                                        <th>Keterangan Baris</th>
                                        <th class="jcol-num">Debet</th>
                                        <th class="jcol-num">Kredit</th>
                                    </tr>
                                </thead>
                                <tbody>${detailRowsHtml}</tbody>
                                <tfoot>
                                    <tr>
                                        <td colspan="2" class="jurnal-tfoot-label">Total V${revNo}</td>
                                        <td class="jurnal-tfoot-amount">${formatRupiah(ver.total_debet)}</td>
                                        <td class="jurnal-tfoot-amount">${formatRupiah(ver.total_kredit)}</td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>
                </div>
            </article>
        `;
    }).join('');
}

function buildRevisionDeltaBadge(selisihDebet) {
    if (selisihDebet === null || selisihDebet === undefined) {
        return { className: 'delta-initial', text: 'Versi Awal' };
    }

    const diff = parseFloat(selisihDebet);
    if (Number.isNaN(diff) || Math.abs(diff) < 0.01) {
        return { className: 'delta-flat', text: 'Selisih Rp 0 (Tetap)' };
    }

    if (diff > 0) {
        return { className: 'delta-up', text: `Selisih +${formatRupiah(Math.abs(diff))}` };
    }

    return { className: 'delta-down', text: `Selisih -${formatRupiah(Math.abs(diff))}` };
}

window.toggleRevisionCoa = function (panelId, buttonEl) {
    const panel = document.getElementById(panelId);
    if (!panel) {
        return;
    }

    const willOpen = panel.hidden;
    panel.hidden = !willOpen;

    if (buttonEl) {
        buttonEl.classList.toggle('is-open', willOpen);
        buttonEl.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
    }

    syncToggleAllRevisionButton();
};

window.toggleAllRevisionCoa = function () {
    const btnToggleAll = document.getElementById('btnToggleAllRevisionCoa');
    const panels = document.querySelectorAll('#modalRevisionList .rev-coa-panel');
    const buttons = document.querySelectorAll('#modalRevisionList .btn-rev-toggle-coa');

    if (panels.length === 0) {
        return;
    }

    const shouldExpand = !btnToggleAll || btnToggleAll.dataset.state !== 'expanded';

    panels.forEach(function (panel) {
        panel.hidden = !shouldExpand;
    });

    buttons.forEach(function (btn) {
        btn.classList.toggle('is-open', shouldExpand);
        btn.setAttribute('aria-expanded', shouldExpand ? 'true' : 'false');
    });

    syncToggleAllRevisionButton();
};

function syncToggleAllRevisionButton() {
    const btnToggleAll = document.getElementById('btnToggleAllRevisionCoa');
    const labelToggleAll = document.getElementById('labelToggleAllRevisionCoa');
    const panels = Array.from(document.querySelectorAll('#modalRevisionList .rev-coa-panel'));

    if (!btnToggleAll || panels.length === 0) {
        return;
    }

    const allOpen = panels.every(function (p) {
        return !p.hidden;
    });

    btnToggleAll.dataset.state = allOpen ? 'expanded' : 'collapsed';
    btnToggleAll.setAttribute('aria-expanded', allOpen ? 'true' : 'false');

    if (labelToggleAll) {
        labelToggleAll.textContent = allOpen ? 'Tutup Semua Rincian COA' : 'Buka Semua Rincian COA';
    }
}

function formatRupiah(value) {
    const num = parseFloat(value || 0);
    if (Number.isNaN(num)) {
        return 'Rp 0';
    }
    return 'Rp ' + Math.round(num).toLocaleString('id-ID');
}

function formatDateIndo(dateValue) {
    if (!dateValue) {
        return '-';
    }

    const match = String(dateValue).match(/^(\d{4})-(\d{2})-(\d{2})/);
    const dateObj = match
        ? new Date(Number(match[1]), Number(match[2]) - 1, Number(match[3]))
        : new Date(dateValue);

    if (Number.isNaN(dateObj.getTime())) {
        return String(dateValue);
    }

    return dateObj.toLocaleDateString('id-ID', {
        day: '2-digit',
        month: 'long',
        year: 'numeric'
    });
}

function escapeHtml(value) {
    return String(value ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

window.exportSpreadsheetToCsv = function () {
    const table = document.getElementById('spreadsheetJurnalTable');
    if (!table) {
        return;
    }

    const rows = table.querySelectorAll('tbody tr.sheet-row');
    if (rows.length === 0) {
        return;
    }

    const headers = [
        'TGL', 'NAMA AKUN', 'NO AKUN', 'KETERANGAN', 'DEBET', 'KREDIT',
        'SALDO', 'JP', 'BULAN', 'SN', 'POSISI', 'KEPALA AKUN', 'TAHUN'
    ];

    const csvLines = [];
    csvLines.push(headers.map(function (h) {
        return `"${h}"`;
    }).join(','));

    rows.forEach(function (tr) {
        const cells = tr.querySelectorAll('td');
        if (cells.length < 13) {
            return;
        }

        const rowData = [
            cells[0]?.innerText.trim() || '',
            cells[1]?.innerText.trim() || '',
            cells[2]?.innerText.trim() || '',
            cells[3]?.querySelector('span:first-child')?.innerText.trim() || cells[3]?.innerText.trim() || '',
            cleanNumberText(cells[4]?.innerText),
            cleanNumberText(cells[5]?.innerText),
            cleanNumberText(cells[6]?.innerText),
            cells[7]?.innerText.trim() || '',
            cells[8]?.innerText.trim() || '',
            cells[9]?.innerText.trim() || '',
            cells[10]?.innerText.trim() || '',
            cells[11]?.innerText.trim() || '',
            cells[12]?.innerText.trim() || ''
        ];

        csvLines.push(rowData.map(function (val) {
            return `"${String(val).replace(/"/g, '""')}"`;
        }).join(','));
    });

    // BOM UTF-8 agar Microsoft Excel Windows membaca karakter dan angka dengan benar.
    const blob = new Blob(['\uFEFF' + csvLines.join('\r\n')], { type: 'text/csv;charset=utf-8;' });
    const url = URL.createObjectURL(blob);
    const link = document.createElement('a');
    const dateStr = new Date().toISOString().slice(0, 10).replace(/-/g, '');
    link.href = url;
    link.setAttribute('download', `Jurnal_Umum_Mirasa_${dateStr}.csv`);
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
    URL.revokeObjectURL(url);
};

function cleanNumberText(text) {
    if (!text) {
        return '';
    }
    const clean = text.trim();
    if (clean === '-') {
        return '0';
    }
    return clean;
}
