{{-- WORKSHEET PENYESUAIAN GAS CNG HARIAN --}}
{{-- TOOLBAR CEPAT (BULK OFFSET HELPER) --}}
<div class="quick-bulk-toolbar">
    <div class="bulk-toolbar-title">
        <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4"/></svg>
        <span>Alat Bantu Penyesuaian Serentak (Bulk Offset):</span>
    </div>

    <div class="bulk-action-controls">
        <label for="input_bulk_offset" class="cng-bulk-label">
            Tambah / Kurang:
        </label>
        <input type="number" step="any"
               id="input_bulk_offset"
               class="input-bulk-step"
               placeholder="0.0000"
               title="Ketik angka selisih penyesuaian">
        <select id="select_bulk_unit" class="cng-bulk-select">
            <option value="MMBTU">MMBTU / hari</option>
            <option value="RP">Rp (Nominal) / hari</option>
        </select>

        <button type="button" onclick="applyBulkOffset()" class="btn-bulk-apply" title="Tambahkan angka di atas ke seluruh hari kerja secara serentak">
            <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 14l-7 7m0 0l-7-7m7 7V3"/></svg>
            <span>Terapkan ke Seluruh Hari</span>
        </button>

        <button type="button" onclick="resetAllDailyInputs()" class="btn-bulk-reset" title="Kembalikan semua angka ke catatan awal lapangan">
            <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
            <span>Reset Awal</span>
        </button>
    </div>
</div>

