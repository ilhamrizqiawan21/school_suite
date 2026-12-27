@extends('public.portal.page', ['section' => 'layanan', 'mapView' => '655 350 360 240'])
@section('title', 'Verifikasi dokumen')
@section('heading', 'Verifikasi dokumen')

@section('body')
    <div class="pt-section">
        <div class="pt-wrap pt-halves">
            <section aria-labelledby="h-dokumen">
                <h2 id="h-dokumen">Surat, ijazah, atau legalisir</h2>
                @include('public.portal.verification-result', ['result' => $documentResult])
                <form class="pt-form" method="post" action="{{ route('core.verification.check') }}">
                    @csrf
                    <input type="hidden" name="mode" value="document">
                    @error('code')<p class="pt-problem" id="masalah-kode" role="alert">Isi kode verifikasi atau nomor dokumennya.</p>@enderror
                    <div class="pt-field">
                        <label for="kode">Kode verifikasi atau nomor dokumen</label>
                        <input id="kode" name="code" value="{{ old('code', $code) }}" required maxlength="100" autocomplete="off" spellcheck="false" @error('code') aria-describedby="masalah-kode" @enderror>
                    </div>
                    <button class="pt-button" type="submit">Periksa dokumen</button>
                </form>
            </section>
            <section aria-labelledby="h-siswa">
                <h2 id="h-siswa">Status siswa atau alumni</h2>
                @include('public.portal.verification-result', ['result' => $studentResult])
                <form class="pt-form" method="post" action="{{ route('core.verification.check') }}">
                    @csrf
                    <input type="hidden" name="mode" value="student">
                    @if ($errors->hasAny(['nisn', 'name']))<p class="pt-problem" id="masalah-siswa" role="alert">Isi NISN dan nama siswa, paling sedikit tiga huruf.</p>@endif
                    <div class="pt-field">
                        <label for="nisn">NISN</label>
                        <input id="nisn" name="nisn" value="{{ old('nisn') }}" required maxlength="30" inputmode="numeric" autocomplete="off" @if ($errors->hasAny(['nisn', 'name'])) aria-describedby="masalah-siswa" @endif>
                    </div>
                    <div class="pt-field">
                        <label for="nama">Nama siswa</label>
                        <input id="nama" name="name" value="{{ old('name') }}" required minlength="3" maxlength="120" autocomplete="off" @if ($errors->hasAny(['nisn', 'name'])) aria-describedby="masalah-siswa" @endif>
                    </div>
                    <button class="pt-button" type="submit">Periksa status</button>
                </form>
            </section>
        </div>
    </div>
@endsection
