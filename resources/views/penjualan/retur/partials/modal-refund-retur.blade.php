{{-- MODAL CATAT PENCAIRAN REFUND TUNAI / TRANSFER BANK (BKK) --}}
<div id="modalRefundRetur" class="rt-modal-overlay" style="display: none; position: fixed; inset: 0; background: rgba(15, 23, 42, 0.55); z-index: 9998; align-items: center; justify-content: center; padding: 1rem;">
    <div style="background: #ffffff; width: 100%; max-width: 500px; border-radius: 14px; box-shadow: 0 24px 50px rgba(15, 23, 42, 0.22); overflow: hidden; border: 1px solid #e2e8f0;">
        {{-- HEADER (BERSIH TANPA KOTAK IKON) --}}
        <div style="padding: 1.25rem 1.5rem 1rem 1.5rem; border-bottom: 1px solid #f1f5f9; display: flex; justify-content: space-between; align-items: flex-start; gap: 1rem;">
            <div>
                <h3 style="margin: 0; font-size: 1.05rem; font-weight: 700; color: #0f172a; letter-spacing: -0.015em;">
                    Catat Pencairan Refund (BKK)
                </h3>
                <p id="modalRefundSubtitle" style="margin: 0.25rem 0 0 0; font-size: 0.8rem; color: #64748b;">
                    Dokumen: -
                </p>
            </div>
            <button type="button" onclick="closeRefundReturModal()" style="background: transparent; border: none; color: #94a3b8; cursor: pointer; padding: 4px; border-radius: 6px; line-height: 1;" title="Tutup">
                <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>

        <form id="formRefundRetur" method="POST" action="" novalidate style="padding: 1.25rem 1.5rem; display: flex; flex-direction: column; gap: 1rem;">
            @csrf

            {{-- RINGKASAN NOMINAL REFUND --}}
            <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px; padding: 0.85rem 1rem; display: flex; justify-content: space-between; align-items: center;">
                <div>
                    <div style="font-size: 0.72rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em; color: #64748b;">Nominal Pengembalian Dana</div>
                    <div id="modalRefundSoRef" style="font-size: 0.75rem; color: #64748b; margin-top: 2px;">Ref SO: -</div>
                </div>
                <div id="modalRefundNominal" style="font-size: 1.2rem; font-weight: 800; color: #0f172a; font-variant-numeric: tabular-nums;">
                    Rp 0
                </div>
            </div>

            {{-- DIBAYARKAN KEPADA (TERKUNCI HIJAU DENGAN CENTANG) --}}
            <div>
                <label style="display: block; font-size: 0.78rem; font-weight: 600; color: #334155; margin-bottom: 0.35rem;">
                    Dibayarkan Kepada (Customer)
                </label>
                <div style="display: flex; align-items: center; gap: 0.5rem; padding: 0.55rem 0.85rem; background: #f0fdf4; border: 1.5px solid #86efac; border-radius: 8px; color: #14532d; font-weight: 600; font-size: 0.85rem;">
                    <span style="background: #22c55e; color: #ffffff; width: 17px; height: 17px; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0;">
                        <svg width="10" height="10" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"/></svg>
                    </span>
                    <span id="modalRefundCustomerNm">-</span>
                </div>
            </div>

            {{-- METODE PEMBAYARAN & TANGGAL --}}
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.85rem;">
                <div>
                    <label for="rfMetodeBayar" style="display: block; font-size: 0.78rem; font-weight: 600; color: #334155; margin-bottom: 0.35rem;">
                        Metode Pembayaran <span style="color: #dc2626;">*</span>
                    </label>
                    <select id="rfMetodeBayar" name="metode_bayar" style="width: 100%; height: 38px; padding: 0 0.7rem; border: 1.5px solid #cbd5e1; border-radius: 8px; font-size: 0.825rem; color: #0f172a; background: #ffffff;">
                        <option value="">-- Pilih Metode Pembayaran --</option>
                        <option value="CASH">Tunai (Kas)</option>
                        <option value="TRANSFER">Transfer Bank</option>
                    </select>
                    <div id="rfMetodeErr" style="display: none; font-size: 0.72rem; font-weight: 600; color: #dc2626; margin-top: 4px;">Pilih metode pembayaran terlebih dahulu.</div>
                </div>

                <div>
                    <label for="rfTglBayar" style="display: block; font-size: 0.78rem; font-weight: 600; color: #334155; margin-bottom: 0.35rem;">
                        Tanggal Pencairan <span style="color: #dc2626;">*</span>
                    </label>
                    <input type="date" id="rfTglBayar" name="tgl_bayar" value="{{ date('Y-m-d') }}" style="width: 100%; height: 38px; padding: 0 0.7rem; border: 1.5px solid #cbd5e1; border-radius: 8px; font-size: 0.825rem; color: #0f172a; box-sizing: border-box;">
                    <div id="rfTglErr" style="display: none; font-size: 0.72rem; font-weight: 600; color: #dc2626; margin-top: 4px;">Tanggal pencairan wajib diisi.</div>
                </div>
            </div>

            {{-- AKUN KAS / REKENING BANK SUMBER --}}
            <div>
                <label for="rfKasBankSelect" style="display: block; font-size: 0.78rem; font-weight: 600; color: #334155; margin-bottom: 0.35rem;">
                    Akun Kas / Rekening Sumber <span style="color: #dc2626;">*</span>
                </label>
                <select id="rfKasBankSelect" name="kas_bank_id" disabled style="width: 100%; height: 38px; padding: 0 0.7rem; border: 1.5px solid #cbd5e1; border-radius: 8px; font-size: 0.825rem; color: #0f172a; background: #f8fafc;">
                    <option value="">-- Pilih Metode Pembayaran Dulu --</option>
                    @foreach($kasBanks ?? [] as $kb)
                        <option value="{{ $kb->kas_bank_id }}" data-tipe="{{ strtoupper((string) $kb->tipe_akun) }}">
                            {{ $kb->nama_akun }}{{ $kb->nomor_rekening ? ' (' . $kb->nomor_rekening . ')' : '' }} — Saldo: Rp {{ number_format((float) $kb->saldo_berjalan, 0, ',', '.') }}
                        </option>
                    @endforeach
                </select>
                <div id="rfKasBankErr" style="display: none; font-size: 0.72rem; font-weight: 600; color: #dc2626; margin-top: 4px;">Pilih akun kas atau rekening bank sumber dana.</div>
            </div>

            {{-- NO. REFERENSI TRANSFER (HANYA MUNCUL JIKA TRANSFER BANK) --}}
            <div id="rfRefNoWrapper" style="display: none;">
                <label for="rfRefNo" style="display: block; font-size: 0.78rem; font-weight: 600; color: #334155; margin-bottom: 0.35rem;">
                    No. Referensi / Bukti Transfer
                </label>
                <input type="text" id="rfRefNo" name="ref_no" placeholder="Contoh: TRF-BCA-20261215-001" style="width: 100%; height: 38px; padding: 0 0.75rem; border: 1.5px solid #cbd5e1; border-radius: 8px; font-size: 0.825rem; color: #0f172a; box-sizing: border-box;">
            </div>

            {{-- CATATAN --}}
            <div>
                <label for="rfCatatan" style="display: block; font-size: 0.78rem; font-weight: 600; color: #334155; margin-bottom: 0.35rem;">
                    Catatan Pencairan (Opsional)
                </label>
                <textarea id="rfCatatan" name="catatan" rows="2" placeholder="Keterangan tambahan pencairan dana refund..." style="width: 100%; padding: 0.55rem 0.75rem; border: 1.5px solid #cbd5e1; border-radius: 8px; font-size: 0.825rem; color: #0f172a; resize: vertical; box-sizing: border-box; font-family: inherit;"></textarea>
            </div>

            {{-- FOOTER BUTTONS --}}
            <div style="display: flex; justify-content: flex-end; gap: 0.6rem; padding-top: 0.5rem; border-top: 1px solid #f1f5f9;">
                <button type="button" onclick="closeRefundReturModal()" style="height: 36px; padding: 0 1.15rem; border-radius: 9999px; background: #ffffff; border: 1.5px solid #cbd5e1; color: #334155; font-size: 0.8125rem; font-weight: 600; cursor: pointer;">
                    Batal
                </button>
                <button type="submit" style="height: 36px; padding: 0 1.25rem; border-radius: 9999px; background: #0f172a; border: 1.5px solid #0f172a; color: #ffffff; font-size: 0.8125rem; font-weight: 600; cursor: pointer;">
                    Simpan Pencairan Refund
                </button>
            </div>
        </form>
    </div>
</div>
