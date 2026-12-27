@extends('layouts.public', ['nav' => 'bookshop'])

@php
    $price    = (int) ($book['price_inr'] ?? 0);
    $shipping = (int) ($book['shipping_inr'] ?? 0);
    $total    = (int) ($book['total_inr'] ?? ($price + $shipping));
    $stock    = $book['stock_state'] ?? 'in_stock';
    $stockText = match ($stock) {
        'in_stock'  => 'In stock — ready to dispatch',
        'low_stock' => 'Low stock — only a few copies left',
        default     => 'Backorder — dispatch within 2 weeks',
    };
    $avg      = $book['rating_avg'] ?? null;
    $rated    = (int) ($book['rating_count'] ?? 0);   // reviews that gave stars
    $count    = (int) ($book['review_count'] ?? $rated); // all approved reviews
    $reviews  = $book['sample_reviews'] ?? [];
    $edition  = $book['edition'] ?? '';
    $summary  = $book['summary'] ?? '';
    $icons = [
        'book'   => '<path d="M4 5.5A2.5 2.5 0 0 1 6.5 3H20v15H6.5A2.5 2.5 0 0 0 4 20.5v-15Z"/><path d="M4 20.5A2.5 2.5 0 0 1 6.5 18H20v3H6.5"/>',
        'file'   => '<path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8l-5-5Z"/><path d="M14 3v5h5M9 13h6M9 17h4"/>',
        'check'  => '<path d="M9 11l3 3 8-8"/><path d="M20 12v6a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h9"/>',
        'target' => '<circle cx="12" cy="12" r="9"/><circle cx="12" cy="12" r="5"/><circle cx="12" cy="12" r="1.2"/>',
        'lock'   => '<rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/>',
        'truck'  => '<path d="M3 6h11v10H3zM14 9h4l3 3v4h-7"/><circle cx="7" cy="18" r="1.8"/><circle cx="17" cy="18" r="1.8"/>',
        'shield' => '<path d="M12 3l8 3v6c0 4.5-3.4 8.3-8 9-4.6-.7-8-4.5-8-9V6l8-3Z"/><path d="M9 12l2 2 4-4"/>',
    ];
    $svg = fn ($k) => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'.($icons[$k] ?? $icons['check']).'</svg>';
    $stars = function ($value) {
        $out = '';
        for ($i = 1; $i <= 5; $i++) {
            $fill = max(0, min(1, $value - $i + 1));
            $out .= '<span class="bk-star" style="--f:'.round($fill * 100).'%"></span>';
        }
        return $out;
    };
@endphp

