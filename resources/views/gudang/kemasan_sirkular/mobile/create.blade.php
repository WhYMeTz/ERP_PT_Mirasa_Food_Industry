@extends('layouts.sirkular-mobile')

@section('title', 'Input Penerimaan Karton Balikan - PT Mirasa')

@section('content')
<style>
    .sirk-kpi-grid {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 0.55rem;
        margin-bottom: 1rem;
    }
    .sirk-kpi-box {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 0.7rem 0.65rem;
        text-align: center;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.03);
    }
    .sirk-kpi-lbl {
        font-size: 0.66rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        color: #64748b;
        margin-bottom: 0.25rem;
    }
    .sirk-kpi-val {
        font-size: 1.25rem;
        font-weight: 800;
        color: #0f172a;
        font-variant-numeric: tabular-nums;
        line-height: 1.15;
    }
    .sirk-two-col {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 0.65rem;
    }
    @media (max-width: 440px) {
        .sirk-two-col {
            grid-template-columns: 1fr;
        }
    }
    .sirk-doc-chip {
        font-size: 0.7rem;
        font-weight: 700;
        font-family: monospace;
        color: #334155;
        background: #f1f5f9;
        border: 1px solid #cbd5e1;
        padding: 0.18rem 0.5rem;
        border-radius: 9999px;
        white-space: nowrap;
    }
    .sirk-toolbar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.5rem;
        margin-bottom: 0.85rem;
        flex-wrap: wrap;
    }
    .sirk-btn-autofill {
        display: inline-flex;
        align-items: center;
        gap: 0.35rem;
        min-height: 38px;
        padding: 0 0.85rem;
        background: #0f172a;
        color: #ffffff;
        border: 1px solid #0f172a;
        border-radius: 10px;
        font-size: 0.78rem;
        font-weight: 700;
        cursor: pointer;
        -webkit-tap-highlight-color: transparent;
    }
    .sirk-btn-autofill:active {
        background: #1e293b;
        transform: scale(0.98);
    }
    .sirk-btn-reset {
        display: inline-flex;
        align-items: center;
        min-height: 38px;
        padding: 0 0.8rem;
        background: #ffffff;
        color: #475569;
        border: 1px solid #cbd5e1;
        border-radius: 10px;
        font-size: 0.78rem;
        font-weight: 600;
        cursor: pointer;
    }
    .sirk-sortir-card {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 0.85rem;
        margin-bottom: 0.75rem;
    }
    .sirk-sortir-head {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 0.5rem;
        margin-bottom: 0.55rem;
    }
    .sirk-sortir-title {
        font-size: 0.88rem;
        font-weight: 700;
        color: #0f172a;
    }
    .sirk-sortir-sub {
        font-size: 0.74rem;
        color: #64748b;
        margin-top: 0.15rem;
    }
    .sirk-sku-pill {
        font-family: monospace;
        font-size: 0.68rem;
        font-weight: 700;
        padding: 0.18rem 0.5rem;
        border-radius: 6px;
        background: #ffffff;
        color: #334155;
        border: 1px solid #cbd5e1;
        white-space: nowrap;
        flex-shrink: 0;
    }
    .sirk-sku-pill-reject {
        background: #fef2f2;
        color: #991b1b;
        border-color: #fecaca;
    }
    .sirk-num-input[type="number"]::-webkit-inner-spin-button,
    .sirk-num-input[type="number"]::-webkit-outer-spin-button {
        -webkit-appearance: none;
        margin: 0;
    }
    .sirk-num-input[type="number"] {
        -moz-appearance: textfield;
        appearance: textfield;
    }
    .sirk-tally-bar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.5rem;
        padding: 0.75rem 0.9rem;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        font-size: 0.8rem;
    }
    .sirk-submit-btn {
        width: 100%;
        min-height: 48px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 0.5rem;
        background: #0f172a;
        color: #ffffff;
        border: none;
        border-radius: 12px;
        font-size: 0.92rem;
        font-weight: 700;
        cursor: pointer;
        box-shadow: 0 6px 16px -4px rgba(15, 23, 42, 0.35);
        transition: all 0.15s ease;
    }
    .sirk-submit-btn:active {
        background: #1e293b;
        transform: scale(0.99);
    }
    .sirk-do-picker-box {
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        background: #f8fafc;
        padding: 0.65rem;
    }
    .sirk-do-search-row {
        display: flex;
        align-items: center;
        gap: 0.45rem;
        margin-bottom: 0.5rem;
    }
    .sirk-do-chips-wrap {
        display: flex;
        flex-wrap: wrap;
        gap: 0.35rem;
        margin-bottom: 0.5rem;
    }
    .sirk-do-chip {
        display: inline-flex;
        align-items: center;
        gap: 0.3rem;
        background: #0f172a;
        color: #ffffff;
        font-size: 0.72rem;
        font-weight: 700;
        font-family: monospace;
        padding: 0.25rem 0.55rem;
        border-radius: 9999px;
    }
    .sirk-do-chip button {
        background: none;
        border: none;
        color: #cbd5e1;
        cursor: pointer;
        padding: 0;
        font-size: 0.85rem;
        line-height: 1;
    }
    .sirk-do-list {
        max-height: 195px;
        overflow-y: auto;
        display: flex;
        flex-direction: column;
        gap: 0.4rem;
    }
    .sirk-do-item {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.5rem;
        padding: 0.55rem 0.7rem;
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        cursor: pointer;
        transition: all 0.12s ease;
        user-select: none;
        -webkit-tap-highlight-color: transparent;
    }
    .sirk-do-item.selected {
        border-color: #0f172a;
        background: #f1f5f9;
    }
    .sirk-do-check {
        width: 18px;
        height: 18px;
        border-radius: 5px;
        border: 1.5px solid #cbd5e1;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        background: #ffffff;
        color: #ffffff;
        font-size: 0.72rem;
        font-weight: 800;
    }
    .sirk-do-item.selected .sirk-do-check {
        background: #0f172a;
        border-color: #0f172a;
    }
