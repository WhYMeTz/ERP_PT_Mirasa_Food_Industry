@extends('layouts.app')

@section('title', 'Edit / Tambah Item Produksi - ' . $produksi->produksi_no)

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/master/barang/barang-index.css') }}?v={{ file_exists(public_path('css/master/barang/barang-index.css')) ? filemtime(public_path('css/master/barang/barang-index.css')) : time() }}">
    <style>
        .prd-edit-wrap {
            max-width: 1120px;
            margin: 0 auto;
            padding: 0 0 2.5rem 0;
        }
        .prd-edit-meta-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(175px, 1fr));
            gap: 0.85rem;
            padding: 1rem 1.25rem;
            background: #f8fafc;
            border-bottom: 1px solid #e2e8f0;
        }
        .prd-edit-meta-label {
            font-size: 0.7rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: #64748b;
            margin-bottom: 0.2rem;
        }
        .prd-edit-meta-val {
            font-size: 0.85rem;
            font-weight: 700;
            color: #0f172a;
        }
        .prd-edit-ctrl {
            width: 100%;
            height: 36px;
            padding: 0.35rem 0.65rem;
            border: 1px solid #cbd5e1;
            border-radius: 7px;
            font-size: 0.825rem;
            color: #0f172a;
            background: #ffffff;
            outline: none;
            transition: border-color 0.15s ease, box-shadow 0.15s ease;
        }
        .prd-edit-ctrl:focus {
            border-color: #0f172a;
            box-shadow: 0 0 0 3px rgba(15, 23, 42, 0.08);
        }
        .prd-edit-ctrl.is-invalid {
            border-color: #dc2626 !important;
            background-color: #fef2f2 !important;
            box-shadow: 0 0 0 3px rgba(220, 38, 38, 0.12) !important;
        }
        .prd-field-error {
            display: block;
            margin-top: 0.25rem;
            font-size: 0.72rem;
            font-weight: 600;
            color: #dc2626;
        }
        .prd-row-locked {
            background: #f8fafc;
        }
        .prd-badge-locked {
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            padding: 0.2rem 0.6rem;
            border-radius: 9999px;
            font-size: 0.72rem;
            font-weight: 700;
            background: #ecfdf5;
            color: #047857;
            border: 1px solid #a7f3d0;
            white-space: nowrap;
        }
        .prd-badge-pending {
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            padding: 0.2rem 0.6rem;
            border-radius: 9999px;
            font-size: 0.72rem;
            font-weight: 700;
            background: #fffbeb;
            color: #b45309;
            border: 1px solid #fde68a;
            white-space: nowrap;
        }
    </style>
@endpush

@section('content')
@php
    $verifiedCount = $produksi->outputs->where('verif_status', 'VERIFIED')->count();
    $unverifiedCount = $produksi->outputs->where('verif_status', '!=', 'VERIFIED')->count();
@endphp

