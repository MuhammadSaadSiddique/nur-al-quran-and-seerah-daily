@extends('layouts.app')
@section('title', 'Admin - Kids of Fajr')

@section('content')
<div class="max-w-4xl mx-auto animate-fadeIn">
    <div class="mb-4">
        <h1 class="text-3xl font-extrabold text-slate-800 tracking-tight">Admin Dashboard</h1>
        <p class="text-slate-500 mt-1">Stories and pictures waiting before they can be shared.</p>
    </div>

    @include('admin.partials.tabs')

    <div class="space-y-4">
        @forelse($pending as $post)
            <article class="bg-white border border-slate-200 shadow-sm rounded-2xl overflow-hidden">
                @if($post->photo_path)
                    <img src="{{ route('kids.fajr.photo', ['post' => $post->share_slug]) }}" alt="Picture from {{ $post->child->publicLabel() }}" class="w-full max-h-80 object-cover">
                @endif
                <div class="p-5 space-y-3">
                    <div>
                        <p class="text-xs font-black uppercase tracking-widest text-amber-700">{{ $post->activityLabel() }}</p>
                        <h2 class="text-xl font-black text-slate-900">{{ $post->child->publicLabel() }}</h2>
                        <p class="text-sm text-slate-500">{{ $post->activity_date->format('l, j F Y') }}</p>
                    </div>
                    <p class="text-slate-800 whitespace-pre-wrap">{{ $post->story }}</p>
                    @include('kids.fajr.partials.social-link', ['post' => $post])
                    <div class="flex flex-wrap gap-2">
                        <form method="POST" action="{{ route('admin.fajr.review', $post) }}">
                            @csrf
                            <input type="hidden" name="decision" value="approved">
                            <button class="px-4 py-2 rounded-xl bg-emerald-600 text-white font-black">Approve</button>
                        </form>
                        <form method="POST" action="{{ route('admin.fajr.review', $post) }}" class="flex flex-wrap gap-2 items-center">
                            @csrf
                            <input type="hidden" name="decision" value="rejected">
                            <input type="text" name="review_note" required maxlength="240" placeholder="What should they change?" class="p-2 rounded-xl border border-slate-200 text-sm font-bold text-slate-800">
                            <button class="px-4 py-2 rounded-xl border border-rose-200 text-rose-700 font-black">Send back</button>
                        </form>
                    </div>
                </div>
            </article>
        @empty
            <div class="bg-white border border-slate-200 rounded-2xl p-6 text-slate-600 font-medium">No Kids of Fajr stories are waiting.</div>
        @endforelse
    </div>

    @if($recent->isNotEmpty())
        <h2 class="mt-10 mb-3 text-sm font-black uppercase tracking-widest text-slate-500">Recently approved</h2>
        <div class="space-y-2">
            @foreach($recent as $post)
                <a href="{{ route('kids.fajr.show', ['post' => $post->share_slug]) }}" class="block bg-white border border-slate-200 rounded-2xl px-4 py-3">
                    <span class="font-black text-slate-900">{{ $post->child->publicLabel() }}</span>
                    <span class="text-sm text-slate-500"> · {{ $post->activity_date->format('j M Y') }}</span>
                </a>
            @endforeach
        </div>
    @endif
</div>
@endsection
