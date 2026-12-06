<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    public const TYPE_CATALOG = 'catalog';
    public const TYPE_CUSTOM = 'custom';

    public const STATUS_DRAFT = 'draft';
    public const STATUS_PENDING_OWNER = 'pending_owner_confirmation';
    public const STATUS_AWAITING_PAYMENT = 'awaiting_payment';
    public const STATUS_PROCESSING = 'processing';
    public const STATUS_CRAFTING = 'crafting';
    public const STATUS_READY = 'ready_for_delivery';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_CANCELLED = 'cancelled';

    public const STATUS_LABELS = [
        self::STATUS_DRAFT => 'Draft pesanan',
        self::STATUS_PENDING_OWNER => 'Menunggu konfirmasi owner',
        self::STATUS_AWAITING_PAYMENT => 'Menunggu pembayaran',
        self::STATUS_PROCESSING => 'Diproses',
        self::STATUS_CRAFTING => 'Sedang dibuat',
        self::STATUS_READY => 'Siap dikirim atau diambil',
        self::STATUS_COMPLETED => 'Selesai',
        self::STATUS_CANCELLED => 'Dibatalkan',
    ];

    protected $table = 'orders';

    protected $fillable = [
        'order_code',
        'user_id',
        'conversation_id',
        'order_type',
        'status',
        'subtotal_amount',
        'total_amount',
        'custom_details',
        'delivery_address',
        'delivery_map_url',
        'greeting_card_message',
        'customer_note',
        'owner_note',
        'customer_confirmed_at',
        'owner_confirmed_at',
    ];

    protected $casts = [
        'subtotal_amount' => 'decimal:2',
        'total_amount' => 'decimal:2',
        'custom_details' => 'array',
        'customer_confirmed_at' => 'datetime',
        'owner_confirmed_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function conversation(): BelongsTo
    {
        return $this->belongsTo(Conversation::class, 'conversation_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class, 'order_id');
    }

    public function statusHistories(): HasMany
    {
        return $this->hasMany(OrderStatusHistory::class, 'order_id')->orderBy('id');
    }

    public function statusLabel(): string
    {
        return self::STATUS_LABELS[$this->status] ?? $this->status;
    }

    public static function ownerManageableStatuses(): array
    {
        return [
            self::STATUS_PENDING_OWNER => self::STATUS_LABELS[self::STATUS_PENDING_OWNER],
            self::STATUS_AWAITING_PAYMENT => self::STATUS_LABELS[self::STATUS_AWAITING_PAYMENT],
            self::STATUS_PROCESSING => self::STATUS_LABELS[self::STATUS_PROCESSING],
            self::STATUS_CRAFTING => self::STATUS_LABELS[self::STATUS_CRAFTING],
            self::STATUS_READY => self::STATUS_LABELS[self::STATUS_READY],
            self::STATUS_COMPLETED => self::STATUS_LABELS[self::STATUS_COMPLETED],
            self::STATUS_CANCELLED => self::STATUS_LABELS[self::STATUS_CANCELLED],
        ];
    }
}
