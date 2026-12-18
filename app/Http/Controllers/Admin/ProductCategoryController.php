<?php

namespace App\Http\Controllers\Admin;

use App\Models\ProductCategory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class ProductCategoryController extends SimpleCrudController
{
    protected string $model = ProductCategory::class;

    protected string $route = 'categories';

    protected string $title = 'دسته‌بندی محصولات';

    protected string $permission = 'products.manage';

    protected array $searchable = ['name'];

    protected array $order = ['sort_order' => 'asc', 'id' => 'asc'];

    protected array $columns = ['name' => 'نام', 'slug' => 'نامک', 'products_count' => 'تعداد محصول', 'is_active' => 'وضعیت'];

    protected function fields(): array
    {
        return [];
    }

    protected function getFieldsProperty(): array
    {
        return [
            'name' => ['label' => 'نام دسته', 'type' => 'text', 'rules' => ['required', 'string', 'max:150']],
            'slug' => ['label' => 'نامک (اختیاری)', 'type' => 'text', 'rules' => ['nullable', 'string', 'max:150'], 'help' => 'اگر خالی بگذارید به‌صورت خودکار ساخته می‌شود.'],
            'description' => ['label' => 'توضیح کوتاه', 'type' => 'textarea', 'rows' => 2, 'rules' => ['nullable', 'string', 'max:500']],
            'icon' => ['label' => 'آیکون (نام)', 'type' => 'text', 'rules' => ['nullable', 'string', 'max:60']],
            'image' => ['label' => 'تصویر', 'type' => 'image', 'rules' => ['nullable']],
            'sort_order' => ['label' => 'ترتیب نمایش', 'type' => 'number', 'rules' => ['nullable', 'integer', 'min:0']],
            'is_active' => ['label' => 'فعال باشد', 'type' => 'checkbox'],
        ];
    }

    public function __construct()
    {
        $this->fields = $this->getFieldsProperty();
        $this->with = [];
    }

    protected function beforeSave(array $data, ?Model $item): array
    {
        if (empty($data['slug'])) {
            $data['slug'] = $this->uniqueSlug(ProductCategory::class, $data['name'], $item?->id);
        }
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);

        return $data;
    }

    public function index(Request $request)
    {
        $this->authorizePermission();
        $query = ProductCategory::query()->withCount('products');
        if ($q = trim((string) $request->get('q'))) {
            $query->where('name', 'like', "%{$q}%");
        }
        $items = $query->orderBy('sort_order')->orderBy('id')->paginate($this->perPage)->withQueryString();
        $items->getCollection()->transform(function ($item) {
            $item->setAttribute('products_count', fa_num($item->products_count));

            return $item;
        });

        return view('admin.simple.index', [
            'items' => $items, 'columns' => $this->columns, 'title' => $this->title,
            'route' => $this->route, 'searchable' => $this->searchable,
        ]);
    }
}
