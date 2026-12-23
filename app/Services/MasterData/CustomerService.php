<?php

namespace App\Services\MasterData;

use App\Models\MasterData\MstCustomer;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class CustomerService
{
    public function getAllPaginated(
        int $perPage = 15,
        ?string $search = null,
        ?string $klasifikasi = null,
        ?string $fakturLayout = null
    ): LengthAwarePaginator {
        return $this->filteredQuery($search, $klasifikasi, $fakturLayout)
            ->orderBy('customer_id', 'asc')
            ->paginate($perPage);
    }

    public function filteredQuery(
        ?string $search = null,
        ?string $klasifikasi = null,
        ?string $fakturLayout = null
    ): Builder {
        $query = MstCustomer::active();

        if (!empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('customer_cd', 'ILIKE', "%{$search}%")
                  ->orWhere('customer_nm', 'ILIKE', "%{$search}%")
                  ->orWhere('alamat_txt', 'ILIKE', "%{$search}%")
                  ->orWhere('wilayah', 'ILIKE', "%{$search}%")
                  ->orWhere('klasifikasi', 'ILIKE', "%{$search}%")
                  ->orWhere('kode_pelanggan', 'ILIKE', "%{$search}%")
                  ->orWhere('kontak_no', 'ILIKE', "%{$search}%");
            });
        }

        $kat = strtoupper(trim((string) ($klasifikasi ?? '')));
        if ($kat !== '') {
            if ($kat === MstCustomer::KLASIFIKASI_MIDI_ALFA) {
                $query->whereIn('klasifikasi', [MstCustomer::KLASIFIKASI_MIDI_ALFA, MstCustomer::KLASIFIKASI_IDM_ALFA]);
            } else {
                $query->where('klasifikasi', $kat);
            }
        }

        $layout = strtoupper(trim((string) ($fakturLayout ?? '')));
        if (in_array($layout, [MstCustomer::FAKTUR_LAYOUT_PPN, MstCustomer::FAKTUR_LAYOUT_NON_PPN], true)) {
            $layout = MstCustomer::FAKTUR_LAYOUT_UMUM;
        }
        if ($layout !== '' && array_key_exists($layout, MstCustomer::getFakturLayoutOptions())) {
            $query->where(function ($q) use ($layout) {
                if ($layout === MstCustomer::FAKTUR_LAYOUT_UMUM) {
                    $q->whereIn('faktur_layout_cd', [
                        MstCustomer::FAKTUR_LAYOUT_UMUM,
                        MstCustomer::FAKTUR_LAYOUT_PPN,
                        MstCustomer::FAKTUR_LAYOUT_NON_PPN,
                    ]);
                } else {
                    $q->where('faktur_layout_cd', $layout);
                }

                // Sertakan pula record lama NULL / AUTO yang merujuk ke layout tersebut
                $q->orWhere(function ($autoQ) use ($layout) {
                    $autoQ->where(function ($nullAuto) {
                        $nullAuto->whereNull('faktur_layout_cd')
                                 ->orWhere('faktur_layout_cd', '')
                                 ->orWhere('faktur_layout_cd', MstCustomer::FAKTUR_LAYOUT_AUTO);
                    });

                    if ($layout === MstCustomer::FAKTUR_LAYOUT_IFM) {
                        $autoQ->where('klasifikasi', MstCustomer::KLASIFIKASI_IFM);
                    } elseif ($layout === MstCustomer::FAKTUR_LAYOUT_MODERN) {
                        $autoQ->whereIn('klasifikasi', [
                            MstCustomer::KLASIFIKASI_MIDI_ALFA,
                            MstCustomer::KLASIFIKASI_IDM_ALFA,
                            MstCustomer::KLASIFIKASI_IDM,
                        ]);
                    } elseif ($layout === MstCustomer::FAKTUR_LAYOUT_SALES) {
                        $autoQ->where('klasifikasi', MstCustomer::KLASIFIKASI_SALES);
                    } elseif ($layout === MstCustomer::FAKTUR_LAYOUT_UMUM) {
                        $autoQ->whereNotIn('klasifikasi', [
                            MstCustomer::KLASIFIKASI_IFM,
                            MstCustomer::KLASIFIKASI_MIDI_ALFA,
                            MstCustomer::KLASIFIKASI_IDM_ALFA,
                            MstCustomer::KLASIFIKASI_IDM,
                            MstCustomer::KLASIFIKASI_SALES,
                        ]);
                    }
                });
            });
        }

        return $query;
    }

    /**
     * Hitung jumlah customer aktif per kategori (untuk pill switcher).
     *
     * @return array<string, int>
     */
    public function getKlasifikasiCounts(): array
    {
        $raw = MstCustomer::active()
            ->selectRaw("
                COUNT(*) as total_all,
                COUNT(CASE WHEN klasifikasi = 'IFM' THEN 1 END) as cnt_ifm,
                COUNT(CASE WHEN klasifikasi IN ('MIDI_ALFA', 'IDM_ALFA') THEN 1 END) as cnt_midi_alfa,
                COUNT(CASE WHEN klasifikasi = 'IDM' THEN 1 END) as cnt_idm,
                COUNT(CASE WHEN klasifikasi = 'SALES' THEN 1 END) as cnt_sales,
                COUNT(CASE WHEN klasifikasi = 'TOKO_MITRA' THEN 1 END) as cnt_toko_mitra,
                COUNT(CASE WHEN klasifikasi = 'UMUM' THEN 1 END) as cnt_umum
            ")
            ->first();

        return [
            'ALL'        => (int) ($raw->total_all ?? 0),
            'IFM'        => (int) ($raw->cnt_ifm ?? 0),
            'MIDI_ALFA'  => (int) ($raw->cnt_midi_alfa ?? 0),
            'IDM'        => (int) ($raw->cnt_idm ?? 0),
            'SALES'      => (int) ($raw->cnt_sales ?? 0),
            'TOKO_MITRA' => (int) ($raw->cnt_toko_mitra ?? 0),
            'UMUM'       => (int) ($raw->cnt_umum ?? 0),
        ];
    }

    public function getById(int $id): MstCustomer
    {
        return MstCustomer::where('customer_id', $id)->firstOrFail();
    }

    public function store(array $data): MstCustomer
    {
        return DB::transaction(function () use ($data) {
            return MstCustomer::create($data);
        });
    }

    public function update(int $id, array $data): MstCustomer
    {
        return DB::transaction(function () use ($id, $data) {
            $customer = MstCustomer::findOrFail($id);
            $customer->update($data);
            return $customer->fresh();
        });
    }

    public function delete(int $id): bool
    {
        return DB::transaction(function () use ($id) {
            $customer = MstCustomer::findOrFail($id);
            $userId = Auth::id() ?? 'SYSTEM';

            return $customer->update([
                'deleted_st' => true,
                'active_st'  => false,
                'deleted_at' => now(),
                'deleted_by' => (string) $userId,
            ]);
        });
    }
}
