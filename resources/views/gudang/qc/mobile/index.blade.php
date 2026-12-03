@extends('layouts.qc-mobile')

@section('title', 'Riwayat & Tiket QC Bahan Masuk - PT Mirasa')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/gudang/qc/mobile/qc-index.css') }}?v={{ filemtime(public_path('css/gudang/qc/mobile/qc-index.css')) }}">
@endpush

@section('content')
<div id="qcIndexWrapper">
    {{-- HEADER HALAMAN (CLEAN ENTERPRISE MOBILE HEADER CARD) --}}
    <div class="qc-index-header">
        <div class="qc-index-title-row">
            <h1 class="qc-index-title">
                <svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"/></svg>
                <span>Riwayat Tiket QC</span>
            </h1>

            <div class="qc-header-actions">
                @if (Auth::user()?->isSuperAdmin())
                    <a href="{{ route('qc.inbound.index', ['view' => 'desktop']) }}" class="btn-qc-switch-desktop" title="Buka Mode Tampilan Web ERP Desktop">
                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                        <span>Mode Web</span>
                    </a>
                @endif

                @if (Auth::user()?->canCreateQcMobile())
                    <a href="{{ route('qc.inbound.create_pengujian_2') }}" class="btn-qc-p2-inline" title="Input Pengujian II Produksi (Uji Wajan/Fryer)">
                        <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/></svg>
                        <span>QC 2</span>
                    </a>
                    <a href="{{ route('qc.inbound.create') }}" class="qc-btn-create-inline" title="Buat Tiket QC 1 Kedatangan Baru">
                        <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/></svg>
                        <span>QC 1</span>
                    </a>
                @endif
            </div>
        </div>
        <p class="qc-index-subtitle">
            Sampling mutu kedatangan bahan &bull; Tim QC Lapangan
        </p>
    </div>

    @php
        $currKat = strtoupper((string) ($filters['kategori_barang'] ?? ''));
        $currSts = strtoupper((string) ($filters['status_qc'] ?? ''));
        $currTahap = strtoupper((string) ($filters['tahap_uji'] ?? ''));
        $currSearch = (string) ($filters['search'] ?? '');
        $hasActiveFilter = $currKat !== '' || $currSts !== '' || $currTahap !== '' || $currSearch !== '';

        $buildStatusUrl = function (?string $status = null) use ($currKat, $currTahap, $currSearch) {
            return route('qc.inbound.index', array_filter([
                'view' => 'mobile',
                'status_qc' => $status,
                'kategori_barang' => $currKat !== '' ? $currKat : null,
                'tahap_uji' => $currTahap !== '' ? $currTahap : null,
                'search' => $currSearch !== '' ? $currSearch : null,
            ], fn ($v) => $v !== null && $v !== ''));
        };
    @endphp

    {{-- BARIS 1: QUICK STATUS SEGMENTED BAR --}}
    <div class="qc-quick-status-bar">
        <a href="{{ $buildStatusUrl(null) }}" class="qc-status-tab status-all {{ $currSts === '' ? 'active' : '' }}">
            <span>Semua</span>
        </a>

        <a href="{{ $buildStatusUrl('SIAP_GUDANG') }}" class="qc-status-tab status-siap {{ $currSts === 'SIAP_GUDANG' ? 'active' : '' }}">
            <span class="status-dot dot-amber"></span>
            <span>Siap Gudang</span>
        </a>

        <a href="{{ $buildStatusUrl('DITERIMA_GUDANG') }}" class="qc-status-tab status-masuk {{ $currSts === 'DITERIMA_GUDANG' ? 'active' : '' }}">
            <span class="status-dot dot-emerald"></span>
            <span>Masuk</span>
        </a>

        <a href="{{ $buildStatusUrl('DITOLAK_TOTAL') }}" class="qc-status-tab status-tolak {{ $currSts === 'DITOLAK_TOTAL' ? 'active' : '' }}">
            <span class="status-dot dot-red"></span>
            <span>Ditolak</span>
        </a>
    </div>

    {{-- BARIS 2: PENCARIAN & 2 DROPDOWN FILTER SEJAJAR --}}
    <div class="qc-search-card">
        <form action="{{ route('qc.inbound.index') }}" method="GET" class="qc-search-form">
            <input type="hidden" name="view" value="mobile">
            <input type="hidden" name="status_qc" value="{{ $filters['status_qc'] ?? '' }}">

            <div class="qc-search-row">
                <div class="qc-search-input-wrap">
                    <svg class="qc-search-icon" width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                    <input type="text" name="search" class="qc-search-input" placeholder="Cari No Tiket, Plat Truk, Sopir, Supplier..." value="{{ $currSearch }}">
                </div>

                <button type="submit" class="qc-search-btn">Cari</button>

                @if ($hasActiveFilter)
                    <a href="{{ route('qc.inbound.index', ['view' => 'mobile']) }}" class="qc-search-btn-reset">Reset</a>
                @endif
            </div>

            <div class="qc-filter-dropdowns">
                <select name="kategori_barang" class="qc-filter-select {{ $currKat !== '' ? 'is-active' : '' }}" onchange="this.form.submit()" aria-label="Filter Kategori Bahan">
                    <option value="">Semua Bahan</option>
                    <option value="SINGKONG" {{ $currKat === 'SINGKONG' ? 'selected' : '' }}>Singkong</option>
                    <option value="MINYAK" {{ $currKat === 'MINYAK' ? 'selected' : '' }}>Minyak</option>
                    <option value="PLASTIK" {{ $currKat === 'PLASTIK' ? 'selected' : '' }}>Plastik</option>
                    <option value="KARTON" {{ $currKat === 'KARTON' ? 'selected' : '' }}>Karton</option>
                    <option value="MSG" {{ $currKat === 'MSG' ? 'selected' : '' }}>MSG</option>
                    <option value="GARAM" {{ $currKat === 'GARAM' ? 'selected' : '' }}>Garam</option>
                    <option value="PERENYAH" {{ $currKat === 'PERENYAH' ? 'selected' : '' }}>Perenyah</option>
                    <option value="BUMBU" {{ $currKat === 'BUMBU' ? 'selected' : '' }}>Bumbu</option>
                </select>

                <select name="tahap_uji" class="qc-filter-select {{ $currTahap !== '' ? 'is-active' : '' }}" onchange="this.form.submit()" aria-label="Filter Tahap Uji">
                    <option value="">Semua Tahap</option>
                    <option value="PENGUJIAN_1" {{ $currTahap === 'PENGUJIAN_1' ? 'selected' : '' }}>Pengujian I</option>
                    <option value="PENGUJIAN_2" {{ $currTahap === 'PENGUJIAN_2' ? 'selected' : '' }}>Pengujian II</option>
                </select>
            </div>
        </form>
    </div>

    {{-- CARD FEED KHUSUS SMARTPHONE / TIM QC LAPANGAN --}}
    <div id="qcCardContainer" class="qc-card-feed">
        @forelse ($inspeksiList as $qc)
            @php
                $totalGross = (float) $qc->details->sum('qty_timbang_gross');
                $totalRefraksi = (float) $qc->details->sum('qty_refraksi');
                $totalReject = (float) $qc->details->sum('qty_reject');
                $totalNetto = (float) $qc->details->sum('qty_netto_lolos');
                $kat = strtoupper((string) ($qc->kategori_barang ?: 'SINGKONG'));
                $isLocked = !empty($qc->terima) && !Auth::user()?->isSuperAdmin();
                $cardItemDtl = $qc->details->first();

                // Klasifikasi kelas warna kartu per komoditas
                $katClass = match($kat) {
                    'SINGKONG' => 'kat-singkong',
                    'MINYAK'   => 'kat-minyak',
                    'PLASTIK'  => 'kat-plastik',
                    'KARTON'   => 'kat-karton',
                    default    => 'kat-bp',
                };

                // Badge komoditas (tint warna modul sesuai QC_MOBILE_DESIGN_SYSTEM.md)
                $commBadge = match($kat) {
                    'SINGKONG' => ['label' => 'SINGKONG', 'class' => 'comm-singkong'],
                    'MINYAK'   => ['label' => 'MINYAK',   'class' => 'comm-minyak'],
                    'PLASTIK'  => ['label' => 'PLASTIK',  'class' => 'comm-plastik'],
                    'KARTON'   => ['label' => 'KARTON',   'class' => 'comm-karton'],
                    'MSG'      => ['label' => 'MSG',      'class' => 'comm-bp'],
                    'GARAM'    => ['label' => 'GARAM',    'class' => 'comm-bp'],
                    'PERENYAH' => ['label' => 'PERENYAH', 'class' => 'comm-bp'],
                    'BUMBU'    => ['label' => 'BUMBU',    'class' => 'comm-bp'],
                    default    => ['label' => $kat,       'class' => 'comm-bp'],
                };

                // Deteksi Satuan
                $satRaw = $cardItemDtl?->barang?->satuanDasar?->satuan_nm ?: ($cardItemDtl?->barang?->satuanDasar?->satuan_cd ?: '');
                $satuan = 'kg';
                if ($kat === 'KARTON') {
                    $satuan = (strtoupper(trim($satRaw)) === 'BOX') ? 'box' : 'pcs';
                } elseif ($kat === 'MINYAK') {
                    $isLiter = (stripos($satRaw, 'liter') !== false || stripos($satRaw, 'ltr') !== false || strtoupper(trim($satRaw)) === 'L' || (str_contains(strtoupper($cardItemDtl?->barang?->barang_nm ?? ''), 'KELAPA') && !str_contains(strtoupper($cardItemDtl?->barang?->barang_nm ?? ''), 'SAWIT')));
                    $satuan = $isLiter ? 'liter' : 'kg';
                }

                // Surat Jalan / DO
                $sjDo = $qc->surat_jalan_supplier ?: ($qc->nomor_do ?: null);
            @endphp

            <div class="qc-card-item {{ $katClass }}">
                {{-- HEADER KARTU --}}
                <div class="qc-card-header">
                    {{-- Baris 1: Nomor Tiket + Badge Komoditas + Badge Status --}}
                    <div class="qc-card-top-row">
                        <a href="{{ route('qc.inbound.show', [$qc->qc_id, 'view' => 'mobile']) }}" class="qc-card-id font-mono">
                            <span>#{{ $qc->qc_no }}</span>
                        </a>

                        <div class="qc-card-badges">
                            <span class="badge-commodity {{ $commBadge['class'] }}">
                                <span>{{ $commBadge['label'] }}</span>
                            </span>

                            @if ($qc->status_qc === 'SIAP_GUDANG')
                                <span class="badge-status-siap">
                                    <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                    <span>Siap Gudang</span>
                                </span>
                            @elseif ($qc->status_qc === 'DITERIMA_PARSIAL' || ($qc->status_qc === 'DITERIMA_GUDANG' && $totalReject > 0))
                                <span class="badge-status-parsial">
                                    <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                                    <span>Masuk Parsial</span>
                                </span>
                            @elseif ($qc->status_qc === 'DITERIMA_GUDANG')
                                <span class="badge-status-diterima">
                                    <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                                    <span>Masuk Penuh</span>
                                </span>
                            @elseif ($qc->status_qc === 'DITOLAK_TOTAL')
                                <span class="badge-status-reject">
                                    <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>
                                    <span>Ditolak</span>
                                </span>
                            @else
                                <span class="badge-status-siap">{{ $qc->status_qc }}</span>
                            @endif
                        </div>
                    </div>

                    {{-- Baris 2: Parameter Mutu Ringkas / Quick Insights --}}
                    <div class="qc-card-insights">
                        @if ($kat === 'SINGKONG')
                            @php
                                $grade = $cardItemDtl?->grade_cd ?? 'A';
                                $fryerRasa = $cardItemDtl?->fryer_rasa;
                            @endphp
                            @if (($qc->tahap_uji ?? 'PENGUJIAN_1') === 'PENGUJIAN_2')
                                <span class="insight-pill insight-violet">Uji 2</span>
                            @else
                                <span class="insight-pill insight-info">Uji 1</span>
                                @if ($qc->isPengujian2Done())
                                    <span class="insight-pill insight-success" title="Batch kedatangan ini sudah selesai Pengujian II">Selesai Uji 2</span>
                                @endif
                            @endif

                            @if ($grade === 'B')
                                <span class="insight-pill insight-warning">
                                    <span class="pill-dot dot-amber"></span>
                                    <span>Grade B</span>
                                </span>
                            @elseif ($grade === 'REJECT')
                                <span class="insight-pill insight-danger">Afkir</span>
                            @else
                                <span class="insight-pill insight-success">
                                    <span class="pill-dot dot-emerald"></span>
                                    <span>Grade A</span>
                                </span>
                            @endif

                            @if ($qc->status_uji_goreng === 'MENUNGGU_LAB')
                                <span class="insight-pill insight-warning">Menunggu Lab</span>
                            @elseif (!empty($fryerRasa))
                                @php
                                    $isPahit = stripos((string) $fryerRasa, 'PAHIT') !== false || stripos((string) $fryerRasa, 'TOLAK') !== false;
                                @endphp
                                <span class="insight-pill {{ $isPahit ? 'insight-danger' : 'insight-neutral' }}">
                                    Uji Goreng: {{ ucfirst(strtolower((string) $fryerRasa)) }}
                                </span>
                            @endif
                        @elseif ($kat === 'MINYAK')
                            @if ($cardItemDtl && $cardItemDtl->ffa_qc !== null)
                                @php $ffaVal = (float) $cardItemDtl->ffa_qc; @endphp
                                <span class="insight-pill font-mono {{ $ffaVal <= 0.20 ? 'insight-success' : 'insight-danger' }}">
                                    FFA {{ number_format($ffaVal, 2) }}%
                                </span>
                            @endif
                            @if (!empty($cardItemDtl?->tipe_wadah_minyak))
                                <span class="insight-pill insight-neutral">
                                    Wadah: {{ $cardItemDtl->tipe_wadah_minyak }}
                                </span>
                            @elseif (!empty($cardItemDtl?->kondisi_tangki_jerigen))
                                <span class="insight-pill insight-neutral">
                                    {{ $cardItemDtl->kondisi_tangki_jerigen }}
                                </span>
                            @endif
                            @if ($cardItemDtl && $cardItemDtl->minyak_jernih_st !== null)
                                @php
                                    $isBersih = (bool) $cardItemDtl->minyak_jernih_st && ($cardItemDtl->tangki_bersih_st === null || (bool) $cardItemDtl->tangki_bersih_st);
                                @endphp
                                <span class="insight-pill {{ $isBersih ? 'insight-success' : 'insight-warning' }}">
                                    {{ $isBersih ? 'Jernih & Bersih' : 'Perlu Cek Kebersihan' }}
                                </span>
                            @endif
                        @elseif ($kat === 'KARTON')
                            @php $grade = $cardItemDtl?->grade_cd ?? 'A'; @endphp
                            @if ($grade === 'B')
                                <span class="insight-pill insight-warning">
                                    <span class="pill-dot dot-amber"></span>
                                    <span>Grade B</span>
                                </span>
                            @elseif ($grade === 'REJECT')
                                <span class="insight-pill insight-danger">Afkir</span>
                            @else
                                <span class="insight-pill insight-success">
                                    <span class="pill-dot dot-emerald"></span>
                                    <span>Grade A</span>
                                </span>
                            @endif
                            @if (!empty($cardItemDtl?->status_raw_material))
                                <span class="insight-pill {{ $cardItemDtl->status_raw_material === 'TDK_STD' ? 'insight-danger' : 'insight-neutral' }}">
                                    Fisik: {{ $cardItemDtl->status_raw_material === 'TDK_STD' ? 'Tidak Standar' : 'OK' }}
                                </span>
                            @endif
                        @else
                            {{-- PLASTIK & BAHAN PENOLONG (MSG, GARAM, PERENYAH, BUMBU) --}}
                            @if (!empty($cardItemDtl?->status_raw_material))
                                <span class="insight-pill {{ $cardItemDtl->status_raw_material === 'TDK_STD' ? 'insight-danger' : 'insight-success' }}">
                                    Fisik: {{ $cardItemDtl->status_raw_material === 'TDK_STD' ? 'Tidak Standar' : 'Standar OK' }}
                                </span>
                            @elseif (!empty($cardItemDtl?->kemasan_kondisi))
                                <span class="insight-pill insight-neutral">
                                    Kemasan: {{ $cardItemDtl->kemasan_kondisi }}
                                </span>
                            @endif
                            @if ($qc->ada_sertifikat_halal_st !== null)
                                <span class="insight-pill {{ $qc->ada_sertifikat_halal_st ? 'insight-info' : 'insight-warning' }}">
                                    {{ $qc->ada_sertifikat_halal_st ? 'Dokumen Halal Lengkap' : 'Tanpa Sertifikat Halal' }}
                                </span>
                            @endif
                        @endif
                    </div>

                    {{-- Baris 3: Metadata Waktu, Surat Jalan/DO, & Petugas --}}
                    <div class="qc-card-meta-sub">
                        <div class="qc-meta-sub-left">
                            <span class="qc-card-time">
                                <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                                <span>{{ $qc->tgl_periksa ? $qc->tgl_periksa->format('d/m/Y H:i') : '-' }} WIB</span>
                            </span>
                            @if ($sjDo)
                                <span class="qc-sj-pill font-mono">SJ: {{ $sjDo }}</span>
                            @endif
                        </div>
                        <span class="qc-card-officer">
                            <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                            <span>{{ $qc->petugas_qc_nama ?: '-' }}</span>
                        </span>
                    </div>
                </div>

                {{-- BADAN KARTU --}}
                <div class="qc-card-body">
                    {{-- NAMA BARANG & GUDANG BONGKAR --}}
                    @if (($cardItemDtl && ($cardItemDtl->barang || $qc->nama_jenis)) || $qc->gudang)
                        <div class="qc-item-strip">
                            <div class="qc-item-name">
                                {{ $cardItemDtl?->barang?->barang_nm ?: ($qc->nama_jenis ?: $commBadge['label']) }}
                            </div>
                            @if ($qc->gudang?->gudang_nm)
                                <span class="qc-item-tag">{{ $qc->gudang->gudang_nm }}</span>
                            @else
                                <span class="qc-item-tag">{{ $commBadge['label'] }}</span>
                            @endif
                        </div>
                    @endif

                    {{-- META GRID INFO LOGISTIK & VENDOR --}}
                    <div class="qc-card-meta-grid">
                        <div class="qc-meta-item">
                            <span class="qc-meta-label">Mitra Supplier</span>
                            <span class="qc-meta-value strong">
                                {{ $qc->supplier?->supplier_nm ?? 'Supplier Langsung' }}
                            </span>
                            @if ($qc->po)
                                <span class="qc-po-pill font-mono">
                                    PO: {{ $qc->po->po_no }}
                                </span>
                            @endif
                        </div>

                        <div class="qc-meta-item">
                            <span class="qc-meta-label">Armada &amp; Sopir</span>
                            <div>
                                <span class="qc-truck-pill font-mono">
                                    <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17a2 2 0 11-4 0 2 2 0 014 0zM19 17a2 2 0 11-4 0 2 2 0 014 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16V6a1 1 0 00-1-1H4a1 1 0 00-1 1v10a1 1 0 001 1h1m8-1a1 1 0 01-1 1H9m4-1V8a1 1 0 011-1h2.586a1 1 0 01.707.293l3.414 3.414a1 1 0 01.293.707V16a1 1 0 01-1 1h-1m-6-1a1 1 0 001 1h1M5 17a2 2 0 104 0m-4 0a2 2 0 114 0m6 0a2 2 0 104 0m-4 0a2 2 0 114 0"/></svg>
                                    <span>{{ $qc->plat_nomor_truk ?: '-' }}</span>
                                </span>
                            </div>
                            <span class="qc-driver-name">
                                Sopir: {{ $qc->sopir_nama ?: '-' }}
                            </span>
                        </div>
                    </div>

                    {{-- RINGKASAN METRIK TIMBANGAN / KUANTITAS SAMPLING --}}
                    <div class="qc-metric-box {{ $kat === 'MINYAK' ? 'cols-3' : '' }}">
                        <div class="qc-metric-col">
                            <span class="qc-metric-label">Gross</span>
                            <span class="qc-metric-val font-mono">{{ number_format($totalGross, 0, ',', '.') }}</span>
                        </div>

                        @if ($kat !== 'MINYAK')
                            <div class="qc-metric-col">
                                <span class="qc-metric-label">Refraksi</span>
                                <span class="qc-metric-val font-mono {{ $totalRefraksi > 0 ? 'refraksi' : '' }}">
                                    {{ number_format($totalRefraksi, 0, ',', '.') }}
                                </span>
                            </div>
                        @endif

                        <div class="qc-metric-col">
                            <span class="qc-metric-label">Reject</span>
                            <span class="qc-metric-val font-mono {{ $totalReject > 0 ? 'reject' : '' }}">
                                {{ number_format($totalReject, 0, ',', '.') }}
                            </span>
                        </div>

                        <div class="qc-metric-col highlight-netto">
                            <span class="qc-metric-label netto-label">Netto Lolos</span>
                            <span class="qc-metric-val font-mono netto">
                                {{ number_format($totalNetto, 0, ',', '.') }} <small>{{ $satuan }}</small>
                            </span>
                        </div>
                    </div>

                    {{-- STATUS INTEGRASI GUDANG --}}
                    @if ($kat === 'SINGKONG' && $qc->status_uji_goreng === 'MENUNGGU_LAB')
                        <div class="qc-waiting-banner is-warning">
                            <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            <span>Menunggu Uji Fryer &bull; Pengujian II (Uji Goreng Lab) belum diisi</span>
                        </div>
                    @elseif ($qc->terima)
                        @if ($qc->status_qc === 'DITERIMA_PARSIAL' || $totalReject > 0)
                            <div class="qc-waiting-banner is-parsial">
                                <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                                <span>Diterima Sebagian &bull; GRN: <strong class="font-mono">#{{ $qc->terima->terima_no }}</strong> (Reject: {{ number_format($totalReject, 0, ',', '.') }} {{ $satuan }})</span>
                            </div>
                        @else
                            <div class="qc-grn-banner">
                                <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                <span>Masuk Gudang Penuh &bull; GRN: <strong class="font-mono">#{{ $qc->terima->terima_no }}</strong></span>
                            </div>
                        @endif
                    @elseif ($qc->status_qc === 'SIAP_GUDANG')
                        <div class="qc-waiting-banner">
                            <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            <span>Siap dibuatkan GRN oleh Gudang</span>
                        </div>
                    @endif
                </div>

                {{-- FOOTER AKSI TOMBOL TOUCH-FRIENDLY --}}
                <div class="qc-card-actions">
                    {{-- TOMBOL CEPAT CATAT PENGUJIAN II UNTUK SINGKONG PENGUJIAN I --}}
                    @if ($kat === 'SINGKONG' && ($qc->tahap_uji ?? 'PENGUJIAN_1') === 'PENGUJIAN_1' && Auth::user()?->canCreateQc() && !$qc->isPengujian2Done())
                        <a href="{{ route('qc.inbound.create', ['parent_qc_id' => $qc->qc_id, 'tahap' => 2, 'po_id' => $qc->po_id, 'supplier_id' => $qc->supplier_id, 'view' => 'mobile']) }}" class="qc-btn-action qc-btn-p2-action" title="Lanjutkan Pengujian II untuk kedatangan singkong ini">
                            <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/></svg>
                            <span>Uji 2</span>
                        </a>
                    @elseif ($kat === 'SINGKONG' && $qc->status_uji_goreng === 'MENUNGGU_LAB')
                        <button type="button" class="qc-btn-action qc-btn-fryer" onclick="openModalUjiFryer('{{ $qc->qc_id }}', '{{ $qc->qc_no }}', '{{ $cardItemDtl?->qcdtl_id }}')">
                            <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19.428 15.428a2 2 0 00-1.022-.547l-2.387-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z"/></svg>
                            <span>Uji Fryer</span>
                        </button>
                    @endif

                    <a href="{{ route('qc.inbound.show', [$qc->qc_id, 'view' => 'mobile']) }}" class="qc-btn-action qc-btn-detail">
                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                        <span>Detail Uji</span>
                    </a>

                    {{-- TOMBOL EDIT KHUSUS SAMPLING QC --}}
                    @if (Auth::user()?->canEditQcMobile())
                        @if (!$isLocked)
                            @php
                                $mP2Child = ($kat === 'SINGKONG' && ($qc->tahap_uji ?? 'PENGUJIAN_1') !== 'PENGUJIAN_2') ? $qc->pengujian2List->first() : null;
                            @endphp
                            @if ($mP2Child)
                                <a href="{{ route('qc.inbound.edit', [$qc->qc_id, 'view' => 'mobile', 'ref' => 'index']) }}" class="qc-btn-action qc-btn-edit" title="Edit Pengujian 1 (Gerbang)">
                                    <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                    <span>Uji 1</span>
                                </a>
                                <a href="{{ route('qc.inbound.edit', [$mP2Child->qc_id, 'view' => 'mobile', 'ref' => 'index']) }}" class="qc-btn-action qc-btn-edit-p2" title="Edit Pengujian 2 (Produksi)">
                                    <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                    <span>Uji 2</span>
                                </a>
                            @else
                                <a href="{{ route('qc.inbound.edit', [$qc->qc_id, 'view' => 'mobile', 'ref' => 'index']) }}" class="qc-btn-action qc-btn-edit" title="Edit / Koreksi Parameter Mutu Sampling">
                                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                    <span>Edit</span>
                                </a>
                            @endif
                        @else
                            <button type="button" class="qc-btn-action qc-btn-locked" title="Tiket terkunci karena sudah diproses Gudang menjadi GRN #{{ $qc->terima->terima_no }}">
                                <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                                <span>Terkunci</span>
                            </button>
                        @endif
                    @endif

                    {{-- TOMBOL HAPUS DENGAN MODAL BAHAYA --}}
                    @if (Auth::user()?->canDeleteQcMobile() && !$isLocked)
                        <button type="button" class="qc-btn-action qc-btn-delete" onclick="openDeleteQcModal('{{ $qc->qc_id }}', '{{ $qc->qc_no }}')" title="Batalkan Tiket QC">
                            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                        </button>
                    @endif
                </div>
            </div>
        @empty
            <div class="qc-empty-state">
                <div class="qc-empty-icon">
                    <svg width="40" height="40" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/></svg>
                </div>
                <div class="qc-empty-title">Belum Ada Tiket QC Inbound</div>
                <div class="qc-empty-desc">
                    Silakan klik tombol <strong>"+ QC 1"</strong> di atas untuk memulai pencatatan inspeksi kedatangan bahan baku.
                </div>
            </div>
        @endforelse
    </div>

    {{-- MODERN TOUCH-FRIENDLY MOBILE PAGINATION --}}
    @if ($inspeksiList->hasPages())
        @php
            $paginator = $inspeksiList->withQueryString();
        @endphp
        <div class="qc-pagination-wrap">
            <div class="qc-pagination-info">
                Menampilkan <strong>{{ $paginator->firstItem() }}</strong> - <strong>{{ $paginator->lastItem() }}</strong> dari <strong>{{ $paginator->total() }}</strong> tiket
            </div>

            <div class="qc-pagination-controls">
                {{-- Tombol Sebelumnya --}}
                @if ($paginator->onFirstPage())
                    <span class="qc-page-btn disabled">
                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15 19l-7-7 7-7"/></svg>
                        <span>Sebelumnya</span>
                    </span>
                @else
                    <a href="{{ $paginator->previousPageUrl() }}" class="qc-page-btn">
                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15 19l-7-7 7-7"/></svg>
                        <span>Sebelumnya</span>
                    </a>
                @endif

                {{-- Page Number Pills --}}
                <div class="qc-page-numbers">
                    @foreach ($paginator->getUrlRange(max(1, $paginator->currentPage() - 1), min($paginator->lastPage(), $paginator->currentPage() + 1)) as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <span class="qc-page-num active">{{ $page }}</span>
                        @else
                            <a href="{{ $url }}" class="qc-page-num">{{ $page }}</a>
                        @endif
                    @endforeach
                </div>

                {{-- Tombol Selanjutnya --}}
                @if ($paginator->hasMorePages())
                    <a href="{{ $paginator->nextPageUrl() }}" class="qc-page-btn">
                        <span>Selanjutnya</span>
                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7"/></svg>
                    </a>
                @else
                    <span class="qc-page-btn disabled">
                        <span>Selanjutnya</span>
                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7"/></svg>
                    </span>
                @endif
            </div>
        </div>
    @endif
</div>

{{-- MODAL KONFIRMASI HAPUS --}}
@include('gudang.qc.partials.common.modal-delete')

{{-- MODAL UJI GORENG FRYER --}}
@include('gudang.qc.partials.singkong.modal-uji-fryer')

@endsection

@push('scripts')
    <script src="{{ asset('js/gudang/qc/mobile/qc-index.js') }}"></script>
@endpush
