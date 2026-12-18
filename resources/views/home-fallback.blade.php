@extends('layouts.public')

@section('content')
    <section class="relative overflow-hidden py-20 border-b border-line">
        <div class="aurora"></div>
        <div class="container-x relative z-10 text-center">
            <h1 class="text-3xl sm:text-5xl font-extrabold leading-tight">نرم‌افزارهایی که کار کسب‌وکار را <span class="bg-clip-text text-transparent" style="background-image: linear-gradient(120deg, var(--primary-2), var(--accent));">ساده‌تر می‌کنند</span></h1>
            <p class="section-sub mx-auto mt-4">صفحه اصلی هنوز از پنل مدیریت تنظیم نشده است. در این فاصله محصولات ما را ببینید.</p>
            <a href="{{ route('products.index') }}" class="btn btn-primary btn-lg mt-7">مشاهده محصولات</a>
        </div>
    </section>
    <section class="py-14">
        <div class="container-x grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
            @foreach($featured as $product)
                <x-product-card :product="$product" />
            @endforeach
        </div>
    </section>
@endsection
