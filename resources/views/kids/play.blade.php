@extends('layouts.app')
@section('title', $game['title'].' — Kids Games')
@section('meta_description', $game['blurb'])
@section('canonical', route('kids.play', $game['slug']))

@push('styles')
    <style>
        @keyframes kidsFloat {
            0% { transform: translateY(24px); opacity: 0; }
            12% { opacity: 1; }
            100% { transform: translateY(-250px); opacity: 1; }
        }
        .balloon-rise { animation-name: kidsFloat; animation-timing-function: linear; animation-fill-mode: forwards; }
        @keyframes kidsShake {
            0%, 100% { transform: translateX(0); }
            25% { transform: translateX(-6px); }
            75% { transform: translateX(6px); }
        }
        .kids-shake { animation: kidsShake 0.35s ease; }
        .kids-board button { touch-action: manipulation; }
        @keyframes kidsPop {
            0% { transform: translateY(7.5rem); }
            14% { transform: translateY(0); }
            78% { transform: translateY(0); }
            90% { transform: translateY(7.5rem); }
            100% { transform: translateY(7.5rem); }
        }
        .popup-letter { animation: kidsPop 3.4s linear forwards; transform: translateY(7.5rem); }
        .popup-held { animation: none; transform: translateY(0); }
    </style>
@endpush

