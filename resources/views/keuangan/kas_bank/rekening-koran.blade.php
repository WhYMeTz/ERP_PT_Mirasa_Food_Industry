@extends('layouts.app')

@section('title', 'Rekening Koran Bank - ' . ($statement['kas_bank']->nama_akun ?? 'Kas & Bank'))

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/keuangan/kas_bank/rekening-koran.css') }}?v={{ file_exists(public_path('css/keuangan/kas_bank/rekening-koran.css')) ? filemtime(public_path('css/keuangan/kas_bank/rekening-koran.css')) : time() }}">
@endpush

@section('content')
<div class="rk-page-container">
    <nav class="rk-breadcrumb no-print" aria-label="Breadcrumb">
        <a href="{{ url('/') }}">Beranda</a>
        <span class="rk-breadcrumb-sep" aria-hidden="true">/</span>
        <a href="{{ route('keuangan.kas_bank.index') }}">Master Kas &amp; Bank</a>
        <span class="rk-breadcrumb-sep" aria-hidden="true">/</span>
        <span class="rk-breadcrumb-current">Rekening Koran</span>
    </nav>

    <div class="rk-top-header no-print">
        <div class="rk-title-group">
            <div class="rk-kicker">KEUANGAN &bull; LAPORAN REKENING</div>
            <h1 class="rk-page-title">Rekening Koran Bank</h1>
            <p class="rk-page-subtitle">
                Laporan mutasi rekening resmi, saldo berjalan, rekonsiliasi perbendaharaan, dan cetak lembar A4.
            </p>
        </div>

        <div class="rk-header-actions">
            <a href="{{ route('keuangan.kas_bank.mutasi', ['kas_bank_id' => $selectedKasBankId]) }}" class="btn-pill-outline">
                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                </svg>
                <span>Buku Mutasi</span>
            </a>

            <a href="{{ route('keuangan.kas_bank.index') }}" class="btn-pill-dark">
                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                </svg>
                <span>Master Rekening</span>
            </a>
        </div>
    </div>

    <div class="rk-bank-grid no-print" role="list" aria-label="Pilihan rekening kas dan bank">
        @foreach ($kasBanks as $kb)
            @php
                $isActive = ((int) $kb->kas_bank_id === (int) $selectedKasBankId);
                $tagLabel = $kb->tipe_akun === 'KAS'
                    ? 'Kas Tunai'
                    : ($kb->bank_nama ?: 'Bank');
            @endphp
            <a href="{{ route('keuangan.kas_bank.rekening_koran', ['kas_bank_id' => $kb->kas_bank_id, 'preset' => $preset]) }}"
               role="listitem"
               aria-current="{{ $isActive ? 'page' : 'false' }}"
               class="rk-bank-card {{ $isActive ? 'active' : '' }}">
                <div class="rk-bank-card-header">
                    <span class="rk-bank-type-tag {{ $kb->tipe_akun === 'KAS' ? 'is-kas' : 'is-bank' }}">{{ $tagLabel }}</span>
                    <div class="rk-bank-card-tags">
                        @if ($isActive)
                            <span class="rk-active-marker">Terpilih</span>
                        @endif
                        <span class="rk-card-coa-pill font-mono">COA {{ $kb->getCoaKodeAkun() }}</span>
                    </div>
                </div>

                <div class="rk-bank-card-body">
                    <div class="rk-bank-card-name">{{ $kb->nama_akun }}</div>
                    <div class="rk-bank-card-norek font-mono">
                        {{ $kb->nomor_rekening ?: ($kb->tipe_akun === 'KAS' ? 'Brankas Tunai Pabrik' : 'Nomor rekening belum diisi') }}
                    </div>
                    @if ($kb->coa)
                        <div class="rk-bank-card-coa-name">{{ $kb->coa->nama_akun }}</div>
                    @endif
                </div>

                <div class="rk-bank-card-balance">
                    <div>
                        <span class="rk-balance-lbl">Saldo Buku</span>
                        <div class="rk-balance-val font-mono">Rp {{ number_format(round($kb->saldo_berjalan), 0, ',', '.') }}</div>
                    </div>
                    <span class="rk-card-action-hint">
                        {{ $isActive ? 'Aktif' : 'Buka Statement' }}
                    </span>
                </div>
            </a>
        @endforeach
    </div>

    <div class="rk-filter-card no-print">
        <div class="rk-preset-section">
            <span class="rk-filter-heading">Periode</span>
            <div class="rk-preset-group" role="tablist" aria-label="Preset periode rekening koran">
                <a href="{{ route('keuangan.kas_bank.rekening_koran', ['kas_bank_id' => $selectedKasBankId, 'preset' => 'today']) }}"
                   role="tab"
                   aria-selected="{{ $preset === 'today' ? 'true' : 'false' }}"
                   class="rk-preset-btn {{ $preset === 'today' ? 'active' : '' }}">
                    Hari Ini
                </a>
                <a href="{{ route('keuangan.kas_bank.rekening_koran', ['kas_bank_id' => $selectedKasBankId, 'preset' => 'this_month']) }}"
                   role="tab"
                   aria-selected="{{ $preset === 'this_month' ? 'true' : 'false' }}"
                   class="rk-preset-btn {{ $preset === 'this_month' ? 'active' : '' }}">
                    Bulan Ini
                </a>
                <a href="{{ route('keuangan.kas_bank.rekening_koran', ['kas_bank_id' => $selectedKasBankId, 'preset' => 'last_month']) }}"
                   role="tab"
                   aria-selected="{{ $preset === 'last_month' ? 'true' : 'false' }}"
                   class="rk-preset-btn {{ $preset === 'last_month' ? 'active' : '' }}">
                    Bulan Lalu
                </a>
                <a href="{{ route('keuangan.kas_bank.rekening_koran', ['kas_bank_id' => $selectedKasBankId, 'preset' => 'this_year']) }}"
                   role="tab"
                   aria-selected="{{ $preset === 'this_year' ? 'true' : 'false' }}"
                   class="rk-preset-btn {{ $preset === 'this_year' ? 'active' : '' }}">
                    Tahun Ini
                </a>
            </div>
        </div>

        <div class="rk-filter-actions">
            <form method="GET" action="{{ route('keuangan.kas_bank.rekening_koran') }}" class="rk-custom-form">
                <input type="hidden" name="kas_bank_id" value="{{ $selectedKasBankId }}">
                <input type="hidden" name="preset" value="custom">

                <label for="rk_start_date" class="rk-date-label">Dari</label>
                <input id="rk_start_date" type="date" name="start_date" value="{{ $startDate }}" class="rk-input-date" required>

                <label for="rk_end_date" class="rk-date-label">Sampai</label>
                <input id="rk_end_date" type="date" name="end_date" value="{{ $endDate }}" class="rk-input-date" required>

                <button type="submit" class="btn-rk-action btn-rk-dark">
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"/>
                    </svg>
                    <span>Tampilkan</span>
                </button>
            </form>

            @if ($statement)
                <button type="button"
                        id="btnExportCsv"
                        class="btn-rk-action btn-rk-outline"
                        data-table-id="tableRekeningKoran"
                        data-filename="Rekening_Koran_{{ $statement['kas_bank']->kode_akun ?? 'ACC' }}_{{ $startDate }}_{{ $endDate }}.csv">
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                    </svg>
                    <span>Export CSV</span>
                </button>

                <button type="button" id="btnPrintRk" class="btn-rk-action btn-rk-outline">
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/>
                    </svg>
                    <span>Cetak A4</span>
                </button>
            @endif
        </div>
    </div>

    @if ($statement)
        @php
            $kb = $statement['kas_bank'];
            $bankNameUpper = strtoupper($kb->bank_nama ?: ($kb->tipe_akun === 'KAS' ? 'KAS TUNAI OPERASIONAL' : 'BANK'));
            $coaDisplay = $kb->coa
                ? '[' . $kb->coa->kode_akun . '] ' . $kb->coa->nama_akun
                : 'COA ' . $kb->getCoaKodeAkun();
        @endphp
        <div class="rk-sheet">
            <div class="rk-header-top">
                <div class="rk-company-block">
                    <h2 class="rk-company-title">PT MIRASA FOOD INDUSTRY</h2>
                    <div class="rk-company-subtitle">Produsen Makanan Ringan &amp; Olahan Hasil Bumi</div>
                    <div class="rk-company-address">
                        Jl. Magelang - Purworejo Km. 9, Magelang, Jawa Tengah 56172<br>
                        Divisi Keuangan &amp; Perbendaharaan &bull; Telp: (0293) 364888 &bull; finance@mirasafood.com
                    </div>
                </div>

                <div class="rk-statement-badge-box">
                    <div class="rk-bank-brand-title">{{ $bankNameUpper }}</div>
                    <div class="rk-statement-subtitle">Laporan Rekening Koran Resmi &bull; Bank Statement</div>
                    <div class="rk-bank-account-pill font-mono">
                        <span>No. Rek: <strong>{{ $kb->nomor_rekening ?: ($kb->tipe_akun === 'KAS' ? 'KAS-OPERASIONAL' : '-') }}</strong></span>
                        <span class="rk-pill-sep" aria-hidden="true">&bull;</span>
                        <span class="rk-pill-coa">{{ $coaDisplay }}</span>
                    </div>
                </div>
            </div>

            <div class="rk-meta-grid">
                <div class="rk-meta-item">
                    <span class="rk-meta-label">Nomor Rekening</span>
                    <span class="rk-meta-val font-mono">{{ $kb->nomor_rekening ?: ($kb->tipe_akun === 'KAS' ? 'KAS-OPERASIONAL' : '-') }}</span>
                </div>
                <div class="rk-meta-item">
                    <span class="rk-meta-label">Pemilik Akun</span>
                    <span class="rk-meta-val">{{ $kb->atas_nama ?: 'PT Mirasa Food Industry' }}</span>
                </div>
                <div class="rk-meta-item">
                    <span class="rk-meta-label">Cabang / Unit</span>
                    <span class="rk-meta-val">{{ $kb->cabang ?: 'Kantor Pusat Magelang' }}</span>
                </div>
                <div class="rk-meta-item">
                    <span class="rk-meta-label">Akun COA</span>
                    <span class="rk-meta-val font-mono">{{ $coaDisplay }}</span>
                </div>
                <div class="rk-meta-item">
                    <span class="rk-meta-label">Periode Mutasi</span>
                    <span class="rk-meta-val font-mono">{{ \Carbon\Carbon::parse($startDate)->format('d/m/Y') }} s/d {{ \Carbon\Carbon::parse($endDate)->format('d/m/Y') }}</span>
                </div>
                <div class="rk-meta-item">
                    <span class="rk-meta-label">Tanggal Cetak</span>
                    <span class="rk-meta-val font-mono">{{ now()->format('d/m/Y H:i') }} WIB</span>
                </div>
            </div>

            <div class="rk-summary-bar">
                <div class="rk-summary-card">
                    <div class="rk-sum-label">Saldo Awal</div>
                    <div class="rk-sum-amount font-mono">Rp {{ number_format(round($statement['saldo_awal']), 0, ',', '.') }}</div>
                    <div class="rk-sum-count">
                        <span class="rk-dot rk-dot-slate" aria-hidden="true"></span>
                        <span>Per {{ \Carbon\Carbon::parse($startDate)->format('d M Y') }}</span>
                    </div>
                </div>

                <div class="rk-summary-card">
                    <div class="rk-sum-label">Total Kredit / Masuk (CR)</div>
                    <div class="rk-sum-amount rk-sum-emerald font-mono">+ Rp {{ number_format(round($statement['total_kredit']), 0, ',', '.') }}</div>
                    <div class="rk-sum-count">
                        <span class="rk-dot rk-dot-emerald" aria-hidden="true"></span>
                        <span>{{ $statement['count_kredit'] }} transaksi masuk</span>
                    </div>
                </div>

                <div class="rk-summary-card">
                    <div class="rk-sum-label">Total Debet / Keluar (DB)</div>
                    <div class="rk-sum-amount rk-sum-rose font-mono">- Rp {{ number_format(round($statement['total_debet']), 0, ',', '.') }}</div>
                    <div class="rk-sum-count">
                        <span class="rk-dot rk-dot-rose" aria-hidden="true"></span>
                        <span>{{ $statement['count_debet'] }} transaksi keluar</span>
                    </div>
                </div>

                <div class="rk-summary-card rk-summary-card--ending">
                    <div class="rk-sum-label">Saldo Akhir</div>
                    <div class="rk-sum-amount font-mono">Rp {{ number_format(round($statement['saldo_akhir']), 0, ',', '.') }}</div>
                    <div class="rk-sum-count">
                        <span class="rk-dot rk-dot-sky" aria-hidden="true"></span>
                        <span>Per {{ \Carbon\Carbon::parse($endDate)->format('d M Y') }}</span>
                    </div>
                </div>
            </div>

            <div class="rk-table-wrapper">
                <table class="rk-table" id="tableRekeningKoran">
                    <thead>
                        <tr>
                            <th class="col-rk-date">Tanggal &amp; Jam</th>
                            <th class="col-rk-ref">No. Referensi</th>
                            <th class="col-rk-type">Jenis</th>
                            <th>Uraian Transaksi</th>
                            <th class="col-rk-amt text-right">Mutasi Keluar (DB)</th>
                            <th class="col-rk-amt text-right">Mutasi Masuk (CR)</th>
                            <th class="col-rk-bal text-right">Saldo Akhir</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr class="rk-row-opening-balance">
                            <td class="font-mono">{{ \Carbon\Carbon::parse($startDate)->format('d/m/Y') }}</td>
                            <td class="font-mono rk-muted">-</td>
                            <td>
                                <span class="rk-type-pill rk-type-neutral">SALDO AWAL</span>
                            </td>
                            <td class="rk-opening-desc">Saldo awal sebelum rentang periode ini</td>
                            <td class="rk-num">-</td>
                            <td class="rk-num">-</td>
                            <td class="rk-num rk-running-balance">Rp {{ number_format(round($statement['saldo_awal']), 0, ',', '.') }}</td>
                        </tr>

                        @forelse ($statement['rows'] as $row)
                            @php
                                $jenisClass = match (true) {
                                    str_contains($row['jenis_transaksi'], 'VOID') => 'rk-type-rose',
                                    in_array($row['jenis_transaksi'], ['BKK', 'PENGELUARAN_OPERASIONAL', 'BAYAR_HUTANG'], true) => 'rk-type-rose',
                                    in_array($row['jenis_transaksi'], ['BKM', 'PENERIMAAN_KAS', 'BAYAR_PIUTANG'], true) => 'rk-type-emerald',
                                    in_array($row['jenis_transaksi'], ['TRANSFER', 'MUTASI_KAS'], true) => 'rk-type-sky',
                                    default => 'rk-type-neutral',
                                };
                            @endphp
                            <tr>
                                <td class="font-mono">
                                    <div class="rk-date-main">{{ \Carbon\Carbon::parse($row['tgl_mutasi'])->format('d/m/Y') }}</div>
                                    <div class="rk-date-sub">{{ $row['jam_mutasi'] }} WIB</div>
                                </td>
                                <td>
                                    <span class="rk-ref-code font-mono">{{ $row['no_referensi'] }}</span>
                                </td>
                                <td>
                                    <span class="rk-type-pill {{ $jenisClass }}">{{ $row['jenis_transaksi'] }}</span>
                                </td>
                                <td>
                                    <div class="rk-desc-main">{{ $row['keterangan'] }}</div>
                                    <div class="rk-desc-sub">Dicatat oleh: {{ $row['created_by'] ?: 'SYSTEM' }}</div>
                                </td>
                                <td class="rk-num rk-debet">
                                    {{ $row['debet'] > 0 ? 'Rp ' . number_format(round($row['debet']), 0, ',', '.') : '-' }}
                                </td>
                                <td class="rk-num rk-kredit">
                                    {{ $row['kredit'] > 0 ? 'Rp ' . number_format(round($row['kredit']), 0, ',', '.') : '-' }}
                                </td>
                                <td class="rk-num rk-running-balance">
                                    Rp {{ number_format(round($row['saldo_berjalan']), 0, ',', '.') }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="rk-empty-row">
                                    Tidak ada mutasi transaksi pada rentang tanggal ini. Saldo rekening tetap sebesar saldo awal periode.
                                </td>
                            </tr>
                        @endforelse

                        <tr class="rk-total-row">
                            <td colspan="4" class="rk-total-label">Total Mutasi &amp; Saldo Akhir</td>
                            <td class="rk-num rk-debet">- Rp {{ number_format(round($statement['total_debet']), 0, ',', '.') }}</td>
                            <td class="rk-num rk-kredit">+ Rp {{ number_format(round($statement['total_kredit']), 0, ',', '.') }}</td>
                            <td class="rk-num rk-total-ending">Rp {{ number_format(round($statement['saldo_akhir']), 0, ',', '.') }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="rk-signature-grid">
                <div class="rk-sign-card">
                    <div class="rk-sign-role">Dibuat &amp; Diverifikasi</div>
                    <div class="rk-sign-line">( ............................................ )</div>
                    <div class="rk-sign-date">Kasir / Perbendaharaan</div>
                </div>
                <div class="rk-sign-card">
                    <div class="rk-sign-role">Diperiksa Oleh</div>
                    <div class="rk-sign-line">( ............................................ )</div>
                    <div class="rk-sign-date">Supervisor Akuntansi</div>
                </div>
                <div class="rk-sign-card">
                    <div class="rk-sign-role">Disetujui Oleh</div>
                    <div class="rk-sign-line">( ............................................ )</div>
                    <div class="rk-sign-date">Manajer Keuangan &amp; Direktur</div>
                </div>
            </div>
        </div>
    @else
        <div class="rk-empty-card">
            <div class="rk-empty-title">Belum Ada Rekening Aktif</div>
            <p class="rk-empty-text">Tambahkan rekening kas atau bank terlebih dahulu pada Master Kas &amp; Bank untuk melihat rekening koran.</p>
            <a href="{{ route('keuangan.kas_bank.index') }}" class="btn-pill-dark">Ke Master Rekening</a>
        </div>
    @endif
</div>
@endsection

@push('scripts')
    <script src="{{ asset('js/keuangan/kas_bank/rekening-koran.js') }}?v={{ file_exists(public_path('js/keuangan/kas_bank/rekening-koran.js')) ? filemtime(public_path('js/keuangan/kas_bank/rekening-koran.js')) : time() }}"></script>
@endpush
