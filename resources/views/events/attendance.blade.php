@extends('layouts.public')
@section('title', 'Presensi · '.$event->title)
@section('content')
<section class="attendance-page"><div class="attendance-card">
    <a href="{{ route('events.show', $event) }}" class="attendance-back"><x-sidebar-icon name="arrow-left"/> Detail acara</a>
    <div class="attendance-brand"><img src="{{ asset('images/logo-kki.png') }}" alt="Logo KKI"><span>SIM KKI <small>Presensi kegiatan</small></span></div>
    <div class="attendance-status-icon {{ $registration->checked_in_at || session('success') ? 'is-success' : '' }}"><x-sidebar-icon :name="$registration->checked_in_at || session('success') ? 'check' : 'scan'" class="h-7 w-7"/></div>
    <p class="attendance-eyebrow">{{ $registration->checked_in_at || session('success') ? 'Presensi berhasil' : 'Konfirmasi kehadiran' }}</p>
    <h1>{{ $event->title }}</h1><p class="attendance-event-meta"><x-sidebar-icon name="calendar"/>{{ $event->starts_at->translatedFormat('l, d F Y') }} · {{ $event->starts_at->format('H.i') }} WIB</p><p class="attendance-event-meta"><x-sidebar-icon name="map-pin"/>{{ $event->location }}</p>
    <div class="attendance-member"><span class="attendance-avatar">{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</span><div><strong>{{ auth()->user()->name }}</strong><small>{{ auth()->user()->member_number ?: auth()->user()->email }}</small></div><span class="attendance-verified"><x-sidebar-icon name="check"/> Peserta terdaftar</span></div>
    @if(session('success') || $registration->checked_in_at)<div role="status" class="attendance-success"><strong>Kehadiran Anda sudah tercatat.</strong><span>{{ $registration->checked_in_at?->format('d/m/Y · H:i') ?? now()->format('d/m/Y · H:i') }} WIB</span></div><a href="{{ route('events.show', $event) }}" class="attendance-secondary">Kembali ke detail acara</a>
    @else<p class="attendance-hint">Pastikan Anda berada di lokasi acara, lalu tekan tombol di bawah untuk mencatat kehadiran.</p><form method="POST" action="{{ route('events.attendance.check-in', $token) }}">@csrf<button class="attendance-confirm"><x-sidebar-icon name="check"/>Konfirmasi kehadiran saya</button></form><p class="attendance-privacy-note">Presensi hanya dapat dilakukan satu kali untuk akun peserta ini.</p>@endif
</div><p class="attendance-footer">Pengurus Pusat KKI · Sistem Informasi Manajemen KKI</p></section>
@endsection
