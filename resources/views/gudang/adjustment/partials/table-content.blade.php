@if ($viewType === 'item')
    <div class="adj-table-wrap">
        <table class="adj-table">
            <thead>
                <tr>
                    <th class="adj-th-center adj-col-no">No</th>
                    <th>Dokumen &amp; Tgl</th>
                    <th>Gudang</th>
                    <th>Komoditas &amp; Batch</th>
                    <th class="adj-th-right">Stok Sistem</th>
                    <th class="adj-th-right">Stok Fisik</th>
                    <th class="adj-th-right">Selisih Qty</th>
                    @if($canViewNilai ?? false)
                        <th class="adj-th-right">Nilai Selisih</th>
                    @endif
                    <th>Catatan</th>
                    <th class="adj-th-center adj-col-aksi">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($dataList as $index => $row)
                    @php
                        $hdr = $row->header;
                        $barang = $row->barang;
                        $stokSistem = (float) $row->stok_sistem_qty;
                        $stokFisik = (float) $row->stok_fisik_qty;
                        $hargaSatuan = (float) $row->harga_satuan;
                        $totalSistemNilai = (float) ($row->total_sistem_nilai ?: ($stokSistem * $hargaSatuan));
                        $totalFisikNilai = (float) ($row->total_fisik_nilai ?: ($stokFisik * $hargaSatuan));
                        $selisihQty = (float) $row->selisih_qty;
                        $selisihNilai = (float) $row->total_selisih_nilai;
                        $satuan = $barang->satuanDasar->satuan_cd ?? 'KG';
                        $gradeCd = strtoupper(trim((string) ($row->grade_cd ?? '')));
                        $gradeClass = match ($gradeCd) {
                            'A' => 'is-grade-a',
                            'B' => 'is-grade-b',
                            'C', 'REJECT' => 'is-grade-c',
                            default => 'is-match',
                        };
                    @endphp
                    <tr>
                        <td class="adj-td-center adj-col-no">
                            {{ $dataList->firstItem() + $index }}
                        </td>
                        <td>
                            <div class="adj-doc-date">{{ $hdr && $hdr->adj_tgl ? $hdr->adj_tgl->format('d/m/Y') : '-' }}</div>
                            <a href="{{ route('gudang.adjustment.show', $hdr->adj_id ?? 0) }}" class="adj-doc-link">
                                {{ $hdr->adj_no ?? '-' }}
                            </a>
                        </td>
                        <td>
                            <span class="adj-gudang-name">{{ $hdr->gudang->gudang_nm ?? '-' }}</span>
                        </td>
                        <td>
                            <span class="adj-item-name">{{ $barang->barang_nm ?? '-' }}</span>
                            <div class="adj-item-meta">
                                <span class="adj-item-code">{{ $barang->barang_cd ?? '-' }}</span>
                                @if($row->batch_no)
                                    <span class="adj-batch-tag">{{ $row->batch_no }}</span>
                                @else
                                    <span class="adj-akumulatif-tag">[Akumulatif]</span>
                                @endif
                                @if($gradeCd !== '' && $gradeCd !== 'NON-GRADE')
                                    <span class="adj-pill-dot {{ $gradeClass }}">
                                        <span class="dot"></span>
                                        <span>Grade {{ $gradeCd }}</span>
                                    </span>
                                @endif
                            </div>
                        </td>
                        <td class="adj-td-right">
                            <div class="adj-num-main">{{ number_format($stokSistem, 2, ',', '.') }} <span class="adj-num-unit">{{ $satuan }}</span></div>
                            @if($canViewNilai ?? false)
                                <div class="adj-num-sub">Rp {{ number_format($totalSistemNilai, 0, ',', '.') }}</div>
                            @endif
                        </td>
                        <td class="adj-td-right">
                            <div class="adj-num-main">{{ number_format($stokFisik, 2, ',', '.') }} <span class="adj-num-unit">{{ $satuan }}</span></div>
                            @if($canViewNilai ?? false)
                                <div class="adj-num-sub">Rp {{ number_format($totalFisikNilai, 0, ',', '.') }}</div>
                            @endif
                        </td>
                        <td class="adj-td-right">
                            <div class="adj-selisih-qty {{ $selisihQty < 0 ? 'is-deficit' : ($selisihQty > 0 ? 'is-surplus' : 'is-match') }}">
                                {{ $selisihQty > 0 ? '+' : '' }}{{ number_format($selisihQty, 2, ',', '.') }} {{ $satuan }}
                            </div>
                            @if($canViewHarga ?? false)
                                <div class="adj-num-sub">
                                    @if($hargaSatuan > 0)
                                        @Rp {{ number_format($hargaSatuan, 0, ',', '.') }}
                                    @else
                                        -
                                    @endif
                                </div>
                            @endif
                        </td>
                        @if($canViewNilai ?? false)
                            <td class="adj-td-right">
                                <div class="adj-nilai-diff {{ $selisihNilai < 0 ? 'is-deficit' : ($selisihNilai > 0 ? 'is-surplus' : 'is-match') }}">
                                    {{ $selisihNilai < 0 ? '-' : ($selisihNilai > 0 ? '+' : '') }}Rp {{ number_format(abs($selisihNilai), 0, ',', '.') }}
                                </div>
                                @if($selisihNilai < 0)
                                    <span class="adj-pill-dot is-deficit"><span class="dot"></span><span>DEFISIT</span></span>
                                @elseif($selisihNilai > 0)
                                    <span class="adj-pill-dot is-surplus"><span class="dot"></span><span>SURPLUS</span></span>
                                @else
                                    <span class="adj-pill-dot is-match"><span class="dot"></span><span>IMBANG</span></span>
                                @endif
                            </td>
                        @endif
                        <td>
                            @if($row->alasan_txt || ($hdr && $hdr->catatan_txt))
                                <span class="adj-catatan-text">{{ $row->alasan_txt ?: $hdr->catatan_txt }}</span>
                            @else
                                <span class="adj-catatan-empty">-</span>
                            @endif
                        </td>
                        <td class="adj-td-center adj-col-aksi">
                            <button type="button" class="btn-action-trigger"
                                    onclick="toggleSmartActionDropdown(this, event, 'menuAdj_{{ $row->adjdtl_id }}')">
                                <span>Aksi</span>
                                <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                            </button>

                            <div id="menuAdj_{{ $row->adjdtl_id }}" class="action-dropdown-menu">
                                <a href="{{ route('gudang.adjustment.show', $hdr->adj_id ?? 0) }}" class="action-dropdown-item">
                                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                    <span>Lihat Dokumen</span>
                                </a>

                                @if($hdr)
                                    <a href="{{ route('gudang.adjustment.worksheet-pdf', $hdr->adj_id) }}" target="_blank" class="action-dropdown-item">
                                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                                        <span>Cetak Worksheet</span>
                                    </a>
                                @endif

                                @if($hdr && $hdr->status_cd === 'DRAFT')
                                    @if(auth()->user()?->canCreateAdjustment())
                                        <a href="{{ route('gudang.adjustment.edit', $hdr->adj_id) }}" class="action-dropdown-item">
                                            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                            <span>Edit Draft</span>
                                        </a>
                                    @endif
                                    @if(auth()->user()?->canApproveAdjustment())
                                        <button type="button" class="action-dropdown-item"
                                                onclick="openApproveModal({{ $hdr->adj_id }}, '{{ $hdr->adj_no }}')">
                                            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                            <span>Setujui &amp; Posting</span>
                                        </button>
                                    @endif
                                @endif

                                @if($hdr && $hdr->status_cd !== 'VOID' && auth()->user()?->canVoidAdjustment())
                                    <button type="button" class="action-dropdown-item danger-item"
                                            onclick="openVoidModal({{ $hdr->adj_id }}, '{{ $hdr->adj_no }}')">
                                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/></svg>
                                        <span>Batalkan (Void)</span>
                                    </button>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ ($canViewNilai ?? false) ? 10 : 9 }}" class="adj-empty-cell">
                            Belum ada riwayat penyesuaian stok. Klik tombol <strong>+ Catat Stok Opname</strong> untuk membuat dokumen baru.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
