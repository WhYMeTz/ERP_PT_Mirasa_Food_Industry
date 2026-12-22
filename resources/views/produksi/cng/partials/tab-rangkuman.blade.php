{{-- TABEL RANGKUMAN PENGGUNAAN GAS CNG HARIAN (READ-ONLY) --}}
<div class="cng-table-card">
    <div class="cng-table-header">
        <div>
            <div class="cng-table-title">
                <span>Rangkuman Pemakaian Gas Harian ({{ $workDaysCount }} Hari Kerja &bull; {{ $monthsList[$month] }} {{ $year }})</span>
            </div>
            <p class="cng-table-subtitle">
                Data otomatis terakumulasi dari lembar input HPP harian. Cocokkan angka ini dengan rincian faktur vendor.
            </p>
        </div>

        <div class="cng-table-actions no-print">
            @if(($pabrikFilter ?? 'ALL') !== 'ALL')
                <button type="button" onclick="switchCngTab('harian')" class="btn btn-sm btn-cng-sm-outline">
                    <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/></svg>
                    <span>Penyesuaian Harian</span>
                </button>

                <button type="button" onclick="switchCngTab('bulanan')" class="btn btn-sm btn-cng-sm-outline">
                    <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                    <span>Rekonsiliasi Faktur</span>
                </button>
            @endif

            <button type="button" onclick="printCngSummary()" class="btn btn-sm btn-cng-sm-outline">
                <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                <span>Cetak Rangkuman</span>
            </button>
        </div>
    </div>

    <div class="cng-table-scroll">
        <table class="table-cng-clean">
            <thead>
                <tr>
                    <th class="cng-col-no">No</th>
                    <th class="cng-col-date">Tanggal &amp; Hari</th>
                    <th class="cng-col-spk">Dokumen SPK</th>
                    <th class="cng-col-wip">Total WIP</th>
                    <th class="cng-col-mmbtu">MMBTU</th>
                    <th class="cng-col-nm3">Nm³ (Meteran)</th>
                    <th class="cng-col-rasio">% Rasio</th>
                    <th class="cng-col-tarif">Tarif / MMBTU</th>
                    <th class="cng-col-nilai">Penggunaan (Rp)</th>
                </tr>
            </thead>
            <tbody>
                @forelse($prodDays as $d)
                    @php
                        $dDate = $d['date'];
                        $dMmbtu = (float) $d['cng_mmbtu'];
                        $dNm3 = (float) ($d['cng_nm3'] ?? ($dMmbtu * 27.921));
                        $dNilai = (float) $d['cng_nilai'];
                        $dWip = (float) $d['total_wip_qty'];
                        $dJisdor = (float) ($d['cng_kurs_jisdor'] ?? 18138);
                        $dUsd = (float) ($d['cng_tarif_usd'] ?? $defaultCngTarifUsd);
                        $dTarifRp = (float) ($d['cng_tarif'] ?? round($dUsd * $dJisdor, 2));
                        
                        // % Rasio konsumsi gas terhadap hasil produksi fisik keripik WIP
                        $gasPercent = $dWip > 0 ? (($dMmbtu / $dWip) * 100) : 0;
                    @endphp
                    <tr>
                        <td class="cng-cell-no">
                            {{ $loop->iteration }}
                        </td>
                        <td>
                            <strong class="cng-date-main">{{ date('d/m/Y', strtotime($dDate)) }}</strong>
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
                            <div class="cng-spk-sub">Shift {{ $d['shift_cd'] }} &bull; {{ $d['lini_produksi'] }}</div>
                        </td>
                        <td class="cng-cell-mono-right">
                            {{ number_format($dWip, 0, ',', '.') }} kg
                        </td>
                        <td class="cng-cell-mono-bold">
                            {{ number_format($dMmbtu, 3, ',', '.') }}
                        </td>
                        <td class="cng-cell-mono-muted">
                            {{ number_format($dNm3, 3, ',', '.') }}
                        </td>
                        <td class="cng-cell-rasio">
                            @if($gasPercent > 0)
                                <span class="cng-rasio-val">
                                    {{ number_format($gasPercent, 2, ',', '.') }}%
                                </span>
                            @else
                                <span class="cng-rasio-empty">-</span>
                            @endif
                        </td>
                        <td class="cng-cell-mono-muted">
                            <strong class="cng-date-main">Rp {{ number_format($dTarifRp, 0, ',', '.') }}</strong>
                            @if($dJisdor > 0)
                                <div class="cng-tarif-sub">
                                    JISDOR: Rp {{ number_format($dJisdor, 0, ',', '.') }} &bull; ${{ number_format($dUsd, 2) }}
                                </div>
                            @endif
                        </td>
                        <td class="cng-cell-mono-bold">
                            Rp {{ number_format($dNilai, 0, ',', '.') }}
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" class="cng-empty-state">
                            <svg width="36" height="36" fill="none" stroke="currentColor" viewBox="0 0 24 24" class="cng-empty-icon"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                            <span>Belum ada lembar catatan produksi untuk <strong>{{ $pabrikLabel ?? (($pabrikFilter ?? 'ALL') === 'ALL' ? 'Semua Lokasi Pabrik' : (($pabrikFilter ?? '') === 'BMB' ? 'CV Bahtera Mandiri Bersama' : 'PT Mirasa Food Industry')) }}</strong> pada periode <strong>{{ $monthsList[$month] }} {{ $year }}</strong>.</span>
                        </td>
                    </tr>
                @endforelse
            </tbody>
            @if($prodDays->isNotEmpty())
                <tfoot>
                    <tr>
                        <td colspan="3" class="cng-tfoot-label">
                            TOTAL AKUMULASI ({{ $workDaysCount }} HARI KERJA):
                        </td>
                        <td class="cng-cell-mono-bold">
                            {{ number_format($totalWipKg, 0, ',', '.') }} kg
                        </td>
                        <td class="cng-cell-mono-bold">
                            {{ number_format($totalMmbtu, 3, ',', '.') }}
                        </td>
                        <td class="cng-cell-mono-muted">
                            {{ number_format($totalNm3, 3, ',', '.') }}
                        </td>
                        <td class="cng-tfoot-rasio">
                            {{ $totalWipKg > 0 ? number_format(($totalMmbtu / $totalWipKg) * 100, 2, ',', '.') . '%' : '-' }}
                        </td>
                        <td class="cng-tfoot-avg">
                            Rata-rata: {{ number_format($avgMmbtuPerDay, 2, ',', '.') }}/hari
                        </td>
                        <td class="cng-tfoot-total-rp">
                            Rp {{ number_format($totalNilaiRp, 0, ',', '.') }}
                        </td>
                    </tr>
                </tfoot>
            @endif
        </table>
    </div>
</div>
