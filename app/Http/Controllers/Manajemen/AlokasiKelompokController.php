<?php
// app/Http/Controllers/Manajemen/AlokasiKelompokController.php
namespace App\Http\Controllers\Manajemen;

use App\Http\Controllers\Controller;
use App\Models\Manajemen\TrxAlokasiKelompok;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class AlokasiKelompokController extends Controller
{
    /** Simpan pembagian jam yang sama untuk satu atau beberapa karyawan pada satu tanggal (menimpa yang lama). */
    public function simpan(Request $request)
    {
        $d = $request->validate([
            'tanggal'        => 'required|date_format:Y-m-d',
            'id_absen'       => 'required|array|min:1',
            'id_absen.*'     => 'required|string|max:20|distinct',
            'seg'            => 'required|array',
            'seg.*.mulai'    => 'nullable|date_format:H:i',
            'seg.*.selesai'  => 'nullable|date_format:H:i',
            'seg.*.kelompok' => ['nullable', Rule::in(TrxAlokasiKelompok::KELOMPOK)],
        ], [
            'id_absen.required' => 'Pilih minimal satu karyawan.',
        ]);

        $seg = collect($d['seg'])->filter(fn ($s) => ! empty($s['mulai']) || ! empty($s['selesai']) || ! empty($s['kelompok']));

        if ($seg->isEmpty() || $seg->contains(fn ($s) => empty($s['mulai']) || empty($s['selesai']) || empty($s['kelompok']) || $s['mulai'] === $s['selesai'])) {
            return back()->withInput()->with('error', 'Setiap baris harus berisi jam mulai, jam selesai (berbeda), dan kelompok.');
        }

        DB::transaction(function () use ($d, $seg) {
            foreach ($d['id_absen'] as $id) {
                TrxAlokasiKelompok::whereDate('tanggal', $d['tanggal'])->where('id_absen', $id)->delete();
                foreach ($seg as $s) {
                    TrxAlokasiKelompok::create([
                        'tanggal' => $d['tanggal'], 'id_absen' => $id, 'kelompok' => $s['kelompok'],
                        'jam_mulai' => $s['mulai'], 'jam_selesai' => $s['selesai'],
                    ]);
                }
            }
        });

        $jumlah = count($d['id_absen']);

        return back()->with('success', "Pembagian kelompok disimpan untuk {$jumlah} karyawan. Gaji karyawan tidak berubah.");
    }

    public function hapus(Request $request)
    {
        $d = $request->validate(['tanggal' => 'required|date_format:Y-m-d', 'id_absen' => 'required|string|max:20']);

        TrxAlokasiKelompok::whereDate('tanggal', $d['tanggal'])->where('id_absen', $d['id_absen'])->delete();

        return back()->with('success', 'Pembagian dihapus, biaya kembali ke kelompok asal.');
    }
}
