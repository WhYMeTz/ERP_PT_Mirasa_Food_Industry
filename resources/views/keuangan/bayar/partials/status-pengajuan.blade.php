{{-- Lokasi: resources/views/keuangan/bayar/partials/status-pengajuan.blade.php --}}
@php
    $pengajuanMenungguCount = (int) ($countMenunggu ?? \App\Models\Keuangan\DatPengajuanBayarHutang::where('status', 'MENUNGGU')->count());
    $pengajuanMenungguTotal = (float) \App\Models\Keuangan\DatPengajuanBayarHutang::where('status', 'MENUNGGU')->sum('total_bayar');
    $pengajuanDitolakCount  = (int) ($countDitolak ?? \App\Models\Keuangan\DatPengajuanBayarHutang::where('status', 'DITOLAK')->count());
    $pengajuanTerbaru = \App\Models\Keuangan\DatPengajuanBayarHutang::with('pengaju')
        ->whereIn('status', ['MENUNGGU', 'DITOLAK'])
        ->orderByDesc('pengajuan_id')
        ->limit(5)
        ->get();
@endphp

@if ($pengajuanTerbaru->isNotEmpty())
    <details class="bkk-pengajuan-strip">
        <summary class="bkk-pengajuan-summary">
            <div class="bkk-pengajuan-summary-left">
                <span class="bkk-pengajuan-title">Status Pengajuan Pembayaran</span>
                @if ($pengajuanMenungguCount > 0)
                    <span class="bkk-pengajuan-pill pill-pending">
                        {{ $pengajuanMenungguCount }} menunggu approval (Rp {{ number_format($pengajuanMenungguTotal, 0, ',', '.') }})
                    </span>
                @endif
                @if ($pengajuanDitolakCount > 0)
                    <span class="bkk-pengajuan-pill pill-rejected">
                        {{ $pengajuanDitolakCount }} ditolak
                    </span>
                @endif
            </div>
            <div class="bkk-pengajuan-summary-right">
                <a href="{{ route('keuangan.bayar.index', ['tab' => 'riwayat', 'status_cd' => 'MENUNGGU']) }}"
                   class="bkk-pengajuan-link"
                   onclick="event.stopPropagation();">
                    Lihat di Riwayat
                </a>
                <span class="bkk-pengajuan-toggle-hint">Rincian ({{ $pengajuanTerbaru->count() }} terbaru)</span>
            </div>
        </summary>
        <div class="bkk-pengajuan-list">
            @foreach ($pengajuanTerbaru as $p)
                <div class="bkk-pengajuan-row">
                    <span>
                        {{ $p->created_at->format('d M H:i') }} &middot;
                        {{ $p->pengaju?->name ?? '-' }} &middot;
                        <strong>Rp {{ number_format($p->total_bayar, 0, ',', '.') }}</strong>
                    </span>
                    <span class="bkk-pengajuan-status {{ $p->status === 'DITOLAK' ? 'is-rejected' : 'is-pending' }}">
                        {{ $p->status === 'DITOLAK' ? ('Ditolak: ' . ($p->alasan_tolak ?: '-')) : 'Menunggu persetujuan' }}
                    </span>
                </div>
            @endforeach
        </div>
    </details>
@endif
