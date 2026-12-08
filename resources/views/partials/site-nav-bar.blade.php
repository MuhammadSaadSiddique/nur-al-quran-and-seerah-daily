@php
    $tone = $tone ?? 'app';
    $marketing = $tone === 'marketing';
    $linkClass = $marketing
        ? 'shrink-0 px-3 py-2 rounded-xl text-sm font-medium transition-colors'
        : 'shrink-0 px-3 py-2 rounded-xl text-sm font-bold transition-all';
    $linkIdle = $marketing
        ? 'text-slate-300 hover:text-gold-400'
        : 'text-emerald-100 hover:text-white hover:bg-white/10';
    $linkActive = $marketing
        ? 'text-gold-400'
        : 'bg-white/20 text-white';
@endphp
<nav class="hidden md:flex flex-1 min-w-0 items-center gap-1 overflow-visible">
    @foreach($primaryNav as $item)
        <a href="{{ route($item['route']) }}"
            class="{{ $linkClass }} {{ $navIsActive($item) ? $linkActive : $linkIdle }}">
            {{ $item['label'] }}
        </a>
    @endforeach
    @if(count($moreNav))
        <div class="relative shrink-0" x-data="{ open: false, panelStyle: '' }" @keydown.escape.window="open = false">
            <button type="button" x-ref="moreBtn" @click="
                    const rect = $refs.moreBtn.getBoundingClientRect();
                    const width = 224;
                    const limit = document.documentElement.clientWidth;
                    const left = Math.max(12, Math.min(rect.right - width, limit - width - 12));
                    panelStyle = `top:${Math.round(rect.bottom + 8)}px;left:${Math.round(left)}px`;
                    open = !open;
                "
                :aria-expanded="open.toString()"
                class="{{ $linkClass }} {{ $moreIsActive ? $linkActive : $linkIdle }}">
                More
            </button>
            <template x-teleport="body">
                <div x-show="open" x-cloak class="fixed inset-0 z-[80]" @click="open = false">
                    <div @click.stop
                        class="absolute w-56 max-h-[70vh] overflow-y-auto bg-white rounded-2xl shadow-2xl border border-slate-100 py-2 text-slate-900"
                        :style="panelStyle">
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
    @endif
</nav>
