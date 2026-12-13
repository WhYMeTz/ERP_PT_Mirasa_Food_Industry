(function () {
    'use strict';

    function initQcReturReplace() {
        const wrap = document.getElementById('qcReturReplaceWrap');
        const select = document.getElementById('qcReturSelect');
        if (!wrap || !select) {
            return;
        }

        const openReplaceUrl = select.getAttribute('data-open-replace-url') || '';
        const initialReturId = select.getAttribute('data-initial-retur-id') || '';
        const infoEl = document.getElementById('qcReturReplaceInfo');
        const supplierSelect = document.querySelector('select[name="supplier_id"]');
        const poSelect = document.querySelector('select[name="po_id"]');

        if (!openReplaceUrl || !supplierSelect) {
            return;
        }

        function fetchReturs() {
            const supplierId = supplierSelect.value;
            const poId = poSelect ? poSelect.value : '';

            if (!supplierId) {
                const keepSelected = initialReturId && select.value === initialReturId;
                if (!keepSelected) {
                    select.innerHTML = '<option value="">-- Tidak Ditautkan ke Retur --</option>';
                    select.value = '';
                    wrap.style.display = 'none';
                    if (infoEl) infoEl.textContent = '';
                }
                return;
            }

            const params = new URLSearchParams({ supplier_id: String(supplierId) });
            if (poId) {
                params.set('po_id', String(poId));
            }

            fetch(`${openReplaceUrl}?${params.toString()}`, { headers: { 'Accept': 'application/json' } })
                .then(res => res.json())
                .then(json => {
                    const returs = Array.isArray(json.returs) ? json.returs : [];
                    const currentVal = select.value || initialReturId || '';
                    const preservedOpt = currentVal
                        ? Array.from(select.options).find(o => o.value === String(currentVal))
                        : null;
                    const preservedText = preservedOpt ? preservedOpt.textContent : '';

                    select.innerHTML = '<option value="">-- Tidak Ditautkan ke Retur --</option>';
                    let foundSelected = false;

                    returs.forEach(r => {
                        const opt = document.createElement('option');
                        opt.value = String(r.retur_id);
                        const poTag = r.po_no ? `PO ${r.po_no}` : 'Non-PO';
                        opt.textContent = `${r.retur_no} • ${poTag} (${r.retur_tgl_fmt || '-'} | Sisa: ${Number(r.total_sisa_qty || 0).toLocaleString('id-ID')})`;
                        if (currentVal && String(r.retur_id) === String(currentVal)) {
                            opt.selected = true;
                            foundSelected = true;
                        }
                        select.appendChild(opt);
                    });

                    if (currentVal && !foundSelected && preservedText) {
                        const opt = document.createElement('option');
                        opt.value = String(currentVal);
                        opt.textContent = preservedText;
                        opt.selected = true;
                        select.appendChild(opt);
                        foundSelected = true;
                    }

                    wrap.style.display = (returs.length > 0 || foundSelected) ? 'block' : 'none';
                    if (infoEl) {
                        infoEl.textContent = returs.length > 0
                            ? `${returs.length} retur REPLACE terbuka ditemukan untuk supplier ini.`
                            : '';
                    }
                })
                .catch(() => {});
        }

        supplierSelect.addEventListener('change', fetchReturs);
        if (poSelect) {
            poSelect.addEventListener('change', fetchReturs);
        }

        if (supplierSelect.value) {
            fetchReturs();
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initQcReturReplace);
    } else {
        initQcReturReplace();
    }
})();
