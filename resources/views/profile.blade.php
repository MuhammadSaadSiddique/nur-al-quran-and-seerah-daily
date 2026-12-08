@extends('layouts.app')
@section('title', 'Profile - The Eternal Echo')

@section('content')
    <div class="max-w-2xl mx-auto space-y-8 pb-10 animate-fadeIn">
        {{-- Profile Card --}}
        <div class="bg-white rounded-[2.5rem] p-8 shadow-xl border border-slate-100 space-y-6">
            <div class="text-center space-y-4">
                <div
                    class="bg-emerald-100 w-24 h-24 rounded-3xl flex items-center justify-center mx-auto text-emerald-700 shadow-inner">
                    <svg class="w-12 h-12" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" stroke-width="2" />
                    </svg>
                </div>
                <h2 class="text-2xl font-black text-slate-900">{{ $user->publicLabel() }}
                </h2>
                @unless($user->isChild())
                    <p class="text-slate-500 font-bold">{{ $user->email }}</p>
                @endunless
            </div>

            @unless($user->isChild())
            @if(empty($user->password))
                <div class="bg-amber-50 border border-amber-200 text-amber-800 p-5 rounded-2xl text-sm font-bold text-center leading-relaxed">
                    ⚠️ You haven't set a password yet. Please set a password below to allow password-based login in the future.
                </div>
            @else
                <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 p-5 rounded-2xl text-sm font-bold text-center leading-relaxed">
                    ✅ Your account is secured with a password. You can sign in using both password and OTP.
                </div>
            @endif

            <form action="{{ route('profile.update') }}" method="POST" class="space-y-4">
                @csrf
                <div class="space-y-2">
                    <label class="text-[10px] font-black uppercase text-slate-400 ml-1">Display Name</label>
                    <input type="text" name="display_name" value="{{ $user->display_name }}"
                        placeholder="Enter a display name..."
                        class="w-full p-4 rounded-xl border-2 border-slate-100 font-bold text-slate-800 focus:border-emerald-500 outline-none transition-all">
                </div>
                @if(!empty($user->password))
                <div class="space-y-2">
                    <label class="text-[10px] font-black uppercase text-slate-400 ml-1">Current Password</label>
                    <input type="password" name="current_password" placeholder="Required to change password..."
                        class="w-full p-4 rounded-xl border-2 border-slate-100 font-bold text-slate-800 focus:border-emerald-500 outline-none transition-all">
                    @error('current_password')
                        <p class="text-rose-500 text-xs font-bold ml-1">{{ $message }}</p>
                    @enderror
                </div>
                @endif
                <div class="space-y-2">
                    <label class="text-[10px] font-black uppercase text-slate-400 ml-1">
                        @if(empty($user->password))
                            Set Your Password
                        @else
                            New Password (Leave blank to keep current)
                        @endif
                    </label>
                    <input type="password" name="password" placeholder="Enter new password..."
                        class="w-full p-4 rounded-xl border-2 border-slate-100 font-bold text-slate-800 focus:border-emerald-500 outline-none transition-all"
                        {{ empty($user->password) ? 'required' : '' }}>
                    @error('password')
                        <p class="text-rose-500 text-xs font-bold ml-1">{{ $message }}</p>
                    @enderror
                </div>
                <button type="submit"
                    class="w-full bg-emerald-600 text-white py-4 rounded-xl font-black hover:bg-emerald-700 transition-all active:scale-[0.99]">
                    Update Profile
                </button>
            </form>
            @endunless
        </div>

        @unless($user->isChild())
        {{-- Affiliate link --}}
        <div class="bg-white rounded-[2.5rem] p-8 shadow-xl border border-slate-100 space-y-4" x-data="{ copied: false }">
            <div>
                <h3 class="text-lg font-black text-slate-900 uppercase tracking-wider">Your invite link</h3>
                <p class="text-slate-500 text-sm font-medium mt-1">Share this link. You earn {{ \App\Services\ContributionPoints::AFFILIATE_SIGNUP_POINTS }} points when someone new joins through it.</p>
            </div>
            <div class="flex flex-col sm:flex-row gap-2">
                <input x-ref="affiliateLink" type="text" readonly value="{{ $user->affiliateUrl() }}"
                    class="flex-1 p-4 rounded-xl border-2 border-slate-100 font-bold text-slate-800 bg-slate-50">
                <button type="button"
                    @click="navigator.clipboard.writeText($refs.affiliateLink.value); copied = true"
                    class="bg-slate-900 text-white px-5 py-4 rounded-xl font-black hover:bg-emerald-800 transition-all">
                    <span x-text="copied ? 'Copied' : 'Copy'"></span>
                </button>
            </div>
            <p class="text-xs font-bold text-slate-500">{{ $user->referrals_count }} {{ \Illuminate\Support\Str::plural('person', $user->referrals_count) }} joined with your link.</p>
        </div>
        @endunless

        {{-- Daily Streak Card --}}
        @php
            $streak = $user->getStreakStatus();
        @endphp
        <div class="bg-gradient-to-br from-amber-500/10 via-orange-500/5 to-transparent rounded-[2.5rem] p-8 shadow-xl border border-amber-200/60 space-y-6">
            <div class="flex items-center justify-between">
                <div class="flex items-center space-x-3">
                    <span class="text-3xl">🔥</span>
                    <div>
                        <h3 class="text-lg font-black text-slate-900 uppercase tracking-wider">Daily Spiritual Streak</h3>
                        <p class="text-xs font-bold text-slate-500">Consistency in worship and learning</p>
                    </div>
                </div>
                <div class="text-right">
                    <span class="text-xs font-black uppercase text-amber-700 bg-amber-100 px-3 py-1 rounded-full">
                        Best: {{ $streak['longest_streak'] }} Days
                    </span>
                </div>
            </div>

            <div class="grid grid-cols-2 gap-4 text-center">
                <div class="bg-white/80 rounded-2xl p-5 border border-amber-100">
                    <p class="text-[10px] font-black uppercase tracking-widest text-slate-400">Current Streak</p>
                    <p class="text-3xl font-black text-amber-600 mt-1">{{ $streak['current_streak'] }} <span class="text-sm">Days</span></p>
                </div>
                <div class="bg-white/80 rounded-2xl p-5 border border-amber-100">
                    <p class="text-[10px] font-black uppercase tracking-widest text-slate-400">Status Today</p>
                    <p class="text-sm font-black mt-2 {{ $streak['is_active_today'] ? 'text-emerald-600' : 'text-amber-600' }}">
                        {{ $streak['is_active_today'] ? '✅ Maintained' : '⏳ Pending' }}
                    </p>
                </div>
            </div>

            @if(!$streak['is_active_today'])
                <form action="{{ route('streak.check-in') }}" method="POST">
                    @csrf
                    <button type="submit" class="w-full bg-gradient-to-r from-amber-500 to-orange-500 text-white font-black py-4 rounded-xl text-sm shadow-lg hover:shadow-xl hover:opacity-95 transition-all">
                        🔥 Check-in Today's Streak
                    </button>
                </form>
            @else
                <div class="bg-emerald-50 text-emerald-800 border border-emerald-200 p-4 rounded-xl text-center text-xs font-bold">
                    Alhamdulillah! Your streak is active today. Return tomorrow to continue your learning journey.
                </div>
            @endif

            @if(!empty($engagement))
                @php
                    $pPct = (int) ($engagement['progress_percent'] ?? 0);
                    $pDone = (int) ($engagement['completed_count'] ?? 0);
                    $pTotal = (int) ($engagement['total'] ?? 5);
                @endphp
                <div class="pt-2 border-t border-amber-100/80 space-y-3">
                    <div class="flex items-center justify-between">
                        <p class="text-[10px] font-black uppercase tracking-widest text-slate-400">Today's Devotion</p>
                        <span class="text-xs font-black text-emerald-700">{{ $pDone }}/{{ $pTotal }} · {{ $pPct }}%</span>
                    </div>
                    <div class="h-2 rounded-full bg-amber-100 overflow-hidden">
                        <div class="h-full rounded-full bg-emerald-500 transition-all" style="width: {{ $pPct }}%"></div>
                    </div>
                    <ul class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                        @foreach(($engagement['activities'] ?? []) as $activity)
                            <li>
                                <a href="{{ $activity['href'] }}" class="flex items-center gap-2 text-xs font-bold {{ $activity['done'] ? 'text-emerald-700' : 'text-slate-600 hover:text-slate-900' }}">
                                    <span>{{ $activity['done'] ? '✓' : '○' }}</span>
                                    <span class="{{ $activity['done'] ? 'line-through opacity-75' : '' }}">{{ $activity['label'] }}</span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </div>

        <div class="bg-white rounded-[2.5rem] p-8 shadow-xl border border-slate-100 space-y-4">
            <div class="flex items-center justify-between gap-3">
                <h3 class="text-lg font-black text-slate-900 uppercase tracking-wider">Books finished</h3>
                <a href="{{ route('books.index') }}" class="text-xs font-black uppercase tracking-widest text-emerald-700">Open books</a>
            </div>
            @if($completedBooks->isEmpty())
                <p class="text-sm font-medium text-slate-500">Finished books appear here after a review, including books you add as already read.</p>
            @else
                <div class="divide-y divide-slate-100">
                    @foreach($completedBooks as $finished)
                        <div class="py-4 space-y-1">
                            <div class="flex justify-between gap-3">
                                <a href="{{ route('books.show', $finished['book_id']) }}" class="font-black text-slate-900">{{ $finished['title'] }}</a>
                                <span class="text-xs font-black uppercase tracking-widest text-emerald-700">{{ $finished['completion_source'] === 'already_read' ? 'Already read' : 'Finished in the circle' }}</span>
                            </div>
                            <p class="text-xs font-bold text-slate-400">{{ $finished['completed_at'] }} @if($finished['rating']) · {{ $finished['rating'] }}/5 @endif</p>
                            @if($finished['review'])
                                <p class="text-sm font-medium text-slate-600">{{ $finished['review'] }}</p>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        {{-- Growth Summary --}}
        <div class="bg-white rounded-[2.5rem] p-8 shadow-xl border border-slate-100 space-y-4">
            <h3 class="text-lg font-black text-slate-900 uppercase tracking-wider">Growth Summary</h3>
            <div class="divide-y divide-slate-100">
                <div class="flex justify-between py-4">
                    <span class="font-bold text-slate-600">Daily Streak</span>
                    <span class="font-black text-amber-600">🔥 {{ $streak['current_streak'] }} Days</span>
                </div>
                <div class="flex justify-between py-4">
                    <span class="font-bold text-slate-600">Points</span>
                    <span class="font-black text-emerald-600">{{ number_format($user->total_score) }}</span>
                </div>
                <div class="flex justify-between py-4">
                    <span class="font-bold text-slate-600">From mosques & Quran</span>
                    <span class="font-black text-emerald-600">{{ number_format($user->contribution_points) }}</span>
                </div>
                <div class="flex justify-between py-4">
                    <span class="font-bold text-slate-600">Reward points</span>
                    <span class="font-black text-emerald-600">{{ number_format($user->reward_points) }}</span>
                </div>
                <div class="flex justify-between py-4">
                    <span class="font-bold text-slate-600">Accuracy</span>
                    <span class="font-black text-emerald-600">{{ $user->accuracy }}%</span>
                </div>
                <div class="flex justify-between py-4">
                    <span class="font-bold text-slate-600">Paras Completed</span>
                    <span class="font-black text-blue-600">{{ count($user->completed_paras ?? []) }}/30</span>
                </div>
                <div class="flex justify-between py-4">
                    <span class="font-bold text-slate-600">Seerah Insights</span>
                    <span class="font-black text-violet-600">{{ $user->seerah_read_count }}</span>
                </div>
                <div class="flex justify-between py-4">
                    <span class="font-bold text-slate-600">Quranic History</span>
                    <span class="font-black text-amber-600">{{ $user->quran_history_read_count }}</span>
                </div>
                <div class="flex justify-between py-4">
                    <span class="font-bold text-slate-600">Spiritual Level</span>
                    <span
                        class="font-black text-emerald-700 bg-emerald-50 px-3 py-1 rounded-lg text-sm">{{ $user->spiritual_level }}</span>
                </div>
            </div>
        </div>

        {{-- Share Your Experience --}}
        <div class="bg-white rounded-[2.5rem] p-8 shadow-xl border border-slate-100 space-y-6">
            <h3 class="text-lg font-black text-slate-900 uppercase tracking-wider">Share Your Experience</h3>
            <p class="text-slate-500 text-sm font-medium">Your inspiring words could help others on their spiritual journey. Share how The Eternal Echo has impacted you.</p>
            
            <form action="{{ route('testimonials.submit') }}" method="POST" class="space-y-4">
                @csrf
                <div class="space-y-2">
                    <label class="text-[10px] font-black uppercase text-slate-400 ml-1">Your Name (as it will appear)</label>
                    <input type="text" name="name" 
                        value="{{ $user->display_name ?: explode('@', $user->email)[0] }}"
                        placeholder="E.g. Ahmad Hassan" required
                        class="w-full p-4 rounded-xl border-2 border-slate-100 font-bold text-slate-800 focus:border-emerald-500 outline-none transition-all">
                </div>
                <div class="space-y-2">
                    <label class="text-[10px] font-black uppercase text-slate-400 ml-1">Your Feedback</label>
                    <textarea name="feedback" rows="4" required
                        placeholder="What do you love about the platform?"
                        class="w-full p-4 rounded-xl border-2 border-slate-100 font-bold text-slate-800 focus:border-emerald-500 outline-none transition-all resize-none"></textarea>
                </div>
                <button type="submit"
                    class="w-full bg-slate-900 text-white py-4 rounded-xl font-black hover:bg-emerald-900 transition-all active:scale-[0.99] flex items-center justify-center space-x-2">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8" />
                    </svg>
                    <span>Submit Testimonial</span>
                </button>
            </form>
        </div>

        {{-- Danger Zone: Account Deletion --}}
        <div class="bg-white rounded-[2.5rem] p-8 shadow-xl border border-rose-100 space-y-4">
            <h3 class="text-lg font-black text-rose-700 uppercase tracking-wider flex items-center space-x-2">
                <svg class="w-5 h-5 text-rose-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                </svg>
                <span>Danger Zone</span>
            </h3>
            <p class="text-slate-600 text-sm font-medium">
                Permanently delete your account and all associated personal data, including your quiz scores, answers, bookmarks, and learning history.
            </p>
            <div class="pt-2">
                <a href="{{ route('account.delete') }}"
                    class="inline-flex items-center justify-center w-full bg-rose-50 text-rose-700 border border-rose-200 py-4 rounded-xl font-black hover:bg-rose-100 transition-all">
                    <span>Manage Account & Data Deletion</span>
                </a>
            </div>
        </div>

        {{-- Sign Out --}}
        <form action="{{ route('logout') }}" method="POST">
            @csrf
            <button type="submit"
                class="w-full bg-slate-100 text-slate-700 py-5 rounded-2xl font-black text-lg hover:bg-slate-200 transition-all">
                Sign Out
            </button>
        </form>
    </div>
@endsection