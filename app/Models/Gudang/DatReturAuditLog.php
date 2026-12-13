<?php

namespace App\Models\Gudang;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DatReturAuditLog extends Model
{
    protected $table = 'dat_retur_audit_log';
    protected $primaryKey = 'audit_id';
    public $timestamps = false;

    protected $fillable = [
        'retur_id',
        'aksi',
        'user_id',
        'user_name',
        'changes_json',
        'catatan',
        'created_at',
    ];

    protected $casts = [
        'changes_json' => 'array',
        'created_at'   => 'datetime',
    ];

    public function retur(): BelongsTo
    {
        return $this->belongsTo(DatReturHdr::class, 'retur_id', 'retur_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }
}
