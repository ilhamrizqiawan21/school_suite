@vite(['resources/css/public-portal.css', 'resources/js/public-portal.ts'])
<style nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
    /* --school-primary dipakai komponen halaman Vue yang belum didesain ulang. */
    :root { --pt-primary: {{ $pt['primary'] }}; --school-primary: {{ $pt['primary'] }}; }
</style>
