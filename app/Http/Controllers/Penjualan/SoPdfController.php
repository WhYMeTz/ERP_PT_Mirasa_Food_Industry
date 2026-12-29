<?php

namespace App\Http\Controllers\Penjualan;

use App\Http\Controllers\Controller;
use App\Models\Penjualan\DatSoHdr;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;

class SoPdfController extends Controller
{
    /** PDF resmi PO Penjualan. Tanda tangan & stempel hanya muncul setelah PO disetujui. */
    public function exportPdf(int $id)
    {
        $so = DatSoHdr::with(['customer', 'details.barang.satuanDasar'])->where('so_id', $id)->firstOrFail();

        $disetujui = in_array($so->status_cd, ['APPROVED', 'PROCESSING', 'PARTIAL', 'COMPLETED'], true);

        $namaApprover = null;
        $ttdDataUri   = null;
        if ($disetujui) {
            $approver     = $so->approved_by ? User::where('name', $so->approved_by)->first() : null;
            $namaApprover = $approver?->name ?? $so->approved_by;
            $file         = public_path('images/signatures/' . ($approver?->signature_path ?: 'ttd_stempel_1.png'));
            if (is_file($file)) {
                $mime       = pathinfo($file, PATHINFO_EXTENSION) === 'jpg' ? 'jpeg' : pathinfo($file, PATHINFO_EXTENSION);
                $ttdDataUri = 'data:image/' . $mime . ';base64,' . base64_encode(file_get_contents($file));
            }
        }

        $logo     = public_path('images/logo.png');
        $logoUri  = is_file($logo) ? 'data:image/png;base64,' . base64_encode(file_get_contents($logo)) : null;

        $pdf = Pdf::loadView('approval.so.pdf_so', [
            'so'           => $so,
            'disetujui'    => $disetujui,
            'namaApprover' => $namaApprover,
            'ttdDataUri'   => $ttdDataUri,
            'logoUri'      => $logoUri,
        ])->setPaper('a4', 'portrait');

        return $pdf->stream('PO-Penjualan-' . str_replace(['/', '\\'], '-', $so->so_no) . '.pdf');
    }
}
