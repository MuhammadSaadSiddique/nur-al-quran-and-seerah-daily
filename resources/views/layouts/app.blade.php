<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, interactive-widget=resizes-content">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    @include('partials.seo', [
        'seoTitle' => trim($__env->yieldContent('title')) ?: config('seo.title'),
        'seoDescription' => trim($__env->yieldContent('meta_description')) ?: config('seo.description'),
        'seoKeywords' => trim($__env->yieldContent('keywords')) ?: config('seo.keywords'),
        'seoImage' => trim($__env->yieldContent('og_image')) ?: asset(config('seo.image')),
        'seoImageAlt' => trim($__env->yieldContent('og_image_alt')) ?: config('seo.image_alt'),
        'seoCanonical' => trim($__env->yieldContent('canonical')) ?: url()->current(),
        'seoRobots' => trim($__env->yieldContent('robots')) ?: 'index, follow',
        'seoType' => trim($__env->yieldContent('og_type')) ?: 'website',
        'seoAuthor' => trim($__env->yieldContent('author_meta')) ?: config('seo.author'),
    ])
    @stack('meta')
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
    <link rel="icon" href="{{ asset('eternal.png') }}" type="image/png">
    <link rel="apple-touch-icon" href="{{ asset('eternal.png') }}">

    {{-- JSON-LD Structured Data --}}
    @stack('schema')
    @hasSection('schema')
        @yield('schema')
    @else
        <script type="application/ld+json">
        {
            "@@context": "https://schema.org",
            "@@type": "EducationalApplication",
            "name": "The Eternal Echo",
            "url": "{{ url('/') }}",
            "image": "{{ asset(config('seo.image')) }}",
            "description": @json(config('seo.description')),
            "applicationCategory": "EducationalApplication",
            "operatingSystem": "Web",
            "offers": {
                "@@type": "Offer",
                "price": "0",
                "priceCurrency": "USD"
            }
        }
        </script>
    @endif

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <script src="https://cdn.tailwindcss.com"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <script async src="https://www.googletagmanager.com/gtm.js?id=GTM-5LXD7BXQ"></script>
<script>
  window.dataLayer = window.dataLayer || [];
  function gtag(){dataLayer.push(arguments);}
  gtag('js', new Date());
</script>
    <link
        href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&family=Amiri:wght@400;700&family=Scheherazade+New:wght@400;700&display=swap"
        rel="stylesheet">
    <style>
        body {
            font-family: 'Inter', sans-serif;
        }

        .font-arabic {
            font-family: 'Scheherazade New', 'Amiri', serif;
        }

        [x-cloak] {
            display: none !important;
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
            }

            to {
                opacity: 1;
            }
        }

        @keyframes slideUp {
            from {
                transform: translateY(20px);
                opacity: 0;
            }

            to {
                transform: translateY(0);
                opacity: 1;
            }
        }

        .animate-fadeIn {
            animation: fadeIn 0.5s ease-out forwards;
        }

        .animate-slideUp {
            animation: slideUp 0.6s cubic-bezier(0.16, 1, 0.3, 1) forwards;
        }

        .custom-scrollbar::-webkit-scrollbar {
            width: 4px;
        }

        .custom-scrollbar::-webkit-scrollbar-track {
            background: #f1f5f9;
        }

        .custom-scrollbar::-webkit-scrollbar-thumb {
            background: #cbd5e1;
            border-radius: 10px;
        }

        .custom-scrollbar::-webkit-scrollbar-thumb:hover {
            background: #94a3b8;
        }

        html.keyboard-open .mobile-bottom-nav {
            visibility: hidden;
            pointer-events: none;
        }

        @media (max-width: 900px) {
            button,
            input[type="submit"],
            input,
            textarea {
                scroll-margin-bottom: 24px;
            }
        }

        /* Keep fixed dialogs inside the area above the keyboard and let them scroll. */
        html.keyboard-open [class~="fixed"][class~="inset-0"] {
            top: var(--vv-offset-top, 0px) !important;
            bottom: auto !important;
            height: var(--vv-height, 100dvh) !important;
            max-height: var(--vv-height, 100dvh) !important;
            overflow-y: auto !important;
            align-items: flex-start !important;
            justify-content: flex-start !important;
            -webkit-overflow-scrolling: touch;
        }

        html.keyboard-open [class~="fixed"][class~="inset-0"] > :not([class~="fixed"]) {
            margin-top: auto !important;
            margin-bottom: auto !important;
        }
    </style>
    @stack('styles')
