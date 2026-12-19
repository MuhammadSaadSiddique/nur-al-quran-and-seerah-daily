@extends('layouts.app')
@section('title', 'Admin Panel - Edit Competition')

@section('content')
<div class="max-w-5xl mx-auto animate-fadeIn">
    <div class="mb-4">
        <a href="{{ route('admin.competitions.index') }}" class="text-sm font-bold text-emerald-700 hover:underline">All competitions</a>
        <h1 class="mt-2 text-3xl font-extrabold text-slate-800 tracking-tight">{{ $competition->title }}</h1>
        <p class="text-slate-500 mt-1">{{ $unlockCount }} {{ \Illuminate\Support\Str::plural('participant', $unlockCount) }} unlocked the planner.</p>
    </div>

    @include('admin.partials.tabs')

    @if(session('success'))
        <div class="mb-6 p-4 bg-emerald-50 border border-emerald-200 text-emerald-700 rounded-xl font-medium">{{ session('success') }}</div>
    @endif

    <form method="POST" action="{{ route('admin.competitions.update', $competition) }}" class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm space-y-4">
        @csrf
        @method('PUT')
        <div>
            <label class="text-xs font-black uppercase tracking-widest text-slate-500">Title</label>
            <input type="text" name="title" value="{{ old('title', $competition->title) }}" class="mt-1 w-full rounded-xl border border-slate-200 px-3 py-2 text-sm font-bold" required>
        </div>
        <div class="grid gap-4 md:grid-cols-2">
            <div>
                <label class="text-xs font-black uppercase tracking-widest text-slate-500">Starts at</label>
                <input type="datetime-local" name="starts_at" value="{{ old('starts_at', $competition->starts_at->format('Y-m-d\TH:i')) }}" class="mt-1 w-full rounded-xl border border-slate-200 px-3 py-2 text-sm font-bold" required>
            </div>
            <div>
                <label class="text-xs font-black uppercase tracking-widest text-slate-500">Ends at</label>
                <input type="datetime-local" name="ends_at" value="{{ old('ends_at', $competition->ends_at->format('Y-m-d\TH:i')) }}" class="mt-1 w-full rounded-xl border border-slate-200 px-3 py-2 text-sm font-bold" required>
            </div>
        </div>
        <label class="inline-flex items-center gap-2 text-sm font-bold text-slate-700">
            <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $competition->is_active))>
            Active
        </label>
        <div>
            <label class="text-xs font-black uppercase tracking-widest text-slate-500">Reward title</label>
            <input type="text" name="reward_title" value="{{ old('reward_title', $competition->reward_title) }}" class="mt-1 w-full rounded-xl border border-slate-200 px-3 py-2 text-sm font-bold">
        </div>
        <div>
            <label class="text-xs font-black uppercase tracking-widest text-slate-500">Planner website link</label>
            <input type="url" name="reward_url" value="{{ old('reward_url', $competition->reward_url) }}" placeholder="https://" class="mt-1 w-full rounded-xl border border-slate-200 px-3 py-2 text-sm font-bold">
        </div>
        <div>
            <label class="text-xs font-black uppercase tracking-widest text-slate-500">Promo code</label>
            <input type="text" name="reward_promo_code" value="{{ old('reward_promo_code', $competition->reward_promo_code) }}" class="mt-1 w-full rounded-xl border border-slate-200 px-3 py-2 text-sm font-bold">
        </div>
        <div class="grid gap-4 md:grid-cols-2">
            <div>
                <label class="text-xs font-black uppercase tracking-widest text-slate-500">Unlock points</label>
                <input type="number" name="unlock_points" value="{{ old('unlock_points', $competition->unlock_points) }}" class="mt-1 w-full rounded-xl border border-slate-200 px-3 py-2 text-sm font-bold" required>
            </div>
            <div>
                <label class="text-xs font-black uppercase tracking-widest text-slate-500">Unlock streak days</label>
                <input type="number" name="unlock_streak_days" value="{{ old('unlock_streak_days', $competition->unlock_streak_days) }}" class="mt-1 w-full rounded-xl border border-slate-200 px-3 py-2 text-sm font-bold" required>
            </div>
        </div>
        @if($errors->any())
            <div class="p-3 rounded-xl bg-rose-50 text-rose-700 text-sm font-medium">{{ $errors->first() }}</div>
        @endif
        <button type="submit" class="rounded-xl bg-emerald-600 px-5 py-2.5 text-sm font-black text-white">Save competition</button>
    </form>

    <div class="mt-8 rounded-3xl border border-slate-200 bg-white p-6 shadow-sm">
        <h2 class="text-lg font-black text-slate-900">Full ranking</h2>
        <ol class="mt-4 space-y-2">
            @forelse($leaderboard as $row)
                <li class="flex items-center justify-between rounded-xl bg-slate-50 px-4 py-3">
                    <span class="text-sm font-black text-slate-800">{{ $row['rank'] }}. {{ $row['name'] }}</span>
                    <span class="text-sm font-black text-emerald-700">{{ number_format($row['points']) }}</span>
                </li>
            @empty
                <li class="text-sm font-medium text-slate-500">No scores yet.</li>
            @endforelse
        </ol>
    </div>
</div>
@endsection
