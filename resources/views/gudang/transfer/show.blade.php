@extends('layouts.app')

@section('title', 'Dokumen Transfer Antar-Gudang - ' . $transfer->transfer_no)

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/gudang/transfer/transfer-show.css') }}?v={{ file_exists(public_path('css/gudang/transfer/transfer-show.css')) ? filemtime(public_path('css/gudang/transfer/transfer-show.css')) : time() }}">
    <link rel="stylesheet" href="{{ asset('css/gudang/transfer/transfer-return-modal.css') }}?v={{ file_exists(public_path('css/gudang/transfer/transfer-return-modal.css')) ? filemtime(public_path('css/gudang/transfer/transfer-return-modal.css')) : time() }}">
@endpush

@section('content')
<div class="transfer-show-container">
    {{-- TOP ACTION BAR (NO-PRINT) --}}
    <div class="transfer-doc-header no-print">
        <div>
            <div class="transfer-header-kicker">Gudang &amp; Logistik / Transfer Antar-Gudang</div>
            <a href="{{ route('gudang.transfer.index') }}" class="transfer-back-link">
                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                </svg>
                <span>Kembali ke Daftar Transfer</span>
            </a>
            <div class="transfer-title-row">
                <h1 class="transfer-doc-title">{{ $transfer->transfer_no }}</h1>
                @include('gudang.transfer.partials.status-badge', ['row' => $transfer, 'alignLeft' => true])
                @if($transfer->tipe_transfer === 'PINJAMAN')
                    <span class="transfer-type-badge is-pinjaman">PINJAMAN LINTAS PT</span>
                @elseif($transfer->tipe_transfer === 'PENGEMBALIAN')
                    <span class="transfer-type-badge is-pengembalian">PENGEMBALIAN ({{ $transfer->return_mode ?? '-' }})</span>
                @endif
            </div>
        </div>

        <div class="transfer-header-actions">
            <a href="{{ route('gudang.transfer.pdf', $transfer->transfer_id) }}" target="_blank" class="btn-pill-outline">
                <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/>
                </svg>
                <span>Cetak Surat Jalan</span>
            </a>

            @if($transfer->isInTransit() && (!auth()->user() || auth()->user()->canAccessGudang((int) $transfer->gudang_tujuan_id)))
                @php
                    $showReceiveItemsPayload = $transfer->details->map(function ($d) {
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
                        data-items='@json($showReceiveItemsPayload)'
                        onclick="openReceiveTransferModal({{ $transfer->transfer_id }}, '{{ $transfer->transfer_no }}', this)"
                        class="btn-pill-dark">
                    <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                    </svg>
                    <span>Konfirmasi Terima Barang</span>
                </button>
            @endif

            @if($transfer->tipe_transfer === 'PINJAMAN' && in_array($transfer->loan_status_st, ['DIPINJAMKAN', 'DIKEMBALIKAN_SEBAGIAN'], true) && (auth()->user()?->isSuperAdmin() || auth()->user()?->canAccessGudang((int) $transfer->gudang_tujuan_id)))
                <button type="button" onclick="openReturnLoanModal({{ $transfer->transfer_id }})" class="btn-pill-dark">
                    <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h10a8 8 0 018 8v2M3 10l6 6m-6-6l6-6"/>
                    </svg>
                    <span>Kembalikan Barang</span>
                </button>
            @endif

            @if(($transfer->isPosted() || $transfer->isInTransit()) && Auth::user()?->canVoidTransfer())
                <button type="button" onclick="openVoidTransferModal({{ $transfer->transfer_id }}, '{{ $transfer->transfer_no }}')" class="btn-pill-danger">
                    <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                    </svg>
                    <span>Batalkan (VOID)</span>
                </button>
            @endif
        </div>
    </div>

    @if(session('success'))
        <div class="transfer-flash-banner transfer-flash-success no-print">
            <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    @if(session('error'))
        <div class="transfer-flash-banner transfer-flash-error no-print">
            <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
            <span>{{ session('error') }}</span>
        </div>
    @endif

    {{-- KERTAS DOKUMEN SURAT JALAN & TRANSFER --}}
    <div class="transfer-doc-card">
        {{-- KOP PERUSAHAAN --}}
        <div class="doc-kop-surat">
            <div>
                <h2 class="doc-company-name">PT. MIRASA FOOD INDUSTRY</h2>
                <p class="doc-company-sub">
                    Pabrik Pengolahan F&amp;B Singkong &bull; Jl. Munggur No. 2 Ambartawang, Magelang
                </p>
            </div>
            <div class="doc-kop-right">
                <strong class="doc-kop-title">SURAT JALAN TRANSFER ANTAR-GUDANG</strong>
                <span class="doc-kop-no">{{ $transfer->transfer_no }}</span>
            </div>
        </div>

        {{-- METADATA DOKUMEN --}}
        <div class="doc-meta-grid">
            <table class="doc-meta-table">
                <tr>
                    <td class="doc-meta-label">Tanggal Kirim:</td>
                    <td class="doc-meta-val">{{ Carbon\Carbon::parse($transfer->transfer_tgl)->locale('id')->isoFormat('dddd, D MMMM Y') }}</td>
                </tr>
                <tr>
                    <td class="doc-meta-label">Gudang Asal:</td>
                    <td class="doc-meta-val">
                        {{ $transfer->gudangAsal?->gudang_nm }} ({{ $transfer->gudangAsal?->gudang_cd }})
                    </td>
                </tr>
                <tr>
                    <td class="doc-meta-label">Gudang Tujuan:</td>
                    <td class="doc-meta-val">
                        {{ $transfer->gudangTujuan?->gudang_nm }} ({{ $transfer->gudangTujuan?->gudang_cd }})
                    </td>
                </tr>
                <tr>
                    <td class="doc-meta-label">Petugas Input:</td>
                    <td class="doc-meta-val">{{ $transfer->created_by }}</td>
                </tr>
            </table>

            <table class="doc-meta-table">
                <tr>
                    <td class="doc-meta-label">No. Surat Jalan:</td>
                    <td class="doc-meta-val doc-meta-mono">{{ $transfer->no_surat_jalan ?: '-' }}</td>
                </tr>
                <tr>
                    <td class="doc-meta-label">No. Segel:</td>
                    <td class="doc-meta-val doc-meta-mono">{{ $transfer->no_segel ?: '-' }}</td>
                </tr>
                <tr>
                    <td class="doc-meta-label">Nama Pengemudi:</td>
                    <td class="doc-meta-val">{{ $transfer->sopir_nama ?: '-' }}</td>
                </tr>
                <tr>
                    <td class="doc-meta-label">Nopol Kendaraan:</td>
                    <td class="doc-meta-val doc-meta-mono">{{ $transfer->nopol_kendaraan ?: '-' }}</td>
                </tr>
                @if($transfer->jurnal)
                    <tr>
                        <td class="doc-meta-label">Jurnal Akuntansi:</td>
                        <td class="doc-meta-val">
                            <a href="{{ route('keuangan.jurnal.show', $transfer->jurnal->jurnal_id) }}" class="doc-jurnal-link">
                                {{ $transfer->jurnal->jurnal_no }}
                            </a>
                        </td>
                    </tr>
                @endif
                @if($transfer->tipe_transfer === 'PENGEMBALIAN' && $transfer->parentPinjaman)
                    <tr>
                        <td class="doc-meta-label">Dokumen Pinjaman Asal:</td>
                        <td class="doc-meta-val">
                            <a href="{{ route('gudang.transfer.show', $transfer->parentPinjaman->transfer_id) }}" class="doc-jurnal-link">
                                {{ $transfer->parentPinjaman->transfer_no }}
                            </a>
                        </td>
                    </tr>
                @endif
                <tr>
                    <td class="doc-meta-label">Catatan:</td>
                    <td class="doc-meta-val">{{ $transfer->catatan_txt ?: '-' }}</td>
                </tr>
            </table>
        </div>

        {{-- INFORMASI PENERIMAAN BARANG (BILA SUDAH DITERIMA) --}}
        @if($transfer->received_by || $transfer->received_at || $transfer->receive_notes)
            <div class="doc-receive-box">
                <h3 class="doc-receive-title">Informasi Konfirmasi Penerimaan</h3>
                <div class="doc-receive-grid">
                    <div>
                        <div class="doc-receive-label">Diterima Oleh</div>
                        <div class="doc-receive-val">{{ $transfer->received_by ?: '-' }}</div>
                    </div>
                    <div>
                        <div class="doc-receive-label">Waktu Diterima</div>
                        <div class="doc-receive-val">
                            {{ $transfer->received_at ? Carbon\Carbon::parse($transfer->received_at)->format('d/m/Y H:i') : '-' }}
                        </div>
                    </div>
                    <div>
                        <div class="doc-receive-label">Catatan Penerimaan</div>
                        <div class="doc-receive-val">{{ $transfer->receive_notes ?: '-' }}</div>
                    </div>
                </div>
            </div>
        @endif

        {{-- INFORMASI PINJAMAN LINTAS ENTITAS (BILA PINJAMAN) --}}
        @if($transfer->tipe_transfer === 'PINJAMAN')
            @php
                $totalNilaiPinjam = (float) ($transfer->total_nilai_pinjaman ?? 0);
                $totalNilaiKembali = (float) ($transfer->total_nilai_dikembalikan ?? 0);
                $sisaNilaiPinjam = max(0, $totalNilaiPinjam - $totalNilaiKembali);
                $totalQtyKirimLoan = $transfer->details->sum(fn($d) => $d->qty_terima !== null ? (float) $d->qty_terima : (float) $d->qty_transfer);
                $totalQtyKembaliLoan = $transfer->details->sum(fn($d) => (float) ($d->qty_dikembalikan ?? 0));
            @endphp
            @php
                $loanPillTone = match($transfer->loan_status_st) {
                    'DIKEMBALIKAN_LUNAS' => 'is-green',
                    'DIKEMBALIKAN_SEBAGIAN' => 'is-blue',
                    default => 'is-amber',
                };
                $loanPillLabel = match($transfer->loan_status_st) {
                    'DIKEMBALIKAN_LUNAS' => 'Kembali Lunas',
                    'DIKEMBALIKAN_SEBAGIAN' => 'Kembali Sebagian',
                    'DIPINJAMKAN' => 'Dipinjamkan',
                    default => $transfer->loan_status_st ?: 'Dipinjamkan',
                };
            @endphp
            <div class="doc-loan-box no-print">
                <div class="doc-loan-box-header">
                    <h3 class="doc-loan-title">Progres Pinjaman Lintas Perusahaan</h3>
                    <span class="trf-status-pill {{ $loanPillTone }}">
                        <span class="trf-dot" aria-hidden="true"></span>
                        <span>{{ $loanPillLabel }}</span>
                    </span>
                </div>
                <div class="doc-loan-grid">
                    @if($canViewNilai ?? false)
                        <div>
                            <div class="doc-receive-label">Total Nilai Pinjaman</div>
                            <div class="doc-receive-val doc-meta-mono">Rp {{ number_format($totalNilaiPinjam, 0, ',', '.') }}</div>
                        </div>
                        <div>
                            <div class="doc-receive-label">Total Nilai Dikembalikan</div>
                            <div class="doc-receive-val doc-meta-mono">Rp {{ number_format($totalNilaiKembali, 0, ',', '.') }}</div>
                        </div>
                        <div>
                            <div class="doc-receive-label">Sisa Nilai Pinjaman</div>
                            <div class="doc-receive-val doc-meta-mono">Rp {{ number_format($sisaNilaiPinjam, 0, ',', '.') }}</div>
                        </div>
                    @endif
                    <div>
                        <div class="doc-receive-label">Progres Qty Dikembalikan</div>
                        <div class="doc-receive-val doc-meta-mono">
                            {{ number_format($totalQtyKembaliLoan, 2, ',', '.') }} / {{ number_format($totalQtyKirimLoan, 2, ',', '.') }}
                        </div>
                    </div>
                </div>
            </div>
        @endif

        {{-- TABEL RINCIAN BARANG --}}
        <table class="doc-items-table">
            <thead>
                <tr>
                    <th class="col-show-no">No</th>
                    <th class="col-show-cd">Kode Barang</th>
                    <th class="col-show-nm">Nama Barang</th>
                    <th class="col-show-batch">Nomor Batch</th>
                    <th class="col-show-grade">Grade</th>
                    <th class="col-show-exp">Tgl Kadaluarsa</th>
                    <th class="col-show-qty">Qty Kirim</th>
                    <th class="col-show-qty">Qty Terima</th>
                    <th class="col-show-qty">Selisih/Susut</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($transfer->details as $idx => $dtl)
                    @php
                        $qtyKirim = (float) $dtl->qty_transfer;
                        $qtyTerima = $dtl->qty_terima !== null ? (float) $dtl->qty_terima : null;
                        $qtySelisih = (float) ($dtl->qty_selisih ?? 0);
                        $satuanNm = $dtl->barang?->satuanDasar?->satuan_nm ?? 'Unit';
                    @endphp
                    <tr>
                        <td class="cell-center">{{ $idx + 1 }}</td>
                        <td class="cell-mono-bold">{{ $dtl->barang?->barang_cd ?? '-' }}</td>
                        <td class="cell-item-name">
                            {{ $dtl->barang?->barang_nm ?? '-' }}
                            @if($dtl->catatan_txt)
                                <div class="cell-item-note">
                                    Catatan: {{ $dtl->catatan_txt }}
                                </div>
                            @endif
                        </td>
                        <td class="cell-mono-bold">{{ $dtl->batch_no }}</td>
                        <td class="cell-center">
                            <span class="transfer-pill-dot">
                                <span class="dot"></span>
                                <span>{{ $dtl->grade_cd ?: 'NON-GRADE' }}</span>
                            </span>
                        </td>
                        <td class="cell-center">
                            {{ $dtl->expired_tgl ? Carbon\Carbon::parse($dtl->expired_tgl)->format('d/m/Y') : '-' }}
                        </td>
                        <td class="cell-right cell-mono-bold">
                            {{ number_format($qtyKirim, 2, ',', '.') }}
                            <span class="cell-unit">{{ $satuanNm }}</span>
                        </td>
                        <td class="cell-right cell-mono-bold">
                            @if($qtyTerima !== null)
                                {{ number_format($qtyTerima, 2, ',', '.') }}
                                <span class="cell-unit">{{ $satuanNm }}</span>
                            @else
                                -
                            @endif
                            @if($transfer->tipe_transfer === 'PINJAMAN' && (float) ($dtl->qty_dikembalikan ?? 0) > 0)
                                <div class="cell-item-note">
                                    Dikembalikan: {{ number_format((float) $dtl->qty_dikembalikan, 2, ',', '.') }} {{ $satuanNm }}
                                </div>
                            @endif
                        </td>
                        <td class="cell-right cell-mono-bold {{ $qtySelisih > 0 ? 'cell-selisih-warn' : '' }}">
                            @if($qtySelisih > 0)
                                {{ number_format($qtySelisih, 2, ',', '.') }}
                                <span class="cell-unit">{{ $satuanNm }}</span>
                            @else
                                0,00
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="6" class="doc-total-label">TOTAL BARANG DIKIRIM:</td>
                    <td class="doc-total-val">
                        {{ number_format($transfer->total_qty, 2, ',', '.') }}
                    </td>
                    <td class="doc-total-val">
                        @php
                            $totalTerima = $transfer->details->sum(fn($d) => $d->qty_terima !== null ? (float) $d->qty_terima : 0);
                            $hasAnyTerima = $transfer->details->contains(fn($d) => $d->qty_terima !== null);
                        @endphp
                        {{ $hasAnyTerima ? number_format($totalTerima, 2, ',', '.') : '-' }}
                    </td>
                    <td class="doc-total-val">
                        {{ number_format($transfer->details->sum(fn($d) => (float) ($d->qty_selisih ?? 0)), 2, ',', '.') }}
                    </td>
                </tr>
            </tfoot>
        </table>

        {{-- RIWAYAT PENGEMBALIAN BARANG (BILA DOKUMEN PINJAMAN) --}}
        @if($transfer->tipe_transfer === 'PINJAMAN')
            <div class="doc-return-history no-print">
                <h3 class="doc-return-history-title">Riwayat Pengembalian Barang</h3>
                @if($transfer->pengembalianList && $transfer->pengembalianList->isNotEmpty())
                    <table class="doc-items-table doc-return-table">
                        <thead>
                            <tr>
                                <th>No. Pengembalian</th>
                                <th>Tanggal</th>
                                <th>Mode</th>
                                <th class="cell-right">Total Qty</th>
                                @if($canViewNilai ?? false)
                                    <th class="cell-right">Total Nilai</th>
                                @endif
                                <th class="cell-center">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($transfer->pengembalianList as $ret)
                                <tr>
                                    <td class="cell-mono-bold">
                                        <a href="{{ route('gudang.transfer.show', $ret->transfer_id) }}" class="doc-jurnal-link">
                                            {{ $ret->transfer_no }}
                                        </a>
                                    </td>
                                    <td>{{ $ret->transfer_tgl ? Carbon\Carbon::parse($ret->transfer_tgl)->format('d/m/Y') : '-' }}</td>
                                    <td>{{ $ret->return_mode ?? '-' }}</td>
                                    <td class="cell-right cell-mono-bold">{{ number_format((float) $ret->total_qty, 2, ',', '.') }}</td>
                                    @if($canViewNilai ?? false)
                                        <td class="cell-right cell-mono-bold">Rp {{ number_format((float) $ret->total_nilai, 0, ',', '.') }}</td>
                                    @endif
                                    <td class="cell-center">
                                        @include('gudang.transfer.partials.status-badge', ['row' => $ret])
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @else
                    <p class="doc-return-empty">Belum ada dokumen pengembalian untuk pinjaman ini.</p>
                @endif
            </div>
        @endif

        {{-- KOLOM TANDA TANGAN (SURAT JALAN RESMI) --}}
        <div class="doc-sign-grid">
            <div>
                <span class="doc-sign-role">Gudang Pengirim (Asal),</span>
                <div class="doc-sign-box">
                    ( {{ $transfer->created_by }} )
                </div>
            </div>
            <div>
                <span class="doc-sign-role">Sopir / Pengemudi Armada,</span>
                <div class="doc-sign-box">
                    ( {{ $transfer->sopir_nama ?: '..............................' }} )
                </div>
            </div>
            <div>
                <span class="doc-sign-role">Gudang Penerima (Tujuan),</span>
                <div class="doc-sign-box">
                    ( {{ $transfer->received_by ?: '..............................' }} )
                </div>
            </div>
        </div>
    </div>

    {{-- AUDIT TRAIL & RIWAYAT DOKUMEN (NO-PRINT) --}}
    @php
        $voidAudit = $transfer->void_audit_info;
    @endphp
    <div class="doc-audit-section no-print">
        <div class="doc-audit-header">
            <h3 class="doc-audit-title">Audit Trail &amp; Riwayat Dokumen</h3>
        </div>
        <div class="doc-audit-grid">
            <div class="doc-audit-card">
                <div class="doc-audit-role">Dibuat &amp; Dikirim Oleh</div>
                <div class="doc-audit-name">{{ $transfer->creator_name }}</div>
                <div class="doc-audit-time">
                    {{ $transfer->created_at ? Carbon\Carbon::parse($transfer->created_at)->format('d/m/Y H:i') : '-' }}
                </div>
            </div>

            @if($transfer->received_by || $transfer->received_at)
                <div class="doc-audit-card">
                    <div class="doc-audit-role">Dikonfirmasi Terima Oleh</div>
                    <div class="doc-audit-name">{{ $transfer->receiver_name }}</div>
                    <div class="doc-audit-time">
                        {{ $transfer->received_at ? Carbon\Carbon::parse($transfer->received_at)->format('d/m/Y H:i') : '-' }}
                    </div>
                    @if($transfer->receive_notes)
                        <div class="doc-audit-note">Catatan: {{ $transfer->receive_notes }}</div>
                    @endif
                </div>
            @elseif(!$transfer->isVoid())
                <div class="doc-audit-card is-pending">
                    <div class="doc-audit-role">Penerimaan Gudang Tujuan</div>
                    <div class="doc-audit-name">Menunggu Konfirmasi Terima</div>
                    <div class="doc-audit-time">Status: Dalam Perjalanan</div>
                </div>
            @endif

            @if($voidAudit['is_void'])
                <div class="doc-audit-card is-void">
                    <div class="doc-audit-role">Dibatalkan (VOID) Oleh</div>
                    <div class="doc-audit-name">{{ $voidAudit['by'] ?: '-' }}</div>
                    <div class="doc-audit-time">{{ $voidAudit['at'] ?: '-' }}</div>
                    @if($voidAudit['reason'])
                        <div class="doc-audit-note">Alasan: {{ $voidAudit['reason'] }}</div>
                    @endif
                </div>
            @endif
        </div>
    </div>
</div>

@include('gudang.transfer.partials.modal-void')
@include('gudang.transfer.partials.modal-receive')
@include('gudang.transfer.partials.modal-return-loan')
@endsection

@push('scripts')
    <script>
        window.transferConfig = {
            voidUrlTemplate: "{{ route('gudang.transfer.void', ['id' => '__ID__']) }}",
            receiveUrlTemplate: "{{ route('gudang.transfer.receive', ['id' => '__ID__']) }}",
            returnDataUrlTemplate: "{{ route('gudang.transfer.return_data', ['id' => '__ID__']) }}",
            returnStoreUrlTemplate: "{{ route('gudang.transfer.return_store', ['id' => '__ID__']) }}",
            canViewHarga: @json((bool) ($canViewHarga ?? false)),
            canViewNilai: @json((bool) ($canViewNilai ?? false))
        };
    </script>
    <script src="{{ asset('js/gudang/transfer/transfer-index.js') }}?v={{ file_exists(public_path('js/gudang/transfer/transfer-index.js')) ? filemtime(public_path('js/gudang/transfer/transfer-index.js')) : time() }}"></script>
    <script src="{{ asset('js/gudang/transfer/transfer-return-modal.js') }}?v={{ file_exists(public_path('js/gudang/transfer/transfer-return-modal.js')) ? filemtime(public_path('js/gudang/transfer/transfer-return-modal.js')) : time() }}"></script>
@endpush
