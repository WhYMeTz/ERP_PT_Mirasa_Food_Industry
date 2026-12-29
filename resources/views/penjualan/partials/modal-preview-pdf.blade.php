{{-- MODAL POPUP PRATINJAU DOKUMEN RESMI (STANDAR MODAL HACCP / ERP MIRASA) --}}
<div id="modalPreviewPenjualanPdf"
     style="display: none; position: fixed; inset: 0; z-index: 10100; background: rgba(15, 23, 42, 0.7); backdrop-filter: blur(4px); align-items: center; justify-content: center; padding: 1.25rem;"
     onclick="if (event.target === this) closePenjualanPdfModal();">
    <div id="pjDocPdfDialog" style="width: 100%; max-width: 960px; height: 92vh; max-height: 94vh; background: #ffffff; border-radius: 12px; box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25); border: 1px solid #cbd5e1; display: flex; flex-direction: column; overflow: hidden; transition: max-width 0.15s ease;">
        {{-- HEADER TOOLBAR MODAL --}}
        <div style="padding: 0.85rem 1.25rem; background: #ffffff; color: #0f172a; display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid #e2e8f0; flex-wrap: wrap; gap: 0.75rem;">
            <div style="display: flex; align-items: center; gap: 0.65rem; min-width: 0; flex: 1;">
                <div style="width: 36px; height: 36px; border-radius: 8px; background: #f8fafc; color: #0f172a; border: 1px solid #e2e8f0; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                    <svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                    </svg>
                </div>
                <div style="min-width: 0;">
                    <h3 style="font-size: 0.98rem; font-weight: 800; color: #0f172a; margin: 0; line-height: 1.3; display: flex; align-items: center; gap: 0.5rem; flex-wrap: wrap;">
                        <span id="pjDocPdfTitle">Pratinjau Dokumen</span>
                        <span id="pjDocPdfBadge" style="display: none; font-family: monospace; color: #0f172a; background: #f8fafc; border: 1px solid #e2e8f0; padding: 0.1rem 0.45rem; border-radius: 4px; font-size: 0.85rem; font-weight: 800;">-</span>
                    </h3>
                    <p style="margin: 0; font-size: 0.75rem; color: #64748b;">
                        Dokumen Resmi PT Mirasa Food Industry
                    </p>
                </div>
            </div>

            <div style="display: flex; align-items: center; gap: 0.5rem; flex-wrap: wrap; flex-shrink: 0;">
                <button type="button" onclick="printPenjualanPdfModal()"
                        style="background: #ffffff; border: 1px solid #cbd5e1; color: #0f172a; font-weight: 700; font-size: 0.8rem; display: inline-flex; align-items: center; gap: 0.35rem; padding: 0.42rem 0.8rem; border-radius: 6px; cursor: pointer;">
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/>
                    </svg>
                    <span>Cetak / Print</span>
                </button>
                <a id="pjDocPdfDownloadLink" href="#" download
                   style="background: #0f172a; border: 1px solid #0f172a; color: #ffffff; font-weight: 700; font-size: 0.8rem; display: inline-flex; align-items: center; gap: 0.35rem; padding: 0.42rem 0.8rem; border-radius: 6px; text-decoration: none;">
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                    </svg>
                    <span>Download PDF</span>
                </a>
                <a id="pjDocPdfNewTabLink" href="#" target="_blank" rel="noopener noreferrer"
                   style="display: none; background: #0f172a; border: 1px solid #0f172a; color: #ffffff; font-weight: 700; font-size: 0.8rem; align-items: center; gap: 0.35rem; padding: 0.42rem 0.8rem; border-radius: 6px; text-decoration: none;">
                    <span>Tab Baru</span>
                </a>
                <button type="button" onclick="closePenjualanPdfModal()"
                        style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 6px; width: 32px; height: 32px; display: flex; align-items: center; justify-content: center; cursor: pointer; color: #475569; font-size: 1.25rem; font-weight: 700; line-height: 1;"
                        title="Tutup Popup (Esc)">
                    &times;
                </button>
            </div>
        </div>

        {{-- BODY MODAL: KERTAS DOKUMEN --}}
        <div style="flex: 1; background: #f8fafc; position: relative; overflow: hidden;">
            <div id="pjDocPdfLoading" style="position: absolute; inset: 0; display: flex; flex-direction: column; align-items: center; justify-content: center; color: #64748b; font-size: 0.85rem; font-weight: 600; background: #f8fafc; z-index: 1;">
                Mempersiapkan lembar dokumen...
            </div>
            <iframe id="pjDocPdfIframe"
                    src="about:blank"
                    title="Pratinjau Dokumen"
                    style="width: 100%; height: 100%; border: none; position: relative; z-index: 2; background: transparent;"
                    onload="if (this.src && this.src !== 'about:blank') { const l = document.getElementById('pjDocPdfLoading'); if (l) l.style.display = 'none'; }"></iframe>
        </div>

        {{-- FOOTER MODAL --}}
        <div style="padding: 0.75rem 1.25rem; background: #ffffff; border-top: 1px solid #e2e8f0; display: flex; justify-content: flex-end; align-items: center;">
            <button type="button" onclick="closePenjualanPdfModal()"
                    style="background: #ffffff; border: 1px solid #cbd5e1; color: #0f172a; font-weight: 600; font-size: 0.8rem; padding: 0.42rem 0.95rem; border-radius: 6px; cursor: pointer;">
                Tutup Dokumen
            </button>
        </div>
    </div>
