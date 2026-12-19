@php
    $competitionScoring = app(\App\Services\CompetitionScoringService::class);
    $bannerCompetition = $competitionScoring->featured();
@endphp
@if($bannerCompetition && ($bannerCompetition->isLive() || $bannerCompetition->isUpcoming()))
    <a href="{{ route('competitions.show', $bannerCompetition->slug) }}" class="block rounded-[2rem] border border-emerald-200 bg-gradient-to-r from-emerald-50 via-white to-amber-50 p-6 shadow-sm hover:border-emerald-400 transition-all">
        <p class="text-xs font-black uppercase tracking-widest text-emerald-700">{{ $bannerCompetition->statusLabel() }} competition</p>
        <h3 class="mt-1 text-xl font-black text-slate-900">{{ $bannerCompetition->title }}</h3>
        <p class="mt-1 text-sm font-medium text-slate-600">Earn points, keep a 7-day streak, and unlock the {{ $bannerCompetition->reward_title }}.</p>
    </a>
@endif
