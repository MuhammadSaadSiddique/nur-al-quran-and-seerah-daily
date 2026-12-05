@extends('layouts.app')
@section('title', 'Islamic Games for Kids | Kids Games')
@section('meta_description', 'Free Islamic games for kids. Play kids games for Arabic letters, qaida, wudu, salah, duas, and short Quran quizzes on The Eternal Echo.')
@section('keywords', 'Islamic games, games for kids, kids games, Islamic games for children, Quran games for kids, Arabic letter games')
@section('canonical', route('kids.index'))
@section('og_image', asset('images/kids/play.jpg'))

@section('schema')
    @php
        $list = [];
        foreach ($games as $index => $game) {
            $list[] = [
                '@type' => 'ListItem',
                'position' => $index + 1,
                'name' => $game['title'],
                'url' => route('kids.play', $game['slug']),
            ];
        }
        $schema = [
            '@context' => 'https://schema.org',
            '@graph' => [
                [
                    '@type' => 'CollectionPage',
                    'name' => 'Islamic games for kids',
                    'description' => 'Free kids games and Islamic games for children: Arabic letters, qaida, wudu, salah, duas, and short Quran quizzes.',
                    'url' => route('kids.index'),
                    'isPartOf' => [
                        '@type' => 'WebSite',
                        'name' => 'The Eternal Echo',
                        'url' => url('/'),
                    ],
                    'mainEntity' => [
                        '@type' => 'ItemList',
                        'name' => 'Kids games',
                        'itemListElement' => $list,
                    ],
                ],
                [
                    '@type' => 'FAQPage',
                    'mainEntity' => [
                        [
                            '@type' => 'Question',
                            'name' => 'What Islamic games can kids play here?',
                            'acceptedAnswer' => [
                                '@type' => 'Answer',
                                'text' => 'The Eternal Echo has free Islamic games for kids. The kids games cover Arabic letters, qaida, wudu, salah, duas, and short quizzes from the Quran.',
                            ],
                        ],
                        [
                            '@type' => 'Question',
                            'name' => 'Are these games for kids free?',
                            'acceptedAnswer' => [
                                '@type' => 'Answer',
                                'text' => 'Yes. The games for kids are free. A parent signs in, adds a child, and the child plays on a phone or a computer.',
                            ],
                        ],
                    ],
                ],
            ],
        ];
    @endphp
    <script type="application/ld+json">{!! json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
@endsection

@section('content')
    <div class="-mx-4 -my-8 px-4 sm:px-6 py-8 sm:py-10">
        <div class="max-w-6xl mx-auto space-y-8">
            <div class="max-w-3xl">
                <h1 class="text-4xl sm:text-5xl font-black text-[#E6F5EE]">Islamic games for kids</h1>
                <p class="text-lg text-[#A3C7B9] mt-3">These Islamic games are free games for kids. Children learn Arabic letters, qaida, wudu, salah, duas, and short stories from the Quran. Pick a kids game and play it on a phone or a computer.</p>
            </div>

            <div id="start" class="max-w-xl rounded-[28px] bg-[#0C271F] border border-[#153F32] p-5">
                @if($guest)
                    <h2 class="text-2xl font-black text-[#E6F5EE]">Play the kids games</h2>
                    <p class="text-[#A3C7B9] mt-2">Sign in, add a child, and start a game. A parent sets the PIN.</p>
                    <a href="{{ route('login') }}" class="inline-block mt-4 px-5 py-3 rounded-2xl bg-[#10B981] text-[#022C22] font-black">Sign in to play</a>
                @else
                    <h2 class="text-2xl font-black text-[#E6F5EE]">Who is playing?</h2>
                    <p class="text-[#A3C7B9] mt-2">Choose a child. The age you set chooses their screen. The PIN is asked again before anyone can leave.</p>
                    @if($children->isEmpty())
                        <p class="font-bold text-[#E6F5EE] mt-4">Add a child in a family circle first, with a 4 to 6 digit PIN.</p>
                        <a href="{{ route('circles.index') }}" class="inline-block mt-4 px-5 py-3 rounded-2xl bg-[#10B981] text-[#022C22] font-black">Open Circles</a>
                    @else
                        <div class="mt-4 space-y-3">
                            @foreach($children as $child)
                                <form method="POST" action="{{ route('kids.enter', $child) }}">
                                    @csrf
                                    <button type="submit" class="w-full text-left rounded-2xl bg-[#051B14] border border-[#245D4B] px-4 py-3">
                                        <span class="block text-lg font-black text-[#E6F5EE]">{{ $child->publicLabel() }}</span>
                                        <span class="block text-sm text-[#A3C7B9] mt-1">Start games</span>
                                    </button>
                                </form>
                            @endforeach
                        </div>
                    @endif
                @endif
            </div>

            <div>
                <h2 class="text-2xl font-black text-[#E6F5EE]">Kids games</h2>
                <p class="text-[#A3C7B9] mt-1">Games for kids, grouped by what they practice.</p>
            </div>
            @include('kids.partials.game-grid')

            <section class="max-w-3xl space-y-4">
                <h2 class="text-2xl font-black text-[#E6F5EE]">Questions parents ask</h2>
                <div>
                    <h3 class="text-lg font-black text-[#E6F5EE]">What Islamic games can kids play here?</h3>
                    <p class="text-[#A3C7B9] mt-1">The Eternal Echo has free Islamic games for kids. The kids games cover Arabic letters, qaida, wudu, salah, duas, and short quizzes from the Quran.</p>
                </div>
                <div>
                    <h3 class="text-lg font-black text-[#E6F5EE]">Are these games for kids free?</h3>
                    <p class="text-[#A3C7B9] mt-1">Yes. The games for kids are free. A parent signs in, adds a child, and the child plays on a phone or a computer.</p>
                </div>
            </section>
        </div>
    </div>
@endsection
