@extends('layouts.app')
@section('title', 'Kids of Fajr — The Eternal Echo')
@section('meta_description', 'Kids of Fajr is a daily movement. Children pray Fajr, tell one morning story, add a picture, and share it so more kids join.')
@section('canonical', \App\Support\SeoCanonical::url(route('kids.fajr.wall')))

@section('content')
    <div class="-mx-4 -my-8 px-4 sm:px-6 py-8 sm:py-10">
        <div class="max-w-6xl mx-auto space-y-8">
            <div class="rounded-[32px] bg-[#084B38] border border-[#10B981]/40 p-6 sm:p-8 space-y-5">
                <p class="text-xs font-black uppercase tracking-[0.22em] text-[#FBBF24]">A movement for children</p>
                <h1 class="text-4xl sm:text-5xl font-black text-[#E6F5EE]">Kids of Fajr</h1>
                <p class="text-lg text-[#A7F3D0] max-w-2xl">Pray Fajr. Do one good thing in the morning. Tell the story, add a picture if you want, and share it so another child joins tomorrow.</p>
                <p class="text-sm font-bold text-[#A7F3D0]/80">{{ $childrenSharing }} {{ $childrenSharing === 1 ? 'child is' : 'children are' }} sharing · {{ $storyCount }} {{ $storyCount === 1 ? 'story' : 'stories' }}</p>
                @include('kids.fajr.partials.share')
                <div class="flex flex-wrap gap-3">
                    @auth
                        @if(auth()->user()->isChild())
                            <a href="{{ route('kids.fajr') }}" class="px-5 py-3 rounded-2xl bg-[#10B981] text-[#022C22] font-black">Add today’s story</a>
                        @else
                            <a href="{{ route('kids.index') }}" class="px-5 py-3 rounded-2xl bg-[#10B981] text-[#022C22] font-black">Open kids mode</a>
                            <a href="{{ route('kids.fajr.family') }}" class="px-5 py-3 rounded-2xl border border-[#A7F3D0]/40 text-[#A7F3D0] font-black">Approve stories</a>
                        @endif
                    @else
                        <a href="{{ route('login') }}" class="px-5 py-3 rounded-2xl bg-[#10B981] text-[#022C22] font-black">Sign in to join</a>
                    @endauth
                </div>
            </div>

            <div>
                <h2 class="text-2xl font-black text-[#E6F5EE]">Posts from the children</h2>
                <p class="text-[#A3C7B9] mt-1">Each approved story is a post on this page. Share it from here.</p>
            </div>

            @if($posts->isEmpty())
                <div class="rounded-[28px] bg-[#0C271F] border border-[#153F32] p-8">
                    <p class="text-xl font-black text-[#E6F5EE]">No stories on the wall yet.</p>
                    <p class="mt-2 text-[#A3C7B9]">The first child to share a Fajr morning starts the movement.</p>
                </div>
            @else
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                    @foreach($posts as $post)
                        @include('kids.fajr.partials.card', ['post' => $post])
                    @endforeach
                </div>
                <div class="text-[#A3C7B9]">{{ $posts->links() }}</div>
            @endif
        </div>
    </div>
@endsection
