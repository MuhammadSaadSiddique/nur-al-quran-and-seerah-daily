@extends('layouts.app')

@section('title', 'Admin - Lectures')

@section('content')
<div class="max-w-6xl mx-auto animate-fadeIn space-y-6">
    <div class="flex items-end justify-between gap-4">
        <div>
            <h1 class="text-3xl font-extrabold text-slate-800 tracking-tight">Admin Dashboard</h1>
            <p class="text-slate-500 mt-1">Add official YouTube lectures, then publish or hide them. Videos stay on YouTube.</p>
        </div>
        <a href="{{ route('admin.lectures.create') }}" class="bg-emerald-600 text-white px-5 py-3 rounded-xl font-black">Add lecture</a>
    </div>

    @include('admin.partials.tabs')

    @if(session('success'))
        <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-sm font-bold text-emerald-800">{{ session('success') }}</div>
    @endif

    <div class="bg-white border border-slate-200 shadow-xl rounded-2xl overflow-hidden">
        <table class="w-full text-sm">
            <thead class="bg-slate-50 text-left text-xs font-black uppercase tracking-widest text-slate-500">
                <tr>
                    <th class="p-4">Lecture</th>
                    <th class="p-4">Speaker</th>
                    <th class="p-4">Status</th>
                    <th class="p-4"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($lectures as $lecture)
                    <tr>
                        <td class="p-4">
                            <p class="font-black text-slate-900">{{ $lecture->title }}</p>
                            <p class="text-slate-500">{{ $lecture->topicLabel() }} · {{ $lecture->languageLabel() }}</p>
                        </td>
                        <td class="p-4 font-bold text-slate-700">{{ $lecture->speaker?->name }}</td>
                        <td class="p-4 font-bold {{ $lecture->status === 'published' ? 'text-emerald-700' : 'text-slate-500' }}">{{ ucfirst($lecture->status) }}</td>
                        <td class="p-4 text-right">
                            <a href="{{ route('admin.lectures.edit', $lecture) }}" class="font-black text-emerald-700">Edit</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="p-6 font-bold text-slate-500">No lectures yet.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
