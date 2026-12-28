<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Administrator sign in | Goosedale</title>
    @vite(['resources/css/admin.css', 'resources/js/admin.js'])
</head>
<body class="admin-login">
    <main class="login-card">
        <img class="brand-logo" src="{{ Vite::asset('resources/images/admin/goosedale-logo.png') }}" alt="Goosedale" width="267" height="75">
        <h1 class="sr-only">Administrator sign in</h1>
        @yield('content')
    </main>
</body>
</html>
