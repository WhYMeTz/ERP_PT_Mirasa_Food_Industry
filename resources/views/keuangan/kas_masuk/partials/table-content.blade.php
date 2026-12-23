@php
    $metodeLabelMap = [
        'TRANSFER' => 'Transfer Bank',
        'CASH'     => 'Tunai',
        'GIRO_CEK' => 'Cek / Giro',
        'EDC_QRIS' => 'QRIS / EDC',
    ];
@endphp

<div class="bkm-table-wrapper">
    <table class="bkm-table">
        <thead>
            <tr>
                <th class="col-no">No</th>
                <th class="col-doc">Nomor BKM</th>
                <th class="col-date">Tanggal</th>
                <th class="col-entity">Penyetor / Sumber</th>
                <th class="col-account">Rekening Tujuan</th>
                <th class="col-category">Kategori &amp; Metode</th>
                <th class="col-status">Status</th>
                <th class="col-amount">Total Diterima</th>
                <th class="col-action">Aksi</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($bkmList as $index => $bkm)
                @php
                    $menuId = 'actionMenuBkm_' . $bkm->bkm_id;
                    $formattedTotal = 'Rp ' . number_format(round((float) $bkm->total_terima), 0, ',', '.');
                    $tglFmt = $bkm->tgl_terima ? \Carbon\Carbon::parse($bkm->tgl_terima)->format('d/m/Y') : '-';
                    $penyetorTxt = $bkm->penyetor_nama ?: '-';
                    $kasBankNm = $bkm->kasBank->nama_akun ?? 'Kas/Bank';
                    $rekeningSub = ($bkm->kasBank && $bkm->kasBank->nomor_rekening)
                        ? 'Rek. ' . $bkm->kasBank->nomor_rekening
                        : 'Kas Fisik Kantor';
                    $katBadge = $bkm->kategori_badge;
                    $metodeLabel = $metodeLabelMap[$bkm->metode_terima] ?? ($bkm->metode_terima ?: '-');
                    $detailCount = $bkm->details->count();
                    $isDraft = ($bkm->status_cd === 'DRAFT');
                    $isPosted = ($bkm->status_cd === 'POSTED');
                    $isVoid = ($bkm->status_cd === 'VOID');
                @endphp
                <tr class="{{ $isVoid ? 'is-void-row' : '' }}">
                    <td class="col-no">
                        {{ $bkmList->firstItem() + $index }}
                    </td>

                    <td class="col-doc">
                        <div class="bkm-doc-meta">
                            <a href="{{ route('keuangan.kas_masuk.show', $bkm->bkm_id) }}"
                               class="bkm-table-no"
                               data-bkm-preview="{{ $bkm->bkm_id }}"
                               title="Klik untuk melihat pratinjau cepat dokumen BKM">
                                {{ $bkm->bkm_no }}
                            </a>
                            <span class="bkm-table-subtext">
                                {{ $detailCount }} item rincian
                            </span>
                        </div>
                    </td>

                    <td>
                        <div class="bkm-table-date">{{ $tglFmt }}</div>
                        @if ($bkm->created_by)
                            <span class="bkm-table-subtext">{{ $bkm->created_by }}</span>
                        @endif
                    </td>

                    <td>
                        <strong class="bkm-entity-name">{{ $penyetorTxt }}</strong>
                        @if ($bkm->customer)
                            <span class="bkm-table-subtext bkm-block-sub">Customer: {{ $bkm->customer->customer_nm }}</span>
                        @elseif ($bkm->karyawan)
                            <span class="bkm-table-subtext bkm-block-sub">Karyawan: {{ $bkm->karyawan->karyawan_nm }}</span>
                        @else
                            <span class="bkm-table-subtext bkm-block-sub">Penyetor Langsung</span>
                        @endif
                    </td>

                    <td>
                        <strong class="bkm-account-name">{{ $kasBankNm }}</strong>
                        <span class="bkm-table-subtext bkm-block-sub">{{ $rekeningSub }}</span>
                    </td>

                    <td>
                        <div class="bkm-badge-stack">
                            <span class="bkm-neutral-pill">{{ $katBadge['label'] }}</span>
                            <span class="bkm-method-capsule">{{ $metodeLabel }}</span>
                        </div>
                        @if ($bkm->no_referensi_bank)
                            <span class="bkm-ref-mono">{{ $bkm->no_referensi_bank }}</span>
                        @endif
                    </td>

                    <td>
                        <div class="bkm-status-stack">
                            @if ($isPosted)
                                <span class="bkm-status-indicator bkm-status-posted">
                                    <span class="bkm-status-dot" aria-hidden="true"></span>
                                    <span>Terverifikasi</span>
                                </span>
                                @if ($bkm->jurnal)
                                    <span class="bkm-table-subtext bkm-mono-sub">{{ $bkm->jurnal->jurnal_no }}</span>
                                @else
                                    <span class="bkm-table-subtext">Jurnal GL terbit</span>
                                @endif
                            @elseif ($isDraft)
                                <span class="bkm-status-indicator bkm-status-draft">
                                    <span class="bkm-status-dot" aria-hidden="true"></span>
                                    <span>Menunggu Verifikasi</span>
                                </span>
                                <span class="bkm-table-subtext">Antrean jurnal akuntansi</span>
                            @else
                                <span class="bkm-status-indicator bkm-status-void">
                                    <span class="bkm-status-dot" aria-hidden="true"></span>
                                    <span>Dibatalkan</span>
                                </span>
                                @if (!empty($bkm->alasan_void))
                                    <div class="bkm-memo-void" title="{{ $bkm->alasan_void }}">
                                        <strong>Alasan:</strong> {{ \Illuminate\Support\Str::limit($bkm->alasan_void, 38) }}
                                    </div>
                                @endif
                            @endif
                        </div>
                    </td>

                    <td class="col-amount">
                        <div class="bkm-nominal-value {{ $isVoid ? 'is-void' : '' }}">{{ $formattedTotal }}</div>
                        @if ($bkm->coa)
                            <div class="bkm-coa-capsule-wrap">
                                <span class="bkm-coa-capsule" title="{{ $bkm->coa->kode_akun }}: {{ $bkm->coa->nama_akun }}">
                                    COA {{ $bkm->coa->kode_akun }}
                                </span>
                            </div>
                        @endif
                    </td>

                    <td class="col-action">
                        <button type="button"
                                class="btn-action-trigger"
                                aria-haspopup="menu"
                                aria-expanded="false"
                                aria-controls="{{ $menuId }}"
                                aria-label="Menu aksi untuk {{ $bkm->bkm_no }}"
                                onclick="toggleSmartActionDropdown(this, event, '{{ $menuId }}')">
                            <span>Aksi</span>
                            <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                            </svg>
                        </button>

                        <div id="{{ $menuId }}" class="action-dropdown-menu" role="menu">
                            <button type="button"
                                    class="action-dropdown-item is-strong"
                                    role="menuitem"
                                    onclick="closeAllActionDropdowns(); openBkmDetailModal({{ $bkm->bkm_id }}, this)">
                                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                </svg>
                                <span>Lihat Detail BKM</span>
                            </button>

                            <a href="{{ route('keuangan.kas_masuk.show', $bkm->bkm_id) }}"
                               class="action-dropdown-item"
                               role="menuitem">
                                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                                </svg>
                                <span>Buka Halaman Voucher</span>
                            </a>

                            <a href="{{ route('keuangan.kas_masuk.show', [$bkm->bkm_id, 'print' => 'true']) }}"
                               target="_blank"
                               rel="noopener"
                               class="action-dropdown-item"
                               role="menuitem">
                                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/>
                                </svg>
                                <span>Cetak Kuitansi / BKM</span>
                            </a>

                            @if ($isPosted && $bkm->jurnal && (Auth::user()?->canAccessJurnal() ?? false))
                                <div class="action-dropdown-divider" role="separator"></div>
                                <a href="{{ route('keuangan.jurnal.index', ['search' => $bkm->jurnal->jurnal_no]) }}"
                                   class="action-dropdown-item"
                                   role="menuitem">
                                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
                                    </svg>
                                    <span>Lihat Jurnal GL</span>
                                </a>
                            @elseif ($isDraft && (Auth::user()?->canCreateJurnal() ?? false))
                                <div class="action-dropdown-divider" role="separator"></div>
                                <a href="{{ route('keuangan.kas_masuk.show', $bkm->bkm_id) }}"
                                   class="action-dropdown-item"
                                   role="menuitem">
                                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                    </svg>
                                    <span>Verifikasi Jurnal</span>
                                </a>
                            @endif

                            @if (!$isVoid && (Auth::user()?->canVoidKasMasuk() ?? true))
                                <div class="action-dropdown-divider" role="separator"></div>
                                <button type="button"
                                        class="action-dropdown-item danger-item"
                                        role="menuitem"
                                        onclick='closeAllActionDropdowns(); openModalVoidBkm({{ $bkm->bkm_id }}, @json($bkm->bkm_no), @json($formattedTotal), @json($kasBankNm), this)'>
                                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                    </svg>
                                    <span>Batalkan / Void</span>
                                </button>
                            @endif
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="9" class="bkm-empty-cell">
                        <div class="bkm-empty-state">
                            <div class="bkm-empty-icon">
                                <svg width="22" height="22" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                </svg>
                            </div>
                            <h2 class="bkm-empty-title">
                                {{ !empty($hasActiveBkmFilter) ? 'Tidak Ada Transaksi Sesuai Filter' : 'Belum Ada Data Kas Masuk' }}
                            </h2>
                            <p class="bkm-empty-text">
                                @if (!empty($hasActiveBkmFilter))
                                    Tidak ditemukan Bukti Kas Masuk yang cocok dengan kriteria pencarian atau filter saat ini. Ubah filter atau tampilkan seluruh data.
                                @else
                                    Belum ada transaksi Bukti Kas Masuk yang tercatat. Mulai dengan mencatat penerimaan kas atau bank baru.
                                @endif
                            </p>
                            <div class="bkm-empty-actions">
                                @if (!empty($hasActiveBkmFilter))
                                    <a href="{{ route('keuangan.kas_masuk.index') }}" class="btn-pill-outline" data-bkm-reset="true">
                                        Reset Semua Filter
                                    </a>
                                @endif
                                @if (Auth::user()?->canCreateKasMasuk() ?? true)
                                    <a href="{{ route('keuangan.kas_masuk.create') }}" class="btn-pill-dark">
                                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/>
                                        </svg>
                                        <span>Input Kas Masuk</span>
                                    </a>
                                @endif
                            </div>
                        </div>
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

@include('keuangan.kas_masuk.partials.pagination-modern')
