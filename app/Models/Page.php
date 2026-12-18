<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Cache;

class Page extends Model
{
    protected $fillable = [
        'title', 'slug', 'excerpt', 'content', 'template', 'status', 'published_at',
        'author_id', 'is_system', 'show_in_sitemap', 'meta_title', 'meta_description', 'og_image',
    ];

    protected function casts(): array
    {
        return [
            'published_at' => 'datetime',
            'is_system' => 'boolean',
            'show_in_sitemap' => 'boolean',
        ];
    }

    public function sections(): HasMany
    {
        return $this->hasMany(PageSection::class)->orderBy('sort_order')->orderBy('id');
    }

    public function revisions(): HasMany
    {
        return $this->hasMany(PageRevision::class)->latest('id');
    }

    public function scopePublished($query)
    {
        return $query->where('status', 'published')
            ->where(fn ($q) => $q->whereNull('published_at')->orWhere('published_at', '<=', now()));
    }

    public function getUrlAttribute(): string
    {
        return match ($this->slug) {
            'home' => route('home'),
            'about' => route('about'),
            'services' => route('services'),
            'contact' => route('contact'),
            'faq' => route('faq'),
            default => route('pages.show', $this->slug),
        };
    }

    protected static function booted(): void
    {
        static::saved(function (Page $page) {
            Cache::forget('cms.page.home');
            Cache::forget('cms.page.'.$page->slug);
        });
        static::deleted(function (Page $page) {
            Cache::forget('cms.page.home');
            Cache::forget('cms.page.'.$page->slug);
        });
    }
}
