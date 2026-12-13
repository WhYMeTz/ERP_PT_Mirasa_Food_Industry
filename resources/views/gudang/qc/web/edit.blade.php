@extends('layouts.app')

@section('title', 'Edit Dokumen QC ' . $qc->qc_no . ' - PT Mirasa')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/gudang/qc/web/qc-edit-desktop.css') }}">
@endpush

@php
    $kat = strtoupper((string)($qc->kategori_barang ?: 'SINGKONG'));
    $firstDetail = $qc->details->first();
    $qcdtlId = $firstDetail?->qcdtl_id ?? 0;
    $barangId = $firstDetail?->barang_id ?? ($barangs->firstWhere('barang_nm', 'like', '%Singkong%')?->barang_id ?? $barangs->first()?->barang_id);
    $totalGross = $qc->details->sum('qty_timbang_gross');
    $totalNetto = $qc->details->sum('qty_netto_lolos');
    $totalReject = $qc->details->sum('qty_reject');

    $revisi = '1';
    $tglTerbit = '11-09-2023';

    if ($kat === 'SINGKONG') {
        $docNo = 'MFI/HACCP-04/FRM-03/048/VIII/2021';
        $docTitle = 'Standar Kebeterimaan Bahan Baku Singkong';
    } elseif ($kat === 'MINYAK') {
        $docNo = 'MFI/HACCP-04/FRM-03/029/VIII/2021';
        $docTitle = 'Cheklist Pemeriksaan Kedatangan Minyak Goreng';
    } elseif ($kat === 'PLASTIK') {
        $docNo = 'MFI/HACCP-04/FRM-03/030/VIII/2021';
        $docTitle = 'Cheklist Pemeriksaan Kedatangan Plastik';
    } elseif ($kat === 'KARTON') {
        $docNo = 'MFI/HACCP-04/FRM-03/031/VIII/2021';
        $docTitle = 'Cheklist Pemeriksaan Kedatangan Karton';
    } elseif ($kat === 'MSG') {
        $docNo = 'MFI/HACCP-04/FRM-03/032/VIII/2021';
        $docTitle = 'Cheklist Pemeriksaan Kedatangan MSG';
    } elseif ($kat === 'GARAM') {
        $docNo = 'MFI/HACCP-04/FRM-03/033/VIII/2021';
        $docTitle = 'Cheklist Pemeriksaan Kedatangan Garam';
    } elseif ($kat === 'PERENYAH') {
        $docNo = 'MFI/HACCP-04/FRM-03/063/IX/2023';
        $docTitle = 'Cheklist Pemeriksaan Kedatangan Perenyah';
        $revisi = '0';
        $tglTerbit = '14-09-2023';
    } else {
        $docNo = 'MFI/HACCP-04/FRM-03/048/VIII/2021';
        $docTitle = 'Cheklist Standar Kebeterimaan Bahan Baku';
    }

    $ref = request('ref');
    if ($ref === 'detail') {
        $backUrl = route('qc.inbound.show', $qc->qc_id);
        $backLabel = 'Kembali ke Detail QC';
    } else {
        $backUrl = route('qc.inbound.index');
        $backLabel = 'Kembali ke Riwayat QC';
    }

    // Perhitungan Over-PO (Memperhitungkan Parsial yang Sudah Diterima Gudang)
    $poObj = $qc->po;
    $poTotalPesan = $poObj ? (float) $poObj->details->sum('pesan_qty') : 0;
    
    // Kuantitas yang sudah diterima gudang dari dokumen lain selain dokumen QC ini
    $qtyTerimaDokumenIni = $qc->terima ? (float) $qc->terima->details->sum('terima_qty') : 0;
    $poSudahMasukGudang = $poObj ? max(0, (float) $poObj->details->sum('terima_qty') - $qtyTerimaDokumenIni) : 0;
    $poSisaKuota = $poObj ? max(0, $poTotalPesan - $poSudahMasukGudang) : 0;

    $isOverPo = false;
    $selisihLebihPo = 0;
    $persenLebihPo = 0;
    $satuanCd = $kat === 'SINGKONG' ? 'kg' : ($firstDetail?->barang?->satuanDasar?->satuan_cd ?? 'kg');
    
    // Muatan fisik aktual: prioritaskan timbangan gross fisik jika ada, atau muatan turun di pabrik / surat jalan
    $muatanAcuan = $totalGross > 0 ? (float) $totalGross : (float) ($qc->jumlah_di_pabrik ?: $qc->jumlah_surat_jalan);

    if ($poObj && $poTotalPesan > 0) {
        if ($muatanAcuan > $poSisaKuota) {
            $isOverPo = true;
            $selisihLebihPo = $muatanAcuan - $poSisaKuota;
            $persenLebihPo = $poSisaKuota > 0 ? round(($selisihLebihPo / $poSisaKuota) * 100, 1) : 100;
        }
    }
@endphp

@section('content')
{{-- TOP HEADER COMMAND (STANDAR PO GUDANG) --}}
<div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 1.5rem; flex-wrap: wrap; gap: 1rem;">
    <div>
        <a href="{{ $backUrl }}" style="color: #64748b; text-decoration: none; font-size: 0.8125rem; font-weight: 600; display: inline-flex; align-items: center; gap: 0.35rem; margin-bottom: 0.35rem;">
            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
            {{ $backLabel }}
        </a>
        <div style="display: flex; align-items: center; gap: 0.75rem; flex-wrap: wrap;">
            <h1 style="font-size: 1.625rem; font-weight: 700; color: #0f172a; margin: 0; letter-spacing: -0.02em;">
                Edit Dokumen QC: {{ $qc->qc_no }}
            </h1>
            <span class="badge" style="background:#e0f2fe; color:#0369a1; font-weight: 700;">Status: {{ $qc->status_qc }}</span>
            <span class="badge" style="background:#f1f5f9; color:#475569; font-weight: 700;">Komoditas: {{ $kat }}</span>
            @if ($kat === 'SINGKONG')
                <span class="badge" style="{{ ($qc->tahap_uji ?? 'PENGUJIAN_1') === 'PENGUJIAN_2' ? 'background:#f3e8ff; color:#7e22ce; border: 1px solid #d8b4fe;' : 'background:#e0f2fe; color:#0369a1; border: 1px solid #bae6fd;' }} font-weight: 700;">
                    {{ ($qc->tahap_uji ?? 'PENGUJIAN_1') === 'PENGUJIAN_2' ? 'Pengujian II (Produksi)' : 'Pengujian I (Kedatangan)' }}
                </span>
            @endif
        </div>
        <p style="color: #64748b; font-size: 0.8125rem; margin-top: 0.25rem; margin-bottom: 0; line-height: 1.45;">
            Koreksi dan sesuaikan data dokumen pemeriksaan mutu, parameter sampling laboratorium, tonase timbangan fisik, serta lembar HACCP.
        </p>
    </div>
    <div style="display: flex; gap: 0.5rem; align-items: center;">
        <button type="button" onclick="openHaccpModal('{{ $qc->qc_id }}', '{{ $qc->qc_no }}')" class="btn-pill-outline" style="border-radius: 8px; padding: 0.45rem 0.85rem;">
            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
            <span>Lihat Dokumen HACCP</span>
        </button>
    </div>
