/**
 * ERP PT MIRASA - RETUR PEMBELIAN (OUTBOUND) WORKSTATION ENGINE
 * Standar Antarmuka Terpadu: Harmonized with PO Pembelian
 */

(function () {
    'use strict';

    const DRAFT_STORAGE_KEY = 'erp_retur_pembelian_draft';

    let MASTER_BARANG = [];
    let SUPPLIERS_DATA = [];
    let availableBatches = [];
    let rowCounter = 0;
    let currentCategoryFilter = 'ALL';
    let currentPpnPersen = 0;
    let currentPphPersen = 0;
    let currentPphJenis = '';
    let currentPoData = null;
    let currentLoadedGrnNo = '';
    let currentLoadedGrnTerimaTglIso = '';
    let currentLoadedGrnBatasReturIso = '';
    let currentBillingStatus = null;
    let isConfirmedSubmit = false;
    let isRestoringDraft = false;
    let draftSaveTimer = null;

    function isEditMode() {
        return Boolean(window.returConfig && window.returConfig.isEdit && window.returConfig.editReturId);
    }

    function getExcludeReturId() {
        return isEditMode() ? window.returConfig.editReturId : null;
    }
    let supplierModalCategory = 'ALL';
    let selectedSupplierBatchKeys = new Set();

    // Supplier picker state
    let activeModalSupplierTab = 'ALL';
    let modalCurrentPage = 1;
    const modalPerPage = 10;
    let highlightedSupIndex = -1;

    // Combobox state
    let activeComboboxRow = null;
    let activeComboboxRowId = null;
    let activeComboboxInput = null;
    let comboboxItems = [];
    let highlightedBarangIndex = -1;

    function escapeHtml(str) {
        if (str === null || str === undefined) return '';
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function formatRupiah(nominal) {
        return 'Rp ' + Math.round(parseFloat(nominal || 0)).toLocaleString('id-ID');
    }

    function parseIsoDateUtcMs(isoStr) {
        if (!isoStr || typeof isoStr !== 'string') return null;
        const clean = isoStr.trim().slice(0, 10);
        const match = clean.match(/^(\d{4})-(\d{2})-(\d{2})$/);
        if (match) {
            return Date.UTC(parseInt(match[1], 10), parseInt(match[2], 10) - 1, parseInt(match[3], 10));
        }
        const idMatch = isoStr.trim().match(/^(\d{2})\/(\d{2})\/(\d{4})$/);
        if (idMatch) {
            return Date.UTC(parseInt(idMatch[3], 10), parseInt(idMatch[2], 10) - 1, parseInt(idMatch[1], 10));
        }
        return null;
    }

    function formatUtcMsToId(ms) {
        if (ms === null || ms === undefined || isNaN(ms)) return '-';
        const d = new Date(ms);
        const dd = String(d.getUTCDate()).padStart(2, '0');
        const mm = String(d.getUTCMonth() + 1).padStart(2, '0');
        const yyyy = d.getUTCFullYear();
        return `${dd}/${mm}/${yyyy}`;
    }

    function evaluateRowReturnPolicy(tr) {
        if (!tr || tr.dataset.infoRow === '1') {
            return { valid: true };
        }

        const rowId = tr.id.replace('row_', '');
        const policyWrap = document.getElementById(`policy_info_${rowId}`);
        const barangInput = tr.querySelector(`input[type="hidden"][name="items[${rowId}][barang_id]"]`)
            || tr.querySelector(`select[name="items[${rowId}][barang_id]"]`);
        const barangId = barangInput ? parseInt(barangInput.value, 10) : 0;

        if (!barangId) {
            if (policyWrap) policyWrap.innerHTML = '';
            return { valid: true };
        }

        const terimaTglRaw = tr.dataset.batchTerimaTgl || tr.dataset.terimaTgl || currentLoadedGrnTerimaTglIso || '';
        const batasReturRaw = tr.dataset.batchBatasRetur || tr.dataset.batasRetur || currentLoadedGrnBatasReturIso || '';
        const returTglRaw = document.getElementById('retur_tgl')?.value || '';

        const terimaMs = parseIsoDateUtcMs(terimaTglRaw);
        const batasMs = parseIsoDateUtcMs(batasReturRaw);
        const returMs = parseIsoDateUtcMs(returTglRaw);

        if (terimaMs !== null && returMs !== null && returMs < terimaMs) {
            const terimaIdStr = formatUtcMsToId(terimaMs);
            if (policyWrap) {
                policyWrap.innerHTML = `<span class="retur-policy-badge is-expired">Tanggal retur &lt; tanggal terima (${escapeHtml(terimaIdStr)})</span>`;
            }
            return {
                valid: false,
                code: 'DATE_BEFORE_GRN',
                reason: `tanggal retur lebih awal dari tanggal terima (${terimaIdStr})`,
                targetEl: document.getElementById('retur_tgl')
            };
        }

        if (batasMs !== null) {
            const batasIdStr = formatUtcMsToId(batasMs);
            if (returMs !== null) {
                if (returMs > batasMs) {
                    if (policyWrap) {
                        policyWrap.innerHTML = `<span class="retur-policy-badge is-expired">Lewat Jatuh Tempo Retur (Batas: ${escapeHtml(batasIdStr)})</span>`;
                    }
                    return {
                        valid: false,
                        code: 'EXPIRED_RETURN_WINDOW',
                        reason: `sudah melewati jatuh tempo retur s/d ${batasIdStr}`,
                        targetEl: document.getElementById('retur_tgl')
                    };
                }

                const sisaHari = Math.round((batasMs - returMs) / 86400000);
                if (policyWrap) {
                    policyWrap.innerHTML = `<span class="retur-policy-badge is-ok">Jatuh Tempo Retur: s/d ${escapeHtml(batasIdStr)} (Sisa ${sisaHari} hari)</span>`;
                }
                return { valid: true };
            }

            if (policyWrap) {
                policyWrap.innerHTML = `<span class="retur-policy-badge is-ok">Jatuh Tempo Retur: s/d ${escapeHtml(batasIdStr)}</span>`;
            }
            return { valid: true };
        }

        if (policyWrap) {
            policyWrap.innerHTML = '<span class="retur-policy-badge">Tanpa batas jatuh tempo retur</span>';
        }

        return { valid: true };
    }

    function evaluateAllRowReturnPolicies() {
        const tbody = document.getElementById('itemTableBody');
        if (!tbody) return;
        tbody.querySelectorAll('tr').forEach(function (tr) {
            evaluateRowReturnPolicy(tr);
        });
    }

    function formatQtyDisplay(val) {
        const num = parseFloat(val || 0);
        if (isNaN(num)) return '0';
        return Number(num.toFixed(4)).toString();
    }

    function getRowQuotaContext(rowId) {
        const tr = document.getElementById(`row_${rowId}`);
        if (!tr || tr.dataset.infoRow === '1') return null;

        const batchSelect = document.getElementById(`batch_select_${rowId}`);
        const qtyInput = document.getElementById(`qty_${rowId}`);
        const warningEl = document.getElementById(`qty_warning_${rowId}`);
        const barangEl = tr.querySelector(`input[type="hidden"][name="items[${rowId}][barang_id]"]`)
            || tr.querySelector(`select[name="items[${rowId}][barang_id]"]`);
        const podtlEl = tr.querySelector(`input[name="items[${rowId}][podtl_id]"]`);

        const barangId = barangEl ? String(barangEl.value || '') : '';
        const podtlId = podtlEl ? String(podtlEl.value || '') : '';
        const batchNo = batchSelect ? String(batchSelect.value || '') : '';
        const selectedOpt = batchSelect && batchSelect.selectedIndex >= 0
            ? batchSelect.options[batchSelect.selectedIndex]
            : null;
        const gradeCd = String(
            selectedOpt?.getAttribute('data-grade')
            || document.getElementById(`grade_input_${rowId}`)?.value
            || ''
        ).trim().toUpperCase();

        const grnMaxAttr = batchSelect ? batchSelect.getAttribute('data-grn-max') : null;
        const poMaxAttr = batchSelect ? batchSelect.getAttribute('data-po-max') : null;
        const docTypeAttr = batchSelect ? batchSelect.getAttribute('data-doc-type') : '';

        let docMax = null;
        let docType = docTypeAttr || '';
        if (grnMaxAttr !== null && grnMaxAttr !== '' && !isNaN(parseFloat(grnMaxAttr))) {
            docMax = parseFloat(grnMaxAttr);
            if (!docType) docType = 'GRN';
        } else if (poMaxAttr !== null && poMaxAttr !== '' && !isNaN(parseFloat(poMaxAttr))) {
            docMax = parseFloat(poMaxAttr);
            if (!docType) docType = 'PO';
        }

        const docMasukAttr = batchSelect ? batchSelect.getAttribute('data-doc-masuk') : null;
        const docMasuk = (docMasukAttr !== null && docMasukAttr !== '' && !isNaN(parseFloat(docMasukAttr)))
            ? parseFloat(docMasukAttr)
            : docMax;

        const stokSisa = selectedOpt && selectedOpt.value
            ? parseFloat(selectedOpt.getAttribute('data-sisa') || 0)
            : null;

        const satuan = selectedOpt?.getAttribute('data-satuan')
            || batchSelect?.getAttribute('data-satuan')
            || document.getElementById(`satuan_label_${rowId}`)?.textContent?.trim()
            || '';

        const qty = parseFloat(qtyInput?.value || 0) || 0;

        return {
            rowId,
            tr,
            batchSelect,
            qtyInput,
            warningEl,
            barangId,
            podtlId,
            batchNo,
            gradeCd,
            docType,
            docMax,
            docMasuk,
            stokSisa,
            satuan,
            qty
        };
    }

    function evaluateAllRowQtyWarnings() {
        const tbody = document.getElementById('itemTableBody');
        if (!tbody) return;

        const contexts = [];
        const sumByPodtl = {};
        const countByPodtl = {};
        const sumByGrnBarang = {};
        const countByGrnBarang = {};
        const sumByBatch = {};
        const countByBatch = {};

        tbody.querySelectorAll('tr').forEach((tr) => {
            if (tr.dataset.infoRow === '1') return;
            const rowId = tr.id.replace('row_', '');
            const ctx = getRowQuotaContext(rowId);
            if (!ctx) return;
            contexts.push(ctx);

            if (ctx.podtlId) {
                sumByPodtl[ctx.podtlId] = (sumByPodtl[ctx.podtlId] || 0) + ctx.qty;
                if (ctx.qty > 0) countByPodtl[ctx.podtlId] = (countByPodtl[ctx.podtlId] || 0) + 1;
            }
            if (ctx.docType === 'GRN' && ctx.barangId) {
                sumByGrnBarang[ctx.barangId] = (sumByGrnBarang[ctx.barangId] || 0) + ctx.qty;
                if (ctx.qty > 0) countByGrnBarang[ctx.barangId] = (countByGrnBarang[ctx.barangId] || 0) + 1;
            }
            if (ctx.barangId && ctx.batchNo) {
                const batchKey = `${ctx.barangId}|${ctx.batchNo}|${ctx.gradeCd}`;
                sumByBatch[batchKey] = (sumByBatch[batchKey] || 0) + ctx.qty;
                if (ctx.qty > 0) countByBatch[batchKey] = (countByBatch[batchKey] || 0) + 1;
            }
        });

        contexts.forEach((ctx) => {
            const { qtyInput, warningEl, qty, docMax, docType, stokSisa, satuan, podtlId, barangId, batchNo, gradeCd } = ctx;
            if (!qtyInput) return;

            if (qty <= 0) {
                qtyInput.classList.remove('is-invalid');
                if (warningEl) {
                    warningEl.textContent = '';
                    warningEl.classList.remove('is-visible');
                }
                return;
            }

            let warningMsg = '';
            const satuanSuffix = satuan ? ` ${satuan}` : '';

            if (docMax !== null && !isNaN(docMax)) {
                let docTotal = qty;
                let hasMultiDoc = false;
                if (podtlId) {
                    docTotal = sumByPodtl[podtlId] || qty;
                    hasMultiDoc = (countByPodtl[podtlId] || 0) > 1;
                } else if (docType === 'GRN' && barangId) {
                    docTotal = sumByGrnBarang[barangId] || qty;
                    hasMultiDoc = (countByGrnBarang[barangId] || 0) > 1;
                }

                const docLabel = docType || 'GRN/PO';
                if (qty > docMax + 0.0001) {
                    warningMsg = `Melebihi sisa kuota ${docLabel} (Maks: ${formatQtyDisplay(docMax)}${satuanSuffix})`;
                } else if (hasMultiDoc && docTotal > docMax + 0.0001) {
                    warningMsg = `Akumulasi baris (${formatQtyDisplay(docTotal)}) melebihi sisa kuota ${docLabel} (Maks: ${formatQtyDisplay(docMax)}${satuanSuffix})`;
                }
            }

            if (!warningMsg && stokSisa !== null && !isNaN(stokSisa)) {
                const batchKey = (barangId && batchNo) ? `${barangId}|${batchNo}|${gradeCd}` : '';
                const batchTotal = batchKey ? (sumByBatch[batchKey] || qty) : qty;
                const hasMultiBatch = batchKey ? ((countByBatch[batchKey] || 0) > 1) : false;

                if (qty > stokSisa + 0.0001) {
                    warningMsg = `Melebihi stok fisik batch di gudang (Tersedia: ${formatQtyDisplay(stokSisa)}${satuanSuffix})`;
                } else if (hasMultiBatch && batchTotal > stokSisa + 0.0001) {
                    warningMsg = `Akumulasi batch (${formatQtyDisplay(batchTotal)}) melebihi stok fisik di gudang (Tersedia: ${formatQtyDisplay(stokSisa)}${satuanSuffix})`;
                }
            }

            if (warningMsg) {
                qtyInput.classList.add('is-invalid');
                if (warningEl) {
                    warningEl.textContent = warningMsg;
                    warningEl.classList.add('is-visible');
                }
            } else {
                qtyInput.classList.remove('is-invalid');
                if (warningEl) {
                    warningEl.textContent = '';
                    warningEl.classList.remove('is-visible');
                }
            }
        });
    }

    function syncTaxInputs(ppnPersen, pphPersen, pphJenis) {
        currentPpnPersen = parseFloat(ppnPersen || 0) || 0;
        currentPphPersen = parseFloat(pphPersen || 0) || 0;
        currentPphJenis = pphJenis ? String(pphJenis).trim() : '';

        const ppnInput = document.getElementById('ppnPersenInput');
        if (ppnInput) ppnInput.value = currentPpnPersen;

        const pphInput = document.getElementById('pphPersenInput');
        if (pphInput) pphInput.value = currentPphPersen;

        const pphJenisInput = document.getElementById('pphJenisInput');
        if (pphJenisInput) pphJenisInput.value = currentPphJenis;
    }

    function formatPphLabel(pphJenis, pphPersen) {
        const pctText = Number(pphPersen || 0).toLocaleString('id-ID', {
            minimumFractionDigits: 0,
            maximumFractionDigits: 2
        }) + '%';
        const code = String(pphJenis || '').trim().toUpperCase();
        if (code.includes('PPH-22') || code.includes('PPH22')) {
            return `PPh 22 (${pctText})`;
        }
        if (code.includes('PPH-23') || code.includes('PPH23')) {
            return `PPh 23 (${pctText})`;
        }
        if (code.includes('PPH-21') || code.includes('PPH21')) {
            return `PPh 21 (${pctText})`;
        }
        if (code.includes('PPH-4') || code.includes('PPH4')) {
            return `PPh 4(2) (${pctText})`;
        }
        if (code) {
            return `${code} (${pctText})`;
        }
        return `PPh (${pctText})`;
    }

    function notifyToast(type, title, message) {
        if (typeof window.showErpToast === 'function') {
            window.showErpToast({
                type: type,
                title: title,
                message: message,
                duration: 5000
            });
        }
    }

    function clearInvalidStates() {
        document.querySelectorAll('#returForm .is-invalid').forEach(function (el) {
            el.classList.remove('is-invalid');
        });
    }

    function markInvalid(el) {
        if (!el) return;
        el.classList.add('is-invalid');
        if (el.dataset.invalidBound === '1') return;
        el.dataset.invalidBound = '1';
        const clearHandler = function () {
            el.classList.remove('is-invalid');
            delete el.dataset.invalidBound;
            el.removeEventListener('input', clearHandler);
            el.removeEventListener('change', clearHandler);
        };
        el.addEventListener('input', clearHandler);
        el.addEventListener('change', clearHandler);
    }

    function setDraftUiVisibility(opts) {
        const badge = document.getElementById('returDraftBadge');
        const banner = document.getElementById('returDraftRestoreBanner');
        if (badge && typeof opts.badge === 'boolean') {
            badge.style.display = opts.badge ? 'inline-flex' : 'none';
        }
        if (banner && typeof opts.banner === 'boolean') {
            banner.style.display = opts.banner ? 'flex' : 'none';
        }
    }

    function clearReturDraftStorage() {
        if (isEditMode()) return;
        if (draftSaveTimer) {
            clearTimeout(draftSaveTimer);
            draftSaveTimer = null;
        }
        try {
            localStorage.removeItem(DRAFT_STORAGE_KEY);
        } catch (e) {}
        setDraftUiVisibility({ badge: false, banner: false });
    }

    function readReturDraftFromStorage() {
        if (isEditMode()) return null;
        try {
            const raw = localStorage.getItem(DRAFT_STORAGE_KEY);
            if (!raw) return null;
            const parsed = JSON.parse(raw);
            return parsed && typeof parsed === 'object' ? parsed : null;
        } catch (e) {
            return null;
        }
    }

    function collectReturDraftState() {
        const sourceType = getSelectedSourceType();
        const tindakanCd = document.querySelector('input[name="tindakan_cd"]:checked')?.value || 'REPLACE';
        const supplierId = document.getElementById('supplier_id')?.value || '';
        const poId = document.getElementById('poSelect')?.value || '';
        const terimaId = document.getElementById('terimaSelect')?.value || '';
        const nonPoTerimaId = document.getElementById('nonPoGrnSelect')?.value || '';
        const gudangId = document.getElementById('gudang_id')?.value || '';
        const returTgl = document.getElementById('retur_tgl')?.value || '';
        const sjNo = document.getElementById('suratjalan_supplier_no')?.value || '';
        const catatan = document.getElementById('alasan_txt')?.value || '';
        const toggleEl = document.getElementById('toggleSupplierStockOnly');
        const toggleSupplierStockOnly = toggleEl ? Boolean(toggleEl.checked) : true;

        const items = [];
        document.querySelectorAll('#itemTableBody tr').forEach(function (tr) {
            if (tr.dataset.infoRow === '1') return;
            const rowId = tr.id.replace('row_', '');
            const barangEl = tr.querySelector('.item-barang-id') || tr.querySelector(`select[name="items[${rowId}][barang_id]"]`);
            const podtlEl = tr.querySelector(`input[name="items[${rowId}][podtl_id]"]`);
            const batchEl = document.getElementById(`batch_select_${rowId}`);
            const gradeEl = document.getElementById(`grade_input_${rowId}`);
            const qtyEl = document.getElementById(`qty_${rowId}`);
            const hargaEl = document.getElementById(`harga_${rowId}`);
            const ppnEl = document.getElementById(`ppn_persen_${rowId}`);
            const pphEl = document.getElementById(`pph_persen_${rowId}`);
            const pphJenisEl = document.getElementById(`pph_jenis_${rowId}`);

            items.push({
                barang_id: barangEl ? barangEl.value : '',
                podtl_id: podtlEl ? podtlEl.value : '',
                batch_no: batchEl ? batchEl.value : '',
                grade_cd: gradeEl ? gradeEl.value : '',
                retur_qty: qtyEl ? qtyEl.value : '',
                harga_satuan: hargaEl ? hargaEl.value : '',
                ppn_persen: ppnEl ? ppnEl.value : '',
                pph_persen: pphEl ? pphEl.value : '',
                pph_jenis: pphJenisEl ? pphJenisEl.value : ''
            });
        });

        return {
            source_type: sourceType,
            tindakan_cd: tindakanCd,
            supplier_id: supplierId,
            po_id: poId,
            terima_id: terimaId,
            non_po_terima_id: nonPoTerimaId,
            gudang_id: gudangId,
            retur_tgl: returTgl,
            suratjalan_supplier_no: sjNo,
            catatan: catatan,
            ppn_persen: currentPpnPersen,
            pph_persen: currentPphPersen,
            pph_jenis: currentPphJenis,
            toggle_supplier_stock_only: toggleSupplierStockOnly,
            items: items,
            updated_at: Date.now()
        };
    }

    function hasMeaningfulDraftData(draft) {
        if (!draft || typeof draft !== 'object') return false;
        if (draft.supplier_id || draft.po_id || draft.terima_id || draft.non_po_terima_id) return true;
        if (draft.suratjalan_supplier_no && String(draft.suratjalan_supplier_no).trim() !== '') return true;
        if (draft.catatan && String(draft.catatan).trim() !== '') return true;
        if (draft.source_type && draft.source_type !== 'PO') return true;
        if (draft.tindakan_cd && draft.tindakan_cd !== 'REPLACE') return true;
        if (Array.isArray(draft.items)) {
            return draft.items.some(function (it) {
                return Boolean(
                    it.barang_id
                    || it.batch_no
                    || it.retur_qty
                );
            });
        }
        return false;
    }

    function saveReturDraftNow() {
        if (isEditMode() || isRestoringDraft || isConfirmedSubmit) return;
        const draft = collectReturDraftState();
        if (!hasMeaningfulDraftData(draft)) {
            clearReturDraftStorage();
            return;
        }
        try {
            localStorage.setItem(DRAFT_STORAGE_KEY, JSON.stringify(draft));
            setDraftUiVisibility({ badge: true });
        } catch (e) {}
    }

    function scheduleDraftSave() {
        if (isEditMode() || isRestoringDraft || isConfirmedSubmit) return;
        if (draftSaveTimer) clearTimeout(draftSaveTimer);
        draftSaveTimer = setTimeout(saveReturDraftNow, 300);
    }

    function findBarangById(id) {
        if (!id) return null;
        return MASTER_BARANG.find(b => String(b.barang_id) === String(id)) || null;
    }

    function renderDynamicReasonChips() {
        const container = document.getElementById('returReasonChips');
        if (!container) return;

        let hasSingkong = false;
        let hasMinyak = false;
        let hasKemasanOrPenolong = false;

        document.querySelectorAll('#itemTableBody tr').forEach(function (tr) {
            if (tr.dataset.infoRow === '1') return;

            const barangIdInput = tr.querySelector('.item-barang-id');
            const barangId = barangIdInput ? barangIdInput.value : '';
            const barang = barangId ? findBarangById(barangId) : null;

            const searchInput = tr.querySelector('.item-barang-search');
            const rowTitleEl = tr.querySelector('td:nth-child(2)');
            const combined = [
                barang?.barang_nm || '',
                barang?.kategori_kelompok || '',
                barang?.kategori || '',
                barang?.jenis_barang?.jenis_barang_nm || '',
                barang?.jenis_barang?.jenis_barang_cd || '',
                searchInput ? searchInput.value : '',
                rowTitleEl ? rowTitleEl.textContent : ''
            ].join(' ').toUpperCase();

            if (combined.includes('SINGKONG')) {
                hasSingkong = true;
            }
            if (combined.includes('MINYAK')) {
                hasMinyak = true;
            }
            if (
                combined.includes('KEMASAN')
                || combined.includes('KARTON')
                || combined.includes('PLASTIK')
                || combined.includes('PENOLONG')
                || combined.includes('BUMBU')
                || barang?.kategori_kelompok === 'KEMASAN'
                || barang?.kategori_kelompok === 'BAHAN_PENOLONG'
            ) {
                hasKemasanOrPenolong = true;
            }
        });

        const chips = [];
        const addChip = function (label) {
            if (!chips.includes(label)) chips.push(label);
        };

        if (hasSingkong) {
            addChip('Hasil Goreng Mbeling / Gambos / Lengket');
            addChip('Singkong Mentah Pahit');
            addChip('Singkong Busuk / Basah');
            addChip('Berserat / Keras');
        }
        if (hasMinyak) {
            addChip('Minyak Tengik / Bau');
            addChip('Minyak Keruh / Berampas');
            addChip('Kadar Asam (FFA) Tinggi');
            addChip('Jerigen / Kemasan Bocor');
        }
        if (hasKemasanOrPenolong) {
            addChip('Kemasan Rusak / Sobek / Bocor');
            addChip('Cetakan / Label Tidak Sesuai');
            addChip('Lembab / Menggumpal');
        }

        addChip('Barang Salah Kirim');
        addChip('Kadaluarsa / Expired');
        addChip('Kualitas / Grade Tidak Sesuai');

        container.innerHTML = '';
        chips.forEach(function (label) {
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'rt-reason-chip';
            btn.textContent = label;
            btn.addEventListener('click', function () {
                const alasanEl = document.getElementById('alasan_txt');
                if (!alasanEl) return;
                alasanEl.value = label;
                alasanEl.classList.remove('is-invalid');
                alasanEl.focus();
                scheduleDraftSave();
            });
            container.appendChild(btn);
        });
    }

    document.addEventListener('DOMContentLoaded', function () {
        if (window.returConfig && window.returConfig.masterBarang) {
            MASTER_BARANG = window.returConfig.masterBarang;
        }
        if (window.returConfig && window.returConfig.suppliers) {
            SUPPLIERS_DATA = window.returConfig.suppliers;
        }

        const ppnInput = document.getElementById('ppnPersenInput');
        const pphInput = document.getElementById('pphPersenInput');
        const pphJenisInput = document.getElementById('pphJenisInput');
        syncTaxInputs(
            ppnInput && ppnInput.value ? ppnInput.value : 0,
            pphInput && pphInput.value ? pphInput.value : 0,
            pphJenisInput && pphJenisInput.value ? pphJenisInput.value : ''
        );

        initSupplierSearchEvents();

        const hasOldServerInput = Boolean(window.returConfig && window.returConfig.hasOldServerInput);
        const savedDraft = (!isEditMode() && !hasOldServerInput) ? readReturDraftFromStorage() : null;

        if (isEditMode() && window.returConfig && window.returConfig.editData && !hasOldServerInput) {
            initEditMode(window.returConfig.editData);
        } else if (savedDraft && hasMeaningfulDraftData(savedDraft)) {
            restoreReturDraft(savedDraft);
        } else {
            if (window.returConfig && window.returConfig.activeSupplierId) {
                selectSupplier(window.returConfig.activeSupplierId, { preservePo: true });
            }

            onGudangChanged(function () {
                const poSelect = document.getElementById('poSelect');
                if (poSelect && poSelect.value) {
                    onPoSelected();
                } else if (document.getElementById('itemTableBody').children.length === 0) {
                    addRow();
                }
            });

            onSourceTypeChanged();
            onTindakanChanged();
        }

        renderDynamicReasonChips();

        const modalConfirm = document.getElementById('modalConfirmRetur');
        if (modalConfirm) {
            modalConfirm.addEventListener('click', function (e) {
                if (e.target === modalConfirm) {
                    window.closeConfirmReturModal();
                }
            });
        }

        const lampiranInput = document.getElementById('lampiranInput');
        const lampiranPreviewInfo = document.getElementById('lampiranPreviewInfo');
        const lampiranFileName = document.getElementById('lampiranFileName');
        const btnClearLampiranInput = document.getElementById('btnClearLampiranInput');

        if (lampiranInput && lampiranPreviewInfo && lampiranFileName) {
            lampiranInput.addEventListener('change', function () {
                const file = lampiranInput.files && lampiranInput.files[0];
                if (file) {
                    const sizeKb = Math.max(1, Math.round(file.size / 1024));
                    lampiranFileName.textContent = `${file.name} (${sizeKb} KB)`;
                    lampiranPreviewInfo.style.display = 'flex';
                } else {
                    lampiranFileName.textContent = '';
                    lampiranPreviewInfo.style.display = 'none';
                }
            });
        }
        if (btnClearLampiranInput && lampiranInput) {
            btnClearLampiranInput.addEventListener('click', function () {
                lampiranInput.value = '';
                if (lampiranFileName) lampiranFileName.textContent = '';
                if (lampiranPreviewInfo) lampiranPreviewInfo.style.display = 'none';
            });
        }

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') {
                window.closeConfirmReturModal();
                window.closeSupplierStockModal();
                closeBarangCombobox();
                const supDropdown = document.getElementById('supplier_dropdown_list');
                if (supDropdown) supDropdown.style.display = 'none';
            }
        });

        const modalSupStock = document.getElementById('modalSupplierStockRetur');
        if (modalSupStock) {
            modalSupStock.addEventListener('click', function (e) {
                if (e.target === modalSupStock) {
                    window.closeSupplierStockModal();
                }
            });
        }

        window.addEventListener('scroll', repositionBarangCombobox, true);
        window.addEventListener('resize', repositionBarangCombobox);
        document.addEventListener('click', function (e) {
            if (!e.target.closest('.barang-combobox') && !e.target.closest('#barangComboboxDropdown')) {
                closeBarangCombobox();
            }
        });

        const terimaSelectEl = document.getElementById('terimaSelect');
        if (terimaSelectEl) {
            terimaSelectEl.addEventListener('change', function () {
                if (typeof window.onPoGrnSelected === 'function') {
                    window.onPoGrnSelected();
                }
            });
        }

        const returTglEl = document.getElementById('retur_tgl');
        if (returTglEl) {
            returTglEl.addEventListener('change', evaluateAllRowReturnPolicies);
            returTglEl.addEventListener('input', evaluateAllRowReturnPolicies);
        }

        const creditNoteLabel = document.getElementById('pillTindakanCredit')
            || document.getElementById('tindakanCreditNoteLabel');
        if (creditNoteLabel) {
            creditNoteLabel.addEventListener('click', function (e) {
                const creditRadio = document.querySelector('input[name="tindakan_cd"][value="CREDIT_NOTE"]');
                if (creditNoteLabel.classList.contains('is-disabled') || (creditRadio && creditRadio.disabled)) {
                    e.preventDefault();
                    if (typeof window.showErpToast === 'function') {
                        window.showErpToast({
                            type: 'warning',
                            title: 'Potong Tagihan Dinonaktifkan',
                            message: (currentBillingStatus && currentBillingStatus.label)
                                ? currentBillingStatus.label
                                : 'Faktur sudah berstatus POSTED/LUNAS. Gunakan Kirim Ulang atau Refund Tunai.',
                            duration: 5500
                        });
                    }
                }
            });
        }

        const form = document.getElementById('returForm');
        if (form) {
            form.addEventListener('input', function () {
                scheduleDraftSave();
            });
            form.addEventListener('change', function () {
                scheduleDraftSave();
            });
            form.addEventListener('submit', function (e) {
                if (isConfirmedSubmit) {
                    clearReturDraftStorage();
                    return true;
                }

                e.preventDefault();
                clearInvalidStates();

                if (!validateReturForm()) {
                    return false;
                }

                openConfirmReturModal();
                return false;
            });
        }
    });

    function validateReturForm() {
        clearInvalidStates();

        const supplierInput = document.getElementById('supplier_id');
        const supSearchInput = document.getElementById('supplier_search_input');
        const supSearchWrapper = document.getElementById('supplier_search_wrapper');
        const sourceType = document.querySelector('input[name="source_type"]:checked')?.value || 'PO';
        const poSelect = document.getElementById('poSelect');
        const gudangInput = document.getElementById('gudang_id');
        const returTgl = document.getElementById('retur_tgl');
        const tbody = document.getElementById('itemTableBody');

        const errors = [];
        let firstInvalidEl = null;

        if (!supplierInput || !supplierInput.value) {
            const target = supSearchInput || supSearchWrapper;
            markInvalid(target);
            if (!firstInvalidEl) firstInvalidEl = target;
            errors.push('Mitra Supplier wajib dipilih.');
        }

        if (sourceType === 'PO' && poSelect && !poSelect.value) {
            markInvalid(poSelect);
            if (!firstInvalidEl) firstInvalidEl = poSelect;
            errors.push('Dokumen Purchase Order (PO) wajib dipilih.');
        }

        if (!gudangInput || !gudangInput.value) {
            markInvalid(gudangInput);
            if (!firstInvalidEl) firstInvalidEl = gudangInput;
            errors.push('Gudang / Cabang Asal wajib dipilih.');
        }

        if (!returTgl || !returTgl.value) {
            markInvalid(returTgl);
            if (!firstInvalidEl) firstInvalidEl = returTgl;
            errors.push('Tanggal retur wajib diisi.');
        }

        const itemRows = tbody
            ? Array.from(tbody.querySelectorAll('tr')).filter(function (tr) {
                return tr.dataset.infoRow !== '1';
            })
            : [];

        if (itemRows.length === 0) {
            errors.push('Minimal satu baris item yang akan diretur harus ditambahkan.');
        } else {
            const podtlAgg = {};
            const grnBarangAgg = {};
            const batchAgg = {};

            itemRows.forEach(function (tr, idx) {
                const rowNum = idx + 1;
                const rowId = tr.id.replace('row_', '');
                const barangEl = tr.querySelector(`input[type="hidden"][name="items[${rowId}][barang_id]"]`)
                    || tr.querySelector(`select[name="items[${rowId}][barang_id]"]`);
                const batchEl = document.getElementById(`batch_select_${rowId}`);
                const qtyEl = document.getElementById(`qty_${rowId}`);

                const barangVal = barangEl ? barangEl.value : '';
                const batchVal = batchEl ? batchEl.value : '';
                const qtyVal = qtyEl ? parseFloat(qtyEl.value || 0) : 0;
                const maxVal = qtyEl && qtyEl.max ? parseFloat(qtyEl.max) : null;

                const ctx = getRowQuotaContext(rowId);
                const policyResult = evaluateRowReturnPolicy(tr);
                if (!policyResult.valid) {
                    const invalidTarget = policyResult.targetEl || tr.querySelector('.item-barang-search') || batchEl;
                    markInvalid(invalidTarget);
                    if (!firstInvalidEl) firstInvalidEl = invalidTarget;
                    errors.push(`Baris ${rowNum}: ${policyResult.reason}.`);
                }

                if (!barangVal) {
                    const searchDisplay = tr.querySelector('.item-barang-search') || tr.querySelector('.barang-select');
                    markInvalid(searchDisplay);
                    if (!firstInvalidEl) firstInvalidEl = searchDisplay;
                    errors.push(`Baris ${rowNum}: Barang / komoditas wajib dipilih.`);
                }

                if (!batchVal) {
                    markInvalid(batchEl);
                    if (!firstInvalidEl) firstInvalidEl = batchEl;
                    errors.push(`Baris ${rowNum}: Nomor batch wajib dipilih.`);
                }

                if (!qtyVal || qtyVal <= 0) {
                    markInvalid(qtyEl);
                    if (!firstInvalidEl) firstInvalidEl = qtyEl;
                    errors.push(`Baris ${rowNum}: Qty retur harus lebih besar dari 0.`);
                } else if (maxVal !== null && !isNaN(maxVal) && qtyVal > maxVal + 0.0001) {
                    markInvalid(qtyEl);
                    if (!firstInvalidEl) firstInvalidEl = qtyEl;
                    errors.push(`Baris ${rowNum}: Qty retur (${formatQtyDisplay(qtyVal)}) melebihi batas maksimal (${formatQtyDisplay(maxVal)}).`);
                }

                if (qtyVal > 0 && ctx) {
                    if (ctx.podtlId && ctx.docMax !== null && !isNaN(ctx.docMax)) {
                        if (!podtlAgg[ctx.podtlId]) {
                            podtlAgg[ctx.podtlId] = { total: 0, max: ctx.docMax, label: ctx.docType || 'PO', els: [] };
                        }
                        podtlAgg[ctx.podtlId].total += qtyVal;
                        podtlAgg[ctx.podtlId].els.push(qtyEl);
                    } else if (ctx.docType === 'GRN' && ctx.barangId && ctx.docMax !== null && !isNaN(ctx.docMax)) {
                        if (!grnBarangAgg[ctx.barangId]) {
                            grnBarangAgg[ctx.barangId] = { total: 0, max: ctx.docMax, els: [] };
                        }
                        grnBarangAgg[ctx.barangId].total += qtyVal;
                        grnBarangAgg[ctx.barangId].els.push(qtyEl);
                    }

                    if (ctx.barangId && ctx.batchNo && ctx.stokSisa !== null && !isNaN(ctx.stokSisa)) {
                        const bKey = `${ctx.barangId}|${ctx.batchNo}|${ctx.gradeCd}`;
                        if (!batchAgg[bKey]) {
                            batchAgg[bKey] = { total: 0, max: ctx.stokSisa, batchNo: ctx.batchNo, els: [] };
                        }
                        batchAgg[bKey].total += qtyVal;
                        batchAgg[bKey].els.push(qtyEl);
                    }
                }
            });

            const alasanTxtEl = document.getElementById('alasan_txt');
            if (!alasanTxtEl || !alasanTxtEl.value.trim()) {
                markInvalid(alasanTxtEl);
                if (!firstInvalidEl) firstInvalidEl = alasanTxtEl;
                errors.push('Alasan retur / penolakan wajib diisi.');
            }

            Object.values(podtlAgg).forEach((agg) => {
                if (agg.els.length > 1 && agg.total > agg.max + 0.0001) {
                    agg.els.forEach(el => markInvalid(el));
                    if (!firstInvalidEl && agg.els[0]) firstInvalidEl = agg.els[0];
                    errors.push(`Akumulasi qty retur untuk item ${agg.label} yang sama (${formatQtyDisplay(agg.total)}) melebihi sisa kuota (${formatQtyDisplay(agg.max)}).`);
                }
            });

            Object.values(grnBarangAgg).forEach((agg) => {
                if (agg.els.length > 1 && agg.total > agg.max + 0.0001) {
                    agg.els.forEach(el => markInvalid(el));
                    if (!firstInvalidEl && agg.els[0]) firstInvalidEl = agg.els[0];
                    errors.push(`Akumulasi qty retur untuk item GRN yang sama (${formatQtyDisplay(agg.total)}) melebihi sisa kuota GRN (${formatQtyDisplay(agg.max)}).`);
                }
            });

            Object.values(batchAgg).forEach((agg) => {
                if (agg.els.length > 1 && agg.total > agg.max + 0.0001) {
                    agg.els.forEach(el => markInvalid(el));
                    if (!firstInvalidEl && agg.els[0]) firstInvalidEl = agg.els[0];
                    errors.push(`Akumulasi qty retur untuk batch ${agg.batchNo} (${formatQtyDisplay(agg.total)}) melebihi stok fisik di gudang (${formatQtyDisplay(agg.max)}).`);
                }
            });
        }

        if (errors.length > 0) {
            if (firstInvalidEl) {
                if (typeof firstInvalidEl.scrollIntoView === 'function') {
                    firstInvalidEl.scrollIntoView({ behavior: 'smooth', block: 'center' });
                }
                if (typeof firstInvalidEl.focus === 'function') {
                    setTimeout(function () {
                        firstInvalidEl.focus();
                    }, 150);
                }
            }

            if (typeof window.showErpToast === 'function') {
                window.showErpToast({
                    type: 'warning',
                    title: 'Data Belum Lengkap',
                    message: 'Mohon lengkapi atau perbaiki kolom yang ditandai sebelum menerbitkan retur:',
                    items: errors,
                    duration: 6500
                });
            }
            return false;
        }

        return true;
    }

    function openConfirmReturModal() {
        const modal = document.getElementById('modalConfirmRetur');
        if (!modal) {
            window.confirmAndSubmitRetur();
            return;
        }

        const supplierIdInput = document.getElementById('supplier_id');
        const selectedSup = supplierIdInput && supplierIdInput.value
            ? SUPPLIERS_DATA.find(s => String(s.id) === String(supplierIdInput.value))
            : null;
        const supplierText = selectedSup
            ? `${selectedSup.name} (${selectedSup.code})`
            : (document.getElementById('disp_sup_name')?.textContent || '-');

        const tindakanVal = document.querySelector('input[name="tindakan_cd"]:checked')?.value || 'REPLACE';
        const tindakanMap = {
            'REPLACE': 'Kirim Ulang (Replace)',
            'CREDIT_NOTE': 'Potong Tagihan (Credit Note)',
            'REFUND_TUNAI': 'Refund Tunai / Transfer'
        };

        const itemCount = document.getElementById('summaryTotalItem')?.textContent || '0 Item';
        const dppText = document.getElementById('summaryDpp')?.textContent || 'Rp 0';
        const grandTotal = document.getElementById('summaryGrandTotal')?.textContent || 'Rp 0';

        const elSup = document.getElementById('confirmSupplierName');
        const elTindakan = document.getElementById('confirmTindakanLabel');
        const elCount = document.getElementById('confirmItemCount');
        const elDpp = document.getElementById('confirmDppNominal');
        const elPpnRow = document.getElementById('confirmPpnRow');
        const elPpnLbl = document.getElementById('confirmPpnLabel');
        const elPpnVal = document.getElementById('confirmPpnNominal');
        const elPphRow = document.getElementById('confirmPphRow');
        const elPphLbl = document.getElementById('confirmPphLabel');
        const elPphVal = document.getElementById('confirmPphNominal');
        const elTotal = document.getElementById('confirmTotalNominal');

        if (elSup) elSup.textContent = supplierText;
        if (elTindakan) elTindakan.textContent = tindakanMap[tindakanVal] || tindakanVal;
        if (elCount) elCount.textContent = itemCount;
        if (elDpp) elDpp.textContent = dppText;

        const summaryPpnRow = document.getElementById('summaryPpnRow');
        const summaryPpnLbl = document.getElementById('summaryPpnLabel')?.textContent || '0';
        const summaryPpnVal = document.getElementById('summaryPpn')?.textContent || 'Rp 0';
        if (elPpnRow) {
            if (summaryPpnRow && summaryPpnRow.style.display !== 'none') {
                elPpnRow.style.display = 'flex';
                if (elPpnLbl) elPpnLbl.textContent = `PPN (+) (${summaryPpnLbl}%)`;
                if (elPpnVal) elPpnVal.textContent = summaryPpnVal;
            } else {
                elPpnRow.style.display = 'none';
            }
        }

        const summaryPphRow = document.getElementById('summaryPphRow');
        const summaryPphLbl = document.getElementById('summaryPphLabel')?.textContent || formatPphLabel(currentPphJenis, currentPphPersen) + ':';
        const summaryPphVal = document.getElementById('summaryPph')?.textContent || '- Rp 0';
        if (elPphRow) {
            if (summaryPphRow && summaryPphRow.style.display !== 'none') {
                elPphRow.style.display = 'flex';
                if (elPphLbl) elPphLbl.textContent = summaryPphLbl.replace(/:$/, '');
                if (elPphVal) elPphVal.textContent = summaryPphVal;
            } else {
                elPphRow.style.display = 'none';
            }
        }

        if (elTotal) elTotal.textContent = grandTotal;

        modal.style.display = 'flex';
    }

    window.closeConfirmReturModal = function () {
        const modal = document.getElementById('modalConfirmRetur');
        if (modal) modal.style.display = 'none';
    };

    window.confirmAndSubmitRetur = function () {
        const form = document.getElementById('returForm');
        const btnSubmit = document.getElementById('btnSubmitRetur');
        const btnConfirm = document.getElementById('btnConfirmSubmitRetur');

        if (btnConfirm) {
            btnConfirm.disabled = true;
            btnConfirm.textContent = 'Menyimpan...';
        }
        if (btnSubmit) {
            btnSubmit.disabled = true;
            btnSubmit.innerHTML = '<span>Menyimpan Retur...</span>';
        }

        isConfirmedSubmit = true;
        clearReturDraftStorage();
        if (form) form.submit();
    };

    function getSelectedGudangId() {
        const el = document.getElementById('gudang_id');
        return el ? el.value : '';
    }

    function getSelectedSourceType() {
        const checkedRadio = document.querySelector('input[name="source_type"]:checked');
        return checkedRadio ? checkedRadio.value : 'PO';
    }

    function getSelectedSupplierId() {
        const el = document.getElementById('supplier_id');
        return el && el.value ? el.value : '';
    }

    function isSupplierStockOnlyActive() {
        if (getSelectedSourceType() !== 'NON_PO') return false;
        if (!getSelectedSupplierId()) return false;
        const toggle = document.getElementById('toggleSupplierStockOnly');
        return toggle ? toggle.checked : true;
    }

    function setDocumentLockState(isLocked, lockLabel = 'Terkunci dari PO') {
        const locked = Boolean(isLocked);
        const btnChangeSup = document.getElementById('btnChangeSupplier');
        const linkOpenSupModal = document.getElementById('btnOpenSupplierModalLink');
        const supLockBadge = document.getElementById('supplierLockBadge');
        const gudangSelect = document.getElementById('gudang_id');
        const gudangLockedHidden = document.getElementById('gudang_id_locked_hidden');
        const btnAddRowHeader = document.getElementById('btnAddRowHeader');
        const addRowWideWrapper = document.getElementById('addRowWideWrapper');
        const btnAddRowWide = document.getElementById('btnAddRowWide');
        const categoryFilterGroup = document.getElementById('returCategoryFilterGroup');
        const nonPoTools = document.getElementById('nonPoSupplierTools');

        if (btnChangeSup) {
            btnChangeSup.style.display = locked ? 'none' : '';
        }
        if (linkOpenSupModal) {
            linkOpenSupModal.style.display = locked ? 'none' : 'inline-flex';
        }
        if (supLockBadge) {
            if (locked) {
                supLockBadge.textContent = lockLabel || 'Terkunci dari PO';
                supLockBadge.style.display = 'inline-flex';
            } else {
                supLockBadge.style.display = 'none';
            }
        }

        if (gudangSelect && gudangSelect.tagName === 'SELECT') {
            if (locked) {
                gudangSelect.disabled = true;
                gudangSelect.classList.add('is-locked-field');
                gudangSelect.removeAttribute('name');
                if (gudangLockedHidden) {
                    gudangLockedHidden.disabled = false;
                    gudangLockedHidden.setAttribute('name', 'gudang_id');
                    gudangLockedHidden.value = gudangSelect.value;
                }
            } else {
                gudangSelect.disabled = false;
                gudangSelect.classList.remove('is-locked-field');
                gudangSelect.setAttribute('name', 'gudang_id');
                if (gudangLockedHidden) {
                    gudangLockedHidden.disabled = true;
                    gudangLockedHidden.removeAttribute('name');
                    gudangLockedHidden.value = '';
                }
            }
        }

        if (btnAddRowHeader) {
            btnAddRowHeader.style.display = locked ? 'none' : '';
        }
        if (addRowWideWrapper) {
            addRowWideWrapper.style.display = locked ? 'none' : '';
        } else if (btnAddRowWide) {
            btnAddRowWide.style.display = locked ? 'none' : '';
        }
        if (categoryFilterGroup) {
            categoryFilterGroup.style.display = locked ? 'none' : 'inline-flex';
        }
        if (nonPoTools && locked) {
            nonPoTools.style.display = 'none';
        }
    }

    function syncNonPoUiControls() {
        const type = getSelectedSourceType();
        const supId = getSelectedSupplierId();
        const nonPoGrnGroup = document.getElementById('nonPoGrnSelectGroup');
        const nonPoGrnSelect = document.getElementById('nonPoGrnSelect');
        const terimaSelect = document.getElementById('terimaSelect');
        const nonPoTools = document.getElementById('nonPoSupplierTools');
        const btnOpenModal = document.getElementById('btnOpenSupplierStockModal');

        if (type === 'NON_PO') {
            const hasNonPoGrn = Boolean(nonPoGrnSelect && nonPoGrnSelect.value);
            if (nonPoGrnGroup) nonPoGrnGroup.style.display = 'block';
            if (nonPoGrnSelect) {
                nonPoGrnSelect.disabled = false;
                nonPoGrnSelect.setAttribute('name', 'terima_id');
            }
            if (terimaSelect) {
                terimaSelect.disabled = true;
                terimaSelect.removeAttribute('name');
            }
            if (nonPoTools) nonPoTools.style.display = hasNonPoGrn ? 'none' : 'inline-flex';
            if (btnOpenModal) btnOpenModal.style.display = (supId && !hasNonPoGrn) ? 'inline-flex' : 'none';
        } else {
            if (nonPoGrnGroup) nonPoGrnGroup.style.display = 'none';
            if (nonPoGrnSelect) {
                nonPoGrnSelect.value = '';
                nonPoGrnSelect.disabled = true;
                nonPoGrnSelect.removeAttribute('name');
            }
            if (terimaSelect) {
                terimaSelect.disabled = false;
                terimaSelect.setAttribute('name', 'terima_id');
            }
            if (nonPoTools) nonPoTools.style.display = 'none';
            if (btnOpenModal) btnOpenModal.style.display = 'none';
        }
    }

    function fetchNonPoGrnsForSupplier() {
        const nonPoGrnSelect = document.getElementById('nonPoGrnSelect');
        if (!nonPoGrnSelect) return;

        const gudangId = getSelectedGudangId();
        const supplierId = getSelectedSupplierId();

        nonPoGrnSelect.innerHTML = '<option value="">-- Pilih Manual / Tanpa GRN --</option>';

        if (getSelectedSourceType() !== 'NON_PO' || !gudangId || !supplierId) {
            return Promise.resolve();
        }

        const baseUrl = (window.returConfig && window.returConfig.nonPoGrnsUrl)
            ? window.returConfig.nonPoGrnsUrl
            : '/gudang/retur/non-po-grns';
        const url = `${baseUrl}?gudang_id=${encodeURIComponent(gudangId)}&supplier_id=${encodeURIComponent(supplierId)}`;

        return fetch(url)
            .then(res => res.json())
            .then(res => {
                if (res.status === 'success' && Array.isArray(res.data)) {
                    res.data.forEach(function (g) {
                        const sj = g.suratjalan_no ? ` | SJ: ${g.suratjalan_no}` : '';
                        const tgl = g.terima_tgl ? ` (${g.terima_tgl})` : '';
                        const badge = g.billing_badge ? ` [${g.billing_badge}]` : '';
                        const opt = document.createElement('option');
                        opt.value = g.terima_id;
                        opt.textContent = `${g.terima_no}${sj}${tgl}${badge}`;
                        nonPoGrnSelect.appendChild(opt);
                    });
                }
            })
            .catch(err => console.error('Error fetching non-PO GRNs:', err));
    }

    function loadGrnDataToTable(terimaId, options = {}) {
        const isPoMode = Boolean(options.isPoMode);
        const baseUrl = (window.returConfig && window.returConfig.grnDataUrl)
            ? window.returConfig.grnDataUrl
            : '/gudang/retur/grn-data';
        const excludeId = getExcludeReturId();
        const url = excludeId
            ? `${baseUrl}/${encodeURIComponent(terimaId)}?exclude_retur_id=${encodeURIComponent(excludeId)}`
            : `${baseUrl}/${encodeURIComponent(terimaId)}`;

        return fetch(url)
            .then(res => res.json())
            .then(res => {
                if (res.status === 'success' && res.data) {
                    const grnData = res.data;
                    currentLoadedGrnNo = grnData.terima_no || '';
                    currentLoadedGrnTerimaTglIso = grnData.terima_tgl_iso || '';
                    currentLoadedGrnBatasReturIso = grnData.tgl_batas_retur || '';

                    const sjInput = document.getElementById('suratjalan_supplier_no');
                    if (sjInput) {
                        if (grnData.suratjalan_no) {
                            sjInput.value = grnData.suratjalan_no;
                            sjInput.readOnly = true;
                            sjInput.classList.add('is-locked-field');
                        } else if (grnData.suratjalan_supplier_no) {
                            sjInput.value = grnData.suratjalan_supplier_no;
                            if (!isPoMode || !currentPoData?.suratjalan_supplier_no) {
                                sjInput.readOnly = false;
                                sjInput.classList.remove('is-locked-field');
                            }
                        } else if (!isPoMode || !currentPoData?.suratjalan_supplier_no) {
                            sjInput.readOnly = false;
                            sjInput.classList.remove('is-locked-field');
                        }
                    }

                    if (!isPoMode) {
                        if (grnData.supplier_id) {
                            selectSupplier(grnData.supplier_id, { preservePo: true, skipFetch: true });
                        }
                        if (grnData.gudang_id) {
                            const gdSelect = document.getElementById('gudang_id');
                            if (gdSelect && gdSelect.tagName === 'SELECT') {
                                gdSelect.value = String(grnData.gudang_id);
                            }
                        }
                        setDocumentLockState(true, 'Terkunci dari GRN');
                    } else {
                        setDocumentLockState(true, 'Terkunci dari PO');
                    }

                    if (isPoMode) {
                        const grnPpn = parseFloat(grnData.ppn_persen || 0);
                        const grnPph = parseFloat(grnData.pph_persen || 0);
                        const grnPphJenis = grnData.pph_jenis || '';
                        if (grnPpn > 0 || grnPph > 0) {
                            syncTaxInputs(grnPpn, grnPph, grnPphJenis);
                        } else {
                            syncTaxInputs(
                                parseFloat(currentPoData?.ppn_persen || 0),
                                parseFloat(currentPoData?.pph_persen || 0),
                                currentPoData?.pph_jenis || ''
                            );
                        }
                    } else {
                        syncTaxInputs(
                            parseFloat(grnData.ppn_persen || 0),
                            parseFloat(grnData.pph_persen || 0),
                            grnData.pph_jenis || ''
                        );
                    }

                    if (Object.prototype.hasOwnProperty.call(grnData, 'billing_status')) {
                        updateBillingStatusUI(grnData.billing_status || null);
                    }

                    populateGrnItems(grnData.items || [], { isPoMode: isPoMode });
                }
            })
            .catch(err => {
                console.error('Error fetching GRN data:', err);
                notifyToast('error', 'Gagal Memuat GRN', 'Terjadi kesalahan saat mengambil detail GRN.');
            });
    }

    function renderSelectGrnPromptRow() {
        const tbody = document.getElementById('itemTableBody');
        if (!tbody) return;
        tbody.innerHTML = `
            <tr data-info-row="1">
                <td colspan="8" style="text-align: center; padding: 1.5rem 1rem; color: #475569; font-size: 0.8125rem; background: #f8fafc;">
                    PO ini memiliki lebih dari 1 dokumen GRN. Silakan pilih salah satu GRN pada kolom <strong>No. GRN Sumber</strong> di atas untuk memuat item &amp; batch.
                </td>
            </tr>
        `;
        updateTotals();
        renderDynamicReasonChips();
    }

    window.onPoGrnSelected = function () {
        const terimaSelect = document.getElementById('terimaSelect');
        if (!terimaSelect) return;
        const terimaId = terimaSelect.value;

        if (!terimaId) {
            currentLoadedGrnNo = '';
        currentLoadedGrnTerimaTglIso = '';
        currentLoadedGrnBatasReturIso = '';
            updateBillingStatusUI(currentPoData ? (currentPoData.billing_status || null) : null);
            if (currentPoData && Array.isArray(currentPoData.grns) && currentPoData.grns.length > 1) {
                renderSelectGrnPromptRow();
            } else {
                document.querySelectorAll('#itemTableBody tr').forEach((tr) => {
                    const rowId = tr.id.replace('row_', '');
                    updateBatchDropdownForRow(rowId);
                });
            }
            return;
        }

        loadGrnDataToTable(terimaId, { isPoMode: true });
    };

    window.onNonPoGrnSelected = function () {
        const nonPoGrnSelect = document.getElementById('nonPoGrnSelect');
        if (!nonPoGrnSelect) return;
        const terimaId = nonPoGrnSelect.value;

        if (!terimaId) {
            currentLoadedGrnNo = '';
        currentLoadedGrnTerimaTglIso = '';
        currentLoadedGrnBatasReturIso = '';
            setDocumentLockState(false);
            syncNonPoUiControls();
            const sjInput = document.getElementById('suratjalan_supplier_no');
            if (sjInput) {
                sjInput.readOnly = false;
                sjInput.classList.remove('is-locked-field');
            }
            syncTaxInputs(0, 0, '');
            updateBillingStatusUI(null);
            updateTotals();
            return;
        }

        loadGrnDataToTable(terimaId, { isPoMode: false });
    };

    function populateGrnItems(items, options = {}) {
        const tbody = document.getElementById('itemTableBody');
        if (!tbody) return;
        tbody.innerHTML = '';

        if (!items || items.length === 0) {
            notifyToast('warning', 'Sisa GRN Kosong', 'Seluruh item pada GRN ini sudah diretur atau stok batch sudah habis.');
            addRow();
            updateTotals();
            return;
        }

        items.forEach(item => {
            addRowFromGrnItem(item, options);
        });

        updateTotals();
        renderDynamicReasonChips();
        scheduleDraftSave();
    }

    function addRowFromGrnItem(grnItem, options = {}) {
        const tbody = document.getElementById('itemTableBody');
        if (!tbody) return;
        const rowId = rowCounter++;
        const isPoMode = Boolean(options.isPoMode);

        const terimaQty = parseFloat(grnItem.terima_qty || 0);
        const sisaGrnQty = parseFloat(grnItem.sisa_grn_qty || 0);
        const stokSisa = parseFloat(grnItem.stok_sisa_qty || 0);
        const docMax = terimaQty > 0 ? Math.min(terimaQty, sisaGrnQty) : sisaGrnQty;
        const maxQty = parseFloat(
            grnItem.max_retur_qty !== undefined && grnItem.max_retur_qty !== null
                ? grnItem.max_retur_qty
                : Math.min(docMax, stokSisa)
        );
        const satuanText = grnItem.satuan || '';
        const itemPpnPersen = grnItem.ppn_persen !== undefined && grnItem.ppn_persen !== null
            ? (parseFloat(grnItem.ppn_persen) || 0)
            : currentPpnPersen;
        const itemPphPersen = grnItem.pph_persen !== undefined && grnItem.pph_persen !== null
            ? (parseFloat(grnItem.pph_persen) || 0)
            : currentPphPersen;
        const itemPphJenis = grnItem.pph_jenis !== undefined && grnItem.pph_jenis !== null
            ? String(grnItem.pph_jenis || '')
            : currentPphJenis;
        const podtlHidden = grnItem.podtl_id
            ? `<input type="hidden" name="items[${rowId}][podtl_id]" value="${grnItem.podtl_id}">`
            : '';
        const gradeHidden = `<input type="hidden" name="items[${rowId}][grade_cd]" id="grade_input_${rowId}" value="${escapeHtml(grnItem.grade_cd || '')}">`;
        const taxHidden = `
            <input type="hidden" name="items[${rowId}][ppn_persen]" id="ppn_persen_${rowId}" class="item-ppn-persen" value="${itemPpnPersen}">
            <input type="hidden" name="items[${rowId}][pph_persen]" id="pph_persen_${rowId}" class="item-pph-persen" value="${itemPphPersen}">
            <input type="hidden" name="items[${rowId}][pph_jenis]" id="pph_jenis_${rowId}" class="item-pph-jenis" value="${escapeHtml(itemPphJenis)}">
        `;
        const gradeBadgeHtml = grnItem.grade_cd
            ? `<span style="display: inline-block; background: #f1f5f9; color: #0f172a; border: 1px solid #cbd5e1; border-radius: 4px; font-size: 0.675rem; font-weight: 700; padding: 1px 6px;">Grade ${escapeHtml(grnItem.grade_cd)}</span>`
            : '';

        const tr = document.createElement('tr');
        tr.id = `row_${rowId}`;
        tr.dataset.lockedGrn = '1';
        tr.dataset.terimaTgl = grnItem.terima_tgl || currentLoadedGrnTerimaTglIso || '';
        tr.dataset.batasRetur = grnItem.tgl_batas_retur || currentLoadedGrnBatasReturIso || '';
        tr.innerHTML = `
            <td style="text-align: center; color: #64748b; font-size: 0.775rem; font-weight: 700; background: #f8fafc;">
                ${tbody.children.length + 1}
            </td>
            <td>
                ${podtlHidden}
                ${gradeHidden}
                ${taxHidden}
                <input type="hidden" name="items[${rowId}][barang_id]" class="item-barang-id" value="${grnItem.barang_id}">
                <div style="font-weight: 700; color: #0f172a; font-size: 0.8125rem; line-height: 1.3;">
                    ${escapeHtml(grnItem.barang_nm)} <span style="color:#64748b; font-size:0.725rem; font-family: monospace;">(${escapeHtml(grnItem.barang_cd || '-')})</span>
                </div>
                <div style="margin-top: 3px; display: flex; align-items: center; gap: 4px; flex-wrap: wrap;">
                    <span style="display: inline-block; background: #f1f5f9; color: #475569; border: 1px solid #e2e8f0; border-radius: 4px; font-size: 0.675rem; font-weight: 700; padding: 1px 6px;">
                        Terkunci dari GRN ${isPoMode ? 'PO' : 'Non-PO'} (Sisa GRN: ${formatQtyDisplay(docMax)} ${escapeHtml(satuanText)})
                    </span>
                    ${gradeBadgeHtml}
                </div>
                <div id="policy_info_${rowId}" class="retur-policy-wrap"></div>
            </td>
            <td>
                <select name="items[${rowId}][batch_no]" id="batch_select_${rowId}" class="form-control batch-select" data-row-id="${rowId}" data-grn-max="${docMax}" data-doc-masuk="${terimaQty}" data-doc-type="GRN" data-satuan="${escapeHtml(satuanText)}" onchange="onBatchSelected(${rowId})" required>
                    <option value="">-- Pilih Batch --</option>
                </select>
                <div id="batch_info_${rowId}" class="rt-batch-info"></div>
            </td>
            <td>
                <input type="number" step="0.0001" min="0.0001" max="${maxQty}" name="items[${rowId}][retur_qty]" id="qty_${rowId}" class="form-control item-qty" placeholder="Maks: ${formatQtyDisplay(maxQty)}" oninput="calculateSubtotal(${rowId})" required style="font-weight: 700; color: #0f172a; text-align: right;">
                <div id="qty_warning_${rowId}" class="rt-qty-warning"></div>
            </td>
            <td style="font-size: 0.8rem; color: #475569; text-align: center; font-weight: 600;">
                <span id="satuan_label_${rowId}">${escapeHtml(grnItem.satuan)}</span>
            </td>
            <td>
                <input type="number" step="0.01" min="0" name="items[${rowId}][harga_satuan]" id="harga_${rowId}" value="${grnItem.harga_nominal || 0}" class="form-control is-locked-field" placeholder="0" readonly tabindex="-1" oninput="calculateSubtotal(${rowId})" style="text-align: right; font-family: monospace;">
            </td>
            <td style="text-align: right; font-weight: 700; color: #0f172a; font-size: 0.85rem; vertical-align: middle; font-family: monospace;">
                <span id="subtotal_text_${rowId}">Rp 0</span>
            </td>
            <td style="text-align: center; vertical-align: middle;">
                <button type="button" class="btn btn-secondary btn-sm" onclick="removeRow(${rowId})" style="color: #dc2626; padding: 0.2rem 0.45rem; font-size: 0.75rem; border: 1px solid #cbd5e1; border-radius: 4px; background: #ffffff;" title="Hapus Baris">
                    &times;
                </button>
            </td>
        `;

        tbody.appendChild(tr);

        const batchSelect = document.getElementById(`batch_select_${rowId}`);
        if (batchSelect) {
            if (grnItem.batch_no) {
                const exp = grnItem.expired_tgl ? ` (Exp: ${grnItem.expired_tgl})` : '';
                const gradeLabel = grnItem.grade_cd ? ` &bull; Grade ${escapeHtml(grnItem.grade_cd)}` : '';
                const maxQtyFmt = formatQtyDisplay(maxQty);
                const stokSisaFmt = formatQtyDisplay(stokSisa);
                const satuanEsc = escapeHtml(satuanText);
                const satuanPart = satuanEsc ? ` ${satuanEsc}` : '';
                batchSelect.innerHTML = `
                    <option value="${escapeHtml(grnItem.batch_no)}"
                            data-sisa="${stokSisa}"
                            data-harga="${grnItem.harga_nominal || 0}"
                            data-exp="${escapeHtml(grnItem.expired_tgl || '-')}"
                            data-terima-no="${escapeHtml(currentLoadedGrnNo || '')}"
                            data-grade="${escapeHtml(grnItem.grade_cd || '')}"
                            data-satuan="${satuanEsc}"
                            selected>
                        ${escapeHtml(grnItem.batch_no)}${gradeLabel} [Bisa Retur: ${maxQtyFmt}${satuanPart} | Stok Gudang: ${stokSisaFmt}${satuanPart}]${exp}
                    </option>
                `;
                batchSelect.classList.add('is-locked-field');
                batchSelect.style.pointerEvents = 'none';
                batchSelect.tabIndex = -1;
                onBatchSelected(rowId);
            } else {
                batchSelect.innerHTML = '<option value="">-- Batch tidak tersedia --</option>';
            }
        }
        evaluateRowReturnPolicy(tr);
    }

    window.onToggleSupplierStockOnly = function () {
        document.querySelectorAll('#itemTableBody tr').forEach((tr) => {
            const rowId = tr.id.replace('row_', '');
            updateBatchDropdownForRow(rowId);
        });
        if (activeComboboxInput) {
            const hiddenId = activeComboboxRow?.querySelector('.item-barang-id')?.value || '';
            renderBarangComboboxList(activeComboboxInput.value, hiddenId);
        }
    };

    // Switcher Sumber Asal: PO vs Non-PO
    window.onSourceTypeChanged = function () {
        const checkedRadio = document.querySelector('input[name="source_type"]:checked');
        const type = checkedRadio ? checkedRadio.value : 'PO';
        const poGroup = document.getElementById('poSelectGroup');
        const poSelect = document.getElementById('poSelect');
        const grnGroup = document.getElementById('grnSelectGroup');
        const terimaSelect = document.getElementById('terimaSelect');
        const labelPo = document.getElementById('pillSourcePo');
        const labelNonPo = document.getElementById('pillSourceNonPo');

        if (labelPo && labelNonPo) {
            labelPo.classList.toggle('active', type === 'PO');
            labelNonPo.classList.toggle('active', type === 'NON_PO');
        }

        if (type === 'NON_PO') {
            if (poGroup) poGroup.style.display = 'none';
            if (poSelect) {
                poSelect.value = '';
                poSelect.disabled = true;
            }
            currentPoData = null;
            currentLoadedGrnNo = '';
        currentLoadedGrnTerimaTglIso = '';
        currentLoadedGrnBatasReturIso = '';
            if (grnGroup) grnGroup.style.display = 'none';
            if (terimaSelect) terimaSelect.innerHTML = '<option value="">-- Semua GRN pada PO ini --</option>';
            const nonPoGrnVal = document.getElementById('nonPoGrnSelect')?.value || '';
            if (!nonPoGrnVal) {
                setDocumentLockState(false);
                const sjInput = document.getElementById('suratjalan_supplier_no');
                if (sjInput) {
                    sjInput.readOnly = false;
                    sjInput.classList.remove('is-locked-field');
                }
            }
            syncTaxInputs(0, 0, '');
            updateBillingStatusUI(null);
            syncNonPoUiControls();
            fetchNonPoGrnsForSupplier();
            document.querySelectorAll('#itemTableBody tr').forEach((tr) => {
                const rowId = tr.id.replace('row_', '');
                updateBatchDropdownForRow(rowId);
            });
            updateTotals();
        } else {
            if (poGroup) poGroup.style.display = 'block';
            if (poSelect) poSelect.disabled = false;
            syncNonPoUiControls();
            const currentSupId = document.getElementById('supplier_id')?.value || '';
            filterPoOptionsBySupplier(currentSupId, { preservePo: true });
            const activePoId = poSelect ? poSelect.value : '';
            if (activePoId) {
                setDocumentLockState(true, 'Terkunci dari PO');
            } else {
                setDocumentLockState(false);
                const sjInput = document.getElementById('suratjalan_supplier_no');
                if (sjInput) {
                    sjInput.readOnly = false;
                    sjInput.classList.remove('is-locked-field');
                }
            }
            if (activePoId && currentPoData && String(currentPoData.po_id) === String(activePoId)) {
                updateBillingStatusUI(currentPoData.billing_status || null);
            } else {
                updateBillingStatusUI(null);
            }
            document.querySelectorAll('#itemTableBody tr').forEach((tr) => {
                const rowId = tr.id.replace('row_', '');
                updateBatchDropdownForRow(rowId);
            });
        }

        const supDropdownList = document.getElementById('supplier_dropdown_list');
        const supSearchInput = document.getElementById('supplier_search_input');
        if (supDropdownList && supDropdownList.style.display === 'block') {
            renderSupplierDropdown(supSearchInput ? supSearchInput.value : '');
        }

        const modalSup = document.getElementById('modalPilihSupplier');
        if (modalSup && (modalSup.classList.contains('show') || modalSup.style.display === 'flex')) {
            renderSupplierModalTable();
        }
    };

    // Update UI status tagihan / faktur pembelian & kunci opsi CREDIT_NOTE jika sudah POSTED / LUNAS
    function updateBillingStatusUI(billingStatus) {
        currentBillingStatus = billingStatus || null;
        const box = document.getElementById('returBillingStatusBox');
        const textEl = document.getElementById('returBillingStatusText');
        const creditRadio = document.querySelector('input[name="tindakan_cd"][value="CREDIT_NOTE"]');
        const creditLabel = document.getElementById('pillTindakanCredit')
            || document.getElementById('tindakanCreditNoteLabel')
            || (creditRadio ? creditRadio.closest('label') : null);

        if (!billingStatus) {
            if (box) {
                box.classList.add('is-hidden');
                box.classList.remove('is-locked', 'is-draft', 'is-unbilled');
            }
            if (textEl) textEl.textContent = '';
            if (creditRadio) creditRadio.disabled = false;
            if (creditLabel) creditLabel.classList.remove('is-disabled');
            return;
        }

        if (textEl) {
            textEl.textContent = billingStatus.label || 'Status tagihan tersedia.';
        }

        if (box) {
            box.classList.remove('is-hidden', 'is-locked', 'is-draft', 'is-unbilled');
        }

        if (billingStatus.credit_note_allowed === false) {
            if (box) box.classList.add('is-locked');
            if (creditRadio) {
                const wasCreditSelected = creditRadio.checked;
                creditRadio.disabled = true;
                if (creditLabel) creditLabel.classList.add('is-disabled');

                if (wasCreditSelected) {
                    creditRadio.checked = false;
                    const replaceRadio = document.querySelector('input[name="tindakan_cd"][value="REPLACE"]');
                    if (replaceRadio) replaceRadio.checked = true;
                    if (typeof window.onTindakanChanged === 'function') {
                        window.onTindakanChanged();
                    }
                    if (typeof window.showErpToast === 'function') {
                        window.showErpToast({
                            type: 'warning',
                            title: 'Potong Tagihan Dinonaktifkan',
                            message: billingStatus.label || 'Faktur sudah berstatus POSTED/LUNAS. Tindakan dialihkan ke Kirim Ulang (Replace).',
                            duration: 5500
                        });
                    }
                }
            } else if (creditLabel) {
                creditLabel.classList.add('is-disabled');
            }
        } else {
            if (box) {
                box.classList.add(billingStatus.status === 'DRAFT' ? 'is-draft' : 'is-unbilled');
            }
            if (creditRadio) creditRadio.disabled = false;
            if (creditLabel) creditLabel.classList.remove('is-disabled');
        }
    }
    window.updateBillingStatusUI = updateBillingStatusUI;

    // Switcher Tindakan Retur: REPLACE vs CREDIT_NOTE vs REFUND_TUNAI
    window.onTindakanChanged = function () {
        const checkedRadio = document.querySelector('input[name="tindakan_cd"]:checked');
        const val = checkedRadio ? checkedRadio.value : 'REPLACE';
        const labelRep = document.getElementById('pillTindakanReplace');
        const labelCre = document.getElementById('pillTindakanCredit');
        const labelRef = document.getElementById('pillTindakanRefund');

        if (labelRep) labelRep.classList.toggle('active-success', val === 'REPLACE');
        if (labelCre) labelCre.classList.toggle('active-amber', val === 'CREDIT_NOTE');
        if (labelRef) labelRef.classList.toggle('active-slate', val === 'REFUND_TUNAI');
    };

    // Event Handler saat PO dipilih
    window.onPoSelected = function () {
        const poSelect = document.getElementById('poSelect');
        if (!poSelect) return Promise.resolve();
        const poId = poSelect.value;

        if (!poId) {
            currentPoData = null;
            currentLoadedGrnNo = '';
        currentLoadedGrnTerimaTglIso = '';
        currentLoadedGrnBatasReturIso = '';
            setDocumentLockState(false);
            const sjInput = document.getElementById('suratjalan_supplier_no');
            if (sjInput) {
                sjInput.readOnly = false;
                sjInput.classList.remove('is-locked-field');
            }
            syncTaxInputs(0, 0, '');
            populateGrnDropdown([]);
            updateBillingStatusUI(null);
            updateTotals();
            return Promise.resolve();
        }

        const basePoUrl = (window.returConfig && window.returConfig.poDataUrl)
            ? `${window.returConfig.poDataUrl}/${poId}`
            : `/gudang/retur/po-data/${poId}`;
        const excludeId = getExcludeReturId();
        const url = excludeId
            ? `${basePoUrl}?exclude_retur_id=${encodeURIComponent(excludeId)}`
            : basePoUrl;

        return fetch(url)
            .then(res => res.json())
            .then(res => {
                if (res.status === 'success') {
                    const poData = res.data;
                    currentPoData = poData;
                    updateBillingStatusUI(poData.billing_status || null);

                    if (poData.supplier_id) {
                        selectSupplier(poData.supplier_id, { preservePo: true, skipFetch: isRestoringDraft });
                    }

                    const sjInput = document.getElementById('suratjalan_supplier_no');
                    if (sjInput) {
                        if (poData.suratjalan_supplier_no) {
                            sjInput.value = poData.suratjalan_supplier_no;
                            sjInput.readOnly = true;
                            sjInput.classList.add('is-locked-field');
                        } else {
                            sjInput.readOnly = false;
                            sjInput.classList.remove('is-locked-field');
                        }
                    }

                    syncTaxInputs(
                        parseFloat(poData.ppn_persen || 0),
                        parseFloat(poData.pph_persen || 0),
                        poData.pph_jenis || ''
                    );

                    if (poData.gudang_id) {
                        const gdSelect = document.getElementById('gudang_id');
                        if (gdSelect && gdSelect.tagName === 'SELECT' && gdSelect.value != poData.gudang_id) {
                            gdSelect.value = poData.gudang_id;
                            setDocumentLockState(true, 'Terkunci dari PO');
                            return onGudangChanged().then(function () {
                                setDocumentLockState(true, 'Terkunci dari PO');
                                return handlePoGrnsAndItems(poData);
                            });
                        }
                    }

                    setDocumentLockState(true, 'Terkunci dari PO');
                    return handlePoGrnsAndItems(poData);
                }
            })
            .catch(err => {
                console.error('Error fetching PO data:', err);
                notifyToast('error', 'Gagal Memuat PO', 'Terjadi kesalahan saat mengambil data PO.');
            });
    };

    function handlePoGrnsAndItems(poData) {
        const grns = Array.isArray(poData.grns) ? poData.grns : [];
        populateGrnDropdown(grns);

        if (grns.length === 1) {
            const terimaSelect = document.getElementById('terimaSelect');
            if (terimaSelect) {
                terimaSelect.value = String(grns[0].terima_id);
            }
            return loadGrnDataToTable(grns[0].terima_id, { isPoMode: true });
        } else if (grns.length > 1) {
            renderSelectGrnPromptRow();
            return Promise.resolve();
        } else {
            populatePoItems(poData.items);
            return Promise.resolve();
        }
    }

    function populateGrnDropdown(grns) {
        const grnGroup = document.getElementById('grnSelectGroup');
        const terimaSelect = document.getElementById('terimaSelect');
        if (!grnGroup || !terimaSelect) return;

        const defaultLabel = Array.isArray(grns) && grns.length > 1
            ? '-- Pilih Salah Satu GRN --'
            : '-- Semua GRN pada PO ini --';
        terimaSelect.innerHTML = `<option value="">${defaultLabel}</option>`;

        if (Array.isArray(grns) && grns.length > 0) {
            grns.forEach(function (g) {
                const sj = g.suratjalan_no ? ` | SJ: ${g.suratjalan_no}` : '';
                const tgl = g.terima_tgl ? ` (${g.terima_tgl})` : '';
                const badge = g.billing_badge ? ` [${g.billing_badge}]` : '';
                const opt = document.createElement('option');
                opt.value = g.terima_id;
                opt.textContent = `${g.terima_no}${sj}${tgl}${badge}`;
                terimaSelect.appendChild(opt);
            });
            grnGroup.style.display = 'block';
        } else {
            grnGroup.style.display = 'none';
        }
    }

    function populatePoItems(items) {
        const tbody = document.getElementById('itemTableBody');
        if (!tbody) return;
        tbody.innerHTML = '';

        if (!items || items.length === 0) {
            notifyToast('warning', 'PO Belum Diterima', 'PO ini belum memiliki catatan penerimaan barang fisik di gudang. Silakan input item secara manual.');
            addRow();
            updateTotals();
            return;
        }

        items.forEach(item => {
            addRowFromPoItem(item);
        });

        updateTotals();
        renderDynamicReasonChips();
        scheduleDraftSave();
    }

    function addRowFromPoItem(poItem) {
        const tbody = document.getElementById('itemTableBody');
        const rowId = rowCounter++;

        const itemPpnPersen = poItem.ppn_persen !== undefined && poItem.ppn_persen !== null
            ? (parseFloat(poItem.ppn_persen) || 0)
            : currentPpnPersen;
        const itemPphPersen = poItem.pph_persen !== undefined && poItem.pph_persen !== null
            ? (parseFloat(poItem.pph_persen) || 0)
            : currentPphPersen;
        const itemPphJenis = poItem.pph_jenis !== undefined && poItem.pph_jenis !== null
            ? String(poItem.pph_jenis || '')
            : currentPphJenis;
        const poMasuk = parseFloat(poItem.terima_qty || 0);
        const poMax = parseFloat(
            poItem.sisa_retur_qty !== undefined && poItem.sisa_retur_qty !== null
                ? poItem.sisa_retur_qty
                : poMasuk
        );
        const satuanText = poItem.satuan || '';

        const tr = document.createElement('tr');
        tr.id = `row_${rowId}`;
        tr.dataset.lockedPo = '1';
        tr.dataset.terimaTgl = poItem.terima_tgl || '';
        tr.dataset.batasRetur = poItem.tgl_batas_retur || '';
        tr.innerHTML = `
            <td style="text-align: center; color: #64748b; font-size: 0.775rem; font-weight: 700; background: #f8fafc;">
                ${tbody.children.length + 1}
            </td>
            <td>
                <input type="hidden" name="items[${rowId}][podtl_id]" value="${poItem.podtl_id}">
                <input type="hidden" name="items[${rowId}][grade_cd]" id="grade_input_${rowId}" value="">
                <input type="hidden" name="items[${rowId}][barang_id]" class="item-barang-id" value="${poItem.barang_id}">
                <input type="hidden" name="items[${rowId}][ppn_persen]" id="ppn_persen_${rowId}" class="item-ppn-persen" value="${itemPpnPersen}">
                <input type="hidden" name="items[${rowId}][pph_persen]" id="pph_persen_${rowId}" class="item-pph-persen" value="${itemPphPersen}">
                <input type="hidden" name="items[${rowId}][pph_jenis]" id="pph_jenis_${rowId}" class="item-pph-jenis" value="${escapeHtml(itemPphJenis)}">
                <div style="font-weight: 700; color: #0f172a; font-size: 0.8125rem; line-height: 1.3;">
                    ${escapeHtml(poItem.barang_nm)} <span style="color:#64748b; font-size:0.725rem; font-family: monospace;">(${escapeHtml(poItem.barang_cd)})</span>
                </div>
                <div style="margin-top: 3px;">
                    <span style="display: inline-block; background: #f1f5f9; color: #475569; border: 1px solid #e2e8f0; border-radius: 4px; font-size: 0.675rem; font-weight: 700; padding: 1px 6px;">
                        Terkunci dari PO (Diterima: ${formatQtyDisplay(poMasuk)} | Sisa Retur: ${formatQtyDisplay(poMax)} ${escapeHtml(satuanText)})
                    </span>
                </div>
                <div id="policy_info_${rowId}" class="retur-policy-wrap"></div>
            </td>
            <td>
                <select name="items[${rowId}][batch_no]" id="batch_select_${rowId}" class="form-control batch-select" data-row-id="${rowId}" data-po-max="${poMax}" data-doc-masuk="${poMasuk}" data-doc-type="PO" data-satuan="${escapeHtml(satuanText)}" onchange="onBatchSelected(${rowId})" required>
                    <option value="">-- Pilih Batch --</option>
                </select>
                <div id="batch_info_${rowId}" class="rt-batch-info"></div>
            </td>
            <td>
                <input type="number" step="0.0001" min="0.0001" max="${poMax}" name="items[${rowId}][retur_qty]" id="qty_${rowId}" class="form-control item-qty" placeholder="Maks: ${formatQtyDisplay(poMax)}" oninput="calculateSubtotal(${rowId})" required style="font-weight: 700; color: #0f172a; text-align: right;">
                <div id="qty_warning_${rowId}" class="rt-qty-warning"></div>
            </td>
            <td style="font-size: 0.8rem; color: #475569; text-align: center; font-weight: 600;">
                <span id="satuan_label_${rowId}">${escapeHtml(poItem.satuan)}</span>
            </td>
            <td>
                <input type="number" step="0.01" min="0" name="items[${rowId}][harga_satuan]" id="harga_${rowId}" value="${poItem.harga_nominal}" class="form-control is-locked-field" placeholder="0" readonly tabindex="-1" oninput="calculateSubtotal(${rowId})" style="text-align: right; font-family: monospace;">
            </td>
            <td style="text-align: right; font-weight: 700; color: #0f172a; font-size: 0.85rem; vertical-align: middle; font-family: monospace;">
                <span id="subtotal_text_${rowId}">Rp 0</span>
            </td>
            <td style="text-align: center; vertical-align: middle;">
                <button type="button" class="btn btn-secondary btn-sm" onclick="removeRow(${rowId})" style="color: #dc2626; padding: 0.2rem 0.45rem; font-size: 0.75rem; border: 1px solid #cbd5e1; border-radius: 4px; background: #ffffff;" title="Hapus Baris">
                    &times;
                </button>
            </td>
        `;

        tbody.appendChild(tr);
        updateBatchDropdownForRow(rowId, poItem.batches);
        evaluateRowReturnPolicy(tr);
    }

    function fetchSupplierSummaryForGudang() {
        const gudangId = getSelectedGudangId();
        if (!gudangId) return Promise.resolve();

        const baseUrl = (window.returConfig && window.returConfig.supplierSummaryUrl)
            ? window.returConfig.supplierSummaryUrl
            : '/gudang/retur/supplier-summary';

        return fetch(`${baseUrl}?gudang_id=${encodeURIComponent(gudangId)}`)
            .then(res => res.json())
            .then(res => {
                if (res.status === 'success' && res.data) {
                    const summaryMap = res.data;
                    SUPPLIERS_DATA.forEach(s => {
                        const stat = summaryMap[String(s.id)] || summaryMap[Number(s.id)] || {
                            total_batch: 0,
                            po_batch_count: 0,
                            non_po_batch_count: 0,
                            total_sisa_qty: 0,
                            po_sisa_qty: 0,
                            non_po_sisa_qty: 0
                        };
                        s.total_batch = stat.total_batch || 0;
                        s.po_batch_count = stat.po_batch_count || 0;
                        s.non_po_batch_count = stat.non_po_batch_count || 0;
                        s.total_sisa_qty = stat.total_sisa_qty || 0;
                        s.po_sisa_qty = stat.po_sisa_qty || 0;
                        s.non_po_sisa_qty = stat.non_po_sisa_qty || 0;
                    });

                    const supDropdownList = document.getElementById('supplier_dropdown_list');
                    const supSearchInput = document.getElementById('supplier_search_input');
                    if (supDropdownList && supDropdownList.style.display === 'block') {
                        renderSupplierDropdown(supSearchInput ? supSearchInput.value : '');
                    }

                    const modalSup = document.getElementById('modalPilihSupplier');
                    if (modalSup && (modalSup.classList.contains('show') || modalSup.style.display === 'flex')) {
                        renderSupplierModalTable();
                    }
                }
            })
            .catch(err => console.error('Error fetching supplier summary:', err));
    }

    // Ambil daftar batch fisik yang tersedia di gudang terpilih (beserta info supplier)
    function fetchBatchesForGudangAndSupplier(callback) {
        const gudangId = getSelectedGudangId();
        if (!gudangId) return Promise.resolve();

        const supplierId = getSelectedSupplierId();
        const baseUrl = (window.returConfig && window.returConfig.batchesUrl)
            ? window.returConfig.batchesUrl
            : '/gudang/retur/batches';
        let url = `${baseUrl}?gudang_id=${encodeURIComponent(gudangId)}`;
        if (supplierId) {
            url += `&supplier_id=${encodeURIComponent(supplierId)}`;
        }
        const excludeId = getExcludeReturId();
        if (excludeId) {
            url += `&exclude_retur_id=${encodeURIComponent(excludeId)}`;
        }

        return fetch(url)
            .then(res => res.json())
            .then(data => {
                if (data.status === 'success') {
                    availableBatches = data.data || [];

                    if (typeof callback === 'function') {
                        callback();
                    } else if (!isRestoringDraft) {
                        const poSelect = document.getElementById('poSelect');
                        const tbody = document.getElementById('itemTableBody');
                        if (tbody && tbody.children.length === 0 && (!poSelect || !poSelect.value)) {
                            addRow();
                        } else {
                            document.querySelectorAll('#itemTableBody tr').forEach((tr) => {
                                const rowId = tr.id.replace('row_', '');
                                updateBatchDropdownForRow(rowId);
                            });
                        }
                    }
                }
            })
            .catch(err => console.error('Error fetching batches:', err));
    }

    window.onGudangChanged = function (callback) {
        return Promise.all([
            fetchBatchesForGudangAndSupplier(callback),
            fetchNonPoGrnsForSupplier(),
            fetchSupplierSummaryForGudang()
        ]);
    };

    /* =========================================================================
     * FILTER KATEGORI & SEARCHABLE COMBOBOX BARANG (PER BARIS TABEL)
     * ========================================================================= */
    window.filterBarangCategory = function (kategori, btnEl) {
        currentCategoryFilter = kategori || 'ALL';
        document.querySelectorAll('.category-segment-btn').forEach(btn => {
            btn.classList.toggle('active', btn.getAttribute('data-category') === currentCategoryFilter);
        });
        if (btnEl) {
            btnEl.classList.add('active');
        }
        if (activeComboboxInput) {
            const hiddenId = activeComboboxRow?.querySelector('.item-barang-id')?.value || '';
            renderBarangComboboxList(activeComboboxInput.value, hiddenId);
        }
    };

    function getBarangComboboxDropdown() {
        let dropdown = document.getElementById('barangComboboxDropdown');
        if (!dropdown) {
            dropdown = document.createElement('div');
            dropdown.id = 'barangComboboxDropdown';
            dropdown.className = 'barang-combobox-dropdown';
            document.body.appendChild(dropdown);
        }
        return dropdown;
    }

    function repositionBarangCombobox() {
        if (!activeComboboxInput) return;
        const dropdown = document.getElementById('barangComboboxDropdown');
        if (!dropdown || dropdown.style.display !== 'block') return;

        const rect = activeComboboxInput.getBoundingClientRect();
        const viewportHeight = window.innerHeight || document.documentElement.clientHeight;
        const viewportWidth = window.innerWidth || document.documentElement.clientWidth;
        const dropdownHeight = Math.min(dropdown.scrollHeight || 290, 290);
        const spaceBelow = viewportHeight - rect.bottom - 8;
        const spaceAbove = rect.top - 8;

        const width = Math.max(rect.width, 340);
        let left = rect.left;
        if (left + width > viewportWidth - 12) {
            left = Math.max(12, viewportWidth - width - 12);
        }

        dropdown.style.width = `${width}px`;
        dropdown.style.left = `${left}px`;

        if (spaceBelow >= Math.min(180, dropdownHeight) || spaceBelow >= spaceAbove) {
            dropdown.style.top = `${rect.bottom + 4}px`;
            dropdown.style.bottom = 'auto';
            dropdown.style.maxHeight = `${Math.max(140, Math.min(290, spaceBelow))}px`;
        } else {
            dropdown.style.top = 'auto';
            dropdown.style.bottom = `${viewportHeight - rect.top + 4}px`;
            dropdown.style.maxHeight = `${Math.max(140, Math.min(290, spaceAbove))}px`;
        }
    }

    function closeBarangCombobox() {
        const dropdown = document.getElementById('barangComboboxDropdown');
        if (dropdown) {
            dropdown.style.display = 'none';
        }
        activeComboboxRow = null;
        activeComboboxRowId = null;
        activeComboboxInput = null;
        comboboxItems = [];
        highlightedBarangIndex = -1;
    }

    function getSupplierBatchSummaryMap() {
        const summary = {};
        const isNonPoMode = getSelectedSourceType() === 'NON_PO';
        availableBatches.forEach(b => {
            if (b.is_supplier_match !== true) return;
            if (isNonPoMode && b.is_non_po !== true) return;
            const key = String(b.barang_id);
            if (!summary[key]) {
                summary[key] = {
                    totalSisa: 0,
                    batchCount: 0,
                    satuan: b.satuan || 'Satuan'
                };
            }
            summary[key].totalSisa += parseFloat(b.sisa_qty || 0);
            summary[key].batchCount += 1;
        });
        return summary;
    }

    function getFilteredBarangs(query) {
        const q = (query || '').trim().toLowerCase();
        const filterSupplierOnly = isSupplierStockOnlyActive();
        const supplierSummary = filterSupplierOnly ? getSupplierBatchSummaryMap() : null;

        return MASTER_BARANG.filter(b => {
            const matchCat = (currentCategoryFilter === 'ALL' || b.kategori_kelompok === currentCategoryFilter);
            if (!matchCat) return false;
            if (filterSupplierOnly && !supplierSummary[String(b.barang_id)]) {
                return false;
            }
            if (!q) return true;
            return (b.barang_nm && b.barang_nm.toLowerCase().includes(q)) ||
                (b.barang_cd && b.barang_cd.toLowerCase().includes(q));
        });
    }

    function renderBarangComboboxList(query, selectedBarangId) {
        const dropdown = getBarangComboboxDropdown();
        const filtered = getFilteredBarangs(query);
        const supplierSummary = getSupplierBatchSummaryMap();
        const filterSupplierOnly = isSupplierStockOnlyActive();
        comboboxItems = filtered.slice(0, 60);
        highlightedBarangIndex = -1;

        const catLabelMap = {
            'ALL': 'Semua Kategori',
            'BAHAN_BAKU': 'Bahan Baku',
            'BAHAN_PENOLONG': 'Bahan Penolong',
            'KEMASAN': 'Kemasan'
        };
        const catLabel = catLabelMap[currentCategoryFilter] || 'Semua Kategori';
        const scopeLabel = filterSupplierOnly ? ' • Stok Non-PO Supplier' : '';

        let html = `
            <div class="barang-combobox-header">
                <span>${filtered.length} komoditas (${escapeHtml(catLabel)}${scopeLabel})</span>
                ${filtered.length > 60 ? '<span>Menampilkan 60 teratas</span>' : ''}
            </div>
        `;

        if (comboboxItems.length === 0) {
            const emptyMsg = filterSupplierOnly && !query
                ? 'Supplier terpilih belum memiliki stok batch Non-PO aktif di gudang ini. Matikan filter "Hanya stok Non-PO milik supplier" untuk memilih dari semua master barang.'
                : `Tidak ditemukan barang untuk "<strong>${escapeHtml(query)}</strong>".`;
            html += `
                <div class="barang-combobox-empty">
                    ${emptyMsg}
                </div>
            `;
        } else {
            comboboxItems.forEach((b, idx) => {
                const isSelected = String(b.barang_id) === String(selectedBarangId);
                if (isSelected && highlightedBarangIndex === -1) {
                    highlightedBarangIndex = idx;
                }
                const satuanText = b.satuan_dasar?.satuan_cd || b.satuan_dasar?.satuan_nm || '-';
                const supStat = supplierSummary[String(b.barang_id)];
                const stockBadgeHtml = supStat
                    ? `<span class="barang-combobox-stock-badge">Sisa: ${Number(supStat.totalSisa).toLocaleString('id-ID', { maximumFractionDigits: 4 })} ${escapeHtml(supStat.satuan)} &bull; ${supStat.batchCount} batch</span>`
                    : '';

                html += `
                    <div class="barang-combobox-item ${isSelected ? 'is-selected highlighted' : ''}" data-idx="${idx}" data-id="${b.barang_id}">
                        <div style="min-width: 0;">
                            <div class="barang-combobox-item-name">${escapeHtml(b.barang_nm)}</div>
                            <div class="barang-combobox-item-meta">
                                <span class="barang-combobox-item-code">${escapeHtml(b.barang_cd || '-')}</span>
                                <span>&bull; ${escapeHtml(satuanText)}</span>
                                ${stockBadgeHtml}
                            </div>
                        </div>
                        <div class="barang-combobox-item-price">
                            ${formatRupiah(b.harga_beli_standar || 0)}/${escapeHtml(satuanText)}
                        </div>
                    </div>
                `;
            });
        }

        dropdown.innerHTML = html;

        dropdown.querySelectorAll('.barang-combobox-item').forEach(el => {
            el.addEventListener('mousedown', function (e) {
                e.preventDefault();
                const idx = parseInt(this.dataset.idx, 10);
                const chosen = comboboxItems[idx];
                if (chosen && activeComboboxRow && activeComboboxRowId !== null) {
                    const targetRowId = activeComboboxRowId;
                    selectBarangForRow(targetRowId, chosen);
                    closeBarangCombobox();
                    const qtyInput = document.getElementById(`qty_${targetRowId}`);
                    if (qtyInput) {
                        qtyInput.focus();
                        qtyInput.select();
                    }
                }
            });
        });

        dropdown.style.display = 'block';
        repositionBarangCombobox();

        if (highlightedBarangIndex >= 0) {
            const highlightedEl = dropdown.querySelector(`.barang-combobox-item[data-idx="${highlightedBarangIndex}"]`);
            if (highlightedEl) highlightedEl.scrollIntoView({ block: 'nearest' });
        }
    }

    function openBarangCombobox(inputEl, rowId, showAll) {
        if (!inputEl) return;
        const row = inputEl.closest('tr');
        if (!row) return;

        activeComboboxInput = inputEl;
        activeComboboxRow = row;
        activeComboboxRowId = rowId;

        const hiddenId = row.querySelector('.item-barang-id')?.value || '';
        const selectedBarang = findBarangById(hiddenId);
        const currentText = inputEl.value.trim();

        let query = currentText;
        if (showAll) {
            query = '';
        } else if (selectedBarang) {
            const formatted = `${selectedBarang.barang_nm} (${selectedBarang.barang_cd})`;
            if (currentText === formatted) {
                query = '';
            }
        }

        renderBarangComboboxList(query, hiddenId);
    }

    function updateHighlightedBarangItem() {
        const dropdown = document.getElementById('barangComboboxDropdown');
        if (!dropdown) return;
        const items = dropdown.querySelectorAll('.barang-combobox-item');
        items.forEach((item, idx) => {
            if (idx === highlightedBarangIndex) {
                item.classList.add('highlighted');
                item.scrollIntoView({ block: 'nearest' });
            } else {
                item.classList.remove('highlighted');
            }
        });
    }

    function selectBarangForRow(rowId, barang) {
        const row = document.getElementById(`row_${rowId}`);
        if (!row || !barang) return;

        const hiddenIdInput = row.querySelector('.item-barang-id');
        const searchInput = row.querySelector('.item-barang-search');
        const lblSatuan = document.getElementById(`satuan_label_${rowId}`);
        const hint = row.querySelector('.row-barang-hint');
        const inpHarga = document.getElementById(`harga_${rowId}`);

        if (hiddenIdInput) hiddenIdInput.value = barang.barang_id;
        if (searchInput) {
            searchInput.value = barang.barang_cd ? `${barang.barang_nm} (${barang.barang_cd})` : barang.barang_nm;
            searchInput.classList.remove('is-invalid');
        }

        const satuan = barang.satuan_dasar?.satuan_nm || barang.satuan_dasar?.satuan_cd || '-';
        if (lblSatuan) lblSatuan.textContent = satuan;

        if (hint) {
            if (barang.barang_cd) {
                hint.innerHTML = `<span style="font-family: monospace; font-weight: 600; color: #0284c7;">${escapeHtml(barang.barang_cd)}</span>`;
                hint.style.display = 'block';
            } else {
                hint.style.display = 'none';
            }
        }

        if (inpHarga) {
            inpHarga.value = parseFloat(barang.harga_beli_standar || 0);
        }

        updateBatchDropdownForRow(rowId);
        calculateSubtotal(rowId);
        evaluateRowReturnPolicy(row);
        renderDynamicReasonChips();
        scheduleDraftSave();
    }

    function initBarangCombobox(row, rowId) {
        if (!row) return;
        const searchInput = row.querySelector('.item-barang-search');
        const toggleBtn = row.querySelector('.barang-combobox-toggle');
        const hiddenIdInput = row.querySelector('.item-barang-id');
        if (!searchInput) return;

        searchInput.addEventListener('focus', function () {
            openBarangCombobox(this, rowId, false);
        });

        searchInput.addEventListener('input', function () {
            const selected = hiddenIdInput ? findBarangById(hiddenIdInput.value) : null;
            if (selected) {
                const formatted = `${selected.barang_nm} (${selected.barang_cd})`;
                if (this.value.trim() !== formatted && hiddenIdInput) {
                    hiddenIdInput.value = '';
                    const lblSatuan = document.getElementById(`satuan_label_${rowId}`);
                    if (lblSatuan) lblSatuan.textContent = '-';
                    const hint = row.querySelector('.row-barang-hint');
                    if (hint) hint.style.display = 'none';
                }
            }
            activeComboboxInput = this;
            activeComboboxRow = row;
            activeComboboxRowId = rowId;
            renderBarangComboboxList(this.value, hiddenIdInput?.value || '');
        });

        searchInput.addEventListener('keydown', function (e) {
            const dropdown = document.getElementById('barangComboboxDropdown');
            const isOpen = dropdown && dropdown.style.display === 'block';

            if (e.key === 'ArrowDown') {
                e.preventDefault();
                if (!isOpen) {
                    openBarangCombobox(this, rowId, false);
                    return;
                }
                if (comboboxItems.length > 0) {
                    highlightedBarangIndex = (highlightedBarangIndex + 1) % comboboxItems.length;
                    updateHighlightedBarangItem();
                }
            } else if (e.key === 'ArrowUp') {
                e.preventDefault();
                if (!isOpen) {
                    openBarangCombobox(this, rowId, false);
                    return;
                }
                if (comboboxItems.length > 0) {
                    highlightedBarangIndex = (highlightedBarangIndex - 1 + comboboxItems.length) % comboboxItems.length;
                    updateHighlightedBarangItem();
                }
            } else if (e.key === 'Enter') {
                if (isOpen && comboboxItems.length > 0) {
                    e.preventDefault();
                    const chosenIdx = highlightedBarangIndex >= 0 ? highlightedBarangIndex : 0;
                    const chosen = comboboxItems[chosenIdx];
                    if (chosen) {
                        selectBarangForRow(rowId, chosen);
                        closeBarangCombobox();
                        const qtyInput = document.getElementById(`qty_${rowId}`);
                        if (qtyInput) {
                            qtyInput.focus();
                            qtyInput.select();
                        }
                    }
                }
            } else if (e.key === 'Escape') {
                if (isOpen) {
                    e.preventDefault();
                    closeBarangCombobox();
                }
            }
        });

        searchInput.addEventListener('blur', function () {
            setTimeout(() => {
                if (activeComboboxInput === searchInput) {
                    closeBarangCombobox();
                }
                const selected = hiddenIdInput ? findBarangById(hiddenIdInput.value) : null;
                if (selected) {
                    searchInput.value = selected.barang_cd ? `${selected.barang_nm} (${selected.barang_cd})` : selected.barang_nm;
                } else if (!hiddenIdInput || !hiddenIdInput.value) {
                    searchInput.value = '';
                }
            }, 150);
        });

        if (toggleBtn) {
            toggleBtn.addEventListener('mousedown', function (e) {
                e.preventDefault();
                const dropdown = document.getElementById('barangComboboxDropdown');
                const isOpenForThis = dropdown && dropdown.style.display === 'block' && activeComboboxInput === searchInput;
                if (isOpenForThis) {
                    closeBarangCombobox();
                } else {
                    searchInput.focus();
                    openBarangCombobox(searchInput, rowId, true);
                }
            });
        }
    }

    function addRowWithBarang(barangId, defaultHarga = 0, defaultSatuan = '', preselectBatchNo = '', preselectGradeCd = '', options = {}) {
        const tbody = document.getElementById('itemTableBody');
        if (!tbody) return null;
        const rowId = rowCounter++;

        const selectedBarang = barangId ? findBarangById(barangId) : null;
        const initialText = selectedBarang
            ? (selectedBarang.barang_cd ? `${selectedBarang.barang_nm} (${selectedBarang.barang_cd})` : selectedBarang.barang_nm)
            : '';
        const initialSatuan = selectedBarang
            ? (selectedBarang.satuan_dasar?.satuan_nm || selectedBarang.satuan_dasar?.satuan_cd || defaultSatuan || '-')
            : (defaultSatuan || '-');
        const initialCode = selectedBarang?.barang_cd || '';

        const itemPpnPersen = options.ppn_persen !== undefined && options.ppn_persen !== null && options.ppn_persen !== ''
            ? (parseFloat(options.ppn_persen) || 0)
            : currentPpnPersen;
        const itemPphPersen = options.pph_persen !== undefined && options.pph_persen !== null && options.pph_persen !== ''
            ? (parseFloat(options.pph_persen) || 0)
            : currentPphPersen;
        const itemPphJenis = options.pph_jenis !== undefined && options.pph_jenis !== null
            ? String(options.pph_jenis || '')
            : currentPphJenis;

        const tr = document.createElement('tr');
        tr.id = `row_${rowId}`;
        tr.dataset.lockedPo = '1';
        tr.innerHTML = `
            <td style="text-align: center; color: #64748b; font-size: 0.775rem; font-weight: 700; background: #f8fafc;">
                ${tbody.children.length + 1}
            </td>
            <td>
                <div class="barang-combobox" data-combobox>
                    <input type="hidden" name="items[${rowId}][barang_id]" class="item-barang-id" value="${barangId || ''}">
                    <input type="hidden" name="items[${rowId}][grade_cd]" id="grade_input_${rowId}" value="${escapeHtml(preselectGradeCd || '')}">
                    <input type="hidden" name="items[${rowId}][ppn_persen]" id="ppn_persen_${rowId}" class="item-ppn-persen" value="${itemPpnPersen}">
                    <input type="hidden" name="items[${rowId}][pph_persen]" id="pph_persen_${rowId}" class="item-pph-persen" value="${itemPphPersen}">
                    <input type="hidden" name="items[${rowId}][pph_jenis]" id="pph_jenis_${rowId}" class="item-pph-jenis" value="${escapeHtml(itemPphJenis)}">
                    <div class="barang-combobox-input-wrap">
                        <input type="text" class="form-control item-barang-search" value="${escapeHtml(initialText)}" placeholder="Cari nama atau kode barang..." autocomplete="off">
                        <button type="button" class="barang-combobox-toggle" tabindex="-1" aria-label="Buka daftar barang">
                            <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                        </button>
                    </div>
                    <div class="row-barang-hint" style="font-size: 0.68rem; margin-top: 2px; color: #64748b; ${initialCode ? 'display: block;' : 'display: none;'}">
                        ${initialCode ? `<span style="font-family: monospace; font-weight: 600; color: #0284c7;">${escapeHtml(initialCode)}</span>` : ''}
                    </div>
                    <div id="policy_info_${rowId}" class="retur-policy-wrap"></div>
                </div>
            </td>
            <td>
                <select name="items[${rowId}][batch_no]" id="batch_select_${rowId}" class="form-control batch-select" data-row-id="${rowId}" onchange="onBatchSelected(${rowId})" required>
                    <option value="">-- Pilih Batch --</option>
                </select>
                <div id="batch_info_${rowId}" class="rt-batch-info"></div>
            </td>
            <td>
                <input type="number" step="0.0001" min="0.0001" name="items[${rowId}][retur_qty]" id="qty_${rowId}" class="form-control item-qty" placeholder="0" oninput="calculateSubtotal(${rowId})" required style="font-weight: 700; color: #0f172a; text-align: right;">
                <div id="qty_warning_${rowId}" class="rt-qty-warning"></div>
            </td>
            <td style="font-size: 0.8rem; color: #475569; text-align: center; font-weight: 600;">
                <span id="satuan_label_${rowId}">${escapeHtml(initialSatuan)}</span>
            </td>
            <td>
                <input type="number" step="0.01" min="0" name="items[${rowId}][harga_satuan]" id="harga_${rowId}" value="${defaultHarga}" class="form-control" placeholder="0" oninput="calculateSubtotal(${rowId})" style="text-align: right; font-family: monospace;">
            </td>
            <td style="text-align: right; font-weight: 700; color: #0f172a; font-size: 0.85rem; vertical-align: middle; font-family: monospace;">
                <span id="subtotal_text_${rowId}">Rp 0</span>
            </td>
            <td style="text-align: center; vertical-align: middle;">
                <button type="button" class="btn btn-secondary btn-sm" onclick="removeRow(${rowId})" style="color: #dc2626; padding: 0.2rem 0.45rem; font-size: 0.75rem; border: 1px solid #cbd5e1; border-radius: 4px; background: #ffffff;" title="Hapus Baris">
                    &times;
                </button>
            </td>
        `;

        tbody.appendChild(tr);
        initBarangCombobox(tr, rowId);
        updateBatchDropdownForRow(rowId, preselectBatchNo ? [preselectBatchNo] : [], preselectGradeCd || '');
        evaluateRowReturnPolicy(tr);
        updateTotals();
        renderDynamicReasonChips();

        if (!options.skipFocus) {
            setTimeout(() => {
                if (barangId) {
                    document.getElementById(`qty_${rowId}`)?.focus();
                } else {
                    tr.querySelector('.item-barang-search')?.focus();
                }
            }, 50);
        }

        return rowId;
    }

    window.addRow = function () {
        const rowId = addRowWithBarang(null);
        scheduleDraftSave();
        return rowId;
    };

    function applyDraftItemsToLoadedRows(savedItems) {
        if (!Array.isArray(savedItems) || savedItems.length === 0) return;

        const usedIndices = new Set();
        const tbody = document.getElementById('itemTableBody');
        if (!tbody) return;

        const existingRows = Array.from(tbody.querySelectorAll('tr')).filter(tr => tr.dataset.infoRow !== '1');
        existingRows.forEach(function (tr) {
            const rowId = tr.id.replace('row_', '');
            const rowBarangId = tr.querySelector('.item-barang-id')?.value || '';
            const rowPodtlId = tr.querySelector(`input[name="items[${rowId}][podtl_id]"]`)?.value || '';
            const batchSelect = document.getElementById(`batch_select_${rowId}`);
            const rowBatchVal = batchSelect ? batchSelect.value : '';

            let matchIdx = -1;
            for (let i = 0; i < savedItems.length; i++) {
                if (usedIndices.has(i)) continue;
                const item = savedItems[i];
                if (rowPodtlId && item.podtl_id && String(item.podtl_id) === String(rowPodtlId)) {
                    matchIdx = i;
                    break;
                }
                if (rowBarangId && item.barang_id && String(item.barang_id) === String(rowBarangId)) {
                    if (!item.batch_no || !rowBatchVal || item.batch_no === rowBatchVal) {
                        matchIdx = i;
                        break;
                    }
                }
            }

            if (matchIdx !== -1) {
                usedIndices.add(matchIdx);
                const saved = savedItems[matchIdx];
                const podtlInput = tr.querySelector(`input[name="items[${rowId}][podtl_id]"]`);
                if (podtlInput && saved.podtl_id !== undefined && saved.podtl_id !== '') {
                    podtlInput.value = saved.podtl_id;
                }
                if (saved.batch_no && batchSelect) {
                    const hasOpt = Array.from(batchSelect.options).some(opt => opt.value === saved.batch_no);
                    if (hasOpt) {
                        batchSelect.value = saved.batch_no;
                        onBatchSelected(rowId);
                    }
                }
                const gradeEl = document.getElementById(`grade_input_${rowId}`);
                if (gradeEl && saved.grade_cd !== undefined && saved.grade_cd !== '') {
                    gradeEl.value = saved.grade_cd;
                }
                const isLockedRow = tr.dataset.lockedGrn === '1' || tr.dataset.lockedPo === '1';
                const qtyEl = document.getElementById(`qty_${rowId}`);
                if (qtyEl && saved.retur_qty !== undefined && saved.retur_qty !== '') {
                    qtyEl.value = saved.retur_qty;
                }
                if (!isLockedRow) {
                    const hargaEl = document.getElementById(`harga_${rowId}`);
                    if (hargaEl && saved.harga_satuan !== undefined && saved.harga_satuan !== '') {
                        hargaEl.value = saved.harga_satuan;
                    }
                    const ppnEl = document.getElementById(`ppn_persen_${rowId}`);
                    if (ppnEl && saved.ppn_persen !== undefined && saved.ppn_persen !== '') {
                        ppnEl.value = saved.ppn_persen;
                    }
                    const pphEl = document.getElementById(`pph_persen_${rowId}`);
                    if (pphEl && saved.pph_persen !== undefined && saved.pph_persen !== '') {
                        pphEl.value = saved.pph_persen;
                    }
                    const pphJenisEl = document.getElementById(`pph_jenis_${rowId}`);
                    if (pphJenisEl && saved.pph_jenis !== undefined && saved.pph_jenis !== '') {
                        pphJenisEl.value = saved.pph_jenis;
                    }
                }
                calculateSubtotal(rowId);
            }
        });

        const remainingItems = savedItems.filter(function (item, idx) {
            if (usedIndices.has(idx)) return false;
            return Boolean(
                item.barang_id
                || item.batch_no
                || item.retur_qty
            );
        });

        if (remainingItems.length > 0 && existingRows.length === 0) {
            tbody.innerHTML = '';
            remainingItems.forEach(function (item) {
                const rowId = addRowWithBarang(
                    item.barang_id || null,
                    item.harga_satuan !== undefined && item.harga_satuan !== '' ? item.harga_satuan : 0,
                    '',
                    item.batch_no || '',
                    item.grade_cd || '',
                    { skipFocus: true }
                );
                if (rowId !== null) {
                    const podtlInput = document.querySelector(`#row_${rowId} input[name="items[${rowId}][podtl_id]"]`);
                    if (podtlInput && item.podtl_id !== undefined && item.podtl_id !== '') {
                        podtlInput.value = item.podtl_id;
                    }
                    const gradeEl = document.getElementById(`grade_input_${rowId}`);
                    if (gradeEl && item.grade_cd !== undefined && item.grade_cd !== '') {
                        gradeEl.value = item.grade_cd;
                    }
                    const qtyEl = document.getElementById(`qty_${rowId}`);
                    if (qtyEl && item.retur_qty !== undefined && item.retur_qty !== '') {
                        qtyEl.value = item.retur_qty;
                    }
                    const hargaEl = document.getElementById(`harga_${rowId}`);
                    if (hargaEl && item.harga_satuan !== undefined && item.harga_satuan !== '') {
                        hargaEl.value = item.harga_satuan;
                    }
                    calculateSubtotal(rowId);
                }
            });
        }
    }

    async function restoreReturDraft(draft) {
        if (!draft || typeof draft !== 'object') return;
        isRestoringDraft = true;

        try {
            const sourceRadio = document.querySelector(`input[name="source_type"][value="${draft.source_type === 'NON_PO' ? 'NON_PO' : 'PO'}"]`);
            if (sourceRadio) sourceRadio.checked = true;
            onSourceTypeChanged();

            const tindakanVal = ['REPLACE', 'CREDIT_NOTE', 'REFUND_TUNAI'].includes(draft.tindakan_cd) ? draft.tindakan_cd : 'REPLACE';
            const tindakanRadio = document.querySelector(`input[name="tindakan_cd"][value="${tindakanVal}"]`);
            if (tindakanRadio) tindakanRadio.checked = true;
            onTindakanChanged();

            const toggleEl = document.getElementById('toggleSupplierStockOnly');
            if (toggleEl && typeof draft.toggle_supplier_stock_only === 'boolean') {
                toggleEl.checked = draft.toggle_supplier_stock_only;
            }

            const gudangSelect = document.getElementById('gudang_id');
            if (gudangSelect && gudangSelect.tagName === 'SELECT' && draft.gudang_id) {
                const hasOpt = Array.from(gudangSelect.options).some(opt => String(opt.value) === String(draft.gudang_id));
                if (hasOpt) gudangSelect.value = String(draft.gudang_id);
            }

            if (draft.supplier_id) {
                selectSupplier(draft.supplier_id, { preservePo: true, skipFetch: true });
            }

            await Promise.all([
                fetchBatchesForGudangAndSupplier(),
                fetchNonPoGrnsForSupplier(),
                fetchSupplierSummaryForGudang()
            ]);

            if (draft.source_type !== 'NON_PO' && draft.po_id) {
                const poSelect = document.getElementById('poSelect');
                if (poSelect) {
                    const hasPoOpt = Array.from(poSelect.options).some(opt => String(opt.value) === String(draft.po_id) && !opt.disabled);
                    if (hasPoOpt) {
                        poSelect.value = String(draft.po_id);
                        await window.onPoSelected();

                        const terimaSelect = document.getElementById('terimaSelect');
                        if (draft.terima_id && terimaSelect) {
                            const hasGrnOpt = Array.from(terimaSelect.options).some(opt => String(opt.value) === String(draft.terima_id));
                            if (hasGrnOpt && String(terimaSelect.value) !== String(draft.terima_id)) {
                                terimaSelect.value = String(draft.terima_id);
                                await loadGrnDataToTable(draft.terima_id, { isPoMode: true });
                            }
                        }

                        applyDraftItemsToLoadedRows(draft.items);
                    }
                }
            } else if (draft.source_type === 'NON_PO' && draft.non_po_terima_id) {
                const nonPoGrnSelect = document.getElementById('nonPoGrnSelect');
                if (nonPoGrnSelect) {
                    const hasGrnOpt = Array.from(nonPoGrnSelect.options).some(opt => String(opt.value) === String(draft.non_po_terima_id));
                    if (hasGrnOpt) {
                        nonPoGrnSelect.value = String(draft.non_po_terima_id);
                        await loadGrnDataToTable(draft.non_po_terima_id, { isPoMode: false });
                        applyDraftItemsToLoadedRows(draft.items);
                    }
                }
            }

            const tbody = document.getElementById('itemTableBody');
            const hasPopulatedRows = tbody && Array.from(tbody.querySelectorAll('tr')).some(tr => tr.dataset.infoRow !== '1');
            if (!hasPopulatedRows) {
                if (tbody) tbody.innerHTML = '';
                if (Array.isArray(draft.items) && draft.items.length > 0) {
                    draft.items.forEach(function (item) {
                        const rowId = addRowWithBarang(
                            item.barang_id || null,
                            item.harga_satuan !== undefined && item.harga_satuan !== '' ? item.harga_satuan : 0,
                            '',
                            item.batch_no || '',
                            item.grade_cd || '',
                            { skipFocus: true }
                        );
                        if (rowId !== null) {
                            const podtlInput = document.querySelector(`#row_${rowId} input[name="items[${rowId}][podtl_id]"]`);
                            if (podtlInput && item.podtl_id !== undefined && item.podtl_id !== '') {
                                podtlInput.value = item.podtl_id;
                            }
                            const gradeEl = document.getElementById(`grade_input_${rowId}`);
                            if (gradeEl && item.grade_cd !== undefined && item.grade_cd !== '') {
                                gradeEl.value = item.grade_cd;
                            }
                            const qtyEl = document.getElementById(`qty_${rowId}`);
                            if (qtyEl && item.retur_qty !== undefined && item.retur_qty !== '') {
                                qtyEl.value = item.retur_qty;
                            }
                            const hargaEl = document.getElementById(`harga_${rowId}`);
                            if (hargaEl && item.harga_satuan !== undefined && item.harga_satuan !== '') {
                                hargaEl.value = item.harga_satuan;
                            }
                            calculateSubtotal(rowId);
                        }
                    });
                } else {
                    addRowWithBarang(null, 0, '', '', '', { skipFocus: true });
                }
            }

            const returTglEl = document.getElementById('retur_tgl');
            if (returTglEl && draft.retur_tgl) {
                returTglEl.value = draft.retur_tgl;
            }
            const sjInput = document.getElementById('suratjalan_supplier_no');
            if (sjInput && !sjInput.readOnly && typeof draft.suratjalan_supplier_no === 'string') {
                sjInput.value = draft.suratjalan_supplier_no;
            }
            const catatanEl = document.getElementById('alasan_txt');
            if (catatanEl && typeof draft.catatan === 'string') {
                catatanEl.value = draft.catatan;
            }
            renderDynamicReasonChips();

            const hasLockedSourceDoc = Boolean(
                (document.getElementById('poSelect')?.value)
                || (document.getElementById('nonPoGrnSelect')?.value)
            );
            if (!hasLockedSourceDoc && (draft.ppn_persen !== undefined || draft.pph_persen !== undefined || draft.pph_jenis !== undefined)) {
                syncTaxInputs(
                    draft.ppn_persen !== undefined ? draft.ppn_persen : currentPpnPersen,
                    draft.pph_persen !== undefined ? draft.pph_persen : currentPphPersen,
                    draft.pph_jenis !== undefined ? draft.pph_jenis : currentPphJenis
                );
            }

            renumberRows();
            updateTotals();
            setDraftUiVisibility({ badge: true, banner: true });
        } catch (err) {
            console.error('Error restoring retur draft:', err);
        } finally {
            isRestoringDraft = false;
        }
    }

    async function initEditMode(editData) {
        if (!editData || typeof editData !== 'object') return;
        isRestoringDraft = true;

        try {
            const sourceType = editData.source_type === 'NON_PO' ? 'NON_PO' : 'PO';
            const sourceRadio = document.querySelector(`input[name="source_type"][value="${sourceType}"]`);
            if (sourceRadio) sourceRadio.checked = true;
            onSourceTypeChanged();

            const tindakanVal = ['REPLACE', 'CREDIT_NOTE', 'REFUND_TUNAI'].includes(editData.tindakan_cd) ? editData.tindakan_cd : 'REPLACE';
            const tindakanRadio = document.querySelector(`input[name="tindakan_cd"][value="${tindakanVal}"]`);
            if (tindakanRadio) tindakanRadio.checked = true;
            onTindakanChanged();

            const gudangSelect = document.getElementById('gudang_id');
            if (gudangSelect && gudangSelect.tagName === 'SELECT' && editData.gudang_id) {
                const hasOpt = Array.from(gudangSelect.options).some(opt => String(opt.value) === String(editData.gudang_id));
                if (hasOpt) gudangSelect.value = String(editData.gudang_id);
            }

            if (editData.supplier_id) {
                selectSupplier(editData.supplier_id, { preservePo: true, skipFetch: true });
            }

            await Promise.all([
                fetchBatchesForGudangAndSupplier(),
                fetchNonPoGrnsForSupplier(),
                fetchSupplierSummaryForGudang()
            ]);

            if (sourceType === 'PO' && editData.po_id) {
                const poSelect = document.getElementById('poSelect');
                if (poSelect) {
                    const hasPoOpt = Array.from(poSelect.options).some(opt => String(opt.value) === String(editData.po_id) && !opt.disabled);
                    if (hasPoOpt) {
                        poSelect.value = String(editData.po_id);
                        await window.onPoSelected();

                        const terimaSelect = document.getElementById('terimaSelect');
                        if (editData.terima_id && terimaSelect) {
                            const hasGrnOpt = Array.from(terimaSelect.options).some(opt => String(opt.value) === String(editData.terima_id));
                            if (hasGrnOpt && String(terimaSelect.value) !== String(editData.terima_id)) {
                                terimaSelect.value = String(editData.terima_id);
                                await loadGrnDataToTable(editData.terima_id, { isPoMode: true });
                            }
                        }

                        applyDraftItemsToLoadedRows(editData.items);
                    }
                }
            } else if (sourceType === 'NON_PO' && editData.terima_id) {
                const nonPoGrnSelect = document.getElementById('nonPoGrnSelect');
                if (nonPoGrnSelect) {
                    const hasGrnOpt = Array.from(nonPoGrnSelect.options).some(opt => String(opt.value) === String(editData.terima_id));
                    if (hasGrnOpt) {
                        nonPoGrnSelect.value = String(editData.terima_id);
                        await loadGrnDataToTable(editData.terima_id, { isPoMode: false });
                        applyDraftItemsToLoadedRows(editData.items);
                    }
                }
            }

            const tbody = document.getElementById('itemTableBody');
            const hasPopulatedRows = tbody && Array.from(tbody.querySelectorAll('tr')).some(tr => tr.dataset.infoRow !== '1');
            if (!hasPopulatedRows) {
                if (tbody) tbody.innerHTML = '';
                if (Array.isArray(editData.items) && editData.items.length > 0) {
                    editData.items.forEach(function (item) {
                        const rowId = addRowWithBarang(
                            item.barang_id || null,
                            item.harga_satuan !== undefined && item.harga_satuan !== '' ? item.harga_satuan : 0,
                            '',
                            item.batch_no || '',
                            item.grade_cd || '',
                            { skipFocus: true }
                        );
                        if (rowId !== null) {
                            const podtlInput = document.querySelector(`#row_${rowId} input[name="items[${rowId}][podtl_id]"]`);
                            if (podtlInput && item.podtl_id !== undefined && item.podtl_id !== null && item.podtl_id !== '') {
                                podtlInput.value = item.podtl_id;
                            }
                            const gradeEl = document.getElementById(`grade_input_${rowId}`);
                            if (gradeEl && item.grade_cd !== undefined && item.grade_cd !== '') {
                                gradeEl.value = item.grade_cd;
                            }
                            const qtyEl = document.getElementById(`qty_${rowId}`);
                            if (qtyEl && item.retur_qty !== undefined && item.retur_qty !== '') {
                                qtyEl.value = item.retur_qty;
                            }
                            const hargaEl = document.getElementById(`harga_${rowId}`);
                            if (hargaEl && item.harga_satuan !== undefined && item.harga_satuan !== '') {
                                hargaEl.value = item.harga_satuan;
                            }
                            calculateSubtotal(rowId);
                        }
                    });
                } else {
                    addRowWithBarang(null, 0, '', '', '', { skipFocus: true });
                }
            }

            const returTglEl = document.getElementById('retur_tgl');
            if (returTglEl && editData.retur_tgl) {
                returTglEl.value = editData.retur_tgl;
            }
            const sjInput = document.getElementById('suratjalan_supplier_no');
            if (sjInput && !sjInput.readOnly && typeof editData.suratjalan_supplier_no === 'string') {
                sjInput.value = editData.suratjalan_supplier_no;
            }
            const catatanEl = document.getElementById('alasan_txt');
            if (catatanEl && typeof editData.alasan_txt === 'string') {
                catatanEl.value = editData.alasan_txt;
            }
            renderDynamicReasonChips();

            const hasLockedSourceDoc = Boolean(
                (document.getElementById('poSelect')?.value)
                || (document.getElementById('nonPoGrnSelect')?.value)
            );
            if (!hasLockedSourceDoc) {
                syncTaxInputs(
                    editData.ppn_persen !== undefined ? editData.ppn_persen : currentPpnPersen,
                    editData.pph_persen !== undefined ? editData.pph_persen : currentPphPersen,
                    editData.pph_jenis !== undefined ? editData.pph_jenis : currentPphJenis
                );
            }

            renumberRows();
            updateTotals();
            setDraftUiVisibility({ badge: false, banner: false });
        } catch (err) {
            console.error('Error initializing retur edit mode:', err);
        } finally {
            isRestoringDraft = false;
        }
    }

    window.resetReturPage = function (options = {}) {
        isRestoringDraft = true;
        try {
            clearReturDraftStorage();
            clearInvalidStates();
            closeBarangCombobox();

            const supDropdown = document.getElementById('supplier_dropdown_list');
            if (supDropdown) supDropdown.style.display = 'none';

            clearSelectedSupplier({ skipFocus: true, skipFetch: true });

            const poRadio = document.querySelector('input[name="source_type"][value="PO"]');
            if (poRadio) poRadio.checked = true;
            onSourceTypeChanged();

            const replaceRadio = document.querySelector('input[name="tindakan_cd"][value="REPLACE"]');
            if (replaceRadio) replaceRadio.checked = true;
            onTindakanChanged();

            const poSelect = document.getElementById('poSelect');
            if (poSelect) poSelect.value = '';

            const grnGroup = document.getElementById('grnSelectGroup');
            if (grnGroup) grnGroup.style.display = 'none';
            const terimaSelect = document.getElementById('terimaSelect');
            if (terimaSelect) terimaSelect.innerHTML = '<option value="">-- Semua GRN pada PO ini --</option>';

            const nonPoGrnSelect = document.getElementById('nonPoGrnSelect');
            if (nonPoGrnSelect) nonPoGrnSelect.innerHTML = '<option value="">-- Pilih Manual / Tanpa GRN --</option>';

            const sjInput = document.getElementById('suratjalan_supplier_no');
            if (sjInput) {
                sjInput.value = '';
                sjInput.readOnly = false;
                sjInput.classList.remove('is-locked-field');
            }
            setDocumentLockState(false);

            const catatanEl = document.getElementById('alasan_txt');
            if (catatanEl) catatanEl.value = '';

            const returTglEl = document.getElementById('retur_tgl');
            if (returTglEl) {
                returTglEl.value = (window.returConfig && window.returConfig.todayDate)
                    ? window.returConfig.todayDate
                    : new Date().toISOString().slice(0, 10);
            }

            const toggleEl = document.getElementById('toggleSupplierStockOnly');
            if (toggleEl) toggleEl.checked = true;

            currentPoData = null;
            currentLoadedGrnNo = '';
        currentLoadedGrnTerimaTglIso = '';
        currentLoadedGrnBatasReturIso = '';
            syncTaxInputs(0, 0, '');
            updateBillingStatusUI(null);

            const tbody = document.getElementById('itemTableBody');
            if (tbody) tbody.innerHTML = '';
            addRowWithBarang(null, 0, '', '', '', { skipFocus: true });
            updateTotals();

            fetchBatchesForGudangAndSupplier();
            fetchNonPoGrnsForSupplier();

            if (options && options.isDiscardDraft) {
                notifyToast('info', 'Draft Dibuang', 'Draft tersimpan dihapus dan formulir dikembalikan ke kondisi awal.');
            } else {
                notifyToast('info', 'Halaman Direset', 'Seluruh formulir dan tabel item retur telah dikembalikan ke kondisi awal.');
            }
        } finally {
            isRestoringDraft = false;
        }
    };

    window.discardReturDraft = function () {
        window.resetReturPage({ isDiscardDraft: true });
    };

    window.resetItemsTable = window.resetReturPage;

    window.removeRow = function (rowId) {
        const row = document.getElementById(`row_${rowId}`);
        if (row) {
            row.remove();
            if (draft.ppn_persen !== undefined || draft.pph_persen !== undefined || draft.pph_jenis !== undefined) {
                syncTaxInputs(
                    draft.ppn_persen !== undefined ? draft.ppn_persen : currentPpnPersen,
                    draft.pph_persen !== undefined ? draft.pph_persen : currentPphPersen,
                    draft.pph_jenis !== undefined ? draft.pph_jenis : currentPphJenis
                );
            }

            renumberRows();
            updateTotals();
            renderDynamicReasonChips();
            evaluateAllRowQtyWarnings();
            scheduleDraftSave();
        }
    };

    function renumberRows() {
        const rows = document.querySelectorAll('#itemTableBody tr');
        rows.forEach((tr, idx) => {
            const firstCell = tr.cells[0];
            if (firstCell) {
                firstCell.textContent = idx + 1;
            }
        });
    }

    function updateBatchDropdownForRow(rowId, preferredBatches = [], preferredGradeCd = '') {
        const tr = document.getElementById(`row_${rowId}`);
        if (!tr || tr.dataset.lockedGrn === '1' || tr.dataset.infoRow === '1') return;

        const hiddenBarang = tr.querySelector(`input[type="hidden"][name="items[${rowId}][barang_id]"]`);
        const barangSelect = tr.querySelector('.barang-select');
        const barangId = hiddenBarang
            ? parseInt(hiddenBarang.value, 10)
            : (barangSelect ? parseInt(barangSelect.value, 10) : 0);

        const batchSelect = document.getElementById(`batch_select_${rowId}`);
        const batchInfo = document.getElementById(`batch_info_${rowId}`);
        const gradeInput = document.getElementById(`grade_input_${rowId}`);
        if (!batchSelect) return;

        const prevSelectedBatch = batchSelect.value;
        const prevSelectedGrade = gradeInput ? gradeInput.value : '';
        batchSelect.innerHTML = '<option value="">-- Pilih Batch --</option>';
        if (batchInfo) batchInfo.innerHTML = '';
        if (gradeInput && !preferredGradeCd) gradeInput.value = '';

        if (!barangId) {
            batchSelect.innerHTML = '<option value="">-- Pilih Barang Dahulu --</option>';
            return;
        }

        const sourceType = getSelectedSourceType();
        const filterSupplierOnly = isSupplierStockOnlyActive();
        const selectedSupplierId = getSelectedSupplierId();
        const selectedPoId = document.getElementById('poSelect')?.value || '';
        const selectedTerimaId = document.getElementById('terimaSelect')?.value || '';
        const selectedNonPoTerimaId = document.getElementById('nonPoGrnSelect')?.value || '';
        let filtered = availableBatches.filter(b => b.barang_id === barangId);

        if (sourceType === 'NON_PO') {
            filtered = filtered.filter(b => {
                const refs = Array.isArray(b.grn_refs) ? b.grn_refs : [];
                if (selectedNonPoTerimaId) {
                    if (refs.length > 0) {
                        return refs.some(r => Number(r.terima_id) === Number(selectedNonPoTerimaId));
                    }
                    return b.terima_id !== null && b.terima_id !== undefined && Number(b.terima_id) === Number(selectedNonPoTerimaId);
                }
                if (filterSupplierOnly) {
                    if (refs.length > 0) {
                        return refs.some(r => r.is_non_po && selectedSupplierId && Number(r.supplier_id) === Number(selectedSupplierId));
                    }
                    return b.is_supplier_match === true && b.is_non_po === true;
                }
                if (refs.length > 0) {
                    return refs.some(r => r.is_non_po);
                }
                return b.is_non_po === true || !b.has_grn_history;
            });
        } else {
            filtered = filtered.filter(b => {
                const refs = Array.isArray(b.grn_refs) ? b.grn_refs : [];
                if (selectedPoId) {
                    if (refs.length > 0) {
                        return refs.some(r => {
                            const matchPo = Number(r.po_id) === Number(selectedPoId);
                            if (!matchPo) return false;
                            if (selectedTerimaId) {
                                return Number(r.terima_id) === Number(selectedTerimaId);
                            }
                            return true;
                        });
                    }
                    const matchPoFlat = b.po_id !== null && b.po_id !== undefined && Number(b.po_id) === Number(selectedPoId);
                    if (!matchPoFlat) return false;
                    if (selectedTerimaId) {
                        return b.terima_id !== null && b.terima_id !== undefined && Number(b.terima_id) === Number(selectedTerimaId);
                    }
                    return true;
                }
                if (refs.length > 0) {
                    return refs.some(r => !r.is_non_po);
                }
                return b.is_non_po !== true;
            });
        }

        if (filtered.length === 0) {
            if (sourceType === 'NON_PO' && filterSupplierOnly) {
                batchSelect.innerHTML = '<option value="">Tidak ada batch Non-PO milik supplier (0 batch)</option>';
                if (batchInfo) {
                    batchInfo.innerHTML = '<span style="color: #b45309;">Tidak ada batch Non-PO dari supplier ini. Matikan filter "Hanya stok Non-PO milik supplier" untuk melihat stok Non-PO / tanpa GRN.</span>';
                }
            } else if (sourceType === 'PO' && selectedPoId) {
                batchSelect.innerHTML = '<option value="">Tidak ada batch untuk PO terpilih (0 batch)</option>';
                if (batchInfo) {
                    batchInfo.innerHTML = `<span style="color: #dc2626;">Tidak ada saldo batch aktif yang berasal dari PO${selectedTerimaId ? ' / GRN' : ''} terpilih.</span>`;
                }
            } else {
                batchSelect.innerHTML = '<option value="">Stok Kosong (0 batch)</option>';
                if (batchInfo) {
                    batchInfo.innerHTML = '<span style="color: #dc2626;">Tidak ada saldo batch yang sesuai di gudang ini.</span>';
                }
            }
            return;
        }

        // Urutkan: preferredBatches dulu, lalu batch milik supplier terpilih di urutan atas
        filtered = filtered.slice().sort((a, b) => {
            const aPref = Array.isArray(preferredBatches) && preferredBatches.includes(a.batch_no) ? 1 : 0;
            const bPref = Array.isArray(preferredBatches) && preferredBatches.includes(b.batch_no) ? 1 : 0;
            if (aPref !== bPref) return bPref - aPref;

            const aMatch = a.is_supplier_match ? 1 : 0;
            const bMatch = b.is_supplier_match ? 1 : 0;
            if (aMatch !== bMatch) return bMatch - aMatch;

            return 0;
        });

        let autoSelectedBatch = null;
        let autoSelectedGrade = '';

        const poMaxAttr = batchSelect.getAttribute('data-po-max');
        const poMax = (poMaxAttr !== null && poMaxAttr !== '' && !isNaN(parseFloat(poMaxAttr)))
            ? parseFloat(poMaxAttr)
            : null;

        filtered.forEach(b => {
            const exp = b.expired_tgl ? ` (Exp: ${b.expired_tgl})` : '';
            const gradeCd = b.grade_cd ? String(b.grade_cd).trim() : '';
            const gradeLabel = gradeCd ? ` &bull; Grade ${escapeHtml(gradeCd)}` : '';
            const isPreferred = Array.isArray(preferredBatches) && preferredBatches.includes(b.batch_no)
                && (!preferredGradeCd || gradeCd.toUpperCase() === preferredGradeCd.toUpperCase());
            const isSupMatch = b.is_supplier_match === true;
            const hargaBeli = parseFloat(b.harga_beli || b.harga_satuan || 0);
            const stokBatch = parseFloat(b.sisa_qty || 0);
            const stokFmt = formatQtyDisplay(stokBatch);
            const satuanEsc = escapeHtml(b.satuan || '');
            const satuanPart = satuanEsc ? ` ${satuanEsc}` : '';

            if (isPreferred && !autoSelectedBatch) {
                autoSelectedBatch = b.batch_no;
                autoSelectedGrade = gradeCd;
            }

            let batasReturLabel = '';
            if (b.tgl_batas_retur) {
                const bMs = parseIsoDateUtcMs(b.tgl_batas_retur);
                const rMs = parseIsoDateUtcMs(document.getElementById('retur_tgl')?.value || '');
                if (bMs !== null) {
                    if (rMs !== null && rMs > bMs) {
                        batasReturLabel = ' [Lewat Batas Retur]';
                    } else {
                        batasReturLabel = ` [Batas Retur: ${formatUtcMsToId(bMs)}]`;
                    }
                }
            }

            let optionLabel = '';
            if (poMax !== null) {
                const effectiveOptMax = Math.min(stokBatch, poMax);
                optionLabel = `${escapeHtml(b.batch_no)}${gradeLabel} [Bisa Retur: ${formatQtyDisplay(effectiveOptMax)}${satuanPart} | Stok Gudang: ${stokFmt}${satuanPart}]${exp}${batasReturLabel}`;
            } else {
                const refGrn = b.terima_no ? escapeHtml(b.terima_no) : (isSupMatch ? 'Stok Supplier' : 'Non-PO');
                optionLabel = `${escapeHtml(b.batch_no)}${gradeLabel} [${refGrn} &bull; Stok Gudang: ${stokFmt}${satuanPart}]${exp}${batasReturLabel}`;
            }

            batchSelect.innerHTML += `
                <option value="${escapeHtml(b.batch_no)}"
                        data-sisa="${stokBatch}"
                        data-harga="${hargaBeli}"
                        data-exp="${b.expired_tgl || '-'}"
                        data-terima-no="${escapeHtml(b.terima_no || '')}"
                        data-terima-tgl-iso="${escapeHtml(b.terima_tgl_iso || '')}"
                        data-tgl-batas-retur="${escapeHtml(b.tgl_batas_retur || '')}"
                        data-grade="${escapeHtml(gradeCd)}"
                        data-satuan="${satuanEsc}"
                        ${isPreferred || isSupMatch ? 'style="font-weight: 700; color: #0f172a;"' : ''}>
                    ${optionLabel}
                </option>
            `;
        });

        const selectBatchOption = (targetBatch, targetGrade = '') => {
            for (let i = 0; i < batchSelect.options.length; i++) {
                const opt = batchSelect.options[i];
                if (opt.value !== targetBatch) continue;
                const optGrade = opt.getAttribute('data-grade') || '';
                if (!targetGrade || optGrade.toUpperCase() === targetGrade.toUpperCase()) {
                    batchSelect.selectedIndex = i;
                    return true;
                }
            }
            return false;
        };

        if (autoSelectedBatch) {
            if (!selectBatchOption(autoSelectedBatch, autoSelectedGrade)) {
                batchSelect.value = autoSelectedBatch;
            }
            onBatchSelected(rowId);
        } else if (prevSelectedBatch && filtered.some(b => b.batch_no === prevSelectedBatch)) {
            if (!selectBatchOption(prevSelectedBatch, prevSelectedGrade)) {
                batchSelect.value = prevSelectedBatch;
            }
            onBatchSelected(rowId);
        } else if (filtered.length === 1) {
            batchSelect.selectedIndex = 1;
            onBatchSelected(rowId);
        }
    }

    window.onBatchSelected = function (rowId) {
        const batchSelect = document.getElementById(`batch_select_${rowId}`);
        if (!batchSelect) return;
        const selectedOpt = batchSelect.options[batchSelect.selectedIndex];
        const batchInfo = document.getElementById(`batch_info_${rowId}`);
        const qtyInput = document.getElementById(`qty_${rowId}`);
        const hargaInput = document.getElementById(`harga_${rowId}`);
        const gradeInput = document.getElementById(`grade_input_${rowId}`);
        const grnMaxAttr = batchSelect.getAttribute('data-grn-max');
        const poMaxAttr = batchSelect.getAttribute('data-po-max');
        const docMasukAttr = batchSelect.getAttribute('data-doc-masuk');
        const docTypeAttr = batchSelect.getAttribute('data-doc-type') || '';

        let docMax = null;
        let docType = docTypeAttr;
        if (grnMaxAttr !== null && grnMaxAttr !== '' && !isNaN(parseFloat(grnMaxAttr))) {
            docMax = parseFloat(grnMaxAttr);
            if (!docType) docType = 'GRN';
        } else if (poMaxAttr !== null && poMaxAttr !== '' && !isNaN(parseFloat(poMaxAttr))) {
            docMax = parseFloat(poMaxAttr);
            if (!docType) docType = 'PO';
        }
        const docMasuk = (docMasukAttr !== null && docMasukAttr !== '' && !isNaN(parseFloat(docMasukAttr)))
            ? parseFloat(docMasukAttr)
            : docMax;

        if (selectedOpt && selectedOpt.value) {
            const sisa = parseFloat(selectedOpt.getAttribute('data-sisa') || 0);
            const harga = parseFloat(selectedOpt.getAttribute('data-harga') || 0);
            const terimaNo = selectedOpt.getAttribute('data-terima-no') || '';
            const batchTerimaTglIso = selectedOpt.getAttribute('data-terima-tgl-iso') || '';
            const batchBatasReturIso = selectedOpt.getAttribute('data-tgl-batas-retur') || '';
            const gradeCd = selectedOpt.getAttribute('data-grade') || '';
            const trRow = document.getElementById(`row_${rowId}`);
            if (trRow) {
                trRow.dataset.batchTerimaTgl = batchTerimaTglIso;
                trRow.dataset.batchBatasRetur = batchBatasReturIso;
            }
            const effectiveMax = (docMax !== null && !isNaN(docMax)) ? Math.min(sisa, docMax) : sisa;

            if (gradeInput) {
                gradeInput.value = gradeCd;
            }

            if (qtyInput) {
                qtyInput.max = effectiveMax;
                qtyInput.placeholder = `Maks: ${formatQtyDisplay(effectiveMax)}`;
            }

            if (hargaInput && harga > 0 && (!hargaInput.value || parseFloat(hargaInput.value) === 0)) {
                hargaInput.value = harga;
            }

            if (batchInfo) {
                const stokFmt = formatQtyDisplay(sisa);
                if (docMax !== null && !isNaN(docMax)) {
                    const docLabel = docType === 'PO' ? 'PO' : 'GRN';
                    const masukFmt = formatQtyDisplay(docMasuk);
                    const docMaxFmt = formatQtyDisplay(docMax);
                    let noteHtml = '';
                    if (sisa > effectiveMax) {
                        noteHtml = '<span class="rt-batch-info-note">Batas retur mengikuti sisa penerimaan GRN/PO</span>';
                    } else if (sisa < docMax) {
                        noteHtml = '<span class="rt-batch-info-note is-stock-limited">Batas retur mengikuti sisa stok fisik di gudang</span>';
                    }
                    batchInfo.innerHTML = `<span class="rt-batch-info-main">Masuk ${docLabel}: ${masukFmt} | Sisa Bisa Diretur: ${docMaxFmt} | Stok Gudang: ${stokFmt}</span>${noteHtml}`;
                } else {
                    const gradeText = gradeCd ? `Grade ${escapeHtml(gradeCd)} | ` : '';
                    const refText = terimaNo ? ` | Ref: ${escapeHtml(terimaNo)}` : '';
                    batchInfo.innerHTML = `<span class="rt-batch-info-main">${gradeText}Stok Batch Gudang: ${stokFmt} | Maks. Retur: ${stokFmt}${refText}</span>`;
                }
            }
            calculateSubtotal(rowId);
            evaluateRowReturnPolicy(document.getElementById(`row_${rowId}`));
        } else {
            const trRow = document.getElementById(`row_${rowId}`);
            if (trRow) {
                trRow.dataset.batchTerimaTgl = '';
                trRow.dataset.batchBatasRetur = '';
                evaluateRowReturnPolicy(trRow);
            }
            if (gradeInput) {
                gradeInput.value = '';
            }
            if (qtyInput) {
                if (docMax !== null && !isNaN(docMax)) {
                    qtyInput.max = docMax;
                    qtyInput.placeholder = `Maks: ${formatQtyDisplay(docMax)}`;
                } else {
                    qtyInput.removeAttribute('max');
                    qtyInput.placeholder = '0';
                }
            }
            if (batchInfo) batchInfo.innerHTML = '';
            evaluateAllRowQtyWarnings();
        }
    };

    window.calculateSubtotal = function (rowId) {
        const qtyInput = document.getElementById(`qty_${rowId}`);
        const qty = parseFloat(qtyInput?.value || 0);
        const harga = parseFloat(document.getElementById(`harga_${rowId}`)?.value || 0);

        const subtotal = qty * harga;
        const subtotalText = document.getElementById(`subtotal_text_${rowId}`);
        if (subtotalText) {
            subtotalText.textContent = formatRupiah(subtotal);
        }

        evaluateAllRowQtyWarnings();
        updateTotals();
    };

    function updateTotals() {
        const tbody = document.getElementById('itemTableBody');
        const rowCount = tbody ? tbody.children.length : 0;
        let totalItems = 0;
        let totalQty = 0;
        let totalDpp = 0;
        let ppnNominal = 0;
        let pphNominal = 0;
        const pphJenisSet = new Set();

        document.querySelectorAll('#itemTableBody tr').forEach(tr => {
            if (tr.dataset.infoRow === '1') return;
            const rowId = tr.id.replace('row_', '');
            const qty = parseFloat(document.getElementById(`qty_${rowId}`)?.value || 0);
            const harga = parseFloat(document.getElementById(`harga_${rowId}`)?.value || 0);

            if (qty > 0) {
                totalItems++;
                totalQty += qty;
                const dppItem = Math.round(qty * harga * 100) / 100;
                const ppnEl = document.getElementById(`ppn_persen_${rowId}`);
                const pphEl = document.getElementById(`pph_persen_${rowId}`);
                const pphJenisEl = document.getElementById(`pph_jenis_${rowId}`);

                const itemPpnPersen = ppnEl && ppnEl.value !== '' ? (parseFloat(ppnEl.value) || 0) : currentPpnPersen;
                const itemPphPersen = pphEl && pphEl.value !== '' ? (parseFloat(pphEl.value) || 0) : currentPphPersen;
                const itemPphJenis = pphJenisEl ? String(pphJenisEl.value || '') : currentPphJenis;

                const ppnItem = itemPpnPersen > 0 ? Math.round(dppItem * (itemPpnPersen / 100) * 100) / 100 : 0;
                const pphItem = itemPphPersen > 0 ? Math.round(dppItem * (itemPphPersen / 100) * 100) / 100 : 0;

                totalDpp += dppItem;
                ppnNominal += ppnItem;
                pphNominal += pphItem;
                if (itemPphPersen > 0 && itemPphJenis) {
                    pphJenisSet.add(itemPphJenis);
                }
            }
        });

        totalDpp = Math.round(totalDpp * 100) / 100;
        ppnNominal = Math.round(ppnNominal * 100) / 100;
        pphNominal = Math.round(pphNominal * 100) / 100;
        const grandTotal = Math.max(0, Math.round((totalDpp + ppnNominal - pphNominal) * 100) / 100);

        const effectivePpnPersen = totalDpp > 0 && ppnNominal > 0
            ? Math.round((ppnNominal / totalDpp) * 10000) / 100
            : currentPpnPersen;
        const effectivePphPersen = totalDpp > 0 && pphNominal > 0
            ? Math.round((pphNominal / totalDpp) * 10000) / 100
            : currentPphPersen;
        const effectivePphJenis = pphJenisSet.size === 1
            ? Array.from(pphJenisSet)[0]
            : (pphJenisSet.size > 1 ? 'PPh' : currentPphJenis);

        const formattedDpp = formatRupiah(totalDpp);
        const formattedPpn = formatRupiah(ppnNominal);
        const formattedPph = '- ' + formatRupiah(pphNominal);
        const formattedGrand = formatRupiah(grandTotal);
        const formattedQty = totalQty.toLocaleString('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 4 });

        const topGrand = document.getElementById('topLiveGrandTotal');
        if (topGrand) topGrand.textContent = formattedGrand;

        const topCount = document.getElementById('topLiveItemCount');
        if (topCount) topCount.textContent = `${totalItems} Item`;

        const badgeCount = document.getElementById('badgeItemCount');
        if (badgeCount) badgeCount.textContent = `(${rowCount} item)`;

        const tblCount = document.getElementById('totalItemCount');
        if (tblCount) tblCount.textContent = totalItems;

        const tblNominal = document.getElementById('totalNominalText');
        if (tblNominal) tblNominal.textContent = formattedDpp;

        const sideItems = document.getElementById('summaryTotalItem');
        if (sideItems) sideItems.textContent = `${totalItems} Item`;

        const sideQty = document.getElementById('summaryTotalQty');
        if (sideQty) sideQty.textContent = formattedQty;

        const sideDpp = document.getElementById('summaryDpp');
        if (sideDpp) sideDpp.textContent = formattedDpp;

        const ppnRow = document.getElementById('summaryPpnRow');
        const ppnLbl = document.getElementById('summaryPpnLabel');
        const ppnVal = document.getElementById('summaryPpn');
        if (ppnRow) {
            if (ppnNominal > 0 || currentPpnPersen > 0) {
                ppnRow.style.display = 'flex';
                if (ppnLbl) ppnLbl.textContent = effectivePpnPersen.toLocaleString('id-ID');
                if (ppnVal) ppnVal.textContent = formattedPpn;
            } else {
                ppnRow.style.display = 'none';
            }
        }

        const pphRow = document.getElementById('summaryPphRow');
        const pphLbl = document.getElementById('summaryPphLabel');
        const pphVal = document.getElementById('summaryPph');
        if (pphRow) {
            if (pphNominal > 0 || currentPphPersen > 0) {
                pphRow.style.display = 'flex';
                if (pphLbl) pphLbl.textContent = formatPphLabel(effectivePphJenis, effectivePphPersen) + ':';
                if (pphVal) pphVal.textContent = formattedPph;
            } else {
                pphRow.style.display = 'none';
            }
        }

        const sideGrand = document.getElementById('summaryGrandTotal');
        if (sideGrand) sideGrand.textContent = formattedGrand;
    }

    /* =========================================================================
     * SUPPLIER PICKER, MODAL & PO FILTER SYNC (HARMONIZED WITH PO PEMBELIAN)
     * ========================================================================= */
    function getCategoryBadge(category, categoryName) {
        const catBg = '#f1f5f9';
        const catColor = '#475569';
        let label = categoryName || 'Lainnya';

        if (category === 'RAW') {
            label = 'Bahan Baku';
        } else if (category === 'BUMBU') {
            label = 'Bumbu & Penolong';
        } else if (category === 'KEMASAN') {
            label = 'Kemasan & Karton';
        } else if (category === 'SPAREPART') {
            label = 'Suku Cadang';
        } else if (category === 'UMUM') {
            label = 'Umum & Jasa';
        }

        return {
            bg: catBg,
            color: catColor,
            label: label,
            html: `<span class="badge" style="background:${catBg}; color:${catColor}; font-size:0.725rem; font-weight:600; padding: 0.15rem 0.45rem; border-radius: 4px; border: 1px solid #e2e8f0; white-space:nowrap;">${escapeHtml(label)}</span>`
        };
    }

    function filterPoOptionsBySupplier(supplierId, options = {}) {
        const poSelect = document.getElementById('poSelect');
        if (!poSelect) return;

        const supIdStr = supplierId ? String(supplierId) : '';
        let selectedStillVisible = true;

        Array.from(poSelect.options).forEach(function (opt, idx) {
            if (idx === 0 || !opt.value) {
                opt.hidden = false;
                opt.disabled = false;
                return;
            }
            const badge = opt.getAttribute('data-billing-badge');
            if (badge) {
                const suffix = ` [${badge}]`;
                if (!opt.textContent.trim().endsWith(suffix.trim())) {
                    opt.textContent = opt.textContent.trim() + suffix;
                }
            }
            const optSupId = opt.getAttribute('data-supplier-id') || '';
            const matches = !supIdStr || String(optSupId) === supIdStr;
            opt.hidden = !matches;
            opt.disabled = !matches;
            if (opt.selected && !matches) {
                selectedStillVisible = false;
            }
        });

        if (!options.preservePo && poSelect.value && !selectedStillVisible) {
            poSelect.value = '';
            if (typeof window.onPoSelected === 'function') {
                window.onPoSelected();
            }
        }
    }

    function openSupplierModal() {
        const supDropdownList = document.getElementById('supplier_dropdown_list');
        const supSearchInput = document.getElementById('supplier_search_input');
        const modalSearchInput = document.getElementById('modal_supplier_search');

        if (supDropdownList) supDropdownList.style.display = 'none';
        if (typeof window.openModal === 'function') {
            window.openModal('modalPilihSupplier');
        } else {
            const modal = document.getElementById('modalPilihSupplier');
            if (modal) modal.classList.add('show');
        }

        const currentTyped = supSearchInput ? supSearchInput.value.trim() : '';
        if (modalSearchInput) modalSearchInput.value = currentTyped;
        modalCurrentPage = 1;
        renderSupplierModalTable();
        setTimeout(function () {
            if (modalSearchInput) {
                modalSearchInput.focus();
                modalSearchInput.select();
            }
        }, 100);
    }

    function closeSupplierModal() {
        if (typeof window.closeModal === 'function') {
            window.closeModal('modalPilihSupplier');
        } else {
            const modal = document.getElementById('modalPilihSupplier');
            if (modal) modal.classList.remove('show');
        }
    }

    function changeSupplierModalPage(delta) {
        modalCurrentPage += delta;
        renderSupplierModalTable();
    }

    function filterSupplierModalTab(tab, btn) {
        activeModalSupplierTab = tab;
        modalCurrentPage = 1;
        document.querySelectorAll('.sup-modal-tab').forEach(b => b.classList.remove('active'));
        if (btn) btn.classList.add('active');
        renderSupplierModalTable();
    }

    function resetAndRenderSupplierModal() {
        modalCurrentPage = 1;
        renderSupplierModalTable();
    }

    function getActiveSourceType() {
        const checkedRadio = document.querySelector('input[name="source_type"]:checked');
        return checkedRadio ? checkedRadio.value : 'PO';
    }

    function formatSupplierStockBadge(sup) {
        const sourceType = getActiveSourceType();

        if (sourceType === 'NON_PO') {
            const nonPoCount = Number(sup.non_po_batch_count || 0);
            if (nonPoCount <= 0) {
                return '<span class="sup-stock-badge no-stock">0 Batch Non-PO</span>';
            }
            const nonPoSisa = Number(sup.non_po_sisa_qty || 0).toLocaleString('id-ID', { maximumFractionDigits: 4 });
            return `<span class="sup-stock-badge has-stock">${nonPoCount} Batch Non-PO &bull; Sisa: ${nonPoSisa}</span>`;
        }

        const poCount = Number(sup.po_batch_count || 0);
        if (poCount <= 0) {
            return '<span class="sup-stock-badge no-stock">0 Batch PO</span>';
        }
        const poSisa = Number(sup.po_sisa_qty || 0).toLocaleString('id-ID', { maximumFractionDigits: 4 });
        return `<span class="sup-stock-badge has-stock">${poCount} Batch PO &bull; Sisa: ${poSisa}</span>`;
    }

    function sortSuppliersByStock(list, query) {
        if (query) return list;
        const countKey = getActiveSourceType() === 'NON_PO' ? 'non_po_batch_count' : 'po_batch_count';
        return list.slice().sort((a, b) => {
            const aCount = Number(a[countKey] || 0);
            const bCount = Number(b[countKey] || 0);
            const aHas = aCount > 0 ? 1 : 0;
            const bHas = bCount > 0 ? 1 : 0;
            if (aHas !== bHas) return bHas - aHas;
            if (aCount !== bCount) return bCount - aCount;
            return (a.name || '').localeCompare(b.name || '');
        });
    }

    function renderSupplierModalTable() {
        const modalSearchInput = document.getElementById('modal_supplier_search');
        const modalTbody = document.getElementById('supplier_modal_tbody');
        const modalCountText = document.getElementById('modal_supplier_count_text');
        if (!modalSearchInput || !modalTbody) return;

        const query = modalSearchInput.value.trim().toLowerCase();
        const filtered = sortSuppliersByStock(SUPPLIERS_DATA.filter(s => {
            const matchesTab = (activeModalSupplierTab === 'ALL' || s.category === activeModalSupplierTab);
            const matchesText = !query ||
                (s.name && s.name.toLowerCase().includes(query)) ||
                (s.code && s.code.toLowerCase().includes(query)) ||
                (s.contact && s.contact.toLowerCase().includes(query)) ||
                (s.address && s.address.toLowerCase().includes(query)) ||
                (s.categoryName && s.categoryName.toLowerCase().includes(query));
            return matchesTab && matchesText;
        }), query);

        const totalItems = filtered.length;
        const totalPages = Math.max(1, Math.ceil(totalItems / modalPerPage));
        if (modalCurrentPage > totalPages) modalCurrentPage = totalPages;
        if (modalCurrentPage < 1) modalCurrentPage = 1;

        const startIdx = (modalCurrentPage - 1) * modalPerPage;
        const endIdx = Math.min(startIdx + modalPerPage, totalItems);
        const pageItems = filtered.slice(startIdx, endIdx);

        if (modalCountText) {
            modalCountText.innerText = totalItems > 0
                ? `Menampilkan ${startIdx + 1}-${endIdx} dari ${totalItems} supplier`
                : 'Menampilkan 0 supplier';
        }

        const paginationDiv = document.getElementById('modal_supplier_pagination');
        if (paginationDiv) {
            paginationDiv.style.display = totalPages > 1 ? 'flex' : 'none';
            const pageInfo = document.getElementById('modal_page_info');
            if (pageInfo) pageInfo.innerText = `Hal ${modalCurrentPage} dari ${totalPages}`;
            const prevBtn = document.getElementById('modal_prev_btn');
            const nextBtn = document.getElementById('modal_next_btn');
            if (prevBtn) {
                prevBtn.disabled = (modalCurrentPage <= 1);
                prevBtn.style.opacity = (modalCurrentPage <= 1) ? '0.4' : '1';
                prevBtn.style.cursor = (modalCurrentPage <= 1) ? 'not-allowed' : 'pointer';
            }
            if (nextBtn) {
                nextBtn.disabled = (modalCurrentPage >= totalPages);
                nextBtn.style.opacity = (modalCurrentPage >= totalPages) ? '0.4' : '1';
                nextBtn.style.cursor = (modalCurrentPage >= totalPages) ? 'not-allowed' : 'pointer';
            }
        }

        if (totalItems === 0) {
            modalTbody.innerHTML = `
                <tr>
                    <td colspan="8" style="text-align: center; padding: 2.5rem 1rem; color: #94a3b8;">
                        Tidak ditemukan data supplier dengan kata kunci "<strong>${escapeHtml(query)}</strong>".
                    </td>
                </tr>
            `;
            return;
        }

        let html = '';
        pageItems.forEach((s, idx) => {
            const rowNo = startIdx + idx + 1;
            const badge = getCategoryBadge(s.category, s.categoryName);
            const stockBadge = formatSupplierStockBadge(s);
            html += `
                <tr class="sup-modal-row" onclick="selectSupplier(${s.id}); closeSupplierModal();">
                    <td style="text-align: center; color: #64748b; font-size: 0.775rem;">${rowNo}</td>
                    <td>
                        <span class="sup-code-badge">${escapeHtml(s.code)}</span>
                    </td>
                    <td>
                        <strong style="color: #0f172a; font-size: 0.825rem;">${escapeHtml(s.name)}</strong>
                    </td>
                    <td>${badge.html}</td>
                    <td>${stockBadge}</td>
                    <td style="font-size: 0.8rem; color: #334155;">
                        ${s.contact && s.contact !== '-' ? escapeHtml(s.contact) : '-'}
                    </td>
                    <td style="font-size: 0.8rem; color: #475569;">
                        ${s.address ? escapeHtml(s.address) : '-'}
                    </td>
                    <td style="text-align: center;">
                        <button type="button" class="btn-sup-pilih" onclick="event.stopPropagation(); selectSupplier(${s.id}); closeSupplierModal();">
                            Pilih
                        </button>
                    </td>
                </tr>
            `;
        });

        modalTbody.innerHTML = html;
    }

    function renderSupplierDropdown(query = '') {
        const supDropdownList = document.getElementById('supplier_dropdown_list');
        if (!supDropdownList) return;

        const q = query.trim().toLowerCase();
        const filtered = sortSuppliersByStock(SUPPLIERS_DATA.filter(s => {
            if (!q) return true;
            return (s.name && s.name.toLowerCase().includes(q)) ||
                (s.code && s.code.toLowerCase().includes(q)) ||
                (s.contact && s.contact.toLowerCase().includes(q)) ||
                (s.address && s.address.toLowerCase().includes(q)) ||
                (s.categoryName && s.categoryName.toLowerCase().includes(q));
        }), q);

        if (filtered.length === 0) {
            supDropdownList.innerHTML = `
                <div style="padding: 1rem; text-align: center; color: #64748b; font-size: 0.8rem;">
                    Tidak ditemukan supplier untuk "<strong>${escapeHtml(query)}</strong>"
                </div>
            `;
            return;
        }

        const visibleItems = filtered.slice(0, 7);
        let html = `
            <div style="padding: 0.4rem 0.85rem; background: #f8fafc; border-bottom: 1px solid #f1f5f9; font-size: 0.7rem; color: #64748b; font-weight: 600;">
                <span>${filtered.length} supplier ditemukan</span>
            </div>
        `;

        visibleItems.forEach((s, idx) => {
            const badge = getCategoryBadge(s.category, s.categoryName);
            const stockBadge = formatSupplierStockBadge(s);
            html += `
                <div class="sup-option-item" data-id="${s.id}" data-idx="${idx}" onclick="selectSupplier(${s.id})">
                    <div style="min-width: 0;">
                        <div style="font-weight: 700; color: #0f172a; font-size: 0.85rem; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                            ${escapeHtml(s.name)}
                        </div>
                        <div style="display: flex; align-items: center; flex-wrap: wrap; gap: 0.35rem; margin-top: 0.15rem; font-size: 0.725rem; color: #64748b;">
                            <span style="font-family: monospace; font-weight: 700; color: #0284c7;">${escapeHtml(s.code)}</span>
                            ${s.contact && s.contact !== '-' ? `<span>&bull; Telp: ${escapeHtml(s.contact)}</span>` : ''}
                            ${s.address ? `<span>&bull; ${escapeHtml(s.address)}</span>` : ''}
                        </div>
                        <div style="margin-top: 0.25rem;">
                            ${stockBadge}
                        </div>
                    </div>
                    <div style="flex-shrink: 0; margin-left: 0.5rem;">
                        ${badge.html}
                    </div>
                </div>
            `;
        });

        supDropdownList.innerHTML = html;
        highlightedSupIndex = -1;
    }

    function selectSupplier(supplierId, options = {}) {
        const sup = SUPPLIERS_DATA.find(s => String(s.id) === String(supplierId));
        if (!sup) return;

        const supHiddenInput = document.getElementById('supplier_id');
        const selectedSupCard = document.getElementById('selected_supplier_card');
        const supSearchWrapper = document.getElementById('supplier_search_wrapper');
        const supDropdownList = document.getElementById('supplier_dropdown_list');
        const supSearchInput = document.getElementById('supplier_search_input');

        if (supHiddenInput) {
            supHiddenInput.value = sup.id;
        }

        const badge = getCategoryBadge(sup.category, sup.categoryName);
        const elName = document.getElementById('disp_sup_name');
        const elCode = document.getElementById('disp_sup_code');
        const elCat = document.getElementById('disp_sup_cat_badge');
        const elContact = document.getElementById('disp_sup_contact');

        if (elName) elName.innerText = sup.name;
        if (elCode) elCode.innerText = sup.code;
        if (elCat) elCat.innerHTML = badge.html;
        if (elContact) {
            elContact.innerText =
                (sup.contact && sup.contact !== '-' ? 'Telp: ' + sup.contact : '') +
                (sup.address ? (sup.contact && sup.contact !== '-' ? ' | ' : '') + 'Alamat: ' + sup.address : '');
        }

        if (selectedSupCard) selectedSupCard.style.display = 'flex';
        if (supSearchWrapper) {
            supSearchWrapper.style.display = 'none';
            supSearchWrapper.classList.remove('is-invalid');
        }
        if (supSearchInput) {
            supSearchInput.classList.remove('is-invalid');
        }
        if (supDropdownList) supDropdownList.style.display = 'none';

        filterPoOptionsBySupplier(sup.id, options);
        syncNonPoUiControls();
        if (!options.skipFetch) {
            fetchBatchesForGudangAndSupplier();
            fetchNonPoGrnsForSupplier();
        }
        scheduleDraftSave();
    }

    function clearSelectedSupplier(options = {}) {
        const supHiddenInput = document.getElementById('supplier_id');
        const selectedSupCard = document.getElementById('selected_supplier_card');
        const supSearchWrapper = document.getElementById('supplier_search_wrapper');
        const supSearchInput = document.getElementById('supplier_search_input');
        const supDropdownList = document.getElementById('supplier_dropdown_list');

        if (supHiddenInput) {
            supHiddenInput.value = '';
        }
        if (selectedSupCard) selectedSupCard.style.display = 'none';
        if (supSearchWrapper) supSearchWrapper.style.display = 'block';
        if (supSearchInput) {
            supSearchInput.value = '';
            renderSupplierDropdown('');
            if (!options.skipFocus) {
                supSearchInput.focus();
            }
        }
        if (supDropdownList) supDropdownList.style.display = 'none';

        filterPoOptionsBySupplier('');
        syncNonPoUiControls();
        if (!options.skipFetch) {
            fetchBatchesForGudangAndSupplier();
            fetchNonPoGrnsForSupplier();
        }
        scheduleDraftSave();
    }

    function initSupplierSearchEvents() {
        const supSearchInput = document.getElementById('supplier_search_input');
        const supSearchWrapper = document.getElementById('supplier_search_wrapper');
        const supDropdownList = document.getElementById('supplier_dropdown_list');

        function updateHighlightedSupItem(items) {
            items.forEach((item, idx) => {
                if (idx === highlightedSupIndex) {
                    item.classList.add('highlighted');
                    item.scrollIntoView({ block: 'nearest' });
                } else {
                    item.classList.remove('highlighted');
                }
            });
        }

        if (supSearchInput) {
            supSearchInput.addEventListener('input', function () {
                renderSupplierDropdown(this.value);
                if (supDropdownList) supDropdownList.style.display = 'block';
            });

            supSearchInput.addEventListener('focus', function () {
                renderSupplierDropdown(this.value);
                if (supDropdownList) supDropdownList.style.display = 'block';
            });

            supSearchInput.addEventListener('keydown', function (e) {
                if (!supDropdownList) return;
                const items = supDropdownList.querySelectorAll('.sup-option-item');
                if (!items.length) return;

                if (e.key === 'ArrowDown') {
                    e.preventDefault();
                    highlightedSupIndex = (highlightedSupIndex + 1) % items.length;
                    updateHighlightedSupItem(items);
                } else if (e.key === 'ArrowUp') {
                    e.preventDefault();
                    highlightedSupIndex = (highlightedSupIndex - 1 + items.length) % items.length;
                    updateHighlightedSupItem(items);
                } else if (e.key === 'Enter') {
                    e.preventDefault();
                    if (highlightedSupIndex >= 0 && items[highlightedSupIndex]) {
                        selectSupplier(items[highlightedSupIndex].dataset.id);
                    } else if (items.length > 0) {
                        selectSupplier(items[0].dataset.id);
                    }
                } else if (e.key === 'Escape') {
                    supDropdownList.style.display = 'none';
                }
            });
        }

        document.addEventListener('click', function (e) {
            if (supSearchWrapper && !supSearchWrapper.contains(e.target)) {
                if (supDropdownList) supDropdownList.style.display = 'none';
            }
        });
    }

    /* =========================================================================
     * MODAL MUAT BARANG & BATCH MILIK SUPPLIER (NON-PO)
     * ========================================================================= */
    function getSupplierModalBatchRows() {
        const query = (document.getElementById('modal_supplier_stock_search')?.value || '').trim().toLowerCase();
        const filterSupplierOnly = isSupplierStockOnlyActive();
        return availableBatches.filter(b => {
            if (filterSupplierOnly) {
                if (!(b.is_supplier_match === true && b.is_non_po === true)) return false;
            } else {
                if (!(b.is_non_po === true || !b.has_grn_history)) return false;
            }
            const barang = findBarangById(b.barang_id);
            const cat = barang ? (barang.kategori_kelompok || 'ALL') : 'ALL';
            if (supplierModalCategory !== 'ALL' && cat !== supplierModalCategory) {
                return false;
            }
            if (!query) return true;
            return (b.barang_nm && b.barang_nm.toLowerCase().includes(query)) ||
                (b.barang_cd && b.barang_cd.toLowerCase().includes(query)) ||
                (b.batch_no && b.batch_no.toLowerCase().includes(query)) ||
                (b.terima_no && b.terima_no.toLowerCase().includes(query)) ||
                (b.suratjalan_no && b.suratjalan_no.toLowerCase().includes(query));
        });
    }

    function updateSupplierStockModalSummary() {
        const count = selectedSupplierBatchKeys.size;
        const summaryEl = document.getElementById('modal_supplier_stock_summary');
        const addBtn = document.getElementById('btnAddSelectedSupplierBatches');
        if (summaryEl) {
            summaryEl.textContent = `${count} batch dipilih`;
        }
        if (addBtn) {
            addBtn.disabled = count === 0;
        }
    }

    window.openSupplierStockModal = function () {
        const supId = getSelectedSupplierId();
        if (!supId) {
            notifyToast('warning', 'Supplier Belum Dipilih', 'Silakan pilih mitra supplier terlebih dahulu.');
            return;
        }

        const sup = SUPPLIERS_DATA.find(s => String(s.id) === String(supId));
        const subtitle = document.getElementById('modalSupplierStockSubtitle');
        if (subtitle) {
            subtitle.textContent = sup
                ? `Daftar batch stok Non-PO aktif yang diterima dari ${sup.name} (${sup.code}) di gudang terpilih.`
                : 'Pilih satu atau lebih batch stok Non-PO aktif milik supplier terpilih.';
        }

        selectedSupplierBatchKeys = new Set();
        supplierModalCategory = 'ALL';
        document.querySelectorAll('.sup-stock-modal-tab').forEach(btn => {
            btn.classList.toggle('active', btn.getAttribute('data-cat') === 'ALL');
        });
        const searchInput = document.getElementById('modal_supplier_stock_search');
        if (searchInput) searchInput.value = '';

        const modal = document.getElementById('modalSupplierStockRetur');
        if (modal) {
            if (typeof window.openModal === 'function') {
                window.openModal('modalSupplierStockRetur');
            } else {
                modal.classList.add('show');
                modal.style.display = 'flex';
            }
        }

        renderSupplierStockModalTable();
        setTimeout(() => searchInput?.focus(), 80);
    };

    window.closeSupplierStockModal = function () {
        const modal = document.getElementById('modalSupplierStockRetur');
        if (!modal) return;
        if (typeof window.closeModal === 'function') {
            window.closeModal('modalSupplierStockRetur');
        } else {
            modal.classList.remove('show');
            modal.style.display = 'none';
        }
    };

    window.filterSupplierStockModalCategory = function (cat, btn) {
        supplierModalCategory = cat || 'ALL';
        document.querySelectorAll('.sup-stock-modal-tab').forEach(b => b.classList.remove('active'));
        if (btn) btn.classList.add('active');
        renderSupplierStockModalTable();
    };

    window.toggleAllSupplierStockCheckboxes = function (masterCb) {
        const rows = getSupplierModalBatchRows();
        const checked = !!(masterCb && masterCb.checked);
        rows.forEach(b => {
            const key = String(b.stok_id);
            if (checked) {
                selectedSupplierBatchKeys.add(key);
            } else {
                selectedSupplierBatchKeys.delete(key);
            }
        });
        renderSupplierStockModalTable();
    };

    window.toggleSupplierBatchRowCheckbox = function (stokId, cb) {
        const key = String(stokId);
        if (cb && cb.checked) {
            selectedSupplierBatchKeys.add(key);
        } else {
            selectedSupplierBatchKeys.delete(key);
        }
        updateSupplierStockModalSummary();

        const masterCb = document.getElementById('checkAllSupplierBatches');
        const visibleRows = getSupplierModalBatchRows();
        if (masterCb) {
            masterCb.checked = visibleRows.length > 0 && visibleRows.every(b => selectedSupplierBatchKeys.has(String(b.stok_id)));
        }
    };

    window.renderSupplierStockModalTable = function () {
        const tbody = document.getElementById('supplier_stock_modal_tbody');
        const masterCb = document.getElementById('checkAllSupplierBatches');
        if (!tbody) return;

        const rows = getSupplierModalBatchRows();
        if (masterCb) {
            masterCb.checked = rows.length > 0 && rows.every(b => selectedSupplierBatchKeys.has(String(b.stok_id)));
        }

        if (rows.length === 0) {
            const emptyText = isSupplierStockOnlyActive()
                ? 'Tidak ada stok batch Non-PO aktif milik supplier ini pada gudang terpilih.'
                : 'Tidak ada stok batch Non-PO atau stok tanpa GRN yang aktif pada gudang terpilih.';
            tbody.innerHTML = `
                <tr>
                    <td colspan="6" style="text-align: center; padding: 2.25rem 1rem; color: #64748b;">
                        ${emptyText}
                    </td>
                </tr>
            `;
            updateSupplierStockModalSummary();
            return;
        }

        let html = '';
        rows.forEach(b => {
            const key = String(b.stok_id);
            const isChecked = selectedSupplierBatchKeys.has(key);
            const harga = parseFloat(b.harga_beli || b.harga_satuan || 0);
            const refGrn = b.terima_no
                ? `<div style="font-weight: 600; color: #0f172a; font-family: monospace; font-size: 0.775rem;">${escapeHtml(b.terima_no)}</div>
                   <div style="font-size: 0.7rem; color: #64748b;">${b.is_non_po ? 'Non-PO' : 'PO'}${b.terima_tgl ? ' &bull; ' + escapeHtml(b.terima_tgl) : ''}${b.suratjalan_no ? ' &bull; SJ: ' + escapeHtml(b.suratjalan_no) : ''}</div>`
                : '<span style="color: #94a3b8; font-size: 0.75rem;">-</span>';

            html += `
                <tr class="sup-modal-row" onclick="const cb = this.querySelector('input[type=checkbox]'); cb.checked = !cb.checked; toggleSupplierBatchRowCheckbox('${escapeHtml(key)}', cb);">
                    <td style="text-align: center;" onclick="event.stopPropagation();">
                        <input type="checkbox" ${isChecked ? 'checked' : ''} onchange="toggleSupplierBatchRowCheckbox('${escapeHtml(key)}', this)" aria-label="Pilih batch ${escapeHtml(b.batch_no)}">
                    </td>
                    <td>
                        <div style="font-weight: 700; color: #0f172a; font-size: 0.8125rem;">${escapeHtml(b.barang_nm || '-')}</div>
                        <div style="font-size: 0.7rem; color: #64748b; font-family: monospace;">${escapeHtml(b.barang_cd || '-')}</div>
                    </td>
                    <td>
                        <div style="font-family: monospace; font-weight: 700; color: #0f172a; font-size: 0.8rem;">${escapeHtml(b.batch_no)}</div>
                        ${b.expired_tgl ? `<div style="font-size: 0.68rem; color: #64748b;">Exp: ${escapeHtml(b.expired_tgl)}</div>` : ''}
                    </td>
                    <td>${refGrn}</td>
                    <td style="text-align: right; font-family: monospace; font-weight: 700; color: #047857;">
                        ${Number(b.sisa_qty).toLocaleString('id-ID', { maximumFractionDigits: 4 })} ${escapeHtml(b.satuan || '')}
                    </td>
                    <td style="text-align: right; font-family: monospace; font-weight: 600; color: #0f172a;">
                        ${formatRupiah(harga)}
                    </td>
                </tr>
            `;
        });

        tbody.innerHTML = html;
        updateSupplierStockModalSummary();
    };

    window.addSelectedSupplierBatchesToTable = function () {
        if (selectedSupplierBatchKeys.size === 0) return;

        const chosenBatches = availableBatches.filter(b => selectedSupplierBatchKeys.has(String(b.stok_id)));
        if (chosenBatches.length === 0) return;

        const tbody = document.getElementById('itemTableBody');
        if (tbody && tbody.children.length === 1) {
            const firstRow = tbody.children[0];
            const firstBarangVal = firstRow.querySelector('.item-barang-id')?.value;
            if (!firstBarangVal) {
                tbody.innerHTML = '';
            }
        }

        chosenBatches.forEach(b => {
            const harga = parseFloat(b.harga_beli || b.harga_satuan || 0);
            addRowWithBarang(b.barang_id, harga, b.satuan || '', b.batch_no, b.grade_cd || '');
        });

        renumberRows();
        updateTotals();
        closeSupplierStockModal();
        scheduleDraftSave();
        notifyToast('success', 'Batch Ditambahkan', `${chosenBatches.length} batch milik supplier berhasil dimuat ke tabel retur.`);
    };

    window.openSupplierModal = openSupplierModal;
    window.closeSupplierModal = closeSupplierModal;
    window.changeSupplierModalPage = changeSupplierModalPage;
    window.filterSupplierModalTab = filterSupplierModalTab;
    window.resetAndRenderSupplierModal = resetAndRenderSupplierModal;
    window.renderSupplierModalTable = renderSupplierModalTable;
    window.selectSupplier = selectSupplier;
    window.clearSelectedSupplier = clearSelectedSupplier;
})();
