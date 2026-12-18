@extends('layouts.admin')

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-3 mb-6">
        <h1 class="text-2xl font-bold">{{ $role ? 'ویرایش نقش: '.$role->title : 'افزودن نقش' }}</h1>
        <a href="{{ route('admin.roles.index') }}" class="btn btn-ghost btn-sm">→ بازگشت به نقش‌ها</a>
    </div>
    <form method="POST" action="{{ $role ? route('admin.roles.update', $role) : route('admin.roles.store') }}" class="card p-6 md:p-8 space-y-5">
        @csrf
        @if($role) @method('PUT') @endif
        <div class="grid gap-4 sm:grid-cols-3">
            <div><label class="label mb-1.5" for="title">عنوان نقش <span class="text-danger">*</span></label><input id="title" name="title" value="{{ old('title', $role?->title) }}" required class="input">@error('title')<p class="mt-1 text-xs text-danger">{{ $message }}</p>@enderror</div>
            <div><label class="label mb-1.5" for="name">نامک (انگلیسی) <span class="text-danger">*</span></label><input id="name" name="name" value="{{ old('name', $role?->name) }}" required class="input" dir="ltr">@error('name')<p class="mt-1 text-xs text-danger">{{ $message }}</p>@enderror</div>
            <div><label class="label mb-1.5" for="description">توضیح</label><input id="description" name="description" value="{{ old('description', $role?->description) }}" class="input"></div>
        </div>

        <div>
            <p class="label mb-3">دسترسی‌ها</p>
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach($permissions as $group => $items)
                    <div class="rounded-xl border border-line p-4">
                        <p class="font-bold text-sm mb-2">{{ $group }}</p>
                        <div class="space-y-1.5">
                            @foreach($items as $perm)
                                <label class="flex items-center gap-2 text-sm cursor-pointer"><input type="checkbox" name="permissions[]" value="{{ $perm->id }}" class="checkbox" @checked(in_array($perm->id, old('permissions', $selected)))> {{ $perm->title }} <span class="text-[10px] text-muted" dir="ltr">({{ $perm->name }})</span></label>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>
            @error('permissions')<p class="mt-1 text-xs text-danger">{{ $message }}</p>@enderror
        </div>
        <div class="flex gap-3"><button class="btn btn-primary">{{ $role ? 'ذخیره تغییرات' : 'ایجاد نقش' }}</button><a href="{{ route('admin.roles.index') }}" class="btn btn-ghost">انصراف</a></div>
    </form>
@endsection
