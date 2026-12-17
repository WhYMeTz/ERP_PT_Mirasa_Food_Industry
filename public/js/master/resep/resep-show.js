/**
 * =========================================================================
 * ERP PT MIRASA - MASTER FORMULA RESEP PRODUKSI (BOM) SHOW JAVASCRIPT
 * =========================================================================
 */

function escapeHtmlShow(value) {
    if (value === null || value === undefined) return '';
    return String(value)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

function updateSimulation() {
    const config = window.resepShowConfig || {};
    const batchBase = Number(config.batchBase) || 0;
    const rawMaterials = Array.isArray(config.rawMaterials) ? config.rawMaterials : [];

    const input = document.getElementById('simTargetQty');
    const tbody = document.getElementById('simTableBody');
    if (!input || !tbody) return;

    const target = parseFloat(input.value) || 0;
    const ratio = batchBase > 0 ? (target / batchBase) : 0;

    tbody.innerHTML = rawMaterials.map(m => {
        const qtyBase = Number(m.qty_base) || 0;
        const total = qtyBase * ratio;
        return `
            <tr>
                <td style="font-weight: 600; color: #0f172a;">
                    <span class="text-mono" style="color: #475569;">[${escapeHtmlShow(m.kode)}]</span>
                    ${escapeHtmlShow(m.nama)}
                </td>
                <td style="text-align: right; color: #64748b;" class="tabular-nums">
                    ${qtyBase.toLocaleString('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}
                </td>
                <td style="text-align: right; font-weight: 700; color: #0f172a;" class="tabular-nums">
                    ${total.toLocaleString('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}
                </td>
                <td style="color: #475569;">${escapeHtmlShow(m.satuan)}</td>
            </tr>
        `;
    }).join('');
}

document.addEventListener('DOMContentLoaded', () => {
    const input = document.getElementById('simTargetQty');
    if (input) {
        input.addEventListener('input', updateSimulation);
    }
    updateSimulation();
});
