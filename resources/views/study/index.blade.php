@extends('layouts.public', ['nav' => 'study'])

@section('content')
    <div class="study-hero">
        <div class="wrap study-hero-inner">
            <div>
                <div class="crumb"><a href="{{ route('home') }}">Home</a> / Study library</div>
                <h1>Study library</h1>
                <p class="study-hero-lede">
                    Welcome back. This is your private library — study notes, past-paper walkthroughs and reference PDFs attached to the book{{ $buyer->order_ref ? ' order '.$buyer->order_ref : '' }}.
                </p>
            </div>
            <div class="study-hero-meta">
                <span class="kicker"><i></i>SIGNED IN</span>
                <strong>Order {{ $buyer->order_ref }}</strong>
                <form method="post" action="{{ route('study.logout') }}">
                    @csrf
                    <button type="submit" class="btn btn-ghost">Sign out</button>
                </form>
            </div>
        </div>
    </div>

    <section class="wrap study-main">
        @if (session('status'))
            <div class="study-flash" role="status">{{ session('status') }}</div>
        @endif

        @if ($materials->isEmpty())
            <div class="study-empty">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M4 4h12l4 4v12H4z"/><path d="M16 4v4h4"/><path d="M8 13h8M8 17h6"/>
                </svg>
                <h2>No study materials published yet</h2>
                <p>Nothing has been published here yet. New notes and solved papers appear in this library as soon as they're released. If you expected something here, write to <a href="{{ url('/pages/contact-us') }}">contact us</a> with your order reference.</p>
            </div>
        @else
            @php
                $open = $materials->where('is_locked', false)->values();
                $locked = $materials->where('is_locked', true)->values();
            @endphp

            <div class="study-toolbar">
                <div>
                    <h2 class="study-h2">Your library</h2>
                    <p class="study-sub">{{ $open->count() }} {{ \Illuminate\Support\Str::plural('item', $open->count()) }} available @if($locked->count() > 0)· {{ $locked->count() }} locked (requires another book){{ '' }}@endif</p>
                </div>
            </div>

            @if ($open->isNotEmpty())
                <div class="material-grid">
                    @foreach ($open as $m)
                        <article class="material-card">
                            <div class="material-icon" aria-hidden="true">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M6 3h9l4 4v14H6z"/><path d="M15 3v4h4"/><path d="M9 12h6M9 16h6M9 8h3"/>
                                </svg>
                            </div>
                            <div class="material-body">
                                @if ($m->bookEdition)
                                    <span class="material-tag">{{ $m->bookEdition->edition_name ?? 'Book edition' }}</span>
                                @else
                                    <span class="material-tag material-tag-open">Open to all buyers</span>
                                @endif
                                <h3>{{ $m->title }}</h3>
                                @if ($m->description)
                                    <p class="material-desc">{{ \Illuminate\Support\Str::limit($m->description, 180) }}</p>
                                @endif
                                @if ($m->pdf)
                                    <div class="material-meta">
                                        <span>
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M7 3h7l4 4v14H7z"/><path d="M14 3v4h4"/></svg>
                                            PDF
                                        </span>
                                        <span>{{ $m->pdf->sizeLabel() }}</span>
                                        @if ($m->published_at)
                                            <span>Added {{ $m->published_at->format('d M Y') }}</span>
                                        @endif
                                    </div>
                                @endif
                            </div>
                            <div class="material-cta">
                                @if ($m->pdf)
                                    <a href="{{ app(\App\Http\Controllers\StudyController::class)->signedUrlFor($m->id) }}"
                                       target="_blank" rel="noopener" class="btn material-btn">
                                        Open PDF
                                        <svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 5h5v5M19 5l-8 8M19 13v5a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V7a2 2 0 0 1 2-2h5"/></svg>
                                    </a>
                                    <span class="material-note">Link valid for 60 seconds</span>
                                @else
                                    <span class="material-note">File pending upload</span>
                                @endif
                            </div>
                        </article>
                    @endforeach
                </div>
            @endif

            @if ($locked->isNotEmpty())
                <h2 class="study-h2 study-h2-locked">Available with other books</h2>
                <p class="study-sub">These materials are published but tied to a different book edition than your order. Buy the matching book to unlock.</p>
                <div class="material-grid">
                    @foreach ($locked as $m)
                        <article class="material-card is-locked" aria-disabled="true">
                            <div class="material-icon" aria-hidden="true">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">
                                    <rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/>
                                </svg>
                            </div>
                            <div class="material-body">
                                <span class="material-tag material-tag-locked">{{ $m->bookEdition->edition_name ?? 'Other edition' }}</span>
                                <h3>{{ $m->title }}</h3>
                                @if ($m->description)
                                    <p class="material-desc">{{ \Illuminate\Support\Str::limit($m->description, 140) }}</p>
                                @endif
                            </div>
                            <div class="material-cta">
                                <a href="{{ url('/books') }}" class="btn btn-ghost material-btn">View books</a>
                            </div>
                        </article>
                    @endforeach
                </div>
            @endif
        @endif
    </section>
@endsection
