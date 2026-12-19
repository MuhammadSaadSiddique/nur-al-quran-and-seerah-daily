@extends('layouts.app')
@section('title', 'Admin Panel - Competitions')

@section('content')
<div class="max-w-7xl mx-auto animate-fadeIn">
    <div class="mb-4">
        <h1 class="text-3xl font-extrabold text-slate-800 tracking-tight">Competitions</h1>
        <p class="text-slate-500 mt-1">Set dates, planner links, and promo codes for the New Year and Ramadan seasons.</p>
    </div>

    @include('admin.partials.tabs')

    @if(session('success'))
        <div class="mb-6 p-4 bg-emerald-50 border border-emerald-200 text-emerald-700 rounded-xl font-medium">{{ session('success') }}</div>
    @endif

    <div class="grid gap-4 md:grid-cols-2">
        @foreach($competitions as $competition)
            <a href="{{ route('admin.competitions.edit', $competition) }}" class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm hover:border-emerald-300">
                <p class="text-xs font-black uppercase tracking-widest text-slate-400">{{ $competition->statusLabel() }}</p>
                <h2 class="mt-2 text-xl font-black text-slate-900">{{ $competition->title }}</h2>
                <p class="mt-1 text-sm font-medium text-slate-500">{{ $competition->starts_at->format('j M Y H:i') }} – {{ $competition->ends_at->format('j M Y H:i') }}</p>
                <p class="mt-3 text-sm font-bold text-emerald-700">{{ $competition->reward_title }}</p>
            </a>
        @endforeach
    </div>
</div>
@endsection
