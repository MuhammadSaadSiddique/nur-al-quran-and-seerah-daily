@extends('layouts.app')
@php
    $prayerPlayStoreUrl = 'https://play.google.com/store/apps/details?id=com.asloobulhayat.eternalecho';
    $prayerSeoDescription = "Find accurate daily Salah times, Jumu'ah & Jamat schedules, and a masjid near me with women's prayer area, wudu, parking, and wheelchair access on The Eternal Echo.";
    $prayerSchema = [
        '@context' => 'https://schema.org',
        '@graph' => [
            [
                '@type' => 'WebPage',
                'name' => "Salah Times & Masjid Near Me (Women's Prayer Area, Jamat Times) — The Eternal Echo",
                'description' => $prayerSeoDescription,
                'url' => route('prayer'),
            ],
            [
                '@type' => 'MobileApplication',
                'name' => 'The Eternal Echo: Quran & Salah',
                'operatingSystem' => 'Android',
                'applicationCategory' => 'LifestyleApplication',
                'downloadUrl' => $prayerPlayStoreUrl,
                'offers' => [
                    '@type' => 'Offer',
                    'price' => '0',
                    'priceCurrency' => 'USD',
                ],
            ],
            [
                '@type' => 'FAQPage',
                'mainEntity' => [
                    [
                        '@type' => 'Question',
                        'name' => "How do I find a masjid near me with a women's prayer area?",
                        'acceptedAnswer' => [
                            '@type' => 'Answer',
                            'text' => "Open the Mosque & Jamat Directory in The Eternal Echo Android app to search nearby masajid by distance and check community-verified facilities including women's prayer areas, wudu areas, parking, and wheelchair access.",
                        ],
                    ],
                    [
                        '@type' => 'Question',
                        'name' => 'How are daily Salah and Jamat times provided?',
                        'acceptedAnswer' => [
                            '@type' => 'Answer',
                            'text' => 'Daily Salah times (Fajr, Sunrise, Dhuhr, Asr, Maghrib, Isha) are calculated astronomically for your coordinates with Hanafi and Standard Asr support, alongside community-verified Jamat and Jumu’ah times for local mosques.',
                        ],
                    ],
                    [
                        '@type' => 'Question',
                        'name' => 'Can I add or update a local mosque and its Jamat schedule?',
                        'acceptedAnswer' => [
                            '@type' => 'Answer',
                            'text' => 'Yes. Users can add missing masajid, submit or verify Jamat times, and update facility details such as sisters’ prayer space, wudu, parking, and wheelchair accessibility.',
                        ],
                    ],
                ],
            ],
        ],
    ];
