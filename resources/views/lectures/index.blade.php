@extends('layouts.app')

@php
    $lecturesCanonical = \App\Support\SeoCanonical::url(route('lectures.index'), request(), ['speaker', 'topic', 'language', 'page']);
    $activeFilters = array_filter([
        ! empty($filters['topic']) ? ucfirst($filters['topic']) : null,
        ! empty($filters['language']) ? ($filters['language'] === 'ur' ? 'Urdu' : 'English') : null,
    ]);
    $lecturesTitle = $activeFilters !== []
        ? implode(' · ', $activeFilters).' Islamic Lectures — The Eternal Echo'
        : 'Islamic Lectures — The Eternal Echo';
    $lecturesDescription = 'Watch curated Islamic lectures from official scholar channels. Tafsir, seerah, education, and reminders in Urdu and English.';
    $schemaFlags = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP;
    $breadcrumbSchema = [
        '@context' => 'https://schema.org',
        '@type' => 'BreadcrumbList',
        'itemListElement' => [
            ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => url('/')],
            ['@type' => 'ListItem', 'position' => 2, 'name' => 'Lectures', 'item' => route('lectures.index')],
        ],
    ];
    $collectionSchema = [
        '@context' => 'https://schema.org',
        '@type' => 'CollectionPage',
        'name' => $lecturesTitle,
        'description' => $lecturesDescription,
        'url' => $lecturesCanonical,
    ];
@endphp

@section('title', $lecturesTitle)
@section('meta_description', $lecturesDescription)
@section('canonical', $lecturesCanonical)
@if(request()->filled('q') || $lectures->isEmpty())
@section('robots', 'noindex, follow')
@endif

@push('schema')
<script type="application/ld+json">
{!! json_encode($breadcrumbSchema, $schemaFlags) !!}
</script>
<script type="application/ld+json">
{!! json_encode($collectionSchema, $schemaFlags) !!}
</script>
@endpush

@section('content')
<div class="max-w-6xl mx-auto space-y-6 pb-10 animate-fadeIn">
    <div class="space-y-2">
        <h1 class="text-3xl font-black text-slate-900">Lectures</h1>
        <p class="text-slate-500 font-medium">Watch official scholar lectures here. Videos stay on YouTube. Community Quran videos remain on Quranic Lens.</p>
    </div>

    <form method="GET" action="{{ route('lectures.index') }}" class="bg-white border border-slate-100 rounded-3xl p-4 grid gap-3 md:grid-cols-4">
        <input type="search" name="q" value="{{ $filters['q'] }}" placeholder="Search lectures" class="p-3 rounded-xl border-2 border-slate-100 font-medium">
        <select name="speaker" class="p-3 rounded-xl border-2 border-slate-100 font-medium">
            <option value="">All speakers</option>
            @foreach($speakers as $speaker)
                <option value="{{ $speaker->slug }}" @selected($filters['speaker'] === $speaker->slug)>{{ $speaker->name }}</option>
            @endforeach
        </select>
        <select name="topic" class="p-3 rounded-xl border-2 border-slate-100 font-medium">
            <option value="">All topics</option>
            @foreach(\App\Models\Lecture::TOPICS as $topic)
                <option value="{{ $topic }}" @selected($filters['topic'] === $topic)>{{ ucfirst($topic) }}</option>
            @endforeach
        </select>
        <div class="flex gap-2">
            <select name="language" class="flex-1 p-3 rounded-xl border-2 border-slate-100 font-medium">
                <option value="">All languages</option>
                <option value="ur" @selected($filters['language'] === 'ur')">Urdu</option>
                <option value="en" @selected($filters['language'] === 'en')">English</option>
            </select>
            <button class="px-4 py-3 rounded-xl bg-emerald-700 text-white font-black">Filter</button>
        </div>
    </form>

    <div class="flex flex-wrap gap-2">
        @foreach($speakers as $speaker)
            <a href="{{ route('lectures.speaker', $speaker) }}" class="px-3 py-2 rounded-full bg-white border border-slate-100 text-sm font-bold text-slate-700 hover:border-emerald-200">
                {{ $speaker->name }}
                <span class="text-slate-400">{{ $speaker->published_lectures_count }}</span>
            </a>
        @endforeach
    </div>

    @if($lectures->isEmpty())
        <div class="bg-white rounded-3xl p-8 border border-slate-100">
            <p class="font-bold text-slate-600">No published lectures match these filters.</p>
        </div>
    @else
        <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
            @foreach($lectures as $lecture)
                <a href="{{ route('lectures.show', $lecture->slug) }}" class="bg-white rounded-3xl overflow-hidden border border-slate-100 shadow-sm hover:border-emerald-200 transition-all">
                    <img src="{{ $lecture->thumbnailUrl() }}" alt="{{ $lecture->title }}" class="w-full aspect-video object-cover bg-slate-100">
                    <div class="p-5 space-y-2">
                        <p class="text-xs font-black uppercase tracking-widest text-emerald-700">{{ $lecture->speaker?->name }} · {{ $lecture->languageLabel() }}</p>
                        <h2 class="text-lg font-black text-slate-900">{{ $lecture->title }}</h2>
                        <p class="text-sm text-slate-500 font-medium">{{ $lecture->topicLabel() }}</p>
                    </div>
                </a>
            @endforeach
        </div>
        <div>{{ $lectures->links() }}</div>
    @endif
</div>
@endsection