</div>

{{-- ALERT SUKSES DENGAN NOTIFIKASI JELAS --}}
@if (session('success'))
    <div style="margin-bottom: 1.25rem; background: #f0fdf4; border: 1.5px solid #22c55e; border-radius: 8px; padding: 0.9rem 1.25rem; display: flex; align-items: center; justify-content: space-between; gap: 1rem; box-shadow: 0 2px 4px rgba(34, 197, 94, 0.1);">
        <div style="display: flex; align-items: center; gap: 0.75rem;">
            <div style="width: 32px; height: 32px; border-radius: 50%; background: #22c55e; color: #ffffff; display: flex; align-items: center; justify-content: center; font-size: 1.1rem; flex-shrink: 0; font-weight: 900;">
                ✓
            </div>
            <div>
                <strong style="color: #15803d; font-size: 0.95rem;">{{ session('success') }}</strong>
                <div style="font-size: 0.8rem; color: #166534; margin-top: 2px;">
                    Perubahan data berhasil tersimpan ke sistem. Periksa isian formulir di bawah ini untuk memastikan hasil revisi Anda telah sesuai.
                </div>
            </div>
        </div>
        <a href="{{ route('qc.inbound.index') }}" class="btn btn-sm" style="background: #15803d; color: #ffffff; font-weight: 700; text-decoration: none; border-radius: 6px; padding: 0.45rem 0.9rem; white-space: nowrap;">
            Selesai &amp; Kembali ke Riwayat &rarr;
        </a>
    </div>
@endif

{{-- BANNER KHUSUS PENGUJIAN 2 (LANJUTAN SISA MUATAN BAK) --}}
@if (($qc->tahap_uji ?? 'PENGUJIAN_1') === 'PENGUJIAN_2')
    <div style="margin-bottom: 1.25rem; background: #faf5ff; border: 1.5px solid #d8b4fe; border-radius: 10px; padding: 1rem 1.25rem;">
        <div style="display: flex; justify-content: space-between; align-items: flex-start; gap: 1rem; flex-wrap: wrap;">
            <div style="display: flex; gap: 0.85rem; align-items: flex-start;">
                <div style="width: 40px; height: 40px; border-radius: 8px; background: #9333ea; color: #ffffff; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                    <svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19.428 15.428a2 2 0 00-1.022-.547l-2.387-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z" /></svg>
                </div>
                <div>
                    <div style="display: flex; align-items: center; gap: 0.5rem; flex-wrap: wrap;">
                        <strong style="color: #6b21a8; font-size: 1rem;">Dokumen QC Pengujian II (Lantai Produksi / Sisa Setengah Bak Tuntas)</strong>
                        <span class="badge" style="background: #9333ea; color: #ffffff; font-weight: 800; font-size: 0.72rem;">TAHAP 2</span>
                    </div>
                    <div style="font-size: 0.825rem; color: #581c87; margin-top: 0.25rem; line-height: 1.5;">
                        Tiket ini merupakan pengujian lanjutan dari sisa muatan bak armada truk. Hasil pengujian fisik lapisan dalam dan tes rasa fryer menentukan kelayakan konsumsi dan produksi.
                    </div>
                    @if ($qc->parentQc)
                        <div style="margin-top: 0.55rem; display: flex; align-items: center; gap: 0.75rem; flex-wrap: wrap; font-size: 0.8rem; background: #ffffff; padding: 0.35rem 0.75rem; border-radius: 6px; border: 1px solid #e9d5ff;">
                            <span style="font-weight: 700; color: #7e22ce;">Dokumen Induk Uji 1:</span>
                            <span style="font-family: monospace; font-weight: 800; color: #0f172a;">#{{ $qc->parentQc->qc_no }}</span>
                            <span style="color: #cbd5e1;">&bull;</span>
                            <span>Plat: <strong>{{ $qc->parentQc->plat_nomor_truk ?: ($qc->plat_nomor_truk ?? '-') }}</strong></span>
                            <span style="color: #cbd5e1;">&bull;</span>
                            <span>Sopir: <strong>{{ $qc->parentQc->sopir_nama ?: ($qc->sopir_nama ?? '-') }}</strong></span>
                            <span style="color: #cbd5e1;">&bull;</span>
                            <span>Netto Uji 1: <strong style="color: #15803d;">{{ number_format($qc->parentQc->details->sum('qty_netto_lolos'), 0, ',', '.') }} kg</strong> (Grade {{ $qc->parentQc->details->first()?->grade_cd ?? 'A' }})</span>
                        </div>
                    @endif
                </div>
            </div>
            @if ($qc->parent_qc_id)
                <div style="display: flex; gap: 0.5rem; align-items: center; flex-shrink: 0;">
                    <a href="{{ route('qc.inbound.edit', [$qc->parent_qc_id, 'ref' => request('ref')]) }}" class="btn btn-sm" style="background: #ffffff; color: #7e22ce; border: 1.5px solid #d8b4fe; font-weight: 800; display: inline-flex; align-items: center; gap: 0.35rem; text-decoration: none; border-radius: 6px; padding: 0.45rem 0.9rem;" title="Buka dan edit formulir Pengujian I (Kedatangan)">
                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                        <span>Beralih Edit Uji 1</span>
                    </a>
                </div>
            @endif
        </div>
    </div>
@endif

{{-- BANNER KHUSUS PENGUJIAN 1 (KEDATANGAN GERBANG DENGAN LANJUTAN UJI 2) --}}
@php
    $p2ChildWeb = ($kat === 'SINGKONG' && ($qc->tahap_uji ?? 'PENGUJIAN_1') !== 'PENGUJIAN_2') ? $qc->pengujian2List->first() : null;
