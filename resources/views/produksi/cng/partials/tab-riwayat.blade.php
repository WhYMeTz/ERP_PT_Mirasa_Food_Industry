@php
    $riwayatLogs = $gasAdjustmentLogs ?? collect();
    $riwayatTotal = (int) ($gasAdjustmentCount ?? $riwayatLogs->count());
    $uniqueSpkCount = $riwayatLogs->pluck('produksi_id')->filter()->unique()->count();
    $netSelisihBiaya = (float) $riwayatLogs->sum(fn($item) => (float) ($item->selisih_biaya ?? 0));
    $hasAnyDetailItems = $riwayatLogs->contains(function ($item) {
        if (empty($item->perubahan_field_json) || !is_array($item->perubahan_field_json)) {
            return false;
        }
        foreach ($item->perubahan_field_json as $val) {
            if (is_array($val)) {
                return true;
            }
        }
        return false;
    });

    $fallbackFieldLabels = [
        'cng_mmbtu'              => 'Konsumsi Gas Alam (CNG)',
        'cng_nm3'                => 'Volume Meteran Gas (Nm3)',
        'cng_kurs_jisdor'        => 'Kurs JISDOR BI',
        'cng_tarif_usd'          => 'Tarif Kontrak Gas CNG (USD/MMBTU)',
        'cng_tarif'              => 'Tarif Gas CNG (Rp/MMBTU)',
        'cng_nilai'              => 'Biaya Gas Alam (CNG)',
        'listrik_air_telp_nilai' => 'Listrik PLN, Air & Utilitas',
        'total_overhead_nilai'   => 'Total Biaya Overhead Pabrik (FOH)',
    ];

    $komponenSubLabels = [
        'ENERGI'   => 'Gas CNG',
        'OVERHEAD' => 'Utilitas & FOH',
        'MULTI'    => 'Gas & Utilitas',
    ];

    $formatFieldValue = static function (string $fieldKey, array $item, float $val, bool $isDelta = false): string {
        $type = strtoupper((string) ($item['type'] ?? 'NOMINAL'));
        $unit = trim((string) ($item['unit'] ?? ''));
        $keyLower = strtolower($fieldKey);
        $absVal = $isDelta ? abs($val) : $val;

        $prefix = '';
        if ($isDelta) {
            if ($val > 0) {
                $prefix = '+';
            } elseif ($val < 0) {
                $prefix = '-';
            }
        }

        if ($type === 'QUANTITY' || str_contains($keyLower, 'mmbtu') || str_contains($keyLower, 'nm3')) {
            $isGasQty = str_contains($keyLower, 'mmbtu') || str_contains($keyLower, 'nm3') || strtoupper($unit) === 'MMBTU';
            $decimals = $isGasQty ? 4 : 2;
            $suffix = $unit !== '' ? ' ' . $unit : (str_contains($keyLower, 'mmbtu') ? ' MMBTU' : '');
            return $prefix . number_format($absVal, $decimals, ',', '.') . $suffix;
        }

        if ($type === 'RATE' && (str_contains(strtoupper($unit), 'USD') || str_contains($keyLower, 'tarif_usd'))) {
            return $prefix . '$' . number_format($absVal, 2, ',', '.') . ' / MMBTU';
        }

        if ($type === 'RATE' && str_contains($keyLower, 'cng_tarif')) {
            $decimals = abs($absVal - round($absVal)) >= 0.01 ? 2 : 0;
            return $prefix . 'Rp ' . number_format($absVal, $decimals, ',', '.') . ' / MMBTU';
        }

        $decimals = abs($absVal - round($absVal)) >= 0.01 ? 2 : 0;
        return $prefix . 'Rp ' . number_format($absVal, $decimals, ',', '.');
    };
@endphp

