{{-- ========================================================================= --}}
{{-- TAB 3: UJI PENGGORENGAN (HASIL FRYER) & KESIMPULAN DISPOSISI QC --}}
{{-- NO DOKUMEN: MFI/HACCP-04/FRM-03/048/VIII/2021                             --}}
{{-- ========================================================================= --}}
@php $qc = $qc ?? null; @endphp
<div id="qcSection3" style="display: none; flex-direction: column; gap: 1.15rem;">

    {{-- ===================================================================== --}}
    {{-- CARD 4: UJI PENGGORENGAN (HASIL FRYER) --}}
    {{-- ===================================================================== --}}
    <div class="card" style="border-radius: 12px; border: 1.5px solid #cbd5e1; box-shadow: 0 1px 3px rgba(0,0,0,0.04); overflow: hidden; background: #ffffff;">
        <div class="card-header" style="background: #ffffff; padding: 1rem 1.25rem; border-bottom: 1px solid #e2e8f0; display: flex; justify-content: space-between; align-items: center; gap: 0.5rem; flex-wrap: wrap;">
            <div style="display: flex; align-items: center; gap: 0.65rem;">
                <span class="card-step-badge" style="background: #0f172a; color: #ffffff; border: 1px solid #0f172a;">3</span>
                <div>
                    <h2 style="font-size: 1.05rem; font-weight: 800; color: #0f172a; margin: 0; line-height: 1.25;">UJI PENGGORENGAN (HASIL FRYER)</h2>
                    <span style="font-size: 0.725rem; color: #64748b; font-weight: 600;">Pengujian Sensori Rasa, Tekstur &amp; Defect Penggorengan</span>
                </div>
            </div>
            <div style="width: 32px; height: 32px; border-radius: 8px; background: #f1f5f9; display: flex; align-items: center; justify-content: center; color: #334155;">
                <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 18.657A8 8 0 016.343 7.343S7 9 9 10c0-2 .5-5 2.986-7C14 5 16.09 5.777 17.656 7.343A7.975 7.975 0 0120 13a7.975 7.975 0 01-2.343 5.657z"/></svg>
            </div>
        </div>

        <div style="padding: 1.25rem; display: flex; flex-direction: column; gap: 1rem;">
            <div id="fryerParamsContainer" style="display: flex; flex-direction: column; gap: 1rem;">
                {{-- Di-render secara dinamis oleh JS via renderFryerParamsForCard() --}}
            </div>

            {{-- Banner Peringatan Rasa Pahit --}}
            <div id="bannerPahitWarning" style="display: none; background: #fef2f2; border: 1.5px solid #fca5a5; border-radius: 10px; padding: 0.85rem 1rem; color: #991b1b; font-size: 0.825rem;">
                <div style="font-weight: 800; display: flex; align-items: center; gap: 0.4rem; margin-bottom: 0.25rem;">
                    <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                    <span>PERINGATAN OPERASIONAL: RASA PAHIT TERDETEKSI</span>
                </div>
                <div id="textPahitWarning" style="line-height: 1.45;">Indikasi racun asam sianida (HCN) / tidak layak konsumsi pabrik. Keputusan QC otomatis dialihkan ke <strong>TOLAK TOTAL</strong>. Truk dilarang bongkar ke gudang dan Admin Gudang akan menerbitkan Berita Acara Penolakan.</div>
            </div>

            {{-- Kotak Diskusi Atasan (Khusus Pengujian 2 Saat Ditolak) --}}
            <div id="boxDiskusiAtasan" style="display: none; background: #fffbeb; border: 1.5px solid #fcd34d; border-radius: 10px; padding: 0.85rem 1rem; color: #92400e; font-size: 0.825rem;">
                <div style="font-weight: 800; display: flex; align-items: center; gap: 0.4rem; margin-bottom: 0.25rem;">
                    <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <span>INSTRUKSI KOORDINASI DENGAN SPV / KEPALA PABRIK</span>
                </div>
                <div style="line-height: 1.45;">
                    Pengujian lanjutan (Pengujian 2) menghasilkan keputusan penolakan. Segera koordinasikan dengan QC Supervisor dan Kepala Gudang sebelum memerintahkan truk meninggalkan area pabrik.
                </div>
            </div>
        </div>
    </div>

    {{-- ===================================================================== --}}
    {{-- CARD 5: KESIMPULAN & DISPOSISI QC (KEPUTUSAN AKHIR) --}}
    {{-- ===================================================================== --}}
    <div class="card" style="border-radius: 12px; border: 1.5px solid #cbd5e1; box-shadow: 0 1px 3px rgba(0,0,0,0.04); overflow: hidden; background: #ffffff;">
        <div class="card-header" style="background: #ffffff; padding: 1rem 1.25rem; border-bottom: 1px solid #e2e8f0; display: flex; justify-content: space-between; align-items: center; gap: 0.5rem; flex-wrap: wrap;">
            <div style="display: flex; align-items: center; gap: 0.65rem;">
                <span class="card-step-badge" style="background: #0f172a; color: #ffffff; border: 1px solid #0f172a;">4</span>
                <div>
                    <h2 style="font-size: 1.05rem; font-weight: 800; color: #0f172a; margin: 0; line-height: 1.25;">KESIMPULAN &amp; DISPOSISI QC</h2>
                    <span style="font-size: 0.725rem; color: #64748b; font-weight: 600;">Hasil Keputusan Pengujian Lapangan</span>
                </div>
            </div>
            <span style="font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace; font-size: 0.75rem; font-weight: 800; color: #475569; background: #f1f5f9; border: 1px solid #cbd5e1; padding: 3px 8px; border-radius: 6px;">
                KEPUTUSAN AKHIR
            </span>
        </div>

        <div style="padding: 1.25rem; display: flex; flex-direction: column; gap: 1rem;">
            {{-- RINGKASAN TIMBANGAN TOTAL LANGSUNG DARI TAB 2 --}}
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(140px, 1fr)); gap: 0.65rem;">
                <div style="background: #ffffff; border: 1.5px solid #cbd5e1; border-radius: 10px; padding: 0.75rem 0.85rem;">
                    <span style="font-size: 0.725rem; color: #64748b; font-weight: 700; text-transform: uppercase;">Timbangan Kotor:</span>
                    <div id="summaryGross" style="font-size: 1.15rem; font-weight: 900; color: #0f172a; margin-top: 0.2rem; font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;">0.00 KG</div>
                </div>
                <div style="background: #ffffff; border: 1.5px solid #cbd5e1; border-radius: 10px; padding: 0.75rem 0.85rem;">
                    <span style="font-size: 0.725rem; color: #b45309; font-weight: 700; text-transform: uppercase;">Refraksi Tanah:</span>
                    <div id="summaryRefraksi" style="font-size: 1.15rem; font-weight: 900; color: #b45309; margin-top: 0.2rem; font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;">- 0.00 KG</div>
                </div>
                <div style="background: #ffffff; border: 1.5px solid #cbd5e1; border-radius: 10px; padding: 0.75rem 0.85rem;">
                    <span style="font-size: 0.725rem; color: #dc2626; font-weight: 700; text-transform: uppercase;">Afkir / Cacat:</span>
                    <div id="summaryReject" style="font-size: 1.15rem; font-weight: 900; color: #dc2626; margin-top: 0.2rem; font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;">- 0.00 KG</div>
                </div>
                <div style="background: #f8fafc; border: 1.5px solid #cbd5e1; border-radius: 10px; padding: 0.75rem 0.85rem;">
                    <span style="font-size: 0.725rem; color: #475569; font-weight: 800; text-transform: uppercase;">TOTAL BERSIH TERIMA:</span>
                    <div id="summaryNetto" style="font-size: 1.25rem; font-weight: 900; color: #0f172a; margin-top: 0.2rem; font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;">0.00 KG</div>
                </div>
            </div>

            {{-- BANNER INFORMASI AKUMULASI PENGUJIAN 1 + PENGUJIAN 2 --}}
            <div id="bannerAkumulasiPengujian2" style="display: none; background: #f8fafc; border: 1.5px solid #cbd5e1; border-radius: 10px; padding: 0.75rem 1rem; margin-top: 0.15rem;">
                <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.5rem;">
                    <div>
                        <div style="font-size: 0.75rem; font-weight: 800; color: #0f172a; display: flex; align-items: center; gap: 0.35rem;">
                            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                            <span>AKUMULASI NETTO GUDANG (UJI 1 + UJI 2):</span>
                        </div>
                        <div style="font-size: 0.775rem; color: #475569; margin-top: 2px;">
                            Netto Uji 1: <strong id="lblAkumulasiNettoUji1" style="color: #0f172a;">0.00 KG</strong> + Netto Uji 2: <strong id="lblAkumulasiNettoUji2" style="color: #0f172a;">0.00 KG</strong>
                        </div>
                    </div>
                    <div style="text-align: right;">
                        <span style="font-size: 0.7rem; color: #64748b; font-weight: 700; text-transform: uppercase;">Total Gabungan Diterima:</span>
                        <div style="font-size: 1.15rem; font-weight: 900; color: #0f172a; font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;" id="lblAkumulasiNettoTotal">
                            0.00 KG
                        </div>
                    </div>
                </div>
            </div>

            {{-- 2 PILIHAN DISPOSISI: TERIMA vs TOLAK --}}
            <input type="hidden" name="kesimpulan_qc" id="inputKesimpulanQc" value="{{ old('kesimpulan_qc', (isset($qc) && $qc->status_qc === 'DITOLAK_TOTAL') ? 'TOLAK' : 'TERIMA') }}">
            
            <div class="qc-disposisi-grid">
                <!-- KARTU TERIMA -->
                <div class="qc-disposisi-card active terima" id="cardDisposisiTerima" onclick="selectDisposisi('TERIMA')">
                    <div class="qc-disposisi-head">
                        <div class="qc-disposisi-title-wrap">
                            <span class="qc-disposisi-radio-icon"></span>
                            <span class="qc-disposisi-title">TERIMA</span>
                        </div>
                        <span class="qc-disposisi-status-badge">
                            <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"/></svg>
                        </span>
                    </div>
                    <div class="qc-disposisi-qty-wrap">
                        <span class="qc-disposisi-qty-label">Kuantitas Diterima:</span>
                        <div class="qc-disposisi-input-box">
                            <input type="number" step="0.01" min="0" inputmode="decimal" name="qty_terima" id="inputQtyTerima" class="qc-disposisi-input font-mono" value="0" readonly>
                            <span class="qc-disposisi-unit">KG</span>
                        </div>
                    </div>
                </div>

                <!-- KARTU TOLAK -->
                <div class="qc-disposisi-card tolak" id="cardDisposisiTolak" onclick="selectDisposisi('TOLAK')">
                    <div class="qc-disposisi-head">
                        <div class="qc-disposisi-title-wrap">
                            <span class="qc-disposisi-radio-icon"></span>
                            <span class="qc-disposisi-title">TOLAK</span>
                        </div>
                        <span class="qc-disposisi-status-badge">
                            <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M6 18L18 6M6 6l12 12"/></svg>
                        </span>
                    </div>
                    <div class="qc-disposisi-qty-wrap">
                        <span class="qc-disposisi-qty-label">Kuantitas Ditolak:</span>
                        <div class="qc-disposisi-input-box">
                            <input type="number" step="0.01" min="0" inputmode="decimal" name="qty_tolak" id="inputQtyTolak" class="qc-disposisi-input font-mono" value="0" readonly>
                            <span class="qc-disposisi-unit">KG</span>
                        </div>
                    </div>
                </div>
            </div>

            {{-- CATATAN / KOMENTAR PENGUJIAN --}}
            <div class="form-group" style="margin-bottom: 0;">
                <label class="form-label" style="font-size: 0.825rem; font-weight: 800; color: #0f172a; margin-bottom: 0.35rem; display: block;">
                    Catatan / Komentar Pengujian:
                </label>
                <textarea name="catatan_umum" id="inputCatatanUmum" rows="3" class="form-control" placeholder="Singkong kualitas baik, aroma segar normal, kadar pati cukup tinggi. Lolos uji penggorengan awal tanpa cacat rasa pahit. Diizinkan bongkar ke silo pencucian." style="font-size: 0.85rem; line-height: 1.45;">{{ old('catatan_umum', $qc->catatan_umum ?? 'Singkong kualitas baik, aroma segar normal, kadar pati cukup tinggi. Lolos uji penggorengan awal tanpa cacat rasa pahit. Diizinkan bongkar ke silo pencucian.') }}</textarea>
            </div>

            {{-- Hidden Submit Trigger Button --}}
            <button type="submit" id="btnSubmitPengujian1" style="display: none;"></button>
        </div>
    </div>

    {{-- ===================================================================== --}}
    {{-- CARD 6: PENUGASAN PETUGAS QC & SUPERVISOR (BISA DIEDIT/KETIK LANGSUNG) --}}
    {{-- ===================================================================== --}}
    <div style="display: flex; flex-direction: column; gap: 0.85rem;">
        <!-- KARTU 1: PETUGAS QC RAW MATERIAL -->
        <div class="qc-auth-card">
            <div class="qc-auth-header">
                <div>
                    <div class="qc-auth-title">Petugas QC Raw Material</div>
                    <div class="qc-auth-sub">Pemeriksa kedatangan langsung di pos penerimaan</div>
                </div>
                <span class="qc-auth-badge verified">Terverifikasi</span>
            </div>
            <div>
                <label class="qc-auth-label">Nama Petugas QC</label>
                <input type="text" name="petugas_qc_nama" id="inputPetugasQcNama" class="form-control qc-auth-input" value="{{ old('petugas_qc_nama', $qc->petugas_qc_nama ?? (auth()->user()?->name ?? 'Dedi (QC Bahan Baku)')) }}" placeholder="Ketik nama petugas QC...">
            </div>
        </div>

        <!-- KARTU 2: QC SUPERVISOR / LAB HEAD -->
        <div class="qc-auth-card">
            <div class="qc-auth-header">
                <div>
                    <div class="qc-auth-title">QC Supervisor / Lab Head</div>
                    <div class="qc-auth-sub">Peninjau &amp; Persetujuan Rilis Bahan</div>
                </div>
                <span class="qc-auth-badge review">Persetujuan SPV</span>
            </div>
            <div>
                <label class="qc-auth-label">Tugaskan Supervisor Peninjau</label>
                <input type="text" name="qc_supervisor_nama" id="inputQcSupervisorNama" class="form-control qc-auth-input" value="{{ old('qc_supervisor_nama', $qc->qc_supervisor_nama ?? 'Hendrawan, S.TP (SPV QC Shift Pagi)') }}" placeholder="Ketik nama supervisor...">
            </div>
        </div>
    </div>

</div>
