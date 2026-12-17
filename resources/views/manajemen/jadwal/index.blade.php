@extends('layouts.app')

@section('title', 'Jadwal Karyawan - ERP PT Mirasa')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/manajemen/fingerprint/fingerprint-index.css') }}">
    <style>
        .fp-btn-emerald { background: #10b981; border-color: #10b981; color: #fff; }
        .fp-btn-emerald:hover { background: #059669; border-color: #059669; color: #fff; }
        .fp-btn-emerald:disabled { opacity: .6; cursor: not-allowed; }
        .fp-btn-orange { background: #ffedd5; border-color: #fdba74; color: #c2410c; }
        .fp-btn-orange:hover { background: #fed7aa; border-color: #fb923c; color: #9a3412; }
        .fp-btn-teal { background: #ccfbf1; border-color: #5eead4; color: #0f766e; }
        .fp-btn-teal:hover { background: #99f6e4; border-color: #2dd4bf; color: #115e59; }
        .fp-filter select[name="shift"] { max-width: 270px; }
        .fp-shiftpanel { display:none; margin-top:12px; grid-template-columns:repeat(auto-fill, minmax(235px, 1fr)); gap:10px; }
        .fp-shiftpanel.open { display:grid; }
        .fp-shift-card { text-align:left; background:#fff; border:1px solid #e2e8f0; border-radius:10px; padding:10px 12px; cursor:pointer; font:inherit; color:inherit; transition:border-color .15s, box-shadow .15s, background .15s; }
        .fp-shift-card:hover { border-color:#fdba74; box-shadow:0 3px 10px rgba(194,65,12,.10); }
        .fp-shift-card.on { border-color:#ea580c; background:#fff7ed; box-shadow:0 0 0 2px rgba(234,88,12,.18); }
        .fp-shift-card.off { opacity:.55; }
        .fp-shift-top { display:flex; align-items:center; gap:8px; margin-bottom:4px; }
        .fp-shift-kode { display:inline-flex; min-width:26px; height:26px; padding:0 6px; align-items:center; justify-content:center; border-radius:7px; background:#ffedd5; color:#c2410c; font-weight:800; }
        .fp-shift-jam { font-family:ui-monospace,Consolas,monospace; font-weight:700; font-size:.9rem; color:#0f172a; }
        .fp-shift-hari { font-size:.82rem; font-weight:600; color:#334155; }
        .fp-shift-meta { font-size:.76rem; color:#64748b; margin-top:2px; }
    </style>
@endpush

@section('content')
<div class="fp-head">
    @if (request('from') === 'absensi')
        <div class="fp-info" style="margin-bottom:16px">
            Dibuka dari <b>Absensi Karyawan</b> untuk memeriksa ID <b>{{ request('q') }}</b>.
            Setelah diperbaiki, <a href="{{ route('manajemen.absensi.index') }}"><b>kembali ke Absensi</b></a>
            lalu klik <b>Hitung / Hitung Ulang</b>.
        </div>
    @endif
    <div>
        <h1 class="fp-title">Jadwal Karyawan</h1>
        <p class="fp-sub">Kelompok kerja, kode shift, dan istirahat per karyawan per tanggal.</p>
    </div>
    <div style="display:flex; gap:10px; flex-wrap:wrap">
        <a href="{{ url('manajemen/kode-shift') }}" class="fp-btn fp-btn-orange">
            <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            Input Kode Shift
        </a>
        <button type="button" class="fp-btn fp-btn-teal" onclick="fpOpenAuto()">
            <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
            Jadwal dari Finger Print
        </button>
        <a href="{{ route('manajemen.jadwal.export', array_merge(request()->only(['q', 'kelompok', 'shift']), ['dari' => $dari, 'sampai' => $sampai])) }}"
           class="fp-btn fp-btn-soft" title="Export sesuai filter yang sedang tampil (semua halaman)">
            <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1M8 12l4 4m0 0l4-4m-4 4V4"/></svg>
            Export Excel
        </a>
        <button type="button" class="fp-btn fp-btn-primary" onclick="fpOpenModal()">
            <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1M16 8l-4-4m0 0L8 8m4-4v12"/></svg>
            Impor Jadwal
        </button>
        <button type="button" class="fp-btn fp-btn-emerald" onclick="fpOpenAdd()">
            <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
            Tambah Jadwal
        </button>
    </div>
</div>

@if (session('jadwal_errors'))
    <div class="fp-alert fp-alert-err">
        <b>Baris yang dilewati (maks. 20 ditampilkan):</b>
        <ul style="margin:6px 0 0 18px">
            @foreach (session('jadwal_errors') as $e) <li>{{ $e }}</li> @endforeach
        </ul>
    </div>
@endif

@if (session('success')) <div class="fp-alert fp-alert-ok">{{ session('success') }}</div> @endif
@if (session('error'))   <div class="fp-alert fp-alert-err">{{ session('error') }}</div> @endif
@if ($errors->any())     <div class="fp-alert fp-alert-err">{{ $errors->first() }}</div> @endif

<div class="fp-stats" style="grid-template-columns:repeat(auto-fit,minmax(180px,1fr))">
    <div class="fp-stat">
        <div class="fp-stat-label" style="color:#0284c7">Kelompok Langsung</div>
        <div class="fp-stat-value">{{ number_format($stat['langsung']) }}</div>
        <div class="fp-stat-note">IFM, Manual, Packing</div>
    </div>
    <div class="fp-stat">
        <div class="fp-stat-label" style="color:#0d9488">Kelompok Tidak Langsung</div>
        <div class="fp-stat-value">{{ number_format($stat['tidak_langsung']) }}</div>
        <div class="fp-stat-note">Karyawan pada periode ini</div>
    </div>
    <div class="fp-stat">
        <div class="fp-stat-label" style="color:#ea580c">Shift A</div>
        <div class="fp-stat-value">{{ number_format($stat['shift_a']) }}</div>
        <div class="fp-stat-note">Karyawan pada periode ini</div>
    </div>
    <div class="fp-stat">
        <div class="fp-stat-label" style="color:#d97706">Shift B</div>
        <div class="fp-stat-value">{{ number_format($stat['shift_b']) }}</div>
        <div class="fp-stat-note">Karyawan pada periode ini</div>
    </div>
    <div class="fp-stat">
        <div class="fp-stat-label" style="color:#64748b">Non Shift</div>
        <div class="fp-stat-value">{{ number_format($stat['non_shift']) }}</div>
        <div class="fp-stat-note">Karyawan pada periode ini</div>
    </div>
</div>
    <div id="fpBulkBar" class="fp-bulkbar">
        <span><b id="fpSelCount">0</b> baris dipilih</span>
        <button type="button" class="fp-btn fp-btn-primary" onclick="fpOpenEdit()">Edit</button>
        <button type="button" class="fp-btn fp-btn-danger" onclick="fpBulkDelete()">Hapus</button>
        <button type="button" class="fp-btn fp-btn-soft" onclick="fpClearSel()">Batal pilih</button>
    </div>

@php
    $jamShift = function ($s) {
        if (! $s->jam_masuk) return null;
        return substr($s->jam_masuk, 0, 5) . '–' . substr($s->jam_pulang, 0, 5) . ($s->lintas_hari ? ' (+1)' : '');
    };
    $angka = fn ($v) => rtrim(rtrim(number_format((float) $v, 1, ',', ''), '0'), ',');
@endphp
<div class="fp-card">
    <form method="GET" class="fp-filter">
        <input type="text" name="q" value="{{ request('q') }}" class="fp-input fp-input-search" placeholder="Cari nama (awalan) / ID Absen">
        <select name="kelompok" class="fp-input">
            <option value="">-- Semua Kelompok --</option>
            @foreach ($kelompoks as $k) <option value="{{ $k }}" @selected(request('kelompok') === $k)>{{ $k }}</option> @endforeach
        </select>
        <select name="shift" class="fp-input">
            <option value="">-- Semua Shift --</option>
            @foreach ($shiftMap as $kode => $s)
                <option value="{{ $kode }}" @selected(request('shift') === $kode)>{{ $kode }} · {{ $jamShift($s) ?? ($s->keterangan ?: ucfirst((string) $s->jenis)) }}{{ $s->hari ? ' · ' . $s->hari : '' }}{{ $s->aktif ? '' : ' (nonaktif)' }}</option>
            @endforeach
        </select>
        <button type="button" class="fp-btn fp-btn-soft" id="fpShiftToggle" onclick="fpToggleShiftPanel()" title="Lihat jam dan hari berlaku tiap kode shift">
            <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            Keterangan Shift
        </button>
        <input type="date" name="dari" value="{{ $dari }}" class="fp-input">
        <span class="fp-muted">s/d</span>
        <input type="date" name="sampai" value="{{ $sampai }}" class="fp-input">
        <button type="submit" class="fp-btn fp-btn-primary">Filter</button>
        @if (request()->hasAny(['q', 'kelompok', 'shift', 'dari', 'sampai']))
            <a href="{{ route('manajemen.jadwal.index') }}" class="fp-btn fp-btn-soft">Reset</a>
        @endif
        <span class="fp-total">Total data: <b>{{ number_format($rows->total()) }}</b> baris</span>
    </form>

    <div id="fpShiftPanel" class="fp-shiftpanel">
        @foreach ($shiftMap as $kode => $s)
            <button type="button" class="fp-shift-card {{ request('shift') === $kode ? 'on' : '' }} {{ $s->aktif ? '' : 'off' }}"
                    onclick="fpPilihShift('{{ $kode }}')" title="Klik untuk memfilter shift {{ $kode }}">
                <div class="fp-shift-top">
                    <span class="fp-shift-kode">{{ $kode }}</span>
                    <span class="fp-shift-jam">{{ $jamShift($s) ?? ucfirst((string) $s->jenis) }}</span>
                </div>
                <div class="fp-shift-hari">{{ $s->hari ?: 'Semua hari' }}</div>
                <div class="fp-shift-meta">
                    Istirahat {{ $angka($s->istirahat_default) }} jam{{ $s->standar_jam !== null ? ' · Standar ' . $angka($s->standar_jam) . ' jam' : '' }}{{ $s->aktif ? '' : ' · nonaktif' }}
                </div>
                @if ($s->keterangan) <div class="fp-shift-meta">{{ $s->keterangan }}</div> @endif
            </button>
        @endforeach
    </div>
</div>

<div class="fp-card">
    <div class="fp-table-wrap">
        <table class="fp-table">
            <thead>
                <tr>
                    <th style="width:40px"><input type="checkbox" class="fp-chk" id="fpCheckAll"></th>
                    <th>No</th><th>Tanggal</th><th>ID Absen</th><th>Nama Karyawan</th>
                    <th>Kelompok Kerja</th><th>Shift</th><th style="text-align:center">Istirahat</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($rows as $r)
                    @php $s = $shiftMap[$r->kode_shift] ?? null; @endphp
                    <tr data-row>
                        <td><input type="checkbox" class="fp-chk fp-row-chk" value="{{ $r->id }}"></td>
                        <td class="fp-muted">{{ $rows->firstItem() + $loop->index }}</td>
                        <td>{{ $r->tanggal->locale('id')->translatedFormat('l, d F Y') }}</td>
                        <td class="fp-mono fp-id">{{ $r->id_absen }}</td>
                        <td style="font-weight:600">{{ $r->nama }}</td>
                        <td>{{ $r->kelompok_kerja ?? '-' }}</td>
                        <td>
                            <span class="fp-badge fp-badge-info">{{ $r->kode_shift }}</span>
                            @if ($s && $s->jam_masuk)
                                <span class="fp-mono fp-muted">{{ substr($s->jam_masuk, 0, 5) }}-{{ substr($s->jam_pulang, 0, 5) }}</span>
                            @endif
                        </td>
                        <td style="text-align:center">
                            @if ($r->istirahat_jam !== null)
                                {{ rtrim(rtrim(number_format($r->istirahat_jam, 1, ',', ''), '0'), ',') }} jam
                            @else
                                <span class="fp-badge fp-badge-warn">Bawaan</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="fp-empty">Belum ada jadwal. Klik <b>Impor Jadwal</b> untuk memulai.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($rows->hasPages()) <div class="fp-pager">{{ $rows->links() }}</div> @endif
</div>

{{-- MODAL IMPOR --}}
<div id="fpModal" class="fp-modal" onclick="if(event.target===this) fpCloseModal()">
    <div class="fp-modal-box fp-modal-lg">
        <form id="fpImportForm" method="POST" action="{{ route('manajemen.jadwal.import') }}" enctype="multipart/form-data">
            @csrf
            <div class="fp-modal-head">
                <h3>Impor Jadwal Karyawan</h3>
                <button type="button" class="fp-modal-x" onclick="fpCloseModal()">&times;</button>
            </div>
            <div class="fp-modal-body">
                <div class="fp-info">
                    <b>Belum punya format file?</b> Unduh template yang sudah berisi contoh dan pilihan dropdown.
                    <div style="margin-top:8px">
                        <a href="{{ route('manajemen.jadwal.template') }}" class="fp-btn fp-btn-soft" style="padding:6px 12px; font-size:13px">
                            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1M8 12l4 4m0 0l4-4m-4 4V4"/></svg>
                            Download Template Import
                        </a>
                    </div>
                </div>

                <label class="fp-label">File Excel <span>*</span></label>
                <div class="fp-file-box"><input type="file" id="fpFile" name="file" accept=".xlsx,.xls,.csv" required></div>
                <p class="fp-hint">Format: .xlsx, .xls, atau .csv. Maksimal 10 MB.</p>

                <div id="fpFileInfo" class="fp-info fp-info-ok" style="display:none;">
                    File dipilih: <b id="fpFileName"></b> (<span id="fpFileSize"></span>)
                </div>

                <details class="fp-guide">
                    <summary>Petunjuk pengisian</summary>
                    <div class="fp-guide-body">
                        <ol>
                            <li>Satu baris = satu karyawan pada satu tanggal. Isi hanya karyawan yang dijadwalkan pada tanggal itu.</li>
                            <li>Kelompok kerja, kode shift, dan istirahat ditentukan <b>per hari</b>, jadi boleh berbeda tiap hari untuk orang yang sama.</li>
                            <li><b>Istirahat_Jam</b>: 0, 0,5, 1, 1,5, atau 2 (jam). Kosong = memakai bawaan shift (A-F = 1 jam, G-M = 0).</li>
                            <li><b>ID_Absen</b> harus sama dengan ID Absensi di Master Karyawan (9 digit, format teks).</li>
                            <li><b>Driver</b>: kelompok tetap "Tidak Langsung". Aturan driver (1x finger = 1 hari hadir) dikenali dari Bagian/Divisi = Driver di Master Karyawan.</li>
                            <li>Hapus baris contoh di template sebelum diimpor.</li>
                            <li>Impor ulang pada Tanggal + ID_Absen yang sama akan menimpa baris lama.</li>
                        </ol>

                        <table class="fp-guide-table">
                            <thead><tr><th>Kode</th><th>Hari</th><th>Masuk</th><th>Pulang</th><th>Standar</th><th>Keterangan</th></tr></thead>
                            <tbody>
                                @foreach ($shiftMap as $kode => $s)
                                    <tr>
                                        <td><b>{{ $kode }}</b></td>
                                        <td>{{ $s->hari }}</td>
                                        <td>{{ $s->jam_masuk ? substr($s->jam_masuk, 0, 5) : '-' }}</td>
                                        <td>{{ $s->jam_pulang ? substr($s->jam_pulang, 0, 5) : '-' }}{{ $s->lintas_hari ? ' (+1 hari)' : '' }}</td>
                                        <td>{{ $s->standar_jam !== null ? rtrim(rtrim(number_format($s->standar_jam, 1, ',', ''), '0'), ',') . ' jam' : '-' }}</td>
                                        <td>{{ $s->keterangan }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </details>
            </div>
            <div class="fp-modal-foot">
                <button type="button" class="fp-btn fp-btn-soft" onclick="fpCloseModal()">Batal</button>
                <button type="submit" id="fpSubmit" class="fp-btn fp-btn-primary" disabled>Import</button>
            </div>
        </form>
    </div>
</div>

{{-- MODAL EDIT --}}
<div id="fpEditModal" class="fp-modal" onclick="if(event.target===this) fpCloseEdit()">
    <div class="fp-modal-box">
        <form id="fpEditForm" method="POST" action="{{ route('manajemen.jadwal.bulk-update') }}">
            @csrf
            <div class="fp-modal-head">
                <h3>Edit Jadwal (<span id="fpEditCount">0</span> baris)</h3>
                <button type="button" class="fp-modal-x" onclick="fpCloseEdit()">&times;</button>
            </div>
            <div class="fp-modal-body">
                <div class="fp-info">
                    Kolom yang dikosongkan <b>tidak diubah</b>. Nilai yang diisi berlaku untuk semua baris terpilih.
                    Setelah disimpan, absensi pada tanggal terkait otomatis dihitung ulang.
                </div>

                <div class="fp-field">
                    <label class="fp-label">Kelompok Kerja</label>
                    <select name="kelompok_kerja" class="fp-input" style="width:100%">
                        <option value="">-- Tidak diubah --</option>
                        @foreach ($kelompokOpsi as $k) <option value="{{ $k }}">{{ $k }}</option> @endforeach
                    </select>
                </div>
                <div class="fp-field">
                    <label class="fp-label">Kode Shift</label>
                    <select name="kode_shift" class="fp-input" style="width:100%">
                        <option value="">-- Tidak diubah --</option>
                        @foreach ($shiftMap as $kode => $s)
                            <option value="{{ $kode }}">{{ $kode }}@if ($s->jam_masuk) ({{ substr($s->jam_masuk, 0, 5) }}-{{ substr($s->jam_pulang, 0, 5) }})@endif</option>
                        @endforeach
                    </select>
                </div>
                <div class="fp-field">
                    <label class="fp-label">Istirahat</label>
                    <select name="istirahat_jam" class="fp-input" style="width:100%">
                        <option value="">-- Tidak diubah --</option>
                        <option value="bawaan">Pakai bawaan shift</option>
                        <option value="0">0 jam</option>
                        <option value="0.5">0,5 jam (30 menit)</option>
                        <option value="1">1 jam</option>
                        <option value="1.5">1,5 jam</option>
                        <option value="2">2 jam</option>
                    </select>
                </div>
            </div>
            <div class="fp-modal-foot">
                <button type="button" class="fp-btn fp-btn-soft" onclick="fpCloseEdit()">Batal</button>
                <button type="submit" id="fpEditSubmit" class="fp-btn fp-btn-primary">Simpan</button>
            </div>
        </form>
    </div>
</div>

{{-- MODAL JADWAL OTOMATIS DARI FINGER PRINT --}}
<div id="fpAutoModal" class="fp-modal" onclick="if(event.target===this) fpCloseAuto()">
    <div class="fp-modal-box">
        <form id="fpAutoForm" method="POST" action="{{ route('manajemen.jadwal.dari-fingerprint') }}"
              onsubmit="return confirm('Buat jadwal otomatis dari data Finger Print pada periode ini, lalu hitung ulang absensinya?')">
            @csrf
            <div class="fp-modal-head">
                <h3>Jadwal dari Finger Print</h3>
                <button type="button" class="fp-modal-x" onclick="fpCloseAuto()">&times;</button>
            </div>
            <div class="fp-modal-body">
                <div class="fp-info">
                    Kode shift dipilih otomatis dari <b>jam masuk (bulat)</b> di Finger Print, dicocokkan dengan jam masuk di menu
                    <b>Kode Shift</b> dan hari berlakunya. Driver memakai kode Driver, hari Minggu memakai kode Minggu, security memakai kode Security.
                    Yang tidak pas tinggal diedit di tabel ini.
                </div>
                <div style="display:flex; gap:12px">
                    <div class="fp-field" style="flex:1">
                        <label class="fp-label">Dari tanggal <span>*</span></label>
                        <input type="date" name="dari" class="fp-input" style="width:100%" value="{{ $dari }}" required>
                    </div>
                    <div class="fp-field" style="flex:1">
                        <label class="fp-label">Sampai tanggal <span>*</span></label>
                        <input type="date" name="sampai" class="fp-input" style="width:100%" value="{{ $sampai }}" required>
                    </div>
                </div>
                <label class="fp-check-line">
                    <input type="checkbox" name="timpa" value="1"> Timpa jadwal yang sudah ada (hasil edit manual ikut tertimpa)
                </label>
                <div class="fp-muted" style="margin-top:10px; font-size:12px">
                    Secara bawaan, tanggal yang sudah punya jadwal tidak diubah. Karyawan yang tidak finger pada suatu hari tidak dibuatkan jadwal hari itu.
                </div>
            </div>
            <div class="fp-modal-foot">
                <button type="button" class="fp-btn fp-btn-soft" onclick="fpCloseAuto()">Batal</button>
                <button type="submit" class="fp-btn fp-btn-primary">Buat Jadwal</button>
            </div>
        </form>
    </div>
</div>

{{-- MODAL TAMBAH JADWAL MANUAL --}}
<div id="fpAddModal" class="fp-modal" onclick="if(event.target===this) fpCloseAdd()">
    <div class="fp-modal-box fp-modal-lg">
        <form id="fpAddForm" method="POST" action="{{ route('manajemen.jadwal.store') }}">
            @csrf
            <div class="fp-modal-head">
                <h3>Tambah Jadwal Manual</h3>
                <button type="button" class="fp-modal-x" onclick="fpCloseAdd()">&times;</button>
            </div>
            <div class="fp-modal-body">
                <div class="fp-info">
                    Jadwal dibuat untuk <b>setiap karyawan terpilih</b> pada <b>setiap tanggal</b> di rentang itu yang harinya dicentang.
                    Jadwal yang sudah ada pada tanggal dan karyawan yang sama akan <b>ditimpa</b>. Setelah disimpan, absensi pada rentang itu otomatis dihitung ulang.
                </div>

                <div class="fp-field">
                    <label class="fp-label">Karyawan <span>*</span> <span class="fp-muted" style="font-weight:400">(<b id="fpAddCount">0</b> dipilih)</span></label>
                    <input type="text" id="fpAddCari" class="fp-input" style="width:100%" placeholder="Cari nama atau ID absen...">
                    <div style="display:flex; gap:8px; margin:8px 0">
                        <button type="button" class="fp-btn fp-btn-soft" style="padding:4px 10px; font-size:12px" onclick="fpAddPilih(true)">Pilih semua yang tampil</button>
                        <button type="button" class="fp-btn fp-btn-soft" style="padding:4px 10px; font-size:12px" onclick="fpAddPilih(false)">Kosongkan</button>
                    </div>
                    <div id="fpAddList" style="max-height:220px; overflow:auto; border:1px solid #e2e8f0; border-radius:8px; padding:6px 10px">
                        @foreach ($karyawanOpsi as $k)
                            <label class="fp-add-item" data-cari="{{ strtolower($k['nama'] . ' ' . $k['id']) }}" style="display:flex; gap:8px; align-items:center; padding:4px 0; cursor:pointer">
                                <input type="checkbox" name="karyawan[]" value="{{ $k['id'] }}" class="fp-add-chk" @checked(in_array($k['id'], old('karyawan', [])))>
                                <span style="font-weight:600">{{ $k['nama'] }}</span>
                                <span class="fp-mono fp-muted">{{ $k['id'] }}</span>
                                <span class="fp-muted" style="font-size:12px">{{ $k['kelompok'] ?? '-' }}{{ $k['shift'] ? ' · ' . $k['shift'] : '' }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>

                <div style="display:grid; grid-template-columns:1fr 1fr; gap:14px">
                    <div class="fp-field">
                        <label class="fp-label">Tanggal Dari <span>*</span></label>
                        <input type="date" name="dari" class="fp-input" style="width:100%" value="{{ old('dari', now()->toDateString()) }}" required>
                    </div>
                    <div class="fp-field">
                        <label class="fp-label">Tanggal Sampai <span>*</span></label>
                        <input type="date" name="sampai" class="fp-input" style="width:100%" value="{{ old('sampai', now()->toDateString()) }}" required>
                    </div>
                </div>

                <div class="fp-field">
                    <label class="fp-label">Hari yang dijadwalkan <span>*</span></label>
                    <div style="display:flex; gap:14px; flex-wrap:wrap">
                        @foreach ([1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu'] as $no => $nm)
                            <label style="display:flex; gap:6px; align-items:center; cursor:pointer">
                                <input type="checkbox" name="hari[]" value="{{ $no }}" @checked(in_array($no, old('hari', [1, 2, 3, 4, 5, 6])))> {{ $nm }}
                            </label>
                        @endforeach
                    </div>
                </div>

                <div style="display:grid; grid-template-columns:1fr 1fr 1fr; gap:14px">
                    <div class="fp-field">
                        <label class="fp-label">Kode Shift <span>*</span></label>
                        <select name="kode_shift" class="fp-input" style="width:100%" required>
                            <option value="">-- Pilih shift --</option>
                            @foreach ($shiftMap as $kode => $s)
                                <option value="{{ $kode }}" @selected(old('kode_shift') === $kode)>{{ $kode }}@if ($s->jam_masuk) ({{ substr($s->jam_masuk, 0, 5) }}-{{ substr($s->jam_pulang, 0, 5) }})@endif</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="fp-field">
                        <label class="fp-label">Kelompok Kerja</label>
                        <select name="kelompok_kerja" class="fp-input" style="width:100%">
                            <option value="">-- Ikuti kelompok karyawan --</option>
                            @foreach ($kelompokOpsi as $k) <option value="{{ $k }}" @selected(old('kelompok_kerja') === $k)>{{ $k }}</option> @endforeach
                        </select>
                    </div>
                    <div class="fp-field">
                        <label class="fp-label">Istirahat</label>
                        <select name="istirahat_jam" class="fp-input" style="width:100%">
                            <option value="bawaan">Pakai bawaan shift</option>
                            <option value="0" @selected(old('istirahat_jam') === '0')>0 jam</option>
                            <option value="0.5" @selected(old('istirahat_jam') === '0.5')>0,5 jam (30 menit)</option>
                            <option value="1" @selected(old('istirahat_jam') === '1')>1 jam</option>
                            <option value="1.5" @selected(old('istirahat_jam') === '1.5')>1,5 jam</option>
                            <option value="2" @selected(old('istirahat_jam') === '2')>2 jam</option>
                        </select>
                    </div>
                </div>
            </div>
            <div class="fp-modal-foot">
                <button type="button" class="fp-btn fp-btn-soft" onclick="fpCloseAdd()">Batal</button>
                <button type="submit" id="fpAddSubmit" class="fp-btn fp-btn-emerald">Simpan Jadwal</button>
            </div>
        </form>
    </div>
</div>

<form id="fpDeleteForm" method="POST" action="{{ route('manajemen.jadwal.bulk-delete') }}" hidden>@csrf</form>
<script>
    const fpModal = document.getElementById('fpModal'), fpFile = document.getElementById('fpFile'), fpSubmit = document.getElementById('fpSubmit');
    function fpOpenModal()  { fpModal.classList.add('open'); }
    function fpCloseModal() { fpModal.classList.remove('open'); }
    function fpOpenAuto()  { document.getElementById('fpAutoModal').classList.add('open'); }
    function fpCloseAuto() { document.getElementById('fpAutoModal').classList.remove('open'); }
    document.addEventListener('keydown', e => { if (e.key === 'Escape') { fpCloseModal(); fpCloseEdit(); fpCloseAdd(); fpCloseAuto(); } });
    fpFile.addEventListener('change', function () {
        const f = this.files[0], info = document.getElementById('fpFileInfo');
        if (!f) { info.style.display = 'none'; fpSubmit.disabled = true; return; }
        document.getElementById('fpFileName').textContent = f.name;
        document.getElementById('fpFileSize').textContent = f.size > 1048576 ? (f.size / 1048576).toFixed(1) + ' MB' : Math.ceil(f.size / 1024) + ' KB';
        info.style.display = 'block'; fpSubmit.disabled = false;
    });
    document.getElementById('fpImportForm').addEventListener('submit', () => { fpSubmit.disabled = true; fpSubmit.textContent = 'Memproses...'; });
    // ===== Pilih baris, edit, dan hapus =====
    const fpAll = document.getElementById('fpCheckAll');
    const fpBar = document.getElementById('fpBulkBar');
    const fpRowChecks = () => [...document.querySelectorAll('.fp-row-chk')];
    const fpSelected  = () => fpRowChecks().filter(c => c.checked);

    function fpRefreshSel() {
        const sel = fpSelected();
        document.getElementById('fpSelCount').textContent = sel.length;
        fpBar.classList.toggle('show', sel.length > 0);
        fpRowChecks().forEach(c => c.closest('tr').classList.toggle('fp-row-sel', c.checked));
        if (fpAll) fpAll.checked = sel.length > 0 && sel.length === fpRowChecks().length;
    }

    fpAll?.addEventListener('change', () => { fpRowChecks().forEach(c => c.checked = fpAll.checked); fpRefreshSel(); });
    document.addEventListener('change', e => { if (e.target.classList.contains('fp-row-chk')) fpRefreshSel(); });
    function fpClearSel() { fpRowChecks().forEach(c => c.checked = false); fpRefreshSel(); }

    function fpFillIds(form) {
        form.querySelectorAll('input[name="ids[]"]').forEach(i => i.remove());
        fpSelected().forEach(c => {
            const i = document.createElement('input');
            i.type = 'hidden'; i.name = 'ids[]'; i.value = c.value;
            form.appendChild(i);
        });
    }

    function fpOpenEdit() {
        document.getElementById('fpEditCount').textContent = fpSelected().length;
        document.getElementById('fpEditModal').classList.add('open');
    }
    function fpCloseEdit() { document.getElementById('fpEditModal').classList.remove('open'); }

    document.getElementById('fpEditForm').addEventListener('submit', function () {
        fpFillIds(this);
        const b = document.getElementById('fpEditSubmit');
        b.disabled = true; b.textContent = 'Memproses...';
    });

    // ===== Tambah jadwal manual =====
    const fpAddModal = document.getElementById('fpAddModal');
    const fpAddChecks = () => [...document.querySelectorAll('.fp-add-chk')];
    function fpOpenAdd()  { fpAddModal.classList.add('open'); fpAddHitung(); }
    function fpCloseAdd() { fpAddModal.classList.remove('open'); }
    function fpAddHitung() { document.getElementById('fpAddCount').textContent = fpAddChecks().filter(c => c.checked).length; }
    function fpAddPilih(nilai) {
        document.querySelectorAll('.fp-add-item').forEach(el => {
            if (el.style.display !== 'none') el.querySelector('.fp-add-chk').checked = nilai;
        });
        fpAddHitung();
    }
    document.getElementById('fpAddCari').addEventListener('input', function () {
        const q = this.value.trim().toLowerCase();
        document.querySelectorAll('.fp-add-item').forEach(el => {
            el.style.display = !q || el.dataset.cari.includes(q) ? 'flex' : 'none';
        });
    });
    document.getElementById('fpAddList').addEventListener('change', fpAddHitung);
    document.getElementById('fpAddForm').addEventListener('submit', function (e) {
        if (!fpAddChecks().some(c => c.checked)) { e.preventDefault(); alert('Pilih minimal satu karyawan.'); return; }
        const b = document.getElementById('fpAddSubmit'); b.disabled = true; b.textContent = 'Memproses...';
    });
    @if (old('karyawan')) fpOpenAdd(); @endif

    // ===== Keterangan shift pada filter =====
    const fpShiftSel = document.querySelector('select[name="shift"]');

    function fpToggleShiftPanel() { document.getElementById('fpShiftPanel').classList.toggle('open'); }
    function fpPilihShift(kode) {
        fpShiftSel.value = (fpShiftSel.value === kode) ? '' : kode;   // klik kartu yang sama = batalkan filter
        fpShiftSel.form.submit();
    }

    function fpBulkDelete() {
        const n = fpSelected().length;
        if (!n) return;
        if (!confirm('Hapus ' + n + ' jadwal terpilih?\n\nAbsensi pada tanggal terkait dihitung ulang. Scan finger tetap ada dan akan tampil sebagai "Tanpa jadwal". Tindakan ini tidak bisa dibatalkan.')) return;
        const f = document.getElementById('fpDeleteForm');
        fpFillIds(f);
        f.submit();
    }
</script>
@endsection