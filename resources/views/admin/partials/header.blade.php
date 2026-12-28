<header class="admin-header">
    <div class="header-location">
        <button class="sidebar-open" data-sidebar-toggle aria-controls="admin-sidebar" aria-expanded="false" type="button" aria-label="Open navigation">
            <svg viewBox="0 0 24 24" width="24" height="24" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
        </button>
        <span>Administration <span class="breadcrumb-divider" aria-hidden="true">/</span> <strong>@yield('title', 'Dashboard')</strong></span>
    </div>
    <div class="administrator-info" data-navigation-dropdown data-dropdown-placement="below">
        <button type="button" class="administrator-trigger" data-dropdown-trigger aria-expanded="false" aria-controls="administrator-dropdown">
            <span class="administrator-name">{{ $administrator->name }}</span>
            <svg class="dropdown-chevron" viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
        </button>
        <small>Administrator</small>
        <div class="navigation-dropdown administrator-dropdown" id="administrator-dropdown" data-dropdown-panel popover="manual" aria-label="Administrator account">
            <a class="navigation-dropdown-link" href="{{ route('admin.profile.show') }}" @if(request()->routeIs('admin.profile.*')) aria-current="page" @endif>
                <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21v-2a8 8 0 0 1 16 0v2"/></svg>
                My Profile
            </a>
            <form method="POST" action="{{ route('admin.logout') }}">
                @csrf
                <button class="navigation-dropdown-link" type="submit">
                    <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M9 12h12m-4-4 4 4-4 4"/></svg>
                    Sign Out
                </button>
            </form>
        </div>
    </div>
</header>
