{{-- DATA TABLE --}}
<div class="transfer-table-responsive">
    <table class="transfer-table">
        <thead>
            <tr>
                <th class="col-no">No</th>
                <th class="col-doc">No. Transfer</th>
                <th class="col-tgl">Tanggal</th>
                <th class="col-asal">Gudang Asal</th>
                <th class="col-tujuan">Gudang Tujuan</th>
                <th class="col-qty">Total Item</th>
                <th class="col-status">Status</th>
                <th class="col-aksi">Aksi</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($transfers as $idx => $row)
                @php $menuId = 'actionMenuTransfer_' . $row->transfer_id; @endphp
                <tr ondblclick="openTransferDetailModal({{ $row->transfer_id }})" class="transfer-clickable-row">
                    <td class="cell-center cell-no">{{ $transfers->firstItem() + $idx }}</td>
                    <td>
                        <a href="{{ route('gudang.transfer.show', $row->transfer_id) }}"
                           onclick="openTransferDetailModal({{ $row->transfer_id }}, event)"
                           class="transfer-doc-link">
                            {{ $row->transfer_no }}
                        </a>
                        @if($row->no_surat_jalan)
                            <div class="transfer-subtext">SJ: {{ $row->no_surat_jalan }}</div>
                        @endif
                        @if($row->tipe_transfer === 'PINJAMAN')
                            <div><span class="transfer-type-badge is-pinjaman">PINJAMAN</span></div>
                        @elseif($row->tipe_transfer === 'PENGEMBALIAN')
                            <div>
                                <span class="transfer-type-badge is-pengembalian">PENGEMBALIAN</span>
                                @if($row->parentPinjaman)
                                    <div>
                                        <a href="{{ route('gudang.transfer.show', $row->parentPinjaman->transfer_id) }}" class="transfer-ref-link">
                                            Ref: {{ $row->parentPinjaman->transfer_no }}
                                        </a>
                                    </div>
                                @endif
                            </div>
                        @endif
                    </td>
                    <td>{{ Carbon\Carbon::parse($row->transfer_tgl)->format('d/m/Y') }}</td>
                    <td>
                        <div class="transfer-gudang-name">{{ $row->gudangAsal?->gudang_nm ?? '-' }}</div>
                        <div class="transfer-gudang-code">[{{ $row->gudangAsal?->gudang_cd ?? '-' }}]</div>
                    </td>
                    <td>
                        <div class="transfer-gudang-name">{{ $row->gudangTujuan?->gudang_nm ?? '-' }}</div>
                        <div class="transfer-gudang-code">[{{ $row->gudangTujuan?->gudang_cd ?? '-' }}]</div>
                    </td>
                    <td class="cell-right">
                        <div class="transfer-qty-val">{{ number_format($row->total_qty, 1, ',', '.') }}</div>
                        <div class="transfer-subtext">{{ $row->details->count() }} Baris</div>
                    </td>
                    <td class="cell-center">
                        @php
                            $isVoid = $row->isVoid() || $row->status_st === 'VOID';
                            $isInTransit = $row->isInTransit() || $row->status_st === 'IN_TRANSIT';
                            $isCompletedOrPosted = in_array($row->status_st, ['COMPLETED', 'POSTED'], true) || (!$isVoid && !$isInTransit);
                            $fmtTrfQty = static fn (float $val): string => rtrim(rtrim(number_format($val, 2, ',', '.'), '0'), ',');
                            $totalTransferQty = (float) $row->total_qty;
                            $qtyFmt = $fmtTrfQty($totalTransferQty);
                        @endphp

                        @if($isVoid)
                            <div class="trf-status-stack">
                                <span class="trf-status-pill is-red">
                                    <span class="trf-dot" aria-hidden="true"></span>
                                    <span>Dibatalkan</span>
                                </span>
                            </div>
                        @elseif($row->tipe_transfer === 'PINJAMAN')
                            @php
                                $loanSt = $row->loan_status_st;
                                $totalKembaliQty = (float) $row->details->sum(fn ($d) => (float) ($d->qty_dikembalikan ?? 0));
                                $kembaliFmt = $fmtTrfQty($totalKembaliQty);
                                $kembaliPct = $totalTransferQty > 0 ? round(($totalKembaliQty / $totalTransferQty) * 100) : 0;

                                $step2State = $isInTransit ? 'active' : 'done';
                                $step3State = in_array($loanSt, ['DIKEMBALIKAN_SEBAGIAN', 'DIKEMBALIKAN_LUNAS'], true) ? 'done' : 'pending';
                                $step4State = $loanSt === 'DIKEMBALIKAN_LUNAS' ? 'done' : 'pending';

                                $transferSteps = [
                                    [
                                        'label' => 'Dikirim',
                                        'short_label' => 'Kirim',
                                        'icon' => 'truck',
                                        'state' => 'done',
                                        'tooltip' => 'Dikirim: Dokumen pinjaman dibuat & dikirim',
                                    ],
                                    [
                                        'label' => 'Diterima Peminjam',
                                        'short_label' => 'Terima',
                                        'icon' => 'box',
                                        'state' => $step2State,
                                        'tooltip' => $step2State === 'done' ? 'Diterima Peminjam: Barang sudah diterima peminjam' : 'Diterima Peminjam: Menunggu konfirmasi terima',
                                    ],
                                    [
                                        'label' => 'Kembali Sebagian',
                                        'short_label' => 'Cicil',
                                        'icon' => 'undo',
                                        'state' => $step3State,
                                        'tooltip' => $step3State === 'done' ? 'Kembali Sebagian: Sudah ada pengembalian barang' : 'Kembali Sebagian: Belum ada pengembalian',
                                    ],
                                    [
                                        'label' => 'Kembali Lunas',
                                        'short_label' => 'Lunas',
                                        'icon' => 'check',
                                        'state' => $step4State,
                                        'tooltip' => $step4State === 'done' ? 'Kembali Lunas: Seluruh pinjaman telah dikembalikan' : 'Kembali Lunas: Menunggu pelunasan pinjaman',
                                    ],
                                ];

                                $transferSubtext = $isInTransit
                                    ? 'Dalam Perjalanan • ' . $qtyFmt . ' Qty'
                                    : match ($loanSt) {
                                        'DIPINJAMKAN' => 'Dipinjamkan • ' . $kembaliFmt . ' / ' . $qtyFmt . ' kembali',
                                        'DIKEMBALIKAN_SEBAGIAN' => 'Kembali Sebagian • ' . $kembaliFmt . ' / ' . $qtyFmt . ' (' . $kembaliPct . '%)',
                                        'DIKEMBALIKAN_LUNAS' => 'Kembali Lunas • ' . $kembaliFmt . ' / ' . $qtyFmt,
                                        default => 'Diterima • ' . $qtyFmt . ' Qty',
                                    };
                            @endphp
                            <x-row-stepper :steps="$transferSteps" :subtext="$transferSubtext" align="center" />
                        @elseif($row->tipe_transfer === 'PENGEMBALIAN')
                            @php
                                $step2State = $isInTransit ? 'active' : 'done';
                                $step3State = $isCompletedOrPosted ? 'done' : 'pending';

                                $transferSteps = [
                                    [
                                        'label' => 'Dikirim Balik',
                                        'short_label' => 'Balik',
                                        'icon' => 'undo',
                                        'state' => 'done',
                                        'tooltip' => 'Dikirim Balik: Barang pengembalian dikirim',
                                    ],
                                    [
                                        'label' => 'Dalam Perjalanan',
                                        'short_label' => 'Jalan',
                                        'icon' => 'truck',
                                        'state' => $step2State,
                                        'tooltip' => $isInTransit ? 'Dalam Perjalanan: Menunggu diterima pemilik' : 'Dalam Perjalanan: Pengiriman tiba',
                                    ],
                                    [
                                        'label' => 'Diterima Pemilik',
                                        'short_label' => 'Terima',
                                        'icon' => 'check',
                                        'state' => $step3State,
                                        'tooltip' => $step3State === 'done' ? 'Diterima Pemilik: Pengembalian selesai' : 'Diterima Pemilik: Menunggu konfirmasi terima',
                                    ],
                                ];

                                $transferSubtext = $isInTransit ? 'Dalam Perjalanan • ' . $qtyFmt . ' Qty' : 'Diterima • ' . $qtyFmt . ' Qty';
                            @endphp
                            <x-row-stepper :steps="$transferSteps" :subtext="$transferSubtext" align="center" />
                        @else
                            @php
                                $step2State = $isInTransit ? 'active' : 'done';
                                $step3State = $isCompletedOrPosted ? 'done' : 'pending';

                                $transferSteps = [
                                    [
                                        'label' => 'Dibuat / Dikirim',
                                        'short_label' => 'Kirim',
                                        'icon' => 'clipboard',
                                        'state' => 'done',
                                        'tooltip' => 'Dibuat / Dikirim: Transfer dibuat & dikirim dari gudang asal',
                                    ],
                                    [
                                        'label' => 'Dalam Perjalanan',
                                        'short_label' => 'Jalan',
                                        'icon' => 'truck',
                                        'state' => $step2State,
                                        'tooltip' => $isInTransit ? 'Dalam Perjalanan: Menunggu konfirmasi gudang tujuan' : 'Dalam Perjalanan: Pengiriman tiba',
                                    ],
                                    [
                                        'label' => 'Diterima Gudang Tujuan',
                                        'short_label' => 'Terima',
                                        'icon' => 'check',
                                        'state' => $step3State,
                                        'tooltip' => $step3State === 'done' ? 'Diterima Gudang Tujuan: Stok telah diterima' : 'Diterima Gudang Tujuan: Menunggu penerimaan',
                                    ],
                                ];

                                $transferSubtext = $isInTransit ? 'Dalam Perjalanan • ' . $qtyFmt . ' Qty' : 'Diterima • ' . $qtyFmt . ' Qty';
                            @endphp
                            <x-row-stepper :steps="$transferSteps" :subtext="$transferSubtext" align="center" />
                        @endif
                    </td>
                    <td class="cell-center">
                        <button type="button" class="btn-action-trigger" onclick="toggleSmartActionDropdown(this, event, '{{ $menuId }}')">
                            <span>Aksi</span>
                            <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                            </svg>
                        </button>
                        <div id="{{ $menuId }}" class="action-dropdown-menu">
                            <button type="button" class="action-dropdown-item" onclick="openTransferDetailModal({{ $row->transfer_id }})">
                                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                </svg>
                                <span>Lihat Detail</span>
                            </button>
                            <a href="{{ route('gudang.transfer.show', $row->transfer_id) }}" class="action-dropdown-item">
                                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 8V4m0 0h4M4 4l5 5m11-1V4m0 0h-4m4 0l-5 5M4 16v4m0 0h4m-4 0l5-5m11 5l-5-5m5 5v-4m0 4h-4"/>
                                </svg>
                                <span>Buka Layar Penuh</span>
                            </a>
                            <a href="{{ route('gudang.transfer.pdf', $row->transfer_id) }}" target="_blank" class="action-dropdown-item">
                                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/>
                                </svg>
                                <span>Cetak Surat Jalan</span>
                            </a>
                            @if($row->isInTransit() && (!auth()->user() || auth()->user()->canAccessGudang((int) $row->gudang_tujuan_id)))
                                @php
                                    $receiveItemsPayload = $row->details->map(function ($d) {
                                        return [
                                            'transfer_dtl_id' => $d->transfer_dtl_id,
                                            'barang_cd'       => $d->barang?->barang_cd ?? '-',
                                            'barang_nm'       => $d->barang?->barang_nm ?? '-',
                                            'batch_no'        => $d->batch_no,
                                            'grade_cd'        => $d->grade_cd ?: 'NON-GRADE',
                                            'qty_transfer'    => (float) $d->qty_transfer,
                                            'satuan_nm'       => $d->barang?->satuanDasar?->satuan_nm ?? 'Unit',
                                        ];
                                    })->values();
                                @endphp
                                <button type="button"
                                        class="action-dropdown-item"
                                        data-items='@json($receiveItemsPayload)'
                                        onclick="openReceiveTransferModal({{ $row->transfer_id }}, '{{ $row->transfer_no }}', this)">
                                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                                    </svg>
                                    <span>Konfirmasi Terima Barang</span>
                                </button>
                            @endif
                            @if($row->tipe_transfer === 'PINJAMAN' && in_array($row->loan_status_st, ['DIPINJAMKAN', 'DIKEMBALIKAN_SEBAGIAN'], true) && (auth()->user()?->isSuperAdmin() || auth()->user()?->canAccessGudang((int) $row->gudang_tujuan_id)))
                                <button type="button" class="action-dropdown-item" onclick="openReturnLoanModal({{ $row->transfer_id }})">
                                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h10a8 8 0 018 8v2M3 10l6 6m-6-6l6-6"/>
                                    </svg>
                                    <span>Kembalikan Barang</span>
                                </button>
                            @endif
                            @if(($row->isPosted() || $row->isInTransit()) && Auth::user()?->canVoidTransfer())
                                <div class="action-dropdown-divider"></div>
                                <button type="button" class="action-dropdown-item danger-item" onclick="openVoidTransferModal({{ $row->transfer_id }}, '{{ $row->transfer_no }}')">
                                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                    </svg>
                                    <span>Batalkan (VOID)</span>
                                </button>
                            @endif
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" class="transfer-empty-cell">
                        <div class="transfer-empty-state">
                            <svg width="34" height="34" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"/>
                            </svg>
                            <span class="transfer-empty-title">Belum ada dokumen transfer antar-gudang</span>
                            <span class="transfer-empty-desc">
                                @if(!empty($hasActiveFilter))
                                    Tidak ditemukan dokumen transfer yang sesuai dengan kriteria filter atau pencarian Anda.
                                @else
                                    Klik tombol Catat Transfer Baru untuk memindahkan stok fisik antar-gudang.
                                @endif
                            </span>
                        </div>
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

