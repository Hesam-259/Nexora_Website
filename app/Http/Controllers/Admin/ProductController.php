<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\License;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\ProductImage;
use App\Models\ProductPlan;
use App\Models\ProductVariant;
use App\Models\ProductVersion;
use App\Models\Subscription;
use App\Services\AuditLogger;
use App\Services\HtmlSanitizer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        $this->authorizePerm('products.view');
        $query = $request->get('trashed') ? Product::onlyTrashed()->with('category')->withCount('licenses') : Product::with('category')->withCount('licenses');
        if ($q = trim((string) $request->get('q'))) {
            $query->where(fn ($s) => $s->where('name', 'like', "%{$q}%")->orWhere('sku', 'like', "%{$q}%"));
        }
        if ($status = $request->get('status')) {
            $query->where('status', $status);
        }
        if ($type = $request->get('type')) {
            $query->where('type', $type);
        }
        $products = $query->orderByDesc('id')->paginate(15)->withQueryString();

        return view('admin.products.index', compact('products') + ['title' => 'محصولات']);
    }

    public function create()
    {
        $this->authorizePerm('products.manage');

        return $this->formView(null);
    }

    public function store(Request $request)
    {
        $this->authorizePerm('products.manage');
        $data = $this->validated($request);
        if (empty($data['slug'])) {
            $data['slug'] = $this->uniqueSlug($data['name']);
        }
        if ($data['status'] === 'published' && empty($data['published_at'])) {
            $data['published_at'] = now();
        }
        $relatedIds = $request->input('related_ids', []);
        unset($data['_related']);
        $product = Product::create($data);
        $product->related()->sync(collect($relatedIds)->reject(fn ($id) => (int) $id === $product->id)->all());
        AuditLogger::log('create', 'ایجاد محصول: '.$product->name, $product);

        return redirect()->route('admin.products.edit', $product)->with('success', 'محصول ایجاد شد. اکنون تصاویر، طرح‌های قیمت و نسخه‌ها را تکمیل کنید.');
    }

    public function edit(Product $product)
    {
        $this->authorizePerm('products.view');

        return $this->formView($product);
    }

    public function update(Request $request, Product $product)
    {
        $this->authorizePerm('products.manage');
        $data = $this->validated($request, $product);
        if (empty($data['slug'])) {
            $data['slug'] = $product->slug;
        }
        if ($data['status'] === 'published' && empty($data['published_at'])) {
            $data['published_at'] = $product->published_at ?? now();
        }
        $relatedIds = $request->input('related_ids', []);
        unset($data['_related']);
        $product->update($data);
        $product->related()->sync(collect($relatedIds)->reject(fn ($id) => (int) $id === $product->id)->all());
        AuditLogger::log('update', 'ویرایش محصول: '.$product->name, $product);

        return redirect()->route('admin.products.edit', $product)->with('success', 'محصول به‌روزرسانی شد.');
    }

    public function destroy(Product $product)
    {
        $this->authorizePerm('products.manage');
        $name = $product->name;
        // Products are never hard-deleted: orders, licenses and subscriptions keep their history.
        $hasHistory = OrderItem::where('product_id', $product->id)->exists()
            || License::where('product_id', $product->id)->exists()
            || Subscription::where('product_id', $product->id)->exists();
        DB::transaction(function () use ($product) {
            $product->update(['status' => 'archived', 'is_active' => false, 'is_featured' => false]);
            $product->delete();
        });
        AuditLogger::log('delete', ($hasHistory ? 'بایگانی و حذف نرم محصول دارای سابقه خرید: ' : 'حذف نرم محصول: ').$name, $product);

        return redirect()->route('admin.products.index')->with('success', 'محصول بایگانی و حذف شد. سوابق سفارش و لایسنس‌ها حفظ شدند.');
    }

    public function restore(int $id)
    {
        $this->authorizePerm('products.manage');
        $product = Product::withTrashed()->findOrFail($id);
        $product->restore();
        $product->update(['status' => 'draft', 'is_active' => false]);
        AuditLogger::log('restore', 'بازگردانی محصول بایگانی‌شده: '.$product->name, $product);

        return redirect()->route('admin.products.edit', $product)->with('success', 'محصول بازگردانی شد و در وضعیت پیش‌نویس قرار گرفت.');
    }

    // ---- Images ----
    public function uploadImage(Request $request, Product $product)
    {
        $this->authorizePerm('products.manage');
        $request->validate([
            'image' => ['required', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:4096'],
            'alt' => ['nullable', 'string', 'max:255'],
        ], [], ['image' => 'تصویر']);
        $file = $request->file('image');
        // Derive the stored extension from the detected image type (not the client filename).
        $extension = match ((string) $file->getMimeType()) {
            'image/png' => 'png',
            'image/webp' => 'webp',
            'image/gif' => 'gif',
            default => 'jpg',
        };
        $path = $file->storeAs('products/'.$product->id, Str::uuid()->toString().'.'.$extension, 'public');
        try {
            $product->images()->create(['path' => $path, 'alt' => $request->alt ?: $product->name, 'sort_order' => (int) $product->images()->max('sort_order') + 1]);
        } catch (\Throwable $e) {
            Storage::disk('public')->delete($path);
            throw $e;
        }
        AuditLogger::log('update', 'افزودن تصویر به محصول '.$product->name, $product);

        return back()->with('success', 'تصویر اضافه شد.');
    }

    public function deleteImage(Product $product, ProductImage $image)
    {
        $this->authorizePerm('products.manage');
        abort_unless($image->product_id === $product->id, 404);
        Storage::disk('public')->delete($image->path);
        $image->delete();
        AuditLogger::log('update', 'حذف تصویر محصول '.$product->name, $product);

        return back()->with('success', 'تصویر حذف شد.');
    }

    // ---- Plans ----
    public function storePlan(Request $request, Product $product)
    {
        $this->authorizePerm('products.manage');
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'price_type' => ['required', 'in:one_time,lifetime,subscription,custom,contact,free'],
            'price' => ['nullable', 'integer', 'min:0'],
            'billing_interval' => ['nullable', 'in:monthly,quarterly,semiannual,annual'],
            'duration_days' => ['nullable', 'integer', 'min:1', 'max:3650'],
            'features_text' => ['nullable', 'string', 'max:2000'],
            'is_popular' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ], [], ['name' => 'نام طرح', 'price_type' => 'نوع قیمت', 'price' => 'قیمت']);
        if (in_array($data['price_type'], ['custom', 'contact'])) {
            $data['price'] = null;
        }
        if ($data['price_type'] === 'free') {
            $data['price'] = 0;
        }
        if ($data['price_type'] === 'subscription' && empty($data['billing_interval'])) {
            return back()->withInput()->withErrors(['billing_interval' => 'برای اشتراک انتخاب دوره الزامی است.'])->withFragment('plans');
        }
        $features = array_values(array_filter(array_map('trim', explode("\n", (string) ($data['features_text'] ?? '')))));
        $product->plans()->create([
            'name' => $data['name'],
            'price_type' => $data['price_type'],
            'price' => $data['price'] ?? null,
            'billing_interval' => $data['billing_interval'] ?? null,
            'duration_days' => $data['duration_days'] ?? null,
            'features' => $features ?: null,
            'is_popular' => $request->boolean('is_popular'),
            'is_active' => $request->boolean('is_active', true),
            'sort_order' => (int) ($data['sort_order'] ?? 0),
        ]);
        AuditLogger::log('update', 'افزودن طرح قیمت به '.$product->name, $product);

        return back()->with('success', 'طرح قیمت اضافه شد.')->withFragment('plans');
    }

    public function deletePlan(Product $product, ProductPlan $plan)
    {
        $this->authorizePerm('products.manage');
        abort_unless($plan->product_id === $product->id, 404);
        if ($plan->orderItems()->exists()) {
            $plan->update(['is_active' => false]);
            AuditLogger::log('update', 'غیرفعال‌سازی طرح قیمت دارای سابقه سفارش '.$plan->name.' محصول '.$product->name, $product);

            return back()->with('success', 'طرح قیمت دارای سابقه سفارش غیرفعال شد و حذف نشد.')->withFragment('plans');
        }
        $plan->delete();
        AuditLogger::log('update', 'حذف طرح قیمت '.$plan->name.' محصول '.$product->name, $product);

        return back()->with('success', 'طرح قیمت حذف شد.')->withFragment('plans');
    }

    // ---- Variants ----
    public function storeVariant(Request $request, Product $product)
    {
        $this->authorizePerm('products.manage');
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'sku' => ['nullable', 'string', 'max:100'],
            'price' => ['nullable', 'integer', 'min:0'],
            'stock_quantity' => ['nullable', 'integer', 'min:0'],
            'attributes_text' => ['nullable', 'string', 'max:500'],
            'is_active' => ['nullable', 'boolean'],
        ], [], ['name' => 'نام تنوع', 'price' => 'قیمت', 'stock_quantity' => 'موجودی']);
        $attributes = [];
        foreach (array_filter(array_map('trim', explode("\n", (string) ($data['attributes_text'] ?? '')))) as $line) {
            $parts = preg_split('/[:：|]/u', $line, 2);
            if (count($parts) === 2) {
                $attributes[trim($parts[0])] = trim($parts[1]);
            } else {
                $attributes[] = trim($parts[0]);
            }
        }
        $variant = $product->variants()->create([
            'name' => $data['name'],
            'sku' => $data['sku'] ?? null,
            'price' => $data['price'] ?? null,
            'stock_quantity' => (int) ($data['stock_quantity'] ?? 0),
            'attributes' => $attributes ?: null,
            'is_active' => $request->boolean('is_active', true),
        ]);
        AuditLogger::log('update', 'افزودن تنوع '.$variant->name.' به محصول '.$product->name, $variant);

        return back()->with('success', 'تنوع محصول اضافه شد.')->withFragment('variants');
    }

    public function deleteVariant(Product $product, ProductVariant $variant)
    {
        $this->authorizePerm('products.manage');
        abort_unless($variant->product_id === $product->id, 404);
        if (OrderItem::where('variant_id', $variant->id)->exists()) {
            $variant->update(['is_active' => false]);
            AuditLogger::log('update', 'غیرفعال‌سازی تنوع دارای سابقه سفارش '.$variant->name.' محصول '.$product->name, $variant);

            return back()->with('success', 'تنوع دارای سابقه سفارش غیرفعال شد و حذف نشد.')->withFragment('variants');
        }
        $variant->delete();
        AuditLogger::log('update', 'حذف تنوع '.$variant->name.' از محصول '.$product->name, $variant);

        return back()->with('success', 'تنوع حذف شد.')->withFragment('variants');
    }

    // ---- Versions ----
    public function storeVersion(Request $request, Product $product)
    {
        $this->authorizePerm('products.manage');
        $data = $request->validate([
            'version' => ['required', 'string', 'max:50'],
            'channel' => ['required', 'in:stable,beta'],
            'release_notes' => ['nullable', 'string', 'max:20000'],
            'system_requirements' => ['nullable', 'string', 'max:5000'],
            'released_at' => ['nullable', 'date'],
            'is_latest' => ['nullable', 'boolean'],
            'file' => ['nullable', 'file', 'max:'.config('nexora.releases.max_kb')],
        ], [], ['version' => 'شماره نسخه', 'file' => 'فایل نسخه']);
        if ($product->versions()->where('version', $data['version'])->exists()) {
            return back()->withInput()->withErrors(['version' => 'این شماره نسخه قبلاً ثبت شده است.'])->withFragment('versions');
        }
        $path = null;
        $fileName = null;
        $size = 0;
        $checksum = null;
        if ($request->hasFile('file')) {
            $file = $request->file('file');
            $ext = strtolower($file->getClientOriginalExtension() ?: '');
            $allowed = array_map('strtolower', (array) config('nexora.releases.allowed_extensions', []));
            if (! in_array($ext, $allowed, true)) {
                return back()->withInput()->withErrors(['file' => 'پسوند فایل مجاز نیست. فرمت‌های مجاز: '.implode(', ', $allowed)])->withFragment('versions');
            }
            $mime = (string) $file->getMimeType();
            $allowedMimes = (array) config('nexora.releases.mime_map.'.$ext, []);
            if ($allowedMimes === [] || ! in_array($mime, $allowedMimes, true)) {
                return back()->withInput()->withErrors(['file' => 'نوع واقعی فایل با پسوند آن هم‌خوانی ندارد.'])->withFragment('versions');
            }
            if ((int) $file->getSize() > (int) config('nexora.releases.max_kb') * 1024) {
                return back()->withInput()->withErrors(['file' => 'حجم فایل نسخه بیش از حد مجاز است.'])->withFragment('versions');
            }
            $safe = Str::slug($product->slug).'-'.preg_replace('/[^A-Za-z0-9._-]/', '-', $data['version']).'-'.Str::random(6).'.'.$ext;
            $path = $file->storeAs('releases/'.$product->id, $safe, config('nexora.releases.disk', 'local'));
            if (! $path) {
                return back()->withInput()->withErrors(['file' => 'ذخیره فایل نسخه ناموفق بود.'])->withFragment('versions');
            }
            $fileName = preg_replace('/[\r\n"\/\\\\]/', '_', $file->getClientOriginalName());
            $size = $file->getSize();
            $checksum = hash_file('sha256', $file->getRealPath());
        }
        try {
            DB::transaction(function () use ($product, $data, $path, $fileName, $size, $checksum, $request) {
                if ($request->boolean('is_latest')) {
                    // Latest is tracked per release channel; stable and beta never overwrite each other.
                    $product->versions()->where('channel', $data['channel'])->update(['is_latest' => false]);
                }
                $product->versions()->create([
                    'version' => $data['version'],
                    'channel' => $data['channel'],
                    'file_path' => $path,
                    'file_name' => $fileName,
                    'file_size' => $size,
                    'release_notes' => app(HtmlSanitizer::class)->clean($data['release_notes'] ?? ''),
                    'system_requirements' => $data['system_requirements'] ?? null,
                    'is_latest' => $request->boolean('is_latest'),
                    'checksum_sha256' => $checksum,
                    'released_at' => $data['released_at'] ?? now(),
                ]);
            });
        } catch (\Throwable $e) {
            // Roll back the stored file when the database write fails halfway through.
            if ($path) {
                Storage::disk(config('nexora.releases.disk', 'local'))->delete($path);
            }
            throw $e;
        }
        AuditLogger::log('update', 'افزودن نسخه '.$data['version'].' برای '.$product->name, $product);

        return back()->with('success', 'نسخه جدید ثبت شد.')->withFragment('versions');
    }

    public function updateVersion(Request $request, Product $product, ProductVersion $version)
    {
        $this->authorizePerm('products.manage');
        abort_unless($version->product_id === $product->id, 404);
        $data = $request->validate(['is_latest' => ['nullable', 'boolean'], 'is_deprecated' => ['nullable', 'boolean'], 'channel' => ['required', 'in:stable,beta']]);
        if ($request->boolean('is_latest')) {
            $product->versions()->where('channel', $data['channel'])->whereKeyNot($version->id)->update(['is_latest' => false]);
        }
        $version->update(['is_latest' => $request->boolean('is_latest'), 'is_deprecated' => $request->boolean('is_deprecated'), 'channel' => $data['channel']]);
        AuditLogger::log('update', 'ویرایش نسخه '.$version->version.' محصول '.$product->name, $version);

        return back()->with('success', 'نسخه به‌روزرسانی شد.')->withFragment('versions');
    }

    public function deleteVersion(Product $product, ProductVersion $version)
    {
        $this->authorizePerm('products.manage');
        abort_unless($version->product_id === $product->id, 404);
        $filePath = $version->file_path;
        $version->delete();
        if ($filePath) {
            Storage::disk(config('nexora.releases.disk', 'local'))->delete($filePath);
        }
        AuditLogger::log('update', 'حذف نسخه '.$version->version.' محصول '.$product->name, $product);

        return back()->with('success', 'نسخه حذف شد.')->withFragment('versions');
    }

    // ---- helpers ----
    private function authorizePerm(string $permission): void
    {
        abort_unless(auth()->user()->hasPermission($permission), 403);
    }

    private function formView(?Product $product)
    {
        $categories = ProductCategory::orderBy('sort_order')->pluck('name', 'id');
        $products = Product::orderBy('name')->get(['id', 'name']);
        if ($product) {
            $product->load(['images', 'plans', 'variants', 'versions', 'related', 'faqs' => fn ($q) => $q->orderBy('sort_order')]);
        }

        return view('admin.products.form', [
            'product' => $product,
            'categories' => $categories,
            'allProducts' => $products,
            'title' => $product ? 'ویرایش محصول: '.$product->name : 'افزودن محصول',
        ]);
    }

    private function validated(Request $request, ?Product $product = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:191', 'alpha_dash:ascii', 'unique:products,slug'.($product ? ','.$product->id : '')],
            'sku' => ['nullable', 'string', 'max:100', 'unique:products,sku'.($product ? ','.$product->id : '')],
            'category_id' => ['nullable', 'exists:product_categories,id'],
            'type' => ['required', 'in:'.implode(',', array_keys(config('nexora.product_types')))],
            'tagline' => ['nullable', 'string', 'max:255'],
            'short_description' => ['nullable', 'string', 'max:500'],
            'description' => ['nullable', 'string'],
            'price_type' => ['required', 'in:'.implode(',', array_keys(config('nexora.price_types')))],
            'price' => ['nullable', 'integer', 'min:0'],
            'compare_at_price' => ['nullable', 'integer', 'min:0'],
            'billing_interval' => ['nullable', 'in:monthly,quarterly,semiannual,annual'],
            'status' => ['required', 'in:draft,published,archived'],
            'published_at' => ['nullable', 'date'],
            'is_featured' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
            'track_stock' => ['nullable', 'boolean'],
            'stock_quantity' => ['nullable', 'integer', 'min:0'],
            'low_stock_threshold' => ['nullable', 'integer', 'min:0'],
            'weight' => ['nullable', 'integer', 'min:0'],
            'barcode' => ['nullable', 'string', 'max:100'],
            'warranty_months' => ['nullable', 'integer', 'min:0'],
            'video_url' => ['nullable', 'url', 'max:500'],
            'requirements' => ['nullable', 'string', 'max:10000'],
            'docs' => ['nullable', 'string'],
            'features_text' => ['nullable', 'string', 'max:10000'],
            'specs_text' => ['nullable', 'string', 'max:10000'],
            'compatibility_text' => ['nullable', 'string', 'max:5000'],
            'meta_title' => ['nullable', 'string', 'max:255'],
            'meta_description' => ['nullable', 'string', 'max:500'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'related_ids' => ['nullable', 'array'],
            'related_ids.*' => ['integer', 'exists:products,id'],
            'shipping_requirement' => ['nullable', 'in:auto,yes,no'],
            'is_returnable' => ['nullable', 'boolean'],
        ], [], [
            'name' => 'نام محصول', 'type' => 'نوع محصول', 'price_type' => 'مدل قیمت‌گذاری', 'price' => 'قیمت',
            'status' => 'وضعیت', 'slug' => 'نامک', 'sku' => 'کد کالا',
        ]);

        $sanitizer = app(HtmlSanitizer::class);
        $features = array_values(array_filter(array_map('trim', preg_split('/\r?\n/', (string) ($data['features_text'] ?? '')))));
        $compatibility = array_values(array_filter(array_map('trim', preg_split('/\r?\n/', (string) ($data['compatibility_text'] ?? '')))));
        $specs = [];
        foreach (array_filter(array_map('trim', preg_split('/\r?\n/', (string) ($data['specs_text'] ?? '')))) as $line) {
            $parts = preg_split('/[:：|]/u', $line, 2);
            if (count($parts) === 2) {
                $specs[] = ['key' => trim($parts[0]), 'value' => trim($parts[1])];
            } else {
                $specs[] = ['key' => '', 'value' => trim($parts[0])];
            }
        }

        if (in_array($data['price_type'], ['custom', 'contact'])) {
            $price = null;
            $interval = null;
        } elseif ($data['price_type'] === 'free') {
            $price = 0;
            $interval = null;
        } else {
            $price = $data['price'] ?? null;
            $interval = $data['price_type'] === 'subscription' ? ($data['billing_interval'] ?? 'monthly') : null;
        }

        $relatedIds = $data['related_ids'] ?? null;

        $payload = [
            'category_id' => $data['category_id'] ?? null,
            'name' => $data['name'],
            'slug' => $data['slug'] ?? null,
            'sku' => $data['sku'] ?? null,
            'type' => $data['type'],
            'tagline' => $data['tagline'] ?? null,
            'short_description' => $data['short_description'] ?? null,
            'description' => $sanitizer->clean($data['description'] ?? ''),
            'features' => $features ?: null,
            'specs' => $specs ?: null,
            'compatibility' => $compatibility ?: null,
            'requirements' => $data['requirements'] ?? null,
            'docs' => $sanitizer->clean($data['docs'] ?? ''),
            'price_type' => $data['price_type'],
            'price' => $price,
            'compare_at_price' => $data['compare_at_price'] ?? null,
            'billing_interval' => $interval,
            'is_featured' => $request->boolean('is_featured'),
            'is_active' => $request->boolean('is_active', true),
            'status' => $data['status'],
            'track_stock' => $request->boolean('track_stock'),
            'stock_quantity' => $data['stock_quantity'] ?? null,
            'low_stock_threshold' => (int) ($data['low_stock_threshold'] ?? 5),
            'weight' => $data['weight'] ?? null,
            'barcode' => $data['barcode'] ?? null,
            'warranty_months' => $data['warranty_months'] ?? null,
            'video_url' => $data['video_url'] ?? null,
            'meta_title' => $data['meta_title'] ?? null,
            'meta_description' => $data['meta_description'] ?? null,
            'sort_order' => (int) ($data['sort_order'] ?? 0),
            'published_at' => $data['published_at'] ?? null,
            'fulfillment_requires_shipping' => match ($data['shipping_requirement'] ?? 'auto') {
                'yes' => true,
                'no' => false,
                default => null,
            },
            'is_returnable' => $request->has('is_returnable') ? $request->boolean('is_returnable') : true,
        ];

        if ($relatedIds !== null) {
            $payload['_related'] = array_values(array_filter($relatedIds, fn ($id) => $id != $product?->id));
        }

        return $payload;
    }

    private function uniqueSlug(string $name): string
    {
        $slug = Str::slug($name);
        if ($slug === '') {
            $slug = 'product-'.Str::lower(Str::random(6));
        }
        $base = $slug;
        $i = 2;
        while (Product::where('slug', $slug)->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }
}
