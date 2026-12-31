<div class="signature-picker-container">
    <div class="signature-picker-header">
        <span class="signature-picker-title">
            <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/></svg>
            Tanda Tangan & Stempel Resmi (Approval PO)
        </span>
        <span style="font-size: 0.725rem; color: #64748b; font-weight: 600;">Otomatis dicetak saat Approve PO</span>
    </div>

    <input type="hidden" name="signature_path" id="{{ $prefix }}_signature_path" value="">

    {{-- Grid Pilihan Template Cepat --}}
    <div class="signature-grid" id="{{ $prefix }}_signature_tiles">
        {{-- Template 1 --}}
        <div class="signature-card-tile" data-template="ttd_stempel_1.png" onclick="selectSignatureTemplate('{{ $prefix }}', 'ttd_stempel_1.png', '{{ asset('images/signatures/ttd_stempel_1.png') }}')">
            <span class="check-badge">✓</span>
            <img src="{{ asset('images/signatures/ttd_stempel_1.png') }}" alt="Template 1">
            <span class="tile-label">Cap Payung Merah</span>
        </div>

        {{-- Template 2 --}}
        <div class="signature-card-tile" data-template="ttd_stempel_2.png" onclick="selectSignatureTemplate('{{ $prefix }}', 'ttd_stempel_2.png', '{{ asset('images/signatures/ttd_stempel_2.png') }}')">
            <span class="check-badge">✓</span>
            <img src="{{ asset('images/signatures/ttd_stempel_2.png') }}" alt="Template 2">
            <span class="tile-label">Cap Payung Biru</span>
        </div>

        {{-- Template 3 --}}
        <div class="signature-card-tile" data-template="ttd_stempel_3.png" onclick="selectSignatureTemplate('{{ $prefix }}', 'ttd_stempel_3.png', '{{ asset('images/signatures/ttd_stempel_3.png') }}')">
            <span class="check-badge">✓</span>
            <img src="{{ asset('images/signatures/ttd_stempel_3.png') }}" alt="Template 3">
            <span class="tile-label">Cap Payung Bulat</span>
        </div>

        {{-- Template 4 (Polos) --}}
        <div class="signature-card-tile" data-template="ttd_polos_1.png" onclick="selectSignatureTemplate('{{ $prefix }}', 'ttd_polos_1.png', '{{ asset('images/signatures/ttd_polos_1.png') }}')">
            <span class="check-badge">✓</span>
            <img src="{{ asset('images/signatures/ttd_polos_1.png') }}" alt="TTD Polos">
            <span class="tile-label">TTD Saja (Polos)</span>
        </div>

        {{-- Opsi Tanpa TTD --}}
        <div class="signature-card-tile" data-template="none" onclick="clearSignatureSelection('{{ $prefix }}')">
            <span class="check-badge">✓</span>
            <div style="width: 34px; height: 34px; border-radius: 50%; background: #f1f5f9; color: #64748b; display: flex; align-items: center; justify-content: center; margin: 12px auto 6px;">
                <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/>
                </svg>
            </div>
            <span class="tile-label" style="color: #64748b;">Tanpa TTD</span>
        </div>
    </div>

    {{-- Area Unggah Gambar Kustom (1-Klik, Obsidian Slate) --}}
    <label for="{{ $prefix }}_signature_file" class="signature-upload-zone" id="{{ $prefix }}_upload_zone">
        <input type="file"
               name="signature_file"
               id="{{ $prefix }}_signature_file"
               class="signature-file-hidden"
               accept="image/png,image/jpeg,image/webp"
               onchange="handleSignatureFileUpload('{{ $prefix }}', this)">
        <span class="signature-upload-icon" aria-hidden="true">
            <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/>
            </svg>
        </span>
        <span class="signature-upload-text">
            <strong id="{{ $prefix }}_upload_filename">Unggah berkas gambar kustom</strong>
            <span>Format PNG transparan, JPG, atau WEBP disarankan</span>
        </span>
        <span class="signature-upload-cta">Pilih Berkas</span>
    </label>

    {{-- Live Preview Stage --}}
    <div class="signature-preview-box">
        <div class="signature-preview-stage">
            <img id="{{ $prefix }}_preview_img" src="" alt="Pratinjau" style="display: none;">
            <span id="{{ $prefix }}_preview_empty" style="font-size: 0.725rem; color: #94a3b8; font-style: italic; text-align: center;">
                Belum ada spesimen dipilih
            </span>
        </div>
        <div class="signature-preview-info">
            <div style="font-size: 0.75rem; font-weight: 700; color: #1e293b;" id="{{ $prefix }}_preview_label">
                Belum memilih spesimen
            </div>
            <p style="font-size: 0.7rem; color: #64748b; margin: 0.25rem 0 0;">
                Spesimen ini akan disematkan pada lembar Purchase Order resmi bila akun ini bertindak sebagai Approver/Atasan.
            </p>
        </div>
    </div>
</div>

