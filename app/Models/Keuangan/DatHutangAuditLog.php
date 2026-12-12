<?php

namespace App\Models\Keuangan;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DatHutangAuditLog extends Model
{
    protected $table = 'dat_hutang_audit_log';
    protected $primaryKey = 'audit_id';
    public $timestamps = false;

    protected $fillable = [
        'hutang_id',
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

    public function hutang(): BelongsTo
    {
        return $this->belongsTo(DatHutangHdr::class, 'hutang_id', 'hutang_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }
}
