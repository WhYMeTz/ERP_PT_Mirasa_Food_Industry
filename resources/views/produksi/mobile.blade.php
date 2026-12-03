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
        <h1 style="margin: 0; font-size: 1.15rem; font-weight: 800; color: #0f172a;">Form Hasil Produksi (WIP)</h1>
        <p style="margin: 0.15rem 0 0; font-size: 0.78rem; color: #64748b;">Catat hasil timbangan produksi &bull; Otomatis masuk antrean verifikasi gudang</p>
    </div>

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

        @if($pakaiList->isNotEmpty())
            <div style="margin-bottom: 0.9rem; padding-bottom: 0.85rem; border-bottom: 1px dashed #cbd5e1;">
                <label for="mobile_pakai" style="display: block; font-size: 0.78rem; font-weight: 700; color: #334155; margin-bottom: 0.3rem;">Referensi SPK Masak / BPPB (Opsional)</label>
                <select id="mobile_pakai" name="pakai_id" onchange="onMobileBppbChange(this)" class="form-control" style="width: 100%; min-height: 44px; font-size: 0.88rem; border: 1px solid #cbd5e1; border-radius: 8px; padding: 0.4rem 0.65rem;">
                    <option value="">-- Tanpa Referensi SPK --</option>
                    @foreach($pakaiList as $pk)
                        @php
                            $pkTujuan = strtoupper(($pk->gudangTujuan?->gudang_cd ?? '') . ' ' . ($pk->gudangTujuan?->gudang_nm ?? ''));
                            $pkAsal = strtoupper(($pk->gudang?->gudang_cd ?? '') . ' ' . ($pk->gudang?->gudang_nm ?? ''));
                            $pkLoc = strtoupper($pk->lokasi_pabrik ?? '');
                            $pkPabrik = (str_contains($pkTujuan, 'BMB') || str_contains($pkTujuan, 'BAHTERA') || str_contains($pkAsal, 'BMB') || str_contains($pkAsal, 'BAHTERA') || str_contains(strtoupper($pk->pakai_no ?? ''), 'BMB') || $pkLoc === 'BMB') ? 'BMB' : 'MFI';
                            $pkGudang = $pk->gudang_tujuan_id ?: $pk->gudang_id;
                            $pkTgl = $pk->pakai_tgl ? \Carbon\Carbon::parse($pk->pakai_tgl)->format('Y-m-d') : date('Y-m-d');
                            $pkItems = ($pk->details ?? collect())->map(function ($d) {
                                $q = (float) ($d->qty_keluar ?? ($d->pakai_qty ?? ($d->qty ?? 0)));
                                $sat = strtoupper($d->satuan_cd ?? ($d->barang?->satuanDasar?->satuan_cd ?? ''));
                                return [
                                    'nama' => $d->barang?->barang_nm ?? '-',
                                    'qty'  => number_format($q, fmod($q, 1) === 0.0 ? 0 : 2, ',', '.'),
                                    'sat'  => $sat,
                                ];
                            })->values();
                        @endphp
                        <option value="{{ $pk->pakai_id }}"
                            data-pabrik="{{ $pkPabrik }}"
                            data-tgl="{{ $pkTgl }}"
                            data-gudang="{{ $pkGudang }}"
                            data-tujuan="{{ strtoupper($pk->tujuan_pemakaian ?? '') }}"
                            data-items='@json($pkItems)'
                            {{ (string) old('pakai_id') === (string) $pk->pakai_id ? 'selected' : '' }}>
                            {{ $pk->pakai_no }} ({{ \Carbon\Carbon::parse($pk->pakai_tgl)->format('d/m') }} &bull; {{ $pk->tujuan_pemakaian }})
                        </option>
                    @endforeach
                </select>
                <div id="mobileBppbPreview" style="display: none; margin-top: 0.5rem; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 0.55rem 0.7rem; font-size: 0.76rem; color: #334155;">
                    <div style="font-weight: 700; color: #0f172a; margin-bottom: 0.25rem;">Rincian Bahan Terpakai (BPPB):</div>
                    <div id="mobileBppbPreviewList" style="display: flex; flex-direction: column; gap: 0.15rem;"></div>
                </div>
            </div>
        @endif

        <div class="prod-mob-grid-2">
            <div>
                <label for="mobile_tgl" style="display: block; font-size: 0.78rem; font-weight: 700; color: #334155; margin-bottom: 0.3rem;">Tanggal <span style="color: #dc2626;">*</span></label>
                <input type="date" id="mobile_tgl" name="produksi_tgl" value="{{ old('produksi_tgl', date('Y-m-d')) }}" class="form-control" style="width: 100%; min-height: 44px; font-size: 0.9rem; border: 1px solid #cbd5e1; border-radius: 8px; padding: 0.4rem 0.65rem;" required>
            </div>
            <div>
                <label for="mobile_shift" style="display: block; font-size: 0.78rem; font-weight: 700; color: #334155; margin-bottom: 0.3rem;">Shift <span style="color: #dc2626;">*</span></label>
                <select id="mobile_shift" name="shift_cd" class="form-control" style="width: 100%; min-height: 44px; font-size: 0.9rem; border: 1px solid #cbd5e1; border-radius: 8px; padding: 0.4rem 0.65rem;" required>
                    <option value="A" {{ old('shift_cd', 'A') === 'A' ? 'selected' : '' }}>Shift A</option>
                    <option value="B" {{ old('shift_cd') === 'B' ? 'selected' : '' }}>Shift B</option>
                </select>
            </div>
        </div>

        <div class="prod-mob-grid-2">
            <div>
                <label for="mobile_pabrik" style="display: block; font-size: 0.78rem; font-weight: 700; color: #334155; margin-bottom: 0.3rem;">Lokasi Pabrik <span style="color: #dc2626;">*</span></label>
                <select id="mobile_pabrik" name="lokasi_pabrik" onchange="onMobilePabrikChange(this.value)" class="form-control" style="width: 100%; min-height: 44px; font-size: 0.9rem; border: 1px solid #cbd5e1; border-radius: 8px; padding: 0.4rem 0.65rem;" required>
                    <option value="MFI" {{ old('lokasi_pabrik', 'MFI') === 'MFI' ? 'selected' : '' }}>MFI (Barat)</option>
                    <option value="BMB" {{ old('lokasi_pabrik') === 'BMB' ? 'selected' : '' }}>BMB (Timur)</option>
                </select>
            </div>
            <div>
                <label for="mobile_lini" style="display: block; font-size: 0.78rem; font-weight: 700; color: #334155; margin-bottom: 0.3rem;">Lini Produksi <span style="color: #dc2626;">*</span></label>
                <select id="mobile_lini" name="lini_produksi" class="form-control" style="width: 100%; min-height: 44px; font-size: 0.9rem; border: 1px solid #cbd5e1; border-radius: 8px; padding: 0.4rem 0.65rem;" required>
                    @foreach($liniList as $lini)
                        <option value="{{ $lini->lini_nm }}" {{ old('lini_produksi') === $lini->lini_nm ? 'selected' : '' }}>
                            {{ $lini->lini_nm }}
                        </option>
                    @endforeach
                </select>
            </div>
        </div>

        <div style="margin-bottom: 0.85rem;">
            <label for="mobile_gudang" style="display: block; font-size: 0.78rem; font-weight: 700; color: #334155; margin-bottom: 0.3rem;">Gudang Tujuan Setoran <span style="color: #dc2626;">*</span></label>
            @php
                $defaultGudangId = old('gudang_id') ?: ($gudangList->first(fn($g) => str_contains(strtoupper($g->gudang_nm), 'MIRASA'))?->gudang_id ?? $gudangList->first()?->gudang_id);
            @endphp
            <select id="mobile_gudang" name="gudang_id" onchange="onMobileGudangChange(this)" class="form-control" style="width: 100%; min-height: 44px; font-size: 0.9rem; border: 1px solid #cbd5e1; border-radius: 8px; padding: 0.4rem 0.65rem;" required>
                @foreach($gudangList as $g)
                    @php
                        $gPabrik = (str_contains(strtoupper($g->gudang_cd ?? ''), 'BMB') || str_contains(strtoupper($g->gudang_nm ?? ''), 'BAHTERA')) ? 'BMB' : 'MFI';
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
    }

    document.addEventListener('click', function(e) {
        if (!e.target.closest('.mob-ac-wrap')) {
            document.querySelectorAll('.mob-ac-list').forEach(el => el.style.display = 'none');
        }
    });

    function onMobilePabrikChange(pabrik) {
        const gdgSel = document.getElementById('mobile_gudang');
        if (gdgSel) {
            const targetOpt = Array.from(gdgSel.options).find(o => o.dataset.pabrik === pabrik);
            if (targetOpt) gdgSel.value = targetOpt.value;
        }
    }

    function onMobileGudangChange(gdgSel) {
        const opt = gdgSel.options[gdgSel.selectedIndex];
        const pabrikSel = document.getElementById('mobile_pabrik');
        if (opt && opt.dataset.pabrik && pabrikSel) {
            pabrikSel.value = opt.dataset.pabrik;
        }
    }

    function onMobileBppbChange(sel) {
        const box = document.getElementById('mobileBppbPreview');
        const list = document.getElementById('mobileBppbPreviewList');
        if (!box || !list || !sel) return;

        const opt = sel.options[sel.selectedIndex];
        if (!sel.value || !opt) {
            box.style.display = 'none';
            list.innerHTML = '';
            return;
        }

        // Auto-tarik Tanggal, Lokasi Pabrik, Gudang Tujuan & Lini Produksi dari data BPPB
        const tglEl = document.getElementById('mobile_tgl');
        if (tglEl && opt.dataset.tgl) tglEl.value = opt.dataset.tgl;

        const pabrikSel = document.getElementById('mobile_pabrik');
        if (pabrikSel && opt.dataset.pabrik) {
            pabrikSel.value = opt.dataset.pabrik;
        }

        const gdgSel = document.getElementById('mobile_gudang');
        if (gdgSel) {
            const directGdg = opt.dataset.gudang && Array.from(gdgSel.options).find(o => String(o.value) === String(opt.dataset.gudang));
            if (directGdg) {
                gdgSel.value = directGdg.value;
            } else if (opt.dataset.pabrik) {
                const matchPabrik = Array.from(gdgSel.options).find(o => o.dataset.pabrik === opt.dataset.pabrik);
                if (matchPabrik) gdgSel.value = matchPabrik.value;
            }
        }

        const liniSel = document.getElementById('mobile_lini');
        const tujuan = (opt.dataset.tujuan || '').toUpperCase();
        if (liniSel && tujuan) {
            const matchedLini = Array.from(liniSel.options).find(o => {
                const val = o.value.toUpperCase();
                const shortKey = val.replace(/^PRODUKSI\s+/, '').trim();
                return tujuan === val || tujuan.includes(val) || (shortKey && tujuan.includes(shortKey));
            });
            if (matchedLini) liniSel.value = matchedLini.value;
        }

        if (!opt.dataset.items) {
            box.style.display = 'none';
            list.innerHTML = '';
            return;
        }

        try {
            const items = JSON.parse(opt.dataset.items);
            if (!Array.isArray(items) || items.length === 0) {
                box.style.display = 'none';
                list.innerHTML = '';
                return;
            }
            list.innerHTML = items.map(it =>
                `<div style="display: flex; justify-content: space-between; gap: 0.5rem;"><span>&bull; ${it.nama}</span><strong>${it.qty} ${it.sat}</strong></div>`
            ).join('');
            box.style.display = 'block';
        } catch (e) {
            box.style.display = 'none';
        }
    }

    document.addEventListener('DOMContentLoaded', () => {
        const bppbSel = document.getElementById('mobile_pakai');
        if (bppbSel && bppbSel.value) onMobileBppbChange(bppbSel);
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

    document.getElementById('formMobileProduksi').addEventListener('submit', async function(e) {
        if (dupConfirmed) return;
        e.preventDefault();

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

        dupConfirmed = true;
        this.submit();
    });
</script>
@endpush
