@extends('layouts.public')

@section('content')
    <section class="relative overflow-hidden py-12 sm:py-16 border-b border-line">
        <div class="aurora opacity-60"></div>
        <div class="container-x relative z-10 max-w-3xl">
            <nav class="text-xs text-muted mb-4"><a href="{{ route('home') }}" class="hover:text-text">خانه</a><span class="mx-1.5">/</span><span>بازخورد</span></nav>
            <h1 class="text-3xl sm:text-4xl font-extrabold tracking-tight">بازخورد، پیشنهاد و انتقاد</h1>
            <p class="section-sub">هر پیشنهاد، انتقاد یا گزارش خطا به ما کمک می‌کند محصولات بهتری بسازیم. برای پیگیری، کد رهگیری دریافت می‌کنید.</p>
        </div>
    </section>

    <section class="py-10 sm:py-14">
        <div class="container-x max-w-3xl">
            <form method="POST" action="{{ route('feedback.store') }}" enctype="multipart/form-data" class="card p-6 sm:p-8 space-y-5" novalidate>
                @csrf
                <div class="hidden" aria-hidden="true"><input type="text" name="website" tabindex="-1" autocomplete="off"></div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="f_type" class="label mb-1.5">نوع بازخورد <span class="text-danger">*</span></label>
                        <select id="f_type" name="type" class="input" required>
                            @foreach($types as $key => $label)
                                <option value="{{ $key }}" @selected(old('type') === $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                        @error('type')<p class="mt-1 text-xs text-danger">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="f_product" class="label mb-1.5">محصول مرتبط (اختیاری)</label>
                        <select id="f_product" name="product_id" class="input">
                            <option value="">— عمومی —</option>
                            @foreach($products as $p)
                                <option value="{{ $p->id }}" @selected((string) old('product_id') === (string) $p->id)>{{ $p->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div>
                    <label for="f_subject" class="label mb-1.5">موضوع <span class="text-danger">*</span></label>
                    <input id="f_subject" name="subject" value="{{ old('subject') }}" required maxlength="250" class="input">
                    @error('subject')<p class="mt-1 text-xs text-danger">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="f_body" class="label mb-1.5">متن بازخورد <span class="text-danger">*</span></label>
                    <textarea id="f_body" name="body" rows="7" required class="input">{{ old('body') }}</textarea>
                    @error('body')<p class="mt-1 text-xs text-danger">{{ $message }}</p>@enderror
                </div>
                @guest
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="f_name" class="label mb-1.5">نام شما <span class="text-danger">*</span></label>
                            <input id="f_name" name="name" value="{{ old('name') }}" required class="input" autocomplete="name">
                            @error('name')<p class="mt-1 text-xs text-danger">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label for="f_email" class="label mb-1.5">ایمیل <span class="text-danger">*</span></label>
                            <input id="f_email" type="email" name="email" value="{{ old('email') }}" required class="input" dir="ltr" autocomplete="email">
                            @error('email')<p class="mt-1 text-xs text-danger">{{ $message }}</p>@enderror
                        </div>
                    </div>
                    <p class="text-xs text-muted">ایمیل شما فقط برای پیگیری همین بازخورد استفاده می‌شود. <a href="{{ route('login') }}" class="text-primary2 underline">ورود به حساب</a></p>
                @endguest
                <div>
                    <label for="f_att" class="label mb-1.5">پیوست (اختیاری — حداکثر ۳ فایل، هر کدام تا ۸ مگابایت)</label>
                    <input id="f_att" type="file" name="attachments[]" multiple class="input pt-1.5" accept=".jpg,.jpeg,.png,.webp,.pdf,.zip,.txt,.log,.csv">
                    @error('attachments')<p class="mt-1 text-xs text-danger">{{ $message }}</p>@enderror
                    @error('attachments.*')<p class="mt-1 text-xs text-danger">{{ $message }}</p>@enderror
                </div>
                <div class="flex flex-wrap items-center gap-3">
                    <button type="submit" class="btn btn-primary">ثبت بازخورد <x-icon name="arrow-left" class="w-4 h-4" /></button>
                    <span class="text-xs text-muted">شما اطلاعات خصوصی‌تان نمایش داده نمی‌شود.</span>
                </div>
            </form>
        </div>
    </section>
@endsection
