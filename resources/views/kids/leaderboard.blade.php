@extends('layouts.app')
@section('title', $game['title'].' leaderboard — Kids Games')
@section('meta_description', 'Fastest kids to finish '.$game['title'].'.')
@section('canonical', route('kids.leaderboard', ['game' => $game['slug']]))

@section('content')
    <div class="-mx-4 -my-8 px-4 sm:px-6 py-8 sm:py-10">
        <div class="max-w-xl mx-auto space-y-5">
            <div class="flex items-center justify-between gap-3">
                <a href="{{ route('kids.index') }}" class="text-xs font-black uppercase tracking-widest text-[#10B981]">All games</a>
                <p class="text-xs font-black uppercase tracking-widest text-[#A3C7B9]">Fastest time</p>
            </div>
            <div>
                <h1 class="text-3xl font-black text-[#E6F5EE]">Kids leaderboard</h1>
                <p class="text-[#A3C7B9] mt-1">Ranked by the fastest time. A wrong answer adds 5 seconds. Every finished game earns three stars.</p>
            </div>
            <label class="block">
                <span class="text-xs font-black uppercase tracking-widest text-[#A3C7B9]">Game</span>
                <select class="mt-1 w-full rounded-2xl bg-[#0C271F] border border-[#245D4B] px-4 py-3 text-[#E6F5EE] font-bold" onchange="window.location = this.value">
                    @foreach($games as $item)
                        <option value="{{ route('kids.leaderboard', ['game' => $item['slug']]) }}" @selected($item['slug'] === $game['slug'])>{{ $item['title'] }}</option>
                    @endforeach
                </select>
            </label>
            <ol class="space-y-2">
                @forelse($rows as $index => $row)
                    <li class="flex items-center gap-3 rounded-2xl bg-[#0C271F] border border-[#153F32] px-4 py-3">
                        <span class="w-8 text-lg font-black text-[#FBBF24]">{{ $index + 1 }}</span>
                        <span class="min-w-0 flex-1">
                            <span class="block font-black text-[#E6F5EE] truncate">{{ $row->player->name }}</span>
                            <span class="block text-xs font-bold text-[#A3C7B9]">{{ $row->player->classLabel() }} · {{ str_repeat('★', $row->stars) }}</span>
                        </span>
                        <span class="font-black text-[#10B981]">{{ \App\Support\KidsGames::formatTime($row->time_ms) }}</span>
                    </li>
                @empty
                    <li class="rounded-2xl border border-dashed border-[#245D4B] px-4 py-8 text-center text-[#A3C7B9] font-bold">No times yet. Finish a game to be first.</li>
                @endforelse
            </ol>
        </div>
    </div>
@endsection
