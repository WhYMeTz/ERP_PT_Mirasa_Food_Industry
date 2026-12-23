{{-- FORM PENYESUAIAN TAGIHAN BULANAN FAKTUR TOTAL VENDOR --}}
@if($workDaysCount == 0)
    <div class="cng-empty-card">
        <svg width="44" height="44" fill="none" stroke="currentColor" viewBox="0 0 24 24" class="cng-empty-card-icon"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
        <div class="cng-empty-title">
            Tidak Ada Catatan Produksi
        </div>
        <p class="cng-empty-desc">
            Belum terdapat lembar catatan produksi pada periode <strong>{{ $monthsList[$month] }} {{ $year }}</strong>.
        </p>
    </div>
@else
    <form id="formMainAdjustUtilitas" action="{{ route('produksi.adjust-utilitas.store') }}" method="POST">
        @csrf
        <input type="hidden" name="tahun" value="{{ $year }}">
        <input type="hidden" name="bulan" value="{{ $month }}">
        <input type="hidden" name="redirect_to" value="adjust">
        <input type="hidden" name="adjust_cng" value="1">
        <input type="hidden" name="adjust_listrik" value="0">

        @if(($pabrikFilter ?? 'ALL') !== 'ALL')
            <div class="cng-info-banner">
                <div class="cng-info-banner-content">
                    <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <span>Saat ini Anda memfilter tampilan ke <strong>{{ $pabrikLabel ?? ($pabrikFilter === 'BMB' ? 'CV Bahtera Mandiri Bersama' : 'PT Mirasa Food Industry') }}</strong>. Rekonsiliasi faktur vendor PGN/CNG umumnya mencakup totalitas konsolidasi seluruh pabrik.</span>
                </div>
                <a href="{{ route('produksi.cng-monitoring', ['tahun' => $year, 'bulan' => $month, 'tab' => 'bulanan', 'pabrik' => 'ALL']) }}" class="cng-info-banner-link">
                    Beralih ke Konsolidasi &raquo;
                </a>
            </div>
        @endif

        <div class="cng-form-card">
            <div class="cng-form-card-header">
                <div class="cng-form-card-title-wrap">
                    <div class="cng-form-card-icon">
                        <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                    </div>
                    <div>
                        <h2 class="cng-form-card-title">
                            Rekonsiliasi Faktur Tagihan Gas Bulanan
                        </h2>
                        <span class="cng-form-card-subtitle">
                            Masukkan total tagihan faktur aktual bulanan dari vendor PGN/CNG, lalu pilih metode distribusi biaya ke seluruh hari produksi.
                        </span>
                    </div>
                </div>
                <span class="cng-badge-neutral">
                    Fleksibel &bull; {{ $workDaysCount }} Hari Kerja
                </span>
            </div>

            <div class="cng-form-card-body">
                {{-- PARAMETER TOTAL TAGIHAN & METODE ALOKASI --}}
                <div class="cng-bulanan-grid">
                    {{-- TOTAL TAGIHAN FAKTUR --}}
                    <div class="cng-param-box">
                        <label for="total_cng_tagihan" class="cng-param-label">
                            Total Nilai Tagihan Faktur Vendor (Rupiah): <span class="cng-required-mark">*</span>
                        </label>
                        <div class="input-addon-group">
                            <span class="addon-prefix cng-addon-prefix">Rp</span>
                            <input type="number" step="any" min="0"
                                   name="total_cng_tagihan"
                                   id="total_cng_tagihan"
                                   class="form-control cng-input-nominal"
                                   value="{{ round($totalNilaiRp, 0) }}"
                                   placeholder="0"
                                   required>
                        </div>
                        <small class="cng-param-help">
                            Total nominal akhir pada faktur pajak / invoice resmi vendor untuk bulan {{ $monthsList[$month] }} {{ $year }}.
                        </small>
                    </div>

                    {{-- PILIHAN METODE DISTRIBUSI TAGIHAN --}}
                    <div class="cng-param-box-flex">
                        <div>
                            <label for="mode_cng" class="cng-param-label">
                                Metode Pembagian Biaya Tagihan:
                            </label>
                            <select name="mode_cng" id="mode_cng" class="form-control cng-select-mode">
                                <option value="total_tagihan" selected>1. Proporsional Pemakaian Gas (MMBTU &bull; {{ number_format($totalMmbtu, 2, ',', '.') }} MMBTU)</option>
                                <option value="proporsional_wip">2. Proporsional Hasil Produksi (Total WIP &bull; {{ number_format($totalWipKg, 0, ',', '.') }} Kg)</option>
                                <option value="bagi_rata">3. Dibagi Rata Flat (Bagi rata per {{ $workDaysCount }} Hari Kerja)</option>
                            </select>
                        </div>
                        <span class="cng-param-help">
                            Sistem otomatis menghitung beban gas dan merevisi HPP per kg di setiap dokumen produksi terkait.
                        </span>
                    </div>
                </div>

                {{-- TOMBOL AKSI ALOKASI BULANAN --}}
                <div class="cng-form-footer-actions">
                    <button type="submit" class="btn-cng-primary-dark">
                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                        <span>Terapkan Rekonsiliasi Faktur Bulanan</span>
                    </button>
                </div>
            </div>
        </div>
    </form>
@endif
