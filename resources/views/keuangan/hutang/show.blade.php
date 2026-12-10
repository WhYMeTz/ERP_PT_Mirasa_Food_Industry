@extends('layouts.app')

@section('title', 'Detail Faktur Pembelian #' . $hutang->hutang_no)

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/keuangan/hutang/hutang-index.css') }}?v={{ filemtime(public_path('css/keuangan/hutang/hutang-index.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/keuangan/hutang/hutang-show.css') }}?v={{ filemtime(public_path('css/keuangan/hutang/hutang-show.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/keuangan/jurnal/modal-detail-jurnal.css') }}?v={{ file_exists(public_path('css/keuangan/jurnal/modal-detail-jurnal.css')) ? filemtime(public_path('css/keuangan/jurnal/modal-detail-jurnal.css')) : time() }}">
@endpush

@section('content')
@php
    $isDraft = ($hutang->status_cd ?? 'POSTED') === 'DRAFT';
    $isPosted = $hutang->status_cd === 'POSTED';
    $isOverdue = $hutang->isOverdue();
    $qpData = json_encode([
        'hutang_id'     => $hutang->hutang_id,
        'supplier_id'   => $hutang->supplier_id,
        'hutang_no'     => $hutang->hutang_no,
        'supplier_nm'   => $hutang->supplier->supplier_nm ?? '-',
        'sisa_hutang'   => (float)$hutang->sisa_hutang,
        'total_tagihan' => (float)$hutang->total_tagihan,
        'tgl_tagihan'   => $hutang->tgl_tagihan,
    ]);
@endphp

