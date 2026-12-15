@extends('layouts.public', [
    'title'       => 'History & Introduction | Territorial Army',
    'description' => 'The genesis, raising and evolution of the Territorial Army — from the Volunteer Force of 1857 to the present day.',
])

@section('content')
    <div class="pagehead">
        <div class="frame">
            <div class="crumb"><a href="{{ route('home') }}">Home</a> / About the TA / History &amp; Introduction</div>
            <h1>History &amp; Introduction</h1>
            <p>A second line of defence to the Regular Army — raised from citizens with civilian lives, serving the Indian Army when the nation calls.</p>
        </div>
    </div>

    @include('partials.history')
@endsection
