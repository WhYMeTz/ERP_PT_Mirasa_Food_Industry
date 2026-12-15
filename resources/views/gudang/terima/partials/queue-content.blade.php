<div class="terima-queue-toolbar">
    <div class="terima-queue-search-wrap">
        <span class="terima-search-icon">
            <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
        </span>
        <input type="text"
               id="terimaQueueSearchInput"
               class="terima-search-input"
               placeholder="Cari No. QC, PO, Supplier, atau Barang..."
               autocomplete="off">
    </div>

    <div class="terima-queue-source-pills" role="group" aria-label="Filter Sumber Antrean">
        <button type="button" class="terima-queue-source-btn active" data-queue-source="ALL">Semua</button>
        <button type="button" class="terima-queue-source-btn" data-queue-source="QC">Via QC</button>
        <button type="button" class="terima-queue-source-btn" data-queue-source="PO">Via PO</button>
    </div>
</div>

@if ($pendingReceiveQueue->isEmpty())
    <div class="terima-queue-empty">
        <div class="terima-queue-empty-icon">
            <svg width="28" height="28" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.6" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
        </div>
        <div class="terima-queue-empty-title">Tidak ada antrean perlu diterima</div>
        <div class="terima-queue-empty-sub">Seluruh tiket QC siap gudang dan PO aktif telah selesai diproses.</div>
    </div>
