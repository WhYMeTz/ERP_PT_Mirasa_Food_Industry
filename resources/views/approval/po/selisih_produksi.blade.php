@extends('layouts.executive')

@section('title', 'Monitoring Selisih Serah Terima - Portal Atasan')

@section('content')
<style>
    .sp-btn-lacak {
        padding: 0.36rem 0.85rem;
        border-radius: 8px;
        border: 1px solid #18181b;
        background: #18181b;
        color: #ffffff;
        font-size: 0.775rem;
        font-weight: 600;
        cursor: pointer;
        transition: background 0.15s ease;
    }
    .sp-btn-lacak:hover { background: #27272a; }
    .sp-select {
        height: 34px;
        max-width: 225px;
        border: 1px solid #e4e4e7;
        border-radius: 8px;
        padding: 0 0.7rem;
        font-size: 0.8125rem;
        font-weight: 500;
        color: #18181b;
        background: #ffffff;
        cursor: pointer;
        outline: none;
        text-overflow: ellipsis;
        transition: border-color 0.2s ease;
    }
    .sp-select:focus { border-color: #18181b; }
    .sp-search-box input {
        width: 235px;
    }
    .sp-search-box input:focus {
        width: 260px;
    }
    .sp-timeline-step {
        border: 1px solid #e4e4e7;
        border-radius: 10px;
        padding: 0.85rem 1rem;
        background: #ffffff;
    }
    .sp-step-badge {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 22px;
        height: 22px;
        border-radius: 9999px;
        background: #18181b;
        color: #ffffff;
        font-size: 0.72rem;
        font-weight: 800;
        margin-right: 0.45rem;
    }
    .sp-note-textarea {
        width: 100%;
        box-sizing: border-box;
        min-height: 64px;
        resize: vertical;
        border: 1.5px solid #94a3b8;
        border-radius: 8px;
        padding: 0.55rem 0.75rem;
        font-size: 0.82rem;
        line-height: 1.45;
        color: #0f172a;
        background: #ffffff;
        outline: none;
        font-family: inherit;
        transition: border-color 0.15s ease, box-shadow 0.15s ease;
    }
    .sp-note-textarea::placeholder {
        color: #64748b;
    }
    .sp-note-textarea:focus {
        border-color: #0f172a;
        box-shadow: 0 0 0 3px rgba(15, 23, 42, 0.08);
    }
    .sp-btn-primary {
        padding: 0.52rem 1.05rem;
        border-radius: 8px;
        border: 1px solid #0f172a;
        background: #0f172a;
        color: #ffffff;
        font-size: 0.8rem;
        font-weight: 700;
        cursor: pointer;
        transition: background 0.15s ease;
    }
    .sp-btn-primary:hover { background: #1e293b; }
    .sp-btn-primary:disabled { opacity: 0.6; cursor: not-allowed; }
    .sp-btn-secondary {
        padding: 0.52rem 1.05rem;
        border-radius: 8px;
        border: 1px solid #cbd5e1;
        background: #ffffff;
        color: #334155;
        font-size: 0.8rem;
        font-weight: 600;
        cursor: pointer;
        transition: background 0.15s ease, border-color 0.15s ease;
    }
    .sp-btn-secondary:hover { background: #f8fafc; border-color: #94a3b8; }
</style>

@php
    $spTotal = $selisihProduksi['total_item'] ?? 0;
    $spRevisi = $selisihProduksi['total_revisi'] ?? 0;
    $spReviewed = $selisihProduksi['total_reviewed'] ?? 0;
    $spNet = (float) ($selisihProduksi['net_selisih_kg'] ?? 0);
    $spNetKtn = (float) ($selisihProduksi['net_selisih_ktn'] ?? 0);
@endphp
<div class="macos-dashboard-container anim-fade-up">

    <div class="macos-metrics-grid" style="grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));">
        <div class="macos-kpi-card" id="execSelisihCard">
            <div class="kpi-top-row">
                <span class="kpi-label">Belum Ditinjau</span>
                <span class="kpi-chip {{ $spTotal > 0 ? 'red' : 'green' }}" id="execSelisihChip">
                    {{ $spTotal > 0 ? 'Perlu Pengecekan' : 'Semua Aman' }}
                </span>
            </div>
            <div class="kpi-value-big" id="execSelisihVal" style="{{ $spTotal > 0 ? 'color: #dc2626;' : 'color: #059669;' }}">
                {{ $spTotal }} <span style="font-size: 0.95rem; font-weight: 600; color: #71717a;">Item</span>
            </div>
            <div class="kpi-sub-text">
                <span>Selisih serah terima WIP &amp; FG ke gudang yang belum ditinjau</span>
            </div>
        </div>

        <div class="macos-kpi-card">
            <div class="kpi-top-row">
                <span class="kpi-label">Netto Selisih Aktif</span>
                <span class="kpi-chip neutral">WIP &amp; FG</span>
            </div>
            <div class="kpi-value-big" id="execSelisihNet" style="display: flex; align-items: baseline; gap: 0.65rem; flex-wrap: wrap; font-size: 1.45rem;">
                <span style="color: {{ $spNet < 0 ? '#dc2626' : '#0f172a' }};">
                    {{ $spNet > 0 ? '+' : '' }}{{ number_format($spNet, fmod($spNet, 1) === 0.0 ? 0 : 2, ',', '.') }}
                    <span style="font-size: 0.85rem; font-weight: 600; color: #71717a;">Kg</span>
                </span>
                <span style="font-size: 1rem; font-weight: 400; color: #cbd5e1;">|</span>
                <span style="color: {{ $spNetKtn < 0 ? '#dc2626' : '#0f172a' }};">
                    {{ $spNetKtn > 0 ? '+' : '' }}{{ number_format($spNetKtn, fmod($spNetKtn, 1) === 0.0 ? 0 : 2, ',', '.') }}
                    <span style="font-size: 0.85rem; font-weight: 600; color: #71717a;">Ktn</span>
                </span>
            </div>
            <div class="kpi-sub-text">
                <span>Selisih bersih WIP (Kg) &amp; FG (Ktn) yang belum ditinjau</span>
            </div>
        </div>

        <div class="macos-kpi-card">
            <div class="kpi-top-row">
                <span class="kpi-label">Permintaan Cek Ulang</span>
                <span class="kpi-chip {{ $spRevisi > 0 ? 'red' : 'neutral' }}" id="execRevisiChip">{{ $spRevisi }} Item</span>
            </div>
            <div class="kpi-value-big" id="execSelisihRevisi" style="{{ $spRevisi > 0 ? 'color: #b45309;' : 'color: #0f172a;' }}">
                {{ $spRevisi }} <span style="font-size: 0.95rem; font-weight: 600; color: #71717a;">Item</span>
            </div>
            <div class="kpi-sub-text">
                <span>Menunggu pengecekan ulang timbangan produksi</span>
            </div>
        </div>

        <div class="macos-kpi-card">
            <div class="kpi-top-row">
                <span class="kpi-label">Sudah Ditinjau</span>
                <span class="kpi-chip green" id="execReviewedChip">{{ $spReviewed }} Selesai</span>
            </div>
            <div class="kpi-value-big" id="execReviewedVal" style="color: #059669;">
                {{ $spReviewed }} <span style="font-size: 0.95rem; font-weight: 600; color: #71717a;">Item</span>
            </div>
            <div class="kpi-sub-text">
                <span>Riwayat selisih yang telah dicek oleh pimpinan</span>
            </div>
        </div>
    </div>

    <div class="macos-content-section">
        <div style="margin-bottom: 0.85rem;">
            <div style="font-size: 1rem; font-weight: 700; color: #18181b;">
                Monitoring &amp; Pelacakan Selisih Serah Terima
            </div>
            <div style="font-size: 0.8rem; color: #71717a; margin-top: 0.15rem;">
                Bandingkan langsung setoran produksi (WIP) &amp; pengemasan (FG) vs penerimaan gudang beserta BPPB bahannya. Klik <strong>Lacak</strong> untuk melihat kronologi lengkap dan menandai sudah ditinjau.
            </div>
        </div>

        <div class="your-file-toolbar">
            <div class="file-toolbar-left-tabs" id="spTypePills">
                <button type="button" class="btn-tab-pill active" data-type="UNREVIEWED" onclick="setSpTypeFilter('UNREVIEWED', this)">Belum Ditinjau</button>
                <button type="button" class="btn-tab-pill" data-type="MINUS" onclick="setSpTypeFilter('MINUS', this)">Selisih Minus</button>
                <button type="button" class="btn-tab-pill" data-type="PLUS" onclick="setSpTypeFilter('PLUS', this)">Selisih Plus</button>
                <button type="button" class="btn-tab-pill" data-type="REVISI" onclick="setSpTypeFilter('REVISI', this)">Perlu Cek Ulang</button>
                <button type="button" class="btn-tab-pill" data-type="REVIEWED" onclick="setSpTypeFilter('REVIEWED', this)">Sudah Ditinjau</button>
            </div>
            <div class="file-toolbar-right-actions">
                <select id="spSourceFilter" class="sp-select" onchange="filterSpRows()">
                    <option value="ALL">Semua Lini (WIP &amp; FG)</option>
                    <option value="PRODUKSI">Produksi WIP (IFM &amp; Manual)</option>
                    <option value="PACKAGING">Lini Packaging (FG)</option>
                </select>
                <select id="spPabrikFilter" class="sp-select" onchange="filterSpRows()">
                    <option value="ALL">Semua Perusahaan</option>
                    @foreach ($perusahaans ?? [] as $p)
                        <option value="{{ strtoupper($p->gudang_cd) }}">{{ $p->gudang_cd }} - {{ $p->gudang_nm }}</option>
                    @endforeach
                </select>
                <div class="table-search-box sp-search-box">
                    <svg width="14" height="14" fill="none" stroke="#94a3b8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                    <input type="text" id="spSearchInput" placeholder="Cari produksi, BPPB, barang..." oninput="filterSpRows()">
                </div>
            </div>
        </div>

        <div class="file-table-container" style="overflow-x: auto;">
            <table class="macos-file-table">
                <thead>
                    <tr>
                        <th style="width: 11%; text-align: left;">Tanggal &amp; Lini</th>
                        <th style="width: 16%; text-align: left;">Dokumen &amp; BPPB</th>
                        <th style="width: 14%; text-align: left;">Barang (WIP / FG)</th>
                        <th style="width: 12%; text-align: right;">Setor Lini</th>
                        <th style="width: 12%; text-align: right;">Terima Gudang</th>
                        <th style="width: 9%; text-align: right;">Selisih</th>
                        <th style="width: 19%; text-align: left;">Catatan Gudang</th>
                        <th style="width: 7%; text-align: center;">Aksi</th>
                    </tr>
                </thead>
                <tbody id="execSelisihTbody">
                    @forelse(($selisihProduksi['rows'] ?? []) as $sr)
                        @php
                            $isRev = ($sr['verif_status'] ?? '') === 'REVISI';
                            $isReviewed = !empty($sr['atasan_reviewed']);
                            $selVal = (float) ($sr['selisih'] ?? 0);
                            $searchHay = strtolower($sr['produksi_no'] . ' ' . $sr['pakai_no'] . ' ' . $sr['barang_nm'] . ' ' . $sr['barang_cd'] . ' ' . $sr['prod_by'] . ' ' . $sr['verif_by'] . ' ' . $sr['lini']);
                        @endphp
                        <tr class="file-row sp-data-row"
                            data-source="{{ $sr['source'] ?? 'PRODUKSI' }}"
                            data-output-id="{{ $sr['output_id'] }}"
                            data-pabrik="{{ $sr['pabrik_cd'] }}"
                            data-selisih="{{ $selVal }}"
                            data-revisi="{{ $isRev ? '1' : '0' }}"
                            data-reviewed="{{ $isReviewed ? '1' : '0' }}"
                            data-search="{{ $searchHay }}"
                            data-json='@json($sr)'
                            style="{{ $isReviewed ? 'display: none;' : '' }}">
                            <td style="white-space: nowrap; color: #475569; text-align: left;">
                                <div style="font-weight: 600; color: #18181b;">{{ $sr['produksi_tgl'] }}</div>
                                <div style="font-size: 0.72rem; color: #71717a;">Shift {{ $sr['shift_cd'] }} &bull; {{ $sr['lini'] }}</div>
                            </td>
                            <td style="white-space: nowrap; text-align: left;">
                                <div>
                                    <span style="font-weight: 700; color: #18181b;">{{ $sr['produksi_no'] }}</span>
                                    <span style="font-size: 0.68rem; font-weight: 700; padding: 0.08rem 0.38rem; border-radius: 4px; background: {{ $sr['pabrik_cd'] === 'BMB' ? '#ede9fe' : '#e0f2fe' }}; color: {{ $sr['pabrik_cd'] === 'BMB' ? '#6d28d9' : '#0369a1' }}; margin-left: 0.25rem;">{{ $sr['pabrik_cd'] }}</span>
                                </div>
                                <div style="font-size: 0.72rem; color: #71717a; margin-top: 0.15rem;">
                                    @if(!empty($sr['pakai_no']))
                                        BPPB: <strong style="color: #3f3f46;">{{ $sr['pakai_no'] }}</strong>
                                    @else
                                        <span style="color: #b45309;">Tanpa BPPB</span>
                                    @endif
                                </div>
                            </td>
                            <td style="text-align: left;">
                                <div style="font-weight: 600; color: #18181b;">{{ $sr['barang_nm'] }}</div>
                                <div style="display: flex; align-items: center; gap: 0.35rem; margin-top: 0.15rem; flex-wrap: wrap;">
                                    @php $isPackRow = ($sr['source'] ?? 'PRODUKSI') === 'PACKAGING'; @endphp
                                    <span style="font-size: 0.64rem; font-weight: 700; padding: 0.05rem 0.35rem; border-radius: 4px; letter-spacing: 0.02em; {{ $isPackRow ? 'background: #f1f5f9; color: #0f172a; border: 1px solid #cbd5e1;' : 'background: #f8fafc; color: #475569; border: 1px solid #e2e8f0;' }}">{{ $isPackRow ? 'FG' : 'WIP' }}</span>
                                    @if(!empty($sr['barang_cd']))
                                        <span style="font-size: 0.72rem; font-family: monospace; color: #71717a;">{{ $sr['barang_cd'] }}</span>
                                    @endif
                                </div>
                            </td>
                            <td style="text-align: right; font-variant-numeric: tabular-nums; white-space: nowrap;">
                                <div style="font-weight: 700; color: #18181b;">{{ number_format((float) $sr['qty_setor'], fmod((float) $sr['qty_setor'], 1) === 0.0 ? 0 : 2, ',', '.') }} {{ $sr['satuan'] }}</div>
                                <div style="font-size: 0.7rem; color: #71717a;">Input: {{ $sr['prod_by'] }}</div>
                            </td>
                            <td style="text-align: right; font-variant-numeric: tabular-nums; white-space: nowrap;">
                                <div style="font-weight: 700; color: #18181b;">
                                    @if($sr['qty_terima'] !== null)
                                        {{ number_format((float) $sr['qty_terima'], fmod((float) $sr['qty_terima'], 1) === 0.0 ? 0 : 2, ',', '.') }} {{ $sr['satuan'] }}
                                    @else
                                        <span style="color: #a1a1aa;">-</span>
                                    @endif
                                </div>
                                @if(!empty($sr['verif_by']))
                                    <div style="font-size: 0.7rem; color: #71717a;">Cek: {{ $sr['verif_by'] }}</div>
                                @endif
                            </td>
                            <td style="text-align: right; font-variant-numeric: tabular-nums; white-space: nowrap; font-weight: 700; color: {{ $isRev ? '#b45309' : ($selVal < 0 ? '#dc2626' : '#0369a1') }};">
                                @if($isRev && abs($selVal) <= 0.0001)
                                    Cek Ulang
                                @else
                                    {{ $selVal > 0 ? '+' : '' }}{{ number_format($selVal, fmod($selVal, 1) === 0.0 ? 0 : 2, ',', '.') }} {{ $sr['satuan'] }}
                                @endif
                            </td>
                            <td style="max-width: 260px; text-align: left;">
                                @if($isReviewed)
                                    <span style="font-size: 0.7rem; font-weight: 700; padding: 0.12rem 0.45rem; border-radius: 4px; background: #ecfdf5; color: #047857; border: 1px solid #a7f3d0;">Sudah Ditinjau</span>
                                @elseif($isRev)
                                    <span style="font-size: 0.7rem; font-weight: 700; padding: 0.12rem 0.45rem; border-radius: 4px; background: #fef2f2; color: #b91c1c; border: 1px solid #fecaca;">Perlu Cek Ulang</span>
                                @else
                                    <span style="font-size: 0.7rem; font-weight: 700; padding: 0.12rem 0.45rem; border-radius: 4px; background: #fffbeb; color: #b45309; border: 1px solid #fde68a;">Selisih Verifikasi</span>
                                @endif
                                @if(!empty($sr['verif_catatan']))
                                    <div style="font-size: 0.74rem; color: #334155; margin-top: 0.25rem; line-height: 1.35;">{{ $sr['verif_catatan'] }}</div>
                                @endif
                            </td>
                            <td style="text-align: center; white-space: nowrap;">
                                <button type="button" class="sp-btn-lacak" onclick="openLacakFromRow(this)">Lacak</button>
                            </td>
                        </tr>
                    @empty
                    @endforelse
                    <tr id="spEmptyRow" style="{{ $spTotal > 0 ? 'display: none;' : '' }}">
                        <td colspan="8" style="text-align: center; padding: 1.75rem; color: #64748b; font-size: 0.84rem;">
                            Tidak ada selisih timbangan atau permintaan cek ulang yang belum ditinjau.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

</div>

{{-- MODAL PELACAKAN KRONOLOGIS (BPPB -> PRODUKSI -> GUDANG -> TINJAUAN PIMPINAN) --}}
<div id="modalLacakSelisih" style="display: none; position: fixed; inset: 0; background: rgba(15,23,42,0.58); z-index: 9999; align-items: center; justify-content: center; padding: 1.25rem;">
    <div style="background: #fff; border-radius: 12px; width: 100%; max-width: 760px; max-height: 92vh; display: flex; flex-direction: column; box-shadow: 0 20px 25px -5px rgba(0,0,0,0.22); overflow: hidden;">
        <div style="padding: 1rem 1.25rem; border-bottom: 1px solid #e2e8f0; display: flex; justify-content: space-between; align-items: center;">
            <div>
                <h3 style="margin: 0; font-size: 1rem; font-weight: 800; color: #0f172a;">Pelacakan Sumber Selisih</h3>
                <div id="lacakSubtitle" style="font-size: 0.76rem; color: #64748b; margin-top: 0.15rem;">-</div>
            </div>
            <button type="button" onclick="closeLacakModal()" style="background: none; border: none; font-size: 1.35rem; cursor: pointer; color: #64748b;">&times;</button>
        </div>
        <div id="lacakBody" style="padding: 1.15rem 1.25rem; overflow-y: auto; display: flex; flex-direction: column; gap: 0.85rem; background: #f8fafc;"></div>
        <div id="lacakFooter" style="padding: 1rem 1.25rem; background: #ffffff; border-top: 1px solid #e2e8f0; display: flex; flex-direction: column; gap: 0.75rem;">
            <div id="lacakReviewNoteWrap" style="display: flex; flex-direction: column; gap: 0.35rem;">
                <label for="lacakAtasanCatatan" style="font-size: 0.78rem; font-weight: 700; color: #0f172a;">
                    Catatan Tinjauan Pimpinan <span style="font-weight: 500; color: #64748b;">(Opsional)</span>
                </label>
                <textarea id="lacakAtasanCatatan" rows="2" class="sp-note-textarea" placeholder="Tulis catatan atau arahan tindak lanjut pimpinan terkait selisih ini..."></textarea>
            </div>
            <div style="display: flex; justify-content: flex-end; align-items: center; gap: 0.55rem; flex-wrap: wrap;">
                <button type="button" onclick="closeLacakModal()" class="sp-btn-secondary">Tutup</button>
                <button type="button" id="btnTandaiDitinjau" onclick="submitTandaiDitinjau()" class="sp-btn-primary">
                    Tandai Sudah Ditinjau
                </button>
            </div>
        </div>
    </div>
</div>

<script>
    (function () {
        let spType = 'UNREVIEWED';
        let activeLacakOutputId = null;
        let activeLacakSource = 'PRODUKSI';
        const fmtNum = v => Number(v).toLocaleString('id-ID', { maximumFractionDigits: 2 });
        const esc = s => String(s ?? '').replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));

        window.setSpTypeFilter = function (type, btn) {
            spType = type;
            document.querySelectorAll('#spTypePills .btn-tab-pill').forEach(b => b.classList.remove('active'));
            if (btn) btn.classList.add('active');
            window.filterSpRows();
        };

        window.filterSpRows = function () {
            const src = document.getElementById('spSourceFilter')?.value || 'ALL';
            const pab = document.getElementById('spPabrikFilter')?.value || 'ALL';
            const q = (document.getElementById('spSearchInput')?.value || '').trim().toLowerCase();
            let visibleCount = 0;

            document.querySelectorAll('#execSelisihTbody tr.sp-data-row').forEach(tr => {
                const rSrc = tr.dataset.source || 'PRODUKSI';
                const rPab = tr.dataset.pabrik || '';
                const rSel = parseFloat(tr.dataset.selisih || '0');
                const rRev = tr.dataset.revisi === '1';
                const rReviewed = tr.dataset.reviewed === '1';
                const rHay = tr.dataset.search || '';
                let ok = true;

                if (spType === 'REVIEWED') {
                    if (!rReviewed) ok = false;
                } else {
                    if (rReviewed) ok = false;
                    if (spType === 'MINUS' && !(rSel < -0.0001)) ok = false;
                    if (spType === 'PLUS' && !(rSel > 0.0001)) ok = false;
                    if (spType === 'REVISI' && !rRev) ok = false;
                }
                if (src !== 'ALL' && rSrc !== src) ok = false;
                if (pab !== 'ALL' && rPab !== pab) ok = false;
                if (q && !rHay.includes(q)) ok = false;

                tr.style.display = ok ? '' : 'none';
                if (ok) visibleCount++;
            });

            const emptyRow = document.getElementById('spEmptyRow');
            if (emptyRow) emptyRow.style.display = visibleCount === 0 ? '' : 'none';
        };

        window.openLacakFromRow = function (btn) {
            const tr = btn.closest('tr.sp-data-row');
            if (!tr || !tr.dataset.json) return;
            let sr;
            try { sr = JSON.parse(tr.dataset.json); } catch (e) { return; }

            activeLacakOutputId = sr.output_id;
            activeLacakSource = sr.source || 'PRODUKSI';
            const isPack = activeLacakSource === 'PACKAGING';
            const isRev = sr.verif_status === 'REVISI';
            const selVal = Number(sr.selisih || 0);
            const selTxt = (isRev && Math.abs(selVal) <= 0.0001)
                ? 'Perlu Cek Ulang'
                : `${selVal > 0 ? '+' : ''}${fmtNum(selVal)} ${sr.satuan}`;

            const liniLabel = sr.lini
                ? (String(sr.lini).toLowerCase().startsWith('lini ') ? sr.lini : `Lini ${sr.lini}`)
                : '-';
            document.getElementById('lacakSubtitle').textContent =
                `${sr.produksi_no} • ${sr.pabrik_cd} • Shift ${sr.shift_cd} • ${liniLabel} • Batch: ${sr.batch_no} • Gudang: ${sr.gudang_nm}`;

            const reviewNoteWrap = document.getElementById('lacakReviewNoteWrap');
            const btnReview = document.getElementById('btnTandaiDitinjau');
            const catatanInp = document.getElementById('lacakAtasanCatatan');
            if (catatanInp) catatanInp.value = '';
            if (reviewNoteWrap) {
                reviewNoteWrap.style.display = sr.atasan_reviewed ? 'none' : 'flex';
            }
            if (btnReview) {
                btnReview.style.display = sr.atasan_reviewed ? 'none' : 'inline-flex';
            }

            const bppbHtml = sr.pakai_no
                ? `
                    <div style="display:flex;justify-content:space-between;flex-wrap:wrap;gap:0.4rem;margin-bottom:0.45rem;">
                        <div><strong>${esc(sr.pakai_no)}</strong> (${esc(sr.pakai_tgl)})</div>
                        <span style="font-size:0.72rem;color:#64748b;">Dikeluarkan oleh: <strong style="color:#0f172a;">${esc(sr.pakai_by)}</strong>${sr.pakai_at ? ' · ' + esc(sr.pakai_at) : ''}</span>
                    </div>
                    <div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:6px;padding:0.45rem 0.65rem;font-size:0.76rem;display:flex;flex-direction:column;gap:0.2rem;">
                        ${(sr.pakai_items && sr.pakai_items.length)
                            ? sr.pakai_items.map(it => `<div style="display:flex;justify-content:space-between;gap:0.5rem;"><span>&bull; ${esc(it.nama)} <span style="color:#64748b;font-family:monospace;">(${esc(it.batch)})</span></span><strong>${esc(it.qty)} ${esc(it.sat)}</strong></div>`).join('')
                            : '<span style="color:#64748b;">Tidak ada rincian bahan.</span>'}
                    </div>
                `
                : `<div style="font-size:0.78rem;color:#b45309;">Dokumen hasil produksi ini belum terhubung ke SPK Masak / BPPB.</div>`;

            let totalSetorDoc = 0;
            let totalTerimaDoc = 0;
            let totalSelisihDoc = 0;
            if (Array.isArray(sr.doc_outputs)) {
                sr.doc_outputs.forEach(o => {
                    totalSetorDoc += Number(o.qty_setor || 0);
                    totalTerimaDoc += Number(o.qty_terima !== null ? o.qty_terima : o.qty_setor || 0);
                    totalSelisihDoc += Number(o.selisih || 0);
                });
            }

            const docOutputsHtml = (Array.isArray(sr.doc_outputs) && sr.doc_outputs.length)
                ? `<div style="margin-top:0.55rem;border:1px solid #e2e8f0;border-radius:6px;overflow:hidden;">
                    <table style="width:100%;border-collapse:collapse;font-size:0.75rem;">
                        <thead>
                            <tr style="background:#f8fafc;border-bottom:1px solid #e2e8f0;color:#475569;">
                                <th style="padding:0.38rem 0.6rem;text-align:left;">Seluruh Item dalam Dokumen</th>
                                <th style="padding:0.38rem 0.6rem;text-align:right;">Setor</th>
                                <th style="padding:0.38rem 0.6rem;text-align:right;">Terima</th>
                                <th style="padding:0.38rem 0.6rem;text-align:right;">Selisih</th>
                            </tr>
                        </thead>
                        <tbody>
                            ${sr.doc_outputs.map(o => {
                                const isCur = Number(o.output_id) === Number(sr.output_id);
                                const oSel = Number(o.selisih || 0);
                                const oCol = Math.abs(oSel) > 0.0001 ? (oSel < 0 ? '#dc2626' : '#0369a1') : '#047857';
                                return `<tr style="border-bottom:1px solid #f1f5f9;background:${isCur ? '#fffbeb' : '#fff'};">
                                    <td style="padding:0.38rem 0.6rem;font-weight:${isCur ? '700' : '500'};color:#0f172a;">${esc(o.barang_nm)} ${isCur ? '<span style="font-size:0.65rem;color:#b45309;">(Disorot)</span>' : ''}</td>
                                    <td style="padding:0.38rem 0.6rem;text-align:right;font-variant-numeric:tabular-nums;">${fmtNum(o.qty_setor)} ${esc(o.satuan)}</td>
                                    <td style="padding:0.38rem 0.6rem;text-align:right;font-variant-numeric:tabular-nums;">${o.qty_terima !== null ? (fmtNum(o.qty_terima) + ' ' + esc(o.satuan)) : '-'}</td>
                                    <td style="padding:0.38rem 0.6rem;text-align:right;font-weight:700;color:${oCol};font-variant-numeric:tabular-nums;">${Math.abs(oSel) > 0.0001 ? ((oSel > 0 ? '+' : '') + fmtNum(oSel) + ' ' + esc(o.satuan)) : 'Sesuai'}</td>
                                </tr>`;
                            }).join('')}
                        </tbody>
                        <tfoot>
                            <tr style="background:#f8fafc;border-top:1px solid #cbd5e1;font-weight:800;color:#0f172a;">
                                <td style="padding:0.4rem 0.6rem;">Total Dokumen (${sr.doc_outputs.length} item)</td>
                                <td style="padding:0.4rem 0.6rem;text-align:right;font-variant-numeric:tabular-nums;">${fmtNum(totalSetorDoc)}</td>
                                <td style="padding:0.4rem 0.6rem;text-align:right;font-variant-numeric:tabular-nums;">${fmtNum(totalTerimaDoc)}</td>
                                <td style="padding:0.4rem 0.6rem;text-align:right;font-variant-numeric:tabular-nums;color:${Math.abs(totalSelisihDoc) > 0.0001 ? (totalSelisihDoc < 0 ? '#dc2626' : '#0369a1') : '#047857'};">${Math.abs(totalSelisihDoc) > 0.0001 ? ((totalSelisihDoc > 0 ? '+' : '') + fmtNum(totalSelisihDoc)) : '0'}</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>`
                : '';

            const atasanStatusHtml = sr.atasan_reviewed
                ? `<div style="margin-top:0.45rem;font-size:0.78rem;color:#065f46;background:#ecfdf5;padding:0.5rem 0.7rem;border-radius:6px;border:1px solid #a7f3d0;">
                    <strong>✓ Sudah Ditinjau Pimpinan:</strong> ${esc(sr.atasan_by)} (${esc(sr.atasan_at)})
                    ${sr.atasan_catatan ? `<div style="margin-top:0.2rem;color:#047857;">Catatan: ${esc(sr.atasan_catatan)}</div>` : ''}
                </div>`
                : '';

            document.getElementById('lacakBody').innerHTML = `
                <div class="sp-timeline-step">
                    <div style="font-size:0.82rem;font-weight:800;color:#0f172a;margin-bottom:0.45rem;">
                        <span class="sp-step-badge">1</span>${isPack ? 'Pengeluaran Bahan / WIP (Gudang &rarr; Lini Packaging)' : 'Pengeluaran Bahan Baku (Gudang &rarr; Produksi)'}
                    </div>
                    <div style="font-size:0.8rem;color:#334155;">${bppbHtml}</div>
                </div>

                <div class="sp-timeline-step">
                    <div style="font-size:0.82rem;font-weight:800;color:#0f172a;margin-bottom:0.45rem;">
                        <span class="sp-step-badge">2</span>${isPack ? 'Input Hasil Pengemasan FG (Lini Packaging)' : 'Input Hasil Produksi (Pihak Produksi)'}
                    </div>
                    <div style="font-size:0.8rem;color:#334155;display:grid;grid-template-columns:1fr 1fr;gap:0.45rem;">
                        <div>Penginput: <strong>${esc(sr.prod_by)}</strong></div>
                        <div>Waktu Input: <strong>${esc(sr.prod_at || '-')}</strong></div>
                        <div>${isPack ? 'Produk Jadi (FG)' : 'Barang WIP'}: <strong>${esc(sr.barang_nm)}</strong></div>
                        <div>${isPack ? 'Qty Setor Packaging' : 'Qty Setor Produksi'}: <strong>${fmtNum(sr.qty_setor)} ${esc(sr.satuan)}</strong></div>
                    </div>
                    ${sr.prod_catatan ? `<div style="margin-top:0.4rem;font-size:0.76rem;color:#475569;background:#f8fafc;padding:0.4rem 0.6rem;border-radius:6px;border:1px solid #e2e8f0;">Catatan: ${esc(sr.prod_catatan)}</div>` : ''}
                    ${docOutputsHtml}
                </div>

                <div class="sp-timeline-step" style="border-color:${sr.atasan_reviewed ? '#a7f3d0' : (isRev ? '#fecaca' : '#fde68a')};">
                    <div style="font-size:0.82rem;font-weight:800;color:#0f172a;margin-bottom:0.45rem;">
                        <span class="sp-step-badge">3</span>${isPack ? 'Verifikasi Penerimaan Aktual (Gudang FG)' : 'Verifikasi Penerimaan Aktual (Pihak Gudang)'}
                    </div>
                    <div style="font-size:0.8rem;color:#334155;display:grid;grid-template-columns:1fr 1fr;gap:0.45rem;">
                        <div>Verifikator Gudang: <strong>${esc(sr.verif_by || '-')}</strong></div>
                        <div>Waktu Verifikasi: <strong>${esc(sr.verif_at || '-')}</strong></div>
                        <div>Qty Terima Gudang: <strong>${sr.qty_terima !== null ? fmtNum(sr.qty_terima) + ' ' + esc(sr.satuan) : '-'}</strong></div>
                        <div>Selisih: <strong style="color:${isRev ? '#b45309' : (selVal < 0 ? '#dc2626' : '#0369a1')};">${esc(selTxt)}</strong></div>
                    </div>
                    <div style="margin-top:0.55rem;background:#fffbeb;padding:0.6rem 0.8rem;border-radius:8px;border:1px solid #fcd34d;border-left:3px solid #d97706;">
                        <div style="font-size:0.7rem;font-weight:700;color:#92400e;text-transform:uppercase;letter-spacing:0.03em;margin-bottom:0.2rem;">Catatan Gudang</div>
                        <div style="font-size:0.82rem;color:#0f172a;line-height:1.45;">${sr.verif_catatan ? esc(sr.verif_catatan) : '<span style="color:#64748b;">Tidak ada catatan tambahan.</span>'}</div>
                    </div>
                    ${atasanStatusHtml}
                </div>
            `;

            document.getElementById('modalLacakSelisih').style.display = 'flex';
        };

        window.closeLacakModal = function () {
            document.getElementById('modalLacakSelisih').style.display = 'none';
            activeLacakOutputId = null;
        };

        window.submitTandaiDitinjau = async function () {
            if (!activeLacakOutputId) return;
            const btn = document.getElementById('btnTandaiDitinjau');
            const catatan = document.getElementById('lacakAtasanCatatan')?.value || '';
            if (btn) {
                btn.disabled = true;
                btn.textContent = 'Menyimpan...';
            }

            try {
                const urlTpl = activeLacakSource === 'PACKAGING'
                    ? @json(route('gudang.po.approval_center.selisih_packaging_review', ['packId' => 999999]))
                    : @json(route('gudang.po.approval_center.selisih_produksi_review', ['outputId' => 999999]));
                const url = urlTpl.replace('999999', String(activeLacakOutputId));
                const res = await fetch(url, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''
                    },
                    body: JSON.stringify({ atasan_catatan: catatan })
                });
                const json = await res.json();
                if (!res.ok || json.status !== 'success') {
                    alert(json.message || 'Gagal menandai sudah ditinjau.');
                    return;
                }

                // Update row state locally & refresh KPI cards + sidebar badge
                const rowEl = document.querySelector(`#execSelisihTbody tr.sp-data-row[data-source="${activeLacakSource}"][data-output-id="${activeLacakOutputId}"]`);
                if (rowEl && json.data && Array.isArray(json.data.rows)) {
                    const updatedSr = json.data.rows.find(r => (r.source || 'PRODUKSI') === activeLacakSource && Number(r.output_id) === Number(activeLacakOutputId));
                    if (updatedSr) {
                        rowEl.dataset.reviewed = '1';
                        rowEl.dataset.json = JSON.stringify(updatedSr);
                        const statusCell = rowEl.children[6];
                        if (statusCell) {
                            statusCell.innerHTML = `<span style="font-size: 0.7rem; font-weight: 700; padding: 0.12rem 0.45rem; border-radius: 4px; background: #ecfdf5; color: #047857; border: 1px solid #a7f3d0;">Sudah Ditinjau</span>` +
                                (updatedSr.verif_catatan ? `<div style="font-size: 0.74rem; color: #334155; margin-top: 0.25rem; line-height: 1.35;">${esc(updatedSr.verif_catatan)}</div>` : '');
                        }
                    }
                }

                if (json.data) {
                    const d = json.data;
                    const total = Number(d.total_item || 0);
                    const revisi = Number(d.total_revisi || 0);
                    const reviewed = Number(d.total_reviewed || 0);
                    const net = Number(d.net_selisih_kg || 0);
                    const netKtn = Number(d.net_selisih_ktn || 0);

                    const chip = document.getElementById('execSelisihChip');
                    const val = document.getElementById('execSelisihVal');
                    const netEl = document.getElementById('execSelisihNet');
                    const revEl = document.getElementById('execSelisihRevisi');
                    const revChip = document.getElementById('execRevisiChip');
                    const revdEl = document.getElementById('execReviewedVal');
                    const revdChip = document.getElementById('execReviewedChip');
                    const sbBadge = document.getElementById('sidebarSelisihBadge');

                    if (chip) {
                        chip.className = 'kpi-chip ' + (total > 0 ? 'red' : 'green');
                        chip.textContent = total > 0 ? 'Perlu Pengecekan' : 'Semua Aman';
                    }
                    if (val) {
                        val.style.color = total > 0 ? '#dc2626' : '#059669';
                        val.innerHTML = `${total} <span style="font-size: 0.95rem; font-weight: 600; color: #71717a;">Item</span>`;
                    }
                    if (netEl) {
                        const wipCol = net < 0 ? '#dc2626' : '#0f172a';
                        const fgCol = netKtn < 0 ? '#dc2626' : '#0f172a';
                        netEl.innerHTML = `<span style="color:${wipCol};">${net > 0 ? '+' : ''}${fmtNum(net)} <span style="font-size:0.85rem;font-weight:600;color:#71717a;">Kg</span></span><span style="font-size:1rem;font-weight:400;color:#cbd5e1;">|</span><span style="color:${fgCol};">${netKtn > 0 ? '+' : ''}${fmtNum(netKtn)} <span style="font-size:0.85rem;font-weight:600;color:#71717a;">Ktn</span></span>`;
                    }
                    if (revEl) {
                        revEl.style.color = revisi > 0 ? '#b45309' : '#0f172a';
                        revEl.innerHTML = `${revisi} <span style="font-size: 0.95rem; font-weight: 600; color: #71717a;">Item</span>`;
                    }
                    if (revChip) {
                        revChip.className = 'kpi-chip ' + (revisi > 0 ? 'red' : 'neutral');
                        revChip.textContent = `${revisi} Item`;
                    }
                    if (revdEl) {
                        revdEl.innerHTML = `${reviewed} <span style="font-size: 0.95rem; font-weight: 600; color: #71717a;">Item</span>`;
                    }
                    if (revdChip) {
                        revdChip.textContent = `${reviewed} Selesai`;
                    }
                    if (sbBadge) {
                        if (total <= 0) {
                            sbBadge.style.display = 'none';
                        } else {
                            sbBadge.textContent = total;
                        }
                    }
                }

                window.closeLacakModal();
                window.filterSpRows();
            } catch (err) {
                alert('Terjadi gangguan koneksi.');
            } finally {
                if (btn) {
                    btn.disabled = false;
                    btn.textContent = 'Tandai Sudah Ditinjau';
                }
            }
        };

        window.filterSpRows();
    })();
</script>
@endsection
