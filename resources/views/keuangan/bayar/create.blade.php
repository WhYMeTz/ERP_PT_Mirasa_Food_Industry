@extends('layouts.app')

@php
    $isEdit = isset($editPengajuan) && $editPengajuan !== null;
    $editPayload = $isEdit && is_array($editPengajuan->payload) ? $editPengajuan->payload : [];
    $editTglBayar = $isEdit && $editPengajuan->tgl_bayar ? $editPengajuan->tgl_bayar->format('Y-m-d') : date('Y-m-d');
@endphp

@section('title', $isEdit ? "Edit Pengajuan Pembayaran #{$editPengajuan->pengajuan_id} - ERP PT Mirasa" : 'Bayar Tagihan Hutang (Bukti Kas Keluar) - ERP PT Mirasa')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/keuangan/bayar/bayar-create.css') }}?v={{ file_exists(public_path('css/keuangan/bayar/bayar-create.css')) ? filemtime(public_path('css/keuangan/bayar/bayar-create.css')) : time() }}">
@endpush

@section('content')
<div class="bayar-form-container">
    {{-- Breadcrumb --}}
    <nav class="bayar-breadcrumb" aria-label="Breadcrumb">
        <a href="{{ route('keuangan.bayar.index') }}">Bayar Hutang Supplier</a>
        <span class="bayar-breadcrumb-sep">/</span>
        <span class="bayar-breadcrumb-current">{{ $isEdit ? "Edit Pengajuan #{$editPengajuan->pengajuan_id}" : 'Pembayaran Baru' }}</span>
    </nav>

    {{-- Header Workstation --}}
    <div class="erp-form-header-row">
        <div class="erp-header-title-group">
            <div class="erp-page-title-wrap">
                <a href="{{ route('keuangan.bayar.index', $isEdit ? ['tab' => 'riwayat'] : []) }}"
                   class="erp-back-link"
                   aria-label="Kembali ke daftar pembayaran hutang">
                    <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                    </svg>
                </a>
                <h1 class="erp-page-title">{{ $isEdit ? 'Edit Pengajuan Pembayaran' : 'Bayar Hutang Supplier' }}</h1>
                <span class="erp-pill-badge">{{ $isEdit ? "PENGAJUAN #{$editPengajuan->pengajuan_id}" : 'Pelunasan Hutang' }}</span>
                <span class="erp-pill-badge erp-pill-code">{{ $isEdit ? 'MENUNGGU' : 'BKK AP' }}</span>
            </div>
        </div>
    </div>

{{-- Server & Client Validation Error Banners --}}
@if (isset($errors) && $errors->any())
    <div role="alert" class="bayar-alert-banner">
        <div class="bayar-alert-heading">
            <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
            </svg>
            <span>Mohon periksa kembali isian formulir:</span>
        </div>
        <ul class="bayar-alert-list">
            @foreach ($errors->all() as $err)
                <li>{{ $err }}</li>
            @endforeach
        </ul>
    </div>
@endif

@if (session('error'))
    <div role="alert" class="bayar-alert-banner">
        <div class="bayar-alert-heading">
            <span>{{ session('error') }}</span>
        </div>
    </div>
@endif

<div id="clientErrorBanner" role="alert" class="bayar-alert-banner" style="display: none;">
    <div class="bayar-alert-heading">
        <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
        </svg>
        <span id="clientErrorText">Periksa kembali data pembayaran.</span>
    </div>
</div>

@php
    $initialSuppId = old('supplier_id', $supplierId);
    if (!$initialSuppId) {
        foreach ($suppliers as $s) {
            if (isset($unpaidCounts[$s->supplier_id]) && $unpaidCounts[$s->supplier_id]->count_tagihan > 0) {
                $initialSuppId = $s->supplier_id;
                break;
            }
        }
    }
    $initialSuppData = $initialSuppId && isset($unpaidCounts[$initialSuppId]) ? $unpaidCounts[$initialSuppId] : null;
    $initialSuppModel = $initialSuppId ? $suppliers->firstWhere('supplier_id', $initialSuppId) : null;
