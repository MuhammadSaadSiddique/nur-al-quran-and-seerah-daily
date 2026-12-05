@extends('layouts.app')
@section('title', $circle->name.' - Circles')

@section('content')
    <div class="max-w-3xl mx-auto space-y-8 pb-12 animate-fadeIn">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div class="space-y-1">
                <a href="{{ route('circles.index') }}" class="text-xs font-black uppercase tracking-widest text-emerald-700">All circles</a>
                <h1 class="text-3xl font-black text-slate-900">{{ $circle->name }}</h1>
                <p class="text-xs font-bold uppercase tracking-widest text-slate-400">{{ $circle->kind }} · you are {{ $membership->role }}</p>
            </div>
            @if($summary['invite_code'])
                <div class="bg-emerald-50 border border-emerald-200 rounded-2xl px-4 py-3">
                    <p class="text-[10px] font-black uppercase text-emerald-700">Invite code</p>
                    <p class="font-black tracking-widest text-slate-900">{{ $summary['invite_code'] }}</p>
                </div>
            @endif
        </div>

        @if(session('status'))
            <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 p-4 rounded-2xl text-sm font-bold">{{ session('status') }}</div>
        @endif
        @if(session('error'))
            <div class="bg-rose-50 border border-rose-200 text-rose-800 p-4 rounded-2xl text-sm font-bold">{{ session('error') }}</div>
        @endif

        <div class="inline-flex bg-slate-100 p-1.5 rounded-2xl">
            <a href="{{ route('circles.show', ['circle' => $circle, 'period' => 'lifetime']) }}"
                class="px-5 py-2 rounded-xl text-sm font-black {{ $period === 'lifetime' ? 'bg-white text-slate-900 shadow-sm' : 'text-slate-500' }}">Lifetime</a>
            <a href="{{ route('circles.show', ['circle' => $circle, 'period' => 'weekly']) }}"
                class="px-5 py-2 rounded-xl text-sm font-black {{ $period === 'weekly' ? 'bg-white text-slate-900 shadow-sm' : 'text-slate-500' }}">This week</a>
        </div>

        <div class="bg-white rounded-3xl border border-slate-100 shadow-sm divide-y divide-slate-100">
            @foreach($rankings as $row)
                <div class="flex items-center justify-between gap-4 p-4">
                    <div class="flex items-center gap-3 min-w-0">
                        <span class="w-8 font-black text-slate-400">#{{ $row['rank'] }}</span>
                        <div class="min-w-0">
                            <p class="font-black text-slate-900 truncate">{{ $row['name'] }}</p>
                            <p class="text-xs font-bold text-slate-400">{{ $row['total_questions'] }} questions · {{ $row['role'] }}@if($row['is_child']) · {{ $row['child_age'] ? 'age '.$row['child_age'] : 'age not set' }}@endif</p>
                        </div>
                    </div>
                    <div class="text-right">
                        <p class="font-black text-emerald-700">{{ number_format($row['score']) }}</p>
                        @if($summary['can_manage'] && $row['is_child'])
                            <form method="POST" action="{{ route('circles.play', $row['user_id']) }}" class="mt-1">
                                @csrf
                                <button class="text-xs font-black uppercase text-slate-700">Play as</button>
                            </form>
                            <form method="POST" action="{{ route('circles.age', $row['user_id']) }}" class="mt-2 flex items-center justify-end gap-2">
                                @csrf
                                <select name="age" class="p-2 rounded-lg border border-slate-200 text-xs font-bold" required>
                                    <option value="" disabled @selected(empty($row['child_age']))>Age</option>
                                    @for($year = 4; $year <= 16; $year++)
                                        <option value="{{ $year }}" @selected((int) ($row['child_age'] ?? 0) === $year)>{{ $year }}</option>
                                    @endfor
                                </select>
                                <button class="text-xs font-black uppercase text-slate-700">Save age</button>
                            </form>
                            <form method="POST" action="{{ route('circles.pin', $row['user_id']) }}" class="mt-2 flex items-center justify-end gap-2">
                                @csrf
                                <input type="password" name="pin" inputmode="numeric" maxlength="6" placeholder="New PIN" required
                                    class="w-24 p-2 rounded-lg border border-slate-200 text-xs font-bold">
                                <button class="text-xs font-black uppercase text-slate-700">Set PIN</button>
                            </form>
                            <form method="POST" action="{{ route('circles.members.remove', [$circle, $row['user_id']]) }}" class="mt-1">
                                @csrf
                                <button class="text-xs font-black uppercase text-rose-600">Remove</button>
                            </form>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>

        @if($summary['can_manage'] && $circle->kind === 'family')
            <form method="POST" action="{{ route('circles.children.store', $circle) }}" class="bg-white rounded-3xl p-6 border border-slate-100 space-y-4">
                @csrf
                <h3 class="font-black text-slate-900">Add a child</h3>
                <p class="text-sm text-slate-500">The child gets a name, an age, and a PIN. They do not need an email, and they do not appear on the public rankings. Under 8 sees picture tiles. Ages 8 to 12 see games, Quran, and quiz. Ages 13 and up use the rest of the app, and games stay available.</p>
                <input type="text" name="display_name" value="{{ old('display_name') }}" placeholder="Child name" required maxlength="40"
                    class="w-full p-4 rounded-xl border-2 border-slate-100 font-bold">
                <select name="age" required class="w-full p-4 rounded-xl border-2 border-slate-100 font-bold">
                    <option value="" disabled @selected(old('age') === null)>Age</option>
                    @for($year = 4; $year <= 16; $year++)
                        <option value="{{ $year }}" @selected((string) old('age') === (string) $year)>{{ $year }}</option>
                    @endfor
                </select>
                <input type="text" name="pin" inputmode="numeric" value="{{ old('pin') }}" placeholder="4 to 6 digit PIN" required maxlength="6" autocomplete="off"
                    class="w-full p-4 rounded-xl border-2 border-slate-100 font-bold">
                @if($errors->any())
                    <p class="text-sm font-bold text-rose-600">{{ $errors->first() }}</p>
                @endif
                <button type="submit" class="bg-emerald-600 text-white px-5 py-3 rounded-xl font-black">Add child</button>
            </form>
        @endif

        <div class="flex flex-wrap gap-3">
            @if($summary['can_manage'])
                <form method="POST" action="{{ route('circles.regenerate', $circle) }}">
                    @csrf
                    <button class="px-4 py-3 rounded-xl border border-slate-200 font-black text-sm">New invite code</button>
                </form>
            @endif
            @if($membership->role !== 'owner' && $membership->role !== 'child')
                <form method="POST" action="{{ route('circles.leave', $circle) }}">
                    @csrf
                    <button class="px-4 py-3 rounded-xl border border-slate-200 font-black text-sm">Leave circle</button>
                </form>
            @endif
            @if($membership->role === 'owner')
                <form method="POST" action="{{ route('circles.destroy', $circle) }}">
                    @csrf
                    @method('DELETE')
                    <button class="px-4 py-3 rounded-xl border border-rose-200 text-rose-700 font-black text-sm">Delete circle</button>
                </form>
            @endif
        </div>
    </div>
@endsection
