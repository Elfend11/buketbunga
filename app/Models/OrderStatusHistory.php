<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderStatusHistory extends Model
{
    protected $table = 'order_status_histories';

    /**
     * Tabel riwayat hanya menyimpan created_at (lihat migration).
     */
    public const UPDATED_AT = null;

    protected $fillable = [
        'order_id',
        'changed_by_type',
        'changed_by_id',
        'from_status',
        'to_status',
        'note',
    ];

    protected $casts = [
        'created_at' => 'datetime',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'order_id');
    }

    public function statusLabel(): string
    {
        return Order::STATUS_LABELS[$this->to_status] ?? $this->to_status;
    }
}
