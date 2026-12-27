@extends('layouts.public', ['nav' => 'bookshop'])

@section('content')
    {{-- Write a review: one clean card, only the heading as text. --}}
    <section class="rv-page">
        <div class="rv-shell">
            <header class="rv-head">
                <a class="rv-cover" href="{{ route('books.show', $book->slug) }}" aria-label="Back to {{ $book->title }}">
                    @if ($book->cover_path)
                        <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($book->cover_path) }}" alt="{{ $book->title }} cover">
                    @else
                        <span class="rv-jacket" aria-hidden="true"><b>TAC</b></span>
                    @endif
                </a>
                <h1>Write a review</h1>
            </header>

            <div class="review-formwrap">
                @if ($errors->any())
                    <div class="checkout-alert" role="alert">
                        <ul>@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
                    </div>
                @endif

                <form class="rv-card" method="post" action="{{ route('reviews.submit', $book->slug) }}">
                    @csrf

                    <label class="review-field">
                        <span class="review-label">Your name</span>
                        <input required type="text" name="author_name" value="{{ old('author_name') }}" maxlength="120" autocomplete="name" >
                    </label>

                    @php
                        $oldState = old('state');
                        $oldDistrict = old('district');
                        $oldCity = old('city');
                        $districtOptions = \App\Support\IndiaLocations::districts($oldState);
                        $cityOptions = \App\Support\IndiaLocations::cities($oldState, $oldDistrict);
                        $other = \App\Support\IndiaLocations::OTHER;
                    @endphp
                    <div class="review-place" data-place data-src="{{ route('data.india-locations') }}">
                        <label class="review-field">
                            <span class="review-label">State</span>
                            <select required name="state" data-place-state autocomplete="address-level1">
                                <option value="" disabled {{ $oldState ? '' : 'selected' }}>Choose state</option>
                                @foreach ($states as $st)
                                    <option value="{{ $st }}" @selected($oldState === $st)>{{ $st }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label class="review-field">
                            <span class="review-label">District</span>
                            <select required name="district" data-place-district {{ $districtOptions ? '' : 'disabled' }}>
                                <option value="" disabled {{ $oldDistrict ? '' : 'selected' }}>{{ $districtOptions ? 'Choose district' : 'Choose state first' }}</option>
                                @foreach ($districtOptions as $d)
                                    <option value="{{ $d }}" @selected($oldDistrict === $d)>{{ $d }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label class="review-field">
                            <span class="review-label">City / Town</span>
                            <select required name="city" data-place-city {{ $cityOptions ? '' : 'disabled' }}>
                                <option value="" disabled {{ $oldCity ? '' : 'selected' }}>{{ $cityOptions ? 'Choose city / town' : 'Choose district first' }}</option>
                                @foreach ($cityOptions as $c)
                                    <option value="{{ $c }}" @selected($oldCity === $c)>{{ $c }}</option>
                                @endforeach
                                @if ($cityOptions)
                                    <option value="{{ $other }}" @selected($oldCity === $other)>Other (type it)</option>
                                @endif
                            </select>
                        </label>
                    </div>
                    <label class="review-field" data-place-other-wrap {{ $oldCity === $other ? '' : 'hidden' }}>
                        <span class="review-label">Type your city / town</span>
                        <input type="text" name="city_other" data-place-other value="{{ old('city_other') }}" maxlength="80" placeholder="e.g. Hansi" {{ $oldCity === $other ? 'required' : '' }}>
                    </label>
                    <script>
                    (function () {
                      var box = document.querySelector('[data-place]');
                      if (!box) return;
                      var st = box.querySelector('[data-place-state]'),
                          di = box.querySelector('[data-place-district]'),
                          ci = box.querySelector('[data-place-city]'),
                          wrap = document.querySelector('[data-place-other-wrap]'),
                          other = document.querySelector('[data-place-other]'),
                          OTHER = @json($other), data = null;
                      function fill(sel, items, placeholder, withOther) {
                        sel.innerHTML = '';
                        var first = new Option(items.length ? placeholder : (sel === di ? 'Choose state first' : 'Choose district first'), '');
                        first.disabled = true; first.selected = true; sel.add(first);
                        items.forEach(function (v) { sel.add(new Option(v, v)); });
                        if (withOther && items.length) sel.add(new Option("Other (type it)", OTHER));
                        sel.disabled = !items.length;
                      }
                      function toggleOther() {
                        var on = ci.value === OTHER;
                        wrap.hidden = !on; other.required = on;
                        if (on) other.focus();
                      }
                      function load(cb) {
                        if (data) return cb();
                        fetch(box.dataset.src, { credentials: 'same-origin' })
                          .then(function (r) { return r.json(); })
                          .then(function (j) { data = j; cb(); })
                          .catch(function () {});
                      }
                      st.addEventListener('change', function () {
                        load(function () {
                          fill(di, Object.keys(data[st.value] || {}), 'Choose district', false);
                          fill(ci, [], '', true); toggleOther();
                        });
                      });
                      di.addEventListener('change', function () {
                        load(function () {
                          fill(ci, (data[st.value] || {})[di.value] || [], 'Choose city / town', true); toggleOther();
                        });
                      });
                      ci.addEventListener('change', toggleOther);
                      load(function () {});
                    })();
                    </script>

                    <label class="review-field">
                        <span class="review-label">Your review</span>
                        <textarea required name="body" rows="7" minlength="20" maxlength="2000" placeholder="Take a moment to share your experience by writing an honest review / feedback about this edition of Territorial Army Examination book. Your valuable review will be useful for other aspirants. It will be sincerely appreciated.">{{ old('body') }}</textarea>
                    </label>

                    {{-- Honeypot: real browsers leave this empty. --}}
                    <label class="hp-field" aria-hidden="true" tabindex="-1">
                        <span>Website</span>
                        <input type="text" name="website" value="" autocomplete="off" tabindex="-1">
                    </label>

                    @if ($challenge)
                        <label class="review-field review-challenge">
                            <span class="review-label">{{ $challenge['question'] }}</span>
                            <input required type="number" name="challenge_answer" min="0" max="99" inputmode="numeric" placeholder="?">
                        </label>
                    @endif

                    @if ($recaptchaSiteKey)
                        @if ($recaptchaVersion === 'v3')
                            <input type="hidden" name="g-recaptcha-response" id="g-recaptcha-response">
                            <script src="https://www.google.com/recaptcha/api.js?render={{ $recaptchaSiteKey }}" async defer></script>
                            <script>
                                document.addEventListener('submit', function (e) {
                                    if (e.target.matches('form[action*="/review"]')) {
                                        e.preventDefault();
                                        grecaptcha.ready(function () {
                                            grecaptcha.execute('{{ $recaptchaSiteKey }}', { action: 'review' }).then(function (token) {
                                                document.getElementById('g-recaptcha-response').value = token;
                                                e.target.submit();
                                            });
                                        });
                                    }
                                });
                            </script>
                        @else
                            <div class="g-recaptcha" data-sitekey="{{ $recaptchaSiteKey }}" style="margin:6px 0"></div>
                            <script src="https://www.google.com/recaptcha/api.js" async defer></script>
                        @endif
                    @endif

                    <button type="submit" class="btn review-submit">
                        <svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M5 13l4 4L19 7"/>
                        </svg>
                        Submit review
                    </button>
                    {{-- Required credit for the town list (CC BY 4.0). --}}
                    <small class="rv-credit">Town list © GeoNames (CC BY 4.0), India Post</small>
                </form>
            </div>
        </div>
    </section>
@endsection
