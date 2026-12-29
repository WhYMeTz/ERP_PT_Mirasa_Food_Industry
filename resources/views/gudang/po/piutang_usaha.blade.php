{{-- Layout Portal Pimpinan (executive.blade.php) --}}
@extends(collect(['layouts.executive', 'approval.layouts.executive', 'layouts.approval.executive', 'approval.executive'])
    ->first(fn ($v) => view()->exists($v), 'layouts.executive'))

@section('title', 'Piutang Usaha')

@section('content')
<style>
    .pu h1 { font-size: 1.6rem; font-weight: 800; margin: 0; }
    .pu-sub { color: #64748b; font-size: .8rem; margin-bottom: 1rem; }
    .pu-tabs { display: inline-flex; gap: 4px; background: #f1f5f9; padding: 4px; border-radius: 12px; margin-bottom: 1rem; }
    .pu-tabs a { padding: .5rem 1rem; border-radius: 9px; font-weight: 700; font-size: .85rem; color: #475569; text-decoration: none; }
    .pu-tabs a.on { background: #18181b; color: #fff; }
    .pu-card { background: #fff; border: 1px solid #e2e8f0; border-radius: 16px; padding: 1rem 1.25rem; margin-bottom: .75rem; }
    .pu-card summary { display: flex; justify-content: space-between; gap: 1rem; flex-wrap: wrap; cursor: pointer; }
    .pu-nama { font-weight: 700; }
    .pu-info { color: #64748b; font-size: .775rem; }
    .pu-nilai { font-weight: 800; font-size: 1.1rem; text-align: right; }
    .pu-wrap { overflow-x: auto; margin-top: .75rem; }
    .pu-card table { width: 100%; border-collapse: collapse; font-size: .8rem; }
    .pu-card th, .pu-card td { padding: .5rem; border-bottom: 1px solid #f1f5f9; text-align: left; white-space: nowrap; }
    .pu-card .r { text-align: right; }
    .pu-merah { color: #b91c1c; font-weight: 700; }
    .pu-hijau { color: #15803d; font-weight: 700; }
</style>

<div class="pu">
    <h1>Piutang Usaha</h1>
    <div class="pu-sub">
        Total piutang belum dibayar: <strong>Rp {{ number_format($totalSisa, 0, ',', '.') }}</strong>
    </div>

    <div class="pu-tabs">
        <a href="{{ route('gudang.po.approval_center.piutang') }}" class="{{ $status === 'LUNAS' ? 'on' : '' }}">
            Sudah Lunas ({{ $jmlLunas }})
        </a>
        <a href="{{ route('gudang.po.approval_center.piutang', ['status' => 'BELUM']) }}" class="{{ $status === 'BELUM' ? 'on' : '' }}">
            Belum Bayar ({{ $jmlBelum }})
        </a>
    </div>

    @forelse ($daftar as $c)
        <details class="pu-card">
            <summary>
                <div>
                    <div class="pu-nama">{{ $c->nama }}</div>
                    <div class="pu-info">
                        {{ $c->fakturs->count() }} faktur &middot; sudah dibayar Rp {{ number_format($c->total_dibayar, 0, ',', '.') }}
                        @if ($c->jumlah_telat > 0)
                            &middot; <span class="pu-merah">{{ $c->jumlah_telat }} faktur lewat jatuh tempo</span>
                        @endif
                    </div>
                </div>
                <div class="pu-nilai">
                    @if ($c->sisa > 0)
                        <div class="pu-merah">Rp {{ number_format($c->sisa, 0, ',', '.') }}</div>
                        <div class="pu-info">sisa piutang</div>
                    @else
                        <div class="pu-hijau">Lunas</div>
                    @endif
                </div>
            </summary>

            <div class="pu-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Faktur</th>
                            <th>Jatuh Tempo</th>
                            <th class="r">Tagihan</th>
                            <th class="r">Dibayar</th>
                            <th class="r">Sisa</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($c->fakturs as $f)
                            <tr>
                                <td>{{ $f->faktur_no }}</td>
                                <td>{{ $f->tgl_jatuh_tempo?->format('d M Y') ?? '-' }}</td>
                                <td class="r">Rp {{ number_format($f->total_tagihan, 0, ',', '.') }}</td>
                                <td class="r">Rp {{ number_format($f->total_dibayar, 0, ',', '.') }}</td>
                                <td class="r">Rp {{ number_format($f->sisa_piutang, 0, ',', '.') }}</td>
                                <td>
                                    @if ((float) $f->sisa_piutang <= 0 || $f->status_pembayaran === 'LUNAS')
                                        <span class="pu-hijau">Lunas</span>
                                    @elseif ((float) $f->total_dibayar > 0)
                                        Dicicil
                                    @else
                                        <span class="pu-merah">Belum bayar</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </details>
    @empty
        <div class="pu-card">Tidak ada data.</div>
    @endforelse
</div>
@endsection
