<div class="bkk-table-responsive">
    <table class="bkk-table">
        <thead>
            <tr>
                <th class="col-no">No</th>
                <th style="min-width: 150px;">Bukti BKK &amp; Tanggal</th>
                <th style="min-width: 240px;">Supplier Penerima</th>
                <th style="min-width: 190px;">Kas / Bank &amp; Metode</th>
                <th style="min-width: 180px;">Alokasi Tagihan</th>
                <th class="col-right" style="min-width: 140px;">Total Bayar</th>
                <th class="col-center" style="min-width: 120px;">Status</th>
                <th class="col-center" style="width: 85px;">Aksi</th>
            </tr>
        </thead>
        <tbody>
            @if ($bayarList->currentPage() === 1 && ($pengajuanList ?? collect())->isNotEmpty())
                @foreach ($pengajuanList as $p)
                    @php
                        $pPayload = is_array($p->payload) ? $p->payload : [];
                        $pSupplier = $p->getAttribute('resolved_supplier');
                        $pHutangNos = $p->getAttribute('resolved_hutang_nos') ?? [];
                        $pMetode = strtoupper((string) ($pPayload['metode_bayar'] ?? 'TRANSFER'));
                        $pMetodeClass = match ($pMetode) {
                            'TRANSFER' => 'badge-metode-transfer',
                            'CASH'     => 'badge-metode-cash',
                            'GIRO'     => 'badge-metode-giro',
                            'CEK'      => 'badge-metode-cek',
                            default    => 'badge-metode-lainnya',
                        };
                        $pInitials = 'SP';
                        if ($pSupplier?->supplier_nm) {
                            $words = preg_split('/\s+/', trim($pSupplier->supplier_nm));
                            $pInitials = strtoupper(substr($words[0], 0, 1) . (isset($words[1]) ? substr($words[1], 0, 1) : substr($words[0], 1, 1)));
                        }
                        $pIsDitolak = ($p->status === 'DITOLAK');
                        $pTooltip = $pIsDitolak ? 'Pengajuan ditolak — klik untuk lihat rincian' : 'Menunggu persetujuan atasan — klik untuk lihat rincian';
                        $pSupplierId = $pSupplier?->supplier_id ?? ($pPayload['supplier_id'] ?? null);
                        $pSupplierLabel = $pSupplier?->supplier_nm ?? '-';
                        if ($pSupplier?->supplier_cd) {
                            $pSupplierLabel .= ' (' . $pSupplier->supplier_cd . ')';
                        }
                        $pKasLabel = $p->kasBank?->nama_akun ?? '-';
                        if ($p->kasBank?->kode_akun) {
                            $pKasLabel .= ' (' . $p->kasBank->kode_akun . ')';
                        }
                        $pCreateRouteParams = $pSupplierId ? ['supplier_id' => $pSupplierId] : [];
                        $pMenuId = 'action_pengajuan_' . $p->pengajuan_id;
                        $pTotalFormatted = 'Rp ' . number_format((float) $p->total_bayar, 0, ',', '.');
                        $pSupplierShort = $pSupplier?->supplier_nm ?? '-';
                        $pEditUrl = (!$pIsDitolak && Auth::user()->canEditPengajuanBayarHutang())
                            ? route('keuangan.bayar.pengajuan.edit', $p->pengajuan_id)
                            : '';
                        $pCanBatal = (!$pIsDitolak && Auth::user()->canBatalPengajuanBayarHutang());
                        $pDetailPayload = [
                            'pengajuan_id'          => $p->pengajuan_id,
                            'status'                => $p->status,
                            'pengaju_nama'          => $p->pengaju?->name ?? '-',
                            'tgl_pengajuan'         => $p->created_at ? $p->created_at->format('d/m/Y H:i') : '-',
                            'tgl_bayar'             => $p->tgl_bayar ? $p->tgl_bayar->format('d/m/Y') : '-',
                            'supplier_nama'         => $pSupplierLabel,
                            'supplier_short_nama'   => $pSupplierShort,
                            'kas_bank_nama'         => $pKasLabel,
                            'metode_bayar'          => $pMetode,
                            'no_referensi_bank'     => (string) ($pPayload['no_referensi_bank'] ?? ''),
                            'catatan'               => (string) ($pPayload['catatan'] ?? ''),
                            'total_bayar'           => (float) $p->total_bayar,
                            'total_bayar_formatted' => $pTotalFormatted,
                            'biaya_admin_bank'      => (float) ($pPayload['biaya_admin_bank'] ?? 0),
                            'potongan_pelunasan'    => (float) ($pPayload['potongan_pelunasan'] ?? 0),
                            'selisih_pembulatan'    => (float) ($pPayload['selisih_pembulatan'] ?? 0),
                            'alasan_tolak'          => (string) ($p->alasan_tolak ?? ''),
                            'pemroses_nama'         => $p->pemroses?->name ?? '-',
                            'diproses_pada'         => $p->diproses_pada ? $p->diproses_pada->format('d/m/Y H:i') : '-',
                            'allocations'           => $p->getAttribute('resolved_allocations') ?? [],
                            'edit_url'              => $pEditUrl,
                            'can_batal'             => $pCanBatal,
                            'ajukan_ulang_url'      => ($pIsDitolak && Auth::user()->canCreateBayarHutang())
                                ? route('keuangan.bayar.create', $pCreateRouteParams)
                                : '',
                        ];
                    @endphp
                    <tr class="row-pengajuan row-pengajuan-clickable {{ $pIsDitolak ? 'row-pengajuan-ditolak' : 'row-pengajuan-menunggu' }}"
                        data-pengajuan="{{ json_encode($pDetailPayload) }}"
                        title="{{ $pTooltip }}">
                        <td class="col-no">&mdash;</td>

                        <td>
                            <div class="bkk-cell-wrap">
                                <button type="button"
                                        class="bkk-no-text bkk-no-btn"
                                        onclick="openDetailPengajuanFromRow(this, event)"
                                        title="{{ $pTooltip }}">
                                    PENGAJUAN #{{ $p->pengajuan_id }}
                                </button>
                                <span class="bkk-tgl-sub">
                                    {{ $p->tgl_bayar ? $p->tgl_bayar->format('d/m/Y') : '-' }}
                                </span>
                                @if (!empty($pPayload['no_referensi_bank']))
                                    <span class="bkk-ref-sub">Ref: {{ $pPayload['no_referensi_bank'] }}</span>
                                @endif
                            </div>
                        </td>

                        <td>
                            <div class="supp-cell-wrap">
                                <div class="supp-avatar">{{ $pInitials }}</div>
                                <div class="supp-info-wrap">
                                    <div class="supp-name">
                                        {{ $pSupplier?->supplier_nm ?? '-' }}
                                        @if ($pSupplier?->supplier_cd)
                                            <span class="supp-code-pill">{{ $pSupplier->supplier_cd }}</span>
                                        @endif
                                    </div>
                                    <div class="supp-sub">
                                        <span>Pengaju: {{ $p->pengaju?->name ?? '-' }}</span>
                                    </div>
                                </div>
                            </div>
                        </td>

                        <td>
                            <div class="kas-cell-wrap">
                                <span class="kas-name">{{ $p->kasBank?->nama_akun ?? '-' }}</span>
                                <div class="kas-meta-row">
                                    <span class="badge-metode {{ $pMetodeClass }}">{{ $pMetode }}</span>
                                    <span class="kas-coa-sub">{{ $p->kasBank?->kode_akun ?? '' }}</span>
                                </div>
                            </div>
                        </td>

                        <td>
                            <div class="alloc-cell-wrap">
                                <span class="alloc-count">{{ count($pHutangNos) }} Tagihan Terkait</span>
                                <div class="alloc-list" title="{{ implode(', ', $pHutangNos) }}">
                                    {{ !empty($pHutangNos) ? implode(', ', $pHutangNos) : '-' }}
                                </div>
                            </div>
                        </td>

                        <td class="nominal-cell {{ $pIsDitolak ? 'nominal-void' : '' }}">
                            Rp {{ number_format((float) $p->total_bayar, 0, ',', '.') }}
                        </td>

                        <td class="col-center">
                            @if ($pIsDitolak)
                                <div class="status-reject-wrap">
                                    <button type="button"
                                            class="pill-status pill-status-void pill-status-clickable"
                                            onclick="openDetailPengajuanFromRow(this, event)"
                                            title="Klik untuk melihat alasan penolakan">
                                        <span class="pill-dot"></span>
                                        <span>Ditolak</span>
                                    </button>
                                    @if (!empty($p->alasan_tolak))
                                        <span class="reject-reason-sub" title="{{ $p->alasan_tolak }}">
                                            {{ \Illuminate\Support\Str::limit($p->alasan_tolak, 45) }}
                                        </span>
                                    @endif
                                </div>
                            @else
                                <button type="button"
                                        class="pill-status pill-status-pending pill-status-clickable"
                                        onclick="openDetailPengajuanFromRow(this, event)"
                                        title="Klik untuk melihat rincian pengajuan">
                                    <span class="pill-dot"></span>
                                    <span>Menunggu Approval</span>
                                </button>
                            @endif
                        </td>

                        <td class="col-center">
                            <button type="button"
                                    class="btn-action-trigger"
                                    aria-haspopup="true"
                                    aria-label="Menu aksi untuk PENGAJUAN #{{ $p->pengajuan_id }}"
                                    onclick="toggleSmartActionDropdown(this, event, '{{ $pMenuId }}')">
                                <span>Aksi</span>
                                <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                                </svg>
                            </button>

                            <div id="{{ $pMenuId }}" class="action-dropdown-menu" role="menu">
                                <button type="button"
                                        class="action-dropdown-item"
                                        role="menuitem"
                                        onclick="openDetailPengajuanFromRow(this, event)">
                                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                    </svg>
                                    <span>Lihat Detail</span>
                                </button>

                                @if (!$pIsDitolak && Auth::user()->canEditPengajuanBayarHutang())
                                    <a href="{{ route('keuangan.bayar.pengajuan.edit', $p->pengajuan_id) }}"
                                       class="action-dropdown-item"
                                       role="menuitem">
                                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                        </svg>
                                        <span>Edit Pengajuan</span>
                                    </a>
                                @endif

                                @if (!$pIsDitolak && Auth::user()->canBatalPengajuanBayarHutang())
                                    <button type="button"
                                            class="action-dropdown-item danger-item"
                                            role="menuitem"
                                            onclick='openModalBatalPengajuan({{ $p->pengajuan_id }}, @json($pTotalFormatted), @json($pSupplierShort))'>
                                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                                        </svg>
                                        <span>Batalkan Pengajuan</span>
                                    </button>
                                @endif

                                @if ($pIsDitolak && Auth::user()->canCreateBayarHutang())
                                    <a href="{{ route('keuangan.bayar.create', $pCreateRouteParams) }}"
                                       class="action-dropdown-item"
                                       role="menuitem">
                                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                                        </svg>
                                        <span>Ajukan Ulang</span>
                                    </a>
                                @endif
                            </div>
                        </td>
                    </tr>
                @endforeach
            @endif

            @forelse ($bayarList as $index => $bkk)
                @php
                    $menuId = 'action_bkk_' . $bkk->bayar_id;
                    $metodeClass = match (strtoupper((string) $bkk->metode_bayar)) {
                        'TRANSFER' => 'badge-metode-transfer',
                        'CASH'     => 'badge-metode-cash',
                        'GIRO'     => 'badge-metode-giro',
                        'CEK'      => 'badge-metode-cek',
                        default    => 'badge-metode-lainnya',
                    };
                    $isVoid = ($bkk->status_cd === 'VOID');
                    $nominalBayarFormatted = 'Rp ' . number_format($bkk->total_bayar, 0, ',', '.');

                    $initials = 'SP';
                    if ($bkk->supplier?->supplier_nm) {
                        $words = preg_split('/\s+/', trim($bkk->supplier->supplier_nm));
                        $initials = strtoupper(substr($words[0], 0, 1) . (isset($words[1]) ? substr($words[1], 0, 1) : substr($words[0], 1, 1)));
                    }
                @endphp
                <tr class="row-clickable" data-href="{{ route('keuangan.bayar.show', $bkk->bayar_id) }}">
                    <td class="col-no">
                        {{ $bayarList->firstItem() + $index }}
                    </td>

                    <td>
                        <div class="bkk-cell-wrap">
                            <a href="{{ route('keuangan.bayar.show', $bkk->bayar_id) }}" class="bkk-no-link">
                                {{ $bkk->bayar_no }}
                            </a>
                            <span class="bkk-tgl-sub">
                                {{ $bkk->tgl_bayar ? date('d/m/Y', strtotime($bkk->tgl_bayar)) : '-' }}
                            </span>
                            @if ($bkk->no_referensi_bank)
                                <span class="bkk-ref-sub">Ref: {{ $bkk->no_referensi_bank }}</span>
                            @endif
                        </div>
                    </td>

                    <td>
                        <div class="supp-cell-wrap">
                            <div class="supp-avatar">{{ $initials }}</div>
                            <div class="supp-info-wrap">
                                <div class="supp-name">
                                    {{ $bkk->supplier?->supplier_nm ?? '-' }}
                                    @if ($bkk->supplier?->supplier_cd)
                                        <span class="supp-code-pill">{{ $bkk->supplier->supplier_cd }}</span>
                                    @endif
                                </div>
                                <div class="supp-sub">
                                    <span>Penerima: {{ $bkk->penerima_nama ?: ($bkk->supplier?->kontak_no ?? '-') }}</span>
                                </div>
                            </div>
                        </div>
                    </td>

                    <td>
                        <div class="kas-cell-wrap">
                            <span class="kas-name">{{ $bkk->kasBank?->nama_akun ?? '-' }}</span>
                            <div class="kas-meta-row">
                                <span class="badge-metode {{ $metodeClass }}">{{ $bkk->metode_bayar }}</span>
                                <span class="kas-coa-sub">{{ $bkk->kasBank?->kode_akun ?? '' }}</span>
                            </div>
                        </div>
                    </td>

                    <td>
                        <div class="alloc-cell-wrap">
                            <span class="alloc-count">{{ $bkk->details->count() }} Tagihan Terkait</span>
                            <div class="alloc-list" title="{{ $bkk->details->pluck('hutang.hutang_no')->filter()->implode(', ') }}">
                                {{ $bkk->details->pluck('hutang.hutang_no')->filter()->implode(', ') ?: '-' }}
                            </div>
                        </div>
                    </td>

                    <td class="nominal-cell {{ $isVoid ? 'nominal-void' : '' }}">
                        {{ $nominalBayarFormatted }}
                    </td>

                    <td class="col-center">
                        @if ($isVoid)
                            <span class="pill-status pill-status-void">
                                <span class="pill-dot"></span>
                                <span>VOID</span>
                            </span>
                        @else
                            <span class="pill-status pill-status-posted">
                                <span class="pill-dot"></span>
                                <span>POSTED</span>
                            </span>
                        @endif
                    </td>

                    <td class="col-center">
                        <button type="button"
                                class="btn-action-trigger"
                                aria-haspopup="true"
                                aria-label="Menu aksi untuk {{ $bkk->bayar_no }}"
                                onclick="toggleSmartActionDropdown(this, event, '{{ $menuId }}')">
                            <span>Aksi</span>
                            <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                            </svg>
                        </button>

                        <div id="{{ $menuId }}" class="action-dropdown-menu" role="menu">
                            <a href="{{ route('keuangan.bayar.show', $bkk->bayar_id) }}" class="action-dropdown-item" role="menuitem">
                                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                </svg>
                                <span>Lihat Slip BKK</span>
                            </a>

                            @if ($bkk->status_cd === 'POSTED' && Auth::user()->canVoidBayarHutang())
                                <button type="button"
                                        class="action-dropdown-item danger-item"
                                        role="menuitem"
                                        onclick='openModalVoid({{ $bkk->bayar_id }}, @json($bkk->bayar_no), @json($nominalBayarFormatted))'>
                                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                    </svg>
                                    <span>Batalkan (VOID)</span>
                                </button>
                            @endif
                        </div>
                    </td>
                </tr>
            @empty
                @if (($pengajuanList ?? collect())->isEmpty())
                    <tr>
                        <td colspan="8">
                            <div class="table-empty-box">
                                <div class="table-empty-title">Belum ada transaksi pembayaran hutang supplier</div>
                                <div class="table-empty-sub">Transaksi Bukti Kas Keluar (BKK AP) yang dicatat akan muncul di sini.</div>
                            </div>
                        </td>
                    </tr>
                @endif
            @endforelse
        </tbody>
    </table>
