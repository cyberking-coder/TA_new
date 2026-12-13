@extends('layouts.public', ['nav' => 'home'])

@section('content')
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
        <div class="frame hero-inner hero-split">
            <div class="hero-copy">
                <p class="eyebrow">Independent Territorial Army guide</p>
                <h1>A civilian life.<br><em>A call to serve.</em></h1>
                <p class="lede">Your guide to joining the Territorial Army. Explore entry routes, follow recruitment notices and prepare for the examination.</p>
                <div class="hero-actions">
                    <a class="button" href="{{ url('/pages/entry-routes') }}">Explore entry routes <span aria-hidden="true">→</span></a>
                    <a class="underlink" href="{{ route('notices.index') }}">View notices</a>
                </div>
            </div>

            @if ($featuredBook)
                <aside class="hero-book-card" aria-labelledby="hero-book-heading">
                    <p class="hero-book-eyebrow">From the bookshop</p>
                    <div class="hero-book-cover">
                        @if ($featuredBook->cover_path)
                            <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($featuredBook->cover_path) }}" alt="{{ $featuredBook->title }} cover" loading="eager">
                        @else
                            <span class="hero-book-jacket" aria-hidden="true">
                                <small>Territorial Army</small>
                                <b>TAC</b>
                                <em>Examination<br>Book</em>
                            </span>
                        @endif
                    </div>
                    <div class="hero-book-meta">
                        <h2 id="hero-book-heading">{{ $featuredBook->title }}</h2>
                        <p class="hero-book-edition">
                            {{ $featuredBook->defaultEdition()?->edition_name ? 'Edition '.$featuredBook->defaultEdition()->edition_name : 'Latest edition' }}
                            @if ($featuredBook->defaultEdition()?->priceInrFormatted())
                                <span class="hero-book-price">{{ $featuredBook->defaultEdition()->priceInrFormatted() }}</span>
                            @endif
                        </p>
                        <div class="hero-book-actions">
                            <a class="hero-book-buy" href="{{ route('checkout.show', $featuredBook->slug) }}">
                                Buy now <span aria-hidden="true">→</span>
                            </a>
                            <a class="hero-book-more" href="{{ route('books.show', $featuredBook->slug) }}">What's inside</a>
                        </div>
                    </div>
                </aside>
            @endif
        </div>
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
