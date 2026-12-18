<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Cache;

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

    protected static function booted(): void
    {
        $forget = function (PageSection $section) {
            Cache::forget('cms.page.home');
            if ($section->page) {
                Cache::forget('cms.page.'.$section->page->slug);
            }
        };
        static::saved($forget);
        static::deleted($forget);
    }
}
