@extends('layouts.public', ['nav' => 'bookshop'])

@php
    $v = fn ($k, $d = '') => old($k, $prefill[$k] ?? $d);
    $unit = intdiv($price->unitPricePaise, 100);
    $ship = intdiv($price->shippingPaise, 100);
@endphp

@section('content')
    <div class="co-head"><h1>Order your book</h1></div>

    <section class="co-wrap">
        @if ($errors->any())
            <div class="co-alert co-alert--err" role="alert">
                <strong>Please correct the following:</strong>
                <ul>@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
            </div>
        @endif

        <form method="post" action="{{ route('checkout.submit', $book->slug) }}" class="co-form" id="co-form" data-unit="{{ $unit }}" data-ship="{{ $ship }}">
            @csrf
            <div class="co-grid">
                <label class="co-field"><span>Full name</span>
                    <input required type="text" name="buyer_name" value="{{ $v('buyer_name') }}" maxlength="120" autocomplete="name" placeholder="Full name"></label>
                <label class="co-field"><span>Primary Mobile</span>
                    <span class="co-tel"><b>+91</b><input required type="tel" name="buyer_mobile" value="{{ $v('buyer_mobile') }}" maxlength="10" pattern="\d{10}" inputmode="numeric" autocomplete="tel-national" placeholder="10 digits only"></span></label>
                <label class="co-field"><span>Alternate mobile</span>
                    <span class="co-tel"><b>+91</b><input type="tel" name="alt_mobile" value="{{ $v('alt_mobile') }}" maxlength="10" pattern="\d{10}" inputmode="numeric" placeholder="10 digits only"></span></label>
                <label class="co-field"><span>Email address</span>
                    <input required type="email" name="buyer_email" value="{{ $v('buyer_email') }}" maxlength="191" autocomplete="email" inputmode="email" placeholder="Email address"></label>

                <label class="co-field co-span-4"><span>Delivery address</span>
                    <textarea required name="address" rows="2" maxlength="400" autocomplete="street-address" placeholder="Address (Provide your complete address for hassle free delivery through {{ $deliveryMode }})">{{ $v('address') }}</textarea></label>

                <label class="co-field"><span>City</span>
                    <input required type="text" name="ship_city" value="{{ $v('ship_city') }}" maxlength="80" autocomplete="address-level2" placeholder="City"></label>
                <label class="co-field"><span>State</span>
                    <select required name="ship_state" autocomplete="address-level1">
                        <option value="" {{ $v('ship_state') ? '' : 'selected' }} disabled>Select state</option>
                        @foreach ($states as $st)
                            <option value="{{ $st }}" @selected($v('ship_state') === $st)>{{ $st }}</option>
                        @endforeach
                    </select></label>
                <label class="co-field"><span>Pincode</span>
                    <input required type="text" name="ship_pincode" value="{{ $v('ship_pincode') }}" maxlength="6" pattern="\d{6}" inputmode="numeric" autocomplete="postal-code" placeholder="6 digits only"></label>
                <label class="co-field"><span>Book Name</span>
                    <input type="text" value="{{ $book->title }}{{ $edition->edition_name ? ' ('.$edition->edition_name.')' : '' }}" readonly tabindex="-1"></label>

                <label class="co-field"><span>Select Quantity</span>
                    <select name="quantity" id="co-qty">
                        @for ($q = 1; $q <= 10; $q++)
                            <option value="{{ $q }}" @selected((int) $v('quantity', 1) === $q)>{{ $q }}</option>
                        @endfor
                    </select></label>
                <label class="co-field"><span>Price</span>
                    <input type="text" value="{{ $unit }}" readonly tabindex="-1"></label>
                <label class="co-field"><span>Shipping charges (Value is in INR)</span>
                    <input type="text" value="{{ $ship }}" readonly tabindex="-1"></label>
                <label class="co-field"><span>Mode of delivery</span>
                    <input type="text" value="{{ $deliveryMode }}" readonly tabindex="-1"></label>

                <label class="co-field"><span>Discount (Value is in %)</span>
                    <input type="text" value="0" readonly tabindex="-1"></label>
                <label class="co-field"><span>Final cost</span>
                    <input type="text" id="co-total" value="{{ $unit * max(1, (int) $v('quantity', 1)) + $ship }}" readonly tabindex="-1"></label>
            </div>

            <div class="co-actions">
                <p class="co-fine">By submitting you agree to our <a href="{{ url('/pages/terms') }}">Terms</a>, <a href="{{ url('/pages/privacy') }}">Privacy policy</a> and <a href="{{ url('/pages/refund-cancellation') }}">Refund policy</a>.</p>
                <button type="submit" class="co-btn">Submit</button>
            </div>
        </form>
    </section>

    <script>
    (function () {
        var f = document.getElementById('co-form'), q = document.getElementById('co-qty'), t = document.getElementById('co-total');
        var unit = +f.dataset.unit, ship = +f.dataset.ship;
        q.addEventListener('change', function () { t.value = unit * (+q.value) + ship; });
        // Mobile and pincode boxes: digits only.
        f.querySelectorAll('input[inputmode=numeric]').forEach(function (i) {
            i.addEventListener('input', function () { var c = i.value.replace(/\D/g, ''); if (c !== i.value) i.value = c; });
        });
    })();
    </script>
@endsection