@endphp
@if ($p2ChildWeb)
    <div style="margin-bottom: 1.25rem; background: #f0f9ff; border: 1.5px solid #7dd3fc; border-radius: 10px; padding: 1rem 1.25rem;">
        <div style="display: flex; justify-content: space-between; align-items: flex-start; gap: 1rem; flex-wrap: wrap;">
            <div style="display: flex; gap: 0.85rem; align-items: flex-start;">
                <div style="width: 40px; height: 40px; border-radius: 8px; background: #0284c7; color: #ffffff; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                    <svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17a2 2 0 11-4 0 2 2 0 014 0zM19 17a2 2 0 11-4 0 2 2 0 014 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16V6a1 1 0 00-1-1H4a1 1 0 00-1 1v10a1 1 0 001 1h1m8-1a1 1 0 01-1 1H9m4-1V8a1 1 0 011-1h2.586a1 1 0 01.707.293l3.414 3.414a1 1 0 01.293.707V16a1 1 0 01-1 1h-1m-6-1a1 1 0 001 1h1M5 17a2 2 0 104 0m-4 0a2 2 0 114 0m6 0a2 2 0 104 0m-4 0a2 2 0 114 0"/></svg>
                </div>
                <div>
                    <div style="display: flex; align-items: center; gap: 0.5rem; flex-wrap: wrap;">
                        <strong style="color: #0369a1; font-size: 1rem;">Dokumen QC Pengujian I (Awal Kedatangan Truk di Gerbang)</strong>
                        <span class="badge" style="background: #0284c7; color: #ffffff; font-weight: 800; font-size: 0.72rem;">TAHAP 1</span>
                    </div>
                    <div style="font-size: 0.825rem; color: #0c4a6e; margin-top: 0.25rem; line-height: 1.5;">
                        Truk ini memiliki dokumen lanjutan <strong>Pengujian II (#{{ $p2ChildWeb->qc_no }})</strong> di lantai produksi dengan muatan <strong style="color: #15803d;">{{ number_format($p2ChildWeb->details->sum('qty_netto_lolos'), 0, ',', '.') }} kg</strong> (Grade {{ $p2ChildWeb->details->first()?->grade_cd ?? 'A' }}).
                    </div>
                </div>
            </div>
            <div style="display: flex; gap: 0.5rem; align-items: center; flex-shrink: 0;">
                <a href="{{ route('qc.inbound.edit', [$p2ChildWeb->qc_id, 'ref' => request('ref')]) }}" class="btn btn-sm" style="background: #7e22ce; color: #ffffff; border: 1.5px solid #6b21a8; font-weight: 800; display: inline-flex; align-items: center; gap: 0.4rem; text-decoration: none; border-radius: 6px; padding: 0.45rem 0.9rem;" title="Beralih untuk mengedit dokumen Pengujian II">
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                    <span>Beralih Edit Uji 2 &rarr;</span>
                </a>
            </div>
        </div>
    </div>
@endif

{{-- ALERT INFORMASI PENERIMAAN GUDANG (GRN) --}}
@if ($qc->terima)
    <div style="margin-bottom: 1.25rem; background: #fffbeb; border: 1.5px solid #fde68a; color: #92400e; border-radius: 8px; padding: 0.85rem 1.15rem; display: flex; gap: 0.75rem; align-items: flex-start; box-shadow: 0 1px 2px rgba(0,0,0,0.03);">
        <svg width="22" height="22" fill="none" stroke="currentColor" viewBox="0 0 24 24" style="flex-shrink: 0; margin-top: 1px;"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
        <div style="font-size: 0.85rem; line-height: 1.45;">
            <strong style="font-size: 0.9rem;">Informasi: Dokumen QC ini telah memiliki Penerimaan Barang di gudang (GRN #{{ $qc->terima->terima_no }}).</strong><br>
            Setiap revisi tonase timbangan fisik, kadar kotoran, atau kuantitas reject pada formulir ini akan <strong>otomatis menyelaraskan data Penerimaan Gudang &amp; Saldo Batch Stok terkait</strong> tanpa perlu proses void manual.
        </div>
    </div>
@endif

{{-- ALERT ERROR VALIDASI --}}
@if (isset($errors) && $errors->any())
    <div class="alert alert-danger" style="margin-bottom: 1.25rem;">
        <strong>Perhatian! Terdapat kesalahan pada input Anda:</strong>
        <ul style="margin: 0.5rem 0 0 1.25rem; padding: 0;">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

{{-- BANNER PERINGATAN OVER PO (INTERAKTIF & REAL-TIME) --}}
@if ($poObj)
    <div id="bannerOverPoAlert" style="{{ $isOverPo ? 'display: flex;' : 'display: none;' }} margin-bottom: 1.25rem; background: #fffbeb; border: 1.5px solid #fde68a; border-radius: 8px; padding: 0.85rem 1.15rem; align-items: center; justify-content: space-between; gap: 0.75rem; flex-wrap: wrap; box-shadow: 0 1px 3px rgba(0,0,0,0.03);">
        <div style="display: flex; align-items: center; gap: 0.65rem;">
            <span style="font-size: 1.35rem;">⚠️</span>
            <div>
                <div style="font-weight: 800; color: #92400e; font-size: 0.875rem;">
                    Peringatan: Muatan Fisik Melebihi Sisa Kuota Pesanan (Over-Delivery dari PO)
                </div>
                <div style="font-size: 0.785rem; color: #78350f; margin-top: 0.2rem;" id="bannerOverPoText">
                    Tonase muatan fisik yang diinput (<strong id="overPoMuatanVal">{{ number_format($muatanAcuan, 0, ',', '.') }} {{ $satuanCd }}</strong>) melebihi sisa kuota pesanan <strong>PO #{{ $poObj->po_no }}</strong> (<strong id="overPoKuotaVal">{{ number_format($poSisaKuota, 0, ',', '.') }} {{ $satuanCd }}</strong> dari total PO {{ number_format($poTotalPesan, 0, ',', '.') }} {{ $satuanCd }}). Selisih lebih: <strong style="color: #b45309;" id="overPoSelisihVal">+{{ number_format($selisihLebihPo, 0, ',', '.') }} {{ $satuanCd }} (+{{ $persenLebihPo }}%)</strong>.
                </div>
            </div>
        </div>
        <span style="font-size: 0.72rem; font-weight: 800; background: #fef3c7; color: #92400e; padding: 4px 10px; border-radius: 6px; border: 1px solid #fcd34d;">
            Status: Melebihi Sisa Kuota PO
        </span>
    </div>
@endif

{{-- FORMULIR UTAMA WEB DESKTOP --}}
<form action="{{ route('qc.inbound.update', $qc->qc_id) }}" method="POST" id="qcEditDesktopForm">
    @csrf
    @method('PUT')

    <input type="hidden" name="ref" value="{{ $ref ?: 'index' }}">
    <input type="hidden" name="kategori_barang" value="{{ $qc->kategori_barang }}">
    <input type="hidden" name="tahap_uji" value="{{ old('tahap_uji', $qc->tahap_uji ?? 'PENGUJIAN_1') }}">
    <input type="hidden" name="parent_qc_id" value="{{ old('parent_qc_id', $qc->parent_qc_id) }}">
    <input type="hidden" name="batch_no" value="{{ old('batch_no', $qc->batch_no) }}">
    <input type="hidden" name="items[{{ $qcdtlId }}][qcdtl_id]" value="{{ $qcdtlId }}">
    <input type="hidden" name="items[{{ $qcdtlId }}][podtl_id]" value="{{ $firstDetail?->podtl_id }}">

    <div class="order-station-grid">
        {{-- KOLOM UTAMA (KIRI) --}}
        <div>
            {{-- KARTU 1: INFORMASI PENGIRIMAN & REFERENSI --}}
            <div class="card">
                <div class="card-header">
                    <strong>
                        <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                        1. Data Pengiriman, Supplier &amp; Referensi PO
                    </strong>
                </div>
                <div style="padding: 1.25rem; display: flex; flex-direction: column; gap: 1rem;">
                    <div class="qc-grid-4">
                        <div class="form-group" style="margin-bottom: 0;">
                            <label class="form-label">Nomor Dokumen QC</label>
                            <input type="text" class="form-control" value="{{ $qc->qc_no }}" readonly style="background: #f1f5f9; font-weight: 700; color: #475569; font-family: monospace;">
                        </div>
                        <div class="form-group" style="margin-bottom: 0;">
                            <label class="form-label">Waktu Periksa Kedatangan <span style="color:#ef4444;">*</span></label>
                            <input type="datetime-local" name="tgl_periksa" value="{{ old('tgl_periksa', $qc->tgl_periksa ? $qc->tgl_periksa->format('Y-m-d\TH:i') : date('Y-m-d\TH:i')) }}" class="form-control" required>
                        </div>
                        <div class="form-group" style="margin-bottom: 0;">
                            <label class="form-label">Mitra Supplier <span style="color:#ef4444;">*</span></label>
                            <select name="supplier_id" class="form-control" required style="font-weight: 600;">
                                @foreach ($suppliers as $sup)
                                    <option value="{{ $sup->supplier_id }}" {{ old('supplier_id', $qc->supplier_id) == $sup->supplier_id ? 'selected' : '' }}>
                                        {{ $sup->supplier_nm }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group" style="margin-bottom: 0;">
                            <label class="form-label">Gudang Penerima <span style="color:#ef4444;">*</span></label>
                            <select name="gudang_id" class="form-control" required style="font-weight: 600;">
                                @foreach ($gudangs as $g)
                                    <option value="{{ $g->gudang_id }}" {{ old('gudang_id', $qc->gudang_id) == $g->gudang_id ? 'selected' : '' }}>
                                        {{ $g->gudang_nm }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    @include('gudang.qc.partials.common.retur-replace-field')

                    <div class="qc-grid-4">
                        <div class="form-group" style="margin-bottom: 0;">
                            <label class="form-label">Nomor Surat Jalan / DO</label>
                            <input type="text" name="nomor_do" value="{{ old('nomor_do', $qc->nomor_do) }}" class="form-control" placeholder="Contoh: SJ-2026/09/012">
                        </div>
                        <div class="form-group" style="margin-bottom: 0;">
                            <label class="form-label">Plat Nomor Truk</label>
                            <input type="text" name="plat_nomor_truk" value="{{ old('plat_nomor_truk', $qc->plat_nomor_truk) }}" class="form-control" placeholder="Contoh: AD 8129 OE" style="text-transform: uppercase;">
                        </div>
                        <div class="form-group" style="margin-bottom: 0;">
                            <label class="form-label">Nama Pengemudi / Sopir</label>
                            <input type="text" name="sopir_nama" value="{{ old('sopir_nama', $qc->sopir_nama) }}" class="form-control" placeholder="Nama sopir armada">
                        </div>
                        <div class="form-group" style="margin-bottom: 0;">
                            <label class="form-label">Referensi Dokumen PO</label>
                            @if ($qc->po)
                                <div style="display: flex; gap: 0.35rem; align-items: center;">
                                    <input type="text" class="form-control" value="{{ $qc->po->po_no }}" readonly style="background: #f1f5f9; color: #0284c7; font-weight: 700;">
                                    <span id="badgeOverPoField" class="badge" style="{{ $isOverPo ? 'display: inline-block;' : 'display: none;' }} background: #fffbeb; color: #b45309; border: 1px solid #fcd34d; font-weight: 800; font-size: 0.68rem; padding: 4px 6px; border-radius: 4px; white-space: nowrap;" title="Muatan melebihi sisa kuota pesanan PO">
                                        ⚠️ Over PO
                                    </span>
                                </div>
                                <div style="font-size: 0.72rem; color: #64748b; margin-top: 4px; line-height: 1.45; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 6px; padding: 5px 8px;">
                                    <div style="display: flex; justify-content: space-between;">
                                        <span>Total Pesanan PO:</span>
                                        <strong style="color: #0f172a;">{{ number_format($poTotalPesan, 0, ',', '.') }} {{ $satuanCd }}</strong>
                                    </div>
                                    @if ($poSudahMasukGudang > 0)
                                        <div style="display: flex; justify-content: space-between; color: #0284c7;">
                                            <span>Sudah Masuk Gudang:</span>
                                            <strong>{{ number_format($poSudahMasukGudang, 0, ',', '.') }} {{ $satuanCd }}</strong>
                                        </div>
                                    @endif
                                    <div style="display: flex; justify-content: space-between; color: {{ $poSisaKuota > 0 ? '#15803d' : '#b45309' }};">
                                        <span>Sisa Kuota Tersedia:</span>
                                        <strong id="displaySisaKuotaPo">{{ number_format($poSisaKuota, 0, ',', '.') }} {{ $satuanCd }}</strong>
                                    </div>
                                </div>
                            @else
                                <input type="text" class="form-control" value="Non-PO / Pembelian Langsung" readonly style="background: #f1f5f9; color: #64748b; font-style: italic;">
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            {{-- KARTU 2: PARAMETER MUTU & SAMPLING LAB (FORMULIR INPUTAN BERSIH) --}}
            <div class="card">
                <div class="card-header">
                    <strong>
                        <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19.428 15.428a2 2 0 00-1.022-.547l-2.387-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z"/></svg>
                        2. Parameter Mutu Sampling Laboratorium &amp; Standar Mutu
                    </strong>
                    <span style="font-size: 0.75rem; color: #64748b; font-weight: 700;">Standar Spesifikasi: {{ $kat }}</span>
                </div>
                <div style="padding: 1.25rem;">
                    @if ($kat === 'SINGKONG')
                        @include('gudang.qc.partials.singkong.edit-form-singkong')
                    @else
                        {{-- SELEKSI ITEM BARANG MASTER (NON-SINGKONG) --}}
                        <div class="form-group" style="margin-bottom: 1.25rem;">
                            <label class="form-label">Master Bahan Baku Terkait <span style="color:#ef4444;">*</span></label>
                            <select name="items[{{ $qcdtlId }}][barang_id]" class="form-control" required style="font-weight: 600;">
                                @foreach ($barangs as $b)
                                    <option value="{{ $b->barang_id }}" {{ old("items.{$qcdtlId}.barang_id", $barangId) == $b->barang_id ? 'selected' : '' }}>
                                        {{ $b->barang_nm }} ({{ $b->barang_cd }}) - {{ $b->satuanDasar?->satuan_cd ?? 'KG' }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        @if ($kat === 'MINYAK')
                            @include('gudang.qc.partials.minyak.doc-minyak', ['isEdit' => true])
                        @elseif ($kat === 'PLASTIK')
                            @include('gudang.qc.partials.plastik.doc-plastik', ['isEdit' => true])
                        @elseif ($kat === 'KARTON')
                            @include('gudang.qc.partials.karton.doc-karton', ['isEdit' => true])
                        @else
                            @include('gudang.qc.partials.bahan-penolong.doc-bahan-penolong', ['isEdit' => true])
                        @endif
                    @endif
                </div>
            </div>

            {{-- KARTU 3: TONASE TIMBANGAN FISIK & POTONGAN --}}
            <div class="card">
                <div class="card-header">
                    <strong>
                        <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 6l3 1m0 0l-3 9a5.002 5.002 0 006.001 0M6 7l3 9M6 7l6-2m6 2l3-1m-3 1l-3 9a5.002 5.002 0 006.001 0M18 7l3 9m-3-9l-6-2m0-2v2m0 16V5m0 16H9m3 0h3"/></svg>
                        3. Tonase Timbangan Fisik &amp; Potongan
                    </strong>
                </div>
                <div style="padding: 1.25rem; display: flex; flex-direction: column; gap: 1rem;">
                    @if ($kat === 'SINGKONG')
                        <div class="qc-grid-2" style="padding-bottom: 0.85rem; border-bottom: 1px dashed #e2e8f0;">
                            <div class="form-group" style="margin-bottom: 0;">
                                <label class="form-label" style="font-weight: 700;">Muatan di Surat Jalan (kg)</label>
                                <input type="number" step="0.01" min="0" name="jumlah_surat_jalan" id="inputJumlahSj" value="{{ old('jumlah_surat_jalan', $qc->jumlah_surat_jalan ?: ($qc->parentQc?->jumlah_surat_jalan ?? '')) }}" class="form-control" placeholder="0.00" style="font-weight: 600;">
                                <small style="color: #64748b; font-size: 0.72rem;">Total muatan seluruh truk pada surat jalan supplier.</small>
                            </div>
                            <div class="form-group" style="margin-bottom: 0;">
                                <label class="form-label" style="font-weight: 700;">{{ ($qc->tahap_uji ?? '') === 'PENGUJIAN_2' ? 'Muatan Bongkar Uji 2 (kg)' : 'Muatan Turun di Pabrik (kg)' }}</label>
                                <input type="number" step="0.01" min="0" name="jumlah_di_pabrik" value="{{ old('jumlah_di_pabrik', $qc->jumlah_di_pabrik) }}" class="form-control" placeholder="0.00" style="font-weight: 600;">
                                <small style="color: #64748b; font-size: 0.72rem;">{{ ($qc->tahap_uji ?? '') === 'PENGUJIAN_2' ? 'Sisa muatan setengah bak yang dibongkar pada Pengujian II.' : 'Muatan yang dibongkar pada tahap pengujian ini.' }}</small>
                            </div>
                        </div>

                        @if (($qc->tahap_uji ?? '') === 'PENGUJIAN_2' && $qc->parentQc)
                            @php
                                $p1Netto = (float) $qc->parentQc->details->sum('qty_netto_lolos');
                            @endphp
                            <div style="background: #faf5ff; border: 1.5px solid #d8b4fe; border-radius: 8px; padding: 0.85rem 1.15rem; margin-bottom: 0.25rem;">
                                <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.75rem;">
                                    <div>
                                        <strong style="color: #6b21a8; font-size: 0.85rem; display: block;">Akumulasi Netto Truk untuk Penerimaan Gudang (GRN):</strong>
                                        <div style="font-size: 0.8rem; color: #7e22ce; margin-top: 2px;">
                                            Netto Uji 1 ({{ $qc->parentQc->qc_no }}): <strong>{{ number_format($p1Netto, 0, ',', '.') }} kg</strong>
                                            <span style="margin: 0 4px; color: #a855f7;">+</span>
                                            Netto Uji 2: <strong id="inlineNettoUji2">{{ number_format($totalNetto, 0, ',', '.') }} kg</strong>
                                        </div>
                                    </div>
                                    <div style="text-align: right;">
                                        <span style="font-size: 0.72rem; color: #7e22ce; font-weight: 700; text-transform: uppercase;">Total Gabungan Diterima Gudang:</span>
                                        <div style="font-size: 1.3rem; font-weight: 900; color: #6b21a8; font-family: monospace;" id="inlineTotalNettoGabungan">
                                            {{ number_format($p1Netto + $totalNetto, 0, ',', '.') }} kg
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @endif
                    @endif

                    <div class="qc-grid-3">
                        <div class="form-group" style="margin-bottom: 0;">
                            <label class="form-label">Tonase Gross Timbangan (kg) <span style="color:#ef4444;">*</span></label>
                            <input type="number" step="0.01" min="0" name="items[{{ $qcdtlId }}][qty_timbang_gross]" id="inputGross" value="{{ old("items.{$qcdtlId}.qty_timbang_gross", $firstDetail?->qty_timbang_gross ?? $totalGross) }}" class="form-control" required style="font-weight: 700; font-size: 1rem;">
                        </div>

                        <div class="form-group" style="margin-bottom: 0;">
                            <label class="form-label">Refraksi Kotoran / Sortir (%)</label>
                            <input type="number" step="0.01" min="0" max="100" name="items[{{ $qcdtlId }}][refraksi_persen]" id="inputRefraksiPersen" value="{{ old("items.{$qcdtlId}.refraksi_persen", $firstDetail?->refraksi_persen ?? 0) }}" class="form-control" style="font-weight: 700; font-size: 1rem; color: #d97706;">
                        </div>

                        <div class="form-group" style="margin-bottom: 0;">
                            <label class="form-label">Kuantitas Reject Ditolak (kg)</label>
                            <input type="number" step="0.01" min="0" name="items[{{ $qcdtlId }}][qty_reject]" id="inputReject" value="{{ old("items.{$qcdtlId}.qty_reject", $firstDetail?->qty_reject ?? $totalReject) }}" class="form-control" style="font-weight: 700; font-size: 1rem; color: #dc2626;">
                        </div>
                    </div>

                    <div class="qc-grid-2">
                        <div class="form-group" style="margin-bottom: 0;">
                            <label class="form-label">Alasan Reject / Penolakan Bahan</label>
                            <input type="text" name="items[{{ $qcdtlId }}][catatan_reject]" value="{{ old("items.{$qcdtlId}.catatan_reject", $firstDetail?->catatan_reject) }}" class="form-control" placeholder="Contoh: Singkong busuk basah, minyak bau tengik, dll...">
                        </div>
                        <div class="form-group" style="margin-bottom: 0;">
                            <label class="form-label">Catatan Mutu Baris Item</label>
                            <input type="text" name="items[{{ $qcdtlId }}][catatan_mutu]" value="{{ old("items.{$qcdtlId}.catatan_mutu", $firstDetail?->catatan_mutu) }}" class="form-control" placeholder="Kondisi fisik saat sampling...">
                        </div>
                    </div>

                    <input type="hidden" name="items[{{ $qcdtlId }}][qty_netto_lolos]" id="inputNettoLolos" value="{{ $totalNetto }}">
                </div>
            </div>

            {{-- KARTU 4: PEMERIKSAAN HIGIENITAS & HALAL --}}
            <div class="card">
                <div class="card-header">
                    <strong>
                        <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                        4. Pemeriksaan Higienitas Pengiriman &amp; Status Halal
                    </strong>
                </div>
                <div style="padding: 1.25rem; display: flex; flex-direction: column; gap: 1rem;">
                    <div class="qc-check-grid">
                        <label class="qc-check-item">
                            <input type="checkbox" name="bebas_cemaran_st" value="1" {{ old('bebas_cemaran_st', $qc->bebas_cemaran_st) ? 'checked' : '' }}>
                            <span style="font-weight: 600;">Truk Bersih (Bebas Najis &amp; Bau)</span>
                        </label>
                        <label class="qc-check-item">
                            <input type="checkbox" name="angkut_barang_haram_st" value="1" {{ old('angkut_barang_haram_st', $qc->angkut_barang_haram_st) ? 'checked' : '' }}>
                            <span style="font-weight: 600; color: #dc2626;">Armada Bawa Barang Haram</span>
                        </label>
                        <label class="qc-check-item">
                            <input type="checkbox" name="terdaftar_lppom_st" value="1" {{ old('terdaftar_lppom_st', $qc->terdaftar_lppom_st ?? 1) ? 'checked' : '' }}>
                            <span style="font-weight: 600;">Terdaftar LPPOM MUI / BPJPH</span>
                        </label>
                        <label class="qc-check-item">
                            <input type="checkbox" name="ada_sertifikat_halal_st" value="1" {{ old('ada_sertifikat_halal_st', $qc->ada_sertifikat_halal_st ?? 1) ? 'checked' : '' }}>
                            <span style="font-weight: 600;">Sertifikat Halal Valid</span>
                        </label>
                    </div>

                    <div class="form-group" style="margin-bottom: 0;">
                        <label class="form-label">Komentar / Catatan Khusus Kondisi Pengiriman</label>
                        <input type="text" name="komentar_transportasi" value="{{ old('komentar_transportasi', $qc->komentar_transportasi) }}" class="form-control" placeholder="Kondisi terpal penutup, kebersihan bak truk, atau catatan higienitas...">
                    </div>
                </div>
            </div>

            {{-- KARTU 5: KESIMPULAN KEPUTUSAN & PETUGAS --}}
            <div class="card">
                <div class="card-header">
                    <strong>
                        <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                        5. Kesimpulan Keputusan QC &amp; Verifikator
                    </strong>
                </div>
                <div style="padding: 1.25rem; display: flex; flex-direction: column; gap: 1rem;">
                    <div class="qc-grid-3">
                        <div class="form-group" style="margin-bottom: 0;">
                            <label class="form-label">Keputusan Kelayakan QC <span style="color:#ef4444;">*</span></label>
                            <select name="status_qc" id="selectStatusQc" class="form-control" style="font-weight: 700;" required>
                                <option value="SIAP_GUDANG" {{ old('status_qc', $qc->status_qc) === 'SIAP_GUDANG' ? 'selected' : '' }}>
                                    SIAP GUDANG (Lolos Uji &amp; Siap GRN)
                                </option>
                                <option value="DITERIMA_GUDANG" {{ old('status_qc', $qc->status_qc) === 'DITERIMA_GUDANG' ? 'selected' : '' }}>
                                    DITERIMA GUDANG (Telah Terbit GRN)
                                </option>
                                <option value="DITOLAK_TOTAL" {{ old('status_qc', $qc->status_qc) === 'DITOLAK_TOTAL' ? 'selected' : '' }}>
                                    DITOLAK TOTAL (Reject / Tidak Layak)
                                </option>
                            </select>
                        </div>
                        <div class="form-group" style="margin-bottom: 0;">
                            <label class="form-label">Petugas Sampling QC</label>
                            <input type="text" name="petugas_qc_nama" value="{{ old('petugas_qc_nama', $qc->petugas_qc_nama) }}" class="form-control" style="font-weight: 600;">
                        </div>
                        <div class="form-group" style="margin-bottom: 0;">
                            <label class="form-label">Supervisor QC / Ka. Lab</label>
                            <input type="text" name="qc_supervisor_nama" value="{{ old('qc_supervisor_nama', $qc->qc_supervisor_nama) }}" class="form-control" style="font-weight: 600;">
                        </div>
                    </div>

                    <div class="form-group" style="margin-bottom: 0;">
                        <label class="form-label">Catatan Umum / Instruksi Khusus Gudang</label>
                        <textarea name="catatan_umum" rows="2" class="form-control" placeholder="Tuliskan catatan tambahan mengenai kondisi barang, penanganan khusus saat bongkar muat, dll...">{{ old('catatan_umum', $qc->catatan_umum) }}</textarea>
                    </div>
                </div>
            </div>
        </div>

        {{-- KOLOM KANAN: RINGKASAN TONASE & TOMBOL SUBMIT (PERSIS PO EDIT) --}}
        <div class="sticky-action-sidebar" style="position: sticky; top: 1.5rem;">
            <div class="card" style="border: 1px solid #e2e8f0; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05); overflow: hidden;">
                <div class="card-header" style="background: #0f172a; color: #ffffff; padding: 0.85rem 1.25rem;">
                    <strong style="font-size: 0.95rem; display: flex; align-items: center; gap: 0.45rem; color: #ffffff;">
                        <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                        Ringkasan Tonase &amp; Status QC
                    </strong>
                </div>

                <div style="padding: 1.25rem; font-size: 0.85rem;">
                    <div style="display: flex; justify-content: space-between; margin-bottom: 0.65rem;">
                        <span style="color: #64748b;">Timbangan Gross:</span>
                        <strong style="color: #0f172a;" id="sidebarGross">{{ number_format($totalGross, 0, ',', '.') }} kg</strong>
                    </div>
                    <div style="display: flex; justify-content: space-between; margin-bottom: 0.65rem;">
                        <span style="color: #64748b;">Potongan Refraksi:</span>
                        <strong style="color: #d97706;" id="sidebarRefraksi">{{ number_format($firstDetail?->qty_refraksi ?? 0, 0, ',', '.') }} kg</strong>
                    </div>
                    <div style="display: flex; justify-content: space-between; margin-bottom: 0.65rem;">
                        <span style="color: #64748b;">Barang Reject:</span>
                        <strong style="color: #dc2626;" id="sidebarReject">{{ number_format($totalReject, 0, ',', '.') }} kg</strong>
                    </div>

                    {{-- HIGHLIGHT NETTO BOX (PERSIS TOTAL KESEPAKATAN PO) --}}
                    <div style="background: #f0fdf4; border: 1.5px solid #059669; border-radius: 8px; padding: 0.85rem; margin-top: 0.5rem; text-align: center;">
                        <span style="font-size: 0.75rem; color: #047857; text-transform: uppercase; font-weight: 700; letter-spacing: 0.05em; display: block;">
                            Total Netto Lolos Gudang
                        </span>
                        <div style="font-size: 1.35rem; font-weight: 800; color: #059669; margin-top: 0.15rem; font-family: monospace;" id="sidebarNetto">
                            {{ number_format($totalNetto, 0, ',', '.') }} kg
                        </div>
                    </div>

                    @if ($kat === 'SINGKONG')
                        <div style="display: flex; justify-content: space-between; margin-top: 0.75rem; padding-top: 0.65rem; border-top: 1px dashed #e2e8f0;">
                            <span style="color: #64748b;">Rendemen Est:</span>
                            <strong style="color: #0284c7;">{{ number_format($firstDetail?->rendemen_persen ?? 0, 1) }}%</strong>
                        </div>
                        <div style="display: flex; justify-content: space-between; margin-top: 0.45rem;">
                            <span style="color: #64748b;">Status Uji Fryer:</span>
                            <span class="badge" style="background:#fef3c7; color:#b45309; font-weight: 700; font-size: 0.75rem;">
                                {{ $qc->status_uji_goreng ?: 'DRAFT' }}
                            </span>
                        </div>

                        @if (($qc->tahap_uji ?? '') === 'PENGUJIAN_2' && $qc->parentQc)
                            @php
                                $p1Netto = (float) $qc->parentQc->details->sum('qty_netto_lolos');
                            @endphp
                            <div style="background: #faf5ff; border: 1.5px solid #d8b4fe; border-radius: 8px; padding: 0.75rem 0.85rem; margin-top: 0.65rem;">
                                <div style="font-size: 0.72rem; color: #7e22ce; font-weight: 800; text-transform: uppercase; letter-spacing: 0.03em;">
                                    Akumulasi Uji 1 + Uji 2
                                </div>
                                <div style="display: flex; justify-content: space-between; margin-top: 0.35rem; font-size: 0.8rem; color: #6b21a8;">
                                    <span>Netto Uji 1:</span>
                                    <strong>{{ number_format($p1Netto, 0, ',', '.') }} kg</strong>
                                </div>
                                <div style="display: flex; justify-content: space-between; margin-top: 0.2rem; font-size: 0.8rem; color: #6b21a8;">
                                    <span>Netto Uji 2:</span>
                                    <strong id="sidebarNettoUji2">{{ number_format($totalNetto, 0, ',', '.') }} kg</strong>
                                </div>
                                <div style="display: flex; justify-content: space-between; margin-top: 0.45rem; padding-top: 0.35rem; border-top: 1px dashed #d8b4fe; font-size: 0.95rem; font-weight: 900; color: #6b21a8;">
                                    <span>Total Masuk GRN:</span>
                                    <span id="sidebarTotalAkumulasi">{{ number_format($p1Netto + $totalNetto, 0, ',', '.') }} kg</span>
                                </div>
                            </div>
                        @endif
                    @endif

                    <div style="display: flex; justify-content: space-between; align-items: center; margin-top: 0.65rem; padding-top: 0.65rem; border-top: 1px dashed #e2e8f0;">
                        <span style="color: #64748b;">Status QC:</span>
                        <span class="badge" id="sidebarStatusBadge" style="background:#e0f2fe; color:#0369a1; font-weight: 700;">
                            {{ $qc->status_qc }}
                        </span>
                    </div>

                    {{-- TOMBOL AKSI SUBMIT (DUA PILIHAN: SIMPAN TETAP DI SINI ATAU SELESAI) --}}
                    <div style="margin-top: 1.25rem; display: flex; flex-direction: column; gap: 0.55rem;">
                        <button type="submit" name="action" value="stay" class="btn btn-primary" style="width: 100%; padding: 0.7rem 1rem; font-size: 0.9rem; font-weight: 800; display: inline-flex; align-items: center; justify-content: center; gap: 0.45rem; background: #0284c7; border: none; box-shadow: 0 2px 4px rgba(2, 132, 199, 0.25);">
                            <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                            <span>💾 Simpan Perubahan</span>
                        </button>
                        <span style="font-size: 0.72rem; color: #64748b; text-align: center; margin-top: -0.2rem; margin-bottom: 0.25rem;">
                            Menyimpan data dan tetap di halaman ini untuk melihat hasil.
                        </span>

                        <button type="submit" name="action" value="save_and_close" class="btn" style="width: 100%; padding: 0.6rem 1rem; font-size: 0.85rem; font-weight: 700; display: inline-flex; align-items: center; justify-content: center; gap: 0.45rem; background: #f8fafc; color: #334155; border: 1.5px solid #cbd5e1;">
                            <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            <span>Simpan &amp; Kembali ke Riwayat</span>
                        </button>

                        <button type="submit" name="and_print" value="1" class="btn" style="width: 100%; background: #0f172a; color: #ffffff; padding: 0.6rem 1rem; font-size: 0.85rem; font-weight: 700; display: inline-flex; align-items: center; justify-content: center; gap: 0.45rem; border: none;">
                            <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                            <span>Simpan &amp; Cetak Lembar HACCP A4</span>
                        </button>

                        <a href="{{ $backUrl }}" class="btn btn-secondary" style="width: 100%; text-align: center; padding: 0.55rem; font-size: 0.85rem; margin-top: 0.25rem;">
                            ✕ Batal / {{ $backLabel }}
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</form>

{{-- MODAL POPUP PREVIEW DOKUMEN HACCP --}}
@include('gudang.qc.partials.common.modal-preview-haccp')

{{-- MODAL KONFIRMASI OVER PO SEBELUM SIMPAN --}}
<div id="modalConfirmOverPo" style="display: none; position: fixed; inset: 0; background: rgba(15, 23, 42, 0.65); z-index: 99999; align-items: center; justify-content: center; backdrop-filter: blur(2px);">
    <div style="background: #ffffff; border-radius: 12px; width: 90%; max-width: 490px; box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.25), 0 10px 10px -5px rgba(0, 0, 0, 0.1); overflow: hidden; border: 1.5px solid #fde68a;">
        <div style="background: #fffbeb; padding: 1.25rem 1.5rem; border-bottom: 1.5px solid #fde68a; display: flex; align-items: center; gap: 0.75rem;">
            <div style="width: 42px; height: 42px; border-radius: 50%; background: #fef3c7; border: 1.5px solid #fcd34d; display: flex; align-items: center; justify-content: center; font-size: 1.35rem; flex-shrink: 0;">
                ⚠️
            </div>
            <div>
                <h3 style="margin: 0; font-size: 1.05rem; font-weight: 800; color: #92400e;">Peringatan Kelebihan Muatan PO</h3>
                <span style="font-size: 0.75rem; color: #b45309; font-weight: 600;">Over-Delivery Confirmation Alert</span>
            </div>
        </div>
        <div style="padding: 1.25rem 1.5rem; color: #334155; font-size: 0.875rem; line-height: 1.5;">
            <p style="margin-top: 0; margin-bottom: 0.75rem;">
                Tonase muatan fisik yang Anda ubah menjadi <strong id="modalOverPoMuatan" style="color: #0f172a;">-</strong>, yang <strong>melebihi kuota pesanan</strong> pada referensi <strong id="modalOverPoPoNo" style="color: #0284c7;">-</strong> (<span id="modalOverPoKuota">-</span>).
            </p>
            <div style="background: #f8fafc; border: 1.5px dashed #cbd5e1; border-radius: 8px; padding: 0.75rem 1rem; margin-bottom: 1rem;">
                <div style="display: flex; justify-content: space-between; font-size: 0.8rem; color: #64748b;">
                    <span>Selisih Kelebihan Muatan:</span>
                    <strong style="color: #dc2626; font-size: 0.95rem;" id="modalOverPoSelisih">+0 kg</strong>
                </div>
                <div style="display: flex; justify-content: space-between; font-size: 0.8rem; color: #64748b; margin-top: 0.25rem;">
                    <span>Persentase Over-Delivery:</span>
                    <strong style="color: #dc2626; font-size: 0.95rem;" id="modalOverPoPersen">+0%</strong>
                </div>
            </div>
            <p style="margin-bottom: 0; font-size: 0.8rem; color: #64748b;">
                Apakah Anda yakin ingin tetap menyimpan perubahan data ini sebagai <strong>status Over PO</strong>?
            </p>
        </div>
        <div style="padding: 1rem 1.5rem; background: #f8fafc; border-top: 1px solid #e2e8f0; display: flex; justify-content: flex-end; gap: 0.75rem;">
            <button type="button" onclick="closeOverPoModal()" class="btn btn-secondary" style="padding: 0.5rem 1rem; font-size: 0.85rem; font-weight: 600;">
                Batal &amp; Koreksi Angka
            </button>
            <button type="button" id="btnConfirmOverPoSubmit" class="btn btn-primary" style="background: #d97706; border: none; padding: 0.5rem 1.15rem; font-size: 0.85rem; font-weight: 700; display: inline-flex; align-items: center; gap: 0.35rem; box-shadow: 0 1px 3px rgba(217, 119, 6, 0.3);">
                <span>Ya, Tetap Simpan (Over PO)</span>
                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
            </button>
        </div>
    </div>
</div>
@endsection

@push('scripts')
    <script>
        window.p1Netto = {{ (float) ($qc->parentQc?->details?->sum('qty_netto_lolos') ?? 0) }};
        window.poData = {
            hasPo: {{ $poObj ? 'true' : 'false' }},
            poNo: "{{ $poObj?->po_no ?? '' }}",
            poTotalPesan: {{ $poTotalPesan }},
            poSudahMasukGudang: {{ $poSudahMasukGudang }},
            poSisaKuota: {{ $poSisaKuota }},
            satuan: "{{ $satuanCd }}"
        };
    </script>
    <script src="{{ asset('js/gudang/qc/web/qc-edit-desktop.js') }}"></script>
@endpush
