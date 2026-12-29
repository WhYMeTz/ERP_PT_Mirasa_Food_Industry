{{-- Lokasi: resources/views/approval/bayar.blade.php --}}
@extends('layouts.executive')

@section('title', 'Persetujuan Pembayaran - Portal Eksekutif')

@push('styles')
<style>
    .pb { padding: 1.5rem; color: #18181b; font-size: .84rem; }
    .pb h1 { margin: 0; font-size: 1.6rem; font-weight: 800; }
    .pb-muted { color: #71717a; font-size: .76rem; }
    .pb-tabs { display: inline-flex; gap: .25rem; background: #f4f4f5; padding: 4px; border-radius: 12px; margin: 1.1rem 0; }
    .pb-tabs a { padding: .5rem .9rem; border-radius: 9px; font-weight: 700; color: #52525b; text-decoration: none; }
    .pb-tabs a.active { background: #18181b; color: #fff; }
    .pb-card { background: #fff; border: 1px solid #e4e4e7; border-radius: 16px; padding: 1.1rem 1.25rem; margin-bottom: 1rem; }
    .pb-head { display: flex; justify-content: space-between; gap: 1rem; flex-wrap: wrap; }
    .pb-total { font-size: 1.35rem; font-weight: 800; text-align: right; }
    .pb table { width: 100%; border-collapse: collapse; margin: .8rem 0; }
    .pb th, .pb td { padding: .45rem .5rem; border-bottom: 1px solid #f4f4f5; text-align: left; }
    .pb .num { text-align: right; white-space: nowrap; }
    .pb-act { display: flex; gap: .6rem; justify-content: flex-end; flex-wrap: wrap; }
    .pb-act form { display: flex; gap: .4rem; }
    .pb input { border: 1px solid #e4e4e7; border-radius: 10px; padding: .5rem .7rem; font: inherit; }
    .pb button { border: 0; border-radius: 10px; padding: .55rem 1rem; font: inherit; font-weight: 700; cursor: pointer; }
    .pb-yes { background: #18181b; color: #fff; }
    .pb-no { background: #fee2e2; color: #b91c1c; }
    .pb-msg { padding: .7rem 1rem; border-radius: 10px; margin-top: .8rem; }
</style>
@endpush

@section('content')
<div class="pb">
    <h1>Persetujuan Pembayaran</h1>
    <div class="pb-muted">Pembayaran supplier baru dicatat setelah disetujui</div>

    @if (session('success'))
        <div class="pb-msg" style="background:#dcfce7;color:#166534">{{ session('success') }}</div>
    @endif
    @if (session('error') || $errors->any())
        <div class="pb-msg" style="background:#fee2e2;color:#b91c1c">{{ session('error') ?: $errors->first() }}</div>
    @endif

    <div class="pb-tabs">
        @foreach (['MENUNGGU' => 'Menunggu', 'DISETUJUI' => 'Disetujui', 'DITOLAK' => 'Ditolak'] as $key => $label)
            <a href="{{ route('gudang.po.approval_center.hutang_bayar', ['status' => $key]) }}"
               class="{{ $tab === $key ? 'active' : '' }}">{{ $label }} ({{ $jumlah[$key] ?? 0 }})</a>
        @endforeach
    </div>

    @forelse ($list as $p)
        <div class="pb-card">
            <div class="pb-head">
                <div>
                    <strong>Diajukan oleh {{ $p->pengaju?->name ?? '-' }}</strong>
                    <div class="pb-muted">
                        {{ $p->created_at->format('d M Y H:i') }} &middot; Rencana bayar {{ $p->tgl_bayar->format('d M Y') }}
                        &middot; {{ $p->payload['metode_bayar'] ?? '-' }}
                    </div>
                    <div class="pb-muted">
                        Sumber: {{ $p->kasBank?->nama_akun ?? '-' }}
                        (saldo Rp {{ number_format((float) ($p->kasBank?->saldo_berjalan ?? 0), 0, ',', '.') }})
                    </div>
                    @if (!empty($p->payload['catatan']))
                        <div class="pb-muted">Catatan: {{ $p->payload['catatan'] }}</div>
                    @endif
                </div>
                <div class="pb-total">Rp {{ number_format($p->total_bayar, 0, ',', '.') }}</div>
            </div>

            <table>
                <thead>
                    <tr><th>Supplier</th><th>Faktur</th><th>Jatuh Tempo</th><th class="num">Sisa Hutang</th><th class="num">Diajukan</th></tr>
                </thead>
                <tbody>
                    @foreach ($p->payload['allocations'] ?? [] as $a)
                        @php $h = $hutang[$a['hutang_id']] ?? null; @endphp
                        <tr>
                            <td>{{ $h?->supplier?->supplier_nm ?? '-' }}</td>
                            <td>{{ $h?->hutang_no ?? '-' }}</td>
                            <td>{{ $h?->tgl_jatuh_tempo?->format('d M Y') ?? '-' }}</td>
                            <td class="num">Rp {{ number_format((float) ($h?->sisa_hutang ?? 0), 0, ',', '.') }}</td>
                            <td class="num">Rp {{ number_format((float) $a['nominal_bayar'], 0, ',', '.') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            @if ($p->status === 'MENUNGGU')
                <div class="pb-act">
                    <form method="POST" action="{{ route('gudang.po.approval_center.hutang_bayar.tolak', $p->pengajuan_id) }}">
                        @csrf
                        <input type="text" name="alasan" placeholder="Alasan penolakan" maxlength="255" required>
                        <button type="submit" class="pb-no">Tolak</button>
                    </form>
                    <form method="POST" action="{{ route('gudang.po.approval_center.hutang_bayar.setujui', $p->pengajuan_id) }}"
                          onsubmit="if (!confirm('Setujui pembayaran ini?')) return false; this.querySelector('button').disabled = true;">
                        @csrf
                        <button type="submit" class="pb-yes">Setujui</button>
                    </form>
                </div>
            @else
                <div class="pb-muted">
                    {{ $p->status === 'DISETUJUI' ? 'Disetujui' : 'Ditolak' }} oleh {{ $p->pemroses?->name ?? '-' }},
                    {{ $p->diproses_pada?->format('d M Y H:i') }}
                    @if ($p->alasan_tolak) &middot; Alasan: {{ $p->alasan_tolak }} @endif
                </div>
            @endif
        </div>
    @empty
        <div class="pb-card pb-muted">Tidak ada pengajuan.</div>
    @endforelse

    {{ $list->links() }}
</div>
@endsection
