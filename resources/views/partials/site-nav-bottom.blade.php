<div class="md:hidden" x-data="{ mobileMore: false }" @keydown.escape.window="mobileMore = false">
    <div class="mobile-bottom-nav fixed bottom-0 left-0 right-0 bg-white border-t border-slate-200 flex justify-around p-2 z-50">
        @foreach($primaryNav as $item)
            <a href="{{ route($item['route']) }}"
                class="flex flex-col items-center px-0.5 py-1.5 flex-1 min-w-0 transition-colors {{ $navIsActive($item) ? 'text-emerald-600' : 'text-slate-400' }}">
                <svg class="w-5 h-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                    stroke-width="{{ $navIsActive($item) ? '2.5' : '2' }}">
                    <path stroke-linecap="round" stroke-linejoin="round" d="{{ $item['icon'] }}" />
                </svg>
                <span class="text-[9px] mt-1 font-bold leading-tight text-center">{{ $item['label'] }}</span>
            </a>
        @endforeach
        <button type="button" @click="mobileMore = true"
            class="flex flex-col items-center px-0.5 py-1.5 flex-1 min-w-0 transition-colors {{ $moreIsActive ? 'text-emerald-600' : 'text-slate-400' }}">
            <svg class="w-5 h-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="{{ $moreIsActive ? '2.5' : '2' }}">
                <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h.01M12 12h.01M19 12h.01M6 12a1 1 0 11-2 0 1 1 0 012 0zm7 0a1 1 0 11-2 0 1 1 0 012 0zm7 0a1 1 0 11-2 0 1 1 0 012 0z" />
            </svg>
            <span class="text-[9px] mt-1 font-bold leading-tight text-center">More</span>
        </button>
    </div>
    <template x-teleport="body">
        <div x-show="mobileMore" x-cloak @click="mobileMore = false" class="fixed inset-0 z-[80] bg-slate-900/40 md:hidden">
            <div @click.stop class="absolute bottom-0 left-0 right-0 bg-white rounded-t-3xl shadow-2xl max-h-[70vh] overflow-y-auto px-3 pt-3 pb-8">
                <div class="flex items-center justify-between px-2 pb-2">
                    <p class="text-sm font-black text-slate-900">More</p>
                    <button type="button" @click="mobileMore = false" class="text-xs font-black uppercase tracking-widest text-slate-500">Close</button>
                </div>
                @foreach($moreNav as $item)
                    <a href="{{ route($item['route']) }}"
                        class="flex items-center gap-3 px-3 py-3 rounded-2xl text-sm font-bold {{ $navIsActive($item) ? 'bg-emerald-50 text-emerald-700' : 'text-slate-700' }}">
                        <svg class="w-5 h-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="{{ $item['icon'] }}" />
                        </svg>
                        {{ $item['label'] }}
                    </a>
                @endforeach
                <a href="{{ route('donate') }}" class="flex items-center gap-3 px-3 py-3 rounded-2xl text-sm font-bold text-emerald-700">
                    Support Us
                </a>
            </div>
        </div>
    </template>
</div>
