@extends('layouts.admin')

@section('title', $title)

@section('content')
    <div class="flex items-center justify-between gap-3 mb-6">
        <div>
            <h1 class="text-2xl font-bold">{{ $title }}</h1>
            <p class="text-sm text-muted mt-1">{{ $formTitle }}</p>
        </div>
        <a href="{{ route('admin.'.$route.'.index') }}" class="btn btn-ghost btn-sm">→ بازگشت به فهرست</a>
    </div>

    <form method="POST" action="{{ $item ? route('admin.'.$route.'.update', $item) : route('admin.'.$route.'.store') }}" enctype="multipart/form-data" class="card p-5 md:p-7 max-w-4xl space-y-5">
        @csrf
        @if($item) @method('PUT') @endif

        @foreach($fields as $name => $field)
            @php
                $type = $field['type'] ?? 'text';
                $value = old($name, $item?->{$name});
                $id = 'f_'.$name;
                $required = in_array('required', $field['rules'] ?? []) && ! $item ? 'required' : (in_array('required', $field['rules'] ?? []) ? 'required' : '');
            @endphp
            <div class="{{ in_array($type, ['textarea', 'richtext']) ? '' : 'grid md:grid-cols-[220px_1fr] gap-2 md:gap-4 items-start' }}">
                @if($type === 'checkbox')
                    <label class="flex items-center gap-3 cursor-pointer md:col-start-2">
                        <input type="checkbox" name="{{ $name }}" value="1" @checked($value) class="checkbox">
                        <span class="font-medium">{{ $field['label'] ?? $name }}</span>
                    </label>
                @else
                    <label for="{{ $id }}" class="label md:pt-2.5">{{ $field['label'] ?? $name }} @if($required)<span class="text-danger">*</span>@endif</label>
                    <div class="space-y-2">
                        @if($type === 'textarea')
                            <textarea id="{{ $id }}" name="{{ $name }}" rows="{{ $field['rows'] ?? 4 }}" class="input" @if($field['placeholder'] ?? false) placeholder="{{ $field['placeholder'] }}" @endif>{{ $value }}</textarea>
                        @elseif($type === 'richtext')
                            <textarea id="{{ $id }}" name="{{ $name }}" rows="12" class="input font-mono text-sm leading-7" data-richtext>{{ $value }}</textarea>
                            <p class="text-xs text-muted">ویرایشگر HTML امن: تگ‌های متنی و لینک پشتیبانی می‌شوند و کدهای ناامن حذف می‌شوند.</p>
                        @elseif($type === 'select')
                            <select id="{{ $id }}" name="{{ $name }}" class="input">
                                @if($field['nullable'] ?? true)<option value="">— انتخاب کنید —</option>@endif
                                @foreach($field['options'] ?? [] as $optValue => $optLabel)
                                    <option value="{{ $optValue }}" @selected((string) $value === (string) $optValue)>{{ $optLabel }}</option>
                                @endforeach
                            </select>
                        @elseif($type === 'image')
                            <input id="{{ $id }}" type="file" name="{{ $name }}" accept="image/*" class="input file:input pt-1.5">
                            @if($value)
                                <img src="{{ str_starts_with($value, 'http') ? $value : asset('storage/'.$value) }}" alt="" class="h-24 rounded-lg border border-line">
                            @endif
                        @elseif($type === 'file')
                            <input id="{{ $id }}" type="file" name="{{ $name }}" class="input pt-1.5">
                            @if($value)<p class="text-xs text-muted">فایل فعلی: <bdi dir="ltr">{{ $value }}</bdi></p>@endif
                        @elseif($type === 'datetime')
                            <input id="{{ $id }}" type="datetime-local" name="{{ $name }}" value="{{ $value ? \Carbon\Carbon::parse($value)->format('Y-m-d\TH:i') : '' }}" class="input" dir="ltr">
                        @elseif($type === 'date')
                            <input id="{{ $id }}" type="date" name="{{ $name }}" value="{{ $value ? \Carbon\Carbon::parse($value)->format('Y-m-d') : '' }}" class="input" dir="ltr">
                        @else
                            <input id="{{ $id }}" type="{{ $type === 'color' ? 'color' : $type }}" name="{{ $name }}" value="{{ $value }}" class="input" @if(in_array($type, ['email', 'url', 'number', 'color'])) dir="ltr" @endif @if($field['placeholder'] ?? false) placeholder="{{ $field['placeholder'] }}" @endif>
                        @endif
                        @if($field['help'] ?? false)<p class="text-xs text-muted">{{ $field['help'] }}</p>@endif
                    </div>
                @endif
            </div>
        @endforeach

        <div class="flex items-center gap-3 pt-2 border-t border-line">
            <button type="submit" class="btn btn-primary">{{ $item ? 'ذخیره تغییرات' : 'ایجاد' }}</button>
            <a href="{{ route('admin.'.$route.'.index') }}" class="btn btn-ghost">انصراف</a>
        </div>
    </form>
@endsection
