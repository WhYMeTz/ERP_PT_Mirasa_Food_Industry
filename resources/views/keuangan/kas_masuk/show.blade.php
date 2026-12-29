@extends('layouts.app')

@section('title', 'Bukti Kas Masuk - ' . $bkm->bkm_no)

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/keuangan/kas_masuk/kas-masuk-index.css') }}?v={{ file_exists(public_path('css/keuangan/kas_masuk/kas-masuk-index.css')) ? filemtime(public_path('css/keuangan/kas_masuk/kas-masuk-index.css')) : time() }}">
    <link rel="stylesheet" href="{{ asset('css/keuangan/kas_masuk/kas-masuk-show.css') }}?v={{ file_exists(public_path('css/keuangan/kas_masuk/kas-masuk-show.css')) ? filemtime(public_path('css/keuangan/kas_masuk/kas-masuk-show.css')) : time() }}">
@endpush

@section('content')
@php
    $tglTerimaCarbon = $bkm->tgl_terima ? \Carbon\Carbon::parse($bkm->tgl_terima)->locale('id') : null;
    $tglTerimaLong = $tglTerimaCarbon ? $tglTerimaCarbon->translatedFormat('d F Y') : '-';
    $tglTerimaShort = $tglTerimaCarbon ? $tglTerimaCarbon->format('d/m/Y') : '-';
    $revisiNo = max(0, (int) ($bkm->version_no ?? 1) - 1);

    $formattedTotal = 'Rp ' . number_format((float) $bkm->total_terima, 0, ',', '.');
    $penyetorTxt = $bkm->penyetor_nama ?: '-';
    $kasBankNm = $bkm->kasBank->nama_akun ?? '-';
    $noRekeningTxt = ($bkm->kasBank && $bkm->kasBank->nomor_rekening)
        ? $bkm->kasBank->nomor_rekening
        : 'Kas Fisik';

    $metodeLabel = match ($bkm->metode_terima) {
        'CASH'     => 'Tunai / Cash',
        'TRANSFER' => 'Transfer Bank',
        'GIRO_CEK' => 'Cek / Giro',
        'EDC_QRIS' => 'QRIS / EDC',
        default    => $bkm->metode_terima ?: '-',
    };

    $statusChipClass = match ($bkm->status_cd) {
        'POSTED' => 'is-posted',
        'DRAFT'  => 'is-draft',
        'VOID'   => 'is-void',
        default  => '',
    };

    $statusIndicatorClass = match ($bkm->status_cd) {
        'POSTED' => 'bkm-status-posted',
        'DRAFT'  => 'bkm-status-draft',
        'VOID'   => 'bkm-status-void',
        default  => '',
    };

    $statusIndicatorLabel = match ($bkm->status_cd) {
        'POSTED' => 'POSTED (Terbit)',
        'DRAFT'  => 'DRAFT (Menunggu Verifikasi)',
        'VOID'   => 'VOID (Dibatalkan)',
        default  => $bkm->status_cd ?: '-',
    };

    $kategoriLabel = $bkm->kategori_badge['label'] ?? ($bkm->kategori_penerimaan ?: '-');
    $coaText = $bkm->coa
        ? ($bkm->coa->kode_akun . ' - ' . $bkm->coa->nama_akun)
        : 'Belum ditentukan';

    $terbilangText = ucwords(trim((string) $bkm->terbilang));

    $penyetorCaption = 'Pihak Penyetor';
    if ($bkm->karyawan) {
        $penyetorCaption = $bkm->karyawan->jabatan_nm
            ?: ($bkm->karyawan->departemen_cd ? 'Karyawan (' . $bkm->karyawan->departemen_cd . ')' : 'Karyawan');
    } elseif ($bkm->customer) {
        $penyetorCaption = 'Customer / Mitra';
    }

    $formatQty = static function ($qty): string {
        $val = (float) $qty;
        return fmod($val, 1.0) === 0.0
            ? number_format($val, 0, ',', '.')
            : number_format($val, 2, ',', '.');
    };
@endphp

