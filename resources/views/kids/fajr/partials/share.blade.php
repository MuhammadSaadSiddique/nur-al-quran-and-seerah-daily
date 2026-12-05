@php
    $shareUrl = $shareUrl ?? route('kids.fajr.wall');
    $shareText = $shareText ?? \App\Models\FajrPost::movementShareText();
    $whatsapp = 'https://wa.me/?text='.rawurlencode($shareText.' '.$shareUrl);
    $facebook = 'https://www.facebook.com/sharer/sharer.php?u='.rawurlencode($shareUrl);
    $x = 'https://twitter.com/intent/tweet?text='.rawurlencode($shareText).'&url='.rawurlencode($shareUrl);
@endphp
<div class="flex flex-wrap gap-2" x-data="{ copied: false }">
    <a href="{{ $whatsapp }}" target="_blank" rel="noopener noreferrer" class="px-4 py-2 rounded-full bg-[#25D366] text-[#022C22] text-sm font-black">WhatsApp</a>
    <a href="{{ $facebook }}" target="_blank" rel="noopener noreferrer" class="px-4 py-2 rounded-full bg-[#1877F2] text-white text-sm font-black">Facebook</a>
    <a href="{{ $x }}" target="_blank" rel="noopener noreferrer" class="px-4 py-2 rounded-full bg-[#E6F5EE] text-[#022C22] text-sm font-black">X</a>
    <button type="button" @click="navigator.clipboard.writeText(@js($shareUrl)); copied = true" class="px-4 py-2 rounded-full border border-[#245D4B] text-sm font-black text-[#FBBF24]">
        <span x-text="copied ? 'Copied' : 'Copy link'"></span>
    </button>
</div>
