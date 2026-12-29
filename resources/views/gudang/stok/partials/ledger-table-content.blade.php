<div class="ledger-table-wrap">
    <table class="ledger-data-table">
        <thead>
            <tr>
                <th class="ledger-col-no">No</th>
                <th>Tanggal</th>
                <th>No. Dokumen Ref</th>
                <th>Tipe Transaksi</th>
                <th>Nomor Batch</th>
                <th class="ledger-col-center">Grade</th>
                <th>Perusahaan / Lokasi</th>
                <th class="ledger-col-right">Masuk (+)</th>
                <th class="ledger-col-right">Keluar (-)</th>
                <th class="ledger-col-right">Saldo Berjalan</th>
                <th>Keterangan</th>
                <th class="ledger-col-center">Aksi</th>
            </tr>
        </thead>
        <tbody>
            @if ($ledgerList)
                @forelse ($ledgerList as $index => $row)
                    <tr>
                        <td class="ledger-col-no">{{ $ledgerList->firstItem() + $index }}</td>
                        <td class="ledger-date-cell">
                            {{ \Carbon\Carbon::parse($row->transaksi_tgl)->format('d/m/Y') }}
                            <span class="ledger-time-sub">
                                {{ \Carbon\Carbon::parse($row->created_at)->format('H:i') }}
                            </span>
                        </td>
                        <td>
                            @if (str_starts_with($row->dokumen_no, 'GR-'))
                                <a href="{{ route('gudang.terima.index', ['search' => $row->dokumen_no]) }}" class="ledger-doc-link">
                                    {{ $row->dokumen_no }}
                                </a>
                            @else
                                <span class="ledger-doc-text">{{ $row->dokumen_no }}</span>
                            @endif
                        </td>
                        <td>
                            @if ($row->tipe_transaksi_cd === 'IN')
                                <span class="ledger-pill-badge ledger-badge-in"><span class="dot"></span><span>MASUK (IN)</span></span>
                            @else
                                <span class="ledger-pill-badge ledger-badge-out"><span class="dot"></span><span>KELUAR (OUT)</span></span>
                            @endif
                        </td>
                        <td>
                            <span class="batch-clickable" onclick="showBatchDetailModal('{{ $row->batch_no }}', {{ $row->barang_id }})" title="Klik untuk menelusuri isi detail &amp; riwayat batch">
                                {{ $row->batch_no }}
                            </span>
                        </td>
                        <td class="ledger-col-center">
                            @php $gBadge = \App\Models\MasterData\MstBarang::resolveGradeBadge($row->grade_cd); @endphp
                            <span class="ledger-pill-badge ledger-badge-grade-{{ $gBadge['tone'] }}"><span class="dot"></span><span>{{ $gBadge['label'] }}</span></span>
                        </td>
                        <td>
                            <span class="ledger-lokasi-text">{{ $row->gudang?->gudang_nm }}</span>
                        </td>
                        <td class="ledger-col-right ledger-qty-in">
                            @if ($row->tipe_transaksi_cd === 'IN')
                                +{{ number_format((float) $row->qty, 2, ',', '.') }}
                            @else
                                <span class="ledger-qty-dash">-</span>
                            @endif
                        </td>
                        <td class="ledger-col-right ledger-qty-out">
                            @if ($row->tipe_transaksi_cd === 'OUT')
                                -{{ number_format((float) $row->qty, 2, ',', '.') }}
                            @else
                                <span class="ledger-qty-dash">-</span>
                            @endif
                        </td>
                        <td class="ledger-col-right ledger-saldo-val">
                            {{ number_format((float) $row->saldoakhir_qty, 2, ',', '.') }}
                        </td>
                        <td class="ledger-ket-text">
                            {{ $row->keterangan_txt ?? '-' }}
                        </td>
                        <td class="ledger-col-center">
                            @php
                                $menuId = 'dropdown-ledger-' . $row->ledger_id;
                            @endphp
                            <button type="button"
                                    class="btn-action-trigger"
                                    onclick="toggleSmartActionDropdown(this, event, '{{ $menuId }}')">
                                <span>Aksi</span>
                                <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                            </button>
                            <div id="{{ $menuId }}" class="action-dropdown-menu">
                                <button type="button" class="action-dropdown-item" onclick="showBatchDetailModal('{{ $row->batch_no }}', {{ $row->barang_id }})">
                                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"/></svg>
                                    <span>Dossier Batch</span>
                                </button>
                                @if (str_starts_with($row->dokumen_no, 'GR-'))
                                    <a href="{{ route('gudang.terima.index', ['search' => $row->dokumen_no]) }}" class="action-dropdown-item">
                                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                        <span>Lihat Penerimaan</span>
                                    </a>
                                @elseif (str_starts_with($row->dokumen_no, 'PK-') || str_starts_with($row->dokumen_no, 'OUT-'))
                                    <a href="{{ route('gudang.pemakaian.index', ['search' => $row->dokumen_no]) }}" class="action-dropdown-item">
                                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                        <span>Lihat Pemakaian</span>
                                    </a>
                                @elseif (str_starts_with($row->dokumen_no, 'ADJ-'))
                                    <a href="{{ route('gudang.adjustment.index', ['search' => $row->dokumen_no]) }}" class="action-dropdown-item">
                                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                        <span>Lihat Adjustment</span>
                                    </a>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="12" class="ledger-empty-cell">
                            Belum ada riwayat mutasi stok untuk barang dan filter yang dipilih.
                        </td>
                    </tr>
                @endforelse
            @else
                <tr>
                    <td colspan="12" class="ledger-empty-cell">
                        Silakan pilih barang terlebih dahulu untuk melihat kartu stok.
                    </td>
                </tr>
            @endif
        </tbody>
    </table>
</div>

@if ($ledgerList && $ledgerList->hasPages())
    <div class="stok-pagination-footer">
        {{ $ledgerList->withQueryString()->links() }}
    </div>
@endif
