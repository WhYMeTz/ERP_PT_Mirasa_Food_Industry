{{-- MODAL PREVIEW PDF LAYOUT FAKTUR & SURAT JALAN CUSTOMER (POP-UP TANPA BUKA TAB BARU) --}}
<div id="modalPreviewCustomerDocPdf"
     style="display: none; position: fixed; inset: 0; z-index: 1050; background: rgba(15, 23, 42, 0.55); backdrop-filter: blur(3px); align-items: center; justify-content: center; padding: 1rem;"
     onclick="if (event.target === this) closeCustomerDocPdfModal();">
    <div style="width: 100%; max-width: 860px; height: 86vh; max-height: 700px; background: #ffffff; border-radius: 14px; box-shadow: 0 25px 50px -12px rgba(15, 23, 42, 0.35); border: 1px solid #e2e8f0; display: flex; flex-direction: column; overflow: hidden;">
        {{-- Header --}}
        <div style="padding: 0.75rem 1.1rem; background: #f8fafc; border-bottom: 1px solid #e2e8f0; display: flex; justify-content: space-between; align-items: center; gap: 0.75rem;">
            <div style="display: flex; align-items: center; gap: 0.6rem; min-width: 0;">
                <div style="display: flex; gap: 6px; margin-right: 4px; flex-shrink: 0;">
                    <button type="button" onclick="closeCustomerDocPdfModal()" title="Tutup" style="width: 12px; height: 12px; border-radius: 9999px; background: #ef4444; border: none; cursor: pointer;"></button>
                    <span style="width: 12px; height: 12px; border-radius: 9999px; background: #f59e0b; display: inline-block;"></span>
                    <span style="width: 12px; height: 12px; border-radius: 9999px; background: #22c55e; display: inline-block;"></span>
                </div>
                <strong style="font-size: 0.875rem; color: #0f172a; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                    <span id="custDocPdfTitle">Pratinjau Dokumen</span>
                </strong>
            </div>

            <div style="display: flex; align-items: center; gap: 0.45rem; flex-shrink: 0;">
                <div id="custDocTaxToggle" style="display: none; align-items: center; background: #e2e8f0; border-radius: 9999px; padding: 2px; gap: 2px;">
                    <button type="button" id="custDocTaxBtnPpn" onclick="switchCustomerDocTaxMode('ppn')"
                            style="padding: 0.28rem 0.7rem; font-size: 0.74rem; border-radius: 9999px; border: none; font-weight: 700; cursor: pointer; background: transparent; color: #475569; transition: all 0.15s;">
                        PPN (PM.A)
                    </button>
                    <button type="button" id="custDocTaxBtnNonPpn" onclick="switchCustomerDocTaxMode('non_ppn')"
                            style="padding: 0.28rem 0.7rem; font-size: 0.74rem; border-radius: 9999px; border: none; font-weight: 700; cursor: pointer; background: transparent; color: #475569; transition: all 0.15s;">
                        Non-PPN (PM.B)
                    </button>
                </div>
                <a id="custDocPdfNewTabLink" href="#" target="_blank" rel="noopener noreferrer" style="padding: 0.38rem 0.85rem; font-size: 0.78rem; border-radius: 9999px; background: #ffffff; color: #334155; border: 1px solid #cbd5e1; font-weight: 600; text-decoration: none; display: inline-flex; align-items: center; gap: 0.3rem;">
                    <span>Tab Baru</span>
                </a>
                <button type="button" onclick="closeCustomerDocPdfModal()" style="padding: 0.38rem 0.85rem; font-size: 0.78rem; border-radius: 9999px; background: #ffffff; color: #334155; border: 1px solid #cbd5e1; font-weight: 600; cursor: pointer;">
                    Tutup
                </button>
            </div>
        </div>

        {{-- Body PDF Iframe --}}
        <div style="flex: 1; background: #334155; position: relative;">
            <div id="custDocPdfLoading" style="position: absolute; inset: 0; display: flex; align-items: center; justify-content: center; color: #e2e8f0; font-size: 0.85rem; font-weight: 600;">
                Memuat pratinjau dokumen PDF...
            </div>
            <iframe id="custDocPdfIframe"
                    src="about:blank"
                    title="Pratinjau Layout Dokumen PDF"
                    style="width: 100%; height: 100%; border: none; position: relative; z-index: 2;"
                    onload="if (this.src && this.src !== 'about:blank') { const l = document.getElementById('custDocPdfLoading'); if (l) l.style.display = 'none'; }"></iframe>
        </div>
    </div>
