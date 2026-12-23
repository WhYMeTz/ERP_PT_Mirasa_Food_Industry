<div id="modalVerifikasiBkm" class="bkm-modal-backdrop" data-modal-backdrop="verifikasi">
    <div class="bkm-modal-dialog" role="dialog" aria-modal="true" aria-labelledby="modalVerifikasiBkmTitle">

        <div class="bkm-modal-header bkm-modal-header-emerald">
            <div class="bkm-modal-header-main">
                <div class="bkm-modal-icon-badge bkm-icon-badge-emerald" aria-hidden="true">
                    <svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </div>
                <div>
                    <h3 id="modalVerifikasiBkmTitle" class="bkm-modal-title">
                        Verifikasi &amp; Terbitkan Jurnal
                    </h3>
                    <p class="bkm-modal-desc">
                        Validasi penerimaan kas/bank dan bukukan Double-Entry General Ledger (GL).
                    </p>
                </div>
            </div>
            <button type="button" class="bkm-modal-close" onclick="closeModalVerifikasiBkm()" aria-label="Tutup dialog verifikasi">
                <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>

        <form id="formVerifikasiBkm" method="POST" action="">
            @csrf
            <div class="bkm-modal-body">
                <div class="bkm-info-card">
                    <div class="bkm-info-row">
                        <span class="bkm-info-label">No. Bukti Kas Masuk</span>
                        <strong id="verifBkmNo" class="bkm-info-value-mono">-</strong>
                    </div>
                    <div class="bkm-info-row">
                        <span class="bkm-info-label">Tanggal Penerimaan</span>
                        <span id="verifBkmTgl" class="bkm-info-value tabular-nums">-</span>
                    </div>
                    <div class="bkm-info-row">
                        <span class="bkm-info-label">Diterima Dari (Penyetor)</span>
                        <span id="verifBkmPenyetor" class="bkm-info-value">-</span>
                    </div>
                    <div class="bkm-info-row">
                        <span class="bkm-info-label">Rekening Tujuan (Debet GL)</span>
                        <span id="verifBkmKasBank" class="bkm-info-value bkm-text-emerald">-</span>
                    </div>
                    <div class="bkm-info-row bkm-info-row-total">
                        <span class="bkm-info-label-strong">Total Kas Diterima</span>
                        <strong id="verifBkmTotal" class="bkm-info-total tabular-nums">Rp 0</strong>
                    </div>
                </div>

                <div class="bkm-form-field bkm-form-field-spaced">
                    <label for="verifCoaId" class="bkm-field-label">
                        Akun Kredit Lawan (COA Kredit) <span class="bkm-required-mark" aria-hidden="true">*</span>
                    </label>
                    <select name="coa_id" id="verifCoaId" class="bkm-modal-select" required>
                        <option value="">Pilih Akun Pendapatan / Modal Lawan</option>
                        @if (isset($revenueCoas) && $revenueCoas->count() > 0)
                            <optgroup label="Akun Pendapatan &amp; Penjualan (4xxx / 6xxx)">
                                @foreach ($revenueCoas->where('kategori_akun', 'PENDAPATAN') as $coa)
                                    <option value="{{ $coa->coa_id }}">
                                        {{ $coa->kode_akun }} - {{ $coa->nama_akun }}
                                    </option>
                                @endforeach
                            </optgroup>
                            <optgroup label="Akun Modal &amp; Ekuitas (3xxx)">
                                @foreach ($revenueCoas->whereIn('kategori_akun', ['MODAL', 'EKUITAS']) as $coa)
                                    <option value="{{ $coa->coa_id }}">
                                        {{ $coa->kode_akun }} - {{ $coa->nama_akun }}
                                    </option>
                                @endforeach
                            </optgroup>
                            @php
                                $otherCoas = $revenueCoas->whereNotIn('kategori_akun', ['PENDAPATAN', 'MODAL', 'EKUITAS']);
                            @endphp
                            @if ($otherCoas->count() > 0)
                                <optgroup label="Akun Lainnya">
                                    @foreach ($otherCoas as $coa)
                                        <option value="{{ $coa->coa_id }}">
                                            {{ $coa->kode_akun }} - {{ $coa->nama_akun }}
                                        </option>
                                    @endforeach
                                </optgroup>
                            @endif
                        @else
                            <option value="" disabled>Data COA Pendapatan/Modal tidak tersedia</option>
                        @endif
                    </select>
                    <span class="bkm-field-help">
                        Pilih pos akun kredit yang sesuai (misal: 4100 Pendapatan Usaha, 6114 Pendapatan Lain-lain, 3100 Modal).
                    </span>
                </div>

                <div class="bkm-form-field">
                    <label for="verifTglJurnal" class="bkm-field-label">
                        Tanggal Jurnal Umum (Opsional)
                    </label>
                    <input type="date"
                           name="tgl_jurnal"
                           id="verifTglJurnal"
                           class="bkm-modal-input">
                    <span class="bkm-field-help">
                        Kosongkan bila ingin menggunakan tanggal transaksi penerimaan BKM.
                    </span>
                </div>
            </div>

            <div class="bkm-modal-footer">
                <button type="button" class="btn-pill-outline" onclick="closeModalVerifikasiBkm()">
                    Batal
                </button>
                <button type="submit" class="btn-pill-emerald">
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                    </svg>
                    <span>Verifikasi &amp; Terbitkan Jurnal</span>
                </button>
            </div>
        </form>
    </div>
</div>
