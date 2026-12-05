@extends('layouts.app')

@section('title', 'Admin - Circle limits')

@section('content')
<div class="max-w-3xl mx-auto animate-fadeIn">
    <div class="mb-4">
        <h1 class="text-3xl font-extrabold text-slate-800 tracking-tight">Admin Dashboard</h1>
        <p class="text-slate-500 mt-1">How many people can join each kind of circle.</p>
    </div>

    @include('admin.partials.tabs')

    @if(session('success'))
        <div class="mb-6 p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-sm font-bold text-emerald-800">{{ session('success') }}</div>
    @endif

    <form method="POST" action="{{ route('admin.circle-limits.update') }}" class="bg-white border border-slate-200 shadow-xl rounded-2xl p-8 space-y-5">
        @csrf
        @method('PUT')

        @foreach([
            'max_owned' => 'Circles one adult can create',
            'friends_cap' => 'People in a friends circle',
            'class_cap' => 'People in a class circle',
            'family_child_cap' => 'Children in a family circle',
            'family_guardian_cap' => 'Adults in a family circle, including the owner',
        ] as $field => $label)
            <label class="block space-y-2">
                <span class="text-xs font-black uppercase tracking-widest text-slate-500">{{ $label }}</span>
                <input type="number" name="{{ $field }}" value="{{ old($field, $limits->{$field}) }}" min="1" required
                    class="w-full p-4 rounded-xl border-2 border-slate-100 font-bold text-slate-800">
                @error($field)
                    <span class="text-rose-600 text-xs font-bold">{{ $message }}</span>
                @enderror
            </label>
        @endforeach

        <button class="bg-emerald-600 text-white px-6 py-3 rounded-xl font-black">Save limits</button>
    </form>
</div>
@endsection
