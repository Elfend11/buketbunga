<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ConversationMessage extends Model
{
    public const SENDER_CUSTOMER = 'customer';
    public const SENDER_OWNER = 'owner';
    public const SENDER_ASSISTANT = 'assistant';
    public const SENDER_SYSTEM = 'system';

    public const TYPE_TEXT = 'text';
    public const TYPE_MENU = 'menu';
    public const TYPE_PRODUCT_CARD = 'product_card';
    public const TYPE_ORDER_SUMMARY = 'order_summary';
    public const TYPE_IMAGE = 'image';
    public const TYPE_LOCATION = 'location';
    public const TYPE_STATUS_UPDATE = 'status_update';

    protected $table = 'conversation_messages';

    protected $fillable = [
        'conversation_id',
        'sender_type',
        'sender_id',
        'message_type',
        'body',
        'metadata',
        'attachment_path',
        'product_id',
        'order_id',
        'read_at',
    ];

    protected $casts = [
        'metadata' => 'array',
        'read_at' => 'datetime',
    ];

    public function conversation(): BelongsTo
    {
        return $this->belongsTo(Conversation::class, 'conversation_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'product_id');
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'order_id');
    }
}
