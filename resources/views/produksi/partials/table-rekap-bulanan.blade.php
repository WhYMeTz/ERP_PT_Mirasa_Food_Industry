{{-- ════════════════════════════════════════════════════════════════ --}}
{{--  TABEL REKAPITULASI HPP BULANAN / TAHUNAN (12 BULAN KONSOLIDASI) --}}
{{--  ERP PT Mirasa Food Industry - Analisis Eksekutif Tren Finansial --}}
{{-- ════════════════════════════════════════════════════════════════ --}}

<div class="card" style="margin-bottom: 2rem; border: 1px solid #e2e8f0; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,0.02); overflow: hidden;">
    <div class="card-header" style="background: #ffffff; padding: 0.85rem 1.25rem; border-bottom: 1px solid #e2e8f0; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.75rem;">
        <div style="display: flex; align-items: center; gap: 0.65rem;">
            <div>
                <span style="font-size: 0.925rem; font-weight: 700; color: #0f172a; letter-spacing: -0.01em;">
                    Konsolidasi HPP Bulanan Tahun {{ $year }}
                </span>
                <span style="font-size: 0.725rem; color: #64748b; margin-left: 0.4rem;">
                    Buku Besar Akumulasi Biaya Manufaktur per Bulan
                </span>
            </div>
        </div>

        <div style="display: flex; align-items: center; gap: 0.5rem;">
            <span style="font-size: 0.725rem; background: #f8fafc; color: #475569; padding: 0.2rem 0.55rem; border-radius: 4px; font-weight: 600; border: 1px solid #e2e8f0;">
                Total: {{ $yearlyReport['annual_totals']['total_work_days'] }} Hari Kerja Terdata
            </span>
        </div>
    </div>

    {{-- KONTEN TABEL BULANAN (100% FIT DI LAYAR) --}}
    <table class="table-compact-hpp">
        <thead>
            <tr>
                <th style="width: 12%;">Bulan</th>
                <th style="width: 8%; text-align: center;">Hari Kerja</th>
                <th style="width: 12%; text-align: right;">Bahan Baku (Kg)</th>
                <th style="width: 11%; text-align: right;">Output WIP (Kg)</th>
                <th style="width: 9%; text-align: center;">Rendemen</th>
                <th style="width: 11%; text-align: right;">Biaya Bahan (Rp)</th>
                <th style="width: 11%; text-align: right;">Energi &amp; Upah (Rp)</th>
                <th style="width: 13%; text-align: right;">Total Biaya (Rp)</th>
                <th style="width: 10%; text-align: right;">HPP / Kg</th>
                <th style="width: 8%; text-align: center;">Jurnal</th>
            </tr>
        </thead>
        <tbody>
            @php
                $nowYear = (int) now()->year;
                $nowMonth = (int) now()->month;
                $visibleMonths = collect($yearlyReport['months'])->filter(function ($m) use ($year, $nowYear, $nowMonth) {
                    if (!empty($m['has_data'])) {
                        return true;
                    }
                    $isPastMonth = ((int) $year < $nowYear) || ((int) $year === $nowYear && (int) $m['month_num'] < $nowMonth);
                    return !$isPastMonth;
                })->values();
            @endphp
            @forelse ($visibleMonths as $m)
                @if ($m['has_data'])
                    @php
                        // Status Rendemen Bulanan
                        $rendemen = (float) $m['rendemen'];
                        if ($rendemen >= 33.0) {
                            $rBadgeBg = '#f0fdf4'; $rBadgeColor = '#166534'; $rBorder = '#bbf7d0';
                        } elseif ($rendemen >= 30.0) {
                            $rBadgeBg = '#fffbeb'; $rBadgeColor = '#92400e'; $rBorder = '#fde68a';
                        } else {
                            $rBadgeBg = '#fef2f2'; $rBadgeColor = '#991b1b'; $rBorder = '#fecaca';
                        }

                        $biayaBahanMinyak = $m['singkong_nilai'] + $m['minyak_nilai'];
                        $biayaEnergiUpah = $m['cng_nilai'] + $m['tk_nilai'];
                    @endphp

                    <tr class="main-data-row">
                        {{-- Nama Bulan --}}
                        <td>
                            <div style="font-weight: 700; color: #0f172a; font-size: 0.825rem;">
                                {{ $m['month_name'] }}
                            </div>
                            <span style="font-size: 0.675rem; color: #64748b;">
                                Periode {{ sprintf('%02d', $m['month_num']) }}/{{ $year }}
                            </span>
                        </td>

                        {{-- Hari Kerja --}}
                        <td style="text-align: center;">
                            <span style="font-size: 0.725rem; font-weight: 700; background: #f1f5f9; color: #334155; padding: 0.15rem 0.45rem; border-radius: 4px; border: 1px solid #e2e8f0;">
                                {{ $m['work_days'] }} Hari
                            </span>
                        </td>

                        {{-- Singkong Mentah (Kg & Nilai) --}}
                        <td style="text-align: right;">
                            @if(($m['finalized_days'] ?? 0) > 0)
                                <div style="font-weight: 700; font-size: 0.85rem; color: #0f172a; font-variant-numeric: tabular-nums;">
                                    {{ number_format($m['singkong_qty'], 0, ',', '.') }} <span style="font-size: 0.675rem; color: #64748b; font-weight: 400;">kg</span>
                                </div>
                                <div style="color: #64748b; font-size: 0.675rem; font-variant-numeric: tabular-nums;">
                                    Rp {{ number_format($m['singkong_nilai'], 0, ',', '.') }}
                                </div>
                            @else
                                <span style="color: #94a3b8;">-</span>
                            @endif
                        </td>

                        {{-- Output WIP (Kg) --}}
                        <td style="text-align: right;">
                            @if(($m['finalized_days'] ?? 0) > 0)
                                <div style="font-weight: 700; font-size: 0.85rem; color: #0f172a; font-variant-numeric: tabular-nums;">
                                    {{ number_format($m['total_wip_qty'], 2, ',', '.') }} <span style="font-size: 0.675rem; color: #64748b; font-weight: 400;">kg</span>
                                </div>
                            @else
                                <span style="color: #94a3b8;">-</span>
                            @endif
                        </td>

                        {{-- Rendemen (%) --}}
                        <td style="text-align: center;">
                            @if(($m['finalized_days'] ?? 0) > 0)
                                @php
                                    $rKupas = $m['rendemen_kupas'] ?? null;
                                    $rKulit = $m['rendemen_kulit'] ?? null;
                                    $rendStyleFn = function (float $val, string $tipe): array {
                                        if ($tipe === 'KUPAS') {
                                            return $val >= 44 ? ['#f0fdf4', '#166534', '#bbf7d0'] : ($val >= 40 ? ['#fffbeb', '#92400e', '#fde68a'] : ['#fef2f2', '#991b1b', '#fecaca']);
                                        }
                                        return $val >= 33 ? ['#f0fdf4', '#166534', '#bbf7d0'] : ($val >= 30 ? ['#fffbeb', '#92400e', '#fde68a'] : ['#fef2f2', '#991b1b', '#fecaca']);
                                    };
                                @endphp
                                @if($rKupas !== null && $rKulit !== null)
                                    @php
                                        [$bgK, $clK, $bdK] = $rendStyleFn((float) $rKupas, 'KUPAS');
                                        [$bgL, $clL, $bdL] = $rendStyleFn((float) $rKulit, 'KULIT');
                                    @endphp
                                    <div style="display: flex; flex-direction: column; align-items: center; gap: 3px;">
                                        <span style="display: inline-block; font-weight: 700; font-size: 0.72rem; background: {{ $bgK }}; color: {{ $clK }}; border: 1px solid {{ $bdK }}; padding: 0.12rem 0.4rem; border-radius: 4px; font-variant-numeric: tabular-nums; white-space: nowrap;">
                                            Kupas: {{ number_format((float) $rKupas, 2, ',', '.') }}%
                                        </span>
                                        <span style="display: inline-block; font-weight: 700; font-size: 0.72rem; background: {{ $bgL }}; color: {{ $clL }}; border: 1px solid {{ $bdL }}; padding: 0.12rem 0.4rem; border-radius: 4px; font-variant-numeric: tabular-nums; white-space: nowrap;">
                                            Kulit: {{ number_format((float) $rKulit, 2, ',', '.') }}%
                                        </span>
                                    </div>
                                @elseif($rKupas !== null)
                                    @php [$bgK, $clK, $bdK] = $rendStyleFn((float) $rKupas, 'KUPAS'); @endphp
                                    <span style="display: inline-block; font-weight: 700; font-size: 0.775rem; background: {{ $bgK }}; color: {{ $clK }}; border: 1px solid {{ $bdK }}; padding: 0.18rem 0.45rem; border-radius: 4px; font-variant-numeric: tabular-nums;">
                                        {{ number_format((float) $rKupas, 2, ',', '.') }}%
                                    </span>
                                    <div style="font-size: 0.62rem; color: #64748b; margin-top: 2px;">Kupas</div>
                                @elseif($rKulit !== null)
                                    @php [$bgL, $clL, $bdL] = $rendStyleFn((float) $rKulit, 'KULIT'); @endphp
                                    <span style="display: inline-block; font-weight: 700; font-size: 0.775rem; background: {{ $bgL }}; color: {{ $clL }}; border: 1px solid {{ $bdL }}; padding: 0.18rem 0.45rem; border-radius: 4px; font-variant-numeric: tabular-nums;">
                                        {{ number_format((float) $rKulit, 2, ',', '.') }}%
                                    </span>
                                    <div style="font-size: 0.62rem; color: #64748b; margin-top: 2px;">Kulit</div>
                                @else
                                    <span style="display: inline-block; font-weight: 700; font-size: 0.775rem; background: {{ $rBadgeBg }}; color: {{ $rBadgeColor }}; border: 1px solid {{ $rBorder }}; padding: 0.18rem 0.45rem; border-radius: 4px; font-variant-numeric: tabular-nums;">
                                        {{ number_format($rendemen, 2, ',', '.') }}%
                                    </span>
                                @endif
                            @else
                                <span style="color: #94a3b8; font-size: 0.75rem; font-weight: 600;">-</span>
                            @endif
                        </td>

                        {{-- Biaya Bahan Baku & Minyak --}}
                        <td style="text-align: right;">
                            @if(($m['finalized_days'] ?? 0) > 0)
                                <div style="font-weight: 600; font-size: 0.825rem; color: #334155; font-variant-numeric: tabular-nums;">
                                    Rp {{ number_format($biayaBahanMinyak, 0, ',', '.') }}
                                </div>
                                <div style="color: #94a3b8; font-size: 0.65rem;">
                                    Singkong + Minyak
                                </div>
                            @else
                                <span style="color: #94a3b8;">-</span>
                            @endif
                        </td>

                        {{-- Biaya Energi CNG & Upah --}}
                        <td style="text-align: right;">
                            @if(($m['finalized_days'] ?? 0) > 0)
                                <div style="font-weight: 600; font-size: 0.825rem; color: #334155; font-variant-numeric: tabular-nums;">
                                    Rp {{ number_format($biayaEnergiUpah, 0, ',', '.') }}
                                </div>
                                <div style="color: #94a3b8; font-size: 0.65rem;">
                                    Gas + Tenaga Kerja
                                </div>
                            @else
                                <span style="color: #94a3b8;">-</span>
                            @endif
                        </td>

                        {{-- Total Biaya Produksi --}}
                        <td style="text-align: right;">
                            @if(($m['finalized_days'] ?? 0) > 0)
                                <div style="font-weight: 700; font-size: 0.875rem; color: #0f172a; font-variant-numeric: tabular-nums;">
                                    Rp {{ number_format($m['total_biaya'], 0, ',', '.') }}
                                </div>
                                <div style="color: #64748b; font-size: 0.65rem;">
                                    {{ $m['finalized_days'] }} Hari Final
                                </div>
                            @else
                                <span style="font-size: 0.75rem; color: #b45309; font-weight: 600;">Belum Final</span>
                            @endif
                        </td>

                        {{-- HPP / Kg --}}
                        <td style="text-align: right;">
                            @if(($m['finalized_days'] ?? 0) > 0)
                                <div style="font-weight: 800; font-size: 0.9rem; color: #0f172a; font-family: monospace; font-variant-numeric: tabular-nums;">
                                    Rp {{ number_format($m['hpp_per_kg'], 0, ',', '.') }}
                                </div>
                                <span style="font-size: 0.625rem; color: #64748b; font-weight: 600; text-transform: uppercase;">
                                    Beban Pokok
                                </span>
                            @else
                                <span style="font-size: 0.75rem; color: #94a3b8; font-weight: 600;">-</span>
                            @endif
                        </td>

                        {{-- Aksi: Buka Jurnal Harian --}}
                        <td style="text-align: center;">
                            <a href="{{ route('produksi.rekap', ['mode' => 'harian', 'tahun' => $year, 'bulan' => $m['month_num']]) }}" class="btn-corp" style="padding: 0.25rem 0.5rem; font-size: 0.725rem; font-weight: 600;" title="Buka buku rincian harian bulan {{ $m['month_name'] }}">
                                <span>Harian &rarr;</span>
                            </a>
                        </td>
                    </tr>
                @else
                    {{-- BULAN KOSONG / BELUM ADA DATA --}}
                    <tr style="border-bottom: 1px solid #f1f5f9; background: #ffffff;">
                        <td style="padding: 0.55rem 0.85rem; color: #94a3b8; font-weight: 600; font-size: 0.8rem;">
                            {{ $m['month_name'] }}
                        </td>
                        <td style="text-align: center; color: #cbd5e1; font-size: 0.75rem;">—</td>
                        <td colspan="7" style="padding: 0.55rem 0.85rem; color: #cbd5e1; font-style: italic; font-size: 0.75rem;">
                            Belum ada catatan operasional manufaktur pada bulan ini.
                        </td>
                        <td style="text-align: center;">
                            <a href="{{ route('produksi.rekap', ['mode' => 'harian', 'tahun' => $year, 'bulan' => $m['month_num']]) }}" class="btn-corp" style="padding: 0.2rem 0.45rem; font-size: 0.7rem; color: #94a3b8; border-color: #e2e8f0;" title="Buka lembar input/rekap bulan {{ $m['month_name'] }}">
                                <span>Buka &rarr;</span>
                            </a>
                        </td>
                    </tr>
                @endif
            @empty
                <tr>
                    <td colspan="10" style="text-align: center; padding: 1.5rem; color: #94a3b8; font-style: italic; font-size: 0.825rem;">
                        Belum ada catatan operasional manufaktur pada tahun {{ $year }}.
                    </td>
                </tr>
            @endforelse
        </tbody>

        {{-- FOOTER TOTAL SETAHUN --}}
        @php
            $an = $yearlyReport['annual_totals'];
        @endphp
        <tfoot style="background: #f8fafc; border-top: 2px solid #cbd5e1; font-weight: 700; font-size: 0.825rem;">
            <tr>
                <td style="padding: 0.75rem 0.85rem; color: #0f172a; text-transform: uppercase; font-size: 0.775rem;">
                    TOTAL TAHUN {{ $year }}
                </td>
                <td style="text-align: center; padding: 0.75rem 0.85rem; color: #0f172a;">
                    {{ $an['total_work_days'] }} Hari
                </td>
                <td style="text-align: right; padding: 0.75rem 0.85rem; color: #0f172a;">
                    @if(($an['finalized_days'] ?? 0) > 0)
                        <div>{{ number_format($an['singkong_qty'], 0, ',', '.') }} kg</div>
                        <div style="color: #64748b; font-weight: 500; font-size: 0.675rem;">Rp {{ number_format($an['singkong_nilai'], 0, ',', '.') }}</div>
                    @else
                        <span style="color: #94a3b8;">-</span>
                    @endif
                </td>
                <td style="text-align: right; padding: 0.75rem 0.85rem; color: #0f172a;">
                    @if(($an['finalized_days'] ?? 0) > 0)
                        {{ number_format($an['total_wip_qty'], 2, ',', '.') }} kg
                    @else
                        <span style="color: #94a3b8;">-</span>
                    @endif
                </td>
                <td style="text-align: center; padding: 0.75rem 0.85rem; color: #0f172a;">
                    @if(($an['finalized_days'] ?? 0) > 0)
                        @php
                            $anKupas = $an['rendemen_kupas'] ?? null;
                            $anKulit = $an['rendemen_kulit'] ?? null;
                        @endphp
                        @if($anKupas !== null && $anKulit !== null)
                            <div style="font-size: 0.74rem; line-height: 1.45; white-space: nowrap; font-variant-numeric: tabular-nums;">
                                <div>Kupas: <strong>{{ number_format((float) $anKupas, 2, ',', '.') }}%</strong></div>
                                <div style="color: #475569;">Kulit: <strong>{{ number_format((float) $anKulit, 2, ',', '.') }}%</strong></div>
                            </div>
                        @elseif($anKupas !== null)
                            <div>{{ number_format((float) $anKupas, 2, ',', '.') }}%</div>
                            <div style="font-size: 0.64rem; color: #64748b; font-weight: 500;">Kupas</div>
                        @elseif($anKulit !== null)
                            <div>{{ number_format((float) $anKulit, 2, ',', '.') }}%</div>
                            <div style="font-size: 0.64rem; color: #64748b; font-weight: 500;">Kulit</div>
                        @else
                            {{ number_format($an['rendemen'], 2, ',', '.') }}%
                        @endif
                    @else
                        <span style="color: #94a3b8;">-</span>
                    @endif
                </td>
                <td colspan="2" style="text-align: right; padding: 0.75rem 0.85rem; color: #64748b; font-weight: 500; font-size: 0.725rem;">
                    Akumulasi Biaya Setahun:
                </td>
                <td style="text-align: right; padding: 0.75rem 0.85rem; color: #0f172a;">
                    Rp {{ number_format($an['total_biaya'], 0, ',', '.') }}
                </td>
                <td style="text-align: right; padding: 0.75rem 0.85rem; color: #0f172a; font-family: monospace;">
                    Rp {{ number_format($an['hpp_per_kg'], 0, ',', '.') }}
                </td>
                <td></td>
            </tr>
        </tfoot>
    </table>
</div>
