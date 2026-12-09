<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderPriceRevision extends Model
{
    protected $table = 'order_price_revisions';

    /**
     * Riwayat harga hanya menyimpan created_at (lihat migration).
     */
    public const UPDATED_AT = null;

    protected $fillable = [
        'order_id',
        'changed_by_type',
        'changed_by_id',
        'previous_total',
        'new_total',
        'note',
    ];

    protected $casts = [
        'previous_total' => 'decimal:2',
        'new_total' => 'decimal:2',
        'created_at' => 'datetime',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'order_id');
    }
}
