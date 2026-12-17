{{-- ════════════════════════════════════════════════════════════════ --}}
{{--  TABEL REKAPITULASI HPP RINGKAS & MODERN (7 KOLOM + ACCORDION)  --}}
{{--  ERP PT Mirasa Food Industry - Standar Enterprise SAP / NetSuite --}}
{{-- ════════════════════════════════════════════════════════════════ --}}

<div class="card" style="margin-bottom: 2rem; border: 1px solid #e2e8f0; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,0.02); overflow: hidden;">
    <div class="card-header" style="background: #ffffff; padding: 0.85rem 1.25rem; border-bottom: 1px solid #e2e8f0; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.75rem;">
        <div style="display: flex; align-items: center; gap: 0.65rem; flex-wrap: wrap;">
            <div>
                <span style="font-size: 0.925rem; font-weight: 700; color: #0f172a; letter-spacing: -0.01em;">
                    Rekapitulasi Harga Pokok Produksi (HPP)
                </span>
                <span style="font-size: 0.725rem; color: #64748b; margin-left: 0.4rem;">
                    Buku Jurnal Manufaktur Harian
                </span>
            </div>
            <span style="font-size: 0.725rem; background: #f8fafc; color: #475569; padding: 0.2rem 0.55rem; border-radius: 4px; font-weight: 600; border: 1px solid #e2e8f0;">
                {{ $report['count'] }} Hari Kerja
            </span>
        </div>

        {{-- Switch Mode Tampilan (Ringkas vs Spreadsheet Asli) --}}
        <div style="display: flex; align-items: center; gap: 0.75rem;">
            <div class="view-mode-pill-group">
                <button type="button" id="btn-mode-compact" class="btn-view-mode active" onclick="switchHppViewMode('compact')" title="Tampilan terstruktur pas di layar tanpa geser horizontal">
                    <span>Ringkasan Eksekutif</span>
                </button>
                <button type="button" id="btn-mode-spreadsheet" class="btn-view-mode" onclick="switchHppViewMode('spreadsheet')" title="Tampilan format spreadsheet 30 kolom asli Mirasa">
                    <span>Spreadsheet Lengkap</span>
                </button>
            </div>
        </div>
    </div>

    <style>
        .hpp-pending-pill {
            display: inline-block;
            font-size: 0.68rem;
            font-weight: 700;
            color: #92400e;
            background: #fffbeb;
            border: 1px solid #fde68a;
            padding: 2px 7px;
            border-radius: 4px;
            white-space: nowrap;
        }
        /* Zebra striping per kelompok tanggal (#ffffff vs #edf2f7 agar jelas terbaca) */
        .table-compact-hpp tbody tr.main-data-row.zebra-odd > td,
        .table-compact-hpp tbody tr.spk-child-row.zebra-odd > td {
            background-color: #ffffff !important;
            border-bottom: 1px solid #e2e8f0;
            transition: background-color 0.15s ease;
        }
        .table-compact-hpp tbody tr.main-data-row.zebra-even > td,
        .table-compact-hpp tbody tr.spk-child-row.zebra-even > td {
            background-color: #edf2f7 !important;
            border-bottom: 1px solid #dfe6ef;
            transition: background-color 0.15s ease;
        }
        .table-compact-hpp tbody tr.main-data-row:hover > td,
        .table-compact-hpp tbody tr.spk-child-row:hover > td {
            background-color: #e2e8f0 !important;
        }
        /* Sub-baris SPK bertingkat mengikuti warna kelompok atasnya (tidak selang-seling sendiri) */
        .table-compact-hpp tbody tr.spk-child-row > td {
            padding-top: 0.48rem;
            padding-bottom: 0.48rem;
            color: #334155;
        }
        .table-compact-hpp tbody tr.spk-child-row.is-last-child > td {
            border-bottom: 1.5px solid #cbd5e1;
        }
        .table-compact-hpp tbody tr.spk-child-row td:first-child {
            padding-left: 1.5rem;
        }
        .table-compact-hpp tbody tr.spk-child-row td:nth-child(2) {
            padding-left: 1.25rem;
        }
        .spk-tree-branch {
            display: inline-flex;
            align-items: center;
            gap: 0.3rem;
        }
        .spk-tree-elbow {
            color: #94a3b8;
            font-weight: 700;
            font-size: 0.82rem;
            line-height: 1;
            margin-right: 0.1rem;
        }
        .spk-date-trigger {
            display: inline-flex;
            align-items: center;
            gap: 0.38rem;
            cursor: pointer;
            user-select: none;
        }
        .spk-date-trigger:hover .btn-tree-caret {
            background: #e2e8f0;
            border-color: #94a3b8;
            color: #0f172a;
        }
        .btn-tree-caret {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 20px;
            height: 20px;
            border-radius: 5px;
            background: #f8fafc;
            border: 1px solid #cbd5e1;
            color: #475569;
            padding: 0;
            flex-shrink: 0;
            cursor: pointer;
            transition: all 0.15s ease;
        }
        .btn-tree-caret svg {
            transition: transform 0.16s ease;
        }
        .btn-tree-caret[data-expanded="true"] {
            background: #0f172a;
            border-color: #0f172a;
            color: #ffffff;
        }
        .btn-tree-caret[data-expanded="true"] svg {
            transform: rotate(90deg);
        }
    </style>

    {{-- KONTEN TABEL RINGKAS (100% FIT DI LAYAR TANPA SCROLL KANAN-KIRI) --}}
    <table class="table-compact-hpp">
        <thead>
            <tr>
                <th style="width: 14.5%;">Tanggal &amp; Shift</th>
                <th style="width: 18.5%;">Produk, Lini &amp; Batch</th>
                <th style="width: 10%; text-align: right;">Bahan Baku (Kg)</th>
                <th style="width: 11%; text-align: right;">Total WIP (Kg)</th>
                <th style="width: 8%; text-align: center;">Rendemen</th>
                <th style="width: 11.5%; text-align: right;">Total Biaya (Rp)</th>
                <th style="width: 10%; text-align: right;">HPP / Kg</th>
                <th style="width: 9%; text-align: center;">Rincian</th>
                <th style="width: 7.5%; text-align: center;">Aksi</th>
            </tr>
        </thead>
        <tbody>
            @php
                // Cari tanggal terakhir yang memiliki catatan operasional produksi di bulan ini
                $lastDataDate = null;
                foreach ($report['days'] as $dayItem) {
                    if (!empty($dayItem['has_data'])) {
                        $lastDataDate = $dayItem['date'];
                    }
                }
            @endphp

            @if ($report['count'] === 0)
                {{-- EMPTY STATE BANNER ELEGAN JIKA BULAN INI TIDAK ADA DATA SAMA SEKALI --}}
                <tr>
                    <td colspan="9" style="padding: 4rem 1.5rem; text-align: center; background: #ffffff;">
                        <div style="display: flex; flex-direction: column; align-items: center; justify-content: center; max-width: 480px; margin: 0 auto;">
                            <div style="width: 56px; height: 56px; border-radius: 50%; background: #f8fafc; display: flex; align-items: center; justify-content: center; margin-bottom: 1rem; color: #64748b; border: 1.5px solid #e2e8f0; box-shadow: 0 1px 2px rgba(0,0,0,0.03);">
                                <svg width="26" height="26" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                            </div>
                            <h3 style="font-size: 0.95rem; font-weight: 800; color: #0f172a; margin: 0 0 0.35rem 0;">
                                Tidak Ada Data Rekapitulasi HPP pada Bulan {{ $monthName }} {{ $year }}
                            </h3>
                            <p style="font-size: 0.8125rem; color: #64748b; line-height: 1.5; margin: 0 0 1.25rem 0;">
                                Belum terdapat lembar pencatatan hasil produksi (WIP) maupun alokasi biaya manufaktur yang terdaftar pada periode bulan ini.
                            </p>
                            <div style="display: flex; gap: 0.5rem; align-items: center; flex-wrap: wrap; justify-content: center;">
                                @if (date('Y') == $year && date('n') != $month)
                                    <a href="{{ route('produksi.rekap', ['tahun' => date('Y'), 'bulan' => date('n')]) }}" 
                                       class="btn btn-secondary" 
                                       style="font-size: 0.8rem; font-weight: 700; padding: 0.45rem 0.85rem; border-radius: 6px; border: 1.5px solid #cbd5e1; background: #ffffff; color: #1e293b; display: inline-flex; align-items: center; gap: 0.35rem; text-decoration: none;"
                                       title="Kembali ke laporan bulan berjalan">
                                        <span>Beralih ke Bulan Berjalan ({{ $monthsList[(int)date('n')] }})</span>
                                        <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
                                    </a>
                                @endif
                                <a href="{{ route('produksi.hpp.create') }}" 
                                   class="hpp-btn-primary-mono" 
                                   style="padding: 0.55rem 1.15rem; font-size: 0.84rem;">
                                    <span>Kalkulasi Lembar HPP</span>
                                </a>
                            </div>
                        </div>
                    </td>
                </tr>
            @else
                @php $activeDayRowCounter = 0; @endphp
                @foreach ($report['days'] as $d)
                    @php
                        // Filter Kalender Operasional:
                        // 1. Hari sebelum hari ini (< hari ini) yang tidak memiliki operasional dihilangkan agar tabel bersih.
                        // 2. Hari ini dan hari-hari setelahnya tetap dimunculkan sebagai placeholder kalender kerja.
                        $isBeforeToday = $d['date'] < date('Y-m-d');
                        if (empty($d['has_data']) && $isBeforeToday) {
                            continue;
                        }
                    @endphp
                    @if ($d['has_data'])
                    @php
                        $activeDayRowCounter++;
                        $zebraRowClass = ($activeDayRowCounter % 2 === 0) ? 'zebra-even' : 'zebra-odd';
                        // Status Rendemen Pabrik Mirasa (Kulit >= 33%, Kupas >= 44%)
                        $rendemen = (float) $d['rendemen_persen'];
                        $singkongTipeBadge = strtoupper((string) ($d['singkong_tipe'] ?? 'KULIT'));
                        $rKupasForBadge = isset($d['rendemen_kupas_persen']) && $d['rendemen_kupas_persen'] > 0
                            ? (float) $d['rendemen_kupas_persen']
                            : round($rendemen / 0.711, 2);
                        if ($singkongTipeBadge === 'KUPAS') {
                            if ($rKupasForBadge >= 44.0) {
                                $rBadgeBg = '#f0fdf4'; $rBadgeColor = '#166534'; $rBorder = '#bbf7d0';
                            } elseif ($rKupasForBadge >= 40.0) {
                                $rBadgeBg = '#fffbeb'; $rBadgeColor = '#92400e'; $rBorder = '#fde68a';
                            } else {
                                $rBadgeBg = '#fef2f2'; $rBadgeColor = '#991b1b'; $rBorder = '#fecaca';
                            }
                        } else {
                            if ($rendemen >= 33.0) {
                                $rBadgeBg = '#f0fdf4'; $rBadgeColor = '#166534'; $rBorder = '#bbf7d0';
                            } elseif ($rendemen >= 30.0) {
                                $rBadgeBg = '#fffbeb'; $rBadgeColor = '#92400e'; $rBorder = '#fde68a';
                            } else {
                                $rBadgeBg = '#fef2f2'; $rBadgeColor = '#991b1b'; $rBorder = '#fecaca';
                            }
                        }

                        // Lini Produksi Styling
                        $liniUpper = strtoupper($d['lini_produksi'] ?? 'REGULER');
                        $isIfm = str_contains($liniUpper, 'IFM');
                        $isBarco = str_contains($liniUpper, 'BARCO');
                    @endphp

                    @php
                        $dayShiftDocs = $d['shift_records'] ?? [];
                        $totalCountSpk = (int) ($d['total_spk_count'] ?? count($dayShiftDocs));
                        $finalCountSpk = (int) ($d['finalized_spk_count'] ?? 0);
                        $isMultiSpk = $totalCountSpk > 1;
                        $isAllFinal = !empty($d['is_hpp_final']);
                        $isPartial = !empty($d['is_hpp_partial']);
                        $rowHppState = $isAllFinal ? 'final' : 'pending';
                        $defaultSpksExpanded = $isMultiSpk && !$isAllFinal;

                        $produkNames = $d['produk_names'] ?? [];
                        $cleanLiniList = array_map(function($l) {
                            $u = strtoupper($l);
                            if (str_contains($u, 'IFM') || str_contains($u, 'IFL') || str_contains($u, 'INDOFOOD')) return 'Lini IFM';
                            return 'Lini Manual';
                        }, $d['lini_list'] ?? []);
                        $cleanLiniList = array_values(array_unique($cleanLiniList));
                        $liniDisplay = !empty($cleanLiniList) ? implode(' & ', $cleanLiniList) : (str_contains(strtoupper($d['lini_produksi'] ?? ''), 'IFM') ? 'Lini IFM' : 'Lini Manual');

                        $rowBahanQty = (float) ($d['bahan_utama_qty'] ?? $d['singkong_qty'] ?? 0);
                        $rowBahanNilai = (float) ($d['bahan_utama_nilai'] ?? $d['singkong_nilai'] ?? 0);
                        $rowWipQty = (float) ($d['total_wip_qty'] ?? 0);

                        $singkongTipeRow = strtoupper((string) ($d['singkong_tipe'] ?? 'KULIT'));
                        $rKupasVal = isset($d['rendemen_kupas_persen']) && $d['rendemen_kupas_persen'] > 0
                            ? (float) $d['rendemen_kupas_persen']
                            : round($rendemen / 0.711, 2);
                        $displayRendemenBadge = ($singkongTipeRow === 'KUPAS') ? $rKupasVal : $rendemen;
                        $rendemenTooltip = $singkongTipeRow === 'KUPAS'
                            ? 'Rendemen Kupas: ' . number_format($rKupasVal, 2, ',', '.') . '% (Std 44-45%) | Setara Kulit: ' . number_format($rendemen, 2, ',', '.') . '% (Std >= 33%)'
                            : ($singkongTipeRow === 'CAMPUR'
                                ? 'Campur (Kulit + Kupas) | Setara Kulit: ' . number_format($rendemen, 2, ',', '.') . '% (Std >= 33%) | Setara Kupas: ' . number_format($rKupasVal, 2, ',', '.') . '% (Std 44-45%)'
                                : 'Rendemen Kulit: ' . number_format($rendemen, 2, ',', '.') . '% (Std >= 33%)');
                    @endphp

                    {{-- BARIS UTAMA HARIAN SERAGAM 9 KOLOM UNTUK SEMUA STATUS (FINAL / PARSIAL / BELUM HPP) --}}
                    <tr class="main-data-row {{ $zebraRowClass }}"
                        id="main-row-{{ $d['day'] }}"
                        data-hpp-state="{{ $rowHppState }}"
                        data-day-num="{{ $d['day'] }}">
                        {{-- 1. Tanggal, Shift & Progres Status HPP --}}
                        <td>
                            @if($isMultiSpk)
                                <div class="spk-date-trigger"
                                     onclick="toggleSpkSubrows({{ $d['day'] }})"
                                     title="Klik untuk buka/tutup {{ $totalCountSpk }} dokumen SPK">
                                    <button type="button"
                                            id="btn-spk-toggle-{{ $d['day'] }}"
                                            class="btn-tree-caret"
                                            data-expanded="{{ $defaultSpksExpanded ? 'true' : 'false' }}"
                                            aria-label="Buka atau tutup daftar {{ $totalCountSpk }} SPK">
                                        <svg width="11" height="11" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.6" d="M9 5l7 7-7 7"/></svg>
                                    </button>
                                    <span style="font-weight: 700; color: #0f172a; font-size: 0.815rem;">
                                        {{ $d['hari_nm'] }}, {{ date('d M Y', strtotime($d['date'])) }}
                                    </span>
                                </div>
                            @else
                                <div style="font-weight: 700; color: #0f172a; font-size: 0.825rem;">
                                    {{ $d['hari_nm'] }}, {{ date('d M Y', strtotime($d['date'])) }}
                                </div>
                            @endif
                            <div style="display: flex; gap: 0.3rem; align-items: center; margin-top: 0.25rem; flex-wrap: wrap;">
                                @if(!empty($d['shift_cd']))
                                    <span style="font-size: 0.65rem; font-weight: 700; padding: 0.1rem 0.35rem; border-radius: 3px; background: #f1f5f9; color: #334155; border: 1px solid #cbd5e1;" title="Shift {{ $d['shift_cd'] }}">
                                        Shift {{ $d['shift_cd'] }}
                                    </span>
                                @endif
                                @if($isPartial)
                                    <span style="font-size: 0.64rem; font-weight: 700; padding: 0.1rem 0.4rem; border-radius: 3px; background: #fefce8; color: #a16207; border: 1px solid #fde047;">
                                        Parsial {{ $finalCountSpk }}/{{ $totalCountSpk }} SPK
                                    </span>
                                @elseif(!$isAllFinal)
                                    <span style="font-size: 0.64rem; font-weight: 700; padding: 0.1rem 0.4rem; border-radius: 3px; background: #fffbeb; color: #92400e; border: 1px solid #fde68a;">
                                        {{ $isMultiSpk ? '0/' . $totalCountSpk . ' SPK' : 'Belum HPP' }}
                                    </span>
                                @elseif($isMultiSpk)
                                    <span style="font-size: 0.64rem; font-weight: 700; padding: 0.1rem 0.4rem; border-radius: 3px; background: #f0fdf4; color: #166534; border: 1px solid #bbf7d0;">
                                        {{ $totalCountSpk }}/{{ $totalCountSpk }} SPK Final
                                    </span>
                                @endif
                            </div>
                        </td>

                        {{-- 2. Produk, Lini & Batch --}}
                        <td>
                            @if(!empty($produkNames))
                                <div style="font-size: 0.8rem; font-weight: 700; color: #0f172a; line-height: 1.25;">
                                    {{ implode(', ', array_slice($produkNames, 0, 2)) }}@if(count($produkNames) > 2) <span style="color: #64748b; font-weight: 500;">+{{ count($produkNames) - 2 }}</span>@endif
                                </div>
                                <div style="font-size: 0.7rem; color: #64748b; font-weight: 600; margin-top: 2px;">
                                    {{ $liniDisplay }}@if($isMultiSpk) &bull; {{ $totalCountSpk }} Dokumen SPK @endif
                                </div>
                            @else
                                <div style="font-size: 0.775rem; font-weight: 700; color: #0f172a; line-height: 1.25;">
                                    {{ $liniDisplay }}@if($isMultiSpk) &bull; {{ $totalCountSpk }} Dokumen SPK @endif
                                </div>
                            @endif

                            {{-- Batch & Nomor SPK (untuk single SPK; multi SPK tampil di child rows) --}}
                            <div style="display: flex; flex-wrap: wrap; gap: 0.25rem; align-items: center; margin-top: 0.25rem;">
                                @foreach($d['main_batches'] ?? [] as $mb)
                                    @if(!empty($mb) && $mb !== '-')
                                        <span style="display: inline-flex; align-items: center; font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace; font-size: 0.67rem; font-weight: 700; color: #334155; background: #f8fafc; border: 1px solid #cbd5e1; padding: 1px 5px; border-radius: 4px; white-space: nowrap;" title="Nomor Batch WIP Utama">
                                            {{ $mb }}
                                        </span>
                                    @endif
                                @endforeach
                                @foreach($d['berko_batches'] ?? [] as $bb)
                                    @if(!empty($bb) && $bb !== '-')
                                        <span style="display: inline-flex; align-items: center; gap: 0.2rem; font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace; font-size: 0.67rem; font-weight: 700; color: #475569; background: #f1f5f9; border: 1px solid #cbd5e1; padding: 1px 5px; border-radius: 4px; white-space: nowrap;" title="Nomor Batch Fisik Berko">
                                            <span style="color: #64748b; font-size: 0.6rem; font-weight: 800;">BRK:</span>{{ $bb }}
                                        </span>
                                    @endif
                                @endforeach
                            </div>

                            <div style="margin-top: 0.22rem; display: flex; align-items: center; gap: 0.3rem; flex-wrap: wrap;">
                                @if(!empty($d['entity_summary']['has_mfi']))
                                    <span style="font-size: 0.62rem; font-weight: 800; background: #f1f5f9; color: #0f172a; border: 1px solid #cbd5e1; padding: 1px 5px; border-radius: 3px;" title="PT Mirasa Food Industry">MFI</span>
                                @endif
                                @if(!empty($d['entity_summary']['has_bmb']))
                                    <span style="font-size: 0.62rem; font-weight: 800; background: #f1f5f9; color: #0f172a; border: 1px solid #cbd5e1; padding: 1px 5px; border-radius: 3px;" title="CV Bahtera Mandiri Bersama">BMB</span>
                                @endif
                                @if(!$isMultiSpk && !empty($d['primary_produksi_no'] ?? $d['produksi_no']))
                                    <a href="{{ $isAllFinal ? route('produksi.hpp.show', $d['produksi_id']) : route('produksi.show', $d['produksi_id']) }}"
                                       style="font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace; font-size: 0.65rem; color: #475569; font-weight: 600; text-decoration: none; white-space: nowrap;"
                                       title="{{ $isAllFinal ? 'Lihat Lembar HPP' : 'Lihat SPK Fisik' }}">
                                        #{{ $d['primary_produksi_no'] ?? $d['produksi_no'] }}
                                    </a>
                                @endif
                            </div>
                        </td>

                        {{-- 3. Bahan Baku Utama (Kg & Nilai) --}}
                        <td style="text-align: right;">
                            @if($rowBahanQty > 0)
                                <div style="font-weight: 700; font-size: 0.85rem; color: #0f172a; font-variant-numeric: tabular-nums;">
                                    {{ number_format($rowBahanQty, 0, ',', '.') }} <span style="font-size: 0.7rem; color: #64748b; font-weight: 400;">kg</span>
                                </div>
                                @if($isAllFinal || ($finalCountSpk > 0 && $rowBahanNilai > 0))
                                    <div style="color: #64748b; font-size: 0.67rem; font-variant-numeric: tabular-nums;">
                                        Rp {{ number_format($rowBahanNilai, 0, ',', '.') }}
                                    </div>
                                @else
                                    <div style="color: #94a3b8; font-size: 0.65rem;">Menunggu HPP</div>
                                @endif
                            @else
                                <span style="color: #94a3b8; font-size: 0.75rem;">—</span>
                            @endif
                        </td>

                        {{-- 4. Total WIP (Kg) --}}
                        <td style="text-align: right;">
                            @if($rowWipQty > 0)
                                <div style="font-weight: 700; font-size: 0.85rem; color: #0f172a; font-variant-numeric: tabular-nums;">
                                    {{ number_format($rowWipQty, 2, ',', '.') }} <span style="font-size: 0.7rem; color: #64748b; font-weight: 400;">kg</span>
                                </div>
                                @if(!empty($d['total_berko_qty']) && $d['total_berko_qty'] > 0)
                                    <div style="color: #b45309; font-size: 0.64rem; font-weight: 600;" title="Hasil Berko: {{ number_format($d['total_berko_qty'], 2, ',', '.') }} kg ({{ number_format($d['berko_persen'], 1) }}%)">
                                        Berko: {{ number_format($d['total_berko_qty'], 1, ',', '.') }} kg ({{ number_format($d['berko_persen'], 1) }}%)
                                        @if(!empty($d['berko_me_qty']) && $d['berko_me_qty'] > 0)
                                            <div style="font-size: 0.61rem; color: #9a3412; font-weight: 500;">
                                                (Lgt: {{ number_format($d['berko_me_qty'], 1, ',', '.') }} kg / {{ number_format($d['berko_me_persen'] ?? 0, 1) }}%)
                                            </div>
                                        @endif
                                    </div>
                                @endif
                            @else
                                <div style="font-weight: 600; font-size: 0.8rem; color: #94a3b8;">0,00 kg</div>
                                <div style="font-size: 0.64rem; color: #94a3b8;">Belum ada output</div>
                            @endif
                        </td>

                        {{-- 5. Rendemen (%) --}}
                        <td style="text-align: center;">
                            @if($displayRendemenBadge > 0)
                                <span style="display: inline-block; font-weight: 700; font-size: 0.76rem; background: {{ $rBadgeBg }}; color: {{ $rBadgeColor }}; border: 1px solid {{ $rBorder }}; padding: 0.18rem 0.45rem; border-radius: 4px; font-variant-numeric: tabular-nums;" title="{{ $rendemenTooltip }}">
                                    {{ number_format($displayRendemenBadge, 2, ',', '.') }}%
                                </span>
                            @else
                                <span style="color: #94a3b8; font-weight: 600;">—</span>
                            @endif
                        </td>

                        {{-- 6. Total Biaya Produksi (Rp) --}}
                        <td style="text-align: right;">
                            @if($isAllFinal)
                                <div style="font-weight: 700; font-size: 0.85rem; color: #0f172a; font-variant-numeric: tabular-nums;">
                                    Rp {{ number_format($d['total_biaya_produksi'], 0, ',', '.') }}
                                </div>
                            @elseif($isPartial)
                                <div style="font-weight: 700; font-size: 0.82rem; color: #0f172a; font-variant-numeric: tabular-nums;">
                                    Rp {{ number_format($d['finalized_biaya_total'] ?? 0, 0, ',', '.') }}
                                </div>
                                <div style="font-size: 0.64rem; color: #a16207; font-weight: 600;">
                                    Dari {{ $finalCountSpk }}/{{ $totalCountSpk }} SPK final
                                </div>
                            @else
                                <span class="hpp-pending-pill">Belum Dihitung</span>
                            @endif
                        </td>

                        {{-- 7. HPP / Kg --}}
                        <td style="text-align: right;">
                            @if($isAllFinal)
                                <div style="font-weight: 800; font-size: 0.9rem; color: #0f172a; font-family: monospace; font-variant-numeric: tabular-nums;">
                                    Rp {{ number_format($d['hpp_utama'] ?? $d['hpp_per_kg'], 0, ',', '.') }}
                                </div>
                                @if(!empty($d['has_berko']) && abs(($d['hpp_utama'] ?? 0) - ($d['hpp_berko'] ?? 0)) > 0.01)
                                    <div style="font-size: 0.64rem; color: #dc2626; font-weight: 600;">
                                        Berko: Rp {{ number_format($d['hpp_berko'], 0, ',', '.') }}
                                    </div>
                                @endif
                            @elseif($isPartial)
                                <div style="font-weight: 700; font-size: 0.85rem; color: #334155; font-family: monospace; font-variant-numeric: tabular-nums;">
                                    Rp {{ number_format($d['finalized_hpp_per_kg'] ?? 0, 0, ',', '.') }}
                                </div>
                                <div style="font-size: 0.64rem; color: #a16207; font-weight: 600;">
                                    Sementara
                                </div>
                            @else
                                <span style="color: #94a3b8; font-weight: 600;">—</span>
                            @endif
                        </td>

                        {{-- 8. Rincian Biaya / Hitung HPP Single SPK --}}
                        <td style="text-align: center;">
                            @if($isAllFinal)
                                <button type="button" class="btn-accordion-toggle" onclick="toggleCostAccordion({{ $d['day'] }}, this)" title="Tampilkan rincian komponen biaya HPP">
                                    <span>Rincian</span>
                                    <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                                </button>
                            @elseif(!$isMultiSpk)
                                <a href="{{ route('produksi.hpp.create', ['produksi_id' => $d['produksi_id']]) }}"
                                   class="btn-loading-trigger"
                                   style="font-size: 0.72rem; font-weight: 700; color: #ffffff; background: #0f172a; border: 1px solid #0f172a; padding: 0.3rem 0.65rem; border-radius: 6px; text-decoration: none; display: inline-flex; align-items: center; gap: 0.25rem; white-space: nowrap;">
                                    <span>Hitung HPP</span>
                                </a>
                            @else
                                <span style="color: #94a3b8; font-weight: 600;">—</span>
                            @endif
                        </td>

                        {{-- 9. Menu Aksi Seragam di Semua Baris --}}
                        <td style="text-align: center; position: relative;">
                            @if($isMultiSpk && !empty($d['produksi_id']))
                                @php
                                    $compactMenuId = 'dropdown-day-' . $d['day'] . '-' . $d['produksi_id'];
                                @endphp
                                <button type="button" class="btn-action-trigger" onclick="toggleSmartActionDropdown(this, event, '{{ $compactMenuId }}')">
                                    <span>Aksi</span>
                                    <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                                </button>
                                <div id="{{ $compactMenuId }}" class="action-dropdown-menu">
                                    <a href="{{ route('produksi.hpp.terpadu', ['id' => $d['produksi_id'], 'scope' => 'harian']) }}" class="action-dropdown-item" style="color: #0f172a; font-weight: 700; background: #f8fafc;">
                                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                        <span>Rincian HPP Terpadu (Hari Ini)</span>
                                    </a>
                                    @if($isAllFinal)
                                        <a href="{{ route('produksi.hpp.show', $d['produksi_id']) }}" class="action-dropdown-item">
                                            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                            <span>Lihat Lembar HPP Utama</span>
                                        </a>
                                    @endif
                                </div>
                            @elseif(!empty($d['produksi_id']))
                                @php
                                    $compactMenuId = 'dropdown-day-' . $d['day'] . '-' . $d['produksi_id'];
                                    $formattedDate = sprintf('%02d/%02d/%04d', $d['day'], $month, $year);
                                @endphp
                                <button type="button" class="btn-action-trigger" onclick="toggleSmartActionDropdown(this, event, '{{ $compactMenuId }}')">
                                    <span>Aksi</span>
                                    <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                                </button>
                                <div id="{{ $compactMenuId }}" class="action-dropdown-menu">
                                    @if(!$isAllFinal)
                                        <a href="{{ route('produksi.show', $d['produksi_id']) }}" class="action-dropdown-item">
                                            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                            <span>Lihat SPK Fisik</span>
                                        </a>
                                    @else
                                        <a href="{{ route('produksi.hpp.show', $d['produksi_id']) }}" class="action-dropdown-item">
                                            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                            <span>Lihat Lembar HPP</span>
                                        </a>
                                    @endif
                                    <a href="{{ route('produksi.hpp.terpadu', $d['produksi_id']) }}" class="action-dropdown-item">
                                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                        <span>Rincian HPP Terpadu</span>
                                    </a>
                                    @if(Auth::user()->canCreateProduksi())
                                        <a href="{{ route('produksi.adjust', $d['produksi_id']) }}" class="action-dropdown-item">
                                            <svg width="14" height="14" fill="none" stroke="#d97706" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                            <span>Adjustment HPP</span>
                                        </a>
                                    @endif
                                    <div class="action-dropdown-divider"></div>
                                    <button type="button" class="action-dropdown-item danger-item" onclick="openDeleteProduksiModal({{ $d['produksi_id'] }}, '{{ $d['produksi_no'] }}', '{{ $formattedDate }}', '{{ $d['shift_cd'] }}', '{{ $d['batch_wip_no'] }}')">
                                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                        <span>Hapus Data Produksi</span>
                                    </button>
                                </div>
                            @else
                                <span style="color: #cbd5e1;">-</span>
                            @endif
                        </td>
                    </tr>

                    {{-- SUB-BARIS PER-SPK (HIERARKI BERTINGKAT SEJAJAR 9 KOLOM) UNTUK HARI DENGAN >1 SPK --}}
                    @if($isMultiSpk)
                        @foreach($dayShiftDocs as $spkIdx => $spk)
                            @php
                                $spkFinal = !empty($spk['is_hpp_final']);
                                $spkProdukNames = $spk['produk_names'] ?? [];
                                $spkBahanQty = (float) ($spk['bahan_utama_qty'] ?? $spk['singkong_qty'] ?? 0);
                                $spkBahanNilai = (float) ($spk['bahan_utama_nilai'] ?? $spk['singkong_nilai'] ?? 0);
                                $spkWipQty = (float) ($spk['total_wip'] ?? 0);
                                $spkRend = (float) ($spk['rendemen_persen'] ?? 0);
                                $spkMenuId = 'dropdown-spk-' . $spk['produksi_id'];
                                $spkFormattedDate = sprintf('%02d/%02d/%04d', $d['day'], $month, $year);
                                $isLastSpkChild = $loop->last;
                            @endphp
                            <tr class="spk-child-row spk-group-{{ $d['day'] }} {{ $zebraRowClass }} {{ $isLastSpkChild ? 'is-last-child' : '' }}"
                                data-parent-day="{{ $d['day'] }}"
                                data-hpp-state="{{ $rowHppState }}"
                                style="{{ $defaultSpksExpanded ? '' : 'display: none;' }}">
                                {{-- 1. Shift & Entitas (Indentasi Tree Bertingkat) --}}
                                <td>
                                    <div class="spk-tree-branch">
                                        <span class="spk-tree-elbow">&#8627;</span>
                                        <span style="font-size: 0.64rem; font-weight: 700; padding: 0.08rem 0.35rem; border-radius: 3px; background: #ffffff; color: #0f172a; border: 1px solid #cbd5e1;">{{ $spk['pabrik_cd'] ?? 'MFI' }}</span>
                                        <span style="font-size: 0.66rem; font-weight: 700; color: #334155;">Shift {{ $spk['shift_cd'] }}</span>
                                        <span style="font-size: 0.6rem; font-weight: 700; padding: 1px 4px; border-radius: 3px; {{ $spkFinal ? 'background:#f0fdf4; color:#166534; border:1px solid #bbf7d0;' : 'background:#fffbeb; color:#92400e; border:1px solid #fde68a;' }}">
                                            {{ $spkFinal ? 'Final' : 'Belum' }}
                                        </span>
                                    </div>
                                </td>

                                {{-- 2. Produk, Lini & Nomor SPK --}}
                                <td>
                                    <div style="font-size: 0.76rem; font-weight: 600; color: #0f172a; line-height: 1.25;">
                                        @if(!empty($spkProdukNames))
                                            {{ implode(', ', array_slice($spkProdukNames, 0, 2)) }}@if(count($spkProdukNames) > 2) <span style="color: #64748b;">+{{ count($spkProdukNames) - 2 }}</span>@endif
                                        @else
                                            {{ $spk['lini_produksi'] }}
                                        @endif
                                    </div>
                                    <div style="display: flex; align-items: center; gap: 0.35rem; margin-top: 2px; flex-wrap: wrap;">
                                        <span style="font-size: 0.67rem; font-weight: 600; color: #64748b;">{{ $spk['lini_short'] ?? $spk['lini_produksi'] }}</span>
                                        <span style="color: #cbd5e1;">&bull;</span>
                                        <a href="{{ $spkFinal ? route('produksi.hpp.show', $spk['produksi_id']) : route('produksi.show', $spk['produksi_id']) }}"
                                           style="font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace; font-size: 0.66rem; font-weight: 600; color: #475569; text-decoration: none;">
                                            #{{ $spk['produksi_no'] }}
                                        </a>
                                    </div>
                                </td>

                                {{-- 3. Bahan Baku SPK --}}
                                <td style="text-align: right;">
                                    @if($spkBahanQty > 0)
                                        <div style="font-weight: 600; font-size: 0.78rem; color: #334155; font-variant-numeric: tabular-nums;">
                                            {{ number_format($spkBahanQty, 0, ',', '.') }} <span style="font-size: 0.66rem; color: #64748b; font-weight: 400;">kg</span>
                                        </div>
                                        @if($spkFinal && $spkBahanNilai > 0)
                                            <div style="font-size: 0.64rem; color: #64748b;">Rp {{ number_format($spkBahanNilai, 0, ',', '.') }}</div>
                                        @endif
                                    @else
                                        <span style="color: #94a3b8; font-size: 0.72rem;" title="Belum ada input bahan baku utama pada SPK ini">—</span>
                                    @endif
                                </td>

                                {{-- 4. Output WIP SPK --}}
                                <td style="text-align: right;">
                                    <div style="font-weight: 600; font-size: 0.78rem; color: #0f172a; font-variant-numeric: tabular-nums;">
                                        {{ number_format($spkWipQty, 2, ',', '.') }} <span style="font-size: 0.66rem; color: #64748b; font-weight: 400;">kg</span>
                                    </div>
                                    @if(!empty($spk['total_berko_qty']) && $spk['total_berko_qty'] > 0)
                                        <div style="font-size: 0.62rem; color: #b45309; font-weight: 600;">
                                            Berko: {{ number_format($spk['total_berko_qty'], 1, ',', '.') }} kg
                                        </div>
                                    @endif
                                </td>

                                {{-- 5. Rendemen SPK --}}
                                <td style="text-align: center;">
                                    @if($spkRend > 0)
                                        <span style="font-size: 0.72rem; font-weight: 700; color: #334155; font-variant-numeric: tabular-nums;">
                                            {{ number_format($spkRend, 1, ',', '.') }}%
                                        </span>
                                    @else
                                        <span style="color: #94a3b8; font-size: 0.72rem;">—</span>
                                    @endif
                                </td>

                                {{-- 6. Total Biaya SPK --}}
                                <td style="text-align: right;">
                                    @if($spkFinal)
                                        <div style="font-weight: 700; font-size: 0.78rem; color: #0f172a; font-variant-numeric: tabular-nums;">
                                            Rp {{ number_format($spk['final_total_biaya'] ?? $spk['total_biaya'] ?? 0, 0, ',', '.') }}
                                        </div>
                                    @else
                                        <span style="font-size: 0.67rem; font-weight: 600; color: #92400e;">Belum Dihitung</span>
                                    @endif
                                </td>

                                {{-- 7. HPP / Kg SPK --}}
                                <td style="text-align: right;">
                                    @if($spkFinal)
                                        <div style="font-weight: 700; font-size: 0.8rem; color: #0f172a; font-family: monospace; font-variant-numeric: tabular-nums;">
                                            Rp {{ number_format($spk['hpp_utama'] ?? $spk['hpp_per_kg'] ?? 0, 0, ',', '.') }}
                                        </div>
                                        @if(!empty($spk['has_differentiated_hpp']))
                                            <div style="font-size: 0.62rem; color: #dc2626; font-weight: 600;">
                                                Brk: Rp {{ number_format($spk['hpp_berko'], 0, ',', '.') }}
                                            </div>
                                        @endif
                                    @else
                                        <span style="color: #94a3b8;">—</span>
                                    @endif
                                </td>

                                {{-- 8. CTA Per-SPK --}}
                                <td style="text-align: center;">
                                    @if(!$spkFinal)
                                        <a href="{{ route('produksi.hpp.create', ['produksi_id' => $spk['produksi_id']]) }}"
                                           class="btn-loading-trigger"
                                           style="font-size: 0.69rem; font-weight: 700; color: #ffffff; background: #0f172a; border: 1px solid #0f172a; padding: 0.24rem 0.55rem; border-radius: 5px; text-decoration: none; display: inline-block; white-space: nowrap;">
                                            Hitung HPP
                                        </a>
                                    @else
                                        <a href="{{ route('produksi.hpp.show', $spk['produksi_id']) }}"
                                           style="font-size: 0.69rem; font-weight: 600; color: #0f172a; background: #ffffff; border: 1px solid #cbd5e1; padding: 0.22rem 0.52rem; border-radius: 5px; text-decoration: none; display: inline-block; white-space: nowrap;">
                                            Detail HPP
                                        </a>
                                    @endif
                                </td>

                                {{-- 9. Dropdown Aksi Per-SPK --}}
                                <td style="text-align: center; position: relative;">
                                    <button type="button" class="btn-action-trigger" onclick="toggleSmartActionDropdown(this, event, '{{ $spkMenuId }}')" style="padding: 0.22rem 0.48rem; font-size: 0.72rem;">
                                        <span>Aksi</span>
                                        <svg width="11" height="11" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                                    </button>
                                    <div id="{{ $spkMenuId }}" class="action-dropdown-menu">
                                        @if($spkFinal)
                                            <a href="{{ route('produksi.hpp.create', ['produksi_id' => $spk['produksi_id']]) }}" class="action-dropdown-item btn-loading-trigger">
                                                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                                                <span>Hitung Ulang HPP</span>
                                            </a>
                                        @endif
                                        <a href="{{ route('produksi.show', $spk['produksi_id']) }}" class="action-dropdown-item">
                                            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                            <span>Lihat SPK Fisik</span>
                                        </a>
                                        <a href="{{ route('produksi.hpp.terpadu', $spk['produksi_id']) }}" class="action-dropdown-item">
                                            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                            <span>Rincian HPP Terpadu</span>
                                        </a>
                                        @if(Auth::user()->canCreateProduksi())
                                            <a href="{{ route('produksi.adjust', $spk['produksi_id']) }}" class="action-dropdown-item">
                                                <svg width="14" height="14" fill="none" stroke="#d97706" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                                <span>Adjustment HPP</span>
                                            </a>
                                        @endif
                                        <div class="action-dropdown-divider"></div>
                                        <button type="button" class="action-dropdown-item danger-item" onclick="openDeleteProduksiModal({{ $spk['produksi_id'] }}, '{{ $spk['produksi_no'] }}', '{{ $spkFormattedDate }}', '{{ $spk['shift_cd'] }}', '{{ $spk['batch_wip_no'] }}')">
                                            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                            <span>Hapus Data SPK</span>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    @endif

                    @if($isAllFinal)
                    {{-- 2. BARIS DETAIL AKORDION (EXPANDABLE COST AUDIT SHEET KHUSUS HARI FINAL) --}}
                    <tr class="accordion-detail-row" id="detail-row-{{ $d['day'] }}">
                        <td colspan="9" class="accordion-detail-cell">
                            <div class="cost-breakdown-grid">
                                
                                {{-- KOMPARTEMEN 1: BAHAN BAKU UTAMA & MINYAK GORENG --}}
                                <div class="mini-cost-card">
                                    <div class="mini-cost-header">
                                        <div class="mini-cost-title">
                                            <span>1. Bahan Baku &amp; Minyak</span>
                                        </div>
                                        <span class="mini-cost-badge" style="background: #f1f5f9; color: #334155; border: 1px solid #cbd5e1;">Bahan Utama</span>
                                    </div>
                                    <div class="mini-cost-list">
                                        @php
                                            $singkongItems = collect($d['pemakaian_items'] ?? [])->filter(function($it) {
                                                $nm = strtoupper($it['barang_nm'] ?? '');
                                                $cd = strtoupper($it['barang_cd'] ?? '');
                                                return str_contains($nm, 'SINGKONG') || str_starts_with($cd, 'BB-SK') || str_contains($cd, 'SNG') || str_contains($cd, 'SK00');
                                            });
                                            $rekapGradeGroups = [];
                                            foreach ($singkongItems as $sk) {
                                                $gRaw = trim((string) ($sk['grade_cd'] ?? 'A'));
                                                if ($gRaw === '-' || empty($gRaw)) $gRaw = 'A';
                                                $gName = strtoupper($gRaw);
                                                if (!str_starts_with($gName, 'GRADE')) {
                                                    $gName = 'Grade ' . $gName;
                                                }
                                                $qtyVal = (float) ($sk['qty_keluar'] ?? 0);
                                                $rekapGradeGroups[$gName] = ($rekapGradeGroups[$gName] ?? 0) + $qtyVal;
                                            }
                                            $isCampuranRekap = count($rekapGradeGroups) > 1;
                                        @endphp
                                        @if(!empty($d['bahan_utama_items']))
                                            @foreach($d['bahan_utama_items'] as $bItem)
                                                <div class="mini-cost-row">
                                                    <span>{{ $bItem['nama'] }}:</span>
                                                    <strong>{{ number_format((float) $bItem['qty'], 0, ',', '.') }} {{ strtolower($bItem['satuan'] ?? 'kg') }}</strong>
                                                </div>
                                            @endforeach
                                        @else
                                            <div class="mini-cost-row">
                                                <span>Bahan Baku Utama (Kg):</span>
                                                <strong>{{ number_format((float) ($d['bahan_utama_qty'] ?? $d['singkong_qty'] ?? 0), 0, ',', '.') }} kg</strong>
                                            </div>
                                        @endif
                                        @if(!empty($rekapGradeGroups))
                                            <div style="margin: 0.2rem 0 0.45rem 0; padding: 0.25rem 0.45rem; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 4px; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 0.25rem;">
                                                <span style="font-size: 0.7rem; font-weight: 700; color: #475569;">Komposisi:</span>
                                                <div style="display: inline-flex; align-items: center; gap: 0.25rem; flex-wrap: wrap;">
                                                    @if($isCampuranRekap)
                                                        <span style="background: #f1f5f9; color: #0f172a; border: 1px solid #cbd5e1; font-size: 0.65rem; font-weight: 800; padding: 0.1rem 0.35rem; border-radius: 3px;">
                                                            CAMPURAN (MIX)
                                                        </span>
                                                    @endif
                                                    @foreach($rekapGradeGroups as $gName => $gQty)
                                                        <span style="background: #f8fafc; color: #334155; border: 1px solid #cbd5e1; font-size: 0.675rem; font-weight: 700; padding: 0.1rem 0.35rem; border-radius: 3px;">
                                                            {{ $gName }}: {{ number_format($gQty, 0, ',', '.') }} kg
                                                        </span>
                                                    @endforeach
                                                </div>
                                            </div>
                                        @endif
                                        @php
                                            $sawitQtyDisp = (float) ($d['minyak_sawit_qty'] ?? 0);
                                            $kelapaQtyDisp = (float) ($d['minyak_kelapa_qty'] ?? 0);
                                            if ($sawitQtyDisp <= 0 && $kelapaQtyDisp <= 0 && !empty($d['pemakaian_items'])) {
                                                foreach ($d['pemakaian_items'] as $pIt) {
                                                    $pNm = strtoupper($pIt['barang_nm'] ?? '');
                                                    $pQty = (float) ($pIt['qty_keluar'] ?? 0);
                                                    if (str_contains($pNm, 'MINYAK') && str_contains($pNm, 'KELAPA')) {
                                                        $kelapaQtyDisp += $pQty;
                                                    } elseif (str_contains($pNm, 'MINYAK') || str_contains($pNm, 'SAWIT') || str_contains($pNm, 'BARCO')) {
                                                        $sawitQtyDisp += $pQty;
                                                    }
                                                }
                                            }
                                            $totalMinyakQtyDisp = $sawitQtyDisp + $kelapaQtyDisp;
                                            $rasioMinyakDisp = (float) ($d['minyak_rasio_persen'] ?? 0);
                                            if ($rasioMinyakDisp <= 0 && $totalMinyakQtyDisp > 0 && (float) ($d['total_wip_qty'] ?? 0) > 0) {
                                                $rasioMinyakDisp = round(($totalMinyakQtyDisp / (float) $d['total_wip_qty']) * 100, 2);
                                            }
                                        @endphp
                                        <div class="mini-cost-row">
                                            <span>Nilai Bahan Baku Utama:</span>
                                            <strong>Rp {{ number_format((float) ($d['bahan_utama_nilai'] ?? $d['singkong_nilai'] ?? 0), 0, ',', '.') }}</strong>
                                        </div>
                                        @if($sawitQtyDisp > 0)
                                            <div class="mini-cost-row">
                                                <span>Minyak Sawit:</span>
                                                <strong>{{ number_format($sawitQtyDisp, 1, ',', '.') }} kg</strong>
                                            </div>
                                        @endif
                                        @if($kelapaQtyDisp > 0)
                                            <div class="mini-cost-row">
                                                <span>Minyak Kelapa:</span>
                                                <strong>{{ number_format($kelapaQtyDisp, 1, ',', '.') }} kg</strong>
                                            </div>
                                        @endif
                                        @if((float) ($d['minyak_nilai'] ?? 0) > 0)
                                            <div class="mini-cost-row">
                                                <span>Total Biaya Minyak:</span>
                                                <strong>Rp {{ number_format($d['minyak_nilai'], 0, ',', '.') }}</strong>
                                            </div>
                                        @endif
                                        @if($rasioMinyakDisp > 0)
                                            <div class="mini-cost-row">
                                                <span>Rasio Minyak (%):</span>
                                                <strong style="color: #0f172a;">{{ number_format($rasioMinyakDisp, 2, ',', '.') }}%</strong>
                                            </div>
                                        @endif
                                        @if((float) ($d['bumbu_nilai'] ?? 0) > 0 || (float) ($d['bumbu_qty'] ?? 0) > 0)
                                            <div class="mini-cost-row">
                                                <span>Bumbu &amp; Seasoning:</span>
                                                <strong>
                                                    @if(!empty($d['bumbu_qty']) && $d['bumbu_qty'] > 0)
                                                        <span style="font-size: 0.72rem; color: #64748b; font-weight: 600; margin-right: 0.25rem;">
                                                            {{ number_format($d['bumbu_qty'], 1, ',', '.') }} kg
                                                            @if(!empty($d['bumbu_label']))
                                                                ({{ $d['bumbu_label'] }})
                                                            @endif
                                                            &bull;
                                                        </span>
                                                    @endif
                                                    Rp {{ number_format($d['bumbu_nilai'], 0, ',', '.') }}
                                                </strong>
                                            </div>
                                        @endif
                                    </div>
                                </div>

                                {{-- KOMPARTEMEN 2: BAHAN KEMASAN & PACKAGING --}}
                                <div class="mini-cost-card">
                                    <div class="mini-cost-header">
                                        <div class="mini-cost-title">
                                            <span>2. Bahan Kemasan</span>
                                        </div>
                                        <span class="mini-cost-badge" style="background: #f1f5f9; color: #334155; border: 1px solid #cbd5e1;">Packaging</span>
                                    </div>
                                    <div class="mini-cost-list">
                                        @php
                                            $kemasanRows = [
                                                ['label' => 'Karton Baru', 'qty' => (float) ($d['karton_baru_qty'] ?? 0), 'unit' => 'Pcs', 'nilai' => (float) ($d['karton_baru_nilai'] ?? 0)],
                                                ['label' => 'Karton Bekas', 'qty' => (float) ($d['karton_bekas_qty'] ?? 0), 'unit' => 'Pcs', 'nilai' => (float) ($d['karton_bekas_nilai'] ?? 0)],
                                                ['label' => 'Plastik HD 90x100', 'qty' => (float) ($d['plastik_hd_qty'] ?? 0), 'unit' => 'Kg/Lbr', 'nilai' => (float) ($d['plastik_hd_nilai'] ?? 0)],
                                                ['label' => 'Lakban Besar', 'qty' => (float) ($d['lakban_besar_qty'] ?? 0), 'unit' => 'Roll', 'nilai' => (float) ($d['lakban_besar_nilai'] ?? 0)],
                                                ['label' => 'Lakban Kecil', 'qty' => (float) ($d['lakban_kecil_qty'] ?? 0), 'unit' => 'Roll', 'nilai' => (float) ($d['lakban_kecil_nilai'] ?? 0)],
                                                ['label' => 'Tali Rafia', 'qty' => (float) ($d['tali_rafia_qty'] ?? 0), 'unit' => 'Roll', 'nilai' => (float) ($d['tali_rafia_nilai'] ?? 0)],
                                            ];
                                            $activeKemasanRows = array_filter($kemasanRows, fn($kr) => $kr['qty'] > 0 || $kr['nilai'] > 0);
                                        @endphp
                                        @forelse($activeKemasanRows as $kr)
                                            <div class="mini-cost-row">
                                                <span>{{ $kr['label'] }}:</span>
                                                <strong>
                                                    @if($kr['qty'] > 0)
                                                        <span style="font-size: 0.72rem; color: #64748b; font-weight: 600; margin-right: 0.2rem;">{{ number_format($kr['qty'], 0, ',', '.') }} {{ $kr['unit'] }} &bull;</span>
                                                    @endif
                                                    Rp {{ number_format($kr['nilai'], 0, ',', '.') }}
                                                </strong>
                                            </div>
                                        @empty
                                            <div style="font-size: 0.75rem; color: #94a3b8; font-style: italic; padding: 0.35rem 0;">
                                                Tidak ada pemakaian bahan kemasan pada shift ini.
                                            </div>
                                        @endforelse
                                    </div>
                                </div>

                                {{-- KOMPARTEMEN 3: ENERGI GAS CNG & TENAGA KERJA --}}
                                <div class="mini-cost-card">
                                    <div class="mini-cost-header">
                                        <div class="mini-cost-title">
                                            <span>3. Energi &amp; Upah Kerja</span>
                                        </div>
                                        <span class="mini-cost-badge" style="background: #f1f5f9; color: #334155; border: 1px solid #cbd5e1;">Konversi</span>
                                    </div>
                                    <div class="mini-cost-list">
                                        <div class="mini-cost-row">
                                            <span>Meteran Gas (CNG):</span>
                                            <strong>{{ number_format($d['cng_mmbtu'], 3, ',', '.') }} MMBTU</strong>
                                        </div>
                                        <div class="mini-cost-row">
                                            <span>Biaya Gas CNG:</span>
                                            <strong>Rp {{ number_format($d['cng_nilai'], 0, ',', '.') }}</strong>
                                        </div>
                                        <div class="mini-cost-row">
                                            <span>Tenaga Kerja Hadir:</span>
                                            <strong>{{ $d['tk_jumlah_org'] ?? ($d['tk_langsung_org'] + $d['tk_tidak_langsung_org'] + $d['tk_training_org']) }} Orang</strong>
                                        </div>
                                        <div class="mini-cost-row">
                                            <span>Total Upah Kerja:</span>
                                            <strong>Rp {{ number_format($d['tk_total_nilai'], 0, ',', '.') }}</strong>
                                        </div>
                                    </div>
                                </div>

                                {{-- KOMPARTEMEN 4: TOTAL AKUMULASI BIAYA, WIP & HPP --}}
                                <div class="mini-cost-card" style="border-color: #cbd5e1; background: #ffffff;">
                                    <div class="mini-cost-header" style="border-bottom-color: #e2e8f0;">
                                        <div class="mini-cost-title" style="color: #0f172a;">
                                            <span>4. Output WIP, Rendemen &amp; HPP</span>
                                        </div>
                                    </div>
                                    <div class="mini-cost-list">
                                        @if(!empty($d['ifl_qty']) && $d['ifl_qty'] > 0)
                                            <div class="mini-cost-row">
                                                <span style="color: #334155;">• Lini IFM (Indofood):</span>
                                                <strong style="color: #0f172a;">{{ number_format($d['ifl_qty'], 2, ',', '.') }} kg</strong>
                                            </div>
                                        @endif
                                        @php
                                            $manualQty = (float)($d['asin_barco_qty'] ?? 0) + (float)($d['asin_sawit_qty'] ?? 0) + (float)($d['no_salt_qty'] ?? 0) + (float)($d['ucamp_qty'] ?? 0) + (float)($d['balo_gelombang_qty'] ?? 0) + (float)($d['balqi_qty'] ?? 0);
                                        @endphp
                                        @if($manualQty > 0)
                                            <div class="mini-cost-row">
                                                <span style="color: #475569;">• Lini Manual:</span>
                                                <strong style="color: #475569;">{{ number_format($manualQty, 2, ',', '.') }} kg</strong>
                                            </div>
                                            @if(($d['asin_barco_qty'] ?? 0) > 0)
                                                <div class="mini-cost-row" style="padding-left: 0.75rem; font-size: 0.72rem; color: #64748b;">
                                                    <span>– Asin Barco:</span>
                                                    <span>{{ number_format($d['asin_barco_qty'], 2, ',', '.') }} kg</span>
                                                </div>
                                            @endif
                                            @if(($d['asin_sawit_qty'] ?? 0) > 0)
                                                <div class="mini-cost-row" style="padding-left: 0.75rem; font-size: 0.72rem; color: #64748b;">
                                                    <span>– Asin Sawit:</span>
                                                    <span>{{ number_format($d['asin_sawit_qty'], 2, ',', '.') }} kg</span>
                                                </div>
                                            @endif
                                            @if(($d['no_salt_qty'] ?? 0) > 0)
                                                <div class="mini-cost-row" style="padding-left: 0.75rem; font-size: 0.72rem; color: #64748b;">
                                                    <span>– No Salt:</span>
                                                    <span>{{ number_format($d['no_salt_qty'], 2, ',', '.') }} kg</span>
                                                </div>
                                            @endif
                                            @if(($d['ucamp_qty'] ?? 0) > 0)
                                                <div class="mini-cost-row" style="padding-left: 0.75rem; font-size: 0.72rem; color: #64748b;">
                                                    <span>– U/Campur:</span>
                                                    <span>{{ number_format($d['ucamp_qty'], 2, ',', '.') }} kg</span>
                                                </div>
                                            @endif
                                            @if(($d['balo_gelombang_qty'] ?? 0) > 0)
                                                <div class="mini-cost-row" style="padding-left: 0.75rem; font-size: 0.72rem; color: #64748b;">
                                                    <span>– Balo Gelombang:</span>
                                                    <span>{{ number_format($d['balo_gelombang_qty'], 2, ',', '.') }} kg</span>
                                                </div>
                                            @endif
                                            @if(($d['balqi_qty'] ?? 0) > 0)
                                                <div class="mini-cost-row" style="padding-left: 0.75rem; font-size: 0.72rem; color: #64748b;">
                                                    <span>– Bal Q:</span>
                                                    <span>{{ number_format($d['balqi_qty'], 2, ',', '.') }} kg</span>
                                                </div>
                                            @endif
                                        @endif
                                        @if(!empty($d['berko_me_qty']) && $d['berko_me_qty'] > 0)
                                            <div class="mini-cost-row">
                                                <span style="color: #475569;">• Berko Biasa:</span>
                                                <strong style="color: #334155;">{{ number_format($d['berko_qty'], 2, ',', '.') }} kg ({{ number_format($d['berko_biasa_persen'] ?? 0, 1) }}%)</strong>
                                            </div>
                                            <div class="mini-cost-row">
                                                <span style="color: #475569;">• Berko Lengket:</span>
                                                <strong style="color: #334155;">{{ number_format($d['berko_me_qty'], 2, ',', '.') }} kg ({{ number_format($d['berko_me_persen'] ?? 0, 1) }}%)</strong>
                                            </div>
                                            <div class="mini-cost-row">
                                                <span style="color: #0f172a; font-weight: 700;">• Total Berko:</span>
                                                <strong style="color: #0f172a;">{{ number_format($d['total_berko_qty'], 2, ',', '.') }} kg ({{ number_format($d['berko_persen'], 1) }}%)</strong>
                                            </div>
                                        @elseif($d['total_berko_qty'] > 0)
                                            <div class="mini-cost-row">
                                                <span style="color: #475569;">• Berko @if(!empty($d['berko_batch_no']))<small style="font-family: monospace; color: #64748b;">(Batch: {{ $d['berko_batch_no'] }})</small>@endif:</span>
                                                <strong style="color: #0f172a;">{{ number_format($d['total_berko_qty'], 2, ',', '.') }} kg ({{ number_format($d['berko_persen'], 1) }}%)</strong>
                                            </div>
                                        @endif

                                        {{-- TOTAL WIP (AKUMULASI HASIL PRODUKSI) --}}
                                        <div class="mini-cost-row" style="background: #f8fafc; padding: 0.35rem 0.5rem; border-radius: 4px; border: 1px solid #cbd5e1; margin: 0.25rem 0;">
                                            <span style="font-weight: 700; color: #334155; font-size: 0.775rem;">Total WIP (Akumulasi):</span>
                                            <strong style="color: #0f172a; font-size: 0.875rem; font-family: monospace;">{{ number_format($d['total_wip_qty'], 2, ',', '.') }} kg</strong>
                                        </div>

                                        @php
                                            $singkongTipeCard = strtoupper((string) ($d['singkong_tipe'] ?? 'KULIT'));
                                            $rKupasVal = isset($d['rendemen_kupas_persen']) && $d['rendemen_kupas_persen'] > 0
                                                ? (float) $d['rendemen_kupas_persen']
                                                : round($rendemen / 0.711, 2);
                                        @endphp
                                        @if($singkongTipeCard === 'KUPAS')
                                            <div class="mini-cost-row">
                                                <span>Rendemen Kupas:</span>
                                                <strong style="color: #0f172a;">{{ number_format($rKupasVal, 2, ',', '.') }}% <small style="font-size: 0.65rem; color: #64748b;">(44-45%)</small></strong>
                                            </div>
                                            <div class="mini-cost-row">
                                                <span>Setara Kulit:</span>
                                                <strong style="color: #475569;">{{ number_format($rendemen, 2, ',', '.') }}% <small style="font-size: 0.65rem; color: #64748b;">(&ge;33%)</small></strong>
                                            </div>
                                        @elseif($singkongTipeCard === 'CAMPUR')
                                            <div class="mini-cost-row">
                                                <span>Rendemen Setara Kulit:</span>
                                                <strong style="color: #0f172a;">{{ number_format($rendemen, 2, ',', '.') }}% <small style="font-size: 0.65rem; color: #64748b;">(&ge;33%)</small></strong>
                                            </div>
                                            <div class="mini-cost-row">
                                                <span>Setara Kupas:</span>
                                                <strong style="color: #475569;">{{ number_format($rKupasVal, 2, ',', '.') }}% <small style="font-size: 0.65rem; color: #64748b;">(44-45%)</small></strong>
                                            </div>
                                        @else
                                            <div class="mini-cost-row">
                                                <span>Rendemen Kulit:</span>
                                                <strong style="color: #0f172a;">{{ number_format($rendemen, 2, ',', '.') }}% <small style="font-size: 0.65rem; color: #64748b;">(&ge;33%)</small></strong>
                                            </div>
                                        @endif
                                        <div class="mini-cost-divider" style="background: #e2e8f0;"></div>
                                        <div class="mini-cost-row">
                                            <span style="font-weight: 700; color: #334155;">Total Biaya:</span>
                                            <strong style="color: #0f172a; font-size: 0.875rem;">Rp {{ number_format($d['total_biaya_produksi'], 0, ',', '.') }}</strong>
                                        </div>

                                        @if(!empty($d['has_berko']))
                                            {{-- MODEL 2 KOLOM BERDAMPINGAN: HPP UTAMA vs HPP BERKO (MONOKROM) --}}
                                            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.4rem; margin-top: 0.35rem;">
                                                <div style="background: #f8fafc; padding: 0.35rem 0.45rem; border-radius: 4px; border: 1px solid #cbd5e1; text-align: left;">
                                                    <div style="font-size: 0.65rem; font-weight: 700; color: #475569; text-transform: uppercase; letter-spacing: 0.02em;">HPP Utama</div>
                                                    <div style="color: #0f172a; font-size: 0.875rem; font-weight: 800; font-family: monospace; margin-top: 0.1rem; font-variant-numeric: tabular-nums;">
                                                        Rp {{ number_format($d['hpp_utama'], 0, ',', '.') }}
                                                    </div>
                                                    <div style="font-size: 0.6rem; color: #64748b;">/ kg WIP</div>
                                                </div>
                                                <div style="background: #ffffff; padding: 0.35rem 0.45rem; border-radius: 4px; border: 1px solid #cbd5e1; text-align: left;">
                                                    <div style="font-size: 0.65rem; font-weight: 700; color: #475569; text-transform: uppercase; letter-spacing: 0.02em;">HPP Berko</div>
                                                    <div style="color: #334155; font-size: 0.875rem; font-weight: 800; font-family: monospace; margin-top: 0.1rem; font-variant-numeric: tabular-nums;">
                                                        Rp {{ number_format($d['hpp_berko'], 0, ',', '.') }}
                                                    </div>
                                                    <div style="font-size: 0.6rem; color: #64748b;">/ kg Sampingan</div>
                                                </div>
                                            </div>
                                        @else
                                            <div class="mini-cost-row" style="background: #f8fafc; padding: 0.35rem 0.5rem; border-radius: 4px; border: 1px solid #cbd5e1; margin-top: 0.35rem;">
                                                <span style="font-weight: 700; color: #334155; font-size: 0.775rem;">HPP / Kg:</span>
                                                <strong style="color: #0f172a; font-size: 0.95rem; font-family: monospace;">Rp {{ number_format($d['hpp_per_kg'], 0, ',', '.') }}</strong>
                                            </div>
                                        @endif
                                    </div>
                                </div>

                            </div>
                            <div style="margin-top: 0.75rem; padding-top: 0.65rem; border-top: 1px solid #e2e8f0; display: flex; justify-content: flex-end;">
                                <a href="{{ route('produksi.hpp.terpadu', $isMultiSpk ? ['id' => $d['produksi_id'], 'scope' => 'harian'] : $d['produksi_id']) }}"
                                   style="display: inline-flex; align-items: center; gap: 0.35rem; font-size: 0.76rem; font-weight: 700; color: #0f172a; background: #ffffff; border: 1px solid #cbd5e1; padding: 0.32rem 0.75rem; border-radius: 6px; text-decoration: none;">
                                    <span>Buka Rincian HPP Terpadu {{ $isMultiSpk ? 'Keseluruhan Hari Ini' : 'Lengkap' }} &rarr;</span>
                                </a>
                            </div>
                        </td>
                    </tr>
                    @endif
                @else
                    {{-- 3. BARIS HARI LIBUR / TIDAK BEROPERASI --}}
                    @php
                        $isSunday = ($d['hari_nm'] ?? '') === 'Minggu';
                        $isToday = $d['date'] === date('Y-m-d');
                    @endphp
                    <tr class="hpp-empty-day-row" data-hpp-state="empty" style="border-bottom: 1px solid #f1f5f9; background: {{ $isToday ? '#f1f5f9' : ($isSunday ? '#fafafa' : '#ffffff') }};">
                        <td style="padding: 0.5rem 0.85rem; color: {{ $isToday ? '#0f172a' : '#94a3b8' }}; font-weight: {{ $isToday ? '700' : '500' }}; font-size: 0.8rem;">
                            <div style="display: flex; align-items: center; gap: 0.35rem; flex-wrap: wrap;">
                                <span>{{ $d['hari_nm'] }}, {{ date('d M Y', strtotime($d['date'])) }}</span>
                                @if($isToday)
                                    <span style="font-size: 0.65rem; background: #0f172a; color: #ffffff; padding: 1px 6px; border-radius: 4px; font-weight: 700;">Hari Ini</span>
                                @endif
                            </div>
                        </td>
                        <td colspan="8" style="padding: 0.5rem 0.85rem; color: {{ $isToday ? '#475569' : '#94a3b8' }}; font-style: italic; font-size: 0.75rem;">
                            {{ $isToday ? 'Hari ini belum ada kegiatan operasional produksi.' : ($isSunday ? 'Hari Minggu — Libur Rutin Manufaktur' : 'Tidak ada kegiatan operasional produksi.') }}
                        </td>
                    </tr>
                @endif
            @endforeach
            @endif
        </tbody>

        {{-- FOOTER REKAPITULASI TOTAL --}}
        @php
            $cnt = $report['count'] > 0 ? $report['count'] : 1;
            $tot = $report['totals'];
            $finalizedCount = collect($report['days'])->filter(fn($d) => !empty($d['has_data']) && !empty($d['is_hpp_final']))->count();
        @endphp
        @if ($report['count'] > 0)
            <tfoot style="background: #f8fafc; border-top: 2px solid #cbd5e1; font-weight: 700; font-size: 0.825rem;">
                <tr>
                    <td colspan="2" style="padding: 0.75rem 0.85rem; color: #0f172a; text-transform: uppercase; font-size: 0.775rem;">
                        TOTAL AKUMULASI ({{ $finalizedCount > 0 ? $finalizedCount . ' HARI FINAL' : $report['count'] . ' HARI KERJA' }})
                    </td>
                    <td style="text-align: right; padding: 0.75rem 0.85rem; color: #0f172a;">
                        @if($finalizedCount > 0)
                            <div>{{ number_format((float) ($tot['bahan_utama_qty'] ?? $tot['singkong_qty'] ?? 0), 0, ',', '.') }} kg</div>
                            <div style="color: #64748b; font-weight: 500; font-size: 0.675rem;">Rp {{ number_format((float) ($tot['singkong_nilai'] ?? 0), 0, ',', '.') }}</div>
                        @else
                            <span style="color: #94a3b8;">-</span>
                        @endif
                    </td>
                    <td style="text-align: right; padding: 0.75rem 0.85rem; color: #0f172a;">
                        {{ $finalizedCount > 0 ? number_format($tot['total_wip_qty'], 2, ',', '.') . ' kg' : '-' }}
                    </td>
                    <td style="text-align: center; padding: 0.75rem 0.85rem; color: #0f172a;">
                        {{ $finalizedCount > 0 ? number_format($tot['rendemen_persen'], 2, ',', '.') . '%' : '-' }}
                    </td>
                    <td style="text-align: right; padding: 0.75rem 0.85rem; color: #0f172a;">
                        {{ $finalizedCount > 0 ? 'Rp ' . number_format($tot['total_biaya_produksi'], 0, ',', '.') : '-' }}
                    </td>
                    <td style="text-align: right; padding: 0.75rem 0.85rem; color: #0f172a; font-family: monospace;">
                        {{ $finalizedCount > 0 ? 'Rp ' . number_format($tot['hpp_per_kg'], 0, ',', '.') : '-' }}
                    </td>
                    <td></td>
                    <td></td>
                </tr>
            </tfoot>
        @endif
    </table>
