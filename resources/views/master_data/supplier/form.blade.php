@extends('layouts.app')

@section('title', $isEdit ? ('Edit Supplier ' . $supplier->supplier_cd . ' - ERP PT Mirasa') : 'Tambah Supplier Baru - ERP PT Mirasa')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/master/supplier/supplier-form.css') }}?v={{ file_exists(public_path('css/master/supplier/supplier-form.css')) ? filemtime(public_path('css/master/supplier/supplier-form.css')) : time() }}">
@endpush

@section('content')
@php
    $formAction = $isEdit ? route('master.supplier.update', $supplier->supplier_id) : route('master.supplier.store');
    $backUrl = $isEdit ? route('master.supplier.show', $supplier->supplier_id) : route('master.supplier.index');
    $selectedJenisId = old('jenis_supplier_id', $supplier->jenis_supplier_id);
    $isActiveChecked = (bool) old('active_st', $supplier->active_st ?? true);
@endphp

<div class="sup-form-container">
    {{-- 1. BREADCRUMB --}}
    <nav class="sup-breadcrumb" aria-label="Breadcrumb">
        <a href="{{ route('master.supplier.index') }}">Master Supplier</a>
        <span class="breadcrumb-separator">/</span>
        @if ($isEdit)
            <a href="{{ route('master.supplier.show', $supplier->supplier_id) }}">{{ $supplier->supplier_cd }}</a>
            <span class="breadcrumb-separator">/</span>
            <span class="breadcrumb-current">Edit</span>
        @else
            <span class="breadcrumb-current">Tambah</span>
        @endif
    </nav>

    {{-- 2. HEADER BAR --}}
    <div class="sup-form-header">
        <div class="sup-form-title-wrap">
            <a href="{{ $backUrl }}" class="erp-back-link" aria-label="Kembali">
                <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                </svg>
            </a>
            <h1>{{ $isEdit ? 'Edit Data Supplier' : 'Tambah Supplier Baru' }}</h1>
            <span class="sup-pill-badge">Master Pengadaan</span>
            <span class="sup-pill-badge sup-pill-code">{{ $isEdit ? $supplier->supplier_cd : ($nextSupplierCode ?? 'SUP-NEW') }}</span>
        </div>

        <div class="sup-form-header-actions">
            <a href="{{ $backUrl }}" class="btn-form-outline">Batal</a>
            <button type="submit" form="formSupplier" id="btnSubmitSupplier" class="btn-form-dark">
                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M5 13l4 4L19 7"/>
                </svg>
                <span>{{ $isEdit ? 'Simpan Perubahan' : 'Simpan Supplier' }}</span>
            </button>
        </div>
    </div>

    {{-- 3. VALIDATION BANNERS --}}
    @if ($errors->any())
        <div class="sup-error-banner" role="alert">
            <div class="sup-error-title">Periksa kembali data yang diinput:</div>
            <ul class="sup-error-list">
                @foreach ($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div id="supClientErrorBanner" class="sup-error-banner is-hidden" role="alert">
        <div class="sup-error-title">Periksa kembali data berikut sebelum menyimpan:</div>
        <ul id="supClientErrorList" class="sup-error-list"></ul>
    </div>

    {{-- 4. FORM BODY --}}
    <form id="formSupplier" action="{{ $formAction }}" method="POST" novalidate>
        @csrf
        @if ($isEdit)
            @method('PUT')
        @endif

        <div class="sup-form-grid">
            {{-- CARD 1: IDENTITAS & KLASIFIKASI --}}
            <div class="sup-card">
                <div class="sup-card-header">
                    <h2 class="sup-card-title">Identitas &amp; Klasifikasi</h2>
                    <span class="sup-card-step">Bagian 1</span>
                </div>

                <div class="sup-card-body">
                    <div class="sup-field">
                        <label for="supplier_nm" class="sup-label">
                            <span>Nama Supplier / Mitra <span class="sup-required">*</span></span>
                        </label>
                        <input type="text"
                               id="supplier_nm"
                               name="supplier_nm"
                               value="{{ old('supplier_nm', $supplier->supplier_nm) }}"
                               maxlength="150"
                               placeholder="Contoh: PT Sawit Murni Nusantara"
                               class="sup-input @error('supplier_nm') is-invalid @enderror"
                               required>
                        @error('supplier_nm')
                            <span class="sup-field-error">{{ $message }}</span>
                        @enderror
                        <span class="sup-field-hint">Nama perusahaan atau petani mitra. Sistem menolak nama ganda untuk mencegah double entry.</span>
                    </div>

                    <div class="sup-field-row-2">
                        <div class="sup-field">
                            <label for="supplier_cd" class="sup-label">
                                <span>Kode Supplier <span class="sup-required">*</span></span>
                            </label>
                            <div class="sup-input-group">
                                <input type="text"
                                       id="supplier_cd"
                                       name="supplier_cd"
                                       value="{{ old('supplier_cd', $isEdit ? $supplier->supplier_cd : ($nextSupplierCode ?? '')) }}"
                                       maxlength="50"
                                       placeholder="SUP-SMN"
                                       class="sup-input sup-input-mono @error('supplier_cd') is-invalid @enderror"
                                       required>
                                @if (!$isEdit)
                                    <button type="button" id="btnRegenerateSupplierCode" class="btn-inline-action" title="Generate ulang kode otomatis">
                                        Otomatis
                                    </button>
                                @endif
                            </div>
                            @error('supplier_cd')
                                <span class="sup-field-error">{{ $message }}</span>
                            @enderror
                            <span class="sup-field-hint">Unik, tanpa spasi dan tanpa karakter garis miring (/).</span>
                        </div>

                        <div class="sup-field">
                            <label for="kota_nm" class="sup-label">Kota / Kabupaten</label>
                            <input type="text"
                                   id="kota_nm"
                                   name="kota_nm"
                                   value="{{ old('kota_nm', $supplier->kota_nm) }}"
                                   maxlength="100"
                                   placeholder="Contoh: Surabaya"
                                   class="sup-input @error('kota_nm') is-invalid @enderror">
                            @error('kota_nm')
                                <span class="sup-field-error">{{ $message }}</span>
                            @enderror
                        </div>
                    </div>

                    <div class="sup-field">
                        <label for="jenis_supplier_id" class="sup-label">
                            <span>Jenis Supplier</span>
                        </label>
                        <div class="sup-input-group">
                            <select id="jenis_supplier_id"
                                    name="jenis_supplier_id"
                                    class="sup-select @error('jenis_supplier_id') is-invalid @enderror">
                                <option value="">-- Pilih Jenis Supplier --</option>
                                @foreach ($jenisSupplierList as $jenis)
                                    <option value="{{ $jenis->jenis_supplier_id }}"
                                            data-kode="{{ $jenis->jenis_supplier_cd }}"
                                            {{ (string) $selectedJenisId === (string) $jenis->jenis_supplier_id ? 'selected' : '' }}>
                                        {{ $jenis->jenis_supplier_nm }} ({{ $jenis->jenis_supplier_cd }})
                                    </option>
                                @endforeach
                            </select>
                            @if (Auth::user()?->canCreateMasterSupplier() || Auth::user()?->canEditMasterSupplier())
                                <button type="button" id="btnToggleJenisBox" class="btn-inline-action">
                                    + Jenis Baru
                                </button>
                            @endif
                        </div>
                        @error('jenis_supplier_id')
                            <span class="sup-field-error">{{ $message }}</span>
                        @enderror

                        @if (Auth::user()?->canCreateMasterSupplier() || Auth::user()?->canEditMasterSupplier())
                            <div id="supJenisBox" class="sup-jenis-box is-hidden">
                                <div class="sup-field-row-2">
                                    <input type="text" id="new_jenis_cd" class="sup-input sup-input-mono" maxlength="50" placeholder="Kode (mis. KIMIA)">
                                    <input type="text" id="new_jenis_nm" class="sup-input" maxlength="100" placeholder="Nama (mis. Bahan Kimia)">
                                </div>
                                <div class="sup-jenis-box-actions">
                                    <button type="button" id="btnSaveJenisSupplier" class="btn-jenis-save">Simpan Jenis</button>
                                    <button type="button" id="btnCancelJenisSupplier" class="btn-jenis-cancel">Batal</button>
                                </div>
                                <span id="new_jenis_error" class="sup-field-error"></span>
                            </div>
                        @endif
                    </div>

                    <div class="sup-field">
                        <label for="alamat_txt" class="sup-label">Alamat Lengkap</label>
                        <textarea id="alamat_txt"
                                  name="alamat_txt"
                                  rows="3"
                                  placeholder="Alamat kantor, gudang, atau lokasi pengiriman supplier"
                                  class="sup-textarea @error('alamat_txt') is-invalid @enderror">{{ old('alamat_txt', $supplier->alamat_txt) }}</textarea>
                        @error('alamat_txt')
                            <span class="sup-field-error">{{ $message }}</span>
                        @enderror
                    </div>

                    @if ($isEdit)
                        <div class="sup-field">
                            <input type="hidden" name="active_st" value="0">
                            <div class="sup-status-switch">
                                <input type="checkbox"
                                       id="active_st"
                                       name="active_st"
                                       value="1"
                                       {{ $isActiveChecked ? 'checked' : '' }}>
                                <label for="active_st">Supplier Aktif (tersedia di PO &amp; Penerimaan Barang)</label>
                            </div>
                        </div>
                    @endif
                </div>
            </div>

            {{-- CARD 2: KONTAK, PAJAK & BANK / TOP --}}
            <div class="sup-card">
                <div class="sup-card-header">
                    <h2 class="sup-card-title">Kontak, Pajak &amp; Bank / TOP</h2>
                    <span class="sup-card-step">Bagian 2</span>
                </div>

                <div class="sup-card-body">
                    <div class="sup-field-row-2">
                        <div class="sup-field">
                            <label for="cp_nm" class="sup-label">Nama PIC / Contact Person</label>
                            <input type="text"
                                   id="cp_nm"
                                   name="cp_nm"
                                   value="{{ old('cp_nm', $supplier->cp_nm) }}"
                                   maxlength="100"
                                   placeholder="Contoh: Budi Santoso"
                                   class="sup-input @error('cp_nm') is-invalid @enderror">
                            @error('cp_nm')
                                <span class="sup-field-error">{{ $message }}</span>
                            @enderror
                        </div>

                        <div class="sup-field">
                            <label for="kontak_no" class="sup-label">Nomor Telepon / WhatsApp</label>
                            <input type="text"
                                   id="kontak_no"
                                   name="kontak_no"
                                   value="{{ old('kontak_no', $supplier->kontak_no) }}"
                                   maxlength="50"
                                   placeholder="08xxxxxxxxxx"
                                   class="sup-input @error('kontak_no') is-invalid @enderror">
                            @error('kontak_no')
                                <span class="sup-field-error">{{ $message }}</span>
                            @enderror
                        </div>
                    </div>

                    <div class="sup-field-row-2">
                        <div class="sup-field">
                            <label for="email" class="sup-label">Email Supplier</label>
                            <input type="email"
                                   id="email"
                                   name="email"
                                   value="{{ old('email', $supplier->email) }}"
                                   maxlength="150"
                                   placeholder="sales@supplier.co.id"
                                   class="sup-input @error('email') is-invalid @enderror">
                            @error('email')
                                <span class="sup-field-error">{{ $message }}</span>
                            @enderror
                            <span class="sup-field-hint">Digunakan untuk pengiriman dokumen PO via email.</span>
                        </div>

                        <div class="sup-field">
                            <label for="npwp_no" class="sup-label">Nomor NPWP</label>
                            <input type="text"
                                   id="npwp_no"
                                   name="npwp_no"
                                   value="{{ old('npwp_no', $supplier->npwp_no) }}"
                                   maxlength="30"
                                   placeholder="XX.XXX.XXX.X-XXX.XXX"
                                   class="sup-input @error('npwp_no') is-invalid @enderror">
                            @error('npwp_no')
                                <span class="sup-field-error">{{ $message }}</span>
                            @enderror
                        </div>
                    </div>

                    <div class="sup-field-row-2">
                        <div class="sup-field">
                            <label for="bank_nm" class="sup-label">Nama Bank</label>
                            <input type="text"
                                   id="bank_nm"
                                   name="bank_nm"
                                   value="{{ old('bank_nm', $supplier->bank_nm) }}"
                                   maxlength="50"
                                   placeholder="Contoh: BCA / Mandiri / BRI"
                                   class="sup-input @error('bank_nm') is-invalid @enderror">
                            @error('bank_nm')
                                <span class="sup-field-error">{{ $message }}</span>
                            @enderror
                        </div>

                        <div class="sup-field">
                            <label for="rekening_no" class="sup-label">Nomor Rekening</label>
                            <input type="text"
                                   id="rekening_no"
                                   name="rekening_no"
                                   value="{{ old('rekening_no', $supplier->rekening_no) }}"
                                   maxlength="40"
                                   placeholder="Nomor rekening pembayaran"
                                   class="sup-input @error('rekening_no') is-invalid @enderror">
                            @error('rekening_no')
                                <span class="sup-field-error">{{ $message }}</span>
                            @enderror
                        </div>
                    </div>

                    <div class="sup-field">
                        <label for="top_hari" class="sup-label">Term of Payment (TOP) - Hari</label>
                        <input type="number"
                               id="top_hari"
                               name="top_hari"
                               value="{{ old('top_hari', $supplier->top_hari ?? 14) }}"
                               min="0"
                               max="365"
                               step="1"
                               class="sup-input @error('top_hari') is-invalid @enderror">
                        @error('top_hari')
                            <span class="sup-field-error">{{ $message }}</span>
                        @enderror
                        <span class="sup-field-hint">Isi 0 untuk pembayaran tunai (COD), atau 1&ndash;365 hari untuk tempo kredit.</span>
                    </div>
                </div>
            </div>
        </div>

        <div class="sup-form-footer">
            <div class="sup-form-footer-note">
                Kolom bertanda <span class="sup-required">*</span> wajib diisi.
            </div>
            <div class="sup-form-footer-actions">
                <a href="{{ $backUrl }}" class="btn-form-outline">Batal</a>
                <button type="submit" id="btnSubmitSupplierFooter" class="btn-form-dark">
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M5 13l4 4L19 7"/>
                    </svg>
                    <span>{{ $isEdit ? 'Simpan Perubahan' : 'Simpan Supplier' }}</span>
                </button>
            </div>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
    window.supplierFormConfig = {
        isEdit: @json((bool) $isEdit),
        generateCodeUrl: "{{ url('ajax/generate-code') }}",
        storeJenisUrl: "{{ url('master-supplier/jenis') }}",
        csrfToken: "{{ csrf_token() }}"
    };
</script>
<script src="{{ asset('js/master/supplier/supplier-form.js') }}?v={{ file_exists(public_path('js/master/supplier/supplier-form.js')) ? filemtime(public_path('js/master/supplier/supplier-form.js')) : time() }}"></script>
@endpush
