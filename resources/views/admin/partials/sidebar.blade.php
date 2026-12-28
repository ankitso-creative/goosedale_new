<aside class="admin-sidebar" id="admin-sidebar" data-sidebar aria-label="Administration navigation">
    <div class="sidebar-brand">
        <img src="{{ Vite::asset('resources/images/admin/goosedale-logo.png') }}" alt="Goosedale" width="267" height="75">
        <button class="sidebar-close" data-sidebar-close type="button" aria-label="Close navigation">&times;</button>
    </div>
    <p class="sidebar-caption">Administration</p>
    <nav aria-label="Admin navigation">
        <a class="sidebar-link" href="{{ route('admin.dashboard') }}" aria-current="page">
            <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></svg>
            Dashboard
        </a>
    </nav>
    <form class="sidebar-logout" method="POST" action="{{ route('admin.logout') }}">
        @csrf
        <button type="submit">Sign out <span aria-hidden="true">&rarr;</span></button>
    </form>
</aside>