</head>

@php
    $childBand = (auth()->check() && auth()->user()->isChild()) ? auth()->user()->kidsBand() : null;
    $littleKids = $childBand === 'little';
    $youngChild = $childBand === 'little' || $childBand === 'growing';
    $kidsCanvas = request()->routeIs('kids.*')
        || ($youngChild && request()->routeIs('home', 'welcome', 'prayer'))
        || ($littleKids && request()->routeIs('lens.surah', 'lens.verse'));
@endphp
<body class="min-h-screen flex flex-col {{ $kidsCanvas ? 'bg-[#051B14] text-[#E6F5EE]' : 'bg-slate-50' }}">

    @if($littleKids)
        <div class="bg-[#0C271F] text-[#E6F5EE] border-b border-[#153F32]" x-data="{ parentOpen: false }">
            <div class="max-w-xl mx-auto px-4 py-3 flex items-center justify-between gap-3">
                <a href="{{ route('kids.index') }}" class="text-lg font-black text-[#A7F3D0]">Games</a>
                <p class="font-black truncate">{{ auth()->user()->publicLabel() }}</p>
                <button type="button" @click="parentOpen = !parentOpen" class="rounded-full bg-[#FBBF24] text-[#451A03] px-4 py-2 text-sm font-black">Parent</button>
            </div>
            <form x-show="parentOpen" x-cloak method="POST" action="{{ route('kids.exit') }}" class="max-w-xl mx-auto px-4 pb-3 flex gap-2">
                @csrf
                <input type="password" name="pin" inputmode="numeric" maxlength="6" placeholder="Parent PIN" required autocomplete="off"
                    class="flex-1 rounded-2xl px-4 py-3 text-slate-900 font-bold">
                <button class="rounded-2xl bg-[#E6F5EE] text-[#022C22] px-4 py-3 font-black">Leave</button>
            </form>
        </div>
    @endif

    @if(auth()->check() && auth()->user()->isChild() && !$littleKids)
        <div class="bg-amber-400 text-slate-900">
            <form method="POST" action="{{ route('kids.exit') }}" class="max-w-7xl mx-auto px-4 py-2 flex flex-wrap items-center gap-2">
                @csrf
                <p class="text-sm font-black mr-auto">{{ auth()->user()->publicLabel() }}</p>
                <input type="password" name="pin" inputmode="numeric" maxlength="6" placeholder="Parent PIN" required autocomplete="off"
                    class="rounded-xl px-3 py-1.5 text-sm font-bold w-36 text-slate-900">
                <button class="text-xs font-black uppercase tracking-widest underline">Exit</button>
            </form>
        </div>
    @endif

    {{-- Header --}}
    @unless($littleKids)
    <header class="bg-slate-900/80 backdrop-blur-md border-b border-white/10 text-white shadow-lg sticky top-0 z-50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-2">
            <a href="{{ $youngChild ? route('kids.index') : route('lens.landing') }}" class="flex items-center space-x-2 shrink-0 min-w-0">
                <div class="p-1 rounded-3xl">
                    <img src="{{ asset('eternal.png') }}" alt="The Eternal Echo" class="w-8 h-8 object-contain">
                </div>
                <span class="hidden xl:inline font-black text-xl tracking-tight text-white">The Eternal Echo</span>
            </a>

            @include('partials.site-nav-data')
            @include('partials.site-nav-bar', ['tone' => 'app'])

            <div class="flex items-center space-x-2 shrink-0">

                @auth
                    @if(auth()->user()->isChild())
                    @else
                    @php
                        $streakStatus = auth()->user()->getStreakStatus();
                    @endphp
                    <div class="relative" x-data="{ open: false }">
                        <button @click="open = !open" 
                                class="flex items-center space-x-1.5 px-3 py-1.5 rounded-xl text-xs font-black transition-all {{ $streakStatus['is_active_today'] ? 'bg-amber-500/20 text-amber-300 border border-amber-400/30' : 'bg-slate-800 text-slate-300 hover:bg-slate-700 border border-slate-700' }}"
                                title="Daily Streak">
                            <span>🔥</span>
                            <span class="lg:hidden">{{ $streakStatus['current_streak'] }}</span>
                            <span class="hidden lg:inline">{{ $streakStatus['current_streak'] }} {{ \Illuminate\Support\Str::plural('Day', $streakStatus['current_streak']) }}</span>
                        </button>

                        <div x-show="open" @click.outside="open = false" x-cloak
                             class="absolute right-0 mt-2 w-72 bg-white rounded-2xl shadow-2xl border border-slate-100 p-5 z-50 text-slate-900 animate-slideUp">
                            <div class="flex items-center justify-between mb-3">
                                <span class="font-black text-sm uppercase tracking-wider text-slate-400">Daily Streak</span>
                                <span class="text-xs font-bold text-amber-600 bg-amber-50 px-2.5 py-0.5 rounded-full">🔥 Best: {{ $streakStatus['longest_streak'] }}d</span>
                            </div>
                            <div class="text-center py-2 space-y-1">
                                <p class="text-3xl font-black text-slate-900">{{ $streakStatus['current_streak'] }} <span class="text-lg text-amber-500">Days</span></p>
                                <p class="text-xs text-slate-500 font-medium">
                                    {{ $streakStatus['is_active_today'] ? 'Streak active today! Keep the consistency alive tomorrow.' : 'Check in today to keep your spiritual consistency!' }}
                                </p>
                            </div>
                            @if(!$streakStatus['is_active_today'])
                                <form action="{{ route('streak.check-in') }}" method="POST" class="mt-4">
                                    @csrf
                                    <button type="submit" class="w-full bg-gradient-to-r from-amber-500 to-orange-500 text-white font-black py-2.5 rounded-xl text-xs shadow-md hover:opacity-95 transition-all">
                                        ⚡ Claim Today's Streak
                                    </button>
                                </form>
                            @else
                                <div class="mt-3 text-center py-2 bg-emerald-50 rounded-xl border border-emerald-100">
                                    <span class="text-xs font-bold text-emerald-700">✅ Completed Today</span>
                                </div>
                            @endif
                        </div>
                    </div>

                    <a href="{{ route('profile') }}"
                        class="flex items-center p-2 rounded-xl text-xs font-black transition-all {{ request()->routeIs('profile') ? 'bg-white/25 text-white border border-white/40' : 'bg-white/10 hover:bg-white/20 text-emerald-100 hover:text-white border border-white/15' }}"
                        title="My Profile"
                        aria-label="My Profile">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                        </svg>
                    </a>

                    <form action="{{ route('logout') }}" method="POST">
                        @csrf
                        <button type="submit"
                            class="p-2 hover:bg-rose-500 rounded-xl transition-colors text-emerald-100 hover:text-white"
                            title="Logout">
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                            </svg>
                        </button>
                    </form>
                    @endif
                @else
                    <a href="{{ route('login') }}"
                        class="bg-white text-emerald-800 px-4 sm:px-6 py-2 rounded-xl text-sm font-black hover:bg-emerald-50 transition-all shadow-lg">
                        Login
                    </a>
                @endauth
            </div>
        </div>
    </header>
    @endunless

    {{-- Main Content --}}
    <main class="flex-grow px-4 py-8 {{ $kidsCanvas ? 'w-full max-w-none bg-[#051B14]' : 'container mx-auto max-w-7xl' }}">
        @if(session('error'))
            <div class="mb-6 p-4 bg-rose-100 border border-rose-200 rounded-2xl text-rose-700 font-bold animate-fadeIn">
                {{ session('error') }}
            </div>
        @endif
        @if(session('success'))
            <div
                class="mb-6 p-4 bg-emerald-100 border border-emerald-200 rounded-2xl text-emerald-700 font-bold animate-fadeIn">
                {{ session('success') }}
            </div>
        @endif
        @yield('content')
    </main>

    {{-- Footer --}}
    @unless($littleKids)
    <footer class="bg-slate-900 text-slate-500 py-12 text-center text-sm pb-24 md:pb-12">
        <div class="max-w-7xl mx-auto px-4 space-y-4">
            <p class="opacity-50 text-slate-400">&copy; {{ date('Y') }} The Eternal Echo. <a
                    href="https://asloobulhayat.com/">Asloob
                    ul Hayat Project.</a></p>
            <div class="flex justify-center">
                @include('partials.play-store-link')
            </div>
            @unless($youngChild)
            <div
                class="flex flex-wrap items-center justify-center gap-4 sm:gap-6 text-[10px] uppercase font-black tracking-widest text-slate-500">
                <a href="{{ route('books.index') }}" class="hover:text-emerald-500 transition-colors">Books</a>
                <a href="{{ route('kids.index') }}" class="hover:text-emerald-500 transition-colors">Islamic games for kids</a>
                <a href="{{ route('kids.fajr.wall') }}" class="hover:text-emerald-500 transition-colors">Kids of Fajr</a>
                <a href="{{ route('quran.history') }}" class="hover:text-emerald-500 transition-colors">History</a>
                <a href="{{ route('scholars.index') }}" class="hover:text-emerald-500 transition-colors">Scholars</a>
                <a href="{{ route('donate') }}" class="text-emerald-400 hover:text-emerald-300 font-black transition-colors">🤲 Sadaqah Jariyah / Donate</a>
                <a href="{{ route('survey.show') }}" class="text-amber-300 hover:text-amber-200 font-black transition-colors">🗳️ Shape the app: 2-min survey</a>
                <a href="{{ route('privacy') }}" class="hover:text-emerald-500 transition-colors">Privacy Policy</a>
                <a href="{{ route('terms') }}" class="hover:text-emerald-500 transition-colors">Terms of Service</a>
                <a href="{{ route('account.delete') }}" class="hover:text-rose-400 transition-colors">Delete Account</a>
            </div>
            @endunless
        </div>
    </footer>

    @include('partials.site-nav-bottom')
    @endunless

    {{-- Global App Feedback Widget (Modal & Trigger) --}}
    @unless(auth()->check() && auth()->user()->isChild())
        @include('partials.app-feedback-modal')
    @endunless

    @stack('scripts')
    <script>
        (function () {
            var root = document.documentElement;

            function syncViewport() {
                var vv = window.visualViewport;
                var height = vv ? vv.height : window.innerHeight;
                var offsetTop = vv ? vv.offsetTop : 0;
                root.style.setProperty('--vv-height', Math.round(height) + 'px');
                root.style.setProperty('--vv-offset-top', Math.round(offsetTop) + 'px');
                var keyboardInset = Math.max(0, window.innerHeight - height - offsetTop);
                root.classList.toggle('keyboard-open', keyboardInset > 72);
            }

            syncViewport();
            if (window.visualViewport) {
                visualViewport.addEventListener('resize', syncViewport);
                visualViewport.addEventListener('scroll', syncViewport);
            }
            window.addEventListener('resize', syncViewport);

            function isTextField(el) {
                if (!el || el.nodeType !== 1 || el.disabled || el.readOnly) return false;
                if (el.tagName === 'TEXTAREA') return true;
                if (el.tagName !== 'INPUT') return false;
                var type = (el.getAttribute('type') || 'text').toLowerCase();
                return ['hidden', 'checkbox', 'radio', 'button', 'submit', 'file', 'range', 'color', 'image'].indexOf(type) === -1;
            }

            function nearestAction(field) {
                var node = field.parentElement;
                while (node && node !== document.body) {
                    var buttons = node.querySelectorAll('button, input[type="submit"]');
                    var fallback = null;
                    for (var i = 0; i < buttons.length; i++) {
                        var button = buttons[i];
                        if (button.disabled || button.offsetParent === null) continue;
                        if (!(field.compareDocumentPosition(button) & Node.DOCUMENT_POSITION_FOLLOWING)) continue;
                        var type = (button.getAttribute('type') || 'submit').toLowerCase();
                        if (type === 'submit') return button;
                        if (!fallback && type !== 'reset') fallback = button;
                    }
                    if (fallback) return fallback;
                    node = node.parentElement;
                }
                return null;
            }

            function revealAction(field) {
                var action = nearestAction(field);
                if (!action) return;
                var fieldRect = field.getBoundingClientRect();
                var actionRect = action.getBoundingClientRect();
                if (actionRect.top - fieldRect.bottom > 480) return;
                action.scrollIntoView({ block: 'nearest', inline: 'nearest' });
            }

            document.addEventListener('focusin', function (event) {
                if (!isTextField(event.target)) return;
                if (window.matchMedia('(min-width: 901px) and (pointer: fine)').matches) return;
                window.setTimeout(function () { revealAction(event.target); }, 60);
                window.setTimeout(function () { revealAction(event.target); }, 340);
            });
        })();
    </script>
</body>

</html>
