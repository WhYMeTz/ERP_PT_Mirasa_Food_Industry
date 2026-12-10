@php
    $queueItems = $unbilledGrnList ?? collect();
    $gasQueueItems = $unbilledGasPeriods ?? collect();
    $queueTotal = $queueItems->count() + $gasQueueItems->count();
    $queueSuppliers = $queueItems
        ->map(function ($item) {
            return [
                'id' => (string) ($item['supplier_id'] ?? ''),
                'name' => (string) ($item['supplier']['supplier_nm'] ?? '-'),
            ];
        })
        ->filter(fn ($s) => $s['id'] !== '')
        ->unique('id')
        ->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE)
        ->values();

    $grnPeriods = $queueItems
        ->map(function ($item) {
            $rawDate = $item['terima_tgl'] ?? ($item['tgl_terima'] ?? null);
            if (empty($rawDate)) {
                return null;
            }
            try {
                return \Carbon\Carbon::parse($rawDate)->format('Y-m');
            } catch (\Throwable $e) {
                return null;
            }
        });

    $gasPeriods = $gasQueueItems
        ->map(fn ($gas) => !empty($gas['periode']) ? (string) $gas['periode'] : null);

    $queuePeriods = $grnPeriods
        ->merge($gasPeriods)
        ->filter(fn ($ym) => is_string($ym) && preg_match('/^\d{4}-\d{2}$/', $ym))
        ->unique()
        ->sortDesc()
        ->values()
        ->map(function ($ym) {
            try {
                $label = \Carbon\Carbon::createFromFormat('Y-m', $ym)->locale('id')->translatedFormat('M Y');
            } catch (\Throwable $e) {
                $label = $ym;
            }
            return [
                'value' => $ym,
                'label' => $label,
            ];
        });
@endphp

