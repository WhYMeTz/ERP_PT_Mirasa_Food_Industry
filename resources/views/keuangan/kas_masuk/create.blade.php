@extends('layouts.app')

@section('title', 'Input Kas Masuk - ERP PT Mirasa')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/keuangan/kas_masuk/kas-masuk-form.css') }}?v={{ file_exists(public_path('css/keuangan/kas_masuk/kas-masuk-form.css')) ? filemtime(public_path('css/keuangan/kas_masuk/kas-masuk-form.css')) : time() }}">
@endpush

@section('content')
@php
    $selectedKat = null;
    if (old('kategori_penerimaan_id')) {
        $selectedKat = $kategoriPenerimaanList->firstWhere('kategori_id', (int) old('kategori_penerimaan_id'));
    } elseif (old('kategori_penerimaan')) {
        $selectedKat = $kategoriPenerimaanList->firstWhere('kode_kategori', old('kategori_penerimaan'));
    } elseif (!empty($defaultKategori)) {
        $selectedKat = $kategoriPenerimaanList->firstWhere('kode_kategori', $defaultKategori);
    }
    if (!$selectedKat) {
        $selectedKat = $kategoriPenerimaanList->first();
    }

    $initialKatId = $selectedKat?->kategori_id ?? '';
    $initialKatKode = $selectedKat?->kode_kategori ?? ($defaultKategori ?? '');
    $initialKatNama = $selectedKat?->nama_kategori ?? '';
    $hasInitialCoa = (bool) ($selectedKat && $selectedKat->coa_id_default && $selectedKat->coaDefault && !$selectedKat->coaDefault->deleted_st);
    $defaultKatCoaId = $hasInitialCoa ? (string) $selectedKat->coa_id_default : '';
    $initialCoaId = old('coa_id', $defaultKatCoaId);
    $initialCoaId = $initialCoaId !== null ? (string) $initialCoaId : '';
    $isInitialCoaOverride = ($initialCoaId !== '' && $initialCoaId !== $defaultKatCoaId);

    $selectedCoaObj = null;
    if ($initialCoaId !== '') {
        $selectedCoaObj = $coaList->firstWhere('coa_id', (int) $initialCoaId);
        if (!$selectedCoaObj && $hasInitialCoa && (string) $selectedKat->coa_id_default === $initialCoaId) {
            $selectedCoaObj = $selectedKat->coaDefault;
        }
    }
    $initialCoaLabel = $selectedCoaObj
        ? trim($selectedCoaObj->kode_akun . ' - ' . $selectedCoaObj->nama_akun)
        : '';

    $coaListPayload = $coaList->map(static function ($coa): array {
        return [
            'coa_id'        => $coa->coa_id,
            'kode_akun'     => $coa->kode_akun,
            'nama_akun'     => $coa->nama_akun,
            'kategori_akun' => $coa->kategori_akun,
        ];
    })->values();

    $karyawanCollection = $karyawanList ?? collect();
    $customerCollection = $customerList ?? collect();

    $karyawanListPayload = $karyawanCollection->map(static function ($k): array {
        return [
            'karyawan_id'   => $k->karyawan_id,
            'karyawan_nm'   => $k->karyawan_nm,
            'departemen_cd' => $k->departemen_cd,
            'jabatan_nm'    => $k->jabatan_nm,
        ];
    })->values();

    $customerListPayload = $customerCollection->map(static function ($c): array {
        return [
            'customer_id' => $c->customer_id,
            'customer_cd' => $c->customer_cd,
            'customer_nm' => $c->customer_nm,
            'klasifikasi' => $c->klasifikasi,
        ];
    })->values();

    $initialPenyetorNama = (string) old('penyetor_nama', '');
    $initialKaryawanId = old('karyawan_id');
    $initialKaryawanId = ($initialKaryawanId !== null && $initialKaryawanId !== '') ? (string) $initialKaryawanId : '';
    $initialCustomerId = old('customer_id');
    $initialCustomerId = ($initialCustomerId !== null && $initialCustomerId !== '') ? (string) $initialCustomerId : '';

    if ($initialKaryawanId !== '') {
        $initialCustomerId = '';
    }

    $initialPenyetorBadgeClass = 'badge-neutral';
    $initialPenyetorBadgeLabel = 'Karyawan / Customer / Umum';
    if ($initialKaryawanId !== '') {
        $initialPenyetorBadgeClass = 'badge-selected';
        $initialPenyetorBadgeLabel = 'Karyawan';
    } elseif ($initialCustomerId !== '') {
        $initialPenyetorBadgeClass = 'badge-selected';
        $initialPenyetorBadgeLabel = 'Customer';
    } elseif (trim($initialPenyetorNama) !== '') {
        $initialPenyetorBadgeClass = 'badge-manual';
        $initialPenyetorBadgeLabel = 'Pihak Luar / Manual';
    }

    $isSingleMode = !in_array($initialKatKode, ['PENJUALAN_LIMBAH'], true);
    $canAccessMasterKategori = Auth::user()?->canAccessKategoriPenerimaan() ?? false;
    $masterKategoriUrl = $canAccessMasterKategori ? route('master.kategori_penerimaan.index') : '';

    $formatOldNominal = static function ($val): string {
        if ($val === null || $val === '') {
            return '';
        }
        $num = is_numeric($val)
            ? (float) $val
            : (float) preg_replace('/\D+/', '', (string) $val);

        return $num > 0 ? number_format(round($num), 0, ',', '.') : '';
    };

    $defaultSingleDesc = ($initialKatKode === 'SETORAN_MODAL')
        ? 'Injeksi modal kerja operasional pemilik'
        : (($initialKatKode === 'PENDAPATAN_LAIN')
            ? 'Penerimaan bunga bank / pendapatan lain'
            : ($selectedKat?->nama_kategori ? ('Penerimaan ' . $selectedKat->nama_kategori) : 'Penerimaan dana kas masuk'));

    $singleDescVal = old('items.0.deskripsi', old('items.0.uraian', $defaultSingleDesc));
    $singleNominalRaw = old('items.0.nominal', old('items.0.subtotal', ''));
    $singleNominalFormatted = $formatOldNominal($singleNominalRaw);

    $oldItems = old('items', [
        ['deskripsi' => 'Penjualan Minyak Jelantah', 'qty' => 1, 'satuan' => 'kg', 'harga_satuan' => '', 'nominal' => ''],
    ]);
    if (
        empty($oldItems)
        || (count($oldItems) === 1 && empty($oldItems[0]['deskripsi']) && empty($oldItems[0]['uraian']))
    ) {
        $oldItems = [
            ['deskripsi' => 'Penjualan Minyak Jelantah', 'qty' => 1, 'satuan' => 'kg', 'harga_satuan' => '', 'nominal' => ''],
        ];
    }
