@extends('public.portal.page', ['section' => 'layanan', 'mapView' => '655 350 360 240'])
@section('title', 'Layanan')
@section('heading', 'Layanan')

@section('body')
    <div class="pt-section">
        <div class="pt-wrap">
            <form class="pt-search" method="get" action="{{ route('core.public.services') }}" role="search">
                <label for="cari-layanan">Anda perlu apa?</label>
                <div>
                    <input id="cari-layanan" type="search" name="q" value="{{ $search }}" autocomplete="off">
                    <button class="pt-button" type="submit">Cari</button>
                </div>
            </form>
            @if ($search !== '')
                <p class="pt-count" role="status">
                    @if ($total === 0)Tidak ada layanan yang cocok dengan “{{ $search }}”.
                    @else{{ $total }} layanan cocok dengan “{{ $search }}”.
                    @endif
                    <a href="{{ route('core.public.services') }}">Tampilkan semua</a>
                </p>
            @endif
            <div class="pt-directory">
                @foreach ($groups as $group => $services)
                    <section aria-labelledby="layanan-{{ $loop->iteration }}">
                        <h2 id="layanan-{{ $loop->iteration }}">{{ $group }}</h2>
                        <ul>
                            @foreach ($services as $service)
                                <li><a href="{{ $service['href'] }}"><b>{{ $service['label'] }}</b><span>@if ($service['closed'])<strong>Tutup.</strong> @endif{{ $service['description'] }}</span></a></li>
                            @endforeach
                        </ul>
                    </section>
                @endforeach
            </div>
        </div>
    </div>
@endsection
