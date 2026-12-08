@extends('layouts.packaging-mobile')

@section('title', 'Input Laporan Pengemasan Lapangan - PT Mirasa')

@section('content')
<form action="{{ route('produksi.packaging.mobile.store') }}" method="POST" id="formLaporanKemas">
    @csrf

    {{-- JUDUL HALAMAN FORM --}}
    <div class="pkg-page-header">
        <div class="pkg-page-title-row">
            <h1 class="pkg-page-title">
                <span class="pkg-page-title-icon">📦</span>
                <span>Laporan Pengemasan</span>
            </h1>
        </div>
        <p class="pkg-page-subtitle">
            Pencatatan real-time operator lapangan &bull; Otomatis masuk antrean Verifikasi Gudang FG
        </p>
    </div>

    {{-- SEKSI 1: INFORMASI KERJA & SHIFT --}}
    <div class="pkg-card-section">
        <h2 class="pkg-section-title">
            <span class="pkg-section-num">1</span>
            <span>Info Kerja, Shift &amp; Produk FG</span>
        </h2>

        {{-- Tanggal Kemas --}}
        <div class="pkg-form-group">
            <label class="pkg-label" for="tgl_kemas">Tanggal Pelaksanaan <span class="pkg-label-req">*</span></label>
            <input type="date" id="tgl_kemas" name="tgl_kemas" class="pkg-input" value="{{ old('tgl_kemas', date('Y-m-d')) }}" required>
        </div>

        {{-- Shift Pilihan Tombol (Shift A & Shift B) --}}
        <div class="pkg-form-group">
            <label class="pkg-label">Pilih Shift Kerja <span class="pkg-label-req">*</span></label>
            <input type="hidden" name="shift" id="inputShift" value="{{ old('shift', 'A') }}">
            <div class="pkg-shift-grid">
                <button type="button" class="pkg-shift-btn {{ old('shift', 'A') == 'A' ? 'active' : '' }}" data-shift="A">
                    Shift A
                </button>
                <button type="button" class="pkg-shift-btn {{ old('shift') == 'B' ? 'active' : '' }}" data-shift="B">
                    Shift B
                </button>
            </div>
        </div>

        {{-- Nama Leader / Operator --}}
        <div class="pkg-form-group">
            <label class="pkg-label" for="karyawan_id">Nama Leader / Operator Kemas <span class="pkg-label-req">*</span></label>
            <select id="karyawan_id" name="karyawan_id" class="pkg-select" required onchange="document.getElementById('operator_nama').value = this.options[this.selectedIndex]?.dataset?.nama || ''">
                <option value="">-- Pilih dari Daftar Karyawan --</option>
                @foreach ($karyawanList as $k)
                    <option value="{{ $k->karyawan_id }}" data-nama="{{ $k->karyawan_nm }}" {{ old('karyawan_id') == $k->karyawan_id ? 'selected' : '' }}>
                        {{ $k->karyawan_nm }} ({{ $k->nik ?: 'Operator' }})
                    </option>
                @endforeach
            </select>
            <input type="hidden" id="operator_nama" name="operator_nama" value="{{ old('operator_nama', Auth::user()->name ?? '') }}">
        </div>

        {{-- Personil & Mesin --}}
        <div class="pkg-grid-2">
            <div class="pkg-form-group">
                <label class="pkg-label" for="jumlah_personil">Jumlah Personil (Org)</label>
                <input type="number" id="jumlah_personil" name="jumlah_personil" class="pkg-input" min="1" value="{{ old('jumlah_personil', 5) }}" required>
            </div>
            <div class="pkg-form-group">
                <label class="pkg-label" for="jumlah_mesin">Mesin Aktif (Unit)</label>
                <input type="number" id="jumlah_mesin" name="jumlah_mesin" class="pkg-input" min="1" value="{{ old('jumlah_mesin', 2) }}" required>
            </div>
        </div>

        {{-- Pilihan Produk Barang Jadi (FG) + Auto-Match BPPB Lini Packaging --}}
        @php
            $oldFgId = old('barang_jadi_id');
            $oldFgObj = $oldFgId ? $barangJadiList->firstWhere('barang_id', (int) $oldFgId) : null;
            $oldFgLabel = $oldFgObj ? ($oldFgObj->barang_nm . ' (' . $oldFgObj->barang_cd . ')') : '';
        @endphp
        <div class="pkg-form-group" style="margin-top: 0.75rem; margin-bottom: 0;">
            <label class="pkg-label" for="barang_jadi_search">Nama Barang Jadi yang Dikemas (FG) <span class="pkg-label-req">*</span></label>
            <div class="pkg-ac-wrap" style="position: relative;">
                <input type="hidden" id="barang_jadi_id" name="barang_jadi_id" value="{{ $oldFgId }}">
                <input type="text"
                    id="barang_jadi_search"
                    class="pkg-input"
                    autocomplete="off"
                    placeholder="Ketik nama / kode produk jadi (misal: ping, ciki)..."
                    value="{{ $oldFgLabel }}"
                    onfocus="showMobileFgAc()"
                    oninput="filterMobileFgAc(this.value)"
                    style="padding-right: 2.25rem;"
                    required>
                <button type="button"
                    id="btnClearMobileFg"
                    onclick="clearMobileFgAc()"
                    aria-label="Hapus pilihan produk"
                    style="display: {{ $oldFgLabel ? 'flex' : 'none' }}; position: absolute; right: 0.5rem; top: 50%; transform: translateY(-50%); width: 26px; height: 26px; border: none; background: #f1f5f9; color: #64748b; border-radius: 999px; font-size: 1rem; line-height: 1; align-items: center; justify-content: center; cursor: pointer;">&times;</button>
                <div id="fgAcList" style="display: none; position: absolute; left: 0; right: 0; top: 100%; margin-top: 3px; background: #ffffff; border: 1px solid #cbd5e1; border-radius: 10px; box-shadow: 0 10px 22px rgba(15, 23, 42, 0.14); max-height: 230px; overflow-y: auto; z-index: 60;"></div>
            </div>

            <input type="hidden" name="pakai_id" id="mobile_pack_pakai_id" value="{{ old('pakai_id') }}">
            <input type="hidden" name="produksi_id" id="hidden_produksi_id" value="{{ old('produksi_id') }}">
            <input type="hidden" name="wip_barang_id" id="hidden_wip_barang_id" value="{{ old('wip_barang_id') }}">
            <input type="hidden" name="wip_batch_no" id="hidden_wip_batch_no" value="{{ old('wip_batch_no') }}">
            <input type="hidden" name="wip_satuan" id="inputWipSatuan" value="{{ old('wip_satuan', 'KG') }}">
            <input type="hidden" name="wip_qty_kg" id="wip_qty_kg" value="{{ old('wip_qty_kg', 0) }}">
            <div id="mobilePackBppbCard" style="margin-top: 0.65rem; border-radius: 10px; padding: 0.65rem 0.8rem; background: #f8fafc; border: 1px solid #cbd5e1; font-size: 0.78rem; color: #475569; line-height: 1.45;">
                Pilih <strong>Tanggal</strong>, <strong>Shift</strong>, dan <strong>Produk Jadi</strong> untuk mencocokkan BPPB Lini Packaging dari Gudang.
            </div>
        </div>
    </div>

    {{-- SEKSI 2: HASIL JADI PENGEMASAN (OUTPUT FG) --}}
    <div class="pkg-card-section">
        <h2 class="pkg-section-title">
            <span class="pkg-section-num">2</span>
            <span>Hasil Jadi Barang (FG)</span>
        </h2>

        {{-- Alert Sisa Kemas Kemarin untuk Mobile --}}
        <div id="mobileAlertBuffer" style="display: none; background: #f0fdf4; border: 1.5px solid #86efac; border-radius: 8px; padding: 0.65rem 0.85rem; margin-bottom: 0.85rem;">
            <div style="display: flex; justify-content: space-between; align-items: center; gap: 0.5rem;">
                <div style="font-size: 0.8rem; color: #166534;">
                    📦 Ada sisa <strong><span id="mobileBufferQty">0</span> pack</strong> shift kemarin
                </div>
                <button type="button" class="btn btn-sm" style="background: #059669; color: #fff; font-size: 0.75rem; font-weight: 700; padding: 4px 10px; border-radius: 6px; border: none; cursor: pointer;" onclick="pakaiBufferMobile()">
                    Pakai
                </button>
            </div>
        </div>

        {{-- Jumlah Hasil Jadi & Pilihan Satuan --}}
        <div class="pkg-form-group">
            <label class="pkg-label" for="hasil_karton_qty">Jumlah Hasil Jadi Utama <span class="pkg-label-req">*</span></label>
            <div class="pkg-grid-main-satuan">
                <input type="number" step="any" min="0.0001" id="hasil_karton_qty" name="hasil_karton_qty" class="pkg-input" placeholder="Misal: 50" value="{{ old('hasil_karton_qty') }}" required>
                <input type="hidden" name="satuan_hasil" id="inputSatuanHasil" value="{{ old('satuan_hasil', 'KARTON') }}">
                <div class="pkg-satuan-display-badge" id="satuanDisplayLabel">
                    {{ old('satuan_hasil', 'KARTON') }}
                </div>
            </div>

            {{-- Segmented buttons pilih satuan --}}
            <div class="pkg-satuan-grid">
                <button type="button" class="pkg-satuan-btn {{ old('satuan_hasil', 'KARTON') == 'KARTON' ? 'active' : '' }}" data-satuan="KARTON" onclick="document.getElementById('satuanDisplayLabel').textContent='KARTON'">KARTON</button>
                <button type="button" class="pkg-satuan-btn {{ old('satuan_hasil') == 'BAL' ? 'active' : '' }}" data-satuan="BAL" onclick="document.getElementById('satuanDisplayLabel').textContent='BAL'">BAL</button>
                <button type="button" class="pkg-satuan-btn {{ old('satuan_hasil') == 'PACK' ? 'active' : '' }}" data-satuan="PACK" onclick="document.getElementById('satuanDisplayLabel').textContent='PACK'">PACK</button>
            </div>
        </div>

        {{-- Sisa Pack Lalu yang Digabung (Rollover) --}}
        <div class="pkg-form-group">
            <label class="pkg-label" for="tarik_pack_lalu_qty">Pakai Sisa Pack Shift Kemarin (Jika Ada)</label>
            <div class="pkg-input-suffix-wrapper">
                <input type="number" step="any" min="0" id="tarik_pack_lalu_qty" name="tarik_pack_lalu_qty" class="pkg-input" placeholder="0" value="{{ old('tarik_pack_lalu_qty', 0) }}" style="padding-right: 55px;">
                <span class="pkg-input-suffix-muted">Pack</span>
            </div>
            <small style="color: #64748b; font-size: 0.75rem; display: block; margin-top: 0.25rem;">Isi jika ada sisa pack shift lalu yang digabung ke kardus shift ini.</small>
        </div>

        {{-- Sisa Pack / Eceran (Opsional) --}}
        <div class="pkg-form-group">
            <label class="pkg-label" for="hasil_pack_qty">Sisa Eceran Baru di Meja Kemas (Pack)</label>
            <div class="pkg-input-suffix-wrapper">
                <input type="number" step="any" min="0" id="hasil_pack_qty" name="hasil_pack_qty" class="pkg-input" placeholder="0 jika pas kardus" value="{{ old('hasil_pack_qty', 0) }}" style="padding-right: 55px;">
                <span class="pkg-input-suffix-muted">Pack</span>
            </div>
            <small style="color: #64748b; font-size: 0.75rem; display: block; margin-top: 0.25rem;">Sisa bungkus di luar kardus utuh (otomatis disimpan ke buffer).</small>
        </div>
    </div>

    {{-- SEKSI 4: PEMAKAIAN BUMBU TABUR (SMART SINKRONISASI POIN 43) --}}
    <div class="pkg-card-section" id="sectionBumbuTabur">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.75rem;">
            <h2 class="pkg-section-title" style="margin-bottom: 0;">
                <span class="pkg-section-num">3</span>
                <span>Pemakaian Bumbu Tabur</span>
            </h2>
            <span id="badgeBumbuStatus" class="pkg-badge-ruby" style="display: none; background: #ecfdf5; color: #047857; border: 1px solid #a7f3d0; font-size: 0.7rem; font-weight: 700; padding: 2px 8px; border-radius: 9999px;">
                ✨ Sudah Berbumbu di Dapur
            </span>
        </div>

        {{-- Card Alert Info Otomatis Jika Curah Sudah Berbumbu dari Dapur (Poin 43) --}}
        <div id="alertBumbuDapur" style="display: none; padding: 0.85rem 1rem; background: #f0fdf4; border: 1.5px solid #86efac; border-radius: 8px; margin-bottom: 0.85rem;">
            <div style="display: flex; align-items: flex-start; gap: 0.6rem;">
                <span style="font-size: 1.25rem; line-height: 1;">✨</span>
                <div>
                    <div style="font-weight: 700; color: #166534; font-size: 0.85rem;">
                        Curah Sudah Berbumbu dari Dapur (Poin 43)
                    </div>
                    <div style="font-size: 0.75rem; color: #15803d; margin-top: 3px; line-height: 1.4;">
                        Varian keripik ini sudah dibumbui saat proses dapur goreng. Input bumbu otomatis dilewati (0 Kg) agar biaya tidak terhitung ganda (*zero double cost*).
                    </div>
                    <div style="margin-top: 0.5rem;">
                        <button type="button" id="btnOverrideBumbu" onclick="toggleManualBumbuOverride()" style="background: none; border: none; padding: 0; color: #0284c7; font-size: 0.725rem; font-weight: 600; text-decoration: underline; cursor: pointer;">
                            ➕ Perlu tambah bumbu manual di meja kemas? Klik di sini
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <div id="containerBumbuInputs">
            {{-- Pilihan Bumbu --}}
            <div class="pkg-form-group">
                <label class="pkg-label" for="bumbu_barang_id">Jenis Bumbu Tabur</label>
                <select id="bumbu_barang_id" name="bumbu_barang_id" class="pkg-select">
                    <option value="">-- Tanpa Bumbu (Original / Tidak Pakai) --</option>
                    @foreach ($bumbuList as $bm)
                        <option value="{{ $bm->barang_id }}" {{ old('bumbu_barang_id') == $bm->barang_id ? 'selected' : '' }}>
                            {{ $bm->barang_nm }}
                        </option>
                    @endforeach
                </select>
            </div>

            {{-- Qty Bumbu Kg --}}
            <div class="pkg-form-group">
                <label class="pkg-label" for="bumbu_qty_kg">Berat Bumbu yang Terpakai (Kg)</label>
                <div class="pkg-input-suffix-wrapper">
                    <input type="number" step="any" min="0" id="bumbu_qty_kg" name="bumbu_qty_kg" class="pkg-input" placeholder="Misal: 12.5" value="{{ old('bumbu_qty_kg', 0) }}" style="padding-right: 48px;">
                    <span class="pkg-input-suffix-muted">Kg</span>
                </div>
                <small id="bumbuBufferHint" style="display: none; color: #64748b; font-size: 0.75rem; margin-top: 0.3rem;"></small>
            </div>
        </div>
    </div>

    {{-- SEKSI 5: BAHAN KEMASAN, KARTON, LAKBAN & AFKIR --}}
    <div class="pkg-card-section">
        <h2 class="pkg-section-title">
            <span class="pkg-section-num">4</span>
            <span>Kemasan, Karton, Lakban &amp; Afkir</span>
        </h2>

        {{-- A. Plastik Roll / Pouch --}}
        <div class="pkg-sub-card">
            <div class="pkg-sub-card-header">
                <span class="pkg-sub-card-title">
                    A. Plastik Kemasan Utama (Roll / Pouch)
                </span>
            </div>
            <div class="pkg-form-group">
                <select id="plastik_barang_id" name="plastik_barang_id" class="pkg-select">
                    <option value="">-- Pilih Plastik Kemasan --</option>
                    @foreach ($plastikList as $pls)
                        <option value="{{ $pls->barang_id }}" {{ old('plastik_barang_id') == $pls->barang_id ? 'selected' : '' }}>
                            {{ $pls->barang_nm }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="pkg-grid-2">
                <div>
                    <label class="pkg-label" for="plastik_qty">Jml Terpakai (Roll/Kg)</label>
                    <input type="number" step="any" min="0" id="plastik_qty" name="plastik_qty" class="pkg-input" value="{{ old('plastik_qty', 0) }}">
                </div>
                <div>
                    <label class="pkg-label pkg-label-req" for="plastik_rusak_pcs">Plastik Rusak (Pcs)</label>
                    <input type="number" step="any" min="0" id="plastik_rusak_pcs" name="plastik_rusak_pcs" class="pkg-input pkg-input-danger" placeholder="Afkir" value="{{ old('plastik_rusak_pcs', 0) }}">
                </div>
            </div>
            <small id="plastikBufferHint" style="display: none; color: #64748b; font-size: 0.75rem; margin-top: 0.3rem;"></small>
        </div>

        {{-- B. Karton Box Dus (Satu Format Standar Seragam - Poin 42) --}}
        <div class="pkg-sub-card">
            <div class="pkg-sub-card-header">
                <span class="pkg-sub-card-title">
                    B. Karton Box (Dus Kemasan Luar)
                </span>
                <span id="badgeKartonTotal" class="pkg-badge-ruby" style="background: #eff6ff; color: #1d4ed8; border-color: #bfdbfe;">
                    Total: <span id="lbl_karton_total_dipakai">{{ old('karton_qty', 0) }}</span> Lembar
                </span>
            </div>

            {{-- Pilihan Master Dus Karton --}}
            <div class="pkg-form-group">
                <label class="pkg-label" for="karton_barang_id">Jenis Dus Karton <span class="pkg-label-req">*</span></label>
                <select id="karton_barang_id" name="karton_barang_id" class="pkg-select">
                    <option value="">-- Pilih Master Dus Karton --</option>
                    @foreach ($kartonList as $ktn)
                        <option value="{{ $ktn->barang_id }}" {{ old('karton_barang_id', $kartonBaru?->barang_id) == $ktn->barang_id ? 'selected' : '' }}>
                            {{ $ktn->barang_nm }} ({{ $ktn->barang_cd }})
                        </option>
                    @endforeach
                </select>
            </div>

            {{-- Toolbar Cepat: Tombol FIFO --}}
            <div class="pkg-karton-toolbar" style="margin-bottom: 0.5rem;">
                <button type="button" class="pkg-btn-autofill-fifo" onclick="autoAllocateKartonFifo()" title="Otomatis gunakan stok Puteran terlebih dahulu (FIFO)">
                    <span>⚡ Pakai Puteran Dulu (FIFO)</span>
                </button>
            </div>

            {{-- Alokasi 2 Jenis Karton: Puteran & Baru --}}
            <div id="kartonSirkularGrid" class="pkg-karton-card-grid">
                {{-- Input 1: Karton Puteran --}}
                <div class="pkg-karton-box-item" style="border-left: 3px solid #10b981;">
                    <div class="pkg-karton-box-header">
                        <span class="pkg-karton-box-title" style="color: #065f46;">Karton Puteran</span>
                        <span class="pkg-stock-badge green" title="Sisa Stok Gudang">
                            Stok: {{ number_format($stokKartonPuteran, 0, ',', '.') }}
                        </span>
                    </div>
                    <input type="hidden" name="karton_puteran_barang_id" value="{{ $kartonPuteran?->barang_id ?? 82 }}">
                    <div style="font-size: 0.7rem; color: #64748b; margin-bottom: 0.35rem;">Karton balikan layak (Maks. 5x)</div>
                    <input type="number" step="any" min="0" id="karton_puteran_qty" name="karton_puteran_qty" class="pkg-input" placeholder="0" value="{{ old('karton_puteran_qty', 0) }}" style="font-weight: 700; color: #065f46;" oninput="updateKartonTotal()">
                </div>

                {{-- Input 2: Karton Baru --}}
                <div class="pkg-karton-box-item" style="border-left: 3px solid #0284c7;">
                    <div class="pkg-karton-box-header">
                        <span class="pkg-karton-box-title" style="color: #0369a1;">Karton Baru</span>
                        <span class="pkg-stock-badge blue" title="Sisa Stok Gudang">
                            Stok: {{ number_format($stokKartonBaru, 0, ',', '.') }}
                        </span>
                    </div>
                    <input type="hidden" name="karton_baru_barang_id" value="{{ $kartonBaru?->barang_id ?? 29 }}">
                    <div style="font-size: 0.7rem; color: #64748b; margin-bottom: 0.35rem;">Karton baru belum terpakai</div>
                    <input type="number" step="any" min="0" id="karton_baru_qty" name="karton_baru_qty" class="pkg-input" placeholder="0" value="{{ old('karton_baru_qty', 0) }}" style="font-weight: 700; color: #0369a1;" oninput="updateKartonTotal()">
                </div>
            </div>

            {{-- Total Karton Terhitung & Dus Rusak / Afkir --}}
            <input type="hidden" id="karton_qty" name="karton_qty" value="{{ old('karton_qty', 0) }}">
            <div style="margin-top: 0.65rem;">
                <label class="pkg-label pkg-label-req" for="karton_rusak_lembar">Dus Rusak / Sobek Saat Packing (Afkir Lembar):</label>
                <input type="number" step="any" min="0" id="karton_rusak_lembar" name="karton_rusak_lembar" class="pkg-input pkg-input-danger" placeholder="0" value="{{ old('karton_rusak_lembar', 0) }}">
            </div>
        </div>

        {{-- C. Lakban Dus (Pilihan Satuan: CM/Meter atau Gram Timbangan) --}}
        <div class="pkg-sub-card">
            <div class="pkg-sub-card-header">
                <span class="pkg-sub-card-title">
                    C. Lakban Dus
                </span>
                <span id="badgeLakbanTotal" class="pkg-badge-ruby" style="background: #fdf2f8; color: #be185d; border-color: #fbcfe8;">
                    Total: <span id="lbl_lakban_summary">0 Meter (0 Roll)</span>
                </span>
            </div>
            <div class="pkg-form-group">
                <label class="pkg-label" for="lakban_barang_id">Pilih Jenis Lakban</label>
                <select id="lakban_barang_id" name="lakban_barang_id" class="pkg-select">
                    <option value="">-- Pilih Jenis Lakban --</option>
                    @foreach ($lakbanList as $lkb)
                        <option value="{{ $lkb->barang_id }}" 
                            data-satuan="{{ $lkb->satuanDasar?->satuan_nm ?? 'ROLL' }}"
                            {{ old('lakban_barang_id') == $lkb->barang_id ? 'selected' : '' }}>
                            {{ $lkb->barang_nm }} ({{ $lkb->satuanDasar?->satuan_nm ?? 'ROLL' }})
                        </option>
                    @endforeach
                </select>
            </div>

            {{-- Pilihan Satuan Lakban: CM vs GRAM --}}
            <div class="pkg-form-group">
                <label class="pkg-label">Pilih Satuan / Metode Ukur Lakban:</label>
                <div class="pkg-lakban-satuan-grid">
                    <button type="button" class="pkg-lakban-satuan-btn active" data-unit="CM" id="btn_lakban_mode_cm">
                        <span>📐</span>
                        <span>Satuan CM (Panjang)</span>
                    </button>
                    <button type="button" class="pkg-lakban-satuan-btn" data-unit="GRAM" id="btn_lakban_mode_gram">
                        <span>⚖️</span>
                        <span>Satuan Gram (Timbangan)</span>
                    </button>
                </div>
                <input type="hidden" id="lakban_satuan_mode" name="lakban_satuan_mode" value="{{ old('lakban_satuan_mode', 'CM') }}">
            </div>

            {{-- 1. KONTEN MODE CM: Panjang cm/Meter & Roll --}}
            <div id="container_lakban_cm">
                <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 0.75rem; margin-bottom: 0.75rem;">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.5rem;">
                        <span style="font-size: 0.75rem; font-weight: 700; color: #334155;">📐 Acuan Standar Lakban Dus:</span>
                        <span style="font-size: 0.7rem; color: #64748b; font-weight: 600;">1 Roll = 100 Meter</span>
                    </div>
                    <div class="pkg-grid-2">
                        <div>
                            <label class="pkg-label" for="lakban_standar_cm" style="font-size: 0.725rem;">Standar per Karton (cm):</label>
                            <div class="pkg-input-suffix-wrapper">
                                <input type="number" step="any" min="1" id="lakban_standar_cm" name="lakban_standar_cm" class="pkg-input" value="{{ old('lakban_standar_cm', 120) }}" style="padding-right: 45px; font-weight: 700;" oninput="recalculateLakbanFromKarton()">
                                <span class="pkg-input-suffix-muted">cm</span>
                            </div>
                            <div style="font-size: 0.65rem; color: #64748b; margin-top: 2px;">Atas ~60cm + Bawah ~60cm</div>
                        </div>
                        <div>
                            <label class="pkg-label" style="font-size: 0.725rem;">Kebutuhan Normal:</label>
                            <div style="height: 38px; display: flex; align-items: center; padding: 0 0.75rem; background: #ffffff; border: 1px solid #cbd5e1; border-radius: 6px; font-weight: 700; font-size: 0.85rem; color: #0f172a;">
                                <span id="lbl_lakban_kebutuhan_m">0</span>&nbsp;<span style="font-size: 0.725rem; font-weight: 600; color: #64748b;">Meter</span>
                            </div>
                            <div style="font-size: 0.65rem; color: #64748b; margin-top: 2px;">Dari <span id="lbl_ref_karton_qty">0</span> karton jadi</div>
                        </div>
                    </div>
                </div>

                {{-- Input Kerusakan / Afkir Lakban & Input Manual Roll --}}
                <div class="pkg-grid-2">
                    <div class="pkg-form-group">
                        <label class="pkg-label" for="lakban_rusak_m" style="color: #b91c1c;">Lakban Rusak / Kusut (Meter)</label>
                        <div class="pkg-input-suffix-wrapper">
                            <input type="number" step="any" min="0" id="lakban_rusak_m" name="lakban_rusak_m" class="pkg-input pkg-input-danger" placeholder="0" value="{{ old('lakban_rusak_m', 0) }}" style="padding-right: 48px;" oninput="recalculateLakbanFromKarton()">
                            <span class="pkg-input-suffix-muted">Meter</span>
                        </div>
                        <div style="font-size: 0.65rem; color: #94a3b8; margin-top: 2px;">Lakban putus/terbuang saat packing</div>
                    </div>
                    <div class="pkg-form-group">
                        <label class="pkg-label" for="lakban_roll_qty">Total Pemakaian (Roll)</label>
                        <div class="pkg-input-suffix-wrapper">
                            <input type="number" step="0.01" min="0" id="lakban_roll_qty" name="lakban_roll_qty" class="pkg-input" placeholder="0.00" value="{{ old('lakban_roll_qty', 0) }}" style="padding-right: 48px; font-weight: 700; color: #be185d;" oninput="onManualRollInput()">
                            <span class="pkg-input-suffix-muted">Roll</span>
                        </div>
                        <div style="font-size: 0.65rem; color: #94a3b8; margin-top: 2px;">Bisa edit jika hitung roll fisik</div>
                    </div>
                </div>
            </div>

            {{-- 2. KONTEN MODE GRAM: Timbangan Lakban Sisi Atas & Bawah / Total Gram --}}
            <div id="container_lakban_gram" style="display: none;">
                <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 0.75rem; margin-bottom: 0.75rem;">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.5rem;">
                        <span style="font-size: 0.75rem; font-weight: 700; color: #334155;">⚖️ Timbangan Lakban Segel Dus:</span>
                        <span style="font-size: 0.7rem; color: #64748b; font-weight: 600;">Satuan Gram (gr)</span>
                    </div>
                    <div class="pkg-grid-2">
                        <div>
                            <label class="pkg-label" for="input_lakban_atas_gr" style="font-size: 0.725rem;">Lakban Atas (Gram):</label>
                            <div class="pkg-input-suffix-wrapper">
                                <input type="number" step="any" min="0" id="input_lakban_atas_gr" class="pkg-input" placeholder="0" value="{{ old('lakban_atas_gr', '') }}" style="padding-right: 42px; font-weight: 700;" oninput="recalculateLakbanFromGram()">
                                <span class="pkg-input-suffix-muted">gr</span>
                            </div>
                            <div style="font-size: 0.65rem; color: #64748b; margin-top: 2px;">Segel bagian atas dus</div>
                        </div>
                        <div>
                            <label class="pkg-label" for="input_lakban_bawah_gr" style="font-size: 0.725rem;">Lakban Bawah (Gram):</label>
                            <div class="pkg-input-suffix-wrapper">
                                <input type="number" step="any" min="0" id="input_lakban_bawah_gr" class="pkg-input" placeholder="0" value="{{ old('lakban_bawah_gr', '') }}" style="padding-right: 42px; font-weight: 700;" oninput="recalculateLakbanFromGram()">
                                <span class="pkg-input-suffix-muted">gr</span>
                            </div>
                            <div style="font-size: 0.65rem; color: #64748b; margin-top: 2px;">Segel bagian bawah dus</div>
                        </div>
                    </div>
                </div>

                <div class="pkg-grid-2">
                    <div class="pkg-form-group">
                        <label class="pkg-label" for="input_lakban_rusak_gr" style="color: #b91c1c;">Lakban Rusak / Kusut (Gram)</label>
                        <div class="pkg-input-suffix-wrapper">
                            <input type="number" step="any" min="0" id="input_lakban_rusak_gr" class="pkg-input pkg-input-danger" placeholder="0" value="{{ old('lakban_rusak_gr', 0) }}" style="padding-right: 42px;" oninput="recalculateLakbanFromGram()">
                            <span class="pkg-input-suffix-muted">gr</span>
                        </div>
                        <div style="font-size: 0.65rem; color: #94a3b8; margin-top: 2px;">Lakban putus/terbuang</div>
                    </div>
                    <div class="pkg-form-group">
                        <label class="pkg-label" for="input_lakban_total_gr">Total Pemakaian (Gram)</label>
                        <div class="pkg-input-suffix-wrapper">
                            <input type="number" step="any" min="0" id="input_lakban_total_gr" class="pkg-input" placeholder="0" value="{{ old('lakban_qty', '') }}" style="padding-right: 42px; font-weight: 700; color: #be185d;" oninput="onManualGramInput()">
                            <span class="pkg-input-suffix-muted">gr</span>
                        </div>
                        <div style="font-size: 0.65rem; color: #94a3b8; margin-top: 2px;">Bisa diisi timbangan total</div>
                    </div>
                </div>
            </div>

            {{-- Hidden inputs untuk sinkronisasi ke backend & database --}}
            <input type="hidden" id="lakban_qty" name="lakban_qty" value="{{ old('lakban_qty', 0) }}">
            <input type="hidden" id="lakban_atas_gr" name="lakban_atas_gr" value="{{ old('lakban_atas_gr', 0) }}">
            <input type="hidden" id="lakban_bawah_gr" name="lakban_bawah_gr" value="{{ old('lakban_bawah_gr', 0) }}">
        </div>

        {{-- D. Plastik / Kertas Expired (Label Batch Kadaluarsa) --}}
        <div class="pkg-sub-card">
            <div class="pkg-sub-card-header">
                <span class="pkg-sub-card-title">
                    D. Plastik / Kertas Expired (Label Batch Kadaluarsa)
                </span>
            </div>
            <div class="pkg-form-group">
                <select id="expired_barang_id" name="expired_barang_id" class="pkg-select">
                    <option value="">-- Pilih Kertas / Plastik Expired --</option>
                    @foreach ($expiredList as $exp)
                        <option value="{{ $exp->barang_id }}" {{ (old('expired_barang_id') == $exp->barang_id || (empty(old('expired_barang_id')) && $loop->first)) ? 'selected' : '' }}>
                            {{ $exp->barang_nm }} ({{ $exp->satuanDasar?->satuan_nm ?? 'LEMBAR' }})
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="pkg-label" for="expired_qty">Jumlah Pemakaian (Lembar / Pcs)</label>
                <div class="pkg-input-suffix-wrapper">
                    <input type="number" step="any" min="0" id="expired_qty" name="expired_qty" class="pkg-input" placeholder="0" value="{{ old('expired_qty', 0) }}">
                    <span class="pkg-input-suffix-muted">Lbr/Pcs</span>
                </div>
            </div>
        </div>

        {{-- E. Kemasan Tambahan (Dinamis Multi-Input: Plastik Bal / Rafia / Klip / Stiker) --}}
        <div class="pkg-sub-card">
            <div class="pkg-sub-card-header">
                <span class="pkg-sub-card-title">
                    E. Kemasan Tambahan (Plastik Bal / Rafia / Stiker)
                </span>
            </div>
            
            {{-- Wadah Baris Dinamis --}}
            <div id="kemasanTambahanList" class="pkg-dynamic-list">
                {{-- Injected dynamically by JS --}}
            </div>

            <button type="button" class="pkg-btn-add-item" onclick="addKemasanTambahanRow()">
                <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                <span>+ Tambah Kemasan Tambahan</span>
            </button>
        </div>

        {{-- Catatan Lapangan --}}
        <div class="pkg-form-group" style="margin-top: 0.85rem;">
            <label class="pkg-label" for="catatan">Catatan / Kendala Lapangan (Opsional)</label>
            <textarea id="catatan" name="catatan" class="pkg-input" rows="2" style="height: auto; font-size: 0.85rem;" placeholder="Misal: Mesin sempat macet 15 menit, plastik sobek batch awal...">{{ old('catatan') }}</textarea>
        </div>
    </div>

    {{-- TOMBOL SIMPAN DI PALING BAWAH FORM --}}
    <div class="pkg-submit-wrapper">
        <button type="submit" class="pkg-btn-submit">
            <span>Simpan &amp; Kirim ke Verifikasi Gudang FG</span>
        </button>
    </div>
</form>
@endsection

@push('scripts')
    <script>
        window.stokKartonPuteranAvailable = {{ (float) $stokKartonPuteran }};
        window.stokKartonBaruAvailable = {{ (float) $stokKartonBaru }};
        window.stokKartonRejectAvailable = {{ (float) $stokKartonReject }};

        window.kemasanLainOptions = [
            @foreach ($kemasanLainList as $kml)
                {
                    barang_id: {{ $kml->barang_id }},
                    barang_nm: @json($kml->barang_nm),
                    satuan_nm: @json($kml->satuanDasar?->satuan_nm ?? 'PCS')
                },
            @endforeach
        ];

        const MOBILE_FG_LIST = [
            @foreach ($barangJadiList as $b)
                {
                    id: {{ (int) $b->barang_id }},
                    nm: @json($b->barang_nm),
                    cd: @json($b->barang_cd)
                },
            @endforeach
        ];

        function escapeFgHtml(str) {
            return String(str ?? '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;');
        }

        function showMobileFgAc() {
            const searchEl = document.getElementById('barang_jadi_search');
            renderMobileFgAc(searchEl ? searchEl.value : '');
        }

        function filterMobileFgAc(query) {
            const hiddenEl = document.getElementById('barang_jadi_id');
            const clearBtn = document.getElementById('btnClearMobileFg');
            if (clearBtn) clearBtn.style.display = (query || '').trim() ? 'flex' : 'none';

            if (hiddenEl && hiddenEl.value !== '') {
                hiddenEl.value = '';
                hiddenEl.dispatchEvent(new Event('change'));
            }
            renderMobileFgAc(query);
        }

        function renderMobileFgAc(query) {
            const listEl = document.getElementById('fgAcList');
            if (!listEl) return;

            const terms = (query || '').toLowerCase().trim().split(/\s+/).filter(Boolean);
            const matches = MOBILE_FG_LIST.filter(b => {
                if (terms.length === 0) return true;
                const hay = (b.nm + ' ' + b.cd).toLowerCase();
                return terms.every(t => hay.includes(t));
            }).slice(0, 20);

            if (matches.length === 0) {
                listEl.innerHTML = '<div style="padding: 0.7rem 0.85rem; font-size: 0.82rem; color: #94a3b8;">Produk jadi tidak ditemukan</div>';
            } else {
                listEl.innerHTML = matches.map(b =>
                    `<div onclick="selectMobileFgAc(${b.id})" style="padding: 0.65rem 0.85rem; border-bottom: 1px solid #f1f5f9; cursor: pointer; font-size: 0.86rem; color: #0f172a; display: flex; justify-content: space-between; align-items: center; gap: 0.5rem;">
                        <span style="font-weight: 600;">${escapeFgHtml(b.nm)}</span>
                        <span style="font-size: 0.74rem; color: #64748b; font-family: monospace; white-space: nowrap;">${escapeFgHtml(b.cd)}</span>
                    </div>`
                ).join('');
            }
            listEl.style.display = 'block';
        }

        function selectMobileFgAc(barangId) {
            const item = MOBILE_FG_LIST.find(b => b.id === Number(barangId));
            const hiddenEl = document.getElementById('barang_jadi_id');
            const searchEl = document.getElementById('barang_jadi_search');
            const listEl = document.getElementById('fgAcList');
            const clearBtn = document.getElementById('btnClearMobileFg');
            if (!item || !hiddenEl || !searchEl) return;

            hiddenEl.value = String(item.id);
            searchEl.value = `${item.nm} (${item.cd})`;
            if (listEl) listEl.style.display = 'none';
            if (clearBtn) clearBtn.style.display = 'flex';

            hiddenEl.dispatchEvent(new Event('change'));
        }

        function clearMobileFgAc() {
            const hiddenEl = document.getElementById('barang_jadi_id');
            const searchEl = document.getElementById('barang_jadi_search');
            const clearBtn = document.getElementById('btnClearMobileFg');
            if (searchEl) searchEl.value = '';
            if (clearBtn) clearBtn.style.display = 'none';
            if (hiddenEl && hiddenEl.value !== '') {
                hiddenEl.value = '';
                hiddenEl.dispatchEvent(new Event('change'));
            }
            if (searchEl) {
                searchEl.focus();
                renderMobileFgAc('');
            }
        }

        document.addEventListener('click', function(e) {
            if (!e.target.closest('.pkg-ac-wrap')) {
                const listEl = document.getElementById('fgAcList');
                if (listEl) listEl.style.display = 'none';
            }
        });

        document.addEventListener('DOMContentLoaded', function() {
            @if(old('kemasan_tambahan') && is_array(old('kemasan_tambahan')))
                @foreach(old('kemasan_tambahan') as $item)
                    addKemasanTambahanRow('{{ $item['barang_id'] ?? '' }}', '{{ $item['qty'] ?? '' }}');
                @endforeach
            @endif

            const formEl = document.getElementById('formLaporanKemas');
            if (formEl) {
                formEl.addEventListener('submit', function(e) {
                    const hiddenEl = document.getElementById('barang_jadi_id');
                    const searchEl = document.getElementById('barang_jadi_search');
                    if (hiddenEl && !hiddenEl.value) {
                        e.preventDefault();
                        if (searchEl) {
                            searchEl.focus();
                            renderMobileFgAc(searchEl.value);
                        }
                        alert('Pilih Produk Jadi (FG) dari daftar rekomendasi terlebih dahulu.');
                    }
                });
            }

            initMobilePackBppbAutoMatch();
        });

        let mobilePackMatchedBppbs = [];

        function applyMatchedMobilePackBppb(spk) {
            const hid = document.getElementById('mobile_pack_pakai_id');
            if (hid && spk) hid.value = spk.pakai_id;
            if (!spk || !Array.isArray(spk.items)) return;

            const setSelectVal = (id, barangId) => {
                const el = document.getElementById(id);
                if (!el || !barangId) return false;
                const opt = Array.from(el.options).find(o => String(o.value) === String(barangId));
                if (opt) {
                    el.value = opt.value;
                    el.dispatchEvent(new Event('change'));
                    return true;
                }
                return false;
            };

            const hidWipId = document.getElementById('hidden_wip_barang_id');
            const hidWipBatch = document.getElementById('hidden_wip_batch_no');
            const wipQtyEl = document.getElementById('wip_qty_kg');
            const wipSatInput = document.getElementById('inputWipSatuan');
            const wipItems = spk.items.filter(it => it.kategori === 'WIP');

            if (wipItems.length > 0) {
                const firstWip = wipItems[0];
                const totalWipQty = wipItems.reduce((sum, it) => sum + Number(it.qty_raw || 0), 0);
                if (hidWipId) hidWipId.value = firstWip.barang_id;
                if (hidWipBatch) hidWipBatch.value = firstWip.batch_no || '';
                if (wipQtyEl) wipQtyEl.value = totalWipQty;
                if (wipSatInput) wipSatInput.value = firstWip.sat || 'KG';
            } else {
                resetMobileWipReadonly();
            }

            const bumbuItem = spk.items.find(it => it.kategori === 'BUMBU');
            if (bumbuItem) {
                const qtyEl = document.getElementById('bumbu_qty_kg');
                if (qtyEl && bumbuItem.qty_raw > 0) qtyEl.value = bumbuItem.qty_raw;
                setSelectVal('bumbu_barang_id', bumbuItem.barang_id);
                refreshMaterialBufferHint('bumbu_barang_id', 'bumbu_qty_kg', 'bumbuBufferHint');
            }

            const plastikItem = spk.items.find(it => it.kategori === 'PLASTIK');
            if (plastikItem) {
                const qtyEl = document.getElementById('plastik_qty');
                if (qtyEl && plastikItem.qty_raw > 0) qtyEl.value = plastikItem.qty_raw;
                setSelectVal('plastik_barang_id', plastikItem.barang_id);
                refreshMaterialBufferHint('plastik_barang_id', 'plastik_qty', 'plastikBufferHint');
            }

            const kartonItem = spk.items.find(it => it.kategori === 'KARTON');
            if (kartonItem) {
                setSelectVal('karton_barang_id', kartonItem.barang_id);
                const isPuteran = String(kartonItem.nama || '').toUpperCase().includes('PUTERAN');
                const targetInput = document.getElementById(isPuteran ? 'karton_puteran_qty' : 'karton_baru_qty');
                if (targetInput && kartonItem.qty_raw > 0) {
                    targetInput.value = kartonItem.qty_raw;
                    if (typeof updateKartonTotal === 'function') updateKartonTotal();
                }
            }

            const lakbanItem = spk.items.find(it => it.kategori === 'LAKBAN');
            if (lakbanItem) {
                setSelectVal('lakban_barang_id', lakbanItem.barang_id);
            }

            const expItem = spk.items.find(it => it.kategori === 'EXPIRED');
            if (expItem) {
                setSelectVal('expired_barang_id', expItem.barang_id);
                const qtyEl = document.getElementById('expired_qty');
                if (qtyEl && expItem.qty_raw > 0) qtyEl.value = expItem.qty_raw;
            }
        }

        function resetMobileWipReadonly() {
            const hidWipId = document.getElementById('hidden_wip_barang_id');
            const hidWipBatch = document.getElementById('hidden_wip_batch_no');
            const wipQtyEl = document.getElementById('wip_qty_kg');
            if (hidWipId) hidWipId.value = '';
            if (hidWipBatch) hidWipBatch.value = '';
            if (wipQtyEl) wipQtyEl.value = 0;
        }

        function selectMobilePackBppb(pakaiId) {
            const found = mobilePackMatchedBppbs.find(x => String(x.pakai_id) === String(pakaiId));
            if (found) applyMatchedMobilePackBppb(found);
        }

        async function matchMobilePackBppb() {
            const card = document.getElementById('mobilePackBppbCard');
            const hid = document.getElementById('mobile_pack_pakai_id');
            const tgl = document.getElementById('tgl_kemas')?.value || '';
            const shift = document.getElementById('inputShift')?.value || '';
            const fgId = document.getElementById('barang_jadi_id')?.value || '';
            if (!card || !hid) return;

            if (!tgl || !fgId) {
                hid.value = '';
                resetMobileWipReadonly();
                card.style.background = '#f8fafc';
                card.style.borderColor = '#cbd5e1';
                card.style.color = '#475569';
                card.innerHTML = 'Pilih <strong>Tanggal</strong>, <strong>Shift</strong>, dan <strong>Produk Jadi</strong> untuk mencocokkan BPPB Lini Packaging dari Gudang.';
                return;
            }

            try {
                const url = `{{ route('produksi.packaging.ajax-match-bppb') }}?tanggal=${encodeURIComponent(tgl)}&shift=${encodeURIComponent(shift)}&barang_jadi_id=${encodeURIComponent(fgId)}`;
                const res = await fetch(url, { headers: { 'Accept': 'application/json' } });
                const json = await res.json();
                const list = Array.isArray(json.matched) ? json.matched : [];
                mobilePackMatchedBppbs = list;

                if (list.length === 0) {
                    hid.value = '';
                    resetMobileWipReadonly('Belum ada BPPB Lini Packaging dari Gudang untuk tanggal, shift, dan produk ini.');
                    card.style.background = '#fffbeb';
                    card.style.borderColor = '#fde68a';
                    card.style.color = '#92400e';
                    card.innerHTML = `Belum ada BPPB Lini Packaging dari Gudang untuk <strong>${tgl}</strong> (Shift ${shift || '-'}). Hubungi admin gudang jika bahan dikeluarkan lewat BPPB.`;
                    return;
                }

                const exactMatch = list.find(x => x.is_exact_match);
                const prevVal = hid.value;
                const chosen = exactMatch || list.find(x => String(x.pakai_id) === String(prevVal)) || list[0];
                applyMatchedMobilePackBppb(chosen);

                const renderItems = (items) => {
                    if (!Array.isArray(items) || items.length === 0) return '<div style="color:#64748b;">Tidak ada rincian bahan.</div>';
                    return items.map(it => `<div style="display:flex;justify-content:space-between;gap:0.4rem;"><span>&bull; ${it.nama}${it.batch_no ? ' <span style="color:#64748b;font-family:monospace;">(' + it.batch_no + ')</span>' : ''}</span><strong>${it.qty} ${it.sat}</strong></div>`).join('');
                };

                const renderScope = (pk) => {
                    if (pk.is_exact_match) return `<span style="font-size:0.68rem;font-weight:700;padding:1px 6px;border-radius:999px;background:#dbeafe;color:#1d4ed8;">Khusus Produk Ini</span>`;
                    if (pk.target_barang_nm) return `<span style="font-size:0.68rem;font-weight:700;padding:1px 6px;border-radius:999px;background:#fef3c7;color:#92400e;">${pk.target_barang_nm}</span>`;
                    return `<span style="font-size:0.68rem;font-weight:600;padding:1px 6px;border-radius:999px;background:#f1f5f9;color:#475569;">Umum</span>`;
                };

                if (list.length === 1) {
                    card.style.background = '#ecfdf5';
                    card.style.borderColor = '#a7f3d0';
                    card.style.color = '#065f46';
                    card.innerHTML = `
                        <div style="display:flex;justify-content:space-between;align-items:center;gap:0.4rem;flex-wrap:wrap;margin-bottom:0.35rem;">
                            <strong>Terhubung BPPB: ${chosen.pakai_no}</strong>
                            ${renderScope(chosen)}
                        </div>
                        <div style="background:#fff;border:1px solid #d1fae5;border-radius:6px;padding:0.4rem 0.6rem;color:#334155;font-size:0.74rem;">
                            ${renderItems(chosen.items)}
                        </div>
                    `;
                } else {
                    card.style.background = '#ecfdf5';
                    card.style.borderColor = '#a7f3d0';
                    card.style.color = '#065f46';
                    card.innerHTML = `
                        <div style="font-weight:700;margin-bottom:0.35rem;">Ditemukan ${list.length} BPPB Lini Packaging:</div>
                        <div style="display:flex;flex-direction:column;gap:0.35rem;">
                            ${list.map(pk => `
                                <label style="display:block;background:#fff;border:1px solid ${pk.is_exact_match ? '#93c5fd' : '#d1fae5'};border-radius:8px;padding:0.45rem 0.6rem;cursor:pointer;color:#0f172a;">
                                    <div style="display:flex;align-items:center;gap:0.35rem;flex-wrap:wrap;font-weight:700;margin-bottom:0.2rem;">
                                        <input type="radio" name="mobile_pack_bppb_pick" value="${pk.pakai_id}" ${String(pk.pakai_id) === String(chosen.pakai_id) ? 'checked' : ''} onchange="selectMobilePackBppb(this.value)">
                                        <span>${pk.pakai_no}</span>
                                        ${renderScope(pk)}
                                    </div>
                                    <div style="font-size:0.72rem;color:#475569;padding-left:1.1rem;">${renderItems(pk.items)}</div>
                                </label>
                            `).join('')}
                        </div>
                    `;
                }
            } catch (e) {
                card.style.background = '#f8fafc';
                card.style.borderColor = '#cbd5e1';
                card.style.color = '#64748b';
                card.innerHTML = 'Gagal memeriksa BPPB Lini Packaging.';
            }
        }

        const materialBufferCache = {};

        async function refreshMaterialBufferHint(selectId, qtyId, hintId) {
            const sel = document.getElementById(selectId);
            const qtyEl = document.getElementById(qtyId);
            const hint = document.getElementById(hintId);
            if (!sel || !hint) return;

            const barangId = sel.value || '';
            const pakaiId = document.getElementById('mobile_pack_pakai_id')?.value || '';
            if (!barangId) {
                hint.style.display = 'none';
                return;
            }

            try {
                const cacheKey = `${barangId}_${pakaiId}`;
                let info = materialBufferCache[cacheKey];
                if (!info) {
                    const url = `{{ route('produksi.packaging.ajax-material-buffer') }}?barang_id=${encodeURIComponent(barangId)}&pakai_id=${encodeURIComponent(pakaiId)}`;
                    const res = await fetch(url, { headers: { 'Accept': 'application/json' } });
                    const json = await res.json();
                    info = { saldo: Number(json.saldo || 0), satuan: json.satuan || '' };
                    materialBufferCache[cacheKey] = info;
                }
                renderMaterialBufferText(info, qtyEl, hint);
            } catch (e) {
                hint.style.display = 'none';
            }
        }

        function renderMaterialBufferText(info, qtyEl, hint) {
            if (!hint || !info) return;
            const rawVal = String(qtyEl?.value ?? '').replace(',', '.').trim();
            const parsed = parseFloat(rawVal);
            const pakai = Number.isFinite(parsed) && parsed > 0 ? parsed : 0;
            const saldo = Number(info.saldo || 0);
            const sisaSetelah = Math.max(0, Math.round((saldo - pakai) * 100) / 100);
            const fmt = v => Number(v).toLocaleString('id-ID', { maximumFractionDigits: 2 });

            hint.dataset.saldo = String(saldo);
            hint.dataset.satuan = info.satuan || '';
            hint.style.display = 'block';
            hint.innerHTML = `Tersedia di ruang kemas: <strong>${fmt(saldo)} ${info.satuan}</strong> &bull; Estimasi sisa setelah pakai: <strong>${fmt(sisaSetelah)} ${info.satuan}</strong>`;
        }

        function bindMaterialBufferQtyEvents(selectId, qtyId, hintId) {
            const sel = document.getElementById(selectId);
            const qtyEl = document.getElementById(qtyId);
            const hint = document.getElementById(hintId);
            if (!qtyEl) return;

            const recalc = () => {
                const key = `${sel?.value || ''}_${document.getElementById('mobile_pack_pakai_id')?.value || ''}`;
                let info = materialBufferCache[key];
                if (!info && hint && hint.dataset.saldo !== undefined) {
                    info = { saldo: Number(hint.dataset.saldo || 0), satuan: hint.dataset.satuan || '' };
                }
                if (info) {
                    renderMaterialBufferText(info, qtyEl, hint);
                } else if (sel?.value) {
                    refreshMaterialBufferHint(selectId, qtyId, hintId);
                }
            };

            ['input', 'change', 'keyup'].forEach(evt => qtyEl.addEventListener(evt, recalc));
        }

        function initMobilePackBppbAutoMatch() {
            const tglEl = document.getElementById('tgl_kemas');
            if (tglEl) tglEl.addEventListener('change', matchMobilePackBppb);
            const fgEl = document.getElementById('barang_jadi_id');
            if (fgEl) fgEl.addEventListener('change', matchMobilePackBppb);
            document.querySelectorAll('.pkg-shift-btn').forEach(btn => {
                btn.addEventListener('click', () => setTimeout(matchMobilePackBppb, 60));
            });

            const bumbuSel = document.getElementById('bumbu_barang_id');
            if (bumbuSel) bumbuSel.addEventListener('change', () => refreshMaterialBufferHint('bumbu_barang_id', 'bumbu_qty_kg', 'bumbuBufferHint'));
            bindMaterialBufferQtyEvents('bumbu_barang_id', 'bumbu_qty_kg', 'bumbuBufferHint');

            const plastikSel = document.getElementById('plastik_barang_id');
            if (plastikSel) plastikSel.addEventListener('change', () => refreshMaterialBufferHint('plastik_barang_id', 'plastik_qty', 'plastikBufferHint'));
            bindMaterialBufferQtyEvents('plastik_barang_id', 'plastik_qty', 'plastikBufferHint');

            matchMobilePackBppb();
        }
    </script>
    <script src="{{ asset('js/produksi/packaging_operator/packaging-operator.js') }}"></script>
@endpush
