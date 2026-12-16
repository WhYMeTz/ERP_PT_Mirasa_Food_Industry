<?php
// app/Models/Manajemen/TrxAlokasiKelompok.php
namespace App\Models\Manajemen;

use Illuminate\Database\Eloquent\Model;

class TrxAlokasiKelompok extends Model
{
    public const KELOMPOK = ['LANGSUNG IFM', 'LANGSUNG MANUAL', 'LANGSUNG PACKING', 'LANGSUNG RENGGINANG', 'TIDAK LANGSUNG'];

    protected $table = 'trx_alokasi_kelompok';
    protected $guarded = [];

    /** Lama segmen dalam menit; jam selesai yang lebih kecil berarti lewat tengah malam. */
    public function menit(): int
    {
        $ke = fn (string $j) => (int) substr($j, 0, 2) * 60 + (int) substr($j, 3, 2);

        return ($ke($this->jam_selesai) - $ke($this->jam_mulai) + 1440) % 1440;
    }
}
