@extends('layouts.produksi-mobile')

@section('title', 'Riwayat Input Produksi (Mobile) - PT Mirasa')

@push('styles')
<style>
    .prod-mob-wrap, .prod-mob-wrap * { box-sizing: border-box; }
    .prod-mob-filter {
        background: #fff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 0.75rem;
        margin-bottom: 0.9rem;
        display: grid;
        grid-template-columns: minmax(0, 1fr) minmax(0, 1fr) auto;
        gap: 0.45rem;
        align-items: center;
    }
    @media (max-width: 480px) {
        .prod-mob-filter { grid-template-columns: minmax(0, 1fr) minmax(0, 1fr); }
        .prod-mob-filter button[type="submit"] { grid-column: 1 / -1; width: 100%; }
    }
</style>
@endpush

@section('content')
<div class="prod-mob-wrap" style="max-width: 560px; margin: 0 auto; padding-bottom: 5.5rem;">
    <div style="margin-bottom: 0.85rem;">
        <h1 style="margin: 0; font-size: 1.15rem; font-weight: 800; color: #0f172a;">Riwayat Input Produksi</h1>
        <p style="margin: 0.15rem 0 0; font-size: 0.78rem; color: #64748b;">Pantau status verifikasi gudang untuk setiap setoran WIP</p>
    </div>

    {{-- Filter Ringkas Mobile --}}
    <form action="{{ route('produksi.mobile.riwayat') }}" method="GET" class="prod-mob-filter">
        <input type="date" name="tanggal" value="{{ $tanggal }}" style="min-height: 40px; font-size: 0.82rem; border: 1px solid #cbd5e1; border-radius: 8px; padding: 0.3rem 0.5rem;">
        <input type="text" name="search" value="{{ $search }}" placeholder="Cari no / lini..." style="min-height: 40px; font-size: 0.82rem; border: 1px solid #cbd5e1; border-radius: 8px; padding: 0.3rem 0.5rem;">
        <button type="submit" style="min-height: 40px; background: #0f172a; color: #fff; border: none; border-radius: 8px; padding: 0 0.75rem; font-size: 0.8rem; font-weight: 700; cursor: pointer;">
            Cari
        </button>
    </form>

    {{-- Daftar Kartu Riwayat --}}
    <div style="display: flex; flex-direction: column; gap: 0.65rem;">
        @forelse($riwayatList as $item)
            @php
                $pabrik = in_array(strtoupper($item->lokasi_pabrik ?? 'MFI'), ['BMB', 'TIMUR', 'CV-BMB']) ? 'BMB' : 'MFI';
                $rawCreator = $item->created_by;
                $creatorName = (is_numeric($rawCreator) && isset($creatorMap[(int) $rawCreator]))
                    ? $creatorMap[(int) $rawCreator]
                    : ($rawCreator ?: 'Operator Produksi');
                $catatanItem = trim((string) preg_replace('/\[HPP[^\]]*\]/i', '', (string) ($item->catatan_txt ?? ($item->catatan ?? ''))));
            @endphp
            <div style="background: #fff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 0.9rem 0.95rem; box-shadow: 0 1px 3px rgba(15,23,42,0.03);">
                <div style="display: flex; justify-content: space-between; align-items: center; gap: 0.5rem; flex-wrap: wrap;">
                    <div style="display: flex; align-items: center; gap: 0.4rem;">
                        <strong style="color: #0f172a; font-size: 0.9rem;">{{ $item->produksi_no }}</strong>
                        <span style="font-size: 0.65rem; background: #f1f5f9; color: #334155; border: 1px solid #cbd5e1; padding: 0.05rem 0.35rem; border-radius: 4px; font-weight: 700;">{{ $pabrik }}</span>
                    </div>
                    @if($item->status_cd === 'PENDING_VERIF')
                        <span style="font-size: 0.68rem; background: #fffbeb; color: #b45309; border: 1px solid #fcd34d; padding: 0.1rem 0.45rem; border-radius: 4px; font-weight: 700;">Menunggu Gudang</span>
                    @elseif($item->status_cd === 'PARTIAL_VERIF')
                        <span style="font-size: 0.68rem; background: #eff6ff; color: #1d4ed8; border: 1px solid #93c5fd; padding: 0.1rem 0.45rem; border-radius: 4px; font-weight: 700;">Verif Sebagian</span>
                    @else
                        <span style="font-size: 0.68rem; background: #ecfdf5; color: #047857; border: 1px solid #a7f3d0; padding: 0.1rem 0.45rem; border-radius: 4px; font-weight: 700;">Terverifikasi</span>
                    @endif
                </div>

                <div style="font-size: 0.76rem; color: #475569; margin-top: 0.3rem; line-height: 1.45;">
                    <div>
                        {{ \Carbon\Carbon::parse($item->produksi_tgl)->format('d/m/Y') }}
                        &bull; Shift {{ $item->shift_cd ?: '-' }}
                        &bull; {{ $item->lini_produksi }}
                    </div>
                    <div style="color: #64748b;">
                        Gudang: <strong style="color: #334155;">{{ $item->gudang?->gudang_nm ?? '-' }}</strong>
                        @if($item->pemakaianBahan)
                            &bull; BPPB: <strong style="color: #334155;">{{ $item->pemakaianBahan->pakai_no }}</strong>
                        @endif
                    </div>
                </div>

                @if($item->outputs && $item->outputs->isNotEmpty())
                    <div style="margin-top: 0.55rem; padding-top: 0.5rem; border-top: 1px dashed #e2e8f0; display: flex; flex-direction: column; gap: 0.35rem;">
                        @foreach($item->outputs as $out)
                            @php
                                $sat = strtoupper(trim($out->satuan_cd ?: 'KG'));
                                $qtyH = (float) ($out->qty_hasil ?? 0);
                                $qtyK = (float) ($out->qty_kg ?? 0);
                                $isNonKg = $sat !== 'KG' && $qtyH > 0 && abs($qtyH - $qtyK) > 0.001;
                                $vSts = $out->verif_status ?? 'VERIFIED';
                            @endphp
                            <div style="font-size: 0.77rem; color: #334155;">
                                <div style="display: flex; justify-content: space-between; align-items: baseline; gap: 0.4rem;">
                                    <span style="font-weight: 600;">{{ $out->barang?->barang_nm ?? '-' }}</span>
                                    <strong style="color: #0f172a; white-space: nowrap;">
                                        @if($isNonKg)
                                            {{ number_format($qtyH, 0, ',', '.') }} {{ $sat }} ({{ number_format($qtyK, 2, ',', '.') }} kg)
                                        @else
                                            {{ number_format($qtyK, 2, ',', '.') }} kg
                                        @endif
                                    </strong>
                                </div>
                                @if($vSts === 'REVISI')
                                    <div style="font-size: 0.68rem; color: #b91c1c;">Perlu Cek Ulang{{ $out->verif_catatan ? ': "' . $out->verif_catatan . '"' : '' }}</div>
                                @elseif($vSts === 'VERIFIED' && (abs((float) ($out->selisih_qty ?? 0)) > 0.0001 || !empty($out->verif_catatan)))
                                    <div style="font-size: 0.68rem; color: #475569;">
                                        @if(abs((float) ($out->selisih_qty ?? 0)) > 0.0001)
                                            Terima gudang: <strong>{{ number_format((float) $out->qty_terima_gudang, 2, ',', '.') }}</strong>
                                            (selisih {{ (float) $out->selisih_qty > 0 ? '+' : '' }}{{ number_format((float) $out->selisih_qty, 2, ',', '.') }})
                                        @endif
                                        @if(!empty($out->verif_catatan))
                                            <div style="color: #64748b; font-style: italic;">"{{ $out->verif_catatan }}"</div>
                                        @endif
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endif

                @if($catatanItem !== '')
                    <div style="margin-top: 0.45rem; padding: 0.35rem 0.55rem; background: #f8fafc; border-radius: 6px; font-size: 0.72rem; color: #475569;">
                        <strong>Catatan:</strong> {{ $catatanItem }}
                    </div>
                @endif

                <div style="margin-top: 0.55rem; padding-top: 0.45rem; border-top: 1px solid #f1f5f9; display: flex; justify-content: space-between; align-items: center; font-size: 0.7rem; color: #64748b; flex-wrap: wrap; gap: 0.3rem;">
                    <span>Dicatat oleh: <strong style="color: #334155;">{{ $creatorName }}</strong></span>
                    @if($item->created_at)
                        <span>{{ \Carbon\Carbon::parse($item->created_at)->format('d/m/Y H:i') }}</span>
                    @endif
                </div>
            </div>
        @empty
            <div style="background: #fff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 2rem 1rem; text-align: center; color: #94a3b8; font-size: 0.85rem;">
                Belum ada riwayat input produksi.
            </div>
        @endforelse
    </div>

    @if($riwayatList->hasPages())
        <div style="margin-top: 1rem; display: flex; justify-content: space-between; align-items: center; gap: 0.5rem; background: #fff; border: 1px solid #e2e8f0; border-radius: 10px; padding: 0.6rem 0.75rem;">
            @if($riwayatList->onFirstPage())
                <span style="padding: 0.45rem 0.85rem; border-radius: 8px; background: #f8fafc; color: #94a3b8; font-size: 0.8rem; font-weight: 700; border: 1px solid #e2e8f0;">&lsaquo; Prev</span>
            @else
                <a href="{{ $riwayatList->previousPageUrl() }}" style="padding: 0.45rem 0.85rem; border-radius: 8px; background: #fff; color: #0f172a; font-size: 0.8rem; font-weight: 700; border: 1px solid #cbd5e1; text-decoration: none;">&lsaquo; Prev</a>
            @endif

            <span style="font-size: 0.78rem; color: #475569; font-weight: 600;">
                Hal {{ $riwayatList->currentPage() }} / {{ $riwayatList->lastPage() }}
            </span>

            @if($riwayatList->hasMorePages())
                <a href="{{ $riwayatList->nextPageUrl() }}" style="padding: 0.45rem 0.85rem; border-radius: 8px; background: #0f172a; color: #fff; font-size: 0.8rem; font-weight: 700; text-decoration: none;">Next &rsaquo;</a>
            @else
                <span style="padding: 0.45rem 0.85rem; border-radius: 8px; background: #f8fafc; color: #94a3b8; font-size: 0.8rem; font-weight: 700; border: 1px solid #e2e8f0;">Next &rsaquo;</span>
            @endif
        </div>
    @endif
</div>
@endsection
