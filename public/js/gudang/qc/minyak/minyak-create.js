/**
 * QC MINYAK GORENG CREATE JAVASCRIPT - PT MIRASA FOOD INDUSTRY
 * Modul Interaksi & Kalkulasi Form QC Inbound Khusus Minyak Goreng (Native Mobile UX)
 * No. Dokumen: MFI/HACCP-04/FRM-03/029/VIII/2021
 */

(function () {
    'use strict';

    let currentTabNumber = 1;
    let isSubmitting = false;
    let currentSupplierCategory = 'BP';
    let currentSupplierSearch = '';
    let currentPoCategory = 'MINYAK';
    let currentPoSearch = '';
    let currentMinyakSatuan = 'KG';
    let originalBarangOptionsHTML = null;
    let currentPodtlId = null;

    // 1. Tab Navigasi Khusus Minyak (2 Tab, Tanpa Auto-Scroll kecuali klik manual)
    window.switchMinyakTab = function (tabNumber, shouldScroll = false) {
        currentTabNumber = tabNumber;
        const sec1 = document.getElementById('qcSection1');
        const sec2 = document.getElementById('qcSection2');
        const tab1 = document.getElementById('tabBtn1');
        const tab2 = document.getElementById('tabBtn2');

        if (sec1) sec1.style.display = (tabNumber === 1) ? 'flex' : 'none';
        if (sec2) sec2.style.display = (tabNumber === 2) ? 'flex' : 'none';

        if (tab1) {
            tab1.classList.toggle('active-tab-btn', tabNumber === 1);
        }
        if (tab2) {
            tab2.classList.toggle('active-tab-btn', tabNumber === 2);
        }

        updateFloatingDock(tabNumber);

        try {
            sessionStorage.setItem('qc_minyak_active_tab', tabNumber);
            const url = new URL(window.location.href);
            url.hash = 'tab' + tabNumber;
            window.history.replaceState({}, '', url.toString());
        } catch (e) {}

        if (shouldScroll === true) {
            window.scrollTo({ top: 0, behavior: 'smooth' });
        }
    };

    // 2. Waktu Inspeksi & Tanggal Datang (Auto-Now, Editable, dan Tombol Pintas)
    window.setCurrentDateTime = function () {
        const input = document.getElementById('inputTglDatang');
        if (!input) return;
        const now = new Date();
        const pad = (n) => String(n).padStart(2, '0');
        const yyyy = now.getFullYear();
        const mm = pad(now.getMonth() + 1);
        const dd = pad(now.getDate());
        const hh = pad(now.getHours());
        const min = pad(now.getMinutes());
        input.value = `${yyyy}-${mm}-${dd}T${hh}:${min}`;
        updateInspectionTimeDisplay(input.value);
    };

    function updateInspectionTimeDisplay(dtString) {
        const timeDisplay = document.getElementById('textInspectionBarTime');
        if (!timeDisplay || !dtString) return;
        try {
            // Langsung parse format YYYY-MM-DDTHH:mm agar akurat tanpa bug offset browser
            const parts = dtString.split('T');
            if (parts.length === 2) {
                const dateParts = parts[0].split('-');
                const timeParts = parts[1].split(':');
                if (dateParts.length === 3 && timeParts.length >= 2) {
                    const months = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
                    const year = dateParts[0];
                    const monthIdx = parseInt(dateParts[1], 10) - 1;
                    const day = String(parseInt(dateParts[2], 10)).padStart(2, '0');
                    const hour = timeParts[0];
                    const min = timeParts[1];
                    const formatted = `${day} ${months[monthIdx] || ''} ${year} • ${hour}:${min} WIB`;
                    timeDisplay.innerText = formatted;
                    return;
                }
            }

            const d = new Date(dtString);
            if (!isNaN(d.getTime())) {
                const months = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
                const pad = (n) => String(n).padStart(2, '0');
                const formatted = `${pad(d.getDate())} ${months[d.getMonth()]} ${d.getFullYear()} • ${pad(d.getHours())}:${pad(d.getMinutes())} WIB`;
                timeDisplay.innerText = formatted;
            }
        } catch (e) {
            // ignore
        }
    }

    // 3. Segmented Toggle Halal (Tidak / Ya)
    window.setHalalToggle = function (field, value) {
        const hidden = document.getElementById(`input_${field}`);
        if (hidden) hidden.value = value;

        if (field === 'angkut_barang_haram') {
            const btnTidak = document.getElementById('btnHaramTidak');
            const btnYa = document.getElementById('btnHaramYa');
            if (value == 0) {
                btnTidak?.classList.add('active', 'ok');
                btnTidak?.classList.remove('danger');
                btnYa?.classList.remove('active', 'ok', 'danger');
            } else {
                btnYa?.classList.add('active', 'danger');
                btnYa?.classList.remove('ok');
                btnTidak?.classList.remove('active', 'ok', 'danger');
            }
        } else if (field === 'terdaftar_lppom') {
            const btnTidak = document.getElementById('btnLppomTidak');
            const btnYa = document.getElementById('btnLppomYa');
            if (value == 1) {
                btnYa?.classList.add('active', 'ok');
                btnYa?.classList.remove('danger');
                btnTidak?.classList.remove('active', 'ok', 'danger');
            } else {
                btnTidak?.classList.add('active', 'danger');
                btnTidak?.classList.remove('ok');
                btnYa?.classList.remove('active', 'ok', 'danger');
            }
        } else if (field === 'ada_sertifikat') {
            const btnTidak = document.getElementById('btnSertifikatTidak');
            const btnYa = document.getElementById('btnSertifikatYa');
            if (value == 1) {
                btnYa?.classList.add('active', 'ok');
                btnYa?.classList.remove('danger');
                btnTidak?.classList.remove('active', 'ok', 'danger');
            } else {
                btnTidak?.classList.add('active', 'danger');
                btnTidak?.classList.remove('ok');
                btnYa?.classList.remove('active', 'ok', 'danger');
            }
        } else if (field === 'sertifikat_berlaku') {
            const btnTidak = document.getElementById('btnBerlakuTidak');
            const btnYa = document.getElementById('btnBerlakuYa');
            if (value == 1) {
                btnYa?.classList.add('active', 'ok');
                btnYa?.classList.remove('danger');
                btnTidak?.classList.remove('active', 'ok', 'danger');
            } else {
                btnTidak?.classList.add('active', 'danger');
                btnTidak?.classList.remove('ok');
                btnYa?.classList.remove('active', 'ok', 'danger');
            }
        }
    };

    // 4. Transport Radio Card (Bebas Cemaran vs Ada Cemaran)
    window.updateTransportCard = function (radio) {
        const cardBebas = document.getElementById('cardTransportBebas');
        const cardCemar = document.getElementById('cardTransportCemar');
        if (radio.value === '1') {
            cardBebas?.classList.add('active');
            cardCemar?.classList.remove('active');
        } else {
            cardCemar?.classList.add('active');
            cardBebas?.classList.remove('active');
        }
    };

    // 5. Kondisi Wadah Card (OK vs TIDAK STANDAR)
    window.updateKondisiWadahCard = function (radio) {
        const cardOk = document.getElementById('cardKondisiOk');
        const cardTdk = document.getElementById('cardKondisiTdkStd');
        const hidden = document.getElementById('minyakStatusRawMaterialHidden');
        if (radio.value === 'OK') {
            cardOk?.classList.add('active-ok');
            cardTdk?.classList.remove('active-danger');
            if (hidden) hidden.value = 'OK';
        } else {
            cardTdk?.classList.add('active-danger');
            cardOk?.classList.remove('active-ok');
            if (hidden) hidden.value = 'TDK_STD';
        }
    };

    window.updateWadahChoice = function (radio) {
        // Tipe wadah radio handler
    };

    // 6. Checkbox Cards (Minyak Jernih / Tangki Bersih)
    window.updateCheckCard = function (chk) {
        const parent = chk.closest('.minyak-check-card');
        if (parent) {
            if (chk.checked) parent.classList.add('active');
            else parent.classList.remove('active');
        }
    };

    // 7. Kesimpulan QC Card (TERIMA vs TOLAK)
    window.selectDisposisiMinyak = function (val) {
        const inputMinyak = document.getElementById('inputMinyakKesimpulan');
        const inputQc = document.getElementById('inputKesimpulanQc');
        if (inputMinyak) inputMinyak.value = val;
        if (inputQc) inputQc.value = val;

        const cardTerima = document.getElementById('cardDisposisiTerima') || document.getElementById('cardTerima');
        const cardTolak = document.getElementById('cardDisposisiTolak') || document.getElementById('cardTolak');

        if (val === 'TERIMA') {
            cardTerima?.classList.add('active', 'terima', 'active-ok');
            cardTolak?.classList.remove('active', 'tolak', 'active-danger');
        } else {
            cardTolak?.classList.add('active', 'tolak', 'active-danger');
            cardTerima?.classList.remove('active', 'terima', 'active-ok');
        }

        window.syncMinyakQuantity();
    };

    window.updateKesimpulanCard = function (radio) {
        const val = (typeof radio === 'string') ? radio : (radio?.value || 'TERIMA');
        window.selectDisposisiMinyak(val);
    };

    // 8. Floating Dock Navigation (Sesuai qc-form.css di atas Bottom Navbar)
    function updateFloatingDock(tabNumber) {
        const btnBack = document.getElementById('dockBtnBack');
        const btnNext = document.getElementById('dockBtnNext');
        const backText = document.getElementById('dockBackText');
        const nextText = document.getElementById('dockNextText');
        const nextIcon = document.getElementById('dockNextIcon');
        if (!btnBack || !btnNext) return;

        const isEdit = !!(window.qcConfig && window.qcConfig.isEdit);

        if (tabNumber === 1) {
            btnBack.style.display = 'none';
            btnNext.style.display = 'inline-flex';
            btnNext.className = 'btn-dock-next btn-primary-state';
            if (nextText) nextText.innerText = 'Lanjut ke 2. Mutu Minyak & FFA';
            if (nextIcon) nextIcon.style.display = 'inline-block';
            btnNext.onclick = function () {
                if (!window.validateMinyakTab(1)) return;
                window.switchMinyakTab(2, true);
            };
        } else {
            btnBack.style.display = 'inline-flex';
            if (backText) backText.innerText = 'Kembali';
            btnBack.onclick = function () { window.switchMinyakTab(1, true); };

            btnNext.style.display = 'inline-flex';
            btnNext.className = 'btn-dock-next btn-success-state';
            if (nextText) nextText.innerText = isEdit ? 'Simpan Perubahan' : 'Simpan QC Minyak';
            if (nextIcon) nextIcon.style.display = 'none';
            btnNext.onclick = function () { window.submitMinyakForm(); };
        }
    }

    // 3. Tactile Choice Cards & Toggle Status Cards (Native Mobile Touch UX)
    function initTactileChoiceCards() {
        document.querySelectorAll('.tactile-choice-card').forEach(function (card) {
            card.addEventListener('click', function (e) {
                const radio = card.querySelector('input[type="radio"]');
                if (!radio) return;

                radio.checked = true;

                // Sync sibling cards with the same radio name
                const radioName = radio.getAttribute('name');
                if (radioName) {
                    document.querySelectorAll(`input[type="radio"][name="${radioName}"]`).forEach(function (r) {
                        const parentCard = r.closest('.tactile-choice-card');
                        if (parentCard) {
                            parentCard.classList.remove('is-checked-ok', 'is-checked-danger', 'is-checked-primary', 'active-ok', 'active-danger', 'active-primary');
                        }
                    });
                }

                // Apply active styling class
                const choiceType = card.getAttribute('data-choice-type') || 'ok';
                if (choiceType === 'ok') {
                    card.classList.add('is-checked-ok');
                } else if (choiceType === 'danger') {
                    card.classList.add('is-checked-danger');
                } else if (choiceType === 'primary') {
                    card.classList.add('is-checked-primary');
                }

                radio.dispatchEvent(new Event('change', { bubbles: true }));
            });
        });

        // Halal Choice Pills
        document.querySelectorAll('.halal-choice-pill').forEach(function (pill) {
            pill.addEventListener('click', function (e) {
                const radio = pill.querySelector('input[type="radio"]');
                if (!radio) return;

                radio.checked = true;

                const radioName = radio.getAttribute('name');
                if (radioName) {
                    document.querySelectorAll(`input[type="radio"][name="${radioName}"]`).forEach(function (r) {
                        const parentPill = r.closest('.halal-choice-pill');
                        if (parentPill) parentPill.classList.remove('active');
                    });
                }

                pill.classList.add('active');
                radio.dispatchEvent(new Event('change', { bubbles: true }));
            });
        });

        // Toggle Status Cards (Minyak Jernih / Tangki Bersih)
        document.querySelectorAll('.toggle-status-card').forEach(function (card) {
            card.addEventListener('click', function (e) {
                const chk = card.querySelector('input[type="checkbox"]');
                if (!chk) return;

                if (e.target !== chk) {
                    chk.checked = !chk.checked;
                }

                if (chk.checked) {
                    card.classList.add('checked');
                } else {
                    card.classList.remove('checked');
                }

                chk.dispatchEvent(new Event('change', { bubbles: true }));
            });
        });
    }

    // 4. Pengaturan Satuan Dinamis (KG vs Liter) Sesuai PO & Master Barang
    window.setMinyakSatuan = function (satuan) {
        if (!satuan) return;
        const upper = String(satuan).trim().toUpperCase();
        if (upper === 'LITER' || upper === 'LTR' || upper === 'L') {
            currentMinyakSatuan = 'Liter';
        } else {
            currentMinyakSatuan = 'KG';
        }

        // 1. Update Hidden Input
        const hidden = document.getElementById('inputMinyakSatuan');
        if (hidden) hidden.value = currentMinyakSatuan;

        // 2. Update Toggle Pill Buttons
        const pillKg = document.getElementById('pillSatuan_KG');
        const pillLiter = document.getElementById('pillSatuan_LITER');
        if (pillKg && pillLiter) {
            if (currentMinyakSatuan === 'KG') {
                pillKg.classList.add('active');
                pillLiter.classList.remove('active');
            } else {
                pillLiter.classList.add('active');
                pillKg.classList.remove('active');
            }
        }

        // 3. Update semua label dan suffix di DOM
        const suffixText = (currentMinyakSatuan === 'KG') ? 'KG' : 'L';
        document.querySelectorAll('.label-satuan-text').forEach(function (el) {
            el.innerText = currentMinyakSatuan;
        });
        document.querySelectorAll('.suffix-satuan-text').forEach(function (el) {
            el.innerText = suffixText;
        });

        // 4. Update label satuan pada kartu disposisi (Kuantitas Diterima / Ditolak)
        document.querySelectorAll('.unit-label-disposisi-minyak').forEach(function (el) {
            el.innerText = currentMinyakSatuan.toLowerCase();
        });

        // 5. Kalkulasi ulang display kuantitas & formula netto
        window.syncMinyakQuantity();
    };

    // 5. Auto-suggest Nama Jenis & Satuan berdasarkan Master Barang Minyak
    window.onMinyakBarangChanged = function (select) {
        if (!select) return;
        const opt = select.selectedOptions ? select.selectedOptions[0] : select.options[select.selectedIndex];
        if (opt) {
            // Deteksi Satuan Dasar Barang
            const satCd = opt.getAttribute('data-satuan-cd') || opt.getAttribute('data-satuan') || '';
            if (satCd) {
                window.setMinyakSatuan(satCd);
            }

            const nama = (opt.getAttribute('data-nama') || opt.text.split(' - ')[1]?.split(' (')[0] || opt.text).trim();
            const upper = nama.toUpperCase();

            let saranJenis = 'RBD Palm Olein / Curah Sawit';
            if (upper.includes('KELAPA') && !upper.includes('SAWIT')) {
                saranJenis = 'Minyak Kelapa (RBD CNO)';
            } else if (upper.includes('SAWIT')) {
                saranJenis = 'RBD Palm Olein / Curah Sawit';
            }

            const inputs = [
                document.getElementById('minyakNamaJenisInput'),
                document.getElementById('namaJenisInput')
            ];

            inputs.forEach(input => {
                if (input && (!input.value || input.dataset.autoFilled === 'true')) {
                    input.value = saranJenis;
                    input.dataset.autoFilled = 'true';
                }
            });
        }
    };

    // 6. Kalkulasi Timbangan Netto & Sinkronisasi
    window.syncMinyakQuantity = function (caller) {
        const inPabrik = document.getElementById('inputJumlahPabrik');
        const inSJ = document.getElementById('inputJumlahSJ');
        const grossInput = document.getElementById('minyakQtyGross');
        const rejectInput = document.getElementById('minyakQtyReject');
        const labelNetto = document.getElementById('labelMinyakNetto');
        const labelNettoFormula = document.getElementById('labelMinyakNettoFormula');
        const cardNettoSJ = document.getElementById('labelSubcardNetto');

        // Sinkronisasi 2 arah Jumlah di Pabrik <-> Timbangan Gross
        if (caller === 'pabrik' && inPabrik && grossInput) {
            grossInput.value = inPabrik.value;
        } else if (caller === 'gross' && grossInput && inPabrik) {
            inPabrik.value = grossInput.value;
        } else {
            if (inPabrik && inPabrik.value && grossInput && (!grossInput.value || grossInput.value == 0)) {
                grossInput.value = inPabrik.value;
            } else if (grossInput && grossInput.value && inPabrik && (!inPabrik.value || inPabrik.value == 0)) {
                inPabrik.value = grossInput.value;
            }
        }

        const sj = parseFloat(inSJ?.value || 0) || 0;
        const gross = parseFloat(grossInput?.value || inPabrik?.value || 0) || 0;
        const reject = parseFloat(rejectInput?.value || 0) || 0;
        const netto = Math.max(0, gross - reject);

        // Satuan aktif saat ini
        const satText = currentMinyakSatuan || 'KG';

        // Format angka ribuan Indonesia
        const formatNum = (val) => val.toLocaleString('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

        if (labelNetto) {
            labelNetto.innerText = `${formatNum(netto)} ${satText}`;
            labelNetto.style.color = (netto <= 0 && gross > 0) ? '#dc2626' : '#059669';
        }

        if (labelNettoFormula) {
            if (reject > 0) {
                labelNettoFormula.innerText = `${formatNum(gross)} ${satText} datang - ${formatNum(reject)} ${satText} reject = ${formatNum(netto)} ${satText} diterima`;
            } else {
                labelNettoFormula.innerText = `Sesuai timbangan datang (${formatNum(gross)} ${satText} tanpa reject)`;
            }
        }

        if (cardNettoSJ) {
            cardNettoSJ.innerText = `Netto: ${formatNum(netto)} ${satText}`;
            cardNettoSJ.style.color = (netto <= 0 && gross > 0) ? '#dc2626' : '#059669';
        }

        // Tampilkan indikator selisih Surat Jalan vs Kedatangan Pabrik
        const selisihBadge = document.getElementById('badgeSelisihTimbangan');
        if (selisihBadge) {
            if (sj > 0 && gross > 0) {
                const diff = gross - sj;
                const pct = ((diff / sj) * 100).toFixed(2);
                selisihBadge.style.display = 'inline-block';
                if (diff < 0) {
                    selisihBadge.className = 'badge-selisih-susut';
                    selisihBadge.innerText = `Susut: ${formatNum(diff)} ${satText} (${pct}%)`;
                } else if (diff > 0) {
                    selisihBadge.className = 'badge-selisih-surplus';
                    selisihBadge.innerText = `Surplus: +${formatNum(diff)} ${satText} (+${pct}%)`;
                } else {
                    selisihBadge.className = 'badge-selisih-pas';
                    selisihBadge.innerText = `Sesuai DO (100%)`;
                }
            } else {
                selisihBadge.style.display = 'none';
            }
        }

        // Jika reject = gross dan gross > 0, otomatis alihkan ke TOLAK
        const radioTerima = document.getElementById('minyakRadioTerima');
        const radioTolak = document.getElementById('minyakRadioTolak');
        if (gross > 0 && reject >= gross) {
            if (radioTolak) {
                radioTolak.checked = true;
                if (typeof window.updateKesimpulanCard === 'function') window.updateKesimpulanCard(radioTolak);
            }
        }

        // Sinkronisasi Kuantitas Diterima & Ditolak pada Kartu Disposisi
        const kesimpulan = document.getElementById('inputKesimpulanQc')?.value || document.getElementById('inputMinyakKesimpulan')?.value || 'TERIMA';
        const inputQtyTerima = document.getElementById('inputQtyTerima');
        const inputQtyTolak = document.getElementById('inputQtyTolak');

        if (kesimpulan === 'TOLAK') {
            if (inputQtyTerima) inputQtyTerima.value = 0;
            if (inputQtyTolak) inputQtyTolak.value = (gross > 0 ? gross.toFixed(2).replace(/\.00$/, '') : 0);
        } else {
            if (inputQtyTerima) inputQtyTerima.value = (netto > 0 ? netto.toFixed(2).replace(/\.00$/, '') : 0);
            if (inputQtyTolak) inputQtyTolak.value = (reject > 0 ? reject.toFixed(2).replace(/\.00$/, '') : 0);
        }
    };

    // 6. Validasi FFA QC (Standard HACCP MFI: Max 0.20%)
    window.checkMinyakAcceptance = function () {
        const ffaInput = document.getElementById('inputMinyakFfaQc');
        const ffaQc = parseFloat(ffaInput?.value || 0);
        const radioTerima = document.getElementById('minyakRadioTerima');
        const radioTolak = document.getElementById('minyakRadioTolak');
        const badgeFfa = document.getElementById('badgeFfaStatus');
        const badgeText = document.getElementById('badgeFfaText');
        const badgeIcon = document.getElementById('badgeFfaIcon');

        if (badgeFfa) {
            if (ffaQc > 0.20) {
                badgeFfa.style.background = '#fee2e2';
                badgeFfa.style.borderColor = '#fca5a5';
                badgeFfa.style.color = '#dc2626';
                if (badgeIcon) badgeIcon.innerText = 'TINGGI';
                if (badgeText) badgeText.innerText = `Melebihi Standar (${ffaQc}% > 0.20%)`;
            } else if (ffaQc > 0) {
                badgeFfa.style.background = '#dcfce7';
                badgeFfa.style.borderColor = '#86efac';
                badgeFfa.style.color = '#166534';
                if (badgeIcon) badgeIcon.innerText = 'OK';
                if (badgeText) badgeText.innerText = `Sesuai Standar (${ffaQc}% <= 0.20%)`;
            } else {
                badgeFfa.style.background = '#dcfce7';
                badgeFfa.style.borderColor = '#86efac';
                badgeFfa.style.color = '#166534';
                if (badgeIcon) badgeIcon.innerText = 'OK';
                if (badgeText) badgeText.innerText = 'Sesuai Standar (<= 0.20%)';
            }
        }

        if (ffaQc > 0.20) {
            if (radioTolak) {
                radioTolak.checked = true;
                if (typeof window.updateKesimpulanCard === 'function') window.updateKesimpulanCard(radioTolak);
            }

            if (typeof window.showQcToast === 'function') {
                window.showQcToast(
                    'FFA Melebihi Batas Maksimal',
                    `Kadar FFA ${ffaQc}% melebihi batas maksimal HACCP (0.20%). Disarankan TOLAK kedatangan minyak ini.`,
                    ffaInput,
                    2,
                    true
                );
            }
        } else if (ffaQc > 0 && ffaQc <= 0.20) {
            if (radioTerima && !radioTerima.checked && radioTolak && !radioTolak.dataset.userManual) {
                radioTerima.checked = true;
                if (typeof window.updateKesimpulanCard === 'function') window.updateKesimpulanCard(radioTerima);
            }
        }
    };

    // 7. Filter & Quick Search Rekanan Supplier
    window.setSupplierCategoryFilter = function (cat) {
        currentSupplierCategory = cat;
        ['BP', 'ALL'].forEach(c => {
            const chip = document.getElementById(`chipSupplier_${c}`);
            if (chip) {
                if (c === cat) chip.classList.add('active-chip');
                else chip.classList.remove('active-chip');
            }
        });
        filterSupplierDropdown();
    };

    window.onSearchSupplier = function (query) {
        currentSupplierSearch = (query || '').toLowerCase().trim();
        const clearBtn = document.getElementById('btnClearSupplierSearch');
        if (clearBtn) clearBtn.style.display = currentSupplierSearch ? 'block' : 'none';
        filterSupplierDropdown();
    };

    window.clearSupplierSearch = function () {
        const input = document.getElementById('supplierSearchInput');
        if (input) input.value = '';
        window.onSearchSupplier('');
    };

    function filterSupplierDropdown() {
        const select = document.getElementById('supplierSelect');
        if (!select) return;
        if (!document.getElementById('supplierFilterChips')) return;

        const badge = document.getElementById('supplierFilterBadge');
        let visibleCount = 0;
        const currentVal = select.value;
        let isCurrentValVisible = false;

        const q = currentSupplierSearch;

        for (let i = 0; i < select.options.length; i++) {
            const opt = select.options[i];
            if (!opt.value) {
                opt.style.display = '';
                opt.disabled = false;
                continue;
            }

            const jenisCd = (opt.getAttribute('data-jenis-cd') || '').toUpperCase();
            const isPetani = opt.getAttribute('data-is-petani') === '1';
            const supNm = (opt.getAttribute('data-supplier-nm') || opt.text).toLowerCase();
            const supCd = (opt.getAttribute('data-supplier-cd') || '').toLowerCase();

            let matchCat = false;
            if (currentSupplierCategory === 'ALL') {
                matchCat = true;
            } else {
                // Khusus Bahan Penolong (BP / Pabrik Minyak Goreng)
                matchCat = (jenisCd === 'BP') || (!isPetani && !supCd.startsWith('skg-') && jenisCd !== 'RAW');
            }

            let matchSearch = true;
            if (q) matchSearch = supNm.includes(q) || supCd.includes(q);

            const isMatch = matchCat && matchSearch;
            if (isMatch) {
                opt.style.display = '';
                opt.disabled = false;
                opt.hidden = false;
                visibleCount++;
                if (opt.value === currentVal) isCurrentValVisible = true;
            } else {
                opt.style.display = 'none';
                opt.disabled = true;
                opt.hidden = true;
            }
        }

        if (badge) {
            badge.innerText = (currentSupplierCategory === 'ALL')
                ? `Filter: Semua Supplier (${visibleCount})`
                : `Filter: Bahan Penolong (${visibleCount})`;
        }

        if (!isCurrentValVisible && currentVal) {
            const selectedPoId = document.getElementById('poSelect')?.value;
            if (!selectedPoId) select.value = '';
        }
    }

    window.onSupplierSelected = function (select) {
        if (!select || !select.value) return;
        const opt = select.selectedOptions ? select.selectedOptions[0] : select.options[select.selectedIndex];
        if (opt) {
            const supNm = opt.getAttribute('data-supplier-nm') || opt.text.split(' (')[0];
            const produsenInput = document.getElementById('namaProdusenInput');
            if (produsenInput) {
                produsenInput.value = supNm.trim();
                produsenInput.dataset.autoFilled = 'true';
            }
        }
    };

    // 8. Filter & Quick Search PO
    window.setPoCategoryFilter = function (cat) {
        currentPoCategory = cat;
        ['AUTO', 'MINYAK', 'ALL'].forEach(k => {
            const btn = document.getElementById(`chipPo_${k}`);
            if (btn) {
                if (k === cat) btn.classList.add('active-chip');
                else btn.classList.remove('active-chip');
            }
        });
        filterPoDropdown();
    };

    window.onSearchPo = function (query) {
        currentPoSearch = (query || '').toLowerCase().trim();
        const clearBtn = document.getElementById('btnClearPoSearch');
        if (clearBtn) clearBtn.style.display = currentPoSearch ? 'block' : 'none';
        filterPoDropdown();
    };

    window.clearPoSearch = function () {
        const input = document.getElementById('poSearchInput');
        if (input) input.value = '';
        window.onSearchPo('');
    };

    function filterPoDropdown() {
        const select = document.getElementById('poSelect');
        if (!select) return;
        if (!document.getElementById('poFilterChips')) return;

        const badge = document.getElementById('poFilterBadge');
        let visibleCount = 0;
        const currentVal = select.value;
        let isCurrentValVisible = false;
        const q = currentPoSearch;

        for (let i = 0; i < select.options.length; i++) {
            const opt = select.options[i];
            if (!opt.value) {
                opt.style.display = '';
                opt.disabled = false;
                continue;
            }

            const komoditasAttr = opt.getAttribute('data-komoditas') || '';
            const komoditasList = komoditasAttr.split(',').map(s => s.trim().toUpperCase());
            const searchText = (opt.getAttribute('data-search') || opt.text).toLowerCase();

            let matchCat = (currentPoCategory === 'ALL') ? true : komoditasList.includes('MINYAK');
            let matchSearch = q ? searchText.includes(q) : true;

            const isMatch = matchCat && matchSearch;
            if (isMatch) {
                opt.style.display = '';
                opt.disabled = false;
                opt.hidden = false;
                visibleCount++;
                if (opt.value === currentVal) isCurrentValVisible = true;
            } else {
                opt.style.display = 'none';
                opt.disabled = true;
                opt.hidden = true;
            }
        }

        if (badge) badge.innerText = `Filter: Minyak Goreng (${visibleCount} PO)`;
        if (currentVal && !isCurrentValVisible) select.value = '';
    }

    // PO Multi-Item Selector & Selection Auto-fill untuk Minyak Goreng (Seragam Singkong)
    function renderPoItemsCards(items, selectedPodtlId) {
        const box = document.getElementById('boxPoItemsSelector');
        const list = document.getElementById('poItemsCardsList');
        const badgeCount = document.getElementById('countPoItemsBadge');
        const bSel = document.getElementById('minyakBarangSelect');

        if (!items || items.length === 0) {
            if (box) box.style.display = 'none';
            if (bSel && originalBarangOptionsHTML) {
                bSel.innerHTML = originalBarangOptionsHTML;
            }
            currentPodtlId = null;
            const hiddenPodtl = document.getElementById('inputSelectedPodtlId');
            if (hiddenPodtl) hiddenPodtl.value = '';
            return;
        }

        if (box) box.style.display = 'block';
        if (badgeCount) badgeCount.innerText = items.length;

        // Tentukan podtl_id aktif (Prioritaskan item yang belum selesai diuji)
        let activeId = selectedPodtlId;
        if (!activeId || !items.some(it => String(it.podtl_id) === String(activeId))) {
            const unTested = items.find(it => !it.is_selesai_qc && (typeof it.sisa_belum_qc === 'undefined' || it.sisa_belum_qc > 0));
            activeId = unTested ? unTested.podtl_id : items[0].podtl_id;
        }
        currentPodtlId = activeId;
        const hiddenPodtl = document.getElementById('inputSelectedPodtlId');
        if (hiddenPodtl) hiddenPodtl.value = activeId;

        // Filter dropdown minyakBarangSelect agar berisi item-item PO ini
        if (bSel) {
            bSel.innerHTML = '';
            items.forEach(it => {
                const opt = document.createElement('option');
                opt.value = it.barang_id;
                const unit = it.satuan_cd || it.satuan || 'KG';
                const sisa = (typeof it.sisa_belum_qc !== 'undefined') ? it.sisa_belum_qc : (it.sisa_qty > 0 ? it.sisa_qty : it.pesan_qty);
                const statusTag = it.is_selesai_qc ? '[SELESAI DIUJI] ' : (it.qc_tested_qty > 0 ? '[UJI SEBAGIAN] ' : '');
                opt.text = `${statusTag}${it.barang_nm} • Sisa Belum QC: ${sisa.toLocaleString('id-ID')} ${unit}`;
                opt.setAttribute('data-nama', it.barang_nm);
                opt.setAttribute('data-satuan', it.satuan || 'KG');
                opt.setAttribute('data-satuan-cd', it.satuan_cd || 'KG');
                opt.setAttribute('data-podtl-id', it.podtl_id);
                opt.setAttribute('data-sisa-qty', sisa);
                opt.setAttribute('data-pesan-qty', it.pesan_qty);
                if (String(it.podtl_id) === String(activeId)) {
                    opt.selected = true;
                }
                bSel.appendChild(opt);
            });
        }

        // Render Kartu Interaktif (Header + 3-Col Metrics Strip tanpa emoji)
        if (list) {
            list.innerHTML = '';
            items.forEach((it) => {
                const isActive = (String(it.podtl_id) === String(activeId));
                const sisa = (typeof it.sisa_belum_qc !== 'undefined') ? it.sisa_belum_qc : (it.sisa_qty > 0 ? it.sisa_qty : it.pesan_qty);
                const isCompleted = !!it.is_selesai_qc || sisa <= 0;
                const isPartial = !isCompleted && (it.qc_tested_qty > 0);
                const unit = it.satuan_cd || it.satuan || 'KG';

                const card = document.createElement('div');
                card.className = `po-item-card ${isActive ? 'is-active' : ''} ${isCompleted ? 'is-completed' : (isPartial ? 'is-partial' : 'is-pending')}`;
                card.id = `poItemCard_${it.podtl_id}`;
                card.onclick = function () {
                    window.selectPoItem(it.podtl_id);
                };

                let iconHtml = '<span class="po-item-radio-circle"></span>';
                let badgeHtml = '<span class="po-item-badge badge-pending">Belum Diuji</span>';
                if (isCompleted) {
                    iconHtml = '<span class="po-item-check-icon"><svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg></span>';
                    badgeHtml = '<span class="po-item-badge badge-completed">Selesai Diuji</span>';
                } else if (isPartial) {
                    badgeHtml = '<span class="po-item-badge badge-partial">Uji Sebagian</span>';
                }

                card.innerHTML = `
                    <div class="po-item-header">
                        <div class="po-item-header-left">
                            ${iconHtml}
                            <span class="po-item-title">${it.barang_nm}</span>
                        </div>
                        ${badgeHtml}
                    </div>
                    <div class="po-item-metrics-strip">
                        <div class="po-item-metric">
                            <span class="po-item-metric-lbl">PO Pesan</span>
                            <span class="po-item-metric-val">${it.pesan_qty.toLocaleString('id-ID')} ${unit}</span>
                        </div>
                        <div class="po-item-metric">
                            <span class="po-item-metric-lbl">Sudah Diuji</span>
                            <span class="po-item-metric-val text-tested">${it.qc_tested_qty.toLocaleString('id-ID')} ${unit}</span>
                        </div>
                        <div class="po-item-metric">
                            <span class="po-item-metric-lbl">Sisa Belum QC</span>
                            <span class="po-item-metric-val ${isCompleted ? 'text-done' : 'text-sisa'}">${sisa.toLocaleString('id-ID')} ${unit}</span>
                        </div>
                    </div>
                `;
                list.appendChild(card);
            });
        }
    }

    window.selectPoItem = function (podtlId) {
        currentPodtlId = podtlId;
        const hiddenPodtl = document.getElementById('inputSelectedPodtlId');
        if (hiddenPodtl) hiddenPodtl.value = podtlId;

        const poId = document.getElementById('poSelect')?.value;
        const poData = window.qcConfig?.poList?.[poId] || window.appConfig?.poListData?.[poId];
        if (!poData || !poData.items) return;

        const targetItem = poData.items.find(it => String(it.podtl_id) === String(podtlId));
        if (!targetItem) return;

        // Update class is-active pada kartu
        document.querySelectorAll('.po-item-card').forEach(c => c.classList.remove('is-active'));
        const activeCard = document.getElementById(`poItemCard_${podtlId}`);
        if (activeCard) activeCard.classList.add('is-active');

        // Update select barang
        const bSel = document.getElementById('minyakBarangSelect');
        if (bSel) {
            bSel.value = targetItem.barang_id;
            window.onMinyakBarangChanged(bSel);
        }

        // Sinkronkan Satuan (KG vs Liter)
        if (targetItem.satuan_cd || targetItem.satuan) {
            window.setMinyakSatuan(targetItem.satuan_cd || targetItem.satuan);
        }

        // Update kuantitas
        const sisaQty = targetItem.sisa_qty > 0 ? targetItem.sisa_qty : targetItem.pesan_qty;
        const inSJ = document.getElementById('inputJumlahSJ');
        const inPabrik = document.getElementById('inputJumlahPabrik');
        const grossInput = document.getElementById('minyakQtyGross');

        if (inSJ && (!inSJ.value || inSJ.dataset.autoFilled === 'true' || inSJ.value == 0)) {
            inSJ.value = sisaQty;
            inSJ.dataset.autoFilled = 'true';
        }
        if (inPabrik && (!inPabrik.value || inPabrik.dataset.autoFilled === 'true' || inPabrik.value == 0)) {
            inPabrik.value = sisaQty;
            inPabrik.dataset.autoFilled = 'true';
        }
        if (grossInput && (!grossInput.value || grossInput.dataset.autoFilled === 'true' || grossInput.value == 0)) {
            grossInput.value = sisaQty;
            grossInput.dataset.autoFilled = 'true';
        }

        // Update nama jenis
        const namaJenisInputs = [
            document.getElementById('namaJenisInput'),
            document.getElementById('minyakNamaJenisInput')
        ];
        namaJenisInputs.forEach(input => {
            if (input && (!input.value || input.dataset.autoFilled === 'true')) {
                input.value = targetItem.barang_nm || 'RBD Palm Olein / Curah Sawit';
                input.dataset.autoFilled = 'true';
            }
        });

        window.syncMinyakQuantity();
    };

    // =========================================================================
    // KUNCI FIELD DARI PO (INTEGRITAS DATA PO - SUPPLIER, GUDANG & MASTER BARANG)
    // =========================================================================
    window.toggleMinyakPoLockFields = function (isLocked, po) {
        const sSelect = document.getElementById('supplierSelect');
        const gSelect = document.getElementById('gudangSelect');
        const bSelect = document.getElementById('minyakBarangSelect');
        const produsenInput = document.getElementById('namaProdusenInput');

        const badgeSupplier = document.getElementById('badgeLockSupplier');
        const badgeGudang = document.getElementById('badgeLockGudang');
        const badgeBarang = document.getElementById('badgeLockBarang');

        if (isLocked) {
            // Lock Supplier
            if (sSelect) {
                sSelect.style.pointerEvents = 'none';
                sSelect.style.backgroundColor = '#f1f5f9';
                sSelect.style.borderColor = '#cbd5e1';
                sSelect.setAttribute('tabindex', '-1');
            }
            if (badgeSupplier) {
                badgeSupplier.style.display = 'inline-flex';
                if (po?.supplier_nm) badgeSupplier.innerText = `Terkunci (${po.supplier_nm})`;
            }

            // Lock Gudang
            if (gSelect) {
                gSelect.style.pointerEvents = 'none';
                gSelect.style.backgroundColor = '#f1f5f9';
                gSelect.style.borderColor = '#cbd5e1';
                gSelect.setAttribute('tabindex', '-1');
            }
            if (badgeGudang) badgeGudang.style.display = 'inline-flex';

            // Lock Master Barang Minyak
            if (bSelect) {
                bSelect.style.pointerEvents = 'none';
                bSelect.style.backgroundColor = '#f1f5f9';
                bSelect.style.borderColor = '#cbd5e1';
                bSelect.setAttribute('tabindex', '-1');
            }
            if (badgeBarang) badgeBarang.style.display = 'inline-flex';

            if (produsenInput && po?.supplier_nm) {
                produsenInput.value = po.supplier_nm;
                produsenInput.readOnly = true;
                produsenInput.style.backgroundColor = '#f1f5f9';
            }
        } else {
            // Unlock Supplier
            if (sSelect) {
                sSelect.style.pointerEvents = 'auto';
                sSelect.style.backgroundColor = '#ffffff';
                sSelect.style.borderColor = '#e2e8f0';
                sSelect.removeAttribute('tabindex');
            }
            if (badgeSupplier) badgeSupplier.style.display = 'none';

            // Unlock Gudang
            if (gSelect) {
                gSelect.style.pointerEvents = 'auto';
                gSelect.style.backgroundColor = '#ffffff';
                gSelect.style.borderColor = '#e2e8f0';
                gSelect.removeAttribute('tabindex');
            }
            if (badgeGudang) badgeGudang.style.display = 'none';

            // Unlock Master Barang Minyak
            if (bSelect) {
                bSelect.style.pointerEvents = 'auto';
                bSelect.style.backgroundColor = '#ffffff';
                bSelect.style.borderColor = '#e2e8f0';
                bSelect.removeAttribute('tabindex');
            }
            if (badgeBarang) badgeBarang.style.display = 'none';

            if (produsenInput) {
                produsenInput.readOnly = false;
                produsenInput.style.backgroundColor = '#ffffff';
            }
        }
    };

    window.onPoSelected = function (select) {
        if (!select || !select.value) {
            renderPoItemsCards([], null);
            window.toggleMinyakPoLockFields(false);
            return;
        }
        const poId = select.value;
        const poData = window.qcConfig?.poList?.[poId] || window.appConfig?.poListData?.[poId];
        if (!poData) {
            renderPoItemsCards([], null);
            window.toggleMinyakPoLockFields(false);
            return;
        }

        // 1. Pilih Mitra Vendor & Sinkronkan
        if (poData.supplier_id) {
            const supSelect = document.getElementById('supplierSelect');
            if (supSelect) {
                let targetOpt = supSelect.querySelector(`option[value="${poData.supplier_id}"]`);
                if (!targetOpt && poData.supplier_nm) {
                    targetOpt = document.createElement('option');
                    targetOpt.value = poData.supplier_id;
                    targetOpt.text = `${poData.supplier_nm}`;
                    targetOpt.setAttribute('data-supplier-nm', poData.supplier_nm);
                    supSelect.appendChild(targetOpt);
                }
                supSelect.value = poData.supplier_id;
                window.onSupplierSelected(supSelect);
            }
        }

        // 2. Auto-fill Nama Produsen jika kosong / auto-filled
        const produsenInput = document.getElementById('namaProdusenInput');
        if (produsenInput && poData.supplier_nm && (!produsenInput.value || produsenInput.dataset.autoFilled === 'true')) {
            produsenInput.value = poData.supplier_nm;
            produsenInput.dataset.autoFilled = 'true';
        }

        // 3. Auto-fill Gudang Tujuan Bongkar
        if (poData.gudang_id) {
            const gudangSelect = document.getElementById('gudangSelect');
            if (gudangSelect) gudangSelect.value = poData.gudang_id;
        }

        // 4. Auto-fill Bahan Baku, Spesifikasi Jenis, Satuan & Kuantitas dari PO
        if (poData.items && poData.items.length > 0) {
            renderPoItemsCards(poData.items, poData.items[0].podtl_id);
            window.selectPoItem(poData.items[0].podtl_id);
        } else {
            renderPoItemsCards([], null);
        }

        // 5. Terapkan kunci integritas data PO
        window.toggleMinyakPoLockFields(true, poData);
    };

    // 9. Validasi & Submit Form Khusus Minyak
    function injectHiddenInput(name, value) {
        let el = document.querySelector(`input[name="${name}"]`);
        if (el) {
            el.value = value;
            return;
        }
        el = document.createElement('input');
        el.type = 'hidden';
        el.name = name;
        el.value = value;
        document.getElementById('qcMinyakForm').appendChild(el);
    }

    function showSubmitLoading(title = 'Menyimpan Data QC Minyak...') {
        isSubmitting = true;
        const overlay = document.getElementById('qcSubmitOverlay');
        const overlayTitle = document.getElementById('overlayTitle');
        if (overlayTitle) overlayTitle.innerText = title;
        if (overlay) overlay.style.display = 'flex';

        document.querySelectorAll('button[type="submit"], #btnSimpanCepat, #dockBtnNext, #btnTopSimpanCepat').forEach(btn => {
            btn.disabled = true;
            btn.style.opacity = '0.5';
            btn.style.pointerEvents = 'none';
        });
    }

    function showMinyakValidationToast(title, message, targetEl, targetTab) {
        if (targetTab) {
            window.switchMinyakTab(targetTab, false);
        }

        if (typeof window.showQcToast === 'function') {
            window.showQcToast(title, message, targetEl, targetTab, false);
        } else {
            let container = document.querySelector('.qc-toast-container');
            if (!container) {
                container = document.createElement('div');
                container.className = 'qc-toast-container';
                document.body.appendChild(container);
            }
            const toast = document.createElement('div');
            toast.className = 'qc-toast';
            toast.innerHTML = `
                <div class="qc-toast-header">
                    <span class="qc-toast-title">${title}</span>
                </div>
                <div class="qc-toast-body">${message}</div>
            `;
            container.appendChild(toast);
            setTimeout(() => {
                toast.style.animation = 'toastSlideOut 0.25s ease forwards';
                setTimeout(() => toast.remove(), 260);
            }, 4200);
        }

        if (targetEl) {
            setTimeout(() => {
                targetEl.scrollIntoView({ behavior: 'smooth', block: 'center' });
                targetEl.classList.remove('field-error-pulse');
                void targetEl.offsetWidth;
                targetEl.classList.add('field-error-pulse');
                if (typeof targetEl.focus === 'function') {
                    targetEl.focus({ preventScroll: true });
                }
                setTimeout(() => targetEl.classList.remove('field-error-pulse'), 2500);
            }, 80);
        }
    }

    window.validateMinyakTab = function (tabNumber) {
        if (tabNumber === 1) {
            const supplierSelect = document.getElementById('supplierSelect');
            if (!supplierSelect || !supplierSelect.value) {
                showMinyakValidationToast(
                    'Mitra Supplier Wajib Dipilih',
                    'Silakan pilih Mitra Supplier / Produsen Minyak terlebih dahulu.',
                    supplierSelect,
                    1
                );
                return false;
            }

            const gudangSelect = document.getElementById('gudangSelect');
            if (!gudangSelect || !gudangSelect.value) {
                showMinyakValidationToast(
                    'Gudang Bongkar Wajib Dipilih',
                    'Silakan tentukan Gudang Tujuan Bongkar muatan minyak.',
                    gudangSelect,
                    1
                );
                return false;
            }

            const tglInput = document.getElementById('inputTglDatang');
            if (!tglInput || !tglInput.value || !tglInput.value.trim()) {
                showMinyakValidationToast(
                    'Tanggal Datang Wajib Diisi',
                    'Silakan isi tanggal dan waktu kedatangan armada minyak.',
                    tglInput,
                    1
                );
                return false;
            }

            const minyakSelect = document.getElementById('minyakBarangSelect');
            if (!minyakSelect || !minyakSelect.value) {
                showMinyakValidationToast(
                    'Bahan Baku Belum Dipilih',
                    'Pilih item komoditas minyak goreng yang diuji.',
                    minyakSelect,
                    1
                );
                return false;
            }

            const platInput = document.querySelector('input[name="plat_nomor_truk"]');
            const platVal = (platInput?.value || '').trim();
            if (!platVal || platVal.length < 3) {
                showMinyakValidationToast(
                    'Plat Truk Wajib Diisi',
                    'Nomor polisi / plat truk tangki wajib diisi minimal 3 karakter.',
                    platInput,
                    1
                );
                return false;
            }

            const sopirInput = document.querySelector('input[name="sopir_nama"]');
            const sopirVal = (sopirInput?.value || '').trim();
            if (!sopirVal) {
                showMinyakValidationToast(
                    'Nama Sopir Wajib Diisi',
                    'Silakan isi nama sopir / pengemudi armada pengangkut.',
                    sopirInput,
                    1
                );
                return false;
            }

            const inputJumlahSJ = document.getElementById('inputJumlahSJ');
            const sjVal = parseFloat(inputJumlahSJ?.value || 0);
            if (isNaN(sjVal) || sjVal <= 0) {
                showMinyakValidationToast(
                    'Kuantitas Surat Jalan Kosong',
                    `Jumlah kuantitas pada Surat Jalan wajib diisi lebih dari 0 ${currentMinyakSatuan}.`,
                    inputJumlahSJ,
                    1
                );
                return false;
            }

            const pabrikInput = document.getElementById('inputJumlahPabrik');
            const pabrikVal = parseFloat(pabrikInput?.value || 0);
            if (isNaN(pabrikVal) || pabrikVal <= 0) {
                showMinyakValidationToast(
                    'Jumlah di Pabrik Kosong',
                    `Kuantitas timbangan di pabrik wajib diisi lebih dari 0 ${currentMinyakSatuan}.`,
                    pabrikInput,
                    1
                );
                return false;
            }

            return true;
        }

        if (tabNumber === 2) {
            const pabrikInput = document.getElementById('inputJumlahPabrik');
            const pabrikVal = parseFloat(pabrikInput?.value || 0);
            const grossInput = document.getElementById('minyakQtyGross');
            const grossVal = parseFloat(grossInput?.value || 0);
            const effectiveGross = (!isNaN(grossVal) && grossVal > 0) ? grossVal : (!isNaN(pabrikVal) ? pabrikVal : 0);

            if (isNaN(effectiveGross) || effectiveGross <= 0) {
                showMinyakValidationToast(
                    'Timbangan Gross Kosong',
                    `Kuantitas timbangan kedatangan minyak wajib diisi lebih dari 0 ${currentMinyakSatuan}.`,
                    grossInput || pabrikInput,
                    2
                );
                return false;
            }

            const rejectInput = document.getElementById('minyakQtyReject');
            const rejectRaw = (rejectInput?.value || '').trim();
            const rejectVal = rejectRaw === '' ? 0 : parseFloat(rejectRaw);
            if (isNaN(rejectVal) || rejectVal < 0) {
                showMinyakValidationToast(
                    'Qty Reject Tidak Valid',
                    'Kuantitas reject tidak boleh bernilai negatif (kurang dari 0).',
                    rejectInput,
                    2
                );
                return false;
            }
            if (rejectVal > effectiveGross) {
                showMinyakValidationToast(
                    'Qty Reject Melebihi Timbangan Gross',
                    `Kuantitas reject (${rejectVal} ${currentMinyakSatuan}) tidak boleh melebihi timbangan gross (${effectiveGross} ${currentMinyakSatuan}) agar netto tidak minus.`,
                    rejectInput,
                    2
                );
                return false;
            }

            const ffaCoaInput = document.getElementById('inputMinyakFfaCoa') || document.querySelector('input[name="minyak_ffa_coa"], input[name="items[0][ffa_coa]"]');
            const ffaCoaRaw = (ffaCoaInput?.value || '').trim();
            if (ffaCoaRaw !== '') {
                const ffaCoaVal = parseFloat(ffaCoaRaw);
                if (isNaN(ffaCoaVal) || ffaCoaVal < 0 || ffaCoaVal > 100) {
                    showMinyakValidationToast(
                        'Nilai FFA COA Tidak Valid',
                        'Jika diisi, kadar FFA di COA harus berada dalam rentang 0% hingga 100%.',
                        ffaCoaInput,
                        2
                    );
                    return false;
                }
            }

            const ffaQcInput = document.getElementById('inputMinyakFfaQc') || document.querySelector('input[name="minyak_ffa_qc"], input[name="items[0][ffa_qc]"]');
            const ffaQcRaw = (ffaQcInput?.value || '').trim();
            if (ffaQcRaw === '') {
                showMinyakValidationToast(
                    'FFA Cek QC Wajib Diisi',
                    'Kadar FFA hasil pengecekan QC Mirasa wajib diisi sebelum menyimpan.',
                    ffaQcInput,
                    2
                );
                return false;
            }
            const ffaQcVal = parseFloat(ffaQcRaw);
            if (isNaN(ffaQcVal) || ffaQcVal < 0 || ffaQcVal > 100) {
                showMinyakValidationToast(
                    'Nilai FFA QC Tidak Valid',
                    'Kadar FFA hasil pengecekan QC harus berada dalam rentang 0% hingga 100%.',
                    ffaQcInput,
                    2
                );
                return false;
            }

            const bebasCemaranRadio = document.querySelector('input[name="bebas_cemaran_st"]:checked');
            const isAdaCemaran = bebasCemaranRadio && bebasCemaranRadio.value === '0';
            const kesimpulan = (document.getElementById('inputKesimpulanQc')?.value || document.getElementById('inputMinyakKesimpulan')?.value || 'TERIMA').toUpperCase();

            if (isAdaCemaran && kesimpulan === 'TERIMA') {
                showMinyakValidationToast(
                    'Pelanggaran Keamanan Pangan',
                    'Armada yang terindikasi ada cemaran / najis tidak diperbolehkan berstatus TERIMA. Wajib pilih TOLAK.',
                    document.getElementById('cardDisposisiTolak') || document.getElementById('cardTransportCemar'),
                    2
                );
                return false;
            }

            if (kesimpulan === 'TOLAK' || rejectVal > 0) {
                const komentarInput = document.getElementById('inputMinyakKomentar') || document.querySelector('textarea[name="minyak_komentar"], textarea[name="catatan_umum"]');
                const catatanVal = (komentarInput?.value || '').trim();
                if (catatanVal.length < 5) {
                    showMinyakValidationToast(
                        'Alasan Penolakan / Reject Wajib Diisi',
                        'Keputusan TOLAK atau adanya qty reject wajib menyertakan catatan alasan minimal 5 karakter.',
                        komentarInput,
                        2
                    );
                    return false;
                }
            }

            const petugasInput = document.getElementById('inputPetugasQc') || document.querySelector('input[name="petugas_qc_nama"]');
            const petugasVal = (petugasInput?.value || '').trim();
            if (!petugasVal) {
                showMinyakValidationToast(
                    'Nama Petugas QC Wajib Diisi',
                    'Silakan isi nama petugas QC pemeriksa sebelum menyimpan.',
                    petugasInput,
                    2
                );
                return false;
            }

            return true;
        }

        return true;
    };

    window.submitMinyakForm = function () {
        if (isSubmitting) return;

        if (!window.validateMinyakTab(1)) return;
        if (!window.validateMinyakTab(2)) return;

        const supplierSelect = document.getElementById('supplierSelect');
        const gudangSelect = document.getElementById('gudangSelect');
        const inputJumlahSJ = document.getElementById('inputJumlahSJ');
        const sjVal = parseFloat(inputJumlahSJ?.value || 0);
        const minyakSelect = document.getElementById('minyakBarangSelect');
        const pabrikInput = document.getElementById('inputJumlahPabrik');
        const pabrikVal = parseFloat(pabrikInput?.value || 0);
        const grossInput = document.getElementById('minyakQtyGross');
        const grossVal = parseFloat(grossInput?.value || 0);

        // Kuantitas kedatangan pabrik: prioritas input pabrik jika diisi > 0 oleh pengguna
        const finalPabrik = (pabrikVal > 0) ? pabrikVal : (grossVal > 0 ? grossVal : sjVal);
        const finalGross = (grossVal > 0 && pabrikVal <= 0) ? grossVal : finalPabrik;

        if (pabrikInput) pabrikInput.value = finalPabrik;
        if (grossInput) grossInput.value = finalGross;

        // Siapkan Payload khusus Minyak
        const bId = minyakSelect.value;
        const curNamaJenis = document.getElementById('minyakNamaJenisInput')?.value?.trim() || document.getElementById('namaJenisInput')?.value?.trim() || 'Minyak Goreng Kelapa Sawit';

        const reject = parseFloat(document.getElementById('minyakQtyReject')?.value || 0) || 0;
        const kesimpulan = document.getElementById('inputKesimpulanQc')?.value || document.getElementById('inputMinyakKesimpulan')?.value || 'TERIMA';

        if (window.qcConfig?.isEdit && window.qcConfig?.editQcItem?.qcdtl_id) {
            injectHiddenInput('items[0][qcdtl_id]', window.qcConfig.editQcItem.qcdtl_id);
        }

        injectHiddenInput('nama_jenis', curNamaJenis);
        if (currentPodtlId) {
            injectHiddenInput('items[0][podtl_id]', currentPodtlId);
            injectHiddenInput('podtl_id', currentPodtlId);
        }
        injectHiddenInput('minyak_satuan', currentMinyakSatuan);
        injectHiddenInput('satuan', currentMinyakSatuan);
        injectHiddenInput('items[0][satuan]', currentMinyakSatuan);
        injectHiddenInput('items[0][barang_id]', bId);
        injectHiddenInput('items[0][qty_timbang_gross]', finalGross);
        injectHiddenInput('items[0][qty_reject]', reject);
        injectHiddenInput('items[0][qty_netto_lolos]', Math.max(0, finalGross - reject));
        injectHiddenInput('items[0][keputusan_qc]', kesimpulan === 'TERIMA' ? 'PASSED' : 'REJECT_TOTAL');
        injectHiddenInput('items[0][grade_cd]', kesimpulan === 'TERIMA' ? 'NON-GRADE' : 'REJECT');
        injectHiddenInput('grade_cd', kesimpulan === 'TERIMA' ? 'NON-GRADE' : 'REJECT');
        injectHiddenInput('items[0][status_raw_material]', document.getElementById('minyakStatusRawMaterialHidden')?.value || 'OK');
        injectHiddenInput('items[0][tipe_wadah_minyak]', document.querySelector('input[name="minyak_tipe_wadah"]:checked')?.value || 'TANGKI');
        injectHiddenInput('items[0][kondisi_tangki_jerigen]', document.querySelector('input[name="minyak_kondisi_wadah"]:checked')?.value || 'OK');
        injectHiddenInput('items[0][ffa_coa]', document.querySelector('input[name="minyak_ffa_coa"]')?.value || '');
        injectHiddenInput('items[0][ffa_qc]', document.querySelector('input[name="minyak_ffa_qc"]')?.value || '');
        injectHiddenInput('items[0][minyak_jernih_st]', document.querySelector('input[name="minyak_jernih_st"]')?.checked ? 1 : 0);
        injectHiddenInput('items[0][tangki_bersih_st]', document.querySelector('input[name="minyak_tangki_bersih_st"]')?.checked ? 1 : 0);
        injectHiddenInput('items[0][catatan_dtl]', document.querySelector('textarea[name="minyak_komentar"]')?.value || '');
        injectHiddenInput('catatan_umum', document.querySelector('textarea[name="minyak_komentar"]')?.value || '');

        // Header level
        injectHiddenInput('kesimpulan_qc', kesimpulan);
        injectHiddenInput('jumlah_di_pabrik', finalPabrik);
        injectHiddenInput('jumlah_surat_jalan', sjVal > 0 ? sjVal : finalPabrik);
        const sampleGr = document.querySelector('input[name="jumlah_sample_gr"]');
        injectHiddenInput('jumlah_sample_gr', parseFloat(sampleGr?.value || 250) || 250);

        injectHiddenInput('status_uji_goreng', 'SELESAI');
        injectHiddenInput('tahap_uji', 'PENGUJIAN_1');

        const petugasQc = document.getElementById('inputPetugasQc')?.value?.trim();
        if (petugasQc) injectHiddenInput('petugas_qc_nama', petugasQc);

        const supervisorQc = document.getElementById('inputSupervisorQc')?.value?.trim();
        if (supervisorQc) injectHiddenInput('qc_supervisor_nama', supervisorQc);

        const isEdit = !!(window.qcConfig && window.qcConfig.isEdit);
        showSubmitLoading(
            isEdit
                ? 'Memperbarui Data QC Minyak...'
                : (kesimpulan === 'TOLAK' ? 'Menyimpan Penolakan Minyak...' : 'Menyimpan QC Minyak & Menyiapkan Gudang...')
        );
        document.getElementById('qcMinyakForm').submit();
    };

    // 10. Inisialisasi Saat Dimuat
    document.addEventListener('DOMContentLoaded', function () {
        const bSelInit = document.getElementById('minyakBarangSelect');
        if (bSelInit && !originalBarangOptionsHTML) {
            originalBarangOptionsHTML = bSelInit.innerHTML;
        }

        window.switchMinyakTab(1);
        initTactileChoiceCards();
        filterSupplierDropdown();
        filterPoDropdown();

        // Inisialisasi Tanggal & Waktu Kedatangan
        const inputTgl = document.getElementById('inputTglDatang');
        if (inputTgl) {
            const hasOld = inputTgl.getAttribute('data-has-old') === '1';
            if (!hasOld) {
                window.setCurrentDateTime();
            } else {
                updateInspectionTimeDisplay(inputTgl.value);
            }
            inputTgl.addEventListener('input', function () {
                updateInspectionTimeDisplay(this.value);
            });
            inputTgl.addEventListener('change', function () {
                updateInspectionTimeDisplay(this.value);
            });
        }

        // Inisialisasi Satuan Awal (Default KG atau sesuai old value)
        const initSatuanInput = document.getElementById('inputMinyakSatuan');
        if (initSatuanInput && initSatuanInput.value) {
            window.setMinyakSatuan(initSatuanInput.value);
        }

        const poSelect = document.getElementById('poSelect');
        if (poSelect && poSelect.value) {
            if (window.qcConfig?.isEdit && window.qcConfig?.editQcItem) {
                const poData = window.qcConfig?.poList?.[poSelect.value] || window.appConfig?.poListData?.[poSelect.value];
                if (poData) {
                    if (poData.items && poData.items.length > 0) {
                        renderPoItemsCards(poData.items, window.qcConfig.editQcItem.podtl_id || poData.items[0].podtl_id);
                    }
                    window.toggleMinyakPoLockFields(true, poData);
                }
            } else {
                window.onPoSelected(poSelect);
            }
        } else {
            window.toggleMinyakPoLockFields(false);
            const bSel = document.getElementById('minyakBarangSelect');
            if (bSel && !window.qcConfig?.isEdit) window.onMinyakBarangChanged(bSel);
        }

        const inPabrik = document.getElementById('inputJumlahPabrik');
        const grossInput = document.getElementById('minyakQtyGross');
        const inSJ = document.getElementById('inputJumlahSJ');

        if (inPabrik) {
            inPabrik.addEventListener('input', function () {
                this.dataset.autoFilled = 'false';
                if (grossInput) {
                    grossInput.value = this.value;
                    grossInput.dataset.autoFilled = 'false';
                }
                window.syncMinyakQuantity('pabrik');
            });
        }
        if (grossInput) {
            grossInput.addEventListener('input', function () {
                this.dataset.autoFilled = 'false';
                if (inPabrik) {
                    inPabrik.value = this.value;
                    inPabrik.dataset.autoFilled = 'false';
                }
                window.syncMinyakQuantity('gross');
            });
        }
        if (inSJ) {
            inSJ.addEventListener('input', function () {
                this.dataset.autoFilled = 'false';
                if (inPabrik && (!inPabrik.value || inPabrik.value == 0 || inPabrik.dataset.autoFilled === 'true')) {
                    inPabrik.value = this.value;
                    if (grossInput) grossInput.value = this.value;
                    window.syncMinyakQuantity();
                }
            });
        }

        window.syncMinyakQuantity();
        if (typeof window.checkMinyakAcceptance === 'function') {
            window.checkMinyakAcceptance();
        }

        // Pulihkan tab aktif terakhir
        let activeTab = 1;
        const hashMatch = window.location.hash.match(/tab(\d+)/);
        if (hashMatch) {
            activeTab = parseInt(hashMatch[1], 10);
        } else {
            const savedTab = sessionStorage.getItem('qc_minyak_active_tab');
            if (savedTab) activeTab = parseInt(savedTab, 10);
        }
        window.switchMinyakTab(activeTab || 1);
    });

})();
