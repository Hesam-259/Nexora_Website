<?php

namespace App\Http\Controllers\Admin;

use App\Models\Testimonial;
use Illuminate\Database\Eloquent\Model;

class TestimonialController extends SimpleCrudController
{
    public function __construct()
    {
        $this->model = Testimonial::class;
        $this->route = 'testimonials';
        $this->title = 'نظرات مشتریان';
        $this->permission = 'content.manage';
        $this->searchable = ['name', 'company', 'content'];
        $this->columns = ['name' => 'نام', 'company' => 'مجموعه', 'rating' => 'امتیاز', 'is_published' => 'منتشرشده'];
        $this->fields = [
            'name' => ['label' => 'نام مشتری', 'type' => 'text', 'rules' => ['required', 'string', 'max:150']],
            'role' => ['label' => 'سمت', 'type' => 'text', 'rules' => ['nullable', 'string', 'max:150']],
            'company' => ['label' => 'شرکت / مجموعه', 'type' => 'text', 'rules' => ['nullable', 'string', 'max:150']],
            'content' => ['label' => 'متن نظر', 'type' => 'textarea', 'rows' => 4, 'rules' => ['required', 'string', 'max:2000']],
            'avatar' => ['label' => 'تصویر', 'type' => 'image', 'rules' => ['nullable']],
            'rating' => ['label' => 'امتیاز (۱ تا ۵)', 'type' => 'number', 'rules' => ['nullable', 'integer', 'min:1', 'max:5']],
            'is_published' => ['label' => 'منتشر شود', 'type' => 'checkbox'],
            'sort_order' => ['label' => 'ترتیب', 'type' => 'number', 'rules' => ['nullable', 'integer', 'min:0']],
        ];
    }

    protected function beforeSave(array $data, ?Model $item): array
    {
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);

        return $data;
    }
}
