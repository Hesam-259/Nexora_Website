<?php

namespace App\Http\Controllers\Admin;

use App\Models\FaqCategory;
use Illuminate\Database\Eloquent\Model;

class FaqCategoryController extends SimpleCrudController
{
    public function __construct()
    {
        $this->model = FaqCategory::class;
        $this->route = 'faq-categories';
        $this->title = 'دسته‌بندی پرسش‌ها';
        $this->permission = 'content.manage';
        $this->searchable = ['name'];
        $this->columns = ['name' => 'نام', 'slug' => 'نامک', 'sort_order' => 'ترتیب', 'is_active' => 'فعال'];
        $this->fields = [
            'name' => ['label' => 'نام دسته', 'type' => 'text', 'rules' => ['required', 'string', 'max:150']],
            'slug' => ['label' => 'نامک (اختیاری)', 'type' => 'text', 'rules' => ['nullable', 'string', 'max:150']],
            'sort_order' => ['label' => 'ترتیب', 'type' => 'number', 'rules' => ['nullable', 'integer', 'min:0']],
            'is_active' => ['label' => 'فعال باشد', 'type' => 'checkbox'],
        ];
    }

    protected function beforeSave(array $data, ?Model $item): array
    {
        if (empty($data['slug'])) {
            $data['slug'] = $this->uniqueSlug(FaqCategory::class, $data['name'], $item?->id);
        }
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);

        return $data;
    }
}
