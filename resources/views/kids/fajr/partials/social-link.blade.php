@if($post->social_url)
    <a href="{{ $post->social_url }}" target="_blank" rel="noopener noreferrer nofollow" class="inline-flex items-center rounded-full bg-[#FBBF24] px-4 py-2 text-sm font-black text-[#022C22]">
        Their {{ $post->socialLabel() }} post
    </a>
@endif
