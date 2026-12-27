@extends('public.portal.page', ['section' => 'alumni', 'mapView' => '430 170 500 320'])
@section('title', 'Alumni')
@section('heading', 'Alumni')

@section('body')
    <div class="pt-section">
        <div class="pt-wrap">
            @if ($decades === [])
                <p class="pt-lead">Belum ada alumni di direktori.</p>
                <p>Nama tampil setelah alumni mengisi datanya, mengizinkan penayangan, dan sekolah menyetujuinya.</p>
                <p class="pt-actions"><a class="pt-button" href="{{ route('academic.alumni.tracer.portal') }}">Isi data alumni</a></p>
            @else
                <form class="pt-search" method="get" action="{{ route('academic.alumni.public.portal') }}" role="search">
                    <label for="cari-alumni">Nama, kampus, atau tempat kerja</label>
                    <div>
                        <input id="cari-alumni" type="search" name="q" value="{{ $search }}" maxlength="150" autocomplete="off">
                        <button class="pt-button" type="submit">Cari</button>
                    </div>
                </form>
                <h2 class="pt-years-title">Tahun lulus</h2>
                <dl class="pt-years">
                    @foreach ($decades as $decade => $years)
                        <div>
                            <dt>{{ $decade }}-an</dt>
                            <dd>@foreach ($years as $option)<a href="{{ route('academic.alumni.public.portal', ['angkatan' => $option]) }}" @if ($option === $year) aria-current="true" @endif>{{ $option }}</a>@endforeach</dd>
                        </div>
                    @endforeach
                </dl>
                @if ($search !== '')
                    <p class="pt-count" role="status">{{ $total === 0 ? 'Tidak ada' : $total }} alumni{{ $year ? ' angkatan '.$year : '' }} yang cocok dengan “{{ $search }}”. <a href="{{ route('academic.alumni.public.portal') }}">Hapus pencarian</a></p>
                @endif
                @foreach ($classes as $classYear => $people)
                    <section class="pt-class" aria-labelledby="angkatan-{{ $classYear }}">
                        <h2 id="angkatan-{{ $classYear }}">Angkatan {{ $classYear }}</h2>
                        <ul class="pt-register">
                            @foreach ($people as $person)
                                <li>
                                    <b>{{ $person['name'] }}</b>
                                    @if ($person['class'])<span>{{ $person['class'] }}</span>@endif
                                    @if ($person['activity'])<p>{{ $person['activity'] }}</p>@endif
                                    @if ($person['email'] || $person['phone'])
                                        <p class="pt-register-contact">
                                            @if ($person['email'])<a href="mailto:{{ $person['email'] }}">{{ $person['email'] }}</a>@endif
                                            @if ($person['phone'])<a href="tel:{{ preg_replace('/[^0-9+]/', '', $person['phone']) }}">{{ $person['phone'] }}</a>@endif
                                        </p>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    </section>
                @endforeach
                @if ($lastPage > 1)
                    <nav class="pt-pages" aria-label="Halaman direktori">
                        @if ($previousUrl)<a href="{{ $previousUrl }}" rel="prev">Sebelumnya</a>@endif
                        <span>Halaman {{ $currentPage }} dari {{ $lastPage }}</span>
                        @if ($nextUrl)<a href="{{ $nextUrl }}" rel="next">Berikutnya</a>@endif
                    </nav>
                @endif
            @endif
        </div>
    </div>

    @if ($stories !== [])
        <section class="pt-section pt-tint" aria-labelledby="h-cerita">
            <div class="pt-wrap">
                <h2 id="h-cerita">Cerita mereka</h2>
                <div class="pt-stories">
                    @foreach ($stories as $person)
                        <figure>
                            <blockquote>{{ $person['story'] }}</blockquote>
                            <figcaption>{{ $person['name'] }}, lulus {{ $person['year'] }}</figcaption>
                        </figure>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    @if ($opportunities !== [])
        <div class="pt-section">
            <div class="pt-wrap pt-directory">
                @foreach ($opportunities as $label => $items)
                    <section aria-labelledby="peluang-{{ $loop->iteration }}">
                        <h2 id="peluang-{{ $loop->iteration }}">{{ $label }}</h2>
                        <ul>
                            @foreach ($items as $item)<li><a href="{{ $item['url'] }}"><b>{{ $item['title'] }}</b>@if ($item['excerpt'])<span>{{ $item['excerpt'] }}</span>@endif</a></li>@endforeach
                        </ul>
                    </section>
                @endforeach
            </div>
        </div>
    @endif
@endsection