@else
    <div class="adj-table-wrap">
        <table class="adj-table">
            <thead>
                <tr>
                    <th class="adj-th-center adj-col-no">No</th>
                    <th>No. Berita Acara</th>
                    <th class="adj-th-center">Tanggal</th>
                    <th>Gudang Simpan</th>
                    <th class="adj-th-center">Item</th>
                    <th class="adj-th-right">Net Qty</th>
                    @if($canViewNilai ?? false)
                        <th class="adj-th-right">Net Nilai</th>
                    @endif
                    <th class="adj-th-center">Status</th>
                    <th>Catatan Berita Acara</th>
                    <th class="adj-th-center adj-col-aksi">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($dataList as $index => $hdr)
                    @php
                        $netQty = (float) $hdr->total_selisih_qty;
                        $netNilai = (float) $hdr->total_selisih_nilai;
                    @endphp
                    <tr>
                        <td class="adj-td-center adj-col-no">
                            {{ $dataList->firstItem() + $index }}
                        </td>
                        <td>
                            <a href="{{ route('gudang.adjustment.show', $hdr->adj_id) }}" class="adj-doc-link">
                                {{ $hdr->adj_no }}
                            </a>
                        </td>
                        <td class="adj-td-center">
                            <span class="adj-doc-date">{{ $hdr->adj_tgl ? $hdr->adj_tgl->format('d/m/Y') : '-' }}</span>
                        </td>
                        <td>
                            <span class="adj-gudang-name">{{ $hdr->gudang->gudang_nm ?? '-' }}</span>
                        </td>
                        <td class="adj-td-center">
                            <span class="adj-item-count-pill">{{ $hdr->total_item }} Bahan</span>
                        </td>
                        <td class="adj-td-right">
                            <span class="adj-selisih-qty {{ $netQty < 0 ? 'is-deficit' : ($netQty > 0 ? 'is-surplus' : 'is-match') }}">
                                {{ $netQty > 0 ? '+' : '' }}{{ number_format($netQty, 2, ',', '.') }}
                            </span>
                        </td>
                        @if($canViewNilai ?? false)
                            <td class="adj-td-right">
                                <span class="adj-nilai-diff {{ $netNilai < 0 ? 'is-deficit' : ($netNilai > 0 ? 'is-surplus' : 'is-match') }}">
                                    {{ $netNilai < 0 ? '-' : ($netNilai > 0 ? '+' : '') }}Rp {{ number_format(abs($netNilai), 0, ',', '.') }}
                                </span>
                            </td>
                        @endif
                        <td class="adj-td-center">
                            @if($hdr->status_cd === 'VOID')
                                <span class="adj-pill-dot is-void"><span class="dot"></span><span>VOID</span></span>
                            @elseif($hdr->status_cd === 'DRAFT')
                                <span class="adj-pill-dot is-draft"><span class="dot"></span><span>DRAFT</span></span>
                            @elseif($hdr->status_cd === 'COMPLETED')
                                <span class="adj-pill-dot is-completed"><span class="dot"></span><span>COMPLETED</span></span>
                            @else
                                <span class="adj-pill-dot is-posted"><span class="dot"></span><span>POSTED</span></span>
                            @endif
                        </td>
                        <td>
                            @if($hdr->catatan_txt)
                                <span class="adj-catatan-text">{{ $hdr->catatan_txt }}</span>
                            @else
                                <span class="adj-catatan-empty">-</span>
                            @endif
                        </td>
                        <td class="adj-td-center adj-col-aksi">
                            <button type="button" class="btn-action-trigger"
                                    onclick="toggleSmartActionDropdown(this, event, 'menuHdr_{{ $hdr->adj_id }}')">
                                <span>Aksi</span>
                                <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                            </button>

                            <div id="menuHdr_{{ $hdr->adj_id }}" class="action-dropdown-menu">
                                <a href="{{ route('gudang.adjustment.show', $hdr->adj_id) }}" class="action-dropdown-item">
                                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                    <span>Lihat Berita Acara</span>
                                </a>

                                <a href="{{ route('gudang.adjustment.worksheet-pdf', $hdr->adj_id) }}" target="_blank" class="action-dropdown-item">
                                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                                    <span>Cetak Worksheet</span>
                                </a>

                                @if($hdr->status_cd === 'DRAFT')
                                    @if(auth()->user()?->canCreateAdjustment())
                                        <a href="{{ route('gudang.adjustment.edit', $hdr->adj_id) }}" class="action-dropdown-item">
                                            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                            <span>Edit Draft</span>
                                        </a>
                                    @endif
                                    @if(auth()->user()?->canApproveAdjustment())
                                        <button type="button" class="action-dropdown-item"
                                                onclick="openApproveModal({{ $hdr->adj_id }}, '{{ $hdr->adj_no }}')">
                                            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                            <span>Setujui &amp; Posting</span>
                                        </button>
                                    @endif
                                @endif

                                @if($hdr->status_cd !== 'VOID' && auth()->user()?->canVoidAdjustment())
                                    <button type="button" class="action-dropdown-item danger-item"
                                            onclick="openVoidModal({{ $hdr->adj_id }}, '{{ $hdr->adj_no }}')">
                                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/></svg>
                                        <span>Batalkan (Void)</span>
                                    </button>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ ($canViewNilai ?? false) ? 10 : 9 }}" class="adj-empty-cell">
                            Belum ada riwayat berita acara penyesuaian stok. Klik tombol <strong>+ Catat Stok Opname</strong> untuk membuat dokumen baru.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endif

@if ($dataList->hasPages())
    <div class="adj-pagination-wrap">
        {{ $dataList->withQueryString()->links() }}
    </div>
@endif
