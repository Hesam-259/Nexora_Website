@extends('layouts.public')

@section('content')
    <section class="container-x py-20">
        <div class="card empty-state max-w-2xl mx-auto">
            <h1 class="text-2xl font-bold text-text mb-2">{{ $fallbackTitle }}</h1>
            <p>محتوای این صفحه هنوز از طریق پنل مدیریت تکمیل نشده است.</p>
            <a href="{{ route('home') }}" class="btn btn-secondary btn-sm mt-5">بازگشت به خانه</a>
        </div>
    </section>
@endsection
