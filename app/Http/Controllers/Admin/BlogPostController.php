<?php

namespace App\Http\Controllers\Admin;

use App\Models\BlogCategory;
use App\Models\BlogPost;
use App\Models\Tag;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class BlogPostController extends SimpleCrudController
{
    private array $pendingTags = [];

    public function __construct()
    {
        $this->model = BlogPost::class;
        $this->route = 'blog-posts';
        $this->title = 'نوشته‌های وبلاگ';
        $this->permission = 'content.manage';
        $this->searchable = ['title', 'excerpt'];
        $this->with = ['category'];
        $this->columns = ['title' => 'عنوان', 'category.name' => 'دسته', 'status' => 'وضعیت', 'published_at' => 'تاریخ انتشار', 'views' => 'بازدید'];
        $this->fields = [
            'title' => ['label' => 'عنوان', 'type' => 'text', 'rules' => ['required', 'string', 'max:255']],
            'slug' => ['label' => 'نامک (اختیاری)', 'type' => 'text', 'rules' => ['nullable', 'string', 'max:191']],
            'excerpt' => ['label' => 'خلاصه', 'type' => 'textarea', 'rows' => 2, 'rules' => ['nullable', 'string', 'max:500']],
            'content' => ['label' => 'متن مقاله', 'type' => 'richtext', 'rules' => ['required', 'string']],
            'cover_image' => ['label' => 'تصویر کاور', 'type' => 'image', 'rules' => ['nullable']],
            'category_id' => ['label' => 'دسته', 'type' => 'select', 'options' => BlogCategory::orderBy('name')->pluck('name', 'id')->all(), 'rules' => ['nullable', 'exists:blog_categories,id']],
            'tags' => ['label' => 'برچسب‌ها', 'type' => 'text', 'rules' => ['nullable', 'string', 'max:500'], 'help' => 'برچسب‌ها را با ویرگول جدا کنید.', 'placeholder' => 'هوش مصنوعی، آموزش، نرم‌افزار'],
            'status' => ['label' => 'وضعیت', 'type' => 'select', 'nullable' => false, 'options' => ['draft' => 'پیش‌نویس', 'published' => 'منتشرشده', 'scheduled' => 'زمان‌بندی‌شده'], 'rules' => ['required', 'in:draft,published,scheduled']],
            'published_at' => ['label' => 'تاریخ انتشار', 'type' => 'datetime', 'rules' => ['nullable', 'date']],
            'meta_title' => ['label' => 'عنوان سئو', 'type' => 'text', 'rules' => ['nullable', 'string', 'max:255']],
            'meta_description' => ['label' => 'توضیح متا', 'type' => 'textarea', 'rows' => 2, 'rules' => ['nullable', 'string', 'max:500']],
        ];
    }

    protected function beforeSave(array $data, ?Model $item): array
    {
        if (empty($data['slug'])) {
            $data['slug'] = $this->uniqueSlug(BlogPost::class, $data['title'], $item?->id);
        }
        if ($data['status'] === 'published' && empty($data['published_at'])) {
            $data['published_at'] = now();
        }
        $this->pendingTags = [];
        if (! empty($data['tags'])) {
            $this->pendingTags = array_values(array_filter(array_map('trim', preg_split('/[,،]/u', $data['tags']))));
        }
        unset($data['tags']);

        return $data;
    }

    protected function afterSave(Model $item, Request $request, array $data): void
    {
        if ($request->has('tags')) {
            $ids = [];
            foreach ($this->pendingTags as $name) {
                $tag = Tag::firstOrCreate(['name' => $name], ['slug' => $this->uniqueSlug(Tag::class, $name)]);
                $ids[] = $tag->id;
            }
            $item->tags()->sync($ids);
        }
    }

    public function create()
    {
        $this->authorizePermission();

        return view('admin.simple.form', ['item' => null, 'fields' => $this->fields, 'title' => 'افزودن '.$this->title, 'route' => $this->route, 'formTitle' => $this->title]);
    }

    public function edit(int $id)
    {
        $this->authorizePermission();
        $item = BlogPost::with('tags')->findOrFail($id);
        $item->setAttribute('tags', $item->tags->pluck('name')->implode('، '));

        return view('admin.simple.form', ['item' => $item, 'fields' => $this->fields, 'title' => 'ویرایش '.$this->title, 'route' => $this->route, 'formTitle' => $this->title]);
    }
}
