<div id="modalTransferDana" class="kb-modal-overlay" role="dialog" aria-modal="true" aria-labelledby="modalTransferTitle">
    <div class="kb-modal-dialog">
        <div class="kb-modal-header">
            <div class="kb-modal-title-wrap">
                <div class="kb-modal-icon-badge kb-badge-dark" aria-hidden="true">
                    <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"/>
                    </svg>
                </div>
                <h2 id="modalTransferTitle" class="kb-modal-title">Transfer Dana Antar Rekening</h2>
            </div>
            <button type="button" class="kb-btn-close-modal" onclick="closeModal('modalTransferDana')" aria-label="Tutup dialog">
                <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>

        <form action="{{ route('keuangan.kas_bank.transfer') }}" method="POST" id="formTransferDana">
            @csrf
            <div class="kb-modal-body">
                <div class="kb-form-group">
                    <label for="transfer_kas_asal_id" class="kb-form-label">
                        Rekening Sumber <span class="kb-required" aria-hidden="true">*</span>
                    </label>
                    <select name="kas_bank_asal_id" id="transfer_kas_asal_id" class="kb-form-control kb-form-select" required>
                        <option value="">Pilih rekening pengirim</option>
                        @foreach ($allKasBanks as $item)
                            @php
                                $coaLabel = $item->coa ? ($item->coa->kode_akun . ' - ' . $item->coa->nama_akun) : '';
                            @endphp
                            <option value="{{ $item->kas_bank_id }}" data-saldo="{{ $item->saldo_berjalan }}" data-coa="{{ $coaLabel }}">
                                [{{ $item->kode_akun }}] {{ $item->nama_akun }} (Saldo: Rp {{ number_format(round($item->saldo_berjalan), 0, ',', '.') }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="kb-form-group">
                    <label for="transfer_kas_tujuan_id" class="kb-form-label">
                        Rekening Tujuan <span class="kb-required" aria-hidden="true">*</span>
                    </label>
                    <select name="kas_bank_tujuan_id" id="transfer_kas_tujuan_id" class="kb-form-control kb-form-select" required>
                        <option value="">Pilih rekening penerima</option>
                        @foreach ($allKasBanks as $item)
                            @php
                                $coaLabel = $item->coa ? ($item->coa->kode_akun . ' - ' . $item->coa->nama_akun) : '';
                            @endphp
                            <option value="{{ $item->kas_bank_id }}" data-coa="{{ $coaLabel }}">
                                [{{ $item->kode_akun }}] {{ $item->nama_akun }} (Saldo: Rp {{ number_format(round($item->saldo_berjalan), 0, ',', '.') }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="kb-coa-preview-box" id="transfer_coa_preview">
                    <div class="kb-coa-preview-title">Ringkasan Jurnal Otomatis</div>
                    <div class="kb-coa-preview-row">
                        <span class="kb-coa-preview-label">Kredit (Asal)</span>
                        <span id="transfer_coa_kredit" class="kb-coa-preview-val font-mono">-</span>
                    </div>
                    <div class="kb-coa-preview-row">
                        <span class="kb-coa-preview-label">Debet (Tujuan)</span>
                        <span id="transfer_coa_debet" class="kb-coa-preview-val font-mono">-</span>
                    </div>
                </div>

                <div class="kb-form-grid kb-form-grid--2">
                    <div class="kb-form-group">
                        <label for="transfer_nominal" class="kb-form-label">
                            Nominal Transfer (Rp) <span class="kb-required" aria-hidden="true">*</span>
                        </label>
                        <input type="number"
                               step="any"
                               min="1"
                               name="nominal"
                               id="transfer_nominal"
                               class="kb-form-control font-mono"
                               placeholder="0"
                               required>
                    </div>
                    <div class="kb-form-group">
                        <label for="transfer_tgl_mutasi" class="kb-form-label">
                            Tanggal Transaksi <span class="kb-required" aria-hidden="true">*</span>
                        </label>
                        <input type="date"
                               name="tgl_mutasi"
                               id="transfer_tgl_mutasi"
                               class="kb-form-control"
                               value="{{ date('Y-m-d') }}"
                               required>
                    </div>
                </div>

                <div class="kb-calc-box" id="transfer_calc_box">
                    <div class="kb-calc-row">
                        <span class="kb-calc-label">Saldo Sumber Saat Ini</span>
                        <span id="calc_asal_saldo" class="kb-calc-val font-mono">Rp 0</span>
                    </div>
                    <div class="kb-calc-row">
                        <span class="kb-calc-label">Estimasi Sisa Saldo Sumber</span>
                        <span id="calc_sisa_saldo" class="kb-calc-val font-mono">Rp 0</span>
                    </div>
                </div>

                <div id="transfer_warning_box" class="kb-inline-warning is-hidden" role="alert"></div>

                <div class="kb-form-group kb-form-group--spaced">
                    <label for="transfer_keterangan" class="kb-form-label">Keterangan</label>
                    <input type="text"
                           name="keterangan"
                           id="transfer_keterangan"
                           class="kb-form-control"
                           placeholder="Penarikan tunai untuk kas kecil operasional"
                           maxlength="255"
                           autocomplete="off">
                </div>
            </div>

            <div class="kb-modal-footer">
                <button type="button" class="kb-btn-modal-cancel" onclick="closeModal('modalTransferDana')">Batal</button>
                <button type="submit" id="btnSubmitTransfer" class="kb-btn-modal-submit">Kirim Transfer Dana</button>
            </div>
        </form>
    </div>
</div>
