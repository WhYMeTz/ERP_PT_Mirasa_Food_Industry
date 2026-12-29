<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Pastikan akun 4102 - Potongan Penjualan ada di mst_coa (saldo normal DEBET, sama seperti 4101 Retur Penjualan)
        $coa4102Id = null;
        if (Schema::hasTable('mst_coa')) {
            $existing4102 = DB::table('mst_coa')->where('kode_akun', '4102')->first();

            if ($existing4102) {
                $coa4102Id = $existing4102->coa_id;
                DB::table('mst_coa')
                    ->where('coa_id', $coa4102Id)
                    ->update([
                        'nama_akun'       => 'Potongan Penjualan',
                        'kategori_akun'   => 'PENDAPATAN',
                        'sub_kategori'    => 'PENDAPATAN UTAMA',
                        'posisi_keuangan' => 'LABA/RUGI',
                        'saldo_normal'    => 'DEBET',
                        'active_st'       => true,
                        'deleted_st'      => false,
                        'deleted_at'      => null,
                        'deleted_by'      => null,
                        'updated_by'      => 'SYSTEM',
                        'updated_at'      => now(),
                    ]);
            } else {
                $coa4102Id = DB::table('mst_coa')->insertGetId([
                    'kode_akun'       => '4102',
                    'nama_akun'       => 'Potongan Penjualan',
                    'kategori_akun'   => 'PENDAPATAN',
                    'sub_kategori'    => 'PENDAPATAN UTAMA',
                    'posisi_keuangan' => 'LABA/RUGI',
                    'saldo_normal'    => 'DEBET',
                    'saldo_awal'      => 0,
                    'saldo_berjalan'  => 0,
                    'is_kas_bank'     => false,
                    'keterangan'      => 'Potongan atau diskon penjualan kepada pelanggan',
                    'created_by'      => 'SYSTEM',
                    'updated_by'      => 'SYSTEM',
                    'active_st'       => true,
                    'deleted_st'      => false,
                    'version_no'      => 1,
                    'created_at'      => now(),
                    'updated_at'      => now(),
                ], 'coa_id');
            }
        }

        // 2. Update PENJUALAN_AKUN_DISKON agar menunjuk ke 4102 & tambahkan PENJUALAN_AKUN_PPH
        if (Schema::hasTable('mst_pengaturan_jurnal')) {
            if ($coa4102Id) {
                DB::table('mst_pengaturan_jurnal')
                    ->where('kunci', 'PENJUALAN_AKUN_DISKON')
                    ->update([
                        'nilai_coa_id' => $coa4102Id,
                        'updated_by'   => 'SYSTEM',
                        'updated_at'   => now(),
                    ]);
            }

            if (DB::table('mst_pengaturan_jurnal')->where('kunci', 'PENJUALAN_AKUN_PPH')->doesntExist()) {
                $coaPphId = null;
                if (Schema::hasTable('mst_coa')) {
                    foreach (['1132', '1131', '1130', '2105'] as $kode) {
                        $foundId = DB::table('mst_coa')
                            ->where('kode_akun', $kode)
                            ->where('deleted_st', false)
                            ->value('coa_id');
                        if ($foundId) {
                            $coaPphId = $foundId;
                            break;
                        }
                    }
                }

                DB::table('mst_pengaturan_jurnal')->insert([
                    'grup'         => 'PENJUALAN',
                    'kunci'        => 'PENJUALAN_AKUN_PPH',
                    'label'        => 'Pajak PPh Penjualan (Debet)',
                    'deskripsi'    => 'Akun pajak PPh (dibayar dimuka / dipotong customer) pada faktur penjualan; mengikuti Master Pajak.',
                    'tipe_nilai'   => 'COA',
                    'nilai_coa_id' => $coaPphId,
                    'nilai_text'   => null,
                    'urutan'       => 8,
                    'created_by'   => 'SYSTEM',
                    'updated_by'   => 'SYSTEM',
                    'active_st'    => true,
                    'deleted_st'   => false,
                    'version_no'   => 1,
                    'created_at'   => now(),
                    'updated_at'   => now(),
                ]);
            }
        }

        // 3. Nonaktifkan data test PPN-TEST di mst_pajak
        if (Schema::hasTable('mst_pajak')) {
            DB::table('mst_pajak')
                ->where('pajak_cd', 'PPN-TEST')
                ->update([
                    'active_st'  => false,
                    'deleted_st' => true,
                    'deleted_at' => now(),
                    'deleted_by' => 'SYSTEM',
                    'updated_by' => 'SYSTEM',
                    'updated_at' => now(),
                ]);
        }

        // 4. Tambah kolom pajak_id, pph_id, pph_persen, pph_nominal pada dat_so_hdr
        if (Schema::hasTable('dat_so_hdr')) {
            Schema::table('dat_so_hdr', function (Blueprint $table) {
                if (!Schema::hasColumn('dat_so_hdr', 'pajak_id')) {
                    $table->unsignedBigInteger('pajak_id')->nullable()->after('ppn_nominal');
                }
                if (!Schema::hasColumn('dat_so_hdr', 'pph_id')) {
                    $table->unsignedBigInteger('pph_id')->nullable()->after('pajak_id');
                }
                if (!Schema::hasColumn('dat_so_hdr', 'pph_persen')) {
                    $table->decimal('pph_persen', 8, 4)->default(0)->after('pph_id');
                }
                if (!Schema::hasColumn('dat_so_hdr', 'pph_nominal')) {
                    $table->decimal('pph_nominal', 16, 4)->default(0)->after('pph_persen');
                }
            });
        }

        // 5. Tambah kolom pajak_id, pph_id, pph_persen, pph_nominal pada dat_faktur_hdr
        if (Schema::hasTable('dat_faktur_hdr')) {
            Schema::table('dat_faktur_hdr', function (Blueprint $table) {
                if (!Schema::hasColumn('dat_faktur_hdr', 'pajak_id')) {
                    $table->unsignedBigInteger('pajak_id')->nullable()->after('ppn_nominal');
                }
                if (!Schema::hasColumn('dat_faktur_hdr', 'pph_id')) {
                    $table->unsignedBigInteger('pph_id')->nullable()->after('pajak_id');
                }
                if (!Schema::hasColumn('dat_faktur_hdr', 'pph_persen')) {
                    $table->decimal('pph_persen', 8, 4)->default(0)->after('pph_id');
                }
                if (!Schema::hasColumn('dat_faktur_hdr', 'pph_nominal')) {
                    $table->decimal('pph_nominal', 16, 4)->default(0)->after('pph_persen');
                }
            });
        }

        // 6. Tambah kolom pajak_id pada dat_so_dtl
        if (Schema::hasTable('dat_so_dtl')) {
            Schema::table('dat_so_dtl', function (Blueprint $table) {
                if (!Schema::hasColumn('dat_so_dtl', 'pajak_id')) {
                    $table->unsignedBigInteger('pajak_id')->nullable()->after('ppn_nominal');
                }
            });
        }

        // 7. Tambah kolom pajak_id, diskon_persen, potongan_nominal pada dat_faktur_dtl
        if (Schema::hasTable('dat_faktur_dtl')) {
            Schema::table('dat_faktur_dtl', function (Blueprint $table) {
                if (!Schema::hasColumn('dat_faktur_dtl', 'pajak_id')) {
                    $table->unsignedBigInteger('pajak_id')->nullable()->after('ppn_nominal');
                }
                if (!Schema::hasColumn('dat_faktur_dtl', 'diskon_persen')) {
                    $table->decimal('diskon_persen', 8, 4)->default(0)->after('harga_satuan');
                }
                if (!Schema::hasColumn('dat_faktur_dtl', 'potongan_nominal')) {
                    $table->decimal('potongan_nominal', 16, 4)->default(0)->after('diskon_nominal');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('dat_so_hdr')) {
            Schema::table('dat_so_hdr', function (Blueprint $table) {
                foreach (['pph_nominal', 'pph_persen', 'pph_id', 'pajak_id'] as $col) {
                    if (Schema::hasColumn('dat_so_hdr', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }

        if (Schema::hasTable('dat_faktur_hdr')) {
            Schema::table('dat_faktur_hdr', function (Blueprint $table) {
                foreach (['pph_nominal', 'pph_persen', 'pph_id', 'pajak_id'] as $col) {
                    if (Schema::hasColumn('dat_faktur_hdr', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }

        if (Schema::hasTable('dat_so_dtl')) {
            Schema::table('dat_so_dtl', function (Blueprint $table) {
                if (Schema::hasColumn('dat_so_dtl', 'pajak_id')) {
                    $table->dropColumn('pajak_id');
                }
            });
        }

        if (Schema::hasTable('dat_faktur_dtl')) {
            Schema::table('dat_faktur_dtl', function (Blueprint $table) {
                foreach (['potongan_nominal', 'diskon_persen', 'pajak_id'] as $col) {
                    if (Schema::hasColumn('dat_faktur_dtl', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
    }
};
