/**
 * public/js/keuangan/pengaturan_jurnal/pengaturan-jurnal.js
 * Modul Pemetaan Akun Jurnal Otomatis - ERP PT Mirasa
 */

document.addEventListener('DOMContentLoaded', function () {
    initTabs();
    initQuickTagButtons();
    initLivePresetsAndTyping();
    initPresetCardStyles();
    initDirtyStateWarning();
    initDragAndDropReorder();
});

/**
 * Tab Switcher antar modul (Sidebar & Mobile Select).
 */
function initTabs() {
    const tabBtns = document.querySelectorAll('.tab-btn');
    const tabContents = document.querySelectorAll('.tab-content');
    const mobileSwitcher = document.getElementById('mobileTabSwitcher');

    function activateTab(targetId) {
        if (!targetId) {
            return;
        }

        tabBtns.forEach(function (b) {
            const isTarget = b.dataset.tab === targetId;
            b.classList.toggle('active', isTarget);
            b.setAttribute('aria-selected', isTarget ? 'true' : 'false');
        });

        tabContents.forEach(function (c) {
            c.classList.toggle('active', c.id === targetId);
        });

        if (mobileSwitcher && mobileSwitcher.value !== targetId) {
            mobileSwitcher.value = targetId;
        }
    }

    tabBtns.forEach(function (btn) {
        btn.addEventListener('click', function () {
            activateTab(this.dataset.tab);
        });
    });

    if (mobileSwitcher) {
        mobileSwitcher.addEventListener('change', function () {
            activateTab(this.value);
        });
    }
}

/**
 * Visual Active Styling untuk Kartu Radio Preset.
 */
function initPresetCardStyles() {
    const radioGroups = ['preset_hpp', 'preset_fg', 'preset_ap', 'preset_gas', 'preset_penjualan', 'preset_bkk', 'preset_bkm', 'preset_bayar_hutang', 'preset_bayar_piutang'];

    radioGroups.forEach(function (groupName) {
        const radios = document.querySelectorAll('input[name="' + groupName + '"]');
        radios.forEach(function (radio) {
            radio.addEventListener('change', function () {
                radios.forEach(function (r) {
                    const cardLabel = r.closest('.preset-card-item');
                    if (cardLabel) {
                        cardLabel.classList.toggle('selected', r.checked);
                    }
                });
            });
        });
    });
}

/**
 * Tombol Cepat Variabel: Sisipkan {variabel} ke posisi kursor input.
 */
function initQuickTagButtons() {
    const quickButtons = document.querySelectorAll('.quick-chip-btn');

    quickButtons.forEach(function (btn) {
        btn.addEventListener('click', function () {
            const tag = this.dataset.tag;
            const targetInputId = this.dataset.target;
            const inputEl = document.getElementById(targetInputId);

            if (!inputEl || !tag) {
                return;
            }

            const startPos = inputEl.selectionStart ?? inputEl.value.length;
            const endPos = inputEl.selectionEnd ?? inputEl.value.length;
            const currentVal = inputEl.value;

            inputEl.value = currentVal.substring(0, startPos) + tag + currentVal.substring(endPos);
            inputEl.focus();

            const newPos = startPos + tag.length;
            inputEl.setSelectionRange(newPos, newPos);
            inputEl.dispatchEvent(new Event('input', { bubbles: true }));
        });
    });
}

/**
 * Real-time Live Typing & Preset Synchronization.
 */
