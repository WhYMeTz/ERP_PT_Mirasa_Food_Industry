    <div style="overflow-x: auto;">
        <table style="width: 100%; border-collapse: collapse;">
            <thead>
                <tr>
                    <th style="width: 45px; text-align: center;">No</th>
                    <th style="min-width: 180px;">Nomor PO</th>
                    <th style="min-width: 120px;">Tanggal</th>
                    <th style="min-width: 180px;">Supplier Mitra</th>
                    <th style="min-width: 140px;">Gudang Tujuan</th>
                    <th style="min-width: 200px;">Status &amp; Realisasi</th>
                    <th style="min-width: 130px; text-align: right;">Total Nominal</th>
                    <th style="width: 160px; text-align: right;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($poList as $index => $po)
                    @php
                        $pct = $po->persentase_terima;
                        $totalPesan = (float) $po->details->sum('pesan_qty');
                        $totalTerima = (float) $po->details->sum('terima_qty');
                        $totalSisa = (float) $po->total_sisa_qty;
                        $canReceive = in_array($po->status_cd, ['APPROVED', 'OPEN', 'PARTIAL']) && $totalSisa > 0;
                        $openReplaceQty = $po->returs
                            ->where('tindakan_cd', 'REPLACE')
                            ->whereIn('replace_status', ['OPEN', 'PARTIAL'])
                            ->sum(fn($r) => $r->details->sum(fn($d) => max(0, (float) $d->retur_qty - (float) ($d->replace_qty_received ?? 0))));
                        $replacePct = $totalPesan > 0 && $openReplaceQty > 0
                            ? min(max(0, 100 - min(100, $pct)), round(($openReplaceQty / $totalPesan) * 100, 2))
                            : 0;
                    @endphp
                    <tr style="border-bottom: 1px solid #f1f5f9;">
                        <td style="text-align: center; color: #64748b; font-size: 0.85rem;">
                            {{ $poList->firstItem() + $index }}
                        </td>
                        <td>
                            <div style="display: flex; align-items: center; gap: 0.4rem;">
                                {{-- Tombol expand preview item tanpa pindah halaman --}}
                                <button type="button" 
                                        onclick="togglePoRow('row-items-{{ $po->po_id }}', this)" 
                                        title="Intip rincian barang"
                                        style="background: #f1f5f9; border: 1px solid #cbd5e1; border-radius: 4px; width: 22px; height: 22px; display: inline-flex; align-items: center; justify-content: center; cursor: pointer; color: #475569; padding: 0; flex-shrink: 0;">
                                    <svg class="chevron-icon" width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24" style="transition: transform 0.15s ease;">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7"/>
                                    </svg>
                                </button>
                                <div>
                                    <div style="display: flex; align-items: center; gap: 0.35rem; flex-wrap: wrap;">
                                        <a href="javascript:void(0)" 
                                           onclick="openPoDetailModal({{ $po->po_id }})" 
                                           class="po-table-no" 
                                           title="Klik untuk melihat detail dokumen PO">
                                            {{ $po->po_no }}
                                        </a>
                                        @if ($po->is_ada_revisi)
                                            <span class="po-badge-revision" title="Dokumen ini telah direvisi {{ $po->total_revisi_count }}x (Terakhir oleh: {{ $po->terakhir_direvisi_by }})">
                                                <svg width="10" height="10" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                                                <span>Rev {{ $po->total_revisi_count }}</span>
                                            </span>
                                        @endif
                                    </div>
                                    <span class="po-table-subtext" style="display: block;">
                                        {{ $po->details->count() }} item bahan baku
                                    </span>
                                </div>
                            </div>
                        </td>
                        <td>
                            <div class="po-table-date">
                                {{ \Carbon\Carbon::parse($po->po_tgl)->format('d/m/Y') }}
                            </div>
                            @if ($po->tgl_estimasi_datang)
                                @php
                                    $etaDate = \Carbon\Carbon::parse($po->tgl_estimasi_datang)->startOfDay();
                                    $isEtaLate = in_array($po->status_cd, ['APPROVED', 'OPEN', 'PARTIAL']) && $etaDate->lt(now()->startOfDay());
                                    $lateDays = $isEtaLate ? (int) $etaDate->diffInDays(now()->startOfDay()) : 0;
                                @endphp
                                <span class="po-table-eta">
                                    ETA: {{ $etaDate->format('d/m/Y') }}
                                </span>
                                @if ($isEtaLate && $lateDays > 0)
                                    <div>
                                        <span class="po-eta-late-badge">Lewat ETA ({{ $lateDays }} hr)</span>
                                    </div>
                                @endif
                            @endif
                        </td>
                        <td>
                            <strong style="color: #0f172a; font-size: 0.875rem;">{{ $po->supplier?->supplier_nm ?? '-' }}</strong>
                            <span class="po-table-subtext" style="display: block;">{{ $po->supplier?->supplier_cd }}</span>
                        </td>
                        <td>
                            <span style="font-size: 0.85rem; color: #334155;">{{ $po->gudang?->gudang_nm ?? '-' }}</span>
                        </td>
                        <td>
                            {{-- BADGE STATUS & PROGRESS BAR REALISASI FISIK --}}
                            <div style="display: flex; flex-direction: column; gap: 0.25rem;">
                                <div>
                                    @if ($po->status_cd == 'COMPLETED')
                                        @if (!empty($po->closed_at))
                                            <span class="po-status-indicator po-status-completed">
                                                <span class="po-status-dot"></span>
                                                <span>Selesai (Batal Sisa)</span>
                                            </span>
                                        @elseif ($po->isOverPo())
                                            <span class="po-status-indicator" style="background: #fffbeb; color: #b45309; border: 1px solid #fde68a;" title="Penerimaan melebihi pesanan sebesar +{{ number_format($po->over_po_diff_qty, 2, ',', '.') }} ({{ $pct }}%)">
                                                <span class="po-status-dot" style="background: #f59e0b;"></span>
                                                <span>Selesai (Over PO +{{ number_format($po->over_po_diff_qty, 0, ',', '.') }})</span>
                                            </span>
                                        @else
                                            <span class="po-status-indicator po-status-completed">
                                                <span class="po-status-dot"></span>
                                                <span>Selesai (100%)</span>
                                            </span>
                                        @endif
                                    @elseif ($po->status_cd == 'CLOSED')
                                        <span class="po-status-indicator po-status-closed" title="Selesai dengan pembatalan sisa kuota: {{ $po->closed_reason }}">
                                            <span class="po-status-dot"></span>
                                            <span>Selesai (Batal Sisa)</span>
                                        </span>
                                    @elseif (in_array($po->status_cd, ['APPROVED', 'OPEN']))
                                        <span class="po-status-indicator po-status-approved">
                                            <span class="po-status-dot"></span>
                                            <span>Disetujui</span>
                                        </span>
                                    @elseif ($po->status_cd == 'PARTIAL')
                                        @if ($openReplaceQty > 0)
                                            <span class="po-status-indicator po-status-partial-retur">
                                                <span class="po-status-dot"></span>
                                                <span>Masuk Sebagian &bull; Retur ({{ $pct }}%)</span>
                                            </span>
                                        @else
                                            <span class="po-status-indicator po-status-partial">
                                                <span class="po-status-dot"></span>
                                                <span>Masuk Sebagian ({{ $pct }}%)</span>
                                            </span>
                                        @endif
                                    @elseif ($po->status_cd == 'PENDING_APPROVAL')
                                        <span class="po-status-indicator po-status-pending-approval">
                                            <span class="po-status-dot"></span>
                                            <span>Menunggu Approval</span>
                                        </span>
                                    @elseif ($po->status_cd == 'REVISION')
                                        <span class="po-status-indicator po-status-revision">
                                            <span class="po-status-dot"></span>
                                            <span>Perlu Revisi Atasan</span>
                                        </span>
                                    @elseif ($po->status_cd == 'REJECTED')
                                        <span class="po-status-indicator po-status-rejected">
                                            <span class="po-status-dot"></span>
                                            <span>Ditolak Atasan</span>
                                        </span>
                                    @elseif ($po->status_cd == 'DRAFT')
                                        <span class="po-status-indicator po-status-draft">
                                            <span class="po-status-dot"></span>
                                            <span>Draft</span>
                                        </span>
                                    @else
                                        <span class="po-status-indicator po-status-cancelled">
                                            <span class="po-status-dot"></span>
                                            <span>Dibatalkan</span>
                                        </span>
                                    @endif
                                </div>

                                {{-- Memo Revisi / Catatan Tolak dari Atasan --}}
                                @if ($po->status_cd == 'REVISION' && !empty($po->reject_reason))
                                    <div class="po-memo-box po-memo-revision" title="{{ $po->reject_reason }}">
                                        <strong>Memo Revisi:</strong> {{ \Illuminate\Support\Str::limit($po->reject_reason, 40) }}
                                    </div>
                                @elseif ($po->status_cd == 'REJECTED' && !empty($po->reject_reason))
                                    <div class="po-memo-box po-memo-rejected" title="{{ $po->reject_reason }}">
                                        <strong>Alasan Tolak:</strong> {{ \Illuminate\Support\Str::limit($po->reject_reason, 40) }}
                                    </div>
                                @endif

                                {{-- Progress Bar Ramping & Tenang --}}
                                <div class="po-progress-track">
                                    <div class="po-progress-bar {{ in_array($po->status_cd, ['COMPLETED', 'CLOSED']) ? 'is-completed' : '' }}" style="width: {{ min(100, $pct) }}%;"></div>
                                    @if ($replacePct > 0)
                                        <div class="po-progress-bar-retur" style="width: {{ $replacePct }}%;" title="Menunggu pengganti retur: {{ fmod((float) $openReplaceQty, 1.0) === 0.0 ? number_format((float) $openReplaceQty, 0, ',', '.') : number_format((float) $openReplaceQty, 2, ',', '.') }} ({{ $replacePct }}%)"></div>
                                    @endif
                                </div>
                                <div class="po-table-subtext">
                                    @if ($po->status_cd == 'PENDING_APPROVAL')
                                        Approver: <strong style="color: #475569;">{{ $po->approver?->name ?? 'Belum ditentukan' }}</strong>
                                    @elseif ($po->status_cd == 'REJECTED')
                                        <span title="{{ $po->reject_reason }}">Alasan: {{ \Illuminate\Support\Str::limit($po->reject_reason ?? 'Tidak ada catatan', 30) }}</span>
                                    @elseif ($po->status_cd == 'COMPLETED')
                                        @if (!empty($po->closed_at))
                                            Realisasi {{ number_format($totalTerima, 0) }} / {{ number_format($totalPesan, 0) }} &bull; Sisa dibatalkan
                                        @elseif ($po->isOverPo())
                                            <span style="color: #b45309; font-weight: 700;">Realisasi {{ number_format($totalTerima, 0) }} / {{ number_format($totalPesan, 0) }} &bull; Lebih {{ number_format($po->over_po_diff_qty, 0) }}</span>
                                        @else
                                            Tuntas diterima
                                        @endif
                                    @elseif ($po->status_cd == 'PARTIAL')
                                        @if ($openReplaceQty > 0)
                                            Masuk {{ number_format($totalTerima, 0) }} / {{ number_format($totalPesan, 0) }} &bull; Sisa {{ number_format($openReplaceQty, 0, ',', '.') }} pengganti retur
                                        @else
                                            Masuk {{ number_format($totalTerima, 0) }} / {{ number_format($totalPesan, 0) }}
                                        @endif
                                    @elseif (in_array($po->status_cd, ['APPROVED', 'OPEN']))
                                        @if ($openReplaceQty > 0)
                                            Menunggu pengganti retur ({{ number_format($openReplaceQty, 0, ',', '.') }})
                                        @else
                                            Menunggu kedatangan truk
                                        @endif
                                    @elseif ($po->status_cd == 'CLOSED')
                                        Realisasi {{ number_format($totalTerima, 0) }} / {{ number_format($totalPesan, 0) }} &bull; Sisa dibatalkan
                                    @else
                                        -
                                    @endif
                                </div>

                                {{-- BADGE STATUS EMAIL KE SUPPLIER --}}
                                @if ($po->isSentToSupplier())
                                    <div style="margin-top: 2px;">
                                        <span class="po-badge-email" title="Terkirim ke {{ $po->supplier_email_sent }} pada {{ \Carbon\Carbon::parse($po->sent_to_supplier_at)->format('d/m/Y H:i') }}">
                                            <svg width="10" height="10" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                                            <span>PO Terkirim</span>
                                        </span>
                                    </div>
                                @endif

                                {{-- BADGE STATUS QC INBOUND --}}
                                @php $qcInfo = $po->qc_status_info; @endphp
                                <div style="margin-top: 3px;">
                                    @if ($qcInfo['tested'])
                                        @php
                                            $qcDotColor = '#16a34a'; // lolos
                                            if ($qcInfo['status'] === 'DITOLAK') {
                                                $qcDotColor = '#dc2626';
                                            } elseif ($qcInfo['status'] === 'PARSIAL') {
                                                $qcDotColor = '#d97706';
                                            } elseif ($qcInfo['status'] === 'DRAFT') {
                                                $qcDotColor = '#64748b';
                                            }
                                        @endphp
                                        <span class="po-qc-pill" title="{{ $qcInfo['label'] }} ({{ $qcInfo['count'] }} Tiket Uji QC Inbound)">
                                            <span class="po-qc-dot" style="background: {{ $qcDotColor }};"></span>
                                            <span>{{ $qcInfo['short_label'] }} ({{ $qcInfo['count'] }})</span>
                                        </span>
                                    @elseif (in_array($po->status_cd, ['APPROVED', 'OPEN', 'PARTIAL']))
                                        <span class="po-qc-pill" title="Belum ada catatan inspeksi kedatangan oleh tim QC Lapangan">
                                            <span class="po-qc-dot" style="background: #94a3b8;"></span>
                                            <span>Belum Diuji QC</span>
                                        </span>
                                    @endif
                                </div>

                                {{-- BADGE STATUS RETUR PEMBELIAN --}}
                                @if ($po->returs->isNotEmpty())
                                    @php
                                        $returCount = $po->returs->count();
                                        $returNos = $po->returs->pluck('retur_no')->filter()->implode(', ');
                                        $totalReturQty = (float) $po->returs->sum(fn ($r) => $r->details->sum('retur_qty'));
                                        $returQtyFmt = fmod($totalReturQty, 1.0) === 0.0
                                            ? number_format($totalReturQty, 0, ',', '.')
                                            : number_format($totalReturQty, 2, ',', '.');

                                        $replaceReturs = $po->returs->where('tindakan_cd', 'REPLACE');
                                        $replaceStatusLabel = null;
                                        $replaceDotColor = '#d97706';
                                        $replaceGrnNos = '';
                                        if ($replaceReturs->isNotEmpty()) {
                                            $statuses = $replaceReturs->map(fn ($r) => strtoupper((string) ($r->replace_status ?: 'PENDING')));
                                            if ($statuses->every(fn ($s) => $s === 'COMPLETED')) {
                                                $replaceStatusLabel = 'Pengganti Lengkap';
                                                $replaceDotColor = '#16a34a';
                                            } elseif ($statuses->contains('PARTIAL') || $statuses->contains('COMPLETED')) {
                                                $replaceStatusLabel = 'Pengganti Sebagian';
                                                $replaceDotColor = '#0284c7';
                                            } else {
                                                $replaceStatusLabel = 'Menunggu Pengganti';
                                                $replaceDotColor = '#d97706';
                                            }
                                            $replaceGrnNos = $replaceReturs
                                                ->flatMap(fn ($r) => $r->terimaPengganti ?? collect())
                                                ->pluck('terima_no')
                                                ->filter()
                                                ->unique()
                                                ->implode(', ');
                                        }
                                    @endphp
                                    <div class="po-retur-badge-wrap">
                                        <span class="po-badge-retur" title="No. Retur: {{ $returNos }} &bull; Total Diretur: {{ $returQtyFmt }}">
                                            <span class="po-retur-dot"></span>
                                            <span>Ada Retur ({{ $returCount }})</span>
                                        </span>
                                        @if ($replaceStatusLabel)
                                            <span class="po-badge-retur-replace" title="{{ $replaceGrnNos ? 'GRN Pengganti: ' . $replaceGrnNos : 'Status Penggantian Barang Retur' }}">
                                                <span class="po-retur-dot" style="background: {{ $replaceDotColor }};"></span>
                                                <span>{{ $replaceStatusLabel }}</span>
                                            </span>
                                        @endif
                                    </div>
                                @endif
                            </div>
                        </td>
                        @php
                            $nominalRow = (float) $po->total_tagihan > 0 
                                ? (float) $po->total_tagihan 
                                : ((float) $po->total_nominal > 0 
                                    ? (float) $po->total_nominal 
                                    : (float) $po->details->sum(fn($d) => (float)$d->subtotal_tagihan > 0 ? (float)$d->subtotal_tagihan : ((float)$d->subtotal_nominal > 0 ? (float)$d->subtotal_nominal : (float)$d->pesan_qty * (float)$d->harga_nominal)));
                        @endphp
                        <td style="text-align: right;">
                            <div class="po-nominal-value">Rp {{ number_format($nominalRow, 0, ',', '.') }}</div>
                            <div style="display: flex; gap: 4px; justify-content: flex-end; align-items: center; margin-top: 3px; flex-wrap: wrap;">
                                @foreach ($po->getTaxBadges() as $tb)
                                    <span class="po-tax-capsule" title="{{ $tb['title'] }}">{{ $tb['label'] }}</span>
                                @endforeach
                            </div>
                        </td>
                        <td style="text-align: right; position: relative;">
                            <button type="button" 
                                    class="btn-action-trigger" 
                                    onclick="toggleSmartActionDropdown(this, event, 'poDropdown-{{ $po->po_id }}')">
                                <span>Aksi</span>
                                <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                            </button>

                            @php
                                $sendSupplierPayload = [
                                    'po_id'          => $po->po_id,
                                    'po_no'          => $po->po_no,
                                    'supplier_nm'    => $po->supplier?->supplier_nm ?? '-',
                                    'supplier_email' => $po->supplier?->email ?? ($po->supplier_email_sent ?? ''),
                                    'default_cc'     => '',
                                    'default_notes'  => $po->supplier_email_notes ?? '',
                                ];
                            @endphp

                            {{-- DROPDOWN MENU ITEMS --}}
                            <div id="poDropdown-{{ $po->po_id }}" class="action-dropdown-menu">
                                
                                {{-- 1. KELOMPOK DOKUMEN: LIHAT & CETAK --}}
                                <button type="button" 
                                        class="action-dropdown-item" 
                                        onclick="closeAllActionDropdowns(); openPoDetailModal({{ $po->po_id }})" 
                                        title="Buka pratinjau cepat rincian dokumen PO">
                                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                    <span style="font-weight: 600;">Lihat Detail PO</span>
                                </button>

                                <button type="button" 
                                        class="action-dropdown-item" 
                                        onclick="closeAllActionDropdowns(); openPoHaccpModal({{ $po->po_id }})" 
                                        title="Buka pratinjau formulir dokumen PO (HACCP)">
                                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                    <span>Form HACCP</span>
                                </button>

                                <button type="button" 
                                        class="action-dropdown-item" 
                                        onclick="closeAllActionDropdowns(); openAndPrintPoHaccp({{ $po->po_id }})" 
                                        title="Cetak dokumen PO resmi (HACCP)">
                                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                                    <span>Cetak Dokumen</span>
                                </button>

                                <a href="{{ route('gudang.po.export-pdf', $po->po_id) }}" target="_blank" class="action-dropdown-item">
                                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                                    <span>Cetak PDF Resmi</span>
                                </a>

                                {{-- JIKA ADA PEMBATALAN SISA: CETAK BERITA ACARA --}}
                                @if (!empty($po->closed_at))
                                    <a href="{{ route('gudang.po.berita_acara', $po->po_id) }}" target="_blank" class="action-dropdown-item">
                                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                        <span style="font-weight: 700; color: #dc2626;">Berita Acara Pembatalan</span>
                                    </a>
                                @endif

                                {{-- JIKA ADA RETUR PEMBELIAN: CETAK BERITA ACARA RETUR --}}
                                @if ($po->returs->isNotEmpty() && Auth::user()?->canAccessRetur())
                                    @if ($po->returs->count() === 1)
                                        @php $firstRetur = $po->returs->first(); @endphp
                                        <a href="{{ route('gudang.retur.berita_acara', $firstRetur->retur_id) }}" target="_blank" class="action-dropdown-item" title="Berita Acara Retur ({{ $firstRetur->retur_no }})">
                                            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                            <span>Berita Acara Retur</span>
                                        </a>
                                    @else
                                        @foreach ($po->returs as $retur)
                                            <a href="{{ route('gudang.retur.berita_acara', $retur->retur_id) }}" target="_blank" class="action-dropdown-item">
                                                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                                <span>Berita Acara Retur ({{ $retur->retur_no }})</span>
                                            </a>
                                        @endforeach
                                    @endif
                                @endif

                                {{-- 2. KELOMPOK OPERASIONAL: APPROVAL, EMAIL SUPPLIER, TERIMA BARANG, BATAL SISA --}}
                                @php
                                    $hasOperationalAction = ($po->status_cd == 'PENDING_APPROVAL')
                                        || ($po->isApproved() || in_array($po->status_cd, ['APPROVED', 'OPEN', 'PARTIAL', 'COMPLETED']))
                                        || $canReceive
                                        || ($po->status_cd == 'PARTIAL' && $totalSisa > 0);
                                @endphp

                                @if ($hasOperationalAction)
                                    <div class="action-dropdown-divider"></div>

                                    {{-- JIKA PENDING APPROVAL --}}
                                    @if ($po->status_cd == 'PENDING_APPROVAL')
                                        <form action="{{ route('gudang.po.resend_approval', $po->po_id) }}" method="POST" style="margin: 0;">
                                            @csrf
                                            <button type="submit" class="action-dropdown-item" title="Kirim surat permohonan persetujuan ke email Atasan">
                                                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                                                <span style="font-weight: 600; color: #b45309;">Kirim Email Approval</span>
                                            </button>
                                        </form>
                                    @endif

                                    {{-- JIKA PO APPROVED: KIRIM KE SUPPLIER --}}
                                    @if ($po->isApproved() || in_array($po->status_cd, ['APPROVED', 'OPEN', 'PARTIAL', 'COMPLETED']))
                                        <button type="button" 
                                                class="action-dropdown-item" 
                                                onclick="closeAllActionDropdowns(); openKirimSupplierModal({{ json_encode($sendSupplierPayload) }})">
                                            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"/></svg>
                                            <span style="font-weight: 600; color: #0284c7;">
                                                {{ $po->isSentToSupplier() ? 'Kirim Ulang ke Supplier' : 'Kirim ke Supplier via Email' }}
                                            </span>
                                        </button>
                                    @endif

                                    {{-- TERIMA BARANG (JIKA DAPAT DITERIMA: ARAHKAN KE FORM RESMI PENERIMAAN) --}}
                                    @if ($canReceive)
                                        <a href="{{ route('gudang.terima.create', ['po_id' => $po->po_id]) }}" 
                                           class="action-dropdown-item" 
                                           title="Catat penerimaan barang resmi di modul Inbound Gudang">
                                            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                                            <span style="font-weight: 600; color: #0f172a;">Catat Terima Barang</span>
                                        </a>
                                    @endif

                                    {{-- BATALKAN SISA & SELESAIKAN (JIKA PARTIAL & ADA SISA) --}}
                                    @if ($po->status_cd == 'PARTIAL' && $totalSisa > 0)
                                        @php
                                            $forceClosePayload = [
                                                'po_id'        => $po->po_id,
                                                'po_no'        => $po->po_no,
                                                'supplier_nm'  => $po->supplier?->supplier_nm ?? '-',
                                                'total_pesan'  => $totalPesan,
                                                'total_terima' => $totalTerima,
                                                'total_sisa'   => $totalSisa,
                                                'url'          => route('gudang.po.force_close', $po->po_id),
                                            ];
                                        @endphp
                                        <button type="button" 
                                                class="action-dropdown-item danger-item" 
                                                onclick="closeAllActionDropdowns(); openBatalkanSisaModal({{ json_encode($forceClosePayload) }})">
                                            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                            <span style="font-weight: 700; color: #dc2626;">Batalkan Sisa Pesanan</span>
                                        </button>
                                    @endif
                                @endif

                                {{-- 3. KELOMPOK MANAJEMEN: DUPLIKAT, EDIT & HAPUS --}}
                                @php
                                    $canDuplicate = (bool) Auth::user()?->canCreatePo();
                                    $canEdit = (Auth::user()?->isSuperAdmin() || Auth::user()?->canEditPo()) && (!in_array($po->status_cd, ['COMPLETED', 'CLOSED', 'CANCELLED']) || Auth::user()?->isSuperAdmin());
                                    $canDelete = (Auth::user()?->isSuperAdmin() || Auth::user()?->canDeletePo()) && ($totalTerima == 0 || Auth::user()?->isSuperAdmin());
                                @endphp

                                @if ($canDuplicate || $canEdit || $canDelete)
                                    <div class="action-dropdown-divider"></div>

                                    @if ($canDuplicate)
                                        <a href="{{ route('gudang.po.create', ['duplicate_from' => $po->po_id]) }}" class="action-dropdown-item" title="Buat PO baru dengan menyalin item dari dokumen ini">
                                            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"/></svg>
                                            <span>Duplikat / Repeat Order</span>
                                        </a>
                                    @endif

                                    @if ($canEdit)
                                        <a href="{{ route('gudang.po.edit', $po->po_id) }}" class="action-dropdown-item" style="{{ $po->status_cd == 'REVISION' ? 'color: #1d4ed8; font-weight: 700;' : '' }}">
                                            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                            <span>{{ $po->status_cd == 'REVISION' ? 'Perbaiki / Revisi PO' : 'Edit PO' }}</span>
                                        </a>
                                    @endif

                                    @if ($canDelete)
                                        <button type="button"
                                                class="action-dropdown-item danger-item"
                                                onclick="closeAllActionDropdowns(); openDeletePoModal({{ $po->po_id }}, '{{ addslashes($po->po_no) }}', '{{ route('gudang.po.destroy', $po->po_id) }}')">
                                            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                            <span>Hapus PO</span>
                                        </button>
                                    @endif
                                @endif
                            </div>
                        </td>
                    </tr>

                    {{-- EXPANDABLE SUB-ROW: RINCIAN ITEM BARANG TANPA PINDAH HALAMAN --}}
                    <tr id="row-items-{{ $po->po_id }}" style="display: none; background: #f8fafc;">
                        <td colspan="8" style="padding: 0.75rem 1.25rem; border-bottom: 2px solid #e2e8f0;">
                            <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 6px; padding: 0.75rem; box-shadow: 0 1px 2px rgba(0,0,0,0.03);">
                                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.5rem;">
                                    <strong style="font-size: 0.825rem; color: #334155;">
                                        Rincian Item Pesanan ({{ $po->po_no }}):
                                    </strong>
                                    <a href="{{ route('gudang.po.show', $po->po_id) }}" style="font-size: 0.75rem; color: #0284c7; text-decoration: none;">
                                        Buka halaman detail penuh &rarr;
                                    </a>
                                </div>
                                <table style="width: 100%; border-collapse: collapse; font-size: 0.8rem;">
                                    <thead>
                                        <tr style="border-bottom: 1px solid #e2e8f0; background: #f8fafc;">
                                            <th style="padding: 0.35rem 0.5rem; text-align: left;">Nama Bahan Baku</th>
                                            <th style="padding: 0.35rem 0.5rem; text-align: left;">Satuan</th>
                                            <th style="padding: 0.35rem 0.5rem; text-align: right;">Pesan</th>
                                            <th style="padding: 0.35rem 0.5rem; text-align: right;">Sudah Masuk</th>
                                            <th style="padding: 0.35rem 0.5rem; text-align: right;">Sisa Belum Tiba</th>
                                            <th style="padding: 0.35rem 0.5rem; text-align: right;">Harga Satuan</th>
                                            <th style="padding: 0.35rem 0.5rem; text-align: right;">Subtotal</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($po->details as $item)
                                            <tr style="border-bottom: 1px solid #f1f5f9;">
                                                <td style="padding: 0.4rem 0.5rem;">
                                                    <strong style="color: #0f172a;">{{ $item->barang?->barang_nm }}</strong>
                                                    <span style="display: block; font-size: 0.7rem; color: #64748b;">{{ $item->barang?->barang_cd }}</span>
                                                </td>
                                                <td style="padding: 0.4rem 0.5rem; color: #475569;">
                                                    {{ $item->barang?->satuanDasar?->satuan_nm ?? ($item->barang?->satuanDasar?->satuan_cd ?? '-') }}
                                                </td>
                                                <td style="padding: 0.4rem 0.5rem; text-align: right; font-weight: 600;">
                                                    {{ number_format((float) $item->pesan_qty, 2) }}
                                                </td>
                                                <td style="padding: 0.4rem 0.5rem; text-align: right; font-weight: 600; color: #059669;">
                                                    {{ number_format((float) $item->terima_qty, 2) }}
                                                </td>
                                                <td style="padding: 0.4rem 0.5rem; text-align: right; font-weight: 600; color: {{ (float) $item->sisa_qty > 0 ? '#b45309' : '#64748b' }};">
                                                    {{ number_format((float) $item->sisa_qty, 2) }}
                                                </td>
                                                <td style="padding: 0.4rem 0.5rem; text-align: right; color: #475569;">
                                                    Rp {{ number_format((float) $item->harga_nominal, 0, ',', '.') }}
                                                </td>
                                                <td style="padding: 0.4rem 0.5rem; text-align: right; font-weight: 600; color: #0f172a;">
                                                    Rp {{ number_format((float) $item->subtotal_nominal, 0, ',', '.') }}
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" style="text-align: center; padding: 3rem 1rem; color: #94a3b8;">
                            Belum ada transaksi Purchase Order. Klik tombol <strong>"Buat PO Baru"</strong> di atas.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @include('gudang.po.partials.pagination-modern')
