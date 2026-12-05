@extends('layouts.app')
@section('title', 'Approve Kids of Fajr')
@section('robots', 'noindex, nofollow')

@section('content')
    <div class="-mx-4 -my-8 px-4 sm:px-6 py-8 sm:py-10">
        <div class="max-w-2xl mx-auto space-y-6">
            <div>
                <p class="text-xs font-black uppercase tracking-[0.22em] text-[#FBBF24]">Parents</p>
                <h1 class="text-4xl font-black text-[#E6F5EE] mt-1">Kids of Fajr</h1>
                <p class="mt-2 text-[#A3C7B9]">Read a child’s story and picture before it goes on the public wall. After you approve it, they can share the page.</p>
            </div>
            <a href="{{ route('kids.fajr.wall') }}" class="inline-flex text-sm font-black text-[#10B981]">Open the public wall</a>

            @forelse($pending as $post)
                <article class="rounded-[28px] bg-[#0C271F] border border-[#153F32] overflow-hidden">
                    @if($post->photo_path)
                        <img src="{{ route('kids.fajr.photo', ['post' => $post->share_slug]) }}" alt="Picture from {{ $post->child->publicLabel() }}" class="w-full max-h-80 object-cover">
                    @endif
                    <div class="p-5 space-y-4">
                        <div>
                            <p class="text-xs font-black uppercase tracking-widest text-[#FBBF24]">{{ $post->activityLabel() }}</p>
                            <h2 class="text-2xl font-black text-[#E6F5EE]">{{ $post->child->publicLabel() }}</h2>
                            <p class="text-sm text-[#A3C7B9]">{{ $post->activity_date->format('l, j F Y') }}</p>
                        </div>
                        <p class="text-[#E6F5EE] whitespace-pre-wrap">{{ $post->story }}</p>
                        @include('kids.fajr.partials.social-link', ['post' => $post])
                        <form method="POST" action="{{ route('kids.fajr.review', $post) }}">
                            @csrf
                            <input type="hidden" name="decision" value="approved">
                            <button class="w-full py-3 rounded-2xl bg-[#10B981] text-[#022C22] font-black">Approve and show on the wall</button>
                        </form>
                        <form method="POST" action="{{ route('kids.fajr.review', $post) }}" class="space-y-2">
                            @csrf
                            <input type="hidden" name="decision" value="rejected">
                            <textarea name="review_note" rows="2" required maxlength="240" placeholder="Tell them what to change" class="w-full p-3 rounded-2xl bg-[#051B14] border border-[#245D4B] text-sm font-bold text-[#E6F5EE]"></textarea>
                            <button class="w-full py-3 rounded-2xl border border-[#F87171]/50 text-[#FDA4AF] font-black">Send it back</button>
                        </form>
                    </div>
                </article>
            @empty
                <div class="rounded-[28px] bg-[#0C271F] border border-[#153F32] p-6">
                    <p class="font-black text-[#E6F5EE]">No stories are waiting.</p>
                    <p class="mt-2 text-[#A3C7B9]">When a child adds today’s Fajr story from kids mode, it shows up here.</p>
                    <a href="{{ route('kids.index') }}" class="inline-block mt-4 px-5 py-3 rounded-2xl bg-[#10B981] text-[#022C22] font-black">Open kids mode</a>
                </div>
            @endforelse

            @if($recent->isNotEmpty())
                <div class="space-y-2">
                    <h2 class="text-sm font-black uppercase tracking-widest text-[#10B981]">Already checked</h2>
                    @foreach($recent as $post)
                        <div class="rounded-2xl bg-[#0C271F] border border-[#153F32] px-4 py-3">
                            <p class="font-black text-[#E6F5EE]">{{ $post->child->publicLabel() }} · {{ $post->activity_date->format('j M') }}</p>
                            <p class="text-xs font-bold uppercase tracking-widest text-[#A3C7B9]">{{ $post->status }}</p>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
@endsection
