<?php

namespace App\Http\Controllers\Admin;

use App\Models\KbArticle;
use App\Models\KbCategory;
use App\Models\Product;
use Illuminate\Database\Eloquent\Model;

class KbArticleController extends SimpleCrudController
{
    public function __construct()
    {
        $this->model = KbArticle::class;
        $this->route = 'kb-articles';
        $this->title = 'مقالات پایگاه دانش';
        $this->permission = 'content.manage';
        $this->searchable = ['title', 'excerpt'];
        $this->with = ['category'];
        $this->columns = ['title' => 'عنوان', 'category.name' => 'دسته', 'is_published' => 'منتشرشده', 'views' => 'بازدید'];
        $this->fields = [
            'title' => ['label' => 'عنوان', 'type' => 'text', 'rules' => ['required', 'string', 'max:255']],
            'slug' => ['label' => 'نامک (اختیاری)', 'type' => 'text', 'rules' => ['nullable', 'string', 'max:191']],
            'category_id' => ['label' => 'دسته', 'type' => 'select', 'options' => KbCategory::orderBy('sort_order')->pluck('name', 'id')->all(), 'rules' => ['nullable', 'exists:kb_categories,id']],
            'product_id' => ['label' => 'محصول مرتبط', 'type' => 'select', 'options' => Product::orderBy('name')->pluck('name', 'id')->all(), 'rules' => ['nullable', 'exists:products,id']],
            'excerpt' => ['label' => 'خلاصه', 'type' => 'textarea', 'rows' => 2, 'rules' => ['nullable', 'string', 'max:500']],
            'content' => ['label' => 'محتوا', 'type' => 'richtext', 'rules' => ['required', 'string']],
            'sort_order' => ['label' => 'ترتیب', 'type' => 'number', 'rules' => ['nullable', 'integer', 'min:0']],
            'is_published' => ['label' => 'منتشر شود', 'type' => 'checkbox'],
        ];
    }

    protected function beforeSave(array $data, ?Model $item): array
    {
        if (empty($data['slug'])) {
            $data['slug'] = $this->uniqueSlug(KbArticle::class, $data['title'], $item?->id);
        }
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);

        return $data;
    }
}
