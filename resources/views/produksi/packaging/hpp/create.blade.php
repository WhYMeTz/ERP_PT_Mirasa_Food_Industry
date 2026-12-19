@extends('layouts.app')

@section('title', 'Kalkulasi & Penetapan HPP Pengemasan Harian - PT Mirasa Food Industry')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/gudang/po/po-form.css') }}?v={{ file_exists(public_path('css/gudang/po/po-form.css')) ? filemtime(public_path('css/gudang/po/po-form.css')) : time() }}">
    <link rel="stylesheet" href="{{ asset('css/produksi/hpp/hpp-create.css') }}?v={{ filemtime(public_path('css/produksi/hpp/hpp-create.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/produksi/hpp/hpp-modal.css') }}?v={{ filemtime(public_path('css/produksi/hpp/hpp-modal.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/produksi/packaging/packaging-hpp-create.css') }}?v={{ filemtime(public_path('css/produksi/packaging/packaging-hpp-create.css')) }}">
    <style>
        .daily-doc-block {
            border: 1.5px solid #cbd5e1;
            border-radius: 10px;
            background: #ffffff;
            margin-bottom: 1.25rem;
            overflow: hidden;
        }
        .daily-doc-header {
            background: #f8fafc;
            border-bottom: 1px solid #e2e8f0;
            padding: 0.85rem 1.15rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 0.75rem;
        }
        .daily-doc-body {
            padding: 1rem 1.15rem;
        }
        .guard-box-danger {
            background: #fef2f2;
            border: 1.5px solid #fca5a5;
            border-radius: 8px;
            padding: 0.85rem 1rem;
            color: #991b1b;
            font-size: 0.82rem;
            margin-top: 1rem;
        }
        .guard-box-warning {
            background: #fffbeb;
            border: 1.5px solid #fcd34d;
            border-radius: 8px;
            padding: 0.85rem 1rem;
            color: #92400e;
            font-size: 0.82rem;
            margin-top: 0.85rem;
        }
    </style>
@endpush

