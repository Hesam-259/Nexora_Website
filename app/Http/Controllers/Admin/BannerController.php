<?php

namespace App\Http\Controllers\Admin;

use App\Models\Banner;
use Illuminate\Database\Eloquent\Model;

class BannerController extends SimpleCrudController
{
    public function __construct()
    {
        $this->model = Banner::class;
        $this->route = 'banners';
        $this->title = 'بنرها و نوار اعلان';
        $this->permission = 'content.manage';
        $this->searchable = ['title', 'subtitle'];
        $this->columns = ['title' => 'عنوان', 'position' => 'موقعیت', 'is_active' => 'فعال', 'starts_at' => 'شروع', 'ends_at' => 'پایان'];
        $this->fields = [
            'title' => ['label' => 'عنوان', 'type' => 'text', 'rules' => ['required', 'string', 'max:255']],
            'subtitle' => ['label' => 'زیرعنوان', 'type' => 'textarea', 'rows' => 2, 'rules' => ['nullable', 'string', 'max:500']],
            'image' => ['label' => 'تصویر', 'type' => 'image', 'rules' => ['nullable']],
            'link' => ['label' => 'لینک', 'type' => 'text', 'rules' => ['nullable', 'string', 'max:500'], 'placeholder' => '/products'],
            'button_text' => ['label' => 'متن دکمه', 'type' => 'text', 'rules' => ['nullable', 'string', 'max:100']],
            'position' => ['label' => 'موقعیت نمایش', 'type' => 'select', 'nullable' => false, 'options' => ['announcement' => 'نوار اعلان بالای سایت', 'hero' => 'بخش اصلی صفحه اصلی', 'home_mid' => 'میانه صفحه اصلی'], 'rules' => ['required', 'in:announcement,hero,home_mid']],
            'is_active' => ['label' => 'فعال باشد', 'type' => 'checkbox'],
            'starts_at' => ['label' => 'تاریخ شروع (اختیاری)', 'type' => 'datetime', 'rules' => ['nullable', 'date']],
            'ends_at' => ['label' => 'تاریخ پایان (اختیاری)', 'type' => 'datetime', 'rules' => ['nullable', 'date', 'after_or_equal:starts_at']],
            'sort_order' => ['label' => 'ترتیب', 'type' => 'number', 'rules' => ['nullable', 'integer', 'min:0']],
        ];
    }

    protected function beforeSave(array $data, ?Model $item): array
    {
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);

        return $data;
    }
}
