<aside class="admin-sidebar" id="admin-sidebar" data-sidebar aria-label="Administration navigation">
    <div class="sidebar-brand">
        <img src="{{ Vite::asset('resources/images/admin/goosedale-logo.png') }}" alt="Goosedale" width="267" height="75">
        <button class="sidebar-close" data-sidebar-close type="button" aria-label="Close navigation">&times;</button>
    </div>
    <p class="sidebar-caption">Administration</p>
    <nav class="sidebar-navigation" aria-label="Admin navigation">
        <a class="sidebar-link" href="{{ route('admin.dashboard') }}" @if(request()->routeIs('admin.dashboard')) aria-current="page" @endif>
            <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></svg>
            Dashboard
        </a>
        <a class="sidebar-link" href="{{ route('admin.customers.index') }}" @if(request()->routeIs('admin.customers.*')) aria-current="page" @endif>
            <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="9" cy="7" r="3"/><path d="M2 21v-2a7 7 0 0 1 14 0v2M17 4a3 3 0 0 1 0 6M22 21v-2a7 7 0 0 0-4-6"/></svg>
            Customers
        </a>
        <a class="sidebar-link" href="{{ route('admin.booking-places.index') }}" @if(request()->routeIs('admin.booking-places.*')) aria-current="page" @endif>
            <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 11h18M8 15h2M14 15h2"/></svg>
            Event Dates
        </a>
        <a class="sidebar-link" href="{{ route('admin.orders.index') }}" @if(request()->routeIs('admin.orders.*')) aria-current="page" @endif>
            <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="5" y="4" width="14" height="17" rx="2"/><rect x="9" y="2" width="6" height="4" rx="1"/><path d="M9 11h6M9 15h6"/></svg>
            Orders
        </a>
        <a class="sidebar-link" href="{{ route('admin.menu-choices.index') }}" @if(request()->routeIs('admin.menu-choices.*')) aria-current="page" @endif>
            <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m3 6 1.5 1.5L7 5M11 6h10M3 12l1.5 1.5L7 11M11 12h10M3 18l1.5 1.5L7 17M11 18h10"/></svg>
            Menu Choices
        </a>
        <div class="sidebar-dropdown" data-navigation-dropdown>
            <button type="button" class="sidebar-link sidebar-dropdown-trigger" data-dropdown-trigger aria-expanded="false" aria-controls="menu-submissions-dropdown" @if(request()->routeIs('admin.food-submissions.*', 'admin.drinks-orders.*')) data-active="true" @endif>
                <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="7" height="7" rx="1"/><path d="M14 5h7M14 9h7M3 15h18M3 20h18"/></svg>
                <span>Menu Submissions</span>
                <svg class="dropdown-chevron" viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path d="m9 6 6 6-6 6"/></svg>
            </button>
            <div class="navigation-dropdown sidebar-submenu" id="menu-submissions-dropdown" data-dropdown-panel popover="manual" aria-label="Menu Submissions">
        <a class="navigation-dropdown-link" href="{{ route('admin.food-submissions.index') }}" @if(request()->routeIs('admin.food-submissions.*')) aria-current="page" @endif>
            <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 3v5a3 3 0 0 0 6 0V3M7 3v18M20 21V3c-4 2-5 6-5 10h5"/></svg>
            Food Menu
        </a>
        <a class="navigation-dropdown-link" href="{{ route('admin.drinks-orders.index') }}" @if(request()->routeIs('admin.drinks-orders.*')) aria-current="page" @endif>
            <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M8 3h8l2 6a6 6 0 0 1-12 0l2-6ZM6 9h12M12 15v6M8 21h8"/></svg>
            Drink Menu
        </a>
            </div>
        </div>
        <a class="sidebar-link" href="{{ route('admin.pages.index') }}" @if(request()->routeIs('admin.pages.*')) aria-current="page" @endif>
            <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8l-6-6ZM14 2v6h6M8 13h8M8 17h6"/></svg>
            Pages
        </a>
        <a class="sidebar-link" href="{{ route('admin.gallery.index') }}" @if(request()->routeIs('admin.gallery.*')) aria-current="page" @endif>
            <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8" cy="8" r="1.5"/><path d="m21 16-6-6L3 21"/></svg>
            Media Library
        </a>
        <a class="sidebar-link" href="{{ route('admin.email-templates.index') }}" @if(request()->routeIs('admin.email-templates.*')) aria-current="page" @endif>
            <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6M6 16h4"/></svg>
            Email Templates
        </a>
        <a class="sidebar-link" href="{{ route('admin.confirmation-recipients.index') }}" @if(request()->routeIs('admin.confirmation-recipients.*')) aria-current="page" @endif>
            <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="8" cy="7" r="3"/><path d="M2 21v-2a6 6 0 0 1 12 0v2m1-10 3 3 4-5"/></svg>
            Confirmation Recipients
        </a>
        <a class="sidebar-link" href="{{ route('admin.settings.edit') }}" @if(request()->routeIs('admin.settings.*')) aria-current="page" @endif>
            <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 3v8M4 15v6M12 3v3M12 10v11M20 3v11M20 18v3"/><circle cx="4" cy="13" r="2"/><circle cx="12" cy="8" r="2"/><circle cx="20" cy="16" r="2"/></svg>
            Settings
        </a>
    </nav>
    <form class="sidebar-logout" method="POST" action="{{ route('admin.logout') }}">
        @csrf
        <button type="submit"><span class="sidebar-logout-label"><svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M9 12h12m-4-4 4 4-4 4"/></svg>Sign Out</span><span aria-hidden="true">&rarr;</span></button>
    </form>
</aside>
