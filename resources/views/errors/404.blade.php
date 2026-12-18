@extends('layouts.public')

@section('content')
    <section class="relative overflow-hidden py-24 sm:py-32">
        <div class="aurora"></div>
        <div class="container-x relative z-10 text-center max-w-xl">
            <p class="text-7xl sm:text-9xl font-extrabold bg-clip-text text-transparent" style="background-image: linear-gradient(120deg, var(--primary-2), var(--accent));">۴۰۴</p>
            <h1 class="mt-4 text-2xl sm:text-3xl font-extrabold">صفحه مورد نظر پیدا نشد</h1>
            <p class="mt-3 text-sm text-muted leading-7">ممکن است آدرس تغییر کرده باشد یا صفحه حذف شده باشد. از طریق دکمه‌های زیر ادامه دهید.</p>
            <div class="mt-7 flex flex-wrap justify-center gap-2">
                <a href="{{ route('home') }}" class="btn btn-primary">صفحه اصلی</a>
                <a href="{{ route('products.index') }}" class="btn btn-secondary">محصولات</a>
                <a href="{{ route('support.index') }}" class="btn btn-ghost">پشتیبانی</a>
            </div>
        </div>
    </section>
@endsection
