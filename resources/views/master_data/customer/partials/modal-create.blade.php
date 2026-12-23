{{-- MODAL TAMBAH CUSTOMER --}}
<div id="modalTambahCustomer" class="modal-backdrop">
    <div class="modal-dialog">
        <div class="modal-header">
            <h2 class="modal-title">Tambah Customer Baru</h2>
            <button type="button" class="modal-close" onclick="closeModal('modalTambahCustomer')">&times;</button>
        </div>
        <form id="formCreateCustomer" action="{{ route('master.customer.store') }}" method="POST" novalidate onsubmit="return validateCustomerForm(this)">
            @csrf
            <div class="modal-body">
                <input type="hidden" id="create_customer_cd" name="customer_cd" value="{{ $nextCustomerCode ?? '' }}">
                <div style="display: flex; align-items: center; justify-content: space-between; padding: 0.6rem 0.85rem; margin-bottom: 0.9rem; background: #f8fafc; border-bottom: 1px solid #e2e8f0; border-radius: 6px;">
                    <span style="font-size: 0.78rem; font-weight: 600; color: #64748b;">Kode Customer (Otomatis)</span>
                    <span style="font-size: 0.88rem; font-weight: 800; color: #0f172a; font-family: monospace; letter-spacing: 0.02em;">{{ $nextCustomerCode ?? '-' }}</span>
                </div>
                <div class="form-group">
                    <label for="create_customer_nm" class="form-label">Nama Perusahaan / Customer <span style="color:#ef4444;">*</span></label>
                    <input type="text" id="create_customer_nm" name="customer_nm" class="form-control" placeholder="Contoh: PT Indofood Fortuna Makmur" data-label="Nama Perusahaan / Customer" required>
                    <div class="po-field-error-msg" style="display: none;"></div>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.75rem; margin-bottom: 0.875rem;">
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
                        <input type="text" id="create_wilayah" name="wilayah" class="form-control" placeholder="Contoh: SEMARANG / CIKOKOL - TANGERANG">
                    </div>
                </div>

                <div class="form-group" style="margin-bottom: 0.875rem;">
                    <label for="create_harga_tier_cd" class="form-label">Tier Harga Jual <span style="color:#ef4444;">*</span></label>
                    <select id="create_harga_tier_cd" name="harga_tier_cd" class="form-control" data-label="Tier Harga Jual" required>
                        <option value="" selected>-- Pilih Tier Harga Jual --</option>
                        @foreach(\App\Models\MasterData\MstCustomer::getTierHargaOptions() as $tierCode => $tierLabel)
                            <option value="{{ $tierCode }}">{{ $tierLabel }}</option>
                        @endforeach
                    </select>
                    <div class="po-field-error-msg" style="display: none;"></div>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.75rem; margin-bottom: 0.875rem;">
                    <div class="form-group" style="margin-bottom: 0;">
                        <label for="create_kode_pelanggan" class="form-label">No. Referensi Eksternal</label>
                        <input type="text" id="create_kode_pelanggan" name="kode_pelanggan" class="form-control" placeholder="Contoh: IFM01.012007">
                    </div>
                    <div class="form-group" style="margin-bottom: 0;">
                        <label for="create_top_val" class="form-label">Terms of Payment (TOP)</label>
                        <div style="display: flex; gap: 0.35rem; align-items: stretch;">
                            <input type="number" id="create_top_val" min="0" max="365" class="form-control" 
                                   style="width: 75px; text-align: center; font-weight: 700; flex-shrink: 0;" 
                                   placeholder="0" value="0">
                            <select id="create_top_unit" class="form-control" style="flex: 1;">
                                <option value="HARI" selected>Hari</option>
                                <option value="NOTA">Nota</option>
                            </select>
                        </div>
                        <input type="hidden" id="create_top_txt" name="top_txt" value="0 Hari">
                    </div>
                </div>

                <div class="form-group" id="group_create_default_ppn">
                    <label for="create_default_ppn" class="form-label">Default Pajak Faktur (Khusus Manual)</label>
                    <select id="create_default_ppn" name="default_ppn" class="form-control">
                        <option value="NON_PPN">Non-PPN (Format Faktur: XX/PM.B/MM/YY)</option>
                        <option value="PPN_11">Ber-PPN 11% (Format Faktur: XX/PM.A/MM/YY)</option>
                    </select>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.75rem; margin-bottom: 0.875rem;">
                    <div class="form-group" style="margin-bottom: 0;">
                        <label for="create_faktur_layout_cd" class="form-label">Layout Cetak Faktur PDF</label>
                        <select id="create_faktur_layout_cd" name="faktur_layout_cd" class="form-control">
                            @foreach(\App\Models\MasterData\MstCustomer::getFakturLayoutOptions(true) as $layoutKey => $layoutLabel)
                                <option value="{{ $layoutKey }}" {{ $layoutKey === 'AUTO' ? 'selected' : '' }}>{{ $layoutLabel }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group" style="margin-bottom: 0;">
                        <label for="create_surat_jalan_layout_cd" class="form-label">Layout Cetak Surat Jalan PDF</label>
                        <select id="create_surat_jalan_layout_cd" name="surat_jalan_layout_cd" class="form-control">
                            @foreach(\App\Models\MasterData\MstCustomer::getSuratJalanLayoutOptions(true) as $sjKey => $sjLabel)
                                <option value="{{ $sjKey }}" {{ $sjKey === 'AUTO' ? 'selected' : '' }}>{{ $sjLabel }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.75rem; margin-bottom: 0.875rem;">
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
                    <small style="color: #64748b; font-size: 0.75rem; display: block; margin-top: 0.25rem;">Alamat ini akan otomatis ditarik dan dicetak pada Faktur Penjualan serta Surat Jalan.</small>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModal('modalTambahCustomer')">Batal</button>
                <button type="submit" class="btn btn-primary" style="font-weight: 700; background: #0f172a; border-color: #0f172a;">Simpan Customer</button>
            </div>
        </form>
    </div>
</div>
