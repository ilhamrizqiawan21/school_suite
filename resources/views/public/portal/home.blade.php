<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ ($seo['title'] ?? null) ?: $pt['name'] }}</title>
    @if (!empty($seo['description']))
        <meta name="description" content="{{ $seo['description'] }}">
        <meta property="og:description" content="{{ $seo['description'] }}">
    @endif
    <meta property="og:title" content="{{ ($seo['title'] ?? null) ?: $pt['name'] }}">
    @if (!empty($seo['image_url']))<meta property="og:image" content="{{ $seo['image_url'] }}">@endif
    @if (!empty($seo['canonical_url']) && !$isDraftPreview)<link rel="canonical" href="{{ $seo['canonical_url'] }}">@endif
    @if ($isDraftPreview)<meta name="robots" content="noindex, nofollow">@endif
    <link rel="icon" href="{{ $pt['favicon'] ?? asset('brand/favicon/favicon.svg') }}">
    @include('public.portal.assets')
</head>
<body class="pt-body pt-home" data-portal-shell="portal">
@include('public.portal.navigation')

<main class="pt" id="isi" tabindex="-1">
    <section class="pt-map" aria-labelledby="h-beranda">
        <h1 id="h-beranda">Mau ke mana hari ini?</h1>
        @include('public.portal.map')
        <ul class="pt-places">
            @foreach ($places as $place)
                <li class="pt-place pt-place-{{ $place['key'] }}"><a href="{{ $place['href'] }}"><b>{{ $place['label'] }}</b><span>{{ $place['description'] }}</span></a></li>
            @endforeach
        </ul>
    </section>

    @if ($notice)
        <section class="pt-notice" aria-labelledby="h-pengumuman">
            <div class="pt-wrap">
                <h2 id="h-pengumuman">{{ $notice['title'] ?: 'Pengumuman' }}</h2>
                @if ($notice['message'])<p>{{ $notice['message'] }}</p>@endif
                @if ($notice['url'] && $notice['link_label'])<a href="{{ $notice['url'] }}">{{ $notice['link_label'] }}</a>@endif
            </div>
        </section>
    @endif

    @if ($news !== [] || $admissions)
        <div class="pt-section">
            <div @class(['pt-wrap', 'pt-columns' => $news !== [] && $admissions])>
                @if ($news !== [])
                    <section aria-labelledby="h-mading">
                        <div class="pt-heading-row">
                            <h2 id="h-mading">Di mading</h2>
                            <a href="{{ route('core.news.public.index') }}">Semua kabar</a>
                        </div>
                        <ul class="pt-news">
                            @foreach ($news as $item)
                                <li>
                                    <time datetime="{{ $item['date']->toDateString() }}">{{ $item['date']->isoFormat($item['date']->isCurrentYear() ? 'D MMMM' : 'D MMMM YYYY') }}</time>
                                    <div>
                                        <h3><a href="{{ $item['url'] }}">{{ $item['title'] }}</a></h3>
                                        @if ($item['excerpt'])<p>{{ $item['excerpt'] }}</p>@endif
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    </section>
                @endif
                @if ($admissions)
                    <section aria-labelledby="h-gerbang">
                        <h2 id="h-gerbang">Di gerbang</h2>
                        <h3 class="pt-lead">{{ $admissions['title'] }}</h3>
                        <p>{{ $admissions['text'] }}</p>
                        <a class="pt-button pt-gate-action" href="{{ $admissions['href'] }}">{{ $admissions['label'] }}</a>
                    </section>
                @endif
            </div>
        </div>
    @endif

    <div class="pt-section pt-tint">
        <div @class(['pt-wrap', 'pt-columns' => $contact !== []])>
            <section aria-labelledby="h-tata-usaha">
                <h2 id="h-tata-usaha">Di tata usaha</h2>
                <ul class="pt-tasks">
                    @foreach ($tasks as $task)
                        <li><a href="{{ $task['href'] }}"><b>{{ $task['label'] }}</b><span>{{ $task['description'] }}</span></a></li>
                    @endforeach
                </ul>
            </section>
            @if ($contact !== [])
                <section class="pt-contact" aria-labelledby="h-kontak">
                    <h2 id="h-kontak">Kontak</h2>
                    @if ($facts)<p class="pt-facts">{{ $facts }}</p>@endif
                    <dl>
                        @if (isset($contact['address']) || isset($contact['map_url']))
                            <dt>Alamat</dt>
                            <dd>{{ $contact['address'] ?? '' }}@isset($contact['map_url']) <a href="{{ $contact['map_url'] }}">Buka peta</a>@endisset</dd>
                        @endif
                        @isset($contact['service_hours'])<dt>Jam layanan</dt><dd>{{ $contact['service_hours'] }}</dd>@endisset
                        @isset($contact['holiday_notice'])<dt>Hari libur</dt><dd>{{ $contact['holiday_notice'] }}</dd>@endisset
                        @isset($contact['phone'])<dt>Telepon</dt><dd><a href="{{ $contact['phone_url'] }}">{{ $contact['phone'] }}</a></dd>@endisset
                        @isset($contact['whatsapp_url'])<dt>WhatsApp</dt><dd><a href="{{ $contact['whatsapp_url'] }}">Kirim pesan</a></dd>@endisset
                        @isset($contact['email'])<dt>Surel</dt><dd><a href="mailto:{{ $contact['email'] }}">{{ $contact['email'] }}</a></dd>@endisset
                    </dl>
                </section>
            @endif
        </div>
    </div>

    @if ($welcome)
        <section class="pt-section pt-welcome" aria-labelledby="h-sambutan">
            <div class="pt-wrap">
                <h2 id="h-sambutan">Di ruang kepala {{ mb_strtolower(str_replace('Kepala ', '', $welcome['role'])) }}</h2>
                <blockquote>{!! nl2br(e($welcome['message'])) !!}</blockquote>
                <p>{{ $welcome['name'] ? $welcome['name'].', '.mb_strtolower($welcome['role']) : $welcome['role'] }}</p>
            </div>
        </section>
    @endif
</main>

@include('public.portal.footer')
</body>
</html>
