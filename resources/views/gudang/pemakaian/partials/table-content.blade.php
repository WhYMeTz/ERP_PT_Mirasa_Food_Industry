@if ($viewType === 'item')
    {{-- VIEW 1: BUKU REKAP BAHAN KELUAR --}}
    <div class="pk-table-scroll">
        <table class="pk-table-items">
            <thead>
                <tr>
                    <th class="col-center" style="width: 42px;">No</th>
                    <th>Tgl &amp; No. Dokumen</th>
                    <th>Gudang &amp; Tujuan / SPK</th>
                    <th>Bahan Keluar</th>
                    <th>No. Batch (FIFO)</th>
                    <th class="col-right">Qty Keluar</th>
                    <th class="col-right">Sisa Barang</th>
                    <th class="col-center">Status</th>
                    <th class="col-right" style="width: 95px;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($dataList as $index => $row)
                    <tr>
                        <td class="col-center" style="color: #64748b;">
                            {{ $dataList->firstItem() + $index }}
                        </td>
                        <td>
                            <div class="pk-table-date">
                                {{ \Carbon\Carbon::parse($row->header?->pakai_tgl)->format('d/m/Y') }}
                            </div>
                            <div style="display: flex; align-items: center; gap: 0.3rem; flex-wrap: wrap; margin-top: 2px;">
                                <a href="{{ route('gudang.pemakaian.show', $row->header?->pakai_id) }}" class="pk-table-no">
                                    {{ $row->header?->pakai_no ?? '-' }}
                                </a>
                                @if(($row->header?->status_st ?? 'POSTED') === 'DRAFT')
                                    <span class="pk-pill-tag is-koreksi">PROSES</span>
                                @endif
                                @if($row->header?->is_ada_koreksi)
                                    <span class="pk-pill-tag is-koreksi" title="Data telah dikoreksi verifikator">Koreksi</span>
                                @endif
                            </div>
                        </td>
                        <td>
                            <span class="pk-entity-name">{{ $row->header?->gudang?->gudang_nm ?? '-' }}</span>
                            @php
                                $rowPabrik = !empty($row->header?->lokasi_pabrik) ? strtoupper($row->header?->lokasi_pabrik) : (str_contains(strtoupper($row->header?->pakai_no ?? ''), 'BMB') ? 'BMB' : (str_contains(strtoupper($row->header?->pakai_no ?? ''), 'MFI') ? 'MFI' : null));
                                $rowProdNo = $row->header?->produksi?->produksi_no ?? $row->header?->produksiTerkait?->produksi_no;
                                $rowPackNo = $row->header?->packaging?->pack_no;
                            @endphp
                            <div style="margin-top: 3px; display: flex; flex-wrap: wrap; gap: 0.3rem; align-items: center;">
                                @if($rowPabrik === 'BMB')
                                    <span class="pk-pill-tag is-pabrik" title="CV Bahtera Mandiri Bersama">BMB</span>
                                @elseif($rowPabrik === 'MFI')
                                    <span class="pk-pill-tag is-pabrik" title="PT Mirasa Food Industry">MFI</span>
                                @endif
                                @if(!empty($row->header?->shift_cd))
                                    <span class="pk-pill-tag is-shift">Shift {{ strtoupper($row->header->shift_cd) }}</span>
                                @endif
                                <span class="pk-pill-tag is-tujuan">
                                    {{ $row->keterangan_txt ?? ($row->header?->tujuan_pemakaian ?? '-') }}
                                </span>
                                @if($row->header?->gudangTujuan)
                                    <span class="pk-pill-tag" title="Gudang Tujuan Produksi: {{ $row->header->gudangTujuan->gudang_nm }}">
                                        {{ $row->header->gudangTujuan->gudang_nm }}
                                    </span>
                                @endif
                                @if(!empty($rowProdNo))
                                    <span class="pk-pill-tag is-ticket" title="Tiket Produksi Terkait">{{ $rowProdNo }}</span>
                                @endif
                                @if(!empty($rowPackNo))
                                    <span class="pk-pill-tag is-ticket" title="Tiket Packaging Terkait">{{ $rowPackNo }}</span>
                                @endif
                            </div>
                        </td>
                        <td>
                            <span class="pk-entity-name">{{ $row->barang?->barang_nm ?? '-' }}</span>
                            <div style="display: flex; align-items: center; gap: 0.35rem; margin-top: 2px; flex-wrap: wrap;">
                                <span class="pk-code-mono">{{ $row->barang?->barang_cd ?? '-' }}</span>
                                <span class="pk-pill-tag">
                                    {{ $row->barang?->jenisBarang?->jenis_barang_nm ?? ($row->barang?->jenisBarang?->jenis_barang_cd ?? '-') }}
                                </span>
                            </div>
                        </td>
                        <td>
                            <div style="display: flex; align-items: center; gap: 0.3rem; flex-wrap: wrap;">
                                <span class="pk-batch-chip">{{ $row->batch_no }}</span>
                                @if(!empty($row->grade_cd))
                                    @php
                                        $gBadge = \App\Models\MasterData\MstBarang::resolveGradeBadge($row->grade_cd);
                                        $gDot = ($gBadge['tone'] === 'a') ? 'is-a' : (($gBadge['tone'] === 'b') ? 'is-b' : 'is-c');
                                    @endphp
                                    <span class="pk-grade-pill">
                                        <span class="pk-grade-dot {{ $gDot }}"></span>
                                        <span>{{ $gBadge['label'] }}</span>
                                    </span>
                                @endif
                            </div>
                        </td>
                        <td class="col-right">
                            <span class="pk-qty-value">{{ number_format((float) $row->qty_keluar, 2, ',', '.') }}</span>
                            <span class="pk-qty-unit">{{ $row->barang?->satuanDasar?->satuan_nm ?? '-' }}</span>
                        </td>
                        <td class="col-right">
                            <span class="pk-qty-value {{ ($row->sisa_gudang_qty ?? 0) > 0 ? 'is-positive' : 'is-zero' }}">
                                {{ number_format((float) ($row->sisa_gudang_qty ?? 0), 2, ',', '.') }}
                            </span>
                            <span class="pk-qty-unit">{{ $row->barang?->satuanDasar?->satuan_nm ?? '-' }}</span>
                            @if(!empty($row->batch_no) && isset($row->sisa_batch_qty))
                                <div class="pk-table-subtext">
                                    Batch: {{ number_format((float) $row->sisa_batch_qty, 2, ',', '.') }}
                                </div>
                            @endif
                        </td>
                        <td class="col-center">
                            @if(($row->header?->status_st ?? 'POSTED') === 'DRAFT')
                                <span class="pk-status-indicator pk-status-proses">
                                    <span class="pk-status-dot"></span>
                                    <span>PROSES</span>
                                </span>
                            @else
                                <span class="pk-status-indicator pk-status-selesai">
                                    <span class="pk-status-dot"></span>
                                    <span>SELESAI</span>
                                </span>
                            @endif
                        </td>
                        <td class="col-right" style="position: relative;">
                            @php $rowMenuId = 'dropdown-pakai-item-' . $row->pakaidtl_id; @endphp
                            <button type="button" class="btn-action-trigger" onclick="toggleSmartActionDropdown(this, event, '{{ $rowMenuId }}')">
                                <span>Aksi</span>
                                <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                            </button>
                            <div id="{{ $rowMenuId }}" class="action-dropdown-menu">
                                <a href="{{ route('gudang.pemakaian.show', $row->header?->pakai_id) }}" class="action-dropdown-item">
                                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                    <span>Lihat Detail BPPB</span>
                                </a>
                                <a href="{{ route('gudang.pemakaian.export-pdf', $row->header?->pakai_id) }}" target="_blank" class="action-dropdown-item">
                                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                                    <span>Cetak BPPB (PDF)</span>
                                </a>
                                @if(Auth::user()?->canEditPemakaian() && ($row->header?->status_st ?? 'POSTED') === 'DRAFT')
                                    <a href="{{ route('gudang.pemakaian.edit', $row->header?->pakai_id) }}" class="action-dropdown-item">
                                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                        <span>Edit Dokumen</span>
                                    </a>
                                @endif
                                @if(Auth::user()?->canDeletePemakaian() && ($row->header?->status_st ?? 'POSTED') === 'DRAFT')
                                    <div class="action-dropdown-divider"></div>
                                    <button type="button" class="action-dropdown-item danger-item" onclick="openDeletePemakaianModal({{ $row->header?->pakai_id }}, '{{ $row->header?->pakai_no }}', '{{ addslashes($row->header?->tujuan_pemakaian ?? '') }}')">
                                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                        <span>Hapus Dokumen</span>
                                    </button>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" class="pk-empty-cell">
                            @if (!empty($hasActiveFilter))
                                Tidak ada data rincian bahan keluar yang sesuai dengan filter.
                            @else
                                Belum ada riwayat transaksi pengeluaran barang. Klik tombol <strong>Catat Pemakaian Bahan</strong> di atas.
                            @endif
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
@else
    {{-- VIEW 2: DAFTAR DOKUMEN PENGELUARAN (STANDAR PO PEMBELIAN) --}}
    <div class="pk-table-scroll">
        <table class="pk-table-items">
            <thead>
                <tr>
                    <th class="col-center" style="width: 42px;">No</th>
                    <th>Nomor Pengeluaran (BPPB)</th>
                    <th>Tanggal Keluar</th>
                    <th>Gudang Asal</th>
                    <th>Tujuan Pemakaian / SPK</th>
                    <th class="col-center">Status Dokumen</th>
                    <th class="col-right">Total Fisik Keluar</th>
                    <th class="col-right" style="width: 95px;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($dataList as $index => $hdr)
                    @php
                        $sumQty = (float) $hdr->details->sum('qty_keluar');
                        $satuanFirst = $hdr->details->first()?->barang?->satuanDasar?->satuan_nm ?? 'Kg';
                    @endphp
                    <tr>
                        <td class="col-center" style="color: #64748b;">
                            {{ $dataList->firstItem() + $index }}
                        </td>
                        <td>
                            <div style="display: flex; align-items: center; gap: 0.35rem; flex-wrap: wrap;">
                                <a href="javascript:void(0)"
                                   onclick="openPakaiDetailModal({{ $hdr->pakai_id }})"
                                   class="pk-table-no"
                                   title="Klik untuk membuka popup detail dokumen BPPB">
                                    {{ $hdr->pakai_no }}
                                </a>
                                @if($hdr->is_ada_koreksi)
                                    <span class="pk-pill-tag is-koreksi" title="Dokumen ini telah disesuaikan">Ada Koreksi</span>
                                @endif
                            </div>
                            <span class="pk-table-subtext" style="display: block; margin-top: 2px;">
                                {{ $hdr->details->count() }} item bahan fisik
                            </span>
                        </td>
                        <td>
                            <div class="pk-table-date">
                                {{ \Carbon\Carbon::parse($hdr->pakai_tgl)->format('d/m/Y') }}
                            </div>
                            @if(!empty($hdr->created_dt))
                                <span class="pk-table-subtext" style="display: block;">
                                    {{ \Carbon\Carbon::parse($hdr->created_dt)->format('H:i') }} WIB
                                </span>
                            @endif
                        </td>
                        <td>
                            <span class="pk-entity-name">{{ $hdr->gudang?->gudang_nm ?? '-' }}</span>
                            <span class="pk-code-mono">{{ $hdr->gudang?->gudang_cd ?? '' }}</span>
                        </td>
                        <td>
                            @php
                                $hdrPabrik = !empty($hdr->lokasi_pabrik) ? strtoupper($hdr->lokasi_pabrik) : (str_contains(strtoupper($hdr->pakai_no), 'BMB') ? 'BMB' : (str_contains(strtoupper($hdr->pakai_no), 'MFI') ? 'MFI' : null));
                                $hdrProdNo = $hdr->produksi?->produksi_no ?? $hdr->produksiTerkait?->produksi_no;
                                $hdrPackNo = $hdr->packaging?->pack_no;
                            @endphp
                            <div style="display: flex; flex-wrap: wrap; gap: 0.3rem; align-items: center;">
                                @if($hdrPabrik === 'BMB')
                                    <span class="pk-pill-tag is-pabrik" title="CV Bahtera Mandiri Bersama">BMB</span>
                                @elseif($hdrPabrik === 'MFI')
                                    <span class="pk-pill-tag is-pabrik" title="PT Mirasa Food Industry">MFI</span>
                                @endif
                                @if(!empty($hdr->shift_cd))
                                    <span class="pk-pill-tag is-shift">Shift {{ strtoupper($hdr->shift_cd) }}</span>
                                @endif
                                <span class="pk-pill-tag is-tujuan">
                                    {{ $hdr->tujuan_pemakaian }}
                                </span>
                                @if($hdr->gudangTujuan)
                                    <span class="pk-pill-tag" title="Gudang Tujuan Produksi: {{ $hdr->gudangTujuan->gudang_nm }}">
                                        {{ $hdr->gudangTujuan->gudang_nm }}
                                    </span>
                                @endif
                                @if(!empty($hdrProdNo))
                                    <span class="pk-pill-tag is-ticket" title="Tiket Produksi Terkait">{{ $hdrProdNo }}</span>
                                @endif
                                @if(!empty($hdrPackNo))
                                    <span class="pk-pill-tag is-ticket" title="Tiket Packaging Terkait">{{ $hdrPackNo }}</span>
                                @endif
                            </div>
                            @if(!empty($hdr->catatan_txt))
                                <span class="pk-table-subtext-truncate" title="{{ $hdr->catatan_txt }}">
                                    Memo: {{ $hdr->catatan_txt }}
                                </span>
                            @endif
                        </td>
                        <td class="col-center" style="white-space: nowrap;">
                            @php
                                $sb = $hdr->status_badge;
                                $isDone = $hdr->isSelesaiProduksi();
                            @endphp
                            <span class="pk-status-indicator {{ $isDone ? 'pk-status-selesai' : 'pk-status-proses' }}">
                                <span class="pk-status-dot"></span>
                                <span>{{ $sb['label'] }}</span>
                            </span>
                            <span class="pk-table-subtext" style="display: block; margin-top: 2px;">
                                @if(!$isDone)
                                    {{ $hdr->isPackagingTujuan() ? 'Bahan di Ruang Kemas' : 'Bahan di Lantai Kerja' }}
                                @else
                                    Output Tercatat
                                @endif
                            </span>
                        </td>
                        <td class="col-right">
                            <span class="pk-qty-value">{{ number_format($sumQty, 2, ',', '.') }}</span>
                            <span class="pk-qty-unit">{{ $satuanFirst }}</span>
                        </td>
                        <td class="col-right" style="position: relative;">
                            @php $hdrMenuId = 'dropdown-pakai-hdr-' . $hdr->pakai_id; @endphp
                            <button type="button" class="btn-action-trigger" onclick="toggleSmartActionDropdown(this, event, '{{ $hdrMenuId }}')">
                                <span>Aksi</span>
                                <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                            </button>
                            <div id="{{ $hdrMenuId }}" class="action-dropdown-menu">
                                <button type="button" class="action-dropdown-item" onclick="openPakaiDetailModal({{ $hdr->pakai_id }})">
                                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                    <span>Lihat Detail BPPB (Popup)</span>
                                </button>
                                <a href="{{ route('gudang.pemakaian.show', $hdr->pakai_id) }}" class="action-dropdown-item">
                                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                                    <span>Buka Halaman Lengkap</span>
                                </a>
                                <a href="{{ route('gudang.pemakaian.export-pdf', $hdr->pakai_id) }}" target="_blank" class="action-dropdown-item">
                                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                                    <span>Cetak BPPB (PDF)</span>
                                </a>
                                @if(Auth::user()?->canEditPemakaian() && ($hdr->status_st ?? 'POSTED') === 'DRAFT')
                                    <a href="{{ route('gudang.pemakaian.edit', $hdr->pakai_id) }}" class="action-dropdown-item">
                                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                        <span>Edit Dokumen</span>
                                    </a>
                                @endif
                                @if(Auth::user()?->canDeletePemakaian() && ($hdr->status_st ?? 'POSTED') === 'DRAFT')
                                    <div class="action-dropdown-divider"></div>
                                    <button type="button" class="action-dropdown-item danger-item" onclick="openDeletePemakaianModal({{ $hdr->pakai_id }}, '{{ $hdr->pakai_no }}', '{{ addslashes($hdr->tujuan_pemakaian ?? '') }}')">
                                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                        <span>Hapus Dokumen</span>
                                    </button>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="pk-empty-cell">
                            @if (!empty($hasActiveFilter))
                                Tidak ada dokumen pemakaian bahan yang sesuai dengan filter.
                            @else
                                Belum ada riwayat dokumen pengeluaran barang.
                            @endif
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endif

@include('gudang.pemakaian.partials.pagination-modern')
