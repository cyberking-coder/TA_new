@extends('layouts.public', ['title' => $title, 'description' => $description ?? $heading])

@section('content')
<section class="interior" style="display:block; max-width:720px; margin-inline:auto;">
    <div class="intro-panel">
        <a href="{{ $backUrl }}" class="back">&larr; back</a>
        <p class="eyebrow" style="color:#b58b3a; letter-spacing:.18em; margin-top:18px;">{{ $eyebrow }}</p>
        <h1 style="font:400 clamp(36px,4vw,56px)/1.05 var(--serif); margin:12px 0 18px;">{{ $heading }}</h1>
        <p class="lede" style="font-size:18px;">{{ $lede }}</p>

        <dl style="border-top:1px solid #9eaa9a; padding-top:20px; margin-top:28px; display:grid; grid-template-columns:140px 1fr; gap:14px 20px; font-size:15px;">
            @foreach ($details as $label => $value)
                <dt style="color:#4a5551; font-weight:600;">{{ $label }}</dt>
                <dd style="margin:0;">{{ $value }}</dd>
            @endforeach
        </dl>

        @if (!empty($note))
            <p style="background:#eaece0; border-left:3px solid #66775d; padding:14px 18px; margin-top:28px; font-size:14px; color:#3a4a3f;">
                {{ $note }}
            </p>
        @endif

        <p style="margin-top:28px;">
            <a href="{{ $primaryUrl }}" class="button" style="background:#173d32; color:#fff; padding:12px 22px; text-decoration:none; border-radius:4px; display:inline-block;">{{ $primaryLabel }}</a>
            @if (!empty($secondaryUrl))
                <a href="{{ $secondaryUrl }}" style="margin-left:18px; font-size:14px;">{{ $secondaryLabel }}</a>
            @endif
        </p>
    </div>
</section>
@endsection