function initLivePresetsAndTyping() {
    const templateConfigs = [
        {
            inputId: 'setting_HPP_WIP_TEMPLATE_KET',
            previewId: 'preview_HPP_WIP_TEMPLATE_KET',
            customBoxId: 'customBox_HPP_WIP',
            radioName: 'preset_hpp',
            mock: {
                tgl: '10/12/2026',
                shift: 'A',
                total_kg: '300,00',
                lini: 'PRODUKSI IFM',
                entitas: 'MFI',
                jml_spk: '2',
                no_spk: 'SPK-261210-001, SPK-261210-002'
            }
        },
        {
            inputId: 'setting_HPP_FG_TEMPLATE_KET',
            previewId: 'preview_HPP_FG_TEMPLATE_KET',
            customBoxId: 'customBox_HPP_FG',
            radioName: 'preset_fg',
            mock: {
                tgl: '10/12/2026',
                barang_jadi: 'Keripik Singkong Balado 250gr',
                hasil_karton: '150',
                hasil_pcs: '6.000',
                batch_no: 'BCH-202612-01',
                no_pack: 'PCK-261210-001',
                no_spk: 'PCK-261210-001',
                entitas: 'MFI',
                jml_dok: '2'
            }
        },
        {
            inputId: 'setting_PEMBELIAN_TEMPLATE_KET',
            previewId: 'preview_PEMBELIAN_TEMPLATE_KET',
            customBoxId: 'customBox_PEMBELIAN',
            radioName: 'preset_ap',
            mock: {
                supplier: 'PT Singkong Lestari Makmur',
                nama_barang: 'Singkong Basah Super',
                qty: '5.000',
                satuan: 'kg',
                harga: '2.400',
                no_faktur: 'INV-202612-09'
            }
        },
        {
            inputId: 'setting_UTILITAS_GAS_TEMPLATE_KET',
            previewId: 'preview_UTILITAS_GAS_TEMPLATE_KET',
            customBoxId: 'customBox_UTILITAS_GAS',
            radioName: 'preset_gas',
            mock: {
                periode: '2026-12',
                pabrik: 'MFI',
                no_faktur: 'CNG-202612-01',
                supplier: 'PT Gas Energi Nusantara'
            }
        },
        {
            inputId: 'setting_PENJUALAN_TEMPLATE_KET',
            previewId: 'preview_PENJUALAN_TEMPLATE_KET',
            customBoxId: 'customBox_PENJUALAN',
            radioName: 'preset_penjualan',
            mock: {
                no_faktur: 'FJ-202612-0001',
                customer: 'Toko Sumber Rejeki Jaya',
                no_so: 'SO-202612-0012',
                tgl_faktur: '23/12/2026',
                periode: '2026-12'
            }
        },
        {
            inputId: 'setting_BKK_TEMPLATE_KET',
            previewId: 'preview_BKK_TEMPLATE_KET',
            customBoxId: 'customBox_BKK_OPERASIONAL',
            radioName: 'preset_bkk',
            alwaysVisible: true,
            mock: {
                uraian: 'Fotocopy',
                kategori: 'Perlengkapan & ATK Pabrik',
                penerima: 'Toko Fotocopy Jaya',
                no_bkk: 'BKK-202612-0001',
                kas_bank: 'Kas Tunai Kantor Pabrik'
            }
        },
        {
            inputId: 'setting_BKM_TEMPLATE_KET',
            previewId: 'preview_BKM_TEMPLATE_KET',
            customBoxId: 'customBox_BKM_KASIR',
            radioName: 'preset_bkm',
            alwaysVisible: true,
            mock: {
                uraian: 'Setoran Tunai',
                kategori: 'Penjualan Tunai Pabrik',
                penyetor: 'Kasir Pabrik',
                no_bkm: 'BKM-202612-0001',
                kas_bank: 'Kas Penjualan A'
            }
        },
        {
            inputId: 'setting_BAYAR_HUTANG_TEMPLATE_KET',
            previewId: 'preview_BAYAR_HUTANG_TEMPLATE_KET',
            customBoxId: 'customBox_BAYAR_HUTANG',
            radioName: 'preset_bayar_hutang',
            mock: {
                bkk_no: 'BKK-202612-0001',
                supplier: 'PT Singkong Lestari Makmur',
                faktur: 'FB-202612-0003, FB-202612-0004',
                kas_bank: 'Bank BCA Operasional'
            }
        },
        {
            inputId: 'setting_BAYAR_PIUTANG_TEMPLATE_KET',
            previewId: 'preview_BAYAR_PIUTANG_TEMPLATE_KET',
            customBoxId: 'customBox_BAYAR_PIUTANG',
            radioName: 'preset_bayar_piutang',
            mock: {
                bkm_no: 'BKM-202612-0001',
                customer: 'Toko Sumber Rejeki Jaya',
                faktur: 'FJ-202612-0001, FJ-202612-0002',
                kas_bank: 'Bank Mandiri Giro'
            }
        }
    ];

    templateConfigs.forEach(function (cfg) {
        const inputEl = document.getElementById(cfg.inputId);
        const previewEl = document.getElementById(cfg.previewId);
        const customBoxEl = document.getElementById(cfg.customBoxId);
        const radios = document.querySelectorAll('input[name="' + cfg.radioName + '"]');

        const renderPreview = function () {
            if (!inputEl || !previewEl) {
                return;
            }
            let text = inputEl.value || '';
            Object.entries(cfg.mock).forEach(function (entry) {
                text = text.replaceAll('{' + entry[0] + '}', entry[1]);
            });
            previewEl.textContent = text.trim() || '(Keterangan jurnal kosong)';
        };

        const syncRadioToInputValue = function () {
            if (!inputEl || !radios.length) {
                return;
            }
            const currentVal = inputEl.value;
            let matchedRadio = null;
            let customRadio = null;

            radios.forEach(function (r) {
                if (r.value === 'CUSTOM') {
                    customRadio = r;
                } else if (r.value === currentVal) {
                    matchedRadio = r;
                }
            });

            const targetRadio = matchedRadio || customRadio;
            if (!targetRadio) {
                return;
            }

            radios.forEach(function (r) {
                const isTarget = r === targetRadio;
                r.checked = isTarget;
                const cardLabel = r.closest('.preset-card-item');
                if (cardLabel) {
                    cardLabel.classList.toggle('selected', isTarget);
                }
            });
        };

        radios.forEach(function (radio) {
            radio.addEventListener('change', function () {
                if (this.value === 'CUSTOM') {
                    if (customBoxEl) {
                        customBoxEl.style.display = 'block';
                    }
                    if (inputEl) {
                        inputEl.focus();
                        renderPreview();
                    }
                } else {
                    if (customBoxEl && !cfg.alwaysVisible) {
                        customBoxEl.style.display = 'none';
                    }
                    if (inputEl) {
                        inputEl.value = this.value;
                        renderPreview();
                    }
                }
            });
        });

        if (inputEl) {
            const onFieldChange = function () {
                if (cfg.alwaysVisible) {
                    syncRadioToInputValue();
                }
                renderPreview();
            };
            inputEl.addEventListener('input', onFieldChange);
            inputEl.addEventListener('keyup', renderPreview);
            inputEl.addEventListener('change', onFieldChange);
            renderPreview();
        }
    });
}

