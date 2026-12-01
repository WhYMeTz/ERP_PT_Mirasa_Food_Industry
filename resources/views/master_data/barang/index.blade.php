@extends('layouts.app')

@section('title', 'Master Data Barang - ERP PT Mirasa')

@section('content')
@push('styles')
    <link rel="stylesheet" href="{{ asset('css/master/barang/barang-index.css') }}">
@endpush
<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; flex-wrap: wrap; gap: 1rem;">
    <div>
        <h1 style="font-size: 1.5rem; font-weight: 700; color: #0f172a;">Master Data Barang</h1>
        <p style="color: #64748b; font-size: 0.875rem; margin-top: 0.25rem;">Kelola data katalog bahan baku, barang dalam proses, dan produk jadi.</p>
    </div>
    <div style="display: flex; gap: 0.5rem; align-items: center; flex-wrap: wrap;">
        <a href="{{ route('master.barang.export.pdf') }}" target="_blank" class="btn btn-secondary" style="background: #ffffff; border: 1.5px solid #e11d48; color: #e11d48; font-size: 0.85rem; font-weight: 700; padding: 0.55rem 0.95rem; box-shadow: 0 1px 2px rgba(0,0,0,0.03); display: inline-flex; align-items: center; gap: 0.35rem;" title="Buka & Cetak Katalog Dokumen PDF Resmi">
            <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
            <span>📄 Cetak PDF</span>
        </a>
        <a href="{{ route('master.barang.export') }}" class="btn btn-secondary" style="background: #ffffff; border: 1.5px solid #cbd5e1; color: #334155; font-size: 0.85rem; font-weight: 600; padding: 0.55rem 0.95rem; box-shadow: 0 1px 2px rgba(0,0,0,0.03);">
            📊 Eksport Excel
        </a>
        @if (Auth::user()?->canCreateMasterBarang())
            <button type="button" onclick="openModal('modalImportBarang')" class="btn btn-secondary" style="background: #ffffff; border: 1.5px solid #0284c7; color: #0284c7; font-size: 0.85rem; font-weight: 700; padding: 0.55rem 0.95rem; box-shadow: 0 1px 2px rgba(0,0,0,0.03);">
                📥 Import Excel
            </button>
            <button type="button" onclick="openModal('modalTambahBarang')" class="btn btn-primary" style="font-size: 0.85rem; padding: 0.55rem 1rem;">
                <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                Tambah Barang Baru
            </button>
        @endif
    </div>
</div>

@if(session('success'))
    <div style="background: #ecfdf5; border: 1.5px solid #a7f3d0; border-radius: 8px; padding: 0.85rem 1.25rem; color: #065f46; margin-bottom: 1.25rem; font-size: 0.875rem; font-weight: 600; display: flex; align-items: center; gap: 0.5rem;">
        <span>{{ session('success') }}</span>
    </div>
@endif

@if(session('error'))
    <div style="background: #fef2f2; border: 1.5px solid #fecaca; border-radius: 8px; padding: 0.85rem 1.25rem; color: #991b1b; margin-bottom: 1.25rem; font-size: 0.875rem; font-weight: 600; display: flex; align-items: center; gap: 0.5rem;">
        <span>⚠️ {{ session('error') }}</span>
    </div>
@endif

