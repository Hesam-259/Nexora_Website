<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductVersion extends Model
{
    protected $fillable = [
        'product_id', 'version', 'channel', 'file_path', 'file_name', 'file_size', 'release_notes',
        'system_requirements', 'is_latest', 'is_deprecated', 'downloads_count', 'released_at', 'checksum_sha256',
    ];

    protected function casts(): array
    {
        return [
            'is_latest' => 'boolean',
            'is_deprecated' => 'boolean',
            'released_at' => 'datetime',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function getHasFileAttribute(): bool
    {
        return ! empty($this->file_path);
    }

    /** Downloadable publication rules: not deprecated, has a file path and is not future-dated. */
    public function scopeAvailable($query)
    {
        return $query->where('is_deprecated', false)
            ->whereNotNull('file_path')
            ->where('file_path', '!=', '')
            ->where(fn ($q) => $q->whereNull('released_at')->orWhere('released_at', '<=', now()));
    }

    /** Channel selection: stable requests only get stable releases; beta requests only beta. */
    public function scopeForChannel($query, string $channel)
    {
        return $query->where('channel', $channel === 'beta' ? 'beta' : 'stable');
    }

    public function isPublishedNow(): bool
    {
        return ! $this->is_deprecated
            && ! empty($this->file_path)
            && ($this->released_at === null || ! $this->released_at->isFuture());
    }
}
