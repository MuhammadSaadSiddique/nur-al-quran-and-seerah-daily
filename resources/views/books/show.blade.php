@extends('layouts.app')

@php
    $bookDescription = \Illuminate\Support\Str::limit(trim($book->description ?: ($book->title.($book->authorLabel() ? ' by '.$book->authorLabel() : '').'. An open book circle on The Eternal Echo.')), 160);
    $bookKeywords = collect([$book->title, 'Islamic book', 'book circle', 'read online', $book->total_pages.' pages'])
        ->merge($book->authorNames())
        ->filter()
        ->unique()
        ->implode(', ');
    $bookImage = $book->coverUrl() ?: asset(config('seo.image'));
    $bookSchema = [
        '@context' => 'https://schema.org',
        '@type' => 'Book',
        'name' => $book->title,
        'url' => route('books.show', $book),
        'description' => $bookDescription,
        'image' => $bookImage,
        'numberOfPages' => $book->total_pages,
        'inLanguage' => 'en',
        'publisher' => [
            '@type' => 'Organization',
            'name' => config('seo.site_name', 'The Eternal Echo'),
        ],
    ];
    if ($book->published_year) {
        $bookSchema['datePublished'] = (string) $book->published_year;
    }
    if ($book->authorNames() !== []) {
        $bookSchema['author'] = array_map(
            fn (string $name) => ['@type' => 'Person', 'name' => $name],
            $book->authorNames()
        );
    }
@endphp
@section('title', $book->title.' — Book Circle')
@section('meta_description', $bookDescription)
@section('keywords', $bookKeywords)
@section('author_meta', $book->authorLabel() ?: config('seo.author'))
@section('canonical', route('books.show', $book))
@section('og_type', 'book')
@section('og_image', $bookImage)
@section('og_image_alt', $book->title)
@push('meta')
    @foreach($book->authorNames() as $authorName)
        <meta property="book:author" content="{{ $authorName }}">
    @endforeach
    <meta property="book:tag" content="Islamic book">
