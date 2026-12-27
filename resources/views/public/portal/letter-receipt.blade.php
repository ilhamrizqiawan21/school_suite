@extends('public.portal.page', ['section' => 'layanan', 'mapView' => '655 350 360 240'])
@section('title', 'Tanda terima surat')
@section('heading', 'Tanda terima surat')

@section('body')
    <section class="pt-section" aria-labelledby="h-surat">
        <div class="pt-wrap">
            <h2 id="h-surat">{{ $secret ? 'Surat sudah diterima' : $status }}</h2>
            @if (! $secret)<p>Nomor pengajuan <b>{{ $ticketCode }}</b></p>@endif
            @include('public.portal.receipt-stub')
            <dl class="pt-identity pt-below pt-narrow">
                @foreach ($rows as $label => $value)<div><dt>{{ $label }}</dt><dd>{{ $value }}</dd></div>@endforeach
            </dl>
            <p class="pt-actions">
                <a class="pt-button" href="{{ route('administration.external-letters.receipt.pdf', $ticketCode) }}" target="_blank" rel="noopener">Unduh tanda terima (PDF)</a>
                <a class="pt-button pt-button-secondary" href="{{ route('administration.external-letters.create') }}">Kirim surat lain</a>
            </p>
        </div>
    </section>
@endsection
