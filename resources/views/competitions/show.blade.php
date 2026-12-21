@extends('layouts.app')
@php
    $competitionDescription = 'Earn competition points for community actions in '.$competition->title.' ('.$competition->starts_at->format('j M Y').' – '.$competition->ends_at->format('j M Y').') and unlock the '.$competition->reward_title.'.';
    $competitionEventSchema = [
        '@context' => 'https://schema.org',
        '@type' => 'Event',
        'name' => $competition->title,
        'description' => $competitionDescription,
        'url' => route('competitions.show', $competition->slug),
        'startDate' => $competition->starts_at->toAtomString(),
        'endDate' => $competition->ends_at->toAtomString(),
        'eventAttendanceMode' => 'https://schema.org/OnlineEventAttendanceMode',
        'eventStatus' => $competition->isEnded()
            ? 'https://schema.org/EventCompleted'
            : 'https://schema.org/EventScheduled',
        'location' => [
            '@type' => 'VirtualLocation',
            'url' => route('competitions.show', $competition->slug),
        ],
        'organizer' => [
            '@type' => 'Organization',
            'name' => config('seo.site_name', 'The Eternal Echo'),
            'url' => url('/'),
        ],
        'offers' => [
            '@type' => 'Offer',
            'price' => '0',
            'priceCurrency' => 'USD',
            'availability' => 'https://schema.org/InStock',
            'url' => route('competitions.show', $competition->slug),
        ],
    ];