@endphp

<div class="bkm-full-container">
    <nav class="bkm-breadcrumb" aria-label="Breadcrumb">
        <a href="{{ route('keuangan.kas_masuk.index') }}">Keuangan</a>
        <span class="breadcrumb-separator" aria-hidden="true">/</span>
        <a href="{{ route('keuangan.kas_masuk.index') }}">Kas Masuk</a>
        <span class="breadcrumb-separator" aria-hidden="true">/</span>
        <span class="breadcrumb-current">Baru</span>
    </nav>

    <div class="bkm-header-bar">
        <div class="bkm-header-info">
            <div class="bkm-header-title">
                <a href="{{ route('keuangan.kas_masuk.index') }}"
                   class="bkm-back-link"
                   aria-label="Kembali ke daftar kas masuk">
                    <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                    </svg>
                </a>
                <h1>Input Kas Masuk</h1>
                <span class="bkm-pill-badge">BKM Operasional</span>
                <span class="bkm-pill-badge bkm-pill-code" title="Nomor BKM Tersedia">{{ $suggestedBkmNo }}</span>
            </div>
        </div>

        <div class="bkm-header-actions">
            <a href="{{ route('keuangan.kas_masuk.index') }}" class="btn-header-secondary">
                <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 10h16M4 14h16M4 18h16"/>
                </svg>
                <span>Daftar Kas Masuk</span>
            </a>
        </div>
    </div>

    @if (session('error'))
        <div role="alert" class="bkm-alert-banner">
            <div class="bkm-alert-heading">
                <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                </svg>
                <span>Transaksi Gagal Diproses</span>
            </div>
            <p class="bkm-alert-text">{{ session('error') }}</p>
        </div>
    @endif

    @if (isset($errors) && $errors->any())
        <div role="alert" class="bkm-alert-banner">
            <div class="bkm-alert-heading">
                <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                </svg>
                <span>Mohon periksa kembali formulir berikut:</span>
            </div>
            <ul class="bkm-alert-list">
                @foreach ($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="bkm-ar-notice">
        <div class="bkm-ar-notice-left">
            <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
            <span>Untuk pelunasan tagihan faktur pelanggan / piutang produk jadi, gunakan formulir <strong>Kas Masuk Piutang (AR)</strong>.</span>
        </div>
        <a href="{{ route('keuangan.bayar_piutang.create') }}" class="bkm-ar-notice-link">
            <span>Buka Kas Masuk Piutang</span>
        </a>
    </div>

    <div id="erpDraftRestoreBanner" class="bkm-draft-restore-banner" style="display: none;" role="status">
        <div class="bkm-draft-banner-content">
            <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
            <span id="bkmDraftRestoreText">Draf formulir Kas Masuk dipulihkan otomatis. Draf otomatis kedaluwarsa jika tidak ada aktivitas selama 2 jam.</span>
        </div>
        <div class="bkm-draft-banner-actions">
            <button type="button" class="btn-draft-discard" id="btnBannerHapusDrafBkm" title="Hapus draf dan kembalikan formulir ke kondisi awal">
                <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                </svg>
                <span>Buang Draf</span>
            </button>
            <button type="button" class="btn-draft-dismiss" id="btnDismissDraftBannerBkm" title="Tutup pemberitahuan ini" aria-label="Tutup pemberitahuan draf">
                <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>
    </div>

    <form method="POST" action="{{ route('keuangan.kas_masuk.store') }}" id="formKasMasuk" autocomplete="off">
        @csrf
        <input type="hidden" name="submit_action" id="submitActionInput" value="save_only">

        <div class="bkm-card">
            <div class="bkm-card-header">
                <h2 class="bkm-card-title">Parameter Penerimaan</h2>
            </div>

            <div class="bkm-card-body">
                <div id="bkmValidationNotice" role="alert" aria-live="polite" class="bkm-inline-notice is-hidden">
                    <div class="bkm-inline-notice-content">
                        <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                        </svg>
                        <span id="bkmValidationNoticeText"></span>
                    </div>
                    <div class="bkm-inline-notice-actions">
                        @if ($canAccessMasterKategori)
                            <a href="{{ $masterKategoriUrl }}" id="bkmValidationMasterLink" class="bkm-inline-notice-link is-hidden">
                                Kelola Master Kategori Penerimaan
                            </a>
                        @endif
                        <button type="button" id="btnCloseValidationNotice" class="bkm-inline-notice-close" aria-label="Tutup pesan">&times;</button>
                    </div>
                </div>

                @if ($kategoriPenerimaanList->isEmpty())
                    <div class="bkm-empty-category-box" role="status">
                        <div class="bkm-empty-category-title">Master Kategori Penerimaan Belum Tersedia</div>
                        <p class="bkm-empty-category-desc">
                            Belum ada kategori penerimaan aktif di sistem. Tambahkan minimal satu kategori beserta pemetaan Akun COA default sebelum mencatat Bukti Kas Masuk.
                        </p>
                        @if ($canAccessMasterKategori)
                            <a href="{{ $masterKategoriUrl }}" class="bkm-ar-notice-link">
                                <span>Kelola Master Kategori Penerimaan</span>
                            </a>
                        @endif
                    </div>
                @endif

                <div class="parameter-grid">
                    <div class="form-group">
                        <label for="kas_bank_id" class="form-label">
                            <span>Rekening Kas / Bank Tujuan <span class="req-star">*</span></span>
                        </label>
                        <select name="kas_bank_id" id="kas_bank_id" class="form-control" required>
                            <option value="">-- Pilih Akun Kas / Bank --</option>
                            @foreach ($kasBanks as $kb)
                                <option value="{{ $kb->kas_bank_id }}"
                                        data-saldo="{{ $kb->saldo_berjalan }}"
                                        data-tipe="{{ $kb->tipe_akun }}"
                                        {{ old('kas_bank_id') == $kb->kas_bank_id ? 'selected' : '' }}>
                                    {{ $kb->nama_akun }} ({{ $kb->tipe_akun }})
                                </option>
                            @endforeach
                        </select>
                        <div class="live-saldo-badge">
                            <span class="live-saldo-caption">Saldo Aktif:</span>
                            <span id="liveSaldoDisplay" class="live-saldo-value">Rp 0</span>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="kategori_input" class="form-label">
                            <span>Kategori Penerimaan <span class="req-star">*</span></span>
                            <span id="kategoriSelectedBadge" class="recipient-pill-badge {{ $selectedKat ? 'badge-selected' : 'badge-neutral' }}">
                                {{ $selectedKat ? 'Kategori Terpilih' : 'Pilih Kategori' }}
                            </span>
                        </label>

                        <div class="smart-autocomplete-wrapper" id="smartKategoriContainer">
                            <div class="input-with-icon">
                                <span class="input-icon" aria-hidden="true">
                                    <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"/>
                                    </svg>
                                </span>
                                <input type="text"
                                       name="kategori_nama_display"
                                       id="kategori_input"
                                       class="form-control with-icon-input"
                                       value="{{ $initialKatNama }}"
                                       placeholder="Ketik untuk mencari kategori penerimaan..."
                                       required
                                       autocomplete="off"
                                       role="combobox"
                                       aria-expanded="false"
                                       aria-controls="kategoriSuggestionsList"
                                       aria-autocomplete="list"
                                       {{ $kategoriPenerimaanList->isEmpty() ? 'disabled' : '' }}>
                                <button type="button"
                                        id="btnClearKategori"
                                        class="btn-clear-input {{ $initialKatNama ? '' : 'is-hidden' }}"
                                        title="Reset kategori"
                                        aria-label="Reset kategori penerimaan">
                                    &times;
                                </button>
                            </div>

                            <input type="hidden" name="kategori_penerimaan_id" id="kategori_penerimaan_id" value="{{ $initialKatId }}">
                            <input type="hidden" name="kategori_penerimaan" id="kategori_penerimaan" value="{{ $initialKatKode }}">

                            <div class="autocomplete-dropdown is-hidden" id="kategoriDropdown">
                                <div class="autocomplete-section-title">Kategori Penerimaan Kas:</div>
                                <div class="autocomplete-list" id="kategoriSuggestionsList" role="listbox" aria-label="Daftar kategori penerimaan"></div>
                            </div>
                        </div>

                        <div class="coa-override-subrow">
                            <label for="coa_input" class="form-sub-label">
                                <span>Akun COA Lawan (Kredit)</span>
                                <span id="coaSourceBadge" class="coa-source-tag {{ $isInitialCoaOverride ? 'is-override' : '' }}">
                                    {{ $isInitialCoaOverride ? 'Dipilih Manual' : ($initialCoaId !== '' ? 'Default Kategori' : 'Auto Sistem') }}
                                </span>
                            </label>

                            <div class="smart-autocomplete-wrapper" id="smartCoaContainer">
                                <div class="input-with-icon">
                                    <span class="input-icon input-icon-coa" aria-hidden="true">
                                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35M11 19a8 8 0 100-16 8 8 0 000 16z"/>
                                        </svg>
                                    </span>
                                    <input type="text"
                                           id="coa_input"
                                           class="form-control form-control-coa with-icon-input"
                                           value="{{ $initialCoaLabel }}"
                                           placeholder="Ketik kode atau nama akun COA..."
                                           autocomplete="off"
                                           role="combobox"
                                           aria-expanded="false"
                                           aria-controls="coaSuggestionsList"
                                           aria-autocomplete="list"
                                           aria-describedby="coaHintBkm">
                                    <button type="button"
                                            id="btnClearCoa"
                                            class="btn-clear-input {{ $initialCoaLabel !== '' ? '' : 'is-hidden' }}"
                                            title="Reset akun COA"
                                            aria-label="Reset akun COA">
                                        &times;
                                    </button>
                                </div>

                                <input type="hidden" name="coa_id" id="coa_id_bkm" value="{{ $initialCoaId }}">

                                <div class="autocomplete-dropdown is-hidden" id="coaDropdown">
                                    <div class="autocomplete-section-title">Daftar Akun COA (Kredit):</div>
                                    <div class="autocomplete-list" id="coaSuggestionsList" role="listbox" aria-label="Daftar akun COA"></div>
                                </div>
                            </div>

                            <div class="coa-field-hint" id="coaHintBkm">
                                Otomatis dari kategori, dapat diganti per transaksi
                            </div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="penyetor_nama" class="form-label">
                            <span>Diterima Dari / Penyetor <span class="req-star">*</span></span>
                            <span id="penyetorTypeBadge" class="recipient-pill-badge {{ $initialPenyetorBadgeClass }}">
                                {{ $initialPenyetorBadgeLabel }}
                            </span>
                        </label>

                        <div class="smart-autocomplete-wrapper" id="smartPenyetorContainer">
                            <div class="input-with-icon">
                                <span class="input-icon" aria-hidden="true">
                                    <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                                    </svg>
                                </span>
                                <input type="text"
                                       name="penyetor_nama"
                                       id="penyetor_nama"
                                       class="form-control with-icon-input"
                                       value="{{ $initialPenyetorNama }}"
                                       placeholder="Cari karyawan, customer, atau ketik nama..."
                                       required
                                       autocomplete="off"
                                       role="combobox"
                                       aria-expanded="false"
                                       aria-controls="penyetorSuggestionsList"
                                       aria-autocomplete="list"
                                       aria-haspopup="listbox">
                                <button type="button"
                                        id="btnClearPenyetor"
                                        class="btn-clear-input {{ trim($initialPenyetorNama) !== '' ? '' : 'is-hidden' }}"
                                        title="Reset penyetor"
                                        aria-label="Reset penyetor">
                                    &times;
                                </button>
                            </div>

                            <input type="hidden" name="karyawan_id" id="karyawan_id_bkm" value="{{ $initialKaryawanId }}">
                            <input type="hidden" name="customer_id" id="customer_id_bkm" value="{{ $initialCustomerId }}">

                            <div class="autocomplete-dropdown is-hidden" id="penyetorDropdown">
                                <div class="autocomplete-section-title">Karyawan / Customer / Pihak Luar:</div>
                                <div class="autocomplete-list" id="penyetorSuggestionsList" role="listbox" aria-label="Daftar saran penyetor"></div>
                            </div>
                        </div>
                    </div>

                    <div class="form-group">
                        <div class="dual-input-row">
                            <div>
                                <label for="tgl_terima" class="form-label">
                                    <span>Tgl Terima <span class="req-star">*</span></span>
                                </label>
                                <input type="date"
                                       name="tgl_terima"
                                       id="tgl_terima"
                                       class="form-control"
                                       value="{{ old('tgl_terima', now()->toDateString()) }}"
                                       required>
                            </div>
                            <div>
                                <label for="metode_terima" class="form-label">
                                    <span>Metode</span>
                                </label>
                                <select name="metode_terima" id="metode_terima" class="form-control">
                                    <option value="TRANSFER" {{ old('metode_terima', 'TRANSFER') === 'TRANSFER' ? 'selected' : '' }}>TRANSFER</option>
                                    <option value="CASH" {{ old('metode_terima') === 'CASH' ? 'selected' : '' }}>TUNAI</option>
                                    <option value="GIRO_CEK" {{ old('metode_terima') === 'GIRO_CEK' ? 'selected' : '' }}>GIRO / CEK</option>
                                    <option value="EDC_QRIS" {{ old('metode_terima') === 'EDC_QRIS' ? 'selected' : '' }}>QRIS / EDC</option>
                                </select>
                            </div>
                        </div>
                        <div class="ref-input-subrow">
                            <input type="text"
                                   name="no_referensi_bank"
                                   id="no_referensi_bank"
                                   class="form-control form-control-sm"
                                   value="{{ old('no_referensi_bank') }}"
                                   aria-label="Nomor referensi bank atau bukti transfer"
                                   placeholder="No. Ref / Bukti Transfer / Slip (Opsional)">
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="bkm-card card-table-workstation">
            <div id="singleEntryWorkstation" class="bkm-workstation-panel {{ $isSingleMode ? '' : 'is-hidden' }}">
                <div class="bkm-card-header">
                    <div class="bkm-card-title-group">
                        <h2 class="bkm-card-title">Rincian Penerimaan Kas</h2>
                        <span class="bkm-card-subtitle">Input nominal dan keterangan penerimaan langsung ke rekening kas/bank.</span>
                    </div>
                    <div class="card-header-actions">
                        <span class="bkm-mode-badge">Mode Penerimaan Langsung</span>
                    </div>
                </div>

                <div class="bkm-single-entry-body">
                    <div class="bkm-single-entry-grid">
                        <div class="bkm-single-field bkm-single-field-amount">
                            <label for="single_nominal" class="bkm-single-label">
                                <span>Nominal Dana Diterima (Rp) <span class="req-star">*</span></span>
                            </label>
                            <div class="bkm-single-amount-wrap">
                                <span class="bkm-single-prefix" aria-hidden="true">Rp</span>
                                <input type="text"
                                       id="single_nominal"
                                       class="bkm-single-amount-input"
                                       value="{{ $singleNominalFormatted }}"
                                       placeholder="0"
                                       inputmode="numeric"
                                       autocomplete="off">
                            </div>
                        </div>

                        <div class="bkm-single-field">
                            <label for="single_deskripsi" class="bkm-single-label">
                                <span>Keterangan / Keperluan Penerimaan <span class="req-star">*</span></span>
                            </label>
                            <input type="text"
                                   id="single_deskripsi"
                                   class="form-control bkm-single-text-input"
                                   value="{{ $singleDescVal }}"
                                   placeholder="Contoh: Injeksi modal kerja operasional pemilik...">
                            <div class="coa-field-hint">
                                Otomatis masuk sebagai keterangan baris Debet &amp; Kredit pada Jurnal Umum.
                            </div>
                        </div>
                    </div>

                    <fieldset id="mode1Fieldset" class="bkm-mode-fieldset" {{ $isSingleMode ? '' : 'disabled' }}>
                        <input type="hidden" name="items[0][deskripsi]" id="mode1_deskripsi_input" value="{{ $singleDescVal }}">
                        <input type="hidden" name="items[0][nominal]" id="mode1_nominal_input" value="{{ $singleNominalRaw }}">
                        <input type="hidden" name="items[0][qty]" value="1">
                        <input type="hidden" name="items[0][satuan]" value="transaksi">
                    </fieldset>
                </div>
            </div>

            <div id="multiItemWorkstation" class="bkm-workstation-panel {{ !$isSingleMode ? '' : 'is-hidden' }}">
                <fieldset id="mode2Fieldset" class="bkm-mode-fieldset" {{ !$isSingleMode ? '' : 'disabled' }}>
                    <div class="bkm-card-header">
                        <div class="bkm-card-title-group">
                            <h2 class="bkm-card-title">Rincian Penerimaan Kas</h2>
                            <span class="bkm-card-subtitle">Isi uraian dan nominal masuk, atau buka rincian timbangan bila diperlukan.</span>
                        </div>

                        <div class="card-header-actions">
                            <div class="bkm-quick-presets-bar">
                                <span class="quick-presets-label">Preset:</span>
                                <div class="quick-presets-pills">
                                    <button type="button" class="btn-preset-pill" data-preset-name="Penjualan Minyak Jelantah" data-preset-unit="kg">
                                        + Minyak Jelantah
                                    </button>
                                    <button type="button" class="btn-preset-pill" data-preset-name="Penjualan Kulit Singkong" data-preset-unit="kg">
                                        + Kulit Singkong
                                    </button>
                                    <button type="button" class="btn-preset-pill" data-preset-name="Penjualan Remah &amp; Afkir Keripik" data-preset-unit="kg">
                                        + Remah Keripik
                                    </button>
                                </div>
                            </div>
                            <button type="button" class="btn-add-row" id="btnAddRow">
                                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/>
                                </svg>
                                <span>Tambah Baris</span>
                            </button>
                        </div>
                    </div>

                    <div id="bkmRowNotice" role="status" aria-live="polite" class="bkm-row-notice is-hidden"></div>

                    <div class="bkm-items-header-bar">
                        <div class="bkm-col-num-hdr">No</div>
                        <div class="bkm-col-uraian-hdr">Uraian / Keterangan Penerimaan <span class="req-star">*</span></div>
                        <div class="bkm-col-nominal-hdr">Nominal Masuk (Rp) <span class="req-star">*</span></div>
                        <div class="bkm-col-action-hdr">Aksi</div>
                    </div>

                    <div class="bkm-items-list" id="focusItemsList">
                        @foreach ($oldItems as $idx => $item)
                            @php
                                $uraianVal = $item['deskripsi'] ?? $item['uraian'] ?? '';
                                $qtyVal = (float) ($item['qty'] ?? 1);
                                $satuanVal = $item['satuan'] ?? 'kg';
                                $hargaVal = $item['harga_satuan'] ?? '';
                                $nominalVal = $item['nominal'] ?? $item['subtotal'] ?? '';
                                $nominalFormatted = $formatOldNominal($nominalVal);
                                $hasQtyDetails = (!empty($hargaVal) || $qtyVal > 1);
                            @endphp
                            <div class="bkm-item-card" data-row-index="{{ $idx }}">
                                <div class="bkm-item-main-row">
                                    <div class="bkm-item-num" title="Baris {{ $loop->iteration }}">
                                        <span class="row-num-cell">{{ $loop->iteration }}</span>
                                    </div>

                                    <div class="bkm-item-col-uraian">
                                        <label class="bkm-mobile-label" for="item_uraian_{{ $idx }}">
                                            Uraian / Keterangan Penerimaan <span class="req-star">*</span>
                                        </label>
                                        <input type="text"
                                               id="item_uraian_{{ $idx }}"
                                               name="items[{{ $idx }}][deskripsi]"
                                               class="form-control-item item-uraian"
                                               value="{{ $uraianVal }}"
                                               placeholder="Ketik keterangan barang (contoh: Minyak Jelantah, Kulit Singkong, Remah Keripik)..."
                                               required
                                               autocomplete="off">

                                        <div class="bkm-item-sub-actions">
                                            <button type="button" class="btn-toggle-qty" aria-expanded="{{ $hasQtyDetails ? 'true' : 'false' }}">
                                                <svg class="toggle-icon {{ $hasQtyDetails ? 'is-rotated' : '' }}" width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7"/>
                                                </svg>
                                                <span class="toggle-text">{{ $hasQtyDetails ? 'Sembunyikan Rincian Timbangan' : '+ Rincian Timbangan (Kg x Harga)' }}</span>
                                            </button>
                                        </div>

                                        <div class="bkm-item-expandable-panel {{ $hasQtyDetails ? '' : 'is-hidden' }}">
                                            <div class="bkm-details-grid">
                                                <div class="detail-field">
                                                    <label class="detail-label" for="item_qty_{{ $idx }}">Qty / Jumlah</label>
                                                    <input type="number"
                                                           step="any"
                                                           min="0.01"
                                                           id="item_qty_{{ $idx }}"
                                                           name="items[{{ $idx }}][qty]"
                                                           class="form-control-detail item-qty"
                                                           value="{{ $qtyVal }}"
                                                           placeholder="1">
                                                </div>
                                                <div class="detail-field">
                                                    <label class="detail-label" for="item_satuan_{{ $idx }}">Satuan</label>
                                                    <input type="text"
                                                           id="item_satuan_{{ $idx }}"
                                                           name="items[{{ $idx }}][satuan]"
                                                           class="form-control-detail item-satuan"
                                                           value="{{ $satuanVal }}"
                                                           placeholder="kg / kaleng">
                                                </div>
                                                <div class="detail-field">
                                                    <label class="detail-label" for="item_harga_{{ $idx }}">Harga Satuan (Rp)</label>
                                                    <div class="detail-input-prefix">
                                                        <span class="prefix-text" aria-hidden="true">Rp</span>
                                                        <input type="number"
                                                               step="any"
                                                               min="0"
                                                               id="item_harga_{{ $idx }}"
                                                               name="items[{{ $idx }}][harga_satuan]"
                                                               class="form-control-detail item-harga with-prefix"
                                                               value="{{ $hargaVal }}"
                                                               placeholder="0">
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="bkm-item-col-nominal">
                                        <label class="bkm-mobile-label" for="item_nominal_{{ $idx }}">
                                            Nominal Masuk (Rp) <span class="req-star">*</span>
                                        </label>
                                        <div class="bkm-nominal-input-wrap">
                                            <span class="nominal-prefix" aria-hidden="true">Rp</span>
                                            <input type="text"
                                                   id="item_nominal_{{ $idx }}"
                                                   name="items[{{ $idx }}][subtotal]"
                                                   class="form-control-nominal item-nominal"
                                                   value="{{ $nominalFormatted }}"
                                                   placeholder="0"
                                                   inputmode="numeric"
                                                   required
                                                   autocomplete="off">
                                        </div>
                                    </div>

                                    <div class="bkm-item-col-action">
                                        <button type="button"
                                                class="btn-delete-row"
                                                title="Hapus baris penerimaan"
                                                aria-label="Hapus baris {{ $loop->iteration }}">
                                            <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                            </svg>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <div class="bkm-add-row-bar">
                        <button type="button" class="btn-add-item-large" id="btnAddRowLarge">
                            <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/>
                            </svg>
                            <span>+ Tambah Baris Penerimaan</span>
                        </button>
                    </div>
                </fieldset>
            </div>

            <div class="bkm-notes-row">
                <div class="notes-icon" aria-hidden="true">
                    <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                    </svg>
                </div>
                <div class="notes-input-wrapper">
                    <label for="catatan" class="sr-only">Catatan tambahan</label>
                    <input type="text"
                           name="catatan"
                           id="catatan"
                           class="form-control notes-input"
                           value="{{ old('catatan') }}"
                           placeholder="Catatan tambahan untuk bagian Akuntansi / Finance (opsional)...">
                </div>
            </div>

            <div class="bkm-dock-footer">
                <div class="dock-section dock-saldo">
                    <div class="dock-label">
                        <span class="dock-indicator-dot" aria-hidden="true"></span>
                        <span>Monitoring Saldo</span>
                    </div>
                    <div id="dockAccountDisplay" class="dock-saldo-content">
                        Pilih akun Kas/Bank untuk estimasi saldo akhir
                    </div>
                </div>

                <div class="dock-section dock-total">
                    <div class="dock-label">Total Penerimaan Kas (BKM)</div>
                    <div class="dock-total-wrapper">
                        <div id="dockTotalAmount" class="dock-total-amount">Rp 0</div>
                        <div id="dockTerbilang" class="dock-terbilang" title="Kalimat terbilang nilai uang"># Nol Rupiah #</div>
                    </div>
                </div>

                <div class="dock-section dock-actions">
                    <a href="{{ route('keuangan.kas_masuk.index') }}" class="btn-dock-cancel">
                        Batal
                    </a>
                    <button type="submit"
                            name="submit_action"
                            value="save_only"
                            class="btn-dock-submit"
                            id="btnSubmitBkm"
                            title="Simpan BKM dan terbitkan jurnal otomatis"
                            {{ $kategoriPenerimaanList->isEmpty() ? 'disabled' : '' }}>
                        <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                        </svg>
                        <span>Simpan BKM</span>
                    </button>
                </div>
            </div>
        </div>
    </form>

    @include('keuangan.kas_masuk.partials.modal-confirm-jurnal-bkm')
</div>
@endsection

@push('scripts')
    <script>
        window.appConfig = {
            suggestedBkmNo: @json($suggestedBkmNo),
            kasBanks: @json($kasBanksPayload ?? []),
            defaultKasCoa: @json($defaultKasCoaPayload ?? null),
            defaultKreditCoa: @json($defaultKreditCoaPayload ?? null),
            bkmTemplateKet: @json($bkmTemplateKet ?? '{uraian}'),
            kategoriPenerimaanList: @json($kategoriPenerimaanList),
            coaList: @json($coaListPayload),
            karyawanList: @json($karyawanListPayload),
            customerList: @json($customerListPayload),
            masterKategoriUrl: @json($masterKategoriUrl),
            canAccessMasterKategori: @json($canAccessMasterKategori),
            hasServerErrors: {{ ($errors->any() || session('error')) ? 'true' : 'false' }}
        };
    </script>
    <script src="{{ asset('js/penjualan/auto-draft-helper.js') }}?v={{ file_exists(public_path('js/penjualan/auto-draft-helper.js')) ? filemtime(public_path('js/penjualan/auto-draft-helper.js')) : time() }}"></script>
    <script src="{{ asset('js/keuangan/kas_masuk/kas-masuk-create.js') }}?v={{ file_exists(public_path('js/keuangan/kas_masuk/kas-masuk-create.js')) ? filemtime(public_path('js/keuangan/kas_masuk/kas-masuk-create.js')) : time() }}"></script>
@endpush
