@extends('public.portal.page', ['section' => 'layanan', 'mapView' => '655 350 360 240'])
@section('title', 'Permohonan surat')
@section('heading', 'Permohonan surat')

@section('body')
    <section class="pt-section pt-ticket" aria-labelledby="h-status">
        <div class="pt-wrap pt-columns">
            <div>
                <p>{{ $service }}, nomor <b>{{ $ticketCode }}</b></p>
                <h2 id="h-status">{{ $status }}</h2>
                @if ($errors->any())<p class="pt-problem" role="alert">{{ $errors->first() }}</p>@endif
                @if ($note)<p class="pt-ticket-summary">Catatan petugas: {{ $note }}</p>@endif
                @include('public.portal.receipt-stub')
                @if ($results !== [])
                    <h3>Surat jadi</h3>
                    <ul class="pt-files">
                        @foreach ($results as $document)
                            <li><a class="pt-file-link" href="{{ route('administration.ptsp.public.document', [$ticketCode, $document['id']]) }}">Unduh {{ $document['name'] }}</a>@if ($document['number'])<span>Nomor {{ $document['number'] }}</span>@endif</li>
                        @endforeach
                    </ul>
                @endif
                <p class="pt-actions">
                    @if ($canRevise)<a class="pt-button" href="{{ route('administration.ptsp.public.revision', $ticketCode) }}">Perbaiki permohonan</a>@endif
                    <a class="pt-button pt-button-secondary" href="{{ route('administration.ptsp.public.receipt.pdf', $ticketCode) }}" target="_blank" rel="noopener">Unduh tanda terima (PDF)</a>
                </p>
                <dl class="pt-identity pt-below-wide">
                    @foreach ($rows as $label => $value)<div><dt>{{ $label }}</dt><dd>{{ $value }}</dd></div>@endforeach
                </dl>
                @if ($attachments !== [])
                    <h3>Berkas yang Anda kirim</h3>
                    <ul class="pt-files">
                        @foreach ($attachments as $document)
                            <li><a class="pt-file-link" href="{{ route('administration.ptsp.public.document', [$ticketCode, $document['id']]) }}">{{ $document['name'] }}</a></li>
                        @endforeach
                    </ul>
                @endif
                @if ($canCancel)
                    <details class="pt-more">
                        <summary>Batalkan permohonan</summary>
                        <form class="pt-form" method="post" action="{{ route('administration.ptsp.public.cancel', $ticketCode) }}">
                            @csrf
                            <p>Permohonan yang dibatalkan tidak bisa dibuka lagi. Anda perlu mengajukan dari awal.</p>
                            @include('public.portal.field', ['name' => 'reason', 'label' => 'Alasan (bila ada)', 'attrs' => 'maxlength="1000" autocomplete="off"'])
                            <button class="pt-button pt-button-secondary" type="submit">Ya, batalkan</button>
                        </form>
                    </details>
                @endif
            </div>
            @if ($timeline !== [])
                <div>
                    <h3>Perjalanan berkas</h3>
                    <ol class="pt-route">
                        @foreach ($timeline as $step)
                            <li @if ($loop->last) aria-current="step" @endif><b>{{ $step['status'] }}</b>@if ($step['at'])<span>{{ $step['at'] }}</span>@endif</li>
                        @endforeach
                    </ol>
                </div>
            @endif
        </div>
    </section>
@endsection
