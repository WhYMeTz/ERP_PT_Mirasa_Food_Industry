@extends('layouts.app')

@section('title', 'Input Kas Keluar - ERP PT Mirasa')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/keuangan/kas_keluar/kas-keluar-form.css') }}?v={{ file_exists(public_path('css/keuangan/kas_keluar/kas-keluar-form.css')) ? filemtime(public_path('css/keuangan/kas_keluar/kas-keluar-form.css')) : time() }}">
@endpush

@section('content')
@php
    $selectedKat = null;
    if (old('kategori_id')) {
        $selectedKat = $kategoriMasterList->firstWhere('kategori_id', (int) old('kategori_id'));
    } elseif (old('kategori_pengeluaran')) {
        $selectedKat = $kategoriMasterList->firstWhere('kode_kategori', old('kategori_pengeluaran'));
    } else {
        $selectedKat = $kategoriMasterList->firstWhere('kode_kategori', $defaultKategori) ?? $kategoriMasterList->first();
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

    $coaListJson = isset($coaListPayload)
        ? $coaListPayload
        : $coaList->map(static function ($coa): array {
            return [
                'coa_id'        => $coa->coa_id,
                'kode_akun'     => $coa->kode_akun,
                'nama_akun'     => $coa->nama_akun,
                'kategori_akun' => $coa->kategori_akun,
            ];
        })->values();

    $initialPenerimaNama = (string) old('penerima_nama', '');
    $initialPemohonId = old('pemohon_karyawan_id');
    $initialPemohonId = ($initialPemohonId !== null && $initialPemohonId !== '') ? (string) $initialPemohonId : '';
    $initialDeptPemohon = (string) old('departemen_pemohon', '');

    $initialRecipientBadgeClass = 'badge-neutral';
    $initialRecipientBadgeLabel = 'Karyawan / Vendor';
    if ($initialPemohonId !== '') {
        $matchedEmp = $karyawanList->firstWhere('karyawan_id', (int) $initialPemohonId);
        $deptLabel = $initialDeptPemohon ?: ($matchedEmp?->departemen_cd ?: ($matchedEmp?->jabatan_nm ?: 'Staff'));
        $initialRecipientBadgeClass = 'badge-karyawan';
        $initialRecipientBadgeLabel = 'Karyawan (' . $deptLabel . ')';
    } elseif (trim($initialPenerimaNama) !== '') {
        $initialRecipientBadgeClass = 'badge-vendor';
        $initialRecipientBadgeLabel = 'Pihak Luar / Vendor';
    }

    $canAccessMasterKategori = Auth::user()?->canAccessKategoriPengeluaran() ?? false;
    $masterKategoriUrl = $canAccessMasterKategori ? route('master.kategori_pengeluaran.index') : '';
@endphp

<div class="bkk-full-container">
    <nav class="bkk-breadcrumb" aria-label="Breadcrumb">
        <a href="{{ route('keuangan.kas_keluar.index') }}">Keuangan</a>
        <span class="breadcrumb-separator" aria-hidden="true">/</span>
        <a href="{{ route('keuangan.kas_keluar.index') }}">Kas Keluar</a>
        <span class="breadcrumb-separator" aria-hidden="true">/</span>
        <span class="breadcrumb-current">Baru</span>
    </nav>

    <div class="bkk-header-bar">
        <div class="bkk-header-info">
            <div class="bkk-header-title">
                <a href="{{ route('keuangan.kas_keluar.index') }}"
                   class="bkk-back-link"
                   aria-label="Kembali ke daftar kas keluar">
                    <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                    </svg>
                </a>
                <h1>Input Kas Keluar</h1>
                <span class="bkk-pill-badge">BKK Operasional</span>
                <span class="bkk-pill-badge bkk-pill-code" title="Nomor BKK Tersedia">{{ $suggestedBkkNo }}</span>
            </div>
        </div>

        <div class="bkk-header-actions">
            <a href="{{ route('keuangan.kas_keluar.index') }}" class="btn-header-secondary">
                <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 10h16M4 14h16M4 18h16"/>
                </svg>
                <span>Daftar Kas Keluar</span>
            </a>
        </div>
    </div>

    @if (session('error'))
        <div role="alert" class="bkk-alert-banner">
            <div class="bkk-alert-heading">
                <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                </svg>
                <span>Transaksi Gagal Diproses</span>
            </div>
            <p class="bkk-alert-text">{{ session('error') }}</p>
        </div>
    @endif

    @if (isset($errors) && $errors->any())
        <div role="alert" class="bkk-alert-banner">
            <div class="bkk-alert-heading">
                <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                </svg>
                <span>Mohon periksa kembali formulir berikut:</span>
            </div>
            <ul class="bkk-alert-list">
                @foreach ($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div id="erpDraftRestoreBanner" class="bkk-draft-restore-banner" style="display: none;" role="status">
        <div class="bkk-draft-banner-content">
            <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
            <span id="bkkDraftRestoreText">Draf formulir Kas Keluar dipulihkan otomatis. Draf otomatis kedaluwarsa jika tidak ada aktivitas selama 2 jam.</span>
        </div>
        <div class="bkk-draft-banner-actions">
            <button type="button" class="btn-draft-discard" id="btnBannerHapusDrafBkk" title="Hapus draf dan kembalikan formulir ke kondisi awal">
                <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                </svg>
                <span>Buang Draf</span>
            </button>
            <button type="button" class="btn-draft-dismiss" id="btnDismissDraftBannerBkk" title="Tutup pemberitahuan ini" aria-label="Tutup pemberitahuan draf">
                <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>
    </div>

    <form method="POST" action="{{ route('keuangan.kas_keluar.store') }}" id="formKasKeluar" novalidate autocomplete="off">
        @csrf

        <div class="bkk-card">
            <div class="bkk-card-header">
                <h2 class="bkk-card-title">Parameter Pengeluaran</h2>
            </div>

            <div class="bkk-card-body">
                <div id="bkkValidationNotice" role="alert" aria-live="polite" class="bkk-inline-notice is-hidden">
                    <div class="bkk-inline-notice-content">
                        <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                        </svg>
                        <span id="bkkValidationNoticeText"></span>
                    </div>
                    <div class="bkk-inline-notice-actions">
                        @if ($canAccessMasterKategori)
                            <a href="{{ $masterKategoriUrl }}" id="bkkValidationMasterLink" class="bkk-inline-notice-link is-hidden">
                                Kelola Master Kategori Pengeluaran
                            </a>
                        @endif
                        <button type="button" id="btnCloseValidationNotice" class="bkk-inline-notice-close" aria-label="Tutup pesan">&times;</button>
                    </div>
                </div>

                @if ($kategoriMasterList->isEmpty())
                    <div class="bkk-empty-category-box" role="status">
                        <div class="bkk-empty-category-title">Master Kategori Pengeluaran Belum Tersedia</div>
                        <p class="bkk-empty-category-desc">
                            Belum ada kategori pengeluaran aktif di sistem. Tambahkan minimal satu kategori beserta pemetaan Akun COA Lawan (Debet) sebelum mencatat Bukti Kas Keluar.
                        </p>
                        @if ($canAccessMasterKategori)
                            <a href="{{ $masterKategoriUrl }}" class="bkk-inline-notice-link">
                                Kelola Master Kategori Pengeluaran
                            </a>
                        @endif
                    </div>
                @endif

                <div class="parameter-grid">
                    <div class="form-group">
                        <label for="kas_bank_id" class="form-label">
                            <span>Sumber Kas / Bank <span class="req-star">*</span></span>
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
                            <span>Kategori Pengeluaran <span class="req-star">*</span></span>
                            <span id="kategoriSelectedBadge" class="recipient-pill-badge {{ $selectedKat ? 'badge-karyawan' : 'badge-neutral' }}">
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
                                       placeholder="Ketik untuk mencari kategori pengeluaran..."
                                       required
                                       autocomplete="off"
                                       role="combobox"
                                       aria-expanded="false"
                                       aria-controls="kategoriSuggestionsList"
                                       aria-autocomplete="list"
                                       {{ $kategoriMasterList->isEmpty() ? 'disabled' : '' }}>
                                <button type="button"
                                        id="btnClearKategori"
                                        class="btn-clear-input {{ $initialKatNama ? '' : 'is-hidden' }}"
                                        title="Reset kategori"
                                        aria-label="Reset kategori pengeluaran">
                                    &times;
                                </button>
                            </div>

                            <input type="hidden" name="kategori_id" id="kategori_id" value="{{ $initialKatId }}">
                            <input type="hidden" name="kategori_pengeluaran" id="kategori_pengeluaran" value="{{ $initialKatKode }}">

                            <div class="autocomplete-dropdown is-hidden" id="kategoriDropdown">
                                <div class="autocomplete-section-title">Kategori Pengeluaran Operasional:</div>
                                <div class="autocomplete-list" id="kategoriSuggestionsList" role="listbox" aria-label="Daftar kategori pengeluaran"></div>
                            </div>
                        </div>

                        <div class="coa-override-subrow">
                            <label for="coa_input" class="form-sub-label">
                                <span>Akun COA Lawan (Debet)</span>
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
                                           aria-describedby="coaHintBkk">
                                    <button type="button"
                                            id="btnClearCoa"
                                            class="btn-clear-input {{ $initialCoaLabel !== '' ? '' : 'is-hidden' }}"
                                            title="Reset akun COA"
                                            aria-label="Reset akun COA">
                                        &times;
                                    </button>
                                </div>

                                <input type="hidden" name="coa_id" id="coa_id_bkk" value="{{ $initialCoaId }}">

                                <div class="autocomplete-dropdown is-hidden" id="coaDropdown">
                                    <div class="autocomplete-section-title">Daftar Akun COA (Debet):</div>
                                    <div class="autocomplete-list" id="coaSuggestionsList" role="listbox" aria-label="Daftar akun COA"></div>
                                </div>
                            </div>

                            <div class="coa-field-hint" id="coaHintBkk">
                                Otomatis dari kategori, dapat diganti per transaksi
                            </div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="penerima_nama" class="form-label">
                            <span>Dibayarkan / Diserahkan <span class="req-star">*</span></span>
                            <span id="recipientTypeBadge" class="recipient-pill-badge {{ $initialRecipientBadgeClass }}">
                                {{ $initialRecipientBadgeLabel }}
                            </span>
                        </label>

                        <div class="smart-autocomplete-wrapper" id="smartRecipientContainer">
                            <div class="input-with-icon">
                                <span class="input-icon" aria-hidden="true">
                                    <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                                    </svg>
                                </span>
                                <input type="text"
                                       name="penerima_nama"
                                       id="penerima_nama"
                                       class="form-control with-icon-input"
                                       value="{{ $initialPenerimaNama }}"
                                       placeholder="Ketik nama karyawan atau vendor..."
                                       required
                                       autocomplete="off"
                                       role="combobox"
                                       aria-expanded="false"
                                       aria-controls="recipientSuggestionsList"
                                       aria-autocomplete="list">
                                <button type="button"
                                        id="btnClearRecipient"
                                        class="btn-clear-input {{ trim($initialPenerimaNama) !== '' ? '' : 'is-hidden' }}"
                                        title="Reset penerima"
                                        aria-label="Reset penerima">
                                    &times;
                                </button>
                            </div>

                            <input type="hidden" name="pemohon_karyawan_id" id="pemohon_karyawan_id" value="{{ $initialPemohonId }}">
                            <input type="hidden" name="departemen_pemohon" id="departemen_pemohon" value="{{ $initialDeptPemohon }}">
                            <input type="hidden" name="tipe_penerima" id="tipe_penerima" value="{{ old('tipe_penerima', $initialPemohonId !== '' ? 'KARYAWAN' : 'PIHAK_KETIGA') }}">

                            <div class="autocomplete-dropdown is-hidden" id="recipientDropdown">
                                <div class="autocomplete-section-title">Karyawan Mirasa atau Vendor:</div>
                                <div class="autocomplete-list" id="recipientSuggestionsList" role="listbox" aria-label="Daftar penerima"></div>
                            </div>
                        </div>
                    </div>

                    <div class="form-group">
                        <div class="dual-input-row">
                            <div>
                                <label for="tgl_keluar" class="form-label">
                                    <span>Tgl Keluar <span class="req-star">*</span></span>
                                </label>
                                <input type="date"
                                       name="tgl_keluar"
                                       id="tgl_keluar"
                                       class="form-control"
                                       value="{{ old('tgl_keluar', date('Y-m-d')) }}"
                                       required>
                            </div>
                            <div>
                                <label for="metode_bayar" class="form-label">
                                    <span>Metode</span>
                                </label>
                                <select name="metode_bayar" id="metode_bayar" class="form-control">
                                    <option value="CASH" {{ old('metode_bayar') === 'CASH' ? 'selected' : '' }}>TUNAI</option>
                                    <option value="TRANSFER" {{ old('metode_bayar') === 'TRANSFER' ? 'selected' : '' }}>TRANSFER</option>
                                    <option value="GIRO" {{ old('metode_bayar') === 'GIRO' ? 'selected' : '' }}>GIRO</option>
                                </select>
                            </div>
                        </div>
                        <div class="ref-input-subrow">
                            <input type="text"
                                   name="no_referensi_bank"
                                   id="no_referensi_bank"
                                   class="form-control form-control-sm"
                                   value="{{ old('no_referensi_bank') }}"
                                   aria-label="Nomor nota, struk, atau referensi bank"
                                   placeholder="No. Nota / Struk / Ref (Opsional)">
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="bkk-card card-table-workstation">
            <div class="bkk-card-header">
                <div class="bkk-card-title-group">
                    <h2 class="bkk-card-title">Rincian Pengeluaran</h2>
                    <span class="bkk-card-subtitle">Isi uraian dan nominal keluar, atau buka rincian Qty bila diperlukan.</span>
                </div>

                <div class="card-header-actions">
                    <button type="button" class="btn-add-row" id="btnAddRow">
                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/>
                        </svg>
                        <span>Tambah Baris</span>
                    </button>
                </div>
            </div>

            <div id="bkkRowNotice" role="status" aria-live="polite" class="bkk-row-notice is-hidden"></div>

            <div class="bkk-items-header-bar">
                <div class="bkk-col-num-hdr">No</div>
                <div class="bkk-col-uraian-hdr">Uraian / Keperluan Pengeluaran <span class="req-star">*</span></div>
                <div class="bkk-col-nominal-hdr">Nominal Keluar (Rp) <span class="req-star">*</span></div>
                <div class="bkk-col-action-hdr">Aksi</div>
            </div>

            @php
                $oldItems = old('items', [
                    ['uraian' => '', 'qty' => 1, 'satuan' => 'LS', 'harga_satuan' => '', 'nominal' => ''],
                ]);
            @endphp

            <div class="bkk-items-list" id="bkkItemsList">
                @foreach ($oldItems as $idx => $item)
                    @php
                        $hasDetails = !empty($item['harga_satuan']) || (!empty($item['qty']) && (float) $item['qty'] != 1) || (!empty($item['satuan']) && $item['satuan'] !== 'LS');
                    @endphp
                    <div class="bkk-item-card" data-row-index="{{ $idx }}">
                        <div class="bkk-item-main-row">
                            <div class="bkk-item-num" title="Baris {{ $loop->iteration }}">
                                <span class="row-num-cell">{{ $loop->iteration }}</span>
                            </div>

                            <div class="bkk-item-col-uraian">
                                <label class="bkk-mobile-label" for="item_uraian_{{ $idx }}">
                                    Uraian / Keperluan Pengeluaran <span class="req-star">*</span>
                                </label>
                                <input type="text"
                                       name="items[{{ $idx }}][uraian]"
                                       id="item_uraian_{{ $idx }}"
                                       class="form-control-item item-uraian"
                                       value="{{ $item['uraian'] ?? '' }}"
                                       placeholder="Ketik keperluan pengeluaran (contoh: Biaya operasional servis, bensin, konsumsi)..."
                                       required
                                       autocomplete="off">

                                <div class="bkk-item-sub-actions">
                                    <button type="button" class="btn-toggle-qty" aria-expanded="{{ $hasDetails ? 'true' : 'false' }}">
                                        <svg class="toggle-icon {{ $hasDetails ? 'is-rotated' : '' }}" width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7"/>
                                        </svg>
                                        <span class="toggle-text">{{ $hasDetails ? 'Sembunyikan Rincian Qty' : '+ Rincian Qty & Satuan (Opsional)' }}</span>
                                    </button>
                                    <span class="bkk-uraian-hint">Masuk ke keterangan Jurnal Umum</span>
                                </div>

                                <div class="bkk-item-expandable-panel {{ $hasDetails ? '' : 'is-hidden' }}">
                                    <div class="bkk-details-grid">
                                        <div class="detail-field">
                                            <label class="detail-label" for="item_qty_{{ $idx }}">Qty / Jumlah</label>
                                            <input type="number"
                                                   step="any"
                                                   name="items[{{ $idx }}][qty]"
                                                   id="item_qty_{{ $idx }}"
                                                   class="form-control-detail item-qty"
                                                   value="{{ $item['qty'] ?? 1 }}"
                                                   min="0.01"
                                                   placeholder="1">
                                        </div>
                                        <div class="detail-field">
                                            <label class="detail-label" for="item_satuan_{{ $idx }}">Satuan</label>
                                            <input type="text"
                                                   name="items[{{ $idx }}][satuan]"
                                                   id="item_satuan_{{ $idx }}"
                                                   class="form-control-detail item-satuan"
                                                   value="{{ $item['satuan'] ?? 'LS' }}"
                                                   placeholder="LS / Pcs / Liter">
                                        </div>
                                        <div class="detail-field">
                                            <label class="detail-label" for="item_harga_{{ $idx }}">Harga Satuan (Rp)</label>
                                            <div class="detail-input-prefix">
                                                <span class="prefix-text" aria-hidden="true">Rp</span>
                                                <input type="number"
                                                       step="any"
                                                       name="items[{{ $idx }}][harga_satuan]"
                                                       id="item_harga_{{ $idx }}"
                                                       class="form-control-detail item-harga with-prefix"
                                                       value="{{ $item['harga_satuan'] ?? '' }}"
                                                       placeholder="0">
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="bkk-item-col-nominal">
                                <label class="bkk-mobile-label" for="item_nominal_{{ $idx }}">
                                    Nominal Keluar (Rp) <span class="req-star">*</span>
                                </label>
                                <div class="bkk-nominal-input-wrap">
                                    <span class="nominal-prefix" aria-hidden="true">Rp</span>
                                    <input type="number"
                                           step="any"
                                           min="0"
                                           name="items[{{ $idx }}][nominal]"
                                           id="item_nominal_{{ $idx }}"
                                           class="form-control-nominal item-nominal"
                                           value="{{ $item['nominal'] ?? '' }}"
                                           placeholder="0"
                                           required
                                           autocomplete="off">
                                </div>
                            </div>

                            <div class="bkk-item-col-action">
                                <button type="button" class="btn-delete-row" title="Hapus baris pengeluaran" aria-label="Hapus baris {{ $loop->iteration }}">
                                    <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                    </svg>
                                </button>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="bkk-add-row-bar">
                <button type="button" class="btn-add-item-large" id="btnAddRowLarge">
                    <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/>
                    </svg>
                    <span>+ Tambah Baris Pengeluaran</span>
                </button>
            </div>

            <div class="bkk-notes-row">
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
                    <div class="coa-field-hint bkk-notes-hint">
                        Uraian pengeluaran di atas otomatis masuk sebagai keterangan baris Debet &amp; Kredit pada Jurnal Umum.
                    </div>
                </div>
            </div>

            <div class="bkk-dock-footer">
                <div class="dock-section dock-saldo">
                    <div class="dock-label">
                        <span class="dock-indicator-dot" aria-hidden="true"></span>
                        <span>Monitoring Saldo</span>
                    </div>
                    <div class="dock-saldo-content" id="sisaSaldoDisplay">
                        Pilih akun Kas/Bank untuk estimasi sisa saldo
                    </div>
                </div>

                <div class="dock-section dock-total">
                    <div class="dock-label">Total Pengeluaran Kas (BKK)</div>
                    <div class="dock-total-wrapper">
                        <div class="dock-total-amount" id="bkkTotalDisplay">Rp 0</div>
                        <div class="dock-terbilang" id="bkkTerbilangDisplay" title="Kalimat terbilang nilai uang"># Nol Rupiah #</div>
                    </div>
                </div>

                <div class="dock-section dock-actions">
                    <a href="{{ route('keuangan.kas_keluar.index') }}" class="btn-dock-cancel">
                        Batal
                    </a>
                    <button type="submit"
                            class="btn-dock-submit"
                            id="btnSubmitBkk"
                            title="Simpan BKK dan terbitkan jurnal otomatis"
                            {{ $kategoriMasterList->isEmpty() ? 'disabled' : '' }}>
                        <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                        </svg>
                        <span>Simpan BKK</span>
                    </button>
                </div>
            </div>
        </div>
    </form>

    @include('keuangan.kas_keluar.partials.modal-confirm-jurnal-bkk')
</div>
@endsection

@push('scripts')
    <script>
        window.appConfig = {
            suggestedBkkNo: @json($suggestedBkkNo),
            kasBanks: @json($kasBanksPayload ?? []),
            defaultKasCoa: @json($defaultKasCoaPayload ?? null),
            defaultBebanCoa: @json($defaultBebanCoaPayload ?? null),
            bkkTemplateKet: @json($bkkTemplateKet ?? '{uraian}'),
            coaList: @json($coaListJson),
            karyawanList: @json($karyawanList),
            kategoriMasterList: @json($kategoriMasterList),
            masterKategoriUrl: @json($masterKategoriUrl),
            canAccessMasterKategori: @json($canAccessMasterKategori),
            hasServerErrors: {{ ($errors->any() || session('error')) ? 'true' : 'false' }}
        };
    </script>
    <script src="{{ asset('js/penjualan/auto-draft-helper.js') }}?v={{ file_exists(public_path('js/penjualan/auto-draft-helper.js')) ? filemtime(public_path('js/penjualan/auto-draft-helper.js')) : time() }}"></script>
    <script src="{{ asset('js/keuangan/kas_keluar/kas-keluar-create.js') }}?v={{ file_exists(public_path('js/keuangan/kas_keluar/kas-keluar-create.js')) ? filemtime(public_path('js/keuangan/kas_keluar/kas-keluar-create.js')) : time() }}"></script>
@endpush
