@extends('public.portal.page', ['section' => 'layanan', 'mapView' => '655 350 360 240'])
@section('title', 'Lacak berkas')
@section('heading', 'Lacak berkas')

@php
    $message = $errors->first('code') ?: $errors->first('verification_secret') ?: $problem;
@endphp

@section('body')
    @if ($ticket)
        <section class="pt-section pt-ticket" aria-labelledby="h-status">
            <div class="pt-wrap pt-columns">
                <div>
                    <p>{{ $ticket['service'] }}, nomor <b>{{ $ticket['code'] }}</b></p>
                    <h2 id="h-status">{{ $ticket['status'] }}</h2>
                    @if ($ticket['summary'])<p class="pt-ticket-summary">{{ $ticket['summary'] }}</p>@endif
                    @if ($ticket['agenda'])<p>Nomor agenda tata usaha: {{ $ticket['agenda'] }}</p>@endif
                    @if ($ticket['revision_url'] || $ticket['receipt_url'])
                        <p class="pt-actions">
                            @if ($ticket['revision_url'])<a class="pt-button" href="{{ $ticket['revision_url'] }}">Perbaiki pengajuan</a>@endif
                            @if ($ticket['receipt_url'])<a class="pt-button pt-button-secondary" href="{{ $ticket['receipt_url'] }}">Lihat tanda terima</a>@endif
                        </p>
                    @endif
                    @if ($ticket['documents'] !== [])
                        <h3>Berkas</h3>
                        <ul class="pt-files">
                            @foreach ($ticket['documents'] as $document)
                                <li>{{ $document['name'] }}@if ($document['number'])<span>Nomor {{ $document['number'] }}</span>@endif</li>
                            @endforeach
                        </ul>
                    @endif
                </div>
                @if ($ticket['timeline'] !== [])
                    <div>
                        <h3>Perjalanan berkas</h3>
                        <ol class="pt-route">
                            @foreach ($ticket['timeline'] as $step)
                                <li @if ($loop->last) aria-current="step" @endif><b>{{ $step['status'] }}</b>@if ($step['at'])<span>{{ $step['at'] }}</span>@endif</li>
                            @endforeach
                        </ol>
                    </div>
                @endif
            </div>
        </section>
    @endif

    <div @class(['pt-section', 'pt-tint' => $ticket])>
        <div class="pt-wrap">
            <form class="pt-form" method="post" action="{{ route('core.tracking.lookup') }}">
                @csrf
                @if ($ticket)<h2>Lacak nomor lain</h2>@endif
                @if ($message)<p class="pt-problem" id="masalah-lacak" role="alert">{{ $message }}</p>@endif
                <div class="pt-field">
                    <label for="nomor">Nomor pengajuan</label>
                    <input id="nomor" name="code" value="{{ $ticket ? '' : old('code', $code) }}" required maxlength="40" autocomplete="off" autocapitalize="characters" spellcheck="false" @if ($message) aria-describedby="masalah-lacak" @endif>
                </div>
                <div class="pt-field">
                    <label for="pin">PIN</label>
                    <input id="pin" name="verification_secret" maxlength="80" autocomplete="off" spellcheck="false" @if ($message) aria-describedby="masalah-lacak" @endif>
                </div>
                <button class="pt-button" type="submit">Lacak</button>
                <p class="pt-help">Nomor dan PIN tertulis di tanda terima saat Anda mengirim pengajuan. Bila PIN hilang, <a href="{{ route('core.school.public.contact') }}">hubungi tata usaha</a>.</p>
            </form>
        </div>
    </div>
@endsection
