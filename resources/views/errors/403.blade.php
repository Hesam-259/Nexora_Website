@extends('layouts.public')

@section('content')
    <section class="relative overflow-hidden py-24 sm:py-32">
        <div class="aurora"></div>
        <div class="container-x relative z-10 text-center max-w-xl">
            <p class="text-7xl sm:text-9xl font-extrabold bg-clip-text text-transparent" style="background-image: linear-gradient(120deg, var(--primary-2), var(--accent));">۴۰۳</p>
            <h1 class="mt-4 text-2xl sm:text-3xl font-extrabold">دسترسی غیرمجاز</h1>
            <p class="mt-3 text-sm text-muted leading-7">{{ $exception->getMessage() && ! str_contains($exception->getMessage(), 'This action is unauthorized') ? $exception->getMessage() : 'شما اجازه دسترسی به این بخش را ندارید.' }}</p>
            <div class="mt-7 flex flex-wrap justify-center gap-2">
                <a href="{{ route('home') }}" class="btn btn-primary">صفحه اصلی</a>
                @auth<a href="{{ route('dashboard.index') }}" class="btn btn-secondary">پنل کاربری</a>@else<a href="{{ route('login') }}" class="btn btn-secondary">ورود</a>@endauth
            </div>
        </div>
    </section>
@endsection