@section('content')
    @php
        $band = $band ?? 'growing';
        $playImage = match ($game['category']) {
            'LETTERS' => 'letters.jpg',
            'QAIDA & TAJWEED' => 'quran.jpg',
            'DUAS & SALAH' => 'salah.jpg',
            'SEERAH' => 'quiz.jpg',
            default => 'quiz.jpg',
        };
        if ($game['slug'] === 'balloon-pop') {
            $playImage = 'play.jpg';
        }
        $account = ['name' => auth()->user()->publicLabel(), 'age' => (int) (auth()->user()->child_age ?: 8)];
    @endphp
    <div class="-mx-4 -my-8 px-4 sm:px-6 py-6 sm:py-8" x-data="kidsPlay(@js($payload), @js($band), @js($account))" x-cloak>
        <div class="max-w-xl mx-auto kids-board space-y-4">
            <div class="flex items-center justify-between gap-3">
                <a href="{{ route('kids.index') }}" class="{{ $band === 'little' ? 'text-base font-black text-[#10B981]' : 'text-xs font-black uppercase tracking-widest text-[#10B981]' }}">{{ $band === 'little' ? 'Home' : 'All games' }}</a>
                <p class="text-xs font-black uppercase tracking-widest text-[#A3C7B9]">{{ $game['category'] }}</p>
            </div>
            <img src="{{ asset('images/kids/'.$playImage) }}" alt="" class="w-full h-40 object-cover rounded-[28px]">
            <div>
                <h1 class="text-3xl font-black text-[#E6F5EE]">{{ $game['title'] }}</h1>
                <p class="text-[#A3C7B9] mt-1">{{ $game['blurb'] }}</p>
                @if(!empty($game['note']))
                    <p class="text-sm text-[#A3C7B9] mt-2">{{ $game['note'] }}</p>
                @endif
            </div>

            <div class="flex items-center justify-between text-sm font-black">
                <span class="text-[#A3C7B9]" x-text="phase === 'done' ? 'Done' : (game.type === 'memory' ? 'Match the pairs' : ('Round ' + round + ' of ' + game.rounds))"></span>
                <span class="text-[#FBBF24]" x-show="band !== 'little'" x-text="clock"></span>
                <span class="text-[#10B981]" x-text="'Score ' + score"></span>
            </div>

            <p x-show="note" x-text="note" class="text-center text-sm font-bold text-[#FBBF24]"></p>

            <template x-if="phase === 'done'">
                <div class="bg-[#0C271F] rounded-[28px] p-8 text-center border border-[#153F32] space-y-4">
                    <p class="text-xs font-black uppercase tracking-widest text-[#10B981]">Finished</p>
                    <div class="flex justify-center gap-2 text-4xl">
                        <template x-for="n in 3" :key="n">
                            <span :class="n <= stars() ? 'text-[#FBBF24]' : 'text-[#245D4B]'">★</span>
                        </template>
                    </div>
                    <p class="text-2xl font-black text-[#E6F5EE]" x-text="summary()"></p>
                    <p class="text-4xl font-black text-[#10B981]" x-text="formatTime(elapsedMs)"></p>
                    <p class="text-sm font-bold text-[#A3C7B9]" x-show="player" x-text="player.name + ' · age ' + player.age + ' · ' + player.class_label"></p>
                    <p class="text-sm font-bold text-[#FBBF24]" x-show="rankText" x-text="rankText"></p>
                    <div x-show="boardRows.length" class="text-left space-y-2 pt-2">
                        <p class="text-center text-sm font-black text-[#E6F5EE]">Fastest times</p>
                        <template x-for="row in boardRows" :key="row.player_id + '-' + row.rank">
                            <div class="flex items-center gap-3 rounded-2xl px-3 py-2"
                                :class="player && row.player_id === player.id ? 'bg-[#084B38]' : 'bg-[#051B14]'">
                                <span class="w-6 font-black text-[#10B981]" x-text="row.rank"></span>
                                <div class="flex-1 min-w-0">
                                    <p class="font-black text-[#E6F5EE] truncate" x-text="row.name"></p>
                                    <p class="text-xs text-[#A3C7B9]" x-text="row.class_label"></p>
                                </div>
                                <div class="text-right">
                                    <p class="text-[#FBBF24] font-black" x-text="'★'.repeat(row.stars)"></p>
                                    <p class="font-black text-[#E6F5EE]" x-text="formatTime(row.time_ms)"></p>
                                </div>
                            </div>
                        </template>
                    </div>
                    <div class="flex flex-col sm:flex-row gap-3 justify-center pt-2">
                        <button type="button" @click="downloadCard()" class="px-5 py-3 rounded-2xl border border-[#245D4B] font-black text-[#E6F5EE]">Save picture</button>
                        <button type="button" @click="shareCard()" class="px-5 py-3 rounded-2xl bg-[#FBBF24] text-[#451A03] font-black">Share</button>
                    </div>
                    <canvas x-ref="card" width="1080" height="1350" class="hidden"></canvas>
                    <div class="flex flex-col sm:flex-row gap-3 justify-center pt-2">
                        <button type="button" @click="prepare()" class="px-5 py-3 rounded-2xl bg-[#10B981] text-[#022C22] font-black">Play again</button>
                        <a href="{{ route('kids.index') }}" class="px-5 py-3 rounded-2xl border border-[#245D4B] font-black text-[#E6F5EE]">All games</a>
                    </div>
                </div>
            </template>

            <template x-if="view.ready && phase === 'play' && game.type === 'balloon'">
                <div class="bg-[#0C271F] rounded-[28px] p-4 border border-[#153F32] space-y-3">
                    <p class="text-center font-black text-[#E6F5EE]">Pop every <span class="font-arabic text-4xl text-[#E6F5EE] align-middle" x-text="view.target.glyph"></span> <span x-text="view.target.name"></span></p>
                    <div class="relative h-72 overflow-hidden rounded-3xl bg-[#051B14]">
                        <template x-for="balloon in view.balloons" :key="balloon.key">
                            <button type="button" @click="popBalloon(balloon)"
                                class="absolute bottom-2 w-14"
                                :class="balloon.popped ? 'scale-0 opacity-0 transition' : 'balloon-rise'"
                                :style="'left:' + balloon.left + '%; animation-duration:' + balloon.duration + 's; animation-delay:' + balloon.delay + 's'"
                                :aria-label="balloon.name">
                                <span class="block w-12 h-14 rounded-full mx-auto shadow" :style="'background:' + balloon.color"></span>
                                <span class="block font-arabic text-lg font-bold text-slate-900 -mt-11 mx-auto w-8 h-8 leading-8 rounded-full bg-white/90" x-text="balloon.glyph"></span>
                            </button>
                        </template>
                    </div>
                </div>
            </template>

            <template x-if="view.ready && phase === 'play' && game.type === 'popup'">
                <div class="bg-[#0C271F] rounded-[28px] p-5 border border-[#153F32] space-y-3">
                    <p class="text-center font-black text-[#E6F5EE]">Tap <span class="font-arabic text-4xl align-middle" x-text="view.target.glyph"></span> <span x-text="view.target.name"></span></p>
                    <p class="text-center text-sm font-bold text-[#A3C7B9]">Wait for the letter to rise, then tap it.</p>
                    <div class="grid grid-cols-3 gap-3">
                        <template x-for="(letter, index) in view.holes" :key="round + '-' + index">
                            <button type="button" @click="tapHole(index)" class="relative h-40 disabled:opacity-100" :disabled="!view.up || roundLocked" :aria-label="letter.name">
                                <span class="absolute inset-x-2 top-0 h-32 overflow-hidden pointer-events-none">
                                    <span class="block text-center font-arabic text-5xl leading-none text-[#E6F5EE]"
                                        :class="view.picked === index ? 'popup-held' : 'popup-letter'"
                                        :style="view.picked === index ? '' : ('animation-delay:' + (index * 110) + 'ms')"
                                        x-text="letter.glyph"></span>
                                </span>
                                <span class="absolute bottom-1 inset-x-1 h-7 rounded-[50%] bg-[#051B14] border-[3px] border-[#10B981] pointer-events-none"></span>
                            </button>
                        </template>
                    </div>
                </div>
            </template>

            <template x-if="view.ready && phase === 'play' && game.type === 'memory'">
                <div class="grid grid-cols-4 gap-2">
                    <template x-for="card in view.cards" :key="card.uid">
                        <button type="button" @click="flipCard(card)"
                            class="h-20 sm:h-24 rounded-2xl font-black shadow-sm border"
                            :class="card.up || card.matched ? 'bg-[#0C271F] border-[#245D4B] text-[#E6F5EE]' : 'bg-[#084B38] border-[#084B38] text-transparent'"
                            :aria-label="card.up || card.matched ? card.label : 'Hidden card'">
                            <span :class="card.big ? 'font-arabic text-3xl' : 'text-sm sm:text-base'" x-text="card.up || card.matched ? card.label : ''"></span>
                        </button>
                    </template>
                </div>
            </template>

            <template x-if="view.ready && phase === 'play' && game.type === 'sequence'">
                <div class="space-y-4">
                    <div class="bg-[#0C271F] rounded-[28px] p-4 border border-[#153F32] min-h-[92px]">
                        <p class="text-[10px] font-black uppercase tracking-widest text-[#A3C7B9] mb-2" x-text="game.style === 'train' ? 'Your train' : 'Your order'"></p>
                        <div class="flex flex-wrap gap-2">
                            <template x-for="item in view.placed" :key="item.id">
                                <span class="px-3 py-2 rounded-xl bg-[#084B38] text-[#A7F3D0] font-black" :class="item.glyph ? 'font-arabic text-2xl' : ''" x-text="item.glyph || item.name"></span>
                            </template>
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <template x-for="item in view.choices" :key="item.id">
                            <button type="button" @click="tapSequence(item)" :disabled="used(item.id) || roundLocked"
                                class="px-3 py-4 rounded-2xl bg-[#0C271F] border-2 border-[#153F32] text-left text-[#E6F5EE] disabled:opacity-40"
                                :class="view.shake === item.id ? 'kids-shake border-[#FBBF24]' : ''">
                                <span class="block font-black" :class="item.glyph ? 'font-arabic text-3xl' : 'text-lg'" x-text="item.glyph || item.name"></span>
                                <span class="block text-xs font-bold text-[#A3C7B9]" x-show="item.glyph || item.hint" x-text="item.glyph ? item.name : item.hint"></span>
                            </button>
                        </template>
                    </div>
                </div>
            </template>

            <template x-if="view.ready && phase === 'play' && game.type === 'missing'">
                <div class="space-y-4">
                    <div class="flex justify-center gap-2">
                        <template x-for="(cell, index) in view.row" :key="index">
                            <span class="w-16 h-20 rounded-2xl border-2 flex items-center justify-center font-arabic text-4xl"
                                :class="cell ? 'bg-[#0C271F] border-[#153F32] text-[#E6F5EE]' : 'border-dashed border-[#FBBF24] text-[#FBBF24] text-2xl'"
                                x-text="cell ? cell.glyph : '?'"></span>
                        </template>
                    </div>
                    @include('kids.partials.choices')
                </div>
            </template>

            <template x-if="view.ready && phase === 'play' && (game.type === 'odd' || game.type === 'dots' || game.type === 'shapes' || game.type === 'join' || game.type === 'harakat' || game.type === 'read' || game.type === 'weight' || game.type === 'choice')">
                <div class="space-y-4">
                    <p x-show="view.prompt" class="text-center text-xl font-black text-[#E6F5EE]" x-text="view.prompt"></p>
                    <p x-show="view.hero" class="text-center font-arabic text-7xl leading-none text-[#E6F5EE]" dir="rtl" x-text="view.hero"></p>
                    <p x-show="view.heroNote" class="text-center text-sm font-bold text-[#A3C7B9]" x-text="view.heroNote"></p>
                    <div x-show="view.parts" class="flex justify-center items-center gap-3" dir="ltr">
                        <template x-for="(part, index) in view.parts" :key="index">
                            <span class="w-14 h-16 rounded-2xl bg-[#0C271F] border border-[#153F32] flex items-center justify-center font-arabic text-4xl text-[#E6F5EE]"
                                x-show="index < view.shown" x-text="part"></span>
                        </template>
                    </div>
                    <p x-show="view.hold" class="text-center text-sm font-bold text-[#A3C7B9]">Watch the letters, then choose.</p>
                    @include('kids.partials.choices')
                </div>
            </template>

            <template x-if="view.ready && phase === 'play' && game.type === 'race'">
                <div class="space-y-4">
                    <div class="relative h-20 rounded-full bg-[#084B38] border border-[#153F32] overflow-hidden">
                        <div class="absolute top-1/2 -translate-y-1/2 transition-all duration-500" :style="'left:' + carLeft() + '%'">
                            <span class="block w-12 h-7 rounded-md bg-[#FBBF24] relative">
                                <span class="absolute -bottom-1 left-1 w-3 h-3 rounded-full bg-slate-800"></span>
                                <span class="absolute -bottom-1 right-1 w-3 h-3 rounded-full bg-slate-800"></span>
                            </span>
                        </div>
                        <span class="absolute right-3 top-1/2 -translate-y-1/2 text-2xl">⚑</span>
                    </div>
                    <p class="text-2xl font-black text-[#E6F5EE] text-center" x-text="view.question.prompt"></p>
                    <div class="grid grid-cols-2 gap-3">
                        <button type="button" @click="answerRace(true)" class="py-5 rounded-2xl border-2 font-black text-lg text-[#E6F5EE]"
                            :class="feedback && view.question.answer === true ? 'border-[#10B981] bg-[#084B38]' : (feedback && view.picked === true ? 'border-[#FBBF24] bg-[#78350F]' : 'bg-[#0C271F] border-[#153F32]')">True</button>
                        <button type="button" @click="answerRace(false)" class="py-5 rounded-2xl border-2 font-black text-lg text-[#E6F5EE]"
                            :class="feedback && view.question.answer === false ? 'border-[#10B981] bg-[#084B38]' : (feedback && view.picked === false ? 'border-[#FBBF24] bg-[#78350F]' : 'bg-[#0C271F] border-[#153F32]')">False</button>
                    </div>
                </div>
            </template>

            <div x-show="feedback" class="rounded-2xl p-4 flex items-center justify-between gap-3"
                :class="feedback && feedback.ok ? 'bg-[#084B38] text-[#A7F3D0]' : 'bg-[#78350F] text-[#FEF3C7]'">
                <p class="font-bold" x-text="feedback ? feedback.text : ''"></p>
                <button type="button" @click="continueRound()" class="shrink-0 rounded-2xl font-black {{ $band === 'little' ? 'bg-[#022C22] text-[#A7F3D0] px-6 py-4 text-lg' : 'text-xs uppercase tracking-widest' }}">Next</button>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('js/kids-games.js') }}?v=9"></script>
@endpush
