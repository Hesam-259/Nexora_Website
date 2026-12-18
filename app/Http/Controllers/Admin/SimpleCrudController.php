<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AuditLogger;
use App\Services\HtmlSanitizer;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Shared CRUD engine for straightforward admin-managed content models.
 * Subclasses define $model, $route, $title, $fields and $columns.
 */
abstract class SimpleCrudController extends Controller
{
    protected string $model;
    protected string $route;
    protected string $title;
    protected array $fields = [];
    protected array $columns = [];
    protected array $searchable = [];
    protected array $with = [];
    protected array $order = ['id' => 'desc'];
    protected int $perPage = 15;
    protected string $permission = 'content.manage';

    public function index(Request $request)
    {
        $this->authorizePermission();
        $query = ($this->model)::query()->with($this->with);
        if ($q = trim((string) $request->get('q'))) {
            $query->where(function ($sub) use ($q) {
                foreach ($this->searchable as $i => $col) {
                    $method = $i === 0 ? 'where' : 'orWhere';
                    $sub->{$method}($col, 'like', "%{$q}%");
                }
            });
        }
        foreach ($this->order as $col => $dir) {
            $query->orderBy($col, $dir);
        }
        $items = $query->paginate($this->perPage)->withQueryString();

        return view('admin.simple.index', [
            'items' => $items,
            'columns' => $this->columns,
            'title' => $this->title,
            'route' => $this->route,
            'searchable' => $this->searchable,
        ]);
    }

    public function create()
    {
        $this->authorizePermission();

        return view('admin.simple.form', [
            'item' => null,
            'fields' => $this->fields,
            'title' => 'افزودن '.$this->title,
            'route' => $this->route,
            'formTitle' => $this->title,
        ]);
    }

    public function store(Request $request)
    {
        $this->authorizePermission();
        [$data, $files] = $this->processRequest($request);
        $data = $this->beforeSave($data, null);
        $item = ($this->model)::create($data);
        $this->afterSave($item, $request, $data);
        AuditLogger::log('create', 'افزودن '.$this->title.': '.($data['title'] ?? $data['name'] ?? $data['question'] ?? $item->getKey()), $item);

        return redirect()->route('admin.'.$this->route.'.edit', $item)->with('success', $this->title.' با موفقیت ایجاد شد.');
    }

    public function edit(int $id)
    {
        $this->authorizePermission();
        $item = ($this->model)::findOrFail($id);

        return view('admin.simple.form', [
            'item' => $item,
            'fields' => $this->fields,
            'title' => 'ویرایش '.$this->title,
            'route' => $this->route,
            'formTitle' => $this->title,
        ]);
    }

    public function update(Request $request, int $id)
    {
        $this->authorizePermission();
        $item = ($this->model)::findOrFail($id);
        [$data, $files] = $this->processRequest($request, $item);
        $data = $this->beforeSave($data, $item);
        $this->deleteReplacedFiles($item, $files);
        $item->update($data);
        $this->afterSave($item, $request, $data);
        AuditLogger::log('update', 'ویرایش '.$this->title.' #'.$item->getKey(), $item);

        return redirect()->route('admin.'.$this->route.'.edit', $item)->with('success', $this->title.' به‌روزرسانی شد.');
    }

    public function destroy(int $id)
    {
        $this->authorizePermission();
        $item = ($this->model)::findOrFail($id);
        foreach ($this->fields as $name => $field) {
            if (in_array($field['type'] ?? 'text', ['image', 'file']) && ! empty($item->{$name})) {
                Storage::disk($field['disk'] ?? 'public')->delete($item->{$name});
            }
        }
        $item->delete();
        AuditLogger::log('delete', 'حذف '.$this->title.' #'.$id, $item);

        return redirect()->route('admin.'.$this->route.'.index')->with('success', $this->title.' حذف شد.');
    }

    protected function authorizePermission(): void
    {
        $user = auth()->user();
        abort_unless($user && $user->hasPermission($this->permission), 403);
    }

    /** @return array{0: array, 1: array} */
    protected function processRequest(Request $request, ?Model $item = null): array
    {
        $rules = [];
        $attributes = [];
        foreach ($this->fields as $name => $field) {
            $label = $field['label'] ?? $name;
            $attributes[$name] = $label;
            $fieldRules = $field['rules'] ?? [];
            if (($field['type'] ?? 'text') === 'image' && $request->hasFile($name)) {
                $fieldRules = array_merge($fieldRules, ['image', 'mimes:jpg,jpeg,png,webp,gif', 'max:4096']);
            } elseif (($field['type'] ?? 'text') === 'file' && $request->hasFile($name)) {
                $fieldRules = array_merge($fieldRules, ['file', 'max:10240']);
            }
            // Make rules nullable when editing and the field is not required.
            $rules[$name] = $fieldRules;
        }
        $validated = $request->validate($rules, [], $attributes);

        $data = [];
        $files = [];
        $sanitizer = app(HtmlSanitizer::class);
        foreach ($this->fields as $name => $field) {
            $type = $field['type'] ?? 'text';
            if (in_array($type, ['image', 'file'])) {
                if ($request->hasFile($name)) {
                    $file = $request->file($name);
                    $ext = strtolower($file->getClientOriginalExtension() ?: 'bin');
                    $path = $file->storeAs($this->route.'/'.date('Y/m'), Str::uuid()->toString().'.'.$ext, $field['disk'] ?? 'public');
                    $data[$name] = $path;
                    $files[$name] = $path;
                }

                continue;
            }
            if ($type === 'checkbox') {
                $data[$name] = $request->boolean($name);

                continue;
            }
            if (! array_key_exists($name, $validated)) {
                if ($type === 'checkbox') {
                    $data[$name] = false;
                }

                continue;
            }
            $value = $validated[$name];
            if ($type === 'richtext' && $value !== null) {
                $value = $sanitizer->clean($value);
            }
            if ($type === 'number' && $value !== null && $value !== '') {
                $value = (int) en_num($value);
            }
            if (in_array($type, ['text', 'select', 'email', 'url', 'color', 'date', 'datetime']) && $value === '') {
                $value = isset($field['nullable']) && ! $field['nullable'] ? '' : null;
            }
            $data[$name] = $value;
        }

        // Handle field cast/default values missing from request on edit (e.g. unchecked checkbox handled above).
        return [$data, $files];
    }

    protected function beforeSave(array $data, ?Model $item): array
    {
        return $data;
    }

    protected function afterSave(Model $item, Request $request, array $data): void
    {
    }

    protected function deleteReplacedFiles(Model $item, array $files): void
    {
        foreach ($files as $name => $newPath) {
            $old = $item->{$name} ?? null;
            $field = $this->fields[$name] ?? [];
            if ($old && $old !== $newPath) {
                Storage::disk($field['disk'] ?? 'public')->delete($old);
            }
        }
    }

    /** Generate a unique slug from a value (supports Persian). */
    protected function uniqueSlug(string $modelClass, string $value, ?int $ignoreId = null, string $column = 'slug'): string
    {
        $slug = trim(preg_replace('/\s+/u', '-', $value));
        $slug = preg_replace('/[^\p{L}\p{N}\-_]/u', '', $slug) ?: '';
        $slug = trim($slug, '-');
        if ($slug === '') {
            $slug = 'item-'.Str::lower(Str::random(6));
        }
        $base = $slug;
        $i = 2;
        while ($modelClass::where($column, $slug)->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }
}
