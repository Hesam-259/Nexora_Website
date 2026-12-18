<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PageSection extends Model
{
    protected $fillable = ['page_id', 'type', 'name', 'content', 'settings', 'sort_order', 'is_visible'];

    protected function casts(): array
    {
        return ['content' => 'array', 'settings' => 'array', 'is_visible' => 'boolean'];
    }

    public function page(): BelongsTo
    {
        return $this->belongsTo(Page::class);
    }

    public function getDataAttribute(): array
    {
        return array_merge($this->settings ?? [], $this->content ?? []);
    }
}
