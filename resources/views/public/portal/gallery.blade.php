@extends('public.portal.page', ['section' => 'kabar', 'mapView' => '430 170 500 320'])
@section('title', 'Galeri')
@section('heading', 'Galeri')

@section('body')
    @foreach ($albums as $album)
        <section class="pt-album" aria-labelledby="h-album-{{ $album['id'] }}">
            <div class="pt-wrap">
                <div class="pt-album-text">
                    <h2 id="h-album-{{ $album['id'] }}">{{ $album['title'] }}</h2>
                    @if ($album['caption'])<p>{{ $album['caption'] }}</p>@endif
                </div>
                <ul class="pt-photos pt-photos-{{ min(count($album['photos']), 4) }}">
                    @foreach ($album['photos'] as $photo)
                        <li><a href="{{ $photo['url'] }}"><img src="{{ $photo['url'] }}" alt="{{ $album['title'] }}, foto {{ $loop->iteration }} dari {{ $loop->count }}" @if (! $loop->parent->first) loading="lazy" @endif></a></li>
                    @endforeach
                </ul>
            </div>
        </section>
    @endforeach

    @if ($videos !== [])
        <section class="pt-section pt-tint" id="video" aria-labelledby="h-video">
            <div class="pt-wrap">
                <h2 id="h-video">Video</h2>
                <ul class="pt-tasks">
                    @foreach ($videos as $video)
                        <li><a href="{{ $video['url'] }}" rel="noopener"><b>{{ $video['title'] }}</b><span>{{ $video['description'] ?? 'Tonton di YouTube' }}</span></a></li>
                    @endforeach
                </ul>
            </div>
        </section>
    @endif

    @if ($albums === [] && $videos === [])
        <p class="pt-wrap pt-empty">Belum ada foto yang diterbitkan.</p>
    @endif
@endsection
