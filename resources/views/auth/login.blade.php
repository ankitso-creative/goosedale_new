<x-layout title="Sign in">
    <section class="mx-auto max-w-md rounded-2xl border border-stone-200 bg-white p-8">
        <h1 class="mb-6 text-3xl font-semibold">Sign in</h1>
        <form method="POST" action="{{ route('login') }}" class="space-y-5">
            @csrf
            <div><label for="email" class="mb-2 block font-medium">Email</label><input id="email" name="email" type="email" required autofocus autocomplete="username" value="{{ old('email') }}" class="w-full rounded-lg border border-stone-300 p-3"></div>
            <div><label for="password" class="mb-2 block font-medium">Password</label><input id="password" name="password" type="password" required autocomplete="current-password" class="w-full rounded-lg border border-stone-300 p-3"></div>
            <button class="w-full cursor-pointer rounded-lg bg-emerald-950 px-5 py-3 font-medium text-white">Sign in</button>
        </form>
    </section>
</x-layout>
