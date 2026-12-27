@php
    $isMadrasahTheme = ($page['props']['publicPortalTheme'] ?? null) === 'madrasah';
    $usesMadrasahShell = str_starts_with($page['component'] ?? '', 'Public/') && $isMadrasahTheme;

    $usesPortalShell = str_starts_with($page['component'] ?? '', 'Public/') && ($page['props']['publicPortalTheme'] ?? null) === 'portal';

    // Halaman Vue yang sudah didesain untuk tema portal bernama Portal*; sisanya masih memakai gaya lama.
    $isPortalPage = $usesPortalShell && str_starts_with(basename($page['component']), 'Portal');

    if ($usesPortalShell) {
        $portalShell = app(\App\Modules\Core\Application\Services\PortalThemeService::class)
            ->shellData(\App\Modules\Core\Infrastructure\Models\School::query()->orderBy('id')->firstOrFail());
    } elseif ($usesMadrasahShell) {
        $portalSchool = \App\Modules\Core\Infrastructure\Models\School::query()->orderBy('id')->firstOrFail();
        $shellData = app(\App\Modules\Core\Application\Services\PublicPortalService::class)->madrasahShellData($portalSchool);
        $profile = $shellData['profile'];
        $schoolName = ($profile['name'] ?? null) ?: 'Sekolah';
        if (request()->is('layanan/izin-siswa', 'layanan/kelulusan')) {
            $schoolName = $page['props']['school']['name'] ?? $schoolName;
        }
        $schoolAddress = ($profile['address'] ?? null) ?: 'Alamat belum tersedia';
        $schoolPhone = ($profile['phone'] ?? null) ?: 'Telepon belum tersedia';
        $schoolEmail = ($profile['email'] ?? null) ?: 'Email belum tersedia';
        $schoolLogo = ($profile['logo_url'] ?? null) ?: asset('madrasah-theme/images/logo-kemenag.png');
        $madrasahFavicon = ($profile['favicon_url'] ?? null) ?: $schoolLogo;
        $portalPrimary = data_get($shellData, 'profile.theme.primary', '#3157a4');
    } elseif ($isMadrasahTheme) {
        $madrasahFavicon = ($page['props']['branding']['favicon_url'] ?? null)
            ?: ($page['props']['branding']['logo_url'] ?? null)
            ?: asset('madrasah-theme/images/logo-kemenag.png');
    }
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta name="csp-nonce" content="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="app-base-path" content="{{ rtrim(parse_url(config('app.url'), PHP_URL_PATH) ?: '', '/') }}">
        <title inertia>{{ config('app.name', 'School Suite') }}</title>

        @if ($isMadrasahTheme)
            <link rel="icon" href="{{ $madrasahFavicon }}">
            <link rel="apple-touch-icon" href="{{ $madrasahFavicon }}">
        @elseif ($usesPortalShell && $portalShell['pt']['favicon'])
            <link rel="icon" href="{{ $portalShell['pt']['favicon'] }}">
            <link rel="apple-touch-icon" href="{{ $portalShell['pt']['favicon'] }}">
        @else
            <link rel="icon" href="{{ asset('brand/favicon/favicon.ico') }}" sizes="any">
            <link rel="icon" href="{{ asset('brand/favicon/favicon.svg') }}" type="image/svg+xml">
            <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('brand/favicon/favicon-32x32.png') }}">
            <link rel="icon" type="image/png" sizes="16x16" href="{{ asset('brand/favicon/favicon-16x16.png') }}">
            <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('brand/favicon/apple-touch-icon.png') }}">
            <link rel="manifest" href="{{ asset('brand/favicon/site.webmanifest') }}">
        @endif
        <meta name="theme-color" content="#0D3B66">

        <script nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
            (() => {
                const root = document.documentElement;
                const component = @json($page['component'] ?? '');
                const lightPage = component.startsWith('Public/') || component === 'Welcome' || component === 'Auth/Login';
                let theme = window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
                try {
                    const stored = localStorage.getItem('school-suite-theme');
                    if (stored === 'light' || stored === 'dark') theme = stored;
                } catch (_) { /* Storage is optional. */ }
                root.dataset.theme = lightPage ? 'light' : theme;
                root.style.colorScheme = root.dataset.theme;
            })();
        </script>

        @vite(['resources/css/app.css', 'resources/js/app.ts'])
        @if ($usesPortalShell)
            @include('public.portal.assets', $portalShell)
        @elseif ($usesMadrasahShell)
            @include('public.madrasah.assets')
            <style nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
                :root {
                    --school-primary: {{ $portalPrimary }};
                }
                body.madrasah-inertia-shell {
                    --portal-primary: {{ $portalPrimary }};
                    --portal-primary-deep: color-mix(in srgb, var(--portal-primary) 78%, var(--mix-deep, #0b0f14));
                }
            </style>
        @elseif (($page['component'] ?? '') === 'Academic/Attendance/Kiosk')
            <link rel="stylesheet" href="{{ asset('madrasah-theme/fonts.css') }}">
        @endif
        @inertiaHead
    </head>
    <body data-portal-shell="{{ $usesPortalShell ? 'portal' : ($usesMadrasahShell ? 'madrasah' : '') }}" data-portal-path="{{ request()->path() }}" data-portal-layout="{{ request()->is('profil-sekolah', 'direktori-gtk', 'berita*', 'prestasi', 'galeri*') ? 'catalogue' : (request()->path() === '/' ? 'home' : 'service') }}" @style($usesMadrasahShell ? '--portal-primary: '.($portalPrimary ?? '#3157a4').';' : null) @class(['font-sans antialiased bg-slate-50 text-slate-900', 'madrasah-inertia-shell' => $usesMadrasahShell, 'pt-body pt-inner' => $isPortalPage])>
        @if ($usesPortalShell)
            @include('public.portal.navigation', $portalShell)
            <div id="isi" tabindex="-1">
                <noscript>
                    <p class="pt-notice-box">Aktifkan JavaScript untuk membuka formulir dan layanan di halaman ini.</p>
                </noscript>
                <div class="pt-notice-box" data-portal-load-error hidden role="alert">
                    <p>Halaman belum dapat dimuat.</p>
                    <a href="{{ request()->getRequestUri() }}">Muat ulang halaman</a>
                </div>
                @inertia
            </div>
            @include('public.portal.footer', $portalShell)
        @elseif ($usesMadrasahShell)
            @include('public.madrasah.navigation', $shellData)
            <div id="main-content" tabindex="-1">
                <noscript>
                    <p class="madrasah-loading-state">Aktifkan JavaScript untuk membuka formulir dan layanan portal ini.</p>
                </noscript>
                <div class="madrasah-loading-state" data-portal-load-error hidden role="alert">
                    <p>Halaman layanan belum dapat dimuat.</p>
                    <a href="{{ request()->getRequestUri() }}">Muat ulang halaman</a>
                </div>
                @inertia
            </div>
            @include('public.madrasah.footer', $shellData)
        @else
            @inertia
        @endif
    </body>
</html>

