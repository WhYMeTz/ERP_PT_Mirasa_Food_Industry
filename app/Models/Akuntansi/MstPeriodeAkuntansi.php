<?php

namespace App\Models\Akuntansi;

use Illuminate\Database\Eloquent\Model;

class MstPeriodeAkuntansi extends Model
{
    protected $table = 'mst_periode_akuntansi';

    protected $fillable = [
        'periode',
        'is_locked',
        'locked_by',
        'locked_at',
        'catatan',
    ];

    protected $casts = [
        'is_locked' => 'boolean',
        'locked_at' => 'datetime',
    ];
}
