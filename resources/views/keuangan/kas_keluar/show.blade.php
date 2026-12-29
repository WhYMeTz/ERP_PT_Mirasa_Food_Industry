@extends('layouts.app')

@section('title', 'Bukti Kas Keluar - ' . $bkk->bkk_no)

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/keuangan/kas_keluar/kas-keluar-index.css') }}?v={{ file_exists(public_path('css/keuangan/kas_keluar/kas-keluar-index.css')) ? filemtime(public_path('css/keuangan/kas_keluar/kas-keluar-index.css')) : time() }}">
    <link rel="stylesheet" href="{{ asset('css/keuangan/kas_keluar/kas-keluar-show.css') }}?v={{ file_exists(public_path('css/keuangan/kas_keluar/kas-keluar-show.css')) ? filemtime(public_path('css/keuangan/kas_keluar/kas-keluar-show.css')) : time() }}">
@endpush

@section('content')
@php
    $tglKeluarCarbon = $bkk->tgl_keluar ? \Carbon\Carbon::parse($bkk->tgl_keluar)->locale('id') : null;
    $tglKeluarLong = $tglKeluarCarbon ? $tglKeluarCarbon->translatedFormat('d F Y') : '-';
    $tglKeluarShort = $tglKeluarCarbon ? $tglKeluarCarbon->format('d/m/Y') : '-';
    $revisiNo = max(0, (int) ($bkk->version_no ?? 1) - 1);

    $formattedTotal = 'Rp ' . number_format((float) $bkk->total_keluar, 0, ',', '.');
    $penerimaTxt = $bkk->penerima_nama ?: '-';
    $kasBankNm = $bkk->kasBank->nama_akun ?? '-';
    $noRekeningTxt = ($bkk->kasBank && $bkk->kasBank->nomor_rekening)
        ? $bkk->kasBank->nomor_rekening
        : (($bkk->kasBank && $bkk->kasBank->tipe_akun === 'BANK') ? 'Rekening Bank' : 'Kas Fisik');

    $metodeLabel = match ($bkk->metode_bayar) {
        'CASH'     => 'Tunai / Cash',
        'TRANSFER' => 'Transfer Bank',
        'GIRO', 'GIRO_CEK' => 'Cek / Giro',
        'LAINNYA'  => 'Lainnya',
        default    => $bkk->metode_bayar ?: '-',
    };

    $statusChipClass = match ($bkk->status_cd) {
        'POSTED' => 'is-posted',
        'DRAFT'  => 'is-draft',
        'VOID'   => 'is-void',
        default  => '',
    };

    $statusIndicatorClass = match ($bkk->status_cd) {
        'POSTED' => 'bkk-status-posted',
        'DRAFT'  => 'bkk-status-draft',
        'VOID'   => 'bkk-status-void',
        default  => '',
    };

    $statusIndicatorLabel = match ($bkk->status_cd) {
        'POSTED' => 'POSTED (Terbit)',
        'DRAFT'  => 'DRAFT (Menunggu Verifikasi)',
        'VOID'   => 'VOID (Dibatalkan)',
        default  => $bkk->status_cd ?: '-',
    };

    $kategoriMap = [
        'BIAYA_OPERASIONAL'     => 'Biaya Operasional Umum',
        'LISTRIK_AIR'           => 'Listrik & Air',
        'BBM_TRANSPORT'         => 'BBM / Solar / Transport',
        'PEMELIHARAAN_MESIN'    => 'Pemeliharaan & Servis Mesin',
        'PERLENGKAPAN_ATK'      => 'Perlengkapan & ATK',
        'KONSUMSI_RUMAH_TANGGA' => 'Konsumsi & Rumah Tangga',
        'RISET_QC'              => 'Riset & Pengujian QC',
        'PENGIRIMAN_EKSPEDISI'  => 'Pengiriman & Ekspedisi',
        'GAJI_UPAH_HARIAN'      => 'Upah / Gaji Harian',
        'LAINNYA'               => 'Lainnya',
    ];
    $kategoriLabel = $bkk->kategoriPengeluaran?->nama_kategori
        ?: ($kategoriMap[$bkk->kategori_pengeluaran]
            ?? ($bkk->kategori_pengeluaran
                ? ucwords(strtolower(str_replace('_', ' ', (string) $bkk->kategori_pengeluaran)))
                : '-'));

    $coaText = $bkk->coa
        ? ($bkk->coa->kode_akun . ' - ' . $bkk->coa->nama_akun)
        : ($bkk->status_cd === 'DRAFT' ? 'Menunggu verifikasi akuntansi' : 'Belum ditentukan');

    $terbilangText = ucwords(trim((string) $bkk->terbilang));

    $penerimaCaption = 'Pihak Penerima';
    if ($bkk->pemohon) {
        $penerimaCaption = $bkk->pemohon->jabatan_nm
            ?: ($bkk->departemen_pemohon
                ? 'Karyawan (' . $bkk->departemen_pemohon . ')'
                : ($bkk->pemohon->departemen_cd ? 'Karyawan (' . $bkk->pemohon->departemen_cd . ')' : 'Karyawan'));
    } elseif ($bkk->tipe_penerima === 'KARYAWAN') {
        $penerimaCaption = $bkk->departemen_pemohon
            ? 'Karyawan (' . $bkk->departemen_pemohon . ')'
            : 'Karyawan Internal';
    } elseif ($bkk->departemen_pemohon) {
        $penerimaCaption = 'Pihak Ketiga / ' . $bkk->departemen_pemohon;
    }

    $formatQty = static function ($qty): string {
        $val = (float) $qty;
        if ($val <= 0) {
            $val = 1.0;
        }
        return fmod($val, 1.0) === 0.0
            ? number_format($val, 0, ',', '.')
            : number_format($val, 2, ',', '.');
    };
