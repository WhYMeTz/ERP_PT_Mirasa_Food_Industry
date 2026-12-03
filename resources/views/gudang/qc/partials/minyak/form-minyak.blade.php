{{-- ========================================================================= --}}
{{-- PARTIAL: FORM INSPEKSI QC KHUSUS MINYAK GORENG (TAHAP 2)                  --}}
{{-- NO DOKUMEN: MFI/HACCP-04/FRM-03/029/VIII/2021                             --}}
{{-- ========================================================================= --}}
@php
    $isEdit = $isEdit ?? (!empty($qc?->qc_id));
    $firstDetail = $firstDetail ?? ($isEdit ? $qc->details->first() : null);

    $tipeWadahVal = old('minyak_tipe_wadah', $firstDetail?->tipe_wadah_minyak ?? 'TANGKI');
    $kondisiWadahVal = old('minyak_kondisi_wadah', $firstDetail?->kondisi_tangki_jerigen ?? 'OK');
    $statusRawVal = old('minyak_status_raw_material', $firstDetail?->status_raw_material ?? ($kondisiWadahVal === 'OK' ? 'OK' : 'TDK_STD'));

    $jernihChecked = old('minyak_jernih_st', $isEdit ? ($firstDetail?->minyak_jernih_st ? '1' : '0') : '1') == '1';
    $tangkiChecked = old('minyak_tangki_bersih_st', $isEdit ? ($firstDetail?->tangki_bersih_st ? '1' : '0') : '1') == '1';

    $ffaCoaVal = old('minyak_ffa_coa', ($isEdit && $firstDetail?->ffa_coa !== null) ? (float) $firstDetail->ffa_coa : '');
    $ffaQcVal = old('minyak_ffa_qc', ($isEdit && $firstDetail?->ffa_qc !== null) ? (float) $firstDetail->ffa_qc : '');

    $grossVal = old('minyak_qty_gross', $isEdit ? (float) ($firstDetail?->qty_timbang_gross ?? $qc->jumlah_di_pabrik ?? 0) : '');
    $rejectVal = old('minyak_qty_reject', $isEdit ? (float) ($firstDetail?->qty_reject ?? 0) : 0);

    $kesimpulanDefault = $isEdit ? ($qc->status_qc === 'DITOLAK_TOTAL' ? 'TOLAK' : 'TERIMA') : 'TERIMA';
    $kesimpulanVal = old('minyak_kesimpulan', $kesimpulanDefault);

    $komentarDefault = $isEdit
        ? ($firstDetail?->catatan_dtl ?: $qc->catatan_umum)
        : 'Kondisi segel tangki utuh dan sesuai dokumen DO. Suhu penerimaan kamar normal, minyak jernih kuning keemasan, FFA aman.';
    $komentarVal = old('minyak_komentar', $komentarDefault);

    $petugasQcVal = old('petugas_qc_nama', $isEdit ? ($qc->petugas_qc_nama ?: auth()->user()?->name) : (auth()->user()?->name ?? 'Petugas QC'));
    $supervisorQcVal = old('qc_supervisor_nama', $isEdit ? ($qc->qc_supervisor_nama ?: '') : 'Hendrawan, S.TP (SPV QC Shift Pagi)');
    $satuanLabel = $defaultSatuan ?? 'KG';
    $satuanSuffix = ($satuanLabel === 'Liter') ? 'L' : 'KG';
@endphp