@else
    <div class="terima-queue-table-scroll">
        <table class="terima-table terima-queue-table">
            <thead>
                <tr>
                    <th style="width: 110px;">Sumber</th>
                    <th style="min-width: 185px;">No. Dokumen &amp; Tanggal</th>
                    <th style="min-width: 220px;">Supplier &amp; Ref PO/SJ</th>
                    <th style="min-width: 240px;">Komoditas &amp; Sisa Qty</th>
                    <th style="width: 165px; text-align: right;">Aksi</th>
                </tr>
            </thead>
            <tbody id="terimaQueueTableBody">
                @foreach ($pendingReceiveQueue as $row)
                    @php
                        $isQc = ($row['type'] ?? '') === 'QC';
                        $docNo = $isQc ? ($row['qc_no'] ?? '-') : ($row['po_no'] ?? '-');
                        $createParams = $isQc
                            ? ['qc_id' => $row['qc_id']]
                            : array_filter([
                                'po_id' => $row['po_id'],
                                'retur_id' => !empty($row['open_replace_retur_id']) ? $row['open_replace_retur_id'] : null,
                            ], fn ($v) => $v !== null);
                        $createUrl = route('gudang.terima.create', $createParams);
                        $sisaFormatted = rtrim(rtrim(number_format((float) ($row['sisa_qty'] ?? 0), 2, ',', '.'), '0'), ',');
                        $searchBlob = strtolower(implode(' ', array_filter([
                            $docNo,
                            $row['po_no'] ?? '',
                            $row['sj_no'] ?? '',
                            $row['retur_no'] ?? '',
                            $row['retur_nos'] ?? '',
                            $row['open_replace_retur_nos'] ?? '',
                            $row['supplier_nm'] ?? '',
                            $row['item_summary'] ?? '',
                            $row['gudang_nm'] ?? '',
                            $isQc ? 'qc' : 'po',
                        ])));
                    @endphp
                    <tr class="terima-queue-row"
                        data-source="{{ $row['type'] }}"
                        data-search="{{ $searchBlob }}"
                        data-create-url="{{ $createUrl }}"
                        title="Klik ganda untuk langsung memproses penerimaan barang">
                        <td>
                            @if ($isQc)
                                <span class="terima-source-badge is-qc">Via QC</span>
                            @else
                                <span class="terima-source-badge is-po">Via PO</span>
                            @endif
                        </td>
                        <td>
                            <div class="terima-queue-doc-row">
                                <span class="terima-link-no">{{ $docNo }}</span>
                                @if (!empty($row['is_parsial']))
                                    <span class="terima-queue-parsial-pill">Parsial</span>
                                @endif
                            </div>
                            <div class="terima-date-text terima-queue-date-sub">{{ $row['tgl'] ?? '-' }}</div>
                        </td>
                        <td>
                            <div class="terima-supplier-name">{{ $row['supplier_nm'] ?? '-' }}</div>
                            <div class="terima-queue-ref-list">
                                @if ($isQc)
                                    @if (!empty($row['po_no']) && $row['po_no'] !== 'Non-PO')
                                        <span class="terima-queue-ref-pill">PO: {{ $row['po_no'] }}</span>
                                    @else
                                        <span class="terima-non-po">Non-PO</span>
                                    @endif
                                    @if (!empty($row['sj_no']))
                                        <span class="terima-queue-ref-pill">SJ: {{ $row['sj_no'] }}</span>
                                    @endif
                                    @if (!empty($row['retur_no']))
                                        <span class="terima-queue-retur-pill is-replace">Pengganti Retur: {{ $row['retur_no'] }}</span>
                                    @endif
                                @else
                                    @if (!empty($row['gudang_nm']) && $row['gudang_nm'] !== '-')
                                        <span class="terima-queue-ref-pill">Tujuan: {{ $row['gudang_nm'] }}</span>
                                    @endif
                                    @if ((float) ($row['open_replace_qty'] ?? 0) > 0.0001)
                                        @php
                                            $openReplaceFormatted = rtrim(rtrim(number_format((float) $row['open_replace_qty'], 2, ',', '.'), '0'), ',');
                                        @endphp
                                        <span class="terima-queue-retur-pill is-replace" title="Retur REPLACE terbuka: {{ $row['open_replace_retur_nos'] ?? '-' }}">
                                            Pengganti Retur: {{ !empty($row['open_replace_retur_nos']) ? $row['open_replace_retur_nos'] : '-' }} (Sisa {{ $openReplaceFormatted !== '' ? $openReplaceFormatted : '0' }} {{ $row['satuan'] ?? '' }})
                                        </span>
                                    @elseif (!empty($row['has_retur']))
                                        <span class="terima-queue-retur-pill is-info" title="Retur: {{ $row['retur_nos'] ?? '-' }}">
                                            Ada Retur ({{ (int) ($row['retur_count'] ?? 1) }})
                                        </span>
                                    @endif
                                @endif
                            </div>
                        </td>
                        <td>
                            <div class="terima-item-name">{{ $row['item_summary'] ?? '-' }}</div>
                            <div class="terima-queue-qty-line">
                                Sisa: <strong>{{ $sisaFormatted !== '' ? $sisaFormatted : '0' }}</strong> {{ $row['satuan'] ?? '' }}
                            </div>
                        </td>
                        <td style="text-align: right;">
                            @if (Auth::user()?->canCreateTerima())
                                <a href="{{ $createUrl }}" class="btn-terima-queue-action">
                                    <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/></svg>
                                    <span>Terima Barang</span>
                                </a>
                            @else
                                <span class="terima-non-po">Hanya Lihat</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
                <tr id="terimaQueueFilterEmpty" style="display: none;">
                    <td colspan="5" class="terima-queue-filter-empty-cell">
                        Tidak ada antrean yang cocok dengan pencarian atau filter sumber.
                    </td>
                </tr>
            </tbody>
        </table>
    </div>

    <div id="terimaQueuePagination" class="terima-pagination-container">
        <div class="terima-pagination-info">
            <span>
                Menampilkan <strong id="terimaQueueFirstItem">1</strong> &ndash; <strong id="terimaQueueLastItem">{{ min(10, $pendingReceiveQueue->count()) }}</strong> dari <strong id="terimaQueueTotalItems">{{ number_format($pendingReceiveQueue->count(), 0, ',', '.') }}</strong> antrean
            </span>

            <div class="terima-per-page-selector">
                <span>Baris:</span>
                <select id="terimaQueuePerPage" class="terima-per-page-control" aria-label="Jumlah baris antrean per halaman">
                    @foreach ([10, 15, 20, 25, 50, 100] as $size)
                        <option value="{{ $size }}" {{ $size === 10 ? 'selected' : '' }}>{{ $size }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="terima-pagination-nav">
            <button type="button" id="terimaQueuePrevBtn" class="terima-page-btn disabled" disabled aria-label="Halaman sebelumnya">
                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
                <span>Prev</span>
            </button>

            <div id="terimaQueuePageNumbers" class="terima-page-numbers"></div>

            <button type="button" id="terimaQueueNextBtn" class="terima-page-btn disabled" disabled aria-label="Halaman berikutnya">
                <span>Next</span>
                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
            </button>

            <div id="terimaQueuePageJump" class="terima-page-jump" style="display: none;">
                <span class="terima-jump-label">Ke:</span>
                <input type="number"
                       id="terimaQueueJumpInput"
                       class="terima-jump-input"
                       min="1"
                       max="1"
                       value="1"
                       title="Ketik nomor halaman lalu tekan Enter">
                <span id="terimaQueueJumpTotal" class="terima-jump-total">/ 1</span>
            </div>
        </div>
    </div>
@endif
