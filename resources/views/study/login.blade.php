@extends('layouts.public', ['nav' => 'study'])

@section('content')
    <div class="pagehead">
        <div class="wrap">
            <div class="crumb"><a href="{{ route('home') }}">Home</a> / Study access</div>
            <h1>Study access</h1>
            <p>Signed-in library for people who have bought one of our exam-preparation books. Use the order reference printed on your receipt (e.g. <code>TA-ABCD1234</code>). If you've never set a password, use the <em>Register your book</em> box on the right to create one.</p>
        </div>
    </div>

    <section class="wrap">
        @if (session('status'))
            <div class="reading" role="status" style="border-left:4px solid #2a6b2a;margin-bottom:24px;max-width:860px">
                {{ session('status') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="reading" role="alert" style="border-left:4px solid #b32020;margin-bottom:24px;max-width:860px">
                <ul>@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
            </div>
        @endif

        <div class="study-grid">
            {{-- SIGN IN --}}
            <form class="formbox" method="post" action="{{ route('study.authenticate') }}">
                @csrf
                <div class="kicker"><i></i>EXISTING BUYER</div>
                <h2>Sign in</h2>
                <p class="fine">Use your order reference and the password you set after your purchase.</p>
                <label><span>Order reference</span>
                    <input required type="text" name="order_ref" value="{{ old('order_ref') }}" maxlength="64" placeholder="TA-ABCD1234">
                </label>
                <label><span>Password</span>
                    <input required type="password" name="password" maxlength="72" autocomplete="current-password">
                </label>
                <button type="submit" class="btn">Sign in</button>
                <p class="fine" style="margin-top:14px">
                    Forgot your password?
                    <a href="{{ route('study.forgot') }}">Email me a reset link</a>.
                </p>
            </form>

            {{-- REGISTER / FIRST-TIME SETUP --}}
            <form class="formbox" method="post" action="{{ route('study.forgot.submit') }}">
                @csrf
                <div class="kicker"><i></i>FIRST TIME HERE</div>
                <h2>Register your book</h2>
                <p class="fine">
                    Bought a book and want to set a password? Enter your <strong>order reference</strong>
                    and the <strong>email address you used at checkout</strong>. We'll email you a secure
                    link to choose your password — the link lasts 48 hours.
                </p>
                <label><span>Order reference / book number</span>
                    <input required type="text" name="order_ref" value="{{ old('order_ref') }}" maxlength="64" placeholder="TA-ABCD1234" autocomplete="off">
                </label>
                <label><span>Email used at purchase</span>
                    <input required type="email" name="email" value="{{ old('email') }}" autocomplete="email" inputmode="email">
                </label>
                <button type="submit" class="btn">
                    <svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M4 7h16v12H4zM4 7l8 6 8-6"/>
                    </svg>
                    Send me a setup link
                </button>
                <p class="fine" style="margin-top:14px">
                    Can't find your order reference? It's on the receipt email we sent after purchase, and on the printed delivery slip. Still stuck?
                    <a href="{{ url('/pages/contact-us') }}">Contact us</a>.
                </p>
            </form>
        </div>
    </section>
@endsection