@endphp

<div class="bkk-show-container">

    <div class="bkk-show-toolbar no-print">
        <div class="bkk-show-toolbar-left">
            <a href="{{ route('keuangan.kas_keluar.index') }}" class="btn-pill-outline">
                <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                </svg>
                <span>Daftar BKK</span>
            </a>

            <div class="bkk-show-doc-heading">
                <h1 class="bkk-show-page-title">{{ $bkk->bkk_no }}</h1>
                <span class="bkk-status-indicator {{ $statusIndicatorClass }}">
                    <span class="bkk-status-dot" aria-hidden="true"></span>
                    <span>{{ $statusIndicatorLabel }}</span>
                </span>
            </div>
        </div>

        <div class="bkk-show-toolbar-actions">
            @if (Auth::user()?->canCreateBayarHutang() ?? false)
                <a href="{{ route('keuangan.kas_keluar.create') }}" class="btn-pill-outline">
                    <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.25" d="M12 4v16m8-8H4"/>
                    </svg>
                    <span>Catat Kas Keluar</span>
                </a>
            @endif

            <button type="button" data-bkk-print class="btn-pill-dark">
                <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/>
                </svg>
                <span>Cetak Voucher</span>
            </button>

            @if (in_array($bkk->status_cd, ['DRAFT', 'POSTED'], true) && (Auth::user()?->canVoidBayarHutang() ?? false))
                <button type="button"
                        class="btn-bkk-danger"
                        data-bkk-void-trigger
                        data-bkk-id="{{ $bkk->bkk_id }}"
                        data-bkk-no="{{ $bkk->bkk_no }}"
                        data-bkk-total="{{ $formattedTotal }}"
                        data-bkk-kas="{{ $kasBankNm }}">
                    <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                    </svg>
                    <span>Batalkan BKK (Void)</span>
                </button>
            @endif
        </div>
    </div>

    @if (session('success'))
        <div class="bkk-alert-banner is-success no-print" role="status">
            <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
            </svg>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    @if (session('error'))
        <div class="bkk-alert-banner is-danger no-print" role="alert">
            <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
            </svg>
            <span>{{ session('error') }}</span>
        </div>
    @endif

    @if (isset($errors) && $errors->any())
        <div class="bkk-alert-banner is-danger no-print" role="alert">
            <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
            </svg>
            <span>{{ $errors->first() }}</span>
        </div>
    @endif

    @if ($bkk->status_cd === 'DRAFT')
        <div class="bkk-status-banner is-draft no-print" role="status">
            <div class="bkk-status-banner-row">
                <div class="bkk-status-banner-main">
                    <svg class="bkk-status-banner-icon" width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    <div>
                        <h2 class="bkk-status-banner-title">Menunggu Verifikasi Akuntansi (Draft)</h2>
                        <p class="bkk-status-banner-desc">
                            Saldo kas/bank sudah terpotong saat pencatatan Kasir. Bagian Akuntansi perlu memverifikasi pos akun beban (COA) pada menu Verifikasi &amp; Jurnal Umum untuk menerbitkan jurnal resmi.
                        </p>
                    </div>
                </div>
                @if (Auth::user()?->canCreateJurnal() ?? false)
                    <a href="{{ route('keuangan.verifikasi_jurnal.index') }}" class="btn-pill-dark">
                        <span>Verifikasi di Jurnal Akuntansi</span>
                    </a>
                @endif
            </div>
        </div>
    @elseif ($bkk->status_cd === 'POSTED')
        <div class="bkk-status-banner is-posted no-print">
            <div class="bkk-status-banner-head">
                <div class="bkk-status-banner-head-left">
                    <span class="bkk-status-indicator bkk-status-posted">
                        <span class="bkk-status-dot" aria-hidden="true"></span>
                        <span>POSTED</span>
                    </span>
                    <h2 class="bkk-status-banner-title">Jurnal Umum GL Telah Diterbitkan</h2>
                </div>
                @if ($bkk->jurnal)
                    <a href="{{ route('keuangan.jurnal.index', ['search' => $bkk->jurnal->jurnal_no]) }}" class="bkk-status-banner-link">
                        <span>Lihat di Buku Jurnal Umum</span>
                    </a>
                @endif
            </div>

            <div class="bkk-gl-summary-grid">
                <div class="bkk-gl-summary-item">
                    <span class="bkk-gl-summary-label">No. Jurnal Umum</span>
                    <span class="bkk-gl-summary-value is-mono">{{ $bkk->jurnal->jurnal_no ?? '-' }}</span>
                </div>
                <div class="bkk-gl-summary-item">
                    <span class="bkk-gl-summary-label">Akun COA Beban (Debet)</span>
                    <span class="bkk-gl-summary-value is-emerald">{{ $coaText }}</span>
                </div>
                <div class="bkk-gl-summary-item">
                    <span class="bkk-gl-summary-label">Sumber Kas / Bank (Kredit)</span>
                    <span class="bkk-gl-summary-value">{{ $kasBankNm }}</span>
                </div>
                <div class="bkk-gl-summary-item">
                    <span class="bkk-gl-summary-label">Nominal Double-Entry</span>
                    <span class="bkk-gl-summary-value is-mono tabular-nums">{{ $formattedTotal }}</span>
                </div>
            </div>
        </div>
    @elseif ($bkk->status_cd === 'VOID')
        <div class="bkk-status-banner is-void no-print" role="alert">
            <div class="bkk-status-banner-main">
                <svg class="bkk-status-banner-icon" width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/>
                </svg>
                <div>
                    <h2 class="bkk-status-banner-title">Dokumen Bukti Kas Keluar Dibatalkan (VOID)</h2>
                    <p class="bkk-status-banner-desc">
                        Alasan: {{ $bkk->alasan_void ?: '-' }}. Dibatalkan oleh {{ $bkk->void_by ?? 'Sistem' }} pada {{ $bkk->void_dt ? \Carbon\Carbon::parse($bkk->void_dt)->format('d/m/Y H:i') : '-' }}. Saldo kas/bank telah dikembalikan dan Jurnal Umum terkait dibatalkan otomatis.
                    </p>
                </div>
            </div>
        </div>
    @endif

    <article id="printableVoucher" class="bkk-voucher-sheet" aria-label="Lembar Bukti Kas Keluar {{ $bkk->bkk_no }}">

        @if ($bkk->status_cd === 'VOID')
            <div class="bkk-voucher-void-bar">
                DOKUMEN DIBATALKAN (VOID) &middot; TIDAK BERLAKU UNTUK PEMBUKUAN AKTIF
            </div>
        @endif

        <header class="bkk-kop-box">
            <div class="bkk-kop-brand">
                <div class="bkk-kop-logo-wrap">
                    <img src="{{ asset('images/logo-cap-payung.jpg') }}"
                         alt="Logo PT Mirasa Food Industry Cap Payung"
                         width="72"
                         height="72"
                         fetchpriority="high"
                         class="bkk-kop-logo">
                </div>
                <div class="bkk-kop-identity">
                    <h2 class="bkk-kop-company">PT MIRASA FOOD INDUSTRY</h2>
                    <div class="bkk-kop-line">Jl. Munggur No.2 Kalangan Wetan, Ambartawang Mungkid</div>
                    <div class="bkk-kop-line">Magelang, Jawa Tengah 56551</div>
                    <div class="bkk-kop-line">Telp. 0293.3280554.3280556</div>
                    <div class="bkk-kop-line">mirasafood@yahoo.co.id</div>
                </div>
            </div>

            <div class="bkk-kop-meta">
                <table class="bkk-kop-meta-table">
                    <tbody>
                        <tr>
                            <td class="bkk-kop-meta-label">No. Dokumen</td>
                            <td class="bkk-kop-meta-colon">:</td>
                            <td class="bkk-kop-meta-val is-mono">{{ $bkk->bkk_no }}</td>
                        </tr>
                        <tr>
                            <td class="bkk-kop-meta-label">Tanggal</td>
                            <td class="bkk-kop-meta-colon">:</td>
                            <td class="bkk-kop-meta-val tabular-nums">{{ $tglKeluarShort }}</td>
                        </tr>
                        <tr>
                            <td class="bkk-kop-meta-label">Revisi</td>
                            <td class="bkk-kop-meta-colon">:</td>
                            <td class="bkk-kop-meta-val tabular-nums">{{ $revisiNo }}</td>
                        </tr>
                        <tr>
                            <td class="bkk-kop-meta-label">Status</td>
                            <td class="bkk-kop-meta-colon">:</td>
                            <td class="bkk-kop-meta-val">
                                <span class="bkk-doc-status-chip {{ $statusChipClass }}">{{ $bkk->status_cd }}</span>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </header>

        <div class="bkk-doc-title-wrap">
            <h2 class="bkk-doc-title">BUKTI KAS KELUAR (VOUCHER)</h2>
        </div>

        <section class="bkk-info-grid" aria-label="Informasi Pengeluaran Kas">
            <div class="bkk-info-col">
                <table class="bkk-info-table">
                    <tbody>
                        <tr>
                            <td class="bkk-info-key">Tanggal Keluar</td>
                            <td class="bkk-info-sep">:</td>
                            <td class="bkk-info-val">{{ $tglKeluarLong }}</td>
                        </tr>
                        <tr>
                            <td class="bkk-info-key">Dibayarkan Kepada</td>
                            <td class="bkk-info-sep">:</td>
                            <td class="bkk-info-val bkk-info-val-strong">{{ $penerimaTxt }}</td>
                        </tr>
                        @if ($bkk->pemohon)
                            <tr>
                                <td class="bkk-info-key">Relasi Karyawan</td>
                                <td class="bkk-info-sep">:</td>
                                <td class="bkk-info-val">
                                    <span class="bkk-relasi-tag">Karyawan</span>{{ $bkk->pemohon->karyawan_nm }}
                                    @php
                                        $karyawanMeta = array_filter([
                                            $bkk->pemohon->jabatan_nm,
                                            $bkk->departemen_pemohon ?: $bkk->pemohon->departemen_cd,
                                        ]);
                                    @endphp
                                    @if (!empty($karyawanMeta))
                                        <span class="bkk-info-sub">{{ implode(' / ', $karyawanMeta) }}</span>
                                    @endif
                                </td>
                            </tr>
                        @elseif ($bkk->tipe_penerima === 'KARYAWAN')
                            <tr>
                                <td class="bkk-info-key">Relasi Karyawan</td>
                                <td class="bkk-info-sep">:</td>
                                <td class="bkk-info-val">
                                    <span class="bkk-relasi-tag">Karyawan</span>{{ $bkk->departemen_pemohon ?: 'Karyawan Internal' }}
                                </td>
                            </tr>
                        @elseif ($bkk->departemen_pemohon)
                            <tr>
                                <td class="bkk-info-key">Departemen / PIC</td>
                                <td class="bkk-info-sep">:</td>
                                <td class="bkk-info-val">{{ $bkk->departemen_pemohon }}</td>
                            </tr>
                        @endif
                        <tr>
                            <td class="bkk-info-key">Kategori Pengeluaran</td>
                            <td class="bkk-info-sep">:</td>
                            <td class="bkk-info-val">{{ $kategoriLabel }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="bkk-info-col">
                <table class="bkk-info-table">
                    <tbody>
                        <tr>
                            <td class="bkk-info-key">Sumber Kas / Bank</td>
                            <td class="bkk-info-sep">:</td>
                            <td class="bkk-info-val bkk-info-val-strong">
                                {{ $kasBankNm }}
                                <span class="bkk-info-sub bkk-info-mono">{{ $noRekeningTxt }}</span>
                            </td>
                        </tr>
                        <tr>
                            <td class="bkk-info-key">Akun COA Beban</td>
                            <td class="bkk-info-sep">:</td>
                            <td class="bkk-info-val">
                                @if ($bkk->coa)
                                    <span class="bkk-info-mono">{{ $bkk->coa->kode_akun }}</span> - {{ $bkk->coa->nama_akun }}
                                @elseif ($bkk->status_cd === 'DRAFT')
                                    <span class="bkk-info-val-pending">Menunggu verifikasi akuntansi</span>
                                @else
                                    Belum ditentukan
                                @endif
                            </td>
                        </tr>
                        <tr>
                            <td class="bkk-info-key">Metode &amp; No. Ref.</td>
                            <td class="bkk-info-sep">:</td>
                            <td class="bkk-info-val">
                                {{ $metodeLabel }}
                                @if ($bkk->no_referensi_bank)
                                    <span class="bkk-info-sub bkk-info-mono">Ref: {{ $bkk->no_referensi_bank }}</span>
                                @endif
                            </td>
                        </tr>
                        @if ($bkk->jurnal)
                            <tr>
                                <td class="bkk-info-key">Jurnal Umum</td>
                                <td class="bkk-info-sep">:</td>
                                <td class="bkk-info-val">
                                    <a href="{{ route('keuangan.jurnal.index', ['search' => $bkk->jurnal->jurnal_no]) }}" class="bkk-doc-jurnal-link">
                                        {{ $bkk->jurnal->jurnal_no }}
                                    </a>
                                </td>
                            </tr>
                        @endif
                    </tbody>
                </table>
            </div>
        </section>

        <div class="bkk-voucher-table-wrap">
            <table class="bkk-voucher-table">
                <thead>
                    <tr>
                        <th class="bkk-col-no">No</th>
                        <th class="bkk-col-desc">Rincian Pengeluaran</th>
                        <th class="bkk-col-qty">Qty</th>
                        <th class="bkk-col-unit">Satuan</th>
                        <th class="bkk-col-price">Harga (Rp)</th>
                        <th class="bkk-col-amount">Jumlah (Rp)</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($bkk->details as $idx => $dtl)
                        <tr>
                            <td class="bkk-col-no tabular-nums">{{ $idx + 1 }}</td>
                            <td class="bkk-col-desc">
                                <div class="bkk-item-title">{{ $dtl->uraian }}</div>
                                @if (!empty($dtl->catatan))
                                    <div class="bkk-item-note">{{ $dtl->catatan }}</div>
                                @endif
                                @if ($dtl->coa && (int) $dtl->coa_id !== (int) $bkk->coa_id)
                                    <div class="bkk-item-coa">COA: {{ $dtl->coa->kode_akun }} - {{ $dtl->coa->nama_akun }}</div>
                                @endif
                            </td>
                            <td class="bkk-col-qty bkk-num-cell">{{ $formatQty($dtl->qty) }}</td>
                            <td class="bkk-col-unit">{{ $dtl->satuan ?: '-' }}</td>
                            <td class="bkk-col-price bkk-num-cell">
                                {{ (float) $dtl->harga_satuan > 0 ? number_format((float) $dtl->harga_satuan, 0, ',', '.') : '-' }}
                            </td>
                            <td class="bkk-col-amount bkk-num-cell bkk-amount-cell">{{ number_format((float) $dtl->nominal, 0, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="bkk-voucher-empty-cell">
                                Belum ada baris rincian pengeluaran pada dokumen ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="5" class="bkk-total-label">Total Dibayarkan</td>
                        <td class="bkk-total-amount">{{ $formattedTotal }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>

        <section class="bkk-summary-notes" aria-label="Terbilang dan Catatan">
            <div class="bkk-terbilang-row">
                <span class="bkk-notes-label">Terbilang:</span>
                <span class="bkk-terbilang-text"># {{ $terbilangText }} Rupiah #</span>
            </div>
            @if ($bkk->catatan)
                <div class="bkk-catatan-row">
                    <span class="bkk-notes-label">Catatan:</span>
                    <span class="bkk-catatan-text">{!! nl2br(e($bkk->catatan)) !!}</span>
                </div>
            @endif
        </section>

        <section class="bkk-signature-section" aria-label="Blok Tanda Tangan">
            <div class="bkk-signature-place-date">Magelang, {{ $tglKeluarLong }}</div>

            <div class="bkk-signature-grid">
                <div class="bkk-signature-col">
                    <div class="bkk-signature-role">Penerima Dana</div>
                    <div class="bkk-signature-space" aria-hidden="true"></div>
                    <div class="bkk-signature-name">( {{ $bkk->penerima_nama ?: '................................' }} )</div>
                    <div class="bkk-signature-caption">{{ $penerimaCaption }}</div>
                </div>

                <div class="bkk-signature-col">
                    <div class="bkk-signature-role">Kasir / Pembayar</div>
                    <div class="bkk-signature-space" aria-hidden="true"></div>
                    <div class="bkk-signature-name">( {{ $bkk->created_by ?: 'Kasir Keuangan' }} )</div>
                    <div class="bkk-signature-caption">Bagian Kasir &amp; Keuangan</div>
                </div>

                <div class="bkk-signature-col">
                    <div class="bkk-signature-role">Mengetahui (Keuangan / Akuntansi)</div>
                    <div class="bkk-signature-space" aria-hidden="true"></div>
                    <div class="bkk-signature-name">( ................................ )</div>
                    <div class="bkk-signature-caption">Bagian Keuangan / Akuntansi</div>
                </div>
            </div>
        </section>

        <div class="bkk-voucher-footer">
            <span>PT Mirasa Food Industry &middot; Dokumen Bukti Kas Keluar ({{ $bkk->bkk_no }})</span>
            <span class="tabular-nums">Dicetak: {{ now()->format('d/m/Y H:i') }} WIB</span>
        </div>
    </article>

</div>

@include('keuangan.kas_keluar.partials.modal-void-kas-keluar', ['redirectTo' => 'show'])

@endsection

@push('scripts')
    <script>
        window.appConfig = {
            baseUrl: @json(url(''))
        };
        window.bkkShowConfig = {
            autoPrint: @json(request()->has('print'))
        };
    </script>
    <script src="{{ asset('js/keuangan/kas_keluar/kas-keluar-index.js') }}?v={{ file_exists(public_path('js/keuangan/kas_keluar/kas-keluar-index.js')) ? filemtime(public_path('js/keuangan/kas_keluar/kas-keluar-index.js')) : time() }}"></script>
    <script src="{{ asset('js/keuangan/kas_keluar/kas-keluar-show.js') }}?v={{ file_exists(public_path('js/keuangan/kas_keluar/kas-keluar-show.js')) ? filemtime(public_path('js/keuangan/kas_keluar/kas-keluar-show.js')) : time() }}"></script>
@endpush
