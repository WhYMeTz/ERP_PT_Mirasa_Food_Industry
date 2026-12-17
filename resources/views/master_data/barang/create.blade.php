@extends('layouts.app')

@section('title', 'Tambah Barang Baru - ERP PT Mirasa')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/master/barang/barang-form.css') }}?v={{ filemtime(public_path('css/master/barang/barang-form.css')) }}">
@endpush

@section('content')
<div class="brg-full-container">
    <nav class="brg-breadcrumb" aria-label="Breadcrumb">
        <a href="{{ route('master.barang.index') }}">Master Data</a>
        <span class="breadcrumb-separator">/</span>
        <a href="{{ route('master.barang.index') }}">Daftar Barang</a>
        <span class="breadcrumb-separator">/</span>
        <span class="breadcrumb-current">Tambah Baru</span>
    </nav>

    <div class="brg-header-bar">
        <div class="brg-header-info">
            <div class="brg-header-title">
                <a href="{{ route('master.barang.index') }}"
                   class="brg-back-link"
                   aria-label="Kembali ke daftar barang">
                    <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                    </svg>
                </a>
                <h1>Tambah Barang Baru</h1>
                <span class="brg-pill-badge">Katalog Barang</span>
            </div>
        </div>

        <div class="brg-header-actions">
            <a href="{{ route('master.barang.index') }}" class="btn-header-secondary">
                <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 10h16M4 14h16M4 18h16"/>
                </svg>
                <span>Daftar Barang</span>
            </a>
        </div>
    </div>

    <form id="formBarang" action="{{ route('master.barang.store') }}" method="POST" novalidate>
        @csrf

        <div class="brg-card">
            <div class="brg-card-header">
                <h2 class="brg-card-title">Identitas &amp; Spesifikasi Barang</h2>
                <span class="brg-card-meta">Kolom bertanda * wajib diisi</span>
            </div>

            <div class="brg-card-body">
                <div class="brg-form-group">
                    <div class="brg-label-row">
                        <label for="barang_cd" class="brg-form-label">Kode Barang <span class="brg-required">*</span></label>
                        <button type="button"
                                id="btnAutoGenerateCode"
                                class="brg-btn-inline"
                                data-target="barang_cd"
                                title="Generate ulang nomor urut otomatis">
                            <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                            </svg>
                            <span>Auto Generate</span>
                        </button>
                    </div>
                    <input type="text"
                           id="barang_cd"
                           name="barang_cd"
                           value="{{ old('barang_cd', $nextBarangCode ?? '') }}"
                           class="brg-form-control brg-mono-input @error('barang_cd') is-invalid @enderror"
                           placeholder="Contoh: BBL00G-BP1 atau BB-SK001"
                           required>
                    <div class="field-error-text @error('barang_cd') is-visible @enderror" data-error-for="barang_cd">@error('barang_cd'){{ $message }}@enderror</div>
                    <small class="brg-form-hint">Kode otomatis terisi nomor urut rumpun berikutnya, dan tetap bisa diubah manual.</small>
                </div>

                <div class="brg-form-grid">
                    <div class="brg-form-group">
                        <label for="barang_nm" class="brg-form-label">Nama Barang <span class="brg-required">*</span></label>
                        <input type="text"
                               id="barang_nm"
                               name="barang_nm"
                               value="{{ old('barang_nm') }}"
                               data-auto-code="1"
                               class="brg-form-control @error('barang_nm') is-invalid @enderror"
                               placeholder="Contoh: Bumbu Jagung Bakar"
                               required>
                        <div class="field-error-text @error('barang_nm') is-visible @enderror" data-error-for="barang_nm">@error('barang_nm'){{ $message }}@enderror</div>
                    </div>

                    <div class="brg-form-group">
                        <label for="jenis_barang_id" class="brg-form-label">Jenis Barang <span class="brg-required">*</span></label>
                        <select id="jenis_barang_id"
                                name="jenis_barang_id"
                                data-auto-code="1"
                                class="brg-form-control @error('jenis_barang_id') is-invalid @enderror"
                                required>
                            <option value="">-- Pilih Jenis Barang --</option>
                            @foreach($jenisBarangList as $jenis)
                                <option value="{{ $jenis->jenis_barang_id }}" data-cd="{{ $jenis->jenis_barang_cd }}" {{ old('jenis_barang_id') == $jenis->jenis_barang_id ? 'selected' : '' }}>
                                    {{ $jenis->jenis_barang_nm }} ({{ $jenis->jenis_barang_cd }})
                                </option>
                            @endforeach
                        </select>
                        <div class="field-error-text @error('jenis_barang_id') is-visible @enderror" data-error-for="jenis_barang_id">@error('jenis_barang_id'){{ $message }}@enderror</div>
                    </div>
                </div>

                <div class="brg-section-box" id="grp_kategori_output" style="display: none;">
                    <div class="brg-label-row">
                        <label for="kategori_output_cd" class="brg-form-label">Kategori Output Produksi (Grup Hasil Olahan)</label>
                        <span class="brg-tag-chip">Khusus Olahan WIP / FG</span>
                    </div>
                    <select id="kategori_output_cd"
                            name="kategori_output_cd"
                            class="brg-form-control @error('kategori_output_cd') is-invalid @enderror">
                        <option value="">-- Bukan Output Produksi / Barang Umum --</option>
                        @foreach($kategoriOutputList as $kCd => $kNm)
                            <option value="{{ $kCd }}" {{ old('kategori_output_cd') == $kCd ? 'selected' : '' }}>
                                {{ $kNm }}
                            </option>
                        @endforeach
                    </select>
                    <div class="field-error-text @error('kategori_output_cd') is-visible @enderror" data-error-for="kategori_output_cd">@error('kategori_output_cd'){{ $message }}@enderror</div>
                    <small class="brg-form-hint">Menentukan grup dropdown saat input hasil penggorengan curah di modul Produksi Pabrik.</small>
                </div>

                <hr class="brg-divider">

                <div class="brg-form-grid" style="margin-bottom: 1.125rem;">
                    <div class="brg-form-group">
                        <label for="satuan_dasar_id" class="brg-form-label">Satuan Dasar (Terkecil) <span class="brg-required">*</span></label>
                        <select id="satuan_dasar_id"
                                name="satuan_dasar_id"
                                class="brg-form-control @error('satuan_dasar_id') is-invalid @enderror"
                                required>
                            <option value="">-- Pilih Satuan Dasar --</option>
                            @foreach($satuanList as $satuan)
                                <option value="{{ $satuan->satuan_id }}" {{ old('satuan_dasar_id') == $satuan->satuan_id ? 'selected' : '' }}>
                                    {{ $satuan->satuan_nm }} ({{ $satuan->satuan_cd }})
                                </option>
                            @endforeach
                        </select>
                        <div class="field-error-text @error('satuan_dasar_id') is-visible @enderror" data-error-for="satuan_dasar_id">@error('satuan_dasar_id'){{ $message }}@enderror</div>
                    </div>

                    <div class="brg-form-group">
                        <label for="satuan_besar_id" class="brg-form-label">Satuan Besar (Kemasan/Beli)</label>
                        <select id="satuan_besar_id"
                                name="satuan_besar_id"
                                class="brg-form-control @error('satuan_besar_id') is-invalid @enderror">
                            <option value="">-- Tidak Ada / Sama --</option>
                            @foreach($satuanList as $satuan)
                                <option value="{{ $satuan->satuan_id }}" {{ old('satuan_besar_id') == $satuan->satuan_id ? 'selected' : '' }}>
                                    {{ $satuan->satuan_nm }} ({{ $satuan->satuan_cd }})
                                </option>
                            @endforeach
                        </select>
                        <div class="field-error-text @error('satuan_besar_id') is-visible @enderror" data-error-for="satuan_besar_id">@error('satuan_besar_id'){{ $message }}@enderror</div>
                    </div>
                </div>

                <div class="brg-form-grid-3">
                    <div class="brg-form-group">
                        <label for="konversi_qty" class="brg-form-label">Nilai Konversi Qty <span class="brg-required">*</span></label>
                        <input type="number"
                               step="0.0001"
                               min="1"
                               id="konversi_qty"
                               name="konversi_qty"
                               value="{{ old('konversi_qty', '1.0000') }}"
                               class="brg-form-control tabular-nums @error('konversi_qty') is-invalid @enderror"
                               required>
                        <div class="field-error-text @error('konversi_qty') is-visible @enderror" data-error-for="konversi_qty">@error('konversi_qty'){{ $message }}@enderror</div>
                        <small class="brg-form-hint">Contoh: 1 Sak = 50.0000 KG. Jika sama, isi 1.0000.</small>
                    </div>

                    <div class="brg-form-group">
                        <label for="batas_minimum_qty" class="brg-form-label">Batas Minimum Stok</label>
                        <input type="number"
                               step="0.0001"
                               min="0"
                               id="batas_minimum_qty"
                               name="batas_minimum_qty"
                               value="{{ old('batas_minimum_qty', '0.0000') }}"
                               class="brg-form-control tabular-nums @error('batas_minimum_qty') is-invalid @enderror">
                        <div class="field-error-text @error('batas_minimum_qty') is-visible @enderror" data-error-for="batas_minimum_qty">@error('batas_minimum_qty'){{ $message }}@enderror</div>
                    </div>

                    <div class="brg-form-group">
                        <label for="harga_beli_standar" class="brg-form-label">Harga Beli Standar (Rp)</label>
                        <input type="number"
                               step="0.01"
                               min="0"
                               id="harga_beli_standar"
                               name="harga_beli_standar"
                               value="{{ old('harga_beli_standar', '0') }}"
                               class="brg-form-control tabular-nums @error('harga_beli_standar') is-invalid @enderror">
                        <div class="field-error-text @error('harga_beli_standar') is-visible @enderror" data-error-for="harga_beli_standar">@error('harga_beli_standar'){{ $message }}@enderror</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="brg-bottom-bar">
            <div class="brg-bottom-meta">Pastikan kode dan satuan dasar sudah sesuai sebelum menyimpan.</div>
            <div class="brg-bottom-actions">
                <a href="{{ route('master.barang.index') }}" class="btn-dock-cancel">Batal</a>
                <button type="submit" id="btnSubmitBarang" class="btn-dock-submit">
                    <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                    </svg>
                    <span>Simpan Barang</span>
                </button>
            </div>
        </div>
    </form>
</div>

@push('scripts')
    <script src="{{ asset('js/master/barang/barang-form.js') }}?v={{ filemtime(public_path('js/master/barang/barang-form.js')) }}"></script>
@endpush
@endsection