@endpush
@section('schema')
    <script type="application/ld+json">{!! json_encode($bookSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
@endsection

@section('content')
<div class="max-w-5xl mx-auto space-y-6 pb-28 md:pb-12 animate-fadeIn">
    <a href="{{ route('books.index') }}" class="text-xs font-black uppercase tracking-widest text-emerald-700">All books</a>

    @if(session('success'))
        <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-sm font-bold text-emerald-800">{{ session('success') }}</div>
    @endif
    @error('book')
        <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-sm font-bold text-rose-700">{{ $message }}</div>
    @enderror

    <div class="bg-white rounded-[2rem] p-6 md:p-8 border border-slate-100 shadow-sm space-y-4">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div class="flex gap-4">
                @if($book->coverUrl())
                    <img src="{{ $book->coverUrl() }}" alt="" class="h-28 w-20 rounded-xl object-cover bg-slate-100">
                @endif
                <div class="space-y-1">
                    <h1 class="text-3xl font-black text-slate-900">{{ $book->title }}</h1>
                    @if($book->authorLabel())
                        <p class="font-bold text-slate-500">{{ $book->authorLabel() }}</p>
                    @endif
                </div>
            </div>
            <div class="text-right">
                <p class="text-xs font-black uppercase tracking-widest text-slate-400">Circle</p>
                <p class="text-2xl font-black text-emerald-700">{{ $summary['finished'] }}/{{ $summary['joined'] }} finished</p>
            </div>
        </div>
        @if($book->description)
            <p class="text-slate-600 font-medium">{{ $book->description }}</p>
        @endif
        <div class="flex flex-wrap gap-2 text-xs font-black uppercase tracking-widest">
            <span class="px-3 py-1 rounded-full bg-emerald-50 text-emerald-800">{{ $summary['reading'] }} reading</span>
            <span class="px-3 py-1 rounded-full bg-amber-50 text-amber-800">{{ $summary['awaiting_review'] }} waiting on review</span>
            <span class="px-3 py-1 rounded-full bg-slate-100 text-slate-700">{{ $summary['finished'] }} finished</span>
            <span class="px-3 py-1 rounded-full bg-slate-100 text-slate-700">{{ $book->total_pages }} pages</span>
        </div>
    </div>

    @guest
        <div class="bg-white rounded-3xl p-6 border border-slate-100 shadow-sm space-y-3">
            <h2 class="text-lg font-black text-slate-900">Create an account to read</h2>
            <p class="text-sm font-medium text-slate-500">The catalog is open. Create a free account to join this circle, read the book, or download it.</p>
            <a href="{{ route('login') }}" class="inline-flex px-5 py-3 rounded-xl bg-emerald-600 text-white font-black">Create account</a>
        </div>
    @else
    @if(!$membership)
        <div class="grid gap-4 md:grid-cols-2">
            <form method="POST" action="{{ route('books.join', $book) }}" class="bg-white rounded-3xl p-6 border border-slate-100 shadow-sm space-y-4">
                @csrf
                <h2 class="text-lg font-black text-slate-900">Join this circle</h2>
                <label class="block space-y-2">
                    <span class="text-xs font-black uppercase tracking-widest text-slate-400">Pages a day</span>
                    <input type="number" name="pages_per_day" min="1" max="500" value="{{ old('pages_per_day', 10) }}" required class="w-full p-4 rounded-xl border-2 border-slate-100 font-bold">
                </label>
                <button class="w-full bg-emerald-600 text-white py-3 rounded-xl font-black">Join this book</button>
            </form>
            <form method="POST" action="{{ route('books.already-read', $book) }}" class="bg-white rounded-3xl p-6 border border-slate-100 shadow-sm space-y-4">
                @csrf
                <h2 class="text-lg font-black text-slate-900">I already finished this</h2>
                <p class="text-sm font-medium text-slate-500">This adds the book to your profile. It does not count pages for today.</p>
                <label class="block space-y-2">
                    <span class="text-xs font-black uppercase tracking-widest text-slate-400">Rating</span>
                    <select name="rating" class="w-full p-4 rounded-xl border-2 border-slate-100 font-bold">
                        @for($star = 5; $star >= 1; $star--)
                            <option value="{{ $star }}" @selected((int) old('rating', 5) === $star)>{{ $star }}</option>
                        @endfor
                    </select>
                </label>
                <label class="block space-y-2">
                    <span class="text-xs font-black uppercase tracking-widest text-slate-400">Review</span>
                    <textarea name="body" rows="4" required minlength="20" class="w-full p-4 rounded-xl border-2 border-slate-100 font-medium">{{ old('body') }}</textarea>
                </label>
                <button class="w-full bg-slate-900 text-white py-3 rounded-xl font-black">Add as already read</button>
            </form>
        </div>
    @else
        <div class="bg-white rounded-3xl p-6 border border-slate-100 shadow-sm flex flex-wrap items-center justify-between gap-4">
            <div>
                <p class="text-xs font-black uppercase tracking-widest text-slate-400">Your place</p>
                <p class="text-lg font-black text-slate-900">
                    @if($membership->wasAlreadyRead())
                        Already read
                    @elseif($membership->status === 'awaiting_review')
                        Waiting on review
                    @elseif($membership->isFinished())
                        Finished
                    @else
                        Page {{ $membership->furthest_page }} of {{ $book->total_pages }}
                    @endif
                </p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('books.read', $book) }}" class="px-5 py-3 rounded-xl bg-emerald-600 text-white font-black">Read</a>
                @unless($membership->isFinished())
                    <form method="POST" action="{{ route('books.leave', $book) }}">
                        @csrf
                        <button class="px-5 py-3 rounded-xl bg-slate-100 text-slate-700 font-black">Leave</button>
                    </form>
                @endunless
            </div>
        </div>

        @if($membership->status === 'reading' && !$membership->wasAlreadyRead())
            <form method="POST" action="{{ route('books.goal', $book) }}" class="bg-white rounded-3xl p-6 border border-slate-100 shadow-sm flex flex-wrap items-end gap-3">
                @csrf
                <label class="space-y-2">
                    <span class="text-xs font-black uppercase tracking-widest text-slate-400">Pages a day</span>
                    <input type="number" name="pages_per_day" min="1" max="500" value="{{ $membership->pages_per_day }}" class="p-3 rounded-xl border-2 border-slate-100 font-bold w-32">
                </label>
                <button class="px-5 py-3 rounded-xl bg-slate-900 text-white font-black">Update goal</button>
            </form>
        @endif

        @if($membership->status === 'awaiting_review')
            <form method="POST" action="{{ route('books.review', $book) }}" class="bg-amber-50 rounded-3xl p-6 border border-amber-100 space-y-4">
                @csrf
                <h2 class="text-lg font-black text-amber-950">Review to finish</h2>
                <p class="text-sm font-medium text-amber-900">You reached the last page. The book goes on your profile after this review.</p>
                <select name="rating" class="w-full p-4 rounded-xl border-2 border-amber-100 font-bold">
                    @for($star = 5; $star >= 1; $star--)
                        <option value="{{ $star }}">{{ $star }}</option>
                    @endfor
                </select>
                <textarea name="body" rows="4" required minlength="20" class="w-full p-4 rounded-xl border-2 border-amber-100 font-medium" placeholder="What stayed with you?"></textarea>
                <button class="bg-amber-700 text-white px-5 py-3 rounded-xl font-black">Save review</button>
            </form>
        @endif
    @endif
    @endguest

    <section class="bg-white rounded-[2rem] p-6 border border-slate-100 shadow-sm space-y-4">
        <h2 class="text-lg font-black text-slate-900">Reading today</h2>
        @if(count($board) === 0)
            <p class="text-sm font-medium text-slate-500">Nobody has joined this circle yet.</p>
        @else
            <div class="divide-y divide-slate-100">
                @foreach($board as $member)
                    <div class="py-4 space-y-2">
                        <div class="flex items-center justify-between gap-3">
                            <p class="font-black text-slate-900">{{ $member['name'] }}</p>
                            <p class="text-xs font-black uppercase tracking-widest text-slate-500">
                                @if($member['completion_source'] === 'already_read')
                                    Already read
                                @elseif($member['status'] === 'awaiting_review')
                                    Waiting on review
                                @elseif($member['status'] === 'completed')
                                    Finished
                                @else
                                    Reading
                                @endif
                            </p>
                        </div>
                        <p class="text-sm font-bold text-slate-600">{{ $member['furthest_page'] }} / {{ $member['total_pages'] }} pages · {{ $member['percent'] }}%</p>
                        @if($member['completion_source'] !== 'already_read')
                            <p class="text-sm font-medium text-slate-500">Today {{ $member['pages_today'] }}@if($member['pages_per_day']) of {{ $member['pages_per_day'] }}@endif · {{ $member['days_goal_met'] }} {{ \Illuminate\Support\Str::plural('day', $member['days_goal_met']) }} on pace</p>
                            <div class="h-2 rounded-full bg-slate-100 overflow-hidden">
                                <div class="h-full bg-emerald-500" style="width: {{ $member['percent'] }}%"></div>
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>
        @endif
    </section>

    @if($membership && count($notes))
        <section class="bg-white rounded-[2rem] p-6 border border-slate-100 shadow-sm space-y-4">
            <h2 class="text-lg font-black text-slate-900">Notes and help</h2>
            @foreach($notes as $note)
                <article class="border border-slate-100 rounded-2xl p-4 space-y-2">
                    <p class="text-xs font-black uppercase tracking-widest text-slate-400">Page {{ $note['page'] }} · {{ $note['name'] }} @if($note['word']) · {{ $note['word'] }} @endif</p>
                    <p class="font-medium text-slate-800">{{ $note['body'] }}</p>
                    @foreach($note['replies'] as $reply)
                        <p class="pl-4 text-sm font-medium text-slate-600">{{ $reply['name'] }}: {{ $reply['body'] }}</p>
                    @endforeach
                    @if($note['kind'] === 'help')
                        <form method="POST" action="{{ route('books.notes.store', $book) }}" class="flex gap-2">
                            @csrf
                            <input type="hidden" name="parent_id" value="{{ $note['id'] }}">
                            <input type="hidden" name="kind" value="help">
                            <input name="body" required maxlength="1000" placeholder="Reply" class="flex-1 p-3 rounded-xl border-2 border-slate-100 font-medium">
                            <button class="px-4 rounded-xl bg-slate-900 text-white font-black">Reply</button>
                        </form>
                    @endif
                    <form method="POST" action="{{ route('books.notes.report', [$book, $note['id']]) }}">
                        @csrf
                        <button class="text-xs font-black uppercase tracking-widest text-rose-600">Report</button>
                    </form>
                </article>
            @endforeach
        </section>
    @endif

    @auth
    <form method="POST" action="{{ route('books.report-url', $book) }}" class="bg-white rounded-3xl p-6 border border-slate-100 shadow-sm space-y-3">
        @csrf
        <h2 class="text-lg font-black text-slate-900">Book is not opening</h2>
        <p class="text-sm font-medium text-slate-500">Tell an admin. You can suggest a new link. This does not add a new book.</p>
        <input type="url" name="suggested_url" placeholder="https:// replacement, optional" class="w-full p-4 rounded-xl border-2 border-slate-100 font-medium">
        <button class="px-5 py-3 rounded-xl bg-slate-100 text-slate-800 font-black">Report this link</button>
    </form>
    @endauth
</div>
@endsection
