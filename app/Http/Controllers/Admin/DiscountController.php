<?php

namespace App\Http\Controllers\Admin;

use App\Models\Discount;
use Illuminate\Database\Eloquent\Model;

class DiscountController extends SimpleCrudController
{
    public function __construct()
    {
        $this->model = Discount::class;
        $this->route = 'discounts';
        $this->title = 'کدهای تخفیف';
        $this->permission = 'discounts.manage';
        $this->searchable = ['code', 'description'];
        $this->columns = ['code' => 'کد', 'type' => 'نوع', 'value' => 'مقدار', 'used_count' => 'استفاده‌شده', 'max_uses' => 'سقف', 'is_active' => 'فعال'];
        $this->fields = [
            'code' => ['label' => 'کد تخفیف', 'type' => 'text', 'rules' => ['required', 'string', 'max:60', 'alpha_dash'], 'placeholder' => 'NEXORA10'],
            'type' => ['label' => 'نوع تخفیف', 'type' => 'select', 'nullable' => false, 'options' => ['percent' => 'درصدی', 'fixed' => 'مبلغ ثابت (تومان)'], 'rules' => ['required', 'in:percent,fixed']],
            'value' => ['label' => 'مقدار', 'type' => 'number', 'rules' => ['required', 'integer', 'min:1'], 'help' => 'برای درصدی عدد ۱ تا ۱۰۰ و برای ثابت مبلغ به تومان.'],
            'min_order_total' => ['label' => 'حداقل مبلغ سفارش (تومان)', 'type' => 'number', 'rules' => ['nullable', 'integer', 'min:0']],
            'max_uses' => ['label' => 'حداکثر تعداد استفاده', 'type' => 'number', 'rules' => ['nullable', 'integer', 'min:1']],
            'starts_at' => ['label' => 'شروع', 'type' => 'datetime', 'rules' => ['nullable', 'date']],
            'expires_at' => ['label' => 'پایان', 'type' => 'datetime', 'rules' => ['nullable', 'date', 'after_or_equal:starts_at']],
            'is_active' => ['label' => 'فعال باشد', 'type' => 'checkbox'],
            'description' => ['label' => 'توضیح', 'type' => 'text', 'rules' => ['nullable', 'string', 'max:255']],
        ];
    }

    protected function beforeSave(array $data, ?Model $item): array
    {
        $data['code'] = strtoupper($data['code']);
        if ($data['type'] === 'percent' && $data['value'] > 100) {
            $data['value'] = 100;
        }

        return $data;
    }
}
