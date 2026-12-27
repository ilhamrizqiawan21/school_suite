@extends('public.portal.page', ['section' => 'perpustakaan', 'mapView' => '330 95 390 260'])
@section('title', 'Buku tamu perpustakaan')
@section('heading', 'Buku tamu')

@section('body')
    <div class="pt-section">
        <div class="pt-wrap">
            @if ($message)<p class="pt-result" role="status">{{ $message }}</p>@endif
            @if ($errors->has('service'))<p class="pt-result pt-result-bad" role="alert">{{ $errors->first('service') }}</p>@endif
            @if ($closed)
                <p class="pt-lead">Buku tamu sedang ditutup.</p>
                <p>{{ $closed }}</p>
            @else
                <form class="pt-form" method="post" action="{{ route('library.visits.store') }}">
                    @csrf
                    <p class="pt-lead">Isi saat Anda datang ke perpustakaan.</p>
                    @include('public.portal.field', ['name' => 'visitor_name', 'label' => 'Nama', 'value' => old('visitor_name', $visitor['name']), 'attrs' => 'required maxlength="150" autocomplete="name"'])
                    @include('public.portal.field', ['name' => 'visitor_role', 'label' => 'Anda sebagai', 'options' => ['student' => 'Siswa', 'teacher' => 'Guru atau staf', 'guest' => 'Tamu'], 'value' => old('visitor_role', $visitor['role']), 'attrs' => 'required'])
                    @include('public.portal.field', ['name' => 'visitor_identifier', 'label' => 'Kelas atau asal instansi (bila ada)', 'value' => old('visitor_identifier'), 'attrs' => 'maxlength="60" autocomplete="off"'])
                    @include('public.portal.field', ['name' => 'purpose', 'label' => 'Keperluan', 'value' => old('purpose'), 'attrs' => 'required maxlength="180" autocomplete="off"'])
                    <button class="pt-button" type="submit">Catat kunjungan</button>
                </form>
            @endif
        </div>
    </div>
@endsection
