<?php

namespace App\Http\Controllers\Common;

use App\Http\Controllers\Controller;
use App\Services\Common\CodeGeneratorService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CodeGeneratorController extends Controller
{
    public function __construct(
        protected CodeGeneratorService $codeGeneratorService
    ) {}

    public function generate(Request $request): JsonResponse
    {
        $type = $request->query('type');
        $name = $request->query('name');
        $entityParam = $request->query('pabrik') ?: ($request->query('gudang_id') ?: $request->query('entity'));
        $code = '';

        switch ($type) {
            case 'supplier':
                $jenis = $request->query('jenis');
                $code = $this->codeGeneratorService->generateSupplierCode($name, $jenis);
                break;
            case 'customer':
                $code = $this->codeGeneratorService->generateCustomerCode($name);
                break;
            case 'po':
                $date = $request->query('date', date('Y-m-d'));
                $excludePoId = $request->query('exclude_id');
                $code = $this->codeGeneratorService->generatePoNo($date, $excludePoId ? (int) $excludePoId : null, $entityParam);
                break;
            case 'terima':
            case 'grn':
                $date = $request->query('date', date('Y-m-d'));
                $excludeTerimaId = $request->query('exclude_id');
                $code = $this->codeGeneratorService->generateTerimaNo($date, $excludeTerimaId ? (int) $excludeTerimaId : null, $entityParam);
                break;
            case 'pemakaian':
            case 'bppb':
            case 'pakai':
                $date = $request->query('date', date('Y-m-d'));
                $excludePakaiId = $request->query('exclude_id');
                $code = $this->codeGeneratorService->generatePakaiNo($date, $excludePakaiId ? (int) $excludePakaiId : null, $entityParam);
                break;
            case 'produksi':
            case 'prd':
                $date = $request->query('date', date('Y-m-d'));
                $excludeProduksiId = $request->query('exclude_id');
                $code = $this->codeGeneratorService->generateProduksiNo(
                    $date,
                    $excludeProduksiId ? (int) $excludeProduksiId : null,
                    $entityParam ?: 'MFI'
                );
                break;
            case 'qc':
                $date = $request->query('date', date('Y-m-d'));
                $excludeQcId = $request->query('exclude_id');
                $code = $this->codeGeneratorService->generateQcNo($date, $excludeQcId ? (int) $excludeQcId : null, $entityParam);
                break;
            case 'packaging':
            case 'pck':
                $date = $request->query('date', date('Y-m-d'));
                $excludePackId = $request->query('exclude_id');
                $code = $this->codeGeneratorService->generatePackagingNo($date, $excludePackId ? (int) $excludePackId : null, $entityParam);
                break;
            case 'so':
                $date = $request->query('date', date('Y-m-d'));
                $excludeSoId = $request->query('exclude_id');
                $code = $this->codeGeneratorService->generateSoNo($date, $excludeSoId ? (int) $excludeSoId : null, $entityParam);
                break;
            case 'direct_sale':
            case 'direct':
                $date = $request->query('date', date('Y-m-d'));
                $excludeSoId = $request->query('exclude_id');
                $code = $this->codeGeneratorService->generateDirectSaleNo($date, $excludeSoId ? (int) $excludeSoId : null, $entityParam);
                break;
            case 'sj':
            case 'surat_jalan':
                $date = $request->query('date', date('Y-m-d'));
                $excludeSjId = $request->query('exclude_id');
                $code = $this->codeGeneratorService->generateSuratJalanNo($date, $excludeSjId ? (int) $excludeSjId : null, $entityParam);
                break;
            case 'gudang':
                $tipe = $request->query('tipe');
                $code = $this->codeGeneratorService->generateGudangCode($tipe, $name);
                break;
            case 'barang':
                $jenis = $request->query('jenis');
                $code = $this->codeGeneratorService->generateBarangCode($jenis, $name);
                break;
            case 'batch':
            case 'batch_no':
                $barangId = $request->query('barang_id');
                $supplierId = $request->query('supplier_id');
                $date = $request->query('date', date('Y-m-d'));
                $exclude = $request->query('exclude', '');
                $excludeArray = array_filter(array_map('trim', explode(',', (string) $exclude)));

                $barang = $barangId ? \App\Models\MasterData\MstBarang::find($barangId) : null;
                $barangNm = $barang?->barang_nm ?? $request->query('barang_nm') ?? $name;
                $code = $this->codeGeneratorService->generateBatchNo(
                    $barang?->barang_cd ?? $request->query('code'),
                    $date,
                    $barangNm,
                    $excludeArray,
                    $supplierId ? (int) $supplierId : null,
                    $request->query('supplier_cd'),
                    $request->query('supplier_nm')
                );
                break;
            default:
                return response()->json([
                    'status'  => 'error',
                    'message' => 'Tipe entitas kode tidak dikenal.',
                ], 400);
        }

        return response()->json([
            'status' => 'success',
            'code'   => $code,
        ]);
    }
}
