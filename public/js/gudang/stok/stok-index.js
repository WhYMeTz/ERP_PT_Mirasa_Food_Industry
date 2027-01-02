(function () {
    'use strict';

    let activeFilter = 'all';

    function formatNumber(val, decimals) {
        const num = Number(val || 0);
        return num.toLocaleString('id-ID', {
            minimumFractionDigits: decimals,
            maximumFractionDigits: decimals
        });
    }

    function renderBatchStatusBadge(statusBatch) {
        const st = String(statusBatch || 'RELEASED').toUpperCase();
        if (st === 'QUARANTINE') {
            return '<span class="stok-badge-status stok-badge-quarantine"><span class="dot"></span><span>Karantina</span></span>';
        }
        if (st === 'HOLD') {
            return '<span class="stok-badge-status stok-badge-hold"><span class="dot"></span><span>Hold</span></span>';
        }
        if (st === 'EXPIRED') {
            return '<span class="stok-badge-status stok-badge-expired"><span class="dot"></span><span>Expired</span></span>';
        }
        return '<span class="stok-badge-status stok-badge-released"><span class="dot"></span><span>Released</span></span>';
    }

    function escapeHtml(val) {
        return String(val ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function renderGradeBadge(gradeCd, hasGrade, gradeLabel, gradeTone) {
        if (gradeLabel && gradeTone) {
            const safeTone = ['a', 'b', 'reject', 'none'].includes(String(gradeTone)) ? String(gradeTone) : 'a';
            return `<span class="stok-pill-badge stok-pill-grade-${safeTone}"><span class="dot"></span><span>${escapeHtml(gradeLabel)}</span></span>`;
        }
        const g = String(gradeCd || '').trim().toUpperCase();
        if (!g || ['NON-GRADE', 'NON_GRADE', 'NON GRADE'].includes(g)) {
            return '<span class="stok-pill-badge stok-pill-grade-none"><span class="dot"></span><span>Non-Grade</span></span>';
        }
        if (g === 'RILIS' || g === 'KW1' || g === 'KW 1') {
            return '<span class="stok-pill-badge stok-pill-grade-a"><span class="dot"></span><span>Rilis</span></span>';
        }
        if (g === 'KW2' || g === 'KW 2') {
            return '<span class="stok-pill-badge stok-pill-grade-b"><span class="dot"></span><span>KW 2</span></span>';
        }
        if (g === 'HOLD') {
            return '<span class="stok-pill-badge stok-pill-grade-b"><span class="dot"></span><span>Hold QC</span></span>';
        }
        if (g === 'AFKIR' || g === 'REJECT' || g === 'R') {
            return '<span class="stok-pill-badge stok-pill-grade-reject"><span class="dot"></span><span>Afkir</span></span>';
        }
        if (g === 'RETUR') {
            return '<span class="stok-pill-badge stok-pill-grade-b"><span class="dot"></span><span>Retur</span></span>';
        }
        if (g === 'A') {
            return '<span class="stok-pill-badge stok-pill-grade-a"><span class="dot"></span><span>Grade A</span></span>';
        }
        if (g === 'B') {
            return '<span class="stok-pill-badge stok-pill-grade-b"><span class="dot"></span><span>Grade B</span></span>';
        }
        return `<span class="stok-pill-badge stok-pill-grade-a"><span class="dot"></span><span>${escapeHtml(g)}</span></span>`;
    }

    function renderExpiryBadge(b) {
        if (!b.expired_tgl || b.expired_tgl === '-') {
            return '<span style="color: #94a3b8; white-space: nowrap;">-</span>';
        }
        if (b.is_expired) {
            return `<span style="color: #b91c1c; font-weight: 700; white-space: nowrap;">${b.expired_tgl} (Expired)</span>`;
        }
        if (b.is_h7) {
            return `<span style="color: #b45309; font-weight: 700; white-space: nowrap;">${b.expired_tgl} (H-7)</span>`;
        }
        if (b.is_h30) {
            return `<span style="color: #0369a1; font-weight: 600; white-space: nowrap;">${b.expired_tgl} (H-30)</span>`;
        }
        return `<span style="color: #64748b; white-space: nowrap;">${b.expired_tgl}</span>`;
    }

    window.selectBarang = function (item) {
        if (!item) return;

        document.querySelectorAll('.master-item-card').forEach(function (el) {
            el.style.border = '1px solid #e2e8f0';
            el.style.background = '#ffffff';
        });

        const activeCard = document.getElementById('item-card-' + item.barang_id);
        if (activeCard) {
            activeCard.style.border = '1px solid #0f172a';
            activeCard.style.background = '#f8fafc';
        }

        const cfg = window.stokIndexConfig || {};
        const dtlCdEl = document.getElementById('dtlCd');
        const dtlNmEl = document.getElementById('dtlNm');
        const dtlJenisEl = document.getElementById('dtlJenis');
        if (dtlCdEl) dtlCdEl.textContent = item.barang_cd;
        if (dtlNmEl) dtlNmEl.textContent = item.barang_nm;
        if (dtlJenisEl) dtlJenisEl.textContent = item.jenis_nm;

        const badgeSpan = document.getElementById('dtlStatusBadge');
        if (badgeSpan) {
            if (item.status === 'habis') {
                badgeSpan.innerHTML = '<span class="stok-pill-badge stok-pill-habis"><span class="dot"></span><span>Habis</span></span>';
            } else if (item.status === 'menipis') {
                badgeSpan.innerHTML = '<span class="stok-pill-badge stok-pill-menipis"><span class="dot"></span><span>Menipis</span></span>';
            } else {
                badgeSpan.innerHTML = '<span class="stok-pill-badge stok-pill-aman"><span class="dot"></span><span>Aman</span></span>';
            }
        }

        const btnLedger = document.getElementById('dtlBtnLedger');
        if (btnLedger && cfg.ledgerUrl) {
            btnLedger.href = cfg.ledgerUrl + '?barang_id=' + item.barang_id;
        }

        const canViewHarga = Boolean(cfg.canViewHarga);
        const canViewNilai = Boolean(cfg.canViewNilai);
        const showNilaiCol = canViewHarga || canViewNilai;

        const sisaColor = item.status === 'habis' ? '#94a3b8' : (item.status === 'menipis' ? '#d97706' : '#059669');
        const dtlSisaQtyEl = document.getElementById('dtlSisaQty');
        const dtlMinStokEl = document.getElementById('dtlMinStok');
        const dtlAwalKeluarEl = document.getElementById('dtlAwalKeluar');
        if (dtlSisaQtyEl) dtlSisaQtyEl.innerHTML = `<span style="color: ${sisaColor}">${formatNumber(item.sisa_qty, 2)}</span> <span style="font-size: 0.75rem; font-weight: 600; color: #64748b;">${item.satuan_nm}</span>`;
        if (dtlMinStokEl) dtlMinStokEl.textContent = item.min_stok > 0 ? `${formatNumber(item.min_stok, 0)} ${item.satuan_nm}` : 'Belum diatur';
        if (dtlAwalKeluarEl) dtlAwalKeluarEl.innerHTML = `Masuk: ${formatNumber(item.qty_awal, 0)} <br> Keluar: <span style="color: #dc2626">${formatNumber(item.qty_keluar, 0)}</span>`;
        const dtlNilaiEl = document.getElementById('dtlNilaiTotal');
        if (dtlNilaiEl && canViewNilai) {
            dtlNilaiEl.textContent = 'Rp ' + formatNumber(item.nilai_total || 0, 0);
        }

        const tbody = document.getElementById('dtlBatchTbody');
        const countBadge = document.getElementById('dtlBatchCountBadge');
        if (countBadge) countBadge.textContent = `${item.batches ? item.batches.length : 0} Batch`;
        if (!tbody) return;

        if (!item.batches || item.batches.length === 0) {
            tbody.innerHTML = `<tr><td colspan="${showNilaiCol ? 7 : 6}" style="text-align: center; padding: 2rem 1rem; color: #94a3b8;">Belum ada catatan batch penerimaan untuk barang ini.</td></tr>`;
            return;
        }

        let html = '';
        item.batches.forEach(function (b, idx) {
            const isQuarantined = ['QUARANTINE', 'HOLD'].includes(String(b.status_batch || 'RELEASED').toUpperCase());
            const isFirst = (idx === 0 && !b.is_habis && !isQuarantined);
            const rowBg = b.is_habis ? '#fafafa' : (isQuarantined ? '#fef2f2' : (isFirst ? '#f0fdf4' : '#ffffff'));
            const textColor = b.is_habis ? '#94a3b8' : '#0f172a';
            const nextStatus = isQuarantined ? 'RELEASED' : 'QUARANTINE';
            const actionLabel = isQuarantined ? 'Lepas Karantina' : 'Karantina';

            html += `
                <tr style="background: ${rowBg};">
                    <td style="text-align: center; color: #64748b; width: 36px;">
                        ${isFirst ? '<span style="font-size: 0.68rem; font-weight: 700; color: #059669;" title="Prioritas 1 FIFO">P1</span>' : (idx + 1)}
                    </td>
                    <td>
                        <div style="display: flex; flex-direction: column; align-items: flex-start; gap: 0.25rem;">
                            <span class="batch-clickable" onclick="showBatchDetailModal('${b.batch_no}', ${item.barang_id})" title="Klik untuk melihat riwayat batch" style="display: inline-block; white-space: nowrap; font-family: monospace; font-weight: 700; font-size: 0.76rem; background: ${b.is_habis ? '#f1f5f9' : '#e0f2fe'}; color: ${b.is_habis ? '#94a3b8' : '#0369a1'}; padding: 0.15rem 0.45rem; border-radius: 4px; border: 1px solid ${b.is_habis ? '#e2e8f0' : '#bae6fd'};">
                                ${b.batch_no}
                            </span>
                            ${renderGradeBadge(b.grade_cd, b.has_grade, b.grade_label, b.grade_tone)}
                        </div>
                    </td>
                    <td style="color: #334155;">${b.gudang_nm}</td>
                    <td>
                        <div style="display: flex; flex-direction: column; gap: 0.15rem;">
                            <div class="stok-batch-meta-line">Masuk: ${b.tgl_terima}</div>
                            <div class="stok-batch-meta-line">Exp: ${renderExpiryBadge(b)}</div>
                        </div>
                    </td>
                    <td style="text-align: right; font-weight: 700; white-space: nowrap; color: ${b.is_habis ? '#94a3b8' : '#059669'};">
                        ${formatNumber(b.sisa_qty, 2)} ${item.satuan_nm}
                    </td>
                    ${showNilaiCol ? `
                    <td style="text-align: right; white-space: nowrap;">
                        ${canViewNilai && b.nilai !== null && b.nilai !== undefined ? `<div style="font-weight: 700; color: ${textColor}; white-space: nowrap;">Rp ${formatNumber(b.nilai, 0)}</div>` : ''}
                        ${canViewHarga && b.harga_satuan !== null && b.harga_satuan !== undefined ? `<div style="font-size: 0.71rem; color: #64748b; white-space: nowrap;">@ Rp ${formatNumber(b.harga_satuan, 0)}</div>` : ''}
                    </td>` : ''}
                    <td style="text-align: center; white-space: nowrap;">
                        <div style="display: flex; flex-direction: column; align-items: center; gap: 0.25rem;">
                            ${renderBatchStatusBadge(b.status_batch)}
                            ${!b.is_habis && b.stok_id ? `<button type="button" onclick="openBatchStatusModal(${b.stok_id}, '${b.batch_no}', '${nextStatus}')" style="font-size: 0.68rem; font-weight: 600; color: ${isQuarantined ? '#059669' : '#b91c1c'}; background: transparent; border: none; cursor: pointer; text-decoration: underline; padding: 0; white-space: nowrap;">${actionLabel}</button>` : ''}
                        </div>
                    </td>
                </tr>
            `;
        });

        tbody.innerHTML = html;
    };

    window.filterMasterList = function () {
        const searchEl = document.getElementById('masterSearchInput');
        if (!searchEl) return;
        const query = searchEl.value.toLowerCase().trim();
        const cards = document.querySelectorAll('.master-item-card');
        let visibleCount = 0;

        cards.forEach(function (card) {
            const searchData = card.getAttribute('data-search') || '';
            const statusData = card.getAttribute('data-status') || '';
            const matchesSearch = !query || searchData.includes(query);
            const matchesChip = (activeFilter === 'all') || (statusData === activeFilter);

            if (matchesSearch && matchesChip) {
                card.style.display = 'block';
                visibleCount++;
            } else {
                card.style.display = 'none';
            }
        });

        const labelEl = document.getElementById('itemCountLabel');
        if (labelEl) {
            labelEl.textContent = `Menampilkan ${visibleCount} barang`;
        }
    };

    window.setChipFilter = function (filterType, btn) {
        activeFilter = filterType;
        document.querySelectorAll('.btn-chip').forEach(function (b) {
            b.style.background = '#ffffff';
            b.style.color = '#475569';
        });

        btn.style.background = '#0f172a';
        btn.style.color = '#ffffff';
        window.filterMasterList();
    };

    window.toggleBatchRow = function (id) {
        const d = document.getElementById('drawer-batch-' + id);
        const c = document.getElementById('icon-chevron-' + id);
        if (!d) return;
        const isHidden = d.style.display === 'none' || d.style.display === '';
        d.style.display = isHidden ? 'table-row' : 'none';
        if (c) c.style.transform = isHidden ? 'rotate(90deg)' : 'rotate(0deg)';
    };

    window.toggleAllBatches = function (show) {
        document.querySelectorAll('[id^="drawer-batch-"]').forEach(function (el) {
            el.style.display = show ? 'table-row' : 'none';
        });
        document.querySelectorAll('[id^="icon-chevron-"]').forEach(function (el) {
            el.style.transform = show ? 'rotate(90deg)' : 'rotate(0deg)';
        });
    };

    window.openBatchStatusModal = function (stokId, batchNo, targetStatus) {
        const modal = document.getElementById('modalBatchStatus');
        if (!modal) return;

        document.getElementById('batchStatusStokId').value = stokId;
        document.getElementById('batchStatusTarget').value = targetStatus;
        document.getElementById('batchStatusNoLabel').textContent = batchNo;
        document.getElementById('batchStatusAlasan').value = '';

        const titleEl = document.getElementById('batchStatusModalTitle');
        const descEl = document.getElementById('batchStatusModalDesc');
        const submitBtn = document.getElementById('batchStatusSubmitBtn');

        if (targetStatus === 'QUARANTINE') {
            titleEl.textContent = 'Karantina Batch Stok';
            descEl.textContent = 'Batch yang dikarantina tidak akan ikut terpotong oleh alokasi FIFO produksi maupun transfer gudang.';
            submitBtn.textContent = 'Konfirmasi Karantina';
            submitBtn.style.background = '#b91c1c';
        } else {
            titleEl.textContent = 'Lepas Karantina Batch (Release)';
            descEl.textContent = 'Batch akan dikembalikan ke status RELEASED dan tersedia kembali untuk alokasi FIFO.';
            submitBtn.textContent = 'Lepas Karantina';
            submitBtn.style.background = '#059669';
        }

        const errBox = document.getElementById('batchStatusError');
        if (errBox) {
            errBox.style.display = 'none';
            errBox.textContent = '';
        }

        modal.style.display = 'flex';
    };

    window.closeBatchStatusModal = function () {
        const modal = document.getElementById('modalBatchStatus');
        if (modal) modal.style.display = 'none';
    };

    window.submitBatchStatusForm = function (event) {
        event.preventDefault();
        const cfg = window.stokIndexConfig || {};
        const stokId = document.getElementById('batchStatusStokId').value;
        const targetStatus = document.getElementById('batchStatusTarget').value;
        const alasan = document.getElementById('batchStatusAlasan').value;
        const submitBtn = document.getElementById('batchStatusSubmitBtn');
        const errBox = document.getElementById('batchStatusError');

        if (!cfg.batchStatusBaseUrl) return;

        const url = cfg.batchStatusBaseUrl.replace('__ID__', stokId);
        submitBtn.disabled = true;

        fetch(url, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': cfg.csrfToken || ''
            },
            body: JSON.stringify({
                status_batch: targetStatus,
                alasan: alasan
            })
        })
        .then(function (res) {
            return res.json().then(function (data) {
                return { ok: res.ok, data: data };
            });
        })
        .then(function (result) {
            if (!result.ok || result.data.status !== 'success') {
                throw new Error(result.data.message || 'Gagal memperbarui status batch.');
            }
            window.closeBatchStatusModal();
            window.location.reload();
        })
        .catch(function (err) {
            if (errBox) {
                errBox.textContent = err.message;
                errBox.style.display = 'block';
            }
        })
        .finally(function () {
            submitBtn.disabled = false;
        });
    };

    document.addEventListener('DOMContentLoaded', function () {
        const cfg = window.stokIndexConfig || {};
        if (cfg.firstItem) {
            window.selectBarang(cfg.firstItem);
        }
    });
})();
