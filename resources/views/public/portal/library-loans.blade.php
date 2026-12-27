@extends('public.portal.page', ['section' => 'perpustakaan', 'mapView' => '330 95 390 260'])
@section('title', 'Pinjaman dan bebas pustaka')
@section('heading', 'Pinjaman buku')

@section('body')
    <div class="pt-section">
        <div class="pt-wrap">
            @if ($errors->any())<p class="pt-result pt-result-bad" role="alert">{{ $errors->first() }}</p>@endif
            @if ($message)<p class="pt-result" role="status">{{ $message }}</p>@endif
            @if (! $signedIn)
                <p class="pt-lead">Masuk dengan akun sekolah untuk melihat pinjaman.</p>
                <p>Siswa dan orang tua juga bisa membuat surat bebas pustaka di halaman ini.</p>
                <p class="pt-actions"><a class="pt-button" href="{{ route('login') }}">Masuk</a></p>
            @elseif ($students === [])
                <p class="pt-lead">Akun ini tidak terhubung dengan data siswa.</p>
                <p>Pinjaman guru, staf, dan tamu dicatat langsung oleh pustakawan.</p>
            @endif
            @foreach ($students as $student)
                <section class="pt-step pt-loans" aria-labelledby="siswa-{{ $student['id'] }}">
                    <h2 id="siswa-{{ $student['id'] }}">{{ $student['name'] }}</h2>
                    <div>
                        @if ($student['active'] === [])
                            <p class="pt-lead">Tidak ada buku yang sedang dipinjam.</p>
                        @else
                            <ul class="pt-history">
                                @foreach ($student['active'] as $loan)
                                    <li><b><a href="{{ $loan['book_url'] }}">{{ $loan['title'] }}</a></b><span @class(['pt-error' => $loan['late']])>{{ $loan['note'] }}</span><span>Kode {{ $loan['code'] }}</span></li>
                                @endforeach
                            </ul>
                        @endif

                        <h3>Surat bebas pustaka</h3>
                        @if ($student['letter'] && $student['outstanding'] === 0)
                            <p>Surat {{ $student['letter']['code'] }}, dibuat {{ $student['letter']['date'] }}.</p>
                            <p class="pt-actions"><a class="pt-button pt-button-secondary" href="{{ $student['letter']['url'] }}">Unduh surat (PDF)</a></p>
                        @elseif ($student['outstanding'] > 0)
                            <p>Bisa dibuat setelah {{ $student['outstanding'] }} buku di atas selesai dikembalikan.</p>
                        @elseif ($closed)
                            <p>{{ $closed }}</p>
                        @else
                            <p>Menyatakan tidak ada buku perpustakaan yang belum kembali.</p>
                            <form class="pt-actions" method="post" action="{{ route('library.clearance.store') }}">
                                @csrf
                                <input type="hidden" name="student_id" value="{{ $student['id'] }}">
                                <button class="pt-button" type="submit">Buat surat</button>
                            </form>
                        @endif

                        @if ($student['returned'] !== [])
                            <details class="pt-more">
                                <summary>Yang sudah dikembalikan</summary>
                                <ul class="pt-history">
                                    @foreach ($student['returned'] as $loan)<li><b>{{ $loan['title'] }}</b><span>{{ $loan['note'] }}</span></li>@endforeach
                                </ul>
                            </details>
                        @endif
                    </div>
                </section>
            @endforeach
        </div>
    </div>
@endsection
