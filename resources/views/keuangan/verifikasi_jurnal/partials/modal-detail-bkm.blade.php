{{-- Modal Rincian Bukti Kas Masuk (BKM) --}}
<div id="modalDetailBkm" class="vj-modal-backdrop" style="display: none;" aria-hidden="true">
    <div class="vj-modal-dialog vj-modal-lg" role="dialog" aria-modal="true" aria-labelledby="modalDetailBkmTitle">
        <div class="vj-modal-header">
            <div class="vj-modal-header-info">
                <span class="vj-kicker">INFORMASI TRANSAKSI</span>
                <h3 id="modalDetailBkmTitle" class="vj-modal-title">Rincian Bukti Kas Masuk</h3>
            </div>
            <button type="button" class="vj-modal-close" onclick="closeDetailModalBkm()" aria-label="Tutup modal">
                <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        <div class="vj-modal-body">
            {{-- Info Ringkasan Header BKM --}}
            <div class="vj-detail-meta-grid">
                <div class="vj-detail-meta-card">
                    <span class="vj-meta-label">Nomor BKM</span>
                    <span class="vj-meta-value font-mono" id="dtlBkmNo">-</span>
                </div>
                <div class="vj-detail-meta-card">
                    <span class="vj-meta-label">Tanggal Penerimaan</span>
                    <span class="vj-meta-value" id="dtlBkmTgl">-</span>
                </div>
                <div class="vj-detail-meta-card">
                    <span class="vj-meta-label">Rekening Kas / Bank Tujuan</span>
                    <span class="vj-meta-value text-emerald-700 font-semibold" id="dtlBkmKasBank">-</span>
                </div>
                <div class="vj-detail-meta-card">
                    <span class="vj-meta-label">Diterima Dari (Penyetor)</span>
                    <span class="vj-meta-value" id="dtlBkmPenyetor">-</span>
                </div>
                <div class="vj-detail-meta-card">
                    <span class="vj-meta-label">Metode Penerimaan</span>
                    <span class="vj-meta-value" id="dtlBkmMetode">-</span>
                </div>
                <div class="vj-detail-meta-card">
                    <span class="vj-meta-label">Kasir Penerima</span>
                    <span class="vj-meta-value" id="dtlBkmKasir">-</span>
                </div>
            </div>

            {{-- Tabel Item Rincian BKM --}}
            <div class="vj-detail-items-wrapper">
                <h4 class="vj-section-subtitle">Daftar Item / Rincian Penerimaan</h4>
                <div class="vj-table-scroll-mini">
                    <table class="vj-table-mini">
                        <thead>
                            <tr>
                                <th style="width: 40px; text-align: center;">No</th>
                                <th>Uraian Penerimaan</th>
                                <th style="width: 90px; text-align: center;">Qty</th>
                                <th style="width: 140px; text-align: right;">Harga Satuan</th>
                                <th style="width: 150px; text-align: right;">Subtotal (Rp)</th>
                            </tr>
                        </thead>
                        <tbody id="dtlBkmItemsTableBody">
                            <tr>
                                <td colspan="5" style="text-align: center; color: #94a3b8; padding: 1.5rem;">Memuat rincian item...</td>
                            </tr>
                        </tbody>
                        <tfoot>
                            <tr>
                                <td colspan="4" style="text-align: right; font-weight: 700; color: #0f172a;">Total Penerimaan:</td>
                                <td style="text-align: right; font-weight: 800; font-size: 0.95rem; color: #047857;" id="dtlBkmTotalNominal">Rp 0</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>

            {{-- Catatan Kasir --}}
            <div class="vj-detail-note" id="dtlBkmNoteWrapper" style="display: none;">
                <span class="vj-note-label">Catatan Penerimaan:</span>
                <p class="vj-note-text" id="dtlBkmNoteText">-</p>
            </div>

            {{-- Lampiran Dokumen (jika ada) --}}
            <div class="vj-detail-note vj-hidden" id="dtlBkmLampiranWrapper">
                <span class="vj-note-label">Lampiran Dokumen:</span>
                <div class="vj-lampiran-row">
                    <a id="dtlBkmLampiranLink" href="#" target="_blank" rel="noopener" class="vj-btn vj-btn-secondary vj-btn-sm">
                        <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13"/>
                        </svg>
                        <span>Lihat Lampiran</span>
                    </a>
                </div>
            </div>

            {{-- Pilih Akun Lawan (COA Kredit) & Preview Ayat Jurnal Umum --}}
            <div class="vj-detail-journal-section">
                <div class="vj-detail-journal-header">
                    <h4 class="vj-section-subtitle">Preview Ayat Jurnal Umum</h4>
                    <span id="dtlBkmBalanceStatus" class="vj-balance-checker">
                        <span class="vj-balance-dot"></span>
                        <span class="vj-balance-text">Balanced</span>
                    </span>
                </div>

                <div class="vj-detail-coa-picker">
                    <label for="dtlBkmCoaSelect" class="vj-filter-label">Akun Lawan (COA Kredit)</label>
                    <select id="dtlBkmCoaSelect" class="vj-coa-select" onchange="onModalBkmCoaChange(this.value)">
                        <option value="">-- Pilih Akun Kredit --</option>
                        @foreach ($creditCoas as $coa)
                            <option value="{{ $coa->coa_id }}"
                                    data-kode="{{ $coa->kode_akun }}"
                                    data-nama="{{ $coa->nama_akun }}">
                                {{ $coa->kode_akun }} - {{ $coa->nama_akun }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="vj-table-scroll-mini">
                    <table class="vj-table-mini vj-journal-preview-table">
                        <thead>
                            <tr>
                                <th class="vj-jp-col-kode">Kode Akun</th>
                                <th>Nama Akun</th>
                                <th class="text-right vj-jp-col-amt">Debet (Rp)</th>
                                <th class="text-right vj-jp-col-amt">Kredit (Rp)</th>
                            </tr>
                        </thead>
                        <tbody id="dtlBkmJurnalBody"></tbody>
                        <tfoot>
                            <tr>
                                <td colspan="2" class="text-right">Total:</td>
                                <td class="text-right font-mono" id="dtlBkmJurnalDebet">Rp 0</td>
                                <td class="text-right font-mono" id="dtlBkmJurnalKredit">Rp 0</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>

        <div class="vj-modal-footer vj-modal-footer-split">
            <div class="vj-modal-footer-left">
                @if (Auth::user()->canVoidKasMasuk())
                    <button type="button" id="dtlBkmBtnVoid" class="vj-btn vj-btn-danger-outline" onclick="voidFromDetailModalBkm()">
                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636" />
                        </svg>
                        <span>Void / Batalkan</span>
                    </button>
                @endif
            </div>
            <div class="vj-modal-footer-right">
                <button type="button" class="vj-btn vj-btn-secondary" onclick="closeDetailModalBkm()">
                    <span>Tutup</span>
                </button>
                <a href="#" id="dtlBkmLinkSlip" class="vj-btn vj-btn-secondary" target="_blank" rel="noopener">
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14" />
                    </svg>
                    <span>Buka Dokumen BKM Lengkap</span>
                </a>
                @if (Auth::user()->canCreateJurnal() || Auth::user()->canManageCoa())
                    <button type="button" id="dtlBkmBtnVerify" class="vj-btn vj-btn-primary" onclick="verifyFromDetailModalBkm()">
                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                        </svg>
                        <span>Verifikasi &amp; Terbitkan Jurnal</span>
                    </button>
                @endif
            </div>
        </div>
    </div>
</div>
