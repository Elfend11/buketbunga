<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Facades\Storage;

class Product extends Model
{
    protected $table = 'products';

    protected $fillable = [
        'category_id',
        'name',
        'slug',
        'price',
        'price_confirmed',
        'description',
        'image_path',
        'is_available',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'price_confirmed' => 'boolean',
        'is_available' => 'boolean',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'category_id');
    }

    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class, 'product_id')->orderBy('sort_order', 'asc');
    }

    public function personalizationOptions(): BelongsToMany
    {
        return $this->belongsToMany(
            PersonalizationOption::class,
            'product_personalization_options',
            'product_id',
            'option_id'
        )->withTimestamps();
    }

    public function addOns(): BelongsToMany
    {
        return $this->belongsToMany(
            AddOn::class,
            'product_add_ons',
            'product_id',
            'add_on_id'
        )->withTimestamps();
    }

    public function scopeAvailable($query)
    {
        return $query->where('is_available', true);
    }

    public function scopeVisibleInCatalog($query)
    {
        return $query->available()
            ->where('price_confirmed', true)
            ->whereHas('category', fn ($query) => $query->active());
    }

    public function getImageUrlAttribute(): ?string
    {
        return self::imageUrlForPath($this->image_path);
    }

    public static function imageUrlForPath(?string $path): ?string
    {
        if (!is_string($path) || trim($path) === '') {
            return null;
        }

        if (str_starts_with($path, 'demo/') || str_starts_with($path, 'bloome/')) {
            return asset('images/' . $path);
        }

        return Storage::disk('public')->url($path);
    }
}
