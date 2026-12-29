<?php

namespace App\Models\Keuangan;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DatPengajuanBayarHutang extends Model
{
    protected $table = 'dat_pengajuan_bayar_hutang';
    protected $primaryKey = 'pengajuan_id';

    protected $fillable = [
        'kas_bank_id', 'tgl_bayar', 'total_bayar', 'payload', 'status',
        'diajukan_oleh', 'diproses_oleh', 'diproses_pada', 'alasan_tolak', 'bayar_id',
    ];

    protected $casts = [
        'payload'       => 'array',
        'tgl_bayar'     => 'date',
        'total_bayar'   => 'float',
        'diproses_pada' => 'datetime',
    ];

    public function kasBank(): BelongsTo
    {
        return $this->belongsTo(MstKasBank::class, 'kas_bank_id', 'kas_bank_id');
    }

    public function pengaju(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diajukan_oleh');
    }

    public function pemroses(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diproses_oleh');
    }

    /** Siapa yang boleh menyetujui / menolak pembayaran */
    public static function bolehSetujui(?User $user): bool
    {
        return $user !== null && (
            $user->isSuperAdmin()
            || in_array(strtoupper((string) $user->role_cd), ['DIREKSI', 'DIREKTUR', 'MANAJER', 'OWNER'], true)
            || $user->canDo('bayar_hutang_approve')
        );
    }

    /** Nominal per hutang_id yang sedang menunggu persetujuan */
    public static function nominalMenunggu(?int $excludePengajuanId = null): array
    {
        $query = static::where('status', 'MENUNGGU');
        if ($excludePengajuanId !== null) {
            $query->where('pengajuan_id', '!=', $excludePengajuanId);
        }

        $hasil = [];
        foreach ($query->get() as $p) {
            foreach ($p->payload['allocations'] ?? [] as $a) {
                $id = (int) $a['hutang_id'];
                $hasil[$id] = ($hasil[$id] ?? 0) + (float) $a['nominal_bayar'];
            }
        }

        return $hasil;
    }
}