<div class="bkm-show-container">

    <div class="bkm-show-toolbar no-print">
        <div class="bkm-show-toolbar-left">
            <a href="{{ route('keuangan.kas_masuk.index') }}" class="btn-pill-outline">
                <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                </svg>
                <span>Daftar BKM</span>
            </a>

            <div class="bkm-show-doc-heading">
                <h1 class="bkm-show-page-title">{{ $bkm->bkm_no }}</h1>
                <span class="bkm-status-indicator {{ $statusIndicatorClass }}">
                    <span class="bkm-status-dot" aria-hidden="true"></span>
                    <span>{{ $statusIndicatorLabel }}</span>
                </span>
            </div>
        </div>

        <div class="bkm-show-toolbar-actions">
            <button type="button" onclick="window.print()" class="btn-pill-dark">
                <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/>
                </svg>
                <span>Cetak Kuitansi</span>
            </button>

            @if ($bkm->status_cd === 'DRAFT')
                <button type="button"
                        class="btn-pill-emerald"
                        onclick="openModalVerifikasiBkm({{ $bkm->bkm_id }}, @js($bkm->bkm_no), @js($penyetorTxt), @js($kasBankNm), @js($formattedTotal), @js($tglTerimaShort), this)">
                    <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    <span>Verifikasi &amp; Terbitkan Jurnal</span>
                </button>
            @endif

            @if ($bkm->status_cd !== 'VOID' && (Auth::user()?->canVoidKasMasuk() ?? true))
                <button type="button"
                        class="btn-pill-rose"
                        onclick="openModalVoidBkm({{ $bkm->bkm_id }}, @js($bkm->bkm_no), @js($formattedTotal), @js($kasBankNm), this)">
                    <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                    </svg>
                    <span>Batalkan BKM (Void)</span>
                </button>
            @endif
        </div>
    </div>

    @if (session('success'))
        <div class="bkm-alert-banner is-success no-print" role="status">
            <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
            </svg>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    @if (session('error'))
        <div class="bkm-alert-banner is-danger no-print" role="alert">
            <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
            </svg>
            <span>{{ session('error') }}</span>
        </div>
    @endif

    @if (isset($errors) && $errors->any())
        <div class="bkm-alert-banner is-danger no-print" role="alert">
            <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
            </svg>
            <span>{{ $errors->first() }}</span>
        </div>
    @endif

    @if ($bkm->status_cd === 'DRAFT')
        <div class="bkm-status-banner is-draft no-print" role="status">
            <div class="bkm-status-banner-row">
                <div class="bkm-status-banner-main">
                    <svg class="bkm-status-banner-icon" width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                    </svg>
                    <div>
                        <h2 class="bkm-status-banner-title">Menunggu Verifikasi Akuntansi (Draft)</h2>
                        <p class="bkm-status-banner-desc">
                            Saldo kas/bank sudah bertambah dan mutasi kasir tercatat. Bagian Akuntansi perlu memverifikasi akun kredit lawan untuk menerbitkan Jurnal Umum GL.
                        </p>
                    </div>
                </div>
                <button type="button"
                        class="btn-pill-emerald"
                        onclick="openModalVerifikasiBkm({{ $bkm->bkm_id }}, @js($bkm->bkm_no), @js($penyetorTxt), @js($kasBankNm), @js($formattedTotal), @js($tglTerimaShort), this)">
                    <span>Verifikasi Sekarang</span>
                </button>
            </div>
        </div>
    @elseif ($bkm->status_cd === 'POSTED')
        <div class="bkm-status-banner is-posted no-print">
            <div class="bkm-status-banner-head">
                <div class="bkm-status-banner-head-left">
                    <span class="bkm-status-indicator bkm-status-posted">
                        <span class="bkm-status-dot" aria-hidden="true"></span>
                        <span>POSTED</span>
                    </span>
                    <h2 class="bkm-status-banner-title">Jurnal Umum GL Telah Diterbitkan</h2>
                </div>
                @if ($bkm->jurnal)
                    <a href="{{ route('keuangan.jurnal.index', ['search' => $bkm->jurnal->jurnal_no]) }}" class="bkm-status-banner-link">
                        <span>Lihat di Buku Jurnal Umum</span>
                    </a>
                @endif
            </div>

            <div class="bkm-gl-summary-grid">
                <div class="bkm-gl-summary-item">
                    <span class="bkm-gl-summary-label">No. Jurnal Umum</span>
                    <span class="bkm-gl-summary-value is-mono">{{ $bkm->jurnal->jurnal_no ?? '-' }}</span>
                </div>
                <div class="bkm-gl-summary-item">
                    <span class="bkm-gl-summary-label">Rekening Tujuan (Debet)</span>
                    <span class="bkm-gl-summary-value">{{ $kasBankNm }}</span>
                </div>
                <div class="bkm-gl-summary-item">
                    <span class="bkm-gl-summary-label">Akun COA Lawan (Kredit)</span>
                    <span class="bkm-gl-summary-value is-emerald">{{ $coaText }}</span>
                </div>
                <div class="bkm-gl-summary-item">
                    <span class="bkm-gl-summary-label">Nominal Double-Entry</span>
                    <span class="bkm-gl-summary-value is-mono tabular-nums">{{ $formattedTotal }}</span>
                </div>
            </div>
        </div>
    @elseif ($bkm->status_cd === 'VOID')
        <div class="bkm-status-banner is-void no-print" role="alert">
            <div class="bkm-status-banner-main">
                <svg class="bkm-status-banner-icon" width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/>
                </svg>
                <div>
                    <h2 class="bkm-status-banner-title">Dokumen Bukti Kas Masuk Dibatalkan (VOID)</h2>
                    <p class="bkm-status-banner-desc">
                        Alasan: {{ $bkm->alasan_void ?: '-' }}. Dibatalkan oleh {{ $bkm->void_by ?? 'Sistem' }} pada {{ $bkm->void_dt ? \Carbon\Carbon::parse($bkm->void_dt)->format('d/m/Y H:i') : '-' }}. Saldo kas/bank dan Jurnal Umum terkait telah dibatalkan otomatis.
                    </p>
                </div>
            </div>
        </div>
    @endif

    <article id="printableVoucher" class="bkm-voucher-sheet" aria-label="Lembar Bukti Kas Masuk {{ $bkm->bkm_no }}">

        @if ($bkm->status_cd === 'VOID')
            <div class="bkm-voucher-void-bar">
                DOKUMEN DIBATALKAN (VOID) &middot; TIDAK BERLAKU UNTUK PEMBUKUAN AKTIF
            </div>
        @endif

        <header class="bkm-kop-box">
            <div class="bkm-kop-brand">
                <div class="bkm-kop-logo-wrap">
                    <img src="{{ asset('images/logo-cap-payung.jpg') }}"
                         alt="Logo PT Mirasa Food Industry Cap Payung"
                         width="72"
                         height="72"
                         fetchpriority="high"
                         class="bkm-kop-logo">
                </div>
                <div class="bkm-kop-identity">
                    <h2 class="bkm-kop-company">PT MIRASA FOOD INDUSTRY</h2>
                    <div class="bkm-kop-line">Jl. Munggur No.2 Kalangan Wetan, Ambartawang Mungkid</div>
                    <div class="bkm-kop-line">Magelang, Jawa Tengah 56551</div>
                    <div class="bkm-kop-line">Telp. 0293.3280554.3280556</div>
                    <div class="bkm-kop-line">mirasafood@yahoo.co.id</div>
                </div>
            </div>

            <div class="bkm-kop-meta">
                <table class="bkm-kop-meta-table">
                    <tbody>
                        <tr>
                            <td class="bkm-kop-meta-label">No. Dokumen</td>
                            <td class="bkm-kop-meta-colon">:</td>
                            <td class="bkm-kop-meta-val is-mono">{{ $bkm->bkm_no }}</td>
                        </tr>
                        <tr>
                            <td class="bkm-kop-meta-label">Tanggal</td>
                            <td class="bkm-kop-meta-colon">:</td>
                            <td class="bkm-kop-meta-val tabular-nums">{{ $tglTerimaShort }}</td>
                        </tr>
                        <tr>
                            <td class="bkm-kop-meta-label">Revisi</td>
                            <td class="bkm-kop-meta-colon">:</td>
                            <td class="bkm-kop-meta-val tabular-nums">{{ $revisiNo }}</td>
                        </tr>
                        <tr>
                            <td class="bkm-kop-meta-label">Status</td>
                            <td class="bkm-kop-meta-colon">:</td>
                            <td class="bkm-kop-meta-val">
                                <span class="bkm-doc-status-chip {{ $statusChipClass }}">{{ $bkm->status_cd }}</span>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </header>

        <div class="bkm-doc-title-wrap">
            <h2 class="bkm-doc-title">BUKTI KAS MASUK (KUITANSI)</h2>
        </div>

        <section class="bkm-info-grid" aria-label="Informasi Penerimaan Kas">
            <div class="bkm-info-col">
                <table class="bkm-info-table">
                    <tbody>
                        <tr>
                            <td class="bkm-info-key">Tanggal Terima</td>
                            <td class="bkm-info-sep">:</td>
                            <td class="bkm-info-val">{{ $tglTerimaLong }}</td>
                        </tr>
                        <tr>
                            <td class="bkm-info-key">Diterima Dari</td>
                            <td class="bkm-info-sep">:</td>
                            <td class="bkm-info-val bkm-info-val-strong">{{ $penyetorTxt }}</td>
                        </tr>
                        @if ($bkm->karyawan)
                            <tr>
                                <td class="bkm-info-key">Relasi Penyetor</td>
                                <td class="bkm-info-sep">:</td>
                                <td class="bkm-info-val">
                                    <span class="bkm-relasi-tag">Karyawan</span>{{ $bkm->karyawan->karyawan_nm }}
                                    @if ($bkm->karyawan->departemen_cd || $bkm->karyawan->jabatan_nm)
                                        <span class="bkm-info-sub">
                                            {{ implode(' / ', array_filter([$bkm->karyawan->jabatan_nm, $bkm->karyawan->departemen_cd])) }}
                                        </span>
                                    @endif
                                </td>
                            </tr>
                        @elseif ($bkm->customer)
                            <tr>
                                <td class="bkm-info-key">Relasi Penyetor</td>
                                <td class="bkm-info-sep">:</td>
                                <td class="bkm-info-val">
                                    <span class="bkm-relasi-tag">Customer</span>{{ $bkm->customer->customer_nm }}
                                    @if ($bkm->customer->customer_cd)
                                        <span class="bkm-info-sub bkm-info-mono">{{ $bkm->customer->customer_cd }}</span>
                                    @endif
                                </td>
                            </tr>
                        @endif
                        <tr>
                            <td class="bkm-info-key">Kategori Penerimaan</td>
                            <td class="bkm-info-sep">:</td>
                            <td class="bkm-info-val">{{ $kategoriLabel }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="bkm-info-col">
                <table class="bkm-info-table">
                    <tbody>
                        <tr>
                            <td class="bkm-info-key">Rekening Tujuan</td>
                            <td class="bkm-info-sep">:</td>
                            <td class="bkm-info-val bkm-info-val-emerald">
                                {{ $kasBankNm }}
                                <span class="bkm-info-sub bkm-info-mono">{{ $noRekeningTxt }}</span>
                            </td>
                        </tr>
                        <tr>
                            <td class="bkm-info-key">Akun COA Lawan</td>
                            <td class="bkm-info-sep">:</td>
                            <td class="bkm-info-val">
                                @if ($bkm->coa)
                                    <span class="bkm-info-mono">{{ $bkm->coa->kode_akun }}</span> - {{ $bkm->coa->nama_akun }}
                                @else
                                    Belum ditentukan
                                @endif
                            </td>
                        </tr>
                        <tr>
                            <td class="bkm-info-key">Metode &amp; No. Ref.</td>
                            <td class="bkm-info-sep">:</td>
                            <td class="bkm-info-val">
                                {{ $metodeLabel }}
                                @if ($bkm->no_referensi_bank)
                                    <span class="bkm-info-sub bkm-info-mono">Ref: {{ $bkm->no_referensi_bank }}</span>
                                @endif
                            </td>
                        </tr>
                        @if ($bkm->jurnal)
                            <tr>
                                <td class="bkm-info-key">Jurnal Umum</td>
                                <td class="bkm-info-sep">:</td>
                                <td class="bkm-info-val">
                                    <a href="{{ route('keuangan.jurnal.index', ['search' => $bkm->jurnal->jurnal_no]) }}" class="bkm-doc-jurnal-link">
                                        {{ $bkm->jurnal->jurnal_no }}
                                    </a>
                                </td>
                            </tr>
                        @endif
                    </tbody>
                </table>
            </div>
        </section>

        <div class="bkm-voucher-table-wrap">
            <table class="bkm-voucher-table">
                <thead>
                    <tr>
                        <th class="bkm-col-no">No</th>
                        <th class="bkm-col-desc">Rincian Penerimaan</th>
                        <th class="bkm-col-qty">Qty</th>
                        <th class="bkm-col-unit">Satuan</th>
                        <th class="bkm-col-price">Harga (Rp)</th>
                        <th class="bkm-col-amount">Jumlah (Rp)</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($bkm->details as $idx => $dtl)
                        <tr>
                            <td class="bkm-col-no tabular-nums">{{ $idx + 1 }}</td>
                            <td class="bkm-col-desc">
                                <div class="bkm-item-title">{{ $dtl->uraian }}</div>
                                @if (!empty($dtl->catatan))
                                    <div class="bkm-item-note">{{ $dtl->catatan }}</div>
                                @endif
                            </td>
                            <td class="bkm-col-qty bkm-num-cell">{{ $formatQty($dtl->qty) }}</td>
                            <td class="bkm-col-unit">{{ $dtl->satuan ?: '-' }}</td>
                            <td class="bkm-col-price bkm-num-cell">{{ number_format((float) $dtl->harga_satuan, 0, ',', '.') }}</td>
                            <td class="bkm-col-amount bkm-num-cell bkm-amount-cell">{{ number_format((float) $dtl->nominal, 0, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="bkm-voucher-empty-cell">
                                Belum ada baris rincian penerimaan pada dokumen ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="5" class="bkm-total-label">Total Diterima</td>
                        <td class="bkm-total-amount">{{ $formattedTotal }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>

        <section class="bkm-summary-notes" aria-label="Terbilang dan Catatan">
            <div class="bkm-terbilang-row">
                <span class="bkm-notes-label">Terbilang:</span>
                <span class="bkm-terbilang-text"># {{ $terbilangText }} Rupiah #</span>
            </div>
            @if ($bkm->catatan)
                <div class="bkm-catatan-row">
                    <span class="bkm-notes-label">Catatan:</span>
                    <span class="bkm-catatan-text">{!! nl2br(e($bkm->catatan)) !!}</span>
                </div>
            @endif
        </section>

        <section class="bkm-signature-section" aria-label="Blok Tanda Tangan">
            <div class="bkm-signature-place-date">Magelang, {{ $tglTerimaLong }}</div>

            <div class="bkm-signature-grid">
                <div class="bkm-signature-col">
                    <div class="bkm-signature-role">Penyetor / Pembayar</div>
                    <div class="bkm-signature-space" aria-hidden="true"></div>
                    <div class="bkm-signature-name">( {{ $bkm->penyetor_nama ?: '................................' }} )</div>
                    <div class="bkm-signature-caption">{{ $penyetorCaption }}</div>
                </div>

                <div class="bkm-signature-col">
                    <div class="bkm-signature-role">Kasir / Penerima</div>
                    <div class="bkm-signature-space" aria-hidden="true"></div>
                    <div class="bkm-signature-name">( {{ $bkm->created_by ?: 'Kasir Keuangan' }} )</div>
                    <div class="bkm-signature-caption">Bagian Kasir &amp; Keuangan</div>
                </div>

                <div class="bkm-signature-col">
                    <div class="bkm-signature-role">Mengetahui (Keuangan / Akuntansi)</div>
                    <div class="bkm-signature-space" aria-hidden="true"></div>
                    <div class="bkm-signature-name">( ................................ )</div>
                    <div class="bkm-signature-caption">Bagian Keuangan / Akuntansi</div>
                </div>
            </div>
        </section>

        <div class="bkm-voucher-footer">
            <span>PT Mirasa Food Industry &middot; Dokumen Bukti Kas Masuk ({{ $bkm->bkm_no }})</span>
            <span class="tabular-nums">Dicetak: {{ now()->format('d/m/Y H:i') }} WIB</span>
        </div>
    </article>

</div>

@include('keuangan.kas_masuk.partials.modal-verifikasi-bkm')
@include('keuangan.kas_masuk.partials.modal-void-bkm')

@endsection

@push('scripts')
    <script>
        window.bkmConfig = {
            baseUrl: @json(url('keuangan/kas-masuk'))
        };
        window.bkmShowConfig = {
            autoPrint: @json(request()->has('print'))
        };
    </script>
    <script src="{{ asset('js/keuangan/kas_masuk/kas-masuk-index.js') }}?v={{ file_exists(public_path('js/keuangan/kas_masuk/kas-masuk-index.js')) ? filemtime(public_path('js/keuangan/kas_masuk/kas-masuk-index.js')) : time() }}"></script>
    <script src="{{ asset('js/keuangan/kas_masuk/kas-masuk-show.js') }}?v={{ file_exists(public_path('js/keuangan/kas_masuk/kas-masuk-show.js')) ? filemtime(public_path('js/keuangan/kas_masuk/kas-masuk-show.js')) : time() }}"></script>
@endpush
