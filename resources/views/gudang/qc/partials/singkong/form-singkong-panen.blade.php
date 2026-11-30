{{-- ========================================================================= --}}
{{-- PARTIAL: FIELD KHUSUS PANEN SINGKONG (LOKASI, UMUR, TANGGAL PANEN)       --}}
{{-- HANYA DITAMPILKAN KETIKA KOMODITAS SINGKONG DIPILIH                      --}}
{{-- ========================================================================= --}}
@php $qc = $qc ?? null; @endphp
<div id="singkongHarvestContainer" class="qc-harvest-card" style="display: {{ old('kategori_barang', $initialKomoditas ?? 'SINGKONG') === 'SINGKONG' ? 'block' : 'none' }}; width: 100%; box-sizing: border-box;">
    <div class="qc-harvest-inner" style="width: 100%; box-sizing: border-box;">
        <div class="qc-harvest-header">
            <span class="qc-harvest-title">
                <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>
                <span>DATA ASAL PANEN SINGKONG</span>
            </span>
            <span class="qc-harvest-tag">
                HACCP MFI
            </span>
        </div>
        <div class="qc-harvest-grid">
            <div class="form-group" id="groupLokasiPanen" style="margin-bottom: 0; min-width: 0; width: 100%;">
                <label class="form-label">Daerah / Lokasi Panen <span style="color:#ef4444;">*</span></label>
                <input type="text" name="lokasi_panen" class="form-control" placeholder="Contoh: Wonosobo / Kebumen / Banjarnegara" value="{{ old('lokasi_panen', $qc->lokasi_panen ?? '') }}" style="width: 100%; box-sizing: border-box;">
            </div>

            <div class="form-group" id="groupUmurSingkong" style="margin-bottom: 0; min-width: 0; width: 100%;">
                <label class="form-label">Umur Panen Singkong</label>
                <div class="input-suffix-wrap" style="width: 100%; box-sizing: border-box;">
                    <input type="number" step="0.5" min="1" inputmode="decimal" name="umur_singkong_bln" class="form-control font-mono" placeholder="9.0" value="{{ old('umur_singkong_bln', $qc->umur_singkong_bln ?? 9.0) }}" style="width: 100%; box-sizing: border-box;">
                    <span class="input-suffix-text">Bulan</span>
                </div>
            </div>

            <div class="form-group" id="groupTglPanen" style="margin-bottom: 0; min-width: 0; width: 100%; box-sizing: border-box;">
                <label class="form-label">Tanggal Panen</label>
                <div style="width: 100%; max-width: 100%; box-sizing: border-box; overflow: hidden;">
                    <input type="date" name="tgl_panen" class="form-control font-mono" value="{{ old('tgl_panen', $qc?->tgl_panen ? $qc->tgl_panen->format('Y-m-d') : date('Y-m-d', strtotime('-1 day'))) }}" style="width: 100% !important; max-width: 100% !important; min-width: 0 !important; box-sizing: border-box !important; margin: 0 !important; display: block !important; -webkit-appearance: none; appearance: none;">
                </div>
            </div>
        </div>
    </div>
</div>
