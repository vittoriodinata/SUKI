@php
    $links = [
        'Competitions'      => ['route' => 'competitions', 'active' => 'competitions'],
        'Winner Highlights' => ['route' => 'winners', 'active' => 'winners'],
        'Organizations'     => ['route' => 'organizations', 'active' => 'organizations'],
        'About us'          => ['route' => 'about', 'active' => 'about'],
        'FAQs'              => ['route' => 'faqs', 'active' => 'faqs'],
    ];
    $home = route('home');
@endphp

<header class="site-header sticky-top">
    <nav class="navbar navbar-expand-lg">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center gap-2" href="{{ $home }}" aria-label="SUKI home">
                <span class="brand-mark"><i class="bi bi-stars"></i></span>
                <span class="brand-text">SUKI</span>
            </a>

            <button class="navbar-toggler" type="button" data-bs-toggle="collapse"
                    data-bs-target="#mainNav" aria-controls="mainNav"
                    aria-expanded="false" aria-label="Toggle navigation menu" title="Toggle navigation menu">
                <svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16" stroke-linecap="round"/></svg>
            </button>

            <div class="collapse navbar-collapse" id="mainNav">
                <ul class="navbar-nav mx-auto gap-lg-4 py-3 py-lg-0">
                    @foreach ($links as $label => $link)
                        <li class="nav-item">
                            <a class="nav-link nav-link-suki {{ request()->routeIs($link['active']) ? 'active' : '' }}" href="{{ route($link['route']) }}" @if(request()->routeIs($link['active'])) aria-current="page" @endif>{{ $label }}</a>
                        </li>
                    @endforeach
                </ul>

                @auth
                    @php($navUser = auth()->user())
                    @php($unreadNotifications = $navUser->notifications()->whereNull('read_at')->count())
                    @php($navInitials = collect(preg_split('/\s+/', trim($navUser->name)))->filter()->map(fn ($part) => mb_substr($part, 0, 1))->take(2)->implode(''))
                    <div class="nav-account-icons">
                        <a href="{{ route('notifications.index') }}" class="nav-icon-button notification-icon-button" aria-label="Notifications" title="Notifications">
                            <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4" stroke-linecap="round" stroke-linejoin="round"/></svg>
                            @if ($unreadNotifications > 0)
                                <span class="nav-unread-count" aria-label="{{ $unreadNotifications }} unread notifications">{{ $unreadNotifications > 99 ? '99+' : $unreadNotifications }}</span>
                            @endif
                        </a>
                        <a href="{{ route('profile.edit') }}" class="nav-icon-button" aria-label="My profile" title="My profile">
                            @if ($navUser->avatarUrl())
                                <x-user-avatar :url="$navUser->avatarUrl()" :initials="mb_strtoupper($navInitials ?: 'U')" :name="$navUser->name" :size="34" class="nav-user-avatar" />
                            @else
                                <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0" stroke-linecap="round"/></svg>
                            @endif
                        </a>
                    </div>
                @else
                    <div class="nav-guest-actions">
                        <a href="{{ route('login') }}" class="btn-profile">Log in</a>
                        <a href="{{ route('register') }}" class="btn-suki nav-register-button">Register</a>
                    </div>
                @endauth
            </div>
        </div>
    </nav>
</header>

@push('scripts')
<script>
    // Close the mobile menu after tapping a link
    document.querySelectorAll('#mainNav .nav-link').forEach(function (link) {
        link.addEventListener('click', function () {
            var menu = document.getElementById('mainNav');
            if (menu.classList.contains('show')) {
                bootstrap.Collapse.getOrCreateInstance(menu).hide();
            }
        });
    });
</script>
@endpush