<div class="card">
    <div class="card-header" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.75rem; padding: 0.85rem 1.25rem;">
        <form action="{{ route('master.barang.index') }}" method="GET" style="display: flex; gap: 0.5rem; align-items: center; flex-wrap: wrap; flex: 1; max-width: 650px;">
            <input type="text" name="search" value="{{ $search ?? '' }}" placeholder="Cari kode atau nama barang..." class="form-control" style="padding: 0.45rem 0.75rem; min-width: 200px; flex: 1; height: 38px;">
            
            <select name="jenis_barang_id" class="form-control" style="padding: 0.45rem 0.75rem; width: 230px; height: 38px; font-weight: 600; color: #0f172a;" onchange="this.form.submit()">
                <option value="">-- Semua Jenis Barang --</option>
                @foreach($jenisBarangList as $j)
                    <option value="{{ $j->jenis_barang_id }}" {{ (string)request('jenis_barang_id') === (string)$j->jenis_barang_id ? 'selected' : '' }}>
                        {{ $j->jenis_barang_nm }} ({{ $j->jenis_barang_cd }})
                    </option>
                @endforeach
            </select>

            <button type="submit" class="btn btn-secondary" style="height: 38px; padding: 0 0.95rem; font-weight: 600;">Cari</button>

            @if(!empty($search) || !empty(request('jenis_barang_id')))
                <a href="{{ route('master.barang.index') }}" class="btn btn-secondary" style="height: 38px; display: inline-flex; align-items: center; padding: 0 0.75rem; color: #ef4444; border-color: #fecaca; background: #fef2f2; font-weight: 600;" title="Reset Filter">
                    &times; Reset
                </a>
            @endif
        </form>
        <span style="color: #64748b; font-size: 0.875rem; white-space: nowrap;">Total Data: <strong style="color: #0f172a;">{{ $barangs->total() }}</strong></span>
    </div>

    <div style="overflow-x: auto;">
        <table>
            <thead>
                <tr>
                    <th style="width: 50px;">No</th>
                    <th>Kode Barang</th>
                    <th>Nama Barang</th>
                    <th>Jenis</th>
                    <th>Satuan Dasar</th>
                    <th style="text-align: right;">Stok Minimum (Qty)</th>
                    <th style="text-align: right;">Harga Standar</th>
                    <th style="width: 130px; text-align: right;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($barangs as $index => $item)
                    <tr>
                        <td>{{ $barangs->firstItem() + $index }}</td>
                        <td><strong style="color: #0284c7; font-family: monospace;">{{ $item->barang_cd }}</strong></td>
                        <td style="font-weight: 600; color: #0f172a;">
                            {{ $item->barang_nm }}
                        </td>
                        <td>
                            <span class="badge" style="background: #f1f5f9; color: #475569; font-weight: 600;">
                                {{ $item->jenisBarang->jenis_barang_nm ?? ($item->jenisBarang->jenis_barang_cd ?? '-') }}
                            </span>
                        </td>
                        <td>{{ $item->satuanDasar->satuan_nm ?? '-' }} ({{ $item->satuanDasar->satuan_cd ?? '-' }})</td>
                        <td style="text-align: right; font-weight: 600; color: {{ (float) $item->batas_minimum_qty > 0 ? '#b45309' : '#94a3b8' }};">
                            {{ number_format((float) $item->batas_minimum_qty, 2, ',', '.') }}
                            <small style="font-size: 0.75rem; color: #64748b; font-weight: normal;">{{ $item->satuanDasar->satuan_cd ?? '' }}</small>
                        </td>
                        <td style="text-align: right; font-weight: 600; color: #0f172a;">
                            Rp {{ number_format((float) $item->harga_beli_standar, 2, ',', '.') }}
                        </td>
                        <td style="text-align: right; position: relative;">
                            <button type="button" class="btn-action-trigger" onclick="toggleSmartActionDropdown(this, event, 'dropdown-barang-{{ $item->barang_id }}')">
                                <span>Aksi</span>
                                <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                            </button>
                            <div id="dropdown-barang-{{ $item->barang_id }}" class="action-dropdown-menu">
                                {{-- Aksi 1: Cek Stok Gudang --}}
                                <a href="{{ route('gudang.stok.index', ['search' => $item->barang_nm]) }}" class="action-dropdown-item">
                                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                                    <span>Cek Stok Gudang</span>
                                </a>

                                {{-- Aksi 2: Kartu Stok (Ledger) --}}
                                <a href="{{ route('gudang.stok.ledger', ['barang_id' => $item->barang_id]) }}" class="action-dropdown-item">
                                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>
                                    <span>Lihat Kartu Stok</span>
                                </a>

                                @if (Auth::user()?->canEditMasterBarang() || Auth::user()?->canDeleteMasterBarang())
                                    <div class="action-dropdown-divider"></div>
                                @endif

                                @if (Auth::user()?->canEditMasterBarang())
                                    <button type="button" 
                                        class="action-dropdown-item" 
                                        onclick="closeAllActionDropdowns(); editBarang(
                                            {{ $item->barang_id }},
                                            '{{ addslashes($item->barang_cd) }}',
                                            '{{ addslashes($item->barang_nm) }}',
                                            {{ $item->jenis_barang_id }},
                                            {{ $item->satuan_dasar_id }},
                                            '{{ $item->satuan_besar_id ?? '' }}',
                                            '{{ number_format($item->konversi_qty, 4, '.', '') }}',
                                            '{{ number_format($item->batas_minimum_qty ?? 0, 4, '.', '') }}',
                                            '{{ number_format($item->harga_beli_standar ?? 0, 2, '.', '') }}',
                                            '{{ number_format($item->harga_jual ?? 0, 2, '.', '') }}',
                                            '{{ number_format($item->harga_jual_idm_alfa ?? 0, 2, '.', '') }}',
                                            '{{ number_format($item->harga_jual_alfamidi ?? 0, 2, '.', '') }}',
                                            '{{ number_format($item->harga_jual_ifm_smg ?? 0, 2, '.', '') }}',
                                            '{{ number_format($item->harga_jual_ifm_ckl ?? 0, 2, '.', '') }}',
                                            '{{ $item->kategori_output_cd ?? '' }}'
                                        )">
                                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                        <span>Edit Data Barang</span>
                                    </button>
                                @endif

                                @if (Auth::user()?->canDeleteMasterBarang())
                                    <button type="button" 
                                        class="action-dropdown-item danger-item" 
                                        onclick="closeAllActionDropdowns(); openDeleteBarangModal({{ $item->barang_id }}, '{{ addslashes($item->barang_cd) }}', '{{ addslashes($item->barang_nm) }}')">
                                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                        <span>Hapus / Nonaktifkan</span>
                                    </button>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" style="text-align: center; padding: 3rem 1rem; color: #94a3b8;">
                            Belum ada data master barang. Klik tombol <strong>"Tambah Barang Baru"</strong> di atas.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($barangs->hasPages())
        <div style="padding: 1rem 1.5rem; border-top: 1px solid #f1f5f9;">
            {{ $barangs->withQueryString()->links() }}
        </div>
    @endif
