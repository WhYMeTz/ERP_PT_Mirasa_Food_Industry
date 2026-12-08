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

    {{-- KONTEN TABEL RINGKAS (100% FIT DI LAYAR TANPA SCROLL KANAN-KIRI) --}}
    <table class="table-compact-hpp">
        <thead>
            <tr>
                <th style="width: 13%;">Tanggal &amp; Shift</th>
                <th style="width: 17%;">Produk, Lini &amp; Batch</th>
                <th style="width: 12%; text-align: right;">Bahan Baku (Kg)</th>
                <th style="width: 12%; text-align: right;">Total WIP (Kg)</th>
                <th style="width: 9%; text-align: center;">Rendemen</th>
                <th style="width: 14%; text-align: right;">Total Biaya (Rp)</th>
                <th style="width: 11%; text-align: right;">HPP / Kg</th>
                <th style="width: 6%; text-align: center;">Audit</th>
                <th style="width: 8%; text-align: center;">Aksi</th>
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
                        // Status Rendemen Pabrik Mirasa (Target Standar >= 33.0%)
                        $rendemen = (float) $d['rendemen_persen'];
                        if ($rendemen >= 33.0) {
                            $rBadgeBg = '#f0fdf4'; $rBadgeColor = '#166534'; $rBorder = '#bbf7d0';
                        } elseif ($rendemen >= 30.0) {
                            $rBadgeBg = '#fffbeb'; $rBadgeColor = '#92400e'; $rBorder = '#fde68a';
                        } else {
                            $rBadgeBg = '#fef2f2'; $rBadgeColor = '#991b1b'; $rBorder = '#fecaca';
                        }

                        // Lini Produksi Styling
                        $liniUpper = strtoupper($d['lini_produksi'] ?? 'REGULER');
                        $isIfm = str_contains($liniUpper, 'IFM');
                        $isBarco = str_contains($liniUpper, 'BARCO');
                    @endphp

                    @if(!empty($d['is_hpp_final']))
                        {{-- 1. BARIS DATA UTAMA RESMI (SUDAH DIFINALISASI FINANCE) --}}
                        <tr class="main-data-row" id="main-row-{{ $d['day'] }}" data-hpp-state="final">
                        {{-- Tanggal & Shift --}}
                        <td>
                            <div style="font-weight: 700; color: #0f172a; font-size: 0.825rem;">
                                {{ $d['hari_nm'] }}, {{ date('d M Y', strtotime($d['date'])) }}
                            </div>
                            <div style="display: flex; gap: 0.35rem; align-items: center; margin-top: 0.2rem;">
                                @if(!empty($d['shift_cd']))
                                    <span style="font-size: 0.65rem; font-weight: 700; padding: 0.1rem 0.35rem; border-radius: 3px; background: #f1f5f9; color: #334155; border: 1px solid #cbd5e1;" title="Shift {{ $d['shift_cd'] }}">
                                        Shift {{ $d['shift_cd'] }}
                                    </span>
                                @endif
                                <span style="font-size: 0.7rem; color: #64748b;">
                                    Tgl {{ $d['day'] }}
                                </span>
                            </div>
                        </td>

                        {{-- Lini Produksi & No Batch --}}
                        <td>
                            {{-- Nama Produk WIP Utama (Multi-Produk: Singkong, Opak, Rengginang, dll.) --}}
                            @php
                                $produkNames = $d['produk_names'] ?? [];
                                $cleanLiniList = array_map(function($l) {
                                    $u = strtoupper($l);
                                    if (str_contains($u, 'IFM') || str_contains($u, 'IFL') || str_contains($u, 'INDOFOOD')) return 'Lini IFM';
                                    return 'Lini Manual';
                                }, $d['lini_list'] ?? []);
                                $cleanLiniList = array_values(array_unique($cleanLiniList));
                                $liniDisplay = !empty($cleanLiniList) ? implode(' & ', $cleanLiniList) : (str_contains(strtoupper($d['lini_produksi'] ?? ''), 'IFM') ? 'Lini IFM' : 'Lini Manual');
                            @endphp
                            @if(!empty($produkNames))
                                <div style="font-size: 0.8rem; font-weight: 700; color: #0f172a; line-height: 1.25;">
                                    {{ implode(', ', array_slice($produkNames, 0, 2)) }}@if(count($produkNames) > 2) <span style="color: #64748b; font-weight: 500;">+{{ count($produkNames) - 2 }}</span>@endif
                                </div>
                                <div style="font-size: 0.7rem; color: #64748b; font-weight: 600; margin-top: 1px;">{{ $liniDisplay }}</div>
                            @else
                                <div style="font-size: 0.775rem; font-weight: 700; color: #0f172a; line-height: 1.25;">
                                    {{ $liniDisplay }}
                                </div>
                            @endif

                            {{-- Daftar Batch: Batch WIP Utama & Batch Berko (jika ada) --}}
                            <div style="display: flex; flex-wrap: wrap; gap: 0.25rem; align-items: center; margin-top: 0.25rem;">
                                @foreach($d['main_batches'] ?? [] as $mb)
                                    @if(!empty($mb) && $mb !== '-')
                                        <span style="display: inline-flex; align-items: center; gap: 0.25rem; font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace; font-size: 0.68rem; font-weight: 700; color: #334155; background: #f8fafc; border: 1px solid #cbd5e1; padding: 1.5px 6px; border-radius: 4px; white-space: nowrap; line-height: 1.2;" title="Nomor Batch WIP Utama">
                                            <span>{{ $mb }}</span>
                                        </span>
                                    @endif
                                @endforeach

                                @foreach($d['berko_batches'] ?? [] as $bb)
                                    @if(!empty($bb) && $bb !== '-')
                                        <span style="display: inline-flex; align-items: center; gap: 0.25rem; font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace; font-size: 0.68rem; font-weight: 700; color: #475569; background: #f1f5f9; border: 1px solid #cbd5e1; padding: 1.5px 6px; border-radius: 4px; white-space: nowrap; line-height: 1.2;" title="Nomor Batch Fisik Berko">
                                            <span style="color: #64748b; font-size: 0.62rem; font-weight: 800; text-transform: uppercase;">BRK:</span>
                                            <span>{{ $bb }}</span>
                                        </span>
                                    @endif
                                @endforeach
                            </div>

                            {{-- Nomor Dokumen Transaksi Sistem & Badge Entitas --}}
                            <div style="margin-top: 0.25rem; display: flex; align-items: center; gap: 0.35rem; flex-wrap: wrap;">
                                @if(!empty($d['entity_summary']['has_mfi']))
                                    <span style="font-size: 0.625rem; font-weight: 800; background: #f1f5f9; color: #0f172a; border: 1px solid #cbd5e1; padding: 1px 5px; border-radius: 3px;" title="PT Mirasa Food Industry">MFI</span>
                                @endif
                                @if(!empty($d['entity_summary']['has_bmb']))
                                    <span style="font-size: 0.625rem; font-weight: 800; background: #f1f5f9; color: #0f172a; border: 1px solid #cbd5e1; padding: 1px 5px; border-radius: 3px;" title="CV Bahtera Mandiri Bersama">BMB</span>
                                @endif
                                @if(!empty($d['primary_produksi_no'] ?? $d['produksi_no']))
                                    <a href="{{ route('produksi.hpp.show', $d['produksi_id']) }}" style="font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace; font-size: 0.65rem; color: #64748b; text-decoration: none; display: inline-flex; align-items: center; gap: 0.2rem; white-space: nowrap;" title="Lihat Lembar HPP {{ $d['primary_produksi_no'] ?? $d['produksi_no'] }}">
                                        <span style="color: #94a3b8;">#</span>
                                        <span style="font-weight: 600; color: #475569;">{{ $d['primary_produksi_no'] ?? $d['produksi_no'] }}</span>
                                    </a>
                                @endif
                            </div>
                        </td>

                        {{-- Bahan Baku Utama (Kg & Nilai - Universal Multi-Produk) --}}
                        @php
                            $rowBahanQty = (float) ($d['bahan_utama_qty'] ?? $d['singkong_qty'] ?? 0);
                            $rowBahanNilai = (float) ($d['bahan_utama_nilai'] ?? $d['singkong_nilai'] ?? 0);
                        @endphp
                        <td style="text-align: right;">
                            <div style="font-weight: 700; font-size: 0.875rem; color: #0f172a; font-variant-numeric: tabular-nums;">
                                {{ number_format($rowBahanQty, 0, ',', '.') }} <span style="font-size: 0.7rem; color: #64748b; font-weight: 400;">kg</span>
                            </div>
                            <div style="color: #64748b; font-size: 0.675rem; font-variant-numeric: tabular-nums;">
                                Rp {{ number_format($rowBahanNilai, 0, ',', '.') }}
                            </div>
                        </td>

                        {{-- Hasil Jadi WIP (Kg) --}}
                        <td style="text-align: right;">
                            <div style="font-weight: 700; font-size: 0.875rem; color: #0f172a; font-variant-numeric: tabular-nums;">
                                {{ number_format($d['total_wip_qty'], 2, ',', '.') }} <span style="font-size: 0.7rem; color: #64748b; font-weight: 400;">kg</span>
                            </div>
                            @if(!empty($d['total_berko_qty']) && $d['total_berko_qty'] > 0)
                                <div style="color: #b45309; font-size: 0.65rem; font-weight: 600;" title="Hasil Berko: {{ number_format($d['total_berko_qty'], 2, ',', '.') }} kg ({{ number_format($d['berko_persen'], 1) }}%) @if(!empty($d['berko_me_qty']) && $d['berko_me_qty'] > 0)&#10;Biasa: {{ number_format($d['berko_qty'], 1, ',', '.') }} kg ({{ number_format($d['berko_biasa_persen'] ?? 0, 1) }}%)&#10;Lengket: {{ number_format($d['berko_me_qty'], 1, ',', '.') }} kg ({{ number_format($d['berko_me_persen'] ?? 0, 1) }}%)@endif">
                                    Berko: {{ number_format($d['total_berko_qty'], 1, ',', '.') }} kg ({{ number_format($d['berko_persen'], 1) }}%)
                                    @if(!empty($d['berko_me_qty']) && $d['berko_me_qty'] > 0)
                                        <div style="font-size: 0.62rem; color: #9a3412; font-weight: 500;">
                                            (Lgt: {{ number_format($d['berko_me_qty'], 1, ',', '.') }} kg / {{ number_format($d['berko_me_persen'] ?? 0, 1) }}%)
                                        </div>
                                    @endif
                                </div>
                            @elseif(!empty($d['berko_persen']) && $d['berko_persen'] > 0)
                                <div style="color: #94a3b8; font-size: 0.65rem;">
                                    Berko: {{ number_format($d['berko_persen'], 1) }}%
                                </div>
                            @endif
                        </td>

                        {{-- Rendemen (%) --}}
                        <td style="text-align: center;">
                            @php
                                $rKupasVal = round($rendemen / 0.711, 2);
                            @endphp
                            <span style="display: inline-block; font-weight: 700; font-size: 0.775rem; background: {{ $rBadgeBg }}; color: {{ $rBadgeColor }}; border: 1px solid {{ $rBorder }}; padding: 0.2rem 0.5rem; border-radius: 4px; font-variant-numeric: tabular-nums;" title="Rendemen Kulit: {{ number_format($rendemen, 2, ',', '.') }}% (Std >= 33%) | Setara Kupas: {{ number_format($rKupasVal, 2, ',', '.') }}% (Std 44-45%)">
                                {{ number_format($rendemen, 2, ',', '.') }}%
                            </span>
                        </td>

                        {{-- Total Biaya Produksi --}}
                        <td style="text-align: right;">
                            <div style="font-weight: 700; font-size: 0.875rem; color: #0f172a; font-variant-numeric: tabular-nums;">
                                Rp {{ number_format($d['total_biaya_produksi'], 0, ',', '.') }}
                            </div>
                        </td>

                        {{-- HPP / Kg --}}
                        <td style="text-align: right;">
                            <div style="font-weight: 800; font-size: 0.925rem; color: #0f172a; font-family: monospace; font-variant-numeric: tabular-nums;">
                                Rp {{ number_format($d['hpp_utama'] ?? $d['hpp_per_kg'], 0, ',', '.') }}
                            </div>
                            @if(!empty($d['has_berko']) && abs(($d['hpp_utama'] ?? 0) - ($d['hpp_berko'] ?? 0)) > 0.01)
                                <div style="font-size: 0.65rem; color: #dc2626; font-weight: 600;">
                                    Berko: Rp {{ number_format($d['hpp_berko'], 0, ',', '.') }}
                                </div>
                            @endif
                        </td>

                        {{-- Aksi Expand Akordion (Audit Rincian Biaya) --}}
                        <td style="text-align: center;">
                            <button type="button" class="btn-accordion-toggle" onclick="toggleCostAccordion({{ $d['day'] }}, this)" title="Tampilkan rincian audit komponen biaya akuntansi">
                                <span>Audit</span>
                                <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                            </button>
                        </td>

                        {{-- Smart Action Dropdown (Sesuai Standar AGENTS.md & Bagian Lain) --}}
                        <td style="text-align: center; position: relative;">
                            @if(!empty($d['produksi_id']))
                                @php
                                    $compactMenuId = 'dropdown-compact-' . $d['produksi_id'];
                                    $formattedDate = sprintf('%02d/%02d/%04d', $d['day'], $month, $year);
                                @endphp
                                <button type="button" class="btn-action-trigger" onclick="toggleSmartActionDropdown(this, event, '{{ $compactMenuId }}')">
                                    <span>Aksi</span>
                                    <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                                </button>
                                <div id="{{ $compactMenuId }}" class="action-dropdown-menu">
                                    @if(empty($d['is_hpp_final']))
                                        <a href="{{ route('produksi.hpp.create', ['produksi_id' => $d['produksi_id']]) }}" class="action-dropdown-item" style="color: #0284c7; font-weight: 700; background: #f0f9ff;">
                                            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                                            <span>Tetapkan Lembar HPP</span>
                                        </a>
                                    @endif
                                    @if(!empty($d['entity_summary']['is_multi']))
                                        @if(!empty($d['entity_summary']['mfi']['exists']))
                                            <a href="{{ route('produksi.hpp.show', $d['entity_summary']['mfi']['produksi_id']) }}" class="action-dropdown-item">
                                                <svg width="14" height="14" fill="none" stroke="#1d4ed8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                                <span>Lembar HPP MFI (#{{ $d['entity_summary']['mfi']['produksi_no'] }})</span>
                                            </a>
                                        @endif
                                        @if(!empty($d['entity_summary']['bmb']['exists']))
                                            <a href="{{ route('produksi.hpp.show', $d['entity_summary']['bmb']['produksi_id']) }}" class="action-dropdown-item">
                                                <svg width="14" height="14" fill="none" stroke="#7e22ce" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                                <span>Lembar HPP BMB (#{{ $d['entity_summary']['bmb']['produksi_no'] }})</span>
                                            </a>
                                        @endif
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

                    {{-- 2. BARIS DETAIL AKORDION (EXPANDABLE COST AUDIT SHEET) --}}
                    <tr class="accordion-detail-row" id="detail-row-{{ $d['day'] }}">
                        <td colspan="9" class="accordion-detail-cell">
                            <div class="cost-breakdown-grid">
                                
                                {{-- KOMPARTEMEN 1: BAHAN BAKU UTAMA & MINYAK GORENG --}}
                                <div class="mini-cost-card">
                                    <div class="mini-cost-header">
                                        <div class="mini-cost-title">
                                            <span>1. Bahan Baku &amp; Minyak</span>
                                        </div>
                                        <span class="mini-cost-badge" style="background: #f0fdf4; color: #166534; border: 1px solid #bbf7d0;">Bahan Utama</span>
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
                                        <div class="mini-cost-row">
                                            <span>Nilai Bahan Baku Utama:</span>
                                            <strong>Rp {{ number_format((float) ($d['bahan_utama_nilai'] ?? $d['singkong_nilai'] ?? 0), 0, ',', '.') }}</strong>
                                        </div>
                                        <div class="mini-cost-row">
                                            <span>Minyak Sawit:</span>
                                            <strong>{{ number_format($d['minyak_sawit_qty'], 1, ',', '.') }} kg</strong>
                                        </div>
                                        <div class="mini-cost-row">
                                            <span>Minyak Kelapa:</span>
                                            <strong style="color: {{ $d['minyak_kelapa_qty'] > 0 ? '#92400e' : '#64748b' }};">{{ number_format($d['minyak_kelapa_qty'], 1, ',', '.') }} kg</strong>
                                        </div>
                                        <div class="mini-cost-row">
                                            <span>Total Biaya Minyak:</span>
                                            <strong>Rp {{ number_format($d['minyak_nilai'], 0, ',', '.') }}</strong>
                                        </div>
                                        <div class="mini-cost-row">
                                            <span>Rasio Minyak (%):</span>
                                            <strong style="color: #002060;">{{ number_format($d['minyak_rasio_persen'], 2, ',', '.') }}%</strong>
                                        </div>
                                        <div class="mini-cost-row" style="{{ !empty($d['bumbu_nilai']) && $d['bumbu_nilai'] > 0 ? 'background: #faf5ff; border-radius: 4px; padding: 2px 5px; margin: 2px 0;' : '' }}">
                                            <span style="{{ !empty($d['bumbu_nilai']) && $d['bumbu_nilai'] > 0 ? 'font-weight: 700; color: #6b21a8;' : '' }}">
                                                Bumbu &amp; Seasoning:
                                            </span>
                                            <strong>
                                                @if(!empty($d['bumbu_qty']) && $d['bumbu_qty'] > 0)
                                                    <span style="font-size: 0.72rem; color: #7e22ce; font-weight: 700; margin-right: 0.25rem;">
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
                                    </div>
                                </div>

                                {{-- KOMPARTEMEN 2: BAHAN KEMASAN & PACKAGING --}}
                                <div class="mini-cost-card">
                                    <div class="mini-cost-header">
                                        <div class="mini-cost-title">
                                            <span>2. Bahan Kemasan</span>
                                        </div>
                                        <span class="mini-cost-badge" style="background: #eff6ff; color: #1e40af; border: 1px solid #bfdbfe;">Packaging</span>
                                    </div>
                                    <div class="mini-cost-list">
                                        <div class="mini-cost-row">
                                            <span>Karton Baru:</span>
                                            <strong>
                                                @if(!empty($d['karton_baru_qty']) && $d['karton_baru_qty'] > 0)
                                                    <span style="font-size: 0.72rem; color: #0284c7; font-weight: 600; margin-right: 0.2rem;">{{ number_format($d['karton_baru_qty'], 0, ',', '.') }} Pcs &bull;</span>
                                                @endif
                                                Rp {{ number_format($d['karton_baru_nilai'], 0, ',', '.') }}
                                            </strong>
                                        </div>
                                        <div class="mini-cost-row">
                                            <span>Karton Bekas:</span>
                                            <strong>
                                                @if(!empty($d['karton_bekas_qty']) && $d['karton_bekas_qty'] > 0)
                                                    <span style="font-size: 0.72rem; color: #0284c7; font-weight: 600; margin-right: 0.2rem;">{{ number_format($d['karton_bekas_qty'], 0, ',', '.') }} Pcs &bull;</span>
                                                @endif
                                                Rp {{ number_format($d['karton_bekas_nilai'], 0, ',', '.') }}
                                            </strong>
                                        </div>
                                        <div class="mini-cost-row">
                                            <span>Plastik HD 90x100:</span>
                                            <strong>
                                                @if(!empty($d['plastik_hd_qty']) && $d['plastik_hd_qty'] > 0)
                                                    <span style="font-size: 0.72rem; color: #0284c7; font-weight: 600; margin-right: 0.2rem;">{{ number_format($d['plastik_hd_qty'], 0, ',', '.') }} Lbr &bull;</span>
                                                @endif
                                                Rp {{ number_format($d['plastik_hd_nilai'], 0, ',', '.') }}
                                            </strong>
                                        </div>
                                        <div class="mini-cost-row">
                                            <span>Lakban Besar:</span>
                                            <strong>
                                                @if(!empty($d['lakban_besar_qty']) && $d['lakban_besar_qty'] > 0)
                                                    <span style="font-size: 0.72rem; color: #0284c7; font-weight: 600; margin-right: 0.2rem;">{{ number_format($d['lakban_besar_qty'], 0, ',', '.') }} Roll &bull;</span>
                                                @endif
                                                Rp {{ number_format($d['lakban_besar_nilai'], 0, ',', '.') }}
                                            </strong>
                                        </div>
                                        <div class="mini-cost-row">
                                            <span>Lakban Kecil:</span>
                                            <strong>
                                                @if(!empty($d['lakban_kecil_qty']) && $d['lakban_kecil_qty'] > 0)
                                                    <span style="font-size: 0.72rem; color: #0284c7; font-weight: 600; margin-right: 0.2rem;">{{ number_format($d['lakban_kecil_qty'], 0, ',', '.') }} Roll &bull;</span>
                                                @endif
                                                Rp {{ number_format($d['lakban_kecil_nilai'], 0, ',', '.') }}
                                            </strong>
                                        </div>
                                        <div class="mini-cost-row">
                                            <span>Tali Rafia:</span>
                                            <strong>
                                                @if(!empty($d['tali_rafia_qty']) && $d['tali_rafia_qty'] > 0)
                                                    <span style="font-size: 0.72rem; color: #0284c7; font-weight: 600; margin-right: 0.2rem;">{{ number_format($d['tali_rafia_qty'], 0, ',', '.') }} Roll &bull;</span>
                                                @endif
                                                Rp {{ number_format($d['tali_rafia_nilai'], 0, ',', '.') }}
                                            </strong>
                                        </div>
                                    </div>
                                </div>

                                {{-- KOMPARTEMEN 3: ENERGI GAS CNG & TENAGA KERJA --}}
                                <div class="mini-cost-card">
                                    <div class="mini-cost-header">
                                        <div class="mini-cost-title">
                                            <span>3. Energi &amp; Upah Kerja</span>
                                        </div>
                                        <span class="mini-cost-badge" style="background: #fefce8; color: #854d0e; border: 1px solid #fef08a;">Konversi</span>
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
                                                <span style="color: #0369a1;">• Lini IFM (Indofood):</span>
                                                <strong style="color: #0369a1;">{{ number_format($d['ifl_qty'], 2, ',', '.') }} kg</strong>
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
                                                <span style="color: #b91c1c;">• Berko Biasa:</span>
                                                <strong style="color: #b91c1c;">{{ number_format($d['berko_qty'], 2, ',', '.') }} kg ({{ number_format($d['berko_biasa_persen'] ?? 0, 1) }}%)</strong>
                                            </div>
                                            <div class="mini-cost-row">
                                                <span style="color: #b91c1c;">• Berko Lengket:</span>
                                                <strong style="color: #b91c1c;">{{ number_format($d['berko_me_qty'], 2, ',', '.') }} kg ({{ number_format($d['berko_me_persen'] ?? 0, 1) }}%)</strong>
                                            </div>
                                            <div class="mini-cost-row">
                                                <span style="color: #b91c1c; font-weight: 700;">• Total Berko:</span>
                                                <strong style="color: #b91c1c;">{{ number_format($d['total_berko_qty'], 2, ',', '.') }} kg ({{ number_format($d['berko_persen'], 1) }}%)</strong>
                                            </div>
                                        @elseif($d['total_berko_qty'] > 0)
                                            <div class="mini-cost-row">
                                                <span style="color: #b91c1c;">• Berko @if(!empty($d['berko_batch_no']))<small style="font-family: monospace; color: #9a3412;">(Batch: {{ $d['berko_batch_no'] }})</small>@endif:</span>
                                                <strong style="color: #b91c1c;">{{ number_format($d['total_berko_qty'], 2, ',', '.') }} kg ({{ number_format($d['berko_persen'], 1) }}%)</strong>
                                            </div>
                                        @endif

                                        {{-- TOTAL WIP (AKUMULASI HASIL PRODUKSI) --}}
                                        <div class="mini-cost-row" style="background: #e0f2fe; padding: 0.35rem 0.5rem; border-radius: 4px; border: 1px solid #bae6fd; margin: 0.25rem 0;">
                                            <span style="font-weight: 800; color: #0369a1; font-size: 0.775rem;">Total WIP (Akumulasi):</span>
                                            <strong style="color: #0284c7; font-size: 0.9rem; font-family: monospace;">{{ number_format($d['total_wip_qty'], 2, ',', '.') }} kg</strong>
                                        </div>

                                        <div class="mini-cost-row">
                                            @php
                                                $rKupasVal = round($rendemen / 0.711, 2);
                                            @endphp
                                            <span>Rendemen Kulit:</span>
                                            <strong style="color: {{ $rBadgeColor }};">{{ number_format($rendemen, 2, ',', '.') }}% <small style="font-size: 0.65rem; color: #64748b;">(&ge;33%)</small></strong>
                                        </div>
                                        <div class="mini-cost-row">
                                            <span>Setara Kupas:</span>
                                            <strong style="color: #0284c7;">{{ number_format($rKupasVal, 2, ',', '.') }}% <small style="font-size: 0.65rem; color: #64748b;">(44-45%)</small></strong>
                                        </div>
                                        <div class="mini-cost-divider" style="background: #fde047;"></div>
                                        <div class="mini-cost-row">
                                            <span style="font-weight: 700; color: #713f12;">Total Biaya:</span>
                                            <strong style="color: #713f12; font-size: 0.875rem;">Rp {{ number_format($d['total_biaya_produksi'], 0, ',', '.') }}</strong>
                                        </div>

                                        @if(!empty($d['has_berko']))
                                            {{-- MODEL 2 KOLOM BERDAMPINGAN: HPP UTAMA vs HPP BERKO --}}
                                            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.4rem; margin-top: 0.35rem;">
                                                <div style="background: #ffffff; padding: 0.35rem 0.45rem; border-radius: 4px; border: 1px solid #bae6fd; text-align: left;">
                                                    <div style="font-size: 0.65rem; font-weight: 800; color: #0369a1; text-transform: uppercase; letter-spacing: 0.02em;">HPP Utama</div>
                                                    <div style="color: #0284c7; font-size: 0.875rem; font-weight: 800; font-family: monospace; margin-top: 0.1rem; font-variant-numeric: tabular-nums;">
                                                        Rp {{ number_format($d['hpp_utama'], 0, ',', '.') }}
                                                    </div>
                                                    <div style="font-size: 0.6rem; color: #64748b;">/ kg WIP</div>
                                                </div>
                                                <div style="background: #ffffff; padding: 0.35rem 0.45rem; border-radius: 4px; border: 1px solid #fecaca; text-align: left;">
                                                    <div style="font-size: 0.65rem; font-weight: 800; color: #991b1b; text-transform: uppercase; letter-spacing: 0.02em;">HPP Berko</div>
                                                    <div style="color: #dc2626; font-size: 0.875rem; font-weight: 800; font-family: monospace; margin-top: 0.1rem; font-variant-numeric: tabular-nums;">
                                                        Rp {{ number_format($d['hpp_berko'], 0, ',', '.') }}
                                                    </div>
                                                    <div style="font-size: 0.6rem; color: #64748b;">/ kg Sampingan</div>
                                                </div>
                                            </div>
                                        @else
                                            <div class="mini-cost-row" style="background: #ffffff; padding: 0.35rem 0.5rem; border-radius: 4px; border: 1px solid #fef08a; margin-top: 0.35rem;">
                                                <span style="font-weight: 800; color: #0f172a; font-size: 0.775rem;">HPP / Kg:</span>
                                                <strong style="color: #047857; font-size: 1rem; font-family: monospace;">Rp {{ number_format($d['hpp_per_kg'], 0, ',', '.') }}</strong>
                                            </div>
                                        @endif
                                    </div>
                                </div>

                            </div>
                        </td>
                    </tr>
                    @else
                        @if(!empty($d['is_hpp_partial']))
                            {{-- 2. BARIS OPERASIONAL PARSIAL: SEBAGIAN SHIFT/LINI SUDAH FINAL, SEBAGIAN BELUM --}}
                            <tr class="main-data-row" data-hpp-state="pending" style="background: #f8fafc; border-bottom: 1px solid #cbd5e1;">
                                {{-- Tanggal & Shift --}}
                                <td>
                                    <div style="font-weight: 700; color: #0f172a; font-size: 0.825rem;">
                                        {{ $d['hari_nm'] }}, {{ date('d M Y', strtotime($d['date'])) }}
                                    </div>
                                    <div style="margin-top: 0.35rem;">
                                        <span style="font-size: 0.685rem; font-weight: 700; color: #a16207; background: #fefce8; border: 1px solid #fde047; padding: 2px 7px; border-radius: 4px; display: inline-block; letter-spacing: 0.02em;">
                                            Parsial ({{ $d['finalized_spk_count'] }}/{{ $d['total_spk_count'] }})
                                        </span>
                                    </div>
                                </td>

                                {{-- Colspan 7: Rincian Dokumen Parsial --}}
                                <td colspan="7" style="padding: 0.65rem 0.85rem; vertical-align: middle;">
                                    <div style="display: flex; flex-direction: column; gap: 0.45rem;">
                                        <div style="font-size: 0.775rem; font-weight: 600; color: #475569;">
                                            Dokumen Produksi Harian ({{ $d['finalized_spk_count'] }} dari {{ $d['total_spk_count'] }} telah difinalisasi)
                                        </div>

                                        {{-- Daftar Shift Final vs Pending --}}
                                        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 0.5rem;">
                                            {{-- Shift yang sudah Final --}}
                                            @foreach($d['finalized_spks'] as $fSpk)
                                                <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 6px; padding: 0.45rem 0.75rem; display: flex; align-items: center; justify-content: space-between; gap: 0.65rem;">
                                                    <div>
                                                        <div style="display: flex; align-items: center; gap: 0.4rem;">
                                                            <span style="font-size: 0.65rem; font-weight: 700; padding: 1px 5px; border-radius: 3px; background: #f0fdf4; color: #166534; border: 1px solid #bbf7d0;">FINAL</span>
                                                            <span style="font-size: 0.775rem; font-weight: 600; color: #0f172a;">Shift {{ $fSpk['shift_cd'] }} &bull; {{ $fSpk['lini_produksi'] }}</span>
                                                        </div>
                                                        <div style="font-size: 0.725rem; color: #64748b; margin-top: 2px;">
                                                            {{ $fSpk['produksi_no'] }} &bull; {{ number_format($fSpk['total_wip'], 1, ',', '.') }} kg &bull; <strong>Rp {{ number_format($fSpk['hpp_per_kg'], 0, ',', '.') }}/kg</strong>
                                                        </div>
                                                    </div>
                                                    <a href="{{ route('produksi.hpp.show', $fSpk['produksi_id']) }}" style="font-size: 0.725rem; color: #0f172a; font-weight: 600; text-decoration: none; padding: 0.25rem 0.6rem; border-radius: 5px; border: 1px solid #cbd5e1; background: #ffffff; white-space: nowrap;">
                                                        Detail HPP
                                                    </a>
                                                </div>
                                            @endforeach

                                            {{-- Shift yang masih Pending --}}
                                            @foreach($d['pending_spks'] as $pSpk)
                                                <div style="background: #ffffff; border: 1px solid #cbd5e1; border-radius: 6px; padding: 0.45rem 0.75rem; display: flex; align-items: center; justify-content: space-between; gap: 0.65rem;">
                                                    <div>
                                                        <div style="display: flex; align-items: center; gap: 0.4rem; flex-wrap: wrap;">
                                                            <span style="font-size: 0.64rem; font-weight: 700; padding: 1px 5px; border-radius: 3px; background: #f1f5f9; color: #334155; border: 1px solid #cbd5e1;">{{ $pSpk['pabrik_cd'] ?? 'MFI' }}</span>
                                                            <span style="font-size: 0.64rem; font-weight: 700; padding: 1px 5px; border-radius: 3px; background: #fffbeb; color: #92400e; border: 1px solid #fde68a;">BELUM FINAL</span>
                                                            <span style="font-size: 0.775rem; font-weight: 600; color: #0f172a;">Shift {{ $pSpk['shift_cd'] }} &bull; {{ $pSpk['lini_short'] ?? $pSpk['lini_produksi'] }}</span>
                                                        </div>
                                                        <div style="font-size: 0.725rem; color: #64748b; margin-top: 2px;">
                                                            {{ $pSpk['produksi_no'] }} &bull; {{ number_format($pSpk['total_wip'], 1, ',', '.') }} kg
                                                        </div>
                                                    </div>
                                                    <a href="{{ route('produksi.hpp.create', ['produksi_id' => $pSpk['produksi_id']]) }}" 
                                                       style="font-size: 0.725rem; font-weight: 600; color: #ffffff; background: #0f172a; border: 1px solid #0f172a; padding: 0.28rem 0.7rem; border-radius: 6px; text-decoration: none; display: inline-flex; align-items: center; gap: 0.3rem; white-space: nowrap;">
                                                        <span>Kalkulasi HPP</span>
                                                    </a>
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>
                                </td>

                                {{-- Aksi Dropdown --}}
                                <td style="text-align: center; position: relative; vertical-align: middle;">
                                    @php
                                        $partialMenuId = 'dropdown-partial-' . $d['day'];
                                        $formattedDate = sprintf('%02d/%02d/%04d', $d['day'], $month, $year);
                                    @endphp
                                    <button type="button" class="btn-action-trigger" onclick="toggleSmartActionDropdown(this, event, '{{ $partialMenuId }}')">
                                        <span>Aksi</span>
                                        <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                                    </button>
                                    <div id="{{ $partialMenuId }}" class="action-dropdown-menu">
                                        @foreach($d['pending_spks'] as $pSpk)
                                            <a href="{{ route('produksi.hpp.create', ['produksi_id' => $pSpk['produksi_id']]) }}" class="action-dropdown-item" style="color: #0f172a; font-weight: 700; background: #f8fafc;">
                                                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                                                <span>Tarik Shift {{ $pSpk['shift_cd'] }} ({{ $pSpk['lini_produksi'] }})</span>
                                            </a>
                                        @endforeach
                                        @foreach($d['finalized_spks'] as $fSpk)
                                            <a href="{{ route('produksi.hpp.show', $fSpk['produksi_id']) }}" class="action-dropdown-item">
                                                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                                <span>Lihat HPP Shift {{ $fSpk['shift_cd'] }}</span>
                                            </a>
                                            <a href="{{ route('produksi.hpp.terpadu', $fSpk['produksi_id']) }}" class="action-dropdown-item">
                                                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                                <span>HPP Terpadu Shift {{ $fSpk['shift_cd'] }}</span>
                                            </a>
                                        @endforeach
                                    </div>
                                </td>
                            </tr>
                        @else
                            {{-- 3. BARIS OPERASIONAL FISIK TERCATAT, LEMBAR HPP BELUM DIFINALISASI FINANCE SAMA SEKALI --}}
                            @php
                                $pendingDayDocs = $d['shift_records'] ?? [];
                                $isMultiPendingDay = count($pendingDayDocs) > 1;
                                $firstDocPabrik = $pendingDayDocs[0]['pabrik_cd'] ?? 'MFI';
                            @endphp
                            <tr class="main-data-row" data-hpp-state="pending" style="background: #f8fafc; border-bottom: 1px solid #e2e8f0;">
                            {{-- Tanggal & Shift --}}
                            <td>
                                <div style="font-weight: 700; color: #0f172a; font-size: 0.825rem;">
                                    {{ $d['hari_nm'] }}, {{ date('d M Y', strtotime($d['date'])) }}
                                </div>
                                <div style="display: flex; gap: 0.35rem; align-items: center; margin-top: 0.2rem; flex-wrap: wrap;">
                                    @if(!empty($d['shift_cd']))
                                        <span style="font-size: 0.65rem; font-weight: 700; padding: 0.1rem 0.35rem; border-radius: 3px; background: #f1f5f9; color: #334155; border: 1px solid #cbd5e1;" title="Shift {{ $d['shift_cd'] }}">
                                            Shift {{ $d['shift_cd'] }}
                                        </span>
                                    @endif
                                    <span style="font-size: 0.7rem; color: #64748b;">
                                        Tgl {{ $d['day'] }}
                                    </span>
                                </div>
                            </td>

                            {{-- Pesan Status: Hasil produksi belum dilakukan finalisasi HPP (Colspan 7) --}}
                            <td colspan="7" style="padding: 0.65rem 0.85rem; vertical-align: middle;">
                                <div style="display: flex; align-items: center; justify-content: space-between; gap: 0.75rem; flex-wrap: wrap;">
                                    <div>
                                        <div style="display: flex; align-items: center; gap: 0.4rem; flex-wrap: wrap;">
                                            @if(!$isMultiPendingDay)
                                                <span style="font-size: 0.64rem; font-weight: 700; padding: 0.08rem 0.38rem; border-radius: 4px; background: #f1f5f9; color: #0f172a; border: 1px solid #cbd5e1;">{{ $firstDocPabrik }}</span>
                                                <span style="font-size: 0.8rem; font-weight: 600; color: #0f172a;">
                                                    {{ $d['primary_produksi_no'] ?? $d['produksi_no'] }} &bull; {{ $d['lini_produksi'] }}
                                                </span>
                                            @else
                                                <span style="font-size: 0.68rem; font-weight: 700; padding: 0.1rem 0.45rem; border-radius: 4px; background: #0f172a; color: #ffffff;">{{ count($pendingDayDocs) }} Dokumen</span>
                                                <span style="font-size: 0.8rem; font-weight: 600; color: #0f172a;">
                                                    0/{{ count($pendingDayDocs) }} Shift Final HPP
                                                </span>
                                            @endif
                                        </div>
                                        <div style="font-size: 0.725rem; color: #64748b; margin-top: 2px;">
                                            {{ $isMultiPendingDay ? 'Klik Rincian untuk memilih dokumen per pabrik, lini, dan shift.' : 'Produksi fisik tercatat, belum difinalisasi HPP.' }}
                                        </div>
                                    </div>
                                    @if($isMultiPendingDay)
                                        <button type="button"
                                                onclick="togglePendingDayDocs({{ $d['day'] }}, this)"
                                                class="hpp-btn-mono"
                                                style="font-size: 0.725rem; padding: 0.3rem 0.7rem;">
                                            <span>Rincian ({{ count($pendingDayDocs) }})</span>
                                            <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                                        </button>
                                    @else
                                        <a href="{{ route('produksi.hpp.create', ['produksi_id' => $d['produksi_id']]) }}" 
                                           class="btn-tarik-finalisasi-hpp btn-loading-trigger"
                                           style="font-size: 0.725rem; font-weight: 600; color: #ffffff; background: #0f172a; border: 1px solid #0f172a; padding: 0.32rem 0.75rem; border-radius: 6px; text-decoration: none; display: inline-flex; align-items: center; gap: 0.35rem; white-space: nowrap;">
                                            <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                                            <span>Kalkulasi HPP</span>
                                        </a>
                                    @endif
                                </div>
                            </td>

                            {{-- Aksi Dropdown --}}
                            <td style="text-align: center; position: relative; vertical-align: middle;">
                                @php
                                    $pendingMenuId = 'dropdown-pending-' . $d['produksi_id'];
                                    $formattedDate = sprintf('%02d/%02d/%04d', $d['day'], $month, $year);
                                @endphp
                                <button type="button" class="btn-action-trigger" onclick="toggleSmartActionDropdown(this, event, '{{ $pendingMenuId }}')">
                                    <span>Aksi</span>
                                    <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                                </button>
                                <div id="{{ $pendingMenuId }}" class="action-dropdown-menu">
                                    <a href="{{ route('produksi.hpp.create', ['produksi_id' => $d['produksi_id']]) }}" class="action-dropdown-item btn-loading-trigger" style="color: #0f172a; font-weight: 700; background: #f8fafc;">
                                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                                        <span>Tarik &amp; Finalisasi HPP</span>
                                    </a>
                                    <a href="{{ route('produksi.show', $d['produksi_id']) }}" class="action-dropdown-item">
                                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                        <span>Lihat SPK Fisik</span>
                                    </a>
                                    <a href="{{ route('produksi.hpp.terpadu', $d['produksi_id']) }}" class="action-dropdown-item">
                                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                        <span>Rincian HPP Terpadu</span>
                                    </a>
                                    <div class="action-dropdown-divider"></div>
                                    <button type="button" class="action-dropdown-item danger-item" onclick="openDeleteProduksiModal({{ $d['produksi_id'] }}, '{{ $d['produksi_no'] }}', '{{ $formattedDate }}', '{{ $d['shift_cd'] }}', '{{ $d['batch_wip_no'] }}')">
                                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                        <span>Hapus Data Produksi</span>
                                    </button>
                                </div>
                            </td>
                        </tr>
                        @if($isMultiPendingDay)
                            <tr id="pending-docs-row-{{ $d['day'] }}" class="pending-docs-subrow" data-parent-state="pending" style="display: none; background: #ffffff; border-bottom: 1px solid #e2e8f0;">
                                <td colspan="9" style="padding: 0.65rem 1rem 0.85rem 1.75rem;">
                                    <div style="display: flex; flex-direction: column; gap: 0.4rem;">
                                        @foreach($pendingDayDocs as $doc)
                                            <div style="display: flex; align-items: center; justify-content: space-between; gap: 0.75rem; padding: 0.5rem 0.75rem; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 6px; flex-wrap: wrap;">
                                                <div style="display: flex; align-items: center; gap: 0.5rem; flex-wrap: wrap;">
                                                    <span style="font-size: 0.65rem; font-weight: 700; padding: 0.1rem 0.4rem; border-radius: 4px; background: #0f172a; color: #ffffff;">{{ $doc['pabrik_cd'] ?? 'MFI' }}</span>
                                                    <span style="font-size: 0.68rem; font-weight: 700; padding: 0.1rem 0.4rem; border-radius: 4px; background: #ffffff; color: #334155; border: 1px solid #cbd5e1;">{{ $doc['lini_short'] ?? $doc['lini_produksi'] }}</span>
                                                    <span style="font-size: 0.68rem; font-weight: 700; padding: 0.1rem 0.4rem; border-radius: 4px; background: #f1f5f9; color: #334155; border: 1px solid #cbd5e1;">Shift {{ $doc['shift_cd'] }}</span>
                                                    <span style="font-size: 0.8rem; font-weight: 700; color: #0f172a;">{{ $doc['produksi_no'] }}</span>
                                                    <span style="font-size: 0.74rem; color: #64748b;">&bull; {{ number_format((float) ($doc['total_wip'] ?? 0), 1, ',', '.') }} kg</span>
                                                </div>
                                                <div style="display: flex; align-items: center; gap: 0.4rem;">
                                                    <a href="{{ route('produksi.show', $doc['produksi_id']) }}" class="hpp-btn-mono" style="font-size: 0.72rem; padding: 0.25rem 0.6rem;">SPK Fisik</a>
                                                    <a href="{{ route('produksi.hpp.create', ['produksi_id' => $doc['produksi_id']]) }}" class="hpp-btn-primary-mono btn-loading-trigger" style="font-size: 0.72rem; padding: 0.25rem 0.65rem;">Kalkulasi HPP</a>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                </td>
                            </tr>
                        @endif
                        @endif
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
    window.togglePendingDayDocs = function (day, btn) {
        const row = document.getElementById('pending-docs-row-' + day);
        if (!row) return;
        const isOpen = row.style.display !== 'none';
        row.style.display = isOpen ? 'none' : '';
        if (btn) {
            const svg = btn.querySelector('svg');
            if (svg) svg.style.transform = isOpen ? '' : 'rotate(180deg)';
        }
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

        document.querySelectorAll('.table-compact-hpp tbody tr[data-hpp-state]').forEach(tr => {
            const st = tr.getAttribute('data-hpp-state');
            if (validStatus === 'all') {
                tr.style.display = '';
            } else {
                tr.style.display = (st === validStatus) ? '' : 'none';
            }
        });
        document.querySelectorAll('.table-compact-hpp tbody tr.pending-docs-subrow').forEach(tr => {
            if (validStatus === 'final') tr.style.display = 'none';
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
