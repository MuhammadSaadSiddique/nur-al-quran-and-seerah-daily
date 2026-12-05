@extends('layouts.app')
@section('title', 'Today’s Fajr story')
@section('robots', 'noindex, nofollow')

@section('content')
    <div class="-mx-4 -my-8 px-4 sm:px-6 py-8 sm:py-10">
        <div class="max-w-xl mx-auto space-y-6">
            <a href="{{ route('kids.index') }}" class="text-sm font-black text-[#10B981]">← Games</a>
            <div>
                <p class="text-xs font-black uppercase tracking-[0.22em] text-[#FBBF24]">{{ now('Asia/Karachi')->format('l, j F') }}</p>
                <h1 class="text-4xl font-black text-[#E6F5EE] mt-1">Kids of Fajr</h1>
                <p class="mt-2 text-[#A3C7B9]">Submit one post a day. Add your story, a picture, and the link to your Facebook, Instagram, TikTok, YouTube, or X post. A parent checks it before it shows on the website.</p>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div class="rounded-[24px] bg-[#0C271F] border border-[#153F32] p-4">
                    <p class="text-3xl font-black text-[#FBBF24]">{{ $streak }}</p>
                    <p class="text-sm font-bold text-[#A3C7B9]">{{ $streak === 1 ? 'morning in a row' : 'mornings in a row' }}</p>
                </div>
                <div class="rounded-[24px] bg-[#0C271F] border border-[#153F32] p-4">
                    <p class="text-3xl font-black text-[#10B981]">{{ $days }}</p>
                    <p class="text-sm font-bold text-[#A3C7B9]">{{ $days === 1 ? 'day in the movement' : 'days in the movement' }}</p>
                </div>
            </div>

            @if($today)
                <div class="rounded-[24px] border px-4 py-3 text-sm font-bold {{ $today->status === 'approved' ? 'bg-[#084B38] border-[#10B981]/40 text-[#A7F3D0]' : ($today->status === 'rejected' ? 'bg-[#3F1D1D] border-[#F87171]/40 text-[#FECDD3]' : 'bg-[#78350F] border-[#FBBF24]/40 text-[#FEF3C7]') }}">
                    @if($today->status === 'approved')
                        Today’s story is on the wall. If you change it, it hides until a parent approves it again.
                    @elseif($today->status === 'rejected')
                        A parent asked you to try again. {{ $today->review_note }}
                    @else
                        Waiting for a parent. You can still change today’s story.
                    @endif
                </div>
            @endif

            <form method="POST" action="{{ route('kids.fajr.store') }}" enctype="multipart/form-data" class="rounded-[28px] bg-[#0C271F] border border-[#153F32] p-5 space-y-4">
                @csrf
                <label class="block space-y-2">
                    <span class="text-xs font-black uppercase tracking-widest text-[#10B981]">What did you do?</span>
                    <select name="activity" class="w-full p-4 rounded-2xl bg-[#051B14] border border-[#245D4B] font-bold text-[#E6F5EE]">
                        @foreach($activities as $value => $label)
                            <option value="{{ $value }}" @selected(old('activity', $today->activity ?? 'fajr') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="block space-y-2">
                    <span class="text-xs font-black uppercase tracking-widest text-[#10B981]">Your story</span>
                    <textarea name="story" rows="5" required minlength="12" maxlength="800" placeholder="I woke my brother and we prayed Fajr together." class="w-full p-4 rounded-2xl bg-[#051B14] border border-[#245D4B] font-bold text-[#E6F5EE]">{{ old('story', $today->story ?? '') }}</textarea>
                    @error('story')
                        <span class="text-sm font-bold text-[#FDA4AF]">{{ $message }}</span>
                    @enderror
                </label>
                <label class="block space-y-2">
                    <span class="text-xs font-black uppercase tracking-widest text-[#10B981]">Picture, if you want</span>
                    <input type="file" name="photo" accept="image/jpeg,image/png,image/webp" class="block w-full text-sm text-[#A3C7B9]">
                    <span class="block text-xs text-[#A3C7B9]">The picture stays private until a parent approves it. Do not show your address, school, or phone.</span>
                    @error('photo')
                        <span class="text-sm font-bold text-[#FDA4AF]">{{ $message }}</span>
                    @enderror
                </label>
                <div class="space-y-2">
                    <span class="text-xs font-black uppercase tracking-widest text-[#10B981]">Your social post, if you shared one</span>
                    <select name="social_platform" class="w-full p-4 rounded-2xl bg-[#051B14] border border-[#245D4B] font-bold text-[#E6F5EE]">
                        <option value="">No social link</option>
                        @foreach($socials as $value => $label)
                            <option value="{{ $value }}" @selected(old('social_platform', $today->social_platform ?? '') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <input type="url" name="social_url" value="{{ old('social_url', $today->social_url ?? '') }}" maxlength="500" placeholder="https://www.instagram.com/p/..." class="w-full p-4 rounded-2xl bg-[#051B14] border border-[#245D4B] font-bold text-[#E6F5EE]">
                    <span class="block text-xs text-[#A3C7B9]">Paste the link to your own post. It stays hidden until a parent approves it.</span>
                    @error('social_url')
                        <span class="text-sm font-bold text-[#FDA4AF]">{{ $message }}</span>
                    @enderror
                    @error('social_platform')
                        <span class="text-sm font-bold text-[#FDA4AF]">{{ $message }}</span>
                    @enderror
                </div>
                @if($today?->social_url)
                    <label class="flex items-center gap-2 text-sm font-bold text-[#A3C7B9]">
                        <input type="checkbox" name="remove_social" value="1">
                        Remove the social link
                    </label>
                @endif
                @if($today?->photo_path)
                    <label class="flex items-center gap-2 text-sm font-bold text-[#A3C7B9]">
                        <input type="checkbox" name="remove_photo" value="1">
                        Remove today’s picture
                    </label>
                    <img src="{{ route('kids.fajr.photo', ['post' => $today->share_slug]) }}" alt="Today’s picture" class="w-full max-h-64 object-cover rounded-2xl">
                @endif
                <button class="w-full py-4 rounded-2xl bg-[#10B981] text-[#022C22] font-black">Submit your post</button>
            </form>

            @if($today && $today->isApproved())
                <div class="space-y-2">
                    <p class="text-sm font-black text-[#A7F3D0]">Share today’s story</p>
                    @include('kids.fajr.partials.share', [
                        'shareUrl' => route('kids.fajr.show', ['post' => $today->share_slug]),
                        'shareText' => $today->shareText(),
                    ])
                </div>
            @endif

            <a href="{{ route('kids.fajr.wall') }}" class="block text-center text-sm font-black text-[#FBBF24]">See stories other children shared</a>

            @if($recent->isNotEmpty())
                <div class="space-y-2">
                    <h2 class="text-sm font-black uppercase tracking-widest text-[#10B981]">Your mornings</h2>
                    @foreach($recent as $post)
                        <div class="rounded-2xl bg-[#0C271F] border border-[#153F32] px-4 py-3">
                            <p class="text-sm font-black text-[#E6F5EE]">{{ $post->activity_date->format('j M') }} · {{ $post->activityLabel() }}</p>
                            <p class="text-xs font-bold uppercase tracking-widest text-[#A3C7B9]">{{ $post->status }}</p>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
@endsection