/**
 * Peringatan native browser jika pengguna meninggalkan halaman dengan perubahan belum tersimpan.
 */
function initDirtyStateWarning() {
    const form = document.getElementById('formPengaturanJurnal');
    if (!form) {
        return;
    }

    let isDirty = false;
    let isSubmitting = false;

    form.querySelectorAll('input, select, textarea').forEach(function (el) {
        el.addEventListener('change', function () {
            isDirty = true;
        });
        el.addEventListener('input', function () {
            isDirty = true;
        });
    });

    form.addEventListener('submit', function (e) {
        if (isSubmitting) {
            e.preventDefault();
            return;
        }
        isSubmitting = true;
        const btnSave = document.getElementById('btnSavePengaturan');
        if (btnSave) {
            btnSave.disabled = true;
            const spanEl = btnSave.querySelector('span');
            if (spanEl) {
                spanEl.textContent = 'Menyimpan...';
            }
        }
    });

    window.addEventListener('beforeunload', function (e) {
        if (isDirty && !isSubmitting) {
            e.preventDefault();
            e.returnValue = '';
        }
    });
}

/* ==========================================================================
   REORDERING BARIS VOUCHER SLIP & SINKRONISASI URUTAN PANEL KIRI
   ========================================================================== */

function syncSlipOrderToRules(table) {
    const tbody = table.querySelector('tbody');
    if (!tbody) {
        return;
    }

    const tabContent = table.closest('.tab-content');
    const slipRows = tbody.querySelectorAll('tr[data-kunci]');

    slipRows.forEach(function (row, idx) {
        const seqNum = idx + 1;
        const rowKunci = row.dataset.kunci;

        if (!tabContent || !rowKunci) {
            return;
        }

        const ruleRow = tabContent.querySelector('.rule-row-box[data-kunci="' + rowKunci + '"]');
        const urutanInput = ruleRow
            ? ruleRow.querySelector('input[name="urutan[' + rowKunci + ']"]')
            : tabContent.querySelector('input.input-row-urutan[name="urutan[' + rowKunci + ']"]');

        if (urutanInput && String(urutanInput.value) !== String(seqNum)) {
            urutanInput.value = seqNum;
            urutanInput.dispatchEvent(new Event('change', { bubbles: true }));
        }
    });
}

function clearSlipDragOver(tbody) {
    tbody.querySelectorAll('tr.slip-row-dragover').forEach(function (r) {
        r.classList.remove('slip-row-dragover');
    });
}

function initDragAndDropReorder() {
    const slipTables = document.querySelectorAll('table[id^="slip_table_"]');

    slipTables.forEach(function (table) {
        const tbody = table.querySelector('tbody');
        if (!tbody) {
            return;
        }

        let draggedRow = null;

        tbody.querySelectorAll('tr[data-kunci]').forEach(function (row) {
            row.addEventListener('dragstart', function (e) {
                draggedRow = this;
                this.classList.add('slip-row-dragging');
                e.dataTransfer.effectAllowed = 'move';
                e.dataTransfer.setData('text/plain', this.dataset.kunci || '');
            });

            row.addEventListener('dragover', function (e) {
                e.preventDefault();
                e.dataTransfer.dropEffect = 'move';

                const target = e.target.closest('tr[data-kunci]');
                if (target && target !== draggedRow && target.parentElement === tbody) {
                    clearSlipDragOver(tbody);
                    target.classList.add('slip-row-dragover');

                    const rect = target.getBoundingClientRect();
                    const next = (e.clientY - rect.top) / (rect.bottom - rect.top) > 0.5;
                    tbody.insertBefore(draggedRow, next ? target.nextSibling : target);
                }
            });

            row.addEventListener('drop', function (e) {
                e.preventDefault();
                clearSlipDragOver(tbody);
                syncSlipOrderToRules(table);
            });

            row.addEventListener('dragend', function () {
                this.classList.remove('slip-row-dragging');
                clearSlipDragOver(tbody);
                draggedRow = null;
                syncSlipOrderToRules(table);
            });
        });
    });
}