{{-- CARD 3: UJI FISIK & KIMIA RAW MATERIAL --}}
<div class="card" style="border-radius: 12px; border: 1.5px solid #cbd5e1; box-shadow: 0 1px 3px rgba(0,0,0,0.04); overflow: hidden; background: #ffffff;">
    <div class="card-header" style="background: #ffffff; padding: 1rem 1.25rem; border-bottom: 1px solid #e2e8f0; display: flex; justify-content: space-between; align-items: center; gap: 0.5rem; flex-wrap: wrap;">
        <div style="display: flex; align-items: center; gap: 0.65rem;">
            <span class="card-step-badge">3</span>
            <div>
                <h2 style="font-size: 1.05rem; font-weight: 800; color: #0f172a; margin: 0; line-height: 1.25;">Uji Fisik &amp; Kimia Raw Material</h2>
                <span style="font-size: 0.725rem; color: #64748b; font-weight: 600;">Spesifikasi Penerimaan Laboratorium</span>
            </div>
        </div>
        <span class="card-step-tag">LAB &amp; WADAH</span>
    </div>

    <div style="padding: 1rem 0.85rem; display: flex; flex-direction: column; gap: 1rem; width: 100%; box-sizing: border-box;">
        {{-- KONDISI TANGKI / JERIGEN PENGANGKUT --}}
        <div>
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.5rem; flex-wrap: wrap; gap: 0.5rem;">
                <label class="qc-field-label">
                    Kondisi Tangki / Jerigen Pengangkut
                </label>
                <div style="display: flex; gap: 0.5rem; font-size: 0.78rem; font-weight: 700;">
                    <label style="cursor: pointer; display: inline-flex; align-items: center; gap: 0.3rem; color: #334155;">
                        <input type="radio" name="minyak_tipe_wadah" value="TANGKI" {{ $tipeWadahVal === 'TANGKI' ? 'checked' : '' }} onchange="if(typeof updateWadahChoice === 'function') updateWadahChoice(this)">
                        <span>Tangki</span>
                    </label>
                    <label style="cursor: pointer; display: inline-flex; align-items: center; gap: 0.3rem; color: #334155;">
                        <input type="radio" name="minyak_tipe_wadah" value="JERIGEN" {{ $tipeWadahVal === 'JERIGEN' ? 'checked' : '' }} onchange="if(typeof updateWadahChoice === 'function') updateWadahChoice(this)">
                        <span>Jerigen</span>
                    </label>
                </div>
            </div>

            <div class="big-choice-grid">
                <label class="big-choice-btn {{ $kondisiWadahVal === 'OK' ? 'active-ok' : '' }}" id="cardKondisiOk">
                    <input type="radio" name="minyak_kondisi_wadah" value="OK" {{ $kondisiWadahVal === 'OK' ? 'checked' : '' }} onchange="updateKondisiWadahCard(this)" style="display: none;">
                    <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                    <span>OK (Standar)</span>
                </label>
                <label class="big-choice-btn is-danger {{ $kondisiWadahVal === 'TIDAK_STANDARD' ? 'active-danger' : '' }}" id="cardKondisiTdkStd">
                    <input type="radio" name="minyak_kondisi_wadah" value="TIDAK_STANDARD" {{ $kondisiWadahVal === 'TIDAK_STANDARD' ? 'checked' : '' }} onchange="updateKondisiWadahCard(this)" style="display: none;">
                    <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>
                    <span>TIDAK STANDAR</span>
                </label>
            </div>
            <input type="hidden" name="minyak_status_raw_material" id="minyakStatusRawMaterialHidden" value="{{ $statusRawVal }}">
        </div>

        {{-- 2 CHECKBOX CARDS (MINYAK JERNIH & TANGKI BERSIH) --}}
        <div style="display: flex; flex-direction: column; gap: 0.5rem;">
            <label class="minyak-check-card {{ $jernihChecked ? 'active' : '' }}" id="cardCheckJernih">
                <div class="minyak-check-left">
                    <input type="checkbox" name="minyak_jernih_st" value="1" {{ $jernihChecked ? 'checked' : '' }} onchange="updateCheckCard(this)">
                    <span>Minyak Jernih</span>
                </div>
                <span class="minyak-check-badge">Bebas Endapan</span>
            </label>

            <label class="minyak-check-card {{ $tangkiChecked ? 'active' : '' }}" id="cardCheckTangki">
                <div class="minyak-check-left">
                    <input type="checkbox" name="minyak_tangki_bersih_st" value="1" {{ $tangkiChecked ? 'checked' : '' }} onchange="updateCheckCard(this)">
                    <span>Tangki Bagian Dalam Bersih</span>
                </div>
                <span class="minyak-check-badge">Saniter</span>
            </label>
        </div>

        {{-- PARAMETER FFA (FREE FATTY ACID) --}}
        <div class="ffa-parameter-box">
            <div class="ffa-param-header">
                <div class="ffa-param-title">PARAMETER FFA (FREE FATTY ACID)</div>
                <div class="ffa-param-badge">Std Max: &le; 0.20%</div>
            </div>

            <div class="qc-grid-2col">
                <div class="ffa-param-card">
                    <div class="qc-field-header" style="min-height: 1.65rem;">
                        <label class="qc-field-label" style="font-size: 0.775rem; color: #475569;">FFA di COA (Vendor)</label>
                    </div>
                    <div class="input-suffix-wrap">
                        <input type="number" step="0.001" min="0" max="100" inputmode="decimal" name="minyak_ffa_coa" id="inputMinyakFfaCoa" class="form-control font-mono" placeholder="0.050" value="{{ $ffaCoaVal }}" style="font-weight: 800;">
                        <span class="input-suffix-text">%</span>
                    </div>
                </div>

                <div class="ffa-param-card">
                    <div class="qc-field-header" style="min-height: 1.65rem;">
                        <label class="qc-field-label" style="font-size: 0.775rem; color: #0f172a;">FFA Cek QC Mirasa <span style="color:#ef4444;">*</span></label>
                    </div>
                    <div class="input-suffix-wrap">
                        <input type="number" step="0.001" min="0" max="100" inputmode="decimal" name="minyak_ffa_qc" id="inputMinyakFfaQc" class="form-control font-mono" placeholder="0.060" value="{{ $ffaQcVal }}" style="font-weight: 800;" oninput="checkMinyakAcceptance()">
                        <span class="input-suffix-text">%</span>
                    </div>
                </div>
            </div>

            <div class="ffa-status-row">
                <span style="font-size: 0.8rem; font-weight: 700; color: #475569;">Status Pengujian Kimia:</span>
                <div class="ffa-status-badge" id="badgeFfaStatus">
                    <span id="badgeFfaIcon">OK</span>
                    <span id="badgeFfaText">Sesuai Standar (&le; 0.20%)</span>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- CARD 4: KOMENTAR & KESIMPULAN AKHIR --}}
