@extends('layouts.public', ['nav' => 'bookshop'])

@section('content')
    <section class="wrap">
        <div class="outcome-card" style="max-width:620px">
            <div class="outcome-icon">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M20 6 9 17l-5-5"/>
                </svg>
            </div>
            <h1>Thanks for writing</h1>
            <p>Your review is in the moderation queue. Staff usually approve within a day — once it's live you'll see it on the book page with your name and star rating.</p>
            <a href="{{ route('books.show', $book->slug) }}" class="btn">Back to {{ \Illuminate\Support\Str::limit($book->title, 32) }}</a>
            <div class="outcome-help">
                Want to tell someone about the book? Share
                <a href="{{ route('books.show', $book->slug) }}">this link</a>
                with them.
            </div>
        </div>
    </section>
@endsection
