@extends('layouts.app')
@php
    $competitionNames = collect($competitions)->pluck('title')->filter()->values();
    $competitionsSchema = [
        '@context' => 'https://schema.org',
        '@type' => 'CollectionPage',
        'name' => 'Islamic Community Competitions — The Eternal Echo',
        'description' => 'Join the New Year and Ramadan Islamic community competitions. Earn points through Quran research, Seerah quizzes, book circles, and mosque contributions.',
        'url' => route('competitions.index'),
        'mainEntity' => [
            '@type' => 'ItemList',
            'numberOfItems' => collect($competitions)->count(),
            'itemListElement' => collect($competitions)->values()->map(function ($comp, $index) {
                return [
                    '@type' => 'ListItem',
                    'position' => $index + 1,
                    'item' => [
                        '@type' => 'Event',
                        'name' => $comp->title,
                        'url' => route('competitions.show', $comp->slug),
                        'startDate' => $comp->starts_at->toAtomString(),
                        'endDate' => $comp->ends_at->toAtomString(),
                        'eventAttendanceMode' => 'https://schema.org/OnlineEventAttendanceMode',
                    ],
                ];
            })->all(),
        ],
    ];
@endphp
@section('title', 'Islamic Competitions — The Eternal Echo')
@section('meta_description', 'Join the New Year and Ramadan community competitions. Earn points, keep a streak, and unlock the season planner.')
@section('keywords', collect(['Islamic competition', 'Quran competition', 'Ramadan challenge', 'Seerah quiz competition', 'The Eternal Echo'])->merge($competitionNames)->unique()->implode(', '))
@section('canonical', route('competitions.index'))
@section('schema')
    <script type="application/ld+json">{!! json_encode($competitionsSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
@endsection

@section('content')
    <div class="space-y-10 pb-10 animate-fadeIn">
        <div class="text-center space-y-3">
            <p class="text-xs font-black uppercase tracking-widest text-emerald-700">Community seasons</p>
            <h1 class="text-3xl font-extrabold text-slate-900 md:text-5xl">Competitions</h1>
            <p class="text-slate-600 font-medium max-w-2xl mx-auto">Invite friends, add mosques, contribute Quran research, keep a streak, and share feedback. Only points earned on or after each competition start date count. Reach 250 points and a 7-day streak to unlock the season planner.</p>
        </div>

        @if($featured && $featuredPayload)
            <a href="{{ route('competitions.show', $featured->slug) }}" class="block rounded-[2rem] bg-gradient-to-br from-emerald-700 via-emerald-600 to-amber-500 p-8 text-white shadow-xl">
                <p class="text-xs font-black uppercase tracking-widest text-emerald-100">{{ $featured->statusLabel() }}</p>
                <h2 class="mt-2 text-3xl font-black">{{ $featured->title }}</h2>
                <p class="mt-2 text-sm font-medium text-emerald-50">{{ $featured->starts_at->format('j M Y') }} – {{ $featured->ends_at->format('j M Y') }}</p>
                <p class="mt-2 text-sm font-black">{{ $featured->countdownLabel() }}</p>
                <p class="mt-4 text-sm font-bold">Reward: {{ $featured->reward_title }}</p>
            </a>
        @endif

        @foreach($endedPayloads ?? [] as $endedPayload)
            <div class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm space-y-4">
                <div>
                    <p class="text-xs font-black uppercase tracking-widest text-slate-400">Ended</p>
                    <h2 class="mt-2 text-2xl font-black text-slate-900">{{ $endedPayload['title'] }} winners</h2>
                </div>
                <ol class="space-y-2">
                    @forelse($endedPayload['leaderboard'] as $row)
                        <li class="flex items-center justify-between rounded-xl bg-slate-50 px-4 py-3">
                            <span class="text-sm font-black text-slate-800">{{ $row['rank'] }}. {{ $row['name'] }}</span>
                            <span class="text-sm font-black text-emerald-700">{{ number_format($row['points']) }}</span>
                        </li>
                    @empty
                        <li class="text-sm font-medium text-slate-500">No scores were recorded for this season.</li>
                    @endforelse
                </ol>
                @auth
                    @if($endedPayload['progress']['unlocked'])
                        <p class="text-sm font-bold text-emerald-700">You unlocked the {{ $endedPayload['progress']['reward']['title'] }}.</p>
                        @if($endedPayload['progress']['reward']['ready'])
                            @if($endedPayload['progress']['reward']['url'])
                                <a href="{{ $endedPayload['progress']['reward']['url'] }}" target="_blank" rel="noopener noreferrer" class="inline-flex rounded-xl bg-emerald-600 px-4 py-2 text-sm font-black text-white">Open planner website</a>
                            @endif
                            @if($endedPayload['progress']['reward']['promo_code'])
                                <p class="text-sm font-black text-slate-900">Promo code: {{ $endedPayload['progress']['reward']['promo_code'] }}</p>
                            @endif
                        @else
                            <p class="text-sm font-medium text-slate-600">The planner website link and promo code are coming soon.</p>
                        @endif
                    @endif
                @endauth
                <a href="{{ route('competitions.show', $endedPayload['slug']) }}" class="inline-block text-sm font-bold text-emerald-700 hover:underline">View season details</a>
            </div>
        @endforeach

        <div class="grid gap-4 md:grid-cols-2">
            @foreach($competitions as $competition)
                <a href="{{ route('competitions.show', $competition->slug) }}" class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm hover:border-emerald-300 transition-all">
                    <p class="text-xs font-black uppercase tracking-widest text-slate-400">{{ $competition->statusLabel() }}</p>
                    <h3 class="mt-2 text-xl font-black text-slate-900">{{ $competition->title }}</h3>
                    <p class="mt-1 text-sm font-medium text-slate-500">{{ $competition->starts_at->format('j M Y') }} – {{ $competition->ends_at->format('j M Y') }}</p>
                    <p class="mt-3 text-sm font-bold text-emerald-700">{{ $competition->reward_title }}</p>
                </a>
            @endforeach
        </div>
    </div>
@endsection
