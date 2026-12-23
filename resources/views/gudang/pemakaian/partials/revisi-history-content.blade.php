@php
    $revisiCount = $pakai->revisiLogs ? $pakai->revisiLogs->count() : 0;
@endphp

@if($pakai->is_ada_koreksi || $revisiCount > 0)
    <div style="padding: 1.1rem 1.2rem;">
        @php $latestLog = $pakai->revisiLogs->first(); @endphp
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 0.85rem; margin-bottom: 1rem; background: #f8fafc; padding: 0.85rem 1rem; border-radius: 8px; border: 1px solid #e2e8f0;">
            <div>
                <span style="font-size: 0.7rem; font-weight: 700; text-transform: uppercase; color: #64748b; letter-spacing: 0.04em;">
                    Staf Gudang Pembuat Dokumen
                </span>
                <div style="font-weight: 700; color: #0f172a; font-size: 0.875rem; margin-top: 2px;">
                    {{ $pakai->creator_name }}
                </div>
            </div>
            <div>
                <span style="font-size: 0.7rem; font-weight: 700; text-transform: uppercase; color: #64748b; letter-spacing: 0.04em;">
                    Diverifikasi &amp; Dikoreksi Oleh
                </span>
                <div style="font-weight: 600; color: #0f172a; font-size: 0.85rem; margin-top: 2px;">
                    <strong>{{ $latestLog?->verifikator_nama ?? 'Verifikator Keuangan' }}</strong>
                    <span class="tabular-nums" style="color: #64748b; font-size: 0.775rem;">
                        ({{ $latestLog?->revisi_tgl ? $latestLog->revisi_tgl->format('d/m/Y H:i') : '-' }})
                    </span>
                </div>
            </div>
            <div>
                <span style="font-size: 0.7rem; font-weight: 700; text-transform: uppercase; color: #64748b; letter-spacing: 0.04em;">
                    Kategori Penyesuaian
                </span>
                <div style="margin-top: 3px;">
                    <span class="pk-badge pk-badge-rose">
                        {{ $latestLog?->kategori_kesalahan ?? 'PENYESUAIAN_FISIK' }}
                    </span>
                </div>
            </div>
        </div>

        @foreach($pakai->revisiLogs as $log)
            <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 8px; margin-bottom: 0.75rem; overflow: hidden;">
                <div style="padding: 0.6rem 1rem; background: #f8fafc; border-bottom: 1px solid #e2e8f0; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.5rem;">
                    <div style="display: flex; align-items: center; gap: 0.5rem; flex-wrap: wrap;">
                        <span class="text-mono" style="font-weight: 700; font-size: 0.775rem; background: #ffffff; border: 1px solid #cbd5e1; padding: 2px 7px; border-radius: 5px; color: #0f172a;">
                            {{ $log->revisi_no }}
                        </span>
                        <span class="tabular-nums" style="font-size: 0.775rem; color: #64748b;">
                            {{ $log->revisi_tgl ? $log->revisi_tgl->format('d M Y, H:i') : '-' }} WIB
                        </span>
                        <span style="font-size: 0.775rem; color: #475569;">
                            &middot; Oleh: <strong style="color: #0f172a;">{{ $log->verifikator_nama }}</strong>
                        </span>
                    </div>
                    <span class="pk-badge pk-badge-amber">
                        {{ $log->kategori_kesalahan }}
                    </span>
                </div>

                <div style="padding: 0.75rem 1rem;">
                    @if($log->catatan_koreksi)
                        <div style="margin-bottom: 0.65rem; font-size: 0.8125rem; color: #334155; background: #f8fafc; padding: 0.5rem 0.85rem; border-radius: 6px; border-left: 3px solid #d97706;">
                            <strong>Memo Verifikator:</strong> {{ $log->catatan_koreksi }}
                        </div>
                    @endif

                    @if(!empty($log->perubahan_json) && is_array($log->perubahan_json))
                        <div style="font-size: 0.75rem; font-weight: 700; color: #475569; margin-bottom: 0.35rem; text-transform: uppercase; letter-spacing: 0.03em;">
                            Rincian Data yang Diperbaiki
                        </div>
                        <div class="pk-table-responsive">
                            <table class="pk-table">
                                <thead>
                                    <tr>
                                        <th class="col-no">#</th>
                                        <th>Bahan Produksi</th>
                                        <th>Tipe Koreksi</th>
                                        <th>Keterangan / Selisih</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($log->perubahan_json as $pIdx => $diff)
                                        <tr>
                                            <td class="col-no">{{ $pIdx + 1 }}</td>
                                            <td style="font-weight: 600; color: #0f172a;">{{ $diff['barang_nm'] ?? '-' }}</td>
                                            <td>
                                                <span class="pk-badge pk-badge-rose">
                                                    {{ $diff['tipe'] ?? 'KOREKSI' }}
                                                </span>
                                            </td>
                                            <td>{{ $diff['keterangan'] ?? '-' }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </div>
        @endforeach
    </div>
@else
    <div class="pk-empty-compact">
        <div class="pk-empty-icon">
            <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
            </svg>
        </div>
        <div>
            <span class="pk-empty-title">Dokumen masih versi orisinal (belum ada riwayat revisi)</span>
            <p class="pk-empty-desc">Pengeluaran bahan ini belum pernah mengalami perubahan atau koreksi sejak pertama kali dicatat.</p>
        </div>
    </div>
@endif
