@if ($viewType === 'item')
    {{-- MODE 1: BUKU REKAP RETUR PER ITEM --}}
    <div class="retur-table-scroll">
        <table class="retur-table">
            <thead>
                <tr>
                    <th style="width: 42px; text-align: center;">No</th>
                    <th>No. Retur &amp; Tgl</th>
                    <th>Supplier</th>
                    <th>Barang &amp; Batch</th>
                    <th style="text-align: right;">Qty Retur</th>
                    <th style="text-align: right;">Nilai (Rp)</th>
                    <th style="text-align: center;">Tindakan &amp; Status</th>
                    <th>Alasan</th>
                    <th style="width: 90px; text-align: center;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($dataList as $index => $item)
                    @php
                        $hdr = $item->header;
                        $menuId = 'returItemActionMenu_' . ($item->returdtl_id ?? ($item->retur_id . '_' . $index));
                        $canVoid = $hdr
                            && $hdr->status_cd === 'COMPLETED'
                            && empty($hdr->hutang_id)
                            && strtoupper((string) ($hdr->refund_status ?? '')) !== 'SETTLED'
                            && Auth::user()?->canDeleteRetur();
                        $hasReceivedReplace = $hdr
                            && $hdr->tindakan_cd === 'REPLACE'
                            && (
                                in_array(strtoupper((string) ($hdr->replace_status ?? '')), ['PARTIAL', 'COMPLETED'], true)
                                || $hdr->details->where('deleted_st', false)->contains(fn ($d) => (float) ($d->replace_qty_received ?? 0) > 0.0001)
                            );
                        $canEdit = $hdr
                            && $hdr->status_cd === 'COMPLETED'
                            && empty($hdr->hutang_id)
                            && strtoupper((string) ($hdr->refund_status ?? '')) !== 'SETTLED'
                            && !$hasReceivedReplace
                            && Auth::user()?->canEditRetur();
                        $grade = trim((string) ($item->grade_cd ?? ''));
                        $satuanNm = $item->barang?->satuanDasar?->satuan_nm ?? '';
                        $alasanUtama = trim((string) ($item->alasan_reject ?? ''));
                        $catatanTambahan = trim((string) ($item->catatan_txt ?? ''));
                        $alasanGabungan = trim(implode(' - ', array_filter([$alasanUtama, $catatanTambahan])));
                    @endphp
                    <tr>
                        <td class="retur-col-no">
                            {{ $dataList->firstItem() + $index }}
                        </td>
                        <td class="retur-col-nowrap">
                            <a href="{{ route('gudang.retur.show', $item->retur_id) }}" class="retur-no-link">
                                {{ $hdr?->retur_no ?? '-' }}
                            </a>
                            <div class="retur-sub-meta">
                                {{ $hdr?->retur_tgl ? $hdr->retur_tgl->format('d/m/Y') : '-' }}
                            </div>
                        </td>
                        <td class="retur-col-text">
                            <div class="retur-primary-text">
                                {{ $hdr?->supplier?->supplier_nm ?? '-' }}
                            </div>
                            <div class="retur-sub-meta">
                                {{ $hdr?->gudang?->gudang_nm ?? '-' }}
                            </div>
                        </td>
                        <td class="retur-col-text">
                            <div class="retur-primary-text">
                                {{ $item->barang?->barang_nm ?? '-' }}
                            </div>
                            <div class="retur-item-meta-row">
                                @if ($item->barang?->barang_cd)
                                    <span class="retur-code-mono">{{ $item->barang->barang_cd }}</span>
                                @endif
                                @if (!empty($item->batch_no))
                                    <span class="retur-batch-pill">{{ $item->batch_no }}</span>
                                @endif
                                @if ($grade !== '' && strtoupper($grade) !== 'NON-GRADE')
                                    <span class="retur-badge retur-badge-grade">Grade {{ $grade }}</span>
                                @endif
                            </div>
                        </td>
                        <td class="retur-qty-val retur-col-nowrap">
                            {{ number_format((float) $item->retur_qty, 2, ',', '.') }}{{ $satuanNm !== '' ? ' ' . $satuanNm : '' }}
                        </td>
                        <td class="retur-col-nowrap" style="text-align: right;">
                            <div class="retur-money-val">
                                Rp {{ number_format((float) $item->subtotal_nominal, 0, ',', '.') }}
                            </div>
                            <div class="retur-sub-meta retur-money-sub">
                                @ Rp {{ number_format((float) $item->harga_satuan, 0, ',', '.') }}
                            </div>
                        </td>
                        <td style="text-align: center;">
                            <div class="retur-status-stack">
                                @if ($hdr?->tindakan_cd === 'REPLACE')
                                    <span class="retur-badge retur-badge-neutral">Kirim Ulang</span>
                                @elseif ($hdr?->tindakan_cd === 'REFUND_TUNAI')
                                    <span class="retur-badge retur-badge-neutral">Refund Tunai</span>
                                @else
                                    <span class="retur-badge retur-badge-neutral">Potong Hutang</span>
                                @endif

                                @if ($hdr?->status_cd === 'CANCELLED')
                                    <span class="retur-badge retur-badge-cancelled">CANCELLED</span>
                                @else
                                    <span class="retur-badge retur-badge-completed">COMPLETED</span>
                                @endif

                                @if ($hdr?->tindakan_cd === 'CREDIT_NOTE' && $hdr?->status_cd !== 'CANCELLED')
                                    @if (!empty($hdr->hutang_id))
                                        <a href="{{ route('keuangan.hutang.show', $hdr->hutang_id) }}" class="retur-hutang-link">
                                            Sudah Potong Hutang
                                        </a>
                                    @else
                                        @php
                                            $agingBase = $hdr->retur_tgl ?? $hdr->created_at;
                                            $agingDays = $agingBase ? max(0, (int) \Carbon\Carbon::parse($agingBase)->startOfDay()->diffInDays(now()->startOfDay(), false)) : 0;
                                        @endphp
                                        <span class="retur-badge retur-badge-pending">Belum Diklaim</span>
                                        <span class="retur-badge retur-badge-aging">Menunggu {{ $agingDays }} hari</span>
                                    @endif
                                @elseif ($hdr?->tindakan_cd === 'REFUND_TUNAI' && $hdr?->status_cd !== 'CANCELLED')
                                    @if (strtoupper((string) ($hdr->refund_status ?? 'PENDING')) === 'SETTLED')
                                        <span class="retur-badge retur-badge-completed">Refund Lunas</span>
                                    @else
                                        @php
                                            $agingBase = $hdr->retur_tgl ?? $hdr->created_at;
                                            $agingDays = $agingBase ? max(0, (int) \Carbon\Carbon::parse($agingBase)->startOfDay()->diffInDays(now()->startOfDay(), false)) : 0;
                                        @endphp
                                        <span class="retur-badge retur-badge-pending">Menunggu Refund</span>
                                        <span class="retur-badge retur-badge-aging">Menunggu {{ $agingDays }} hari</span>
                                    @endif
                                @elseif ($hdr?->tindakan_cd === 'REPLACE' && $hdr?->status_cd !== 'CANCELLED')
                                    @php
                                        $repStatus = strtoupper((string) ($hdr->replace_status ?? 'OPEN'));
                                        $repLabel = match ($repStatus) {
                                            'COMPLETED' => 'Pengganti Lengkap',
                                            'PARTIAL'   => 'Pengganti Sebagian',
                                            default     => 'Menunggu Pengganti',
                                        };
                                        $repClass = $repStatus === 'COMPLETED' ? 'retur-badge-completed' : 'retur-badge-pending';
                                    @endphp
                                    <span class="retur-badge {{ $repClass }}">{{ $repLabel }}</span>
                                @endif
                            </div>
                        </td>
                        <td class="retur-col-text" @if ($alasanGabungan !== '') title="{{ $alasanGabungan }}" @endif>
                            @if ($alasanUtama !== '')
                                <div class="retur-alasan-text">
                                    {{ \Illuminate\Support\Str::limit($alasanUtama, 45) }}
                                </div>
                            @endif
                            @if ($catatanTambahan !== '')
                                <div class="retur-sub-meta">
                                    {{ \Illuminate\Support\Str::limit($catatanTambahan, 45) }}
                                </div>
                            @endif
                            @if ($alasanUtama === '' && $catatanTambahan === '')
                                <span class="retur-sub-meta">-</span>
                            @endif
                        </td>
                        <td class="retur-col-aksi">
                            <button type="button" class="btn-action-trigger" onclick="toggleSmartActionDropdown(this, event, '{{ $menuId }}')">
                                <span>Aksi</span>
                                <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                            </button>
                            <div id="{{ $menuId }}" class="action-dropdown-menu">
                                <a href="{{ route('gudang.retur.show', $item->retur_id) }}" class="action-dropdown-item">
                                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                    <span>Lihat Detail</span>
                                </a>
                                @if ($canEdit)
                                    <a href="{{ route('gudang.retur.edit', $item->retur_id) }}" class="action-dropdown-item">
                                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                        <span>Edit Retur</span>
                                    </a>
                                @endif
                                <button type="button" class="action-dropdown-item" onclick="openReturBeritaAcaraModal({{ $item->retur_id }}, @json($item->retur_no))">
                                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                                    <span>Cetak Berita Acara</span>
                                </button>
                                @if ($canVoid)
                                    <div class="action-dropdown-divider"></div>
                                    <button type="button" class="action-dropdown-item danger-item" onclick="openVoidReturModal({{ $hdr->retur_id }}, '{{ e($hdr->retur_no) }}')">
                                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                        <span>Batalkan / Void Retur</span>
                                    </button>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" class="retur-empty-state">
                            <svg width="36" height="36" fill="none" stroke="currentColor" viewBox="0 0 24 24" style="color: #cbd5e1;"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                            <div class="retur-empty-title">Tidak ada item retur yang sesuai dengan filter</div>
                            <p class="retur-empty-desc">
                                Silakan ubah kata kunci pencarian, filter barang, atau reset pilihan tanggal.
                            </p>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
