{{-- MODAL PREVIEW PDF NOTA KONTAN (POP-UP TANPA BUKA TAB BARU) --}}
<div id="modalPreviewNotaPdf"
     style="display: none; position: fixed; inset: 0; z-index: 1050; background: rgba(15, 23, 42, 0.55); backdrop-filter: blur(3px); align-items: center; justify-content: center; padding: 1rem;"
     onclick="if (event.target === this) closeNotaPdfModal();">
    <div style="width: 100%; max-width: 780px; height: 82vh; max-height: 640px; background: #ffffff; border-radius: 14px; box-shadow: 0 25px 50px -12px rgba(15, 23, 42, 0.35); border: 1px solid #e2e8f0; display: flex; flex-direction: column; overflow: hidden;">
        {{-- Header --}}
        <div style="padding: 0.75rem 1.1rem; background: #f8fafc; border-bottom: 1px solid #e2e8f0; display: flex; justify-content: space-between; align-items: center; gap: 0.75rem;">
            <div style="display: flex; align-items: center; gap: 0.6rem;">
                <div style="display: flex; gap: 6px; margin-right: 4px;">
                    <button type="button" onclick="closeNotaPdfModal()" title="Tutup" style="width: 12px; height: 12px; border-radius: 9999px; background: #ef4444; border: none; cursor: pointer;"></button>
                    <span style="width: 12px; height: 12px; border-radius: 9999px; background: #f59e0b; display: inline-block;"></span>
                    <span style="width: 12px; height: 12px; border-radius: 9999px; background: #22c55e; display: inline-block;"></span>
                </div>
                <strong style="font-size: 0.875rem; color: #0f172a;">
                    Pratinjau Nota Kontan: <span id="notaModalNo" style="font-family: monospace;">-</span>
                </strong>
            </div>

            <div style="display: flex; align-items: center; gap: 0.45rem;">
                <a id="notaModalNewTabLink" href="#" target="_blank" rel="noopener noreferrer" style="padding: 0.38rem 0.85rem; font-size: 0.78rem; border-radius: 9999px; background: #ffffff; color: #334155; border: 1px solid #cbd5e1; font-weight: 600; text-decoration: none; display: inline-flex; align-items: center; gap: 0.3rem;">
                    <span>Tab Baru</span>
                </a>
                <button type="button" onclick="closeNotaPdfModal()" style="padding: 0.38rem 0.85rem; font-size: 0.78rem; border-radius: 9999px; background: #ffffff; color: #334155; border: 1px solid #cbd5e1; font-weight: 600; cursor: pointer;">
                    Tutup
                </button>
            </div>
        </div>

        {{-- Body PDF Iframe --}}
        <div style="flex: 1; background: #334155; position: relative;">
            <div id="notaPdfLoading" style="position: absolute; inset: 0; display: flex; align-items: center; justify-content: center; color: #e2e8f0; font-size: 0.85rem; font-weight: 600;">
                Memuat dokumen PDF Nota Kontan...
            </div>
            <iframe id="notaPdfIframe"
                    src="about:blank"
                    title="Pratinjau PDF Nota Kontan"
                    style="width: 100%; height: 100%; border: none; position: relative; z-index: 2;"
                    onload="if (this.src && this.src !== 'about:blank') { const l = document.getElementById('notaPdfLoading'); if (l) l.style.display = 'none'; }"></iframe>
        </div>
    </div>
</div>

<script>
    function openNotaPdfModal(pdfUrl, docNo) {
        const modal = document.getElementById('modalPreviewNotaPdf');
        const iframe = document.getElementById('notaPdfIframe');
        const loading = document.getElementById('notaPdfLoading');
        const noEl = document.getElementById('notaModalNo');
        const newTab = document.getElementById('notaModalNewTabLink');
        if (!modal || !iframe) {
            window.open(pdfUrl, '_blank');
            return;
        }
        if (noEl) noEl.textContent = docNo || '-';
        if (newTab) newTab.href = pdfUrl;
        if (loading) loading.style.display = 'flex';
        const cleanPdfUrl = pdfUrl.includes('#')
            ? pdfUrl
            : `${pdfUrl}#navpanes=0&view=Fit`;
        iframe.src = cleanPdfUrl;
        modal.style.display = 'flex';
        document.body.style.overflow = 'hidden';
    }

    function closeNotaPdfModal() {
        const modal = document.getElementById('modalPreviewNotaPdf');
        const iframe = document.getElementById('notaPdfIframe');
        if (modal) modal.style.display = 'none';
        if (iframe) iframe.src = 'about:blank';
        document.body.style.overflow = '';
    }

    function printNotaPdfIframe() {
        const iframe = document.getElementById('notaPdfIframe');
        if (iframe && iframe.contentWindow) {
            iframe.contentWindow.focus();
            iframe.contentWindow.print();
        }
    }

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            const modal = document.getElementById('modalPreviewNotaPdf');
            if (modal && modal.style.display === 'flex') {
                closeNotaPdfModal();
            }
        }
    });
</script>
