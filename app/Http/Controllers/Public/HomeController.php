<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Page;
use App\Models\Product;
use Illuminate\Support\Facades\Cache;

class HomeController extends Controller
{
    public function __invoke()
    {
        $page = Cache::remember('cms.page.home', 120, function () {
            return Page::with(['sections' => fn ($q) => $q->where('is_visible', true)])->published()->where('slug', 'home')->first();
        });

        if (! $page) {
            $featured = Product::published()->featured()->with('images', 'category')->orderBy('sort_order')->limit(6)->get();

            return view('home-fallback', compact('featured'));
        }

        $title = $page->meta_title ?: $page->title;
        $metaDescription = $page->meta_description ?: $page->excerpt;

        return view('pages.home', compact('page', 'title', 'metaDescription'));
    }
}
