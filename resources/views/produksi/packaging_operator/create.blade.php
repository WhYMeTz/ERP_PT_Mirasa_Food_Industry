@extends('layouts.packaging-mobile')

@section('title', 'Input Laporan Pengemasan Lapangan - PT Mirasa')

@section('content')
<style>
    .pkg-input[type="number"]::-webkit-inner-spin-button,
    .pkg-input[type="number"]::-webkit-outer-spin-button {
        -webkit-appearance: none;
        margin: 0;
    }
    .pkg-input[type="number"] {
        -moz-appearance: textfield;
        appearance: textfield;
    }
    .pkg-pack-action-row {
        display: flex;
        align-items: stretch;
        gap: 0.5rem;
    }
    .pkg-pack-action-row .pkg-input-suffix-wrapper {
        flex: 1;
        min-width: 0;
    }
    .pkg-btn-pakai-semua {
        background: #0f172a;
        color: #ffffff;
        font-size: 0.8rem;
        font-weight: 700;
        padding: 0 0.95rem;
        min-height: 44px;
        border-radius: 10px;
        border: 1px solid #0f172a;
        cursor: pointer;
        white-space: nowrap;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        -webkit-tap-highlight-color: transparent;
    }
    .pkg-btn-pakai-semua:active {
        background: #1e293b;
        transform: scale(0.98);
    }
