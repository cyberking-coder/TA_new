@extends('layouts.public', ['nav' => 'home'])

@section('content')
    {{-- Book-of-the-day popup. Shows on homepage load unless the visitor has
         clicked "Close for today" within the last 24 hours (localStorage). --}}
    @php
        $popupOn = \App\Models\AppSetting::bool('book_popup_enabled', true);
        $popupDelay = max(0, min(120, (int) \App\Models\AppSetting::get('book_popup_delay', 1)));
        // Hours before the same visitor sees it again; 0 = every visit. Default: only once.
        $popupRepeat = max(0, min(87600, (int) \App\Models\AppSetting::get('book_popup_repeat_hours', 87600)));
    @endphp
    @if ($featuredBook && $popupOn)
        <div id="book-popup" data-ve-keep="popup" class="book-popup" role="dialog" aria-labelledby="book-popup-heading" aria-modal="true" hidden>
            <div class="book-popup-backdrop" data-popup-close></div>
            <div class="book-popup-card">
                <button type="button" class="book-popup-close" aria-label="Close" data-popup-close>&times;</button>
                <p class="book-popup-eyebrow">From the bookshop</p>
                <div class="book-popup-body">
                    @if ($featuredBook->cover_path)
                        <img class="book-popup-cover" src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($featuredBook->cover_path) }}" alt="{{ $featuredBook->title }} cover">
                    @else
                        <span class="book-popup-jacket" aria-hidden="true">
                            <b>TAC</b>
                            <em>Examination Book</em>
                        </span>
                    @endif
                    <div class="book-popup-text">
                        <h2 id="book-popup-heading">{{ $featuredBook->title }}</h2>
                        <p class="book-popup-edition">
                            {{ $featuredBook->defaultEdition()?->edition_name ? 'Edition '.$featuredBook->defaultEdition()->edition_name : 'Latest edition' }}
                            @if ($featuredBook->defaultEdition()?->priceInrFormatted())
                                · <strong>{{ $featuredBook->defaultEdition()->priceInrFormatted() }}</strong>
                            @endif
                        </p>
                        <p class="book-popup-lede">The complete, up-to-date guide and solved-paper library for TA Commission candidates. Delivered across India.</p>
                        <div class="book-popup-actions">
                            <a class="book-popup-btn book-popup-btn-buy" href="{{ route('books.show', $featuredBook->slug) }}">Buy now</a>
                            <a class="book-popup-btn book-popup-btn-read" href="{{ route('books.show', $featuredBook->slug) }}">Learn more</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <script>
            (function () {
                var POPUP_KEY = 'ta_book_popup_seen_until';
                var REPEAT_MS = {{ $popupRepeat }} * 60 * 60 * 1000;
                var popup = document.getElementById('book-popup');
                if (!popup) return;
                var hiddenUntil = 0;
                try { hiddenUntil = parseInt(localStorage.getItem(POPUP_KEY) || '0', 10) || 0; } catch (e) {}
                if (Date.now() < hiddenUntil) return;

                function show() {
                    popup.hidden = false; document.body.style.overflow = 'hidden';
                    if (REPEAT_MS > 0) {
                        try { localStorage.setItem(POPUP_KEY, (Date.now() + REPEAT_MS).toString()); } catch (e) {}
                    }
                }
                function hide() { popup.hidden = true; document.body.style.overflow = ''; }

                setTimeout(show, {{ $popupDelay * 1000 }} || 400);

                popup.querySelectorAll('[data-popup-close]').forEach(function (el) {
                    el.addEventListener('click', hide);
                });
                document.addEventListener('keydown', function (e) {
                    if (e.key === 'Escape' && !popup.hidden) hide();
                });
            })();
        </script>
    @endif

    <section class="hero has-image">
        @if (!empty($heroSlides) && count($heroSlides) > 0)
            <div class="hero-slider" data-ve-keep="heroimg" aria-roledescription="carousel" aria-label="Homepage hero">
                @foreach ($heroSlides as $i => $s)
                    <img
                        src="{{ $s['url'] }}"
                        alt="{{ $s['alt'] }}"
                        class="hero-slide {{ $i === 0 ? 'is-active' : '' }}"
                        data-duration="{{ (int) ($s['duration'] * 1000) }}"
                        onerror="this.style.display='none'"
                        width="1536" height="820">
                @endforeach
            </div>
        @else
            <img class="landscape" data-ve-keep="heroimg" src="/assets/hero.webp" alt="Soldiers on a Himalayan ridge at dawn">
        @endif
        <div class="frame hero-inner hero-with-book">
            <div class="hero-copy">
                {{-- Hero is photo-only; the heading stays for search engines and screen readers. --}}
                <h1 class="sr-only">Territorial Army guide — entry routes, notices and exam preparation</h1>
                <div class="hero-actions">
                    <a class="button" href="{{ url('/pages/entry-routes') }}">Explore entry routes <span aria-hidden="true">→</span></a>
                    <a class="underlink" href="{{ route('notices.index') }}">View notices</a>
                </div>
            </div>
        </div>

        @if ($featuredBook)
            <aside class="hero-book-overlay" data-ve-if="book" aria-labelledby="hero-book-heading">
                <div data-ve-keep="hbcover" style="display:contents">
                @if ($featuredBook->cover_path)
                    <a href="{{ route('books.show', $featuredBook->slug) }}" class="hero-book-overlay-coverlink" aria-label="Open {{ $featuredBook->title }}">
                        <img class="hero-book-overlay-cover" src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($featuredBook->cover_path) }}" alt="{{ $featuredBook->title }} cover">
                    </a>
                @else
                    <a href="{{ route('books.show', $featuredBook->slug) }}" class="hero-book-overlay-coverlink">
                        <span class="hero-book-overlay-jacket" aria-hidden="true">
                            <small>Territorial Army</small>
                            <b>TAC</b>
                            <em>Examination<br>Book</em>
                        </span>
                    </a>
                @endif
                </div>

                <div class="hero-book-overlay-text">
                    <p class="hero-book-overlay-eyebrow">From the bookshop</p>
                    <h2 id="hero-book-heading" data-ve-keep="hbtitle">{{ $featuredBook->title }}</h2>
                    <p class="hero-book-overlay-edition" data-ve-keep="hbprice">
                        {{ $featuredBook->defaultEdition()?->edition_name ? 'Edition '.$featuredBook->defaultEdition()->edition_name : 'Latest edition' }}
                        @if ($featuredBook->defaultEdition()?->priceInrFormatted())
                            <span class="hero-book-overlay-price">{{ $featuredBook->defaultEdition()->priceInrFormatted() }}</span>
                        @endif
                    </p>
                </div>

                <div class="hero-book-overlay-actions">
                    <a class="hero-book-btn hero-book-btn-buy" href="{{ route('books.show', $featuredBook->slug) }}">
                        Buy now
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 13l4 4L19 7"/></svg>
                    </a>
                    <a class="hero-book-btn hero-book-btn-read" href="{{ route('books.show', $featuredBook->slug) }}#reviews">
                        Read book reviews
                    </a>
                    <a class="hero-book-btn hero-book-btn-write" href="{{ route('reviews.form', $featuredBook->slug) }}">
                        Write a review
                    </a>
                </div>
            </aside>
        @endif
    </section>

    <div data-ve-keep="ticker" style="display:contents">
    @include('partials.newsline-ticker', ['items' => $tickerItems ?? []])
    </div>


    <div class="frame overview">
        <section>
            <div class="section-head">
                <h2>Notice board</h2>
                <a href="{{ route('notices.index') }}">All notices →</a>
            </div>
            <div data-ve-keep="notices" style="display:contents">
            @forelse($latestNotices as $n)
                @php $date = \Carbon\Carbon::parse($n['date']); @endphp
                <a class="notice" data-kind="{{ ucfirst($n['type'] ?? 'Notice') }}" href="{{ route('notices.show', $n['slug']) }}">
                    <time datetime="{{ $date->toDateString() }}">
                        <b>{{ $date->format('d') }}</b>
                        <i>{{ $date->format('M Y') }}</i>
                    </time>
                    <strong>{{ $n['title'] }} <x-new-badge :until="$n['new_until'] ?? null" /></strong>
                    <small>{{ ucfirst($n['type'] ?? 'Notice') }}</small>
                    <span aria-hidden="true">→</span>
                </a>
            @empty
                <p style="padding:16px 0;color:var(--muted)">No notices published yet.</p>
            @endforelse
            </div>
        </section>

    </div>

    @include('partials.history')

    <aside class="frame study-panel">
        <h2>Study library</h2>
        <p>Build your preparation around past papers, practice sets and the examination guide.</p>
        <div>
            <a class="resource" href="{{ route('prep.previous') }}">Previous solved papers <span aria-hidden="true">→</span></a>
            <a class="resource" href="{{ route('prep.practice') }}">Practice papers <span aria-hidden="true">→</span></a>
            <a class="resource" href="{{ route('books.show', 'tac-examination-book') }}">TAC examination book <span aria-hidden="true">→</span></a>
        </div>
    </aside>
@endsection
