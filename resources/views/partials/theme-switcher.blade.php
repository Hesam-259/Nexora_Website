<div x-data="themeSwitcher" class="relative" @click.outside="open = false">
    <button type="button" class="btn btn-ghost btn-sm gap-1.5" @click="open = !open" :aria-expanded="open" aria-label="انتخاب پوسته">
        <span x-show="$store.theme.current === 'dark'"><x-icon name="moon" class="w-4 h-4" /></span>
        <span x-show="$store.theme.current === 'light'"><x-icon name="sun" class="w-4 h-4" /></span>
        <span x-show="$store.theme.current === 'nexora'"><x-icon name="sparkle" class="w-4 h-4" /></span>
        <span class="hidden sm:inline">پوسته</span>
    </button>
    <div x-show="open" x-transition.origin.top.left x-cloak class="absolute inset-inline-end-0 mt-2 w-44 card-glass p-1.5 z-50" style="inset-inline-end: 0;">
        <template x-for="t in themes" :key="t.key">
            <button type="button" class="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-sm hover:bg-surface2 text-start" :class="$store.theme.current === t.key ? 'text-primary2 font-bold' : ''" @click="$store.theme.set(t.key); open = false">
                <span x-text="t.icon"></span>
                <span x-text="t.label"></span>
                <span x-show="$store.theme.current === t.key" class="ms-auto"><x-icon name="check" class="w-4 h-4" /></span>
            </button>
        </template>
    </div>
</div>