</style>
<form action="{{ route('produksi.packaging.mobile.store') }}" method="POST" id="formLaporanKemas">
    @csrf

    {{-- JUDUL HALAMAN FORM --}}
    <div class="pkg-page-header">
        <div class="pkg-page-title-row" style="display: flex; align-items: center; justify-content: space-between; gap: 0.5rem; flex-wrap: wrap;">
            <h1 class="pkg-page-title">
                <span>Laporan Pengemasan</span>
            </h1>
            <span id="erpDraftBadge" class="erp-draft-badge" style="display: none;" title="Perubahan formulir tersimpan sementara di browser">
                <span class="erp-draft-dot" aria-hidden="true"></span>
                <span>Draft Tersimpan</span>
            </span>
        </div>
        <p class="pkg-page-subtitle">
            Pencatatan real-time operator lapangan &bull; Otomatis masuk antrean Verifikasi Gudang FG
        </p>
    </div>

    @include('penjualan.partials.auto-draft-banner', [
        'message' => 'Draft laporan pengemasan sebelumnya dipulihkan secara otomatis.'
    ])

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

        {{-- Nama Leader / Operator (Ketik-Langsung Autocomplete) --}}
        @php
            $oldKarId = old('karyawan_id');
            $oldKarObj = $oldKarId ? $karyawanList->firstWhere('karyawan_id', (int) $oldKarId) : null;
            $oldKarLabel = $oldKarObj ? ($oldKarObj->karyawan_nm . ' (' . ($oldKarObj->nik ?: 'Operator') . ')') : '';
            $oldKarNama = $oldKarObj ? $oldKarObj->karyawan_nm : old('operator_nama', '');
        @endphp
        <div class="pkg-form-group">
            <label class="pkg-label" for="karyawan_search">Nama Leader / Operator Kemas <span class="pkg-label-req">*</span></label>
            <div class="pkg-ac-wrap" style="position: relative;">
                <input type="hidden" id="karyawan_id" name="karyawan_id" value="{{ $oldKarId }}">
                <input type="hidden" id="operator_nama" name="operator_nama" value="{{ $oldKarNama }}">
                <input type="text"
                    id="karyawan_search"
                    class="pkg-input"
                    autocomplete="off"
                    placeholder="Ketik nama / kode karyawan (misal: ahmad, KRY)..."
                    value="{{ $oldKarLabel }}"
                    onfocus="showMobileKarAc()"
                    oninput="filterMobileKarAc(this.value)"
                    style="padding-right: 2.25rem;"
                    required>
                <button type="button"
                    id="btnClearMobileKar"
                    onclick="clearMobileKarAc()"
                    aria-label="Hapus pilihan karyawan"
                    style="display: {{ $oldKarLabel ? 'flex' : 'none' }}; position: absolute; right: 0.5rem; top: 50%; transform: translateY(-50%); width: 26px; height: 26px; border: none; background: #f1f5f9; color: #64748b; border-radius: 999px; font-size: 1rem; line-height: 1; align-items: center; justify-content: center; cursor: pointer;">&times;</button>
                <div id="karAcList" style="display: none; position: absolute; left: 0; right: 0; top: 100%; margin-top: 3px; background: #ffffff; border: 1px solid #cbd5e1; border-radius: 10px; box-shadow: 0 10px 22px rgba(15, 23, 42, 0.14); max-height: 230px; overflow-y: auto; z-index: 65;"></div>
            </div>
        </div>

        {{-- Personil & Mesin --}}
        <div class="pkg-grid-2">
            <div class="pkg-form-group">
                <label class="pkg-label" for="jumlah_personil">Jumlah Personil (Org) <span class="pkg-label-req">*</span></label>
                <input type="number" id="jumlah_personil" name="jumlah_personil" class="pkg-input" min="1" inputmode="numeric" placeholder="Misal: 5" value="{{ old('jumlah_personil') }}" required>
            </div>
            <div class="pkg-form-group">
                <label class="pkg-label" for="jumlah_mesin">Mesin Aktif (Unit) <span class="pkg-label-req">*</span></label>
                <input type="number" id="jumlah_mesin" name="jumlah_mesin" class="pkg-input" min="1" inputmode="numeric" placeholder="Misal: 2" value="{{ old('jumlah_mesin') }}" required>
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

        {{-- Jumlah Hasil Jadi & Satuan Otomatis dari Master Barang --}}
        @php
            $initSatuanMaster = $oldFgObj
                ? strtoupper($oldFgObj->satuanDasar?->satuan_cd ?: ($oldFgObj->satuanDasar?->satuan_nm ?: 'KARTON'))
                : old('satuan_hasil', '-');
        @endphp
        <div class="pkg-form-group">
            <label class="pkg-label" for="hasil_karton_qty">Jumlah Hasil Jadi Utama <span class="pkg-label-req">*</span></label>
            <div class="pkg-grid-main-satuan">
                <input type="number" step="any" min="0.0001" id="hasil_karton_qty" name="hasil_karton_qty" class="pkg-input" placeholder="Misal: 50" value="{{ old('hasil_karton_qty') }}" required>
                <input type="hidden" name="satuan_hasil" id="inputSatuanHasil" value="{{ $initSatuanMaster === '-' ? '' : $initSatuanMaster }}">
                <div class="pkg-satuan-display-badge" id="satuanDisplayLabel" title="Satuan dasar otomatis dari Master Barang">
                    {{ $initSatuanMaster }}
                </div>
            </div>
            <div style="font-size: 0.72rem; color: #64748b; margin-top: 0.35rem;">
                Satuan otomatis mengikuti <strong>Satuan Dasar Master Barang</strong> produk FG terpilih agar sinkron saat verifikasi stok gudang.
            </div>
        </div>

        {{-- Sisa Pack Lalu yang Digabung (Otomatis muncul hanya jika ada saldo sisa pack > 0) --}}
        <div id="wrapTarikPackLalu" class="pkg-form-group" style="display: none;">
            <label class="pkg-label" for="tarik_pack_lalu_qty">Pakai Sisa Pack Shift Sebelumnya</label>
            <div class="pkg-pack-action-row">
                <div class="pkg-input-suffix-wrapper">
                    <input type="number" step="any" min="0" inputmode="decimal" id="tarik_pack_lalu_qty" name="tarik_pack_lalu_qty" class="pkg-input" placeholder="0" value="{{ old('tarik_pack_lalu_qty') }}" style="padding-right: 54px;">
                    <span class="pkg-input-suffix-muted">Pack</span>
                </div>
                <button type="button" id="btnPakaiSemuaBuffer" onclick="pakaiBufferMobile()" class="pkg-btn-pakai-semua">
                    Pakai Semua (<span id="mobileBufferQty">0</span>)
                </button>
            </div>
            <small id="mobileBufferOriginText" style="color: #475569; font-size: 0.75rem; display: block; margin-top: 0.35rem; line-height: 1.4;"></small>
        </div>

        {{-- Sisa Pack / Eceran (Opsional) --}}
        <div class="pkg-form-group">
            <label class="pkg-label" for="hasil_pack_qty">Sisa Eceran Baru di Meja Kemas (Pack)</label>
            <div class="pkg-input-suffix-wrapper">
                <input type="number" step="any" min="0" inputmode="decimal" id="hasil_pack_qty" name="hasil_pack_qty" class="pkg-input" placeholder="0" value="{{ old('hasil_pack_qty') }}" style="padding-right: 55px;">
                <span class="pkg-input-suffix-muted">Pack</span>
            </div>
            <small style="color: #64748b; font-size: 0.75rem; display: block; margin-top: 0.25rem;">Sisa bungkus di luar kardus utuh (otomatis disimpan ke buffer).</small>
        </div>
    </div>

    {{-- SEKSI 3: SISA BAHAN & AFKIR (DINAMIS MENGIKUTI BPPB GUDANG — READ-ONLY BAHAN) --}}
    <div class="pkg-card-section" id="sectionSisaBahanAfkir">
        <div style="display: flex; justify-content: space-between; align-items: center; gap: 0.5rem; margin-bottom: 0.75rem;">
            <h2 class="pkg-section-title" style="margin-bottom: 0;">
                <span class="pkg-section-num">3</span>
                <span>Sisa Bahan &amp; Afkir (Dari BPPB Gudang)</span>
            </h2>
            <span id="badgeSeasoningProcess" style="display: none; font-size: 0.7rem; font-weight: 700; color: #0369a1; background: #f0f9ff; border: 1px solid #bae6fd; padding: 2px 8px; border-radius: 999px; white-space: nowrap;">
                Seasoning
            </span>
        </div>

        <p style="font-size: 0.78rem; color: #64748b; margin: 0 0 0.85rem 0; line-height: 1.45;">
            Bahan otomatis mengikuti BPPB dari Gudang. Isi <strong>Sisa</strong> hanya jika masih ada bahan tersisa di ruang kemas; biarkan <strong>0</strong> jika habis terpakai semua.
        </p>

        {{-- Hidden inputs sinkron ke backend (terisi otomatis dari BPPB & input sisa/afkir) --}}
        <input type="hidden" id="bumbu_barang_id" name="bumbu_barang_id" value="{{ old('bumbu_barang_id') }}">
        <input type="hidden" id="bumbu_qty_kg" name="bumbu_qty_kg" value="{{ old('bumbu_qty_kg', 0) }}">
        <input type="hidden" id="plastik_barang_id" name="plastik_barang_id" value="{{ old('plastik_barang_id') }}">
        <input type="hidden" id="plastik_qty" name="plastik_qty" value="{{ old('plastik_qty', 0) }}">
        <input type="hidden" id="plastik_rusak_pcs" name="plastik_rusak_pcs" value="{{ old('plastik_rusak_pcs', 0) }}">
        <input type="hidden" id="karton_barang_id" name="karton_barang_id" value="{{ old('karton_barang_id') }}">
        <input type="hidden" id="karton_qty" name="karton_qty" value="{{ old('karton_qty', 0) }}">
        <input type="hidden" id="karton_rusak_lembar" name="karton_rusak_lembar" value="{{ old('karton_rusak_lembar', 0) }}">
        <input type="hidden" id="lakban_barang_id" name="lakban_barang_id" value="{{ old('lakban_barang_id') }}">
        <input type="hidden" id="lakban_qty" name="lakban_qty" value="{{ old('lakban_qty', 0) }}">
        <input type="hidden" id="lakban_rusak_m" name="lakban_rusak_m" value="{{ old('lakban_rusak_m', 0) }}">
        <input type="hidden" id="lakban_satuan_mode" name="lakban_satuan_mode" value="CM">
        <input type="hidden" id="lakban_atas_gr" name="lakban_atas_gr" value="0">
        <input type="hidden" id="lakban_bawah_gr" name="lakban_bawah_gr" value="0">
        <input type="hidden" id="expired_barang_id" name="expired_barang_id" value="{{ old('expired_barang_id') }}">
        <input type="hidden" id="expired_qty" name="expired_qty" value="{{ old('expired_qty', 0) }}">
        <div id="bppbExtraHiddenContainer"></div>

        {{-- Daftar dinamis bahan non-WIP dari BPPB --}}
        <div id="bppbMaterialsContainer" style="display: flex; flex-direction: column; gap: 0.75rem;">
            <div style="background: #f8fafc; border: 1px dashed #cbd5e1; border-radius: 10px; padding: 0.85rem; font-size: 0.8rem; color: #64748b; text-align: center;">
                Pilih <strong>Tanggal</strong>, <strong>Shift</strong>, dan <strong>Produk Jadi</strong> untuk memuat daftar bahan dari BPPB Gudang.
            </div>
        </div>

        {{-- Catatan Lapangan --}}
        <div class="pkg-form-group" style="margin-top: 1rem; padding-top: 0.9rem; border-top: 1px solid #f1f5f9; margin-bottom: 0;">
            <label class="pkg-label" for="catatan">Catatan / Kendala Lapangan (Opsional)</label>
            <textarea id="catatan" name="catatan" class="pkg-input" rows="2" style="height: auto; font-size: 0.85rem;" placeholder="Misal: Mesin sempat macet 15 menit, plastik sobek batch awal...">{{ old('catatan') }}</textarea>
        </div>
    </div>

    {{-- TOMBOL SIMPAN DI PALING BAWAH FORM --}}
    <div class="pkg-submit-wrapper">
        <button type="submit" id="btnSubmitPackagingMobile" class="pkg-btn-submit" disabled>
            <span>Simpan Hasil Kemas</span>
        </button>
    </div>
