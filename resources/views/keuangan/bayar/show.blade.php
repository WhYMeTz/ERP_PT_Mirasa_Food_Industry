@extends('layouts.app')

@section('title', 'Bukti Kas Keluar (' . $bkk->bayar_no . ') - ERP PT Mirasa')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/keuangan/bayar/bayar-show.css') }}?v={{ file_exists(public_path('css/keuangan/bayar/bayar-show.css')) ? filemtime(public_path('css/keuangan/bayar/bayar-show.css')) : time() }}">
@endpush

@section('content')
<div class="bkk-show-wrapper">

    {{-- ACTION TOOLBAR (NON-PRINT) --}}
    <div class="no-print bkk-show-toolbar">
        <div class="bkk-show-toolbar-left">
            <a href="{{ route('keuangan.bayar.index') }}" class="btn-back-pill">
                <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                </svg>
                <span>Kembali ke Riwayat</span>
            </a>

            @if ($bkk->status_cd === 'VOID')
                <span class="pill-status pill-status-void">
                    <span class="pill-dot"></span>
                    <span>Dibatalkan (VOID)</span>
                </span>
            @else
                <span class="pill-status pill-status-posted">
                    <span class="pill-dot"></span>
                    <span>POSTED</span>
                </span>
            @endif
        </div>

        <div class="bkk-show-toolbar-right">
            <button type="button" class="btn-print-dark" onclick="window.print()">
                <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
                </svg>
                <span>Cetak Bukti Kas Keluar</span>
            </button>

            @if ($bkk->status_cd === 'POSTED' && auth()->user()?->canVoidBayarHutang())
                <button type="button"
                        class="btn-void-outline"
                        onclick='openModalVoid({{ $bkk->bayar_id }}, @json($bkk->bayar_no), @json("Rp " . number_format($bkk->total_bayar, 0, ",", ".")))'>
                    <span>Batalkan (VOID)</span>
                </button>
            @endif
        </div>
    </div>

    {{-- LEMBAR FORMAL BUKTI KAS/BANK KELUAR (SIAP CETAK) --}}
    <div class="bkk-sheet-wrapper">
        {{-- KOP PERUSAHAAN & HEADER VOUCHER --}}
        <div class="bkk-header">
            <div>
                <h1 class="receipt-company-title">PT MIRASA FOOD INDUSTRY</h1>
                <p class="receipt-company-sub">
                    Pabrik &amp; Kantor: Jl. Industri Mirasa No. 1, Kab. Subang, Jawa Barat<br>
                    Divisi Keuangan &amp; Akuntansi Pembelian
                </p>
            </div>

            <div class="voucher-title">
                <h2>BUKTI KAS / BANK KELUAR</h2>
                <div class="voucher-no">{{ $bkk->bayar_no }}</div>
                <div class="voucher-date">
                    Tanggal: {{ $bkk->tgl_bayar ? date('d F Y', strtotime($bkk->tgl_bayar)) : '-' }}
                </div>
            </div>
        </div>

        {{-- INFORMASI REKANAN & REKENING --}}
        <div class="bkk-meta-grid">
            <div>
                <div class="meta-section-title">Dibayarkan Kepada:</div>
                <div class="meta-row">
                    <span>Nama Supplier</span>
                    <span>{{ $bkk->supplier?->supplier_nm ?? ($bkk->details->first()?->hutang?->supplier?->supplier_nm ?? '-') }}</span>
                </div>
                <div class="meta-row">
                    <span>Kode Rekanan</span>
                    <span style="font-family: monospace;">{{ $bkk->supplier?->supplier_cd ?? ($bkk->details->first()?->hutang?->supplier?->supplier_cd ?? '-') }}</span>
                </div>
                <div class="meta-row">
                    <span>Penerima / Kontak</span>
                    <span>{{ $bkk->penerima_nama ?: ($bkk->supplier?->kontak_no ?? ($bkk->details->first()?->hutang?->supplier?->kontak_no ?? '-')) }}</span>
                </div>
                <div class="meta-row">
                    <span>Alamat</span>
                    <span>{{ $bkk->supplier?->alamat_txt ?? ($bkk->details->first()?->hutang?->supplier?->alamat_txt ?? '-') }}</span>
                </div>
            </div>

            <div>
                <div class="meta-section-title">Dibayar Melalui:</div>
                <div class="meta-row">
                    <span>Rekening Sumber</span>
                    <span>{{ $bkk->kasBank?->nama_akun ?? '-' }}</span>
                </div>
                <div class="meta-row">
                    <span>No. Rekening</span>
                    <span style="font-family: monospace;">{{ $bkk->kasBank?->nomor_rekening ?: ($bkk->kasBank?->no_rekening ?: 'KAS TUNAI') }}</span>
                </div>
                <div class="meta-row">
                    <span>Metode Bayar</span>
                    <span>{{ $bkk->metode_bayar }}</span>
                </div>
                <div class="meta-row">
                    <span>No. Referensi / Trx</span>
                    <span style="font-family: monospace;">{{ $bkk->no_referensi_bank ?: '-' }}</span>
                </div>
            </div>
        </div>

        {{-- TERBILANG RUPIAH --}}
        @php
            $totalKasKeluar = (float) $bkk->total_kas_keluar > 0 ? (float) $bkk->total_kas_keluar : (float) $bkk->total_bayar;
            $hasApAdj = (float) $bkk->biaya_admin_bank > 0 || (float) $bkk->potongan_pelunasan > 0 || abs((float) $bkk->selisih_pembulatan) > 0.0001;
        @endphp

        <div class="terbilang-box">
            <strong>Terbilang:</strong> {{ \App\Services\Keuangan\KasBankService::terbilang($totalKasKeluar) }}
        </div>

        {{-- TABEL ALOKASI RINCIAN PEMBAYARAN FAKTUR --}}
        <div class="bkk-detail-section-title">Rincian Pelunasan Tagihan Hutang:</div>
        <table class="bkk-detail-table">
            <thead>
                <tr>
                    <th style="text-align: center; width: 35px;">No</th>
                    <th style="text-align: left;">No. Tagihan Hutang (AP)</th>
                    <th style="text-align: left;">Faktur Supplier</th>
                    <th style="text-align: right; width: 130px;">Hutang Sebelum</th>
                    <th style="text-align: right; width: 140px;">Nominal Bayar</th>
                    <th style="text-align: right; width: 130px;">Sisa Hutang</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($bkk->details as $idx => $dtl)
                    <tr>
                        <td style="text-align: center; color: #64748b;">
                            {{ $idx + 1 }}
                        </td>
                        <td>
                            <a href="{{ route('keuangan.hutang.show', $dtl->hutang_id) }}" style="font-weight: 700; color: #0f172a; text-decoration: none; font-family: monospace;">
                                {{ $dtl->hutang->hutang_no ?? '-' }}
                            </a>
                            <div style="font-size: 0.7rem; color: #64748b;">
                                Tgl: {{ $dtl->hutang?->tgl_tagihan ? date('d/m/Y', strtotime($dtl->hutang->tgl_tagihan)) : '-' }}
                            </div>
                        </td>
                        <td style="color: #334155;">
                            {{ $dtl->hutang->no_faktur_supplier ?: '-' }}
                        </td>
                        <td style="text-align: right; font-family: monospace; color: #64748b;">
                            Rp {{ number_format($dtl->sisa_hutang_sebelum, 0, ',', '.') }}
                        </td>
                        <td style="text-align: right; font-family: monospace; font-weight: 700; color: #0f172a;">
                            Rp {{ number_format($dtl->nominal_bayar, 0, ',', '.') }}
                        </td>
                        <td style="text-align: right; font-family: monospace; font-weight: 700; color: {{ $dtl->sisa_hutang_sesudah <= 0.0001 ? '#15803d' : '#b91c1c' }};">
                            {{ $dtl->sisa_hutang_sesudah <= 0.0001 ? 'LUNAS (Rp 0)' : 'Rp ' . number_format($dtl->sisa_hutang_sesudah, 0, ',', '.') }}
                        </td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                @if ($hasApAdj)
                    <tr>
                        <td colspan="4" style="text-align: right; color: #475569;">
                            Total Pelunasan Faktur:
                        </td>
                        <td style="text-align: right; font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace; color: #0f172a;">
                            Rp {{ number_format($bkk->total_bayar, 0, ',', '.') }}
                        </td>
                        <td></td>
                    </tr>
                    @if ((float) $bkk->biaya_admin_bank > 0)
                        <tr>
                            <td colspan="4" style="text-align: right; color: #475569;">
                                Biaya Admin Bank (+):
                            </td>
                            <td style="text-align: right; font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace; color: #0f172a;">
                                Rp {{ number_format($bkk->biaya_admin_bank, 0, ',', '.') }}
                            </td>
                            <td></td>
                        </tr>
                    @endif
                    @if ((float) $bkk->potongan_pelunasan > 0)
                        <tr>
                            <td colspan="4" style="text-align: right; color: #475569;">
                                Potongan Pelunasan (-):
                            </td>
                            <td style="text-align: right; font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace; color: #15803d;">
                                -Rp {{ number_format($bkk->potongan_pelunasan, 0, ',', '.') }}
                            </td>
                            <td></td>
                        </tr>
                    @endif
                    @if (abs((float) $bkk->selisih_pembulatan) > 0.0001)
                        <tr>
                            <td colspan="4" style="text-align: right; color: #475569;">
                                Selisih Pembulatan:
                            </td>
                            <td style="text-align: right; font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace; color: #0f172a;">
                                {{ (float) $bkk->selisih_pembulatan < 0 ? '-' : '' }}Rp {{ number_format(abs((float) $bkk->selisih_pembulatan), 0, ',', '.') }}
                            </td>
                            <td></td>
                        </tr>
                    @endif
                @endif
                <tr>
                    <td colspan="4" style="text-align: right; text-transform: uppercase;">
                        Total Pengeluaran Kas/Bank:
                    </td>
                    <td style="text-align: right; font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace; color: #0f172a; font-size: 1rem;">
                        Rp {{ number_format($totalKasKeluar, 0, ',', '.') }}
                    </td>
                    <td></td>
                </tr>
            </tfoot>
        </table>

        @if ($bkk->catatan)
            <div class="bkk-note-box">
                <strong style="color: #0f172a;">Catatan Pembayaran:</strong>
                <div style="margin-top: 2px; white-space: pre-line;">{{ $bkk->catatan }}</div>
            </div>
        @endif

        @if ($bkk->lampiran_bukti)
            <div class="no-print bkk-note-box" style="display: flex; align-items: center; justify-content: space-between; gap: 1rem;">
                <div>
                    <strong style="color: #0f172a;">Lampiran Bukti Transfer</strong>
                    <div style="font-size: 0.75rem; color: #64748b; margin-top: 2px;">Dokumen bukti pembayaran yang diunggah saat transaksi.</div>
                </div>
                <a href="{{ asset('storage/' . $bkk->lampiran_bukti) }}" target="_blank" rel="noopener" class="btn-top-back" style="white-space: nowrap;">
                    <span>Lihat Lampiran</span>
                </a>
            </div>
        @endif

        {{-- JURNAL UMUM OTOMATIS TERKAIT (NON-PRINT) --}}
        @if ($bkk->jurnal)
            <div class="no-print bkk-jurnal-box">
                <div class="bkk-jurnal-header">
                    <span class="bkk-jurnal-title">
                        Entri Jurnal Umum Otomatis (No: {{ $bkk->jurnal->jurnal_no }})
                    </span>
                    <span class="bkk-jurnal-badge">Double Entry Seimbang</span>
                </div>
                <table class="bkk-jurnal-table">
                    <tbody>
                        @foreach ($bkk->jurnal->details as $jDtl)
                            <tr>
                                <td style="font-family: monospace; width: 70px; color: #64748b;">{{ $jDtl->coa?->kode_akun ?? '-' }}</td>
                                <td style="padding: 4px 8px; color: #334155;">{{ $jDtl->coa?->nama_akun ?? '-' }}</td>
                                <td style="padding: 4px 8px; text-align: right; font-family: monospace; width: 130px;">
                                    {{ $jDtl->debet > 0 ? 'Rp ' . number_format($jDtl->debet, 0, ',', '.') : '-' }}
                                </td>
                                <td style="padding: 4px 8px; text-align: right; font-family: monospace; width: 130px;">
                                    {{ $jDtl->kredit > 0 ? 'Rp ' . number_format($jDtl->kredit, 0, ',', '.') : '-' }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        {{-- 4 KOLOM TANDA TANGAN FORMAL --}}
        <div class="signatures-grid">
            <div class="sign-box">
                <span class="sign-role">Dibuat Oleh</span>
                <span class="sign-name">{{ $bkk->created_by ?: 'Kasir' }}</span>
            </div>

            <div class="sign-box">
                <span class="sign-role">Diperiksa Oleh</span>
                <span class="sign-name">Accounting</span>
            </div>

            <div class="sign-box">
                <span class="sign-role">Disetujui Oleh</span>
                <span class="sign-name">Direksi / Finance</span>
            </div>

            <div class="sign-box">
                <span class="sign-role">Diterima Oleh</span>
                <span class="sign-name">{{ $bkk->penerima_nama ?: ($bkk->supplier?->supplier_nm ?? ($bkk->details->first()?->hutang?->supplier?->supplier_nm ?? 'Penerima')) }}</span>
            </div>
        </div>
    </div>
</div>

{{-- MODAL VOID BKK --}}
@include('keuangan.bayar.partials.modal-void-bayar')

@endsection

@push('scripts')
<script>
    window.appConfig = {
        baseUrl: '{{ url('') }}'
    };
</script>
<script src="{{ asset('js/keuangan/bayar/bayar-index.js') }}?v={{ file_exists(public_path('js/keuangan/bayar/bayar-index.js')) ? filemtime(public_path('js/keuangan/bayar/bayar-index.js')) : time() }}"></script>
@endpush
