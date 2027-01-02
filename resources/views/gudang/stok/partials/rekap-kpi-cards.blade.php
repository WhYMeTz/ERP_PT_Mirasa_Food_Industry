<div class="rekap-metrics-grid">
    {{-- Card 1: Total Nilai Persediaan --}}
    @if($canViewNilai ?? false)
    <div class="rekap-metric-card">
        <div class="rekap-metric-top">
            <span class="rekap-metric-label">Total Nilai {{ $tab === 'hasil_produksi' ? 'Gudang Jadi' : 'Bahan Baku & Penolong' }}</span>
            <span class="rekap-metric-icon">
                <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/>
                </svg>
            </span>
        </div>
        <div class="rekap-metric-value">
            Rp {{ number_format($totals['grand_nilai_persediaan'], 0, ',', '.') }}
        </div>
        <div class="rekap-metric-footer">
            Estimasi nilai stok {{ $tab === 'hasil_produksi' ? 'barang jadi' : 'bahan baku & penolong' }} per {{ $tanggal }}
        </div>
    </div>
    @endif

    {{-- Card 2: Saldo Fisik Komoditas Utama --}}
    <div class="rekap-metric-card">
        <div class="rekap-metric-top">
            <span class="rekap-metric-label">
                {{ $tab === 'hasil_produksi' ? 'Total Stok Gudang Jadi' : 'Total Bahan Utama' }}
            </span>
            <span class="rekap-metric-icon">
                <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>
                </svg>
            </span>
        </div>
        <div class="rekap-metric-value">
            @if($tab === 'hasil_produksi')
                {{ number_format($totals['total_karton_fg'], 0, ',', '.') }} <span class="rekap-metric-unit">Karton FG</span>
            @else
                {{ number_format($totals['total_singkong_kg'], 0, ',', '.') }} <span class="rekap-metric-unit">Kg Singkong</span>
            @endif
        </div>
        <div class="rekap-metric-footer">
            @if($tab === 'hasil_produksi')
                + {{ number_format($totals['total_berko_kg'], 1, ',', '.') }} Kg Berko (WIP)
            @else
                + {{ number_format($totals['total_minyak_kg'], 1, ',', '.') }} Kg Minyak / CNG
            @endif
        </div>
    </div>

    {{-- Card 3: Pergerakan Mutasi Hari Ini --}}
    <div class="rekap-metric-card">
        <div class="rekap-metric-top">
            <span class="rekap-metric-label">Mutasi Hari Ini (IN / OUT)</span>
            <span class="rekap-metric-icon">
                <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M7 16V4m0 0L3 8m4-4l4 4m6 0v12m0 0l4-4m-4 4l-4-4"/>
                </svg>
            </span>
        </div>
        <div class="rekap-metric-value">
            <span class="rekap-val-in">+{{ number_format($totals['grand_masuk'], 1, ',', '.') }}</span>
            <span class="rekap-metric-sep">/</span>
            <span class="rekap-val-out">-{{ number_format($totals['grand_keluar'], 1, ',', '.') }}</span>
        </div>
        <div class="rekap-metric-footer">
            <strong>{{ $totals['sku_bergerak_count'] }}</strong> komoditas bergerak pada {{ $tanggal }}
        </div>
    </div>

    {{-- Card 4: Status Ambang Batas SKU --}}
    <div class="rekap-metric-card">
        <div class="rekap-metric-top">
            <span class="rekap-metric-label-wrap">
                @if($totals['sku_habis'] > 0)
                    <span class="rekap-dot-indicator rekap-dot-danger" aria-hidden="true"></span>
                @elseif($totals['sku_rendah'] > 0)
                    <span class="rekap-dot-indicator rekap-dot-warning" aria-hidden="true"></span>
                @endif
                <span class="rekap-metric-label">Status Ambang Batas SKU</span>
            </span>
            <span class="rekap-metric-icon">
                <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                </svg>
            </span>
        </div>
        <div class="rekap-metric-value rekap-metric-split">
            <span>{{ $totals['sku_aman'] }} <span class="rekap-metric-unit">Aman</span></span>
            <span class="rekap-metric-sep">&middot;</span>
            <span class="{{ $totals['sku_rendah'] > 0 ? 'rekap-val-warn' : 'rekap-val-muted' }}">
                {{ $totals['sku_rendah'] }} <span class="rekap-metric-unit">Rendah</span>
            </span>
            <span class="rekap-metric-sep">&middot;</span>
            <span class="{{ $totals['sku_habis'] > 0 ? 'rekap-val-out' : 'rekap-val-muted' }}">
                {{ $totals['sku_habis'] }} <span class="rekap-metric-unit">Habis</span>
            </span>
        </div>
        <div class="rekap-metric-footer">
            Monitoring dari total <strong>{{ $totals['total_sku'] }} SKU</strong> terdaftar
        </div>
    </div>
</div>
