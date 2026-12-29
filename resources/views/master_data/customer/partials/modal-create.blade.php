{{-- MODAL TAMBAH CUSTOMER --}}
<div id="modalTambahCustomer" class="modal-backdrop">
    <div class="modal-dialog" style="max-width: 680px; width: 94%;">
        <div class="modal-header" style="padding: 1.15rem 1.35rem; border-bottom: 1px solid #f1f5f9; display: flex; justify-content: space-between; align-items: center;">
            <div style="display: flex; align-items: center; gap: 0.75rem;">
                <span style="width: 34px; height: 34px; border-radius: 9px; background: #f8fafc; border: 1px solid #e2e8f0; display: inline-flex; align-items: center; justify-content: center; color: #0f172a; flex-shrink: 0;">
                    <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>
                    </svg>
                </span>
                <div>
                    <h2 class="modal-title" style="margin: 0; font-size: 1rem; font-weight: 700; color: #0f172a; line-height: 1.3;">Tambah Customer Baru</h2>
                    <p style="margin: 0.15rem 0 0; font-size: 0.775rem; color: #64748b;">Registrasi mitra pelanggan baru beserta pengaturan faktur &amp; surat jalan</p>
                </div>
            </div>
            <button type="button" class="modal-close" onclick="closeModal('modalTambahCustomer')" aria-label="Tutup modal" style="display: inline-flex; align-items: center; justify-content: center; width: 30px; height: 30px; border-radius: 7px; border: none; background: transparent; color: #64748b; cursor: pointer;">
                <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>
        <form id="formCreateCustomer" action="{{ route('master.customer.store') }}" method="POST" novalidate onsubmit="return validateCustomerForm(this)">
            @csrf
            <div class="modal-body">
                <input type="hidden" id="create_customer_cd" name="customer_cd" value="{{ $nextCustomerCode ?? '' }}">
                <div style="display: flex; align-items: center; justify-content: space-between; padding: 0.55rem 0.85rem; margin-bottom: 1rem; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px;">
                    <span style="font-size: 0.76rem; font-weight: 600; color: #64748b;">Kode Customer (Otomatis)</span>
                    <span style="font-size: 0.88rem; font-weight: 800; color: #0f172a; font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace; letter-spacing: 0.02em;">{{ $nextCustomerCode ?? '-' }}</span>
                </div>

                {{-- SECTION 1: IDENTITAS CUSTOMER --}}
                <div style="font-size: 0.68rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.06em; color: #64748b; margin-bottom: 0.55rem;">
                    1. Identitas Customer
                </div>
                <div class="form-group" style="margin-bottom: 0.75rem;">
                    <label for="create_customer_nm" class="form-label">Nama Perusahaan / Customer <span style="color:#ef4444;">*</span></label>
                    <input type="text" id="create_customer_nm" name="customer_nm" class="form-control" placeholder="Contoh: PT Indofood Fortuna Makmur" data-label="Nama Perusahaan / Customer" required>
                    <div class="po-field-error-msg" style="display: none;"></div>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.75rem; margin-bottom: 0.75rem;">
                    <div class="form-group" style="margin-bottom: 0;">
                        <label for="create_klasifikasi" class="form-label">Kategori Customer <span style="color:#ef4444;">*</span></label>
                        <select id="create_klasifikasi" name="klasifikasi" class="form-control" data-label="Kategori Customer" onchange="handleKlasifikasiChange('create')" required>
                            <option value="" selected>-- Pilih Kategori Customer --</option>
                            <option value="TOKO_MITRA">TOKO / MITRA (Distributor / Agen / Toko Tetap)</option>
                            <option value="SALES">SALES (Tim Sales / Kanvas)</option>
                            <option value="UMUM">UMUM (Pelanggan Umum / Eceran)</option>
                            <option value="IFM">IFM (PT Indofood Fortuna Makmur)</option>
                            <option value="MIDI_ALFA">Midi/Alfa (Modern Trade: Alfamart &amp; Alfamidi)</option>
                            <option value="IDM">IDM (Modern Trade: Indomaret / DC Jogja)</option>
                        </select>
                        <div class="po-field-error-msg" style="display: none;"></div>
                    </div>
                    <div class="form-group" style="margin-bottom: 0;">
                        <label for="create_wilayah" class="form-label">Wilayah / Rute</label>
                        <input type="text" id="create_wilayah" name="wilayah" class="form-control" placeholder="Contoh: SEMARANG / CIKOKOL">
                    </div>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.75rem; margin-bottom: 1rem;">
                    <div class="form-group" style="margin-bottom: 0;">
                        <label for="create_kode_pelanggan" class="form-label">No. Referensi Eksternal</label>
                        <input type="text" id="create_kode_pelanggan" name="kode_pelanggan" class="form-control" placeholder="Contoh: IFM01.012007">
                    </div>
                    <div class="form-group" style="margin-bottom: 0;">
                        <label for="create_top_val" class="form-label">Terms of Payment (TOP)</label>
                        <div style="display: flex; gap: 0.35rem; align-items: stretch;">
                            <input type="number" id="create_top_val" min="0" max="365" class="form-control" 
                                   style="width: 72px; text-align: center; font-weight: 700; flex-shrink: 0;" 
                                   placeholder="0" value="0">
                            <select id="create_top_unit" class="form-control" style="flex: 1;">
                                <option value="HARI" selected>Hari</option>
                                <option value="NOTA">Nota</option>
                            </select>
                        </div>
                        <input type="hidden" id="create_top_txt" name="top_txt" value="0 Hari">
                    </div>
                </div>

                {{-- SECTION 2: PENGATURAN DOKUMEN (FAKTUR & SURAT JALAN) --}}
                <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px; padding: 0.85rem 0.95rem; margin-bottom: 1rem;">
                    <div style="font-size: 0.68rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.06em; color: #475569; margin-bottom: 0.65rem;">
                        2. Pengaturan Faktur &amp; Surat Jalan
                    </div>

                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.75rem; margin-bottom: 0.75rem;">
                        <div class="form-group" style="margin-bottom: 0;">
                            <label for="create_faktur_layout_cd" class="form-label">Layout Cetak Faktur PDF <span style="color:#ef4444;">*</span></label>
                            <select id="create_faktur_layout_cd" name="faktur_layout_cd" class="form-control" data-label="Layout Cetak Faktur PDF" required>
                                <option value="" selected>-- Pilih Layout Faktur --</option>
                                @foreach(\App\Models\MasterData\MstCustomer::getFakturLayoutOptions(false) as $layoutKey => $layoutLabel)
                                    <option value="{{ $layoutKey }}">{{ $layoutLabel }}</option>
                                @endforeach
                            </select>
                            <div class="po-field-error-msg" style="display: none;"></div>
                        </div>
                        <div class="form-group" style="margin-bottom: 0;">
                            <label for="create_surat_jalan_layout_cd" class="form-label">Layout Cetak Surat Jalan PDF <span style="color:#ef4444;">*</span></label>
                            <select id="create_surat_jalan_layout_cd" name="surat_jalan_layout_cd" class="form-control" data-label="Layout Cetak Surat Jalan PDF" required>
                                <option value="" selected>-- Pilih Layout Surat Jalan --</option>
                                @foreach(\App\Models\MasterData\MstCustomer::getSuratJalanLayoutOptions(false) as $sjKey => $sjLabel)
                                    <option value="{{ $sjKey }}">{{ $sjLabel }}</option>
                                @endforeach
                            </select>
                            <div class="po-field-error-msg" style="display: none;"></div>
                        </div>
                    </div>

                    <div class="form-group" style="margin-bottom: 0;">
                        <label for="create_faktur_series_cd" class="form-label">Format Nomor Faktur <span style="color:#ef4444;">*</span></label>
                        <select id="create_faktur_series_cd" name="faktur_series_cd" class="form-control" data-label="Format Nomor Faktur" required>
                            <option value="" selected>-- Pilih Format Nomor Faktur --</option>
                            @foreach(\App\Models\MasterData\MstCustomer::getFakturFormatOptions() as $fmtKey => $fmtLabel)
                                <option value="{{ $fmtKey }}">{{ $fmtLabel }}</option>
                            @endforeach
                        </select>
                        <div class="po-field-error-msg" style="display: none;"></div>
                    </div>

                    <div class="form-group" id="group_create_default_ppn" style="margin-top: 0.75rem; margin-bottom: 0;">
                        <label for="create_default_ppn" class="form-label">Default Pajak Faktur</label>
                        <select id="create_default_ppn" name="default_ppn" class="form-control">
                            <option value="NON_PPN">Non-PPN (0%)</option>
                            <option value="PPN_11">{{ \App\Models\MasterData\MstPajak::getActiveSalesPpnLabel() }}</option>
                        </select>
                    </div>
                </div>

                {{-- SECTION 3: KONTAK & ALAMAT --}}
                <div style="font-size: 0.68rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.06em; color: #64748b; margin-bottom: 0.55rem;">
                    3. Kontak &amp; Alamat
                </div>
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.75rem; margin-bottom: 0.75rem;">
                    <div class="form-group" style="margin-bottom: 0;">
                        <label for="create_customer_kontak" class="form-label">Kontak PIC / No Telepon</label>
                        <input type="text" id="create_customer_kontak" name="kontak_no" class="form-control" placeholder="Contoh: 021-57958822 (Bpk. Hendra)">
                    </div>
                    <div class="form-group" style="margin-bottom: 0;">
                        <label for="create_customer_fax" class="form-label">No. Fax</label>
                        <input type="text" id="create_customer_fax" name="fax_no" class="form-control" placeholder="Contoh: 024-8662648">
                    </div>
                </div>
                <div class="form-group" style="margin-bottom: 0;">
                    <label for="create_customer_alamat" class="form-label">Alamat Lengkap Customer (Faktur &amp; Surat Jalan)</label>
                    <textarea id="create_customer_alamat" name="alamat_txt" class="form-control" rows="2" placeholder="Contoh: Kawasan Industri Indofood, Blok B No. 4, Cikarang"></textarea>
                    <small style="color: #64748b; font-size: 0.73rem; display: block; margin-top: 0.25rem;">Alamat ini otomatis dicetak pada Faktur Penjualan dan Surat Jalan.</small>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModal('modalTambahCustomer')">Batal</button>
                <button type="submit" class="btn btn-primary" style="font-weight: 700; background: #0f172a; border-color: #0f172a;">Simpan Customer</button>
            </div>
        </form>
    </div>
</div>
