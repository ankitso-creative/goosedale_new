<header class="border-b border-stone-200 bg-white">
    <nav aria-label="Main navigation" class="mx-auto flex max-w-5xl items-center justify-between px-6 py-5">
        <a href="{{ route('home') }}" class="text-lg font-semibold tracking-wide">GOOSEDALE</a>
        <div class="flex items-center gap-6">
            @auth
                <a href="{{ route('media.index') }}" class="underline underline-offset-4">My files</a>
                <form method="POST" action="{{ route('logout') }}">@csrf<button class="cursor-pointer underline underline-offset-4">Sign out</button></form>
            @else
                <a href="{{ route('login') }}" class="underline underline-offset-4">Sign in</a>
            @endauth
        </div>
    </nav>
</header>