</div>

{{-- MODAL TAMBAH BARANG --}}
<div id="modalTambahBarang" class="modal-backdrop">
    <div class="modal-dialog">
        <div class="modal-header">
            <h2 class="modal-title">Tambah Barang Baru</h2>
            <button type="button" class="modal-close" onclick="closeModal('modalTambahBarang')">&times;</button>
        </div>
        <form action="{{ route('master.barang.store') }}" method="POST">
            @csrf
            <div class="modal-body">
                <div class="form-group">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.375rem;">
                        <label for="create_barang_cd" class="form-label" style="margin-bottom: 0;">Kode Barang <span style="color:#ef4444;">*</span></label>
                        <button type="button" class="btn btn-secondary btn-sm" data-target="create_barang_cd" onclick="const sel = document.getElementById('create_jenis_barang_id'); const opt = sel.options[sel.selectedIndex]; fetchNextCode('barang', 'create_barang_cd', {jenis: opt?.dataset?.cd || '', name: document.getElementById('create_barang_nm')?.value || ''})" style="padding: 0.2rem 0.6rem; font-size: 0.75rem;" title="Generate Ulang Nomor Urut Otomatis">
                            ↺ Auto Generate
                        </button>
                    </div>
                    <input type="text" id="create_barang_cd" name="barang_cd" value="{{ $nextBarangCode ?? '' }}" class="form-control" placeholder="Contoh: BBL00G-BP1 atau BB-SK001" required>
                    <small style="color: #64748b; font-size: 0.75rem; display: block; margin-top: 0.25rem;">Kode otomatis terisi nomor urut rumpun berikutnya (Bumbu, Karton, Lakban, dll), dan tetap bisa diubah manual.</small>
                </div>

                <div class="form-group">
                    <label for="create_barang_nm" class="form-label">Nama Barang <span style="color:#ef4444;">*</span></label>
                    <input type="text" id="create_barang_nm" name="barang_nm" class="form-control" placeholder="Contoh: Bumbu Jagung Bakar" oninput="const opt = document.getElementById('create_jenis_barang_id').options[document.getElementById('create_jenis_barang_id').selectedIndex]; debounceCodeFromName('barang', 'create_barang_nm', 'create_barang_cd', {jenis: opt?.dataset?.cd || ''})" required>
                </div>

                <div class="form-group">
                    <label for="create_jenis_barang_id" class="form-label">Jenis Barang <span style="color:#ef4444;">*</span></label>
                    <select id="create_jenis_barang_id" name="jenis_barang_id" class="form-control" onchange="toggleKategoriOutputVisibility(this, 'grp_create_kategori_output', 'create_kategori_output_cd'); const opt = this.options[this.selectedIndex]; fetchNextCode('barang', 'create_barang_cd', {jenis: opt.dataset.cd || '', name: document.getElementById('create_barang_nm')?.value || ''})" required>
                        <option value="">-- Pilih Jenis Barang --</option>
                        @foreach($jenisBarangList as $jenis)
                            <option value="{{ $jenis->jenis_barang_id }}" data-cd="{{ $jenis->jenis_barang_cd }}">{{ $jenis->jenis_barang_nm }} ({{ $jenis->jenis_barang_cd }})</option>
                        @endforeach
                    </select>
                </div>

                <div class="form-group" id="grp_create_kategori_output" style="display: none; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 6px; padding: 0.75rem;">
                    <label for="create_kategori_output_cd" class="form-label" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.35rem;">
                        <span style="font-weight: 700; color: #0f172a;">Kategori Output Produksi</span>
                        <span style="font-size: 0.725rem; color: #64748b; font-weight: normal;">Khusus Olahan WIP / FG</span>
                    </label>
                    <select id="create_kategori_output_cd" name="kategori_output_cd" class="form-control">
                        <option value="">-- Bukan Output Produksi / Umum --</option>
                        @foreach(\App\Models\MasterData\MstBarang::KATEGORI_OUTPUT_LIST as $kCd => $kNm)
                            <option value="{{ $kCd }}">{{ $kNm }}</option>
                        @endforeach
                    </select>
                    <small style="color: #64748b; font-size: 0.75rem; display: block; margin-top: 0.25rem;">
                        Menentukan grup dropdown saat input hasil penggorengan curah di modul Produksi Pabrik.
                    </small>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                    <div class="form-group">
                        <label for="create_satuan_dasar_id" class="form-label">Satuan Dasar (Kecil) <span style="color:#ef4444;">*</span></label>
                        <select id="create_satuan_dasar_id" name="satuan_dasar_id" class="form-control" required>
                            <option value="">-- Pilih Satuan Dasar --</option>
                            @foreach($satuanList as $satuan)
                                <option value="{{ $satuan->satuan_id }}">{{ $satuan->satuan_nm }} ({{ $satuan->satuan_cd }})</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="create_satuan_besar_id" class="form-label">Satuan Besar (Kemasan)</label>
                        <select id="create_satuan_besar_id" name="satuan_besar_id" class="form-control">
                            <option value="">-- Tidak Ada / Sama --</option>
                            @foreach($satuanList as $satuan)
                                <option value="{{ $satuan->satuan_id }}">{{ $satuan->satuan_nm }} ({{ $satuan->satuan_cd }})</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                    <div class="form-group">
                        <label for="create_batas_minimum_qty" class="form-label">Batas Minimum (Safety Stock)</label>
                        <input type="number" step="0.0001" min="0" id="create_batas_minimum_qty" name="batas_minimum_qty" value="0.0000" class="form-control">
                        <small style="color: #64748b; font-size: 0.725rem;">Peringatan jika stok fisik berada di bawah batas ini.</small>
                    </div>

                    <div class="form-group">
                        <label for="create_harga_beli_standar" class="form-label">Harga Beli Standar (Rp)</label>
                        <input type="number" step="0.01" min="0" id="create_harga_beli_standar" name="harga_beli_standar" value="0" class="form-control">
                        <small style="color: #64748b; font-size: 0.725rem;">Otomatis mengisi harga pada form PO / Penerimaan.</small>
                    </div>
                </div>

                <div class="form-group" style="margin-bottom: 0;">
                    <label for="create_konversi_qty" class="form-label">Nilai Konversi Qty <span style="color:#ef4444;">*</span></label>
                    <input type="number" step="0.0001" min="1" id="create_konversi_qty" name="konversi_qty" value="1.0000" class="form-control" required>
                    <span style="font-size: 0.775rem; color: #64748b; margin-top: 0.25rem; display: block;">Contoh: 1 Sak = 50.0000 KG. Jika tidak ada kemasan besar, isi 1.0000.</span>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModal('modalTambahBarang')">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan Barang</button>
            </div>
        </form>
    </div>
