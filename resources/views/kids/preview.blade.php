@extends('layouts.app')
@section('title', $game['title'].' — Islamic Game for Kids')
@section('meta_description', $game['blurb'].' A free kids game on The Eternal Echo, one of our Islamic games for children.')
@section('keywords', $game['title'].', Islamic games, games for kids, kids games')
@section('canonical', route('kids.play', $game['slug']))
@section('og_image', asset('images/kids/'.($game['slug'] === 'balloon-pop' ? 'play.jpg' : 'letters.jpg')))

@section('schema')
    @php
        $schema = [
            '@context' => 'https://schema.org',
            '@type' => 'Game',
            'name' => $game['title'],
            'description' => $game['blurb'],
            'url' => route('kids.play', $game['slug']),
            'genre' => 'Islamic games for kids',
            'isPartOf' => [
                '@type' => 'CollectionPage',
                'name' => 'Islamic games for kids',
                'url' => route('kids.index'),
            ],
        ];
    @endphp
    <script type="application/ld+json">{!! json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
@endsection

@section('content')
    @php
        $photo = match ($game['category']) {
            'LETTERS' => 'letters.jpg',
            'QAIDA & TAJWEED' => 'quran.jpg',
            'DUAS & SALAH' => 'salah.jpg',
            default => 'quiz.jpg',
        };
        if ($game['slug'] === 'balloon-pop') {
            $photo = 'play.jpg';
        }
    @endphp
    <div class="-mx-4 -my-8 px-4 sm:px-6 py-8 sm:py-10">
        <div class="max-w-3xl mx-auto space-y-6">
            <a href="{{ route('kids.index') }}" class="text-sm font-black text-[#10B981]">All kids games</a>
            <img src="{{ asset('images/kids/'.$photo) }}" alt="{{ $game['title'] }}. {{ $game['blurb'] }}" class="w-full h-56 object-cover rounded-[28px]">
            <div>
                <p class="text-sm font-bold text-[#FBBF24]">Islamic game for kids</p>
                <h1 class="text-4xl font-black text-[#E6F5EE] mt-1">{{ $game['title'] }}</h1>
                <p class="text-lg text-[#A3C7B9] mt-3">{{ $game['blurb'] }} This is a free kids game for children learning at home.</p>
            </div>
            @auth
                <a href="{{ route('kids.index') }}#start" class="inline-block px-5 py-3 rounded-2xl bg-[#10B981] text-[#022C22] font-black">Choose a child to play</a>
            @else
                <a href="{{ route('login') }}" class="inline-block px-5 py-3 rounded-2xl bg-[#10B981] text-[#022C22] font-black">Sign in to play</a>
            @endauth

            @if($related !== [])
                <div class="space-y-3">
                    <h2 class="text-2xl font-black text-[#E6F5EE]">More games for kids</h2>
                    <ul class="space-y-2">
                        @foreach($related as $item)
                            <li>
                                <a href="{{ route('kids.play', $item['slug']) }}" class="font-black text-[#A7F3D0]">{{ $item['title'] }}</a>
                                <span class="text-[#A3C7B9]"> — {{ $item['blurb'] }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </div>
    </div>
@endsection
