@php
    $copy = match ($status) {
        403 => ['403 — Akses tidak diizinkan', 'Akun Anda tidak memiliki izin untuk membuka halaman ini. Hubungi administrator sekolah bila diperlukan.'],
        404 => ['404 — Halaman tidak ditemukan', 'Halaman yang Anda cari mungkin telah dipindahkan, dihapus, atau alamatnya tidak sesuai.'],
        419 => ['Halaman terlalu lama terbuka', 'Kembali ke halaman sebelumnya, muat ulang, lalu kirim lagi.'],
        429 => ['Terlalu banyak permintaan', 'Tunggu satu menit, lalu coba lagi.'],
        503 => ['503 — Sistem sedang pemeliharaan', 'Layanan sedang tidak tersedia untuk sementara. Silakan periksa kembali beberapa saat lagi.'],
        default => [$status.' — Terjadi kesalahan sistem', 'Sistem gagal memproses permintaan Anda. Silakan coba kembali beberapa saat lagi.'],
    };

    $errorPrimary = '#3157a4';
    try {
        $errorSchool = \App\Modules\Core\Infrastructure\Models\School::query()->orderBy('id')->first();
        $candidatePrimary = $errorSchool ? data_get($errorSchool->settings, 'theme_primary') : null;
        if (is_string($candidatePrimary) && preg_match('/^#[0-9a-fA-F]{6}$/', $candidatePrimary) === 1) {
            $errorPrimary = $candidatePrimary;
        }
    } catch (\Throwable) {
        // Fallback ke Academic Blue bila DB tidak tersedia saat galat 500/503.
    }

    $isRetry = $status >= 500 && $status !== 503 && request()->isMethod('GET');
    $homeUrl = auth()->check() ? url('/dashboard') : url('/');
@endphp
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ $copy[0] }}</title>
    <script nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
        try {
            const t = localStorage.getItem('school-suite-theme');
            if (t === 'dark' || t === 'light') {
                document.documentElement.setAttribute('data-theme', t);
            } else if (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches) {
                document.documentElement.setAttribute('data-theme', 'dark');
            }
        } catch (e) {}
    </script>
    @vite(['resources/css/app.css'])
    <style nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">:root { --school-primary: {{ $errorPrimary }}; }</style>
</head>
<body class="error-page">
    <main class="error-panel error-panel--{{ $status }}" aria-labelledby="error-title">
        <h1 id="error-title">{{ $copy[0] }}</h1>
        <p class="error-description">{{ $copy[1] }}</p>
        <div class="error-actions">
            @if ($isRetry)
                <a class="error-action error-action--primary" href="{{ request()->fullUrl() }}">Coba lagi</a>
            @else
                <a class="error-action error-action--primary" href="{{ $homeUrl }}">Kembali ke Beranda</a>
            @endif
        </div>
    </main>
</body>
</html>
