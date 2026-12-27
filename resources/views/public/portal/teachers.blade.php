@extends('public.portal.page', ['section' => 'profil', 'mapView' => '679 60 480 320'])
@section('title', 'Guru dan staf')
@section('heading', 'Guru dan staf')

@section('body')
    <div class="pt-section">
        <div class="pt-wrap">
            @if ($total === 0)
                <p>Daftar guru dan staf belum diterbitkan.</p>
            @else
                <form class="pt-search" method="get" action="{{ route('core.public.teachers') }}" role="search">
                    <label for="cari-guru">Nama atau mata pelajaran</label>
                    <div>
                        <input id="cari-guru" type="search" name="q" value="{{ $search }}" autocomplete="off">
                        <button class="pt-button" type="submit">Cari</button>
                    </div>
                </form>
                <p class="pt-count" role="status">
                    @if ($search === ''){{ $total }} orang
                    @elseif ($teachers === [])Tidak ada yang cocok dengan “{{ $search }}”. <a href="{{ route('core.public.teachers') }}">Tampilkan semua</a>
                    @else{{ count($teachers) }} dari {{ $total }} orang. <a href="{{ route('core.public.teachers') }}">Tampilkan semua</a>
                    @endif
                </p>
                @if ($teachers !== [])
                    <ul class="pt-register">
                        @foreach ($teachers as $teacher)
                            <li><b>{{ $teacher['name'] }}</b>@if ($teacher['subject'])<span>{{ $teacher['subject'] }}</span>@endif</li>
                        @endforeach
                    </ul>
                @endif
            @endif
        </div>
    </div>
@endsection
