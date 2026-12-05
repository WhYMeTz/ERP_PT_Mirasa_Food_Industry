@php
    $queueItems = $unbilledGrnList ?? collect();
    $queueTotal = $queueItems->count();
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
@endphp

@if ($queueTotal > 0)
    <div class="erp-queue-filter-bar">
        <div class="erp-queue-filter-controls">
            <div class="erp-queue-search-wrap">
                <svg class="erp-queue-search-icon" width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                </svg>
                <label for="queueSearchInput" class="sr-only">Cari No. GRN, PO, Surat Jalan, atau Supplier</label>
                <input type="text"
                       id="queueSearchInput"
                       class="erp-search-input erp-queue-search-input"
                       placeholder="Cari No. GRN, PO, Surat Jalan, atau Supplier..."
                       autocomplete="off">
            </div>

            <select id="queueSupplierFilter" aria-label="Filter supplier antrean GRN" class="erp-select-input erp-queue-supplier-select">
                <option value="">Semua Supplier</option>
                @foreach ($queueSuppliers as $supp)
                    <option value="{{ $supp['id'] }}">{{ $supp['name'] }}</option>
                @endforeach
            </select>

            <button type="button"
                    id="queueFilterReset"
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
                    <th>No. GRN &amp; Tanggal</th>
                    <th>Supplier</th>
                    <th>No. PO / Surat Jalan</th>
                    <th class="col-center">Jumlah Item</th>
                    <th class="col-right">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($queueItems as $grn)
                    @php
                        $grnTgl = !empty($grn['terima_tgl'])
                            ? \Carbon\Carbon::parse($grn['terima_tgl'])->format('d M Y')
                            : '-';
                        $supplierName = $grn['supplier']['supplier_nm'] ?? '-';
                        $poNo = $grn['po']['po_no'] ?? '-';
                        $sjNo = $grn['suratjalan_no'] ?? ($grn['surat_jalan_no'] ?? '-');
                        $terimaNo = $grn['terima_no'] ?? '-';
                        $itemCount = count($grn['details'] ?? []);
                        $searchText = mb_strtolower(trim($terimaNo . ' ' . $poNo . ' ' . $sjNo . ' ' . $supplierName));
                    @endphp
                    <tr class="erp-queue-row"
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
                        <div class="erp-empty-desc">Ubah kata kunci pencarian atau pilih supplier lain.</div>
                    </td>
                </tr>
            </tbody>
        </table>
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