<div class="card" style="border-radius: 12px; border: 1.5px solid #cbd5e1; box-shadow: 0 1px 3px rgba(0,0,0,0.04); overflow: hidden; background: #ffffff;">
    <div class="card-header" style="background: #ffffff; padding: 1rem 1.25rem; border-bottom: 1px solid #e2e8f0; display: flex; justify-content: space-between; align-items: center; gap: 0.5rem; flex-wrap: wrap;">
        <div style="display: flex; align-items: center; gap: 0.65rem;">
            <span class="card-step-badge">4</span>
            <div>
                <h2 style="font-size: 1.05rem; font-weight: 800; color: #0f172a; margin: 0; line-height: 1.25;">Komentar &amp; Kesimpulan Akhir</h2>
                <span style="font-size: 0.725rem; color: #64748b; font-weight: 600;">Disposisi Penerimaan &amp; Otorisasi</span>
            </div>
        </div>
        <span class="card-step-tag">DISPOSISI</span>
    </div>

    <div style="padding: 1rem 0.85rem; display: flex; flex-direction: column; gap: 1rem; width: 100%; box-sizing: border-box;">
        {{-- SINKRONISASI HASIL TIMBANGAN & NETTO --}}
        <div class="qc-grid-2col">
            <div class="form-group" style="margin-bottom: 0;">
                <div class="qc-field-header">
                    <label class="qc-field-label">Timbangan Gross (<span class="label-satuan-text">{{ $satuanLabel }}</span>) <span style="color:#ef4444;">*</span></label>
                </div>
                <div class="input-suffix-wrap">
                    <input type="number" step="0.01" min="0" inputmode="decimal" name="minyak_qty_gross" id="minyakQtyGross" class="form-control font-mono" placeholder="15985" value="{{ $grossVal }}" oninput="syncMinyakQuantity('gross')" style="font-weight: 800; font-size: 0.95rem;">
                    <span class="input-suffix-text suffix-satuan-text">{{ $satuanSuffix }}</span>
                </div>
            </div>
            <div class="form-group" style="margin-bottom: 0;">
                <div class="qc-field-header">
                    <label class="qc-field-label" style="color: #dc2626;">Qty Reject / Tolak (<span class="label-satuan-text">{{ $satuanLabel }}</span>)</label>
                </div>
                <div class="input-suffix-wrap">
                    <input type="number" step="0.01" min="0" inputmode="decimal" name="minyak_qty_reject" id="minyakQtyReject" class="form-control font-mono" placeholder="0" value="{{ $rejectVal }}" oninput="syncMinyakQuantity('reject')" style="font-weight: 800; font-size: 0.95rem;">
                    <span class="input-suffix-text suffix-satuan-text">{{ $satuanSuffix }}</span>
                </div>
            </div>
        </div>

        <div style="background: #f0fdf4; border: 1.5px solid #bbf7d0; border-radius: 10px; padding: 0.85rem 1rem; display: flex; flex-direction: column; gap: 0.25rem;">
            <div style="display: flex; justify-content: space-between; align-items: center; gap: 0.5rem; flex-wrap: wrap;">
                <span style="font-size: 0.825rem; font-weight: 800; color: #166534;">Netto Lolos Diterima Pabrik:</span>
                <strong id="labelMinyakNetto" class="font-mono" style="font-size: 1.25rem; font-weight: 900; color: #059669;">0,00 {{ $satuanLabel }}</strong>
            </div>
            <span id="labelMinyakNettoFormula" style="font-size: 0.725rem; color: #15803d; font-weight: 700;">
                Sesuai timbangan datang (tanpa reject)
            </span>
        </div>

        {{-- 2 PILIHAN DISPOSISI: TERIMA vs TOLAK --}}
        <input type="hidden" name="minyak_kesimpulan" id="inputMinyakKesimpulan" value="{{ $kesimpulanVal }}">
        <input type="hidden" name="kesimpulan_qc" id="inputKesimpulanQc" value="{{ $kesimpulanVal }}">
        <input type="radio" name="minyak_kesimpulan_radio" id="minyakRadioTerima" value="TERIMA" {{ $kesimpulanVal === 'TERIMA' ? 'checked' : '' }} style="display: none;">
        <input type="radio" name="minyak_kesimpulan_radio" id="minyakRadioTolak" value="TOLAK" {{ $kesimpulanVal === 'TOLAK' ? 'checked' : '' }} style="display: none;">

        <div class="qc-disposisi-grid">
            <div class="qc-disposisi-card {{ $kesimpulanVal === 'TERIMA' ? 'active terima' : '' }}" id="cardDisposisiTerima" onclick="selectDisposisiMinyak('TERIMA')">
                <div class="qc-disposisi-head">
                    <div class="qc-disposisi-title-wrap">
                        <span class="qc-disposisi-radio-icon"></span>
                        <span class="qc-disposisi-title">TERIMA</span>
                    </div>
                    <span class="qc-disposisi-status-badge">OK</span>
                </div>
                <div class="qc-disposisi-qty-wrap">
                    <span class="qc-disposisi-qty-label">Kuantitas Diterima:</span>
                    <div class="qc-disposisi-input-box">
                        <input type="number" step="any" min="0" name="qty_terima" id="inputQtyTerima" class="qc-disposisi-input font-mono" value="0" readonly>
                        <span class="qc-disposisi-unit unit-label-disposisi-minyak">{{ strtolower($satuanLabel) }}</span>
                    </div>
                </div>
            </div>

            <div class="qc-disposisi-card {{ $kesimpulanVal === 'TOLAK' ? 'active tolak' : '' }}" id="cardDisposisiTolak" onclick="selectDisposisiMinyak('TOLAK')">
                <div class="qc-disposisi-head">
                    <div class="qc-disposisi-title-wrap">
                        <span class="qc-disposisi-radio-icon"></span>
                        <span class="qc-disposisi-title">TOLAK</span>
                    </div>
                    <span class="qc-disposisi-status-badge">TOLAK</span>
                </div>
                <div class="qc-disposisi-qty-wrap">
                    <span class="qc-disposisi-qty-label">Kuantitas Ditolak:</span>
                    <div class="qc-disposisi-input-box">
                        <input type="number" step="any" min="0" name="qty_tolak" id="inputQtyTolak" class="qc-disposisi-input font-mono" value="0" readonly>
                        <span class="qc-disposisi-unit unit-label-disposisi-minyak">{{ strtolower($satuanLabel) }}</span>
                    </div>
                </div>
            </div>
        </div>

        {{-- CATATAN / KOMENTAR PENGUJIAN --}}
        <div class="form-group" style="margin-bottom: 0;">
            <label class="qc-field-label" style="margin-bottom: 0.35rem; display: block;">
                Catatan / Komentar Pengujian:
            </label>
            <textarea name="minyak_komentar" id="inputMinyakKomentar" rows="3" class="form-control" placeholder="Kondisi segel tangki utuh dan sesuai dokumen DO. Suhu penerimaan kamar normal, minyak jernih kuning keemasan, FFA aman." style="font-size: 0.85rem; line-height: 1.45;">{{ $komentarVal }}</textarea>
        </div>

        {{-- OTORISASI & PEMERIKSA --}}
        <div style="border-top: 1px dashed #cbd5e1; padding-top: 0.85rem; margin-top: 0.35rem; display: flex; flex-direction: column; gap: 0.75rem;">
            <div class="qc-auth-card">
                <div class="qc-auth-header">
                    <div>
                        <div class="qc-auth-title">Petugas QC Raw Material</div>
                        <div class="qc-auth-sub">Pemeriksa kedatangan langsung</div>
                    </div>
                    <span class="qc-auth-badge verified">Terverifikasi ID</span>
                </div>
                <div class="form-group" style="margin-bottom: 0;">
                    <div class="qc-field-header">
                        <label class="qc-field-label">Nama Petugas QC</label>
                    </div>
                    <input type="text" name="petugas_qc_nama" id="inputPetugasQc" class="form-control" placeholder="Nama Petugas QC" value="{{ $petugasQcVal }}" style="font-weight: 800; color: #0f172a;">
                </div>
            </div>

            <div class="qc-auth-card">
                <div class="qc-auth-header">
                    <div>
                        <div class="qc-auth-title">QC Supervisor / Lab Head</div>
                        <div class="qc-auth-sub">Peninjau &amp; Persetujuan Rilis Bahan</div>
                    </div>
                    <span class="qc-auth-badge pending">Menunggu Review</span>
                </div>
                <div class="form-group" style="margin-bottom: 0;">
                    <div class="qc-field-header">
                        <label class="qc-field-label">Supervisor Peninjau</label>
                    </div>
                    <input type="text" name="qc_supervisor_nama" id="inputSupervisorQc" list="listSupervisorQc" class="form-control" placeholder="Pilih atau ketik nama Supervisor..." value="{{ $supervisorQcVal }}" style="font-weight: 800; color: #0f172a;">
                    <datalist id="listSupervisorQc">
                        <option value="Hendrawan, S.TP (SPV QC Shift Pagi)">
                        <option value="Rina Wijaya, S.Si (Supervisor QC Lab)">
                        <option value="Dedi (QC Bahan Baku)">
                        <option value="Bambang (Produksi Magelang)">
                        <option value="Super Administrator">
                    </datalist>
                </div>
            </div>
        </div>
    </div>
</div>