<div class="brg-page-wrapper prd-edit-wrap">
    {{-- HEADER --}}
    <div class="brg-top-header">
        <div>
            <div class="brg-header-kicker">Produksi &amp; Hasil Masak</div>
            <h1 class="brg-header-title">Edit / Tambah Item Output Produksi</h1>
            <p class="brg-header-subtitle">
                Dokumen <strong>{{ $produksi->produksi_no }}</strong> &mdash; Item yang sudah masuk stok gudang otomatis terkunci, item baru akan masuk antrean verifikasi gudang.
            </p>
        </div>
        <div class="brg-header-actions">
            <a href="{{ route('produksi.show', $produksi->produksi_id) }}" class="btn-pill-outline">
                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                </svg>
                <span>Kembali ke Detail</span>
            </a>
        </div>
    </div>

    @if(session('error'))
        <div style="background: #fef2f2; border: 1px solid #fecaca; border-left: 4px solid #dc2626; border-radius: 10px; padding: 0.8rem 1rem; margin-bottom: 1rem; color: #991b1b; font-size: 0.84rem; font-weight: 600;">
            {{ session('error') }}
        </div>
    @endif

    @if($verifiedCount > 0)
        <div style="background: #f8fafc; border: 1px solid #cbd5e1; border-left: 4px solid #0f172a; border-radius: 10px; padding: 0.8rem 1rem; margin-bottom: 1rem; color: #334155; font-size: 0.82rem; line-height: 1.45;">
            <strong style="color: #0f172a;">{{ $verifiedCount }} item sudah diverifikasi masuk gudang</strong> dan terkunci untuk menjaga saldo stok. Anda tetap dapat menambahkan baris item susulan baru melalui tombol <strong>+ Tambah Baris Item</strong> di bawah.
        </div>
    @endif

    <form id="formEditProduksiOutputs" action="{{ route('produksi.update', $produksi->produksi_id) }}" method="POST" novalidate>
        @csrf
        @method('PUT')

        <div class="brg-main-card">
            {{-- RINGKASAN HEADER DOKUMEN --}}
            <div class="prd-edit-meta-grid">
                <div>
                    <div class="prd-edit-meta-label">No. Produksi</div>
                    <div class="prd-edit-meta-val" style="font-family: ui-monospace, SFMono-Regular, Menlo, monospace;">{{ $produksi->produksi_no }}</div>
                </div>
                <div>
                    <div class="prd-edit-meta-label">Tanggal &amp; Shift</div>
                    <div class="prd-edit-meta-val">{{ \Carbon\Carbon::parse($produksi->produksi_tgl)->format('d M Y') }} &bull; Shift {{ $produksi->shift_cd ?: '-' }}</div>
                </div>
                <div>
                    <div class="prd-edit-meta-label">Perusahaan &amp; Lini</div>
                    <div class="prd-edit-meta-val">{{ $produksi->gudang?->gudang_nm ?? '-' }} &bull; {{ $produksi->lini_produksi ?: '-' }}</div>
                </div>
                <div>
                    <div class="prd-edit-meta-label">SPK Bahan Baku Terkait</div>
                    <div class="prd-edit-meta-val" style="font-family: ui-monospace, SFMono-Regular, Menlo, monospace;">{{ $produksi->pemakaianBahan?->pakai_no ?? '-' }}</div>
                </div>
            </div>

            {{-- TABEL ITEM OUTPUT --}}
            <div style="padding: 1rem 1.25rem; display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid #f1f5f9; gap: 0.75rem; flex-wrap: wrap;">
                <div>
                    <div style="font-size: 0.9rem; font-weight: 700; color: #0f172a;">Daftar Output Hasil Produksi</div>
                    <div style="font-size: 0.76rem; color: #64748b;">Periksa ulang varian produk, grade, dan berat timbangan bersih (kg).</div>
                </div>
                <button type="button" id="btnAddOutputRow" class="btn-pill-dark" style="padding: 0.48rem 0.95rem; font-size: 0.8rem;">
                    <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/>
                    </svg>
                    <span>Tambah Baris Item</span>
                </button>
            </div>

            <div class="brg-table-scroll">
                <table>
                    <thead>
                        <tr>
                            <th class="col-no">No</th>
                            <th>Varian Produk (WIP / Output)</th>
                            <th style="width: 150px;">Grade</th>
                            <th style="width: 150px; text-align: right;">Berat Bersih (Kg)</th>
                            <th style="width: 175px;">Status Verifikasi</th>
                            <th class="col-right" style="width: 90px;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="editOutputsBody">
                        @foreach($produksi->outputs as $idx => $out)
                            @php
                                $isLocked = strtoupper((string) $out->verif_status) === 'VERIFIED';
                                $rowGrade = strtoupper(trim((string) ($out->grade_cd ?: 'RILIS')));
                                if ($rowGrade === 'KW1') $rowGrade = 'RILIS';
                            @endphp
                            <tr class="output-edit-row {{ $isLocked ? 'prd-row-locked' : '' }}" data-locked="{{ $isLocked ? '1' : '0' }}">
                                <td class="col-no tabular-nums row-num">{{ $idx + 1 }}</td>
                                <td>
                                    <input type="hidden" name="items[{{ $idx }}][output_id]" value="{{ $out->output_id }}">
                                    <input type="hidden" name="items[{{ $idx }}][_delete]" value="0" class="row-delete-flag">
                                    @if($isLocked)
                                        <input type="hidden" name="items[{{ $idx }}][barang_id]" value="{{ $out->barang_id }}">
                                        <div style="font-weight: 700; color: #0f172a; font-size: 0.84rem;">
                                            {{ $out->barang?->barang_nm ?? '-' }}
                                        </div>
                                        <div style="font-size: 0.72rem; color: #64748b; font-family: ui-monospace, SFMono-Regular, Menlo, monospace;">
                                            {{ $out->barang?->barang_cd ?? '-' }} &bull; Batch: {{ $out->batch_no ?: '-' }}
                                        </div>
                                    @else
                                        <select name="items[{{ $idx }}][barang_id]" class="prd-edit-ctrl input-barang" required>
                                            <option value="">-- Pilih Produk Output --</option>
                                            @foreach($barangHasilList as $brg)
                                                <option value="{{ $brg->barang_id }}" {{ (int) $out->barang_id === (int) $brg->barang_id ? 'selected' : '' }}>
                                                    [{{ $brg->barang_cd }}] {{ $brg->barang_nm }}
                                                </option>
                                            @endforeach
                                        </select>
                                    @endif
                                </td>
                                <td>
                                    @if($isLocked)
                                        <input type="hidden" name="items[{{ $idx }}][grade_cd]" value="{{ $rowGrade }}">
                                        <span style="font-size: 0.8rem; font-weight: 600; color: #334155;">{{ $gradeOptions[$rowGrade] ?? $rowGrade }}</span>
                                    @else
                                        <select name="items[{{ $idx }}][grade_cd]" class="prd-edit-ctrl input-grade">
                                            @foreach($gradeOptions as $gCode => $gLabel)
                                                <option value="{{ $gCode }}" {{ $rowGrade === $gCode ? 'selected' : '' }}>{{ $gLabel }}</option>
                                            @endforeach
                                        </select>
                                    @endif
                                </td>
                                <td style="text-align: right;">
                                    @if($isLocked)
                                        <input type="hidden" name="items[{{ $idx }}][qty_kg]" value="{{ (float) $out->qty_kg }}">
                                        <span class="tabular-nums" style="font-weight: 700; color: #0f172a;">
                                            {{ number_format((float) ($out->qty_terima_gudang ?? $out->qty_kg), 2, ',', '.') }} kg
                                        </span>
                                    @else
                                        <input type="number"
                                               name="items[{{ $idx }}][qty_kg]"
                                               value="{{ (float) $out->qty_kg }}"
                                               step="0.01"
                                               min="0.01"
                                               class="prd-edit-ctrl input-qty tabular-nums"
                                               style="text-align: right; font-weight: 700;"
                                               required>
                                    @endif
                                </td>
                                <td>
                                    @if($isLocked)
                                        <span class="prd-badge-locked">
                                            <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                                            </svg>
                                            <span>Sudah Masuk Gudang</span>
                                        </span>
                                    @else
                                        <span class="prd-badge-pending">Menunggu Gudang</span>
                                    @endif
                                </td>
                                <td class="col-right">
                                    @if($isLocked)
                                        <span style="font-size: 0.72rem; color: #94a3b8;">Terkunci</span>
                                    @else
                                        <button type="button"
                                                class="btn-remove-output"
                                                onclick="removeProduksiOutputRow(this)"
                                                style="background: #fef2f2; color: #dc2626; border: 1px solid #fecaca; border-radius: 6px; padding: 0.3rem 0.6rem; font-size: 0.75rem; font-weight: 700; cursor: pointer;">
                                            Hapus
                                        </button>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{-- ALASAN REVISI (WAJIB UNTUK TRACEABILITY) --}}
            <div style="padding: 1.25rem; border-top: 1px solid #e2e8f0; background: #f8fafc;">
                <div style="max-width: 680px;">
                    <label for="alasanRevisiInput" style="display: block; font-size: 0.8125rem; font-weight: 700; color: #0f172a; margin-bottom: 0.35rem;">
                        Alasan Perubahan / Penambahan Item <span style="color: #dc2626;">*</span>
                    </label>
                    <input type="text"
                           id="alasanRevisiInput"
                           name="alasan_revisi"
                           value="{{ old('alasan_revisi') }}"
                           placeholder="Contoh: Susulan input varian Berko Lengket yang belum terinput saat simpan awal"
                           class="prd-edit-ctrl @error('alasan_revisi') is-invalid @enderror"
                           autocomplete="off"
                           required>
                    @error('alasan_revisi')
                        <span class="prd-field-error">{{ $message }}</span>
                    @enderror
                </div>

                <div style="margin-top: 1.15rem; display: flex; justify-content: flex-end; gap: 0.65rem; flex-wrap: wrap;">
                    <a href="{{ route('produksi.show', $produksi->produksi_id) }}" class="btn-pill-outline">Batal</a>
                    <button type="submit" class="btn-pill-dark">
                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M5 13l4 4L19 7"/>
                        </svg>
                        <span>Simpan Perubahan Output</span>
                    </button>
                </div>
            </div>
        </div>
    </form>
