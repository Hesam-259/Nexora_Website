@extends('layouts.public')

@section('content')
    <section class="container-x py-24 text-center max-w-xl">
        <p class="text-6xl font-extrabold text-warning">۴۲۹</p>
        <h1 class="mt-4 text-2xl font-extrabold">درخواست‌های زیاد</h1>
        <p class="mt-3 text-sm text-muted leading-7">تعداد درخواست‌های شما در زمان کوتاه زیاد بوده است. لطفاً کمی صبر کنید و دوباره تلاش کنید.</p>
        <a href="{{ route('home') }}" class="btn btn-primary mt-6">صفحه اصلی</a>
    </section>
@endsection
