{{-- MODAL PRATINJAU PDF DOKUMEN PENJUALAN (REUSABLE: PO, SURAT JALAN, DAFTAR MUAT, FAKTUR) --}}
<div id="modalPreviewPenjualanPdf"
     style="display: none; position: fixed; inset: 0; z-index: 10100; background: rgba(15, 23, 42, 0.58); backdrop-filter: blur(3px); align-items: center; justify-content: center; padding: 1rem;"
     onclick="if (event.target === this) closePenjualanPdfModal();">
    <div style="width: 100%; max-width: 920px; height: 88vh; max-height: 760px; background: #ffffff; border-radius: 14px; box-shadow: 0 25px 50px -12px rgba(15, 23, 42, 0.35); border: 1px solid #e2e8f0; display: flex; flex-direction: column; overflow: hidden;">
        {{-- Header --}}
        <div style="padding: 0.75rem 1.1rem; background: #f8fafc; border-bottom: 1px solid #e2e8f0; display: flex; justify-content: space-between; align-items: center; gap: 0.75rem; flex-wrap: wrap;">
            <div style="display: flex; align-items: center; gap: 0.6rem; min-width: 0; flex: 1;">
                <div style="display: flex; gap: 6px; margin-right: 4px; flex-shrink: 0;">
                    <button type="button" onclick="closePenjualanPdfModal()" title="Tutup" style="width: 12px; height: 12px; border-radius: 9999px; background: #ef4444; border: none; cursor: pointer; padding: 0;"></button>
                    <span style="width: 12px; height: 12px; border-radius: 9999px; background: #f59e0b; display: inline-block;"></span>
                    <span style="width: 12px; height: 12px; border-radius: 9999px; background: #22c55e; display: inline-block;"></span>
                </div>
                <strong style="font-size: 0.875rem; color: #0f172a; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                    <span id="pjDocPdfTitle">Pratinjau Dokumen PDF</span>
                </strong>
            </div>

            <div style="display: flex; align-items: center; gap: 0.45rem; flex-shrink: 0;">
                <button type="button" onclick="printPenjualanPdfModal()"
                        style="padding: 0.38rem 0.85rem; font-size: 0.78rem; border-radius: 9999px; background: #0f172a; color: #ffffff; border: 1px solid #0f172a; font-weight: 600; cursor: pointer; display: inline-flex; align-items: center; gap: 0.35rem;">
                    <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/>
                    </svg>
                    <span>Cetak</span>
                </button>
                <a id="pjDocPdfDownloadLink" href="#" download
                   style="padding: 0.38rem 0.85rem; font-size: 0.78rem; border-radius: 9999px; background: #ffffff; color: #334155; border: 1px solid #cbd5e1; font-weight: 600; text-decoration: none; display: inline-flex; align-items: center; gap: 0.35rem;">
                    <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                    </svg>
                    <span>Unduh</span>
                </a>
                <a id="pjDocPdfNewTabLink" href="#" target="_blank" rel="noopener noreferrer"
                   style="padding: 0.38rem 0.85rem; font-size: 0.78rem; border-radius: 9999px; background: #ffffff; color: #334155; border: 1px solid #cbd5e1; font-weight: 600; text-decoration: none; display: inline-flex; align-items: center; gap: 0.3rem;">
                    <span>Tab Baru</span>
                </a>
                <button type="button" onclick="closePenjualanPdfModal()"
                        style="padding: 0.38rem 0.85rem; font-size: 0.78rem; border-radius: 9999px; background: #ffffff; color: #334155; border: 1px solid #cbd5e1; font-weight: 600; cursor: pointer;">
                    Tutup
                </button>
            </div>
        </div>

        {{-- Body PDF Iframe --}}
        <div style="flex: 1; background: #334155; position: relative;">
            <div id="pjDocPdfLoading" style="position: absolute; inset: 0; display: flex; align-items: center; justify-content: center; color: #e2e8f0; font-size: 0.85rem; font-weight: 600;">
                Memuat pratinjau dokumen PDF...
            </div>
            <iframe id="pjDocPdfIframe"
                    src="about:blank"
                    title="Pratinjau Dokumen PDF"
                    style="width: 100%; height: 100%; border: none; position: relative; z-index: 2;"
                    onload="if (this.src && this.src !== 'about:blank') { const l = document.getElementById('pjDocPdfLoading'); if (l) l.style.display = 'none'; }"></iframe>
        </div>
    </div>
