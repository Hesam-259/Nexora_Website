@props(['faqs', 'class' => ''])
<div class="space-y-3 {{ $class }}">
    @foreach($faqs as $faq)
        <details class="card group overflow-hidden" x-data="{ open: false }" @toggle="open = $el.open">
            <summary class="flex cursor-pointer list-none items-center justify-between gap-4 p-5 font-bold text-sm sm:text-base">
                <span>{{ $faq->question }}</span>
                <span class="shrink-0 text-muted transition-transform group-open:rotate-180"><x-icon name="chevron-down" class="w-5 h-5" /></span>
            </summary>
            <div class="px-5 pb-5 -mt-1 prose-fa text-sm text-muted">{!! $faq->answer !!}</div>
        </details>
    @endforeach
</div>
