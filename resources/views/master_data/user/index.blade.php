@extends('layouts.app')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/master/barang/barang-index.css') }}?v={{ file_exists(public_path('css/master/barang/barang-index.css')) ? filemtime(public_path('css/master/barang/barang-index.css')) : time() }}">
    <link rel="stylesheet" href="{{ asset('css/master/user/user-signature.css') }}">
    <style>
        .usr-status-dot {
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            font-size: 0.8125rem;
            font-weight: 600;
            white-space: nowrap;
        }
        .usr-status-dot::before {
            content: '';
            width: 7px;
            height: 7px;
            border-radius: 50%;
            flex-shrink: 0;
        }
        .usr-status-dot.is-active { color: #166534; }
        .usr-status-dot.is-active::before { background: #16a34a; }
        .usr-status-dot.is-inactive { color: #991b1b; }
        .usr-status-dot.is-inactive::before { background: #dc2626; }
        .usr-status-dot.is-warn { color: #b45309; }
        .usr-status-dot.is-warn::before { background: #d97706; }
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

@section('title', 'Manajemen Pengguna & Hak Akses - ERP PT Mirasa')

@section('content')
<div class="brg-page-wrapper">

    {{-- 1. TOP HEADER SECTION (ALIGNED WITH MASTER DATA BARANG & PRODUKSI) --}}
    <div class="brg-top-header">
        <div>
            <div class="brg-header-kicker">Master &amp; Sistem</div>
            <h1 class="brg-header-title">Pengguna Sistem (Users)</h1>
            <p class="brg-header-subtitle">
                Kelola akun login pengguna, penetapan peran operasional, serta penugasan entitas gudang dan lini produksi.
            </p>
        </div>
        <div class="brg-header-actions">
            <button type="button" onclick="openModal('modalTambahUser')" class="btn-pill-dark">
                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/>
                </svg>
                <span>Tambah Akun Pengguna</span>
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
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>
                        </svg>
                    </span>
                    <span class="brg-metric-label">Total Akun Aktif</span>
                </div>
                <span class="brg-metric-dots">&bull;&bull;&bull;</span>
            </div>
            <div class="brg-metric-value">{{ number_format($userStats['total_akun'] ?? $userList->total(), 0, ',', '.') }}</div>
            <div class="brg-metric-footer">Akun login terdaftar di sistem</div>
        </div>

        <div class="brg-metric-card">
            <div class="brg-metric-top">
                <div class="brg-metric-header-left">
                    <span class="brg-metric-icon">
                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"/>
                        </svg>
                    </span>
                    <span class="brg-metric-label">Peran Aktif</span>
                </div>
                <span class="brg-metric-dots">&bull;&bull;&bull;</span>
            </div>
            <div class="brg-metric-value">{{ number_format($userStats['total_peran'] ?? $allRoles->count(), 0, ',', '.') }}</div>
            <div class="brg-metric-footer">Klasifikasi peran operasional</div>
        </div>

        <div class="brg-metric-card">
            <div class="brg-metric-top">
                <div class="brg-metric-header-left">
                    <span class="brg-metric-icon">
                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                        </svg>
                    </span>
                    <span class="brg-metric-label">Sudah Ditugaskan</span>
                </div>
                <span class="brg-metric-dots">&bull;&bull;&bull;</span>
            </div>
            <div class="brg-metric-value">{{ number_format($userStats['sudah_ditugaskan'] ?? 0, 0, ',', '.') }}</div>
            <div class="brg-metric-footer">Memiliki akses entitas atau gudang</div>
        </div>

        <div class="brg-metric-card">
            <div class="brg-metric-top">
                <div class="brg-metric-header-left">
                    <span class="brg-metric-icon">
                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                        </svg>
                    </span>
                    <span class="brg-metric-label">Belum Ditugaskan</span>
                </div>
                <span class="brg-metric-dots">&bull;&bull;&bull;</span>
            </div>
            <div class="brg-metric-value">{{ number_format($userStats['belum_ditugaskan'] ?? 0, 0, ',', '.') }}</div>
            <div class="brg-metric-footer">Menunggu penugasan lokasi entitas</div>
        </div>
    </div>

    {{-- 3. MAIN DATA CARD --}}
    <div class="brg-main-card">
        <div class="brg-control-bar">
            <form id="userFilterForm" action="{{ route('admin.users.index') }}" method="GET" class="brg-filter-form">
                <div class="brg-search-wrapper">
                    <span class="brg-search-icon">
                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                        </svg>
                    </span>
                    <input type="text"
                           id="userSearchInput"
                           name="search"
                           value="{{ $search ?? '' }}"
                           placeholder="Cari nama, email, role, atau karyawan..."
                           class="brg-search-input"
                           autocomplete="off">
                </div>

                <select name="role" class="brg-select-control" onchange="this.form.submit()">
                    <option value="">Semua Peran (Role)</option>
                    @foreach ($roleList as $key => $label)
                        <option value="{{ $key }}" {{ ($role ?? '') === $key ? 'selected' : '' }}>{{ $key }} — {{ $label }}</option>
                    @endforeach
                </select>

                @if(!empty($search) || !empty($role))
                    <x-btn-reset :href="route('admin.users.index')" title="Reset Filter" />
                @endif
            </form>
        </div>

        <div class="brg-table-scroll">
            <table>
                <thead>
                    <tr>
                        <th class="col-no">No</th>
                        <th>Pengguna &amp; Email</th>
                        <th>Profil Karyawan</th>
                        <th>Peran (Role)</th>
                        <th>Penugasan Entitas / Lokasi</th>
                        <th style="width: 72px; text-align: center;">TTD</th>
                        <th style="width: 100px;">Status</th>
                        <th class="col-right col-aksi">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($userList as $index => $item)
                        <tr>
                            <td class="col-no tabular-nums">{{ ($userList->firstItem() ?? 1) + $index }}</td>
                            <td>
                                <div class="brg-name-cell">{{ $item->name }}</div>
                                <div class="brg-subtext" style="font-family: ui-monospace, SFMono-Regular, Menlo, monospace;">{{ $item->email }}</div>
                            </td>
                            <td>
                                @if ($item->karyawan)
                                    <div style="font-weight: 600; color: #0f172a; font-size: 0.8125rem;">{{ $item->karyawan->karyawan_nm }}</div>
                                    <div class="brg-subtext">{{ $item->karyawan->nik }} &middot; {{ $item->karyawan->departemen_cd }}</div>
                                @else
                                    <span style="color: #94a3b8; font-size: 0.8125rem;">Akun Sistem</span>
                                @endif
                            </td>
                            <td>
                                <span class="usr-role-chip {{ $item->role_cd === 'SUPERADMIN' ? 'is-superadmin' : '' }}">
                                    {{ $item->role_cd }}
                                </span>
                            </td>
                            <td>
                                @if ($item->role_cd === 'SUPERADMIN')
                                    <div style="font-weight: 600; color: #0f172a; font-size: 0.8125rem;">Seluruh Entitas &amp; Gudang</div>
                                    <div class="brg-subtext">Akses penuh Super Administrator</div>
                                @elseif ($item->assignedGudangs && $item->assignedGudangs->count() > 0)
                                    @foreach ($item->assignedGudangs as $ag)
                                        <div style="font-weight: 600; color: #0f172a; font-size: 0.8125rem; line-height: 1.35;">
                                            {{ $ag->display_name }}
                                            <span style="font-weight: 500; color: #64748b; font-size: 0.75rem;">({{ $ag->gudang_cd }})</span>
                                        </div>
                                    @endforeach
                                    @if ($item->assignedGudangs->count() > 1)
                                        <div class="brg-subtext">Mengelola {{ $item->assignedGudangs->count() }} entitas</div>
                                    @endif
                                @elseif ($item->gudang)
                                    <div style="font-weight: 600; color: #0f172a; font-size: 0.8125rem;">{{ $item->gudang->display_name }}</div>
                                    <div class="brg-subtext">Kode: {{ $item->gudang->gudang_cd }}</div>
                                @else
                                    <span class="usr-status-dot is-warn">Belum Ditugaskan</span>
                                    <div class="brg-subtext">Akses lokasi terbatas</div>
                                @endif
                            </td>
                            <td style="text-align: center;">
                                @if ($item->signature_path && file_exists(public_path('images/signatures/' . $item->signature_path)))
                                    <div title="Spesimen tanda tangan aktif" style="display: inline-flex; align-items: center; justify-content: center; width: 48px; height: 28px; background: #ffffff; border: 1px solid #e2e8f0; border-radius: 6px; padding: 2px;">
                                        <img src="{{ asset('images/signatures/' . $item->signature_path) }}" alt="TTD" style="max-height: 100%; max-width: 100%; object-fit: contain;">
                                    </div>
                                @else
                                    <span title="Tanda tangan belum diatur" style="color: #cbd5e1;">&mdash;</span>
                                @endif
                            </td>
                            <td>
                                @if ($item->active_st)
                                    <span class="usr-status-dot is-active">Aktif</span>
                                @else
                                    <span class="usr-status-dot is-inactive">Nonaktif</span>
                                @endif
                            </td>
                            <td class="col-right col-aksi" style="position: relative;">
                                <button type="button"
                                        class="btn-action-trigger"
                                        onclick="toggleSmartActionDropdown(this, event, 'dropdown-user-{{ $item->id }}')">
                                    <span>Aksi</span>
                                    <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                                </button>
                                <div id="dropdown-user-{{ $item->id }}" class="action-dropdown-menu">
                                    <button type="button"
                                        class="action-dropdown-item"
                                        onclick="closeAllActionDropdowns(); openUserDetailModal({{ $item->id }})">
                                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                        <span>Lihat Detail Akun</span>
                                    </button>

                                    @if ($item->role_cd !== 'SUPERADMIN')
                                        <a href="{{ route('admin.users.permissions', ['role' => $item->role_cd]) }}"
                                           class="action-dropdown-item"
                                           onclick="closeAllActionDropdowns()">
                                            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                                            <span>Atur Hak Akses ({{ $item->role_cd }})</span>
                                        </a>
                                    @endif

                                    <button type="button"
                                        class="action-dropdown-item"
                                        onclick='closeAllActionDropdowns(); editUser({{ $item->id }}, "{{ addslashes($item->name) }}", "{{ addslashes($item->email) }}", "{{ $item->karyawan_id ?? "" }}", "{{ $item->role_cd }}", "{{ $item->gudang_id ?? "" }}", @json($item->assignedGudangs->pluck("gudang_id")->toArray()), "{{ $item->signature_path ?? "" }}", @json($item->assignedLinis->pluck("lini_id")->toArray()))'>
                                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                        <span>Edit Akun Pengguna</span>
                                    </button>

                                    @php
                                        $isSelfAccount = auth()->id() !== null && (int) auth()->id() === (int) $item->id;
                                        $isLastSuperAdmin = $item->role_cd === 'SUPERADMIN' && ($activeSuperAdminCount ?? 1) <= 1;
                                    @endphp

                                    @if (!$isSelfAccount && !$isLastSuperAdmin)
                                        <div class="action-dropdown-divider"></div>

                                        <button type="button"
                                            class="action-dropdown-item danger-item"
                                            onclick="closeAllActionDropdowns(); openDeleteUserModal({{ $item->id }}, '{{ addslashes($item->name) }}', '{{ addslashes($item->email) }}', '{{ $item->role_cd }}')">
                                            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                            <span>Nonaktifkan Akun</span>
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" style="text-align: center; padding: 3rem 1rem; color: #64748b;">
                                Tidak ada akun pengguna yang sesuai filter. Klik <strong>"Tambah Akun Pengguna"</strong> untuk membuat akun baru.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($userList->hasPages())
            <div style="padding: 1rem 1.35rem; border-top: 1px solid #f1f5f9;">
                {{ $userList->withQueryString()->links() }}
            </div>
        @endif
    </div>
</div>

<script>
    (function () {
        const searchInput = document.getElementById('userSearchInput');
        const filterForm = document.getElementById('userFilterForm');
        if (!searchInput || !filterForm) return;
        let debounceTimer = null;
        searchInput.addEventListener('input', function () {
            clearTimeout(debounceTimer);
            debounceTimer = setTimeout(function () {
                filterForm.submit();
            }, 450);
        });
    })();
</script>

{{-- MODAL TAMBAH USER (OBSIDIAN SLATE ENTERPRISE STANDARD) --}}
<div id="modalTambahUser" class="modal-backdrop" role="dialog" aria-modal="true" aria-labelledby="modalTambahUserTitle">
    <div class="modal-dialog brg-modal-dialog" style="max-width: 620px;">
        <div class="brg-modal-header">
            <div class="brg-modal-title-wrap">
                <span class="brg-modal-icon">
                    <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"/>
                    </svg>
                </span>
                <div>
                    <h2 id="modalTambahUserTitle" class="brg-modal-title">Tambah Akun Pengguna</h2>
                    <p class="brg-modal-subtitle">Buat akun login baru dan atur penugasan peran serta lokasi entitas.</p>
                </div>
            </div>
            <button type="button" class="brg-modal-close" onclick="closeModal('modalTambahUser')" aria-label="Tutup modal">
                <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>

        <form id="formCreateUser" action="{{ route('admin.users.store') }}" method="POST" enctype="multipart/form-data" novalidate>
            @csrf
            <div class="brg-modal-body" style="max-height: calc(85vh - 140px); overflow-y: auto;">
                <div class="form-group">
                    <label for="create_karyawan_id" class="form-label">Tautkan Profil Karyawan <span style="color: #94a3b8; font-weight: 500;">(Opsional)</span></label>
                    <select id="create_karyawan_id" name="karyawan_id" class="form-control" onchange="autoFillKaryawan(this)">
                        <option value="">-- Tanpa Karyawan (Akun Umum / Sistem) --</option>
                        @foreach ($karyawanList as $k)
                            <option value="{{ $k->karyawan_id }}" data-nama="{{ $k->karyawan_nm }}" data-email="{{ $k->email }}" data-dept="{{ $k->departemen_cd }}">
                                {{ $k->karyawan_nm }} ({{ $k->nik }} - {{ $k->departemen_cd }})
                            </option>
                        @endforeach
                    </select>
                    <small style="color: #64748b; font-size: 0.74rem; display: block; margin-top: 0.25rem;">Menghubungkan akun login dengan profil fisik karyawan terdaftar.</small>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.85rem;">
                    <div class="form-group">
                        <label for="create_name" class="form-label">Nama Pengguna <span style="color:#dc2626;">*</span></label>
                        <input type="text" id="create_name" name="name" value="{{ old('name') }}" class="form-control" required placeholder="Nama tampilan pengguna">
                    </div>
                    <div class="form-group">
                        <label for="create_email" class="form-label">Email Login <span style="color:#dc2626;">*</span></label>
                        <input type="email" id="create_email" name="email" value="{{ old('email') }}" class="form-control" required placeholder="nama@perusahaan.co.id">
                    </div>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.85rem;">
                    <div class="form-group">
                        <label for="create_password" class="form-label">Password Login <span style="color:#dc2626;">*</span></label>
                        <input type="password" id="create_password" name="password" class="form-control" required minlength="6" placeholder="Minimal 6 karakter">
                    </div>
                    <div class="form-group">
                        <label for="create_role_cd" class="form-label">Peran (Role) <span style="color:#dc2626;">*</span></label>
                        <select id="create_role_cd" name="role_cd" class="form-control" required>
                            @foreach ($roleList as $key => $label)
                                <option value="{{ $key }}" {{ old('role_cd', array_key_first($roleList) ?? '') === $key ? 'selected' : '' }}>{{ $key }} — {{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="form-group" style="margin-top: 0.75rem;">
                    <label class="form-label" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.35rem;">
                        <span style="font-weight: 700; color: #0f172a;">Penugasan Entitas / Gudang</span>
                        <span style="font-size: 0.72rem; color: #64748b; font-weight: 500;">Centang entitas yang diizinkan</span>
                    </label>
                    <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px; padding: 0.65rem; display: grid; grid-template-columns: 1fr 1fr; gap: 0.5rem; max-height: 180px; overflow-y: auto;">
                        @foreach ($gudangList as $gdg)
                            <label style="display: flex; align-items: flex-start; gap: 0.5rem; margin: 0; cursor: pointer; font-size: 0.8rem; color: #1e293b; background: #ffffff; padding: 0.45rem 0.6rem; border-radius: 8px; border: 1px solid #e2e8f0;">
                                <input type="checkbox" name="gudang_ids[]" value="{{ $gdg->gudang_id }}" class="create-gudang-checkbox" style="margin-top: 0.15rem; accent-color: #0f172a;">
                                <div>
                                    <strong style="font-size: 0.8rem; display: block; color: #0f172a;">{{ $gdg->display_name }}</strong>
                                    <span style="color: #64748b; font-size: 0.7rem;">Kode: {{ $gdg->gudang_cd }}</span>
                                </div>
                            </label>
                        @endforeach
                    </div>
                    <small style="color: #64748b; font-size: 0.74rem; margin-top: 0.3rem; display: block; line-height: 1.45;">
                        <strong>Isolasi Data:</strong> Pengguna hanya dapat melihat stok dan dokumen pada entitas/gudang yang dicentang.
                    </small>
                </div>

                <div class="form-group" style="margin-top: 0.75rem;">
                    <label class="form-label" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.35rem;">
                        <span style="font-weight: 700; color: #0f172a;">Penugasan Lini Produksi <span style="color: #94a3b8; font-weight: 500;">(Opsional)</span></span>
                        <span style="font-size: 0.72rem; color: #64748b; font-weight: 500;">Kosongkan untuk akses semua lini</span>
                    </label>
                    <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px; padding: 0.65rem; display: grid; grid-template-columns: 1fr 1fr; gap: 0.5rem; max-height: 150px; overflow-y: auto;">
                        @foreach (($liniList ?? []) as $ln)
                            <label style="display: flex; align-items: flex-start; gap: 0.5rem; margin: 0; cursor: pointer; font-size: 0.8rem; color: #1e293b; background: #ffffff; padding: 0.45rem 0.6rem; border-radius: 8px; border: 1px solid #e2e8f0;">
                                <input type="checkbox" name="lini_ids[]" value="{{ $ln->lini_id }}" class="create-lini-checkbox" style="margin-top: 0.15rem; accent-color: #0f172a;">
                                <div>
                                    <strong style="font-size: 0.8rem; display: block; color: #0f172a;">{{ $ln->lini_nm }}</strong>
                                    <span style="color: #64748b; font-size: 0.7rem;">Kode: {{ $ln->lini_cd }}</span>
                                </div>
                            </label>
                        @endforeach
                    </div>
                </div>

                {{-- Tanda Tangan & Cap Spesimen --}}
                @include('master_data.user.partials.signature-picker', ['prefix' => 'create'])
            </div>
            <div class="brg-modal-footer">
                <button type="button" class="brg-btn-secondary" onclick="closeModal('modalTambahUser')">Batal</button>
                <button type="submit" class="brg-btn-primary">Simpan Akun Pengguna</button>
            </div>
        </form>
    </div>
</div>

{{-- MODAL EDIT USER (OBSIDIAN SLATE ENTERPRISE STANDARD) --}}
<div id="modalEditUser" class="modal-backdrop" role="dialog" aria-modal="true" aria-labelledby="modalEditUserTitle">
    <div class="modal-dialog brg-modal-dialog" style="max-width: 620px;">
        <div class="brg-modal-header">
            <div class="brg-modal-title-wrap">
                <span class="brg-modal-icon">
                    <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                    </svg>
                </span>
                <div>
                    <h2 id="modalEditUserTitle" class="brg-modal-title">Edit Akun Pengguna</h2>
                    <p class="brg-modal-subtitle">Perbarui informasi login, peran operasional, dan penugasan entitas pengguna.</p>
                </div>
            </div>
            <button type="button" class="brg-modal-close" onclick="closeModal('modalEditUser')" aria-label="Tutup modal">
                <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>

        <form id="formEditUser" method="POST" enctype="multipart/form-data" novalidate>
            @csrf
            @method('PUT')
            <input type="hidden" name="id" id="edit_user_id">
            <div class="brg-modal-body" style="max-height: calc(85vh - 140px); overflow-y: auto;">
                <div class="form-group">
                    <label for="edit_karyawan_id" class="form-label">Tautkan Profil Karyawan <span style="color: #94a3b8; font-weight: 500;">(Opsional)</span></label>
                    <select id="edit_karyawan_id" name="karyawan_id" class="form-control">
                        <option value="">-- Tanpa Karyawan (Akun Umum / Sistem) --</option>
                        @foreach ($karyawanList as $k)
                            <option value="{{ $k->karyawan_id }}">
                                {{ $k->karyawan_nm }} ({{ $k->nik }} - {{ $k->departemen_cd }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.85rem;">
                    <div class="form-group">
                        <label for="edit_name" class="form-label">Nama Pengguna <span style="color:#dc2626;">*</span></label>
                        <input type="text" id="edit_name" name="name" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label for="edit_email" class="form-label">Email Login <span style="color:#dc2626;">*</span></label>
                        <input type="email" id="edit_email" name="email" class="form-control" required>
                    </div>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.85rem;">
                    <div class="form-group">
                        <label for="edit_password" class="form-label">Ganti Password <span style="color: #94a3b8; font-weight: 500;">(Opsional)</span></label>
                        <input type="password" id="edit_password" name="password" class="form-control" minlength="6" placeholder="Kosongkan jika tidak diubah">
                    </div>
                    <div class="form-group">
                        <label for="edit_role_cd" class="form-label">Peran (Role) <span style="color:#dc2626;">*</span></label>
                        <select id="edit_role_cd" name="role_cd" class="form-control" required>
                            @foreach ($roleList as $key => $label)
                                <option value="{{ $key }}">{{ $key }} — {{ $label }}</option>
                            @endforeach
                        </select>
                        <input type="hidden" id="edit_role_cd_locked" disabled>
                        <small id="edit_role_lock_hint" style="display: none; color: #64748b; font-size: 0.72rem; margin-top: 0.25rem;">
                            Peran dikunci karena ini adalah satu-satunya Super Administrator aktif di sistem.
                        </small>
                    </div>
                </div>

                <div class="form-group" style="margin-top: 0.75rem;">
                    <label class="form-label" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.35rem;">
                        <span style="font-weight: 700; color: #0f172a;">Penugasan Entitas / Gudang</span>
                        <span style="font-size: 0.72rem; color: #64748b; font-weight: 500;">Centang entitas yang diizinkan</span>
                    </label>
                    <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px; padding: 0.65rem; display: grid; grid-template-columns: 1fr 1fr; gap: 0.5rem; max-height: 180px; overflow-y: auto;">
                        @foreach ($gudangList as $gdg)
                            <label style="display: flex; align-items: flex-start; gap: 0.5rem; margin: 0; cursor: pointer; font-size: 0.8rem; color: #1e293b; background: #ffffff; padding: 0.45rem 0.6rem; border-radius: 8px; border: 1px solid #e2e8f0;">
                                <input type="checkbox" name="gudang_ids[]" value="{{ $gdg->gudang_id }}" class="edit-gudang-checkbox" id="edit_gudang_{{ $gdg->gudang_id }}" style="margin-top: 0.15rem; accent-color: #0f172a;">
                                <div>
                                    <strong style="font-size: 0.8rem; display: block; color: #0f172a;">{{ $gdg->display_name }}</strong>
                                    <span style="color: #64748b; font-size: 0.7rem;">Kode: {{ $gdg->gudang_cd }}</span>
                                </div>
                            </label>
                        @endforeach
                    </div>
                    <small style="color: #64748b; font-size: 0.74rem; margin-top: 0.3rem; display: block; line-height: 1.45;">
                        <strong>Isolasi Data:</strong> Pengguna hanya dapat melihat stok dan dokumen pada entitas/gudang yang dicentang.
                    </small>
                </div>

                <div class="form-group" style="margin-top: 0.75rem;">
                    <label class="form-label" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.35rem;">
                        <span style="font-weight: 700; color: #0f172a;">Penugasan Lini Produksi <span style="color: #94a3b8; font-weight: 500;">(Opsional)</span></span>
                        <span style="font-size: 0.72rem; color: #64748b; font-weight: 500;">Kosongkan untuk akses semua lini</span>
                    </label>
                    <input type="hidden" name="lini_ids[]" value="">
                    <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px; padding: 0.65rem; display: grid; grid-template-columns: 1fr 1fr; gap: 0.5rem; max-height: 150px; overflow-y: auto;">
                        @foreach (($liniList ?? []) as $ln)
                            <label style="display: flex; align-items: flex-start; gap: 0.5rem; margin: 0; cursor: pointer; font-size: 0.8rem; color: #1e293b; background: #ffffff; padding: 0.45rem 0.6rem; border-radius: 8px; border: 1px solid #e2e8f0;">
                                <input type="checkbox" name="lini_ids[]" value="{{ $ln->lini_id }}" class="edit-lini-checkbox" id="edit_lini_{{ $ln->lini_id }}" style="margin-top: 0.15rem; accent-color: #0f172a;">
                                <div>
                                    <strong style="font-size: 0.8rem; display: block; color: #0f172a;">{{ $ln->lini_nm }}</strong>
                                    <span style="color: #64748b; font-size: 0.7rem;">Kode: {{ $ln->lini_cd }}</span>
                                </div>
                            </label>
                        @endforeach
                    </div>
                </div>

                {{-- Tanda Tangan & Cap Spesimen --}}
                @include('master_data.user.partials.signature-picker', ['prefix' => 'edit'])
            </div>
            <div class="brg-modal-footer">
                <button type="button" class="brg-btn-secondary" onclick="closeModal('modalEditUser')">Batal</button>
                <button type="submit" class="brg-btn-primary">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>

<script>
    function setUserFieldError(inputEl, message) {
        if (!inputEl) return;
        inputEl.classList.add('is-invalid');
        let err = inputEl.parentElement.querySelector('.field-error-text');
        if (!err) {
            err = document.createElement('span');
            err.className = 'field-error-text';
            inputEl.parentElement.appendChild(err);
        }
        err.textContent = message;
    }

    function clearUserFormErrors(formEl) {
        if (!formEl) return;
        formEl.querySelectorAll('.is-invalid').forEach(el => el.classList.remove('is-invalid'));
        formEl.querySelectorAll('.field-error-text').forEach(el => el.remove());
    }

    function attachUserFormValidation(formId, requirePassword) {
        const form = document.getElementById(formId);
        if (!form) return;

        form.querySelectorAll('input, select').forEach(el => {
            el.addEventListener('input', () => {
                el.classList.remove('is-invalid');
                const err = el.parentElement.querySelector('.field-error-text');
                if (err) err.remove();
            });
            el.addEventListener('change', () => {
                el.classList.remove('is-invalid');
                const err = el.parentElement.querySelector('.field-error-text');
                if (err) err.remove();
            });
        });

        form.addEventListener('submit', function (e) {
            clearUserFormErrors(form);
            const errors = [];
            let firstInvalid = null;

            const nameEl = form.querySelector('[name="name"]');
            const emailEl = form.querySelector('[name="email"]');
            const passEl = form.querySelector('[name="password"]');
            const roleEl = form.querySelector('[name="role_cd"]');

            if (!nameEl || !nameEl.value.trim()) {
                const msg = 'Nama pengguna wajib diisi.';
                setUserFieldError(nameEl, msg);
                errors.push(msg);
                firstInvalid = firstInvalid || nameEl;
            }

            const emailVal = emailEl ? emailEl.value.trim() : '';
            if (!emailVal) {
                const msg = 'Email login wajib diisi.';
                setUserFieldError(emailEl, msg);
                errors.push(msg);
                firstInvalid = firstInvalid || emailEl;
            } else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(emailVal)) {
                const msg = 'Format email login tidak valid.';
                setUserFieldError(emailEl, msg);
                errors.push(msg);
                firstInvalid = firstInvalid || emailEl;
            }

            const passVal = passEl ? passEl.value : '';
            if (requirePassword && !passVal) {
                const msg = 'Password login wajib diisi.';
                setUserFieldError(passEl, msg);
                errors.push(msg);
                firstInvalid = firstInvalid || passEl;
            } else if (passVal && passVal.length < 6) {
                const msg = 'Password minimal terdiri dari 6 karakter.';
                setUserFieldError(passEl, msg);
                errors.push(msg);
                firstInvalid = firstInvalid || passEl;
            }

            if (!roleEl || !roleEl.value) {
                const msg = 'Peran (Role) wajib dipilih.';
                setUserFieldError(roleEl, msg);
                errors.push(msg);
                firstInvalid = firstInvalid || roleEl;
            }

            if (firstInvalid) {
                e.preventDefault();
                if (typeof window.showErpToast === 'function') {
                    window.showErpToast({
                        type: 'error',
                        title: 'Periksa Isian Formulir',
                        items: errors,
                        duration: 7000,
                    });
                }
                firstInvalid.focus();
            }
        });
    }

    document.addEventListener('DOMContentLoaded', function () {
        attachUserFormValidation('formCreateUser', true);
        attachUserFormValidation('formEditUser', false);
    });

    function autoFillKaryawan(selectElem) {
        const option = selectElem.options[selectElem.selectedIndex];
        if (!option || !option.value) return;

        const nama = option.getAttribute('data-nama');
        const email = option.getAttribute('data-email');
        const dept = (option.getAttribute('data-dept') || '').trim().toUpperCase();

        if (nama) document.getElementById('create_name').value = nama;
        if (email) document.getElementById('create_email').value = email;

        // Cocokkan peran secara dinamis berdasarkan daftar option dari database
        const roleSelect = document.getElementById('create_role_cd');
        if (dept && roleSelect) {
            const matchedOpt = Array.from(roleSelect.options).find(opt => {
                const val = (opt.value || '').toUpperCase();
                const txt = (opt.textContent || '').toUpperCase();
                return val === dept || val.includes(dept) || txt.includes(dept);
            });
            if (matchedOpt) {
                roleSelect.value = matchedOpt.value;
            }
        }
    }

    const activeSuperAdminCount = {{ (int) ($activeSuperAdminCount ?? 1) }};

    function editUser(id, name, email, karyawanId, role, gudangId, assignedGudangIds, signaturePath, assignedLiniIds) {
        document.getElementById('formEditUser').action = '{{ url("pengguna-sistem") }}/' + id;
        document.getElementById('edit_user_id').value = id;
        document.getElementById('edit_name').value = name;
        document.getElementById('edit_email').value = email;
        document.getElementById('edit_karyawan_id').value = karyawanId || '';

        const roleSelect = document.getElementById('edit_role_cd');
        const roleLockedHidden = document.getElementById('edit_role_cd_locked');
        const roleLockHint = document.getElementById('edit_role_lock_hint');
        roleSelect.value = role;

        const isLastSuperAdmin = (role === 'SUPERADMIN' && activeSuperAdminCount <= 1);
        roleSelect.disabled = isLastSuperAdmin;
        roleSelect.style.backgroundColor = isLastSuperAdmin ? '#f8fafc' : '';
        if (roleLockedHidden) {
            roleLockedHidden.disabled = !isLastSuperAdmin;
            roleLockedHidden.name = isLastSuperAdmin ? 'role_cd' : '';
            roleLockedHidden.value = role;
        }
        if (roleLockHint) {
            roleLockHint.style.display = isLastSuperAdmin ? 'block' : 'none';
        }

        document.getElementById('edit_password').value = '';

        // Inisialisasi Spesimen Tanda Tangan & Cap
        if (signaturePath) {
            selectSignatureTemplate('edit', signaturePath, '{{ asset("images/signatures") }}/' + signaturePath);
        } else {
            clearSignatureSelection('edit');
        }

        // Reset semua checkbox gudang
        document.querySelectorAll('.edit-gudang-checkbox').forEach(function(chk) {
            chk.checked = false;
        });

        // Centang gudang yang telah di-assign
        var ids = Array.isArray(assignedGudangIds) ? assignedGudangIds : [];
        if (ids.length === 0 && gudangId) {
            ids = [parseInt(gudangId)];
        }

        ids.forEach(function(gid) {
            var chk = document.getElementById('edit_gudang_' + gid);
            if (chk) {
                chk.checked = true;
            }
        });

        // Reset dan centang checkbox lini produksi
        document.querySelectorAll('.edit-lini-checkbox').forEach(function(chk) {
            chk.checked = false;
        });
        var lIds = Array.isArray(assignedLiniIds) ? assignedLiniIds : [];
        lIds.forEach(function(lid) {
            var chk = document.getElementById('edit_lini_' + lid);
            if (chk) {
                chk.checked = true;
            }
        });

        openModal('modalEditUser');
    }

    // =========================================================================
    // MODAL DETAIL USER & FITUR PASSWORD KHUSUS SUPERADMIN
    // =========================================================================
    let currentDetailUserData = null;

    function closeAllActionDropdowns() {
        document.querySelectorAll('.action-dropdown-menu').forEach(m => m.style.display = 'none');
        document.querySelectorAll('.btn-action-trigger.active').forEach(b => b.classList.remove('active'));
    }

    function openDeleteUserModal(id, name, email, role) {
        document.getElementById('deleteUserId').innerText = id;
        document.getElementById('deleteUserName').innerText = name;
        document.getElementById('deleteUserEmail').innerText = email;
        document.getElementById('deleteUserRoleBadge').innerText = role;
        document.getElementById('formDeleteUser').action = '{{ url("pengguna-sistem") }}/' + id;
        openModal('modalDeleteUser');
    }

    function openUserDetailModal(userId) {
        openModal('modalDetailUser');
        document.getElementById('detailLoadingSpinner').style.display = 'block';
        document.getElementById('detailContentBody').style.display = 'none';

        fetch('{{ url("pengguna-sistem") }}/' + userId, {
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
        .then(async response => {
            const data = await response.json().catch(() => ({}));
            if (!response.ok) {
                throw new Error(data.message || ('HTTP ' + response.status + ' ' + response.statusText));
            }
            return data;
        })
        .then(result => {
            if (result.status === 'success') {
                renderUserDetail(result.data);
            } else {
                if (typeof window.showErpToast === 'function') {
                    window.showErpToast({ type: 'error', title: 'Gagal Memuat Detail', message: result.message || 'Gagal memuat detail akun pengguna.' });
                }
                closeModal('modalDetailUser');
            }
        })
        .catch(error => {
            if (typeof window.showErpToast === 'function') {
                window.showErpToast({ type: 'error', title: 'Terjadi Kesalahan', message: error.message || 'Gagal memuat detail akun pengguna.' });
            }
            closeModal('modalDetailUser');
        });
    }

    function renderUserDetail(data) {
        currentDetailUserData = data;
        document.getElementById('detailLoadingSpinner').style.display = 'none';
        document.getElementById('detailContentBody').style.display = 'block';

        // Avatar Initial
        const initial = (data.name || 'U').charAt(0).toUpperCase();
        document.getElementById('detailUserAvatar').innerText = initial;
        document.getElementById('detailModalTitle').innerText = data.name;
        document.getElementById('detailUserId').innerText = data.id;

        // Role badge styling (Monokrom Obsidian Slate)
        const roleBadge = document.getElementById('detailRoleBadge');
        roleBadge.innerText = data.role_cd;
        if (data.role_cd === 'SUPERADMIN') {
            roleBadge.style.background = '#0f172a';
            roleBadge.style.color = '#ffffff';
        } else {
            roleBadge.style.background = '#f1f5f9';
            roleBadge.style.color = '#334155';
        }

        // Status badge
        const statusBadge = document.getElementById('detailStatusBadge');
        if (data.active_st) {
            statusBadge.className = 'badge badge-success';
            statusBadge.innerText = 'Aktif';
        } else {
            statusBadge.className = 'badge badge-danger';
            statusBadge.innerText = 'Nonaktif';
        }

        // Credentials
        document.getElementById('detailNamaVal').innerText = data.name;
        document.getElementById('detailEmailVal').innerText = data.email;
        document.getElementById('detailRoleDesc').innerText = data.role_desc || data.role_cd;

        // Password container: HANYA Superadmin yang bisa melihat password
        const superadminBox = document.getElementById('superadminPasswordBox');
        const restrictedBox = document.getElementById('restrictedPasswordBox');
        const securityBadge = document.getElementById('detailSecurityBadge');
        const pwdInput = document.getElementById('detailPasswordInput');

        if (data.can_view_password) {
            superadminBox.style.display = 'block';
            restrictedBox.style.display = 'none';
            securityBadge.innerText = 'Privilese Superadmin';
            securityBadge.style.background = '#0f172a';
            securityBadge.style.color = '#ffffff';
            securityBadge.style.borderColor = '#0f172a';

            pwdInput.value = data.password || '';
            pwdInput.type = 'password';
            resetEyeIcon(false);
        } else {
            superadminBox.style.display = 'none';
            restrictedBox.style.display = 'block';
            securityBadge.innerText = 'Terkunci (Bukan Superadmin)';
            securityBadge.style.background = '#f1f5f9';
            securityBadge.style.color = '#64748b';
            securityBadge.style.borderColor = '#e2e8f0';
        }

        // Profil Karyawan
        const karyFilled = document.getElementById('detailKaryawanFilled');
        const karyEmpty = document.getElementById('detailKaryawanEmpty');
        if (data.karyawan) {
            karyFilled.style.display = 'block';
            karyEmpty.style.display = 'none';
            document.getElementById('detailKaryawanNama').innerText = data.karyawan.nama;
            document.getElementById('detailKaryawanNik').innerText = 'NIK: ' + data.karyawan.nik;
            document.getElementById('detailKaryawanDept').innerText = data.karyawan.departemen;
        } else {
            karyFilled.style.display = 'none';
            karyEmpty.style.display = 'block';
        }

        // Penugasan Gudang
        const gudangBox = document.getElementById('detailGudangsContainer');
        gudangBox.innerHTML = '';
        if (data.role_cd === 'SUPERADMIN') {
            gudangBox.innerHTML = '<div style="background: #f8fafc; border: 1px solid #cbd5e1; padding: 0.4rem 0.65rem; border-radius: 8px; font-size: 0.775rem; color: #0f172a; font-weight: 600;">Akses Penuh Seluruh Entitas &amp; Gudang</div>';
        } else if (data.gudangs && data.gudangs.length > 0) {
            data.gudangs.forEach(g => {
                const row = document.createElement('div');
                row.style.cssText = 'background: #f8fafc; border: 1px solid #e2e8f0; padding: 0.3rem 0.6rem; border-radius: 8px; font-size: 0.75rem; color: #0f172a; font-weight: 600;';
                row.textContent = g.nama + ' (' + g.kode + ')';
                gudangBox.appendChild(row);
            });
        } else if (data.default_gudang) {
            gudangBox.innerHTML = '<div style="background: #f8fafc; border: 1px solid #e2e8f0; padding: 0.3rem 0.6rem; border-radius: 8px; font-size: 0.75rem; color: #0f172a; font-weight: 600;">' + data.default_gudang + '</div>';
        } else {
            gudangBox.innerHTML = '<div style="background: #fffbeb; border: 1px solid #fde68a; padding: 0.35rem 0.6rem; border-radius: 8px; font-size: 0.75rem; color: #92400e;">Belum ditugaskan ke entitas atau gudang manapun.</div>';
        }

        // Permissions summary
        const permBox = document.getElementById('detailPermissionsChips');
        permBox.innerHTML = '';
        const perms = Array.isArray(data.permissions) ? data.permissions : [];
        document.getElementById('detailPermissionsCount').innerText = data.role_cd === 'SUPERADMIN' ? 'Full Access' : perms.length;

        if (data.role_cd === 'SUPERADMIN') {
            permBox.innerHTML = '<span style="background: #0f172a; color: #ffffff; border: 1px solid #0f172a; font-size: 0.725rem; font-weight: 700; padding: 0.25rem 0.65rem; border-radius: 6px;">SUPERADMIN: Akses Penuh ke Seluruh {{ count($modules) }} Modul ({{ count(\App\Services\Auth\PermissionService::getAllPermissionKeys()) }} Izin Operasional)</span>';
        } else if (perms.length > 0) {
            perms.forEach(p => {
                const chip = document.createElement('span');
                chip.style.cssText = 'background: #ffffff; color: #334155; border: 1px solid #cbd5e1; font-size: 0.685rem; font-weight: 600; padding: 0.2rem 0.5rem; border-radius: 4px; font-family: monospace;';
                chip.innerText = p;
                permBox.appendChild(chip);
            });
        } else {
            permBox.innerHTML = '<span style="color: #94a3b8; font-size: 0.75rem; font-style: italic;">Tidak ada hak akses aktif.</span>';
        }

        // Spesimen Tanda Tangan & Cap
        const sigFilled = document.getElementById('detailSignatureFilled');
        const sigEmpty = document.getElementById('detailSignatureEmpty');
        const sigBadge = document.getElementById('detailSignatureBadge');
        const sigImg = document.getElementById('detailSignatureImg');
        const sigFilename = document.getElementById('detailSignatureFilename');

        if (data.signature_path && data.signature_url) {
            if (sigFilled) sigFilled.style.display = 'flex';
            if (sigEmpty) sigEmpty.style.display = 'none';
            if (sigBadge) {
                sigBadge.innerText = 'Aktif Terpasang';
                sigBadge.style.background = '#dcfce7';
                sigBadge.style.color = '#15803d';
            }
            if (sigImg) sigImg.src = data.signature_url;
            if (sigFilename) sigFilename.innerText = data.signature_path;
        } else {
            if (sigFilled) sigFilled.style.display = 'none';
            if (sigEmpty) sigEmpty.style.display = 'block';
            if (sigBadge) {
                sigBadge.innerText = 'Belum Ada';
                sigBadge.style.background = '#f1f5f9';
                sigBadge.style.color = '#64748b';
            }
        }

        // Audit Trail Dates
        document.getElementById('detailCreatedAt').innerText = data.created_at;
        document.getElementById('detailUpdatedAt').innerText = data.updated_at;

        // Button Edit from Detail Modal
        document.getElementById('btnEditFromDetail').onclick = function() {
            closeModal('modalDetailUser');
            const assignedIds = (data.gudangs || []).map(g => g.id);
            editUser(data.id, data.name, data.email, data.karyawan ? data.karyawan.id : '', data.role_cd, data.default_gudang ? '' : '', assignedIds, data.signature_path);
        };
    }

    function toggleDetailPasswordVisibility() {
        const pwdInput = document.getElementById('detailPasswordInput');
        if (!pwdInput) return;
        const isPwd = pwdInput.type === 'password';
        pwdInput.type = isPwd ? 'text' : 'password';
        resetEyeIcon(isPwd);
    }

    function resetEyeIcon(isVisible) {
        const eyeIcon = document.getElementById('eyeDetailIcon');
        if (!eyeIcon) return;
        if (isVisible) {
            eyeIcon.innerHTML = '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l18 18"/>';
        } else {
            eyeIcon.innerHTML = '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>';
        }
    }

    function copyDetailPassword() {
        const pwdInput = document.getElementById('detailPasswordInput');
        if (!pwdInput || !pwdInput.value) return;
        navigator.clipboard.writeText(pwdInput.value).then(() => {
            const btn = document.getElementById('btnCopyDetailPwd');
            const origHtml = btn.innerHTML;
            btn.innerHTML = '<span>Tersalin</span>';
            btn.style.borderColor = '#0f172a';
            btn.style.color = '#0f172a';
            setTimeout(() => {
                btn.innerHTML = origHtml;
                btn.style.borderColor = '#cbd5e1';
                btn.style.color = '#334155';
            }, 2000);
        }).catch(err => {
            if (typeof window.showErpToast === 'function') {
                window.showErpToast({ type: 'error', title: 'Gagal Menyalin', message: String(err) });
            }
        });
    }
</script>
<script src="{{ asset('js/master/user/signature-picker.js') }}"></script>

{{-- MODALS DETAIL & HAPUS AKUN --}}
@include('master_data.user.partials.modal-detail')
@include('master_data.user.partials.modal-delete-user')
@endsection
