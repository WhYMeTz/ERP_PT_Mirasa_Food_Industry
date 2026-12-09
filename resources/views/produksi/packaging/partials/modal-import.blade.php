{{-- MODAL IMPORT EXCEL RIWAYAT PENGEMASAN BARANG JADI (FG) --}}
<div id="modal-import-packaging" style="display:none; position:fixed; inset:0; z-index:9999; background:rgba(15,23,42,0.55); align-items:center; justify-content:center; padding:1rem;">
    <div style="background:#fff; border-radius:12px; box-shadow:0 20px 60px rgba(0,0,0,0.2); width:100%; max-width:520px; overflow:hidden;">

        {{-- Header Modal --}}
        <div style="background:#0f172a; padding:1rem 1.5rem; display:flex; justify-content:space-between; align-items:center;">
            <div>
                <div style="font-weight:700; font-size:1rem; color:#ffffff;">Import Data Pengemasan (FG) dari Excel</div>
                <div style="font-size:0.8rem; color:#cbd5e1; margin-top:2px;">Upload file .xlsx riwayat pengemasan barang jadi</div>
            </div>
            <button type="button" onclick="document.getElementById('modal-import-packaging').style.display='none'" style="background:none; border:none; color:#cbd5e1; cursor:pointer; font-size:1.4rem; line-height:1;">&times;</button>
        </div>

        {{-- Body Modal --}}
        <div style="padding:1.5rem;">

            {{-- Petunjuk --}}
            <div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:8px; padding:0.9rem 1rem; margin-bottom:1.25rem; font-size:0.83rem; color:#475569;">
                <div style="font-weight:700; color:#0f172a; margin-bottom:0.4rem;">Petunjuk Import Excel:</div>
                <ol style="margin:0; padding-left:1.25rem; line-height:1.8;">
                    <li>Download template resmi terlebih dahulu melalui tombol di bawah.</li>
                    <li>Isi data pengemasan di sheet <strong>Riwayat Pengemasan</strong> mulai baris ke-7.</li>
                    <li>Lihat sheet <em>Ref. Produk FG</em> dan <em>Ref. Gudang</em> untuk kode acuan.</li>
                    <li>Dokumen yang diimport otomatis masuk antrean <strong>Menunggu Verifikasi Gudang FG</strong>.</li>
                </ol>
            </div>

            {{-- Download Template --}}
            <a href="{{ route('produksi.packaging.download-template') }}" class="btn" style="display:flex; align-items:center; justify-content:center; background:#f8fafc; border:1px solid #cbd5e1; color:#0f172a; font-weight:700; padding:0.65rem 1rem; border-radius:6px; text-decoration:none; font-size:0.875rem; margin-bottom:1.25rem; width:100%;">
                <span>Download Template Pengemasan FG (.xlsx)</span>
            </a>

            {{-- Form Upload --}}
            <form method="POST" action="{{ route('produksi.packaging.import-excel') }}" enctype="multipart/form-data">
                @csrf
                <div style="margin-bottom:1rem;">
                    <label style="display:block; font-size:0.85rem; font-weight:600; color:#374151; margin-bottom:0.5rem;">Pilih File Excel (.xlsx / .xls)</label>
                    <input type="file" name="import_file" id="import_packaging_file" accept=".xlsx,.xls"
                        style="display:block; width:100%; font-size:0.875rem; border:1px solid #cbd5e1; border-radius:6px; padding:0.5rem; background:#f8fafc; cursor:pointer;"
                        required>
                    <div style="font-size:0.77rem; color:#94a3b8; margin-top:0.3rem;">Maksimal 5 MB. Format didukung: .xlsx, .xls</div>
                </div>

                <div style="display:flex; gap:0.75rem;">
                    <button type="submit" style="flex:1; background:#0f172a; color:#ffffff; border:none; border-radius:6px; padding:0.7rem 1rem; font-size:0.9rem; font-weight:700; cursor:pointer; display:flex; align-items:center; justify-content:center;">
                        <span>Mulai Import Data</span>
                    </button>
                    <button type="button" onclick="document.getElementById('modal-import-packaging').style.display='none'" style="background:#f8fafc; color:#475569; border:1px solid #cbd5e1; border-radius:6px; padding:0.7rem 1rem; font-size:0.9rem; font-weight:600; cursor:pointer;">
                        Batal
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
