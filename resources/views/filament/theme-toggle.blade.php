{{-- Admin top bar: one-click light/dark switch (uses Filament's own theme store). --}}
<button
    type="button"
    x-data
    x-on:click="$dispatch('theme-changed', $store.theme === 'dark' ? 'light' : 'dark')"
    x-bind:aria-pressed="$store.theme === 'dark' ? 'true' : 'false'"
    x-bind:aria-label="$store.theme === 'dark' ? 'Switch to light theme' : 'Switch to dark theme'"
    x-bind:title="$store.theme === 'dark' ? 'Switch to light theme' : 'Switch to dark theme'"
    class="ta-theme-toggle"
>
    <span class="ta-theme-toggle-track" aria-hidden="true">
        <span class="ta-theme-toggle-thumb">
            <svg x-show="$store.theme !== 'dark'" viewBox="0 0 24 24" width="14" height="14"><circle cx="12" cy="12" r="4.5" fill="currentColor"/><g stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M12 2v2.5M12 19.5V22M2 12h2.5M19.5 12H22M4.9 4.9l1.8 1.8M17.3 17.3l1.8 1.8M4.9 19.1l1.8-1.8M17.3 6.7l1.8-1.8"/></g></svg>
            <svg x-show="$store.theme === 'dark'" x-cloak viewBox="0 0 24 24" width="14" height="14"><path fill="currentColor" d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8z"/></svg>
        </span>
    </span>
    <span class="ta-theme-toggle-label" x-text="$store.theme === 'dark' ? 'Dark' : 'Light'">Light</span>
</button>
