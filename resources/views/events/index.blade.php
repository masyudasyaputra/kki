@extends('layouts.public')
@section('title', 'Events KKI')
@section('content')
<section class="pp-wrap py-12"><p class="text-sm font-bold uppercase tracking-widest text-red-700">Agenda KKI</p><h1 class="mt-2 text-4xl font-black text-slate-900">Events KKI</h1><p class="mt-3 max-w-2xl text-slate-600">Temukan kegiatan dan daftar menggunakan akun anggota KKI yang sudah terdaftar.</p>
<div class="mt-8 grid gap-5 md:grid-cols-2 lg:grid-cols-3">
@forelse($events as $event)
<article class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm"><a href="{{ route('events.show', $event) }}" class="event-public-poster" aria-label="Lihat {{ $event->title }}">@if($event->poster_path)<img src="{{ asset('storage/'.$event->poster_path) }}" alt="Poster {{ $event->title }}">@else<div class="event-public-poster-empty"><x-sidebar-icon name="calendar" class="h-8 w-8"/><span>{{ $event->category }}</span></div>@endif</a><div class="p-5"><p class="text-xs font-bold uppercase tracking-wide text-red-700">{{ $event->category }}</p><h2 class="mt-2 text-xl font-extrabold">{{ $event->title }}</h2><p class="mt-2 text-sm text-slate-600">{{ $event->starts_at->translatedFormat('l, d F Y · H.i') }} WIB<br>{{ $event->location }}</p><p class="mt-3 text-sm">{{ $event->fee_amount > 0 ? 'Biaya Rp '.number_format($event->fee_amount, 0, ',', '.') : 'Gratis' }} · {{ $event->capacity ? max(0, $event->capacity - $event->registered_count).' kuota tersisa' : 'Tanpa batas kuota' }}</p><a class="btn btn-primary mt-5 inline-flex" href="{{ route('events.show', $event) }}">Detail & pendaftaran</a></div></article>
@empty
<div class="rounded-xl bg-slate-50 p-8 text-slate-600">Belum ada acara yang dipublikasikan.</div>
@endforelse
</div><div class="mt-8">{{ $events->links() }}</div></section>
@endsection
