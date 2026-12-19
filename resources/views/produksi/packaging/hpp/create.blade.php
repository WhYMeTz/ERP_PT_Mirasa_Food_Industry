@extends('layouts.app')

@section('title', 'Kalkulasi & Lembar HPP Pengemasan (Tahap 2) - PT Mirasa Food Industry')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/produksi/hpp/hpp-create.css') }}?v={{ filemtime(public_path('css/produksi/hpp/hpp-create.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/produksi/packaging/packaging-hpp-create.css') }}?v={{ filemtime(public_path('css/produksi/packaging/packaging-hpp-create.css')) }}">
@endpush

@section('content')
<div class="hpp-container">
    {{-- Header & Breadcrumb Navigasi --}}
    <div style="margin-bottom: 1.25rem;">
        <a href="{{ route('produksi.packaging.rekap') }}" 
           style="color: #64748b; text-decoration: none; font-size: 0.85rem; display: inline-flex; align-items: center; gap: 0.35rem; margin-bottom: 0.35rem; font-weight: 600; transition: color 0.15s ease;"
           onmouseover="this.style.color='#0f172a'"
           onmouseout="this.style.color='#64748b'"
           title="Kembali ke Buku Rekapitulasi HPP Kemas">
            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
            Kembali ke Buku Rekapitulasi HPP
        </a>
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.75rem;">
            <div>
                <div style="display: flex; align-items: center; gap: 0.65rem; flex-wrap: wrap;">
                    <h1 style="font-size: 1.5rem; font-weight: 700; color: #0f172a; margin: 0;">
                        Kalkulasi &amp; Penetapan Lembar HPP Pengemasan (FG)
                    </h1>
                    <span id="erpDraftBadge" class="erp-draft-badge" style="display: none;" title="Perubahan formulir tersimpan sementara di browser">
                        <span class="erp-draft-dot" aria-hidden="true"></span>
                        <span>Draft Tersimpan</span>
                    </span>
                </div>
                <p style="color: #64748b; font-size: 0.875rem; margin-top: 0.25rem; margin-bottom: 0;">
                    Penetapan nilai HPP bahan keripik curah WIP, biaya kemasan pabrik, dan pembebanan upah tenaga kerja kemas (BTKL).
                </p>
            </div>
        </div>
    </div>

    @include('penjualan.partials.auto-draft-banner', [
        'message' => 'Draft kalkulasi HPP pengemasan sebelumnya dipulihkan secara otomatis.'
    ])

    @if(session('error'))
        <div class="alert-danger-hpp" style="margin-bottom: 1.25rem;">
            <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            <span>{{ session('error') }}</span>
        </div>
    @endif

    <form id="formHppPackaging" action="{{ route('produksi.packaging.hpp.store') }}" method="POST">
        @csrf

        {{-- CARD 1: DOKUMEN CATATAN PENGEMASAN & KONSUMSI BAHAN (WIP & KEMASAN) --}}
        <div class="hpp-card">
            <div class="hpp-card-header">
                <div class="hpp-step-badge">1</div>
                <div>
                    <h2 class="hpp-card-title">Dokumen Catatan Pengemasan &amp; Konsumsi Bahan Fisik</h2>
                    <p class="hpp-card-desc">Pilih nomor dokumen pengemasan fisik di lantai gudang untuk memuat rincian keripik curah WIP dan konsumsi bahan kemasan.</p>
                </div>
            </div>
            <div class="hpp-card-body">
                <div class="form-group-hpp">
                    <label for="pack_id" class="hpp-label">Nomor Dokumen Pengemasan Fisik Tersedia <span class="required">*</span></label>
                    <select name="pack_id" id="pack_id" class="hpp-select" required onchange="onPackagingSelectChange(this.value)">
                        <option value="">-- Pilih Dokumen Pengemasan Fisik --</option>
                        @php
                            $groupedPackaging = $packagingList->groupBy(fn($p) => \Carbon\Carbon::parse($p->pack_tgl)->format('Y-m-d'));
                        @endphp
                        @forelse($groupedPackaging as $tgl => $groupDocs)
                            @php
                                $labelTanggal = \Carbon\Carbon::parse($tgl)->locale('id')->isoFormat('dddd, D MMMM Y');
                                $countDocs = $groupDocs->count();
                            @endphp
                            <optgroup label="Tanggal: {{ $labelTanggal }} ({{ $countDocs }} Dokumen)">
                                @foreach($groupDocs as $p)
                                    <option value="{{ $p->pack_id }}" 
                                            {{ (string) $p->pack_id === (string) old('pack_id', $selectedPackId) ? 'selected' : '' }}>
                                        [{{ $p->pack_no }}] {{ $p->barangJadi?->barang_nm ?? 'Produk Jadi' }} &bull; Shift {{ $p->shift ?? 'A' }} ({{ number_format((float)$p->hasil_karton_qty, 0, ',', '.') }} Karton / {{ number_format((float)$p->hasil_pcs_qty, 0, ',', '.') }} Pcs)
                                    </option>
                                @endforeach
                            </optgroup>
                        @empty
                            <option value="" disabled>(Semua dokumen pengemasan telah dikalkulasi &amp; berstatus Final)</option>
                        @endforelse
                    </select>

                    @if($packagingList->isEmpty())
                        <div class="spk-empty-alert" style="margin-top: 0.75rem;">
                            <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            <span>Seluruh dokumen pengemasan pada sistem saat ini telah difinalkan HPP-nya. Untuk menghitung HPP baru, pastikan tim lapangan telah mengisi <a href="{{ route('produksi.packaging.create') }}" style="color: #0284c7; font-weight: 700;">Catatan Pengemasan Fisik</a> terlebih dahulu.</span>
                        </div>
                    @endif
                </div>

                {{-- NOTIFIKASI LOADING SAAT TARIK DATA PENGEMASAN --}}
                <div id="packLoadingNotice" class="spk-loading-box" style="display: none;">
                    <div class="spk-loading-spinner">
                        <svg class="spin-svg" width="22" height="22" viewBox="0 0 24 24" fill="none">
                            <circle cx="12" cy="12" r="10" stroke="#cbd5e1" stroke-width="3"></circle>
                            <path fill="#0f172a" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>
                    </div>
                    <div class="spk-loading-content">
                        <strong>Menarik Data Dokumen Pengemasan Fisik...</strong>
                        <p>Menghubungkan catatan keripik curah WIP, konsumsi bahan kemasan, dan presensi tenaga kerja...</p>
                    </div>
                </div>

                {{-- PLACEHOLDER SEBELUM DOKUMEN DIPILIH --}}
                <div id="packPlaceholderNotice" class="spk-placeholder-box">
                    <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <span>Silakan pilih nomor dokumen pengemasan fisik pada pilihan di atas untuk memuat rincian keripik curah dan bahan kemasan.</span>
                </div>

                {{-- RINGKASAN PARAMETER DOKUMEN PENGEMASAN TERPILIH (STANDAR ERP MIRASA) --}}
                <div id="packParamBox" class="spk-param-box" style="display: none;">
                    <div class="spk-param-grid">
                        <div class="spk-param-item">
                            <span class="spk-param-label">No. Dokumen Kemas</span>
                            <span class="spk-param-value font-mono" id="pvPackNo" style="color: #0f172a;">-</span>
                        </div>
                        <div class="spk-param-item">
                            <span class="spk-param-label">Tanggal Pelaksanaan</span>
                            <span class="spk-param-value" id="pvPackTgl">-</span>
                        </div>
                        <div class="spk-param-item">
                            <span class="spk-param-label">Target Produk Jadi (FG)</span>
                            <span class="spk-param-value" id="pvBarangJadi" style="font-weight: 800; color: #0f172a;">-</span>
                        </div>
                        <div class="spk-param-item">
                            <span class="spk-param-label">Gudang Penyimpanan FG</span>
                            <span class="spk-param-value" id="pvGudang">-</span>
                        </div>
                        <div class="spk-param-item">
                            <span class="spk-param-label">No. Batch FG</span>
                            <span class="spk-param-value font-mono" id="pvBatchNo" style="color: #0f172a;">-</span>
                        </div>
                        <div class="spk-param-item">
                            <span class="spk-param-label">Hasil Kemas Utama</span>
                            <span class="spk-param-value" id="pvHasilKarton" style="color: #0f172a; font-weight: 800;">0 Karton</span>
                        </div>
                    </div>
                </div>

                <div class="card-inner-divider" style="margin: 1.5rem 0 1.25rem 0; border-top: 1.5px dashed #e2e8f0;"></div>

                {{-- SUB-SECTION A: BAHAN KERIPIK CURAH WIP --}}
                <div style="margin-bottom: 1.5rem;">
                    {{-- Banner Dokumen SPK Produksi --}}
                    <div id="spkMasakBanner" class="pck-wip-callout" style="display: none;">
                        <div class="pck-wip-callout-title">
                            <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/></svg>
                            <span>Dokumen SPK Produksi Terkait: <strong id="lblSpkNo" style="font-family: monospace;">-</strong></span>
                        </div>
                        <div class="pck-wip-callout-meta">
                            <span>Tanggal Produksi: <strong id="lblSpkTgl">-</strong></span>
                            <span>&bull;</span>
                            <span>HPP Curah WIP: <strong id="lblHppWipStatus">-</strong></span>
                        </div>
                    </div>

                    <div id="wipHppPendingAlert" style="display: none; margin-bottom: 1rem; padding: 0.75rem 1rem; background: #fef2f2; border: 1px solid #fecaca; border-radius: 8px; color: #991b1b; font-size: 0.8125rem; display: none; align-items: center; justify-content: space-between; gap: 0.75rem; flex-wrap: wrap;">
                        <div>
                            <strong style="display: block; font-weight: 700;">HPP Olahan Dapur (WIP) Belum Difinalisasi</strong>
                            <span id="wipHppPendingText">Harap hitung HPP Produksi untuk SPK asal terlebih dahulu agar biaya bahan curah WIP terisi dengan harga riil (bukan Rp 0).</span>
                        </div>
                        <a id="btnLinkHitungHppProduksi" href="{{ route('produksi.hpp.create') }}" style="background: #991b1b; color: #ffffff; padding: 0.38rem 0.85rem; border-radius: 6px; font-weight: 700; font-size: 0.78rem; text-decoration: none; white-space: nowrap;">
                            Hitung HPP Produksi &rarr;
                        </a>
                    </div>

                    <div class="table-bppb-toolbar">
                        <div class="table-bppb-title">
                            <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/></svg>
                            <span>1. Bahan Keripik Curah (WIP Hasil Produksi)</span>
                        </div>
                    </div>

                    <div class="table-pemakaian-wrap">
                        <table class="table-pemakaian">
                            <thead>
                                <tr>
                                    <th style="width: 4%; text-align: center;">No</th>
                                    <th style="width: 32%; text-align: left;">Varian Keripik Curah (WIP)</th>
                                    <th style="width: 14%; text-align: right;">Qty Diambil</th>
                                    <th style="width: 18%; text-align: right;">HPP Curah (Rp/kg)</th>
                                    <th style="width: 18%; text-align: right;">Subtotal Nilai (Rp)</th>
                                    <th style="width: 14%; text-align: center;">Status Biaya</th>
                                </tr>
                            </thead>
                            <tbody id="wipTableBody">
                                <tr>
                                    <td colspan="6" style="padding: 2.5rem 1.5rem; text-align: center; background: #ffffff;">
                                        <div style="display: flex; flex-direction: column; align-items: center; justify-content: center; max-width: 420px; margin: 0 auto; gap: 0.5rem;">
                                            <div style="width: 44px; height: 44px; border-radius: 50%; background: #f1f5f9; display: flex; align-items: center; justify-content: center; color: #64748b; border: 1px solid #e2e8f0;">
                                                <svg width="22" height="22" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/></svg>
                                            </div>
                                            <strong style="font-size: 0.875rem; color: #1e293b;">Menunggu Pemilihan Dokumen Pengemasan</strong>
                                            <p style="font-size: 0.8rem; color: #64748b; margin: 0; line-height: 1.4;">
                                                Pilih nomor dokumen fisik pada bagian atas untuk memuat rincian keripik curah dan kalkulasi HPP produksi secara otomatis.
                                            </p>
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                            <tfoot id="wipTableFoot" style="display: none;">
                                <tr class="pemakaian-tfoot-row">
                                    <td colspan="4" style="text-align: right; font-weight: 700;">TOTAL BIAYA KERIPIK CURAH (WIP):</td>
                                    <td style="text-align: right; font-weight: 800; color: #0f172a;" id="lblSubtotalWip">Rp 0</td>
                                    <td></td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                    <input type="hidden" name="total_biaya_wip" id="total_biaya_wip" value="0">
                </div>

                <div class="card-inner-divider" style="margin: 1.5rem 0 1.25rem 0; border-top: 1.5px dashed #e2e8f0;"></div>

                {{-- SUB-SECTION B: BAHAN KEMASAN --}}
                <div>
                    <div class="table-bppb-toolbar">
                        <div class="table-bppb-title">
                            <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                            <span>2. Rincian Pemakaian Bahan Kemasan (Dus, Plastik, Lakban, Label)</span>
                        </div>
                    </div>

                    <div class="table-pemakaian-wrap">
                        <table class="table-pemakaian">
                            <thead>
                                <tr>
                                    <th style="width: 4%; text-align: center;">No</th>
                                    <th style="width: 32%; text-align: left;">Nama Bahan Kemasan &amp; Spesifikasi</th>
                                    <th style="width: 14%; text-align: right;">Qty Terpakai</th>
                                    <th style="width: 18%; text-align: right;">Harga Satuan (Rp)</th>
                                    <th style="width: 18%; text-align: right;">Subtotal Nilai (Rp)</th>
                                    <th style="width: 14%; text-align: center;">Kategori</th>
                                </tr>
                            </thead>
                            <tbody id="kemasanTableBody">
                                <tr>
                                    <td colspan="6" style="padding: 2.5rem 1.5rem; text-align: center; background: #ffffff;">
                                        <div style="display: flex; flex-direction: column; align-items: center; justify-content: center; max-width: 420px; margin: 0 auto; gap: 0.5rem;">
                                            <div style="width: 44px; height: 44px; border-radius: 50%; background: #f1f5f9; display: flex; align-items: center; justify-content: center; color: #64748b; border: 1px solid #e2e8f0;">
                                                <svg width="22" height="22" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                                            </div>
                                            <strong style="font-size: 0.875rem; color: #1e293b;">Menunggu Pemilihan Dokumen Pengemasan</strong>
                                            <p style="font-size: 0.8rem; color: #64748b; margin: 0; line-height: 1.4;">
                                                Pilih dokumen pada bagian atas untuk memuat rincian dus karton, plastik roll, lakban, dan label.
                                            </p>
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                            <tfoot id="kemasanTableFoot" style="display: none;">
                                <tr class="pemakaian-tfoot-row">
                                    <td colspan="4" style="text-align: right; font-weight: 700;">TOTAL BIAYA BAHAN KEMASAN:</td>
                                    <td style="text-align: right; font-weight: 800; color: #0f172a;" id="lblSubtotalKemasan">Rp 0</td>
                                    <td></td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                    <input type="hidden" name="total_biaya_kemasan" id="total_biaya_kemasan" value="0">
                </div>
            </div>
        </div>

        {{-- CARD 2: TIM SHIFT KEMAS & BIAYA TENAGA KERJA LANGSUNG (BTKL) --}}
        <div class="hpp-card">
            <div class="hpp-card-header">
                <div class="hpp-step-badge">2</div>
                <div>
                    <h2 class="hpp-card-title">Tim Pelaksanaan &amp; Biaya Tenaga Kerja Langsung (BTKL Kemas)</h2>
                    <p class="hpp-card-desc">Informasi tim regu shift kemas di lantai gudang dan penetapan upah tenaga kerja yang otomatis sinkron dengan Modul Absensi.</p>
                </div>
            </div>
            <div class="hpp-card-body">
                <div class="cng-labor-split-grid">
                    {{-- KOLOM KIRI: INFO TIM SHIFT & MESIN KEMAS --}}
                    <div class="cng-subcard">
                        <div class="subcard-title-bar">
                            <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/></svg>
                            <span>Informasi Operasional Lantai Kemas</span>
                        </div>

                        <div class="spk-param-item" style="margin-top: 0.25rem;">
                            <span class="spk-param-label">Shift Kerja Kemas</span>
                            <span class="spk-param-value" id="dispShiftKemas" style="font-weight: 700; color: #0f172a;">Shift A</span>
                        </div>

                        <div class="spk-param-item">
                            <span class="spk-param-label">Leader / Operator Kemas</span>
                            <span class="spk-param-value" id="dispOperatorKemas" style="font-weight: 700; color: #0f172a;">-</span>
                        </div>

                        <div style="background: #f8fafc; border: 1.5px solid #e2e8f0; border-radius: 8px; padding: 0.85rem 1rem; margin-top: 0.5rem;">
                            <div style="font-size: 0.8rem; font-weight: 700; color: #166534; display: flex; align-items: center; gap: 0.35rem; margin-bottom: 0.25rem;">
                                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                <span>Sinkronisasi Presensi Otomatis</span>
                            </div>
                            <p style="font-size: 0.775rem; color: #64748b; line-height: 1.45; margin: 0;">
                                Upah dihitung dari kehadiran karyawan departemen <strong>Langsung Packing</strong> pada tanggal dokumen kemas fisik.
                            </p>
                        </div>
                    </div>

                    {{-- KOLOM KANAN: BIAYA TENAGA KERJA LANGSUNG (BTKL) --}}
                    <div class="labor-subcard">
                        <div class="subcard-title-bar">
                            <div style="display: flex; align-items: center; gap: 0.45rem;">
                                <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
                                <span>Biaya Tenaga Kerja Langsung (BTKL)</span>
                            </div>
                            <div style="display: flex; gap: 0.35rem; align-items: center;">
                                <button type="button" class="btn-sync-tk" onclick="syncLaborFromKaryawan()" title="Tarik kehadiran dan upah riil dari Modul Absensi">
                                    <svg width="11" height="11" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                                    <span>Sync Presensi</span>
                                </button>
                                <a href="{{ route('manajemen.absensi.index') }}" target="_blank" rel="noopener noreferrer" class="btn-link-bi" title="Buka Modul Absensi Manajemen Karyawan">
                                    <svg width="11" height="11" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
                                    <span>Data Absensi</span>
                                </a>
                            </div>
                        </div>

                        <div class="btkl-breakdown-container">
                            <div class="btkl-group-card">
                                <div class="btkl-group-header">
                                    <div class="btkl-badge-prod">
                                        <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/></svg>
                                        <span>Karyawan Langsung Packing</span>
                                    </div>
                                </div>
                                <div class="btkl-group-inputs">
                                    <div class="btkl-input-item">
                                        <label for="tk_langsung_org" class="btkl-sublabel">Jumlah Karyawan <span class="required">*</span></label>
                                        <div class="input-suffix-wrap">
                                            <input type="number" step="1" min="0" name="jumlah_personil" id="tk_langsung_org" class="hpp-input" value="0" required oninput="onLaborPersonilChange(this)">
                                            <span class="suffix-org">Orang</span>
                                        </div>
                                    </div>
                                    <div class="btkl-input-item">
                                        <label for="tk_langsung_nilai" class="btkl-sublabel">Total Upah Tenaga Kerja (Rp) <span class="required">*</span></label>
                                        <div class="input-rp-wrap">
                                            <span class="prefix-rp">Rp</span>
                                            <input type="number" step="any" min="0" name="total_biaya_tenaga_kerja" id="tk_langsung_nilai" class="hpp-input" value="0" required oninput="onLaborPriceChange(this)">
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <small class="helper-text" id="helpTkSync" style="margin-top: 0.25rem; display: block;">
                            Ditarik langsung dari kehadiran &amp; tarif upah riil Tenaga Kerja Langsung Packing di Modul Absensi.
                        </small>

                        {{-- Panel Ringkasan Pembagian Upah Harian --}}
                        <div id="laborAllocationBox" style="display: none; margin-top: 0.65rem; background: #f8fafc; border: 1px solid #cbd5e1; border-radius: 6px; padding: 0.65rem 0.8rem; font-size: 0.75rem; color: #334155;">
                            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.35rem; border-bottom: 1px dashed #cbd5e1; padding-bottom: 0.3rem;">
                                <span style="font-weight: 700; color: #0f172a;">Ringkasan Pembagian Upah Harian</span>
                                <span id="allocBasisBadge" style="font-size: 0.68rem; font-weight: 700; background: #e2e8f0; color: #0f172a; padding: 1px 6px; border-radius: 4px;">Proporsional PCS</span>
                            </div>
                            <div style="display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 0.25rem 0.75rem;">
                                <div>Upah Harian (Absensi): <strong id="allocDailyPool">-</strong></div>
                                <div>Dokumen Tanggal Sama: <strong id="allocDocsCount">-</strong></div>
                                <div>Sudah Masuk Jurnal (Dok Lain): <strong id="allocUsedWage">Rp 0</strong></div>
                                <div>Sisa Upah Belum Dibagi: <strong id="allocRemainingQuota">Rp 0</strong></div>
                            </div>
                            <div id="allocShareInfo" style="margin-top: 0.35rem; padding-top: 0.3rem; border-top: 1px dashed #cbd5e1; color: #0f172a; font-weight: 600;"></div>

                            <div id="rebalanceOptionWrap" style="display: none; margin-top: 0.5rem; padding: 0.5rem 0.65rem; background: #ffffff; border: 1px solid #94a3b8; border-radius: 5px;">
                                <label style="display: flex; align-items: flex-start; gap: 0.45rem; cursor: pointer; margin: 0;">
                                    <input type="checkbox" name="auto_rebalance_btkl" id="chkAutoRebalanceBtkl" value="1" onchange="onToggleAutoRebalance(this)" style="margin-top: 2px;">
                                    <div>
                                        <span style="font-weight: 700; color: #0f172a; display: block;">Sesuaikan ulang pembagian upah harian dengan dokumen final lain</span>
                                        <span id="rebalanceHelpTxt" style="font-size: 0.7rem; color: #475569; display: block; margin-top: 1px;"></span>
                                    </div>
                                </label>
                            </div>
                        </div>

                        <div id="laborQuotaWarning" style="display: none; margin-top: 0.5rem; background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; border-radius: 6px; padding: 0.5rem 0.75rem; font-size: 0.75rem; font-weight: 600;"></div>

                        {{-- Total BTKL Kemas Banner --}}
                        <div class="labor-result-banner" style="margin-top: 0.5rem;">
                            <div class="labor-result-info">
                                <span class="labor-res-label">TOTAL BIAYA TENAGA KERJA (BTKL)</span>
                                <span class="labor-res-formula" id="lblTkFormula">0 Orang Langsung Packing</span>
                            </div>
                            <div class="banner-total-value labor-value-text">
                                <span class="banner-val-currency">Rp</span>
                                <span class="banner-val-amount" id="disp_tk_total_nilai">0</span>
                            </div>
                        </div>

                        <div class="labor-notes-box">
                            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            <span>Khusus tenaga kerja langsung pengemasan (packing meja sachet &amp; susun karton). Biaya upah produksi keripik dicatat terpisah.</span>
                        </div>
                    </div>
                </div>

                {{-- Hidden input compatibility tanpa FOH/Overhead --}}
                <input type="hidden" name="total_biaya_lain" id="total_biaya_lain" value="0">
            </div>
        </div>

        {{-- CARD 3: RINGKASAN BIAYA MANUFAKTUR & PENETAPAN HPP FINISH GOOD --}}
        <div class="hpp-card hpp-card-highlight">
            <div class="hpp-card-header">
                <div class="hpp-step-badge">3</div>
                <div>
                    <h2 class="hpp-card-title">Ringkasan Biaya Manufaktur &amp; Penetapan HPP Barang Jadi (FG)</h2>
                    <p class="hpp-card-desc">Total biaya akumulasi pengemasan, hasil jadi karton siap distribusi, dan penetapan nilai HPP persediaan barang jadi.</p>
                </div>
            </div>
            <div class="hpp-card-body">
                <div class="hpp-stat-summary-grid">
                    <div class="hpp-stat-box">
                        <span class="stat-label">Total Biaya WIP Curah</span>
                        <span class="stat-value" id="statWipNilai">Rp 0</span>
                        <span class="stat-meta">Konsumsi Keripik Curah Hasil Produksi</span>
                    </div>

                    <div class="hpp-stat-box">
                        <span class="stat-label">Total Biaya Kemasan</span>
                        <span class="stat-value" id="statKemasanNilai">Rp 0</span>
                        <span class="stat-meta">Dus, Plastik, Lakban &amp; Label</span>
                    </div>

                    <div class="hpp-stat-box">
                        <span class="stat-label">TOTAL BIAYA PENGEMASAN</span>
                        <span class="stat-value" id="statTotalBiaya">Rp 0</span>
                        <span class="stat-meta">Akumulasi Biaya Kemas Siap Jual</span>
                    </div>

                    <div class="hpp-stat-box">
                        <span class="stat-label">TOTAL HASIL BARANG JADI</span>
                        <span class="stat-value" id="statTotalKarton">0 Karton</span>
                        <span class="stat-meta" id="statTotalPcsMeta">0 Pcs Finish Good</span>
                    </div>

                    <div class="hpp-stat-box pck-summary-highlight">
                        <span class="stat-label" style="color: #065f46; font-weight: 800;">HPP RIIL PER KARTON</span>
                        <span class="stat-value" id="statHppKarton" style="color: #0f172a;">Rp 0</span>
                        <span class="stat-meta" id="statHppKartonMeta" style="color: #64748b; font-weight: 600;">Standar Dus Siap Distribusi</span>
                    </div>

                    <div class="hpp-stat-box pck-summary-highlight-pcs" style="background: #f8fafc; border: 1.5px solid #0f172a; border-radius: 8px; padding: 0.85rem 1rem; display: flex; flex-direction: column; gap: 0.25rem;">
                        <span class="stat-label" style="color: #475569; font-weight: 800;">HPP RIIL PER PCS</span>
                        <span class="stat-value" id="statHppPcs" style="color: #0f172a; font-size: 1.25rem; font-weight: 800;">Rp 0</span>
                        <span class="stat-meta" id="statHppPcsMeta" style="color: #64748b; font-weight: 600;">Kemasan Eceran / Bungkus</span>
                    </div>
                </div>

                <input type="hidden" name="total_biaya_produksi" id="total_biaya_produksi" value="0">

                <div class="form-group-hpp" style="margin-top: 1.25rem;">
                    <label for="catatan_txt" class="hpp-label" style="font-weight: 700; color: #1e293b; font-size: 0.8125rem; display: block; margin-bottom: 0.35rem;">Catatan Tambahan / Dasar Penetapan Biaya Kemas</label>
                    <textarea name="catatan_txt" id="catatan_txt" rows="2" class="hpp-textarea" style="width: 100%; border: 1.5px solid #cbd5e1; border-radius: 6px; padding: 0.6rem 0.85rem; font-size: 0.825rem; resize: vertical;" placeholder="Contoh: Menggunakan standar upah borongan kemas meja sachet. Biaya bahan kemas sesuai stock ledger gudang."></textarea>
                </div>

                {{-- Action Bar --}}
                <div style="margin-top: 1.5rem; padding-top: 1.25rem; border-top: 1px solid #e2e8f0; display: flex; justify-content: flex-end; align-items: center; gap: 0.75rem;">
                    <a href="{{ route('produksi.packaging.rekap') }}" class="btn-hpp-secondary">
                        Batal
                    </a>
                    <button type="submit" id="btnSubmitHpp" class="btn btn-primary" style="background: #0f172a; border-color: #0f172a; font-weight: 700; padding: 0.65rem 1.75rem; font-size: 0.925rem; border-radius: 8px; display: inline-flex; align-items: center; gap: 0.45rem;" disabled>
                        <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                        <span>Simpan &amp; Finalkan Lembar HPP Kemas</span>
                    </button>
                </div>
            </div>
        </div>
    </form>
