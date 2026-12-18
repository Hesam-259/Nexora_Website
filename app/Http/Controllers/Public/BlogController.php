<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\BlogCategory;
use App\Models\BlogPost;
use App\Models\Tag;
use Illuminate\Http\Request;

class BlogController extends Controller
{
    public function index(Request $request)
    {
        $query = BlogPost::published()->with(['category', 'author'])->orderByDesc('published_at')->orderByDesc('id');
        if ($q = trim((string) $request->get('q'))) {
            $query->where(fn ($s) => $s->where('title', 'like', "%{$q}%")->orWhere('excerpt', 'like', "%{$q}%"));
        }
        $posts = $query->paginate(9)->withQueryString();
        $categories = BlogCategory::withCount(['posts' => fn ($q) => $q->published()])->orderBy('name')->get();

        return view('blog.index', [
            'posts' => $posts,
            'categories' => $categories,
            'title' => 'مجله Nexora',
            'metaDescription' => 'مقاله‌ها، آموزش‌ها و اخبار فناوری Nexora',
        ]);
    }

    public function category(BlogCategory $category)
    {
        $posts = BlogPost::published()->with(['category', 'author'])->where('category_id', $category->id)->orderByDesc('published_at')->paginate(9);
        $categories = BlogCategory::withCount(['posts' => fn ($q) => $q->published()])->get();

        return view('blog.index', [
            'posts' => $posts,
            'categories' => $categories,
            'currentCategory' => $category,
            'title' => $category->name,
            'metaDescription' => $category->description ?: $category->name,
        ]);
    }

    public function tag(Tag $tag)
    {
        $posts = $tag->posts()->published()->with(['category', 'author'])->orderByDesc('published_at')->paginate(9);
        $categories = BlogCategory::withCount(['posts' => fn ($q) => $q->published()])->get();

        return view('blog.index', [
            'posts' => $posts,
            'categories' => $categories,
            'title' => 'برچسب: '.$tag->name,
            'metaDescription' => 'مقاله‌های مرتبط با '.$tag->name,
        ]);
    }

    public function show(BlogPost $post)
    {
        abort_unless($post->status === 'published' && (! $post->published_at || $post->published_at->isPast()), 404);
        $post->load(['category', 'author', 'tags']);
        $post->increment('views');
        $related = BlogPost::published()->where('category_id', $post->category_id)->whereKeyNot($post->id)->latest('published_at')->limit(3)->get();

        return view('blog.show', [
            'post' => $post,
            'related' => $related,
            'title' => $post->meta_title ?: $post->title,
            'metaDescription' => $post->meta_description ?: $post->excerpt,
            'ogImage' => $post->cover_image ? asset('storage/'.$post->cover_image) : null,
        ]);
    }
}