</style>

<form action="{{ route('gudang.kemasan-sirkular.store') }}" method="POST" id="formMobileSirkular">
    @csrf
    <input type="hidden" name="view" value="mobile">
    <input type="hidden" name="sirkular_no" value="{{ $sirkularNo }}">
    <input type="hidden" name="sirkular_tgl" value="{{ date('Y-m-d') }}">

    {{-- JUDUL HALAMAN FORM (STANDAR MOBILE PENGEMASAN / PRODUKSI) --}}
    <div class="pkg-page-header">
        <div class="pkg-page-title-row" style="display: flex; align-items: center; justify-content: space-between; gap: 0.5rem; flex-wrap: wrap;">
            <h1 class="pkg-page-title">
                <span>Penerimaan Karton Balikan</span>
            </h1>
            <span class="sirk-doc-chip">{{ $sirkularNo }}</span>
        </div>
        <p class="pkg-page-subtitle">
            Sortir fisik kardus balikan di pintu bongkar muat &bull; Otomatis masuk Kartu Stok Gudang
        </p>
    </div>

    {{-- LIVE REKONSILIASI KPI BAR (MONOKROM OBSIDIAN SLATE) --}}
    <div class="sirk-kpi-grid">
        <div class="sirk-kpi-box">
            <div class="sirk-kpi-lbl">Total Kirim (DO)</div>
            <div class="sirk-kpi-val" id="m_stat_kirim">0</div>
        </div>
        <div class="sirk-kpi-box">
            <div class="sirk-kpi-lbl">Fisik Kembali</div>
            <div class="sirk-kpi-val" id="m_stat_kembali">0</div>
        </div>
        <div class="sirk-kpi-box">
            <div class="sirk-kpi-lbl">Selisih DO</div>
            <div class="sirk-kpi-val" id="m_stat_selisih">0</div>
        </div>
    </div>

    @if (isset($errors) && $errors->any())
        <div class="pkg-alert pkg-alert-error" style="flex-direction: column; align-items: flex-start; gap: 0.35rem;">
            <div style="font-weight: 800; font-size: 0.84rem;">Harap periksa isian formulir:</div>
            <ul style="margin: 0; padding-left: 1.15rem; font-size: 0.78rem;">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- SEKSI 1: SURAT JALAN & INFO KENDARAAN --}}
    <div class="pkg-card-section">
        <h2 class="pkg-section-title">
            <span class="pkg-section-num">1</span>
            <span>Surat Jalan &amp; Info Kendaraan</span>
        </h2>

        <div class="pkg-form-group">
            <label for="m_customer_id" class="pkg-label">Customer / Pengirim</label>
            <select name="customer_id" id="m_customer_id" class="pkg-input">
                <option value="">-- Pilih Customer / Pengirim --</option>
                @foreach ($customers as $c)
                    <option value="{{ $c->customer_id }}" {{ old('customer_id') == $c->customer_id ? 'selected' : '' }}>
                        {{ $c->customer_nm }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="pkg-form-group">
            <label for="m_gudang_id" class="pkg-label">Disimpan ke Gudang <span class="pkg-label-req">*</span></label>
            <select name="gudang_id" id="m_gudang_id" class="pkg-input" required>
                <option value="">-- Pilih Gudang Penyimpanan --</option>
                @foreach ($gudangs as $g)
                    <option value="{{ $g->gudang_id }}" {{ old('gudang_id') == $g->gudang_id ? 'selected' : '' }}>
                        {{ $g->gudang_nm }}
                    </option>
                @endforeach
            </select>
        </div>

        {{-- PILIH REFERENSI SURAT JALAN DO (OPSIONAL: BISA KOSONG, 1, ATAU BANYAK DO) --}}
        <div id="sirkDoPickerWrap" class="pkg-form-group">
            <div style="display: flex; align-items: center; justify-content: space-between; gap: 0.5rem; margin-bottom: 0.35rem;">
                <label for="m_do_search" class="pkg-label" style="margin-bottom: 0;">
                    Ref. Surat Jalan Pengiriman (Opsional &bull; Bisa Pilih Banyak)
                </label>
                <span id="m_do_selected_badge" style="font-size: 0.7rem; font-weight: 700; color: #475569;">Akumulatif / Tanpa DO</span>
            </div>

            <div class="sirk-do-picker-box">
                <div class="sirk-do-search-row">
                    <input type="text" id="m_do_search" class="pkg-input" style="min-height: 38px; font-size: 0.82rem;" placeholder="Ketik no. SJ atau nama customer..." autocomplete="off">
                    <button type="button" id="btnClearSelectedDo" class="sirk-btn-reset" style="display: none; min-height: 38px; padding: 0 0.65rem;" onclick="clearAllSelectedDo()">Reset</button>
                </div>

                {{-- Chip DO terpilih & hidden inputs pengeluaran_ids[] --}}
                <div id="m_do_selected_chips" class="sirk-do-chips-wrap" style="display: none;"></div>
                <div id="m_do_hidden_inputs"></div>

                {{-- Daftar checklist DO ramah sentuh --}}
                <div id="m_do_list" class="sirk-do-list">
                    @forelse ($pengeluaranList as $p)
                        <div class="sirk-do-item"
                             data-id="{{ $p->pengeluaran_id }}"
                             data-no="{{ $p->pengeluaran_no }}"
                             data-customer-id="{{ $p->customer_id }}"
                             data-customer-nm="{{ $p->customer?->customer_nm ?? '-' }}"
                             data-supir="{{ $p->supir_nm ?? '' }}"
                             data-nopol="{{ $p->nopol_kendaraan ?? '' }}"
                             data-ekspedisi="{{ $p->ekspedisi_nm ?? '' }}"
                             data-qty="{{ (float) ($p->total_qty ?? 0) }}"
                             data-search="{{ strtolower(($p->pengeluaran_no ?? '') . ' ' . ($p->customer?->customer_nm ?? '')) }}"
                             onclick="toggleDoSelection(this)">
                            <div style="display: flex; align-items: center; gap: 0.55rem; min-width: 0;">
                                <span class="sirk-do-check">&#10003;</span>
                                <div style="min-width: 0;">
                                    <div style="font-family: monospace; font-weight: 700; font-size: 0.8rem; color: #0f172a;">{{ $p->pengeluaran_no }}</div>
                                    <div style="font-size: 0.71rem; color: #64748b; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                                        {{ $p->customer?->customer_nm ?? '-' }} &bull; {{ \Carbon\Carbon::parse($p->pengeluaran_tgl)->format('d/m/Y') }}
                                    </div>
                                </div>
                            </div>
                            <span style="font-size: 0.74rem; font-weight: 700; color: #0f172a; white-space: nowrap; flex-shrink: 0;">
                                {{ number_format($p->total_qty, 0, ',', '.') }} Box
                            </span>
                        </div>
                    @empty
                        <div style="text-align: center; padding: 0.75rem; font-size: 0.76rem; color: #94a3b8;">
                            Tidak ada Surat Jalan aktif yang menunggu balikan.
                        </div>
                    @endforelse
                </div>
            </div>
        </div>

        {{-- NO. SJ BALIK / BERITA ACARA CUSTOMER --}}
        <div class="pkg-form-group">
            <label for="m_surat_jalan_customer_no" class="pkg-label">No. SJ Balik / Berita Acara Customer (Opsional)</label>
            <input type="text" name="surat_jalan_customer_no" id="m_surat_jalan_customer_no" value="{{ old('surat_jalan_customer_no') }}" class="pkg-input" placeholder="Contoh: BA-IFM-20261222-01">
        </div>

        <div class="sirk-two-col">
            <div class="pkg-form-group" style="margin-bottom: 0;">
                <label for="m_supir_nm" class="pkg-label">Nama Sopir / Pembawa</label>
                <input type="text" name="supir_nm" id="m_supir_nm" value="{{ old('supir_nm') }}" class="pkg-input" placeholder="Nama pengemudi / petugas">
            </div>
            <div class="pkg-form-group" style="margin-bottom: 0;">
                <label for="m_nopol_kendaraan" class="pkg-label">Plat Nomor Truk / Mobil</label>
                <input type="text" name="nopol_kendaraan" id="m_nopol_kendaraan" value="{{ old('nopol_kendaraan') }}" class="pkg-input" placeholder="Contoh: B 9123 KPS" style="font-weight: 700;">
            </div>
        </div>

        <input type="hidden" name="ekspedisi_nm" id="m_ekspedisi_nm" value="{{ old('ekspedisi_nm', 'Internal Mirasa') }}">
    </div>

    {{-- SEKSI 2: HASIL HITUNG KARDUS BALIKAN --}}
    <div class="pkg-card-section">
        <div style="display: flex; align-items: center; justify-content: space-between; gap: 0.5rem; flex-wrap: wrap; margin-bottom: 0.85rem;">
            <h2 class="pkg-section-title" style="margin-bottom: 0;">
                <span class="pkg-section-num">2</span>
                <span>Hasil Hitung Kardus Balikan</span>
            </h2>
            <span class="sirk-doc-chip">{{ $barangKartonBaru?->barang_nm ?? 'Kemasan Sirkular' }}</span>
        </div>

        {{-- TOOLBAR AUTO-FILL & RESET --}}
        <div class="sirk-toolbar">
            <button type="button" class="sirk-btn-autofill" onclick="setAllFromDo()" title="Isi otomatis sesuai total surat jalan">
                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                <span>Sesuai Surat Jalan (<span id="chip_kirim_target">0</span> Box)</span>
            </button>
            <button type="button" class="sirk-btn-reset" onclick="resetAllSortir()">
                Kosongkan
            </button>
        </div>

        {{-- HIDDEN MASTER ID & KIRIM QTY (100% SSOT MASTER BARANG) --}}
        <input type="hidden" name="items[0][barang_asal_id]" value="{{ $barangKartonBaru?->barang_id }}">
        <input type="hidden" name="items[0][barang_mulus_id]" value="{{ $barangKartonPuteran?->barang_id }}">
        <input type="hidden" name="items[0][barang_bmg_id]" value="{{ $barangKartonBmg?->barang_id }}">
        <input type="hidden" name="items[0][barang_rusak_id]" value="{{ $barangKartonReject?->barang_id }}">
        <input type="hidden" name="items[0][kirim_qty]" id="m_kirim_qty" value="{{ old('items.0.kirim_qty', 0) }}">
        <input type="hidden" name="items[0][kembali_qty]" id="m_kembali_qty" value="{{ old('items.0.kembali_qty', 0) }}">
        <input type="hidden" name="items[0][baru_qty]" id="m_baru_qty" value="0">
        <input type="hidden" name="items[0][bmg_qty]" id="m_bmg_qty" value="0">
        <input type="hidden" name="items[0][puteran_ke]" id="m_puteran_ke" value="{{ old('items.0.puteran_ke', 1) }}">
        <input type="hidden" name="items[0][afkir_siklus_qty]" id="m_afkir_siklus_qty" value="{{ old('items.0.afkir_siklus_qty', 0) }}">

        {{-- ITEM 1: KARDUS BAGUS / LAYAK PAKAI --}}
        <div class="sirk-sortir-card">
            <div class="sirk-sortir-head">
                <div>
                    <div class="sirk-sortir-title">1. Kardus Bagus / Layak Pakai</div>
                    <div class="sirk-sortir-sub">Kondisi bersih &amp; siap dipakai produksi lagi</div>
                </div>
                <span class="sirk-sku-pill">{{ $barangKartonPuteran?->barang_cd ?? '-' }}</span>
            </div>
            <div class="pkg-input-suffix-wrapper">
                <input type="number" inputmode="numeric" step="1" min="0" name="items[0][mulus_qty]" id="m_mulus_qty" value="{{ old('items.0.mulus_qty', 0) }}" class="pkg-input sirk-num-input" placeholder="0" oninput="calcMobileSortir()" onfocus="this.select()">
                <span class="pkg-input-suffix">Pcs</span>
            </div>
        </div>

        {{-- ITEM 2: KARDUS RUSAK / AFKIR --}}
        <div class="sirk-sortir-card">
            <div class="sirk-sortir-head">
                <div>
                    <div class="sirk-sortir-title">2. Kardus Rusak / Afkir</div>
                    <div class="sirk-sortir-sub">Kondisi sobek, basah, atau tidak layak</div>
                </div>
                <span class="sirk-sku-pill sirk-sku-pill-reject">{{ $barangKartonReject?->barang_cd ?? '-' }}</span>
            </div>
            <div class="pkg-input-suffix-wrapper">
                <input type="number" inputmode="numeric" step="1" min="0" name="items[0][rusak_qty]" id="m_rusak_qty" value="{{ old('items.0.rusak_qty', 0) }}" class="pkg-input sirk-num-input" placeholder="0" oninput="calcMobileSortir()" onfocus="this.select()">
                <span class="pkg-input-suffix">Pcs</span>
            </div>
        </div>

        {{-- SUMMARY TALLY FOOTER --}}
        <div class="sirk-tally-bar">
            <div>
                <span style="color: #64748b; font-weight: 600;">Total Diterima:</span>
                <strong id="textFooterKembali" style="color: #0f172a; margin-left: 0.25rem;">0 Pcs</strong>
            </div>
            <div>
                <span style="color: #64748b; font-weight: 600;">Selisih Kurang:</span>
                <strong id="textFooterSelisih" style="color: #0f172a; margin-left: 0.25rem;">0 Pcs</strong>
            </div>
        </div>
    </div>

    {{-- SEKSI 3: CATATAN TAMBAHAN --}}
    <div class="pkg-card-section">
        <h2 class="pkg-section-title">
            <span class="pkg-section-num">3</span>
            <span>Catatan Tambahan (Opsional)</span>
        </h2>
        <div class="pkg-form-group" style="margin-bottom: 0;">
            <textarea name="catatan_txt" id="m_catatan_txt" rows="2" class="pkg-input" style="height: auto; padding: 0.65rem 0.85rem;" placeholder="Tuliskan kondisi fisik muatan, lakban sobek, kardus basah, atau keterangan selisih jika ada...">{{ old('catatan_txt') }}</textarea>
        </div>
    </div>

    {{-- TOMBOL SIMPAN UTAMA --}}
    <div style="margin-top: 1rem;">
        <button type="submit" id="btnBottomSubmit" class="sirk-submit-btn">
            <svg width="19" height="19" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
            <span>Simpan Penerimaan Karton Balikan</span>
        </button>
    </div>
</form>
@endsection

@push('scripts')
    <script>
        window.appConfig = {
            ajaxPengeluaranUrl: "{{ route('gudang.kemasan-sirkular.ajax-pengeluaran-detail', ':id') }}"
        };
    </script>
    <script src="{{ asset('js/gudang/kemasan_sirkular/sirkular-mobile.js') }}?v={{ filemtime(public_path('js/gudang/kemasan_sirkular/sirkular-mobile.js')) }}"></script>
@endpush
