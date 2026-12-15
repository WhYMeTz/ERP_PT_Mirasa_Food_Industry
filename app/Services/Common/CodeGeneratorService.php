<?php

namespace App\Services\Common;

use Illuminate\Support\Facades\DB;

class CodeGeneratorService
{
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
        $exists = DB::table('mst_supplier')->where('supplier_cd', $candidate)->exists();
        if (!$exists) {
            return $candidate;
        }

        return $this->generate('mst_supplier', 'supplier_cd', 'SKG-' . $code . '-', 2);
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
        $exists = DB::table('mst_supplier')->where('supplier_cd', $candidate)->exists();
        if (!$exists) {
            return $candidate;
        }

        return $this->generate('mst_supplier', 'supplier_cd', 'SUP-' . $acronym . '-', 2);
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
    public function generatePoNo(?string $date = null, ?int $excludePoId = null): string
    {
        $timestamp = strtotime($date ?? date('Y-m-d'));
        $month = date('m', $timestamp);
        $year = date('y', $timestamp);
        $suffix = "/PO/MFI/{$month}/{$year}";

        // Cari nomor PO yang berakhiran format resmi pada bulan & tahun ini
        $query = DB::table('dat_po_hdr')
            ->where('po_no', 'LIKE', '%' . $suffix);

        if ($excludePoId) {
            $query->where('po_id', '!=', $excludePoId);
        }

        $existing = $query->pluck('po_no');

        $maxNumber = 0;
        $regex = '/^(\d+)\/PO\/MFI\/' . $month . '\/' . $year . '$/i';

        foreach ($existing as $poNo) {
            if (preg_match($regex, trim((string) $poNo), $matches)) {
                $num = (int) $matches[1];
                if ($num > $maxNumber) {
                    $maxNumber = $num;
                }
            }
        }

        do {
            $maxNumber++;
            $generated = str_pad((string) $maxNumber, 3, '0', STR_PAD_LEFT) . $suffix;
            $checkQuery = DB::table('dat_po_hdr')->where('po_no', $generated);
            if ($excludePoId) {
                $checkQuery->where('po_id', '!=', $excludePoId);
            }
            $exists = $checkQuery->exists();
        } while ($exists);

        return $generated;
    }