</form>

{{-- POPUP SUKSES SIMPAN DATA (SERAGAM DENGAN MOBILE HASIL PRODUKSI) --}}
@if (session('success'))
@php $savedTicket = session('saved_pack_ticket'); @endphp
<div id="modalSuccessSavePack" style="display: flex; position: fixed; inset: 0; background: rgba(15,23,42,0.65); z-index: 9999; align-items: center; justify-content: center; padding: 1rem;">
    <div style="background: #fff; border-radius: 16px; width: 100%; max-width: 390px; max-height: 90vh; display: flex; flex-direction: column; box-shadow: 0 20px 25px -5px rgba(0,0,0,0.25); overflow: hidden; text-align: center;">
        <div style="padding: 1.35rem 1.25rem 0.75rem; overflow-y: auto;">
            <div style="width: 56px; height: 56px; margin: 0 auto 0.75rem; border-radius: 9999px; background: #dcfce7; color: #16a34a; display: flex; align-items: center; justify-content: center;">
                <svg width="30" height="30" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
            </div>
            <h3 style="margin: 0 0 0.4rem; font-size: 1.05rem; font-weight: 800; color: #0f172a;">Data Berhasil Disimpan!</h3>
            <p style="margin: 0 0 0.85rem; font-size: 0.84rem; color: #334155; line-height: 1.5;">
                {{ session('success') }}
            </p>
            <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 0.55rem 0.75rem; font-size: 0.75rem; color: #475569;">
                Status saat ini: <strong>Menunggu Verifikasi Gudang FG</strong>. Anda dapat memantau statusnya di tab <strong>Riwayat</strong>.
            </div>
        </div>
        <div style="padding: 0.9rem 1.25rem 1.15rem; display: flex; gap: 0.6rem; flex-shrink: 0;">
            <a href="{{ !empty($savedTicket['laporan_id']) ? route('produksi.packaging.mobile.show', $savedTicket['laporan_id']) : route('produksi.packaging.mobile.index') }}" style="flex: 1; min-height: 44px; display: inline-flex; align-items: center; justify-content: center; background: #fff; color: #0f172a; border: 1px solid #cbd5e1; border-radius: 10px; font-size: 0.84rem; font-weight: 700; text-decoration: none;">
                Lihat Bukti
            </a>
            <button type="button" onclick="document.getElementById('modalSuccessSavePack').style.display='none'" style="flex: 1; min-height: 44px; background: #0f172a; color: #fff; border: none; border-radius: 10px; font-size: 0.84rem; font-weight: 700; cursor: pointer;">
                Input Lagi
            </button>
        </div>
    </div>
</div>
@endif

{{-- MODAL KONFIRMASI SIMPAN LAPORAN PENGEMASAN --}}
<div id="modalConfirmSavePack" style="display: none; position: fixed; inset: 0; background: rgba(15,23,42,0.6); z-index: 9999; align-items: center; justify-content: center; padding: 1rem;">
    <div style="background: #fff; border-radius: 14px; width: 100%; max-width: 400px; max-height: 90vh; display: flex; flex-direction: column; box-shadow: 0 20px 25px -5px rgba(0,0,0,0.25); overflow: hidden;">
        <div style="padding: 1rem 1.15rem; background: #f8fafc; border-bottom: 1px solid #e2e8f0; flex-shrink: 0;">
            <h3 style="margin: 0; font-size: 0.98rem; font-weight: 800; color: #0f172a;">Konfirmasi Simpan Pengemasan</h3>
            <p style="margin: 0.2rem 0 0; font-size: 0.78rem; color: #64748b;">Pastikan jumlah hasil jadi &amp; sisa bahan sudah sesuai sebelum dikirim ke Gudang FG.</p>
        </div>
        <div style="padding: 1rem 1.15rem; font-size: 0.84rem; color: #334155; line-height: 1.5; overflow-y: auto;">
            <div id="confirmPackSummary" style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 0.7rem 0.85rem; margin-bottom: 0.75rem; font-size: 0.8rem;"></div>
            <p style="margin: 0; color: #475569; font-size: 0.82rem;">Apakah Anda yakin data pengemasan ini sudah benar dan siap disimpan?</p>
        </div>
        <div style="padding: 0.85rem 1.15rem; background: #f8fafc; border-top: 1px solid #e2e8f0; display: flex; gap: 0.6rem;">
            <button type="button" onclick="closeConfirmSavePack()" style="flex: 1; min-height: 44px; background: #fff; color: #334155; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 0.85rem; font-weight: 700; cursor: pointer;">
                Periksa Lagi
            </button>
            <button type="button" id="btnConfirmPackSubmit" onclick="confirmPackSaveSubmit()" style="flex: 1; min-height: 44px; background: #0f172a; color: #fff; border: none; border-radius: 8px; font-size: 0.85rem; font-weight: 700; cursor: pointer;">
                Ya, Simpan Data
            </button>
        </div>
    </div>