</div>

<script>
    let _custDocBaseUrl = '';

    function _applyCustomerDocTaxButtonStyle(activeMode) {
        const btnPpn = document.getElementById('custDocTaxBtnPpn');
        const btnNon = document.getElementById('custDocTaxBtnNonPpn');
        if (!btnPpn || !btnNon) return;
        const setActive = (btn, isActive) => {
            btn.style.background = isActive ? '#0f172a' : 'transparent';
            btn.style.color = isActive ? '#ffffff' : '#475569';
        };
        setActive(btnPpn, activeMode === 'ppn');
        setActive(btnNon, activeMode === 'non_ppn');
    }

    function _buildCustomerDocUrl(baseUrl, mode) {
        if (!mode) return baseUrl;
        const sep = baseUrl.includes('?') ? '&' : '?';
        return `${baseUrl}${sep}tipe=${encodeURIComponent(mode)}`;
    }

    function switchCustomerDocTaxMode(mode) {
        if (!_custDocBaseUrl) return;
        const iframe = document.getElementById('custDocPdfIframe');
        const loading = document.getElementById('custDocPdfLoading');
        const newTab = document.getElementById('custDocPdfNewTabLink');
        const targetUrl = _buildCustomerDocUrl(_custDocBaseUrl, mode);
        _applyCustomerDocTaxButtonStyle(mode);
        if (newTab) newTab.href = targetUrl;
        if (loading) loading.style.display = 'flex';
        if (iframe) iframe.src = `${targetUrl}#navpanes=0&view=Fit`;
    }

    function openCustomerDocPdfModal(pdfUrl, titleText, options) {
        const modal = document.getElementById('modalPreviewCustomerDocPdf');
        const iframe = document.getElementById('custDocPdfIframe');
        const loading = document.getElementById('custDocPdfLoading');
        const titleEl = document.getElementById('custDocPdfTitle');
        const newTab = document.getElementById('custDocPdfNewTabLink');
        const toggleWrap = document.getElementById('custDocTaxToggle');
        if (!modal || !iframe) {
            window.open(pdfUrl, '_blank');
            return;
        }
        const opts = options || {};
        _custDocBaseUrl = pdfUrl;
        const activeMode = opts.dualTax ? (opts.defaultTipe === 'ppn' ? 'ppn' : 'non_ppn') : '';
        const targetUrl = opts.dualTax ? _buildCustomerDocUrl(pdfUrl, activeMode) : pdfUrl;

        if (toggleWrap) {
            toggleWrap.style.display = opts.dualTax ? 'inline-flex' : 'none';
            if (opts.dualTax) _applyCustomerDocTaxButtonStyle(activeMode);
        }
        if (titleEl) titleEl.textContent = titleText || 'Pratinjau Dokumen PDF';
        if (newTab) newTab.href = targetUrl;
        if (loading) loading.style.display = 'flex';
        const cleanPdfUrl = targetUrl.includes('#')
            ? targetUrl
            : `${targetUrl}#navpanes=0&view=Fit`;
        iframe.src = cleanPdfUrl;
        modal.style.display = 'flex';
        document.body.style.overflow = 'hidden';
    }

    function closeCustomerDocPdfModal() {
        const modal = document.getElementById('modalPreviewCustomerDocPdf');
        const iframe = document.getElementById('custDocPdfIframe');
        const toggleWrap = document.getElementById('custDocTaxToggle');
        if (modal) modal.style.display = 'none';
        if (iframe) iframe.src = 'about:blank';
        if (toggleWrap) toggleWrap.style.display = 'none';
        _custDocBaseUrl = '';
        document.body.style.overflow = '';
    }

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            const modal = document.getElementById('modalPreviewCustomerDocPdf');
            if (modal && modal.style.display === 'flex') {
                closeCustomerDocPdfModal();
            }
        }
    });
</script>
