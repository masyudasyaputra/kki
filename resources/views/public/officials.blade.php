@extends('layouts.public')
@section('title', 'Pengurus')
@section('content')
<section class="pp-page-hero"><div class="pp-wrap pp-page-hero-inner">
    <p class="pp-eyebrow">Kepengurusan KKI</p><h1>Struktur Organisasi</h1>
    <p>Susunan pengurus KKI tingkat pusat, provinsi, dan cabang berdasarkan jabatan dan wilayah tugas.</p>
    <div class="pp-page-stat"><strong>{{ number_format($officials->total()) }}</strong><span>pengurus aktif</span></div>
</div></section>
<section class="pp-section"><div class="pp-wrap">
    <form method="get" action="{{ route('public.officials') }}" class="pp-search pp-filter-panel">
        <div class="pp-filter-grid pp-filter-grid-members">
            <label for="official-search">Cari pengurus<input id="official-search" type="search" name="search" maxlength="100" value="{{ $filters['search'] ?? '' }}" placeholder="Nama, jabatan, atau wilayah"></label>
            <label for="official-province">Provinsi<select id="official-province" name="province_id"><option value="">Semua provinsi</option>@foreach($provinces as $province)<option value="{{ $province->id }}" @selected((string) ($filters['province_id'] ?? '') === (string) $province->id)>{{ $province->name }}</option>@endforeach</select></label>
            <label for="official-level">Tingkat kepengurusan<select id="official-level" name="level"><option value="">Semua tingkat</option><option value="pusat" @selected(($filters['level'] ?? '') === 'pusat')>Pusat</option><option value="provinsi" @selected(($filters['level'] ?? '') === 'provinsi')>Provinsi</option><option value="pengcab" @selected(($filters['level'] ?? '') === 'pengcab')>Kabupaten / kota</option></select></label>
            <div class="pp-filter-actions"><button class="pp-btn pp-red" type="submit">Cari pengurus</button><a class="pp-btn pp-outline-dark" href="{{ route('public.officials') }}">Reset</a></div>
        </div>
    </form>
    @if($officials->isNotEmpty())
        <div class="public-organization">
        @foreach($officials->getCollection()->groupBy(fn ($official) => $official->level === 'pusat' ? 'pusat' : 'provinsi-'.$official->province_id) as $provinceOfficials)
            <section class="public-organization-province" aria-labelledby="organization-province-{{ $loop->index }}">
                <header class="public-organization-heading"><x-sidebar-icon name="organization" /><div><h2 id="organization-province-{{ $loop->index }}">{{ $provinceOfficials->first()->level === 'pusat' ? 'Pengurus Pusat KKI' : ($provinceOfficials->first()->province?->name ?? 'Provinsi belum tercatat') }}</h2></div></header>
                <div class="public-organization-levels">
                @foreach($provinceOfficials->groupBy(fn ($official) => in_array($official->level, ['pusat', 'provinsi']) ? $official->level : 'cabang-'.($official->city_id ?? 'unknown')) as $group)
                    <section class="public-organization-unit">
                        <header class="public-organization-unit-heading"><div><h3>{{ $group->first()->level === 'pusat' ? 'Pengurus Pusat' : ($group->first()->level === 'provinsi' ? 'Pengurus Provinsi' : 'Pengurus Cabang / '.($group->first()->city?->name ?? 'Wilayah belum tercatat')) }}</h3></div><span>{{ $group->count() }} pengurus ditampilkan</span></header>
                        <div class="public-official-grid">
                        @foreach($group as $official)
            <article class="public-official-card">
                <img class="public-official-watermark" src="{{ asset('images/logo-kki.png') }}" alt="" aria-hidden="true" loading="lazy" width="160" height="160">
                <div class="public-official-topline"><span class="public-official-level"><x-sidebar-icon name="organization" />{{ ['pusat' => 'Pengurus pusat', 'provinsi' => 'Pengurus provinsi', 'pengcab' => 'Pengurus cabang'][$official->level] ?? 'Pengurus' }}</span><span class="public-official-status"><i aria-hidden="true"></i>SK aktif</span></div>
                <div class="public-official-identity">
                    <div class="public-official-photo {{ $official->photo_url ? '' : 'is-fallback' }}"><img src="{{ $official->photo_url ?: asset('images/logo-kki.png') }}" alt="{{ $official->photo_url ? 'Foto '.($official->user?->name ?? $official->name) : 'Logo KKI' }}" loading="lazy" width="80" height="100"></div>
                    <div><h4>{{ $official->user?->name ?? $official->name }}</h4><p class="public-official-position"><x-sidebar-icon name="membership" /><span>{{ $official->position }}</span></p></div>
                </div>
                <dl class="public-official-facts"><div><dt><x-sidebar-icon name="map-pin" /><span class="sr-only">Wilayah tugas</span></dt><dd>{{ collect([$official->city?->name, $official->province?->name])->filter()->unique()->implode(' · ') ?: 'Wilayah belum tercatat' }}</dd></div></dl>
            </article>
                        @endforeach</div>
                    </section>
                @endforeach
                </div>
            </section>
        @endforeach
        </div>
        <x-pagination :paginator="$officials" label="pengurus" />
    @else
        <div class="pp-empty"><div><h2>Pengurus belum ditemukan.</h2><p>Coba kata kunci atau wilayah lain. Halaman ini menampilkan pengurus dengan masa SK yang masih berlaku.</p></div></div>
    @endif
</div></section>
@endsection
