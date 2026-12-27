@php
    $isDojoCoach = auth()->user()?->hasRole('admin_dojo') ?? false;
    $navItems = $isDojoCoach
        ? [
            ['member.dashboard', 'dashboard', 'Beranda', ['member.dashboard']],
            ['admin.members.index', 'people', 'Dojo', ['admin.members.*']],
            ['member.exams', 'exam', 'Ujian', ['member.exams']],
            ['member.card', 'membership', 'Kartu', ['member.card']],
            ['profile.edit', 'user', 'Profil', ['profile.*']],
        ]
        : [
            ['member.dashboard', 'dashboard', 'Beranda', ['member.dashboard']],
            ['member.exams', 'exam', 'Ujian', ['member.exams']],
            ['member.card', 'membership', 'Kartu', ['member.card']],
            ['member.payments', 'wallet', 'Tagihan', ['member.payments']],
            ['profile.edit', 'user', 'Profil', ['profile.*']],
        ];
@endphp
<nav class="member-bottom-nav" aria-label="Navigasi karateka">
    @foreach ($navItems as [$navRoute, $navIcon, $navLabel, $patterns])
        <a href="{{ route($navRoute) }}" class="{{ request()->routeIs(...$patterns) ? 'is-active' : '' }}" @if(request()->routeIs(...$patterns)) aria-current="page" @endif>
            <span><x-sidebar-icon :name="$navIcon" /></span>
            <span>{{ $navLabel }}</span>
        </a>
    @endforeach
</nav>
