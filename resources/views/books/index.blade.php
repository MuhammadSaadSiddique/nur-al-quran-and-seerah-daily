@extends('layouts.app')

@php
    $listedBooks = collect($books);
    $bookNames = $listedBooks->flatMap(fn ($book) => array_filter([$book->title, ...$book->authorNames()]))->unique()->values();
    $lead = 'Open book circles on The Eternal Echo. Read together: ';
    $titles = [];
    foreach ($listedBooks->pluck('title') as $title) {
        $next = $titles === [] ? $title : implode(', ', [...$titles, $title]);
        if (strlen($lead.$next.'.') > 155) {
            break;
        }
        $titles[] = $title;
    }
    $catalogDescription = $titles === []
        ? 'Open book circles for Islamic books. Read at your own pace and keep a finished book on your profile.'
        : $lead.implode(', ', $titles).'.';
    $catalogCover = $listedBooks->first(fn ($book) => filled($book->coverUrl()));
@endphp
@section('title', 'Islamic Book Circles — The Eternal Echo')
@section('meta_description', $catalogDescription)
@section('keywords', collect(['Islamic books', 'book circle', 'read Quran', 'Seerah books', 'hadith books'])->merge($bookNames)->unique()->implode(', '))
@section('canonical', route('books.index'))
@section('og_image', $catalogCover?->coverUrl() ?: asset(config('seo.image')))
@section('og_image_alt', $catalogCover ? $catalogCover->title : 'Islamic book circles on The Eternal Echo')
@php
    $booksCollectionSchema = [
        '@context' => 'https://schema.org',
        '@type' => 'CollectionPage',
        'name' => 'Islamic Book Circles — The Eternal Echo',
        'description' => $catalogDescription,
        'url' => route('books.index'),
        'mainEntity' => [
            '@type' => 'ItemList',
            'numberOfItems' => $listedBooks->count(),
            'itemListElement' => $listedBooks->values()->map(function ($book, $index) {
                $item = [
                    '@type' => 'Book',
                    'name' => $book->title,
                    'url' => route('books.show', $book),
                ];
                if ($book->authorNames() !== []) {
                    $item['author'] = array_map(
                        fn (string $name) => ['@type' => 'Person', 'name' => $name],
                        $book->authorNames()
                    );
                }
                return [
                    '@type' => 'ListItem',
                    'position' => $index + 1,
                    'item' => $item,
                ];
            })->all(),
        ],
    ];