@section('content')
<div class="hpp-container">
    {{-- BREADCRUMB STANDAR ERP --}}
    <nav class="po-breadcrumb" aria-label="Breadcrumb">
        <a href="{{ route('produksi.packaging.rekap') }}">Produksi &amp; HPP</a>
        <span class="breadcrumb-separator">/</span>
        <a href="{{ route('produksi.packaging.rekap') }}">Rekap HPP Pengemasan</a>
        <span class="breadcrumb-separator">/</span>
        <span class="breadcrumb-current">Kalkulasi HPP Harian</span>
    </nav>

    {{-- PAGE HEADER --}}
    <div style="margin-bottom: 1.25rem;">
        <div style="display: flex; align-items: center; gap: 0.65rem; flex-wrap: wrap;">
            <a href="{{ route('produksi.packaging.rekap') }}"
               class="po-back-link"
               aria-label="Kembali ke Buku Rekapitulasi HPP"
               title="Kembali ke Buku Rekapitulasi HPP">
                <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
            </a>
            <h1 style="font-size: 1.5rem; font-weight: 700; color: #0f172a; margin: 0;">
                Kalkulasi &amp; Penetapan HPP Pengemasan Harian
            </h1>
            <span class="badge" style="background: #f1f5f9; color: #334155; border: 1px solid #e2e8f0; font-weight: 700; font-size: 0.75rem; padding: 4px 10px; border-radius: 9999px;">
                Pengemasan (FG)
            </span>
            <span id="erpDraftBadge" class="erp-draft-badge" style="display: none;" title="Perubahan formulir tersimpan sementara di browser">
                <span class="erp-draft-dot" aria-hidden="true"></span>
                <span>Draft Tersimpan</span>
            </span>
        </div>
        <p style="color: #64748b; font-size: 0.875rem; margin-top: 0.25rem; margin-bottom: 0; margin-left: 2.65rem;">
            1 Tanggal = 1 Sesi Finalisasi: seluruh dokumen pengemasan pada tanggal yang sama dikalkulasi serempak agar alokasi upah harian <strong>Langsung Packing</strong> akurat dan jurnal akuntansi terbit satu kali.
        </p>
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

        {{-- CARD 1: PILIH TANGGAL PENGEMASAN & RINCIAN PRODUK --}}
        <div class="hpp-card">
            <div class="hpp-card-header">
                <div class="hpp-step-badge">1</div>
                <div>
                    <h2 class="hpp-card-title">Sesi Tanggal Pengemasan &amp; Rincian Bahan per Produk</h2>
                    <p class="hpp-card-desc">Pilih tanggal &amp; entitas pengemasan untuk memuat seluruh dokumen kemas yang sudah diverifikasi (POSTED) pada hari tersebut.</p>
                </div>
            </div>
            <div class="hpp-card-body">
                <div class="form-group-hpp">
                    <label for="session_key" class="hpp-label">Tanggal &amp; Entitas Pengemasan Tersedia <span class="required">*</span></label>
                    <select name="session_key" id="session_key" class="hpp-select" required onchange="onDailySessionChange(this.value)">
                        <option value="">-- Pilih Tanggal Pengemasan --</option>
                        @forelse($dailySessions as $sess)
                            <option value="{{ $sess['session_key'] }}"
                                    {{ (string) $sess['session_key'] === (string) old('session_key', $selectedSessionKey) ? 'selected' : '' }}>
                                {{ $sess['tgl_label'] }} — {{ $sess['entity_label'] }} ({{ $sess['docs_count'] }} Dokumen &bull; {{ number_format($sess['total_karton'], 0, ',', '.') }} Karton / {{ number_format($sess['total_pcs'], 0, ',', '.') }} Pcs)
                            </option>
                        @empty
                            <option value="" disabled>(Semua dokumen pengemasan telah dikalkulasi &amp; berstatus Final)</option>
                        @endforelse
                    </select>

                    @if($dailySessions->isEmpty())
                        <div class="spk-empty-alert" style="margin-top: 0.75rem;">
                            <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            <span>Seluruh dokumen pengemasan pada sistem saat ini telah difinalkan HPP-nya. Untuk menghitung HPP baru, pastikan tim lapangan telah mengisi <a href="{{ route('produksi.packaging.create') }}" style="color: #0284c7; font-weight: 700;">Catatan Pengemasan Fisik</a> terlebih dahulu.</span>
                        </div>
                    @endif
                </div>

                {{-- LOADING NOTICE --}}
                <div id="packLoadingNotice" class="spk-loading-box" style="display: none;">
                    <div class="spk-loading-spinner">
                        <svg class="spin-svg" width="22" height="22" viewBox="0 0 24 24" fill="none">
                            <circle cx="12" cy="12" r="10" stroke="#cbd5e1" stroke-width="3"></circle>
                            <path fill="#0f172a" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>
                    </div>
                    <div class="spk-loading-content">
                        <strong>Memuat Dokumen Pengemasan Harian...</strong>
                        <p>Menghubungkan seluruh dokumen PCK pada tanggal ini, HPP Curah WIP, bahan kemasan, dan presensi Langsung Packing...</p>
                    </div>
                </div>

                {{-- PLACEHOLDER --}}
                <div id="packPlaceholderNotice" class="spk-placeholder-box">
                    <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <span>Silakan pilih tanggal &amp; entitas pengemasan di atas untuk memuat seluruh produk yang dikemas hari itu.</span>
                </div>

                {{-- RINGKASAN SESI HARIAN --}}
                <div id="packParamBox" class="spk-param-box" style="display: none;">
                    <div class="spk-param-grid">
                        <div class="spk-param-item">
                            <span class="spk-param-label">Tanggal Pengemasan</span>
                            <span class="spk-param-value" id="pvSessionTgl" style="font-weight: 800; color: #0f172a;">-</span>
                        </div>
                        <div class="spk-param-item">
                            <span class="spk-param-label">Entitas Pabrik</span>
                            <span class="spk-param-value" id="pvSessionEntity">-</span>
                        </div>
                        <div class="spk-param-item">
                            <span class="spk-param-label">Jumlah Dokumen Kemas</span>
                            <span class="spk-param-value" id="pvSessionDocs" style="font-weight: 700; color: #0f172a;">0 Dokumen</span>
                        </div>
                        <div class="spk-param-item">
                            <span class="spk-param-label">Total Hasil Kemas Hari Ini</span>
                            <span class="spk-param-value" id="pvSessionOutput" style="font-weight: 800; color: #0f172a;">0 Karton / 0 Pcs</span>
                        </div>
                    </div>
                </div>

                {{-- PENGAMAN DOKUMEN BELUM SELESAI (3 LAPIS) --}}
                <div id="pendingHardBlockAlert" class="guard-box-danger" style="display: none;">
                    <div style="font-weight: 800; margin-bottom: 0.35rem;">Finalisasi Harian Ditahan: Masih Ada Dokumen Pengemasan yang Belum Diverifikasi pada Tanggal Ini</div>
                    <div id="pendingHardBlockList" style="line-height: 1.55;"></div>
                    <div style="margin-top: 0.45rem; font-size: 0.78rem;">Harap proses / verifikasi dokumen di atas terlebih dahulu agar tidak ada produk yang tertinggal dari pembagian upah harian.</div>
                </div>

                <div id="pendingBppbWarningAlert" class="guard-box-warning" style="display: none;">
                    <div style="font-weight: 800; margin-bottom: 0.35rem;">Perhatian: Ada Pemakaian Bahan Kemas (BPPB) di Tanggal Ini yang Belum Memiliki Hasil Kemas</div>
                    <div id="pendingBppbList" style="line-height: 1.55; margin-bottom: 0.55rem;"></div>
                    <label style="display: flex; align-items: flex-start; gap: 0.45rem; cursor: pointer; margin: 0; font-weight: 700; color: #78350f;">
                        <input type="checkbox" name="confirm_pending_bppb" id="chkConfirmPendingBppb" value="1" onchange="updateDailySubmitState()" style="margin-top: 2px;">
                        <span>Saya konfirmasi BPPB di atas memang baru dikemas di hari lain (bukan pengemasan yang tertinggal di tanggal ini).</span>
                    </label>
                </div>

                <div class="card-inner-divider" style="margin: 1.5rem 0 1.25rem 0; border-top: 1.5px dashed #e2e8f0;"></div>

                {{-- DAFTAR DOKUMEN & BAHAN PER PRODUK --}}
                <div id="dailyDocsContainer"></div>
            </div>
        </div>

        {{-- CARD 2: TENAGA KERJA LANGSUNG PACKING HARIAN (100% TIDAK DOBEL) --}}
        <div class="hpp-card">
            <div class="hpp-card-header">
                <div class="hpp-step-badge">2</div>
                <div>
                    <h2 class="hpp-card-title">Tenaga Kerja Langsung Packing Harian (BTKL)</h2>
                    <p class="hpp-card-desc">Total upah harian kelompok <strong>Langsung Packing</strong> ditarik satu kali untuk tanggal terpilih, lalu dibagi proporsional ke seluruh produk hari itu.</p>
                </div>
            </div>
            <div class="hpp-card-body">
                <div class="cng-labor-split-grid">
                    {{-- KOLOM KIRI: INFO SINKRONISASI --}}
                    <div class="cng-subcard">
                        <div class="subcard-title-bar">
                            <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/></svg>
                            <span>Sumber &amp; Metode Pembagian</span>
                        </div>

                        <div class="spk-param-item" style="margin-top: 0.25rem;">
                            <span class="spk-param-label">Kelompok Kerja Absensi</span>
                            <span class="spk-param-value" style="font-weight: 700; color: #0f172a;">Langsung Packing</span>
                        </div>

                        <div class="spk-param-item">
                            <span class="spk-param-label">Dasar Pembagian ke Produk</span>
                            <span class="spk-param-value" id="dispWeightBasis" style="font-weight: 700; color: #0f172a;">Proporsional PCS</span>
                        </div>

                        <div style="background: #f8fafc; border: 1.5px solid #e2e8f0; border-radius: 8px; padding: 0.85rem 1rem; margin-top: 0.5rem;">
                            <div style="font-size: 0.8rem; font-weight: 700; color: #166534; display: flex; align-items: center; gap: 0.35rem; margin-bottom: 0.25rem;">
                                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                <span>Alokasi Proporsional Harian (100%)</span>
                            </div>
                            <p style="font-size: 0.775rem; color: #64748b; line-height: 1.45; margin: 0;">
                                Total upah harian <strong>Langsung Packing</strong> dialokasikan habis secara proporsional (<strong>100%</strong>) ke seluruh dokumen produk pada tanggal terkait sesuai realisasi gaji harian di Manajemen Karyawan.
                            </p>
                        </div>
                    </div>

                    {{-- KOLOM KANAN: INPUT TOTAL UPAH HARIAN --}}
                    <div class="labor-subcard">
                        <div class="subcard-title-bar">
                            <div style="display: flex; align-items: center; gap: 0.45rem;">
                                <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
                                <span>Total Upah Harian Langsung Packing</span>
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
                                <div class="btkl-group-inputs">
                                    <div class="btkl-input-item">
                                        <label for="tk_langsung_org" class="btkl-sublabel">Jumlah Karyawan Hadir <span class="required">*</span></label>
                                        <div class="input-suffix-wrap">
                                            <input type="number" step="1" min="0" name="jumlah_personil_harian" id="tk_langsung_org" class="hpp-input" value="0" required oninput="recalculateDailyHpp()">
                                            <span class="suffix-org">Orang</span>
                                        </div>
                                    </div>
                                    <div class="btkl-input-item">
                                        <label for="tk_langsung_nilai" class="btkl-sublabel">Total Upah Harian (Rp) <span class="required">*</span></label>
                                        <div class="input-rp-wrap">
                                            <span class="prefix-rp">Rp</span>
                                            <input type="number" step="any" min="0" name="total_biaya_tenaga_kerja_harian" id="tk_langsung_nilai" class="hpp-input" value="0" required oninput="recalculateDailyHpp()">
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <small class="helper-text" id="helpTkSync" style="margin-top: 0.25rem; display: block;">
                            Ditarik langsung dari kehadiran &amp; tarif upah riil Tenaga Kerja Langsung Packing di Modul Absensi.
                        </small>

                        {{-- TABEL PEMBAGIAN UPAH PER PRODUK --}}
                        <div class="table-pemakaian-wrap" style="margin-top: 0.75rem;">
                            <table class="table-pemakaian" style="font-size: 0.78rem;">
                                <thead>
                                    <tr>
                                        <th style="width: 42px; text-align: center; white-space: nowrap;">No</th>
                                        <th style="width: 40%; text-align: left;">Produk &amp; Dokumen PCK</th>
                                        <th style="width: 20%; text-align: right;">Hasil Kemas</th>
                                        <th style="width: 14%; text-align: right;">Porsi</th>
                                        <th style="width: 20%; text-align: right;">Beban Upah (Rp)</th>
                                    </tr>
                                </thead>
                                <tbody id="laborSplitTableBody">
                                    <tr>
                                        <td colspan="5" style="text-align: center; padding: 1rem; color: #64748b;">Pilih tanggal pengemasan untuk melihat pembagian upah.</td>
                                    </tr>
                                </tbody>
                                <tfoot id="laborSplitTableFoot" style="display: none;">
                                    <tr class="pemakaian-tfoot-row">
                                        <td colspan="3" style="text-align: right; font-weight: 700;">TOTAL PEMBAGIAN UPAH HARIAN:</td>
                                        <td style="text-align: right; font-weight: 700;" id="lblTotalSharePct">100%</td>
                                        <td style="text-align: right; font-weight: 800; color: #0f172a;" id="lblTotalAllocatedWage">Rp 0</td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- CARD 3: RINGKASAN HPP PER PRODUK & FINALISASI HARIAN --}}
        <div class="hpp-card hpp-card-highlight">
            <div class="hpp-card-header">
                <div class="hpp-step-badge">3</div>
                <div>
                    <h2 class="hpp-card-title">Ringkasan HPP Per Produk &amp; Finalisasi Harian</h2>
                    <p class="hpp-card-desc">Hasil HPP per karton dan per pcs tersimpan masing-masing ke setiap dokumen produk dan kartu stok FG.</p>
                </div>
            </div>
            <div class="hpp-card-body">
                <div class="hpp-stat-summary-grid" style="grid-template-columns: repeat(4, minmax(0, 1fr)); margin-bottom: 1.25rem;">
                    <div class="hpp-stat-box">
                        <span class="stat-label">Total Biaya WIP Curah</span>
                        <span class="stat-value" id="statWipNilai">Rp 0</span>
                        <span class="stat-meta">Seluruh Produk Hari Ini</span>
                    </div>
                    <div class="hpp-stat-box">
                        <span class="stat-label">Total Biaya Kemasan</span>
                        <span class="stat-value" id="statKemasanNilai">Rp 0</span>
                        <span class="stat-meta">Dus, Plastik, Lakban &amp; Label</span>
                    </div>
                    <div class="hpp-stat-box">
                        <span class="stat-label">Total Upah Packing</span>
                        <span class="stat-value" id="statTkNilai">Rp 0</span>
                        <span class="stat-meta" id="statTkMeta">0 Orang Langsung Packing</span>
                    </div>
                    <div class="hpp-stat-box pck-summary-highlight">
                        <span class="stat-label" style="color: #065f46; font-weight: 800;">TOTAL BIAYA PENGEMASAN</span>
                        <span class="stat-value" id="statTotalBiaya" style="color: #0f172a;">Rp 0</span>
                        <span class="stat-meta" id="statTotalOutputMeta">0 Karton / 0 Pcs</span>
                    </div>
                </div>

                {{-- TABEL RINGKASAN HPP PER PRODUK --}}
                <div class="table-pemakaian-wrap" style="margin-bottom: 1.25rem;">
                    <table class="table-pemakaian">
                        <thead>
                            <tr>
                                <th style="width: 4%; text-align: center;">No</th>
                                <th style="width: 24%; text-align: left;">Produk &amp; No. Dokumen</th>
                                <th style="width: 12%; text-align: right;">Hasil Kemas</th>
                                <th style="width: 12%; text-align: right;">WIP (Rp)</th>
                                <th style="width: 12%; text-align: right;">Kemasan (Rp)</th>
                                <th style="width: 12%; text-align: right;">Upah (Rp)</th>
                                <th style="width: 12%; text-align: right;">HPP / Karton</th>
                                <th style="width: 12%; text-align: right;">HPP / Pcs</th>
                            </tr>
                        </thead>
                        <tbody id="summaryPerProductBody">
                            <tr>
                                <td colspan="8" style="text-align: center; padding: 1.5rem; color: #64748b;">Menunggu pemilihan tanggal pengemasan.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="form-group-hpp">
                    <label for="catatan_txt" class="hpp-label" style="font-weight: 700; color: #1e293b; font-size: 0.8125rem; display: block; margin-bottom: 0.35rem;">Catatan Tambahan / Dasar Penetapan Biaya Kemas</label>
                    <textarea name="catatan_txt" id="catatan_txt" rows="2" class="hpp-textarea" style="width: 100%; border: 1.5px solid #cbd5e1; border-radius: 6px; padding: 0.6rem 0.85rem; font-size: 0.825rem; resize: vertical;" placeholder="Contoh: Kalkulasi HPP Pengemasan harian sesuai absensi Langsung Packing."></textarea>
                </div>

                {{-- Info Alasan Tombol Finalisasi Ditahan --}}
                <div id="submitBlockReason" style="display: none; margin-top: 1rem; padding: 0.7rem 0.95rem; background: #fef2f2; border: 1px solid #fecaca; border-radius: 7px; color: #991b1b; font-size: 0.8rem; font-weight: 600;"></div>

                {{-- Action Bar --}}
                <div style="margin-top: 1.5rem; padding-top: 1.25rem; border-top: 1px solid #e2e8f0; display: flex; justify-content: flex-end; align-items: center; gap: 0.75rem;">
                    <a href="{{ route('produksi.packaging.rekap') }}" class="btn-hpp-secondary">
                        Batal
                    </a>
                    <button type="submit" id="btnSubmitHpp" class="btn btn-primary" style="background: #0f172a; border-color: #0f172a; font-weight: 700; padding: 0.65rem 1.75rem; font-size: 0.925rem; border-radius: 8px; display: inline-flex; align-items: center; gap: 0.45rem;" disabled>
                        <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                        <span>Simpan &amp; Finalkan HPP Harian</span>
                    </button>
                </div>
            </div>
        </div>
    </form>