{{-- FORM UTAMA TABEL PENYESUAIAN HARIAN --}}
<form id="formDailyCngBalancing" action="{{ route('produksi.adjust-cng-harian.store') }}" method="POST">
    @csrf
    <input type="hidden" name="tahun" value="{{ $year }}">
    <input type="hidden" name="bulan" value="{{ $month }}">
    <input type="hidden" name="pabrik" value="{{ $pabrikFilter }}">
    <input type="hidden" name="alasan_txt" id="input_hidden_alasan" value="Rekonsiliasi &amp; balancing pemakaian gas CNG periode {{ $monthsList[$month] }} {{ $year }}">

    <div class="cng-harian-card">
        <div class="cng-harian-card-header">
            <div>
                <span class="cng-harian-title">
                    Lembar Kerja Penyesuaian Gas Harian ({{ $workDaysCount }} Hari Kerja &bull; {{ $monthsList[$month] }} {{ $year }})
                </span>
                <span class="cng-harian-subtitle">
                    Ketik angka baru pada kolom <strong>MMBTU Baru</strong> untuk mengoreksi hari tertentu.
                </span>
            </div>
            <div class="cng-harian-header-actions">
                <div class="cng-kurs-badge">
                    <span class="cng-kurs-dot"></span>
                    <span>Kurs Terkunci Per Tanggal Produksi</span>
                </div>
                <button type="button" class="btn-cng-save-sm" onclick="confirmOpenBalancingModal()">
                    <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                    <span>Simpan Penyesuaian</span>
                </button>
            </div>
        </div>

        <div class="table-responsive cng-table-scroll">
            <table class="table-cng-balancing" id="tableCngBalancing">
                <thead>
                    <tr>
                        <th class="cng-hcol-no">No</th>
                        <th class="cng-hcol-date">Tanggal &amp; Hari</th>
                        <th class="cng-hcol-spk">Dokumen SPK</th>
                        <th class="cng-hcol-wip">Output WIP</th>
                        <th class="cng-hcol-jisdor">Kurs JISDOR BI</th>
                        <th class="cng-hcol-mmbtu-old">MMBTU Awal</th>
                        <th class="cng-hcol-mmbtu-new">MMBTU Baru (Edit)</th>
                        <th class="cng-hcol-delta-mmbtu">&Delta; MMBTU</th>
                        <th class="cng-hcol-biaya-old">Biaya Awal</th>
                        <th class="cng-hcol-biaya-new">Biaya Baru (Edit Rp)</th>
                        <th class="cng-hcol-delta-rp">&Delta; Biaya Rp</th>
                        <th class="cng-hcol-hpp">Estimasi HPP</th>
                        <th class="cng-hcol-catatan">Catatan Koreksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($prodDays as $d)
                        @php
                            $dDate = $d['date'];
                            $dOldMmbtu = (float) $d['cng_mmbtu'];
                            $dOldNilai = (float) $d['cng_nilai'];
                            $dOldTotalBiaya = (float) $d['total_biaya_produksi'];
                            $dWip = (float) $d['total_wip_qty'];
                            $dJisdor = (float) ($d['cng_kurs_jisdor'] ?? 18138);
                            $dUsd = (float) ($d['cng_tarif_usd'] ?? $defaultCngTarifUsd);
                            $dTarifRp = (float) ($d['cng_tarif'] ?? round($dUsd * $dJisdor, 2));
                            $dHpp = (float) $d['hpp_per_kg'];
                        @endphp
                        <tr class="cng-daily-row"
                            id="row_cng_{{ $dDate }}"
                            data-date="{{ $dDate }}"
                            data-old-mmbtu="{{ $dOldMmbtu }}"
                            data-old-cng-nilai="{{ $dOldNilai }}"
                            data-old-total-biaya="{{ $dOldTotalBiaya }}"
                            data-cng-tarif="{{ $dTarifRp }}"
                            data-cng-jisdor="{{ $dJisdor }}"
                            data-cng-usd="{{ $dUsd }}"
                            data-wip-qty="{{ $dWip }}"
                            data-old-hpp="{{ $dHpp }}">

                            <td class="cng-cell-no">
                                {{ $loop->iteration }}
                            </td>

                            <td>
                                <strong class="cng-date-main-sm">{{ date('d/m/Y', strtotime($dDate)) }}</strong>
                                <div class="cng-date-sub">{{ $d['hari_nm'] }}</div>
                            </td>

                            <td>
                                <div class="cng-spk-row">
                                    <span class="cng-spk-no">{{ $d['primary_produksi_no'] }}</span>
                                    @if(!empty($d['entity_summary']['has_mfi']))
                                        <span class="cng-entity-badge" title="PT Mirasa Food Industry">MFI</span>
                                    @endif
                                    @if(!empty($d['entity_summary']['has_bmb']))
                                        <span class="cng-entity-badge" title="CV Bahtera Mandiri Bersama">BMB</span>
                                    @endif
                                </div>
                                <div class="cng-spk-sub">Shift {{ $d['shift_cd'] }}</div>
                            </td>

                            <td class="cng-cell-mono-bold">
                                {{ number_format($dWip, 0, ',', '.') }} kg
                            </td>

                            <td class="cng-cell-jisdor">
                                Rp {{ number_format($dJisdor, 0, ',', '.') }}
                                <div class="cng-cell-sub-muted">${{ number_format($dUsd, 2) }} / MMBTU</div>
                            </td>

                            <td class="cng-cell-mono-muted">
                                {{ number_format($dOldMmbtu, 4, ',', '.') }}
                                <div class="cng-cell-sub-muted">{{ number_format($dOldMmbtu * 27.921, 2, ',', '.') }} Nm³</div>
                            </td>

                            <td class="cng-cell-edit-wrap">
                                <input type="hidden" name="days[{{ $dDate }}][old_mmbtu]" value="{{ $dOldMmbtu }}">
                                <input type="hidden" name="days[{{ $dDate }}][old_nilai]" value="{{ $dOldNilai }}">
                                <input type="hidden" name="days[{{ $dDate }}][cng_kurs_jisdor]" value="{{ $dJisdor }}">
                                <input type="hidden" name="days[{{ $dDate }}][cng_tarif_usd]" value="{{ $dUsd }}">
                                <input type="number" step="any" min="0"
                                       name="days[{{ $dDate }}][new_mmbtu]"
                                       class="input-cng-edit input-cng-mmbtu"
                                       value="{{ round($dOldMmbtu, 4) }}"
                                       oninput="onCngMmbtuChange('{{ $dDate }}')"
                                       title="Ketik kuantitas fisik MMBTU baru untuk tanggal ini">
                                <div class="new-nm3-preview" data-date="{{ $dDate }}">
                                    &approx; {{ number_format($dOldMmbtu * 27.921, 2, ',', '.') }} Nm³
                                </div>
                            </td>

                            <td class="cng-cell-center">
                                <span class="badge-cng-variance badge-cng-zero badge-delta-mmbtu">0</span>
                            </td>

                            <td class="cng-cell-mono-muted">
                                Rp {{ number_format($dOldNilai, 0, ',', '.') }}
                            </td>

                            <td class="cng-cell-edit-wrap">
                                <input type="number" step="1" min="0"
                                       name="days[{{ $dDate }}][new_nilai]"
                                       class="input-cng-edit input-cng-nilai"
                                       value="{{ round($dOldNilai) }}"
                                       oninput="onCngNilaiChange('{{ $dDate }}')"
                                       title="Ketik nominal rupiah biaya gas baru untuk tanggal ini">
                            </td>

                            <td class="cng-cell-center">
                                <span class="badge-cng-variance badge-cng-zero badge-delta-rp">Rp 0</span>
                            </td>

                            <td class="cng-cell-hpp cell-cng-hpp-baru">
                                Rp {{ number_format($dHpp, 2, ',', '.') }}
                            </td>

                            <td>
                                <input type="text"
                                       name="days[{{ $dDate }}][catatan]"
                                       class="form-control cng-input-catatan"
                                       placeholder="Alasan selisih meter...">
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="13" class="cng-empty-state">
                                <svg width="36" height="36" fill="none" stroke="currentColor" viewBox="0 0 24 24" class="cng-empty-icon"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                                <span>Belum ada lembar catatan produksi untuk <strong>{{ $pabrikLabel ?? ($pabrikFilter === 'ALL' ? 'Semua Lokasi Pabrik' : ($pabrikFilter === 'BMB' ? 'CV Bahtera Mandiri Bersama' : 'PT Mirasa Food Industry')) }}</strong> pada periode <strong>{{ $monthsList[$month] }} {{ $year }}</strong>.</span>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
                <tfoot>
                    <tr class="cng-tfoot-row">
                        <td colspan="3" class="cng-tfoot-total-label">
                            TOTAL BULANAN ({{ $workDaysCount }} HARI):
                        </td>
                        <td class="cng-cell-mono-bold">
                            {{ number_format($totalWipKg, 0, ',', '.') }} kg
                        </td>
                        <td></td>
                        <td class="cng-cell-mono-bold" id="footOldMmbtu">
                            {{ number_format($totalMmbtu, 4, ',', '.') }}
                        </td>
                        <td class="cng-tfoot-new-val" id="footNewMmbtu">
                            {{ number_format($totalMmbtu, 4, ',', '.') }}
                        </td>
                        <td class="cng-cell-center" id="footDeltaMmbtu">
                            <span class="badge-cng-variance badge-cng-zero">0</span>
                        </td>
                        <td class="cng-cell-mono-muted" id="footOldNilai">
                            Rp {{ number_format($totalNilaiRp, 0, ',', '.') }}
                        </td>
                        <td class="cng-tfoot-new-val" id="footNewNilai">
                            Rp {{ number_format($totalNilaiRp, 0, ',', '.') }}
                        </td>
                        <td class="cng-cell-center" id="footDeltaRp">
                            <span class="badge-cng-variance badge-cng-zero">Rp 0</span>
                        </td>
                        <td class="cng-cell-hpp" id="footAvgHpp">
                            Rp 0,00
                        </td>
                        <td></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>

    {{-- BAR AKSI SIMPAN PENYESUAIAN (BOTTOM ACTION BAR ELEGAN & BERSIH) --}}
    <div class="bottom-submit-bar">
        <div class="cng-bottom-info">
            <div class="cng-bottom-icon">
                <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </div>
            <div>
                <strong class="cng-bottom-title">Catatan Audit Balancing:</strong>
                <span class="cng-bottom-desc">
                    Menyimpan formulir ini akan memperbarui nilai MMBTU, biaya CNG, dan mengkalkulasi ulang HPP per kg pada seluruh dokumen produksi terkait secara otomatis.
                </span>
            </div>
        </div>
        <div class="cng-bottom-actions">
            <button type="button" class="btn-cng-reset-outline" onclick="resetAllDailyInputs()">
                Batal / Reset
            </button>
            <button type="button" class="btn-cng-save-lg" onclick="confirmOpenBalancingModal()">
                <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                <span>Simpan Penyesuaian Gas Harian</span>
            </button>
        </div>
    </div>
</form>

{{-- MODAL KONFIRMASI AUDIT PENYESUAIAN CNG HARIAN --}}
@include('produksi.partials.modal-confirm-adjust-cng')
