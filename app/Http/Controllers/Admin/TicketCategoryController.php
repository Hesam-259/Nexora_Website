<?php

namespace App\Http\Controllers\Admin;

use App\Models\TicketCategory;
use Illuminate\Database\Eloquent\Model;

class TicketCategoryController extends SimpleCrudController
{
    public function __construct()
    {
        $this->model = TicketCategory::class;
        $this->route = 'ticket-categories';
        $this->title = 'دسته‌بندی تیکت‌ها';
        $this->permission = 'tickets.manage';
        $this->searchable = ['name'];
        $this->columns = ['name' => 'نام', 'slug' => 'نامک', 'sort_order' => 'ترتیب'];
        $this->fields = [
            'name' => ['label' => 'نام دسته', 'type' => 'text', 'rules' => ['required', 'string', 'max:150']],
            'slug' => ['label' => 'نامک (اختیاری)', 'type' => 'text', 'rules' => ['nullable', 'string', 'max:150']],
            'sort_order' => ['label' => 'ترتیب', 'type' => 'number', 'rules' => ['nullable', 'integer', 'min:0']],
        ];
    }

    protected function beforeSave(array $data, ?Model $item): array
    {
        if (empty($data['slug'])) {
            $data['slug'] = $this->uniqueSlug(TicketCategory::class, $data['name'], $item?->id);
        }
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);

        return $data;
    }
}
