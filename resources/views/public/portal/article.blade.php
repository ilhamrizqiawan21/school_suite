@extends('public.portal.page')
@section('title', $article['title'])
@push('meta')
    @if ($article['excerpt'])
        <meta name="description" content="{{ $article['excerpt'] }}">
        <meta property="og:description" content="{{ $article['excerpt'] }}">
    @endif
    @if ($article['photos'] !== [])<meta property="og:image" content="{{ $article['photos'][0]['url'] }}">@endif
@endpush

@section('body')
    <article class="pt-article">
        <div class="pt-wrap pt-article-head">
            <a href="{{ route('core.news.public.index') }}">Semua kabar</a>
            <h1>{{ $article['title'] }}</h1>
            <time datetime="{{ $article['date']->toDateString() }}">{{ $article['date']->isoFormat('dddd, D MMMM YYYY') }}</time>
        </div>
        @foreach ($article['photos'] as $photo)
            @if ($loop->index === 1)
                @include('public.portal.article-body')
            @endif
            <figure class="pt-wrap">
                <img src="{{ $photo['url'] }}" alt="{{ $photo['caption'] ? '' : 'Foto '.$loop->iteration.' untuk kabar '.$article['title'] }}" @if ($loop->index > 0) loading="lazy" @endif>
                @if ($photo['caption'])<figcaption>{{ $photo['caption'] }}</figcaption>@endif
            </figure>
        @endforeach
        @if (count($article['photos']) < 2)
            @include('public.portal.article-body')
        @endif
    </article>

    @if ($others !== [])
        <section class="pt-section pt-tint" aria-labelledby="h-lain">
            <div class="pt-wrap">
                <h2 id="h-lain">Kabar lain</h2>
                <ul class="pt-news">
                    @foreach ($others as $item)
                        <li>
                            <time datetime="{{ $item['date']->toDateString() }}">{{ $item['date']->isoFormat($item['date']->isCurrentYear() ? 'D MMMM' : 'D MMMM YYYY') }}</time>
                            <h3><a href="{{ $item['url'] }}">{{ $item['title'] }}</a></h3>
                        </li>
                    @endforeach
                </ul>
            </div>
        </section>
    @endif
@endsection
