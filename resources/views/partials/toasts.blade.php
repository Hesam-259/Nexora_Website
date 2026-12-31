<script nonce="{{ $cspNonce ?? '' }}">
    window.__flash = {
        success: @json(session('success')),
        error: @json(session('error') ?? ($errors->any() ? $errors->first() : null)),
    };
</script>
<div x-data class="fixed bottom-4 inset-inline-start-4 z-[100] flex flex-col gap-2 w-[min(22rem,calc(100vw-2rem))]" style="inset-inline-start: 1rem;" aria-live="polite">
    <template x-for="item in $store.toast.items" :key="item.id">
        <div x-transition class="alert flex items-start justify-between gap-3 shadow-lg backdrop-blur-xl" :class="item.type === 'error' ? 'alert-error' : 'alert-success'" style="background-color: var(--bg-2);">
            <span x-text="item.message" class="leading-6"></span>
            <button type="button" @click="$store.toast.remove(item.id)" aria-label="بستن" class="opacity-70 hover:opacity-100"><x-icon name="close" class="w-4 h-4" /></button>
        </div>
    </template>
</div>
