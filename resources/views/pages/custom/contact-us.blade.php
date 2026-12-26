@extends('layouts.public', [
    'title'       => 'Contact Us · Territorial Army Field Guide',
    'description' => 'Reach the right Territorial Army Group Headquarters for recruitment, eligibility, examinations, SSB interviews or service-related queries.',
])

@php
    $cp = \App\Support\ContactPage::get();
    $commands = $cp['commands'];
@endphp

@section('content')
    <div class="pagehead">
        <div class="frame">
            <div class="crumb"><a href="{{ route('home') }}">Home</a> / Contact Us</div>
            <h1>Contact Us</h1>
            <p>Reach the right Territorial Army Group Headquarters for recruitment, eligibility, examinations, SSB interviews or service-related queries.</p>
        </div>
    </div>

    <section class="frame contact-page">
        <div class="contact-head">
            <p class="eyebrow">COMMAND DIRECTORY</p>
            <h2>TA Group Headquarters</h2>
            <p>For recruitment, eligibility, applications, examinations, SSB interviews and service-related queries, contact the concerned command.</p>

            <div class="contact-tabs" role="tablist" aria-label="Pick a topic to see what to ask">
                <button type="button" role="tab" id="contact-tab-recruit"
                        aria-selected="true" aria-controls="contact-topic-panel"
                        tabindex="0" data-topic="recruit">Recruitment &amp; eligibility</button>
                <button type="button" role="tab" id="contact-tab-exams"
                        aria-selected="false" aria-controls="contact-topic-panel"
                        tabindex="-1" data-topic="exams">Exams &amp; interviews</button>
                <button type="button" role="tab" id="contact-tab-service"
                        aria-selected="false" aria-controls="contact-topic-panel"
                        tabindex="-1" data-topic="service">Joining &amp; service</button>
            </div>

            <div id="contact-topic-panel" class="contact-topic-panel"
                 role="tabpanel" aria-labelledby="contact-tab-recruit"
                 data-topic-recruit="{{ $cp['topic_recruit'] }}"
                 data-topic-exams="{{ $cp['topic_exams'] }}"
                 data-topic-service="{{ $cp['topic_service'] }}">
                {{ $cp['topic_recruit'] }}
            </div>
        </div>

        <div class="contact-grid">
            @foreach ($commands as $c)
                <article class="contact-card">
                    <header class="contact-card-head">
                        <strong>{{ $c['name'] }}</strong>
                        <span class="contact-card-arrow" aria-hidden="true">→</span>
                    </header>
                    <p class="contact-card-city">
                        <svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 22s-7-6.2-7-12a7 7 0 1 1 14 0c0 5.8-7 12-7 12Z"/><circle cx="12" cy="10" r="2.5"/></svg>
                        {{ strtoupper($c['city']) }}
                    </p>
                    @if (filled($c['address'] ?? ''))<p class="contact-card-address">{{ $c['address'] }}</p>@endif
                    <ul class="contact-card-phones">
                        @foreach (($c['phones'] ?? []) as $phone)
                            <li>
                                <svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1.9.3 1.8.6 2.6a2 2 0 0 1-.4 2.1L8 9.6a16 16 0 0 0 6 6l1.2-1.2a2 2 0 0 1 2.1-.5c.8.3 1.7.5 2.6.6A2 2 0 0 1 22 16.9Z"/></svg>
                                <a href="tel:{{ preg_replace('/[^0-9+]/','', $phone) }}">{{ $phone }}</a>
                            </li>
                        @endforeach
                        @if (filled($c['email'] ?? ''))
                            <li>
                                <svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/></svg>
                                <a href="mailto:{{ $c['email'] }}">{{ $c['email'] }}</a>
                            </li>
                        @endif
                    </ul>
                </article>
            @endforeach
        </div>

        <aside class="contact-aside">
            <h3>{{ $cp['support_heading'] }}</h3>
            <p>{{ $cp['support_text'] }}</p>
            <ul class="contact-aside-links">
                @if (filled($cp['support_email']))
                <li>
                    <svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/></svg>
                    <a href="mailto:{{ $cp['support_email'] }}">{{ $cp['support_email'] }}</a>
                </li>
                @endif
                @if (filled($cp['support_whatsapp']))
                @php $wa = preg_replace('/\D/', '', $cp['support_whatsapp']); $wa = strlen($wa) === 10 ? '91'.$wa : $wa; @endphp
                <li>
                    <svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 20.5 4.6 15A8 8 0 1 1 9 19.4L3 20.5Z"/></svg>
                    <a href="https://wa.me/{{ $wa }}" target="_blank" rel="noopener">WhatsApp {{ $cp['support_whatsapp'] }}</a>
                </li>
                @endif
            </ul>
        </aside>
    </section>
@endsection
