@php
    $portalIdentity = data_get($profile ?? [], 'theme.primary', '#3157a4');
    if (! is_string($portalIdentity) || preg_match('/^#[0-9a-fA-F]{6}$/', $portalIdentity) !== 1) {
        $portalIdentity = '#3157a4';
    }
    $portalAccent = data_get($profile ?? [], 'theme.accent', '#fbc128');
    if (! is_string($portalAccent) || preg_match('/^#[0-9a-fA-F]{6}$/', $portalAccent) !== 1) {
        $portalAccent = '#fbc128';
    }
    $portalShades = [50 => 4, 100 => 10, 200 => 20, 300 => 35, 400 => 55, 500 => 75, 600 => 90, 700 => 100, 800 => 85, 900 => 70, 950 => 55];
    $emeraldScope = ':is([data-madrasah-navigation], [data-madrasah-footer], body:not(.madrasah-inertia-shell))';
@endphp
<link rel="stylesheet" href="{{ asset('madrasah-theme/fonts.css') }}">
@if (request()->is('layanan/izin-siswa', 'layanan/kelulusan'))
    <link rel="stylesheet" href="{{ asset('madrasah-theme/permit-fonts.css') }}">
@endif
<link rel="stylesheet" href="{{ asset('madrasah-theme/home.css') }}?v={{ filemtime(public_path('madrasah-theme/home.css')) }}">
<script defer src="{{ asset('madrasah-theme/home.js') }}?v={{ filemtime(public_path('madrasah-theme/home.js')) }}"></script>
<link rel="stylesheet" href="{{ asset('madrasah-theme/parity.css') }}?v={{ filemtime(public_path('madrasah-theme/parity.css')) }}">
<link rel="stylesheet" href="{{ asset('madrasah-theme/procedures.css') }}?v={{ filemtime(public_path('madrasah-theme/procedures.css')) }}">
<style nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
    :root {
        --portal-identity: {{ $portalIdentity }};
        --portal-primary: var(--portal-identity);
        --portal-primary-deep: color-mix(in srgb, var(--portal-identity) 78%, var(--mix-deep, #0b0f14));
        --portal-accent: {{ $portalAccent }};
    }
    @foreach ($portalShades as $shade => $weight)
        @php
            $mixTarget = $shade >= 800 ? 'var(--mix-deep, #0b0f14)' : '#ffffff';
            $tone = "color-mix(in srgb, var(--portal-identity) {$weight}%, {$mixTarget})";
        @endphp
        .text-kemenag-{{ $shade }},
        .hover\:text-kemenag-{{ $shade }}:hover,
        .group:hover .group-hover\:text-kemenag-{{ $shade }},
        {{ $emeraldScope }} .text-emerald-{{ $shade }},
        {{ $emeraldScope }} .hover\:text-emerald-{{ $shade }}:hover,
        {{ $emeraldScope }} .group:hover .group-hover\:text-emerald-{{ $shade }} { color: {{ $tone }} !important; }
        .bg-kemenag-{{ $shade }},
        .hover\:bg-kemenag-{{ $shade }}:hover,
        {{ $emeraldScope }} .bg-emerald-{{ $shade }},
        {{ $emeraldScope }} .hover\:bg-emerald-{{ $shade }}:hover { background-color: {{ $tone }} !important; }
        .border-kemenag-{{ $shade }},
        .hover\:border-kemenag-{{ $shade }}:hover,
        .group:hover .group-hover\:border-kemenag-{{ $shade }},
        {{ $emeraldScope }} .border-emerald-{{ $shade }},
        {{ $emeraldScope }} .hover\:border-emerald-{{ $shade }}:hover,
        {{ $emeraldScope }} .group:hover .group-hover\:border-emerald-{{ $shade }} { border-color: {{ $tone }} !important; }
        .from-kemenag-{{ $shade }},
        .hover\:from-kemenag-{{ $shade }}:hover,
        {{ $emeraldScope }} .from-emerald-{{ $shade }},
        {{ $emeraldScope }} .hover\:from-emerald-{{ $shade }}:hover { --tw-gradient-from: {{ $tone }} var(--tw-gradient-from-position) !important; --tw-gradient-to: color-mix(in srgb, {{ $tone }} 0%, transparent) var(--tw-gradient-to-position) !important; --tw-gradient-stops: var(--tw-gradient-from), var(--tw-gradient-to) !important; }
        .via-kemenag-{{ $shade }},
        {{ $emeraldScope }} .via-emerald-{{ $shade }} { --tw-gradient-stops: var(--tw-gradient-from), {{ $tone }} var(--tw-gradient-via-position), var(--tw-gradient-to) !important; }
        .to-kemenag-{{ $shade }},
        .hover\:to-kemenag-{{ $shade }}:hover,
        {{ $emeraldScope }} .to-emerald-{{ $shade }},
        {{ $emeraldScope }} .hover\:to-emerald-{{ $shade }}:hover { --tw-gradient-to: {{ $tone }} var(--tw-gradient-to-position) !important; }
        {{ $emeraldScope }} .focus\:ring-emerald-{{ $shade }}:focus,
        {{ $emeraldScope }} .ring-emerald-{{ $shade }} { --tw-ring-color: {{ $tone }} !important; }
    @endforeach
    @foreach ([
        ['50/50', 4, '#ffffff', 50],
        ['50/80', 4, '#ffffff', 80],
        ['50/90', 4, '#ffffff', 90],
        ['100/50', 10, '#ffffff', 50],
        ['100/70', 10, '#ffffff', 70],
        ['400/20', 55, '#ffffff', 20],
        ['500/15', 75, '#ffffff', 15],
        ['500/20', 75, '#ffffff', 20],
        ['500/30', 75, '#ffffff', 30],
        ['600/90', 90, '#ffffff', 90],
        ['900/90', 70, 'var(--mix-deep, #0b0f14)', 90],
        ['900/95', 70, 'var(--mix-deep, #0b0f14)', 95],
        ['950/80', 55, 'var(--mix-deep, #0b0f14)', 80],
        ['950/90', 55, 'var(--mix-deep, #0b0f14)', 90],
    ] as [$suffix, $weight, $mixTarget, $alpha])
        @php
            $escaped = str_replace('/', '\/', $suffix);
            $baseTone = "color-mix(in srgb, var(--portal-identity) {$weight}%, {$mixTarget})";
            $alphaTone = "color-mix(in srgb, {$baseTone} {$alpha}%, transparent)";
        @endphp
        {{ $emeraldScope }} .bg-emerald-{{ $escaped }} { background-color: {{ $alphaTone }} !important; }
    @endforeach
    @foreach ([
        ['700/60', 100, '#ffffff', 60],
        ['700/80', 100, '#ffffff', 80],
        ['700/90', 100, '#ffffff', 90],
        ['800/60', 85, 'var(--mix-deep, #0b0f14)', 60],
        ['800/80', 85, 'var(--mix-deep, #0b0f14)', 80],
        ['800/90', 85, 'var(--mix-deep, #0b0f14)', 90],
        ['900/70', 70, 'var(--mix-deep, #0b0f14)', 70],
        ['900/80', 70, 'var(--mix-deep, #0b0f14)', 80],
        ['900/90', 70, 'var(--mix-deep, #0b0f14)', 90],
        ['900/95', 70, 'var(--mix-deep, #0b0f14)', 95],
        ['950/70', 55, 'var(--mix-deep, #0b0f14)', 70],
        ['950/80', 55, 'var(--mix-deep, #0b0f14)', 80],
        ['950/90', 55, 'var(--mix-deep, #0b0f14)', 90],
    ] as [$suffix, $weight, $mixTarget, $alpha])
        @php
            $escaped = str_replace('/', '\/', $suffix);
            $baseTone = "color-mix(in srgb, var(--portal-identity) {$weight}%, {$mixTarget})";
            $alphaTone = "color-mix(in srgb, {$baseTone} {$alpha}%, transparent)";
        @endphp
        .bg-kemenag-{{ $escaped }} { background-color: {{ $alphaTone }} !important; }
    @endforeach
    @foreach ([
        ['600/50', 90, '#ffffff', 50],
        ['700/60', 100, '#ffffff', 60],
        ['700/80', 100, '#ffffff', 80],
        ['800/80', 85, 'var(--mix-deep, #0b0f14)', 80],
    ] as [$suffix, $weight, $mixTarget, $alpha])
        @php
            $escaped = str_replace('/', '\/', $suffix);
            $baseTone = "color-mix(in srgb, var(--portal-identity) {$weight}%, {$mixTarget})";
            $alphaTone = "color-mix(in srgb, {$baseTone} {$alpha}%, transparent)";
        @endphp
        .border-kemenag-{{ $escaped }} { border-color: {{ $alphaTone }} !important; }
    @endforeach
    .via-kemenag-950\/20 { --tw-gradient-stops: var(--tw-gradient-from), color-mix(in srgb, color-mix(in srgb, var(--portal-identity) 55%, var(--mix-deep, #0b0f14)) 20%, transparent) var(--tw-gradient-via-position), var(--tw-gradient-to) !important; }
    .via-kemenag-950\/30 { --tw-gradient-stops: var(--tw-gradient-from), color-mix(in srgb, color-mix(in srgb, var(--portal-identity) 55%, var(--mix-deep, #0b0f14)) 30%, transparent) var(--tw-gradient-via-position), var(--tw-gradient-to) !important; }
    .via-kemenag-950\/90 { --tw-gradient-stops: var(--tw-gradient-from), color-mix(in srgb, color-mix(in srgb, var(--portal-identity) 55%, var(--mix-deep, #0b0f14)) 90%, transparent) var(--tw-gradient-via-position), var(--tw-gradient-to) !important; }
    .to-kemenag-950\/90 { --tw-gradient-to: color-mix(in srgb, color-mix(in srgb, var(--portal-identity) 55%, var(--mix-deep, #0b0f14)) 90%, transparent) var(--tw-gradient-to-position) !important; }
    @foreach ([
        ['100/90', 10, '#ffffff', 90],
        ['200/90', 20, '#ffffff', 90],
        ['300/80', 35, '#ffffff', 80],
        ['400/30', 55, '#ffffff', 30],
        ['400/40', 55, '#ffffff', 40],
        ['400/50', 55, '#ffffff', 50],
        ['400/60', 55, '#ffffff', 60],
        ['500/20', 75, '#ffffff', 20],
        ['500/30', 75, '#ffffff', 30],
        ['500/40', 75, '#ffffff', 40],
        ['500/50', 75, '#ffffff', 50],
        ['500/60', 75, '#ffffff', 60],
        ['600/30', 90, '#ffffff', 30],
        ['700/60', 100, '#ffffff', 60],
        ['800/40', 85, 'var(--mix-deep, #0b0f14)', 40],
        ['800/60', 85, 'var(--mix-deep, #0b0f14)', 60],
        ['800/80', 85, 'var(--mix-deep, #0b0f14)', 80],
        ['900/60', 70, 'var(--mix-deep, #0b0f14)', 60],
    ] as [$suffix, $weight, $mixTarget, $alpha])
        @php
            $escaped = str_replace('/', '\/', $suffix);
            $baseTone = "color-mix(in srgb, var(--portal-identity) {$weight}%, {$mixTarget})";
            $alphaTone = "color-mix(in srgb, {$baseTone} {$alpha}%, transparent)";
        @endphp
        {{ $emeraldScope }} .border-emerald-{{ $escaped }} { border-color: {{ $alphaTone }} !important; }
    @endforeach
    @foreach ([
        ['200/80', 20, '#ffffff', 80],
        ['400/50', 55, '#ffffff', 50],
        ['700/80', 100, '#ffffff', 80],
        ['100/90', 10, '#ffffff', 90],
    ] as [$suffix, $weight, $mixTarget, $alpha])
        @php
            $escaped = str_replace('/', '\/', $suffix);
            $baseTone = "color-mix(in srgb, var(--portal-identity) {$weight}%, {$mixTarget})";
            $alphaTone = "color-mix(in srgb, {$baseTone} {$alpha}%, transparent)";
        @endphp
        {{ $emeraldScope }} .text-emerald-{{ $escaped }} { color: {{ $alphaTone }} !important; }
    @endforeach
    {{ $emeraldScope }} .from-emerald-50\/40 { --tw-gradient-from: color-mix(in srgb, color-mix(in srgb, var(--portal-identity) 4%, #ffffff) 40%, transparent) var(--tw-gradient-from-position) !important; }
    {{ $emeraldScope }} .from-emerald-50\/50 { --tw-gradient-from: color-mix(in srgb, color-mix(in srgb, var(--portal-identity) 4%, #ffffff) 50%, transparent) var(--tw-gradient-from-position) !important; }
    {{ $emeraldScope }} .from-emerald-50\/90 { --tw-gradient-from: color-mix(in srgb, color-mix(in srgb, var(--portal-identity) 4%, #ffffff) 90%, transparent) var(--tw-gradient-from-position) !important; }
    {{ $emeraldScope }} .from-emerald-900\/90 { --tw-gradient-from: color-mix(in srgb, color-mix(in srgb, var(--portal-identity) 70%, var(--mix-deep, #0b0f14)) 90%, transparent) var(--tw-gradient-from-position) !important; }
    {{ $emeraldScope }} .ring-emerald-500\/20 { --tw-ring-color: color-mix(in srgb, color-mix(in srgb, var(--portal-identity) 75%, #ffffff) 20%, transparent) !important; }
</style>
