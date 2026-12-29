@if ($selectedBarang)
    <div class="ledger-metrics-grid">
        <div class="ledger-metric-card">
            <div class="ledger-metric-top">
                <span class="ledger-metric-label">Komoditas Aktif</span>
                <span class="ledger-metric-icon">
                    <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>
                    </svg>
                </span>
            </div>
            <div class="ledger-metric-title-row">
                <span class="ledger-metric-value">{{ $selectedBarang->barang_nm }}</span>
                <span class="ledger-code-pill">{{ $selectedBarang->barang_cd }}</span>
            </div>
            <div class="ledger-metric-footer">
                Kategori: <strong>{{ $selectedBarang->jenisBarang?->jenis_barang_nm ?? '-' }}</strong> &middot;
                Satuan Dasar: <strong>{{ $selectedBarang->satuanDasar?->satuan_nm ?? '-' }} ({{ $selectedBarang->satuanDasar?->satuan_cd ?? '-' }})</strong>
            </div>
        </div>

        <div class="ledger-metric-card">
            <div class="ledger-metric-top">
                <span class="ledger-metric-label">Total Saldo Fisik Gudang</span>
                <span class="ledger-metric-icon">
                    <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4"/>
                    </svg>
                </span>
            </div>
            <div class="ledger-metric-value ledger-metric-value-lg">
                {{ number_format((float) $totalStok, 2, ',', '.') }}
                <span class="ledger-metric-unit">{{ $selectedBarang->satuanDasar?->satuan_cd ?? '' }}</span>
            </div>
            <div class="ledger-metric-footer">
                Akumulasi saldo fisik on-hand sesuai filter lokasi
            </div>
        </div>

        <div class="ledger-metric-card">
            <div class="ledger-metric-top">
                <span class="ledger-metric-label">Total Mutasi Tercatat</span>
                <span class="ledger-metric-icon">
                    <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                    </svg>
                </span>
            </div>
            <div class="ledger-metric-value ledger-metric-value-lg">
                {{ $ledgerList ? $ledgerList->total() : 0 }}
                <span class="ledger-metric-unit">Transaksi</span>
            </div>
            <div class="ledger-metric-footer">
                Riwayat audit trail pergerakan stok masuk &amp; keluar
            </div>
        </div>
    </div>
@endif
