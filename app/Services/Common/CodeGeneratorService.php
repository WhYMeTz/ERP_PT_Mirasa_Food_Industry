<?php

namespace App\Services\Common;

use App\Models\MasterData\MstGudang;
use Illuminate\Support\Facades\DB;

class CodeGeneratorService
{
    /**
     * Resolusi kode entitas dokumen secara dinamis dari Master Perusahaan (mst_gudang).
     * Menerima instance MstGudang, gudang_id (int/numeric), atau string lokasi_pabrik/kode entitas.
     */
    public function resolveDocumentEntityCode(string|int|MstGudang|null $entityOrGudang = null): string
    {
        if ($entityOrGudang instanceof MstGudang) {
            if ($entityOrGudang->deleted_st && empty($entityOrGudang->entity_cd) && str_starts_with(strtoupper((string) $entityOrGudang->gudang_cd), 'GDG-')) {
                return 'MFI';
            }
            return MstGudang::resolveEntityFilterCode($entityOrGudang);
        }

        if (is_int($entityOrGudang) || (is_string($entityOrGudang) && ctype_digit(trim($entityOrGudang)))) {
            $gid = (int) $entityOrGudang;
            if ($gid > 0) {
                $gudang = MstGudang::find($gid);
                if ($gudang) {
                    return $this->resolveDocumentEntityCode($gudang);
                }
            }
            return 'MFI';
        }

        $raw = strtoupper(trim((string) $entityOrGudang));
        $clean = preg_replace('/[^A-Z0-9\-]/', '', $raw) ?: '';
        if ($clean === '' || $clean === 'ALL') {
            return 'MFI';
        }

        $matchedGudang = MstGudang::whereRaw('UPPER(TRIM(gudang_cd)) = ?', [$clean])->first();
        if ($matchedGudang) {
            return $this->resolveDocumentEntityCode($matchedGudang);
        }

        return MstGudang::normalizeFilterCode($clean);
    }

    /**
     * Pastikan nomor kandidat selaras dengan kode entitas aktual dokumen (jika format standar {seq}/{TYPE}/{ENT}/{mm}/{yy}).
     * Mengembalikan false bila nomor pratinjau masih memuat kode entitas lain (misal pratinjau awal MFI tetapi disimpan ke CVB).
     */
    public function matchesDocumentEntity(?string $docNo, string $expectedDocType, string|int|MstGudang|null $entityOrGudang = null): bool
    {
        $trimmed = trim((string) $docNo);
        if ($trimmed === '') {
            return false;
        }
        $expectedEnt = $this->resolveDocumentEntityCode($entityOrGudang);
        $pattern = '/^\d+\/' . preg_quote($expectedDocType, '/') . '\/([A-Z0-9\-]+)\/\d{2}\/\d{2}$/i';
        if (preg_match($pattern, $trimmed, $m)) {
            return strtoupper($m[1]) === strtoupper($expectedEnt);
        }
        return true;
    }

    /**
     * Generator generik nomor dokumen korporat berformat {seq:3}/{DOC_TYPE}/{ENTITAS}/{mm}/{yy}
     * dengan urutan bulanan mandiri per entitas dari Master Perusahaan.
     */
    protected function generateCorporateDocNo(
        string $table,
        string $column,
        string $docType,
        ?string $date = null,
        ?string $pkColumn = null,
        ?int $excludeId = null,
        string|int|MstGudang|null $entityOrGudang = null,
        array $legacyLikesAndRegexes = []
    ): string {
        $timestamp = strtotime($date ?: date('Y-m-d')) ?: time();
        $month = date('m', $timestamp);
        $year = date('y', $timestamp);
        $entCode = $this->resolveDocumentEntityCode($entityOrGudang);
        $suffix = "/{$docType}/{$entCode}/{$month}/{$year}";

        $query = DB::table($table)->where(function ($q) use ($column, $suffix, $legacyLikesAndRegexes) {
            $q->where($column, 'LIKE', '%' . $suffix);
            foreach ($legacyLikesAndRegexes as $leg) {
                if (!empty($leg['like'])) {
                    $q->orWhere($column, 'LIKE', $leg['like']);
                }
            }
        });

        if ($pkColumn && $excludeId) {
            $query->where($pkColumn, '!=', $excludeId);
        }

        $existing = $query->pluck($column);
        $maxNumber = 0;
        $primaryRegex = '/^(\d+)\/' . preg_quote($docType, '/') . '\/' . preg_quote($entCode, '/') . '\/' . $month . '\/' . $year . '$/i';

        foreach ($existing as $val) {
            $str = trim((string) $val);
            if (preg_match($primaryRegex, $str, $m)) {
                $maxNumber = max($maxNumber, (int) $m[1]);
                continue;
            }
            foreach ($legacyLikesAndRegexes as $leg) {
                if (!empty($leg['regex']) && preg_match($leg['regex'], $str, $lm)) {
                    $maxNumber = max($maxNumber, (int) $lm[1]);
                }
            }
        }

        do {
            $maxNumber++;
            $generated = str_pad((string) $maxNumber, 3, '0', STR_PAD_LEFT) . $suffix;
            $checkQuery = DB::table($table)->where($column, $generated);
            if ($pkColumn && $excludeId) {
                $checkQuery->where($pkColumn, '!=', $excludeId);
            }
            $exists = $checkQuery->exists();
        } while ($exists);

        return $generated;
    }
    /**
     * Kata-kata umum (legalitas/awalan) yang diabaikan saat membuat singkatan nama.
     */
    protected array $defaultStopwords = [
        'pt', 'cv', 'ud', 'tbk', 'toko', 'pd', 'fa', 'kelompok', 'tani',
        'distributor', 'agen', 'gudang', 'dan', 'yang', 'di', 'ke', 'dari',
        'lantai', 'area', 'pabrik', 'indonesia', 'jaya'
    ];

    /**
     * Generate kode urut otomatis dengan prefix tertentu secara aman.
     *
     * @param string $table Nama tabel target
     * @param string $column Nama kolom kode (misal: supplier_cd, barang_cd)
     * @param string $prefix Awalan kode (misal: SUP-, CUST-, BRG-)
     * @param int $padding Panjang digit angka (default: 4 -> 0001)
     * @return string
     */
    public function generate(string $table, string $column, string $prefix, int $padding = 4): string
    {
        $existingCodes = DB::table($table)
            ->where($column, 'LIKE', $prefix . '%')
            ->pluck($column);

        $maxNumber = 0;
        $prefixLen = strlen($prefix);

        foreach ($existingCodes as $code) {
            $suffix = substr($code, $prefixLen);
            if (preg_match('/^(\d+)/', $suffix, $matches)) {
                $num = (int) $matches[1];
                if ($num > $maxNumber) {
                    $maxNumber = $num;
                }
            }
        }

        do {
            $maxNumber++;
            $generated = $prefix . str_pad((string) $maxNumber, $padding, '0', STR_PAD_LEFT);
            $exists = DB::table($table)->where($column, $generated)->exists();
        } while ($exists);

        return $generated;
    }

