@extends('layouts.public')
@section('title', $event->title)
@section('content')
@php
    $eventUrl = route('events.show', $event);
    $calendarDates = $event->starts_at->utc()->format('Ymd\\THis\\Z').'/'.($event->ends_at ?: $event->starts_at->copy()->addHours(2))->utc()->format('Ymd\\THis\\Z');
    $calendarUrl = 'https://calendar.google.com/calendar/render?'.http_build_query(['action'=>'TEMPLATE','text'=>$event->title,'dates'=>$calendarDates,'details'=>strip_tags($event->description ?? ''),'location'=>$event->location]);
    $mapUrl = $event->latitude && $event->longitude ? 'https://www.google.com/maps/search/?api=1&query='.$event->latitude.','.$event->longitude : 'https://www.google.com/maps/search/?api=1&query='.urlencode($event->location);
@endphp
<section class="event-detail-page">
    @if(session('success'))<div class="event-flash event-flash-success">{{ session('success') }}</div>@endif
    @if(session('error'))<div class="event-flash event-flash-error">{{ session('error') }}</div>@endif
    <div class="event-detail-hero">
        <div class="event-detail-poster-frame">@if($event->poster_path)<img src="{{ asset('storage/'.$event->poster_path) }}" alt="Poster {{ $event->title }}">@else<div class="event-logo-poster"><img src="{{ asset('images/logo-kki.png') }}" alt="Logo KKI"><span>EVENTS KKI</span></div>@endif</div>
        <div class="event-detail-shade"></div><div class="event-detail-copy">
            <a href="{{ route('events.index') }}" class="event-back-link">← <span>Semua acara</span></a>
            <span class="event-detail-category">{{ $event->category }}</span><h1>{{ $event->title }}</h1>
            @if($event->organizer_name)<p class="event-organizer-byline">Diselenggarakan oleh {{ $event->organizer_name }}</p>@endif
            <p class="event-hero-location">{{ $event->location }}</p><a class="event-map-link" href="{{ $mapUrl }}" target="_blank" rel="noopener noreferrer"><x-sidebar-icon name="map-pin"/> Lihat peta</a>
        </div>
        
    </div>
    <aside class="event-booking-card"><div class="event-booking-summary"><span class="event-booking-eyebrow">INFORMASI ACARA</span><p class="event-booking-label">Tanggal & waktu</p><p class="event-booking-date">{{ $event->starts_at->locale('id')->translatedFormat('l, d F Y') }}<br>{{ $event->starts_at->format('H.i') }} WIB @if($event->ends_at)– {{ $event->ends_at->format('H.i') }} WIB @endif</p>
            <a href="{{ $calendarUrl }}" target="_blank" rel="noopener noreferrer" class="event-calendar-link"><x-sidebar-icon name="calendar"/> Tambahkan ke kalender</a>
            <p class="event-booking-price">{{ $event->fee_amount > 0 ? 'Rp '.number_format($event->fee_amount, 0, ',', '.') : 'Gratis' }}</p>
            @if($event->capacity)<p class="event-seat-count">{{ max(0, $event->capacity - $event->registered_count) }} tempat tersisa</p>@endif
        </div><div class="event-booking-action">
            @if($registration)
                <div class="event-registered-note"><x-sidebar-icon name="check"/><span><strong>Pendaftaran tersimpan</strong><small>{{ ['paid'=>'Pembayaran lunas','pending'=>'Menunggu bukti pembayaran','proof_submitted'=>'Bukti sedang diperiksa','rejected'=>'Bukti ditolak · unggah ulang','not_required'=>'Tidak perlu pembayaran'][$registration->payment_status] ?? $registration->payment_status }}</small></span></div>
                @if($registration->payment_status === 'rejected' && $registration->payment_review_note)<p class="event-payment-note">Catatan panitia: {{ $registration->payment_review_note }}</p>@endif
                @if($registration->fee_amount > 0 && in_array($registration->payment_status, ['pending', 'rejected'], true))
                    <form method="POST" enctype="multipart/form-data" action="{{ route('events.payment-proof', $event) }}" class="event-proof-form">@csrf<label for="event-payment-proof">{{ $registration->payment_status === 'rejected' ? 'Unggah ulang bukti pembayaran' : 'Bukti pembayaran' }}</label><label class="event-upload-control" for="event-payment-proof"><x-sidebar-icon name="receipt"/><span><strong>Pilih file</strong><small>JPG, PNG, WebP, PDF · maks. 5 MB</small></span><input id="event-payment-proof" type="file" name="payment_proof" required accept=".jpg,.jpeg,.png,.webp,.pdf"></label>@error('payment_proof')<span class="event-proof-error">{{ $message }}</span>@enderror<button class="event-book-button"><x-sidebar-icon name="receipt"/>Kirim bukti</button></form>
                @elseif($registration->payment_status === 'proof_submitted')<p class="event-payment-pending">Bukti pembayaran sudah dikirim. Panitia akan memeriksanya.</p>@elseif($registration->payment_status === 'paid')<p class="event-payment-paid">Pembayaran Anda telah dikonfirmasi lunas.</p>@endif
            @elseif(auth()->check())<form method="POST" action="{{ route('events.register', $event) }}">@csrf<button class="event-book-button" @disabled(!$event->isRegistrationOpen())>{{ $event->isRegistrationOpen() ? 'Daftar sekarang' : 'Pendaftaran ditutup' }}</button></form>
            @else<a class="event-book-button" href="{{ route('login', ['redirect' => $eventUrl]) }}">Masuk untuk daftar</a>@endif
            <p class="event-member-only">Khusus anggota karateka terdaftar di SIM KKI.</p>
        </div></aside>
    <div class="event-detail-columns"><article class="event-description"><h2>Deskripsi acara</h2><div class="event-description-body">{!! nl2br(e($event->description ?: 'Informasi acara akan diperbarui oleh penyelenggara.')) !!}</div>
        @if($event->meeting_url)<h2 class="event-contact-heading">Informasi daring</h2><p>Acara ini memiliki sesi online. Tautan pertemuan akan diberikan oleh penyelenggara kepada peserta terdaftar.</p>@endif
        @if($event->organizer_email || $event->organizer_phone)<h2 class="event-contact-heading">Pertanyaan untuk penyelenggara?</h2><p>Hubungi penyelenggara untuk informasi lebih lanjut.</p><div class="event-contact-links">@if($event->organizer_email)<a href="mailto:{{ $event->organizer_email }}">Email penyelenggara</a>@endif @if($event->organizer_phone)<a href="https://wa.me/{{ preg_replace('/\\D+/', '', $event->organizer_phone) }}" target="_blank" rel="noopener noreferrer">WhatsApp penyelenggara</a>@endif</div>@endif
    </article><aside class="event-detail-sidebar"><h2>Lokasi acara</h2><a class="event-map-card" href="{{ $mapUrl }}" target="_blank" rel="noopener noreferrer"><div class="event-map-placeholder"><x-sidebar-icon name="map-pin" class="h-9 w-9"/><span>Buka lokasi di Google Maps</span></div></a><h3>{{ $event->location }}</h3>@if($event->organizer_name)<p>Diselenggarakan oleh {{ $event->organizer_name }}</p>@endif
        @if($event->tags->isNotEmpty())<h2 class="event-sidebar-heading">Tag acara</h2><div class="event-tag-list">@foreach($event->tags as $tag)<a href="{{ route('events.index', ['tag'=>$tag->slug]) }}">{{ $tag->name }}</a>@endforeach</div>@endif
        <h2 class="event-sidebar-heading">Bagikan acara</h2><div class="event-share-links"><a href="https://wa.me/?text={{ urlencode($event->title.' '.$eventUrl) }}" target="_blank" rel="noopener noreferrer">WhatsApp</a><a href="https://www.facebook.com/sharer/sharer.php?u={{ urlencode($eventUrl) }}" target="_blank" rel="noopener noreferrer">Facebook</a><a href="mailto:?subject={{ rawurlencode($event->title) }}&body={{ rawurlencode($eventUrl) }}">Email</a></div>
    </aside></div>
</section>
@if($relatedEvents->isNotEmpty())<section class="event-related"><div class="event-related-inner"><h2>Acara lain yang mungkin Anda sukai</h2><div class="event-related-grid">@foreach($relatedEvents as $related)<a class="event-related-card" href="{{ route('events.show', $related) }}"><div class="event-related-image">@if($related->poster_path)<img src="{{ asset('storage/'.$related->poster_path) }}" alt="">@else<x-sidebar-icon name="calendar" class="h-8 w-8"/>@endif</div><div class="event-related-body"><span>{{ $related->starts_at->translatedFormat('M') }} {{ $related->starts_at->format('d') }}</span><div><h3>{{ $related->title }}</h3><p>{{ $related->location }}</p></div></div></a>@endforeach</div></div></section>@endif
@endsection
