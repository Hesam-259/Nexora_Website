@extends('layouts.customer')

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-3 mb-5">
        <p class="text-sm text-muted">{{ fa_num($notifications->total()) }} اعلان</p>
        @if($notifications->getCollection()->where('is_read', false)->count() > 0)
            <form method="POST" action="{{ route('dashboard.notifications.read-all') }}">@csrf<button class="btn btn-secondary btn-sm">علامت‌گذاری همه به‌عنوان خوانده‌شده</button></form>
        @endif
    </div>
    <div class="space-y-2">
        @forelse($notifications as $n)
            <form method="POST" action="{{ route('dashboard.notifications.read', $n->id) }}">
                @csrf
                <button class="card w-full flex items-start gap-3 p-4 text-start hover:border-primary/50 transition">
                    <span class="mt-2 h-2.5 w-2.5 rounded-full shrink-0" style="background: {{ $n->is_read ? 'var(--border)' : 'var(--primary)' }};"></span>
                    <span class="min-w-0 flex-1">
                        <span class="block text-sm {{ $n->is_read ? '' : 'font-bold' }}">{{ $n->title }}</span>
                        @if($n->body)<span class="block text-xs text-muted mt-1 leading-6">{{ $n->body }}</span>@endif
                        <span class="block text-[11px] text-muted mt-1">{{ jalali_datetime($n->created_at) }}</span>
                    </span>
                    @if($n->url)<span class="text-xs text-primary2 shrink-0">مشاهده ←</span>@endif
                </button>
            </form>
        @empty
            <div class="card empty-state"><x-icon name="bell" class="w-12 h-12 opacity-40" /><p class="mt-3">هنوز اعلانی ندارید.</p></div>
        @endforelse
    </div>
    <div class="mt-4">{{ $notifications->links() }}</div>
@endsection
