@extends('public.portal.page', ['section' => 'profil', 'mapView' => '679 60 480 320'])
@section('title', 'Struktur organisasi')
@section('heading', 'Struktur organisasi')

@section('body')
    <div class="pt-section">
        <div class="pt-wrap">
            @forelse ($people as $person)
                <div class="pt-org">
                    <div class="pt-org-top">
                        @if ($person['photo_url'])<img src="{{ $person['photo_url'] }}" alt="" width="96" height="96">@endif
                        <h2>{{ $person['name'] }}</h2>
                        <p>{{ $person['position'] }}</p>
                    </div>
                    @include('public.portal.organization-groups', ['groups' => $person['groups'], 'level' => 1])
                </div>
            @empty
                <p>Struktur organisasi belum diterbitkan.</p>
            @endforelse
        </div>
    </div>
@endsection
