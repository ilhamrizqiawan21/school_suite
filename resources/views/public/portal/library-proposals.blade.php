@extends('public.portal.page', ['section' => 'perpustakaan', 'mapView' => '330 95 390 260'])
@section('title', 'Usulkan buku')
@section('heading', 'Usulkan buku')

@section('body')
    <div class="pt-section">
        <div class="pt-wrap">
            @if ($message)<p class="pt-result" role="status">Usulan sudah dikirim ke perpustakaan.</p>@endif
            @if ($errors->has('service'))<p class="pt-result pt-result-bad" role="alert">{{ $errors->first('service') }}</p>@endif
            @if (! $signedIn)
                <p class="pt-lead">Usulan dikirim dengan akun sekolah.</p>
                <p>Dengan begitu pustakawan tahu siapa yang membutuhkan bukunya, dan Anda bisa melihat keputusannya di sini.</p>
                <p class="pt-actions"><a class="pt-button" href="{{ route('login') }}">Masuk</a></p>
            @else
                <div class="pt-columns">
                    @if ($closed)
                        <div><p class="pt-lead">Usulan sedang tidak diterima.</p><p>{{ $closed }}</p></div>
                    @else
                        <form class="pt-form" method="post" action="{{ route('library.procurement.store') }}">
                            @csrf
                            @include('public.portal.field', ['name' => 'title', 'label' => 'Judul buku', 'value' => old('title'), 'attrs' => 'required maxlength="200" autocomplete="off"'])
                            @include('public.portal.field', ['name' => 'author', 'label' => 'Pengarang (bila tahu)', 'value' => old('author'), 'attrs' => 'maxlength="150" autocomplete="off"'])
                            @include('public.portal.field', ['name' => 'publisher', 'label' => 'Penerbit (bila tahu)', 'value' => old('publisher'), 'attrs' => 'maxlength="150" autocomplete="off"'])
                            <div class="pt-field">
                                <label for="reason">Dipakai untuk apa?</label>
                                <textarea id="reason" name="reason" rows="4" required maxlength="1500" @error('reason') aria-invalid="true" aria-describedby="reason-galat" @enderror>{{ old('reason') }}</textarea>
                                @error('reason')<p class="pt-error" id="reason-galat">{{ $message }}</p>@enderror
                            </div>
                            @include('public.portal.field', ['name' => 'estimated_copies', 'label' => 'Perlu berapa buku?', 'type' => 'number', 'value' => old('estimated_copies', 1), 'attrs' => 'required min="1" max="100" inputmode="numeric"'])
                            <button class="pt-button" type="submit">Kirim usulan</button>
                        </form>
                    @endif
                    @if ($proposals !== [])
                        <section aria-labelledby="h-usulan">
                            <h2 id="h-usulan">Usulan Anda</h2>
                            <ul class="pt-history">
                                @foreach ($proposals as $proposal)
                                    <li><b>{{ $proposal['title'] }}</b>@if ($proposal['author'])<span>{{ $proposal['author'] }}</span>@endif<span>{{ $proposal['status'] }}</span>@if ($proposal['note'])<span>Catatan pustakawan: {{ $proposal['note'] }}</span>@endif</li>
                                @endforeach
                            </ul>
                        </section>
                    @endif
                </div>
            @endif
        </div>
    </div>
@endsection