{{-- MODERN PAGINATION & BARIS SELECTOR --}}
@if($transfers->total() > 0)
    <div class="transfer-pagination-container">
        <div class="transfer-pagination-info">
            <span>
                Menampilkan <strong>{{ $transfers->firstItem() ?? 0 }}</strong> &ndash; <strong>{{ $transfers->lastItem() ?? 0 }}</strong> dari <strong>{{ number_format($transfers->total(), 0, ',', '.') }}</strong> dokumen
            </span>

            <div class="transfer-per-page-selector">
                <label for="transferPerPageSelect">Baris:</label>
                <select id="transferPerPageSelect" class="transfer-per-page-control" onchange="changeTransferPerPage(this.value)">
                    @foreach ([10, 15, 25, 50] as $size)
                        <option value="{{ $size }}" {{ ($perPage ?? 15) == $size ? 'selected' : '' }}>{{ $size }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        @if($transfers->hasPages())
            <div class="transfer-pagination-nav">
                @if($transfers->onFirstPage())
                    <span class="transfer-page-btn disabled" aria-disabled="true">
                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
                        <span>Prev</span>
                    </span>
                @else
                    <a href="{{ $transfers->previousPageUrl() }}" class="transfer-page-btn" rel="prev">
                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
                        <span>Prev</span>
                    </a>
                @endif

                <div class="transfer-page-numbers">
                    @php
                        $currentPage = $transfers->currentPage();
                        $lastPage = $transfers->lastPage();
                        $start = max(1, $currentPage - 1);
                        $end = min($lastPage, $currentPage + 1);
                        if ($currentPage <= 2) {
                            $end = min($lastPage, 4);
                        }
                        if ($currentPage >= $lastPage - 1) {
                            $start = max(1, $lastPage - 3);
                        }
                    @endphp

                    @if($start > 1)
                        <a href="{{ $transfers->url(1) }}" class="transfer-page-number">1</a>
                        @if($start > 2)
                            <span class="transfer-page-dots">&hellip;</span>
                        @endif
                    @endif

                    @for($page = $start; $page <= $end; $page++)
                        @if($page == $currentPage)
                            <span class="transfer-page-number active">{{ $page }}</span>
                        @else
                            <a href="{{ $transfers->url($page) }}" class="transfer-page-number">{{ $page }}</a>
                        @endif
                    @endfor

                    @if($end < $lastPage)
                        @if($end < $lastPage - 1)
                            <span class="transfer-page-dots">&hellip;</span>
                        @endif
                        <a href="{{ $transfers->url($lastPage) }}" class="transfer-page-number">{{ $lastPage }}</a>
                    @endif
                </div>

                @if($transfers->hasMorePages())
                    <a href="{{ $transfers->nextPageUrl() }}" class="transfer-page-btn" rel="next">
                        <span>Next</span>
                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                    </a>
                @else
                    <span class="transfer-page-btn disabled" aria-disabled="true">
                        <span>Next</span>
                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                    </span>
                @endif
            </div>
        @endif
    </div>
@endif