</div>

@if ($bayarList->total() > 0)
    @php
        $activePerPage = (int) ($perPage ?? $bayarList->perPage() ?? 15);
        $currentPage = $bayarList->currentPage();
        $lastPage = $bayarList->lastPage();
        $start = max(1, $currentPage - 1);
        $end = min($lastPage, $currentPage + 1);

        if ($currentPage <= 2) {
            $end = min($lastPage, 4);
        }
        if ($currentPage >= $lastPage - 1) {
            $start = max(1, $lastPage - 3);
        }

        $queryParams = array_merge(request()->except(['ajax']), ['tab' => 'riwayat']);
    @endphp
    <div class="erp-pagination-container">
        <div class="erp-pagination-info">
            <span>
                Menampilkan <strong>{{ $bayarList->firstItem() ?? 0 }}</strong> &ndash; <strong>{{ $bayarList->lastItem() ?? 0 }}</strong> dari <strong>{{ number_format($bayarList->total(), 0, ',', '.') }}</strong> BKK
            </span>

            <div class="erp-per-page-selector">
                <span>Baris:</span>
                <select id="bayarHutangPerPageSelect" class="erp-per-page-control" aria-label="Jumlah baris per halaman">
                    @foreach ([10, 15, 25, 50, 100] as $size)
                        <option value="{{ $size }}" {{ $activePerPage === $size ? 'selected' : '' }}>
                            {{ $size }}
                        </option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="erp-pagination-nav">
            @if ($bayarList->onFirstPage())
                <span class="erp-page-btn disabled" aria-disabled="true">
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
                    <span>Prev</span>
                </span>
            @else
                <a href="{{ $bayarList->appends($queryParams)->previousPageUrl() }}" class="erp-page-btn" rel="prev">
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
                    <span>Prev</span>
                </a>
            @endif

            <div class="erp-page-numbers">
                @if ($start > 1)
                    <a href="{{ $bayarList->appends($queryParams)->url(1) }}" class="erp-page-number">1</a>
                    @if ($start > 2)
                        <span class="erp-page-dots">&hellip;</span>
                    @endif
                @endif

                @for ($page = $start; $page <= $end; $page++)
                    @if ($page == $currentPage)
                        <span class="erp-page-number active" aria-current="page">{{ $page }}</span>
                    @else
                        <a href="{{ $bayarList->appends($queryParams)->url($page) }}" class="erp-page-number">{{ $page }}</a>
                    @endif
                @endfor

                @if ($end < $lastPage)
                    @if ($end < $lastPage - 1)
                        <span class="erp-page-dots">&hellip;</span>
                    @endif
                    <a href="{{ $bayarList->appends($queryParams)->url($lastPage) }}" class="erp-page-number">{{ $lastPage }}</a>
                @endif
            </div>

            @if ($bayarList->hasMorePages())
                <a href="{{ $bayarList->appends($queryParams)->nextPageUrl() }}" class="erp-page-btn" rel="next">
                    <span>Next</span>
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                </a>
            @else
                <span class="erp-page-btn disabled" aria-disabled="true">
                    <span>Next</span>
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                </span>
            @endif

            @if ($lastPage > 1)
                <div class="erp-page-jump">
                    <span class="erp-jump-label">Ke:</span>
                    <input type="number"
                           id="bayarHutangJumpPageInput"
                           class="erp-jump-input"
                           min="1"
                           max="{{ $lastPage }}"
                           value="{{ $currentPage }}"
                           data-last-page="{{ $lastPage }}"
                           aria-label="Lompat ke halaman"
                           title="Ketik nomor halaman lalu tekan Enter">
                    <span class="erp-jump-total">/ {{ $lastPage }}</span>
                </div>
            @endif
        </div>
    </div>
@endif
