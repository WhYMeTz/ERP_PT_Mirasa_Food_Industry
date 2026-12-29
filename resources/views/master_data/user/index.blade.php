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
            <h1 class="brg-header-title">Manajemen Pengguna &amp; Hak Akses</h1>
            <p class="brg-header-subtitle">
                Pengaturan akun login, peran operasional, matriks izin, dan penugasan lokasi entitas atau gudang.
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
                                        <button type="button"
                                            class="action-dropdown-item"
                                            onclick="closeAllActionDropdowns(); openRolePermissionModal('{{ $item->role_cd }}')">
                                            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                                            <span>Atur Hak Akses ({{ $item->role_cd }})</span>
                                        </button>
                                    @endif

                                    <button type="button"
                                        class="action-dropdown-item"
                                        onclick='closeAllActionDropdowns(); editUser({{ $item->id }}, "{{ addslashes($item->name) }}", "{{ addslashes($item->email) }}", "{{ $item->karyawan_id ?? "" }}", "{{ $item->role_cd }}", "{{ $item->gudang_id ?? "" }}", @json($item->assignedGudangs->pluck("gudang_id")->toArray()), "{{ $item->signature_path ?? "" }}", @json($item->assignedLinis->pluck("lini_id")->toArray()))'>
                                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                        <span>Edit Akun Pengguna</span>
                                    </button>

                                    <div class="action-dropdown-divider"></div>

                                    <button type="button"
                                        class="action-dropdown-item danger-item"
                                        onclick="closeAllActionDropdowns(); openDeleteUserModal({{ $item->id }}, '{{ addslashes($item->name) }}', '{{ addslashes($item->email) }}', '{{ $item->role_cd }}')">
                                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                        <span>Nonaktifkan Akun</span>
                                    </button>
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

