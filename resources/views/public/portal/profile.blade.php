@extends('public.portal.page', ['section' => 'profil', 'mapView' => '150 90 1080 700', 'mapFit' => 'meet'])
@section('title', 'Tentang sekolah')
@section('heading', 'Tentang '.$pt['name'])

@section('body')
    @if ($about !== [] || $identity !== [])
        <div class="pt-section">
            <div @class(['pt-wrap', 'pt-columns' => $about !== [] && $identity !== []])>
                @if ($about !== [])
                    <div class="pt-about">
                        @foreach ($about as $paragraph)<p>{!! nl2br(e($paragraph)) !!}</p>@endforeach
                    </div>
                @endif
                @if ($identity !== [])
                    <section aria-labelledby="h-data">
                        <h2 id="h-data">Data sekolah</h2>
                        <dl class="pt-identity">
                            @foreach ($identity as $label => $value)
                                <div><dt>{{ $label }}</dt><dd>{{ $value }}</dd></div>
                            @endforeach
                        </dl>
                    </section>
                @endif
            </div>
        </div>
    @endif

    @if ($vision || $mission !== [])
        <div class="pt-section pt-direction">
            <div class="pt-wrap">
                @if ($vision)
                    <section aria-labelledby="h-visi">
                        <h2 id="h-visi">Visi</h2>
                        <p class="pt-vision">{{ $vision }}</p>
                    </section>
                @endif
                @if ($mission !== [])
                    <section aria-labelledby="h-misi">
                        <h2 id="h-misi">Misi</h2>
                        <ol class="pt-mission">
                            @foreach ($mission as $point)<li>{{ $point }}</li>@endforeach
                        </ol>
                    </section>
                @endif
            </div>
        </div>
    @endif

    @if ($welcome)
        <section class="pt-section pt-welcome" aria-labelledby="h-sambutan">
            <div class="pt-wrap">
                <h2 id="h-sambutan">Sambutan {{ mb_strtolower($welcome['role']) }}</h2>
                <blockquote>{!! nl2br(e($welcome['message'])) !!}</blockquote>
                @if ($welcome['name'])<p>{{ $welcome['name'] }}</p>@endif
            </div>
        </section>
    @endif

    @if ($about === [] && ! $vision && $mission === [] && ! $welcome)
        <p class="pt-wrap pt-empty">Sekolah belum menulis profilnya.</p>
    @endif
@endsection
