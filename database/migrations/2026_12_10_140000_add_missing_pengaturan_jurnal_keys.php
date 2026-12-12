<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (!Schema::hasTable('mst_pengaturan_jurnal') || !Schema::hasTable('mst_coa')) {
            return;
        }

        $coas = DB::table('mst_coa')
            ->where('deleted_st', false)
            ->pluck('coa_id', 'kode_akun');

        $akrualGasSetting = DB::table('mst_pengaturan_jurnal')
            ->where('kunci', 'HPP_WIP_AKUN_GAS')
            ->where('deleted_st', false)
            ->first();

        $akrualGasCoaId = $akrualGasSetting?->nilai_coa_id ?? ($coas['2100'] ?? null);

        $missingSettings = [
            // --- GRUP PEMBELIAN, UTILITAS & PAJAK ---
            [
                'grup'         => 'PEMBELIAN',
                'kunci'        => 'PEMBELIAN_AKUN_PENOLONG',
                'label'        => 'Persediaan Bahan Penolong & Kemasan (Debet)',
                'deskripsi'    => 'Akun debet penerimaan bahan penolong, minyak, bumbu, plastik, dan karton kemasan.',
                'tipe_nilai'   => 'COA',
                'nilai_coa_id' => $coas['1153'] ?? ($coas['1150'] ?? null),
                'nilai_text'   => null,
                'urutan'       => 2,
            ],
            [
                'grup'         => 'PEMBELIAN',
                'kunci'        => 'PEMBELIAN_AKUN_ONGKIR',
                'label'        => 'Biaya Ongkos Angkut / Kirim Pembelian (Debet)',
                'deskripsi'    => 'Akun beban ekspedisi pengiriman yang ditagihkan supplier pada faktur pembelian.',
                'tipe_nilai'   => 'COA',
                'nilai_coa_id' => $coas['6112'] ?? null,
                'nilai_text'   => null,
                'urutan'       => 3,
            ],
            [
                'grup'         => 'PEMBELIAN',
                'kunci'        => 'PEMBELIAN_AKUN_UANG_MUKA',
                'label'        => 'Penyelesaian Uang Muka Pembelian / DP (Kredit)',
                'deskripsi'    => 'Akun uang muka pembelian yang dikreditkan saat faktur supplier terbit.',
                'tipe_nilai'   => 'COA',
                'nilai_coa_id' => $coas['1122'] ?? null,
                'nilai_text'   => null,
                'urutan'       => 5,
            ],
            [
                'grup'         => 'UTILITAS_GAS',
                'kunci'        => 'PEMBELIAN_AKUN_AKRUAL_GAS',
                'label'        => 'Akrual Tagihan Gas CNG Bulanan (Debet)',
                'deskripsi'    => 'Akun penampung akrual pemakaian gas CNG harian yang dibalik saat verifikasi tagihan bulanan.',
                'tipe_nilai'   => 'COA',
                'nilai_coa_id' => $akrualGasCoaId,
                'nilai_text'   => null,
                'urutan'       => 1,
            ],
            [
                'grup'         => 'UTILITAS_GAS',
                'kunci'        => 'UTILITAS_AKUN_SELISIH_GAS',
                'label'        => 'Selisih Penyesuaian Tagihan Gas CNG',
                'deskripsi'    => 'Akun selisih antara estimasi akrual harian gas dengan realisasi tagihan bulanan vendor.',
                'tipe_nilai'   => 'COA',
                'nilai_coa_id' => $coas['5102'] ?? null,
                'nilai_text'   => null,
                'urutan'       => 2,
            ],
            [
                'grup'         => 'UTILITAS_GAS',
                'kunci'        => 'UTILITAS_GAS_TEMPLATE_KET',
                'label'        => 'Template Keterangan Jurnal Tagihan Gas (CNG)',
                'deskripsi'    => 'Format keterangan baris jurnal tagihan gas CNG. Variabel: {periode}, {pabrik}, {no_faktur}, {supplier}.',
                'tipe_nilai'   => 'TEXT',
                'nilai_coa_id' => null,
                'nilai_text'   => '{periode} ({pabrik}) - {no_faktur} - {supplier}',
                'urutan'       => 3,
            ],
            [
                'grup'         => 'PEMBELIAN',
                'kunci'        => 'PEMBELIAN_AKUN_PPH_21',
                'label'        => 'Potongan Pajak PPh Pasal 21 (Kredit)',
                'deskripsi'    => 'Akun hutang pajak PPh 21 atas jasa atau tenaga ahli pada faktur pembelian/tagihan.',
                'tipe_nilai'   => 'COA',
                'nilai_coa_id' => $coas['2104'] ?? ($coas['2105'] ?? null),
                'nilai_text'   => null,
                'urutan'       => 8,
            ],
            [
                'grup'         => 'PEMBELIAN',
                'kunci'        => 'PEMBELIAN_AKUN_PPH_4_2',
                'label'        => 'Potongan Pajak PPh Pasal 4(2) Final (Kredit)',
                'deskripsi'    => 'Akun hutang pajak PPh 4(2) final atas sewa/jasa konstruksi pada faktur pembelian.',
                'tipe_nilai'   => 'COA',
                'nilai_coa_id' => $coas['2105'] ?? null,
                'nilai_text'   => null,
                'urutan'       => 9,
            ],

            // --- GRUP HPP PRODUKSI WIP ---
            [
                'grup'         => 'HPP_WIP',
                'kunci'        => 'HPP_WIP_AKUN_PENOLONG',
                'label'        => 'Persediaan Bahan Penolong Terpakai (Kredit)',
                'deskripsi'    => 'Pengeluaran minyak goreng, bumbu rendam, dan perenyah saat proses produksi WIP.',
                'tipe_nilai'   => 'COA',
                'nilai_coa_id' => $coas['1153'] ?? ($coas['1150'] ?? null),
                'nilai_text'   => null,
                'urutan'       => 3,
            ],

            // --- GRUP PENJUALAN & PIUTANG ---
            [
                'grup'         => 'PENJUALAN',
                'kunci'        => 'PIUTANG_USAHA',
                'label'        => 'Piutang Usaha / Dagang Pelanggan',
                'deskripsi'    => 'Akun piutang usaha yang dikreditkan saat mencatat pelunasan pembayaran piutang.',
                'tipe_nilai'   => 'COA',
                'nilai_coa_id' => $coas['1120'] ?? ($coas['1103'] ?? null),
                'nilai_text'   => null,
                'urutan'       => 1,
            ],
        ];

        $now = now();
        foreach ($missingSettings as $item) {
            $exists = DB::table('mst_pengaturan_jurnal')
                ->where('kunci', $item['kunci'])
                ->exists();

            if (!$exists) {
                DB::table('mst_pengaturan_jurnal')->insert(array_merge($item, [
                    'created_by' => 'SYSTEM_MIGRATION',
                    'updated_by' => 'SYSTEM_MIGRATION',
                    'active_st'  => true,
                    'deleted_st' => false,
                    'version_no' => 1,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]));
            } elseif ($item['grup'] === 'UTILITAS_GAS') {
                DB::table('mst_pengaturan_jurnal')
                    ->where('kunci', $item['kunci'])
                    ->where('grup', '!=', 'UTILITAS_GAS')
                    ->update([
                        'grup'       => 'UTILITAS_GAS',
                        'urutan'     => $item['urutan'],
                        'updated_by' => 'SYSTEM_MIGRATION',
                        'updated_at' => $now,
                    ]);
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (!Schema::hasTable('mst_pengaturan_jurnal')) {
            return;
        }

        DB::table('mst_pengaturan_jurnal')
            ->whereIn('kunci', [
                'PEMBELIAN_AKUN_AKRUAL_GAS',
                'UTILITAS_AKUN_SELISIH_GAS',
                'UTILITAS_GAS_TEMPLATE_KET',
                'PEMBELIAN_AKUN_PPH_21',
                'PEMBELIAN_AKUN_PPH_4_2',
                'PIUTANG_USAHA',
            ])
            ->delete();
    }
};
