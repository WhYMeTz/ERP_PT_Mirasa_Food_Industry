@extends('layouts.app')

@section('title', 'Manajemen Peran (Roles) - ERP PT Mirasa')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/master/barang/barang-index.css') }}?v={{ file_exists(public_path('css/master/barang/barang-index.css')) ? filemtime(public_path('css/master/barang/barang-index.css')) : time() }}">
    <style>
        .usr-role-chip {
            display: inline-block;
            padding: 0.22rem 0.55rem;
            border-radius: 6px;
            font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
            font-size: 0.725rem;
            font-weight: 700;
            letter-spacing: 0.01em;
            background: #f1f5f9;
            color: #1e293b;
            border: 1px solid #e2e8f0;
            white-space: nowrap;
        }
        .usr-role-chip.is-superadmin {
            background: #0f172a;
            color: #ffffff;
            border-color: #0f172a;
        }
    </style>
@endpush

@section('content')
@php
    $systemCount = $allRoles->where('is_system', true)->count();
    $customCount = $allRoles->where('is_system', false)->count();
    $totalAssignedAccounts = $allRoles->sum('users_count');
@endphp
<div class="brg-page-wrapper">

    {{-- 1. TOP HEADER SECTION --}}
    <div class="brg-top-header">
        <div>
            <div class="brg-header-kicker">Master &amp; Sistem</div>
            <h1 class="brg-header-title">Manajemen Peran (Roles)</h1>
            <p class="brg-header-subtitle">
                Kelola daftar peran operasional sistem. Peran bawaan dilindungi untuk menjaga integritas modul ERP.
            </p>
        </div>
        <div class="brg-header-actions">
            <button type="button" onclick="openModal('modalTambahRole')" class="btn-pill-dark">
                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/>
                </svg>
                <span>Tambah Peran Baru</span>
            </button>
        </div>
    </div>

    {{-- 2. KPI SUMMARY CARDS (4 KOLOM MONOKROMATIK) --}}
    <div class="brg-metrics-grid">
        <div class="brg-metric-card">
            <div class="brg-metric-top">
                <div class="brg-metric-header-left">
                    <span class="brg-metric-icon">
                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"/>
                        </svg>
                    </span>
                    <span class="brg-metric-label">Total Peran Aktif</span>
                </div>
                <span class="brg-metric-dots">&bull;&bull;&bull;</span>
            </div>
            <div class="brg-metric-value">{{ number_format($allRoles->count(), 0, ',', '.') }}</div>
            <div class="brg-metric-footer">Seluruh peran terdaftar di sistem</div>
        </div>

        <div class="brg-metric-card">
            <div class="brg-metric-top">
                <div class="brg-metric-header-left">
                    <span class="brg-metric-icon">
                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                        </svg>
                    </span>
                    <span class="brg-metric-label">Peran Bawaan Sistem</span>
                </div>
                <span class="brg-metric-dots">&bull;&bull;&bull;</span>
            </div>
            <div class="brg-metric-value">{{ number_format($systemCount, 0, ',', '.') }}</div>
            <div class="brg-metric-footer">Dilindungi oleh inti modul ERP</div>
        </div>

        <div class="brg-metric-card">
            <div class="brg-metric-top">
                <div class="brg-metric-header-left">
                    <span class="brg-metric-icon">
                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"/>
                        </svg>
                    </span>
                    <span class="brg-metric-label">Peran Kustom</span>
                </div>
                <span class="brg-metric-dots">&bull;&bull;&bull;</span>
            </div>
            <div class="brg-metric-value">{{ number_format($customCount, 0, ',', '.') }}</div>
            <div class="brg-metric-footer">Dibuat khusus sesuai divisi pabrik</div>
        </div>

        <div class="brg-metric-card">
            <div class="brg-metric-top">
                <div class="brg-metric-header-left">
                    <span class="brg-metric-icon">
                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>
                        </svg>
                    </span>
                    <span class="brg-metric-label">Akun Terhubung</span>
                </div>
                <span class="brg-metric-dots">&bull;&bull;&bull;</span>
            </div>
            <div class="brg-metric-value">{{ number_format($totalAssignedAccounts, 0, ',', '.') }}</div>
            <div class="brg-metric-footer">Total pengguna aktif di seluruh peran</div>
        </div>
    </div>

    {{-- 3. MAIN DATA CARD --}}
    <div class="brg-main-card">
        <div class="brg-control-bar">
            <form id="roleFilterForm" action="{{ route('admin.roles.index') }}" method="GET" class="brg-filter-form">
                <div class="brg-search-wrapper">
                    <span class="brg-search-icon">
                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                        </svg>
                    </span>
                    <input type="text"
                           id="roleSearchInput"
                           name="search"
                           value="{{ $search ?? '' }}"
                           placeholder="Cari kode, nama peran, atau deskripsi..."
                           class="brg-search-input"
                           autocomplete="off">
                </div>

                @if (request('per_page'))
                    <input type="hidden" name="per_page" value="{{ request('per_page') }}">
                @endif

                @if (!empty($search))
                    <x-btn-reset :href="route('admin.roles.index')" title="Reset Pencarian" />
                @endif

                <span style="color: #64748b; font-size: 0.8125rem; margin-left: auto; white-space: nowrap;">
                    Total: <strong style="color: #0f172a;">{{ number_format($roles->total(), 0, ',', '.') }}</strong> peran
                </span>
            </form>
        </div>

        <div class="brg-table-scroll">
            <table id="rolesTable">
                <thead>
                    <tr>
                        <th class="col-no">No</th>
                        <th>Kode Peran</th>
                        <th>Nama &amp; Deskripsi Peran</th>
                        <th style="width: 110px;">Tipe</th>
                        <th class="col-right" style="width: 120px;">Akun</th>
                        <th class="col-right col-aksi">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($roles as $index => $role)
                        <tr class="role-row" data-search="{{ strtolower($role->role_cd . ' ' . $role->role_nm . ' ' . ($role->desc_txt ?? '')) }}">
                            <td class="col-no tabular-nums">{{ ($roles->firstItem() ?? 1) + $index }}</td>
                            <td>
                                <span class="usr-role-chip {{ $role->role_cd === 'SUPERADMIN' ? 'is-superadmin' : '' }}">
                                    {{ $role->role_cd }}
                                </span>
                            </td>
                            <td>
                                <div class="brg-name-cell">{{ $role->role_nm }}</div>
                                <div class="brg-subtext">{{ $role->desc_txt ?: '—' }}</div>
                            </td>
                            <td>
                                <span class="brg-jenis-pill">
                                    {{ $role->is_system ? 'Sistem' : 'Kustom' }}
                                </span>
                            </td>
                            <td class="col-right tabular-nums">
                                <a href="{{ route('admin.users.index', ['role' => $role->role_cd]) }}"
                                   style="font-weight: 700; color: #0f172a; text-decoration: none;"
                                   title="Lihat daftar akun dengan peran ini">
                                    {{ $role->users_count ?? 0 }}
                                    <span class="brg-unit-suffix">akun</span>
                                </a>
                            </td>
                            <td class="col-right col-aksi" style="position: relative;">
                                <button type="button"
                                        class="btn-action-trigger"
                                        onclick="toggleSmartActionDropdown(this, event, 'dropdown-role-{{ $role->role_id }}')">
                                    <span>Aksi</span>
                                    <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                                </button>
                                <div id="dropdown-role-{{ $role->role_id }}" class="action-dropdown-menu">
                                    <button type="button"
                                            class="action-dropdown-item"
                                            data-role-id="{{ $role->role_id }}"
                                            data-role-cd="{{ $role->role_cd }}"
                                            data-role-nm="{{ $role->role_nm }}"
                                            data-role-desc="{{ $role->desc_txt ?? '' }}"
                                            onclick="closeAllActionDropdowns(); editRoleFromBtn(this)">
                                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                        <span>Edit Nama &amp; Deskripsi</span>
                                    </button>

                                    @if ($role->role_cd !== 'SUPERADMIN')
                                        <a href="{{ route('admin.users.permissions', ['role' => $role->role_cd]) }}" class="action-dropdown-item">
                                            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                                            <span>Atur di Matriks Izin</span>
                                        </a>
                                    @endif

                                    @if (!$role->is_system)
                                        <div class="action-dropdown-divider"></div>
                                        <button type="button"
                                                class="action-dropdown-item danger-item"
                                                data-role-id="{{ $role->role_id }}"
                                                data-role-cd="{{ $role->role_cd }}"
                                                data-role-nm="{{ $role->role_nm }}"
                                                data-user-count="{{ $role->users_count ?? 0 }}"
                                                onclick="closeAllActionDropdowns(); deleteRoleFromBtn(this)">
                                            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                            <span>Hapus Peran</span>
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" style="text-align: center; padding: 3rem 1rem; color: #64748b;">
                                Belum ada peran yang terdaftar.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Pagination Standar ERP --}}
        @include('penjualan.partials.pagination-modern', [
            'paginator' => $roles,
            'unit' => 'peran',
        ])
    </div>