@if ($queueTotal > 0)
    <div class="erp-queue-filter-bar">
        <div class="erp-queue-filter-controls">
            <div class="erp-queue-search-wrap">
                <svg class="erp-queue-search-icon" width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                </svg>
                <label for="queueSearchInput" class="sr-only">Cari No. GRN, PO, Surat Jalan, Periode Gas, atau Supplier</label>
                <input type="text"
                       id="queueSearchInput"
                       class="erp-search-input erp-queue-search-input"
                       placeholder="Cari No. GRN, PO, Surat Jalan, Periode Gas, atau Supplier..."
                       autocomplete="off">
            </div>

            <select id="queueTypeFilter" aria-label="Filter jenis antrean faktur" class="erp-select-input erp-queue-select erp-queue-type-select">
                <option value="ALL">Semua Jenis</option>
                <option value="GRN">Penerimaan Barang (GRN)</option>
                <option value="GAS">Tagihan Gas (CNG)</option>
            </select>

            <select id="queuePabrikFilter" aria-label="Filter pabrik tagihan gas" class="erp-select-input erp-queue-select erp-queue-pabrik-select is-hidden" style="display: none;">
                <option value="ALL">Semua Pabrik</option>
                <option value="MFI">Pabrik MFI (Barat)</option>
                <option value="BMB">Pabrik BMB (Timur)</option>
            </select>

            <select id="queueSupplierFilter" aria-label="Filter supplier antrean faktur" class="erp-select-input erp-queue-select erp-queue-supplier-select">
                <option value="">Semua Supplier</option>
                @foreach ($queueSuppliers as $supp)
                    <option value="{{ $supp['id'] }}">{{ $supp['name'] }}</option>
                @endforeach
            </select>

            <select id="queuePeriodFilter" aria-label="Filter periode antrean faktur" class="erp-select-input erp-queue-select erp-queue-period-select">
                <option value="ALL">Semua Periode</option>
                @foreach ($queuePeriods as $periodOpt)
                    <option value="{{ $periodOpt['value'] }}">{{ $periodOpt['label'] }}</option>
                @endforeach
            </select>

            <button type="button"
                    id="btnResetQueueFilter"
                    class="btn-erp-reset"
                    style="display: none;">
                Reset
            </button>
        </div>

        <div id="queueFilterCount"
             class="erp-queue-filter-count"
             data-total="{{ $queueTotal }}">
            {{ $queueTotal }} antrean siap difakturkan
        </div>
    </div>

    <div class="erp-queue-table-scroll">
        <table class="erp-table erp-queue-table">
            <thead>
                <tr>
                    <th>No. Dokumen &amp; Periode</th>
                    <th>Supplier / Utilitas</th>
                    <th>Referensi / Pemakaian</th>
                    <th class="col-center">Jumlah</th>
                    <th class="col-right">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($gasQueueItems as $gas)
                    @php
                        $gasPabrik = $gas['pabrik'] ?? 'MFI';
                        $gasPabrikLabel = $gas['pabrik_label'] ?? ($gasPabrik === 'BMB' ? 'Pabrik BMB (Timur)' : 'Pabrik MFI (Barat)');
                        $gasPeriod = (string) ($gas['periode'] ?? '');
                        $gasDocNo = 'GAS-' . $gasPabrik . '-' . $gasPeriod;
                        $gasSearchText = mb_strtolower(trim($gasDocNo . ' ' . $gasPeriod . ' ' . $gas['periode_label'] . ' ' . $gasPabrik . ' ' . $gasPabrikLabel . ' utilitas gas cng'));
                    @endphp
                    <tr class="erp-queue-row"
                        data-type="GAS"
                        data-pabrik="{{ $gasPabrik }}"
                        data-period="{{ $gasPeriod }}"
                        data-search="{{ $gasSearchText }}"
                        data-supplier-id="GAS_UTILITAS"
                        @if (Auth::user()->canCreateHutang())
                            data-create-url="{{ $gas['create_url'] }}"
                            title="Klik 2x untuk membuat faktur tagihan gas {{ $gasPabrikLabel }} periode {{ $gas['periode_label'] }}"
                        @endif>
                        <td>
                            <div class="erp-queue-grn-no">{{ $gasDocNo }}</div>
                            <div class="erp-queue-meta">Periode Penuh ({{ $gas['periode_label'] }})</div>
                        </td>
                        <td>
                            <div class="erp-queue-supplier">Utilitas Gas (CNG)</div>
                            <div class="erp-queue-meta">
                                <span class="erp-queue-item-pill">{{ $gasPabrikLabel }}</span>
                            </div>
                        </td>
                        <td>
                            <div class="erp-queue-ref">Pemakaian: {{ number_format($gas['total_mmbtu'], 2, ',', '.') }} MMBTU</div>
                            <div class="erp-queue-meta">{{ $gas['hari_produksi'] }} hari produksi</div>
                        </td>
                        <td class="col-center">
                            <span class="erp-queue-item-pill">{{ $gas['hari_produksi'] }} hari</span>
                        </td>
                        <td class="col-right">
                            @if (Auth::user()->canCreateHutang())
                                <a href="{{ $gas['create_url'] }}"
                                   class="btn-queue-create">
                                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                                    </svg>
                                    <span>Buat Faktur Gas</span>
                                </a>
                            @else
                                <span class="erp-queue-meta">-</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
                @foreach ($queueItems as $grn)
                    @php
                        $rawTerimaTgl = $grn['terima_tgl'] ?? ($grn['tgl_terima'] ?? null);
                        $grnTgl = '-';
                        $grnPeriod = '';
                        if (!empty($rawTerimaTgl)) {
                            try {
                                $parsedTgl = \Carbon\Carbon::parse($rawTerimaTgl);
                                $grnTgl = $parsedTgl->format('d M Y');
                                $grnPeriod = $parsedTgl->format('Y-m');
                            } catch (\Throwable $e) {
                                $grnTgl = '-';
                                $grnPeriod = '';
                            }
                        }
                        $supplierName = $grn['supplier']['supplier_nm'] ?? '-';
                        $poNo = $grn['po']['po_no'] ?? '-';
                        $sjNo = $grn['suratjalan_no'] ?? ($grn['surat_jalan_no'] ?? '-');
                        $terimaNo = $grn['terima_no'] ?? '-';
                        $itemCount = count($grn['details'] ?? []);
                        $searchText = mb_strtolower(trim($terimaNo . ' ' . $poNo . ' ' . $sjNo . ' ' . $supplierName));
                    @endphp
                    <tr class="erp-queue-row"
                        data-type="GRN"
                        data-pabrik=""
                        data-period="{{ $grnPeriod }}"
                        data-search="{{ $searchText }}"
                        data-supplier-id="{{ $grn['supplier_id'] ?? '' }}"
                        @if (Auth::user()->canCreateHutang())
                            data-create-url="{{ route('keuangan.hutang.create', ['supplier_id' => $grn['supplier_id'], 'terima_id' => $grn['terima_id']]) }}"
                            title="Klik 2x untuk membuat faktur dari GRN ini"
                        @endif>
                        <td>
                            <div class="erp-queue-grn-no">{{ $terimaNo }}</div>
                            <div class="erp-queue-meta">{{ $grnTgl }}</div>
                        </td>
                        <td>
                            <div class="erp-queue-supplier">{{ $supplierName }}</div>
                        </td>
                        <td>
                            <div class="erp-queue-ref">PO: {{ $poNo }}</div>
                            <div class="erp-queue-meta">SJ: {{ $sjNo }}</div>
                        </td>
                        <td class="col-center">
                            <span class="erp-queue-item-pill">{{ $itemCount }} item</span>
                        </td>
                        <td class="col-right">
                            @if (Auth::user()->canCreateHutang())
                                <a href="{{ route('keuangan.hutang.create', ['supplier_id' => $grn['supplier_id'], 'terima_id' => $grn['terima_id']]) }}"
                                   class="btn-queue-create">
                                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                                    </svg>
                                    <span>Buat Faktur</span>
                                </a>
                            @else
                                <span class="erp-queue-meta">-</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
                <tr id="queueNoMatchRow" style="display: none;">
                    <td colspan="5" class="erp-queue-no-match">
                        <div class="erp-empty-title">Tidak ada antrean yang cocok</div>
                        <div class="erp-empty-desc">Ubah kata kunci pencarian atau sesuaikan filter jenis, pabrik, supplier, dan periode.</div>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>

    <div id="queuePagination" class="erp-pagination-container">
        <div class="erp-pagination-info">
            <span id="queuePaginationInfo">
                Menampilkan <strong>1</strong> &ndash; <strong>{{ min(10, $queueTotal) }}</strong> dari <strong>{{ number_format($queueTotal, 0, ',', '.') }}</strong> antrean
            </span>

            <div class="erp-per-page-selector">
                <span>Baris:</span>
                <select id="queuePerPageSelect" class="erp-per-page-control" aria-label="Jumlah baris per halaman">
                    @foreach ([10, 15, 20, 25, 50, 100] as $size)
                        <option value="{{ $size }}" {{ $size === 10 ? 'selected' : '' }}>{{ $size }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <nav id="queuePaginationNav" class="erp-pagination-nav" aria-label="Navigasi halaman antrean GRN"></nav>
    </div>
@else
    <div class="erp-empty-cell">
        <div class="erp-empty-icon" aria-hidden="true">
            <svg width="36" height="36" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
        </div>
        <div class="erp-empty-title">Tidak ada antrean GRN</div>
        <div class="erp-empty-desc">Semua penerimaan barang yang siap difakturkan sudah memiliki faktur pembelian.</div>
    </div>
@endif
