<div class="rekap-table-wrap">
    <table class="rekap-data-table">
        <thead>
            <tr>
                <th class="rekap-col-no">No</th>
                <th>Kode</th>
                <th>Nama Barang</th>
                <th class="rekap-col-right">Stok Awal</th>
                <th class="rekap-col-right">Masuk (IN)</th>
                <th class="rekap-col-right">Keluar (OUT)</th>
                <th>Keterangan</th>
                <th class="rekap-col-right">Stok Akhir</th>
                <th class="rekap-col-center">Satuan</th>
                @if($canViewHarga ?? false)
                    <th class="rekap-col-right">Harga Pokok</th>
                @endif
                @if($canViewNilai ?? false)
                    <th class="rekap-col-right">Total Nilai</th>
                @endif
                <th class="rekap-col-center">Status</th>
                <th class="rekap-col-center">Aksi</th>
            </tr>
        </thead>
        <tbody>
            @forelse($rekapList as $idx => $item)
                @php
                    $awal = (float) $item->stok_awal;
                    $masuk = (float) $item->total_masuk;
                    $keluar = (float) $item->total_keluar;
                    $akhir = (float) $item->stok_akhir;
                    $minQty = (float) $item->batas_minimum_qty;
                    $harga = (float) $item->harga_satuan;
                    $nilai = (float) $item->nilai_persediaan;
                    $satuan = $item->satuanDasar?->satuan_cd ?? 'KG';
                    $jenisCd = $item->jenisBarang?->jenis_barang_cd ?? 'RAW';
                    $menuId = 'menu-rekap-' . $item->barang_id;
                    $isMoved = ($masuk > 0 || $keluar > 0);

                    $fmtAwal = (floor($awal) == $awal) ? number_format($awal, 0, ',', '.') : number_format($awal, 2, ',', '.');
                    $fmtMasuk = (floor($masuk) == $masuk) ? number_format($masuk, 0, ',', '.') : number_format($masuk, 2, ',', '.');
                    $fmtKeluar = (floor($keluar) == $keluar) ? number_format($keluar, 0, ',', '.') : number_format($keluar, 2, ',', '.');
                    $fmtAkhir = (floor($akhir) == $akhir) ? number_format($akhir, 0, ',', '.') : number_format($akhir, 2, ',', '.');

                    $badgeClass = match($jenisCd) {
                        'FG' => 'rekap-badge-fg',
                        'WIP' => 'rekap-badge-wip',
                        'RAW', 'BB' => 'rekap-badge-bb',
                        'BP' => 'rekap-badge-bp',
                        'PACK' => 'rekap-badge-pack',
                        'SUPP' => 'rekap-badge-supp',
                        default => 'rekap-badge-bb',
                    };
                    $badgeLabel = ($jenisCd === 'RAW' || $jenisCd === 'BB') ? 'BB' : $jenisCd;
                @endphp
                <tr class="{{ $isMoved ? 'row-moved-today' : '' }}">
                    <td class="rekap-col-no">
                        {{ $rekapList->firstItem() + $idx }}
                    </td>
                    <td>
                        <span class="rekap-code-pill">{{ $item->barang_cd }}</span>
                    </td>
                    <td>
                        <div class="rekap-item-cell">
                            <span class="rekap-pill-badge {{ $badgeClass }}">
                                <span class="dot" aria-hidden="true"></span>
                                <span>{{ $badgeLabel }}</span>
                            </span>
                            <span class="rekap-item-name">{{ $item->barang_nm }}</span>
                        </div>
                    </td>
                    <td class="rekap-col-right rekap-qty-muted">
                        {{ $fmtAwal }}
                    </td>
                    <td class="rekap-col-right {{ $masuk > 0 ? 'rekap-qty-in' : 'rekap-qty-dash' }}">
                        @if($masuk > 0)
                            +{{ $fmtMasuk }}
                        @else
                            -
                        @endif
                    </td>
                    <td class="rekap-col-right {{ $keluar > 0 ? 'rekap-qty-out' : 'rekap-qty-dash' }}">
                        @if($keluar > 0)
                            -{{ $fmtKeluar }}
                        @else
                            -
                        @endif
                    </td>
                    <td>
                        @if(!empty($item->keterangan_txt))
                            <span class="rekap-ket-text" title="{{ $item->keterangan_txt }}">
                                {{ \Illuminate\Support\Str::limit($item->keterangan_txt, 32) }}
                            </span>
                        @else
                            <span class="rekap-qty-dash">-</span>
                        @endif
                    </td>
                    <td class="rekap-col-right">
                        <span class="rekap-saldo-akhir {{ $akhir <= 0 ? 'is-habis' : ($akhir <= $minQty ? 'is-rendah' : '') }}">
                            {{ $fmtAkhir }}
                        </span>
                    </td>
                    <td class="rekap-col-center rekap-satuan-cell">
                        {{ $satuan }}
                    </td>
                    @if($canViewHarga ?? false)
                        <td class="rekap-col-right rekap-money-muted">
                            Rp {{ number_format($harga, 0, ',', '.') }}
                        </td>
                    @endif
                    @if($canViewNilai ?? false)
                        <td class="rekap-col-right rekap-money-strong">
                            Rp {{ number_format($nilai, 0, ',', '.') }}
                        </td>
                    @endif
                    <td class="rekap-col-center">
                        @if($akhir <= 0)
                            <span class="rekap-pill-badge rekap-badge-habis">
                                <span class="dot" aria-hidden="true"></span>
                                <span>HABIS</span>
                            </span>
                        @elseif($akhir <= $minQty)
                            <span class="rekap-pill-badge rekap-badge-rendah">
                                <span class="dot" aria-hidden="true"></span>
                                <span>RENDAH</span>
                            </span>
                        @else
                            <span class="rekap-pill-badge rekap-badge-aman">
                                <span class="dot" aria-hidden="true"></span>
                                <span>AMAN</span>
                            </span>
                        @endif
                    </td>
                    <td class="rekap-col-center">
                        <button type="button"
                                class="btn-action-trigger"
                                onclick="toggleSmartActionDropdown(this, event, '{{ $menuId }}')">
                            <span>Aksi</span>
                            <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                            </svg>
                        </button>
                        <div id="{{ $menuId }}" class="action-dropdown-menu">
                            <a href="{{ route('gudang.stok.ledger', ['barang_id' => $item->barang_id, 'gudang_id' => $gudangId]) }}" class="action-dropdown-item">
                                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                                </svg>
                                <span>Kartu Stok Ledger</span>
                            </a>
                            <a href="{{ route('gudang.stok.index', ['search' => $item->barang_cd, 'view' => 'batch']) }}" class="action-dropdown-item">
                                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                                </svg>
                                <span>Rincian Batch FIFO</span>
                            </a>
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="{{ 11 + (($canViewHarga ?? false) ? 1 : 0) + (($canViewNilai ?? false) ? 1 : 0) }}" class="rekap-empty-cell">
                        <div class="rekap-empty-title">Tidak Ada Data Rekap Stok</div>
                        <div class="rekap-empty-desc">Tidak ditemukan komoditas pada tanggal {{ $tanggal }} untuk kriteria yang dipilih.</div>
                    </td>
                </tr>
            @endforelse
        </tbody>
        @if($rekapList->count() > 0)
            <tfoot>
                <tr>
                    <td colspan="4" class="rekap-col-right">Total Keseluruhan ({{ $totals['total_sku'] }} SKU):</td>
                    <td class="rekap-col-right rekap-qty-in">+{{ number_format($totals['grand_masuk'], 1, ',', '.') }}</td>
                    <td class="rekap-col-right rekap-qty-out">-{{ number_format($totals['grand_keluar'], 1, ',', '.') }}</td>
                    <td colspan="{{ 3 + (($canViewHarga ?? false) ? 1 : 0) }}"></td>
                    @if($canViewNilai ?? false)
                        <td class="rekap-col-right rekap-money-strong">Rp {{ number_format($totals['grand_nilai_persediaan'], 0, ',', '.') }}</td>
                    @endif
                    <td colspan="2"></td>
                </tr>
            </tfoot>
        @endif
    </table>
</div>

@if($rekapList->hasPages())
    <div class="rekap-pagination-footer">
        <div class="rekap-pagination-info">
            Menampilkan <strong>{{ $rekapList->firstItem() }}</strong> - <strong>{{ $rekapList->lastItem() }}</strong> dari <strong>{{ $rekapList->total() }}</strong> komoditas
        </div>
        <div class="rekap-pagination-nav">
            {{ $rekapList->withQueryString()->links() }}
        </div>
    </div>
@endif
