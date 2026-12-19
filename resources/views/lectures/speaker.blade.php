@extends('layouts.app')

@section('title', $speaker->name.' Lectures — The Eternal Echo')
@section('meta_description', $speaker->bio ?: 'Lectures by '.$speaker->name)
@section('canonical', route('lectures.speaker', $speaker))

@section('content')
<div class="max-w-6xl mx-auto space-y-6 pb-10 animate-fadeIn">
    <a href="{{ route('lectures.index') }}" class="text-sm font-black text-emerald-700">All lectures</a>
    <div class="space-y-2">
        <h1 class="text-3xl font-black text-slate-900">{{ $speaker->name }}</h1>
        <p class="text-slate-500 font-medium">{{ $speaker->languageLabel() }} · {{ ucfirst($speaker->role) }}</p>
        @if($speaker->bio)
            <p class="text-slate-600 font-medium">{{ $speaker->bio }}</p>
        @endif
        @if($speaker->official_channel_url)
            <a href="{{ $speaker->official_channel_url }}" class="inline-flex text-sm font-black text-emerald-700" target="_blank" rel="noopener">Official channel</a>
        @endif
    </div>

    @if($lectures->isEmpty())
        <div class="bg-white rounded-3xl p-8 border border-slate-100">
            <p class="font-bold text-slate-600">No published lectures for this speaker yet.</p>
        </div>
    @else
        <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
            @foreach($lectures as $lecture)
                <a href="{{ route('lectures.show', $lecture->slug) }}" class="bg-white rounded-3xl overflow-hidden border border-slate-100 shadow-sm hover:border-emerald-200 transition-all">
                    <img src="{{ $lecture->thumbnailUrl() }}" alt="" class="w-full aspect-video object-cover bg-slate-100">
                    <div class="p-5 space-y-2">
                        <h2 class="text-lg font-black text-slate-900">{{ $lecture->title }}</h2>
                        <p class="text-sm text-slate-500 font-medium">{{ $lecture->topicLabel() }} · {{ $lecture->languageLabel() }}</p>
                    </div>
                </a>
            @endforeach
        </div>
        <div>{{ $lectures->links() }}</div>
    @endif
</div>
@endsection
