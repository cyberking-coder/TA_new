@extends('layouts.public', ['nav' => 'study'])

@section('content')
    <section class="wrap">
        <div class="outcome-card @if(($tone ?? 'ok') === 'error') is-error @endif">
            <div class="outcome-icon">
                @if (($tone ?? 'ok') === 'error')
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="12" cy="12" r="10"/><path d="M12 7v6"/><circle cx="12" cy="16.5" r=".9" fill="currentColor"/>
                    </svg>
                @elseif (($tone ?? 'ok') === 'inbox')
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M3 7h18v12H3z"/><path d="m3 7 9 7 9-7"/>
                    </svg>
                @else
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M20 6 9 17l-5-5"/>
                    </svg>
                @endif
            </div>
            <h1>{{ $heading }}</h1>
            <p>{{ $blurb }}</p>
            <a href="{{ $cta['url'] ?? route('study.login') }}" class="btn">{{ $cta['label'] ?? 'Go to study login' }}</a>
            @if (!empty($help))
                <div class="outcome-help">{!! $help !!}</div>
            @endif
        </div>
    </section>
@endsection
