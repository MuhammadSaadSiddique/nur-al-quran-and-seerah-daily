@extends('layouts.app')

@section('title', $lecture->exists ? 'Edit lecture' : 'Add lecture')

@section('content')
<div class="max-w-3xl mx-auto animate-fadeIn">
    <div class="mb-4">
        <h1 class="text-3xl font-extrabold text-slate-800 tracking-tight">Admin Dashboard</h1>
        <p class="text-slate-500 mt-1">Use an official YouTube URL. The lecture is embedded, never downloaded.</p>
    </div>

    @include('admin.partials.tabs')

    <form method="POST" action="{{ $lecture->exists ? route('admin.lectures.update', $lecture) : route('admin.lectures.store') }}" class="bg-white border border-slate-200 shadow-xl rounded-2xl p-8 space-y-5">
        @csrf
        @if($lecture->exists)
            @method('PUT')
        @endif

        <label class="block space-y-2">
            <span class="text-xs font-black uppercase tracking-widest text-slate-500">Speaker</span>
            <select name="lecture_speaker_id" required class="w-full p-4 rounded-xl border-2 border-slate-100 font-bold">
                @foreach($speakers as $speaker)
                    <option value="{{ $speaker->id }}" @selected((int) old('lecture_speaker_id', $lecture->lecture_speaker_id) === (int) $speaker->id)>{{ $speaker->name }}</option>
                @endforeach
            </select>
            @error('lecture_speaker_id')<span class="text-rose-600 text-xs font-bold">{{ $message }}</span>@enderror
        </label>
        <label class="block space-y-2">
            <span class="text-xs font-black uppercase tracking-widest text-slate-500">Title</span>
            <input name="title" value="{{ old('title', $lecture->title) }}" required class="w-full p-4 rounded-xl border-2 border-slate-100 font-bold">
            @error('title')<span class="text-rose-600 text-xs font-bold">{{ $message }}</span>@enderror
        </label>
        <label class="block space-y-2">
            <span class="text-xs font-black uppercase tracking-widest text-slate-500">Slug</span>
            <input name="slug" value="{{ old('slug', $lecture->slug) }}" class="w-full p-4 rounded-xl border-2 border-slate-100 font-bold" placeholder="optional">
        </label>
        <label class="block space-y-2">
            <span class="text-xs font-black uppercase tracking-widest text-slate-500">YouTube URL</span>
            <input name="youtube_url" value="{{ old('youtube_url', $lecture->youtube_url) }}" required class="w-full p-4 rounded-xl border-2 border-slate-100 font-bold">
            @error('youtube_url')<span class="text-rose-600 text-xs font-bold">{{ $message }}</span>@enderror
        </label>
        <div class="grid gap-4 md:grid-cols-2">
            <label class="block space-y-2">
                <span class="text-xs font-black uppercase tracking-widest text-slate-500">Topic</span>
                <select name="topic" class="w-full p-4 rounded-xl border-2 border-slate-100 font-bold">
                    @foreach(\App\Models\Lecture::TOPICS as $topic)
                        <option value="{{ $topic }}" @selected(old('topic', $lecture->topic) === $topic)>{{ ucfirst($topic) }}</option>
                    @endforeach
                </select>
            </label>
            <label class="block space-y-2">
                <span class="text-xs font-black uppercase tracking-widest text-slate-500">Language</span>
                <select name="language" class="w-full p-4 rounded-xl border-2 border-slate-100 font-bold">
                    <option value="ur" @selected(old('language', $lecture->language) === 'ur')">Urdu</option>
                    <option value="en" @selected(old('language', $lecture->language) === 'en')">English</option>
                </select>
            </label>
        </div>
        <label class="block space-y-2">
            <span class="text-xs font-black uppercase tracking-widest text-slate-500">Official channel name</span>
            <input name="channel_name" value="{{ old('channel_name', $lecture->channel_name) }}" class="w-full p-4 rounded-xl border-2 border-slate-100 font-bold">
        </label>
        <div class="grid gap-4 md:grid-cols-2">
            <label class="block space-y-2">
                <span class="text-xs font-black uppercase tracking-widest text-slate-500">Surah number, optional</span>
                <input type="number" name="surah_number" min="1" max="114" value="{{ old('surah_number', $lecture->surah_number) }}" class="w-full p-4 rounded-xl border-2 border-slate-100 font-bold">
            </label>
            <label class="block space-y-2">
                <span class="text-xs font-black uppercase tracking-widest text-slate-500">Ayah number, optional</span>
                <input type="number" name="verse_number" min="1" max="286" value="{{ old('verse_number', $lecture->verse_number) }}" class="w-full p-4 rounded-xl border-2 border-slate-100 font-bold" placeholder="Leave blank for the full surah">
            </label>
        </div>
        <label class="block space-y-2">
            <span class="text-xs font-black uppercase tracking-widest text-slate-500">Description</span>
            <textarea name="description" rows="4" class="w-full p-4 rounded-xl border-2 border-slate-100 font-medium">{{ old('description', $lecture->description) }}</textarea>
        </label>
        <div class="grid gap-4 md:grid-cols-2">
            <label class="block space-y-2">
                <span class="text-xs font-black uppercase tracking-widest text-slate-500">Status</span>
                <select name="status" class="w-full p-4 rounded-xl border-2 border-slate-100 font-bold">
                    @foreach(['draft', 'published', 'hidden'] as $status)
                        <option value="{{ $status }}" @selected(old('status', $lecture->status) === $status)>{{ ucfirst($status) }}</option>
                    @endforeach
                </select>
            </label>
            <label class="block space-y-2">
                <span class="text-xs font-black uppercase tracking-widest text-slate-500">Sort order</span>
                <input type="number" name="sort_order" value="{{ old('sort_order', $lecture->sort_order ?? 0) }}" class="w-full p-4 rounded-xl border-2 border-slate-100 font-bold">
            </label>
        </div>
        <button class="px-5 py-3 rounded-xl bg-emerald-600 text-white font-black">Save lecture</button>
    </form>
</div>
@endsection
