{{-- ========================================================================= --}}
{{-- PARTIAL: FORM INSPEKSI QC KHUSUS SINGKONG                                 --}}
{{-- NO DOKUMEN: MFI/HACCP-04/FRM-03/048/VIII/2021                             --}}
{{-- ========================================================================= --}}

{{-- MONITORING STOK GUDANG SINGKONG GRADE A & GRADE B (REAL-TIME) --}}
<div id="singkongStockWidget" class="singkong-stock-card" style="display: {{ old('kategori_barang', $initialKomoditas ?? 'SINGKONG') === 'SINGKONG' ? 'block' : 'none' }};">
    <div class="singkong-stock-header">
        <div class="singkong-stock-title">
            <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
            <span>STATUS STOK GUDANG SINGKONG (REAL-TIME)</span>
        </div>
        <span class="qc-panen-badge">Total: {{ number_format($stokSingkongTotal ?? (($stokSingkongA ?? 0) + ($stokSingkongB ?? 0)), 0, ',', '.') }} KG &bull; Data Riil Gudang</span>
    </div>

    <div class="singkong-stock-grid">
        <div class="singkong-metric-box grade-a">
            <div>
                <span class="singkong-metric-label">Singkong Grade A</span>
                <div class="singkong-metric-value">
                    {{ number_format($stokSingkongA ?? 0, 0, ',', '.') }} <span class="singkong-metric-unit">KG</span>
                </div>
            </div>
            <span class="singkong-metric-badge badge-neutral-ok">
                <span class="badge-dot-green"></span>
                <span>Stok Aman</span>
            </span>
        </div>

        <div class="singkong-metric-box grade-b {{ ($stokSingkongB ?? 0) > 1000 ? 'is-full' : '' }}">
            <div>
                <span class="singkong-metric-label">Singkong Grade B</span>
                <div class="singkong-metric-value" id="widgetStokGradeB">
                    {{ number_format($stokSingkongB ?? 0, 0, ',', '.') }} <span class="singkong-metric-unit">KG</span>
                </div>
            </div>
            <span class="singkong-metric-badge {{ ($stokSingkongB ?? 0) > 1000 ? 'badge-warning-amber' : 'badge-neutral-ok' }}">
                @if (($stokSingkongB ?? 0) > 1000)
                    <span class="badge-dot-amber"></span>
                    <span>Kapasitas Penuh</span>
                @else
                    <span class="badge-dot-green"></span>
                    <span>Stok Normal</span>
                @endif
            </span>
        </div>
    </div>

    <div class="singkong-stock-note">
        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
        <span>Pedoman QC: Jika hasil fisik kedatangan tergolong <strong>Grade B</strong> dan kapasitas Grade B gudang menumpuk, pertimbangkan penolakan kedatangan atau konfirmasi QC Supervisor sebelum pembongkaran.</span>
    </div>
</div>

{{-- CONTAINER INSPEKSI FISIK SINGKONG (DYNAMIC CARDS DARI JS) --}}
<div id="singkongContainer" style="display: flex; flex-direction: column; gap: 1.25rem;">
    {{-- Di-render secara dinamis oleh JS via createItemCard() --}}
</div>