</div>

<template id="tplNewOutputRow">
    <tr class="output-edit-row" data-locked="0">
        <td class="col-no tabular-nums row-num">__NO__</td>
        <td>
            <input type="hidden" name="items[__IDX__][output_id]" value="">
            <input type="hidden" name="items[__IDX__][_delete]" value="0" class="row-delete-flag">
            <select name="items[__IDX__][barang_id]" class="prd-edit-ctrl input-barang" required>
                <option value="">-- Pilih Produk Output --</option>
                @foreach($barangHasilList as $brg)
                    <option value="{{ $brg->barang_id }}">
                        [{{ $brg->barang_cd }}] {{ $brg->barang_nm }}
                    </option>
                @endforeach
            </select>
        </td>
        <td>
            <select name="items[__IDX__][grade_cd]" class="prd-edit-ctrl input-grade">
                @foreach($gradeOptions as $gCode => $gLabel)
                    <option value="{{ $gCode }}" {{ $gCode === 'RILIS' ? 'selected' : '' }}>{{ $gLabel }}</option>
                @endforeach
            </select>
        </td>
        <td style="text-align: right;">
            <input type="number"
                   name="items[__IDX__][qty_kg]"
                   value=""
                   step="0.01"
                   min="0.01"
                   placeholder="0.00"
                   class="prd-edit-ctrl input-qty tabular-nums"
                   style="text-align: right; font-weight: 700;"
                   required>
        </td>
        <td>
            <span class="prd-badge-pending">Baru (Menunggu Gudang)</span>
        </td>
        <td class="col-right">
            <button type="button"
                    class="btn-remove-output"
                    onclick="removeProduksiOutputRow(this)"
                    style="background: #fef2f2; color: #dc2626; border: 1px solid #fecaca; border-radius: 6px; padding: 0.3rem 0.6rem; font-size: 0.75rem; font-weight: 700; cursor: pointer;">
                Hapus
            </button>
        </td>
    </tr>
