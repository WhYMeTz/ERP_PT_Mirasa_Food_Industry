<?php

namespace App\Models\MasterData;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MstSupplierAuditLog extends Model
{
    protected $table = 'mst_supplier_audit_log';
    protected $primaryKey = 'audit_id';
    public $timestamps = false;

    protected $fillable = [
        'supplier_id',
        'aksi',
        'keterangan',
        'perubahan_json',
        'user_id',
        'user_nm',
        'created_at',
    ];

    protected $casts = [
        'perubahan_json' => 'array',
        'created_at'     => 'datetime',
    ];

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(MstSupplier::class, 'supplier_id', 'supplier_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }
}