</div>

<script>
    if (!window.__penjualanPdfModalBound) {
        window.__penjualanPdfModalBound = true;

        window.openPenjualanPdfModal = function (pdfUrl, titleText) {
            const modal = document.getElementById('modalPreviewPenjualanPdf');
            const iframe = document.getElementById('pjDocPdfIframe');
            const loading = document.getElementById('pjDocPdfLoading');
            const titleEl = document.getElementById('pjDocPdfTitle');
            const newTab = document.getElementById('pjDocPdfNewTabLink');
            const dlLink = document.getElementById('pjDocPdfDownloadLink');

            if (!modal || !iframe) {
                window.open(pdfUrl, '_blank');
                return;
            }

            // Tutup semua action dropdown yang mungkin sedang terbuka
            if (typeof window.closeSmartActionDropdown === 'function') window.closeSmartActionDropdown();
            if (typeof window.closeAllActionDropdowns === 'function') window.closeAllActionDropdowns();
            document.querySelectorAll('.action-dropdown-menu.show, .action-dropdown-menu.open, .action-dropdown-menu.is-open').forEach((menu) => {
                menu.classList.remove('show', 'open', 'is-open');
                menu.style.display = '';
            });

            if (titleEl) titleEl.textContent = titleText || 'Pratinjau Dokumen PDF';
            if (newTab) newTab.href = pdfUrl;
            if (dlLink) dlLink.href = pdfUrl;
            if (loading) loading.style.display = 'flex';

            const cleanPdfUrl = pdfUrl.includes('#')
                ? pdfUrl
                : `${pdfUrl}#navpanes=0&view=Fit`;
            iframe.src = cleanPdfUrl;
            modal.style.display = 'flex';
            document.body.style.overflow = 'hidden';
        };

        window.printPenjualanPdfModal = function () {
            const iframe = document.getElementById('pjDocPdfIframe');
            const newTab = document.getElementById('pjDocPdfNewTabLink');
            if (!iframe || !iframe.contentWindow) {
                if (newTab && newTab.href) window.open(newTab.href, '_blank');
                return;
            }
            try {
                iframe.contentWindow.focus();
                iframe.contentWindow.print();
            } catch (e) {
                if (newTab && newTab.href) window.open(newTab.href, '_blank');
            }
        };

        window.closePenjualanPdfModal = function () {
            const modal = document.getElementById('modalPreviewPenjualanPdf');
            const iframe = document.getElementById('pjDocPdfIframe');
            if (modal) modal.style.display = 'none';
            if (iframe) iframe.src = 'about:blank';
            const detailModal = document.getElementById('modalDetailSo');
            if (!detailModal || detailModal.style.display !== 'flex') {
                document.body.style.overflow = '';
            }
        };

        document.addEventListener('click', function (e) {
            if (e.metaKey || e.ctrlKey || e.shiftKey || e.altKey || e.button !== 0) return;
            const link = e.target.closest('a[data-pdf-preview]');
            if (!link) return;
            const href = link.getAttribute('href');
            if (!href || href === '#') return;
            e.preventDefault();
            const title = link.getAttribute('data-pdf-title') || link.getAttribute('title') || link.textContent.trim();
            window.openPenjualanPdfModal(href, title);
        });

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') {
                const modal = document.getElementById('modalPreviewPenjualanPdf');
                if (modal && modal.style.display === 'flex') {
                    e.stopImmediatePropagation();
                    window.closePenjualanPdfModal();
                }
            }
        }, true);
    }
</script>
