@extends('layouts.app')

@section('title', 'Kids Games')

@section('content')
    <div class="max-w-lg mx-auto">
        <p class="text-xs font-black uppercase tracking-[0.2em] text-[#10B981]">Kids mode</p>
        <h1 class="text-3xl font-black text-[#E6F5EE] mt-2">Who is playing?</h1>
        <p class="mt-2 text-[#A3C7B9]">Choose a child. The age you set chooses their screen. The PIN is asked again before anyone can leave.</p>
        <div class="mt-4 flex flex-wrap gap-3">
            <a href="{{ route('kids.fajr.wall') }}" class="text-sm font-black text-[#FBBF24]">Kids of Fajr stories</a>
            <a href="{{ route('kids.fajr.family') }}" class="text-sm font-black text-[#10B981]">Approve a child’s story</a>
        </div>

        @if($children->isEmpty())
            <div class="mt-6 rounded-[28px] bg-[#0C271F] border border-[#153F32] p-5">
                <p class="font-bold text-[#E6F5EE]">Add a child in a family circle first, with a 4 to 6 digit PIN.</p>
                <a href="{{ route('circles.index') }}" class="inline-block mt-4 px-5 py-3 rounded-2xl bg-[#10B981] text-[#022C22] font-black">Open Circles</a>
            </div>
        @else
            <div class="mt-6 space-y-3">
                @foreach($children as $child)
                    <form method="POST" action="{{ route('kids.enter', $child) }}">
                        @csrf
                        <button type="submit" class="w-full text-left rounded-[28px] bg-[#0C271F] border border-[#153F32] px-5 py-4">
                            <span class="block text-lg font-black text-[#E6F5EE]">{{ $child->publicLabel() }}</span>
                            <span class="block text-sm text-[#A3C7B9] mt-1">Start games</span>
                        </button>
                    </form>
                @endforeach
            </div>
        @endif
    </div>
@endsection
