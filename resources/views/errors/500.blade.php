@extends('layouts.public')

@section('content')
    <section class="relative overflow-hidden py-24 sm:py-32">
        <div class="aurora"></div>
        <div class="container-x relative z-10 text-center max-w-xl">
            <p class="text-7xl sm:text-9xl font-extrabold bg-clip-text text-transparent" style="background-image: linear-gradient(120deg, var(--primary-2), var(--accent));">۵۰۰</p>
            <h1 class="mt-4 text-2xl sm:text-3xl font-extrabold">خطای غیرمنتظره در سرور</h1>
            <p class="mt-3 text-sm text-muted leading-7">مشکلی در پردازش درخواست شما پیش آمد. لطفاً چند لحظه بعد دوباره تلاش کنید. اگر مشکل ادامه داشت با پشتیبانی تماس بگیرید.</p>
            <div class="mt-7 flex flex-wrap justify-center gap-2">
                <a href="{{ route('home') }}" class="btn btn-primary">صفحه اصلی</a>
                <a href="{{ route('contact') }}" class="btn btn-secondary">تماس با ما</a>
            </div>
        </div>
    </section>
@endsection
