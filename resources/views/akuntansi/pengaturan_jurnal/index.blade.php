@extends('layouts.app')

@section('title', 'Pemetaan Akun Jurnal Otomatis')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/akuntansi/pengaturan_jurnal/pengaturan-jurnal.css') }}?v={{ file_exists(public_path('css/akuntansi/pengaturan_jurnal/pengaturan-jurnal.css')) ? filemtime(public_path('css/akuntansi/pengaturan_jurnal/pengaturan-jurnal.css')) : time() }}">
@endpush

@section('content')
<div class="settings-container">
    @if(session('success'))
        <div class="pj-alert pj-alert-success" role="alert">
            <strong>Berhasil:</strong> {{ session('success') }}
        </div>
    @endif

    @if(session('error'))
        <div class="pj-alert pj-alert-error" role="alert">
            <strong>Perhatian:</strong> {{ session('error') }}
        </div>
    @endif

    <form action="{{ route('keuangan.pengaturan_jurnal.update') }}" method="POST" id="formPengaturanJurnal">
        @csrf

        {{-- HEADER UTAMA --}}
        <div class="settings-header">
            <div class="settings-header-left">
                <h1>Pemetaan Akun Jurnal Otomatis</h1>
                <div class="settings-header-desc">
                    Tentukan rekening akun COA, susunan urutan posting voucher pembukuan, dan narasi keterangan jurnal umum otomatis.
                </div>
            </div>
        </div>

        {{-- MOBILE TAB SWITCHER (<= 960px) --}}
        <div class="pj-mobile-switcher-wrap">
            <label for="mobileTabSwitcher" class="pj-mobile-switcher-label">Modul Pemetaan Jurnal</label>
            <select id="mobileTabSwitcher" class="pj-mobile-switcher" aria-label="Pilih Modul Pemetaan Akun Jurnal">
                <optgroup label="Produksi &amp; HPP">
                    <option value="tab-hpp" selected>Produksi &amp; HPP WIP</option>
                    <option value="tab-hpp-fg">Pengemasan &amp; HPP FG</option>
                </optgroup>
                <optgroup label="Dagang &amp; Utilitas">
                    <option value="tab-pembelian">Pembelian (GRN)</option>
                    <option value="tab-gas">Tagihan Gas (CNG)</option>
                    <option value="tab-penjualan">Penjualan &amp; Piutang</option>
                </optgroup>
                <optgroup label="Kas &amp; Pelunasan">
                    <option value="tab-bkk">Kas Keluar (BKK)</option>
                    <option value="tab-bkm">Kas Masuk (BKM)</option>
                    <option value="tab-bayar-hutang">Bayar Hutang Supplier</option>
                    <option value="tab-bayar-piutang">Terima Pembayaran Customer</option>
                </optgroup>
            </select>
        </div>

        <div class="pj-layout-grid">
            {{-- SIDEBAR KATEGORI --}}
            <aside class="settings-sidebar" aria-label="Navigasi Kategori Pemetaan Jurnal">
                <div class="settings-tabs" role="tablist" aria-label="Kategori Pemetaan Akun Jurnal" aria-orientation="vertical">
                    <div class="pj-sidebar-group">
                        <div class="pj-sidebar-group-label">Produksi &amp; HPP</div>
                        <button type="button" class="tab-btn active" role="tab" aria-selected="true" aria-controls="tab-hpp" data-tab="tab-hpp">
                            <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/>
                            </svg>
                            <span>Produksi &amp; HPP WIP</span>
                        </button>
                        <button type="button" class="tab-btn" role="tab" aria-selected="false" aria-controls="tab-hpp-fg" data-tab="tab-hpp-fg">
                            <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4"/>
                            </svg>
                            <span>Pengemasan &amp; HPP FG</span>
                        </button>
                    </div>

                    <div class="pj-sidebar-group">
                        <div class="pj-sidebar-group-label">Dagang &amp; Utilitas</div>
                        <button type="button" class="tab-btn" role="tab" aria-selected="false" aria-controls="tab-pembelian" data-tab="tab-pembelian">
                            <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                            </svg>
                            <span>Pembelian (GRN)</span>
                        </button>
                        <button type="button" class="tab-btn" role="tab" aria-selected="false" aria-controls="tab-gas" data-tab="tab-gas">
                            <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                            </svg>
                            <span>Tagihan Gas (CNG)</span>
                        </button>
                        <button type="button" class="tab-btn" role="tab" aria-selected="false" aria-controls="tab-penjualan" data-tab="tab-penjualan">
                            <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/>
                            </svg>
                            <span>Penjualan &amp; Piutang</span>
                        </button>
                    </div>

                    <div class="pj-sidebar-group">
                        <div class="pj-sidebar-group-label">Kas &amp; Pelunasan</div>
                        <button type="button" class="tab-btn" role="tab" aria-selected="false" aria-controls="tab-bkk" data-tab="tab-bkk">
                            <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19V5m0 0l-5 5m5-5l5 5M5 19h14"/>
                            </svg>
                            <span>Kas Keluar (BKK)</span>
                        </button>
                        <button type="button" class="tab-btn" role="tab" aria-selected="false" aria-controls="tab-bkm" data-tab="tab-bkm">
                            <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 5v14m0 0l-5-5m5 5l5-5M5 19h14"/>
                            </svg>
                            <span>Kas Masuk (BKM)</span>
                        </button>
                        <button type="button" class="tab-btn" role="tab" aria-selected="false" aria-controls="tab-bayar-hutang" data-tab="tab-bayar-hutang">
                            <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/>
                            </svg>
                            <span>Bayar Hutang Supplier</span>
                        </button>
                        <button type="button" class="tab-btn" role="tab" aria-selected="false" aria-controls="tab-bayar-piutang" data-tab="tab-bayar-piutang">
                            <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/>
                            </svg>
                            <span>Terima Pembayaran Customer</span>
                        </button>
                    </div>
                </div>
            </aside>

            {{-- KONTEN PEMETAAN --}}
            <div class="pj-content-area">

        {{-- ==================================================================
             TAB 1: HPP PRODUKSI WIP
             ================================================================== --}}
        @php
            $hppSettings = $settingsGrouped->get('HPP_WIP', collect())->keyBy('kunci');
            $hppTemplateVal = old('settings.HPP_WIP_TEMPLATE_KET', $hppSettings['HPP_WIP_TEMPLATE_KET']->nilai_text ?? 'Biaya Produksi & HPP WIP {entitas} ({tgl}) - {jml_spk} SPK ({total_kg} kg WIP) [{no_spk}]');
            $hppPresetStandard = 'Biaya Produksi & HPP WIP {entitas} ({tgl}) - {jml_spk} SPK ({total_kg} kg WIP) [{no_spk}]';
            $hppPresetSimple = 'Biaya Produksi & HPP WIP ({tgl}) - Shift {shift} ({total_kg} kg WIP)';
            $isHppCustom = ($hppTemplateVal !== $hppPresetStandard && $hppTemplateVal !== $hppPresetSimple);

            $hppDefs = [
                'HPP_WIP_AKUN_WIP' => [
                    'kunci' => 'HPP_WIP_AKUN_WIP',
                    'nama' => 'Persediaan Hasil WIP / Curah',
                    'desc' => 'Akumulasi biaya produksi yang dikapitalisasi ke stok',
                    'posisi' => 'DEBET',
                    'picker_title' => 'Persediaan Hasil WIP / Keripik Curah',
                    'fallback_code' => '1151',
                    'fallback_nama' => 'Persediaan WIP / Curah',
                    'default_urutan' => 1,
                ],
                'HPP_WIP_AKUN_BAHAN' => [
                    'kunci' => 'HPP_WIP_AKUN_BAHAN',
                    'nama' => 'Persediaan Bahan Baku Terpakai',
                    'desc' => 'Pengeluaran singkong mentah dari gudang bahan baku',
                    'posisi' => 'KREDIT',
                    'picker_title' => 'Persediaan Bahan Baku Terpakai',
                    'fallback_code' => '1150',
                    'fallback_nama' => 'Persediaan Bahan Baku',
                    'default_urutan' => 2,
                ],
                'HPP_WIP_AKUN_PENOLONG' => [
                    'kunci' => 'HPP_WIP_AKUN_PENOLONG',
                    'nama' => 'Persediaan Bahan Penolong',
                    'desc' => 'Pemakaian minyak goreng, bumbu rendam & perenyah',
                    'posisi' => 'KREDIT',
                    'picker_title' => 'Persediaan Bahan Penolong Terpakai',
                    'fallback_code' => '1153',
                    'fallback_nama' => 'Persediaan Bahan Penolong',
                    'default_urutan' => 3,
                ],
                'HPP_WIP_AKUN_GAS' => [
                    'kunci' => 'HPP_WIP_AKUN_GAS',
                    'nama' => 'Pemakaian Gas Alam CNG',
                    'desc' => 'Akrual kewajiban harian gas sebelum tagihan terbit',
                    'posisi' => 'KREDIT',
                    'picker_title' => 'Pemakaian Gas Alam CNG Pabrik',
                    'fallback_code' => '2100',
                    'fallback_nama' => 'Akrual Pemakaian Gas CNG',
                    'default_urutan' => 4,
                ],
                'HPP_WIP_AKUN_TENAGA_KERJA' => [
                    'kunci' => 'HPP_WIP_AKUN_TENAGA_KERJA',
                    'nama' => 'Upah Tenaga Kerja (BTKL)',
                    'desc' => 'Alokasi gaji dan upah borongan tim penggorengan',
                    'posisi' => 'KREDIT',
                    'picker_title' => 'Upah Tenaga Kerja Langsung (BTKL)',
                    'fallback_code' => '2102',
                    'fallback_nama' => 'Upah Tenaga Kerja (BTKL)',
                    'default_urutan' => 5,
                ],
            ];

            $hppRows = collect($hppDefs)->map(function ($def, $kunci) use ($hppSettings, $coaList) {
                $setting = $hppSettings[$kunci] ?? null;
                $selectedCoaId = old('settings.' . $kunci, $setting?->nilai_coa_id);
                $coa = $selectedCoaId ? $coaList->firstWhere('coa_id', (int) $selectedCoaId) : null;
                $def['setting'] = $setting;
                $def['coa_id'] = $selectedCoaId;
                $def['kode_akun'] = $coa->kode_akun ?? $def['fallback_code'];
                $def['nama_akun'] = $coa->nama_akun ?? $def['fallback_nama'];
                $def['urutan'] = (int) old('urutan.' . $kunci, $setting->urutan ?? $def['default_urutan']);
                return $def;
            })->sortBy('urutan')->values();
        @endphp
        <div class="tab-content active" id="tab-hpp">
            <div class="workbench-dual-container">
                <div class="rules-card-container">
                    <div class="rules-card-header">
                        <div>
                            <div class="rules-header-title">
                                <h2>Aturan Akun Jurnal HPP WIP (Keripik Curah)</h2>
                            </div>
                            <div class="rules-header-desc">Pemetaan rekening akun COA untuk posting jurnal otomatis HPP WIP. Rekening akun dipilih via tombol COA.</div>
                        </div>
                        <span class="rules-counter-badge">{{ $hppRows->count() }} Komponen</span>
                    </div>

                    <div class="rules-rows-wrap" id="wrap_rules_HPP_WIP">
                        @foreach($hppRows as $idx => $r)
                        <div class="rule-row-box" data-kunci="{{ $r['kunci'] }}">
                            <div class="rule-reorder-col">
                                <span class="row-seq-badge">#{{ $idx + 1 }}</span>
                                <input type="hidden" name="urutan[{{ $r['kunci'] }}]" class="input-row-urutan" value="{{ $idx + 1 }}">
                            </div>

                            <div class="rule-meta-info">
                                <span class="rule-comp-title">{{ $r['nama'] }}</span>
                                <span class="rule-comp-desc">{{ $r['desc'] }}</span>
                            </div>

                            <div class="rule-pos-col">
                                <span class="rule-side-badge {{ strtolower($r['posisi']) }}">{{ $r['posisi'] }}</span>
                            </div>

                            <div class="rule-coa-action">
                                <input type="hidden" name="settings[{{ $r['kunci'] }}]" id="input_{{ $r['kunci'] }}" value="{{ $r['coa_id'] }}">
                                <button type="button" class="btn-pick-coa" id="btn_coa_{{ $r['kunci'] }}" onclick="openCoaModalPicker('{{ $r['kunci'] }}', '{{ addslashes($r['picker_title']) }}')">
                                    <div class="coa-pick-main">
                                        <span class="coa-badge-code" id="badge_{{ $r['kunci'] }}">{{ $r['kode_akun'] }}</span>
                                        <span class="coa-name-text" id="name_{{ $r['kunci'] }}">{{ $r['nama_akun'] }}</span>
                                    </div>
                                    <span class="coa-pick-tag">
                                        <span>Pilih</span>
                                        <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                                    </span>
                                </button>
                            </div>
                        </div>
                        @endforeach
                    </div>

                    <div class="rules-tax-banner">
                        <div class="tax-banner-left">
                            <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24" class="tax-banner-icon">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                            <div>
                                <div class="tax-banner-title">Akun Pajak (PPN Keluaran &amp; PPh)</div>
                                <div class="tax-banner-desc">Akun COA untuk PPN Keluaran dan PPh Penjualan dikelola langsung di menu <strong>Master Pajak</strong>.</div>
                            </div>
                        </div>
                        <a href="{{ route('master.pajak.index') }}" target="_blank" rel="noopener" class="btn-tax-link">
                            <span>Buka Master Pajak</span>
                            <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                        </a>
                    </div>
                </div>

                <div class="simulator-card-container">
                    <div class="format-box-wrap">
                        <div class="format-box-header">
                            <span class="format-box-title">Susunan Narasi Jurnal</span>
                            <span class="format-box-sub">Template Otomatis</span>
                        </div>

                        <div class="preset-options-list">
                            <label class="preset-card-item {{ (!$isHppCustom && $hppTemplateVal === $hppPresetStandard) ? 'selected' : '' }}">
                                <input type="radio" name="preset_hpp" value="{{ $hppPresetStandard }}" {{ (!$isHppCustom && $hppTemplateVal === $hppPresetStandard) ? 'checked' : '' }}>
                                <div>
                                    <div class="preset-item-title">Format Lengkap (Dengan Nomor SPK)</div>
                                    <div class="preset-item-desc">Entitas pabrik, tanggal, jumlah SPK, total kg WIP, dan daftar nomor SPK.</div>
                                </div>
                            </label>

                            <label class="preset-card-item {{ (!$isHppCustom && $hppTemplateVal === $hppPresetSimple) ? 'selected' : '' }}">
                                <input type="radio" name="preset_hpp" value="{{ $hppPresetSimple }}" {{ (!$isHppCustom && $hppTemplateVal === $hppPresetSimple) ? 'checked' : '' }}>
                                <div>
                                    <div class="preset-item-title">Format Ringkas (Tanpa Nomor SPK)</div>
                                    <div class="preset-item-desc">Tanggal, shift kerja, dan total kg hasil WIP tanpa nomor SPK.</div>
                                </div>
                            </label>

                            <label class="preset-card-item {{ $isHppCustom ? 'selected' : '' }}">
                                <input type="radio" name="preset_hpp" value="CUSTOM" {{ $isHppCustom ? 'checked' : '' }}>
                                <div>
                                    <div class="preset-item-title">Kustom Manual</div>
                                    <div class="preset-item-desc">Tulis kalimat bebas dengan variabel cepat.</div>
                                </div>
                            </label>
                        </div>

                        <div class="custom-input-wrap" id="customBox_HPP_WIP" style="{{ $isHppCustom ? '' : 'display: none;' }}">
                            <div class="custom-input-top">
                                <span class="custom-input-heading">Variabel Cepat:</span>
                                <div class="quick-chips-group">
                                    <button type="button" class="quick-chip-btn" data-target="setting_HPP_WIP_TEMPLATE_KET" data-tag="{tgl}">+ Tanggal</button>
                                    <button type="button" class="quick-chip-btn" data-target="setting_HPP_WIP_TEMPLATE_KET" data-tag="{shift}">+ Shift</button>
                                    <button type="button" class="quick-chip-btn" data-target="setting_HPP_WIP_TEMPLATE_KET" data-tag="{total_kg}">+ Total Kg</button>
                                    <button type="button" class="quick-chip-btn" data-target="setting_HPP_WIP_TEMPLATE_KET" data-tag="{lini}">+ Lini</button>
                                    <button type="button" class="quick-chip-btn" data-target="setting_HPP_WIP_TEMPLATE_KET" data-tag="{entitas}">+ Entitas</button>
                                    <button type="button" class="quick-chip-btn" data-target="setting_HPP_WIP_TEMPLATE_KET" data-tag="{jml_spk}">+ Jml SPK</button>
                                    <button type="button" class="quick-chip-btn" data-target="setting_HPP_WIP_TEMPLATE_KET" data-tag="{no_spk}">+ No SPK</button>
                                </div>
                            </div>
                            <input type="text" name="settings[HPP_WIP_TEMPLATE_KET]" id="setting_HPP_WIP_TEMPLATE_KET" class="template-text-field" value="{{ $hppTemplateVal }}" placeholder="Ketik format keterangan...">
                        </div>
                    </div>

                    <div class="voucher-slip-card">
                        <div class="voucher-card-top">
                            <div class="voucher-top-left">
                                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                <span class="voucher-top-heading">Simulasi Posisi Jurnal Umum (Urutan Pembukuan)</span>
                            </div>
                            <span class="voucher-live-dot"><span class="live-dot-indicator"></span>LIVE UPDATE</span>
                        </div>

                        <div class="voucher-card-inner">
                            <div class="voucher-narasi-container">
                                <div class="voucher-narasi-caption">Keterangan Narasi Jurnal:</div>
                                <div class="voucher-narasi-value" id="preview_HPP_WIP_TEMPLATE_KET">-</div>
                            </div>

                            <table class="voucher-ledger-table" id="slip_table_HPP_WIP">
                                <thead>
                                    <tr>
                                        <th style="width: 28px;" aria-label="Urutan"></th>
                                        <th style="width: 22%;">Posisi</th>
                                        <th style="width: calc(78% - 28px);">Rekening Akun Buku Besar</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($hppRows as $r)
                                    <tr data-kunci="{{ $r['kunci'] }}" data-slip-kunci="{{ $r['kunci'] }}" draggable="true">
                                        <td class="slip-drag-col">
                                            <span class="slip-drag-handle" title="Geser untuk mengatur urutan baris jurnal">
                                                <svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><circle cx="9" cy="6" r="1.5"/><circle cx="15" cy="6" r="1.5"/><circle cx="9" cy="12" r="1.5"/><circle cx="15" cy="12" r="1.5"/><circle cx="9" cy="18" r="1.5"/><circle cx="15" cy="18" r="1.5"/></svg>
                                            </span>
                                        </td>
                                        <td><span class="slip-pos-badge {{ strtolower($r['posisi']) }}">{{ $r['posisi'] }}</span></td>
                                        <td class="slip-coa-text"><span class="slip-coa-code" id="slip_badge_{{ $r['kunci'] }}">{{ $r['kode_akun'] }}</span> &middot; <span id="slip_name_{{ $r['kunci'] }}">{{ $r['nama_akun'] }}</span></td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        <div class="voucher-card-footer">
                            <span>Geser baris slip untuk mengatur urutan baris jurnal</span>
                            <span>Shift A &middot; 300,00 kg WIP</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- ==================================================================
             TAB 2: HPP PENGEMASAN & BARANG JADI (FG)
             ================================================================== --}}
        @php
            $fgSettings = $settingsGrouped->get('HPP_FG', collect())->keyBy('kunci');
            $fgTemplateVal = old('settings.HPP_FG_TEMPLATE_KET', $fgSettings['HPP_FG_TEMPLATE_KET']->nilai_text ?? 'Biaya Pengemasan & HPP FG ({tgl}) - {barang_jadi} ({hasil_karton} karton / {hasil_pcs} pcs)');
            $fgPresetStandard = 'Biaya Pengemasan & HPP FG ({tgl}) - {barang_jadi} ({hasil_karton} karton / {hasil_pcs} pcs)';
            $fgPresetWithPack = 'Biaya Pengemasan & HPP FG ({tgl}) - {barang_jadi} ({hasil_karton} karton / {hasil_pcs} pcs) [{no_pack}]';
            $fgPresetSimple = 'Biaya Pengemasan & HPP FG ({tgl}) - {barang_jadi} [Batch: {batch_no}]';
            $isFgCustom = ($fgTemplateVal !== $fgPresetStandard && $fgTemplateVal !== $fgPresetWithPack && $fgTemplateVal !== $fgPresetSimple);

            $fgDefs = [
                'HPP_FG_AKUN_FG' => [
                    'kunci' => 'HPP_FG_AKUN_FG',
                    'nama' => 'Persediaan Barang Jadi (FG)',
                    'desc' => 'Akumulasi HPP Pengemasan dikapitalisasi ke stok FG',
                    'posisi' => 'DEBET',
                    'picker_title' => 'Persediaan Barang Jadi (FG) Siap Jual',
                    'fallback_code' => '1152',
                    'fallback_nama' => 'Persediaan Barang Jadi (FG)',
                    'default_urutan' => 1,
                ],
                'HPP_FG_AKUN_WIP' => [
                    'kunci' => 'HPP_FG_AKUN_WIP',
                    'nama' => 'Persediaan WIP / Keripik Curah',
                    'desc' => 'Pengeluaran keripik singkong curah dari gudang WIP',
                    'posisi' => 'KREDIT',
                    'picker_title' => 'Persediaan WIP / Keripik Curah Terpakai',
                    'fallback_code' => '1151',
                    'fallback_nama' => 'Persediaan WIP / Curah',
                    'default_urutan' => 2,
                ],
                'HPP_FG_AKUN_KEMASAN' => [
                    'kunci' => 'HPP_FG_AKUN_KEMASAN',
                    'nama' => 'Persediaan Bahan Kemasan & Dus',
                    'desc' => 'Pengeluaran kemasan primer, karton dus & lakban',
                    'posisi' => 'KREDIT',
                    'picker_title' => 'Persediaan Bahan Kemasan, Karton & Lakban',
                    'fallback_code' => '1153',
                    'fallback_nama' => 'Persediaan Bahan Kemasan & Dus',
                    'default_urutan' => 3,
                ],
                'HPP_FG_AKUN_TENAGA_KERJA' => [
                    'kunci' => 'HPP_FG_AKUN_TENAGA_KERJA',
                    'nama' => 'Upah Tenaga Kerja Kemas (BTKL)',
                    'desc' => 'Kewajiban upah borongan / harian regu pengemasan',
                    'posisi' => 'KREDIT',
                    'picker_title' => 'Upah Tenaga Kerja Kemas (BTKL Kemas)',
                    'fallback_code' => '2102',
                    'fallback_nama' => 'Upah Tenaga Kerja (BTKL)',
                    'default_urutan' => 4,
                ],
                'HPP_FG_AKUN_OVERHEAD' => [
                    'kunci' => 'HPP_FG_AKUN_OVERHEAD',
                    'nama' => 'Biaya Overhead Pengemasan',
                    'desc' => 'Biaya penunjang operasional pengemasan barang jadi',
                    'posisi' => 'KREDIT',
                    'picker_title' => 'Biaya Lain-Lain & Overhead Pengemasan',
                    'fallback_code' => '5103',
                    'fallback_nama' => 'Biaya Overhead Pengemasan',
                    'default_urutan' => 5,
                ],
            ];

            $fgRows = collect($fgDefs)->map(function ($def, $kunci) use ($fgSettings, $coaList) {
                $setting = $fgSettings[$kunci] ?? null;
                $selectedCoaId = old('settings.' . $kunci, $setting?->nilai_coa_id);
                $coa = $selectedCoaId ? $coaList->firstWhere('coa_id', (int) $selectedCoaId) : null;
                $def['setting'] = $setting;
                $def['coa_id'] = $selectedCoaId;
                $def['kode_akun'] = $coa->kode_akun ?? $def['fallback_code'];
                $def['nama_akun'] = $coa->nama_akun ?? $def['fallback_nama'];
                $def['urutan'] = (int) old('urutan.' . $kunci, $setting->urutan ?? $def['default_urutan']);
                return $def;
            })->sortBy('urutan')->values();
        @endphp
        <div class="tab-content" id="tab-hpp-fg">
            <div class="workbench-dual-container">
                <div class="rules-card-container">
                    <div class="rules-card-header">
                        <div>
                            <div class="rules-header-title">
                                <h2>Aturan Akun Jurnal HPP Barang Jadi (FG)</h2>
                            </div>
                            <div class="rules-header-desc">Pemetaan rekening akun COA untuk posting jurnal otomatis HPP Barang Jadi. Rekening akun dipilih via tombol COA.</div>
                        </div>
                        <span class="rules-counter-badge">{{ $fgRows->count() }} Komponen</span>
                    </div>

                    <div class="rules-rows-wrap" id="wrap_rules_HPP_FG">
                        @foreach($fgRows as $idx => $r)
                        <div class="rule-row-box" data-kunci="{{ $r['kunci'] }}">
                            <div class="rule-reorder-col">
                                <span class="row-seq-badge">#{{ $idx + 1 }}</span>
                                <input type="hidden" name="urutan[{{ $r['kunci'] }}]" class="input-row-urutan" value="{{ $idx + 1 }}">
                            </div>

                            <div class="rule-meta-info">
                                <span class="rule-comp-title">{{ $r['nama'] }}</span>
                                <span class="rule-comp-desc">{{ $r['desc'] }}</span>
                            </div>

                            <div class="rule-pos-col">
                                <span class="rule-side-badge {{ strtolower($r['posisi']) }}">{{ $r['posisi'] }}</span>
                            </div>

                            <div class="rule-coa-action">
                                <input type="hidden" name="settings[{{ $r['kunci'] }}]" id="input_{{ $r['kunci'] }}" value="{{ $r['coa_id'] }}">
                                <button type="button" class="btn-pick-coa" id="btn_coa_{{ $r['kunci'] }}" onclick="openCoaModalPicker('{{ $r['kunci'] }}', '{{ addslashes($r['picker_title']) }}')">
                                    <div class="coa-pick-main">
                                        <span class="coa-badge-code" id="badge_{{ $r['kunci'] }}">{{ $r['kode_akun'] }}</span>
                                        <span class="coa-name-text" id="name_{{ $r['kunci'] }}">{{ $r['nama_akun'] }}</span>
                                    </div>
                                    <span class="coa-pick-tag">
                                        <span>Pilih</span>
                                        <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                                    </span>
                                </button>
                            </div>
                        </div>
                        @endforeach
                    </div>

                    <div class="rules-tax-banner">
                        <div class="tax-banner-left">
                            <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24" class="tax-banner-icon">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                            <div>
                                <div class="tax-banner-title">Akun Pajak (PPN Keluaran &amp; PPh)</div>
                                <div class="tax-banner-desc">Akun COA untuk PPN Keluaran dan PPh Penjualan dikelola langsung di menu <strong>Master Pajak</strong>.</div>
                            </div>
                        </div>
                        <a href="{{ route('master.pajak.index') }}" target="_blank" rel="noopener" class="btn-tax-link">
                            <span>Buka Master Pajak</span>
                            <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                        </a>
                    </div>
                </div>

                <div class="simulator-card-container">
                    <div class="format-box-wrap">
                        <div class="format-box-header">
                            <span class="format-box-title">Susunan Narasi Jurnal</span>
                            <span class="format-box-sub">Template Otomatis</span>
                        </div>

                        <div class="preset-options-list">
                            <label class="preset-card-item {{ (!$isFgCustom && $fgTemplateVal === $fgPresetStandard) ? 'selected' : '' }}">
                                <input type="radio" name="preset_fg" value="{{ $fgPresetStandard }}" {{ (!$isFgCustom && $fgTemplateVal === $fgPresetStandard) ? 'checked' : '' }}>
                                <div>
                                    <div class="preset-item-title">Format Lengkap (Tanpa Nomor Pengemasan)</div>
                                    <div class="preset-item-desc">Tanggal kemas, nama barang jadi, hasil karton &amp; total pcs.</div>
                                </div>
                            </label>

                            <label class="preset-card-item {{ (!$isFgCustom && $fgTemplateVal === $fgPresetWithPack) ? 'selected' : '' }}">
                                <input type="radio" name="preset_fg" value="{{ $fgPresetWithPack }}" {{ (!$isFgCustom && $fgTemplateVal === $fgPresetWithPack) ? 'checked' : '' }}>
                                <div>
                                    <div class="preset-item-title">Format Lengkap (Dengan Nomor Pengemasan)</div>
                                    <div class="preset-item-desc">Menyertakan tanggal kemas, nama barang jadi, hasil, dan nomor dokumen pengemasan.</div>
                                </div>
                            </label>

                            <label class="preset-card-item {{ (!$isFgCustom && $fgTemplateVal === $fgPresetSimple) ? 'selected' : '' }}">
                                <input type="radio" name="preset_fg" value="{{ $fgPresetSimple }}" {{ (!$isFgCustom && $fgTemplateVal === $fgPresetSimple) ? 'checked' : '' }}>
                                <div>
                                    <div class="preset-item-title">Format Nomor Batch</div>
                                    <div class="preset-item-desc">Tanggal kemas, nama barang jadi, dan nomor batch produksi.</div>
                                </div>
                            </label>

                            <label class="preset-card-item {{ $isFgCustom ? 'selected' : '' }}">
                                <input type="radio" name="preset_fg" value="CUSTOM" {{ $isFgCustom ? 'checked' : '' }}>
                                <div>
                                    <div class="preset-item-title">Kustom Manual</div>
                                    <div class="preset-item-desc">Tulis kalimat bebas dengan variabel cepat.</div>
                                </div>
                            </label>
                        </div>

                        <div class="custom-input-wrap" id="customBox_HPP_FG" style="{{ $isFgCustom ? '' : 'display: none;' }}">
                            <div class="custom-input-top">
                                <span class="custom-input-heading">Variabel Cepat:</span>
                                <div class="quick-chips-group">
                                    <button type="button" class="quick-chip-btn" data-target="setting_HPP_FG_TEMPLATE_KET" data-tag="{tgl}">+ Tanggal</button>
                                    <button type="button" class="quick-chip-btn" data-target="setting_HPP_FG_TEMPLATE_KET" data-tag="{barang_jadi}">+ Nama FG</button>
                                    <button type="button" class="quick-chip-btn" data-target="setting_HPP_FG_TEMPLATE_KET" data-tag="{hasil_karton}">+ Karton</button>
                                    <button type="button" class="quick-chip-btn" data-target="setting_HPP_FG_TEMPLATE_KET" data-tag="{hasil_pcs}">+ Pcs</button>
                                    <button type="button" class="quick-chip-btn" data-target="setting_HPP_FG_TEMPLATE_KET" data-tag="{batch_no}">+ Batch</button>
                                    <button type="button" class="quick-chip-btn" data-target="setting_HPP_FG_TEMPLATE_KET" data-tag="{no_pack}">+ No Pengemasan</button>
                                    <button type="button" class="quick-chip-btn" data-target="setting_HPP_FG_TEMPLATE_KET" data-tag="{no_spk}">+ No SPK</button>
                                    <button type="button" class="quick-chip-btn" data-target="setting_HPP_FG_TEMPLATE_KET" data-tag="{entitas}">+ Entitas</button>
                                    <button type="button" class="quick-chip-btn" data-target="setting_HPP_FG_TEMPLATE_KET" data-tag="{jml_dok}">+ Jml Dokumen</button>
                                </div>
                            </div>
                            <input type="text" name="settings[HPP_FG_TEMPLATE_KET]" id="setting_HPP_FG_TEMPLATE_KET" class="template-text-field" value="{{ $fgTemplateVal }}" placeholder="Ketik format keterangan...">
                        </div>
                    </div>

                    <div class="voucher-slip-card">
                        <div class="voucher-card-top">
                            <div class="voucher-top-left">
                                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                <span class="voucher-top-heading">Simulasi Posisi Jurnal Umum (Urutan Pembukuan)</span>
                            </div>
                            <span class="voucher-live-dot"><span class="live-dot-indicator"></span>LIVE UPDATE</span>
                        </div>

                        <div class="voucher-card-inner">
                            <div class="voucher-narasi-container">
                                <div class="voucher-narasi-caption">Keterangan Narasi Jurnal:</div>
                                <div class="voucher-narasi-value" id="preview_HPP_FG_TEMPLATE_KET">-</div>
                            </div>

                            <table class="voucher-ledger-table" id="slip_table_HPP_FG">
                                <thead>
                                    <tr>
                                        <th style="width: 28px;" aria-label="Urutan"></th>
                                        <th style="width: 22%;">Posisi</th>
                                        <th style="width: calc(78% - 28px);">Rekening Akun Buku Besar</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($fgRows as $r)
                                    <tr data-kunci="{{ $r['kunci'] }}" data-slip-kunci="{{ $r['kunci'] }}" draggable="true">
                                        <td class="slip-drag-col">
                                            <span class="slip-drag-handle" title="Geser untuk mengatur urutan baris jurnal">
                                                <svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><circle cx="9" cy="6" r="1.5"/><circle cx="15" cy="6" r="1.5"/><circle cx="9" cy="12" r="1.5"/><circle cx="15" cy="12" r="1.5"/><circle cx="9" cy="18" r="1.5"/><circle cx="15" cy="18" r="1.5"/></svg>
                                            </span>
                                        </td>
                                        <td><span class="slip-pos-badge {{ strtolower($r['posisi']) }}">{{ $r['posisi'] }}</span></td>
                                        <td class="slip-coa-text"><span class="slip-coa-code" id="slip_badge_{{ $r['kunci'] }}">{{ $r['kode_akun'] }}</span> &middot; <span id="slip_name_{{ $r['kunci'] }}">{{ $r['nama_akun'] }}</span></td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        <div class="voucher-card-footer">
                            <span>Geser baris slip untuk mengatur urutan baris jurnal</span>
                            <span>FG Balado &middot; 150 Karton (6.000 Pcs)</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- ==================================================================
             TAB 3: PEMBELIAN (GRN)
             ================================================================== --}}
        @php
            $apSettings = $settingsGrouped->get('PEMBELIAN', collect())->keyBy('kunci');
            $apTemplateVal = old('settings.PEMBELIAN_TEMPLATE_KET', $apSettings['PEMBELIAN_TEMPLATE_KET']->nilai_text ?? '{supplier} - {qty} {satuan} {nama_barang} @{harga}');
            $apPresetStandard = '{supplier} - {qty} {satuan} {nama_barang} @{harga}';
            $apPresetSimple = '{supplier} - Faktur {no_faktur}';
            $isApCustom = ($apTemplateVal !== $apPresetStandard && $apTemplateVal !== $apPresetSimple);

            // Akun pajak (PEMBELIAN_AKUN_PPN_MASUKAN & PEMBELIAN_AKUN_PPH_*) dikelola satu pintu di Master Pajak (MstPajak),
            // namun tetap dipertahankan di database sebagai fallback HutangService.
            $apDefs = [
                'PEMBELIAN_AKUN_PERSEDIAAN' => [
                    'kunci' => 'PEMBELIAN_AKUN_PERSEDIAAN',
                    'nama' => 'Persediaan Bahan Baku Masuk',
                    'desc' => 'Singkong segar / bahan mentah (DPP sebelum pajak)',
                    'posisi' => 'DEBET',
                    'picker_title' => 'Persediaan Bahan Baku Masuk',
                    'fallback_code' => '1150',
                    'fallback_nama' => 'Persediaan Bahan Baku',
                    'default_urutan' => 1,
                ],
                'PEMBELIAN_AKUN_PENOLONG' => [
                    'kunci' => 'PEMBELIAN_AKUN_PENOLONG',
                    'nama' => 'Persediaan Bahan Penolong & Kemasan',
                    'desc' => 'Minyak, bumbu, dus karton, lakban (DPP sebelum pajak)',
                    'posisi' => 'DEBET',
                    'picker_title' => 'Persediaan Bahan Penolong & Kemasan Masuk',
                    'fallback_code' => '1153',
                    'fallback_nama' => 'Persediaan Bahan Penolong',
                    'default_urutan' => 2,
                ],
                'PEMBELIAN_AKUN_ONGKIR' => [
                    'kunci' => 'PEMBELIAN_AKUN_ONGKIR',
                    'nama' => 'Ongkos Angkut / Biaya Kirim',
                    'desc' => 'Beban ekspedisi pengiriman yang ditagihkan supplier',
                    'posisi' => 'DEBET',
                    'picker_title' => 'Ongkos Angkut / Biaya Kirim Pembelian',
                    'fallback_code' => '6112',
                    'fallback_nama' => 'Ongkos Angkut Pembelian',
                    'default_urutan' => 3,
                ],
                'PEMBELIAN_AKUN_UANG_MUKA' => [
                    'kunci' => 'PEMBELIAN_AKUN_UANG_MUKA',
                    'nama' => 'Penyelesaian Uang Muka (DP)',
                    'desc' => 'Pengurang hutang dari saldo uang muka yang telah disetor',
                    'posisi' => 'KREDIT',
                    'picker_title' => 'Penyelesaian Uang Muka Pembelian (DP)',
                    'fallback_code' => '1122',
                    'fallback_nama' => 'Penyelesaian Uang Muka (DP)',
                    'default_urutan' => 4,
                ],
                'PEMBELIAN_AKUN_HUTANG' => [
                    'kunci' => 'PEMBELIAN_AKUN_HUTANG',
                    'nama' => 'Hutang Usaha ke Supplier',
                    'desc' => 'Kewajiban tagihan faktur yang jatuh tempo',
                    'posisi' => 'KREDIT',
                    'picker_title' => 'Hutang Usaha ke Supplier',
                    'fallback_code' => '2100',
                    'fallback_nama' => 'Hutang Usaha Supplier',
                    'default_urutan' => 5,
                ],
            ];

            $apRows = collect($apDefs)->map(function ($def, $kunci) use ($apSettings, $coaList) {
                $setting = $apSettings[$kunci] ?? null;
                $selectedCoaId = old('settings.' . $kunci, $setting?->nilai_coa_id);
                $coa = $selectedCoaId ? $coaList->firstWhere('coa_id', (int) $selectedCoaId) : null;
                $def['setting'] = $setting;
                $def['coa_id'] = $selectedCoaId;
                $def['kode_akun'] = $coa->kode_akun ?? $def['fallback_code'];
                $def['nama_akun'] = $coa->nama_akun ?? $def['fallback_nama'];
                $def['urutan'] = (int) old('urutan.' . $kunci, $setting->urutan ?? $def['default_urutan']);
                return $def;
            })->sortBy('urutan')->values();

            $apTaxSlipRows = collect([
                [
                    'kunci' => 'PEMBELIAN_AKUN_PPN_MASUKAN',
                    'posisi' => 'DEBET',
                    'kode_akun' => 'PPN Masukan',
                    'nama_akun' => 'Mengikuti Master Pajak',
                    'is_master_pajak' => true,
                    'urutan' => (int) old('urutan.PEMBELIAN_AKUN_PPN_MASUKAN', ($apSettings['PEMBELIAN_AKUN_PPN_MASUKAN'] ?? null)?->urutan ?? 6),
                ],
                [
                    'kunci' => 'PEMBELIAN_AKUN_PPH_22',
                    'posisi' => 'KREDIT',
                    'kode_akun' => 'Hutang Pajak PPh',
                    'nama_akun' => 'Mengikuti Master Pajak',
                    'is_master_pajak' => true,
                    'urutan' => (int) old('urutan.PEMBELIAN_AKUN_PPH_22', ($apSettings['PEMBELIAN_AKUN_PPH_22'] ?? null)?->urutan ?? 7),
                ],
            ]);

            $apSlipRows = $apRows->map(function ($r) {
                $r['is_master_pajak'] = false;
                return $r;
            })->concat($apTaxSlipRows)->sortBy('urutan')->values();
        @endphp
        <div class="tab-content" id="tab-pembelian">
            <div class="workbench-dual-container">
                <div class="rules-card-container">
                    <div class="rules-card-header">
                        <div>
                            <div class="rules-header-title">
                                <h2>Aturan Akun Pembelian (GRN)</h2>
                            </div>
                            <div class="rules-header-desc">Pemetaan rekening akun COA untuk transaksi pembelian (GRN). Rekening akun dipilih via tombol COA.</div>
                        </div>
                        <span class="rules-counter-badge">{{ $apRows->count() }} Komponen</span>
                    </div>

                    <div class="rules-rows-wrap" id="wrap_rules_PEMBELIAN">
                        @foreach($apRows as $idx => $r)
                        <div class="rule-row-box" data-kunci="{{ $r['kunci'] }}">
                            <div class="rule-reorder-col">
                                <span class="row-seq-badge">#{{ $idx + 1 }}</span>
                                <input type="hidden" name="urutan[{{ $r['kunci'] }}]" class="input-row-urutan" value="{{ $idx + 1 }}">
                            </div>

                            <div class="rule-meta-info">
                                <span class="rule-comp-title">{{ $r['nama'] }}</span>
                                <span class="rule-comp-desc">{{ $r['desc'] }}</span>
                            </div>

                            <div class="rule-pos-col">
                                <span class="rule-side-badge {{ strtolower($r['posisi']) }}">{{ $r['posisi'] }}</span>
                            </div>

                            <div class="rule-coa-action">
                                <input type="hidden" name="settings[{{ $r['kunci'] }}]" id="input_{{ $r['kunci'] }}" value="{{ $r['coa_id'] }}">
                                <button type="button" class="btn-pick-coa" id="btn_coa_{{ $r['kunci'] }}" onclick="openCoaModalPicker('{{ $r['kunci'] }}', '{{ addslashes($r['picker_title']) }}')">
                                    <div class="coa-pick-main">
                                        <span class="coa-badge-code" id="badge_{{ $r['kunci'] }}">{{ $r['kode_akun'] }}</span>
                                        <span class="coa-name-text" id="name_{{ $r['kunci'] }}">{{ $r['nama_akun'] }}</span>
                                    </div>
                                    <span class="coa-pick-tag">
                                        <span>Pilih</span>
                                        <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                                    </span>
                                </button>
                            </div>
                        </div>
                        @endforeach
                    </div>

                    <div class="rules-tax-banner">
                        <div class="tax-banner-left">
                            <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24" class="tax-banner-icon">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                            <div>
                                <div class="tax-banner-title">Akun Pajak (PPN &amp; PPh)</div>
                                <div class="tax-banner-desc">Akun COA untuk PPN Masukan dan PPh (21, 22, 23, 4(2)) dikelola langsung di menu <strong>Master Pajak</strong>.</div>
                            </div>
                        </div>
                        <a href="{{ route('master.pajak.index') }}" target="_blank" rel="noopener" class="btn-tax-link">
                            <span>Buka Master Pajak</span>
                            <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                        </a>
                    </div>
                </div>

                <div class="simulator-card-container">
                    <div class="format-box-wrap">
                        <div class="format-box-header">
                            <span class="format-box-title">Susunan Narasi Jurnal</span>
                            <span class="format-box-sub">Template Otomatis</span>
                        </div>

                        <div class="preset-options-list">
                            <label class="preset-card-item {{ (!$isApCustom && $apTemplateVal === $apPresetStandard) ? 'selected' : '' }}">
                                <input type="radio" name="preset_ap" value="{{ $apPresetStandard }}" {{ (!$isApCustom && $apTemplateVal === $apPresetStandard) ? 'checked' : '' }}>
                                <div>
                                    <div class="preset-item-title">Format Lengkap (Rekomendasi)</div>
                                    <div class="preset-item-desc">Supplier, kuantitas barang, dan harga satuan.</div>
                                </div>
                            </label>

                            <label class="preset-card-item {{ (!$isApCustom && $apTemplateVal === $apPresetSimple) ? 'selected' : '' }}">
                                <input type="radio" name="preset_ap" value="{{ $apPresetSimple }}" {{ (!$isApCustom && $apTemplateVal === $apPresetSimple) ? 'checked' : '' }}>
                                <div>
                                    <div class="preset-item-title">Format Ringkas Faktur</div>
                                    <div class="preset-item-desc">Hanya nama supplier dan nomor faktur tagihan.</div>
                                </div>
                            </label>

                            <label class="preset-card-item {{ $isApCustom ? 'selected' : '' }}">
                                <input type="radio" name="preset_ap" value="CUSTOM" {{ $isApCustom ? 'checked' : '' }}>
                                <div>
                                    <div class="preset-item-title">Kustom Manual</div>
                                    <div class="preset-item-desc">Tulis kalimat bebas dengan variabel cepat.</div>
                                </div>
                            </label>
                        </div>

                        <div class="custom-input-wrap" id="customBox_PEMBELIAN" style="{{ $isApCustom ? '' : 'display: none;' }}">
                            <div class="custom-input-top">
                                <span class="custom-input-heading">Variabel Cepat:</span>
                                <div class="quick-chips-group">
                                    <button type="button" class="quick-chip-btn" data-target="setting_PEMBELIAN_TEMPLATE_KET" data-tag="{supplier}">+ Supplier</button>
                                    <button type="button" class="quick-chip-btn" data-target="setting_PEMBELIAN_TEMPLATE_KET" data-tag="{nama_barang}">+ Barang</button>
                                    <button type="button" class="quick-chip-btn" data-target="setting_PEMBELIAN_TEMPLATE_KET" data-tag="{qty}">+ Qty</button>
                                    <button type="button" class="quick-chip-btn" data-target="setting_PEMBELIAN_TEMPLATE_KET" data-tag="{satuan}">+ Satuan</button>
                                    <button type="button" class="quick-chip-btn" data-target="setting_PEMBELIAN_TEMPLATE_KET" data-tag="{harga}">+ Harga</button>
                                    <button type="button" class="quick-chip-btn" data-target="setting_PEMBELIAN_TEMPLATE_KET" data-tag="{no_faktur}">+ No Faktur</button>
                                </div>
                            </div>
                            <input type="text" name="settings[PEMBELIAN_TEMPLATE_KET]" id="setting_PEMBELIAN_TEMPLATE_KET" class="template-text-field" value="{{ $apTemplateVal }}" placeholder="Ketik format keterangan...">
                        </div>
                    </div>

                    <div class="voucher-slip-card">
                        <div class="voucher-card-top">
                            <div class="voucher-top-left">
                                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                <span class="voucher-top-heading">Simulasi Posisi Jurnal Umum (Urutan Pembukuan)</span>
                            </div>
                            <span class="voucher-live-dot"><span class="live-dot-indicator"></span>LIVE UPDATE</span>
                        </div>

                        <div class="voucher-card-inner">
                            <div class="voucher-narasi-container">
                                <div class="voucher-narasi-caption">Keterangan Narasi Jurnal:</div>
                                <div class="voucher-narasi-value" id="preview_PEMBELIAN_TEMPLATE_KET">-</div>
                            </div>

                            <table class="voucher-ledger-table" id="slip_table_PEMBELIAN">
                                <thead>
                                    <tr>
                                        <th style="width: 28px;" aria-label="Urutan"></th>
                                        <th style="width: 22%;">Posisi</th>
                                        <th style="width: calc(78% - 28px);">Rekening Akun Buku Besar</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($apSlipRows as $idx => $r)
                                    <tr data-kunci="{{ $r['kunci'] }}" data-slip-kunci="{{ $r['kunci'] }}" draggable="true">
                                        <td class="slip-drag-col">
                                            <span class="slip-drag-handle" title="Geser untuk mengatur urutan baris jurnal">
                                                <svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><circle cx="9" cy="6" r="1.5"/><circle cx="15" cy="6" r="1.5"/><circle cx="9" cy="12" r="1.5"/><circle cx="15" cy="12" r="1.5"/><circle cx="9" cy="18" r="1.5"/><circle cx="15" cy="18" r="1.5"/></svg>
                                            </span>
                                            @if(!empty($r['is_master_pajak']))
                                                <input type="hidden" name="urutan[{{ $r['kunci'] }}]" class="input-row-urutan" value="{{ $idx + 1 }}">
                                            @endif
                                        </td>
                                        <td><span class="slip-pos-badge {{ strtolower($r['posisi']) }}">{{ $r['posisi'] }}</span></td>
                                        <td class="slip-coa-text">
                                            @if(!empty($r['is_master_pajak']))
                                                <span class="slip-coa-code">{{ $r['kode_akun'] }}</span> &middot; <span>{{ $r['nama_akun'] }}</span>
                                            @else
                                                <span class="slip-coa-code" id="slip_badge_{{ $r['kunci'] }}">{{ $r['kode_akun'] }}</span> &middot; <span id="slip_name_{{ $r['kunci'] }}">{{ $r['nama_akun'] }}</span>
                                            @endif
                                        </td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        <div class="voucher-card-footer">
                            <span>Geser baris slip untuk mengatur urutan baris jurnal</span>
                            <span>PPN &amp; PPh mengikuti Master Pajak</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- ==================================================================
             TAB 4: TAGIHAN GAS (CNG)
             ================================================================== --}}
        @php
            $gasSettings = $settingsGrouped->get('UTILITAS_GAS', collect())->keyBy('kunci');
            $gasTemplateVal = old('settings.UTILITAS_GAS_TEMPLATE_KET', $gasSettings['UTILITAS_GAS_TEMPLATE_KET']->nilai_text ?? '{periode} ({pabrik}) - {no_faktur} - {supplier}');
            $gasPresetStandard = '{periode} ({pabrik}) - {no_faktur} - {supplier}';
            $gasPresetSimple = '{periode} - {supplier} ({no_faktur})';
            $isGasCustom = ($gasTemplateVal !== $gasPresetStandard && $gasTemplateVal !== $gasPresetSimple);

            $gasDefs = [
                'PEMBELIAN_AKUN_AKRUAL_GAS' => [
                    'kunci' => 'PEMBELIAN_AKUN_AKRUAL_GAS',
                    'nama' => 'Akrual Tagihan Gas CNG Bulanan',
                    'desc' => 'Membalik akrual pemakaian gas CNG harian saat tagihan bulanan diverifikasi',
                    'posisi' => 'DEBET',
                    'picker_title' => 'Akrual Tagihan Gas CNG Bulanan',
                    'fallback_code' => '2100',
                    'fallback_nama' => 'Akrual Pemakaian Gas CNG',
                    'default_urutan' => 1,
                ],
                'UTILITAS_AKUN_SELISIH_GAS' => [
                    'kunci' => 'UTILITAS_AKUN_SELISIH_GAS',
                    'nama' => 'Selisih Penyesuaian Tagihan Gas CNG',
                    'desc' => 'Selisih antara estimasi akrual harian gas dengan realisasi tagihan bulanan vendor',
                    'posisi' => 'DEBET/KREDIT',
                    'picker_title' => 'Selisih Penyesuaian Tagihan Gas CNG',
                    'fallback_code' => '5102',
                    'fallback_nama' => 'Selisih Biaya Gas CNG',
                    'default_urutan' => 2,
                ],
            ];

            $gasRows = collect($gasDefs)->map(function ($def, $kunci) use ($gasSettings, $coaList) {
                $setting = $gasSettings[$kunci] ?? null;
                $selectedCoaId = old('settings.' . $kunci, $setting?->nilai_coa_id);
                $coa = $selectedCoaId ? $coaList->firstWhere('coa_id', (int) $selectedCoaId) : null;
                $def['setting'] = $setting;
                $def['coa_id'] = $selectedCoaId;
                $def['kode_akun'] = $coa->kode_akun ?? $def['fallback_code'];
                $def['nama_akun'] = $coa->nama_akun ?? $def['fallback_nama'];
                $def['urutan'] = (int) old('urutan.' . $kunci, $setting->urutan ?? $def['default_urutan']);
                return $def;
            })->sortBy('urutan')->values();
        @endphp
        <div class="tab-content" id="tab-gas">
            <div class="workbench-dual-container">
                <div class="rules-card-container">
                    <div class="rules-card-header">
                        <div>
                            <div class="rules-header-title">
                                <h2>Aturan Akun Tagihan Gas (CNG)</h2>
                            </div>
                            <div class="rules-header-desc">Pemetaan akun pembalikan akrual harian dan selisih realisasi tagihan gas CNG bulanan.</div>
                        </div>
                        <span class="rules-counter-badge">{{ $gasRows->count() }} Komponen</span>
                    </div>

                    <div class="rules-rows-wrap" id="wrap_rules_UTILITAS_GAS">
                        @foreach($gasRows as $idx => $r)
                        @php
                            $posClass = $r['posisi'] === 'DEBET' ? 'debet' : ($r['posisi'] === 'KREDIT' ? 'kredit' : 'penyesuaian');
                        @endphp
                        <div class="rule-row-box" data-kunci="{{ $r['kunci'] }}">
                            <div class="rule-reorder-col">
                                <span class="row-seq-badge">#{{ $idx + 1 }}</span>
                                <input type="hidden" name="urutan[{{ $r['kunci'] }}]" class="input-row-urutan" value="{{ $idx + 1 }}">
                            </div>

                            <div class="rule-meta-info">
                                <span class="rule-comp-title">{{ $r['nama'] }}</span>
                                <span class="rule-comp-desc">{{ $r['desc'] }}</span>
                            </div>

                            <div class="rule-pos-col">
                                <span class="rule-side-badge {{ $posClass }}">{{ $r['posisi'] }}</span>
                            </div>

                            <div class="rule-coa-action">
                                <input type="hidden" name="settings[{{ $r['kunci'] }}]" id="input_{{ $r['kunci'] }}" value="{{ $r['coa_id'] }}">
                                <button type="button" class="btn-pick-coa" id="btn_coa_{{ $r['kunci'] }}" onclick="openCoaModalPicker('{{ $r['kunci'] }}', '{{ addslashes($r['picker_title']) }}')">
                                    <div class="coa-pick-main">
                                        <span class="coa-badge-code" id="badge_{{ $r['kunci'] }}">{{ $r['kode_akun'] }}</span>
                                        <span class="coa-name-text" id="name_{{ $r['kunci'] }}">{{ $r['nama_akun'] }}</span>
                                    </div>
                                    <span class="coa-pick-tag">
                                        <span>Pilih</span>
                                        <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                                    </span>
                                </button>
                            </div>
                        </div>
                        @endforeach
                    </div>

                    <div class="rules-tax-banner">
                        <div class="tax-banner-left">
                            <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24" class="tax-banner-icon">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                            <div>
                                <div class="tax-banner-title">Akun Pajak (PPN Keluaran &amp; PPh)</div>
                                <div class="tax-banner-desc">Akun COA untuk PPN Keluaran dan PPh Penjualan dikelola langsung di menu <strong>Master Pajak</strong>.</div>
                            </div>
                        </div>
                        <a href="{{ route('master.pajak.index') }}" target="_blank" rel="noopener" class="btn-tax-link">
                            <span>Buka Master Pajak</span>
                            <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                        </a>
                    </div>
                </div>

                <div class="simulator-card-container">
                    <div class="format-box-wrap">
                        <div class="format-box-header">
                            <span class="format-box-title">Susunan Narasi Jurnal</span>
                            <span class="format-box-sub">Template Otomatis</span>
                        </div>

                        <div class="preset-options-list">
                            <label class="preset-card-item {{ (!$isGasCustom && $gasTemplateVal === $gasPresetStandard) ? 'selected' : '' }}">
                                <input type="radio" name="preset_gas" value="{{ $gasPresetStandard }}" {{ (!$isGasCustom && $gasTemplateVal === $gasPresetStandard) ? 'checked' : '' }}>
                                <div>
                                    <div class="preset-item-title">Format Lengkap (Rekomendasi)</div>
                                    <div class="preset-item-desc">Periode, lokasi pabrik, nomor faktur, dan nama vendor gas.</div>
                                </div>
                            </label>

                            <label class="preset-card-item {{ (!$isGasCustom && $gasTemplateVal === $gasPresetSimple) ? 'selected' : '' }}">
                                <input type="radio" name="preset_gas" value="{{ $gasPresetSimple }}" {{ (!$isGasCustom && $gasTemplateVal === $gasPresetSimple) ? 'checked' : '' }}>
                                <div>
                                    <div class="preset-item-title">Format Ringkas Tagihan</div>
                                    <div class="preset-item-desc">Periode pemakaian, nama vendor, dan nomor faktur.</div>
                                </div>
                            </label>

                            <label class="preset-card-item {{ $isGasCustom ? 'selected' : '' }}">
                                <input type="radio" name="preset_gas" value="CUSTOM" {{ $isGasCustom ? 'checked' : '' }}>
                                <div>
                                    <div class="preset-item-title">Kustom Manual</div>
                                    <div class="preset-item-desc">Tulis kalimat bebas dengan variabel cepat.</div>
                                </div>
                            </label>
                        </div>

                        <div class="custom-input-wrap" id="customBox_UTILITAS_GAS" style="{{ $isGasCustom ? '' : 'display: none;' }}">
                            <div class="custom-input-top">
                                <span class="custom-input-heading">Variabel Cepat:</span>
                                <div class="quick-chips-group">
                                    <button type="button" class="quick-chip-btn" data-target="setting_UTILITAS_GAS_TEMPLATE_KET" data-tag="{periode}">+ Periode</button>
                                    <button type="button" class="quick-chip-btn" data-target="setting_UTILITAS_GAS_TEMPLATE_KET" data-tag="{pabrik}">+ Pabrik</button>
                                    <button type="button" class="quick-chip-btn" data-target="setting_UTILITAS_GAS_TEMPLATE_KET" data-tag="{no_faktur}">+ No Faktur</button>
                                    <button type="button" class="quick-chip-btn" data-target="setting_UTILITAS_GAS_TEMPLATE_KET" data-tag="{supplier}">+ Supplier</button>
                                </div>
                            </div>
                            <input type="text" name="settings[UTILITAS_GAS_TEMPLATE_KET]" id="setting_UTILITAS_GAS_TEMPLATE_KET" class="template-text-field" value="{{ $gasTemplateVal }}" placeholder="Ketik format keterangan...">
                        </div>
                    </div>

                    <div class="voucher-slip-card">
                        <div class="voucher-card-top">
                            <div class="voucher-top-left">
                                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                <span class="voucher-top-heading">Simulasi Posisi Jurnal Tagihan Gas (CNG)</span>
                            </div>
                            <span class="voucher-live-dot"><span class="live-dot-indicator"></span>LIVE UPDATE</span>
                        </div>

                        <div class="voucher-card-inner">
                            <div class="voucher-narasi-container">
                                <div class="voucher-narasi-caption">Keterangan Narasi Jurnal:</div>
                                <div class="voucher-narasi-value" id="preview_UTILITAS_GAS_TEMPLATE_KET">-</div>
                            </div>

                            <table class="voucher-ledger-table" id="slip_table_UTILITAS_GAS">
                                <thead>
                                    <tr>
                                        <th style="width: 28px;" aria-label="Urutan"></th>
                                        <th style="width: 22%;">Posisi</th>
                                        <th style="width: calc(78% - 28px);">Rekening Akun Buku Besar</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($gasRows as $r)
                                    @php
                                        $posClass = $r['posisi'] === 'DEBET' ? 'debet' : ($r['posisi'] === 'KREDIT' ? 'kredit' : 'penyesuaian');
                                    @endphp
                                    <tr data-kunci="{{ $r['kunci'] }}" data-slip-kunci="{{ $r['kunci'] }}" draggable="true">
                                        <td class="slip-drag-col">
                                            <span class="slip-drag-handle" title="Geser untuk mengatur urutan baris jurnal">
                                                <svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><circle cx="9" cy="6" r="1.5"/><circle cx="15" cy="6" r="1.5"/><circle cx="9" cy="12" r="1.5"/><circle cx="15" cy="12" r="1.5"/><circle cx="9" cy="18" r="1.5"/><circle cx="15" cy="18" r="1.5"/></svg>
                                            </span>
                                        </td>
                                        <td><span class="slip-pos-badge {{ $posClass }}">{{ $r['posisi'] }}</span></td>
                                        <td class="slip-coa-text"><span class="slip-coa-code" id="slip_badge_{{ $r['kunci'] }}">{{ $r['kode_akun'] }}</span> &middot; <span id="slip_name_{{ $r['kunci'] }}">{{ $r['nama_akun'] }}</span></td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        <div class="voucher-card-footer">
                            <span>Geser baris slip untuk mengatur urutan baris jurnal</span>
                            <span>Hutang &amp; Pajak mengacu pada Tab Pembelian</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- ==================================================================
             TAB 5: PENJUALAN & PIUTANG
             ================================================================== --}}
        @php
            $salesSettings = $settingsGrouped->get('PENJUALAN', collect())->keyBy('kunci');
            $salesTemplateVal = old('settings.PENJUALAN_TEMPLATE_KET', $salesSettings['PENJUALAN_TEMPLATE_KET']->nilai_text ?? '{no_faktur} - {customer}');
            $salesPresetStandard = '{no_faktur} - {customer}';
            $salesPresetWithSo = '{no_faktur} ({no_so}) - {customer}';
            $salesPresetFull = 'Penjualan {no_faktur} - {customer} [{tgl_faktur}]';
            $isSalesCustom = ($salesTemplateVal !== $salesPresetStandard && $salesTemplateVal !== $salesPresetWithSo && $salesTemplateVal !== $salesPresetFull);

            $salesDefs = [
                'PIUTANG_USAHA' => [
                    'kunci' => 'PIUTANG_USAHA',
                    'nama' => 'Piutang Usaha / Dagang Pelanggan',
                    'desc' => 'Akun piutang usaha yang didebetkan saat faktur penjualan terbit dan dikreditkan saat pelunasan',
                    'posisi' => 'DEBET',
                    'picker_title' => 'Piutang Usaha / Dagang Pelanggan',
                    'fallback_code' => '1120',
                    'fallback_nama' => 'Piutang Dagang',
                    'default_urutan' => 1,
                ],
                'PENJUALAN_AKUN_DISKON' => [
                    'kunci' => 'PENJUALAN_AKUN_DISKON',
                    'nama' => 'Potongan Penjualan',
                    'desc' => 'Akun pengurang pendapatan atas diskon atau potongan penjualan pada faktur pelanggan',
                    'posisi' => 'DEBET',
                    'picker_title' => 'Potongan Penjualan',
                    'fallback_code' => '4102',
                    'fallback_nama' => 'Potongan Penjualan',
                    'default_urutan' => 2,
                ],
                'PENJUALAN_AKUN_PENDAPATAN' => [
                    'kunci' => 'PENJUALAN_AKUN_PENDAPATAN',
                    'nama' => 'Pendapatan Penjualan',
                    'desc' => 'Pengakuan pendapatan penjualan barang jadi dari faktur penjualan pelanggan',
                    'posisi' => 'KREDIT',
                    'picker_title' => 'Pendapatan Penjualan',
                    'fallback_code' => '4100',
                    'fallback_nama' => 'Pendapatan Usaha',
                    'default_urutan' => 3,
                ],
                'PENJUALAN_AKUN_HPP' => [
                    'kunci' => 'PENJUALAN_AKUN_HPP',
                    'nama' => 'Harga Pokok Penjualan (HPP)',
                    'desc' => 'Pengakuan beban pokok penjualan saat barang jadi dikirim ke pelanggan',
                    'posisi' => 'DEBET',
                    'picker_title' => 'Harga Pokok Penjualan (HPP)',
                    'fallback_code' => '5000',
                    'fallback_nama' => 'HPP',
                    'default_urutan' => 5,
                ],
                'PENJUALAN_AKUN_PERSEDIAAN_FG' => [
                    'kunci' => 'PENJUALAN_AKUN_PERSEDIAAN_FG',
                    'nama' => 'Persediaan Barang Jadi Keluar',
                    'desc' => 'Pengurangan nilai persediaan barang jadi (FG) dari gudang saat penjualan terealisasi',
                    'posisi' => 'KREDIT',
                    'picker_title' => 'Persediaan Barang Jadi Keluar (FG)',
                    'fallback_code' => '1152',
                    'fallback_nama' => 'Persediaan FG',
                    'default_urutan' => 6,
                ],
                'PENJUALAN_AKUN_RETUR' => [
                    'kunci' => 'PENJUALAN_AKUN_RETUR',
                    'nama' => 'Retur Penjualan',
                    'desc' => 'Akun pencatatan pengembalian barang atau retur penjualan dari pelanggan',
                    'posisi' => 'DEBET',
                    'picker_title' => 'Retur Penjualan',
                    'fallback_code' => '4101',
                    'fallback_nama' => 'Retur Penjualan',
                    'default_urutan' => 7,
                ],
            ];

            $salesRows = collect($salesDefs)->map(function ($def, $kunci) use ($salesSettings, $coaList) {
                $setting = $salesSettings[$kunci] ?? null;
                $selectedCoaId = old('settings.' . $kunci, $setting?->nilai_coa_id);
                $coa = $selectedCoaId ? $coaList->firstWhere('coa_id', (int) $selectedCoaId) : null;
                $def['setting'] = $setting;
                $def['coa_id'] = $selectedCoaId;
                $def['kode_akun'] = $coa->kode_akun ?? $def['fallback_code'];
                $def['nama_akun'] = $coa->nama_akun ?? $def['fallback_nama'];
                $def['urutan'] = (int) old('urutan.' . $kunci, $setting->urutan ?? $def['default_urutan']);
                return $def;
            })->sortBy('urutan')->values();

            $salesTaxSlipRows = collect([
                [
                    'kunci' => 'PENJUALAN_AKUN_PPN_KELUARAN',
                    'posisi' => 'KREDIT',
                    'kode_akun' => 'PPN Keluaran',
                    'nama_akun' => 'Mengikuti Master Pajak',
                    'is_master_pajak' => true,
                    'urutan' => (int) old('urutan.PENJUALAN_AKUN_PPN_KELUARAN', ($salesSettings['PENJUALAN_AKUN_PPN_KELUARAN'] ?? null)?->urutan ?? 4),
                ],
                [
                    'kunci' => 'PENJUALAN_AKUN_PPH',
                    'posisi' => 'DEBET',
                    'kode_akun' => 'Pajak PPh',
                    'nama_akun' => 'Mengikuti Master Pajak',
                    'is_master_pajak' => true,
                    'urutan' => (int) old('urutan.PENJUALAN_AKUN_PPH', ($salesSettings['PENJUALAN_AKUN_PPH'] ?? null)?->urutan ?? 8),
                ],
            ]);

            $salesSlipRows = $salesRows->map(function ($r) {
                $r['is_master_pajak'] = false;
                return $r;
            })->concat($salesTaxSlipRows)->sortBy('urutan')->values();
        @endphp
        <div class="tab-content" id="tab-penjualan" role="tabpanel">
            <div class="workbench-dual-container">
                <div class="rules-card-container">
                    <div class="rules-card-header">
                        <div>
                            <div class="rules-header-title">
                                <h2>Aturan Akun Jurnal Penjualan</h2>
                            </div>
                            <div class="rules-header-desc">Pemetaan rekening akun COA untuk posting jurnal otomatis faktur penjualan, HPP barang jadi, retur, dan pelunasan piutang.</div>
                        </div>
                        <span class="rules-counter-badge">{{ $salesRows->count() }} Komponen</span>
                    </div>

                    <div class="rules-rows-wrap" id="wrap_rules_PENJUALAN">
                        @foreach($salesRows as $idx => $r)
                        <div class="rule-row-box" data-kunci="{{ $r['kunci'] }}">
                            <div class="rule-reorder-col">
                                <span class="row-seq-badge">#{{ $idx + 1 }}</span>
                                <input type="hidden" name="urutan[{{ $r['kunci'] }}]" class="input-row-urutan" value="{{ $idx + 1 }}">
                            </div>

                            <div class="rule-meta-info">
                                <span class="rule-comp-title">{{ $r['nama'] }}</span>
                                <span class="rule-comp-desc">{{ $r['desc'] }}</span>
                            </div>

                            <div class="rule-pos-col">
                                <span class="rule-side-badge {{ strtolower($r['posisi']) }}">{{ $r['posisi'] }}</span>
                            </div>

                            <div class="rule-coa-action">
                                <input type="hidden" name="settings[{{ $r['kunci'] }}]" id="input_{{ $r['kunci'] }}" value="{{ $r['coa_id'] }}">
                                <button type="button" class="btn-pick-coa" id="btn_coa_{{ $r['kunci'] }}" onclick="openCoaModalPicker('{{ $r['kunci'] }}', '{{ addslashes($r['picker_title']) }}')">
                                    <div class="coa-pick-main">
                                        <span class="coa-badge-code" id="badge_{{ $r['kunci'] }}">{{ $r['kode_akun'] }}</span>
                                        <span class="coa-name-text" id="name_{{ $r['kunci'] }}">{{ $r['nama_akun'] }}</span>
                                    </div>
                                    <span class="coa-pick-tag">
                                        <span>Pilih</span>
                                        <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                                    </span>
                                </button>
                            </div>
                        </div>
                        @endforeach
                    </div>

                    <div class="rules-tax-banner">
                        <div class="tax-banner-left">
                            <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24" class="tax-banner-icon">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                            <div>
                                <div class="tax-banner-title">Akun Pajak (PPN Keluaran &amp; PPh)</div>
                                <div class="tax-banner-desc">Akun COA untuk PPN Keluaran dan PPh Penjualan dikelola langsung di menu <strong>Master Pajak</strong>.</div>
                            </div>
                        </div>
                        <a href="{{ route('master.pajak.index') }}" target="_blank" rel="noopener" class="btn-tax-link">
                            <span>Buka Master Pajak</span>
                            <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                        </a>
                    </div>
                </div>

                <div class="simulator-card-container">
                    <div class="format-box-wrap">
                        <div class="format-box-header">
                            <span class="format-box-title">Template Keterangan Jurnal Penjualan</span>
                            <span class="format-box-sub">Template Otomatis</span>
                        </div>

                        <div class="preset-options-list">
                            <label class="preset-card-item {{ (!$isSalesCustom && $salesTemplateVal === $salesPresetStandard) ? 'selected' : '' }}">
                                <input type="radio" name="preset_penjualan" value="{{ $salesPresetStandard }}" {{ (!$isSalesCustom && $salesTemplateVal === $salesPresetStandard) ? 'checked' : '' }}>
                                <div>
                                    <div class="preset-item-title">Format Standar (Faktur &amp; Customer)</div>
                                    <div class="preset-item-desc">Nomor faktur penjualan diikuti nama customer.</div>
                                </div>
                            </label>

                            <label class="preset-card-item {{ (!$isSalesCustom && $salesTemplateVal === $salesPresetWithSo) ? 'selected' : '' }}">
                                <input type="radio" name="preset_penjualan" value="{{ $salesPresetWithSo }}" {{ (!$isSalesCustom && $salesTemplateVal === $salesPresetWithSo) ? 'checked' : '' }}>
                                <div>
                                    <div class="preset-item-title">Format Dengan Nomor SO</div>
                                    <div class="preset-item-desc">Nomor faktur, referensi nomor Sales Order, dan nama customer.</div>
                                </div>
                            </label>

                            <label class="preset-card-item {{ (!$isSalesCustom && $salesTemplateVal === $salesPresetFull) ? 'selected' : '' }}">
                                <input type="radio" name="preset_penjualan" value="{{ $salesPresetFull }}" {{ (!$isSalesCustom && $salesTemplateVal === $salesPresetFull) ? 'checked' : '' }}>
                                <div>
                                    <div class="preset-item-title">Format Lengkap (Dengan Tanggal Faktur)</div>
                                    <div class="preset-item-desc">Nomor faktur, nama customer, dan tanggal penerbitan faktur.</div>
                                </div>
                            </label>

                            <label class="preset-card-item {{ $isSalesCustom ? 'selected' : '' }}">
                                <input type="radio" name="preset_penjualan" value="CUSTOM" {{ $isSalesCustom ? 'checked' : '' }}>
                                <div>
                                    <div class="preset-item-title">Kustom Manual</div>
                                    <div class="preset-item-desc">Susun format bebas dengan tombol variabel cepat di bawah.</div>
                                </div>
                            </label>
                        </div>

                        <div class="custom-input-wrap" id="customBox_PENJUALAN" style="{{ $isSalesCustom ? '' : 'display: none;' }}">
                            <div class="custom-input-top">
                                <label for="setting_PENJUALAN_TEMPLATE_KET" class="custom-input-heading">Variabel Cepat:</label>
                                <div class="quick-chips-group">
                                    <button type="button" class="quick-chip-btn" data-target="setting_PENJUALAN_TEMPLATE_KET" data-tag="{no_faktur}">+ No Faktur</button>
                                    <button type="button" class="quick-chip-btn" data-target="setting_PENJUALAN_TEMPLATE_KET" data-tag="{customer}">+ Customer</button>
                                    <button type="button" class="quick-chip-btn" data-target="setting_PENJUALAN_TEMPLATE_KET" data-tag="{no_so}">+ No SO</button>
                                    <button type="button" class="quick-chip-btn" data-target="setting_PENJUALAN_TEMPLATE_KET" data-tag="{tgl_faktur}">+ Tgl Faktur</button>
                                    <button type="button" class="quick-chip-btn" data-target="setting_PENJUALAN_TEMPLATE_KET" data-tag="{periode}">+ Periode</button>
                                </div>
                            </div>
                            <input type="text" name="settings[PENJUALAN_TEMPLATE_KET]" id="setting_PENJUALAN_TEMPLATE_KET" class="template-text-field" value="{{ $salesTemplateVal }}" placeholder="Contoh: {no_faktur} - {customer}">
                        </div>
                    </div>

                    <div class="voucher-slip-card">
                        <div class="voucher-card-top">
                            <div class="voucher-top-left">
                                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                <span class="voucher-top-heading">Simulasi Slip Jurnal Penjualan</span>
                            </div>
                            <span class="voucher-live-dot"><span class="live-dot-indicator"></span>LIVE UPDATE</span>
                        </div>

                        <div class="voucher-card-inner">
                            <div class="voucher-narasi-container">
                                <div class="voucher-narasi-caption">Keterangan Narasi Jurnal:</div>
                                <div class="voucher-narasi-value" id="preview_PENJUALAN_TEMPLATE_KET">-</div>
                            </div>

                            <table class="voucher-ledger-table" id="slip_table_PENJUALAN">
                                <thead>
                                    <tr>
                                        <th style="width: 28px;" aria-label="Urutan"></th>
                                        <th style="width: 22%;">Posisi</th>
                                        <th style="width: calc(78% - 28px);">Rekening Akun Buku Besar</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($salesSlipRows as $idx => $r)
                                    <tr data-kunci="{{ $r['kunci'] }}" data-slip-kunci="{{ $r['kunci'] }}" draggable="true">
                                        <td class="slip-drag-col">
                                            <span class="slip-drag-handle" title="Geser untuk mengatur urutan baris jurnal">
                                                <svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><circle cx="9" cy="6" r="1.5"/><circle cx="15" cy="6" r="1.5"/><circle cx="9" cy="12" r="1.5"/><circle cx="15" cy="12" r="1.5"/><circle cx="9" cy="18" r="1.5"/><circle cx="15" cy="18" r="1.5"/></svg>
                                            </span>
                                            @if(!empty($r['is_master_pajak']))
                                                <input type="hidden" name="urutan[{{ $r['kunci'] }}]" class="input-row-urutan" value="{{ $idx + 1 }}">
                                            @endif
                                        </td>
                                        <td><span class="slip-pos-badge {{ strtolower($r['posisi']) }}">{{ $r['posisi'] }}</span></td>
                                        <td class="slip-coa-text">
                                            @if(!empty($r['is_master_pajak']))
                                                <span class="slip-coa-code">{{ $r['kode_akun'] }}</span> &middot; <span>{{ $r['nama_akun'] }}</span>
                                            @else
                                                <span class="slip-coa-code" id="slip_badge_{{ $r['kunci'] }}">{{ $r['kode_akun'] }}</span> &middot; <span id="slip_name_{{ $r['kunci'] }}">{{ $r['nama_akun'] }}</span>
                                            @endif
                                        </td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        <div class="voucher-card-footer">
                            <span>Geser baris slip untuk mengatur urutan baris jurnal</span>
                            <span>Piutang Usaha tetap dipakai untuk pelunasan piutang</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- TAB 6: BUKTI KAS KELUAR OPERASIONAL (BKK) --}}
        @php
            $bkkSettings = $settingsGrouped->get('BKK_OPERASIONAL', collect())->keyBy('kunci');
            $bkkTemplateVal = old('settings.BKK_TEMPLATE_KET', $bkkSettings['BKK_TEMPLATE_KET']->nilai_text ?? '{uraian}');
            $bkkPresetSimple = '{uraian}';
            $bkkPresetWithPenerima = '{uraian} - {penerima}';
            $bkkPresetFull = 'BKK {no_bkk}: {uraian} - {penerima}';
            $isBkkCustom = ($bkkTemplateVal !== $bkkPresetSimple && $bkkTemplateVal !== $bkkPresetWithPenerima && $bkkTemplateVal !== $bkkPresetFull);

            $bkkDefs = [
                'BKK_AKUN_BEBAN_DEFAULT' => [
                    'kunci' => 'BKK_AKUN_BEBAN_DEFAULT',
                    'nama' => 'Akun Beban',
                    'desc' => 'Otomatis dari COA default Master Kategori Pengeluaran dan dapat diganti langsung di form BKK',
                    'posisi' => 'DEBET',
                    'master_route' => route('master.kategori_pengeluaran.index'),
                    'master_label' => 'Mengikuti Kategori / Pilihan Form BKK',
                    'master_title' => 'Kelola pemetaan COA di Master Kategori Pengeluaran',
                    'slip_label' => 'Akun Beban (Kategori / Form BKK)',
                    'default_urutan' => 1,
                ],
                'BKK_AKUN_KAS_DEFAULT' => [
                    'kunci' => 'BKK_AKUN_KAS_DEFAULT',
                    'nama' => 'Akun Kas / Bank',
                    'desc' => 'Otomatis mengikuti akun COA dari sumber Kas / Bank yang dipilih pada transaksi BKK',
                    'posisi' => 'KREDIT',
                    'master_route' => route('keuangan.kas_bank.index'),
                    'master_label' => 'Mengikuti Master Kas & Bank',
                    'master_title' => 'Kelola pemetaan COA rekening di Master Kas & Bank',
                    'slip_label' => 'Akun Kas / Bank (Master Kas & Bank)',
                    'default_urutan' => 2,
                ],
            ];

            $bkkRows = collect($bkkDefs)->map(function ($def, $kunci) use ($bkkSettings) {
                $setting = $bkkSettings[$kunci] ?? null;
                $selectedCoaId = old('settings.' . $kunci, $setting?->nilai_coa_id);
                $def['setting'] = $setting;
                $def['coa_id'] = $selectedCoaId;
                $def['urutan'] = (int) old('urutan.' . $kunci, $setting->urutan ?? $def['default_urutan']);
                return $def;
            })->sortBy('urutan')->values();
        @endphp
        <div class="tab-content" id="tab-bkk" role="tabpanel">
            <div class="workbench-dual-container">
                <div class="rules-card-container">
                    <div class="rules-card-header">
                        <div>
                            <div class="rules-header-title">
                                <h2>Aturan Akun Bukti Kas Keluar (BKK)</h2>
                            </div>
                            <div class="rules-header-desc">Akun Debet dan Kredit BKK ditentukan otomatis dari Master Kategori Pengeluaran (atau pilihan COA di form BKK) serta Master Kas &amp; Bank.</div>
                        </div>
                        <span class="rules-counter-badge">{{ $bkkRows->count() }} Komponen</span>
                    </div>

                    <div class="rules-rows-wrap" id="wrap_rules_BKK_OPERASIONAL">
                        @foreach($bkkRows as $idx => $r)
                        <div class="rule-row-box" data-kunci="{{ $r['kunci'] }}">
                            <div class="rule-reorder-col">
                                <span class="row-seq-badge">#{{ $idx + 1 }}</span>
                                <input type="hidden" name="urutan[{{ $r['kunci'] }}]" class="input-row-urutan" value="{{ $idx + 1 }}">
                            </div>

                            <div class="rule-meta-info">
                                <span class="rule-comp-title">{{ $r['nama'] }}</span>
                                <span class="rule-comp-desc">{{ $r['desc'] }}</span>
                            </div>

                            <div class="rule-pos-col">
                                <span class="rule-side-badge {{ strtolower($r['posisi']) }}">{{ $r['posisi'] }}</span>
                            </div>

                            <div class="rule-coa-action">
                                <input type="hidden" name="settings[{{ $r['kunci'] }}]" id="input_{{ $r['kunci'] }}" value="{{ $r['coa_id'] }}">
                                <a href="{{ $r['master_route'] }}" target="_blank" rel="noopener" class="btn-tax-link" title="{{ $r['master_title'] }}">
                                    <span>{{ $r['master_label'] }}</span>
                                    <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                                </a>
                            </div>
                        </div>
                        @endforeach
                    </div>

                    <div class="rules-tax-banner">
                        <div class="tax-banner-left">
                            <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24" class="tax-banner-icon">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                            <div>
                                <div class="tax-banner-title">Akun Pajak (PPN Keluaran &amp; PPh)</div>
                                <div class="tax-banner-desc">Akun COA untuk PPN Keluaran dan PPh Penjualan dikelola langsung di menu <strong>Master Pajak</strong>.</div>
                            </div>
                        </div>
                        <a href="{{ route('master.pajak.index') }}" target="_blank" rel="noopener" class="btn-tax-link">
                            <span>Buka Master Pajak</span>
                            <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                        </a>
                    </div>
                </div>

                <div class="simulator-card-container">
                    <div class="format-box-wrap">
                        <div class="format-box-header">
                            <span class="format-box-title">Template Keterangan Jurnal BKK</span>
                            <span class="format-box-sub">Debet &amp; Kredit Identik</span>
                        </div>

                        <div class="preset-options-list">
                            <label class="preset-card-item {{ (!$isBkkCustom && $bkkTemplateVal === $bkkPresetSimple) ? 'selected' : '' }}">
                                <input type="radio" name="preset_bkk" value="{{ $bkkPresetSimple }}" {{ (!$isBkkCustom && $bkkTemplateVal === $bkkPresetSimple) ? 'checked' : '' }}>
                                <div>
                                    <div class="preset-item-title">Format Ringkas (Uraian Saja)</div>
                                    <div class="preset-item-desc">Menampilkan uraian item pengeluaran langsung, identik di baris Debet dan Kredit.</div>
                                </div>
                            </label>

                            <label class="preset-card-item {{ (!$isBkkCustom && $bkkTemplateVal === $bkkPresetWithPenerima) ? 'selected' : '' }}">
                                <input type="radio" name="preset_bkk" value="{{ $bkkPresetWithPenerima }}" {{ (!$isBkkCustom && $bkkTemplateVal === $bkkPresetWithPenerima) ? 'checked' : '' }}>
                                <div>
                                    <div class="preset-item-title">Format Uraian &amp; Penerima</div>
                                    <div class="preset-item-desc">Uraian pengeluaran diikuti nama penerima dana.</div>
                                </div>
                            </label>

                            <label class="preset-card-item {{ (!$isBkkCustom && $bkkTemplateVal === $bkkPresetFull) ? 'selected' : '' }}">
                                <input type="radio" name="preset_bkk" value="{{ $bkkPresetFull }}" {{ (!$isBkkCustom && $bkkTemplateVal === $bkkPresetFull) ? 'checked' : '' }}>
                                <div>
                                    <div class="preset-item-title">Format Lengkap (Dengan No BKK)</div>
                                    <div class="preset-item-desc">Nomor BKK, uraian pengeluaran, dan penerima dana.</div>
                                </div>
                            </label>

                            <label class="preset-card-item {{ $isBkkCustom ? 'selected' : '' }}">
                                <input type="radio" name="preset_bkk" value="CUSTOM" {{ $isBkkCustom ? 'checked' : '' }}>
                                <div>
                                    <div class="preset-item-title">Kustom Manual</div>
                                    <div class="preset-item-desc">Susun format bebas dengan tombol variabel cepat di bawah.</div>
                                </div>
                            </label>
                        </div>

                        <div class="custom-input-wrap" id="customBox_BKK_OPERASIONAL">
                            <div class="custom-input-top">
                                <label for="setting_BKK_TEMPLATE_KET" class="custom-input-heading">Variabel Cepat:</label>
                                <div class="quick-chips-group">
                                    <button type="button" class="quick-chip-btn" data-target="setting_BKK_TEMPLATE_KET" data-tag="{uraian}">+ Uraian</button>
                                    <button type="button" class="quick-chip-btn" data-target="setting_BKK_TEMPLATE_KET" data-tag="{kategori}">+ Kategori</button>
                                    <button type="button" class="quick-chip-btn" data-target="setting_BKK_TEMPLATE_KET" data-tag="{penerima}">+ Penerima</button>
                                    <button type="button" class="quick-chip-btn" data-target="setting_BKK_TEMPLATE_KET" data-tag="{no_bkk}">+ No BKK</button>
                                    <button type="button" class="quick-chip-btn" data-target="setting_BKK_TEMPLATE_KET" data-tag="{kas_bank}">+ Kas/Bank</button>
                                </div>
                            </div>
                            <input type="text" name="settings[BKK_TEMPLATE_KET]" id="setting_BKK_TEMPLATE_KET" class="template-text-field" value="{{ $bkkTemplateVal }}" placeholder="Contoh: {uraian}">
                        </div>
                    </div>

                    <div class="voucher-slip-card">
                        <div class="voucher-card-top">
                            <div class="voucher-top-left">
                                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                <span class="voucher-top-heading">Simulasi Posisi Jurnal BKK Operasional</span>
                            </div>
                            <span class="voucher-live-dot"><span class="live-dot-indicator"></span>LIVE UPDATE</span>
                        </div>

                        <div class="voucher-card-inner">
                            <div class="voucher-narasi-container">
                                <div class="voucher-narasi-caption">Keterangan Baris Jurnal (Debet &amp; Kredit):</div>
                                <div class="voucher-narasi-value" id="preview_BKK_TEMPLATE_KET">-</div>
                            </div>

                            <table class="voucher-ledger-table" id="slip_table_BKK_OPERASIONAL">
                                <thead>
                                    <tr>
                                        <th style="width: 28px;" aria-label="Urutan"></th>
                                        <th style="width: 22%;">Posisi</th>
                                        <th style="width: calc(78% - 28px);">Rekening Akun Buku Besar</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($bkkRows as $r)
                                    <tr data-kunci="{{ $r['kunci'] }}" data-slip-kunci="{{ $r['kunci'] }}" draggable="true">
                                        <td class="slip-drag-col">
                                            <span class="slip-drag-handle" title="Geser untuk mengatur urutan baris jurnal">
                                                <svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><circle cx="9" cy="6" r="1.5"/><circle cx="15" cy="6" r="1.5"/><circle cx="9" cy="12" r="1.5"/><circle cx="15" cy="12" r="1.5"/><circle cx="9" cy="18" r="1.5"/><circle cx="15" cy="18" r="1.5"/></svg>
                                            </span>
                                        </td>
                                        <td><span class="slip-pos-badge {{ strtolower($r['posisi']) }}">{{ $r['posisi'] }}</span></td>
                                        <td class="slip-coa-text"><span class="slip-coa-code">AUTO</span> &middot; <span>{{ $r['slip_label'] }}</span></td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        <div class="voucher-card-footer">
                            <span>Geser baris slip untuk mengatur urutan baris jurnal</span>
                            <span>Baris Debet &amp; Kredit memakai template yang sama</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- TAB 7: BUKTI KAS MASUK KASIR (BKM) --}}
        @php
            $bkmSettings = $settingsGrouped->get('BKM_KASIR', collect())->keyBy('kunci');
            $bkmTemplateVal = old('settings.BKM_TEMPLATE_KET', $bkmSettings['BKM_TEMPLATE_KET']->nilai_text ?? '{uraian}');
            $bkmPresetSimple = '{uraian}';
            $bkmPresetWithPenyetor = '{uraian} - {penyetor}';
            $bkmPresetFull = 'BKM {no_bkm} - {uraian} ({penyetor})';
            $isBkmCustom = ($bkmTemplateVal !== $bkmPresetSimple && $bkmTemplateVal !== $bkmPresetWithPenyetor && $bkmTemplateVal !== $bkmPresetFull);

            $bkmDefs = [
                'BKM_AKUN_KAS_DEFAULT' => [
                    'kunci' => 'BKM_AKUN_KAS_DEFAULT',
                    'nama' => 'Akun Kas / Bank',
                    'desc' => 'Otomatis mengikuti akun COA dari rekening Kas / Bank tujuan yang dipilih pada transaksi BKM',
                    'posisi' => 'DEBET',
                    'master_route' => route('keuangan.kas_bank.index'),
                    'master_label' => 'Mengikuti Master Kas & Bank',
                    'master_title' => 'Kelola pemetaan COA rekening di Master Kas & Bank',
                    'slip_label' => 'Akun Kas / Bank (Master Kas & Bank)',
                    'default_urutan' => 1,
                ],
                'BKM_AKUN_KREDIT_DEFAULT' => [
                    'kunci' => 'BKM_AKUN_KREDIT_DEFAULT',
                    'nama' => 'Akun Lawan / Pendapatan',
                    'desc' => 'Otomatis dari COA default Master Kategori Penerimaan dan dapat diganti langsung di form BKM',
                    'posisi' => 'KREDIT',
                    'master_route' => route('master.kategori_penerimaan.index'),
                    'master_label' => 'Mengikuti Kategori / Pilihan Form BKM',
                    'master_title' => 'Kelola pemetaan COA di Master Kategori Penerimaan',
                    'slip_label' => 'Akun Lawan / Pendapatan (Kategori / Form BKM)',
                    'default_urutan' => 2,
                ],
            ];

            $bkmRows = collect($bkmDefs)->map(function ($def, $kunci) use ($bkmSettings) {
                $setting = $bkmSettings[$kunci] ?? null;
                $selectedCoaId = old('settings.' . $kunci, $setting?->nilai_coa_id);
                $def['setting'] = $setting;
                $def['coa_id'] = $selectedCoaId;
                $def['urutan'] = (int) old('urutan.' . $kunci, $setting->urutan ?? $def['default_urutan']);
                return $def;
            })->sortBy('urutan')->values();
        @endphp
        <div class="tab-content" id="tab-bkm" role="tabpanel">
            <div class="workbench-dual-container">
                <div class="rules-card-container">
                    <div class="rules-card-header">
                        <div>
                            <div class="rules-header-title">
                                <h2>Aturan Akun Bukti Kas Masuk (BKM)</h2>
                            </div>
                            <div class="rules-header-desc">Akun Debet dan Kredit BKM ditentukan otomatis dari Master Kas &amp; Bank serta Master Kategori Penerimaan (atau pilihan COA di form BKM).</div>
                        </div>
                        <span class="rules-counter-badge">{{ $bkmRows->count() }} Komponen</span>
                    </div>

                    <div class="rules-rows-wrap" id="wrap_rules_BKM_KASIR">
                        @foreach($bkmRows as $idx => $r)
                        <div class="rule-row-box" data-kunci="{{ $r['kunci'] }}">
                            <div class="rule-reorder-col">
                                <span class="row-seq-badge">#{{ $idx + 1 }}</span>
                                <input type="hidden" name="urutan[{{ $r['kunci'] }}]" class="input-row-urutan" value="{{ $idx + 1 }}">
                            </div>

                            <div class="rule-meta-info">
                                <span class="rule-comp-title">{{ $r['nama'] }}</span>
                                <span class="rule-comp-desc">{{ $r['desc'] }}</span>
                            </div>

                            <div class="rule-pos-col">
                                <span class="rule-side-badge {{ strtolower($r['posisi']) }}">{{ $r['posisi'] }}</span>
                            </div>

                            <div class="rule-coa-action">
                                <input type="hidden" name="settings[{{ $r['kunci'] }}]" id="input_{{ $r['kunci'] }}" value="{{ $r['coa_id'] }}">
                                <a href="{{ $r['master_route'] }}" target="_blank" rel="noopener" class="btn-tax-link" title="{{ $r['master_title'] }}">
                                    <span>{{ $r['master_label'] }}</span>
                                    <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                                </a>
                            </div>
                        </div>
                        @endforeach
                    </div>

                    <div class="rules-tax-banner">
                        <div class="tax-banner-left">
                            <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24" class="tax-banner-icon">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                            <div>
                                <div class="tax-banner-title">Akun Pajak (PPN Keluaran &amp; PPh)</div>
                                <div class="tax-banner-desc">Akun COA untuk PPN Keluaran dan PPh Penjualan dikelola langsung di menu <strong>Master Pajak</strong>.</div>
                            </div>
                        </div>
                        <a href="{{ route('master.pajak.index') }}" target="_blank" rel="noopener" class="btn-tax-link">
                            <span>Buka Master Pajak</span>
                            <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                        </a>
                    </div>
                </div>

                <div class="simulator-card-container">
                    <div class="format-box-wrap">
                        <div class="format-box-header">
                            <span class="format-box-title">Template Keterangan Jurnal BKM</span>
                            <span class="format-box-sub">Header, Debet &amp; Kredit Identik</span>
                        </div>

                        <div class="preset-options-list">
                            <label class="preset-card-item {{ (!$isBkmCustom && $bkmTemplateVal === $bkmPresetSimple) ? 'selected' : '' }}">
                                <input type="radio" name="preset_bkm" value="{{ $bkmPresetSimple }}" {{ (!$isBkmCustom && $bkmTemplateVal === $bkmPresetSimple) ? 'checked' : '' }}>
                                <div>
                                    <div class="preset-item-title">Format Ringkas (Uraian Saja)</div>
                                    <div class="preset-item-desc">Menampilkan uraian penerimaan langsung, identik di header, Debet, dan Kredit.</div>
                                </div>
                            </label>

                            <label class="preset-card-item {{ (!$isBkmCustom && $bkmTemplateVal === $bkmPresetWithPenyetor) ? 'selected' : '' }}">
                                <input type="radio" name="preset_bkm" value="{{ $bkmPresetWithPenyetor }}" {{ (!$isBkmCustom && $bkmTemplateVal === $bkmPresetWithPenyetor) ? 'checked' : '' }}>
                                <div>
                                    <div class="preset-item-title">Format Uraian &amp; Penyetor</div>
                                    <div class="preset-item-desc">Uraian penerimaan diikuti nama penyetor.</div>
                                </div>
                            </label>

                            <label class="preset-card-item {{ (!$isBkmCustom && $bkmTemplateVal === $bkmPresetFull) ? 'selected' : '' }}">
                                <input type="radio" name="preset_bkm" value="{{ $bkmPresetFull }}" {{ (!$isBkmCustom && $bkmTemplateVal === $bkmPresetFull) ? 'checked' : '' }}>
                                <div>
                                    <div class="preset-item-title">Format Lengkap (Dengan No BKM)</div>
                                    <div class="preset-item-desc">Nomor BKM, uraian penerimaan, dan nama penyetor.</div>
                                </div>
                            </label>

                            <label class="preset-card-item {{ $isBkmCustom ? 'selected' : '' }}">
                                <input type="radio" name="preset_bkm" value="CUSTOM" {{ $isBkmCustom ? 'checked' : '' }}>
                                <div>
                                    <div class="preset-item-title">Kustom Manual</div>
                                    <div class="preset-item-desc">Susun format bebas dengan tombol variabel cepat di bawah.</div>
                                </div>
                            </label>
                        </div>

                        <div class="custom-input-wrap" id="customBox_BKM_KASIR">
                            <div class="custom-input-top">
                                <label for="setting_BKM_TEMPLATE_KET" class="custom-input-heading">Variabel Cepat:</label>
                                <div class="quick-chips-group">
                                    <button type="button" class="quick-chip-btn" data-target="setting_BKM_TEMPLATE_KET" data-tag="{uraian}">+ Uraian</button>
                                    <button type="button" class="quick-chip-btn" data-target="setting_BKM_TEMPLATE_KET" data-tag="{kategori}">+ Kategori</button>
                                    <button type="button" class="quick-chip-btn" data-target="setting_BKM_TEMPLATE_KET" data-tag="{penyetor}">+ Penyetor</button>
                                    <button type="button" class="quick-chip-btn" data-target="setting_BKM_TEMPLATE_KET" data-tag="{no_bkm}">+ No BKM</button>
                                    <button type="button" class="quick-chip-btn" data-target="setting_BKM_TEMPLATE_KET" data-tag="{kas_bank}">+ Kas/Bank</button>
                                </div>
                            </div>
                            <input type="text" name="settings[BKM_TEMPLATE_KET]" id="setting_BKM_TEMPLATE_KET" class="template-text-field" value="{{ $bkmTemplateVal }}" placeholder="Contoh: {uraian}">
                        </div>
                    </div>

                    <div class="voucher-slip-card">
                        <div class="voucher-card-top">
                            <div class="voucher-top-left">
                                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                <span class="voucher-top-heading">Simulasi Posisi Jurnal BKM Kasir</span>
                            </div>
                            <span class="voucher-live-dot"><span class="live-dot-indicator"></span>LIVE UPDATE</span>
                        </div>

                        <div class="voucher-card-inner">
                            <div class="voucher-narasi-container">
                                <div class="voucher-narasi-caption">Keterangan Baris Jurnal (Header, Debet &amp; Kredit):</div>
                                <div class="voucher-narasi-value" id="preview_BKM_TEMPLATE_KET">-</div>
                            </div>

                            <table class="voucher-ledger-table" id="slip_table_BKM_KASIR">
                                <thead>
                                    <tr>
                                        <th style="width: 28px;" aria-label="Urutan"></th>
                                        <th style="width: 22%;">Posisi</th>
                                        <th style="width: calc(78% - 28px);">Rekening Akun Buku Besar</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($bkmRows as $r)
                                    <tr data-kunci="{{ $r['kunci'] }}" data-slip-kunci="{{ $r['kunci'] }}" draggable="true">
                                        <td class="slip-drag-col">
                                            <span class="slip-drag-handle" title="Geser untuk mengatur urutan baris jurnal">
                                                <svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><circle cx="9" cy="6" r="1.5"/><circle cx="15" cy="6" r="1.5"/><circle cx="9" cy="12" r="1.5"/><circle cx="15" cy="12" r="1.5"/><circle cx="9" cy="18" r="1.5"/><circle cx="15" cy="18" r="1.5"/></svg>
                                            </span>
                                        </td>
                                        <td><span class="slip-pos-badge {{ strtolower($r['posisi']) }}">{{ $r['posisi'] }}</span></td>
                                        <td class="slip-coa-text"><span class="slip-coa-code">AUTO</span> &middot; <span>{{ $r['slip_label'] }}</span></td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        <div class="voucher-card-footer">
                            <span>Geser baris slip untuk mengatur urutan baris jurnal</span>
                            <span>Header, Debet &amp; Kredit memakai keterangan identik</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- ==================================================================
             TAB 8: BAYAR HUTANG SUPPLIER (AP)
             ================================================================== --}}
        @php
            $bayarHutangSettings = $settingsGrouped->get('BAYAR_HUTANG', collect())->keyBy('kunci');
            $bhTemplateVal = old('settings.BAYAR_HUTANG_TEMPLATE_KET', $bayarHutangSettings['BAYAR_HUTANG_TEMPLATE_KET']->nilai_text ?? '{bkk_no} - {supplier} ({faktur})');
            $bhPresetDefault = '{bkk_no} - {supplier} ({faktur})';
            $bhPresetSimple = '{bkk_no} - {supplier}';
            $isBhCustom = ($bhTemplateVal !== $bhPresetDefault && $bhTemplateVal !== $bhPresetSimple);

            $bayarHutangDefs = [
                'BAYAR_HUTANG_AKUN_HUTANG' => [
                    'kunci' => 'BAYAR_HUTANG_AKUN_HUTANG',
                    'nama' => 'Hutang Usaha yang Dilunasi',
                    'desc' => 'Akun hutang usaha supplier yang didebet saat pelunasan tagihan',
                    'posisi' => 'DEBET',
                    'picker_title' => 'Hutang Usaha yang Dilunasi (AP)',
                    'fallback_code' => '2100',
                    'fallback_nama' => 'Hutang Usaha Supplier',
                    'default_urutan' => 1,
                ],
                'PEMBELIAN_POTONGAN_PELUNASAN' => [
                    'kunci' => 'PEMBELIAN_POTONGAN_PELUNASAN',
                    'nama' => 'Potongan Pelunasan Pembelian',
                    'desc' => 'Potongan tunai yang diterima dari supplier saat pelunasan hutang usaha',
                    'posisi' => 'KREDIT',
                    'picker_title' => 'Potongan / Diskon Pelunasan Pembelian',
                    'fallback_code' => '4200',
                    'fallback_nama' => 'Pendapatan Lain-lain',
                    'default_urutan' => 2,
                ],
                'BAYAR_HUTANG_BIAYA_ADMIN_BANK' => [
                    'kunci' => 'BAYAR_HUTANG_BIAYA_ADMIN_BANK',
                    'nama' => 'Biaya Admin Bank AP',
                    'desc' => 'Beban biaya transfer antar bank atau admin bank saat pelunasan hutang supplier',
                    'posisi' => 'DEBET',
                    'picker_title' => 'Biaya Administrasi Bank AP',
                    'fallback_code' => '6109',
                    'fallback_nama' => 'Biaya Adm Bank',
                    'default_urutan' => 3,
                ],
                'BAYAR_HUTANG_SELISIH_PEMBULATAN' => [
                    'kunci' => 'BAYAR_HUTANG_SELISIH_PEMBULATAN',
                    'nama' => 'Selisih Pembulatan AP',
                    'desc' => 'Akun penampung selisih pembulatan nominal saat pelunasan hutang supplier',
                    'posisi' => 'PENYESUAIAN',
                    'picker_title' => 'Selisih Pembulatan AP',
                    'fallback_code' => '6110',
                    'fallback_nama' => 'Beban lain-lain',
                    'default_urutan' => 4,
                ],
            ];

            $bayarHutangRows = collect($bayarHutangDefs)->map(function ($def, $kunci) use ($bayarHutangSettings, $coaList) {
                $setting = $bayarHutangSettings[$kunci] ?? null;
                $selectedCoaId = old('settings.' . $kunci, $setting?->nilai_coa_id);
                $coa = $selectedCoaId ? $coaList->firstWhere('coa_id', (int) $selectedCoaId) : null;
                $def['setting'] = $setting;
                $def['coa_id'] = $selectedCoaId;
                $def['kode_akun'] = $coa->kode_akun ?? $def['fallback_code'];
                $def['nama_akun'] = $coa->nama_akun ?? $def['fallback_nama'];
                $def['urutan'] = (int) old('urutan.' . $kunci, $setting->urutan ?? $def['default_urutan']);
                return $def;
            })->sortBy('urutan')->values();
        @endphp
        <div class="tab-content" id="tab-bayar-hutang" role="tabpanel">
            <div class="workbench-dual-container">
                <div class="rules-card-container">
                    <div class="rules-card-header">
                        <div>
                            <div class="rules-header-title">
                                <h2>Aturan Akun Bayar Hutang Supplier (AP)</h2>
                            </div>
                            <div class="rules-header-desc">Pemetaan akun COA untuk transaksi pelunasan hutang supplier. Akun Kredit Kas/Bank otomatis diambil dari Kas/Bank yang dipilih saat melakukan Bayar Hutang.</div>
                        </div>
                        <span class="rules-counter-badge">{{ $bayarHutangRows->count() }} Komponen</span>
                    </div>

                    <div class="rules-rows-wrap" id="wrap_rules_BAYAR_HUTANG">
                        @foreach($bayarHutangRows as $idx => $r)
                        <div class="rule-row-box" data-kunci="{{ $r['kunci'] }}">
                            <div class="rule-reorder-col">
                                <span class="row-seq-badge">#{{ $idx + 1 }}</span>
                                <input type="hidden" name="urutan[{{ $r['kunci'] }}]" class="input-row-urutan" value="{{ $idx + 1 }}">
                            </div>

                            <div class="rule-meta-info">
                                <span class="rule-comp-title">{{ $r['nama'] }}</span>
                                <span class="rule-comp-desc">{{ $r['desc'] }}</span>
                            </div>

                            <div class="rule-pos-col">
                                <span class="rule-side-badge {{ strtolower($r['posisi']) }}">{{ $r['posisi'] }}</span>
                            </div>

                            <div class="rule-coa-action">
                                <input type="hidden" name="settings[{{ $r['kunci'] }}]" id="input_{{ $r['kunci'] }}" value="{{ $r['coa_id'] }}">
                                <button type="button" class="btn-pick-coa" id="btn_coa_{{ $r['kunci'] }}" onclick="openCoaModalPicker('{{ $r['kunci'] }}', '{{ addslashes($r['picker_title']) }}')">
                                    <div class="coa-pick-main">
                                        <span class="coa-badge-code" id="badge_{{ $r['kunci'] }}">{{ $r['kode_akun'] }}</span>
                                        <span class="coa-name-text" id="name_{{ $r['kunci'] }}">{{ $r['nama_akun'] }}</span>
                                    </div>
                                    <span class="coa-pick-tag">
                                        <span>Pilih</span>
                                        <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                                    </span>
                                </button>
                            </div>
                        </div>
                        @endforeach
                    </div>
                </div>

                <div class="simulator-card-container">
                    <div class="format-box-wrap">
                        <div class="format-box-header">
                            <span class="format-box-title">Susunan Narasi Jurnal</span>
                            <span class="format-box-sub">Template Otomatis</span>
                        </div>

                        <div class="preset-options-list">
                            <label class="preset-card-item {{ (!$isBhCustom && $bhTemplateVal === $bhPresetDefault) ? 'selected' : '' }}">
                                <input type="radio" name="preset_bayar_hutang" value="{{ $bhPresetDefault }}" {{ (!$isBhCustom && $bhTemplateVal === $bhPresetDefault) ? 'checked' : '' }}>
                                <div>
                                    <div class="preset-item-title">Format Lengkap (Dengan Nomor Faktur)</div>
                                    <div class="preset-item-desc">Nomor BKK, nama supplier, dan daftar nomor faktur yang dilunasi.</div>
                                </div>
                            </label>

                            <label class="preset-card-item {{ (!$isBhCustom && $bhTemplateVal === $bhPresetSimple) ? 'selected' : '' }}">
                                <input type="radio" name="preset_bayar_hutang" value="{{ $bhPresetSimple }}" {{ (!$isBhCustom && $bhTemplateVal === $bhPresetSimple) ? 'checked' : '' }}>
                                <div>
                                    <div class="preset-item-title">Format Ringkas (Tanpa Nomor Faktur)</div>
                                    <div class="preset-item-desc">Nomor BKK dan nama supplier tanpa daftar nomor faktur.</div>
                                </div>
                            </label>

                            <label class="preset-card-item {{ $isBhCustom ? 'selected' : '' }}">
                                <input type="radio" name="preset_bayar_hutang" value="CUSTOM" {{ $isBhCustom ? 'checked' : '' }}>
                                <div>
                                    <div class="preset-item-title">Kustom Manual</div>
                                    <div class="preset-item-desc">Tulis kalimat bebas dengan variabel cepat.</div>
                                </div>
                            </label>
                        </div>

                        <div class="custom-input-wrap" id="customBox_BAYAR_HUTANG" style="{{ $isBhCustom ? '' : 'display: none;' }}">
                            <div class="custom-input-top">
                                <label for="setting_BAYAR_HUTANG_TEMPLATE_KET" class="custom-input-heading">Variabel Cepat:</label>
                                <div class="quick-chips-group">
                                    <button type="button" class="quick-chip-btn" data-target="setting_BAYAR_HUTANG_TEMPLATE_KET" data-tag="{bkk_no}">+ No BKK</button>
                                    <button type="button" class="quick-chip-btn" data-target="setting_BAYAR_HUTANG_TEMPLATE_KET" data-tag="{supplier}">+ Supplier</button>
                                    <button type="button" class="quick-chip-btn" data-target="setting_BAYAR_HUTANG_TEMPLATE_KET" data-tag="{faktur}">+ Faktur</button>
                                    <button type="button" class="quick-chip-btn" data-target="setting_BAYAR_HUTANG_TEMPLATE_KET" data-tag="{kas_bank}">+ Kas/Bank</button>
                                </div>
                            </div>
                            <input type="text" name="settings[BAYAR_HUTANG_TEMPLATE_KET]" id="setting_BAYAR_HUTANG_TEMPLATE_KET" class="template-text-field" value="{{ $bhTemplateVal }}" placeholder="Contoh: {bkk_no} - {supplier} ({faktur})">
                        </div>
                    </div>

                    <div class="voucher-slip-card">
                        <div class="voucher-card-top">
                            <div class="voucher-top-left">
                                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                <span class="voucher-top-heading">Simulasi Slip Jurnal Bayar Hutang (AP)</span>
                            </div>
                            <span class="voucher-live-dot"><span class="live-dot-indicator"></span>LIVE UPDATE</span>
                        </div>

                        <div class="voucher-card-inner">
                            <div class="voucher-narasi-container">
                                <div class="voucher-narasi-caption">Keterangan Baris Jurnal (Header, Debet &amp; Kredit):</div>
                                <div class="voucher-narasi-value" id="preview_BAYAR_HUTANG_TEMPLATE_KET">-</div>
                            </div>

                            <table class="voucher-ledger-table" id="slip_table_BAYAR_HUTANG">
                                <thead>
                                    <tr>
                                        <th style="width: 28px;" aria-label="Urutan"></th>
                                        <th style="width: 22%;">Posisi</th>
                                        <th style="width: calc(78% - 28px);">Rekening Akun Buku Besar</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($bayarHutangRows as $r)
                                    <tr data-kunci="{{ $r['kunci'] }}" data-slip-kunci="{{ $r['kunci'] }}" draggable="true">
                                        <td class="slip-drag-col">
                                            <span class="slip-drag-handle" title="Geser untuk mengatur urutan baris jurnal">
                                                <svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><circle cx="9" cy="6" r="1.5"/><circle cx="15" cy="6" r="1.5"/><circle cx="9" cy="12" r="1.5"/><circle cx="15" cy="12" r="1.5"/><circle cx="9" cy="18" r="1.5"/><circle cx="15" cy="18" r="1.5"/></svg>
                                            </span>
                                        </td>
                                        <td><span class="slip-pos-badge {{ strtolower($r['posisi']) }}">{{ $r['posisi'] }}</span></td>
                                        <td class="slip-coa-text"><span class="slip-coa-code" id="slip_badge_{{ $r['kunci'] }}">{{ $r['kode_akun'] }}</span> &middot; <span id="slip_name_{{ $r['kunci'] }}">{{ $r['nama_akun'] }}</span></td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        <div class="voucher-card-footer">
                            <span>Geser baris slip untuk mengatur urutan baris jurnal</span>
                            <span>Akun Kredit Kas/Bank mengikuti pilihan form Bayar Hutang</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- ==================================================================
             TAB 9: TERIMA PEMBAYARAN CUSTOMER (AR)
             ================================================================== --}}
        @php
            $bayarPiutangSettings = $settingsGrouped->get('BAYAR_PIUTANG', collect())->keyBy('kunci');
            $bpTemplateVal = old('settings.BAYAR_PIUTANG_TEMPLATE_KET', $bayarPiutangSettings['BAYAR_PIUTANG_TEMPLATE_KET']->nilai_text ?? '{bkm_no} - {customer} ({faktur})');
            $bpPresetDefault = '{bkm_no} - {customer} ({faktur})';
            $bpPresetSimple = '{bkm_no} - {customer}';
            $isBpCustom = ($bpTemplateVal !== $bpPresetDefault && $bpTemplateVal !== $bpPresetSimple);

            $bayarPiutangDefs = [
                'BAYAR_PIUTANG_AKUN_PIUTANG' => [
                    'kunci' => 'BAYAR_PIUTANG_AKUN_PIUTANG',
                    'nama' => 'Piutang Usaha yang Dilunasi',
                    'desc' => 'Akun piutang usaha customer yang dikredit saat penerimaan pembayaran',
                    'posisi' => 'KREDIT',
                    'picker_title' => 'Piutang Usaha yang Dilunasi (AR)',
                    'fallback_code' => '1120',
                    'fallback_nama' => 'Piutang Usaha',
                    'default_urutan' => 1,
                ],
                'BAYAR_PIUTANG_POTONGAN' => [
                    'kunci' => 'BAYAR_PIUTANG_POTONGAN',
                    'nama' => 'Potongan Pelunasan Penjualan',
                    'desc' => 'Potongan tunai / diskon pelunasan yang diberikan kepada customer',
                    'posisi' => 'DEBET',
                    'picker_title' => 'Potongan Pelunasan Penjualan',
                    'fallback_code' => '4102',
                    'fallback_nama' => 'Potongan Penjualan',
                    'default_urutan' => 2,
                ],
                'BAYAR_PIUTANG_BIAYA_ADMIN_BANK' => [
                    'kunci' => 'BAYAR_PIUTANG_BIAYA_ADMIN_BANK',
                    'nama' => 'Biaya Admin Bank AR',
                    'desc' => 'Beban biaya transfer atau potongan admin bank saat penerimaan pembayaran customer',
                    'posisi' => 'DEBET',
                    'picker_title' => 'Biaya Administrasi Bank AR',
                    'fallback_code' => '6109',
                    'fallback_nama' => 'Biaya Adm Bank',
                    'default_urutan' => 3,
                ],
                'BAYAR_PIUTANG_SELISIH_PEMBULATAN' => [
                    'kunci' => 'BAYAR_PIUTANG_SELISIH_PEMBULATAN',
                    'nama' => 'Selisih Pembulatan AR',
                    'desc' => 'Akun penampung selisih pembulatan nominal saat penerimaan pembayaran customer',
                    'posisi' => 'PENYESUAIAN',
                    'picker_title' => 'Selisih Pembulatan AR',
                    'fallback_code' => '6110',
                    'fallback_nama' => 'Beban lain-lain',
                    'default_urutan' => 4,
                ],
            ];

            $bayarPiutangRows = collect($bayarPiutangDefs)->map(function ($def, $kunci) use ($bayarPiutangSettings, $coaList) {
                $setting = $bayarPiutangSettings[$kunci] ?? null;
                $selectedCoaId = old('settings.' . $kunci, $setting?->nilai_coa_id);
                $coa = $selectedCoaId ? $coaList->firstWhere('coa_id', (int) $selectedCoaId) : null;
                $def['setting'] = $setting;
                $def['coa_id'] = $selectedCoaId;
                $def['kode_akun'] = $coa->kode_akun ?? $def['fallback_code'];
                $def['nama_akun'] = $coa->nama_akun ?? $def['fallback_nama'];
                $def['urutan'] = (int) old('urutan.' . $kunci, $setting->urutan ?? $def['default_urutan']);
                return $def;
            })->sortBy('urutan')->values();
        @endphp
        <div class="tab-content" id="tab-bayar-piutang" role="tabpanel">
            <div class="workbench-dual-container">
                <div class="rules-card-container">
                    <div class="rules-card-header">
                        <div>
                            <div class="rules-header-title">
                                <h2>Aturan Akun Terima Pembayaran Customer (AR)</h2>
                            </div>
                            <div class="rules-header-desc">Pemetaan akun COA untuk transaksi penerimaan pembayaran customer. Akun Debet Kas/Bank otomatis diambil dari Kas/Bank yang dipilih saat Terima Pembayaran.</div>
                        </div>
                        <span class="rules-counter-badge">{{ $bayarPiutangRows->count() }} Komponen</span>
                    </div>

                    <div class="rules-rows-wrap" id="wrap_rules_BAYAR_PIUTANG">
                        @foreach($bayarPiutangRows as $idx => $r)
                        <div class="rule-row-box" data-kunci="{{ $r['kunci'] }}">
                            <div class="rule-reorder-col">
                                <span class="row-seq-badge">#{{ $idx + 1 }}</span>
                                <input type="hidden" name="urutan[{{ $r['kunci'] }}]" class="input-row-urutan" value="{{ $idx + 1 }}">
                            </div>

                            <div class="rule-meta-info">
                                <span class="rule-comp-title">{{ $r['nama'] }}</span>
                                <span class="rule-comp-desc">{{ $r['desc'] }}</span>
                            </div>

                            <div class="rule-pos-col">
                                <span class="rule-side-badge {{ strtolower($r['posisi']) }}">{{ $r['posisi'] }}</span>
                            </div>

                            <div class="rule-coa-action">
                                <input type="hidden" name="settings[{{ $r['kunci'] }}]" id="input_{{ $r['kunci'] }}" value="{{ $r['coa_id'] }}">
                                <button type="button" class="btn-pick-coa" id="btn_coa_{{ $r['kunci'] }}" onclick="openCoaModalPicker('{{ $r['kunci'] }}', '{{ addslashes($r['picker_title']) }}')">
                                    <div class="coa-pick-main">
                                        <span class="coa-badge-code" id="badge_{{ $r['kunci'] }}">{{ $r['kode_akun'] }}</span>
                                        <span class="coa-name-text" id="name_{{ $r['kunci'] }}">{{ $r['nama_akun'] }}</span>
                                    </div>
                                    <span class="coa-pick-tag">
                                        <span>Pilih</span>
                                        <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                                    </span>
                                </button>
                            </div>
                        </div>
                        @endforeach
                    </div>
                </div>

                <div class="simulator-card-container">
                    <div class="format-box-wrap">
                        <div class="format-box-header">
                            <span class="format-box-title">Susunan Narasi Jurnal</span>
                            <span class="format-box-sub">Template Otomatis</span>
                        </div>

                        <div class="preset-options-list">
                            <label class="preset-card-item {{ (!$isBpCustom && $bpTemplateVal === $bpPresetDefault) ? 'selected' : '' }}">
                                <input type="radio" name="preset_bayar_piutang" value="{{ $bpPresetDefault }}" {{ (!$isBpCustom && $bpTemplateVal === $bpPresetDefault) ? 'checked' : '' }}>
                                <div>
                                    <div class="preset-item-title">Format Lengkap (Dengan Nomor Faktur)</div>
                                    <div class="preset-item-desc">Nomor BKM, nama customer, dan daftar nomor faktur yang dilunasi.</div>
                                </div>
                            </label>

                            <label class="preset-card-item {{ (!$isBpCustom && $bpTemplateVal === $bpPresetSimple) ? 'selected' : '' }}">
                                <input type="radio" name="preset_bayar_piutang" value="{{ $bpPresetSimple }}" {{ (!$isBpCustom && $bpTemplateVal === $bpPresetSimple) ? 'checked' : '' }}>
                                <div>
                                    <div class="preset-item-title">Format Ringkas (Tanpa Nomor Faktur)</div>
                                    <div class="preset-item-desc">Nomor BKM dan nama customer tanpa daftar nomor faktur.</div>
                                </div>
                            </label>

                            <label class="preset-card-item {{ $isBpCustom ? 'selected' : '' }}">
                                <input type="radio" name="preset_bayar_piutang" value="CUSTOM" {{ $isBpCustom ? 'checked' : '' }}>
                                <div>
                                    <div class="preset-item-title">Kustom Manual</div>
                                    <div class="preset-item-desc">Tulis kalimat bebas dengan variabel cepat.</div>
                                </div>
                            </label>
                        </div>

                        <div class="custom-input-wrap" id="customBox_BAYAR_PIUTANG" style="{{ $isBpCustom ? '' : 'display: none;' }}">
                            <div class="custom-input-top">
                                <label for="setting_BAYAR_PIUTANG_TEMPLATE_KET" class="custom-input-heading">Variabel Cepat:</label>
                                <div class="quick-chips-group">
                                    <button type="button" class="quick-chip-btn" data-target="setting_BAYAR_PIUTANG_TEMPLATE_KET" data-tag="{bkm_no}">+ No BKM</button>
                                    <button type="button" class="quick-chip-btn" data-target="setting_BAYAR_PIUTANG_TEMPLATE_KET" data-tag="{customer}">+ Customer</button>
                                    <button type="button" class="quick-chip-btn" data-target="setting_BAYAR_PIUTANG_TEMPLATE_KET" data-tag="{faktur}">+ Faktur</button>
                                    <button type="button" class="quick-chip-btn" data-target="setting_BAYAR_PIUTANG_TEMPLATE_KET" data-tag="{kas_bank}">+ Kas/Bank</button>
                                </div>
                            </div>
                            <input type="text" name="settings[BAYAR_PIUTANG_TEMPLATE_KET]" id="setting_BAYAR_PIUTANG_TEMPLATE_KET" class="template-text-field" value="{{ $bpTemplateVal }}" placeholder="Contoh: {bkm_no} - {customer} ({faktur})">
                        </div>
                    </div>

                    <div class="voucher-slip-card">
                        <div class="voucher-card-top">
                            <div class="voucher-top-left">
                                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                <span class="voucher-top-heading">Simulasi Slip Jurnal Terima Pembayaran (AR)</span>
                            </div>
                            <span class="voucher-live-dot"><span class="live-dot-indicator"></span>LIVE UPDATE</span>
                        </div>

                        <div class="voucher-card-inner">
                            <div class="voucher-narasi-container">
                                <div class="voucher-narasi-caption">Keterangan Baris Jurnal (Header, Debet &amp; Kredit):</div>
                                <div class="voucher-narasi-value" id="preview_BAYAR_PIUTANG_TEMPLATE_KET">-</div>
                            </div>

                            <table class="voucher-ledger-table" id="slip_table_BAYAR_PIUTANG">
                                <thead>
                                    <tr>
                                        <th style="width: 28px;" aria-label="Urutan"></th>
                                        <th style="width: 22%;">Posisi</th>
                                        <th style="width: calc(78% - 28px);">Rekening Akun Buku Besar</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($bayarPiutangRows as $r)
                                    <tr data-kunci="{{ $r['kunci'] }}" data-slip-kunci="{{ $r['kunci'] }}" draggable="true">
                                        <td class="slip-drag-col">
                                            <span class="slip-drag-handle" title="Geser untuk mengatur urutan baris jurnal">
                                                <svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><circle cx="9" cy="6" r="1.5"/><circle cx="15" cy="6" r="1.5"/><circle cx="9" cy="12" r="1.5"/><circle cx="15" cy="12" r="1.5"/><circle cx="9" cy="18" r="1.5"/><circle cx="15" cy="18" r="1.5"/></svg>
                                            </span>
                                        </td>
                                        <td><span class="slip-pos-badge {{ strtolower($r['posisi']) }}">{{ $r['posisi'] }}</span></td>
                                        <td class="slip-coa-text"><span class="slip-coa-code" id="slip_badge_{{ $r['kunci'] }}">{{ $r['kode_akun'] }}</span> &middot; <span id="slip_name_{{ $r['kunci'] }}">{{ $r['nama_akun'] }}</span></td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        <div class="voucher-card-footer">
                            <span>Geser baris slip untuk mengatur urutan baris jurnal</span>
                            <span>Akun Debet Kas/Bank mengikuti pilihan form Terima Pembayaran</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="settings-footer-actions">
            <button type="submit" class="header-action-btn" id="btnSavePengaturan">
                <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M5 13l4 4L19 7"/>
                </svg>
                <span>Simpan Pengaturan</span>
            </button>
        </div>
            </div>{{-- /.pj-content-area --}}
        </div>{{-- /.pj-layout-grid --}}
    </form>

    @include('akuntansi.pengaturan_jurnal.partials.modal-coa-picker')
</div>
@endsection

@push('scripts')
    <script src="{{ asset('js/akuntansi/pengaturan_jurnal/pengaturan-jurnal.js') }}?v={{ file_exists(public_path('js/akuntansi/pengaturan_jurnal/pengaturan-jurnal.js')) ? filemtime(public_path('js/akuntansi/pengaturan_jurnal/pengaturan-jurnal.js')) : time() }}"></script>
@endpush
