/* Bukti Kas Masuk (BKM) detail page auto-print helper */

(function () {
    'use strict';

    window.addEventListener('load', function () {
        if (window.bkmShowConfig && window.bkmShowConfig.autoPrint) {
            setTimeout(function () {
                window.print();
            }, 300);
        }
    });
})();
