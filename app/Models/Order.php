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
    public const STATUS_ACCEPTED = 'accepted';
    public const STATUS_REJECTED = 'rejected';
    public const STATUS_AWAITING_CUSTOMER_APPROVAL = 'awaiting_customer_approval';
    public const STATUS_AWAITING_PAYMENT = 'awaiting_payment';
    public const STATUS_PROCESSING = 'processing';
    public const STATUS_CRAFTING = 'crafting';
    public const STATUS_READY = 'ready_for_delivery';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_CANCELLED = 'cancelled';

    public const STATUS_LABELS = [
        self::STATUS_DRAFT => 'Draft pesanan',
        self::STATUS_PENDING_OWNER => 'Menunggu konfirmasi owner',
        self::STATUS_ACCEPTED => 'Diterima',
        self::STATUS_REJECTED => 'Ditolak',
        self::STATUS_AWAITING_CUSTOMER_APPROVAL => 'Menunggu persetujuan customer',
        self::STATUS_AWAITING_PAYMENT => 'Menunggu pembayaran',
        self::STATUS_PROCESSING => 'Diproses',
        self::STATUS_CRAFTING => 'Sedang Dibuat',
        self::STATUS_READY => 'Siap dikirim atau diambil',
        self::STATUS_COMPLETED => 'Selesai',
        self::STATUS_CANCELLED => 'Dibatalkan',
    ];

    /**
     * Status yang dihitung sebagai pesanan penjualan aktual.
     *
     * Draft, pesanan yang masih menunggu keputusan owner, dan negosiasi
     * penawaran belum dihitung. Pesanan diterima, diproses, sedang dibuat,
     * siap, dan selesai dihitung. Pesanan ditolak atau dibatalkan tidak
     * pernah dihitung sebagai penjualan.
     */
    public const SALE_STATUSES = [
        self::STATUS_ACCEPTED,
        self::STATUS_AWAITING_PAYMENT,
        self::STATUS_PROCESSING,
        self::STATUS_CRAFTING,
        self::STATUS_READY,
        self::STATUS_COMPLETED,
    ];

    public const CLOSED_STATUSES = [
        self::STATUS_REJECTED,
        self::STATUS_CANCELLED,
    ];

    public const UNASSIGNED_LOCATION_LABEL = 'Lokasi belum ditentukan';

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
        'quote_snapshot',
        'delivery_address',
        'delivery_city',
        'delivery_map_url',
        'greeting_card_message',
        'customer_note',
        'owner_note',
        'rejection_reason',
        'customer_confirmed_at',
        'owner_confirmed_at',
        'owner_accepted_at',
        'owner_rejected_at',
        'final_price_confirmed_at',
        'quote_sent_at',
        'quote_accepted_at',
        'quote_revision_requested_at',
    ];

    protected $casts = [
        'subtotal_amount' => 'decimal:2',
        'total_amount' => 'decimal:2',
        'custom_details' => 'array',
        'quote_snapshot' => 'array',
        'customer_confirmed_at' => 'datetime',
        'owner_confirmed_at' => 'datetime',
        'owner_accepted_at' => 'datetime',
        'owner_rejected_at' => 'datetime',
        'final_price_confirmed_at' => 'datetime',
        'quote_sent_at' => 'datetime',
        'quote_accepted_at' => 'datetime',
        'quote_revision_requested_at' => 'datetime',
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

    public function priceRevisions(): HasMany
    {
        return $this->hasMany(OrderPriceRevision::class, 'order_id')->orderByDesc('id');
    }

    public function statusLabel(): string
    {
        return self::STATUS_LABELS[$this->status] ?? $this->status;
    }

    public function locationLabel(): string
    {
        $city = trim((string) $this->delivery_city);

        return $city !== '' ? $city : self::UNASSIGNED_LOCATION_LABEL;
    }

    public function hasOwnerDecision(): bool
    {
        return $this->owner_accepted_at !== null || $this->owner_rejected_at !== null;
    }

    public function isRejected(): bool
    {
        return $this->status === self::STATUS_REJECTED;
    }

    public function isClosed(): bool
    {
        return in_array($this->status, self::CLOSED_STATUSES, true);
    }

    public function scopeSales($query)
    {
        return $query->whereIn('status', self::SALE_STATUSES);
    }

    public function priceStatusLabel(): string
    {
        if ($this->quote_accepted_at) {
            return 'Harga final disetujui';
        }

        if ($this->status === self::STATUS_CANCELLED) {
            return $this->quote_sent_at ? 'Penawaran dibatalkan' : 'Penawaran tidak dibuat';
        }

        if ($this->status === self::STATUS_REJECTED) {
            return 'Pesanan ditolak owner';
        }

        if ($this->final_price_confirmed_at && !$this->quote_sent_at) {
            return 'Harga final disimpan, menunggu penawaran';
        }

        if ($this->quote_revision_requested_at && $this->status === self::STATUS_PENDING_OWNER) {
            return 'Perlu revisi owner';
        }

        if ($this->quote_sent_at) {
            return 'Menunggu persetujuan customer';
        }

        if ($this->isLegacyPriceConfirmed()) {
            return 'Harga tercatat pada pesanan lama';
        }

        return $this->order_type === self::TYPE_CUSTOM
            ? 'Menunggu konfirmasi owner'
            : 'Estimasi katalog';
    }

    public function isLegacyPriceConfirmed(): bool
    {
        return $this->owner_confirmed_at !== null && $this->quote_sent_at === null;
    }

    public function hasAcceptedQuote(): bool
    {
        return $this->quote_accepted_at !== null || $this->isLegacyPriceConfirmed();
    }

    public function quoteActionToken(): ?string
    {
        if (!$this->quote_sent_at) {
            return null;
        }

        $snapshotToken = data_get($this->quote_snapshot, 'quote_id');
        if (is_string($snapshotToken) && $snapshotToken !== '') {
            return $snapshotToken;
        }

        return hash('sha256', $this->id . '|' . $this->quote_sent_at->format('U.u'));
    }

    public function availableOwnerStatuses(): array
    {
        $allowedStatuses = match ($this->status) {
            self::STATUS_DRAFT, self::STATUS_PENDING_OWNER, self::STATUS_AWAITING_CUSTOMER_APPROVAL => [self::STATUS_CANCELLED],
            self::STATUS_ACCEPTED => [self::STATUS_ACCEPTED, self::STATUS_PROCESSING, self::STATUS_CRAFTING, self::STATUS_CANCELLED],
            self::STATUS_AWAITING_PAYMENT => [self::STATUS_AWAITING_PAYMENT, self::STATUS_PROCESSING, self::STATUS_CRAFTING, self::STATUS_CANCELLED],
            self::STATUS_PROCESSING => [self::STATUS_PROCESSING, self::STATUS_CRAFTING, self::STATUS_CANCELLED],
            self::STATUS_CRAFTING => [self::STATUS_CRAFTING, self::STATUS_READY, self::STATUS_CANCELLED],
            self::STATUS_READY => [self::STATUS_READY, self::STATUS_COMPLETED, self::STATUS_CANCELLED],
            self::STATUS_COMPLETED => [self::STATUS_COMPLETED],
            self::STATUS_CANCELLED => [self::STATUS_CANCELLED],
            self::STATUS_REJECTED => [self::STATUS_REJECTED],
            default => [],
        };

        return array_intersect_key(self::ownerManageableStatuses(), array_flip($allowedStatuses));
    }

    public static function ownerManageableStatuses(): array
    {
        return [
            self::STATUS_ACCEPTED => self::STATUS_LABELS[self::STATUS_ACCEPTED],
            self::STATUS_AWAITING_PAYMENT => self::STATUS_LABELS[self::STATUS_AWAITING_PAYMENT],
            self::STATUS_PROCESSING => self::STATUS_LABELS[self::STATUS_PROCESSING],
            self::STATUS_CRAFTING => self::STATUS_LABELS[self::STATUS_CRAFTING],
            self::STATUS_READY => self::STATUS_LABELS[self::STATUS_READY],
            self::STATUS_COMPLETED => self::STATUS_LABELS[self::STATUS_COMPLETED],
            self::STATUS_CANCELLED => self::STATUS_LABELS[self::STATUS_CANCELLED],
        ];
    }
}
