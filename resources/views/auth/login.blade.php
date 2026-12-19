@extends('layouts.app')
@section('title', 'Login - The Eternal Echo')
@section('canonical', route('login'))

@section('content')
    <div class="fixed inset-x-0 z-[60] overflow-y-auto overscroll-y-contain bg-emerald-900"
        style="top: var(--vv-offset-top, 0px); height: var(--vv-height, 100dvh);"
        x-data="loginForm()">
        <div class="flex min-h-full flex-col px-4 py-6 sm:px-6 sm:py-8">
        <div class="bg-white p-6 sm:p-10 rounded-[2rem] sm:rounded-[3.5rem] shadow-2xl max-w-md w-full m-auto space-y-6 sm:space-y-8 animate-slideUp relative">
            <div class="text-center space-y-2">
                <div
                    class="bg-emerald-900 w-20 h-20 rounded-3xl flex items-center justify-center mx-auto mb-6 text-emerald-700 shadow-inner">
                    <img src="{{ asset('eternal.png') }}" alt="The Eternal Echo" class="w-12 h-12">
                </div>

                <h2 class="text-3xl sm:text-4xl font-black text-slate-900 tracking-tight leading-none">The Eternal Echo</h2>
                <p class="text-slate-500 font-bold uppercase text-[10px] tracking-[0.2em] mt-2">Spiritual Knowledge Journey
                </p>
                <p class="text-slate-600 text-sm font-medium leading-relaxed pt-2">
                    Create a free account to read the full Quran analysis, duas, Seerah, and research.
                </p>
            </div>

            @if(session('affiliate_code'))
                <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 p-4 rounded-2xl text-sm font-bold text-center leading-relaxed">
                    You opened an invite link. Sign in, or create your account with the code we email you.
                </div>
            @endif

            {{-- Method Selection Tabs --}}
            <div x-show="!loading && phase === 'email'" class="flex bg-slate-50 p-1 rounded-xl border border-slate-100">
                <button type="button" @click="method = 'otp'"
                    :class="method === 'otp' ? 'bg-white text-emerald-800 shadow-sm' : 'text-slate-500 hover:text-slate-800'"
                    class="flex-1 py-2.5 rounded-lg text-xs font-black uppercase tracking-wider transition-all">
                    🔑 OTP Login
                </button>
                <button type="button" @click="method = 'password'"
                    :class="method === 'password' ? 'bg-white text-emerald-800 shadow-sm' : 'text-slate-500 hover:text-slate-800'"
                    class="flex-1 py-2.5 rounded-lg text-xs font-black uppercase tracking-wider transition-all">
                    🔒 Password
                </button>
            </div>

            {{-- Loading State --}}
            <div x-show="loading" class="flex flex-col items-center py-10 space-y-4">
                <div class="w-12 h-12 border-4 border-emerald-600 border-t-transparent rounded-full animate-spin"></div>
                <p class="text-emerald-800 font-black uppercase text-[10px] tracking-widest">Opening Portal...</p>
            </div>

            {{-- OTP Phase: Email Input. Kept out of the page while hidden so a saved login cannot overwrite this address. --}}
            <template x-if="!loading && phase === 'email' && method === 'otp'">
            <form @submit.prevent="requestOtp" class="space-y-5">
                <div class="space-y-1">
                    <label class="text-[10px] font-black uppercase text-slate-400 ml-1">Email</label>
                    <input type="email" x-model="email" placeholder="your@email.com" enterkeyhint="send"
                        autocomplete="email" inputmode="email"
                        class="w-full p-4 sm:p-5 rounded-2xl bg-slate-50 border-2 border-slate-100 focus:border-emerald-500 font-bold text-slate-800 transition-all"
                        required>
                </div>
                <button type="submit"
                    class="w-full bg-slate-900 text-white py-4 sm:py-5 rounded-2xl font-black text-lg hover:bg-emerald-800 transition-all shadow-xl shadow-slate-200 active:scale-[0.98]">
                    Send Verification Code
                </button>

                <!-- <div class="relative py-2 flex items-center">
                            <div class="flex-grow border-t border-slate-100"></div>
                            <span class="flex-shrink-0 mx-4 text-slate-300 text-[9px] font-black uppercase tracking-[0.2em]">Or</span>
                            <div class="flex-grow border-t border-slate-100"></div>
                        </div>

                        <a href="{{ route('quran.redirect') }}"
                            class="w-full flex items-center justify-center gap-3 bg-[#114030] text-[#E0F2EB] py-4 rounded-2xl font-black text-lg hover:bg-[#1a5a44] transition-all shadow-lg shadow-[#114030]/20 active:scale-[0.98]">
                            <svg class="w-6 h-6 opacity-90" fill="currentColor" viewBox="0 0 24 24">
                                <path d="M14 2H6c-1.1 0-2 .9-2 2v16c0 1.1.9 2 2 2h12c1.1 0 2-.9 2-2V8l-6-6zm-1 1.5L18.5 9H13V3.5zM6 20V4h5v7h7v9H6z" />
                            </svg>
                            <span>Login with Quran.com</span>
                        </a>-->
            </form>
            </template>

            {{-- Password form is not mounted during OTP, so the browser cannot autofill an old account over a new email. --}}
            <template x-if="!loading && phase === 'email' && method === 'password'">
            <form @submit.prevent="submitPassword"
                class="space-y-5">
                <div class="space-y-4">
                    <div class="space-y-1">
                        <label class="text-[10px] font-black uppercase text-slate-400 ml-1">Email</label>
                        <input type="email" x-model="email" placeholder="your@email.com" enterkeyhint="next"
                            autocomplete="username" inputmode="email"
                            class="w-full p-4 sm:p-5 rounded-2xl bg-slate-50 border-2 border-slate-100 focus:border-emerald-500 font-bold text-slate-800 transition-all"
                            required>
                    </div>
                    <div class="space-y-1">
                        <label class="text-[10px] font-black uppercase text-slate-400 ml-1">Password</label>
                        <input type="password" x-model="password" placeholder="••••••" enterkeyhint="go"
                            autocomplete="current-password"
                            class="w-full p-4 sm:p-5 rounded-2xl bg-slate-50 border-2 border-slate-100 focus:border-emerald-500 font-bold text-slate-800 transition-all"
                            required>
                    </div>
                </div>

                <p x-show="error" class="text-rose-500 text-xs font-bold text-center leading-relaxed" x-text="error"></p>

                <button type="submit"
                    class="w-full bg-emerald-600 text-white py-4 sm:py-5 rounded-2xl font-black text-lg hover:bg-emerald-700 transition-all shadow-xl shadow-emerald-100 active:scale-[0.98]">
                    Sign In / Register
                </button>

                <p class="text-[9px] text-slate-400 text-center font-bold leading-relaxed">
                    💡 New users will be registered immediately. If you registered previously using OTP, please log in with
                    OTP first and set a password in your Profile.
                </p>
            </form>
            </template>

            {{-- OTP Code Verification Phase --}}
            <form x-show="!loading && phase === 'otp'" @submit.prevent="verifyOtp" class="space-y-6 animate-fadeIn">
                <div class="bg-emerald-50 p-5 rounded-2xl border border-emerald-100 text-center">
                    <p class="text-emerald-800 text-sm font-bold leading-relaxed italic" x-text="'\"' + welcome + ' \"'">
                        A verification code has been sent to Email
                    </p>
                    <p class="text-emerald-900 text-sm font-black mt-2 break-all" x-text="otpEmail"></p>
                </div>
                <div class="space-y-2">
                    <label
                        class="text-[10px] font-black uppercase text-slate-400 text-center block tracking-widest">Verification
                        Code</label>
                    <input type="text" inputmode="numeric" autocomplete="one-time-code" enterkeyhint="done"
                        placeholder="000000" :value="otp"
                        @input="otp = $event.target.value.replace(/\D/g, '').slice(0, 6)"
                        class="w-full p-4 sm:p-5 rounded-2xl bg-slate-50 border-2 border-slate-100 text-center text-3xl sm:text-4xl tracking-[0.4em] font-black text-slate-900 placeholder:tracking-normal placeholder:font-bold placeholder:text-slate-200">
                </div>
                <p x-show="error" class="text-rose-500 text-sm font-bold text-center" x-text="error"></p>
                <p x-show="resendNotice" class="text-emerald-700 text-xs font-bold text-center" x-text="resendNotice"></p>
                <button type="submit"
                    class="w-full bg-emerald-600 text-white py-4 sm:py-5 rounded-2xl font-black text-lg shadow-xl shadow-emerald-100 hover:bg-emerald-700 transition-all active:scale-[0.98]">
                    Verify & Enter
                </button>
                <button type="button" @click="resendOtp" :disabled="loading || resendCooldown > 0"
                    :class="resendCooldown > 0 ? 'bg-slate-100 text-slate-400 cursor-not-allowed' : 'bg-emerald-50 text-emerald-700 hover:bg-emerald-100'"
                    class="w-full py-3.5 rounded-2xl font-bold text-sm transition-all">
                    <span x-show="resendCooldown > 0" x-text="'Resend code in ' + resendCooldown + 's'"></span>
                    <span x-show="resendCooldown <= 0">Resend Verification Code</span>
                </button>
                <button type="button" @click="phase = 'email'; error = ''; resendNotice = ''"
                    class="w-full text-slate-400 font-black uppercase text-[10px] tracking-[0.2em] hover:text-rose-600 transition-colors">
                    Back to Entry Form
                </button>
            </form>

            <form method="POST" action="{{ route('circles.child-login') }}" x-show="!loading && phase === 'email'" class="space-y-4 border-t border-slate-100 pt-5">
                @csrf
                <p class="text-[10px] font-black uppercase text-slate-400 tracking-widest">Child sign-in</p>
                <input type="text" name="code" placeholder="Family code" required maxlength="16"
                    class="w-full p-4 rounded-2xl bg-slate-50 border-2 border-slate-100 font-bold text-slate-800">
                <input type="text" name="display_name" placeholder="Child name" required maxlength="40"
                    class="w-full p-4 rounded-2xl bg-slate-50 border-2 border-slate-100 font-bold text-slate-800">
                <input type="password" name="pin" inputmode="numeric" placeholder="PIN" required maxlength="6"
                    class="w-full p-4 rounded-2xl bg-slate-50 border-2 border-slate-100 font-bold text-slate-800">
                @if(session('error'))
                    <p class="text-rose-600 text-sm font-bold">{{ session('error') }}</p>
                @endif
                <button type="submit" class="w-full bg-emerald-800 text-white py-4 rounded-2xl font-black">Enter family circle</button>
            </form>

            {{-- Set Password Phase --}}
            <form x-show="!loading && phase === 'set_password'" @submit.prevent="savePassword" class="space-y-6 animate-fadeIn">
                <div class="bg-amber-50 p-5 rounded-2xl border border-amber-100 text-center">
                    <p class="text-amber-800 text-sm font-bold leading-relaxed">
                        🔒 Success! Secure your account by setting a password now, or skip and set it later in your profile.
                    </p>
                </div>
                <div class="space-y-2">
                    <label class="text-[10px] font-black uppercase text-slate-400 ml-1">New Password</label>
                    <input type="password" x-model="newPassword" placeholder="Minimum 6 characters..."
                        enterkeyhint="done" autocomplete="new-password"
                        class="w-full p-4 sm:p-5 rounded-2xl bg-slate-50 border-2 border-slate-100 font-bold text-slate-800 focus:border-emerald-500 transition-all">
                </div>
                <p x-show="error" class="text-rose-500 text-sm font-bold text-center" x-text="error"></p>
                <div class="space-y-3">
                    <button type="submit"
                        class="w-full bg-emerald-600 text-white py-4 sm:py-5 rounded-2xl font-black text-lg shadow-xl shadow-emerald-100 hover:bg-emerald-700 transition-all active:scale-[0.98]">
                        Save Password
                    </button>
                    <button type="button" @click="skipPassword"
                        class="w-full bg-slate-100 text-slate-600 py-4 rounded-2xl font-bold text-sm hover:bg-slate-200 transition-all">
                        Skip & Enter Dashboard
                    </button>
                </div>
            </form>
        </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        function loginForm() {
            return {
                phase: 'email',
                method: 'otp', // 'otp' or 'password'
                email: '',
                otpEmail: '',
                password: '',
                otp: '',
                newPassword: '',
                successRedirect: '',
                welcome: 'Welcome back to your spiritual journey.',
                loading: false,
                error: '',
                resendNotice: '',
                resendCooldown: 0,
                resendTimerId: null,

                startResendTimer(seconds = 60) {
                    if (this.resendTimerId) {
                        clearInterval(this.resendTimerId);
                        this.resendTimerId = null;
                    }
                    const initial = Math.max(0, parseInt(seconds, 10) || 0);
                    this.resendCooldown = initial;
                    if (initial <= 0) {
                        return;
                    }
                    this.resendTimerId = setInterval(() => {
                        if (this.resendCooldown > 1) {
                            this.resendCooldown -= 1;
                        } else {
                            this.resendCooldown = 0;
                            clearInterval(this.resendTimerId);
                            this.resendTimerId = null;
                        }
                    }, 1000);
                },

                async requestOtp() {
                    const email = (this.email || '').trim().toLowerCase();
                    if (!email || !email.includes('@')) {
                        alert('Valid email required.');
                        return;
                    }
                    this.otpEmail = email;
                    this.loading = true;
                    this.error = '';
                    this.resendNotice = '';
                    try {
                        const res = await fetch('/otp/request', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                                'Accept': 'application/json',
                            },
                            body: JSON.stringify({ email: email }),
                        });
                        const data = await res.json();
                        if (data.success) {
                            this.welcome = data.welcome || this.welcome;
                            if (data.mail_delivered === false && data.debug_otp) {
                                this.otp = String(data.debug_otp);
                            }
                            this.phase = 'otp';
                            this.startResendTimer(data.retry_after ?? 60);
                            alert(data.message);
                        } else {
                            if (typeof data.retry_after === 'number' && data.retry_after > 0) {
                                this.startResendTimer(data.retry_after);
                            }
                            const validation = data.errors && data.errors.email && data.errors.email[0];
                            alert(data.error || validation || data.message || 'Failed to send OTP. Please try again.');
                        }
                    } catch (e) {
                        alert('Request failed. Check your connection.');
                    }
                    this.loading = false;
                },

                async resendOtp() {
                    if (this.loading || this.resendCooldown > 0) {
                        return;
                    }
                    const email = (this.otpEmail || this.email || '').trim().toLowerCase();
                    if (!email || !email.includes('@')) {
                        this.error = 'Valid email required.';
                        return;
                    }
                    this.loading = true;
                    this.error = '';
                    this.resendNotice = '';
                    try {
                        const res = await fetch('/otp/request', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                                'Accept': 'application/json',
                            },
                            body: JSON.stringify({ email: email }),
                        });
                        const data = await res.json();
                        if (res.ok && data.success) {
                            this.otp = (data.mail_delivered === false && data.debug_otp)
                                ? String(data.debug_otp)
                                : '';
                            this.resendNotice = data.message || 'A new verification code has been sent.';
                            this.startResendTimer(data.retry_after ?? 60);
                        } else {
                            if (typeof data.retry_after === 'number') {
                                this.startResendTimer(data.retry_after);
                            }
                            const validation = data.errors && data.errors.email && data.errors.email[0];
                            this.error = data.error || validation || data.message || 'Please wait before requesting another code.';
                        }
                    } catch (e) {
                        this.error = 'Request failed. Check your connection.';
                    }
                    this.loading = false;
                },

                async verifyOtp() {
                    this.loading = true;
                    this.error = '';
                    this.resendNotice = '';
                    try {
                        const res = await fetch('/otp/verify', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                                'Accept': 'application/json',
                            },
                            body: JSON.stringify({ email: this.otpEmail || this.email, otp: this.otp }),
                        });
                        const data = await res.json();
                        if (res.ok && data.success) {
                            this.successRedirect = data.redirect;
                            if (data.csrf_token) {
                                document.querySelector('meta[name="csrf-token"]').content = data.csrf_token;
                            }
                            if (data.has_password) {
                                window.location.href = data.redirect;
                            } else {
                                this.phase = 'set_password';
                                this.loading = false;
                            }
                        } else {
                            if (typeof data.retry_after === 'number') {
                                this.startResendTimer(data.retry_after);
                            }
                            const validation = data.errors && ((data.errors.otp && data.errors.otp[0]) || (data.errors.email && data.errors.email[0]));
                            this.error = data.error || validation || data.message || 'Incorrect code. Please try again.';
                            if (data.debug_error) {
                                this.error += ' (' + data.debug_error + ')';
                            }
                            this.otp = '';
                            this.loading = false;
                        }
                    } catch (e) {
                        this.error = 'Verification failed. Please try again.';
                        this.loading = false;
                    }
                },

                async savePassword() {
                    if (!this.newPassword || this.newPassword.length < 6) {
                        this.error = 'Password must be at least 6 characters.';
                        return;
                    }
                    this.loading = true;
                    this.error = '';
                    try {
                        const res = await fetch('/profile', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                                'Accept': 'application/json',
                            },
                            body: JSON.stringify({ password: this.newPassword }),
                        });
                        const data = await res.json();
                        if (data.success) {
                            window.location.href = this.successRedirect;
                        } else {
                            this.error = data.message || 'Failed to save password.';
                            this.loading = false;
                        }
                    } catch (e) {
                        this.error = 'Save password failed. Please check connection.';
                        this.loading = false;
                    }
                },

                skipPassword() {
                    window.location.href = this.successRedirect;
                },

                async submitPassword() {
                    if (!this.email || !this.email.includes('@')) {
                        alert('Valid email required.');
                        return;
                    }
                    if (!this.password || this.password.length < 6) {
                        alert('Password must be at least 6 characters.');
                        return;
                    }
                    this.loading = true;
                    this.error = '';
                    try {
                        const res = await fetch('{{ route("login.password") }}', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                                'Accept': 'application/json',
                            },
                            body: JSON.stringify({ email: this.email, password: this.password }),
                        });
                        const data = await res.json();
                        if (data.success) {
                            window.location.href = data.redirect;
                        } else {
                            this.error = data.error || 'Invalid credentials.';
                            this.loading = false;
                        }
                    } catch (e) {
                        this.error = 'Login failed. Please check details or connection.';
                        this.loading = false;
                    }
                }
            };
        }
    </script>
@endpush