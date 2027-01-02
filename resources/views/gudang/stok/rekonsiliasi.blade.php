@extends('layouts.app')

@section('title', 'Rekonsiliasi Persediaan & COA Neraca - ERP PT Mirasa')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/gudang/stok/stok-rekonsiliasi.css') }}?v={{ file_exists(public_path('css/gudang/stok/stok-rekonsiliasi.css')) ? filemtime(public_path('css/gudang/stok/stok-rekonsiliasi.css')) : time() }}">
@endpush

@section('content')
<div class="rekon-container">
    <div class="rekon-header">
        <div>
            <h1 class="rekon-title">Rekonsiliasi Persediaan (Batch vs Ledger vs COA Neraca)</h1>
            <p class="rekon-subtitle">
                Audit kesesuaian nilai persediaan fisik per batch terhadap saldo buku besar COA Persediaan serta konsistensi kuantitas batch terhadap kartu stok.
            </p>
        </div>

        <div class="rekon-actions">
            <a href="{{ route('gudang.stok.index') }}" class="rekon-btn-outline">
                <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
                <span>Kembali ke Lacak Stok</span>
            </a>
            <a href="{{ route('gudang.stok.ledger') }}" class="rekon-btn-outline">
                <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                <span>Kartu Stok (Ledger)</span>
            </a>
        </div>
    </div>

    <form method="GET" action="{{ route('gudang.stok.rekonsiliasi') }}" class="rekon-filter-card">
        <div class="rekon-filter-group">
            <div class="rekon-field">
                <label for="gudang_id">Filter Gudang</label>
                <select name="gudang_id" id="gudang_id" class="rekon-select">
                    <option value="">Semua Gudang (Konsolidasi)</option>
                    @foreach($gudangList as $g)
                        <option value="{{ $g->gudang_id }}" {{ (int) $gudangId === (int) $g->gudang_id ? 'selected' : '' }}>
                            {{ $g->gudang_nm }} ({{ $g->gudang_cd }})
                        </option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="rekon-btn-solid">Terapkan Filter</button>
            @if($gudangId)
                <a href="{{ route('gudang.stok.rekonsiliasi') }}" class="rekon-btn-outline">Reset</a>
            @endif
        </div>
    </form>

    @if($rekonData['summary']['is_gudang_filtered'])
        <div class="rekon-info-banner">
            Filter gudang aktif: nilai stok batch hanya menghitung gudang terpilih, sedangkan saldo COA Neraca merupakan saldo buku besar perusahaan secara konsolidasi.
        </div>
    @endif

    <div class="rekon-kpi-grid">
        @if($canViewNilai ?? false)
        <div class="rekon-kpi-card">
            <div class="rekon-kpi-label">Total Nilai Stok Batch</div>
            <div class="rekon-kpi-value">Rp {{ number_format($rekonData['coa_totals']['total_nilai_stok'], 0, ',', '.') }}</div>
            <div class="rekon-kpi-note">Akumulasi sisa_qty x harga_satuan aktif</div>
        </div>
        <div class="rekon-kpi-card">
            <div class="rekon-kpi-label">Total Saldo COA Persediaan</div>
            <div class="rekon-kpi-value">Rp {{ number_format($rekonData['coa_totals']['total_saldo_coa'], 0, ',', '.') }}</div>
            <div class="rekon-kpi-note">Agregasi debet - kredit jurnal aktif</div>
        </div>
        <div class="rekon-kpi-card">
            <div class="rekon-kpi-label">Selisih Nilai (Stok - COA)</div>
            <div class="rekon-kpi-value" style="color: {{ abs($rekonData['coa_totals']['total_selisih']) > 1 ? '#dc2626' : '#166534' }};">
                Rp {{ number_format($rekonData['coa_totals']['total_selisih'], 0, ',', '.') }}
            </div>
            <div class="rekon-kpi-note">Toleransi pembulatan Rp 1</div>
        </div>
        @endif
        <div class="rekon-kpi-card">
            <div class="rekon-kpi-label">Deviasi Batch vs Kartu Stok</div>
            <div class="rekon-kpi-value" style="color: {{ $rekonData['summary']['total_batch_discrepancy_count'] > 0 ? '#dc2626' : '#166534' }};">
                {{ $rekonData['summary']['total_batch_discrepancy_count'] }} Batch
            </div>
            <div class="rekon-kpi-note">Selisih kuantitas di atas 0,0001</div>
        </div>
    </div>

    {{-- TABEL 1: REKONSILIASI NILAI BATCH VS COA PERSEDIAAN --}}
    <div class="rekon-card">
        <div class="rekon-card-header">
            <div>
                <h2 class="rekon-card-title">1. Rekonsiliasi Nilai Batch vs COA Persediaan</h2>
                <p class="rekon-card-desc">Perbandingan valuasi persediaan di gudang dengan saldo akun persediaan pada buku besar akuntansi.</p>
            </div>
        </div>
        <div class="rekon-table-wrap">
            <table class="rekon-table">
                <thead>
                    <tr>
                        <th>Kode COA</th>
                        <th>Nama Akun / Kelompok Persediaan</th>
                        @if($canViewNilai ?? false)
                            <th style="text-align: right;">Nilai Stok Batch</th>
                            <th style="text-align: right;">Saldo Buku Besar COA</th>
                            <th style="text-align: right;">Selisih (Stok - COA)</th>
                        @endif
                        <th style="text-align: center;">Status</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($rekonData['coa_reconciliation'] as $row)
                        <tr>
                            <td class="rekon-code">{{ $row['kode_akun'] }}</td>
                            <td>
                                <div style="font-weight: 700;">{{ $row['label'] }}</div>
                                <div style="font-size: 0.75rem; color: #64748b;">{{ $row['nama_akun'] }}</div>
                            </td>
                            @if($canViewNilai ?? false)
                                <td class="rekon-num">Rp {{ number_format($row['nilai_stok'], 0, ',', '.') }}</td>
                                <td class="rekon-num">Rp {{ number_format($row['saldo_coa'], 0, ',', '.') }}</td>
                                <td class="rekon-num" style="font-weight: 700; color: {{ abs($row['selisih']) > 1 ? '#dc2626' : '#166534' }};">
                                    Rp {{ number_format($row['selisih'], 0, ',', '.') }}
                                </td>
                            @endif
                            <td style="text-align: center;">
                                @if($row['status'] === 'MATCH')
                                    <span class="rekon-badge-match">SESUAI</span>
                                @else
                                    <span class="rekon-badge-diff">SELISIH</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="2">Total Keseluruhan Persediaan</td>
                        @if($canViewNilai ?? false)
                            <td class="rekon-num">Rp {{ number_format($rekonData['coa_totals']['total_nilai_stok'], 0, ',', '.') }}</td>
                            <td class="rekon-num">Rp {{ number_format($rekonData['coa_totals']['total_saldo_coa'], 0, ',', '.') }}</td>
                            <td class="rekon-num" style="color: {{ abs($rekonData['coa_totals']['total_selisih']) > 1 ? '#dc2626' : '#166534' }};">
                                Rp {{ number_format($rekonData['coa_totals']['total_selisih'], 0, ',', '.') }}
                            </td>
                        @endif
                        <td style="text-align: center;">
                            @if(abs($rekonData['coa_totals']['total_selisih']) <= 1)
                                <span class="rekon-badge-match">BALANCE</span>
                            @else
                                <span class="rekon-badge-diff">UNBALANCE</span>
                            @endif
                        </td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>

    {{-- TABEL 2: REKONSILIASI KUANTITAS BATCH VS KARTU STOK --}}
    <div class="rekon-card">
        <div class="rekon-card-header">
            <div>
                <h2 class="rekon-card-title">2. Rekonsiliasi Kuantitas Batch vs Kartu Stok (Ledger)</h2>
                <p class="rekon-card-desc">Daftar batch yang memiliki perbedaan antara sisa_qty pada dat_stok_batch dengan akumulasi IN/OUT di dat_stok_ledger.</p>
            </div>
        </div>

        @if(empty($rekonData['batch_ledger_discrepancies']))
            <div class="rekon-empty">
                Seluruh saldo kuantitas batch konsisten dengan akumulasi mutasi kartu stok (tidak ditemukan deviasi).
            </div>
        @else
            <div class="rekon-table-wrap">
                <table class="rekon-table">
                    <thead>
                        <tr>
                            <th>Gudang</th>
                            <th>Kode &amp; Nama Barang</th>
                            <th>Batch No</th>
                            <th>Grade</th>
                            <th style="text-align: right;">Sisa Qty Batch</th>
                            <th style="text-align: right;">Net Qty Ledger</th>
                            <th style="text-align: right;">Selisih</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($rekonData['batch_ledger_discrepancies'] as $item)
                            <tr>
                                <td>{{ $item['gudang_nm'] }}</td>
                                <td>
                                    <div style="font-weight: 700;">{{ $item['barang_nm'] }}</div>
                                    <div style="font-size: 0.75rem; color: #64748b;">{{ $item['barang_cd'] }} ({{ $item['satuan_nm'] }})</div>
                                </td>
                                <td class="rekon-code">{{ $item['batch_no'] }}</td>
                                <td>{{ $item['grade_cd'] }}</td>
                                <td class="rekon-num">{{ number_format($item['batch_qty'], 4, ',', '.') }}</td>
                                <td class="rekon-num">{{ number_format($item['ledger_qty'], 4, ',', '.') }}</td>
                                <td class="rekon-num" style="font-weight: 700; color: #dc2626;">
                                    {{ number_format($item['selisih_qty'], 4, ',', '.') }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>
@endsection