</div>

<script>
    if (!window.__penjualanPdfModalBound) {
        window.__penjualanPdfModalBound = true;

        window.openPenjualanPdfModal = function (pdfUrl, titleText, docNo, downloadUrl) {
            const modal = document.getElementById('modalPreviewPenjualanPdf');
            const iframe = document.getElementById('pjDocPdfIframe');
            const loading = document.getElementById('pjDocPdfLoading');
            const titleEl = document.getElementById('pjDocPdfTitle');
            const badgeEl = document.getElementById('pjDocPdfBadge');
            const newTab = document.getElementById('pjDocPdfNewTabLink');
            const dlLink = document.getElementById('pjDocPdfDownloadLink');

            if (!modal || !iframe) {
                window.open(pdfUrl, '_blank');
                return;
            }

            if (typeof window.closeSmartActionDropdown === 'function') window.closeSmartActionDropdown();
            if (typeof window.closeAllActionDropdowns === 'function') window.closeAllActionDropdowns();
            document.querySelectorAll('.action-dropdown-menu.show, .action-dropdown-menu.open, .action-dropdown-menu.is-open').forEach((menu) => {
                menu.classList.remove('show', 'open', 'is-open');
                menu.style.display = '';
            });

            let cleanTitle = titleText || 'Pratinjau Dokumen';
            let resolvedDocNo = docNo || '';
            if (!resolvedDocNo && cleanTitle.includes('—')) {
                const parts = cleanTitle.split('—');
                cleanTitle = parts[0].trim();
                resolvedDocNo = parts.slice(1).join('—').trim();
            }

            if (titleEl) titleEl.textContent = cleanTitle;
            if (badgeEl) {
                if (resolvedDocNo) {
                    badgeEl.textContent = resolvedDocNo;
                    badgeEl.style.display = 'inline-block';
                } else {
                    badgeEl.style.display = 'none';
                }
            }

            const isHtmlPrintPreview = pdfUrl.includes('preview_doc=1');
            const isHtmlPdfPreview = pdfUrl.includes('preview_html=1');
            const dialogEl = document.getElementById('pjDocPdfDialog');
            if (dialogEl) {
                dialogEl.style.maxWidth = isHtmlPdfPreview ? '1220px' : '960px';
            }
            const resolvedDownloadUrl = downloadUrl || (isHtmlPdfPreview ? pdfUrl.replace(/([?&])preview_html=1(&|$)/, (m, p1, p2) => p2 ? p1 : '') : pdfUrl);
            if (dlLink) {
                dlLink.style.display = isHtmlPrintPreview ? 'none' : 'inline-flex';
                dlLink.href = resolvedDownloadUrl;
            }
            if (newTab) {
                newTab.style.display = isHtmlPrintPreview ? 'inline-flex' : 'none';
                newTab.href = pdfUrl;
            }
            if (loading) loading.style.display = 'flex';

            const cleanPdfUrl = (isHtmlPrintPreview || isHtmlPdfPreview || pdfUrl.includes('#'))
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
            const docNo = link.getAttribute('data-pdf-docno') || '';
            const downloadUrl = link.getAttribute('data-pdf-download') || '';
            window.openPenjualanPdfModal(href, title, docNo, downloadUrl);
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
