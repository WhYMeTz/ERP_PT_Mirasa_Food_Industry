/**
 * Formulir Sortir Ulang & Rework Produk (Workstation Standard)
 * PT Mirasa Food Industry
 */

document.addEventListener('DOMContentLoaded', function () {
    let availableBatches = [];
    let filteredBatchIndices = [];
    let activeFilter = 'ALL';
    let focusedOptionIdx = -1;
    let currentBatch = null;

    const gudangSelect = document.getElementById('gudangId');
    const produksiTglInput = document.getElementById('produksiTgl');
    const expiredTglInput = document.getElementById('expiredTglInput');
    const targetBarangSelect = document.getElementById('targetBarangId');
    const wipRecHint = document.getElementById('wipRecHint');
    const alasanQcInput = document.getElementById('alasanQc');

    const batchPickerWrap = document.getElementById('batchPickerWrap');
    const batchSearchBox = document.getElementById('batchSearchBox');
    const batchSearchInput = document.getElementById('batchSearchInput');
    const batchCountPill = document.getElementById('batchCountPill');
    const batchPickerDropdown = document.getElementById('batchPickerDropdown');
    const batchSelectedCard = document.getElementById('batchSelectedCard');
    const batchSelectedTitle = document.getElementById('batchSelectedTitle');
    const batchSelectedMeta = document.getElementById('batchSelectedMeta');

    const pillCountAll = document.getElementById('pillCountAll');
    const pillCountRetur = document.getElementById('pillCountRetur');
    const pillCountFg = document.getElementById('pillCountFg');
    const pillCountWip = document.getElementById('pillCountWip');

    const reworkBarangId = document.getElementById('reworkBarangId');
    const reworkBatchNo = document.getElementById('reworkBatchNo');
    const reworkSourceGrade = document.getElementById('reworkSourceGrade');
    const batchSummaryBar = document.getElementById('batchSummaryBar');
    const batchSummaryText = document.getElementById('batchSummaryText');

    const topLiveKw2 = document.getElementById('topLiveKw2');
    const topLiveHppKg = document.getElementById('topLiveHppKg');
    const topLiveSourceLabel = document.getElementById('topLiveSourceLabel');

    const reworkQtyInput = document.getElementById('reworkQty');
    const reworkSatuanLabel = document.getElementById('reworkSatuanLabel');
    const qtyKw2Input = document.getElementById('qtyKw2');
    const qtyLengketInput = document.getElementById('qtyLengket');
    const qtyRemahanInput = document.getElementById('qtyRemahan');

    const pctKw2Display = document.getElementById('pctKw2Display');
    const pctLengketDisplay = document.getElementById('pctLengketDisplay');
    const pctRemahanDisplay = document.getElementById('pctRemahanDisplay');
    const totalOutputFooter = document.getElementById('totalOutputFooter');
    const balanceStatusText = document.getElementById('balanceStatusText');

    const dispQtySumber = document.getElementById('dispQtySumber');
    const dispQtyKw2 = document.getElementById('dispQtyKw2');
    const dispQtyAfkir = document.getElementById('dispQtyAfkir');
    const dispHppPerKg = document.getElementById('dispHppPerKg');
    const dispReworkLossSub = document.getElementById('dispReworkLossSub');

    const cardPemulihanKarton = document.getElementById('cardPemulihanKarton');
    const dusDibongkarInput = document.getElementById('dusDibongkar');
    const dusPuteranInput = document.getElementById('dusPuteran');
    const dusRusakInput = document.getElementById('dusRusak');
    const kartonBalanceNotice = document.getElementById('kartonBalanceNotice');

    const formRework = document.getElementById('formRework');
    const btnSubmit = document.getElementById('btnSubmit');

    function escapeHtml(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    function formatRupiah(num) {
        return 'Rp ' + Math.round(Number(num || 0)).toLocaleString('id-ID');
    }

    function formatDecimal(num) {
        return Number(num || 0).toLocaleString('id-ID', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        });
    }

    function getErrorContainer(el) {
        return el.closest('.rwk-picker-wrap') || el.closest('.rwk-field-col') || el.closest('.rt-bottom-card') || el.parentElement;
    }

    function clearFieldError(el) {
        if (!el) return;
        el.classList.remove('po-input-error');
        const unitWrap = el.closest('.rwk-unit-input-wrap');
        if (unitWrap) unitWrap.classList.remove('has-error');
        const container = getErrorContainer(el);
        const msgEl = container?.querySelector('.po-field-error-msg');
        if (msgEl) msgEl.remove();
    }

    function addFieldError(errors, firstErrorRef, el, msg) {
        errors.push(msg);
        if (!el) return;
        if (!firstErrorRef.el) firstErrorRef.el = el;
        const unitWrap = el.closest('.rwk-unit-input-wrap');
        if (unitWrap) {
            unitWrap.classList.add('has-error');
        } else {
            el.classList.add('po-input-error');
        }

        const container = getErrorContainer(el);
        if (container && !container.querySelector('.po-field-error-msg')) {
            const errDiv = document.createElement('div');
            errDiv.className = 'po-field-error-msg';
            errDiv.textContent = msg;
            container.appendChild(errDiv);
        }

        const autoClear = () => {
            clearFieldError(el);
            el.removeEventListener('input', autoClear);
            el.removeEventListener('change', autoClear);
        };
        el.addEventListener('input', autoClear);
        el.addEventListener('change', autoClear);
    }

    function rebuildWipTargetOptions(batch) {
        if (!targetBarangSelect) return;
        const allTargets = Array.isArray(window.appConfig?.wipTargets) ? window.appConfig.wipTargets : [];
        if (allTargets.length === 0) return;

        const prevSelected = targetBarangSelect.value || '';
        const priorityIds = new Set();

        if (batch && batch.default_wip_barang_id) {
            priorityIds.add(String(batch.default_wip_barang_id));
        }

        const berkoItem = allTargets.find(t => String(t.barang_cd).toUpperCase() === 'WIP-BRK');
        if (berkoItem) {
            priorityIds.add(String(berkoItem.barang_id));
        }

        if (priorityIds.size === 0 || !batch) {
            ['WIP-ASB', 'WIP-ASW', 'WIP-BRK', 'WIP-FCC'].forEach(cd => {
                const match = allTargets.find(t => String(t.barang_cd).toUpperCase() === cd);
                if (match) priorityIds.add(String(match.barang_id));
            });
        } else {
            const nameUpper = String(batch.barang_nm || '').toUpperCase();
            if (nameUpper.includes('MAKSI') || nameUpper.includes('ASIN')) {
                ['WIP-ASB', 'WIP-ASW'].forEach(cd => {
                    const match = allTargets.find(t => String(t.barang_cd).toUpperCase() === cd);
                    if (match) priorityIds.add(String(match.barang_id));
                });
            }
        }

        const primaryList = [];
        const otherList = [];

        if (batch && batch.default_wip_barang_id) {
            const firstMatch = allTargets.find(t => String(t.barang_id) === String(batch.default_wip_barang_id));
            if (firstMatch) primaryList.push(firstMatch);
        }

        allTargets.forEach(t => {
            if (primaryList.some(p => String(p.barang_id) === String(t.barang_id))) return;
            if (priorityIds.has(String(t.barang_id))) {
                primaryList.push(t);
            } else {
                otherList.push(t);
            }
        });

        let html = '<option value="">-- Pilih WIP Tujuan --</option>';
        if (primaryList.length > 0) {
            const grpLabel = batch ? 'Pilihan Utama / Sesuai Produk Asal' : 'Pilihan Utama / Disarankan';
            html += `<optgroup label="${escapeHtml(grpLabel)}">`;
            primaryList.forEach(t => {
                html += `<option value="${escapeHtml(t.barang_id)}">${escapeHtml(t.barang_nm)} (${escapeHtml(t.barang_cd)})</option>`;
            });
            html += '</optgroup>';
        }
        if (otherList.length > 0) {
            html += '<optgroup label="Item WIP Layak Olah Lainnya">';
            otherList.forEach(t => {
                html += `<option value="${escapeHtml(t.barang_id)}">${escapeHtml(t.barang_nm)} (${escapeHtml(t.barang_cd)})</option>`;
            });
            html += '</optgroup>';
        }

        targetBarangSelect.innerHTML = html;
        if (prevSelected && Array.from(targetBarangSelect.options).some(o => String(o.value) === String(prevSelected))) {
            targetBarangSelect.value = prevSelected;
        } else {
            targetBarangSelect.value = '';
        }
    }

    function updatePickerPillCounts() {
        const totalAll = availableBatches.length;
        const totalRetur = availableBatches.filter(b => b.is_retur).length;
        const totalFg = availableBatches.filter(b => b.is_fg).length;
        const totalWip = availableBatches.filter(b => !b.is_fg).length;

        if (pillCountAll) pillCountAll.textContent = String(totalAll);
        if (pillCountRetur) pillCountRetur.textContent = String(totalRetur);
        if (pillCountFg) pillCountFg.textContent = String(totalFg);
        if (pillCountWip) pillCountWip.textContent = String(totalWip);
    }

    function matchesCategoryFilter(b) {
        if (activeFilter === 'RETUR') return !!b.is_retur;
        if (activeFilter === 'FG') return !!b.is_fg;
        if (activeFilter === 'WIP') return !b.is_fg;
        return true;
    }

    function renderBatchDropdown(openDropdown = true) {
        if (!batchPickerDropdown) return;

        const keyword = (batchSearchInput?.value || '').trim().toLowerCase();
        filteredBatchIndices = [];

        availableBatches.forEach((b, idx) => {
            if (!matchesCategoryFilter(b)) return;
            if (keyword !== '') {
                const hay = [
                    b.barang_nm,
                    b.barang_cd,
                    b.batch_no,
                    b.grade_cd,
                    b.status_batch,
                    b.retur_no || '',
                    b.customer_nm || '',
                    b.alasan_txt || '',
                    b.is_fg ? 'fg karton' : 'wip curah kg'
                ].join(' ').toLowerCase();
                if (!hay.includes(keyword)) return;
            }
            filteredBatchIndices.push(idx);
        });

        if (batchCountPill) {
            batchCountPill.textContent = `${filteredBatchIndices.length}`;
        }

        focusedOptionIdx = -1;

        if (filteredBatchIndices.length === 0) {
            batchPickerDropdown.innerHTML = `<div style="padding: 1rem; text-align: center; font-size: 0.78rem; color: #94a3b8;">
                Tidak ada batch yang cocok dengan filter / kata kunci "${escapeHtml(keyword || activeFilter)}".
            </div>`;
        } else {
            let html = '';
            filteredBatchIndices.slice(0, 80).forEach((realIdx, listPos) => {
                const b = availableBatches[realIdx];
                const sisaFmt = Number(b.sisa_qty).toLocaleString('id-ID', { maximumFractionDigits: 2 });
                const tagClass = b.is_retur ? 'is-retur' : 'is-normal';
                const tagText = b.is_retur
                    ? (b.retur_no ? `RETUR • ${b.grade_cd}` : `${b.grade_cd} • ${b.status_batch}`)
                    : `${b.is_fg ? 'FG' : 'WIP'} • Grade ${b.grade_cd}`;
                const returLineHtml = b.retur_no
                    ? `<div style="font-size: 0.71rem; font-weight: 700; color: #0f172a; margin-bottom: 2px;">${escapeHtml(b.retur_no)} &bull; ${escapeHtml(b.customer_nm || '')}${b.retur_tgl ? ' (' + escapeHtml(b.retur_tgl) + ')' : ''}${b.alasan_txt ? ' &mdash; ' + escapeHtml(b.alasan_txt) : ''}</div>`
                    : '';

                html += `
                    <div class="rwk-picker-option" role="option" data-real-idx="${realIdx}" data-list-pos="${listPos}">
                        <div style="min-width: 0;">
                            ${returLineHtml}
                            <div>
                                <span class="rwk-opt-title">${escapeHtml(b.barang_nm)}</span>
                                <span class="rwk-opt-code">${escapeHtml(b.barang_cd)}</span>
                                <span class="rwk-opt-tag ${tagClass}">${escapeHtml(tagText)}</span>
                            </div>
                            <div class="rwk-opt-meta">
                                Batch: <strong style="color:#0f172a;">${escapeHtml(b.batch_no)}</strong>
                                &bull; HPP: ${escapeHtml(formatRupiah(b.harga_satuan))}/${escapeHtml(b.satuan_nm)}
                                &bull; Exp: ${escapeHtml(b.expired_tgl_label || '-')}
                            </div>
                        </div>
                        <div class="rwk-opt-qty">${sisaFmt} ${escapeHtml(b.satuan_nm)}</div>
                    </div>
                `;
            });
            batchPickerDropdown.innerHTML = html;

            batchPickerDropdown.querySelectorAll('.rwk-picker-option').forEach(optEl => {
                optEl.addEventListener('mousedown', function (ev) {
                    ev.preventDefault();
                    const realIdx = parseInt(this.dataset.realIdx, 10);
                    selectBatch(realIdx);
                });
            });
        }

        if (openDropdown) {
            batchPickerDropdown.style.display = 'block';
        }
    }

    window.setBatchFilter = function (filterKey) {
        activeFilter = filterKey || 'ALL';
        document.querySelectorAll('#batchFilterPills .rwk-seg-btn').forEach(btn => {
            btn.classList.toggle('is-active', btn.dataset.filter === activeFilter);
        });
        if (currentBatch) {
            clearSelectedBatch(true);
        }
        renderBatchDropdown(true);
        if (batchSearchInput) batchSearchInput.focus();
    };

    window.selectBatch = function (idx, preserveExistingQty = false) {
        const b = availableBatches[idx];
        if (!b) return;

        clearFieldError(batchSearchInput);
        if (batchPickerDropdown) batchPickerDropdown.style.display = 'none';

        currentBatch = b;
        reworkBarangId.value = b.barang_id;
        reworkBatchNo.value = b.batch_no;
        if (reworkSourceGrade) reworkSourceGrade.value = b.grade_cd || '';

        if (batchSearchBox) batchSearchBox.style.display = 'none';
        if (batchSelectedCard) batchSelectedCard.style.display = 'flex';
        if (batchSelectedTitle) {
            const prefix = b.retur_no ? `${b.retur_no} (${b.customer_nm}) — ` : '';
            batchSelectedTitle.textContent = `${prefix}${b.barang_nm} — Batch: ${b.batch_no}`;
        }
        if (batchSelectedMeta) {
            const sisaFmt = Number(b.sisa_qty).toLocaleString('id-ID', { maximumFractionDigits: 2 });
            batchSelectedMeta.textContent = `(${sisaFmt} ${b.satuan_nm})`;
        }

        if (batchSummaryBar && batchSummaryText) {
            const sisaFmt = Number(b.sisa_qty).toLocaleString('id-ID', { maximumFractionDigits: 2 });
            batchSummaryBar.style.display = 'flex';
            batchSummaryBar.className = b.is_retur ? 'rt-billing-bar is-warning' : 'rt-billing-bar is-neutral';
            batchSummaryText.innerHTML =
                `Sumber: <strong>${escapeHtml(b.barang_nm)} (${escapeHtml(b.barang_cd)})</strong> &bull; ` +
                `Batch: <strong>${escapeHtml(b.batch_no)}</strong> &bull; ` +
                `Grade: <strong>${escapeHtml(b.grade_cd)} (${escapeHtml(b.status_batch)})</strong> &bull; ` +
                `Sisa: <strong>${sisaFmt} ${escapeHtml(b.satuan_nm)}</strong> &bull; ` +
                `HPP Sumber: <strong>${escapeHtml(formatRupiah(b.harga_satuan))}/${escapeHtml(b.satuan_nm)}</strong>` +
                (b.expired_tgl_label && b.expired_tgl_label !== '-' ? ` &bull; Exp: <strong>${escapeHtml(b.expired_tgl_label)}</strong>` : '');
        }

        if (topLiveSourceLabel) {
            topLiveSourceLabel.textContent = `${b.barang_nm} (${b.grade_cd})`;
        }

        if (expiredTglInput && b.expired_tgl && (!preserveExistingQty || !expiredTglInput.value)) {
            expiredTglInput.value = b.expired_tgl;
        }

        reworkQtyInput.max = b.sisa_qty;
        reworkSatuanLabel.textContent = (b.satuan_nm || (b.is_fg ? 'Karton' : 'KG')).toUpperCase();

        if (!preserveExistingQty || !reworkQtyInput.value || parseFloat(reworkQtyInput.value) <= 0) {
            reworkQtyInput.value = b.sisa_qty;
        }

        if (b.is_fg) {
            cardPemulihanKarton.style.display = 'block';
            const qtyVal = parseFloat(reworkQtyInput.value) || b.sisa_qty || 0;
            const curDus = parseInt(dusDibongkarInput?.value || '0', 10) || 0;
            if (dusDibongkarInput && (!preserveExistingQty || curDus <= 0)) {
                dusDibongkarInput.value = Math.max(0, Math.floor(qtyVal));
            }
        } else {
            cardPemulihanKarton.style.display = 'none';
            if (dusDibongkarInput) dusDibongkarInput.value = 0;
            if (dusPuteranInput) dusPuteranInput.value = 0;
            if (dusRusakInput) dusRusakInput.value = 0;
        }

        rebuildWipTargetOptions(b);

        if (targetBarangSelect && b.default_wip_barang_id && (!preserveExistingQty || !targetBarangSelect.value)) {
            const hasOpt = Array.from(targetBarangSelect.options).some(o => String(o.value) === String(b.default_wip_barang_id));
            if (hasOpt) {
                targetBarangSelect.value = String(b.default_wip_barang_id);
                clearFieldError(targetBarangSelect);
                if (wipRecHint) {
                    const reasonTxt = b.recommendation_reason || 'Rekomendasi asal bahan';
                    wipRecHint.textContent = `${reasonTxt} • Masuk Grade KW 2 (tetap bisa diubah)`;
                    wipRecHint.style.color = '#047857';
                    wipRecHint.style.display = 'block';
                }
            }
        } else if (wipRecHint && targetBarangSelect && targetBarangSelect.value && b.default_wip_barang_id && String(targetBarangSelect.value) !== String(b.default_wip_barang_id)) {
            wipRecHint.textContent = 'Pilihan dialihkan manual oleh operator • Masuk Grade KW 2';
            wipRecHint.style.color = '#475569';
            wipRecHint.style.display = 'block';
        }

        if (alasanQcInput && b.is_retur && !alasanQcInput.value.trim()) {
            alasanQcInput.value = b.alasan_txt || 'Kemasan Retur Rusak / Penyok';
            clearFieldError(alasanQcInput);
        }

        calculateAllocation();
        checkCartonBalance();
    };

    window.clearSelectedBatch = function (skipFocus = false) {
        currentBatch = null;
        reworkBarangId.value = '';
        reworkBatchNo.value = '';
        if (reworkSourceGrade) reworkSourceGrade.value = '';

        if (batchSummaryBar) batchSummaryBar.style.display = 'none';
        if (topLiveSourceLabel) topLiveSourceLabel.textContent = 'Belum pilih batch';
        cardPemulihanKarton.style.display = 'none';
        if (batchSelectedCard) batchSelectedCard.style.display = 'none';
        if (batchSearchBox) batchSearchBox.style.display = 'flex';
        if (batchSearchInput) {
            batchSearchInput.value = '';
            if (!skipFocus) batchSearchInput.focus();
        }
        renderBatchDropdown(!skipFocus);
        if (targetBarangSelect) targetBarangSelect.value = '';
        if (wipRecHint) {
            wipRecHint.textContent = '';
            wipRecHint.style.display = 'none';
        }
        rebuildWipTargetOptions(null);
        calculateAllocation();
    };

    window.syncCartonFromQty = function () {
        if (!currentBatch || !currentBatch.is_fg || !dusDibongkarInput) return;
        const qtyAwal = parseFloat(reworkQtyInput.value) || 0;
        dusDibongkarInput.value = Math.max(0, Math.floor(qtyAwal));
        checkCartonBalance();
    };

    window.loadBatchesForWarehouse = function () {
        const gudangId = gudangSelect.value;
        currentBatch = null;
        reworkBarangId.value = '';
        reworkBatchNo.value = '';
        if (reworkSourceGrade) reworkSourceGrade.value = '';
        if (batchSummaryBar) batchSummaryBar.style.display = 'none';
        cardPemulihanKarton.style.display = 'none';
        if (batchSelectedCard) batchSelectedCard.style.display = 'none';
        if (batchSearchBox) batchSearchBox.style.display = 'flex';

        if (!gudangId) {
            availableBatches = [];
            updatePickerPillCounts();
            if (batchCountPill) batchCountPill.textContent = '0';
            if (batchSearchInput) {
                batchSearchInput.disabled = true;
                batchSearchInput.placeholder = 'Pilih Lokasi Gudang terlebih dahulu...';
            }
            return;
        }

        if (batchSearchInput) {
            batchSearchInput.disabled = true;
            batchSearchInput.placeholder = 'Memuat daftar batch tersedia...';
        }
        if (batchPickerDropdown) batchPickerDropdown.style.display = 'none';

        const url = (window.appConfig && window.appConfig.ajaxBatchesUrl)
            ? `${window.appConfig.ajaxBatchesUrl}?gudang_id=${encodeURIComponent(gudangId)}`
            : `/produksi/ajax-batches-rework?gudang_id=${encodeURIComponent(gudangId)}`;

        fetch(url)
            .then(res => res.json())
            .then(res => {
                if (!res.success || !res.data || res.data.length === 0) {
                    availableBatches = [];
                    updatePickerPillCounts();
                    if (batchCountPill) batchCountPill.textContent = '0';
                    if (batchSearchInput) {
                        batchSearchInput.disabled = false;
                        batchSearchInput.placeholder = 'Tidak ada stok batch WIP / FG di gudang ini';
                    }
                    return;
                }

                availableBatches = res.data;
                updatePickerPillCounts();
                if (batchSearchInput) {
                    batchSearchInput.disabled = false;
                    batchSearchInput.placeholder = 'Klik atau ketik No. Retur, Customer, Produk...';
                }

                const oldBrg = window.appConfig?.oldBarangId || '';
                const oldBatch = window.appConfig?.oldBatchNo || '';
                const oldGrade = (window.appConfig?.oldGradeCd || '').toUpperCase();

                let matchedIdx = -1;
                if (oldBrg && oldBatch) {
                    matchedIdx = availableBatches.findIndex(b =>
                        String(b.barang_id) === String(oldBrg) &&
                        b.batch_no === oldBatch &&
                        (!oldGrade || String(b.grade_cd).toUpperCase() === oldGrade)
                    );
                }

                const returCount = availableBatches.filter(b => b.is_retur).length;
                if (matchedIdx < 0 && returCount > 0) {
                    activeFilter = 'RETUR';
                    document.querySelectorAll('#batchFilterPills .rwk-seg-btn').forEach(btn => {
                        btn.classList.toggle('is-active', btn.dataset.filter === 'RETUR');
                    });
                }

                renderBatchDropdown(false);

                if (matchedIdx >= 0) {
                    selectBatch(matchedIdx, true);
                }
            })
            .catch(err => {
                console.error('Gagal memuat batch:', err);
                availableBatches = [];
                updatePickerPillCounts();
                if (batchSearchInput) {
                    batchSearchInput.disabled = false;
                    batchSearchInput.placeholder = 'Gagal memuat daftar batch. Silakan coba lagi.';
                }
            });
    };

    if (batchSearchInput) {
        batchSearchInput.addEventListener('focus', function () {
            if (availableBatches.length > 0 && !currentBatch) {
                renderBatchDropdown(true);
            }
        });

        batchSearchInput.addEventListener('click', function () {
            if (availableBatches.length > 0 && !currentBatch) {
                renderBatchDropdown(true);
            }
        });

        batchSearchInput.addEventListener('input', function () {
            clearFieldError(batchSearchInput);
            renderBatchDropdown(true);
        });

        batchSearchInput.addEventListener('keydown', function (e) {
            const items = batchPickerDropdown ? batchPickerDropdown.querySelectorAll('.rwk-picker-option') : [];
            if (e.key === 'ArrowDown') {
                e.preventDefault();
                if (batchPickerDropdown.style.display === 'none') {
                    renderBatchDropdown(true);
                    return;
                }
                focusedOptionIdx = Math.min(focusedOptionIdx + 1, items.length - 1);
                items.forEach((el, i) => el.classList.toggle('is-focused', i === focusedOptionIdx));
                if (items[focusedOptionIdx]) items[focusedOptionIdx].scrollIntoView({ block: 'nearest' });
            } else if (e.key === 'ArrowUp') {
                e.preventDefault();
                focusedOptionIdx = Math.max(focusedOptionIdx - 1, 0);
                items.forEach((el, i) => el.classList.toggle('is-focused', i === focusedOptionIdx));
                if (items[focusedOptionIdx]) items[focusedOptionIdx].scrollIntoView({ block: 'nearest' });
            } else if (e.key === 'Enter' && batchPickerDropdown && batchPickerDropdown.style.display === 'block') {
                e.preventDefault();
                const target = items[focusedOptionIdx >= 0 ? focusedOptionIdx : 0];
                if (target) {
                    selectBatch(parseInt(target.dataset.realIdx, 10));
                }
            } else if (e.key === 'Escape') {
                if (batchPickerDropdown) batchPickerDropdown.style.display = 'none';
            }
        });
    }

    document.addEventListener('click', function (e) {
        if (batchPickerWrap && !batchPickerWrap.contains(e.target) && batchPickerDropdown) {
            batchPickerDropdown.style.display = 'none';
        }
    });

    window.calculateAllocation = function () {
        const qtyAwal = parseFloat(reworkQtyInput.value) || 0;
        const qtyKw2 = parseFloat(qtyKw2Input.value) || 0;
        const qtyLengket = parseFloat(qtyLengketInput.value) || 0;
        const qtyRemahan = parseFloat(qtyRemahanInput.value) || 0;

        const totalOutput = qtyKw2 + qtyLengket + qtyRemahan;
        const totalAfkir = qtyLengket + qtyRemahan;
        const isFg = !!(currentBatch && currentBatch.is_fg);
        const denomKg = isFg ? (totalOutput > 0 ? totalOutput : 0) : qtyAwal;

        const pctKw2 = denomKg > 0 ? ((qtyKw2 / denomKg) * 100).toFixed(1) : '0.0';
        const pctLengket = denomKg > 0 ? ((qtyLengket / denomKg) * 100).toFixed(1) : '0.0';
        const pctRemahan = denomKg > 0 ? ((qtyRemahan / denomKg) * 100).toFixed(1) : '0.0';

        pctKw2Display.textContent = `${pctKw2}%`;
        pctLengketDisplay.textContent = `${pctLengket}%`;
        pctRemahanDisplay.textContent = `${pctRemahan}%`;
        totalOutputFooter.textContent = `${totalOutput.toFixed(2)} KG`;

        if (topLiveKw2) topLiveKw2.textContent = `${formatDecimal(qtyKw2)} Kg`;
        if (dispQtyKw2) dispQtyKw2.textContent = `${formatDecimal(qtyKw2)} Kg`;

        if (!currentBatch || qtyAwal <= 0) {
            if (dispQtySumber) dispQtySumber.textContent = '0';
            if (dispQtyAfkir) dispQtyAfkir.textContent = `${formatDecimal(totalAfkir)} Kg`;
            if (dispHppPerKg) dispHppPerKg.textContent = 'Rp 0';
            if (topLiveHppKg) topLiveHppKg.textContent = 'Rp 0/Kg';
            if (balanceStatusText) balanceStatusText.textContent = 'Pilih batch sumber dan masukkan hasil timbang (Kg).';
            return;
        }

        const unitTxt = currentBatch.satuan_nm || (isFg ? 'Karton' : 'Kg');
        if (dispQtySumber) dispQtySumber.textContent = `${qtyAwal} ${unitTxt}`;

        if (isFg) {
            const totalNilaiSumber = qtyAwal * Number(currentBatch.harga_satuan || 0);
            const estPerKartonKg = Number(currentBatch.estimasi_kg_per_unit || 0);
            const estBomTotalKg = estPerKartonKg > 0 ? qtyAwal * estPerKartonKg : 0;
            const basisKg = estBomTotalKg > 0 ? Math.max(totalOutput, estBomTotalKg) : totalOutput;
            const estHppPerKg = basisKg > 0 ? totalNilaiSumber / basisKg : 0;
            const nilaiWip = qtyKw2 * estHppPerKg;
            const estRugi = Math.max(0, totalNilaiSumber - Math.min(nilaiWip, totalNilaiSumber));

            if (dispQtyAfkir) dispQtyAfkir.textContent = `${formatDecimal(totalAfkir)} Kg`;
            if (dispHppPerKg) dispHppPerKg.textContent = formatRupiah(estHppPerKg);
            if (topLiveHppKg) topLiveHppKg.textContent = `${formatRupiah(estHppPerKg)}/Kg`;
            if (dispReworkLossSub) {
                dispReworkLossSub.textContent = estRugi > 0
                    ? `Selisih afkir & kemasan (${formatRupiah(estRugi)}) ke beban rework`
                    : 'Seluruh nilai stok terselamatkan ke curah RWK';
            }

            if (balanceStatusText) {
                balanceStatusText.innerHTML = totalOutput <= 0
                    ? `Membongkar <strong>${qtyAwal} ${escapeHtml(unitTxt)}</strong> (${formatRupiah(totalNilaiSumber)}). Timbang hasil sortir (Kg).`
                    : `Konversi <strong>${qtyAwal} ${escapeHtml(unitTxt)} &rarr; ${totalOutput.toFixed(2)} Kg</strong> &bull; HPP Curah: <strong>${formatRupiah(estHppPerKg)}/Kg</strong>`;
            }
            return;
        }

        const selisih = Math.max(0, qtyAwal - qtyKw2);
        const hargaKg = Number(currentBatch.harga_satuan || 0);
        const estRugiWip = selisih * hargaKg;
        if (dispQtyAfkir) dispQtyAfkir.textContent = `${formatDecimal(selisih)} Kg`;
        if (dispHppPerKg) dispHppPerKg.textContent = formatRupiah(hargaKg);
        if (topLiveHppKg) topLiveHppKg.textContent = `${formatRupiah(hargaKg)}/Kg`;
        if (dispReworkLossSub) {
            dispReworkLossSub.textContent = estRugiWip > 0
                ? `Susut/afkir ${formatDecimal(selisih)} Kg (${formatRupiah(estRugiWip)}) ke beban rework`
                : 'Alokasi WIP seimbang 100%';
        }

        const over = totalOutput - qtyAwal;
        if (balanceStatusText) {
            if (over > 0.001) {
                balanceStatusText.innerHTML = `<span style="color:#dc2626;font-weight:700;">Total hasil sortir (${totalOutput.toFixed(2)} Kg) melebihi WIP disortir (${qtyAwal.toFixed(2)} Kg)!</span>`;
            } else {
                const susut = qtyAwal - totalOutput;
                balanceStatusText.textContent = susut > 0.001
                    ? `Terdapat susut pengerjaan ${susut.toFixed(2)} Kg (${((susut / qtyAwal) * 100).toFixed(1)}%).`
                    : `Alokasi Seimbang 100% (${totalOutput.toFixed(2)} Kg).`;
            }
        }
    };

    window.checkCartonBalance = function () {
        if (!cardPemulihanKarton || cardPemulihanKarton.style.display === 'none') return true;

        const bongkar = parseInt(dusDibongkarInput.value, 10) || 0;
        const puteran = parseInt(dusPuteranInput.value, 10) || 0;
        const rusak = parseInt(dusRusakInput.value, 10) || 0;
        const totalAlokasi = puteran + rusak;

        if (bongkar > 0 && totalAlokasi > bongkar) {
            kartonBalanceNotice.style.display = 'inline-block';
            kartonBalanceNotice.textContent = `Dus Puteran + Rusak (${totalAlokasi}) melebihi Total Dibongkar (${bongkar})!`;
            kartonBalanceNotice.style.color = '#dc2626';
            return false;
        } else if (bongkar > 0 && totalAlokasi < bongkar) {
            kartonBalanceNotice.style.display = 'inline-block';
            kartonBalanceNotice.textContent = `Sisa ${bongkar - totalAlokasi} dus belum dialokasikan (${totalAlokasi}/${bongkar} pcs)`;
            kartonBalanceNotice.style.color = '#d97706';
            return false;
        } else if (bongkar > 0 && totalAlokasi === bongkar) {
            kartonBalanceNotice.style.display = 'inline-block';
            kartonBalanceNotice.textContent = `Alokasi dus seimbang (${totalAlokasi}/${bongkar} pcs)`;
            kartonBalanceNotice.style.color = '#059669';
            return true;
        } else {
            kartonBalanceNotice.style.display = 'none';
            return false;
        }
    };

    if (targetBarangSelect) {
        targetBarangSelect.addEventListener('change', function () {
            clearFieldError(this);
            if (!wipRecHint || !currentBatch) return;
            if (!this.value) {
                wipRecHint.style.display = 'none';
                return;
            }
            if (currentBatch.default_wip_barang_id && String(this.value) === String(currentBatch.default_wip_barang_id)) {
                const reasonTxt = currentBatch.recommendation_reason || 'Rekomendasi asal bahan';
                wipRecHint.textContent = `${reasonTxt} • Masuk Grade KW 2 (tetap bisa diubah)`;
                wipRecHint.style.color = '#047857';
                wipRecHint.style.display = 'block';
            } else {
                wipRecHint.textContent = 'Pilihan dialihkan manual oleh operator • Masuk Grade KW 2';
                wipRecHint.style.color = '#475569';
                wipRecHint.style.display = 'block';
            }
        });
    }

    if (dusDibongkarInput) dusDibongkarInput.addEventListener('input', () => { clearFieldError(dusDibongkarInput); clearFieldError(dusPuteranInput); clearFieldError(dusRusakInput); checkCartonBalance(); });
    if (dusPuteranInput) dusPuteranInput.addEventListener('input', () => { clearFieldError(dusPuteranInput); clearFieldError(dusRusakInput); checkCartonBalance(); });
    if (dusRusakInput) dusRusakInput.addEventListener('input', () => { clearFieldError(dusPuteranInput); clearFieldError(dusRusakInput); checkCartonBalance(); });

    window.applyQuickAlasanRework = function (btn) {
        if (!alasanQcInput || !btn) return;
        const text = (btn.textContent || '').trim();
        if (!text) return;

        const current = alasanQcInput.value.trim();
        if (!current) {
            alasanQcInput.value = text;
        } else if (!current.toLowerCase().includes(text.toLowerCase())) {
            alasanQcInput.value = `${current}; ${text}`;
        }
        clearFieldError(alasanQcInput);
        alasanQcInput.focus();
        alasanQcInput.dispatchEvent(new Event('input', { bubbles: true }));
    };

    if (formRework) {
        formRework.addEventListener('submit', function (e) {
            [
                produksiTglInput,
                gudangSelect,
                batchSearchInput,
                reworkQtyInput,
                targetBarangSelect,
                qtyKw2Input,
                dusDibongkarInput,
                dusPuteranInput,
                dusRusakInput,
                alasanQcInput,
            ].forEach(clearFieldError);

            const errors = [];
            const firstErrorRef = { el: null };

            if (!produksiTglInput?.value) {
                addFieldError(errors, firstErrorRef, produksiTglInput, 'Tanggal sortir wajib diisi.');
            }
            if (!gudangSelect?.value) {
                addFieldError(errors, firstErrorRef, gudangSelect, 'Lokasi gudang wajib dipilih.');
            }
            if (!reworkBarangId?.value || !reworkBatchNo?.value) {
                addFieldError(errors, firstErrorRef, batchSearchInput, 'Batch / barang sumber wajib dipilih.');
            }

            const qtyAwal = parseFloat(reworkQtyInput?.value || 0);
            const qtyKw2 = parseFloat(qtyKw2Input?.value || 0);
            const qtyLengket = parseFloat(qtyLengketInput?.value || 0);
            const qtyRemahan = parseFloat(qtyRemahanInput?.value || 0);
            const totalOutput = qtyKw2 + qtyLengket + qtyRemahan;

            if (qtyAwal <= 0) {
                addFieldError(errors, firstErrorRef, reworkQtyInput, 'Qty dibongkar wajib diisi lebih dari 0.');
            } else if (currentBatch && qtyAwal > Number(currentBatch.sisa_qty) + 0.0001) {
                addFieldError(
                    errors,
                    firstErrorRef,
                    reworkQtyInput,
                    `Qty (${qtyAwal}) melebihi sisa stok (${currentBatch.sisa_qty} ${currentBatch.satuan_nm}).`
                );
            }

            if (!targetBarangSelect?.value) {
                addFieldError(errors, firstErrorRef, targetBarangSelect, 'Item curah / WIP tujuan wajib dipilih.');
            }

            if (qtyKw2 <= 0) {
                addFieldError(errors, firstErrorRef, qtyKw2Input, 'Berat curah layak kemas ulang (Kg) wajib lebih dari 0.');
            }

            if (currentBatch && !currentBatch.is_fg && totalOutput > qtyAwal + 0.001) {
                addFieldError(
                    errors,
                    firstErrorRef,
                    qtyKw2Input,
                    `Total hasil timbang (${totalOutput.toFixed(2)} Kg) melebihi kuantitas WIP disortir (${qtyAwal.toFixed(2)} Kg).`
                );
            }

            if (currentBatch && currentBatch.is_fg) {
                const bongkar = parseInt(dusDibongkarInput?.value || 0, 10) || 0;
                const puteran = parseInt(dusPuteranInput?.value || 0, 10) || 0;
                const rusak = parseInt(dusRusakInput?.value || 0, 10) || 0;
                const totalAlokasi = puteran + rusak;
                checkCartonBalance();

                if (bongkar <= 0) {
                    addFieldError(
                        errors,
                        firstErrorRef,
                        dusDibongkarInput,
                        'Total Dus Dibongkar wajib diisi lebih dari 0 untuk barang jadi (FG).'
                    );
                } else if (totalAlokasi !== bongkar) {
                    const msg = totalAlokasi > bongkar
                        ? `Jumlah Dus Puteran + Dus Rusak (${totalAlokasi} pcs) melebihi Total Dus Dibongkar (${bongkar} pcs).`
                        : `Alokasi Pemulihan Karton wajib diisi lengkap (${totalAlokasi}/${bongkar} pcs): Dus Layak Puteran + Dus Rusak harus sama dengan Total Dus Dibongkar.`;
                    addFieldError(errors, firstErrorRef, dusPuteranInput, msg);
                }
            }

            if (!(alasanQcInput?.value || '').trim()) {
                addFieldError(errors, firstErrorRef, alasanQcInput, 'Alasan penyortiran & QC wajib diisi.');
            }

            if (errors.length > 0) {
                e.preventDefault();
                if (typeof window.showErpToast === 'function') {
                    window.showErpToast({
                        type: 'error',
                        title: 'Terdapat ' + errors.length + ' data yang belum lengkap:',
                        items: errors,
                        duration: 7000
                    });
                }
                if (firstErrorRef.el) {
                    firstErrorRef.el.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    try { firstErrorRef.el.focus(); } catch (err) {}
                }
                return false;
            }

            btnSubmit.disabled = true;
            btnSubmit.innerHTML = `
                <svg class="animate-spin" width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <circle cx="12" cy="12" r="10" stroke-width="4" style="opacity: 0.25;"></circle>
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="4" d="M4 12a8 8 0 018-8v8H4z" style="opacity: 0.75;"></path>
                </svg>
                <span>Menyimpan Dokumen...</span>
            `;
        });
    }

    // Bersihkan angka 0 otomatis saat fokus & cegah leading zero (misal "02" -> "2")
    const zeroAutoClearInputs = [qtyLengketInput, qtyRemahanInput, dusDibongkarInput, dusPuteranInput, dusRusakInput];
    zeroAutoClearInputs.forEach((inp) => {
        if (!inp) return;
        inp.addEventListener('focus', function () {
            if (this.value === '0' || this.value === '0.00' || this.value === '0,00') {
                this.value = '';
            } else if (this.value) {
                this.select();
            }
        });
        inp.addEventListener('input', function () {
            if (/^0+\d/.test(this.value)) {
                this.value = this.value.replace(/^0+(?=\d)/, '');
            }
        });
        inp.addEventListener('blur', function () {
            if (this.value.trim() === '') {
                this.value = '0';
                if (inp === qtyLengketInput || inp === qtyRemahanInput) {
                    calculateAllocation();
                } else {
                    checkCartonBalance();
                }
            }
        });
    });

    if (gudangSelect && gudangSelect.value) {
        loadBatchesForWarehouse();
    }
});
