@extends('layouts.app')

@section('title', 'Master Data Satuan - ERP PT Mirasa')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/master/barang/barang-index.css') }}?v={{ file_exists(public_path('css/master/barang/barang-index.css')) ? filemtime(public_path('css/master/barang/barang-index.css')) : time() }}">
    <link rel="stylesheet" href="{{ asset('css/master/satuan/satuan-index.css') }}?v={{ file_exists(public_path('css/master/satuan/satuan-index.css')) ? filemtime(public_path('css/master/satuan/satuan-index.css')) : time() }}">
    <style>
        .sat-code-chip {
            display: inline-block;
            padding: 0.22rem 0.6rem;
            border-radius: 6px;
            font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
            font-size: 0.775rem;
            font-weight: 700;
            background: #f1f5f9;
            color: #0f172a;
            border: 1px solid #e2e8f0;
            white-space: nowrap;
        }
        .sat-toggle-wrap {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            cursor: pointer;
            user-select: none;
        }
        .sat-toggle-wrap.is-locked {
            cursor: not-allowed;
            opacity: 0.65;
        }
        .sat-toggle-input {
            position: absolute;
            opacity: 0;
            width: 0;
            height: 0;
            pointer-events: none;
        }
        .sat-toggle-track {
            position: relative;
            width: 34px;
            height: 19px;
            border-radius: 9999px;
            background: #cbd5e1;
            transition: background-color 0.16s ease;
            flex-shrink: 0;
        }
        .sat-toggle-track::after {
            content: '';
            position: absolute;
            top: 2px;
            left: 2px;
            width: 15px;
            height: 15px;
            border-radius: 50%;
            background: #ffffff;
            box-shadow: 0 1px 2px rgba(15, 23, 42, 0.25);
            transition: transform 0.16s ease;
        }
        .sat-toggle-input:checked + .sat-toggle-track {
            background: #10b981;
        }
        .sat-toggle-input:checked + .sat-toggle-track::after {
            transform: translateX(15px);
        }
        .sat-toggle-label {
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            font-size: 0.8rem;
            font-weight: 700;
            color: #059669;
            min-width: 60px;
            white-space: nowrap;
        }
        .sat-toggle-label::before {
            content: '';
            width: 7px;
            height: 7px;
            border-radius: 50%;
            background: #10b981;
            box-shadow: 0 0 0 3px rgba(16, 185, 129, 0.2);
            flex-shrink: 0;
        }
        .sat-toggle-label.is-off {
            color: #94a3b8;
        }
        .sat-toggle-label.is-off::before {
            background: #cbd5e1;
            box-shadow: 0 0 0 3px rgba(148, 163, 184, 0.2);
        }
        .brg-modal-dialog .form-control.is-invalid {
            border-color: #dc2626 !important;
            background-color: #fef2f2 !important;
            box-shadow: 0 0 0 3px rgba(220, 38, 38, 0.12) !important;
        }
        .brg-modal-dialog .field-error-text {
            display: block;
            margin-top: 0.3rem;
            font-size: 0.725rem;
            font-weight: 600;
            color: #dc2626;
            line-height: 1.35;
        }
    </style>
@endpush

