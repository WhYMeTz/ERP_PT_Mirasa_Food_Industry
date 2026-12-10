<div class="erp-table-wrap">
    <table class="erp-table">
        <thead>
            <tr>
                <th class="col-no">No</th>
                <th>No. Faktur &amp; PO</th>
                <th>Dokumen Supplier &amp; Pajak</th>
                <th>Pemasok / Rekanan</th>
                <th>Jatuh Tempo</th>
                <th class="col-right">Total Tagihan</th>
                <th class="col-right">Terbayar</th>
                <th class="col-right">Sisa Hutang</th>
                <th class="col-center">Status</th>
                <th class="col-action">Aksi</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($hutangList as $index => $h)
                @php
                    $menuId = 'menuHutang_' . $h->hutang_id;
                    $isOverdue = $h->isOverdue();
                    $diffDays = now()->startOfDay()->diffInDays(\Carbon\Carbon::parse($h->tgl_jatuh_tempo)->startOfDay(), false);
                    $isDraft = ($h->status_cd ?? 'POSTED') === 'DRAFT';
                @endphp
                <tr class="{{ $isOverdue ? 'row-overdue' : '' }}">
                    <td class="col-no">
                        {{ $hutangList->firstItem() + $index }}
                    </td>

                    <td>
                        <div class="doc-no-row">
                            <a href="{{ route('keuangan.hutang.show', $h->hutang_id) }}" class="doc-no-link">
                                {{ $h->hutang_no }}
                            </a>
                            @if ($h->tipe_hutang === 'GAS_UTILITAS')
                                <span class="badge-tipe-hutang badge-tipe-gas">Gas</span>
                            @elseif ($h->tipe_hutang === 'PEMBELIAN_GRN')
                                <span class="badge-tipe-hutang badge-tipe-grn">Beli Bahan</span>
                            @else
                                <span class="badge-tipe-hutang badge-tipe-ops">Beban Ops</span>
                            @endif
                            @if ($h->jurnal)
                                <button type="button"
                                        onclick="openModalDetailJurnal({{ $h->jurnal->jurnal_id }})"
                                        class="badge-jurnal-link"
                                        title="Lihat rincian Jurnal Umum ({{ $h->jurnal->jurnal_no }})">
                                    <svg width="10" height="10" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                                    </svg>
                                    <span>Jurnal</span>
                                </button>
                            @endif
                        </div>
                        <div class="doc-sub-meta">
                            <span>{{ \Carbon\Carbon::parse($h->tgl_tagihan)->format('d/m/Y') }}</span>
                            @if (!empty($h->po_no))
                                <span class="po-ref-chip">PO: {{ $h->po_no }}</span>
                            @endif
                        </div>
                    </td>

                    <td>
                        @if ($h->no_faktur_supplier || $h->no_surat_jalan_supplier || $h->no_faktur_pajak)
                            <div class="doc-sup-stack">
                                @if ($h->no_faktur_supplier)
                                    <div class="doc-sup-item">
                                        <span class="doc-sup-label">INV:</span>
                                        <span class="doc-sup-val">{{ $h->no_faktur_supplier }}</span>
                                    </div>
                                @endif
                                @if ($h->no_surat_jalan_supplier)
                                    <div class="doc-sup-item">
                                        <span class="doc-sup-label">SJ:</span>
                                        <span class="doc-sup-val">{{ $h->no_surat_jalan_supplier }}</span>
                                    </div>
                                @endif
                                @if ($h->no_faktur_pajak)
                                    <div class="doc-sup-item">
                                        <span class="doc-sup-label">Pajak:</span>
                                        <span class="doc-sup-val">{{ $h->no_faktur_pajak }}</span>
                                    </div>
                                @endif
                            </div>
                        @else
                            <span class="doc-sup-empty">-</span>
                        @endif
                    </td>

                    <td>
                        <div class="supplier-name">
                            {{ $h->supplier?->supplier_nm ?: 'Operasional Pabrik' }}
                        </div>
                        <div class="supplier-sub">
                            {{ $h->supplier?->jenisSupplier?->jenis_supplier_nm ?: ($h->gudang?->gudang_nm ?: 'Mirasa Magelang') }}
                        </div>
                    </td>

                    <td>
                        <div class="tempo-indicator">
                            <span class="tempo-due-date {{ $isOverdue ? 'tempo-danger' : '' }}">
                                {{ \Carbon\Carbon::parse($h->tgl_jatuh_tempo)->format('d/m/Y') }}
                            </span>
                            @if ($h->status_pembayaran === 'LUNAS')
                                <span class="tempo-days-left tempo-safe">Selesai</span>
                            @elseif ($isOverdue)
                                <span class="tempo-days-left tempo-danger">
                                    Lewat {{ abs($diffDays) }} hari
                                </span>
                            @elseif ($diffDays === 0)
                                <span class="tempo-days-left tempo-warning">
                                    Jatuh Tempo Hari Ini
                                </span>
                            @else
                                <span class="tempo-days-left {{ $diffDays <= 3 ? 'tempo-warning' : 'tempo-safe' }}">
                                    {{ $diffDays }} hari lagi
                                </span>
                            @endif
                        </div>
                    </td>

                    <td class="col-right amt-total">
                        Rp {{ number_format(round($h->total_tagihan), 0, ',', '.') }}
                    </td>

                    <td class="col-right amt-paid">
                        Rp {{ number_format(round($h->total_dibayar), 0, ',', '.') }}
                    </td>

                    <td class="col-right {{ $h->sisa_hutang > 0 ? 'amt-rem-due' : 'amt-rem-zero' }}">
                        Rp {{ number_format(round($h->sisa_hutang), 0, ',', '.') }}
                    </td>

                    <td class="col-center">
                        <div class="status-stack">
                            @if (($h->status_cd ?? '') === 'VOID' || ($h->status_pembayaran ?? '') === 'DIBATALKAN')
                                <span class="badge-status-hutang badge-cancelled">
                                    <span class="status-dot" aria-hidden="true"></span>
                                    <span>Dibatalkan</span>
                                </span>
                            @elseif ($h->status_pembayaran === 'LUNAS')
                                <span class="badge-status-hutang badge-paid">
                                    <span class="status-dot" aria-hidden="true"></span>
                                    <span>Lunas</span>
                                </span>
                            @elseif ($isOverdue)
                                <span class="badge-status-hutang badge-overdue">
                                    <span class="status-dot" aria-hidden="true"></span>
                                    <span>Overdue</span>
                                </span>
                            @elseif ($h->status_pembayaran === 'SEBAGIAN')
                                <span class="badge-status-hutang badge-partial">
                                    <span class="status-dot" aria-hidden="true"></span>
                                    <span>Parsial</span>
                                </span>
                            @else
                                <span class="badge-status-hutang badge-unpaid">
                                    <span class="status-dot" aria-hidden="true"></span>
                                    <span>Belum Bayar</span>
                                </span>
                            @endif

                            @if ($isDraft)
                                <span class="verify-subtext verify-draft">
                                    <span class="verify-dot" aria-hidden="true"></span>
                                    <span>Menunggu Verifikasi</span>
                                </span>
                            @else
                                <span class="verify-subtext verify-posted">
                                    <span class="verify-dot" aria-hidden="true"></span>
                                    <span>Terverifikasi</span>
                                </span>
                            @endif
                        </div>
                    </td>

                    <td class="col-action">
                        <button type="button"
                                class="btn-action-trigger"
                                onclick="toggleSmartActionDropdown(this, event, '{{ $menuId }}')">
                            <span>Aksi</span>
                            <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                            </svg>
                        </button>

                        <div id="{{ $menuId }}" class="action-dropdown-menu" role="menu">
                            <a href="{{ route('keuangan.hutang.show', $h->hutang_id) }}" class="action-dropdown-item" role="menuitem">
                                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                </svg>
                                <span>Lihat Detail</span>
                            </a>

                            @if ($h->jurnal)
                                <button type="button"
                                        class="action-dropdown-item item-sky"
                                        role="menuitem"
                                        onclick="openModalDetailJurnal({{ $h->jurnal->jurnal_id }})">
                                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                                    </svg>
                                    <span>Detail Jurnal Umum</span>
                                </button>
                            @endif

                            @if ($isDraft && Auth::user()->canCreateJurnal())
                                <a href="{{ route('keuangan.verifikasi_jurnal.index', ['tab' => 'faktur']) }}" class="action-dropdown-item item-emerald" role="menuitem">
                                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                    </svg>
                                    <span>Verifikasi Jurnal</span>
                                </a>
                            @endif

                            @if ($h->status_cd === 'POSTED' && $h->sisa_hutang > 0 && Auth::user()->canCreateBayarHutang())
                                <div class="action-dropdown-divider"></div>
                                @php
                                    $qpData = json_encode([
                                        'hutang_id'     => $h->hutang_id,
                                        'hutang_no'     => $h->hutang_no,
                                        'supplier_nm'   => $h->supplier->supplier_nm ?? '-',
                                        'sisa_hutang'   => (float)$h->sisa_hutang,
                                        'total_tagihan' => (float)$h->total_tagihan,
                                        'tgl_tagihan'   => $h->tgl_tagihan,
                                    ]);
                                @endphp
                                <button type="button" class="action-dropdown-item item-emerald" role="menuitem" onclick='openQuickPayModal({!! $qpData !!})'>
                                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                                    </svg>
                                    <span>Bayar Cepat (Pop-up)</span>
                                </button>
                                <a href="{{ route('keuangan.bayar.create', ['hutang_id' => $h->hutang_id, 'supplier_id' => $h->supplier_id]) }}" class="action-dropdown-item" role="menuitem">
                                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/>
                                    </svg>
                                    <span>Bayar (Form BKK)</span>
                                </a>
                            @endif

                            @if ($h->total_dibayar <= 0 && ($isDraft || Auth::user()->canCreateJurnal()) && Auth::user()->canDeleteHutang())
                                <div class="action-dropdown-divider"></div>
                                <button type="button"
                                        class="action-dropdown-item danger-item"
                                        role="menuitem"
                                        onclick="openDeleteHutangModal('{{ $h->hutang_id }}', '{{ $h->hutang_no }}', 'Rp {{ number_format(round($h->total_tagihan), 0, ',', '.') }}')">
                                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                    </svg>
                                    <span>Hapus</span>
                                </button>
                            @endif
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="10" class="erp-empty-cell">
                        <div class="erp-empty-icon">
                            <svg width="36" height="36" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/>
                            </svg>
                        </div>
                        <div class="erp-empty-title">Belum Ada Faktur Pembelian</div>
                        <div class="erp-empty-desc">
                            Tidak ada data faktur pembelian yang sesuai dengan kriteria filter saat ini.
                        </div>
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