@section('content')
<div class="bk">
    {{-- ── Breadcrumb ─────────────────────────────────────────────── --}}
    <nav class="frame bk-crumb" aria-label="Breadcrumb">
        <a href="{{ route('home') }}">Home</a><span aria-hidden="true">/</span>
        <span>Books</span><span aria-hidden="true">/</span>
        <span aria-current="page">{{ $book['title'] }}</span>
    </nav>

    {{-- ── Hero: cover + buy box ─────────────────────────────────── --}}
    <section class="frame bk-hero">
        <div class="bk-media">
            <div class="bk-cover-stage" data-ve-keep="cover">
                @if (!empty($book['cover_url']))
                    <img class="bk-cover-img" src="{{ $book['cover_url'] }}" alt="Cover of {{ $book['title'] }}" loading="eager" width="420" height="600">
                @else
                    <span class="bk-jacket" role="img" aria-label="Book cover: {{ $book['title'] }}">
                        <small>Territorial Army</small>
                        <b>TAC</b>
                        <em>Examination Book</em>
                        @if ($edition)<i>Edition {{ $edition }}</i>@endif
                    </span>
                @endif
                @if ($edition)<span class="bk-edition-tag">{{ $edition }} edition</span>@endif
            </div>
        </div>

        <div class="bk-info">
            <p class="bk-eyebrow">Territorial Army written exam · Study guide</p>
            <h1 class="bk-title">{{ $book['title'] }}</h1>
            <p class="bk-byline">by <strong>{{ $book['author'] }}</strong>@if ($edition) <span aria-hidden="true">·</span> {{ $edition }} edition @endif</p>

            <div data-ve-keep="rating">
            @if ($count)
                <a class="bk-rating-link" href="#reviews">
                    @if ($rated)
                        <span class="bk-stars" aria-hidden="true">{!! $stars($avg) !!}</span>
                        <strong>{{ number_format($avg, 1) }}</strong>
                        <span>({{ $count }} {{ \Illuminate\Support\Str::plural('review', $count) }})</span>
                    @else
                        <span>{{ $count }} reader {{ \Illuminate\Support\Str::plural('review', $count) }} →</span>
                    @endif
                </a>
            @endif

            </div>

            @if ($summary)
                <p class="bk-summary">{{ $summary }}</p>
            @endif

            <div class="bk-buybox" id="buy" data-ve-legacy-keep="buy">
                <div class="bk-price-row">
                    <div>
                        <span class="bk-price" data-ve-keep="price">&#8377;{{ number_format($price) }}</span>
                        <span class="bk-price-sub" data-ve-keep="shipping">
                            @if ($shipping > 0)
                                + &#8377;{{ number_format($shipping) }} shipping · <strong>&#8377;{{ number_format($total) }} total</strong>
                            @else
                                <strong>Free shipping</strong> across India
                            @endif
                        </span>
                    </div>
                    <span class="bk-stock bk-stock--{{ $stock }}" data-ve-keep="stock"><i aria-hidden="true"></i>{{ $stockText }}</span>
                </div>

                <a href="{{ route('checkout.show', $book['slug']) }}" class="bk-btn bk-btn--primary" data-bk-main-cta>
                    Buy now <span aria-hidden="true">→</span>
                </a>

                <div data-ve-keep="sample">
                @if (!empty($book['sample_pdf_url']))
                    <a href="{{ $book['sample_pdf_url'] }}" class="bk-btn bk-btn--ghost" target="_blank" rel="noopener">
                        {!! $svg('file') !!} Read free sample{{ !empty($book['sample_pdf_size']) ? ' · '.$book['sample_pdf_size'] : '' }}
                    </a>
                @endif
                </div>

                <ul class="bk-trust">
                    <li>{!! $svg('lock') !!}<span><strong>Secure payment</strong>UPI, cards, net banking</span></li>
                    <li>{!! $svg('truck') !!}<span><strong>Fast delivery</strong>All India, 2–4 days</span></li>
                    <li>{!! $svg('file') !!}<span><strong>{{ !empty($book['buyer_pdf']) ? 'Full book PDF' : 'Study PDFs' }}</strong>Included for buyers</span></li>
                </ul>
            </div>
        </div>
    </section>

    {{-- ── What you get ──────────────────────────────────────────── --}}
    @if (!empty($book['included']))
    <section class="bk-band" data-ve-box>
        <div class="frame">
            <h2 class="bk-h2">What you get</h2>
            <div class="bk-features">
                @foreach ($book['included'] ?? [] as $item)
                    @php $item = is_array($item) ? $item : ['icon' => 'check', 'title' => $item, 'body' => '']; @endphp
                    <div class="bk-feature">
                        <span class="bk-feature-icon">{!! $svg($item['icon'] ?? 'check') !!}</span>
                        <strong>{{ $item['title'] }}</strong>
                        @if (!empty($item['body']))<p>{{ $item['body'] }}</p>@endif
                    </div>
                @endforeach
            </div>
        </div>
    </section>
    @endif

    {{-- ── About + details ───────────────────────────────────────── --}}
    <section class="frame bk-split">
        <div class="bk-about" data-ve-box>
            <h2 class="bk-h2">About this book</h2>
            {{-- Description is edited in Admin → Books (stays live). --}}
            <div data-ve-keep="description">
            @if (!empty($book['description']))
                <div class="bk-prose">{!! $book['description'] !!}</div>
            @endif
            </div>

            @if (!empty($book['why']))
            <h3 class="bk-h3">Why candidates choose it</h3>
            <ul class="bk-why">
                @foreach ($book['why'] ?? [] as $w)
                    <li>{!! $svg('shield') !!}<span><strong>{{ $w['title'] }}</strong>{{ $w['body'] }}</span></li>
                @endforeach
            </ul>
            @endif
        </div>

        <aside class="bk-details" data-ve-box>
            <h2 class="bk-h2">Book details</h2>
            <dl class="bk-specs" data-ve-keep="specs">
                @foreach ($book['specs'] ?? [] as $k => $v)
                    <div><dt>{{ $k }}</dt><dd>{{ $v }}</dd></div>
                @endforeach
            </dl>
            <div class="bk-delivery">
                {!! $svg('truck') !!}
                <p><strong>Delivery &amp; study access</strong>{{ $book['delivery_blurb'] ?? '' }}</p>
            </div>
            <div data-ve-keep="buyernote">
            @if (!empty($book['buyer_pdf']))
                <p class="bk-note">Already bought it? Open your PDFs in <a href="{{ route('study.login') }}">Study Material</a>.</p>
            @endif
            </div>
        </aside>
    </section>

    {{-- ── Reviews ───────────────────────────────────────────────── --}}
    <section class="bk-band bk-reviews" id="reviews" data-ve-box>
        <div class="frame">
            <div class="bk-reviews-head">
                <h2 class="bk-h2">Reader reviews</h2>
                <a class="bk-btn bk-btn--ghost bk-btn--sm" href="{{ route('reviews.form', $book['slug']) }}">Write a review</a>
            </div>

            <div data-ve-keep="reviews">
            @if ($count)
                <div class="bk-reviews-layout{{ $rated ? '' : ' bk-reviews-layout--plain' }}">
                    @if ($rated)
                    <div class="bk-score">
                        <span class="bk-score-num">{{ number_format($avg, 1) }}</span>
                        <span class="bk-stars bk-stars--lg" aria-hidden="true">{!! $stars($avg) !!}</span>
                        <span class="bk-score-count">Based on {{ $rated }} {{ \Illuminate\Support\Str::plural('rating', $rated) }}</span>
                        <ul class="bk-bars" aria-label="Rating breakdown">
                            @foreach ($book['rating_bars'] ?? [] as $star => $bar)
                                <li>
                                    <span>{{ $star }}★</span>
                                    <span class="bk-bar"><i style="width:{{ $bar['pct'] }}%"></i></span>
                                    <span>{{ $bar['count'] }}</span>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                    @endif

                    <div class="bk-review-list">
                        @foreach ($reviews as $r)
                            <article class="bk-review">
                                <header>
                                    <span class="bk-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr($r['name'], 0, 1)) }}</span>
                                    <span class="bk-review-who">
                                        <strong>{{ $r['name'] }}</strong>
                                        @if (!empty($r['place']))<small>{{ $r['place'] }}</small>@endif
                                    </span>
                                    @if ($r['rating'])
                                        <span class="bk-stars" role="img" aria-label="{{ $r['rating'] }} out of 5 stars">{!! $stars($r['rating']) !!}</span>
                                    @endif
                                </header>
                                <p>{{ $r['body'] }}</p>
                            </article>
                        @endforeach
                    </div>
                </div>
            @else
                <div class="bk-empty">
                    <p><strong>No reviews yet.</strong> Have you used this book? Your review helps other candidates.</p>
                    <a class="bk-btn bk-btn--primary bk-btn--sm" href="{{ route('reviews.form', $book['slug']) }}">Write the first review</a>
                </div>
            @endif
            </div>
            <p class="bk-note">Every review is checked by our team before it appears.</p>
        </div>
    </section>

    {{-- ── Mobile sticky buy bar ─────────────────────────────────── --}}
    <div class="bk-sticky" data-bk-sticky hidden data-ve-keep="sticky">
        <div>
            <strong>&#8377;{{ number_format($price) }}</strong>
            <small>{{ $shipping > 0 ? '+ ₹'.number_format($shipping).' shipping' : 'Free shipping' }}</small>
        </div>
        <a href="{{ route('checkout.show', $book['slug']) }}" class="bk-btn bk-btn--primary">Buy now</a>
    </div>
</div>

<script>
(function () {
  var bar = document.querySelector('[data-bk-sticky]'),
      cta = document.querySelector('[data-bk-main-cta]');
  if (!bar || !cta) return;
  bar.hidden = false;
  var ticking = false;
  function update() {
    ticking = false;
    // Show once the main "Buy now" button has scrolled up out of view.
    bar.classList.toggle('is-shown', cta.getBoundingClientRect().bottom < 0);
  }
  window.addEventListener('scroll', function () {
    if (!ticking) { ticking = true; requestAnimationFrame(update); }
  }, { passive: true });
  update();
})();
</script>
@endsection
