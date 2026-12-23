@extends('layouts.app')

@section('title', 'Buku Mutasi Kas & Rekening Bank - PT Mirasa Food Industry')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/keuangan/kas_bank/kas-bank-mutasi.css') }}?v={{ file_exists(public_path('css/keuangan/kas_bank/kas-bank-mutasi.css')) ? filemtime(public_path('css/keuangan/kas_bank/kas-bank-mutasi.css')) : time() }}">
@endpush

@section('content')
@php
    $hasActiveFilter = !empty($filters['kas_bank_id'])
        || !empty($filters['tipe_mutasi'])
        || !empty($filters['jenis_transaksi'])
        || !empty($filters['search'])
        || !empty($filters['tgl_mulai'])
        || !empty($filters['tgl_selesai']);

    $baseTabParams = array_filter([
        'kas_bank_id'     => $filters['kas_bank_id'] ?: null,
        'jenis_transaksi' => $filters['jenis_transaksi'] ?: null,
        'search'          => $filters['search'] ?: null,
        'tgl_mulai'       => $filters['tgl_mulai'] ?: null,
        'tgl_selesai'     => $filters['tgl_selesai'] ?: null,
    ]);
@endphp

<div class="kb-page-container">
    <nav class="kb-breadcrumb" aria-label="Breadcrumb">
        <a href="{{ url('/') }}">Beranda</a>
        <span class="kb-breadcrumb-sep" aria-hidden="true">/</span>
        <a href="{{ route('keuangan.kas_bank.index') }}">Master Kas &amp; Bank</a>
        <span class="kb-breadcrumb-sep" aria-hidden="true">/</span>
        <span class="kb-breadcrumb-current">Buku Mutasi</span>
    </nav>

    <div class="kb-top-header">
        <div class="kb-title-group">
            <div class="kb-kicker">KEUANGAN &bull; BUKU KAS</div>
            <h1>Buku Mutasi Kas &amp; Rekening Bank</h1>
            <p class="kb-subtitle">
                Riwayat arus kas masuk, kas keluar, pelunasan hutang, transfer internal, dan penyesuaian saldo berjalan.
            </p>
        </div>

        <div class="kb-header-actions">
            <a href="{{ route('keuangan.kas_bank.rekening_koran', !empty($filters['kas_bank_id']) ? ['kas_bank_id' => $filters['kas_bank_id']] : []) }}"
               class="btn-pill-outline">
                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                </svg>
                <span>Rekening Koran</span>
            </a>

            <a href="{{ route('keuangan.kas_bank.index') }}" class="btn-pill-dark">
                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                </svg>
                <span>Master Rekening</span>
            </a>
        </div>
    </div>

    <div class="kb-metrics-grid">
        <div class="kb-metric-card">
            <div class="kb-metric-header">
                <div class="kb-metric-title">
                    <svg class="kb-metric-icon" width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 11l5-5m0 0l5 5m-5-5v12"/>
                    </svg>
                    <span>Arus Masuk (Kredit)</span>
                </div>
                <span class="kb-metric-dots" aria-hidden="true"><span></span><span></span><span></span></span>
            </div>
            <div class="kb-metric-value kb-val-emerald">+ Rp {{ number_format(round($totalMasuk), 0, ',', '.') }}</div>
            <div class="kb-metric-footer">
                <span class="kb-dot kb-dot-emerald" aria-hidden="true"></span>
                <span>{{ number_format($countMasuk) }} transaksi penerimaan</span>
            </div>
        </div>

        <div class="kb-metric-card">
            <div class="kb-metric-header">
                <div class="kb-metric-title">
                    <svg class="kb-metric-icon" width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 13l-5 5m0 0l-5-5m5 5V6"/>
                    </svg>
                    <span>Arus Keluar (Debit)</span>
                </div>
                <span class="kb-metric-dots" aria-hidden="true"><span></span><span></span><span></span></span>
            </div>
            <div class="kb-metric-value kb-val-rose">- Rp {{ number_format(round($totalKeluar), 0, ',', '.') }}</div>
            <div class="kb-metric-footer">
                <span class="kb-dot kb-dot-rose" aria-hidden="true"></span>
                <span>{{ number_format($countKeluar) }} transaksi pengeluaran</span>
            </div>
        </div>

        <div class="kb-metric-card">
            <div class="kb-metric-header">
                <div class="kb-metric-title">
                    <svg class="kb-metric-icon" width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
                    </svg>
                    <span>Net Arus Kas</span>
                </div>
                <span class="kb-metric-dots" aria-hidden="true"><span></span><span></span><span></span></span>
            </div>
            <div class="kb-metric-value {{ $netFlow >= 0 ? 'kb-val-emerald' : 'kb-val-rose' }}">
                {{ $netFlow >= 0 ? '+' : '-' }} Rp {{ number_format(round(abs($netFlow)), 0, ',', '.') }}
            </div>
            <div class="kb-metric-footer">
                <span class="kb-dot {{ $netFlow >= 0 ? 'kb-dot-emerald' : 'kb-dot-rose' }}" aria-hidden="true"></span>
                <span>Selisih neto periode aktif</span>
            </div>
        </div>

        <div class="kb-metric-card">
            <div class="kb-metric-header">
                <div class="kb-metric-title">
                    <svg class="kb-metric-icon" width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                    </svg>
                    <span>Baris Mutasi</span>
                </div>
                <span class="kb-metric-dots" aria-hidden="true"><span></span><span></span><span></span></span>
            </div>
            <div class="kb-metric-value">{{ number_format($mutasiList->total()) }}</div>
            <div class="kb-metric-footer">
                <span class="kb-dot kb-dot-slate" aria-hidden="true"></span>
                <span>Catatan sesuai filter aktif</span>
            </div>
        </div>
    </div>

    <div class="kb-main-card">
        <div class="kb-control-bar">
            <div class="kb-status-pills" role="tablist" aria-label="Filter arah mutasi">
                <a href="{{ route('keuangan.kas_bank.mutasi', $baseTabParams) }}"
                   role="tab"
                   aria-selected="{{ empty($filters['tipe_mutasi']) ? 'true' : 'false' }}"
                   class="kb-pill-tab {{ empty($filters['tipe_mutasi']) ? 'active' : '' }}">
                    <span>Semua</span>
                    <span class="kb-badge-count">{{ $countAll }}</span>
                </a>
                <a href="{{ route('keuangan.kas_bank.mutasi', array_merge($baseTabParams, ['tipe_mutasi' => 'MASUK'])) }}"
                   role="tab"
                   aria-selected="{{ ($filters['tipe_mutasi'] ?? '') === 'MASUK' ? 'true' : 'false' }}"
                   class="kb-pill-tab {{ ($filters['tipe_mutasi'] ?? '') === 'MASUK' ? 'active' : '' }}">
                    <span>Uang Masuk</span>
                    <span class="kb-badge-count">{{ $countMasuk }}</span>
                </a>
                <a href="{{ route('keuangan.kas_bank.mutasi', array_merge($baseTabParams, ['tipe_mutasi' => 'KELUAR'])) }}"
                   role="tab"
                   aria-selected="{{ ($filters['tipe_mutasi'] ?? '') === 'KELUAR' ? 'true' : 'false' }}"
                   class="kb-pill-tab {{ ($filters['tipe_mutasi'] ?? '') === 'KELUAR' ? 'active' : '' }}">
                    <span>Uang Keluar</span>
                    <span class="kb-badge-count">{{ $countKeluar }}</span>
                </a>
            </div>

            <form action="{{ route('keuangan.kas_bank.mutasi') }}" method="GET" id="filterMutasiForm" class="kb-filter-form">
                @if (!empty($filters['tipe_mutasi']))
                    <input type="hidden" name="tipe_mutasi" value="{{ $filters['tipe_mutasi'] }}">
                @endif

                <div class="kb-search-wrap">
                    <label for="mutasi_search" class="sr-only">Cari referensi atau uraian mutasi</label>
                    <svg class="kb-search-icon" width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                    <input type="text"
                           id="mutasi_search"
                           name="search"
                           class="kb-search-input"
                           value="{{ $filters['search'] ?? '' }}"
                           placeholder="Cari nomor referensi, keterangan, atau rekening..."
                           autocomplete="off">
                </div>

                <label for="mutasi_kas_bank_id" class="sr-only">Filter rekening kas atau bank</label>
                <select id="mutasi_kas_bank_id" name="kas_bank_id" class="kb-select-input auto-submit-filter">
                    <option value="">Semua Rekening</option>
                    @foreach ($kasBanks as $item)
                        <option value="{{ $item->kas_bank_id }}" {{ (string) ($filters['kas_bank_id'] ?? '') === (string) $item->kas_bank_id ? 'selected' : '' }}>
                            [{{ $item->kode_akun }}] {{ $item->nama_akun }}
                        </option>
                    @endforeach
                </select>

                <label for="mutasi_jenis_transaksi" class="sr-only">Filter jenis transaksi</label>
                <select id="mutasi_jenis_transaksi" name="jenis_transaksi" class="kb-select-input auto-submit-filter">
                    <option value="">Semua Jenis</option>
                    @foreach ($jenisLabels as $code => $label)
                        <option value="{{ $code }}" {{ ($filters['jenis_transaksi'] ?? '') === $code ? 'selected' : '' }}>
                            {{ $label }}
                        </option>
                    @endforeach
                </select>

                <label for="mutasi_tgl_mulai" class="sr-only">Tanggal mulai</label>
                <input id="mutasi_tgl_mulai" type="date" name="tgl_mulai" class="kb-date-input" value="{{ $filters['tgl_mulai'] ?? '' }}">

                <label for="mutasi_tgl_selesai" class="sr-only">Tanggal selesai</label>
                <input id="mutasi_tgl_selesai" type="date" name="tgl_selesai" class="kb-date-input" value="{{ $filters['tgl_selesai'] ?? '' }}">

                <button type="submit" class="btn-kb-filter">Terapkan</button>

                @if ($hasActiveFilter)
                    <a href="{{ route('keuangan.kas_bank.mutasi') }}" class="btn-kb-reset">Reset</a>
                @endif

                <div class="kb-total-badge">
                    Total: <strong>{{ $mutasiList->total() }}</strong> Baris
                </div>
            </form>
        </div>

        <div class="kb-table-wrap">
            <table class="kb-table">
                <thead>
                    <tr>
                        <th class="col-no text-center">No</th>
                        <th class="col-tgl">Tanggal</th>
                        <th class="col-rek">Rekening &amp; COA</th>
                        <th class="col-arah">Arah</th>
                        <th class="col-jenis">Jenis Transaksi</th>
                        <th class="col-ref">No. Referensi</th>
                        <th class="col-ket">Keterangan</th>
                        <th class="col-amount text-right">Saldo Sebelum</th>
                        <th class="col-amount text-right">Mutasi (+/-)</th>
                        <th class="col-amount text-right">Saldo Sesudah</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($mutasiList as $index => $item)
                        @php
                            $jenisText = $jenisLabels[$item->jenis_transaksi] ?? $item->jenis_transaksi;
                        @endphp
                        <tr>
                            <td class="text-center cell-index font-mono">{{ $mutasiList->firstItem() + $index }}</td>
                            <td class="cell-date font-mono">{{ $item->tgl_mutasi ? $item->tgl_mutasi->format('d/m/Y') : '-' }}</td>
                            <td>
                                <div class="kb-acc-title">{{ $item->kasBank->nama_akun ?? '-' }}</div>
                                <div class="kb-acc-meta font-mono">
                                    <span>{{ $item->kasBank->kode_akun ?? '-' }}</span>
                                    @if ($item->kasBank)
                                        <span aria-hidden="true">&bull;</span>
                                        <span class="kb-coa-inline">COA {{ $item->kasBank->getCoaKodeAkun() }}</span>
                                    @endif
                                </div>
                            </td>
                            <td>
                                @if ($item->tipe_mutasi === 'MASUK')
                                    <span class="kb-badge-mutasi kb-mutasi-masuk">
                                        <svg width="11" height="11" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M7 11l5-5m0 0l5 5m-5-5v12"/>
                                        </svg>
                                        <span>Masuk</span>
                                    </span>
                                @else
                                    <span class="kb-badge-mutasi kb-mutasi-keluar">
                                        <svg width="11" height="11" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M17 13l-5 5m0 0l-5-5m5 5V6"/>
                                        </svg>
                                        <span>Keluar</span>
                                    </span>
                                @endif
                            </td>
                            <td>
                                <span class="kb-tag-jenis">{{ $jenisText }}</span>
                            </td>
                            <td class="cell-ref font-mono">{{ $item->ref_no ?: '-' }}</td>
                            <td>
                                <div class="cell-ket-text">{{ $item->keterangan ?: '-' }}</div>
                                <div class="cell-ket-user">Oleh: {{ $item->created_by ?: 'SYSTEM' }}</div>
                            </td>
                            <td class="text-right cell-money-muted font-mono">
                                Rp {{ number_format(round($item->saldo_sebelum), 0, ',', '.') }}
                            </td>
                            <td class="text-right font-mono">
                                @if ($item->tipe_mutasi === 'MASUK')
                                    <span class="kb-amount-masuk">+Rp {{ number_format(round($item->nominal), 0, ',', '.') }}</span>
                                @else
                                    <span class="kb-amount-keluar">-Rp {{ number_format(round($item->nominal), 0, ',', '.') }}</span>
                                @endif
                            </td>
                            <td class="text-right cell-money-primary font-mono">
                                Rp {{ number_format(round($item->saldo_sesudah), 0, ',', '.') }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10">
                                <div class="kb-empty-state">
                                    <svg class="kb-empty-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                                    </svg>
                                    @if ($hasActiveFilter)
                                        <div class="kb-empty-title">Mutasi Tidak Ditemukan</div>
                                        <p class="kb-empty-text">
                                            Tidak ada riwayat mutasi yang cocok dengan kriteria filter saat ini.
                                        </p>
                                        <div class="kb-empty-action">
                                            <a href="{{ route('keuangan.kas_bank.mutasi') }}" class="btn-kb-filter">Reset Filter</a>
                                        </div>
                                    @else
                                        <div class="kb-empty-title">Belum Ada Mutasi Kas &amp; Bank</div>
                                        <p class="kb-empty-text">
                                            Mutasi otomatis tercatat saat transaksi BKM, BKK, transfer antar rekening, atau penyesuaian saldo diproses.
                                        </p>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($mutasiList->hasPages())
            <div class="kb-pagination-footer">
                <div class="kb-pagination-info">
                    Menampilkan {{ $mutasiList->firstItem() ?? 0 }} sampai {{ $mutasiList->lastItem() ?? 0 }} dari {{ $mutasiList->total() }} mutasi
                </div>
                <div>
                    {{ $mutasiList->appends(request()->query())->links() }}
                </div>
            </div>
        @endif
    </div>
</div>
@endsection

@push('scripts')
    <script src="{{ asset('js/keuangan/kas_bank/kas-bank-mutasi.js') }}?v={{ file_exists(public_path('js/keuangan/kas_bank/kas-bank-mutasi.js')) ? filemtime(public_path('js/keuangan/kas_bank/kas-bank-mutasi.js')) : time() }}"></script>
@endpush