    /**
     * Membuat akronim / singkatan huruf depan dari nama entitas secara cerdas.
     * Contoh: "PT Sawit Murni Nusantara" -> "SMN"
     * Contoh: "Distributor Sumber Rezeki" -> "SR"
     */
    public function extractAcronym(string $name, array $customStopwords = []): string
    {
        $stopwords = array_merge($this->defaultStopwords, $customStopwords);

        // Bersihkan karakter khusus kecuali huruf dan angka
        $cleaned = preg_replace('/[^a-zA-Z0-9\s]/', ' ', $name);
        $words = array_values(array_filter(explode(' ', trim($cleaned))));

        if (empty($words)) {
            return '';
        }

        // Filter kata-kata stopword umum (PT, CV, Toko, dll.)
        $filtered = [];
        foreach ($words as $w) {
            if (!in_array(strtolower($w), $stopwords)) {
                $filtered[] = $w;
            }
        }

        // Jika seluruh kata terfilter (misal namanya cuma "PT"), gunakan kata asli
        if (empty($filtered)) {
            $filtered = $words;
        }

        // Jika hanya 1 kata tersisa, ambil 3-4 huruf pertama
        if (count($filtered) === 1) {
            return strtoupper(substr($filtered[0], 0, 4));
        }

        // Ambil huruf depan dari setiap kata (maksimal 4 karakter)
        $acronym = '';
        foreach (array_slice($filtered, 0, 4) as $w) {
            if (!empty($w)) {
                $acronym .= strtoupper($w[0]);
            }
        }

        return $acronym;
    }

    /**
     * Generate kode untuk Master Supplier sesuai standar PT Mirasa Food:
     * - Petani Singkong (Jenis RAW/SKG): SKG-[INISIAL] (contoh: SKG-STR untuk Sutrisno)
     * - Vendor Bahan Penolong (Jenis BP/BUMBU/KEMASAN): SUP-[AKRONIM] (contoh: SUP-SMT untuk PT Smart)
     */
    public function generateSupplierCode(?string $name = null, ?string $jenisSupplierCd = null): string
    {
        $jenisClean = strtoupper(trim((string) $jenisSupplierCd));
        $nameClean = strtoupper(trim((string) $name));

        // 1. Supplier Bahan Baku / Petani Singkong (Prefix: SKG-)
        if (in_array($jenisClean, ['RAW', 'SKG', 'BB']) || (!empty($nameClean) && $this->isPetaniSingkong($nameClean))) {
            return $this->generatePetaniCode($nameClean);
        }

        // 2. Supplier Bahan Penolong / Vendor Perusahaan (Prefix: SUP-)
        return $this->generateVendorCode($nameClean);
    }

    protected function isPetaniSingkong(string $name): bool
    {
        if (str_contains($name, 'PT') || str_contains($name, 'CV') || str_contains($name, 'UD') || str_contains($name, 'TBK')) {
            return false;
        }
        return true;
    }

    protected function generatePetaniCode(string $name): string
    {
        if (empty($name)) {
            return $this->generate('mst_supplier', 'supplier_cd', 'SKG-', 3);
        }

        $words = array_values(array_filter(explode(' ', preg_replace('/[^A-Z0-9\s]/', '', $name))));
        $firstWord = $words[0] ?? $name;

        if (strlen($firstWord) <= 4) {
            $code = $firstWord;
        } else {
            $firstChar = substr($firstWord, 0, 1);
            $rest = substr($firstWord, 1);
            $consonants = preg_replace('/[AEIOU]/', '', $rest);
            $code = substr($firstChar . $consonants, 0, 4);
            if (strlen($code) < 3) {
                $code = substr($firstWord, 0, 3);
            }
        }

        $candidate = 'SKG-' . $code;
        if (!$this->supplierCodeExists($candidate)) {
            return $candidate;
        }

        return $this->ensureUniqueSupplierCode('SKG-', $code);
    }

    protected function generateVendorCode(string $name): string
    {
        if (empty($name)) {
            return $this->generate('mst_supplier', 'supplier_cd', 'SUP-', 4);
        }

        $acronym = $this->extractAcronym($name);
        if (empty($acronym)) {
            $words = array_values(array_filter(explode(' ', preg_replace('/[^A-Z0-9\s]/', '', $name))));
            $acronym = substr($words[0] ?? 'VND', 0, 4);
        }

        $candidate = 'SUP-' . $acronym;
        if (!$this->supplierCodeExists($candidate)) {
            return $candidate;
        }

        return $this->ensureUniqueSupplierCode('SUP-', $acronym);
    }

    /**
     * Pastikan singkatan kode supplier unik di mst_supplier (case-insensitive).
     * Jika singkatan sudah dipakai supplier lain, beri pembeda angka (misal: SUP-RAS2, SUP-RAS3).
     */
    protected function ensureUniqueSupplierCode(string $prefix, string $baseCode): string
    {
        $cleanBase = preg_replace('/[^A-Z0-9]/', '', strtoupper($baseCode)) ?: 'SUP';
        $candidate = $prefix . $cleanBase;

        if (!$this->supplierCodeExists($candidate)) {
            return $candidate;
        }

        $suffix = 2;
        do {
            $trimmedBase = substr($cleanBase, 0, max(2, 5 - strlen((string) $suffix)));
            $candidate = $prefix . $trimmedBase . $suffix;
            $suffix++;
        } while ($this->supplierCodeExists($candidate) && $suffix < 1000);

        return $candidate;
    }

