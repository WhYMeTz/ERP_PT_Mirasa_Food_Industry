{{-- Reusable Pill Loading Overlay (konsisten dengan modul HPP) --}}
<style>
    .prod-loading-backdrop {
        position: fixed;
        inset: 0;
        background: rgba(15, 23, 42, 0.22);
        backdrop-filter: blur(4px);
        -webkit-backdrop-filter: blur(4px);
        display: none;
        align-items: center;
        justify-content: center;
        z-index: 9999998;
    }
    .prod-modern-pill-loader {
        display: inline-flex;
        align-items: center;
        gap: 0.85rem;
        background: rgba(255, 255, 255, 0.94);
        backdrop-filter: blur(16px);
        -webkit-backdrop-filter: blur(16px);
        border: 1px solid rgba(226, 232, 240, 0.85);
        border-radius: 9999px;
        padding: 0.65rem 1.45rem 0.65rem 0.95rem;
        box-shadow: 0 16px 36px -10px rgba(15, 23, 42, 0.16), 0 0 0 1px rgba(255, 255, 255, 0.6) inset, 0 2px 6px rgba(15, 23, 42, 0.04);
        user-select: none;
        animation: prodPillPop 0.24s cubic-bezier(0.16, 1, 0.3, 1);
    }
    @keyframes prodPillPop {
        from { transform: translateY(8px) scale(0.95); opacity: 0; }
        to { transform: translateY(0) scale(1); opacity: 1; }
    }
    .prod-gyro-container { width: 34px; height: 34px; position: relative; flex-shrink: 0; display: flex; align-items: center; justify-content: center; }
    .prod-gyro-svg { width: 100%; height: 100%; transform: rotate(-90deg); }
    .prod-gyro-outer { stroke-dasharray: 55, 100; stroke-dashoffset: 0; transform-origin: center; animation: prodGyroSpinOuter 1.2s cubic-bezier(0.45, 0.05, 0.55, 0.95) infinite; }
    .prod-gyro-inner { stroke-dasharray: 32, 65; stroke-dashoffset: 0; transform-origin: center; animation: prodGyroSpinInner 0.9s cubic-bezier(0.45, 0.05, 0.55, 0.95) infinite reverse; }
    .prod-gyro-core { transform-origin: center; animation: prodCorePulse 1.4s ease-in-out infinite; }
    .prod-modern-label { font-size: 0.875rem; font-weight: 700; color: #0f172a; letter-spacing: 0.015em; display: inline-flex; align-items: center; }
    .prod-modern-dots { display: inline-flex; margin-left: 2px; }
    .prod-dot { display: inline-block; animation: prodDotWave 1.4s infinite ease-in-out; }
    .prod-dot-1 { animation-delay: 0s; }
    .prod-dot-2 { animation-delay: 0.2s; }
    .prod-dot-3 { animation-delay: 0.4s; }
    @keyframes prodGyroSpinOuter { 0% { transform: rotate(0deg); stroke-dashoffset: 0; } 50% { stroke-dashoffset: -30; } 100% { transform: rotate(360deg); stroke-dashoffset: -100; } }
    @keyframes prodGyroSpinInner { 0% { transform: rotate(0deg); stroke-dashoffset: 0; } 50% { stroke-dashoffset: -20; } 100% { transform: rotate(360deg); stroke-dashoffset: -65; } }
    @keyframes prodCorePulse { 0%, 100% { transform: scale(0.85); opacity: 0.85; } 50% { transform: scale(1.3); opacity: 1; filter: drop-shadow(0 0 4px rgba(16, 185, 129, 0.8)); } }
    @keyframes prodDotWave { 0%, 20% { opacity: 0.2; transform: translateY(0); } 50% { opacity: 1; transform: translateY(-2px); } 100% { opacity: 0.2; transform: translateY(0); } }
</style>

<div id="prodLoadingOverlay" class="prod-loading-backdrop">
    <div class="prod-modern-pill-loader">
        <div class="prod-gyro-container">
            <svg class="prod-gyro-svg" viewBox="0 0 40 40">
                <defs>
                    <linearGradient id="prodGyroGrad" x1="0%" y1="0%" x2="100%" y2="100%">
                        <stop offset="0%" stop-color="#059669" stop-opacity="1" />
                        <stop offset="60%" stop-color="#10b981" stop-opacity="0.8" />
                        <stop offset="100%" stop-color="#34d399" stop-opacity="0" />
                    </linearGradient>
                    <linearGradient id="prodInnerGrad" x1="100%" y1="100%" x2="0%" y2="0%">
                        <stop offset="0%" stop-color="#0284c7" stop-opacity="0.9" />
                        <stop offset="100%" stop-color="#38bdf8" stop-opacity="0.1" />
                    </linearGradient>
                </defs>
                <circle cx="20" cy="20" r="16" fill="none" stroke="#f1f5f9" stroke-width="2.5" />
                <circle class="prod-gyro-outer" cx="20" cy="20" r="16" fill="none" stroke="url(#prodGyroGrad)" stroke-width="2.75" stroke-linecap="round" />
                <circle class="prod-gyro-inner" cx="20" cy="20" r="10.5" fill="none" stroke="url(#prodInnerGrad)" stroke-width="2.25" stroke-linecap="round" />
                <circle class="prod-gyro-core" cx="20" cy="20" r="3" fill="#059669" />
            </svg>
        </div>
        <span class="prod-modern-label">
            <span id="prodLoadingLabel">Memuat</span><span class="prod-modern-dots"><span class="prod-dot prod-dot-1">.</span><span class="prod-dot prod-dot-2">.</span><span class="prod-dot prod-dot-3">.</span></span>
        </span>
    </div>
</div>

<script>
    function showProdLoading(label) {
        const overlay = document.getElementById('prodLoadingOverlay');
        const labelEl = document.getElementById('prodLoadingLabel');
        if (labelEl && label) labelEl.textContent = label;
        if (overlay) overlay.style.display = 'flex';
    }
    function hideProdLoading() {
        const overlay = document.getElementById('prodLoadingOverlay');
        if (overlay) overlay.style.display = 'none';
    }
    window.addEventListener('pageshow', function (e) {
        if (e.persisted) hideProdLoading();
    });
</script>
