<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\ProductCategory;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        $query = Product::published()->with(['images', 'category']);

        if ($q = trim((string) $request->get('q'))) {
            $query->where(function ($sub) use ($q) {
                $sub->where('name', 'like', "%{$q}%")
                    ->orWhere('short_description', 'like', "%{$q}%")
                    ->orWhere('tagline', 'like', "%{$q}%")
                    ->orWhere('sku', 'like', "%{$q}%");
            });
        }
        if ($categorySlug = $request->get('category')) {
            $query->whereHas('category', fn ($c) => $c->where('slug', $categorySlug));
        }
        if ($type = $request->get('type')) {
            $query->where('type', $type);
        }
        if ($request->get('pricing') === 'free') {
            $query->where('price_type', 'free');
        } elseif ($request->get('pricing') === 'paid') {
            $query->whereNotIn('price_type', ['free', 'custom', 'contact']);
        }

        $sort = $request->get('sort', 'featured');
        match ($sort) {
            'newest' => $query->orderByDesc('published_at')->orderByDesc('id'),
            'cheapest' => $query->orderByRaw('CASE WHEN price IS NULL THEN 1 ELSE 0 END')->orderBy('price'),
            'expensive' => $query->orderByDesc('price'),
            default => $query->orderByDesc('is_featured')->orderBy('sort_order')->orderByDesc('id'),
        };

        $products = $query->paginate(12)->withQueryString();
        $categories = ProductCategory::where('is_active', true)->withCount(['products' => fn ($q) => $q->published()])->orderBy('sort_order')->get();

        return view('products.index', [
            'products' => $products,
            'categories' => $categories,
            'title' => 'محصولات',
            'metaDescription' => 'فهرست محصولات نرم‌افزاری، دیجیتال و سخت‌افزاری Nexora',
        ]);
    }

    public function category(Request $request, ProductCategory $category)
    {
        abort_unless($category->is_active, 404);
        $request->merge(['category' => $category->slug]);

        $products = Product::published()->with(['images', 'category'])
            ->where('category_id', $category->id)
            ->orderByDesc('is_featured')->orderBy('sort_order')
            ->paginate(12)->withQueryString();
        $categories = ProductCategory::where('is_active', true)->withCount(['products' => fn ($q) => $q->published()])->orderBy('sort_order')->get();

        return view('products.index', [
            'products' => $products,
            'categories' => $categories,
            'currentCategory' => $category,
            'title' => $category->name,
            'metaDescription' => $category->description ?: $category->name,
        ]);
    }

    public function show(Product $product)
    {
        abort_unless($product->status === 'published' && $product->is_active && ($product->published_at === null || $product->published_at->isPast()), 404);

        $product->load(['images', 'plans' => fn ($q) => $q->where('is_active', true), 'variants' => fn ($q) => $q->where('is_active', true), 'category']);
        $faqs = $product->faqs()->published()->get();
        $versions = $product->versions()->where('is_deprecated', false)->get();
        $related = $product->related()->published()->with('images')->limit(4)->get();
        if ($related->isEmpty()) {
            $related = Product::published()->with('images')->where('category_id', $product->category_id)->whereKeyNot($product->id)->limit(4)->get();
        }
        $inWishlist = auth()->check() && auth()->user()->wishlist()->where('product_id', $product->id)->exists();

        return view('products.show', [
            'product' => $product,
            'faqs' => $faqs,
            'versions' => $versions,
            'related' => $related,
            'inWishlist' => $inWishlist,
            'title' => $product->meta_title ?: $product->name,
            'metaDescription' => $product->meta_description ?: $product->short_description,
            'ogImage' => $product->og_image ? asset('storage/'.$product->og_image) : $product->image_url,
        ]);
    }
}
