@extends('layouts.customer')

@section('content')
    @if($items->isEmpty())
        <div class="card empty-state">
            <x-icon name="heart" class="w-12 h-12 opacity-40" />
            <p class="mt-3 font-medium text-text">لیست علاقه‌مندی‌های شما خالی است.</p>
            <a href="{{ route('products.index') }}" class="btn btn-primary btn-sm mt-4">مشاهده محصولات</a>
        </div>
    @else
        <div class="grid gap-5 sm:grid-cols-2 xl:grid-cols-3">
            @foreach($items as $item)
                @if($item->product)
                    <div class="relative">
                        <x-product-card :product="$item->product" />
                        <form method="POST" action="{{ route('dashboard.wishlist.toggle', $item->product) }}" class="absolute top-3 inset-inline-end-3" style="inset-inline-end: 0.75rem;">
                            @csrf
                            <button class="btn btn-secondary btn-xs" title="حذف از علاقه‌مندی‌ها"><x-icon name="trash" class="w-3.5 h-3.5" /></button>
                        </form>
                    </div>
                @endif
            @endforeach
        </div>
        <div class="mt-6">{{ $items->links() }}</div>
    @endif
@endsection
