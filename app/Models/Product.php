<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'category_id', 'name', 'slug', 'sku', 'type', 'tagline', 'short_description', 'description',
        'features', 'specs', 'compatibility', 'requirements', 'docs', 'price_type', 'price',
        'compare_at_price', 'billing_interval', 'is_featured', 'is_active', 'status', 'track_stock',
        'stock_quantity', 'low_stock_threshold', 'weight', 'barcode', 'warranty_months', 'video_url',
        'meta_title', 'meta_description', 'og_image', 'sort_order', 'published_at',
        'fulfillment_requires_shipping', 'is_returnable',
    ];

    protected function casts(): array
    {
        return [
            'features' => 'array',
            'specs' => 'array',
            'compatibility' => 'array',
            'is_featured' => 'boolean',
            'is_active' => 'boolean',
            'track_stock' => 'boolean',
            'fulfillment_requires_shipping' => 'boolean',
            'is_returnable' => 'boolean',
            'published_at' => 'datetime',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(ProductCategory::class, 'category_id');
    }

    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)->orderBy('sort_order')->orderBy('id');
    }

    public function plans(): HasMany
    {
        return $this->hasMany(ProductPlan::class)->orderBy('sort_order')->orderBy('id');
    }

    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class);
    }

    public function versions(): HasMany
    {
        return $this->hasMany(ProductVersion::class)->orderByDesc('released_at')->orderByDesc('id');
    }

    public function faqs(): HasMany
    {
        return $this->hasMany(Faq::class)->orderBy('sort_order');
    }

    public function related(): BelongsToMany
    {
        return $this->belongsToMany(Product::class, 'product_related', 'product_id', 'related_product_id');
    }

    public function licenses(): HasMany
    {
        return $this->hasMany(License::class);
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', 'published')->where('is_active', true)->whereNull('deleted_at')
            ->where(fn ($q) => $q->whereNull('published_at')->orWhere('published_at', '<=', now()));
    }

    public function scopeFeatured(Builder $query): Builder
    {
        return $query->where('is_featured', true);
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function getImageUrlAttribute(): string
    {
        $first = $this->relationLoaded('images') ? $this->images->first() : $this->images()->first();

        return $first ? asset('storage/'.$first->path) : asset('images/product-placeholder.svg');
    }

    public function getTypeLabelAttribute(): string
    {
        return config('nexora.product_types.'.$this->type, $this->type);
    }

    public function getPriceTypeLabelAttribute(): string
    {
        return config('nexora.price_types.'.$this->price_type, $this->price_type);
    }

    public function getRequiresShippingAttribute(): bool
    {
        // An explicit product-level decision wins. Bundles are not forced to be physical:
        // a bundle is physical only when an administrator marks it so.
        if ($this->fulfillment_requires_shipping !== null) {
            return (bool) $this->fulfillment_requires_shipping;
        }

        return in_array($this->type, ['hardware', 'hybrid'], true);
    }

    public function getIsPurchasableAttribute(): bool
    {
        return in_array($this->price_type, ['one_time', 'lifetime', 'subscription', 'free']) && ! in_array($this->type, ['service', 'custom']);
    }

    public function getInStockAttribute(): bool
    {
        if (! $this->track_stock) {
            return true;
        }

        return (int) $this->stock_quantity > 0;
    }

    public function getPriceLabelAttribute(): string
    {
        if ($this->price_type === 'free') {
            return 'رایگان';
        }

        if (in_array($this->price_type, ['custom', 'contact']) || $this->price === null) {
            return 'استعلام قیمت';
        }

        $label = toman($this->price);

        if ($this->price_type === 'subscription' && $this->billing_interval) {
            $label .= ' / '.config('nexora.billing_intervals.'.$this->billing_interval.'.title', '');
        }

        return $label;
    }
}