</template>

@push('scripts')
<script>
    (function () {
        let nextIdx = {{ $produksi->outputs->count() }};
        const tbody = document.getElementById('editOutputsBody');
        const tpl = document.getElementById('tplNewOutputRow');
        const btnAdd = document.getElementById('btnAddOutputRow');
        const form = document.getElementById('formEditProduksiOutputs');

        function renumberVisibleRows() {
            let num = 1;
            tbody.querySelectorAll('tr.output-edit-row').forEach(tr => {
                if (tr.style.display === 'none') return;
                const cell = tr.querySelector('.row-num');
                if (cell) cell.textContent = String(num++);
            });
        }

        window.removeProduksiOutputRow = function (btn) {
            const tr = btn.closest('tr.output-edit-row');
            if (!tr) return;

            const activeRows = Array.from(tbody.querySelectorAll('tr.output-edit-row')).filter(r => r.style.display !== 'none');
            if (activeRows.length <= 1) {
                if (typeof window.showErpToast === 'function') {
                    window.showErpToast({
                        type: 'error',
                        title: 'Tidak Dapat Dihapus',
                        items: ['Dokumen produksi minimal harus memiliki 1 item output.'],
                        duration: 5000,
                    });
                }
                return;
            }

            const outIdInput = tr.querySelector('input[name*="[output_id]"]');
            const delInput = tr.querySelector('.row-delete-flag');
            if (outIdInput && outIdInput.value) {
                if (delInput) delInput.value = '1';
                tr.style.display = 'none';
            } else {
                tr.remove();
            }
            renumberVisibleRows();
        };

        if (btnAdd && tbody && tpl) {
            btnAdd.addEventListener('click', function () {
                const html = tpl.innerHTML
                    .replace(/__IDX__/g, String(nextIdx))
                    .replace(/__NO__/g, String(tbody.querySelectorAll('tr.output-edit-row').length + 1));
                nextIdx++;
                tbody.insertAdjacentHTML('beforeend', html);
                renumberVisibleRows();
            });
        }

        if (form) {
            form.addEventListener('submit', function (e) {
                form.querySelectorAll('.is-invalid').forEach(el => el.classList.remove('is-invalid'));
                form.querySelectorAll('.prd-field-error.js-err').forEach(el => el.remove());

                const errors = [];
                let firstInvalid = null;

                function markErr(el, msg) {
                    if (!el) return;
                    el.classList.add('is-invalid');
                    const sp = document.createElement('span');
                    sp.className = 'prd-field-error js-err';
                    sp.textContent = msg;
                    el.parentElement.appendChild(sp);
                    errors.push(msg);
                    firstInvalid = firstInvalid || el;
                }

                tbody.querySelectorAll('tr.output-edit-row').forEach((tr, i) => {
                    if (tr.style.display === 'none' || tr.dataset.locked === '1') return;
                    const selBarang = tr.querySelector('.input-barang');
                    const inpQty = tr.querySelector('.input-qty');
                    if (selBarang && !selBarang.value) {
                        markErr(selBarang, `Baris ${i + 1}: Pilih produk output terlebih dahulu.`);
                    }
                    if (inpQty && (!inpQty.value || parseFloat(inpQty.value) <= 0)) {
                        markErr(inpQty, `Baris ${i + 1}: Berat bersih (kg) harus lebih dari 0.`);
                    }
                });

                const alasanEl = document.getElementById('alasanRevisiInput');
                if (!alasanEl || alasanEl.value.trim().length < 5) {
                    markErr(alasanEl, 'Alasan perubahan / penambahan item wajib diisi (minimal 5 karakter).');
                }

                if (firstInvalid) {
                    e.preventDefault();
                    if (typeof window.showErpToast === 'function') {
                        window.showErpToast({
                            type: 'error',
                            title: 'Periksa Isian Formulir',
                            items: errors,
                            duration: 7000,
                        });
                    }
                    firstInvalid.focus();
                }
            });
        }
    })();
</script>
@endpush
@endsection
