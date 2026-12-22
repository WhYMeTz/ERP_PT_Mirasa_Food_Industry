@extends('layouts.app')

@section('title', 'Detail Lembar HPP Produksi - ' . $produksi->produksi_no)

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/produksi/produksi-show.css') }}?v={{ filemtime(public_path('css/produksi/produksi-show.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/produksi/produksi-restore-initial.css') }}?v={{ filemtime(public_path('css/produksi/produksi-restore-initial.css')) }}">
@endpush

@section('content')
<div class="show-container">

    {{-- KOP SURAT RESMI CETAK (PRINT-ONLY) --}}
    <div class="print-only" style="margin-bottom: 1.5rem; border-bottom: 2px solid #0f172a; padding-bottom: 0.75rem;">
        <div style="display: flex; justify-content: space-between; align-items: flex-start;">
            <div>
                <h2 style="font-size: 1.25rem; font-weight: 800; color: #0f172a; margin: 0;">PT. MIRASA FOOD INDUSTRY</h2>
                <p style="font-size: 0.75rem; color: #475569; margin: 0.2rem 0 0 0;">
                    Pabrik Pengolahan F&amp;B Singkong &bull; Jl. Munggur No. 2 Ambartawang, Magelang
                </p>
            </div>
            <div style="text-align: right;">
                <strong style="font-size: 1.05rem; color: #0f172a; display: block;">LEMBAR BUKTI HASIL PRODUKSI &amp; HARGA POKOK (HPP)</strong>
                <span style="font-family: monospace; font-size: 0.9rem; font-weight: 700;">{{ $produksi->produksi_no }}</span>
            </div>
        </div>
    </div>

    {{-- BARIS HEADER NAVIGASI & AKSI (NO-PRINT) --}}
    <div class="show-header no-print">
        <div>
            <a href="{{ route('produksi.rekap', ['tahun' => Carbon\Carbon::parse($produksi->produksi_tgl)->year, 'bulan' => Carbon\Carbon::parse($produksi->produksi_tgl)->month]) }}" class="btn-back-link">
                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
                <span>Kembali ke Buku Rekap Bulanan</span>
            </a>
            <div style="display: flex; align-items: center; gap: 0.75rem; flex-wrap: wrap;">
                <h1 style="font-size: 1.5rem; font-weight: 700; color: #0f172a; margin: 0;">{{ $produksi->produksi_no }}</h1>
                @if($produksi->jurnal_id && $produksi->jurnal)
                    <a href="{{ route('keuangan.jurnal.index', ['search' => $produksi->jurnal->jurnal_no]) }}" style="background: #f0fdf4; border: 1px solid #bbf7d0; color: #166534; font-size: 0.75rem; font-weight: 600; padding: 2px 8px; border-radius: 4px; text-decoration: none; display: inline-flex; align-items: center; gap: 0.35rem;" title="Lihat detail Jurnal Umum Akuntansi">
                        <span>Jurnal: {{ $produksi->jurnal->jurnal_no }}</span>
                    </a>
                @elseif($produksi->is_hpp_final)
                    <span style="background: #f0fdf4; border: 1px solid #bbf7d0; color: #166534; font-size: 0.725rem; font-weight: 700; padding: 2px 8px; border-radius: 4px; letter-spacing: 0.04em;">HPP FINAL</span>
                @else
                    <span style="background: #fefce8; border: 1px solid #fde047; color: #a16207; font-size: 0.725rem; font-weight: 700; padding: 2px 8px; border-radius: 4px; letter-spacing: 0.04em;">DRAFT ESTIMASI</span>
                @endif
            </div>
        </div>

        <div class="show-actions">
            @if(!$produksi->is_hpp_final)
                <a href="{{ route('produksi.hpp.create', ['produksi_id' => $produksi->produksi_id]) }}" class="btn-print-doc" style="background: #0f172a; color: #fff; text-decoration: none; border-color: #0f172a; font-weight: 600;">
                    <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                    <span>Kalkulasi HPP</span>
                </a>
            @endif
            @if(Auth::user()?->canCreateProduksi() && (in_array($produksi->batch_wip_no, ['BELUM TERBIT', 'PENDING']) || empty($produksi->batch_wip_no)))
                <button type="button" onclick="openModalAssignBatch()" class="btn-print-doc" style="background: #0f172a; color: #fff; text-decoration: none; border-color: #0f172a; font-weight: 600;">
                    <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"/></svg>
                    <span>Beri Nomor Batch</span>
                </button>
            @endif
            <a href="{{ route('produksi.hpp.terpadu', $produksi->produksi_id) }}" class="btn-print-doc" style="text-decoration: none;" title="Lihat alur HPP terpadu dari bahan baku hingga barang jadi (FG)">
                <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                <span>Rincian HPP Terpadu</span>
            </a>
            <button type="button" onclick="window.print()" class="btn-print-doc">
                <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                <span>Cetak Lembar HPP</span>
            </button>
        </div>
    </div>

    {{-- BANNER KHUSUS BUFFER STOCK (BATCH BELUM TERBIT) --}}
    @if(in_array($produksi->batch_wip_no, ['BELUM TERBIT', 'PENDING']) || empty($produksi->batch_wip_no))
        <div class="alert no-print" style="background: #fffbeb; border: 1px solid #fde68a; color: #92400e; padding: 0.75rem 1.25rem; border-radius: 8px; margin-bottom: 1.25rem; font-size: 0.875rem;">
            <span><strong>Perhatian:</strong> Nomor batch persediaan belum diterbitkan (Buffer Stock).</span>
        </div>
    @endif



    @php
        $rendemenLolos = $produksi->rendemen_persen >= 33.0;
        $rendemenWarning = $produksi->rendemen_persen >= 30.0;
        $rendemenColor = $rendemenLolos ? '#059669' : ($rendemenWarning ? '#d97706' : '#dc2626');
        $rendemenBg = $rendemenLolos ? '#ecfdf5' : ($rendemenWarning ? '#fef3c7' : '#fee2e2');

        $isIfm = str_contains(strtoupper($produksi->lini_produksi), 'IFM') || str_contains(strtoupper($produksi->lini_produksi), 'IFL');
        $expDate = !empty($produksi->exp_date)
            ? Carbon\Carbon::parse($produksi->exp_date)->format('d/m/Y')
            : ($isIfm
                ? Carbon\Carbon::parse($produksi->produksi_tgl)->addMonths(6)->format('d/m/Y')
                : Carbon\Carbon::parse($produksi->produksi_tgl)->addYear()->subDay()->format('d/m/Y'));

        $subtotalBahan = (float) ($produksi->singkong_nilai + $produksi->minyak_nilai + $produksi->bumbu_nilai);
        $subtotalKemasan = (float) ($produksi->karton_baru_nilai + $produksi->karton_bekas_nilai + $produksi->plastik_hd_nilai + $produksi->lakban_besar_nilai + $produksi->lakban_kecil_nilai + $produksi->tali_rafia_nilai);
        $subtotalEnergiBtkl = (float) ($produksi->cng_nilai + $produksi->tk_total_nilai);

        // Fallback kuantitas fisik dari detail BPPB jika kolom header masih 0 padahal nominal > 0
        $dispMinyakSawitQty = (float) ($produksi->minyak_sawit_qty ?? 0);
        $dispMinyakKelapaQty = (float) ($produksi->minyak_kelapa_qty ?? 0);
        $dispPlastikHdQty = (float) ($produksi->plastik_hd_qty ?? 0);
        $dispPlastikHdUnit = 'Lbr';
        if ($produksi->pemakaianBahan && $produksi->pemakaianBahan->details) {
            foreach ($produksi->pemakaianBahan->details as $pDtl) {
                $pNmUp = strtoupper((string) ($pDtl->barang?->barang_nm ?? ''));
                $pQtyVal = (float) ($pDtl->qty_keluar ?? 0);
                $pSatCd = (string) ($pDtl->barang?->satuan?->satuan_cd ?? $pDtl->satuan_cd ?? '');
                if ($dispMinyakSawitQty <= 0 && str_contains($pNmUp, 'MINYAK') && !str_contains($pNmUp, 'KELAPA')) {
                    $dispMinyakSawitQty += $pQtyVal;
                } elseif ($dispMinyakKelapaQty <= 0 && str_contains($pNmUp, 'MINYAK') && str_contains($pNmUp, 'KELAPA')) {
                    $dispMinyakKelapaQty += $pQtyVal;
                } elseif ($dispPlastikHdQty <= 0 && str_contains($pNmUp, 'PLASTIK')) {
                    $dispPlastikHdQty += $pQtyVal;
                    if ($pSatCd !== '') {
                        $dispPlastikHdUnit = ucfirst(strtolower($pSatCd));
                    }
                }
            }
        }
        $dispTotalMinyakQty = $dispMinyakSawitQty + $dispMinyakKelapaQty;
        $dispMinyakRasio = (float) ($produksi->minyak_rasio_persen ?? 0);
        if ($dispMinyakRasio <= 0 && $dispTotalMinyakQty > 0 && (float) $produksi->total_wip_qty > 0) {
            $dispMinyakRasio = round(($dispTotalMinyakQty / (float) $produksi->total_wip_qty) * 100, 2);
        }
        $dispCngNm3 = (float) ($produksi->cng_m3 ?? $produksi->cng_nm3 ?? 0);
        if ($dispCngNm3 <= 0 && (float) ($produksi->cng_mmbtu ?? 0) > 0) {
            $dispCngNm3 = round((float) $produksi->cng_mmbtu * 27.92, 1);
        }

        $totBiaya = (float) $produksi->total_biaya_produksi;
        $totBiayaDirect = (float) ($subtotalBahan + $subtotalKemasan + $subtotalEnergiBtkl);
        $totWip = (float) $produksi->total_wip_qty;

        $pctBase = $totBiayaDirect > 0 ? $totBiayaDirect : $totBiaya;
        $pctBahan = $pctBase > 0 ? ($subtotalBahan / $pctBase) * 100 : 0;
        $pctKemasan = $pctBase > 0 ? ($subtotalKemasan / $pctBase) * 100 : 0;
        $pctEnergiBtkl = $pctBase > 0 ? ($subtotalEnergiBtkl / $pctBase) * 100 : 0;
    @endphp

    {{-- TAB SWITCHER SPLIT DATA PER LINI --}}
    @if(isset($sameDateProductions) && $sameDateProductions->count() > 1)
        <div class="line-split-tabs-wrapper no-print">
            <div class="line-split-header">
                <div class="line-split-title">
                    <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/></svg>
                    <span>Lini Produksi Hari Ini ({{ Carbon\Carbon::parse($produksi->produksi_tgl)->format('d/m/Y') }}):</span>
                </div>
                <div class="line-split-badge-info">
                    <span>Klik kartu untuk beralih shift / lini</span>
                </div>
            </div>

            <div class="line-split-tabs-list">
                @foreach($sameDateProductions as $pItem)
                    @php
                        $isActive = $pItem->produksi_id === $produksi->produksi_id;
                        $rawUpper = strtoupper($pItem->lini_produksi ?? '');
                        $isIfmTab = str_contains($rawUpper, 'IFM') || str_contains($rawUpper, 'IFL') || str_contains($rawUpper, 'INDOFOOD');
                        $lineTitle = $isIfmTab ? 'Lini IFM' : 'Lini Manual';

                        $sameLineItems = $sameDateProductions->filter(function($x) use ($isIfmTab) {
                            $u = strtoupper($x->lini_produksi ?? '');
                            $xIfm = str_contains($u, 'IFM') || str_contains($u, 'IFL') || str_contains($u, 'INDOFOOD');
                            return $xIfm === $isIfmTab;
                        })->values();

                        if ($sameLineItems->count() > 1) {
                            $sameShiftItems = $sameLineItems->filter(function($x) use ($pItem) {
                                return strtoupper($x->shift_cd ?? '') === strtoupper($pItem->shift_cd ?? '');
                            })->values();

                            if ($sameShiftItems->count() > 1) {
                                $idx = $sameShiftItems->search(fn($x) => $x->produksi_id === $pItem->produksi_id);
                                $lineTitle .= ' (Shift ' . strtoupper($pItem->shift_cd ?: 'A') . ' #' . ($idx + 1) . ')';
                            } elseif (!empty($pItem->shift_cd)) {
                                $lineTitle .= ' (Shift ' . strtoupper($pItem->shift_cd) . ')';
                            }
                        }
                    @endphp
                    @php
                        $pItemFinal = (bool) $pItem->is_hpp_final;
                        $cardHref = $pItemFinal
                            ? route('produksi.hpp.show', $pItem->produksi_id)
                            : route('produksi.hpp.create', ['produksi_id' => $pItem->produksi_id]);
                    @endphp
                    <a href="{{ $cardHref }}" 
                       class="line-split-tab-card {{ $isActive ? 'active' : '' }} {{ $isIfmTab ? 'tab-lini-ifm' : 'tab-lini-manual' }}">
                        <div class="tab-card-top">
                            <div class="tab-card-title-group">
                                <span class="tab-card-dot"></span>
                                <span class="tab-card-name">{{ $lineTitle }}</span>
                            </div>
                            @if($isActive)
                                <span class="tab-card-active-pill">Sedang Ditampilkan</span>
                            @elseif(!$pItemFinal)
                                <span class="tab-card-switch-hint" style="color: #92400e;">Hitung HPP &rarr;</span>
                            @else
                                <span class="tab-card-switch-hint">Beralih ke Lini Ini &rarr;</span>
                            @endif
                        </div>
                        <div class="tab-card-meta">
                            <span class="meta-doc-no">#{{ $pItem->produksi_no }}</span>
                            <span class="meta-sep">&bull;</span>
                            <span class="meta-qty">{{ number_format($pItem->total_wip_qty, 0, ',', '.') }} kg WIP</span>
                            <span class="meta-sep">&bull;</span>
                            <span class="meta-hpp">
                                @if($pItemFinal)
                                    HPP Rp {{ number_format($pItem->hpp_per_kg, 0, ',', '.') }}/kg
                                @else
                                    <span style="font-size: 0.72rem; color: #b45309; font-weight: 700;">Belum Dihitung HPP</span>
                                @endif
                            </span>
                        </div>
                    </a>
                @endforeach
            </div>
        </div>
    @endif

    {{-- BARIS 1: 4 KARTU METRIK EKSEKUTIF UTAMA --}}
    <div class="executive-stat-grid">
        {{-- METRIK 1: TOTAL BIAYA OPERASIONAL --}}
        <div class="executive-stat-card">
            <div class="executive-stat-card-header">
                <div>
                    <span class="executive-stat-label">Total Biaya Operasional</span>
                    <div class="executive-stat-value">
                        Rp {{ number_format($produksi->total_biaya_produksi, 0, ',', '.') }}
                    </div>
                </div>
                <div class="executive-stat-icon-box" style="background: #f1f5f9; color: #475569;">
                    <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                </div>
            </div>
            <div class="executive-stat-subtext">
                {{ $produksi->is_hpp_final ? 'Akumulasi Bahan, Kemasan, Upah & Energi (CNG)' : 'Akumulasi Bahan Baku Gudang (Gas & Upah Belum Final)' }}
            </div>
        </div>

        {{-- METRIK 2: TOTAL OUTPUT WIP JADI --}}
        <div class="executive-stat-card">
            <div class="executive-stat-card-header">
                <div>
                    <span class="executive-stat-label">Total Output Barang Jadi (WIP)</span>
                    <div class="executive-stat-value">
                        {{ number_format($produksi->total_wip_qty, 2, ',', '.') }} <span style="font-size: 0.85rem; font-weight: 600; color: #64748b;">kg</span>
                    </div>
                </div>
                <div class="executive-stat-icon-box" style="background: #f1f5f9; color: #475569;">
                    <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                </div>
            </div>
            <div class="executive-stat-subtext">
                @if ($produksi->total_berko_qty > 0)
                    Termasuk Berko: <strong style="color: #0f172a;">{{ number_format($produksi->total_berko_qty, 1, ',', '.') }} kg</strong> ({{ number_format($produksi->berko_persen, 1) }}%)
                @elseif ($produksi->qty_karton)
                    {{ number_format($produksi->qty_karton, 0, ',', '.') }} Karton / Box Jadi Tersimpan
                @else
                    Hasil penimbangan fisik tersimpan
                @endif
            </div>
        </div>

        {{-- METRIK 3: RENDEMEN PENGGORENGAN (SESUAI JENIS BAHAN MASUK) --}}
        @php
            $singkongTipeHpp = strtoupper((string) ($produksi->singkong_tipe ?? ''));
            $sQtyHpp = (float) ($produksi->singkong_qty ?? 0);
            $kltQtyHpp = (float) ($produksi->kulitan_qty ?? 0);
            $kpsQtyHpp = (float) ($produksi->kupasan_qty ?? 0);
            $isCampur = ($singkongTipeHpp === 'CAMPUR')
                || ($kltQtyHpp > 0 && $kpsQtyHpp > 0 && $sQtyHpp > 0 && abs($sQtyHpp - $kltQtyHpp) > 0.5 && abs($sQtyHpp - $kpsQtyHpp) > 0.5);
            $isKupas = !$isCampur && (
                $singkongTipeHpp === 'KUPAS'
                || ($kpsQtyHpp > 0 && abs($sQtyHpp - $kpsQtyHpp) < 0.1)
            );

            $rKulit = $produksi->rendemen_kulit_persen;
            $rKupas = $produksi->rendemen_kupas_persen;
            $rKulitLolos = $rKulit >= 33.0;
            $rKulitWarning = $rKulit >= 30.0;
            $rKulitColor = $rKulitLolos ? '#059669' : ($rKulitWarning ? '#d97706' : '#dc2626');
            $rKulitBg = $rKulitLolos ? '#ecfdf5' : ($rKulitWarning ? '#fef3c7' : '#fee2e2');

            $rKupasLolos = $rKupas >= 44.0;
            $rKupasWarning = $rKupas >= 40.0;
            $rKupasColor = $rKupasLolos ? '#059669' : ($rKupasWarning ? '#d97706' : '#dc2626');
            $rKupasBg = $rKupasLolos ? '#ecfdf5' : ($rKupasWarning ? '#fef3c7' : '#fee2e2');

            $activeRendemen = $isKupas ? $rKupas : $rKulit;
            $activeRendemenColor = $isKupas ? $rKupasColor : $rKulitColor;
            $activeRendemenBg = $isKupas ? $rKupasBg : $rKulitBg;
            $activeRendemenLolos = $isKupas ? $rKupasLolos : $rKulitLolos;
            $activeRendemenWarning = $isKupas ? $rKupasWarning : $rKulitWarning;
        @endphp
        <div class="executive-stat-card">
            <div class="executive-stat-card-header">
                <div>
                    <span class="executive-stat-label" style="color: #64748b;">
                        {{ $isCampur ? 'Rendemen Setara Kulit (Campur)' : ($isKupas ? 'Rendemen Singkong Kupas' : 'Rendemen Singkong Kulit') }}
                    </span>
                    <div class="executive-stat-value" style="color: #0f172a;">
                        {{ number_format($activeRendemen, 2, ',', '.') }}%
                    </div>
                </div>
                <div class="executive-stat-icon-box" style="background: #f1f5f9; color: #475569;">
                    @if($activeRendemenLolos)
                        <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    @elseif($activeRendemenWarning)
                        <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                    @else
                        <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 17h8m0 0V9m0 8l-8-8-4 4-6-6"/></svg>
                    @endif
                </div>
            </div>
            <div class="executive-stat-subtext">
                @if($isCampur)
                    <span>Target Kulit: &ge;33% &bull; Setara Kupas: <strong>{{ number_format($rKupas, 2, ',', '.') }}%</strong> (Std: 44–45%)</span>
                @elseif($isKupas)
                    <span>Target: 44–45% &bull; Setara Rendemen Kulit: <strong>{{ number_format($rKulit, 2, ',', '.') }}%</strong> (Std: &ge;33%)</span>
                @else
                    <span>Target Standar: <strong>&ge; 33%</strong></span>
                @endif
            </div>
        </div>

        {{-- METRIK 4: HPP RIIL PER KG --}}
        <div class="executive-stat-card">
            <div class="executive-stat-card-header">
                <div>
                    <span class="executive-stat-label" style="color: #64748b;">
                        {{ $produksi->is_hpp_final ? 'HPP Riil per Kg' : 'Estimasi HPP per Kg' }}
                    </span>
                    <div class="executive-stat-value" style="color: #0f172a;">
                        Rp {{ number_format($produksi->hpp_per_kg, 2, ',', '.') }}
                    </div>
                </div>
                <div class="executive-stat-icon-box" style="background: #f1f5f9; color: #475569;">
                    <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"/></svg>
                </div>
            </div>
            <div class="executive-stat-subtext">
                {{ $produksi->is_hpp_final ? 'Biaya pokok per kg produk jadi WIP' : 'Biaya bahan baku per kg WIP (Belum Final)' }}
            </div>
        </div>
    </div>

    {{-- BARIS 2: 2 PANEL SEJAJAR (PARAMETER OPERASIONAL & BATCH GUDANG) --}}
    <div class="meta-cards-grid-2">
        {{-- PANEL 1: PARAMETER OPERASIONAL & SHIFT --}}
        <div class="card-enterprise" style="margin-bottom: 0;">
            <div class="card-enterprise-header">
                <div class="card-enterprise-title">
                    <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" style="color: #475569;"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <span>Parameter Operasional</span>
                </div>
                @if ($produksi->shift_cd)
                    <span class="badge-shift-pill {{ $produksi->shift_cd === 'A' ? 'badge-shift-a' : 'badge-shift-b' }}">
                        Shift {{ $produksi->shift_cd }}
                    </span>
                @endif
            </div>
            <div style="padding: 1rem 1.25rem;">
                @php
                    $tkTotal = (int) ($produksi->tk_jumlah_org ?? ($produksi->tk_langsung_org + $produksi->tk_tidak_langsung_org + $produksi->tk_training_org));
                @endphp
                <table class="spec-table">
                    <tr>
                        <td class="label-col">Tanggal Produksi</td>
                        <td class="value-col">{{ Carbon\Carbon::parse($produksi->produksi_tgl)->locale('id')->isoFormat('dddd, D MMMM Y') }}</td>
                    </tr>
                    <tr>
                        <td class="label-col">Lini Produksi Pabrik</td>
                        <td class="value-col">{{ $produksi->lini_produksi }}</td>
                    </tr>
                    <tr>
                        <td class="label-col">Varietas Singkong (RM)</td>
                        <td class="value-col" style="color: #0f172a; font-weight: 600;">
                            {{ !empty($produksi->varietas_singkong) ? $produksi->varietas_singkong : 'Standar Pabrik (STP / MGU)' }}
                        </td>
                    </tr>
                    @php
                        $singkongDetails = ($produksi->pemakaianBahan && $produksi->pemakaianBahan->details) ? $produksi->pemakaianBahan->details->filter(function($d) {
                            $nm = strtoupper($d->barang?->barang_nm ?? '');
                            $cd = strtoupper($d->barang?->barang_cd ?? '');
                            return str_contains($nm, 'SINGKONG') || str_contains($cd, 'SK00') || str_contains($cd, 'BB-SK');
                        }) : collect([]);

                        $gradeGroups = [];
                        foreach ($singkongDetails as $sk) {
                            $gRaw = trim((string) ($sk->grade_cd ?: ($sk->barang?->grade_cd ?: 'A')));
                            $gName = strtoupper($gRaw);
                            if (!str_starts_with($gName, 'GRADE')) {
                                $gName = 'Grade ' . $gName;
                            }
                            $qtyVal = (float) ($sk->qty_keluar ?: ($sk->qty_satuan ?? 0));
                            $gradeGroups[$gName] = ($gradeGroups[$gName] ?? 0) + $qtyVal;
                        }
                        $isCampuran = count($gradeGroups) > 1;
                    @endphp
                    <tr>
                        <td class="label-col" style="vertical-align: top;">Input Singkong Masuk</td>
                        <td class="value-col" style="vertical-align: top;">
                            <div style="font-weight: 700; color: #0f172a;">
                                {{ number_format($produksi->singkong_qty, 0, ',', '.') }} kg
                                <span style="font-size: 0.75rem; font-weight: 500; color: #64748b; margin-left: 0.25rem;">
                                    ({{ $isCampur ? 'Campur' : ($isKupas ? 'Singkong Kupas' : 'Singkong Kulit') }})
                                </span>
                            </div>
                            @if($isCampur)
                                <div style="font-size: 0.73rem; color: #64748b; margin-top: 2px;">
                                    Setara Kulit: {{ number_format($kltQtyHpp, 0, ',', '.') }} kg &bull; Setara Kupas: {{ number_format($kltQtyHpp > 0 ? ($kltQtyHpp * 0.711) : $kpsQtyHpp, 0, ',', '.') }} kg
                                </div>
                            @elseif($isKupas)
                                <div style="font-size: 0.73rem; color: #64748b; margin-top: 2px;">
                                    Setara Kulitan: {{ number_format($produksi->kulitan_qty ?: ($produksi->singkong_qty / 0.711), 0, ',', '.') }} kg (faktor 71,1%)
                                </div>
                            @endif
                        </td>
                    </tr>
                    @if($produksi->pemakaianBahan)
                    <tr>
                        <td class="label-col">Dokumen Bahan Baku (BPPB)</td>
                        <td class="value-col">
                            <div style="display: flex; align-items: center; gap: 0.35rem; flex-wrap: wrap;">
                                <a href="{{ route('gudang.pemakaian.show', $produksi->pakai_id) }}" style="color: #0284c7; font-weight: 700; text-decoration: none; display: inline-flex; align-items: center; gap: 0.3rem;" title="Lihat Dokumen Pengeluaran Gudang (BPPB)">
                                    <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                                    <span>{{ $produksi->pemakaianBahan->pakai_no }}</span>
                                </a>
                                @if($produksi->pemakaianBahan->tujuan_pemakaian)
                                    <span style="font-size: 0.75rem; color: #64748b;">({{ $produksi->pemakaianBahan->tujuan_pemakaian }})</span>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @endif
                    @php
                        $hppBerkoQty = (float) ($produksi->total_berko_qty ?: ($produksi->berko_ifl_qty + $produksi->berko_non_ifl_qty));
                        $hppLengketQty = (float) ($produksi->waste_lengket_qty ?? 0);
                    @endphp
                    @if($hppBerkoQty > 0 || $hppLengketQty > 0)
                    <tr>
                        <td class="label-col">Hasil Berko</td>
                        <td class="value-col">
                            <span style="font-weight: 700; color: #0f172a;">{{ number_format($hppBerkoQty, 2, ',', '.') }} kg</span>
                            @if($produksi->berko_persen > 0)
                                <span style="font-size: 0.75rem; color: #64748b; margin-left: 0.2rem;">({{ number_format($produksi->berko_persen, 1, ',', '.') }}%)</span>
                            @endif
                            @if($hppLengketQty > 0)
                                <span style="font-size: 0.75rem; color: #64748b; margin-left: 0.35rem;">&bull; Lengket: {{ number_format($hppLengketQty, 2, ',', '.') }} kg</span>
                            @endif
                        </td>
                    </tr>
                    @endif
                </table>
            </div>
        </div>

        {{-- PANEL 2: MANAJEMEN BATCH & GUDANG SIMPAN --}}
        <div class="card-enterprise" style="margin-bottom: 0;">
            <div class="card-enterprise-header">
                <div class="card-enterprise-title">
                    <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" style="color: #475569;"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/></svg>
                    <span>Identitas Batch &amp; Gudang</span>
                </div>
                <span class="badge-batch-pill">
                    {{ $produksi->batch_wip_no ?: $produksi->produksi_no }}
                </span>
            </div>
            <div style="padding: 1rem 1.25rem;">
                @php
                    $creatorName = is_numeric($produksi->created_by) ? (\App\Models\User::find($produksi->created_by)?->name ?? 'User #' . $produksi->created_by) : ($produksi->created_by ?: 'Admin Gudang');
                @endphp
                <table class="spec-table">
                    <tr>
                        <td class="label-col">No. Batch Persediaan</td>
                        <td class="value-col" style="font-family: monospace; font-weight: 700;">
                            @if(in_array($produksi->batch_wip_no, ['BELUM TERBIT', 'PENDING']))
                                <span style="background: #fffbeb; color: #b45309; border: 1px solid #fde68a; padding: 0.2rem 0.55rem; border-radius: 4px; font-size: 0.825rem; font-weight: 700;">
                                    BELUM TERBIT {{ $isIfm ? '(Buffer Stock IFM)' : '' }}
                                </span>
                            @else
                                <span style="color: #0f172a;">{{ $produksi->batch_wip_no ?: '-' }}</span>
                            @endif
                        </td>
                    </tr>
                    @if ($isIfm && (int)$produksi->qty_karton > 0 && $produksi->no_karton_awal && $produksi->no_karton_akhir)
                    <tr>
                        <td class="label-col">Rentang Seri Karton Box</td>
                        <td class="value-col">
                            <span style="font-family: monospace; font-weight: 700;">No. {{ str_pad($produksi->no_karton_awal, 4, '0', STR_PAD_LEFT) }} s/d {{ str_pad($produksi->no_karton_akhir, 4, '0', STR_PAD_LEFT) }} ({{ $produksi->qty_karton }} Box)</span>
                        </td>
                    </tr>
                    @else
                    <tr>
                        <td class="label-col">Bentuk Kemasan</td>
                        <td class="value-col">
                            <span style="color: #475569; font-weight: 600;">WIP Curah (Timbangan Fisik / KG)</span>
                        </td>
                    </tr>
                    @endif
                    <tr>
                        <td class="label-col">Estimasi Exp Date</td>
                        <td class="value-col" style="color: #0f172a; font-weight: 700;">
                            {{ $expDate }}
                        </td>
                    </tr>
                    <tr>
                        <td class="label-col">Gudang Penyimpanan</td>
                        <td class="value-col">{{ $produksi->gudang?->gudang_nm ?? 'Gudang Utama Pabrik' }}</td>
                    </tr>
                    <tr>
                        <td class="label-col">Alur Pengeluaran Stok</td>
                        <td class="value-col" style="color: #64748b; font-weight: 600;">
                            FIFO Persediaan (SO Toko)
                        </td>
                    </tr>
                    <tr>
                        <td class="label-col">Operator Pencatat</td>
                        <td class="value-col" style="font-weight: 600;">{{ $creatorName }}</td>
                    </tr>
                </table>
            </div>
        </div>
    </div>

    {{-- BARIS 3: TAB CONTAINER TERPADU (OUTPUT WIP | BIAYA HPP | AUDIT) --}}
    <div class="prod-tab-container">
        {{-- TAB NAVIGATION HEADER (NO-PRINT) --}}
        <div class="prod-tab-nav no-print">
            <button type="button" class="prod-tab-btn active" data-tab="output" onclick="switchProdTab('output', event)">
                <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 6l3 1m0 0l-3 9a5.002 5.002 0 006.001 0M6 7l3 9M6 7l6-2m6 2l3-1m-3 1l-3 9a5.002 5.002 0 006.001 0M18 7l3 9m-3-9l-6-2m0-2v2m0 16V5m0 16H9m3 0h3"/></svg>
                <span>Hasil Timbangan WIP</span>
                <span class="prod-tab-badge">{{ $produksi->outputs->count() }} Varian</span>
            </button>
            <button type="button" class="prod-tab-btn" data-tab="biaya" onclick="switchProdTab('biaya', event)">
                <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
                <span>Kalkulasi Biaya Manufaktur</span>
                <span class="prod-tab-badge">Rp {{ number_format($produksi->total_biaya_produksi, 0, ',', '.') }}</span>
            </button>
            @php
                $visibleAdjLogs = $produksi->visibleAdjustmentLogs();
                $visibleAdjCount = $visibleAdjLogs ? $visibleAdjLogs->count() : 0;
            @endphp
            <button type="button" class="prod-tab-btn" data-tab="audit" onclick="switchProdTab('audit', event)">
                <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                <span>Riwayat Adjustment &amp; Audit</span>
                <span class="prod-tab-badge">{{ $visibleAdjCount }} Revisi</span>
            </button>
        </div>

        {{-- TAB 1: HASIL OUTPUT WIP --}}
        <div id="pane-output" class="prod-tab-pane active">
            <div class="prod-tab-pane-header">
                <div class="prod-tab-pane-title">
                    <svg width="17" height="17" fill="none" stroke="currentColor" viewBox="0 0 24 24" style="color: #475569;"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 6l3 1m0 0l-3 9a5.002 5.002 0 006.001 0M6 7l3 9M6 7l6-2m6 2l3-1m-3 1l-3 9a5.002 5.002 0 006.001 0M18 7l3 9m-3-9l-6-2m0-2v2m0 16V5m0 16H9m3 0h3"/></svg>
                    <span>Rincian Hasil Timbangan Barang Jadi (WIP Output)</span>
                </div>
                <div style="display: flex; align-items: center; gap: 0.75rem;">
                    <span style="font-size: 0.775rem; color: #64748b; font-weight: 600;">
                        {{ $produksi->outputs->count() }} Varian Output Terdaftar
                    </span>
                    @if(Auth::user()?->canCreateProduksi())
                        <a href="{{ route('produksi.adjust', $produksi->produksi_id) }}" class="btn btn-sm btn-outline-secondary" style="font-size: 0.75rem; font-weight: 600; border-color: #cbd5e1; color: #334155; padding: 0.25rem 0.65rem;" title="Sesuaikan nilai HPP pecahan per barang">
                            <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                            <span>Adjustment HPP</span>
                        </a>
                    @endif
                </div>
            </div>

            <div style="overflow-x: auto;">
                <table class="table-enterprise">
                    <thead>
                        <tr>
                            <th style="width: 45px; text-align: center;">No</th>
                            <th style="width: 150px;">Kategori Output</th>
                            <th>Kode &amp; Nama Barang WIP</th>
                            <th style="width: 130px; text-align: center;">Batch Varian</th>
                            <th style="width: 130px; text-align: right;">Output (Kg)</th>
                            <th style="width: 95px; text-align: center;">Porsi (%)</th>
                            <th style="width: 150px; text-align: right;">HPP Satuan</th>
                            <th style="width: 160px; text-align: right;">Total Nilai (Rp)</th>
                        </tr>
                    </thead>
                    <tbody>
                        @php
                            $sortedOutputs = $produksi->outputs ? $produksi->outputs->sortBy(function($out) {
                                $bNm = strtoupper($out->barang?->barang_nm ?? '');
                                $bCd = strtoupper($out->barang?->barang_cd ?? '');
                                $kat = strtoupper($out->kategori_output ?? '');
                                
                                $isLengket = str_contains($bNm, 'LENGKET') || str_contains($bCd, 'LGT') || str_contains($kat, 'LGT') || str_contains($kat, 'LENGKET');
                                $isBerko = !$isLengket && (str_contains($bNm, 'BERKO') || str_contains($bCd, 'BRK') || str_contains($kat, 'BERKO') || str_contains($kat, 'BRK') || str_contains($kat, 'KW2'));
                                $isAfval = str_contains($bNm, 'AFVAL') || str_contains($bNm, 'REMAHAN') || str_contains($kat, 'AFVAL') || str_contains($bCd, 'AFV') || str_contains($kat, 'RMH');
                                $isUtama = !$isLengket && !$isBerko && !$isAfval;

                                $tier = 1;
                                if ($isBerko) $tier = 2;
                                elseif ($isLengket) $tier = 3;
                                elseif ($isAfval) $tier = 4;

                                return sprintf('%d_%010.2f', $tier, 1000000 - (float)$out->qty_kg);
                            })->values() : collect();

                            $fmtRpExact = fn(float $val): string => number_format($val, 2, ',', '.');
                            $sumOutputNilai = (float) $sortedOutputs->sum(fn($o) => (float) $o->total_nilai);
                        @endphp
                        @forelse ($sortedOutputs as $idx => $out)
                            @php
                                $bNm = strtoupper($out->barang?->barang_nm ?? '');
                                $bCd = strtoupper($out->barang?->barang_cd ?? '');
                                $kat = strtoupper($out->kategori_output ?? '');
                                
                                $isLengket = str_contains($bNm, 'LENGKET') || str_contains($bCd, 'LGT') || str_contains($kat, 'LGT') || str_contains($kat, 'LENGKET');
                                $isBerko = !$isLengket && (str_contains($bNm, 'BERKO') || str_contains($bCd, 'BRK') || str_contains($kat, 'BERKO') || str_contains($kat, 'BRK'));
                                $isAfval = str_contains($bNm, 'AFVAL') || str_contains($bNm, 'REMAHAN') || str_contains($kat, 'AFVAL') || str_contains($bCd, 'AFV');
                                $isUtama = !$isLengket && !$isBerko && !$isAfval;

                                $totalWip = (float) $produksi->total_wip_qty > 0 ? (float) $produksi->total_wip_qty : 1;
                                $rawPersen = ((float)$out->qty_kg / $totalWip) * 100;
                                $porsiPersenTampil = $rawPersen > 0 && $rawPersen < 0.05 
                                    ? number_format($rawPersen, 2, ',', '.') 
                                    : number_format($rawPersen, 1, ',', '.');
                            @endphp
                            <tr>
                                <td style="text-align: center; color: #94a3b8; font-weight: 700;">{{ $idx + 1 }}</td>
                                <td>
                                    @if($isUtama)
                                        <span style="display: inline-block; padding: 0.2rem 0.5rem; background: #f1f5f9; color: #1e293b; border: 1px solid #e2e8f0; border-radius: 4px; font-size: 0.725rem; font-weight: 600;">
                                            Produk Utama
                                        </span>
                                    @elseif($isBerko)
                                        <span style="display: inline-block; padding: 0.2rem 0.5rem; background: #f8fafc; color: #475569; border: 1px solid #e2e8f0; border-radius: 4px; font-size: 0.725rem; font-weight: 600;">
                                            KS Berko
                                        </span>
                                    @elseif($isLengket)
                                        <span style="display: inline-block; padding: 0.2rem 0.5rem; background: #f8fafc; color: #475569; border: 1px solid #e2e8f0; border-radius: 4px; font-size: 0.725rem; font-weight: 600;">
                                            KS Lengket
                                        </span>
                                    @else
                                        <span style="display: inline-block; padding: 0.2rem 0.5rem; background: #f8fafc; color: #64748b; border: 1px solid #e2e8f0; border-radius: 4px; font-size: 0.725rem; font-weight: 600;">
                                            Remahan / BS
                                        </span>
                                    @endif
                                </td>
                                <td>
                                    <strong style="color: #0f172a; font-family: monospace;">{{ $out->barang?->barang_cd ?? '-' }}</strong> &ndash; 
                                    <span style="font-weight: 600; color: #1e293b;">{{ $out->barang?->barang_nm ?? '-' }}</span>
                                </td>
                                <td style="font-family: monospace; font-weight: 600; text-align: center;">
                                    @if(in_array($out->batch_no, ['BELUM TERBIT', 'PENDING']))
                                        <span style="display: inline-block; padding: 0.15rem 0.5rem; background: #fffbeb; color: #b45309; border: 1px solid #fde68a; border-radius: 4px; font-size: 0.725rem; font-weight: 700;">BELUM TERBIT</span>
                                    @else
                                        <span style="color: #475569;">{{ $out->batch_no ?: '-' }}</span>
                                    @endif
                                </td>
                                <td style="text-align: right; font-weight: 700; color: #0f172a; font-variant-numeric: tabular-nums;">
                                    {{ number_format($out->qty_kg, 2, ',', '.') }} kg
                                </td>
                                <td style="text-align: center; font-weight: 600; color: #475569; font-variant-numeric: tabular-nums;">
                                    {{ $porsiPersenTampil }}%
                                </td>
                                <td style="text-align: right; font-family: monospace; font-weight: 700; color: #0f172a; font-variant-numeric: tabular-nums;">
                                    Rp {{ number_format($out->hpp_satuan, 2, ',', '.') }}
                                </td>
                                <td style="text-align: right; font-weight: 700; color: #0f172a; white-space: nowrap; font-variant-numeric: tabular-nums;">
                                    Rp {{ $fmtRpExact((float) $out->total_nilai) }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" style="text-align: center; padding: 2rem; color: #94a3b8;">
                                    Belum ada rincian output timbangan tersimpan.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                    <tfoot style="background: #f8fafc; font-weight: 700; border-top: 2px solid #cbd5e1;">
                        <tr>
                            <td colspan="4" style="padding: 0.75rem 1rem; text-align: right; font-size: 0.78rem; color: #475569; text-transform: uppercase; letter-spacing: 0.03em;">
                                TOTAL AKUMULASI HASIL:
                            </td>
                            <td style="padding: 0.75rem 1rem; text-align: right; color: #0f172a; font-size: 0.92rem; white-space: nowrap; font-variant-numeric: tabular-nums;">
                                {{ number_format($produksi->total_wip_qty, 2, ',', '.') }} kg
                            </td>
                            <td style="padding: 0.75rem 1rem; text-align: center; color: #475569; font-size: 0.85rem; white-space: nowrap; font-variant-numeric: tabular-nums;">
                                100.0%
                            </td>
                            <td style="padding: 0.75rem 1rem; text-align: right; color: #0f172a; font-size: 0.92rem; font-family: monospace; white-space: nowrap; font-variant-numeric: tabular-nums;">
                                Rp {{ number_format($produksi->hpp_per_kg, 2, ',', '.') }}
                            </td>
                            <td style="padding: 0.75rem 1rem; text-align: right; color: #0f172a; font-size: 0.95rem; white-space: nowrap; font-variant-numeric: tabular-nums;">
                                Rp {{ $fmtRpExact($sumOutputNilai > 0 ? $sumOutputNilai : (float) $produksi->total_biaya_produksi) }}
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>

        {{-- TAB 2: KALKULASI BIAYA HPP --}}
        <div id="pane-biaya" class="prod-tab-pane">
            <div class="prod-tab-pane-header">
                <div class="prod-tab-pane-title">
                    <svg width="17" height="17" fill="none" stroke="currentColor" viewBox="0 0 24 24" style="color: #0f172a;"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
                    <span>Kalkulasi Komponen Biaya Manufaktur</span>
                </div>
                <span style="font-size: 0.775rem; color: #64748b; font-weight: 600;">
                    Audit Akuntansi Biaya Manufaktur
                </span>
            </div>

            <div class="cost-summary-bar">
                <div class="cost-summary-pill">
                    <span class="cost-pill-label">Bahan Baku (Direct Material)</span>
                    <span class="cost-pill-val">Rp {{ number_format($subtotalBahan, 0, ',', '.') }}</span>
                </div>
                <div class="cost-summary-pill">
                    <span class="cost-pill-label">Kemasan &amp; Pembantu</span>
                    <span class="cost-pill-val">Rp {{ number_format($subtotalKemasan, 0, ',', '.') }}</span>
                </div>
                <div class="cost-summary-pill">
                    <span class="cost-pill-label">Energi &amp; Tenaga Kerja (BTKL)</span>
                    <span class="cost-pill-val">Rp {{ number_format($subtotalEnergiBtkl, 0, ',', '.') }}</span>
                </div>
            </div>

            <div class="cost-distribution-card">
                <div class="cost-distribution-header">
                    <span class="cost-dist-title">Distribusi Biaya Operasional per Kg WIP (HPP: Rp {{ number_format($produksi->hpp_per_kg, 2, ',', '.') }} / kg)</span>
                </div>
                <div class="cost-dist-bar-track" style="background: #f1f5f9;">
                    <div class="cost-dist-segment" style="width: {{ $pctBahan }}%; background: #059669; {{ $pctBahan > 0 ? 'min-width: 6px;' : '' }}" title="Bahan Baku: {{ number_format($pctBahan, 1) }}%"></div>
                    <div class="cost-dist-segment" style="width: {{ $pctKemasan }}%; background: #0284c7; {{ $pctKemasan > 0 ? 'min-width: 6px;' : '' }}" title="Kemasan: {{ number_format($pctKemasan, 1) }}%"></div>
                    <div class="cost-dist-segment" style="width: {{ $pctEnergiBtkl }}%; background: #d97706; {{ $pctEnergiBtkl > 0 ? 'min-width: 6px;' : '' }}" title="Energi & BTKL: {{ number_format($pctEnergiBtkl, 1) }}%"></div>
                </div>
                <div class="cost-dist-legend-grid">
                    <div class="cost-legend-item">
                        <span class="cost-legend-dot" style="background: #059669;"></span>
                        <div>
                            <span class="cost-legend-label">Bahan Baku Langsung</span>
                            <div class="cost-legend-value">
                                Rp {{ number_format($totWip > 0 ? $subtotalBahan / $totWip : 0, 2, ',', '.') }}/kg 
                                <span class="cost-legend-pct">({{ number_format($pctBahan, 1) }}%)</span>
                            </div>
                        </div>
                    </div>
                    <div class="cost-legend-item">
                        <span class="cost-legend-dot" style="background: #0284c7;"></span>
                        <div>
                            <span class="cost-legend-label">Material Kemasan</span>
                            <div class="cost-legend-value">
                                Rp {{ number_format($totWip > 0 ? $subtotalKemasan / $totWip : 0, 2, ',', '.') }}/kg 
                                <span class="cost-legend-pct">({{ number_format($pctKemasan, 1) }}%)</span>
                            </div>
                        </div>
                    </div>
                    <div class="cost-legend-item">
                        <span class="cost-legend-dot" style="background: #d97706;"></span>
                        <div>
                            <span class="cost-legend-label">Energi &amp; Upah BTKL</span>
                            <div class="cost-legend-value">
                                Rp {{ number_format($totWip > 0 ? $subtotalEnergiBtkl / $totWip : 0, 2, ',', '.') }}/kg 
                                <span class="cost-legend-pct">({{ number_format($pctEnergiBtkl, 1) }}%)</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            @php $costRowNo = 0; @endphp
            <div style="border: 1px solid #cbd5e1; border-radius: 8px; background: #ffffff; overflow: hidden; box-shadow: 0 1px 3px rgba(0,0,0,0.03); margin-top: 1rem;">
                <div style="overflow-x: auto;">
                    <table style="width: 100%; border-collapse: collapse; font-size: 0.85rem; table-layout: fixed;">
                        <thead>
                            <tr style="background: #f1f5f9; border-bottom: 2px solid #cbd5e1; color: #1e293b; font-weight: 700; font-size: 0.775rem; text-transform: uppercase; letter-spacing: 0.03em;">
                                <th style="padding: 0.75rem 0.5rem; width: 5%; text-align: center; border-right: 1px solid #cbd5e1;">No</th>
                                <th style="padding: 0.75rem 0.85rem; width: 30%; text-align: left; border-right: 1px solid #cbd5e1;">Komponen Biaya Manufaktur</th>
                                <th style="padding: 0.75rem 0.85rem; width: 31%; text-align: left; border-right: 1px solid #cbd5e1;">Rincian Fisik / Parameter Kuantitas</th>
                                <th style="padding: 0.75rem 0.85rem; width: 17%; text-align: right; border-right: 1px solid #cbd5e1;">Tarif / Harga Satuan</th>
                                <th style="padding: 0.75rem 0.85rem; width: 17%; text-align: right;">Subtotal Biaya (Rp)</th>
                            </tr>
                        </thead>
                        <tbody>
                            {{-- A. BAHAN BAKU LANGSUNG --}}
                            <tr style="background: #f8fafc; border-top: 1px solid #cbd5e1; border-bottom: 1px solid #cbd5e1;">
                                <td colspan="5" style="padding: 0.55rem 0.85rem; font-weight: 800; font-size: 0.8rem; color: #0f172a; letter-spacing: 0.03em;">
                                    A. BAHAN BAKU LANGSUNG (DIRECT MATERIALS)
                                </td>
                            </tr>
                            <tr style="border-bottom: 1px solid #e2e8f0;">
                                <td style="text-align: center; color: #64748b; font-weight: 600; border-right: 1px solid #e2e8f0; padding: 0.65rem 0.5rem;">{{ ++$costRowNo }}</td>
                                <td style="font-weight: 600; color: #0f172a; border-right: 1px solid #e2e8f0; padding: 0.65rem 0.85rem;">
                                    <span>Singkong Mentah</span>
                                    @if(!empty($produksi->bahan_baku_batch_map['singkong']))
                                        <span style="display: inline-block; font-size: 0.68rem; font-family: ui-monospace, monospace; font-weight: 600; color: #334155; background: #f1f5f9; border: 1px solid #cbd5e1; padding: 0.1rem 0.4rem; border-radius: 4px; margin-left: 0.35rem; vertical-align: middle;">Batch: {{ implode(', ', $produksi->bahan_baku_batch_map['singkong']) }}</span>
                                    @endif
                                    @if(!empty($gradeGroups))
                                        @if($isCampuran)
                                            <span style="display: inline-block; background: #f1f5f9; color: #0f172a; border: 1px solid #cbd5e1; font-size: 0.675rem; font-weight: 700; padding: 0.1rem 0.4rem; border-radius: 4px; vertical-align: middle; margin-left: 0.3rem;">CAMPURAN</span>
                                        @else
                                            @foreach($gradeGroups as $gName => $gQty)
                                                <span style="display: inline-block; background: #f8fafc; color: #334155; border: 1px solid #cbd5e1; font-size: 0.68rem; font-weight: 600; padding: 0.1rem 0.4rem; border-radius: 4px; vertical-align: middle; margin-left: 0.3rem;">{{ $gName }}</span>
                                            @endforeach
                                        @endif
                                    @endif
                                </td>
                                <td style="border-right: 1px solid #e2e8f0; padding: 0.65rem 0.85rem;">
                                    <div>{{ number_format($produksi->singkong_qty, 0, ',', '.') }} kg (Input Bahan Utama)</div>
                                    @if(!empty($gradeGroups) && $isCampuran)
                                        <div style="font-size: 0.725rem; color: #64748b; margin-top: 0.2rem; display: flex; gap: 0.5rem; flex-wrap: wrap;">
                                            @foreach($gradeGroups as $gName => $gQty)
                                                <span style="background: #f1f5f9; color: #334155; border: 1px solid #cbd5e1; padding: 0.05rem 0.35rem; border-radius: 3px; font-weight: 600;">
                                                    {{ $gName }}: {{ number_format($gQty, 0, ',', '.') }} kg
                                                </span>
                                            @endforeach
                                        </div>
                                    @endif
                                </td>
                                <td style="text-align: right; border-right: 1px solid #e2e8f0; padding: 0.65rem 0.85rem; color: #475569; font-variant-numeric: tabular-nums;">
                                    {{ $produksi->singkong_qty > 0 ? 'Rp ' . number_format($produksi->singkong_nilai / $produksi->singkong_qty, 0, ',', '.') . ' / kg' : '-' }}
                                </td>
                                <td style="text-align: right; font-weight: 700; color: #0f172a; padding: 0.65rem 0.85rem; font-variant-numeric: tabular-nums;">
                                    Rp {{ number_format($produksi->singkong_nilai, 0, ',', '.') }}
                                </td>
                            </tr>
                            @if($dispMinyakSawitQty > 0 || (float) $produksi->minyak_nilai > 0)
                            <tr style="border-bottom: 1px solid #e2e8f0;">
                                <td style="text-align: center; color: #64748b; font-weight: 600; border-right: 1px solid #e2e8f0; padding: 0.65rem 0.5rem;">{{ ++$costRowNo }}</td>
                                <td style="font-weight: 600; color: #0f172a; border-right: 1px solid #e2e8f0; padding: 0.65rem 0.85rem;">
                                    <span>Minyak Goreng Sawit</span>
                                    @if(!empty($produksi->bahan_baku_batch_map['minyak']))
                                        <span style="display: inline-block; font-size: 0.68rem; font-family: ui-monospace, monospace; font-weight: 600; color: #334155; background: #f1f5f9; border: 1px solid #cbd5e1; padding: 0.1rem 0.4rem; border-radius: 4px; margin-left: 0.35rem; vertical-align: middle;">Batch: {{ implode(', ', $produksi->bahan_baku_batch_map['minyak']) }}</span>
                                    @endif
                                </td>
                                <td style="border-right: 1px solid #e2e8f0; padding: 0.65rem 0.85rem;">
                                    @if($dispMinyakSawitQty > 0)
                                        {{ number_format($dispMinyakSawitQty, 1, ',', '.') }} kg
                                        @if($dispMinyakRasio > 0)
                                            <span style="font-size: 0.725rem; color: #64748b; margin-left: 0.35rem; font-weight: 600;">(Rasio: {{ number_format($dispMinyakRasio, 2, ',', '.') }}%)</span>
                                        @endif
                                    @else
                                        <span style="color: #64748b;">Sesuai BPPB</span>
                                    @endif
                                </td>
                                <td style="text-align: right; border-right: 1px solid #e2e8f0; padding: 0.65rem 0.85rem; color: #475569; font-variant-numeric: tabular-nums;">
                                    {{ $dispMinyakSawitQty > 0 ? 'Rp ' . number_format($produksi->minyak_nilai / $dispMinyakSawitQty, 0, ',', '.') . ' / kg' : '-' }}
                                </td>
                                <td style="text-align: right; font-weight: 700; color: #0f172a; padding: 0.65rem 0.85rem; font-variant-numeric: tabular-nums;">
                                    Rp {{ number_format($produksi->minyak_nilai, 0, ',', '.') }}
                                </td>
                            </tr>
                            @endif
                            @if($dispMinyakKelapaQty > 0)
                            <tr style="border-bottom: 1px solid #e2e8f0;">
                                <td style="text-align: center; color: #64748b; font-weight: 600; border-right: 1px solid #e2e8f0; padding: 0.65rem 0.5rem;">{{ ++$costRowNo }}</td>
                                <td style="font-weight: 600; color: #0f172a; border-right: 1px solid #e2e8f0; padding: 0.65rem 0.85rem;">Minyak Goreng Kelapa (Barco)</td>
                                <td style="border-right: 1px solid #e2e8f0; padding: 0.65rem 0.85rem;">{{ number_format($dispMinyakKelapaQty, 1, ',', '.') }} kg</td>
                                <td style="text-align: right; border-right: 1px solid #e2e8f0; padding: 0.65rem 0.85rem; color: #475569;">-</td>
                                <td style="text-align: right; font-weight: 700; color: #0f172a; padding: 0.65rem 0.85rem;">-</td>
                            </tr>
                            @endif
                            @if((float) $produksi->bumbu_nilai > 0 || (float) ($produksi->bumbu_qty ?? 0) > 0)
                            <tr style="border-bottom: 1px solid #e2e8f0;">
                                <td style="text-align: center; color: #64748b; font-weight: 600; border-right: 1px solid #e2e8f0; padding: 0.65rem 0.5rem;">{{ ++$costRowNo }}</td>
                                <td style="font-weight: 600; color: #0f172a; border-right: 1px solid #e2e8f0; padding: 0.65rem 0.85rem;">
                                    <span>Bumbu &amp; Perenyah</span>
                                    @if(!empty($produksi->bahan_baku_batch_map['bumbu']))
                                        <span style="display: inline-block; font-size: 0.68rem; font-family: ui-monospace, monospace; font-weight: 600; color: #334155; background: #f1f5f9; border: 1px solid #cbd5e1; padding: 0.1rem 0.4rem; border-radius: 4px; margin-left: 0.35rem; vertical-align: middle;">Batch: {{ implode(', ', $produksi->bahan_baku_batch_map['bumbu']) }}</span>
                                    @endif
                                </td>
                                <td style="border-right: 1px solid #e2e8f0; padding: 0.65rem 0.85rem;">
                                    Garam, bumbu racik &amp; bahan perenyah {{ (float) ($produksi->bumbu_qty ?? 0) > 0 ? '(' . number_format($produksi->bumbu_qty, 1, ',', '.') . ' kg)' : '' }}
                                </td>
                                <td style="text-align: right; border-right: 1px solid #e2e8f0; padding: 0.65rem 0.85rem; color: #64748b; font-size: 0.775rem;">
                                    {{ (float) ($produksi->bumbu_qty ?? 0) > 0 ? 'Rp ' . number_format($produksi->bumbu_nilai / $produksi->bumbu_qty, 0, ',', '.') . ' / kg' : 'Sesuai BPPB' }}
                                </td>
                                <td style="text-align: right; font-weight: 700; color: #0f172a; padding: 0.65rem 0.85rem; font-variant-numeric: tabular-nums;">
                                    Rp {{ number_format($produksi->bumbu_nilai, 0, ',', '.') }}
                                </td>
                            </tr>
                            @endif
                            <tr style="background: #f8fafc; font-weight: 700; border-top: 1px solid #cbd5e1; border-bottom: 1px solid #cbd5e1;">
                                <td colspan="4" style="text-align: right; padding: 0.65rem 0.85rem; color: #047857; font-size: 0.8rem; letter-spacing: 0.02em; border-right: 1px solid #e2e8f0;">
                                    SUBTOTAL BAHAN BAKU LANGSUNG:
                                </td>
                                <td style="text-align: right; padding: 0.65rem 0.85rem; color: #047857; font-weight: 800; font-variant-numeric: tabular-nums;">
                                    Rp {{ number_format($subtotalBahan, 0, ',', '.') }}
                                </td>
                            </tr>

                            {{-- B. BIAYA KEMASAN & MATERIAL PACKING --}}
                            <tr style="background: #f8fafc; border-top: 1px solid #cbd5e1; border-bottom: 1px solid #cbd5e1;">
                                <td colspan="5" style="padding: 0.55rem 0.85rem; font-weight: 800; font-size: 0.8rem; color: #0f172a; letter-spacing: 0.03em;">
                                    B. BIAYA KEMASAN &amp; MATERIAL PACKING (PACKAGING MATERIALS)
                                </td>
                            </tr>
                            @php $kemasanShownCount = 0; @endphp
                            @if((float) ($produksi->karton_baru_nilai ?? 0) > 0 || (float) ($produksi->karton_baru_qty ?? 0) > 0)
                            @php $kemasanShownCount++; @endphp
                            <tr style="border-bottom: 1px solid #e2e8f0;">
                                <td style="text-align: center; color: #64748b; font-weight: 600; border-right: 1px solid #e2e8f0; padding: 0.65rem 0.5rem;">{{ ++$costRowNo }}</td>
                                <td style="font-weight: 600; color: #0f172a; border-right: 1px solid #e2e8f0; padding: 0.65rem 0.85rem;">
                                    <span>{{ $isIfm ? 'Karton Baru IFM' : 'Karton Baru' }}</span>
                                    @if(!empty($produksi->bahan_baku_batch_map['karton_baru']))
                                        <span style="display: inline-block; font-size: 0.68rem; font-family: ui-monospace, monospace; font-weight: 600; color: #334155; background: #f1f5f9; border: 1px solid #cbd5e1; padding: 0.1rem 0.4rem; border-radius: 4px; margin-left: 0.35rem; vertical-align: middle;">Batch: {{ implode(', ', $produksi->bahan_baku_batch_map['karton_baru']) }}</span>
                                    @endif
                                </td>
                                <td style="border-right: 1px solid #e2e8f0; padding: 0.65rem 0.85rem;">
                                    {{ $isIfm ? 'Kemasan karton baru box luar (Tarif 1/5 Siklus)' : 'Kemasan karton baru' }} {{ (float) ($produksi->karton_baru_qty ?? 0) > 0 ? '(' . number_format($produksi->karton_baru_qty, 0, ',', '.') . ' Pcs)' : '' }}
                                </td>
                                <td style="text-align: right; border-right: 1px solid #e2e8f0; padding: 0.65rem 0.85rem; color: #475569; font-variant-numeric: tabular-nums;">
                                    {{ ((float)($produksi->karton_baru_qty ?? 0) > 0 && $produksi->karton_baru_nilai > 0) ? 'Rp ' . number_format($produksi->karton_baru_nilai / $produksi->karton_baru_qty, 0, ',', '.') : '-' }}
                                </td>
                                <td style="text-align: right; font-weight: 700; color: #0f172a; padding: 0.65rem 0.85rem; font-variant-numeric: tabular-nums;">
                                    Rp {{ number_format($produksi->karton_baru_nilai, 0, ',', '.') }}
                                </td>
                            </tr>
                            @endif
                            @if((float) ($produksi->karton_bekas_nilai ?? 0) > 0 || (float) ($produksi->karton_bekas_qty ?? 0) > 0)
                            @php $kemasanShownCount++; @endphp
                            <tr style="border-bottom: 1px solid #e2e8f0;">
                                <td style="text-align: center; color: #64748b; font-weight: 600; border-right: 1px solid #e2e8f0; padding: 0.65rem 0.5rem;">{{ ++$costRowNo }}</td>
                                <td style="font-weight: 600; color: #0f172a; border-right: 1px solid #e2e8f0; padding: 0.65rem 0.85rem;">
                                    <span>{{ $isIfm ? 'Karton Puteran IFM' : 'Karton Reject / Rusak (Ex-IFM)' }}</span>
                                    @if(!empty($produksi->bahan_baku_batch_map['karton_bekas']))
                                        <span style="display: inline-block; font-size: 0.68rem; font-family: ui-monospace, monospace; font-weight: 600; color: #334155; background: #f1f5f9; border: 1px solid #cbd5e1; padding: 0.1rem 0.4rem; border-radius: 4px; margin-left: 0.35rem; vertical-align: middle;">Batch: {{ implode(', ', $produksi->bahan_baku_batch_map['karton_bekas']) }}</span>
                                    @endif
                                </td>
                                <td style="border-right: 1px solid #e2e8f0; padding: 0.65rem 0.85rem;">
                                    {{ $isIfm ? 'Kemasan karton sirkular (Tarif 1/5 siklus pemakaian)' : 'Karton daur ulang sirkulasi IFM dialihkan ke lini manual' }} {{ (float) ($produksi->karton_bekas_qty ?? 0) > 0 ? '(' . number_format($produksi->karton_bekas_qty, 0, ',', '.') . ' Pcs)' : '' }}
                                </td>
                                <td style="text-align: right; border-right: 1px solid #e2e8f0; padding: 0.65rem 0.85rem; color: #475569;">
                                    Rp 0
                                </td>
                                <td style="text-align: right; font-weight: 700; color: #0f172a; padding: 0.65rem 0.85rem; font-variant-numeric: tabular-nums;">
                                    Rp {{ number_format($produksi->karton_bekas_nilai, 0, ',', '.') }}
                                </td>
                            </tr>
                            @endif
                            @if((float) ($produksi->plastik_hd_nilai ?? 0) > 0 || $dispPlastikHdQty > 0)
                            @php $kemasanShownCount++; @endphp
                            <tr style="border-bottom: 1px solid #e2e8f0;">
                                <td style="text-align: center; color: #64748b; font-weight: 600; border-right: 1px solid #e2e8f0; padding: 0.65rem 0.5rem;">{{ ++$costRowNo }}</td>
                                <td style="font-weight: 600; color: #0f172a; border-right: 1px solid #e2e8f0; padding: 0.65rem 0.85rem;">
                                    <span>Plastik HD 90x100</span>
                                    @if(!empty($produksi->bahan_baku_batch_map['plastik_hd']))
                                        <span style="display: inline-block; font-size: 0.68rem; font-family: ui-monospace, monospace; font-weight: 600; color: #334155; background: #f1f5f9; border: 1px solid #cbd5e1; padding: 0.1rem 0.4rem; border-radius: 4px; margin-left: 0.35rem; vertical-align: middle;">Batch: {{ implode(', ', $produksi->bahan_baku_batch_map['plastik_hd']) }}</span>
                                    @endif
                                </td>
                                <td style="border-right: 1px solid #e2e8f0; padding: 0.65rem 0.85rem;">
                                    Plastik inner pelindung karton {{ $dispPlastikHdQty > 0 ? '(' . number_format($dispPlastikHdQty, 0, ',', '.') . ' ' . $dispPlastikHdUnit . ')' : '' }}
                                </td>
                                <td style="text-align: right; border-right: 1px solid #e2e8f0; padding: 0.65rem 0.85rem; color: #475569; font-variant-numeric: tabular-nums;">
                                    {{ ($dispPlastikHdQty > 0 && $produksi->plastik_hd_nilai > 0) ? 'Rp ' . number_format($produksi->plastik_hd_nilai / $dispPlastikHdQty, 0, ',', '.') : '-' }}
                                </td>
                                <td style="text-align: right; font-weight: 700; color: #0f172a; padding: 0.65rem 0.85rem; font-variant-numeric: tabular-nums;">
                                    Rp {{ number_format($produksi->plastik_hd_nilai, 0, ',', '.') }}
                                </td>
                            </tr>
                            @endif
                            @php
                                $lakbanLots = array_unique(array_merge($produksi->bahan_baku_batch_map['lakban_besar'] ?? [], $produksi->bahan_baku_batch_map['lakban_kecil'] ?? []));
                                $totLakbanNilai = $produksi->lakban_besar_nilai + $produksi->lakban_kecil_nilai;
                            @endphp
                            @if($totLakbanNilai > 0 || (float)($produksi->lakban_besar_qty ?? 0) > 0)
                            @php $kemasanShownCount++; @endphp
                            <tr style="border-bottom: 1px solid #e2e8f0;">
                                <td style="text-align: center; color: #64748b; font-weight: 600; border-right: 1px solid #e2e8f0; padding: 0.65rem 0.5rem;">{{ ++$costRowNo }}</td>
                                <td style="font-weight: 600; color: #0f172a; border-right: 1px solid #e2e8f0; padding: 0.65rem 0.85rem;">
                                    <span>Lakban Besar &amp; Kecil</span>
                                    @if(!empty($lakbanLots))
                                        <span style="display: inline-block; font-size: 0.68rem; font-family: ui-monospace, monospace; font-weight: 600; color: #334155; background: #f1f5f9; border: 1px solid #cbd5e1; padding: 0.1rem 0.4rem; border-radius: 4px; margin-left: 0.35rem; vertical-align: middle;">Batch: {{ implode(', ', $lakbanLots) }}</span>
                                    @endif
                                </td>
                                <td style="border-right: 1px solid #e2e8f0; padding: 0.65rem 0.85rem;">Isolasi perekat penutup karton</td>
                                <td style="text-align: right; border-right: 1px solid #e2e8f0; padding: 0.65rem 0.85rem; color: #475569;">-</td>
                                <td style="text-align: right; font-weight: 700; color: #0f172a; padding: 0.65rem 0.85rem; font-variant-numeric: tabular-nums;">Rp {{ number_format($totLakbanNilai, 0, ',', '.') }}</td>
                            </tr>
                            @endif
                            @if((float)($produksi->tali_rafia_nilai ?? 0) > 0 || (float)($produksi->tali_rafia_qty ?? 0) > 0)
                            @php $kemasanShownCount++; @endphp
                            <tr style="border-bottom: 1px solid #e2e8f0;">
                                <td style="text-align: center; color: #64748b; font-weight: 600; border-right: 1px solid #e2e8f0; padding: 0.65rem 0.5rem;">{{ ++$costRowNo }}</td>
                                <td style="font-weight: 600; color: #0f172a; border-right: 1px solid #e2e8f0; padding: 0.65rem 0.85rem;">
                                    <span>Tali Rafia</span>
                                    @if(!empty($produksi->bahan_baku_batch_map['tali_rafia']))
                                        <span style="display: inline-block; font-size: 0.68rem; font-family: ui-monospace, monospace; font-weight: 600; color: #334155; background: #f1f5f9; border: 1px solid #cbd5e1; padding: 0.1rem 0.4rem; border-radius: 4px; margin-left: 0.35rem; vertical-align: middle;">Batch: {{ implode(', ', $produksi->bahan_baku_batch_map['tali_rafia']) }}</span>
                                    @endif
                                </td>
                                <td style="border-right: 1px solid #e2e8f0; padding: 0.65rem 0.85rem;">Pengikat packing karton</td>
                                <td style="text-align: right; border-right: 1px solid #e2e8f0; padding: 0.65rem 0.85rem; color: #475569;">-</td>
                                <td style="text-align: right; font-weight: 700; color: #0f172a; padding: 0.65rem 0.85rem; font-variant-numeric: tabular-nums;">Rp {{ number_format($produksi->tali_rafia_nilai, 0, ',', '.') }}</td>
                            </tr>
                            @endif
                            @if($kemasanShownCount === 0)
                            <tr style="border-bottom: 1px solid #e2e8f0;">
                                <td colspan="5" style="padding: 0.65rem 0.85rem; color: #94a3b8; font-style: italic; font-size: 0.8rem;">Tidak ada pemakaian material kemasan pada shift ini.</td>
                            </tr>
                            @endif
                            <tr style="background: #f8fafc; font-weight: 700; border-top: 1px solid #cbd5e1; border-bottom: 1px solid #cbd5e1;">
                                <td colspan="4" style="text-align: right; padding: 0.65rem 0.85rem; color: #0369a1; font-size: 0.8rem; letter-spacing: 0.02em; border-right: 1px solid #e2e8f0;">
                                    SUBTOTAL BIAYA KEMASAN:
                                </td>
                                <td style="text-align: right; padding: 0.65rem 0.85rem; color: #0369a1; font-weight: 800; font-variant-numeric: tabular-nums;">
                                    Rp {{ number_format($subtotalKemasan, 0, ',', '.') }}
                                </td>
                            </tr>

                            {{-- C. ENERGI & BIAYA TENAGA KERJA LANGSUNG (BTKL) --}}
                            <tr style="background: #f8fafc; border-top: 1px solid #cbd5e1; border-bottom: 1px solid #cbd5e1;">
                                <td colspan="5" style="padding: 0.55rem 0.85rem; font-weight: 800; font-size: 0.8rem; color: #0f172a; letter-spacing: 0.03em;">
                                    C. ENERGI &amp; BIAYA TENAGA KERJA LANGSUNG (BTKL)
                                </td>
                            </tr>
                            <tr style="border-bottom: 1px solid #e2e8f0;">
                                <td style="text-align: center; color: #64748b; font-weight: 600; border-right: 1px solid #e2e8f0; padding: 0.65rem 0.5rem;">{{ ++$costRowNo }}</td>
                                <td style="font-weight: 600; color: #0f172a; border-right: 1px solid #e2e8f0; padding: 0.65rem 0.85rem;">
                                    Gas Alam (CNG)
                                </td>
                                <td style="border-right: 1px solid #e2e8f0; padding: 0.65rem 0.85rem;">
                                    <div><strong>{{ number_format($produksi->cng_mmbtu, 3, ',', '.') }} MMBTU</strong> <span style="color: #64748b;">(Volume: {{ number_format($dispCngNm3, 1, ',', '.') }} Nm³)</span></div>
                                    @if(($produksi->cng_kurs_jisdor ?? 0) > 0 || ($produksi->cng_tarif_usd ?? 0) > 0)
                                        <div style="font-size: 0.72rem; color: #64748b; margin-top: 0.25rem; display: flex; align-items: center; gap: 0.4rem; flex-wrap: wrap;">
                                            @if(($produksi->cng_tarif_usd ?? 0) > 0)
                                                <span style="background: #f8fafc; color: #334155; padding: 0.1rem 0.4rem; border-radius: 4px; border: 1px solid #e2e8f0;">Kontrak: ${{ number_format($produksi->cng_tarif_usd, 2, ',', '.') }}/MMBTU</span>
                                            @endif
                                            @if(($produksi->cng_kurs_jisdor ?? 0) > 0)
                                                <span style="background: #f8fafc; color: #334155; padding: 0.1rem 0.4rem; border-radius: 4px; border: 1px solid #e2e8f0; font-weight: 600;">JISDOR: Rp {{ number_format($produksi->cng_kurs_jisdor, 0, ',', '.') }}/$</span>
                                            @endif
                                        </div>
                                    @endif
                                </td>
                                <td style="text-align: right; border-right: 1px solid #e2e8f0; padding: 0.65rem 0.85rem; color: #475569; font-variant-numeric: tabular-nums;">
                                    Rp {{ number_format($produksi->cng_tarif, 0, ',', '.') }} / MMBTU
                                </td>
                                <td style="text-align: right; font-weight: 700; color: #0f172a; padding: 0.65rem 0.85rem; font-variant-numeric: tabular-nums;">
                                    Rp {{ number_format($produksi->cng_nilai, 0, ',', '.') }}
                                </td>
                            </tr>
                            <tr style="border-bottom: 1px solid #e2e8f0;">
                                <td style="text-align: center; color: #64748b; font-weight: 600; border-right: 1px solid #e2e8f0; padding: 0.65rem 0.5rem;">{{ ++$costRowNo }}</td>
                                <td style="font-weight: 600; color: #0f172a; border-right: 1px solid #e2e8f0; padding: 0.65rem 0.85rem;">
                                    Upah Tenaga Kerja Langsung (BTKL)
                                </td>
                                <td style="border-right: 1px solid #e2e8f0; padding: 0.65rem 0.85rem;">
                                    Tenaga Kerja Hadir: {{ $produksi->tk_jumlah_org ?? ($produksi->tk_langsung_org + $produksi->tk_tidak_langsung_org + $produksi->tk_training_org) }} Orang Regu Shift
                                </td>
                                <td style="text-align: right; border-right: 1px solid #e2e8f0; padding: 0.65rem 0.85rem; color: #475569; font-variant-numeric: tabular-nums;">
                                    {{ ($produksi->tk_jumlah_org > 0 && $produksi->tk_total_nilai > 0) ? 'Rp ' . number_format($produksi->tk_total_nilai / $produksi->tk_jumlah_org, 0, ',', '.') . ' / org' : '-' }}
                                </td>
                                <td style="text-align: right; font-weight: 700; color: #0f172a; padding: 0.65rem 0.85rem; font-variant-numeric: tabular-nums;">
                                    Rp {{ number_format($produksi->tk_total_nilai, 0, ',', '.') }}
                                </td>
                            </tr>
                            <tr style="background: #f8fafc; font-weight: 700; border-top: 1px solid #cbd5e1; border-bottom: 1px solid #cbd5e1;">
                                <td colspan="4" style="text-align: right; padding: 0.65rem 0.85rem; color: #b45309; font-size: 0.8rem; letter-spacing: 0.02em; border-right: 1px solid #e2e8f0;">
                                    SUBTOTAL ENERGI &amp; UPAH BTKL:
                                </td>
                                <td style="text-align: right; padding: 0.65rem 0.85rem; color: #b45309; font-weight: 800; font-variant-numeric: tabular-nums;">
                                    Rp {{ number_format($subtotalEnergiBtkl, 0, ',', '.') }}
                                </td>
                            </tr>
                        </tbody>
                        <tfoot style="background: #f1f5f9; border-top: 2px solid #0f172a; border-bottom: 2px solid #0f172a;">
                            <tr>
                                <td colspan="4" style="text-align: right; padding: 0.85rem 1rem; color: #0f172a; font-weight: 800; font-size: 0.875rem; text-transform: uppercase; letter-spacing: 0.04em; border-right: 1px solid #cbd5e1;">
                                    TOTAL BIAYA PRODUKSI HARIAN:
                                </td>
                                <td style="text-align: right; padding: 0.85rem 1rem; color: #0f172a; font-weight: 800; font-size: 1.05rem; font-variant-numeric: tabular-nums;">
                                    Rp {{ number_format($produksi->total_biaya_produksi, 0, ',', '.') }}
                                </td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>

        {{-- TAB 3: RIWAYAT ADJUSTMENT & AUDIT TRAIL --}}
        <div id="pane-audit" class="prod-tab-pane">
            <div class="prod-tab-pane-header">
                <div class="prod-tab-pane-title">
                    <svg width="17" height="17" fill="none" stroke="currentColor" viewBox="0 0 24 24" style="color: #0f172a;"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <span>Riwayat Adjustment &amp; Audit Trail HPP</span>
                    <span class="badge-version" style="background: #f1f5f9; color: #0f172a; border: 1px solid #cbd5e1;">
                        {{ $visibleAdjCount }} Revisi
                    </span>
                    <span style="font-size: 0.72rem; font-weight: 600; color: #334155; background: #f8fafc; border: 1px solid #cbd5e1; padding: 0.15rem 0.5rem; border-radius: 4px; font-family: ui-monospace, monospace;">
                        Batch WIP: {{ $produksi->batch_wip_no ?: Carbon\Carbon::parse($produksi->produksi_tgl)->format('d m Y') }}
                    </span>
                    @if($produksi->pemakaianBahan)
                        <span style="font-size: 0.72rem; font-weight: 600; color: #334155; background: #f8fafc; border: 1px solid #cbd5e1; padding: 0.15rem 0.5rem; border-radius: 4px; font-family: ui-monospace, monospace;">
                            BPPB: {{ $produksi->pemakaianBahan->pakai_no }}
                        </span>
                    @endif
                </div>
                <div class="audit-pane-header-actions">
                    <span class="audit-pane-header-hint">
                        Catatan audit revisi nilai kalkulasi biaya produksi harian
                    </span>
                    @if($visibleAdjCount > 0 && Auth::user()?->canCreateProduksi())
                        @php
                            $canRestoreHpp = !empty($restoreInitialInfo['can_restore']);
                            $restoreEntCd = \App\Models\MasterData\MstGudang::resolveRecordFilterCode($produksi->lokasi_pabrik, $produksi->gudang);
                            $restoreMetaStr = implode(' • ', array_filter([
                                $restoreEntCd,
                                $produksi->produksi_tgl ? Carbon\Carbon::parse($produksi->produksi_tgl)->format('d/m/Y') : '',
                                $produksi->shift_cd ? 'Shift ' . $produksi->shift_cd : '',
                            ]));
                            $restoreCurrBiaya = 'Rp ' . number_format((float) ($restoreInitialInfo['current_total_biaya'] ?? $produksi->total_biaya_produksi), 0, ',', '.');
                            $restoreBaseBiaya = 'Rp ' . number_format((float) ($restoreInitialInfo['baseline_total_biaya'] ?? 0), 0, ',', '.');
                            $restoreCurrHpp = 'Rp ' . number_format((float) ($restoreInitialInfo['current_hpp_per_kg'] ?? $produksi->hpp_per_kg), 2, ',', '.');
                            $restoreBaseHpp = 'Rp ' . number_format((float) ($restoreInitialInfo['baseline_hpp_per_kg'] ?? 0), 2, ',', '.');
                        @endphp
                        @if($canRestoreHpp)
                            <button type="button"
                                    class="btn-audit-restore no-print"
                                    data-restore-initial-trigger
                                    data-restore-url="{{ route('produksi.hpp.restore-initial', $produksi->produksi_id) }}"
                                    data-spk-no="{{ $produksi->produksi_no }}"
                                    data-spk-meta="{{ $restoreMetaStr }}"
                                    data-current-biaya="{{ $restoreCurrBiaya }}"
                                    data-baseline-biaya="{{ $restoreBaseBiaya }}"
                                    data-current-hpp="{{ $restoreCurrHpp }}"
                                    data-baseline-hpp="{{ $restoreBaseHpp }}"
                                    data-return-tab="audit"
                                    title="Kembalikan komponen biaya, HPP WIP, Stok Batch, dan Jurnal Umum ke data awal">
                                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h10a8 8 0 018 8v2M3 10l6 6m-6-6l6-6"/></svg>
                                <span>Kembalikan ke Data Awal</span>
                            </button>
                        @else
                            <span class="badge-restore-initial-done no-print">Kondisi Sesuai Data Awal</span>
                        @endif
                    @endif
                </div>
            </div>

            <div style="overflow-x: auto;">
                <table class="table-enterprise" style="width: 100%; border-collapse: collapse;">
                    <thead>
                        <tr style="background: #f8fafc; border-bottom: 1.5px solid #e2e8f0;">
                            <th style="width: 16%; padding: 0.7rem 0.9rem; text-align: left; font-size: 0.72rem; font-weight: 700; color: #475569; text-transform: uppercase; letter-spacing: 0.03em;">No. Berita Acara &amp; Waktu</th>
                            <th style="width: 9%; padding: 0.7rem 0.6rem; text-align: center; font-size: 0.72rem; font-weight: 700; color: #475569; text-transform: uppercase; letter-spacing: 0.03em;">Komponen</th>
                            <th style="width: 18%; padding: 0.7rem 0.75rem; text-align: right; font-size: 0.72rem; font-weight: 700; color: #475569; text-transform: uppercase; letter-spacing: 0.03em;">Perubahan Biaya Total</th>
                            <th style="width: 18%; padding: 0.7rem 0.75rem; text-align: right; font-size: 0.72rem; font-weight: 700; color: #475569; text-transform: uppercase; letter-spacing: 0.03em;">HPP / Kg (Revisi)</th>
                            <th style="width: 17%; padding: 0.7rem 0.75rem; text-align: left; font-size: 0.72rem; font-weight: 700; color: #475569; text-transform: uppercase; letter-spacing: 0.03em;">Alasan Penyesuaian</th>
                            <th style="width: 12%; padding: 0.7rem 0.75rem; text-align: left; font-size: 0.72rem; font-weight: 700; color: #475569; text-transform: uppercase; letter-spacing: 0.03em;">Operator</th>
                            <th style="width: 10%; padding: 0.7rem 0.9rem; text-align: center; font-size: 0.72rem; font-weight: 700; color: #475569; text-transform: uppercase; letter-spacing: 0.03em;">Rincian</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($produksi->visibleAdjustmentLogs() as $logIdx => $log)
                            @php
                                $selisihHpp = (float) ($log->selisih_hpp ?? 0);
                                $selisihBiaya = (float) ($log->selisih_biaya ?? 0);
                                $isHppNaik = $selisihHpp > 0.005;
                                $isHppTurun = $selisihHpp < -0.005;
                                $isBiayaNaik = $selisihBiaya > 0.5;
                                $isBiayaTurun = $selisihBiaya < -0.5;

                                $alasanText = $log->alasan_txt ?? '-';
                                $cleanAlasan = trim(preg_replace('/\[Ref:\s*[^\]]+\]\s*/i', '', $alasanText));
                                if (empty($cleanAlasan)) {
                                    $cleanAlasan = $alasanText;
                                }

                                $filteredChanges = [];
                                if (!empty($log->perubahan_field_json) && is_array($log->perubahan_field_json)) {
                                    foreach ($log->perubahan_field_json as $fKey => $fVal) {
                                        $isStock = isset($fVal['type']) && $fVal['type'] === 'STOCK_DEDUCTION';
                                        $isQtyItem = isset($fVal['type']) && $fVal['type'] === 'QUANTITY';
                                        $oldV = (float) ($fVal['old'] ?? 0);
                                        $newV = (float) ($fVal['new'] ?? 0);
                                        $minDiff = $isQtyItem ? 0.01 : 1.0;
                                        if ($isStock || abs($newV - $oldV) >= $minDiff) {
                                            $filteredChanges[$fKey] = $fVal;
                                        }
                                    }
                                }
                                $detailRowId = 'audit-item-detail-' . ($log->adj_id ?? $logIdx);
                            @endphp
                            <tr style="background: #ffffff; border-bottom: 1px solid #e2e8f0;">
                                <td style="padding: 0.85rem 0.9rem; vertical-align: middle;">
                                    <div style="font-family: ui-monospace, monospace; font-size: 0.8rem; font-weight: 700; color: #0f172a; white-space: nowrap;">{{ $log->adj_no }}</div>
                                    <div style="margin-top: 0.18rem; font-size: 0.72rem; color: #64748b; font-variant-numeric: tabular-nums; white-space: nowrap;">
                                        {{ Carbon\Carbon::parse($log->adj_tgl)->format('d/m/Y') }} &bull; {{ $log->created_at?->format('H:i') }} WIB
                                    </div>
                                </td>
                                <td style="padding: 0.85rem 0.6rem; text-align: center; vertical-align: middle;">
                                    <span style="display: inline-block; font-size: 0.7rem; font-weight: 600; color: #475569; background: #f1f5f9; border: 1px solid #e2e8f0; padding: 0.15rem 0.5rem; border-radius: 4px;">
                                        {{ $log->kategori_komponen ?: 'MULTI' }}
                                    </span>
                                </td>
                                <td style="padding: 0.85rem 0.75rem; text-align: right; vertical-align: middle; font-variant-numeric: tabular-nums;">
                                    <div style="font-size: 0.84rem; font-weight: 700; color: #0f172a; white-space: nowrap;">
                                        Rp {{ number_format($log->total_biaya_sesudah, 0, ',', '.') }}
                                    </div>
                                    @if($isBiayaNaik || $isBiayaTurun)
                                        <div style="font-size: 0.71rem; color: #64748b; margin-top: 0.12rem;">
                                            Dari Rp {{ number_format($log->total_biaya_sebelum, 0, ',', '.') }}
                                            (<span style="font-weight: 700; color: {{ $isBiayaNaik ? '#b91c1c' : '#047857' }};">{{ $isBiayaNaik ? '+' : '-' }}Rp {{ number_format(abs($selisihBiaya), 0, ',', '.') }}</span>)
                                        </div>
                                    @else
                                        <div style="font-size: 0.71rem; color: #94a3b8; margin-top: 0.12rem;">Tidak berubah</div>
                                    @endif
                                </td>
                                <td style="padding: 0.85rem 0.75rem; text-align: right; vertical-align: middle; font-variant-numeric: tabular-nums;">
                                    <div style="font-size: 0.84rem; font-weight: 700; color: #0f172a; white-space: nowrap;">
                                        Rp {{ number_format($log->hpp_sesudah, 2, ',', '.') }}
                                    </div>
                                    @if($isHppNaik || $isHppTurun)
                                        <div style="font-size: 0.71rem; color: #64748b; margin-top: 0.12rem;">
                                            Dari Rp {{ number_format($log->hpp_sebelum, 2, ',', '.') }}
                                            (<span style="font-weight: 700; color: {{ $isHppNaik ? '#b91c1c' : '#047857' }};">{{ $isHppNaik ? '+' : '-' }}Rp {{ number_format(abs($selisihHpp), 2, ',', '.') }}</span>)
                                        </div>
                                    @else
                                        <div style="font-size: 0.71rem; color: #94a3b8; margin-top: 0.12rem;">Tidak berubah</div>
                                    @endif
                                </td>
                                <td style="padding: 0.85rem 0.75rem; vertical-align: middle;">
                                    <div style="font-size: 0.8125rem; font-weight: 600; color: #0f172a; line-height: 1.4;">
                                        {{ $cleanAlasan }}
                                    </div>
                                </td>
                                <td style="padding: 0.85rem 0.75rem; vertical-align: middle;">
                                    <div style="font-size: 0.79rem; font-weight: 600; color: #0f172a;">{{ $log->created_by ?? 'System' }}</div>
                                    <div style="font-size: 0.69rem; color: #64748b; margin-top: 0.1rem;">{{ $log->role_cd ? str_replace('_', ' ', $log->role_cd) : 'Petugas Revisi' }}</div>
                                </td>
                                <td style="padding: 0.85rem 0.9rem; text-align: center; vertical-align: middle;">
                                    @if(!empty($filteredChanges))
                                        <button type="button"
                                                onclick="(function(btn){ var row = document.getElementById('{{ $detailRowId }}'); if (!row) return; var open = row.style.display === 'table-row'; row.style.display = open ? 'none' : 'table-row'; btn.style.background = open ? '#ffffff' : '#0f172a'; btn.style.color = open ? '#0f172a' : '#ffffff'; btn.style.borderColor = open ? '#cbd5e1' : '#0f172a'; var svg = btn.querySelector('svg'); if (svg) svg.style.transform = open ? 'rotate(0deg)' : 'rotate(180deg)'; })(this)"
                                                style="display: inline-flex; align-items: center; gap: 0.3rem; padding: 0.32rem 0.65rem; font-size: 0.75rem; font-weight: 600; color: #0f172a; background: #ffffff; border: 1px solid #cbd5e1; border-radius: 6px; cursor: pointer; white-space: nowrap; transition: all 0.15s ease;">
                                            <span>{{ count($filteredChanges) }} Item</span>
                                            <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24" style="transition: transform 0.15s ease;"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                                        </button>
                                    @else
                                        <span style="font-size: 0.75rem; color: #94a3b8;">&mdash;</span>
                                    @endif
                                </td>
                            </tr>
                            @if(!empty($filteredChanges))
                                <tr id="{{ $detailRowId }}" style="display: none; background: #f8fafc; border-bottom: 1.5px solid #e2e8f0;">
                                    <td colspan="7" style="padding: 0.75rem 1rem 0.9rem 1rem;">
                                        <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 6px; overflow: hidden;">
                                            <table style="width: 100%; border-collapse: collapse; font-size: 0.79rem;">
                                                <thead>
                                                    <tr style="background: #f8fafc; border-bottom: 1px solid #e2e8f0; color: #64748b; font-size: 0.69rem; text-transform: uppercase; letter-spacing: 0.03em;">
                                                        <th style="padding: 0.45rem 0.85rem; text-align: left; font-weight: 700; width: 44%;">Rincian Item yang Disesuaikan ({{ count($filteredChanges) }})</th>
                                                        <th style="padding: 0.45rem 0.85rem; text-align: right; font-weight: 700; width: 19%;">Nilai Sebelum</th>
                                                        <th style="padding: 0.45rem 0.85rem; text-align: right; font-weight: 700; width: 19%;">Nilai Sesudah</th>
                                                        <th style="padding: 0.45rem 0.85rem; text-align: right; font-weight: 700; width: 18%;">Selisih</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    @foreach($filteredChanges as $fKey => $fVal)
                                                        @php
                                                            $isStock = isset($fVal['type']) && $fVal['type'] === 'STOCK_DEDUCTION';
                                                            $isQty = isset($fVal['type']) && $fVal['type'] === 'QUANTITY';
                                                            $oldVal = (float) ($fVal['old'] ?? 0);
                                                            $newVal = (float) ($fVal['new'] ?? 0);
                                                            $delta = $newVal - $oldVal;

                                                            $fKeyLower = strtolower($fKey);
                                                            $batchMap = $produksi->bahan_baku_batch_map ?? [];
                                                            $matchedBatches = [];
                                                            if (str_contains($fKeyLower, 'singkong')) {
                                                                $matchedBatches = $batchMap['singkong'] ?? [];
                                                            } elseif (str_contains($fKeyLower, 'minyak')) {
                                                                $matchedBatches = $batchMap['minyak'] ?? [];
                                                            } elseif (str_contains($fKeyLower, 'bumbu')) {
                                                                $matchedBatches = $batchMap['bumbu'] ?? [];
                                                            } elseif (str_contains($fKeyLower, 'karton_baru')) {
                                                                $matchedBatches = $batchMap['karton_baru'] ?? [];
                                                            } elseif (str_contains($fKeyLower, 'karton_bekas')) {
                                                                $matchedBatches = $batchMap['karton_bekas'] ?? [];
                                                            } elseif (str_contains($fKeyLower, 'plastik')) {
                                                                $matchedBatches = $batchMap['plastik_hd'] ?? [];
                                                            } elseif (str_contains($fKeyLower, 'lakban')) {
                                                                $matchedBatches = array_merge($batchMap['lakban_besar'] ?? [], $batchMap['lakban_kecil'] ?? []);
                                                            } elseif (str_contains($fKeyLower, 'rafia')) {
                                                                $matchedBatches = $batchMap['tali_rafia'] ?? [];
                                                            }
                                                        @endphp
                                                        <tr style="border-bottom: 1px solid #f1f5f9;">
                                                            <td style="padding: 0.5rem 0.85rem; color: #0f172a; font-weight: 600;">
                                                                <span>{{ $fVal['label'] ?? $fKey }}</span>
                                                                @if(!empty($matchedBatches))
                                                                    <span style="margin-left: 0.4rem; font-size: 0.69rem; font-family: ui-monospace, monospace; color: #64748b; font-weight: 500;">(Batch: {{ implode(', ', $matchedBatches) }})</span>
                                                                @endif
                                                            </td>
                                                            @if($isStock)
                                                                <td colspan="3" style="padding: 0.5rem 0.85rem; text-align: right; color: #334155; font-weight: 600;">
                                                                    {{ $fVal['new'] }}
                                                                </td>
                                                            @else
                                                                <td style="padding: 0.5rem 0.85rem; text-align: right; color: #64748b; font-variant-numeric: tabular-nums;">
                                                                    {{ $isQty ? number_format($oldVal, 2, ',', '.') . ' ' . ($fVal['unit'] ?? '') : 'Rp ' . number_format($oldVal, 0, ',', '.') }}
                                                                </td>
                                                                <td style="padding: 0.5rem 0.85rem; text-align: right; color: #0f172a; font-weight: 700; font-variant-numeric: tabular-nums;">
                                                                    {{ $isQty ? number_format($newVal, 2, ',', '.') . ' ' . ($fVal['unit'] ?? '') : 'Rp ' . number_format($newVal, 0, ',', '.') }}
                                                                </td>
                                                                <td style="padding: 0.5rem 0.85rem; text-align: right; font-weight: 700; font-variant-numeric: tabular-nums; color: {{ $delta > 0 ? '#b91c1c' : '#047857' }};">
                                                                    {{ $delta > 0 ? '+' : '-' }}{{ $isQty ? number_format(abs($delta), 2, ',', '.') . ' ' . ($fVal['unit'] ?? '') : 'Rp ' . number_format(abs($delta), 0, ',', '.') }}
                                                                </td>
                                                            @endif
                                                        </tr>
                                                    @endforeach
                                                </tbody>
                                            </table>
                                        </div>
                                    </td>
                                </tr>
                            @endif
                        @empty
                            <tr>
                                <td colspan="7" style="padding: 2.5rem 1rem; text-align: center; color: #94a3b8;">
                                    <div style="font-weight: 700; color: #64748b; font-size: 0.9rem;">Belum Ada Riwayat Penyesuaian</div>
                                    <div style="font-size: 0.775rem; margin-top: 0.25rem;">Tidak ada catatan penyesuaian yang sesuai dengan hak akses peran akun Anda.</div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

@include('produksi.partials.modal-assign-batch')
@if(Auth::user()?->canCreateProduksi())
    @include('produksi.partials.modal-restore-initial')
@endif
@endsection

@push('scripts')
    <script>
        window.produksiData = {
            id: {{ $produksi->produksi_id }},
            no: "{{ $produksi->produksi_no }}",
            qtyKarton: {{ (int) $produksi->qty_karton }},
            assignBatchUrl: "{{ route('produksi.assign-batch', $produksi->produksi_id) }}"
        };
    </script>
    <script src="{{ asset('js/produksi/produksi-show.js') }}?v={{ filemtime(public_path('js/produksi/produksi-show.js')) }}"></script>
    @if(Auth::user()?->canCreateProduksi())
        <script src="{{ asset('js/produksi/produksi-restore-initial.js') }}?v={{ filemtime(public_path('js/produksi/produksi-restore-initial.js')) }}"></script>
    @endif
@endpush

