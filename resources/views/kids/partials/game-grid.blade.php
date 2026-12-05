@php
    $categoryLabels = $categoryLabels ?? [
        'LETTERS' => 'Letters',
        'QAIDA & TAJWEED' => 'Qaida and tajweed',
        'DUAS & SALAH' => 'Duas and salah',
        'SEERAH' => 'Seerah',
        'ISLAM QUIZ' => 'Stories and quiz',
    ];
    $categoryImages = [
        'LETTERS' => 'letters.jpg',
        'QAIDA & TAJWEED' => 'quran.jpg',
        'DUAS & SALAH' => 'salah.jpg',
        'SEERAH' => 'quiz.jpg',
        'ISLAM QUIZ' => 'quiz.jpg',
    ];
    $groupedGames = collect($games)->groupBy('category');
@endphp
<div id="games" class="space-y-8">
    @foreach($groupedGames as $category => $items)
        <section class="space-y-3">
            <h3 class="text-sm font-black uppercase tracking-[0.18em] text-[#10B981]">{{ $categoryLabels[$category] ?? $category }}</h3>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                @foreach($items as $game)
                    @php
                        $photo = $game['slug'] === 'balloon-pop' ? 'play.jpg' : ($categoryImages[$game['category']] ?? 'quiz.jpg');
                    @endphp
                    <a href="{{ route('kids.play', $game['slug']) }}"
                        class="group rounded-[28px] overflow-hidden flex flex-col border hover:-translate-y-0.5 transition {{ $game['ink'] ? 'bg-[#084B38] border-[#10B981]/40 text-[#A7F3D0]' : 'bg-[#0C271F] border-[#153F32] text-[#E6F5EE]' }}">
                        <img src="{{ asset('images/kids/'.$photo) }}" alt="{{ $game['title'] }}. {{ $game['blurb'] }}" class="h-36 w-full object-cover">
                        <div class="p-5 flex flex-col flex-1">
                            <h2 class="text-2xl font-black leading-tight">{{ $game['title'] }}</h2>
                            <p class="text-sm mt-1 leading-snug {{ $game['ink'] ? 'text-[#A7F3D0]/80' : 'text-[#A3C7B9]' }}">{{ $game['blurb'] }}</p>
                            <span class="mt-4 inline-flex self-start rounded-full px-4 py-2 text-sm font-black {{ $game['ink'] ? 'bg-[#A7F3D0] text-[#022C22]' : 'bg-[#10B981] text-[#022C22]' }}">Play</span>
                        </div>
                    </a>
                @endforeach
            </div>
        </section>
    @endforeach
</div>
