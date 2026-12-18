<?php

namespace App\Http\Controllers\Admin;

use App\Models\BlogCategory;

class BlogCategoryController extends SimpleCrudController
{
    public function __construct()
    {
        $this->model = BlogCategory::class;
        $this->route = 'blog-categories';
        $this->title = 'دسته‌بندی وبلاگ';
        $this->permission = 'content.manage';
        $this->searchable = ['name'];
        $this->columns = ['name' => 'نام', 'slug' => 'نامک'];
        $this->fields = [
            'name' => ['label' => 'نام', 'type' => 'text', 'rules' => ['required', 'string', 'max:150']],
            'slug' => ['label' => 'نامک (اختیاری)', 'type' => 'text', 'rules' => ['nullable', 'string', 'max:150']],
            'description' => ['label' => 'توضیح', 'type' => 'textarea', 'rows' => 2, 'rules' => ['nullable', 'string', 'max:500']],
        ];
    }

    protected function beforeSave(array $data, ?\Illuminate\Database\Eloquent\Model $item): array
    {
        if (empty($data['slug'])) {
            $data['slug'] = $this->uniqueSlug(BlogCategory::class, $data['name'], $item?->id);
        }

        return $data;
    }
}