</div>

{{-- MODAL EDIT BARANG --}}
<div id="modalEditBarang" class="modal-backdrop">
    <div class="modal-dialog">
        <div class="modal-header">
            <h2 class="modal-title">Edit Data Barang</h2>
            <button type="button" class="modal-close" onclick="closeModal('modalEditBarang')">&times;</button>
        </div>
        <form id="formEditBarang" method="POST">
            @csrf
            @method('PUT')
            <input type="hidden" name="barang_id" id="edit_barang_id">
            <div class="modal-body">
                <div class="form-group">
                    <label for="edit_barang_cd" class="form-label">Kode Barang <span style="color:#ef4444;">*</span></label>
                    <input type="text" id="edit_barang_cd" name="barang_cd" class="form-control" required>
                </div>

                <div class="form-group">
                    <label for="edit_barang_nm" class="form-label">Nama Barang <span style="color:#ef4444;">*</span></label>
                    <input type="text" id="edit_barang_nm" name="barang_nm" class="form-control" required>
                </div>

                <div class="form-group">
                    <label for="edit_jenis_barang_id" class="form-label">Jenis Barang <span style="color:#ef4444;">*</span></label>
                    <select id="edit_jenis_barang_id" name="jenis_barang_id" class="form-control" onchange="toggleKategoriOutputVisibility(this, 'grp_edit_kategori_output', 'edit_kategori_output_cd');" required>
                        <option value="">-- Pilih Jenis Barang --</option>
                        @foreach($jenisBarangList as $jenis)
                            <option value="{{ $jenis->jenis_barang_id }}" data-cd="{{ $jenis->jenis_barang_cd }}">{{ $jenis->jenis_barang_nm }} ({{ $jenis->jenis_barang_cd }})</option>
                        @endforeach
                    </select>
                </div>

                <div class="form-group" id="grp_edit_kategori_output" style="display: none; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 6px; padding: 0.75rem;">
                    <label for="edit_kategori_output_cd" class="form-label" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.35rem;">
                        <span style="font-weight: 700; color: #0f172a;">Kategori Output Produksi</span>
                        <span style="font-size: 0.725rem; color: #64748b; font-weight: normal;">Khusus Olahan WIP / FG</span>
                    </label>
                    <select id="edit_kategori_output_cd" name="kategori_output_cd" class="form-control">
                        <option value="">-- Bukan Output Produksi / Umum --</option>
                        @foreach(\App\Models\MasterData\MstBarang::KATEGORI_OUTPUT_LIST as $kCd => $kNm)
                            <option value="{{ $kCd }}">{{ $kNm }}</option>
                        @endforeach
                    </select>
                    <small style="color: #64748b; font-size: 0.75rem; display: block; margin-top: 0.25rem;">
                        Menentukan grup dropdown saat input hasil penggorengan curah di modul Produksi Pabrik.
                    </small>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                    <div class="form-group">
                        <label for="edit_satuan_dasar_id" class="form-label">Satuan Dasar (Kecil) <span style="color:#ef4444;">*</span></label>
                        <select id="edit_satuan_dasar_id" name="satuan_dasar_id" class="form-control" required>
                            <option value="">-- Pilih Satuan Dasar --</option>
                            @foreach($satuanList as $satuan)
                                <option value="{{ $satuan->satuan_id }}">{{ $satuan->satuan_nm }} ({{ $satuan->satuan_cd }})</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="edit_satuan_besar_id" class="form-label">Satuan Besar (Kemasan)</label>
                        <select id="edit_satuan_besar_id" name="satuan_besar_id" class="form-control">
                            <option value="">-- Tidak Ada / Sama --</option>
                            @foreach($satuanList as $satuan)
                                <option value="{{ $satuan->satuan_id }}">{{ $satuan->satuan_nm }} ({{ $satuan->satuan_cd }})</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                    <div class="form-group">
                        <label for="edit_batas_minimum_qty" class="form-label">Batas Minimum (Safety Stock)</label>
                        <input type="number" step="0.0001" min="0" id="edit_batas_minimum_qty" name="batas_minimum_qty" class="form-control">
                    </div>

                    <div class="form-group">
                        <label for="edit_harga_beli_standar" class="form-label">Harga Beli Standar (Rp)</label>
                        <input type="number" step="0.01" min="0" id="edit_harga_beli_standar" name="harga_beli_standar" class="form-control">
                    </div>
                </div>

                <div class="form-group" style="margin-bottom: 0;">
                    <label for="edit_konversi_qty" class="form-label">Nilai Konversi Qty <span style="color:#ef4444;">*</span></label>
                    <input type="number" step="0.0001" min="1" id="edit_konversi_qty" name="konversi_qty" class="form-control" required>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModal('modalEditBarang')">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>

