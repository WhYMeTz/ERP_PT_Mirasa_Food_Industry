/* Interaksi halaman Rekening Koran Bank dan ekspor cetak A4 */

function printRekeningKoran() {
    window.print();
}

function exportRekeningKoranToCsv(tableId, filename) {
    const table = document.getElementById(tableId);
    if (!table) return;

    const csv = [];
    const rows = table.querySelectorAll('tr');

    rows.forEach(function (tr) {
        const row = [];
        const cols = tr.querySelectorAll('td, th');
        cols.forEach(function (col) {
            let text = col.innerText.replace(/(\r\n|\n|\r)/gm, ' ').replace(/\s+/g, ' ').trim();
            text = text.replace(/"/g, '""');
            row.push('"' + text + '"');
        });
        if (row.length > 0) {
            csv.push(row.join(','));
        }
    });

    const csvFile = new Blob(['\uFEFF' + csv.join('\n')], { type: 'text/csv;charset=utf-8;' });
    const downloadLink = document.createElement('a');
    downloadLink.download = filename || 'rekening-koran.csv';
    downloadLink.href = window.URL.createObjectURL(csvFile);
    downloadLink.style.display = 'none';
    document.body.appendChild(downloadLink);
    downloadLink.click();
    document.body.removeChild(downloadLink);
    window.URL.revokeObjectURL(downloadLink.href);
}

document.addEventListener('DOMContentLoaded', function () {
    const btnExport = document.getElementById('btnExportCsv');
    if (btnExport) {
        btnExport.addEventListener('click', function () {
            const tableId = this.getAttribute('data-table-id') || 'tableRekeningKoran';
            const filename = this.getAttribute('data-filename') || 'rekening-koran.csv';
            exportRekeningKoranToCsv(tableId, filename);
        });
    }

    const btnPrint = document.getElementById('btnPrintRk');
    if (btnPrint) {
        btnPrint.addEventListener('click', printRekeningKoran);
    }
});

window.printRekeningKoran = printRekeningKoran;
window.exportRekeningKoranToCsv = exportRekeningKoranToCsv;
