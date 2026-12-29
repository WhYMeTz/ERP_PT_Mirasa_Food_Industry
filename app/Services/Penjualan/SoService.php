<?php

namespace App\Services\Penjualan;

use App\Models\Gudang\DatStokBatch;
use App\Models\Akuntansi\DatJurnalHdr;
use App\Models\MasterData\MstCustomer;
use App\Models\MasterData\MstPajak;
use App\Models\Penjualan\DatFakturHdr;
use App\Models\Penjualan\DatSoDtl;
use App\Models\Penjualan\DatSoHdr;
use App\Models\Penjualan\DatSoReturDtl;
use App\Models\Penjualan\DatSoReturHdr;
use App\Models\User;
use App\Services\Common\CodeGeneratorService;
use App\Services\Gudang\StokService;
use App\Services\Akuntansi\JurnalService;
use App\Services\Akuntansi\PengaturanJurnalService;
use Carbon\Carbon;
use Exception;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class SoService
{
    public function __construct(
        protected CodeGeneratorService $codeGenerator,
        protected StokService $stokService,
        protected ?JurnalService $jurnalService = null,
        protected ?PengaturanJurnalService $pengaturanJurnalService = null
    ) {}

    protected function getJurnalService(): JurnalService
    {
        return $this->jurnalService ?? app(JurnalService::class);
    }

    protected function getPengaturanJurnalService(): PengaturanJurnalService
    {
        return $this->pengaturanJurnalService ?? app(PengaturanJurnalService::class);
    }

    /**
     * Mengambil daftar PO Penjualan dengan pagination, pencarian, dan filter bertingkat.
     */
    public function getAllPaginated(
        int $perPage = 15,
        ?string $search = null,
        ?string $status = null,
        array $filters = []
    ): LengthAwarePaginator {
        $query = DatSoHdr::with([
            'customer',
            'details.barang.satuanDasar',
            'details.barang.jenisBarang',
            'payments.header.kasBank',
            'pengeluaran.faktur',
        ])->active()->regularSoOnly();

        if (!empty($status)) {
            if ($status === 'PARTIAL') {
                $query->whereIn('status_cd', ['PROCESSING', 'PARTIAL']);
            } else {
                $query->where('status_cd', $status);
            }
        } elseif (($filters['tab'] ?? '') === 'menunggu') {
            $query->whereIn('status_cd', ['PENDING_APPROVAL', 'REVISION', 'APPROVED', 'PROCESSING', 'PARTIAL']);
        }

        // Pencarian teks umum (Kode Pesanan, Customer, Nama Barang)
        if (!empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('so_no', 'LIKE', "%{$search}%")
                  ->orWhere('customer_po_no', 'LIKE', "%{$search}%")
                  ->orWhereHas('customer', function ($cq) use ($search) {
                      $cq->where('customer_nm', 'LIKE', "%{$search}%")
                         ->orWhere('customer_cd', 'LIKE', "%{$search}%");
                  })
                  ->orWhereHas('details.barang', function ($bq) use ($search) {
                      $bq->where('barang_nm', 'LIKE', "%{$search}%")
                         ->orWhere('barang_cd', 'LIKE', "%{$search}%");
                  });
            });
        }

        // Filter Spesifik: Kode Barang
        if (!empty($filters['barang_cd'])) {
            $query->whereHas('details.barang', function ($bq) use ($filters) {
                $bq->where('barang_cd', 'LIKE', "%{$filters['barang_cd']}%");
            });
        }

        // Filter Spesifik: Nama Barang
        if (!empty($filters['barang_nm'])) {
            $query->whereHas('details.barang', function ($bq) use ($filters) {
                $bq->where('barang_nm', 'LIKE', "%{$filters['barang_nm']}%");
            });
        }

        // Filter Spesifik: ID Barang
        if (!empty($filters['barang_id'])) {
            $query->whereHas('details', function ($dq) use ($filters) {
                $dq->where('barang_id', $filters['barang_id']);
            });
        }

        // Filter Spesifik: Kode Customer
        if (!empty($filters['customer_cd'])) {
            $query->whereHas('customer', function ($cq) use ($filters) {
                $cq->where('customer_cd', 'LIKE', "%{$filters['customer_cd']}%");
            });
        }

        // Filter Spesifik: Nama Customer
        if (!empty($filters['customer_nm'])) {
            $query->whereHas('customer', function ($cq) use ($filters) {
                $cq->where('customer_nm', 'LIKE', "%{$filters['customer_nm']}%");
            });
        }

        // Filter Spesifik: ID Customer
        if (!empty($filters['customer_id'])) {
            $query->where('customer_id', $filters['customer_id']);
        }

        // Filter Spesifik: Rentang Tanggal
        if (!empty($filters['date_from'])) {
            $query->whereDate('so_tgl', '>=', $filters['date_from']);
        }
        if (!empty($filters['date_to'])) {
            $query->whereDate('so_tgl', '<=', $filters['date_to']);
        }

        return $query->orderBy('so_tgl', 'desc')
            ->orderBy('so_id', 'desc')
            ->paginate($perPage);
    }

    /**
     * Mengambil seluruh data PO Penjualan untuk diexport ke Excel sesuai filter aktif.
     */
    public function getAllForExport(
        ?string $search = null,
        ?string $status = null,
        array $filters = []
    ): Collection {
        $query = DatSoHdr::with([
            'customer',
            'details.barang.satuanDasar',
            'details.barang.jenisBarang',
            'payments.header.kasBank',
            'pengeluaran.faktur',
        ])->active()->regularSoOnly();

        if (!empty($status)) {
            if ($status === 'PARTIAL') {
                $query->whereIn('status_cd', ['PROCESSING', 'PARTIAL']);
            } else {
                $query->where('status_cd', $status);
            }
        } elseif (($filters['tab'] ?? '') === 'menunggu') {
            $query->whereIn('status_cd', ['PENDING_APPROVAL', 'REVISION', 'APPROVED', 'PROCESSING', 'PARTIAL']);
        }

        if (!empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('so_no', 'LIKE', "%{$search}%")
                  ->orWhere('customer_po_no', 'LIKE', "%{$search}%")
                  ->orWhereHas('customer', function ($cq) use ($search) {
                      $cq->where('customer_nm', 'LIKE', "%{$search}%")
                         ->orWhere('customer_cd', 'LIKE', "%{$search}%");
                  })
                  ->orWhereHas('details.barang', function ($bq) use ($search) {
                      $bq->where('barang_nm', 'LIKE', "%{$search}%")
                         ->orWhere('barang_cd', 'LIKE', "%{$search}%");
                  });
            });
        }

        if (!empty($filters['barang_cd'])) {
            $query->whereHas('details.barang', function ($bq) use ($filters) {
                $bq->where('barang_cd', 'LIKE', "%{$filters['barang_cd']}%");
            });
        }

        if (!empty($filters['barang_nm'])) {
            $query->whereHas('details.barang', function ($bq) use ($filters) {
                $bq->where('barang_nm', 'LIKE', "%{$filters['barang_nm']}%");
            });
        }

        if (!empty($filters['barang_id'])) {
            $query->whereHas('details', function ($dq) use ($filters) {
                $dq->where('barang_id', $filters['barang_id']);
            });
        }

        if (!empty($filters['customer_cd'])) {
            $query->whereHas('customer', function ($cq) use ($filters) {
                $cq->where('customer_cd', 'LIKE', "%{$filters['customer_cd']}%");
            });
        }

        if (!empty($filters['customer_nm'])) {
            $query->whereHas('customer', function ($cq) use ($filters) {
                $cq->where('customer_nm', 'LIKE', "%{$filters['customer_nm']}%");
            });
        }

        if (!empty($filters['customer_id'])) {
            $query->where('customer_id', $filters['customer_id']);
        }

        if (!empty($filters['date_from'])) {
            $query->whereDate('so_tgl', '>=', $filters['date_from']);
        }
        if (!empty($filters['date_to'])) {
            $query->whereDate('so_tgl', '<=', $filters['date_to']);
        }

        return $query->orderBy('so_tgl', 'desc')
            ->orderBy('so_id', 'desc')
            ->get();
    }

    /**
     * Mengambil detail 1 dokumen SO beserta relasi lengkap.
     */
    public function getById(int $id): DatSoHdr
    {
        return DatSoHdr::with([
            'customer',
            'details.barang.satuanDasar',
            'details.barang.jenisBarang',
            'payments.header.kasBank',
            'returns.gudang',
            'returns.details.barang.satuanDasar',
            'pengeluaran.faktur',
            'pengeluaran.details.barang',
        ])->where('so_id', $id)->firstOrFail();
    }

    /**
     * Menyimpan data PO Penjualan baru (Header & Detail).
     */
    public function store(array $data, ?string $userName = null): DatSoHdr
    {
        return DB::transaction(function () use ($data, $userName) {
            $soTgl = $data['so_tgl'] ?? date('Y-m-d');
            $soGudangId = !empty($data['gudang_id']) ? (int) $data['gudang_id'] : null;
            $rawSoNo = !empty($data['so_no']) ? trim((string) $data['so_no']) : null;
            $soNo = ($rawSoNo && $this->codeGenerator->matchesDocumentEntity($rawSoNo, 'SO', $soGudangId))
                ? $rawSoNo
                : $this->codeGenerator->generateSoNo($soTgl, null, $soGudangId);

            // Deteksi otomatis jika pelanggan adalah IFM / Indofood Fortuna
            $custId = $data['customer_id'] ?? null;
            $isIfm = false;
            $pajakId = !empty($data['pajak_id']) ? (int) $data['pajak_id'] : null;
            $pphId = !empty($data['pph_id']) ? (int) $data['pph_id'] : null;
            $pphPersen = isset($data['pph_persen']) ? (float) $data['pph_persen'] : null;
            $calculated = $this->calculateOrderTotals(
                $data['items'] ?? [],
                (float) ($data['potongan_nominal'] ?? 0),
                $pajakId,
                $pphId,
                $pphPersen
            );

            $klasifikasi = 'MANUAL';
            $seriesCd = null;
            if ($custId) {
                $cust = \App\Models\MasterData\MstCustomer::find($custId);
                if ($cust) {
                    $klasifikasi = $cust->klasifikasi ?: 'MANUAL';
                    $seriesCd = $cust->faktur_series_cd ?: null;
                }
            }

            // Tentukan status PPN order (dari request form atau hasil kalkulasi rincian barang)
            $isPpn = false;
            if (isset($data['ppn_tipe_header']) && !empty($data['ppn_tipe_header'])) {
                $isPpn = ($data['ppn_tipe_header'] === 'PPN_11');
            } else {
                $isPpn = ($calculated['ppn_nominal'] > 0 || $calculated['ppn_tipe'] === 'PPN_11');
            }

            // Generate Faktur & Surat Jalan awal
            $fakturNo = !empty($data['faktur_no']) 
                ? $data['faktur_no'] 
                : $this->codeGenerator->generateFakturByKlasifikasi($klasifikasi, $seriesCd, $isPpn, $soTgl, $soGudangId);
            $rawSjNo = !empty($data['surat_jalan_no']) ? trim((string) $data['surat_jalan_no']) : null;
            $suratJalanNo = ($rawSjNo && $this->codeGenerator->matchesDocumentEntity($rawSjNo, 'SJ', $soGudangId))
                ? $rawSjNo
                : $this->codeGenerator->generateSuratJalanNo($soTgl, null, $soGudangId);

            $topTxt = !empty($data['top_txt']) ? $data['top_txt'] : ($cust?->top_txt ?? null);
            $catatanTxt = $this->auditHppFloorPrice($calculated['items'], $data['catatan_txt'] ?? null);

            $header = DatSoHdr::create([
                'so_no'              => $soNo,
                'faktur_no'          => $fakturNo,
                'surat_jalan_no'     => $suratJalanNo,
                'so_tgl'             => $soTgl,
                'customer_id'        => $data['customer_id'],
                'customer_po_no'     => $data['customer_po_no'] ?? null,
                'top_txt'            => $topTxt,
                'tgl_kirim_estimasi' => $data['tgl_kirim_estimasi'] ?? null,
                'supir_nm'           => $data['supir_nm'] ?? null,
                'nopol_kendaraan'    => $data['nopol_kendaraan'] ?? null,
                'status_cd'          => 'PENDING_APPROVAL',
                'catatan_txt'        => $catatanTxt,
                'subtotal_bruto'     => $calculated['subtotal_bruto'],
                'diskon_total'       => $calculated['diskon_total'],
                'potongan_nominal'   => $calculated['potongan_nominal'],
                'dpp_nominal'        => $calculated['dpp_nominal'],
                'pajak_id'           => $calculated['pajak_id'],
                'ppn_tipe'           => $calculated['ppn_tipe'],
                'ppn_persen'         => $calculated['ppn_persen'],
                'ppn_nominal'        => $calculated['ppn_nominal'],
                'pph_id'             => $calculated['pph_id'],
                'pph_persen'         => $calculated['pph_persen'],
                'pph_nominal'        => $calculated['pph_nominal'],
                'total_tagihan'      => $calculated['total_tagihan'],
                'created_by'         => $userName ?? auth()->user()?->name ?? auth()->user()?->nama_lengkap ?? 'System',
                'active_st'          => true,
                'deleted_st'         => false,
            ]);

            foreach ($calculated['items'] as $item) {
                DatSoDtl::create([
                    'so_id'            => $header->so_id,
                    'barang_id'        => $item['barang_id'],
                    'pesan_qty'        => $item['pesan_qty'],
                    'kirim_qty'        => 0,
                    'satuan'           => $item['satuan'] ?? null,
                    'harga_satuan'     => $item['harga_satuan'],
                    'diskon_persen'    => $item['diskon_persen'],
                    'diskon_nominal'   => $item['diskon_nominal'],
                    'potongan_nominal' => $item['potongan_nominal'],
                    'harga_netto'      => $item['harga_netto'],
                    'subtotal_netto'   => $item['subtotal_netto'],
                    'pajak_id'         => $item['pajak_id'] ?? $calculated['pajak_id'],
                    'ppn_tipe'         => $item['ppn_tipe'],
                    'ppn_persen'       => $item['ppn_persen'],
                    'ppn_nominal'      => $item['ppn_nominal'],
                    'subtotal_tagihan' => $item['subtotal_tagihan'],
                    'catatan_txt'      => $item['catatan_txt'] ?? null,
                ]);
            }

            return $header;
        });
    }

    /**
     * Memperbarui data PO Penjualan.
     */
    public function update(int $id, array $data, ?string $userName = null): DatSoHdr
    {
        return DB::transaction(function () use ($id, $data, $userName) {
            $header = DatSoHdr::with(['customer', 'details.barang.satuanDasar'])
                ->where('so_id', $id)
                ->firstOrFail();

            if (in_array($header->status_cd, ['COMPLETED', 'CANCELLED', 'REJECTED'])) {
                throw new Exception("Dokumen SO dengan status {$header->status_cd} tidak dapat diubah.");
            }

            $initialStatusCd = $header->status_cd;
            $beforeSnapshot = $this->buildSoSnapshot($header);

            // Proteksi Pengiriman Parsial (Delivered Quantity Guardrail — standar SAP/Odoo)
            $deliveredByBarang = [];
            $barangNameById = [];
            foreach ($header->details as $oldDtl) {
                $bId = (int) $oldDtl->barang_id;
                $deliveredByBarang[$bId] = ($deliveredByBarang[$bId] ?? 0.0) + (float) $oldDtl->kirim_qty;
                $barangNameById[$bId] = $oldDtl->barang?->barang_nm ?? "Barang #{$bId}";
            }
            $hasAnyDelivered = collect($deliveredByBarang)->contains(fn($qty) => $qty > 0);

            if ($hasAnyDelivered && isset($data['customer_id']) && (int) $data['customer_id'] !== (int) $header->customer_id) {
                throw new Exception('Pelanggan (Customer) tidak dapat diubah karena sebagian barang sudah dikirim (Surat Jalan sudah terbit).');
            }

            $pajakId = array_key_exists('pajak_id', $data)
                ? (!empty($data['pajak_id']) ? (int) $data['pajak_id'] : null)
                : $header->pajak_id;
            $pphId = array_key_exists('pph_id', $data)
                ? (!empty($data['pph_id']) ? (int) $data['pph_id'] : null)
                : $header->pph_id;
            $pphPersen = array_key_exists('pph_persen', $data)
                ? (float) ($data['pph_persen'] ?? 0)
                : (!array_key_exists('pph_id', $data) ? (float) ($header->pph_persen ?? 0) : null);

            $calculated = $this->calculateOrderTotals(
                $data['items'] ?? [],
                (float) ($data['potongan_nominal'] ?? 0),
                $pajakId,
                $pphId,
                $pphPersen
            );

            if ($hasAnyDelivered) {
                $newQtyByBarang = [];
                foreach ($calculated['items'] as $newItem) {
                    $bId = (int) $newItem['barang_id'];
                    $newQtyByBarang[$bId] = ($newQtyByBarang[$bId] ?? 0.0) + (float) $newItem['pesan_qty'];
                }

                foreach ($deliveredByBarang as $bId => $sentQty) {
                    if ($sentQty <= 0) {
                        continue;
                    }
                    $bName = $barangNameById[$bId] ?? "Barang #{$bId}";
                    if (!array_key_exists($bId, $newQtyByBarang)) {
                        throw new Exception("Produk {$bName} sudah terkirim sebanyak {$sentQty} dan tidak dapat dihapus dari PO.");
                    }
                    if ($newQtyByBarang[$bId] + 0.0001 < $sentQty) {
                        throw new Exception("Kuantitas pesan {$bName} ({$newQtyByBarang[$bId]}) tidak boleh lebih kecil dari kuantitas yang sudah terkirim ({$sentQty}).");
                    }
                }
            }

            $catatanTxt = $this->auditHppFloorPrice($calculated['items'], $data['catatan_txt'] ?? $header->catatan_txt);

            $user = auth()->user();
            $editorName = $userName ?? $user?->nama_lengkap ?? $user?->name ?? 'System';
            $editorRole = $user?->role?->role_nm ?? ($user?->role_nm ?? 'Staf');

            $updatePayload = [
                'so_tgl'             => $data['so_tgl'] ?? $header->so_tgl,
                'faktur_no'          => $data['faktur_no'] ?? $header->faktur_no,
                'surat_jalan_no'     => $data['surat_jalan_no'] ?? $header->surat_jalan_no,
                'customer_id'        => $hasAnyDelivered ? $header->customer_id : ($data['customer_id'] ?? $header->customer_id),
                'customer_po_no'     => $data['customer_po_no'] ?? $header->customer_po_no,
                'top_txt'            => $data['top_txt'] ?? $header->top_txt,
                'tgl_kirim_estimasi' => $data['tgl_kirim_estimasi'] ?? $header->tgl_kirim_estimasi,
                'supir_nm'           => array_key_exists('supir_nm', $data) ? $data['supir_nm'] : $header->supir_nm,
                'nopol_kendaraan'    => array_key_exists('nopol_kendaraan', $data) ? $data['nopol_kendaraan'] : $header->nopol_kendaraan,
                'catatan_txt'        => $catatanTxt,
                'subtotal_bruto'     => $calculated['subtotal_bruto'],
                'diskon_total'       => $calculated['diskon_total'],
                'potongan_nominal'   => $calculated['potongan_nominal'],
                'dpp_nominal'        => $calculated['dpp_nominal'],
                'pajak_id'           => $calculated['pajak_id'],
                'ppn_tipe'           => $calculated['ppn_tipe'],
                'ppn_persen'         => $calculated['ppn_persen'],
                'ppn_nominal'        => $calculated['ppn_nominal'],
                'pph_id'             => $calculated['pph_id'],
                'pph_persen'         => $calculated['pph_persen'],
                'pph_nominal'        => $calculated['pph_nominal'],
                'total_tagihan'      => $calculated['total_tagihan'],
                'updated_by'         => $editorName,
            ];

            // Jika SO dalam status REVISION dan diperbarui oleh admin, otomatis diajukan ulang ke Atasan
            if ($initialStatusCd === 'REVISION') {
                $updatePayload['status_cd'] = 'PENDING_APPROVAL';
            }

            $header->update($updatePayload);

            // Hapus detail lama dan ganti baru sambil mempertahankan kirim_qty yang sudah terkirim fisik
            DatSoDtl::where('so_id', $header->so_id)->delete();

            $remainingDelivered = $deliveredByBarang;
            foreach ($calculated['items'] as $item) {
                $bId = (int) $item['barang_id'];
                $allocKirim = min((float) $item['pesan_qty'], (float) ($remainingDelivered[$bId] ?? 0.0));
                if ($allocKirim > 0) {
                    $remainingDelivered[$bId] = max(0.0, ($remainingDelivered[$bId] ?? 0.0) - $allocKirim);
                }

                DatSoDtl::create([
                    'so_id'            => $header->so_id,
                    'barang_id'        => $item['barang_id'],
                    'pesan_qty'        => $item['pesan_qty'],
                    'kirim_qty'        => $allocKirim,
                    'satuan'           => $item['satuan'] ?? null,
                    'harga_satuan'     => $item['harga_satuan'],
                    'diskon_persen'    => $item['diskon_persen'],
                    'diskon_nominal'   => $item['diskon_nominal'],
                    'potongan_nominal' => $item['potongan_nominal'],
                    'harga_netto'      => $item['harga_netto'],
                    'subtotal_netto'   => $item['subtotal_netto'],
                    'pajak_id'         => $item['pajak_id'] ?? $calculated['pajak_id'],
                    'ppn_tipe'         => $item['ppn_tipe'],
                    'ppn_persen'       => $item['ppn_persen'],
                    'ppn_nominal'      => $item['ppn_nominal'],
                    'subtotal_tagihan' => $item['subtotal_tagihan'],
                    'catatan_txt'      => $item['catatan_txt'] ?? null,
                ]);
            }

            // Rekam Audit Trail Revisi & Cek Smart Re-Approval (selaras dengan PO Pembelian)
            $afterHeader = $header->fresh(['customer', 'details.barang.satuanDasar']);
            $afterSnapshot = $this->buildSoSnapshot($afterHeader);
            $diffResult = $this->compareSoSnapshots($beforeSnapshot, $afterSnapshot);

            $hasCommercialOrQtyChanges = collect($diffResult['diffs'])->contains(function ($df) {
                return in_array($df['tipe'] ?? '', ['ITEM_QTY', 'ITEM_HARGA', 'ITEM_TAMBAH', 'ITEM_HAPUS'], true)
                    || in_array($df['field'] ?? '', ['customer_nm', 'diskon_total', 'total_tagihan'], true);
            });

            $isReapprovalTriggered = in_array($initialStatusCd, ['APPROVED', 'PARTIAL', 'PROCESSING'], true)
                && $hasCommercialOrQtyChanges;

            if (!empty($diffResult['diffs'])) {
                $nextRevNumber = (int) ($header->total_revisi_count ?? 0) + 1;
                $revisiNo = "REV-{$nextRevNumber}";

                $diffTypes = collect($diffResult['diffs'])->pluck('tipe')->unique()->toArray();
                if (count($diffTypes) === 1 && in_array('HEADER', $diffTypes)) {
                    $kategoriPerubahan = 'PERUBAHAN_HEADER';
                } elseif (count($diffTypes) === 1 && in_array('ITEM_QTY', $diffTypes)) {
                    $kategoriPerubahan = 'PERUBAHAN_QTY';
                } elseif (count($diffTypes) === 1 && in_array('ITEM_HARGA', $diffTypes)) {
                    $kategoriPerubahan = 'PERUBAHAN_HARGA';
                } elseif (in_array('ITEM_TAMBAH', $diffTypes) || in_array('ITEM_HAPUS', $diffTypes)) {
                    $kategoriPerubahan = 'PERUBAHAN_ITEM';
                } else {
                    $kategoriPerubahan = 'KOMPREHENSIF';
                }

                $alasanEdit = !empty($data['alasan_edit']) ? trim((string) $data['alasan_edit']) : 'Pembaruan Dokumen PO Penjualan';
                $ringkasanPerubahan = implode('; ', $diffResult['summaryParts']);
                if ($isReapprovalTriggered) {
                    $ringkasanPerubahan .= '; [Re-Approval Diperlukan: Perubahan item/kuantitas/nilai memicu verifikasi ulang Atasan]';
                }

                \App\Models\Penjualan\DatSoRevisiLog::create([
                    'so_id'               => $header->so_id,
                    'revisi_no'           => $revisiNo,
                    'revisi_tgl'          => now(),
                    'user_id'             => $user?->id,
                    'user_nama'           => $editorName,
                    'user_role'           => $editorRole,
                    'kategori_perubahan'  => $kategoriPerubahan,
                    'alasan_edit'         => $alasanEdit,
                    'ringkasan_perubahan' => $ringkasanPerubahan,
                    'data_sebelum_json'   => $beforeSnapshot,
                    'data_sesudah_json'   => $afterSnapshot,
                    'perubahan_json'      => $diffResult['diffs'],
                    'created_by'          => $editorName,
                ]);

                $revHeaderUpdate = [
                    'is_ada_revisi'        => true,
                    'total_revisi_count'   => $nextRevNumber,
                    'terakhir_direvisi_at' => now(),
                    'terakhir_direvisi_by' => $editorName,
                    'version_no'           => max((int) ($header->version_no ?? 1), $nextRevNumber + 1),
                ];

                if ($isReapprovalTriggered) {
                    $revHeaderUpdate['status_cd'] = 'PENDING_APPROVAL';
                    $revHeaderUpdate['approved_by'] = null;
                    $revHeaderUpdate['approved_at'] = null;
                }

                $header->update($revHeaderUpdate);
            }

            return $header->fresh(['customer', 'details.barang.satuanDasar', 'revisiLog']);
        });
    }

    /**
     * Bangun snapshot lengkap SO (Header & Items) untuk Audit Trail Revisi.
     */
    protected function buildSoSnapshot(DatSoHdr $so): array
    {
        return [
            'so_no'              => $so->so_no,
            'so_tgl'             => $so->so_tgl ? $so->so_tgl->format('Y-m-d') : null,
            'tgl_kirim_estimasi' => $so->tgl_kirim_estimasi ? $so->tgl_kirim_estimasi->format('Y-m-d') : null,
            'customer_id'        => $so->customer_id,
            'customer_nm'        => $so->customer?->customer_nm,
            'customer_po_no'     => $so->customer_po_no,
            'top_txt'            => $so->top_txt,
            'supir_nm'           => $so->supir_nm,
            'nopol_kendaraan'    => $so->nopol_kendaraan,
            'catatan_txt'        => $so->catatan_txt,
            'subtotal_bruto'     => (float) $so->subtotal_bruto,
            'diskon_total'       => (float) $so->diskon_total + (float) $so->potongan_nominal,
            'dpp_nominal'        => (float) $so->dpp_nominal,
            'ppn_nominal'        => (float) $so->ppn_nominal,
            'total_tagihan'      => (float) $so->total_tagihan,
            'items'              => $so->details->map(function ($d) {
                return [
                    'barang_id'      => (int) $d->barang_id,
                    'barang_cd'      => $d->barang?->barang_cd ?? '-',
                    'barang_nm'      => $d->barang?->barang_nm ?? '-',
                    'satuan'         => $d->satuan ?: ($d->barang?->satuanDasar?->satuan_nm ?? 'Karton'),
                    'pesan_qty'      => (float) $d->pesan_qty,
                    'harga_satuan'   => (float) $d->harga_satuan,
                    'diskon_persen'  => (float) $d->diskon_persen,
                    'subtotal_netto' => (float) $d->subtotal_netto,
                ];
            })->values()->toArray(),
        ];
    }

    /**
     * Bandingkan snapshot SO sebelum vs sesudah edit untuk menghasilkan detail diff.
     */
    protected function compareSoSnapshots(array $before, array $after): array
    {
        $diffs = [];
        $summaryParts = [];

        $fmtRp = fn($v) => 'Rp ' . number_format((float) $v, 0, ',', '.');
        $fmtQty = fn($v) => number_format((float) $v, 2, ',', '.');
        $fmtStr = fn($v) => ($v !== null && trim((string) $v) !== '') ? trim((string) $v) : '-';

        $headerFields = [
            'customer_nm'        => 'Pelanggan / Customer',
            'so_tgl'             => 'Tanggal PO',
            'tgl_kirim_estimasi' => 'Estimasi Kirim',
            'customer_po_no'     => 'No. PO Eksternal Customer',
            'top_txt'            => 'Term of Payment (TOP)',
            'supir_nm'           => 'Supir / Armada',
            'nopol_kendaraan'    => 'No. Polisi Kendaraan',
            'catatan_txt'        => 'Catatan & Remark',
        ];

        foreach ($headerFields as $key => $label) {
            $oldVal = $fmtStr($before[$key] ?? null);
            $newVal = $fmtStr($after[$key] ?? null);
            if ($oldVal !== $newVal) {
                $diffs[] = [
                    'tipe'    => 'HEADER',
                    'field'   => $key,
                    'label'   => $label,
                    'sebelum' => $oldVal,
                    'sesudah' => $newVal,
                ];
                $summaryParts[] = "{$label}: {$oldVal} → {$newVal}";
            }
        }

        $moneyFields = [
            'diskon_total'  => 'Diskon Total',
            'total_tagihan' => 'Total Nilai PO',
        ];

        foreach ($moneyFields as $key => $label) {
            $oldNum = round((float) ($before[$key] ?? 0));
            $newNum = round((float) ($after[$key] ?? 0));
            if ($oldNum !== $newNum) {
                $diffs[] = [
                    'tipe'    => 'HEADER',
                    'field'   => $key,
                    'label'   => $label,
                    'sebelum' => $fmtRp($oldNum),
                    'sesudah' => $fmtRp($newNum),
                ];
                $summaryParts[] = "{$label}: {$fmtRp($oldNum)} → {$fmtRp($newNum)}";
            }
        }

        $beforeItems = collect($before['items'] ?? [])->keyBy('barang_id');
        $afterItems = collect($after['items'] ?? [])->keyBy('barang_id');

        foreach ($afterItems as $bId => $newItem) {
            $nama = $newItem['barang_nm'] ?? 'Produk';
            $satuan = $newItem['satuan'] ?? 'Karton';

            if (!$beforeItems->has($bId)) {
                $diffs[] = [
                    'tipe'    => 'ITEM_TAMBAH',
                    'field'   => "item_{$bId}",
                    'label'   => "Tambah Produk {$nama}",
                    'sebelum' => '-',
                    'sesudah' => "{$fmtQty($newItem['pesan_qty'])} {$satuan} @ {$fmtRp($newItem['harga_satuan'])}",
                ];
                $summaryParts[] = "Tambah {$nama}";
                continue;
            }

            $oldItem = $beforeItems->get($bId);

            if (abs((float) $oldItem['pesan_qty'] - (float) $newItem['pesan_qty']) > 0.0001) {
                $diffs[] = [
                    'tipe'    => 'ITEM_QTY',
                    'field'   => "qty_{$bId}",
                    'label'   => "Kuantitas {$nama}",
                    'sebelum' => "{$fmtQty($oldItem['pesan_qty'])} {$satuan}",
                    'sesudah' => "{$fmtQty($newItem['pesan_qty'])} {$satuan}",
                ];
                $summaryParts[] = "Qty {$nama}: {$fmtQty($oldItem['pesan_qty'])} → {$fmtQty($newItem['pesan_qty'])}";
            }

            if (round((float) $oldItem['harga_satuan']) !== round((float) $newItem['harga_satuan'])) {
                $diffs[] = [
                    'tipe'    => 'ITEM_HARGA',
                    'field'   => "harga_{$bId}",
                    'label'   => "Harga Satuan {$nama}",
                    'sebelum' => $fmtRp($oldItem['harga_satuan']),
                    'sesudah' => $fmtRp($newItem['harga_satuan']),
                ];
                $summaryParts[] = "Harga {$nama}: {$fmtRp($oldItem['harga_satuan'])} → {$fmtRp($newItem['harga_satuan'])}";
            }

            if (abs((float) $oldItem['diskon_persen'] - (float) $newItem['diskon_persen']) > 0.0001) {
                $diffs[] = [
                    'tipe'    => 'ITEM_HARGA',
                    'field'   => "disc_{$bId}",
                    'label'   => "Diskon {$nama}",
                    'sebelum' => "{$oldItem['diskon_persen']}%",
                    'sesudah' => "{$newItem['diskon_persen']}%",
                ];
                $summaryParts[] = "Diskon {$nama}: {$oldItem['diskon_persen']}% → {$newItem['diskon_persen']}%";
            }
        }

        foreach ($beforeItems as $bId => $oldItem) {
            if (!$afterItems->has($bId)) {
                $nama = $oldItem['barang_nm'] ?? 'Produk';
                $satuan = $oldItem['satuan'] ?? 'Karton';
                $diffs[] = [
                    'tipe'    => 'ITEM_HAPUS',
                    'field'   => "item_{$bId}",
                    'label'   => "Hapus Produk {$nama}",
                    'sebelum' => "{$fmtQty($oldItem['pesan_qty'])} {$satuan}",
                    'sesudah' => 'Dihapus',
                ];
                $summaryParts[] = "Hapus {$nama}";
            }
        }

        return [
            'diffs'        => $diffs,
            'summaryParts' => $summaryParts,
        ];
    }

    /**
     * Audit guardrail: Periksa apakah ada item yang dijual di bawah HPP terakhir
     */
    protected function auditHppFloorPrice(array $items, ?string $existingCatatan = null): ?string
    {
        if (empty($items)) {
            return $existingCatatan;
        }

        $barangIds = array_filter(array_column($items, 'barang_id'));
        if (empty($barangIds)) {
            return $existingCatatan;
        }

        $barangs = \App\Models\MasterData\MstBarang::whereIn('barang_id', $barangIds)->get()->keyBy('barang_id');

        $warnings = [];
        foreach ($items as $item) {
            $bId = $item['barang_id'] ?? null;
            $hargaJual = (float) ($item['harga_satuan'] ?? 0);
            if (!$bId || !isset($barangs[$bId])) {
                continue;
            }

            $b = $barangs[$bId];
            $hpp = (float) $b->latest_hpp;

            if ($hpp > 0 && $hargaJual < $hpp) {
                $selisih = $hpp - $hargaJual;
                $warnings[] = "{$b->barang_nm} (Jual: Rp " . number_format($hargaJual, 0, ',', '.') . " < HPP: Rp " . number_format($hpp, 0, ',', '.') . ", Margin Rugi: -Rp " . number_format($selisih, 0, ',', '.') . "/ktn)";
                \Illuminate\Support\Facades\Log::warning("SO Item dijual di bawah HPP: {$b->barang_nm} [ID: {$bId}], Jual: {$hargaJual}, HPP: {$hpp}");
            }
        }

        if (!empty($warnings)) {
            $tag = "[AUDIT HARGA DI BAWAH HPP]: " . implode('; ', $warnings);
            if ($existingCatatan && !str_contains($existingCatatan, '[AUDIT HARGA DI BAWAH HPP]')) {
                return trim($existingCatatan . "\n" . $tag);
            } elseif (!$existingCatatan) {
                return $tag;
            }
        }

        return $existingCatatan;
    }

    /**
     * Dapatkan peta ketersediaan stok fisik barang jadi di Gudang FG.
     *
     * @param array $barangIds
     * @return array<int, float> [barang_id => sisa_qty]
     */
    public function getStockAvailabilityMap(array $barangIds): array
    {
        $fgGudangIds = \App\Models\MasterData\MstGudang::getSellableGudangIds(auth()->user());
        if (empty($fgGudangIds)) {
            return [];
        }

        return \App\Models\Gudang\DatStokBatch::whereIn('gudang_id', $fgGudangIds)
            ->whereIn('barang_id', $barangIds)
            ->selectRaw('barang_id, SUM(sisa_qty) as total_stok')
            ->groupBy('barang_id')
            ->pluck('total_stok', 'barang_id')
            ->map(fn($v) => (float) $v)
            ->toArray();
    }

    /**
     * Cek ketersediaan stok detail untuk 1 barang jadi (termasuk batch & exp date).
     */
    public function checkStockItem(int $barangId): array
    {
        $fgGudangIds = \App\Models\MasterData\MstGudang::getSellableGudangIds(auth()->user());
        if (empty($fgGudangIds)) {
            return [
                'barang_id'   => $barangId,
                'total_stok'  => 0,
                'batch_count' => 0,
                'batches'     => collect(),
            ];
        }

        $batches = \App\Models\Gudang\DatStokBatch::whereIn('gudang_id', $fgGudangIds)
            ->where('barang_id', $barangId)
            ->where('sisa_qty', '>', 0)
            ->orderByRaw('expired_tgl ASC NULLS LAST')
            ->get(['batch_no', 'sisa_qty', 'expired_tgl', 'harga_satuan', 'gudang_id']);

        $totalStok = (float) $batches->sum('sisa_qty');

        return [
            'barang_id'   => $barangId,
            'total_stok'  => $totalStok,
            'batch_count' => $batches->count(),
            'batches'     => $batches,
        ];
    }

    /**
     * Konfirmasi Pengiriman Surat Jalan & Pemotongan Stok Barang Jadi (FEFO / FIFO).
     *
     * @param int $id
     * @param array $data ['tgl_kirim_aktual' => '...', 'supir_nm' => '...', 'nopol_kendaraan' => '...']
     * @param string|null $userName
     * @return DatSoHdr
     * @throws Exception
     */
    public function confirmDelivery(int $id, array $data, ?string $userName = null): DatSoHdr
    {
        return DB::transaction(function () use ($id, $data, $userName) {
            $header = DatSoHdr::with(['details.barang.satuanDasar', 'customer'])->lockForUpdate()->findOrFail($id);

            if ($header->status_cd === 'COMPLETED') {
                throw new Exception("Dokumen SO {$header->so_no} sudah dalam status Selesai / Terkirim.");
            }

            if ($header->status_cd === 'CANCELLED') {
                throw new Exception("Dokumen SO {$header->so_no} yang telah dibatalkan tidak dapat dikirim.");
            }

            if (in_array($header->status_cd, ['PENDING_APPROVAL', 'REVISION', 'REJECTED'], true)) {
                throw new Exception("Dokumen PO Penjualan {$header->so_no} belum disetujui Atasan (status: {$header->status_cd}) sehingga belum dapat dikirim.");
            }

            $fgGudangIds = \App\Models\MasterData\MstGudang::getSellableGudangIds(auth()->user());
            $gudangFgId = $header->gudang_id ?: ($fgGudangIds[0] ?? \App\Models\MasterData\MstGudang::resolveDefaultGudangId(auth()->user()));
            $tglKirim = $data['tgl_kirim_aktual'] ?? now()->toDateString();
            $suratJalanNo = $header->surat_jalan_no ?: $this->codeGenerator->generateSuratJalanNo($tglKirim, null, $gudangFgId);
            $totalPesanQty = 0;

            // 1. Eksekusi pemotongan stok FEFO untuk setiap rincian barang jadi
            foreach ($header->details as $dtl) {
                $qtyPesan = (float) $dtl->pesan_qty;
                $totalPesanQty += $qtyPesan;
                $barang = $dtl->barang;
                $barangNm = $barang ? $barang->barang_nm : "Barang ID {$dtl->barang_id}";

                $ket = "Pengiriman Surat Jalan {$suratJalanNo} (SO: {$header->so_no}) ke " . ($header->customer?->customer_nm ?? 'Customer');

                // Cari gudang yang memiliki batch stok
                $targetBatch = \App\Models\Gudang\DatStokBatch::whereIn('gudang_id', $fgGudangIds)
                    ->where('barang_id', $dtl->barang_id)
                    ->where('sisa_qty', '>', 0)
                    ->orderByRaw('expired_tgl ASC NULLS LAST')
                    ->orderBy('stok_id', 'asc')
                    ->first();
                $actualGudangId = $targetBatch ? $targetBatch->gudang_id : $gudangFgId;

                try {
                    $this->stokService->deductStockFifo(
                        gudangId: $actualGudangId,
                        barangId: $dtl->barang_id,
                        totalQty: $qtyPesan,
                        dokumenNo: $suratJalanNo,
                        keterangan: $ket
                    );
                } catch (Exception $e) {
                    throw new Exception("Gagal memproses pengiriman untuk '{$barangNm}': {$e->getMessage()}");
                }

                // Update kirim_qty pada detail
                $dtl->update([
                    'kirim_qty' => $qtyPesan,
                ]);
            }

            // 2. Perbarui Header PO Penjualan menjadi COMPLETED
            $header->update([
                'status_cd'          => 'COMPLETED',
                'surat_jalan_no'     => $suratJalanNo,
                'tgl_kirim_aktual'   => $tglKirim,
                'supir_nm'           => $data['supir_nm'] ?? $header->supir_nm,
                'nopol_kendaraan'    => $data['nopol_kendaraan'] ?? $header->nopol_kendaraan,
                'total_terkirim_qty' => $totalPesanQty,
                'updated_by'         => $userName ?? auth()->user()?->name ?? auth()->user()?->nama_lengkap ?? 'System',
                'version_no'         => $header->version_no + 1,
            ]);

            Log::info("SO ID {$header->so_id} ({$header->so_no}) berhasil dikonfirmasi kirim dengan SJ: {$suratJalanNo} oleh " . ($userName ?? 'System'));

            return $header;
        });
    }

    /**
     * Batalkan pengiriman barang & kembalikan stok fisik ke Gudang FG.
     */
    public function voidDelivery(int $id, string $reason, ?string $userName = null): DatSoHdr
    {
        return DB::transaction(function () use ($id, $reason, $userName) {
            $header = DatSoHdr::with(['details.barang'])->lockForUpdate()->findOrFail($id);

            if ($header->status_cd !== 'COMPLETED') {
                throw new Exception("Hanya dokumen dengan status COMPLETED yang dapat dibatalkan pengirimannya.");
            }

            $gudangFgId = \App\Models\MasterData\MstGudang::where('gudang_cd', 'GDG-FG')->value('gudang_id') ?? 6;

            // Kembalikan stok fisik ke Gudang FG
            foreach ($header->details as $dtl) {
                $qtyToRestore = (float) $dtl->kirim_qty;
                if ($qtyToRestore > 0) {
                    $this->stokService->addStock(
                        gudangId: $gudangFgId,
                        barangId: $dtl->barang_id,
                        batchNo: 'RESTORE-SO',
                        qty: $qtyToRestore,
                        expiredTgl: null,
                        dokumenNo: $header->surat_jalan_no,
                        keterangan: "Pembatalan Pengiriman SO ({$header->so_no}): {$reason}",
                        hargaSatuan: (float) $dtl->harga_satuan
                    );
                    $dtl->update(['kirim_qty' => 0]);
                }
            }

            $note = $header->catatan_txt ? $header->catatan_txt . "\n[PENGIRIMAN DIBATALKAN]: {$reason}" : "[PENGIRIMAN DIBATALKAN]: {$reason}";

            $header->update([
                'status_cd'          => 'APPROVED',
                'total_terkirim_qty' => 0,
                'catatan_txt'        => $note,
                'updated_by'         => $userName ?? auth()->user()?->name ?? auth()->user()?->nama_lengkap ?? 'System',
                'version_no'         => $header->version_no + 1,
            ]);

            return $header;
        });
    }

    /**
     * Update cepat parameter armada (Supir & Nopol Truk) dari modul Penjualan (PO).
     */
    public function updateArmada(int $id, array $data, ?string $userName = null): DatSoHdr
    {
        return DB::transaction(function () use ($id, $data, $userName) {
            $header = DatSoHdr::lockForUpdate()->findOrFail($id);

            $updatePayload = [
                'supir_nm'        => !empty($data['supir_nm']) ? $data['supir_nm'] : null,
                'nopol_kendaraan' => !empty($data['nopol_kendaraan']) ? $data['nopol_kendaraan'] : null,
                'updated_by'      => $userName ?? auth()->user()?->name ?? auth()->user()?->nama_lengkap ?? 'System',
            ];

            if (!empty($data['surat_jalan_no'])) {
                $updatePayload['surat_jalan_no'] = $data['surat_jalan_no'];
            }
            if (!empty($data['tgl_kirim_estimasi'])) {
                $updatePayload['tgl_kirim_estimasi'] = $data['tgl_kirim_estimasi'];
            }

            $header->update($updatePayload);

            // Sinkronkan juga ke dokumen pengeluaran gudang jika sudah ada
            \App\Models\Penjualan\DatPengeluaranHdr::where('so_id', $header->so_id)
                ->where('deleted_st', false)
                ->update([
                    'supir_nm'        => $header->supir_nm,
                    'nopol_kendaraan' => $header->nopol_kendaraan,
                    'pengeluaran_no'  => $header->surat_jalan_no,
                ]);

            return $header;
        });
    }

    /**
     * Catat Penerimaan Pembayaran Kas Masuk (BKM) untuk SO ini (Bisa Parsial / Cicilan / Lunas).
     */
    public function recordPayment(int $id, array $data, $user): \App\Models\Keuangan\DatKasMasukHdr
    {
        return DB::transaction(function () use ($id, $data, $user) {
            $header = DatSoHdr::with(['customer', 'payments.header'])->lockForUpdate()->findOrFail($id);

            if ($header->status_cd === 'CANCELLED') {
                throw new Exception("Tidak dapat mencatat pembayaran untuk pesanan yang telah dibatalkan.");
            }

            $nominal = (float) $data['nominal'];
            if ($nominal <= 0) {
                throw new Exception("Nominal pembayaran harus lebih besar dari Rp 0.");
            }

            $sisa = $header->sisa_tagihan;
            if ($nominal > $sisa) {
                throw new Exception("Nominal pembayaran (Rp " . number_format($nominal, 0, ',', '.') . ") melebihi sisa tagihan pesanan (Rp " . number_format($sisa, 0, ',', '.') . ").");
            }

            $kasMasukService = app(\App\Services\Keuangan\KasMasukService::class);

            $payload = [
                'kas_bank_id'         => $data['kas_bank_id'],
                'tgl_terima'          => $data['tgl_terima'] ?? now()->toDateString(),
                'kategori_penerimaan' => 'PELUNASAN_PIUTANG',
                'customer_id'         => $header->customer_id,
                'penyetor_nama'       => !empty($data['penyetor_nama']) ? $data['penyetor_nama'] : ($header->customer?->customer_nm ?? 'Customer'),
                'metode_terima'       => $data['metode_terima'] ?? 'TRANSFER',
                'no_referensi_bank'   => $data['no_referensi_bank'] ?? null,
                'catatan'             => $data['catatan'] ?? "Pembayaran Piutang PO {$header->so_no} (Faktur: {$header->faktur_no})",
                'items'               => [
                    [
                        'so_id'        => $header->so_id,
                        'uraian'       => "Pembayaran PO {$header->so_no} - {$header->customer?->customer_nm}",
                        'qty'          => 1,
                        'satuan'       => 'Trx',
                        'harga_satuan' => $nominal,
                        'nominal'      => $nominal,
                        'catatan'      => $data['catatan'] ?? null,
                    ]
                ]
            ];

            $userModel = $user instanceof \App\Models\User ? $user : \App\Models\User::first();
            $bkm = $kasMasukService->storeKasMasuk($payload, $userModel);

            // Sinkronisasi status dan sisa piutang pada DatFakturHdr terkait SO ini
            $fakturs = \App\Models\Penjualan\DatFakturHdr::where('so_id', $header->so_id)
                ->where('deleted_st', false)
                ->where('status_pembayaran', '!=', 'BATAL')
                ->orderBy('faktur_id')
                ->get();

            if ($fakturs->isNotEmpty()) {
                $freshTotalBayar = (float) $header->fresh()->total_bayar;
                $runningBayar = $freshTotalBayar;

                foreach ($fakturs as $fkt) {
                    $tagihan = (float) $fkt->total_tagihan;
                    $alokasiBayar = min($tagihan, $runningBayar);
                    $runningBayar = max(0, $runningBayar - $alokasiBayar);
                    $sisaFkt = max(0, $tagihan - $alokasiBayar);

                    $fktStatus = 'BELUM_LUNAS';
                    if ($sisaFkt <= 0 && $tagihan > 0) {
                        $fktStatus = 'LUNAS';
                    } elseif ($alokasiBayar > 0) {
                        $fktStatus = 'SEBAGIAN';
                    }

                    $fkt->update([
                        'total_dibayar'     => $alokasiBayar,
                        'sisa_piutang'      => $sisaFkt,
                        'status_pembayaran' => $fktStatus,
                        'updated_by'        => $userModel->name ?? 'SYSTEM',
                    ]);
                }
            }

            Log::info("Pembayaran SO ID {$header->so_id} ({$header->so_no}) sebesar Rp {$nominal} berhasil dicatat via BKM {$bkm->bkm_no}");

            return $bkm;
        });
    }

    /**
     * Catat Retur Penjualan (Customer Return) untuk SO yang telah terkirim.
     * Mengembalikan kuantitas fisik ke Gudang (default Gudang FG) dengan Batch RET-[SO_NO]
     * serta mencatat penyesuaian komersial (potong tagihan / tukar guling).
     */
    public function recordSalesReturn(int $id, array $data, $user): DatSoReturHdr
    {
        return DB::transaction(function () use ($id, $data, $user) {
            $header = DatSoHdr::with(['details.barang.satuanDasar', 'customer'])->lockForUpdate()->findOrFail($id);

            if (!in_array($header->status_cd, ['COMPLETED', 'PARTIAL'])) {
                throw new Exception("Retur penjualan hanya dapat diproses untuk pesanan yang sudah berstatus terkirim (Status: {$header->status_cd}).");
            }

            // Gudang masuk retur: default ke GDG-FG (Gudang Barang Jadi / pabrik utama)
            $defaultGudangId = \App\Models\MasterData\MstGudang::where('gudang_cd', 'GDG-FG')->value('gudang_id') ?? 6;
            $gudangId = !empty($data['gudang_id']) ? (int) $data['gudang_id'] : $defaultGudangId;

            $tglRetur = $data['retur_tgl'] ?? now()->toDateString();
            $returNo = $this->codeGenerator->generateSoReturNo($tglRetur, null, $gudangId);
            $tindakanCd = in_array($data['tindakan_cd'] ?? '', ['POTONG_TAGIHAN', 'TUKAR_GULING', 'REFUND_TUNAI'], true)
                ? $data['tindakan_cd']
                : 'POTONG_TAGIHAN';

            $rawItems = $data['items'] ?? [];
            if (empty($rawItems)) {
                throw new Exception("Pilih setidaknya 1 item barang yang akan diretur.");
            }

            $detailsToSave = [];
            $totalQtyRetur = 0;
            $totalQtyMasuk = 0;
            $totalQtyMusnah = 0;
            $totalNilaiRetur = 0;
            $batchNo = 'RET-' . $header->so_no;

            foreach ($rawItems as $item) {
                $sodtlId = (int) ($item['sodtl_id'] ?? 0);
                $qtyRetur = (float) ($item['qty_retur'] ?? 0);

                if ($qtyRetur <= 0) {
                    continue;
                }

                $dtl = $header->details->firstWhere('sodtl_id', $sodtlId);
                if (!$dtl) {
                    throw new Exception("Item pesanan dengan ID {$sodtlId} tidak ditemukan pada dokumen SO ini.");
                }

                // Cek akumulasi retur terdahulu yang masih aktif
                $alreadyReturQty = (float) DatSoReturDtl::where('sodtl_id', $sodtlId)
                    ->whereHas('header', fn($q) => $q->where('status_cd', 'CONFIRMED')->where('deleted_st', false))
                    ->sum('qty_retur');

                $maxReturnable = max(0, (float) $dtl->kirim_qty - $alreadyReturQty);
                if ($qtyRetur > $maxReturnable) {
                    $barangNm = $dtl->barang?->barang_nm ?? "Item #{$sodtlId}";
                    throw new Exception("Kuantitas retur untuk '{$barangNm}' ({$qtyRetur}) melebihi sisa barang yang terkirim ({$maxReturnable}).");
                }

                // Hitung perlakuan fisik barang (Poin 25: Masuk Persediaan vs Dimusnahkan)
                $perlakuanCd = trim((string) ($item['perlakuan_cd'] ?? 'MASUK_PERSEDIAAN'));
                if (!in_array($perlakuanCd, ['MASUK_PERSEDIAAN', 'DIMUSNAHKAN', 'CAMPUR'])) {
                    $perlakuanCd = 'MASUK_PERSEDIAAN';
                }

                $qtyMasuk = 0;
                $qtyMusnah = 0;

                if ($perlakuanCd === 'DIMUSNAHKAN') {
                    $qtyMasuk = 0;
                    $qtyMusnah = $qtyRetur;
                } elseif ($perlakuanCd === 'CAMPUR') {
                    $qtyMasuk = max(0, (float) ($item['qty_masuk_persediaan'] ?? 0));
                    $qtyMusnah = max(0, (float) ($item['qty_dimusnahkan'] ?? 0));
                    if (abs(($qtyMasuk + $qtyMusnah) - $qtyRetur) > 0.0001) {
                        $barangNm = $dtl->barang?->barang_nm ?? "Item #{$sodtlId}";
                        throw new Exception("Jumlah pecah Masuk Persediaan ({$qtyMasuk}) + Dimusnahkan ({$qtyMusnah}) harus sama dengan total retur ({$qtyRetur}) untuk item '{$barangNm}'.");
                    }
                } else {
                    $perlakuanCd = 'MASUK_PERSEDIAAN';
                    $qtyMasuk = $qtyRetur;
                    $qtyMusnah = 0;
                }

                // Hitung harga efektif per satuan (termasuk diskon & proporsi tagihan netto)
                $effectiveUnitPrice = (float) $dtl->pesan_qty > 0
                    ? ((float) $dtl->subtotal_tagihan / (float) $dtl->pesan_qty)
                    : (float) $dtl->harga_satuan;

                $subtotalRow = round($qtyRetur * $effectiveUnitPrice, 2);

                // Pertahankan nomor batch produksi asli (traceability BPOM/HACCP); fallback ke batch SJ atau RET-{SO_NO} hanya jika kosong
                $shippedBatch = \App\Models\Penjualan\DatPengeluaranDtl::whereHas('header', function ($q) use ($header) {
                    $q->where('so_id', $header->so_id)->where('status_cd', '!=', 'BATAL');
                })
                    ->where('barang_id', $dtl->barang_id)
                    ->whereNotNull('batch_no')
                    ->where('batch_no', '!=', '')
                    ->value('batch_no');

                $itemBatch = !empty($item['batch_no'])
                    ? trim((string) $item['batch_no'])
                    : (!empty($shippedBatch) ? trim((string) $shippedBatch) : $batchNo);

                $kondisiCd = !empty($item['kondisi_cd'])
                    ? strtoupper(trim((string) $item['kondisi_cd']))
                    : $this->inferSalesReturnKondisi($data['alasan_txt'] ?? null);

                // Kembalikan fisik stok ke gudang HANYA jika dialokasikan masuk persediaan menggunakan batch asli
                if ($qtyMasuk > 0) {
                    $origBatch = \App\Models\Gudang\DatStokBatch::where('gudang_id', $gudangId)
                        ->where('barang_id', $dtl->barang_id)
                        ->where('batch_no', $itemBatch)
                        ->whereRaw("COALESCE(grade_cd, '') != 'RETUR'")
                        ->first()
                        ?? \App\Models\Gudang\DatStokBatch::where('gudang_id', $gudangId)
                            ->where('barang_id', $dtl->barang_id)
                            ->where('batch_no', $itemBatch)
                            ->first();
                    $expiredTgl = $origBatch?->expired_tgl ? $origBatch->expired_tgl->format('Y-m-d') : null;
                    $stockIdentity = $this->resolveReturStockIdentity($kondisiCd, $origBatch?->grade_cd);

                    $ket = "Retur Penjualan SO {$header->so_no} (Masuk Stok - Grade {$stockIdentity['grade_cd']}) - " . ($data['alasan_txt'] ?? 'Retur Customer');
                    $this->stokService->addStock(
                        gudangId: $gudangId,
                        barangId: $dtl->barang_id,
                        batchNo: $itemBatch,
                        qty: $qtyMasuk,
                        expiredTgl: $expiredTgl,
                        dokumenNo: $returNo,
                        keterangan: $ket,
                        hargaSatuan: (float) $dtl->harga_satuan,
                        gradeCd: $stockIdentity['grade_cd'],
                        statusBatch: $stockIdentity['status_batch']
                    );
                }

                $detailsToSave[] = [
                    'sodtl_id'               => $sodtlId,
                    'barang_id'              => $dtl->barang_id,
                    'batch_no'               => $itemBatch,
                    'qty_retur'              => $qtyRetur,
                    'qty_masuk_persediaan'   => $qtyMasuk,
                    'qty_dimusnahkan'        => $qtyMusnah,
                    'perlakuan_cd'           => $perlakuanCd,
                    'harga_satuan'           => $effectiveUnitPrice,
                    'subtotal_nilai'         => $subtotalRow,
                    'kondisi_cd'             => $kondisiCd,
                    'catatan_txt'            => $item['catatan_txt'] ?? null,
                ];

                $totalQtyRetur += $qtyRetur;
                $totalQtyMasuk += $qtyMasuk;
                $totalQtyMusnah += $qtyMusnah;
                $totalNilaiRetur += $subtotalRow;
            }

            if ($totalQtyRetur <= 0) {
                throw new Exception("Total kuantitas barang yang diretur harus lebih besar dari 0.");
            }

            $userName = $user instanceof \App\Models\User ? ($user->name ?? $user->nama_lengkap) : ($user ?? auth()->user()?->name ?? auth()->user()?->nama_lengkap ?? 'System');

            // Validasi ketat POTONG_TAGIHAN (Standar SAP/Odoo): tidak boleh potong piutang jika faktur sudah LUNAS
            $activeFaktursForCredit = collect();
            if ($tindakanCd === 'POTONG_TAGIHAN') {
                $activeFaktursForCredit = DatFakturHdr::where('so_id', $header->so_id)
                    ->where('deleted_st', false)
                    ->whereNotIn('status_pembayaran', ['BATAL', 'TAK_TERTAGIH'])
                    ->orderByDesc('sisa_piutang')
                    ->orderByDesc('faktur_id')
                    ->lockForUpdate()
                    ->get();

                $totalSisaPiutang = (float) $activeFaktursForCredit->sum('sisa_piutang');
                if ($totalSisaPiutang <= 0.01) {
                    throw new Exception("Faktur untuk pesanan {$header->so_no} sudah berstatus LUNAS (sisa piutang Rp 0). Metode Potong Tagihan tidak dapat digunakan; silakan pilih Kirim Ulang (Replace) atau Refund Tunai / Transfer.");
                }
                if ($totalNilaiRetur > $totalSisaPiutang + 0.01) {
                    throw new Exception("Nilai retur (Rp " . number_format($totalNilaiRetur, 0, ',', '.') . ") melebihi sisa piutang berjalan (Rp " . number_format($totalSisaPiutang, 0, ',', '.') . "). Gunakan Kirim Ulang (Replace) atau Refund Tunai untuk nilai yang sudah terbayar.");
                }
            }

            // Validasi ketat REFUND_TUNAI (Standar SAP/Odoo): tidak boleh refund melebihi uang yang sudah dibayar customer
            if ($tindakanCd === 'REFUND_TUNAI') {
                $totalDibayarFaktur = (float) DatFakturHdr::where('so_id', $header->so_id)
                    ->where('deleted_st', false)
                    ->whereNotIn('status_pembayaran', ['BATAL', 'TAK_TERTAGIH'])
                    ->sum('total_dibayar');
                $alreadyRefunded = (float) DatSoReturHdr::where('so_id', $header->so_id)
                    ->where('deleted_st', false)
                    ->where('status_cd', 'CONFIRMED')
                    ->where('tindakan_cd', 'REFUND_TUNAI')
                    ->sum('total_nilai');
                $availableRefund = max(0, round($totalDibayarFaktur - $alreadyRefunded, 2));

                if ($availableRefund <= 0.01) {
                    throw new Exception("Faktur untuk pesanan {$header->so_no} belum memiliki pembayaran masuk yang dapat di-refund (dana tersedia Rp 0). Metode Refund Tunai tidak dapat digunakan; gunakan Potong Tagihan (Credit Note) atau Kirim Ulang (Replace).");
                }
                if ($totalNilaiRetur > $availableRefund + 0.01) {
                    throw new Exception("Nilai retur (Rp " . number_format($totalNilaiRetur, 0, ',', '.') . ") melebihi dana pembayaran customer yang tersedia untuk refund (Rp " . number_format($availableRefund, 0, ',', '.') . "). Gunakan Potong Tagihan atau Kirim Ulang untuk selisihnya.");
                }
            }

            $returHdr = DatSoReturHdr::create([
                'retur_no'                   => $returNo,
                'retur_tgl'                  => $tglRetur,
                'so_id'                      => $header->so_id,
                'customer_id'                => $header->customer_id,
                'gudang_id'                  => $gudangId,
                'tindakan_cd'                => $tindakanCd,
                'refund_status'              => $tindakanCd === 'REFUND_TUNAI' ? 'PENDING' : null,
                'replace_status'             => $tindakanCd === 'TUKAR_GULING' ? 'OPEN' : null,
                'replace_qty_sent'           => 0,
                'total_qty'                  => $totalQtyRetur,
                'total_qty_masuk_persediaan' => $totalQtyMasuk,
                'total_qty_dimusnahkan'      => $totalQtyMusnah,
                'total_nilai'                => $totalNilaiRetur,
                'alasan_txt'                 => $data['alasan_txt'] ?? null,
                'status_cd'                  => 'CONFIRMED',
                'created_by'                 => $userName,
                'active_st'                  => true,
                'deleted_st'                 => false,
                'version_no'                 => 1,
            ]);

            foreach ($detailsToSave as $dtlData) {
                $dtlData['retur_id'] = $returHdr->retur_id;
                DatSoReturDtl::create($dtlData);
            }

            // 1. POTONG_TAGIHAN: Kurangi sisa piutang & total tagihan pada Faktur aktif
            if ($tindakanCd === 'POTONG_TAGIHAN' && $totalNilaiRetur > 0) {
                $remainingCredit = (float) $totalNilaiRetur;
                foreach ($activeFaktursForCredit as $fk) {
                    if ($remainingCredit <= 0) {
                        break;
                    }
                    $curSisa = (float) $fk->sisa_piutang;
                    if ($curSisa <= 0) {
                        continue;
                    }
                    $deductAmt = min($curSisa, $remainingCredit);
                    $newTagihan = max(0, round((float) $fk->total_tagihan - $deductAmt, 2));
                    $curDibayar = (float) $fk->total_dibayar;
                    $newSisa = max(0, round($newTagihan - $curDibayar, 2));

                    $newStatus = $fk->status_pembayaran;
                    if ($fk->status_pembayaran !== 'TAK_TERTAGIH') {
                        if ($newSisa <= 0) {
                            $newStatus = 'LUNAS';
                        } elseif ($curDibayar > 0) {
                            $newStatus = 'SEBAGIAN';
                        } else {
                            $newStatus = 'BELUM_LUNAS';
                        }
                    }

                    $fk->update([
                        'total_tagihan'     => $newTagihan,
                        'sisa_piutang'      => $newSisa,
                        'status_pembayaran' => $newStatus,
                        'catatan_txt'       => trim(($fk->catatan_txt ? $fk->catatan_txt . "\n" : '') . "[POTONG RETUR {$returNo}]: -Rp " . number_format($deductAmt, 0, ',', '.')),
                        'updated_by'        => $userName,
                        'version_no'        => ($fk->version_no ?? 1) + 1,
                    ]);

                    $remainingCredit = round($remainingCredit - $deductAmt, 2);
                }

                // Terbitkan Jurnal Umum RETUR_PENJUALAN jika faktur asal sudah diposting ke GL
                $journaledFaktur = $activeFaktursForCredit->first(fn ($fk) => $fk->jurnal_id !== null);
                if ($journaledFaktur) {
                    $actorUser = $user instanceof User ? $user : auth()->user();
                    $pengaturan = $this->getPengaturanJurnalService();
                    $creditCoaKode = $pengaturan->getCoaKode('PIUTANG_USAHA', '1120');
                    $this->catatJurnalReturPenjualan(
                        retur: $returHdr->loadMissing(['details', 'order', 'customer']),
                        fakturAsal: $journaledFaktur,
                        tglJurnal: $tglRetur,
                        creditCoaKode: $creditCoaKode,
                        creditKeterangan: "Potong Piutang Retur {$returNo} - " . ($header->customer?->customer_nm ?? 'Customer'),
                        user: $actorUser
                    );
                }
            }

            // 2. TUKAR_GULING: Kurangi kirim_qty di SO Detail & buka kembali SO ke PARTIAL agar masuk antrean Pengeluaran Barang
            if ($tindakanCd === 'TUKAR_GULING') {
                foreach ($detailsToSave as $dtlData) {
                    $soDtl = DatSoDtl::where('sodtl_id', $dtlData['sodtl_id'])->lockForUpdate()->first();
                    if ($soDtl) {
                        $newKirim = max(0, round((float) $soDtl->kirim_qty - (float) $dtlData['qty_retur'], 4));
                        $soDtl->update(['kirim_qty' => $newKirim]);
                    }
                }
                $recalcTerkirim = (float) DatSoDtl::where('so_id', $header->so_id)->sum('kirim_qty');
                $header->status_cd = 'PARTIAL';
                $header->total_terkirim_qty = $recalcTerkirim;
            }

            // Catat ke log catatan SO
            $actionLabel = match ($tindakanCd) {
                'POTONG_TAGIHAN' => 'Potong Tagihan',
                'TUKAR_GULING'   => 'Kirim Ulang (Buka Antrean Kirim Pengganti)',
                'REFUND_TUNAI'   => 'Refund Tunai (Menunggu Pengeluaran Kas/Bank)',
                default          => $tindakanCd,
            };
            $note = ($header->catatan_txt ? $header->catatan_txt . "\n" : "") .
                "[RETUR PENJUALAN {$returNo}]: {$totalQtyRetur} unit diretur ({$actionLabel}).";
            $header->update([
                'status_cd'          => $header->status_cd,
                'total_terkirim_qty' => $header->total_terkirim_qty,
                'catatan_txt'        => $note,
                'version_no'         => $header->version_no + 1,
            ]);

            Log::info("Retur Penjualan {$returNo} untuk SO {$header->so_no} berhasil dicatat: {$totalQtyRetur} unit, Rp {$totalNilaiRetur} oleh {$userName}");

            return $returHdr;
        });
    }

    /**
     * Batalkan dokumen retur penjualan (Void) dan keluarkan kembali stok yang telah dimasukkan.
     */
    public function voidSalesReturn(int $returId, string $reason, ?string $userName = null): DatSoReturHdr
    {
        return DB::transaction(function () use ($returId, $reason, $userName) {
            $retur = DatSoReturHdr::with(['details.barang', 'order'])->lockForUpdate()->findOrFail($returId);

            if ($retur->status_cd !== 'CONFIRMED') {
                throw new Exception("Hanya dokumen retur dengan status Terkonfirmasi yang dapat dibatalkan.");
            }
            if ($retur->tindakan_cd === 'REFUND_TUNAI' && strtoupper((string) $retur->refund_status) === 'SETTLED') {
                throw new Exception("Dokumen retur {$retur->retur_no} tidak dapat dibatalkan karena dana Refund Tunai sudah dicairkan ke customer.");
            }
            if ($retur->tindakan_cd === 'TUKAR_GULING' && (float) ($retur->replace_qty_sent ?? 0) > 0) {
                throw new Exception("Dokumen retur {$retur->retur_no} tidak dapat dibatalkan karena barang pengganti Kirim Ulang (Replace) sudah sebagian/seluruhnya dikirim.");
            }

            // Keluarkan kembali stok fisik dari gudang retur (hanya untuk kuantitas yang pernah masuk persediaan)
            foreach ($retur->details as $dtl) {
                $qtyMasuk = (float) ($dtl->qty_masuk_persediaan ?? 0);
                if ($dtl->qty_masuk_persediaan === null && (float) ($dtl->qty_dimusnahkan ?? 0) == 0) {
                    $qtyMasuk = (float) $dtl->qty_retur;
                }

                if ($qtyMasuk > 0) {
                    [$targetBatchNo, $targetGradeCd] = $this->resolveRollbackBatchAndGrade(
                        (int) $retur->gudang_id,
                        (int) $dtl->barang_id,
                        (string) $dtl->batch_no,
                        $qtyMasuk,
                        $retur->order,
                        $dtl->kondisi_cd
                    );

                    $this->stokService->deductStock(
                        gudangId: $retur->gudang_id,
                        barangId: $dtl->barang_id,
                        batchNo: $targetBatchNo,
                        qty: $qtyMasuk,
                        dokumenNo: $retur->retur_no,
                        keterangan: "Pembatalan Retur Penjualan {$retur->retur_no}: {$reason}",
                        gradeCd: $targetGradeCd,
                        validateBatchStatus: false
                    );
                }
            }

            // Jika TUKAR_GULING di-void sebelum pengganti dikirim, kembalikan kirim_qty & evaluasi status SO
            if ($retur->tindakan_cd === 'TUKAR_GULING' && $retur->order) {
                foreach ($retur->details as $dtl) {
                    $soDtl = DatSoDtl::where('sodtl_id', $dtl->sodtl_id)->lockForUpdate()->first();
                    if ($soDtl) {
                        $restoredKirim = min((float) $soDtl->pesan_qty, round((float) $soDtl->kirim_qty + (float) $dtl->qty_retur, 4));
                        $soDtl->update(['kirim_qty' => $restoredKirim]);
                    }
                }
                $allDtls = DatSoDtl::where('so_id', $retur->so_id)->get();
                $allDone = $allDtls->every(fn($d) => (float) $d->kirim_qty >= (float) $d->pesan_qty);
                $retur->order->update([
                    'status_cd'          => $allDone ? 'COMPLETED' : 'PARTIAL',
                    'total_terkirim_qty' => (float) $allDtls->sum('kirim_qty'),
                    'version_no'         => ($retur->order->version_no ?? 1) + 1,
                ]);
            }

            // Kembalikan nilai tagihan & piutang pada Faktur Penjualan aktif jika retur yang di-void bertipe POTONG_TAGIHAN
            if ($retur->tindakan_cd === 'POTONG_TAGIHAN' && (float) $retur->total_nilai > 0) {
                $targetFaktur = DatFakturHdr::where('so_id', $retur->so_id)
                    ->where('deleted_st', false)
                    ->where('status_pembayaran', '!=', 'BATAL')
                    ->orderByDesc('faktur_id')
                    ->lockForUpdate()
                    ->first();

                if ($targetFaktur) {
                    $restoreAmt = (float) $retur->total_nilai;
                    $newTagihan = round((float) $targetFaktur->total_tagihan + $restoreAmt, 2);
                    $curDibayar = (float) $targetFaktur->total_dibayar;
                    $newSisa = max(0, round($newTagihan - $curDibayar, 2));

                    $newStatus = $targetFaktur->status_pembayaran;
                    if ($targetFaktur->status_pembayaran !== 'TAK_TERTAGIH') {
                        if ($newSisa <= 0) {
                            $newStatus = 'LUNAS';
                        } elseif ($curDibayar > 0) {
                            $newStatus = 'SEBAGIAN';
                        } else {
                            $newStatus = 'BELUM_LUNAS';
                        }
                    }

                    $targetFaktur->update([
                        'total_tagihan'     => $newTagihan,
                        'sisa_piutang'      => $newSisa,
                        'status_pembayaran' => $newStatus,
                        'catatan_txt'       => trim(($targetFaktur->catatan_txt ? $targetFaktur->catatan_txt . "\n" : '') . "[VOID RETUR {$retur->retur_no}]: +Rp " . number_format($restoreAmt, 0, ',', '.')),
                        'updated_by'        => $userName ?? auth()->user()?->name ?? 'System',
                        'version_no'        => ($targetFaktur->version_no ?? 1) + 1,
                    ]);
                }
            }

            $note = ($retur->alasan_txt ? $retur->alasan_txt . "\n" : "") . "[DIBATALKAN/VOID]: " . $reason;
            $retur->update([
                'status_cd'   => 'VOID',
                'alasan_txt'  => $note,
                'updated_by'  => $userName ?? auth()->user()?->name ?? auth()->user()?->nama_lengkap ?? 'System',
                'version_no'  => $retur->version_no + 1,
            ]);

            // Batalkan jurnal umum RETUR_PENJUALAN jika ada jurnal aktif untuk retur ini
            $hasActiveJurnal = DatJurnalHdr::where('ref_no', $retur->retur_no)
                ->where('deleted_st', false)
                ->exists();
            if ($hasActiveJurnal) {
                $this->getJurnalService()->batalkanJurnal($retur->retur_no, auth()->user());
            }

            Log::info("Dokumen Retur Penjualan {$retur->retur_no} telah dibatalkan (VOID) oleh " . ($userName ?? 'System'));

            return $retur;
        });
    }

    /**
     * Catat pencairan dana pengembalian (Refund Tunai / Transfer Bank) kepada customer untuk Retur Penjualan.
     * Mencatat mutasi kas keluar (BKK) dan mengurangi saldo akun Kas/Bank terkait secara atomik.
     */
    public function settleSalesReturnRefund(int $returId, array $data, $user): DatSoReturHdr
    {
        return DB::transaction(function () use ($returId, $data, $user) {
            $retur = DatSoReturHdr::with(['customer', 'order'])->lockForUpdate()->findOrFail($returId);

            if ($retur->status_cd !== 'CONFIRMED') {
                throw new Exception("Hanya dokumen retur berstatus Terkonfirmasi yang dapat diproses pencairan refund-nya.");
            }
            if ($retur->tindakan_cd !== 'REFUND_TUNAI') {
                throw new Exception("Dokumen retur {$retur->retur_no} bukan bertipe Refund Tunai.");
            }
            if (strtoupper((string) $retur->refund_status) === 'SETTLED') {
                throw new Exception("Dana refund untuk retur {$retur->retur_no} sudah pernah dicairkan sebelumnya.");
            }

            $nominal = round((float) $retur->total_nilai, 2);
            if ($nominal <= 0) {
                throw new Exception("Nilai retur adalah Rp 0 sehingga tidak ada dana refund yang perlu dicairkan.");
            }

            $kasBankId = (int) ($data['kas_bank_id'] ?? 0);
            $kasBank = \App\Models\Keuangan\MstKasBank::where('deleted_st', false)
                ->where('active_st', true)
                ->lockForUpdate()
                ->findOrFail($kasBankId);

            $metodeBayar = strtoupper((string) ($data['metode_bayar'] ?? 'TRANSFER'));
            if (!in_array($metodeBayar, ['CASH', 'TRANSFER'], true)) {
                $metodeBayar = $kasBank->tipe_akun === 'KAS' ? 'CASH' : 'TRANSFER';
            }

            if ($metodeBayar === 'CASH' && strtoupper((string) $kasBank->tipe_akun) !== 'KAS') {
                throw new Exception("Metode pembayaran Tunai harus menggunakan akun bertipe KAS.");
            }
            if ($metodeBayar === 'TRANSFER' && strtoupper((string) $kasBank->tipe_akun) !== 'BANK') {
                throw new Exception("Metode pembayaran Transfer Bank harus menggunakan akun bertipe BANK.");
            }

            $saldoSebelum = round((float) $kasBank->saldo_berjalan, 2);
            if (strtoupper((string) $kasBank->tipe_akun) === 'KAS' && $saldoSebelum < $nominal) {
                throw new Exception("Saldo akun kas '{$kasBank->nama_akun}' (Rp " . number_format($saldoSebelum, 0, ',', '.') . ") tidak mencukupi untuk refund sebesar Rp " . number_format($nominal, 0, ',', '.') . ".");
            }

            $saldoSesudah = round($saldoSebelum - $nominal, 2);
            $userName = $user instanceof \App\Models\User
                ? ($user->name ?? $user->nama_lengkap ?? 'System')
                : (is_string($user) ? $user : (auth()->user()?->name ?? 'System'));

            $tglBayar = !empty($data['tgl_bayar']) ? $data['tgl_bayar'] : now()->toDateString();
            $refNo = $metodeBayar === 'TRANSFER' && !empty($data['ref_no']) ? trim((string) $data['ref_no']) : null;
            $catatan = !empty($data['catatan']) ? trim((string) $data['catatan']) : null;

            $kasBank->update([
                'saldo_berjalan' => $saldoSesudah,
                'updated_by'     => $userName,
                'version_no'     => ($kasBank->version_no ?? 1) + 1,
            ]);

            $custNm = $retur->customer?->customer_nm ?? 'Customer';
            $soNo = $retur->order?->so_no ?? '-';
            $ketMutasi = "Refund Retur Penjualan {$retur->retur_no} (SO: {$soNo}) ke {$custNm}";
            if ($refNo) {
                $ketMutasi .= " [Ref: {$refNo}]";
            }
            if ($catatan) {
                $ketMutasi .= " — {$catatan}";
            }

            $mutasi = \App\Models\Keuangan\DatKasMutasi::create([
                'kas_bank_id'     => $kasBank->kas_bank_id,
                'tgl_mutasi'      => $tglBayar,
                'tipe_mutasi'     => 'KELUAR',
                'nominal'         => $nominal,
                'saldo_sebelum'   => $saldoSebelum,
                'saldo_sesudah'   => $saldoSesudah,
                'jenis_transaksi' => 'REFUND_RETUR_PENJUALAN',
                'ref_no'          => $retur->retur_no,
                'ref_id'          => $retur->retur_id,
                'keterangan'      => $ketMutasi,
                'created_by'      => $userName,
                'active_st'       => true,
                'deleted_st'      => false,
                'version_no'      => 1,
            ]);

            $retur->update([
                'refund_status'        => 'SETTLED',
                'refund_settled_at'    => now(),
                'refund_settled_by'    => $userName,
                'refund_kas_bank_id'   => $kasBank->kas_bank_id,
                'refund_kas_mutasi_id' => $mutasi->mutasi_id,
                'refund_metode_bayar'  => $metodeBayar,
                'refund_ref_no'        => $refNo,
                'refund_catatan'       => $catatan,
                'updated_by'           => $userName,
                'version_no'           => ($retur->version_no ?? 1) + 1,
            ]);

            // Terbitkan Jurnal Umum RETUR_PENJUALAN jika faktur asal sudah berjurnal
            $journaledFaktur = DatFakturHdr::where('so_id', $retur->so_id)
                ->where('deleted_st', false)
                ->whereNotIn('status_pembayaran', ['BATAL'])
                ->whereNotNull('jurnal_id')
                ->orderByDesc('faktur_id')
                ->first();

            if ($journaledFaktur) {
                $actorUser = $user instanceof User ? $user : auth()->user();
                $this->catatJurnalReturPenjualan(
                    retur: $retur->loadMissing(['details', 'order', 'customer']),
                    fakturAsal: $journaledFaktur,
                    tglJurnal: $tglBayar,
                    creditCoaKode: $kasBank->getCoaKodeAkun(),
                    creditKeterangan: $ketMutasi,
                    user: $actorUser
                );
            }

            Log::info("Refund Retur Penjualan {$retur->retur_no} sebesar Rp {$nominal} berhasil dicairkan melalui {$kasBank->nama_akun} oleh {$userName}");

            return $retur->fresh(['customer', 'order', 'refundKasBank']);
        });
    }

    /**
     * Terbitkan Jurnal Umum RETUR_PENJUALAN (Potong Tagihan atau Refund Tunai).
     */
    protected function catatJurnalReturPenjualan(
        DatSoReturHdr $retur,
        DatFakturHdr $fakturAsal,
        string $tglJurnal,
        string $creditCoaKode,
        string $creditKeterangan,
        ?User $user = null
    ): ?DatJurnalHdr {
        $totalNilai = round((float) $retur->total_nilai, 2);
        if ($totalNilai <= 0.0001) {
            return null;
        }

        $alreadyJournaled = DatJurnalHdr::where('ref_no', $retur->retur_no)
            ->where('deleted_st', false)
            ->exists();
        if ($alreadyJournaled) {
            return null;
        }

        $ppnPersen = (float) ($fakturAsal->ppn_persen ?? 0);
        $hasPpn = $ppnPersen > 0.0001 && (float) ($fakturAsal->ppn_nominal ?? 0) > 0.0001;

        if ($hasPpn) {
            $dppRetur = round($totalNilai / (1 + ($ppnPersen / 100)), 2);
            $ppnRetur = round($totalNilai - $dppRetur, 2);
        } else {
            $dppRetur = $totalNilai;
            $ppnRetur = 0.0;
        }

        $pengaturan = $this->getPengaturanJurnalService();
        $custNm = $retur->customer?->customer_nm ?? 'Customer';
        $soNo = $retur->order?->so_no ?? '-';
        $keterangan = "Retur Penjualan {$retur->retur_no} (SO: {$soNo}) - {$custNm}";

        $akunPpnKeluaran = $pengaturan->getCoaKode('PENJUALAN_AKUN_PPN_KELUARAN', '2201');
        if (!empty($fakturAsal->pajak_id)) {
            $pajakPpn = MstPajak::with(['coaPenjualan', 'coaPembelian'])->find($fakturAsal->pajak_id);
            if ($pajakPpn) {
                $akunPpnKeluaran = $pajakPpn->coaPenjualan?->kode_akun ?? $pajakPpn->coa?->kode_akun ?? $akunPpnKeluaran;
            }
        }

        $hppKembali = $this->calculateHppReturMasukPersediaan($retur);

        $keyedEntries = [
            'PENJUALAN_AKUN_RETUR' => [
                'kode_akun'  => $pengaturan->getCoaKode('PENJUALAN_AKUN_RETUR', '4101'),
                'debet'      => $dppRetur,
                'kredit'     => 0.0,
                'keterangan' => $keterangan,
            ],
            'PENJUALAN_AKUN_PPN_KELUARAN' => $ppnRetur > 0.0001 ? [
                'kode_akun'  => $akunPpnKeluaran,
                'debet'      => $ppnRetur,
                'kredit'     => 0.0,
                'keterangan' => "PPN Keluaran Retur - {$keterangan}",
            ] : null,
            'PIUTANG_USAHA' => [
                'kode_akun'  => $creditCoaKode,
                'debet'      => 0.0,
                'kredit'     => $totalNilai,
                'keterangan' => $creditKeterangan,
            ],
            'PENJUALAN_AKUN_PERSEDIAAN_FG' => $hppKembali > 0.0001 ? [
                'kode_akun'  => $pengaturan->getCoaKode('PENJUALAN_AKUN_PERSEDIAAN_FG', '1152'),
                'debet'      => $hppKembali,
                'kredit'     => 0.0,
                'keterangan' => "Persediaan FG Masuk Retur - {$keterangan}",
            ] : null,
            'PENJUALAN_AKUN_HPP' => $hppKembali > 0.0001 ? [
                'kode_akun'  => $pengaturan->getCoaKode('PENJUALAN_AKUN_HPP', '5000'),
                'debet'      => 0.0,
                'kredit'     => $hppKembali,
                'keterangan' => "Pembalikan HPP Retur - {$keterangan}",
            ] : null,
        ];

        $entries = $pengaturan->orderEntries('PENJUALAN', $keyedEntries);

        return $this->getJurnalService()->catatJurnal(
            tipeTransaksi: 'RETUR_PENJUALAN',
            tglJurnal: $tglJurnal,
            refNo: $retur->retur_no,
            refId: $retur->retur_id,
            keterangan: $keterangan,
            entries: $entries,
            user: $user
        );
    }

    /**
     * Hitung total HPP barang retur yang masuk kembali ke persediaan (MASUK_PERSEDIAAN).
     */
    protected function calculateHppReturMasukPersediaan(DatSoReturHdr $retur): float
    {
        $totalHpp = 0.0;
        foreach ($retur->details as $dtl) {
            $qtyMasuk = (float) ($dtl->qty_masuk_persediaan ?? 0);
            if ($qtyMasuk <= 0.0001 || strtoupper((string) $dtl->perlakuan_cd) === 'DIMUSNAHKAN') {
                continue;
            }

            $baseQuery = DatStokBatch::where('barang_id', $dtl->barang_id)
                ->where('batch_no', $dtl->batch_no)
                ->where('deleted_st', false);

            $batch = (clone $baseQuery)
                ->where('gudang_id', $retur->gudang_id)
                ->whereRaw("COALESCE(grade_cd, '') != 'RETUR'")
                ->first()
                ?? (clone $baseQuery)->where('gudang_id', $retur->gudang_id)->first()
                ?? $baseQuery->first();

            if ($batch && (float) $batch->harga_satuan > 0) {
                $totalHpp += $qtyMasuk * (float) $batch->harga_satuan;
            }
        }

        return round($totalHpp, 2);
    }

    /**
     * Menentukan kode kondisi barang secara otomatis dari teks alasan retur bila kolom kondisi tidak diisi terpisah.
     */
    protected function inferSalesReturnKondisi(?string $alasan): string
    {
        $txt = strtolower(trim((string) ($alasan ?? '')));
        if ($txt === '') {
            return 'RUSAK_KEMASAN';
        }
        if (str_contains($txt, 'kadaluarsa') || str_contains($txt, 'expired')) {
            return 'KADALUARSA';
        }
        if (str_contains($txt, 'remuk') || str_contains($txt, 'melempem')) {
            return 'REMUK_MELEMPEM';
        }
        if (str_contains($txt, 'salah kirim') || str_contains($txt, 'lebih kirim') || str_contains($txt, 'varian')) {
            return 'SALAH_KIRIM';
        }
        if (str_contains($txt, 'reject')) {
            return 'REJECT_CUSTOMER';
        }
        return 'RUSAK_KEMASAN';
    }

    /**
     * Memisahkan identitas stok retur agar tidak pernah tercampur dengan stok utama.
     * Semua barang retur masuk persediaan wajib terpisah sebagai Grade 'RETUR' + status 'HOLD'
     * hingga diputuskan untuk dirilis ulang oleh gudang/QC atau dibongkar lewat Rework.
     *
     * @return array{grade_cd: ?string, status_batch: string}
     */
    protected function resolveReturStockIdentity(?string $kondisiCd, ?string $origGradeCd = null): array
    {
        return [
            'grade_cd'     => 'RETUR',
            'status_batch' => 'HOLD',
        ];
    }

    /**
     * Menentukan pasangan batch_no dan grade_cd yang tepat saat void / rollback edit retur,
     * agar tidak keliru memotong stok utama Grade A / Non-Grade jika terdapat batch_no yang sama.
     *
     * @return array{0: string, 1: ?string}
     */
    protected function resolveRollbackBatchAndGrade(
        int $gudangId,
        int $barangId,
        string $savedBatchNo,
        float $qtyMasuk,
        ?DatSoHdr $order = null,
        ?string $kondisiCd = null
    ): array {
        $candidates = array_values(array_filter(array_unique([
            $savedBatchNo,
            $order ? ('RET-' . $order->so_no) : null,
        ])));

        foreach ($candidates as $batchCandidate) {
            $returGradeRow = \App\Models\Gudang\DatStokBatch::where('gudang_id', $gudangId)
                ->where('barang_id', $barangId)
                ->where('batch_no', $batchCandidate)
                ->where('grade_cd', 'RETUR')
                ->where('deleted_st', false)
                ->where('sisa_qty', '>=', $qtyMasuk)
                ->first();
            if ($returGradeRow) {
                return [$batchCandidate, $returGradeRow->grade_cd];
            }

            $anyRow = \App\Models\Gudang\DatStokBatch::where('gudang_id', $gudangId)
                ->where('barang_id', $barangId)
                ->where('batch_no', $batchCandidate)
                ->where('deleted_st', false)
                ->where('sisa_qty', '>=', $qtyMasuk)
                ->orderByRaw("CASE WHEN grade_cd = 'RETUR' THEN 0 ELSE 1 END")
                ->first();
            if ($anyRow) {
                return [$batchCandidate, $anyRow->grade_cd];
            }
        }

        return [$savedBatchNo, null];
    }

    /**
     * Mengecek apakah dokumen retur penjualan memenuhi syarat untuk diedit.
     *
     * @return array{editable: bool, reason: ?string}
     */
    public function isSalesReturnEditable(DatSoReturHdr $retur): array
    {
        if ($retur->status_cd !== 'CONFIRMED') {
            return [
                'editable' => false,
                'reason'   => "Dokumen retur {$retur->retur_no} berstatus {$retur->status_cd} dan tidak dapat diedit.",
            ];
        }

        if ($retur->tindakan_cd === 'REFUND_TUNAI' && strtoupper((string) ($retur->refund_status ?? '')) === 'SETTLED') {
            return [
                'editable' => false,
                'reason'   => "Dokumen retur {$retur->retur_no} tidak dapat diedit karena dana Refund Tunai sudah dicairkan (SETTLED).",
            ];
        }

        if (
            $retur->tindakan_cd === 'TUKAR_GULING'
            && (
                (float) ($retur->replace_qty_sent ?? 0) > 0.0001
                || in_array(strtoupper((string) ($retur->replace_status ?? '')), ['PARTIAL', 'SETTLED'], true)
            )
        ) {
            return [
                'editable' => false,
                'reason'   => "Dokumen retur {$retur->retur_no} tidak dapat diedit karena barang pengganti Kirim Ulang (Replace) sudah dikirim.",
            ];
        }

        return [
            'editable' => true,
            'reason'   => null,
        ];
    }

    /**
     * Deteksi apakah terdapat perubahan aktual pada header/item retur penjualan (No-Op Check).
     */
    protected function hasSalesReturnChanges(DatSoReturHdr $retur, array $data): bool
    {
        $oldTgl = $retur->retur_tgl instanceof \Carbon\CarbonInterface
            ? $retur->retur_tgl->format('Y-m-d')
            : date('Y-m-d', strtotime((string) $retur->retur_tgl));
        $newTgl = !empty($data['retur_tgl']) ? date('Y-m-d', strtotime((string) $data['retur_tgl'])) : $oldTgl;

        if ($oldTgl !== $newTgl) {
            return true;
        }
        if ((int) $retur->gudang_id !== (int) ($data['gudang_id'] ?? $retur->gudang_id)) {
            return true;
        }
        if ((string) $retur->tindakan_cd !== (string) ($data['tindakan_cd'] ?? $retur->tindakan_cd)) {
            return true;
        }
        if (trim((string) ($retur->alasan_txt ?? '')) !== trim((string) ($data['alasan_txt'] ?? ''))) {
            return true;
        }

        $oldItems = $retur->details
            ->map(fn($d) => [
                'sodtl_id'     => (int) $d->sodtl_id,
                'qty_retur'    => round((float) $d->qty_retur, 4),
                'perlakuan_cd' => strtoupper(trim((string) ($d->perlakuan_cd ?: 'MASUK_PERSEDIAAN'))),
                'kondisi_cd'   => strtoupper(trim((string) ($d->kondisi_cd ?: 'RUSAK_KEMASAN'))),
                'batch_no'     => trim((string) ($d->batch_no ?? '')),
            ])
            ->sortBy('sodtl_id')
            ->values()
            ->all();

        $defaultBatch = $retur->order ? ('RET-' . $retur->order->so_no) : '';
        $inferredKondisi = $this->inferSalesReturnKondisi($data['alasan_txt'] ?? null);
        $newItems = collect($data['items'] ?? [])
            ->filter(fn($i) => (float) ($i['qty_retur'] ?? 0) > 0)
            ->map(fn($i) => [
                'sodtl_id'     => (int) ($i['sodtl_id'] ?? 0),
                'qty_retur'    => round((float) ($i['qty_retur'] ?? 0), 4),
                'perlakuan_cd' => strtoupper(trim((string) ($i['perlakuan_cd'] ?? 'MASUK_PERSEDIAAN'))),
                'kondisi_cd'   => strtoupper(trim((string) (!empty($i['kondisi_cd']) ? $i['kondisi_cd'] : $inferredKondisi))),
                'batch_no'     => trim((string) (!empty($i['batch_no']) ? $i['batch_no'] : $defaultBatch)),
            ])
            ->sortBy('sodtl_id')
            ->values()
            ->all();

        return $oldItems !== $newItems;
    }

    /**
     * Mengecek apakah perubahan edit menyentuh mutasi stok, gudang, qty, disposisi, atau tindakan komersial.
     * Jika false (hanya ubah alasan/tanggal/catatan), update dilakukan tanpa rollback & re-apply Kartu Stok.
     */
    protected function hasSalesReturnStockOrCommercialChanges(DatSoReturHdr $retur, array $data): bool
    {
        if ((int) $retur->gudang_id !== (int) ($data['gudang_id'] ?? $retur->gudang_id)) {
            return true;
        }
        if ((string) $retur->tindakan_cd !== (string) ($data['tindakan_cd'] ?? $retur->tindakan_cd)) {
            return true;
        }

        $inferredKondisi = $this->inferSalesReturnKondisi($data['alasan_txt'] ?? null);
        $oldCore = $retur->details
            ->map(fn($d) => [
                'sodtl_id'     => (int) $d->sodtl_id,
                'qty_retur'    => round((float) $d->qty_retur, 4),
                'perlakuan_cd' => strtoupper(trim((string) ($d->perlakuan_cd ?: 'MASUK_PERSEDIAAN'))),
                'is_retur_hold' => strtoupper(trim((string) ($d->kondisi_cd ?: 'RUSAK_KEMASAN'))) !== 'SALAH_KIRIM',
            ])
            ->sortBy('sodtl_id')
            ->values()
            ->all();

        $newCore = collect($data['items'] ?? [])
            ->filter(fn($i) => (float) ($i['qty_retur'] ?? 0) > 0)
            ->map(function ($i) use ($inferredKondisi) {
                $k = strtoupper(trim((string) (!empty($i['kondisi_cd']) ? $i['kondisi_cd'] : $inferredKondisi)));
                return [
                    'sodtl_id'      => (int) ($i['sodtl_id'] ?? 0),
                    'qty_retur'     => round((float) ($i['qty_retur'] ?? 0), 4),
                    'perlakuan_cd'  => strtoupper(trim((string) ($i['perlakuan_cd'] ?? 'MASUK_PERSEDIAAN'))),
                    'is_retur_hold' => $k !== 'SALAH_KIRIM',
                ];
            })
            ->sortBy('sodtl_id')
            ->values()
            ->all();

        return $oldCore !== $newCore;
    }

    /**
     * Memperbarui dokumen Retur Penjualan (Metadata Fast-Path jika stok/qty tidak berubah,
     * atau Atomic Rollback & Re-Apply jika gudang/qty/disposisi/tindakan berubah).
     *
     * @return array{retur: DatSoReturHdr, changed: bool}
     */
    public function updateSalesReturn(int $returId, array $data, $user): array
    {
        return DB::transaction(function () use ($returId, $data, $user) {
            $retur = DatSoReturHdr::with(['details.barang', 'order.details.barang.satuanDasar', 'customer'])
                ->where('deleted_st', false)
                ->lockForUpdate()
                ->findOrFail($returId);

            $editCheck = $this->isSalesReturnEditable($retur);
            if (!$editCheck['editable']) {
                throw new Exception($editCheck['reason'] ?? "Dokumen retur {$retur->retur_no} tidak dapat diedit.");
            }

            if (!$this->hasSalesReturnChanges($retur, $data)) {
                return ['retur' => $retur, 'changed' => false];
            }

            $userName = $user instanceof \App\Models\User
                ? ($user->name ?? $user->nama_lengkap ?? 'System')
                : (is_string($user) ? $user : (auth()->user()?->name ?? 'System'));

            // FAST PATH: Jika hanya mengubah alasan/tanggal/nomor batch tampilan tanpa mengubah qty, gudang, disposisi, atau tindakan
            if (!$this->hasSalesReturnStockOrCommercialChanges($retur, $data)) {
                $tglRetur = $data['retur_tgl'] ?? ($retur->retur_tgl instanceof \Carbon\CarbonInterface ? $retur->retur_tgl->format('Y-m-d') : $retur->retur_tgl);
                $inferredKondisi = $this->inferSalesReturnKondisi($data['alasan_txt'] ?? null);
                $itemsBySodtl = collect($data['items'] ?? [])->keyBy(fn($i) => (int) ($i['sodtl_id'] ?? 0));

                $retur->update([
                    'retur_tgl'  => $tglRetur,
                    'alasan_txt' => $data['alasan_txt'] ?? null,
                    'updated_by' => $userName,
                    'version_no' => ($retur->version_no ?? 1) + 1,
                ]);

                foreach ($retur->details as $dtl) {
                    $incoming = $itemsBySodtl->get((int) $dtl->sodtl_id);
                    $newKondisi = !empty($incoming['kondisi_cd']) ? $incoming['kondisi_cd'] : $inferredKondisi;
                    $newBatch = !empty($incoming['batch_no']) ? trim((string) $incoming['batch_no']) : $dtl->batch_no;
                    $dtl->update([
                        'kondisi_cd' => $newKondisi,
                        'batch_no'   => $newBatch,
                    ]);
                }

                Log::info("Metadata Retur Penjualan {$retur->retur_no} diperbarui tanpa mutasi ulang stok oleh {$userName}");

                return ['retur' => $retur->fresh(['details.barang', 'order', 'customer']), 'changed' => true];
            }

            $header = DatSoHdr::with(['details.barang.satuanDasar', 'customer'])
                ->lockForUpdate()
                ->findOrFail($retur->so_id);

            // 1. ROLLBACK MUTASI LAMA (Stok, Tukar Guling SO, & Potong Tagihan Faktur)
            foreach ($retur->details as $oldDtl) {
                $qtyMasukOld = (float) ($oldDtl->qty_masuk_persediaan ?? 0);
                if ($oldDtl->qty_masuk_persediaan === null && (float) ($oldDtl->qty_dimusnahkan ?? 0) == 0) {
                    $qtyMasukOld = (float) $oldDtl->qty_retur;
                }

                if ($qtyMasukOld > 0) {
                    [$targetBatchNo, $targetGradeCd] = $this->resolveRollbackBatchAndGrade(
                        (int) $retur->gudang_id,
                        (int) $oldDtl->barang_id,
                        (string) $oldDtl->batch_no,
                        $qtyMasukOld,
                        $header,
                        $oldDtl->kondisi_cd
                    );

                    $this->stokService->deductStock(
                        gudangId: (int) $retur->gudang_id,
                        barangId: (int) $oldDtl->barang_id,
                        batchNo: $targetBatchNo,
                        qty: $qtyMasukOld,
                        dokumenNo: $retur->retur_no . '-EDIT',
                        keterangan: "Rollback Edit Retur Penjualan {$retur->retur_no}",
                        gradeCd: $targetGradeCd
                    );
                }
            }

            if ($retur->tindakan_cd === 'TUKAR_GULING') {
                foreach ($retur->details as $oldDtl) {
                    $soDtl = DatSoDtl::where('sodtl_id', $oldDtl->sodtl_id)->lockForUpdate()->first();
                    if ($soDtl) {
                        $restoredKirim = min((float) $soDtl->pesan_qty, round((float) $soDtl->kirim_qty + (float) $oldDtl->qty_retur, 4));
                        $soDtl->update(['kirim_qty' => $restoredKirim]);
                    }
                }
                $allDtls = DatSoDtl::where('so_id', $header->so_id)->get();
                $allDone = $allDtls->every(fn($d) => (float) $d->kirim_qty >= (float) $d->pesan_qty);
                $header->status_cd = $allDone ? 'COMPLETED' : 'PARTIAL';
                $header->total_terkirim_qty = (float) $allDtls->sum('kirim_qty');
                $header->save();
                $header->load('details.barang.satuanDasar');
            }

            if ($retur->tindakan_cd === 'POTONG_TAGIHAN' && (float) $retur->total_nilai > 0) {
                $targetFaktur = DatFakturHdr::where('so_id', $header->so_id)
                    ->where('deleted_st', false)
                    ->where('status_pembayaran', '!=', 'BATAL')
                    ->orderByDesc('faktur_id')
                    ->lockForUpdate()
                    ->first();

                if ($targetFaktur) {
                    $restoreAmt = (float) $retur->total_nilai;
                    $newTagihan = round((float) $targetFaktur->total_tagihan + $restoreAmt, 2);
                    $curDibayar = (float) $targetFaktur->total_dibayar;
                    $newSisa = max(0, round($newTagihan - $curDibayar, 2));

                    $newStatus = $targetFaktur->status_pembayaran;
                    if ($targetFaktur->status_pembayaran !== 'TAK_TERTAGIH') {
                        if ($newSisa <= 0) {
                            $newStatus = 'LUNAS';
                        } elseif ($curDibayar > 0) {
                            $newStatus = 'SEBAGIAN';
                        } else {
                            $newStatus = 'BELUM_LUNAS';
                        }
                    }

                    $targetFaktur->update([
                        'total_tagihan'     => $newTagihan,
                        'sisa_piutang'      => $newSisa,
                        'status_pembayaran' => $newStatus,
                        'updated_by'        => $userName,
                        'version_no'        => ($targetFaktur->version_no ?? 1) + 1,
                    ]);
                }
            }

            DatSoReturDtl::where('retur_id', $retur->retur_id)->delete();

            // 2. VALIDASI & RE-APPLY MUTASI BARU
            $defaultGudangId = \App\Models\MasterData\MstGudang::where('gudang_cd', 'GDG-FG')->value('gudang_id') ?? 6;
            $gudangId = !empty($data['gudang_id']) ? (int) $data['gudang_id'] : $defaultGudangId;
            $tglRetur = $data['retur_tgl'] ?? now()->toDateString();
            $tindakanCd = in_array($data['tindakan_cd'] ?? '', ['POTONG_TAGIHAN', 'TUKAR_GULING', 'REFUND_TUNAI'], true)
                ? $data['tindakan_cd']
                : 'POTONG_TAGIHAN';

            $rawItems = $data['items'] ?? [];
            if (empty($rawItems)) {
                throw new Exception("Pilih setidaknya 1 item barang yang akan diretur.");
            }

            $detailsToSave = [];
            $totalQtyRetur = 0;
            $totalQtyMasuk = 0;
            $totalQtyMusnah = 0;
            $totalNilaiRetur = 0;
            $batchNo = 'RET-' . $header->so_no;

            foreach ($rawItems as $item) {
                $sodtlId = (int) ($item['sodtl_id'] ?? 0);
                $qtyRetur = (float) ($item['qty_retur'] ?? 0);
                if ($qtyRetur <= 0) {
                    continue;
                }

                $dtl = $header->details->firstWhere('sodtl_id', $sodtlId);
                if (!$dtl) {
                    throw new Exception("Item pesanan dengan ID {$sodtlId} tidak ditemukan pada dokumen SO ini.");
                }

                $alreadyReturQty = (float) DatSoReturDtl::where('sodtl_id', $sodtlId)
                    ->where('retur_id', '!=', $retur->retur_id)
                    ->whereHas('header', fn($q) => $q->where('status_cd', 'CONFIRMED')->where('deleted_st', false))
                    ->sum('qty_retur');

                $maxReturnable = max(0, (float) $dtl->kirim_qty - $alreadyReturQty);
                if ($qtyRetur > $maxReturnable + 0.0001) {
                    $barangNm = $dtl->barang?->barang_nm ?? "Item #{$sodtlId}";
                    throw new Exception("Kuantitas retur untuk '{$barangNm}' ({$qtyRetur}) melebihi sisa barang yang terkirim ({$maxReturnable}).");
                }

                $perlakuanCd = trim((string) ($item['perlakuan_cd'] ?? 'MASUK_PERSEDIAAN'));
                if (!in_array($perlakuanCd, ['MASUK_PERSEDIAAN', 'DIMUSNAHKAN'], true)) {
                    $perlakuanCd = 'MASUK_PERSEDIAAN';
                }

                $qtyMasuk = $perlakuanCd === 'DIMUSNAHKAN' ? 0 : $qtyRetur;
                $qtyMusnah = $perlakuanCd === 'DIMUSNAHKAN' ? $qtyRetur : 0;

                $effectiveUnitPrice = (float) $dtl->pesan_qty > 0
                    ? ((float) $dtl->subtotal_tagihan / (float) $dtl->pesan_qty)
                    : (float) $dtl->harga_satuan;

                $subtotalRow = round($qtyRetur * $effectiveUnitPrice, 2);

                $shippedBatch = \App\Models\Penjualan\DatPengeluaranDtl::whereHas('header', function ($q) use ($header) {
                    $q->where('so_id', $header->so_id)->where('status_cd', '!=', 'BATAL');
                })
                    ->where('barang_id', $dtl->barang_id)
                    ->whereNotNull('batch_no')
                    ->where('batch_no', '!=', '')
                    ->value('batch_no');

                $itemBatch = !empty($item['batch_no'])
                    ? trim((string) $item['batch_no'])
                    : (!empty($shippedBatch) ? trim((string) $shippedBatch) : $batchNo);

                $kondisiCd = !empty($item['kondisi_cd'])
                    ? strtoupper(trim((string) $item['kondisi_cd']))
                    : $this->inferSalesReturnKondisi($data['alasan_txt'] ?? null);

                if ($qtyMasuk > 0) {
                    $origBatch = \App\Models\Gudang\DatStokBatch::where('gudang_id', $gudangId)
                        ->where('barang_id', $dtl->barang_id)
                        ->where('batch_no', $itemBatch)
                        ->whereRaw("COALESCE(grade_cd, '') != 'RETUR'")
                        ->first()
                        ?? \App\Models\Gudang\DatStokBatch::where('gudang_id', $gudangId)
                            ->where('barang_id', $dtl->barang_id)
                            ->where('batch_no', $itemBatch)
                            ->first();
                    $expiredTgl = $origBatch?->expired_tgl ? $origBatch->expired_tgl->format('Y-m-d') : null;
                    $stockIdentity = $this->resolveReturStockIdentity($kondisiCd, $origBatch?->grade_cd);

                    $ket = "Edit Retur Penjualan SO {$header->so_no} (Masuk Stok - Grade {$stockIdentity['grade_cd']}) - " . ($data['alasan_txt'] ?? 'Retur Customer');
                    $this->stokService->addStock(
                        gudangId: $gudangId,
                        barangId: (int) $dtl->barang_id,
                        batchNo: $itemBatch,
                        qty: $qtyMasuk,
                        expiredTgl: $expiredTgl,
                        dokumenNo: $retur->retur_no . '-EDIT',
                        keterangan: $ket,
                        hargaSatuan: (float) $dtl->harga_satuan,
                        gradeCd: $stockIdentity['grade_cd'],
                        statusBatch: $stockIdentity['status_batch']
                    );
                }
                $detailsToSave[] = [
                    'retur_id'             => $retur->retur_id,
                    'sodtl_id'             => $sodtlId,
                    'barang_id'            => $dtl->barang_id,
                    'batch_no'             => $itemBatch,
                    'qty_retur'            => $qtyRetur,
                    'qty_masuk_persediaan' => $qtyMasuk,
                    'qty_dimusnahkan'      => $qtyMusnah,
                    'perlakuan_cd'         => $perlakuanCd,
                    'harga_satuan'         => $effectiveUnitPrice,
                    'subtotal_nilai'       => $subtotalRow,
                    'kondisi_cd'           => $kondisiCd,
                    'catatan_txt'          => $item['catatan_txt'] ?? null,
                ];

                $totalQtyRetur += $qtyRetur;
                $totalQtyMasuk += $qtyMasuk;
                $totalQtyMusnah += $qtyMusnah;
                $totalNilaiRetur += $subtotalRow;
            }

            if ($totalQtyRetur <= 0) {
                throw new Exception("Total kuantitas barang yang diretur harus lebih besar dari 0.");
            }

            $activeFaktursForCredit = collect();
            if ($tindakanCd === 'POTONG_TAGIHAN') {
                $activeFaktursForCredit = DatFakturHdr::where('so_id', $header->so_id)
                    ->where('deleted_st', false)
                    ->whereNotIn('status_pembayaran', ['BATAL', 'TAK_TERTAGIH'])
                    ->orderByDesc('sisa_piutang')
                    ->orderByDesc('faktur_id')
                    ->lockForUpdate()
                    ->get();

                $totalSisaPiutang = (float) $activeFaktursForCredit->sum('sisa_piutang');
                if ($totalSisaPiutang <= 0.01) {
                    throw new Exception("Faktur untuk pesanan {$header->so_no} sudah berstatus LUNAS (sisa piutang Rp 0). Pilih Kirim Ulang (Replace) atau Refund Tunai / Transfer.");
                }
                if ($totalNilaiRetur > $totalSisaPiutang + 0.01) {
                    throw new Exception("Nilai retur (Rp " . number_format($totalNilaiRetur, 0, ',', '.') . ") melebihi sisa piutang berjalan (Rp " . number_format($totalSisaPiutang, 0, ',', '.') . ").");
                }
            }

            if ($tindakanCd === 'REFUND_TUNAI') {
                $totalDibayarFaktur = (float) DatFakturHdr::where('so_id', $header->so_id)
                    ->where('deleted_st', false)
                    ->whereNotIn('status_pembayaran', ['BATAL', 'TAK_TERTAGIH'])
                    ->sum('total_dibayar');
                $alreadyRefundedOther = (float) DatSoReturHdr::where('so_id', $header->so_id)
                    ->where('retur_id', '!=', $retur->retur_id)
                    ->where('deleted_st', false)
                    ->where('status_cd', 'CONFIRMED')
                    ->where('tindakan_cd', 'REFUND_TUNAI')
                    ->sum('total_nilai');
                $availableRefund = max(0, round($totalDibayarFaktur - $alreadyRefundedOther, 2));

                if ($availableRefund <= 0.01) {
                    throw new Exception("Faktur untuk pesanan {$header->so_no} belum memiliki pembayaran masuk yang dapat di-refund (dana tersedia Rp 0). Pilih Potong Tagihan (Credit Note) atau Kirim Ulang (Replace).");
                }
                if ($totalNilaiRetur > $availableRefund + 0.01) {
                    throw new Exception("Nilai retur (Rp " . number_format($totalNilaiRetur, 0, ',', '.') . ") melebihi dana pembayaran customer yang tersedia untuk refund (Rp " . number_format($availableRefund, 0, ',', '.') . ").");
                }
            }

            foreach ($detailsToSave as $dtlData) {
                DatSoReturDtl::create($dtlData);
            }

            if ($tindakanCd === 'POTONG_TAGIHAN' && $totalNilaiRetur > 0) {
                $remainingCredit = (float) $totalNilaiRetur;
                foreach ($activeFaktursForCredit as $fk) {
                    if ($remainingCredit <= 0) {
                        break;
                    }
                    $curSisa = (float) $fk->sisa_piutang;
                    if ($curSisa <= 0) {
                        continue;
                    }
                    $deductAmt = min($curSisa, $remainingCredit);
                    $newTagihan = max(0, round((float) $fk->total_tagihan - $deductAmt, 2));
                    $curDibayar = (float) $fk->total_dibayar;
                    $newSisa = max(0, round($newTagihan - $curDibayar, 2));

                    $newStatus = $fk->status_pembayaran;
                    if ($fk->status_pembayaran !== 'TAK_TERTAGIH') {
                        if ($newSisa <= 0) {
                            $newStatus = 'LUNAS';
                        } elseif ($curDibayar > 0) {
                            $newStatus = 'SEBAGIAN';
                        } else {
                            $newStatus = 'BELUM_LUNAS';
                        }
                    }

                    $fk->update([
                        'total_tagihan'     => $newTagihan,
                        'sisa_piutang'      => $newSisa,
                        'status_pembayaran' => $newStatus,
                        'catatan_txt'       => trim(($fk->catatan_txt ? $fk->catatan_txt . "\n" : '') . "[EDIT RETUR {$retur->retur_no}]: -Rp " . number_format($deductAmt, 0, ',', '.')),
                        'updated_by'        => $userName,
                        'version_no'        => ($fk->version_no ?? 1) + 1,
                    ]);
                    $remainingCredit = round($remainingCredit - $deductAmt, 2);
                }

                // Terbitkan Jurnal Umum RETUR_PENJUALAN jika faktur asal sudah diposting ke GL
                $journaledFaktur = $activeFaktursForCredit->first(fn ($fk) => $fk->jurnal_id !== null);
                if ($journaledFaktur) {
                    $actorUser = $user instanceof User ? $user : auth()->user();
                    $pengaturan = $this->getPengaturanJurnalService();
                    $creditCoaKode = $pengaturan->getCoaKode('PIUTANG_USAHA', '1120');
                    $this->catatJurnalReturPenjualan(
                        retur: $returHdr->loadMissing(['details', 'order', 'customer']),
                        fakturAsal: $journaledFaktur,
                        tglJurnal: $tglRetur,
                        creditCoaKode: $creditCoaKode,
                        creditKeterangan: "Potong Piutang Retur {$returNo} - " . ($header->customer?->customer_nm ?? 'Customer'),
                        user: $actorUser
                    );
                }
            }

            if ($tindakanCd === 'TUKAR_GULING') {
                foreach ($detailsToSave as $dtlData) {
                    $soDtl = DatSoDtl::where('sodtl_id', $dtlData['sodtl_id'])->lockForUpdate()->first();
                    if ($soDtl) {
                        $newKirim = max(0, round((float) $soDtl->kirim_qty - (float) $dtlData['qty_retur'], 4));
                        $soDtl->update(['kirim_qty' => $newKirim]);
                    }
                }
                $header->status_cd = 'PARTIAL';
                $header->total_terkirim_qty = (float) DatSoDtl::where('so_id', $header->so_id)->sum('kirim_qty');
                $header->version_no = ($header->version_no ?? 1) + 1;
                $header->save();
            }

            $retur->update([
                'retur_tgl'                  => $tglRetur,
                'gudang_id'                  => $gudangId,
                'tindakan_cd'                => $tindakanCd,
                'refund_status'              => $tindakanCd === 'REFUND_TUNAI' ? 'PENDING' : null,
                'replace_status'             => $tindakanCd === 'TUKAR_GULING' ? 'OPEN' : null,
                'replace_qty_sent'           => 0,
                'total_qty'                  => $totalQtyRetur,
                'total_qty_masuk_persediaan' => $totalQtyMasuk,
                'total_qty_dimusnahkan'      => $totalQtyMusnah,
                'total_nilai'                => $totalNilaiRetur,
                'alasan_txt'                 => $data['alasan_txt'] ?? null,
                'updated_by'                 => $userName,
                'version_no'                 => ($retur->version_no ?? 1) + 1,
            ]);

            Log::info("Dokumen Retur Penjualan {$retur->retur_no} berhasil diperbarui (EDIT) oleh {$userName}");

            return ['retur' => $retur->fresh(['details.barang', 'order', 'customer']), 'changed' => true];
        });
    }

    /**
     * Mengambil daftar Retur Penjualan dengan pagination, pencarian, dan filter bertingkat.
     */
    public function getReturnsPaginated(
        int $perPage = 15,
        ?string $search = null,
        array $filters = []
    ): LengthAwarePaginator {
        $query = DatSoReturHdr::with([
            'order',
            'customer',
            'gudang',
            'refundKasBank',
            'replacePengeluaran',
            'details.barang.satuanDasar'
        ])->active();

        if (!empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('retur_no', 'LIKE', "%{$search}%")
                  ->orWhere('alasan_txt', 'LIKE', "%{$search}%")
                  ->orWhereHas('order', fn($oq) => $oq->where('so_no', 'LIKE', "%{$search}%"))
                  ->orWhereHas('customer', fn($cq) => $cq->where('customer_nm', 'LIKE', "%{$search}%")->orWhere('customer_cd', 'LIKE', "%{$search}%"))
                  ->orWhereHas('details.barang', fn($bq) => $bq->where('barang_nm', 'LIKE', "%{$search}%")->orWhere('barang_cd', 'LIKE', "%{$search}%"));
            });
        }

        if (!empty($filters['customer_id'])) {
            $query->where('customer_id', $filters['customer_id']);
        }

        if (!empty($filters['gudang_id'])) {
            $query->where('gudang_id', $filters['gudang_id']);
        }

        if (!empty($filters['tindakan_cd'])) {
            $query->where('tindakan_cd', $filters['tindakan_cd']);
        }

        if (!empty($filters['status_cd'])) {
            $query->where('status_cd', $filters['status_cd']);
        }

        if (!empty($filters['settle_status'])) {
            $settle = strtoupper((string) $filters['settle_status']);
            if ($settle === 'PENDING') {
                $query->where('status_cd', 'CONFIRMED')
                    ->where(function ($sq) {
                        $sq->where(function ($q) {
                            $q->where('tindakan_cd', 'REFUND_TUNAI')
                              ->where(fn($rq) => $rq->whereNull('refund_status')->orWhere('refund_status', '!=', 'SETTLED'));
                        })->orWhere(function ($q) {
                            $q->where('tindakan_cd', 'TUKAR_GULING')
                              ->where(fn($rq) => $rq->whereNull('replace_status')->orWhere('replace_status', '!=', 'SETTLED'));
                        });
                    });
            } elseif ($settle === 'SETTLED') {
                $query->where('status_cd', 'CONFIRMED')
                    ->where(function ($sq) {
                        $sq->where('tindakan_cd', 'POTONG_TAGIHAN')
                           ->orWhere(fn($q) => $q->where('tindakan_cd', 'REFUND_TUNAI')->where('refund_status', 'SETTLED'))
                           ->orWhere(fn($q) => $q->where('tindakan_cd', 'TUKAR_GULING')->where('replace_status', 'SETTLED'));
                    });
            }
        }

        if (!empty($filters['date_from'])) {
            $query->whereDate('retur_tgl', '>=', $filters['date_from']);
        }

        if (!empty($filters['date_to'])) {
            $query->whereDate('retur_tgl', '<=', $filters['date_to']);
        }

        return $query->orderBy('retur_tgl', 'desc')
            ->orderBy('retur_id', 'desc')
            ->paginate($perPage);
    }

    /**
     * Mengambil seluruh data retur penjualan sesuai filter untuk keperluan Export Excel.
     */
    public function getReturnsForExport(
        ?string $search = null,
        array $filters = []
    ): \Illuminate\Database\Eloquent\Collection {
        $query = DatSoReturHdr::with([
            'order.pengeluaran.details',
            'order.faktur',
            'customer',
            'gudang',
            'details.barang.satuanDasar'
        ])->active();

        if (!empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('retur_no', 'LIKE', "%{$search}%")
                  ->orWhere('alasan_txt', 'LIKE', "%{$search}%")
                  ->orWhereHas('order', fn($oq) => $oq->where('so_no', 'LIKE', "%{$search}%"))
                  ->orWhereHas('customer', fn($cq) => $cq->where('customer_nm', 'LIKE', "%{$search}%")->orWhere('customer_cd', 'LIKE', "%{$search}%"))
                  ->orWhereHas('details.barang', fn($bq) => $bq->where('barang_nm', 'LIKE', "%{$search}%")->orWhere('barang_cd', 'LIKE', "%{$search}%"));
            });
        }

        if (!empty($filters['customer_id'])) {
            $query->where('customer_id', $filters['customer_id']);
        }

        if (!empty($filters['gudang_id'])) {
            $query->where('gudang_id', $filters['gudang_id']);
        }

        if (!empty($filters['tindakan_cd'])) {
            $query->where('tindakan_cd', $filters['tindakan_cd']);
        }

        if (!empty($filters['status_cd'])) {
            $query->where('status_cd', $filters['status_cd']);
        }

        if (!empty($filters['settle_status'])) {
            $settle = strtoupper((string) $filters['settle_status']);
            if ($settle === 'PENDING') {
                $query->where('status_cd', 'CONFIRMED')
                    ->where(function ($sq) {
                        $sq->where(function ($q) {
                            $q->where('tindakan_cd', 'REFUND_TUNAI')
                              ->where(fn($rq) => $rq->whereNull('refund_status')->orWhere('refund_status', '!=', 'SETTLED'));
                        })->orWhere(function ($q) {
                            $q->where('tindakan_cd', 'TUKAR_GULING')
                              ->where(fn($rq) => $rq->whereNull('replace_status')->orWhere('replace_status', '!=', 'SETTLED'));
                        });
                    });
            } elseif ($settle === 'SETTLED') {
                $query->where('status_cd', 'CONFIRMED')
                    ->where(function ($sq) {
                        $sq->where('tindakan_cd', 'POTONG_TAGIHAN')
                           ->orWhere(fn($q) => $q->where('tindakan_cd', 'REFUND_TUNAI')->where('refund_status', 'SETTLED'))
                           ->orWhere(fn($q) => $q->where('tindakan_cd', 'TUKAR_GULING')->where('replace_status', 'SETTLED'));
                    });
            }
        }

        if (!empty($filters['date_from'])) {
            $query->whereDate('retur_tgl', '>=', $filters['date_from']);
        }

        if (!empty($filters['date_to'])) {
            $query->whereDate('retur_tgl', '<=', $filters['date_to']);
        }

        return $query->orderBy('retur_tgl', 'desc')
            ->orderBy('retur_id', 'desc')
            ->get();
    }

    /**
     * KPI Ringkasan Metrik Retur Penjualan.
     */
    public function getReturnKpi(): array
    {
        $base = DatSoReturHdr::active();

        $allConfirmed = (clone $base)->where('status_cd', 'CONFIRMED');

        $totalTrx = (clone $base)->count();
        $totalQty = (float) (clone $allConfirmed)->sum('total_qty');
        $totalNilai = (float) (clone $allConfirmed)->sum('total_nilai');
        $qtyBulanIni = (float) (clone $allConfirmed)
            ->whereMonth('retur_tgl', date('m'))
            ->whereYear('retur_tgl', date('Y'))
            ->sum('total_qty');

        return [
            'total_trx'     => $totalTrx,
            'total_qty'     => $totalQty,
            'total_nilai'   => $totalNilai,
            'qty_bulan_ini' => $qtyBulanIni,
        ];
    }

    /**
     * Membatalkan PO Penjualan.
     */
    public function cancel(int $id, ?string $reason = null, ?string $userName = null): DatSoHdr
    {
        return DB::transaction(function () use ($id, $reason, $userName) {
            $header = DatSoHdr::where('so_id', $id)->firstOrFail();

            if ($header->total_kirim_qty > 0) {
                throw new Exception("Dokumen SO tidak dapat dibatalkan karena sudah ada pengiriman barang.");
            }

            $note = $header->catatan_txt ? $header->catatan_txt . "\n[DIBATALKAN]: " . $reason : "[DIBATALKAN]: " . $reason;

            $header->update([
                'status_cd'   => 'CANCELLED',
                'catatan_txt' => $note,
                'updated_by'  => $userName ?? auth()->user()?->name ?? auth()->user()?->nama_lengkap ?? 'System',
            ]);

            return $header;
        });
    }

    /**
     * Soft delete dokumen SO.
     */
    public function delete(int $id, ?string $userName = null): void
    {
        $header = DatSoHdr::where('so_id', $id)->firstOrFail();
        if ($header->total_kirim_qty > 0) {
            throw new Exception("SO yang sudah dalam proses pengiriman tidak dapat dihapus.");
        }

        $header->update([
            'deleted_st' => true,
            'deleted_by' => $userName ?? auth()->user()?->name ?? auth()->user()?->nama_lengkap ?? 'System',
            'deleted_at' => now(),
        ]);
    }

    /**
     * Menghitung kalkulasi komersial item dan total header secara presisi.
     */
    public function calculateOrderTotals(
        array $rawItems,
        float $headerPotonganNominal = 0,
        ?int $pajakId = null,
        ?int $pphId = null,
        ?float $pphPersen = null
    ): array {
        $processedItems = [];
        $totalBruto = 0;
        $totalDiskon = 0;
        $totalPotonganDetail = 0;
        $totalDpp = 0;
        $totalPpn = 0;
        $hasPpn = false;
        $hasNonPpn = false;
        $activePpnRate = \App\Models\MasterData\MstPajak::getActiveSalesPpnRate();

        $pajakCache = [];

        foreach ($rawItems as $item) {
            $qty = (float) ($item['pesan_qty'] ?? 0);
            $harga = (float) ($item['harga_satuan'] ?? 0);
            $diskonPersen = (float) ($item['diskon_persen'] ?? 0);
            $potonganRp = (float) ($item['potongan_nominal'] ?? 0);
            $itemPajakId = !empty($item['pajak_id']) ? (int) $item['pajak_id'] : $pajakId;
            $isItemTaxable = MstPajak::isTaxableCode($item['ppn_tipe'] ?? 'NON_PPN');
            $ppnTipe = $isItemTaxable ? 'PPN_11' : 'NON_PPN';

            $brutoBaris = $qty * $harga;
            $diskonBaris = $brutoBaris * ($diskonPersen / 100);
            $nettoBaris = max(0, $brutoBaris - $diskonBaris - $potonganRp);
            $hargaNetto = $qty > 0 ? ($nettoBaris / $qty) : 0;

            if ($itemPajakId) {
                if (!array_key_exists($itemPajakId, $pajakCache)) {
                    $pajakCache[$itemPajakId] = MstPajak::find($itemPajakId);
                }
                $pajakModel = $pajakCache[$itemPajakId];
                if ($pajakModel) {
                    $ppnPersen = (float) $pajakModel->tarif_persen;
                    $ppnBaris = round($nettoBaris * ($ppnPersen / 100), 2);
                    $ppnTipe = $ppnPersen > 0 ? 'PPN_11' : 'NON_PPN';
                    if ($ppnPersen > 0) {
                        $hasPpn = true;
                    } else {
                        $hasNonPpn = true;
                    }
                } elseif ($isItemTaxable && $activePpnRate > 0) {
                    $hasPpn = true;
                    $ppnPersen = $activePpnRate;
                    $ppnBaris = round($nettoBaris * ($activePpnRate / 100), 2);
                } else {
                    $hasNonPpn = true;
                    $ppnPersen = 0.0;
                    $ppnBaris = 0.0;
                }
            } elseif ($isItemTaxable && $activePpnRate > 0) {
                $hasPpn = true;
                $ppnPersen = $activePpnRate;
                $ppnBaris = round($nettoBaris * ($activePpnRate / 100), 2);
            } else {
                $hasNonPpn = true;
                $ppnPersen = 0.0;
                $ppnBaris = 0.0;
            }

            $tagihanBaris = $nettoBaris + $ppnBaris;

            $totalBruto += $brutoBaris;
            $totalDiskon += $diskonBaris;
            $totalPotonganDetail += $potonganRp;
            $totalDpp += $nettoBaris;
            $totalPpn += $ppnBaris;

            $processedItems[] = [
                'barang_id'        => (int) $item['barang_id'],
                'pesan_qty'        => $qty,
                'satuan'           => $item['satuan'] ?? null,
                'harga_satuan'     => $harga,
                'diskon_persen'    => $diskonPersen,
                'diskon_nominal'   => $diskonBaris,
                'potongan_nominal' => $potonganRp,
                'harga_netto'      => $hargaNetto,
                'subtotal_netto'   => $nettoBaris,
                'pajak_id'         => $itemPajakId,
                'ppn_tipe'         => $ppnTipe,
                'ppn_persen'       => $ppnPersen,
                'ppn_nominal'      => $ppnBaris,
                'subtotal_tagihan' => $tagihanBaris,
                'catatan_txt'      => $item['catatan_txt'] ?? null,
            ];
        }

        $grandPotongan = $totalPotonganDetail + $headerPotonganNominal;
        $finalDpp = max(0, $totalDpp - $headerPotonganNominal);

        $resolvedPphPersen = (float) ($pphPersen ?? 0);
        if ($pphId && $resolvedPphPersen <= 0) {
            $pphModel = MstPajak::find($pphId);
            if ($pphModel) {
                $resolvedPphPersen = (float) $pphModel->tarif_persen;
            }
        }
        $pphNominal = $resolvedPphPersen > 0 ? round($finalDpp * ($resolvedPphPersen / 100), 2) : 0.0;
        $grandTotal = max(0, $finalDpp + $totalPpn - $pphNominal);

        $overallPpnTipe = 'NON_PPN';
        if ($hasPpn && $hasNonPpn) {
            $overallPpnTipe = 'MIXED';
        } elseif ($hasPpn) {
            $overallPpnTipe = 'PPN_11';
        }

        return [
            'items'            => $processedItems,
            'subtotal_bruto'   => $totalBruto,
            'diskon_total'     => $totalDiskon,
            'potongan_nominal' => $grandPotongan,
            'dpp_nominal'      => $finalDpp,
            'pajak_id'         => $pajakId,
            'ppn_tipe'         => $overallPpnTipe,
            'ppn_persen'       => $overallPpnTipe === 'NON_PPN' ? 0.0 : $activePpnRate,
            'ppn_nominal'      => $totalPpn,
            'pph_id'           => $pphId,
            'pph_persen'       => $resolvedPphPersen,
            'pph_nominal'      => $pphNominal,
            'total_tagihan'    => $grandTotal,
        ];
    }

    /**
     * Mesin Pengawas & Peringatan Dini Syarat Pembayaran (TOP & Piutang Guard Engine).
     * Mendeteksi status piutang, keterlambatan tempo hari, dan aturan batas 1 nota.
     */
    public function checkCustomerTopStatus(int $customerId): array
    {
        $customer = MstCustomer::find($customerId);
        if (!$customer) {
            return [
                'status'      => 'SAFE',
                'badge_class' => 'safe',
                'badge_label' => 'Customer Tidak Ditemukan',
                'title'       => 'Data Tidak Ditemukan',
                'message'     => 'Customer ID tidak valid.',
                'can_proceed' => true,
                'invoices'    => [],
            ];
        }

        $topRaw = trim((string)($customer->top_txt ?? ''));
        $topLower = strtolower($topRaw);
        $klasifikasi = strtoupper(trim((string)($customer->klasifikasi ?? '')));
        $today = Carbon::today(config('app.timezone', 'Asia/Jakarta'));

        // 1. Klasifikasi Jenis TOP
        $topType = 'DAYS';
        $topDays = 14;

        if (str_contains($topLower, 'nota')) {
            $topType = 'NOTA'; // Contoh: "Tinggal 1 Nota", "1 Nota"
        } elseif (preg_match('/(\d+)\s*hari/i', $topLower, $m)) {
            $topType = 'DAYS';
            $topDays = (int) $m[1];
        } elseif (str_contains($topLower, 'tunai') || str_contains($topLower, 'cash') || str_contains($topLower, 'cod')) {
            $topType = 'TUNAI';
        } elseif (in_array($klasifikasi, ['IDM', 'MIDI_ALFA', 'IFM']) || empty($topRaw) || str_contains($topLower, 'modern')) {
            $topType = 'MODERN_TRADE';
        }

        // 1.5 Cek Rekam Jejak Piutang Macet / Tak Tertagih (Bad Debt History)
        $badDebtFakturs = DatFakturHdr::where('customer_id', $customerId)
            ->where('deleted_st', false)
            ->where('status_pembayaran', 'TAK_TERTAGIH')
            ->orderBy('tgl_macet', 'desc')
            ->get();

        $hasBadDebt = $badDebtFakturs->count() > 0;
        $totalBadDebt = (float) $badDebtFakturs->sum('sisa_piutang');
        $badDebtList = [];
        foreach ($badDebtFakturs as $bdf) {
            $badDebtList[] = [
                'faktur_no'     => $bdf->faktur_no,
                'faktur_tgl'    => $bdf->faktur_tgl?->format('d/m/Y') ?? '-',
                'tgl_macet'     => $bdf->tgl_macet?->format('d/m/Y') ?? ($bdf->updated_at?->format('d/m/Y') ?? '-'),
                'sisa_nominal'  => (float) $bdf->sisa_piutang,
                'sisa_formatted'=> 'Rp ' . number_format((float) $bdf->sisa_piutang, 0, ',', '.'),
                'alasan'        => $bdf->alasan_macet ?: 'Penghapusan piutang tidak tertagih',
                'petugas'       => $bdf->macet_by ?: 'System',
            ];
        }

        // 2. Kumpulkan Seluruh Faktur Belum Lunas (dat_faktur_hdr)
        $unpaidFakturs = DatFakturHdr::where('customer_id', $customerId)
            ->where('deleted_st', false)
            ->where('active_st', true)
            ->where(function ($q) {
                $q->whereNotIn('status_pembayaran', ['LUNAS', 'TAK_TERTAGIH', 'BATAL'])
                  ->orWhereNull('status_pembayaran');
            })
            ->where('sisa_piutang', '>', 0)
            ->orderBy('tgl_jatuh_tempo', 'asc')
            ->orderBy('faktur_tgl', 'asc')
            ->get();

        // Kumpulkan seluruh so_id & faktur_no yang sudah memiliki faktur aktif (termasuk yang sudah LUNAS)
        // agar SO yang sudah difakturkan tidak terhitung ulang sebagai nota gantung.
        $allActiveFakturs = DatFakturHdr::where('customer_id', $customerId)
            ->where('deleted_st', false)
            ->where('active_st', true)
            ->where(function ($q) {
                $q->where('status_pembayaran', '!=', 'BATAL')
                  ->orWhereNull('status_pembayaran');
            })
            ->get(['so_id', 'faktur_no']);

        $invoicedSoIds = $allActiveFakturs->pluck('so_id')->filter()->map(fn ($id) => (int) $id)->unique()->toArray();
        $allFakturNos = $allActiveFakturs->pluck('faktur_no')->filter()->unique()->toArray();

        // 3. Kumpulkan juga SO yang SUDAH dikirim (PARTIAL/COMPLETED) tapi belum memiliki faktur aktif
        // (SO yang belum dikirim seperti DRAFT/PENDING_APPROVAL/APPROVED belum menimbulkan piutang!)
        $unpaidSos = DatSoHdr::with(['payments.header', 'returns'])
            ->where('customer_id', $customerId)
            ->whereIn('status_cd', ['PARTIAL', 'COMPLETED'])
            ->where('deleted_st', false)
            ->where('active_st', true)
            ->get()
            ->filter(function ($so) use ($invoicedSoIds, $allFakturNos) {
                if (in_array((int) $so->so_id, $invoicedSoIds, true)) {
                    return false;
                }
                $fakturNo = $so->faktur_no;
                return $so->sisa_tagihan > 0 && (!$fakturNo || !in_array($fakturNo, $allFakturNos, true));
            });

        // 4. Normalisasi Dokumen Piutang
        $invoiceList = [];
        $totalPiutang = 0;
        $overdueCount = 0;
        $overdueTotal = 0;
        $dueSoonCount = 0;
        $dueSoonTotal = 0;

        foreach ($unpaidFakturs as $faktur) {
            $sisa = (float) $faktur->sisa_piutang;
            $totalPiutang += $sisa;

            $tglFaktur = $faktur->faktur_tgl ? Carbon::parse($faktur->faktur_tgl)->timezone(config('app.timezone', 'Asia/Jakarta')) : $today;
            $tglTempo = $faktur->tgl_jatuh_tempo ? Carbon::parse($faktur->tgl_jatuh_tempo)->timezone(config('app.timezone', 'Asia/Jakarta')) : $tglFaktur->copy()->addDays($topDays);

            // Selisih hari (positif = sisa hari, negatif = lewat tempo)
            $diffDays = $today->diffInDays($tglTempo, false);

            $invStatus = 'ACTIVE';
            $statusLabel = 'Sisa ' . $diffDays . ' Hari';
            if ($diffDays < 0) {
                $invStatus = 'OVERDUE';
                $statusLabel = 'Lewat ' . abs($diffDays) . ' Hari';
                $overdueCount++;
                $overdueTotal += $sisa;
            } elseif ($diffDays <= 3) {
                $invStatus = 'DUE_SOON';
                $statusLabel = ($diffDays === 0) ? 'Jatuh Tempo Hari Ini' : 'Sisa ' . $diffDays . ' Hari (H-' . $diffDays . ')';
                $dueSoonCount++;
                $dueSoonTotal += $sisa;
            }

            $invoiceList[] = [
                'doc_no'          => $faktur->faktur_no ?: 'FAKTUR-DRAFT',
                'doc_type'        => 'FAKTUR',
                'doc_tgl'         => $tglFaktur->format('d/m/Y'),
                'tgl_jatuh_tempo' => $tglTempo->format('d/m/Y'),
                'sisa_nominal'    => $sisa,
                'sisa_formatted'  => 'Rp ' . number_format($sisa, 0, ',', '.'),
                'status'          => $invStatus,
                'days_diff'       => $diffDays,
                'status_label'    => $statusLabel,
            ];
        }

        foreach ($unpaidSos as $so) {
            $sisa = (float) $so->sisa_tagihan;
            $totalPiutang += $sisa;

            $tglSo = $so->so_tgl ? Carbon::parse($so->so_tgl)->timezone(config('app.timezone', 'Asia/Jakarta')) : $today;
            $tglTempo = $tglSo->copy()->addDays($topDays);
            $diffDays = $today->diffInDays($tglTempo, false);

            $invStatus = 'ACTIVE';
            $statusLabel = 'Sisa ' . $diffDays . ' Hari';
            if ($diffDays < 0) {
                $invStatus = 'OVERDUE';
                $statusLabel = 'Lewat ' . abs($diffDays) . ' Hari';
                $overdueCount++;
                $overdueTotal += $sisa;
            } elseif ($diffDays <= 3) {
                $invStatus = 'DUE_SOON';
                $statusLabel = ($diffDays === 0) ? 'Jatuh Tempo Hari Ini' : 'Sisa ' . $diffDays . ' Hari (H-' . $diffDays . ')';
                $dueSoonCount++;
                $dueSoonTotal += $sisa;
            }

            $invoiceList[] = [
                'doc_no'          => $so->faktur_no ?: $so->so_no,
                'doc_type'        => 'SO',
                'doc_tgl'         => $tglSo->format('d/m/Y'),
                'tgl_jatuh_tempo' => $tglTempo->format('d/m/Y'),
                'sisa_nominal'    => $sisa,
                'sisa_formatted'  => 'Rp ' . number_format($sisa, 0, ',', '.'),
                'status'          => $invStatus,
                'days_diff'       => $diffDays,
                'status_label'    => $statusLabel,
            ];
        }

        $unpaidCount = count($invoiceList);
        $totalFormatted = 'Rp ' . number_format($totalPiutang, 0, ',', '.');
        $overdueTotalFormatted = 'Rp ' . number_format($overdueTotal, 0, ',', '.');
        $dueSoonTotalFormatted = 'Rp ' . number_format($dueSoonTotal, 0, ',', '.');

        // 5. Analisis Berdasarkan Aturan Bisnis
        // 5.0 PRIORITAS UTAMA: Deteksi Rekam Jejak Piutang Macet / Tak Tertagih
        if ($hasBadDebt) {
            $formattedBadDebt = 'Rp ' . number_format($totalBadDebt, 0, ',', '.');
            $fakturNos = $badDebtFakturs->pluck('faktur_no')->filter()->implode(', ');
            return [
                'customer_id'       => $customerId,
                'customer_nm'       => $customer->customer_nm,
                'top_txt'           => $topRaw ?: ($topType === 'NOTA' ? 'Tinggal 1 Nota' : 'Tempo'),
                'top_type'          => $topType,
                'status'            => 'DANGER',
                'badge_class'       => 'danger',
                'badge_label'       => 'REKAM JEJAK: PIUTANG TAK TERTAGIH',
                'title'             => 'Peringatan Risiko Kredit: Riwayat Piutang Tak Tertagih!',
                'message'           => "Pelanggan ini memiliki riwayat piutang tak tertagih senilai {$formattedBadDebt} (Faktur: {$fakturNos}). Penjualan tempo/kredit diblokir demi keamanan kas perusahaan. Disarankan hanya melayani transaksi TUNAI di muka (Cash Before Delivery) atau konfirmasi khusus manajer.",
                'can_proceed'       => false,
                'needs_override'    => true,
                'has_bad_debt'      => true,
                'bad_debt_total'    => $totalBadDebt,
                'bad_debt_formatted'=> $formattedBadDebt,
                'bad_debt_invoices' => $badDebtList,
                'total_piutang'     => $totalPiutang,
                'total_formatted'   => $totalFormatted,
                'unpaid_count'      => $unpaidCount,
                'invoices'          => $invoiceList,
            ];
        }

        $result = [];

        if ($topType === 'NOTA') {
            // ATURAN TINGGAL 1 NOTA
            if ($unpaidCount === 0) {
                $result = [
                    'customer_id'    => $customerId,
                    'customer_nm'    => $customer->customer_nm,
                    'top_txt'        => $topRaw ?: 'Tinggal 1 Nota',
                    'top_type'       => 'NOTA',
                    'status'         => 'SAFE',
                    'badge_class'    => 'safe',
                    'badge_label'    => 'Lancar (0 Nota Tertunggak)',
                    'title'          => 'Status Piutang Lancar',
                    'message'        => 'Tidak ada nota tertunggak. Pelanggan memenuhi syarat "Tinggal 1 Nota".',
                    'can_proceed'    => true,
                    'needs_override' => false,
                    'total_piutang'  => 0,
                    'total_formatted'=> 'Rp 0',
                    'unpaid_count'   => 0,
                    'invoices'       => [],
                ];
            } elseif ($unpaidCount === 1) {
                $inv = $invoiceList[0];
                $result = [
                    'customer_id'    => $customerId,
                    'customer_nm'    => $customer->customer_nm,
                    'top_txt'        => $topRaw ?: 'Tinggal 1 Nota',
                    'top_type'       => 'NOTA',
                    'status'         => 'WARNING',
                    'badge_class'    => 'warning',
                    'badge_label'    => 'Peringatan: Kuota 1 Nota Penuh',
                    'title'          => 'Pengingat Syarat Tinggal 1 Nota',
                    'message'        => "Pelanggan saat ini masih memiliki 1 nota gantung senilai {$inv['sisa_formatted']} (Faktur: {$inv['doc_no']} tgl {$inv['doc_tgl']}). Sesuai syarat 'Tinggal 1 Nota', nota lama ini wajib ditagih saat pengiriman pesanan baru.",
                    'can_proceed'    => true,
                    'needs_override' => false,
                    'total_piutang'  => $totalPiutang,
                    'total_formatted'=> $totalFormatted,
                    'unpaid_count'   => 1,
                    'invoices'       => $invoiceList,
                ];
            } else {
                $result = [
                    'customer_id'    => $customerId,
                    'customer_nm'    => $customer->customer_nm,
                    'top_txt'        => $topRaw ?: 'Tinggal 1 Nota',
                    'top_type'       => 'NOTA',
                    'status'         => 'DANGER',
                    'badge_class'    => 'danger',
                    'badge_label'    => "Pelanggaran Aturan: {$unpaidCount} Nota Gantung",
                    'title'          => 'Peringatan Kritis: Batas Aturan 1 Nota Terlampaui!',
                    'message'        => "Pelanggan memiliki {$unpaidCount} nota yang belum lunas senilai total {$totalFormatted}. Batas syarat 'Tinggal 1 Nota' telah terlampaui. Wajib ada pelunasan sebelum membuat nota baru.",
                    'can_proceed'    => false,
                    'needs_override' => true,
                    'total_piutang'  => $totalPiutang,
                    'total_formatted'=> $totalFormatted,
                    'unpaid_count'   => $unpaidCount,
                    'invoices'       => $invoiceList,
                ];
            }
        } elseif ($topType === 'TUNAI') {
            // ATURAN PEMBAYARAN TUNAI
            if ($unpaidCount > 0) {
                $result = [
                    'customer_id'    => $customerId,
                    'customer_nm'    => $customer->customer_nm,
                    'top_txt'        => $topRaw ?: 'TUNAI',
                    'top_type'       => 'TUNAI',
                    'status'         => 'DANGER',
                    'badge_class'    => 'danger',
                    'badge_label'    => "Tunggakan Tunai ({$unpaidCount} Dokumen)",
                    'title'          => 'Peringatan Pelanggan Tunai',
                    'message'        => "Pelanggan berstatus TUNAI ini masih memiliki {$unpaidCount} tagihan sebelumnya senilai total {$totalFormatted} yang belum disetor.",
                    'can_proceed'    => false,
                    'needs_override' => true,
                    'total_piutang'  => $totalPiutang,
                    'total_formatted'=> $totalFormatted,
                    'unpaid_count'   => $unpaidCount,
                    'invoices'       => $invoiceList,
                ];
            } else {
                $result = [
                    'customer_id'    => $customerId,
                    'customer_nm'    => $customer->customer_nm,
                    'top_txt'        => $topRaw ?: 'TUNAI',
                    'top_type'       => 'TUNAI',
                    'status'         => 'SAFE',
                    'badge_class'    => 'safe',
                    'badge_label'    => 'Lancar (Pembayaran Tunai)',
                    'title'          => 'Status Tunai Bersih',
                    'message'        => 'Tidak ada tagihan tunai yang tertunggak.',
                    'can_proceed'    => true,
                    'needs_override' => false,
                    'total_piutang'  => 0,
                    'total_formatted'=> 'Rp 0',
                    'unpaid_count'   => 0,
                    'invoices'       => [],
                ];
            }
        } else {
            // ATURAN BERBASIS HARI / MODERN TRADE
            if ($overdueCount > 0) {
                $result = [
                    'customer_id'    => $customerId,
                    'customer_nm'    => $customer->customer_nm,
                    'top_txt'        => $topRaw ?: "{$topDays} Hari",
                    'top_type'       => 'DAYS',
                    'status'         => 'DANGER',
                    'badge_class'    => 'danger',
                    'badge_label'    => "Overdue: {$overdueCount} Faktur Lewat Tempo",
                    'title'          => 'Peringatan Kritis: Piutang Melewati Batas TOP!',
                    'message'        => "Pelanggan ini memiliki {$overdueCount} faktur senilai {$overdueTotalFormatted} yang telah melewati batas tanggal jatuh tempo. Diperlukan konfirmasi / otorisasi keuangan sebelum melanjutkan pesanan baru.",
                    'can_proceed'    => false,
                    'needs_override' => true,
                    'total_piutang'  => $totalPiutang,
                    'total_formatted'=> $totalFormatted,
                    'overdue_count'  => $overdueCount,
                    'overdue_total'  => $overdueTotalFormatted,
                    'unpaid_count'   => $unpaidCount,
                    'invoices'       => $invoiceList,
                ];
            } elseif ($dueSoonCount > 0) {
                $result = [
                    'customer_id'    => $customerId,
                    'customer_nm'    => $customer->customer_nm,
                    'top_txt'        => $topRaw ?: "{$topDays} Hari",
                    'top_type'       => 'DAYS',
                    'status'         => 'WARNING',
                    'badge_class'    => 'warning',
                    'badge_label'    => "Peringatan: {$dueSoonCount} Faktur Mendekati Tempo (H-3)",
                    'title'          => 'Pengingat Jatuh Tempo (H-3)',
                    'message'        => "Terdapat {$dueSoonCount} faktur senilai {$dueSoonTotalFormatted} yang akan jatuh tempo dalam 1 s/d 3 hari ke depan. Pastikan jadwal penagihan telah dikoordinasikan.",
                    'can_proceed'    => true,
                    'needs_override' => false,
                    'total_piutang'  => $totalPiutang,
                    'total_formatted'=> $totalFormatted,
                    'due_soon_count' => $dueSoonCount,
                    'unpaid_count'   => $unpaidCount,
                    'invoices'       => $invoiceList,
                ];
            } elseif ($unpaidCount > 0) {
                $result = [
                    'customer_id'    => $customerId,
                    'customer_nm'    => $customer->customer_nm,
                    'top_txt'        => $topRaw ?: "{$topDays} Hari",
                    'top_type'       => 'DAYS',
                    'status'         => 'SAFE_ACTIVE',
                    'badge_class'    => 'info',
                    'badge_label'    => "Piutang Berjalan ({$unpaidCount} Faktur)",
                    'title'          => 'Piutang Masa Tempo Berjalan',
                    'message'        => "Pelanggan memiliki {$unpaidCount} faktur aktif senilai {$totalFormatted} dalam masa tenggang yang masih aman.",
                    'can_proceed'    => true,
                    'needs_override' => false,
                    'total_piutang'  => $totalPiutang,
                    'total_formatted'=> $totalFormatted,
                    'unpaid_count'   => $unpaidCount,
                    'invoices'       => $invoiceList,
                ];
            } else {
                $result = [
                    'customer_id'    => $customerId,
                    'customer_nm'    => $customer->customer_nm,
                    'top_txt'        => $topRaw ?: "{$topDays} Hari",
                    'top_type'       => 'DAYS',
                    'status'         => 'SAFE',
                    'badge_class'    => 'safe',
                    'badge_label'    => 'Lancar (0 Tunggakan)',
                    'title'          => 'Status Piutang Lancar',
                    'message'        => 'Tidak ada tagihan tertunggak. Status pembayaran pelanggan sangat lancar.',
                    'can_proceed'    => true,
                    'needs_override' => false,
                    'total_piutang'  => 0,
                    'total_formatted'=> 'Rp 0',
                    'unpaid_count'   => 0,
                    'invoices'       => [],
                ];
            }
        }

        $result['has_bad_debt'] = $result['has_bad_debt'] ?? false;
        $result['bad_debt_invoices'] = $result['bad_debt_invoices'] ?? [];

        return $result;
    }

    /**
     * Portal Atasan: Menyetujui PO Penjualan (PENDING_APPROVAL / REVISION -> APPROVED).
     */
    public function approveOrder(int $id, ?string $notes = null, ?string $approverName = null): DatSoHdr
    {
        return DB::transaction(function () use ($id, $notes, $approverName) {
            $header = DatSoHdr::where('so_id', $id)->where('deleted_st', false)->lockForUpdate()->firstOrFail();

            if (!in_array($header->status_cd, ['PENDING_APPROVAL', 'REVISION'], true)) {
                throw new Exception("PO Penjualan {$header->so_no} tidak dapat disetujui karena berstatus {$header->status_cd}.");
            }

            $actor = $approverName ?: (auth()->user()?->name ?? auth()->user()?->nama_lengkap ?? 'Pimpinan');
            $header->update([
                'status_cd'      => 'APPROVED',
                'approved_by'    => $actor,
                'approved_at'    => now(),
                'approval_notes' => $notes ? trim($notes) : null,
                'updated_by'     => $actor,
            ]);

            return $header->fresh(['customer', 'details.barang']);
        });
    }

    /**
     * Portal Atasan: Meminta revisi PO Penjualan (PENDING_APPROVAL -> REVISION).
     */
    public function requestRevision(int $id, string $notes, ?string $approverName = null): DatSoHdr
    {
        $cleanNotes = trim($notes);
        if ($cleanNotes === '') {
            throw new Exception('Catatan revisi wajib diisi agar admin penjualan mengetahui bagian yang harus diperbaiki.');
        }

        return DB::transaction(function () use ($id, $cleanNotes, $approverName) {
            $header = DatSoHdr::where('so_id', $id)->where('deleted_st', false)->lockForUpdate()->firstOrFail();

            if ($header->status_cd !== 'PENDING_APPROVAL') {
                throw new Exception("PO Penjualan {$header->so_no} hanya dapat diminta revisi saat berstatus Menunggu Verifikasi.");
            }

            $actor = $approverName ?: (auth()->user()?->name ?? auth()->user()?->nama_lengkap ?? 'Pimpinan');
            $header->update([
                'status_cd'      => 'REVISION',
                'approved_by'    => $actor,
                'approved_at'    => now(),
                'approval_notes' => $cleanNotes,
                'updated_by'     => $actor,
            ]);

            return $header->fresh(['customer', 'details.barang']);
        });
    }

    /**
     * Portal Atasan: Menolak PO Penjualan (PENDING_APPROVAL / REVISION -> REJECTED).
     */
    public function rejectOrder(int $id, string $notes, ?string $approverName = null): DatSoHdr
    {
        $cleanNotes = trim($notes);
        if ($cleanNotes === '') {
            throw new Exception('Alasan penolakan wajib diisi.');
        }

        return DB::transaction(function () use ($id, $cleanNotes, $approverName) {
            $header = DatSoHdr::where('so_id', $id)->where('deleted_st', false)->lockForUpdate()->firstOrFail();

            if (!in_array($header->status_cd, ['PENDING_APPROVAL', 'REVISION'], true)) {
                throw new Exception("PO Penjualan {$header->so_no} tidak dapat ditolak karena berstatus {$header->status_cd}.");
            }

            $actor = $approverName ?: (auth()->user()?->name ?? auth()->user()?->nama_lengkap ?? 'Pimpinan');
            $header->update([
                'status_cd'      => 'REJECTED',
                'approved_by'    => $actor,
                'approved_at'    => now(),
                'approval_notes' => $cleanNotes,
                'updated_by'     => $actor,
            ]);

            return $header->fresh(['customer', 'details.barang']);
        });
    }

    /**
     * ERP Penjualan: Mengajukan ulang PO Penjualan yang berstatus REVISION ke Atasan.
     */
    public function resubmitForApproval(int $id, ?string $userName = null): DatSoHdr
    {
        return DB::transaction(function () use ($id, $userName) {
            $header = DatSoHdr::where('so_id', $id)->where('deleted_st', false)->lockForUpdate()->firstOrFail();

            if ($header->status_cd !== 'REVISION') {
                throw new Exception("Hanya PO Penjualan berstatus Perlu Revisi yang dapat diajukan ulang.");
            }

            $actor = $userName ?: (auth()->user()?->name ?? auth()->user()?->nama_lengkap ?? 'Admin Penjualan');
            $header->update([
                'status_cd'  => 'PENDING_APPROVAL',
                'updated_by' => $actor,
            ]);

            return $header->fresh();
        });
    }
}
