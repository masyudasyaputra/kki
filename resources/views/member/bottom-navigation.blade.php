@php
    $bottomLinks = [['member.dashboard', 'dashboard', 'Beranda'], ['member.exams', 'exam', 'Ujian']];
    if (auth()->check() && \App\Support\MemberCardData::isEligible(auth()->user())) {
        $bottomLinks[] = ['member.card', 'membership', 'Kartu'];
    }
    $bottomLinks[] = ['member.payments', 'wallet', 'Tagihan'];
    $bottomLinks[] = ['profile.edit', 'user', 'Profil'];
@endphp
<nav class="member-bottom-nav" aria-label="Navigasi karateka">
    @foreach ($bottomLinks as [$navRoute, $navIcon, $navLabel])
        <a href="{{ route($navRoute) }}" class="{{ request()->routeIs($navRoute) ? 'is-active' : '' }}" @if(request()->routeIs($navRoute)) aria-current="page" @endif>
            <span><x-sidebar-icon :name="$navIcon" /></span>
            <span>{{ $navLabel }}</span>
        </a>
    @endforeach
</nav>