</div>

<script>
    window.toggleSpkSubrows = function (day) {
        const rows = document.querySelectorAll('.table-compact-hpp tbody tr.spk-group-' + day);
        const toggleBtn = document.getElementById('btn-spk-toggle-' + day);
        if (!toggleBtn || !rows.length) return;
        const isCurrentlyOpen = toggleBtn.getAttribute('data-expanded') === 'true';
        const nextOpen = !isCurrentlyOpen;
        toggleBtn.setAttribute('data-expanded', nextOpen ? 'true' : 'false');
        rows.forEach(r => {
            r.style.display = nextOpen ? '' : 'none';
        });
    };

    window.filterCompactHppStatus = function (status, btn) {
        const validStatus = (status === 'pending' || status === 'final') ? status : 'all';
        const group = document.getElementById('hppStatusFilterGroup');
        if (group) {
            group.querySelectorAll('.hpp-pill-tab').forEach(b => b.classList.remove('active'));
            const activeBtn = btn || group.querySelector(`.hpp-pill-tab[data-hpp-status="${validStatus}"]`);
            if (activeBtn) activeBtn.classList.add('active');
        }

        const hiddenInput = document.getElementById('hppStatusInput');
        if (hiddenInput) hiddenInput.value = validStatus;

        // Sinkronkan URL & link pemilih pabrik agar status tidak reset saat pindah bulan/pabrik
        try {
            const url = new URL(window.location.href);
            if (validStatus === 'all') {
                url.searchParams.delete('status_hpp');
            } else {
                url.searchParams.set('status_hpp', validStatus);
            }
            window.history.replaceState({}, '', url.toString());

            document.querySelectorAll('.hpp-entity-switcher a.hpp-entity-btn').forEach(a => {
                const aUrl = new URL(a.href, window.location.origin);
                if (validStatus === 'all') {
                    aUrl.searchParams.delete('status_hpp');
                } else {
                    aUrl.searchParams.set('status_hpp', validStatus);
                }
                a.href = aUrl.toString();
            });
        } catch (e) {}

        document.querySelectorAll('.table-compact-hpp tbody tr.main-data-row[data-hpp-state], .table-compact-hpp tbody tr.hpp-empty-day-row[data-hpp-state]').forEach(tr => {
            const st = tr.getAttribute('data-hpp-state');
            if (validStatus === 'all') {
                tr.style.display = '';
            } else {
                tr.style.display = (st === validStatus) ? '' : 'none';
            }
        });

        document.querySelectorAll('.table-compact-hpp tbody tr.spk-child-row[data-parent-day]').forEach(tr => {
            const day = tr.getAttribute('data-parent-day');
            const st = tr.getAttribute('data-hpp-state');
            const toggleBtn = document.getElementById('btn-spk-toggle-' + day);
            const isExpanded = toggleBtn ? (toggleBtn.getAttribute('data-expanded') === 'true') : true;
            const statusMatches = (validStatus === 'all') || (st === validStatus);
            tr.style.display = (statusMatches && isExpanded) ? '' : 'none';
        });

        document.querySelectorAll('.table-compact-hpp tbody tr.accordion-detail-row').forEach(tr => {
            if (validStatus === 'pending') {
                tr.classList.remove('show');
            }
        });
    };

    // Pulihkan filter status saat halaman dimuat ulang (mis. setelah ganti bulan/tahun/pabrik)
    (function () {
        const initStatus = new URLSearchParams(window.location.search).get('status_hpp');
        if (initStatus === 'pending' || initStatus === 'final') {
            window.filterCompactHppStatus(initStatus);
        }
    })();
</script>
