@extends('layouts.public')
@section('title', 'Akses pendaftaran acara')
@section('content')
<section class="event-access-page">
    <article class="event-access-card" aria-labelledby="event-access-title">
        <a class="event-access-back" href="{{ route('events.show', $event) }}"><x-sidebar-icon name="arrow-left"/>Kembali ke acara</a>
        <div class="event-access-icon"><x-sidebar-icon name="audit" class="h-7 w-7"/></div>
        <span class="event-access-eyebrow">PENDAFTARAN TERBATAS</span>
        <h1 id="event-access-title">Belum bisa mendaftar</h1>
        <p class="event-access-event">{{ $event->title }}</p>
        <div class="event-access-reason" role="status"><x-sidebar-icon name="people"/><p>{{ $reason }}</p></div>
        <div class="event-access-help">
            <strong>Langkah selanjutnya</strong>
            <p>Pastikan akun Anda merupakan akun anggota karateka yang aktif dan sudah terverifikasi. Jika status akun belum sesuai, hubungi pengurus KKI untuk bantuan.</p>
        </div>
        <div class="event-access-actions">
            <a href="{{ route('events.show', $event) }}" class="event-access-primary">Lihat detail acara</a>
            <a href="{{ route('dashboard') }}" class="event-access-secondary">Buka dashboard</a>
        </div>
    </article>
    <p class="event-access-footer">Pengurus Pusat KKI · Sistem Informasi Manajemen KKI</p>
</section>
@endsection
