<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Page;

class PageController extends Controller
{
    public function about()
    {
        return $this->renderSlug('about', 'درباره Nexora');
    }

    public function services()
    {
        return $this->renderSlug('services', 'خدمات Nexora');
    }

    public function show(Page $page)
    {
        abort_unless(in_array($page->status, ['published', 'scheduled']) || auth()->user()?->hasPermission('content.manage'), 404);
        if ($page->status === 'scheduled' && $page->published_at && $page->published_at->isFuture() && ! auth()->user()?->hasPermission('content.manage')) {
            abort(404);
        }
        if (in_array($page->slug, ['home', 'about', 'services', 'contact', 'faq'])) {
            return redirect($page->url);
        }

        return view('pages.show', [
            'page' => $page->load('sections'),
            'title' => $page->meta_title ?: $page->title,
            'metaDescription' => $page->meta_description ?: $page->excerpt,
            'ogImage' => $page->og_image ? asset('storage/'.$page->og_image) : null,
        ]);
    }

    protected function renderSlug(string $slug, string $fallbackTitle)
    {
        $page = Page::with(['sections' => fn ($q) => $q->where('is_visible', true)])->published()->where('slug', $slug)->first();
        if (! $page) {
            return response()->view('pages.empty', ['fallbackTitle' => $fallbackTitle], 200);
        }

        return view('pages.show', [
            'page' => $page,
            'title' => $page->meta_title ?: $page->title,
            'metaDescription' => $page->meta_description ?: $page->excerpt,
            'ogImage' => $page->og_image ? asset('storage/'.$page->og_image) : null,
        ]);
    }
}
