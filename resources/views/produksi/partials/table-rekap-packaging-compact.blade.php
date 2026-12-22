<div class="card" style="margin-bottom: 2rem; border: 1px solid #e2e8f0; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,0.02); overflow: hidden;">
    <style>
        .pck-child-row td {
            background: #f8fafc !important;
            border-bottom: 1px solid #eef2f6 !important;
            padding-top: 0.5rem !important;
            padding-bottom: 0.5rem !important;
            font-size: 0.78rem;
        }
        .pck-child-row.is-last-child td {
            border-bottom: 1px solid #cbd5e1 !important;
        }
        .pck-tree-branch {
            display: flex;
            align-items: center;
            gap: 0.35rem;
            padding-left: 0.5rem;
            position: relative;
        }
        .pck-tree-elbow {
            color: #94a3b8;
            font-family: ui-monospace, monospace;
            font-size: 0.85rem;
            line-height: 1;
            user-select: none;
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
            background: #0f172a !important;
            border-color: #0f172a !important;
            color: #ffffff !important;
        }
        .btn-tree-caret[data-expanded="true"] svg {
            transform: rotate(90deg);
        }
        .pck-date-trigger {
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            cursor: pointer;
            user-select: none;
        }
    </style>
    <div class="card-header" style="background: #ffffff; padding: 0.85rem 1.25rem; border-bottom: 1px solid #e2e8f0; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.75rem;">
        <div style="display: flex; align-items: center; gap: 0.65rem;">
            <div>
                <span style="font-size: 0.925rem; font-weight: 700; color: #0f172a; letter-spacing: -0.01em;">
                    Rekapitulasi Harga Pokok Produksi (HPP) - Pengemasan &amp; Finish Good
                </span>
                <span style="font-size: 0.725rem; color: #64748b; margin-left: 0.4rem;">
                    Buku Jurnal Pengemasan Harian
                </span>
            </div>
            <span style="font-size: 0.725rem; background: #f1f5f9; color: #334155; padding: 0.2rem 0.55rem; border-radius: 4px; font-weight: 700; border: 1px solid #cbd5e1;">
                {{ $report['count'] }} Hari Kerja &bull; {{ $report['total_dokumen'] }} Dokumen PCK
            </span>
        </div>
    </div>

    {{-- KONTEN TABEL RINGKAS --}}
    <table class="table-compact-hpp">
        <thead>
            <tr>
                <th style="width: 14.5%;">Tanggal &amp; Hari</th>
                <th style="width: 15.5%;">Target Produk &amp; Batch FG</th>
                <th style="width: 9%; text-align: right;">Biaya Curah WIP</th>
                <th style="width: 9%; text-align: right;">Biaya Kemasan</th>
                <th style="width: 8.5%; text-align: right;">Upah Packing</th>
                <th style="width: 9.5%; text-align: right;">Total Biaya Kemas</th>
                <th style="width: 8%; text-align: center;">Hasil (FG)</th>
                <th style="width: 9%; text-align: right;">HPP / Karton</th>
                <th style="width: 9.5%; text-align: center;">Rincian</th>
                <th style="width: 7.5%; text-align: center;">Aksi</th>
            </tr>
        </thead>
        <tbody>
            @php
                // Cari tanggal terakhir yang memiliki catatan pengemasan di bulan ini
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
                    <td colspan="10" style="padding: 4rem 1.5rem; text-align: center; background: #ffffff;">
                        <div style="display: flex; flex-direction: column; align-items: center; justify-content: center; max-width: 480px; margin: 0 auto;">
                            <div style="width: 56px; height: 56px; border-radius: 50%; background: #f8fafc; display: flex; align-items: center; justify-content: center; margin-bottom: 1rem; color: #64748b; border: 1.5px solid #e2e8f0; box-shadow: 0 1px 2px rgba(0,0,0,0.03);">
                                <svg width="26" height="26" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                            </div>
                            <h3 style="font-size: 0.95rem; font-weight: 800; color: #0f172a; margin: 0 0 0.35rem 0;">
                                Tidak Ada Data Pengemasan &amp; HPP pada Bulan {{ $monthName }} {{ $year }}
                            </h3>
                            <p style="font-size: 0.8125rem; color: #64748b; line-height: 1.5; margin: 0 0 1.25rem 0;">
                                Belum terdapat pencatatan lembar hasil pengemasan (Finish Good) maupun alokasi biaya packing yang terdaftar pada periode bulan ini.
                            </p>
                            <div style="display: flex; gap: 0.5rem; align-items: center; flex-wrap: wrap; justify-content: center;">
                                @if (date('Y') == $year && date('n') != $month)
                                    <a href="{{ route('produksi.packaging.rekap', ['tahun' => date('Y'), 'bulan' => date('n')]) }}" 
                                       class="btn btn-secondary" 
                                       style="font-size: 0.8rem; font-weight: 700; padding: 0.45rem 0.85rem; border-radius: 6px; border: 1.5px solid #cbd5e1; background: #ffffff; color: #1e293b; display: inline-flex; align-items: center; gap: 0.35rem; text-decoration: none;"
                                       title="Kembali ke laporan bulan berjalan">
                                        <span>Beralih ke Bulan Berjalan ({{ $monthsList[(int)date('n')] }})</span>
                                        <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
                                    </a>
                                @endif
                                <a href="{{ route('produksi.packaging.hpp.create') }}" 
                                   class="btn btn-primary" 
                                   style="font-size: 0.8rem; font-weight: 700; padding: 0.45rem 0.95rem; border-radius: 6px; background: #0f172a; border: 1px solid #0f172a; color: #ffffff; display: inline-flex; align-items: center; gap: 0.35rem; text-decoration: none;">
                                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                                    <span>Kalkulasi HPP Kemas</span>
                                </a>
                                <a href="{{ route('produksi.packaging.create') }}" 
                                   class="btn btn-secondary" 
                                   style="font-size: 0.8rem; font-weight: 700; padding: 0.45rem 0.95rem; border-radius: 6px; background: #ffffff; border: 1.5px solid #cbd5e1; color: #475569; display: inline-flex; align-items: center; gap: 0.35rem; text-decoration: none;">
                                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
                                    <span>Catat Kemas Fisik</span>
                                </a>
                            </div>
                        </div>
                    </td>
                </tr>
            @else
                @foreach ($report['days'] as $d)
                    @php
                        // Filter Kalender Operasional:
                        // Hanya tampilkan tanggal yang memiliki data pengemasan, atau baris kosong khusus Hari Ini saja.
                        if (empty($d['has_data']) && $d['date'] !== date('Y-m-d')) {
                            continue;
                        }
                    @endphp
                    @if ($d['has_data'])
                    @php
                        $dayId = 'pck-day-' . $d['day'];
                        $isMultiPck = ($d['count_dokumen'] ?? 0) > 1;
                        $rowHppState = !empty($d['is_hpp_final']) ? 'final' : 'pending';
                        $pckRecords = $d['pack_records'] ?? collect();
                    @endphp

                    @if(!empty($d['is_hpp_final']))
                    {{-- 1. BARIS DATA UTAMA RESMI (SUDAH DIFINALISASI FINANCE) --}}
                    <tr class="main-data-row" id="main-row-{{ $d['day'] }}" data-hpp-state="final">
                        {{-- Tanggal & Hari --}}
                        <td>
                            <div style="display: flex; align-items: center; gap: 0.35rem;">
                                @if($isMultiPck)
                                    <button type="button"
                                            class="btn-tree-caret"
                                            id="btn-pck-toggle-{{ $d['day'] }}"
                                            data-expanded="false"
                                            onclick="togglePckChildRows({{ $d['day'] }}, this)"
                                            title="Tampilkan / sembunyikan rincian per dokumen pengemasan">
                                        <svg width="11" height="11" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7"/></svg>
                                    </button>
                                @endif
                                <div style="font-weight: 700; color: #0f172a; font-size: 0.825rem;">
                                    {{ $d['hari_nm'] }}, {{ date('d M Y', strtotime($d['date'])) }}
                                </div>
                            </div>
                            <div style="display: flex; gap: 0.35rem; align-items: center; margin-top: 0.2rem;">
                                <span style="font-size: 0.65rem; font-weight: 700; padding: 0.1rem 0.4rem; border-radius: 3px; background: #f1f5f9; color: #334155; border: 1px solid #cbd5e1; white-space: nowrap;">
                                    {{ $d['count_dokumen'] }} Dokumen
                                </span>
                                <span style="font-size: 0.7rem; color: #64748b;">
                                    Tgl {{ $d['day'] }}
                                </span>
                            </div>
                        </td>

                        {{-- Target Produk & Batch --}}
                        <td>
                            <div style="font-size: 0.8rem; font-weight: 700; color: #0f172a; line-height: 1.25;">
                                {{ $d['primary_product_nm'] }}
                            </div>
                            <div style="font-size: 0.72rem; color: #475569; margin-top: 0.1rem;">
                                {{ $d['lini_display'] ?? 'Lini Pengemasan' }}
                            </div>
                            <div style="display: flex; flex-wrap: wrap; gap: 0.25rem; align-items: center; margin-top: 0.25rem;">
                                <span style="font-size: 0.62rem; font-weight: 800; background: #f1f5f9; color: #0f172a; border: 1px solid #cbd5e1; padding: 1px 5px; border-radius: 3px;" title="{{ $d['pabrik_nm'] ?? '' }}">{{ $d['pabrik_cd'] ?? 'MFI' }}</span>
                                @foreach($d['batch_list'] as $bNo)
                                    @if(!empty($bNo) && $bNo !== '-')
                                        <span style="display: inline-flex; align-items: center; gap: 0.25rem; font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace; font-size: 0.685rem; font-weight: 600; color: #334155; background: #f1f5f9; border: 1px solid #e2e8f0; padding: 1.5px 6px; border-radius: 4px; white-space: nowrap; line-height: 1.2;">
                                            <svg width="9" height="9" fill="none" stroke="currentColor" viewBox="0 0 24 24" style="color: #64748b; flex-shrink: 0;"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"/></svg>
                                            <span>{{ $bNo }}</span>
                                        </span>
                                    @endif
                                @endforeach
                            </div>
                            @if(!empty($d['primary_pack_no']))
                                <div style="font-size: 0.65rem; color: #64748b; font-family: monospace; margin-top: 0.18rem;">
                                    ({{ $d['primary_pack_no'] }})
                                </div>
                            @endif
                        </td>

                        {{-- Biaya Curah WIP --}}
                        <td style="text-align: right;">
                            <div style="font-weight: 700; color: #0f172a; font-size: 0.825rem;">
                                Rp {{ number_format($d['total_biaya_wip'], 0, ',', '.') }}
                            </div>
                            <div style="font-size: 0.7rem; color: #64748b;">
                                {{ number_format($d['wip_kg_total'], 1, ',', '.') }} kg curah
                            </div>
                        </td>

                        {{-- Biaya Kemasan --}}
                        <td style="text-align: right;">
                            <div style="font-weight: 700; color: #0f172a; font-size: 0.825rem;">
                                Rp {{ number_format($d['total_biaya_kemasan'], 0, ',', '.') }}
                            </div>
                            <div style="font-size: 0.7rem; color: #64748b;">
                                Dus, Plastik, Lakban
                            </div>
                        </td>

                        {{-- Upah Packing --}}
                        <td style="text-align: right;">
                            <div style="font-weight: 700; color: #0f172a; font-size: 0.825rem;">
                                Rp {{ number_format($d['total_biaya_tenaga_kerja'], 0, ',', '.') }}
                            </div>
                            <div style="font-size: 0.7rem; color: #64748b;">
                                Borongan Kemas
                            </div>
                        </td>

                        {{-- Total Biaya Kemas --}}
                        <td style="text-align: right;">
                            <div style="font-weight: 800; color: #0f172a; font-size: 0.875rem;">
                                Rp {{ number_format($d['total_biaya_produksi'], 0, ',', '.') }}
                            </div>
                            <div style="font-size: 0.7rem; color: #64748b; font-weight: 500;">
                                Akumulasi Biaya
                            </div>
                        </td>

                        {{-- Hasil Kemas --}}
                        <td style="text-align: center;">
                            <span style="display: inline-block; font-weight: 800; font-size: 0.85rem; color: #0f172a; background: #f8fafc; border: 1px solid #cbd5e1; padding: 2px 7px; border-radius: 4px;">
                                {{ number_format($d['hasil_karton'], 0, ',', '.') }} <small style="font-size: 0.7rem; font-weight: 600;">Ktn</small>
                            </span>
                            <div style="font-size: 0.685rem; color: #64748b; margin-top: 2px;">
                                {{ number_format($d['hasil_pcs'], 0, ',', '.') }} Pcs
                            </div>
                        </td>

                        {{-- HPP / Karton & Pcs --}}
                        <td style="text-align: right;">
                            <div style="font-family: ui-monospace, monospace; font-size: 0.875rem; font-weight: 800; color: #0f172a;">
                                Rp {{ number_format($d['hpp_per_karton'], 0, ',', '.') }}
                            </div>
                            <div style="font-size: 0.7rem; color: #64748b; font-family: monospace;">
                                Rp {{ number_format($d['hpp_per_pcs'], 0, ',', '.') }} / pcs
                            </div>
                        </td>

                        {{-- Tombol Expand Accordion Rincian --}}
                        <td style="text-align: center;">
                            <button type="button" 
                                    class="btn-accordion-toggle" 
                                    id="btn-accordion-{{ $d['day'] }}"
                                    onclick="toggleCostAccordion({{ $d['day'] }}, this)" 
                                    title="Tampilkan rincian cepat komponen biaya pengemasan">
                                <span>Rincian</span>
                                <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                            </button>
                        </td>

                        {{-- Smart Action Dropdown (Sesuai Standar AGENTS.md & HPP Produksi) --}}
                        <td style="text-align: center; position: relative;">
                            @if(!empty($d['primary_pack_id']))
                                @php
                                    $pckMenuId = 'dropdown-pck-' . $d['primary_pack_id'];
                                    $docCount = $d['count_dokumen'] ?? count($d['pack_records'] ?? []);
                                @endphp
                                <button type="button" class="btn-action-trigger" onclick="toggleSmartActionDropdown(this, event, '{{ $pckMenuId }}')">
                                    <span>Aksi</span>
                                    <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                                </button>
                                <div id="{{ $pckMenuId }}" class="action-dropdown-menu">
                                    <a href="{{ route('produksi.packaging.show-hpp', $d['primary_pack_id']) }}" class="action-dropdown-item">
                                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                        <span>Lihat Lembar HPP Kemas</span>
                                    </a>
                                    @if(!empty($d['primary_produksi_id']))
                                        <a href="{{ route('produksi.packaging.hpp.terpadu', $d['primary_pack_id']) }}" class="action-dropdown-item">
                                            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                            <span>Rincian HPP Terpadu</span>
                                        </a>
                                    @else
                                        <div class="action-dropdown-item" style="color: #94a3b8; cursor: not-allowed; opacity: 0.6;" title="Dokumen ini tidak bertaut ke SPK Masak Dapur spesifik (tidak ada rincian olahan singkong/gas)">
                                            <svg width="14" height="14" fill="none" stroke="#94a3b8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                            <span>HPP Terpadu (Tanpa SPK)</span>
                                        </div>
                                    @endif
                                    @if(Auth::user()->canCreateProduksi() || Auth::user()->canCreatePackaging())
                                        <a href="{{ route('produksi.packaging.adjust', $d['primary_pack_id']) }}" class="action-dropdown-item">
                                            <svg width="14" height="14" fill="none" stroke="#d97706" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                            <span>Adjustment HPP</span>
                                        </a>
                                    @endif
                                    <div class="action-dropdown-divider"></div>
                                    <button type="button" class="action-dropdown-item danger-item" onclick="openVoidPackagingModal({{ $d['primary_pack_id'] }}, '{{ $d['primary_pack_no'] }}', '{{ addslashes($d['primary_product_nm'] ?? '') }}')">
                                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                        <span>Batalkan (Void)</span>
                                    </button>
                                </div>
                            @else
                                <span style="color: #cbd5e1;">-</span>
                            @endif
                        </td>
                    </tr>

                    {{-- 2. ACCORDION ROW (DETAIL RINCIAN KOMPONEN BIAYA KEMAS) --}}
                    <tr class="accordion-detail-row" id="detail-row-{{ $d['day'] }}">
                        <td colspan="10" class="accordion-detail-cell">
                            <div class="cost-breakdown-grid">
                                
                                {{-- KOMPARTEMEN 1: BAHAN KERIPIK & BUMBU --}}
                                <div class="mini-cost-card">
                                    <div class="mini-cost-header">
                                        <div class="mini-cost-title">
                                            <span>1. Bahan Keripik &amp; Bumbu</span>
                                        </div>
                                        <span class="mini-cost-badge" style="background: #f1f5f9; color: #334155; border: 1px solid #cbd5e1;">Bahan Baku</span>
                                    </div>
                                    <div class="mini-cost-list">
                                        @php
                                            $berkoKgDisp = (float) ($d['berko_kg'] ?? 0);
                                            $wipKgDisp = (float) ($d['wip_kg'] ?? 0);
                                            $keripikNilaiDisp = (float) ($d['bahan_keripik_nilai'] ?? 0);
                                            $baladoKgDisp = (float) ($d['balado_kg'] ?? 0);
                                            $baladoNilaiDisp = (float) ($d['balado_nilai'] ?? 0);
                                            $subtotalBahanBumbu = $keripikNilaiDisp + $baladoNilaiDisp;
                                            $hasBahanBumbu = $berkoKgDisp > 0 || $wipKgDisp > 0 || $keripikNilaiDisp > 0 || $baladoKgDisp > 0 || $baladoNilaiDisp > 0;
                                        @endphp
                                        @if($hasBahanBumbu)
                                            @if($berkoKgDisp > 0)
                                                <div class="mini-cost-row">
                                                    <span>Konsumsi Berko:</span>
                                                    <strong>{{ number_format($berkoKgDisp, 2, ',', '.') }} kg</strong>
                                                </div>
                                            @endif
                                            @if($wipKgDisp > 0)
                                                <div class="mini-cost-row">
                                                    <span>Konsumsi WIP Curah:</span>
                                                    <strong>{{ number_format($wipKgDisp, 2, ',', '.') }} kg</strong>
                                                </div>
                                            @endif
                                            @if($keripikNilaiDisp > 0)
                                                <div class="mini-cost-row">
                                                    <span>Nilai Bahan Keripik:</span>
                                                    <strong>Rp {{ number_format($keripikNilaiDisp, 0, ',', '.') }}</strong>
                                                </div>
                                            @endif
                                            @if($baladoKgDisp > 0 || $baladoNilaiDisp > 0)
                                                <div class="mini-cost-row">
                                                    <span>Bumbu &amp; Seasoning:</span>
                                                    <strong>
                                                        @if($baladoKgDisp > 0)
                                                            <span style="font-size: 0.72rem; color: #64748b; font-weight: 600; margin-right: 0.2rem;">{{ number_format($baladoKgDisp, 2, ',', '.') }} kg &bull;</span>
                                                        @endif
                                                        Rp {{ number_format($baladoNilaiDisp, 0, ',', '.') }}
                                                    </strong>
                                                </div>
                                            @endif
                                            @if($subtotalBahanBumbu > 0)
                                                <div class="mini-cost-divider" style="background: #e2e8f0;"></div>
                                                <div class="mini-cost-row">
                                                    <span style="font-weight: 700; color: #334155;">Subtotal Bahan &amp; Bumbu:</span>
                                                    <strong style="color: #0f172a;">Rp {{ number_format($subtotalBahanBumbu, 0, ',', '.') }}</strong>
                                                </div>
                                            @endif
                                            <div class="mini-cost-row" style="margin-top: 0.15rem;">
                                                <span>Sumber Biaya:</span>
                                                <span style="font-size: 0.67rem; font-weight: 700; color: #334155; background: #f8fafc; padding: 1px 6px; border-radius: 4px; border: 1px solid #cbd5e1;">
                                                    HPP Produksi WIP
                                                </span>
                                            </div>
                                        @else
                                            <div style="font-size: 0.75rem; color: #94a3b8; font-style: italic; padding: 0.35rem 0;">
                                                Tidak ada pemakaian bahan keripik &amp; bumbu.
                                            </div>
                                        @endif
                                    </div>
                                </div>

                                {{-- KOMPARTEMEN 2: BAHAN KEMASAN (DINAMIS) --}}
                                <div class="mini-cost-card">
                                    <div class="mini-cost-header">
                                        <div class="mini-cost-title">
                                            <span>2. Bahan Kemasan</span>
                                        </div>
                                        <span class="mini-cost-badge" style="background: #f1f5f9; color: #334155; border: 1px solid #cbd5e1;">Packaging</span>
                                    </div>
                                    <div class="mini-cost-list">
                                        @php
                                            $kartonKk = (float) ($d['karton_kk_qty'] ?? 0);
                                            $kartonMk = (float) ($d['karton_mk_qty'] ?? 0);
                                            $kartonTotal = $kartonKk + $kartonMk > 0 ? ($kartonKk + $kartonMk) : (float) ($d['karton_pcs_total'] ?? 0);
                                            $kartonNilaiDisp = (float) ($d['karton_nilai'] ?? 0);

                                            $rollKk = (float) ($d['roll_kk_kg'] ?? 0);
                                            $rollMk = (float) ($d['roll_mk_kg'] ?? 0);
                                            $rollTotal = $rollKk + $rollMk;
                                            $rollNilaiDisp = (float) ($d['roll_nilai'] ?? 0);

                                            $lakbanAtas = (float) ($d['lakban_atas_gr'] ?? 0);
                                            $lakbanBawah = (float) ($d['lakban_bawah_gr'] ?? 0);
                                            $lakbanNilaiDisp = (float) ($d['lakban_nilai'] ?? 0);

                                            $kertasExpQtyDisp = (float) ($d['kertas_exp_qty'] ?? 0);
                                            $kertasExpNilaiDisp = (float) ($d['kertas_exp_nilai'] ?? 0);

                                            $kemasanItems = [];
                                            if ($kartonTotal > 0 || $kartonNilaiDisp > 0) {
                                                if ($kartonKk > 0 && $kartonMk == 0) {
                                                    $kLabel = 'Karton Dus (XX)';
                                                    $kQtyTxt = number_format($kartonKk, 0, ',', '.') . ' dus';
                                                } elseif ($kartonMk > 0 && $kartonKk == 0) {
                                                    $kLabel = 'Karton Dus (MX)';
                                                    $kQtyTxt = number_format($kartonMk, 0, ',', '.') . ' dus';
                                                } elseif ($kartonKk > 0 && $kartonMk > 0) {
                                                    $kLabel = 'Karton XX / MX';
                                                    $kQtyTxt = 'XX: ' . number_format($kartonKk, 0, ',', '.') . ' | MX: ' . number_format($kartonMk, 0, ',', '.') . ' dus';
                                                } else {
                                                    $kLabel = 'Karton Dus';
                                                    $kQtyTxt = $kartonTotal > 0 ? number_format($kartonTotal, 0, ',', '.') . ' dus' : '';
                                                }
                                                $kemasanItems[] = ['label' => $kLabel, 'qty_txt' => $kQtyTxt, 'nilai' => $kartonNilaiDisp];
                                            }
                                            if ($rollTotal > 0 || $rollNilaiDisp > 0) {
                                                if ($rollKk > 0 && $rollMk == 0) {
                                                    $rLabel = 'Roll Plastik (XX)';
                                                    $rQtyTxt = number_format($rollKk, 2, ',', '.') . ' kg';
                                                } elseif ($rollMk > 0 && $rollKk == 0) {
                                                    $rLabel = 'Roll Plastik (MX)';
                                                    $rQtyTxt = number_format($rollMk, 2, ',', '.') . ' kg';
                                                } elseif ($rollKk > 0 && $rollMk > 0) {
                                                    $rLabel = 'Roll Plastik';
                                                    $rQtyTxt = 'XX: ' . number_format($rollKk, 2, ',', '.') . ' | MX: ' . number_format($rollMk, 2, ',', '.') . ' kg';
                                                } else {
                                                    $rLabel = 'Roll Plastik';
                                                    $rQtyTxt = '';
                                                }
                                                $kemasanItems[] = ['label' => $rLabel, 'qty_txt' => $rQtyTxt, 'nilai' => $rollNilaiDisp];
                                            }
                                            if ($lakbanAtas > 0 || $lakbanBawah > 0 || $lakbanNilaiDisp > 0) {
                                                $lQtyTxt = ($lakbanAtas > 0 || $lakbanBawah > 0)
                                                    ? 'Atas ' . number_format($lakbanAtas, 0, ',', '.') . 'g | Bwh ' . number_format($lakbanBawah, 0, ',', '.') . 'g'
                                                    : '';
                                                $kemasanItems[] = ['label' => 'Lakban Segel', 'qty_txt' => $lQtyTxt, 'nilai' => $lakbanNilaiDisp];
                                            }
                                            if ($kertasExpQtyDisp > 0 || $kertasExpNilaiDisp > 0) {
                                                $kemasanItems[] = [
                                                    'label' => 'Kertas Expired',
                                                    'qty_txt' => $kertasExpQtyDisp > 0 ? number_format($kertasExpQtyDisp, 0, ',', '.') . ' bks' : '',
                                                    'nilai' => $kertasExpNilaiDisp,
                                                ];
                                            }
                                            $subtotalKemasanMurni = $kartonNilaiDisp + $rollNilaiDisp + $lakbanNilaiDisp + $kertasExpNilaiDisp;
                                        @endphp
                                        @forelse($kemasanItems as $km)
                                            <div class="mini-cost-row">
                                                <span>{{ $km['label'] }}:</span>
                                                <strong>
                                                    @if(!empty($km['qty_txt']))
                                                        <span style="font-size: 0.72rem; color: #64748b; font-weight: 600; margin-right: 0.2rem;">{{ $km['qty_txt'] }} &bull;</span>
                                                    @endif
                                                    Rp {{ number_format($km['nilai'], 0, ',', '.') }}
                                                </strong>
                                            </div>
                                        @empty
                                            <div style="font-size: 0.75rem; color: #94a3b8; font-style: italic; padding: 0.35rem 0;">
                                                Tidak ada pemakaian bahan kemasan pada shift ini.
                                            </div>
                                        @endforelse
                                        @if(!empty($kemasanItems) && $subtotalKemasanMurni > 0)
                                            <div class="mini-cost-divider" style="background: #e2e8f0;"></div>
                                            <div class="mini-cost-row">
                                                <span style="font-weight: 700; color: #334155;">Subtotal Bahan Kemasan:</span>
                                                <strong style="color: #0f172a;">Rp {{ number_format($subtotalKemasanMurni, 0, ',', '.') }}</strong>
                                            </div>
                                        @endif
                                    </div>
                                </div>

                                {{-- KOMPARTEMEN 3: REJECT & BIAYA KEMAS (DINAMIS) --}}
                                <div class="mini-cost-card">
                                    <div class="mini-cost-header">
                                        <div class="mini-cost-title">
                                            <span>3. Reject &amp; Upah Kemas</span>
                                        </div>
                                        <span class="mini-cost-badge" style="background: #f1f5f9; color: #334155; border: 1px solid #cbd5e1;">Konversi</span>
                                    </div>
                                    <div class="mini-cost-list">
                                        @php
                                            $rusakPlastikQty = (float) ($d['kerusakan_plastik_qty'] ?? 0);
                                            $rusakPlastikNilai = (float) ($d['kerusakan_plastik_nilai'] ?? 0);
                                            $rusakKartonQty = (float) ($d['kerusakan_karton_qty'] ?? 0);
                                            $rusakKartonNilai = (float) ($d['kerusakan_karton_nilai'] ?? 0);
                                            $upahKemasNilai = (float) ($d['total_biaya_tenaga_kerja'] ?? 0);
                                            $overheadNilai = (float) ($d['biaya_overhead_murni'] ?? $d['total_biaya_lain'] ?? 0);
                                            $subtotalKonversiKemas = $rusakPlastikNilai + $rusakKartonNilai + $upahKemasNilai + $overheadNilai;
                                            $hasKonversiKemas = $rusakPlastikQty > 0 || $rusakPlastikNilai > 0 || $rusakKartonQty > 0 || $rusakKartonNilai > 0 || $upahKemasNilai > 0 || $overheadNilai > 0;
                                        @endphp
                                        @if($hasKonversiKemas)
                                            @if($rusakPlastikQty > 0 || $rusakPlastikNilai > 0)
                                                <div class="mini-cost-row">
                                                    <span>Kerusakan Plastik:</span>
                                                    <strong>
                                                        @if($rusakPlastikQty > 0)
                                                            <span style="font-size: 0.72rem; color: #64748b; font-weight: 600; margin-right: 0.2rem;">{{ number_format($rusakPlastikQty, 1, ',', '.') }} gr &bull;</span>
                                                        @endif
                                                        Rp {{ number_format($rusakPlastikNilai, 0, ',', '.') }}
                                                    </strong>
                                                </div>
                                            @endif
                                            @if($rusakKartonQty > 0 || $rusakKartonNilai > 0)
                                                <div class="mini-cost-row">
                                                    <span>Kerusakan Karton:</span>
                                                    <strong>
                                                        @if($rusakKartonQty > 0)
                                                            <span style="font-size: 0.72rem; color: #64748b; font-weight: 600; margin-right: 0.2rem;">{{ number_format($rusakKartonQty, 0, ',', '.') }} pcs &bull;</span>
                                                        @endif
                                                        Rp {{ number_format($rusakKartonNilai, 0, ',', '.') }}
                                                    </strong>
                                                </div>
                                            @endif
                                            @if($upahKemasNilai > 0)
                                                <div class="mini-cost-row">
                                                    <span>Upah Operator Packing:</span>
                                                    <strong>Rp {{ number_format($upahKemasNilai, 0, ',', '.') }}</strong>
                                                </div>
                                            @endif
                                            @if($overheadNilai > 0)
                                                <div class="mini-cost-row">
                                                    <span>Biaya Overhead / Lain:</span>
                                                    <strong>Rp {{ number_format($overheadNilai, 0, ',', '.') }}</strong>
                                                </div>
                                            @endif
                                            @if($subtotalKonversiKemas > 0)
                                                <div class="mini-cost-divider" style="background: #e2e8f0;"></div>
                                                <div class="mini-cost-row">
                                                    <span style="font-weight: 700; color: #334155;">Subtotal Reject &amp; Upah:</span>
                                                    <strong style="color: #0f172a;">Rp {{ number_format($subtotalKonversiKemas, 0, ',', '.') }}</strong>
                                                </div>
                                            @endif
                                        @else
                                            <div style="font-size: 0.75rem; color: #94a3b8; font-style: italic; padding: 0.35rem 0;">
                                                Tidak ada biaya reject, upah, atau overhead tercatat.
                                            </div>
                                        @endif
                                    </div>
                                </div>

                                {{-- KOMPARTEMEN 4: OUTPUT FG & HPP (IDENTIK DENGAN LAYOUT HPP PRODUKSI) --}}
                                <div class="mini-cost-card" style="border-color: #cbd5e1; background: #ffffff;">
                                    <div class="mini-cost-header" style="border-bottom-color: #e2e8f0;">
                                        <div class="mini-cost-title" style="color: #0f172a;">
                                            <span>4. Output FG &amp; HPP</span>
                                        </div>
                                    </div>
                                    <div class="mini-cost-list">
                                        @php
                                            $hasilPingPingDisp = (float) ($d['hasil_ping_ping'] ?? 0);
                                            $hasilMaksiDisp = (float) ($d['hasil_maksi'] ?? 0);
                                            $hasilKartonDisp = (float) ($d['hasil_karton'] ?? 0);
                                            $hasilPcsDisp = (float) ($d['hasil_pcs'] ?? $d['hasil_jumlah'] ?? 0);
                                            $gramasiKgDisp = (float) ($d['gramasi_kg'] ?? 0);
                                            $hppKartonDisp = (float) ($d['hpp_per_karton'] ?? 0);
                                            $hppPcsDisp = (float) ($d['hpp_per_unit'] ?? $d['hpp_per_pcs'] ?? 0);
                                        @endphp
                                        @if($hasilPingPingDisp > 0)
                                            <div class="mini-cost-row">
                                                <span style="color: #475569;">&bull; Hasil Ping-Ping (XX):</span>
                                                <strong style="color: #0f172a;">{{ number_format($hasilPingPingDisp, 0, ',', '.') }} Pcs</strong>
                                            </div>
                                        @endif
                                        @if($hasilMaksiDisp > 0)
                                            <div class="mini-cost-row">
                                                <span style="color: #475569;">&bull; Hasil Maksi (MX):</span>
                                                <strong style="color: #0f172a;">{{ number_format($hasilMaksiDisp, 0, ',', '.') }} Pcs</strong>
                                            </div>
                                        @endif

                                        {{-- TOTAL OUTPUT (FG) BOX (IDENTIK DENGAN TOTAL WIP BOX DI HPP PRODUKSI) --}}
                                        <div class="mini-cost-row" style="background: #f8fafc; padding: 0.35rem 0.5rem; border-radius: 4px; border: 1px solid #cbd5e1; margin: 0.25rem 0;">
                                            <span style="font-weight: 700; color: #334155; font-size: 0.775rem;">Total Output (FG):</span>
                                            <strong style="color: #0f172a; font-size: 0.875rem; font-family: monospace;">
                                                @if($hasilKartonDisp > 0 && $hasilPcsDisp > 0)
                                                    {{ number_format($hasilKartonDisp, 0, ',', '.') }} Ktn <span style="font-size: 0.72rem; font-weight: 600; color: #64748b;">({{ number_format($hasilPcsDisp, 0, ',', '.') }} Pcs)</span>
                                                @elseif($hasilKartonDisp > 0)
                                                    {{ number_format($hasilKartonDisp, 0, ',', '.') }} Karton
                                                @else
                                                    {{ number_format($hasilPcsDisp, 0, ',', '.') }} Pcs
                                                @endif
                                            </strong>
                                        </div>

                                        @if($gramasiKgDisp > 0)
                                            <div class="mini-cost-row">
                                                <span>Gramasi Bersih:</span>
                                                <strong style="color: #0f172a;">{{ number_format($gramasiKgDisp, 2, ',', '.') }} kg</strong>
                                            </div>
                                        @endif

                                        <div class="mini-cost-divider" style="background: #e2e8f0;"></div>
                                        <div class="mini-cost-row">
                                            <span style="font-weight: 700; color: #334155;">Total Biaya:</span>
                                            <strong style="color: #0f172a; font-size: 0.875rem;">Rp {{ number_format($d['total_biaya_produksi'], 0, ',', '.') }}</strong>
                                        </div>

                                        @if($hppKartonDisp > 0 && $hppPcsDisp > 0)
                                            {{-- MODEL 2 KOLOM BERDAMPINGAN: HPP KARTON vs HPP PCS (IDENTIK DENGAN HPP PRODUKSI) --}}
                                            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.4rem; margin-top: 0.35rem;">
                                                <div style="background: #f8fafc; padding: 0.35rem 0.45rem; border-radius: 4px; border: 1px solid #cbd5e1; text-align: left;">
                                                    <div style="font-size: 0.65rem; font-weight: 700; color: #475569; text-transform: uppercase; letter-spacing: 0.02em;">HPP Karton</div>
                                                    <div style="color: #0f172a; font-size: 0.875rem; font-weight: 800; font-family: monospace; margin-top: 0.1rem; font-variant-numeric: tabular-nums;">
                                                        Rp {{ number_format($hppKartonDisp, 0, ',', '.') }}
                                                    </div>
                                                    <div style="font-size: 0.6rem; color: #64748b;">/ Karton FG</div>
                                                </div>
                                                <div style="background: #ffffff; padding: 0.35rem 0.45rem; border-radius: 4px; border: 1px solid #cbd5e1; text-align: left;">
                                                    <div style="font-size: 0.65rem; font-weight: 700; color: #475569; text-transform: uppercase; letter-spacing: 0.02em;">HPP Pcs</div>
                                                    <div style="color: #334155; font-size: 0.875rem; font-weight: 800; font-family: monospace; margin-top: 0.1rem; font-variant-numeric: tabular-nums;">
                                                        Rp {{ number_format($hppPcsDisp, 0, ',', '.') }}
                                                    </div>
                                                    <div style="font-size: 0.6rem; color: #64748b;">/ Pcs FG</div>
                                                </div>
                                            </div>
                                        @elseif($hppKartonDisp > 0)
                                            <div class="mini-cost-row" style="background: #f8fafc; padding: 0.35rem 0.5rem; border-radius: 4px; border: 1px solid #cbd5e1; margin-top: 0.35rem;">
                                                <span style="font-weight: 700; color: #334155; font-size: 0.775rem;">HPP / Karton:</span>
                                                <strong style="color: #0f172a; font-size: 0.95rem; font-family: monospace;">Rp {{ number_format($hppKartonDisp, 0, ',', '.') }}</strong>
                                            </div>
                                        @elseif($hppPcsDisp > 0)
                                            <div class="mini-cost-row" style="background: #f8fafc; padding: 0.35rem 0.5rem; border-radius: 4px; border: 1px solid #cbd5e1; margin-top: 0.35rem;">
                                                <span style="font-weight: 700; color: #334155; font-size: 0.775rem;">HPP / Pcs:</span>
                                                <strong style="color: #0f172a; font-size: 0.95rem; font-family: monospace;">Rp {{ number_format($hppPcsDisp, 0, ',', '.') }}</strong>
                                            </div>
                                        @endif
                                    </div>
                                </div>

                            </div>
                            @if(!empty($d['primary_pack_id']))
                                <div style="margin-top: 0.75rem; padding-top: 0.65rem; border-top: 1px solid #e2e8f0; display: flex; justify-content: flex-end;">
                                    <a href="{{ !empty($d['primary_produksi_id']) ? route('produksi.packaging.hpp.terpadu', $d['primary_pack_id']) : route('produksi.packaging.show-hpp', $d['primary_pack_id']) }}"
                                       style="display: inline-flex; align-items: center; gap: 0.35rem; font-size: 0.76rem; font-weight: 700; color: #0f172a; background: #ffffff; border: 1px solid #cbd5e1; padding: 0.32rem 0.75rem; border-radius: 6px; text-decoration: none;">
                                        <span>{{ !empty($d['primary_produksi_id']) ? 'Buka Rincian HPP Terpadu Lengkap' : 'Buka Lembar HPP Pengemasan Lengkap' }} &rarr;</span>
                                    </a>
                                </div>
                            @endif
                        </td>
                    </tr>
                    @else
                        {{-- 3. BARIS OPERASIONAL FISIK TERCATAT, LEMBAR HPP BELUM DIFINALISASI FINANCE --}}
                        @php
                            $pckPabrikBadge = $d['pabrik_cd'] ?? 'MFI';
                        @endphp
                        <tr class="main-data-row" id="main-row-{{ $d['day'] }}" data-hpp-state="pending" style="background: #f8fafc; border-bottom: 1px solid #e2e8f0;">
                            {{-- Tanggal & Hari --}}
                            <td>
                                @if($isMultiPck)
                                    <div class="pck-date-trigger" onclick="togglePckChildRows({{ $d['day'] }}, document.getElementById('btn-pck-toggle-{{ $d['day'] }}'))" title="Klik untuk buka/tutup {{ $d['count_dokumen'] }} dokumen pengemasan">
                                        <button type="button"
                                                class="btn-tree-caret"
                                                id="btn-pck-toggle-{{ $d['day'] }}"
                                                data-expanded="false"
                                                aria-label="Buka atau tutup daftar {{ $d['count_dokumen'] }} dokumen">
                                            <svg width="11" height="11" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7"/></svg>
                                        </button>
                                        <span style="font-weight: 700; color: #0f172a; font-size: 0.815rem; white-space: nowrap;">
                                            {{ $d['hari_nm'] }}, {{ date('d M Y', strtotime($d['date'])) }}
                                        </span>
                                    </div>
                                @else
                                    <div style="font-weight: 700; color: #0f172a; font-size: 0.815rem; white-space: nowrap;">
                                        {{ $d['hari_nm'] }}, {{ date('d M Y', strtotime($d['date'])) }}
                                    </div>
                                @endif
                                <div style="display: flex; gap: 0.35rem; align-items: center; margin-top: 0.25rem; flex-wrap: wrap;">
                                    <span style="font-size: 0.65rem; font-weight: 700; padding: 0.1rem 0.4rem; border-radius: 3px; background: #f1f5f9; color: #334155; border: 1px solid #cbd5e1; white-space: nowrap;">
                                        {{ $d['count_dokumen'] }} Dokumen
                                    </span>
                                    <span style="font-size: 0.7rem; color: #64748b;">
                                        Tgl {{ $d['day'] }}
                                    </span>
                                </div>
                            </td>

                            {{-- Target Produk & Batch --}}
                            <td>
                                <div style="font-size: 0.8rem; font-weight: 700; color: #0f172a; line-height: 1.25;">
                                    {{ $d['primary_product_nm'] }}
                                </div>
                                <div style="display: flex; align-items: center; gap: 0.35rem; margin-top: 0.2rem; flex-wrap: wrap;">
                                    <span style="font-size: 0.62rem; font-weight: 800; background: #ffffff; color: #0f172a; border: 1px solid #cbd5e1; padding: 1px 5px; border-radius: 3px;" title="{{ $d['pabrik_nm'] ?? '' }}">{{ $pckPabrikBadge }}</span>
                                    @if(!$isMultiPck)
                                        <span style="font-size: 0.68rem; font-family: monospace; color: #475569;">{{ $d['primary_pack_no'] }}</span>
                                    @else
                                        <span style="font-size: 0.68rem; color: #64748b;">{{ $d['finalized_count'] ?? 0 }}/{{ $d['count_dokumen'] }} Final</span>
                                    @endif
                                </div>
                                <div style="font-size: 0.7rem; color: #64748b; margin-top: 2px;">
                                    Pengemasan fisik tercatat, belum difinalisasi HPP.
                                </div>
                            </td>

                            {{-- Biaya Curah, Kemasan, Upah, Total (Belum Final) --}}
                            <td style="text-align: right; color: #94a3b8; font-size: 0.75rem;">&mdash;</td>
                            <td style="text-align: right; color: #94a3b8; font-size: 0.75rem;">&mdash;</td>
                            <td style="text-align: right; color: #94a3b8; font-size: 0.75rem;">&mdash;</td>
                            <td style="text-align: right;">
                                <span style="font-size: 0.68rem; font-weight: 700; color: #475569; background: #f1f5f9; border: 1px solid #cbd5e1; padding: 2px 6px; border-radius: 4px;">Belum Final</span>
                            </td>

                            {{-- Hasil (FG) Fisik --}}
                            <td style="text-align: center;">
                                <span style="display: inline-block; font-weight: 700; font-size: 0.825rem; color: #0f172a; background: #ffffff; border: 1px solid #cbd5e1; padding: 2px 7px; border-radius: 4px;">
                                    {{ number_format($d['hasil_karton'], 0, ',', '.') }} <small style="font-size: 0.68rem; font-weight: 600;">Ktn</small>
                                </span>
                                <div style="font-size: 0.68rem; color: #64748b; margin-top: 2px;">
                                    {{ number_format($d['hasil_pcs'], 0, ',', '.') }} Pcs
                                </div>
                            </td>

                            {{-- HPP / Karton --}}
                            <td style="text-align: right; color: #94a3b8; font-size: 0.75rem;">&mdash;</td>

                            {{-- Tombol Rincian / Kalkulasi HPP Harian --}}
                            <td style="text-align: center;">
                                <a href="{{ route('produksi.packaging.hpp.create', ['pack_id' => $d['primary_pack_id']]) }}" 
                                   class="btn-tarik-finalisasi-hpp btn-loading-trigger"
                                   style="font-size: 0.71rem; font-weight: 600; color: #ffffff; background: #0f172a; border: 1px solid #0f172a; padding: 0.28rem 0.58rem; border-radius: 5px; text-decoration: none; display: inline-flex; align-items: center; gap: 0.25rem; white-space: nowrap;">
                                    <span>Kalkulasi HPP</span>
                                </a>
                            </td>

                            {{-- Aksi Dropdown --}}
                            <td style="text-align: center; position: relative; vertical-align: middle;">
                                @php
                                    $pendingMenuId = 'dropdown-pending-pck-' . $d['primary_pack_id'];
                                @endphp
                                <button type="button" class="btn-action-trigger" onclick="toggleSmartActionDropdown(this, event, '{{ $pendingMenuId }}')">
                                    <span>Aksi</span>
                                    <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                                </button>
                                <div id="{{ $pendingMenuId }}" class="action-dropdown-menu">
                                    <a href="{{ route('produksi.packaging.hpp.create', ['pack_id' => $d['primary_pack_id']]) }}" class="action-dropdown-item btn-loading-trigger" style="color: #0f172a; font-weight: 700; background: #f8fafc;">
                                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                                        <span>Kalkulasi HPP</span>
                                    </a>
                                    <a href="{{ route('produksi.packaging.show', $d['primary_pack_id']) }}" class="action-dropdown-item">
                                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                        <span>Lihat Bukti Fisik</span>
                                    </a>
                                    <div class="action-dropdown-divider"></div>
                                    <button type="button" class="action-dropdown-item danger-item" onclick="openVoidPackagingModal({{ $d['primary_pack_id'] }}, '{{ $d['primary_pack_no'] }}', '{{ addslashes($d['primary_product_nm'] ?? '') }}')">
                                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                        <span>Batalkan Dokumen</span>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @endif

                    {{-- SUB-BARIS PER DOKUMEN PACKAGING JIKA 1 HARI MEMILIKI > 1 DOKUMEN --}}
                    @if($isMultiPck)
                        @foreach($pckRecords as $pck)
                            @php
                                $pckFinal = (bool) $pck->is_hpp_final;
                                $pckEntity = \App\Models\MasterData\MstGudang::resolvePackagingEntityCode($pck);
                                $pckChildMenuId = 'dropdown-pck-child-' . $pck->pack_id;
                                $pckWipKg = (float) $pck->details->filter(fn($dt) => strtoupper((string) $dt->kategori_bahan) === 'WIP')->sum('qty_aktual');
                                $isLastPckChild = $loop->last;
                            @endphp
                            <tr class="pck-child-row pck-group-{{ $d['day'] }} {{ $isLastPckChild ? 'is-last-child' : '' }}"
                                data-parent-day="{{ $d['day'] }}"
                                data-hpp-state="{{ $pckFinal ? 'final' : 'pending' }}"
                                style="display: none;">
                                {{-- 1. Shift & Status --}}
                                <td>
                                    <div class="pck-tree-branch">
                                        <span class="pck-tree-elbow">&#8627;</span>
                                        <span style="font-size: 0.64rem; font-weight: 700; padding: 0.08rem 0.35rem; border-radius: 3px; background: #ffffff; color: #0f172a; border: 1px solid #cbd5e1;">{{ $pckEntity }}</span>
                                        <span style="font-size: 0.66rem; font-weight: 700; color: #334155;">Shift {{ $pck->shift ?? 'A' }}</span>
                                        <span style="font-size: 0.6rem; font-weight: 700; padding: 1px 4px; border-radius: 3px; {{ $pckFinal ? 'background:#f0fdf4; color:#166534; border:1px solid #bbf7d0;' : 'background:#fffbeb; color:#92400e; border:1px solid #fde68a;' }}">
                                            {{ $pckFinal ? 'Final' : 'Belum' }}
                                        </span>
                                    </div>
                                </td>

                                {{-- 2. Produk & Nomor Dokumen --}}
                                <td>
                                    <div style="font-size: 0.78rem; font-weight: 700; color: #0f172a; line-height: 1.25;">
                                        {{ $pck->barangJadi?->barang_nm ?? '-' }}
                                    </div>
                                    <div style="display: flex; align-items: center; gap: 0.35rem; margin-top: 2px; flex-wrap: wrap;">
                                        <a href="{{ $pckFinal ? route('produksi.packaging.show-hpp', $pck->pack_id) : route('produksi.packaging.show', $pck->pack_id) }}"
                                           style="font-family: ui-monospace, monospace; font-size: 0.68rem; font-weight: 600; color: #334155; text-decoration: none;">
                                            {{ $pck->pack_no }}
                                        </a>
                                        @if(!empty($pck->batch_no))
                                            <span style="font-size: 0.66rem; font-family: monospace; color: #334155; background: #f1f5f9; border: 1px solid #e2e8f0; padding: 0 4px; border-radius: 3px;">{{ $pck->batch_no }}</span>
                                        @endif
                                    </div>
                                </td>

                                {{-- 3. Biaya Curah WIP --}}
                                <td style="text-align: right;">
                                    @if($pckFinal)
                                        <div style="font-weight: 600; color: #0f172a;">Rp {{ number_format((float) $pck->total_biaya_wip, 0, ',', '.') }}</div>
                                        <div style="font-size: 0.66rem; color: #64748b;">{{ number_format($pckWipKg, 1, ',', '.') }} kg</div>
                                    @else
                                        <span style="color: #94a3b8;">&mdash;</span>
                                    @endif
                                </td>

                                {{-- 4. Biaya Kemasan --}}
                                <td style="text-align: right;">
                                    @if($pckFinal)
                                        <div style="font-weight: 600; color: #0f172a;">Rp {{ number_format((float) $pck->total_biaya_kemasan, 0, ',', '.') }}</div>
                                    @else
                                        <span style="color: #94a3b8;">&mdash;</span>
                                    @endif
                                </td>

                                {{-- 5. Upah Packing --}}
                                <td style="text-align: right;">
                                    @if($pckFinal)
                                        <div style="font-weight: 600; color: #0f172a;">Rp {{ number_format((float) $pck->total_biaya_tenaga_kerja, 0, ',', '.') }}</div>
                                    @else
                                        <span style="color: #94a3b8;">&mdash;</span>
                                    @endif
                                </td>

                                {{-- 6. Total Biaya Kemas --}}
                                <td style="text-align: right;">
                                    @if($pckFinal)
                                        <div style="font-weight: 700; color: #0f172a;">Rp {{ number_format((float) $pck->total_biaya_produksi, 0, ',', '.') }}</div>
                                    @else
                                        <span style="font-size: 0.67rem; font-weight: 600; color: #92400e;">Belum Dihitung</span>
                                    @endif
                                </td>

                                {{-- 7. Hasil (FG) --}}
                                <td style="text-align: center;">
                                    <span style="display: inline-block; font-weight: 700; font-size: 0.78rem; color: #0f172a; background: #ffffff; border: 1px solid #cbd5e1; padding: 1px 6px; border-radius: 4px;">
                                        {{ number_format((float) $pck->hasil_karton_qty, 0, ',', '.') }} <small style="font-size: 0.65rem;">Ktn</small>
                                    </span>
                                    <div style="font-size: 0.65rem; color: #64748b;">{{ number_format((float) $pck->hasil_pcs_qty, 0, ',', '.') }} Pcs</div>
                                </td>

                                {{-- 8. HPP / Karton --}}
                                <td style="text-align: right;">
                                    @if($pckFinal)
                                        <div style="font-family: monospace; font-weight: 700; color: #0f172a;">Rp {{ number_format((float) $pck->hpp_per_karton, 0, ',', '.') }}</div>
                                        <div style="font-size: 0.65rem; color: #64748b; font-family: monospace;">Rp {{ number_format((float) $pck->hpp_per_pcs, 0, ',', '.') }} / pcs</div>
                                    @else
                                        <span style="color: #94a3b8;">&mdash;</span>
                                    @endif
                                </td>

                                {{-- 9. Aksi Cepat per Dokumen --}}
                                <td style="text-align: center;">
                                    @if(!$pckFinal)
                                        <span style="font-size: 0.69rem; color: #64748b; font-weight: 600; white-space: nowrap;">Ikut Sesi Harian</span>
                                    @else
                                        <a href="{{ route('produksi.packaging.show-hpp', $pck->pack_id) }}"
                                           style="font-size: 0.7rem; font-weight: 600; color: #0f172a; background: #ffffff; border: 1px solid #cbd5e1; padding: 0.25rem 0.6rem; border-radius: 5px; text-decoration: none; display: inline-flex; align-items: center; gap: 0.25rem; white-space: nowrap;">
                                            <span>Lihat HPP</span>
                                        </a>
                                    @endif
                                </td>

                                {{-- 10. Aksi Dropdown per Dokumen --}}
                                <td style="text-align: center; position: relative;">
                                    <button type="button" class="btn-action-trigger" onclick="toggleSmartActionDropdown(this, event, '{{ $pckChildMenuId }}')">
                                        <span>Aksi</span>
                                        <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                                    </button>
                                    <div id="{{ $pckChildMenuId }}" class="action-dropdown-menu">
                                        @if($pckFinal)
                                            <a href="{{ route('produksi.packaging.show-hpp', $pck->pack_id) }}" class="action-dropdown-item">
                                                <span>Lihat Lembar HPP Kemas</span>
                                            </a>
                                            @if(!empty($pck->produksi_id))
                                                <a href="{{ route('produksi.packaging.hpp.terpadu', $pck->pack_id) }}" class="action-dropdown-item">
                                                    <span>Rincian HPP Terpadu</span>
                                                </a>
                                            @endif
                                            @if(Auth::user()->canCreateProduksi() || Auth::user()->canCreatePackaging())
                                                <a href="{{ route('produksi.packaging.adjust', $pck->pack_id) }}" class="action-dropdown-item">
                                                    <span>Adjustment HPP</span>
                                                </a>
                                            @endif
                                        @else
                                            <a href="{{ route('produksi.packaging.hpp.create', ['pack_id' => $pck->pack_id]) }}" class="action-dropdown-item btn-loading-trigger" style="font-weight: 700;">
                                                <span>Kalkulasi HPP</span>
                                            </a>
                                        @endif
                                        <a href="{{ route('produksi.packaging.show', $pck->pack_id) }}" class="action-dropdown-item">
                                            <span>Lihat Bukti Fisik</span>
                                        </a>
                                        <div class="action-dropdown-divider"></div>
                                        <button type="button" class="action-dropdown-item danger-item" onclick="openVoidPackagingModal({{ $pck->pack_id }}, '{{ $pck->pack_no }}', '{{ addslashes($pck->barangJadi?->barang_nm ?? '') }}')">
                                            <span>Batalkan Dokumen</span>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    @endif
                @else
                    @php
                        $isToday = $d['date'] === date('Y-m-d');
                    @endphp
                    <tr class="hpp-empty-day-row" data-hpp-state="empty" style="background: {{ $isToday ? '#f8fafc' : '#fbfcfd' }}; color: {{ $isToday ? '#0f172a' : '#94a3b8' }};">
                        <td>
                            <div style="display: flex; align-items: center; gap: 0.35rem; flex-wrap: wrap;">
                                <span style="font-weight: {{ $isToday ? '700' : '600' }}; color: {{ $isToday ? '#0f172a' : '#94a3b8' }}; font-size: 0.8rem; white-space: nowrap;">
                                    {{ $d['hari_nm'] }}, {{ date('d M Y', strtotime($d['date'])) }}
                                </span>
                                @if($isToday)
                                    <span style="font-size: 0.625rem; background: #0f172a; color: #ffffff; padding: 1px 6px; border-radius: 4px; font-weight: 700; white-space: nowrap;">Hari Ini</span>
                                @endif
                            </div>
                            <span style="font-size: 0.685rem; color: #94a3b8;">Tgl {{ $d['day'] }}</span>
                        </td>
                        <td colspan="7" style="text-align: center; font-size: 0.775rem; color: {{ $isToday ? '#475569' : '#94a3b8' }}; font-style: italic;">
                            @if($isToday)
                                Hari ini belum ada jadwal proses pengemasan
                            @else
                                &mdash; Tidak ada jadwal proses pengemasan &mdash;
                            @endif
                        </td>
                        <td style="text-align: center; color: #cbd5e1;">-</td>
                        <td style="text-align: center; color: #cbd5e1;">-</td>
                    </tr>
                @endif
            @endforeach
            @endif
        </tbody>

        {{-- FOOTER REKAPITULASI TOTAL BULANAN --}}
        @php
            $tot = $report['totals'];
            $finalizedCount = $report['finalized_count'] ?? 0;
        @endphp
        @if ($report['count'] > 0)
            <tfoot>
                <tr style="background: #f8fafc; font-weight: 800; border-top: 2px solid #cbd5e1;">
                    <td colspan="2" style="font-size: 0.85rem; color: #0f172a; text-transform: uppercase;">
                        TOTAL KONSOLIDASI BULAN {{ strtoupper($monthName) }} {{ $year }}
                    </td>
                    @if($finalizedCount > 0)
                        <td style="text-align: right; color: #0f172a; font-size: 0.85rem;">
                            Rp {{ number_format($tot['total_biaya_wip'], 0, ',', '.') }}
                        </td>
                        <td style="text-align: right; color: #0f172a; font-size: 0.85rem;">
                            Rp {{ number_format($tot['total_biaya_kemasan'], 0, ',', '.') }}
                        </td>
                        <td style="text-align: right; color: #0f172a; font-size: 0.85rem;">
                            Rp {{ number_format($tot['total_biaya_tenaga_kerja'], 0, ',', '.') }}
                        </td>
                        <td style="text-align: right; color: #0f172a; font-size: 0.95rem;">
                            Rp {{ number_format($tot['total_biaya_produksi'], 0, ',', '.') }}
                        </td>
                        <td style="text-align: center; color: #0f172a; font-size: 0.9rem;">
                            {{ number_format($tot['total_karton'], 0, ',', '.') }} Ktn
                        </td>
                        <td style="text-align: right; font-family: monospace; font-size: 0.95rem; color: #0f172a;">
                            Rp {{ number_format($tot['rata_hpp_karton'], 0, ',', '.') }}
                        </td>
                        <td colspan="2" style="text-align: center; font-size: 0.75rem; color: #64748b;">
                            Rp {{ number_format($tot['rata_hpp_pcs'], 0, ',', '.') }} / pcs
                        </td>
                    @else
                        <td colspan="8" style="text-align: center; color: #94a3b8; font-weight: 600; font-size: 0.8rem; padding: 0.75rem;">
                            Menunggu finalisasi HPP ({{ $report['count'] }} Dokumen Fisik Belum Ditarik)
                        </td>
                    @endif
                </tr>
            </tfoot>
        @endif
    </table>
