@extends('layouts.public', ['nav' => 'bookshop'])

@section('content')
    <section class="review-page">
        <div class="wrap review-grid">

            <aside class="review-side">
                <div class="crumb" style="color:rgba(246,239,220,.75);margin-bottom:12px">
                    <a href="{{ route('home') }}" style="color:rgba(246,239,220,.9)">Home</a> /
                    <a href="{{ route('books.show', $book->slug) }}" style="color:rgba(246,239,220,.9)">{{ \Illuminate\Support\Str::limit($book->title, 30) }}</a>
                </div>
                <p class="review-eyebrow">Share your experience</p>
                <h1 class="review-h1">Write a review</h1>
                <p class="review-lede">
                    Your words help the next candidate pick the right book. Staff moderate every submission before it appears on the book page, so take your time.
                </p>

                <ul class="review-tips">
                    <li>
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2 4 6v6c0 5 4 9 8 10 4-1 8-5 8-10V6z"/><path d="m9 12 2 2 4-4"/></svg>
                        <div><strong>Moderated</strong><span>Approved reviews usually appear within a day.</span></div>
                    </li>
                    <li>
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20s-7-4.35-7-11a4 4 0 0 1 7-2.65A4 4 0 0 1 19 9c0 6.65-7 11-7 11z"/></svg>
                        <div><strong>Honest</strong><span>Say what worked and what didn't. The more specific, the more useful.</span></div>
                    </li>
                    <li>
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M8 15c1.3 1 2.5 1.5 4 1.5s2.7-.5 4-1.5"/><circle cx="9" cy="10" r=".8" fill="currentColor"/><circle cx="15" cy="10" r=".8" fill="currentColor"/></svg>
                        <div><strong>Private</strong><span>We never publish your email or phone number.</span></div>
                    </li>
                </ul>

                <div class="review-bookmini">
                    @if ($book->cover_path)
                        <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($book->cover_path) }}" alt="{{ $book->title }} cover">
                    @else
                        <span class="review-bookmini-jacket" aria-hidden="true"><b>TAC</b></span>
                    @endif
                    <div>
                        <small>You're reviewing</small>
                        <strong>{{ $book->title }}</strong>
                        <a href="{{ route('books.show', $book->slug) }}">← Back to the book</a>
                    </div>
                </div>
            </aside>

            <div class="review-formwrap">
                @if ($errors->any())
                    <div class="checkout-alert" role="alert">
                        <strong>Please fix the following:</strong>
                        <ul>@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
                    </div>
                @endif

                <form class="review-card" method="post" action="{{ route('reviews.submit', $book->slug) }}">
                    @csrf

                    <label class="review-field">
                        <span class="review-label">Your name</span>
                        <input required type="text" name="author_name" value="{{ old('author_name') }}" maxlength="120" autocomplete="name" placeholder="How to credit the review">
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
                    <p class="review-help" style="margin-top:-10px">Shown with your review, e.g. "Pune, Maharashtra". <small style="opacity:.7">Town list: GeoNames (CC BY 4.0), India Post.</small></p>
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

                    <fieldset class="review-rating">
                        <legend class="review-label">Rating</legend>
                        <div class="rating-stars" role="radiogroup" aria-label="Rating out of five">
                            {{-- Highest first in the markup; CSS row-reverse shows 1 → 5 left to right so the ~ selector can light the lower stars. --}}
                            @for ($i = 5; $i >= 1; $i--)
                                <label class="rating-star">
                                    <input type="radio" name="rating" value="{{ $i }}" {{ (int) old('rating', 5) === $i ? 'checked' : '' }}>
                                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14l-5-4.87 6.91-1.01z"/></svg>
                                    <span class="sr-only">{{ $i }} star{{ $i > 1 ? 's' : '' }}</span>
                                </label>
                            @endfor
                        </div>
                        <p class="review-help">Tap a star to choose. Five is highest.</p>
                    </fieldset>

                    <label class="review-field">
                        <span class="review-label">Your review</span>
                        <textarea required name="body" rows="7" minlength="20" maxlength="2000" placeholder="Take a moment to share your experience by writing an honest review / feedback about this edition of Territorial Army Examination book. Your valuable review will be useful for other aspirants. It will be sincerely appreciated.">{{ old('body') }}</textarea>
                        <p class="review-help">20 characters minimum · 2000 maximum</p>
                    </label>

                    {{-- Honeypot: real browsers leave this empty. --}}
                    <label class="hp-field" aria-hidden="true" tabindex="-1">
                        <span>Website</span>
                        <input type="text" name="website" value="" autocomplete="off" tabindex="-1">
                    </label>

                    @if ($challenge)
                        <label class="review-field review-challenge">
                            <span class="review-label">Quick human check</span>
                            <input required type="number" name="challenge_answer" min="0" max="99" inputmode="numeric" placeholder="?">
                            <p class="review-help">{{ $challenge['question'] }}</p>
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
                        Submit review for moderation
                    </button>
                    <p class="review-fine">
                        By submitting you confirm the review is your own words. We do not publish email addresses or phone numbers inside reviews.
                    </p>
                </form>
            </div>
        </div>
    </section>
@endsection
