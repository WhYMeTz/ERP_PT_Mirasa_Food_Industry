{{-- resources/views/manajemen/payroll_harian/_alokasi.blade.php --}}
@php
    $karyawan = $rows->unique('id_absen')->sortBy('nama');
    $alokasi  = \App\Models\Manajemen\TrxAlokasiKelompok::whereDate('tanggal', $tanggal)->orderBy('jam_mulai')->get()->groupBy('id_absen');
    $namaId   = \App\Models\Manajemen\TrxAbsensiKaryawan::whereDate('tanggal', $tanggal)
        ->whereIn('id_absen', $alokasi->keys())->pluck('nama', 'id_absen');
    $dipilih  = array_map('strval', (array) old('id_absen', []));
    $barisJam = array_keys((array) old('seg', [])) ?: range(0, 3);
    $buka     = $errors->any() || session('success') || session('error');
@endphp

<style>
    .fp-card.ak { padding:18px 22px; }
    .ak-alat { display:flex; gap:8px; margin:8px 0; flex-wrap:wrap; }
    .ak-daftar { max-height:220px; overflow-y:auto; border:1px solid #e2e8f0; border-radius:8px; padding:6px 0; }
    .ak-orang { display:flex; gap:10px; align-items:center; padding:5px 12px; cursor:pointer; }
    .ak-orang:hover { background:#f8fafc; }
    .ak-orang[hidden] { display:none; }
    .ak-orang small { color:#94a3b8; }
    .ak summary { cursor:pointer; display:flex; justify-content:space-between; align-items:center; gap:12px; flex-wrap:wrap; }
    .ak h3 { margin:0 0 2px; }
    .ak-toggle { font-size:13px; font-weight:600; color:#0284c7; }
    .ak[open] .ak-buka, .ak:not([open]) .ak-tutup { display:none; }
    .ak-body { border-top:1px solid #e2e8f0; margin-top:14px; padding-top:14px; }
    .ak-form { max-width:760px; }
    .ak-label { display:block; font-size:13px; font-weight:600; margin-bottom:4px; }
    .ak-form .fp-input { width:100%; min-width:0; box-sizing:border-box; }
    .ak-grid { display:grid; grid-template-columns:28px 1fr 1fr 2fr 36px; gap:8px; align-items:center; margin-top:8px; }
    .ak-head { margin-top:16px; font-size:12px; font-weight:600; color:#64748b; }
    .ak-hapus { height:36px; border:1px solid #e2e8f0; border-radius:8px; background:#fff; color:#dc2626; font-size:18px; cursor:pointer; }
    .ak-hapus:hover { background:#fef2f2; }
    .ak-no { font-size:13px; color:#94a3b8; text-align:center; }
    .ak-aksi { display:flex; justify-content:flex-end; margin-top:14px; }
    .ak-saved { margin-top:18px; border:1px solid #e2e8f0; border-radius:10px; }
    .ak-item { display:flex; gap:12px; align-items:center; flex-wrap:wrap; padding:10px 14px; margin:0; }
    .ak-item + .ak-item { border-top:1px solid #e2e8f0; }
    .ak-nama { font-weight:600; min-width:180px; }
    .ak-chips { display:flex; gap:6px; flex-wrap:wrap; flex:1; }
    .ak-chip { font-size:12px; background:#f1f5f9; border-radius:6px; padding:4px 8px; }
    @media (max-width:640px) {
        .ak-grid { grid-template-columns:28px 1fr 1fr 36px; }
        .ak-grid > :nth-child(4) { grid-column:2 / 4; }
    }
</style>

<details class="fp-card ak no-print" @if ($buka) open @endif>
    <summary>
        <div>
            <h3>Pecah kelompok kerja</h3>
            <span class="fp-muted">
                Membagi biaya untuk HPP, gaji karyawan tidak berubah.
                @if ($alokasi->isNotEmpty()) {{ $alokasi->count() }} karyawan sudah dipecah. @endif
            </span>
        </div>
        <span class="ak-toggle"><span class="ak-buka">Buka</span><span class="ak-tutup">Tutup</span></span>
    </summary>

    <div class="ak-body">
        @foreach (['success', 'error'] as $jenis)
            @if (session($jenis))
                <div class="fp-alert {{ $jenis === 'error' ? 'fp-alert-warn' : '' }}">{{ session($jenis) }}</div>
            @endif
        @endforeach
        @if ($errors->any())
            <div class="fp-alert fp-alert-warn">{{ $errors->first() }}</div>
        @endif

        <form method="POST" action="{{ route('manajemen.payroll_harian.alokasi.simpan') }}" class="ak-form">
            @csrf
            <input type="hidden" name="tanggal" value="{{ $tanggal }}">

            <label class="ak-label" for="ak-cari">Karyawan (<span id="ak-jumlah">0</span> dipilih)</label>
            <input type="search" id="ak-cari" class="fp-input" placeholder="Cari nama atau ID karyawan..." autocomplete="off">
            <div class="ak-alat">
                <button type="button" class="fp-btn fp-btn-soft" id="ak-semua">Pilih semua yang tampil</button>
                <button type="button" class="fp-btn fp-btn-soft" id="ak-kosong">Kosongkan</button>
            </div>
            <div class="ak-daftar">
                @foreach ($karyawan as $k)
                    <label class="ak-orang">
                        <input type="checkbox" name="id_absen[]" value="{{ $k['id_absen'] }}" @checked(in_array((string) $k['id_absen'], $dipilih, true))>
                        <span>{{ $k['nama'] }}</span>
                        <small>{{ $k['nik'] ?? $k['id_absen'] }}</small>
                    </label>
                @endforeach
            </div>

            <div class="ak-grid ak-head">
                <span></span><span>Jam mulai</span><span>Jam selesai</span><span>Kelompok kerja</span><span></span>
            </div>
            <div id="ak-baris">
            @foreach ($barisJam as $i)
                <div class="ak-grid">
                    <span class="ak-no">{{ $loop->iteration }}</span>
                    <input type="time" name="seg[{{ $i }}][mulai]" value="{{ old("seg.$i.mulai") }}" class="fp-input" aria-label="Jam mulai baris {{ $i + 1 }}">
                    <input type="time" name="seg[{{ $i }}][selesai]" value="{{ old("seg.$i.selesai") }}" class="fp-input" aria-label="Jam selesai baris {{ $i + 1 }}">
                    <select name="seg[{{ $i }}][kelompok]" class="fp-input" aria-label="Kelompok baris {{ $i + 1 }}">
                        <option value="">Pilih kelompok</option>
                        @foreach (\App\Models\Manajemen\TrxAlokasiKelompok::KELOMPOK as $kel)
                            <option @selected(old("seg.$i.kelompok") === $kel)>{{ $kel }}</option>
                        @endforeach
                    </select>
                    <button type="button" class="ak-hapus" title="Hapus baris" aria-label="Hapus baris">&times;</button>
                </div>
            @endforeach
            </div>
            <button type="button" class="fp-btn fp-btn-soft" id="ak-tambah" style="margin-top:10px">+ Tambah jam</button>

            <template id="ak-contoh">
                <div class="ak-grid">
                    <span class="ak-no">__NO__</span>
                    <input type="time" name="seg[__I__][mulai]" class="fp-input" aria-label="Jam mulai baris __NO__">
                    <input type="time" name="seg[__I__][selesai]" class="fp-input" aria-label="Jam selesai baris __NO__">
                    <select name="seg[__I__][kelompok]" class="fp-input" aria-label="Kelompok baris __NO__">
                        <option value="">Pilih kelompok</option>
                        @foreach (\App\Models\Manajemen\TrxAlokasiKelompok::KELOMPOK as $kel)
                            <option>{{ $kel }}</option>
                        @endforeach
                    </select>
                    <button type="button" class="ak-hapus" title="Hapus baris" aria-label="Hapus baris">&times;</button>
                </div>
            </template>

            <div class="ak-aksi">
                <span class="fp-muted" style="margin-right:auto; align-self:center">Jam istirahat jangan dimasukkan.</span>
                <button type="submit" class="fp-btn fp-btn-primary">Simpan pembagian</button>
            </div>
        </form>

        @if ($alokasi->isNotEmpty())
            <div class="ak-saved">
                @foreach ($alokasi as $id => $seg)
                    <form method="POST" action="{{ route('manajemen.payroll_harian.alokasi.hapus') }}" class="ak-item"
                          onsubmit="return confirm('Hapus pembagian ini?')">
                        @csrf @method('DELETE')
                        <input type="hidden" name="tanggal" value="{{ $tanggal }}">
                        <input type="hidden" name="id_absen" value="{{ $id }}">
                        <span class="ak-nama">{{ $namaId[$id] ?? $id }}</span>
                        <span class="ak-chips">
                            @foreach ($seg as $s)
                                <span class="ak-chip">{{ substr($s->jam_mulai, 0, 5) }}-{{ substr($s->jam_selesai, 0, 5) }} <b>{{ $s->kelompok }}</b></span>
                            @endforeach
                        </span>
                        <button type="submit" class="fp-btn fp-btn-soft">Hapus</button>
                    </form>
                @endforeach
            </div>
        @endif
    </div>
</details>

<script>
(function () {
    const orang  = Array.from(document.querySelectorAll('.ak-orang'));
    const jumlah = document.getElementById('ak-jumlah');
    const hitung = () => jumlah.textContent = orang.filter(o => o.querySelector('input').checked).length;

    document.getElementById('ak-cari').addEventListener('input', function () {
        const q = this.value.trim().toLowerCase();
        orang.forEach(o => o.hidden = !o.textContent.toLowerCase().includes(q));
    });
    // Enter di kotak cari jangan sampai menyimpan form
    document.getElementById('ak-cari').addEventListener('keydown', e => { if (e.key === 'Enter') e.preventDefault(); });

    document.getElementById('ak-semua').addEventListener('click', () => {
        orang.filter(o => !o.hidden).forEach(o => o.querySelector('input').checked = true);
        hitung();
    });
    document.getElementById('ak-kosong').addEventListener('click', () => {
        orang.forEach(o => o.querySelector('input').checked = false);
        hitung();
    });
    orang.forEach(o => o.querySelector('input').addEventListener('change', hitung));

    const baris = document.getElementById('ak-baris');
    let indeks = {{ max($barisJam) + 1 }};
    document.getElementById('ak-tambah').addEventListener('click', () => {
        const html = document.getElementById('ak-contoh').innerHTML
            .replaceAll('__I__', indeks++)
            .replaceAll('__NO__', baris.children.length + 1);
        baris.insertAdjacentHTML('beforeend', html);
    });

    // hapus baris jam; kalau tinggal satu, isinya saja yang dikosongkan
    baris.addEventListener('click', e => {
        const tombol = e.target.closest('.ak-hapus');
        if (!tombol) return;
        const row = tombol.closest('.ak-grid');
        if (baris.children.length === 1) {
            row.querySelectorAll('input, select').forEach(el => el.value = '');
            return;
        }
        row.remove();
        Array.from(baris.children).forEach((r, i) => r.querySelector('.ak-no').textContent = i + 1);
    });

    hitung();
})();
</script>
