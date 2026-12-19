@php
    $gateTitle = $gateTitle ?? 'Create an account to read the full data';
    $gateBody = $gateBody ?? 'A free account unlocks the complete page. You can keep reading from here after you sign in.';
@endphp
<div class="bg-white rounded-[2rem] border border-emerald-100 shadow-sm p-8 md:p-10 space-y-5">
    <p class="text-[10px] font-black uppercase tracking-[0.2em] text-emerald-700">Free account</p>
    <h2 class="text-2xl md:text-3xl font-black text-slate-900 tracking-tight">{{ $gateTitle }}</h2>
    <p class="text-slate-600 font-medium leading-relaxed max-w-2xl">{{ $gateBody }}</p>
    <div class="flex flex-col sm:flex-row gap-3 pt-1">
        <a href="{{ route('login') }}"
            class="inline-flex items-center justify-center px-6 py-3.5 rounded-2xl bg-emerald-600 hover:bg-emerald-700 text-white font-black shadow-lg shadow-emerald-600/10">
            Create account
        </a>
        <a href="{{ route('login') }}"
            class="inline-flex items-center justify-center px-6 py-3.5 rounded-2xl bg-slate-50 hover:bg-slate-100 text-slate-700 font-black border border-slate-200">
            Sign in
        </a>
    </div>
</div>
