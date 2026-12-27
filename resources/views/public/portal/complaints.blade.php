@extends('public.portal.page', ['section' => 'layanan', 'mapView' => '655 350 360 240'])
@section('title', 'Penanganan aduan')
@section('heading', 'Penanganan aduan')

@section('body')
    <section class="pt-section" aria-labelledby="h-rekap">
        <div class="pt-wrap">
            @if ($totals['total'] === 0)
                <h2 id="h-rekap">Belum ada aduan yang tercatat</h2>
                <p>Bila ada yang perlu disampaikan, laporan boleh dikirim tanpa nama.</p>
            @else
                <h2 id="h-rekap" class="pt-statement">{{ $totals['total'] }} aduan masuk. {{ $totals['resolved'] }} sudah selesai, {{ $totals['in_progress'] }} masih ditangani.</h2>
                <table class="pt-table">
                    <thead><tr><th scope="col">Tentang</th><th scope="col">Masuk</th><th scope="col">Selesai</th></tr></thead>
                    <tbody>
                        @foreach ($categories as $category)
                            <tr><th scope="row">{{ $category['label'] }}</th><td>{{ $category['total'] }}</td><td>{{ $category['resolved'] }}</td></tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
            <p class="pt-actions"><a class="pt-button" href="{{ route('homeroom.complaints.public.create') }}">Lapor atau mengadu</a></p>
        </div>
    </section>

    @if ($stories !== [])
        <section class="pt-section pt-tint" aria-labelledby="h-hasil">
            <div class="pt-wrap">
                <h2 id="h-hasil">Yang sudah ditindaklanjuti</h2>
                <ul class="pt-history">
                    @foreach ($stories as $story)
                        <li><b>{{ $story['category'] }}</b>@if ($story['closed_at'])<span>{{ $story['closed_at'] }}</span>@endif<p>{{ $story['summary'] }}</p></li>
                    @endforeach
                </ul>
            </div>
        </section>
    @endif
@endsection
