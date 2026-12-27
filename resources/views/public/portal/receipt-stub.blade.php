{{-- Nomor dan PIN; PIN hanya ada tepat setelah pengajuan dikirim. --}}
@if ($secret)
    <dl class="pt-stub">
        <div><dt>Nomor pengajuan</dt><dd>{{ $ticketCode }}</dd></div>
        <div><dt>PIN</dt><dd>{{ $secret }}</dd></div>
    </dl>
    <p>Catat atau foto keduanya sekarang. PIN tidak ditampilkan lagi.</p>
@endif
