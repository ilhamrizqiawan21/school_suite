@extends('public.portal.page', ['section' => 'kabar', 'mapView' => '150 210 500 320'])
@section('title', 'Berita')
@section('heading', 'Kabar sekolah')

@section('body')
    <div class="pt-section">
        <div class="pt-wrap">
            @if ($lead)
                <article class="pt-news-lead">
                    <img src="{{ $lead['photos'][0]['url'] }}" alt="{{ $lead['photos'][0]['caption'] ?? '' }}">
                    <div>
                        <time datetime="{{ $lead['date']->toDateString() }}">{{ $lead['date']->isoFormat('D MMMM YYYY') }}</time>
                        <h2><a href="{{ $lead['url'] }}">{{ $lead['title'] }}</a></h2>
                        @if ($lead['excerpt'])<p>{{ $lead['excerpt'] }}</p>@endif
                    </div>
                </article>
            @endif

            @foreach ($months as $month => $items)
                <section class="pt-month">
                    <h2>{{ $month }}</h2>
                    <ul>
                        @foreach ($items as $item)
                            <li @class(['pt-has-photo' => $item['photos'] !== []])>
                                <div>
                                    <time datetime="{{ $item['date']->toDateString() }}">{{ $item['date']->isoFormat('dddd, D MMMM') }}</time>
                                    <h3><a href="{{ $item['url'] }}">{{ $item['title'] }}</a></h3>
                                    @if ($item['excerpt'])<p>{{ $item['excerpt'] }}</p>@endif
                                </div>
                                @if ($item['photos'] !== [])<img src="{{ $item['photos'][0]['url'] }}" alt="" loading="lazy">@endif
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endforeach

            @if (! $lead && $months === [])<p>Belum ada kabar yang diterbitkan.</p>@endif

            @if ($page->hasPages())
                <nav class="pt-pages" aria-label="Halaman kabar">
                    @if ($page->previousPageUrl())<a href="{{ $page->previousPageUrl() }}" rel="prev">Lebih baru</a>@endif
                    <span>Halaman {{ $page->currentPage() }} dari {{ $page->lastPage() }}</span>
                    @if ($page->nextPageUrl())<a href="{{ $page->nextPageUrl() }}" rel="next">Lebih lama</a>@endif
                </nav>
            @endif
        </div>
    </div>
@endsection