<div class="cng-table-card">
    <div class="cng-table-header">
        <div>
            <div class="cng-table-title">
                <span>Riwayat Penyesuaian Gas &amp; Utilitas ({{ $riwayatTotal }} Catatan &bull; {{ $monthsList[$month] }} {{ $year }})</span>
            </div>
            <p class="cng-table-subtitle">
                Berita acara penyesuaian pemakaian gas CNG, kurs JISDOR, tarif kontrak, dan utilitas pabrik untuk {{ $pabrikLabel ?? 'Semua Lokasi Pabrik' }}.
            </p>
        </div>

        <div class="cng-table-actions no-print">
            @if($hasAnyDetailItems)
                <button type="button"
                        id="btnToggleAllRiwayat"
                        class="btn btn-sm btn-cng-sm-outline"
                        data-state="collapsed"
                        aria-expanded="false">
                    <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                    <span class="cng-toggle-all-label">Buka Semua Rincian</span>
                </button>
            @endif

            <button type="button" data-cng-print="true" class="btn btn-sm btn-cng-sm-outline">
                <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                <span>Cetak Riwayat</span>
            </button>
        </div>
    </div>

    <div class="cng-table-scroll">
        <table class="table-cng-clean table-cng-riwayat">
            <thead>
                <tr>
                    <th class="cng-rcol-no">No</th>
                    <th class="cng-rcol-ba">Berita Acara &amp; Waktu</th>
                    <th class="cng-rcol-spk">Dokumen SPK &amp; Entitas</th>
                    <th class="cng-rcol-komponen">Komponen</th>
                    <th class="cng-rcol-biaya">Perubahan Total Biaya</th>
                    <th class="cng-rcol-hpp">Perubahan HPP / Kg</th>
                    <th class="cng-rcol-alasan">Alasan Penyesuaian</th>
                    <th class="cng-rcol-operator">Operator</th>
                    <th class="cng-rcol-rincian">Rincian &amp; Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($riwayatLogs as $log)
                    @php
                        $spkSeq = (int) ($log->spk_adj_seq ?? 1);
                        $spkTotal = (int) ($log->spk_adj_total ?? 1);
                        $entityCd = strtoupper((string) ($log->entity_cd ?? 'MFI'));
                        $entityTitle = $entityCd === 'BMB' ? 'CV Bahtera Mandiri Bersama' : 'PT Mirasa Food Industry';

                        $adjDateStr = $log->adj_tgl ? \Carbon\Carbon::parse($log->adj_tgl)->format('d/m/Y') : '-';
                        $adjTimeStr = $log->created_at ? $log->created_at->format('H:i') : '';

                        $prod = $log->produksi;
                        $prodNo = $prod?->produksi_no ?: ('SPK #' . $log->produksi_id);
                        $prodDateStr = $prod?->produksi_tgl ? \Carbon\Carbon::parse($prod->produksi_tgl)->format('d/m/Y') : '';
                        $prodShift = $prod?->shift_cd ? ('Shift ' . $prod->shift_cd) : '';
                        $prodLini = trim((string) ($prod?->lini_produksi ?? ''));

                        $komponenCd = strtoupper(trim((string) ($log->kategori_komponen ?: 'MULTI')));
                        $komponenDesc = $komponenSubLabels[$komponenCd] ?? 'Penyesuaian';
                        $komponenClass = match ($komponenCd) {
                            'ENERGI'   => 'cng-komponen-energi',
                            'OVERHEAD' => 'cng-komponen-overhead',
                            default    => 'cng-komponen-multi',
                        };

                        $biayaSebelum = (float) ($log->total_biaya_sebelum ?? 0);
                        $biayaSesudah = (float) ($log->total_biaya_sesudah ?? 0);
                        $selisihBiaya = (float) ($log->selisih_biaya ?? ($biayaSesudah - $biayaSebelum));
                        $isBiayaNaik = $selisihBiaya > 0.5;
                        $isBiayaTurun = $selisihBiaya < -0.5;

                        $hppSebelum = (float) ($log->hpp_sebelum ?? 0);
                        $hppSesudah = (float) ($log->hpp_sesudah ?? 0);
                        $selisihHpp = (float) ($log->selisih_hpp ?? ($hppSesudah - $hppSebelum));
                        $isHppNaik = $selisihHpp > 0.005;
                        $isHppTurun = $selisihHpp < -0.005;

                        $rawAlasan = trim((string) ($log->alasan_txt ?? ''));
                        $isRollbackLog = str_starts_with($rawAlasan, '[Kembalikan ke Data Awal]');
                        $cleanAlasan = trim((string) preg_replace('/\[Ref:\s*[^\]]+\]\s*/i', '', $rawAlasan));
                        if ($cleanAlasan === '') {
                            $cleanAlasan = $rawAlasan !== '' ? $rawAlasan : '-';
                        }

                        if ($isRollbackLog) {
                            $komponenDesc = 'Pemulihan Data Awal';
                        }

                        $canRestoreRow = Auth::user()?->canCreateProduksi()
                            && !empty($log->can_restore_initial)
                            && !empty($log->produksi_id);
                        $spkMetaSummary = implode(' • ', array_filter([$entityCd, $prodDateStr, $prodShift]));
                        $currentBiayaRp = 'Rp ' . number_format((float) ($prod?->total_biaya_produksi ?? $biayaSesudah), 0, ',', '.');
                        $baselineBiayaRp = 'Rp ' . number_format((float) ($log->baseline_total_biaya ?? $biayaSebelum), 0, ',', '.');
                        $currentHppRp = 'Rp ' . number_format((float) ($prod?->hpp_per_kg ?? $hppSesudah), 2, ',', '.');
                        $baselineHppRp = 'Rp ' . number_format((float) ($log->baseline_hpp_per_kg ?? $hppSebelum), 2, ',', '.');

                        $operatorName = $log->user?->name ?: ($log->created_by ?: 'System');
                        $operatorRole = $log->role_cd ? str_replace('_', ' ', (string) $log->role_cd) : 'Operator';

                        $detailItems = [];
                        if (!empty($log->perubahan_field_json) && is_array($log->perubahan_field_json)) {
                            foreach ($log->perubahan_field_json as $fKey => $fVal) {
                                if (is_array($fVal)) {
                                    $detailItems[(string) $fKey] = $fVal;
                                }
                            }
                        }
                        $detailRowId = 'cng_riwayat_detail_' . ($log->adj_id ?? $loop->iteration);
                    @endphp
                    <tr class="cng-riwayat-row">
                        <td class="cng-cell-riwayat-no">
                            <div class="cng-riwayat-index">{{ $loop->iteration }}</div>
                            <span class="cng-riwayat-seq-badge"
                                  title="Penyesuaian ke-{{ $spkSeq }} dari {{ $spkTotal }} pada SPK ini">Ke-{{ $spkSeq }}</span>
                        </td>

                        <td>
                            <div class="cng-riwayat-ba-no">{{ $log->adj_no }}</div>
                            <div class="cng-riwayat-time">
                                {{ $adjDateStr }}@if($adjTimeStr !== '') &bull; {{ $adjTimeStr }} WIB @endif
                            </div>
                        </td>

                        <td>
                            <div class="cng-spk-row">
                                @if($log->produksi_id)
                                    <a href="{{ route('produksi.hpp.show', $log->produksi_id) }}"
                                       class="cng-riwayat-spk-link"
                                       title="Buka detail HPP {{ $prodNo }}">{{ $prodNo }}</a>
                                @else
                                    <span class="cng-spk-no">{{ $prodNo }}</span>
                                @endif
                                <span class="cng-entity-badge" title="{{ $entityTitle }}">{{ $entityCd }}</span>
                            </div>
                            <div class="cng-spk-sub">
                                {{ implode(' • ', array_filter([$prodDateStr, $prodShift, $prodLini])) }}
                            </div>
                        </td>

                        <td class="cng-cell-center">
                            <span class="cng-komponen-badge {{ $komponenClass }}">{{ $komponenCd }}</span>
                            <div class="cng-komponen-sub">{{ $komponenDesc }}</div>
                        </td>

                        <td class="cng-cell-riwayat-num">
                            <div class="cng-riwayat-val-new">Rp {{ number_format($biayaSesudah, 0, ',', '.') }}</div>
                            <div class="cng-riwayat-val-diff">
                                <span>Rp {{ number_format($biayaSebelum, 0, ',', '.') }} &rarr;</span>
                                @if($isBiayaNaik)
                                    <span class="cng-delta-up">+Rp {{ number_format(abs($selisihBiaya), 0, ',', '.') }}</span>
                                @elseif($isBiayaTurun)
                                    <span class="cng-delta-down">-Rp {{ number_format(abs($selisihBiaya), 0, ',', '.') }}</span>
                                @else
                                    <span class="cng-delta-flat">Tetap</span>
                                @endif
                            </div>
                        </td>

                        <td class="cng-cell-riwayat-num">
                            <div class="cng-riwayat-val-new">Rp {{ number_format($hppSesudah, 2, ',', '.') }}</div>
                            <div class="cng-riwayat-val-diff">
                                <span>Rp {{ number_format($hppSebelum, 2, ',', '.') }} &rarr;</span>
                                @if($isHppNaik)
                                    <span class="cng-delta-up">+Rp {{ number_format(abs($selisihHpp), 2, ',', '.') }}</span>
                                @elseif($isHppTurun)
                                    <span class="cng-delta-down">-Rp {{ number_format(abs($selisihHpp), 2, ',', '.') }}</span>
                                @else
                                    <span class="cng-delta-flat">Tetap</span>
                                @endif
                            </div>
                        </td>

                        <td class="cng-cell-riwayat-alasan">
                            <div class="cng-riwayat-alasan-text">{{ $cleanAlasan }}</div>
                        </td>

                        <td>
                            <div class="cng-riwayat-operator-name">{{ $operatorName }}</div>
                            <div class="cng-riwayat-operator-role">{{ $operatorRole }}</div>
                        </td>

                        <td class="cng-cell-center">
                            <div class="cng-riwayat-action-stack">
                                @if(!empty($detailItems))
                                    <button type="button"
                                            class="btn-riwayat-detail"
                                            data-riwayat-toggle="{{ $detailRowId }}"
                                            aria-expanded="false"
                                            aria-controls="{{ $detailRowId }}">
                                        <span>{{ count($detailItems) }} Item</span>
                                        <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                                    </button>
                                @elseif(!$canRestoreRow && !(!empty($log->is_latest_for_spk) && $isRollbackLog))
                                    <span class="cng-rasio-empty">-</span>
                                @endif

                                @if($canRestoreRow)
                                    <button type="button"
                                            class="btn-riwayat-restore no-print"
                                            data-restore-initial-trigger
                                            data-restore-url="{{ route('produksi.hpp.restore-initial', $log->produksi_id) }}"
                                            data-spk-no="{{ $prodNo }}"
                                            data-spk-meta="{{ $spkMetaSummary }}"
                                            data-current-biaya="{{ $currentBiayaRp }}"
                                            data-baseline-biaya="{{ $baselineBiayaRp }}"
                                            data-current-hpp="{{ $currentHppRp }}"
                                            data-baseline-hpp="{{ $baselineHppRp }}"
                                            data-return-tab="riwayat"
                                            title="Kembalikan nilai Gas/Utilitas, HPP WIP, Stok Batch, dan Jurnal ke data awal">
                                        <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h10a8 8 0 018 8v2M3 10l6 6m-6-6l6-6"/></svg>
                                        <span>Kembalikan ke Data Awal</span>
                                    </button>
                                @elseif(!empty($log->is_latest_for_spk) && $isRollbackLog)
                                    <span class="badge-restore-initial-done">Data Awal</span>
                                @endif
                            </div>
                        </td>
                    </tr>

                    @if(!empty($detailItems))
                        <tr id="{{ $detailRowId }}" class="cng-riwayat-detail-row" hidden>
                            <td colspan="9" class="cng-riwayat-detail-cell">
                                <div class="cng-riwayat-detail-box">
                                    <table class="table-riwayat-detail">
                                        <thead>
                                            <tr>
                                                <th class="cng-dcol-label">Parameter &amp; Item Penyesuaian ({{ count($detailItems) }})</th>
                                                <th class="cng-dcol-val">Sebelum</th>
                                                <th class="cng-dcol-val">Sesudah</th>
                                                <th class="cng-dcol-diff">Selisih</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach($detailItems as $fKey => $fVal)
                                                @php
                                                    $isStock = strtoupper((string) ($fVal['type'] ?? '')) === 'STOCK_DEDUCTION';
                                                    $label = trim((string) ($fVal['label'] ?? ($fallbackFieldLabels[$fKey] ?? $fKey)));
                                                    $oldNum = (float) ($fVal['old'] ?? 0);
                                                    $newNum = (float) ($fVal['new'] ?? 0);
                                                    $deltaNum = $newNum - $oldNum;
                                                    $isGasQtyField = strtoupper((string) ($fVal['type'] ?? '')) === 'QUANTITY' || str_contains(strtolower($fKey), 'mmbtu');
                                                    $epsilon = $isGasQtyField ? 0.0001 : 0.01;
                                                    $deltaClass = $deltaNum > $epsilon
                                                        ? 'cng-delta-up'
                                                        : ($deltaNum < -$epsilon ? 'cng-delta-down' : 'cng-delta-flat');
                                                @endphp
                                                <tr>
                                                    <td class="cng-detail-item-label">{{ $label }}</td>
                                                    @if($isStock)
                                                        <td colspan="3" class="cng-detail-item-stock">{{ $fVal['new'] ?? '-' }}</td>
                                                    @else
                                                        <td class="cng-detail-item-old">{{ $formatFieldValue($fKey, $fVal, $oldNum, false) }}</td>
                                                        <td class="cng-detail-item-new">{{ $formatFieldValue($fKey, $fVal, $newNum, false) }}</td>
                                                        <td class="cng-detail-item-diff">
                                                            @if(abs($deltaNum) >= $epsilon)
                                                                <span class="{{ $deltaClass }}">{{ $formatFieldValue($fKey, $fVal, $deltaNum, true) }}</span>
                                                            @else
                                                                <span class="cng-delta-flat">Tetap</span>
                                                            @endif
                                                        </td>
                                                    @endif
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            </td>
                        </tr>
                    @endif
                @empty
                    <tr>
                        <td colspan="9" class="cng-empty-state">
                            <svg width="36" height="36" fill="none" stroke="currentColor" viewBox="0 0 24 24" class="cng-empty-icon" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            <div class="cng-riwayat-empty-title">Belum ada riwayat penyesuaian gas &amp; utilitas</div>
                            <p class="cng-riwayat-empty-desc">
                                Tidak ditemukan berita acara penyesuaian komponen energi atau utilitas untuk <strong>{{ $pabrikLabel ?? 'Semua Lokasi Pabrik' }}</strong> pada periode <strong>{{ $monthsList[$month] }} {{ $year }}</strong>.
                            </p>
                            @if (Auth::user()?->canCreateProduksi())
                                <div class="cng-riwayat-empty-actions no-print">
                                    <a href="{{ route('produksi.adjust-cng-harian', ['tahun' => $year, 'bulan' => $month, 'pabrik' => $pabrikFilter ?? 'ALL']) }}"
                                       class="btn-cng-sm-outline">
                                        <span>Adjust Gas Harian</span>
                                    </a>
                                    <a href="{{ route('produksi.adjust-utilitas', ['tahun' => $year, 'bulan' => $month]) }}"
                                       class="btn-cng-sm-dark">
                                        <span>Adjust Utilitas Bulanan</span>
                                    </a>
                                </div>
                            @endif
                        </td>
                    </tr>
                @endforelse
            </tbody>
            @if($riwayatLogs->isNotEmpty())
                <tfoot>
                    <tr>
                        <td colspan="4" class="cng-tfoot-label">
                            RINGKASAN PERIODE ({{ $riwayatTotal }} BERITA ACARA &bull; {{ $uniqueSpkCount }} SPK):
                        </td>
                        <td class="cng-cell-riwayat-num">
                            @if($netSelisihBiaya > 0.5)
                                <span class="cng-delta-up">+Rp {{ number_format(abs($netSelisihBiaya), 0, ',', '.') }}</span>
                            @elseif($netSelisihBiaya < -0.5)
                                <span class="cng-delta-down">-Rp {{ number_format(abs($netSelisihBiaya), 0, ',', '.') }}</span>
                            @else
                                <span class="cng-delta-flat">Rp 0</span>
                            @endif
                            <div class="cng-tfoot-sub">Akumulasi selisih biaya</div>
                        </td>
                        <td colspan="4" class="cng-tfoot-avg">
                            Urutan terbaru berada di baris paling atas. Badge Ke-N menunjukkan urutan kronologis per SPK.
                        </td>
                    </tr>
                </tfoot>
            @endif
        </table>
    </div>
</div>
