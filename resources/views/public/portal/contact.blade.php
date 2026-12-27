@extends('public.portal.page', ['mapView' => '680 508 340 152'])
@section('title', 'Kontak')
@section('heading', 'Kontak')

@section('body')
    <div class="pt-section">
        <div class="pt-wrap">
            @if ($contact === [])
                <p>Alamat dan kontak sekolah belum diterbitkan.</p>
            @else
                <dl class="pt-reach">
                    @if (isset($contact['address']) || isset($contact['map_url']))
                        <div>
                            <dt>Alamat</dt>
                            <dd>
                                {{ $contact['address'] ?? '' }}
                                @isset($contact['map_url'])<a href="{{ $contact['map_url'] }}">Buka peta</a>@endisset
                            </dd>
                        </div>
                    @endif
                    @isset($contact['phone'])<div><dt>Telepon</dt><dd><a href="{{ $contact['phone_url'] }}">{{ $contact['phone'] }}</a></dd></div>@endisset
                    @isset($contact['whatsapp_url'])<div><dt>WhatsApp</dt><dd><a href="{{ $contact['whatsapp_url'] }}">Kirim pesan</a></dd></div>@endisset
                    @isset($contact['email'])<div><dt>Surel</dt><dd><a href="mailto:{{ $contact['email'] }}">{{ $contact['email'] }}</a></dd></div>@endisset
                    @isset($contact['service_hours'])<div><dt>Jam layanan</dt><dd>{{ $contact['service_hours'] }}</dd></div>@endisset
                    @isset($contact['holiday_notice'])<div><dt>Hari libur</dt><dd>{{ $contact['holiday_notice'] }}</dd></div>@endisset
                </dl>
            @endif
        </div>
    </div>
    <section class="pt-section pt-tint" aria-labelledby="h-datang">
        <div class="pt-wrap">
            <h2 id="h-datang">Tanpa perlu datang</h2>
            <ul class="pt-tasks">
                <li><a href="{{ route('core.public.services') }}"><b>Lihat semua layanan</b><span>Izin, surat, legalisir, dan lainnya</span></a></li>
                <li><a href="{{ route('core.tracking.index') }}"><b>Lacak berkas</b><span>Pantau pengajuan yang sudah dikirim</span></a></li>
            </ul>
        </div>
    </section>
@endsection
