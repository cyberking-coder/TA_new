@php
    $footerColumns = \App\Support\FooterLinks::columns();
    $footerCopyright = \App\Models\AppSetting::get('footer_copyright', \App\Support\FooterLinks::DEFAULT_COPYRIGHT);
    $footerNote = \App\Models\AppSetting::get('footer_note', \App\Support\FooterLinks::DEFAULT_NOTE);
@endphp
<footer class="site-footer">
    <div class="frame footer-grid">
        @foreach ($footerColumns as $col)
            <nav class="footer-col" aria-label="{{ $col['heading'] ?? 'Links' }}">
                @if (!empty($col['heading']))
                    <h3>{{ $col['heading'] }}</h3>
                @endif
                @foreach (($col['links'] ?? []) as $link)
                    @php $href = \App\Support\FooterLinks::href($link['url'] ?? null); @endphp
                    @if ($href && !empty($link['label']))
                        <a href="{{ $href }}"@if (\App\Support\FooterLinks::isExternal($href)) target="_blank" rel="noopener noreferrer"@endif>{{ $link['label'] }}</a>
                    @endif
                @endforeach
            </nav>
        @endforeach
    </div>

    <div class="frame footer-bottom">
        <small>Copyright &copy; {{ now()->year }} {{ $footerCopyright }}</small>
        @if (filled($footerNote))
            <small class="footer-note">{{ $footerNote }}</small>
        @endif
    </div>
</footer>
