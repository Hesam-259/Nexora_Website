<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Faq;
use App\Models\KbArticle;
use App\Models\KbCategory;
use Illuminate\Http\Request;

class SupportController extends Controller
{
    public function index(Request $request)
    {
        $categories = KbCategory::orderBy('sort_order')->with(['articles' => fn ($q) => $q->published()])->get();
        $faqs = Faq::published()->whereNull('product_id')->orderBy('sort_order')->limit(8)->get();
        $results = collect();
        if ($q = trim((string) $request->get('q'))) {
            $results = KbArticle::published()->with('category')->where(fn ($s) => $s->where('title', 'like', "%{$q}%")->orWhere('excerpt', 'like', "%{$q}%")->orWhere('content', 'like', "%{$q}%"))->limit(20)->get();
        }

        return view('support.index', [
            'categories' => $categories,
            'faqs' => $faqs,
            'results' => $results,
            'q' => $q ?? '',
            'title' => 'مرکز پشتیبانی Nexora',
            'metaDescription' => 'پایگاه دانش، راهنمای نصب و پرسش‌های متداول Nexora',
        ]);
    }

    public function article(KbArticle $article)
    {
        abort_unless($article->is_published, 404);
        $article->load(['category', 'product']);
        $article->increment('views');
        $related = KbArticle::published()->where('category_id', $article->category_id)->whereKeyNot($article->id)->limit(6)->get();

        return view('support.article', [
            'article' => $article,
            'related' => $related,
            'title' => $article->title,
            'metaDescription' => $article->excerpt ?: $article->title,
        ]);
    }
}
