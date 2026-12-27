@extends('public.portal.page', ['section' => 'layanan', 'mapView' => '655 350 360 240'])
@section('title', 'Akun pemohon')
@section('heading', 'Akun pemohon')

@php
    // Formulir masuk dan daftar berbagi nama isian, jadi galat dan isian lama hanya untuk formulir yang dikirim.
    $sent = old('formulir', 'masuk');
    $err = static fn (string $form, string $name): string => $sent === $form ? (string) $errors->first($name) : '';
    $was = static fn (string $form, string $name, ?string $default = ''): string => $sent === $form ? (string) old($name, $default) : (string) $default;
@endphp

@section('body')
    <div class="pt-section">
        <div class="pt-wrap">
            @if ($message)<p class="pt-result" role="status">{{ $message }}</p>@endif
            @if ($applicant)
                <form class="pt-form" method="post" action="{{ route('core.ptsp.account.profile') }}">
                    @csrf
                    @method('patch')
                    <input type="hidden" name="formulir" value="profil">
                    <h2>{{ $applicant['full_name'] }}</h2>
                    <p>Masuk dengan {{ $applicant['email'] }}. <a href="{{ route('administration.ptsp.public.index') }}">Lihat permohonan</a></p>
                    <div class="pt-below">
                        @include('public.portal.field', ['name' => 'full_name', 'label' => 'Nama', 'value' => $was('profil', 'full_name', $applicant['full_name']), 'error' => $err('profil', 'full_name'), 'attrs' => 'required maxlength="150" autocomplete="name"'])
                        @include('public.portal.field', ['name' => 'phone', 'label' => 'Nomor WhatsApp', 'type' => 'tel', 'value' => $was('profil', 'phone', $applicant['phone']), 'error' => $err('profil', 'phone'), 'attrs' => 'required maxlength="30" autocomplete="tel"'])
                        @include('public.portal.field', ['name' => 'applicant_type', 'label' => 'Anda sebagai', 'options' => $applicantTypes, 'value' => $was('profil', 'applicant_type', $applicant['applicant_type']), 'error' => $err('profil', 'applicant_type'), 'attrs' => 'required'])
                        @include('public.portal.field', ['name' => 'organization_name', 'label' => 'Instansi (bila ada)', 'value' => $was('profil', 'organization_name', $applicant['organization_name']), 'error' => $err('profil', 'organization_name'), 'attrs' => 'maxlength="180" autocomplete="organization"'])
                    </div>
                    <button class="pt-button" type="submit">Simpan</button>
                </form>
                <form class="pt-below-wide" method="post" action="{{ route('core.ptsp.account.logout') }}">
                    @csrf
                    <button class="pt-button pt-button-secondary" type="submit">Keluar</button>
                </form>
            @else
                <p class="pt-lead">Untuk alumni, instansi, dan warga yang sering mengurus surat.</p>
                <p>Guru, siswa, dan orang tua memakai <a href="{{ route('login') }}">akun sekolah</a>.</p>
                <div class="pt-halves pt-below-wide">
                    <section aria-labelledby="h-masuk">
                        <h2 id="h-masuk">Masuk</h2>
                        <form class="pt-form" method="post" action="{{ route('core.ptsp.account.login') }}">
                            @csrf
                            <input type="hidden" name="formulir" value="masuk">
                            @include('public.portal.field', ['id' => 'masuk-email', 'name' => 'email', 'label' => 'Email', 'type' => 'email', 'value' => $was('masuk', 'email'), 'error' => $err('masuk', 'email'), 'attrs' => 'required autocomplete="email"'])
                            @include('public.portal.field', ['id' => 'masuk-sandi', 'name' => 'password', 'label' => 'Kata sandi', 'type' => 'password', 'error' => $err('masuk', 'password'), 'attrs' => 'required autocomplete="current-password"'])
                            <button class="pt-button" type="submit">Masuk</button>
                        </form>
                        {{-- Kode pemulihan belum pernah terkirim ke pemohon, jadi formulirnya tidak ditawarkan di sini. --}}
                        <p class="pt-help pt-below">Lupa kata sandi? <a href="{{ route('core.school.public.contact') }}">Hubungi tata usaha</a>. Permohonan lama tetap bisa dilihat di <a href="{{ route('core.tracking.index') }}">Lacak berkas</a> dengan nomor dan PIN.</p>
                    </section>
                    <section aria-labelledby="h-daftar">
                        <h2 id="h-daftar">Buat akun</h2>
                        <form class="pt-form" method="post" action="{{ route('core.ptsp.account.register') }}">
                            @csrf
                            <input type="hidden" name="formulir" value="daftar">
                            @include('public.portal.field', ['id' => 'daftar-nama', 'name' => 'full_name', 'label' => 'Nama', 'value' => $was('daftar', 'full_name'), 'error' => $err('daftar', 'full_name'), 'attrs' => 'required maxlength="150" autocomplete="name"'])
                            @include('public.portal.field', ['id' => 'daftar-jenis', 'name' => 'applicant_type', 'label' => 'Anda sebagai', 'options' => $applicantTypes, 'value' => $was('daftar', 'applicant_type', $returnToTracer ? 'alumni' : ''), 'error' => $err('daftar', 'applicant_type'), 'attrs' => 'required'])
                            @include('public.portal.field', ['id' => 'daftar-telepon', 'name' => 'phone', 'label' => 'Nomor WhatsApp', 'type' => 'tel', 'value' => $was('daftar', 'phone'), 'error' => $err('daftar', 'phone'), 'attrs' => 'required maxlength="30" autocomplete="tel"'])
                            @include('public.portal.field', ['id' => 'daftar-instansi', 'name' => 'organization_name', 'label' => 'Instansi (bila ada)', 'value' => $was('daftar', 'organization_name'), 'error' => $err('daftar', 'organization_name'), 'attrs' => 'maxlength="180" autocomplete="organization"'])
                            @include('public.portal.field', ['id' => 'daftar-email', 'name' => 'email', 'label' => 'Email', 'type' => 'email', 'value' => $was('daftar', 'email'), 'error' => $err('daftar', 'email'), 'attrs' => 'required maxlength="150" autocomplete="email"'])
                            @include('public.portal.field', ['id' => 'daftar-sandi', 'name' => 'password', 'label' => 'Kata sandi', 'type' => 'password', 'help' => 'Paling sedikit 8 huruf atau angka.', 'error' => $err('daftar', 'password'), 'attrs' => 'required minlength="8" autocomplete="new-password"'])
                            @include('public.portal.field', ['id' => 'daftar-ulang', 'name' => 'password_confirmation', 'label' => 'Ulangi kata sandi', 'type' => 'password', 'error' => '', 'attrs' => 'required minlength="8" autocomplete="new-password"'])
                            <button class="pt-button" type="submit">Buat akun</button>
                        </form>
                    </section>
                </div>
            @endif
        </div>
    </div>
@endsection
