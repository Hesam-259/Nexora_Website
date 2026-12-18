@extends('layouts.customer')

@section('content')
    <div class="space-y-5">
        @forelse($products as $product)
            <div class="card p-5">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h2 class="font-bold text-lg">{{ $product->name }}</h2>
                        <p class="text-xs text-muted mt-1">{{ $product->short_description }}</p>
                        <div class="mt-2 flex flex-wrap items-center gap-2">
                            @if($product->price_type === 'free')
                                <span class="badge badge-success">رایگان برای همه کاربران</span>
                            @elseif(isset($licenses[$product->id]) && $licenses[$product->id]->isValid())
                                <span class="badge badge-success"><x-icon name="shield" class="w-3.5 h-3.5" /> لایسنس فعال</span>
                                <code class="text-xs" dir="ltr">{{ $licenses[$product->id]->license_key }}</code>
                            @else
                                <span class="badge badge-warning">لایسنس فعال ندارید</span>
                            @endif
                        </div>
                    </div>
                    <a href="{{ route('products.show', $product) }}" class="btn btn-ghost btn-xs">صفحه محصول</a>
                </div>

                <div class="mt-5 space-y-3">
                    @forelse($product->versions as $version)
                        <div class="rounded-xl border border-line p-4" style="background: var(--surface-2);">
                            <div class="flex flex-wrap items-center justify-between gap-3">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="font-extrabold" dir="ltr">v{{ $version->version }}</span>
                                    <span class="badge {{ $version->channel === 'stable' ? 'badge-success' : 'badge-warning' }}">{{ $version->channel === 'stable' ? 'پایدار' : 'بتا' }}</span>
                                    @if($version->is_latest)<span class="badge badge-primary">آخرین نسخه</span>@endif
                                    <span class="text-xs text-muted">{{ $version->released_at ? jalali($version->released_at) : '' }}</span>
                                </div>
                                @if($version->has_file)
                                    <a href="{{ route('dashboard.downloads.download', $version) }}" class="btn btn-primary btn-sm"><x-icon name="download" class="w-4 h-4" /> دانلود ({{ fa_num(number_format($version->file_size / 1048576, 1)) }} مگابایت)</a>
                                @else
                                    <span class="badge badge-muted">فایل به‌زودی بارگذاری می‌شود</span>
                                @endif
                            </div>
                            @if($version->release_notes)<div class="prose-fa mt-3 text-sm text-muted">{!! $version->release_notes !!}</div>@endif
                            @if($version->system_requirements)<p class="mt-2 text-xs text-muted"><strong>مشخصات موردنیاز:</strong> {{ $version->system_requirements }}</p>@endif
                        </div>
                    @empty
                        <p class="text-sm text-muted">هنوز نسخه‌ای برای دانلود منتشر نشده است.</p>
                    @endforelse
                </div>
            </div>
        @empty
            <div class="card empty-state">
                <x-icon name="download" class="w-12 h-12 opacity-40" />
                <p class="mt-3 font-medium text-text">هنوز محصولی برای دانلود ندارید.</p>
                <p class="text-sm mt-1">با خرید محصولات نرم‌افزاری، نسخه‌ها و به‌روزرسانی‌ها در این بخش در دسترس قرار می‌گیرند.</p>
                <a href="{{ route('products.index') }}" class="btn btn-primary btn-sm mt-4">مشاهده محصولات</a>
            </div>
        @endforelse
    </div>
@endsection
