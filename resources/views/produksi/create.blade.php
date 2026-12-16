@extends('layouts.app')

@section('title', 'Catat Hasil Produksi Harian - ERP PT Mirasa')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/produksi/produksi-create.css') }}?v={{ filemtime(public_path('css/produksi/produksi-create.css')) }}">
@endpush

@section('content')
<div class="produksi-container">
    {{-- Breadcrumb & Header --}}
    <div style="margin-bottom: 1.25rem;">
        <a href="{{ route('produksi.index') }}" style="color: #64748b; text-decoration: none; font-size: 0.85rem; display: inline-flex; align-items: center; gap: 0.35rem; margin-bottom: 0.35rem;">
            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
            Kembali ke Hasil Barang Produksi
        </a>
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.75rem;">
            <div>
                <div style="display: flex; align-items: center; gap: 0.65rem; flex-wrap: wrap;">
                    <h1 style="font-size: 1.5rem; font-weight: 700; color: #0f172a; margin: 0;">
                        Pencatatan Hasil Produksi Fisik
                    </h1>
                    <span id="erpDraftBadge" class="erp-draft-badge" style="display: none;" title="Perubahan formulir tersimpan sementara di browser">
                        <span class="erp-draft-dot" aria-hidden="true"></span>
                        <span>Draft Tersimpan</span>
                    </span>
                </div>
                <p style="color: #64748b; font-size: 0.875rem; margin-top: 0.25rem; margin-bottom: 0;">
                    Pencatatan aktual hasil penggorengan, penimbangan output fisik barang setengah jadi (WIP), dan pemantauan rendemen olahan berdasarkan dokumen pengeluaran gudang (BPPB).
                </p>
            </div>
        </div>
    </div>

    @include('penjualan.partials.auto-draft-banner', [
        'message' => 'Draft pencatatan hasil produksi sebelumnya dipulihkan secara otomatis.'
    ])

    @if(session('error'))
        <div style="background: #fef2f2; border: 1.5px solid #fecaca; border-radius: 8px; padding: 0.85rem 1.25rem; color: #991b1b; margin-bottom: 1.25rem; font-size: 0.875rem; font-weight: 600;">
            {{ session('error') }}
        </div>
    @endif

    <form action="{{ route('produksi.store') }}" method="POST" id="formProduksi">
        @csrf

        {{-- BAGIAN 1: INFORMASI DOKUMEN & INTEGRASI PEMAKAIAN BAHAN --}}
        <div class="card" style="margin-bottom: 1.25rem;">
            <div class="card-header" style="background: #f8fafc; border-bottom: 1px solid #e2e8f0; padding: 0.875rem 1.25rem;">
                <strong style="color: #0f172a; font-size: 0.95rem; display: flex; align-items: center; gap: 0.4rem;">
                    <span>1. Dokumen Pengeluaran Gudang &amp; Parameter Operasional Produksi</span>
                </strong>
            </div>
            <div style="padding: 1.25rem;">
                {{-- Status Dokumen otomatis POSTED (Pencatatan aktual pasca-produksi final) --}}
                <input type="hidden" name="status_cd" id="status_cd" value="POSTED">

                {{-- LANGKAH UTAMA: TARIK DATA DARI DOKUMEN BPPB GUDANG (DENGAN PILIHAN LOKASI PRODUKSI SEBELUM TARIK DATA) --}}
                <div style="background: #f8fafc; padding: 0.95rem 1.15rem; border-radius: 8px; border: 1px solid #cbd5e1; margin-bottom: 1.25rem;">
                    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.5rem; margin-bottom: 0.5rem;">
                        <span style="font-size: 0.85rem; font-weight: 700; color: #0f172a; display: flex; align-items: center; gap: 0.35rem;">
                            <span>Tarik Data Dokumen Pengeluaran Gudang (BPPB):</span>
                        </span>
                        <span style="font-size: 0.75rem; color: #64748b;">
                            Pilih lokasi dan dokumen BPPB pengeluaran bahan dari Bagian Gudang untuk ditarik ke laporan produksi.
                        </span>
                    </div>

                    <div style="display: flex; gap: 0.5rem; align-items: center; flex-wrap: wrap;">
                        {{-- 1. Pilihan Lokasi Produksi SEBELUM Tarik Data --}}
                        <div style="width: 250px; min-width: 220px;">
                            <select name="lokasi_pabrik" id="lokasi_pabrik" class="form-control" required style="width: 100%; height: 38px; font-size: 0.85rem;" onchange="if(typeof window.onLokasiProduksiChange === 'function') { window.onLokasiProduksiChange(this.value); } else if(typeof window.fetchAndApplyProduksiNo === 'function') { window.fetchAndApplyProduksiNo(null, this.value); }">
                                <option value="">-- Pilih Lokasi Produksi --</option>
                                @foreach ($gudangList as $gdg)
                                    @php
                                        $pabrikCd = str_contains(strtoupper($gdg->gudang_cd), 'BMB') ? 'BMB' : 'MFI';
                                    @endphp
                                    <option value="{{ $pabrikCd }}" 
                                            data-gudang-id="{{ $gdg->gudang_id }}"
                                            {{ old('lokasi_pabrik') === $pabrikCd ? 'selected' : '' }}>
                                        {{ $gdg->gudang_nm }} ({{ $gdg->gudang_cd }})
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        {{-- 2. Dropdown Tarik Data Dokumen BPPB --}}
                        <div style="flex: 1; min-width: 280px;">
                            @php
                                $hasOldLokasi = !empty(old('lokasi_pabrik'));
                            @endphp
                            <select name="pakai_id" id="pakai_id" class="form-control" style="width: 100%; height: 38px; font-size: 0.85rem;" onchange="loadPakaiData(this.value)" {{ $hasOldLokasi ? '' : 'disabled' }}>
                                <option value="">{{ $hasOldLokasi ? '-- Pilih Dokumen Pengeluaran Bahan (BPPB) --' : '-- Pilih Lokasi Produksi Terlebih Dahulu --' }}</option>
                                @forelse ($pakaiList as $pk)
                                    @php
                                        $tujuanGdgCd = strtoupper($pk->gudangTujuan?->gudang_cd ?? '');
                                        $tujuanGdgNm = strtoupper($pk->gudangTujuan?->gudang_nm ?? '');
                                        $asalGdgCd = strtoupper($pk->gudang?->gudang_cd ?? '');
                                        $asalGdgNm = strtoupper($pk->gudang?->gudang_nm ?? '');
                                        $lokasiDb = strtoupper($pk->lokasi_pabrik ?? '');

                                        $isTujuanBmb = str_contains($tujuanGdgCd, 'BMB') || str_contains($tujuanGdgNm, 'BAHTERA') || str_contains($tujuanGdgNm, 'BMB');
                                        $isAsalBmb = str_contains($asalGdgCd, 'BMB') || str_contains($asalGdgNm, 'BAHTERA') || str_contains(strtoupper($pk->pakai_no), 'BMB') || $lokasiDb === 'BMB';

                                        // Bangun data-pabrik untuk smart filter dropdown
                                        $pabrikMatches = [];
                                        if ($isTujuanBmb || $isAsalBmb) {
                                            $pabrikMatches[] = 'BMB';
                                        }
                                        if (!$isAsalBmb || str_contains($asalGdgCd, 'MFI') || $lokasiDb === 'MFI') {
                                            $pabrikMatches[] = 'MFI';
                                        }
                                        if (empty($pabrikMatches)) {
                                            $pabrikMatches[] = 'MFI';
                                        }
                                        $pabrikAttr = implode(',', array_unique($pabrikMatches));

                                        // Label entitas dan info tujuan
                                        $displayTag = $isTujuanBmb ? 'BMB' : ($isAsalBmb ? 'BMB' : ($lokasiDb ?: 'MFI'));
                                        $tujuanText = $pk->gudangTujuan ? " [Tujuan: {$pk->gudangTujuan->gudang_nm}]" : '';
                                    @endphp
                                    <option value="{{ $pk->pakai_id }}" 
                                            data-pabrik="{{ $pabrikAttr }}" 
                                            data-tujuan="{{ $pk->tujuan_pemakaian }}" 
                                            data-tgl="{{ Carbon\Carbon::parse($pk->pakai_tgl)->format('Y-m-d') }}" 
                                            {{ (string)old('pakai_id', request('pakai_id')) === (string)$pk->pakai_id ? 'selected' : '' }}>
                                        [{{ $pk->pakai_no }}] [{{ $displayTag }}] {{ Carbon\Carbon::parse($pk->pakai_tgl)->format('d/m/Y') }} - {{ $pk->tujuan_pemakaian }}{{ $tujuanText }} ({{ $pk->details->count() }} item bahan) {{ $pk->status_st === 'DRAFT' ? '• PROSES PRODUKSI' : '' }}
                                    </option>
                                @empty
                                    <option value="" disabled>-- Tidak ada dokumen BPPB yang siap diproses --</option>
                                @endforelse
                            </select>
                        </div>

                        {{-- 3. Tombol Tarik Ulang --}}
                        <button type="button" id="btnTarikPakai" class="btn btn-secondary btn-sm" onclick="loadPakaiData(document.getElementById('pakai_id').value)" style="height: 38px; padding: 0 0.95rem; font-weight: 700; display: inline-flex; align-items: center; gap: 0.4rem; white-space: nowrap;" {{ $hasOldLokasi ? '' : 'disabled' }}>
                            <svg id="iconTarikPakai" width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                            <span id="btnTarikPakaiText">Tarik Ulang</span>
                        </button>
                    </div>
                    <div id="pakaiMatchNotice" style="display: none; font-size: 0.775rem; font-weight: 600; margin-top: 0.5rem;"></div>

                    {{-- TABEL PEMAKAIAN BAHAN BAKU (SESUAI BLUEPRINT 9.B.1) --}}
                    @include('produksi.partials.card-pemakaian-table')
                </div>

                {{-- PARAMETER OPERASIONAL PRODUKSI (NOMOR DOKUMEN, TANGGAL, SHIFT, LINI, BF, GUDANG) --}}
                <div class="prod-param-grid">
                    {{-- 1. No. Dokumen Produksi Resmi (Standar Mirasa: {seq}/PRD/MFI/{mm}/{yy}) --}}
                    <div>
                        <label for="produksi_no" style="display: block; font-size: 0.8rem; font-weight: 700; color: #334155; margin-bottom: 0.35rem;">
                            No. Dokumen Produksi <span style="color: #ef4444;">*</span>
                        </label>
                        <input type="text" name="produksi_no" id="produksi_no" class="form-control" value="{{ old('produksi_no', $autoProduksiNo ?? '') }}" style="font-family: monospace; font-weight: 700; color: #0f172a; background: #ffffff; height: 38px;" required>
                        <small id="produksi_no_help" style="display: none; color: #64748b; font-size: 0.725rem; margin-top: 0.25rem;">Nomor urut resmi dokumen hasil produksi.</small>
                    </div>

                    {{-- 2. Tanggal Produksi --}}
                    <div>
                        <label style="display: block; font-size: 0.8rem; font-weight: 700; color: #334155; margin-bottom: 0.35rem;">
                            Tanggal Produksi <span style="color: #ef4444;">*</span>
                        </label>
                        <input type="date" name="produksi_tgl" id="produksi_tgl" class="form-control" value="{{ old('produksi_tgl', date('Y-m-d')) }}" required style="height: 38px;" onchange="updateHariLabel(); if(typeof window.fetchAndApplyProduksiNo === 'function') window.fetchAndApplyProduksiNo(this.value); fetchNextKarton(); syncLaborFromKaryawan(); fetchKursJisdor();">
                        <div id="hariLabel" style="font-size: 0.75rem; color: #475569; font-weight: 600; margin-top: 0.25rem;"></div>
                    </div>

                    {{-- 3. Shift Kerja Produksi --}}
                    <div id="sectionShiftSelection">
                        <label style="display: block; font-size: 0.8rem; font-weight: 700; color: #334155; margin-bottom: 0.35rem;">
                            Shift Kerja Produksi <span style="color: #ef4444;">*</span>
                        </label>
                        <input type="hidden" name="shift_cd" id="shift_cd" value="{{ old('shift_cd', 'A') }}">
                        <input type="hidden" name="jam_produksi" id="jam_produksi" value="{{ old('jam_produksi', date('H:i')) }}">
                        <div style="display: flex; background: #f1f5f9; padding: 3px; border-radius: 8px; border: 1px solid #cbd5e1; gap: 3px; height: 38px;">
                            <button type="button" id="btnShiftA" onclick="selectShift('A')" 
                                style="flex: 1; padding: 0.4rem 0.75rem; font-weight: 800; font-size: 0.85rem; border: none; border-radius: 6px; cursor: pointer; transition: all 0.2s ease;"
                                class="{{ old('shift_cd', 'A') === 'A' ? 'shift-segmented-active active-a' : 'shift-segmented-inactive' }}">
                                Shift A
                            </button>
                            <button type="button" id="btnShiftB" onclick="selectShift('B')" 
                                style="flex: 1; padding: 0.4rem 0.75rem; font-weight: 800; font-size: 0.85rem; border: none; border-radius: 6px; cursor: pointer; transition: all 0.2s ease;"
                                class="{{ old('shift_cd', 'A') === 'B' ? 'shift-segmented-active active-b' : 'shift-segmented-inactive' }}">
                                Shift B
                            </button>
                        </div>
                        <small style="color: #64748b; font-size: 0.725rem; margin-top: 0.25rem; display: block;">Regu operasional shift.</small>
                    </div>

                    {{-- 4. Lini Produksi --}}
                    <div>
                        <label style="display: block; font-size: 0.8rem; font-weight: 700; color: #334155; margin-bottom: 0.35rem;">
                            Lini Produksi <span style="color: #ef4444;">*</span>
                        </label>
                        <select name="lini_produksi" id="lini_produksi" class="form-control" required style="height: 38px;" onchange="onLiniProduksiChange()">
                            <option value="">-- Pilih Lini Produksi --</option>
                            @if(isset($liniList) && $liniList->isNotEmpty())
                                @foreach($liniList as $lini)
                                    <option value="{{ $lini->lini_nm }}" 
                                        data-tipe="{{ $lini->tipe_batch }}" 
                                        data-kategori="{{ $lini->kategori_lini }}" 
                                        data-cd="{{ $lini->lini_cd }}" 
                                        {{ old('lini_produksi') === $lini->lini_nm ? 'selected' : '' }}>
                                        {{ $lini->lini_nm }}
                                    </option>
                                @endforeach
                            @endif
                        </select>
                        <small style="color: #64748b; font-size: 0.725rem; margin-top: 0.25rem; display: block;">Pilih lini mesin penggorengan.</small>
                    </div>

                    {{-- 5. Jumlah BF Aktif (Disembunyikan sementara sesuai arahan) --}}
                    <input type="hidden" name="bf_aktif_count" id="bf_aktif_count" value="{{ old('bf_aktif_count', 0) }}">

                    {{-- 6. Gudang Penyimpanan Hasil Produksi --}}
                    <div>
                        <label style="display: block; font-size: 0.8rem; font-weight: 700; color: #334155; margin-bottom: 0.35rem;">
                            Gudang Penyimpanan Hasil Produksi <span style="color: #ef4444;">*</span>
                        </label>
                        <select name="gudang_id" id="gudang_id" class="form-control" required style="height: 38px;">
                            <option value="">-- Pilih Gudang Penyimpanan --</option>
                            @foreach ($gudangList as $gdg)
                                <option value="{{ $gdg->gudang_id }}" {{ old('gudang_id') == $gdg->gudang_id ? 'selected' : '' }}>
                                    {{ $gdg->gudang_nm }} ({{ $gdg->gudang_cd }})
                                </option>
                            @endforeach
                        </select>
                        <small style="color: #64748b; font-size: 0.725rem; margin-top: 0.25rem; display: block;">Lokasi gudang fisik tempat penyimpanan barang jadi/WIP.</small>
                    </div>
                </div>
            </div>
        </div>

        {{-- BAGIAN 2: HASIL BARANG PRODUKSI (BARANG JADI & OLAHAN CURAH) --}}
        @include('produksi.partials.card-output-dinamis')

        {{-- BAGIAN 3: PENOMORAN BATCH, KEMASAN & KEDALUWARSA PRODUK --}}
        @include('produksi.partials.card-shift-karton')

        {{-- BAGIAN 4: PEMANTAUAN RENDEMEN & PERFORMA MASAK FISIK (LIVE MONITOR) --}}
        <div class="card" style="margin-bottom: 1.25rem; border: 1px solid #cbd5e1; border-radius: 8px; background: #ffffff;">
            <div class="card-header" style="background: #f8fafc; border-bottom: 1px solid #e2e8f0; padding: 0.875rem 1.25rem;">
                <strong style="color: #0f172a; font-size: 0.95rem; display: flex; align-items: center; gap: 0.4rem;">
                    <span>4. Pemantauan Rendemen &amp; Performa Masak Fisik</span>
                </strong>
            </div>
            <div style="padding: 1.25rem;">
                {{-- 4 KOTAK KPI METRIK FISIK --}}
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem; margin-bottom: 1rem;">
                    {{-- Metrik 1: Singkong Mentah Masuk (Readonly dari Dokumen BPPB) --}}
                    <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 1rem; text-align: center;">
                        <span style="font-size: 0.725rem; font-weight: 700; text-transform: uppercase; color: #64748b; letter-spacing: 0.04em; display: block;">
                            Singkong Masuk (BPPB)
                        </span>
                        <div id="liveSingkongFisik" style="font-size: 1.4rem; font-weight: 800; color: #0f172a; margin-top: 0.25rem;">
                            {{ number_format((float)old('singkong_qty', 0), 2, ',', '.') }} kg
                        </div>
                        <input type="hidden" name="singkong_qty" id="singkong_qty" value="{{ old('singkong_qty', 0) }}">
                        <input type="hidden" name="kulitan_qty" id="kulitan_qty" value="{{ old('kulitan_qty', 0) }}">
                        <input type="hidden" name="kupasan_qty" id="kupasan_qty" value="{{ old('kupasan_qty', 0) }}">
                        <input type="hidden" name="singkong_tipe" id="singkong_tipe" value="{{ old('singkong_tipe', 'KULIT') }}">
                        <small id="liveSingkongKonversi" style="color: #64748b; font-size: 0.7rem; display: block; margin-top: 0.25rem;">Otomatis ditarik dari dokumen BPPB</small>
                    </div>

                    {{-- Metrik 2: Total Output Jadi --}}
                    <div style="background: #f8fafc; border: 1px solid #cbd5e1; border-radius: 8px; padding: 1rem; text-align: center;">
                        <span style="font-size: 0.725rem; font-weight: 700; text-transform: uppercase; color: #475569; letter-spacing: 0.04em; display: block;">
                            Total Output Hasil Jadi
                        </span>
                        <div id="liveOutputFisik" style="font-size: 1.4rem; font-weight: 800; color: #0f172a; margin-top: 0.25rem;">
                            0.00 kg
                        </div>
                        <small style="color: #64748b; font-size: 0.7rem;">WIP Utama + Curah + Berko &amp; Remahan</small>
                    </div>

                    {{-- Metrik 3: Rendemen Penggorengan (Dinamis Sesuai Jenis Singkong) --}}
                    <div style="background: #f0fdf4; border: 1px solid #bbf7d0; border-radius: 8px; padding: 1rem; text-align: center;">
                        <span id="liveRendemenTitle" style="font-size: 0.725rem; font-weight: 700; text-transform: uppercase; color: #15803d; letter-spacing: 0.04em; display: block;">
                            Rendemen Penggorengan
                        </span>
                        <div id="liveRendemenDisplay" style="font-size: 1.4rem; font-weight: 800; color: #16a34a; margin-top: 0.25rem;">
                            0.00%
                        </div>
                        <span id="liveRendemenStatusDisplay" style="font-size: 0.725rem; font-weight: 700; color: #15803d; display: block; margin-top: 0.25rem;">
                            Menunggu timbangan
                        </span>
                        <small id="liveRendemenSubKonversi" style="color: #64748b; font-size: 0.675rem; display: none; margin-top: 0.35rem; font-weight: 600; line-height: 1.25;">
                            {{-- Diisi dinamis via JS jika olah singkong kupas: ⓘ Setara Rendemen Kulit: 29,09% (Target: ≥ 33%) --}}
                        </small>
                    </div>
                </div>

                {{-- CATATAN OPERASIONAL SHIFT --}}
                <div>
                    <label style="display: block; font-size: 0.8rem; font-weight: 700; color: #334155; margin-bottom: 0.35rem;">
                        Catatan &amp; Kendala Operasional Shift
                    </label>
                    <textarea name="catatan_txt" id="catatan_txt" rows="2" class="form-control" style="font-size: 0.825rem;" placeholder="Catatan kendala teknis mesin, karakteristik singkong hari ini, pergantian regu, atau keterangan tambahan lain...">{{ old('catatan_txt') }}</textarea>
                </div>
            </div>
        </div>

        {{-- VARIABEL BIAYA & FINANSIAL HPP (DIKELOLA & DIKALKULASI DI MODUL FINANCE: /produksi/hpp/create) --}}
        <input type="hidden" name="minyak_sawit_qty" id="minyak_sawit_qty" value="{{ old('minyak_sawit_qty', 0) }}">
        <input type="hidden" name="minyak_kelapa_qty" id="minyak_kelapa_qty" value="{{ old('minyak_kelapa_qty', 0) }}">
        <input type="hidden" name="bumbu_qty" id="bumbu_qty" value="{{ old('bumbu_qty', 0) }}">
        <input type="hidden" name="karton_baru_qty" id="karton_baru_qty" value="{{ old('karton_baru_qty', 0) }}">
        <input type="hidden" name="karton_bekas_qty" id="karton_bekas_qty" value="{{ old('karton_bekas_qty', 0) }}">
        <input type="hidden" name="plastik_hd_qty" id="plastik_hd_qty" value="{{ old('plastik_hd_qty', 0) }}">
        <input type="hidden" name="lakban_besar_qty" id="lakban_besar_qty" value="{{ old('lakban_besar_qty', 0) }}">
        <input type="hidden" name="lakban_kecil_qty" id="lakban_kecil_qty" value="{{ old('lakban_kecil_qty', 0) }}">
        <input type="hidden" name="tali_rafia_qty" id="tali_rafia_qty" value="{{ old('tali_rafia_qty', 0) }}">
        <input type="hidden" name="cng_mmbtu" id="cng_mmbtu" value="{{ old('cng_mmbtu', 0) }}">
        <input type="hidden" name="tk_jumlah_org" id="tk_jumlah_org" value="{{ old('tk_jumlah_org', 0) }}">
        <input type="hidden" name="singkong_nilai" id="singkong_nilai" value="{{ old('singkong_nilai', 0) }}">
        <input type="hidden" name="minyak_nilai" id="minyak_nilai" value="{{ old('minyak_nilai', 0) }}">
        <input type="hidden" name="bumbu_nilai" id="bumbu_nilai" value="{{ old('bumbu_nilai', 0) }}">
        <input type="hidden" name="karton_baru_nilai" id="karton_baru_nilai" value="{{ old('karton_baru_nilai', 0) }}">
        <input type="hidden" name="karton_bekas_nilai" id="karton_bekas_nilai" value="{{ old('karton_bekas_nilai', 0) }}">
        <input type="hidden" name="plastik_hd_nilai" id="plastik_hd_nilai" value="{{ old('plastik_hd_nilai', 0) }}">
        <input type="hidden" name="lakban_besar_nilai" id="lakban_besar_nilai" value="{{ old('lakban_besar_nilai', 0) }}">
        <input type="hidden" name="lakban_kecil_nilai" id="lakban_kecil_nilai" value="{{ old('lakban_kecil_nilai', 0) }}">
        <input type="hidden" name="tali_rafia_nilai" id="tali_rafia_nilai" value="{{ old('tali_rafia_nilai', 0) }}">
        <input type="hidden" name="cng_tarif_usd" id="cng_tarif_usd" value="{{ old('cng_tarif_usd', 14.50) }}">
        <input type="hidden" name="cng_kurs_jisdor" id="cng_kurs_jisdor" value="{{ old('cng_kurs_jisdor', 18138) }}">
        <input type="hidden" name="cng_tarif" id="cng_tarif" value="{{ old('cng_tarif', 263001) }}">
        <input type="hidden" name="cng_nilai" id="cng_nilai" value="{{ old('cng_nilai', 0) }}">
        <input type="hidden" name="tk_total_nilai" id="tk_total_nilai" value="{{ old('tk_total_nilai', 0) }}">
        <input type="hidden" name="total_biaya_produksi" id="total_biaya_produksi" value="0">
        <input type="hidden" name="hpp_per_kg" id="hpp_per_kg" value="0">
        <input type="hidden" name="qc_pengawasan_nilai" id="qc_pengawasan_nilai" value="0">
        <input type="hidden" name="limbah_kimia_nilai" id="limbah_kimia_nilai" value="0">
        <input type="hidden" name="fotocopy_nilai" id="fotocopy_nilai" value="0">
        <input type="hidden" name="sarung_tangan_plastik_nilai" id="sarung_tangan_plastik_nilai" value="0">
        <input type="hidden" name="sarung_tangan_kain_nilai" id="sarung_tangan_kain_nilai" value="0">
        <input type="hidden" name="sarung_tangan_plastik_qty" id="sarung_tangan_plastik_qty" value="0">
        <input type="hidden" name="sarung_tangan_kain_qty" id="sarung_tangan_kain_qty" value="0">
        <input type="hidden" name="listrik_air_telp_nilai" id="listrik_air_telp_nilai" value="0">
        <input type="hidden" name="pemeliharaan_mesin_nilai" id="pemeliharaan_mesin_nilai" value="0">
        <input type="hidden" name="penyusutan_mesin_nilai" id="penyusutan_mesin_nilai" value="0">
        <input type="hidden" name="limbah_padat_nilai" id="limbah_padat_nilai" value="0">

        {{-- ACTION BUTTONS --}}
        <div style="display: flex; justify-content: flex-end; gap: 0.75rem; align-items: center; margin-top: 1.25rem;">
            <a href="{{ route('produksi.index') }}" class="btn btn-secondary" style="padding: 0.65rem 1.25rem; font-weight: 600;">Batal</a>
            <button type="button" onclick="openModalConfirmCreate()" class="btn btn-primary" style="background: #0f172a; border-color: #0f172a; color: #fff; padding: 0.65rem 1.5rem; font-size: 0.9rem; font-weight: 700;">
                Simpan Lembar Produksi Harian
            </button>
        </div>
    </form>

    {{-- MODAL KONFIRMASI SIMPAN & PRE-FLIGHT VERIFICATION --}}
    @include('produksi.partials.modal-confirm-create')