{{-- MODAL IMPORT MASTER BARANG DARI EXCEL --}}
<div id="modalImportBarang" class="modal-backdrop">
    <div class="modal-dialog" style="max-width: 540px;">
        <div class="modal-header">
            <h3 class="modal-title" style="display: flex; align-items: center; gap: 0.5rem;">
                <span>📥 Impor Master Barang dari Excel</span>
            </h3>
            <button type="button" class="modal-close" onclick="closeModal('modalImportBarang')">&times;</button>
        </div>
        <form action="{{ route('master.barang.import') }}" method="POST" enctype="multipart/form-data">
            @csrf
            <div class="modal-body">
                <div style="background: #f0f9ff; border: 1.5px solid #bae6fd; border-radius: 8px; padding: 0.85rem 1rem; margin-bottom: 1.25rem;">
                    <strong style="color: #0369a1; font-size: 0.85rem; display: block; margin-bottom: 0.25rem;">
                        💡 Petunjuk Pengisian File:
                    </strong>
                    <ul style="margin: 0; padding-left: 1.25rem; font-size: 0.8rem; color: #334155; line-height: 1.5;">
                        <li>Gunakan template resmi sistem agar format kolom terbaca akurat.</li>
                        <li><strong>Kode Barang</strong> boleh dikosongkan (sistem akan otomatis membuat kode).</li>
                        <li>Jika Kode Barang sudah terdaftar, data akan <strong>diperbarui otomatis (UPSERT)</strong>.</li>
                        <li>Format file yang didukung: <strong>.xlsx, .xls, .csv</strong> (maks. 10MB).</li>
                    </ul>
                    <div style="margin-top: 0.75rem; padding-top: 0.5rem; border-top: 1px dashed #7dd3fc;">
                        <a href="{{ route('master.barang.template') }}" class="btn btn-secondary btn-sm" style="background: #ffffff; border: 1px solid #0284c7; color: #0284c7; font-weight: 700; text-decoration: none;">
                            📥 Unduh Template Excel (.xlsx)
                        </a>
                    </div>
                </div>

                <div class="form-group" style="margin-bottom: 0;">
                    <label for="excel_file" class="form-label" style="font-weight: 700;">
                        Pilih File Excel / CSV <span style="color: #ef4444;">*</span>
                    </label>
                    <input type="file" id="excel_file" name="excel_file" accept=".xlsx,.xls,.csv" class="form-control" style="padding: 0.5rem;" required>
                    <small style="color: #64748b; font-size: 0.75rem; margin-top: 0.25rem; display: block;">
                        Pastikan data berada di sheet pertama dan dimulai dari baris ke-4 sesuai template.
                    </small>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModal('modalImportBarang')">Batal</button>
                <button type="submit" class="btn btn-primary" style="font-weight: 700;">
                    🚀 Mulai Impor Data
                </button>
            </div>
        </form>
    </div>