</div>

@include('produksi.packaging.hpp.partials.modal-confirm-jurnal')
@endsection

@push('scripts')
    <script>
        window.appConfig = {
            urlDailyPackagingData: "{{ route('produksi.packaging.hpp.daily-data') }}",
            urlProduksiHppCreate: "{{ route('produksi.hpp.create') }}",
            urlSyncKaryawan: "{{ route('produksi.sync-karyawan') }}",
            jurnalCoaMap: @json($jurnalCoaMap ?? []),
            jurnalTemplateKet: @json($jurnalTemplateKet ?? 'Biaya Pengemasan & HPP FG ({tgl}) - {barang_jadi} ({hasil_karton} karton / {hasil_pcs} pcs)')
        };
        window.hppJurnalCoaMap = window.appConfig.jurnalCoaMap;
    </script>
    <script src="{{ asset('js/penjualan/auto-draft-helper.js') }}?v={{ filemtime(public_path('js/penjualan/auto-draft-helper.js')) }}"></script>
    <script src="{{ asset('js/produksi/packaging/packaging-hpp-create.js') }}?v={{ filemtime(public_path('js/produksi/packaging/packaging-hpp-create.js')) }}"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            if (typeof window.initErpAutoDraft === 'function') {
                window.initErpAutoDraft({
                    formId: 'formHppPackaging',
                    storageKey: 'erp_mirasa_draft_packaging_hpp_daily_v1',
                    skipRestore: {{ ($errors->any() || session('error') || !empty($selectedSessionKey)) ? 'true' : 'false' }}
                });
            }
        });
    </script>
@endpush
