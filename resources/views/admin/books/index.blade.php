@extends('layouts.app')

@section('title', 'Admin - Books')

@section('content')
<div class="max-w-6xl mx-auto animate-fadeIn space-y-6">
    <div class="flex items-end justify-between gap-4">
        <div>
            <h1 class="text-3xl font-extrabold text-slate-800 tracking-tight">Admin Dashboard</h1>
            <p class="text-slate-500 mt-1">Readers add a book when it is not listed. Replace a link here when a book will not open.</p>
        </div>
        <a href="{{ route('admin.books.create') }}" class="bg-emerald-600 text-white px-5 py-3 rounded-xl font-black">Add book</a>
    </div>

    @include('admin.partials.tabs')

    @if(session('success'))
        <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-sm font-bold text-emerald-800">{{ session('success') }}</div>
    @endif
    @error('source_url')
        <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-sm font-bold text-rose-700">{{ $message }}</div>
    @enderror

    <div class="bg-white border border-slate-200 shadow-xl rounded-2xl overflow-hidden">
        <table class="w-full text-sm">
            <thead class="bg-slate-50 text-left text-xs font-black uppercase tracking-widest text-slate-500">
                <tr>
                    <th class="p-4">Book</th>
                    <th class="p-4">Pages</th>
                    <th class="p-4">Reader</th>
                    <th class="p-4"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($books as $book)
                    <tr>
                        <td class="p-4">
                            <p class="font-black text-slate-900">{{ $book->title }}</p>
                            <p class="text-slate-500">{{ $book->author }}</p>
                            @unless($book->is_active)
                                <p class="text-xs font-black uppercase text-rose-600">Hidden</p>
                            @endunless
                            @if($book->rights_basis)
                                <p class="text-xs font-bold text-slate-400">{{ $book->rights_basis === 'open_license' ? 'Open license' : 'Public domain' }}@if($book->published_year) · {{ $book->published_year }}@endif</p>
                            @endif
                        </td>
                        <td class="p-4 font-bold">{{ $book->total_pages }}</td>
                        <td class="p-4 font-bold">{{ $book->source_kind === 'pdf' ? 'In app' : 'Website' }}</td>
                        <td class="p-4 text-right">
                            <a href="{{ route('admin.books.edit', $book) }}" class="font-black text-emerald-700">Edit</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="p-6 text-slate-500 font-medium">No books yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <section class="bg-white border border-slate-200 shadow-xl rounded-2xl p-6 space-y-4">
        <h2 class="text-lg font-black text-slate-900">Broken links</h2>
        @forelse($reports as $report)
            <form method="POST" action="{{ route('admin.books.reports.accept', $report) }}" class="border border-slate-100 rounded-2xl p-4 space-y-3">
                @csrf
                <p class="font-black text-slate-900">{{ $report->book->title }}</p>
                <p class="text-sm text-slate-500 break-all">{{ $report->book->source_url }}</p>
                @if($report->suggested_url)
                    <p class="text-sm font-bold text-slate-700 break-all">Suggested: {{ $report->suggested_url }}</p>
                @endif
                <input name="source_url" value="{{ $report->suggested_url }}" placeholder="Replacement https link" class="w-full p-3 rounded-xl border-2 border-slate-100 font-medium">
                <div class="flex gap-2">
                    <button class="px-4 py-2 rounded-xl bg-emerald-600 text-white font-black">Use this link</button>
                </div>
            </form>
            <form method="POST" action="{{ route('admin.books.reports.dismiss', $report) }}">
                @csrf
                <button class="text-xs font-black uppercase tracking-widest text-slate-500">Dismiss</button>
            </form>
        @empty
            <p class="text-sm font-medium text-slate-500">No pending link reports.</p>
        @endforelse
    </section>

    <section class="bg-white border border-slate-200 shadow-xl rounded-2xl p-6 space-y-4">
        <h2 class="text-lg font-black text-slate-900">Reported notes</h2>
        @forelse($notes as $note)
            <div class="border border-slate-100 rounded-2xl p-4 space-y-2">
                <p class="text-xs font-black uppercase tracking-widest text-slate-400">{{ $note->book->title }} · page {{ $note->page }} · {{ $note->user->publicLabel() }}</p>
                <p class="font-medium text-slate-800">{{ $note->body }}</p>
                <form method="POST" action="{{ route('admin.books.notes.hide', $note) }}">
                    @csrf
                    <button class="text-xs font-black uppercase tracking-widest text-rose-600">Hide note</button>
                </form>
            </div>
        @empty
            <p class="text-sm font-medium text-slate-500">No reported notes.</p>
        @endforelse
    </section>
</div>
@endsection
