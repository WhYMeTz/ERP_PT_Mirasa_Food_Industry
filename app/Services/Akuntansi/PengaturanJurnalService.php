<?php

namespace App\Services\Akuntansi;

use App\Models\Akuntansi\MstCoa;
use App\Models\Akuntansi\MstPengaturanJurnal;
use App\Models\User;
use Exception;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class PengaturanJurnalService
{
    protected const CACHE_KEY = 'pengaturan_jurnal_map';
    protected const CACHE_TTL = 3600; // 1 jam

    /**
     * Alias statis/instance untuk memastikan seluruh pemetaan default jurnal tersedia di database.
     */
    public static function seedDefaults(): void
    {
        app(self::class)->ensureDefaultMappings();
    }

    /**
     * Pastikan seluruh kunci pemetaan jurnal default tersedia di database secara idempoten.
     */
    public function ensureDefaultMappings(): void
    {
        if (!Schema::hasTable('mst_pengaturan_jurnal') || !Schema::hasTable('mst_coa')) {
            return;
        }

        $existingKeys = MstPengaturanJurnal::query()
            ->pluck('grup', 'kunci');

        $gasGroupUpdated = MstPengaturanJurnal::query()
            ->whereIn('kunci', ['PEMBELIAN_AKUN_AKRUAL_GAS', 'UTILITAS_AKUN_SELISIH_GAS'])
            ->where('grup', '!=', 'UTILITAS_GAS')
            ->update(['grup' => 'UTILITAS_GAS', 'updated_at' => now()]);

        $potonganGroupUpdated = MstPengaturanJurnal::query()
            ->where('kunci', 'PEMBELIAN_POTONGAN_PELUNASAN')
            ->where('grup', '!=', 'BAYAR_HUTANG')
            ->update(['grup' => 'BAYAR_HUTANG', 'urutan' => 2, 'updated_at' => now()]);

        $legacyCoaMap = MstPengaturanJurnal::query()
            ->whereIn('kunci', [
                'KEUANGAN_BIAYA_ADMIN_BANK',
                'KEUANGAN_SELISIH_PEMBULATAN',
                'PEMBELIAN_AKUN_HUTANG',
                'PIUTANG_USAHA',
                'PENJUALAN_AKUN_DISKON',
                'HPP_WIP_AKUN_GAS',
            ])
            ->where('deleted_st', false)
            ->pluck('nilai_coa_id', 'kunci');

        $defaults = $this->defaultMappingDefinitions();
        $missing = array_filter(
            $defaults,
            static fn (array $item): bool => !$existingKeys->has($item['kunci'])
        );

        $createdAny = false;
        if (!empty($missing)) {
            $coas = MstCoa::query()
                ->where('deleted_st', false)
                ->pluck('coa_id', 'kode_akun');

            $akrualGasCoaId = $legacyCoaMap['HPP_WIP_AKUN_GAS'] ?? ($coas['2100'] ?? null);
            $inheritedCoaByKey = [
                'PEMBELIAN_AKUN_AKRUAL_GAS'      => $akrualGasCoaId,
                'BAYAR_HUTANG_AKUN_HUTANG'       => $legacyCoaMap['PEMBELIAN_AKUN_HUTANG'] ?? null,
                'BAYAR_HUTANG_BIAYA_ADMIN_BANK'  => $legacyCoaMap['KEUANGAN_BIAYA_ADMIN_BANK'] ?? null,
                'BAYAR_HUTANG_SELISIH_PEMBULATAN'=> $legacyCoaMap['KEUANGAN_SELISIH_PEMBULATAN'] ?? null,
                'BAYAR_PIUTANG_AKUN_PIUTANG'     => $legacyCoaMap['PIUTANG_USAHA'] ?? null,
                'BAYAR_PIUTANG_POTONGAN'         => $legacyCoaMap['PENJUALAN_AKUN_DISKON'] ?? null,
                'BAYAR_PIUTANG_BIAYA_ADMIN_BANK' => $legacyCoaMap['KEUANGAN_BIAYA_ADMIN_BANK'] ?? null,
                'BAYAR_PIUTANG_SELISIH_PEMBULATAN'=> $legacyCoaMap['KEUANGAN_SELISIH_PEMBULATAN'] ?? null,
            ];

            foreach ($missing as $item) {
                $coaId = $inheritedCoaByKey[$item['kunci']] ?? null;
                if (!$coaId && !empty($item['kode_akun_candidates'])) {
                    foreach ($item['kode_akun_candidates'] as $kode) {
                        if (isset($coas[$kode])) {
                            $coaId = $coas[$kode];
                            break;
                        }
                    }
                }

                $record = MstPengaturanJurnal::firstOrCreate(
                    ['kunci' => $item['kunci']],
                    [
                        'grup'         => $item['grup'],
                        'label'        => $item['label'],
                        'deskripsi'    => $item['deskripsi'],
                        'tipe_nilai'   => $item['tipe_nilai'],
                        'nilai_coa_id' => $item['tipe_nilai'] === 'COA' ? $coaId : null,
                        'nilai_text'   => $item['nilai_text'] ?? null,
                        'urutan'       => $item['urutan'],
                        'created_by'   => 'SYSTEM',
                        'updated_by'   => 'SYSTEM',
                        'active_st'    => true,
                        'deleted_st'   => false,
                        'version_no'   => 1,
                    ]
                );

                if ($record->wasRecentlyCreated) {
                    $createdAny = true;
                }
            }
        }

        $legacyDeleted = MstPengaturanJurnal::query()
            ->whereIn('kunci', ['KEUANGAN_BIAYA_ADMIN_BANK', 'KEUANGAN_SELISIH_PEMBULATAN'])
            ->delete();

        if ($gasGroupUpdated > 0 || $potonganGroupUpdated > 0 || $createdAny || $legacyDeleted > 0) {
            $this->clearCache();
        }
    }

    /**
     * Definisi pemetaan default untuk menjamin seluruh kunci kode layanan tersedia.
     *
     * @return array<int, array<string, mixed>>
     */
    protected function defaultMappingDefinitions(): array
    {
        return [
            // HPP WIP
            [
                'grup'                 => 'HPP_WIP',
                'kunci'                => 'HPP_WIP_AKUN_WIP',
                'label'                => 'Persediaan Hasil WIP / Curah (Debet)',
                'deskripsi'            => 'Akun penampung nilai kapitalisasi HPP Keripik Curah / WIP hasil produksi.',
                'tipe_nilai'           => 'COA',
                'kode_akun_candidates' => ['1151'],
                'urutan'               => 1,
            ],
            [
                'grup'                 => 'HPP_WIP',
                'kunci'                => 'HPP_WIP_AKUN_BAHAN',
                'label'                => 'Persediaan Bahan Baku Terpakai (Kredit)',
                'deskripsi'            => 'Pengeluaran bahan baku singkong mentah dari gudang bahan baku.',
                'tipe_nilai'           => 'COA',
                'kode_akun_candidates' => ['1150'],
                'urutan'               => 2,
            ],
            [
                'grup'                 => 'HPP_WIP',
                'kunci'                => 'HPP_WIP_AKUN_PENOLONG',
                'label'                => 'Persediaan Bahan Penolong Terpakai (Kredit)',
                'deskripsi'            => 'Pengeluaran minyak goreng, bumbu rendam, dan perenyah saat proses produksi WIP.',
                'tipe_nilai'           => 'COA',
                'kode_akun_candidates' => ['1153', '1150'],
                'urutan'               => 3,
            ],
            [
                'grup'                 => 'HPP_WIP',
                'kunci'                => 'HPP_WIP_AKUN_GAS',
                'label'                => 'Akrual Pemakaian Gas Alam CNG (Kredit)',
                'deskripsi'            => 'Akrual kewajiban pemakaian gas alam CNG harian pabrik sebelum tagihan terbit.',
                'tipe_nilai'           => 'COA',
                'kode_akun_candidates' => ['2100'],
                'urutan'               => 4,
            ],
            [
                'grup'                 => 'HPP_WIP',
                'kunci'                => 'HPP_WIP_AKUN_TENAGA_KERJA',
                'label'                => 'Upah Tenaga Kerja Langsung / BTKL (Kredit)',
                'deskripsi'            => 'Alokasi gaji dan upah borongan tim produksi penggorengan.',
                'tipe_nilai'           => 'COA',
                'kode_akun_candidates' => ['2102'],
                'urutan'               => 5,
            ],
            [
                'grup'       => 'HPP_WIP',
                'kunci'      => 'HPP_WIP_TEMPLATE_KET',
                'label'      => 'Template Keterangan Jurnal HPP WIP',
                'deskripsi'  => 'Format keterangan jurnal HPP WIP. Variabel: {tgl}, {shift}, {total_kg}, {lini}, {entitas}, {jml_spk}, {no_spk}.',
                'tipe_nilai' => 'TEXT',
                'nilai_text' => 'Biaya Produksi & HPP WIP {entitas} ({tgl}) - {jml_spk} SPK ({total_kg} kg WIP) [{no_spk}]',
                'urutan'     => 6,
            ],

            // HPP FG
            [
                'grup'                 => 'HPP_FG',
                'kunci'                => 'HPP_FG_AKUN_FG',
                'label'                => 'Persediaan Barang Jadi / FG (Debet)',
                'deskripsi'            => 'Kapitalisasi biaya pengemasan & HPP ke aset persediaan barang jadi.',
                'tipe_nilai'           => 'COA',
                'kode_akun_candidates' => ['1152', '1151'],
                'urutan'               => 1,
            ],
            [
                'grup'                 => 'HPP_FG',
                'kunci'                => 'HPP_FG_AKUN_WIP',
                'label'                => 'Persediaan WIP / Keripik Curah Terpakai (Kredit)',
                'deskripsi'            => 'Pengeluaran keripik curah / WIP yang masuk proses pengemasan.',
                'tipe_nilai'           => 'COA',
                'kode_akun_candidates' => ['1151'],
                'urutan'               => 2,
            ],
            [
                'grup'                 => 'HPP_FG',
                'kunci'                => 'HPP_FG_AKUN_KEMASAN',
                'label'                => 'Persediaan Bahan Kemasan & Dus (Kredit)',
                'deskripsi'            => 'Pemakaian plastik kemasan, karton box, lakban, dan bumbu sachet.',
                'tipe_nilai'           => 'COA',
                'kode_akun_candidates' => ['1153', '1154', '1150'],
                'urutan'               => 3,
            ],
            [
                'grup'                 => 'HPP_FG',
                'kunci'                => 'HPP_FG_AKUN_TENAGA_KERJA',
                'label'                => 'Upah Tenaga Kerja Kemas / BTKL (Kredit)',
                'deskripsi'            => 'Kewajiban upah tenaga kerja langsung / borongan personil pengemasan.',
                'tipe_nilai'           => 'COA',
                'kode_akun_candidates' => ['2102'],
                'urutan'               => 4,
            ],
            [
                'grup'                 => 'HPP_FG',
                'kunci'                => 'HPP_FG_AKUN_OVERHEAD',
                'label'                => 'Biaya Overhead Pengemasan (Kredit)',
                'deskripsi'            => 'Alokasi biaya penunjang operasional pengemasan barang jadi.',
                'tipe_nilai'           => 'COA',
                'kode_akun_candidates' => ['5103', '2100'],
                'urutan'               => 5,
            ],
            [
                'grup'       => 'HPP_FG',
                'kunci'      => 'HPP_FG_TEMPLATE_KET',
                'label'      => 'Template Keterangan Jurnal HPP FG',
                'deskripsi'  => 'Format keterangan jurnal HPP FG. Variabel: {tgl}, {barang_jadi}, {hasil_karton}, {hasil_pcs}, {batch_no}, {no_pack}, {no_spk}, {entitas}, {jml_dok}.',
                'tipe_nilai' => 'TEXT',
                'nilai_text' => 'Biaya Pengemasan & HPP FG ({tgl}) - {barang_jadi} ({hasil_karton} karton / {hasil_pcs} pcs)',
                'urutan'     => 6,
            ],

            // PEMBELIAN (GRN) & PAJAK
            [
                'grup'                 => 'PEMBELIAN',
                'kunci'                => 'PEMBELIAN_AKUN_PERSEDIAAN',
                'label'                => 'Persediaan Bahan Baku Masuk (Debet)',
                'deskripsi'            => 'Penerimaan stok bahan baku utama dari faktur pembelian supplier.',
                'tipe_nilai'           => 'COA',
                'kode_akun_candidates' => ['1150'],
                'urutan'               => 1,
            ],
            [
                'grup'                 => 'PEMBELIAN',
                'kunci'                => 'PEMBELIAN_AKUN_PENOLONG',
                'label'                => 'Persediaan Bahan Penolong & Kemasan (Debet)',
                'deskripsi'            => 'Penerimaan bahan penolong, minyak, bumbu, plastik, dan karton kemasan.',
                'tipe_nilai'           => 'COA',
                'kode_akun_candidates' => ['1153', '1150'],
                'urutan'               => 2,
            ],
            [
                'grup'                 => 'PEMBELIAN',
                'kunci'                => 'PEMBELIAN_AKUN_ONGKIR',
                'label'                => 'Biaya Ongkos Angkut / Kirim Pembelian (Debet)',
                'deskripsi'            => 'Beban ekspedisi pengiriman yang ditagihkan supplier pada faktur pembelian.',
                'tipe_nilai'           => 'COA',
                'kode_akun_candidates' => ['6112'],
                'urutan'               => 3,
            ],
            [
                'grup'                 => 'PEMBELIAN',
                'kunci'                => 'PEMBELIAN_AKUN_HUTANG',
                'label'                => 'Hutang Usaha ke Supplier (Kredit)',
                'deskripsi'            => 'Kewajiban pembayaran tagihan faktur pembelian atau utilitas ke supplier.',
                'tipe_nilai'           => 'COA',
                'kode_akun_candidates' => ['2100'],
                'urutan'               => 4,
            ],
            [
                'grup'                 => 'PEMBELIAN',
                'kunci'                => 'PEMBELIAN_AKUN_UANG_MUKA',
                'label'                => 'Penyelesaian Uang Muka Pembelian / DP (Kredit)',
                'deskripsi'            => 'Pengurang kewajiban hutang dari saldo uang muka yang telah dibayarkan.',
                'tipe_nilai'           => 'COA',
                'kode_akun_candidates' => ['1122'],
                'urutan'               => 5,
            ],
            [
                'grup'                 => 'PEMBELIAN',
                'kunci'                => 'PEMBELIAN_AKUN_PPN_MASUKAN',
                'label'                => 'PPN Masukan Pembelian (Debet)',
                'deskripsi'            => 'Akun pajak masukan default dari faktur pembelian dan tagihan utilitas.',
                'tipe_nilai'           => 'COA',
                'kode_akun_candidates' => ['1130'],
                'urutan'               => 6,
            ],
            [
                'grup'                 => 'PEMBELIAN',
                'kunci'                => 'PEMBELIAN_AKUN_PPH_21',
                'label'                => 'Potongan Pajak PPh Pasal 21 (Kredit)',
                'deskripsi'            => 'Akun hutang pajak PPh 21 atas jasa atau tenaga ahli pada faktur pembelian/tagihan.',
                'tipe_nilai'           => 'COA',
                'kode_akun_candidates' => ['2104', '2105'],
                'urutan'               => 7,
            ],
            [
                'grup'                 => 'PEMBELIAN',
                'kunci'                => 'PEMBELIAN_AKUN_PPH_22',
                'label'                => 'Potongan Pajak PPh Pasal 22 (Kredit)',
                'deskripsi'            => 'Akun potongan pajak PPh pasal 22 pada faktur pembelian supplier.',
                'tipe_nilai'           => 'COA',
                'kode_akun_candidates' => ['2107', '2105'],
                'urutan'               => 8,
            ],
            [
                'grup'                 => 'PEMBELIAN',
                'kunci'                => 'PEMBELIAN_AKUN_PPH_23',
                'label'                => 'Potongan Pajak PPh Pasal 23 (Kredit)',
                'deskripsi'            => 'Akun potongan pajak PPh pasal 23 atas pembelian jasa atau sewa.',
                'tipe_nilai'           => 'COA',
                'kode_akun_candidates' => ['2105'],
                'urutan'               => 9,
            ],
            [
                'grup'                 => 'PEMBELIAN',
                'kunci'                => 'PEMBELIAN_AKUN_PPH_4_2',
                'label'                => 'Potongan Pajak PPh Pasal 4(2) Final (Kredit)',
                'deskripsi'            => 'Akun hutang pajak PPh 4(2) final atas sewa atau jasa konstruksi.',
                'tipe_nilai'           => 'COA',
                'kode_akun_candidates' => ['2105'],
                'urutan'               => 10,
            ],
            [
                'grup'       => 'PEMBELIAN',
                'kunci'      => 'PEMBELIAN_TEMPLATE_KET',
                'label'      => 'Template Keterangan Jurnal Pembelian',
                'deskripsi'  => 'Format keterangan baris jurnal pembelian. Variabel: {supplier}, {qty}, {satuan}, {nama_barang}, {harga}, {no_faktur}.',
                'tipe_nilai' => 'TEXT',
                'nilai_text' => '{supplier} - {qty} {satuan} {nama_barang} @{harga}',
                'urutan'     => 11,
            ],

            // TAGIHAN GAS (CNG)
            [
                'grup'                 => 'UTILITAS_GAS',
                'kunci'                => 'PEMBELIAN_AKUN_AKRUAL_GAS',
                'label'                => 'Akrual Tagihan Gas CNG Bulanan (Debet)',
                'deskripsi'            => 'Akun penampung akrual pemakaian gas CNG harian yang dibalik saat verifikasi tagihan bulanan.',
                'tipe_nilai'           => 'COA',
                'kode_akun_candidates' => ['2100'],
                'urutan'               => 1,
            ],
            [
                'grup'                 => 'UTILITAS_GAS',
                'kunci'                => 'UTILITAS_AKUN_SELISIH_GAS',
                'label'                => 'Selisih Penyesuaian Tagihan Gas CNG',
                'deskripsi'            => 'Akun selisih antara estimasi akrual harian gas dengan realisasi tagihan bulanan vendor.',
                'tipe_nilai'           => 'COA',
                'kode_akun_candidates' => ['5102'],
                'urutan'               => 2,
            ],
            [
                'grup'       => 'UTILITAS_GAS',
                'kunci'      => 'UTILITAS_GAS_TEMPLATE_KET',
                'label'      => 'Template Keterangan Jurnal Tagihan Gas (CNG)',
                'deskripsi'  => 'Format keterangan baris jurnal tagihan gas CNG. Variabel: {periode}, {pabrik}, {no_faktur}, {supplier}.',
                'tipe_nilai' => 'TEXT',
                'nilai_text' => '{periode} ({pabrik}) - {no_faktur} - {supplier}',
                'urutan'     => 3,
            ],

            // PENJUALAN & PIUTANG
            [
                'grup'                 => 'PENJUALAN',
                'kunci'                => 'PIUTANG_USAHA',
                'label'                => 'Piutang Usaha / Dagang Pelanggan (Debet)',
                'deskripsi'            => 'Akun piutang usaha yang didebetkan saat faktur penjualan terbit dan dikreditkan saat pelunasan piutang.',
                'tipe_nilai'           => 'COA',
                'kode_akun_candidates' => ['1120', '1103'],
                'urutan'               => 1,
            ],
            [
                'grup'                 => 'PENJUALAN',
                'kunci'                => 'PENJUALAN_AKUN_DISKON',
                'label'                => 'Potongan Penjualan (Debet)',
                'deskripsi'            => 'Akun pengurang pendapatan atas diskon atau potongan penjualan pada faktur pelanggan.',
                'tipe_nilai'           => 'COA',
                'kode_akun_candidates' => ['4102', '4101'],
                'urutan'               => 2,
            ],
            [
                'grup'                 => 'PENJUALAN',
                'kunci'                => 'PENJUALAN_AKUN_PENDAPATAN',
                'label'                => 'Pendapatan Penjualan (Kredit)',
                'deskripsi'            => 'Akun pengakuan pendapatan penjualan barang jadi dari faktur penjualan pelanggan.',
                'tipe_nilai'           => 'COA',
                'kode_akun_candidates' => ['4100'],
                'urutan'               => 3,
            ],
            [
                'grup'                 => 'PENJUALAN',
                'kunci'                => 'PENJUALAN_AKUN_PPN_KELUARAN',
                'label'                => 'PPN Keluaran 11% (Kredit)',
                'deskripsi'            => 'Akun kewajiban pajak pertambahan nilai (PPN Keluaran) yang dipungut dari faktur penjualan.',
                'tipe_nilai'           => 'COA',
                'kode_akun_candidates' => ['2201', '2103'],
                'urutan'               => 4,
            ],
            [
                'grup'                 => 'PENJUALAN',
                'kunci'                => 'PENJUALAN_AKUN_HPP',
                'label'                => 'Harga Pokok Penjualan / HPP (Debet)',
                'deskripsi'            => 'Pengakuan beban pokok penjualan saat barang jadi dikirim dan ditagihkan ke pelanggan.',
                'tipe_nilai'           => 'COA',
                'kode_akun_candidates' => ['5000', '5100'],
                'urutan'               => 5,
            ],
            [
                'grup'                 => 'PENJUALAN',
                'kunci'                => 'PENJUALAN_AKUN_PERSEDIAAN_FG',
                'label'                => 'Persediaan Barang Jadi Keluar (Kredit)',
                'deskripsi'            => 'Pengurangan nilai persediaan barang jadi (FG) dari gudang saat penjualan terealisasi.',
                'tipe_nilai'           => 'COA',
                'kode_akun_candidates' => ['1152', '1151'],
                'urutan'               => 6,
            ],
            [
                'grup'                 => 'PENJUALAN',
                'kunci'                => 'PENJUALAN_AKUN_RETUR',
                'label'                => 'Retur Penjualan (Debet)',
                'deskripsi'            => 'Akun pencatatan pengembalian barang atau retur penjualan dari pelanggan.',
                'tipe_nilai'           => 'COA',
                'kode_akun_candidates' => ['4101', '4100'],
                'urutan'               => 7,
            ],
            [
                'grup'                 => 'PENJUALAN',
                'kunci'                => 'PENJUALAN_AKUN_PPH',
                'label'                => 'Pajak PPh Penjualan (Debet)',
                'deskripsi'            => 'Akun pajak PPh (dibayar dimuka / dipotong customer) pada faktur penjualan; mengikuti Master Pajak.',
                'tipe_nilai'           => 'COA',
                'kode_akun_candidates' => ['1132', '1131', '1130', '2105'],
                'urutan'               => 8,
            ],
            [
                'grup'       => 'PENJUALAN',
                'kunci'      => 'PENJUALAN_TEMPLATE_KET',
                'label'      => 'Template Keterangan Jurnal Penjualan',
                'deskripsi'  => 'Format keterangan baris jurnal penjualan. Variabel: {no_faktur}, {customer}, {no_so}, {tgl_faktur}, {periode}.',
                'tipe_nilai' => 'TEXT',
                'nilai_text' => '{no_faktur} - {customer}',
                'urutan'     => 10,
            ],

            // ADJUSTMENT / PENYESUAIAN STOK
            [
                'grup'                 => 'ADJUSTMENT_STOK',
                'kunci'                => 'ADJUSTMENT_AKUN_SELISIH_DEFISIT',
                'label'                => 'Beban Selisih Opname / Penyusutan Stok (Debet)',
                'deskripsi'            => 'Akun beban penyesuaian persediaan saat terjadi defisit atau penyusutan stok gudang.',
                'tipe_nilai'           => 'COA',
                'kode_akun_candidates' => ['6110', '6108'],
                'urutan'               => 1,
            ],
            [
                'grup'                 => 'ADJUSTMENT_STOK',
                'kunci'                => 'ADJUSTMENT_AKUN_SELISIH_SURPLUS',
                'label'                => 'Pendapatan Selisih Opname / Surplus Stok (Kredit)',
                'deskripsi'            => 'Akun penampung selisih lebih saat terjadi surplus stok opname gudang.',
                'tipe_nilai'           => 'COA',
                'kode_akun_candidates' => ['6114', '6110'],
                'urutan'               => 2,
            ],

            // TRANSFER ANTAR-GUDANG LINTAS ENTITAS
            [
                'grup'                 => 'TRANSFER_GUDANG',
                'kunci'                => 'TRANSFER_AKUN_ANTAR_ENTITAS',
                'label'                => 'Akun Perantara Mutasi Antar Entitas (MFI / BMB)',
                'deskripsi'            => 'Akun piutang/hutang perantara saat terjadi transfer stok lintas entitas hukum (MFI <-> BMB).',
                'tipe_nilai'           => 'COA',
                'kode_akun_candidates' => ['1121', '2101', '2100'],
                'urutan'               => 1,
            ],

            // BUKTI KAS KELUAR OPERASIONAL (BKK)
            [
                'grup'                 => 'BKK_OPERASIONAL',
                'kunci'                => 'BKK_AKUN_BEBAN_DEFAULT',
                'label'                => 'Akun Beban Default / Fallback (Debet)',
                'deskripsi'            => 'Akun beban cadangan (debet) bila kategori pengeluaran BKK belum memiliki COA beban default.',
                'tipe_nilai'           => 'COA',
                'kode_akun_candidates' => ['6108', '6110'],
                'urutan'               => 1,
            ],
            [
                'grup'                 => 'BKK_OPERASIONAL',
                'kunci'                => 'BKK_AKUN_KAS_DEFAULT',
                'label'                => 'Akun Kas / Bank Default (Kredit)',
                'deskripsi'            => 'Akun kas/bank cadangan (kredit) bila sumber kas/bank pada transaksi BKK belum terpetakan ke COA.',
                'tipe_nilai'           => 'COA',
                'kode_akun_candidates' => ['1104', '1100'],
                'urutan'               => 2,
            ],
            [
                'grup'       => 'BKK_OPERASIONAL',
                'kunci'      => 'BKK_TEMPLATE_KET',
                'label'      => 'Template Keterangan Jurnal BKK',
                'deskripsi'  => 'Format keterangan baris jurnal BKK (Debet & Kredit). Variabel: {uraian}, {kategori}, {penerima}, {no_bkk}, {kas_bank}.',
                'tipe_nilai' => 'TEXT',
                'nilai_text' => '{uraian}',
                'urutan'     => 3,
            ],

            // BUKTI KAS MASUK KASIR (BKM)
            [
                'grup'                 => 'BKM_KASIR',
                'kunci'                => 'BKM_AKUN_KAS_DEFAULT',
                'label'                => 'Akun Kas / Bank Default (Debet)',
                'deskripsi'            => 'Akun kas/bank cadangan (debet) bila rekening kas/bank tujuan BKM belum terpetakan ke COA.',
                'tipe_nilai'           => 'COA',
                'kode_akun_candidates' => ['1103', '1100'],
                'urutan'               => 1,
            ],
            [
                'grup'                 => 'BKM_KASIR',
                'kunci'                => 'BKM_AKUN_KREDIT_DEFAULT',
                'label'                => 'Akun Lawan Default / Fallback (Kredit)',
                'deskripsi'            => 'Akun lawan cadangan (kredit) bila kategori penerimaan BKM (selain Pelunasan Piutang) belum memiliki COA default.',
                'tipe_nilai'           => 'COA',
                'kode_akun_candidates' => ['6114', '4100'],
                'urutan'               => 2,
            ],
            [
                'grup'       => 'BKM_KASIR',
                'kunci'      => 'BKM_TEMPLATE_KET',
                'label'      => 'Template Keterangan Jurnal BKM',
                'deskripsi'  => 'Format keterangan baris jurnal BKM (Debet & Kredit). Variabel: {uraian}, {kategori}, {penyetor}, {no_bkm}, {kas_bank}.',
                'tipe_nilai' => 'TEXT',
                'nilai_text' => '{uraian}',
                'urutan'     => 3,
            ],

            // BAYAR HUTANG SUPPLIER (AP)
            [
                'grup'                 => 'BAYAR_HUTANG',
                'kunci'                => 'BAYAR_HUTANG_AKUN_HUTANG',
                'label'                => 'Hutang Usaha yang Dilunasi (Debet)',
                'deskripsi'            => 'Akun hutang usaha supplier yang didebet saat pembayaran / pelunasan hutang.',
                'tipe_nilai'           => 'COA',
                'kode_akun_candidates' => ['2100'],
                'urutan'               => 1,
            ],
            [
                'grup'                 => 'BAYAR_HUTANG',
                'kunci'                => 'PEMBELIAN_POTONGAN_PELUNASAN',
                'label'                => 'Potongan / Diskon Pelunasan Pembelian (Kredit)',
                'deskripsi'            => 'Akun pengurang pembayaran atau potongan tunai saat pelunasan hutang usaha ke supplier.',
                'tipe_nilai'           => 'COA',
                'kode_akun_candidates' => ['4200', '5000'],
                'urutan'               => 2,
            ],
            [
                'grup'                 => 'BAYAR_HUTANG',
                'kunci'                => 'BAYAR_HUTANG_BIAYA_ADMIN_BANK',
                'label'                => 'Biaya Administrasi Bank AP (Debet)',
                'deskripsi'            => 'Beban biaya transfer antar bank atau admin bank saat pelunasan hutang supplier.',
                'tipe_nilai'           => 'COA',
                'kode_akun_candidates' => ['6109', '6108'],
                'urutan'               => 3,
            ],
            [
                'grup'                 => 'BAYAR_HUTANG',
                'kunci'                => 'BAYAR_HUTANG_SELISIH_PEMBULATAN',
                'label'                => 'Selisih Pembulatan AP (Penyesuaian)',
                'deskripsi'            => 'Akun penampung selisih pembulatan nominal saat pelunasan hutang supplier.',
                'tipe_nilai'           => 'COA',
                'kode_akun_candidates' => ['6110', '4200'],
                'urutan'               => 4,
            ],
            [
                'grup'       => 'BAYAR_HUTANG',
                'kunci'      => 'BAYAR_HUTANG_TEMPLATE_KET',
                'label'      => 'Template Keterangan Jurnal Bayar Hutang (AP)',
                'deskripsi'  => 'Format keterangan baris jurnal pelunasan hutang supplier. Variabel: {bkk_no}, {supplier}, {faktur}, {kas_bank}.',
                'tipe_nilai' => 'TEXT',
                'nilai_text' => '{bkk_no} - {supplier} ({faktur})',
                'urutan'     => 5,
            ],

            // TERIMA PEMBAYARAN CUSTOMER (AR)
            [
                'grup'                 => 'BAYAR_PIUTANG',
                'kunci'                => 'BAYAR_PIUTANG_AKUN_PIUTANG',
                'label'                => 'Piutang Usaha yang Dilunasi (Kredit)',
                'deskripsi'            => 'Akun piutang usaha customer yang dikredit saat penerimaan pembayaran piutang.',
                'tipe_nilai'           => 'COA',
                'kode_akun_candidates' => ['1120', '1103'],
                'urutan'               => 1,
            ],
            [
                'grup'                 => 'BAYAR_PIUTANG',
                'kunci'                => 'BAYAR_PIUTANG_POTONGAN',
                'label'                => 'Potongan Pelunasan Penjualan (Debet)',
                'deskripsi'            => 'Akun pengurang pembayaran atau potongan tunai saat penerimaan pelunasan piutang customer.',
                'tipe_nilai'           => 'COA',
                'kode_akun_candidates' => ['4102', '4101'],
                'urutan'               => 2,
            ],
            [
                'grup'                 => 'BAYAR_PIUTANG',
                'kunci'                => 'BAYAR_PIUTANG_BIAYA_ADMIN_BANK',
                'label'                => 'Biaya Administrasi Bank AR (Debet)',
                'deskripsi'            => 'Beban biaya transfer atau potongan admin bank saat penerimaan pembayaran customer.',
                'tipe_nilai'           => 'COA',
                'kode_akun_candidates' => ['6109', '6108'],
                'urutan'               => 3,
            ],
            [
                'grup'                 => 'BAYAR_PIUTANG',
                'kunci'                => 'BAYAR_PIUTANG_SELISIH_PEMBULATAN',
                'label'                => 'Selisih Pembulatan AR (Penyesuaian)',
                'deskripsi'            => 'Akun penampung selisih pembulatan nominal saat penerimaan pelunasan piutang customer.',
                'tipe_nilai'           => 'COA',
                'kode_akun_candidates' => ['6110', '4200'],
                'urutan'               => 4,
            ],
            [
                'grup'       => 'BAYAR_PIUTANG',
                'kunci'      => 'BAYAR_PIUTANG_TEMPLATE_KET',
                'label'      => 'Template Keterangan Jurnal Terima Pembayaran (AR)',
                'deskripsi'  => 'Format keterangan baris jurnal penerimaan pembayaran customer. Variabel: {bkm_no}, {customer}, {faktur}, {kas_bank}.',
                'tipe_nilai' => 'TEXT',
                'nilai_text' => '{bkm_no} - {customer} ({faktur})',
                'urutan'     => 5,
            ],
        ];
    }

    /**
     * Ambil seluruh konfigurasi pemetaan jurnal yang dikelompokkan berdasarkan grup.
     */
    public function getAllGrouped(): Collection
    {
        return MstPengaturanJurnal::active()
            ->with('coa')
            ->orderBy('grup')
            ->orderBy('urutan')
            ->get()
            ->groupBy('grup');
    }

    /**
     * Dapatkan kode akun COA berdasarkan kunci setting (dengan fallback kode default).
     */
    public function getCoaKode(string $kunci, string $defaultKode): string
    {
        $map = $this->getSettingsMap();
        if (isset($map[$kunci]['coa_kode']) && !empty($map[$kunci]['coa_kode'])) {
            return $map[$kunci]['coa_kode'];
        }

        return $defaultKode;
    }

    /**
     * Dapatkan ID COA berdasarkan kunci setting.
     */
    public function getCoaId(string $kunci, ?int $defaultCoaId = null): ?int
    {
        $map = $this->getSettingsMap();
        if (isset($map[$kunci]['coa_id']) && !empty($map[$kunci]['coa_id'])) {
            return (int) $map[$kunci]['coa_id'];
        }

        return $defaultCoaId;
    }

    /**
     * Dapatkan format template teks/keterangan berdasarkan kunci setting.
     */
    public function getTemplate(string $kunci, string $defaultTemplate): string
    {
        $map = $this->getSettingsMap();
        if (isset($map[$kunci]['text']) && !empty(trim($map[$kunci]['text']))) {
            return trim($map[$kunci]['text']);
        }

        return $defaultTemplate;
    }

    /**
     * Render template teks dengan array pengganti (placeholder).
     */
    public function renderTemplate(string $kunci, string $defaultTemplate, array $replacements = []): string
    {
        $template = $this->getTemplate($kunci, $defaultTemplate);
        foreach ($replacements as $key => $val) {
            $template = str_replace('{' . $key . '}', (string) $val, $template);
        }
        return $template;
    }

    /**
     * Simpan pembaruan pengaturan jurnal secara massal termasuk urutan template baris.
     */
    public function updateBatch(array $payload, array $urutan = [], ?User $user = null): void
    {
        DB::transaction(function () use ($payload, $urutan, $user) {
            $actor = $user?->name ?? 'SYSTEM';

            foreach ($payload as $kunci => $val) {
                $setting = MstPengaturanJurnal::where('kunci', $kunci)
                    ->where('deleted_st', false)
                    ->first();

                if (!$setting) {
                    continue;
                }

                if ($setting->tipe_nilai === 'COA') {
                    $setting->nilai_coa_id = !empty($val) ? (int) $val : null;
                } else {
                    $setting->nilai_text = !empty(trim($val)) ? trim($val) : null;
                }

                if (isset($urutan[$kunci])) {
                    $setting->urutan = (int) $urutan[$kunci];
                }

                $setting->updated_by = $actor;
                $setting->version_no = ((int) ($setting->version_no ?? 1)) + 1;
                $setting->save();
            }

            // Perbarui urutan untuk kunci yang tidak ada di payload (misal hanya urutan diubah)
            foreach ($urutan as $kunci => $seq) {
                if (!isset($payload[$kunci])) {
                    MstPengaturanJurnal::where('kunci', $kunci)
                        ->where('deleted_st', false)
                        ->update([
                            'urutan'     => (int) $seq,
                            'updated_by' => $actor,
                            'updated_at' => now(),
                        ]);
                }
            }

            Cache::forget(self::CACHE_KEY);
        });
    }

    /**
     * Urutkan array baris jurnal (keyed by setting kunci) sesuai urutan konfigurasi di database.
     */
    public function orderEntries(string $grup, array $keyedEntries): array
    {
        $records = MstPengaturanJurnal::active()
            ->where('grup', $grup)
            ->where('tipe_nilai', 'COA')
            ->orderBy('urutan')
            ->get();

        $ordered = [];
        $usedKeys = [];

        foreach ($records as $r) {
            if (isset($keyedEntries[$r->kunci]) && $keyedEntries[$r->kunci] !== null) {
                $ordered[] = $keyedEntries[$r->kunci];
                $usedKeys[$r->kunci] = true;
            }
        }

        // Masukkan entri lain yang tidak memiliki kunci setting langsung
        foreach ($keyedEntries as $k => $entry) {
            if (!isset($usedKeys[$k]) && $entry !== null) {
                $ordered[] = $entry;
            }
        }

        return $ordered;
    }

    /**
     * Ambil peta setting ber-cache untuk efisiensi transaksi harian.
     */
    protected function getSettingsMap(): array
    {
        return Cache::remember(self::CACHE_KEY, self::CACHE_TTL, function () {
            $records = MstPengaturanJurnal::active()
                ->with('coa')
                ->orderBy('urutan')
                ->get();

            $map = [];
            foreach ($records as $r) {
                $map[$r->kunci] = [
                    'tipe'     => $r->tipe_nilai,
                    'coa_id'   => $r->nilai_coa_id,
                    'coa_kode' => $r->coa?->kode_akun,
                    'coa_nama' => $r->coa?->nama_akun,
                    'text'     => $r->nilai_text,
                    'urutan'   => $r->urutan,
                ];
            }
            return $map;
        });
    }

    /**
     * Bersihkan cache secara eksplisit.
     */
    public function clearCache(): void
    {
        Cache::forget(self::CACHE_KEY);
    }
}
