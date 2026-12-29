@php
    $isPenjualanTab = ($activeTab ?? 'pembelian') === 'penjualan';
    $hasActiveFilters = !empty($filters['search'])
        || !empty($filters['start_date'])
        || !empty($filters['end_date']);
@endphp

@if (!$isPenjualanTab)
    @if ($fakturList->count() > 0)
        <div class="vj-batch-toolbar">
            <div class="vj-batch-left">
                <label class="vj-checkbox-container" title="Pilih seluruh Faktur Pembelian pada halaman ini">
                    <input type="checkbox" id="checkAllFaktur" class="vj-checkbox" onchange="toggleSelectAllFaktur(this)">
                    <span class="vj-checkbox-mark"></span>
                    <span class="vj-checkbox-text">Pilih Semua Faktur</span>
                </label>
                <div class="vj-batch-indicators">
                    <span id="selectedCountBadgeFaktur" class="vj-batch-badge">0 Faktur Terpilih</span>
                    <span id="selectedTotalBadgeFaktur" class="vj-batch-total vj-hidden">(Rp 0)</span>
                </div>
            </div>

            <div class="vj-batch-right">
                @if (Auth::user()->canCreateJurnal() || Auth::user()->canManageCoa())
                    <button type="button"
                            id="btnBatchVerifyFaktur"
                            class="vj-btn-batch-primary"
                            disabled
                            onclick="openBatchConfirmModalFaktur()">
                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                        </svg>
                        <span>Posting Jurnal Terpilih</span>
                    </button>
                @endif
            </div>
        </div>

        <div class="vj-table-scroll">
            <table class="vj-table" id="vjFakturTable">
                <thead>
                    <tr>
                        <th class="vj-col-doc">No. Dokumen &amp; Tgl</th>
                        <th class="vj-col-supplier">Supplier &amp; No. PO</th>
                        <th class="vj-col-supplier-doc">Dokumen Supplier</th>
                        <th class="text-right vj-col-amount">Total Tagihan</th>
                        <th class="text-center vj-col-act">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($fakturList as $f)
                        @php
                            $menuFakturId = 'menu-faktur-' . $f->hutang_id;
                        @endphp
                        <tr class="vj-table-row"
                            data-hutang-id="{{ $f->hutang_id }}"
                            data-hutang-no="{{ $f->hutang_no }}"
                            data-nominal="{{ (float) $f->total_tagihan }}">
                            <td>
                                <div class="vj-col-bkk">
                                    <div class="vj-bkk-select-wrap">
                                        <label class="vj-checkbox-container" title="Pilih Faktur {{ $f->hutang_no }}">
                                            <input type="checkbox"
                                                   class="vj-checkbox vj-row-check-faktur"
                                                   value="{{ $f->hutang_id }}"
                                                   aria-label="Pilih Faktur {{ $f->hutang_no }}"
                                                   onchange="onRowCheckboxChangeFaktur()">
                                            <span class="vj-checkbox-mark"></span>
                                        </label>
                                        <div class="vj-bkk-info">
                                            <a href="{{ route('keuangan.hutang.show', $f->hutang_id) }}" class="vj-bkk-no" title="Buka detail faktur">
                                                {{ $f->hutang_no }}
                                            </a>
                                            <span class="vj-bkk-date">
                                                {{ \Carbon\Carbon::parse($f->tgl_tagihan)->format('d M Y') }}
                                                @if ($f->tgl_jatuh_tempo)
                                                    &bull; Tempo: {{ \Carbon\Carbon::parse($f->tgl_jatuh_tempo)->format('d/m/Y') }}
                                                @endif
                                            </span>
                                        </div>
                                    </div>
                                    @if ($f->tipe_hutang === 'GAS_UTILITAS')
                                        <div class="vj-faktur-type-wrap">
                                            <span class="vj-badge-gas">Tagihan Gas - {{ $f->lokasi_pabrik ?: 'MFI' }}</span>
                                            @if (!empty($f->periode_bulan))
                                                <span class="vj-doc-date">Periode {{ $f->periode_bulan }}</span>
                                            @endif
                                        </div>
                                    @endif
                                </div>
                            </td>
                            <td>
                                <div class="vj-entity-name">{{ $f->supplier?->supplier_nm ?? 'Operasional Pabrik' }}</div>
                                <div class="vj-doc-date">
                                    PO: <strong>{{ $f->po_no ?: '-' }}</strong>
                                </div>
                            </td>
                            <td>
                                <div class="vj-faktur-doc-stack">
                                    <div class="vj-faktur-doc-item">
                                        <span class="vj-faktur-doc-label">Faktur:</span>
                                        <span>{{ $f->no_faktur_supplier ?: '-' }}</span>
                                    </div>
                                    <div class="vj-faktur-doc-item">
                                        <span class="vj-faktur-doc-label">SJ:</span>
                                        <span>{{ $f->no_surat_jalan_supplier ?: '-' }}</span>
                                    </div>
                                    <div class="vj-faktur-doc-item">
                                        <span class="vj-faktur-doc-label">Pajak Coretax:</span>
                                        <span>{{ $f->no_faktur_pajak ?: '-' }}</span>
                                    </div>
                                </div>
                            </td>
                            <td class="text-right">
                                <strong class="vj-amount-cell">Rp {{ number_format(round($f->total_tagihan), 0, ',', '.') }}</strong>
                            </td>
                            <td>
                                <div class="vj-col-actions">
                                    <button type="button"
                                            class="btn-action-trigger"
                                            aria-haspopup="true"
                                            aria-label="Menu aksi {{ $f->hutang_no }}"
                                            onclick="toggleSmartActionDropdown(this, event, '{{ $menuFakturId }}')">
                                        <span>Aksi</span>
                                        <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                                        </svg>
                                    </button>

                                    <div id="{{ $menuFakturId }}" class="action-dropdown-menu" role="menu">
                                        @if (Auth::user()->canCreateJurnal() || Auth::user()->canManageCoa())
                                            <button type="button" class="action-dropdown-item" role="menuitem" onclick="openFakturPreviewModal({{ $f->hutang_id }})">
                                                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                                                </svg>
                                                <span>Review &amp; Posting Jurnal</span>
                                            </button>
                                        @endif

                                        <a href="{{ route('keuangan.hutang.show', $f->hutang_id) }}" class="action-dropdown-item" role="menuitem">
                                            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                            </svg>
                                            <span>Lihat Detail Faktur</span>
                                        </a>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        @include('akuntansi.verifikasi_jurnal.partials.pagination-modern', ['paginator' => $fakturList, 'perPage' => $perPage])
    @else
        <div class="vj-empty-state">
            <div class="vj-empty-icon-wrap {{ $hasActiveFilters ? 'vj-empty-icon-neutral' : '' }}" aria-hidden="true">
                @if ($hasActiveFilters)
                    <svg width="26" height="26" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                    </svg>
                @else
                    <svg width="28" height="28" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                    </svg>
                @endif
            </div>

            @if ($hasActiveFilters)
                <h2 class="vj-empty-title">Tidak Ada Faktur Pembelian yang Cocok</h2>
                <p class="vj-empty-text">
                    Pencarian atau rentang tanggal yang dipilih tidak menemukan Faktur Pembelian DRAFT pada antrean saat ini.
                </p>
                <div class="vj-empty-actions">
                    <a href="{{ route('keuangan.verifikasi_jurnal.index', ['tab' => 'pembelian']) }}" class="vj-btn vj-btn-primary js-vj-reset-filter">
                        <span>Reset Filter</span>
                    </a>
                </div>
            @else
                <h2 class="vj-empty-title">Semua Faktur Pembelian Sudah Diverifikasi</h2>
                <p class="vj-empty-text">
                    Tidak ada antrean Faktur Pembelian berstatus DRAFT yang menunggu verifikasi jurnal umum.
                </p>
                <div class="vj-empty-actions">
                    @if (Auth::user()->canAccessJurnal())
                        <a href="{{ route('keuangan.jurnal.index') }}" class="vj-btn vj-btn-secondary">
                            <span>Buka Jurnal Umum</span>
                        </a>
                    @endif
                </div>
            @endif
        </div>
    @endif
