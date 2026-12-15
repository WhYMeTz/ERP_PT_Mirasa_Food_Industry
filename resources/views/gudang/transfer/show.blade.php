@extends('layouts.app')

@section('title', 'Dokumen Transfer Antar-Gudang - ' . $transfer->transfer_no)

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/gudang/transfer/transfer-show.css') }}?v={{ file_exists(public_path('css/gudang/transfer/transfer-show.css')) ? filemtime(public_path('css/gudang/transfer/transfer-show.css')) : time() }}">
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
                @if($transfer->isInTransit())
                    <span class="transfer-pill-dot is-transit">
                        <span class="dot"></span>
                        <span>IN_TRANSIT (Dalam Perjalanan)</span>
                    </span>
                @elseif($transfer->status_st === 'COMPLETED')
                    <span class="transfer-pill-dot is-completed">
                        <span class="dot"></span>
                        <span>COMPLETED (Diterima)</span>
                    </span>
                @elseif($transfer->isPosted())
                    <span class="transfer-pill-dot is-posted">
                        <span class="dot"></span>
                        <span>POSTED (Stok Termutasi)</span>
                    </span>
                @else
                    <span class="transfer-pill-dot is-void">
                        <span class="dot"></span>
                        <span>VOID (Dibatalkan)</span>
                    </span>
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
</div>

@include('gudang.transfer.partials.modal-void')
@include('gudang.transfer.partials.modal-receive')
@endsection

@push('scripts')
    <script>
        window.transferConfig = {
            voidUrlTemplate: "{{ route('gudang.transfer.void', ['id' => '__ID__']) }}",
            receiveUrlTemplate: "{{ route('gudang.transfer.receive', ['id' => '__ID__']) }}"
        };
    </script>
    <script src="{{ asset('js/gudang/transfer/transfer-index.js') }}?v={{ file_exists(public_path('js/gudang/transfer/transfer-index.js')) ? filemtime(public_path('js/gudang/transfer/transfer-index.js')) : time() }}"></script>
@endpush