</div>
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

        const MOBILE_KAR_LIST = [
            @foreach ($karyawanList as $k)
                {
                    id: {{ (int) $k->karyawan_id }},
                    nm: @json($k->karyawan_nm),
                    cd: @json($k->nik ?: 'Operator')
                },
            @endforeach
        ];

        function showMobileKarAc() {
            const searchEl = document.getElementById('karyawan_search');
            renderMobileKarAc(searchEl ? searchEl.value : '');
        }

        function filterMobileKarAc(query) {
            const hiddenEl = document.getElementById('karyawan_id');
            const namaEl = document.getElementById('operator_nama');
            const clearBtn = document.getElementById('btnClearMobileKar');
            if (clearBtn) clearBtn.style.display = (query || '').trim() ? 'flex' : 'none';

            if (hiddenEl && hiddenEl.value !== '') {
                hiddenEl.value = '';
                if (namaEl) namaEl.value = '';
                hiddenEl.dispatchEvent(new Event('change'));
            }
            renderMobileKarAc(query);
        }

        function renderMobileKarAc(query) {
            const listEl = document.getElementById('karAcList');
            if (!listEl) return;

            const terms = (query || '').toLowerCase().trim().split(/\s+/).filter(Boolean);
            const matches = MOBILE_KAR_LIST.filter(k => {
                if (terms.length === 0) return true;
                const hay = (k.nm + ' ' + k.cd).toLowerCase();
                return terms.every(t => hay.includes(t));
            }).slice(0, 20);

            if (matches.length === 0) {
                listEl.innerHTML = '<div style="padding: 0.7rem 0.85rem; font-size: 0.82rem; color: #94a3b8;">Karyawan tidak ditemukan</div>';
            } else {
                listEl.innerHTML = matches.map(k =>
                    `<div onclick="selectMobileKarAc(${k.id})" style="padding: 0.65rem 0.85rem; border-bottom: 1px solid #f1f5f9; cursor: pointer; font-size: 0.86rem; color: #0f172a; display: flex; justify-content: space-between; align-items: center; gap: 0.5rem;">
                        <span style="font-weight: 600;">${escapeFgHtml(k.nm)}</span>
                        <span style="font-size: 0.74rem; color: #64748b; font-family: monospace; white-space: nowrap;">${escapeFgHtml(k.cd)}</span>
                    </div>`
                ).join('');
            }
            listEl.style.display = 'block';
        }

        function selectMobileKarAc(karId) {
            const item = MOBILE_KAR_LIST.find(k => k.id === Number(karId));
            const hiddenEl = document.getElementById('karyawan_id');
            const namaEl = document.getElementById('operator_nama');
            const searchEl = document.getElementById('karyawan_search');
            const listEl = document.getElementById('karAcList');
            const clearBtn = document.getElementById('btnClearMobileKar');
            if (!item || !hiddenEl || !searchEl) return;

            hiddenEl.value = String(item.id);
            if (namaEl) namaEl.value = item.nm;
            searchEl.value = `${item.nm} (${item.cd})`;
            if (listEl) listEl.style.display = 'none';
            if (clearBtn) clearBtn.style.display = 'flex';

            hiddenEl.dispatchEvent(new Event('change'));
        }

        function clearMobileKarAc() {
            const hiddenEl = document.getElementById('karyawan_id');
            const namaEl = document.getElementById('operator_nama');
            const searchEl = document.getElementById('karyawan_search');
            const clearBtn = document.getElementById('btnClearMobileKar');
            if (searchEl) searchEl.value = '';
            if (clearBtn) clearBtn.style.display = 'none';
            const satInp = document.getElementById('inputSatuanHasil');
            const satLbl = document.getElementById('satuanDisplayLabel');
            if (satInp) satInp.value = '';
            if (satLbl) satLbl.textContent = '-';
            if (hiddenEl && hiddenEl.value !== '') {
                hiddenEl.value = '';
                if (namaEl) namaEl.value = '';
                hiddenEl.dispatchEvent(new Event('change'));
            }
            if (searchEl) {
                searchEl.focus();
                renderMobileKarAc('');
            }
        }

        const MOBILE_FG_LIST = [
            @foreach ($barangJadiList as $b)
                {
                    id: {{ (int) $b->barang_id }},
                    nm: @json($b->barang_nm),
                    cd: @json($b->barang_cd),
                    satuan: @json(strtoupper($b->satuanDasar?->satuan_cd ?: ($b->satuanDasar?->satuan_nm ?: 'KARTON')))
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

        function syncMobileSatuanFromFg() {
            const hiddenEl = document.getElementById('barang_jadi_id');
            const satInp = document.getElementById('inputSatuanHasil');
            const satLbl = document.getElementById('satuanDisplayLabel');
            if (!hiddenEl || !satLbl) return;

            const fgId = Number(hiddenEl.value);
            const item = fgId ? MOBILE_FG_LIST.find(b => b.id === fgId) : null;
            if (item && item.satuan) {
                if (satInp) satInp.value = item.satuan;
                satLbl.textContent = item.satuan;
            } else {
                if (satInp) satInp.value = '';
                satLbl.textContent = '-';
            }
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

            syncMobileSatuanFromFg();
            hiddenEl.dispatchEvent(new Event('change'));
        }

        document.addEventListener('DOMContentLoaded', function() {
            const fgHidden = document.getElementById('barang_jadi_id');
            if (fgHidden) {
                fgHidden.addEventListener('change', syncMobileSatuanFromFg);
            }
            syncMobileSatuanFromFg();
            setTimeout(syncMobileSatuanFromFg, 200);
        });

        function clearMobileFgAc() {
            const hiddenEl = document.getElementById('barang_jadi_id');
            const searchEl = document.getElementById('barang_jadi_search');
            const clearBtn = document.getElementById('btnClearMobileFg');
            if (searchEl) searchEl.value = '';
            if (clearBtn) clearBtn.style.display = 'none';
            const satInp = document.getElementById('inputSatuanHasil');
            const satLbl = document.getElementById('satuanDisplayLabel');
            if (satInp) satInp.value = '';
            if (satLbl) satLbl.textContent = '-';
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
                const fgListEl = document.getElementById('fgAcList');
                if (fgListEl) fgListEl.style.display = 'none';
                const karListEl = document.getElementById('karAcList');
                if (karListEl) karListEl.style.display = 'none';
            }
        });

        let packSubmitConfirmed = false;

        function closeConfirmSavePack() {
            const modal = document.getElementById('modalConfirmSavePack');
            if (modal) modal.style.display = 'none';
        }

        function openConfirmSavePack() {
            const tgl = document.getElementById('tgl_kemas')?.value || '-';
            const shift = document.getElementById('inputShift')?.value || '-';
            const operatorNm = document.getElementById('karyawan_search')?.value || document.getElementById('operator_nama')?.value || '-';
            const fgLabel = document.getElementById('barang_jadi_search')?.value || '-';
            const hasilQty = document.getElementById('hasil_karton_qty')?.value || '0';
            const satuan = document.getElementById('inputSatuanHasil')?.value || 'KARTON';
            const sisaPack = parseFloat(String(document.getElementById('hasil_pack_qty')?.value || '0').replace(',', '.')) || 0;

            const sisaPackRow = sisaPack > 0
                ? `<div style="display:flex;justify-content:space-between;padding-top:0.35rem;"><span style="color:#64748b;">Sisa Eceran</span><strong style="color:#0f172a;">${sisaPack} Pack</strong></div>`
                : '';

            const sumEl = document.getElementById('confirmPackSummary');
            if (sumEl) {
                sumEl.innerHTML = `
                    <div style="display:flex;justify-content:space-between;padding-bottom:0.4rem;margin-bottom:0.4rem;border-bottom:1px dashed #cbd5e1;">
                        <span style="color:#64748b;">Tanggal / Shift</span>
                        <strong style="color:#0f172a;">${escapeFgHtml(tgl)} &bull; Shift ${escapeFgHtml(shift)}</strong>
                    </div>
                    <div style="display:flex;justify-content:space-between;padding-bottom:0.4rem;margin-bottom:0.4rem;border-bottom:1px dashed #cbd5e1;">
                        <span style="color:#64748b;">Leader / Operator</span>
                        <strong style="color:#0f172a;">${escapeFgHtml(operatorNm)}</strong>
                    </div>
                    <div style="display:flex;justify-content:space-between;padding-bottom:0.4rem;margin-bottom:0.4rem;border-bottom:1px dashed #cbd5e1;gap:0.5rem;">
                        <span style="color:#64748b;white-space:nowrap;">Produk FG</span>
                        <strong style="color:#0f172a;text-align:right;">${escapeFgHtml(fgLabel)}</strong>
                    </div>
                    <div style="display:flex;justify-content:space-between;">
                        <span style="color:#64748b;">Hasil Jadi</span>
                        <strong style="color:#0f172a;">${escapeFgHtml(hasilQty)} ${escapeFgHtml(satuan)}</strong>
                    </div>
                    ${sisaPackRow}
                `;
            }

            const modal = document.getElementById('modalConfirmSavePack');
            if (modal) modal.style.display = 'flex';
        }

        function confirmPackSaveSubmit() {
            if (packSubmitConfirmed) return;
            packSubmitConfirmed = true;
            closeConfirmSavePack();
            const btn = document.getElementById('btnSubmitPackagingMobile');
            if (btn) {
                btn.disabled = true;
                btn.innerHTML = '<span>Menyimpan...</span>';
            }
            const formEl = document.getElementById('formLaporanKemas');
            if (formEl) formEl.submit();
        }

        document.addEventListener('DOMContentLoaded', function() {
            @if(old('kemasan_tambahan') && is_array(old('kemasan_tambahan')))
                @foreach(old('kemasan_tambahan') as $item)
                    addKemasanTambahanRow('{{ $item['barang_id'] ?? '' }}', '{{ $item['qty'] ?? '' }}');
                @endforeach
            @endif

            const formEl = document.getElementById('formLaporanKemas');
            if (formEl) {
                formEl.addEventListener('submit', function(e) {
                    if (packSubmitConfirmed) return;
                    const karHidden = document.getElementById('karyawan_id');
                    const karSearch = document.getElementById('karyawan_search');
                    if (karHidden && !karHidden.value) {
                        e.preventDefault();
                        if (karSearch) {
                            karSearch.focus();
                            renderMobileKarAc(karSearch.value);
                        }
                        alert('Pilih Nama Leader / Operator Kemas dari daftar rekomendasi terlebih dahulu.');
                        return;
                    }
                    const hiddenEl = document.getElementById('barang_jadi_id');
                    const searchEl = document.getElementById('barang_jadi_search');
                    if (hiddenEl && !hiddenEl.value) {
                        e.preventDefault();
                        if (searchEl) {
                            searchEl.focus();
                            renderMobileFgAc(searchEl.value);
                        }
                        alert('Pilih Produk Jadi (FG) dari daftar rekomendasi terlebih dahulu.');
                        return;
                    }
                    e.preventDefault();
                    openConfirmSavePack();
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

            renderBppbMaterialCards(spk);
        }

        function resetBppbMaterialHiddenInputs() {
            const setVal = (id, v) => {
                const el = document.getElementById(id);
                if (el) el.value = v;
            };
            setVal('bumbu_barang_id', '');
            setVal('bumbu_qty_kg', 0);
            setVal('plastik_barang_id', '');
            setVal('plastik_qty', 0);
            setVal('plastik_rusak_pcs', 0);
            setVal('karton_barang_id', '');
            setVal('karton_qty', 0);
            setVal('karton_rusak_lembar', 0);
            setVal('lakban_barang_id', '');
            setVal('lakban_qty', 0);
            setVal('lakban_rusak_m', 0);
            setVal('expired_barang_id', '');
            setVal('expired_qty', 0);
            const extraWrap = document.getElementById('bppbExtraHiddenContainer');
            if (extraWrap) extraWrap.innerHTML = '';
        }

        function resetBppbMaterialsUi(message) {
            resetBppbMaterialHiddenInputs();
            const badgeSeasoning = document.getElementById('badgeSeasoningProcess');
            if (badgeSeasoning) badgeSeasoning.style.display = 'none';
            const container = document.getElementById('bppbMaterialsContainer');
            if (!container) return;
            container.innerHTML = `
                <div style="background: #f8fafc; border: 1px dashed #cbd5e1; border-radius: 10px; padding: 0.85rem; font-size: 0.8rem; color: #64748b; text-align: center;">
                    ${message || 'Pilih <strong>Tanggal</strong>, <strong>Shift</strong>, dan <strong>Produk Jadi</strong> untuk memuat daftar bahan dari BPPB Gudang.'}
                </div>
            `;
        }

        function resetMobileWipReadonly(message) {
            const hidWipId = document.getElementById('hidden_wip_barang_id');
            const hidWipBatch = document.getElementById('hidden_wip_batch_no');
            const wipQtyEl = document.getElementById('wip_qty_kg');
            if (hidWipId) hidWipId.value = '';
            if (hidWipBatch) hidWipBatch.value = '';
            if (wipQtyEl) wipQtyEl.value = 0;
            resetBppbMaterialsUi(message);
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

        async function fetchMaterialSaldo(barangId, pakaiId, fallbackQty, fallbackSat) {
            const cacheKey = `${barangId}_${pakaiId}`;
            if (materialBufferCache[cacheKey]) {
                return materialBufferCache[cacheKey];
            }
            try {
                const url = `{{ route('produksi.packaging.ajax-material-buffer') }}?barang_id=${encodeURIComponent(barangId)}&pakai_id=${encodeURIComponent(pakaiId)}`;
                const res = await fetch(url, { headers: { 'Accept': 'application/json' } });
                const json = await res.json();
                const info = {
                    saldo: Number(json.saldo ?? fallbackQty ?? 0),
                    bppbQty: Number(json.bppb_qty ?? fallbackQty ?? 0),
                    sisaLalu: Number(json.sisa_lalu ?? 0),
                    satuan: json.satuan || fallbackSat || 'KG',
                };
                materialBufferCache[cacheKey] = info;
                return info;
            } catch (e) {
                const fb = Number(fallbackQty || 0);
                return { saldo: fb, bppbQty: fb, sisaLalu: 0, satuan: fallbackSat || 'KG' };
            }
        }

        async function renderBppbMaterialCards(spk) {
            const container = document.getElementById('bppbMaterialsContainer');
            const extraWrap = document.getElementById('bppbExtraHiddenContainer');
            if (!container) return;

            resetBppbMaterialHiddenInputs();

            const nonWipItems = (spk?.items || []).filter(it => String(it.kategori || '').toUpperCase() !== 'WIP');
            const badgeSeasoning = document.getElementById('badgeSeasoningProcess');
            if (badgeSeasoning) {
                const hasBumbu = nonWipItems.some(it => String(it.kategori || '').toUpperCase() === 'BUMBU');
                badgeSeasoning.style.display = hasBumbu ? 'inline-flex' : 'none';
            }
            if (nonWipItems.length === 0) {
                resetBppbMaterialsUi('Tidak ada bahan bumbu/kemasan pada BPPB ini (hanya curah WIP).');
                return;
            }

            container.innerHTML = '<div style="font-size: 0.8rem; color: #64748b; padding: 0.5rem 0;">Memuat rincian bahan dari BPPB...</div>';

            const pakaiId = spk.pakai_id || '';
            const resolved = await Promise.all(nonWipItems.map(async (it) => {
                const info = await fetchMaterialSaldo(it.barang_id, pakaiId, it.qty_raw, it.sat);
                const bppbQty = info.bppbQty > 0 ? info.bppbQty : Number(it.qty_raw || 0);
                const totalSaldo = info.saldo > 0 ? info.saldo : bppbQty;
                const sisaLalu = Math.max(0, Math.round((totalSaldo - bppbQty) * 10000) / 10000);
                return { item: it, saldo: totalSaldo, bppbQty, sisaLalu, satuan: info.satuan || it.sat || '' };
            }));

            const usedSlot = { BUMBU: false, PLASTIK: false, KARTON: false, LAKBAN: false, EXPIRED: false };
            let extraIdx = 0;
            const fmt = v => Number(v).toLocaleString('id-ID', { maximumFractionDigits: 2 });

            container.innerHTML = '';

            resolved.forEach((entry, idx) => {
                const { item, saldo, bppbQty, sisaLalu, satuan } = entry;
                const hasSisaLalu = sisaLalu > 0.0001 && bppbQty > 0;
                const kat = String(item.kategori || '').toUpperCase();

                let targetQtyId = '';
                let targetRusakId = '';
                let rusakLabel = '';
                let rusakUnit = '';

                if (kat === 'BUMBU' && !usedSlot.BUMBU) {
                    usedSlot.BUMBU = true;
                    document.getElementById('bumbu_barang_id').value = item.barang_id;
                    document.getElementById('bumbu_qty_kg').value = saldo;
                    targetQtyId = 'bumbu_qty_kg';
                } else if (kat === 'PLASTIK' && !usedSlot.PLASTIK) {
                    usedSlot.PLASTIK = true;
                    document.getElementById('plastik_barang_id').value = item.barang_id;
                    document.getElementById('plastik_qty').value = saldo;
                    targetQtyId = 'plastik_qty';
                    targetRusakId = 'plastik_rusak_pcs';
                    rusakLabel = 'Plastik Rusak (Pcs)';
                    rusakUnit = 'Pcs';
                } else if (kat === 'KARTON' && !usedSlot.KARTON) {
                    usedSlot.KARTON = true;
                    document.getElementById('karton_barang_id').value = item.barang_id;
                    document.getElementById('karton_qty').value = saldo;
                    targetQtyId = 'karton_qty';
                    targetRusakId = 'karton_rusak_lembar';
                    rusakLabel = 'Dus Rusak / Sobek (Lembar)';
                    rusakUnit = 'Lbr';
                } else if (kat === 'LAKBAN' && !usedSlot.LAKBAN) {
                    usedSlot.LAKBAN = true;
                    document.getElementById('lakban_barang_id').value = item.barang_id;
                    document.getElementById('lakban_qty').value = saldo;
                    targetQtyId = 'lakban_qty';
                    targetRusakId = 'lakban_rusak_m';
                    rusakLabel = 'Lakban Rusak (Meter)';
                    rusakUnit = 'M';
                } else if (kat === 'EXPIRED' && !usedSlot.EXPIRED) {
                    usedSlot.EXPIRED = true;
                    document.getElementById('expired_barang_id').value = item.barang_id;
                    document.getElementById('expired_qty').value = saldo;
                    targetQtyId = 'expired_qty';
                } else if (extraWrap) {
                    const hidId = `extra_kemasan_qty_${extraIdx}`;
                    extraWrap.insertAdjacentHTML('beforeend', `
                        <input type="hidden" name="kemasan_tambahan[${extraIdx}][barang_id]" value="${item.barang_id}">
                        <input type="hidden" id="${hidId}" name="kemasan_tambahan[${extraIdx}][qty]" value="${saldo}">
                    `);
                    targetQtyId = hidId;
                    if (kat === 'KARTON') {
                        targetRusakId = 'karton_rusak_lembar';
                        rusakLabel = 'Dus Rusak / Sobek (Lembar)';
                        rusakUnit = 'Lbr';
                    } else if (kat === 'PLASTIK') {
                        targetRusakId = 'plastik_rusak_pcs';
                        rusakLabel = 'Plastik Rusak (Pcs)';
                        rusakUnit = 'Pcs';
                    } else if (kat === 'LAKBAN') {
                        targetRusakId = 'lakban_rusak_m';
                        rusakLabel = 'Lakban Rusak (Meter)';
                        rusakUnit = 'M';
                    }
                    extraIdx++;
                }

                const cardEl = document.createElement('div');
                cardEl.style.cssText = 'background: #ffffff; border: 1px solid #e2e8f0; border-radius: 10px; padding: 0.9rem 1rem;';

                const batchHtml = item.batch_no
                    ? `<div style="font-size: 0.72rem; color: #64748b; font-family: monospace; margin-top: 2px;">Batch: ${escapeFgHtml(item.batch_no)}</div>`
                    : '';

                const sisaInputId = `bppb_sisa_input_${idx}`;
                const rusakInputId = `bppb_rusak_input_${idx}`;
                const terpakaiLabelId = `bppb_terpakai_lbl_${idx}`;
                const sisaNoteId = `bppb_sisa_note_${idx}`;
                const usePrevChkId = `bppb_use_prev_${idx}`;
                const tersediaBadgeId = `bppb_tersedia_badge_${idx}`;

                const prevToggleHtml = hasSisaLalu
                    ? `
                        <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 0.5rem 0.7rem; margin-bottom: 0.7rem;">
                            <div style="font-size: 0.72rem; color: #475569; margin-bottom: 0.35rem;">
                                BPPB hari ini: <strong style="color: #0f172a;">${fmt(bppbQty)} ${escapeFgHtml(satuan)}</strong>
                                &bull; Sisa lalu: <strong style="color: #0f172a;">${fmt(sisaLalu)} ${escapeFgHtml(satuan)}</strong>
                            </div>
                            <label for="${usePrevChkId}" style="display: flex; align-items: center; gap: 0.45rem; font-size: 0.78rem; font-weight: 600; color: #0f172a; cursor: pointer; margin: 0;">
                                <input type="checkbox" id="${usePrevChkId}" checked style="width: 16px; height: 16px; accent-color: #0f172a; cursor: pointer;">
                                <span>Pakai sisa sebelumnya (+${fmt(sisaLalu)} ${escapeFgHtml(satuan)})</span>
                            </label>
                        </div>
                    `
                    : '';

                const inputsHtml = targetRusakId
                    ? `
                        <div class="pkg-grid-2" style="gap: 0.65rem;">
                            <div>
                                <label class="pkg-label" for="${sisaInputId}" style="margin-bottom: 0.3rem;">Sisa Akhir (${escapeFgHtml(satuan)})</label>
                                <div class="pkg-input-suffix-wrapper">
                                    <input type="number" step="any" min="0" max="${saldo}" inputmode="decimal" id="${sisaInputId}" class="pkg-input" placeholder="0" value="" style="min-height: 44px; padding-right: 46px;">
                                    <span class="pkg-input-suffix-muted">${escapeFgHtml(satuan)}</span>
                                </div>
                            </div>
                            <div>
                                <label class="pkg-label pkg-label-req" for="${rusakInputId}" style="margin-bottom: 0.3rem;">${escapeFgHtml(rusakLabel)}</label>
                                <div class="pkg-input-suffix-wrapper">
                                    <input type="number" step="any" min="0" inputmode="decimal" id="${rusakInputId}" data-rusak-target="${targetRusakId}" class="pkg-input pkg-input-danger" placeholder="0" value="" style="min-height: 44px; padding-right: 44px;">
                                    <span class="pkg-input-suffix-muted">${escapeFgHtml(rusakUnit)}</span>
                                </div>
                            </div>
                        </div>
                    `
                    : `
                        <div>
                            <label class="pkg-label" for="${sisaInputId}" style="margin-bottom: 0.3rem;">Sisa Akhir di Ruang Kemas (${escapeFgHtml(satuan)})</label>
                            <div class="pkg-input-suffix-wrapper">
                                <input type="number" step="any" min="0" max="${saldo}" inputmode="decimal" id="${sisaInputId}" class="pkg-input" placeholder="0" value="" style="min-height: 44px; padding-right: 52px;">
                                <span class="pkg-input-suffix-muted">${escapeFgHtml(satuan)}</span>
                            </div>
                        </div>
                    `;

                cardEl.innerHTML = `
                    <div style="display: flex; flex-wrap: wrap; justify-content: space-between; align-items: flex-start; gap: 0.5rem; padding-bottom: 0.65rem; margin-bottom: 0.75rem; border-bottom: 1px solid #f1f5f9;">
                        <div style="min-width: 0;">
                            <div style="font-weight: 700; font-size: 0.9rem; color: #0f172a; line-height: 1.3; word-break: break-word;">
                                ${escapeFgHtml(item.nama)}
                            </div>
                            ${batchHtml}
                        </div>
                        <span id="${tersediaBadgeId}" style="font-size: 0.73rem; font-weight: 700; color: #334155; background: #f1f5f9; border: 1px solid #e2e8f0; padding: 3px 9px; border-radius: 999px; white-space: nowrap; flex-shrink: 0;">
                            Tersedia: ${fmt(saldo)} ${escapeFgHtml(satuan)}
                        </span>
                    </div>
                    ${prevToggleHtml}
                    ${inputsHtml}
                    <div id="${sisaNoteId}" style="display: none; margin-top: 0.35rem; font-size: 0.72rem; color: #b45309;"></div>
                    <div style="margin-top: 0.7rem; background: #f8fafc; border: 1px solid #f1f5f9; border-radius: 8px; padding: 0.45rem 0.7rem; display: flex; justify-content: space-between; align-items: center; font-size: 0.78rem; color: #475569;">
                        <span>Terpakai shift ini</span>
                        <strong id="${terpakaiLabelId}" style="color: #0f172a; font-size: 0.84rem;">${fmt(saldo)} ${escapeFgHtml(satuan)}</strong>
                    </div>
                `;

                container.appendChild(cardEl);

                const sisaEl = document.getElementById(sisaInputId);
                const terpakaiEl = document.getElementById(terpakaiLabelId);
                const noteEl = document.getElementById(sisaNoteId);
                const usePrevChk = document.getElementById(usePrevChkId);
                const tersediaBadge = document.getElementById(tersediaBadgeId);

                const getActiveSaldo = () => {
                    if (hasSisaLalu && usePrevChk && !usePrevChk.checked) {
                        return bppbQty;
                    }
                    return saldo;
                };

                const syncSisa = () => {
                    const activeSaldo = getActiveSaldo();
                    if (sisaEl) sisaEl.max = String(activeSaldo);
                    if (tersediaBadge) {
                        tersediaBadge.textContent = `Tersedia: ${fmt(activeSaldo)} ${satuan}`;
                    }
                    const raw = String(sisaEl?.value ?? '').replace(',', '.').trim();
                    const parsed = parseFloat(raw);
                    const isOver = Number.isFinite(parsed) && parsed > activeSaldo;
                    const sisaVal = Number.isFinite(parsed) && parsed > 0 ? Math.min(parsed, activeSaldo) : 0;
                    const terpakai = Math.max(0, Math.round((activeSaldo - sisaVal) * 100) / 100);
                    if (targetQtyId) {
                        const hidQty = document.getElementById(targetQtyId);
                        if (hidQty) hidQty.value = terpakai;
                    }
                    if (terpakaiEl) {
                        terpakaiEl.textContent = `${fmt(terpakai)} ${satuan}`;
                        terpakaiEl.style.color = sisaVal > 0 ? '#0369a1' : '#0f172a';
                    }
                    if (noteEl) {
                        if (isOver) {
                            noteEl.style.display = 'block';
                            noteEl.textContent = `Sisa tidak dapat melebihi tersedia (${fmt(activeSaldo)} ${satuan}).`;
                        } else if (hasSisaLalu && usePrevChk && !usePrevChk.checked) {
                            noteEl.style.display = 'block';
                            noteEl.style.color = '#475569';
                            noteEl.textContent = `Sisa sebelumnya (${fmt(sisaLalu)} ${satuan}) tidak dipakai dan tetap utuh di ruang kemas.`;
                        } else {
                            noteEl.style.display = 'none';
                            noteEl.style.color = '#b45309';
                        }
                    }
                };
                if (sisaEl) {
                    ['input', 'change', 'keyup'].forEach(evt => sisaEl.addEventListener(evt, syncSisa));
                }
                if (usePrevChk) {
                    usePrevChk.addEventListener('change', syncSisa);
                }

                if (targetRusakId) {
                    const rusakEl = document.getElementById(rusakInputId);
                    const syncRusak = () => {
                        const allSameTarget = container.querySelectorAll(`[data-rusak-target="${targetRusakId}"]`);
                        let totalRusak = 0;
                        allSameTarget.forEach(el => {
                            const raw = String(el.value ?? '').replace(',', '.').trim();
                            const parsed = parseFloat(raw);
                            if (Number.isFinite(parsed) && parsed > 0) totalRusak += parsed;
                        });
                        const hidRusak = document.getElementById(targetRusakId);
                        if (hidRusak) hidRusak.value = Math.round(totalRusak * 100) / 100;
                    };
                    if (rusakEl) {
                        ['input', 'change', 'keyup'].forEach(evt => rusakEl.addEventListener(evt, syncRusak));
                    }
                }
            });
        }

        function updatePackagingSubmitState() {
            const btn = document.getElementById('btnSubmitPackagingMobile');
            if (!btn) return;
            const tgl = (document.getElementById('tgl_kemas')?.value || '').trim();
            const karyawan = (document.getElementById('karyawan_id')?.value || '').trim();
            const personil = parseInt(document.getElementById('jumlah_personil')?.value || '0', 10);
            const mesin = parseInt(document.getElementById('jumlah_mesin')?.value || '0', 10);
            const fgId = (document.getElementById('barang_jadi_id')?.value || '').trim();
            const rawHasil = String(document.getElementById('hasil_karton_qty')?.value ?? '').replace(',', '.').trim();
            const hasilQty = parseFloat(rawHasil);

            const isReady = tgl !== '' && karyawan !== '' && personil >= 1 && mesin >= 1 && fgId !== '' && Number.isFinite(hasilQty) && hasilQty > 0;
            btn.disabled = !isReady;
        }

        function initMobilePackBppbAutoMatch() {
            const tglEl = document.getElementById('tgl_kemas');
            if (tglEl) tglEl.addEventListener('change', () => { matchMobilePackBppb(); updatePackagingSubmitState(); });
            const fgEl = document.getElementById('barang_jadi_id');
            if (fgEl) fgEl.addEventListener('change', () => { matchMobilePackBppb(); updatePackagingSubmitState(); });
            const karEl = document.getElementById('karyawan_id');
            if (karEl) karEl.addEventListener('change', updatePackagingSubmitState);
            ['jumlah_personil', 'jumlah_mesin', 'hasil_karton_qty'].forEach(id => {
                const el = document.getElementById(id);
                if (el) ['input', 'change', 'keyup'].forEach(evt => el.addEventListener(evt, updatePackagingSubmitState));
            });
            document.querySelectorAll('.pkg-shift-btn').forEach(btn => {
                btn.addEventListener('click', () => setTimeout(matchMobilePackBppb, 60));
            });

            updatePackagingSubmitState();
            matchMobilePackBppb();
        }
    </script>
    <script src="{{ asset('js/penjualan/auto-draft-helper.js') }}?v={{ filemtime(public_path('js/penjualan/auto-draft-helper.js')) }}"></script>
    <script src="{{ asset('js/produksi/packaging_operator/packaging-operator.js') }}?v={{ filemtime(public_path('js/produksi/packaging_operator/packaging-operator.js')) }}"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const formOp = document.getElementById('formLaporanKemas');
            if (formOp) {
                formOp.addEventListener('click', function (e) {
                    if (e.target.closest('button, .pkg-ac-wrap') && window.__activeErpDraftManager) {
                        setTimeout(() => window.__activeErpDraftManager.scheduleSave(), 80);
                    }
                });
            }
            if (typeof window.initErpAutoDraft === 'function') {
                window.initErpAutoDraft({
                    formId: 'formLaporanKemas',
                    storageKey: 'erp_mirasa_draft_packaging_mobile_v1',
                    excludeNames: ['mobile_bppb_pick'],
                    skipRestore: {{ ($errors->any() || session('error') || session('success')) ? 'true' : 'false' }},
                    onRestore: function (draft) {
                        const f = draft && draft.fields ? draft.fields : {};
                        const shiftVal = f.shift || document.getElementById('inputShift')?.value || 'A';
                        document.querySelectorAll('.pkg-shift-btn').forEach(btn => {
                            btn.classList.toggle('active', btn.dataset.shift === shiftVal);
                        });
                        const karSearch = document.getElementById('karyawan_search');
                        const clearKar = document.getElementById('btnClearMobileKar');
                        if (clearKar) clearKar.style.display = (karSearch && karSearch.value) ? 'flex' : 'none';
                        const fgSearch = document.getElementById('barang_jadi_search');
                        const clearFg = document.getElementById('btnClearMobileFg');
                        if (clearFg) clearFg.style.display = (fgSearch && fgSearch.value) ? 'flex' : 'none';
                        if (typeof updatePackagingSubmitState === 'function') {
                            updatePackagingSubmitState();
                        }
                        if (typeof matchMobilePackBppb === 'function') {
                            matchMobilePackBppb();
                        }
                    }
                });
            }
        });
    </script>
@endpush
