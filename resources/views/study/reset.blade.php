@extends('layouts.public', ['nav' => 'study'])

@section('content')
    <div class="pagehead">
        <div class="wrap">
            <div class="crumb">
                <a href="{{ route('home') }}">Home</a> /
                <a href="{{ route('study.login') }}">Study access</a> /
                <span aria-current="page">Set your password</span>
            </div>
            <h1>Set your password</h1>
            <p>Choose a password of at least 8 characters. Once saved you'll be signed in and taken straight to your study library.</p>
        </div>
    </div>

    <section class="wrap">
        @if ($errors->any())
            <div class="checkout-alert" role="alert" style="max-width:580px;margin-top:24px">
                <strong>Please fix the following:</strong>
                <ul>@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
            </div>
        @endif

        <form class="formbox" method="post" action="{{ url('/study/reset/'.$token) }}" style="max-width:520px;margin-top:24px">
            @csrf
            <div class="kicker"><i></i>ACCOUNT SETUP</div>
            <h2>Choose a password</h2>
            <label>
                <span>New password (minimum 8 characters)</span>
                <input required type="password" name="password" minlength="8" maxlength="72" autocomplete="new-password">
            </label>
            <label>
                <span>Confirm password</span>
                <input required type="password" name="password_confirmation" minlength="8" maxlength="72" autocomplete="new-password">
            </label>
            <button type="submit" class="btn">Save password &amp; sign in</button>
            <p class="fine" style="margin-top:14px">
                This link works once. If you leave without setting a password, you can request a fresh link from the
                <a href="{{ route('study.login') }}">study login page</a>.
            </p>
        </form>
    </section>
@endsection
