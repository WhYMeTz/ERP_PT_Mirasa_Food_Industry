{{-- MODAL KONFIRMASI SIMPAN STANDAR ERP (MONOKROM OBSIDIAN SLATE) --}}
<div id="erpSubmitConfirmBackdrop" style="display: none; position: fixed; inset: 0; background: rgba(15, 23, 42, 0.55); backdrop-filter: blur(4px); -webkit-backdrop-filter: blur(4px); z-index: 99998; align-items: center; justify-content: center; padding: 1rem;">
    <div id="erpSubmitConfirmDialog" role="dialog" aria-modal="true" aria-labelledby="erpSubmitConfirmTitle" style="width: 100%; max-width: 460px; background: #ffffff; border: 1px solid #e2e8f0; border-radius: 16px; box-shadow: 0 24px 55px rgba(15, 23, 42, 0.24); overflow: hidden; font-family: inherit;">
        {{-- Header --}}
        <div style="padding: 1.15rem 1.35rem 0.9rem; border-bottom: 1px solid #f1f5f9; display: flex; align-items: flex-start; gap: 0.75rem;">
            <div style="width: 38px; height: 38px; border-radius: 10px; background: #f1f5f9; border: 1px solid #e2e8f0; color: #0f172a; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                <svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </div>
            <div style="flex: 1; min-width: 0;">
                <h3 id="erpSubmitConfirmTitle" style="margin: 0; font-size: 1rem; font-weight: 800; color: #0f172a; line-height: 1.3;">Konfirmasi Simpan Dokumen</h3>
                <p id="erpSubmitConfirmSubtitle" style="margin: 0.2rem 0 0; font-size: 0.8rem; color: #64748b; line-height: 1.4;">Pastikan seluruh data sudah sesuai sebelum menyimpan.</p>
            </div>
        </div>

        {{-- Body Summary --}}
        <div style="padding: 1rem 1.35rem;">
            <div id="erpSubmitConfirmSummary" style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px; padding: 0.75rem 0.95rem; display: flex; flex-direction: column; gap: 0.45rem;"></div>
            <p id="erpSubmitConfirmNote" style="margin: 0.75rem 0 0; font-size: 0.76rem; color: #64748b; line-height: 1.45; display: none;"></p>
        </div>

        {{-- Footer Actions --}}
        <div style="padding: 0.85rem 1.35rem 1.1rem; border-top: 1px solid #f1f5f9; display: flex; justify-content: flex-end; gap: 0.6rem; background: #ffffff;">
            <button type="button" id="erpSubmitConfirmCancel" style="background: #ffffff; color: #334155; border: 1px solid #cbd5e1; border-radius: 9999px; padding: 0.5rem 1.15rem; font-size: 0.8125rem; font-weight: 600; cursor: pointer;">
                Periksa Kembali
            </button>
            <button type="button" id="erpSubmitConfirmOk" style="background: #0f172a; color: #ffffff; border: 1px solid #0f172a; border-radius: 9999px; padding: 0.5rem 1.25rem; font-size: 0.8125rem; font-weight: 700; cursor: pointer; display: inline-flex; align-items: center; gap: 0.4rem;">
                <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                <span id="erpSubmitConfirmOkText">Ya, Simpan Dokumen</span>
            </button>
        </div>
    </div>
</div>

<script>
(function () {
    if (window.openErpSubmitConfirm) return;

    let activeOnConfirm = null;

    function getEls() {
        return {
            backdrop: document.getElementById('erpSubmitConfirmBackdrop'),
            title: document.getElementById('erpSubmitConfirmTitle'),
            subtitle: document.getElementById('erpSubmitConfirmSubtitle'),
            summary: document.getElementById('erpSubmitConfirmSummary'),
            note: document.getElementById('erpSubmitConfirmNote'),
            btnCancel: document.getElementById('erpSubmitConfirmCancel'),
            btnOk: document.getElementById('erpSubmitConfirmOk'),
            btnOkText: document.getElementById('erpSubmitConfirmOkText'),
        };
    }

    function escapeText(str) {
        const div = document.createElement('div');
        div.textContent = str == null ? '' : String(str);
        return div.innerHTML;
    }

    window.closeErpSubmitConfirm = function () {
        const els = getEls();
        if (els.backdrop) els.backdrop.style.display = 'none';
        activeOnConfirm = null;
    };

    window.openErpSubmitConfirm = function (opts) {
        const els = getEls();
        if (!els.backdrop) {
            if (typeof opts?.onConfirm === 'function') opts.onConfirm();
            return;
        }

        els.title.textContent = opts?.title || 'Konfirmasi Simpan Dokumen';
        els.subtitle.textContent = opts?.subtitle || 'Apakah Anda yakin seluruh data sudah benar dan siap disimpan?';
        els.btnOkText.textContent = opts?.confirmLabel || 'Ya, Simpan Dokumen';

        const rows = Array.isArray(opts?.summaryRows) ? opts.summaryRows : [];
        els.summary.innerHTML = rows.map(r => {
            const isTotal = !!r.highlight;
            const borderTop = isTotal ? 'border-top: 1px dashed #cbd5e1; padding-top: 0.45rem; margin-top: 0.15rem;' : '';
            const valStyle = isTotal
                ? 'font-size: 0.95rem; font-weight: 800; color: #0f172a; font-variant-numeric: tabular-nums;'
                : 'font-size: 0.8125rem; font-weight: 700; color: #0f172a; text-align: right;';
            return `<div style="display: flex; justify-content: space-between; align-items: center; gap: 0.75rem; ${borderTop}">
                <span style="font-size: 0.775rem; color: #64748b; font-weight: 600;">${escapeText(r.label)}</span>
                <span style="${valStyle}">${escapeText(r.value)}</span>
            </div>`;
        }).join('');

        if (opts?.note) {
            els.note.textContent = opts.note;
            els.note.style.display = 'block';
        } else {
            els.note.style.display = 'none';
        }

        activeOnConfirm = typeof opts?.onConfirm === 'function' ? opts.onConfirm : null;
        els.backdrop.style.display = 'flex';
        setTimeout(() => { try { els.btnOk.focus(); } catch (e) {} }, 20);
    };

    document.addEventListener('DOMContentLoaded', function () {
        const els = getEls();
        if (!els.backdrop) return;

        els.btnCancel.addEventListener('click', window.closeErpSubmitConfirm);
        els.backdrop.addEventListener('click', function (e) {
            if (e.target === els.backdrop) window.closeErpSubmitConfirm();
        });
        els.btnOk.addEventListener('click', function () {
            const cb = activeOnConfirm;
            window.closeErpSubmitConfirm();
            if (cb) cb();
        });
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && els.backdrop.style.display === 'flex') {
                window.closeErpSubmitConfirm();
            }
        });
    });
})();
</script>
