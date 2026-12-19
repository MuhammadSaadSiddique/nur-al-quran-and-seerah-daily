@extends('layouts.app')

@section('title', $lecture->title.' — The Eternal Echo')
@section('meta_description', $lecture->description ?: $lecture->title)
@section('canonical', route('lectures.show', $lecture->slug))
@section('og_image', $lecture->thumbnailUrl())

@section('content')
<div class="max-w-5xl mx-auto space-y-6 pb-10 animate-fadeIn">
    <a href="{{ route('lectures.index') }}" class="text-sm font-black text-emerald-700">All lectures</a>
    <div class="space-y-2">
        <p class="text-xs font-black uppercase tracking-widest text-emerald-700">
            <a href="{{ route('lectures.speaker', $lecture->speaker) }}">{{ $lecture->speaker?->name }}</a>
            · {{ $lecture->topicLabel() }} · {{ $lecture->languageLabel() }}
        </p>
        <h1 class="text-3xl font-black text-slate-900">{{ $lecture->title }}</h1>
        @if($lecture->description)
            <p class="text-slate-600 font-medium">{{ $lecture->description }}</p>
        @endif
        @if($lecture->scopeLabel())
            <a href="{{ route('lens.verse', [$lecture->surah_number, $lecture->verse_number ?: 1]) }}" class="inline-flex text-xs font-black uppercase tracking-widest text-emerald-700 bg-emerald-50 border border-emerald-100 px-3 py-1 rounded-full">
                {{ $lecture->scopeLabel() }}
            </a>
        @endif
    </div>

    <div class="bg-black rounded-3xl overflow-hidden aspect-video">
        <iframe
            class="w-full h-full"
            src="{{ $lecture->embedUrl() }}"
            title="{{ $lecture->title }}"
            allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share"
            allowfullscreen
            referrerpolicy="strict-origin-when-cross-origin"></iframe>
    </div>

    <div class="flex flex-wrap gap-3">
        <a href="{{ $lecture->watchUrl() }}" target="_blank" rel="noopener" class="px-5 py-3 rounded-xl bg-emerald-700 text-white font-black">Open on YouTube</a>
        @if($lecture->channel_name)
            <span class="px-5 py-3 rounded-xl bg-white border border-slate-100 font-bold text-slate-600">{{ $lecture->channel_name }}</span>
        @endif
    </div>

    @if($related->isNotEmpty())
        <div class="space-y-3">
            <h2 class="text-xl font-black text-slate-900">Related lectures</h2>
            <div class="grid gap-4 md:grid-cols-2">
                @foreach($related as $item)
                    <a href="{{ route('lectures.show', $item->slug) }}" class="bg-white rounded-3xl p-4 border border-slate-100 flex gap-4">
                        <img src="{{ $item->thumbnailUrl() }}" alt="" class="w-32 aspect-video object-cover rounded-xl bg-slate-100">
                        <div>
                            <p class="text-xs font-black uppercase tracking-widest text-emerald-700">{{ $item->speaker?->name }}</p>
                            <h3 class="font-black text-slate-900">{{ $item->title }}</h3>
                        </div>
                    </a>
                @endforeach
            </div>
        </div>
    @endif
</div>
@endsection