<div class="erp-show-container">
    {{-- 1. HEADER & AKSI --}}
    <div class="erp-show-header">
        <div>
            <div class="erp-show-title-row">
                <a href="{{ route('keuangan.hutang.index') }}" class="erp-back-link">
                    &larr; Faktur Pembelian
                </a>
                <span class="erp-breadcrumb-sep" aria-hidden="true">/</span>
                <h1 class="erp-show-doc-no">{{ $hutang->hutang_no }}</h1>

                @if ($isDraft)
                    <span class="show-badge show-badge-draft">DRAFT - Menunggu Verifikasi</span>
                @else
                    <span class="show-badge show-badge-posted">POSTED - Terverifikasi</span>
                @endif

                @if ($hutang->status_pembayaran === 'LUNAS')
                    <span class="show-badge show-badge-paid">Lunas</span>
                @elseif ($isOverdue)
                    <span class="show-badge show-badge-overdue">Overdue</span>
                @elseif ($hutang->status_pembayaran === 'SEBAGIAN')
                    <span class="show-badge show-badge-partial">Parsial</span>
                @else
                    <span class="show-badge show-badge-unpaid">Belum Dibayar</span>
                @endif
            </div>
            <p class="erp-show-subtitle">
                Faktur dari {{ $hutang->supplier?->supplier_nm ?: 'Operasional Pabrik' }} &bull; Tanggal Faktur: {{ \Carbon\Carbon::parse($hutang->tgl_tagihan)->format('d F Y') }}
            </p>
        </div>

        <div class="erp-show-actions">
            @if ($jurnal)
                <button type="button" onclick="openModalDetailJurnal({{ $jurnal->jurnal_id }})" class="btn-show-outline btn-show-sky">
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                    </svg>
                    <span>Jurnal ({{ $jurnal->jurnal_no }})</span>
                </button>
            @endif

            <button type="button" onclick="window.print()" class="btn-show-outline">
                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/>
                </svg>
                <span>Cetak Faktur</span>
            </button>

            @if ($hutang->status_pembayaran !== 'LUNAS' && Auth::user()->canCreateHutang())
                <button type="button" onclick="openEditTempoModal()" class="btn-show-outline">
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                    </svg>
                    <span>Sesuaikan Tempo / Faktur</span>
                </button>
            @endif

            @if ($isDraft && $hutang->total_dibayar <= 0 && Auth::user()->canDeleteHutang())
                <button type="button"
                        onclick="openDeleteHutangModal('{{ $hutang->hutang_id }}', '{{ $hutang->hutang_no }}', 'Rp {{ number_format(round($hutang->total_tagihan), 0, ',', '.') }}')"
                        class="btn-show-danger">
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                    </svg>
                    <span>Hapus Draft</span>
                </button>
            @endif

            @if ($isDraft && Auth::user()->canCreateJurnal())
                <a href="{{ route('keuangan.verifikasi_jurnal.index', ['tab' => 'faktur']) }}" class="btn-show-dark">
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    <span>Verifikasi &amp; Posting Jurnal</span>
                </a>
            @endif

            @if ($isPosted && $hutang->sisa_hutang > 0 && Auth::user()->canCreateBayarHutang())
                <button type="button" onclick='openQuickPayModal({!! $qpData !!})' class="btn-show-emerald">
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                    </svg>
                    <span>Bayar Cepat (Pop-up)</span>
                </button>
                <a href="{{ route('keuangan.bayar.create', ['hutang_id' => $hutang->hutang_id, 'supplier_id' => $hutang->supplier_id]) }}" class="btn-show-outline">
                    <span>Form BKK Penuh</span>
                </a>
            @endif
        </div>
    </div>

    {{-- BANNER AMBER SAAT STATUS DRAFT --}}
    @if ($isDraft)
        <div class="draft-warning-banner" role="status">
            <div>
                <p class="draft-warning-title">Faktur Pembelian Masih Berstatus DRAFT</p>
                <p class="draft-warning-desc">
                    Jurnal hutang belum diterbitkan dan pembayaran (BKK) belum dapat dilakukan sebelum faktur diverifikasi oleh tim Akuntansi.
                </p>
            </div>
            @if (Auth::user()->canCreateJurnal())
                <a href="{{ route('keuangan.verifikasi_jurnal.index', ['tab' => 'faktur']) }}" class="btn-show-dark">
                    Buka Antrean Verifikasi Jurnal
                </a>
            @endif
        </div>
    @endif

    {{-- 2. TWO-COLUMN INSPECTOR --}}
    <div class="inspector-grid">
        <div>
            {{-- KARTU 1: INFORMASI DOKUMEN & REKANAN --}}
            <div class="inspector-card">
                <div class="meta-info-grid">
                    <div>
                        <span class="meta-field-label">Rekanan Supplier</span>
                        <div class="meta-field-val">
                            {{ $hutang->supplier?->supplier_nm ?: 'Operasional Pabrik' }}
                        </div>
                        <div class="meta-field-sub">
                            {{ $hutang->supplier?->alamat_txt ?: 'Supplier Pabrik PT Mirasa' }}
                        </div>
                    </div>

                    <div>
                        <span class="meta-field-label">No. Dokumen Internal</span>
                        <div class="meta-field-val meta-field-val--mono meta-field-val--sky">
                            {{ $hutang->hutang_no }}
                        </div>
                        <div class="meta-field-sub">
                            Tipe: {{ $hutang->tipe_hutang === 'GAS_UTILITAS' ? 'Konsinyasi Gas Utilitas' : 'Pembelian Bahan Baku (GRN)' }}
                        </div>
                    </div>

                    <div>
                        <span class="meta-field-label">No. PO Referensi</span>
                        <div class="meta-field-val meta-field-val--mono">
                            {{ $hutang->po_no ?: '-' }}
                        </div>
                        <div class="meta-field-sub">
                            Dibuat oleh: {{ $hutang->created_by ?: 'SYSTEM' }}
                        </div>
                    </div>

                    <div>
                        <div class="meta-field-label-row">
                            <span class="meta-field-label">Jatuh Tempo Pembayaran</span>
                            @if ($hutang->status_pembayaran !== 'LUNAS' && Auth::user()->canCreateHutang())
                                <a href="javascript:void(0)" onclick="openEditTempoModal()" class="meta-edit-link">Ubah</a>
                            @endif
                        </div>
                        <div class="meta-field-val {{ $isOverdue ? 'meta-field-val--danger' : '' }}">
                            {{ \Carbon\Carbon::parse($hutang->tgl_jatuh_tempo)->format('d F Y') }}
                        </div>
                        @if ($isOverdue)
                            <div class="meta-field-sub--danger">
                                Telat {{ now()->startOfDay()->diffInDays(\Carbon\Carbon::parse($hutang->tgl_jatuh_tempo)->startOfDay()) }} hari dari batas tempo
                            </div>
                        @endif
                    </div>
                </div>

                <div class="meta-info-grid meta-divider-row">
                    <div>
                        <div class="meta-field-label-row">
                            <span class="meta-field-label">No. Faktur Supplier</span>
                            @if ($hutang->status_pembayaran !== 'LUNAS' && Auth::user()->canCreateHutang())
                                <a href="javascript:void(0)" onclick="openEditTempoModal()" class="meta-edit-link">Ubah</a>
                            @endif
                        </div>
                        <div class="meta-field-val meta-field-val--mono">
                            {{ $hutang->no_faktur_supplier ?: '-' }}
                        </div>
                    </div>

                    <div>
                        <span class="meta-field-label">No. Surat Jalan Supplier</span>
                        <div class="meta-field-val meta-field-val--mono">
                            {{ $hutang->no_surat_jalan_supplier ?: '-' }}
                        </div>
                    </div>

                    <div>
                        <span class="meta-field-label">No. Faktur Pajak (Coretax)</span>
                        <div class="meta-field-val meta-field-val--mono">
                            {{ $hutang->no_faktur_pajak ?: '-' }}
                        </div>
                    </div>

                    <div>
                        <span class="meta-field-label">Verifikasi Akuntansi</span>
                        @if ($isPosted)
                            <div class="meta-field-val">
                                {{ $hutang->verified_by ?: 'Akuntansi' }}
                            </div>
                            <div class="meta-field-sub">
                                Tgl: {{ $hutang->verified_at ? \Carbon\Carbon::parse($hutang->verified_at)->format('d M Y H:i') : '-' }}
                            </div>
                        @else
                            <div class="meta-field-val">Belum Diverifikasi</div>
                            <div class="meta-field-sub">Menunggu posting jurnal</div>
                        @endif
                    </div>
                </div>
            </div>

            {{-- KARTU 2: TABEL RINCIAN ITEM BARANG --}}
            <div class="inspector-card">
                <div class="inspector-card-head">
                    <h3 class="inspector-card-title">Rincian Barang yang Ditagihkan</h3>
                </div>

                <div class="show-table-wrap">
                    <table class="show-table">
                        <thead>
                            <tr>
                                <th>Deskripsi / Surat Jalan</th>
                                <th class="th-right">Kuantitas</th>
                                <th class="th-center">Satuan</th>
                                <th class="th-right">Harga Satuan</th>
                                <th class="th-right">Diskon</th>
                                <th class="th-right">Potongan Mutu</th>
                                <th class="th-right">PPN</th>
                                <th class="th-right">Netto</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($hutang->details as $dtl)
                                <tr>
                                    <td>
                                        <div class="item-title">{{ $dtl->deskripsi }}</div>
                                        @if ($dtl->terima)
                                            <div class="item-grn-ref">
                                                Ref GRN: <a href="{{ route('gudang.terima.show', $dtl->terima_id) }}" target="_blank">{{ $dtl->terima->terima_no }}</a>
                                                (SJ: {{ $dtl->terima->suratjalan_no ?: '-' }})
                                            </div>
                                        @endif
                                    </td>
                                    <td class="td-right">
                                        <strong>{{ number_format((float)$dtl->qty, 2, ',', '.') }}</strong>
                                    </td>
                                    <td class="td-center">{{ $dtl->satuan }}</td>
                                    <td class="td-right">
                                        Rp {{ number_format(round($dtl->harga_satuan), 0, ',', '.') }}
                                    </td>
                                    <td class="td-right">
                                        @if ($dtl->diskon_nominal > 0)
                                            Rp {{ number_format(round($dtl->diskon_nominal), 0, ',', '.') }}
                                            @if ($dtl->diskon_persen > 0)
                                                <div class="meta-field-sub">({{ floatval($dtl->diskon_persen) }}%)</div>
                                            @endif
                                        @else
                                            -
                                        @endif
                                    </td>
                                    <td class="td-right">
                                        {{ $dtl->potongan_nominal > 0 ? 'Rp ' . number_format(round($dtl->potongan_nominal), 0, ',', '.') : '-' }}
                                    </td>
                                    <td class="td-right">
                                        @if ($dtl->ppn_nominal > 0)
                                            <strong>Rp {{ number_format(round($dtl->ppn_nominal), 0, ',', '.') }}</strong>
                                            @if ($dtl->ppn_tipe === 'PPN_INCLUDE')
                                                <div class="meta-field-sub">(Include 11%)</div>
                                            @elseif ($dtl->ppn_tipe === 'PPN_11')
                                                <div class="meta-field-sub">(Exclude +11%)</div>
                                            @endif
                                        @else
                                            <span class="meta-field-sub">Non PPN</span>
                                        @endif
                                    </td>
                                    <td class="td-right">
                                        <strong>Rp {{ number_format(round($dtl->total_netto), 0, ',', '.') }}</strong>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- KARTU 3: RIWAYAT PEMBAYARAN KAS KELUAR (BKK) --}}
            <div class="inspector-card">
                <div class="inspector-card-head">
                    <h3 class="inspector-card-title">Riwayat Pembayaran (Bukti Kas Keluar - BKK)</h3>
                    <span class="inspector-card-sub">
                        Total Terbayar: <strong>Rp {{ number_format(round($hutang->total_dibayar), 0, ',', '.') }}</strong>
                    </span>
                </div>

                @if ($hutang->bayarDetails->count() > 0)
                    <div class="show-table-wrap">
                        <table class="show-table">
                            <thead>
                                <tr>
                                    <th>No. BKK &amp; Tgl</th>
                                    <th>Sumber Dana</th>
                                    <th>Metode &amp; Ref</th>
                                    <th class="th-right">Nominal Bayar</th>
                                    <th class="th-right">Sisa Setelahnya</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($hutang->bayarDetails as $bdtl)
                                    @php $bkk = $bdtl->header; @endphp
                                    <tr>
                                        <td>
                                            <a href="{{ route('keuangan.bayar.show', $bkk->bayar_id) }}" class="doc-no-link">
                                                {{ $bkk->bayar_no }}
                                            </a>
                                            <div class="meta-field-sub">
                                                {{ \Carbon\Carbon::parse($bkk->tgl_bayar)->format('d/m/Y') }}
                                            </div>
                                        </td>
                                        <td><strong>{{ $bkk->kasBank?->nama_akun }}</strong></td>
                                        <td>
                                            <strong>{{ $bkk->metode_bayar }}</strong>
                                            @if ($bkk->no_referensi_bank)
                                                <div class="meta-field-sub">Ref: {{ $bkk->no_referensi_bank }}</div>
                                            @endif
                                        </td>
                                        <td class="td-right amt-paid">
                                            Rp {{ number_format(round($bdtl->nominal_bayar), 0, ',', '.') }}
                                        </td>
                                        <td class="td-right">
                                            Rp {{ number_format(round($bdtl->sisa_hutang_sesudah), 0, ',', '.') }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <div class="show-empty-box">
                        Belum ada riwayat pembayaran untuk faktur ini.
                    </div>
                @endif
            </div>

            {{-- KARTU 4: JURNAL AKUNTANSI OTOMATIS (DOUBLE ENTRY) --}}
            @if ($jurnal)
                <div class="inspector-card">
                    <div class="inspector-card-head">
                        <div>
                            <h3 class="inspector-card-title">Jurnal Akuntansi Berpasangan (Double Entry)</h3>
                            <div class="inspector-card-sub">
                                No. Jurnal: <strong>{{ $jurnal->jurnal_no }}</strong> &bull; Tgl: {{ \Carbon\Carbon::parse($jurnal->tgl_jurnal)->format('d/m/Y') }}
                            </div>
                        </div>
                        <div class="erp-show-actions">
                            <button type="button" onclick="openModalDetailJurnal({{ $jurnal->jurnal_id }})" class="btn-show-outline btn-show-sky">
                                Pop-up Audit Jurnal
                            </button>
                            <span class="show-badge show-badge-posted">BALANCED (Debet = Kredit)</span>
                        </div>
                    </div>

                    <div class="show-table-wrap">
                        <table class="show-table">
                            <thead>
                                <tr>
                                    <th>Kode &amp; Nama Akun</th>
                                    <th>Keterangan Baris</th>
                                    <th class="th-right">Debet (Rp)</th>
                                    <th class="th-right">Kredit (Rp)</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($jurnal->details as $jdtl)
                                    <tr>
                                        <td>
                                            <span class="coa-code-pill">{{ $jdtl->coa?->kode_akun ?? '-' }}</span>
                                            <strong>{{ $jdtl->coa?->nama_akun ?? '-' }}</strong>
                                        </td>
                                        <td>{{ $jdtl->keterangan }}</td>
                                        <td class="td-right">
                                            {{ $jdtl->debet > 0 ? 'Rp ' . number_format(round($jdtl->debet), 0, ',', '.') : '-' }}
                                        </td>
                                        <td class="td-right">
                                            {{ $jdtl->kredit > 0 ? 'Rp ' . number_format(round($jdtl->kredit), 0, ',', '.') : '-' }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot>
                                <tr>
                                    <td colspan="2" class="td-right">Total Keseimbangan Jurnal:</td>
                                    <td class="td-right">Rp {{ number_format(round($jurnal->total_debet), 0, ',', '.') }}</td>
                                    <td class="td-right">Rp {{ number_format(round($jurnal->total_kredit), 0, ',', '.') }}</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            @endif
        </div>

        {{-- SISI KANAN: STATUS KEUANGAN & SISA HUTANG --}}
        <aside>
            <div class="sidebar-summary-card">
                <h3 class="sidebar-summary-title">Status Saldo Faktur</h3>

                <div class="summary-line">
                    <span>Total Bruto</span>
                    <strong>Rp {{ number_format(round($hutang->total_bruto), 0, ',', '.') }}</strong>
                </div>

                @if ($hutang->total_diskon > 0)
                    <div class="summary-line summary-line--emerald">
                        <span>Diskon</span>
                        <strong>- Rp {{ number_format(round($hutang->total_diskon), 0, ',', '.') }}</strong>
                    </div>
                @endif

                @if ($hutang->total_potongan_item > 0)
                    <div class="summary-line summary-line--amber">
                        <span>Potongan Mutu Item</span>
                        <strong>- Rp {{ number_format(round($hutang->total_potongan_item), 0, ',', '.') }}</strong>
                    </div>
                @endif

                @if ($hutang->total_potongan_retur > 0)
                    <div class="summary-line summary-line--rose">
                        <span>Potongan Retur</span>
                        <strong>- Rp {{ number_format(round($hutang->total_potongan_retur), 0, ',', '.') }}</strong>
                    </div>
                @endif

                @if ($hutang->total_ppn > 0)
                    <div class="summary-line summary-line--sky">
                        <span>PPN</span>
                        <strong>+ Rp {{ number_format(round($hutang->total_ppn), 0, ',', '.') }}</strong>
                    </div>
                @endif

                @if (($hutang->total_pph ?? 0) > 0)
                    <div class="summary-line summary-line--rose">
                        <span>PPh ({{ $hutang->pph_jenis ? str_replace('_', ' ', $hutang->pph_jenis) : 'Dipotong' }}{{ ($hutang->pph_persen ?? 0) > 0 ? ' ' . (float) $hutang->pph_persen . '%' : '' }})</span>
                        <strong>- Rp {{ number_format(round($hutang->total_pph), 0, ',', '.') }}</strong>
                    </div>
                @endif

                @if ($hutang->biaya_ongkir > 0)
                    <div class="summary-line">
                        <div>
                            <span>+ Beban Angkut (6112)</span>
                            @if ($hutang->tonase_kg > 0 && $hutang->ongkir_tarif_per_kg > 0)
                                <div class="meta-field-sub">
                                    {{ number_format((float)$hutang->tonase_kg, 2, ',', '.') }} KG &times; Rp {{ number_format(round($hutang->ongkir_tarif_per_kg), 0, ',', '.') }}/KG
                                </div>
                            @endif
                        </div>
                        <strong>+ Rp {{ number_format(round($hutang->biaya_ongkir), 0, ',', '.') }}</strong>
                    </div>
                @endif

                <div class="summary-line summary-line--total">
                    <span>Total Tagihan (Faktur)</span>
                    <span>Rp {{ number_format(round($hutang->total_tagihan), 0, ',', '.') }}</span>
                </div>

                @if ($hutang->uang_muka_nominal > 0)
                    <div class="summary-line summary-line--emerald">
                        <span>- Uang Muka / DP</span>
                        <span>- Rp {{ number_format(round($hutang->uang_muka_nominal), 0, ',', '.') }}</span>
                    </div>
                @endif

                <div class="summary-line summary-line--emerald">
                    <span>Total Terbayar</span>
                    <span>Rp {{ number_format(round($hutang->total_dibayar), 0, ',', '.') }}</span>
                </div>

                <div class="sisa-box {{ $hutang->sisa_hutang > 0 ? 'sisa-box--due' : 'sisa-box--clear' }}">
                    <span class="sisa-box-label">Sisa Kewajiban Hutang</span>
                    <div class="sisa-box-val">
                        Rp {{ number_format(round($hutang->sisa_hutang), 0, ',', '.') }}
                    </div>
                </div>

                @if ($isPosted && $hutang->sisa_hutang > 0 && Auth::user()->canCreateBayarHutang())
                    <div class="sidebar-cta-stack">
                        <button type="button" onclick='openQuickPayModal({!! $qpData !!})' class="btn-show-emerald btn-full-width">
                            <span>Bayar Cepat (Pop-up)</span>
                        </button>
                        <a href="{{ route('keuangan.bayar.create', ['hutang_id' => $hutang->hutang_id, 'supplier_id' => $hutang->supplier_id]) }}" class="btn-show-outline btn-full-width">
                            <span>Form Kas Keluar Penuh (BKK)</span>
                        </a>
                    </div>
                @elseif ($isDraft && Auth::user()->canCreateJurnal())
                    <div class="sidebar-cta-stack">
                        <a href="{{ route('keuangan.verifikasi_jurnal.index', ['tab' => 'faktur']) }}" class="btn-show-dark btn-full-width">
                            <span>Verifikasi &amp; Posting Jurnal</span>
                        </a>
                    </div>
                @endif
            </div>
        </aside>
    </div>
</div>

@include('keuangan.hutang.partials.modal-delete-hutang')
@include('keuangan.hutang.partials.modal-edit-tempo')
@include('keuangan.hutang.partials.modal-quick-pay')
@include('keuangan.jurnal.partials.modal-detail-jurnal')

@endsection

@push('scripts')
    <script>
        window.appConfig = {
            baseUrl: @json(url(''))
        };
    </script>
    <script src="{{ asset('js/keuangan/hutang/hutang-show.js') }}?v={{ file_exists(public_path('js/keuangan/hutang/hutang-show.js')) ? filemtime(public_path('js/keuangan/hutang/hutang-show.js')) : time() }}"></script>
    <script src="{{ asset('js/keuangan/hutang/hutang-index.js') }}?v={{ file_exists(public_path('js/keuangan/hutang/hutang-index.js')) ? filemtime(public_path('js/keuangan/hutang/hutang-index.js')) : time() }}"></script>
@endpush
