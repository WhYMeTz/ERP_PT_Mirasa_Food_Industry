/**
 * Modal Pengembalian Barang Pinjaman Lintas Entitas
 * ERP PT Mirasa Food Industry
 */

(function () {
    let currentReturnPinjamanId = null;
    let currentReturnData = null;
    let diffRowCounter = 0;
    let isReturnSubmitting = false;

    function resolveUrl(templateKey, fallbackTemplate, id) {
        const config = window.transferConfig || {};
        const tpl = config[templateKey] || fallbackTemplate;
        return tpl.replace('__ID__', String(id));
    }

    function esc(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function formatRp(num) {
        const val = Math.round(Number(num) || 0);
        return 'Rp ' + val.toLocaleString('id-ID');
    }

    function formatQty(num) {
        const val = Number(num) || 0;
        return val.toLocaleString('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 4 });
    }

    function resolveGrade(batch) {
        const raw = String(batch && batch.grade_cd ? batch.grade_cd : '').trim().toUpperCase();
        if (!raw || raw === 'NON_GRADE' || raw === 'NON GRADE') return 'NON-GRADE';
        return raw;
    }

    function showReturnAlert(message) {
        const box = document.getElementById('returnLoanAlert');
        if (!box) return;
        box.textContent = message;
        box.classList.remove('is-hidden');
    }

    function hideReturnAlert() {
        const box = document.getElementById('returnLoanAlert');
        if (!box) return;
        box.textContent = '';
        box.classList.add('is-hidden');
    }

    function setReturnLoading(isLoading) {
        const loadingEl = document.getElementById('returnLoanLoading');
        const contentEl = document.getElementById('returnLoanContent');
        const submitBtn = document.getElementById('btnSubmitReturnLoan');
        if (loadingEl) loadingEl.classList.toggle('is-hidden', !isLoading);
        if (contentEl) contentEl.classList.toggle('is-hidden', isLoading);
        if (submitBtn) submitBtn.disabled = isLoading;
    }

    function setReturnSubmitState(submitting) {
        isReturnSubmitting = submitting;
        const submitBtn = document.getElementById('btnSubmitReturnLoan');
        if (!submitBtn) return;

        if (submitting) {
            if (!submitBtn.dataset.originalHtml) {
                submitBtn.dataset.originalHtml = submitBtn.innerHTML;
            }
            submitBtn.disabled = true;
            submitBtn.textContent = 'Memproses...';
        } else {
            submitBtn.disabled = false;
            if (submitBtn.dataset.originalHtml) {
                submitBtn.innerHTML = submitBtn.dataset.originalHtml;
            }
        }
    }

    function getSelectedReturnMode() {
        const checked = document.querySelector('#formReturnLoan input[name="return_mode"]:checked');
        return checked ? checked.value : 'SAME_ITEM';
    }

    function switchReturnMode(mode) {
        document.querySelectorAll('#formReturnLoan .return-mode-option').forEach(function (opt) {
            opt.classList.toggle('is-active', opt.getAttribute('data-mode') === mode);
        });

        const sameSec = document.getElementById('returnSameItemSection');
        const diffSec = document.getElementById('returnDiffItemSection');
        if (sameSec) sameSec.classList.toggle('is-hidden', mode !== 'SAME_ITEM');
        if (diffSec) diffSec.classList.toggle('is-hidden', mode !== 'DIFF_ITEM');

        hideReturnAlert();

        if (mode === 'DIFF_ITEM') {
            const diffBody = document.getElementById('returnDiffItemBody');
            if (diffBody && diffBody.children.length === 0) {
                window.addDiffReturnRow();
            }
            updateDiffReturnSummary();
        }
    }

    function getReturnPermissions() {
        const perms = (currentReturnData && currentReturnData.permissions) || {};
        const cfg = window.transferConfig || {};
        return {
            canViewHarga: perms.can_view_harga !== undefined ? Boolean(perms.can_view_harga) : Boolean(cfg.canViewHarga),
            canViewNilai: perms.can_view_nilai !== undefined ? Boolean(perms.can_view_nilai) : Boolean(cfg.canViewNilai)
        };
    }

    function renderPinjamanHeader(data) {
        const p = data.pinjaman || {};
        const perms = getReturnPermissions();
        const setEl = function (id, text) {
            const el = document.getElementById(id);
            if (el) el.textContent = text;
        };
        const toggleHidden = function (id, hidden) {
            const el = document.getElementById(id);
            if (el) el.classList.toggle('is-hidden', hidden);
        };

        setEl('returnLoanDocNo', p.transfer_no || '-');
        setEl('returnInfoNo', p.transfer_no || '-');
        setEl('returnInfoRute', (p.gudang_tujuan_nm || '-') + ' -> ' + (p.gudang_asal_nm || '-'));

        toggleHidden('returnInfoTotalNilaiWrap', !perms.canViewNilai);
        toggleHidden('returnInfoSisaNilaiWrap', !perms.canViewNilai);
        toggleHidden('returnDiffSummaryBox', !perms.canViewNilai);
        toggleHidden('returnDiffColHargaHead', !perms.canViewHarga);
        toggleHidden('returnDiffColSubtotalHead', !perms.canViewNilai);

        if (perms.canViewNilai) {
            setEl('returnInfoTotalNilai', formatRp(p.total_nilai_pinjaman));
            setEl('returnInfoSisaNilai', formatRp(p.sisa_nilai_pinjaman));
            setEl('returnDiffSisaPinjaman', formatRp(p.sisa_nilai_pinjaman));
        }
    }

    function renderSameItemTable(data) {
        const tbody = document.getElementById('returnSameItemBody');
        if (!tbody) return;
        tbody.innerHTML = '';

        const items = Array.isArray(data.items) ? data.items : [];
        const batches = Array.isArray(data.available_batches) ? data.available_batches : [];

        const activeItems = items.filter(function (it) {
            return Number(it.sisa_qty || 0) > 0.0001;
        });

        if (activeItems.length === 0) {
            tbody.innerHTML = '<tr><td colspan="4" style="text-align:center;color:#64748b;padding:1.25rem;">Seluruh item pinjaman telah dikembalikan.</td></tr>';
            return;
        }

        activeItems.forEach(function (item, idx) {
            const matchingBatches = batches.filter(function (b) {
                return Number(b.barang_id) === Number(item.barang_id) && Number(b.sisa_qty || 0) > 0;
            });

            let batchOptions = '<option value="">-- Pilih Batch --</option>';
            matchingBatches.forEach(function (b) {
                const grade = resolveGrade(b);
                const sisa = Number(b.sisa_qty || 0);
                batchOptions += '<option value="' + esc(b.batch_no) + '" data-grade="' + esc(grade) + '" data-sisa="' + sisa + '">' +
                    esc(b.batch_no) + ' | ' + esc(grade) + ' (Stok: ' + formatQty(sisa) + ' ' + esc(item.satuan_nm) + ')' +
                    '</option>';
            });

            const tr = document.createElement('tr');
            tr.setAttribute('data-barang-id', String(item.barang_id));
            tr.setAttribute('data-sisa-pinjam', String(item.sisa_qty));
            tr.innerHTML =
                '<td>' +
                    '<div class="return-item-name">' + esc(item.barang_nm) + '</div>' +
                    '<div class="return-item-meta">' + esc(item.barang_cd) + ' &bull; Batch Pinjam: ' + esc(item.batch_no) + '</div>' +
                '</td>' +
                '<td class="cell-right return-mono">' + formatQty(item.sisa_qty) + ' ' + esc(item.satuan_nm) + '</td>' +
                '<td>' +
                    '<select class="return-select-control same-batch-select" data-row-idx="' + idx + '">' + batchOptions + '</select>' +
                '</td>' +
                '<td class="cell-right">' +
                    '<input type="number" step="0.0001" min="0" max="' + Number(item.sisa_qty) + '" ' +
                        'class="return-input-control return-qty-input same-qty-input" placeholder="0" value="">' +
                '</td>';

            const batchSelect = tr.querySelector('.same-batch-select');
            const qtyInput = tr.querySelector('.same-qty-input');

            if (matchingBatches.length === 1 && batchSelect) {
                batchSelect.selectedIndex = 1;
                const opt = batchSelect.options[1];
                const stok = Number(opt.getAttribute('data-sisa') || 0);
                if (qtyInput) {
                    qtyInput.max = String(Math.min(Number(item.sisa_qty), stok));
                }
            }

            if (batchSelect && qtyInput) {
                batchSelect.addEventListener('change', function () {
                    batchSelect.classList.remove('is-invalid');
                    const opt = batchSelect.options[batchSelect.selectedIndex];
                    const stok = opt && opt.value ? Number(opt.getAttribute('data-sisa') || 0) : 0;
                    const maxAllowed = opt && opt.value ? Math.min(Number(item.sisa_qty), stok) : Number(item.sisa_qty);
                    qtyInput.max = String(maxAllowed);
                });
                qtyInput.addEventListener('input', function () {
                    qtyInput.classList.remove('is-invalid');
                });
            }

            tbody.appendChild(tr);
        });
    }

    function buildDiffBatchOptionsHtml() {
        const batches = currentReturnData && Array.isArray(currentReturnData.available_batches)
            ? currentReturnData.available_batches
            : [];

        let html = '<option value="">-- Pilih Barang &amp; Batch --</option>';
        batches.forEach(function (b, idx) {
            const sisa = Number(b.sisa_qty || 0);
            if (sisa <= 0) return;
            const barangNm = b.barang ? b.barang.barang_nm : ('Barang #' + b.barang_id);
            const barangCd = b.barang ? b.barang.barang_cd : '-';
            const satuan = (b.barang && b.barang.satuan_dasar) ? b.barang.satuan_dasar.satuan_nm : 'Unit';
            const grade = resolveGrade(b);
            const harga = Number(b.harga_satuan || 0);

            html += '<option value="' + idx + '" ' +
                'data-barang-id="' + esc(b.barang_id) + '" ' +
                'data-batch-no="' + esc(b.batch_no) + '" ' +
                'data-grade="' + esc(grade) + '" ' +
                'data-sisa="' + sisa + '" ' +
                'data-satuan="' + esc(satuan) + '" ' +
                'data-harga="' + harga + '">' +
                esc(barangCd) + ' - ' + esc(barangNm) + ' | Batch: ' + esc(b.batch_no) + ' (' + esc(grade) + ') | Stok: ' + formatQty(sisa) + ' ' + esc(satuan) +
                '</option>';
        });
        return html;
    }

    function updateDiffReturnSummary() {
        const perms = getReturnPermissions();
        if (!perms.canViewNilai) return;

        const tbody = document.getElementById('returnDiffItemBody');
        const totalEl = document.getElementById('returnDiffTotalKembali');
        if (!tbody || !totalEl) return;

        let totalNilai = 0;
        tbody.querySelectorAll('tr').forEach(function (tr) {
            const select = tr.querySelector('.diff-batch-select');
            const qtyInput = tr.querySelector('.diff-qty-input');
            const subtotalCell = tr.querySelector('.diff-subtotal-cell');
            const opt = select && select.selectedIndex > 0 ? select.options[select.selectedIndex] : null;
            const harga = opt ? Number(opt.getAttribute('data-harga') || 0) : 0;
            const qty = qtyInput ? (Number(qtyInput.value) || 0) : 0;
            const sub = Math.max(0, harga * qty);
            totalNilai += sub;
            if (subtotalCell) {
                subtotalCell.textContent = formatRp(sub);
            }
        });

        const sisaPinjaman = currentReturnData && currentReturnData.pinjaman
            ? Number(currentReturnData.pinjaman.sisa_nilai_pinjaman || 0)
            : 0;

        totalEl.textContent = formatRp(totalNilai);
        totalEl.classList.toggle('is-over', totalNilai > sisaPinjaman + 1);
    }

    window.addDiffReturnRow = function () {
        const tbody = document.getElementById('returnDiffItemBody');
        if (!tbody) return;

        const perms = getReturnPermissions();
        const rowId = 'diffRow_' + (diffRowCounter++);
        const tr = document.createElement('tr');
        tr.id = rowId;
        tr.innerHTML =
            '<td>' +
                '<select class="return-select-control diff-batch-select">' + buildDiffBatchOptionsHtml() + '</select>' +
            '</td>' +
            '<td class="cell-right return-mono diff-sisa-cell">-</td>' +
            (perms.canViewHarga ? '<td class="cell-right return-mono diff-harga-cell">Rp 0</td>' : '') +
            '<td class="cell-right">' +
                '<input type="number" step="0.0001" min="0.0001" class="return-input-control return-qty-input diff-qty-input" placeholder="0">' +
            '</td>' +
            (perms.canViewNilai ? '<td class="cell-right return-mono diff-subtotal-cell">Rp 0</td>' : '') +
            '<td class="cell-center">' +
                '<button type="button" class="return-btn-remove" title="Hapus baris" aria-label="Hapus baris">' +
                    '<svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">' +
                        '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>' +
                    '</svg>' +
                '</button>' +
            '</td>';

        const select = tr.querySelector('.diff-batch-select');
        const qtyInput = tr.querySelector('.diff-qty-input');
        const removeBtn = tr.querySelector('.return-btn-remove');
        const sisaCell = tr.querySelector('.diff-sisa-cell');
        const hargaCell = tr.querySelector('.diff-harga-cell');

        if (select) {
            select.addEventListener('change', function () {
                select.classList.remove('is-invalid');
                const opt = select.selectedIndex > 0 ? select.options[select.selectedIndex] : null;
                if (opt) {
                    const sisa = Number(opt.getAttribute('data-sisa') || 0);
                    const satuan = opt.getAttribute('data-satuan') || '';
                    const harga = Number(opt.getAttribute('data-harga') || 0);
                    if (sisaCell) sisaCell.textContent = formatQty(sisa) + ' ' + satuan;
                    if (hargaCell) hargaCell.textContent = formatRp(harga);
                    if (qtyInput) qtyInput.max = String(sisa);
                } else {
                    if (sisaCell) sisaCell.textContent = '-';
                    if (hargaCell) hargaCell.textContent = 'Rp 0';
                    if (qtyInput) qtyInput.max = '';
                }
                updateDiffReturnSummary();
            });
        }

        if (qtyInput) {
            qtyInput.addEventListener('input', function () {
                qtyInput.classList.remove('is-invalid');
                updateDiffReturnSummary();
            });
        }

        if (removeBtn) {
            removeBtn.addEventListener('click', function () {
                tr.remove();
                updateDiffReturnSummary();
            });
        }

        tbody.appendChild(tr);
    };

    window.openReturnLoanModal = async function (transferId) {
        const modal = document.getElementById('modalReturnLoan');
        const form = document.getElementById('formReturnLoan');
        if (!modal || !form) return;

        currentReturnPinjamanId = transferId;
        currentReturnData = null;
        diffRowCounter = 0;
        isReturnSubmitting = false;
        setReturnSubmitState(false);
        hideReturnAlert();

        form.action = resolveUrl('returnStoreUrlTemplate', '/gudang/transfer/__ID__/return', transferId);

        const sameRadio = form.querySelector('input[name="return_mode"][value="SAME_ITEM"]');
        if (sameRadio) sameRadio.checked = true;
        switchReturnMode('SAME_ITEM');

        const sjInput = document.getElementById('returnSuratJalan');
        const catInput = document.getElementById('returnCatatan');
        if (sjInput) sjInput.value = '';
        if (catInput) catInput.value = '';

        const diffBody = document.getElementById('returnDiffItemBody');
        if (diffBody) diffBody.innerHTML = '';

        modal.style.display = 'flex';
        setReturnLoading(true);

        try {
            const url = resolveUrl('returnDataUrlTemplate', '/gudang/transfer/__ID__/return-data', transferId);
            const res = await fetch(url, {
                method: 'GET',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                cache: 'no-store'
            });
            const payload = await res.json().catch(function () { return null; });
            if (!res.ok || !payload || payload.status !== 'success' || !payload.data) {
                throw new Error((payload && payload.message) || 'Gagal memuat data pengembalian pinjaman.');
            }

            currentReturnData = payload.data;
            renderPinjamanHeader(currentReturnData);
            renderSameItemTable(currentReturnData);
            setReturnLoading(false);
        } catch (err) {
            setReturnLoading(false);
            const contentEl = document.getElementById('returnLoanContent');
            if (contentEl) contentEl.classList.add('is-hidden');
            showReturnAlert(err && err.message ? err.message : 'Terjadi kesalahan saat memuat data pinjaman.');
        }
    };

    window.closeReturnLoanModal = function () {
        const modal = document.getElementById('modalReturnLoan');
        if (modal) modal.style.display = 'none';
    };

    function collectAndValidateReturnPayload() {
        hideReturnAlert();
        const mode = getSelectedReturnMode();
        const items = [];

        if (mode === 'SAME_ITEM') {
            const rows = document.querySelectorAll('#returnSameItemBody tr[data-barang-id]');
            for (let i = 0; i < rows.length; i++) {
                const tr = rows[i];
                const barangId = Number(tr.getAttribute('data-barang-id') || 0);
                const sisaPinjam = Number(tr.getAttribute('data-sisa-pinjam') || 0);
                const batchSelect = tr.querySelector('.same-batch-select');
                const qtyInput = tr.querySelector('.same-qty-input');
                const qty = qtyInput && qtyInput.value !== '' ? Number(qtyInput.value) : 0;

                if (qty <= 0) {
                    continue;
                }

                if (!batchSelect || !batchSelect.value) {
                    if (batchSelect) batchSelect.classList.add('is-invalid');
                    return { error: 'Pilih batch di gudang peminjam untuk setiap barang yang diisi Qty Kembali.' };
                }

                const opt = batchSelect.options[batchSelect.selectedIndex];
                const stok = Number(opt.getAttribute('data-sisa') || 0);
                const grade = opt.getAttribute('data-grade') || 'NON-GRADE';

                if (qty > sisaPinjam + 0.0001) {
                    if (qtyInput) qtyInput.classList.add('is-invalid');
                    return { error: 'Qty Kembali tidak boleh melebihi sisa pinjaman (' + formatQty(sisaPinjam) + ').' };
                }
                if (qty > stok + 0.0001) {
                    if (qtyInput) qtyInput.classList.add('is-invalid');
                    return { error: 'Qty Kembali melebihi sisa stok batch terpilih (' + formatQty(stok) + ').' };
                }

                items.push({
                    barang_id: barangId,
                    batch_no: batchSelect.value,
                    grade_cd: grade,
                    qty_return: qty
                });
            }
        } else {
            const rows = document.querySelectorAll('#returnDiffItemBody tr');
            let totalNilai = 0;
            for (let i = 0; i < rows.length; i++) {
                const tr = rows[i];
                const select = tr.querySelector('.diff-batch-select');
                const qtyInput = tr.querySelector('.diff-qty-input');
                const qty = qtyInput && qtyInput.value !== '' ? Number(qtyInput.value) : 0;

                if ((!select || !select.value) && qty <= 0) {
                    continue;
                }

                if (!select || !select.value) {
                    if (select) select.classList.add('is-invalid');
                    return { error: 'Pilih barang dan batch pada baris pengembalian.' };
                }

                if (qty <= 0) {
                    if (qtyInput) qtyInput.classList.add('is-invalid');
                    return { error: 'Qty Kembali harus lebih besar dari 0.' };
                }

                const opt = select.options[select.selectedIndex];
                const barangId = Number(opt.getAttribute('data-barang-id') || 0);
                const batchNo = opt.getAttribute('data-batch-no') || '';
                const grade = opt.getAttribute('data-grade') || 'NON-GRADE';
                const stok = Number(opt.getAttribute('data-sisa') || 0);
                const harga = Number(opt.getAttribute('data-harga') || 0);

                if (qty > stok + 0.0001) {
                    if (qtyInput) qtyInput.classList.add('is-invalid');
                    return { error: 'Qty Kembali melebihi sisa stok batch (' + formatQty(stok) + ').' };
                }

                totalNilai += qty * harga;
                items.push({
                    barang_id: barangId,
                    batch_no: batchNo,
                    grade_cd: grade,
                    qty_return: qty
                });
            }

            const sisaPinjaman = currentReturnData && currentReturnData.pinjaman
                ? Number(currentReturnData.pinjaman.sisa_nilai_pinjaman || 0)
                : 0;
            if (totalNilai > sisaPinjaman + 1) {
                return {
                    error: 'Total nilai pengembalian (' + formatRp(totalNilai) + ') melebihi sisa nilai pinjaman (' + formatRp(sisaPinjaman) + ').'
                };
            }
        }

        if (items.length === 0) {
            return { error: 'Minimal isi 1 barang dengan Qty Kembali lebih dari 0.' };
        }

        const tglInput = document.getElementById('returnTransferTgl');
        const sjInput = document.getElementById('returnSuratJalan');
        const catInput = document.getElementById('returnCatatan');

        return {
            payload: {
                return_mode: mode,
                transfer_tgl: tglInput ? tglInput.value : '',
                no_surat_jalan: sjInput ? sjInput.value.trim() : '',
                catatan_txt: catInput ? catInput.value.trim() : '',
                items: items
            }
        };
    }

    document.addEventListener('DOMContentLoaded', function () {
        const form = document.getElementById('formReturnLoan');
        if (!form) return;

        form.querySelectorAll('input[name="return_mode"]').forEach(function (radio) {
            radio.addEventListener('change', function () {
                switchReturnMode(radio.value);
            });
        });

        form.addEventListener('submit', async function (e) {
            e.preventDefault();
            if (isReturnSubmitting || !currentReturnPinjamanId) return;

            const result = collectAndValidateReturnPayload();
            if (result.error) {
                showReturnAlert(result.error);
                return;
            }

            setReturnSubmitState(true);
            try {
                const csrfMeta = document.querySelector('meta[name="csrf-token"]');
                const csrfToken = csrfMeta ? csrfMeta.getAttribute('content') : '';
                const url = resolveUrl('returnStoreUrlTemplate', '/gudang/transfer/__ID__/return', currentReturnPinjamanId);

                const res = await fetch(url, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: JSON.stringify(result.payload)
                });

                const data = await res.json().catch(function () { return null; });
                if (!res.ok || !data || data.status !== 'success') {
                    throw new Error((data && data.message) || 'Gagal memproses pengembalian barang.');
                }

                window.closeReturnLoanModal();
                window.location.reload();
            } catch (err) {
                setReturnSubmitState(false);
                showReturnAlert(err && err.message ? err.message : 'Terjadi kesalahan saat menyimpan pengembalian.');
            }
        });
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            window.closeReturnLoanModal();
        }
    });
})();
