@php
    $whatsappChannel = 'https://whatsapp.com/channel/0029Vb4oKo58F2pEPOj0x20n';
@endphp
@unless(auth()->check() && auth()->user()->isChild())
<section aria-label="Support and WhatsApp community" class="rounded-[2rem] border border-emerald-200 bg-gradient-to-br from-emerald-50 via-white to-amber-50 p-6 md:p-8 shadow-sm">
    <div class="flex flex-col lg:flex-row lg:items-center gap-6">
        <div class="flex-1 space-y-2 min-w-0">
            <p class="text-[10px] font-black uppercase tracking-widest text-emerald-700">Sadaqah Jariyah</p>
            <h2 class="text-xl md:text-2xl font-black text-slate-900 tracking-tight">Help keep the Quran and Duas free</h2>
            <p class="text-sm text-slate-600 leading-relaxed max-w-2xl">
                The Eternal Echo stays free and ad-free because of your support. A donation keeps the servers, translations, and research online for everyone who reads here.
            </p>
            <p class="text-sm text-slate-600 leading-relaxed">
                Join us on WhatsApp for updates and more collaboration.
            </p>
        </div>
        <div class="flex flex-col sm:flex-row lg:flex-col gap-3 shrink-0">
            <a href="{{ route('donate') }}"
                class="inline-flex items-center justify-center gap-2 px-5 py-3 rounded-2xl bg-emerald-700 hover:bg-emerald-800 text-white text-sm font-black shadow-md transition-colors">
                <span aria-hidden="true">🤲</span>
                <span>Donate</span>
            </a>
            <a href="{{ $whatsappChannel }}" target="_blank" rel="noopener noreferrer"
                class="inline-flex items-center justify-center gap-2 px-5 py-3 rounded-2xl bg-[#25D366] hover:bg-[#1ebe5d] text-[#022C22] text-sm font-black transition-colors">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                    <path d="M20.5 3.5A11 11 0 0 0 2.1 16.8L1 23l6.4-1.1A11 11 0 0 0 20.5 3.5zm-8.5 17a9.1 9.1 0 0 1-4.6-1.3l-.3-.2-3.8.6.6-3.7-.2-.3A9.1 9.1 0 1 1 12 20.5zm5-6.8c-.3-.1-1.6-.8-1.8-.9s-.4-.1-.6.1-.7.9-.8 1-.3.2-.6.1a7.4 7.4 0 0 1-2.2-1.4 8.2 8.2 0 0 1-1.5-1.9c-.2-.3 0-.4.1-.6l.4-.5.2-.3a.4.4 0 0 0 0-.4c0-.1-.6-1.4-.8-1.9s-.4-.4-.6-.4h-.5a1 1 0 0 0-.7.3 3 3 0 0 0-.9 2.2 5.2 5.2 0 0 0 1.1 2.8 11.8 11.8 0 0 0 4.6 4 15 15 0 0 0 1.5.6 3.6 3.6 0 0 0 1.7.1 2.7 2.7 0 0 0 1.8-1.3 2.2 2.2 0 0 0 .2-1.3c-.1-.1-.3-.2-.6-.3z"/>
                </svg>
                <span>Join us on WhatsApp</span>
            </a>
        </div>
    </div>
</section>
@endunless
