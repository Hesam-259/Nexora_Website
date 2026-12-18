@extends('layouts.admin')

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-3 mb-6">
        <h1 class="text-2xl font-bold">{{ $title }}</h1>
        <a href="{{ route('admin.pages.index') }}" class="btn btn-ghost btn-sm">→ بازگشت به صفحات</a>
    </div>
    <form method="POST" action="{{ route('admin.pages.store') }}" class="card p-5 md:p-7 space-y-5 max-w-4xl">
        @csrf
        <div class="grid gap-4 md:grid-cols-2">
            <div><label class="label mb-1.5" for="title">عنوان صفحه <span class="text-danger">*</span></label><input id="title" name="title" value="{{ old('title') }}" required class="input">@error('title')<p class="mt-1 text-xs text-danger">{{ $message }}</p>@enderror</div>
            <div><label class="label mb-1.5" for="slug">نامک (اختیاری — لاتین، بدون فاصله)</label><input id="slug" name="slug" value="{{ old('slug') }}" class="input" dir="ltr" placeholder="my-page">@error('slug')<p class="mt-1 text-xs text-danger">{{ $message }}</p>@enderror</div>
            <div><label class="label mb-1.5" for="template">قالب</label><select id="template" name="template" class="input">@foreach($templates as $k => $v)<option value="{{ $k }}" @selected(old('template', 'default') === $k)>{{ $v }}</option>@endforeach</select></div>
            <div><label class="label mb-1.5" for="status">وضعیت</label><select id="status" name="status" class="input">@foreach(['draft' => 'پیش‌نویس', 'published' => 'منتشرشده', 'scheduled' => 'زمان‌بندی‌شده'] as $k => $v)<option value="{{ $k }}" @selected(old('status', 'draft') === $k)>{{ $v }}</option>@endforeach</select></div>
        </div>
        <div><label class="label mb-1.5" for="excerpt">خلاصه (برای کارت‌ها و سئو)</label><textarea id="excerpt" name="excerpt" rows="2" class="input" maxlength="500">{{ old('excerpt') }}</textarea></div>
        <div><label class="label mb-1.5" for="content">محتوای متنی (برای قالب حقوقی / متنی و بخش‌های بدون بلوک)</label><textarea id="content" name="content" rows="10" class="input font-mono text-sm leading-7" data-richtext>{{ old('content') }}</textarea></div>
        <div class="grid gap-4 md:grid-cols-2">
            <div><label class="label mb-1.5" for="published_at">تاریخ انتشار (برای زمان‌بندی)</label><input id="published_at" type="datetime-local" name="published_at" value="{{ old('published_at') }}" class="input" dir="ltr"></div>
            <div><label class="label mb-1.5" for="meta_title">عنوان سئو</label><input id="meta_title" name="meta_title" value="{{ old('meta_title') }}" class="input"></div>
        </div>
        <div><label class="label mb-1.5" for="meta_description">توضیح متا</label><textarea id="meta_description" name="meta_description" rows="2" class="input" maxlength="500">{{ old('meta_description') }}</textarea></div>
        <div class="grid gap-4 md:grid-cols-2">
            <div><label class="label mb-1.5" for="og_image">آدرس تصویر اشتراک‌گذاری (OG)</label><input id="og_image" name="og_image" value="{{ old('og_image') }}" class="input" dir="ltr" placeholder="/storage/media/..."></div>
            <label class="flex items-center gap-2 text-sm cursor-pointer mt-7"><input type="checkbox" name="show_in_sitemap" value="1" class="checkbox" @checked(old('show_in_sitemap', true))> نمایش در نقشه سایت (sitemap)</label>
        </div>
        <div class="flex gap-3 pt-2 border-t border-line"><button class="btn btn-primary">ایجاد صفحه</button><a href="{{ route('admin.pages.index') }}" class="btn btn-ghost">انصراف</a></div>
    </form>
@endsection
