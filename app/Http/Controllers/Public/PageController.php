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
        // Public pages must be genuinely published and due. Draft/scheduled pages are only
        // visible through the protected admin preview route (admin.pages.preview).
        $isPublic = $page->status === 'published' && ($page->published_at === null || $page->published_at->isPast());
        abort_unless($isPublic, 404);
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
