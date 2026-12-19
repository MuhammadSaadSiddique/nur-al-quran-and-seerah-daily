@php
    $watchTitle = addslashes($lecture->title);
    $embedUrl = $lecture->embedUrl();
    $watchUrl = $lecture->watchUrl();
    $verseLink = $lecture->surah_number
        ? route('lens.verse', [$lecture->surah_number, $lecture->verse_number ?: 1])
        : null;
@endphp
<div class="bg-white rounded-3xl border border-slate-100 shadow-sm hover:shadow-md transition-all overflow-hidden flex flex-col justify-between">
    <div>
        <div class="relative bg-slate-900 aspect-video overflow-hidden group cursor-pointer"
             @if(!empty($useVideoModal))
             @click="currentVideoUrl = {{ \Illuminate\Support\Js::from($embedUrl) }}; currentRawVideoUrl = {{ \Illuminate\Support\Js::from($watchUrl) }}; currentVideoPlatform = 'youtube'; currentVideoTitle = {{ \Illuminate\Support\Js::from($lecture->title) }}; videoModalOpen = true"
             @else
             onclick="window.location.href='{{ route('lectures.show', $lecture->slug) }}'"
             @endif>
            <img src="{{ $lecture->thumbnailUrl() }}"
                 alt="{{ $lecture->title }}"
                 class="w-full h-full object-cover opacity-80 group-hover:scale-105 transition-transform duration-300">
            <div class="absolute inset-0 bg-black/30 group-hover:bg-black/10 transition-colors flex items-center justify-center">
                <div class="w-14 h-14 rounded-full bg-emerald-500/90 text-white flex items-center justify-center shadow-lg group-hover:scale-110 transition-transform">
                    <svg class="w-6 h-6 ml-1" fill="currentColor" viewBox="0 0 24 24">
                        <path d="M8 5v14l11-7z"/>
                    </svg>
                </div>
            </div>
            <span class="absolute top-3 left-3 bg-black/70 backdrop-blur-md text-white text-[10px] font-black uppercase tracking-widest px-3 py-1 rounded-full">
                Official lecture
            </span>
        </div>

        <div class="p-6 space-y-4">
            <div class="flex items-center justify-between gap-2 flex-wrap">
                @if($verseLink)
                    <a href="{{ $verseLink }}"
                       class="text-xs font-black uppercase tracking-wider text-emerald-700 bg-emerald-50 border border-emerald-200 px-3 py-1 rounded-full hover:bg-emerald-100 transition-colors">
                        {{ $lecture->scopeLabel() }}
                    </a>
                @endif
                <span class="text-[10px] font-black uppercase tracking-widest px-2.5 py-1 rounded-full bg-indigo-50 text-indigo-800">
                    {{ $lecture->topicLabel() }}
                </span>
            </div>

            <h3 class="font-black text-slate-900 text-lg leading-snug">
                <a href="{{ route('lectures.show', $lecture->slug) }}" class="hover:text-emerald-700">{{ $lecture->title }}</a>
            </h3>

            @if($lecture->description)
                <p class="text-slate-600 text-xs leading-relaxed line-clamp-4">
                    {{ $lecture->description }}
                </p>
            @endif

            <div class="text-[11px] text-slate-400 font-semibold flex items-center justify-between pt-2 border-t border-slate-50">
                <span>{{ $lecture->speaker?->name ?? $lecture->channel_name }}</span>
                <span>{{ $lecture->languageLabel() }}</span>
            </div>
        </div>
    </div>

    <div class="bg-slate-50/80 px-6 py-4 border-t border-slate-100 flex items-center justify-between gap-3">
        <span class="text-[10px] font-black uppercase tracking-widest text-emerald-700">Curated official channel</span>
        @if(!empty($useVideoModal))
            <button type="button"
                    @click="currentVideoUrl = {{ \Illuminate\Support\Js::from($embedUrl) }}; currentRawVideoUrl = {{ \Illuminate\Support\Js::from($watchUrl) }}; currentVideoPlatform = 'youtube'; currentVideoTitle = {{ \Illuminate\Support\Js::from($lecture->title) }}; videoModalOpen = true"
                    class="text-xs font-black text-indigo-700 bg-indigo-50 hover:bg-indigo-100 px-3 py-1.5 rounded-xl transition-colors">
                ▶ Watch
            </button>
        @else
            <a href="{{ route('lectures.show', $lecture->slug) }}"
               class="text-xs font-black text-indigo-700 bg-indigo-50 hover:bg-indigo-100 px-3 py-1.5 rounded-xl transition-colors">
                ▶ Watch
            </a>
        @endif
    </div>
</div>
