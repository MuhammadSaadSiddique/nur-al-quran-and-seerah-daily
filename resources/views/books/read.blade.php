@extends('layouts.app')

@php
    $readerDescription = \Illuminate\Support\Str::limit('Read '.$book->title.($book->authorLabel() ? ' by '.$book->authorLabel() : '').' in your book circle. '.$book->total_pages.' pages.', 160);
@endphp
@section('title', 'Read '.$book->title)
@section('meta_description', $readerDescription)
@section('keywords', collect([$book->title, 'read Islamic book', 'book circle'])->merge($book->authorNames())->filter()->unique()->implode(', '))
@section('author_meta', $book->authorLabel() ?: config('seo.author'))
@section('canonical', route('books.show', $book))
@section('robots', 'noindex, follow')
@section('og_type', 'book')
@section('og_image', $book->coverUrl() ?: asset(config('seo.image')))
@section('og_image_alt', $book->title)

@section('content')
<div class="max-w-4xl mx-auto space-y-6 pb-12 animate-fadeIn">
    <div class="flex items-center justify-between gap-3">
        <a href="{{ route('books.show', $book) }}" class="text-xs font-black uppercase tracking-widest text-emerald-700">Circle</a>
        <p class="text-sm font-black text-slate-700" id="page-label">Page {{ $page }} of {{ $book->total_pages }}</p>
    </div>

    <div class="bg-white rounded-[2rem] border border-slate-100 shadow-sm p-4 md:p-6 space-y-4">
        <h1 class="text-2xl font-black text-slate-900">{{ $book->title }}</h1>
        @if($book->opensInApp())
            <style>
                #book-reader.reader-full {
                    position: fixed;
                    inset: 0;
                    z-index: 80;
                    display: flex;
                    flex-direction: column;
                    gap: 0.75rem;
                    padding: 0.75rem;
                    background: #f4f1ea;
                }
                #book-reader.reader-full #book-stage {
                    flex: 1;
                    min-height: 0;
                    max-height: none;
                    border-radius: 0;
                }
            </style>
            <div id="book-reader">
            <div id="book-stage" class="overflow-auto rounded-2xl min-h-[28rem] max-h-[80vh] p-3" style="background:#f4f1ea">
                <canvas id="book-canvas" class="mx-auto shadow-md" style="background:#ffffff"></canvas>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <button type="button" id="zoom-out" class="px-4 py-3 rounded-xl bg-slate-100 font-black">−</button>
                <button type="button" id="zoom-in" class="px-4 py-3 rounded-xl bg-slate-100 font-black">+</button>
                <button type="button" id="reader-full" class="px-4 py-3 rounded-xl bg-slate-100 font-black">Full page</button>
                <button type="button" id="reader-light" class="px-4 py-3 rounded-xl bg-slate-100 font-black">Low light</button>
                <button type="button" id="prev-page" class="px-4 py-3 rounded-xl bg-slate-100 font-black">Previous</button>
                <label class="flex items-center gap-2 text-sm font-black text-slate-600">
                    Page
                    <input id="jump-page" type="number" min="1" max="{{ $book->total_pages }}" value="{{ $page }}" class="w-20 p-3 rounded-xl border-2 border-slate-100 font-bold">
                </label>
                <button type="button" id="next-page" class="px-4 py-3 rounded-xl bg-emerald-600 text-white font-black">Next page</button>
                <button type="button" id="save-bookmark" class="px-4 py-3 rounded-xl bg-slate-900 text-white font-black">Bookmark this page</button>
            </div>
            <p id="reader-status" class="text-sm font-medium text-slate-500">Opening the book…</p>
            </div>
        @else
            <p class="text-sm font-medium text-slate-600">This book stays on its website. Log the page you reached, or save a bookmark, and the circle will count it.</p>
            <a href="{{ $book->source_url }}" target="_blank" rel="noopener" class="inline-flex px-5 py-3 rounded-xl bg-emerald-600 text-white font-black">Open the book</a>
        @endif
    </div>

    <form method="POST" action="{{ route('books.progress', $book) }}" class="bg-white rounded-3xl p-6 border border-slate-100 shadow-sm flex flex-wrap items-end gap-3">
        @csrf
        <label class="space-y-2">
            <span class="text-xs font-black uppercase tracking-widest text-slate-400">I am on page</span>
            <input id="manual-page" type="number" name="page" min="1" max="{{ $book->total_pages }}" value="{{ $page }}" required class="p-3 rounded-xl border-2 border-slate-100 font-bold w-32">
        </label>
        <button class="px-5 py-3 rounded-xl bg-emerald-600 text-white font-black">Save page</button>
    </form>

    <form method="POST" action="{{ route('books.bookmark', $book) }}" class="bg-white rounded-3xl p-6 border border-slate-100 shadow-sm flex flex-wrap items-end gap-3">
        @csrf
        <input type="hidden" name="page" id="bookmark-page" value="{{ $page }}">
        <label class="space-y-2 flex-1">
            <span class="text-xs font-black uppercase tracking-widest text-slate-400">Bookmark label</span>
            <input name="label" maxlength="80" placeholder="A word or place to return to" class="w-full p-3 rounded-xl border-2 border-slate-100 font-medium">
        </label>
        <button class="px-5 py-3 rounded-xl bg-slate-900 text-white font-black">Save bookmark</button>
    </form>

    <form method="POST" action="{{ route('books.notes.store', $book) }}" class="bg-white rounded-3xl p-6 border border-slate-100 shadow-sm space-y-3">
        @csrf
        <h2 class="text-lg font-black text-slate-900">Note on a word</h2>
        <input type="hidden" name="page" id="note-page" value="{{ $page }}">
        <input name="word" maxlength="80" placeholder="Word, optional" class="w-full p-3 rounded-xl border-2 border-slate-100 font-medium">
        <textarea name="body" required maxlength="1000" rows="3" placeholder="Your note, or a question for the circle" class="w-full p-3 rounded-xl border-2 border-slate-100 font-medium"></textarea>
        <div class="flex flex-wrap gap-3 text-sm font-bold text-slate-600">
            <label><input type="radio" name="kind" value="note" checked> Note</label>
            <label><input type="radio" name="kind" value="help"> Ask for help</label>
            <label><input type="radio" name="visibility" value="private" checked> Private</label>
            <label><input type="radio" name="visibility" value="shared"> Share with this circle</label>
        </div>
        <button class="px-5 py-3 rounded-xl bg-slate-900 text-white font-black">Save note</button>
    </form>

    @if($membership->status === 'awaiting_review')
        <a href="{{ route('books.show', $book) }}" class="inline-flex px-5 py-3 rounded-xl bg-amber-700 text-white font-black">Review to finish</a>
    @elseif(!$membership->isFinished())
        <p class="text-sm font-bold text-slate-400">Review when you finish</p>
    @endif