@if ($hutangList->total() > 0)
    @php
        $activePerPage = (int) ($perPage ?? $hutangList->perPage() ?? 15);
        $currentPage = $hutangList->currentPage();
        $lastPage = $hutangList->lastPage();
        $start = max(1, $currentPage - 1);
        $end = min($lastPage, $currentPage + 1);

        if ($currentPage <= 2) {
            $end = min($lastPage, 4);
        }
        if ($currentPage >= $lastPage - 1) {
            $start = max(1, $lastPage - 3);
        }

        $queryParams = request()->except(['ajax']);
    @endphp
    <div class="erp-pagination-container">
        {{-- Sisi Kiri: Rangkuman Data & Per Page Dropdown --}}
        <div class="erp-pagination-info">
            <span>
                Menampilkan <strong>{{ $hutangList->firstItem() ?? 0 }}</strong> &ndash; <strong>{{ $hutangList->lastItem() ?? 0 }}</strong> dari <strong>{{ number_format($hutangList->total(), 0, ',', '.') }}</strong> faktur
            </span>

            <div class="erp-per-page-selector">
                <span>Baris:</span>
                <select id="hutangPerPageSelect" class="erp-per-page-control" aria-label="Jumlah baris per halaman">
                    @foreach ([10, 15, 20, 25, 50, 100] as $size)
                        <option value="{{ $size }}" {{ $activePerPage === $size ? 'selected' : '' }}>
                            {{ $size }}
                        </option>
                    @endforeach
                </select>
            </div>
        </div>

        {{-- Sisi Kanan: Navigasi Page Number & Quick Jump --}}
        <div class="erp-pagination-nav">
            {{-- Tombol Sebelumnya (Prev) --}}
            @if ($hutangList->onFirstPage())
                <span class="erp-page-btn disabled" aria-disabled="true">
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
                    <span>Prev</span>
                </span>
            @else
                <a href="{{ $hutangList->appends($queryParams)->previousPageUrl() }}" class="erp-page-btn" rel="prev">
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
                    <span>Prev</span>
                </a>
            @endif

            {{-- Nomor Halaman (Sliding Window) --}}
            <div class="erp-page-numbers">
                @if ($start > 1)
                    <a href="{{ $hutangList->appends($queryParams)->url(1) }}" class="erp-page-number">1</a>
                    @if ($start > 2)
                        <span class="erp-page-dots">&hellip;</span>
                    @endif
                @endif

                @for ($page = $start; $page <= $end; $page++)
                    @if ($page == $currentPage)
                        <span class="erp-page-number active" aria-current="page">{{ $page }}</span>
                    @else
                        <a href="{{ $hutangList->appends($queryParams)->url($page) }}" class="erp-page-number">{{ $page }}</a>
                    @endif
                @endfor

                @if ($end < $lastPage)
                    @if ($end < $lastPage - 1)
                        <span class="erp-page-dots">&hellip;</span>
                    @endif
                    <a href="{{ $hutangList->appends($queryParams)->url($lastPage) }}" class="erp-page-number">{{ $lastPage }}</a>
                @endif
            </div>

            {{-- Tombol Berikutnya (Next) --}}
            @if ($hutangList->hasMorePages())
                <a href="{{ $hutangList->appends($queryParams)->nextPageUrl() }}" class="erp-page-btn" rel="next">
                    <span>Next</span>
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                </a>
            @else
                <span class="erp-page-btn disabled" aria-disabled="true">
                    <span>Next</span>
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                </span>
            @endif

            {{-- Fitur Quick Jump / Lompat Halaman --}}
            @if ($lastPage > 1)
                <div class="erp-page-jump">
                    <span class="erp-jump-label">Ke:</span>
                    <input type="number"
                           id="hutangJumpPageInput"
                           class="erp-jump-input"
                           min="1"
                           max="{{ $lastPage }}"
                           value="{{ $currentPage }}"
                           data-last-page="{{ $lastPage }}"
                           aria-label="Lompat ke halaman"
                           title="Ketik nomor halaman atau gunakan panah atas/bawah">
                    <span class="erp-jump-total">/ {{ $lastPage }}</span>
                </div>
            @endif
        </div>
    </div>
@endif
