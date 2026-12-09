@extends('layouts.app')

@section('title', 'Master Data Supplier - ERP PT Mirasa')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/master/supplier/supplier-index.css') }}">
@endpush

@section('content')
<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; flex-wrap: wrap; gap: 1rem;">
    <div>
        <h1 style="font-size: 1.5rem; font-weight: 700; color: #0f172a;">Master Data Supplier</h1>
        <p style="color: #64748b; font-size: 0.875rem; margin-top: 0.25rem;">Kelola data pemasok singkong, minyak, bumbu, kemasan, sparepart, dan ekspedisi.</p>
    </div>
    <div style="display: flex; align-items: center; justify-content: flex-end; flex-wrap: wrap; gap: 0.5rem;">
        @include('master_data.supplier.partials.import-export')
        @if (Auth::user()?->canCreateMasterSupplier())
            <button type="button" onclick="openModal('modalTambahSupplier')" class="btn btn-primary">
                <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                Tambah Supplier Baru
            </button>
        @endif
    </div>
</div>

<div class="card">
    <div class="card-header">
        <form action="{{ route('master.supplier.index') }}" method="GET" style="display: flex; gap: 0.5rem; flex-wrap: wrap;">
            <input type="text" name="search" value="{{ $search ?? '' }}" placeholder="Cari kode, nama, atau kontak..." class="form-control" style="width: 260px;">
            <select name="jenis" class="form-control" style="width: auto;" onchange="this.form.submit()">
                <option value="">Semua Jenis</option>
                @foreach ($jenisSupplierList as $o)
                    <option value="{{ $o->jenis_supplier_id }}" @selected((string) request('jenis') === (string) $o->jenis_supplier_id)>{{ $o->jenis_supplier_nm }}</option>
                @endforeach
            </select>
            <select name="kota" class="form-control" style="width: auto;" onchange="this.form.submit()">
                <option value="">Semua Kota</option>
                @foreach ($kotaList as $o)
                    <option value="{{ $o }}" @selected((string) request('kota') === (string) $o)>{{ $o }}</option>
                @endforeach
            </select>
            <select name="top" class="form-control" style="width: auto;" onchange="this.form.submit()">
                <option value="">Semua TOP</option>
                @foreach ($topList as $o)
                    <option value="{{ $o }}" @selected((string) request('top') === (string) $o)>{{ $o }} Hari</option>
                @endforeach
            </select>
            <button type="submit" class="btn btn-secondary">Cari</button>
            @if (request()->anyFilled(['search', 'jenis', 'kota', 'top']))
                <a href="{{ route('master.supplier.index') }}" class="btn btn-secondary" title="Reset Filter">&times;</a>
            @endif
        </form>
        <span style="color: #64748b; font-size: 0.875rem;">Total Data: <strong>{{ $suppliers->total() }}</strong></span>
    </div>

    <div style="overflow-x: auto;">
        <table>
            <thead>
                <tr>
                    <th style="width: 50px;">No</th>
                    <th>Kode Supplier</th>
                    <th>Nama Supplier</th>
                    <th>Jenis Supplier</th>
                    <th>Kontak / Telp</th>
                    <th>Email Resmi</th>
                    <th>Tempo (TOP)</th>
                    <th>Alamat</th>
                    <th>Kota</th>
                    <th style="width: 130px; text-align: center;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($suppliers as $index => $item)
                    <tr>
                        <td>{{ $suppliers->firstItem() + $index }}</td>
                        <td><strong style="color: #0284c7; font-size: 1rem;">{{ $item->supplier_cd }}</strong></td>
                        <td style="font-weight: 600;">{{ $item->supplier_nm }}</td>
                        <td>
                            @if ($item->jenisSupplier)
                                <span class="badge badge-info">{{ $item->jenisSupplier->jenis_supplier_nm }}</span>
                            @else
                                <span class="badge" style="background:#f1f5f9; color:#64748b;">Umum / Belum Diatur</span>
                            @endif
                        </td>
                        <td>{{ $item->kontak_no ?? '-' }}</td>
                        <td>
                            @if ($item->email)
                                <a href="mailto:{{ $item->email }}" style="color: #0284c7; text-decoration: none; font-weight: 600; display: inline-flex; align-items: center; gap: 4px;">
                                    <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                                    <span>{{ $item->email }}</span>
                                </a>
                            @else
                                <span style="color: #94a3b8; font-size: 0.8125rem;">-</span>
                            @endif
                        </td>
                        <td>
                            <span class="badge" style="background: #f0fdf4; color: #166534; font-weight: 700; border: 1px solid #bbf7d0; font-size: 0.78rem;">
                                ⏱️ {{ $item->top_hari ?? 14 }} Hari
                            </span>
                        </td>
                        <td>{{ $item->alamat_txt ?? '-' }}</td>
                        <td>{{ $item->kota_nm ?? '-' }}</td>
                        <td style="text-align: center; vertical-align: middle;">
                            @if (Auth::user()?->canEditMasterSupplier() || Auth::user()?->canDeleteMasterSupplier())
                                <button type="button" 
                                    class="btn-action-trigger" 
                                    onclick="toggleSmartActionDropdown(this, event, 'action-menu-{{ $item->supplier_id }}')">
                                    <span>Aksi</span>
                                    <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                                </button>

                                <div id="action-menu-{{ $item->supplier_id }}" class="action-dropdown-menu">
                                    @if (Auth::user()?->canEditMasterSupplier())
                                        <button type="button" 
                                            class="action-dropdown-item" 
                                            data-cp_nm="{{ $item->cp_nm }}"
                                            data-npwp_no="{{ $item->npwp_no }}"
                                            data-bank_nm="{{ $item->bank_nm }}"
                                            data-rekening_no="{{ $item->rekening_no }}"
                                            data-kota_nm="{{ $item->kota_nm }}"
                                            onclick="closeAllActionDropdowns(); editSupplier({{ $item->supplier_id }}, '{{ addslashes($item->supplier_cd) }}', '{{ addslashes($item->supplier_nm) }}', '{{ $item->jenis_supplier_id ?? '' }}', '{{ addslashes($item->kontak_no ?? '') }}', '{{ addslashes($item->email ?? '') }}', '{{ addslashes($item->alamat_txt ?? '') }}', {{ $item->top_hari ?? 14 }}); fillSupplierExtra(this)">
                                            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                            <span>Edit Data Supplier</span>
                                        </button>
                                    @endif

                                    @if (Auth::user()?->canEditMasterSupplier() && Auth::user()?->canDeleteMasterSupplier())
                                        <div class="action-dropdown-divider"></div>
                                    @endif

                                    @if (Auth::user()?->canDeleteMasterSupplier())
                                        <button type="button" 
                                            class="action-dropdown-item danger-item" 
                                            onclick="closeAllActionDropdowns(); openDeleteSupplierModal({{ $item->supplier_id }}, '{{ addslashes($item->supplier_cd) }}', '{{ addslashes($item->supplier_nm) }}')">
                                            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                            <span>Hapus / Nonaktifkan</span>
                                        </button>
                                    @endif
                                </div>
                            @else
                                <span style="font-size: 0.75rem; color: #94a3b8;">-</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="10" style="text-align: center; padding: 3rem 1rem; color: #94a3b8;">
                            Belum ada data supplier. Klik tombol <strong>"Tambah Supplier Baru"</strong> di atas.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($suppliers->hasPages())
        <div style="padding: 1rem 1.5rem; border-top: 1px solid #f1f5f9;">
            {{ $suppliers->withQueryString()->links() }}
        </div>
    @endif
