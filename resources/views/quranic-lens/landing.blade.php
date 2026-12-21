@php
    $playStoreUrl = 'https://play.google.com/store/apps/details?id=com.asloobulhayat.eternalecho';
    $projectUrl = 'https://asloobulhayat.com';
    $landingTitle = 'The Eternal Echo — Quran, Seerah, Salah & Masjid Directory';
    $landingDescription = 'Connected Islamic learning: Quranic Lens, root search, para & Seerah quizzes, Salah times, masjid near me, authentic duas, book circles & kids games.';
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @include('partials.seo', [
        'seoTitle' => $landingTitle,
        'seoDescription' => $landingDescription,
        'seoKeywords' => "The Eternal Echo, Asloob ul Hayat, Quranic Lens, Quran quizzes, Seerah quizzes, masjid near me, women's prayer area, salah times, jamat times, authentic duas, Islamic book circles, Islamic competitions, kids Islamic games, Quran root word search",
        'seoCanonical' => route('lens.landing'),
    ])
    <link rel="icon" href="{{ asset('eternal.png') }}" type="image/png">

    <script type="application/ld+json">
    {
        "@@context": "https://schema.org",
        "@@type": "WebSite",
        "name": "The Eternal Echo",
        "alternateName": "The Eternal Echo & Quranic Lens",
        "url": "{{ route('lens.landing') }}",
        "publisher": {
            "@@type": "Organization",
            "name": "Asloob ul Hayat",
            "url": "{{ $projectUrl }}",
            "sameAs": [
                "{{ $projectUrl }}",
                "{{ route('lens.landing') }}",
                "{{ $playStoreUrl }}"
            ],
            "logo": {
                "@@type": "ImageObject",
                "url": "{{ asset('eternal.png') }}"
            }
        }
    }
    </script>
    <script type="application/ld+json">
    {
        "@@context": "https://schema.org",
        "@@type": "WebPage",
        "name": @json($landingTitle),
        "description": @json($landingDescription),
        "image": "{{ asset(config('seo.image')) }}",
        "url": "{{ route('lens.landing') }}",
        "publisher": {
            "@@type": "Organization",
            "name": "Asloob ul Hayat",
            "url": "{{ $projectUrl }}",
            "logo": {
                "@@type": "ImageObject",
                "url": "{{ asset('eternal.png') }}"
            }
        }
    }
    </script>
    <script type="application/ld+json">
    {
        "@@context": "https://schema.org",
        "@@type": "MobileApplication",
        "name": "The Eternal Echo",
        "operatingSystem": "ANDROID",
        "applicationCategory": "EducationalApplication",
        "offers": {
            "@@type": "Offer",
            "price": "0",
            "priceCurrency": "USD"
        },
        "installUrl": "{{ $playStoreUrl }}",
        "url": "{{ $playStoreUrl }}"
    }
    </script>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Amiri:ital,wght@0,400;0,700;1,400&family=Cinzel:wght@600;700&family=Inter:wght@300;400;500;600;700;800&family=Scheherazade+New:wght@400;700&display=swap" rel="stylesheet">

    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Inter', 'sans-serif'],
                        quran: ['Amiri', 'serif'],
                        cinzel: ['Cinzel', 'serif']
                    },
                    colors: {
                        emerald: {
                            950: '#061712',
                            900: '#0a231b',
                            850: '#0d2b23',
                            800: '#11382e',
                            700: '#1b4d40',
                            600: '#236553'
                        },
                        gold: {
                            300: '#f6e58d',
                            400: '#e6ca65',
                            500: '#d4af37',
                            600: '#b89428',
                            700: '#997a1d'
                        }
                    }
                }
            }
        }
    </script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <script src="https://unpkg.com/lucide@0.460.0/dist/umd/lucide.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>

    <style>
        .islamic-pattern {
            background-image: radial-gradient(#d4af37 0.75px, transparent 0.75px), radial-gradient(#d4af37 0.75px, #071913 0.75px);
            background-size: 30px 30px;
            background-position: 0 0, 15px 15px;
            opacity: 0.06;
        }

        @keyframes glow-pulse {
            0%, 100% { opacity: 0.35; transform: scale(1); }
            50% { opacity: 0.65; transform: scale(1.05); }
        }
        .animate-glow {
            animation: glow-pulse 7s ease-in-out infinite;
        }

        .glass-panel {
            background: rgba(13, 43, 35, 0.65);
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            border: 1px solid rgba(212, 175, 55, 0.18);
        }

        .glass-card-hover {
            transition: all 0.3s cubic-bezier(0.16, 1, 0.3, 1);
        }
        .glass-card-hover:hover {
            border-color: rgba(212, 175, 55, 0.45);
            transform: translateY(-3px);
            box-shadow: 0 12px 30px -10px rgba(0, 0, 0, 0.6), 0 0 20px 0 rgba(212, 175, 55, 0.12);
        }

        [x-cloak] { display: none !important; }
    </style>
</head>

<body class="bg-emerald-950 text-slate-100 font-sans selection:bg-gold-500 selection:text-emerald-950 antialiased relative overflow-x-hidden min-h-screen">

    <div class="fixed inset-0 pointer-events-none overflow-hidden -z-10">
        <div class="islamic-pattern absolute inset-0"></div>
        <div class="absolute top-0 left-1/2 -translate-x-1/2 w-[700px] h-[700px] bg-gold-500/10 rounded-full blur-[140px] animate-glow"></div>
        <div class="absolute top-[40%] -left-48 w-96 h-96 bg-emerald-700/20 rounded-full blur-[100px]"></div>
        <div class="absolute bottom-10 -right-48 w-96 h-96 bg-gold-600/10 rounded-full blur-[120px]"></div>
    </div>

    <header class="sticky top-0 z-50 backdrop-blur-md bg-emerald-950/80 border-b border-emerald-800/40">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-20 flex items-center justify-between gap-4">
            <a href="{{ route('lens.landing') }}" class="flex items-center gap-3 group min-w-0">
                <div class="w-11 h-11 rounded-xl bg-gradient-to-br from-gold-400 to-gold-600 p-[1px] shadow-lg shadow-gold-500/20 flex items-center justify-center shrink-0 group-hover:scale-105 transition-transform">
                    <div class="w-full h-full bg-emerald-900 rounded-[11px] flex items-center justify-center overflow-hidden">
                        <img src="{{ asset('eternal.png') }}" alt="The Eternal Echo" class="w-8 h-8 object-contain">
                    </div>
                </div>
                <div class="min-w-0">
                    <span class="font-cinzel text-lg sm:text-xl font-bold tracking-wider text-slate-50 block truncate">ETERNAL ECHO</span>
                    <span class="text-[10px] sm:text-xs text-gold-400/80 tracking-widest font-mono block -mt-0.5">BY ASLOOB UL HAYAT</span>
                </div>
            </a>

            @include('partials.site-nav-data')
            @include('partials.site-nav-bar', ['tone' => 'marketing'])

            <div class="flex items-center gap-2 sm:gap-3 shrink-0">
                @include('partials.site-nav-mobile')

                @auth
                    <a href="{{ route('profile') }}" class="hidden sm:inline text-sm font-medium text-slate-300 hover:text-gold-400">Profile</a>
                @else
                    <a href="{{ route('login') }}" class="hidden sm:inline text-sm font-medium text-slate-300 hover:text-gold-400">Create account</a>
                @endauth

                <a href="{{ $playStoreUrl }}" target="_blank" rel="noopener noreferrer"
                    class="inline-flex items-center gap-2 px-3 sm:px-4 py-2 rounded-lg bg-gold-500 hover:bg-gold-400 text-emerald-950 font-semibold text-xs sm:text-sm shadow-md shadow-gold-500/20 transition-all">
                    <i data-lucide="play" class="w-4 h-4 fill-emerald-950"></i>
                    <span class="hidden sm:inline">Get on</span> Play Store
                </a>
            </div>
        </div>
    </header>

    @include('partials.android-app-prompt', ['tone' => 'dark', 'playStoreUrl' => $playStoreUrl])

    <main>
        <section id="interactive-preview" class="relative pt-12 pb-20 lg:pt-20 lg:pb-28 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid lg:grid-cols-12 gap-12 lg:gap-8 items-center">
                <div class="lg:col-span-7 space-y-6 text-center lg:text-left">
                    <div class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full border border-gold-500/30 bg-gold-500/10 text-gold-400 text-xs font-medium tracking-wide">
                        <span class="w-2 h-2 rounded-full bg-gold-400 animate-ping"></span>
                        <span>Now live on Google Play</span>
                        <span class="text-gold-500/50">•</span>
                        <span class="text-slate-300">Ad-free & respectful</span>
                    </div>

                    <h1 class="text-4xl sm:text-5xl lg:text-6xl font-bold tracking-tight text-white leading-[1.15]">
                        Deepen Your Quranic Memory & <span class="text-gold-400">Seerah Reflection.</span>
                    </h1>

                    <div class="py-1">
                        <p class="font-quran text-2xl sm:text-3xl text-gold-300/90 leading-relaxed" dir="rtl">
                            أَفَلَا يَتَدَبَّرُونَ الْقُرْآنَ
                        </p>
                        <p class="text-xs text-slate-400 font-light italic mt-0.5">
                            "Do they not then reflect upon the Quran?" (Surah An-Nisa 4:82)
                        </p>
                    </div>

                    <p class="text-base sm:text-lg text-slate-300 max-w-2xl mx-auto lg:mx-0 leading-relaxed font-light">
                        A companion from <span class="text-gold-400 font-medium">Asloob ul Hayat</span> for reading, review, and research.
                        Walk all <span class="text-gold-400 font-medium">30 paras</span>, follow the
                        <span class="text-gold-400 font-medium">chronological Seerah</span>, keep authentic duas, open books and lectures, and use the
                        <span class="text-gold-400 font-medium">Quranic Lens</span> where verses meet Hadith, history, and science.
                    </p>

                    <div class="pt-2 flex flex-col sm:flex-row items-center justify-center lg:justify-start gap-4">
                        <a href="{{ $playStoreUrl }}" target="_blank" rel="noopener noreferrer"
                            class="w-full sm:w-auto flex items-center justify-center gap-3 px-6 py-3.5 rounded-xl bg-slate-900 border border-gold-500/40 hover:border-gold-400 shadow-xl shadow-black/40 transition-all group">
                            <svg class="w-7 h-7 text-gold-400" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                <path d="M3,20.5V3.5C3,2.91 3.34,2.39 3.84,2.15L13.69,12L3.84,21.85C3.34,21.6 3,21.09 3,20.5M16.81,15.12L6.05,21.34L14.54,12.85L16.81,15.12M20.16,10.81C20.5,11.08 20.75,11.5 20.75,12C20.75,12.5 20.53,12.9 20.18,13.18L17.89,14.5L15.39,12L17.89,9.5L20.16,10.81M6.05,2.66L16.81,8.88L14.54,11.15L6.05,2.66Z"/>
                            </svg>
                            <div class="text-left">
                                <p class="text-[10px] uppercase font-semibold text-slate-400 tracking-wider">Get it on</p>
                                <p class="text-base font-bold text-white group-hover:text-gold-400 transition-colors -mt-0.5">Google Play</p>
                            </div>
                        </a>

                        <a href="{{ route('welcome') }}"
                            class="w-full sm:w-auto flex items-center justify-center gap-3 px-6 py-3.5 rounded-xl glass-panel hover:bg-emerald-800/40 text-slate-200 hover:text-white font-medium text-sm transition-all">
                            <i data-lucide="book-open" class="w-5 h-5 text-gold-400"></i>
                            <span>Read on the Web</span>
                        </a>

                        <button type="button" onclick="toggleQRModal()"
                            class="p-3.5 rounded-xl glass-panel hover:bg-emerald-800/40 text-gold-400 border border-emerald-700/50 transition-colors"
                            title="Scan QR code to download" aria-label="Show download QR code">
                            <i data-lucide="qr-code" class="w-5 h-5"></i>
                        </button>
                    </div>

                    <div class="pt-4 grid grid-cols-3 gap-3 border-t border-emerald-800/40 max-w-xl mx-auto lg:mx-0">
                        <div class="text-left">
                            <div class="text-gold-400 font-bold text-lg">30 Paras</div>
                            <div class="text-xs text-slate-400">Quiz coverage</div>
                        </div>
                        <div class="text-left">
                            <div class="text-gold-400 font-bold text-lg">Ad-free</div>
                            <div class="text-xs text-slate-400">On the web and app</div>
                        </div>
                        <div class="text-left">
                            <div class="text-gold-400 font-bold text-lg">Quranic Lens</div>
                            <div class="text-xs text-slate-400">Verse connections</div>
                        </div>
                    </div>
                </div>

                <div class="lg:col-span-5 flex justify-center">
                    <div class="relative w-full max-w-[340px]">
                        <div class="absolute -inset-1.5 bg-gradient-to-tr from-gold-500/30 to-emerald-600/30 rounded-[44px] blur-xl opacity-75"></div>
                        <div class="relative rounded-[40px] border-4 border-emerald-700/60 bg-emerald-950 shadow-2xl overflow-hidden p-2">
                            <div class="h-5 w-32 bg-emerald-900 mx-auto rounded-b-xl flex items-center justify-center gap-2 mb-2">
                                <div class="w-8 h-1 rounded-full bg-emerald-800"></div>
                                <div class="w-2 h-2 rounded-full bg-emerald-800"></div>
                            </div>
                            <div class="bg-emerald-900/90 rounded-[30px] p-4 text-slate-100 space-y-4 border border-emerald-800/50">
                                <div class="flex items-center justify-between border-b border-emerald-800/60 pb-3">
                                    <div class="flex items-center gap-2">
                                        <span class="w-2 h-2 rounded-full bg-emerald-400"></span>
                                        <span class="text-[10px] font-semibold tracking-wider text-gold-400">PARA 1 • ALIF LAM MEEM</span>
                                    </div>
                                    <span class="px-2 py-0.5 rounded text-[10px] bg-gold-500/20 text-gold-300 font-mono">Q 04/10</span>
                                </div>
                                <div class="bg-emerald-950/70 p-3.5 rounded-xl border border-gold-500/20 text-center space-y-1">
                                    <div class="text-gold-400 text-xs font-medium">Tadabbur & recall</div>
                                    <p class="font-quran text-lg text-slate-100 leading-relaxed" dir="rtl">إِيَّاكَ نَعْبُدُ وَإِيَّاكَ نَسْتَعِينُ</p>
                                    <p class="text-[11px] text-slate-400">Surah Al-Fatihah (1:5)</p>
                                </div>
                                <p class="text-xs font-medium text-slate-200">
                                    What principle is established by placing worship before seeking help?
                                </p>
                                <div class="space-y-2 text-xs" id="mockup-quiz-options">
                                    <button type="button" onclick="handleMockupAnswer(this, false)" class="w-full text-left p-2.5 rounded-lg border border-emerald-700/60 bg-emerald-850/60 hover:bg-emerald-800/70 transition-all">
                                        A) Worldly means come before worship
                                    </button>
                                    <button type="button" onclick="handleMockupAnswer(this, true)" class="w-full text-left p-2.5 rounded-lg border border-gold-500/40 bg-emerald-850/60 hover:bg-emerald-800/70 transition-all">
                                        B) Devotion to Allah comes before asking His aid
                                    </button>
                                    <button type="button" onclick="handleMockupAnswer(this, false)" class="w-full text-left p-2.5 rounded-lg border border-emerald-700/60 bg-emerald-850/60 hover:bg-emerald-800/70 transition-all">
                                        C) Dua is only valid after charity
                                    </button>
                                </div>
                                <div class="p-2.5 rounded-lg bg-emerald-950/80 border border-gold-500/30 text-[10px] space-y-1">
                                    <div class="flex items-center gap-1.5 text-gold-400 font-semibold">
                                        <i data-lucide="check-circle" class="w-3.5 h-3.5"></i>
                                        <span>Context</span>
                                    </div>
                                    <p class="text-slate-300">Worship is the aim. Asking Allah for help is the way that aim is reached.</p>
                                </div>
                                <div class="flex items-center justify-between text-[11px] text-slate-400 pt-1 border-t border-emerald-800/50">
                                    <span class="flex items-center gap-1 text-gold-400">
                                        <i data-lucide="flame" class="w-3.5 h-3.5"></i> Daily streak
                                    </span>
                                    <a href="{{ route('quiz.learning') }}" class="text-gold-400 hover:text-gold-300">Try a quiz</a>
                                </div>
                            </div>
                            <div class="w-24 h-1 bg-emerald-700/50 mx-auto rounded-full mt-3"></div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section id="features" class="py-16 bg-emerald-900/20 border-y border-emerald-800/40 relative">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="text-center max-w-2xl mx-auto mb-12">
                    <span class="text-xs uppercase font-mono tracking-widest text-gold-400">Asloob ul Hayat</span>
                    <h2 class="text-3xl sm:text-4xl font-bold text-white mt-1">What Eternal Echo holds</h2>
                    <p class="text-slate-300 text-sm sm:text-base mt-2">Books, lectures, competitions, salah, and research on the web. Adhan reminders, nearby mosques, and root-word search are in the Android app.</p>
                </div>

                <div class="grid md:grid-cols-2 lg:grid-cols-4 gap-6">
                    <a href="{{ route('books.index') }}" class="glass-panel p-6 rounded-2xl glass-card-hover space-y-3 block">
                        <div class="flex items-center justify-between">
                            <div class="w-12 h-12 rounded-xl bg-gold-500/10 border border-gold-500/20 flex items-center justify-center text-gold-400">
                                <i data-lucide="library" class="w-6 h-6"></i>
                            </div>
                            <span class="text-[10px] font-bold uppercase tracking-widest text-gold-400">New</span>
                        </div>
                        <h3 class="text-lg font-bold text-white">Books and reading circles</h3>
                        <p class="text-xs sm:text-sm text-slate-300 leading-relaxed">Open Islamic books, keep a reading goal, and join a circle with notes and progress.</p>
                        <div class="text-[11px] text-gold-400/80 font-mono pt-2">Open books</div>
                    </a>
                    <a href="{{ route('lectures.index') }}" class="glass-panel p-6 rounded-2xl glass-card-hover space-y-3 block">
                        <div class="flex items-center justify-between">
                            <div class="w-12 h-12 rounded-xl bg-gold-500/10 border border-gold-500/20 flex items-center justify-center text-gold-400">
                                <i data-lucide="play-circle" class="w-6 h-6"></i>
                            </div>
                            <span class="text-[10px] font-bold uppercase tracking-widest text-gold-400">New</span>
                        </div>
                        <h3 class="text-lg font-bold text-white">Lectures</h3>
                        <p class="text-xs sm:text-sm text-slate-300 leading-relaxed">Watch talks from listed speakers, including lectures linked to Quran verses.</p>
                        <div class="text-[11px] text-gold-400/80 font-mono pt-2">Open lectures</div>
                    </a>
                    <a href="{{ route('competitions.index') }}" class="glass-panel p-6 rounded-2xl glass-card-hover space-y-3 block">
                        <div class="flex items-center justify-between">
                            <div class="w-12 h-12 rounded-xl bg-gold-500/10 border border-gold-500/20 flex items-center justify-center text-gold-400">
                                <i data-lucide="trophy" class="w-6 h-6"></i>
                            </div>
                            <span class="text-[10px] font-bold uppercase tracking-widest text-gold-400">New</span>
                        </div>
                        <h3 class="text-lg font-bold text-white">Competitions</h3>
                        <p class="text-xs sm:text-sm text-slate-300 leading-relaxed">Join a live challenge, earn points from daily learning, and unlock the reward.</p>
                        <div class="text-[11px] text-gold-400/80 font-mono pt-2">Open competitions</div>
                    </a>
                    <a href="{{ route('quiz.learning') }}" class="glass-panel p-6 rounded-2xl glass-card-hover space-y-3 block">
                        <div class="w-12 h-12 rounded-xl bg-gold-500/10 border border-gold-500/20 flex items-center justify-center text-gold-400">
                            <i data-lucide="book-open-check" class="w-6 h-6"></i>
                        </div>
                        <h3 class="text-lg font-bold text-white">Para-by-para quizzes</h3>
                        <p class="text-xs sm:text-sm text-slate-300 leading-relaxed">All 30 juz, with easier and harder questions for review and for those still learning.</p>
                        <div class="text-[11px] text-gold-400/80 font-mono pt-2">Open quizzes</div>
                    </a>
                    <a href="{{ route('seerah') }}" class="glass-panel p-6 rounded-2xl glass-card-hover space-y-3 block">
                        <div class="w-12 h-12 rounded-xl bg-gold-500/10 border border-gold-500/20 flex items-center justify-center text-gold-400">
                            <i data-lucide="history" class="w-6 h-6"></i>
                        </div>
                        <h3 class="text-lg font-bold text-white">Seerah timelines</h3>
                        <p class="text-xs sm:text-sm text-slate-300 leading-relaxed">The life of Prophet Muhammad ﷺ in sequence, from the early years through revelation and Madinah.</p>
                        <div class="text-[11px] text-gold-400/80 font-mono pt-2">Open Seerah</div>
                    </a>
                    <a href="{{ route('duas.index') }}" class="glass-panel p-6 rounded-2xl glass-card-hover space-y-3 block">
                        <div class="w-12 h-12 rounded-xl bg-gold-500/10 border border-gold-500/20 flex items-center justify-center text-gold-400">
                            <i data-lucide="sparkles" class="w-6 h-6"></i>
                        </div>
                        <h3 class="text-lg font-bold text-white">Duas with meaning</h3>
                        <p class="text-xs sm:text-sm text-slate-300 leading-relaxed">Authentic supplications with word-by-word meaning, translation, and Quran or Hadith references.</p>
                        <div class="text-[11px] text-gold-400/80 font-mono pt-2">Open duas</div>
                    </a>
                    <a href="{{ route('welcome') }}" class="glass-panel p-6 rounded-2xl glass-card-hover space-y-3 block">
                        <div class="w-12 h-12 rounded-xl bg-gold-500/10 border border-gold-500/20 flex items-center justify-center text-gold-400">
                            <i data-lucide="layers" class="w-6 h-6"></i>
                        </div>
                        <h3 class="text-lg font-bold text-white">The Quranic Lens</h3>
                        <p class="text-xs sm:text-sm text-slate-300 leading-relaxed">Verse connections to Hadith, Seerah, history, science, and earlier scripture, reviewed by researchers.</p>
                        <div class="text-[11px] text-gold-400/80 font-mono pt-2">Open research</div>
                    </a>
                    <a href="{{ route('prayer') }}" class="glass-panel p-6 rounded-2xl glass-card-hover space-y-3 block">
                        <div class="w-12 h-12 rounded-xl bg-gold-500/10 border border-gold-500/20 flex items-center justify-center text-gold-400">
                            <i data-lucide="clock" class="w-6 h-6"></i>
                        </div>
                        <h3 class="text-lg font-bold text-white">Salah times</h3>
                        <p class="text-xs sm:text-sm text-slate-300 leading-relaxed">Fajr through Isha for your location, with the Karachi method and the Hanafi Asr shadow.</p>
                        <div class="text-[11px] text-gold-400/80 font-mono pt-2">Open prayer times</div>
                    </a>
                    <a href="{{ route('kids.index') }}" class="glass-panel p-6 rounded-2xl glass-card-hover space-y-3 block">
                        <div class="w-12 h-12 rounded-xl bg-gold-500/10 border border-gold-500/20 flex items-center justify-center text-gold-400">
                            <i data-lucide="gamepad-2" class="w-6 h-6"></i>
                        </div>
                        <h3 class="text-lg font-bold text-white">Islamic games for kids</h3>
                        <p class="text-xs sm:text-sm text-slate-300 leading-relaxed">Free kids games for Arabic letters, qaida, wudu, salah, duas, and short Quran quizzes.</p>
                        <div class="text-[11px] text-gold-400/80 font-mono pt-2">Open kids games</div>
                    </a>
                    <a href="{{ route('kids.fajr.wall') }}" class="glass-panel p-6 rounded-2xl glass-card-hover space-y-3 block">
                        <div class="w-12 h-12 rounded-xl bg-gold-500/10 border border-gold-500/20 flex items-center justify-center text-gold-400">
                            <i data-lucide="sunrise" class="w-6 h-6"></i>
                        </div>
                        <h3 class="text-lg font-bold text-white">Kids of Fajr</h3>
                        <p class="text-xs sm:text-sm text-slate-300 leading-relaxed">Children tell one Fajr story a day, add a picture, and share it so more kids join the movement.</p>
                        <div class="text-[11px] text-gold-400/80 font-mono pt-2">Open the stories</div>
                    </a>
                    <a href="{{ route('scholars.index') }}" class="glass-panel p-6 rounded-2xl glass-card-hover space-y-3 block">
                        <div class="w-12 h-12 rounded-xl bg-gold-500/10 border border-gold-500/20 flex items-center justify-center text-gold-400">
                            <i data-lucide="graduation-cap" class="w-6 h-6"></i>
                        </div>
                        <h3 class="text-lg font-bold text-white">Scholars</h3>
                        <p class="text-xs sm:text-sm text-slate-300 leading-relaxed">Fields, sources, and published works of the scholars listed on Eternal Echo.</p>
                        <div class="text-[11px] text-gold-400/80 font-mono pt-2">Open scholars</div>
                    </a>
                    <a href="{{ $playStoreUrl }}" target="_blank" rel="noopener noreferrer" class="glass-panel p-6 rounded-2xl glass-card-hover space-y-3 block">
                        <div class="flex items-center justify-between">
                            <div class="w-12 h-12 rounded-xl bg-gold-500/10 border border-gold-500/20 flex items-center justify-center text-gold-400">
                                <i data-lucide="map-pin" class="w-6 h-6"></i>
                            </div>
                            <span class="text-[10px] font-bold uppercase tracking-widest text-gold-400">Android app</span>
                        </div>
                        <h3 class="text-lg font-bold text-white">Mosques and adhan</h3>
                        <p class="text-xs sm:text-sm text-slate-300 leading-relaxed">Nearby masajid, jamat times, and exact adhan reminders that stay on time through the day.</p>
                        <div class="text-[11px] text-gold-400/80 font-mono pt-2">Get the Android app</div>
                    </a>
                    <a href="{{ $playStoreUrl }}" target="_blank" rel="noopener noreferrer" class="glass-panel p-6 rounded-2xl glass-card-hover space-y-3 block">
                        <div class="flex items-center justify-between">
                            <div class="w-12 h-12 rounded-xl bg-gold-500/10 border border-gold-500/20 flex items-center justify-center text-gold-400">
                                <i data-lucide="search" class="w-6 h-6"></i>
                            </div>
                            <span class="text-[10px] font-bold uppercase tracking-widest text-gold-400">Android app</span>
                        </div>
                        <h3 class="text-lg font-bold text-white">Root-word search</h3>
                        <p class="text-xs sm:text-sm text-slate-300 leading-relaxed">Look up an Arabic root across the Quran, then open the verse in Quranic Lens.</p>
                        <div class="text-[11px] text-gold-400/80 font-mono pt-2">Get the Android app</div>
                    </a>
                </div>

                <div class="mt-10 grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-4 text-center">
                    <div class="rounded-2xl border border-emerald-800/50 bg-emerald-950/40 py-4">
                        <p class="text-2xl font-bold text-gold-400">{{ max($stats['science'], 25) }}+</p>
                        <p class="text-[10px] uppercase tracking-wider text-slate-400 mt-1">Science links</p>
                    </div>
                    <div class="rounded-2xl border border-emerald-800/50 bg-emerald-950/40 py-4">
                        <p class="text-2xl font-bold text-gold-400">{{ max($stats['seerah'], 18) }}+</p>
                        <p class="text-[10px] uppercase tracking-wider text-slate-400 mt-1">Seerah contexts</p>
                    </div>
                    <div class="rounded-2xl border border-emerald-800/50 bg-emerald-950/40 py-4">
                        <p class="text-2xl font-bold text-gold-400">{{ max($stats['hadith'], 35) }}+</p>
                        <p class="text-[10px] uppercase tracking-wider text-slate-400 mt-1">Hadith links</p>
                    </div>
                    <div class="rounded-2xl border border-emerald-800/50 bg-emerald-950/40 py-4">
                        <p class="text-2xl font-bold text-gold-400">{{ max($stats['history'], 15) }}+</p>
                        <p class="text-[10px] uppercase tracking-wider text-slate-400 mt-1">History links</p>
                    </div>
                    <div class="rounded-2xl border border-emerald-800/50 bg-emerald-950/40 py-4">
                        <p class="text-2xl font-bold text-gold-400">{{ max($stats['scripture'], 20) }}+</p>
                        <p class="text-[10px] uppercase tracking-wider text-slate-400 mt-1">Scripture links</p>
                    </div>
                    <div class="rounded-2xl border border-emerald-800/50 bg-emerald-950/40 py-4">
                        <p class="text-2xl font-bold text-white">{{ max($stats['researchers'], 50) }}+</p>
                        <p class="text-[10px] uppercase tracking-wider text-slate-400 mt-1">Researchers</p>
                    </div>
                </div>
            </div>
        </section>

        <section id="kids-games" class="py-16 border-y border-emerald-800/40">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
                <div class="flex flex-wrap items-end justify-between gap-4">
                    <div class="max-w-2xl">
                        <span class="text-xs uppercase font-mono tracking-widest text-gold-400">Games for kids</span>
                        <h2 class="text-3xl font-bold text-white mt-1">Islamic games for kids</h2>
                        <p class="text-slate-300 mt-2">Free kids games for Arabic letters, qaida, wudu, salah, duas, and short quizzes from the Quran. A parent signs in, and a child plays.</p>
                    </div>
                    <a href="{{ route('kids.index') }}" class="text-sm font-bold text-gold-400">All kids games</a>
                </div>
                @php
                    $featuredKids = array_values(array_filter([
                        \App\Support\KidsGames::find('balloon-pop'),
                        \App\Support\KidsGames::find('wudu-steps'),
                        \App\Support\KidsGames::find('salah-steps'),
                        \App\Support\KidsGames::find('prophet-stories'),
                    ]));
                    $featuredPhotos = [
                        'balloon-pop' => 'play.jpg',
                        'wudu-steps' => 'salah.jpg',
                        'salah-steps' => 'salah.jpg',
                        'prophet-stories' => 'quiz.jpg',
                    ];
                @endphp
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    @foreach($featuredKids as $game)
                        <a href="{{ route('kids.play', $game['slug']) }}" class="rounded-2xl overflow-hidden border border-emerald-800/50 bg-emerald-950/40 block">
                            <img src="{{ asset('images/kids/'.($featuredPhotos[$game['slug']] ?? 'letters.jpg')) }}" alt="{{ $game['title'] }}. {{ $game['blurb'] }}" class="h-32 w-full object-cover">
                            <span class="block p-4">
                                <span class="block font-bold text-white">{{ $game['title'] }}</span>
                                <span class="block text-sm text-slate-300 mt-1">{{ $game['blurb'] }}</span>
                            </span>
                        </a>
                    @endforeach
                </div>
            </div>
        </section>

        <section id="kids-of-fajr" class="py-16 border-y border-emerald-800/40 bg-emerald-950/30">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
                <div class="flex flex-wrap items-end justify-between gap-4">
                    <div>
                        <span class="text-xs uppercase font-mono tracking-widest text-gold-400">Kids of Fajr</span>
                        <h2 class="text-3xl font-bold text-white mt-1">Posts from the children</h2>
                        <p class="text-slate-300 mt-2 max-w-2xl">Morning stories and pictures, after a parent approves them. Share a post so another child joins.</p>
                    </div>
                    <a href="{{ route('kids.fajr.wall') }}" class="text-sm font-bold text-gold-400">All posts</a>
                </div>
                @if(($fajrPosts ?? collect())->isNotEmpty())
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                        @foreach($fajrPosts as $post)
                            @include('kids.fajr.partials.card', ['post' => $post])
                        @endforeach
                    </div>
                @else
                    <p class="text-slate-300">No posts yet. The first approved Fajr story will show here.</p>
                @endif
            </div>
        </section>

        <section id="support" class="py-16 border-y border-emerald-800/40">
            <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="glass-panel rounded-3xl p-6 sm:p-10 flex flex-col lg:flex-row lg:items-center gap-6">
                    <div class="flex-1 space-y-2">
                        <span class="text-xs uppercase font-mono tracking-widest text-gold-400">Sadaqah Jariyah</span>
                        <h2 class="text-2xl sm:text-3xl font-bold text-white">Help keep the Quran and Duas free</h2>
                        <p class="text-slate-300 text-sm leading-relaxed max-w-2xl">
                            Share your details on the donate page, then continue to secure Whop checkout. Your support keeps the servers, translations, and research online.
                        </p>
                    </div>
                    <a href="{{ route('donate') }}" class="inline-flex items-center justify-center gap-2 px-6 py-3.5 rounded-xl bg-gold-500 hover:bg-gold-400 text-emerald-950 font-semibold text-sm shadow-md shadow-gold-500/20 transition-all shrink-0">
                        Donate
                    </a>
                </div>
            </div>
        </section>

        <section id="links" class="py-16 max-w-5xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="glass-panel rounded-3xl p-6 sm:p-10 relative overflow-hidden">
                <div class="absolute -right-16 -top-16 w-52 h-52 bg-gold-500/10 rounded-full blur-3xl pointer-events-none"></div>
                <div class="space-y-6 relative">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                        <div>
                            <span class="text-xs font-mono uppercase text-gold-400 tracking-wider">Direct access</span>
                            <h2 class="text-2xl sm:text-3xl font-bold text-white">Install and share Eternal Echo</h2>
                        </div>
                        <div class="inline-flex items-center gap-2 self-start sm:self-auto px-3 py-1 rounded-full bg-emerald-800/80 border border-emerald-600/50 text-xs text-emerald-200">
                            <i data-lucide="shield-check" class="w-4 h-4 text-gold-400"></i> Google Play listing
                        </div>
                    </div>

                    <div class="space-y-2">
                        <label class="text-xs font-medium text-slate-300 flex items-center gap-2">
                            <i data-lucide="play" class="w-3.5 h-3.5 text-gold-400"></i>
                            Google Play
                        </label>
                        <div class="flex items-center gap-2">
                            <div class="flex-1 bg-emerald-950/90 border border-emerald-800/80 rounded-xl px-4 py-3 text-xs sm:text-sm font-mono text-slate-300 truncate">{{ $playStoreUrl }}</div>
                            <button type="button" onclick="copyToClipboard(playStoreUrl, 'copy-play-btn')" id="copy-play-btn"
                                class="px-4 py-3 rounded-xl bg-gold-500 hover:bg-gold-400 text-emerald-950 font-semibold text-xs sm:text-sm flex items-center gap-2">
                                <i data-lucide="copy" class="w-4 h-4"></i>
                                <span class="btn-text">Copy</span>
                            </button>
                            <a href="{{ $playStoreUrl }}" target="_blank" rel="noopener noreferrer"
                                class="px-4 py-3 rounded-xl glass-panel hover:bg-emerald-800/50 text-slate-200 text-xs sm:text-sm flex items-center gap-1.5">
                                <i data-lucide="external-link" class="w-4 h-4"></i>
                                <span class="hidden sm:inline">Open</span>
                            </a>
                        </div>
                    </div>

                    <div class="space-y-2">
                        <label class="text-xs font-medium text-slate-300 flex items-center gap-2">
                            <i data-lucide="globe" class="w-3.5 h-3.5 text-gold-400"></i>
                            Asloob ul Hayat
                        </label>
                        <div class="flex items-center gap-2">
                            <div class="flex-1 bg-emerald-950/90 border border-emerald-800/80 rounded-xl px-4 py-3 text-xs sm:text-sm font-mono text-slate-300 truncate">{{ $projectUrl }}</div>
                            <button type="button" onclick="copyToClipboard(projectUrl, 'copy-web-btn')" id="copy-web-btn"
                                class="px-4 py-3 rounded-xl glass-panel text-gold-400 font-semibold text-xs sm:text-sm flex items-center gap-2">
                                <i data-lucide="copy" class="w-4 h-4"></i>
                                <span class="btn-text">Copy</span>
                            </button>
                            <a href="{{ $projectUrl }}" target="_blank" rel="noopener noreferrer"
                                class="px-4 py-3 rounded-xl glass-panel hover:bg-emerald-800/50 text-slate-200 text-xs sm:text-sm flex items-center gap-1.5">
                                <i data-lucide="external-link" class="w-4 h-4"></i>
                                <span class="hidden sm:inline">Visit</span>
                            </a>
                        </div>
                    </div>

                    <div class="pt-4 border-t border-emerald-800/40 flex flex-col sm:flex-row items-center justify-between gap-4 text-xs text-slate-400">
                        <p>Android app on Google Play • The same library is open on the web</p>
                        <div class="flex items-center gap-3">
                            <button type="button" onclick="shareViaWebShare()" class="hover:text-gold-400 flex items-center gap-1">
                                <i data-lucide="share-2" class="w-3.5 h-3.5"></i> Share app
                            </button>
                            <span>•</span>
                            <button type="button" onclick="toggleQRModal()" class="hover:text-gold-400 flex items-center gap-1">
                                <i data-lucide="qr-code" class="w-3.5 h-3.5"></i> Show QR
                            </button>
                            <span>•</span>
                            <a href="{{ route('books.index') }}" class="hover:text-gold-400">Books</a>
                            <span>•</span>
                            <a href="{{ route('lectures.index') }}" class="hover:text-gold-400">Lectures</a>
                            <span>•</span>
                            <a href="{{ route('competitions.index') }}" class="hover:text-gold-400">Competitions</a>
                            <span>•</span>
                            <a href="{{ route('scholars.index') }}" class="hover:text-gold-400">Scholars</a>
                            <span>•</span>
                            <a href="{{ route('researchers.onboarding') }}" class="hover:text-gold-400">Join research</a>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </main>

    <div id="qr-modal" class="fixed inset-0 z-[60] hidden items-center justify-center p-4 bg-black/70 backdrop-blur-sm">
        <div class="glass-panel bg-emerald-950 border border-gold-500/40 rounded-2xl max-w-sm w-full p-6 text-center space-y-4 shadow-2xl relative">
            <button type="button" onclick="toggleQRModal()" class="absolute top-4 right-4 text-slate-400 hover:text-white" aria-label="Close QR code">
                <i data-lucide="x" class="w-5 h-5"></i>
            </button>
            <div class="w-10 h-10 rounded-full bg-gold-500/10 border border-gold-500/30 text-gold-400 flex items-center justify-center mx-auto">
                <i data-lucide="smartphone" class="w-5 h-5"></i>
            </div>
            <div>
                <h3 class="text-lg font-bold text-white">Scan with your phone</h3>
                <p class="text-xs text-slate-400 mt-1">The camera opens Eternal Echo on Google Play.</p>
            </div>
            <div class="flex justify-center p-4 bg-white rounded-xl shadow-inner mx-auto w-fit">
                <div id="qrcode-target"></div>
            </div>
            <div class="text-[11px] font-mono text-gold-400/80">com.asloobulhayat.eternalecho</div>
        </div>
    </div>

    <div id="toast" class="fixed bottom-6 right-6 z-[70] bg-emerald-800 border border-gold-400/50 text-white px-4 py-2.5 rounded-xl shadow-2xl text-xs flex items-center gap-2 translate-y-16 opacity-0 transition-all duration-300 pointer-events-none">
        <i data-lucide="check" class="w-4 h-4 text-gold-400"></i>
        <span id="toast-message">Link copied.</span>
    </div>

    <footer class="border-t border-emerald-800/40 py-10 text-center text-xs text-slate-400 space-y-4">
        <div class="flex justify-center items-center gap-2">
            <img src="{{ asset('eternal.png') }}" alt="" class="w-7 h-7 object-contain">
            <span class="font-cinzel text-sm text-white tracking-wider">ETERNAL ECHO</span>
        </div>
        <p>© {{ date('Y') }} Asloob ul Hayat. Eternal Echo is for respectful Quran and Seerah study.</p>
        <div class="flex flex-wrap justify-center gap-4 sm:gap-6 uppercase tracking-widest text-[10px] font-bold">
            <a href="{{ route('donate') }}" class="text-gold-400 hover:text-gold-300">Sadaqah Jariyah</a>
            <a href="{{ route('privacy') }}" class="hover:text-gold-400">Privacy</a>
            <a href="{{ route('terms') }}" class="hover:text-gold-400">Terms</a>
            <a href="{{ route('account.delete') }}" class="hover:text-rose-300">Delete account</a>
            <a href="{{ $projectUrl }}" class="hover:text-gold-400" target="_blank" rel="noopener noreferrer">Asloob ul Hayat</a>
        </div>
    </footer>

    @include('partials.app-feedback-modal')

    <script>
        const playStoreUrl = @json($playStoreUrl);
        const projectUrl = @json($projectUrl);

        document.addEventListener('DOMContentLoaded', () => {
            if (window.lucide) lucide.createIcons();
        });

        let qrGenerated = false;
        function initQRCode() {
            if (qrGenerated || typeof QRCode === 'undefined') return;
            new QRCode(document.getElementById('qrcode-target'), {
                text: playStoreUrl,
                width: 160,
                height: 160,
                colorDark: '#061712',
                colorLight: '#ffffff',
                correctLevel: QRCode.CorrectLevel.H
            });
            qrGenerated = true;
        }

        function toggleQRModal() {
            const modal = document.getElementById('qr-modal');
            const opening = modal.classList.contains('hidden');
            modal.classList.toggle('hidden', !opening);
            modal.classList.toggle('flex', opening);
            if (opening) initQRCode();
        }

        function copyToClipboard(textToCopy, btnId) {
            const done = () => {
                showToast('Copied link.');
                const btn = document.getElementById(btnId);
                const textSpan = btn ? btn.querySelector('.btn-text') : null;
                if (!textSpan) return;
                const original = textSpan.innerText;
                textSpan.innerText = 'Copied';
                setTimeout(() => { textSpan.innerText = original; }, 2000);
            };

            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(textToCopy).then(done).catch(() => fallbackCopy(textToCopy, done));
                return;
            }
            fallbackCopy(textToCopy, done);
        }

        function fallbackCopy(textToCopy, done) {
            const tempInput = document.createElement('input');
            tempInput.value = textToCopy;
            document.body.appendChild(tempInput);
            tempInput.select();
            try {
                document.execCommand('copy');
                done();
            } catch (err) {
                showToast('Copy the link from the box.');
            }
            document.body.removeChild(tempInput);
        }

        function showToast(msg) {
            const toast = document.getElementById('toast');
            document.getElementById('toast-message').innerText = msg;
            toast.classList.remove('translate-y-16', 'opacity-0');
            toast.classList.add('translate-y-0', 'opacity-100');
            setTimeout(() => {
                toast.classList.add('translate-y-16', 'opacity-0');
                toast.classList.remove('translate-y-0', 'opacity-100');
            }, 3000);
        }

        function shareViaWebShare() {
            if (navigator.share) {
                navigator.share({
                    title: 'Eternal Echo: Quran & Seerah',
                    text: 'Quran quizzes, Seerah, duas, and Quranic Lens research from Asloob ul Hayat.',
                    url: playStoreUrl,
                }).catch(() => {});
            } else {
                copyToClipboard(playStoreUrl, 'copy-play-btn');
            }
        }

        function handleMockupAnswer(buttonElement, isCorrect) {
            const parent = document.getElementById('mockup-quiz-options');
            parent.querySelectorAll('button').forEach((btn) => {
                btn.classList.remove('border-emerald-400', 'bg-emerald-600/30', 'border-rose-500', 'bg-rose-900/30');
            });
            if (isCorrect) {
                buttonElement.classList.add('border-emerald-400', 'bg-emerald-600/30');
                showToast('Yes. Worship comes first, then help.');
            } else {
                buttonElement.classList.add('border-rose-500', 'bg-rose-900/30');
                showToast('Look at the order of the verse.');
            }
        }
    </script>
</body>
</html>
