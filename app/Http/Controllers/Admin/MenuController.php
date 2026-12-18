<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Menu;
use App\Models\MenuItem;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

class MenuController extends Controller
{
    public function index()
    {
        abort_unless(auth()->user()->hasPermission('content.manage'), 403);
        $menus = Menu::withCount('items')->orderBy('id')->get();

        return view('admin.menus.index', compact('menus') + ['title' => 'منوها']);
    }

    public function edit(Menu $menu)
    {
        abort_unless(auth()->user()->hasPermission('content.manage'), 403);
        $items = $menu->items()->with('children')->whereNull('parent_id')->get();
        $allItems = $menu->items()->with('children')->get();
        $routeOptions = collect(['home', 'products.index', 'about', 'services', 'contact', 'faq', 'blog.index', 'support.index', 'feedback.create', 'service-requests.create', 'track.index'])
            ->filter(fn ($name) => Route::has($name))->mapWithKeys(fn ($name) => [$name => 'مسیر داخلی: '.$name.' ('.$name.')'])->all();
        $routeOptions = ['' => '— آدرس دلخواه —'] + $routeOptions;

        return view('admin.menus.edit', compact('menu', 'items', 'allItems', 'routeOptions') + ['title' => 'ویرایش منو: '.$menu->name]);
    }

    public function update(Request $request, Menu $menu)
    {
        abort_unless(auth()->user()->hasPermission('content.manage'), 403);
        $data = $request->validate(['name' => ['required', 'string', 'max:120']]);
        $menu->update($data);
        AuditLogger::log('menu.update', 'ویرایش منو '.$menu->name, $menu);

        return back()->with('success', 'منو به‌روزرسانی شد.');
    }

    public function storeItem(Request $request, Menu $menu)
    {
        abort_unless(auth()->user()->hasPermission('content.manage'), 403);
        $data = $this->validateItem($request, $menu);
        $item = $menu->items()->create($data);
        AuditLogger::log('menu.item.create', 'افزودن آیتم منو '.$item->title, $item);

        return back()->with('success', 'آیتم منو اضافه شد.');
    }

    public function updateItem(Request $request, Menu $menu, MenuItem $item)
    {
        abort_unless(auth()->user()->hasPermission('content.manage'), 403);
        abort_unless($item->menu_id === $menu->id, 404);
        $data = $this->validateItem($request, $menu, $item->id);
        $item->update($data);
        AuditLogger::log('menu.item.update', 'ویرایش آیتم منو '.$item->title, $item);

        return back()->with('success', 'آیتم منو به‌روزرسانی شد.');
    }

    public function deleteItem(Menu $menu, MenuItem $item)
    {
        abort_unless(auth()->user()->hasPermission('content.manage'), 403);
        abort_unless($item->menu_id === $menu->id, 404);
        $title = $item->title;
        $item->delete();
        AuditLogger::log('menu.item.delete', 'حذف آیتم منو '.$title);

        return back()->with('success', 'آیتم منو حذف شد.');
    }

    private function validateItem(Request $request, Menu $menu, ?int $ignoreId = null): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'route_name' => ['nullable', 'string', 'max:120'],
            'url' => ['nullable', 'string', 'max:500'],
            'parent_id' => ['nullable', 'integer'],
            'target' => ['required', 'in:_self,_blank'],
            'icon' => ['nullable', 'string', 'max:60'],
            'is_visible' => ['nullable', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ], [], ['title' => 'عنوان', 'target' => 'نحوه باز شدن']);
        if (! empty($data['parent_id'])) {
            $parent = MenuItem::where('menu_id', $menu->id)->whereNull('parent_id')->find($data['parent_id']);
            if (! $parent) {
                $data['parent_id'] = null;
            }
        }
        if (! empty($data['route_name']) && ! Route::has($data['route_name'])) {
            $data['route_name'] = null;
        }
        $data['url'] = $data['url'] ?? null;
        $data['route_name'] = $data['route_name'] ?? null;
        $data['parent_id'] = $data['parent_id'] ?? null;
        $data['is_visible'] = $request->boolean('is_visible', true);
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);

        return $data;
    }
}
