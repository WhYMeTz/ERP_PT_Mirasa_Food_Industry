/**
 * Logika Interaktif Halaman Detail Faktur Pembelian (show.blade.php)
 * ERP PT Mirasa Food Industry
 */

function openEditTempoModal() {
    const modal = document.getElementById('modalEditTempo');
    if (modal) {
        modal.style.display = 'flex';
    }
}

function closeEditTempoModal() {
    const modal = document.getElementById('modalEditTempo');
    if (modal) {
        modal.style.display = 'none';
    }
}

window.openEditTempoModal = openEditTempoModal;
window.closeEditTempoModal = closeEditTempoModal;

/**
 * Segmented Pill Tabs (Riwayat Pembayaran BKK / Jurnal Double-Entry)
 */
function initHutangShowTabs() {
    const tabButtons = document.querySelectorAll('.ht-tab-btn[data-tab-target]');
    const tabPanels = document.querySelectorAll('.ht-tab-panel[data-tab-panel]');
    if (!tabButtons.length || !tabPanels.length) return;

    tabButtons.forEach((btn) => {
        btn.addEventListener('click', function () {
            const target = this.getAttribute('data-tab-target');

            tabButtons.forEach((b) => {
                b.classList.remove('active');
                b.setAttribute('aria-selected', 'false');
            });
            tabPanels.forEach((p) => {
                p.classList.remove('active');
            });

            this.classList.add('active');
            this.setAttribute('aria-selected', 'true');

            const targetPanel = document.querySelector(`.ht-tab-panel[data-tab-panel="${target}"]`);
            if (targetPanel) {
                targetPanel.classList.add('active');
            }
        });
    });
}

document.addEventListener('DOMContentLoaded', function () {
    initHutangShowTabs();

    const modalTempo = document.getElementById('modalEditTempo');
    if (modalTempo) {
        modalTempo.addEventListener('click', function (e) {
            if (e.target === modalTempo) {
                closeEditTempoModal();
            }
        });
    }

    const modalJurnal = document.getElementById('modalDetailJurnal');
    if (modalJurnal) {
        modalJurnal.addEventListener('click', function (e) {
            if (e.target === modalJurnal) {
                closeModalDetailJurnal();
            }
        });
    }
});

/**
 * Modal Pop-up Detail Jurnal Umum
 */
window.openModalDetailJurnal = function (jurnalId) {
    const modal = document.getElementById('modalDetailJurnal');
    const loading = document.getElementById('modalJurnalLoading');
    const content = document.getElementById('modalJurnalContent');

    if (!modal) return;

    modal.style.display = 'flex';

    if (loading) loading.style.display = 'block';
    if (content) content.style.display = 'none';

    const baseUrl = (window.appConfig && window.appConfig.baseUrl) ? window.appConfig.baseUrl : '';

    fetch(`${baseUrl}/keuangan/jurnal/${jurnalId}?format=json`, {
        headers: {
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
        }
    })
    .then(res => res.json())
    .then(res => {
        if (loading) loading.style.display = 'none';
        if (res.status === 'success' && res.data) {
            populateModalJurnalData(res.data);
            if (content) content.style.display = 'block';
        }
    })
    .catch(err => {
        if (loading) loading.style.display = 'none';
        console.error('Gagal mengambil detail jurnal:', err);
    });
};

window.closeModalDetailJurnal = function () {
    const modal = document.getElementById('modalDetailJurnal');
    if (!modal) return;
    modal.style.display = 'none';
};

function populateModalJurnalData(j) {
    const elNo = document.getElementById('modalJurnalNo');
    const elTgl = document.getElementById('modalJurnalTgl');
    const elTipe = document.getElementById('modalJurnalTipe');
    const elRef = document.getElementById('modalJurnalRef');
    const elKet = document.getElementById('modalJurnalKeterangan');
    const elUser = document.getElementById('modalJurnalCreatedBy');
    const elDebet = document.getElementById('modalJurnalTotalDebet');
    const elKredit = document.getElementById('modalJurnalTotalKredit');
    const tbody = document.getElementById('modalJurnalLinesTbody');

    if (elNo) elNo.textContent = j.jurnal_no;
    if (elTgl) elTgl.textContent = new Date(j.tgl_jurnal).toLocaleDateString('id-ID', { day: '2-digit', month: 'long', year: 'numeric' });
    if (elTipe) elTipe.innerHTML = `<span class="badge-tipe-jurnal">${j.tipe_transaksi || '-'}</span>`;
    if (elRef) elRef.textContent = j.ref_no || '-';
    if (elKet) elKet.textContent = j.keterangan || '-';
    if (elUser) elUser.textContent = j.created_by || 'SYSTEM';

    if (elDebet) elDebet.textContent = 'Rp ' + Math.round(j.total_debet).toLocaleString('id-ID');
    if (elKredit) elKredit.textContent = 'Rp ' + Math.round(j.total_kredit).toLocaleString('id-ID');

    if (tbody && j.details) {
        let linesHtml = '';
        j.details.forEach(dtl => {
            const coaCode = dtl.coa ? dtl.coa.kode_akun : '-';
            const coaName = dtl.coa ? dtl.coa.nama_akun : 'Akun';
            const debet = parseFloat(dtl.debet || 0);
            const kredit = parseFloat(dtl.kredit || 0);

            linesHtml += `
                <tr>
                    <td style="padding: 0.65rem 0.95rem;">
                        <span class="coa-code-pill">${coaCode}</span>
                        <strong style="color: #0f172a; margin-left: 6px;">${coaName}</strong>
                    </td>
                    <td style="padding: 0.65rem 0.95rem; color: #475569; font-size: 0.8rem;">
                        ${dtl.keterangan || '-'}
                    </td>
                    <td style="padding: 0.65rem 0.95rem; text-align: right; font-weight: 800; color: ${debet > 0 ? '#047857' : '#cbd5e1'}; font-family: 'SF Mono', Consolas, monospace;">
                        ${debet > 0 ? 'Rp ' + Math.round(debet).toLocaleString('id-ID') : '-'}
                    </td>
                    <td style="padding: 0.65rem 0.95rem; text-align: right; font-weight: 800; color: ${kredit > 0 ? '#4338ca' : '#cbd5e1'}; font-family: 'SF Mono', Consolas, monospace;">
                        ${kredit > 0 ? 'Rp ' + Math.round(kredit).toLocaleString('id-ID') : '-'}
                    </td>
                </tr>
            `;
        });
        tbody.innerHTML = linesHtml;
    }
}

document.addEventListener('keydown', function (event) {
    if (event.key === 'Escape') {
        closeModalDetailJurnal();
        closeEditTempoModal();
    }
});
