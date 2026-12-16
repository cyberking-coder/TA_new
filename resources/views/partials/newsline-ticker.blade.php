@if (!empty($items) && count($items) > 0)
<div class="newsline" role="region" aria-label="Latest updates">
    <div class="wrap newsline-wrap">
        <span class="newsline-label">Latest</span>
        <div class="newsline-track" aria-hidden="false">
            @php
                $newslineSecs = (int) \App\Models\AppSetting::get('newsline_speed', 28);
                $newslineSecs = max(6, min(120, $newslineSecs ?: 28));
            @endphp
            <div class="newsline-move" style="animation-duration: {{ $newslineSecs }}s">
                {{-- Rendered twice back-to-back so the CSS transform:translateX(-50%) loops seamlessly. --}}
                <ul class="newsline-row">
                    @foreach ($items as $item)
                        <li>
                            <a href="{{ $item['url'] }}" target="_blank" rel="noopener noreferrer">
                                {{ $item['title'] }} <x-new-badge :until="$item['new_until'] ?? null" />
                            </a>
                        </li>
                    @endforeach
                </ul>
                <ul class="newsline-row" aria-hidden="true">
                    @foreach ($items as $item)
                        <li>
                            <a href="{{ $item['url'] }}" target="_blank" rel="noopener noreferrer" tabindex="-1">
                                {{ $item['title'] }} <x-new-badge :until="$item['new_until'] ?? null" />
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>
    </div>
</div>
@endif
