{{-- MODAL KONFIRMASI VERIFIKASI & POSTING PEMAKAIAN BAHAN --}}
<div id="modalPostingPemakaian" class="pk-modal-backdrop" style="display: none;">
    <div class="pk-modal-dialog is-wide" role="dialog" aria-modal="true" aria-labelledby="postingModalTitle">

        {{-- Header Modal --}}
        <div class="pk-modal-header">
            <div class="pk-modal-header-left">
                <div class="pk-modal-icon-circle is-emerald">
                    <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </div>
                <div>
                    <h3 id="postingModalTitle" class="pk-modal-title">Verifikasi &amp; Terbitkan Jurnal Pemakaian</h3>
                    <p class="pk-modal-subtitle">
                        Dokumen No: <span style="font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace; font-weight: 700; color: #0f172a;">{{ $pakai->pakai_no }}</span>
                    </p>
                </div>
            </div>
            <button type="button" onclick="closeModalPostingPemakaian()" class="pk-modal-close" title="Tutup">&times;</button>
        </div>

        {{-- Body Modal --}}
        <form action="{{ route('gudang.pemakaian.post', $pakai->pakai_id) }}" method="POST">
            @csrf
            <div class="pk-modal-body">
                <p class="pk-modal-desc">
                    Anda akan memverifikasi pengeluaran bahan untuk <strong>{{ $pakai->tujuan_pemakaian }}</strong> sebanyak <strong>{{ $pakai->details->count() }} item bahan</strong>.
                </p>

                {{-- Kotak Simulasi Nilai & Jurnal Akuntansi --}}
                <div class="pk-modal-summary-box">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.75rem; padding-bottom: 0.5rem; border-bottom: 1px dashed #cbd5e1;">
                        <span style="font-size: 0.8125rem; color: #64748b; font-weight: 600;">Total Biaya Pemakaian (HPP)</span>
                        <strong style="font-size: 1.05rem; color: #059669; font-variant-numeric: tabular-nums;">
                            Rp {{ number_format((float) ($grandNilai ?? $pakai->details->sum('total_harga')), 0, ',', '.') }}
                        </strong>
                    </div>

                    <div style="font-size: 0.725rem; color: #475569; font-weight: 700; margin-bottom: 0.45rem; text-transform: uppercase; letter-spacing: 0.04em;">
                        Otomasi Jurnal Akuntansi yang Diterbitkan
                    </div>
                    <table class="pk-journal-table">
                        <thead>
                            <tr>
                                <th>Akun</th>
                                <th style="text-align: right;">Debet</th>
                                <th style="text-align: right;">Kredit</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td><strong>1151</strong> - Persediaan WIP &amp; FG</td>
                                <td style="text-align: right; font-variant-numeric: tabular-nums; color: #059669; font-weight: 700;">
                                    Rp {{ number_format((float) ($grandNilai ?? $pakai->details->sum('total_harga')), 0, ',', '.') }}
                                </td>
                                <td style="text-align: right; color: #94a3b8;">-</td>
                            </tr>
                            <tr>
                                <td><strong>1150</strong> - Persediaan Bahan Baku &amp; Penolong</td>
                                <td style="text-align: right; color: #94a3b8;">-</td>
                                <td style="text-align: right; font-variant-numeric: tabular-nums; color: #dc2626; font-weight: 700;">
                                    Rp {{ number_format((float) ($grandNilai ?? $pakai->details->sum('total_harga')), 0, ',', '.') }}
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                {{-- Alert Peringatan Potong Stok --}}
                <div class="pk-modal-note-box">
                    <svg width="16" height="16" fill="none" stroke="#64748b" viewBox="0 0 24 24" style="flex-shrink: 0; margin-top: 1px;" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    <div>
                        <strong>Dampak Operasional:</strong> Setelah diverifikasi, <strong>stok fisik di gudang akan otomatis dipotong</strong> pada kartu stok batch masing-masing bahan dan status dokumen akan dikunci menjadi <strong>POSTED</strong>.
                    </div>
                </div>

                {{-- Tombol Aksi --}}
                <div class="pk-modal-actions">
                    <button type="button" onclick="closeModalPostingPemakaian()" class="btn-pill-outline">Batal</button>
                    <button type="submit" class="btn-pk-emerald">
                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                        </svg>
                        <span>Ya, Verifikasi &amp; Terbitkan Jurnal</span>
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

<script>
    function openModalPostingPemakaian() {
        const modal = document.getElementById('modalPostingPemakaian');
        if (modal) {
            modal.style.display = 'flex';
        }
    }

    function closeModalPostingPemakaian() {
        const modal = document.getElementById('modalPostingPemakaian');
        if (modal) {
            modal.style.display = 'none';
        }
    }

    window.addEventListener('click', function(e) {
        const modal = document.getElementById('modalPostingPemakaian');
        if (e.target === modal) {
            closeModalPostingPemakaian();
        }
    });
</script>
