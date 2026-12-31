<div class="sup-table-scroll">
    <table class="sup-table">
        <thead>
            <tr>
                <th style="width: 52px; text-align: center;">No</th>
                <th style="min-width: 120px;">Kode</th>
                <th style="min-width: 220px;">Nama Supplier</th>
                <th style="min-width: 150px;">Jenis</th>
                <th style="min-width: 160px;">Kontak &amp; PIC</th>
                <th style="min-width: 120px;">Kota</th>
                <th style="width: 90px; text-align: center;">TOP</th>
                <th style="width: 110px; text-align: center;">Status</th>
                <th style="width: 100px; text-align: right;">Aksi</th>
            </tr>
        </thead>
        <tbody>
            @php
                $canEdit = Auth::user()?->canEditMasterSupplier() ?? false;
            @endphp
            @forelse ($suppliers as $index => $sup)
                @php
                    $menuId = 'supActionMenu-' . $sup->supplier_id;
                    $showUrl = route('master.supplier.show', $sup->supplier_id);
                    $toggleUrl = route('master.supplier.toggle_status', $sup->supplier_id);
                @endphp
                <tr data-supplier-id="{{ $sup->supplier_id }}" data-show-url="{{ $showUrl }}" title="Klik dua kali untuk melihat detail supplier">
                    <td style="text-align: center; color: #64748b; font-size: 0.82rem;">
                        {{ $suppliers->firstItem() + $index }}
                    </td>
                    <td>
                        <a href="{{ $showUrl }}" class="sup-code-link" onclick="openDetailSupplierModal({{ $sup->supplier_id }}); return false;">{{ $sup->supplier_cd }}</a>
                    </td>
                    <td>
                        <a href="{{ $showUrl }}" class="sup-name-primary" onclick="openDetailSupplierModal({{ $sup->supplier_id }}); return false;">{{ $sup->supplier_nm }}</a>
                        @if (!empty($sup->npwp_no) && $sup->npwp_no !== '-')
                            <span class="sup-subtext">NPWP: {{ $sup->npwp_no }}</span>
                        @endif
                    </td>
                    <td>
                        @if ($sup->jenisSupplier)
                            <span class="sup-badge-jenis">{{ $sup->jenisSupplier->jenis_supplier_nm }}</span>
                        @else
                            <span class="sup-subtext">-</span>
                        @endif
                    </td>
                    <td>
                        <div>{{ $sup->kontak_no ?: '-' }}</div>
                        @if (!empty($sup->cp_nm) || !empty($sup->email))
                            <span class="sup-subtext">
                                {{ $sup->cp_nm ?: $sup->email }}
                            </span>
                        @endif
                    </td>
                    <td>{{ $sup->kota_nm ?: '-' }}</td>
                    <td style="text-align: center; font-variant-numeric: tabular-nums;">
                        <strong>{{ $sup->top_hari ?? 14 }}</strong> hari
                    </td>
                    <td style="text-align: center;">
                        @if ($canEdit)
                            <button type="button"
                                    class="sup-badge-status {{ $sup->active_st ? 'is-active' : 'is-inactive' }} status-toggle-btn btn-toggle-status-supplier"
                                    data-id="{{ $sup->supplier_id }}"
                                    data-url="{{ $toggleUrl }}"
                                    title="{{ $sup->active_st ? 'Klik untuk menonaktifkan' : 'Klik untuk mengaktifkan' }}">
                                <span class="sup-status-dot"></span>
                                <span>{{ $sup->active_st ? 'Aktif' : 'Nonaktif' }}</span>
                            </button>
                        @else
                            @if ($sup->active_st)
                                <span class="sup-badge-status is-active">
                                    <span class="sup-status-dot"></span>
                                    <span>Aktif</span>
                                </span>
                            @else
                                <span class="sup-badge-status is-inactive">
                                    <span class="sup-status-dot"></span>
                                    <span>Nonaktif</span>
                                </span>
                            @endif
                        @endif
                    </td>
                    <td style="text-align: right;">
                        <button type="button"
                                class="btn-action-trigger"
                                onclick="toggleSmartActionDropdown(this, event, '{{ $menuId }}')">
                            <span>Aksi</span>
                            <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                            </svg>
                        </button>
                        <div id="{{ $menuId }}" class="action-dropdown-menu">
                            <button type="button"
                                    class="action-dropdown-item"
                                    onclick="openDetailSupplierModal({{ $sup->supplier_id }})">
                                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                </svg>
                                <span>Lihat Detail</span>
                            </button>

                            @if ($canEdit)
                                <button type="button"
                                        class="action-dropdown-item"
                                        onclick="openEditSupplierModal({{ $sup->supplier_id }})">
                                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                    </svg>
                                    <span>Edit Supplier</span>
                                </button>

                                <button type="button"
                                        class="action-dropdown-item btn-toggle-status-supplier"
                                        data-id="{{ $sup->supplier_id }}"
                                        data-url="{{ $toggleUrl }}">
                                    @if ($sup->active_st)
                                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/>
                                        </svg>
                                        <span>Nonaktifkan</span>
                                    @else
                                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                        </svg>
                                        <span>Aktifkan</span>
                                    @endif
                                </button>
                            @endif

                            @if (Auth::user()?->canDeleteMasterSupplier())
                                <button type="button"
                                        class="action-dropdown-item danger-item"
                                        onclick='openDeleteSupplierModal({{ $sup->supplier_id }}, @json($sup->supplier_cd), @json($sup->supplier_nm))'>
                                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                    </svg>
                                    <span>Hapus Supplier</span>
                                </button>
                            @endif
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="9">
                        <div class="sup-empty-state">
                            <div class="sup-empty-title">Tidak ada data supplier</div>
                            <div class="sup-empty-desc">
                                Sesuaikan kata kunci pencarian atau filter status untuk melihat data lainnya.
                            </div>
                        </div>
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

@include('master_data.supplier.partials.pagination-modern')