{{-- MODAL TAMBAH USER --}}
<div id="modalTambahUser" class="modal-backdrop">
    <div class="modal-dialog">
        <div class="modal-header">
            <h2 class="modal-title">Tambah Akun Pengguna & Hak Akses</h2>
            <button type="button" class="modal-close" onclick="closeModal('modalTambahUser')">&times;</button>
        </div>
        <form action="{{ route('admin.users.store') }}" method="POST" enctype="multipart/form-data">
            @csrf
            <div class="modal-body">
                <div class="form-group">
                    <label for="create_karyawan_id" class="form-label">Tautkan Profil Karyawan (Opsional)</label>
                    <select id="create_karyawan_id" name="karyawan_id" class="form-control" onchange="autoFillKaryawan(this)">
                        <option value="">-- Tanpa Karyawan (Akun Umum/Sistem) --</option>
                        @foreach ($karyawanList as $k)
                            <option value="{{ $k->karyawan_id }}" data-nama="{{ $k->karyawan_nm }}" data-email="{{ $k->email }}" data-dept="{{ $k->departemen_cd }}">
                                {{ $k->karyawan_nm }} ({{ $k->nik }} - {{ $k->departemen_cd }})
                            </option>
                        @endforeach
                    </select>
                    <small style="color: #64748b; font-size: 0.75rem;">Menghubungkan akun login dengan profil fisik staf PT Mirasa.</small>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                    <div class="form-group">
                        <label for="create_name" class="form-label">Nama Pengguna (Display) <span style="color:#ef4444;">*</span></label>
                        <input type="text" id="create_name" name="name" value="{{ old('name') }}" class="form-control" required placeholder="Contoh: Budi Produksi">
                    </div>
                    <div class="form-group">
                        <label for="create_email" class="form-label">Email Login <span style="color:#ef4444;">*</span></label>
                        <input type="email" id="create_email" name="email" value="{{ old('email') }}" class="form-control" required placeholder="Contoh: budi@mirasa.co.id">
                    </div>
                </div>

                <div class="form-group">
                    <label for="create_password" class="form-label">Password Login <span style="color:#ef4444;">*</span></label>
                    <input type="password" id="create_password" name="password" class="form-control" required minlength="6" placeholder="Minimal 6 karakter...">
                </div>

                <div class="form-group">
                    <label for="create_role_cd" class="form-label">Peran Hak Akses (Role) <span style="color:#ef4444;">*</span></label>
                    <select id="create_role_cd" name="role_cd" class="form-control" required>
                        @foreach ($roleList as $key => $label)
                            <option value="{{ $key }}" {{ old('role_cd', 'ADMIN_GUDANG') === $key ? 'selected' : '' }}>{{ $key }} - {{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="form-group" style="margin-top: 1rem;">
                    <label class="form-label" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.35rem;">
                        <span style="font-weight: 700; color: #0f172a;">🏢 Penugasan Perusahaan / Cabang (Pilih PT/CV yang Diizinkan)</span>
                        <span style="font-size: 0.75rem; color: #0284c7; font-weight: normal;">* Centang perusahaan yang diizinkan</span>
                    </label>
                    <div style="background: #f8fafc; border: 1px solid #cbd5e1; border-radius: 6px; padding: 0.75rem; display: grid; grid-template-columns: 1fr 1fr; gap: 0.5rem; max-height: 190px; overflow-y: auto;">
                        @foreach ($gudangList as $gdg)
                            <label style="display: flex; align-items: flex-start; gap: 0.5rem; margin: 0; cursor: pointer; font-size: 0.8125rem; color: #1e293b; background: #ffffff; padding: 0.45rem 0.6rem; border-radius: 4px; border: 1px solid #e2e8f0;">
                                <input type="checkbox" name="gudang_ids[]" value="{{ $gdg->gudang_id }}" class="create-gudang-checkbox" style="margin-top: 0.15rem;">
                                <div>
                                    <strong style="font-size: 0.8125rem; display: block; color: #0f172a;">{{ $gdg->display_name }}</strong>
                                    <span style="color: #64748b; font-size: 0.7rem;">Kode: {{ $gdg->gudang_cd }}</span>
                                </div>
                            </label>
                        @endforeach
                    </div>
                    <small style="color: #64748b; font-size: 0.75rem; margin-top: 0.25rem; display: block;">
                        💡 <strong>Isolasi Data:</strong> Pengguna ini hanya akan melihat stok, dokumen penerimaan, dan pengeluaran pada perusahaan/cabang yang dicentang. Data entitas lain tidak akan tercampur dan tidak terlihat.
                    </small>
                </div>

                <div class="form-group" style="margin-top: 1rem;">
                    <label class="form-label" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.35rem;">
                        <span style="font-weight: 700; color: #0f172a;">🏭 Penugasan Lini Produksi (Opsional - Isolasi per Lini)</span>
                        <span style="font-size: 0.75rem; color: #64748b; font-weight: normal;">* Kosongkan = akses semua lini</span>
                    </label>
                    <div style="background: #f8fafc; border: 1px solid #cbd5e1; border-radius: 6px; padding: 0.75rem; display: grid; grid-template-columns: 1fr 1fr; gap: 0.5rem; max-height: 160px; overflow-y: auto;">
                        @foreach (($liniList ?? []) as $ln)
                            <label style="display: flex; align-items: flex-start; gap: 0.5rem; margin: 0; cursor: pointer; font-size: 0.8125rem; color: #1e293b; background: #ffffff; padding: 0.45rem 0.6rem; border-radius: 4px; border: 1px solid #e2e8f0;">
                                <input type="checkbox" name="lini_ids[]" value="{{ $ln->lini_id }}" class="create-lini-checkbox" style="margin-top: 0.15rem;">
                                <div>
                                    <strong style="font-size: 0.8125rem; display: block; color: #0f172a;">{{ $ln->lini_nm }}</strong>
                                    <span style="color: #64748b; font-size: 0.7rem;">Kode: {{ $ln->lini_cd }}</span>
                                </div>
                            </label>
                        @endforeach
                    </div>
                </div>

                {{-- Tanda Tangan & Cap Spesimen --}}
                @include('master_data.user.partials.signature-picker', ['prefix' => 'create'])
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModal('modalTambahUser')">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan Akun Pengguna</button>
            </div>
        </form>
    </div>
</div>

{{-- MODAL EDIT USER --}}
<div id="modalEditUser" class="modal-backdrop">
    <div class="modal-dialog">
        <div class="modal-header">
            <h2 class="modal-title">Edit Akun Pengguna & Hak Akses</h2>
            <button type="button" class="modal-close" onclick="closeModal('modalEditUser')">&times;</button>
        </div>
        <form id="formEditUser" method="POST" enctype="multipart/form-data">
            @csrf
            @method('PUT')
            <input type="hidden" name="id" id="edit_user_id">
            <div class="modal-body">
                <div class="form-group">
                    <label for="edit_karyawan_id" class="form-label">Tautkan Profil Karyawan</label>
                    <select id="edit_karyawan_id" name="karyawan_id" class="form-control">
                        <option value="">-- Tanpa Karyawan (Akun Umum/Sistem) --</option>
                        @foreach ($karyawanList as $k)
                            <option value="{{ $k->karyawan_id }}">
                                {{ $k->karyawan_nm }} ({{ $k->nik }} - {{ $k->departemen_cd }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                    <div class="form-group">
                        <label for="edit_name" class="form-label">Nama Pengguna <span style="color:#ef4444;">*</span></label>
                        <input type="text" id="edit_name" name="name" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label for="edit_email" class="form-label">Email Login <span style="color:#ef4444;">*</span></label>
                        <input type="email" id="edit_email" name="email" class="form-control" required>
                    </div>
                </div>

                <div class="form-group">
                    <label for="edit_password" class="form-label">Ganti Password (Kosongkan jika tidak diubah)</label>
                    <input type="password" id="edit_password" name="password" class="form-control" minlength="6" placeholder="Isi hanya jika ingin ganti password...">
                </div>

                <div class="form-group">
                    <label for="edit_role_cd" class="form-label">Peran Hak Akses (Role) <span style="color:#ef4444;">*</span></label>
                    <select id="edit_role_cd" name="role_cd" class="form-control" required>
                        @foreach ($roleList as $key => $label)
                            <option value="{{ $key }}">{{ $key }} - {{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="form-group" style="margin-top: 1rem;">
                    <label class="form-label" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.35rem;">
                        <span style="font-weight: 700; color: #0f172a;">🏢 Penugasan Perusahaan / Cabang (Pilih PT/CV yang Diizinkan)</span>
                        <span style="font-size: 0.75rem; color: #0284c7; font-weight: normal;">* Centang perusahaan yang diizinkan</span>
                    </label>
                    <div style="background: #f8fafc; border: 1px solid #cbd5e1; border-radius: 6px; padding: 0.75rem; display: grid; grid-template-columns: 1fr 1fr; gap: 0.5rem; max-height: 190px; overflow-y: auto;">
                        @foreach ($gudangList as $gdg)
                            <label style="display: flex; align-items: flex-start; gap: 0.5rem; margin: 0; cursor: pointer; font-size: 0.8125rem; color: #1e293b; background: #ffffff; padding: 0.45rem 0.6rem; border-radius: 4px; border: 1px solid #e2e8f0;">
                                <input type="checkbox" name="gudang_ids[]" value="{{ $gdg->gudang_id }}" class="edit-gudang-checkbox" id="edit_gudang_{{ $gdg->gudang_id }}" style="margin-top: 0.15rem;">
                                <div>
                                    <strong style="font-size: 0.8125rem; display: block; color: #0f172a;">{{ $gdg->display_name }}</strong>
                                    <span style="color: #64748b; font-size: 0.7rem;">Kode: {{ $gdg->gudang_cd }}</span>
                                </div>
                            </label>
                        @endforeach
                    </div>
                    <small style="color: #64748b; font-size: 0.75rem; margin-top: 0.25rem; display: block;">
                        💡 <strong>Isolasi Data:</strong> Pengguna ini hanya akan melihat stok, dokumen penerimaan, dan pengeluaran pada perusahaan/cabang yang dicentang. Data entitas lain tidak akan tercampur dan tidak terlihat.
                    </small>
                </div>

                <div class="form-group" style="margin-top: 1rem;">
                    <label class="form-label" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.35rem;">
                        <span style="font-weight: 700; color: #0f172a;">🏭 Penugasan Lini Produksi (Opsional - Isolasi per Lini)</span>
                        <span style="font-size: 0.75rem; color: #64748b; font-weight: normal;">* Kosongkan = akses semua lini</span>
                    </label>
                    <input type="hidden" name="lini_ids[]" value="">
                    <div style="background: #f8fafc; border: 1px solid #cbd5e1; border-radius: 6px; padding: 0.75rem; display: grid; grid-template-columns: 1fr 1fr; gap: 0.5rem; max-height: 160px; overflow-y: auto;">
                        @foreach (($liniList ?? []) as $ln)
                            <label style="display: flex; align-items: flex-start; gap: 0.5rem; margin: 0; cursor: pointer; font-size: 0.8125rem; color: #1e293b; background: #ffffff; padding: 0.45rem 0.6rem; border-radius: 4px; border: 1px solid #e2e8f0;">
                                <input type="checkbox" name="lini_ids[]" value="{{ $ln->lini_id }}" class="edit-lini-checkbox" id="edit_lini_{{ $ln->lini_id }}" style="margin-top: 0.15rem;">
                                <div>
                                    <strong style="font-size: 0.8125rem; display: block; color: #0f172a;">{{ $ln->lini_nm }}</strong>
                                    <span style="color: #64748b; font-size: 0.7rem;">Kode: {{ $ln->lini_cd }}</span>
                                </div>
                            </label>
                        @endforeach
                    </div>
                </div>

                {{-- Tanda Tangan & Cap Spesimen --}}
                @include('master_data.user.partials.signature-picker', ['prefix' => 'edit'])
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModal('modalEditUser')">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>

{{-- MODAL POPUP ATUR HAK AKSES PERAN --}}
<div id="modalAturIzinPeran" class="modal-backdrop" style="align-items: flex-start; padding: 1.5rem 1rem; overflow-y: auto;">
    <div class="modal-dialog" style="max-width: 980px; width: 100%; max-height: calc(100vh - 3rem); display: flex; flex-direction: column; border-radius: 16px; overflow: hidden; margin: 0 auto; box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.4); border: 1.5px solid #cbd5e1;">
        <div class="modal-header" style="background: linear-gradient(135deg, #0284c7 0%, #0f172a 100%); color: #ffffff; padding: 1.15rem 1.75rem; flex-shrink: 0;">
            <div>
                <h2 class="modal-title" style="display: flex; align-items: center; gap: 0.65rem; color: #ffffff; font-size: 1.25rem;">
                    <span>🛡️ Pengaturan Hak Akses Peran:</span>
                    <span id="labelModalRoleName" style="background: rgba(255,255,255,0.2); padding: 0.2rem 0.75rem; border-radius: 8px; font-weight: 800;">Admin Gudang</span>
                </h2>
                <p style="font-size: 0.8rem; color: rgba(255,255,255,0.85); margin-top: 0.25rem;">
                    Matriks Alur Kerja Pabrik: Setiap fitur terpadu dalam satu baris dengan kontrol <strong>Lihat</strong>, <strong>Input</strong>, <strong>Edit</strong>, dan <strong>Hapus</strong>.
                </p>
            </div>
            <button type="button" class="modal-close" onclick="closeModal('modalAturIzinPeran')" style="color: #ffffff; font-size: 1.75rem;">&times;</button>
        </div>

        <form action="{{ route('admin.users.permissions.update') }}" method="POST" style="display: flex; flex-direction: column; overflow: hidden; height: 100%; flex: 1 1 auto; margin: 0;">
            @csrf
            <input type="hidden" id="modal_single_role" name="single_role" value="ADMIN_GUDANG">

            {{-- STICKY CONTROL BAR (PILIHAN ROLE & FILTER KATEGORI) --}}
            <div style="background: #ffffff; padding: 1rem 1.75rem 0.75rem; border-bottom: 1.5px solid #e2e8f0; flex-shrink: 0; display: flex; flex-direction: column; gap: 0.75rem;">
                {{-- ROLE TABS DI DALAM POPUP --}}
                <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 0.5rem;">
                    <div style="display: flex; align-items: center; gap: 0.65rem;">
                        <span style="font-size: 0.75rem; font-weight: 800; color: #64748b; text-transform: uppercase; letter-spacing: 0.05em;">
                            PILIH PERAN (ROLE):
                        </span>
                        <button type="button" onclick="openModal('modalTambahRole')" class="btn btn-secondary btn-sm" style="font-size: 0.725rem; font-weight: 700; padding: 0.2rem 0.6rem; color: #0284c7; border: 1.5px dashed #0284c7; background: #f0f9ff; border-radius: 6px; cursor: pointer; display: inline-flex; align-items: center; gap: 0.25rem;" title="Tambah Peran Baru">
                            <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                            <span>Tambah Role</span>
                        </button>
                    </div>
                    <div style="display: flex; gap: 0.35rem; flex-wrap: wrap; background: #f1f5f9; padding: 0.3rem; border-radius: 8px;">
                        @foreach ($matrix as $roleKey => $roleInfo)
                            <button type="button" 
                                    id="btnRoleTab_{{ $roleKey }}" 
                                    onclick="switchRoleInModal('{{ $roleKey }}')"
                                    class="role-tab-btn"
                                    style="padding: 0.35rem 0.85rem; font-size: 0.8rem; border-radius: 6px; font-weight: 700; border: none; cursor: pointer; transition: all 0.2s; background: transparent; color: #475569;">
                                {{ $roleKey }}
                            </button>
                        @endforeach
                    </div>
                </div>

                {{-- FILTER KATEGORI MODUL ALUR KERJA --}}
                <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 0.5rem; padding-top: 0.4rem; border-top: 1px dashed #e2e8f0;">
                    <div style="display: flex; gap: 0.35rem; flex-wrap: wrap;" id="permCategoryFilterNav">
                        <button type="button" onclick="filterModalCategory('ALL', this)" class="cat-filter-btn" style="font-size: 0.775rem; font-weight: 800; padding: 0.35rem 0.75rem; border-radius: 6px; border: 1.5px solid #0284c7; background: #0284c7; color: #ffffff; cursor: pointer; transition: all 0.15s;">
                            ✨ Semua Modul
                        </button>
                        <button type="button" onclick="filterModalCategory('INBOUND', this)" class="cat-filter-btn" style="font-size: 0.775rem; font-weight: 800; padding: 0.35rem 0.75rem; border-radius: 6px; border: 1.5px solid #cbd5e1; background: #ffffff; color: #475569; cursor: pointer; transition: all 0.15s;">
                            🚚 Inbound
                        </button>
                        <button type="button" onclick="filterModalCategory('GUDANG', this)" class="cat-filter-btn" style="font-size: 0.775rem; font-weight: 800; padding: 0.35rem 0.75rem; border-radius: 6px; border: 1.5px solid #cbd5e1; background: #ffffff; color: #475569; cursor: pointer; transition: all 0.15s;">
                            📦 Gudang Bahan
                        </button>
                        <button type="button" onclick="filterModalCategory('PRODUKSI', this)" class="cat-filter-btn" style="font-size: 0.775rem; font-weight: 800; padding: 0.35rem 0.75rem; border-radius: 6px; border: 1.5px solid #cbd5e1; background: #ffffff; color: #475569; cursor: pointer; transition: all 0.15s;">
                            🏭 Produksi Pabrik
                        </button>
                        <button type="button" onclick="filterModalCategory('STOK_PRODUKSI', this)" class="cat-filter-btn" style="font-size: 0.775rem; font-weight: 800; padding: 0.35rem 0.75rem; border-radius: 6px; border: 1.5px solid #cbd5e1; background: #ffffff; color: #475569; cursor: pointer; transition: all 0.15s;">
                            🗃️ Stok Hasil Produksi
                        </button>
                        <button type="button" onclick="filterModalCategory('PENJUALAN', this)" class="cat-filter-btn" style="font-size: 0.775rem; font-weight: 800; padding: 0.35rem 0.75rem; border-radius: 6px; border: 1.5px solid #cbd5e1; background: #ffffff; color: #475569; cursor: pointer; transition: all 0.15s;">
                            🛒 Penjualan
                        </button>
                        <button type="button" onclick="filterModalCategory('MASTER', this)" class="cat-filter-btn" style="font-size: 0.775rem; font-weight: 800; padding: 0.35rem 0.75rem; border-radius: 6px; border: 1.5px solid #cbd5e1; background: #ffffff; color: #475569; cursor: pointer; transition: all 0.15s;">
                            📁 Master Data
                        </button>
                    </div>

                    {{-- QUICK SELECT ALL / DESELECT ALL --}}
                    <div style="display: flex; gap: 0.4rem;">
                        <button type="button" onclick="toggleAllModalCheckboxes(true)" class="btn btn-secondary btn-sm" style="font-size: 0.75rem; padding: 0.25rem 0.6rem; font-weight: 700; border-radius: 6px;">
                            ✓ Centang Semua
                        </button>
                        <button type="button" onclick="toggleAllModalCheckboxes(false)" class="btn btn-secondary btn-sm" style="font-size: 0.75rem; padding: 0.25rem 0.6rem; font-weight: 700; border-radius: 6px;">
                            ✕ Kosongkan
                        </button>
                    </div>
                </div>
            </div>

            {{-- SCROLLABLE PERMISSIONS CONTAINER (MODULE-BASED MATRIX TABLES) --}}
            <div class="modal-body" style="padding: 1.25rem 1.75rem; flex: 1 1 auto; overflow-y: auto; max-height: calc(100vh - 290px); background: #f8fafc;">
                <div style="display: flex; flex-direction: column; gap: 1.25rem;">
                    @foreach ($modules as $modKey => $group)
                        <div class="perm-category-block" data-category="{{ $group['group_key'] ?? $modKey }}" style="background: #ffffff; border: 1.5px solid {{ $group['border_color'] ?? '#e2e8f0' }}; border-radius: 12px; overflow: hidden; box-shadow: 0 1px 3px rgba(0,0,0,0.04);">
                            {{-- HEADER DOMAIN GRUP --}}
                            <div style="background: {{ $group['bg_color'] ?? '#f8fafc' }}; padding: 0.75rem 1.15rem; border-bottom: 1.5px solid {{ $group['border_color'] ?? '#e2e8f0' }}; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.5rem;">
                                <div>
                                    <div style="display: flex; align-items: center; gap: 0.5rem;">
                                        <span style="font-weight: 800; font-size: 0.925rem; color: #0f172a;">
                                            {{ $group['group_title'] ?? $modKey }}
                                        </span>
                                        <span style="font-size: 0.675rem; font-weight: 800; background: #ffffff; color: {{ $group['badge_color'] ?? '#334155' }}; padding: 0.15rem 0.5rem; border-radius: 6px; border: 1px solid {{ $group['border_color'] ?? '#cbd5e1' }};">
                                            {{ count($group['modules'] ?? []) }} Fitur
                                        </span>
                                    </div>
                                    <div style="font-size: 0.75rem; color: #64748b; margin-top: 0.15rem;">
                                        {{ $group['group_desc'] ?? '' }}
                                    </div>
                                </div>
                                <button type="button" 
                                        onclick="toggleGroupPermissions('{{ $group['group_key'] ?? $modKey }}')" 
                                        class="btn btn-secondary btn-sm" 
                                        style="font-size: 0.725rem; padding: 0.2rem 0.65rem; border-radius: 6px; font-weight: 700; background: #ffffff;">
                                    ⚡ Toggle Grup Ini
                                </button>
                            </div>

                            {{-- TABEL MATRIKS FITUR DENGAN AKSI LENGKAP --}}
                            <div style="overflow-x: auto;">
                                <table style="width: 100%; border-collapse: collapse; font-size: 0.8125rem;">
                                    <thead>
                                        <tr style="background: #f8fafc; border-bottom: 1px solid #e2e8f0; color: #475569; font-size: 0.725rem; text-transform: uppercase; letter-spacing: 0.04em;">
                                            <th style="padding: 0.6rem 1rem; text-align: left; font-weight: 700;">Fitur &amp; Keterangan Modul</th>
                                            <th style="padding: 0.6rem 0.5rem; text-align: center; width: 90px; font-weight: 700; color: #0284c7;">👁️ Lihat</th>
                                            <th style="padding: 0.6rem 0.5rem; text-align: center; width: 90px; font-weight: 700; color: #16a34a;">➕ Input</th>
                                            <th style="padding: 0.6rem 0.5rem; text-align: center; width: 90px; font-weight: 700; color: #d97706;">✏️ Edit</th>
                                            <th style="padding: 0.6rem 0.5rem; text-align: center; width: 90px; font-weight: 700; color: #dc2626;">🗑️ Hapus</th>
                                            <th style="padding: 0.6rem 0.75rem; text-align: center; width: 95px; font-weight: 700;">Aksi Baris</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($group['modules'] ?? [] as $subKey => $subMod)
                                            <tr style="border-bottom: 1px solid #f1f5f9; transition: background 0.15s;" onmouseover="this.style.backgroundColor='#fafafa';" onmouseout="this.style.backgroundColor='#ffffff';">
                                                <td style="padding: 0.65rem 1rem;">
                                                    <div style="font-weight: 700; color: #0f172a; font-size: 0.835rem;">
                                                        {{ $subMod['label'] }}
                                                    </div>
                                                    <div style="font-size: 0.72rem; color: #64748b; margin-top: 0.15rem; line-height: 1.35;">
                                                        {{ $subMod['desc'] }}
                                                    </div>
                                                </td>

                                                {{-- 1. LIHAT (VIEW) --}}
                                                @php $actView = $subMod['actions']['view'] ?? null; @endphp
                                                <td style="padding: 0.45rem 0.5rem; text-align: center; vertical-align: middle;">
                                                    @if ($actView)
                                                        <label style="display: inline-flex; align-items: center; justify-content: center; cursor: pointer; padding: 0.2rem;" title="{{ $actView['label'] }} ({{ $actView['key'] }})">
                                                            <input type="checkbox" 
                                                                   class="modal-perm-checkbox perm-sub-{{ $subKey }}" 
                                                                   id="chk_perm_{{ $actView['key'] }}" 
                                                                   name="permissions[]" 
                                                                   value="{{ $actView['key'] }}" 
                                                                   style="width: 18px; height: 18px; accent-color: #0284c7; cursor: pointer;">
                                                        </label>
                                                    @else
                                                        <span style="color: #cbd5e1; font-weight: bold;">—</span>
                                                    @endif
                                                </td>

                                                {{-- 2. INPUT / CREATE --}}
                                                @php $actCreate = $subMod['actions']['create'] ?? null; @endphp
                                                <td style="padding: 0.45rem 0.5rem; text-align: center; vertical-align: middle;">
                                                    @if ($actCreate)
                                                        <label style="display: inline-flex; align-items: center; justify-content: center; cursor: pointer; padding: 0.2rem;" title="{{ $actCreate['label'] }} ({{ $actCreate['key'] }})">
                                                            <input type="checkbox" 
                                                                   class="modal-perm-checkbox perm-sub-{{ $subKey }}" 
                                                                   id="chk_perm_{{ $actCreate['key'] }}" 
                                                                   name="permissions[]" 
                                                                   value="{{ $actCreate['key'] }}" 
                                                                   style="width: 18px; height: 18px; accent-color: #16a34a; cursor: pointer;">
                                                        </label>
                                                    @else
                                                        <span style="color: #cbd5e1; font-weight: bold;">—</span>
                                                    @endif
                                                </td>

                                                {{-- 3. EDIT --}}
                                                @php $actEdit = $subMod['actions']['edit'] ?? null; @endphp
                                                <td style="padding: 0.45rem 0.5rem; text-align: center; vertical-align: middle;">
                                                    @if ($actEdit)
                                                        <label style="display: inline-flex; align-items: center; justify-content: center; cursor: pointer; padding: 0.2rem;" title="{{ $actEdit['label'] }} ({{ $actEdit['key'] }})">
                                                            <input type="checkbox" 
                                                                   class="modal-perm-checkbox perm-sub-{{ $subKey }}" 
                                                                   id="chk_perm_{{ $actEdit['key'] }}" 
                                                                   name="permissions[]" 
                                                                   value="{{ $actEdit['key'] }}" 
                                                                   style="width: 18px; height: 18px; accent-color: #d97706; cursor: pointer;">
                                                        </label>
                                                    @else
                                                        <span style="color: #cbd5e1; font-weight: bold;">—</span>
                                                    @endif
                                                </td>

                                                {{-- 4. HAPUS / DELETE / VOID --}}
                                                @php $actDelete = $subMod['actions']['delete'] ?? null; @endphp
                                                <td style="padding: 0.45rem 0.5rem; text-align: center; vertical-align: middle;">
                                                    @if ($actDelete)
                                                        <label style="display: inline-flex; align-items: center; justify-content: center; cursor: pointer; padding: 0.2rem;" title="{{ $actDelete['label'] }} ({{ $actDelete['key'] }})">
                                                            <input type="checkbox" 
                                                                   class="modal-perm-checkbox perm-sub-{{ $subKey }}" 
                                                                   id="chk_perm_{{ $actDelete['key'] }}" 
                                                                   name="permissions[]" 
                                                                   value="{{ $actDelete['key'] }}" 
                                                                   style="width: 18px; height: 18px; accent-color: #dc2626; cursor: pointer;">
                                                        </label>
                                                    @else
                                                        <span style="color: #cbd5e1; font-weight: bold;">—</span>
                                                    @endif
                                                </td>

                                                {{-- AKSI TOGGLE BARIS --}}
                                                <td style="padding: 0.45rem 0.75rem; text-align: center; vertical-align: middle;">
                                                    <button type="button" 
                                                            onclick="toggleRowPermissions('{{ $subKey }}')" 
                                                            class="btn btn-secondary btn-sm" 
                                                            style="font-size: 0.7rem; padding: 0.2rem 0.55rem; border-radius: 5px; font-weight: 700; white-space: nowrap;">
                                                        Pilih Baris
                                                    </button>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            {{-- FIXED BOTTOM FOOTER --}}
            <div class="modal-footer" style="padding: 1rem 1.75rem; border-top: 1.5px solid #e2e8f0; display: flex; justify-content: space-between; align-items: center; background: #ffffff; flex-shrink: 0;">
                <button type="button" class="btn btn-secondary" onclick="closeModal('modalAturIzinPeran')" style="border-radius: 8px;">
                    Batal
                </button>
                <button type="submit" class="btn btn-primary" style="padding: 0.65rem 1.75rem; font-weight: 800; border-radius: 8px; background: #0284c7; border-color: #0284c7; box-shadow: 0 2px 4px rgba(2, 132, 199, 0.25);">
                    💾 Simpan Hak Akses <span id="btnModalRoleName"></span>
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    const rolePermissionMatrix = @json($matrix);

    function openRolePermissionModal(roleCd) {
        if (!roleCd || roleCd === 'SUPERADMIN') {
            roleCd = 'ADMIN_GUDANG';
        }
        switchRoleInModal(roleCd);
        filterModalCategory('ALL', document.querySelector('.cat-filter-btn'));
        openModal('modalAturIzinPeran');
    }

    function switchRoleInModal(roleCd) {
        document.getElementById('modal_single_role').value = roleCd;
        
        const roleData = rolePermissionMatrix[roleCd] || { name: roleCd, permissions: {} };
        document.getElementById('labelModalRoleName').textContent = roleData.name || roleCd;
        document.getElementById('btnModalRoleName').textContent = `(${roleCd})`;

        // Update tabs styling
        document.querySelectorAll('.role-tab-btn').forEach(btn => {
            btn.style.background = 'transparent';
            btn.style.color = '#475569';
            btn.style.boxShadow = 'none';
        });
        const activeBtn = document.getElementById('btnRoleTab_' + roleCd);
        if (activeBtn) {
            activeBtn.style.background = '#ffffff';
            activeBtn.style.color = '#0284c7';
            activeBtn.style.boxShadow = '0 1px 3px rgba(0,0,0,0.1)';
        }

        // Update checkboxes
        const activePerms = roleData.permissions || {};
        document.querySelectorAll('.modal-perm-checkbox').forEach(chk => {
            const permKey = chk.value;
            chk.checked = !!activePerms[permKey];
        });
    }

    function filterModalCategory(catKey, btn) {
        document.querySelectorAll('.cat-filter-btn').forEach(b => {
            b.style.background = '#ffffff';
            b.style.borderColor = '#cbd5e1';
            b.style.color = '#475569';
        });

        if (btn) {
            btn.style.background = '#0284c7';
            btn.style.borderColor = '#0284c7';
            btn.style.color = '#ffffff';
        }

        document.querySelectorAll('.perm-category-block').forEach(block => {
            if (catKey === 'ALL' || block.getAttribute('data-category') === catKey) {
                block.style.display = 'block';
            } else {
                block.style.display = 'none';
            }
        });
    }

    function toggleAllModalCheckboxes(check) {
        document.querySelectorAll('.perm-category-block').forEach(block => {
            if (block.style.display !== 'none') {
                block.querySelectorAll('.modal-perm-checkbox').forEach(chk => {
                    chk.checked = check;
                });
            }
        });
    }

    function toggleRowPermissions(subKey) {
        const checkboxes = document.querySelectorAll('.perm-sub-' + subKey);
        if (checkboxes.length === 0) return;
        const anyUnchecked = Array.from(checkboxes).some(c => !c.checked);
        checkboxes.forEach(c => c.checked = anyUnchecked);
    }

    function toggleGroupPermissions(groupKey) {
        const block = document.querySelector('.perm-category-block[data-category="' + groupKey + '"]');
        if (!block) return;
        const checkboxes = block.querySelectorAll('.modal-perm-checkbox');
        if (checkboxes.length === 0) return;
        const anyUnchecked = Array.from(checkboxes).some(c => !c.checked);
        checkboxes.forEach(c => c.checked = anyUnchecked);
    }

    function autoFillKaryawan(selectElem) {
        const option = selectElem.options[selectElem.selectedIndex];
        if (option && option.value) {
            const nama = option.getAttribute('data-nama');
            const email = option.getAttribute('data-email');
            const dept = option.getAttribute('data-dept');

            if (nama) document.getElementById('create_name').value = nama;
            if (email) document.getElementById('create_email').value = email;

            // Auto match role based on department
            const roleSelect = document.getElementById('create_role_cd');
            if (dept === 'PRODUKSI') roleSelect.value = 'STAFF_PRODUKSI';
            else if (dept === 'GUDANG') roleSelect.value = 'ADMIN_GUDANG';
            else if (dept === 'PURCHASING') roleSelect.value = 'PURCHASING';
            else if (dept === 'FINANCE') roleSelect.value = 'FINANCE';
            else if (dept === 'QC') roleSelect.value = 'QC';
            else if (dept === 'MANAJEMEN') roleSelect.value = 'SUPERADMIN';
        }
    }

    function editUser(id, name, email, karyawanId, role, gudangId, assignedGudangIds, signaturePath, assignedLiniIds) {
        document.getElementById('formEditUser').action = '{{ url("pengguna-sistem") }}/' + id;
        document.getElementById('edit_user_id').value = id;
        document.getElementById('edit_name').value = name;
        document.getElementById('edit_email').value = email;
        document.getElementById('edit_karyawan_id').value = karyawanId || '';
        document.getElementById('edit_role_cd').value = role;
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

    function editRoleData(id, code, name, desc) {
        closeModal('modalKelolaRoles');
        document.getElementById('edit_role_code').value = code;
        document.getElementById('edit_role_name').value = name;
        document.getElementById('edit_role_desc').value = desc;
        document.getElementById('formEditRole').action = '{{ url("pengguna-sistem/roles") }}/' + id;
        openModal('modalEditRole');
    }

    function openDeleteRoleModal(id, code, name, userCount) {
        closeModal('modalKelolaRoles');
        document.getElementById('deleteRoleCode').innerText = code;
        document.getElementById('deleteRoleName').innerText = name;
        const btn = document.getElementById('btnConfirmDeleteRole');
        const warning = document.getElementById('deleteRoleWarning');

        if (userCount > 0) {
            warning.innerHTML = '<span style="color: #dc2626; font-size: 0.8rem; font-weight: 700; display: block; line-height: 1.4;">' +
                '❌ Tidak dapat dihapus: Masih terdapat ' + userCount + ' akun pengguna yang menggunakan peran ini. Ubah peran pengguna terlebih dahulu.' +
                '</span>';
            btn.disabled = true;
            btn.style.opacity = '0.5';
            btn.style.cursor = 'not-allowed';
        } else {
            warning.innerHTML = '<small style="color: #dc2626; font-size: 0.75rem; display: block; line-height: 1.4;">' +
                '⚠️ Peran yang dihapus tidak akan muncul lagi di pilihan pembuatan akun baru dan matriks perizinan.' +
                '</small>';
            btn.disabled = false;
            btn.style.opacity = '1';
            btn.style.cursor = 'pointer';
        }

        document.getElementById('formDeleteRole').action = '{{ url("pengguna-sistem/roles") }}/' + id;
        openModal('modalDeleteRole');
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
                alert(result.message || 'Gagal memuat detail akun pengguna.');
                closeModal('modalDetailUser');
            }
        })
        .catch(error => {
            console.error('Error detail user:', error);
            alert('Terjadi kesalahan saat memuat detail akun pengguna: ' + error.message);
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

        // Role badge styling
        const roleBadge = document.getElementById('detailRoleBadge');
        roleBadge.innerText = data.role_cd;
        let roleBg = '#fee2e2'; let roleClr = '#991b1b';
        if (data.role_cd === 'STAFF_PRODUKSI') { roleBg = '#ffedd5'; roleClr = '#c2410c'; }
        else if (data.role_cd === 'ADMIN_GUDANG') { roleBg = '#e0f2fe'; roleClr = '#0369a1'; }
        else if (data.role_cd === 'PURCHASING') { roleBg = '#fef3c7'; roleClr = '#92400e'; }
        else if (data.role_cd === 'FINANCE') { roleBg = '#dcfce7'; roleClr = '#15803d'; }
        else if (data.role_cd === 'QC') { roleBg = '#f3e8ff'; roleClr = '#7e22ce'; }
        roleBadge.style.background = roleBg;
        roleBadge.style.color = roleClr;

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
            securityBadge.innerText = '🔓 Privilese Superadmin';
            securityBadge.style.background = '#fef2f2';
            securityBadge.style.color = '#dc2626';
            securityBadge.style.borderColor = '#fecaca';

            pwdInput.value = data.password || 'password123';
            pwdInput.type = 'password';
            resetEyeIcon(false);
        } else {
            superadminBox.style.display = 'none';
            restrictedBox.style.display = 'block';
            securityBadge.innerText = '🔒 Terkunci (Bukan Superadmin)';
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
            gudangBox.innerHTML = '<div style="background: #fef2f2; border: 1px solid #fecaca; padding: 0.35rem 0.6rem; border-radius: 6px; font-size: 0.775rem; color: #991b1b; font-weight: 700; display: flex; align-items: center; gap: 6px;"><span>🌐</span> Akses Bebas Seluruh Perusahaan & Gudang</div>';
        } else if (data.gudangs && data.gudangs.length > 0) {
            data.gudangs.forEach(g => {
                const row = document.createElement('div');
                row.style.cssText = 'background: #f0fdf4; border: 1px solid #bbf7d0; padding: 0.25rem 0.5rem; border-radius: 6px; font-size: 0.75rem; color: #166534; font-weight: 600; display: flex; align-items: center; gap: 5px;';
                row.innerHTML = '<span>🔒</span> <span>' + g.nama + ' (' + g.kode + ')</span>';
                gudangBox.appendChild(row);
            });
        } else if (data.default_gudang) {
            gudangBox.innerHTML = '<div style="background: #f0fdf4; border: 1px solid #bbf7d0; padding: 0.25rem 0.5rem; border-radius: 6px; font-size: 0.75rem; color: #166534; font-weight: 600; display: flex; align-items: center; gap: 5px;"><span>🔒</span> <span>' + data.default_gudang + '</span></div>';
        } else {
            gudangBox.innerHTML = '<div style="background: #fff7ed; border: 1px solid #fed7aa; padding: 0.25rem 0.5rem; border-radius: 6px; font-size: 0.75rem; color: #c2410c; font-style: italic;">⚠️ Belum ditugaskan ke cabang manapun.</div>';
        }

        // Permissions summary
        const permBox = document.getElementById('detailPermissionsChips');
        permBox.innerHTML = '';
        const perms = Array.isArray(data.permissions) ? data.permissions : [];
        document.getElementById('detailPermissionsCount').innerText = data.role_cd === 'SUPERADMIN' ? 'Full Access' : perms.length;

        if (data.role_cd === 'SUPERADMIN') {
            permBox.innerHTML = '<span style="background: #fee2e2; color: #991b1b; border: 1px solid #fca5a5; font-size: 0.725rem; font-weight: 800; padding: 0.25rem 0.65rem; border-radius: 6px;">⭐ SUPERADMIN: Hak Akses Penuh ke Seluruh 6 Modul Pabrik (Bypass Otorisasi)</span>';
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
            btn.innerHTML = '<span>✅ Tersalin!</span>';
            btn.style.borderColor = '#22c55e';
            btn.style.color = '#15803d';
            setTimeout(() => {
                btn.innerHTML = origHtml;
                btn.style.borderColor = '#cbd5e1';
                btn.style.color = '#334155';
            }, 2000);
        }).catch(err => {
            alert('Gagal menyalin kata sandi: ' + err);
        });
    }
</script>
<script src="{{ asset('js/master/user/signature-picker.js') }}"></script>

{{-- MODALS KELOLA PERAN & DETAIL AKUN --}}
@include('master_data.user.partials.modal-role-create')
@include('master_data.user.partials.modal-role-manage')
@include('master_data.user.partials.modal-role-edit')
@include('master_data.user.partials.modal-role-delete')
@include('master_data.user.partials.modal-detail')
@include('master_data.user.partials.modal-delete-user')
@endsection
