@if (Auth::user()?->canCreateMasterSupplier() || Auth::user()?->canEditMasterSupplier())
    <button type="button" class="btn btn-secondary btn-sm" style="margin-top: 0.5rem;"
        onclick="document.getElementById('{{ $pre }}_jenis_box').hidden ^= true">+ Tambah Jenis Supplier</button>

    <div id="{{ $pre }}_jenis_box" hidden style="margin-top: 0.5rem; padding: 0.75rem; border: 1px solid #e2e8f0; border-radius: 8px;"
        onkeydown="if (event.key === 'Enter') { event.preventDefault(); saveJenisSupplier('{{ $pre }}'); }">
        <input type="text" id="{{ $pre }}_jenis_cd" class="form-control" maxlength="50" placeholder="Kode, contoh: KIMIA" style="text-transform: uppercase; margin-bottom: 0.5rem;">
        <input type="text" id="{{ $pre }}_jenis_nm" class="form-control" maxlength="100" placeholder="Nama, contoh: Bahan Kimia" style="margin-bottom: 0.5rem;">
        <button type="button" class="btn btn-primary btn-sm" onclick="saveJenisSupplier('{{ $pre }}')">Simpan Jenis</button>
        <small id="{{ $pre }}_jenis_error" style="color: #dc2626; display: block; margin-top: 0.25rem;"></small>
    </div>
@endif