@endphp
@section('title', $competition->title.' — Islamic Competition | The Eternal Echo')
@section('meta_description', \Illuminate\Support\Str::limit($competitionDescription, 160))
@section('keywords', implode(', ', array_filter([$competition->title, $competition->season, 'Islamic competition', 'Quran competition', 'Ramadan challenge', $competition->reward_title, 'The Eternal Echo'])))
@section('canonical', route('competitions.show', $competition->slug))
@section('schema')
    <script type="application/ld+json">{!! json_encode($competitionEventSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
@endsection

@section('content')
    @php
        $progress = $payload['progress'];
        $reward = $progress['reward'];
        $pointsPercent = $progress['unlock_points'] > 0 ? min(100, (int) round(($progress['points'] / $progress['unlock_points']) * 100)) : 0;
        $streakPercent = $progress['unlock_streak_days'] > 0 ? min(100, (int) round(($progress['streak_days'] / $progress['unlock_streak_days']) * 100)) : 0;
    @endphp
    <div class="space-y-8 pb-10 animate-fadeIn">
        <div class="text-center space-y-3">
            <p class="text-xs font-black uppercase tracking-widest text-emerald-700">{{ $competition->statusLabel() }}</p>
            <h1 class="text-3xl font-extrabold text-slate-900 md:text-5xl">{{ $competition->title }}</h1>
            <p class="text-slate-600 font-medium">{{ $competition->starts_at->format('j M Y') }} – {{ $competition->ends_at->format('j M Y') }}</p>
            <p class="text-sm font-black text-amber-700">{{ $competition->countdownLabel() }}</p>
            <a href="{{ route('competitions.index') }}" class="inline-block text-sm font-bold text-emerald-700 hover:underline">All competitions</a>
            @if($competition->isUpcoming())
                <p class="mx-auto max-w-2xl rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm font-bold text-amber-800">{{ $payload['scoring_note'] }}</p>
            @endif
        </div>

        <div class="grid gap-6 lg:grid-cols-3">
            <div class="lg:col-span-2 space-y-6">
                <div class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm">
                    <h2 class="text-lg font-black text-slate-900">How to earn points</h2>
                    <ul class="mt-4 space-y-2">
                        @foreach($payload['scoring'] as $row)
                            @php
                                $taskUrl = app(\App\Services\CompetitionScoringService::class)->taskUrl($row['key'] ?? '', $competition->slug);
                                $opensApp = ($row['key'] ?? '') === 'mosque_added';
                            @endphp
                            <li>
                                <a href="{{ $taskUrl }}" @if($opensApp) target="_blank" rel="noopener noreferrer" @endif class="flex items-center justify-between gap-3 rounded-xl bg-slate-50 px-4 py-2.5 hover:bg-emerald-50 transition-all">
                                    <span class="text-sm font-bold text-slate-700">{{ $row['action'] }}</span>
                                    <span class="text-sm font-black text-emerald-700">{{ $row['points'] }}</span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                    <p class="mt-4 text-xs font-medium text-slate-500">Only points earned from {{ $competition->starts_at->format('j M Y') }} through {{ $competition->ends_at->format('j M Y') }} count for this competition. Video contributions score more than other Quran notes. Written feedback and reviews score the most. Quran reviews are capped at 8 scored reviews per day.</p>
                </div>

                <div class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm">
                    <h2 class="text-lg font-black text-slate-900">Top 10</h2>
                    <ol class="mt-4 space-y-2">
                        @forelse($payload['leaderboard'] as $row)
                            <li class="flex items-center justify-between rounded-xl bg-slate-50 px-4 py-3">
                                <span class="text-sm font-black text-slate-800">{{ $row['rank'] }}. {{ $row['name'] }}</span>
                                <span class="text-sm font-black text-emerald-700">{{ number_format($row['points']) }}</span>
                            </li>
                        @empty
                            <li class="text-sm font-medium text-slate-500">No scores yet. Be the first to take part.</li>
                        @endforelse
                    </ol>
                </div>
            </div>

            <div class="space-y-6">
                <div class="rounded-3xl border border-emerald-100 bg-emerald-50/70 p-6 shadow-sm">
                    <h2 class="text-lg font-black text-slate-900">Your progress</h2>
                    @auth
                        <p class="mt-3 text-3xl font-black text-emerald-700">{{ number_format($progress['points']) }}</p>
                        <p class="text-xs font-bold uppercase tracking-widest text-slate-500">Competition points</p>
                        @if($competition->isUpcoming())
                            <p class="mt-2 text-sm font-medium text-slate-600">Season points stay at 0 until {{ $competition->starts_at->format('j M Y') }}.</p>
                        @endif
                        @if($payload['rank'])
                            <p class="mt-2 text-sm font-bold text-slate-700">Rank {{ $payload['rank'] }}</p>
                        @endif
                        <div class="mt-4 space-y-3">
                            <div>
                                <div class="flex justify-between text-xs font-bold text-slate-600">
                                    <span>Points</span>
                                    <span>{{ $progress['points'] }} / {{ $progress['unlock_points'] }}</span>
                                </div>
                                <div class="mt-1 h-2 rounded-full bg-white">
                                    <div class="h-2 rounded-full bg-emerald-600" style="width: {{ $pointsPercent }}%"></div>
                                </div>
                            </div>
                            <div>
                                <div class="flex justify-between text-xs font-bold text-slate-600">
                                    <span>Streak</span>
                                    <span>{{ $progress['streak_days'] }} / {{ $progress['unlock_streak_days'] }} days</span>
                                </div>
                                <div class="mt-1 h-2 rounded-full bg-white">
                                    <div class="h-2 rounded-full bg-amber-500" style="width: {{ $streakPercent }}%"></div>
                                </div>
                            </div>
                        </div>
                    @else
                        <p class="mt-3 text-sm font-medium text-slate-600">Sign in to earn competition points and unlock the planner.</p>
                        <a href="{{ route('login') }}" class="mt-4 inline-flex rounded-xl bg-emerald-600 px-4 py-2 text-sm font-black text-white">Sign in</a>
                    @endauth
                </div>

                <div class="rounded-3xl border border-amber-200 bg-amber-50 p-6 shadow-sm">
                    <h2 class="text-lg font-black text-slate-900">{{ $reward['title'] }}</h2>
                    @if(!auth()->check())
                        <p class="mt-2 text-sm font-medium text-slate-600">Participants who reach {{ $progress['unlock_points'] }} points and a {{ $progress['unlock_streak_days'] }}-day streak unlock this planner.</p>
                    @elseif($progress['unlocked'])
                        @if($reward['ready'])
                            <p class="mt-2 text-sm font-medium text-slate-700">You unlocked the planner. Use the link and promo code below.</p>
                            @if($reward['url'])
                                <a href="{{ $reward['url'] }}" target="_blank" rel="noopener noreferrer" class="mt-4 inline-flex rounded-xl bg-emerald-600 px-4 py-2 text-sm font-black text-white">Open planner website</a>
                            @endif
                            @if($reward['promo_code'])
                                <div class="mt-4 rounded-xl bg-white px-4 py-3" x-data="{ copied: false }">
                                    <p class="text-xs font-black uppercase tracking-widest text-slate-400">Promo code</p>
                                    <div class="mt-1 flex items-center justify-between gap-3">
                                        <code class="text-lg font-black text-slate-900">{{ $reward['promo_code'] }}</code>
                                        <button type="button" class="text-xs font-black text-emerald-700" @click="navigator.clipboard.writeText('{{ $reward['promo_code'] }}'); copied = true">
                                            <span x-show="!copied">Copy</span>
                                            <span x-show="copied">Copied</span>
                                        </button>
                                    </div>
                                </div>
                            @endif
                        @else
                            <p class="mt-2 text-sm font-medium text-slate-700">You unlocked the planner. The website link and promo code are coming soon.</p>
                        @endif
                    @else
                        <p class="mt-2 text-sm font-medium text-slate-700">Reach {{ $progress['unlock_points'] }} points and keep a {{ $progress['unlock_streak_days'] }}-day streak to unlock the planner link and promo code.</p>
                    @endif
                </div>

                @if($inviteUrl)
                    <div id="invite-friends" class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm" x-data="{ copied: false }">
                        <h2 class="text-lg font-black text-slate-900">Invite friends</h2>
                        <p class="mt-2 text-sm font-medium text-slate-600">Each new signup with your link earns {{ \App\Services\CompetitionScoringService::AFFILIATE_SIGNUP_POINTS }} competition points while this season is live.</p>
                        <input type="text" readonly value="{{ $inviteUrl }}" class="mt-3 w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-bold text-slate-700">
                        <button type="button" class="mt-3 rounded-xl bg-slate-900 px-4 py-2 text-xs font-black text-white" @click="navigator.clipboard.writeText('{{ $inviteUrl }}'); copied = true">
                            <span x-show="!copied">Copy invite link</span>
                            <span x-show="copied">Copied</span>
                        </button>
                    </div>
                @endif
            </div>
        </div>
    </div>
@endsection
