@extends('layouts.admin')

@section('content')
    @php
        $p = $product;
        $canManage = auth()->user()->hasPermission('products.manage');
        $val = fn ($key, $default = '') => old($key, $p?->{$key} ?? $default);
        $featuresText = old('features_text', implode("\n", $p?->features ?? []));
        $compatText = old('compatibility_text', implode("\n", $p?->compatibility ?? []));
        $specsText = old('specs_text', collect($p?->specs ?? [])->map(fn ($s) => ($s['key'] ?? '') !== '' ? $s['key'].': '.($s['value'] ?? '') : ($s['value'] ?? ''))->implode("\n"));
        $relatedIds = old('related_ids', $p ? $p->related->pluck('id')->all() : []);
    @endphp

    <div class="flex flex-wrap items-center justify-between gap-3 mb-6">
        <div>
            <h1 class="text-2xl font-bold">{{ $p ? 'ویرایش محصول: '.$p->name : 'افزودن محصول' }}</h1>
            @if($p)<p class="text-sm text-muted mt-1">نامک: <bdi dir="ltr">{{ $p->slug }}</bdi> @if($p->status === 'published') — <a href="{{ route('products.show', $p) }}" target="_blank" class="text-primary2 underline">مشاهده در سایت</a>@endif</p>@endif
        </div>
        <a href="{{ route('admin.products.index') }}" class="btn btn-ghost btn-sm">→ بازگشت به محصولات</a>
    </div>

    @if($p)
        <div class="flex flex-wrap gap-2 mb-6 text-xs">
            @foreach(['basic' => 'اطلاعات پایه', 'pricing' => 'قیمت‌گذاری', 'media' => 'تصاویر', 'plans' => 'طرح‌های قیمت', 'variants' => 'تنوع‌ها', 'versions' => 'نسخه‌ها و فایل‌ها', 'faqs' => 'پرسش‌ها', 'related' => 'محصولات مرتبط'] as $anchor => $label)
                <a href="#{{ $anchor }}" class="btn btn-secondary btn-xs">{{ $label }}</a>
            @endforeach
        </div>
    @endif

    <form method="POST" action="{{ $p ? route('admin.products.update', $p) : route('admin.products.store') }}" class="space-y-5" enctype="multipart/form-data">
        @csrf
        @if($p) @method('PUT') @endif

        <div class="card p-5 md:p-7 space-y-5" id="basic">
            <h2 class="font-bold text-lg border-b border-line pb-3">اطلاعات پایه</h2>
            <div class="grid gap-4 md:grid-cols-2">
                <div><label class="label mb-1.5" for="name">نام محصول <span class="text-danger">*</span></label><input id="name" name="name" value="{{ $val('name') }}" required class="input">@error('name')<p class="mt-1 text-xs text-danger">{{ $message }}</p>@enderror</div>
                <div><label class="label mb-1.5" for="slug">نامک (اختیاری)</label><input id="slug" name="slug" value="{{ $val('slug') }}" class="input" dir="ltr" placeholder="nexora-product">@error('slug')<p class="mt-1 text-xs text-danger">{{ $message }}</p>@enderror</div>
                <div><label class="label mb-1.5" for="sku">کد کالا (SKU)</label><input id="sku" name="sku" value="{{ $val('sku') }}" class="input" dir="ltr">@error('sku')<p class="mt-1 text-xs text-danger">{{ $message }}</p>@enderror</div>
                <div><label class="label mb-1.5" for="category_id">دسته‌بندی</label><select id="category_id" name="category_id" class="input"><option value="">— بدون دسته —</option>@foreach($categories as $id => $name)<option value="{{ $id }}" @selected((string) $val('category_id') === (string) $id)>{{ $name }}</option>@endforeach</select></div>
                <div><label class="label mb-1.5" for="type">نوع محصول <span class="text-danger">*</span></label><select id="type" name="type" class="input">@foreach(config('nexora.product_types') as $k => $v)<option value="{{ $k }}" @selected($val('type', 'software') === $k)>{{ $v }}</option>@endforeach</select><p class="text-xs text-muted mt-1">سخت‌افزار و ترکیبی به‌صورت پیش‌فرض ارسال فیزیکی دارند. برای بسته، ارسال را صریح تعیین کنید.</p></div>
                <div><label class="label mb-1.5" for="shipping_requirement">نیاز به ارسال فیزیکی</label><select id="shipping_requirement" name="shipping_requirement" class="input">@foreach(['auto' => 'خودکار بر اساس نوع محصول', 'yes' => 'بله (محصول فیزیکی)', 'no' => 'خیر (تحویل دیجیتال)'] as $k => $v)<option value="{{ $k }}" @selected(old('shipping_requirement', $p?->fulfillment_requires_shipping === null ? 'auto' : ($p->fulfillment_requires_shipping ? 'yes' : 'no')) === $k)>{{ $v }}</option>@endforeach</select></div>
                <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_returnable" value="1" class="checkbox" @checked(old('is_returnable', $p?->is_returnable ?? true))> قابل بازگشت / بازپرداخت است</label>
                <div><label class="label mb-1.5" for="status">وضعیت انتشار <span class="text-danger">*</span></label><select id="status" name="status" class="input">@foreach(['draft' => 'پیش‌نویس', 'published' => 'منتشرشده', 'archived' => 'بایگانی'] as $k => $v)<option value="{{ $k }}" @selected($val('status', 'draft') === $k)>{{ $v }}</option>@endforeach</select></div>
                <div><label class="label mb-1.5" for="tagline">شعار /عنوان کوتاه</label><input id="tagline" name="tagline" value="{{ $val('tagline') }}" class="input"></div>
                <div><label class="label mb-1.5" for="published_at">تاریخ انتشار</label><input id="published_at" type="datetime-local" name="published_at" value="{{ $val('published_at') ? \Carbon\Carbon::parse($val('published_at'))->format('Y-m-d\TH:i') : '' }}" class="input" dir="ltr"></div>
            </div>
            <div><label class="label mb-1.5" for="short_description">توضیح کوتاه</label><textarea id="short_description" name="short_description" rows="2" class="input" maxlength="500">{{ $val('short_description') }}</textarea></div>
            <div><label class="label mb-1.5" for="description">توضیحات کامل (HTML)</label><textarea id="description" name="description" rows="10" class="input font-mono text-sm leading-7" data-richtext>{{ $val('description') }}</textarea></div>
            <div class="grid gap-4 md:grid-cols-2">
                <div>
                    <label class="label mb-1.5" for="features_text">ویژگی‌ها (هر خط یک مورد)</label>
                    <textarea id="features_text" name="features_text" rows="6" class="input">{{ $featuresText }}</textarea>
                </div>
                <div>
                    <label class="label mb-1.5" for="specs_text">مشخصات فنی (هر خط: کلید: مقدار)</label>
                    <textarea id="specs_text" name="specs_text" rows="6" class="input" placeholder="نوع محصول: نرم‌افزار">{{ $specsText }}</textarea>
                </div>
                <div>
                    <label class="label mb-1.5" for="compatibility_text">سازگاری (هر خط یک مورد)</label>
                    <textarea id="compatibility_text" name="compatibility_text" rows="4" class="input">{{ $compatText }}</textarea>
                </div>
                <div>
                    <label class="label mb-1.5" for="requirements">موردنیازها و محدودیت‌ها</label>
                    <textarea id="requirements" name="requirements" rows="4" class="input">{{ $val('requirements') }}</textarea>
                </div>
            </div>
            <div><label class="label mb-1.5" for="docs">مستندات و راهنما (HTML)</label><textarea id="docs" name="docs" rows="6" class="input font-mono text-sm leading-7" data-richtext>{{ $val('docs') }}</textarea></div>
            <div class="grid gap-4 md:grid-cols-3">
                <div><label class="label mb-1.5" for="video_url">لینک ویدیو</label><input id="video_url" type="url" name="video_url" value="{{ $val('video_url') }}" class="input" dir="ltr"></div>
                <div><label class="label mb-1.5" for="meta_title">عنوان سئو</label><input id="meta_title" name="meta_title" value="{{ $val('meta_title') }}" class="input"></div>
                <div><label class="label mb-1.5" for="sort_order">ترتیب نمایش</label><input id="sort_order" type="number" name="sort_order" value="{{ $val('sort_order', 0) }}" min="0" class="input" dir="ltr"></div>
            </div>
            <div><label class="label mb-1.5" for="meta_description">توضیح متا (سئو)</label><textarea id="meta_description" name="meta_description" rows="2" class="input" maxlength="500">{{ $val('meta_description') }}</textarea></div>
            <div class="flex flex-wrap gap-6">
                <label class="flex items-center gap-2 cursor-pointer"><input type="checkbox" name="is_featured" value="1" class="checkbox" @checked($val('is_featured'))> <span>محصول ویژه</span></label>
                <label class="flex items-center gap-2 cursor-pointer"><input type="checkbox" name="is_active" value="1" class="checkbox" @checked($val('is_active', true))> <span>فعال (نمایش در سایت با وضعیت منتشرشده)</span></label>
            </div>
        </div>

        <div class="card p-5 md:p-7 space-y-5" id="pricing">
            <h2 class="font-bold text-lg border-b border-line pb-3">قیمت‌گذاری</h2>
            <div class="grid gap-4 md:grid-cols-3">
                <div><label class="label mb-1.5" for="price_type">مدل قیمت‌گذاری <span class="text-danger">*</span></label><select id="price_type" name="price_type" class="input">@foreach(config('nexora.price_types') as $k => $v)<option value="{{ $k }}" @selected($val('price_type', 'one_time') === $k)>{{ $v }}</option>@endforeach</select></div>
                <div><label class="label mb-1.5" for="price">قیمت (تومان)</label><input id="price" type="number" name="price" value="{{ $val('price') }}" min="0" class="input" dir="ltr"><p class="text-xs text-muted mt-1">برای «رایگان» عدد ۰ ثبت می‌شود. برای سفارشی/استعلام خالی بگذارید.</p>@error('price')<p class="mt-1 text-xs text-danger">{{ $message }}</p>@enderror</div>
                <div><label class="label mb-1.5" for="compare_at_price">قیمت قبل از تخفیف (تومان)</label><input id="compare_at_price" type="number" name="compare_at_price" value="{{ $val('compare_at_price') }}" min="0" class="input" dir="ltr"></div>
                <div><label class="label mb-1.5" for="billing_interval">دوره اشتراک</label><select id="billing_interval" name="billing_interval" class="input"><option value="">— فقط برای اشتراک —</option>@foreach(config('nexora.billing_intervals') as $k => $v)<option value="{{ $k }}" @selected($val('billing_interval') === $k)>{{ $v['title'] }}</option>@endforeach</select></div>
                <div><label class="label mb-1.5" for="stock_quantity">موجودی انبار</label><input id="stock_quantity" type="number" name="stock_quantity" value="{{ $val('stock_quantity') }}" min="0" class="input" dir="ltr"></div>
                <div><label class="label mb-1.5" for="low_stock_threshold">آستانه هشدار موجودی</label><input id="low_stock_threshold" type="number" name="low_stock_threshold" value="{{ $val('low_stock_threshold', 5) }}" min="0" class="input" dir="ltr"></div>
                <div><label class="label mb-1.5" for="weight">وزن (گرم)</label><input id="weight" type="number" name="weight" value="{{ $val('weight') }}" min="0" class="input" dir="ltr"></div>
                <div><label class="label mb-1.5" for="barcode">بارکد</label><input id="barcode" name="barcode" value="{{ $val('barcode') }}" class="input" dir="ltr"></div>
                <div><label class="label mb-1.5" for="warranty_months">گارانتی (ماه)</label><input id="warranty_months" type="number" name="warranty_months" value="{{ $val('warranty_months') }}" min="0" class="input" dir="ltr"></div>
            </div>
            <label class="flex items-center gap-2 cursor-pointer"><input type="checkbox" name="track_stock" value="1" class="checkbox" @checked($val('track_stock'))> <span>پیگیری موجودی انبار فعال باشد</span></label>
        </div>

        @if($p)
            <div class="card p-5 md:p-7 space-y-4" id="related">
                <h2 class="font-bold text-lg border-b border-line pb-3">محصولات مرتبط</h2>
                <div class="grid gap-2 sm:grid-cols-3">
                    @foreach($allProducts as $item)
                        @continue($item->id === $p->id)
                        <label class="flex items-center gap-2 rounded-lg border border-line px-3 py-2 text-sm cursor-pointer has-[:checked]:border-primary"><input type="checkbox" name="related_ids[]" value="{{ $item->id }}" class="checkbox" @checked(in_array($item->id, $relatedIds))> {{ $item->name }}</label>
                    @endforeach
                </div>
            </div>
        @endif

        @if($canManage)
            <div class="flex items-center gap-3">
                <button type="submit" class="btn btn-primary">{{ $p ? 'ذخیره تغییرات' : 'ایجاد محصول' }}</button>
                <a href="{{ route('admin.products.index') }}" class="btn btn-ghost">انصراف</a>
            </div>
        @endif
    </form>

    @if($p)
        <div class="grid gap-5 xl:grid-cols-2 mt-6 items-start">
            {{-- Images --}}
            <div class="card p-5 md:p-6 space-y-4" id="media">
                <h2 class="font-bold text-lg border-b border-line pb-3">تصاویر محصول</h2>
                @if($p->images->isNotEmpty())
                    <div class="grid gap-3 sm:grid-cols-3">
                        @foreach($p->images as $img)
                            <div class="rounded-xl overflow-hidden border border-line relative">
                                <img src="{{ $img->url }}" alt="{{ $img->alt }}" class="aspect-[16/10] w-full object-cover">
                                <div class="p-2 flex items-center justify-between gap-1">
                                    <span class="text-[10px] text-muted truncate">{{ $img->alt }}</span>
                                    @if($canManage)
                                        <form method="POST" action="{{ route('admin.products.images.delete', [$p, $img]) }}" onsubmit="return confirm('تصویر حذف شود؟')">@csrf @method('DELETE')<button class="btn btn-ghost btn-xs text-danger">حذف</button></form>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <p class="text-sm text-muted">هنوز تصویری بارگذاری نشده است. بدون تصویر، یک طرح جایگزین نمایش داده می‌شود.</p>
                @endif
                @if($canManage)
                    <form method="POST" action="{{ route('admin.products.images.store', $p) }}" enctype="multipart/form-data" class="flex flex-wrap items-end gap-2 pt-2 border-t border-line">
                        @csrf
                        <div class="flex-1 min-w-40"><label class="label text-xs mb-1" for="image">تصویر (JPG/PNG/WebP — حداکثر ۴ مگابایت)</label><input id="image" type="file" name="image" accept="image/*" required class="input input-sm pt-1"></div>
                        <div class="flex-1 min-w-40"><label class="label text-xs mb-1" for="alt">متن جایگزین (alt)</label><input id="alt" name="alt" class="input input-sm"></div>
                        <button class="btn btn-secondary btn-sm">بارگذاری</button>
                    </form>
                @endif
            </div>

            {{-- Versions --}}
            <div class="card p-5 md:p-6 space-y-4" id="versions">
                <h2 class="font-bold text-lg border-b border-line pb-3">نسخه‌ها و فایل‌های دانلود</h2>
                <p class="text-xs text-muted">فایل‌ها خارج از پوشه عمومی (storage/app/private) ذخیره می‌شوند و فقط با لایسنس فعال قابل دانلود هستند.</p>
                @forelse($p->versions as $version)
                    <div class="rounded-xl border border-line p-4 text-sm" style="background: var(--surface-2);">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="font-extrabold" dir="ltr">v{{ $version->version }}</span>
                                <span class="badge {{ $version->channel === 'stable' ? 'badge-success' : 'badge-warning' }}">{{ $version->channel === 'stable' ? 'پایدار' : 'بتا' }}</span>
                                @if($version->is_latest)<span class="badge badge-primary">آخرین</span>@endif
                                @if($version->is_deprecated)<span class="badge badge-danger">منسوخ</span>@endif
                                <span class="text-xs text-muted">{{ $version->file_path ? fa_num(number_format($version->file_size / 1048576, 1)).' مگابایت' : 'بدون فایل' }} — {{ fa_num($version->downloads_count) }} دانلود</span>
                            </div>
                            @if($canManage)
                                <form method="POST" action="{{ route('admin.products.versions.delete', [$p, $version]) }}" onsubmit="return confirm('نسخه و فایل آن حذف شود؟')">@csrf @method('DELETE')<button class="btn btn-ghost btn-xs text-danger">حذف</button></form>
                            @endif
                        </div>
                        @if($canManage)
                            <form method="POST" action="{{ route('admin.products.versions.update', [$p, $version]) }}" class="mt-2 flex flex-wrap items-center gap-3 text-xs">
                                @csrf @method('PUT')
                                <select name="channel" class="input input-sm w-24"><option value="stable" @selected($version->channel === 'stable')>پایدار</option><option value="beta" @selected($version->channel === 'beta')>بتا</option></select>
                                <label class="flex items-center gap-1.5"><input type="checkbox" name="is_latest" value="1" class="checkbox" @checked($version->is_latest)> آخرین نسخه</label>
                                <label class="flex items-center gap-1.5"><input type="checkbox" name="is_deprecated" value="1" class="checkbox" @checked($version->is_deprecated)> منسوخ</label>
                                <button class="btn btn-secondary btn-xs">ذخیره</button>
                            </form>
                        @endif
                    </div>
                @empty
                    <p class="text-sm text-muted">هنوز نسخه‌ای ثبت نشده است.</p>
                @endforelse
                @if($canManage)
                    <form method="POST" action="{{ route('admin.products.versions.store', $p) }}" enctype="multipart/form-data" class="grid gap-3 sm:grid-cols-2 pt-3 border-t border-line">
                        @csrf
                        <div><label class="label text-xs mb-1" for="version">شماره نسخه *</label><input id="version" name="version" placeholder="1.0.0" required class="input input-sm" dir="ltr"></div>
                        <div><label class="label text-xs mb-1" for="channel">کانال</label><select id="channel" name="channel" class="input input-sm"><option value="stable">پایدار</option><option value="beta">بتا</option></select></div>
                        <div class="sm:col-span-2"><label class="label text-xs mb-1" for="file">فایل نسخه (ZIP/EXE/MSI/... تا ۵۰۰ مگابایت)</label><input id="file" type="file" name="file" class="input input-sm pt-1"></div>
                        <div class="sm:col-span-2"><label class="label text-xs mb-1" for="release_notes">یادداشت انتشار (HTML)</label><textarea id="release_notes" name="release_notes" rows="3" class="input input-sm font-mono" data-richtext></textarea></div>
                        <div class="sm:col-span-2"><label class="label text-xs mb-1" for="system_requirements">مشخصات موردنیاز</label><textarea id="system_requirements" name="system_requirements" rows="2" class="input input-sm"></textarea></div>
                        <div><label class="label text-xs mb-1" for="released_at">تاریخ انتشار</label><input id="released_at" type="date" name="released_at" class="input input-sm" dir="ltr"></div>
                        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_latest" value="1" class="checkbox"> آخرین نسخه باشد</label>
                        <div class="sm:col-span-2"><button class="btn btn-secondary btn-sm">افزودن نسخه</button></div>
                    </form>
                @endif
            </div>

            {{-- Plans --}}
            <div class="card p-5 md:p-6 space-y-4" id="plans">
                <h2 class="font-bold text-lg border-b border-line pb-3">طرح‌های قیمت</h2>
                @forelse($p->plans as $plan)
                    <div class="rounded-xl border border-line p-4 flex flex-wrap items-center justify-between gap-3 text-sm" style="background: var(--surface-2);">
                        <div>
                            <span class="font-bold">{{ $plan->name }}</span> @if($plan->is_popular)<span class="badge badge-primary">پیشنهاد ما</span>@endif @if(! $plan->is_active)<span class="badge badge-muted">غیرفعال</span>@endif
                            <p class="text-xs text-muted mt-1">{{ $plan->price_label }} — {{ config('nexora.price_types.'.$plan->price_type, $plan->price_type) }}</p>
                        </div>
                        @if($canManage)
                            <form method="POST" action="{{ route('admin.products.plans.delete', [$p, $plan]) }}" onsubmit="return confirm('طرح حذف شود؟')">@csrf @method('DELETE')<button class="btn btn-ghost btn-xs text-danger">حذف</button></form>
                        @endif
                    </div>
                @empty
                    <p class="text-sm text-muted">طرحی ثبت نشده است. اگر طرحی ثبت نشود، قیمت پایه محصول استفاده می‌شود.</p>
                @endforelse
                @if($canManage)
                    <form method="POST" action="{{ route('admin.products.plans.store', $p) }}" class="grid gap-3 sm:grid-cols-2 pt-3 border-t border-line">
                        @csrf
                        <div><label class="label text-xs mb-1" for="plan_name">نام طرح *</label><input id="plan_name" name="name" required class="input input-sm"></div>
                        <div><label class="label text-xs mb-1" for="plan_type">نوع قیمت *</label><select id="plan_type" name="price_type" class="input input-sm">@foreach(config('nexora.price_types') as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach</select></div>
                        <div><label class="label text-xs mb-1" for="plan_price">قیمت (تومان)</label><input id="plan_price" type="number" name="price" min="0" class="input input-sm" dir="ltr"></div>
                        <div><label class="label text-xs mb-1" for="plan_interval">دوره اشتراک</label><select id="plan_interval" name="billing_interval" class="input input-sm"><option value="">—</option>@foreach(config('nexora.billing_intervals') as $k => $v)<option value="{{ $k }}">{{ $v['title'] }}</option>@endforeach</select></div>
                        <div><label class="label text-xs mb-1" for="plan_duration">مدت (روز — اختیاری)</label><input id="plan_duration" type="number" name="duration_days" min="1" class="input input-sm" dir="ltr"></div>
                        <div><label class="label text-xs mb-1" for="plan_sort">ترتیب</label><input id="plan_sort" type="number" name="sort_order" min="0" value="0" class="input input-sm" dir="ltr"></div>
                        <div class="sm:col-span-2"><label class="label text-xs mb-1" for="plan_features">ویژگی‌های طرح (هر خط یک مورد)</label><textarea id="plan_features" name="features_text" rows="2" class="input input-sm"></textarea></div>
                        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_popular" value="1" class="checkbox"> پیشنهاد ما</label>
                        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_active" value="1" class="checkbox" checked> فعال</label>
                        <div class="sm:col-span-2"><button class="btn btn-secondary btn-sm">افزودن طرح</button></div>
                    </form>
                @endif
            </div>

            {{-- Variants --}}
            <div class="card p-5 md:p-6 space-y-4" id="variants">
                <h2 class="font-bold text-lg border-b border-line pb-3">تنوع‌ها (رنگ، اندازه، مدل و...)</h2>
                @forelse($p->variants as $variant)
                    <div class="rounded-xl border border-line p-4 flex flex-wrap items-center justify-between gap-3 text-sm" style="background: var(--surface-2);">
                        <div>
                            <span class="font-bold">{{ $variant->name }}</span> @if($variant->sku)<bdi dir="ltr" class="text-xs text-muted">({{ $variant->sku }})</bdi>@endif
                            <p class="text-xs text-muted mt-1">قیمت: {{ $variant->price !== null ? toman($variant->price) : 'قیمت پایه' }} — موجودی: {{ fa_num($variant->stock_quantity) }} @if($variant->attributes) — {{ collect($variant->attributes)->map(fn ($v, $k) => is_string($k) ? $k.': '.$v : $v)->implode('، ') }}@endif</p>
                        </div>
                        @if($canManage)
                            <form method="POST" action="{{ route('admin.products.variants.delete', [$p, $variant]) }}" onsubmit="return confirm('تنوع حذف شود؟')">@csrf @method('DELETE')<button class="btn btn-ghost btn-xs text-danger">حذف</button></form>
                        @endif
                    </div>
                @empty
                    <p class="text-sm text-muted">تنوعی ثبت نشده است.</p>
                @endforelse
                @if($canManage)
                    <form method="POST" action="{{ route('admin.products.variants.store', $p) }}" class="grid gap-3 sm:grid-cols-2 pt-3 border-t border-line">
                        @csrf
                        <div><label class="label text-xs mb-1" for="var_name">نام تنوع *</label><input id="var_name" name="name" required class="input input-sm"></div>
                        <div><label class="label text-xs mb-1" for="var_sku">SKU</label><input id="var_sku" name="sku" class="input input-sm" dir="ltr"></div>
                        <div><label class="label text-xs mb-1" for="var_price">قیمت (تومان — اختیاری)</label><input id="var_price" type="number" name="price" min="0" class="input input-sm" dir="ltr"></div>
                        <div><label class="label text-xs mb-1" for="var_stock">موجودی</label><input id="var_stock" type="number" name="stock_quantity" min="0" value="0" class="input input-sm" dir="ltr"></div>
                        <div class="sm:col-span-2"><label class="label text-xs mb-1" for="var_attr">ویژگی‌ها (هر خط: کلید: مقدار — مثال «رنگ: مشکی»)</label><textarea id="var_attr" name="attributes_text" rows="2" class="input input-sm"></textarea></div>
                        <label class="flex items-center gap-2 text-sm sm:col-span-2"><input type="checkbox" name="is_active" value="1" class="checkbox" checked> فعال</label>
                        <div class="sm:col-span-2"><button class="btn btn-secondary btn-sm">افزودن تنوع</button></div>
                    </form>
                @endif
            </div>

            {{-- FAQs --}}
            <div class="card p-5 md:p-6 space-y-3 xl:col-span-2" id="faqs">
                <div class="flex items-center justify-between border-b border-line pb-3">
                    <h2 class="font-bold text-lg">پرسش‌های متداول این محصول</h2>
                    <a href="{{ route('admin.faqs.create') }}" class="btn btn-secondary btn-xs">+ افزودن پرسش (و انتخاب این محصول)</a>
                </div>
                @forelse($p->faqs as $faq)
                    <div class="rounded-xl border border-line p-4 flex items-start justify-between gap-3 text-sm">
                        <div><p class="font-bold">{{ $faq->question }}</p><p class="text-xs text-muted mt-1">{{ \Illuminate\Support\Str::limit(strip_tags($faq->answer), 140) }}</p></div>
                        <a href="{{ route('admin.faqs.edit', $faq) }}" class="btn btn-secondary btn-xs shrink-0">ویرایش</a>
                    </div>
                @empty
                    <p class="text-sm text-muted">پرسشی برای این محصول ثبت نشده است.</p>
                @endforelse
            </div>
        </div>
    @endif
@endsection
