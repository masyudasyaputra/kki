@php
    $user = auth()->user();
    $isDojoCoach = $user?->hasRole('admin_dojo') ?? false;
    $cardEligible = $user !== null && \App\Support\MemberCardData::isEligible($user);
    $navItems = $isDojoCoach
        ? [
            ['member.dashboard', 'dashboard', 'Beranda', ['member.dashboard']],
            ['admin.members.index', 'people', 'Dojo', ['admin.members.*', 'admin.dojos.*']],
            ['member.exams', 'exam', 'Ujian', ['member.exams']],
        ]
        : [
            ['member.dashboard', 'dashboard', 'Beranda', ['member.dashboard']],
            ['member.exams', 'exam', 'Ujian', ['member.exams']],
        ];

    if ($cardEligible) {
        $navItems[] = ['member.card', 'membership', 'Kartu', ['member.card']];
    }

    if (!$isDojoCoach) {
        $navItems[] = ['member.payments', 'wallet', 'Tagihan', ['member.payments']];
    }

    $navItems[] = ['profile.edit', 'user', 'Profil', ['profile.*']];
@endphp
<nav class="member-bottom-nav" aria-label="Navigasi karateka">
    @foreach ($navItems as [$navRoute, $navIcon, $navLabel, $patterns])
        <a href="{{ route($navRoute) }}" class="{{ request()->routeIs(...$patterns) ? 'is-active' : '' }}" @if(request()->routeIs(...$patterns)) aria-current="page" @endif>
            <span><x-sidebar-icon :name="$navIcon" /></span>
            <span>{{ $navLabel }}</span>
        </a>
    @endforeach
</nav>
