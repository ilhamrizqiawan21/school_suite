{{-- Isi peta juga dipakai PortalPlaceHead.vue. Ilustrasi umum, bukan denah asli. Dibuat oleh docs/mockup/beranda-ulang/bangun.py; warna atap mengikuti warna sekolah. --}}
<svg class="pt-map-art" viewBox="{{ $mapView ?? '20 10 1240 760' }}"@isset($mapView) preserveAspectRatio="xMidYMid {{ $mapFit ?? 'slice' }}"@endisset aria-hidden="true" focusable="false">
{!! file_get_contents(resource_path('svg/school-map-shapes.svg')) !!}
</svg>
