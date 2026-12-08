@extends('layouts.app')

@section('title', $book->exists ? 'Edit book' : 'Add book')

@section('content')
<div class="max-w-3xl mx-auto animate-fadeIn">
    <div class="mb-4">
        <h1 class="text-3xl font-extrabold text-slate-800 tracking-tight">Admin Dashboard</h1>
        <p class="text-slate-500 mt-1">Correct a page count or replace a link. Readers add a book themselves when it is not listed.</p>
    </div>

    @include('admin.partials.tabs')

    <form method="POST" action="{{ $book->exists ? route('admin.books.update', $book) : route('admin.books.store') }}" enctype="multipart/form-data" class="bg-white border border-slate-200 shadow-xl rounded-2xl p-8 space-y-5">
        @csrf
        @if($book->exists)
            @method('PUT')
        @endif

        <label class="block space-y-2">
            <span class="text-xs font-black uppercase tracking-widest text-slate-500">Title</span>
            <input name="title" value="{{ old('title', $book->title) }}" required class="w-full p-4 rounded-xl border-2 border-slate-100 font-bold">
            @error('title')<span class="text-rose-600 text-xs font-bold">{{ $message }}</span>@enderror
        </label>
        <div class="space-y-2">
            <span class="text-xs font-black uppercase tracking-widest text-slate-500">Authors</span>
            @foreach(old('authors', $book->authorNames() ?: ['']) as $authorName)
                <input name="authors[]" value="{{ $authorName }}" placeholder="Author" class="w-full p-4 rounded-xl border-2 border-slate-100 font-bold">
            @endforeach
            <p class="text-xs font-medium text-slate-400">One name in each box. Add another author by saving, then editing, or type every name separated by a comma in one box.</p>
        </div>
        <label class="block space-y-2">
            <span class="text-xs font-black uppercase tracking-widest text-slate-500">Book image</span>
            @if($book->coverUrl())
                <img src="{{ $book->coverUrl() }}" alt="" class="h-24 w-16 rounded-lg object-cover">
            @endif
            <input type="file" name="cover" accept="image/jpeg,image/png,image/webp" class="w-full text-sm font-medium text-slate-600">
        </label>
        <label class="block space-y-2">
            <span class="text-xs font-black uppercase tracking-widest text-slate-500">Description</span>
            <textarea name="description" rows="4" class="w-full p-4 rounded-xl border-2 border-slate-100 font-medium">{{ old('description', $book->description) }}</textarea>
        </label>
        <label class="block space-y-2">
            <span class="text-xs font-black uppercase tracking-widest text-slate-500">Pages</span>
            <input type="number" name="total_pages" min="1" max="20000" value="{{ old('total_pages', $book->total_pages) }}" required class="w-full p-4 rounded-xl border-2 border-slate-100 font-bold">
            @error('total_pages')<span class="text-rose-600 text-xs font-bold">{{ $message }}</span>@enderror
        </label>
        <label class="block space-y-2">
            <span class="text-xs font-black uppercase tracking-widest text-slate-500">Book URL</span>
            <input name="source_url" value="{{ old('source_url', $book->source_url) }}" required placeholder="https://" class="w-full p-4 rounded-xl border-2 border-slate-100 font-medium">
            @error('source_url')<span class="text-rose-600 text-xs font-bold">{{ $message }}</span>@enderror
            <span class="text-xs font-medium text-slate-400">A PDF on GitHub or Archive.org opens in the app. Every other link opens on its website.</span>
        </label>
        <label class="flex items-center gap-2 font-bold text-slate-700">
            <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $book->is_active))>
            Visible to readers
        </label>
        <button class="bg-emerald-600 text-white px-6 py-3 rounded-xl font-black">Save book</button>
    </form>
</div>
@endsection
