<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Faq;
use App\Models\FaqCategory;
use App\Models\Page;

class FaqController extends Controller
{
    public function index()
    {
        $categories = FaqCategory::where('is_active', true)->orderBy('sort_order')->with(['faqs' => fn ($q) => $q->published()->whereNull('product_id')])->get();
        $uncategorized = Faq::published()->whereNull('product_id')->whereNull('category_id')->orderBy('sort_order')->get();
        $page = Page::published()->where('slug', 'faq')->first();

        return view('pages.faq', [
            'categories' => $categories,
            'uncategorized' => $uncategorized,
            'page' => $page,
            'title' => $page?->meta_title ?: 'پرسش‌های متداول',
            'metaDescription' => $page?->meta_description ?: 'پاسخ پرسش‌های رایج درباره محصولات و خدمات Nexora',
        ]);
    }
}
