<?php

namespace App\Http\Controllers\MasterData;

use App\Http\Controllers\Controller;
use App\Http\Requests\MasterData\StoreCustomerRequest;
use App\Http\Requests\MasterData\UpdateCustomerRequest;
use App\Services\Common\CodeGeneratorService;
use App\Services\MasterData\CustomerService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CustomerController extends Controller
{
    public function __construct(
        protected CustomerService $customerService,
        protected CodeGeneratorService $codeGeneratorService
    ) {}

    public function index(Request $request): View|JsonResponse
    {
        abort_unless($request->user()->canAccessCustomer(), 403, 'Anda tidak memiliki hak akses untuk melihat master customer.');

        $perPage = (int) $request->input('per_page', 15);
        $search = $request->input('search');
        $klasifikasi = $request->input('klasifikasi');
        $fakturLayout = $request->input('faktur_layout');

        $customers = $this->customerService->getAllPaginated($perPage, $search, $klasifikasi, $fakturLayout);
        $nextCustomerCode = $this->codeGeneratorService->generateCustomerCode();
        $klasifikasiCounts = $this->customerService->getKlasifikasiCounts();
        $klasifikasiOptions = \App\Models\MasterData\MstCustomer::getKlasifikasiOptions();
        $fakturLayoutOptions = \App\Models\MasterData\MstCustomer::getFakturLayoutOptions();

        if ($request->wantsJson()) {
            return response()->json([
                'status'  => 'success',
                'message' => 'Data master customer berhasil diambil.',
                'data'    => $customers,
                'next_code' => $nextCustomerCode,
            ]);
        }

        return view('master_data.customer.index', compact(
            'customers',
            'search',
            'klasifikasi',
            'fakturLayout',
            'nextCustomerCode',
            'klasifikasiCounts',
            'klasifikasiOptions',
            'fakturLayoutOptions'
        ));
    }

    public function store(StoreCustomerRequest $request): RedirectResponse|JsonResponse
    {
        abort_unless($request->user()->canCreateMasterCustomer(), 403, 'Anda tidak memiliki hak akses untuk menambah master customer.');

        $customer = $this->customerService->store($request->validated());

        if ($request->wantsJson()) {
            return response()->json([
                'status'  => 'success',
                'message' => 'Data customer berhasil disimpan.',
                'data'    => $customer,
            ], 201);
        }

        return redirect()
            ->route('master.customer.index')
            ->with('success', 'Data customer berhasil disimpan.');
    }

    public function update(UpdateCustomerRequest $request, int $id): RedirectResponse|JsonResponse
    {
        abort_unless($request->user()->canEditMasterCustomer(), 403, 'Anda tidak memiliki hak akses untuk mengedit master customer.');

        $customer = $this->customerService->update($id, $request->validated());

        if ($request->wantsJson()) {
            return response()->json([
                'status'  => 'success',
                'message' => 'Data customer berhasil diperbarui.',
                'data'    => $customer,
            ]);
        }

        return redirect()
            ->route('master.customer.index')
            ->with('success', 'Data customer berhasil diperbarui.');
    }

    public function destroy(Request $request, int $id): RedirectResponse|JsonResponse
    {
        abort_unless($request->user()->canDeleteMasterCustomer(), 403, 'Anda tidak memiliki hak akses untuk menonaktifkan master customer.');

        $this->customerService->delete($id);

        if ($request->wantsJson()) {
            return response()->json([
                'status'  => 'success',
                'message' => 'Data customer berhasil dinonaktifkan.',
                'data'    => null,
            ]);
        }

        return redirect()
            ->route('master.customer.index')
            ->with('success', 'Data customer berhasil dinonaktifkan.');
    }

    /**
     * Pratinjau PDF Layout Faktur aktif yang digunakan oleh customer ini (100% dinamis dari SSOT & data DB).
     */
    public function previewFaktur(Request $request, int $id)
    {
        abort_unless($request->user()->canAccessCustomer(), 403, 'Anda tidak memiliki hak akses untuk melihat pratinjau faktur customer.');

        $customer = $this->customerService->getById($id);
        $effectiveLayoutCd = $customer->resolveEffectiveFakturLayoutCd();
        $isPpn = in_array($effectiveLayoutCd, [
            \App\Models\MasterData\MstCustomer::FAKTUR_LAYOUT_IFM,
            \App\Models\MasterData\MstCustomer::FAKTUR_LAYOUT_MODERN,
            \App\Models\MasterData\MstCustomer::FAKTUR_LAYOUT_PPN,
        ], true) || (
            $effectiveLayoutCd === \App\Models\MasterData\MstCustomer::FAKTUR_LAYOUT_SALES
            && in_array(strtoupper(trim((string) ($customer->default_ppn ?? ''))), ['PPN_11', 'PPN_12'], true)
        );

        $layout = \App\Models\MasterData\MstCustomer::resolveFakturLayoutFor($customer, $isPpn);

        $logoPath = public_path('images/logo.png');
        $logoBase64 = file_exists($logoPath)
            ? 'data:image/png;base64,' . base64_encode(file_get_contents($logoPath))
            : null;

        // Pratinjau layout bersih: tanggal mengikuti hari ini, data customer aktual dari DB, baris item dikosongkan
        $previewNo = $this->codeGeneratorService->generateFakturByKlasifikasi(
            $customer->klasifikasi,
            $customer->wilayah,
            $isPpn,
            now()->toDateString()
        );

        $order = new \App\Models\Penjualan\DatSoHdr([
            'so_no'            => '-',
            'faktur_no'        => $previewNo,
            'customer_po_no'   => '-',
            'so_tgl'           => now(),
            'top_txt'          => $customer->top_txt ?: '-',
            'ppn_tipe'         => $isPpn ? 'PPN_11' : 'NON_PPN',
            'subtotal_bruto'   => 0,
            'diskon_total'     => 0,
            'potongan_nominal' => 0,
            'dpp_nominal'      => 0,
            'ppn_nominal'      => 0,
            'total_tagihan'    => 0,
        ]);
        $order->setRelation('customer', $customer);
        $order->setRelation('details', collect());
        $order->setRelation('pengeluaran', collect());

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView($layout['view'], [
            'faktur'     => null,
            'order'      => $order,
            'logoBase64' => $logoBase64,
            'printedAt'  => now()->translatedFormat('d F Y H:i'),
            'printedBy'  => auth()->user()?->karyawan?->karyawan_nm ?? (auth()->user()?->nama_lengkap ?? 'Administrator'),
            'isPpn'      => $layout['is_ppn'],
        ]);

        if (is_array($layout['paper'])) {
            $pdf->setPaper($layout['paper']);
        } else {
            $pdf->setPaper($layout['paper'], $layout['orientation'] ?? 'portrait');
        }

        $fileName = 'PREVIEW_' . $layout['prefix'] . preg_replace('/[^A-Za-z0-9\-]/', '', (string) $customer->customer_cd) . '.pdf';

        return $pdf->stream($fileName);
    }

    /**
     * Pratinjau PDF Layout Surat Jalan aktif yang digunakan oleh customer ini (tanggal hari ini, baris kosong, nol hardcode).
     */
    public function previewSuratJalan(Request $request, int $id)
    {
        abort_unless($request->user()->canAccessCustomer(), 403, 'Anda tidak memiliki hak akses untuk melihat pratinjau surat jalan customer.');

        $customer = $this->customerService->getById($id);
        $effectiveSjCd = $customer->resolveEffectiveSuratJalanLayoutCd();
        $isPpn = $effectiveSjCd === \App\Models\MasterData\MstCustomer::SJ_LAYOUT_PPN
            || in_array(strtoupper(trim((string) ($customer->default_ppn ?? ''))), ['PPN_11', 'PPN_12'], true);

        $layout = \App\Models\MasterData\MstCustomer::resolveSuratJalanLayoutFor($customer, $isPpn);

        $logoPath = public_path('images/logo.png');
        $logoBase64 = file_exists($logoPath)
            ? 'data:image/png;base64,' . base64_encode(file_get_contents($logoPath))
            : null;

        $order = new \App\Models\Penjualan\DatSoHdr([
            'so_no'          => '-',
            'surat_jalan_no' => '-',
            'customer_po_no' => '-',
            'so_tgl'         => now(),
            'top_txt'        => $customer->top_txt ?: '-',
            'ppn_tipe'       => $isPpn ? 'PPN_11' : 'NON_PPN',
            'supir_nm'       => '-',
            'nopol_kendaraan'=> '-',
        ]);
        $order->setRelation('customer', $customer);
        $order->setRelation('details', collect());
        $order->setRelation('pengeluaran', collect());

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView($layout['view'], [
            'order'       => $order,
            'pengeluaran' => null,
            'customer'    => $customer,
            'logoBase64'  => $logoBase64,
            'printedAt'   => now()->translatedFormat('d F Y H:i'),
            'printedBy'   => auth()->user()?->karyawan?->karyawan_nm ?? (auth()->user()?->nama_lengkap ?? 'Administrator'),
            'isPpn'       => $layout['is_ppn'],
        ]);

        $pdf->setPaper($layout['paper'], $layout['orientation'] ?? 'portrait');

        $fileName = 'PREVIEW_' . $layout['prefix'] . preg_replace('/[^A-Za-z0-9\-]/', '', (string) $customer->customer_cd) . '.pdf';

        return $pdf->stream($fileName);
    }
}
