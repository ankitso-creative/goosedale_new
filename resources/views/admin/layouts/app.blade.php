@php($administrator = $administrator ?? auth('admin')->user())
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title', 'Dashboard') | Goosedale administration</title>
    @vite(['resources/css/admin.css', 'resources/js/admin.js'])
</head>
<body class="admin-workspace">
    <a class="skip-link" href="#main-content">Skip to content</a>
    <button class="sidebar-overlay" data-sidebar-overlay aria-label="Close navigation" hidden></button>
    @include('admin.partials.sidebar')
    <div class="workspace-content">
        @include('admin.partials.header')
        <main id="main-content" class="dashboard-content @yield('content-class', 'admin-module')" tabindex="-1">@yield('content')</main>
    </div>
</body>
</html>
