@extends('layouts.admin')

@section('title', $title)

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-3 mb-6">
        <div>
            <h1 class="text-2xl font-bold">{{ $title }}</h1>
            <p class="text-sm text-muted mt-1">مدیریت {{ $title }} — مجموع {{ fa_num($items->total()) }} مورد</p>
        </div>
        <div class="flex items-center gap-2">
            @if(count($searchable))
                <form method="GET" class="flex items-center gap-2">
                    <input type="search" name="q" value="{{ request('q') }}" placeholder="جستجو..." class="input input-sm w-48" aria-label="جستجو">
                    <button class="btn btn-ghost btn-sm">جستجو</button>
                </form>
            @endif
            <a href="{{ route('admin.'.$route.'.create') }}" class="btn btn-primary btn-sm">+ افزودن</a>
        </div>
    </div>

    <div class="card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="table">
                <thead>
                    <tr>
                        <th>#</th>
                        @foreach($columns as $label)
                            <th>{{ $label }}</th>
                        @endforeach
                        <th class="text-end">عملیات</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($items as $item)
                        <tr>
                            <td class="text-muted text-xs">{{ fa_num($item->id) }}</td>
                            @foreach($columns as $key => $label)
                                <td>
                                    @php $val = data_get($item, $key); @endphp
                                    @if(is_bool($val))
                                        <span class="badge {{ $val ? 'badge-success' : 'badge-muted' }}">{{ $val ? 'فعال' : 'غیرفعال' }}</span>
                                    @elseif($key === 'image' || $key === 'cover_image' || $key === 'avatar')
                                        @if($val)
                                            <img src="{{ str_starts_with($val, 'http') ? $val : asset('storage/'.$val) }}" alt="" class="w-12 h-9 object-cover rounded-md border border-line">
                                        @else — @endif
                                    @elseif($val instanceof \DateTimeInterface)
                                        {{ jalali($val) }}
                                    @elseif(is_string($val) && str_ends_with($key, '_at') && $val)
                                        {{ jalali($val) }}
                                    @else
                                        {{ \Illuminate\Support\Str::limit((string) ($val ?? '—'), 60) }}
                                    @endif
                                </td>
                            @endforeach
                            <td>
                                <div class="flex items-center justify-end gap-1">
                                    <a href="{{ route('admin.'.$route.'.edit', $item) }}" class="btn btn-ghost btn-xs">ویرایش</a>
                                    <form method="POST" action="{{ route('admin.'.$route.'.destroy', $item) }}" onsubmit="return confirm('آیا از حذف این مورد مطمئن هستید؟')">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-ghost btn-xs text-danger">حذف</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ count($columns) + 2 }}">
                                <div class="empty-state">
                                    <p class="font-medium">هنوز موردی ثبت نشده است</p>
                                    <p class="text-sm text-muted mt-1">با دکمه «افزودن» اولین مورد را ایجاد کنید.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div class="mt-4">{{ $items->links() }}</div>
@endsection