@else
    {{-- MODE 2: DAFTAR DOKUMEN SURAT JALAN RETUR (HEADER VIEW) --}}
    <div class="retur-table-scroll">
        <table class="retur-table">
            <thead>
                <tr>
                    <th style="width: 42px; text-align: center;">No</th>
                    <th>No. Retur &amp; Tgl</th>
                    <th>Supplier &amp; Ref</th>
                    <th>Item &amp; Qty</th>
                    <th style="text-align: right;">Total Nilai</th>
                    <th style="text-align: center;">Status &amp; Penyelesaian</th>
                    <th style="width: 90px; text-align: center;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($dataList as $index => $retur)
                    @php
                        $menuId = 'returHdrActionMenu_' . $retur->retur_id;
                        $canVoid = $retur->status_cd === 'COMPLETED'
                            && empty($retur->hutang_id)
                            && strtoupper((string) ($retur->refund_status ?? '')) !== 'SETTLED'
                            && Auth::user()?->canDeleteRetur();
                        $hasReceivedReplace = $retur->tindakan_cd === 'REPLACE'
                            && (
                                in_array(strtoupper((string) ($retur->replace_status ?? '')), ['PARTIAL', 'COMPLETED'], true)
                                || $retur->details->where('deleted_st', false)->contains(fn ($d) => (float) ($d->replace_qty_received ?? 0) > 0.0001)
                            );
                        $canEdit = $retur->status_cd === 'COMPLETED'
                            && empty($retur->hutang_id)
                            && strtoupper((string) ($retur->refund_status ?? '')) !== 'SETTLED'
                            && !$hasReceivedReplace
                            && Auth::user()?->canEditRetur();
                    @endphp
                    <tr>
                        <td class="retur-col-no">
                            {{ $dataList->firstItem() + $index }}
                        </td>
                        <td class="retur-col-nowrap">
                            <a href="{{ route('gudang.retur.show', $retur->retur_id) }}" class="retur-no-link">
                                {{ $retur->retur_no }}
                            </a>
                            <div class="retur-sub-meta">
                                {{ $retur->retur_tgl ? $retur->retur_tgl->format('d/m/Y') : '-' }}
                            </div>
                        </td>
                        <td class="retur-col-text">
                            <div class="retur-primary-text">
                                {{ $retur->supplier?->supplier_nm ?? '-' }}
                            </div>
                            <div class="retur-sub-meta">
                                {{ $retur->gudang?->gudang_nm ?? '-' }}
                                &bull;
                                @if ($retur->po)
                                    <a href="{{ route('gudang.po.show', $retur->po_id) }}" class="retur-ref-link">
                                        PO: {{ $retur->po->po_no }}
                                    </a>
                                @else
                                    <span>Non-PO</span>
                                @endif
                                @if ($retur->suratjalan_supplier_no)
                                    &bull; SJ: {{ $retur->suratjalan_supplier_no }}
                                @endif
                            </div>
                        </td>
                        <td class="retur-col-text">
                            <div class="retur-header-items-list">
                                @foreach ($retur->details as $dtl)
                                    @php
                                        $dtlGrade = trim((string) ($dtl->grade_cd ?? ''));
                                        $dtlAlasan = trim((string) ($dtl->alasan_reject ?? ''));
                                    @endphp
                                    <div class="retur-header-item-box">
                                        <div class="retur-header-item-line">
                                            <strong>{{ $dtl->barang?->barang_nm ?? '-' }}</strong>
                                            <span class="retur-header-item-qty">{{ number_format((float) $dtl->retur_qty, 2, ',', '.') }} {{ $dtl->barang?->satuanDasar?->satuan_nm }}</span>
                                            @if (!empty($dtl->batch_no))
                                                <span class="retur-batch-pill">{{ $dtl->batch_no }}</span>
                                            @endif
                                            @if ($dtlGrade !== '' && strtoupper($dtlGrade) !== 'NON-GRADE')
                                                <span class="retur-badge retur-badge-grade">Grade {{ $dtlGrade }}</span>
                                            @endif
                                        </div>
                                        @if ($dtlAlasan !== '')
                                            <div class="retur-sub-meta" title="{{ $dtlAlasan }}">
                                                {{ \Illuminate\Support\Str::limit($dtlAlasan, 45) }}
                                            </div>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        </td>
                        <td class="retur-money-val retur-col-nowrap">
                            Rp {{ number_format((float) $retur->total_nominal, 0, ',', '.') }}
                        </td>
                        <td style="text-align: center;">
                            <div class="retur-status-stack">
                                @if ($retur->tindakan_cd === 'REPLACE')
                                    <span class="retur-badge retur-badge-neutral">Ganti Barang Baru</span>
                                @elseif ($retur->tindakan_cd === 'REFUND_TUNAI')
                                    <span class="retur-badge retur-badge-neutral">Refund Tunai</span>
                                @else
                                    <span class="retur-badge retur-badge-neutral">Potong Tagihan</span>
                                @endif

                                @if ($retur->status_cd === 'CANCELLED')
                                    <span class="retur-badge retur-badge-cancelled">CANCELLED</span>
                                @else
                                    <span class="retur-badge retur-badge-completed">COMPLETED</span>
                                @endif

                                @if ($retur->tindakan_cd === 'CREDIT_NOTE' && $retur->status_cd !== 'CANCELLED')
                                    @if (!empty($retur->hutang_id))
                                        <a href="{{ route('keuangan.hutang.show', $retur->hutang_id) }}" class="retur-hutang-link">
                                            Sudah Potong Hutang
                                        </a>
                                    @else
                                        @php
                                            $agingBase = $retur->retur_tgl ?? $retur->created_at;
                                            $agingDays = $agingBase ? max(0, (int) \Carbon\Carbon::parse($agingBase)->startOfDay()->diffInDays(now()->startOfDay(), false)) : 0;
                                        @endphp
                                        <span class="retur-badge retur-badge-pending">Belum Diklaim</span>
                                        <span class="retur-badge retur-badge-aging">Menunggu {{ $agingDays }} hari</span>
                                    @endif
                                @elseif ($retur->tindakan_cd === 'REFUND_TUNAI' && $retur->status_cd !== 'CANCELLED')
                                    @if (strtoupper((string) ($retur->refund_status ?? 'PENDING')) === 'SETTLED')
                                        <span class="retur-badge retur-badge-completed">Refund Lunas</span>
                                    @else
                                        @php
                                            $agingBase = $retur->retur_tgl ?? $retur->created_at;
                                            $agingDays = $agingBase ? max(0, (int) \Carbon\Carbon::parse($agingBase)->startOfDay()->diffInDays(now()->startOfDay(), false)) : 0;
                                        @endphp
                                        <span class="retur-badge retur-badge-pending">Menunggu Refund</span>
                                        <span class="retur-badge retur-badge-aging">Menunggu {{ $agingDays }} hari</span>
                                    @endif
                                @elseif ($retur->tindakan_cd === 'REPLACE' && $retur->status_cd !== 'CANCELLED')
                                    @php
                                        $repStatus = strtoupper((string) ($retur->replace_status ?? 'OPEN'));
                                        $repLabel = match ($repStatus) {
                                            'COMPLETED' => 'Pengganti Lengkap',
                                            'PARTIAL'   => 'Pengganti Sebagian',
                                            default     => 'Menunggu Pengganti',
                                        };
                                        $repClass = $repStatus === 'COMPLETED' ? 'retur-badge-completed' : 'retur-badge-pending';
                                    @endphp
                                    <span class="retur-badge {{ $repClass }}">{{ $repLabel }}</span>
                                @endif
                            </div>
                        </td>
                        <td class="retur-col-aksi">
                            <button type="button" class="btn-action-trigger" onclick="toggleSmartActionDropdown(this, event, '{{ $menuId }}')">
                                <span>Aksi</span>
                                <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                            </button>
                            <div id="{{ $menuId }}" class="action-dropdown-menu">
                                <a href="{{ route('gudang.retur.show', $retur->retur_id) }}" class="action-dropdown-item">
                                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                    <span>Lihat Detail</span>
                                </a>
                                @if ($canEdit)
                                    <a href="{{ route('gudang.retur.edit', $retur->retur_id) }}" class="action-dropdown-item">
                                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                        <span>Edit Retur</span>
                                    </a>
                                @endif
                                <button type="button" class="action-dropdown-item" onclick="openReturBeritaAcaraModal({{ $retur->retur_id }}, @json($retur->retur_no))">
                                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                                    <span>Cetak Berita Acara</span>
                                </button>
                                @if ($canVoid)
                                    <div class="action-dropdown-divider"></div>
                                    <button type="button" class="action-dropdown-item danger-item" onclick="openVoidReturModal({{ $retur->retur_id }}, '{{ e($retur->retur_no) }}')">
                                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                        <span>Batalkan / Void Retur</span>
                                    </button>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="retur-empty-state">
                            <svg width="36" height="36" fill="none" stroke="currentColor" viewBox="0 0 24 24" style="color: #cbd5e1;"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                            <div class="retur-empty-title">Belum ada dokumen retur pembelian yang tercatat</div>
                            <p class="retur-empty-desc">
                                Barang cacat mutu yang dikembalikan ke supplier akan tercatat di sini beserta nomor surat jalan dan pemotongan stok otomatis.
                            </p>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endif

@include('gudang.retur.partials.pagination-modern')