</div>

{{-- MODALS --}}
@include('master_data.supplier.partials.modal-create')
@include('master_data.supplier.partials.modal-edit')
@include('master_data.supplier.partials.modal-delete')
@include('master_data.supplier.partials.modal-import')

@push('scripts')
<script>
    window.masterSupplierConfig = {
        baseUrl: "{{ url('master-supplier') }}",
        csrfToken: "{{ csrf_token() }}"
    };
</script>
<script>
    // Simpan jenis supplier baru tanpa reload, agar isian form tidak hilang
    async function saveJenisSupplier(pre) {
        const el = (name) => document.getElementById(pre + '_jenis_' + name);
        el('error').textContent = '';

        try {
            const response = await fetch(window.masterSupplierConfig.baseUrl + '/jenis', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': window.masterSupplierConfig.csrfToken
                },
                body: JSON.stringify({
                    jenis_supplier_cd: el('cd').value.trim().toUpperCase(),
                    jenis_supplier_nm: el('nm').value.trim()
                })
            });
            const result = await response.json();

            if (!response.ok) {
                el('error').textContent = result.errors ? Object.values(result.errors).flat().join(' ') : result.message;
                return;
            }

            const jenis = result.data;
            ['create', 'edit'].forEach(function (key) {
                const option = new Option(jenis.jenis_supplier_nm + ' (' + jenis.jenis_supplier_cd + ')', jenis.jenis_supplier_id);
                option.dataset.cd = jenis.jenis_supplier_cd;
                document.getElementById(key + '_jenis_supplier_id').add(option);
            });

            const select = document.getElementById(pre + '_jenis_supplier_id');
            select.value = jenis.jenis_supplier_id;
            select.dispatchEvent(new Event('change'));

            el('cd').value = '';
            el('nm').value = '';
            el('box').hidden = true;
        } catch (error) {
            el('error').textContent = 'Gagal menyimpan. Periksa koneksi atau route, lalu coba lagi.';
        }
    }

    // Mengisi field tambahan pada modal edit
    function fillSupplierExtra(button) {
        ['cp_nm', 'npwp_no', 'bank_nm', 'rekening_no', 'kota_nm'].forEach(function (field) {
            document.getElementById('edit_' + field).value = button.getAttribute('data-' + field) || '';
        });
    }
</script>
<script src="{{ asset('js/master/supplier/supplier-index.js') }}?v={{ file_exists(public_path('js/master/supplier/supplier-index.js')) ? filemtime(public_path('js/master/supplier/supplier-index.js')) : time() }}"></script>
@endpush
@endsection
