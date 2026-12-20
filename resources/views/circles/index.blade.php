@extends('layouts.app')
@section('title', 'Circles - The Eternal Echo')

@section('content')
    <div class="max-w-3xl mx-auto space-y-8 pb-12 animate-fadeIn">
        <div class="space-y-2">
            <h1 class="text-3xl font-black text-slate-900">Circles</h1>
            <p class="text-slate-500 font-medium">Compete with friends, a class, or your family. Child profiles stay off the public rankings.</p>
        </div>

        <a href="{{ route('kids.index') }}" class="block rounded-3xl p-5 bg-[#0C271F] border border-[#153F32]">
            <p class="text-xs font-black uppercase tracking-widest text-[#10B981]">For children</p>
            <p class="font-black text-[#E6F5EE] text-lg">Kids games</p>
            <p class="text-sm text-[#A3C7B9]">Letters, qaida, wudu, salah, and short quizzes.</p>
        </a>

        <a href="{{ route('kids.fajr.wall') }}" class="block rounded-3xl p-5 bg-[#78350F] border border-[#FBBF24]/30">
            <p class="text-xs font-black uppercase tracking-widest text-[#FBBF24]">Daily movement</p>
            <p class="font-black text-[#FEF3C7] text-lg">Kids of Fajr</p>
            <p class="text-sm text-[#FEF3C7]/80">Children share one Fajr story a day. Parents approve it, then it can be shared.</p>
        </a>

        @if(session('status'))
            <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 p-4 rounded-2xl text-sm font-bold">{{ session('status') }}</div>
        @endif
        @if(session('error') || $errors->any())
            <div class="bg-rose-50 border border-rose-200 text-rose-800 p-4 rounded-2xl text-sm font-bold">{{ session('error') ?: $errors->first() }}</div>
        @endif

        <div class="space-y-3">
            @forelse($memberships as $membership)
                <a href="{{ route('circles.show', $membership->circle) }}"
                    class="block bg-white rounded-3xl p-5 shadow-sm border border-slate-100 hover:border-emerald-400 transition-all">
                    <div class="flex items-center justify-between gap-4">
                        <div>
                            <h2 class="font-black text-slate-900">{{ $membership->circle->name }}</h2>
                            <p class="text-xs font-bold uppercase tracking-widest text-slate-400">{{ $membership->circle->kind }} · {{ $membership->role }}</p>
                        </div>
                        <span class="text-emerald-700 font-black text-sm">Open</span>
                    </div>
                </a>
            @empty
                <div class="bg-white rounded-3xl p-8 border border-slate-100 text-slate-500 font-medium">You have not joined a circle yet.</div>
            @endforelse
        </div>

        @if($canCreate)
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <form method="POST" action="{{ route('circles.store') }}" class="bg-white rounded-3xl p-6 shadow-sm border border-slate-100 space-y-4">
                    @csrf
                    <h3 class="font-black text-slate-900">Create a circle</h3>
                    <input type="text" name="name" value="{{ old('name') }}" placeholder="Circle name" required maxlength="80"
                        class="w-full p-4 rounded-xl border-2 border-slate-100 font-bold text-slate-800">
                    <select name="kind" class="w-full p-4 rounded-xl border-2 border-slate-100 font-bold text-slate-800">
                        <option value="friends" @selected(old('kind') === 'friends')>Friends</option>
                        <option value="class" @selected(old('kind') === 'class')>Class</option>
                        <option value="family" @selected(old('kind') === 'family')>Family</option>
                    </select>
                    <button class="w-full bg-emerald-600 text-white py-3 rounded-xl font-black">Create</button>
                </form>

                <form method="POST" action="{{ route('circles.join') }}" class="bg-white rounded-3xl p-6 shadow-sm border border-slate-100 space-y-4">
                    @csrf
                    <h3 class="font-black text-slate-900">Join with a code</h3>
                    <input type="text" name="code" value="{{ old('code') }}" placeholder="Invite code" required maxlength="16"
                        class="w-full p-4 rounded-xl border-2 border-slate-100 font-bold text-slate-800 tracking-widest">
                    <button class="w-full bg-slate-900 text-white py-3 rounded-xl font-black">Join</button>
                </form>
            </div>
        @endif
    </div>
@endsection
