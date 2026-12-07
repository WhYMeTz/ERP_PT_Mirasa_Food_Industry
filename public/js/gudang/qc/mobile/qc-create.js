/**
 * QC MOBILE CREATE JAVASCRIPT - PT MIRASA FOOD INDUSTRY
 * Modul Interaksi & Kalkulasi Form QC Inbound Multi-Komoditas Lapangan
 */

(function () {
    'use strict';

    // 1. Inisialisasi Data Global dari window.qcConfig
    const config = window.qcConfig || {};
    const RAW_MATERIALS = config.rawMaterials || [];
    const PO_LIST = config.poList || {};
    const STOK_GRADE_A = parseFloat(config.stokGradeA || 0);
    const STOK_GRADE_B = parseFloat(config.stokGradeB || 0);

    let itemIndex = 0;
    let currentKomoditas = config.initialKomoditas || 'SINGKONG';
    let currentTabNumber = 1;
    let isSubmitting = false;

    // Filter Supplier & PO state
    let currentSupplierCategory = 'AUTO';
    let currentSupplierSearch = '';
    let currentPoCategory = 'AUTO';
    let currentPoSearch = '';

    // 2. Kamus Spesifikasi & Konfigurasi 7 Komoditas HACCP
    const KOMODITAS_CONFIG = {
        'SINGKONG': {
            docNo: 'MFI/HACCP-04/FRM-03/048/VIII/2021',
            title: 'Sampling Mutu Singkong',
            desc: 'Pemeriksaan Fisik Timbangan & Uji Kematangan Fryer',
            labelNamaJenis: 'Nama Bahan / Jenis Singkong',
            hasPanenFields: true,
            sampleUnit: 'KG',
            showTab3: true,
        },
        'MINYAK': {
            docNo: 'MFI/HACCP-04/FRM-03/029/VIII/2021',
            title: 'Sampling Mutu Minyak Goreng',
            desc: 'Pemeriksaan FFA di COA, Kebersihan Tangki & Suhu',
            labelNamaJenis: 'NAMA JENIS (Contoh: Minyak Sawit Curah)',
            hasPanenFields: false,
            sampleUnit: 'gr',
            showTab3: false,
        },
        'PLASTIK': {
            docNo: 'MFI/HACCP-04/FRM-03/030/VIII/2021',
            title: 'Sampling Mutu Plastik Kemasan',
            desc: 'Pemeriksaan Ketebalan, Cacat Kemasan & Bebas Sobek',
            labelNamaJenis: 'NAMA JENIS (Contoh: PP 08, OPP, Pouch)',
            hasPanenFields: false,
            sampleUnit: 'pcs',
            showTab3: false,
        },
        'KARTON': {
            docNo: 'MFI/HACCP-04/FRM-03/031/VIII/2021',
            title: 'Sampling Mutu Karton Box',
            desc: 'Pemeriksaan Dimensi (P x L x T), Cacat & Kekuatan',
            labelNamaJenis: 'NAMA JENIS KARTON (Contoh: Master Box Balado)',
            hasPanenFields: false,
            sampleUnit: 'pcs',
            showTab3: false,
        },
        'MSG': {
            docNo: 'MFI/HACCP-04/FRM-03/032/VIII/2021',
            title: 'Sampling Mutu MSG',
            desc: 'Uji Fisik Bahan Penolong (Kering, Gumpal) & Keutuhan Kemasan',
            labelNamaJenis: 'NAMA JENIS (Contoh: MSG Miku / Ajinomoto / Miwon)',
            hasPanenFields: false,
            sampleUnit: 'gr',
            showTab3: false,
        },
        'GARAM': {
            docNo: 'MFI/HACCP-04/FRM-03/033/VIII/2021',
            title: 'Sampling Mutu Garam',
            desc: 'Uji Fisik Garam (Kering, Bebas Kotoran) & Keutuhan Kemasan',
            labelNamaJenis: 'NAMA JENIS (Contoh: Garam Halus Beryodium)',
            hasPanenFields: false,
            sampleUnit: 'gr',
            showTab3: false,
        },
        'PERENYAH': {
            docNo: 'MFI/HACCP-04/FRM-03/063/IX/2023',
            title: 'Sampling Mutu Perenyah',
            desc: 'Uji Fisik Perenyah (Kering, Homogen) & Label Halal / Kadaluarsa',
            labelNamaJenis: 'NAMA JENIS (Contoh: Perenyah Keripik Singkong)',
            hasPanenFields: false,
            sampleUnit: 'gr',
            showTab3: false,
        },
        'BUMBU': {
            docNo: 'MFI/HACCP-04/FRM-03/064/IX/2023',
            title: 'Sampling Mutu Bumbu Tabur',
            desc: 'Uji Fisik Bumbu (Kering, Homogen, Bau Standar) & CoA / Halal',
            labelNamaJenis: 'NAMA JENIS (Contoh: Bumbu Balado, Keju Manis)',
            hasPanenFields: false,
            sampleUnit: 'gr',
            showTab3: false,
        }
    };

    // 3. Fungsi Utama Pemilihan Komoditas (Pills & Form Switcher)
    window.selectKomoditas = function (type) {
        currentKomoditas = type;
        const katInput = document.getElementById('kategoriBarangInput');
        if (katInput) katInput.value = type;

        // Update styling tombol pilihan komoditas
        ['SINGKONG', 'MINYAK', 'PLASTIK', 'KARTON', 'MSG', 'GARAM', 'PERENYAH', 'BUMBU'].forEach(k => {
            const btn = document.getElementById(`btnKomoditas_${k}`);
            if (btn) {
                if (k === type) {
                    btn.style.background = '#0f172a';
                    btn.style.borderColor = '#0f172a';
                    btn.style.color = '#ffffff';
                } else {
                    btn.style.background = '#ffffff';
                    btn.style.borderColor = '#cbd5e1';
                    btn.style.color = '#334155';
                }
            }
        });

        const cfg = KOMODITAS_CONFIG[type] || KOMODITAS_CONFIG['SINGKONG'];
        const badgeDoc = document.getElementById('badgeDocNo');
        const titleHaccp = document.getElementById('titleFormHaccp');
        const descHaccp = document.getElementById('descFormHaccp');
        const labelNamaJenis = document.getElementById('labelNamaJenis');
        const labelPabrik = document.getElementById('labelJumlahPabrik');
        const hintPabrik = document.getElementById('hintJumlahPabrik');
        const btnNextTab2 = document.getElementById('btnNextToTab2');

        if (badgeDoc) {
            badgeDoc.style.display = (type === 'SINGKONG' && !cfg.docNo) ? 'none' : 'inline-block';
            badgeDoc.innerText = 'No. Dok: ' + cfg.docNo;
        }
        if (titleHaccp) titleHaccp.innerText = cfg.title;
        if (descHaccp) descHaccp.innerText = cfg.desc;
        if (labelNamaJenis) {
            labelNamaJenis.innerText = (type === 'MINYAK') ? 'NAMA JENIS (Varian / Fraksi Minyak) :' : cfg.labelNamaJenis;
        }
        if (labelPabrik) {
            labelPabrik.innerText = (type === 'MINYAK') ? 'Jumlah di Pabrik (Netto Masuk Pabrik)' : 'Jumlah di Pabrik (Muatan Uji Ini)';
        }
        if (hintPabrik) {
            if (type === 'MINYAK') {
                hintPabrik.innerHTML = 'Timbangan muatan tangki / jerigen minyak yang masuk pabrik (KG).';
            } else if (type === 'SINGKONG') {
                const curTahap = document.getElementById('tahapUjiInput')?.value || 'PENGUJIAN_1';
                hintPabrik.innerHTML = (curTahap === 'PENGUJIAN_2')
                    ? 'Pengujian 2: Sisa muatan setengah bak yang dibongkar tuntas (contoh: <strong>4.000 KG</strong>).'
                    : 'Pengujian 1: Muatan setengah bak pertama yang turun (contoh: <strong>3.000 KG</strong>).';
            } else {
                hintPabrik.innerHTML = 'Kuantitas fisik riil yang diterima di pabrik.';
            }
        }
        if (btnNextTab2) {
            btnNextTab2.innerText = (type === 'MINYAK') ? 'Lanjut ke Mutu Minyak & FFA \u2192' : 'Lanjut ke Pemeriksaan Parameter \u2192';
        }

        // Auto filter PO & Supplier saat komoditas dipilih
        if (type === 'MINYAK') {
            window.setPoCategoryFilter('MINYAK');
            window.setSupplierCategoryFilter('VENDOR');
        } else if (type === 'SINGKONG') {
            window.setPoCategoryFilter('SINGKONG');
            window.setSupplierCategoryFilter('RAW');
        } else {
            window.setPoCategoryFilter('AUTO');
            window.setSupplierCategoryFilter('AUTO');
        }

        // Toggle Tahap Pengujian 1 & 2 (HANYA UNTUK SINGKONG)
        const groupTahap = document.getElementById('groupTahapPengujian');
        if (groupTahap) {
            if (type === 'SINGKONG') {
                groupTahap.style.display = 'block';
            } else {
                groupTahap.style.display = 'none';
                const inputTahap = document.getElementById('tahapUjiInput');
                if (inputTahap) inputTahap.value = 'PENGUJIAN_1';
            }
        }

        // TOGGLE FIELD PANEN KHUSUS SINGKONG (LOKASI, UMUR, TGL PANEN)
        const harvestContainer = document.getElementById('singkongHarvestContainer');
        if (harvestContainer) {
            harvestContainer.style.display = cfg.hasPanenFields ? 'block' : 'none';
        }
        const grpLokasi = document.getElementById('groupLokasiPanen');
        const grpUmur = document.getElementById('groupUmurSingkong');
        const grpTgl = document.getElementById('groupTglPanen');
        const displayPanen = cfg.hasPanenFields ? 'block' : 'none';
        if (grpLokasi) grpLokasi.style.display = displayPanen;
        if (grpUmur) grpUmur.style.display = displayPanen;
        if (grpTgl) grpTgl.style.display = displayPanen;

        // Toggle pertanyaan audit halal tambahan & Produsen Pabrik
        const halalCertGroup = document.getElementById('auditHalalNonSingkong');
        if (halalCertGroup) {
            halalCertGroup.style.display = (type === 'SINGKONG') ? 'none' : 'flex';
        }

        const wrapProdusenNegara = document.getElementById('wrapProdusenNegara');
        if (wrapProdusenNegara) {
            wrapProdusenNegara.style.display = (type === 'SINGKONG') ? 'none' : 'grid';
        }

        // Toggle sample input unit (KG vs gr vs pcs)
        const grpSampleKg = document.getElementById('groupSampleKg');
        const grpSampleGr = document.getElementById('groupSampleGr');
        const grpSamplePcs = document.getElementById('groupSamplePcs');
        if (grpSampleKg) grpSampleKg.style.setProperty('display', (cfg.sampleUnit === 'KG') ? 'flex' : 'none', 'important');
        if (grpSampleGr) grpSampleGr.style.setProperty('display', (cfg.sampleUnit === 'gr') ? 'flex' : 'none', 'important');
        if (grpSamplePcs) grpSamplePcs.style.setProperty('display', (cfg.sampleUnit === 'pcs') ? 'flex' : 'none', 'important');

        // Toggle Tab 3 (Fryer) & Navigation
        const tabBtn3 = document.getElementById('tabBtn3');
        const qcTabNav = document.getElementById('qcTabNav');
        const btnNextFryer = document.getElementById('btnNextFryer');
        const btnAddItemRow = document.getElementById('btnAddItemRow');
        const btnSimpanCepat = document.getElementById('btnSimpanCepat');
        const btnTopNextFryer = document.getElementById('btnTopNextFryer');
        const btnTopSimpanCepat = document.getElementById('btnTopSimpanCepat');
        const sec2Title = document.getElementById('section2Title');
        const sec2Sub = document.getElementById('section2Sub');
        const tabBtn2 = document.getElementById('tabBtn2');

        if (cfg.showTab3) {
            if (tabBtn3) tabBtn3.style.display = 'block';
            if (qcTabNav) qcTabNav.style.gridTemplateColumns = 'repeat(3, 1fr)';
            if (btnNextFryer) {
                btnNextFryer.style.display = 'inline-block';
                btnNextFryer.innerText = 'Lanjut ke Uji Rasa Fryer & Keputusan \u2192';
            }
            if (btnTopNextFryer) btnTopNextFryer.style.display = 'inline-block';
            if (btnAddItemRow) btnAddItemRow.style.display = 'inline-block';
            if (btnSimpanCepat) btnSimpanCepat.style.display = 'none';
            if (btnTopSimpanCepat) btnTopSimpanCepat.style.display = 'none';
            if (sec2Title) sec2Title.innerText = 'Tahap 2: Pengujian I \u2022 Sampling Fisik & Diameter';
            if (sec2Sub) sec2Sub.innerText = 'Standar diameter, kebersihan tanah & kondisi visual singkong';
            if (tabBtn2) tabBtn2.innerText = '2. Fisik & Diameter';
        } else {
            if (tabBtn3) tabBtn3.style.display = 'none';
            if (qcTabNav) qcTabNav.style.gridTemplateColumns = 'repeat(2, 1fr)';
            if (btnNextFryer) btnNextFryer.style.display = 'none';
            if (btnTopNextFryer) btnTopNextFryer.style.display = 'none';
            if (btnAddItemRow) btnAddItemRow.style.display = 'none';
            if (btnSimpanCepat) {
                btnSimpanCepat.style.display = 'inline-block';
                btnSimpanCepat.innerText = 'Simpan & Teruskan ke Gudang';
            }
            if (btnTopSimpanCepat) btnTopSimpanCepat.style.display = 'inline-block';
            if (sec2Title) {
                sec2Title.innerText = (type === 'MINYAK') 
                    ? 'Tahap 2: Sampling Mutu Minyak Goreng & FFA' 
                    : 'Tahap 2: Pemeriksaan Mutu & Parameter Kedatangan';
            }
            if (sec2Sub) {
                sec2Sub.innerText = (type === 'MINYAK')
                    ? 'Formulir Cheklist HACCP PT Mirasa Food Industry (FFA, Wadah & Netto)'
                    : 'Formulir Cheklist HACCP PT Mirasa Food Industry';
            }
            if (tabBtn2) {
                tabBtn2.innerText = (type === 'MINYAK') ? '2. Mutu Minyak & FFA' : '2. Mutu & Parameter';
            }
        }

        // Toggle Stock Widgets (Singkong vs Minyak)
        const singkongStockWidget = document.getElementById('singkongStockWidget');
        const minyakStockWidget = document.getElementById('minyakStockWidget');
        if (singkongStockWidget) singkongStockWidget.style.display = (type === 'SINGKONG') ? 'block' : 'none';
        if (minyakStockWidget) minyakStockWidget.style.display = (type === 'MINYAK') ? 'block' : 'none';

        const isBP = ['MSG', 'GARAM', 'PERENYAH', 'BUMBU'].includes(type);

        // Toggle containers inputan komoditas di Tahap 2
        const cSingkong = document.getElementById('singkongContainer');
        const cMinyak = document.getElementById('minyakContainer');
        const cPlastik = document.getElementById('plastikContainer');
        const cKarton = document.getElementById('kartonContainer');
        const cBP = document.getElementById('bahanPenolongContainer');
        const fContainer = document.getElementById('fryerParamsContainer');

        if (cSingkong) {
            cSingkong.style.display = (type === 'SINGKONG') ? 'flex' : 'none';
            cSingkong.querySelectorAll('input, select, textarea').forEach(el => {
                el.disabled = (type !== 'SINGKONG');
            });
            if (type === 'SINGKONG') {
                const itemCards = cSingkong.querySelectorAll('.qc-item-card');
                if (itemCards.length === 0 && typeof window.createItemCard === 'function') {
                    window.createItemCard();
                }
            }
        }
        if (fContainer) {
            fContainer.querySelectorAll('input, select, textarea').forEach(el => {
                el.disabled = (type !== 'SINGKONG');
            });
        }

        if (cMinyak) {
            cMinyak.style.display = (type === 'MINYAK') ? 'flex' : 'none';
            if (type === 'MINYAK' && typeof syncMinyakQuantity === 'function') {
                syncMinyakQuantity();
            }
        }
        if (cPlastik) cPlastik.style.display = (type === 'PLASTIK') ? 'flex' : 'none';
        if (cKarton) cKarton.style.display = (type === 'KARTON') ? 'flex' : 'none';
        if (cBP) cBP.style.display = isBP ? 'flex' : 'none';

        if (isBP) {
            const lblBp = document.getElementById('labelBahanPenolongItem');
            if (lblBp) lblBp.innerText = `Komoditas Bahan Penolong (${type}) *`;
            const selectEl = document.getElementById('bpBarangSelect');
            if (selectEl) {
                let firstMatchedIndex = -1;
                for (let i = 0; i < selectEl.options.length; i++) {
                    const opt = selectEl.options[i];
                    const comm = opt.getAttribute('data-commodity');
                    const optText = opt.text.toUpperCase();
                    const isMatch = (comm === type) || 
                                    (type === 'GARAM' && (comm === 'GARAM' || optText.includes('GARAM') || optText.includes('SALT'))) ||
                                    (type === 'MSG' && (comm === 'MSG' || optText.includes('MSG') || optText.includes('MONOSODIUM'))) ||
                                    (type === 'PERENYAH' && (comm === 'PERENYAH' || optText.includes('PERENYAH') || optText.includes('STPP'))) ||
                                    (type === 'BUMBU' && (comm === 'BUMBU' || optText.includes('BUMBU') || optText.includes('BALADO') || optText.includes('SEASONING')));

                    if (isMatch) {
                        opt.style.display = '';
                        opt.disabled = false;
                        opt.hidden = false;
                        if (firstMatchedIndex === -1) firstMatchedIndex = i;
                    } else {
                        opt.style.display = 'none';
                        opt.disabled = true;
                        opt.hidden = true;
                    }
                }
                if (firstMatchedIndex !== -1) {
                    selectEl.selectedIndex = firstMatchedIndex;
                }
            }
        }

        syncQuantityFields();
        filterSupplierDropdown();
        filterPoDropdown();
        syncNamaRmOnKomoditasSwitch(type);

        if (typeof updateFloatingDock === 'function') {
            updateFloatingDock(currentTabNumber);
        }
    };

    // 4. Sinkronisasi Nama Bahan Baku / Spesifikasi
    window.syncNamaRmFromSelect = function (selectEl) {
        if (!selectEl) return;
        const opt = selectEl.selectedOptions[0];
        if (!opt) return;
        const nama = opt.getAttribute('data-nama') || opt.text.split(' - ')[1]?.split(' (')[0] || opt.text;
        const namaJenisEl = document.getElementById('namaJenisInput');
        if (namaJenisEl && nama) {
            namaJenisEl.value = nama.trim();
        }
    };

    window.syncNamaRmOnKomoditasSwitch = function (type) {
        const isBP = ['MSG', 'GARAM', 'PERENYAH', 'BUMBU'].includes(type);
        const namaJenisEl = document.getElementById('namaJenisInput');
        if (!namaJenisEl) return;

        if (type === 'SINGKONG') {
            const firstSel = document.querySelector('.item-barang-select');
            if (firstSel && firstSel.value) {
                const mat = RAW_MATERIALS.find(b => b.barang_id == firstSel.value);
                if (mat) namaJenisEl.value = mat.barang_nm;
            } else {
                const defaultMat = RAW_MATERIALS.find(b => b.kategori === 'SINGKONG');
                if (defaultMat) namaJenisEl.value = defaultMat.barang_nm;
            }
        } else if (type === 'MINYAK') {
            window.syncNamaRmFromSelect(document.getElementById('minyakBarangSelect'));
        } else if (type === 'PLASTIK') {
            window.syncNamaRmFromSelect(document.getElementById('plastikBarangSelect'));
        } else if (type === 'KARTON') {
            window.syncNamaRmFromSelect(document.getElementById('kartonBarangSelect'));
        } else if (isBP) {
            window.syncNamaRmFromSelect(document.getElementById('bpBarangSelect'));
        }
    };

    // 5. Filter & Pencarian Cepat Supplier / Produsen
    window.setSupplierCategoryFilter = function (cat) {
        currentSupplierCategory = cat;
        ['AUTO', 'RAW', 'VENDOR', 'ALL'].forEach(c => {
            const chip = document.getElementById(`chipSupplier_${c}`);
            if (chip) {
                if (c === cat) {
                    chip.classList.add('active-chip');
                } else {
                    chip.classList.remove('active-chip');
                }
            }
        });
        filterSupplierDropdown();
    };

    window.onSearchSupplier = function (query) {
        currentSupplierSearch = (query || '').toLowerCase().trim();
        const clearBtn = document.getElementById('btnClearSupplierSearch');
        if (clearBtn) {
            clearBtn.style.display = currentSupplierSearch ? 'block' : 'none';
        }
        filterSupplierDropdown();
    };

    window.clearSupplierSearch = function () {
        const input = document.getElementById('supplierSearchInput');
        if (input) input.value = '';
        window.onSearchSupplier('');
    };

    window.onSupplierSelected = function (select) {
        if (!select) return;
        const opt = select.options[select.selectedIndex];
        if (opt && opt.value) {
            const supNm = opt.getAttribute('data-supplier-nm') || opt.text.split('(')[0].trim();
            const produsenInput = document.getElementById('namaProdusenInput');
            if (produsenInput) {
                produsenInput.value = supNm;
            }
        }
    };

    function filterSupplierDropdown() {
        const select = document.getElementById('supplierSelect');
        if (!select) return;

        const badge = document.getElementById('supplierFilterBadge');
        let visibleCount = 0;
        let firstVisibleIndex = -1;
        const currentVal = select.value;
        let isCurrentValVisible = false;

        let targetJenis = null;
        let filterLabel = '';

        if (currentSupplierCategory === 'AUTO') {
            if (currentKomoditas === 'SINGKONG') {
                targetJenis = 'RAW';
                filterLabel = 'Filter: Petani Singkong';
            } else if (currentKomoditas === 'MINYAK') {
                targetJenis = 'BP';
                filterLabel = 'Filter: Vendor Minyak';
            } else if (currentKomoditas === 'PLASTIK') {
                targetJenis = 'KEMASAN';
                filterLabel = 'Filter: Vendor Plastik';
            } else if (currentKomoditas === 'KARTON') {
                targetJenis = 'KEMASAN';
                filterLabel = 'Filter: Vendor Karton';
            } else if (['MSG', 'GARAM', 'PERENYAH', 'BUMBU'].includes(currentKomoditas)) {
                targetJenis = 'BUMBU_BP';
                filterLabel = `Filter: Bumbu & ${currentKomoditas}`;
            }
        } else if (currentSupplierCategory === 'RAW') {
            targetJenis = 'RAW';
            filterLabel = 'Filter: Petani Singkong';
        } else if (currentSupplierCategory === 'VENDOR') {
            targetJenis = 'VENDOR';
            filterLabel = 'Filter: Vendor Industri';
        } else {
            targetJenis = 'ALL';
            filterLabel = 'Filter: Semua Supplier';
        }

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
            if (targetJenis === 'ALL') {
                matchCat = true;
            } else if (targetJenis === 'RAW') {
                matchCat = isPetani || jenisCd === 'RAW' || supCd.startsWith('skg-');
            } else if (targetJenis === 'VENDOR') {
                matchCat = !isPetani && !supCd.startsWith('skg-');
            } else if (targetJenis === 'BP') {
                matchCat = jenisCd === 'BP' || (!isPetani && (supNm.includes('smart') || supNm.includes('barco') || supNm.includes('karacoco') || supNm.includes('minyak')));
            } else if (targetJenis === 'KEMASAN') {
                matchCat = jenisCd === 'KEMASAN' || (!isPetani && (supNm.includes('plast') || supNm.includes('karton') || supNm.includes('purinusa') || supNm.includes('sriwahana') || supNm.includes('print') || supNm.includes('tunas')));
            } else if (targetJenis === 'BUMBU_BP') {
                matchCat = jenisCd === 'BUMBU' || jenisCd === 'BP' || (!isPetani && !supCd.startsWith('skg-'));
            } else {
                matchCat = true;
            }

            let matchSearch = true;
            if (q) {
                matchSearch = supNm.includes(q) || supCd.includes(q);
            }

            const isMatch = matchCat && matchSearch;
            if (isMatch) {
                opt.style.display = '';
                opt.disabled = false;
                opt.hidden = false;
                visibleCount++;
                if (firstVisibleIndex === -1) firstVisibleIndex = i;
                if (opt.value === currentVal) isCurrentValVisible = true;
            } else {
                opt.style.display = 'none';
                opt.disabled = true;
                opt.hidden = true;
            }
        }

        if (badge) {
            badge.innerText = `${filterLabel} (${visibleCount})`;
        }

        if (!isCurrentValVisible && currentVal) {
            const selectedPoId = document.getElementById('poSelect')?.value;
            if (!selectedPoId) {
                select.value = '';
                const produsenInput = document.getElementById('namaProdusenInput');
                if (produsenInput) produsenInput.value = '';
            }
        } else if (isCurrentValVisible) {
            window.onSupplierSelected(select);
        }
    }

    // 6. Filter & Pencarian Cepat Purchase Order (PO)
    window.setPoCategoryFilter = function (cat) {
        currentPoCategory = cat;
        ['AUTO', 'SINGKONG', 'MINYAK', 'KEMASAN', 'BP', 'ALL'].forEach(k => {
            const btn = document.getElementById(`chipPo_${k}`);
            if (btn) {
                if (k === cat) {
                    btn.classList.add('active-chip');
                } else {
                    btn.classList.remove('active-chip');
                }
            }
        });
        filterPoDropdown();
    };

    window.onSearchPo = function (query) {
        currentPoSearch = (query || '').toLowerCase().trim();
        const clearBtn = document.getElementById('btnClearPoSearch');
        if (clearBtn) {
            clearBtn.style.display = currentPoSearch ? 'block' : 'none';
        }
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

        const badge = document.getElementById('poFilterBadge');
        let visibleCount = 0;
        const currentVal = select.value;
        let isCurrentValVisible = false;

        let targetKomoditas = [];
        let filterLabel = '';

        if (currentPoCategory === 'AUTO') {
            if (currentKomoditas === 'SINGKONG') {
                targetKomoditas = ['SINGKONG'];
                filterLabel = 'Filter: Singkong & Bahan Baku';
            } else if (currentKomoditas === 'MINYAK') {
                targetKomoditas = ['MINYAK'];
                filterLabel = 'Filter: Minyak Goreng';
            } else if (currentKomoditas === 'PLASTIK') {
                targetKomoditas = ['PLASTIK'];
                filterLabel = 'Filter: Plastik Kemasan';
            } else if (currentKomoditas === 'KARTON') {
                targetKomoditas = ['KARTON'];
                filterLabel = 'Filter: Karton Box';
            } else if (['MSG', 'GARAM', 'PERENYAH', 'BUMBU'].includes(currentKomoditas)) {
                targetKomoditas = [currentKomoditas];
                filterLabel = `Filter: Bahan Penolong (${currentKomoditas})`;
            }
        } else if (currentPoCategory === 'SINGKONG') {
            targetKomoditas = ['SINGKONG'];
            filterLabel = 'Filter: Singkong & Bahan Baku';
        } else if (currentPoCategory === 'MINYAK') {
            targetKomoditas = ['MINYAK'];
            filterLabel = 'Filter: Minyak Goreng';
        } else if (currentPoCategory === 'KEMASAN') {
            targetKomoditas = ['PLASTIK', 'KARTON'];
            filterLabel = 'Filter: Kemasan (Plastik/Dus)';
        } else if (currentPoCategory === 'BP') {
            targetKomoditas = ['MSG', 'GARAM', 'PERENYAH', 'BUMBU'];
            filterLabel = 'Filter: Bahan Penolong & Bumbu';
        } else {
            targetKomoditas = null; // ALL
            filterLabel = 'Filter: Semua PO';
        }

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

            let matchCat = false;
            if (!targetKomoditas) {
                matchCat = true;
            } else {
                matchCat = targetKomoditas.some(tk => komoditasList.includes(tk));
            }

            let matchSearch = true;
            if (q) matchSearch = searchText.includes(q);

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

        const defaultOpt = select.options[0];
        if (defaultOpt) {
            if (targetKomoditas && targetKomoditas.includes('SINGKONG')) {
                defaultOpt.text = `-- Tanpa PO / Kiriman Langsung Singkong (${visibleCount} PO Tersedia) --`;
            } else if (visibleCount > 0) {
                defaultOpt.text = `-- Tanpa PO / Kiriman Langsung (${visibleCount} PO Tersedia) --`;
            } else {
                defaultOpt.text = `-- Tanpa PO / Kiriman Langsung (0 PO untuk Komoditas Ini) --`;
            }
        }

        if (badge) {
            badge.innerText = `${filterLabel} (${visibleCount} PO)`;
        }

        if (currentVal && !isCurrentValVisible) {
            select.value = '';
        }
    }

    // 7. Sinkronisasi Kuantitas Muatan
    window.syncQuantityFields = function (source) {
        const inputSJ = document.getElementById('inputJumlahSJ');
        const inputPabrik = document.getElementById('inputJumlahPabrik');

        if (source === 'sj' && inputSJ && inputPabrik) {
            if (!inputPabrik.value || parseFloat(inputPabrik.value) === 0 || inputPabrik.dataset.autoFilled === 'true') {
                inputPabrik.value = inputSJ.value;
                inputPabrik.dataset.autoFilled = 'true';
            }
        } else if (source === 'pabrik' && inputPabrik) {
            inputPabrik.dataset.autoFilled = 'false';
        }

        const sj = parseFloat(inputSJ ? inputSJ.value : 0) || 0;
        const pabrik = parseFloat(inputPabrik ? inputPabrik.value : 0) || sj;

        if (currentKomoditas === 'SINGKONG') {
            let gross0 = document.getElementById('gross_0');
            const sContainer = document.getElementById('singkongContainer');
            if (!gross0 && sContainer && typeof window.createItemCard === 'function') {
                window.createItemCard({ gross: pabrik });
                gross0 = document.getElementById('gross_0');
            }
            if (gross0 && inputPabrik && inputPabrik.value !== '') {
                gross0.value = pabrik > 0 ? pabrik : '';
                window.calculateCard(0);
            }
            if (typeof window.calculateRendemen === 'function') {
                window.calculateRendemen(0);
            }
        } else if (currentKomoditas === 'MINYAK') {
            const el = document.getElementById('minyakQtyGross');
            if (el && (!el.value || el.value == 0)) {
                el.value = pabrik > 0 ? pabrik : '';
            }
            if (typeof syncMinyakQuantity === 'function') syncMinyakQuantity();
        } else if (currentKomoditas === 'PLASTIK') {
            const el = document.getElementById('plastikQtyGross');
            if (el && (!el.value || el.value == 0)) el.value = pabrik > 0 ? Math.round(pabrik) : '';
        } else if (currentKomoditas === 'KARTON') {
            const el = document.getElementById('kartonQtyGross');
            if (el && (!el.value || el.value == 0)) el.value = pabrik > 0 ? Math.round(pabrik) : '';
        } else if (['MSG', 'GARAM', 'PERENYAH', 'BUMBU'].includes(currentKomoditas)) {
            const el = document.getElementById('bpQtyGross');
            if (el && (!el.value || el.value == 0)) el.value = pabrik > 0 ? pabrik : '';
        }
    };

    // 8. Logika Tahap Pengujian QC (Pengujian 1 vs Pengujian 2)
    window.selectTahapUji = function (tahap) {
        const tahapInput = document.getElementById('tahapUjiInput');
        if (tahapInput) tahapInput.value = tahap;

        const btn1 = document.getElementById('btnTahap_1');
        const btn2 = document.getElementById('btnTahap_2');
        const badge = document.getElementById('labelTahapBadge');
        const desc = document.getElementById('descTahapUji');
        const wrapPending = document.getElementById('wrapPendingP1');
        const titleHaccp = document.getElementById('titleFormHaccp');
        const descHaccp = document.getElementById('descFormHaccp');
        const sec2Title = document.getElementById('section2Title');
        const sec2Sub = document.getElementById('section2Sub');
        const btnSubmit = document.getElementById('btnSubmitPengujian1');
        const dockNext = document.getElementById('dockNextText');
        const hintPabrik = document.getElementById('hintJumlahPabrik');

        const labelSJ = document.getElementById('labelJumlahSJ');
        const hintSJ = document.getElementById('hintJumlahSJ');
        const labelPabrik = document.getElementById('labelJumlahPabrik');
        const hintSample = document.getElementById('hintSampleKg');
        const badgeTab1 = document.getElementById('badgeTab1Step');

        if (tahap === 'PENGUJIAN_2') {
            if (badgeTab1) {
                badgeTab1.innerText = 'PENGUJIAN 2 • LANJUTAN';
                badgeTab1.style.background = '#f1f5f9';
                badgeTab1.style.color = '#0f172a';
            }
            if (labelSJ) labelSJ.innerHTML = 'Jumlah di Surat Jalan (KG) <span style="font-size:0.75rem; color:#64748b; font-weight:normal;">(Auto Uji 1)</span>';
            if (hintSJ) hintSJ.innerHTML = 'Total muatan Surat Jalan truk terisi dari Pengujian 1.';
            if (labelPabrik) labelPabrik.innerHTML = 'Muatan Uji 2 / Sisa Bak (KG) <span style="color:#ef4444;">*</span>';
            if (hintPabrik) {
                hintPabrik.innerHTML = 'Pengujian 2: Sisa muatan setengah bak yang dibongkar tuntas (contoh: <strong>3.500 KG</strong>).';
            }
            if (hintSample) hintSample.innerHTML = 'Cuplikan sampel ~7.0 kg dari lapisan dalam/bawah bak yang tersisa.';
            if (btn1) {
                btn1.classList.remove('active', 'blue');
                btn1.style.background = '#ffffff';
                btn1.style.borderColor = '#cbd5e1';
                btn1.style.color = '#334155';
            }
            if (btn2) {
                btn2.classList.add('active', 'purple');
                btn2.style.background = '#0f172a';
                btn2.style.borderColor = '#0f172a';
                btn2.style.color = '#ffffff';
            }
            if (badge) {
                badge.innerText = 'Pengujian 2 (Lanjutan)';
                badge.className = 'qc-tahap-status-badge tahap-2';
            }
            if (desc) {
                desc.innerHTML = '<strong>Pengujian 2:</strong> Pengujian lanjutan saat pembongkaran sisa setengah bak kedua. Sampel cuplikan ~7 kg dari lapisan bawah/dalam bak untuk verifikasi sebelum bongkar tuntas.';
                desc.style.borderLeftColor = '#0f172a';
            }
            if (wrapPending) wrapPending.style.display = 'block';
            if (currentKomoditas === 'SINGKONG') {
                if (titleHaccp) titleHaccp.innerText = 'Sampling Mutu Singkong - Pengujian 2';
                if (descHaccp) descHaccp.innerText = 'Pemeriksaan fisik & uji fryer lanjutan setelah pembongkaran setengah bak';
                if (sec2Title) sec2Title.innerText = 'Tahap 2: Pengujian 2 • Sampling Fisik Lapisan Dalam Bak';
                if (sec2Sub) sec2Sub.innerText = 'Verifikasi kondisi visual, diameter, dan tanah dari setengah bak yang tersisa';
                if (btnSubmit) {
                    btnSubmit.innerHTML = 'Simpan Pengujian 2 (Lolos &amp; Bongkar Tuntas ke Gudang)';
                }
                if (dockNext && currentTabNumber === 3) {
                    dockNext.innerText = 'Simpan Pengujian 2 (Tuntas)';
                }
            }
        } else {
            if (badgeTab1) {
                badgeTab1.innerText = 'PENGUJIAN 1 • AWAL';
                badgeTab1.style.background = '#f1f5f9';
                badgeTab1.style.color = '#0f172a';
            }
            if (labelSJ) labelSJ.innerHTML = 'Jumlah di Surat Jalan (KG) <span style="color:#ef4444;">*</span>';
            if (hintSJ) hintSJ.innerHTML = 'Total muatan seluruh armada pada Surat Jalan (contoh: <strong>7.000 KG</strong>).';
            if (labelPabrik) labelPabrik.innerHTML = 'Muatan Uji 1 / Setengah Bak 1 (KG) <span style="color:#ef4444;">*</span>';
            if (hintPabrik) {
                hintPabrik.innerHTML = 'Pengujian 1: Muatan setengah bak pertama yang turun ditimbang (contoh: <strong>3.500 KG</strong>). Sisa muatan akan diuji pada Pengujian 2.';
            }
            if (hintSample) hintSample.innerHTML = 'Format standar <strong>7.0 KG</strong> (sampel gabungan cuplikan bak depan, tengah, belakang).';
            if (btn1) {
                btn1.classList.add('active', 'blue');
                btn1.style.background = '#0f172a';
                btn1.style.borderColor = '#0f172a';
                btn1.style.color = '#ffffff';
            }
            if (btn2) {
                btn2.classList.remove('active', 'purple');
                btn2.style.background = '#ffffff';
                btn2.style.borderColor = '#cbd5e1';
                btn2.style.color = '#334155';
            }
            if (badge) {
                badge.innerText = 'Pengujian 1 (Awal)';
                badge.className = 'qc-tahap-status-badge tahap-1';
            }
            if (desc) {
                desc.innerHTML = '<strong>Pengujian 1:</strong> Pengujian awal saat truk singkong tiba di pos penerimaan. Sampel cuplikan ~7 kg dari lapisan awal/atas bak sebelum mulai pembongkaran.';
                desc.style.borderLeftColor = '#0f172a';
            }
            if (wrapPending) wrapPending.style.display = 'none';
            if (currentKomoditas === 'SINGKONG') {
                if (titleHaccp) titleHaccp.innerText = 'Sampling Mutu Singkong';
                if (descHaccp) descHaccp.innerText = 'Pencatatan sampling mutu kedatangan bahan baku di lapangan';
                if (sec2Title) sec2Title.innerText = 'Tahap 2: Pengujian 1 • Sampling Fisik & Diameter';
                if (sec2Sub) sec2Sub.innerText = 'Standar diameter, kebersihan tanah & kondisi visual singkong';
                if (btnSubmit) {
                    btnSubmit.innerHTML = 'Simpan Pengujian 1 (Selesai Inspeksi &amp; Siap Bongkar Setengah Bak)';
                }
                if (dockNext && currentTabNumber === 3) {
                    dockNext.innerText = 'Simpan Pengujian 1 (Selesai)';
                }
            }
        }

        try {
            sessionStorage.setItem('qc_singkong_tahap', tahap);
            const url = new URL(window.location.href);
            url.searchParams.set('tahap', (tahap === 'PENGUJIAN_2') ? '2' : '1');
            window.history.replaceState({}, '', url.toString());
        } catch (e) {}

        window.currentTahapUji = (tahap === 'PENGUJIAN_2' || tahap === 2) ? 2 : 1;
        if (typeof window.calculateAll === 'function') {
            window.calculateAll();
        }
    };

    window.setTahapUji = function (tahap) {
        window.selectTahapUji(tahap);
    };

    window.onSelectPendingArrival = function (selectEl) {
        if (!selectEl) return;
        const opt = selectEl.selectedOptions[0];
        if (!opt || !opt.value) {
            window.clearSelectedPendingArrival();
            return;
        }

        const dataStr = opt.getAttribute('data-json');
        if (!dataStr) return;

        let d = {};
        try {
            d = JSON.parse(dataStr);
        } catch (e) {
            console.error('Invalid json data', e);
            return;
        }

        const parentQcId = document.getElementById('parentQcIdInput');
        const batchNo = document.getElementById('batchNoInput');
        if (parentQcId) parentQcId.value = d.qc_id || '';
        if (batchNo) batchNo.value = d.batch_no || '';

        // Auto-fill Supplier
        if (d.supplier_id) {
            const sSelect = document.getElementById('supplierSelect');
            if (sSelect) {
                window.setSupplierCategoryFilter('RAW');
                sSelect.value = d.supplier_id;
                window.onSupplierSelected(sSelect);
            }
        }

        // Auto-fill Gudang
        if (d.gudang_id) {
            const gSelect = document.getElementById('gudangSelect');
            if (gSelect) gSelect.value = d.gudang_id;
        }

        // Auto-fill PO (or Non-PO)
        const pSelect = document.getElementById('poSelect');
        if (pSelect) {
            pSelect.value = d.po_id || '';
            if (typeof window.onPoSelected === 'function') window.onPoSelected(pSelect);
        }

        // Auto-fill Plat & Sopir
        const platInput = document.querySelector('input[name="plat_nomor_truk"]');
        if (platInput && d.plat) platInput.value = d.plat;

        const sopirInput = document.querySelector('input[name="sopir_nama"]');
        if (sopirInput && d.sopir) sopirInput.value = d.sopir;

        // Auto-fill Dokumen
        const sjInput = document.querySelector('input[name="surat_jalan_supplier"]');
        if (sjInput && d.sj) sjInput.value = d.sj;

        const doInput = document.querySelector('input[name="nomor_do"]');
        if (doInput && d.do) doInput.value = d.do;

        // Auto-fill Panen
        const lokasiInput = document.querySelector('input[name="lokasi_panen"]');
        if (lokasiInput && d.lokasi_panen) lokasiInput.value = d.lokasi_panen;

        const umurInput = document.querySelector('input[name="umur_singkong_bln"]');
        if (umurInput && d.umur_singkong) umurInput.value = d.umur_singkong;

        const tglPanenInput = document.querySelector('input[name="tgl_panen"]');
        if (tglPanenInput && d.tgl_panen) tglPanenInput.value = d.tgl_panen;

        const totalSJ = parseFloat(d.sj_qty || 0);
        const p1Gross = parseFloat(d.gross || 0);
        const p1Reject = parseFloat(d.reject || 0);
        const p1RefraksiPct = parseFloat(d.refraksi || 0);
        const p1RefKg = p1Gross * (p1RefraksiPct / 100);
        window.currentP1Netto = typeof d.netto === 'number' && d.netto > 0 ? d.netto : Math.max(0, p1Gross - p1RefKg - p1Reject);
        
        let estimasiGrossUji2 = 0;
        let isFullUnloaded = false;

        if (totalSJ > 0 && p1Gross >= totalSJ) {
            // Muatan sudah turun 100% atau bahkan lebih di Pengujian 1
            isFullUnloaded = true;
            estimasiGrossUji2 = 0;
        } else if (totalSJ > 0 && p1Gross < totalSJ) {
            // Masih ada sisa setengah bak
            estimasiGrossUji2 = Math.max(0, totalSJ - p1Gross);
        } else {
            // totalSJ tidak diisi atau 0: fallback ke estimasi p1Gross atau default
            estimasiGrossUji2 = p1Gross > 0 ? p1Gross : 4000;
        }

        // Auto-fill Jumlah Surat Jalan (KG) dari Pengujian 1
        const inputSJ = document.getElementById('inputJumlahSJ');
        if (inputSJ) {
            const sjVal = totalSJ > 0 ? totalSJ : (p1Gross > 0 ? p1Gross : '');
            if (sjVal) {
                inputSJ.value = sjVal;
                inputSJ.dataset.autoFilled = 'true';
            }
        }

        const inputPabrik = document.getElementById('inputJumlahPabrik');
        if (inputPabrik) {
            inputPabrik.value = estimasiGrossUji2;
            inputPabrik.dataset.autoFilled = 'true';
        }

        // Auto-fill Singkong Item 0
        const sContainer = document.getElementById('singkongContainer');
        if (sContainer && sContainer.querySelectorAll('.qc-item-card').length === 0 && typeof window.createItemCard === 'function') {
            window.createItemCard({
                barang_id: d.barang_id,
                gross: estimasiGrossUji2,
                refraksi_persen: d.refraksi || 0,
                grade_cd: d.grade_cd || 'A'
            });
        }

        if (d.barang_id) {
            const bSel = document.getElementById('barang_select_0');
            if (bSel) {
                bSel.value = d.barang_id;
                window.onItemBarangChanged(0);
            }
        }

        const gross0 = document.getElementById('gross_0');
        if (gross0) {
            gross0.value = estimasiGrossUji2;
        }
        if (d.refraksi) {
            const ref0 = document.getElementById('refraksi_0');
            if (ref0) {
                ref0.value = d.refraksi;
            }
        }
        if (d.grade_cd && typeof window.selectItemGrade === 'function') {
            window.selectItemGrade(0, d.grade_cd);
        }
        window.calculateCard(0);

        // Tampilkan banner informatif hasil Pengujian 1 vs Pengujian 2
        const banner = document.getElementById('bannerSelectedP1');
        const descBanner = document.getElementById('labelSelectedP1Desc');
        if (banner) banner.style.display = 'flex';
        if (descBanner) {
            const p1GradeLabel = d.grade_cd === 'B' ? 'Grade B' : 'Grade A';
            if (isFullUnloaded) {
                descBanner.innerHTML = `<strong>#${d.qc_no}</strong> &bull; ${d.plat || 'Plat -'} &bull; Hasil Uji 1: <span style="background:#f1f5f9; color:#0f172a; padding:1px 6px; border-radius:4px; font-weight:800;">${p1GradeLabel} (${p1Gross.toLocaleString('id-ID')} KG)</span> &bull; Muatan Uji 2: <span style="background:#dcfce7; color:#15803d; padding:1px 6px; border-radius:4px; font-weight:800;">Muatan Sudah Turun Penuh (Sisa 0 KG)</span>`;
            } else {
                descBanner.innerHTML = `<strong>#${d.qc_no}</strong> &bull; ${d.plat || 'Plat -'} &bull; Hasil Uji 1: <span style="background:#f1f5f9; color:#0f172a; padding:1px 6px; border-radius:4px; font-weight:800;">${p1GradeLabel} (${p1Gross.toLocaleString('id-ID')} KG)</span> &bull; Muatan Uji 2: <span style="background:#f1f5f9; color:#334155; padding:1px 6px; border-radius:4px; font-weight:800;">Sisa Setengah Bak (${estimasiGrossUji2.toLocaleString('id-ID')} KG)</span>`;
            }
        }

        if (isFullUnloaded) {
            window.showQcToast('Muatan Sudah Turun Penuh', `Truk #${d.qc_no} sudah membongkar seluruh muatan (${p1Gross.toLocaleString('id-ID')} KG) pada Pengujian 1. Tidak perlu Pengujian 2 lagi, tiket ini sudah bisa langsung diterima Gudang!`, null, 1);
        } else {
            window.showQcToast('Data Pengujian 1 Terisi', `Data kedatangan #${d.qc_no} dimuat. Sisa muatan bak: ${estimasiGrossUji2.toLocaleString('id-ID')} KG.`, null, 1);
        }
    };

    window.clearSelectedPendingArrival = function () {
        const parentQcId = document.getElementById('parentQcIdInput');
        const batchNo = document.getElementById('batchNoInput');
        const selectP1 = document.getElementById('selectPendingP1');
        const banner = document.getElementById('bannerSelectedP1');

        if (parentQcId) parentQcId.value = '';
        if (batchNo) batchNo.value = '';
        if (selectP1) selectP1.value = '';
        if (banner) banner.style.display = 'none';

        window.currentP1Netto = 0;
        window.calculateAll();

        window.showQcToast('Pilihan Direset', 'Mode input kedatangan Pengujian 2 mandiri diaktifkan.', null, 1, true);
    };

    // 9. Floating Action Dock & Tab Navigasi
    window.updateFloatingDock = function (tabNumber) {
        currentTabNumber = tabNumber;
        const btnBack = document.getElementById('dockBtnBack');
        const btnNext = document.getElementById('dockBtnNext');
        const backText = document.getElementById('dockBackText');
        const nextText = document.getElementById('dockNextText');
        const nextIcon = document.getElementById('dockNextIcon');
        if (!btnBack || !btnNext) return;

        if (tabNumber === 1) {
            btnBack.style.display = 'none';
            btnNext.style.display = 'inline-flex';
            btnNext.className = 'btn-dock-next btn-primary-state';
            btnNext.style.background = '#0f172a';
            btnNext.style.borderColor = '#0f172a';
            btnNext.style.color = '#ffffff';
            if (nextText) {
                nextText.innerText = (currentKomoditas === 'MINYAK') ? 'Lanjut ke Tahap 2' : 'Lanjut ke 2. Parameter';
            }
            if (nextIcon) {
                nextIcon.style.display = 'inline-block';
                nextIcon.innerHTML = '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M14 5l7 7m0 0l-7 7m7-7H3"/>';
            }
            btnNext.onclick = function () {
                if (currentKomoditas === 'SINGKONG' && typeof window.validateSingkongTab === 'function') {
                    if (!window.validateSingkongTab(1)) return;
                }
                window.switchQcTab(2);
            };
        } else if (tabNumber === 2) {
            btnBack.style.display = 'inline-flex';
            if (backText) backText.innerText = 'Kembali';
            btnBack.onclick = function () { window.switchQcTab(1); };

            if (currentKomoditas === 'SINGKONG') {
                btnNext.style.display = 'inline-flex';
                btnNext.className = 'btn-dock-next btn-primary-state';
                btnNext.style.background = '#0f172a';
                btnNext.style.borderColor = '#0f172a';
                btnNext.style.color = '#ffffff';
                if (nextText) nextText.innerText = 'Lanjut ke 3. Uji Fryer';
                if (nextIcon) {
                    nextIcon.style.display = 'inline-block';
                    nextIcon.innerHTML = '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M14 5l7 7m0 0l-7 7m7-7H3"/>';
                }
                btnNext.onclick = function () {
                    if (typeof window.validateSingkongTab === 'function' && !window.validateSingkongTab(2)) return;
                    window.switchQcTab(3);
                };
            } else {
                btnNext.style.display = 'inline-flex';
                btnNext.className = 'btn-dock-next btn-finish-state';
                btnNext.style.background = '#0f172a';
                btnNext.style.borderColor = '#0f172a';
                btnNext.style.color = '#ffffff';
                if (nextText) {
                    nextText.innerText = (currentKomoditas === 'MINYAK') ? 'Simpan QC Minyak' : 'Simpan & Teruskan ke Gudang';
                }
                if (nextIcon) {
                    nextIcon.style.display = 'inline-block';
                    nextIcon.innerHTML = '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M8 7H5a2 2 0 00-2 2v10a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-3m-1 4l-3 3m0 0l-3-3m3 3V4"/>';
                }
                btnNext.onclick = function () { window.submitNonSingkong(); };
            }
        } else if (tabNumber === 3) {
            btnBack.style.display = 'inline-flex';
            if (backText) backText.innerText = 'Kembali';
            btnBack.onclick = function () { window.switchQcTab(2); };

            btnNext.style.display = 'inline-flex';
            btnNext.className = 'btn-dock-next btn-finish-state';
            btnNext.style.background = '#0f172a';
            btnNext.style.borderColor = '#0f172a';
            btnNext.style.color = '#ffffff';
            if (nextText) nextText.innerText = (window.qcConfig?.isEdit) ? 'Simpan Koreksi Hasil QC' : 'Simpan Pengujian (Selesai)';
            if (nextIcon) {
                nextIcon.style.display = 'inline-block';
                nextIcon.innerHTML = '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M8 7H5a2 2 0 00-2 2v10a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-3m-1 4l-3 3m0 0l-3-3m3 3V4"/>';
            }
            btnNext.onclick = function () {
                const subBtn = document.getElementById('btnSubmitPengujian1');
                if (subBtn) subBtn.click();
            };
        }
    };

    window.switchQcTab = function (tabNumber, shouldScroll = false) {
        const sec1 = document.getElementById('qcSection1');
        const sec2 = document.getElementById('qcSection2');
        const sec3 = document.getElementById('qcSection3');

        if (sec1) {
            sec1.style.setProperty('display', (tabNumber === 1) ? 'flex' : 'none', 'important');
            sec1.style.setProperty('flex-direction', 'column', 'important');
        }
        if (sec2) {
            sec2.style.setProperty('display', (tabNumber === 2) ? 'flex' : 'none', 'important');
            sec2.style.setProperty('flex-direction', 'column', 'important');
        }
        if (sec3) {
            sec3.style.setProperty('display', (tabNumber === 3) ? 'flex' : 'none', 'important');
            sec3.style.setProperty('flex-direction', 'column', 'important');
        }

        for (let i = 1; i <= 3; i++) {
            const btn = document.getElementById(`tabBtn${i}`);
            if (!btn) continue;
            if (i === tabNumber) {
                btn.style.background = '#0f172a';
                btn.style.borderColor = '#0f172a';
                btn.style.color = '#ffffff';
                btn.classList.add('active-tab-btn');
            } else {
                btn.style.background = '#ffffff';
                btn.style.borderColor = '#cbd5e1';
                btn.style.color = '#475569';
                btn.classList.remove('active-tab-btn');
            }
        }

        window.updateFloatingDock(tabNumber);

        if (typeof window.calculateAll === 'function') {
            window.calculateAll();
        }

        try {
            sessionStorage.setItem('qc_active_tab', tabNumber);
            const url = new URL(window.location.href);
            url.hash = 'tab' + tabNumber;
            window.history.replaceState({}, '', url.toString());
        } catch (e) {}

        if (shouldScroll) {
            window.scrollTo({ top: 0, behavior: 'smooth' });
        }
    };

    // 10. Toast Notifikasi Interaktif
    window.showQcToast = function (title, message, targetEl = null, tabNumber = null, isWarning = false) {
        let container = document.getElementById('qcToastContainer');
        if (!container) {
            container = document.createElement('div');
            container.id = 'qcToastContainer';
            container.className = 'qc-toast-container';
            document.body.appendChild(container);
        }

        container.innerHTML = '';

        const toast = document.createElement('div');
        toast.className = `qc-toast ${isWarning ? 'qc-toast-warning' : ''}`;
        const iconSvg = isWarning 
            ? '<svg width="20" height="20" fill="none" stroke="#d97706" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>'
            : '<svg width="20" height="20" fill="none" stroke="#dc2626" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>';
        toast.innerHTML = `
            <div style="display: flex; gap: 0.6rem; align-items: flex-start;">
                <div style="display: flex; align-items: center; justify-content: center; flex-shrink: 0; margin-top: 2px;">${iconSvg}</div>
                <div style="flex: 1;">
                    <div class="qc-toast-title">${title}</div>
                    <div class="qc-toast-body">${message}</div>
                </div>
                <button type="button" class="qc-toast-close" onclick="this.closest('.qc-toast').remove()" style="background: none; border: none; font-size: 1.1rem; color: #94a3b8; cursor: pointer; line-height: 1;">&times;</button>
            </div>
        `;
        container.appendChild(toast);

        if (tabNumber && typeof window.switchQcTab === 'function') {
            window.switchQcTab(tabNumber);
        }

        if (targetEl) {
            setTimeout(() => {
                targetEl.scrollIntoView({ behavior: 'smooth', block: 'center' });
                targetEl.classList.add('field-error-pulse');
                setTimeout(() => targetEl.classList.remove('field-error-pulse'), 2500);
                if (typeof targetEl.focus === 'function') targetEl.focus();
            }, tabNumber ? 200 : 0);
        }

        setTimeout(() => {
            if (toast.parentElement) {
                toast.style.opacity = '0';
                toast.style.transform = 'translateY(-10px)';
                setTimeout(() => toast.remove(), 250);
            }
        }, 4500);
    };

    // 11. Validasi Form
    window.validateSingkongTab = function (tabNumber) {
        if (tabNumber === 1) {
            const supplierSelect = document.getElementById('supplierSelect');
            if (!supplierSelect || !supplierSelect.value) {
                window.showQcToast('Supplier Belum Dipilih', 'Silakan pilih Mitra Rekanan / Produsen pemasok bahan baku.', supplierSelect, 1);
                return false;
            }

            const gudangSelect = document.getElementById('gudangSelect');
            if (!gudangSelect || !gudangSelect.value) {
                window.showQcToast('Gudang Belum Dipilih', 'Silakan pilih lokasi cabang / gudang tujuan pembongkaran.', gudangSelect, 1);
                return false;
            }

            const inputTglDatang = document.getElementById('inputTglDatang');
            const tglDatangVal = inputTglDatang ? inputTglDatang.value.trim() : '';
            if (!tglDatangVal || isNaN(Date.parse(tglDatangVal))) {
                window.showQcToast('Tanggal Datang Tidak Valid', 'Tanggal dan waktu kedatangan wajib diisi dengan format yang valid.', inputTglDatang, 1);
                return false;
            }

            const inputPlat = document.querySelector('input[name="plat_nomor_truk"]');
            const platVal = inputPlat ? inputPlat.value.trim() : '';
            if (platVal.length < 3) {
                window.showQcToast('Plat Nomor Truk Wajib Diisi', 'Nomor polisi / plat kendaraan pengangkut wajib diisi minimal 3 karakter.', inputPlat, 1);
                return false;
            }

            const inputSopir = document.querySelector('input[name="sopir_nama"]');
            const sopirVal = inputSopir ? inputSopir.value.trim() : '';
            if (!sopirVal) {
                window.showQcToast('Nama Sopir Wajib Diisi', 'Silakan isi nama pengemudi / sopir pengantar.', inputSopir, 1);
                return false;
            }

            const inputJumlahSJ = document.getElementById('inputJumlahSJ');
            const sjVal = parseFloat(inputJumlahSJ?.value || 0);
            if (!inputJumlahSJ || isNaN(sjVal) || sjVal <= 0) {
                window.showQcToast('Kuantitas Surat Jalan Kosong', 'Kuantitas kedatangan pada Surat Jalan wajib diisi dan lebih dari 0.', inputJumlahSJ, 1);
                return false;
            }

            const inputJumlahPabrik = document.getElementById('inputJumlahPabrik');
            const pabrikVal = parseFloat(inputJumlahPabrik?.value || 0);
            if (!inputJumlahPabrik || isNaN(pabrikVal) || pabrikVal <= 0) {
                window.showQcToast('Kuantitas di Pabrik Kosong', 'Kuantitas timbangan di pabrik wajib diisi dan lebih dari 0.', inputJumlahPabrik, 1);
                return false;
            }

            const inputSample = document.getElementById('inputJumlahSampleKg');
            const sampleVal = parseFloat(inputSample?.value || 0);
            if (!inputSample || isNaN(sampleVal) || sampleVal <= 0) {
                window.showQcToast('Berat Sampel QC Tidak Valid', 'Jumlah sampel QC yang diambil wajib lebih dari 0 KG.', inputSample, 1);
                return false;
            }
            if (sampleVal > pabrikVal) {
                window.showQcToast('Sampel Melebihi Muatan', `Berat sampel (${sampleVal} KG) tidak boleh melebihi jumlah di pabrik (${pabrikVal} KG).`, inputSample, 1);
                return false;
            }

            const inputLokasiPanen = document.querySelector('input[name="lokasi_panen"]');
            if (!inputLokasiPanen || !inputLokasiPanen.value.trim()) {
                window.showQcToast('Lokasi Panen Wajib Diisi', 'Silakan isi daerah atau lokasi asal panen singkong.', inputLokasiPanen, 1);
                return false;
            }

            const inputUmur = document.querySelector('input[name="umur_singkong_bln"]');
            if (inputUmur && inputUmur.value.trim() !== '') {
                const umurVal = parseFloat(inputUmur.value);
                if (isNaN(umurVal) || umurVal < 1 || umurVal > 36) {
                    window.showQcToast('Umur Panen Tidak Valid', 'Umur panen singkong harus berada dalam rentang 1 sampai 36 bulan.', inputUmur, 1);
                    return false;
                }
            }

            const inputTglPanen = document.querySelector('input[name="tgl_panen"]');
            const tglPanenVal = inputTglPanen ? inputTglPanen.value.trim() : '';
            if (!tglPanenVal || isNaN(Date.parse(tglPanenVal))) {
                window.showQcToast('Tanggal Panen Wajib Diisi', 'Silakan isi tanggal panen singkong dengan format yang valid.', inputTglPanen, 1);
                return false;
            }
            if (tglPanenVal > tglDatangVal.slice(0, 10)) {
                window.showQcToast('Tanggal Panen Tidak Valid', 'Tanggal panen tidak boleh lebih baru dari tanggal kedatangan truk.', inputTglPanen, 1);
                return false;
            }

            return true;
        }

        if (tabNumber === 2) {
            const itemCards = document.querySelectorAll('#singkongContainer .qc-item-card');
            if (itemCards.length === 0) {
                window.showQcToast('Item Singkong Kosong', 'Minimal harus ada 1 item komoditas singkong yang diinspeksi.', null, 2);
                return false;
            }

            const fisikFields = [
                'kondisi_segar',
                'kondisi_busuk',
                'kondisi_layu',
                'kondisi_berjamur',
                'kondisi_basah',
                'kondisi_lembek',
                'kondisi_terkelupas'
            ];

            for (let i = 0; i < itemCards.length; i++) {
                const card = itemCards[i];
                const elBarang = card.querySelector('[name^="items["][name$="[barang_id]"]');
                if (!elBarang || !elBarang.value) {
                    window.showQcToast('Jenis Singkong Kosong', 'Pilih varian / jenis singkong pada kartu inspeksi.', elBarang, 2);
                    return false;
                }

                const inputGross = card.querySelector('input[name^="items["][name$="[qty_timbang_gross]"]');
                const gross = parseFloat(inputGross?.value || 0);
                if (!inputGross || isNaN(gross) || gross <= 0) {
                    window.showQcToast('Timbangan Kotor Kosong', 'Kuantitas timbangan kotor (gross kg) wajib diisi lebih dari 0.', inputGross, 2);
                    return false;
                }

                const inputRefraksiPersen = card.querySelector('input[name^="items["][name$="[refraksi_persen]"]');
                const inputQtyRefraksi = card.querySelector('input[name^="items["][name$="[qty_refraksi]"]');
                let refraksiKg = 0;
                if (inputQtyRefraksi) {
                    const qRef = parseFloat(inputQtyRefraksi.value || 0);
                    if (isNaN(qRef) || qRef < 0) {
                        window.showQcToast('Refraksi Tidak Valid', 'Nilai refraksi tidak boleh kurang dari 0.', inputQtyRefraksi, 2);
                        return false;
                    }
                    refraksiKg = qRef;
                } else if (inputRefraksiPersen) {
                    const refPersen = parseFloat(inputRefraksiPersen.value || 0);
                    if (isNaN(refPersen) || refPersen < 0 || refPersen > 100) {
                        window.showQcToast('Refraksi Tidak Valid', 'Persentase refraksi tanah harus antara 0% sampai 100%.', inputRefraksiPersen, 2);
                        return false;
                    }
                    refraksiKg = (gross * refPersen) / 100;
                }

                const inputReject = card.querySelector('input[name^="items["][name$="[qty_reject]"]');
                const rejectKg = parseFloat(inputReject?.value || 0);
                if (inputReject && (isNaN(rejectKg) || rejectKg < 0)) {
                    window.showQcToast('Qty Afkir Tidak Valid', 'Kuantitas afkir / reject tidak boleh kurang dari 0.', inputReject, 2);
                    return false;
                }

                if ((refraksiKg + rejectKg) > gross) {
                    window.showQcToast('Potongan Melebihi Timbangan Kotor', `Total potongan refraksi (${refraksiKg.toFixed(2)} KG) + afkir (${rejectKg.toFixed(2)} KG) melebihi timbangan kotor (${gross.toFixed(2)} KG) sehingga Netto menjadi minus.`, inputReject || inputRefraksiPersen || inputQtyRefraksi, 2);
                    return false;
                }

                const hasAnyFisikChecked = fisikFields.some(field => {
                    const cb = card.querySelector(`input[type="checkbox"][name^="items["][name$="[${field}]"]`);
                    return cb && cb.checked;
                });
                if (!hasAnyFisikChecked) {
                    const firstCb = card.querySelector('input[type="checkbox"][name^="items["]');
                    window.showQcToast('Checklist Fisik Belum Dipilih', 'Minimal 1 karakteristik fisik batang singkong harus dicentang.', firstCb || card, 2);
                    return false;
                }

                const inputDiamKurang = card.querySelector('input[name^="items["][name$="[diameter_kurang_4cm_persen]"]');
                const inputDiamLebih = card.querySelector('input[name^="items["][name$="[diameter_lebih_4cm_persen]"]');
                const dKurang = parseFloat(inputDiamKurang?.value ?? '');
                const dLebih = parseFloat(inputDiamLebih?.value ?? '');
                if (isNaN(dKurang) || dKurang < 0 || dKurang > 100) {
                    window.showQcToast('Diameter < 4 cm Tidak Valid', 'Persentase diameter < 4 cm harus diisi antara 0% sampai 100%.', inputDiamKurang, 2);
                    return false;
                }
                if (isNaN(dLebih) || dLebih < 0 || dLebih > 100) {
                    window.showQcToast('Diameter >= 4 cm Tidak Valid', 'Persentase diameter >= 4 cm harus diisi antara 0% sampai 100%.', inputDiamLebih, 2);
                    return false;
                }
                if (Math.abs((dKurang + dLebih) - 100) > 0.5) {
                    window.showQcToast('Total Persentase Diameter Tidak 100%', `Jumlah Diameter < 4 cm (${dKurang}%) dan >= 4 cm (${dLebih}%) harus sama dengan 100% (toleransi 0.5%).`, inputDiamLebih, 2);
                    return false;
                }

                const inputKadarAir = card.querySelector('input[name^="items["][name$="[kadar_air_persen]"]');
                if (inputKadarAir && inputKadarAir.value.trim() !== '') {
                    const kaVal = parseFloat(inputKadarAir.value);
                    if (isNaN(kaVal) || kaVal < 0 || kaVal > 100) {
                        window.showQcToast('Kadar Air Tidak Valid', 'Kadar air harus berada dalam rentang 0% sampai 100%.', inputKadarAir, 2);
                        return false;
                    }
                }
            }

            return true;
        }

        if (tabNumber === 3) {
            const rasaInputs = document.querySelectorAll('[name^="items["][name$="[fryer_rasa]"]');
            const teksturInputs = document.querySelectorAll('[name^="items["][name$="[fryer_tekstur]"]');
            const penampakanInputs = document.querySelectorAll('[name^="items["][name$="[fryer_penampakan]"]');

            if (rasaInputs.length === 0 || teksturInputs.length === 0 || penampakanInputs.length === 0) {
                window.showQcToast('Data Uji Fryer Belum Siap', 'Parameter uji penggorengan belum dimuat. Periksa kembali item pada Tab 2.', null, 3);
                return false;
            }

            let hasPahit = false;
            for (let i = 0; i < rasaInputs.length; i++) {
                if (!rasaInputs[i].value) {
                    window.showQcToast('Parameter Rasa Belum Dipilih', 'Silakan pilih hasil uji rasa penggorengan.', rasaInputs[i], 3);
                    return false;
                }
                if (rasaInputs[i].value === 'PAHIT') hasPahit = true;
            }
            for (let i = 0; i < teksturInputs.length; i++) {
                if (!teksturInputs[i].value) {
                    window.showQcToast('Parameter Tekstur Belum Dipilih', 'Silakan pilih hasil uji tekstur penggorengan.', teksturInputs[i], 3);
                    return false;
                }
            }
            for (let i = 0; i < penampakanInputs.length; i++) {
                if (!penampakanInputs[i].value) {
                    window.showQcToast('Parameter Penampakan Belum Dipilih', 'Silakan pilih hasil uji penampakan penggorengan.', penampakanInputs[i], 3);
                    return false;
                }
            }

            const fryerBlocks = document.querySelectorAll('#fryerParamsContainer .fryer-param-card');
            for (let i = 0; i < fryerBlocks.length; i++) {
                const block = fryerBlocks[i];
                const defectFields = [
                    'defect_breakage_persen',
                    'defect_cluster_persen',
                    'defect_foldover_persen',
                    'defect_oilsoaked_persen',
                    'defect_gambos_persen'
                ];
                let totalDefect = 0;
                for (let j = 0; j < defectFields.length; j++) {
                    const inp = block.querySelector(`input[name^="items["][name$="[${defectFields[j]}]"]`);
                    const val = parseFloat(inp?.value || 0);
                    if (inp && (isNaN(val) || val < 0)) {
                        window.showQcToast('Nilai Defect Tidak Valid', 'Nilai defect frying tidak boleh kurang dari 0%.', inp, 3);
                        return false;
                    }
                    totalDefect += (isNaN(val) ? 0 : val);
                }
                if (totalDefect > 100) {
                    const firstDefect = block.querySelector('input[name^="items["][name$="[defect_breakage_persen]"]');
                    window.showQcToast('Total Defect Melebihi 100%', `Total defect penggorengan saat ini ${totalDefect.toFixed(1)}% dan tidak boleh melebihi 100%.`, firstDefect, 3);
                    return false;
                }
            }

            const kesimpulanEl = document.getElementById('inputKesimpulanQc') || document.querySelector('input[name="kesimpulan_qc"]:checked');
            const kesimpulanVal = kesimpulanEl ? kesimpulanEl.value : 'TERIMA';
            const bebasCemaranVal = document.querySelector('input[name="bebas_cemaran_st"]:checked')?.value;
            const adaCemaran = (bebasCemaranVal === '0');

            if (kesimpulanVal === 'TERIMA' && hasPahit) {
                window.showQcToast('Singkong Pahit Dilarang Diterima', 'Terdeteksi sampel singkong berasa PAHIT (indikasi sianida). Keputusan harus diubah ke TOLAK.', document.getElementById('cardDisposisiTolak') || document.getElementById('radioTolak'), 3);
                return false;
            }
            if (kesimpulanVal === 'TERIMA' && adaCemaran) {
                window.showQcToast('Armada Tercemar Dilarang Diterima', 'Terdeteksi cemaran / najis pada transportasi truk. Keputusan harus diubah ke TOLAK.', document.getElementById('cardDisposisiTolak') || document.getElementById('radioTolak'), 3);
                return false;
            }

            let hasRejectGrade = false;
            document.querySelectorAll('[name^="items["][name$="[grade_cd]"]').forEach(el => {
                if (el.value === 'REJECT') hasRejectGrade = true;
            });

            if (kesimpulanVal === 'TOLAK' || hasRejectGrade) {
                const catatanEl = document.querySelector('textarea[name="catatan_umum"]');
                const catatanVal = catatanEl ? catatanEl.value.trim() : '';
                if (catatanVal.length < 5) {
                    window.showQcToast('Alasan Penolakan Wajib Diisi', 'Keputusan TOLAK / REJECT wajib menyertakan catatan alasan minimal 5 karakter.', catatanEl, 3);
                    return false;
                }
            }

            const petugasEl = document.querySelector('input[name="petugas_qc_nama"]');
            if (!petugasEl || !petugasEl.value.trim()) {
                window.showQcToast('Nama Petugas QC Wajib Diisi', 'Silakan isi nama petugas QC pemeriksa sebelum menyimpan.', petugasEl, 3);
                return false;
            }

            return true;
        }

        return true;
    };

    function validateFormQc1() {
        if (currentKomoditas === 'SINGKONG') {
            if (!window.validateSingkongTab(1)) return false;
            if (!window.validateSingkongTab(2)) return false;
            if (!window.validateSingkongTab(3)) return false;
            return true;
        }

        const supplierSelect = document.getElementById('supplierSelect');
        if (!supplierSelect || !supplierSelect.value) {
            window.showQcToast('Supplier Belum Dipilih', 'Silakan pilih Mitra Rekanan / Produsen pemasok bahan baku!', supplierSelect, 1);
            return false;
        }

        const gudangSelect = document.getElementById('gudangSelect');
        if (!gudangSelect || !gudangSelect.value) {
            window.showQcToast('Gudang Belum Dipilih', 'Silakan pilih lokasi cabang / gudang tujuan pembongkaran!', gudangSelect, 1);
            return false;
        }

        const inputJumlahSJ = document.getElementById('inputJumlahSJ');
        if (inputJumlahSJ) {
            const sjVal = parseFloat(inputJumlahSJ.value || 0);
            if (isNaN(sjVal) || sjVal <= 0) {
                window.showQcToast('Kuantitas Surat Jalan Kosong', 'Kuantitas kedatangan pada Surat Jalan wajib diisi dan lebih dari 0!', inputJumlahSJ, 1);
                return false;
            }
        }

        if (currentKomoditas === 'MINYAK') {
            const minyakSelect = document.getElementById('minyakBarangSelect');
            if (!minyakSelect || !minyakSelect.value) {
                window.showQcToast('Item Minyak Kosong', 'Pilih item komoditas minyak goreng yang diuji!', minyakSelect, 2);
                return false;
            }
            const grossInput = document.getElementById('minyakQtyGross');
            const grossVal = parseFloat(grossInput?.value || 0);
            const pabrikVal = parseFloat(document.getElementById('inputJumlahPabrik')?.value || 0);
            if ((isNaN(grossVal) || grossVal <= 0) && (isNaN(pabrikVal) || pabrikVal <= 0)) {
                window.showQcToast('Timbangan Netto Minyak Kosong', 'Kuantitas timbangan netto kedatangan minyak wajib diisi lebih dari 0!', grossInput, 2);
                return false;
            }
        }

        return true;
    }

    function showSubmitLoading(title = 'Menyimpan Data QC...') {
        isSubmitting = true;
        const overlay = document.getElementById('qcSubmitOverlay');
        const overlayTitle = document.getElementById('overlayTitle');
        if (overlayTitle) overlayTitle.innerText = title;
        if (overlay) overlay.style.display = 'flex';

        document.querySelectorAll('button[type="submit"], #btnSimpanCepat, #btnSubmitPengujian1, #dockBtnNext, #btnTopSimpanCepat').forEach(btn => {
            btn.disabled = true;
            btn.style.opacity = '0.5';
            btn.style.pointerEvents = 'none';
            btn.style.cursor = 'not-allowed';
        });
    }

    function injectHiddenInput(name, value) {
        let el = document.querySelector(`input[type="hidden"][name="${name}"]`);
        if (!el) {
            el = document.createElement('input');
            el.type = 'hidden';
            el.name = name;
            document.getElementById('qcForm').appendChild(el);
        }
        el.value = value;
    }

    function prepareCommoditySubmission() {
        const curNamaJenis = document.getElementById('namaJenisInput')?.value?.trim();

        if (currentKomoditas === 'MINYAK') {
            const bId = document.getElementById('minyakBarangSelect').value;
            const bOpt = document.getElementById('minyakBarangSelect')?.selectedOptions[0];
            const bNm = bOpt ? (bOpt.getAttribute('data-nama') || bOpt.text.split(' - ')[1]?.split(' (')[0] || bOpt.text) : 'Minyak Goreng Kelapa Sawit';
            injectHiddenInput('nama_jenis', curNamaJenis || bNm);

            const gross = parseFloat(document.getElementById('minyakQtyGross')?.value) || parseFloat(document.getElementById('inputJumlahPabrik')?.value) || 0;
            const reject = parseFloat(document.getElementById('minyakQtyReject')?.value) || 0;
            const kesimpulan = document.querySelector('input[name="minyak_kesimpulan"]:checked')?.value || 'TERIMA';

            injectHiddenInput('items[0][barang_id]', bId);
            injectHiddenInput('items[0][qty_timbang_gross]', gross);
            injectHiddenInput('items[0][qty_reject]', reject);
            injectHiddenInput('items[0][qty_netto_lolos]', Math.max(0, gross - reject));
            injectHiddenInput('items[0][keputusan_qc]', kesimpulan === 'TERIMA' ? 'PASSED' : 'REJECT_TOTAL');
            injectHiddenInput('items[0][status_raw_material]', document.querySelector('input[name="minyak_status_raw_material"]:checked')?.value || 'OK');
            injectHiddenInput('items[0][tipe_wadah_minyak]', document.querySelector('input[name="minyak_tipe_wadah"]:checked')?.value || 'TANGKI');
            injectHiddenInput('items[0][kondisi_tangki_jerigen]', document.querySelector('input[name="minyak_kondisi_wadah"]:checked')?.value || 'OK');
            injectHiddenInput('items[0][ffa_coa]', document.querySelector('input[name="minyak_ffa_coa"]')?.value || '');
            injectHiddenInput('items[0][ffa_qc]', document.querySelector('input[name="minyak_ffa_qc"]')?.value || '');
            injectHiddenInput('items[0][minyak_jernih_st]', document.querySelector('input[name="minyak_jernih_st"]')?.checked ? 1 : 0);
            injectHiddenInput('items[0][tangki_bersih_st]', document.querySelector('input[name="minyak_tangki_bersih_st"]')?.checked ? 1 : 0);
            injectHiddenInput('items[0][catatan_dtl]', document.querySelector('textarea[name="minyak_komentar"]')?.value || '');
            injectHiddenInput('catatan_umum', document.querySelector('textarea[name="minyak_komentar"]')?.value || '');

            // Header-level inputs
            injectHiddenInput('kesimpulan_qc', kesimpulan);
            injectHiddenInput('jumlah_di_pabrik', gross);
            const inSJ = document.getElementById('inputJumlahSJ');
            if (inSJ && inSJ.value) {
                injectHiddenInput('jumlah_surat_jalan', parseFloat(inSJ.value) || gross);
            }
            const sampleGr = document.querySelector('input[name="jumlah_sample_gr"]');
            if (sampleGr && sampleGr.value) {
                injectHiddenInput('jumlah_sample_gr', parseFloat(sampleGr.value) || 250);
            }
        } else if (currentKomoditas === 'PLASTIK') {
            const bId = document.getElementById('plastikBarangSelect').value;
            const bOpt = document.getElementById('plastikBarangSelect')?.selectedOptions[0];
            const bNm = bOpt ? (bOpt.getAttribute('data-nama') || bOpt.text.split(' - ')[1]?.split(' (')[0] || bOpt.text) : 'Plastik Kemasan';
            injectHiddenInput('nama_jenis', curNamaJenis || bNm);

            const gross = parseFloat(document.getElementById('plastikQtyGross').value) || parseFloat(document.getElementById('inputJumlahPabrik').value) || 0;
            const reject = parseFloat(document.getElementById('plastikQtyReject').value) || 0;
            const kesimpulan = document.querySelector('input[name="plastik_kesimpulan"]:checked')?.value || 'TERIMA';

            injectHiddenInput('items[0][barang_id]', bId);
            injectHiddenInput('items[0][qty_timbang_gross]', gross);
            injectHiddenInput('items[0][qty_reject]', reject);
            injectHiddenInput('items[0][keputusan_qc]', kesimpulan === 'TERIMA' ? 'PASSED' : 'REJECT_TOTAL');
            injectHiddenInput('items[0][status_raw_material]', document.querySelector('input[name="plastik_status_raw_material"]:checked')?.value || 'OK');
            injectHiddenInput('items[0][kemasan_kondisi]', document.querySelector('input[name="plastik_kemasan_kondisi"]:checked')?.value || 'OK');
            injectHiddenInput('items[0][kemasan_kotor]', document.querySelector('input[name="plastik_kemasan_kotor"]')?.checked ? 1 : 0);
            injectHiddenInput('items[0][kemasan_apek]', document.querySelector('input[name="plastik_kemasan_apek"]')?.checked ? 1 : 0);
            injectHiddenInput('items[0][kemasan_basah]', document.querySelector('input[name="plastik_kemasan_basah"]')?.checked ? 1 : 0);
            injectHiddenInput('items[0][kemasan_sobek]', document.querySelector('input[name="plastik_kemasan_sobek"]')?.checked ? 1 : 0);
            injectHiddenInput('items[0][ketebalan_analisa]', document.querySelector('input[name="plastik_ketebalan_analisa"]')?.value || '');
            injectHiddenInput('items[0][ketebalan_standar]', document.querySelector('input[name="plastik_ketebalan_standar"]')?.value || '');
            injectHiddenInput('items[0][keutuhan_analisa]', document.querySelector('input[name="plastik_keutuhan_analisa"]')?.value || 'Tidak Sobek');
            injectHiddenInput('items[0][keutuhan_standar]', document.querySelector('input[name="plastik_keutuhan_standar"]')?.value || 'Tidak Sobek');
            injectHiddenInput('items[0][catatan_dtl]', document.querySelector('textarea[name="plastik_komentar"]')?.value || '');
            injectHiddenInput('catatan_umum', document.querySelector('textarea[name="plastik_komentar"]')?.value || '');
        } else if (currentKomoditas === 'KARTON') {
            const bId = document.getElementById('kartonBarangSelect').value;
            const bOpt = document.getElementById('kartonBarangSelect')?.selectedOptions[0];
            const bNm = bOpt ? (bOpt.getAttribute('data-nama') || bOpt.text.split(' - ')[1]?.split(' (')[0] || bOpt.text) : 'Karton Box';
            injectHiddenInput('nama_jenis', curNamaJenis || bNm);

            const gross = parseFloat(document.getElementById('kartonQtyGross').value) || parseFloat(document.getElementById('inputJumlahPabrik').value) || 0;
            const reject = parseFloat(document.getElementById('kartonQtyReject').value) || 0;
            const kesimpulan = document.querySelector('input[name="karton_kesimpulan"]:checked')?.value || 'TERIMA';

            injectHiddenInput('items[0][barang_id]', bId);
            injectHiddenInput('items[0][qty_timbang_gross]', gross);
            injectHiddenInput('items[0][qty_reject]', reject);
            injectHiddenInput('items[0][keputusan_qc]', kesimpulan === 'TERIMA' ? 'PASSED' : 'REJECT_TOTAL');
            injectHiddenInput('items[0][status_raw_material]', document.querySelector('input[name="karton_status_raw_material"]:checked')?.value || 'OK');
            injectHiddenInput('items[0][kemasan_kondisi]', document.querySelector('input[name="karton_kemasan_kondisi"]:checked')?.value || 'OK');
            injectHiddenInput('items[0][kemasan_kotor]', document.querySelector('input[name="karton_kemasan_kotor"]')?.checked ? 1 : 0);
            injectHiddenInput('items[0][kemasan_apek]', document.querySelector('input[name="karton_kemasan_apek"]')?.checked ? 1 : 0);
            injectHiddenInput('items[0][kemasan_basah]', document.querySelector('input[name="karton_kemasan_basah"]')?.checked ? 1 : 0);
            injectHiddenInput('items[0][kemasan_jamur]', document.querySelector('input[name="karton_kemasan_jamur"]')?.checked ? 1 : 0);
            injectHiddenInput('items[0][kemasan_sobek]', document.querySelector('input[name="karton_kemasan_sobek"]')?.checked ? 1 : 0);
            injectHiddenInput('items[0][kemasan_berminyak]', document.querySelector('input[name="karton_kemasan_berminyak"]')?.checked ? 1 : 0);
            injectHiddenInput('items[0][kemasan_berdebu]', document.querySelector('input[name="karton_kemasan_berdebu"]')?.checked ? 1 : 0);
            injectHiddenInput('items[0][dimensi_panjang_analisa]', document.querySelector('input[name="karton_dimensi_panjang_analisa"]')?.value || '');
            injectHiddenInput('items[0][dimensi_panjang_standar]', document.querySelector('input[name="karton_dimensi_panjang_standar"]')?.value || '');
            injectHiddenInput('items[0][dimensi_lebar_analisa]', document.querySelector('input[name="karton_dimensi_lebar_analisa"]')?.value || '');
            injectHiddenInput('items[0][dimensi_lebar_standar]', document.querySelector('input[name="karton_dimensi_lebar_standar"]')?.value || '');
            injectHiddenInput('items[0][dimensi_tinggi_analisa]', document.querySelector('input[name="karton_dimensi_tinggi_analisa"]')?.value || '');
            injectHiddenInput('items[0][dimensi_tinggi_standar]', document.querySelector('input[name="karton_dimensi_tinggi_standar"]')?.value || '');
            injectHiddenInput('items[0][spesifikasi_analisa]', document.querySelector('input[name="karton_spesifikasi_analisa"]')?.value || '');
            injectHiddenInput('items[0][spesifikasi_standar]', document.querySelector('input[name="karton_spesifikasi_standar"]')?.value || '');
            injectHiddenInput('items[0][catatan_dtl]', document.querySelector('textarea[name="karton_komentar"]')?.value || '');
            injectHiddenInput('catatan_umum', document.querySelector('textarea[name="karton_komentar"]')?.value || '');
        } else if (['MSG', 'GARAM', 'PERENYAH', 'BUMBU'].includes(currentKomoditas)) {
            const bId = document.getElementById('bpBarangSelect').value;
            const bOpt = document.getElementById('bpBarangSelect')?.selectedOptions[0];
            const bNm = bOpt ? (bOpt.getAttribute('data-nama') || bOpt.text.split(' - ')[1]?.split(' (')[0] || bOpt.text) : currentKomoditas;
            injectHiddenInput('nama_jenis', curNamaJenis || bNm);

            const gross = parseFloat(document.getElementById('bpQtyGross').value) || parseFloat(document.getElementById('inputJumlahPabrik').value) || 0;
            const reject = parseFloat(document.getElementById('bpQtyReject').value) || 0;
            const kesimpulan = document.querySelector('input[name="bp_kesimpulan"]:checked')?.value || 'TERIMA';

            injectHiddenInput('items[0][barang_id]', bId);
            injectHiddenInput('items[0][qty_timbang_gross]', gross);
            injectHiddenInput('items[0][qty_reject]', reject);
            injectHiddenInput('items[0][keputusan_qc]', kesimpulan === 'TERIMA' ? 'PASSED' : 'REJECT_TOTAL');
            injectHiddenInput('items[0][status_raw_material]', document.querySelector('input[name="bp_status_raw_material"]:checked')?.value || 'OK');
            injectHiddenInput('items[0][isi_kering]', document.querySelector('input[name="bp_isi_kering"]')?.checked ? 1 : 0);
            injectHiddenInput('items[0][isi_basah]', document.querySelector('input[name="bp_isi_basah"]')?.checked ? 1 : 0);
            injectHiddenInput('items[0][isi_gumpal]', document.querySelector('input[name="bp_isi_gumpal"]')?.checked ? 1 : 0);
            injectHiddenInput('items[0][isi_berminyak]', document.querySelector('input[name="bp_isi_berminyak"]')?.checked ? 1 : 0);
            injectHiddenInput('items[0][kemasan_kondisi]', document.querySelector('input[name="bp_kemasan_kondisi"]:checked')?.value || 'OK');
            injectHiddenInput('items[0][kemasan_kotor]', document.querySelector('input[name="bp_kemasan_kotor"]')?.checked ? 1 : 0);
            injectHiddenInput('items[0][kemasan_apek]', document.querySelector('input[name="bp_kemasan_apek"]')?.checked ? 1 : 0);
            injectHiddenInput('items[0][kemasan_jamur]', document.querySelector('input[name="bp_kemasan_jamur"]')?.checked ? 1 : 0);
            injectHiddenInput('items[0][kemasan_sobek]', document.querySelector('input[name="bp_kemasan_sobek"]')?.checked ? 1 : 0);
            injectHiddenInput('items[0][catatan_dtl]', document.querySelector('textarea[name="bp_komentar"]')?.value || '');
            injectHiddenInput('catatan_umum', document.querySelector('textarea[name="bp_komentar"]')?.value || '');
        } else if (currentKomoditas === 'SINGKONG') {
            const firstSel = document.querySelector('.item-barang-select');
            const firstMat = firstSel ? RAW_MATERIALS.find(b => b.barang_id == firstSel.value) : null;
            injectHiddenInput('nama_jenis', curNamaJenis || (firstMat ? firstMat.barang_nm : 'Singkong Basah Curah'));
            const selectedPodtl = document.getElementById('inputSelectedPodtlId')?.value;
            if (selectedPodtl) {
                injectHiddenInput('items[0][podtl_id]', selectedPodtl);
                injectHiddenInput('podtl_id', selectedPodtl);
            }
        }
    }

    window.submitNonSingkong = function () {
        if (isSubmitting) return;
        if (!validateFormQc1()) return;

        prepareCommoditySubmission();
        const statUji = document.getElementById('statusUjiGorengInput');
        const tahapUji = document.getElementById('tahapUjiInput');
        if (statUji) statUji.value = 'SELESAI';
        if (tahapUji) tahapUji.value = 'PENGUJIAN_1';
        showSubmitLoading('Menyimpan & Meneruskan ke Gudang...');
        document.getElementById('qcForm').submit();
    };

    // 12. Uji Rasa Fryer & Kesimpulan Singkong
    // 12. Uji Rasa Fryer & Kesimpulan Singkong (Sensori & Defect Frying)
    window.setFryerRasa = function (idx, val) {
        const input = document.getElementById(`fryer_rasa_${idx}`);
        if (input) input.value = val;

        const btnTidak = document.getElementById(`btn_rasa_tidak_${idx}`);
        const btnAgak = document.getElementById(`btn_rasa_agak_${idx}`);
        const btnPahit = document.getElementById(`btn_rasa_pahit_${idx}`);

        btnTidak?.classList.remove('active', 'pass', 'warn', 'fail');
        btnAgak?.classList.remove('active', 'pass', 'warn', 'fail');
        btnPahit?.classList.remove('active', 'pass', 'warn', 'fail');

        if (val === 'TIDAK_PAHIT') {
            btnTidak?.classList.add('active', 'pass');
        } else if (val === 'AGAK_PAHIT') {
            btnAgak?.classList.add('active', 'warn');
        } else if (val === 'PAHIT') {
            btnPahit?.classList.add('active', 'fail');
        }

        window.onFryerRasaChanged(val);
    };

    window.setFryerTekstur = function (idx, val) {
        const input = document.getElementById(`fryer_tekstur_${idx}`);
        if (input) input.value = val;

        const btnRenyah = document.getElementById(`btn_tekstur_renyah_${idx}`);
        const btnKeras = document.getElementById(`btn_tekstur_keras_${idx}`);
        const btnLembek = document.getElementById(`btn_tekstur_lembek_${idx}`);

        btnRenyah?.classList.remove('active', 'pass', 'warn', 'fail');
        btnKeras?.classList.remove('active', 'pass', 'warn', 'fail');
        btnLembek?.classList.remove('active', 'pass', 'warn', 'fail');

        if (val === 'RENYAH') {
            btnRenyah?.classList.add('active', 'pass');
        } else if (val === 'KERAS') {
            btnKeras?.classList.add('active', 'warn');
        } else if (val === 'LEMBEK') {
            btnLembek?.classList.add('active', 'warn');
        }
    };

    window.setFryerPenampakan = function (idx, val) {
        const input = document.getElementById(`fryer_penampakan_${idx}`);
        if (input) input.value = val;

        const btnBersih = document.getElementById(`btn_penampakan_bersih_${idx}`);
        const btnGelap = document.getElementById(`btn_penampakan_gelap_${idx}`);
        const btnOil = document.getElementById(`btn_penampakan_oil_${idx}`);

        btnBersih?.classList.remove('active', 'pass', 'warn', 'fail');
        btnGelap?.classList.remove('active', 'pass', 'warn', 'fail');
        btnOil?.classList.remove('active', 'pass', 'warn', 'fail');

        if (val === 'TIDAK_OILSOAKED') {
            btnBersih?.classList.add('active', 'pass');
        } else if (val === 'AGAK_GELAP') {
            btnGelap?.classList.add('active', 'warn');
        } else if (val === 'OILSOAKED') {
            btnOil?.classList.add('active', 'fail');
        }
    };

    window.onDefectFryingChanged = function (idx) {
        const b = parseFloat(document.getElementById(`defect_breakage_${idx}`)?.value || 0);
        const c = parseFloat(document.getElementById(`defect_cluster_${idx}`)?.value || 0);
        const f = parseFloat(document.getElementById(`defect_foldover_${idx}`)?.value || 0);
        const o = parseFloat(document.getElementById(`defect_oilsoaked_${idx}`)?.value || 0);
        const g = parseFloat(document.getElementById(`defect_gambos_${idx}`)?.value || 0);
        const total = b + c + f + o + g;
        const badge = document.getElementById(`defect_total_badge_${idx}`);
        if (badge) {
            badge.innerText = `Total: ${total.toFixed(1)}%`;
        }
    };

    window.onFryerRasaChanged = function (val) {
        const curTahap = document.getElementById('tahapUjiInput')?.value || 'PENGUJIAN_1';
        const bannerWarning = document.getElementById('bannerPahitWarning');
        const textWarning = document.getElementById('textPahitWarning');
        const boxDiskusi = document.getElementById('boxDiskusiAtasan');

        if (val === 'PAHIT') {
            if (bannerWarning) bannerWarning.style.display = 'block';
            if (boxDiskusi && curTahap === 'PENGUJIAN_2') boxDiskusi.style.display = 'block';

            if (textWarning) {
                textWarning.innerHTML = (curTahap === 'PENGUJIAN_2')
                    ? 'Singkong terdeteksi rasa <strong>PAHIT</strong> pada lapisan dalam bak! Sesuai instruksi Direktur, sisa muatan di atas truk <strong>DITOLAK TOTAL</strong>. Pembongkaran dihentikan segera dan lakukan koordinasi/diskusi dengan atasan (QC Supervisor).'
                    : 'Singkong beracun sianida / tidak layak konsumsi pabrik. Keputusan otomatis dialihkan ke <strong>TOLAK TOTAL</strong>. Truk tidak diizinkan bongkar ke gudang dan Admin Gudang akan menerbitkan Berita Acara Penolakan.';
            }
            window.selectDisposisi('TOLAK');
        } else {
            let hasAnyPahit = false;
            document.querySelectorAll('input[id^="fryer_rasa_"]').forEach(inp => {
                if (inp.value === 'PAHIT') hasAnyPahit = true;
            });

            if (!hasAnyPahit) {
                if (bannerWarning) bannerWarning.style.display = 'none';
                if (boxDiskusi) boxDiskusi.style.display = 'none';
                window.selectDisposisi('TERIMA');
            }
        }
    };

    window.setHalalToggle = function (field, value) {
        const hidden = document.getElementById(`input_${field}`);
        if (hidden) hidden.value = value;

        if (field === 'bebas_cemaran') {
            const btnTidak = document.getElementById('btnBebasCemaranTidak');
            const btnYa = document.getElementById('btnBebasCemaranYa');
            if (value == 1) {
                btnYa?.classList.add('active', 'ok');
                btnYa?.classList.remove('danger');
                btnTidak?.classList.remove('active', 'ok', 'danger');
            } else {
                btnTidak?.classList.add('active', 'danger');
                btnTidak?.classList.remove('ok');
                btnYa?.classList.remove('active', 'ok', 'danger');
            }
        } else if (field === 'angkut_barang_haram') {
            const btnTidak = document.getElementById('btnHaramTidak');
            const btnYa = document.getElementById('btnHaramYa');
            if (value == 0) {
                btnTidak?.classList.add('active');
                btnTidak?.classList.remove('danger', 'ok');
                btnYa?.classList.remove('active', 'danger', 'ok');
            } else {
                btnYa?.classList.add('active', 'danger');
                btnYa?.classList.remove('ok');
                btnTidak?.classList.remove('active', 'danger', 'ok');
            }
        }
    };

    window.updateTransportCard = function (radio) {
        const cardBebas = document.getElementById('cardTransportBebas');
        const cardCemar = document.getElementById('cardTransportCemar');
        const val = typeof radio === 'string' ? radio : radio.value;
        if (val === '1') {
            cardBebas?.classList.add('active');
            cardCemar?.classList.remove('active');
        } else {
            cardCemar?.classList.add('active');
            cardBebas?.classList.remove('active');
        }
    };

    window.selectDisposisi = function (val) {
        const hidden = document.getElementById('inputKesimpulanQc');
        if (hidden) hidden.value = val;

        const cardTerima = document.getElementById('cardDisposisiTerima');
        const cardTolak = document.getElementById('cardDisposisiTolak');
        const curTahap = document.getElementById('tahapUjiInput')?.value || 'PENGUJIAN_1';
        const btnSubmit = document.getElementById('btnSubmitPengujian1');
        const boxDiskusi = document.getElementById('boxDiskusiAtasan');

        if (val === 'TERIMA') {
            cardTerima?.classList.add('active', 'terima');
            cardTolak?.classList.remove('active', 'tolak');
            if (boxDiskusi) boxDiskusi.style.display = 'none';
            if (btnSubmit) {
                btnSubmit.style.background = '#0f172a';
                btnSubmit.innerHTML = (curTahap === 'PENGUJIAN_2')
                    ? 'Simpan Pengujian 2 (Lolos &amp; Bongkar Tuntas ke Gudang)'
                    : 'Simpan Pengujian 1 (Selesai Inspeksi &amp; Siap Bongkar Setengah Bak)';
            }
        } else {
            cardTolak?.classList.add('active', 'tolak');
            cardTerima?.classList.remove('active', 'terima');
            if (btnSubmit) {
                btnSubmit.style.background = '#dc2626';
                btnSubmit.innerHTML = (curTahap === 'PENGUJIAN_2')
                    ? 'Simpan Penolakan Pengujian 2 (Diskusi Atasan)'
                    : 'Simpan Keputusan Penolakan (Ditolak Total)';
            }
            if (boxDiskusi && curTahap === 'PENGUJIAN_2') {
                boxDiskusi.style.display = 'block';
            }
        }

        window.calculateAll();
    };

    window.updateKesimpulanCard = function (el) {
        const val = typeof el === 'string' ? el : el.value;
        window.selectDisposisi(val);
    };

    window.onKesimpulanChange = function (val) {
        window.selectDisposisi(val);
    };

    window.recalculateAllCards = function () {
        window.calculateAll();
    };

    // 13. Dynamic Item Card Builder untuk Singkong (Tunggal / Single Commodity)
    window.createItemCard = function (data = {}) {
        const sContainer = document.getElementById('singkongContainer');
        if (currentKomoditas === 'SINGKONG' && sContainer) {
            const existingCards = sContainer.querySelectorAll('.qc-item-card');
            if (existingCards.length >= 1) {
                // Singkong Pengujian 1 SELALU TEPAT 1 KOMODITAS: Jangan tambah kartu kedua!
                if (data.barang_id) {
                    const sel = existingCards[0].querySelector('.item-barang-select');
                    if (sel) sel.value = data.barang_id;
                }
                if (data.gross) {
                    const gInp = existingCards[0].querySelector('input[name*="[qty_timbang_gross]"]');
                    if (gInp) gInp.value = data.gross;
                }
                window.calculateCard(0);
                return;
            }
        }

        const idx = itemIndex++;
        const card = document.createElement('div');
        card.className = 'qc-item-card';
        card.id = `item_card_${idx}`;
        card.style.cssText = 'background: #ffffff; border: 1.5px solid #e2e8f0; border-radius: 10px; padding: 0.85rem; box-shadow: 0 1px 3px rgba(0,0,0,0.03); position: relative; width: 100%; box-sizing: border-box;';

        const selectedBarangId = data.barang_id || '';
        const grossVal = data.gross || '';
        const kadarAirVal = data.kadar_air || '12.0';
        const refraksiPersenVal = data.refraksi_persen || '0.0';
        const rejectVal = data.reject || '0';
        const podtlId = data.podtl_id || '';

        let singkongMaterials = RAW_MATERIALS.filter(b => b.kategori === 'SINGKONG' || b.barang_nm.toUpperCase().includes('SINGKONG'));
        if (selectedBarangId) {
            const targetMat = RAW_MATERIALS.find(b => b.barang_id == selectedBarangId);
            if (targetMat && !singkongMaterials.some(b => b.barang_id == selectedBarangId)) {
                singkongMaterials.push(targetMat);
            }
        }
        const materialsToUse = singkongMaterials.length > 0 ? singkongMaterials : RAW_MATERIALS;

        let effectiveBarangId = selectedBarangId;
        const hSelInit = document.getElementById('singkongBarangSelect');
        if (!effectiveBarangId && hSelInit && hSelInit.value) {
            effectiveBarangId = hSelInit.value;
        }
        if (!effectiveBarangId && materialsToUse.length > 0) {
            const defaultSk = materialsToUse.find(b => b.barang_cd === 'BB-SK001') || materialsToUse[0];
            effectiveBarangId = defaultSk.barang_id;
        }

        let selectedBarangNm = 'Singkong Kupas';
        const foundMat = materialsToUse.find(b => b.barang_id == effectiveBarangId);
        if (foundMat) {
            selectedBarangNm = `${foundMat.barang_cd} - ${foundMat.barang_nm}`;
        } else if (hSelInit && hSelInit.selectedOptions && hSelInit.selectedOptions[0]) {
            selectedBarangNm = hSelInit.selectedOptions[0].text;
        }

        let barangOptions = '<option value="">-- Pilih Komoditas Singkong --</option>';
        materialsToUse.forEach(b => {
            const isSel = (b.barang_id == effectiveBarangId) ? 'selected' : '';
            barangOptions += `<option value="${b.barang_id}" data-nama="${b.barang_nm}" ${isSel}>${b.barang_cd} - ${b.barang_nm} (${b.satuan})</option>`;
        });

        const qcdtlId = data.qcdtl_id || '';
        const statusRawMat = data.status_raw_material || 'OK';
        const isSegar = data.kondisi_segar !== undefined ? !!data.kondisi_segar : true;
        const isBusuk = !!data.kondisi_busuk;
        const isLayu = !!data.kondisi_layu;
        const isBerjamur = !!data.kondisi_berjamur;
        const isBasah = !!data.kondisi_basah;
        const isLembek = !!data.kondisi_lembek;
        const isTerkelupas = data.kondisi_terkelupas !== undefined ? !!data.kondisi_terkelupas : true;
        const diameterKecil = data.diameter_kurang_4cm_persen !== undefined ? data.diameter_kurang_4cm_persen : '2.8';
        const diameterBesar = data.diameter_lebih_4cm_persen !== undefined ? data.diameter_lebih_4cm_persen : '97.2';
        const gradeCd = data.grade_cd || 'A';

        card.innerHTML = `
            <input type="hidden" name="items[${idx}][qcdtl_id]" value="${qcdtlId}">
            <input type="hidden" name="items[${idx}][podtl_id]" value="${podtlId}">

            <!-- 1. KONDISI FISIK RAW MATERIAL & PARAMETER DIAMETER SINGKONG -->
            <div class="qc-kondisi-card" style="margin-bottom: 1.15rem;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.85rem; padding-bottom: 0.65rem; border-bottom: 1px solid #e2e8f0; flex-wrap: wrap; gap: 0.35rem;">
                    <div style="font-size: 0.775rem; font-weight: 800; color: #0f172a; letter-spacing: 0.04em; text-transform: uppercase;">
                        SAMPEL UJI STANDAR: 7.00 KG
                    </div>
                    <span style="font-size: 0.7rem; font-weight: 700; color: #334155; background: #f1f5f9; padding: 2px 7px; border-radius: 4px; border: 1px solid #cbd5e1;">
                        Sampling Batang
                    </span>
                </div>

                <input type="hidden" name="items[${idx}][status_raw_material]" id="status_raw_material_${idx}" value="${statusRawMat}">
                <div class="qc-kondisi-header">
                    <div class="qc-kondisi-title-wrap">
                        <span class="qc-kondisi-badge-num" style="width: 26px; height: 26px; border-radius: 50%; background: #f1f5f9; color: #0f172a; border: 1px solid #cbd5e1; display: inline-flex; align-items: center; justify-content: center; font-size: 0.825rem; font-weight: 800; flex-shrink: 0;">1</span>
                        <span class="qc-kondisi-title-main">KONDISI FISIK RAW MATERIAL</span>
                    </div>
                    <div class="qc-kondisi-toggle">
                        <button type="button" class="qc-kondisi-toggle-btn ${statusRawMat === 'OK' ? 'active ok' : ''}" id="btn_kondisi_ok_${idx}" onclick="setKondisiRawMaterial(${idx}, 'OK')">
                            OK
                        </button>
                        <button type="button" class="qc-kondisi-toggle-btn ${statusRawMat === 'TDK_STD' ? 'active' : ''}" id="btn_kondisi_tdk_${idx}" onclick="setKondisiRawMaterial(${idx}, 'TDK_STD')">
                            TDK STD
                        </button>
                    </div>
                </div>

                <div class="qc-checklist-section-title">Checklist Karakteristik Fisik Batang Singkong:</div>

                <div class="qc-check-grid">
                    <!-- Kiri: Segar -->
                    <label class="qc-check-pill ${isSegar ? 'active' : ''}" id="pill_segar_${idx}">
                        <input type="checkbox" name="items[${idx}][kondisi_segar]" value="1" ${isSegar ? 'checked' : ''} onchange="onSingkongCheckChanged(${idx}, this, 'pill_segar_${idx}')">
                        <span class="qc-check-icon">
                            <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                        </span>
                        <span>SEGAR</span>
                    </label>

                    <!-- Kanan: Busuk -->
                    <label class="qc-check-pill is-danger ${isBusuk ? 'active' : ''}" id="pill_busuk_${idx}">
                        <input type="checkbox" name="items[${idx}][kondisi_busuk]" value="1" ${isBusuk ? 'checked' : ''} onchange="onSingkongCheckChanged(${idx}, this, 'pill_busuk_${idx}', true)">
                        <span class="qc-check-icon">
                            <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                        </span>
                        <span>BUSUK</span>
                    </label>

                    <!-- Kiri: Layu -->
                    <label class="qc-check-pill ${isLayu ? 'active' : ''}" id="pill_layu_${idx}">
                        <input type="checkbox" name="items[${idx}][kondisi_layu]" value="1" ${isLayu ? 'checked' : ''} onchange="onSingkongCheckChanged(${idx}, this, 'pill_layu_${idx}')">
                        <span class="qc-check-icon">
                            <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        </span>
                        <span>LAYU</span>
                    </label>

                    <!-- Kanan: Berjamur -->
                    <label class="qc-check-pill is-danger ${isBerjamur ? 'active' : ''}" id="pill_berjamur_${idx}">
                        <input type="checkbox" name="items[${idx}][kondisi_berjamur]" value="1" ${isBerjamur ? 'checked' : ''} onchange="onSingkongCheckChanged(${idx}, this, 'pill_berjamur_${idx}', true)">
                        <span class="qc-check-icon">
                            <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                        </span>
                        <span>BERJAMUR</span>
                    </label>

                    <!-- Kiri: Basah -->
                    <label class="qc-check-pill ${isBasah ? 'active' : ''}" id="pill_basah_${idx}">
                        <input type="checkbox" name="items[${idx}][kondisi_basah]" value="1" ${isBasah ? 'checked' : ''} onchange="onSingkongCheckChanged(${idx}, this, 'pill_basah_${idx}')">
                        <span class="qc-check-icon">
                            <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19.428 15.428a2 2 0 00-1.022-.547l-2.387-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z"/></svg>
                        </span>
                        <span>BASAH</span>
                    </label>

                    <!-- Kanan: Lembek -->
                    <label class="qc-check-pill is-danger ${isLembek ? 'active' : ''}" id="pill_lembek_${idx}">
                        <input type="checkbox" name="items[${idx}][kondisi_lembek]" value="1" ${isLembek ? 'checked' : ''} onchange="onSingkongCheckChanged(${idx}, this, 'pill_lembek_${idx}', true)">
                        <span class="qc-check-icon">
                            <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/></svg>
                        </span>
                        <span>LEMBEK</span>
                    </label>

                    <!-- Full Width: Kulit Terkelupas (Ringan) -->
                    <label class="qc-check-pill full-width ${isTerkelupas ? 'active' : ''}" id="pill_terkelupas_${idx}">
                        <div style="display: flex; align-items: center; gap: 0.55rem;">
                            <input type="checkbox" name="items[${idx}][kondisi_terkelupas]" value="1" ${isTerkelupas ? 'checked' : ''} onchange="onSingkongCheckChanged(${idx}, this, 'pill_terkelupas_${idx}')">
                            <span>KULIT TERKELUPAS (Ringan)</span>
                        </div>
                        <span class="qc-check-subtext">Normal bongkar muatan</span>
                    </label>
                </div>

                <!-- Uji Parameter Diameter Singkong Box -->
                <div class="qc-diameter-box">
                    <div class="qc-diameter-header">
                        <div class="qc-diameter-title">Uji Parameter Diameter Singkong:</div>
                        <div class="qc-diameter-sample" id="diameter_sample_label_${idx}">Sample 50 kg</div>
                    </div>
                    <table class="qc-diameter-table">
                        <thead>
                            <tr>
                                <th>PARAMETER</th>
                                <th class="col-center">STANDAR</th>
                                <th class="col-right">HASIL UJI</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td>
                                    <div class="qc-diameter-name">1. Diameter &lt; 4 cm</div>
                                    <div class="qc-diameter-desc">Ukuran terlalu kecil</div>
                                </td>
                                <td class="col-center">
                                    <span class="qc-diameter-std">Max 5.0%</span>
                                </td>
                                <td class="col-right">
                                    <div class="qc-diameter-input-wrap">
                                        <input type="number" step="0.1" min="0" max="100" inputmode="decimal" name="items[${idx}][diameter_kurang_4cm_persen]" id="diameter_kecil_${idx}" value="${diameterKecil}" class="qc-diameter-input font-mono" oninput="onDiameterChanged(${idx})">
                                        <span class="qc-diameter-unit">%</span>
                                    </div>
                                </td>
                            </tr>
                            <tr>
                                <td>
                                    <div class="qc-diameter-name">2. Diameter &ge; 4 cm</div>
                                    <div class="qc-diameter-desc">Ukuran standar pabrik</div>
                                </td>
                                <td class="col-center">
                                    <span class="qc-diameter-std">Min 95.0%</span>
                                </td>
                                <td class="col-right">
                                    <div class="qc-diameter-input-wrap">
                                        <input type="number" step="0.1" min="0" max="100" inputmode="decimal" name="items[${idx}][diameter_lebih_4cm_persen]" id="diameter_standar_${idx}" value="${diameterBesar}" class="qc-diameter-input font-mono" oninput="onDiameterChanged(${idx})" style="font-weight: 800; color: #15803d;">
                                        <span class="qc-diameter-unit">%</span>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                    <div class="qc-diameter-footer" id="diameter_status_footer_${idx}">
                        <span id="diameter_status_text_${idx}">Lolos Uji Diameter</span>
                        <span id="diameter_total_text_${idx}">Total: 100% Valid</span>
                    </div>
                </div>
            </div>

            <!-- 2. PENENTUAN GRADE MUTU SINGKONG -->
            <div style="background: #f8fafc; border: 1.5px solid #e2e8f0; border-radius: 10px; padding: 1rem; margin-bottom: 1.15rem;">
                <div class="qc-kondisi-header" style="margin-bottom: 0.85rem; display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 0.35rem;">
                    <div class="qc-kondisi-title-wrap" style="display: flex; align-items: center; gap: 0.5rem; flex-wrap: wrap;">
                        <span class="qc-kondisi-badge-num" style="width: 26px; height: 26px; border-radius: 50%; background: #f1f5f9; color: #0f172a; border: 1px solid #cbd5e1; display: inline-flex; align-items: center; justify-content: center; font-size: 0.825rem; font-weight: 800; flex-shrink: 0;">2</span>
                        <span class="qc-kondisi-title-main" style="white-space: normal;">PENENTUAN GRADE MUTU SINGKONG</span>
                    </div>
                    <span style="font-size: 0.72rem; color: #64748b; font-weight: 700;">Berdasarkan Hasil Uji Fisik &amp; Diameter</span>
                </div>

                <!-- Hidden input ID Bahan Baku -->
                <input type="hidden" name="items[${idx}][barang_id]" id="barang_select_${idx}" value="${effectiveBarangId}" data-nama="${selectedBarangNm}">

                <div style="margin-bottom: 0.5rem;">
                    <label class="form-label" style="font-size: 0.825rem; font-weight: 800; color: #0f172a; margin-bottom: 0.45rem; display: block;">
                        Grade Mutu Singkong <span style="color:#ef4444;">*</span>
                    </label>
                    <input type="hidden" name="items[${idx}][grade_cd]" id="grade_input_${idx}" value="${gradeCd}">
                    <div class="qc-grade-pills">
                        <button type="button" class="qc-grade-btn grade-a ${gradeCd === 'A' ? 'active' : ''}" id="btn_grade_a_${idx}" onclick="selectItemGrade(${idx}, 'A')">
                            <span class="qc-grade-dot green"></span>
                            <div class="qc-grade-text">
                                <div class="qc-grade-title">Grade A (Prima)</div>
                                <div class="qc-grade-sub">Kualitas Super / Siap Olah</div>
                            </div>
                        </button>
                        <button type="button" class="qc-grade-btn grade-b ${gradeCd === 'B' ? 'active' : ''}" id="btn_grade_b_${idx}" onclick="selectItemGrade(${idx}, 'B')">
                            <span class="qc-grade-dot yellow"></span>
                            <div class="qc-grade-text">
                                <div class="qc-grade-title">Grade B (Standar)</div>
                                <div class="qc-grade-sub">Kualitas Campur / Pantau Stok</div>
                            </div>
                        </button>
                    </div>
                </div>

                <div id="gradeB_warning_${idx}" style="display: ${gradeCd === 'B' ? 'block' : 'none'}; background: #ffffff; border: 1.5px solid #cbd5e1; border-left: 4px solid #d97706; border-radius: 8px; padding: 0.85rem 1rem; margin-top: 0.75rem;">
                    <div style="display: flex; align-items: center; justify-content: space-between; gap: 0.5rem; margin-bottom: 0.4rem; flex-wrap: wrap;">
                        <span style="display: flex; align-items: center; gap: 0.45rem; font-weight: 800; font-size: 0.825rem; color: #0f172a;">
                            <svg width="16" height="16" fill="none" stroke="#d97706" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                            <span>Peringatan: Singkong Grade B Terpilih</span>
                        </span>
                        <span style="font-size: 0.72rem; font-weight: 700; background: #f1f5f9; color: #475569; border: 1px solid #cbd5e1; padding: 2px 8px; border-radius: 4px;">
                            Stok Gudang: ${STOK_GRADE_B.toLocaleString('id-ID')} KG
                        </span>
                    </div>
                    <div style="font-size: 0.8rem; color: #475569; line-height: 1.45;">
                        Stok Grade B di gudang saat ini tercatat <strong>${STOK_GRADE_B.toLocaleString('id-ID')} KG</strong>. 
                        Jika kapasitas gudang untuk Grade B terbatas atau instruksi atasan mengharuskan pembatasan stok campur, segera konfirmasikan ke QC Supervisor atau lakukan penolakan kedatangan.
                    </div>
                    <div style="margin-top: 0.65rem; display: flex; gap: 0.5rem; flex-wrap: wrap;">
                        <button type="button" onclick="quickRejectGradeB(${idx})" style="background: #ffffff; color: #dc2626; border: 1px solid #fca5a5; font-size: 0.75rem; font-weight: 700; padding: 0.4rem 0.75rem; border-radius: 6px; cursor: pointer; transition: all 0.15s ease;" onmouseover="this.style.background='#fef2f2'" onmouseout="this.style.background='#ffffff'">
                            Tolak Truk Ini (Stok Grade B Penuh)
                        </button>
                        <button type="button" onclick="selectItemGrade(${idx}, 'A')" style="background: #ffffff; color: #334155; border: 1px solid #cbd5e1; font-size: 0.75rem; font-weight: 700; padding: 0.4rem 0.75rem; border-radius: 6px; cursor: pointer; transition: all 0.15s ease;" onmouseover="this.style.background='#f1f5f9'" onmouseout="this.style.background='#ffffff'">
                            Kembalikan ke Grade A
                        </button>
                    </div>
                </div>
            </div>

            <!-- 3. HASIL TIMBANGAN & REFRAKSI -->
            <div class="qc-timbangan-card">
                <div class="qc-kondisi-header">
                    <div class="qc-kondisi-title-wrap">
                        <span class="qc-kondisi-badge-num" style="width: 26px; height: 26px; border-radius: 50%; background: #f1f5f9; color: #0f172a; border: 1px solid #cbd5e1; display: inline-flex; align-items: center; justify-content: center; font-size: 0.825rem; font-weight: 800; flex-shrink: 0;">3</span>
                        <span class="qc-kondisi-title-main">HASIL TIMBANGAN &amp; REFRAKSI</span>
                    </div>
                    <span class="qc-badge-neutral">Satuan: KG</span>
                </div>

                <!-- BOX PANEL UTAMA TIMBANGAN & REFRAKSI -->
                <div class="qc-diameter-box" style="margin-top: 0; border: 1.5px solid #cbd5e1; border-radius: 10px;">
                    <div class="qc-diameter-header" style="background: #f8fafc; border-bottom: 1.5px solid #e2e8f0; padding: 0.75rem 1rem;">
                        <div style="display: flex; align-items: center; gap: 0.45rem;">
                            <span class="qc-diameter-title" style="font-size: 0.825rem; font-weight: 800; color: #0f172a;">Input Timbangan &amp; Analisa Sortir Lapangan</span>
                        </div>
                        <span class="qc-diameter-sample" style="color: #475569; background: #e2e8f0; padding: 2px 8px; border-radius: 6px; font-weight: 800; font-size: 0.7rem;">
                            Formula Otomatis
                        </span>
                    </div>

                    <div style="padding: 0.85rem 1rem; display: flex; flex-direction: column; gap: 0.75rem;">
                        <!-- BARIS 1: Timbangan Kotor (Gross) & Kadar Air -->
                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.75rem;">
                            <div style="background: #ffffff; border: 1.5px solid #cbd5e1; border-radius: 8px; padding: 0.75rem 0.85rem; display: flex; flex-direction: column; justify-content: space-between;">
                                <div>
                                    <label class="form-label" style="font-size: 0.775rem; font-weight: 800; color: #0f172a; margin-bottom: 0.35rem; display: block;">
                                        Timbangan Kotor (Gross) <span style="color:#ef4444;">*</span>
                                    </label>
                                    <div style="position: relative;">
                                        <input type="number" step="0.01" min="0.01" inputmode="decimal" name="items[${idx}][qty_timbang_gross]" id="gross_${idx}" value="${grossVal}" class="form-control font-mono" placeholder="0.00" required oninput="calculateCard(${idx})" style="font-weight: 900; font-size: 1.25rem; padding-right: 38px; color: #0f172a; background: #ffffff;">
                                        <span style="position: absolute; right: 10px; top: 10px; font-size: 0.75rem; color: #64748b; font-weight: 800;">KG</span>
                                    </div>
                                </div>
                                <div style="font-size: 0.68rem; color: #64748b; margin-top: 0.35rem;">Muatan truk saat timbang pabrik</div>
                            </div>

                            <div style="background: #ffffff; border: 1.5px solid #cbd5e1; border-radius: 8px; padding: 0.75rem 0.85rem; display: flex; flex-direction: column; justify-content: space-between;">
                                <div>
                                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.35rem;">
                                        <label class="form-label" style="font-size: 0.775rem; font-weight: 800; color: #0f172a; margin: 0;">
                                            Kadar Air (%)
                                        </label>
                                        <span style="font-size: 0.68rem; color: #475569; background: #f1f5f9; padding: 1px 6px; border-radius: 4px; font-weight: 700; border: 1px solid #e2e8f0;">Std &le;14%</span>
                                    </div>
                                    <div style="position: relative;">
                                        <input type="number" step="0.1" min="0" max="100" inputmode="decimal" name="items[${idx}][kadar_air_persen]" id="kadar_air_${idx}" value="${kadarAirVal}" class="form-control font-mono" placeholder="12.0" oninput="calculateCard(${idx})" style="font-weight: 900; font-size: 1.25rem; padding-right: 30px; color: #0f172a; background: #ffffff;">
                                        <span style="position: absolute; right: 10px; top: 10px; font-size: 0.75rem; color: #64748b; font-weight: 800;">%</span>
                                    </div>
                                </div>
                                <div style="font-size: 0.68rem; color: #64748b; margin-top: 0.35rem;">Hasil analisa oven / moisture lab</div>
                            </div>
                        </div>

                        <!-- BARIS 2: Refraksi Tanah & Afkir Reject -->
                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.75rem;">
                            <div style="background: #ffffff; border: 1.5px solid #cbd5e1; border-radius: 8px; padding: 0.75rem 0.85rem; display: flex; flex-direction: column; justify-content: space-between;">
                                <div>
                                    <label class="form-label" style="font-size: 0.775rem; font-weight: 800; color: #0f172a; margin-bottom: 0.35rem; display: block;">
                                        Refraksi Tanah / Kotoran
                                    </label>
                                    <div style="position: relative;">
                                        <input type="number" step="0.05" min="0" max="100" inputmode="decimal" name="items[${idx}][refraksi_persen]" id="refraksi_${idx}" value="${refraksiPersenVal}" class="form-control font-mono" placeholder="0.0" oninput="calculateCard(${idx})" style="font-weight: 900; font-size: 1.25rem; padding-right: 30px; color: #0f172a; background: #ffffff;">
                                        <span style="position: absolute; right: 10px; top: 10px; font-size: 0.75rem; color: #64748b; font-weight: 800;">%</span>
                                    </div>
                                </div>
                                <div style="display: flex; justify-content: space-between; font-size: 0.68rem; color: #64748b; margin-top: 0.35rem;">
                                    <span>Potongan:</span>
                                    <strong id="label_qty_refraksi_${idx}" class="font-mono" style="color: #b45309; font-weight: 800;">0.00 KG</strong>
                                </div>
                            </div>

                            <div style="background: #ffffff; border: 1.5px solid #cbd5e1; border-radius: 8px; padding: 0.75rem 0.85rem; display: flex; flex-direction: column; justify-content: space-between;">
                                <div>
                                    <label class="form-label" style="font-size: 0.775rem; font-weight: 800; color: #dc2626; margin-bottom: 0.35rem; display: block;">
                                        Afkir / Busuk (Reject)
                                    </label>
                                    <div style="position: relative;">
                                        <input type="number" step="0.01" min="0" inputmode="decimal" name="items[${idx}][qty_reject]" id="reject_${idx}" value="${rejectVal}" class="form-control font-mono" placeholder="0.00" oninput="calculateCard(${idx})" style="font-weight: 900; font-size: 1.25rem; padding-right: 38px; color: #dc2626; border-color: #cbd5e1; background: #ffffff;">
                                        <span style="position: absolute; right: 10px; top: 10px; font-size: 0.75rem; color: #64748b; font-weight: 800;">KG</span>
                                    </div>
                                </div>
                                <div style="font-size: 0.68rem; color: #dc2626; margin-top: 0.35rem; font-weight: 600;">Singkong afkir dibuang / tolak</div>
                            </div>
                        </div>
                    </div>

                    <!-- FOOTER STATUS BANNER: RINGKASAN NETTO GUDANG (CLEAN ENTERPRISE CONTAINER) -->
                    <div class="qc-diameter-footer" style="padding: 0.85rem 1rem; border-top: 1.5px solid #cbd5e1; background: #f8fafc; display: flex; justify-content: space-between; align-items: center; gap: 0.5rem; border-radius: 0 0 8px 8px;">
                        <div style="display: flex; flex-direction: column; gap: 2px;">
                            <div style="font-size: 0.75rem; font-weight: 800; color: #475569; text-transform: uppercase; letter-spacing: 0.04em;">
                                Netto Lolos Diterima Pabrik
                            </div>
                            <div style="font-size: 0.68rem; color: #64748b;">
                                Formula: Gross - Refraksi Tanah - Afkir
                            </div>
                        </div>
                        <div style="text-align: right;">
                            <strong id="label_netto_${idx}" class="font-mono" style="color: #0f172a; font-size: 1.45rem; font-weight: 900; letter-spacing: -0.02em; display: block; line-height: 1.1;">0.00 KG</strong>
                            <span style="font-size: 0.68rem; color: #64748b; font-weight: 700;">Masuk Stok Gudang</span>
                        </div>
                    </div>
                </div>
            </div>
        `;

        const container = document.getElementById('singkongContainer');
        if (container) container.appendChild(card);
        try {
            renderFryerParamsForCard(idx);
        } catch (e) {
            console.error('Error renderFryerParamsForCard in createItemCard:', e);
        }
        window.calculateCard(idx);

        if (effectiveBarangId && currentKomoditas === 'SINGKONG') {
            const chosenMat = materialsToUse.find(b => b.barang_id == effectiveBarangId) || RAW_MATERIALS.find(b => b.barang_id == effectiveBarangId);
            const namaEl = document.getElementById('namaJenisInput');
            if (namaEl && chosenMat && (idx === 0 || !namaEl.value || namaEl.value === 'Singkong Basah Curah')) {
                namaEl.value = chosenMat.barang_nm;
            }
        }
    };

    window.selectItemGrade = function (idx, grade) {
        const inputEl = document.getElementById(`grade_input_${idx}`);
        if (inputEl) inputEl.value = grade;

        const btnA = document.getElementById(`btn_grade_a_${idx}`);
        const btnB = document.getElementById(`btn_grade_b_${idx}`);
        if (btnA && btnB) {
            if (grade === 'A') {
                btnA.classList.add('active');
                btnB.classList.remove('active');
            } else {
                btnA.classList.remove('active');
                btnB.classList.add('active');
            }
        }
        window.onGradeChanged(idx, grade);
    };

    window.setKondisiRawMaterial = function (idx, status) {
        const inputEl = document.getElementById(`status_raw_material_${idx}`);
        if (inputEl) inputEl.value = status;

        const btnOk = document.getElementById(`btn_kondisi_ok_${idx}`);
        const btnTdk = document.getElementById(`btn_kondisi_tdk_${idx}`);
        if (btnOk && btnTdk) {
            if (status === 'OK') {
                btnOk.className = 'qc-kondisi-toggle-btn active ok';
                btnTdk.className = 'qc-kondisi-toggle-btn';
            } else {
                btnOk.className = 'qc-kondisi-toggle-btn';
                btnTdk.className = 'qc-kondisi-toggle-btn active tdk-std';
            }
        }
    };

    window.onSingkongCheckChanged = function (idx, el, pillId, isDanger) {
        const pill = document.getElementById(pillId);
        if (pill) {
            if (el.checked) {
                if (isDanger) {
                    pill.classList.add('active-danger');
                } else {
                    pill.classList.add('active-ok');
                }
            } else {
                pill.classList.remove('active-ok', 'active-danger');
            }
        }

        if (isDanger && el.checked) {
            window.setKondisiRawMaterial(idx, 'TDK_STD');
        }
    };

    window.onDiameterChanged = function (idx) {
        const kecilEl = document.getElementById(`diameter_kecil_${idx}`);
        const standarEl = document.getElementById(`diameter_standar_${idx}`);
        const footerEl = document.getElementById(`diameter_status_footer_${idx}`);
        const statusTextEl = document.getElementById(`diameter_status_text_${idx}`);
        const totalTextEl = document.getElementById(`diameter_total_text_${idx}`);

        if (!kecilEl || !standarEl) return;

        const valKecil = parseFloat(kecilEl.value) || 0;
        const valStandar = parseFloat(standarEl.value) || 0;
        const total = valKecil + valStandar;

        const isStandardOk = (valKecil <= 5.0) && (valStandar >= 95.0);
        const isTotalValid = Math.abs(total - 100) < 0.2;

        if (footerEl) {
            if (isStandardOk && isTotalValid) {
                footerEl.className = 'qc-diameter-footer';
                if (statusTextEl) statusTextEl.textContent = 'Lolos Standar Diameter';
                if (totalTextEl) totalTextEl.textContent = `Total: ${total.toFixed(1).replace('.0', '')}% Valid`;
            } else {
                footerEl.className = 'qc-diameter-footer is-warning';
                let reason = 'Menyimpang dari Standar';
                if (valKecil > 5.0) reason = `Diameter < 4cm Tinggi (${valKecil}%)`;
                else if (valStandar < 95.0) reason = `Diameter ≥ 4cm Rendah (${valStandar}%)`;
                else if (!isTotalValid) reason = `Total Persentase (${total.toFixed(1)}%) ≠ 100%`;

                if (statusTextEl) statusTextEl.textContent = reason;
                if (totalTextEl) totalTextEl.textContent = `Total: ${total.toFixed(1)}%`;
            }
        }
    };

    window.onGradeChanged = function (idx, val) {
        const warnEl = document.getElementById(`gradeB_warning_${idx}`);
        if (warnEl) {
            warnEl.style.display = (val === 'B') ? 'block' : 'none';
        }
        if (val === 'B' && STOK_GRADE_B > 1000) {
            window.showQcToast('Stok Grade B Tinggi', `Stok Grade B di gudang saat ini ${STOK_GRADE_B.toLocaleString('id-ID')} KG. Periksa kapasitas gudang sebelum menerima.`, warnEl, 2, true);
        }
    };

    window.quickRejectGradeB = function (idx) {
        const radioTolak = document.getElementById('radioTolak');
        if (radioTolak) {
            radioTolak.checked = true;
            window.onKesimpulanChange('TOLAK');
        }
        const commentEl = document.querySelector('textarea[name="catatan_umum"]');
        if (commentEl) {
            const rejectMsg = `[TOLAK TOTAL] Kedatangan Singkong Grade B ditolak karena stok Grade B di gudang sudah penuh/menumpuk (${STOK_GRADE_B.toLocaleString('id-ID')} KG).`;
            if (!commentEl.value.includes('[TOLAK TOTAL]')) {
                commentEl.value = (commentEl.value ? commentEl.value + "\n" : '') + rejectMsg;
            }
        }
        window.showQcToast('Keputusan Dialihkan ke Tolak', 'Status QC diubah menjadi TOLAK TOTAL karena kapasitas Grade B penuh.', null, 3, true);
        window.switchQcTab(3);
    };

    window.renderFryerParamsForCard = function (idx) {
        try {
            let container = document.getElementById('fryerParamsContainer');
            if (!container) return;
            let block = document.getElementById(`fryer_block_${idx}`);
            if (!block) {
                block = document.createElement('div');
                block.id = `fryer_block_${idx}`;
                block.className = 'fryer-param-card';
                block.style.cssText = 'display: flex; flex-direction: column; gap: 0.85rem;';
                container.appendChild(block);
            }

            const sel = document.getElementById(`barang_select_${idx}`);
            let barangNm = 'Item Singkong';
            if (sel) {
                if (sel.selectedOptions && sel.selectedOptions.length > 0) {
                    barangNm = sel.selectedOptions[0].text;
                } else if (sel.getAttribute('data-nama')) {
                    barangNm = sel.getAttribute('data-nama');
                } else if (sel.value) {
                    const found = RAW_MATERIALS.find(b => b.barang_id == sel.value);
                    if (found) barangNm = found.barang_nm;
                }
            }

            const editData = (idx === 0 && window.qcConfig?.editQcItem) ? window.qcConfig.editQcItem : {};
            const rasaVal = editData.fryer_rasa || 'TIDAK_PAHIT';
            const teksturVal = editData.fryer_tekstur || 'RENYAH';
            const penampakanVal = editData.fryer_penampakan || 'TIDAK_OILSOAKED';
            const breakageVal = editData.defect_breakage_persen !== undefined ? editData.defect_breakage_persen : '1.2';
            const clusterVal = editData.defect_cluster_persen !== undefined ? editData.defect_cluster_persen : '0.8';
            const foldoverVal = editData.defect_foldover_persen !== undefined ? editData.defect_foldover_persen : '1.5';
            const oilsoakedVal = editData.defect_oilsoaked_persen !== undefined ? editData.defect_oilsoaked_persen : '0.9';
            const gambosVal = editData.defect_gambos_persen !== undefined ? editData.defect_gambos_persen : '0.4';

        block.innerHTML = `
            <!-- 1. PARAMETER RASA (Standar: Tidak Pahit) -->
            <div class="qc-fryer-group">
                <input type="hidden" name="items[${idx}][fryer_rasa]" id="fryer_rasa_${idx}" value="${rasaVal}">
                <div class="qc-fryer-group-header">
                    <div class="qc-fryer-label-wrap">
                        <span class="qc-fryer-accent-bar"></span>
                        <span class="qc-fryer-heading">RASA</span>
                    </div>
                    <span class="qc-fryer-std-badge">Standar: Tidak Pahit</span>
                </div>
                <div class="qc-fryer-pills">
                    <button type="button" class="qc-fryer-btn ${rasaVal === 'TIDAK_PAHIT' ? 'active pass' : ''}" id="btn_rasa_tidak_${idx}" onclick="setFryerRasa(${idx}, 'TIDAK_PAHIT')">
                        <span class="qc-fryer-btn-title">Tidak Pahit</span>
                        <span class="qc-fryer-btn-sub">Lolos</span>
                    </button>
                    <button type="button" class="qc-fryer-btn ${rasaVal === 'AGAK_PAHIT' ? 'active warning' : ''}" id="btn_rasa_agak_${idx}" onclick="setFryerRasa(${idx}, 'AGAK_PAHIT')">
                        <span class="qc-fryer-btn-title">Agak Pahit</span>
                        <span class="qc-fryer-btn-sub">Peringatan</span>
                    </button>
                    <button type="button" class="qc-fryer-btn ${rasaVal === 'PAHIT' ? 'active danger' : ''}" id="btn_rasa_pahit_${idx}" onclick="setFryerRasa(${idx}, 'PAHIT')">
                        <span class="qc-fryer-btn-title">Pahit</span>
                        <span class="qc-fryer-btn-sub">Gagal</span>
                    </button>
                </div>
            </div>

            <!-- 2. PARAMETER TEKSTUR (Standar: Renyah) -->
            <div class="qc-fryer-group">
                <input type="hidden" name="items[${idx}][fryer_tekstur]" id="fryer_tekstur_${idx}" value="${teksturVal}">
                <div class="qc-fryer-group-header">
                    <div class="qc-fryer-label-wrap">
                        <span class="qc-fryer-accent-bar"></span>
                        <span class="qc-fryer-heading">TEKSTUR</span>
                    </div>
                    <span class="qc-fryer-std-badge">Standar: Renyah</span>
                </div>
                <div class="qc-fryer-pills">
                    <button type="button" class="qc-fryer-btn ${teksturVal === 'RENYAH' ? 'active pass' : ''}" id="btn_tekstur_renyah_${idx}" onclick="setFryerTekstur(${idx}, 'RENYAH')">
                        <span class="qc-fryer-btn-title">Renyah</span>
                        <span class="qc-fryer-btn-sub">Lolos</span>
                    </button>
                    <button type="button" class="qc-fryer-btn ${teksturVal === 'KERAS' ? 'active warning' : ''}" id="btn_tekstur_keras_${idx}" onclick="setFryerTekstur(${idx}, 'KERAS')">
                        <span class="qc-fryer-btn-title">Keras</span>
                        <span class="qc-fryer-btn-sub">Keras/Ulet</span>
                    </button>
                    <button type="button" class="qc-fryer-btn ${teksturVal === 'LEMBEK' ? 'active danger' : ''}" id="btn_tekstur_lembek_${idx}" onclick="setFryerTekstur(${idx}, 'LEMBEK')">
                        <span class="qc-fryer-btn-title">Lembek</span>
                        <span class="qc-fryer-btn-sub">Bantat</span>
                    </button>
                </div>
            </div>

            <!-- 3. PARAMETER PENAMPAKAN (Standar: Tidak Oilsoaked) -->
            <div class="qc-fryer-group">
                <input type="hidden" name="items[${idx}][fryer_penampakan]" id="fryer_penampakan_${idx}" value="${penampakanVal}">
                <div class="qc-fryer-group-header">
                    <div class="qc-fryer-label-wrap">
                        <span class="qc-fryer-accent-bar"></span>
                        <span class="qc-fryer-heading">PENAMPAKAN</span>
                    </div>
                    <span class="qc-fryer-std-badge">Standar: Tidak Oilsoaked</span>
                </div>
                <div class="qc-fryer-pills">
                    <button type="button" class="qc-fryer-btn ${penampakanVal === 'TIDAK_OILSOAKED' ? 'active pass' : ''}" id="btn_penampakan_bersih_${idx}" onclick="setFryerPenampakan(${idx}, 'TIDAK_OILSOAKED')">
                        <span class="qc-fryer-btn-title">Tidak Oilsoaked</span>
                        <span class="qc-fryer-btn-sub">Lolos</span>
                    </button>
                    <button type="button" class="qc-fryer-btn ${penampakanVal === 'AGAK_GELAP' ? 'active warning' : ''}" id="btn_penampakan_gelap_${idx}" onclick="setFryerPenampakan(${idx}, 'AGAK_GELAP')">
                        <span class="qc-fryer-btn-title">Agak Gelap</span>
                        <span class="qc-fryer-btn-sub">Kecokelatan</span>
                    </button>
                    <button type="button" class="qc-fryer-btn ${penampakanVal === 'OILSOAKED' ? 'active danger' : ''}" id="btn_penampakan_oil_${idx}" onclick="setFryerPenampakan(${idx}, 'OILSOAKED')">
                        <span class="qc-fryer-btn-title">Oilsoaked</span>
                        <span class="qc-fryer-btn-sub">Berminyak</span>
                    </button>
                </div>
            </div>

            <!-- Hidden input berat keripik jika dibutuhkan backend -->
            <input type="hidden" name="items[${idx}][berat_keripik_kg]" id="berat_keripik_${idx}" value="0">

            <!-- 4. DEFECT FRYING ANALYSIS (%) -->
            <div class="qc-defect-box">
                <div class="qc-defect-header">
                    <div>
                        <div class="qc-defect-title">DEFECT FRYING ANALYSIS (%)</div>
                        <div class="qc-defect-sub">Persentase cacat penggorengan per sampel uji</div>
                    </div>
                    <span class="qc-defect-total-badge font-mono" id="defect_total_badge_${idx}">Total: 4.8%</span>
                </div>

                <div class="qc-defect-grid">
                    <div class="qc-defect-item">
                        <label class="qc-defect-label">Breakage (Remuk)</label>
                        <div class="input-suffix-wrap">
                            <input type="number" step="0.1" min="0" max="100" inputmode="decimal" name="items[${idx}][defect_breakage_persen]" id="defect_breakage_${idx}" value="${breakageVal}" class="form-control font-mono" oninput="onDefectFryingChanged(${idx})" style="font-weight: 800; text-align: right;">
                            <span class="input-suffix-text">%</span>
                        </div>
                    </div>
                    <div class="qc-defect-item">
                        <label class="qc-defect-label">Cluster (Nempel)</label>
                        <div class="input-suffix-wrap">
                            <input type="number" step="0.1" min="0" max="100" inputmode="decimal" name="items[${idx}][defect_cluster_persen]" id="defect_cluster_${idx}" value="${clusterVal}" class="form-control font-mono" oninput="onDefectFryingChanged(${idx})" style="font-weight: 800; text-align: right;">
                            <span class="input-suffix-text">%</span>
                        </div>
                    </div>
                    <div class="qc-defect-item">
                        <label class="qc-defect-label">Foldover (Terlipat)</label>
                        <div class="input-suffix-wrap">
                            <input type="number" step="0.1" min="0" max="100" inputmode="decimal" name="items[${idx}][defect_foldover_persen]" id="defect_foldover_${idx}" value="${foldoverVal}" class="form-control font-mono" oninput="onDefectFryingChanged(${idx})" style="font-weight: 800; text-align: right;">
                            <span class="input-suffix-text">%</span>
                        </div>
                    </div>
                    <div class="qc-defect-item">
                        <label class="qc-defect-label">Oilsoaked</label>
                        <div class="input-suffix-wrap">
                            <input type="number" step="0.1" min="0" max="100" inputmode="decimal" name="items[${idx}][defect_oilsoaked_persen]" id="defect_oilsoaked_${idx}" value="${oilsoakedVal}" class="form-control font-mono" oninput="onDefectFryingChanged(${idx})" style="font-weight: 800; text-align: right;">
                            <span class="input-suffix-text">%</span>
                        </div>
                    </div>
                </div>

                <div class="qc-defect-full">
                    <div>
                        <div class="qc-defect-label">Gambos / Overcooked (%)</div>
                        <div class="qc-defect-sub">Tekstur spon tidak padat / terlalu matang</div>
                    </div>
                    <div class="input-suffix-wrap" style="max-width: 140px;">
                        <input type="number" step="0.1" min="0" max="100" inputmode="decimal" name="items[${idx}][defect_gambos_persen]" id="defect_gambos_${idx}" value="${gambosVal}" class="form-control font-mono" oninput="onDefectFryingChanged(${idx})" style="font-weight: 800; text-align: right;">
                        <span class="input-suffix-text">%</span>
                    </div>
                </div>
            </div>
        `;

        window.calculateRendemen(idx);
        window.onDefectFryingChanged(idx);
        } catch (err) {
            console.error('Error render fryer:', err);
        }
    };

    window.calculateRendemen = function (idx) {
        // Blok rendemen telah dihapus sesuai permintaan pengguna
        const inputSample = document.getElementById('inputJumlahSampleKg');
        const sampleKg = parseFloat(inputSample ? inputSample.value : 7.0) || 7.0;
        const keripikInput = document.getElementById(`berat_keripik_${idx}`);
        const keripikKg = parseFloat(keripikInput ? keripikInput.value : 0) || 0;

        let rendemen = 0;
        if (sampleKg > 0) {
            rendemen = (keripikKg / sampleKg) * 100;
        }

        const valEl = document.getElementById(`rendemen_val_${idx}`);
        if (valEl) {
            valEl.innerText = `${rendemen.toFixed(2)}%`;
        }
    };

    window.onItemBarangChanged = function (idx) {
        renderFryerParamsForCard(idx);
        window.calculateCard(idx);

        const sel = document.getElementById(`barang_select_${idx}`);
        if (sel) {
            const opt = sel.selectedOptions ? sel.selectedOptions[0] : null;
            const matNama = opt?.getAttribute('data-nama') || (opt?.text?.split(' - ')[1]?.split(' (')[0]) || sel.getAttribute('data-nama') || sel.dataset?.nama || '';
            const namaEl = document.getElementById('namaJenisInput');
            if (namaEl && matNama) {
                namaEl.value = matNama.trim();
            }
        }
    };

    window.removeItemCard = function (idx) {
        const card = document.getElementById(`item_card_${idx}`);
        if (card) {
            card.remove();
            const block = document.getElementById(`fryer_block_${idx}`);
            if (block) block.remove();
            window.calculateAll();
        }
    };

    window.addItemRow = function () {
        window.createItemCard();
    };

    window.calculateCard = function (idx) {
        const grossInput = document.getElementById(`gross_${idx}`);
        const refraksiInput = document.getElementById(`refraksi_${idx}`);
        const rejectInput = document.getElementById(`reject_${idx}`);
        const labelRefraksi = document.getElementById(`label_qty_refraksi_${idx}`);
        const labelNetto = document.getElementById(`label_netto_${idx}`);

        if (!grossInput) return;

        const gross = parseFloat(grossInput.value) || 0;
        const refraksiPersen = parseFloat(refraksiInput ? refraksiInput.value : 0) || 0;
        const reject = parseFloat(rejectInput ? rejectInput.value : 0) || 0;

        const qtyRefraksi = (gross * (refraksiPersen / 100));
        const netto = Math.max(0, gross - qtyRefraksi - reject);

        if (labelRefraksi) labelRefraksi.innerText = `${qtyRefraksi.toFixed(2)} KG`;
        if (labelNetto) labelNetto.innerText = `${netto.toFixed(2)} KG`;

        if (currentKomoditas === 'SINGKONG' && idx === 0) {
            const inputPabrik = document.getElementById('inputJumlahPabrik');
            if (inputPabrik && gross > 0 && document.activeElement === grossInput) {
                inputPabrik.value = gross;
            }
        }

        window.calculateAll();
    };

    window.calculateAll = function () {
        let totalGross = 0;
        let totalRefraksi = 0;
        let totalReject = 0;
        let totalNetto = 0;

        const cards = document.querySelectorAll('.qc-item-card');
        if (cards.length > 0) {
            cards.forEach(card => {
                const grossInput = card.querySelector('input[id^="gross_"]');
                const refraksiInput = card.querySelector('input[id^="refraksi_"]');
                const rejectInput = card.querySelector('input[id^="reject_"]');

                if (grossInput) {
                    const gross = parseFloat(grossInput.value) || 0;
                    const refraksiPersen = parseFloat(refraksiInput ? refraksiInput.value : 0) || 0;
                    const reject = parseFloat(rejectInput ? rejectInput.value : 0) || 0;

                    const qtyRefraksi = (gross * (refraksiPersen / 100));
                    const netto = Math.max(0, gross - qtyRefraksi - reject);

                    totalGross += gross;
                    totalRefraksi += qtyRefraksi;
                    totalReject += reject;
                    totalNetto += netto;
                }
            });
        } else {
            const gross0 = document.getElementById('gross_0');
            if (gross0) {
                const gross = parseFloat(gross0.value) || 0;
                const refraksi = parseFloat(document.getElementById('refraksi_0')?.value) || 0;
                const reject = parseFloat(document.getElementById('reject_0')?.value) || 0;
                const qtyRefraksi = (gross * (refraksi / 100));
                const netto = Math.max(0, gross - qtyRefraksi - reject);
                totalGross += gross;
                totalRefraksi += qtyRefraksi;
                totalReject += reject;
                totalNetto += netto;
            }
        }

        const kesimpulanVal = document.getElementById('inputKesimpulanQc')?.value || document.querySelector('input[name="kesimpulan_qc"]:checked')?.value || 'TERIMA';
        const isTolakTotal = (kesimpulanVal === 'TOLAK');

        const sumGross = document.getElementById('summaryGross');
        const sumRef = document.getElementById('summaryRefraksi');
        const sumRej = document.getElementById('summaryReject');
        const sumNet = document.getElementById('summaryNetto');

        const inputQtyTerima = document.getElementById('inputQtyTerima');
        const inputQtyTolak = document.getElementById('inputQtyTolak');

        if (isTolakTotal) {
            if (sumGross) sumGross.innerText = `${totalGross.toLocaleString('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 })} KG`;
            if (sumRef) sumRef.innerText = `- 0.00 KG`;
            if (sumRej) sumRej.innerText = `- ${totalGross.toLocaleString('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 })} KG`;
            if (sumNet) {
                sumNet.innerText = `0.00 KG (DITOLAK)`;
                sumNet.style.color = '#dc2626';
            }
            if (inputQtyTerima) inputQtyTerima.value = 0;
            if (inputQtyTolak) inputQtyTolak.value = parseFloat(totalGross.toFixed(2));
        } else {
            if (sumGross) sumGross.innerText = `${totalGross.toLocaleString('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 })} KG`;
            if (sumRef) sumRef.innerText = `- ${totalRefraksi.toLocaleString('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 })} KG`;
            if (sumRej) sumRej.innerText = `- ${totalReject.toLocaleString('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 })} KG`;
            if (sumNet) {
                sumNet.innerText = `${totalNetto.toLocaleString('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 })} KG`;
                sumNet.style.color = '#15803d';
            }
            if (inputQtyTerima) inputQtyTerima.value = parseFloat(totalNetto.toFixed(2));
            if (inputQtyTolak) inputQtyTolak.value = parseFloat(totalReject.toFixed(2));
        }

        const subcardNetto = document.getElementById('labelSubcardNetto');
        if (subcardNetto) {
            subcardNetto.innerText = `Netto: ${totalNetto.toLocaleString('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 })} KG`;
        }

        // Akumulasi Pengujian 1 + Pengujian 2 (jika Pengujian 2)
        const bannerAkumulasi = document.getElementById('bannerAkumulasiPengujian2');
        if (bannerAkumulasi) {
            const isTahap2 = (document.getElementById('tahapUjiInput')?.value === 'PENGUJIAN_2' || window.currentTahapUji === 2);
            const p1Netto = parseFloat(window.currentP1Netto) || 0;
            if (isTahap2 && p1Netto > 0) {
                bannerAkumulasi.style.display = 'block';
                const lblP1 = document.getElementById('lblAkumulasiNettoUji1');
                const lblP2 = document.getElementById('lblAkumulasiNettoUji2');
                const lblTot = document.getElementById('lblAkumulasiNettoTotal');
                const nettoUji2 = isTolakTotal ? 0 : totalNetto;
                if (lblP1) lblP1.innerText = `${p1Netto.toLocaleString('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 })} KG`;
                if (lblP2) lblP2.innerText = `${totalNetto.toLocaleString('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 })} KG`;
                if (lblTot) lblTot.innerText = `${(p1Netto + nettoUji2).toLocaleString('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 })} KG`;
            } else {
                bannerAkumulasi.style.display = 'none';
            }
        }
    };

    window.setCurrentDateTime = function () {
        const now = new Date();
        const year = now.getFullYear();
        const month = String(now.getMonth() + 1).padStart(2, '0');
        const day = String(now.getDate()).padStart(2, '0');
        const hours = String(now.getHours()).padStart(2, '0');
        const minutes = String(now.getMinutes()).padStart(2, '0');
        const formatted = `${year}-${month}-${day}T${hours}:${minutes}`;

        const inputTgl = document.getElementById('inputTglDatang');
        if (inputTgl) inputTgl.value = formatted;
        const textBar = document.getElementById('textInspectionBarTime');
        if (textBar) {
            const months = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
            textBar.innerText = `${day} ${months[now.getMonth()]} ${year} • ${hours}:${minutes} WIB`;
        }
    };

    window.onSingkongBarangChanged = function (select) {
        if (!select) return;
        const opt = select.options[select.selectedIndex];
        const barangId = select.value;
        const barangNm = opt ? (opt.getAttribute('data-nama') || opt.text) : '';
        
        const bSelect0 = document.getElementById('barang_select_0');
        if (bSelect0) {
            bSelect0.value = barangId;
            bSelect0.setAttribute('data-nama', barangNm);
        }
        
        const namaJenis = document.getElementById('namaJenisInput');
        if (namaJenis && (!namaJenis.value || namaJenis.value === 'Singkong Basah Curah')) {
            namaJenis.value = barangNm;
        }
    };

    // 14. Pemilihan PO & Auto-fill Komoditas
    window.onPoSelected = function (select) {
        const poId = select.value;
        if (!poId || !PO_LIST[poId]) {
            if (typeof window.renderSingkongPoItemsCards === 'function') {
                window.renderSingkongPoItemsCards([], null);
            }
            return;
        }

        const po = PO_LIST[poId];
        if (po.supplier_id) {
            const sSelect = document.getElementById('supplierSelect');
            if (sSelect) {
                window.setSupplierCategoryFilter('ALL');
                sSelect.value = po.supplier_id;
                window.onSupplierSelected(sSelect);
            }
        }
        if (po.gudang_id) {
            const gSelect = document.getElementById('gudangSelect');
            if (gSelect) gSelect.value = po.gudang_id;
        }

        if (po.items && po.items.length > 0) {
            const firstItemNm = (po.items[0].barang_nm || '').toLowerCase();
            const firstItemBarangNm = po.items[0].barang_nm || '';
            const namaEl = document.getElementById('namaJenisInput');

            if (firstItemNm.includes('minyak')) {
                window.selectKomoditas('MINYAK');
                const mSelect = document.getElementById('minyakBarangSelect');
                if (mSelect) {
                    mSelect.value = po.items[0].barang_id;
                    window.syncNamaRmFromSelect(mSelect);
                }
                const qty = po.items[0].sisa_qty > 0 ? po.items[0].sisa_qty : po.items[0].pesan_qty;
                const inSJ = document.getElementById('inputJumlahSJ');
                const inPabrik = document.getElementById('inputJumlahPabrik');
                const mGross = document.getElementById('minyakQtyGross');
                if (inSJ) inSJ.value = qty;
                if (inPabrik) inPabrik.value = qty;
                if (mGross) mGross.value = qty;
            } else if (firstItemNm.includes('karton') || firstItemNm.includes('dus') || firstItemNm.includes('box')) {
                window.selectKomoditas('KARTON');
                const kSelect = document.getElementById('kartonBarangSelect');
                if (kSelect) {
                    kSelect.value = po.items[0].barang_id;
                    window.syncNamaRmFromSelect(kSelect);
                }
                const qty = po.items[0].sisa_qty > 0 ? po.items[0].sisa_qty : po.items[0].pesan_qty;
                const inSJ = document.getElementById('inputJumlahSJ');
                const inPabrik = document.getElementById('inputJumlahPabrik');
                const kGross = document.getElementById('kartonQtyGross');
                if (inSJ) inSJ.value = qty;
                if (inPabrik) inPabrik.value = qty;
                if (kGross) kGross.value = qty;
            } else if (firstItemNm.includes('plastik') || firstItemNm.includes('kemasan') || firstItemNm.includes('opp') || firstItemNm.includes('pp')) {
                window.selectKomoditas('PLASTIK');
                const pSelect = document.getElementById('plastikBarangSelect');
                if (pSelect) {
                    pSelect.value = po.items[0].barang_id;
                    window.syncNamaRmFromSelect(pSelect);
                }
                const qty = po.items[0].sisa_qty > 0 ? po.items[0].sisa_qty : po.items[0].pesan_qty;
                const inSJ = document.getElementById('inputJumlahSJ');
                const inPabrik = document.getElementById('inputJumlahPabrik');
                const pGross = document.getElementById('plastikQtyGross');
                if (inSJ) inSJ.value = qty;
                if (inPabrik) inPabrik.value = qty;
                if (pGross) pGross.value = qty;
            } else if (firstItemNm.includes('msg') || firstItemNm.includes('micin') || firstItemNm.includes('glutamat')) {
                window.selectKomoditas('MSG');
                const bpSelect = document.getElementById('bpBarangSelect');
                if (bpSelect) {
                    bpSelect.value = po.items[0].barang_id;
                    window.syncNamaRmFromSelect(bpSelect);
                }
                const qty = po.items[0].sisa_qty > 0 ? po.items[0].sisa_qty : po.items[0].pesan_qty;
                const inSJ = document.getElementById('inputJumlahSJ');
                const inPabrik = document.getElementById('inputJumlahPabrik');
                const bpGross = document.getElementById('bpQtyGross');
                if (inSJ) inSJ.value = qty;
                if (inPabrik) inPabrik.value = qty;
                if (bpGross) bpGross.value = qty;
            } else if (firstItemNm.includes('garam') || firstItemNm.includes('salt')) {
                window.selectKomoditas('GARAM');
                const bpSelect = document.getElementById('bpBarangSelect');
                if (bpSelect) {
                    bpSelect.value = po.items[0].barang_id;
                    window.syncNamaRmFromSelect(bpSelect);
                }
                const qty = po.items[0].sisa_qty > 0 ? po.items[0].sisa_qty : po.items[0].pesan_qty;
                const inSJ = document.getElementById('inputJumlahSJ');
                const inPabrik = document.getElementById('inputJumlahPabrik');
                const bpGross = document.getElementById('bpQtyGross');
                if (inSJ) inSJ.value = qty;
                if (inPabrik) inPabrik.value = qty;
                if (bpGross) bpGross.value = qty;
            } else if (firstItemNm.includes('perenyah') || firstItemNm.includes('stpp')) {
                window.selectKomoditas('PERENYAH');
                const bpSelect = document.getElementById('bpBarangSelect');
                if (bpSelect) {
                    bpSelect.value = po.items[0].barang_id;
                    window.syncNamaRmFromSelect(bpSelect);
                }
                const qty = po.items[0].sisa_qty > 0 ? po.items[0].sisa_qty : po.items[0].pesan_qty;
                const inSJ = document.getElementById('inputJumlahSJ');
                const inPabrik = document.getElementById('inputJumlahPabrik');
                const bpGross = document.getElementById('bpQtyGross');
                if (inSJ) inSJ.value = qty;
                if (inPabrik) inPabrik.value = qty;
                if (bpGross) bpGross.value = qty;
            } else if (firstItemNm.includes('bumbu') || firstItemNm.includes('balado') || firstItemNm.includes('seasoning') || firstItemNm.includes('keju')) {
                window.selectKomoditas('BUMBU');
                const bpSelect = document.getElementById('bpBarangSelect');
                if (bpSelect) {
                    bpSelect.value = po.items[0].barang_id;
                    window.syncNamaRmFromSelect(bpSelect);
                }
                const qty = po.items[0].sisa_qty > 0 ? po.items[0].sisa_qty : po.items[0].pesan_qty;
                const inSJ = document.getElementById('inputJumlahSJ');
                const inPabrik = document.getElementById('inputJumlahPabrik');
                const bpGross = document.getElementById('bpQtyGross');
                if (inSJ) inSJ.value = qty;
                if (inPabrik) inPabrik.value = qty;
                if (bpGross) bpGross.value = qty;
            } else {
                window.selectKomoditas('SINGKONG');
                const sContainer = document.getElementById('singkongContainer');
                const fContainer = document.getElementById('fryerParamsContainer');
                if (sContainer) sContainer.innerHTML = '';
                if (fContainer) fContainer.innerHTML = '';
                itemIndex = 0;

                // Singkong Pengujian 1: Prioritaskan varian singkong yang BELUM selesai diuji QC!
                let it = (po.items && po.items.length > 0)
                    ? (po.items.find(item => !item.is_selesai_qc && (typeof item.sisa_belum_qc === 'undefined' || item.sisa_belum_qc > 0)) || po.items[0])
                    : null;
                const sisaGross = it ? ((typeof it.sisa_belum_qc !== 'undefined' && it.sisa_belum_qc > 0) ? it.sisa_belum_qc : (it.sisa_qty > 0 ? it.sisa_qty : it.pesan_qty)) : 0;

                if (it) {
                    window.createItemCard({
                        podtl_id: it.podtl_id,
                        barang_id: it.barang_id,
                        gross: sisaGross,
                        kadar_air: '12.0',
                        refraksi_persen: '0.0',
                        reject: '0',
                    });
                } else {
                    window.createItemCard();
                }

                if (typeof window.renderSingkongPoItemsCards === 'function') {
                    window.renderSingkongPoItemsCards(po.items, it ? it.podtl_id : null);
                }
            }

            if (namaEl && firstItemBarangNm) {
                namaEl.value = firstItemBarangNm;
            }
        }

        if (select) {
            select.value = poId;
        }
    };

    // 15. Form Submit Event Listener
    const qcForm = document.getElementById('qcForm');
    if (qcForm) {
        qcForm.addEventListener('submit', function (e) {
            if (isSubmitting) {
                e.preventDefault();
                return false;
            }

            if (!validateFormQc1()) {
                e.preventDefault();
                return false;
            }

            prepareCommoditySubmission();
            const statUji = document.getElementById('statusUjiGorengInput');
            const tahapUji = document.getElementById('tahapUjiInput');
            if (statUji) statUji.value = 'SELESAI';
            if (tahapUji && !tahapUji.value) {
                tahapUji.value = 'PENGUJIAN_1';
            }

            try {
                sessionStorage.removeItem('qc_active_tab');
                sessionStorage.removeItem('qc_singkong_tahap');
            } catch (e) {}

            const isTolak = document.querySelector('input[name="kesimpulan_qc"]:checked')?.value === 'TOLAK';
            const isEditMode = !!window.qcConfig?.isEdit;
            showSubmitLoading(isEditMode ? 'Menyimpan Koreksi Hasil QC...' : (isTolak ? 'Menyimpan Keputusan Penolakan...' : 'Menyimpan Pengujian I & Menyiapkan Gudang...'));
        });
    }

    // 16. Inisialisasi Saat Halaman Selesai Dimuat
    document.addEventListener('DOMContentLoaded', function () {
        const urlParams = new URLSearchParams(window.location.search);
        let defTahap = config.defaultTahap || 'PENGUJIAN_1';
        if (urlParams.get('tahap') === '2') {
            defTahap = 'PENGUJIAN_2';
        } else if (urlParams.get('tahap') === '1') {
            defTahap = 'PENGUJIAN_1';
        } else {
            const savedTahap = sessionStorage.getItem('qc_singkong_tahap');
            if (savedTahap) defTahap = savedTahap;
        }
        window.selectTahapUji(defTahap);

        const initKomoditas = config.initialKomoditas || 'SINGKONG';
        window.selectKomoditas(initKomoditas);

        // Pulihkan tab aktif terakhir agar saat refresh tidak kembali paksa ke Tab 1
        let activeTab = 1;
        const hashMatch = window.location.hash.match(/tab(\d+)/);
        if (hashMatch) {
            activeTab = parseInt(hashMatch[1], 10);
        } else {
            const savedTab = sessionStorage.getItem('qc_active_tab');
            if (savedTab) activeTab = parseInt(savedTab, 10);
        }
        window.switchQcTab(activeTab || 1);

        const sampleKgEl = document.getElementById('inputJumlahSampleKg');
        if (sampleKgEl) {
            sampleKgEl.addEventListener('input', function () {
                if (typeof window.calculateRendemen === 'function') {
                    window.calculateRendemen(0);
                }
            });
        }

        if (initKomoditas === 'SINGKONG') {
            const sContainer = document.getElementById('singkongContainer');
            const hasCard = sContainer && sContainer.querySelectorAll('.qc-item-card').length > 0;

            if (config.isEdit && config.editQcItem) {
                if (!hasCard) {
                    window.createItemCard(config.editQcItem);
                }
                const poSelect = document.getElementById('poSelect');
                if (poSelect && poSelect.value) {
                    const poList = window.qcConfig?.poList || window.appConfig?.poListData || {};
                    const poData = poList[poSelect.value];
                    if (poData) {
                        window.togglePoLockFields(true, poData);
                        if (typeof window.renderSingkongPoItemsCards === 'function') {
                            window.renderSingkongPoItemsCards(poData.items, config.editQcItem.podtl_id);
                        }
                    }
                }
                if (config.editQcItem.kesimpulan_qc && typeof window.selectDisposisi === 'function') {
                    window.selectDisposisi(config.editQcItem.kesimpulan_qc);
                }
            } else if (config.hasParentQc) {
                if (config.parentQcItem && config.parentQcItem.netto) {
                    window.currentP1Netto = parseFloat(config.parentQcItem.netto) || 0;
                }
                const inputSJ = document.getElementById('inputJumlahSJ');
                if (inputSJ && config.parentQcItem && config.parentQcItem.sj_qty && (!inputSJ.value || parseFloat(inputSJ.value) === 0)) {
                    inputSJ.value = config.parentQcItem.sj_qty;
                }
                const p1Select = document.getElementById('selectPendingP1');
                if (p1Select && p1Select.value) {
                    window.onSelectPendingArrival(p1Select);
                } else if (config.parentQcItem && !hasCard) {
                    window.createItemCard(config.parentQcItem);
                } else if (!hasCard) {
                    window.createItemCard();
                }
            } else {
                const poSelect = document.getElementById('poSelect');
                if (poSelect && poSelect.value) {
                    window.onPoSelected(poSelect);
                } else if (!hasCard) {
                    window.createItemCard();
                }
            }

            // Jaminan operasional: Jika setelah inisialisasi singkongContainer masih kosong, buat kartu default sekarang juga
            const finalCheckCard = sContainer && sContainer.querySelectorAll('.qc-item-card').length > 0;
            if (!finalCheckCard && typeof window.createItemCard === 'function') {
                window.createItemCard();
            }
        } else {
            const poSelect = document.getElementById('poSelect');
            if (poSelect && poSelect.value) {
                window.onPoSelected(poSelect);
            }
        }
    });

})();