@endphp

<form action="{{ $isEdit ? route('keuangan.bayar.pengajuan.update', $editPengajuan->pengajuan_id) : route('keuangan.bayar.store') }}" method="POST" id="formBayarHutang" enctype="multipart/form-data" autocomplete="off" novalidate>
    @csrf
    @if ($isEdit)
        @method('PUT')
    @endif

    <input type="hidden" name="supplier_id" id="selectedSupplierId" value="{{ $initialSuppId }}">

    <div class="split-screen-bayar-container">
        {{-- PANEL KIRI: DAFTAR SUPPLIER BERHUTANG --}}
        <div class="supp-directory-panel">
            <div class="supp-directory-header">
                <div class="supp-header-title">
                    <h3>
                        <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                        </svg>
                        <span>Rekanan Berhutang</span>
                    </h3>
                    <span class="supp-count-badge" id="badgeSuppTotal">
                        {{ count($unpaidCounts) }} Rekanan
                    </span>
                </div>
                <input type="text"
                       id="searchSupplierInput"
                       class="supp-search-input"
                       placeholder="Cari nama supplier...">
            </div>

            <div class="supp-items-scroll" id="supplierListContainer">
                @forelse ($suppliers as $supp)
                    @php
                        $uData = $unpaidCounts[$supp->supplier_id] ?? null;
                        if (!$uData || $uData->count_tagihan <= 0) continue;

                        $countTagihan = $uData->count_tagihan;
                        $totalSisa = (float) $uData->total_sisa;
                        $minTempo = $uData->min_tempo ?? null;

                        $tempoText = '-';
                        if ($minTempo) {
                            $days = (int) round(now()->diffInDays(\Carbon\Carbon::parse($minTempo), false));
                            if ($days < 0) {
                                $tempoText = 'Lewat ' . abs($days) . ' hr';
                            } elseif ($days <= 7) {
                                $tempoText = $days . ' hr lagi';
                            } else {
                                $tempoText = $days . ' hr';
                            }
                        }
                        $isActive = ($initialSuppId == $supp->supplier_id);
                    @endphp
                    <div class="supplier-master-item {{ $isActive ? 'active' : '' }}"
                         data-supplier-id="{{ $supp->supplier_id }}"
                         data-name="{{ $supp->supplier_nm }}"
                         data-kontak="{{ $supp->kontak_no ?? '' }}"
                         data-count="{{ $countTagihan }}"
                         data-total="{{ $totalSisa }}">
                        <div class="supp-item-top">
                            <span class="supp-item-name" title="{{ $supp->supplier_nm }}">
                                {{ $supp->supplier_nm }}
                            </span>
                            <span class="supp-tagihan-pill">
                                {{ $countTagihan }} Faktur
                            </span>
                        </div>
                        <div class="supp-item-bottom">
                            <span class="supp-item-nominal">
                                Rp {{ number_format($totalSisa, 0, ',', '.') }}
                            </span>
                            <span class="supp-item-tempo">
                                {{ $tempoText }}
                            </span>
                        </div>
                    </div>
                @empty
                    <div class="supp-empty-msg">
                        Tidak ada supplier yang memiliki tagihan belum lunas.
                    </div>
                @endforelse

                <div id="suppEmptySearch" class="supp-empty-msg is-hidden">
                    Supplier tidak ditemukan.
                </div>
            </div>
        </div>

        {{-- PANEL KANAN: DETAIL FAKTUR & EKSEKUSI BKK --}}
        <div class="bayar-detail-panel">
            {{-- KARTU 1: HEADER BANNER REKANAN & PARAMETER BKK --}}
            <div class="detail-header-card">
                <div class="detail-supplier-banner">
                    <div class="banner-left">
                        <svg width="20" height="20" fill="none" stroke="#475569" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                        </svg>
                        <div>
                            <div class="banner-title" id="bannerSupplierName">
                                {{ $initialSuppModel->supplier_nm ?? 'Pilih Rekanan Supplier' }}
                            </div>
                            <div class="banner-sub" id="bannerTagihanSub">
                                {{ $initialSuppData ? $initialSuppData->count_tagihan . ' Faktur Belum Lunas' : 'Pilih supplier di panel kiri untuk memuat tagihan' }}
                            </div>
                        </div>
                    </div>

                    <div class="banner-right">
                        <span class="banner-debt-label">Total Kewajiban:</span>
                        <span class="banner-debt-val" id="bannerTotalDebt">
                            Rp {{ number_format($initialSuppData->total_sisa ?? 0, 0, ',', '.') }}
                        </span>
                    </div>
                </div>

                {{-- Form Parameter BKK (2 Baris x 3 Kolom Rapi) --}}
                <div class="mini-form-grid">
                    <div class="fast-control-group">
                        <label for="kasBankSelect" class="fast-control-label">
                            <span>Rekening Kas / Bank <span class="req-star">*</span></span>
                            <span id="fastSaldoBadge" class="fast-saldo-badge">-</span>
                        </label>
                        <select name="kas_bank_id" id="kasBankSelect" class="fast-control-select" required>
                            <option value="">-- Pilih Rekening Kas / Bank --</option>
                            @foreach ($kasBanks as $kb)
                                <option value="{{ $kb->kas_bank_id }}"
                                        data-saldo="{{ $kb->saldo_berjalan }}"
                                        data-tipe="{{ $kb->tipe_akun ?? '' }}"
                                        data-nama="{{ $kb->nama_akun }}"
                                        {{ old('kas_bank_id', $isEdit ? $editPengajuan->kas_bank_id : '') == $kb->kas_bank_id ? 'selected' : '' }}>
                                    {{ $kb->nama_akun }} (Rp {{ number_format($kb->saldo_berjalan, 0, ',', '.') }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="fast-control-group">
                        <label for="tglBayarInput" class="fast-control-label">
                            <span>Tanggal Bayar <span class="req-star">*</span></span>
                        </label>
                        <input id="tglBayarInput"
                               type="date"
                               name="tgl_bayar"
                               value="{{ old('tgl_bayar', $editTglBayar) }}"
                               class="fast-control-input"
                               required>
                    </div>

                    <div class="fast-control-group">
                        <label for="metodeBayarSelect" class="fast-control-label">
                            <span>Metode Bayar <span class="req-star">*</span></span>
                        </label>
                        <select id="metodeBayarSelect" name="metode_bayar" class="fast-control-select" required>
                            @php
                                $selectedMetode = old('metode_bayar', $editPayload['metode_bayar'] ?? 'TRANSFER');
                            @endphp
                            <option value="TRANSFER" {{ $selectedMetode == 'TRANSFER' ? 'selected' : '' }}>Transfer Bank</option>
                            <option value="CASH" {{ $selectedMetode == 'CASH' ? 'selected' : '' }}>Tunai (Kas Pabrik)</option>
                            <option value="GIRO" {{ $selectedMetode == 'GIRO' ? 'selected' : '' }}>Giro</option>
                            <option value="CEK" {{ $selectedMetode == 'CEK' ? 'selected' : '' }}>Cek Bank</option>
                        </select>
                    </div>

                    <div class="fast-control-group">
                        <label for="penerimaNamaInput" class="fast-control-label">
                            <span>Nama Penerima</span>
                        </label>
                        <input id="penerimaNamaInput"
                               type="text"
                               name="penerima_nama"
                               value="{{ old('penerima_nama', $editPayload['penerima_nama'] ?? ($initialSuppModel->kontak_no ?? '')) }}"
                               class="fast-control-input"
                               placeholder="Nama penerima / PIC supplier">
                    </div>

                    <div class="fast-control-group">
                        <label for="noReferensiBankInput" class="fast-control-label">
                            <span>No. Referensi Bank / Giro <span id="refRequiredStar" class="req-star">*</span></span>
                        </label>
                        <input id="noReferensiBankInput"
                               type="text"
                               name="no_referensi_bank"
                               value="{{ old('no_referensi_bank', $editPayload['no_referensi_bank'] ?? '') }}"
                               class="fast-control-input"
                               placeholder="No. bukti transfer / giro">
                    </div>

                    <div class="fast-control-group">
                        <label for="catatanInput" class="fast-control-label">
                            <span>Catatan</span>
                        </label>
                        <input id="catatanInput"
                               type="text"
                               name="catatan"
                               value="{{ old('catatan', $editPayload['catatan'] ?? '') }}"
                               class="fast-control-input"
                               placeholder="Keterangan tambahan BKK">
                    </div>
                </div>
            </div>

            {{-- KARTU 2: TABEL FAKTUR SUPPLIER TERPILIH (AJAX LOADED) --}}
            <div class="detail-table-card">
                <div class="detail-table-toolbar">
                    <div class="table-toolbar-left">
                        <span class="table-toolbar-title">
                            Faktur Siap Bayar
                        </span>
                        <input type="text"
                               id="searchInvoiceInput"
                               class="table-search-box"
                               placeholder="Cari No. Faktur / AP...">
                    </div>

                    <div class="table-toolbar-right">
                        <button type="button" class="btn-fast-tool" onclick="selectAllVisibleInvoices()">
                            Bayar Penuh Semua
                        </button>
                        <button type="button" class="btn-fast-tool" onclick="clearAllInvoices()">
                            Batal Pilih
                        </button>
                    </div>
                </div>

                <div class="detail-table-scroll">
                    <table class="fast-table" id="tableInvoices">
                        <thead>
                            <tr>
                                <th class="col-chk">
                                    <input type="checkbox" id="checkAllHead" class="fast-row-chk" title="Pilih Semua Faktur">
                                </th>
                                <th class="col-ap">No. AP &amp; Tipe</th>
                                <th class="col-faktur">No. Faktur Fisik</th>
                                <th class="col-tgl">Tgl Faktur</th>
                                <th class="col-tempo">Jatuh Tempo</th>
                                <th class="col-sisa">Sisa Tagihan</th>
                                <th class="col-nominal">Nominal Bayar (BKK)</th>
                            </tr>
                        </thead>
                        <tbody id="invoiceTableBody">
                            <tr>
                                <td colspan="7" class="table-empty-cell">
                                    Pilih supplier di panel kiri untuk memuat daftar tagihan hutang.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- PANEL PENYESUAIAN AKUNTANSI & BUKTI TRANSFER (OPSIONAL) --}}
            @php
                $valBiayaAdmin = old('biaya_admin_bank', $editPayload['biaya_admin_bank'] ?? 0);
                $valPotongan = old('potongan_pelunasan', $editPayload['potongan_pelunasan'] ?? 0);
                $valPembulatan = old('selisih_pembulatan', $editPayload['selisih_pembulatan'] ?? 0);
                $hasApAdj = (float) $valBiayaAdmin != 0
                    || (float) $valPotongan != 0
                    || (float) $valPembulatan != 0
                    || !empty($editPayload['lampiran_bukti']);
            @endphp
            <details class="adj-panel" id="adjPanelAp" {{ $hasApAdj ? 'open' : '' }}>
                <summary class="adj-panel-summary">
                    <span class="adj-panel-summary-left">
                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4"/>
                        </svg>
                        <span>Penyesuaian &amp; Bukti Transfer (Opsional)</span>
                    </span>
                    <svg class="adj-panel-chevron" width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                    </svg>
                </summary>
                <div class="adj-panel-body">
                    <div class="adj-field">
                        <label for="inputBiayaAdmin" class="adj-label">Biaya Admin Bank (Rp)</label>
                        <input type="number" step="0.01" min="0" name="biaya_admin_bank" id="inputBiayaAdmin" class="adj-input adj-calc-input" value="{{ $valBiayaAdmin }}" placeholder="0">
                    </div>
                    <div class="adj-field">
                        <label for="inputPotongan" class="adj-label">Potongan Pelunasan (Rp)</label>
                        <input type="number" step="0.01" min="0" name="potongan_pelunasan" id="inputPotongan" class="adj-input adj-calc-input" value="{{ $valPotongan }}" placeholder="0">
                    </div>
                    <div class="adj-field">
                        <label for="inputPembulatan" class="adj-label">Selisih Pembulatan (Rp)</label>
                        <input type="number" step="0.01" name="selisih_pembulatan" id="inputPembulatan" class="adj-input adj-calc-input" value="{{ $valPembulatan }}" placeholder="0">
                    </div>
                    <div class="adj-field">
                        <label for="inputLampiranBukti" class="adj-label">Bukti Transfer (JPG/PNG/PDF, max 2MB)</label>
                        <input type="file" name="lampiran_bukti" id="inputLampiranBukti" class="adj-input adj-file-input" accept=".jpg,.jpeg,.png,.pdf">
                        @if ($isEdit && !empty($editPayload['lampiran_bukti']))
                            <div style="font-size: 0.72rem; color: #64748b; margin-top: 4px;">
                                Lampiran saat ini tersimpan. Upload file baru untuk mengganti.
                            </div>
                        @endif
                    </div>
                </div>
            </details>

            {{-- KARTU 3: BOTTOM SUMMARY & ACTION BAR --}}
            <div class="detail-bottom-bar">
                <div class="fast-summary-strip">
                    <div class="fast-sum-item">
                        <span class="fast-sum-label">Faktur Dipilih</span>
                        <span class="fast-sum-val" id="summaryCountInvoices">0 Faktur</span>
                    </div>

                    <div class="fast-sum-item">
                        <span class="fast-sum-label">Pelunasan Faktur</span>
                        <span class="fast-sum-val" id="summaryTotalFaktur">Rp 0</span>
                    </div>

                    <div class="fast-sum-item">
                        <span class="fast-sum-label">Total Kas Keluar Riil</span>
                        <span class="fast-sum-val highlight-primary" id="summaryTotalBayar">Rp 0</span>
                    </div>

                    <div class="fast-sum-item">
                        <span class="fast-sum-label">Saldo Kas (Awal &rarr; Sisa)</span>
                        <div class="saldo-preview-row">
                            <span class="saldo-preview-awal" id="previewSaldoTersedia">Rp 0</span>
                            <span class="saldo-preview-arrow">&rarr;</span>
                            <span class="fast-sum-val saldo-preview-akhir" id="previewSaldoSesudah">Rp 0</span>
                        </div>
                    </div>

                    <div id="boxSaldoWarning" class="saldo-warning-box" style="display: none;">
                        Saldo Kas Defisit / Kurang!
                    </div>
                </div>

                <div class="fast-actions-group">
                    <a href="{{ route('keuangan.bayar.index', $isEdit ? ['tab' => 'riwayat'] : []) }}" class="btn-bayar-cancel">
                        Batal
                    </a>
                    <button type="submit" id="btnSubmitBayar" class="btn-fast-submit">
                        <span>{{ $isEdit ? 'Simpan Perubahan Pengajuan' : 'Simpan & Terbitkan BKK' }}</span>
                    </button>
                </div>
            </div>
        </div>
    </div>
</form>
</div>
@endsection

@push('scripts')
<script>
    window.appConfig = {
        hutangSupplierUrlTemplate: '{{ route("keuangan.bayar.hutang_supplier", ["supplierId" => "__ID__"]) }}',
        selectedSupplierId: @json($initialSuppId),
        preselectedHutangId: @json($selectedHutang?->hutang_id),
        editPengajuanId: @json($isEdit ? $editPengajuan->pengajuan_id : null),
        prefillAllocations: @json($isEdit ? ($editPayload['allocations'] ?? []) : [])
    };
</script>
<script src="{{ asset('js/keuangan/bayar/bayar-create.js') }}?v={{ file_exists(public_path('js/keuangan/bayar/bayar-create.js')) ? filemtime(public_path('js/keuangan/bayar/bayar-create.js')) : time() }}"></script>
@endpush
