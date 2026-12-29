<?php

namespace App\Services\Penjualan;

use App\Models\Gudang\DatStokBatch;
use App\Models\Akuntansi\DatJurnalHdr;
use App\Models\Keuangan\DatKasMutasi;
use App\Models\Akuntansi\MstCoa;
use App\Models\Keuangan\MstKasBank;
use App\Models\MasterData\MstPajak;
use App\Models\Penjualan\DatFakturDtl;
use App\Models\Penjualan\DatFakturHdr;
use App\Models\Penjualan\DatPengeluaranDtl;
use App\Models\Penjualan\DatPengeluaranHdr;
use App\Models\Penjualan\DatSoDtl;
use App\Models\Penjualan\DatSoHdr;
use App\Models\User;
use App\Services\Common\CodeGeneratorService;
use App\Services\Akuntansi\JurnalService;
use App\Services\Akuntansi\PengaturanJurnalService;
use Carbon\Carbon;
use Exception;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class FakturPenjualanService
{
    public function __construct(
        protected CodeGeneratorService $codeGenerator,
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
     * Filter khusus Faktur dari PO Penjualan reguler (mengecualikan Penjualan Langsung /PJL/ & Bahan Penolong /JBP/).
     */
    protected function applyRegularFakturFilter($query)
    {
        return $query
            ->where(function ($q) {
                $q->whereNull('customer_po_no')
                  ->orWhere(function ($sub) {
                      $sub->where('customer_po_no', 'not ilike', 'PENJUALAN LANGSUNG%')
                          ->where('customer_po_no', 'not ilike', 'PENJUALAN BAHAN%');
                  });
            })
            ->where(function ($q) {
                $q->whereNull('so_id')
                  ->orWhereHas('order', function ($soQ) {
                      $soQ->regularSoOnly();
                  });
            });
    }

    /**
     * Mengambil daftar data Faktur Penjualan dengan pagination dan filter.
     */
    public function getAllPaginated(
        int $perPage = 15,
        ?string $search = null,
        ?string $status = null,
        ?string $dateFrom = null,
        ?string $dateTo = null
    ): LengthAwarePaginator {
        $query = $this->applyRegularFakturFilter(
            DatFakturHdr::with(['customer', 'order', 'pengeluaran', 'details.barang'])
                ->where('deleted_st', false)
        )
            ->orderBy('faktur_tgl', 'desc')
            ->orderBy('faktur_id', 'desc');

        if (!empty($search)) {
            $searchTrim = trim($search);
            $query->where(function ($q) use ($searchTrim) {
                $q->where('faktur_no', 'ilike', "%{$searchTrim}%")
                  ->orWhere('customer_po_no', 'ilike', "%{$searchTrim}%")
                  ->orWhereHas('order', function ($sub) use ($searchTrim) {
                      $sub->where('so_no', 'ilike', "%{$searchTrim}%");
                  })
                  ->orWhereHas('pengeluaran', function ($sub) use ($searchTrim) {
                      $sub->where('pengeluaran_no', 'ilike', "%{$searchTrim}%");
                  })
                  ->orWhereHas('customer', function ($sub) use ($searchTrim) {
                      $sub->where('customer_nm', 'ilike', "%{$searchTrim}%")
                          ->orWhere('customer_cd', 'ilike', "%{$searchTrim}%");
                  });
            });
        }

        if (!empty($status)) {
            $statusUpper = strtoupper(trim($status));
            if ($statusUpper === 'BELUM_LUNAS') {
                $query->where(function ($q) {
                    $q->whereIn('status_pembayaran', ['BELUM_LUNAS', 'SEBAGIAN'])
                      ->orWhereNull('status_pembayaran');
                });
            } elseif ($statusUpper === 'TAK_TERTAGIH' || $statusUpper === 'MACET') {
                $query->where('status_pembayaran', 'TAK_TERTAGIH');
            } else {
                $query->where('status_pembayaran', $statusUpper);
            }
        }

        if (!empty($dateFrom)) {
            $query->whereDate('faktur_tgl', '>=', $dateFrom);
        }

        if (!empty($dateTo)) {
            $query->whereDate('faktur_tgl', '<=', $dateTo);
        }

        return $query->paginate($perPage);
    }

    /**
     * Hitung 4 metrik operasional Faktur & Piutang Penjualan.
     */
    public function getMetrics(): array
    {
        $currentMonth = now()->format('Y-m');
        $allRegular = $this->applyRegularFakturFilter(DatFakturHdr::where('deleted_st', false));
        $base = (clone $allRegular)->where('status_pembayaran', '!=', 'BATAL');

        $totalPenjualanBulanIni = (float) (clone $base)
            ->whereRaw("TO_CHAR(faktur_tgl, 'YYYY-MM') = ?", [$currentMonth])
            ->sum('total_tagihan');

        $fakturBulanIni = (clone $base)
            ->whereRaw("TO_CHAR(faktur_tgl, 'YYYY-MM') = ?", [$currentMonth])
            ->count();

        $totalSisaPiutang = (float) (clone $base)
            ->whereIn('status_pembayaran', ['BELUM_LUNAS', 'SEBAGIAN'])
            ->sum('sisa_piutang');

        $fakturLunasCount = (clone $base)
            ->where('status_pembayaran', 'LUNAS')
            ->count();

        $countTakTertagih = (clone $base)
            ->where('status_pembayaran', 'TAK_TERTAGIH')
            ->count();

        $totalPiutangMacet = (float) (clone $base)
            ->where('status_pembayaran', 'TAK_TERTAGIH')
            ->sum('sisa_piutang');

        // Jumlah Surat Jalan komersial (non-sample) yang belum memiliki faktur aktif (termasuk faktur gabungan SO)
        $invoicedSoIds = DatFakturHdr::where('deleted_st', false)
            ->where('status_pembayaran', '!=', 'BATAL')
            ->whereNotNull('so_id')
            ->pluck('so_id')
            ->unique()
            ->all();

        $uninvoicedCount = DatPengeluaranHdr::where('deleted_st', false)
            ->where('status_cd', '!=', 'BATAL')
            ->whereNotNull('so_id')
            ->whereHas('order', fn ($q) => $q->regularSoOnly())
            ->whereNotIn('so_id', $invoicedSoIds)
            ->whereDoesntHave('faktur', function ($q) {
                $q->where('deleted_st', false)->where('status_pembayaran', '!=', 'BATAL');
            })
            ->count();

        $countOverdue = (clone $base)
            ->whereIn('status_pembayaran', ['BELUM_LUNAS', 'SEBAGIAN'])
            ->whereNotNull('tgl_jatuh_tempo')
            ->whereDate('tgl_jatuh_tempo', '<', now()->toDateString())
            ->count();

        return [
            'total_dokumen'             => (clone $allRegular)->count(),
            'total_omzet'               => (float) (clone $base)->sum('total_tagihan'),
            'total_piutang'             => $totalSisaPiutang,
            'count_belum_lunas'         => (clone $base)->whereIn('status_pembayaran', ['BELUM_LUNAS', 'SEBAGIAN'])->count(),
            'count_overdue'             => $countOverdue,
            'count_lunas'               => $fakturLunasCount,
            'count_tak_tertagih'        => $countTakTertagih,
            'total_piutang_macet'       => $totalPiutangMacet,
            'total_penjualan_bulan_ini' => $totalPenjualanBulanIni,
            'faktur_bulan_ini'          => $fakturBulanIni,
            'total_sisa_piutang'        => $totalSisaPiutang,
            'faktur_lunas_count'        => $fakturLunasCount,
            'uninvoiced_count'          => $uninvoicedCount,
        ];
    }

    /**
     * Mengambil daftar Surat Jalan yang sudah terbit tapi belum dibuatkan Faktur Penjualannya.
     */
    public function getUninvoicedSuratJalan(): Collection
    {
        $invoicedSoIds = DatFakturHdr::where('deleted_st', false)
            ->where('status_pembayaran', '!=', 'BATAL')
            ->whereNotNull('so_id')
            ->pluck('so_id')
            ->unique()
            ->all();

        return DatPengeluaranHdr::with(['order', 'customer', 'details.barang'])
            ->where('deleted_st', false)
            ->where('status_cd', '!=', 'BATAL')
            ->whereNotNull('so_id')
            ->whereHas('order', fn ($q) => $q->regularSoOnly())
            ->whereNotIn('so_id', $invoicedSoIds)
            ->whereDoesntHave('faktur', function ($q) {
                $q->where('deleted_st', false)->where('status_pembayaran', '!=', 'BATAL');
            })
            ->orderBy('pengeluaran_tgl', 'desc')
            ->orderBy('pengeluaran_id', 'desc')
            ->get();
    }

    /**
     * Mengambil rincian Surat Jalan untuk dimuat ke form pembuatan Faktur Penjualan.
     */
    public function getSuratJalanDetailForInvoice(int $pengeluaranId): array
    {
        $pengeluaran = DatPengeluaranHdr::with([
            'customer',
            'order.details.barang.satuanDasar',
            'details.barang.satuanDasar',
            'details.orderDetail'
        ])
        ->where('deleted_st', false)
        ->findOrFail($pengeluaranId);

        $customer = $pengeluaran->customer;
        $order = $pengeluaran->order;
        $fakturTgl = now()->toDateString();

        // Hitung perkiraan jatuh tempo berdasarkan TOP
        $topTxt = $order?->top_txt ?: ($customer?->top_txt ?? '7 Hari');
        $jatuhTempo = $this->calculateDueDate($fakturTgl, $topTxt);

        // Tentukan status PPN secara dinamis dari SO / default_ppn customer
        $isPpn = ($order && ($order->ppn_nominal > 0 || \App\Models\MasterData\MstPajak::isTaxableCode($order->ppn_tipe)));
        if (!$isPpn && $customer) {
            $isPpn = \App\Models\MasterData\MstPajak::isTaxableCode($customer->default_ppn);
        }

        // Generate No Faktur resmi standar perusahaan: bersih jika 1 kali kirim, sub-indeks (-1, -2) jika parsial
        $klasifikasi = $customer?->klasifikasi ?? 'MANUAL';
        $seriesCd = $customer?->faktur_series_cd ?: null;
        $baseFakturNo = !empty($order?->faktur_no)
            ? $order->faktur_no
            : $this->codeGenerator->generateFakturByKlasifikasi($klasifikasi, $seriesCd, $isPpn, $fakturTgl);

        $cleanBaseFakturNo = preg_replace('/-\d+$/', '', $baseFakturNo);

        $soId = $order?->so_id ?? $pengeluaran->so_id;
        $existingCount = DatFakturHdr::where('so_id', $soId)
            ->where('deleted_st', false)
            ->where('status_pembayaran', '!=', 'BATAL')
            ->count();

        $generatedFakturNo = ($existingCount > 0)
            ? "{$cleanBaseFakturNo}-" . ($existingCount + 1)
            : $cleanBaseFakturNo;

        // Agregasi item dari baris detail Surat Jalan
        $items = [];
        $subtotalBruto = 0;
        $totalDiskon = 0;
        $totalDpp = 0;
        $totalPpn = 0;
        $totalTagihan = 0;

        foreach ($pengeluaran->details as $dtl) {
            $soDtl = $dtl->orderDetail;
            $qty = (float) $dtl->kirim_qty;
            $hargaSatuan = $soDtl ? (float) $soDtl->harga_satuan : 0;
            $diskonPersen = $soDtl ? (float) $soDtl->diskon_persen : 0;

            $bruto = $qty * $hargaSatuan;
            $potonganProrata = ($soDtl && (float) $soDtl->pesan_qty > 0)
                ? ((float) $soDtl->potongan_nominal * ($qty / (float) $soDtl->pesan_qty))
                : (float) ($soDtl?->potongan_nominal ?? 0);
            $diskonNominal = ($diskonPersen > 0 ? ($bruto * ($diskonPersen / 100)) : 0) + $potonganProrata;
            $netto = max(0, $bruto - $diskonNominal);
            $activePpnRate = ($order && (float) $order->ppn_persen > 0)
                ? (float) $order->ppn_persen
                : \App\Models\MasterData\MstPajak::getActiveSalesPpnRate();
            $ppnNominal = $isPpn ? ($netto * ($activePpnRate / 100)) : 0;
            $itemTotal = $netto + $ppnNominal;

            $subtotalBruto += $bruto;
            $totalDiskon += $diskonNominal;
            $totalDpp += $netto;
            $totalPpn += $ppnNominal;
            $totalTagihan += $itemTotal;

            $items[] = [
                'pengeluaran_dtl_id' => $dtl->pengeluaran_dtl_id,
                'sodtl_id'           => $dtl->sodtl_id,
                'barang_id'          => $dtl->barang_id,
                'barang_cd'          => $dtl->barang?->barang_cd ?? '-',
                'barang_nm'          => $dtl->barang?->barang_nm ?? "Barang #{$dtl->barang_id}",
                'batch_no'           => $dtl->batch_no,
                'qty'                => $qty,
                'satuan'             => $soDtl?->satuan ?: ($dtl->barang?->satuanDasar?->satuan_nm ?? 'Karton'),
                'harga_satuan'       => $hargaSatuan,
                'diskon_nominal'     => $diskonNominal,
                'subtotal_netto'     => $netto,
                'ppn_nominal'        => $ppnNominal,
                'total_nominal'      => $itemTotal,
            ];
        }

        $headerPotongan = $this->calculateProratedHeaderPotongan($order, $subtotalBruto);
        $totalTagihan = max(0, $totalTagihan - $headerPotongan);

        return [
            'pengeluaran'         => $pengeluaran,
            'order'               => $order,
            'customer'            => $customer,
            'generated_faktur_no' => $generatedFakturNo,
            'faktur_tgl'          => $fakturTgl,
            'tgl_jatuh_tempo'     => $jatuhTempo,
            'top_txt'             => $topTxt,
            'is_ppn'              => $isPpn,
            'ppn_tipe'            => $isPpn ? 'PPN_11' : 'NON_PPN',
            'ppn_persen'          => $isPpn ? (($order && (float) $order->ppn_persen > 0) ? (float) $order->ppn_persen : \App\Models\MasterData\MstPajak::getActiveSalesPpnRate()) : 0.00,
            'subtotal_bruto'      => $subtotalBruto,
            'total_diskon'        => $totalDiskon,
            'total_potongan'      => $headerPotongan,
            'dpp_nominal'         => $totalDpp,
            'ppn_nominal'         => $totalPpn,
            'total_tagihan'       => $totalTagihan,
            'items'               => $items,
        ];
    }

    /**
     * Membuat dokumen Faktur Penjualan resmi secara otomatis dari Surat Jalan (Pengeluaran Barang).
     * Mencegah double-entry dan memastikan faktur langsung terbit saat barang dikeluarkan.
     */
    public function autoCreateFromPengeluaran(DatPengeluaranHdr $pengeluaran, ?string $userName = null): DatFakturHdr
    {
        // Cek apakah faktur aktif sudah pernah dibuat untuk Surat Jalan ini
        $existing = DatFakturHdr::where('pengeluaran_id', $pengeluaran->pengeluaran_id)
            ->where('deleted_st', false)
            ->where('status_pembayaran', '!=', 'BATAL')
            ->first();

        if ($existing) {
            return $existing;
        }

        // Pastikan relasi penting sudah dimuat
        $pengeluaran->loadMissing([
            'customer',
            'order.details.barang.satuanDasar',
            'details.barang.satuanDasar',
            'details.orderDetail'
        ]);

        $customer = $pengeluaran->customer;
        $order = $pengeluaran->order;
        $fakturTgl = $pengeluaran->pengeluaran_tgl ? Carbon::parse($pengeluaran->pengeluaran_tgl)->toDateString() : now()->toDateString();

        // Hitung perkiraan jatuh tempo berdasarkan TOP
        $topTxt = $order?->top_txt ?: ($customer?->top_txt ?? '7 Hari');
        $jatuhTempo = $this->calculateDueDate($fakturTgl, $topTxt);

        // Tentukan status PPN secara dinamis dari SO / default_ppn customer
        $isPpn = ($order && ($order->ppn_nominal > 0 || \App\Models\MasterData\MstPajak::isTaxableCode($order->ppn_tipe)));
        if (!$isPpn && $customer) {
            $isPpn = \App\Models\MasterData\MstPajak::isTaxableCode($customer->default_ppn);
        }
        $ppnTipe = $isPpn ? 'PPN_11' : 'NON_PPN';
        $ppnPersen = $isPpn ? \App\Models\MasterData\MstPajak::getActiveSalesPpnRate() : 0.00;

        // Generate No Faktur resmi: selalu bersih (1 PO = 1 Faktur utuh tanpa suffix -1, -2)
        $klasifikasi = $customer?->klasifikasi ?? 'MANUAL';
        $seriesCd = $customer?->faktur_series_cd ?: null;
        $baseFakturNo = !empty($order?->faktur_no)
            ? $order->faktur_no
            : $this->codeGenerator->generateFakturByKlasifikasi($klasifikasi, $seriesCd, $isPpn, $fakturTgl);

        $cleanBaseFakturNo = preg_replace('/-\d+$/', '', $baseFakturNo);
        $soId = $order?->so_id ?? $pengeluaran->so_id;

        // Cek apakah sudah ada faktur aktif untuk PO/SO ini (Prinsip: 1 SO = 1 Faktur Penjualan, multi-trip SJ)
        if ($soId) {
            $existingSoFaktur = DatFakturHdr::with('details')->where('so_id', $soId)
                ->where('deleted_st', false)
                ->where('status_pembayaran', '!=', 'BATAL')
                ->first();

            if ($existingSoFaktur) {
                // Pengiriman parsial ke-2 atau seterusnya:
                // Sesuai arahan operasional: Faktur Penjualan tetap 1 per PO (Surat Jalan boleh > 1).
                // Tambahkan rincian barang dari surat jalan baru ini ke faktur tunggal yang sudah ada jika belum tercatat.
                $existingDtlPengeluaranIds = $existingSoFaktur->details->pluck('pengeluaran_dtl_id')->filter()->all();

                $additionalBruto = 0;
                $additionalDiskon = 0;
                $additionalDpp = 0;
                $additionalPpn = 0;
                $additionalTotal = 0;

                foreach ($pengeluaran->details as $dtl) {
                    if (in_array($dtl->pengeluaran_dtl_id, $existingDtlPengeluaranIds)) {
                        continue;
                    }

                    $soDtl = $dtl->orderDetail;
                    $qty = (float) $dtl->kirim_qty;
                    $hargaSatuan = $soDtl ? (float) $soDtl->harga_satuan : 0;
                    $diskonPersen = $soDtl ? (float) $soDtl->diskon_persen : 0;

                    $bruto = $qty * $hargaSatuan;
                    $potonganProrata = ($soDtl && (float) $soDtl->pesan_qty > 0)
                        ? ((float) $soDtl->potongan_nominal * ($qty / (float) $soDtl->pesan_qty))
                        : (float) ($soDtl?->potongan_nominal ?? 0);
                    $diskonNominal = ($diskonPersen > 0 ? ($bruto * ($diskonPersen / 100)) : 0) + $potonganProrata;
                    $netto = max(0, $bruto - $diskonNominal);
                    $activePpnRate = ($order && (float) $order->ppn_persen > 0)
                ? (float) $order->ppn_persen
                : \App\Models\MasterData\MstPajak::getActiveSalesPpnRate();
            $ppnNominal = $isPpn ? ($netto * ($activePpnRate / 100)) : 0;
                    $itemTotal = $netto + $ppnNominal;

                    $additionalBruto += $bruto;
                    $additionalDiskon += $diskonNominal;
                    $additionalDpp += $netto;
                    $additionalPpn += $ppnNominal;
                    $additionalTotal += $itemTotal;

                    DatFakturDtl::create([
                        'faktur_id'          => $existingSoFaktur->faktur_id,
                        'pengeluaran_dtl_id' => $dtl->pengeluaran_dtl_id,
                        'sodtl_id'           => $dtl->sodtl_id,
                        'barang_id'          => $dtl->barang_id,
                        'barang_nm'          => $dtl->barang?->barang_nm ?? "Barang #{$dtl->barang_id}",
                        'qty'                => $qty,
                        'satuan'             => $soDtl?->satuan ?: ($dtl->barang?->satuanDasar?->satuan_nm ?? 'Karton'),
                        'harga_satuan'       => $hargaSatuan,
                        'diskon_nominal'     => $diskonNominal,
                        'subtotal_netto'     => $netto,
                        'pajak_id'           => $soDtl?->pajak_id ?? $order?->pajak_id ?? null,
                        'ppn_nominal'        => $ppnNominal,
                        'total_nominal'      => $itemTotal,
                        'catatan_txt'        => $dtl->catatan_txt,
                    ]);
                }

                if ($additionalTotal > 0) {
                    $newSubtotalBruto = (float) $existingSoFaktur->subtotal_bruto + $additionalBruto;
                    $newTotalDiskon   = (float) $existingSoFaktur->total_diskon + $additionalDiskon;
                    $newDpp           = (float) $existingSoFaktur->dpp_nominal + $additionalDpp;
                    $newPpn           = (float) $existingSoFaktur->ppn_nominal + $additionalPpn;
                    $pphPersenExist   = (float) ($existingSoFaktur->pph_persen ?? $order?->pph_persen ?? 0);
                    $additionalPph    = $pphPersenExist > 0 ? round($additionalDpp * ($pphPersenExist / 100), 2) : 0.0;
                    $newPph           = (float) ($existingSoFaktur->pph_nominal ?? 0) + $additionalPph;
                    $newTotalTagihan  = max(0, (float) $existingSoFaktur->total_tagihan + $additionalTotal - $additionalPph);
                    $newSisaPiutang   = max(0, $newTotalTagihan - (float) $existingSoFaktur->total_dibayar);

                    $allSjNos = $order ? $order->pengeluaran()->where('status_cd', '!=', 'BATAL')->pluck('pengeluaran_no')->filter()->implode(', ') : $pengeluaran->pengeluaran_no;

                    // Bersihkan nomor faktur dari suffix -1, -2 jika sebelumnya sempat ada
                    $cleanFakturNo = preg_replace('/-\d+$/', '', $existingSoFaktur->faktur_no);

                    $existingSoFaktur->update([
                        'faktur_no'      => $cleanFakturNo,
                        'subtotal_bruto' => $newSubtotalBruto,
                        'total_diskon'   => $newTotalDiskon,
                        'dpp_nominal'    => $newDpp,
                        'ppn_nominal'    => $newPpn,
                        'pph_nominal'    => $newPph,
                        'total_tagihan'  => $newTotalTagihan,
                        'sisa_piutang'   => $newSisaPiutang,
                        'catatan_txt'    => "Mencakup Surat Jalan: {$allSjNos}",
                        'updated_by'     => $userName ?? auth()->user()?->nama_lengkap ?? 'System',
                    ]);
                }

                Log::info("Faktur Penjualan {$existingSoFaktur->faktur_no} disinkronkan dengan pengiriman parsial Surat Jalan {$pengeluaran->pengeluaran_no}");
                return $existingSoFaktur;
            }
        }

        // Pengiriman pertama: gunakan nomor faktur bersih tanpa akhiran (-1, -2)
        $fakturNo = $cleanBaseFakturNo;

        // Agregasi item dari baris detail Surat Jalan
        $itemsData = [];
        $subtotalBruto = 0;
        $totalDiskon = 0;
        $totalDpp = 0;
        $totalPpn = 0;
        $totalTagihan = 0;

        foreach ($pengeluaran->details as $dtl) {
            $soDtl = $dtl->orderDetail;
            $qty = (float) $dtl->kirim_qty;
            $hargaSatuan = $soDtl ? (float) $soDtl->harga_satuan : 0;
            $diskonPersen = $soDtl ? (float) $soDtl->diskon_persen : 0;

            $bruto = $qty * $hargaSatuan;
            $potonganProrata = ($soDtl && (float) $soDtl->pesan_qty > 0)
                ? ((float) $soDtl->potongan_nominal * ($qty / (float) $soDtl->pesan_qty))
                : (float) ($soDtl?->potongan_nominal ?? 0);
            $diskonNominal = ($diskonPersen > 0 ? ($bruto * ($diskonPersen / 100)) : 0) + $potonganProrata;
            $netto = max(0, $bruto - $diskonNominal);
            $activePpnRate = ($order && (float) $order->ppn_persen > 0)
                ? (float) $order->ppn_persen
                : \App\Models\MasterData\MstPajak::getActiveSalesPpnRate();
            $ppnNominal = $isPpn ? ($netto * ($activePpnRate / 100)) : 0;
            $itemTotal = $netto + $ppnNominal;

            $subtotalBruto += $bruto;
            $totalDiskon += $diskonNominal;
            $totalDpp += $netto;
            $totalPpn += $ppnNominal;
            $totalTagihan += $itemTotal;

            $itemsData[] = [
                'pengeluaran_dtl_id' => $dtl->pengeluaran_dtl_id,
                'sodtl_id'           => $dtl->sodtl_id,
                'barang_id'          => $dtl->barang_id,
                'barang_nm'          => $dtl->barang?->barang_nm ?? "Barang #{$dtl->barang_id}",
                'qty'                => $qty,
                'satuan'             => $soDtl?->satuan ?: ($dtl->barang?->satuanDasar?->satuan_nm ?? 'Karton'),
                'harga_satuan'       => $hargaSatuan,
                'diskon_nominal'     => $diskonNominal,
                'subtotal_netto'     => $netto,
                'pajak_id'           => $soDtl?->pajak_id ?? $order?->pajak_id ?? null,
                'ppn_nominal'        => $ppnNominal,
                'total_nominal'      => $itemTotal,
                'catatan_txt'        => $dtl->catatan_txt,
            ];
        }

        // Teruskan potongan faktur header dari PO Penjualan secara proporsional terhadap nilai pengiriman
        $headerPotongan = $this->calculateProratedHeaderPotongan($order, $subtotalBruto);
        $pphPersen = (float) ($order?->pph_persen ?? 0);
        $pphNominal = $pphPersen > 0
            ? round($totalDpp * ($pphPersen / 100), 2)
            : ((float) ($order?->dpp_nominal ?? 0) > 0 && (float) ($order?->pph_nominal ?? 0) > 0
                ? round((float) $order->pph_nominal * ($totalDpp / (float) $order->dpp_nominal), 2)
                : 0.0);
        $totalTagihan = max(0, $totalTagihan - $headerPotongan - $pphNominal);

        // Buat Header Faktur Penjualan (pastikan nomor faktur bebas dari bentrok UNIQUE dengan faktur lama yang sudah BATAL/dihapus)
        $fakturNo = $this->releaseOrMakeUniqueFakturNo($fakturNo);
        $header = DatFakturHdr::create([
            'faktur_no'         => $fakturNo,
            'faktur_tgl'        => $fakturTgl,
            'tgl_jatuh_tempo'   => $jatuhTempo,
            'pengeluaran_id'    => $pengeluaran->pengeluaran_id,
            'so_id'             => $order?->so_id ?? $pengeluaran->so_id,
            'customer_id'       => $customer?->customer_id ?? $pengeluaran->customer_id,
            'customer_po_no'    => $order?->customer_po_no,
            'top_txt'           => $topTxt,
            'pajak_id'          => $order?->pajak_id ?? null,
            'ppn_tipe'          => $ppnTipe,
            'ppn_persen'        => $ppnPersen,
            'subtotal_bruto'    => $subtotalBruto,
            'total_diskon'      => $totalDiskon,
            'total_potongan'    => $headerPotongan,
            'dpp_nominal'       => $totalDpp,
            'ppn_nominal'       => $totalPpn,
            'pph_id'            => $order?->pph_id ?? null,
            'pph_persen'        => $pphPersen,
            'pph_nominal'       => $pphNominal,
            'total_tagihan'     => $totalTagihan,
            'total_dibayar'     => 0,
            'sisa_piutang'      => $totalTagihan,
            'status_pembayaran' => 'BELUM_LUNAS',
            'catatan_txt'       => "Otomatis diterbitkan dari Surat Jalan {$pengeluaran->pengeluaran_no}",
            'created_by'        => $userName ?? auth()->user()?->nama_lengkap ?? 'System',
            'active_st'         => true,
            'deleted_st'        => false,
            'version_no'        => 1,
        ]);

        // Buat baris detail faktur
        foreach ($itemsData as $item) {
            DatFakturDtl::create([
                'faktur_id'          => $header->faktur_id,
                'pengeluaran_dtl_id' => $item['pengeluaran_dtl_id'],
                'sodtl_id'           => $item['sodtl_id'],
                'barang_id'          => $item['barang_id'],
                'barang_nm'          => $item['barang_nm'],
                'qty'                => $item['qty'],
                'satuan'             => $item['satuan'],
                'harga_satuan'       => $item['harga_satuan'],
                'diskon_nominal'     => $item['diskon_nominal'],
                'subtotal_netto'     => $item['subtotal_netto'],
                'pajak_id'           => $item['pajak_id'] ?? null,
                'ppn_nominal'        => $item['ppn_nominal'],
                'total_nominal'      => $item['total_nominal'],
                'catatan_txt'        => $item['catatan_txt'],
            ]);
        }

        // Sinkronkan nomor faktur pada PO Penjualan jika belum tercatat
        if ($order && empty($order->faktur_no)) {
            $order->update([
                'faktur_no'  => $fakturNo,
                'updated_by' => $userName ?? auth()->user()?->nama_lengkap ?? 'System',
            ]);
        }

        Log::info("Faktur Penjualan {$fakturNo} (ID: {$header->faktur_id}) otomatis diterbitkan untuk Surat Jalan {$pengeluaran->pengeluaran_no}");

        return $header;
    }

    /**
     * Hitung tanggal jatuh tempo berdasarkan string TOP.
     */
    public function calculateDueDate(string $date, ?string $topTxt): string
    {
        $baseDate = Carbon::parse($date);
        if (empty($topTxt)) {
            return $baseDate->copy()->addDays(7)->toDateString();
        }

        $upper = strtoupper(trim($topTxt));
        if (str_contains($upper, 'CASH') || str_contains($upper, 'TUNAI') || str_contains($upper, 'COD')) {
            return $baseDate->toDateString();
        }

        if (str_contains($upper, 'NOTA')) {
            preg_match('/\d+/', $upper, $matches);
            $notaCount = isset($matches[0]) ? (int)$matches[0] : 0;
            // Tiap 1 nota diasumsikan estimasi perputaran siklus kirim 14 hari
            return $baseDate->copy()->addDays($notaCount * 14)->toDateString();
        }

        // Tangkap angka hari dinamis (misal: "0 Hari", "7 Hari", "14 Hari", "21 Hari", "45 Hari", "60 Hari")
        if (preg_match('/(\d+)\s*(HARI|DAYS|D)?/', $upper, $matches)) {
            $days = (int) $matches[1];
            return $baseDate->copy()->addDays($days)->toDateString();
        }

        // Default fallback 7 hari (standar IFM)
        return $baseDate->copy()->addDays(7)->toDateString();
    }

    /**
     * Membuat dokumen Faktur Penjualan resmi & mencatat pengakuan piutang.
     */
    public function createFaktur(array $data, ?string $userName = null): DatFakturHdr
    {
        return DB::transaction(function () use ($data, $userName) {
            $pengeluaran = DatPengeluaranHdr::with(['order', 'customer'])->lockForUpdate()->findOrFail($data['pengeluaran_id']);
            $order = $pengeluaran->order;
            $customer = $pengeluaran->customer;

            $fakturTgl = $data['faktur_tgl'] ?? now()->toDateString();
            $tglJatuhTempo = $data['tgl_jatuh_tempo'] ?? $this->calculateDueDate($fakturTgl, $data['top_txt'] ?? null);

            // Untuk PO pengiriman parsial, Faktur Penjualan tetap 1 per PO (Surat Jalan bisa multiple).
            // Periksa apakah SO sudah memiliki Faktur Penjualan aktif.
            if ($order && $order->so_id) {
                $existingSoFaktur = DatFakturHdr::with('details')->where('so_id', $order->so_id)
                    ->where('deleted_st', false)
                    ->where('status_pembayaran', '!=', 'BATAL')
                    ->first();

                if ($existingSoFaktur) {
                    $cleanBaseFakturNo = preg_replace('/-\d+$/', '', $existingSoFaktur->faktur_no);
                    $existingDtlIds = $existingSoFaktur->details->pluck('pengeluaran_dtl_id')->filter()->toArray();
                    $itemsData = $data['items'] ?? [];

                    foreach ($itemsData as $item) {
                        $dtlId = $item['pengeluaran_dtl_id'] ?? null;
                        if ($dtlId && in_array($dtlId, $existingDtlIds)) {
                            continue;
                        }
                        $qty = (float) ($item['qty'] ?? 0);
                        $harga = (float) ($item['harga_satuan'] ?? 0);
                        $diskon = (float) ($item['diskon_nominal'] ?? 0);
                        $bruto = $qty * $harga;
                        $netto = max(0, $bruto - $diskon);
                        $ppn = (float) ($item['ppn_nominal'] ?? 0);
                        $itemTotal = $netto + $ppn;

                        DatFakturDtl::create([
                            'faktur_id'          => $existingSoFaktur->faktur_id,
                            'pengeluaran_dtl_id' => $dtlId,
                            'sodtl_id'           => $item['sodtl_id'] ?? null,
                            'barang_id'          => $item['barang_id'],
                            'barang_nm'          => $item['barang_nm'] ?? "Barang #{$item['barang_id']}",
                            'qty'                => $qty,
                            'satuan'             => $item['satuan'] ?? 'Karton',
                            'harga_satuan'       => $harga,
                            'diskon_nominal'     => $diskon,
                            'subtotal_netto'     => $netto,
                            'ppn_nominal'        => $ppn,
                            'total_nominal'      => $itemTotal,
                            'catatan_txt'        => $item['catatan_txt'] ?? null,
                        ]);
                    }

                    $existingSoFaktur->load('details');
                    $newSubtotalBruto = 0;
                    $newTotalDiskon = 0;
                    $newDpp = 0;
                    $newPpn = 0;
                    $newTotalTagihan = 0;

                    foreach ($existingSoFaktur->details as $it) {
                        $q = (float) $it->qty;
                        $h = (float) $it->harga_satuan;
                        $d = (float) $it->diskon_nominal;
                        $b = $q * $h;
                        $n = max(0, $b - $d);
                        $p = (float) $it->ppn_nominal;
                        $t = $n + $p;

                        $newSubtotalBruto += $b;
                        $newTotalDiskon += $d;
                        $newDpp += $n;
                        $newPpn += $p;
                        $newTotalTagihan += $t;
                    }

                    $newTotalTagihan = max(0, $newTotalTagihan - (float) $existingSoFaktur->total_potongan);
                    $newSisaPiutang = max(0, $newTotalTagihan - (float) $existingSoFaktur->total_dibayar);

                    $allSjNos = DatPengeluaranHdr::where('so_id', $order->so_id)
                        ->where('status_cd', '!=', 'BATAL')
                        ->pluck('pengeluaran_no')
                        ->filter()
                        ->unique()
                        ->implode(', ');

                    $existingSoFaktur->update([
                        'faktur_no'      => $cleanBaseFakturNo,
                        'subtotal_bruto' => $newSubtotalBruto,
                        'total_diskon'   => $newTotalDiskon,
                        'dpp_nominal'    => $newDpp,
                        'ppn_nominal'    => $newPpn,
                        'total_tagihan'  => $newTotalTagihan,
                        'sisa_piutang'   => $newSisaPiutang,
                        'catatan_txt'    => "Mencakup Surat Jalan: {$allSjNos}",
                        'updated_by'     => $userName ?? auth()->user()?->nama_lengkap ?? 'System',
                    ]);

                    return $existingSoFaktur;
                }
            }

            $submittedFakturNo = !empty($data['faktur_no']) ? trim($data['faktur_no']) : null;
            $isSubmittedUsed = $submittedFakturNo && DatFakturHdr::where('faktur_no', $submittedFakturNo)
                ->where('deleted_st', false)
                ->where('status_pembayaran', '!=', 'BATAL')
                ->exists();

            if ($submittedFakturNo && !$isSubmittedUsed) {
                $fakturNo = $submittedFakturNo;
            } elseif (!empty($order?->faktur_no)) {
                $fakturNo = preg_replace('/-\d+$/', '', $order->faktur_no);
            } else {
                $klasifikasi = $customer?->klasifikasi ?? 'MANUAL';
                $seriesCd = $customer?->faktur_series_cd ?: null;
                $isPpn = \App\Models\MasterData\MstPajak::isTaxableCode($data['ppn_tipe'] ?? 'NON_PPN');
                $fakturNo = $this->codeGenerator->generateFakturByKlasifikasi($klasifikasi, $seriesCd, $isPpn, $fakturTgl);
            }

            // Hitung akumulasi dari item yang dikirimkan
            $subtotalBruto = 0;
            $totalDiskon = 0;
            $totalDpp = 0;
            $totalPpn = 0;
            $totalTagihan = 0;
            $itemsData = $data['items'] ?? [];

            foreach ($itemsData as $item) {
                $qty = (float) ($item['qty'] ?? 0);
                $harga = (float) ($item['harga_satuan'] ?? 0);
                $diskon = (float) ($item['diskon_nominal'] ?? 0);
                $bruto = $qty * $harga;
                $netto = max(0, $bruto - $diskon);
                $ppn = (float) ($item['ppn_nominal'] ?? 0);
                $itemTotal = $netto + $ppn;

                $subtotalBruto += $bruto;
                $totalDiskon += $diskon;
                $totalDpp += $netto;
                $totalPpn += $ppn;
                $totalTagihan += $itemTotal;
            }

            $potongan = (float) ($data['total_potongan'] ?? 0);
            $pajakId = $data['pajak_id'] ?? $order?->pajak_id ?? null;
            $pphId = $data['pph_id'] ?? $order?->pph_id ?? null;
            $pphPersen = (float) ($data['pph_persen'] ?? $order?->pph_persen ?? 0);
            $pphNominal = isset($data['pph_nominal'])
                ? (float) $data['pph_nominal']
                : ($pphPersen > 0
                    ? round($totalDpp * ($pphPersen / 100), 2)
                    : (float) ($order?->pph_nominal ?? 0));
            $totalTagihan = max(0, $totalTagihan - $potongan - $pphNominal);

            // Buat Header Faktur Penjualan (bebaskan nomor dari faktur BATAL/terhapus jika terpakai di UNIQUE index)
            $fakturNo = $this->releaseOrMakeUniqueFakturNo($fakturNo);
            $header = DatFakturHdr::create([
                'faktur_no'         => $fakturNo,
                'faktur_tgl'        => $fakturTgl,
                'tgl_jatuh_tempo'   => $tglJatuhTempo,
                'pengeluaran_id'    => $pengeluaran->pengeluaran_id,
                'so_id'             => $order?->so_id ?? $pengeluaran->so_id,
                'customer_id'       => $customer->customer_id,
                'customer_po_no'    => $data['customer_po_no'] ?? $order?->customer_po_no,
                'top_txt'           => $data['top_txt'] ?? $order?->top_txt,
                'pajak_id'          => $pajakId,
                'ppn_tipe'          => $data['ppn_tipe'] ?? 'NON_PPN',
                'ppn_persen'        => \App\Models\MasterData\MstPajak::isTaxableCode($data['ppn_tipe'] ?? 'NON_PPN')
                    ? \App\Models\MasterData\MstPajak::getActiveSalesPpnRate()
                    : 0.00,
                'subtotal_bruto'    => $subtotalBruto,
                'total_diskon'      => $totalDiskon,
                'total_potongan'    => $potongan,
                'dpp_nominal'       => $totalDpp,
                'ppn_nominal'       => $totalPpn,
                'pph_id'            => $pphId,
                'pph_persen'        => $pphPersen,
                'pph_nominal'       => $pphNominal,
                'total_tagihan'     => $totalTagihan,
                'total_dibayar'     => 0,
                'sisa_piutang'      => $totalTagihan,
                'status_pembayaran' => 'BELUM_LUNAS',
                'catatan_txt'       => $data['catatan_txt'] ?? null,
                'created_by'        => $userName ?? auth()->user()?->nama_lengkap ?? 'System',
                'active_st'         => true,
                'deleted_st'        => false,
                'version_no'        => 1,
            ]);

            // Buat baris detail faktur
            foreach ($itemsData as $item) {
                $qty = (float) ($item['qty'] ?? 0);
                $harga = (float) ($item['harga_satuan'] ?? 0);
                $diskon = (float) ($item['diskon_nominal'] ?? 0);
                $bruto = $qty * $harga;
                $netto = max(0, $bruto - $diskon);
                $ppn = (float) ($item['ppn_nominal'] ?? 0);
                $itemTotal = $netto + $ppn;

                DatFakturDtl::create([
                    'faktur_id'          => $header->faktur_id,
                    'pengeluaran_dtl_id' => $item['pengeluaran_dtl_id'] ?? null,
                    'sodtl_id'           => $item['sodtl_id'] ?? null,
                    'barang_id'          => $item['barang_id'],
                    'barang_nm'          => $item['barang_nm'] ?? "Barang #{$item['barang_id']}",
                    'qty'                => $qty,
                    'satuan'             => $item['satuan'] ?? 'Karton',
                    'harga_satuan'       => $harga,
                    'diskon_nominal'     => $diskon,
                    'subtotal_netto'     => $netto,
                    'pajak_id'           => $item['pajak_id'] ?? $pajakId,
                    'ppn_nominal'        => $ppn,
                    'total_nominal'      => $itemTotal,
                    'catatan_txt'        => $item['catatan_txt'] ?? null,
                ]);
            }

            // Perbarui status Surat Jalan menjadi SAMPAI_TUJUAN
            $pengeluaran->update([
                'status_cd'  => 'SAMPAI_TUJUAN',
                'updated_by' => $userName ?? auth()->user()?->nama_lengkap ?? 'System',
            ]);

            // Sinkronkan nomor faktur resmi pada PO Penjualan
            if ($order) {
                $order->update([
                    'faktur_no'  => $fakturNo,
                    'updated_by' => $userName ?? auth()->user()?->nama_lengkap ?? 'System',
                ]);
            }

            Log::info("Faktur Penjualan {$fakturNo} (ID: {$header->faktur_id}) berhasil diterbitkan untuk Surat Jalan {$pengeluaran->pengeluaran_no} oleh " . ($userName ?? 'System'));

            return $header;
        });
    }

    /**
     * Membatalkan Faktur Penjualan (Void Invoice).
     */
    public function voidFaktur(int $fakturId, string $reason, ?string $userName = null): DatFakturHdr
    {
        return DB::transaction(function () use ($fakturId, $reason, $userName) {
            $header = DatFakturHdr::with(['pengeluaran', 'order', 'customer'])->lockForUpdate()->findOrFail($fakturId);

            if ($header->status_pembayaran === 'BATAL') {
                throw new Exception("Faktur {$header->faktur_no} sudah dalam status Dibatalkan (BATAL).");
            }

            if ($header->total_dibayar > 0) {
                throw new Exception("Faktur {$header->faktur_no} tidak dapat dibatalkan karena sudah ada pembayaran masuk (Rp " . number_format($header->total_dibayar, 0, ',', '.') . ").");
            }

            $note = $header->catatan_txt
                ? $header->catatan_txt . "\n[DIBATALKAN]: " . $reason
                : "[DIBATALKAN]: " . $reason;

            $isPosted = strtoupper((string) ($header->jurnal_status ?? '')) === 'POSTED'
                || !empty($header->jurnal_id);

            if ($isPosted) {
                $actor = auth()->user();
                if (!$actor || !$actor->canCreateJurnal()) {
                    throw new Exception("Anda tidak memiliki izin untuk membatalkan faktur {$header->faktur_no} yang sudah dijurnal (POSTED).");
                }

                $jurnalAsli = null;
                if (!empty($header->jurnal_id)) {
                    $jurnalAsli = DatJurnalHdr::with(['details' => function ($q) {
                        $q->where('deleted_st', false);
                    }, 'details.coa'])
                        ->where('deleted_st', false)
                        ->find($header->jurnal_id);
                }

                if (!$jurnalAsli) {
                    $jurnalAsli = DatJurnalHdr::with(['details' => function ($q) {
                        $q->where('deleted_st', false);
                    }, 'details.coa'])
                        ->where('ref_no', $header->faktur_no)
                        ->where('deleted_st', false)
                        ->orderByDesc('jurnal_id')
                        ->first();
                }

                if ($jurnalAsli && $jurnalAsli->details->isNotEmpty()) {
                    $reversedEntries = [];
                    foreach ($jurnalAsli->details as $dtl) {
                        $reversedEntries[] = [
                            'coa_id'     => $dtl->coa_id,
                            'kode_akun'  => $dtl->coa?->kode_akun,
                            'debet'      => (float) $dtl->kredit,
                            'kredit'     => (float) $dtl->debet,
                            'keterangan' => "Pembalik ({$jurnalAsli->jurnal_no}): " . ($dtl->keterangan ?: "Pembatalan Faktur {$header->faktur_no}"),
                        ];
                    }

                    $custNm = $header->customer?->customer_nm ?? 'Pelanggan';
                    $keteranganPembalik = "Jurnal Pembalik Pembatalan Faktur {$header->faktur_no} - {$custNm}";

                    $jurnalPembalik = $this->getJurnalService()->catatJurnal(
                        tipeTransaksi: 'JURNAL_PEMBALIK',
                        tglJurnal: now()->toDateString(),
                        refNo: "{$header->faktur_no}-VOID",
                        refId: $header->faktur_id,
                        keterangan: $keteranganPembalik,
                        entries: $reversedEntries,
                        user: $actor
                    );

                    $note .= " (Jurnal Pembalik: {$jurnalPembalik->jurnal_no})";
                }
            }

            $header->update([
                'status_pembayaran' => 'BATAL',
                'sisa_piutang'      => 0,
                'catatan_txt'       => $note,
                'updated_by'        => $userName ?? auth()->user()?->nama_lengkap ?? 'System',
                'version_no'        => $header->version_no + 1,
            ]);

            // Kembalikan status Surat Jalan ke TERKIRIM
            if ($header->pengeluaran) {
                $header->pengeluaran->update([
                    'status_cd'  => 'TERKIRIM',
                    'updated_by' => $userName ?? auth()->user()?->nama_lengkap ?? 'System',
                ]);
            }

            return $header;
        });
    }

    /**
     * Catat Pembayaran Piutang untuk Faktur Penjualan ini (BKM AR).
     * Didelegasikan ke BayarPiutangService agar seluruh pelunasan piutang tercatat seragam di dat_bayar_piutang_hdr.
     */
    public function recordPayment(int $fakturId, array $data, $user): \App\Models\Keuangan\DatBayarPiutangHdr
    {
        return DB::transaction(function () use ($fakturId, $data, $user) {
            $faktur = DatFakturHdr::with(['customer', 'order'])
                ->where('deleted_st', false)
                ->findOrFail($fakturId);

            $nominal = (float) ($data['nominal'] ?? 0);
            if ($nominal <= 0) {
                throw new Exception("Nominal pembayaran harus lebih besar dari Rp 0.");
            }

            $userModel = $user instanceof \App\Models\User ? $user : \App\Models\User::first();

            $payload = [
                'kas_bank_id'       => $data['kas_bank_id'],
                'tgl_bayar'         => $data['tgl_terima'] ?? now()->toDateString(),
                'customer_id'       => $faktur->customer_id,
                'diterima_dari'     => !empty($data['penyetor_nama']) ? $data['penyetor_nama'] : ($faktur->customer?->customer_nm ?? 'Customer'),
                'metode_bayar'      => $data['metode_terima'] ?? 'TRANSFER',
                'no_referensi_bank' => $data['no_referensi_bank'] ?? null,
                'catatan'           => $data['catatan'] ?? "Pelunasan Faktur {$faktur->faktur_no} (PO: " . ($faktur->order?->so_no ?: '-') . ")",
                'allocations'       => [
                    [
                        'faktur_id'     => $faktur->faktur_id,
                        'nominal_bayar' => $nominal,
                        'catatan'       => $data['catatan'] ?? null,
                    ],
                ],
            ];

            $bayarPiutangService = app(\App\Services\Keuangan\BayarPiutangService::class);
            $bkm = $bayarPiutangService->simpanPelunasanPiutang($payload, $userModel);

            Log::info("Pembayaran Faktur ID {$faktur->faktur_id} ({$faktur->faktur_no}) sebesar Rp {$nominal} berhasil dicatat via BKM {$bkm->bkm_no}");

            return $bkm;
        });
    }

    /**
     * Tandai Faktur Penjualan sebagai Piutang Tak Tertagih (Bad Debt / Macet).
     * Data faktur dan rincian transaksi tetap 100% tersimpan sebagai rekam jejak historis customer.
     */
    public function markAsMacet(int $fakturId, string $alasan, ?string $userName = null): DatFakturHdr
    {
        return DB::transaction(function () use ($fakturId, $alasan, $userName) {
            $faktur = DatFakturHdr::with(['customer'])->lockForUpdate()->findOrFail($fakturId);

            if ($faktur->status_pembayaran === 'LUNAS') {
                throw new Exception("Faktur {$faktur->faktur_no} sudah lunas, tidak dapat ditandai sebagai piutang macet.");
            }

            if ($faktur->status_pembayaran === 'BATAL') {
                throw new Exception("Faktur {$faktur->faktur_no} sudah dibatalkan (void).");
            }

            $currentNote = $faktur->catatan_txt ? trim($faktur->catatan_txt) . "\n" : '';
            $auditLog = "[PIUTANG TAK TERTAGIH]: " . trim($alasan) . " (Ditandai oleh " . ($userName ?? 'System') . " tgl " . now()->format('d/m/Y H:i') . ")";

            $faktur->update([
                'status_pembayaran' => 'TAK_TERTAGIH',
                'tgl_macet'         => now()->toDateString(),
                'alasan_macet'      => trim($alasan),
                'macet_by'          => $userName ?? 'System',
                'catatan_txt'       => $currentNote . $auditLog,
                'updated_by'        => $userName ?? 'System',
            ]);

            Log::warning("Faktur Penjualan {$faktur->faktur_no} (ID: {$faktur->faktur_id}, Customer: {$faktur->customer?->customer_nm}) ditandai sebagai PIUTANG TAK TERTAGIH senilai Rp " . number_format($faktur->sisa_piutang, 0, ',', '.') . " oleh " . ($userName ?? 'System') . ". Alasan: {$alasan}");

            return $faktur;
        });
    }

    /**
     * Pulihkan status Faktur dari Tak Tertagih kembali ke status penagihan aktif (Belum Lunas / Sebagian).
     */
    public function restoreFromMacet(int $fakturId, ?string $userName = null): DatFakturHdr
    {
        return DB::transaction(function () use ($fakturId, $userName) {
            $faktur = DatFakturHdr::lockForUpdate()->findOrFail($fakturId);

            if ($faktur->status_pembayaran !== 'TAK_TERTAGIH') {
                throw new Exception("Faktur {$faktur->faktur_no} tidak dalam status Tak Tertagih.");
            }

            $newStatus = ((float) $faktur->total_dibayar > 0) ? 'SEBAGIAN' : 'BELUM_LUNAS';
            $currentNote = $faktur->catatan_txt ? trim($faktur->catatan_txt) . "\n" : '';
            $auditLog = "[PULIHKAN DARI MACET]: Dikembalikan ke penagihan aktif ({$newStatus}) oleh " . ($userName ?? 'System') . " tgl " . now()->format('d/m/Y H:i');

            $faktur->update([
                'status_pembayaran' => $newStatus,
                'tgl_macet'         => null,
                'alasan_macet'      => null,
                'macet_by'          => null,
                'catatan_txt'       => $currentNote . $auditLog,
                'updated_by'        => $userName ?? 'System',
            ]);

            Log::info("Faktur Penjualan {$faktur->faktur_no} dipulihkan dari Tak Tertagih ke {$newStatus} oleh " . ($userName ?? 'System'));

            return $faktur;
        });
    }

    /**
     * Dapatkan detail Faktur Penjualan berdasarkan ID.
     */
    public function getById(int $fakturId): DatFakturHdr
    {
        return DatFakturHdr::with([
            'customer',
            'order.details.barang.satuanDasar',
            'pengeluaran.details.barang.satuanDasar',
            'details.barang.satuanDasar'
        ])->where('deleted_st', false)->findOrFail($fakturId);
    }

    /**
     * Konsolidasi faktur split/parsial menjadi 1 faktur utuh untuk sebuah SO.
     * Menggabungkan rincian item, memperbarui total tagihan, dan menonaktifkan duplikat.
     */
    public function consolidateSplitFaktursForSo(int $soId): ?DatFakturHdr
    {
        $fakturs = DatFakturHdr::with('details')
            ->where('so_id', $soId)
            ->where('deleted_st', false)
            ->where('status_pembayaran', '!=', 'BATAL')
            ->orderBy('faktur_id')
            ->get();

        if ($fakturs->isEmpty()) {
            return null;
        }

        $primaryFaktur = $fakturs->first();
        $cleanFakturNo = preg_replace('/-\d+$/', '', $primaryFaktur->faktur_no);

        if ($fakturs->count() > 1) {
            $splitFakturs = $fakturs->slice(1);
            $existingDtlPengeluaranIds = $primaryFaktur->details->pluck('pengeluaran_dtl_id')->filter()->toArray();

            foreach ($splitFakturs as $splitFaktur) {
                foreach ($splitFaktur->details as $dtl) {
                    if (!$dtl->pengeluaran_dtl_id || !in_array($dtl->pengeluaran_dtl_id, $existingDtlPengeluaranIds)) {
                        $dtl->update(['faktur_id' => $primaryFaktur->faktur_id]);
                        if ($dtl->pengeluaran_dtl_id) {
                            $existingDtlPengeluaranIds[] = $dtl->pengeluaran_dtl_id;
                        }
                    } else {
                        // Hapus duplikat baris
                        $dtl->delete();
                    }
                }

                // Tandai faktur pecahan sebagai deleted
                $splitFaktur->update([
                    'deleted_st'  => true,
                    'active_st'   => false,
                    'catatan_txt' => trim(($splitFaktur->catatan_txt ? $splitFaktur->catatan_txt . ' | ' : '') . "Digabung ke faktur {$cleanFakturNo}"),
                ]);
            }

            // Muat ulang detail faktur utama dan hitung ulang total
            $primaryFaktur->load('details');
            $subtotalBruto = 0;
            $totalDiskon = 0;
            $totalDpp = 0;
            $totalPpn = 0;
            $totalTagihan = 0;

            foreach ($primaryFaktur->details as $item) {
                $qty = (float) $item->qty;
                $harga = (float) $item->harga_satuan;
                $diskon = (float) $item->diskon_nominal;
                $bruto = $qty * $harga;
                $netto = max(0, $bruto - $diskon);
                $ppn = (float) $item->ppn_nominal;
                $itemTotal = $netto + $ppn;

                $subtotalBruto += $bruto;
                $totalDiskon += $diskon;
                $totalDpp += $netto;
                $totalPpn += $ppn;
                $totalTagihan += $itemTotal;
            }

            $totalTagihan = max(0, $totalTagihan - (float) $primaryFaktur->total_potongan);
            $sisaPiutang = max(0, $totalTagihan - (float) $primaryFaktur->total_dibayar);

            // Kumpulkan semua nomor Surat Jalan terkait dari SO
            $allSjNos = DatPengeluaranHdr::where('so_id', $soId)
                ->where('status_cd', '!=', 'BATAL')
                ->pluck('pengeluaran_no')
                ->filter()
                ->unique()
                ->implode(', ');

            $catatanTxt = !empty($allSjNos) ? "Mencakup Surat Jalan: {$allSjNos}" : $primaryFaktur->catatan_txt;

            $primaryFaktur->update([
                'faktur_no'      => $cleanFakturNo,
                'subtotal_bruto' => $subtotalBruto,
                'total_diskon'   => $totalDiskon,
                'dpp_nominal'    => $totalDpp,
                'ppn_nominal'    => $totalPpn,
                'total_tagihan'  => $totalTagihan,
                'sisa_piutang'   => $sisaPiutang,
                'catatan_txt'    => $catatanTxt,
            ]);
        } else {
            if ($primaryFaktur->faktur_no !== $cleanFakturNo) {
                $primaryFaktur->update(['faktur_no' => $cleanFakturNo]);
            }
        }

        // Sinkronkan nomor faktur di SO
        $so = DatSoHdr::find($soId);
        if ($so && $so->faktur_no !== $cleanFakturNo) {
            $so->update(['faktur_no' => $cleanFakturNo]);
        }

        return $primaryFaktur;
    }

    /**
     * Pastikan nomor faktur aman terhadap UNIQUE constraint dat_faktur_hdr.faktur_no.
     * Jika nomor ditempati faktur lama yang sudah BATAL atau soft-deleted, arsipkan nomor lama tersebut.
     */
    protected function releaseOrMakeUniqueFakturNo(string $candidate): string
    {
        $existing = DatFakturHdr::where('faktur_no', $candidate)->first();
        if (!$existing) {
            return $candidate;
        }

        if ($existing->status_pembayaran === 'BATAL' || $existing->deleted_st) {
            $archivedNo = 'VOID-' . $existing->faktur_id . '-' . $existing->faktur_no;
            $existing->update(['faktur_no' => mb_substr($archivedNo, 0, 100)]);
            return $candidate;
        }

        $suffix = 2;
        while (DatFakturHdr::where('faktur_no', "{$candidate}-R{$suffix}")->exists()) {
            $suffix++;
        }

        return "{$candidate}-R{$suffix}";
    }

    /**
     * Hitung potongan faktur header dari PO Penjualan (di luar potongan per-item yang sudah masuk total_diskon)
     * secara proporsional terhadap nilai pengiriman saat ini.
     */
    protected function calculateProratedHeaderPotongan(?DatSoHdr $order, float $subtotalBruto): float
    {
        if (!$order) {
            return 0.0;
        }

        $orderPotonganTotal = (float) ($order->potongan_nominal ?? 0);
        if ($orderPotonganTotal <= 0) {
            return 0.0;
        }

        $orderPotonganDetail = $order->relationLoaded('details')
            ? (float) $order->details->sum('potongan_nominal')
            : (float) $order->details()->sum('potongan_nominal');
        $orderHeaderPotongan = max(0.0, $orderPotonganTotal - $orderPotonganDetail);
        if ($orderHeaderPotongan <= 0) {
            return 0.0;
        }

        $orderSubtotalBruto = (float) ($order->subtotal_bruto ?? 0);
        if ($orderSubtotalBruto <= 0 || $subtotalBruto >= $orderSubtotalBruto) {
            return round($orderHeaderPotongan, 2);
        }

        $ratio = max(0.0, min(1.0, $subtotalBruto / $orderSubtotalBruto));
        return round($orderHeaderPotongan * $ratio, 2);
    }

    /**
     * Menyusun pratinjau ayat jurnal umum untuk Faktur Penjualan sebelum diposting.
     */
    public function buildPreviewJurnalFaktur(int $fakturId): array
    {
        $faktur = DatFakturHdr::with([
            'customer',
            'order',
            'details.barang.satuanDasar',
            'pengeluaran.details',
        ])
            ->where('deleted_st', false)
            ->findOrFail($fakturId);

        if (strtoupper((string) $faktur->status_pembayaran) === 'BATAL') {
            throw new Exception("Faktur Penjualan {$faktur->faktur_no} sudah berstatus BATAL dan tidak dapat dijurnal.");
        }

        $pengaturan = $this->getPengaturanJurnalService();

        $totalTagihan = round((float) $faktur->total_tagihan, 2);
        $totalDiskon = round((float) $faktur->total_diskon + (float) $faktur->total_potongan, 2);
        $ppnNominal = round((float) $faktur->ppn_nominal, 2);
        $pphNominal = round((float) ($faktur->pph_nominal ?? 0), 2);
        $pendapatanNominal = round(max(0.0, $totalTagihan + $totalDiskon + $pphNominal - $ppnNominal), 2);

        $hppFg = $this->calculateHppFgForFaktur($faktur);

        $customerNm = $faktur->customer?->customer_nm ?? 'Pelanggan';
        $noSo = $faktur->order?->so_no ?? '-';
        $tglFakturFormatted = $faktur->faktur_tgl ? $faktur->faktur_tgl->format('d/m/Y') : now()->format('d/m/Y');
        $periode = $faktur->faktur_tgl ? $faktur->faktur_tgl->format('Y-m') : now()->format('Y-m');

        $keterangan = $pengaturan->renderTemplate(
            'PENJUALAN_TEMPLATE_KET',
            '{no_faktur} - {customer}',
            [
                'no_faktur'  => $faktur->faktur_no,
                'customer'   => $customerNm,
                'no_so'      => $noSo,
                'tgl_faktur' => $tglFakturFormatted,
                'periode'    => $periode,
            ]
        );

        $kasMutasiPenjualanLangsung = DatKasMutasi::with('kasBank.coa')
            ->where('deleted_st', false)
            ->where('tipe_mutasi', 'MASUK')
            ->where('ref_no', $faktur->faktur_no)
            ->where('jenis_transaksi', 'PENJUALAN_LANGSUNG')
            ->orderByDesc('mutasi_id')
            ->first();

        $isDirectCashLunas = str_starts_with(strtoupper((string) ($faktur->customer_po_no ?? '')), 'PENJUALAN LANGSUNG')
            || $kasMutasiPenjualanLangsung !== null;

        if ($isDirectCashLunas) {
            $kasMutasi = $kasMutasiPenjualanLangsung ?? DatKasMutasi::with('kasBank.coa')
                ->where('deleted_st', false)
                ->where('tipe_mutasi', 'MASUK')
                ->where('ref_no', $faktur->faktur_no)
                ->orderByDesc('mutasi_id')
                ->first();

            if ($kasMutasi && $kasMutasi->kasBank) {
                $debitCoaKode = $kasMutasi->kasBank->getCoaKodeAkun();
            } else {
                $topUpper = strtoupper((string) ($faktur->top_txt ?? ''));
                $preferTipe = in_array($topUpper, ['TRANSFER', 'QRIS', 'BANK'], true) ? 'BANK' : 'KAS';
                $kasBankFallback = MstKasBank::where('deleted_st', false)
                    ->where('active_st', true)
                    ->where('tipe_akun', $preferTipe)
                    ->orderBy('kas_bank_id')
                    ->first()
                    ?? MstKasBank::where('deleted_st', false)
                        ->where('active_st', true)
                        ->orderBy('kas_bank_id')
                        ->first();
                $debitCoaKode = $kasBankFallback ? $kasBankFallback->getCoaKodeAkun() : '1100';
            }
        } else {
            $debitCoaKode = $pengaturan->getCoaKode('PIUTANG_USAHA', '1120');
        }

        $akunPpn = $pengaturan->getCoaKode('PENJUALAN_AKUN_PPN_KELUARAN', '2201');
        if (!empty($faktur->pajak_id)) {
            $pajakPpn = MstPajak::with(['coaPenjualan', 'coaPembelian'])->find($faktur->pajak_id);
            if ($pajakPpn) {
                $akunPpn = $pajakPpn->coaPenjualan?->kode_akun ?? $pajakPpn->coa?->kode_akun ?? $akunPpn;
            }
        }

        $akunPph = $pengaturan->getCoaKode('PENJUALAN_AKUN_PPH', '1140');
        if ($pphNominal > 0.0001 && !empty($faktur->pph_id)) {
            $pajakPph = MstPajak::with(['coaPenjualan', 'coaPembelian'])->find($faktur->pph_id);
            if ($pajakPph) {
                $akunPph = $pajakPph->coaPenjualan?->kode_akun ?? $pajakPph->coa?->kode_akun ?? $akunPph;
            }
        }

        $isBahanPenolong = str_contains(strtoupper((string) $faktur->faktur_no), '/JBP/')
            || str_contains(strtoupper((string) $noSo), '/JBP/');
        $akunPersediaan = $isBahanPenolong
            ? $pengaturan->getCoaKode('PEMBELIAN_AKUN_PENOLONG', '1153')
            : $pengaturan->getCoaKode('PENJUALAN_AKUN_PERSEDIAAN_FG', '1152');

        $keyedEntries = [
            'PIUTANG_USAHA' => [
                'kode_akun'  => $debitCoaKode,
                'debet'      => $totalTagihan,
                'kredit'     => 0.0,
                'keterangan' => $keterangan,
            ],
            'PENJUALAN_AKUN_PPH' => $pphNominal > 0.0001 ? [
                'kode_akun'  => $akunPph,
                'debet'      => $pphNominal,
                'kredit'     => 0.0,
                'keterangan' => $keterangan,
            ] : null,
            'PENJUALAN_AKUN_DISKON' => $totalDiskon > 0.0001 ? [
                'kode_akun'  => $pengaturan->getCoaKode('PENJUALAN_AKUN_DISKON', '4102'),
                'debet'      => $totalDiskon,
                'kredit'     => 0.0,
                'keterangan' => $keterangan,
            ] : null,
            'PENJUALAN_AKUN_PENDAPATAN' => $pendapatanNominal > 0.0001 ? [
                'kode_akun'  => $pengaturan->getCoaKode('PENJUALAN_AKUN_PENDAPATAN', '4100'),
                'debet'      => 0.0,
                'kredit'     => $pendapatanNominal,
                'keterangan' => $keterangan,
            ] : null,
            'PENJUALAN_AKUN_PPN_KELUARAN' => $ppnNominal > 0.0001 ? [
                'kode_akun'  => $akunPpn,
                'debet'      => 0.0,
                'kredit'     => $ppnNominal,
                'keterangan' => $keterangan,
            ] : null,
            'PENJUALAN_AKUN_HPP' => $hppFg > 0.0001 ? [
                'kode_akun'  => $pengaturan->getCoaKode('PENJUALAN_AKUN_HPP', '5000'),
                'debet'      => $hppFg,
                'kredit'     => 0.0,
                'keterangan' => $keterangan,
            ] : null,
            'PENJUALAN_AKUN_PERSEDIAAN_FG' => $hppFg > 0.0001 ? [
                'kode_akun'  => $akunPersediaan,
                'debet'      => 0.0,
                'kredit'     => $hppFg,
                'keterangan' => $keterangan,
            ] : null,
        ];

        $orderedEntries = $pengaturan->orderEntries('PENJUALAN', $keyedEntries);
        $kodeAkunList = collect($orderedEntries)->pluck('kode_akun')->filter()->unique()->values()->all();
        $coaMap = !empty($kodeAkunList)
            ? MstCoa::whereIn('kode_akun', $kodeAkunList)->get()->keyBy('kode_akun')
            : collect();

        $entries = array_map(function ($entry) use ($coaMap) {
            $coa = $coaMap->get($entry['kode_akun']);
            return [
                'coa_id'     => $coa?->coa_id,
                'kode_akun'  => $entry['kode_akun'],
                'nama_akun'  => $coa?->nama_akun ?? '-',
                'debet'      => (float) $entry['debet'],
                'kredit'     => (float) $entry['kredit'],
                'keterangan' => $entry['keterangan'],
            ];
        }, $orderedEntries);

        $items = $faktur->details->map(function ($d) {
            $satuanNm = $d->satuan
                ?: ($d->barang?->satuanDasar?->satuan_nm ?? $d->barang?->satuanDasar?->satuan_cd ?? '-');

            return [
                'barang_cd'      => $d->barang?->barang_cd ?? '-',
                'barang_nm'      => $d->barang_nm ?: ($d->barang?->barang_nm ?? '-'),
                'qty'            => (float) $d->qty,
                'satuan_nm'      => $satuanNm,
                'harga_satuan'   => (float) $d->harga_satuan,
                'diskon_nominal' => (float) $d->diskon_nominal,
                'subtotal_netto' => (float) $d->subtotal_netto,
                'ppn_nominal'    => (float) $d->ppn_nominal,
                'total_nominal'  => (float) $d->total_nominal,
            ];
        })->values()->all();

        return [
            'faktur_id'         => $faktur->faktur_id,
            'faktur_no'         => $faktur->faktur_no,
            'so_no'             => $noSo,
            'customer_po_no'    => $faktur->customer_po_no,
            'pengeluaran_no'    => $faktur->pengeluaran?->pengeluaran_no ?? '-',
            'customer_nm'       => $customerNm,
            'faktur_tgl'        => $faktur->faktur_tgl ? $faktur->faktur_tgl->format('Y-m-d') : now()->toDateString(),
            'tgl_jatuh_tempo'   => $faktur->tgl_jatuh_tempo ? $faktur->tgl_jatuh_tempo->format('Y-m-d') : null,
            'subtotal_bruto'    => (float) $faktur->subtotal_bruto,
            'total_diskon'      => (float) $faktur->total_diskon,
            'total_potongan'    => (float) $faktur->total_potongan,
            'dpp_nominal'       => (float) $faktur->dpp_nominal,
            'ppn_nominal'       => (float) $faktur->ppn_nominal,
            'pph_nominal'       => $pphNominal,
            'total_tagihan'     => (float) $faktur->total_tagihan,
            'hpp_fg'            => $hppFg,
            'status_pembayaran' => $faktur->status_pembayaran,
            'jurnal_status'     => $faktur->jurnal_status ?? 'DRAFT',
            'detail_url'        => route('penjualan.faktur.show', $faktur->faktur_id),
            'keterangan'        => $keterangan,
            'items'             => $items,
            'entries'           => $entries,
        ];
    }

    /**
     * Hitung HPP Barang Jadi (FG) dari batch stok yang keluar pada Surat Jalan terkait faktur.
     */
    protected function calculateHppFgForFaktur(DatFakturHdr $faktur): float
    {
        $pengeluaranDetails = collect();

        if ($faktur->pengeluaran && $faktur->pengeluaran->details->isNotEmpty()) {
            $pengeluaranDetails = $faktur->pengeluaran->details;
        }

        $linkedDtlIds = $faktur->details
            ->pluck('pengeluaran_dtl_id')
            ->filter()
            ->unique()
            ->diff($pengeluaranDetails->pluck('pengeluaran_dtl_id'))
            ->values();

        if ($linkedDtlIds->isNotEmpty()) {
            $extraDetails = DatPengeluaranDtl::with('header')
                ->whereIn('pengeluaran_dtl_id', $linkedDtlIds)
                ->get();
            $pengeluaranDetails = $pengeluaranDetails->merge($extraDetails);
        }

        if ($pengeluaranDetails->isEmpty()) {
            return 0.0;
        }

        $totalHpp = 0.0;
        $defaultGudangId = $faktur->pengeluaran?->gudang_id;

        foreach ($pengeluaranDetails as $pDtl) {
            $qtyKeluar = (float) ($pDtl->kirim_qty ?? 0);
            if ($qtyKeluar <= 0.0001 || empty($pDtl->batch_no)) {
                continue;
            }

            $gudangId = $pDtl->header?->gudang_id ?? $defaultGudangId;
            $baseQuery = DatStokBatch::where('barang_id', $pDtl->barang_id)
                ->where('batch_no', $pDtl->batch_no)
                ->where('deleted_st', false);

            $batch = $gudangId
                ? ((clone $baseQuery)->where('gudang_id', $gudangId)->first() ?? $baseQuery->first())
                : $baseQuery->first();

            if ($batch && (float) $batch->harga_satuan > 0) {
                $totalHpp += $qtyKeluar * (float) $batch->harga_satuan;
            }
        }

        return round($totalHpp, 2);
    }

    /**
     * Verifikasi Faktur Penjualan dan terbitkan Jurnal Umum (PENJUALAN).
     */
    public function verifikasiDanPostingJurnal(
        int $fakturId,
        ?User $user = null,
        ?string $tglJurnal = null,
        array $customLines = []
    ): DatFakturHdr {
        return DB::transaction(function () use ($fakturId, $user, $tglJurnal, $customLines) {
            $actor = $user ?? auth()->user();

            $faktur = DatFakturHdr::with(['customer', 'order'])
                ->where('deleted_st', false)
                ->lockForUpdate()
                ->findOrFail($fakturId);

            if (strtoupper((string) $faktur->status_pembayaran) === 'BATAL') {
                throw new Exception("Faktur Penjualan {$faktur->faktur_no} sudah berstatus BATAL.");
            }

            if ($faktur->jurnal_id !== null) {
                throw new Exception("Faktur Penjualan {$faktur->faktur_no} sudah pernah dijurnal (Jurnal ID: {$faktur->jurnal_id}).");
            }

            $preview = $this->buildPreviewJurnalFaktur($fakturId);
            $keterangan = $preview['keterangan'] ?? "Faktur Penjualan {$faktur->faktur_no}";

            if (!empty($customLines)) {
                $entries = [];
                foreach ($customLines as $line) {
                    $debet = (float) ($line['debet'] ?? 0);
                    $kredit = (float) ($line['kredit'] ?? 0);
                    if (abs($debet) < 0.0001 && abs($kredit) < 0.0001) {
                        continue;
                    }
                    $entries[] = [
                        'coa_id'     => !empty($line['coa_id']) ? (int) $line['coa_id'] : null,
                        'kode_akun'  => $line['kode_akun'] ?? null,
                        'debet'      => $debet,
                        'kredit'     => $kredit,
                        'keterangan' => !empty(trim((string) ($line['keterangan'] ?? ''))) ? trim((string) $line['keterangan']) : $keterangan,
                    ];
                }
            } else {
                $entries = $preview['entries'] ?? [];
            }

            if (empty($entries)) {
                throw new Exception("Tidak ada baris jurnal yang dapat diterbitkan untuk Faktur Penjualan {$faktur->faktur_no}.");
            }

            $tglPosting = $tglJurnal ?: ($faktur->faktur_tgl ? $faktur->faktur_tgl->toDateString() : now()->toDateString());

            $jurnal = $this->getJurnalService()->catatJurnal(
                tipeTransaksi: 'PENJUALAN',
                tglJurnal: $tglPosting,
                refNo: $faktur->faktur_no,
                refId: $faktur->faktur_id,
                keterangan: $keterangan,
                entries: $entries,
                user: $actor
            );

            $faktur->update([
                'jurnal_id'     => $jurnal->jurnal_id,
                'jurnal_status' => 'POSTED',
                'updated_by'    => $actor?->name ?? 'SYSTEM',
            ]);

            return $faktur->fresh(['customer', 'order', 'jurnal']);
        });
    }
}
