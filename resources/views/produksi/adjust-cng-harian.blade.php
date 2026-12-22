@extends('layouts.app')

@section('title', 'Penyesuaian Gas CNG Harian & Balancing - PT Mirasa Food Industry')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/produksi/produksi-adjust-cng-harian.css') }}?v={{ filemtime(public_path('css/produksi/produksi-adjust-cng-harian.css')) }}">
@endpush

@section('content')
@php
    $modalCount = (int) (($report ?? [])['count'] ?? 0);
    $modalTot = (($report ?? [])['totals'] ?? [
        'total_wip_qty' => 0,
        'cng_mmbtu' => 0,
        'listrik_air_telp_nilai' => 0,
        'cng_nilai' => 0,
    ]);

    $prodDays = collect($report['days'] ?? [])->filter(fn($d) => !empty($d['has_data']));
    $tarifCngDefault = (float) ($tarifCngDefault ?? 263001.00);
    $defaultCngTarifUsd = (float) ($defaultCngTarifUsd ?? 14.50);
@endphp

<div class="adj-container">
    {{-- 1. BREADCRUMB --}}
    <nav class="adj-breadcrumb" aria-label="Breadcrumb">
        <a href="{{ route('produksi.cng-monitoring', ['tahun' => $year, 'bulan' => $month]) }}">Monitoring Gas CNG</a>
        <span class="adj-breadcrumb-sep">/</span>
        <span class="adj-breadcrumb-current">Penyesuaian Gas CNG Harian</span>
    </nav>

    {{-- 2. HEADER BAR --}}
    <div class="adj-header-bar">
        <div class="adj-header-info">
            <div class="adj-header-title">
                <a href="{{ route('produksi.cng-monitoring', ['tahun' => $year, 'bulan' => $month]) }}"
                   class="adj-back-link"
                   aria-label="Kembali ke Monitoring Gas CNG"
                   title="Kembali ke Monitoring Gas CNG">
                    <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                    </svg>
                </a>
                <h1>Penyesuaian Gas CNG Harian &amp; Balancing</h1>
                <span class="adj-pill-badge adj-pill-code">{{ $monthsList[$month] ?? $month }} {{ $year }}</span>
                <span class="adj-pill-badge">{{ $prodDays->count() }} Hari Kerja</span>
            </div>
            <p class="adj-header-desc">
                Worksheet koreksi pemakaian gas per tanggal kerja dan rekonsiliasi (balancing) dengan target tagihan faktur vendor.
            </p>
        </div>

        <div class="adj-header-actions">
            <form action="{{ route('produksi.adjust-cng-harian') }}" method="GET" class="adj-filter-form">
                <select name="pabrik" class="adj-filter-select" onchange="this.form.submit()" title="Pilih Lokasi / Entitas Pabrik" aria-label="Pilih Lokasi Pabrik">
                    <option value="ALL" {{ ($pabrikFilter ?? 'ALL') === 'ALL' ? 'selected' : '' }}>Semua Lokasi Pabrik</option>
                    @foreach(($entitasOptions ?? []) as $ent)
                        <option value="{{ $ent['code'] }}" {{ ($pabrikFilter ?? 'ALL') === $ent['code'] ? 'selected' : '' }}>
                            {{ $ent['label'] }}
                        </option>
                    @endforeach
                </select>
                <select name="bulan" class="adj-filter-select" onchange="this.form.submit()" aria-label="Pilih Bulan">
                    @foreach ($monthsList as $num => $nm)
                        <option value="{{ $num }}" {{ $num == $month ? 'selected' : '' }}>{{ $nm }}</option>
                    @endforeach
                </select>
                <select name="tahun" class="adj-filter-select" onchange="this.form.submit()" aria-label="Pilih Tahun">
                    @for ($y = date('Y'); $y >= 2024; $y--)
                        <option value="{{ $y }}" {{ $y == $year ? 'selected' : '' }}>{{ $y }}</option>
                    @endfor
                </select>
            </form>

            <a href="{{ route('produksi.cng-monitoring', ['tahun' => $year, 'bulan' => $month]) }}" class="btn-header-secondary">
                <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
                </svg>
                <span>Monitoring Gas CNG</span>
            </a>
        </div>
    </div>

    {{-- 3. SEGMENTED TAB SWITCHER --}}
    <div class="adj-tab-switcher" role="tablist">
        <a href="{{ route('produksi.adjust-utilitas', ['tahun' => $year, 'bulan' => $month]) }}" class="adj-tab-item">
            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
            </svg>
            <span>1. Rekonsiliasi Tagihan Bulanan (Faktur Total)</span>
        </a>
        <a href="{{ route('produksi.adjust-cng-harian', ['tahun' => $year, 'bulan' => $month]) }}" class="adj-tab-item active">
            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 18.657A8 8 0 016.343 7.343S7 9 9 10c0-2 .5-5 2.986-7C14 5 16.09 5.777 17.656 7.343A7.975 7.975 0 0120 13a7.975 7.975 0 01-2.343 5.657z"/>
            </svg>
            <span>2. Penyesuaian Gas Harian &amp; Balancing</span>
        </a>
    </div>

    {{-- 4. NOTIFIKASI SUKSES & ERROR --}}
    @if(session('success'))
        <div class="adj-flash-banner adj-flash-success" role="status">
            <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    @if(session('error'))
        <div class="adj-flash-banner adj-flash-error" role="alert">
            <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
            <span>{{ session('error') }}</span>
        </div>
    @endif

    @if($modalCount == 0)
        <div class="adj-empty-card">
            <svg width="40" height="40" fill="none" stroke="#cbd5e1" viewBox="0 0 24 24" style="margin: 0 auto 0.75rem auto;" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
            </svg>
            <div style="font-weight: 700; font-size: 1rem; color: #0f172a; margin-bottom: 0.25rem;">
                Tidak Ada Catatan Produksi
            </div>
            <p style="font-size: 0.825rem; margin: 0;">
                Belum terdapat lembar catatan produksi pada periode <strong>{{ $monthsList[$month] ?? $month }} {{ $year }}</strong>. Silakan pilih periode bulan lain pada filter di atas.
            </p>
        </div>
    @else
        {{-- 5. TOOLBAR CEPAT (BULK OFFSET HELPER) --}}
        <div class="quick-bulk-toolbar">
            <div class="bulk-toolbar-title">
                <svg width="17" height="17" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4"/>
                </svg>
                <span>Alat Bantu Penyesuaian Serentak (Bulk Offset)</span>
            </div>

            <div class="bulk-action-controls">
                <label for="input_bulk_offset" class="bulk-action-label">
                    Tambah / Kurang:
                </label>
                <input type="number" step="any"
                       id="input_bulk_offset"
                       class="input-bulk-step"
                       placeholder="0.0000"
                       title="Ketik angka selisih penyesuaian">
                <select id="select_bulk_unit" class="select-bulk-unit" aria-label="Satuan Bulk Offset">
                    <option value="MMBTU">MMBTU / hari</option>
                    <option value="RP">Rp (Nominal) / hari</option>
                </select>

                <button type="button" onclick="applyBulkOffset()" class="btn-bulk-apply" title="Tambahkan angka di atas ke seluruh hari kerja secara serentak">
                    <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 14l-7 7m0 0l-7-7m7 7V3"/>
                    </svg>
                    <span>Terapkan ke Seluruh Hari</span>
                </button>

                <button type="button" onclick="resetAllDailyInputs()" class="btn-bulk-reset" title="Kembalikan semua angka ke catatan awal lapangan">
                    <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                    </svg>
                    <span>Reset Awal</span>
                </button>
            </div>
        </div>

        {{-- 6. FORM UTAMA TABEL PENYESUAIAN HARIAN --}}
        <form id="formDailyCngBalancing" action="{{ route('produksi.adjust-cng-harian.store') }}" method="POST">
            @csrf
            <input type="hidden" name="tahun" value="{{ $year }}">
            <input type="hidden" name="bulan" value="{{ $month }}">
            <input type="hidden" name="pabrik" value="{{ $pabrikFilter }}">
            <input type="hidden" name="alasan_txt" id="input_hidden_alasan" value="Rekonsiliasi &amp; balancing pemakaian gas CNG periode {{ $monthsList[$month] ?? $month }} {{ $year }}">

            <div class="adj-card">
                <div class="adj-card-header">
                    <div>
                        <h2 class="adj-card-title">
                            Daftar Pemakaian Gas CNG Harian ({{ $prodDays->count() }} Hari Kerja &bull; {{ $monthsList[$month] ?? $month }} {{ $year }})
                        </h2>
                        <span class="adj-card-subtitle">
                            Ketik angka baru pada kolom <strong>MMBTU Baru</strong> atau <strong>Biaya Gas Baru</strong> untuk mengoreksi tanggal tertentu.
                        </span>
                    </div>
                    <div class="adj-card-header-actions">
                        <button type="button"
                                class="adj-btn-sync"
                                id="btnSyncAllJisdorHarian"
                                onclick="syncAllDailyJisdor(true)"
                                title="Sinkronkan kurs JISDOR Bank Indonesia per tanggal produksi">
                            <svg width="11" height="11" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                            </svg>
                            <span>Sync JISDOR</span>
                        </button>
                        <div class="adj-card-badge">
                            <span class="adj-status-dot"></span>
                            <span>Kurs Terkunci Per Tanggal Produksi</span>
                        </div>
                    </div>
                </div>

                <div class="adj-table-wrap">
                    <table class="table-cng-balancing" id="tableCngBalancing">
                        <thead>
                            <tr>
                                <th class="adj-cell-center" style="width: 40px;">No</th>
                                <th style="width: 115px;">Tanggal &amp; Hari</th>
                                <th style="width: 135px;">Dokumen SPK</th>
                                <th class="adj-cell-right" style="width: 100px;">Output WIP</th>
                                <th class="adj-cell-right" style="width: 120px;">Kurs JISDOR BI</th>
                                <th class="adj-cell-right" style="width: 100px;">MMBTU Awal</th>
                                <th class="adj-cell-right" style="width: 125px;">MMBTU Baru</th>
                                <th class="adj-cell-center" style="width: 90px;">&Delta; MMBTU</th>
                                <th class="adj-cell-right" style="width: 115px;">Biaya Awal</th>
                                <th class="adj-cell-right" style="width: 135px;">Biaya Gas Baru</th>
                                <th class="adj-cell-center" style="width: 100px;">&Delta; Biaya Rp</th>
                                <th class="adj-cell-right" style="width: 120px;">Estimasi HPP</th>
                                <th style="width: 150px;">Catatan Koreksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($prodDays as $d)
                                @php
                                    $dDate = $d['date'];
                                    $dOldMmbtu = (float) $d['cng_mmbtu'];
                                    $dOldNilai = (float) $d['cng_nilai'];
                                    $dOldTotalBiaya = (float) $d['total_biaya_produksi'];
                                    $dWip = (float) $d['total_wip_qty'];
                                    $dJisdor = (float) ($d['cng_kurs_jisdor'] ?? 18138);
                                    $dUsd = (float) ($d['cng_tarif_usd'] ?? $defaultCngTarifUsd);
                                    $dTarifRp = (float) ($d['cng_tarif'] ?? round($dUsd * $dJisdor, 2));
                                    $dHpp = (float) $d['hpp_per_kg'];
                                @endphp
                                <tr class="cng-daily-row"
                                    id="row_cng_{{ $dDate }}"
                                    data-date="{{ $dDate }}"
                                    data-old-mmbtu="{{ $dOldMmbtu }}"
                                    data-old-cng-nilai="{{ $dOldNilai }}"
                                    data-old-total-biaya="{{ $dOldTotalBiaya }}"
                                    data-cng-tarif="{{ $dTarifRp }}"
                                    data-cng-jisdor="{{ $dJisdor }}"
                                    data-cng-usd="{{ $dUsd }}"
                                    data-wip-qty="{{ $dWip }}"
                                    data-old-hpp="{{ $dHpp }}">

                                    <td class="adj-cell-center" style="color: #94a3b8; font-size: 0.75rem;">
                                        {{ $loop->iteration }}
                                    </td>

                                    <td>
                                        <strong style="color: #0f172a; font-size: 0.8rem;">{{ date('d/m/Y', strtotime($dDate)) }}</strong>
                                        <div style="font-size: 0.7rem; color: #64748b;">{{ $d['hari_nm'] }}</div>
                                    </td>

                                    <td>
                                        <div style="display: flex; align-items: center; gap: 0.35rem; flex-wrap: wrap;">
                                            <span style="font-size: 0.75rem; font-weight: 700; color: #334155;">{{ $d['primary_produksi_no'] }}</span>
                                            @if(!empty($d['entity_summary']['has_mfi']))
                                                <span class="adj-entity-badge" title="PT Mirasa Food Industry">MFI</span>
                                            @endif
                                            @if(!empty($d['entity_summary']['has_bmb']))
                                                <span class="adj-entity-badge" title="CV Bahtera Mandiri Bersama">BMB</span>
                                            @endif
                                        </div>
                                        <div style="font-size: 0.675rem; color: #64748b;">Shift {{ $d['shift_cd'] }}</div>
                                    </td>

                                    <td class="adj-cell-right adj-cell-mono" style="font-weight: 700; color: #0f172a;">
                                        {{ number_format($dWip, 0, ',', '.') }} kg
                                    </td>

                                    <td class="adj-cell-right adj-cell-mono" style="color: #334155; font-weight: 600;">
                                        <span class="cell-jisdor-rp">Rp {{ number_format($dJisdor, 0, ',', '.') }}</span>
                                        <div style="font-size: 0.65rem; color: #64748b; font-weight: 500;">${{ number_format($dUsd, 2) }} / MMBTU</div>
                                    </td>

                                    <td class="adj-cell-right adj-cell-mono" style="color: #475569; font-weight: 600;">
                                        {{ number_format($dOldMmbtu, 4, ',', '.') }}
                                    </td>

                                    <td class="adj-cell-right">
                                        <input type="hidden" name="days[{{ $dDate }}][old_mmbtu]" value="{{ $dOldMmbtu }}">
                                        <input type="hidden" name="days[{{ $dDate }}][old_nilai]" value="{{ $dOldNilai }}">
                                        <input type="hidden" name="days[{{ $dDate }}][cng_kurs_jisdor]" value="{{ $dJisdor }}">
                                        <input type="hidden" name="days[{{ $dDate }}][cng_tarif_usd]" value="{{ $dUsd }}">
                                        <input type="number" step="any" min="0"
                                               name="days[{{ $dDate }}][new_mmbtu]"
                                               class="input-cng-edit input-cng-mmbtu"
                                               value="{{ round($dOldMmbtu, 4) }}"
                                               oninput="onCngMmbtuChange('{{ $dDate }}')"
                                               title="Ketik kuantitas fisik MMBTU baru untuk tanggal ini">
                                    </td>

                                    <td class="adj-cell-center">
                                        <span class="badge-cng-variance badge-cng-zero badge-delta-mmbtu">0</span>
                                    </td>

                                    <td class="adj-cell-right adj-cell-mono" style="color: #475569; font-weight: 600;">
                                        Rp {{ number_format($dOldNilai, 0, ',', '.') }}
                                    </td>

                                    <td class="adj-cell-right">
                                        <input type="number" step="1" min="0"
                                               name="days[{{ $dDate }}][new_nilai]"
                                               class="input-cng-edit input-cng-nilai"
                                               value="{{ round($dOldNilai) }}"
                                               oninput="onCngNilaiChange('{{ $dDate }}')"
                                               title="Ketik nominal rupiah biaya gas baru untuk tanggal ini">
                                    </td>

                                    <td class="adj-cell-center">
                                        <span class="badge-cng-variance badge-cng-zero badge-delta-biaya">Rp 0</span>
                                    </td>

                                    <td class="adj-cell-right adj-cell-mono cell-hpp-baru" style="font-weight: 700; color: #0f172a;">
                                        Rp {{ number_format($dHpp, 0, ',', '.') }}/kg
                                    </td>

                                    <td>
                                        <input type="text"
                                               name="days[{{ $dDate }}][catatan]"
                                               class="input-catatan-inline"
                                               placeholder="Koreksi..."
                                               title="Catatan perubahan untuk tanggal ini">
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr>
                                <td colspan="3" class="adj-cell-center" style="color: #475569; text-transform: uppercase; font-size: 0.725rem;">
                                    TOTAL &amp; RATA-RATA:
                                </td>
                                <td class="adj-cell-right adj-cell-mono">
                                    {{ number_format((float) $modalTot['total_wip_qty'], 0, ',', '.') }} kg
                                </td>
                                <td class="adj-cell-right" style="color: #64748b; font-size: 0.75rem;">
                                    Rata-rata JISDOR
                                </td>
                                <td class="adj-cell-right adj-cell-mono" style="color: #475569;">
                                    {{ number_format((float) $modalTot['cng_mmbtu'], 4, ',', '.') }}
                                </td>
                                <td class="adj-cell-right adj-cell-mono" id="foot_total_mmbtu_baru">
                                    {{ number_format((float) $modalTot['cng_mmbtu'], 4, ',', '.') }} MMBTU
                                </td>
                                <td class="adj-cell-center" style="color: #64748b; font-size: 0.75rem;">
                                    &Delta; Total
                                </td>
                                <td class="adj-cell-right adj-cell-mono" style="color: #475569;" id="foot_total_cng_awal">
                                    Rp {{ number_format((float) $modalTot['cng_nilai'], 0, ',', '.') }}
                                </td>
                                <td class="adj-cell-right adj-cell-mono" id="foot_total_cng_baru">
                                    Rp {{ number_format((float) $modalTot['cng_nilai'], 0, ',', '.') }}
                                </td>
                                <td class="adj-cell-center" style="color: #64748b; font-size: 0.75rem;">
                                    &Delta; Biaya
                                </td>
                                <td class="adj-cell-right adj-cell-mono" id="foot_avg_hpp_baru">
                                    Rp {{ number_format((float) (($modalTot['total_wip_qty'] > 0) ? (array_sum(array_column($prodDays->toArray(), 'total_biaya_produksi')) / $modalTot['total_wip_qty']) : 0), 0, ',', '.') }}/kg
                                </td>
                                <td></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>

            {{-- STICKY BOTTOM ACTION BAR --}}
            <div class="bottom-submit-bar">
                <div class="bottom-summary-text" id="bottomSummaryDesc">
                    Seluruh lembar kerja gas harian sesuai data fisik saat ini (belum ada perubahan).
                </div>

                <div class="adj-dock-actions">
                    <a href="{{ route('produksi.cng-monitoring', ['tahun' => $year, 'bulan' => $month]) }}" class="btn-dock-cancel">
                        Batal
                    </a>

                    <button type="button"
                            id="btnSubmitDailyCng"
                            onclick="openModalConfirmAdjustCng()"
                            class="btn-dock-submit"
                            disabled>
                        <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                        </svg>
                        <span>Simpan &amp; Terapkan Penyesuaian Gas Harian</span>
                    </button>
                </div>
            </div>
        </form>

        {{-- MODAL KONFIRMASI AKUNTANSI --}}
        @include('produksi.partials.modal-confirm-adjust-cng')
    @endif
</div>
@endsection

@push('scripts')
    <script>
        window.adjustCngHarianConfig = {
            jisdorUrl: "{{ route('produksi.kurs-jisdor') }}"
        };
    </script>
    <script src="{{ asset('js/produksi/produksi-adjust-cng-harian.js') }}?v={{ filemtime(public_path('js/produksi/produksi-adjust-cng-harian.js')) }}"></script>
@endpush
