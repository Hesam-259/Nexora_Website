@extends('layouts.customer')

@section('content')
    <div class="grid gap-5 xl:grid-cols-2 items-start">
        <form method="POST" action="{{ route('dashboard.profile.update') }}" class="card p-6 space-y-4">
            @csrf @method('PUT')
            <h2 class="font-bold text-lg">اطلاعات شخصی</h2>
            <div class="grid gap-4 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <label for="name" class="label mb-1.5">نام و نام خانوادگی</label>
                    <input id="name" name="name" value="{{ old('name', auth()->user()->name) }}" required class="input">
                    @error('name')<p class="mt-1 text-xs text-danger">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="email" class="label mb-1.5">ایمیل</label>
                    <input id="email" type="email" name="email" value="{{ old('email', auth()->user()->email) }}" required class="input" dir="ltr">
                    @error('email')<p class="mt-1 text-xs text-danger">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="phone" class="label mb-1.5">شماره تماس</label>
                    <input id="phone" name="phone" value="{{ old('phone', auth()->user()->phone) }}" class="input" dir="ltr" inputmode="tel">
                    @error('phone')<p class="mt-1 text-xs text-danger">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="province" class="label mb-1.5">استان</label>
                    <input id="province" name="province" value="{{ old('province', auth()->user()->province) }}" class="input">
                </div>
                <div>
                    <label for="city" class="label mb-1.5">شهر</label>
                    <input id="city" name="city" value="{{ old('city', auth()->user()->city) }}" class="input">
                </div>
                <div>
                    <label for="postal_code" class="label mb-1.5">کدپستی</label>
                    <input id="postal_code" name="postal_code" value="{{ old('postal_code', auth()->user()->postal_code) }}" class="input" dir="ltr">
                </div>
                <div class="sm:col-span-2">
                    <label for="address" class="label mb-1.5">نشانی</label>
                    <textarea id="address" name="address" rows="2" class="input">{{ old('address', auth()->user()->address) }}</textarea>
                </div>
            </div>
            <button class="btn btn-primary">ذخیره اطلاعات</button>
        </form>

        <div class="space-y-5">
            <form method="POST" action="{{ route('dashboard.password.update') }}" class="card p-6 space-y-4">
                @csrf @method('PUT')
                <h2 class="font-bold text-lg">تغییر رمز عبور</h2>
                <div>
                    <label for="current_password" class="label mb-1.5">رمز عبور فعلی</label>
                    <input id="current_password" type="password" name="current_password" required class="input" dir="ltr" autocomplete="current-password">
                    @error('current_password')<p class="mt-1 text-xs text-danger">{{ $message }}</p>@enderror
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="password" class="label mb-1.5">رمز عبور جدید</label>
                        <input id="password" type="password" name="password" required class="input" dir="ltr" autocomplete="new-password">
                        @error('password')<p class="mt-1 text-xs text-danger">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="password_confirmation" class="label mb-1.5">تکرار رمز جدید</label>
                        <input id="password_confirmation" type="password" name="password_confirmation" required class="input" dir="ltr" autocomplete="new-password">
                    </div>
                </div>
                <button class="btn btn-secondary">تغییر رمز عبور</button>
            </form>

            <div class="card p-6 space-y-4">
                <h2 class="font-bold text-lg">نشانی‌های ذخیره‌شده</h2>
                @forelse($addresses as $addr)
                    <div class="rounded-xl border border-line p-4 text-sm flex items-start justify-between gap-3">
                        <div>
                            <p class="font-bold">{{ $addr->title ?: 'نشانی' }} — {{ $addr->recipient_name }} <bdi dir="ltr">{{ $addr->phone }}</bdi></p>
                            <p class="text-muted mt-1 leading-6">{{ $addr->province }} {{ $addr->city }} — {{ $addr->address }}</p>
                        </div>
                        <form method="POST" action="{{ route('dashboard.addresses.delete', $addr->id) }}" onsubmit="return confirm('این نشانی حذف شود؟')">@csrf @method('DELETE')<button class="btn btn-ghost btn-xs text-danger">حذف</button></form>
                    </div>
                @empty
                    <p class="text-sm text-muted">هنوز نشانی ذخیره نکرده‌اید.</p>
                @endforelse
                <details class="rounded-xl border border-line p-4">
                    <summary class="cursor-pointer text-sm font-bold">افزودن نشانی جدید</summary>
                    <form method="POST" action="{{ route('dashboard.addresses.store') }}" class="mt-4 space-y-3">
                        @csrf
                        <div class="grid gap-3 sm:grid-cols-2">
                            <input name="title" placeholder="عنوان (خانه، محل کار...)" class="input input-sm">
                            <input name="recipient_name" placeholder="نام گیرنده *" required class="input input-sm">
                            <input name="phone" placeholder="شماره تماس *" required class="input input-sm" dir="ltr">
                            <input name="province" placeholder="استان" class="input input-sm">
                            <input name="city" placeholder="شهر *" required class="input input-sm">
                            <input name="postal_code" placeholder="کدپستی" class="input input-sm" dir="ltr">
                        </div>
                        <textarea name="address" placeholder="نشانی کامل *" required rows="2" class="input input-sm"></textarea>
                        <button class="btn btn-secondary btn-sm">ذخیره نشانی</button>
                    </form>
                </details>
            </div>
        </div>
    </div>
@endsection