</div>

<script>
    window.togglePckChildRows = function (dayNum, toggleBtn) {
        const rows = document.querySelectorAll('.pck-group-' + dayNum);
        if (!rows.length || !toggleBtn) return;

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

        try {
            const url = new URL(window.location.href);
            if (validStatus === 'all') {
                url.searchParams.delete('status_hpp');
            } else {
                url.searchParams.set('status_hpp', validStatus);
            }
            window.history.replaceState({}, '', url.toString());
        } catch (e) {}

        document.querySelectorAll('.table-compact-hpp tbody tr.main-data-row[data-hpp-state], .table-compact-hpp tbody tr.hpp-empty-day-row[data-hpp-state]').forEach(tr => {
            const st = tr.getAttribute('data-hpp-state');
            tr.style.display = (validStatus === 'all' || st === validStatus) ? '' : 'none';
        });

        document.querySelectorAll('.table-compact-hpp tbody tr.pck-child-row[data-parent-day]').forEach(tr => {
            const day = tr.getAttribute('data-parent-day');
            const st = tr.getAttribute('data-hpp-state');
            const toggleBtn = document.getElementById('btn-pck-toggle-' + day);
            const isExpanded = toggleBtn ? (toggleBtn.getAttribute('data-expanded') === 'true') : false;
            const statusMatches = (validStatus === 'all') || (st === validStatus);
            tr.style.display = (statusMatches && isExpanded) ? '' : 'none';
        });

        document.querySelectorAll('.table-compact-hpp tbody tr.accordion-detail-row').forEach(tr => {
            if (validStatus === 'pending') {
                tr.classList.remove('show');
            }
        });
    };

    (function () {
        const initStatus = new URLSearchParams(window.location.search).get('status_hpp');
        if (initStatus === 'pending' || initStatus === 'final') {
            window.filterCompactHppStatus(initStatus);
        }
    })();
</script>
