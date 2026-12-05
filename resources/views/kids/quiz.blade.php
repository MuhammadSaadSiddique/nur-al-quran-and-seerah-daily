<div class="-mx-4 -my-8 px-4 sm:px-6 py-8 sm:py-10 bg-[#051B14] text-[#E6F5EE] min-h-[70vh]">
    <div class="max-w-3xl mx-auto space-y-6">
        <div>
            <a href="{{ route('kids.index') }}" class="text-sm font-black text-[#10B981]">← Games</a>
            <h1 class="text-4xl font-black mt-3">Quiz time</h1>
            <p class="text-[#A3C7B9] mt-2">Twenty easy questions. Finish the round, then pick another activity.</p>
        </div>

        <form method="POST" action="{{ route('quiz.para') }}" class="rounded-[28px] bg-[#10B981] text-[#022C22] p-6 space-y-3">
            @csrf
            <input type="hidden" name="para" value="30">
            <input type="hidden" name="difficulty" value="Easy">
            <input type="hidden" name="quantity" value="20">
            <p class="text-sm font-black uppercase tracking-widest">Juz Amma</p>
            <h2 class="text-3xl font-black">Short surahs</h2>
            <p class="font-bold">Questions from the last part of the Quran.</p>
            <button class="mt-2 rounded-full bg-[#022C22] text-[#A7F3D0] px-6 py-3 font-black">Start quiz</button>
        </form>

        @if($quranThemes->isNotEmpty())
            <form method="POST" action="{{ route('quiz.theme') }}" class="rounded-[28px] bg-[#0C271F] border border-[#153F32] p-6 space-y-4">
                @csrf
                <input type="hidden" name="difficulty" value="Easy">
                <input type="hidden" name="quantity" value="20">
                <h2 class="text-2xl font-black">Quran theme</h2>
                <select name="theme_id" required class="w-full rounded-2xl bg-[#051B14] border border-[#245D4B] px-4 py-3 font-bold text-[#E6F5EE]">
                    <option value="">Choose a theme</option>
                    @foreach($quranThemes as $theme)
                        <option value="{{ $theme->id }}">{{ $theme->name }}</option>
                    @endforeach
                </select>
                <button class="rounded-full bg-[#10B981] text-[#022C22] px-6 py-3 font-black">Start quiz</button>
            </form>
        @endif

        @if($seerahThemes->isNotEmpty())
            <form method="POST" action="{{ route('quiz.theme') }}" class="rounded-[28px] bg-[#0C271F] border border-[#153F32] p-6 space-y-4">
                @csrf
                <input type="hidden" name="difficulty" value="Easy">
                <input type="hidden" name="quantity" value="20">
                <h2 class="text-2xl font-black">Seerah theme</h2>
                <select name="theme_id" required class="w-full rounded-2xl bg-[#051B14] border border-[#245D4B] px-4 py-3 font-bold text-[#E6F5EE]">
                    <option value="">Choose a theme</option>
                    @foreach($seerahThemes as $theme)
                        <option value="{{ $theme->id }}">{{ $theme->name }}</option>
                    @endforeach
                </select>
                <button class="rounded-full bg-[#FBBF24] text-[#022C22] px-6 py-3 font-black">Start quiz</button>
            </form>
        @endif
    </div>
</div>