</div>

{{-- MODAL KONFIRMASI HAPUS/NONAKTIFKAN BARANG --}}
<div id="modalDeleteBarang" class="modal-backdrop">
    <div class="modal-dialog" style="max-width: 440px;">
        <div class="modal-header" style="background: #fef2f2; border-bottom: 1px solid #fecaca;">
            <h3 class="modal-title" style="color: #991b1b; display: flex; align-items: center; gap: 0.5rem; font-size: 1rem;">
                <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                <span>Konfirmasi Nonaktifkan Barang</span>
            </h3>
            <button type="button" class="modal-close" onclick="closeModal('modalDeleteBarang')">&times;</button>
        </div>
        <form id="formDeleteBarang" method="POST" action="">
            @csrf
            @method('DELETE')
            <div class="modal-body" style="padding: 1.25rem;">
                <p style="font-size: 0.875rem; color: #334155; margin-bottom: 0.75rem;">
                    Apakah Anda yakin ingin menonaktifkan master barang berikut?
                </p>
                <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 6px; padding: 0.75rem; margin-bottom: 0.75rem;">
                    <div style="font-family: monospace; font-weight: 700; color: #0284c7; font-size: 0.85rem;" id="deleteBarangCd"></div>
                    <div style="font-weight: 700; color: #0f172a; font-size: 0.95rem; margin-top: 0.2rem;" id="deleteBarangNm"></div>
                </div>
                <small style="color: #dc2626; font-size: 0.75rem; display: block; line-height: 1.4;">
                    ⚠️ Barang yang dinonaktifkan tidak akan muncul lagi pada pencarian input transaksi baru (PO &amp; Penerimaan).
                </small>
            </div>
            <div class="modal-footer" style="padding: 0.75rem 1.25rem; background: #fafafa; border-top: 1px solid #e2e8f0; display: flex; justify-content: flex-end; gap: 0.5rem;">
                <button type="button" class="btn btn-secondary btn-sm" onclick="closeModal('modalDeleteBarang')">Batal</button>
                <button type="submit" class="btn btn-danger btn-sm" style="background: #dc2626; color: #fff; font-weight: 700;">
                    Ya, Nonaktifkan Barang
                </button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
    window.masterBarangBaseUrl = "{{ url('master-barang') }}";
</script>
<script src="{{ asset('js/master/barang/barang-index.js') }}"></script>
@endpush
@endsection
