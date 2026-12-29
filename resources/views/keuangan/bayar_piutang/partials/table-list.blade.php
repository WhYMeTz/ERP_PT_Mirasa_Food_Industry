<div class="ar-table-responsive">
    <table class="ar-table">
        <thead>
            <tr>
                <th style="width: 45px; text-align: center;">No</th>
                <th style="min-width: 150px;">Bukti BKM &amp; Tanggal</th>
                <th style="min-width: 240px;">Customer</th>
                <th style="min-width: 190px;">Kas / Bank &amp; Metode</th>
                <th style="min-width: 180px;">Alokasi Faktur</th>
                <th style="min-width: 140px; text-align: right;">Total Kas Diterima</th>
                <th style="min-width: 120px; text-align: center;">Status</th>
                <th style="width: 85px; text-align: center;">Aksi</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($bayarList as $idx => $bayar)
                @php
                    $menuId = 'actionMenuPiutang_' . $bayar->bayar_id;
                    $metodeClass = match (strtoupper((string) $bayar->metode_bayar)) {
                        'TRANSFER' => 'badge-metode-transfer',
                        'CASH'     => 'badge-metode-cash',
                        'GIRO'     => 'badge-metode-giro',
                        default    => 'badge-metode-lainnya',
                    };

                    $initials = 'CU';
                    if ($bayar->customer?->customer_nm) {
                        $words = preg_split('/\s+/', trim($bayar->customer->customer_nm));
                        $initials = strtoupper(substr($words[0], 0, 1) . (isset($words[1]) ? substr($words[1], 0, 1) : substr($words[0], 1, 1)));
                    }

                    $isVoid = ($bayar->status_cd === 'VOID');
                    $hasRemaining = false;
                    if (!$isVoid) {
                        $hasRemaining = $bayar->details->contains(fn($d) => (float)$d->sisa_piutang_sesudah > 0.0001);
                    }
                @endphp
                <tr class="row-clickable" data-href="{{ route('keuangan.bayar_piutang.show', $bayar->bayar_id) }}">
                    <td style="text-align: center; color: #64748b; font-size: 0.775rem;">
                        {{ $bayarList->firstItem() + $idx }}
                    </td>

                    <td>
                        <div class="bkm-cell-wrap">
                            <a href="{{ route('keuangan.bayar_piutang.show', $bayar->bayar_id) }}" class="bkm-no-link">
                                {{ $bayar->bkm_no }}
                            </a>
                            <span class="bkm-tgl-sub">
                                {{ $bayar->tgl_bayar ? $bayar->tgl_bayar->format('d/m/Y') : '-' }}
                            </span>
                            @if ($bayar->no_referensi_bank)
                                <span class="bkm-ref-sub">Ref: {{ $bayar->no_referensi_bank }}</span>
                            @endif
                        </div>
                    </td>

                    <td>
                        <div class="cust-cell-wrap">
                            <div class="cust-avatar">{{ $initials }}</div>
                            <div class="cust-info-wrap">
                                <div class="cust-name">
                                    {{ $bayar->customer?->customer_nm ?? '-' }}
                                    @if ($bayar->customer?->customer_cd)
                                        <span class="cust-code-pill">{{ $bayar->customer->customer_cd }}</span>
                                    @endif
                                </div>
                                <div class="cust-sub">
                                    <span>Penyetor: {{ $bayar->diterima_dari }}</span>
                                </div>
                            </div>
                        </div>
                    </td>

                    <td>
                        <div class="kas-cell-wrap">
                            <span class="kas-name">{{ $bayar->kasBank?->nama_akun ?? '-' }}</span>
                            <div class="kas-meta-row">
                                <span class="badge-metode {{ $metodeClass }}">{{ $bayar->metode_bayar }}</span>
                                <span class="kas-coa-sub">{{ $bayar->kasBank?->kode_akun ?? '' }}</span>
                            </div>
                        </div>
                    </td>

                    <td>
                        <div style="display: flex; flex-direction: column; gap: 2px;">
                            <span style="font-weight: 600; color: #334155; font-size: 0.775rem;">
                                {{ $bayar->details->count() }} Faktur Terkait
                            </span>
                            <div style="font-size: 0.7rem; color: #64748b; max-width: 200px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; font-family: monospace;" title="{{ $bayar->details->pluck('faktur.faktur_no')->filter()->implode(', ') }}">
                                {{ $bayar->details->pluck('faktur.faktur_no')->filter()->implode(', ') ?: '-' }}
                            </div>
                        </div>
                    </td>

                    <td class="nominal-cell {{ $isVoid ? 'nominal-void' : '' }}">
                        Rp {{ number_format($bayar->total_bayar, 0, ',', '.') }}
                    </td>

                    <td style="text-align: center;">
                        @if ($isVoid)
                            <span class="pill-status pill-status-void">
                                <span class="pill-dot"></span>
                                <span>Dibatalkan</span>
                            </span>
                        @elseif ($hasRemaining)
                            <span class="pill-status pill-status-sebagian">
                                <span class="pill-dot"></span>
                                <span>Sebagian</span>
                            </span>
                        @else
                            <span class="pill-status pill-status-lunas">
                                <span class="pill-dot"></span>
                                <span>Lunas</span>
                            </span>
                        @endif
                    </td>

                    <td style="text-align: center;">
                        <button type="button"
                                class="btn-action-trigger"
                                onclick="toggleSmartActionDropdown(this, event, '{{ $menuId }}')"
                                aria-label="Aksi Bukti Kas Masuk {{ $bayar->bkm_no }}">
                            <span>Aksi</span>
                            <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                        </button>
                        <div id="{{ $menuId }}" class="action-dropdown-menu">
                            <a href="{{ route('keuangan.bayar_piutang.show', $bayar->bayar_id) }}" class="action-dropdown-item">
                                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                <span>Lihat Kuitansi</span>
                            </a>

                            @if ($bayar->status_cd === 'POSTED' && Auth::user()->canVoidBayarPiutang())
                                <button type="button"
                                        class="action-dropdown-item danger-item"
                                        onclick="openModalVoid('{{ $bayar->bayar_id }}', '{{ $bayar->bkm_no }}', 'Rp {{ number_format($bayar->total_bayar, 0, ',', '.') }}')">
                                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/></svg>
                                    <span>Batalkan (VOID)</span>
                                </button>
                            @endif
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="8">
                        <div class="table-empty-box">
                            <div class="table-empty-title">Belum ada riwayat penerimaan pembayaran customer</div>
                            <div class="table-empty-sub">Pencatatan kas masuk pelunasan faktur toko &amp; distributor akan muncul di tabel ini.</div>
                        </div>
                    </td>
                </tr>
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
                Menampilkan <strong>{{ $bayarList->firstItem() ?? 0 }}</strong> &ndash; <strong>{{ $bayarList->lastItem() ?? 0 }}</strong> dari <strong>{{ number_format($bayarList->total(), 0, ',', '.') }}</strong> BKM
            </span>

            <div class="erp-per-page-selector">
                <span>Baris:</span>
                <select id="bayarPiutangPerPageSelect" class="erp-per-page-control" aria-label="Jumlah baris per halaman">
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
                           id="bayarPiutangJumpPageInput"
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