@section('content')
<div class="brg-page-wrapper">
    {{-- 1. TOP HEADER (OBSIDIAN SLATE STANDARD) --}}
    <div class="brg-top-header">
        <div>
            <div class="brg-header-kicker">Master &amp; Sistem</div>
            <h1 class="brg-header-title">Master Data Satuan</h1>
            <p class="brg-header-subtitle">
                Kelola unit ukuran standar (Satuan Dasar &amp; Satuan Besar) untuk transaksi gudang, produksi, dan penjualan.
            </p>
        </div>
        <div class="brg-header-actions">
            @if (Auth::user()?->canAccessSatuan())
                <a href="{{ route('master.satuan.export', request()->only('search')) }}" class="btn-pill-outline">
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                    </svg>
                    <span>Export Excel</span>
                </a>
            @endif
            @if (Auth::user()?->canCreateMasterSatuan() || Auth::user()?->canEditMasterSatuan())
                <button type="button" onclick="openModal('modalImportSatuan')" class="btn-pill-outline">
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/>
                    </svg>
                    <span>Import Excel</span>
                </button>
            @endif
            @if (Auth::user()?->canCreateMasterSatuan())
                <button type="button" onclick="openModal('modalTambahSatuan')" class="btn-pill-dark">
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/>
                    </svg>
                    <span>Tambah Satuan Baru</span>
                </button>
            @endif
        </div>
    </div>

    {{-- 2. KPI SUMMARY CARDS (4 KOLOM MONOKROMATIK) --}}
    <div class="brg-metrics-grid">
        <div class="brg-metric-card">
            <div class="brg-metric-top">
                <div class="brg-metric-header-left">
                    <span class="brg-metric-icon">
                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 6l3 1m0 0l-3 9a5.002 5.002 0 006.001 0M6 7l3 9M6 7l6-2m6 2l3-1m-3 1l-3 9a5.002 5.002 0 006.001 0M18 7l3 9m-3-9l-6-2m0-2v2m0 16V5m0 16H9m3 0h3"/>
                        </svg>
                    </span>
                    <span class="brg-metric-label">Total Satuan Aktif</span>
                </div>
                <span class="brg-metric-dots">&bull;&bull;&bull;</span>
            </div>
            <div class="brg-metric-value" id="kpiTotalSatuanAktif">{{ number_format($satuanStats['total'] ?? $satuans->total(), 0, ',', '.') }}</div>
            <div class="brg-metric-footer">Unit ukuran terdaftar di sistem</div>
        </div>

        <div class="brg-metric-card">
            <div class="brg-metric-top">
                <div class="brg-metric-header-left">
                    <span class="brg-metric-icon">
                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </span>
                    <span class="brg-metric-label">Dipakai di Barang</span>
                </div>
                <span class="brg-metric-dots">&bull;&bull;&bull;</span>
            </div>
            <div class="brg-metric-value">{{ number_format($satuanStats['dipakai_barang'] ?? 0, 0, ',', '.') }}</div>
            <div class="brg-metric-footer">Aktif digunakan sebagai satuan dasar</div>
        </div>

        <div class="brg-metric-card">
            <div class="brg-metric-top">
                <div class="brg-metric-header-left">
                    <span class="brg-metric-icon">
                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>
                        </svg>
                    </span>
                    <span class="brg-metric-label">Satuan Sekunder / Lainnya</span>
                </div>
                <span class="brg-metric-dots">&bull;&bull;&bull;</span>
            </div>
            <div class="brg-metric-value">{{ number_format($satuanStats['belum_dipakai'] ?? 0, 0, ',', '.') }}</div>
            <div class="brg-metric-footer">Satuan kemasan besar / konversi</div>
        </div>

        <div class="brg-metric-card">
            <div class="brg-metric-top">
                <div class="brg-metric-header-left">
                    <span class="brg-metric-icon">
                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 10h16M4 14h16M4 18h16"/>
                        </svg>
                    </span>
                    <span class="brg-metric-label">Katalog Barang Terkait</span>
                </div>
                <span class="brg-metric-dots">&bull;&bull;&bull;</span>
            </div>
            <div class="brg-metric-value">{{ number_format($satuanStats['total_barang'] ?? 0, 0, ',', '.') }}</div>
            <div class="brg-metric-footer">Total item barang aktif memakai satuan</div>
        </div>
    </div>

    {{-- 3. MAIN DATA CARD --}}
    <div class="brg-main-card">
        <div class="brg-control-bar">
            <form id="satuanFilterForm" action="{{ route('master.satuan.index') }}" method="GET" class="brg-filter-form">
                <div class="brg-search-wrapper">
                    <span class="brg-search-icon">
                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                        </svg>
                    </span>
                    <input type="text"
                           id="satuanSearchInput"
                           name="search"
                           value="{{ $search ?? '' }}"
                           placeholder="Cari kode atau nama satuan..."
                           class="brg-search-input"
                           autocomplete="off">
                </div>

                @if (request('per_page'))
                    <input type="hidden" name="per_page" value="{{ request('per_page') }}">
                @endif

                @if(!empty($search))
                    <x-btn-reset :href="route('master.satuan.index')" title="Reset Pencarian" />
                @endif

                <span style="color: #64748b; font-size: 0.8125rem; margin-left: auto; white-space: nowrap;">
                    Total: <strong style="color: #0f172a;">{{ number_format($satuans->total(), 0, ',', '.') }}</strong> satuan
                </span>
            </form>
        </div>

        <div class="brg-table-scroll">
            <table>
                <thead>
                    <tr>
                        <th class="col-no">No</th>
                        <th style="width: 170px;">Kode Satuan</th>
                        <th>Nama Satuan</th>
                        <th style="width: 210px;">Terakhir Diperbarui</th>
                        <th style="width: 150px;">Status</th>
                        <th class="col-right col-aksi">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($satuans as $index => $item)
                        @php
                            $lastDate = $item->updated_at ?? $item->created_at;
                            $rawActor = $item->updated_by ?: ($item->created_by ?: 'SYSTEM');
                            $lastActor = (is_numeric($rawActor) && isset($actorNameMap[(int) $rawActor]))
                                ? $actorNameMap[(int) $rawActor]
                                : $rawActor;
                        @endphp
                        <tr>
                            <td class="col-no tabular-nums">{{ ($satuans->firstItem() ?? 1) + $index }}</td>
                            <td>
                                <span class="sat-code-chip">{{ $item->satuan_cd }}</span>
                            </td>
                            <td>
                                <span class="brg-name-cell">{{ $item->satuan_nm }}</span>
                            </td>
                            <td>
                                <div style="font-size: 0.8rem; font-weight: 600; color: #334155; font-variant-numeric: tabular-nums;">
                                    {{ $lastDate ? $lastDate->format('d M Y') : '-' }}
                                </div>
                                <div class="brg-subtext">Oleh: {{ $lastActor }}</div>
                            </td>
                            <td>
                                @php
                                    $canToggleSatuan = Auth::user()?->canEditMasterSatuan() ?? false;
                                @endphp
                                <label class="sat-toggle-wrap {{ $canToggleSatuan ? '' : 'is-locked' }}"
                                       title="{{ $canToggleSatuan ? 'Klik untuk mengubah status aktif satuan' : 'Anda tidak memiliki izin mengubah status satuan' }}">
                                    <input type="checkbox"
                                           class="sat-toggle-input"
                                           {{ $item->active_st ? 'checked' : '' }}
                                           {{ $canToggleSatuan ? '' : 'disabled' }}
                                           onchange="toggleSatuanStatus(this, {{ $item->satuan_id }}, '{{ addslashes($item->satuan_cd) }}')">
                                    <span class="sat-toggle-track"></span>
                                    <span class="sat-toggle-label {{ $item->active_st ? '' : 'is-off' }}" id="satuanStatusLabel_{{ $item->satuan_id }}">
                                        {{ $item->active_st ? 'Aktif' : 'Nonaktif' }}
                                    </span>
                                </label>
                            </td>
                            <td class="col-right col-aksi" style="position: relative;">
                                @if (Auth::user()?->canEditMasterSatuan() || Auth::user()?->canDeleteMasterSatuan())
                                    <button type="button"
                                        class="btn-action-trigger"
                                        onclick="toggleSmartActionDropdown(this, event, 'action-menu-{{ $item->satuan_id }}')">
                                        <span>Aksi</span>
                                        <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                                    </button>

                                    <div id="action-menu-{{ $item->satuan_id }}" class="action-dropdown-menu">
                                        @if (Auth::user()?->canEditMasterSatuan())
                                            <button type="button"
                                                class="action-dropdown-item"
                                                onclick="closeAllActionDropdowns(); editSatuan({{ $item->satuan_id }}, '{{ addslashes($item->satuan_cd) }}', '{{ addslashes($item->satuan_nm) }}')">
                                                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                                <span>Edit Data Satuan</span>
                                            </button>
                                        @endif

                                        @if (Auth::user()?->canEditMasterSatuan() && Auth::user()?->canDeleteMasterSatuan())
                                            <div class="action-dropdown-divider"></div>
                                        @endif

                                        @if (Auth::user()?->canDeleteMasterSatuan())
                                            <button type="button"
                                                class="action-dropdown-item danger-item"
                                                onclick="closeAllActionDropdowns(); openDeleteSatuanModal({{ $item->satuan_id }}, '{{ addslashes($item->satuan_cd) }}', '{{ addslashes($item->satuan_nm) }}')">
                                                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                                <span>Hapus Satuan</span>
                                            </button>
                                        @endif
                                    </div>
                                @else
                                    <span style="font-size: 0.75rem; color: #94a3b8;">&mdash;</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" style="text-align: center; padding: 3rem 1rem; color: #64748b;">
                                Belum ada data master satuan yang sesuai. Klik tombol <strong>"Tambah Satuan Baru"</strong> untuk menambahkan data.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Pagination Standar ERP --}}
        @include('penjualan.partials.pagination-modern', [
            'paginator' => $satuans,
            'unit' => 'satuan',
        ])
    </div>
