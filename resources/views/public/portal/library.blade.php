@extends('public.portal.page', ['section' => 'perpustakaan', 'mapView' => '330 95 390 260'])
@section('title', 'Perpustakaan')
@section('heading', 'Perpustakaan')

@section('body')
    <div class="pt-section">
        <div class="pt-wrap">
            @if ($categories === [])
                <p class="pt-lead">Katalog buku belum diterbitkan.</p>
                <p>Tanyakan bukunya langsung ke pustakawan.</p>
            @else
                <form class="pt-finder" method="get" action="{{ route('library.index') }}" role="search">
                    <div class="pt-field">
                        <label for="cari-buku">Judul, pengarang, atau penerbit</label>
                        <input id="cari-buku" type="search" name="q" value="{{ $filters['search'] }}" maxlength="150" autocomplete="off">
                    </div>
                    @if (count($categories) > 1)
                        <div class="pt-field">
                            <label for="kategori-buku">Jenis</label>
                            <select id="kategori-buku" name="kategori">
                                <option value="">Semua</option>
                                @foreach ($categories as $value => $label)<option value="{{ $value }}" @selected($filters['category'] === $value)>{{ $label }}</option>@endforeach
                            </select>
                        </div>
                    @endif
                    <label class="pt-check"><input type="checkbox" name="ada" value="1" @checked($filters['available'])>Hanya yang bisa dipinjam sekarang</label>
                    <button class="pt-button" type="submit">Cari</button>
                </form>
                <p class="pt-count" role="status">
                    @if ($page->total() === 0)Tidak ada buku yang cocok.
                    @else{{ $page->total() }} judul{{ $filtered ? ' cocok' : '' }}.
                    @endif
                    @if ($filtered)<a href="{{ route('library.index') }}">Tampilkan semua</a>@endif
                </p>
                @if ($page->total() === 0)
                    <p>Bukunya belum ada di sini? <a href="{{ route('library.proposals') }}">Usulkan ke perpustakaan</a>.</p>
                @endif
                <ul class="pt-books">
                    @foreach ($page as $book)
                        @php($printed = $book['format'] !== 'ebook')
                        <li>
                            <a href="{{ route('library.book', $book['id']) }}">
                                <span @class(['pt-call', 'pt-call-none' => ! ($printed && $book['shelf_location'])])>@if ($printed && $book['shelf_location'])<small>Rak</small> {{ $book['shelf_location'] }}@else{{ $printed ? 'Rak belum dicatat' : 'E-book' }}@endif</span>
                                <span class="pt-book-title"><b>{{ $book['title'] }}</b>@if ($book['author'])<span>{{ $book['author'] }}</span>@endif</span>
                                <span @class(['pt-stock', 'pt-stock-out' => $printed && $book['available_copies'] < 1])>{{ match (true) {
                                    ! $printed => $book['ebook_url'] ? 'Bisa dibuka' : 'Berkas belum tersedia',
                                    $book['available_copies'] > 0 => 'Ada '.$book['available_copies'].' dari '.$book['total_copies'],
                                    $book['total_copies'] > 0 => 'Sedang dipinjam',
                                    default => 'Belum ada bukunya',
                                } }}</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
                @if ($page->hasPages())
                    <nav class="pt-pages" aria-label="Halaman katalog">
                        @if ($page->previousPageUrl())<a href="{{ $page->previousPageUrl() }}" rel="prev">Sebelumnya</a>@endif
                        <span>Halaman {{ $page->currentPage() }} dari {{ $page->lastPage() }}</span>
                        @if ($page->nextPageUrl())<a href="{{ $page->nextPageUrl() }}" rel="next">Berikutnya</a>@endif
                    </nav>
                @endif
            @endif
        </div>
    </div>
@endsection