    /**
     * Generate Nomor Penerimaan Barang Resmi (Goods Receipt Note) (format: {seq}/GRN/MFI/{month}/{year})
     * Contoh: 001/GRN/MFI/10/26
     */
    public function generateTerimaNo(?string $date = null, ?int $excludeTerimaId = null): string
    {
        $timestamp = strtotime($date ?? date('Y-m-d'));
        $month = date('m', $timestamp);
        $year = date('y', $timestamp);
        $suffix = "/GRN/MFI/{$month}/{$year}";

        // Cari nomor GRN yang berakhiran format resmi pada bulan & tahun ini
        $query = DB::table('dat_terima_hdr')
            ->where('terima_no', 'LIKE', '%' . $suffix);

        if ($excludeTerimaId) {
            $query->where('terima_id', '!=', $excludeTerimaId);
        }

        $existing = $query->pluck('terima_no');

        $maxNumber = 0;
        $regex = '/^(\d+)\/GRN\/MFI\/' . $month . '\/' . $year . '$/i';

        foreach ($existing as $terimaNo) {
            if (preg_match($regex, trim((string) $terimaNo), $matches)) {
                $num = (int) $matches[1];
                if ($num > $maxNumber) {
                    $maxNumber = $num;
                }
            }
        }

        do {
            $maxNumber++;
            $generated = str_pad((string) $maxNumber, 3, '0', STR_PAD_LEFT) . $suffix;
            $checkQuery = DB::table('dat_terima_hdr')->where('terima_no', $generated);
            if ($excludeTerimaId) {
                $checkQuery->where('terima_id', '!=', $excludeTerimaId);
            }
            $exists = $checkQuery->exists();
        } while ($exists);

        return $generated;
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
     * Generate Nomor Batch Otomatis sesuai standar PT Mirasa Food:
     * Format: [INISIAL_BARANG]-[DDMMYYYY]-[NO_URUT]
     * Contoh: MS-25082026-01
     *
     * Fitur Utama:
     * 1. Nomor urut (-01, -02, dst) mandiri per barang dan per tanggal fisik.
     * 2. Beda barang = nomor urut me-reset kembali ke 01.
     * 3. Ganti tanggal = nomor urut me-reset kembali ke 01.
     */
    public function generateBatchNo(?string $prefixKey = null, ?string $date = null, ?string $barangNm = null, array $excludeBatches = []): string
    {
        $acronym = $this->extractBarangAcronym($barangNm, $prefixKey);
        $dateFormatted = date('dmY', strtotime($date ?? date('Y-m-d')));
        $prefix = $acronym . '-' . $dateFormatted . '-';

        // Cari nomor urut terakhir khusus untuk prefix barang & tanggal ini
        $existingCodesDtl = DB::table('dat_terima_dtl')
            ->where('batch_no', 'LIKE', $prefix . '%')
            ->pluck('batch_no')
            ->toArray();

        $existingCodesStok = DB::table('dat_stok_batch')
            ->where('batch_no', 'LIKE', $prefix . '%')
            ->pluck('batch_no')
            ->toArray();

        // PENTING: Hanya filter excludeBatches yang memiliki prefix barang & tanggal yang SAMA
        // agar barang berbeda tidak menaikkan nomor urut barang lainnya
        $relevantExclude = array_filter($excludeBatches, fn($b) => str_starts_with((string)$b, $prefix));

        $existingCodes = array_unique(array_merge($existingCodesDtl, $existingCodesStok, $relevantExclude));

        $maxNumber = 0;
        $prefixLen = strlen($prefix);

        foreach ($existingCodes as $code) {
            if (!str_starts_with((string)$code, $prefix)) {
                continue;
            }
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
            $generated = $prefix . str_pad((string) $maxNumber, 2, '0', STR_PAD_LEFT);
            $existsInDtl = DB::table('dat_terima_dtl')->where('batch_no', $generated)->exists();
            $existsInStok = DB::table('dat_stok_batch')->where('batch_no', $generated)->exists();
            $existsInExclude = in_array($generated, $relevantExclude);
        } while ($existsInDtl || $existsInStok || $existsInExclude);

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
    public function generatePakaiNo(?string $date = null, ?int $excludePakaiId = null, ?string $lokasiPabrik = null): string
    {
        $timestamp = strtotime($date ?? date('Y-m-d'));
        $month = date('m', $timestamp);
        $year = date('y', $timestamp);
        $pabrikCd = in_array(strtoupper(trim((string)$lokasiPabrik)), ['BMB', 'CV-BMB', 'TIMUR', 'BAHTERA']) ? 'BMB' : 'MFI';
        $suffix = "/BPPB/{$pabrikCd}/{$month}/{$year}";

        // Cari nomor BPPB yang berakhiran format resmi pada bulan & tahun ini
        $query = DB::table('dat_pakai_hdr')
            ->where('pakai_no', 'LIKE', '%' . $suffix);

        if ($excludePakaiId) {
            $query->where('pakai_id', '!=', $excludePakaiId);
        }

        $existing = $query->pluck('pakai_no');

        $maxNumber = 0;
        $regex = '/^(\d+)\/BPPB\/' . $pabrikCd . '\/' . $month . '\/' . $year . '$/i';

        foreach ($existing as $pakaiNo) {
            if (preg_match($regex, trim((string) $pakaiNo), $matches)) {
                $num = (int) $matches[1];
                if ($num > $maxNumber) {
                    $maxNumber = $num;
                }
            }
        }

        do {
            $maxNumber++;
            $generated = str_pad((string) $maxNumber, 3, '0', STR_PAD_LEFT) . $suffix;
            $checkQuery = DB::table('dat_pakai_hdr')->where('pakai_no', $generated);
            if ($excludePakaiId) {
                $checkQuery->where('pakai_id', '!=', $excludePakaiId);
            }
            $exists = $checkQuery->exists();
        } while ($exists);

        return $generated;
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
     * Generate Nomor Dokumen Hasil Produksi Standar (format: {seq:3}/PRD-{B|T}/MFI/{month}/{year})
     * Contoh: 001/PRD-B/MFI/11/26 (Pabrik Barat), 001/PRD-T/MFI/11/26 (Pabrik Timur)
     */
    public function generateProduksiNo(?string $date = null, ?int $excludeProduksiId = null, string $lokasiPabrik = 'MFI'): string
    {
        $timestamp = strtotime($date ?? date('Y-m-d'));
        $month = date('m', $timestamp);
        $year = date('y', $timestamp);

        $lokasiNorm = strtoupper(trim((string)$lokasiPabrik));
        $isBmb = in_array($lokasiNorm, ['BMB', 'CV-BMB', 'BAHTERA', 'TIMUR']);
        $entitasCode = $isBmb ? 'BMB' : 'MFI';

        // Format Standar Korporat: {seq:3}/PRD/{MFI|BMB}/{mm}/{yy}
        $suffix = "/PRD/{$entitasCode}/{$month}/{$year}";

        $query = DB::table('dat_produksi_hdr')
            ->where(function ($q) use ($month, $year, $isBmb) {
                if ($isBmb) {
                    $q->where('produksi_no', 'LIKE', "%/PRD/BMB/{$month}/{$year}")
                      ->orWhere('produksi_no', 'LIKE', "%/PRD-T/MFI/{$month}/{$year}");
                } else {
                    $q->where('produksi_no', 'LIKE', "%/PRD/MFI/{$month}/{$year}")
                      ->orWhere('produksi_no', 'LIKE', "%/PRD-B/MFI/{$month}/{$year}");
                }
            });

        if ($excludeProduksiId) {
            $query->where('produksi_id', '!=', $excludeProduksiId);
        }

        $existing = $query->pluck('produksi_no');

        $maxNumber = 0;
        $regexPrimary = '/^(\d+)\/PRD\/' . preg_quote($entitasCode, '/') . '\/' . $month . '\/' . $year . '$/i';
        $regexLegacy = $isBmb
            ? '/^(\d+)\/PRD-T\/MFI\/' . $month . '\/' . $year . '$/i'
            : '/^(\d+)\/PRD-B\/MFI\/' . $month . '\/' . $year . '$/i';

        foreach ($existing as $prodNo) {
            $prodNoStr = trim((string) $prodNo);
            if (preg_match($regexPrimary, $prodNoStr, $matches)) {
                $num = (int) $matches[1];
                if ($num > $maxNumber) {
                    $maxNumber = $num;
                }
            } elseif (preg_match($regexLegacy, $prodNoStr, $matches)) {
                $num = (int) $matches[1];
                if ($num > $maxNumber) {
                    $maxNumber = $num;
                }
            }
        }

        do {
            $maxNumber++;
            $generated = str_pad((string) $maxNumber, 3, '0', STR_PAD_LEFT) . $suffix;
            $checkQuery = DB::table('dat_produksi_hdr')->where('produksi_no', $generated);
            if ($excludeProduksiId) {
                $checkQuery->where('produksi_id', '!=', $excludeProduksiId);
            }
            $exists = $checkQuery->exists();
        } while ($exists);

        return $generated;
    }

    /**
     * Generate Nomor Dokumen Pengemasan Barang Jadi (Packaging) Standar PT Mirasa Food Industry:
     * Format Standar Korporat: {seq:3}/PCK/MFI/{month}/{year}
     * Contoh: 001/PCK/MFI/11/26
     */
    public function generatePackagingNo(?string $date = null, ?int $excludePackId = null): string
    {
        $timestamp = strtotime($date ?? date('Y-m-d'));
        $month = date('m', $timestamp);
        $year = date('y', $timestamp);
        $suffix = "/PCK/MFI/{$month}/{$year}";

        $query = DB::table('dat_packaging_hdr')
            ->where('pack_no', 'LIKE', '%' . $suffix);

        if ($excludePackId) {
            $query->where('pack_id', '!=', $excludePackId);
        }

        $existing = $query->pluck('pack_no');

        $maxNumber = 0;
        $regex = '/^(\d+)\/PCK\/MFI\/' . $month . '\/' . $year . '$/i';

        foreach ($existing as $packNo) {
            if (preg_match($regex, trim((string) $packNo), $matches)) {
                $num = (int) $matches[1];
                if ($num > $maxNumber) {
                    $maxNumber = $num;
                }
            }
        }

        do {
            $maxNumber++;
            $generated = str_pad((string) $maxNumber, 3, '0', STR_PAD_LEFT) . $suffix;
            $checkQuery = DB::table('dat_packaging_hdr')->where('pack_no', $generated);
            if ($excludePackId) {
                $checkQuery->where('pack_id', '!=', $excludePackId);
            }
            $exists = $checkQuery->exists();
        } while ($exists);

        return $generated;
    }

    /**
     * Alias untuk generateProduksiNo
     */
    public function generateKodeProduksi(?string $date = null, string $lokasiPabrik = 'BARAT'): string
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
    public function generateReturNo(?string $date = null, ?int $excludeReturId = null): string
    {
        $timestamp = strtotime($date ?: date('Y-m-d')) ?: time();
        $month = date('m', $timestamp);
        $year = date('y', $timestamp);
        $suffix = "/RET/MFI/{$month}/{$year}";

        $query = DB::table('dat_retur_hdr')
            ->where('retur_no', 'LIKE', '%' . $suffix);

        if ($excludeReturId) {
            $query->where('retur_id', '!=', $excludeReturId);
        }

        $existing = $query->pluck('retur_no');

        $maxNumber = 0;
        $regex = '/^(\d+)\/RET\/MFI\/' . $month . '\/' . $year . '$/i';

        foreach ($existing as $returNo) {
            if (preg_match($regex, trim((string) $returNo), $matches)) {
                $num = (int) $matches[1];
                if ($num > $maxNumber) {
                    $maxNumber = $num;
                }
            }
        }

        do {
            $maxNumber++;
            $generated = str_pad((string) $maxNumber, 3, '0', STR_PAD_LEFT) . $suffix;
            $checkQuery = DB::table('dat_retur_hdr')->where('retur_no', $generated);
            if ($excludeReturId) {
                $checkQuery->where('retur_id', '!=', $excludeReturId);
            }
            $exists = $checkQuery->exists();
        } while ($exists);

        return $generated;
    }

    /**
     * Generate Nomor Dokumen Inspeksi QC Masuk (format: 001/QC/MFI/MM/YY)
     * Contoh: 001/QC/MFI/10/26
     * Reset nomor urut ke 001 setiap awal bulan baru secara otomatis.
     */
    public function generateQcNo(?string $date = null, ?int $excludeQcId = null): string
    {
        $timestamp = strtotime($date ?? date('Y-m-d'));
        $month = date('m', $timestamp);
        $year = date('y', $timestamp);
        $suffix = "/QC/MFI/{$month}/{$year}";

        // Cari nomor QC yang berakhiran format resmi pada bulan & tahun ini
        $query = DB::table('dat_qc_inbound_hdr')
            ->where('qc_no', 'LIKE', '%' . $suffix);

        if ($excludeQcId) {
            $query->where('qc_id', '!=', $excludeQcId);
        }

        $existing = $query->pluck('qc_no');

        $maxNumber = 0;
        $regex = '/^(\d+)\/QC\/MFI\/' . $month . '\/' . $year . '$/i';

        foreach ($existing as $qcNo) {
            if (preg_match($regex, trim((string) $qcNo), $matches)) {
                $num = (int) $matches[1];
                if ($num > $maxNumber) {
                    $maxNumber = $num;
                }
            }
        }

        $nextNumber = $maxNumber + 1;
        return sprintf('%03d', $nextNumber) . $suffix;
    }

    /**
     * Generate Nomor Dokumen PO Penjualan / Sales Order Resmi PT Mirasa (format: {seq:3}/SO/MFI/{mm}/{yy})
     * Contoh: 001/SO/MFI/11/26
     * Reset ke urutan 001 pada setiap awal bulan baru secara otomatis.
     *
     * @param string|null $date Tanggal SO (opsional, default: hari ini)
     * @param int|null $excludeSoId ID SO yang dikecualikan (berguna saat edit dokumen)
     * @return string
     */
    public function generateSoNo(?string $date = null, ?int $excludeSoId = null): string
    {
        $timestamp = strtotime($date ?? date('Y-m-d'));
        $month = date('m', $timestamp);
        $year = date('y', $timestamp);
        $suffix = "/SO/MFI/{$month}/{$year}";

        // Cari nomor SO yang berakhiran format resmi pada bulan & tahun ini
        $query = DB::table('dat_so_hdr')
            ->where('so_no', 'LIKE', '%' . $suffix);

        if ($excludeSoId) {
            $query->where('so_id', '!=', $excludeSoId);
        }

        $existing = $query->pluck('so_no');

        $maxNumber = 0;
        $regex = '/^(\d+)\/SO\/MFI\/' . $month . '\/' . $year . '$/i';

        foreach ($existing as $soNo) {
            if (preg_match($regex, trim((string) $soNo), $matches)) {
                $num = (int) $matches[1];
                if ($num > $maxNumber) {
                    $maxNumber = $num;
                }
            }
        }

        do {
            $maxNumber++;
            $generated = str_pad((string) $maxNumber, 3, '0', STR_PAD_LEFT) . $suffix;
            $checkQuery = DB::table('dat_so_hdr')->where('so_no', $generated);
            if ($excludeSoId) {
                $checkQuery->where('so_id', '!=', $excludeSoId);
            }
            $exists = $checkQuery->exists();
        } while ($exists);

        return $generated;
    }

    /**
     * Generate Nomor Dokumen Penjualan Langsung / Tunai Resmi PT Mirasa (format: {seq:3}/PJL/MFI/{mm}/{yy})
     * Contoh: 001/PJL/MFI/11/26
     * Memiliki seri terpisah dari PO Distributor ({seq:3}/SO/MFI/{mm}/{yy}) dengan reset bulanan otomatis.
     */
    public function generateDirectSaleNo(?string $date = null, ?int $excludeSoId = null): string
    {
        $timestamp = strtotime($date ?? date('Y-m-d'));
        $month = date('m', $timestamp);
        $year = date('y', $timestamp);
        $suffix = "/PJL/MFI/{$month}/{$year}";

        $query = DB::table('dat_so_hdr')
            ->where('so_no', 'LIKE', '%' . $suffix);

        if ($excludeSoId) {
            $query->where('so_id', '!=', $excludeSoId);
        }

        $existing = $query->pluck('so_no');

        $maxNumber = 0;
        $regex = '/^(\d+)\/PJL\/MFI\/' . $month . '\/' . $year . '$/i';

        foreach ($existing as $soNo) {
            if (preg_match($regex, trim((string) $soNo), $matches)) {
                $num = (int) $matches[1];
                if ($num > $maxNumber) {
                    $maxNumber = $num;
                }
            }
        }

        do {
            $maxNumber++;
            $generated = str_pad((string) $maxNumber, 3, '0', STR_PAD_LEFT) . $suffix;
            $checkQuery = DB::table('dat_so_hdr')->where('so_no', $generated);
            if ($excludeSoId) {
                $checkQuery->where('so_id', '!=', $excludeSoId);
            }
            $exists = $checkQuery->exists();
        } while ($exists);

        return $generated;
    }

    /**
     * Generate Nomor Transaksi Penjualan Bahan Penolong & Bumbu
     * Format: {seq:3}/JBP/MFI/{mm}/{yy}
     * Contoh: 001/JBP/MFI/11/26
     * Memiliki seri terpisah dari PO Distributor dan Penjualan Langsung dengan reset bulanan otomatis.
     */
    public function generatePenjualanBahanPenolongNo(?string $date = null, ?int $excludeSoId = null): string
    {
        $timestamp = strtotime($date ?? date('Y-m-d'));
        $month = date('m', $timestamp);
        $year = date('y', $timestamp);
        $suffix = "/JBP/MFI/{$month}/{$year}";

        $query = DB::table('dat_so_hdr')
            ->where('so_no', 'LIKE', '%' . $suffix);

        if ($excludeSoId) {
            $query->where('so_id', '!=', $excludeSoId);
        }

        $existing = $query->pluck('so_no');

        $maxNumber = 0;
        $regex = '/^(\d+)\/JBP\/MFI\/' . $month . '\/' . $year . '$/i';

        foreach ($existing as $soNo) {
            if (preg_match($regex, trim((string) $soNo), $matches)) {
                $num = (int) $matches[1];
                if ($num > $maxNumber) {
                    $maxNumber = $num;
                }
            }
        }

        do {
            $maxNumber++;
            $generated = str_pad((string) $maxNumber, 3, '0', STR_PAD_LEFT) . $suffix;
            $checkQuery = DB::table('dat_so_hdr')->where('so_no', $generated);
            if ($excludeSoId) {
                $checkQuery->where('so_id', '!=', $excludeSoId);
            }
            $exists = $checkQuery->exists();
        } while ($exists);

        return $generated;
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
    public function generateFakturMfiNo(?string $date = null, string $plantCode = 'MFI'): string
    {
        $plantCode = strtoupper(trim($plantCode));
        if ($plantCode === 'CKL' || $plantCode === 'MFI_CKL' || str_contains($plantCode, 'CKL')) {
            $plantCode = 'MFI-CKL';
        } else {
            $plantCode = 'MFI';
        }

        $timestamp = strtotime($date ?? date('Y-m-d'));
        $month = date('m', $timestamp);
        $year = date('y', $timestamp);
        $suffix = "/{$plantCode}/{$month}/{$year}";

        $existing = DB::table('dat_so_hdr')
            ->where('faktur_no', 'LIKE', '%' . $suffix)
            ->pluck('faktur_no');

        $maxNumber = 0;
        $regex = '/^(\d+)\/' . preg_quote($plantCode, '/') . '\/' . $month . '\/' . $year . '$/';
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
    public function generateFakturModernTradeNo(?string $date = null): string
    {
        $timestamp = strtotime($date ?? date('Y-m-d'));
        $ym = date('ym', $timestamp);
        $prefix = "MFI{$ym}";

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
    public function generateFakturByKlasifikasi(?string $klasifikasi = null, ?string $plantOrWilayah = null, bool $isPpn = false, ?string $date = null): string
    {
        $klasifikasi = strtoupper(trim((string) $klasifikasi));

        if ($klasifikasi === 'IFM') {
            $plantUpper = strtoupper(trim((string) $plantOrWilayah));
            $plantCode = (str_contains($plantUpper, 'CKL') || str_contains($plantUpper, 'CIKOKOL') || str_contains($plantUpper, 'TANGERANG'))
                ? 'MFI-CKL'
                : 'MFI';
            return $this->generateFakturMfiNo($date, $plantCode);
        }

        if (in_array($klasifikasi, ['IDM', 'MIDI_ALFA', 'ALFA_MIDI', 'IDM_ALFA'])) {
            return $this->generateFakturModernTradeNo($date);
        }

        // Default: Standar Penjualan Mirasa (PM.A jika PPN, PM.B jika Non-PPN)
        return $this->generateFakturManualNo($date, $isPpn);
    }

    /**
     * Generate Nomor Surat Jalan Pengiriman Resmi PT Mirasa (format: {seq:3}/SJ/MFI/{mm}/{yy})
     * Contoh: 001/SJ/MFI/11/26
     * Reset ke urutan 001 pada setiap awal bulan baru secara otomatis.
     *
     * @param string|null $date Tanggal Surat Jalan / Pengiriman (opsional, default: hari ini)
     * @param int|null $excludeSjId ID Pengeluaran yang dikecualikan (berguna saat edit)
     * @return string
     */
    public function generateSuratJalanNo(?string $date = null, ?int $excludeSjId = null): string
    {
        $timestamp = strtotime($date ?? date('Y-m-d'));
        $month = date('m', $timestamp);
        $year = date('y', $timestamp);
        $suffix = "/SJ/MFI/{$month}/{$year}";

        // Cek nomor SJ pada tabel dat_pengeluaran_hdr maupun dat_so_hdr (kolom surat_jalan_no)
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
        $regex = '/^(\d+)\/SJ\/MFI\/' . $month . '\/' . $year . '$/i';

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
     * Generate Nomor Dokumen Bukti Pengeluaran Sampel & Promosi Resmi PT Mirasa
     * Format: {seq}/SMPL/MFI/{mm}/{yy}
     * Contoh: 001/SMPL/MFI/11/26
     */
    public function generateBuktiPengeluaranSampelNo(?string $date = null, ?int $excludeId = null): string
    {
        $timestamp = strtotime($date ?? date('Y-m-d'));
        $month = date('m', $timestamp);
        $year = date('y', $timestamp);
        $suffix = "/SMPL/MFI/{$month}/{$year}";

        $query = DB::table('dat_pengeluaran_hdr')
            ->where('pengeluaran_no', 'LIKE', '%' . $suffix);

        if ($excludeId) {
            $query->where('pengeluaran_id', '!=', $excludeId);
        }

        $allExisting = $query->pluck('pengeluaran_no');
        $maxNumber = 0;
        $regex = '/^(\d+)\/SMPL\/MFI\/' . $month . '\/' . $year . '$/i';

        foreach ($allExisting as $no) {
            if (preg_match($regex, trim((string) $no), $matches)) {
                $num = (int) $matches[1];
                if ($num > $maxNumber) {
                    $maxNumber = $num;
                }
            }
        }

        do {
            $maxNumber++;
            $generated = str_pad((string) $maxNumber, 3, '0', STR_PAD_LEFT) . $suffix;
            $exists = DB::table('dat_pengeluaran_hdr')->where('pengeluaran_no', $generated)->exists();
        } while ($exists);

        return $generated;
    }

    /**
     * Generate Nomor Dokumen Retur PO Penjualan Resmi PT Mirasa
     * Format Standar Korporat: {seq:3}/RET/MFI/{mm}/{yy}
     * Contoh: 001/RET/MFI/11/26
     * Reset ke urutan 001 pada setiap awal bulan baru secara otomatis.
     */
    public function generateSoReturNo(?string $date = null, ?int $excludeReturId = null): string
    {
        $timestamp = strtotime($date ?? date('Y-m-d'));
        $month = date('m', $timestamp);
        $year = date('y', $timestamp);
        $suffix = "/RET/MFI/{$month}/{$year}";

        // Cari nomor retur yang berakhiran format resmi pada bulan & tahun ini
        $query = DB::table('dat_so_retur_hdr')
            ->where('retur_no', 'LIKE', '%' . $suffix);

        if ($excludeReturId) {
            $query->where('retur_id', '!=', $excludeReturId);
        }

        $existing = $query->pluck('retur_no');

        $maxNumber = 0;
        $regex = '/^(\d+)\/RET\/MFI\/' . $month . '\/' . $year . '$/i';

        foreach ($existing as $returNo) {
            if (preg_match($regex, trim((string) $returNo), $matches)) {
                $num = (int) $matches[1];
                if ($num > $maxNumber) {
                    $maxNumber = $num;
                }
            }
        }

        do {
            $maxNumber++;
            $generated = str_pad((string) $maxNumber, 3, '0', STR_PAD_LEFT) . $suffix;
            $checkQuery = DB::table('dat_so_retur_hdr')->where('retur_no', $generated);
            if ($excludeReturId) {
                $checkQuery->where('retur_id', '!=', $excludeReturId);
            }
            $exists = $checkQuery->exists();
        } while ($exists);

        return $generated;
    }

    /**
     * Generate Nomor Berita Acara Pemusnahan Produk Jadi Retur Resmi PT Mirasa
     * Format Standar Korporat: {seq:3}/BAP/MFI/{mm}/{yy}
     * Contoh: 001/BAP/MFI/11/26
     */
    public function generateBapScrapNo(?string $date = null, ?string $returNo = null): string
    {
        if (!empty($returNo)) {
            if (preg_match('/^(\d+)\/RET\/MFI\/(\d{2})\/(\d{2})$/i', trim($returNo), $m)) {
                return "{$m[1]}/BAP/MFI/{$m[2]}/{$m[3]}";
            }
            return "BAP/" . preg_replace('/[^A-Za-z0-9\/\-]/', '', $returNo);
        }

        $timestamp = strtotime($date ?? date('Y-m-d'));
        $month = date('m', $timestamp);
        $year = date('y', $timestamp);
        return "001/BAP/MFI/{$month}/{$year}";
    }

    /**
     * Generate Nomor Dokumen Penerimaan Karton Balikan Resmi PT Mirasa
     * Format Standar Korporat: {seq}/PKB/MFI/{mm}/{yy}
     * Contoh: 001/PKB/MFI/11/26
     */
    public function generateKartonBalikanNo(?string $date = null, ?int $excludeId = null): string
    {
        $timestamp = strtotime($date ?? date('Y-m-d'));
        $month = date('m', $timestamp);
        $year = date('y', $timestamp);
        $suffix = "/PKB/MFI/{$month}/{$year}";

        $query = DB::table('dat_kemasan_sirkular_hdr')
            ->where('sirkular_no', 'LIKE', '%' . $suffix);

        if ($excludeId) {
            $query->where('kemasan_sirkular_id', '!=', $excludeId);
        }

        $existing = $query->pluck('sirkular_no');

        $maxNumber = 0;
        $regex = '/^(\d+)\/PKB\/MFI\/' . $month . '\/' . $year . '$/i';

        foreach ($existing as $no) {
            if (preg_match($regex, trim((string) $no), $matches)) {
                $num = (int) $matches[1];
                if ($num > $maxNumber) {
                    $maxNumber = $num;
                }
            }
        }

        do {
            $maxNumber++;
            $generated = str_pad((string) $maxNumber, 3, '0', STR_PAD_LEFT) . $suffix;
            $checkQuery = DB::table('dat_kemasan_sirkular_hdr')->where('sirkular_no', $generated);
            if ($excludeId) {
                $checkQuery->where('kemasan_sirkular_id', '!=', $excludeId);
            }
            $exists = $checkQuery->exists();
        } while ($exists);

        return $generated;
    }

    /**
     * Generate Nomor Berita Acara Adjustment HPP Resmi PT Mirasa
     * Format Standar Korporat: {seq:3}/BA/MFI/{mm}/{yy}
     * Contoh: 001/BA/MFI/11/26
     */
    public function generateBeritaAcaraHppNo(?string $date = null, ?int $excludeAdjId = null): string
    {
        $timestamp = strtotime($date ?? date('Y-m-d'));
        $month = date('m', $timestamp);
        $year = date('y', $timestamp);
        $suffix = "/BA/MFI/{$month}/{$year}";

        $query = DB::table('dat_produksi_adjustment_log')
            ->where('adj_no', 'LIKE', '%' . $suffix);

        if ($excludeAdjId) {
            $query->where('adj_id', '!=', $excludeAdjId);
        }

        $existing = $query->pluck('adj_no');

        $maxNumber = 0;
        $regex = '/^(\d+)\/BA\/MFI\/' . $month . '\/' . $year . '$/i';

        foreach ($existing as $no) {
            if (preg_match($regex, trim((string) $no), $matches)) {
                $num = (int) $matches[1];
                if ($num > $maxNumber) {
                    $maxNumber = $num;
                }
            }
        }

        do {
            $maxNumber++;
            $generated = str_pad((string) $maxNumber, 3, '0', STR_PAD_LEFT) . $suffix;
            $checkQuery = DB::table('dat_produksi_adjustment_log')->where('adj_no', $generated);
            if ($excludeAdjId) {
                $checkQuery->where('adj_id', '!=', $excludeAdjId);
            }
            $exists = $checkQuery->exists();
        } while ($exists);

        return $generated;
    }

    /**
     * Generate Nomor Berita Acara Adjustment Packaging Resmi PT Mirasa
     * Format Standar Korporat: {seq:3}/BA-PCK/MFI/{mm}/{yy}
     * Contoh: 001/BA-PCK/MFI/11/26
     */
    public function generateBeritaAcaraPackagingNo(?string $date = null, ?int $excludeAdjId = null): string
    {
        $timestamp = strtotime($date ?? date('Y-m-d'));
        $month = date('m', $timestamp);
        $year = date('y', $timestamp);
        $suffix = "/BA-PCK/MFI/{$month}/{$year}";

        $query = DB::table('dat_packaging_adjustment_log')
            ->where('adj_no', 'LIKE', '%' . $suffix);

        if ($excludeAdjId) {
            $query->where('adj_id', '!=', $excludeAdjId);
        }

        $existing = $query->pluck('adj_no');

        $maxNumber = 0;
        $regex = '/^(\d+)\/BA-PCK\/MFI\/' . $month . '\/' . $year . '$/i';

        foreach ($existing as $no) {
            if (preg_match($regex, trim((string) $no), $matches)) {
                $num = (int) $matches[1];
                if ($num > $maxNumber) {
                    $maxNumber = $num;
                }
            }
        }

        do {
            $maxNumber++;
            $generated = str_pad((string) $maxNumber, 3, '0', STR_PAD_LEFT) . $suffix;
            $checkQuery = DB::table('dat_packaging_adjustment_log')->where('adj_no', $generated);
            if ($excludeAdjId) {
                $checkQuery->where('adj_id', '!=', $excludeAdjId);
            }
            $exists = $checkQuery->exists();
        } while ($exists);

        return $generated;
    }

    /**
     * Generate Nomor Bukti Transfer Antar-Gudang Resmi (format: {seq:3}/TRF/MFI/{mm}/{yy})
     * Contoh: 001/TRF/MFI/12/26
     */
    public function generateTransferNo(?string $date = null, ?int $excludeTransferId = null): string
    {
        $timestamp = strtotime($date ?? date('Y-m-d'));
        $month = date('m', $timestamp);
        $year = date('y', $timestamp);
        $suffix = "/TRF/MFI/{$month}/{$year}";

        $query = DB::table('dat_transfer_hdr')
            ->where('transfer_no', 'LIKE', '%' . $suffix);

        if ($excludeTransferId) {
            $query->where('transfer_id', '!=', $excludeTransferId);
        }

        $existing = $query->pluck('transfer_no');

        $maxNumber = 0;
        $regex = '/^(\d+)\/TRF\/MFI\/' . $month . '\/' . $year . '$/i';

        foreach ($existing as $transferNo) {
            if (preg_match($regex, trim((string) $transferNo), $matches)) {
                $num = (int) $matches[1];
                if ($num > $maxNumber) {
                    $maxNumber = $num;
                }
            }
        }

        do {
            $maxNumber++;
            $generated = str_pad((string) $maxNumber, 3, '0', STR_PAD_LEFT) . $suffix;
            $checkQuery = DB::table('dat_transfer_hdr')->where('transfer_no', $generated);
            if ($excludeTransferId) {
                $checkQuery->where('transfer_id', '!=', $excludeTransferId);
            }
            $exists = $checkQuery->exists();
        } while ($exists);

        return $generated;
    }

    /**
     * Generate Nomor Dokumen Stok Opname / Adjustment Resmi (format: {seq:3}/ADJ/MFI/{mm}/{yy})
     * Contoh: 001/ADJ/MFI/12/26
     */
    public function generateAdjustmentNo(?string $date = null, ?int $excludeAdjId = null): string
    {
        $timestamp = strtotime($date ?? date('Y-m-d'));
        $month = date('m', $timestamp);
        $year = date('y', $timestamp);
        $suffix = "/ADJ/MFI/{$month}/{$year}";

        $query = DB::table('dat_adjustment_hdr')
            ->where('adj_no', 'LIKE', '%' . $suffix);

        if ($excludeAdjId) {
            $query->where('adj_id', '!=', $excludeAdjId);
        }

        $existing = $query->pluck('adj_no');

        $maxNumber = 0;
        $regex = '/^(\d+)\/ADJ\/MFI\/' . $month . '\/' . $year . '$/i';

        foreach ($existing as $adjNo) {
            if (preg_match($regex, trim((string) $adjNo), $matches)) {
                $num = (int) $matches[1];
                if ($num > $maxNumber) {
                    $maxNumber = $num;
                }
            }
        }

        do {
            $maxNumber++;
            $generated = str_pad((string) $maxNumber, 3, '0', STR_PAD_LEFT) . $suffix;
            $checkQuery = DB::table('dat_adjustment_hdr')->where('adj_no', $generated);
            if ($excludeAdjId) {
                $checkQuery->where('adj_id', '!=', $excludeAdjId);
            }
            $exists = $checkQuery->exists();
        } while ($exists);

        return $generated;
    }
}

