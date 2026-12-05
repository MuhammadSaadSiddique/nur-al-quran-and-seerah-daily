@extends('layouts.app')
@section('title', $post->child->publicLabel().' — Kids of Fajr')
@section('meta_description', $post->shareText())
@section('canonical', route('kids.fajr.show', ['post' => $post->share_slug]))
@section('og_type', 'article')
@section('og_image', $post->photo_path ? route('kids.fajr.photo', ['post' => $post->share_slug]) : asset('eternal.png'))
@section('robots', $post->isApproved() ? 'index, follow' : 'noindex, nofollow')

@section('content')
    <div class="-mx-4 -my-8 px-4 sm:px-6 py-8 sm:py-10">
        <article class="max-w-2xl mx-auto space-y-6">
            <a href="{{ route('kids.fajr.wall') }}" class="text-sm font-black text-[#10B981]">← Kids of Fajr</a>
            <div class="rounded-[32px] bg-[#0C271F] border border-[#153F32] overflow-hidden">
                @if($post->photo_path)
                    <img src="{{ route('kids.fajr.photo', ['post' => $post->share_slug]) }}" alt="Picture from {{ $post->child->publicLabel() }}" class="w-full max-h-[28rem] object-cover bg-[#051B14]">
                @endif
                <div class="p-6 sm:p-8 space-y-4">
                    <p class="text-xs font-black uppercase tracking-widest text-[#FBBF24]">{{ $post->activityLabel() }}</p>
                    <h1 class="text-4xl font-black text-[#E6F5EE]">{{ $post->child->publicLabel() }}</h1>
                    <p class="text-[#A3C7B9]">{{ $post->activity_date->format('l, j F Y') }}</p>
                    <p class="text-lg text-[#E6F5EE] whitespace-pre-wrap leading-relaxed">{{ $post->story }}</p>
                    @include('kids.fajr.partials.social-link', ['post' => $post])
                    @if($post->isApproved())
                        <div class="space-y-2 pt-2">
                            <p class="text-sm font-black text-[#A7F3D0]">Share this story</p>
                            @include('kids.fajr.partials.share', [
                                'shareUrl' => route('kids.fajr.show', ['post' => $post->share_slug]),
                                'shareText' => $post->shareText(),
                            ])
                        </div>
                    @else
                        <p class="text-sm font-bold text-[#FBBF24]">This story is waiting for a parent. It cannot be shared yet.</p>
                    @endif
                </div>
            </div>
        </article>
    </div>
@endsection
