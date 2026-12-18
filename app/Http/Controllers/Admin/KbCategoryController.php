<?php

namespace App\Http\Controllers\Admin;

use App\Models\KbCategory;
use Illuminate\Database\Eloquent\Model;

class KbCategoryController extends SimpleCrudController
{
    public function __construct()
    {
        $this->model = KbCategory::class;
        $this->route = 'kb-categories';
        $this->title = 'دسته‌بندی پایگاه دانش';
        $this->permission = 'content.manage';
        $this->searchable = ['name'];
        $this->columns = ['name' => 'نام', 'slug' => 'نامک', 'sort_order' => 'ترتیب'];
        $this->fields = [
            'name' => ['label' => 'نام', 'type' => 'text', 'rules' => ['required', 'string', 'max:150']],
            'slug' => ['label' => 'نامک (اختیاری)', 'type' => 'text', 'rules' => ['nullable', 'string', 'max:150']],
            'icon' => ['label' => 'آیکون', 'type' => 'text', 'rules' => ['nullable', 'string', 'max:60']],
            'sort_order' => ['label' => 'ترتیب', 'type' => 'number', 'rules' => ['nullable', 'integer', 'min:0']],
        ];
    }

    protected function beforeSave(array $data, ?Model $item): array
    {
        if (empty($data['slug'])) {
            $data['slug'] = $this->uniqueSlug(KbCategory::class, $data['name'], $item?->id);
        }
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);

        return $data;
    }
}