</div>
@endsection

@if($book->opensInApp())
@push('scripts')
<script src="{{ asset('vendor/pdfjs/pdf.min.js') }}"></script>
<script>
document.addEventListener('DOMContentLoaded', async function () {
    const total = {{ (int) $book->total_pages }};
    let page = Math.min({{ (int) $page }}, total);
    const reader = document.getElementById('book-reader');
    const stage = document.getElementById('book-stage');
    const canvas = document.getElementById('book-canvas');
    const lightButton = document.getElementById('reader-light');
    const fullButton = document.getElementById('reader-full');
    let lowLight = localStorage.getItem('book-reader-light') === 'low';
    let zoom = 1;
    let fullPage = false;

    function fitWidth() {
        return Math.max(240, stage.clientWidth - 24);
    }

    function applyLight() {
        const paper = lowLight ? '#121212' : '#f4f1ea';
        stage.style.background = paper;
        if (reader) reader.style.background = paper;
        canvas.style.background = '#ffffff';
        canvas.style.filter = lowLight ? 'invert(1) sepia(0.35) hue-rotate(180deg) brightness(0.92)' : 'none';
        if (lightButton) lightButton.textContent = lowLight ? 'White' : 'Low light';
    }

    applyLight();
    if (lightButton) {
        lightButton.addEventListener('click', function () {
            lowLight = !lowLight;
            localStorage.setItem('book-reader-light', lowLight ? 'low' : 'white');
            applyLight();
        });
    }
    const label = document.getElementById('page-label');
    const status = document.getElementById('reader-status');
    const jump = document.getElementById('jump-page');
    const token = document.querySelector('meta[name="csrf-token"]').content;
    const manual = document.getElementById('manual-page');
    const bookmarkPage = document.getElementById('bookmark-page');
    const notePage = document.getElementById('note-page');
    let pdf = null;
    let paintToken = 0;
    let rendering = false;

    function sync(next) {
        page = Math.max(1, Math.min(total, next));
        label.textContent = 'Page ' + page + ' of ' + total;
        manual.value = page;
        bookmarkPage.value = page;
        notePage.value = page;
        jump.value = page;
    }

    async function saveProgress() {
        const response = await fetch(@json(route('books.progress', $book)), {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': token
            },
            body: JSON.stringify({ page: page })
        });
        const payload = await response.json();
        if (!response.ok) {
            status.textContent = payload.message || 'Page was not saved.';
            return;
        }
        const today = payload.data.pages_today;
        const goal = payload.data.pages_per_day;
        status.textContent = goal ? ('Today ' + today + ' of ' + goal + ' pages') : ('Today ' + today + ' pages');
        if (payload.data.status === 'awaiting_review') {
            status.textContent += '. Review when you are ready to finish.';
        }
    }

    async function paint() {
        const tokenNow = ++paintToken;
        sync(page);
        if (!pdf || rendering) {
            return;
        }
        rendering = true;
        try {
            const pdfPage = await pdf.getPage(Math.min(page, pdf.numPages));
            if (tokenNow !== paintToken) {
                return;
            }
            const base = pdfPage.getViewport({ scale: 1 });
            const displayWidth = fitWidth() * zoom;
            const scale = Math.min(3, Math.max(1, displayWidth / base.width));
            const viewport = pdfPage.getViewport({ scale: scale });
            const context = canvas.getContext('2d');
            canvas.width = viewport.width;
            canvas.height = viewport.height;
            canvas.style.width = displayWidth + 'px';
            canvas.style.maxWidth = 'none';
            canvas.style.height = 'auto';
            context.fillStyle = '#ffffff';
            context.fillRect(0, 0, canvas.width, canvas.height);
            await pdfPage.render({ canvasContext: context, viewport: viewport }).promise;
            if (tokenNow === paintToken) {
                await saveProgress();
            }
        } catch (error) {
            status.textContent = 'This page could not be drawn. Use the page box below.';
        } finally {
            rendering = false;
            if (tokenNow !== paintToken) {
                paint();
            }
        }
    }

    function setZoom(next) {
        zoom = Math.min(4, Math.max(1, next));
        paint();
    }
    document.getElementById('zoom-out').addEventListener('click', function () { setZoom(zoom / 1.25); });
    document.getElementById('zoom-in').addEventListener('click', function () { setZoom(zoom * 1.25); });
    fullButton.addEventListener('click', function () {
        fullPage = !fullPage;
        reader.classList.toggle('reader-full', fullPage);
        fullButton.textContent = fullPage ? 'Exit full page' : 'Full page';
        applyLight();
        requestAnimationFrame(function () { paint(); });
    });
    stage.addEventListener('wheel', function (event) {
        if (!event.ctrlKey && !event.metaKey) return;
        event.preventDefault();
        setZoom(zoom + (event.deltaY < 0 ? 0.15 : -0.15));
    }, { passive: false });
    let pinchDistance = 0;
    stage.addEventListener('touchstart', function (event) {
        if (event.touches.length === 2) pinchDistance = touchDistance(event);
    }, { passive: true });
    stage.addEventListener('touchmove', function (event) {
        if (event.touches.length !== 2 || !pinchDistance) return;
        event.preventDefault();
        const next = touchDistance(event);
        zoom = Math.min(4, Math.max(1, zoom * (next / pinchDistance)));
        pinchDistance = next;
        canvas.style.width = (fitWidth() * zoom) + 'px';
    }, { passive: false });
    stage.addEventListener('touchend', function () {
        if (pinchDistance) {
            pinchDistance = 0;
            paint();
        }
    });
    function touchDistance(event) {
        const first = event.touches[0];
        const second = event.touches[1];
        const dx = first.clientX - second.clientX;
        const dy = first.clientY - second.clientY;
        return Math.hypot(dx, dy) || 1;
    }

    document.getElementById('prev-page').addEventListener('click', function () {
        page -= 1;
        paint();
    });
    document.getElementById('next-page').addEventListener('click', function () {
        page += 1;
        paint();
    });
    jump.addEventListener('change', function () {
        page = parseInt(jump.value, 10) || page;
        paint();
    });
    document.getElementById('save-bookmark').addEventListener('click', async function () {
        await fetch(@json(route('books.bookmark', $book)), {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': token
            },
            body: JSON.stringify({ page: page, label: 'Bookmark' })
        });
        status.textContent = 'Bookmark saved on page ' + page + '.';
    });

    if (!window.pdfjsLib) {
        status.textContent = 'The reader did not load. Log the page below.';
        return;
    }

    pdfjsLib.GlobalWorkerOptions.workerSrc = @json(parse_url(asset('vendor/pdfjs/pdf.worker.min.js'), PHP_URL_PATH));
    try {
        const response = await fetch(@json(route('books.file', $book, false)), {
            credentials: 'same-origin',
            headers: { 'Accept': 'application/pdf' }
        });
        if (!response.ok) {
            const message = (await response.text()).trim();
            throw new Error(message || 'The file could not be opened.');
        }
        const data = await response.arrayBuffer();
        pdf = await pdfjsLib.getDocument({ data: data }).promise;
        status.textContent = 'Page 1 is ready.';
        await paint();
    } catch (error) {
        status.textContent = error.message || 'The file could not be shown here. Log the page below, or report the link.';
    }
});
</script>
@endpush
@endif