</div>

<script>
    (function () {
        const searchInput = document.getElementById('roleSearchInput');
        const filterForm = document.getElementById('roleFilterForm');
        if (searchInput && filterForm) {
            let debounceTimer = null;
            searchInput.addEventListener('input', function () {
                clearTimeout(debounceTimer);
                debounceTimer = setTimeout(function () {
                    filterForm.submit();
                }, 450);
            });
        }
    })();

    function closeAllActionDropdowns() {
        document.querySelectorAll('.action-dropdown-menu').forEach(function (menu) {
            menu.style.display = 'none';
            menu.classList.remove('show');
        });
        document.querySelectorAll('.btn-action-trigger.active').forEach(function (btn) {
            btn.classList.remove('active');
        });
    }

    function editRoleFromBtn(btn) {
        if (!btn) return;
        editRoleData(
            btn.dataset.roleId,
            btn.dataset.roleCd || '',
            btn.dataset.roleNm || '',
            btn.dataset.roleDesc || ''
        );
    }

    function deleteRoleFromBtn(btn) {
        if (!btn) return;
        openDeleteRoleModal(
            btn.dataset.roleId,
            btn.dataset.roleCd || '',
            btn.dataset.roleNm || '',
            parseInt(btn.dataset.userCount || '0', 10)
        );
    }

    function editRoleData(id, code, name, desc) {
        if (typeof resetRoleFormErrors === 'function') {
            resetRoleFormErrors('formEditRole');
        }
        document.getElementById('edit_role_code').value = code;
        document.getElementById('edit_role_name').value = name;
        document.getElementById('edit_role_desc').value = desc;
        document.getElementById('formEditRole').action = '{{ url("pengguna-sistem/roles") }}/' + id;
        openModal('modalEditRole');
    }

    function openDeleteRoleModal(id, code, name, userCount) {
        document.getElementById('deleteRoleCode').innerText = code;
        document.getElementById('deleteRoleName').innerText = name;
        const btn = document.getElementById('btnConfirmDeleteRole');
        const warning = document.getElementById('deleteRoleWarning');

        if (userCount > 0) {
            warning.innerHTML = '<span style="color: #dc2626; font-size: 0.8rem; font-weight: 600; display: block; line-height: 1.45;">' +
                'Tidak dapat dihapus: Masih terdapat ' + userCount + ' akun pengguna yang menggunakan peran ini. Pindahkan peran pengguna tersebut terlebih dahulu.' +
                '</span>';
            btn.disabled = true;
            btn.style.opacity = '0.5';
            btn.style.cursor = 'not-allowed';
        } else {
            warning.innerHTML = '<small style="color: #dc2626; font-size: 0.75rem; display: block; line-height: 1.45;">' +
                'Peran yang dihapus tidak akan muncul lagi pada pilihan pembuatan akun baru maupun matriks perizinan.' +
                '</small>';
            btn.disabled = false;
            btn.style.opacity = '1';
            btn.style.cursor = 'pointer';
        }

        document.getElementById('formDeleteRole').action = '{{ url("pengguna-sistem/roles") }}/' + id;
        openModal('modalDeleteRole');
    }
</script>

@include('master_data.user.partials.modal-role-create')
@include('master_data.user.partials.modal-role-edit')
@include('master_data.user.partials.modal-role-delete')
@endsection
