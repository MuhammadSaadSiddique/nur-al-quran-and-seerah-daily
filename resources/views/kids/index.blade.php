@extends('layouts.app')
@section('title', 'Kids Games — The Eternal Echo')
@section('meta_description', 'Short games for children: Arabic letters, qaida, wudu, salah, duas, seerah, and gentle Islamic quizzes.')
@section('canonical', route('kids.index'))

@section('content')
    @php
        $band = $band ?? (auth()->user()->kidsBand());
        $letters = $letters ?? false;
        $name = auth()->user()->publicLabel();
    @endphp
    <div class="-mx-4 -my-8 px-4 sm:px-6 py-8 sm:py-10">
        <div class="max-w-6xl mx-auto space-y-8">
            @if($band === 'little' && !$letters)
                <div>
                    <h1 class="text-4xl sm:text-5xl font-black text-[#E6F5EE]">What will you do?</h1>
                    <p class="text-lg text-[#A3C7B9] mt-2">Hi {{ $name }}. Pick one.</p>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <a href="{{ route('kids.index', ['shelf' => 'letters']) }}" class="rounded-[28px] overflow-hidden bg-[#0C271F] border border-[#153F32] text-[#E6F5EE]">
                        <img src="{{ asset('images/kids/letters.jpg') }}" alt="" class="h-48 w-full object-cover">
                        <span class="block p-5">
                            <span class="block text-3xl font-black">Letters</span>
                            <span class="block text-[#A3C7B9] mt-1">Tap the right letter.</span>
                        </span>
                    </a>
                    <a href="{{ route('kids.play', 'balloon-pop') }}" class="rounded-[28px] overflow-hidden bg-[#0C271F] border border-[#153F32] text-[#E6F5EE]">
                        <img src="{{ asset('images/kids/play.jpg') }}" alt="" class="h-48 w-full object-cover">
                        <span class="block p-5">
                            <span class="block text-3xl font-black">Play</span>
                            <span class="block text-[#A3C7B9] mt-1">Pop the balloons.</span>
                        </span>
                    </a>
                    <a href="{{ route('prayer') }}" class="rounded-[28px] overflow-hidden bg-[#0C271F] border border-[#153F32] text-[#E6F5EE]">
                        <img src="{{ asset('images/kids/salah.jpg') }}" alt="" class="h-48 w-full object-cover">
                        <span class="block p-5">
                            <span class="block text-3xl font-black">Salah</span>
                            <span class="block text-[#A3C7B9] mt-1">Today's prayer times.</span>
                        </span>
                    </a>
                    <a href="{{ route('lens.surah', 112) }}" class="rounded-[28px] overflow-hidden bg-[#0C271F] border border-[#153F32] text-[#E6F5EE]">
                        <img src="{{ asset('images/kids/quran.jpg') }}" alt="" class="h-48 w-full object-cover">
                        <span class="block p-5">
                            <span class="block text-3xl font-black">A short surah</span>
                            <span class="block text-[#A3C7B9] mt-1">Read Al-Ikhlas.</span>
                        </span>
                    </a>
                </div>
                <a href="{{ route('kids.leaderboard') }}" class="inline-flex px-5 py-3 rounded-full bg-[#0C271F] border border-[#245D4B] text-sm font-black text-[#FBBF24]">Fastest times</a>
            @elseif($letters)
                <div class="flex items-end justify-between gap-4">
                    <div>
                        <a href="{{ route('kids.index') }}" class="text-sm font-black text-[#10B981]">Home</a>
                        <h1 class="text-4xl font-black text-[#E6F5EE] mt-2">Letters</h1>
                        <p class="text-lg text-[#A3C7B9] mt-2">Pick one game, {{ $name }}.</p>
                    </div>
                    <a href="{{ route('kids.leaderboard') }}" class="px-4 py-2 rounded-full bg-[#0C271F] border border-[#245D4B] text-sm font-black text-[#FBBF24]">Fastest times</a>
                </div>
                @include('kids.partials.game-grid')
            @elseif($band === 'teen')
                <div class="flex flex-wrap items-end justify-between gap-4">
                    <div>
                        <p class="text-sm font-bold text-[#A3C7B9]">Hi {{ $name }}</p>
                        <h1 class="text-4xl sm:text-5xl font-black text-[#E6F5EE] mt-1">Games</h1>
                        <p class="text-[#A3C7B9] mt-2">These stay here when you want them. Quran, Seerah, and quizzes are in the menu.</p>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        <a href="{{ route('kids.leaderboard') }}" class="px-4 py-2 rounded-full bg-[#0C271F] border border-[#245D4B] text-sm font-black text-[#FBBF24]">Fastest times</a>
                        <a href="{{ route('home') }}" class="px-4 py-2 rounded-full bg-[#10B981] text-[#022C22] text-sm font-black">Back to the app</a>
                    </div>
                </div>
                @include('kids.partials.game-grid')
            @else
                <div class="flex flex-wrap items-end justify-between gap-4">
                    <div>
                        <p class="text-sm font-bold text-[#A3C7B9]">Playing as {{ $name }}</p>
                        <h1 class="text-4xl sm:text-5xl font-black text-[#E6F5EE] mt-1">Kids games</h1>
                        <p class="text-[#A3C7B9] mt-2">Pick one activity and finish it.</p>
                    </div>
                    <a href="{{ route('kids.leaderboard') }}" class="px-4 py-2 rounded-full bg-[#0C271F] border border-[#245D4B] text-sm font-black text-[#FBBF24]">Fastest times</a>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <a href="{{ route('home') }}" class="rounded-[28px] overflow-hidden bg-[#10B981] text-[#022C22]">
                        <img src="{{ asset('images/kids/quiz.jpg') }}" alt="" class="h-32 w-full object-cover">
                        <span class="block p-5">
                            <span class="block text-2xl font-black">Quiz</span>
                            <span class="block text-sm font-bold opacity-80">20 easy questions</span>
                        </span>
                    </a>
                    <a href="{{ route('welcome') }}" class="rounded-[28px] overflow-hidden bg-[#084B38] border border-[#10B981]/40 text-[#A7F3D0]">
                        <img src="{{ asset('images/kids/quran.jpg') }}" alt="" class="h-32 w-full object-cover">
                        <span class="block p-5">
                            <span class="block text-2xl font-black">Quran</span>
                            <span class="block text-sm font-bold text-[#A7F3D0]/80">Open a surah and mark it read</span>
                        </span>
                    </a>
                    <a href="{{ route('prayer') }}" class="rounded-[28px] overflow-hidden bg-[#78350F] text-[#FEF3C7]">
                        <img src="{{ asset('images/kids/salah.jpg') }}" alt="" class="h-32 w-full object-cover">
                        <span class="block p-5">
                            <span class="block text-2xl font-black">Salah</span>
                            <span class="block text-sm font-bold text-[#FEF3C7]/80">Today's prayer times</span>
                        </span>
                    </a>
                </div>

                <a href="{{ route('kids.fajr') }}" class="block rounded-[28px] overflow-hidden bg-[#78350F] text-[#FEF3C7]">
                    <span class="block p-6 sm:p-7">
                        <span class="block text-xs font-black uppercase tracking-[0.22em] text-[#FBBF24]">Today</span>
                        <span class="block text-3xl font-black mt-2">Kids of Fajr</span>
                        <span class="block text-sm font-bold text-[#FEF3C7]/80 mt-1">Tell today's story. A parent checks it first.</span>
                    </span>
                </a>

                <div>
                    <h2 class="text-2xl font-black text-[#E6F5EE]">Games</h2>
                    <p class="text-[#A3C7B9] mt-1">Finish for three stars. A wrong tap adds 5 seconds, and the fastest time wins.</p>
                </div>
                @include('kids.partials.game-grid')
            @endif
        </div>
    </div>
@endsection
