<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#141717">
    <title>@yield('title') | {{ config('app.name') }}</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo-kki.png') }}">
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=barlow:400,500,600,700,800|barlow-condensed:600,700,800,900" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="pp" x-data="{ menuOpen: false }">
<x-page-loader variant="public" />
<a href="#konten-utama" class="pp-skip">Lewati ke konten</a>
<header class="pp-header">
    <div class="pp-wrap pp-header-inner">
        <a href="{{ url('/') }}" class="pp-brand" aria-label="{{ config('app.name') }} - Beranda">
            <img src="{{ asset('images/logo-kki-dark.png') }}" alt="Logo KKI" width="46" height="46">
            <span><strong>SIM KKI</strong><small>Sistem Informasi Manajemen KKI</small></span>
        </a>
        <nav class="pp-nav" aria-label="Navigasi utama">
            <a href="{{ route('public.agenda') }}" @if(request()->routeIs('public.agenda')) aria-current="page" @endif>Agenda UKT</a>
            <a href="{{ route('events.index') }}" @if(request()->routeIs('events.*')) aria-current="page" @endif>Events</a>
            <a href="{{ route('public.dojos') }}" @if(request()->routeIs('public.dojos')) aria-current="page" @endif>Direktori dojo</a>
            <a href="{{ route('public.members') }}" @if(request()->routeIs('public.members')) aria-current="page" @endif>Direktori anggota</a>
            <a href="{{ route('public.officials') }}" @if(request()->routeIs('public.officials')) aria-current="page" @endif>Pengurus</a>
            <a href="{{ url('/') }}#layanan">Layanan</a>
            <a href="{{ auth()->check() ? route('dashboard') : route('login', [], false) }}">{{ auth()->check() ? 'Dashboard' : 'Masuk portal' }}</a>
            @auth<form method="POST" action="{{ route('logout') }}" class="pp-logout-form">@csrf<button type="submit" class="pp-logout-icon" aria-label="Keluar dari akun" title="Keluar"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M10 17l5-5-5-5M15 12H3m9-8h7a2 2 0 012 2v12a2 2 0 01-2 2h-7"/></svg></button></form>@endauth
            @guest<a href="{{ route('register', [], false) }}" class="pp-btn pp-red">Daftar anggota <span aria-hidden="true">↗</span></a>@endguest
        </nav>
        <button class="pp-toggle" type="button" @click="menuOpen = !menuOpen" :aria-expanded="menuOpen.toString()" aria-controls="pp-mobile" :aria-label="menuOpen ? 'Tutup navigasi' : 'Buka navigasi'">
            <span x-text="menuOpen ? '×' : '☰'" aria-hidden="true">☰</span>
        </button>
    </div>
    <nav id="pp-mobile" class="pp-mobile" x-cloak x-show="menuOpen" @click.outside="menuOpen = false" @keydown.escape.window="menuOpen = false" aria-label="Navigasi seluler">
        <a href="{{ route('public.agenda') }}" @click="menuOpen = false">Agenda UKT</a>
        <a href="{{ route('events.index') }}" @click="menuOpen = false">Events</a>
        <a href="{{ route('public.dojos') }}" @click="menuOpen = false">Direktori dojo</a>
        <a href="{{ route('public.members') }}" @click="menuOpen = false">Direktori anggota</a>
        <a href="{{ route('public.officials') }}" @click="menuOpen = false">Pengurus</a>
        <a href="{{ url('/') }}#layanan" @click="menuOpen = false">Layanan</a>
        <a href="{{ auth()->check() ? route('dashboard') : route('login', [], false) }}" @click="menuOpen = false">{{ auth()->check() ? 'Dashboard' : 'Masuk portal' }}</a>
        @auth<form method="POST" action="{{ route('logout') }}" class="pp-mobile-logout">@csrf<button type="submit"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M10 17l5-5-5-5M15 12H3m9-8h7a2 2 0 012 2v12a2 2 0 01-2 2h-7"/></svg>Keluar</button></form>@endauth
        @guest<a href="{{ route('register', [], false) }}" @click="menuOpen = false">Daftar anggota ↗</a>@endguest
    </nav>
</header>
<main id="konten-utama">@yield('content')</main>
<footer class="pp-footer">
    <div class="pp-wrap">
        <div class="pp-footer-top">
            <a href="{{ url('/') }}" class="pp-brand"><img src="{{ asset('images/logo-kki-dark.png') }}" alt="Logo KKI" width="46" height="46" loading="lazy"><span><strong>SIM KKI</strong><small>Sistem Informasi Manajemen KKI</small></span></a>
            <nav class="pp-footer-links" aria-label="Navigasi footer">
                <a href="{{ route('public.agenda') }}">Agenda UKT</a>
                <a href="{{ route('public.dojos') }}">Direktori dojo</a>
                <a href="{{ route('public.members') }}">Direktori anggota</a>
                <a href="{{ route('privacy.policy') }}">Privasi & PDP</a>
                <a href="{{ url('/') }}#tentang">Tentang KKI</a>
            </nav>
        </div>
        <div class="pp-footer-bottom"><p>&copy; {{ date('Y') }} Pengurus Pusat KKI. Kushin Ryu M Karate-Do Indonesia.</p><p>Karakter. Disiplin. Persaudaraan.</p></div>
    </div>
</footer>
<x-auth-modals />
</body>
</html>
