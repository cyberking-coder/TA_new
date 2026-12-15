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
@endphp
<header>
    <div class="frame mast">
        <a class="brand brand-wordmark" href="{{ route('home') }}" aria-label="Territorial Army — सावधानी व शूरता">
            <span class="brand-name">TERRITORIAL ARMY</span>
            <span class="brand-motto" lang="hi">सावधानी व शूरता</span>
        </a>

        <nav id="mainnav" aria-label="Main">
            <ul class="nav-root">
                {{-- 1. HOME --}}
                <li><a href="{{ route('home') }}"{!! $cur('home') !!}>Home</a></li>

                {{-- 2. ABOUT THE TA (mega-menu: TA Units · Life in Army · TA Command Contacts) --}}
                <li class="has-dropdown has-mega">
                    <button type="button" class="nav-trigger" aria-expanded="false" aria-haspopup="true">
                        About the TA <span class="caret" aria-hidden="true">▾</span>
                    </button>
                    <div class="dropdown mega" role="menu">
                        <div class="mega-col">
                            <div class="mega-title">About TA</div>
                            <ul>
                                <li><a href="{{ url('/pages/history-and-introduction') }}">History &amp; Introduction</a></li>
                                <li><a href="{{ url('/pages/ecological-ta') }}">Ecological TA</a></li>
                                <li><a href="{{ url('/pages/departmental-ta') }}">Departmental TA</a></li>
                            </ul>
                        </div>
                        <div class="mega-col">
                            <div class="mega-title">Life in the Army</div>
                            <ul>
                                <li><a href="{{ url('/pages/what-army-offers-you') }}">What the Army offers you</a></li>
                                <li><a href="{{ url('/pages/service-benefits') }}">Service benefits</a></li>
                                <li><a href="{{ url('/pages/rules-and-regulations') }}">Rules &amp; regulations</a></li>
                                <li><a href="{{ url('/pages/ta-policies') }}">TA policies</a></li>
                            </ul>
                        </div>
                        <div class="mega-col">
                            <div class="mega-title">TA Command Contacts</div>
                            <ul>
                                <li><a href="{{ url('/pages/ta-command-contacts') }}"{!! $cur('contacts') !!}>TA command contacts</a></li>
                            </ul>
                        </div>
                    </div>
                </li>

                {{-- 3. TA GD/JCO ENTRY (direct link) --}}
                <li><a href="{{ url('/pages/join-as-jawan') }}">TA GD / JCO Entry</a></li>

                {{-- 4. JOIN AS AN OFFICER (mega-menu: Civilian · SSB · Ex-Service) --}}
                <li class="has-dropdown has-mega">
                    <button type="button" class="nav-trigger" aria-expanded="false" aria-haspopup="true">
                        Join as an Officer <span class="caret" aria-hidden="true">▾</span>
                    </button>
                    <div class="dropdown mega mega-3" role="menu">
                        <div class="mega-col">
                            <div class="mega-title">For Civilian Candidates</div>
                            <ul>
                                <li><a href="{{ url('/pages/officer-syllabus') }}">Syllabus &amp; exam pattern</a></li>
                                <li><a href="{{ route('prep.previous') }}">Previous solved papers</a></li>
                                <li><a href="{{ route('prep.practice') }}">Practice papers</a></li>
                                <li><a href="{{ route('study.login') }}">Study material</a></li>
                                <li><a href="{{ url('/pages/medical-examination') }}">Medical examination</a></li>
                                <li><a href="{{ url('/pages/officer-training') }}">Training</a></li>
                            </ul>
                        </div>
                        <div class="mega-col">
                            <div class="mega-title">Service Selection Board (SSB)</div>
                            <ul>
                                <li><a href="{{ url('/pages/ssb-selection-center-information') }}">SSB centres</a></li>
                                <li><a href="{{ url('/pages/ssb-interview-instructions') }}">SSB interview instructions</a></li>
                                <li><a href="{{ url('/pages/ssb-5-days-video') }}">SSB videos</a></li>
                            </ul>
                        </div>
                        <div class="mega-col">
                            <div class="mega-title">For Ex-Service Officers</div>
                            <ul>
                                <li><a href="{{ url('/pages/officer-ex-service') }}">Ex-service officers</a></li>
                            </ul>
                        </div>
                    </div>
                </li>

                {{-- 5. SMS ALERT (dropdown) --}}
                <li class="has-dropdown">
                    <button type="button" class="nav-trigger" aria-expanded="false" aria-haspopup="true">
                        SMS alerts <span class="caret" aria-hidden="true">▾</span>
                    </button>
                    <ul class="dropdown" role="menu">
                        <li class="dropdown-group">For further notification / results</li>
                        <li><a href="{{ route('alerts.gd') }}">For GD / JCO</a></li>
                        <li><a href="{{ route('alerts.officer') }}">For Officer entry</a></li>
                        <li class="dropdown-sep" aria-hidden="true"></li>
                        <li><a href="{{ route('result.form') }}">Result notification registration</a></li>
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
                <li><a href="{{ route('study.login') }}">Study material</a></li>
            </ul>
        </nav>

        <div class="tools">
            <a class="login" href="{{ route('study.login') }}">Study login <span aria-hidden="true">→</span></a>
            <button type="button" class="menu" aria-controls="mainnav" aria-expanded="false" aria-label="Open navigation">
                <span class="menu-bars" aria-hidden="true"><i></i><i></i><i></i></span>
            </button>
        </div>
    </div>
</header>
