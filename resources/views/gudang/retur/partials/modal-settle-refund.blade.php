{{-- MODAL PENCATATAN PENERIMAAN REFUND TUNAI / TRANSFER --}}
<div id="modalSettleRefund" class="modal-overlay rt-modal-overlay" style="display: none;">
    <div class="modal-container rt-modal-container rt-modal-container-md">
        <div class="rt-modal-header">
            <div>
                <h3 class="rt-modal-title">Catat Penerimaan Refund Supplier</h3>
                <p class="rt-modal-subtitle">{{ $retur->retur_no }}</p>
            </div>
            <button type="button" class="rt-modal-close" onclick="closeSettleRefundModal()" aria-label="Tutup">&times;</button>
        </div>

        <form id="formSettleRefund" class="rt-modal-form" method="POST" action="{{ route('gudang.retur.settle-refund', $retur->retur_id) }}">
            @csrf
            <div class="rt-modal-body">
                <div class="rt-modal-grid-2">
                    <div>
                        <label for="refundTglInput" class="rt-modal-label">
                            Tanggal Terima <span class="rt-modal-required">*</span>
                        </label>
                        <input type="date" id="refundTglInput" name="refund_tgl" required value="{{ old('refund_tgl', date('Y-m-d')) }}" class="rt-modal-input">
                    </div>

                    <div>
                        <label for="refundNominalInput" class="rt-modal-label">
                            Nominal Refund (Rp) <span class="rt-modal-required">*</span>
                        </label>
                        <input type="number" id="refundNominalInput" name="refund_nominal" step="0.01" min="0.01" required value="{{ old('refund_nominal', round((float) $retur->total_nominal, 2)) }}" class="rt-modal-input">
                    </div>
                </div>

                <div>
                    <label for="refundKasBankInput" class="rt-modal-label">
                        Rekening Kas / Bank Penerima <span class="rt-modal-required">*</span>
                    </label>
                    <select id="refundKasBankInput" name="kas_bank_id" required class="rt-modal-select">
                        <option value="">-- Pilih Kas / Bank --</option>
                        @foreach (($kasBankList ?? collect()) as $kb)
                            <option value="{{ $kb->kas_bank_id }}" {{ (string) old('kas_bank_id') === (string) $kb->kas_bank_id ? 'selected' : '' }}>
                                {{ $kb->nama_akun }}{{ $kb->nomor_rekening ? ' (' . $kb->nomor_rekening . ')' : '' }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="refundRefNoInput" class="rt-modal-label">
                        Nomor Referensi Transfer / Bukti
                    </label>
                    <input type="text" id="refundRefNoInput" name="refund_ref_no" maxlength="100" value="{{ old('refund_ref_no') }}" placeholder="Contoh: TRF-BCA-20261212" class="rt-modal-input">
                </div>

                <div>
                    <label for="refundCatatanInput" class="rt-modal-label">
                        Catatan
                    </label>
                    <textarea id="refundCatatanInput" name="catatan" rows="2" maxlength="500" placeholder="Keterangan tambahan penerimaan refund..." class="rt-modal-textarea">{{ old('catatan') }}</textarea>
                </div>
            </div>

            <div class="rt-modal-footer">
                <button type="button" onclick="closeSettleRefundModal()" class="btn btn-secondary rt-modal-btn-cancel">
                    Batal
                </button>
                <button type="submit" id="btnConfirmSettleRefund" class="btn btn-primary rt-modal-btn-primary">
                    Simpan Penerimaan Refund
                </button>
            </div>
        </form>
    </div>
</div>
