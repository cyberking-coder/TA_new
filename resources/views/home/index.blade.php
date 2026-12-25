@extends('layouts.public', ['nav' => 'home'])

@section('content')
    {{-- Book-of-the-day popup. Shows on homepage load unless the visitor has
         clicked "Close for today" within the last 24 hours (localStorage). --}}
    @php
        $popupOn = \App\Models\AppSetting::bool('book_popup_enabled', true);
        $popupDelay = max(0, min(120, (int) \App\Models\AppSetting::get('book_popup_delay', 1)));
        $popupHours = max(0, min(720, (int) \App\Models\AppSetting::get('book_popup_hide_hours', 24)));
    @endphp
    @if ($featuredBook && $popupOn)
        <div id="book-popup" class="book-popup" role="dialog" aria-labelledby="book-popup-heading" aria-modal="true" hidden>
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
                        @if ($popupHours > 0)<button type="button" class="book-popup-dismiss" data-popup-dismiss>Don't show again {{ $popupHours <= 24 ? 'today' : 'for '.round($popupHours / 24).' days' }}</button>@endif
                    </div>
                </div>
            </div>
        </div>
        <script>
            (function () {
                var POPUP_KEY = 'ta_book_popup_hidden_until';
                var popup = document.getElementById('book-popup');
                if (!popup) return;
                var hiddenUntil = 0;
                try { hiddenUntil = parseInt(localStorage.getItem(POPUP_KEY) || '0', 10) || 0; } catch (e) {}
                if (Date.now() < hiddenUntil) return;

                function show() { popup.hidden = false; document.body.style.overflow = 'hidden'; }
                function hide() { popup.hidden = true; document.body.style.overflow = ''; }

                setTimeout(show, {{ $popupDelay * 1000 }} || 400);

                popup.querySelectorAll('[data-popup-close]').forEach(function (el) {
                    el.addEventListener('click', hide);
                });
                var dismissBtn = popup.querySelector('[data-popup-dismiss]');
                if (dismissBtn) {
                    dismissBtn.addEventListener('click', function () {
                        try { localStorage.setItem(POPUP_KEY, (Date.now() + {{ $popupHours }}*60*60*1000).toString()); } catch (e) {}
                        hide();
                    });
                }
                document.addEventListener('keydown', function (e) {
                    if (e.key === 'Escape' && !popup.hidden) hide();
                });
            })();
        </script>
    @endif

    <section class="hero has-image">
        @if (!empty($heroSlides) && count($heroSlides) > 0)
            <div class="hero-slider" aria-roledescription="carousel" aria-label="Homepage hero">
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
            <img class="landscape" src="/assets/hero.webp" alt="Soldiers on a Himalayan ridge at dawn">
        @endif
        <div class="frame hero-inner hero-with-book">
            <div class="hero-copy">
                <p class="eyebrow">Independent Territorial Army guide</p>
                <h1>A civilian life.<br><em>A call to serve.</em></h1>
                <p class="lede">Your guide to joining the Territorial Army. Explore entry routes, follow recruitment notices and prepare for the examination.</p>
                <div class="hero-actions">
                    <a class="button" href="{{ url('/pages/entry-routes') }}">Explore entry routes <span aria-hidden="true">→</span></a>
                    <a class="underlink" href="{{ route('notices.index') }}">View notices</a>
                </div>
            </div>
        </div>

        @if ($featuredBook)
            <aside class="hero-book-overlay" aria-labelledby="hero-book-heading">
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

                <div class="hero-book-overlay-text">
                    <p class="hero-book-overlay-eyebrow">From the bookshop</p>
                    <h2 id="hero-book-heading">{{ $featuredBook->title }}</h2>
                    <p class="hero-book-overlay-edition">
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

    @include('partials.newsline-ticker', ['items' => $tickerItems ?? []])


    <div class="frame overview">
        <section>
            <div class="section-head">
                <h2>Notice board</h2>
                <a href="{{ route('notices.index') }}">All notices →</a>
            </div>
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
