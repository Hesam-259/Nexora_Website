@extends('layouts.admin')

@section('content')
    @php
        $schemaAll = $schemas;
        $sectionValue = function (array $content, string $key, array $field) {
            $v = $content[$key] ?? '';
            if ($field['type'] === 'lines') {
                return is_array($v) ? implode("\n", $v) : (string) $v;
            }
            if ($field['type'] === 'lines_pair') {
                return is_array($v) ? collect($v)->map(fn ($p) => trim(($p['a'] ?? '').' :: '.($p['b'] ?? '')))->implode("\n") : (string) $v;
            }
            return $v;
        };
    @endphp
    <div class="flex flex-wrap items-center justify-between gap-3 mb-6">
        <div>
            <h1 class="text-2xl font-bold">{{ $page->title }}</h1>
            <p class="text-sm text-muted mt-1">نامک: <bdi dir="ltr">{{ $page->slug }}</bdi> @if($page->slug === 'home') <span class="badge badge-primary">صفحه اصلی</span>@endif @if($page->status === 'published') — <a href="{{ route('pages.show', $page->slug) }}" target="_blank" class="text-primary2 underline">مشاهده در سایت</a>@endif</p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('admin.pages.preview', $page) }}" target="_blank" class="btn btn-secondary btn-sm">پیش‌نمایش</a>
            <a href="{{ route('admin.pages.index') }}" class="btn btn-ghost btn-sm">→ بازگشت به صفحات</a>
        </div>
    </div>

    {{-- Page settings --}}
    <form method="POST" action="{{ route('admin.pages.update', $page) }}" class="card p-5 md:p-7 space-y-5 mb-6">
        @csrf @method('PUT')
        <h2 class="font-bold text-lg border-b border-line pb-3">اطلاعات صفحه</h2>
        <div class="grid gap-4 md:grid-cols-3">
            <div><label class="label mb-1.5" for="title">عنوان <span class="text-danger">*</span></label><input id="title" name="title" value="{{ old('title', $page->title) }}" required class="input">@error('title')<p class="mt-1 text-xs text-danger">{{ $message }}</p>@enderror</div>
            <div><label class="label mb-1.5" for="slug">نامک</label><input id="slug" name="slug" value="{{ old('slug', $page->slug) }}" class="input" dir="ltr" @if($page->is_system) readonly @endif>@error('slug')<p class="mt-1 text-xs text-danger">{{ $message }}</p>@enderror</div>
            <div><label class="label mb-1.5" for="template">قالب</label><select id="template" name="template" class="input">@foreach($templates as $k => $v)<option value="{{ $k }}" @selected(old('template', $page->template ?? 'default') === $k)>{{ $v }}</option>@endforeach</select></div>
            <div><label class="label mb-1.5" for="status">وضعیت</label><select id="status" name="status" class="input">@foreach(['draft' => 'پیش‌نویس', 'published' => 'منتشرشده', 'scheduled' => 'زمان‌بندی‌شده'] as $k => $v)<option value="{{ $k }}" @selected(old('status', $page->status) === $k)>{{ $v }}</option>@endforeach</select></div>
            <div><label class="label mb-1.5" for="published_at">تاریخ انتشار</label><input id="published_at" type="datetime-local" name="published_at" value="{{ old('published_at', $page->published_at?->format('Y-m-d\TH:i')) }}" class="input" dir="ltr"></div>
            <div><label class="label mb-1.5" for="meta_title">عنوان سئو</label><input id="meta_title" name="meta_title" value="{{ old('meta_title', $page->meta_title) }}" class="input"></div>
        </div>
        <div class="grid gap-4 md:grid-cols-2">
            <div><label class="label mb-1.5" for="excerpt">خلاصه</label><textarea id="excerpt" name="excerpt" rows="2" class="input" maxlength="500">{{ old('excerpt', $page->excerpt) }}</textarea></div>
            <div><label class="label mb-1.5" for="meta_description">توضیح متا</label><textarea id="meta_description" name="meta_description" rows="2" class="input" maxlength="500">{{ old('meta_description', $page->meta_description) }}</textarea></div>
        </div>
        <div><label class="label mb-1.5" for="content">محتوای متنی (HTML امن — برای قالب حقوقی/متنی)</label><textarea id="content" name="content" rows="8" class="input font-mono text-sm leading-7" data-richtext>{{ old('content', $page->content) }}</textarea></div>
        <div class="grid gap-4 md:grid-cols-2 items-center">
            <div><label class="label mb-1.5" for="og_image">آدرس تصویر اشتراک‌گذاری (OG)</label><input id="og_image" name="og_image" value="{{ old('og_image', $page->og_image) }}" class="input" dir="ltr"></div>
            <label class="flex items-center gap-2 text-sm cursor-pointer"><input type="checkbox" name="show_in_sitemap" value="1" class="checkbox" @checked(old('show_in_sitemap', $page->show_in_sitemap ?? true))> نمایش در نقشه سایت</label>
        </div>
        <div class="flex flex-wrap items-center gap-4 pt-3 border-t border-line">
            <label class="flex items-center gap-2 text-sm cursor-pointer"><input type="checkbox" name="save_revision" value="1" class="checkbox"> <span>ثبت نسخه پشتیبان از وضعیت فعلی</span></label>
            <input name="revision_note" placeholder="یادداشت نسخه (اختیاری)" class="input input-sm w-56" aria-label="یادداشت نسخه">
            <button class="btn btn-primary">ذخیره اطلاعات صفحه</button>
        </div>
    </form>

    {{-- Sections --}}
    <div class="mb-3 flex flex-wrap items-end justify-between gap-3">
        <div><h2 class="text-xl font-bold">بخش‌های صفحه ({{ fa_num($page->sections->count()) }})</h2><p class="text-sm text-muted mt-1">ترتیب نمایش بخش‌ها از بالا به پایین همین ترتیب است. تغییرات هر بخش را جداگانه ذخیره کنید.</p></div>
    </div>

    <div class="space-y-5 mb-6">
        @forelse($page->sections as $i => $section)
            @php $schema = $schemaAll[$section->type] ?? null; $content = $section->content ?? []; $settingsArr = $section->settings ?? []; @endphp
            <div class="card p-5 md:p-6 {{ ! $section->is_visible ? 'opacity-70' : '' }}" id="section-{{ $section->id }}">
                <div class="flex flex-wrap items-center justify-between gap-3 pb-4 border-b border-line">
                    <div class="flex items-center gap-2 flex-wrap">
                        <span class="badge badge-primary">{{ fa_num($i + 1) }}</span>
                        <span class="font-bold">{{ $section->name ?: ($schema['label'] ?? $section->type) }}</span>
                        <span class="badge badge-muted text-[10px]" dir="ltr">{{ $section->type }}</span>
                        @if(! $section->is_visible)<span class="badge badge-warning">مخفی</span>@endif
                    </div>
                    <div class="flex flex-wrap items-center gap-1">
                        <form method="POST" action="{{ route('admin.pages.sections.reorder', [$page, $section, 'up']) }}">@csrf<button class="btn btn-ghost btn-xs" @disabled($loop->first) title="انتقال به بالا">↑ بالا</button></form>
                        <form method="POST" action="{{ route('admin.pages.sections.reorder', [$page, $section, 'down']) }}">@csrf<button class="btn btn-ghost btn-xs" @disabled($loop->last) title="انتقال به پایین">↓ پایین</button></form>
                        <form method="POST" action="{{ route('admin.pages.sections.toggle', [$page, $section]) }}">@csrf<button class="btn btn-secondary btn-xs">{{ $section->is_visible ? 'مخفی کردن' : 'نمایش' }}</button></form>
                        <form method="POST" action="{{ route('admin.pages.sections.delete', [$page, $section]) }}" onsubmit="return confirm('این بخش و محتوای آن حذف شود؟')">@csrf @method('DELETE')<button class="btn btn-ghost btn-xs text-danger">حذف بخش</button></form>
                    </div>
                </div>

                @if($schema)
                    @if(! empty($schema['help']))<p class="mt-3 text-xs text-muted leading-6">{{ $schema['help'] }}</p>@endif
                    <form method="POST" action="{{ route('admin.pages.sections.update', [$page, $section]) }}" enctype="multipart/form-data" class="mt-4 space-y-4">
                        @csrf @method('PUT')
                        <div class="grid gap-4 md:grid-cols-4">
                            <div class="md:col-span-1"><label class="label text-xs mb-1" for="sname_{{ $section->id }}">نام بخش (داخلی)</label><input id="sname_{{ $section->id }}" name="name" value="{{ $section->name }}" class="input input-sm"></div>
                            <div><label class="label text-xs mb-1" for="sanchor_{{ $section->id }}">لنگر (anchor — انگلیسی)</label><input id="sanchor_{{ $section->id }}" name="settings[anchor]" value="{{ $settingsArr['anchor'] ?? '' }}" class="input input-sm" dir="ltr" placeholder="products"></div>
                            <div><label class="label text-xs mb-1" for="sspacing_{{ $section->id }}">فاصله‌گذاری</label><select id="sspacing_{{ $section->id }}" name="settings[spacing]" class="input input-sm">@foreach(['normal' => 'معمولی', 'compact' => 'فشرده', 'spacious' => 'بازتر'] as $k => $v)<option value="{{ $k }}" @selected(($settingsArr['spacing'] ?? 'normal') === $k)>{{ $v }}</option>@endforeach</select></div>
                            <div><label class="label text-xs mb-1" for="ssurface_{{ $section->id }}">پس‌زمینه</label><select id="ssurface_{{ $section->id }}" name="settings[surface]" class="input input-sm">@foreach(['default' => 'پیش‌فرض', 'alt' => 'تیره‌تر / متمایز'] as $k => $v)<option value="{{ $k }}" @selected(($settingsArr['surface'] ?? 'default') === $k)>{{ $v }}</option>@endforeach</select></div>
                        </div>

                        <div class="grid gap-4 md:grid-cols-2">
                            @foreach($schema['fields'] as $key => $field)
                                @php $fid = 'sec_'.$section->id.'_'.$key; $val = old('content.'.$key, $sectionValue($content, $key, $field)); $type = $field['type']; @endphp
                                <div class="{{ in_array($type, ['textarea', 'richtext', 'lines', 'lines_pair'], true) ? 'md:col-span-2' : '' }}">
                                    @if($type === 'checkbox')
                                        <label class="flex items-center gap-2 text-sm cursor-pointer mt-6"><input type="checkbox" name="content[{{ $key }}]" value="1" class="checkbox" @checked($val)> {{ $field['label'] }}</label>
                                    @else
                                        <label class="label text-xs mb-1" for="{{ $fid }}">{{ $field['label'] }} @if($field['required'] ?? false)<span class="text-danger">*</span>@endif</label>
                                        @if($type === 'textarea')
                                            <textarea id="{{ $fid }}" name="content[{{ $key }}]" rows="3" class="input">{{ $val }}</textarea>
                                        @elseif($type === 'richtext')
                                            <textarea id="{{ $fid }}" name="content[{{ $key }}]" rows="6" class="input font-mono text-sm leading-7" data-richtext>{{ $val }}</textarea>
                                        @elseif($type === 'lines' || $type === 'lines_pair')
                                            <textarea id="{{ $fid }}" name="content[{{ $key }}]" rows="4" class="input">{{ $val }}</textarea>
                                        @elseif($type === 'select')
                                            <select id="{{ $fid }}" name="content[{{ $key }}]" class="input">@foreach($field['options'] ?? [] as $ok => $ol)<option value="{{ $ok }}" @selected((string) $val === (string) $ok)>{{ $ol }}</option>@endforeach</select>
                                        @elseif($type === 'image')
                                            <div class="flex flex-wrap items-center gap-3">
                                                @if($val)<img src="{{ str_starts_with($val, 'http') ? $val : asset('storage/'.$val) }}" alt="" class="h-16 rounded-lg border border-line">@endif
                                                <input id="{{ $fid }}" type="file" name="content[{{ $key }}]" accept="image/jpeg,image/png,image/webp,image/gif" class="input input-sm pt-1 flex-1 min-w-40">
                                            </div>
                                            <input type="hidden" name="content_old[{{ $key }}]" value="{{ $val }}">
                                            <p class="text-[11px] text-muted mt-1">حجم تا ۴ مگابایت. برای حذف تصویر فعلی، فایل جدید بارگذاری کنید یا از کتابخانه رسانه آدرس بگیرید.</p>
                                        @elseif($type === 'number')
                                            <input id="{{ $fid }}" type="number" name="content[{{ $key }}]" value="{{ $val }}" class="input" dir="ltr">
                                        @else
                                            <input id="{{ $fid }}" name="content[{{ $key }}]" value="{{ $val }}" class="input">
                                        @endif
                                    @endif
                                </div>
                            @endforeach
                        </div>

                        @if(! empty($content['image']) && collect($schema['fields'])->contains(fn ($f) => ($f['type'] ?? '') === 'image'))
                            <p class="text-[11px] text-muted">تصویر فعلی: <bdi dir="ltr">{{ $content['image'] }}</bdi></p>
                        @endif
                        <div class="pt-2"><button class="btn btn-primary btn-sm">ذخیره این بخش</button></div>
                    </form>
                @else
                    <p class="mt-4 text-sm text-danger">نوع بخش «{{ $section->type }}» تعریف نشده است. این بخش در سایت نمایش داده نمی‌شود.</p>
                @endif
            </div>
        @empty
            <div class="card empty-state"><p>هنوز بخشی به این صفحه اضافه نشده است. از فرم زیر اولین بخش را اضافه کنید.</p></div>
        @endforelse
    </div>

    <div class="grid gap-5 xl:grid-cols-[1fr_380px] items-start">
        <form method="POST" action="{{ route('admin.pages.sections.store', $page) }}" class="card p-5 md:p-6 space-y-3">
            @csrf
            <h2 class="font-bold">افزودن بخش جدید</h2>
            <div class="grid gap-3 sm:grid-cols-3 items-end">
                <div><label class="label text-xs mb-1" for="new_type">نوع بخش</label><select id="new_type" name="type" class="input input-sm">@foreach($schemaAll as $type => $s)<option value="{{ $type }}">{{ $s['label'] }}</option>@endforeach</select></div>
                <div><label class="label text-xs mb-1" for="new_name">نام (اختیاری)</label><input id="new_name" name="name" class="input input-sm" placeholder="نام پیش‌فرض نوع"></div>
                <button class="btn btn-primary btn-sm">افزودن بخش</button>
            </div>
            <p class="text-xs text-muted">پس از افزودن، بخش با مقادیر پیش‌فرض ساخته می‌شود و می‌توانید آن را ویرایش کنید.</p>
        </form>

        <div class="card p-5 space-y-4">
            <h2 class="font-bold">تاریخچه نسخه‌ها</h2>
            <form method="POST" action="{{ route('admin.pages.revisions.store', $page) }}" class="flex items-end gap-2">
                @csrf
                <div class="flex-1"><label class="label text-xs mb-1" for="rev_note">ثبت نسخه دستی</label><input id="rev_note" name="note" class="input input-sm" placeholder="یادداشت"></div>
                <button class="btn btn-secondary btn-sm">ثبت نسخه</button>
            </form>
            <div class="space-y-2 max-h-96 overflow-y-auto">
                @forelse($page->revisions as $rev)
                    <div class="rounded-xl border border-line p-3 text-xs flex items-center justify-between gap-2">
                        <div>
                            <p class="font-medium">نسخه #{{ fa_num($rev->id) }} — {{ $rev->note ?: 'بدون یادداشت' }}</p>
                            <p class="text-muted mt-0.5">{{ $rev->user?->name ?? 'سیستم' }} — {{ jalali_datetime($rev->created_at) }}</p>
                        </div>
                        <form method="POST" action="{{ route('admin.pages.revisions.restore', [$page, $rev]) }}" onsubmit="return confirm('صفحه به این نسخه بازگردانده شود؟ ابتدا از وضعیت فعلی یک نسخه پشتیبان ثبت می‌شود.')">@csrf<button class="btn btn-secondary btn-xs">بازگردانی</button></form>
                    </div>
                @empty
                    <p class="text-sm text-muted">هنوز نسخه‌ای ثبت نشده است. با هر ذخیره (در صورت تیک «ثبت نسخه») یا به‌صورت دستی، نسخه ثبت می‌شود.</p>
                @endforelse
            </div>
        </div>
    </div>
@endsection