@else
    @if ($fakturPenjualanList->count() > 0)
        <div class="vj-batch-toolbar">
            <div class="vj-batch-left">
                <label class="vj-checkbox-container" title="Pilih seluruh Faktur Penjualan pada halaman ini">
                    <input type="checkbox" id="checkAllPenjualan" class="vj-checkbox" onchange="toggleSelectAllPenjualan(this)">
                    <span class="vj-checkbox-mark"></span>
                    <span class="vj-checkbox-text">Pilih Semua Faktur</span>
                </label>
                <div class="vj-batch-indicators">
                    <span id="selectedCountBadgePenjualan" class="vj-batch-badge">0 Faktur Terpilih</span>
                    <span id="selectedTotalBadgePenjualan" class="vj-batch-total vj-hidden">(Rp 0)</span>
                </div>
            </div>

            <div class="vj-batch-right">
                @if (Auth::user()->canCreateJurnal() || Auth::user()->canManageCoa())
                    <button type="button"
                            id="btnBatchVerifyPenjualan"
                            class="vj-btn-batch-primary"
                            disabled
                            onclick="openBatchConfirmModalPenjualan()">
                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                        </svg>
                        <span>Posting Jurnal Terpilih</span>
                    </button>
                @endif
            </div>
        </div>

        <div class="vj-table-scroll">
            <table class="vj-table" id="vjPenjualanTable">
                <thead>
                    <tr>
                        <th class="vj-col-doc">No. Faktur &amp; Tgl</th>
                        <th class="vj-col-supplier">Customer &amp; No. SO</th>
                        <th class="vj-col-supplier-doc">Surat Jalan &amp; Pajak</th>
                        <th class="text-right vj-col-amount">Nilai DPP / PPN / Tagihan</th>
                        <th class="text-center vj-col-act">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($fakturPenjualanList as $fp)
                        @php
                            $menuPenjualanId = 'menu-penjualan-' . $fp->faktur_id;
                        @endphp
                        <tr class="vj-table-row"
                            data-faktur-id="{{ $fp->faktur_id }}"
                            data-faktur-no="{{ $fp->faktur_no }}"
                            data-nominal="{{ (float) $fp->total_tagihan }}">
                            <td>
                                <div class="vj-col-bkk">
                                    <div class="vj-bkk-select-wrap">
                                        <label class="vj-checkbox-container" title="Pilih Faktur {{ $fp->faktur_no }}">
                                            <input type="checkbox"
                                                   class="vj-checkbox vj-row-check-penjualan"
                                                   value="{{ $fp->faktur_id }}"
                                                   aria-label="Pilih Faktur {{ $fp->faktur_no }}"
                                                   onchange="onRowCheckboxChangePenjualan()">
                                            <span class="vj-checkbox-mark"></span>
                                        </label>
                                        <div class="vj-bkk-info">
                                            <a href="{{ route('penjualan.faktur.show', $fp->faktur_id) }}" class="vj-bkk-no" title="Lihat detail faktur penjualan">
                                                {{ $fp->faktur_no }}
                                            </a>
                                            <span class="vj-bkk-date">
                                                {{ \Carbon\Carbon::parse($fp->faktur_tgl)->format('d M Y') }}
                                                @if ($fp->tgl_jatuh_tempo)
                                                    &bull; Tempo: {{ \Carbon\Carbon::parse($fp->tgl_jatuh_tempo)->format('d/m/Y') }}
                                                @endif
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <div class="vj-entity-name">{{ $fp->customer?->customer_nm ?? 'Pelanggan' }}</div>
                                <div class="vj-doc-date">
                                    SO: <strong>{{ $fp->order?->so_no ?: '-' }}</strong>
                                    @if (!empty($fp->customer_po_no))
                                        &bull; PO: {{ $fp->customer_po_no }}
                                    @endif
                                </div>
                            </td>
                            <td>
                                <div class="vj-faktur-doc-stack">
                                    <div class="vj-faktur-doc-item">
                                        <span class="vj-faktur-doc-label">SJ:</span>
                                        <span>{{ $fp->pengeluaran?->pengeluaran_no ?: '-' }}</span>
                                    </div>
                                    <div class="vj-faktur-doc-item">
                                        <span class="vj-faktur-doc-label">Pajak:</span>
                                        <span>{{ $fp->ppn_tipe === 'PPN_11' ? 'PPN 11%' : 'Non-PPN' }}</span>
                                    </div>
                                </div>
                            </td>
                            <td class="text-right">
                                <strong class="vj-amount-cell">Rp {{ number_format(round($fp->total_tagihan), 0, ',', '.') }}</strong>
                                <div class="vj-doc-date">
                                    DPP: Rp {{ number_format(round($fp->dpp_nominal), 0, ',', '.') }}
                                    @if ((float) $fp->ppn_nominal > 0)
                                        &bull; PPN: Rp {{ number_format(round($fp->ppn_nominal), 0, ',', '.') }}
                                    @endif
                                </div>
                            </td>
                            <td>
                                <div class="vj-col-actions">
                                    <button type="button"
                                            class="btn-action-trigger"
                                            aria-haspopup="true"
                                            aria-label="Menu aksi {{ $fp->faktur_no }}"
                                            onclick="toggleSmartActionDropdown(this, event, '{{ $menuPenjualanId }}')">
                                        <span>Aksi</span>
                                        <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                                        </svg>
                                    </button>

                                    <div id="{{ $menuPenjualanId }}" class="action-dropdown-menu" role="menu">
                                        @if (Auth::user()->canCreateJurnal() || Auth::user()->canManageCoa())
                                            <button type="button" class="action-dropdown-item" role="menuitem" onclick="openPenjualanPreviewModal({{ $fp->faktur_id }})">
                                                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                                                </svg>
                                                <span>Preview &amp; Verifikasi Jurnal</span>
                                            </button>
                                        @endif

                                        <a href="{{ route('penjualan.faktur.show', $fp->faktur_id) }}" class="action-dropdown-item" role="menuitem">
                                            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                            </svg>
                                            <span>Lihat Faktur</span>
                                        </a>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        @include('akuntansi.verifikasi_jurnal.partials.pagination-modern', ['paginator' => $fakturPenjualanList, 'perPage' => $perPage])
    @else
        <div class="vj-empty-state">
            <div class="vj-empty-icon-wrap {{ $hasActiveFilters ? 'vj-empty-icon-neutral' : '' }}" aria-hidden="true">
                @if ($hasActiveFilters)
                    <svg width="26" height="26" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                    </svg>
                @else
                    <svg width="28" height="28" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                    </svg>
                @endif
            </div>

            @if ($hasActiveFilters)
                <h2 class="vj-empty-title">Tidak Ada Faktur Penjualan yang Cocok</h2>
                <p class="vj-empty-text">
                    Pencarian atau rentang tanggal yang dipilih tidak menemukan Faktur Penjualan pada antrean saat ini.
                </p>
                <div class="vj-empty-actions">
                    <a href="{{ route('keuangan.verifikasi_jurnal.index', ['tab' => 'penjualan']) }}" class="vj-btn vj-btn-primary js-vj-reset-filter">
                        <span>Reset Filter</span>
                    </a>
                </div>
            @else
                <h2 class="vj-empty-title">Semua Faktur Penjualan Sudah Diverifikasi</h2>
                <p class="vj-empty-text">
                    Tidak ada antrean Faktur Penjualan yang menunggu verifikasi jurnal umum.
                </p>
                <div class="vj-empty-actions">
                    @if (Auth::user()->canAccessJurnal())
                        <a href="{{ route('keuangan.jurnal.index') }}" class="vj-btn vj-btn-secondary">
                            <span>Buka Jurnal Umum</span>
                        </a>
                    @endif
                </div>
            @endif
        </div>
    @endif
@endif