/* ==========================================================================
   MODAL COA PICKER
   ========================================================================== */
let currentPickerKunci = null;
let currentPickerCat = '';

window.openCoaModalPicker = function (kunci, label) {
    currentPickerKunci = kunci;
    const modal = document.getElementById('modalCoaPicker');
    const labelEl = document.getElementById('modalTargetLabel');
    const searchInput = document.getElementById('modalCoaSearchInput');
    const currentVal = document.getElementById('input_' + kunci)?.value || '';

    if (labelEl) {
        labelEl.textContent = label;
    }
    if (modal) {
        modal.classList.add('show');
    }

    document.querySelectorAll('.coa-picker-item').forEach(function (item) {
        item.classList.toggle('selected', String(item.dataset.id) === String(currentVal));
    });

    if (searchInput) {
        searchInput.value = '';
    }
    currentPickerCat = '';
    document.querySelectorAll('.coa-filter-pill').forEach(function (pill, idx) {
        pill.classList.toggle('active', idx === 0);
    });

    window.filterCoaPickerModal();

    setTimeout(function () {
        if (searchInput) {
            searchInput.focus();
        }
    }, 40);
};

window.closeCoaPickerModal = function () {
    const modal = document.getElementById('modalCoaPicker');
    if (modal) {
        modal.classList.remove('show');
    }
    currentPickerKunci = null;
};

window.filterCoaPickerModal = function () {
    const keyword = (document.getElementById('modalCoaSearchInput')?.value || '').toLowerCase().trim();
    const items = document.querySelectorAll('.coa-picker-item');
    const emptyEl = document.getElementById('coaEmptySearch');
    let visibleCount = 0;

    items.forEach(function (item) {
        const itemCat = item.dataset.kategori || '';
        const searchStr = item.dataset.search || '';
        const catMatches = !currentPickerCat || itemCat === currentPickerCat;
        const textMatches = !keyword || searchStr.includes(keyword);

        if (catMatches && textMatches) {
            item.style.display = 'flex';
            visibleCount++;
        } else {
            item.style.display = 'none';
        }
    });

    if (emptyEl) {
        emptyEl.style.display = visibleCount === 0 ? 'block' : 'none';
    }
};

window.filterCoaCategory = function (cat, btn) {
    currentPickerCat = cat;
    document.querySelectorAll('.coa-filter-pill').forEach(function (b) {
        b.classList.remove('active');
    });
    if (btn) {
        btn.classList.add('active');
    }
    window.filterCoaPickerModal();

    const searchInput = document.getElementById('modalCoaSearchInput');
    if (searchInput) {
        searchInput.focus();
    }
};

window.selectCoaFromModal = function (itemEl) {
    if (!currentPickerKunci) {
        return;
    }

    const coaId = itemEl.dataset.id;
    const kode = itemEl.dataset.kode;
    const nama = itemEl.dataset.nama;

    const inputEl = document.getElementById('input_' + currentPickerKunci);
    const badgeEl = document.getElementById('badge_' + currentPickerKunci);
    const nameEl = document.getElementById('name_' + currentPickerKunci);
    const slipBadgeEl = document.getElementById('slip_badge_' + currentPickerKunci);
    const slipNameEl = document.getElementById('slip_name_' + currentPickerKunci);
    const btnEl = document.getElementById('btn_coa_' + currentPickerKunci);

    if (inputEl) {
        inputEl.value = coaId;
        inputEl.dispatchEvent(new Event('change', { bubbles: true }));
    }
    if (badgeEl) {
        badgeEl.textContent = kode;
    }
    if (nameEl) {
        nameEl.textContent = nama;
    }
    if (slipBadgeEl) {
        slipBadgeEl.textContent = kode;
    }
    if (slipNameEl) {
        slipNameEl.textContent = nama;
    }
    if (btnEl) {
        btnEl.classList.add('changed');
    }

    window.closeCoaPickerModal();
};

document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') {
        window.closeCoaPickerModal();
    }
});
