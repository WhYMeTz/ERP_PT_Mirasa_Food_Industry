{{-- Modal Konfirmasi Persetujuan & Posting Worksheet Stock Opname --}}
<div id="modalApproveAdjustment" class="adj-modal-backdrop">
    <div class="adj-modal-dialog">
        <div class="adj-modal-header">
            <div class="adj-modal-icon">
                <svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                </svg>
            </div>
            <div>
                <h3 class="adj-modal-title">Setujui &amp; Posting Stock Opname</h3>
                <p class="adj-modal-subtitle">Dokumen: <span id="approveAdjNoLabel" class="adj-modal-docno">-</span></p>
            </div>
        </div>

        <form id="formApproveAdjustment" method="POST" action="">
            @csrf
            <div class="adj-modal-body">
                <p class="adj-modal-desc is-last">
                    Persetujuan ini akan memposting seluruh selisih kuantitas ke stok batch &amp; kartu stok gudang serta menerbitkan jurnal penyesuaian persediaan secara otomatis.
                </p>
            </div>

            <div class="adj-modal-footer">
                <button type="button" onclick="closeApproveModal()" class="adj-modal-btn-cancel">
                    Batal
                </button>
                <button type="submit" class="adj-modal-btn-submit">
                    Setujui &amp; Posting
                </button>
            </div>
        </form>
    </div>
</div>
