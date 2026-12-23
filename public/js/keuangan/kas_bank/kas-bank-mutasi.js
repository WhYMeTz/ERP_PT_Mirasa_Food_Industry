/* Interaksi halaman Buku Mutasi Kas dan Rekening Bank */

document.addEventListener('DOMContentLoaded', function () {
    const filterForm = document.getElementById('filterMutasiForm');
    const autoSubmitElements = document.querySelectorAll('.auto-submit-filter');

    autoSubmitElements.forEach(function (el) {
        el.addEventListener('change', function () {
            if (filterForm) {
                filterForm.submit();
            }
        });
    });
});
