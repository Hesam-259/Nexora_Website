<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\BlogPost;
use App\Models\KbArticle;
use App\Models\Page;
use App\Models\Product;
use App\Models\ProductCategory;

class SitemapController extends Controller
{
    public function __invoke()
    {
        $urls = [
            ['loc' => route('home'), 'priority' => '1.0', 'changefreq' => 'daily'],
            ['loc' => route('products.index'), 'priority' => '0.9', 'changefreq' => 'daily'],
            ['loc' => route('about'), 'priority' => '0.6', 'changefreq' => 'monthly'],
            ['loc' => route('services'), 'priority' => '0.7', 'changefreq' => 'monthly'],
            ['loc' => route('contact'), 'priority' => '0.6', 'changefreq' => 'monthly'],
            ['loc' => route('faq'), 'priority' => '0.6', 'changefreq' => 'monthly'],
            ['loc' => route('blog.index'), 'priority' => '0.7', 'changefreq' => 'weekly'],
            ['loc' => route('support.index'), 'priority' => '0.7', 'changefreq' => 'weekly'],
            ['loc' => route('feedback.create'), 'priority' => '0.5', 'changefreq' => 'monthly'],
            ['loc' => route('service-requests.create'), 'priority' => '0.6', 'changefreq' => 'monthly'],
        ];

        foreach (ProductCategory::where('is_active', true)->get() as $cat) {
            $urls[] = ['loc' => route('products.category', $cat), 'priority' => '0.7', 'changefreq' => 'weekly'];
        }
        foreach (Product::published()->get() as $p) {
            $urls[] = ['loc' => route('products.show', $p), 'priority' => '0.8', 'changefreq' => 'weekly', 'lastmod' => $p->updated_at?->toAtomString()];
        }
        foreach (BlogPost::published()->get() as $post) {
            $urls[] = ['loc' => route('blog.show', $post), 'priority' => '0.6', 'changefreq' => 'monthly', 'lastmod' => $post->updated_at?->toAtomString()];
        }
        foreach (Page::published()->where('show_in_sitemap', true)->whereNotIn('slug', ['home', 'contact', 'faq'])->get() as $page) {
            $urls[] = ['loc' => $page->url, 'priority' => '0.5', 'changefreq' => 'monthly', 'lastmod' => $page->updated_at?->toAtomString()];
        }
        foreach (KbArticle::published()->get() as $article) {
            $urls[] = ['loc' => route('support.article', $article), 'priority' => '0.5', 'changefreq' => 'monthly'];
        }

        return response()->view('sitemap', compact('urls'))->header('Content-Type', 'application/xml; charset=UTF-8');
    }

    public function robots()
    {
        $lines = [
            'User-agent: *',
            'Allow: /',
            'Disallow: /admin',
            'Disallow: /dashboard',
            'Disallow: /checkout',
            'Disallow: /cart',
            'Disallow: /api/',
            'Sitemap: '.route('sitemap'),
        ];

        return response(implode("\n", $lines)."\n", 200)->header('Content-Type', 'text/plain; charset=UTF-8');
    }
}
