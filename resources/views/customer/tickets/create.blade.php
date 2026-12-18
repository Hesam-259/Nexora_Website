@extends('layouts.customer')

@section('content')
    <div class="mb-4"><a href="{{ route('dashboard.tickets.index') }}" class="text-sm text-muted hover:text-text">→ بازگشت به تیکت‌ها</a></div>
    <form method="POST" action="{{ route('dashboard.tickets.store') }}" enctype="multipart/form-data" class="card p-6 space-y-5 max-w-3xl" novalidate>
        @csrf
        <div>
            <label for="subject" class="label mb-1.5">موضوع <span class="text-danger">*</span></label>
            <input id="subject" name="subject" value="{{ old('subject') }}" required maxlength="250" class="input">
            @error('subject')<p class="mt-1 text-xs text-danger">{{ $message }}</p>@enderror
        </div>
        <div class="grid gap-4 sm:grid-cols-3">
            <div>
                <label for="category_id" class="label mb-1.5">دسته</label>
                <select id="category_id" name="category_id" class="input">
                    <option value="">— عمومی —</option>
                    @foreach($categories as $cat)<option value="{{ $cat->id }}" @selected((string) old('category_id') === (string) $cat->id)>{{ $cat->name }}</option>@endforeach
                </select>
            </div>
            <div>
                <label for="product_id" class="label mb-1.5">محصول مرتبط</label>
                <select id="product_id" name="product_id" class="input">
                    <option value="">— ندارد —</option>
                    @foreach($products as $p)<option value="{{ $p->id }}" @selected((string) old('product_id') === (string) $p->id)>{{ $p->name }}</option>@endforeach
                </select>
            </div>
            <div>
                <label for="priority" class="label mb-1.5">اولویت <span class="text-danger">*</span></label>
                <select id="priority" name="priority" class="input" required>
                    @foreach(config('nexora.ticket_priorities') as $key => $label)<option value="{{ $key }}" @selected(old('priority', 'normal') === $key)>{{ $label }}</option>@endforeach
                </select>
            </div>
        </div>
        <div>
            <label for="body" class="label mb-1.5">شرح مشکل <span class="text-danger">*</span></label>
            <textarea id="body" name="body" rows="7" required class="input" placeholder="مشکل را با جزئیات، مراحل بازتولید و در صورت امکان پیام خطا بنویسید...">{{ old('body') }}</textarea>
            @error('body')<p class="mt-1 text-xs text-danger">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="attachments" class="label mb-1.5">پیوست (حداکثر ۳ فایل، تا ۸ مگابایت)</label>
            <input id="attachments" type="file" name="attachments[]" multiple class="input pt-1.5" accept=".jpg,.jpeg,.png,.webp,.pdf,.zip,.txt,.log,.csv">
            @error('attachments')<p class="mt-1 text-xs text-danger">{{ $message }}</p>@enderror
            @error('attachments.*')<p class="mt-1 text-xs text-danger">{{ $message }}</p>@enderror
        </div>
        <button type="submit" class="btn btn-primary">ثبت تیکت</button>
    </form>
@endsection