</div>

@push('scripts')
    <script>
        window.appConfig = {
            nextKartonUrl: "{{ route('produksi.next-karton') }}",
            pakaiDataUrl: "{{ url('produksi/pakai-data') }}",
            syncKaryawanUrl: "{{ route('produksi.sync-karyawan') }}",
            kursJisdorUrl: "{{ route('produksi.kurs-jisdor') }}",
            barangHasilList: @json($barangHasilList ?? []),
            oldOutputItems: @json(old('output_items', [])),
            initialFohRates: @json($fohRates ?? []),
            initialEnergiTkRates: @json($energiTkRates ?? []),
            kartonRates: @json($kartonRates ?? ['baru' => 8741, 'puteran' => 0, 'reject' => 0]),
            quickUpdateTarifUrl: "{{ route('master.tarif_produksi.quick-update') }}"
        };
    </script>
    <script src="{{ asset('js/penjualan/auto-draft-helper.js') }}?v={{ filemtime(public_path('js/penjualan/auto-draft-helper.js')) }}"></script>
    <script src="{{ asset('js/produksi/produksi-create.js') }}?v={{ time() }}"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const formProd = document.getElementById('formProduksi');
            if (formProd) {
                formProd.addEventListener('click', function (e) {
                    if (e.target.closest('button') && window.__activeErpDraftManager) {
                        setTimeout(() => window.__activeErpDraftManager.scheduleSave(), 80);
                    }
                });
            }
            if (typeof window.initErpAutoDraft === 'function') {
                window.initErpAutoDraft({
                    formId: 'formProduksi',
                    storageKey: 'erp_mirasa_draft_produksi_create_v1',
                    skipRestore: {{ ($errors->any() || session('error') || request()->filled('pakai_id')) ? 'true' : 'false' }},
                    beforeRestore: function (draft) {
                        const f = draft && draft.fields ? draft.fields : {};
                        const lokasiEl = document.getElementById('lokasi_pabrik');
                        if (lokasiEl && f.lokasi_pabrik) {
                            lokasiEl.value = f.lokasi_pabrik;
                            if (typeof window.onLokasiProduksiChange === 'function') {
                                window.onLokasiProduksiChange(f.lokasi_pabrik);
                            }
                        }
                        let maxIdx = -1;
                        Object.keys(f).forEach((k) => {
                            const m = k.match(/^output_items\[(\d+)\]/);
                            if (m) {
                                const idx = parseInt(m[1], 10);
                                if (idx > maxIdx) maxIdx = idx;
                            }
                        });
                        const tbody = document.getElementById('tbodyOutputFg');
                        if (tbody && typeof window.addFgRow === 'function' && maxIdx >= 0) {
                            while (tbody.querySelectorAll('.row-output-fg').length <= maxIdx) {
                                window.addFgRow();
                            }
                        }
                    },
                    onRestore: function (draft) {
                        const f = draft && draft.fields ? draft.fields : {};
                        if (f.pakai_id && typeof window.loadPakaiData === 'function') {
                            window.loadPakaiData(f.pakai_id);
                        }
                        if (typeof window.recalculateSummary === 'function') {
                            window.recalculateSummary();
                        }
                    }
                });
            }
        });
    </script>
@endpush
@endsection