</div>

{{-- MODALS --}}
@include('master_data.satuan.partials.modal-create')
@include('master_data.satuan.partials.modal-edit')
@include('master_data.satuan.partials.modal-delete')
@include('master_data.satuan.partials.modal-import')

@push('scripts')
<script>
    window.masterSatuanConfig = {
        baseUrl: "{{ url('master-satuan') }}",
        csrfToken: "{{ csrf_token() }}"
    };

    (function () {
        const searchInput = document.getElementById('satuanSearchInput');
        const filterForm = document.getElementById('satuanFilterForm');
        if (searchInput && filterForm) {
            let debounceTimer = null;
            searchInput.addEventListener('input', function () {
                clearTimeout(debounceTimer);
                debounceTimer = setTimeout(function () {
                    filterForm.submit();
                }, 450);
            });
        }

        function setSatuanFieldError(el, msg) {
            if (!el) return;
            el.classList.add('is-invalid');
            let err = el.parentElement.querySelector('.field-error-text');
            if (!err) {
                err = document.createElement('span');
                err.className = 'field-error-text';
                el.parentElement.appendChild(err);
            }
            err.textContent = msg;
        }

        function attachSatuanValidation(formId) {
            const form = document.getElementById(formId);
            if (!form) return;

            form.querySelectorAll('input').forEach(el => {
                el.addEventListener('input', () => {
                    el.classList.remove('is-invalid');
                    const err = el.parentElement.querySelector('.field-error-text');
                    if (err) err.remove();
                });
            });

            form.addEventListener('submit', function (e) {
                form.querySelectorAll('.is-invalid').forEach(el => el.classList.remove('is-invalid'));
                form.querySelectorAll('.field-error-text').forEach(el => el.remove());

                const errors = [];
                let firstInvalid = null;
                const cdEl = form.querySelector('[name="satuan_cd"]');
                const nmEl = form.querySelector('[name="satuan_nm"]');

                if (!cdEl || !cdEl.value.trim()) {
                    const msg = 'Kode satuan wajib diisi.';
                    setSatuanFieldError(cdEl, msg);
                    errors.push(msg);
                    firstInvalid = firstInvalid || cdEl;
                }
                if (!nmEl || !nmEl.value.trim()) {
                    const msg = 'Nama satuan wajib diisi.';
                    setSatuanFieldError(nmEl, msg);
                    errors.push(msg);
                    firstInvalid = firstInvalid || nmEl;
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
            attachSatuanValidation('formCreateSatuan');
            attachSatuanValidation('formEditSatuan');

            const importInput = document.getElementById('inputImportSatuanFile');
            const importZone = document.getElementById('satuanImportDropzone');
            const importLabel = document.getElementById('satuanImportFileLabel');
            const importMeta = document.getElementById('satuanImportFileMeta');
            const importForm = document.getElementById('formImportSatuan');

            if (importInput && importZone && importLabel && importMeta) {
                importInput.addEventListener('change', function () {
                    const file = this.files && this.files[0];
                    importZone.style.borderColor = '#cbd5e1';
                    importZone.style.backgroundColor = '#ffffff';
                    const prevErr = importZone.parentElement.querySelector('.field-error-text');
                    if (prevErr) prevErr.remove();

                    if (file) {
                        importLabel.textContent = file.name;
                        importMeta.textContent = (file.size / 1024).toFixed(1) + ' KB · Siap diimpor';
                        importZone.style.borderColor = '#0f172a';
                        importZone.style.backgroundColor = '#f8fafc';
                    } else {
                        importLabel.textContent = 'Klik untuk memilih berkas Excel';
                        importMeta.textContent = 'Format .xlsx atau .xls · Maksimal 5 MB';
                    }
                });
            }

            if (importForm && importInput && importZone) {
                importForm.addEventListener('submit', function (e) {
                    const prevErr = importZone.parentElement.querySelector('.field-error-text');
                    if (prevErr) prevErr.remove();

                    if (!importInput.files || !importInput.files.length) {
                        e.preventDefault();
                        importZone.style.borderColor = '#dc2626';
                        importZone.style.backgroundColor = '#fef2f2';
                        const err = document.createElement('span');
                        err.className = 'field-error-text';
                        err.textContent = 'Pilih berkas Excel (.xlsx / .xls) terlebih dahulu.';
                        importZone.parentElement.appendChild(err);
                        if (typeof window.showErpToast === 'function') {
                            window.showErpToast({
                                type: 'error',
                                title: 'Periksa Isian Formulir',
                                items: ['Berkas Excel wajib dipilih sebelum memulai import.'],
                                duration: 6000,
                            });
                        }
                    }
                });
            }

            @if (isset($errors) && $errors->has('file'))
                if (typeof openModal === 'function') {
                    openModal('modalImportSatuan');
                }
            @endif
        });

        window.toggleSatuanStatus = function (checkboxEl, satuanId, satuanCd) {
            const prevChecked = !checkboxEl.checked;
            const labelEl = document.getElementById('satuanStatusLabel_' + satuanId);
            checkboxEl.disabled = true;

            fetch('{{ url("master-satuan") }}/' + satuanId + '/toggle-status', {
                method: 'PATCH',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'X-Requested-With': 'XMLHttpRequest',
                },
            })
            .then(async response => {
                const data = await response.json().catch(() => ({}));
                if (!response.ok) {
                    throw new Error(data.message || ('Gagal mengubah status (HTTP ' + response.status + ')'));
                }
                return data;
            })
            .then(data => {
                const isActive = !!data.active_st;
                checkboxEl.checked = isActive;
                if (labelEl) {
                    labelEl.textContent = isActive ? 'Aktif' : 'Nonaktif';
                    labelEl.classList.toggle('is-off', !isActive);
                }
                const kpiEl = document.getElementById('kpiTotalSatuanAktif');
                if (kpiEl && typeof data.active_count === 'number') {
                    kpiEl.textContent = data.active_count.toLocaleString('id-ID');
                }
                if (typeof window.showErpToast === 'function') {
                    window.showErpToast({
                        type: 'success',
                        title: 'Status Diperbarui',
                        message: data.message || ('Status satuan ' + satuanCd + ' berhasil diubah.'),
                        duration: 4500,
                    });
                }
            })
            .catch(err => {
                checkboxEl.checked = prevChecked;
                if (labelEl) {
                    labelEl.textContent = prevChecked ? 'Aktif' : 'Nonaktif';
                    labelEl.classList.toggle('is-off', !prevChecked);
                }
                if (typeof window.showErpToast === 'function') {
                    window.showErpToast({
                        type: 'error',
                        title: 'Gagal Mengubah Status',
                        message: err.message || 'Terjadi kesalahan saat mengubah status satuan.',
                        duration: 6000,
                    });
                }
            })
            .finally(() => {
                checkboxEl.disabled = false;
            });
        };
    })();
</script>
<script src="{{ asset('js/master/satuan/satuan-index.js') }}?v={{ file_exists(public_path('js/master/satuan/satuan-index.js')) ? filemtime(public_path('js/master/satuan/satuan-index.js')) : time() }}"></script>
@endpush
@endsection
