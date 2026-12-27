<a class="pt-skip" href="#isi">Langsung ke isi</a>
<header class="pt pt-header" data-pt-header>
    <div class="pt-wrap pt-header-row">
        <a class="pt-brand" href="{{ $pt['home'] }}">
            @if ($pt['logo'])
                <img class="pt-logo" src="{{ $pt['logo'] }}" alt="" width="40" height="40">
            @else
                <span class="pt-logo pt-logo-initial" aria-hidden="true">{{ $pt['initial'] }}</span>
            @endif
            <span>{{ $pt['name'] }}</span>
        </a>
        <nav class="pt-menu" aria-label="Menu utama">
            <ul>
                @include('public.portal.menu-items')
            </ul>
        </nav>
        <a class="pt-button pt-button-secondary pt-button-small pt-account" href="{{ $pt['account']['href'] }}">{{ $pt['account']['label'] }}</a>
        <button class="pt-button pt-button-secondary pt-button-small pt-menu-toggle" type="button" aria-expanded="false" aria-controls="pt-mobile-menu" data-pt-menu-toggle>
            <svg class="pt-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg>Menu
        </button>
    </div>
    <nav class="pt-mobile-menu" id="pt-mobile-menu" aria-label="Menu utama" hidden>
        <ul class="pt-wrap">
            @include('public.portal.menu-items')
            <li class="pt-mobile-account"><a href="{{ $pt['account']['href'] }}">{{ $pt['account']['label'] }}</a></li>
        </ul>
    </nav>
</header>
