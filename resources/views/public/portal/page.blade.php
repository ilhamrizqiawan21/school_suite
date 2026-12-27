{{-- Kerangka halaman dalam. Isi: title, heading, body; variabel: section (boleh kosong), mapView. --}}
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') - {{ $pt['name'] }}</title>
    <meta property="og:title" content="@yield('title') - {{ $pt['name'] }}">
    @stack('meta')
    @if ($isDraftPreview)<meta name="robots" content="noindex, nofollow">@endif
    <link rel="icon" href="{{ $pt['favicon'] ?? asset('brand/favicon/favicon.svg') }}">
    @include('public.portal.assets')
</head>
<body class="pt-body pt-inner" data-portal-shell="portal">
@include('public.portal.navigation')

<main class="pt" id="isi" tabindex="-1">
    @hasSection('heading')
        <header class="pt-place-head">
            <div class="pt-wrap">
                <h1>@yield('heading')</h1>
                @isset($section)
                    <nav aria-label="Halaman terkait">
                        <ul class="pt-tabs">
                            @foreach ($sections[$section] as $label => $link)
                                <li><a href="{{ $link['href'] }}" @if ($link['current']) aria-current="page" @endif>{{ $label }}</a></li>
                            @endforeach
                        </ul>
                    </nav>
                @endisset
            </div>
            @include('public.portal.map')
        </header>
    @endif
    @yield('body')
</main>

@include('public.portal.footer')
</body>
</html>