</div>
@endsection

@push('scripts')
    <script>
        window.appConfig = {
            urlPackagingData: "{{ route('produksi.packaging.hpp.packaging-data', ['id' => '__ID__']) }}",
            urlProduksiHppCreate: "{{ route('produksi.hpp.create') }}",
            urlSyncKaryawan: "{{ route('produksi.sync-karyawan') }}",
            tarifTkHarian: {{ (float) (App\Models\MasterData\MstTarifProduksi::where('kode_tarif', 'TARIF_TK_HARIAN')->value('nilai_tarif') ?? 91300) }}
        };
    </script>
    <script src="{{ asset('js/penjualan/auto-draft-helper.js') }}?v={{ filemtime(public_path('js/penjualan/auto-draft-helper.js')) }}"></script>
    <script src="{{ asset('js/produksi/packaging/packaging-hpp-create.js') }}?v={{ filemtime(public_path('js/produksi/packaging/packaging-hpp-create.js')) }}"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            if (typeof window.initErpAutoDraft === 'function') {
                window.initErpAutoDraft({
                    formId: 'formHppPackaging',
                    storageKey: 'erp_mirasa_draft_packaging_hpp_create_v1',
                    skipRestore: {{ ($errors->any() || session('error') || !empty($selectedPackId)) ? 'true' : 'false' }}
                });
            }
        });
    </script>
@endpush
