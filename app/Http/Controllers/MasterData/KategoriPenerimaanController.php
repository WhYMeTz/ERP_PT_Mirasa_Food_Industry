<?php

namespace App\Http\Controllers\MasterData;

use App\Http\Controllers\Controller;
use App\Services\MasterData\KategoriPenerimaanService;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class KategoriPenerimaanController extends Controller
{
    public function __construct(
        protected KategoriPenerimaanService $kategoriService
    ) {}

    public function index(Request $request): View|JsonResponse
    {
        $user = auth()->user();
        abort_unless(
            $user && $user->canAccessKategoriPenerimaan(),
            403,
            'Anda tidak memiliki hak akses untuk melihat master kategori penerimaan.'
        );

        $perPage = (int) $request->input('per_page', 15);
        $search = $request->input('search');
        $status = $request->input('status', 'SEMUA');

        $kategoriList = $this->kategoriService->getAllPaginated($perPage, $search, $status);
        $summary = $this->kategoriService->getSummaryCounts();
        $coaList = $this->kategoriService->getCoaPenerimaanList();

        if ($request->wantsJson()) {
            return response()->json([
                'status'  => 'success',
                'message' => 'Data master kategori penerimaan berhasil dimuat.',
                'summary' => $summary,
                'data'    => $kategoriList,
            ]);
        }

        return view('master_data.kategori_penerimaan.index', compact(
            'kategoriList',
            'summary',
            'coaList',
            'search',
            'status'
        ));
    }

    public function create(): RedirectResponse
    {
        $user = auth()->user();
        abort_unless(
            $user && $user->canCreateMasterKategoriPenerimaan(),
            403,
            'Anda tidak memiliki hak akses untuk menambah kategori penerimaan.'
        );

        return redirect()->route('master.kategori_penerimaan.index', ['open' => 'create']);
    }

    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $user = auth()->user();
        abort_unless(
            $user && $user->canCreateMasterKategoriPenerimaan(),
            403,
            'Anda tidak memiliki hak akses untuk menambah kategori penerimaan.'
        );

        $validated = $request->validate([
            'kode_kategori'  => [
                'required',
                'string',
                'max:30',
                Rule::unique('mst_kategori_penerimaan', 'kode_kategori')->where(fn ($q) => $q->where('deleted_st', false)),
            ],
            'nama_kategori'  => ['required', 'string', 'max:100'],
            'coa_id_default' => ['nullable', 'exists:mst_coa,coa_id'],
            'keterangan'     => ['nullable', 'string', 'max:255'],
            'active_st'      => ['nullable', 'boolean'],
        ], [
            'kode_kategori.required' => 'Kode kategori wajib diisi.',
            'kode_kategori.unique'   => 'Kode kategori sudah terdaftar dalam sistem.',
            'nama_kategori.required' => 'Nama kategori penerimaan wajib diisi.',
            'coa_id_default.exists'  => 'Akun COA kredit yang dipilih tidak valid.',
        ]);

        try {
            $kategori = $this->kategoriService->store($validated);

            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'status'  => 'success',
                    'message' => "Kategori '{$kategori->nama_kategori}' ({$kategori->kode_kategori}) berhasil ditambahkan.",
                    'data'    => $kategori,
                ], 201);
            }

            return redirect()
                ->route('master.kategori_penerimaan.index')
                ->with('success', "Kategori '{$kategori->nama_kategori}' ({$kategori->kode_kategori}) berhasil ditambahkan.");
        } catch (Exception $e) {
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json(['status' => 'error', 'message' => $e->getMessage()], 422);
            }
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $user = auth()->user();
        abort_unless($user && $user->canAccessKategoriPenerimaan(), 403, 'Akses ditolak.');

        $kategori = $this->kategoriService->getById($id);

        return response()->json([
            'status' => 'success',
            'data'   => $kategori,
        ]);
    }

    public function edit(int $id): RedirectResponse
    {
        $user = auth()->user();
        abort_unless(
            $user && $user->canEditMasterKategoriPenerimaan(),
            403,
            'Anda tidak memiliki hak akses untuk mengubah kategori penerimaan.'
        );

        return redirect()->route('master.kategori_penerimaan.index', ['open_edit' => $id]);
    }

    public function update(Request $request, int $id): RedirectResponse|JsonResponse
    {
        $user = auth()->user();
        abort_unless(
            $user && $user->canEditMasterKategoriPenerimaan(),
            403,
            'Anda tidak memiliki hak akses untuk mengubah kategori penerimaan.'
        );

        $validated = $request->validate([
            'kode_kategori'  => [
                'required',
                'string',
                'max:30',
                Rule::unique('mst_kategori_penerimaan', 'kode_kategori')
                    ->ignore($id, 'kategori_id')
                    ->where(fn ($q) => $q->where('deleted_st', false)),
            ],
            'nama_kategori'  => ['required', 'string', 'max:100'],
            'coa_id_default' => ['nullable', 'exists:mst_coa,coa_id'],
            'keterangan'     => ['nullable', 'string', 'max:255'],
            'active_st'      => ['nullable', 'boolean'],
        ], [
            'kode_kategori.required' => 'Kode kategori wajib diisi.',
            'kode_kategori.unique'   => 'Kode kategori sudah digunakan oleh kategori lain.',
            'nama_kategori.required' => 'Nama kategori penerimaan wajib diisi.',
            'coa_id_default.exists'  => 'Akun COA kredit yang dipilih tidak valid.',
        ]);

        try {
            $kategori = $this->kategoriService->update($id, $validated);

            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'status'  => 'success',
                    'message' => "Kategori '{$kategori->nama_kategori}' berhasil diperbarui.",
                    'data'    => $kategori,
                ]);
            }

            return redirect()
                ->route('master.kategori_penerimaan.index')
                ->with('success', "Kategori '{$kategori->nama_kategori}' ({$kategori->kode_kategori}) berhasil diperbarui.");
        } catch (Exception $e) {
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json(['status' => 'error', 'message' => $e->getMessage()], 422);
            }
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function destroy(Request $request, int $id): RedirectResponse|JsonResponse
    {
        $user = auth()->user();
        abort_unless(
            $user && $user->canDeleteMasterKategoriPenerimaan(),
            403,
            'Anda tidak memiliki hak akses untuk menghapus kategori penerimaan.'
        );

        try {
            $kategori = $this->kategoriService->getById($id);
            $nama = $kategori->nama_kategori;
            $kode = $kategori->kode_kategori;

            $this->kategoriService->delete($id);

            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'status'  => 'success',
                    'message' => "Kategori '{$nama}' ({$kode}) berhasil dihapus.",
                    'data'    => null,
                ]);
            }

            return redirect()
                ->route('master.kategori_penerimaan.index')
                ->with('success', "Kategori '{$nama}' ({$kode}) berhasil dihapus dari sistem.");
        } catch (Exception $e) {
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json(['status' => 'error', 'message' => $e->getMessage()], 422);
            }
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function toggleStatus(Request $request, int $id): RedirectResponse|JsonResponse
    {
        $user = auth()->user();
        abort_unless(
            $user && $user->canEditMasterKategoriPenerimaan(),
            403,
            'Anda tidak memiliki hak akses untuk mengubah status kategori penerimaan.'
        );

        try {
            $kategori = $this->kategoriService->toggleStatus($id);
            $statusText = $kategori->active_st ? 'diaktifkan' : 'dinonaktifkan';

            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'success'   => true,
                    'message'   => "Kategori '{$kategori->nama_kategori}' berhasil {$statusText}.",
                    'active_st' => (bool) $kategori->active_st,
                ]);
            }

            return redirect()
                ->back()
                ->with('success', "Status kategori '{$kategori->nama_kategori}' berhasil {$statusText}.");
        } catch (Exception $e) {
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
            }
            return redirect()->back()->with('error', $e->getMessage());
        }
    }
}
