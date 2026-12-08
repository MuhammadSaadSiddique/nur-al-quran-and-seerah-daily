<div class="md:hidden" x-data="{ open: false }" @keydown.escape.window="open = false">
    <button type="button" @click="open = !open" :aria-expanded="open.toString()"
        class="inline-flex items-center gap-2 px-3 py-2 text-sm font-medium text-slate-200 hover:text-gold-400"
        aria-label="Open menu">
        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
        </svg>
        Menu
    </button>
    <template x-teleport="body">
        <div x-show="open" x-cloak class="fixed inset-0 z-[80] bg-slate-900/40" @click="open = false">
            <div @click.stop
                class="absolute top-4 left-4 right-4 sm:left-auto sm:right-4 sm:w-72 max-h-[calc(100vh-2rem)] overflow-y-auto bg-white rounded-2xl shadow-2xl border border-slate-100 py-2 text-slate-900">
                <div class="flex items-center justify-between px-4 pb-2">
                    <p class="text-sm font-black text-slate-900">Menu</p>
                    <button type="button" @click="open = false" class="text-xs font-black uppercase tracking-widest text-slate-500">Close</button>
                </div>
                @foreach($primaryNav as $item)
                    <a href="{{ route($item['route']) }}"
                        class="block px-4 py-2.5 text-sm font-bold transition-colors {{ $navIsActive($item) ? 'bg-emerald-50 text-emerald-700' : 'text-slate-700 hover:bg-slate-50' }}">
                        {{ $item['label'] }}
                    </a>
                @endforeach
                @foreach($moreNav as $item)
                    <a href="{{ route($item['route']) }}"
                        class="block px-4 py-2.5 text-sm font-bold transition-colors {{ $navIsActive($item) ? 'bg-emerald-50 text-emerald-700' : 'text-slate-700 hover:bg-slate-50' }}">
                        {{ $item['label'] }}
                    </a>
                @endforeach
                <a href="{{ route('donate') }}"
                    class="block px-4 py-2.5 text-sm font-bold text-emerald-700 hover:bg-emerald-50 transition-colors border-t border-slate-100 mt-1">
                    Support Us
                </a>
            </div>
        </div>
    </template>
</div>
