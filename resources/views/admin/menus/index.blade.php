@extends('layouts.admin')

@section('content')
    <div class="mb-6"><h1 class="text-2xl font-bold">منوها</h1><p class="text-sm text-muted mt-1">منوهای ناوبری سایت (سربرگ و پابرگ)</p></div>
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
        @forelse($menus as $menu)
            <div class="card p-5">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <h2 class="font-bold text-lg">{{ $menu->name }}</h2>
                        <p class="text-xs text-muted mt-1">نامک: <bdi dir="ltr">{{ $menu->slug }}</bdi> — {{ fa_num($menu->items_count) }} آیتم</p>
                    </div>
                    <span class="badge badge-muted">{{ $menu->location ?: 'عمومی' }}</span>
                </div>
                <a href="{{ route('admin.menus.edit', $menu) }}" class="btn btn-primary btn-sm mt-4">ویرایش آیتم‌های منو</a>
            </div>
        @empty
            <div class="card empty-state sm:col-span-2 xl:col-span-3"><p>منویی تعریف نشده است.</p></div>
        @endforelse
    </div>
@endsection
