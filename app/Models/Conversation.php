<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Conversation extends Model
{
    public const STATUS_BOT_ACTIVE = 'bot_active';
    public const STATUS_WAITING_OWNER = 'waiting_owner';
    public const STATUS_OWNER_ACTIVE = 'owner_active';
    public const STATUS_RESOLVED = 'resolved';

    public const STATUS_LABELS = [
        self::STATUS_BOT_ACTIVE => 'Asisten BLOOMÉ',
        self::STATUS_WAITING_OWNER => 'Menunggu balasan owner',
        self::STATUS_OWNER_ACTIVE => 'Terhubung dengan owner',
        self::STATUS_RESOLVED => 'Selesai',
    ];

    protected $table = 'conversations';

    protected $fillable = [
        'user_id',
        'admin_id',
        'subject',
        'status',
        'bot_state',
        'last_message_at',
        'last_message_preview',
        'customer_unread_count',
        'owner_unread_count',
    ];

    protected $casts = [
        'last_message_at' => 'datetime',
        'customer_unread_count' => 'integer',
        'owner_unread_count' => 'integer',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'admin_id');
    }

    public function messages(): HasMany
    {
        return $this->hasMany(ConversationMessage::class, 'conversation_id')->orderBy('id');
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class, 'conversation_id')->latest();
    }

    public function latestOrder(): HasOne
    {
        return $this->hasOne(Order::class, 'conversation_id')->latestOfMany();
    }

    public function statusLabel(): string
    {
        return self::STATUS_LABELS[$this->status] ?? $this->status;
    }
}
