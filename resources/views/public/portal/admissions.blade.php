@extends('public.portal.page', ['section' => 'spmb', 'mapView' => '760 440 390 260'])
@section('title', 'Penerimaan siswa baru')
@section('heading', 'Penerimaan siswa baru')

@section('body')
    @if ($closed)
        <div class="pt-section"><div class="pt-wrap"><p class="pt-lead">Pendaftaran lewat situs ini sedang ditutup.</p><p>{{ $closed }}</p></div></div>
    @endif
    @forelse ($periods as $period)
        <section class="pt-section pt-ticket" aria-labelledby="h-periode-{{ $loop->index }}">
            <div class="pt-wrap pt-columns">
                <div>
                    <p>{{ $period['name'] }}</p>
                    <h2 id="h-periode-{{ $loop->index }}">{{ $period['headline'] }}</h2>
                    @if ($period['note'])<p class="pt-ticket-summary">{{ $period['note'] }}</p>@endif
                    <p class="pt-actions">
                        @if ($period['open'] && ! $closed)<a class="pt-button" href="{{ route('public.admissions.form') }}">Isi formulir</a>@endif
                        <a class="pt-button @if ($period['open'] && ! $closed) pt-button-secondary @endif" href="{{ route('public.admissions.status') }}">Cek status pendaftaran</a>
                    </p>
                </div>
                <div>
                    <h3>Jadwal</h3>
                    <ol class="pt-route">
                        @foreach ($period['stages'] as $stage)
                            <li @if ($stage['current']) aria-current="step" @endif><b>{{ $stage['label'] }}</b><span>{{ $stage['dates'] ?? 'Tanggal belum ditetapkan' }}</span></li>
                        @endforeach
                    </ol>
                </div>
            </div>
        </section>
        @if ($period['tracks'] !== [])
            <section class="pt-section pt-tint" aria-labelledby="h-jalur-{{ $loop->index }}">
                <div class="pt-wrap pt-columns">
                    <div>
                        <h2 id="h-jalur-{{ $loop->index }}">Jalur pendaftaran</h2>
                        <table class="pt-table">
                            <thead><tr><th scope="col">Jalur</th><th scope="col">Kuota</th></tr></thead>
                            <tbody>
                                @foreach ($period['tracks'] as $track)
                                    <tr>
                                        <th scope="row"><b>{{ $track['name'] }}</b>@if ($period['shared_requirements'] === null && $track['requirements'] !== [])<span class="pt-table-note">{{ implode(', ', $track['requirements']) }}</span>@endif</th>
                                        <td>{{ $track['quota'] > 0 ? $track['quota'] : 'Belum ditetapkan' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    @if ($period['shared_requirements'])
                        <div>
                            <h2>Berkas</h2>
                            <p>{{ count($period['tracks']) > 1 ? 'Sama untuk semua jalur.' : 'Siapkan sebelum mengisi formulir.' }} PDF atau foto, paling besar 5 MB.</p>
                            <ul class="pt-bullets pt-below">
                                @foreach ($period['shared_requirements'] as $requirement)<li>{{ $requirement }}</li>@endforeach
                            </ul>
                        </div>
                    @endif
                </div>
            </section>
        @endif
    @empty
        <section class="pt-section" aria-labelledby="h-kosong">
            <div class="pt-wrap">
                <h2 id="h-kosong" class="pt-statement">Belum ada jadwal pendaftaran</h2>
                <p>Jadwal, jalur, dan syaratnya akan tampil di sini setelah ditetapkan sekolah.</p>
                <p class="pt-actions"><a class="pt-button pt-button-secondary" href="{{ route('public.admissions.status') }}">Cek status pendaftaran</a></p>
            </div>
        </section>
    @endforelse
@endsection
