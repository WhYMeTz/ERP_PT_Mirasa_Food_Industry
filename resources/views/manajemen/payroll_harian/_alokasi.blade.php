{{-- resources/views/manajemen/payroll_harian/_alokasi.blade.php --}}
@php
    $karyawan = $rows->unique('id_absen')->sortBy('nama');
    $alokasi  = \App\Models\Manajemen\TrxAlokasiKelompok::whereDate('tanggal', $tanggal)->orderBy('jam_mulai')->get()->groupBy('id_absen');
    $namaId   = $karyawan->pluck('nama', 'id_absen');
@endphp

<div class="fp-card no-print">
    <h3 style="margin:0 0 4px">Pecah kelompok kerja</h3>
    <p class="fp-muted" style="margin:0 0 10px">Hanya membagi biaya untuk HPP, gaji karyawan tidak berubah. Jam istirahat jangan dimasukkan.</p>

    @foreach (['success', 'error'] as $jenis)
        @if (session($jenis))
            <div class="fp-alert {{ $jenis === 'error' ? 'fp-alert-warn' : '' }}">{{ session($jenis) }}</div>
        @endif
    @endforeach
    @if ($errors->any())
        <div class="fp-alert fp-alert-warn">{{ $errors->first() }}</div>
    @endif

    <form method="POST" action="{{ route('manajemen.payroll_harian.alokasi.simpan') }}">
        @csrf
        <input type="hidden" name="tanggal" value="{{ $tanggal }}">
        <select name="id_absen" class="fp-input" required>
            <option value="">-- Pilih karyawan --</option>
            @foreach ($karyawan as $k)
                <option value="{{ $k['id_absen'] }}" @selected(old('id_absen') == $k['id_absen'])>{{ $k['nama'] }}</option>
            @endforeach
        </select>

        @for ($i = 0; $i < 4; $i++)
            <div style="display:flex; gap:8px; margin-top:8px; flex-wrap:wrap; align-items:center">
                <input type="time" name="seg[{{ $i }}][mulai]" value="{{ old("seg.$i.mulai") }}" class="fp-input" aria-label="Jam mulai">
                <span>s/d</span>
                <input type="time" name="seg[{{ $i }}][selesai]" value="{{ old("seg.$i.selesai") }}" class="fp-input" aria-label="Jam selesai">
                <select name="seg[{{ $i }}][kelompok]" class="fp-input" aria-label="Kelompok">
                    <option value="">-- Kelompok --</option>
                    @foreach (\App\Models\Manajemen\TrxAlokasiKelompok::KELOMPOK as $kel)
                        <option @selected(old("seg.$i.kelompok") === $kel)>{{ $kel }}</option>
                    @endforeach
                </select>
            </div>
        @endfor

        <button type="submit" class="fp-btn fp-btn-primary" style="margin-top:10px">Simpan pembagian</button>
    </form>

    @foreach ($alokasi as $id => $seg)
        <form method="POST" action="{{ route('manajemen.payroll_harian.alokasi.hapus') }}" style="margin-top:10px">
            @csrf @method('DELETE')
            <input type="hidden" name="tanggal" value="{{ $tanggal }}">
            <input type="hidden" name="id_absen" value="{{ $id }}">
            <b>{{ $namaId[$id] ?? $id }}</b>:
            {{ $seg->map(fn ($s) => substr($s->jam_mulai, 0, 5) . '-' . substr($s->jam_selesai, 0, 5) . ' ' . $s->kelompok)->implode(', ') }}
            <button type="submit" class="fp-btn fp-btn-soft">Hapus</button>
        </form>
    @endforeach
</div>
