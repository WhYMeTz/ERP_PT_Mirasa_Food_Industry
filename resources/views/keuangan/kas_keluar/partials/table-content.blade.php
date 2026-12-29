<div class="bkk-table-responsive">
    <table class="bkk-table">
        <thead>
            <tr>
                <th class="col-no">No</th>
                <th class="col-voucher">No. Voucher</th>
                <th class="col-payee">Penerima &amp; PIC</th>
                <th class="col-category">Kategori &amp; Beban</th>
                <th class="col-bank">Rekening Kas</th>
                <th class="col-amount">Total Keluar</th>
                <th class="col-status">Status</th>
                <th class="col-action">Aksi</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($operasionalList as $index => $bkk)
                @php
                    $menuId = 'action_bkk_ops_' . $bkk->bkk_id;
                    $words = explode(' ', trim((string) $bkk->penerima_nama));
                    $initials = strtoupper(
                        substr($words[0] ?? 'P', 0, 1)
                        . (isset($words[1])
                            ? substr($words[1], 0, 1)
                            : (strlen($words[0] ?? '') > 1 ? substr($words[0], 1, 1) : ''))
                    );
                    $nominalFormatted = 'Rp ' . number_format((float) $bkk->total_keluar, 0, ',', '.');
                    $catLabel = $bkk->kategoriPengeluaran?->nama_kategori ?? str_replace('_', ' ', (string) $bkk->kategori_pengeluaran);
                    $kasBankNama = $bkk->kasBank->nama_akun ?? 'Kas/Bank';
                @endphp
                <tr>
                    <td class="col-no">
                        {{ $operasionalList->firstItem() + $index }}
                    </td>

                    <td class="col-voucher">
                        <a href="{{ route('keuangan.kas_keluar.show', $bkk->bkk_id) }}" class="bkk-code-link">
                            {{ $bkk->bkk_no }}
                        </a>
                        <div class="bkk-cell-date">
                            {{ date('d M Y', strtotime($bkk->tgl_keluar)) }} &bull; {{ $bkk->details->count() }} item
                        </div>
                    </td>

                    <td class="col-payee">
                        <div class="bkk-payee-group">
                            <div class="bkk-payee-avatar" aria-hidden="true">{{ $initials }}</div>
                            <div class="bkk-payee-info">
                                <div class="bkk-payee-name">
                                    {{ $bkk->penerima_nama }}
                                </div>
                                <div class="bkk-payee-sub">
                                    @if ($bkk->pemohon)
                                        PIC: {{ $bkk->pemohon->karyawan_nm }}
                                    @elseif ($bkk->tipe_penerima === 'KARYAWAN')
                                        Karyawan Internal
                                    @else
                                        Pihak Ketiga / Vendor
                                    @endif
                                </div>
                            </div>
                        </div>
                    </td>

                    <td class="col-category">
                        <span class="bkk-category-tag">
                            {{ $catLabel }}
                        </span>
                        <div class="bkk-coa-sub" title="{{ $bkk->coa ? $bkk->coa->nama_akun : ($bkk->status_cd === 'DRAFT' ? 'Menunggu penentuan akun oleh Akuntansi' : '-') }}">
                            @if ($bkk->coa)
                                {{ $bkk->coa->nama_akun }} ({{ $bkk->coa->kode_akun }})
                            @elseif ($bkk->status_cd === 'DRAFT')
                                <span class="bkk-coa-pending">Menunggu Verifikasi</span>
                            @else
                                <span class="bkk-coa-empty">-</span>
                            @endif
                        </div>
                    </td>

                    <td class="col-bank">
                        <div class="bkk-bank-name">
                            {{ $bkk->kasBank->nama_akun ?? '-' }}
                        </div>
                        <div class="bkk-bank-method">
                            {{ strtolower((string) $bkk->metode_bayar) }}
                            @if ($bkk->no_referensi_bank)
                                &bull; {{ $bkk->no_referensi_bank }}
                            @endif
                        </div>
                    </td>

                    <td class="col-amount">
                        <span class="bkk-amount-text">
                            {{ $nominalFormatted }}
                        </span>
                    </td>

                    <td class="col-status">
                        @if ($bkk->status_cd === 'POSTED')
                            <span class="bkk-status-indicator bkk-status-posted">
                                <span class="bkk-status-dot" aria-hidden="true"></span>
                                <span>Sudah Jurnal</span>
                            </span>
                        @elseif ($bkk->status_cd === 'VOID')
                            <span class="bkk-status-indicator bkk-status-void">
                                <span class="bkk-status-dot" aria-hidden="true"></span>
                                <span>Dibatalkan</span>
                            </span>
                        @else
                            <span class="bkk-status-indicator bkk-status-draft">
                                <span class="bkk-status-dot" aria-hidden="true"></span>
                                <span>Menunggu Jurnal</span>
                            </span>
                        @endif
                    </td>

                    <td class="col-action">
                        <button type="button"
                                class="btn-action-trigger"
                                aria-haspopup="menu"
                                aria-expanded="false"
                                aria-controls="{{ $menuId }}"
                                aria-label="Menu aksi untuk {{ $bkk->bkk_no }}"
                                onclick="toggleSmartActionDropdown(this, event, '{{ $menuId }}')">
                            <span>Aksi</span>
                            <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                            </svg>
                        </button>

                        <div id="{{ $menuId }}" class="action-dropdown-menu" role="menu">
                            <a href="{{ route('keuangan.kas_keluar.show', $bkk->bkk_id) }}" class="action-dropdown-item" role="menuitem">
                                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                </svg>
                                <span>Lihat Slip BKK</span>
                            </a>

                            @if ($bkk->status_cd === 'DRAFT' && (Auth::user()?->canCreateJurnal() ?? false))
                                <a href="{{ route('keuangan.verifikasi_jurnal.index') }}" class="action-dropdown-item" role="menuitem">
                                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    </svg>
                                    <span>Verifikasi di Jurnal</span>
                                </a>
                            @endif

                            @if (in_array($bkk->status_cd, ['DRAFT', 'POSTED'], true) && (Auth::user()?->canVoidBayarHutang() ?? false))
                                <div class="action-dropdown-divider" role="separator"></div>
                                <button type="button"
                                        class="action-dropdown-item danger-item"
                                        role="menuitem"
                                        onclick='openModalVoidKasKeluar({{ $bkk->bkk_id }}, @json($bkk->bkk_no), @json($nominalFormatted), @json($kasBankNama), this)'>
                                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                    </svg>
                                    <span>Batalkan (VOID)</span>
                                </button>
                            @endif
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" class="bkk-empty-cell">
                        <div class="bkk-empty-state">
                            <div class="bkk-empty-icon">
                                <svg width="22" height="22" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                </svg>
                            </div>
                            <h2 class="bkk-empty-title">
                                {{ !empty($hasActiveBkkFilter) ? 'Tidak Ada Transaksi Sesuai Filter' : 'Belum Ada Data Kas Keluar' }}
                            </h2>
                            <p class="bkk-empty-text">
                                @if (!empty($hasActiveBkkFilter))
                                    Tidak ditemukan voucher pengeluaran kas operasional yang cocok dengan kriteria pencarian atau filter saat ini.
                                @else
                                    Belum ada pengeluaran kas operasional pabrik yang tercatat. Mulai dengan mencatat voucher kas keluar baru.
                                @endif
                            </p>
                            <div class="bkk-empty-actions">
                                @if (!empty($hasActiveBkkFilter))
                                    <a href="{{ route('keuangan.kas_keluar.index') }}" class="btn-pill-outline" data-bkk-reset="true">
                                        Reset Semua Filter
                                    </a>
                                @endif
                                @if (Auth::user()?->canCreateBayarHutang() ?? false)
                                    <a href="{{ route('keuangan.kas_keluar.create') }}" class="btn-pill-dark">
                                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4" />
                                        </svg>
                                        <span>Catat Kas Keluar</span>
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

@include('keuangan.kas_keluar.partials.pagination-modern')
