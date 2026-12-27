@extends('public.portal.page')
@section('title', $book['title'])

@section('body')
    <div class="pt-wrap pt-back"><a href="{{ route('library.index') }}">Kembali ke katalog</a></div>
    <div class="pt-section">
        <div class="pt-wrap pt-columns">
            <div>
                <h1 class="pt-book-heading">{{ $book['title'] }}</h1>
                @if ($book['author'])<p class="pt-lead">{{ $book['author'] }}</p>@endif
                @if ($book['description'])<p class="pt-below pt-narrow">{!! nl2br(e($book['description'])) !!}</p>@endif
                <dl class="pt-identity pt-below-wide pt-narrow">
                    @foreach (array_filter(['Jenis' => $category, 'Penerbit' => $book['publisher'], 'Tahun terbit' => $book['publish_year'], 'Kode buku' => $book['code']]) as $label => $value)
                        <div><dt>{{ $label }}</dt><dd>{{ $value }}</dd></div>
                    @endforeach
                </dl>
            </div>
            <section class="pt-shelf" aria-labelledby="h-rak">
                @if ($errors->any())<p class="pt-result pt-result-bad" role="alert">{{ $errors->first() }}</p>@endif
                @if ($message)<p class="pt-result" role="status">{{ $message }}</p>@endif
                @if ($printed)
                    <h2 id="h-rak">{{ $book['shelf_location'] ? 'Rak '.$book['shelf_location'] : 'Buku cetak' }}</h2>
                    <p>
                        @if ($book['available_copies'] > 0)
                            Ada {{ $book['available_copies'] }} dari {{ $book['total_copies'] }} buku.
                        @elseif ($book['total_copies'] > 0)
                            Semua bukunya sedang dipinjam atau dipesan.
                        @else
                            Belum ada bukunya di rak.
                        @endif
                    </p>
                @else
                    <h2 id="h-rak">E-book</h2>
                @endif
                @if ($loan)
                    <dl class="pt-stub pt-stub-single"><div><dt>{{ $loan['status'] === 'reserved' ? 'Kode pesanan' : 'Kode pinjaman' }}</dt><dd>{{ $loan['code'] }}</dd></div></dl>
                    <p>{{ $loan['note'] }}</p>
                @elseif ($closed)
                    <p class="pt-below">{{ $closed }}</p>
                @elseif ($canReserve)
                    <form class="pt-below" method="post" action="{{ route('library.book.reserve', $book['id']) }}">
                        @csrf
                        <button class="pt-button" type="submit">Pesan buku ini</button>
                    </form>
                @elseif ($offerLogin)
                    <p class="pt-below">Siswa bisa memesan dari sini, lalu mengambilnya di perpustakaan.</p>
                    <p class="pt-actions"><a class="pt-button" href="{{ route('login') }}">Masuk untuk memesan</a></p>
                @endif
                @if ($book['ebook_url'])
                    <p class="pt-actions"><a @class(['pt-button', 'pt-button-secondary' => $printed]) href="{{ $book['ebook_url'] }}" @unless ($book['has_ebook_file']) target="_blank" rel="noopener noreferrer" @endunless>{{ $book['has_ebook_file'] ? 'Unduh e-book (PDF)' : 'Buka e-book' }}</a></p>
                @elseif (! $printed)
                    <p>Berkasnya belum tersedia.</p>
                @endif
            </section>
        </div>
    </div>
@endsection
