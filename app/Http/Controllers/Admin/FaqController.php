<?php

namespace App\Http\Controllers\Admin;

use App\Models\Faq;
use App\Models\FaqCategory;
use App\Models\Product;
use Illuminate\Database\Eloquent\Model;

class FaqController extends SimpleCrudController
{
    public function __construct()
    {
        $this->model = Faq::class;
        $this->route = 'faqs';
        $this->title = 'پرسش‌های متداول';
        $this->permission = 'content.manage';
        $this->searchable = ['question', 'answer'];
        $this->with = ['category', 'product'];
        $this->columns = ['question' => 'پرسش', 'category.name' => 'دسته', 'product.name' => 'محصول', 'sort_order' => 'ترتیب', 'is_published' => 'منتشرشده'];
        $this->fields = [
            'question' => ['label' => 'پرسش', 'type' => 'text', 'rules' => ['required', 'string', 'max:500']],
            'answer' => ['label' => 'پاسخ', 'type' => 'richtext', 'rules' => ['required', 'string']],
            'category_id' => ['label' => 'دسته', 'type' => 'select', 'options' => FaqCategory::orderBy('sort_order')->pluck('name', 'id')->all(), 'rules' => ['nullable', 'exists:faq_categories,id']],
            'product_id' => ['label' => 'محصول مرتبط (اختیاری)', 'type' => 'select', 'options' => Product::orderBy('name')->pluck('name', 'id')->all(), 'rules' => ['nullable', 'exists:products,id'], 'help' => 'پرسش‌های متصل به محصول در صفحه همان محصول نمایش داده می‌شوند.'],
            'sort_order' => ['label' => 'ترتیب', 'type' => 'number', 'rules' => ['nullable', 'integer', 'min:0']],
            'is_published' => ['label' => 'منتشر شود', 'type' => 'checkbox'],
        ];
        $this->fields['answer']['help'] = 'ویرایشگر متن غنی: تگ‌های متنی و لینک مجاز هستند.';
    }

    protected function beforeSave(array $data, ?Model $item): array
    {
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);

        return $data;
    }
}