@endphp
@section('schema')
    <script type="application/ld+json">{!! json_encode($booksCollectionSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
@endsection

@section('content')
<div class="max-w-5xl mx-auto space-y-6 pb-10 animate-fadeIn">
    <div class="flex items-start justify-between gap-4">
        <div class="space-y-2">
            <h1 class="text-3xl font-black text-slate-900">Book circles</h1>
            <p class="text-slate-500 font-medium">Join a book, choose how many pages you will read each day, and finish it with everyone already reading. Kids and adults share the same circle.</p>
        </div>
        @auth
            <button type="button" onclick="document.getElementById('add-book-dialog').showModal()" class="shrink-0 px-5 py-3 rounded-xl bg-emerald-700 text-white font-black">Add book</button>
        @else
            <a href="{{ route('login') }}" class="shrink-0 px-5 py-3 rounded-xl bg-emerald-700 text-white font-black">Log in to add a book</a>
        @endauth
    </div>

    @auth
    <button type="button" onclick="document.getElementById('add-book-dialog').showModal()" class="fixed right-0 top-1/2 z-40 -translate-y-1/2 rounded-l-2xl bg-emerald-800 px-3 py-8 text-xs font-black uppercase tracking-widest text-white shadow-lg [writing-mode:vertical-rl]">Add book</button>

    <dialog id="add-book-dialog" class="w-[min(36rem,calc(100%-2rem))] rounded-3xl p-0 backdrop:bg-slate-900/50">
        <form method="POST" action="{{ route('books.store') }}" enctype="multipart/form-data" class="bg-white p-6 space-y-4">
            @csrf
            <div class="flex items-start justify-between gap-3">
                <div>
                    <h2 class="text-lg font-black text-slate-900">Add a book that is not listed</h2>
                    <p class="text-sm font-medium text-slate-500">Only public domain or openly licensed books can be added. The file stays on its own website.</p>
                </div>
                <button type="button" onclick="this.closest('dialog').close()" class="text-sm font-black text-slate-400">Close</button>
            </div>
            <input name="title" value="{{ old('title') }}" required placeholder="Title" class="w-full p-4 rounded-xl border-2 border-slate-100 font-bold">
            <div class="space-y-2" id="author-fields">
                @foreach(old('authors', [old('author', '')]) as $authorName)
                    <input name="authors[]" value="{{ $authorName }}" placeholder="Author" class="w-full p-4 rounded-xl border-2 border-slate-100 font-bold">
                @endforeach
            </div>
            <button type="button" id="add-author" class="text-sm font-black text-emerald-700">Add another author</button>
            <input type="number" name="total_pages" min="1" max="20000" value="{{ old('total_pages') }}" required placeholder="Pages" class="w-full p-4 rounded-xl border-2 border-slate-100 font-bold">
            <input type="number" name="published_year" min="1" max="{{ now()->year }}" value="{{ old('published_year') }}" required placeholder="Year first published" class="w-full p-4 rounded-xl border-2 border-slate-100 font-bold">
            <label class="block space-y-2">
                <span class="text-xs font-black uppercase tracking-widest text-slate-400">Rights</span>
                <select name="rights_basis" required class="w-full p-4 rounded-xl border-2 border-slate-100 font-bold">
                    <option value="public_domain" @selected(old('rights_basis', 'public_domain') === 'public_domain')">Public domain</option>
                    <option value="open_license" @selected(old('rights_basis') === 'open_license')">Open license</option>
                </select>
            </label>
            <input name="rights_note" value="{{ old('rights_note') }}" maxlength="240" placeholder="License name, required for an open license" class="w-full p-4 rounded-xl border-2 border-slate-100 font-medium">
            <input name="source_url" value="{{ old('source_url') }}" required placeholder="https:// link to the book" class="w-full p-4 rounded-xl border-2 border-slate-100 font-medium">
            <label class="block space-y-2">
                <span class="text-xs font-black uppercase tracking-widest text-slate-400">Book image</span>
                <input type="file" name="cover" accept="image/jpeg,image/png,image/webp" class="w-full text-sm font-medium text-slate-600">
            </label>
            <textarea name="description" rows="2" placeholder="Short description, optional" class="w-full p-4 rounded-xl border-2 border-slate-100 font-medium">{{ old('description') }}</textarea>
            @error('cover')<p class="text-sm font-bold text-rose-600">{{ $message }}</p>@enderror
            @error('published_year')<p class="text-sm font-bold text-rose-600">{{ $message }}</p>@enderror
            @error('rights_basis')<p class="text-sm font-bold text-rose-600">{{ $message }}</p>@enderror
            @error('rights_note')<p class="text-sm font-bold text-rose-600">{{ $message }}</p>@enderror
            @error('book')<p class="text-sm font-bold text-rose-600">{{ $message }}</p>@enderror
            <button class="px-5 py-3 rounded-xl bg-emerald-600 text-white font-black">Add this book</button>
        </form>
    </dialog>
    @endauth

    @if(session('success'))
        <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-sm font-bold text-emerald-800">{{ session('success') }}</div>
    @endif
    @error('book')
        <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-sm font-bold text-rose-700">{{ $message }}</div>
    @enderror

    @if($books->isEmpty())
        <div class="bg-white rounded-3xl p-8 border border-slate-100 shadow-sm">
            <p class="font-bold text-slate-600">No books are in the catalog yet. Use Add book to list the first one.</p>
        </div>
    @else
        <div class="grid gap-4 md:grid-cols-2">
            @foreach($books as $book)
                <a href="{{ route('books.show', $book) }}" class="bg-white rounded-3xl p-6 border border-slate-100 shadow-sm hover:border-emerald-200 transition-all space-y-3">
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex gap-3">
                            @if($book->coverUrl())
                                <img src="{{ $book->coverUrl() }}" alt="" class="h-20 w-14 rounded-lg object-cover bg-slate-100">
                            @endif
                            <div>
                                <h2 class="text-xl font-black text-slate-900">{{ $book->title }}</h2>
                                @if($book->authorLabel())
                                    <p class="text-sm font-bold text-slate-500">{{ $book->authorLabel() }}</p>
                                @endif
                            </div>
                        </div>
                        <span class="text-xs font-black uppercase tracking-widest text-emerald-700 bg-emerald-50 px-3 py-1 rounded-full">{{ $book->total_pages }} pages</span>
                    </div>
                    @if($book->description)
                        <p class="text-sm text-slate-600 font-medium line-clamp-3">{{ $book->description }}</p>
                    @endif
                    <p class="text-xs font-black uppercase tracking-widest text-slate-400">
                        {{ (int) $book->reading_count }} reading
                        · {{ (int) $book->finished_count }} finished
                    </p>
                </a>
            @endforeach
        </div>
    @endif
</div>
<script>
document.getElementById('add-author')?.addEventListener('click', function () {
    const field = document.createElement('input');
    field.name = 'authors[]';
    field.placeholder = 'Author';
    field.className = 'w-full p-4 rounded-xl border-2 border-slate-100 font-bold';
    document.getElementById('author-fields').appendChild(field);
    field.focus();
});
@if($errors->any() && old('title'))
document.getElementById('add-book-dialog')?.showModal();
@endif
</script>
@endsection
