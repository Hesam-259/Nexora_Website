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
}
