@extends('layouts.produksi-mobile')

@section('title', 'Input Hasil Produksi (Mobile) - PT Mirasa')

@push('styles')
<style>
    .prod-mob-wrap, .prod-mob-wrap * { box-sizing: border-box; }
    .prod-mob-grid-2 { display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 1fr); gap: 0.75rem; margin-bottom: 0.85rem; }
    .prod-mob-qty-grid { display: grid; grid-template-columns: minmax(0, 1fr) 100px minmax(0, 1fr); gap: 0.45rem; }
    .prod-mob-qty-grid.is-kg { grid-template-columns: minmax(0, 1fr) 110px; }
    @media (max-width: 380px) {
        .prod-mob-grid-2 { grid-template-columns: 1fr; gap: 0.65rem; }
        .prod-mob-qty-grid { grid-template-columns: minmax(0, 1fr) 88px minmax(0, 1fr); gap: 0.35rem; }
        .prod-mob-qty-grid.is-kg { grid-template-columns: minmax(0, 1fr) 96px; }
    }
</style>
@endpush

@section('content')
<div class="prod-mob-wrap" style="max-width: 560px; margin: 0 auto; padding-bottom: 5.5rem;">
    {{-- Header --}}
    <div style="margin-bottom: 0.85rem;">
        <div style="display: flex; align-items: center; justify-content: space-between; gap: 0.5rem; flex-wrap: wrap;">
            <h1 style="margin: 0; font-size: 1.15rem; font-weight: 800; color: #0f172a;">Form Hasil Produksi (WIP)</h1>
            <span id="erpDraftBadge" class="erp-draft-badge" style="display: none;" title="Perubahan formulir tersimpan sementara di browser">
                <span class="erp-draft-dot" aria-hidden="true"></span>
                <span>Draft Tersimpan</span>
            </span>
        </div>
        <p style="margin: 0.15rem 0 0; font-size: 0.78rem; color: #64748b;">Catat hasil timbangan produksi &bull; Otomatis masuk antrean verifikasi gudang</p>
    </div>

    @include('penjualan.partials.auto-draft-banner', [
        'message' => 'Draft setoran hasil produksi sebelumnya dipulihkan secara otomatis.'
    ])

    @if($errors->any())
        <div style="background: #fef2f2; border: 1.5px solid #fecaca; color: #991b1b; border-radius: 10px; padding: 0.85rem 1rem; margin-bottom: 1rem; font-size: 0.82rem;">
            <strong>Periksa inputan:</strong>
            <ul style="margin: 0.35rem 0 0 1.1rem; padding: 0;">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Form Setoran Mobile --}}
    <form id="formMobileProduksi" action="{{ route('produksi.mobile.store') }}" method="POST" style="background: #fff; border: 1px solid #e2e8f0; border-radius: 14px; padding: 1.05rem; box-shadow: 0 2px 8px rgba(15,23,42,0.04);">
        @csrf

        <div class="prod-mob-grid-2">
            <div>
                <label for="mobile_tgl" style="display: block; font-size: 0.78rem; font-weight: 700; color: #334155; margin-bottom: 0.3rem;">Tanggal <span style="color: #dc2626;">*</span></label>
                <input type="date" id="mobile_tgl" name="produksi_tgl" value="{{ old('produksi_tgl', date('Y-m-d')) }}" onchange="matchMobileSpk()" class="form-control" style="width: 100%; min-height: 44px; font-size: 0.9rem; border: 1px solid #cbd5e1; border-radius: 8px; padding: 0.4rem 0.65rem;" required>
            </div>
            <div>
                <label for="mobile_shift" style="display: block; font-size: 0.78rem; font-weight: 700; color: #334155; margin-bottom: 0.3rem;">Shift <span style="color: #dc2626;">*</span></label>
                <select id="mobile_shift" name="shift_cd" onchange="matchMobileSpk()" class="form-control" style="width: 100%; min-height: 44px; font-size: 0.9rem; border: 1px solid #cbd5e1; border-radius: 8px; padding: 0.4rem 0.65rem;" required>
                    <option value="">-- Pilih Shift --</option>
                    <option value="A" {{ old('shift_cd') === 'A' ? 'selected' : '' }}>Shift A</option>
                    <option value="B" {{ old('shift_cd') === 'B' ? 'selected' : '' }}>Shift B</option>
                </select>
            </div>
        </div>

        @php
            $resolvePabrikCode = function ($g): string {
                $rawCd = strtoupper(trim((string) ($g->gudang_cd ?? '')));
                $rawNm = strtoupper(trim((string) ($g->gudang_nm ?? '')));
                if (str_contains($rawCd, 'BMB') || str_contains($rawNm, 'BAHTERA')) {
                    return 'BMB';
                }
                if (str_contains($rawCd, 'MFI') || str_contains($rawNm, 'MIRASA')) {
                    return 'MFI';
                }
                return $rawCd !== '' ? $rawCd : ('GDG-' . $g->gudang_id);
            };
        @endphp

        <div class="prod-mob-grid-2">
            <div>
                <label for="mobile_pabrik" style="display: block; font-size: 0.78rem; font-weight: 700; color: #334155; margin-bottom: 0.3rem;">Lokasi Pabrik <span style="color: #dc2626;">*</span></label>
                <select id="mobile_pabrik" name="lokasi_pabrik" onchange="onMobilePabrikChange(this)" class="form-control" style="width: 100%; min-height: 44px; font-size: 0.9rem; border: 1px solid #cbd5e1; border-radius: 8px; padding: 0.4rem 0.65rem;" required>
                    <option value="">-- Pilih Lokasi Pabrik --</option>
                    @foreach($gudangList as $g)
                        @php $gPabrikCode = $resolvePabrikCode($g); @endphp
                        <option value="{{ $gPabrikCode }}" data-gudang-id="{{ $g->gudang_id }}" {{ old('lokasi_pabrik') === $gPabrikCode ? 'selected' : '' }}>
                            {{ $g->gudang_nm }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="mobile_lini" style="display: block; font-size: 0.78rem; font-weight: 700; color: #334155; margin-bottom: 0.3rem;">Lini Produksi <span style="color: #dc2626;">*</span></label>
                <select id="mobile_lini" name="lini_produksi" onchange="matchMobileSpk()" class="form-control" style="width: 100%; min-height: 44px; font-size: 0.9rem; border: 1px solid #cbd5e1; border-radius: 8px; padding: 0.4rem 0.65rem;" required>
                    <option value="">-- Pilih Lini Produksi --</option>
                    @foreach($liniList as $lini)
                        <option value="{{ $lini->lini_nm }}" {{ old('lini_produksi') === $lini->lini_nm ? 'selected' : '' }}>
                            {{ $lini->lini_nm }}
                        </option>
                    @endforeach
                </select>
            </div>
        </div>

        {{-- AUTO-MATCH SPK MASAK / BPPB DARI GUDANG (WAJIB) --}}
        <input type="hidden" name="pakai_id" id="mobile_pakai_id" value="{{ old('pakai_id') }}" required>
        <div id="mobileAutoSpkCard" style="margin-bottom: 0.9rem; border-radius: 10px; padding: 0.7rem 0.85rem; background: #f8fafc; border: 1px solid #cbd5e1; font-size: 0.78rem; color: #334155;">
            Mencocokkan SPK Masak / BPPB dari Gudang...
        </div>

        <div style="margin-bottom: 0.85rem;">
            <label for="mobile_gudang" style="display: block; font-size: 0.78rem; font-weight: 700; color: #334155; margin-bottom: 0.3rem;">Gudang Simpan <span style="color: #dc2626;">*</span></label>
            @php
                $defaultGudangId = old('gudang_id') ?: ($gudangList->first(fn($g) => str_contains(strtoupper($g->gudang_nm), 'MIRASA'))?->gudang_id ?? $gudangList->first()?->gudang_id);
            @endphp
            <select id="mobile_gudang" name="gudang_id" onchange="onMobileGudangChange(this)" class="form-control" style="width: 100%; min-height: 44px; font-size: 0.9rem; border: 1px solid #cbd5e1; border-radius: 8px; padding: 0.4rem 0.65rem;" required>
                @foreach($gudangList as $g)
                    @php
                        $gPabrik = $resolvePabrikCode($g);
                    @endphp
                    <option value="{{ $g->gudang_id }}" data-pabrik="{{ $gPabrik }}" {{ (string) $defaultGudangId === (string) $g->gudang_id ? 'selected' : '' }}>
                        {{ $g->gudang_nm }}
                    </option>
                @endforeach
            </select>
        </div>

        {{-- Daftar Output Timbangan --}}
        <div style="border-top: 1px dashed #cbd5e1; padding-top: 0.95rem; margin-bottom: 0.85rem;">
            <div style="margin-bottom: 0.65rem;">
                <span style="font-size: 0.85rem; font-weight: 800; color: #0f172a;">Hasil Timbangan (WIP Utama, Berko, Lengket) <span style="color: #dc2626;">*</span></span>
                <div style="margin-top: 0.35rem; background: #fffbeb; border: 1px solid #fde68a; border-radius: 8px; padding: 0.45rem 0.65rem; font-size: 0.74rem; color: #92400e; line-height: 1.4;">
                    <strong>Catatan:</strong> Masukkan <strong>semua hasil masak sekaligus</strong> dalam satu pengiriman (produk utama beserta ikutannya seperti <strong>Berko, Lengket, dan Remahan</strong>). Klik <strong>+ Tambah Item Lainnya</strong> di bawah untuk menambah baris.
                </div>
            </div>

            <div id="mobileWipRows" style="display: flex; flex-direction: column; gap: 0.65rem;">
                <div class="mobile-wip-row" style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px; padding: 0.7rem;">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.45rem;">
                        <span class="row-label" style="display: inline-flex; align-items: center; gap: 0.35rem; font-size: 0.72rem; font-weight: 700; color: #475569;">ITEM <span class="row-num" style="display: inline-flex; align-items: center; justify-content: center; width: 20px; height: 20px; border-radius: 9999px; background: #0284c7; color: #fff; font-size: 0.68rem; font-weight: 800;">1</span></span>
                        <button type="button" onclick="removeMobileWipRow(this)" style="display: none; background: none; border: none; color: #dc2626; font-size: 0.75rem; font-weight: 700; cursor: pointer;">Hapus</button>
                    </div>
                    <div class="mob-ac-wrap" style="position: relative; margin-bottom: 0.5rem;">
                        <input type="hidden" name="output_items[0][barang_id]" class="mobile-barang-id" data-konversi="0" data-satuan-dasar="KG">
                        <input type="text" class="form-control mobile-barang-search" autocomplete="off"
                            placeholder="Ketik nama / kode barang (misal: asin, berko)..."
                            onfocus="showMobileAc(this)" oninput="filterMobileAc(this)"
                            style="width: 100%; min-height: 44px; font-size: 0.88rem; border: 1px solid #cbd5e1; border-radius: 8px; padding: 0.4rem 0.65rem; background: #fff;" required>
                        <div class="mob-ac-list" style="display: none; position: absolute; left: 0; right: 0; top: 100%; margin-top: 2px; background: #fff; border: 1px solid #cbd5e1; border-radius: 8px; box-shadow: 0 10px 20px rgba(15,23,42,0.14); max-height: 210px; overflow-y: auto; z-index: 50;"></div>
                    </div>
                    <div class="prod-mob-qty-grid is-kg">
                        <div>
                            <label style="display: block; font-size: 0.68rem; color: #64748b; margin-bottom: 0.15rem;">Qty <span style="color: #dc2626;">*</span></label>
                            <input type="number" step="0.01" min="0.01" name="output_items[0][qty_hasil]" class="form-control mobile-qty-hasil" oninput="syncMobileQtyKg(this)" placeholder="0" style="width: 100%; min-height: 42px; font-size: 0.92rem; font-weight: 700; border: 1px solid #cbd5e1; border-radius: 8px; padding: 0.35rem 0.55rem;" required>
                        </div>
                        <div>
                            <label style="display: block; font-size: 0.68rem; color: #64748b; margin-bottom: 0.15rem;">Satuan</label>
                            <select name="output_items[0][satuan_cd]" class="form-control mobile-satuan-select" onchange="syncMobileQtyKg(this)" style="width: 100%; min-height: 42px; font-size: 0.82rem; font-weight: 700; border: 1px solid #cbd5e1; border-radius: 8px; padding: 0.35rem 0.4rem;">
                                <option value="KG">KG</option>
                                <option value="KARTON">KARTON</option>
                                <option value="BOX">BOX</option>
                            </select>
                        </div>
                        <div class="mobile-kg-col" style="display: none;">
                            <label style="display: block; font-size: 0.68rem; color: #64748b; margin-bottom: 0.15rem;">Berat (Kg) <span style="color: #dc2626;">*</span></label>
                            <input type="number" step="0.01" min="0.01" name="output_items[0][qty_kg]" class="form-control mobile-qty-kg" placeholder="Kg" style="width: 100%; min-height: 42px; font-size: 0.92rem; font-weight: 700; background: #fff; border: 1px solid #cbd5e1; border-radius: 8px; padding: 0.35rem 0.55rem;">
                        </div>
                    </div>
                    <div style="margin-top: 0.45rem;">
                        <label style="display: block; font-size: 0.68rem; color: #64748b; margin-bottom: 0.15rem;">Grade Output</label>
                        <select name="output_items[0][grade_cd]" class="form-control mobile-grade-select" style="width: 100%; min-height: 38px; font-size: 0.82rem; font-weight: 700; border: 1px solid #cbd5e1; border-radius: 8px; padding: 0.3rem 0.5rem; background: #ffffff; color: #0f172a;">
                            <option value="RILIS" selected>RILIS (KW 1 / Normal)</option>
                            <option value="KW2">KW 2 (Turun Mutu)</option>
                            <option value="AFKIR">AFKIR (Reject)</option>
                        </select>
                    </div>
                </div>
            </div>

            <button type="button" onclick="addMobileWipRow()" style="width: 100%; min-height: 44px; margin-top: 0.65rem; background: #f8fafc; color: #0f172a; border: 1.5px dashed #94a3b8; border-radius: 10px; font-size: 0.85rem; font-weight: 700; cursor: pointer;">
                + Tambah Item Lainnya
            </button>
        </div>

        <div style="margin-bottom: 1rem;">
            <label for="mobile_catatan" style="display: block; font-size: 0.78rem; font-weight: 700; color: #334155; margin-bottom: 0.3rem;">Catatan Lapangan (Opsional)</label>
            <textarea id="mobile_catatan" name="catatan" rows="2" class="form-control" placeholder="Contoh: Berko 2 karung, WIP utama sudah ditimbang" style="width: 100%; font-size: 0.88rem; border: 1px solid #cbd5e1; border-radius: 8px; padding: 0.5rem 0.65rem;">{{ old('catatan') }}</textarea>
        </div>

        <button type="submit" id="btnSubmitMobile" style="width: 100%; min-height: 48px; background: #0f172a; color: #fff; border: none; border-radius: 10px; font-size: 0.95rem; font-weight: 800; cursor: pointer;">
            Simpan Hasil Produksi
        </button>
    </form>
</div>

{{-- POPUP SUKSES SIMPAN DATA --}}
@if (session('success'))
<div id="modalSuccessSave" style="display: flex; position: fixed; inset: 0; background: rgba(15,23,42,0.65); z-index: 9999; align-items: center; justify-content: center; padding: 1rem;">
    <div style="background: #fff; border-radius: 16px; width: 100%; max-width: 390px; box-shadow: 0 20px 25px -5px rgba(0,0,0,0.25); overflow: hidden; text-align: center;">
        <div style="padding: 1.35rem 1.25rem 0.75rem;">
            <div style="width: 56px; height: 56px; margin: 0 auto 0.75rem; border-radius: 9999px; background: #dcfce7; color: #16a34a; display: flex; align-items: center; justify-content: center;">
                <svg width="30" height="30" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
            </div>
            <h3 style="margin: 0 0 0.4rem; font-size: 1.05rem; font-weight: 800; color: #0f172a;">Data Berhasil Disimpan!</h3>
            <p style="margin: 0 0 0.85rem; font-size: 0.84rem; color: #334155; line-height: 1.5;">
                {{ session('success') }}
            </p>
            <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 0.55rem 0.75rem; font-size: 0.75rem; color: #475569;">
                Status saat ini: <strong>Menunggu Verifikasi Gudang</strong>. Anda dapat memantau statusnya di tab <strong>Riwayat</strong>.
            </div>
        </div>
        <div style="padding: 0.9rem 1.25rem 1.15rem; display: flex; gap: 0.6rem;">
            <a href="{{ route('produksi.mobile.riwayat') }}" style="flex: 1; min-height: 44px; display: inline-flex; align-items: center; justify-content: center; background: #fff; color: #0f172a; border: 1px solid #cbd5e1; border-radius: 10px; font-size: 0.84rem; font-weight: 700; text-decoration: none;">
                Lihat Riwayat
            </a>
            <button type="button" onclick="document.getElementById('modalSuccessSave').style.display='none'" style="flex: 1; min-height: 44px; background: #0f172a; color: #fff; border: none; border-radius: 10px; font-size: 0.84rem; font-weight: 700; cursor: pointer;">
                Input Lagi
            </button>
        </div>
    </div>
</div>
@endif

{{-- POPUP PERINGATAN DUPLIKAT INPUT HARI & LINI SAMA --}}
<div id="modalDupWarning" style="display: none; position: fixed; inset: 0; background: rgba(15,23,42,0.6); z-index: 9999; align-items: center; justify-content: center; padding: 1rem;">
    <div style="background: #fff; border-radius: 14px; width: 100%; max-width: 400px; box-shadow: 0 20px 25px -5px rgba(0,0,0,0.25); overflow: hidden;">
        <div style="padding: 1rem 1.15rem; background: #fffbeb; border-bottom: 1px solid #fde68a; display: flex; align-items: center; gap: 0.6rem;">
            <svg width="22" height="22" fill="none" stroke="#b45309" viewBox="0 0 24 24" style="flex-shrink: 0;"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
            <h3 style="margin: 0; font-size: 0.98rem; font-weight: 800; color: #92400e;">Peringatan: Data Sudah Pernah Diisi</h3>
        </div>
        <div style="padding: 1rem 1.15rem; font-size: 0.85rem; color: #334155; line-height: 1.5;">
            <p id="dupWarningText" style="margin: 0 0 0.65rem;"></p>
            <div id="dupMatchList" style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 0.6rem 0.75rem; font-size: 0.78rem; color: #0f172a; margin-bottom: 0.75rem;"></div>
            <p style="margin: 0; font-weight: 700; color: #0f172a;">Apakah Anda tetap ingin melanjutkan pengisian dan menyimpan data ini?</p>
        </div>
        <div style="padding: 0.85rem 1.15rem; background: #f8fafc; border-top: 1px solid #e2e8f0; display: flex; gap: 0.6rem;">
            <button type="button" onclick="closeDupWarning()" style="flex: 1; min-height: 42px; background: #fff; color: #334155; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 0.85rem; font-weight: 700; cursor: pointer;">
                Tidak, Batal
            </button>
            <button type="button" onclick="confirmDupSubmit()" style="flex: 1; min-height: 42px; background: #0f172a; color: #fff; border: none; border-radius: 8px; font-size: 0.85rem; font-weight: 700; cursor: pointer;">
                Ya, Tetap Lanjut
            </button>
        </div>
    </div>
</div>

{{-- POPUP KONFIRMASI SIMPAN HASIL PRODUKSI --}}
<div id="modalConfirmSaveProd" style="display: none; position: fixed; inset: 0; background: rgba(15,23,42,0.6); z-index: 9999; align-items: center; justify-content: center; padding: 1rem;">
    <div style="background: #fff; border-radius: 14px; width: 100%; max-width: 400px; max-height: 90vh; display: flex; flex-direction: column; box-shadow: 0 20px 25px -5px rgba(0,0,0,0.25); overflow: hidden;">
        <div style="padding: 1rem 1.15rem; background: #f8fafc; border-bottom: 1px solid #e2e8f0; flex-shrink: 0;">
            <h3 style="margin: 0; font-size: 0.98rem; font-weight: 800; color: #0f172a;">Konfirmasi Simpan Hasil Produksi</h3>
            <p style="margin: 0.2rem 0 0; font-size: 0.78rem; color: #64748b;">Pastikan data timbangan sudah sesuai sebelum dikirim ke gudang.</p>
        </div>
        <div style="padding: 1rem 1.15rem; font-size: 0.84rem; color: #334155; line-height: 1.5; overflow-y: auto;">
            <div id="confirmProdSummary" style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 0.7rem 0.85rem; margin-bottom: 0.75rem; font-size: 0.8rem;"></div>
            <p style="margin: 0; color: #475569; font-size: 0.82rem;">Apakah Anda yakin data hasil produksi ini sudah benar dan siap disimpan?</p>
        </div>
        <div style="padding: 0.85rem 1.15rem; background: #f8fafc; border-top: 1px solid #e2e8f0; display: flex; gap: 0.6rem;">
            <button type="button" onclick="closeConfirmSaveProd()" style="flex: 1; min-height: 44px; background: #fff; color: #334155; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 0.85rem; font-weight: 700; cursor: pointer;">
                Periksa Lagi
            </button>
            <button type="button" onclick="confirmProdSaveSubmit()" style="flex: 1; min-height: 44px; background: #0f172a; color: #fff; border: none; border-radius: 8px; font-size: 0.85rem; font-weight: 700; cursor: pointer;">
                Ya, Simpan Data
            </button>
        </div>
    </div>
</div>

<template id="mobileWipRowTpl">
    <div class="mobile-wip-row" style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px; padding: 0.7rem;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.45rem;">
            <span class="row-label" style="display: inline-flex; align-items: center; gap: 0.35rem; font-size: 0.72rem; font-weight: 700; color: #475569;">ITEM <span class="row-num" style="display: inline-flex; align-items: center; justify-content: center; width: 20px; height: 20px; border-radius: 9999px; background: #0284c7; color: #fff; font-size: 0.68rem; font-weight: 800;">1</span></span>
            <button type="button" onclick="removeMobileWipRow(this)" style="background: none; border: none; color: #dc2626; font-size: 0.75rem; font-weight: 700; cursor: pointer;">Hapus</button>
        </div>
        <div class="mob-ac-wrap" style="position: relative; margin-bottom: 0.5rem;">
            <input type="hidden" name="output_items[__IDX__][barang_id]" class="mobile-barang-id" data-konversi="0" data-satuan-dasar="KG">
            <input type="text" class="form-control mobile-barang-search" autocomplete="off"
                placeholder="Ketik nama / kode barang (misal: asin, berko)..."
                onfocus="showMobileAc(this)" oninput="filterMobileAc(this)"
                style="width: 100%; min-height: 44px; font-size: 0.88rem; border: 1px solid #cbd5e1; border-radius: 8px; padding: 0.4rem 0.65rem; background: #fff;" required>
            <div class="mob-ac-list" style="display: none; position: absolute; left: 0; right: 0; top: 100%; margin-top: 2px; background: #fff; border: 1px solid #cbd5e1; border-radius: 8px; box-shadow: 0 10px 20px rgba(15,23,42,0.14); max-height: 210px; overflow-y: auto; z-index: 50;"></div>
        </div>
        <div class="prod-mob-qty-grid is-kg">
            <div>
                <label style="display: block; font-size: 0.68rem; color: #64748b; margin-bottom: 0.15rem;">Qty <span style="color: #dc2626;">*</span></label>
                <input type="number" step="0.01" min="0.01" name="output_items[__IDX__][qty_hasil]" class="form-control mobile-qty-hasil" oninput="syncMobileQtyKg(this)" placeholder="0" style="width: 100%; min-height: 42px; font-size: 0.92rem; font-weight: 700; border: 1px solid #cbd5e1; border-radius: 8px; padding: 0.35rem 0.55rem;" required>
            </div>
            <div>
                <label style="display: block; font-size: 0.68rem; color: #64748b; margin-bottom: 0.15rem;">Satuan</label>
                <select name="output_items[__IDX__][satuan_cd]" class="form-control mobile-satuan-select" onchange="syncMobileQtyKg(this)" style="width: 100%; min-height: 42px; font-size: 0.82rem; font-weight: 700; border: 1px solid #cbd5e1; border-radius: 8px; padding: 0.35rem 0.4rem;">
                    <option value="KG">KG</option>
                    <option value="KARTON">KARTON</option>
                    <option value="BOX">BOX</option>
                </select>
            </div>
            <div class="mobile-kg-col" style="display: none;">
                <label style="display: block; font-size: 0.68rem; color: #64748b; margin-bottom: 0.15rem;">Berat (Kg) <span style="color: #dc2626;">*</span></label>
                <input type="number" step="0.01" min="0.01" name="output_items[__IDX__][qty_kg]" class="form-control mobile-qty-kg" placeholder="Kg" style="width: 100%; min-height: 42px; font-size: 0.92rem; font-weight: 700; background: #fff; border: 1px solid #cbd5e1; border-radius: 8px; padding: 0.35rem 0.55rem;">
            </div>
        </div>
        <div style="margin-top: 0.45rem;">
            <label style="display: block; font-size: 0.68rem; color: #64748b; margin-bottom: 0.15rem;">Grade Output</label>
            <select name="output_items[__IDX__][grade_cd]" class="form-control mobile-grade-select" style="width: 100%; min-height: 38px; font-size: 0.82rem; font-weight: 700; border: 1px solid #cbd5e1; border-radius: 8px; padding: 0.3rem 0.5rem; background: #ffffff; color: #0f172a;">
                <option value="RILIS" selected>RILIS (KW 1 / Normal)</option>
                <option value="KW2">KW 2 (Turun Mutu)</option>
                <option value="AFKIR">AFKIR (Reject)</option>
            </select>
        </div>
    </div>
</template>
@include('produksi.partials.pill-loader')
@endsection

@push('scripts')
@php
    $mobileBarangJson = $barangHasilList->map(fn($b) => [
        'id'       => $b->barang_id,
        'nm'       => $b->barang_nm,
        'cd'       => $b->barang_cd,
        'konversi' => (float) ($b->konversi_qty ?? 0),
        'satuan'   => strtoupper($b->satuanDasar?->satuan_cd ?? 'KG'),
    ])->values();
@endphp
<script>
    const MOBILE_BARANG_LIST = @json($mobileBarangJson);
    let mobileRowIdx = 1;
    let dupConfirmed = false;

    function showMobileAc(input) {
        renderMobileAc(input, input.value);
    }

    function filterMobileAc(input) {
        const wrap = input.closest('.mob-ac-wrap');
        const hidden = wrap?.querySelector('.mobile-barang-id');
        if (hidden) hidden.value = '';
        renderMobileAc(input, input.value);
    }

    function renderMobileAc(input, query) {
        const wrap = input.closest('.mob-ac-wrap');
        const listEl = wrap?.querySelector('.mob-ac-list');
        if (!listEl) return;

        // Tutup dropdown autocomplete lain yang sedang terbuka
        document.querySelectorAll('.mob-ac-list').forEach(el => {
            if (el !== listEl) el.style.display = 'none';
        });

        const terms = (query || '').toLowerCase().trim().split(/\s+/).filter(Boolean);
        const matches = MOBILE_BARANG_LIST.filter(b => {
            if (terms.length === 0) return true;
            const hay = (b.nm + ' ' + b.cd).toLowerCase();
            return terms.every(t => hay.includes(t));
        }).slice(0, 15);

        if (matches.length === 0) {
            listEl.innerHTML = '<div style="padding: 0.65rem 0.75rem; font-size: 0.8rem; color: #94a3b8;">Barang tidak ditemukan</div>';
        } else {
            listEl.innerHTML = matches.map(b =>
                `<div onclick="selectMobileAc(this, ${b.id})" style="padding: 0.6rem 0.75rem; border-bottom: 1px solid #f1f5f9; cursor: pointer; font-size: 0.84rem; color: #0f172a; display: flex; justify-content: space-between; align-items: center; gap: 0.5rem;">
                    <span style="font-weight: 600;">${b.nm}</span>
                    <span style="font-size: 0.72rem; color: #64748b; font-family: monospace; white-space: nowrap;">${b.cd}</span>
                </div>`
            ).join('');
        }
        listEl.style.display = 'block';
    }

    function selectMobileAc(el, barangId) {
        const item = MOBILE_BARANG_LIST.find(b => b.id === barangId);
        const wrap = el.closest('.mob-ac-wrap');
        const row = el.closest('.mobile-wip-row');
        if (!item || !wrap || !row) return;

        const hidden = wrap.querySelector('.mobile-barang-id');
        const search = wrap.querySelector('.mobile-barang-search');
        const listEl = wrap.querySelector('.mob-ac-list');

        hidden.value = item.id;
        hidden.dataset.konversi = item.konversi;
        hidden.dataset.satuanDasar = item.satuan;
        search.value = `${item.nm} (${item.cd})`;
        listEl.style.display = 'none';

        const satSelect = row.querySelector('.mobile-satuan-select');
        if (satSelect) {
            if (['BOX', 'KARTON', 'CTN'].includes(item.satuan)) {
                satSelect.value = item.satuan === 'BOX' ? 'BOX' : 'KARTON';
            } else {
                satSelect.value = 'KG';
            }
        }
        syncMobileQtyKg(hidden);
        if (window.__activeErpDraftManager) {
            window.__activeErpDraftManager.scheduleSave();
        }
    }

    document.addEventListener('click', function(e) {
        if (!e.target.closest('.mob-ac-wrap')) {
            document.querySelectorAll('.mob-ac-list').forEach(el => el.style.display = 'none');
        }
    });

    function onMobilePabrikChange(selOrVal) {
        const pabrikSel = typeof selOrVal === 'object' && selOrVal ? selOrVal : document.getElementById('mobile_pabrik');
        const pabrik = typeof selOrVal === 'string' ? selOrVal : (pabrikSel?.value || '');
        const selectedOpt = pabrikSel && pabrikSel.selectedIndex >= 0 ? pabrikSel.options[pabrikSel.selectedIndex] : null;
        const targetGudangId = selectedOpt?.dataset?.gudangId || '';
        const gdgSel = document.getElementById('mobile_gudang');
        if (gdgSel && (targetGudangId || pabrik)) {
            const targetOpt = (targetGudangId ? Array.from(gdgSel.options).find(o => String(o.value) === String(targetGudangId)) : null)
                || Array.from(gdgSel.options).find(o => o.dataset.pabrik === pabrik);
            if (targetOpt) gdgSel.value = targetOpt.value;
        }
        matchMobileSpk();
    }

    function onMobileGudangChange(gdgSel) {
        const opt = gdgSel.options[gdgSel.selectedIndex];
        const pabrikSel = document.getElementById('mobile_pabrik');
        if (opt && opt.dataset.pabrik && pabrikSel) {
            pabrikSel.value = opt.dataset.pabrik;
            matchMobileSpk();
        }
    }

    let mobileMatchedSpks = [];

    function applyMatchedSpk(spk) {
        const hid = document.getElementById('mobile_pakai_id');
        if (!hid || !spk) return;
        hid.value = spk.pakai_id;

        const gdgSel = document.getElementById('mobile_gudang');
        if (gdgSel && spk.gudang_tujuan_id) {
            const matchGdg = Array.from(gdgSel.options).find(o => String(o.value) === String(spk.gudang_tujuan_id));
            if (matchGdg) gdgSel.value = matchGdg.value;
        }
        const btn = document.getElementById('btnSubmitMobile');
        if (btn) {
            btn.disabled = false;
            btn.style.opacity = '1';
            btn.style.cursor = 'pointer';
        }
    }

    function selectMatchedSpk(pakaiId) {
        const found = mobileMatchedSpks.find(s => String(s.pakai_id) === String(pakaiId));
        if (found) applyMatchedSpk(found);
    }

    function renderMatchedSpkItems(items) {
        if (!Array.isArray(items) || items.length === 0) return '<div style="color:#64748b;">Tidak ada rincian bahan.</div>';
        return items.map(it =>
            `<div style="display:flex;justify-content:space-between;gap:0.5rem;"><span>&bull; ${it.nama}</span><strong>${it.qty} ${it.sat}</strong></div>`
        ).join('');
    }

    async function matchMobileSpk() {
        const card = document.getElementById('mobileAutoSpkCard');
        const hid = document.getElementById('mobile_pakai_id');
        const btn = document.getElementById('btnSubmitMobile');
        const tgl = document.getElementById('mobile_tgl')?.value || '';
        const shift = document.getElementById('mobile_shift')?.value || '';
        const pabrik = document.getElementById('mobile_pabrik')?.value || '';
        const lini = document.getElementById('mobile_lini')?.value || '';
        if (!card || !hid) return;

        hid.value = '';
        if (btn) {
            btn.disabled = true;
            btn.style.opacity = '0.5';
            btn.style.cursor = 'not-allowed';
        }
        if (!tgl || !shift || !pabrik || !lini) {
            card.style.background = '#f8fafc';
            card.style.borderColor = '#cbd5e1';
            card.style.color = '#475569';
            card.innerHTML = 'Silakan pilih <strong>Shift</strong>, <strong>Lokasi Pabrik</strong>, dan <strong>Lini Produksi</strong> untuk mencocokkan SPK Masak / BPPB dari Gudang secara otomatis.';
            return;
        }
        card.style.background = '#f8fafc';
        card.style.borderColor = '#cbd5e1';
        card.style.color = '#334155';
        card.innerHTML = 'Mencocokkan SPK Masak / BPPB dari Gudang...';

        try {
            const url = `{{ route('produksi.mobile.match-spk') }}?tanggal=${encodeURIComponent(tgl)}&shift_cd=${encodeURIComponent(shift)}&lokasi_pabrik=${encodeURIComponent(pabrik)}&lini_produksi=${encodeURIComponent(lini)}`;
            const res = await fetch(url, { headers: { 'Accept': 'application/json' } });
            const json = await res.json();
            mobileMatchedSpks = Array.isArray(json.matched) ? json.matched : [];

            if (mobileMatchedSpks.length === 0) {
                card.style.background = '#fef2f2';
                card.style.borderColor = '#fecaca';
                card.style.color = '#991b1b';
                card.innerHTML = `
                    <div style="font-weight:800;margin-bottom:0.2rem;">SPK Masak / BPPB Belum Ditemukan</div>
                    <div style="line-height:1.4;">Belum ada pengeluaran bahan dari Gudang untuk <strong>${tgl}</strong> &bull; <strong>Shift ${shift}</strong> &bull; <strong>${pabrik}</strong> &bull; <strong>${lini}</strong>. Hubungi admin gudang terlebih dahulu agar <em>traceability</em> terjaga.</div>
                `;
                return;
            }

            if (mobileMatchedSpks.length === 1) {
                const spk = mobileMatchedSpks[0];
                applyMatchedSpk(spk);
                card.style.background = '#ecfdf5';
                card.style.borderColor = '#a7f3d0';
                card.style.color = '#065f46';
                card.innerHTML = `
                    <div style="display:flex;justify-content:space-between;align-items:center;gap:0.4rem;flex-wrap:wrap;margin-bottom:0.35rem;">
                        <span style="font-weight:800;">Terhubung Otomatis: ${spk.pakai_no}</span>
                        <span style="font-size:0.68rem;font-weight:700;padding:0.1rem 0.45rem;border-radius:9999px;background:#ffffff;border:1px solid #a7f3d0;color:#047857;">${spk.status_label}</span>
                    </div>
                    <div style="background:#ffffff;border:1px solid #d1fae5;border-radius:8px;padding:0.45rem 0.65rem;color:#334155;display:flex;flex-direction:column;gap:0.15rem;">
                        ${renderMatchedSpkItems(spk.items)}
                    </div>
                `;
                return;
            }

            // Jika ada lebih dari 1 BPPB yang cocok di kombinasi yang sama
            const first = mobileMatchedSpks[0];
            applyMatchedSpk(first);
            card.style.background = '#fffbeb';
            card.style.borderColor = '#fcd34d';
            card.style.color = '#92400e';
            card.innerHTML = `
                <div style="font-weight:800;margin-bottom:0.35rem;">Ditemukan ${mobileMatchedSpks.length} SPK / BPPB Cocok (Pilih salah satu):</div>
                <div style="display:flex;flex-direction:column;gap:0.4rem;">
                    ${mobileMatchedSpks.map((spk, idx) => `
                        <label style="display:block;background:#ffffff;border:1px solid #fde68a;border-radius:8px;padding:0.45rem 0.6rem;cursor:pointer;color:#0f172a;">
                            <div style="display:flex;align-items:center;gap:0.4rem;font-weight:700;margin-bottom:0.2rem;">
                                <input type="radio" name="matched_spk_pick" value="${spk.pakai_id}" ${idx === 0 ? 'checked' : ''} onchange="selectMatchedSpk(this.value)">
                                <span>${spk.pakai_no}</span>
                                <span style="margin-left:auto;font-size:0.68rem;color:#64748b;">${spk.status_label}</span>
                            </div>
                            <div style="font-size:0.72rem;color:#475569;padding-left:1.15rem;">${renderMatchedSpkItems(spk.items)}</div>
                        </label>
                    `).join('')}
                </div>
            `;
        } catch (err) {
            card.style.background = '#fef2f2';
            card.style.borderColor = '#fecaca';
            card.style.color = '#991b1b';
            card.innerHTML = 'Gagal memeriksa SPK Masak / BPPB. Periksa koneksi lalu coba lagi.';
        }
    }

    document.addEventListener('DOMContentLoaded', () => {
        matchMobileSpk();
    });

    function syncMobileQtyKg(el) {
        const row = el.closest('.mobile-wip-row');
        if (!row) return;
        const hidden = row.querySelector('.mobile-barang-id');
        const search = row.querySelector('.mobile-barang-search');
        const sat = row.querySelector('.mobile-satuan-select')?.value || 'KG';
        const qtyHasilEl = row.querySelector('.mobile-qty-hasil');
        const qtyKgEl = row.querySelector('.mobile-qty-kg');
        const qtyGrid = row.querySelector('.prod-mob-qty-grid');
        const kgCol = row.querySelector('.mobile-kg-col');
        const isKg = (sat === 'KG');

        if (qtyGrid) qtyGrid.classList.toggle('is-kg', isKg);
        if (kgCol) kgCol.style.display = isKg ? 'none' : 'block';
        if (qtyKgEl) qtyKgEl.required = !isKg;

        const qtyVal = parseFloat(qtyHasilEl?.value || 0);
        if (!qtyVal || qtyVal <= 0) {
            if (qtyKgEl) qtyKgEl.value = '';
            return;
        }

        if (isKg) {
            qtyKgEl.value = qtyVal;
        } else {
            let konv = parseFloat(hidden?.dataset?.konversi || 0);
            if (!konv || konv <= 1) {
                const nm = (search?.value || '').toUpperCase();
                konv = nm.includes('7KG') ? 7 : 6;
            }
            qtyKgEl.value = (qtyVal * konv).toFixed(2).replace(/\.00$/, '');
        }
    }

    function addMobileWipRow() {
        const tpl = document.getElementById('mobileWipRowTpl').innerHTML.replace(/__IDX__/g, mobileRowIdx);
        document.getElementById('mobileWipRows').insertAdjacentHTML('beforeend', tpl);
        mobileRowIdx++;
        refreshMobileRowLabels();
    }

    function removeMobileWipRow(btn) {
        const rows = document.querySelectorAll('#mobileWipRows .mobile-wip-row');
        if (rows.length <= 1) return;
        btn.closest('.mobile-wip-row').remove();
        refreshMobileRowLabels();
        if (window.__activeErpDraftManager) {
            window.__activeErpDraftManager.scheduleSave();
        }
    }

    function refreshMobileRowLabels() {
        const rows = document.querySelectorAll('#mobileWipRows .mobile-wip-row');
        rows.forEach((row, idx) => {
            const num = row.querySelector('.row-num');
            if (num) num.textContent = (idx + 1);
            const del = row.querySelector('button[onclick*="removeMobileWipRow"]');
            if (del) del.style.display = rows.length <= 1 ? 'none' : 'inline-block';
        });
    }

    function closeDupWarning() {
        document.getElementById('modalDupWarning').style.display = 'none';
    }

    function confirmDupSubmit() {
        dupConfirmed = true;
        closeDupWarning();
        const btn = document.getElementById('btnSubmitMobile');
        if (btn) {
            btn.disabled = true;
            btn.textContent = 'Menyimpan...';
        }
        showProdLoading('Menyimpan Setoran WIP');
        document.getElementById('formMobileProduksi').submit();
    }

    function closeConfirmSaveProd() {
        document.getElementById('modalConfirmSaveProd').style.display = 'none';
    }

    function confirmProdSaveSubmit() {
        closeConfirmSaveProd();
        confirmDupSubmit();
    }

    function openConfirmSaveProd() {
        const tgl = document.getElementById('mobile_tgl')?.value || '-';
        const shift = document.getElementById('mobile_shift')?.value || '-';
        const pabrik = document.getElementById('mobile_pabrik')?.value || '-';
        const lini = document.getElementById('mobile_lini')?.value || '-';
        const rows = Array.from(document.querySelectorAll('#mobileWipRows .mobile-wip-row'));
        const itemsHtml = rows.map(r => {
            const nm = r.querySelector('.mobile-barang-search')?.value || '-';
            const qty = r.querySelector('.mobile-qty-hasil')?.value || '0';
            const sat = r.querySelector('.mobile-satuan-select')?.value || 'KG';
            return `<div style="display:flex;justify-content:space-between;gap:0.5rem;padding:2px 0;"><span>&bull; ${nm}</span><strong>${qty} ${sat}</strong></div>`;
        }).join('');

        document.getElementById('confirmProdSummary').innerHTML = `
            <div style="display:flex;justify-content:space-between;padding-bottom:0.4rem;margin-bottom:0.4rem;border-bottom:1px dashed #cbd5e1;">
                <span style="color:#64748b;">Tanggal / Shift</span>
                <strong style="color:#0f172a;">${tgl} &bull; Shift ${shift}</strong>
            </div>
            <div style="display:flex;justify-content:space-between;padding-bottom:0.4rem;margin-bottom:0.4rem;border-bottom:1px dashed #cbd5e1;">
                <span style="color:#64748b;">Pabrik / Lini</span>
                <strong style="color:#0f172a;">${pabrik} &bull; ${lini}</strong>
            </div>
            <div style="color:#64748b;margin-bottom:0.2rem;">Rincian Hasil Timbangan:</div>
            <div style="color:#0f172a;">${itemsHtml}</div>
        `;
        document.getElementById('modalConfirmSaveProd').style.display = 'flex';
    }

    document.getElementById('formMobileProduksi').addEventListener('submit', async function(e) {
        if (dupConfirmed) return;
        e.preventDefault();

        const pakaiHid = document.getElementById('mobile_pakai_id');
        if (!pakaiHid || !pakaiHid.value) {
            alert('SPK Masak / BPPB dari Gudang belum ditemukan untuk kombinasi Tanggal, Shift, Pabrik, dan Lini ini.');
            return;
        }

        const rows = document.querySelectorAll('#mobileWipRows .mobile-wip-row');
        for (let i = 0; i < rows.length; i++) {
            const hid = rows[i].querySelector('.mobile-barang-id');
            const inp = rows[i].querySelector('.mobile-barang-search');
            if (!hid || !hid.value) {
                alert('Silakan pilih barang dari daftar rekomendasi pada ITEM ' + (i + 1) + '.');
                if (inp) {
                    inp.focus();
                    showMobileAc(inp);
                }
                return;
            }
        }

        const btn = document.getElementById('btnSubmitMobile');
        if (btn) {
            btn.disabled = true;
            btn.textContent = 'Memeriksa & Menyimpan...';
        }
        showProdLoading('Menyimpan Setoran WIP');

        const tgl = document.getElementById('mobile_tgl').value;
        const pabrik = document.getElementById('mobile_pabrik').value;
        const lini = document.getElementById('mobile_lini').value;

        try {
            const url = `{{ route('produksi.mobile.check-duplicate') }}?produksi_tgl=${encodeURIComponent(tgl)}&lokasi_pabrik=${encodeURIComponent(pabrik)}&lini_produksi=${encodeURIComponent(lini)}`;
            const res = await fetch(url, { headers: { 'Accept': 'application/json' } });
            const json = await res.json();

            if (json.exists && Array.isArray(json.matches) && json.matches.length > 0) {
                hideProdLoading();
                document.getElementById('dupWarningText').innerHTML =
                    `Data hasil produksi untuk tanggal <strong>${tgl}</strong>, pabrik <strong>${pabrik}</strong>, dan lini <strong>${lini}</strong> sudah ada di riwayat:`;
                document.getElementById('dupMatchList').innerHTML = json.matches.map(m =>
                    `<div>&bull; <strong>${m.produksi_no}</strong> (Shift ${m.shift_cd} &bull; ${m.total_wip_qty} kg)</div>`
                ).join('');
                document.getElementById('modalDupWarning').style.display = 'flex';
                if (btn) {
                    btn.disabled = false;
                    btn.textContent = 'Simpan Hasil Produksi';
                }
                return;
            }
        } catch (err) {
            // Jika cek gagal karena jaringan, tetap izinkan lanjut submit
        }

        hideProdLoading();
        if (btn) {
            btn.disabled = false;
            btn.textContent = 'Simpan Hasil Produksi';
        }
        openConfirmSaveProd();
    });
</script>
<script src="{{ asset('js/penjualan/auto-draft-helper.js') }}?v={{ filemtime(public_path('js/penjualan/auto-draft-helper.js')) }}"></script>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        if (typeof window.initErpAutoDraft === 'function') {
            window.initErpAutoDraft({
                formId: 'formMobileProduksi',
                storageKey: 'erp_mirasa_draft_produksi_mobile_v1',
                excludeNames: ['matched_spk_pick'],
                skipRestore: {{ ($errors->any() || session('error') || session('success')) ? 'true' : 'false' }},
                beforeRestore: function (draft) {
                    const f = draft && draft.fields ? draft.fields : {};
                    let maxIdx = 0;
                    Object.keys(f).forEach((k) => {
                        const m = k.match(/^output_items\[(\d+)\]/);
                        if (m) {
                            const idx = parseInt(m[1], 10);
                            if (idx > maxIdx) maxIdx = idx;
                        }
                    });
                    while (document.querySelectorAll('#mobileWipRows .mobile-wip-row').length <= maxIdx) {
                        addMobileWipRow();
                    }
                },
                onRestore: function () {
                    document.querySelectorAll('#mobileWipRows .mobile-wip-row').forEach((row) => {
                        const hid = row.querySelector('.mobile-barang-id');
                        const search = row.querySelector('.mobile-barang-search');
                        if (hid && hid.value && typeof MOBILE_BARANG_LIST !== 'undefined') {
                            const item = MOBILE_BARANG_LIST.find(b => String(b.id) === String(hid.value));
                            if (item) {
                                hid.dataset.konversi = item.konversi;
                                hid.dataset.satuanDasar = item.satuan;
                                if (search) search.value = `${item.nm} (${item.cd})`;
                            }
                        }
                        if (hid) syncMobileQtyKg(hid);
                    });
                    onMobilePabrikChange(document.getElementById('mobile_pabrik'));
                }
            });
        }
    });
</script>
@endpush
