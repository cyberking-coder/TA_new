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
                        About TA <span class="caret" aria-hidden="true">▾</span>
                    </button>
                    <div class="dropdown mega" role="menu">
                        <div class="mega-col">
                            <div class="mega-title">About TA</div>
                            <ul>
                                <li><a href="{{ url('/pages/history-and-introduction') }}">History &amp; Introduction <x-new-badge :until="$pageNew('history-and-introduction')" /></a></li>
                                <li><a href="{{ url('/pages/ecological-ta') }}">Ecological TA <x-new-badge :until="$pageNew('ecological-ta')" /></a></li>
                                <li><a href="{{ url('/pages/departmental-ta') }}">Departmental TA <x-new-badge :until="$pageNew('departmental-ta')" /></a></li>
                            </ul>
                        </div>
                        <div class="mega-col">
                            <div class="mega-title">Life In The Army</div>
                            <ul>
                                <li><a href="{{ url('/pages/what-army-offers-you') }}">What The Army Offers You <x-new-badge :until="$pageNew('what-army-offers-you')" /></a></li>
                                <li><a href="{{ url('/pages/service-benefits') }}">Service Benefits <x-new-badge :until="$pageNew('service-benefits')" /></a></li>
                                <li><a href="{{ url('/pages/rules-and-regulations') }}">Rules &amp; Regulations <x-new-badge :until="$pageNew('rules-and-regulations')" /></a></li>
                                <li><a href="{{ url('/pages/ta-policies') }}">TA Policies <x-new-badge :until="$pageNew('ta-policies')" /></a></li>
                            </ul>
                        </div>
                        <div class="mega-col">
                            <div class="mega-title">TA Command Contacts</div>
                            <ul>
                                <li><a href="{{ url('/pages/ta-command-contacts') }}"{!! $cur('contacts') !!}>TA Command Contacts <x-new-badge :until="$pageNew('ta-command-contacts')" /></a></li>
                            </ul>
                        </div>
                    </div>
                </li>

                {{-- 3. TA GD/JCO ENTRY (direct link) --}}
                <li><a href="{{ url('/pages/join-as-jawan') }}">TA GD / JCO Entry <x-new-badge :until="$pageNew('join-as-jawan')" /></a></li>

                {{-- 4. JOIN AS AN OFFICER (mega-menu: Civilian · SSB · Ex-Service) --}}
                <li class="has-dropdown has-mega">
                    <button type="button" class="nav-trigger" aria-expanded="false" aria-haspopup="true">
                        Join As An Officer <span class="caret" aria-hidden="true">▾</span>
                    </button>
                    <div class="dropdown mega mega-3" role="menu">
                        <div class="mega-col">
                            <div class="mega-title">For Civilian Candidates</div>
                            <ul>
                                <li><a href="{{ url('/pages/officer-civilian-candidates') }}">Civilian Candidates <x-new-badge :until="$pageNew('officer-civilian-candidates')" /></a></li>
                                <li><a href="{{ url('/pages/officer-syllabus') }}">Syllabus &amp; Exam Pattern <x-new-badge :until="$pageNew('officer-syllabus')" /></a></li>
                                <li><a href="{{ route('prep.previous') }}">Previous Solved Papers</a></li>
                                <li><a href="{{ route('prep.practice') }}">Practice Papers</a></li>
                                <li><a href="{{ route('study.login') }}">Study Material</a></li>
                                <li><a href="{{ url('/pages/medical-examination') }}">Medical Examination <x-new-badge :until="$pageNew('medical-examination')" /></a></li>
                                <li><a href="{{ url('/pages/officer-training') }}">Training <x-new-badge :until="$pageNew('officer-training')" /></a></li>
                            </ul>
                        </div>
                        <div class="mega-col">
                            <div class="mega-title">Service Selection Board (SSB)</div>
                            <ul>
                                <li><a href="{{ url('/pages/ssb-selection-center-information') }}">SSB Centres <x-new-badge :until="$pageNew('ssb-selection-center-information')" /></a></li>
                                <li><a href="{{ url('/pages/ssb-interview-instructions') }}">SSB Interview Instructions <x-new-badge :until="$pageNew('ssb-interview-instructions')" /></a></li>
                                <li><a href="{{ url('/pages/ssb-5-days-video') }}">SSB Videos <x-new-badge :until="$pageNew('ssb-5-days-video')" /></a></li>
                            </ul>
                        </div>
                        <div class="mega-col">
                            <div class="mega-title">For Ex-Service Officers</div>
                            <ul>
                                <li><a href="{{ url('/pages/officer-ex-service') }}">Ex-Service Officers <x-new-badge :until="$pageNew('officer-ex-service')" /></a></li>
                            </ul>
                        </div>
                    </div>
                </li>

                {{-- 5. SMS ALERT (dropdown) --}}
                <li class="has-dropdown">
                    <button type="button" class="nav-trigger" aria-expanded="false" aria-haspopup="true">
                        SMS Alerts <span class="caret" aria-hidden="true">▾</span>
                    </button>
                    <ul class="dropdown" role="menu">
                        <li class="dropdown-group">For Further Notification / Results</li>
                        <li><a href="{{ route('alerts.gd') }}">For GD / JCO</a></li>
                        <li><a href="{{ route('alerts.officer') }}">For Officer Entry</a></li>
                        <li class="dropdown-sep" aria-hidden="true"></li>
                        <li><a href="{{ route('result.form') }}">Result Notification Registration</a></li>
                    </ul>
                </li>

                {{-- 6. WHAT'S NEW (direct link) --}}
                <li>
                    <a href="{{ route('downloads.index') }}">
                        What's New
                        @if ($downloadsHasNew)
                            <span class="nav-new" aria-label="New items available"><i>N</i><i>E</i><i>W</i></span>
                        @endif
                    </a>
                </li>

                {{-- 7. STUDY MATERIAL (direct link) --}}
                <li><a href="{{ route('study.login') }}">Study Material</a></li>
            </ul>
        </nav>

        <div class="tools">
            <button type="button" class="menu" aria-controls="mainnav" aria-expanded="false" aria-label="Open navigation">
                <span class="menu-bars" aria-hidden="true"><i></i><i></i><i></i></span>
            </button>
        </div>
    </div>
    <nav class="mobile-quick" aria-label="Quick links">
        <a href="{{ url('/pages/officer-civilian-candidates') }}">Join As An Officer</a>
        <a href="{{ route('alerts.officer') }}">SMS Alerts</a>
        <a href="{{ route('downloads.index') }}">What's New @if ($downloadsHasNew)<span class="nav-new" aria-label="New items available"><i>N</i><i>E</i><i>W</i></span>@endif</a>
    </nav>
</header>
