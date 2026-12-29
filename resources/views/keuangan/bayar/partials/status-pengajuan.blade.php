{{-- Lokasi: resources/views/keuangan/bayar/partials/status-pengajuan.blade.php --}}
@php
    $pengajuanTerbaru = \App\Models\Keuangan\DatPengajuanBayarHutang::with('pengaju')
        ->orderByDesc('pengajuan_id')->limit(5)->get();
@endphp

@if ($pengajuanTerbaru->isNotEmpty())
    <div style="background:#fff;border:1px solid #e2e8f0;border-radius:12px;padding:12px 16px;margin-bottom:16px;font-size:.82rem">
        <strong>Status Pengajuan Pembayaran</strong>
        @foreach ($pengajuanTerbaru as $p)
            <div style="display:flex;justify-content:space-between;gap:12px;padding:6px 0;border-top:1px solid #f1f5f9">
                <span>{{ $p->created_at->format('d M H:i') }} &middot; {{ $p->pengaju?->name ?? '-' }} &middot; Rp {{ number_format($p->total_bayar, 0, ',', '.') }}</span>
                <span style="font-weight:700;color:{{ $p->status === 'DISETUJUI' ? '#166534' : ($p->status === 'DITOLAK' ? '#b91c1c' : '#92400e') }}">
                    {{ ['MENUNGGU' => 'Menunggu persetujuan', 'DISETUJUI' => 'Disetujui', 'DITOLAK' => 'Ditolak: ' . $p->alasan_tolak][$p->status] ?? $p->status }}
                </span>
            </div>
        @endforeach
    </div>
@endif
