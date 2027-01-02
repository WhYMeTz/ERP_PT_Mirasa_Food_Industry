<?php

namespace App\Models\Gudang;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DatPoEmailLog extends Model
{
    protected $table = 'dat_po_email_logs';
    protected $primaryKey = 'log_id';

    protected $fillable = [
        'po_id',
        'recipient_email',
        'cc_emails',
        'notes',
        'status',
        'error_message',
        'sent_by',
        'sent_at',
    ];

    protected $casts = [
        'po_id'   => 'integer',
        'sent_at' => 'datetime',
    ];

    public function po(): BelongsTo
    {
        return $this->belongsTo(DatPoHdr::class, 'po_id', 'po_id');
    }
}
