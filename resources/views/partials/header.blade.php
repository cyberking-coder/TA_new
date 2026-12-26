@php
    $current = $current ?? '';
    $cur = fn ($name) => $current === $name ? ' aria-current="page"' : '';
    // "NEW" badge on Important Downloads when any downloadable PDF is still
    // within its new_until window. Cached 5 min to avoid hitting the DB on
    // every page render.
    $downloadsHasNew = \Illuminate\Support\Facades\Cache::remember(
        'nav.downloads.has_new', 300,
        fn () => \App\Models\Pdf::query()
            ->where('category', \App\Models\Pdf::CATEGORY_GENERAL)
            ->whereNotNull('new_until')
            ->where('new_until', '>', now())
            ->exists()
    );
    // Per-slug map of page new_until timestamps, so mega-menu entries can
    // light up their own NEW badge. Cached 5 min.
    $pageNewUntil = \Illuminate\Support\Facades\Cache::remember(
        'nav.pages.new_until', 300,
        fn () => \App\Models\Page::query()
            ->whereNotNull('new_until')
            ->where('new_until', '>', now())
            ->pluck('new_until', 'slug')
            ->all()
    );
    $pageNew = fn (string $slug) => $pageNewUntil[$slug] ?? null;
    // NEW badge: on when ticked in Site Settings → Menu NEW Badges, or when the
    // linked page is marked NEW.
    // Pages added in the admin with a parent show up right under that parent's menu link.
    $childPages = \Illuminate\Support\Facades\Cache::remember('nav.child_pages.v2', 300, fn () =>
        \App\Models\Page::query()->published()->whereNotNull('parent_id')->with('parent:id,slug')
            ->orderBy('title')->get(['id', 'slug', 'title', 'menu_label', 'parent_id', 'new_until'])
            // Built-in pages already have their own fixed menu spot; never repeat them.
            ->reject(fn ($p) => \App\Support\DesignedPage::exists($p->slug) || $p->parent?->slug === $p->slug)
            ->groupBy(fn ($p) => $p->parent?->slug)->map(fn ($g) => $g->map(fn ($p) => [
                'slug' => $p->slug, 'label' => $p->menu_label ?: $p->title,
                'new' => $p->new_until && $p->new_until->isFuture(),
            ])->all())->all()
    );
    $kids = function (string $parentSlug) use ($childPages) {
        $out = '';
        foreach ($childPages[$parentSlug] ?? [] as $c) {
            $out .= '<li class="nav-child"><a href="'.e(url('/pages/'.$c['slug'])).'">'.e($c['label'])
                .($c['new'] ? ' <span class="nav-new" aria-label="New"><i>N</i><i>E</i><i>W</i></span>' : '').'</a></li>';
        }
        return $out;
    };
    $navNewKeys = \App\Support\NavMenu::newKeys();
    $nb = fn (string $key, bool $auto = false) => (in_array($key, $navNewKeys, true) || $auto || $pageNew($key))
        ? '<span class="nav-new" aria-label="New"><i>N</i><i>E</i><i>W</i></span>'
        : '';