@endphp
@section('title', "Salah Times & Masjid Near Me (Women's Prayer Area, Jamat Times) — The Eternal Echo")
@section('meta_description', $prayerSeoDescription)
@section('keywords', "masjid near me, mosque near me, pray area for women, women's prayer area mosque, sisters prayer space, jamat times near me, jumuah prayer times, salah times today, adhan reminder app, wudu area mosque, wheelchair accessible mosque, The Eternal Echo")
@section('canonical', route('prayer'))
@section('schema')
    <script type="application/ld+json">{!! json_encode($prayerSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
@endsection

@section('content')
    @php $childSalah = auth()->check() && auth()->user()->isChild() && auth()->user()->kidsBand() !== 'teen'; @endphp
    <div class="max-w-xl mx-auto space-y-8 pb-10 animate-fadeIn {{ $childSalah ? '-mx-4 -my-8 px-4 py-8 bg-[#051B14] text-[#E6F5EE] min-h-[70vh]' : '' }}" x-data="prayerPage()">
        <div class="text-center space-y-3">
            @if($childSalah)
                <a href="{{ route('kids.index') }}" class="text-sm font-black text-[#10B981]">← Games</a>
            @endif
            <p class="text-xs font-black uppercase tracking-[0.2em] {{ $childSalah ? 'text-[#FBBF24]' : 'text-emerald-700' }}">Salah</p>
            <h1 class="text-4xl font-black {{ $childSalah ? 'text-[#E6F5EE]' : 'text-slate-900' }}">Prayer times</h1>
            <p class="font-medium {{ $childSalah ? 'text-[#A3C7B9]' : 'text-slate-600' }}">{{ $childSalah ? 'These are the salah times for today.' : 'Fajr and Isha use the Karachi method. Asr uses the Hanafi shadow.' }}</p>
        </div>

        @if($points > 0)
            <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 p-4 rounded-2xl text-sm font-bold text-center">
                {{ \App\Services\ContributionPoints::note($points) }}
            </div>
        @endif

        @if($schedule)
            <div class="bg-white rounded-[2rem] p-6 shadow-xl border border-slate-100 space-y-3">
                <p class="text-[10px] font-black uppercase tracking-widest text-slate-400">{{ $localDate }}</p>
                @php
                    $rows = [
                        'fajr' => 'Fajr',
                        'sunrise' => 'Sunrise',
                        'dhuhr' => $isFriday ? "Jumu'ah" : 'Dhuhr',
                        'asr' => 'Asr',
                        'maghrib' => 'Maghrib',
                        'isha' => 'Isha',
                    ];
                @endphp
                @foreach($rows as $key => $label)
                    <div class="flex items-center justify-between py-3 border-b border-slate-100 last:border-0">
                        <span class="font-bold text-slate-700">{{ $label }}</span>
                        <span class="font-black text-emerald-700 text-lg">{{ $schedule[$key] }}</span>
                    </div>
                @endforeach
            </div>
            <button type="button" @click="locate()"
                class="w-full bg-slate-900 text-white py-4 rounded-xl font-black hover:bg-emerald-800 transition-all">
                Use my location again
            </button>
            @if($childSalah && auth()->user()->kidsBand() === 'little')
                <a href="{{ route('kids.index') }}" class="block text-center text-lg font-black text-[#FBBF24]">Back to games</a>
            @else
                <a href="{{ $childSalah ? route('kids.fajr') : route('kids.fajr.wall') }}" class="block text-center font-black {{ $childSalah ? 'text-[#FBBF24]' : 'text-emerald-700' }}">
                    {{ $childSalah ? 'Add today’s Kids of Fajr story' : 'Kids of Fajr stories' }}
                </a>
            @endif
        @else
            <div class="bg-white rounded-[2rem] p-8 shadow-xl border border-slate-100 space-y-4 text-center">
                <p class="text-slate-600 font-medium">Share your location to see today’s salah times.</p>
                <button type="button" @click="locate()"
                    class="w-full bg-emerald-600 text-white py-4 rounded-xl font-black hover:bg-emerald-700 transition-all">
                    Show prayer times
                </button>
                <p x-show="denied" x-cloak class="text-sm font-bold text-rose-600">Location was blocked. Allow it in the browser and try again.</p>
            </div>
        @endif

        @if(!$childSalah)
            <section class="bg-white rounded-[2rem] p-6 shadow-sm border border-slate-100 space-y-3">
                <p class="text-[10px] font-black uppercase tracking-[0.2em] text-emerald-700">Nearby Masajid &amp; Jamat Directory</p>
                <h2 class="text-xl font-black text-slate-900">Find a masjid near you with a women’s prayer area</h2>
                <p class="text-sm font-medium text-slate-600">
                    Use the Eternal Echo Android app to discover nearby masajid, compare walking or driving distance, check Jumu’ah and daily Jamat times, and filter facilities like a women’s prayer area, wudu space, parking, and wheelchair access.
                </p>
                <a href="{{ $prayerPlayStoreUrl }}" target="_blank" rel="noopener noreferrer"
                    class="inline-flex items-center justify-center w-full sm:w-auto px-5 py-3 rounded-xl bg-emerald-700 text-white text-sm font-black hover:bg-emerald-800 transition-all">
                    Open Mosque Directory on Google Play
                </a>
            </section>
        @endif
    </div>

    <script>
        function prayerPage() {
            return {
                denied: false,
                locate() {
                    if (!navigator.geolocation) {
                        this.denied = true;
                        return;
                    }
                    navigator.geolocation.getCurrentPosition((pos) => {
                        const url = new URL(window.location.href);
                        url.searchParams.set('latitude', pos.coords.latitude.toFixed(5));
                        url.searchParams.set('longitude', pos.coords.longitude.toFixed(5));
                        url.searchParams.set('tz', (-new Date().getTimezoneOffset() / 60).toString());
                        window.location.replace(url.toString());
                    }, () => {
                        this.denied = true;
                    }, { enableHighAccuracy: false, maximumAge: 300000, timeout: 8000 });
                }
            };
        }
    </script>
@endsection
