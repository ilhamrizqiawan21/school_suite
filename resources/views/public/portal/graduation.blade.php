@extends('public.portal.page', ['section' => 'layanan', 'mapView' => '655 350 360 240'])
@section('title', 'Cek kelulusan')
@section('heading', 'Cek kelulusan')

@section('body')
    @if ($record)
        <section class="pt-section pt-ticket" aria-labelledby="h-hasil">
            <div class="pt-wrap">
                <p class="pt-lead">{{ $record['name'] }}</p>
                <h2 id="h-hasil">{{ $record['passed'] ? 'Lulus' : 'Tidak lulus' }}</h2>
                <p class="pt-ticket-summary">{{ $record['batch'] }}@unless ($record['passed']). Temui wali kelas untuk membicarakan langkah berikutnya.@endunless</p>
                <dl class="pt-identity pt-below pt-narrow">
                    @foreach ($record['rows'] as $label => $value)<div><dt>{{ $label }}</dt><dd>{{ $value }}</dd></div>@endforeach
                </dl>
                <p class="pt-actions">
                    @if ($record['has_letter'])<a class="pt-button" href="{{ route('academic.graduation.public.skl', $record['id']) }}">Unduh surat keterangan lulus</a>@endif
                    <a class="pt-button pt-button-secondary" href="{{ route('academic.graduation.public.index') }}">Cek siswa lain</a>
                </p>
            </div>
        </section>
    @elseif ($closed)
        <div class="pt-section"><div class="pt-wrap"><p class="pt-lead">Layanan ini sedang ditutup.</p><p>{{ $closed }}</p></div></div>
    @elseif (! $open)
        <section class="pt-section pt-ticket" aria-labelledby="h-jadwal">
            <div class="pt-wrap">
                @if ($releaseAt)
                    <p>{{ $title }} dibuka pada</p>
                    <h2 id="h-jadwal">{{ $releaseAt }}</h2>
                    <p>Siapkan NISN dan PIN kelulusan dari sekolah, lalu buka halaman ini lagi.</p>
                @else
                    <h2 id="h-jadwal" class="pt-statement">Belum ada pengumuman kelulusan</h2>
                    <p>Jadwalnya akan tampil di sini setelah ditetapkan sekolah.</p>
                @endif
            </div>
        </section>
    @else
        <div class="pt-section">
            <div class="pt-wrap">
                <form class="pt-form" method="post" action="{{ route('academic.graduation.public.check') }}">
                    @csrf
                    <h2>{{ $title }}</h2>
                    @if ($problem)<p class="pt-problem" role="alert">{{ $problem }}</p>@endif
                    @include('public.portal.field', ['name' => 'nisn', 'label' => 'NISN', 'value' => old('nisn'), 'attrs' => 'required inputmode="numeric" maxlength="30" autocomplete="off"'])
                    @include('public.portal.field', ['name' => 'pin', 'label' => 'PIN kelulusan', 'help' => 'PIN diberikan oleh sekolah kepada siswa.', 'attrs' => (auth()->check() ? '' : 'required ').'maxlength="20" autocomplete="off" spellcheck="false"'])
                    <button class="pt-button" type="submit">Lihat hasil</button>
                </form>
            </div>
        </div>
    @endif
@endsection