    protected function supplierCodeExists(string $code): bool
    {
        $normalized = strtolower(trim($code));
        if (DB::table('mst_supplier')
            ->whereRaw('LOWER(TRIM(supplier_cd)) = ?', [$normalized])
            ->exists()) {
            return true;
        }

        // Cek juga apakah singkatan batch-nya (mis. "RAS" dari "SUP-RAS") sudah dipakai supplier aktif lain
        // (termasuk supplier lama yang kodenya masih angka seperti SUP-01 / SKG-RAS).
        $targetBatchCode = $this->extractBatchSupplierCode(null, $code, null);
        if ($targetBatchCode === '' || $targetBatchCode === 'NONSUP') {
            return false;
        }

        $activeSuppliers = DB::table('mst_supplier')
            ->where('deleted_st', false)
            ->select(['supplier_id', 'supplier_cd', 'supplier_nm'])
            ->get();

        foreach ($activeSuppliers as $sup) {
            $usedBatchCode = $this->extractBatchSupplierCode(
                (int) $sup->supplier_id,
                $sup->supplier_cd,
                $sup->supplier_nm
            );
            if (strtoupper($usedBatchCode) === strtoupper($targetBatchCode)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Generate kode urut standar ERP untuk Master Customer:
     * Format tetap: "CUST-0001", "CUST-0002", dst. (stabil meski nama/klasifikasi berubah).
     */
    public function generateCustomerCode(?string $name = null): string
    {
        return $this->generate('mst_customer', 'customer_cd', 'CUST-', 4);
    }

    /**
     * Generate kode untuk Master Gudang:
     * - Jika ada $name: format "GDG-{AKRONIM}-01" (contoh: GDG-BB-01)
     * - Jika ada $tipeGudang: format "GDG-{TIPE}-01"
     * - Default: format "GDG-001"
     */
    public function generateGudangCode(?string $tipeGudang = null, ?string $name = null): string
    {
        if (!empty($name)) {
            $acronym = $this->extractAcronym($name, ['gudang']);
            if (!empty($acronym)) {
                return $this->generate('mst_gudang', 'gudang_cd', 'GDG-' . $acronym . '-', 2);
            }
        }

        if (!empty($tipeGudang)) {
            $prefix = 'GDG-' . strtoupper($tipeGudang) . '-';
            return $this->generate('mst_gudang', 'gudang_cd', $prefix, 2);
        }

        return $this->generate('mst_gudang', 'gudang_cd', 'GDG-', 3);
    }

    /**
     * Generate kode untuk Master Barang sesuai rumpun dan standar PT Mirasa Food:
     * - Bahan Penolong (BP):
     *   * Bumbu (nama mengandung BUMBU): B[inisial]00G-BP{max+1} (contoh: BJB00G-BP6)
     *   * Karton (nama mengandung KARTON): K[inisial]00G-BP{max+1} (contoh: KEB00G-BP10)
     *   * Lakban (nama mengandung LAKBAN): L[inisial]00G-BP{max+1} (contoh: LKB00G-BP4)
     *   * Plastik (nama mengandung PLASTIK): P[inisial]00G-BP{max+1} (contoh: PKT00G-BP5)
     *   * Roll (nama mengandung ROLL): R[inisial]00G-BP{max+1}
     *   * Minyak (nama mengandung MINYAK): M[inisial]00G-BP{max+1}
     *   * Sarung Tangan: ST[inisial]00G-BP{max+1}
     * - Bahan Baku (BB):
     *   * BB-[INISIAL][001] (contoh: BB-SK003, BB-UU007)
     * - WIP:
     *   * WIP-[AKRONIM] (contoh: WIP-KSS)
     * - Finish Good (FG):
     *   * FG-[AKRONIM][001] (contoh: FG-JB006)
     */
    public function generateBarangCode(?string $jenisCd = null, ?string $name = null): string
    {
        $jenisClean = strtoupper(trim((string) $jenisCd));
        $nameClean = strtoupper(trim((string) $name));

        // 1. Rumpun Bahan Penolong (BP, PACK, SUPP, atau jika nama barang mengindikasikan bahan penolong)
        if (in_array($jenisClean, ['BP', 'PACK', 'SUPP']) || (!empty($nameClean) && $this->isBahanPenolongName($nameClean))) {
            return $this->generateBahanPenolongCode($nameClean);
        }

        // 2. Rumpun Bahan Baku (BB atau RAW)
        if (in_array($jenisClean, ['BB', 'RAW']) || (!empty($nameClean) && $this->isBahanBakuName($nameClean))) {
            return $this->generateBahanBakuCode($nameClean);
        }

        // 3. Rumpun WIP (Work In Process)
        if ($jenisClean === 'WIP') {
            return $this->generateWipCode($nameClean);
        }

        // 4. Rumpun Finish Good (FG)
        if ($jenisClean === 'FG') {
            return $this->generateFgCode($nameClean);
        }

        // Fallback default jika nama kosong
        if (!empty($jenisClean)) {
            $prefix = 'BRG-' . $jenisClean . '-';
            return $this->generate('mst_barang', 'barang_cd', $prefix, 4);
        }

        return $this->generate('mst_barang', 'barang_cd', 'BRG-', 4);
    }

    protected function isBahanPenolongName(string $name): bool
    {
        $keywords = ['BUMBU', 'KARTON', 'LAKBAN', 'PLASTIK', 'ROLL', 'MINYAK', 'SARUNG TANGAN', 'RAFIA', 'PERENYAH'];
        foreach ($keywords as $k) {
            if (str_contains($name, $k)) return true;
        }
        return false;
    }

    protected function isBahanBakuName(string $name): bool
    {
        $keywords = ['SINGKONG', 'UBI', 'OPAK', 'PUYUR'];
        foreach ($keywords as $k) {
            if (str_contains($name, $k)) return true;
        }
        return false;
    }

    protected function generateBahanPenolongCode(string $name): string
    {
        $firstLetter = 'B';
        $prefixPattern = '%00G-BP%';

        if (str_contains($name, 'BUMBU')) {
            $firstLetter = 'B';
            $prefixPattern = 'B%00G-BP%';
        } elseif (str_contains($name, 'KARTON')) {
            $firstLetter = 'K';
            $prefixPattern = 'K%00G-BP%';
        } elseif (str_contains($name, 'LAKBAN')) {
            $firstLetter = 'L';
            $prefixPattern = 'L%00G-BP%';
        } elseif (str_contains($name, 'PLASTIK')) {
            $firstLetter = 'P';
            $prefixPattern = 'P%00G-BP%';
        } elseif (str_contains($name, 'ROLL')) {
            $firstLetter = 'R';
            $prefixPattern = 'R%00G-BP%';
        } elseif (str_contains($name, 'MINYAK')) {
            $firstLetter = 'M';
            $prefixPattern = 'M%00G-BP%';
        } elseif (str_contains($name, 'SARUNG TANGAN')) {
            $firstLetter = 'ST';
            $prefixPattern = 'ST%00G-BP%';
        } elseif (str_contains($name, 'RAFIA')) {
            $firstLetter = 'TR';
            $prefixPattern = 'TR%00G-BP%';
        } elseif (str_contains($name, 'PERENYAH')) {
            $firstLetter = 'PR';
            $prefixPattern = 'PR%00G-BP%';
        }

        // Buat 3 huruf depan inisial (contoh: BUMBU JAGUNG BAKAR -> BJB)
        $words = array_values(array_filter(explode(' ', preg_replace('/[^A-Z0-9\s]/', '', $name))));
        $initial = '';
        if (count($words) >= 3) {
            $initial = substr($words[0], 0, 1) . substr($words[1], 0, 1) . substr($words[2], 0, 1);
        } elseif (count($words) === 2) {
            $initial = substr($words[0], 0, 1) . substr($words[1], 0, 2);
        } elseif (count($words) === 1 && !empty($words[0])) {
            $initial = substr($words[0], 0, 3);
        } else {
            $initial = $firstLetter . 'XX';
        }

        // Pastikan huruf pertama cocok dengan rumpun jika bukan multi-huruf (seperti ST)
        if (strlen($firstLetter) === 1 && !str_starts_with($initial, $firstLetter)) {
            $initial = $firstLetter . substr($initial, 1);
        }

        // Cari nomor urut BP terakhir untuk rumpun ini
        $existingCodes = DB::table('mst_barang')
            ->where('barang_cd', 'LIKE', $prefixPattern)
            ->pluck('barang_cd');

        $maxNumber = 0;
        foreach ($existingCodes as $cd) {
            if (preg_match('/-BP(\d+)$/i', $cd, $matches)) {
                $num = (int) $matches[1];
                if ($num > $maxNumber) {
                    $maxNumber = $num;
                }
            }
        }

        do {
            $maxNumber++;
            $candidate = $initial . '00G-BP' . $maxNumber;
            $exists = DB::table('mst_barang')->where('barang_cd', $candidate)->exists();
        } while ($exists);

        return $candidate;
    }

    protected function generateBahanBakuCode(string $name): string
    {
        $sub = 'SK';
        if (str_contains($name, 'SINGKONG')) {
            $sub = 'SK';
        } elseif (str_contains($name, 'OPAK')) {
            $sub = 'OP';
        } elseif (str_contains($name, 'PUYUR')) {
            $sub = 'PY';
        } elseif (str_contains($name, 'UBI UNGU')) {
            $sub = 'UU';
        } elseif (str_contains($name, 'UBI')) {
            $sub = 'UB';
        } else {
            $words = array_values(array_filter(explode(' ', preg_replace('/[^A-Z0-9\s]/', '', $name))));
            $sub = count($words) >= 2 ? substr($words[0], 0, 1) . substr($words[1], 0, 1) : (substr($name, 0, 2) ?: 'BB');
        }

        $prefix = 'BB-' . $sub;
        return $this->generate('mst_barang', 'barang_cd', $prefix, 3);
    }

    protected function generateWipCode(string $name): string
    {
        $words = array_values(array_filter(explode(' ', preg_replace('/[^A-Z0-9\s]/', '', $name))));
        $acronym = '';
        if (count($words) >= 3) {
            $acronym = substr($words[0], 0, 1) . substr($words[1], 0, 1) . substr($words[2], 0, 1);
        } elseif (count($words) === 2) {
            $acronym = substr($words[0], 0, 1) . substr($words[1], 0, 2);
        } elseif (count($words) === 1 && !empty($words[0])) {
            $acronym = substr($words[0], 0, 3);
        } else {
            $acronym = 'WIP';
        }

        $candidate = 'WIP-' . $acronym;
        $exists = DB::table('mst_barang')->where('barang_cd', $candidate)->exists();
        if (!$exists) {
            return $candidate;
        }

        return $this->generate('mst_barang', 'barang_cd', 'WIP-' . $acronym . '-', 2);
    }

    protected function generateFgCode(string $name): string
    {
        $words = array_values(array_filter(explode(' ', preg_replace('/[^A-Z0-9\s]/', '', $name))));
        $acronym = '';
        if (count($words) >= 2) {
            $acronym = substr($words[0], 0, 1) . substr($words[1], 0, 1);
        } elseif (count($words) === 1 && !empty($words[0])) {
            $acronym = substr($words[0], 0, 2);
        } else {
            $acronym = 'FG';
        }

        $prefix = 'FG-' . $acronym;
        return $this->generate('mst_barang', 'barang_cd', $prefix, 3);
    }

    /**
     * Generate Nomor Purchase Order sesuai standar resmi PT Mirasa Food Industry:
     * Format: [NOMOR_URUT]/PO/MFI/[BULAN]/[TAHUN]
     * Contoh: 001/PO/MFI/10/26 atau 144/PO/MFI/10/26
     * Reset nomor urut otomatis per bulan dan tahun, dengan padding 3 digit (atau dinamis jika > 999).
     *
     * @param string|null $date Tanggal PO (opsional, default: hari ini)
     * @param int|null $excludePoId ID PO yang dikecualikan (berguna saat edit dokumen)
     * @return string
     */
    public function generatePoNo(?string $date = null, ?int $excludePoId = null, string|int|MstGudang|null $entity = null): string
    {
        return $this->generateCorporateDocNo('dat_po_hdr', 'po_no', 'PO', $date, 'po_id', $excludePoId, $entity);
    }

    /**
     * Generate Nomor Penerimaan Barang Resmi (Goods Receipt Note) (format: {seq}/GRN/{ENT}/{month}/{year})
     */
    public function generateTerimaNo(?string $date = null, ?int $excludeTerimaId = null, string|int|MstGudang|null $entity = null): string
    {
        return $this->generateCorporateDocNo('dat_terima_hdr', 'terima_no', 'GRN', $date, 'terima_id', $excludeTerimaId, $entity);
    }

    /**
     * Mengekstrak inisial akronim barang sesuai standar Excel PT Mirasa Food:
     * Contoh:
     * - "MINYAK SAWIT"  -> "MS"
     * - "MINYAK KELAPA" -> "MK"
     * - "PERENYAH"      -> "PR"
     * - "PLASTIK HD"    -> "HD"
     * - "LAKBAN KECIL"  -> "LK"
     * - "LAKBAN SEDANG" -> "LS"
     * - "SINGKONG"      -> "SK"
     * - "UBI UNGU"      -> "UU"
     */
    public function extractBarangAcronym(?string $name = null, ?string $code = null): string
    {
        $nameUpper = strtoupper(trim((string) $name));
        $codeUpper = strtoupper(trim((string) $code));

        // 1. Kamus Khusus untuk Komoditas Utama PT Mirasa
        $dictionary = [
            'MINYAK SAWIT'  => 'MS',
            'MINYAK KELAPA' => 'MK',
            'PERENYAH'      => 'PR',
            'PLASTIK HD'    => 'HD',
            'LAKBAN KECIL'  => 'LK',
            'LAKBAN SEDANG' => 'LS',
            'LAKBAN BESAR'  => 'LB',
            'SINGKONG'      => 'SK',
            'UBI UNGU'      => 'UU',
            'UBI'           => 'UB',
            'OPAK'          => 'OP',
            'PUYUR'         => 'PY',
        ];

        foreach ($dictionary as $key => $acronym) {
            if (str_contains($nameUpper, $key)) {
                return $acronym;
            }
        }

        // 2. Jika kode barang Bahan Baku berformat "BB-SK001", ambil inisial setelah "BB-" (misal: "SK", "UB", "OP")
        if (preg_match('/^BB-([A-Z]{2,4})\d/i', $codeUpper, $matches)) {
            return $matches[1];
        }

        // 3. Jika kode barang berformat seperti "BCS00G-BP2", ambil huruf sebelum angka (bisa 2 atau 3 karakter seperti "BCS", "BCL", "BBL")
        if (!str_starts_with($codeUpper, 'BRG-') && preg_match('/^([A-Z]{2,4})\d/i', $codeUpper, $matches)) {
            return $matches[1];
        }

        // 4. Jika nama memiliki 3 kata atau lebih (misal: Bumbu Chilli Seas), ambil huruf pertama dari 3 kata (misal: "BCS")
        if (!empty($nameUpper)) {
            $words = array_values(array_filter(explode(' ', preg_replace('/[^A-Z0-9\s]/', '', $nameUpper))));
            if (count($words) >= 3) {
                return substr($words[0], 0, 1) . substr($words[1], 0, 1) . substr($words[2], 0, 1);
            } elseif (count($words) === 2) {
                return substr($words[0], 0, 1) . substr($words[1], 0, 1);
            } elseif (count($words) === 1) {
                $w = $words[0];
                return strlen($w) >= 3 ? substr($w, 0, 3) : (strlen($w) >= 2 ? substr($w, 0, 2) : $w);
            }
        }

        // 5. Fallback dari kode barang
        if (!empty($codeUpper)) {
            $clean = preg_replace('/[^A-Z]/', '', str_replace('BRG-', '', $codeUpper));
            if (strlen($clean) >= 3) {
                return substr($clean, 0, 3);
            } elseif (strlen($clean) >= 2) {
                return substr($clean, 0, 2);
            }
        }

        return 'BRG';
    }

    /**
     * Ekstrak inisial barang untuk penomoran batch:
     * - Huruf awal tiap kata dari barang_nm (jika 1 kata, ambil hingga 3 huruf pertama)
     * - Hanya karakter A-Z0-9
     * Contoh: "Bumbu Chili Lemon" -> "BCL", "Gula" -> "GUL"
     */
    public function extractBatchBarangInitials(?string $barangNm = null, ?string $fallbackCode = null): string
    {
        $nameClean = strtoupper(trim((string) $barangNm));
        $nameNormalized = preg_replace('/[^A-Z0-9\s]/', ' ', $nameClean);
        $words = preg_split('/\s+/', trim((string) $nameNormalized), -1, PREG_SPLIT_NO_EMPTY);

        if (!empty($words)) {
            if (count($words) === 1) {
                $initials = substr($words[0], 0, 3);
            } else {
                $initials = '';
                foreach ($words as $word) {
                    $initials .= substr($word, 0, 1);
                }
            }

            $initials = preg_replace('/[^A-Z0-9]/', '', $initials);
            if ($initials !== '') {
                return $initials;
            }
        }

        $codeClean = preg_replace('/[^A-Z0-9]/', '', strtoupper(trim((string) $fallbackCode)));
        if ($codeClean !== '') {
            return substr($codeClean, 0, 3);
        }

        return 'BRG';
    }

    /**
     * Ekstrak singkatan supplier dari supplier_cd dan/atau supplier_nm (MstSupplier):
     * - Jika segmen setelah '-' mengandung huruf (SUP-FDX -> FDX, SKG-ALD -> ALD, SUP-TRIEVA -> TRIEV), gunakan segmen tsb (max 5 char).
     * - Jika segmen setelah '-' hanya angka (mis. SUP-01) atau supplier_cd kosong, ambil inisial nama supplier ($supplierNm)
     *   dengan mengabaikan prefiks badan usaha (PT, CV, UD, FA, PD, TBK), contoh: "CV Rempah Alami Sejahtera" -> "RAS".
     * - Fallback jika tanpa nama & kode: SUP01 / NONSUP.
     */
    public function extractBatchSupplierCode(?int $supplierId = null, ?string $supplierCd = null, ?string $supplierNm = null): string
    {
        $code = trim((string) $supplierCd);
        $name = trim((string) $supplierNm);

        if ($supplierId !== null && $supplierId > 0 && ($code === '' || $name === '')) {
            $sup = DB::table('mst_supplier')
                ->where('supplier_id', $supplierId)
                ->select(['supplier_cd', 'supplier_nm'])
                ->first();
            if ($sup) {
                if ($code === '') {
                    $code = trim((string) $sup->supplier_cd);
                }
                if ($name === '') {
                    $name = trim((string) $sup->supplier_nm);
                }
            }
        }

        if ($code !== '') {
            $upper = strtoupper($code);
            $lastDash = strrpos($upper, '-');
            $segment = $lastDash !== false ? substr($upper, $lastDash + 1) : $upper;
            $cleanedSegment = preg_replace('/[^A-Z0-9]/', '', $segment);

            if ($cleanedSegment !== '' && preg_match('/[A-Z]/', $cleanedSegment)) {
                return substr($cleanedSegment, 0, 5);
            }
        }

        if ($name !== '') {
            $cleanName = preg_replace('/[^A-Za-z\s]/', ' ', $name);
            $words = array_values(array_filter(explode(' ', trim((string) $cleanName))));
            $entityPrefixes = ['PT', 'CV', 'UD', 'FA', 'PD', 'TBK'];
            $filtered = [];

            foreach ($words as $w) {
                $wUpper = strtoupper($w);
                if (!in_array($wUpper, $entityPrefixes, true)) {
                    $filtered[] = $wUpper;
                }
            }

            if (empty($filtered) && !empty($words)) {
                $filtered = array_map('strtoupper', $words);
            }

            if (!empty($filtered)) {
                if (count($filtered) === 1) {
                    $initials = substr($filtered[0], 0, 5);
                } else {
                    $initials = '';
                    foreach (array_slice($filtered, 0, 5) as $w) {
                        $initials .= $w[0];
                    }
                    if (strlen($initials) < 3) {
                        $initials = substr($filtered[0], 0, 2) . substr($filtered[1], 0, 1);
                        if (strlen($initials) < 3 && strlen($filtered[1]) >= 2) {
                            $initials = substr($filtered[0], 0, 1) . substr($filtered[1], 0, 2);
                        }
                    }
                }

                $initials = preg_replace('/[^A-Z]/', '', $initials);
                if ($initials !== '') {
                    return substr($initials, 0, 5);
                }
            }
        }

        if ($code !== '') {
            $fallback = substr(preg_replace('/[^A-Z0-9]/', '', strtoupper($code)), 0, 5);
            if ($fallback !== '') {
                return $fallback;
            }
        }

        return 'NONSUP';
    }

    /**
     * Generate Nomor Batch Otomatis sesuai standar PT Mirasa Food:
     * Format: {INISIAL_BARANG}-{DDMMYY}-{SINGKATAN_SUPPLIER}-{SEQ:2}
     * Contoh: BCL-301226-FDX-01
     *
     * Fitur Utama:
     * 1. Nomor urut (-01, -02, dst) reset PER TAHUN per kombinasi {INISIAL_BARANG} + {YY} + {SINGKATAN_SUPPLIER}.
     * 2. Memeriksa dat_stok_batch, dat_terima_dtl, dat_qc_inbound_hdr, serta $excludeBatches.
     */
    public function generateBatchNo(
        ?string $prefixKey = null,
        ?string $date = null,
        ?string $barangNm = null,
        array $excludeBatches = [],
        ?int $supplierId = null,
        ?string $supplierCd = null,
        ?string $supplierNm = null
    ): string {
        $inisial = $this->extractBatchBarangInitials($barangNm, $prefixKey);
        $timestamp = strtotime($date ?: date('Y-m-d')) ?: time();
        $dateFormatted = date('dmy', $timestamp);
        $yy = date('y', $timestamp);
        $supCode = $this->extractBatchSupplierCode($supplierId, $supplierCd, $supplierNm);

        $likePattern = "{$inisial}-%{$yy}-{$supCode}-%";
        $regex = '/^' . preg_quote($inisial, '/') . '-[0-9]{4}' . preg_quote($yy, '/') . '-' . preg_quote($supCode, '/') . '-([0-9]+)$/i';

        $existingCodesDtl = DB::table('dat_terima_dtl')
            ->where('batch_no', 'LIKE', $likePattern)
            ->pluck('batch_no')
            ->toArray();

        $existingCodesStok = DB::table('dat_stok_batch')
            ->where('batch_no', 'LIKE', $likePattern)
            ->pluck('batch_no')
            ->toArray();

        $existingCodesQc = DB::table('dat_qc_inbound_hdr')
            ->where('batch_no', 'LIKE', $likePattern)
            ->pluck('batch_no')
            ->toArray();

        $normalizedExclude = array_values(array_filter(array_map(
            fn ($b) => strtoupper(trim((string) $b)),
            $excludeBatches
        )));

        $allCandidates = array_unique(array_merge(
            $existingCodesDtl,
            $existingCodesStok,
            $existingCodesQc,
            $normalizedExclude
        ));

        $maxNumber = 0;
        foreach ($allCandidates as $code) {
            $trimmed = trim((string) $code);
            if (preg_match($regex, $trimmed, $matches)) {
                $num = (int) $matches[1];
                if ($num > $maxNumber) {
                    $maxNumber = $num;
                }
            }
        }

        $prefix = "{$inisial}-{$dateFormatted}-{$supCode}-";
        do {
            $maxNumber++;
            $generated = $prefix . str_pad((string) $maxNumber, 2, '0', STR_PAD_LEFT);
            $existsInDtl = DB::table('dat_terima_dtl')->where('batch_no', $generated)->exists();
            $existsInStok = DB::table('dat_stok_batch')->where('batch_no', $generated)->exists();
            $existsInQc = DB::table('dat_qc_inbound_hdr')->where('batch_no', $generated)->exists();
            $existsInExclude = in_array(strtoupper($generated), $normalizedExclude, true);
        } while ($existsInDtl || $existsInStok || $existsInQc || $existsInExclude);

        return $generated;
    }

    /**
     * Generate Nomor Bukti Permintaan & Pengeluaran Barang (BPPB) / Pemakaian Bahan Resmi
     * Sesuai standar enterprise PT Mirasa Food Industry:
     * Format: [NOMOR_URUT]/BPPB/MFI/[BULAN]/[TAHUN]
     * Contoh: 001/BPPB/MFI/11/26 atau 015/BPPB/MFI/11/26
     * Reset nomor urut otomatis per bulan dan tahun, dengan padding 3 digit (atau dinamis jika > 999).
     *
     * @param string|null $date Tanggal Pemakaian (opsional, default: hari ini)
     * @param int|null $excludePakaiId ID Pemakaian yang dikecualikan (berguna saat edit dokumen)
     * @return string
     */
    public function generatePakaiNo(?string $date = null, ?int $excludePakaiId = null, string|int|MstGudang|null $lokasiPabrik = null): string
    {
        return $this->generateCorporateDocNo('dat_pakai_hdr', 'pakai_no', 'BPPB', $date, 'pakai_id', $excludePakaiId, $lokasiPabrik);
    }

    /**
     * Generate Nomor Batch Produksi Standar untuk Modul Hasil Produksi (format: PRD-YYYYMMDD-01)
     */
    public function generateBatchProduksiNo(?string $date = null): string
    {
        $dateFormatted = date('Ymd', strtotime($date ?? date('Y-m-d')));
        $prefix = 'PRD-' . $dateFormatted . '-';
        return $this->generate('dat_produksi_hdr', 'batch_wip_no', $prefix, 2);
    }

    /**
     * Generate Nomor Dokumen Hasil Produksi Standar (format: {seq:3}/PRD/{ENT}/{month}/{year})
     */
    public function generateProduksiNo(?string $date = null, ?int $excludeProduksiId = null, string|int|MstGudang|null $lokasiPabrik = 'MFI'): string
    {
        $timestamp = strtotime($date ?: date('Y-m-d')) ?: time();
        $month = date('m', $timestamp);
        $year = date('y', $timestamp);
        $entCode = $this->resolveDocumentEntityCode($lokasiPabrik);

        $legacy = [];
        if ($entCode === 'BMB') {
            $legacy[] = [
                'like'  => "%/PRD-T/MFI/{$month}/{$year}",
                'regex' => '/^(\d+)\/PRD-T\/MFI\/' . $month . '\/' . $year . '$/i',
            ];
        } elseif ($entCode === 'MFI') {
            $legacy[] = [
                'like'  => "%/PRD-B/MFI/{$month}/{$year}",
                'regex' => '/^(\d+)\/PRD-B\/MFI\/' . $month . '\/' . $year . '$/i',
            ];
        }

        return $this->generateCorporateDocNo('dat_produksi_hdr', 'produksi_no', 'PRD', $date, 'produksi_id', $excludeProduksiId, $entCode, $legacy);
    }

    /**
     * Generate Nomor Dokumen Pengemasan Barang Jadi (Packaging): {seq:3}/PCK/{ENT}/{month}/{year}
     */
    public function generatePackagingNo(?string $date = null, ?int $excludePackId = null, string|int|MstGudang|null $entity = null): string
    {
        return $this->generateCorporateDocNo('dat_packaging_hdr', 'pack_no', 'PCK', $date, 'pack_id', $excludePackId, $entity);
    }

    /**
     * Alias untuk generateProduksiNo
     */
    public function generateKodeProduksi(?string $date = null, string|int|MstGudang|null $lokasiPabrik = 'BARAT'): string
    {
        return $this->generateProduksiNo($date, null, $lokasiPabrik);
    }

    /**
     * Generate Nomor Batch WIP Hasil Produksi (format: WIP-DDMMYY-01 atau WIP-[VARIAN]-DDMMYY-01)
     */
    public function generateWipBatchNo(?string $varian = null, ?string $date = null): string
    {
        $dateFormatted = date('dmy', strtotime($date ?? date('Y-m-d')));
        $prefix = !empty($varian) ? "WIP-{$varian}-{$dateFormatted}-" : "WIP-{$dateFormatted}-";
        return $this->generate('dat_produksi_hdr', 'batch_wip_no', $prefix, 2);
    }

    /**
     * Generate Nomor Dokumen Retur Pembelian ke Supplier sesuai standar resmi PT Mirasa Food Industry:
     * Format: {seq:3}/RET/MFI/{mm}/{yy}
     * Contoh: 001/RET/MFI/12/26
     * Reset nomor urut ke 001 setiap awal bulan baru berdasarkan tanggal dokumen.
     */
    public function generateReturNo(?string $date = null, ?int $excludeReturId = null, string|int|MstGudang|null $entity = null): string
    {
        return $this->generateCorporateDocNo('dat_retur_hdr', 'retur_no', 'RET', $date, 'retur_id', $excludeReturId, $entity);
    }

    /**
     * Generate Nomor Dokumen Inspeksi QC Masuk (format: {seq:3}/QC/{ENT}/{mm}/{yy})
     */
    public function generateQcNo(?string $date = null, ?int $excludeQcId = null, string|int|MstGudang|null $entity = null): string
    {
        return $this->generateCorporateDocNo('dat_qc_inbound_hdr', 'qc_no', 'QC', $date, 'qc_id', $excludeQcId, $entity);
    }

    /**
     * Generate Nomor Dokumen PO Penjualan / Sales Order Resmi (format: {seq:3}/SO/{ENT}/{mm}/{yy})
     */
    public function generateSoNo(?string $date = null, ?int $excludeSoId = null, string|int|MstGudang|null $entity = null): string
    {
        return $this->generateCorporateDocNo('dat_so_hdr', 'so_no', 'SO', $date, 'so_id', $excludeSoId, $entity);
    }

    /**
     * Generate Nomor Dokumen Penjualan Langsung / Tunai Resmi (format: {seq:3}/PJL/{ENT}/{mm}/{yy})
     */
    public function generateDirectSaleNo(?string $date = null, ?int $excludeSoId = null, string|int|MstGudang|null $entity = null): string
    {
        return $this->generateCorporateDocNo('dat_so_hdr', 'so_no', 'PJL', $date, 'so_id', $excludeSoId, $entity);
    }

    /**
     * Generate Nomor Transaksi Penjualan Bahan Penolong & Bumbu (format: {seq:3}/JBP/{ENT}/{mm}/{yy})
     */
    public function generatePenjualanBahanPenolongNo(?string $date = null, ?int $excludeSoId = null, string|int|MstGudang|null $entity = null): string
    {
        return $this->generateCorporateDocNo('dat_so_hdr', 'so_no', 'JBP', $date, 'so_id', $excludeSoId, $entity);
    }

    /**
     * Generate Nomor Faktur / Invoice Penjualan (format: INV-YYYYMM-0001)
     */
    public function generateFakturNo(?string $date = null): string
    {
        $prefix = 'INV-' . date('Ym', strtotime($date ?? date('Y-m-d'))) . '-';
        return $this->generate('dat_so_hdr', 'faktur_no', $prefix, 4);
    }

    /**
     * Generate Nomor Faktur Standar MFI / IFM (format: XX/MFI/MM/YY atau XX/MFI-CKL/MM/YY)
     * Contoh: 01/MFI/09/26 (Semarang) atau 01/MFI-CKL/09/26 (Cikokol Tangerang)
     * Reset ke urutan 01 pada setiap awal bulan baru secara otomatis per plant/kode.
     */
    public function generateFakturMfiNo(?string $date = null, string|int|MstGudang|null $plantCode = 'MFI'): string
    {
        if (is_string($plantCode)) {
            $raw = strtoupper(trim($plantCode));
            if ($raw === 'CKL' || $raw === 'MFI_CKL' || str_contains($raw, 'CKL')) {
                $resolvedPlant = 'MFI-CKL';
            } else {
                $resolvedPlant = $this->resolveDocumentEntityCode($plantCode);
            }
        } else {
            $resolvedPlant = $this->resolveDocumentEntityCode($plantCode);
        }

        $timestamp = strtotime($date ?? date('Y-m-d'));
        $month = date('m', $timestamp);
        $year = date('y', $timestamp);
        $suffix = "/{$resolvedPlant}/{$month}/{$year}";

        $existing = DB::table('dat_so_hdr')
            ->where('faktur_no', 'LIKE', '%' . $suffix)
            ->pluck('faktur_no');

        $maxNumber = 0;
        $regex = '/^(\d+)\/' . preg_quote($resolvedPlant, '/') . '\/' . $month . '\/' . $year . '$/i';
        foreach ($existing as $fNo) {
            if (preg_match($regex, trim($fNo), $matches)) {
                $num = (int) $matches[1];
                if ($num > $maxNumber) {
                    $maxNumber = $num;
                }
            }
        }

        $nextNumber = $maxNumber + 1;
        return str_pad((string) $nextNumber, 2, '0', STR_PAD_LEFT) . $suffix;
    }

    /**
     * Generate Nomor Faktur Penjualan Manual (Toko / Sales):
     * - Ber-PPN: format XX/PM.A/MM/YY (contoh: 01/PM.A/10/26)
     * - Non-PPN: format XX/PM.B/MM/YY (contoh: 01/PM.B/10/26)
     * Reset ke urutan 01 pada setiap awal bulan baru secara otomatis per jenis (PM.A / PM.B).
     */
    public function generateFakturManualNo(?string $date = null, bool $isPpn = false): string
    {
        $code = $isPpn ? 'PM.A' : 'PM.B';
        $timestamp = strtotime($date ?? date('Y-m-d'));
        $month = date('m', $timestamp);
        $year = date('y', $timestamp);
        $suffix = "/{$code}/{$month}/{$year}";

        $existing = DB::table('dat_so_hdr')
            ->where('faktur_no', 'LIKE', '%' . $suffix)
            ->pluck('faktur_no');

        $maxNumber = 0;
        $regex = '/^(\d+)\/' . preg_quote($code, '/') . '\/' . $month . '\/' . $year . '$/';
        foreach ($existing as $fNo) {
            if (preg_match($regex, trim($fNo), $matches)) {
                $num = (int) $matches[1];
                if ($num > $maxNumber) {
                    $maxNumber = $num;
                }
            }
        }

        $nextNumber = $maxNumber + 1;
        return str_pad((string) $nextNumber, 2, '0', STR_PAD_LEFT) . $suffix;
    }

    /**
     * Generate Nomor Faktur Penjualan Modern Trade (Indomaret / Alfamart / Alfamidi):
     * Format: MFI + YYMM + XXX (3 digit nomor urut, reset bulanan)
     * Contoh: MFI2610001 (atau MFI261001)
     */
    public function generateFakturModernTradeNo(?string $date = null, string|int|MstGudang|null $entity = null): string
    {
        $timestamp = strtotime($date ?? date('Y-m-d'));
        $ym = date('ym', $timestamp);
        $entCode = $this->resolveDocumentEntityCode($entity);
        $prefix = "{$entCode}{$ym}";

        $existing = DB::table('dat_so_hdr')
            ->where('faktur_no', 'LIKE', $prefix . '%')
            ->pluck('faktur_no');

        $maxNumber = 0;
        $regex = '/^' . preg_quote($prefix, '/') . '(\d+)$/';
        foreach ($existing as $fNo) {
            if (preg_match($regex, trim($fNo), $matches)) {
                $num = (int) $matches[1];
                if ($num > $maxNumber) {
                    $maxNumber = $num;
                }
            }
        }

        $nextNumber = $maxNumber + 1;
        return $prefix . str_pad((string) $nextNumber, 2, '0', STR_PAD_LEFT);
    }

    /**
     * Dispatcher Generator Faktur Otomatis berdasarkan Standar Resmi PT Mirasa (sesuai Master Spreadsheet):
     * 1. IFM (Indofood):
     *    - Semarang: XX/MFI/MM/YY (contoh: 01/MFI/10/26)
     *    - Cikokol: XX/MFI-CKL/MM/YY (contoh: 01/MFI-CKL/10/26)
     * 2. MANUAL (Sales / Toko Mitra):
     *    - Ber-PPN: XX/PM.A/MM/YY (contoh: 01/PM.A/10/26)
     *    - Non-PPN: XX/PM.B/MM/YY (contoh: 01/PM.B/10/26)
     * 3. IDM_ALFA (Modern Trade: Alfamart, Alfamidi, Indomaret, DC):
     *    - Format: MFIYYMMXX (contoh: MFI261001, MFI261002, MFI261003)
     */
    public function generateFakturByKlasifikasi(?string $klasifikasi = null, ?string $formatOrSeriesCd = null, bool $isPpn = false, ?string $date = null, string|int|MstGudang|null $entity = null): string
    {
        $klasifikasi = strtoupper(trim((string) $klasifikasi));
        $entCode = $this->resolveDocumentEntityCode($entity);
        $fmt = strtoupper(trim((string) $formatOrSeriesCd));

        // Prioritas 1: Format nomor faktur eksplisit dari mst_customer.faktur_series_cd (100% SSOT, nol tebak-tebakan)
        if ($fmt === 'MFI') {
            return $this->generateFakturMfiNo($date, $entCode);
        }
        if ($fmt === 'MFI_CKL' || $fmt === 'CKL') {
            return $this->generateFakturMfiNo($date, "{$entCode}-CKL");
        }
        if ($fmt === 'MODERN_TRADE') {
            return $this->generateFakturModernTradeNo($date, $entCode);
        }
        if ($fmt === 'PM') {
            return $this->generateFakturManualNo($date, $isPpn);
        }

        // Fallback kompatibilitas jika caller belum mengirimkan format eksplisit
        if ($klasifikasi === 'IFM') {
            return $this->generateFakturMfiNo($date, $entCode);
        }

        if (in_array($klasifikasi, ['IDM', 'MIDI_ALFA', 'ALFA_MIDI', 'IDM_ALFA'])) {
            return $this->generateFakturModernTradeNo($date, $entCode);
        }

        return $this->generateFakturManualNo($date, $isPpn);
    }

    /**
     * Generate Nomor Surat Jalan Pengiriman Resmi (format: {seq:3}/SJ/{ENT}/{mm}/{yy})
     */
    public function generateSuratJalanNo(?string $date = null, ?int $excludeSjId = null, string|int|MstGudang|null $entity = null): string
    {
        $timestamp = strtotime($date ?: date('Y-m-d')) ?: time();
        $month = date('m', $timestamp);
        $year = date('y', $timestamp);
        $entCode = $this->resolveDocumentEntityCode($entity);
        $suffix = "/SJ/{$entCode}/{$month}/{$year}";

        $queryPengeluaran = DB::table('dat_pengeluaran_hdr')
            ->where('pengeluaran_no', 'LIKE', '%' . $suffix);

        if ($excludeSjId) {
            $queryPengeluaran->where('pengeluaran_id', '!=', $excludeSjId);
        }

        $existingPengeluaran = $queryPengeluaran->pluck('pengeluaran_no');

        $existingSo = DB::table('dat_so_hdr')
            ->where('surat_jalan_no', 'LIKE', '%' . $suffix)
            ->pluck('surat_jalan_no');

        $allExisting = $existingPengeluaran->concat($existingSo);

        $maxNumber = 0;
        $regex = '/^(\d+)\/SJ\/' . preg_quote($entCode, '/') . '\/' . $month . '\/' . $year . '$/i';

        foreach ($allExisting as $sjNo) {
            if (preg_match($regex, trim((string) $sjNo), $matches)) {
                $num = (int) $matches[1];
                if ($num > $maxNumber) {
                    $maxNumber = $num;
                }
            }
        }

        do {
            $maxNumber++;
            $generated = str_pad((string) $maxNumber, 3, '0', STR_PAD_LEFT) . $suffix;
            $exists1 = DB::table('dat_pengeluaran_hdr')->where('pengeluaran_no', $generated)->exists();
            $exists2 = DB::table('dat_so_hdr')->where('surat_jalan_no', $generated)->exists();
            $exists = $exists1 || $exists2;
        } while ($exists);

        return $generated;
    }

    /**
     * Generate Nomor Dokumen Bukti Pengeluaran Sampel & Promosi (format: {seq:3}/SMPL/{ENT}/{mm}/{yy})
     */
    public function generateBuktiPengeluaranSampelNo(?string $date = null, ?int $excludeId = null, string|int|MstGudang|null $entity = null): string
    {
        return $this->generateCorporateDocNo('dat_pengeluaran_hdr', 'pengeluaran_no', 'SMPL', $date, 'pengeluaran_id', $excludeId, $entity);
    }

    /**
     * Generate Nomor Dokumen Retur PO Penjualan (format: {seq:3}/RET/{ENT}/{mm}/{yy})
     */
    public function generateSoReturNo(?string $date = null, ?int $excludeReturId = null, string|int|MstGudang|null $entity = null): string
    {
        return $this->generateCorporateDocNo('dat_so_retur_hdr', 'retur_no', 'RET', $date, 'retur_id', $excludeReturId, $entity);
    }

    /**
     * Generate Nomor Berita Acara Pemusnahan Produk Jadi Retur (format: {seq:3}/BAP/{ENT}/{mm}/{yy})
     */
    public function generateBapScrapNo(?string $date = null, ?string $returNo = null, string|int|MstGudang|null $entity = null): string
    {
        $entCode = $this->resolveDocumentEntityCode($entity);
        if (!empty($returNo)) {
            if (preg_match('/^(\d+)\/RET\/([A-Z0-9\-]+)\/(\d{2})\/(\d{2})$/i', trim($returNo), $m)) {
                return "{$m[1]}/BAP/" . strtoupper($m[2]) . "/{$m[3]}/{$m[4]}";
            }
            return "BAP/" . preg_replace('/[^A-Za-z0-9\/\-]/', '', $returNo);
        }

        $timestamp = strtotime($date ?? date('Y-m-d'));
        $month = date('m', $timestamp);
        $year = date('y', $timestamp);
        return "001/BAP/{$entCode}/{$month}/{$year}";
    }

    /**
     * Generate Nomor Dokumen Penerimaan Karton Balikan (format: {seq:3}/PKB/{ENT}/{mm}/{yy})
     */
    public function generateKartonBalikanNo(?string $date = null, ?int $excludeId = null, string|int|MstGudang|null $entity = null): string
    {
        return $this->generateCorporateDocNo('dat_kemasan_sirkular_hdr', 'sirkular_no', 'PKB', $date, 'kemasan_sirkular_id', $excludeId, $entity);
    }

    /**
     * Generate Nomor Berita Acara Adjustment HPP (format: {seq:3}/BA/{ENT}/{mm}/{yy})
     */
    public function generateBeritaAcaraHppNo(?string $date = null, ?int $excludeAdjId = null, string|int|MstGudang|null $entity = null): string
    {
        return $this->generateCorporateDocNo('dat_produksi_adjustment_log', 'adj_no', 'BA', $date, 'adj_id', $excludeAdjId, $entity);
    }

    /**
     * Generate Nomor Berita Acara Adjustment Packaging (format: {seq:3}/BA-PCK/{ENT}/{mm}/{yy})
     */
    public function generateBeritaAcaraPackagingNo(?string $date = null, ?int $excludeAdjId = null, string|int|MstGudang|null $entity = null): string
    {
        return $this->generateCorporateDocNo('dat_packaging_adjustment_log', 'adj_no', 'BA-PCK', $date, 'adj_id', $excludeAdjId, $entity);
    }

    /**
     * Generate Nomor Bukti Transfer Antar-Gudang (format: {seq:3}/TRF/{ENT}/{mm}/{yy})
     */
    public function generateTransferNo(?string $date = null, ?int $excludeTransferId = null, string|int|MstGudang|null $entity = null): string
    {
        return $this->generateCorporateDocNo('dat_transfer_hdr', 'transfer_no', 'TRF', $date, 'transfer_id', $excludeTransferId, $entity);
    }

    /**
     * Generate Nomor Dokumen Stok Opname / Adjustment (format: {seq:3}/ADJ/{ENT}/{mm}/{yy})
     */
    public function generateAdjustmentNo(?string $date = null, ?int $excludeAdjId = null, string|int|MstGudang|null $entity = null): string
    {
        return $this->generateCorporateDocNo('dat_adjustment_hdr', 'adj_no', 'ADJ', $date, 'adj_id', $excludeAdjId, $entity);
    }
}

