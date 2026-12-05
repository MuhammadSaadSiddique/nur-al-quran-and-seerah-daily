<article class="rounded-[28px] bg-[#0C271F] border border-[#153F32] overflow-hidden flex flex-col">
    @if($post->photo_path)
        <img src="{{ route('kids.fajr.photo', ['post' => $post->share_slug]) }}" alt="Picture from {{ $post->child->publicLabel() }}" class="w-full h-56 object-cover bg-[#051B14]">
    @endif
    <div class="p-5 flex flex-col gap-3 flex-1">
        <div>
            <p class="text-xs font-black uppercase tracking-widest text-[#FBBF24]">{{ $post->activityLabel() }}</p>
            <h2 class="text-xl font-black text-[#E6F5EE] mt-1">{{ $post->child->publicLabel() }}</h2>
            <p class="text-sm text-[#A3C7B9]">{{ $post->activity_date->format('j M Y') }}</p>
        </div>
        <p class="text-[#E6F5EE] whitespace-pre-wrap leading-relaxed">{{ $post->story }}</p>
        @include('kids.fajr.partials.social-link', ['post' => $post])
        <div class="mt-auto space-y-2">
            <p class="text-xs font-black uppercase tracking-widest text-[#A3C7B9]">Share this post</p>
            @include('kids.fajr.partials.share', [
                'shareUrl' => route('kids.fajr.show', ['post' => $post->share_slug]),
                'shareText' => $post->shareText(),
            ])
            <a href="{{ route('kids.fajr.show', ['post' => $post->share_slug]) }}" class="inline-flex text-sm font-black text-[#10B981]">Open story</a>
        </div>
    </div>
</article>
