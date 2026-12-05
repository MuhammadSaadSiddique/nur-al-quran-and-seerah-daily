<div class="-mx-4 -my-8 px-4 sm:px-6 py-8 sm:py-10 bg-[#051B14] text-[#E6F5EE] min-h-[70vh]"
    x-data="kidsQuran(@js(array_values($completedSurahs ?? [])))">
    <div class="max-w-5xl mx-auto space-y-6">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <a href="{{ route('kids.index') }}" class="text-sm font-black text-[#10B981]">← Games</a>
                <h1 class="text-4xl font-black mt-3">Read Quran</h1>
                <p class="text-[#A3C7B9] mt-2"><span x-text="done.length"></span> of 114 surahs marked read.</p>
            </div>
            <div class="w-full sm:w-64 h-3 rounded-full bg-[#0C271F] overflow-hidden">
                <div class="h-full bg-[#10B981]" :style="'width:' + Math.round(done.length / 114 * 100) + '%'"></div>
            </div>
        </div>

        @if(auth()->user()->kidsBand() === 'little')
            <a href="{{ route('lens.surah', 112) }}" class="block rounded-[28px] overflow-hidden bg-[#0C271F] border border-[#153F32]">
                <img src="{{ asset('images/kids/quran.jpg') }}" alt="" class="h-48 w-full object-cover">
                <span class="block p-5">
                    <span class="block text-3xl font-black">Al-Ikhlas</span>
                    <span class="block text-[#A3C7B9] mt-1">A short surah to read.</span>
                </span>
            </a>
        @endif

        <input x-model="query" type="search" placeholder="Find a surah"
            class="w-full rounded-2xl bg-[#0C271F] border border-[#153F32] px-4 py-3 font-bold text-[#E6F5EE] outline-none focus:border-[#10B981]">

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            @foreach($chapters as $chapter)
                @php
                    $haystack = strtolower($chapter['id'].' '.$chapter['name_simple'].' '.($chapter['translated_name']['name'] ?? ''));
                @endphp
                <div x-show='query === "" || @js($haystack).includes(query.toLowerCase())'
                    class="rounded-[24px] bg-[#0C271F] border border-[#153F32] p-4 flex items-center gap-3">
                    <a href="{{ route('lens.surah', $chapter['id']) }}" class="flex-1 min-w-0">
                        <p class="text-xs font-black text-[#10B981]">{{ $chapter['id'] }}</p>
                        <p class="text-xl font-black truncate">{{ $chapter['name_simple'] }}</p>
                        <p class="text-sm text-[#A3C7B9] truncate">{{ $chapter['name_arabic'] }} · {{ $chapter['verses_count'] }} verses</p>
                    </a>
                    <button type="button" @click="toggle({{ (int) $chapter['id'] }})"
                        class="shrink-0 rounded-full px-4 py-2 text-sm font-black"
                        :class="read({{ (int) $chapter['id'] }}) ? 'bg-[#10B981] text-[#022C22]' : 'bg-[#051B14] text-[#A7F3D0] border border-[#245D4B]'">
                        <span x-text="read({{ (int) $chapter['id'] }}) ? 'Read' : 'Mark read'"></span>
                    </button>
                </div>
            @endforeach
        </div>
        @if(empty($chapters))
            <p class="text-[#A3C7B9] font-bold">The surah list is not ready yet. Try again in a moment.</p>
        @endif
    </div>
</div>

@push('scripts')
    <script>
        function kidsQuran(saved) {
            return {
                done: (saved || []).map(Number),
                query: '',
                read(id) {
                    return this.done.includes(Number(id));
                },
                async toggle(surah) {
                    const token = document.querySelector('meta[name="csrf-token"]');
                    const response = await fetch(@js(route('reading.toggle-surah')), {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': token ? token.content : '',
                        },
                        body: JSON.stringify({ surah: surah }),
                    });
                    const data = await response.json();
                    if (!data.success) {
                        return;
                    }
                    if (data.is_read) {
                        if (!this.done.includes(surah)) {
                            this.done.push(surah);
                        }
                    } else {
                        this.done = this.done.filter(function (id) { return id !== surah; });
                    }
                },
            };
        }
    </script>
@endpush