@endphp
<header class="site-header">
    <div class="frame mast">
        <a class="brand brand-wordmark" href="{{ route('home') }}" aria-label="Territorial Army — सावधानी व शूरता">
            <span class="brand-name">TERRITORIAL ARMY</span>
            <span class="brand-motto" lang="hi">सावधानी व शूरता</span>
        </a>

        <nav id="mainnav" aria-label="Main">
            <ul class="nav-root">
                {{-- 1. HOME --}}
                <li><a href="{{ route('home') }}"{!! $cur('home') !!}>Home</a></li>

                {{-- 2. ABOUT TA (mega-menu: TA Units · Life in Army · TA Command Contacts) --}}
                <li class="has-dropdown has-mega">
                    <button type="button" class="nav-trigger" aria-expanded="false" aria-haspopup="true">
                        About TA {!! $nb('top-about') !!} <span class="caret" aria-hidden="true">▾</span>
                    </button>
                    <div class="dropdown mega" role="menu">
                        <div class="mega-col">
                            <div class="mega-title">About TA</div>
                            <ul>
                                <li><a href="{{ url('/pages/history-and-introduction') }}">History &amp; Introduction {!! $nb('history-and-introduction') !!}</a></li>{!! $kids('history-and-introduction') !!}
                                <li><a href="{{ url('/pages/ecological-ta') }}">Ecological TA {!! $nb('ecological-ta') !!}</a></li>{!! $kids('ecological-ta') !!}
                                <li><a href="{{ url('/pages/departmental-ta') }}">Departmental TA {!! $nb('departmental-ta') !!}</a></li>{!! $kids('departmental-ta') !!}
                            </ul>
                        </div>
                        <div class="mega-col">
                            <div class="mega-title">Life In The Army</div>
                            <ul>
                                <li><a href="{{ url('/pages/what-army-offers-you') }}">What The Army Offers You {!! $nb('what-army-offers-you') !!}</a></li>{!! $kids('what-army-offers-you') !!}
                                <li><a href="{{ url('/pages/service-benefits') }}">Service Benefits {!! $nb('service-benefits') !!}</a></li>{!! $kids('service-benefits') !!}
                                <li><a href="{{ url('/pages/rules-and-regulations') }}">Rules &amp; Regulations {!! $nb('rules-and-regulations') !!}</a></li>{!! $kids('rules-and-regulations') !!}
                                <li><a href="{{ url('/pages/ta-policies') }}">TA Policies {!! $nb('ta-policies') !!}</a></li>{!! $kids('ta-policies') !!}
                            </ul>
                        </div>
                        <div class="mega-col">
                            <div class="mega-title">TA Command Contacts</div>
                            <ul>
                                <li><a href="{{ url('/pages/ta-command-contacts') }}"{!! $cur('contacts') !!}>TA Command Contacts {!! $nb('ta-command-contacts') !!}</a></li>{!! $kids('ta-command-contacts') !!}
                            </ul>
                        </div>
                    </div>
                </li>

                {{-- 3. TA GD/JCO ENTRY (direct link) --}}
                @if (empty($childPages['join-as-jawan']))
                <li><a href="{{ url('/pages/join-as-jawan') }}">TA GD / JCO Entry {!! $nb('join-as-jawan') !!}</a></li>
                @else
                <li class="has-dropdown">
                    <button type="button" class="nav-trigger" aria-expanded="false" aria-haspopup="true">
                        TA GD / JCO Entry {!! $nb('join-as-jawan') !!} <span class="caret" aria-hidden="true">▾</span>
                    </button>
                    <ul class="dropdown" role="menu">
                        <li><a href="{{ url('/pages/join-as-jawan') }}">TA GD / JCO Entry</a></li>
                        {!! $kids('join-as-jawan') !!}
                    </ul>
                </li>
                @endif

                {{-- 4. JOIN AS AN OFFICER (mega-menu: Civilian · SSB · Ex-Service) --}}
                <li class="has-dropdown has-mega">
                    <button type="button" class="nav-trigger" aria-expanded="false" aria-haspopup="true">
                        Join As An Officer {!! $nb('top-officer') !!} <span class="caret" aria-hidden="true">▾</span>
                    </button>
                    <div class="dropdown mega mega-3" role="menu">
                        <div class="mega-col">
                            <div class="mega-title">For Civilian Candidates</div>
                            <ul>
                                <li><a href="{{ url('/pages/officer-civilian-candidates') }}">Civilian Candidates {!! $nb('officer-civilian-candidates') !!}</a></li>{!! $kids('officer-civilian-candidates') !!}
                                <li><a href="{{ url('/pages/officer-syllabus') }}">Syllabus &amp; Exam Pattern {!! $nb('officer-syllabus') !!}</a></li>{!! $kids('officer-syllabus') !!}
                                <li><a href="{{ route('prep.previous') }}">Previous Solved Papers {!! $nb('prev-papers') !!}</a></li>
                                <li><a href="{{ route('prep.practice') }}">Practice Papers {!! $nb('practice-papers') !!}</a></li>
                                <li><a href="{{ route('study.login') }}">Study Material {!! $nb('sub-study') !!}</a></li>
                                <li><a href="{{ url('/pages/medical-examination') }}">Medical Examination {!! $nb('medical-examination') !!}</a></li>{!! $kids('medical-examination') !!}
                                <li><a href="{{ url('/pages/officer-training') }}">Training {!! $nb('officer-training') !!}</a></li>{!! $kids('officer-training') !!}
                            </ul>
                        </div>
                        <div class="mega-col">
                            <div class="mega-title">Service Selection Board (SSB)</div>
                            <ul>
                                <li><a href="{{ url('/pages/ssb-selection-center-information') }}">SSB Centres {!! $nb('ssb-selection-center-information') !!}</a></li>{!! $kids('ssb-selection-center-information') !!}
                                <li><a href="{{ url('/pages/ssb-interview-instructions') }}">SSB Interview Instructions {!! $nb('ssb-interview-instructions') !!}</a></li>{!! $kids('ssb-interview-instructions') !!}
                                <li><a href="{{ url('/pages/ssb-5-days-video') }}">SSB Videos {!! $nb('ssb-5-days-video') !!}</a></li>{!! $kids('ssb-5-days-video') !!}
                            </ul>
                        </div>
                        <div class="mega-col">
                            <div class="mega-title">For Ex-Service Officers</div>
                            <ul>
                                <li><a href="{{ url('/pages/officer-ex-service') }}">Ex-Service Officers {!! $nb('officer-ex-service') !!}</a></li>{!! $kids('officer-ex-service') !!}
                            </ul>
                        </div>
                    </div>
                </li>

                {{-- 5. SMS ALERT (dropdown) --}}
                <li class="has-dropdown">
                    <button type="button" class="nav-trigger" aria-expanded="false" aria-haspopup="true">
                        SMS Alerts {!! $nb('top-sms') !!} <span class="caret" aria-hidden="true">▾</span>
                    </button>
                    <ul class="dropdown" role="menu">
                        <li class="dropdown-group">For Further Notification / Results</li>
                        <li><a href="{{ route('alerts.gd') }}">For GD / JCO {!! $nb('sms-gd') !!}</a></li>
                        <li><a href="{{ route('alerts.officer') }}">For Officer Entry {!! $nb('sms-officer') !!}</a></li>
                        <li class="dropdown-sep" aria-hidden="true"></li>
                        <li><a href="{{ route('result.form') }}">Result Notification Registration {!! $nb('sms-result') !!}</a></li>
                    </ul>
                </li>

                {{-- 6. WHAT'S NEW (direct link) --}}
                <li>
                    <a href="{{ route('downloads.index') }}">
                        What's New {!! $nb('top-whatsnew', $downloadsHasNew) !!}
                    </a>
                </li>

                {{-- 7. STUDY MATERIAL (direct link) --}}
                <li><a href="{{ route('study.login') }}">Study Material {!! $nb('top-study') !!}</a></li>
            </ul>
        </nav>

        <div class="tools">
            <button type="button" class="menu" aria-controls="mainnav" aria-expanded="false" aria-label="Open navigation">
                <span class="menu-bars" aria-hidden="true"><i></i><i></i><i></i></span>
            </button>
        </div>
    </div>
    <nav class="mobile-quick" aria-label="Quick links">
        <a href="{{ url('/pages/officer-civilian-candidates') }}">Join As An Officer {!! $nb('top-officer') !!}</a>
        <a href="{{ route('alerts.officer') }}">SMS Alerts {!! $nb('top-sms') !!}</a>
        <a href="{{ route('downloads.index') }}">What's New {!! $nb('top-whatsnew', $downloadsHasNew) !!}</a>
    </nav>
</header>
